<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\OrganisationService;

class OrganisationController extends BaseController
{
    private OrganisationService $service;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->checkSuperAdmin();
        $this->service = new OrganisationService();
    }

    public function index(): void
    {
        $organisations = $this->service->getAll();
        $this->render('organisations/index', [
            'pageTitle' => 'Gestion des organisations',
            'organisations' => $organisations
        ]);
    }

    public function create(): void
    {
        // Générer un token de session (optionnel, pour la sécurité)
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
        $this->render('organisations/create', [
            'pageTitle' => 'Créer une organisation',
            'form_token' => $_SESSION['form_token']
        ]);
    }

    public function edit(int $id): void
    {
        $org = $this->service->getById($id);
        if (!$org) {
            $this->redirect('/organisations?error=Organisation introuvable');
            return;
        }
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
        $this->render('organisations/edit', [
            'pageTitle' => 'Modifier l\'organisation',
            'organisation' => $org,
            'form_token' => $_SESSION['form_token']
        ]);
    }

    public function store(): void
    {
        try {
            // Récupération des données JSON
            $input = json_decode(file_get_contents('php://input'), true);

            // Supprimer les champs de contrôle (form_token, _method, etc.)
            unset($input['form_token']);
            unset($input['_method']);

            // Validation
            if (empty($input['nom'])) {
                throw new \Exception("Le nom de l'organisation est requis.");
            }

            $id = $this->service->create($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Organisation créée avec succès.',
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

            unset($input['form_token']);
            unset($input['_method']);

            if (empty($input['nom'])) {
                throw new \Exception("Le nom de l'organisation est requis.");
            }

            $this->service->update($id, $input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Organisation mise à jour avec succès.'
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
            $this->service->delete($id);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Organisation supprimée avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
