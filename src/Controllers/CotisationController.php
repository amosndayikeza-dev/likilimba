<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\CotisationService;
use App\Services\GroupeService;

class CotisationController extends BaseController
{
    private CotisationService $cotisationService;
    private GroupeService $groupeService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->cotisationService = new CotisationService();
        $this->groupeService = new GroupeService();
    }

    public function index(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }

        $this->render('cotisations/index', [
            'pageTitle' => 'Cotisations - ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe
        ]);
    }

    public function create(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }

        $membres = $this->cotisationService->getMembresForCotisation($groupeId);
        $cycles = $this->cotisationService->getCyclesByGroupe($groupeId);

        $this->render('cotisations/create', [
            'pageTitle' => 'Ajouter une cotisation - ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe,
            'membres' => $membres,
            'cycles' => $cycles
        ]);
    }

    public function edit(int $groupeId, int $cotisationId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }

        $cotisation = $this->cotisationService->getCotisationById($cotisationId);
        if (!$cotisation) {
            $this->redirect('/groupes/' . $groupeId . '/cotisations?error=Cotisation introuvable');
            return;
        }

        $membres = $this->cotisationService->getMembresForCotisation($groupeId);

        $this->render('cotisations/edit', [
            'pageTitle' => 'Modifier une cotisation',
            'groupe' => $groupe,
            'cotisation' => $cotisation,
            'membres' => $membres
        ]);
    }

    public function listJson(int $groupeId): void
    {
        try {
            $search = $_GET['search'] ?? '';
            $statut = $_GET['statut'] ?? '';
            $membreId = !empty($_GET['membre_id']) ? (int) $_GET['membre_id'] : null;
            $cycle = $_GET['cycle'] ?? '';
            $sort = $_GET['sort'] ?? 'date_transaction';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['id', 'montant', 'moyen_paiement', 'cycle_cotisation', 'statut', 'date_transaction'];
            if (!in_array($sort, $allowedSorts)) $sort = 'date_transaction';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $result = $this->cotisationService->searchCotisations(
                $groupeId, $search, $statut, $membreId, $cycle, $sort, $order, $page, $perPage
            );

            // Récupérer les stats du groupe
            $stats = $this->cotisationService->getStatsGroupe($groupeId);

            $this->jsonResponse([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result,
                'stats' => $stats
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getCycles(int $groupeId): void
    {
        try {
            $cycles = $this->cotisationService->getCyclesByGroupe($groupeId);
            $this->jsonResponse([
                'success' => true,
                'data' => $cycles
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(int $groupeId): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['adhesion_id']) || empty($input['montant']) || empty($input['moyen_paiement']) || empty($input['cycle'])) {
                throw new \Exception("Tous les champs sont requis.");
            }

            if (!in_array($input['moyen_paiement'], ['ESPECES', 'MTN', 'ORANGE', 'BANQUE'])) {
                throw new \Exception("Moyen de paiement invalide.");
            }

            $id = $this->cotisationService->creerCotisation(
                $groupeId,
                (int) $input['adhesion_id'],
                (float) $input['montant'],
                $input['moyen_paiement'],
                $input['cycle'],
                $input['description'] ?? ''
            );

            $this->jsonResponse([
                'success' => true,
                'message' => 'Cotisation enregistrée avec succès.',
                'id' => $id
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(int $cotisationId): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            $allowed = ['montant', 'moyen_paiement', 'cycle_cotisation', 'statut', 'description'];
            $updateData = [];
            foreach ($input as $key => $value) {
                if (in_array($key, $allowed)) {
                    $updateData[$key] = $value;
                }
            }

            if (empty($updateData)) {
                throw new \Exception("Aucune donnée à mettre à jour.");
            }

            $this->cotisationService->updateCotisation($cotisationId, $updateData);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Cotisation mise à jour avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function delete(int $cotisationId): void
    {
        try {
            $this->cotisationService->deleteCotisation($cotisationId);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Cotisation supprimée avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Page de suivi des impayés
     */
    public function suivi(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }

        $suivi = $this->cotisationService->getSuiviImpayes($groupeId);

        $this->render('cotisations/suivi', [
            'pageTitle' => 'Suivi des impayés - ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe,
            'suivi' => $suivi
        ]);
    }
}
