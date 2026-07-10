<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\RetributionService;
use App\Services\GroupeService;

class RetributionController extends BaseController
{
    private RetributionService $retributionService;
    private GroupeService $groupeService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->retributionService = new RetributionService();
        $this->groupeService = new GroupeService();
    }

    public function index(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }

        $this->render('retributions/index', [
            'pageTitle' => 'Rétributions du groupe : ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe
        ]);
    }

    public function listJson(int $groupeId): void
    {
        try {
            $search = $_GET['search'] ?? '';
            $statut = $_GET['statut'] ?? '';
            $sort = $_GET['sort'] ?? 'r.id';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['r.id', 'u.nom', 'r.montant', 'r.statut', 'r.date_echeance', 'r.date_transaction'];
            if (!in_array($sort, $allowedSorts)) $sort = 'r.id';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $result = $this->retributionService->searchRetributions($groupeId, $search, $statut, $sort, $order, $page, $perPage);
            $this->jsonResponse([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function calculer(int $groupeId): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            $ids = $this->retributionService->calculerRetributions($groupeId, $userId);
            $this->jsonResponse([
                'success' => true,
                'message' => count($ids) . ' rétribution(s) calculée(s) avec succès.',
                'ids' => $ids
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function payer(int $retributionId): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            if (!$userId) {
                throw new \Exception("Utilisateur non authentifié.");
            }
            $this->retributionService->payerRetribution($retributionId, $userId);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Rétribution payée avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function delete(int $retributionId): void
    {
        try {
            $this->retributionService->deleteRetribution($retributionId);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Rétribution supprimée.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
