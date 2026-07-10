<?php

namespace App\Services;

use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;

class AuthService
{
    private UtilisateurRepository $utilisateurRepo;

    public function __construct()
    {
        $this->utilisateurRepo = new UtilisateurRepository();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function login(string $email, string $motDePasse): ?Utilisateur
    {
        $utilisateur = $this->utilisateurRepo->findByEmail($email);

        if (!$utilisateur) {
            return null;
        }

        if (!$utilisateur->verifierMotDePasse($motDePasse)) {
            return null;
        }

        $_SESSION['user_id'] = $utilisateur->getId();
        $_SESSION['user_prenom'] = $utilisateur->getPrenom();
        $_SESSION['user_nom'] = $utilisateur->getNom();
        $_SESSION['global_role'] = $utilisateur->getGlobalRole() ?? 'USER';

        // Gestion de la langue
        if (!isset($_SESSION['lang'])) {
            $_SESSION['lang'] = 'fr';
        }
        \App\Services\TranslationService::getInstance()->loadLanguage($_SESSION['lang']);

        return $utilisateur;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function estConnecte(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    public static function getUserIdConnecte(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['user_id'] ?? null;
    }

    public static function getGlobalRole(): ?string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['global_role'] ?? 'USER';
    }

    public static function isSuperAdmin(): bool
    {
        return self::getGlobalRole() === 'SUPER_ADMIN';
    }
}
