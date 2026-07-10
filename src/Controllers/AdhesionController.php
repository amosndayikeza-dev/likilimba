<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\AdhesionService;
use App\Services\GroupeService;

class AdhesionController extends BaseController
{
    private AdhesionService $adhesionService;
    private GroupeService $groupeService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->adhesionService = new AdhesionService();
        $this->groupeService = new GroupeService();
    }

    public function index(int $groupeId): void
    {
        $this->checkGerant($groupeId);
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }
        $this->render('adhesions/index', [
            'pageTitle' => 'Membres du groupe : ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe
        ]);
    }

    public function create(int $groupeId): void
    {
        $this->checkGerant($groupeId);
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }
        $availableUsers = $this->adhesionService->getAvailableUsers($groupeId);
        $this->render('adhesions/create', [
            'pageTitle' => 'Ajouter un membre au groupe : ' . htmlspecialchars($groupe['nom']),
            'groupe' => $groupe,
            'availableUsers' => $availableUsers
        ]);
    }

    public function edit(int $groupeId, int $adhesionId): void
    {
        $this->checkGerant($groupeId);
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }
        $adhesion = $this->adhesionService->getAdhesionById($adhesionId);
        if (!$adhesion) {
            $this->redirect('/groupes/' . $groupeId . '/membres?error=Adhésion introuvable');
            return;
        }
        $this->render('adhesions/edit', [
            'pageTitle' => 'Modifier le statut du membre',
            'groupe' => $groupe,
            'adhesion' => $adhesion
        ]);
    }

    public function listJson(int $groupeId): void
    {
        $this->checkGerant($groupeId);
        try {
            $search = $_GET['search'] ?? '';
            $statut = $_GET['statut'] ?? '';
            $role = $_GET['role'] ?? '';
            $sort = $_GET['sort'] ?? 'a.id';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['a.id', 'u.nom', 'u.prenom', 'a.role', 'a.statut', 'a.date_adhesion'];
            if (!in_array($sort, $allowedSorts)) $sort = 'a.id';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $result = $this->adhesionService->searchMembres($groupeId, $search, $statut, $role, $sort, $order, $page, $perPage);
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

    public function getAvailableUsers(int $groupeId): void
    {
        $this->checkGerant($groupeId);
        try {
            $search = $_GET['search'] ?? '';
            $users = $this->adhesionService->getAvailableUsers($groupeId, $search);
            $this->jsonResponse([
                'success' => true,
                'data' => $users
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
        $this->checkGerant($groupeId);
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['utilisateur_id'])) {
                throw new \Exception("Veuillez sélectionner un utilisateur.");
            }
            $role = $input['role'] ?? 'MEMBRE';
            if (!in_array($role, ['GERANT', 'MEMBRE'])) {
                $role = 'MEMBRE';
            }
            $adhesionId = $this->adhesionService->addMembre($groupeId, (int) $input['utilisateur_id'], $role);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Membre ajouté avec succès.',
                'id' => $adhesionId
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(int $adhesionId): void
    {
        // Récupérer le groupe_id pour vérification
        $adhesion = $this->adhesionService->getAdhesionById($adhesionId);
        if (!$adhesion) {
            $this->jsonResponse(['success' => false, 'error' => 'Adhésion introuvable'], 404);
            return;
        }
        $this->checkGerant((int) $adhesion['groupe_id']);
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $this->adhesionService->updateAdhesion($adhesionId, $input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Statut du membre mis à jour avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function delete(int $adhesionId): void
    {
        $adhesion = $this->adhesionService->getAdhesionById($adhesionId);
        if (!$adhesion) {
            $this->jsonResponse(['success' => false, 'error' => 'Adhésion introuvable'], 404);
            return;
        }
        $this->checkGerant((int) $adhesion['groupe_id']);
        try {
            $this->adhesionService->deleteAdhesion($adhesionId);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Membre retiré du groupe avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
