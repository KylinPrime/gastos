<?php
/**
 * Sistema de Autenticação
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/../models/User.php';

class Auth {
    private static $db;
    private static $config;

    /**
     * Inicializa Auth
     */
    private static function init() {
        if (!self::$db) {
            self::$db = Database::getInstance();
            self::$config = require __DIR__ . '/../config/app.php';
        }
    }

    /**
     * Realiza login
     */
    public static function login($identifier, $password, $remember = false) {
        self::init();

        // Verifica tentativas de login
        if (self::isBruteForceProtected($identifier)) {
            return [
                'success' => false,
                'message' => 'Muitas tentativas falhadas. Tente novamente em ' . 
                            self::$config['lockout_time'] / 60 . ' minutos.'
            ];
        }

        // Busca usuário por email ou username
        $user = User::findByEmailOrUsername($identifier);

        if (!$user) {
            self::registerFailedAttempt($identifier);
            return [
                'success' => false,
                'message' => 'Credenciais inválidas'
            ];
        }

        // Verifica se usuário está ativo
        if (!$user['is_active']) {
            return [
                'success' => false,
                'message' => 'Conta desativada. Contate o administrador.'
            ];
        }

        // Verifica senha
        if (!password_verify($password, $user['password'])) {
            self::registerFailedAttempt($identifier);
            return [
                'success' => false,
                'message' => 'Credenciais inválidas'
            ];
        }

        // Limpa tentativas falhadas
        self::clearFailedAttempts($identifier);

        // Verifica se precisa de 2FA
        if ($user['two_factor_enabled'] || 
            (self::$config['enable_2fa'] && 
             self::$config['2fa_required_for_admin'] && 
             $user['type'] == USER_TYPE_ADMIN)) {
            
            // Gera código 2FA
            $code = self::generate2FACode();
            self::save2FACode($user['id'], $code);

            Session::set('2fa_user_id', $user['id']);
            Session::set('2fa_required', true);

            return [
                'success' => true,
                'requires_2fa' => true,
                'message' => 'Código de verificação enviado'
            ];
        }

        // Login bem-sucedido
        self::createSession($user);
        self::logAudit($user['id'], AUDIT_LOGIN);

        // Atualiza último login
        User::updateLastLogin($user['id']);

        return [
            'success' => true,
            'user' => $user,
            'message' => 'Login realizado com sucesso'
        ];
    }

    /**
     * Verifica código 2FA
     */
    public static function verify2FA($code) {
        self::init();

        if (!Session::has('2fa_user_id')) {
            return [
                'success' => false,
                'message' => 'Sessão inválida'
            ];
        }

        $userId = Session::get('2fa_user_id');
        $stored = self::get2FACode($userId);

        if (!$stored || $stored['code'] !== $code) {
            return [
                'success' => false,
                'message' => 'Código inválido'
            ];
        }

        // Verifica expiração (5 minutos)
        $created = strtotime($stored['created_at']);
        if (time() - $created > 300) {
            return [
                'success' => false,
                'message' => 'Código expirado'
            ];
        }

        // Remove código usado
        self::delete2FACode($userId);

        // Busca usuário e cria sessão
        $user = User::find($userId);
        self::createSession($user);
        self::logAudit($userId, AUDIT_LOGIN);
        User::updateLastLogin($userId);

        Session::remove('2fa_user_id');
        Session::remove('2fa_required');

        return [
            'success' => true,
            'user' => $user,
            'message' => 'Login realizado com sucesso'
        ];
    }

    /**
     * Cria sessão do usuário
     */
    private static function createSession($user) {
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user_name', $user['name']);
        Session::set('user_email', $user['email']);
        Session::set('user_type', $user['type']);
        Session::set('user_language', $user['language']);
        Session::set('user_theme', $user['theme']);
        Session::set('user_currency', $user['currency']);
        Session::set('authenticated', true);
    }

    /**
     * Realiza logout
     */
    public static function logout() {
        self::init();

        if (Session::isAuthenticated()) {
            $userId = Session::get('user_id');
            self::logAudit($userId, AUDIT_LOGOUT);
        }

        Session::destroy();

        return [
            'success' => true,
            'message' => 'Logout realizado com sucesso'
        ];
    }

    /**
     * Verifica se usuário está autenticado
     */
    public static function check() {
        return Session::isAuthenticated();
    }

    /**
     * Retorna usuário atual
     */
    public static function user() {
        if (!self::check()) {
            return null;
        }
        return Session::getUser();
    }

    /**
     * Verifica se usuário tem permissão
     */
    public static function can($permission) {
        global $USER_PERMISSIONS;
        
        $user = self::user();
        if (!$user) {
            return false;
        }

        $userType = $user['type'];
        return in_array($permission, $USER_PERMISSIONS[$userType] ?? []);
    }

    /**
     * Registra tentativa falhada
     */
    private static function registerFailedAttempt($identifier) {
        $key = 'login_attempts_' . md5($identifier);
        $attempts = Session::get($key, 0) + 1;
        Session::set($key, $attempts);
        Session::set($key . '_time', time());
    }

    /**
     * Limpa tentativas falhadas
     */
    private static function clearFailedAttempts($identifier) {
        $key = 'login_attempts_' . md5($identifier);
        Session::remove($key);
        Session::remove($key . '_time');
    }

    /**
     * Verifica proteção contra força bruta
     */
    private static function isBruteForceProtected($identifier) {
        $key = 'login_attempts_' . md5($identifier);
        $attempts = Session::get($key, 0);

        if ($attempts >= self::$config['max_login_attempts']) {
            $lastTime = Session::get($key . '_time', 0);
            if (time() - $lastTime < self::$config['lockout_time']) {
                return true;
            }
            self::clearFailedAttempts($identifier);
        }

        return false;
    }

    /**
     * Gera código 2FA
     */
    private static function generate2FACode() {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Salva código 2FA
     */
    private static function save2FACode($userId, $code) {
        $sql = "INSERT INTO two_factor_codes (user_id, code, created_at) 
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE code = VALUES(code), created_at = VALUES(created_at)";
        self::$db->query($sql, [$userId, $code]);
    }

    /**
     * Busca código 2FA
     */
    private static function get2FACode($userId) {
        $sql = "SELECT code, created_at FROM two_factor_codes WHERE user_id = ?";
        return self::$db->fetchOne($sql, [$userId]);
    }

    /**
     * Deleta código 2FA
     */
    private static function delete2FACode($userId) {
        $sql = "DELETE FROM two_factor_codes WHERE user_id = ?";
        self::$db->query($sql, [$userId]);
    }

    /**
     * Registra log de auditoria
     */
    private static function logAudit($userId, $action, $details = null) {
        $appConfig = require __DIR__ . '/../config/app.php';
        if (!$appConfig['enable_audit_logs']) {
            return;
        }

        $sql = "INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";

        self::$db->query($sql, [
            $userId,
            $action,
            $details ? json_encode($details) : null,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }

    /**
     * Middleware de autenticação
     */
    public static function middleware() {
        if (!self::check()) {
            header('Location: /gastos/login');
            exit;
        }
    }

    /**
     * Middleware de permissão
     */
    public static function requirePermission($permission) {
        self::middleware();
        
        if (!self::can($permission)) {
            http_response_code(403);
            die('Acesso negado');
        }
    }
}