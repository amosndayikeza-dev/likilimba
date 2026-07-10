<?php

namespace App\Core;

class AuthMiddleware
{
    /**
     * Vérifie si l'utilisateur est connecté.
     * Si non, renvoie une erreur 401 ou redirige vers le login.
     */
    public static function verifier(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            // Si c'est une requête AJAX/API, on renvoie du JSON
            if (strpos($_SERVER['REQUEST_URI'], '/api/') === 0) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Non authentifié. Veuillez vous connecter.'
                ]);
                exit;
            }

            // Sinon, rediriger vers la page de login
            header('Location: /login');
            exit;
        }
    }

    public static function getUserIdConnecte(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['user_id'] ?? null;
    }
}
