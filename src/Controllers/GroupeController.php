<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Services\GroupeService;
use App\Core\AuthMiddleware;
use App\Services\AdhesionService;

class GroupeController extends BaseController
{
    private GroupeService $service;
    private AdhesionService $adhesionService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->service = new GroupeService();
        $this->adhesionService = new AdhesionService();
    }

    public function index(): void
    {
        $this->render('groupes/index', [
            'pageTitle' => 'Gestion des groupes'
        ]);
    }

    /*public function listJson(): void
    {
        try {
            $search = $_GET['search'] ?? '';
            $sort = $_GET['sort'] ?? 'id';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['id', 'nom', 'statut', 'created_at'];
            if (!in_array($sort, $allowedSorts)) $sort = 'id';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $filters = [];
            if (!empty($_GET['statut'])) {
                $filters['statut'] = $_GET['statut'];
            }
            if (!empty($_GET['organisation_id'])) {
                $filters['organisation_id'] = (int) $_GET['organisation_id'];
            }

            // Si l'utilisateur n'est pas Super Admin, on filtre ses groupes
            if (!$this->isSuperAdmin()) {
                $userId = AuthMiddleware::getUserIdConnecte();
                $sql = "SELECT DISTINCT groupe_id FROM adhesions WHERE utilisateur_id = :user_id AND statut = 'ACTIF'";
                $pdo = \App\Core\Database::getConnection();
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['user_id' => $userId]);
                $groupesIds = array_column($stmt->fetchAll(), 'groupe_id');
                if (empty($groupesIds)) {
                    $this->jsonResponse([
                        'success' => true,
                        'data' => [],
                        'pagination' => ['total' => 0, 'page' => 1, 'perPage' => 10, 'lastPage' => 1]
                    ]);
                    return;
                }
                $filters['id_in'] = $groupesIds;
            }

            $result = $this->service->searchGroupes($search, $sort, $order, $page, $perPage, $filters);

            // Ajouter le rôle de l'utilisateur dans chaque groupe
            $userId = AuthMiddleware::getUserIdConnecte();
            if ($userId && !$this->isSuperAdmin()) {
                $pdo = \App\Core\Database::getConnection();
                foreach ($result['data'] as &$groupe) {
                    $sql = "SELECT role FROM adhesions WHERE utilisateur_id = :user_id AND groupe_id = :groupe_id AND statut = 'ACTIF'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['user_id' => $userId, 'groupe_id' => $groupe['id']]);
                    $row = $stmt->fetch();
                    $groupe['user_role'] = $row ? $row['role'] : null;
                }
            }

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
    }*/
    public function create(): void
    {
        // Tout utilisateur connecté peut créer un groupe
        // (Super Admin ou Gérant)
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
        $this->render('groupes/create', [
            'pageTitle' => 'Créer un groupe',
            'organisations' => [],
            'form_token' => $_SESSION['form_token']
        ]);
    }

    public function edit(int $id): void
    {
        // Vérifier que l'utilisateur est Gérant de ce groupe ou Super Admin
        $this->checkGerant($id);

        $groupe = $this->service->getGroupeById($id);
        if (!$groupe) {
            $this->redirect('/groupes?error=Groupe introuvable');
            return;
        }
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
        $this->render('groupes/edit', [
            'groupe' => $groupe,
            'pageTitle' => 'Modifier le groupe',
            'organisations' => [],
            'form_token' => $_SESSION['form_token']
        ]);
    }

    public function store(): void
    {
        try {
            $token = $_SERVER['HTTP_X_REQUEST_TOKEN'] ?? null;
            if (!$token || $token !== ($_SESSION['form_token'] ?? null)) {
                throw new \Exception("Jeton de sécurité invalide.");
            }
            unset($_SESSION['form_token']);

            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['nom'])) {
                throw new \Exception("Le nom du groupe est requis.");
            }
            if (empty($input['montant_cotisation']) || empty($input['frequence']) || empty($input['politique_retribution']) || empty($input['duree_cycle'])) {
                throw new \Exception("Tous les paramètres financiers sont requis.");
            }

            // Création du groupe
            $groupeId = $this->service->createGroupe($input);

            // Si l'utilisateur n'est pas Super Admin, l'ajouter comme Gérant du groupe
            if (!$this->isSuperAdmin()) {
                $userId = AuthMiddleware::getUserIdConnecte();
                // Vérifier si l'utilisateur n'est pas déjà membre
                if (!$this->adhesionService->isAlreadyMember($userId, $groupeId)) {
                    $this->adhesionService->addMembre($groupeId, $userId, 'GERANT');
                }
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Groupe créé avec succès.',
                'id' => $groupeId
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
        $this->checkGerant($id);
        try {
            $token = $_SERVER['HTTP_X_REQUEST_TOKEN'] ?? null;
            if (!$token || $token !== ($_SESSION['form_token'] ?? null)) {
                throw new \Exception("Jeton de sécurité invalide.");
            }
            unset($_SESSION['form_token']);

            $input = json_decode(file_get_contents('php://input'), true);
            $this->service->updateGroupe($id, $input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Groupe mis à jour avec succès.'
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
        $this->checkGerant($id);
        try {
            $this->service->deleteGroupe($id);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Groupe supprimé avec succès.'
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }


    // Dans listJson(), après avoir récupéré les résultats, ajouter le rôle
    

    // Dans listJson(), ajouter le filtre par organisation
    public function listJson(): void
    {
        try {
            $search = $_GET['search'] ?? '';
            $sort = $_GET['sort'] ?? 'id';
            $order = $_GET['order'] ?? 'DESC';
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 10);

            $allowedSorts = ['id', 'nom', 'statut', 'created_at'];
            if (!in_array($sort, $allowedSorts)) $sort = 'id';
            if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

            $filters = [];
            if (!empty($_GET['statut'])) {
                $filters['statut'] = $_GET['statut'];
            }
            if (!empty($_GET['organisation_id'])) {
                $filters['organisation_id'] = (int) $_GET['organisation_id'];
            }

            // Si l'utilisateur n'est pas Super Admin, filtrer par ses groupes et son organisation
            if (!$this->isSuperAdmin()) {
                $userId = AuthMiddleware::getUserIdConnecte();
                // Récupérer l'organisation de l'utilisateur
                $pdo = \App\Core\Database::getConnection();
                $stmt = $pdo->prepare("SELECT organisation_id FROM utilisateurs WHERE id = :user_id");
                $stmt->execute(['user_id' => $userId]);
                $user = $stmt->fetch();
                if ($user && !empty($user['organisation_id'])) {
                    $filters['organisation_id'] = (int) $user['organisation_id'];
                }

                // Récupérer les groupes dont l'utilisateur est membre
                $sql = "SELECT DISTINCT groupe_id FROM adhesions WHERE utilisateur_id = :user_id AND statut = 'ACTIF'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['user_id' => $userId]);
                $groupesIds = array_column($stmt->fetchAll(), 'groupe_id');
                if (empty($groupesIds)) {
                    $this->jsonResponse([
                        'success' => true,
                        'data' => [],
                        'pagination' => ['total' => 0, 'page' => 1, 'perPage' => 10, 'lastPage' => 1]
                    ]);
                    return;
                }
                $filters['id_in'] = $groupesIds;
            }

            $result = $this->service->searchGroupes($search, $sort, $order, $page, $perPage, $filters);

            // Ajouter le rôle de l'utilisateur dans chaque groupe
            $userId = AuthMiddleware::getUserIdConnecte();
            if ($userId && !$this->isSuperAdmin()) {
                $pdo = \App\Core\Database::getConnection();
                foreach ($result['data'] as &$groupe) {
                    $sql = "SELECT role FROM adhesions WHERE utilisateur_id = :user_id AND groupe_id = :groupe_id AND statut = 'ACTIF'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['user_id' => $userId, 'groupe_id' => $groupe['id']]);
                    $row = $stmt->fetch();
                    $groupe['user_role'] = $row ? $row['role'] : null;
                }
            }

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
}