<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class RetributionRepository extends BaseRepository
{
    protected string $table = 'retributions';

    /**
     * Récupère les rétributions d'un groupe avec les infos du membre
     */
    public function findByGroupe(int $groupeId, string $statut = ''): array
    {
        $sql = "SELECT r.*, u.prenom, u.nom, u.email, u.telephone
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE r.groupe_id = :groupe_id";
        $params = ['groupe_id' => $groupeId];
        if (!empty($statut)) {
            $sql .= " AND r.statut = :statut";
            $params['statut'] = $statut;
        }
        $sql .= " ORDER BY r.date_transaction DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Recherche avancée avec filtres, tri et pagination
     */
    public function searchRetributions(int $groupeId, string $search = '', string $statut = '', string $sort = 'r.id', string $order = 'DESC', int $page = 1, int $perPage = 10): array
    {
        $whereClauses = ["r.groupe_id = :groupe_id"];
        $params = ['groupe_id' => $groupeId];

        if (!empty($search)) {
            $searchTerm = '%' . $search . '%';
            $whereClauses[] = "(u.prenom LIKE :search OR u.nom LIKE :search)";
            $params['search'] = $searchTerm;
        }

        if (!empty($statut)) {
            $whereClauses[] = "r.statut = :statut";
            $params['statut'] = $statut;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

        // Comptage total
        $countSql = "SELECT COUNT(*) as total 
                     FROM retributions r
                     JOIN adhesions a ON r.adhesion_id = a.id
                     JOIN utilisateurs u ON a.utilisateur_id = u.id
                     $whereSql";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetch()['total'];

        // Pagination
        $offset = ($page - 1) * $perPage;
        $orderSql = "ORDER BY $sort $order";
        $limitSql = "LIMIT $offset, $perPage";

        $sql = "SELECT r.*, u.prenom, u.nom, u.email, u.telephone
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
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
 * Récupère les totaux mensuels pour les 6 derniers mois (pour le graphique)
 */
public function getMonthlyTotals(int $months = 6): array
{
    $pdo = $this->db;
    $sql = "SELECT 
                DATE_FORMAT(date_transaction, '%b') as mois,
                DATE_FORMAT(date_transaction, '%Y-%m') as mois_annee,
                COALESCE(SUM(montant), 0) as total
            FROM retributions
            WHERE statut = 'EFFECTUEE'
              AND date_transaction >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY mois_annee, mois
            ORDER BY mois_annee ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['months' => $months]);
    $results = $stmt->fetchAll();

    // Remplir les mois manquants avec 0
    $labels = [];
    $data = [];
    $current = new \DateTime('-'.($months-1).' months');
    $end = new \DateTime('now');
    
    $map = [];
    foreach ($results as $row) {
        $map[$row['mois_annee']] = (float) $row['total'];
    }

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
 * Total des rétributions effectuées (EFFECTUEE)
 */
    public function getTotal(): float
    {
        return $this->sum('montant', "statut = 'EFFECTUEE'");
    } 


    /**
     * Totaux mensuels des rétributions pour un groupe spécifique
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
                FROM retributions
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


    /**
     * Total des rétributions effectuées par groupe
     */
    public function getTotalByGroupe(int $groupeId, string $statut = 'EFFECTUEE'): float
    {
        return $this->sum('montant', "groupe_id = :groupe_id AND statut = :statut", [
            'groupe_id' => $groupeId,
            'statut' => $statut
        ]);
    }
}
