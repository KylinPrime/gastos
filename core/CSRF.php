<?php
/**
 * Proteção CSRF (Cross-Site Request Forgery)
 * Kylin Prime - Sistema de Controle de Gastos
 */

class CSRF {
    /**
     * Gera um token CSRF
     */
    public static function generateToken() {
        if (!Session::has('csrf_token') || self::isTokenExpired()) {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
            Session::set('csrf_token_time', time());
        }
        return Session::get('csrf_token');
    }

    /**
     * Valida o token CSRF
     */
    public static function validateToken($token) {
        if (!Session::has('csrf_token')) {
            return false;
        }

        if (self::isTokenExpired()) {
            return false;
        }

        return hash_equals(Session::get('csrf_token'), $token);
    }

    /**
     * Verifica se o token expirou
     */
    private static function isTokenExpired() {
        if (!Session::has('csrf_token_time')) {
            return true;
        }

        // Token válido por 2 horas
        return (time() - Session::get('csrf_token_time')) > 7200;
    }

    /**
     * Gera campo hidden para formulários
     */
    public static function field() {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Gera meta tag para AJAX
     */
    public static function metaTag() {
        $token = self::generateToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
    }

    /**
     * Verifica token da requisição
     */
    public static function verify() {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        
        if (!$token || !self::validateToken($token)) {
            http_response_code(403);
            die(json_encode([
                'success' => false,
                'message' => 'Token CSRF inválido ou expirado'
            ]));
        }
        
        return true;
    }
}