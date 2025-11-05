<?php
/**
 * Model de Usuário
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {
    protected static $table = 'users';
    protected static $fillable = [
        'name', 'email', 'username', 'password', 'type', 
        'language', 'theme', 'currency', 'is_active', 'two_factor_enabled'
    ];

    /**
     * Busca usuário por email ou username
     */
    public static function findByEmailOrUsername($identifier) {
        self::init();
        $sql = "SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1";
        return self::$db->fetchOne($sql, [$identifier, $identifier]);
    }

    /**
     * Cria novo usuário com senha criptografada
     */
    public static function createUser($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        return self::create($data);
    }

    /**
     * Atualiza senha
     */
    public static function updatePassword($userId, $newPassword) {
        self::init();
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        self::$db->query($sql, [$hashedPassword, $userId]);
        return true;
    }

    /**
     * Atualiza último login
     */
    public static function updateLastLogin($userId) {
        self::init();
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        self::$db->query($sql, [$userId]);
    }

    /**
     * Atualiza preferências
     */
    public static function updatePreferences($userId, $language, $theme, $currency) {
        self::init();
        $sql = "UPDATE users SET language = ?, theme = ?, currency = ?, updated_at = NOW() WHERE id = ?";
        self::$db->query($sql, [$language, $theme, $currency, $userId]);
        return true;
    }

    /**
     * Busca usuários por tipo
     */
    public static function findByType($type) {
        return self::where('type', $type);
    }

    /**
     * Busca vendedores ativos
     */
    public static function getActiveSellers() {
        self::init();
        $sql = "SELECT * FROM users WHERE type = ? AND is_active = 1 ORDER BY name";
        return self::$db->fetchAll($sql, [USER_TYPE_SELLER]);
    }

    /**
     * Busca gerentes ativos
     */
    public static function getActiveManagers() {
        self::init();
        $sql = "SELECT * FROM users WHERE type = ? AND is_active = 1 ORDER BY name";
        return self::$db->fetchAll($sql, [USER_TYPE_MANAGER]);
    }

    /**
     * Ativa/Desativa usuário
     */
    public static function toggleActive($userId) {
        self::init();
        $sql = "UPDATE users SET is_active = NOT is_active, updated_at = NOW() WHERE id = ?";
        self::$db->query($sql, [$userId]);
        return true;
    }

    /**
     * Ativa/Desativa 2FA
     */
    public static function toggle2FA($userId) {
        self::init();
        $sql = "UPDATE users SET two_factor_enabled = NOT two_factor_enabled, updated_at = NOW() WHERE id = ?";
        self::$db->query($sql, [$userId]);
        return true;
    }

    /**
     * Atualiza perfil
     */
    public static function updateProfile($userId, $data) {
        $allowed = ['name', 'email', 'username'];
        $data = array_intersect_key($data, array_flip($allowed));
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return self::update($userId, $data);
    }

    /**
     * Busca usuários com paginação e filtros
     */
    public static function search($search = null, $type = null, $page = 1, $perPage = 20) {
        self::init();
        
        $where = "1=1";
        $params = [];
        
        if ($search) {
            $where .= " AND (name LIKE ? OR email LIKE ? OR username LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($type) {
            $where .= " AND type = ?";
            $params[] = $type;
        }
        
        return self::paginate($page, $perPage, $where, $params);
    }

    /**
     * Estatísticas de usuários
     */
    public static function getStats() {
        self::init();
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN type = " . USER_TYPE_SELLER . " THEN 1 ELSE 0 END) as sellers,
                    SUM(CASE WHEN type = " . USER_TYPE_MANAGER . " THEN 1 ELSE 0 END) as managers,
                    SUM(CASE WHEN type = " . USER_TYPE_ADMIN . " THEN 1 ELSE 0 END) as admins,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
                FROM users";
        return self::$db->fetchOne($sql);
    }
}