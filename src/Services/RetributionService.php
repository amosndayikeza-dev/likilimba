<?php

namespace App\Services;

use App\Repositories\RetributionRepository;
use App\Repositories\CotisationRepository;
use App\Repositories\AdhesionRepository;
use App\Repositories\TresorerieRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\GroupeRepository;
use App\Enums\PolitiqueRetribution;
use App\Enums\StatutTransaction;
use DateTime;

class RetributionService
{
    private RetributionRepository $retributionRepo;
    private CotisationRepository $cotisationRepo;
    private AdhesionRepository $adhesionRepo;
    private TresorerieRepository $tresorerieRepo;
    private NotificationRepository $notificationRepo;
    private GroupeRepository $groupeRepo;

    public function __construct()
    {
        $this->retributionRepo = new RetributionRepository();
        $this->cotisationRepo = new CotisationRepository();
        $this->adhesionRepo = new AdhesionRepository();
        $this->tresorerieRepo = new TresorerieRepository();
        $this->notificationRepo = new NotificationRepository();
        $this->groupeRepo = new GroupeRepository();
    }

    

    public function searchRetributions(int $groupeId, string $search, string $statut, string $sort, string $order, int $page, int $perPage): array
    {
        return $this->retributionRepo->searchRetributions($groupeId, $search, $statut, $sort, $order, $page, $perPage);
    }

    public function getRetributionById(int $retributionId): ?array
    {
        $sql = "SELECT r.*, u.prenom, u.nom 
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE r.id = :id";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $retributionId]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function calculerRetributions(int $groupeId, int $enregistrePar): array
    {
        // 1. Récupérer le groupe
        $groupe = $this->groupeRepo->findById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        // 2. Récupérer les paramètres du groupe
        $param = $this->getParametres($groupeId);
        if (!$param) {
            throw new \Exception("Paramètres financiers du groupe introuvables. Veuillez configurer le groupe d'abord.");
        }

        $politique = $param['politique_retribution'];
        // Les autres paramètres ne sont pas utilisés dans le calcul actuel, mais on les garde pour info

        // 3. Récupérer les membres actifs
        $membresActifs = $this->adhesionRepo->findActifsByGroupe($groupeId);
        if (empty($membresActifs)) {
            throw new \Exception("Aucun membre actif dans ce groupe.");
        }

        // 4. Récupérer le total des cotisations effectuées pour ce groupe
        $totalCotisations = $this->cotisationRepo->getTotalByGroupe($groupeId, 'EFFECTUEE');

        if ($totalCotisations <= 0) {
            throw new \Exception("Aucune cotisation enregistrée pour ce groupe. Total cotisations : $totalCotisations.");
        }

         $this->supprimerRetributionsEnAttente($groupeId); 

        // 5. On va calculer la part de chaque membre
        $retributionsCrees = [];
        $montantNet = $totalCotisations; // Nous n'avons pas de frais pour l'instant

        if ($politique === PolitiqueRetribution::PART_EQUITABLE->value) {
            $partIndividuelle = $montantNet / count($membresActifs);
            foreach ($membresActifs as $membre) {
                $retributionsCrees[] = $this->creerRetribution(
                    $membre['id'],
                    $groupeId,
                    round($partIndividuelle, 2),
                    $enregistrePar
                );
            }
        } else {
            // Pondérée par cotisation
            foreach ($membresActifs as $membre) {
                $totalMembre = $this->cotisationRepo->getTotalByAdhesion($membre['id']);
                if ($totalCotisations > 0) {
                    $proportion = $totalMembre / $totalCotisations;
                    $part = $montantNet * $proportion;
                } else {
                    $part = 0;
                }
                $retributionsCrees[] = $this->creerRetribution(
                    $membre['id'],
                    $groupeId,
                    round($part, 2),
                    $enregistrePar
                );
            }
        }

        // 6. Insérer les rétributions en base
        $savedIds = [];
        foreach ($retributionsCrees as $retributionData) {
            $id = $this->retributionRepo->create($retributionData);
            $savedIds[] = $id;
        }

        // 7. Envoyer des notifications aux membres
        foreach ($membresActifs as $membre) {
            $utilisateurId = $membre['utilisateur_id'];
            $this->notificationRepo->createNotification(
                $utilisateurId,
                'RETRIBUTION_DISPONIBLE',
                "Une rétribution est disponible pour votre groupe.",
                "/groupes/$groupeId/retributions"
            );
        }

        return $savedIds;
    }

    private function creerRetribution(int $adhesionId, int $groupeId, float $montant, int $enregistrePar): array
    {
        $dateEcheance = new DateTime();
        $dateEcheance->modify('+30 days');

        return [
            'groupe_id' => $groupeId,
            'adhesion_id' => $adhesionId,
            'montant' => $montant,
            'date_transaction' => date('Y-m-d H:i:s'),
            'description' => "Rétribution - Cycle du " . date('d/m/Y'),
            'statut' => StatutTransaction::EN_ATTENTE->value,
            'enregistre_par' => $enregistrePar,
            'date_echeance' => $dateEcheance->format('Y-m-d'),
            'ids_cotisations_reference' => null
        ];
    }

    public function payerRetribution(int $retributionId, int $enregistrePar): bool
    {
        $retribution = $this->getRetributionById($retributionId);
        if (!$retribution) {
            throw new \Exception("Rétribution introuvable.");
        }

        if ($retribution['statut'] !== 'EN_ATTENTE') {
            throw new \Exception("Cette rétribution est déjà " . strtolower($retribution['statut']) . ".");
        }

        $updated = $this->retributionRepo->update($retributionId, [
            'statut' => StatutTransaction::EFFECTUEE->value,
            'enregistre_par' => $enregistrePar
        ]);

        if (!$updated) {
            throw new \Exception("Erreur lors du paiement de la rétribution.");
        }

        // Mise à jour trésorerie
        $groupeId = (int) $retribution['groupe_id'];
        $soldeActuel = $this->tresorerieRepo->getSolde($groupeId);
        $nouveauSolde = $soldeActuel - (float) $retribution['montant'];
        $this->tresorerieRepo->updateSolde($groupeId, $nouveauSolde);

        // Notifier le membre
        $adhesion = $this->adhesionRepo->findById((int) $retribution['adhesion_id']);
        if ($adhesion) {
            $this->notificationRepo->createNotification(
                (int) $adhesion['utilisateur_id'],
                'RETRIBUTION_RECUE',
                "Vous avez reçu une rétribution de " . number_format($retribution['montant'], 0, ',', ' ') . " F.",
                "/groupes/$groupeId/retributions"
            );
        }

        return true;
    }

    public function deleteRetribution(int $retributionId): bool
    {
        $retribution = $this->getRetributionById($retributionId);
        if (!$retribution) {
            throw new \Exception("Rétribution introuvable.");
        }

        if ($retribution['statut'] !== 'EN_ATTENTE') {
            throw new \Exception("Impossible de supprimer une rétribution déjà payée ou annulée.");
        }

        return $this->retributionRepo->delete($retributionId);
    }

    private function getParametres(int $groupeId): ?array
    {
        $sql = "SELECT * FROM parametres_groupe WHERE groupe_id = :groupe_id";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    private function supprimerRetributionsEnAttente(int $groupeId): void
    {
        $sql = "DELETE FROM retributions WHERE groupe_id = :groupe_id AND statut = 'EN_ATTENTE'";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
    }


    /**
     * Récupère les rétributions par adhésion (membre)
     */
    public function getRetributionsByAdhesion(int $adhesionId): array
    {
        $sql = "SELECT * FROM retributions WHERE adhesion_id = :adhesion_id ORDER BY date_transaction DESC";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['adhesion_id' => $adhesionId]);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les rétributions par groupe avec filtres
     */
    public function getRetributionsByGroupe(int $groupeId, array $filtres = []): array
    {
        $sql = "SELECT r.*, u.prenom, u.nom 
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE r.groupe_id = :groupe_id";
        $params = ['groupe_id' => $groupeId];

        if (!empty($filtres['statut'])) {
            $sql .= " AND r.statut = :statut";
            $params['statut'] = $filtres['statut'];
        }

        $sql .= " ORDER BY r.date_transaction DESC";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    }
