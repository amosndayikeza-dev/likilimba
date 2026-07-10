<?php

namespace App\Core;

use App\Services\AuthService;

class RoleMiddleware
{
    /**
     * Vérifie que l'utilisateur connecté a le rôle requis.
     * Les rôles sont stockés en session après la connexion.
     */
    public static function verifier(string $roleRequis): void
    {
        if (!AuthService::estConnecte()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Non authentifié']);
            exit;
        }

        // Récupérer le rôle depuis la session (on le stockera lors du login)
        // Pour l'instant, on simule : si l'utilisateur est connecté, on considère qu'il est GERANT
        // TODO: Charger le rôle depuis la table adhesions lors de la connexion
        $roleSession = $_SESSION['user_role'] ?? 'MEMBRE';

        if ($roleSession !== $roleRequis && $roleSession !== 'SUPER_ADMIN') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Accès interdit. Rôle requis : ' . $roleRequis]);
            exit;
        }
    }
}
