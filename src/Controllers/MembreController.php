<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\DashboardService;

class MembreController extends BaseController
{
    private DashboardService $dashboardService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->dashboardService = new DashboardService();
    }

    public function releve(): void
    {
        $userId = AuthMiddleware::getUserIdConnecte();

        $pdo = \App\Core\Database::getConnection();
        $sql = "SELECT a.id, a.groupe_id, g.nom as groupe_nom
                FROM adhesions a
                JOIN groupes g ON a.groupe_id = g.id
                WHERE a.utilisateur_id = :user_id AND a.statut = 'ACTIF'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $adhesions = $stmt->fetchAll();

        if (empty($adhesions)) {
            $this->render('membre/releve', [
                'pageTitle' => 'Mon relevé',
                'cotisations' => [],
                'retributions' => [],
                'total_cotisations' => 0,
                'total_retributions' => 0,
                'solde' => 0,
                'adhesions' => []
            ]);
            return;
        }

        $adhesionIds = array_column($adhesions, 'id');

        // 1. Paramètres pour les cotisations
        $paramsC = [];
        $whereClausesC = [];
        foreach ($adhesionIds as $index => $id) {
            $paramName = ":aid_c_$index";
            $paramsC[$paramName] = $id;
            $whereClausesC[] = "c.adhesion_id = $paramName";
        }
        $whereSqlC = implode(' OR ', $whereClausesC);

        // 2. Paramètres pour les rétributions
        $paramsR = [];
        $whereClausesR = [];
        foreach ($adhesionIds as $index => $id) {
            $paramName = ":aid_r_$index";
            $paramsR[$paramName] = $id;
            $whereClausesR[] = "r.adhesion_id = $paramName";
        }
        $whereSqlR = implode(' OR ', $whereClausesR);

        // 3. Récupérer les cotisations
        $sqlCotisations = "SELECT c.*, g.nom as groupe_nom, u.prenom, u.nom
                           FROM cotisations c
                           JOIN adhesions a ON c.adhesion_id = a.id
                           JOIN groupes g ON a.groupe_id = g.id
                           JOIN utilisateurs u ON a.utilisateur_id = u.id
                           WHERE ($whereSqlC)
                           ORDER BY c.date_transaction DESC";
        $stmt = $pdo->prepare($sqlCotisations);
        $stmt->execute($paramsC);
        $cotisations = $stmt->fetchAll();

        // 4. Récupérer les rétributions
        $sqlRetributions = "SELECT r.*, g.nom as groupe_nom, u.prenom, u.nom
                            FROM retributions r
                            JOIN adhesions a ON r.adhesion_id = a.id
                            JOIN groupes g ON a.groupe_id = g.id
                            JOIN utilisateurs u ON a.utilisateur_id = u.id
                            WHERE ($whereSqlR)
                            ORDER BY r.date_transaction DESC";
        $stmt = $pdo->prepare($sqlRetributions);
        $stmt->execute($paramsR);
        $retributions = $stmt->fetchAll();

        $totalCotisations = array_sum(array_column($cotisations, 'montant'));
        $totalRetributions = array_sum(array_column($retributions, 'montant'));
        $solde = $totalCotisations - $totalRetributions;

        $this->render('membre/releve', [
            'pageTitle' => 'Mon relevé',
            'cotisations' => $cotisations,
            'retributions' => $retributions,
            'total_cotisations' => $totalCotisations,
            'total_retributions' => $totalRetributions,
            'solde' => $solde,
            'adhesions' => $adhesions
        ]);
    }
}