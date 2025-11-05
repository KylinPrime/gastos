<?php
/**
 * Controller Base
 * Kylin Prime - Sistema de Controle de Gastos
 */

class BaseController {
    protected $db;
    protected $user;
    protected $lang;
    protected $config;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->user = Auth::user();
        $this->config = require __DIR__ . '/../config/app.php';
        
        // Carrega idioma do usuário
        $language = $this->user['language'] ?? $this->config['default_language'];
        $this->lang = require __DIR__ . '/../languages/' . $language . '.php';
    }

    /**
     * Renderiza uma view
     */
    protected function view($view, $data = []) {
        // Adiciona variáveis globais
        $data['user'] = $this->user;
        $data['lang'] = $this->lang;
        $data['config'] = $this->config;
        
        // Extrai variáveis para o escopo da view
        extract($data);
        
        // Verifica se precisa de layout
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View não encontrada: $view");
        }
    }

    /**
     * Retorna JSON
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redireciona
     */
    protected function redirect($uri, $message = null, $type = 'success') {
        if ($message) {
            Session::set($type, $message);
        }
        Router::redirect($uri);
    }

    /**
     * Verifica permissão
     */
    protected function checkPermission($permission) {
        if (!Auth::can($permission)) {
            $this->redirect('/dashboard', 'Você não tem permissão para esta ação', 'error');
        }
    }

    /**
     * Obtém notificações do usuário
     */
    protected function getNotifications($limit = 10) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?";
        return $this->db->fetchAll($sql, [$this->user['id'], $limit]);
    }

    /**
     * Obtém contagem de notificações não lidas
     */
    protected function getUnreadNotificationsCount() {
        $sql = "SELECT COUNT(*) FROM notifications 
                WHERE user_id = ? AND is_read = 0";
        $stmt = $this->db->query($sql, [$this->user['id']]);
        return $stmt->fetchColumn();
    }

    /**
     * Cria notificação
     */
    protected function createNotification($userId, $type, $title, $message, $link = null) {
        $sql = "INSERT INTO notifications (user_id, type, title, message, link, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $this->db->query($sql, [$userId, $type, $title, $message, $link]);
    }

    /**
     * Formata moeda
     */
    protected function formatCurrency($amount, $currency = 'BRL') {
        $symbols = $this->config['currency_symbols'];
        $symbol = $symbols[$currency] ?? '';
        return $symbol . ' ' . number_format($amount, 2, ',', '.');
    }

    /**
     * Formata data
     */
    protected function formatDate($date, $format = 'd/m/Y') {
        return date($format, strtotime($date));
    }

    /**
     * Formata data e hora
     */
    protected function formatDateTime($datetime, $format = 'd/m/Y H:i') {
        return date($format, strtotime($datetime));
    }

    /**
     * Obtém nome do tipo de usuário
     */
    protected function getUserTypeName($type) {
        $types = [
            USER_TYPE_SELLER => $this->lang['seller'],
            USER_TYPE_MANAGER => $this->lang['manager'],
            USER_TYPE_ADMIN => $this->lang['admin']
        ];
        return $types[$type] ?? '';
    }

    /**
     * Obtém badge de status
     */
    protected function getStatusBadge($status) {
        $badges = [
            'pending' => '<span class="badge badge-warning">' . $this->lang['status_pending'] . '</span>',
            'approved' => '<span class="badge badge-success">' . $this->lang['status_approved'] . '</span>',
            'rejected' => '<span class="badge badge-danger">' . $this->lang['status_rejected'] . '</span>'
        ];
        return $badges[$status] ?? '';
    }
}