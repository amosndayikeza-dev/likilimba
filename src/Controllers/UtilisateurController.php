<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Services\UtilisateurService;
use App\Core\AuthMiddleware;

class UtilisateurController extends BaseController
{
    private UtilisateurService $service;

     public function __construct()
    {
        AuthMiddleware::verifier();
        // Seul le Super Admin peut gérer les utilisateurs
        $this->checkSuperAdmin();
        $this->service = new UtilisateurService();
    }

    public function index(): void
    {
        $this->render('utilisateurs/index', [
            'pageTitle' => 'Gestion des utilisateurs'
        ]);
    }

    public function listJson(): void
    {
        try {
            $search = $_GET['search'] ?? '';
            $sort = $_GET['sort'] ?? 'id';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['id', 'prenom', 'nom', 'email', 'created_at'];
            if (!in_array($sort, $allowedSorts)) $sort = 'id';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $result = $this->service->searchUsers($search, $sort, $order, $page, $perPage);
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

    public function create(): void
    {
        $this->render('utilisateurs/create', [
            'pageTitle' => 'Ajouter un utilisateur'
        ]);
    }

    public function edit(int $id): void
    {
        $utilisateur = $this->service->getUserById($id);
        if (!$utilisateur) {
            $this->redirect('/utilisateurs?error=Utilisateur introuvable');
            return;
        }
        $this->render('utilisateurs/edit', [
            'utilisateur' => $utilisateur,
            'pageTitle' => 'Modifier un utilisateur'
        ]);
    }

    public function store(): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['prenom']) || empty($input['nom']) || empty($input['email']) || empty($input['mot_de_passe'])) {
                throw new \Exception("Tous les champs obligatoires doivent être remplis.");
            }
            $id = $this->service->createUser($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Utilisateur créé avec succès.',
                'id' => $id
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(int $id): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $this->service->updateUser($id, $input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Utilisateur mis à jour avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function delete(int $id): void
    {
        try {
            $this->service->deleteUser($id);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Utilisateur supprimé avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
