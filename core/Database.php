<?php
/**
 * Classe de Conexão com Banco de Dados
 * Kylin Prime - Sistema de Controle de Gastos
 */

class Database {
    private static $instance = null;
    private $connection;
    private $config;

    private function __construct() {
        $this->config = require __DIR__ . '/../config/database.php';
        $this->connect();
    }

    /**
     * Singleton - Retorna instância única
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Conecta ao banco de dados
     */
    private function connect() {
        try {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=%s",
                $this->config['host'],
                $this->config['database'],
                $this->config['charset']
            );

            $this->connection = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );
        } catch (PDOException $e) {
            $this->logError('Database Connection Error: ' . $e->getMessage());
            die('Erro ao conectar com o banco de dados. Verifique as configurações.');
        }
    }

    /**
     * Retorna a conexão PDO
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Executa query com prepared statement
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->logError('Query Error: ' . $e->getMessage() . ' | SQL: ' . $sql);
            throw $e;
        }
    }

    /**
     * Retorna uma única linha
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Retorna todas as linhas
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Retorna o ID do último insert
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    /**
     * Inicia transação
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transação
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Rollback transação
     */
    public function rollback() {
        return $this->connection->rollback();
    }

    /**
     * Loga erros
     */
    private function logError($message) {
        $appConfig = require __DIR__ . '/../config/app.php';
        if (!$appConfig['debug']) {
            $logFile = $appConfig['log_path'] . 'error_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
        }
    }

    /**
     * Previne clonagem
     */
    private function __clone() {}

    /**
     * Previne unserialize
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}