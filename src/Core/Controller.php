<?php

namespace App\Core;

class Controller
{
    // Méthode utilitaire pour renvoyer du JSON (API)
    protected function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Pour charger une vue simple
    protected function view(string $path, array $variables = []): void
    {
        extract($variables);
        $file = __DIR__ . '/../Views/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
        } else {
            throw new \Exception("Vue introuvable : $path");
        }
    }
}
