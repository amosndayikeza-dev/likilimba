<?php

namespace App\Services;

use App\Core\Database;
use App\Repositories\UtilisateurRepository;
use App\Repositories\GroupeRepository;
use App\Repositories\CotisationRepository;
use App\Repositories\RetributionRepository;
use App\Repositories\FraisRepository;
use App\Repositories\AdhesionRepository;

class DashboardService
{
    private UtilisateurRepository $utilisateurRepo;
    private GroupeRepository $groupeRepo;
    private CotisationRepository $cotisationRepo;
    private RetributionRepository $retributionRepo;
    private FraisRepository $fraisRepo;
    private AdhesionRepository $adhesionRepo;

    public function __construct()
    {
        $this->utilisateurRepo = new UtilisateurRepository();
        $this->groupeRepo = new GroupeRepository();
        $this->cotisationRepo = new CotisationRepository();
        $this->retributionRepo = new RetributionRepository();
        $this->fraisRepo = new FraisRepository();
        $this->adhesionRepo = new AdhesionRepository();
    }

    public function getStats(int $groupeId = 0): array
    {
        if ($groupeId > 0) {
            $totalCotisations = $this->cotisationRepo->getTotalByGroupe($groupeId);
            $totalRetributions = $this->retributionRepo->getTotalByGroupe($groupeId);
            $totalFrais = $this->fraisRepo->getTotalByGroupe($groupeId);
            $solde = $totalCotisations - $totalRetributions - $totalFrais;

            $membresActifs = $this->adhesionRepo->countWhere("groupe_id = :groupe_id AND statut = 'ACTIF'", ['groupe_id' => $groupeId]);
            $retributionsEnAttente = $this->retributionRepo->countWhere("groupe_id = :groupe_id AND statut = 'EN_ATTENTE'", ['groupe_id' => $groupeId]);
            $totalGroupesActifs = $this->groupeRepo->countActifs();

            $param = $this->getGroupeParametres($groupeId);
            $montantCotisation = $param ? (float) $param['montant_cotisation'] : 0;
            $cycles = $this->getNombreCycles($groupeId);
            $totalAttendu = $membresActifs * $montantCotisation * $cycles;
            $tauxRecouvrement = $totalAttendu > 0 ? round(($totalCotisations / $totalAttendu) * 100, 1) : 0;

            return [
                'total_users' => $this->utilisateurRepo->count(),
                'membres_actifs' => $membresActifs,
                'total_groupes_actifs' => $totalGroupesActifs,
                'total_groupes' => $this->groupeRepo->count(),
                'total_cotisations' => $totalCotisations,
                'total_retributions' => $totalRetributions,
                'total_frais' => $totalFrais,
                'solde_caisse' => $solde,
                'taux_recouvrement' => $tauxRecouvrement,
                'retributions_en_attente' => $retributionsEnAttente
            ];
        }

        $totalCotisations = $this->cotisationRepo->getTotal();
        $totalRetributions = $this->retributionRepo->getTotal();
        $totalFrais = $this->fraisRepo->getTotal();
        $solde = $totalCotisations - $totalRetributions - $totalFrais;
        $totalUsers = $this->utilisateurRepo->count();
        $totalGroupes = $this->groupeRepo->count();
        $totalGroupesActifs = $this->groupeRepo->countActifs();
        $membresActifs = $this->adhesionRepo->countWhere("statut = 'ACTIF'");
        $retributionsEnAttente = $this->retributionRepo->countWhere("statut = 'EN_ATTENTE'");
        $tauxRecouvrement = $this->calculTauxRecouvrementGlobal();

        return [
            'total_users' => $totalUsers,
            'membres_actifs' => $membresActifs,
            'total_groupes_actifs' => $totalGroupesActifs,
            'total_groupes' => $totalGroupes,
            'total_cotisations' => $totalCotisations,
            'total_retributions' => $totalRetributions,
            'total_frais' => $totalFrais,
            'solde_caisse' => $solde,
            'taux_recouvrement' => $tauxRecouvrement,
            'retributions_en_attente' => $retributionsEnAttente
        ];
    }

    public function getChartData(int $months = 6): array
    {
        $cotisationMonthly = $this->cotisationRepo->getMonthlyTotals($months);
        $retributionMonthly = $this->retributionRepo->getMonthlyTotals($months);

        return [
            'labels' => $cotisationMonthly['labels'],
            'cotisations' => $cotisationMonthly['data'],
            'retributions' => $retributionMonthly['data']
        ];
    }

    public function getChartDataByGroupe(int $groupeId, int $months = 6): array
    {
        $cotisationMonthly = $this->cotisationRepo->getMonthlyTotalsByGroupe($groupeId, $months);
        $retributionMonthly = $this->retributionRepo->getMonthlyTotalsByGroupe($groupeId, $months);

        return [
            'labels' => $cotisationMonthly['labels'],
            'cotisations' => $cotisationMonthly['data'],
            'retributions' => $retributionMonthly['data']
        ];
    }

    public function getRecentActivities(int $limit = 10): array
    {
        $pdo = Database::getConnection();
        $sql = "(SELECT 
                    'Cotisation' as type,
                    CONCAT(u.prenom, ' ', u.nom) as membre,
                    c.montant,
                    c.date_transaction as date,
                    c.statut,
                    g.nom as groupe_nom
                FROM cotisations c
                JOIN adhesions a ON c.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                JOIN groupes g ON a.groupe_id = g.id
                WHERE c.statut IN ('EFFECTUEE', 'EN_ATTENTE')
                )
                UNION ALL
                (SELECT 
                    'Rétribution' as type,
                    CONCAT(u.prenom, ' ', u.nom) as membre,
                    r.montant,
                    r.date_transaction as date,
                    r.statut,
                    g.nom as groupe_nom
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                JOIN groupes g ON a.groupe_id = g.id
                WHERE r.statut IN ('EFFECTUEE', 'EN_ATTENTE')
                )
                ORDER BY date DESC
                LIMIT " . (int) $limit;

        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    // =============================================
    // MÉTHODES PERSONNELLES POUR LES MEMBRES
    // =============================================

    /*public function getPersonalStats(int $userId): array
    {
        $pdo = Database::getConnection();

        $sqlAdhesions = "SELECT id FROM adhesions WHERE utilisateur_id = :user_id AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sqlAdhesions);
        $stmt->execute(['user_id' => $userId]);
        $adhesions = $stmt->fetchAll();
        $adhesionIds = array_column($adhesions, 'id');

        if (empty($adhesionIds)) {
            return [
                'total_cotisations' => 0,
                'total_retributions' => 0,
                'solde' => 0,
                'nb_groupes' => 0,
                'derniere_cotisation' => null,
                'derniere_retribution' => null
            ];
        }

        // Construction des paramètres nommés pour les IDs
        $params = [];
        $whereClauses = [];
        foreach ($adhesionIds as $index => $id) {
            $paramName = ":aid_$index";
            $params[$paramName] = $id;
            $whereClauses[] = "adhesion_id = $paramName";
        }
        $whereSql = implode(' OR ', $whereClauses);

        $sqlCotisations = "SELECT COALESCE(SUM(montant), 0) as total FROM cotisations WHERE ($whereSql) AND statut = 'EFFECTUEE'";
        $stmt = $pdo->prepare($sqlCotisations);
        $stmt->execute($params);
        $totalCotisations = (float) $stmt->fetch()['total'];

        $sqlRetributions = "SELECT COALESCE(SUM(montant), 0) as total FROM retributions WHERE ($whereSql) AND statut = 'EFFECTUEE'";
        $stmt = $pdo->prepare($sqlRetributions);
        $stmt->execute($params);
        $totalRetributions = (float) $stmt->fetch()['total'];

        $solde = $totalCotisations - $totalRetributions;

        return [
            'total_cotisations' => $totalCotisations,
            'total_retributions' => $totalRetributions,
            'solde' => $solde,
            'nb_groupes' => count($adhesions),
            'derniere_cotisation' => null,
            'derniere_retribution' => null
        ];
    }*/

    

    

    // =============================================
    // MÉTHODES PRIVÉES (AIDANTS)
    // =============================================

    private function getGroupeParametres(int $groupeId): ?array
    {
        $sql = "SELECT * FROM parametres_groupe WHERE groupe_id = :groupe_id";
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    private function getNombreCycles(int $groupeId): int
    {
        $groupe = $this->groupeRepo->findById($groupeId);
        if (!$groupe) return 1;
        $dateCreation = new \DateTime($groupe['created_at']);
        $now = new \DateTime();
        $diff = $dateCreation->diff($now);
        return max(1, floor($diff->days / 30));
    }

    private function calculTauxRecouvrementGlobal(): float
    {
        $pdo = Database::getConnection();
        $sql = "SELECT 
                    g.id,
                    (SELECT COUNT(*) FROM adhesions WHERE groupe_id = g.id AND statut = 'ACTIF') as nb_membres,
                    (SELECT COALESCE(SUM(montant), 0) FROM cotisations WHERE groupe_id = g.id AND statut = 'EFFECTUEE') as total_cotise,
                    (SELECT montant_cotisation FROM parametres_groupe WHERE groupe_id = g.id) as montant_cotisation,
                    TIMESTAMPDIFF(MONTH, g.created_at, NOW()) as mois_ecoules
                FROM groupes g
                WHERE g.statut = 'ACTIF'";
        $stmt = $pdo->query($sql);
        $groupes = $stmt->fetchAll();
        $tauxTotal = 0;
        $nbGroupes = 0;
        foreach ($groupes as $g) {
            if ($g['nb_membres'] > 0 && $g['montant_cotisation'] > 0 && $g['mois_ecoules'] > 0) {
                $attendu = $g['nb_membres'] * $g['montant_cotisation'] * max(1, $g['mois_ecoules']);
                if ($attendu > 0) {
                    $taux = ($g['total_cotise'] / $attendu) * 100;
                    $tauxTotal += $taux;
                    $nbGroupes++;
                }
            }
        }
        return $nbGroupes > 0 ? round($tauxTotal / $nbGroupes, 1) : 0;
    }







    // =============================================
    // MÉTHODES PERSONNELLES POUR LES MEMBRES
    // =============================================

    public function getPersonalStats(int $userId): array
    {
        $pdo = Database::getConnection();

        $sqlAdhesions = "SELECT id FROM adhesions WHERE utilisateur_id = :user_id AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sqlAdhesions);
        $stmt->execute(['user_id' => $userId]);
        $adhesions = $stmt->fetchAll();
        $adhesionIds = array_column($adhesions, 'id');

        if (empty($adhesionIds)) {
            return [
                'total_cotisations' => 0,
                'total_retributions' => 0,
                'solde' => 0,
                'nb_groupes' => 0,
                'derniere_cotisation' => null,
                'derniere_retribution' => null
            ];
        }

        $params = [];
        $whereClauses = [];
        foreach ($adhesionIds as $index => $id) {
            $paramName = ":aid_$index";
            $params[$paramName] = $id;
            $whereClauses[] = "adhesion_id = $paramName";
        }
        $whereSql = implode(' OR ', $whereClauses);

        $sqlCotisations = "SELECT COALESCE(SUM(montant), 0) as total FROM cotisations WHERE ($whereSql) AND statut = 'EFFECTUEE'";
        $stmt = $pdo->prepare($sqlCotisations);
        $stmt->execute($params);
        $totalCotisations = (float) $stmt->fetch()['total'];

        $sqlRetributions = "SELECT COALESCE(SUM(montant), 0) as total FROM retributions WHERE ($whereSql) AND statut = 'EFFECTUEE'";
        $stmt = $pdo->prepare($sqlRetributions);
        $stmt->execute($params);
        $totalRetributions = (float) $stmt->fetch()['total'];

        $solde = $totalCotisations - $totalRetributions;

        return [
            'total_cotisations' => $totalCotisations,
            'total_retributions' => $totalRetributions,
            'solde' => $solde,
            'nb_groupes' => count($adhesions),
            'derniere_cotisation' => null,
            'derniere_retribution' => null
        ];
    }

    public function getPersonalChartData(int $userId, int $months = 6): array
    {
        $pdo = Database::getConnection();

        $sqlAdhesions = "SELECT id FROM adhesions WHERE utilisateur_id = :user_id AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sqlAdhesions);
        $stmt->execute(['user_id' => $userId]);
        $adhesionIds = array_column($stmt->fetchAll(), 'id');

        if (empty($adhesionIds)) {
            $labels = [];
            $data = [];
            $current = new \DateTime('-'.($months-1).' months');
            $end = new \DateTime('now');
            while ($current <= $end) {
                $labels[] = $current->format('M');
                $data[] = 0;
                $current->modify('+1 month');
            }
            return ['labels' => $labels, 'cotisations' => $data, 'retributions' => $data];
        }

        $params = [];
        $whereClauses = [];
        foreach ($adhesionIds as $index => $id) {
            $paramName = ":aid_$index";
            $params[$paramName] = $id;
            $whereClauses[] = "adhesion_id = $paramName";
        }
        $whereSql = implode(' OR ', $whereClauses);
        $params['months'] = $months;

        $sqlCotisations = "SELECT 
                            DATE_FORMAT(date_transaction, '%b') as mois,
                            DATE_FORMAT(date_transaction, '%Y-%m') as mois_annee,
                            COALESCE(SUM(montant), 0) as total
                        FROM cotisations
                        WHERE ($whereSql)
                          AND statut = 'EFFECTUEE'
                          AND date_transaction >= DATE_SUB(NOW(), INTERVAL :months MONTH)
                        GROUP BY mois_annee, mois
                        ORDER BY mois_annee ASC";
        $stmt = $pdo->prepare($sqlCotisations);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        $map = [];
        foreach ($results as $row) {
            $map[$row['mois_annee']] = (float) $row['total'];
        }

        $sqlRetributions = "SELECT 
                            DATE_FORMAT(date_transaction, '%b') as mois,
                            DATE_FORMAT(date_transaction, '%Y-%m') as mois_annee,
                            COALESCE(SUM(montant), 0) as total
                        FROM retributions
                        WHERE ($whereSql)
                          AND statut = 'EFFECTUEE'
                          AND date_transaction >= DATE_SUB(NOW(), INTERVAL :months MONTH)
                        GROUP BY mois_annee, mois
                        ORDER BY mois_annee ASC";
        $stmt = $pdo->prepare($sqlRetributions);
        $stmt->execute($params);
        $resultsRet = $stmt->fetchAll();
        $mapRet = [];
        foreach ($resultsRet as $row) {
            $mapRet[$row['mois_annee']] = (float) $row['total'];
        }

        $labels = [];
        $cotisations = [];
        $retributions = [];
        $current = new \DateTime('-'.($months-1).' months');
        $end = new \DateTime('now');
        while ($current <= $end) {
            $key = $current->format('Y-m');
            $labels[] = $current->format('M');
            $cotisations[] = $map[$key] ?? 0;
            $retributions[] = $mapRet[$key] ?? 0;
            $current->modify('+1 month');
        }

        return [
            'labels' => $labels,
            'cotisations' => $cotisations,
            'retributions' => $retributions
        ];
    }

     public function getPersonalRecentActivities(int $userId, int $limit = 5): array
    {
        $pdo = Database::getConnection();

        // 1. Récupérer les cotisations
        $sqlCotisations = "SELECT 
                            'Cotisation' as type,
                            c.montant,
                            c.date_transaction as date,
                            c.statut,
                            g.nom as groupe_nom
                        FROM cotisations c
                        JOIN adhesions a ON c.adhesion_id = a.id
                        JOIN groupes g ON a.groupe_id = g.id
                        WHERE a.utilisateur_id = :user_id
                          AND c.statut IN ('EFFECTUEE', 'EN_ATTENTE')";
        $stmt = $pdo->prepare($sqlCotisations);
        $stmt->execute(['user_id' => $userId]);
        $cotisations = $stmt->fetchAll();

        // 2. Récupérer les rétributions
        $sqlRetributions = "SELECT 
                            'Rétribution' as type,
                            r.montant,
                            r.date_transaction as date,
                            r.statut,
                            g.nom as groupe_nom
                        FROM retributions r
                        JOIN adhesions a ON r.adhesion_id = a.id
                        JOIN groupes g ON a.groupe_id = g.id
                        WHERE a.utilisateur_id = :user_id
                          AND r.statut IN ('EFFECTUEE', 'EN_ATTENTE')";
        $stmt = $pdo->prepare($sqlRetributions);
        $stmt->execute(['user_id' => $userId]);
        $retributions = $stmt->fetchAll();

        // 3. Fusionner et trier par date (du plus récent au plus ancien)
        $activities = array_merge($cotisations, $retributions);
        usort($activities, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        // 4. Limiter
        return array_slice($activities, 0, $limit);
    }
}
