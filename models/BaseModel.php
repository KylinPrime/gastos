<?php
/**
 * Model Base
 * Kylin Prime - Sistema de Controle de Gastos
 */

class BaseModel {
    protected static $db;
    protected static $table;
    protected static $fillable = [];

    /**
     * Inicializa database
     */
    protected static function init() {
        if (!self::$db) {
            self::$db = Database::getInstance();
        }
    }

    /**
     * Busca todos os registros
     */
    public static function all($orderBy = 'id', $direction = 'DESC') {
        self::init();
        $sql = "SELECT * FROM " . static::$table . " ORDER BY $orderBy $direction";
        return self::$db->fetchAll($sql);
    }

    /**
     * Busca por ID
     */
    public static function find($id) {
        self::init();
        $sql = "SELECT * FROM " . static::$table . " WHERE id = ? LIMIT 1";
        return self::$db->fetchOne($sql, [$id]);
    }

    /**
     * Busca com condição
     */
    public static function where($column, $value) {
        self::init();
        $sql = "SELECT * FROM " . static::$table . " WHERE $column = ?";
        return self::$db->fetchAll($sql, [$value]);
    }

    /**
     * Busca um registro com condição
     */
    public static function whereOne($column, $value) {
        self::init();
        $sql = "SELECT * FROM " . static::$table . " WHERE $column = ? LIMIT 1";
        return self::$db->fetchOne($sql, [$value]);
    }

    /**
     * Cria novo registro
     */
    public static function create($data) {
        self::init();
        
        // Filtra apenas campos permitidos
        $data = array_intersect_key($data, array_flip(static::$fillable));
        
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO " . static::$table . " ($columns) VALUES ($placeholders)";
        self::$db->query($sql, array_values($data));
        
        return self::$db->lastInsertId();
    }

    /**
     * Atualiza registro
     */
    public static function update($id, $data) {
        self::init();
        
        // Filtra apenas campos permitidos
        $data = array_intersect_key($data, array_flip(static::$fillable));
        
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "$column = ?";
        }
        
        $sql = "UPDATE " . static::$table . " SET " . implode(', ', $sets) . " WHERE id = ?";
        $values = array_values($data);
        $values[] = $id;
        
        self::$db->query($sql, $values);
        return true;
    }

    /**
     * Deleta registro
     */
    public static function delete($id) {
        self::init();
        $sql = "DELETE FROM " . static::$table . " WHERE id = ?";
        self::$db->query($sql, [$id]);
        return true;
    }

    /**
     * Conta registros
     */
    public static function count($where = null, $params = []) {
        self::init();
        $sql = "SELECT COUNT(*) FROM " . static::$table;
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        $stmt = self::$db->query($sql, $params);
        return $stmt->fetchColumn();
    }

    /**
     * Verifica se existe
     */
    public static function exists($column, $value) {
        return self::count("$column = ?", [$value]) > 0;
    }

    /**
     * Paginação
     */
    public static function paginate($page = 1, $perPage = 20, $where = null, $params = []) {
        self::init();
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT * FROM " . static::$table;
        if ($where) {
            $sql .= " WHERE $where";
        }
        $sql .= " ORDER BY id DESC LIMIT $perPage OFFSET $offset";
        
        $items = self::$db->fetchAll($sql, $params);
        $total = self::count($where, $params);
        
        return [
            'data' => $items,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => ceil($total / $perPage)
        ];
    }
}