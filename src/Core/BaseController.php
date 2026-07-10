<?php

namespace App\Core;

use App\Services\AuthService;

use App\Core\AuthMiddleware;
use App\Core\Database;

abstract class BaseController
{
    protected function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function render(string $viewPath, array $variables = []): void
    {
        extract($variables);
        ob_start();
        $viewFile = __DIR__ . "/../Views/$viewPath.php";
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            throw new \Exception("Vue introuvable : $viewPath");
        }
        $content = ob_get_clean();
        require_once __DIR__ . '/../Views/layouts/main.php';
    }

    protected function view(string $viewPath, array $variables = []): void
    {
        $this->render($viewPath, $variables);
    }

    protected function renderPartial(string $viewPath, array $variables = []): void
    {
        extract($variables);
        $viewFile = __DIR__ . "/../Views/$viewPath.php";
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            throw new \Exception("Vue introuvable : $viewPath");
        }
    }

    protected function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }

    // =============================================
    // MÉTHODES DE GESTION DES PERMISSIONS (RBAC)
    // =============================================

    /**
     * Vérifie si l'utilisateur est un Super Admin
     */
    protected function isSuperAdmin(): bool
    {
        return AuthService::isSuperAdmin();
    }

    /**
     * Vérifie et bloque si l'utilisateur n'est pas Super Admin
     */
    protected function checkSuperAdmin(): void
    {
        if (!$this->isSuperAdmin()) {
            $this->jsonResponse([
                'success' => false,
                'error' => 'Accès non autorisé. Vous devez être Super Admin.'
            ], 403);
            exit;
        }
    }

    /**
     * Vérifie si l'utilisateur est Gérant du groupe (ou Super Admin)
     */
    protected function isGerant(int $groupeId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userId = AuthMiddleware::getUserIdConnecte();
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM adhesions 
                WHERE utilisateur_id = :user_id 
                  AND groupe_id = :groupe_id 
                  AND role = 'GERANT' 
                  AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'groupe_id' => $groupeId
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Vérifie et bloque si l'utilisateur n'est pas Gérant du groupe
     */
    protected function checkGerant(int $groupeId): void
    {
        if (!$this->isGerant($groupeId)) {
            $this->jsonResponse([
                'success' => false,
                'error' => 'Accès non autorisé. Vous devez être Gérant de ce groupe.'
            ], 403);
            exit;
        }
    }

    /**
     * Vérifie si l'utilisateur est Membre du groupe (ou Gérant, ou Super Admin)
     */
    protected function isMembre(int $groupeId): bool
    {
        if ($this->isSuperAdmin() || $this->isGerant($groupeId)) {
            return true;
        }

        $userId = AuthMiddleware::getUserIdConnecte();
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM adhesions 
                WHERE utilisateur_id = :user_id 
                  AND groupe_id = :groupe_id 
                  AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'groupe_id' => $groupeId
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Vérifie et bloque si l'utilisateur n'est pas Membre du groupe
     */
    protected function checkMembre(int $groupeId): void
    {
        if (!$this->isMembre($groupeId)) {
            $this->jsonResponse([
                'success' => false,
                'error' => 'Accès non autorisé. Vous devez être membre de ce groupe.'
            ], 403);
            exit;
        }
    }

    /**
     * Récupère le rôle d'un utilisateur dans un groupe
     */
    protected function getRoleInGroup(int $groupeId): ?string
    {
        $userId = AuthMiddleware::getUserIdConnecte();
        if (!$userId) return null;

        if ($this->isSuperAdmin()) {
            return 'SUPER_ADMIN';
        }

        $pdo = Database::getConnection();
        $sql = "SELECT role FROM adhesions 
                WHERE utilisateur_id = :user_id 
                  AND groupe_id = :groupe_id 
                  AND statut = 'ACTIF'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'groupe_id' => $groupeId
        ]);
        $data = $stmt->fetch();
        return $data ? $data['role'] : null;
    }
}
