<?php

namespace app\Core;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $config = require BASE_PATH . '/config/database.php';

        try {
            $this->conn = new PDO(
                "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}",
                $config['user'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            // Sincroniza o fuso horário da sessão MySQL com o fuso horário do PHP
            $this->conn->exec("SET time_zone = " . $this->conn->quote(date('P')));
        } catch (PDOException $e) {
            error_log('[Database] Connection error: ' . $e->getMessage());
            http_response_code(500);
            die('Erro ao conectar ao banco de dados. Verifique o arquivo .env e as configurações do servidor.');
        }
    }

    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }
}
