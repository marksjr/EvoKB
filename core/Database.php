<?php

namespace Core;

use PDO;
use PDOException;

class Database
{
    private static $instance = null;

    public static function getInstance()
    {
        if (self::$instance === null) {
            // Pegar configurações globais (assumindo que o config/db.php define constantes)
            require_once __DIR__ . '/../config/db.php';

            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                error_log("Erro na conexão com o banco de dados: " . $e->getMessage());
                http_response_code(503);
                die("Erro interno do servidor. Tente novamente mais tarde.");
            }
        }
        return self::$instance;
    }
}
