<?php

namespace App\Core;

use App\Config\Config;
use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            try {
                $host = Config::get('db.host');
                $name = Config::get('db.name');
                $user = Config::get('db.user');
                $pass = Config::get('db.pass');
                $charset = Config::get('db.charset');

                $dsn = "mysql:host=$host;dbname=$name;charset=$charset";
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            } catch (PDOException $e) {
                die("Erreur de connexion à la base de données : " . $e->getMessage());
            }
        }
        return self::$instance;
    }
}