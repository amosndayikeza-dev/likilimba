<?php

namespace App\Config;

class Config
{
    public static function get(string $key): mixed
    {
        // Si le fichier config.local.php existe, l'utiliser
        $localConfigFile = __DIR__ . '/config.local.php';
        if (file_exists($localConfigFile)) {
            $config = require $localConfigFile;
            return $config[$key] ?? null;
        }

        // Sinon, valeurs par défaut (pour une installation immédiate)
        $config = [
            'db.host' => 'localhost',
            'db.name' => 'likilimba_db',
            'db.user' => 'root',
            'db.pass' => '',
            'db.charset' => 'utf8mb4'
        ];

        return $config[$key] ?? null;
    }
}
