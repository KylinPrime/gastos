<?php
/**
 * Classe de Gestão de Sessões Seguras
 * Kylin Prime - Sistema de Controle de Gastos
 */

class Session {
    private static $started = false;
    private static $db;

    /**
     * Inicia a sessão de forma segura
     */
    public static function start() {
        if (self::$started) {
            return;
        }

        self::$db = Database::getInstance();

        // Configurações de segurança
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.cookie_samesite', 'Strict');

        session_name('KYLIN_SESSION');
        
        $appConfig = require __DIR__ . '/../config/app.php';
        session_set_cookie_params([
            'lifetime' => $appConfig['session_lifetime'],
            'path' => $appConfig['base_path'],
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        session_start();
        self::$started = true;

        // Regenera ID periodicamente
        if (!self::has('last_regeneration')) {
            self::regenerate();
        } elseif (time() - self::get('last_regeneration') > 1800) { // 30 minutos
            self::regenerate();
        }

        // Valida sessão
        self::validateSession();
    }

    /**
     * Regenera o ID da sessão
     */
    public static function regenerate() {
        session_regenerate_id(true);
        self::set('last_regeneration', time());
        self::set('user_ip', self::getClientIP());
        self::set('user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    /**
     * Valida a sessão contra hijacking
     */
    private static function validateSession() {
        if (self::has('user_ip') && self::get('user_ip') !== self::getClientIP()) {
            self::destroy();
            return false;
        }

        if (self::has('user_agent') && self::get('user_agent') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            self::destroy();
            return false;
        }

        // Verifica timeout
        if (self::has('last_activity')) {
            $appConfig = require __DIR__ . '/../config/app.php';
            if (time() - self::get('last_activity') > $appConfig['session_lifetime']) {
                self::destroy();
                return false;
            }
        }

        self::set('last_activity', time());
        return true;
    }

    /**
     * Define um valor na sessão
     */
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
        
        // Salva no banco se for sessão de usuário autenticado
        if ($key === 'user_id') {
            self::saveToDatabase();
        }
    }

    /**
     * Obtém um valor da sessão
     */
    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Verifica se existe uma chave
     */
    public static function has($key) {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove uma chave da sessão
     */
    public static function remove($key) {
        unset($_SESSION[$key]);
    }

    /**
     * Destrói a sessão
     */
    public static function destroy() {
        // Remove do banco
        if (self::has('session_token')) {
            self::removeFromDatabase();
        }

        $_SESSION = [];
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
        self::$started = false;
    }

    /**
     * Salva sessão no banco de dados
     */
    private static function saveToDatabase() {
        if (!self::has('user_id')) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        self::set('session_token', $token);

        $sql = "INSERT INTO sessions (user_id, token, ip_address, user_agent, last_activity, expires_at) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    token = VALUES(token),
                    last_activity = VALUES(last_activity),
                    expires_at = VALUES(expires_at)";

        $appConfig = require __DIR__ . '/../config/app.php';
        $expiresAt = date('Y-m-d H:i:s', time() + $appConfig['session_lifetime']);

        self::$db->query($sql, [
            self::get('user_id'),
            $token,
            self::getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            date('Y-m-d H:i:s'),
            $expiresAt
        ]);
    }

    /**
     * Remove sessão do banco de dados
     */
    private static function removeFromDatabase() {
        $sql = "DELETE FROM sessions WHERE token = ?";
        self::$db->query($sql, [self::get('session_token')]);
    }

    /**
     * Limpa sessões expiradas
     */
    public static function cleanExpiredSessions() {
        $sql = "DELETE FROM sessions WHERE expires_at < NOW()";
        self::$db->query($sql);
    }

    /**
     * Obtém o IP do cliente
     */
    private static function getClientIP() {
        $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }

    /**
     * Verifica se usuário está autenticado
     */
    public static function isAuthenticated() {
        return self::has('user_id') && self::has('session_token');
    }

    /**
     * Obtém dados do usuário da sessão
     */
    public static function getUser() {
        if (!self::isAuthenticated()) {
            return null;
        }

        return [
            'id' => self::get('user_id'),
            'name' => self::get('user_name'),
            'email' => self::get('user_email'),
            'type' => self::get('user_type'),
            'language' => self::get('user_language', 'pt_BR'),
            'theme' => self::get('user_theme', 'sunset'),
            'currency' => self::get('user_currency', 'BRL')
        ];
    }
}