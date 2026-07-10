<?php

namespace App\Services;

use App\Repositories\CotisationRepository;
use App\Repositories\AdhesionRepository;

class CotisationService
{
    private CotisationRepository $cotisationRepo;
    private AdhesionRepository $adhesionRepo;

    public function __construct()
    {
        $this->cotisationRepo = new CotisationRepository();
        $this->adhesionRepo = new AdhesionRepository();
    }

    public function getCotisationById(int $id): ?array
    {
        $sql = "SELECT c.*, u.prenom, u.nom, u.email, u.telephone, a.utilisateur_id
                FROM cotisations c
                JOIN adhesions a ON c.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE c.id = :id";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function getMembresForCotisation(int $groupeId): array
    {
        $sql = "SELECT a.id as adhesion_id, a.utilisateur_id, u.prenom, u.nom, u.email
                FROM adhesions a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.groupe_id = :groupe_id AND a.statut = 'ACTIF'
                ORDER BY u.nom, u.prenom";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        return $stmt->fetchAll();
    }

    public function searchCotisations(int $groupeId, string $search, ?string $statut, ?int $membreId, ?string $cycle, string $sort, string $order, int $page, int $perPage): array
    {
        return $this->cotisationRepo->searchCotisations($groupeId, $search, $statut, $membreId, $cycle, $sort, $order, $page, $perPage);
    }

    public function getCyclesByGroupe(int $groupeId): array
    {
        return $this->cotisationRepo->getCyclesByGroupe($groupeId);
    }

    public function getSuiviImpayes(int $groupeId): array
    {
        return $this->cotisationRepo->getSuiviImpayes($groupeId);
    }

    public function getStatsGroupe(int $groupeId): array
    {
        $db = \App\Core\Database::getConnection();

        // Total des cotisations
        $stmt = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM cotisations WHERE groupe_id = :groupe_id AND statut = 'EFFECTUEE'");
        $stmt->execute(['groupe_id' => $groupeId]);
        $total = (float) $stmt->fetch()['total'];

        // Nombre de cotisations effectuées
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM cotisations WHERE groupe_id = :groupe_id AND statut = 'EFFECTUEE'");
        $stmt->execute(['groupe_id' => $groupeId]);
        $count = (int) $stmt->fetch()['count'];

        // Nombre de membres actifs
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM adhesions WHERE groupe_id = :groupe_id AND statut = 'ACTIF'");
        $stmt->execute(['groupe_id' => $groupeId]);
        $membres = (int) $stmt->fetch()['count'];

        return [
            'total_cotisations' => $total,
            'nombre_cotisations' => $count,
            'membres_actifs' => $membres,
            'moyenne_par_membre' => $membres > 0 ? round($total / $membres, 2) : 0
        ];
    }

    public function creerCotisation(int $groupeId, int $adhesionId, float $montant, string $moyenPaiement, string $cycle, string $description = ''): int
    {
        $data = [
            'groupe_id' => $groupeId,
            'adhesion_id' => $adhesionId,
            'montant' => $montant,
            'moyen_paiement' => $moyenPaiement,
            'cycle_cotisation' => $cycle,
            'statut' => 'EFFECTUEE',
            'enregistre_par' => $_SESSION['user_id'] ?? 1,
            'description' => $description ?: 'Cotisation ' . $cycle
        ];
        return $this->cotisationRepo->create($data);
    }

    public function updateCotisation(int $id, array $data): bool
    {
        // Vérifier que la cotisation existe
        $current = $this->getCotisationById($id);
        if (!$current) {
            throw new \Exception("Cotisation introuvable.");
        }
        return $this->cotisationRepo->update($id, $data);
    }

    public function deleteCotisation(int $id): bool
    {
        return $this->cotisationRepo->delete($id);
    }

    /**
     * Récupère les cotisations par adhésion (membre)
     */
    public function getCotisationsByAdhesion(int $adhesionId): array
    {
        $sql = "SELECT * FROM cotisations WHERE adhesion_id = :adhesion_id ORDER BY date_transaction DESC";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['adhesion_id' => $adhesionId]);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les cotisations par groupe avec filtres
     */
    public function getCotisationsByGroupe(int $groupeId, array $filtres = []): array
    {
        $sql = "SELECT c.*, u.prenom, u.nom 
                FROM cotisations c
                JOIN adhesions a ON c.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE c.groupe_id = :groupe_id";
        $params = ['groupe_id' => $groupeId];

        if (!empty($filtres['statut'])) {
            $sql .= " AND c.statut = :statut";
            $params['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['cycle'])) {
            $sql .= " AND c.cycle_cotisation = :cycle";
            $params['cycle'] = $filtres['cycle'];
        }

        $sql .= " ORDER BY c.date_transaction DESC";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
