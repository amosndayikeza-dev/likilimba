<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Services\AuthService;

class AuthController extends BaseController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function formulaire(): void
    {
        if (AuthService::estConnecte()) {
            header('Location: /dashboard');
            exit;
        }
        $this->renderPartial('auth/login');
    }

    public function login(): void
    {
        $isJson = isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
        
        if ($isJson) {
            $input = json_decode(file_get_contents('php://input'), true);
            $email = $input['email'] ?? '';
            $motDePasse = $input['mot_de_passe'] ?? '';
        } else {
            $email = $_POST['email'] ?? '';
            $motDePasse = $_POST['mot_de_passe'] ?? '';
        }

        if (empty($email) || empty($motDePasse)) {
            if ($isJson) {
                $this->jsonResponse(['success' => false, 'error' => 'Email et mot de passe requis.'], 400);
                return;
            }
            $this->renderPartial('auth/login', ['error' => 'Veuillez remplir tous les champs.']);
            return;
        }

        $utilisateur = $this->authService->login($email, $motDePasse);

        if ($utilisateur) {
            if ($isJson) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Connexion réussie.',
                    'data' => [
                        'id' => $utilisateur->getId(),
                        'prenom' => $utilisateur->getPrenom(),
                        'nom' => $utilisateur->getNom(),
                        'email' => $utilisateur->getEmail()
                    ]
                ]);
                return;
            }
            header('Location: /dashboard');
            exit;
        } else {
            if ($isJson) {
                $this->jsonResponse(['success' => false, 'error' => 'Email ou mot de passe incorrect.'], 401);
                return;
            }
            $this->renderPartial('auth/login', ['error' => 'Email ou mot de passe incorrect.']);
        }
    }

    public function logout(): void
    {
        $this->authService->logout();
        header('Location: /login');
        exit;
    }

    public function me(): void
    {
        if (!AuthService::estConnecte()) {
            $this->jsonResponse(['success' => false, 'error' => 'Non connecté'], 401);
            return;
        }

        $repo = new \App\Repositories\UtilisateurRepository();
        $user = $repo->findByIdObject(AuthService::getUserIdConnecte());

        if (!$user) {
            $this->jsonResponse(['success' => false, 'error' => 'Utilisateur introuvable'], 404);
            return;
        }

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'id' => $user->getId(),
                'prenom' => $user->getPrenom(),
                'nom' => $user->getNom(),
                'email' => $user->getEmail(),
                'telephone' => $user->getTelephone()
            ]
        ]);
    }
}
