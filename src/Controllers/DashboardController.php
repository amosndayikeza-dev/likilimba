<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\DashboardService;
use App\Repositories\GroupeRepository;
use App\Services\AuthService;

class DashboardController extends BaseController
{
    private DashboardService $dashboardService;
    private GroupeRepository $groupeRepo;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->dashboardService = new DashboardService();
        $this->groupeRepo = new GroupeRepository();
    }

    public function index(): void
    {
        $userId = AuthMiddleware::getUserIdConnecte();
        $isSuperAdmin = AuthService::isSuperAdmin();

        // Si Super Admin → dashboard admin avec toutes les statistiques globales
        if ($isSuperAdmin) {
            $groupes = $this->groupeRepo->findAll('nom ASC');
            $groupeSelectionne = isset($_GET['groupe_id']) ? (int) $_GET['groupe_id'] : 0;

            if ($groupeSelectionne > 0) {
                $stats = $this->dashboardService->getStats($groupeSelectionne);
                $chartData = $this->dashboardService->getChartDataByGroupe($groupeSelectionne);
            } else {
                $stats = $this->dashboardService->getStats();
                $chartData = $this->dashboardService->getChartData();
            }

            $recentActivities = $this->dashboardService->getRecentActivities(5);

            $this->render('dashboard/admin', [
                'pageTitle' => 'Tableau de bord',
                'stats' => $stats,
                'chartData' => $chartData,
                'recentActivities' => $recentActivities,
                'groupes' => $groupes,
                'groupeSelectionne' => $groupeSelectionne
            ]);
            return;
        }

        // =============================================
        // Pour tous les autres utilisateurs (Gérant ou Membre)
        // =============================================

        // Statistiques personnelles
        $stats = $this->dashboardService->getPersonalStats($userId);
        $chartData = $this->dashboardService->getPersonalChartData($userId);
        $recentActivities = $this->dashboardService->getPersonalRecentActivities($userId);

        // Récupérer la liste des groupes du membre pour affichage (optionnel)
        $pdo = \App\Core\Database::getConnection();
        $sql = "SELECT a.groupe_id, a.role, g.nom 
                FROM adhesions a
                JOIN groupes g ON a.groupe_id = g.id
                WHERE a.utilisateur_id = :user_id AND a.statut = 'ACTIF'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $mesGroupes = $stmt->fetchAll();

        $this->render('dashboard/membre', [
            'pageTitle' => 'Mon tableau de bord',
            'stats' => $stats,
            'chartData' => $chartData,
            'recentActivities' => $recentActivities,
            'mesGroupes' => $mesGroupes
        ]);
    }
}
