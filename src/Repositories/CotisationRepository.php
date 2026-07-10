<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class CotisationRepository extends BaseRepository
{
    protected string $table = 'cotisations';
    protected array $searchableColumns = ['cycle_cotisation'];

    /**
     * Recherche avancée des cotisations d'un groupe avec filtres
     */
    public function searchCotisations(
        int $groupeId,
        string $search = '',
        ?string $statut = null,
        ?int $membreId = null,
        ?string $cycle = null,
        string $sort = 'date_transaction',
        string $order = 'DESC',
        int $page = 1,
        int $perPage = 10
    ): array {
        $whereClauses = ["c.groupe_id = :groupe_id"];
        $params = ['groupe_id' => $groupeId];

        if (!empty($search)) {
            $searchTerm = '%' . $search . '%';
            $whereClauses[] = "(u.prenom LIKE :search OR u.nom LIKE :search OR u.email LIKE :search)";
            $params['search'] = $searchTerm;
        }

        if ($statut) {
            $whereClauses[] = "c.statut = :statut";
            $params['statut'] = $statut;
        }

        if ($membreId) {
            $whereClauses[] = "c.adhesion_id = :membre_id";
            $params['membre_id'] = $membreId;
        }

        if ($cycle) {
            $whereClauses[] = "c.cycle_cotisation = :cycle";
            $params['cycle'] = $cycle;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

        // Comptage total
        $countSql = "SELECT COUNT(*) as total 
                     FROM cotisations c
                     JOIN adhesions a ON c.adhesion_id = a.id
                     JOIN utilisateurs u ON a.utilisateur_id = u.id
                     $whereSql";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetch()['total'];

        // Pagination
        $offset = ($page - 1) * $perPage;
        $orderSql = "ORDER BY $sort $order";
        $limitSql = "LIMIT $offset, $perPage";

        $sql = "SELECT c.*, 
                       u.prenom, u.nom, u.email, u.telephone,
                       a.utilisateur_id
                FROM cotisations c
                JOIN adhesions a ON c.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                $whereSql
                $orderSql
                $limitSql";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => ceil($total / $perPage)
        ];
    }

    /**
     * Récupère les cycles disponibles (pour le filtre) pour un groupe
     */
    public function getCyclesByGroupe(int $groupeId): array
    {
        $sql = "SELECT DISTINCT cycle_cotisation FROM cotisations WHERE groupe_id = :groupe_id ORDER BY cycle_cotisation DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les membres d'un groupe avec leur total cotisé et leur statut de paiement
     * (pour le suivi des impayés)
     */
    public function getSuiviImpayes(int $groupeId): array
    {
        // Récupérer la liste des membres actifs du groupe
        $sqlMembres = "SELECT a.id as adhesion_id, a.utilisateur_id, u.prenom, u.nom, u.email, u.telephone
                       FROM adhesions a
                       JOIN utilisateurs u ON a.utilisateur_id = u.id
                       WHERE a.groupe_id = :groupe_id AND a.statut = 'ACTIF'";
        $stmt = $this->db->prepare($sqlMembres);
        $stmt->execute(['groupe_id' => $groupeId]);
        $membres = $stmt->fetchAll();

        if (empty($membres)) {
            return [];
        }

        // Pour chaque membre, récupérer le total cotisé
        $result = [];
        foreach ($membres as $membre) {
            $sqlTotal = "SELECT COALESCE(SUM(montant), 0) as total_cotise 
                         FROM cotisations 
                         WHERE adhesion_id = :adhesion_id AND statut = 'EFFECTUEE'";
            $stmt = $this->db->prepare($sqlTotal);
            $stmt->execute(['adhesion_id' => $membre['adhesion_id']]);
            $total = (float) $stmt->fetch()['total_cotise'];

            // Récupérer la dernière cotisation pour connaître la dernière date de paiement
            $sqlLast = "SELECT date_transaction, cycle_cotisation 
                        FROM cotisations 
                        WHERE adhesion_id = :adhesion_id AND statut = 'EFFECTUEE' 
                        ORDER BY date_transaction DESC LIMIT 1";
            $stmt = $this->db->prepare($sqlLast);
            $stmt->execute(['adhesion_id' => $membre['adhesion_id']]);
            $last = $stmt->fetch();

            // Récupérer les paramètres du groupe pour connaître la fréquence et le montant attendu
            $sqlParams = "SELECT montant_cotisation, frequence_cotisation, duree_cycle_retribution 
                          FROM parametres_groupe WHERE groupe_id = :groupe_id";
            $stmt = $this->db->prepare($sqlParams);
            $stmt->execute(['groupe_id' => $groupeId]);
            $params = $stmt->fetch();

            $montantAttendu = $params['montant_cotisation'] ?? 0;
            $frequence = $params['frequence_cotisation'] ?? 'MENSUELLE';

            // Calcul du nombre de mois/jours de retard
            $retard = $this->calculerRetard($last['date_transaction'] ?? null, $frequence);

            $result[] = [
                'adhesion_id' => $membre['adhesion_id'],
                'utilisateur_id' => $membre['utilisateur_id'],
                'prenom' => $membre['prenom'],
                'nom' => $membre['nom'],
                'email' => $membre['email'],
                'telephone' => $membre['telephone'],
                'total_cotise' => $total,
                'montant_attendu' => $montantAttendu,
                'derniere_cotisation' => $last['date_transaction'] ?? null,
                'dernier_cycle' => $last['cycle_cotisation'] ?? null,
                'retard_mois' => $retard,
                'statut' => $this->determinerStatut($retard, $total, $montantAttendu)
            ];
        }

        return $result;
    }

    private function calculerRetard(?string $lastDate, string $frequence): int
    {
        if (!$lastDate) {
            return 999; // Jamais payé
        }
        $now = new \DateTime();
        $last = new \DateTime($lastDate);
        $diff = $now->diff($last);

        switch ($frequence) {
            case 'HEBDOMADAIRE':
                return floor($diff->days / 7);
            case 'MENSUELLE':
                return ($diff->y * 12) + $diff->m;
            case 'TRIMESTRIELLE':
                return floor((($diff->y * 12) + $diff->m) / 3);
            default:
                return $diff->m;
        }
    }

    private function determinerStatut(int $retardMois, float $totalCotise, float $montantAttendu): string
    {
        if ($retardMois >= 999) {
            return 'NON_PAYE';
        }
        if ($retardMois > 3) {
            return 'IMPAYE_CRITIQUE';
        }
        if ($retardMois > 0 && $totalCotise > 0) {
            return 'RETARD';
        }
        if ($totalCotise >= $montantAttendu) {
            return 'A_JOUR';
        }
        return 'A_JOUR';
    }

    public function getTotalByGroupe(int $groupeId, string $statut = 'EFFECTUEE'): float
    {
        $sql = "SELECT COALESCE(SUM(montant), 0) as total 
                FROM cotisations 
                WHERE groupe_id = :groupe_id AND statut = :statut";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId, 'statut' => $statut]);
        return (float) $stmt->fetch()['total'];
    }

    public function getTotalByAdhesion(int $adhesionId): float
    {
        $sql = "SELECT COALESCE(SUM(montant), 0) as total 
                FROM cotisations 
                WHERE adhesion_id = :adhesion_id AND statut = 'EFFECTUEE'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['adhesion_id' => $adhesionId]);
        return (float) $stmt->fetch()['total'];
    }

    // src/Repositories/CotisationRepository.php
    public function getTotal(): float
    {
        return $this->sum('montant', "statut = 'EFFECTUEE'");
    }

    public function getMonthlyTotals(int $months = 6): array
    {
        $pdo = $this->db;
        $sql = "SELECT 
                    DATE_FORMAT(date_transaction, '%b') as mois,
                    DATE_FORMAT(date_transaction, '%Y-%m') as mois_annee,
                    COALESCE(SUM(montant), 0) as total
                FROM cotisations
                WHERE statut = 'EFFECTUEE'
                AND date_transaction >= DATE_SUB(NOW(), INTERVAL :months MONTH)
                GROUP BY mois_annee, mois
                ORDER BY mois_annee ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['months' => $months]);
        $results = $stmt->fetchAll();

        $labels = [];
        $data = [];
        $map = [];
        foreach ($results as $row) {
            $map[$row['mois_annee']] = (float) $row['total'];
        }

        $current = new \DateTime('-'.($months-1).' months');
        $end = new \DateTime('now');

        while ($current <= $end) {
            $key = $current->format('Y-m');
            $label = $current->format('M');
            $labels[] = $label;
            $data[] = $map[$key] ?? 0;
            $current->modify('+1 month');
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

     /**
     * Totaux mensuels des cotisations pour un groupe spécifique
     */
    /**
     * Récupère les totaux mensuels pour un groupe spécifique
     */
    public function getMonthlyTotalsByGroupe(int $groupeId, int $months = 6): array
    {
        $pdo = $this->db;
        $sql = "SELECT 
                    DATE_FORMAT(date_transaction, '%b') as mois,
                    DATE_FORMAT(date_transaction, '%Y-%m') as mois_annee,
                    COALESCE(SUM(montant), 0) as total
                FROM cotisations
                WHERE groupe_id = :groupe_id
                  AND statut = 'EFFECTUEE'
                  AND date_transaction >= DATE_SUB(NOW(), INTERVAL :months MONTH)
                GROUP BY mois_annee, mois
                ORDER BY mois_annee ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId, 'months' => $months]);
        $results = $stmt->fetchAll();

        $labels = [];
        $data = [];
        $map = [];
        foreach ($results as $row) {
            $map[$row['mois_annee']] = (float) $row['total'];
        }

        $current = new \DateTime('-'.($months-1).' months');
        $end = new \DateTime('now');

        while ($current <= $end) {
            $key = $current->format('Y-m');
            $label = $current->format('M');
            $labels[] = $label;
            $data[] = $map[$key] ?? 0;
            $current->modify('+1 month');
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
}