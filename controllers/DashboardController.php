<?php
/**
 * Dashboard Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';

class DashboardController extends BaseController {
    
    /**
     * Página principal do dashboard
     */
    public function index() {
        $userType = $this->user['type'];
        $userId = $this->user['id'];
        
        // Estatísticas baseadas no tipo de usuário
        $stats = $this->getStats($userType, $userId);
        
        // Gastos recentes
        $recentExpenses = $this->getRecentExpenses($userType, $userId);
        
        // Dados para gráficos
        $chartData = $this->getChartData($userType, $userId);
        
        // Notificações
        $notifications = $this->getNotifications(5);
        $unreadCount = $this->getUnreadNotificationsCount();
        
        $this->view('dashboard/index', [
            'stats' => $stats,
            'recentExpenses' => $recentExpenses,
            'chartData' => $chartData,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount
        ]);
    }

    /**
     * Obtém estatísticas do dashboard
     */
    private function getStats($userType, $userId) {
        $stats = [];
        
        // Query base depende do tipo de usuário
        $whereClause = $this->getWhereClause($userType, $userId);
        
        // Total de gastos
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_approved,
                    SUM(CASE WHEN status = 'pending' THEN amount_brl ELSE 0 END) as total_pending
                FROM expenses 
                WHERE $whereClause";
        
        $stats['overall'] = $this->db->fetchOne($sql, [$userId]);
        
        // Gastos este mês
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_amount
                FROM expenses 
                WHERE $whereClause 
                AND MONTH(date) = MONTH(CURRENT_DATE())
                AND YEAR(date) = YEAR(CURRENT_DATE())";
        
        $stats['this_month'] = $this->db->fetchOne($sql, [$userId]);
        
        // Gastos esta semana
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_amount
                FROM expenses 
                WHERE $whereClause 
                AND YEARWEEK(date) = YEARWEEK(CURRENT_DATE())";
        
        $stats['this_week'] = $this->db->fetchOne($sql, [$userId]);
        
        // Gastos hoje
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_amount
                FROM expenses 
                WHERE $whereClause 
                AND DATE(date) = CURRENT_DATE()";
        
        $stats['today'] = $this->db->fetchOne($sql, [$userId]);
        
        // Para gerentes e admins: gastos pendentes de aprovação
        if ($userType >= USER_TYPE_MANAGER) {
            $pendingWhere = $userType == USER_TYPE_MANAGER 
                ? "user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . ")" 
                : "1=1";
            
            $sql = "SELECT COUNT(*) as pending_approval 
                    FROM expenses 
                    WHERE status = 'pending' AND $pendingWhere";
            
            $stats['pending_approval'] = $this->db->fetchOne($sql)['pending_approval'];
        }
        
        return $stats;
    }

    /**
     * Obtém gastos recentes
     */
    private function getRecentExpenses($userType, $userId, $limit = 10) {
        $whereClause = $this->getWhereClause($userType, $userId);
        
        $sql = "SELECT e.*, c.name as category_name, u.name as user_name
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.user_id = u.id
                WHERE $whereClause
                ORDER BY e.created_at DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Obtém dados para gráficos
     */
    private function getChartData($userType, $userId) {
        $whereClause = $this->getWhereClause($userType, $userId);
        
        // Gastos por categoria (últimos 30 dias)
        $sql = "SELECT c.name, SUM(e.amount_brl) as total
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE $whereClause
                AND e.status = 'approved'
                AND e.date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
                GROUP BY e.category_id, c.name
                ORDER BY total DESC
                LIMIT 10";
        
        $byCategory = $this->db->fetchAll($sql, [$userId]);
        
        // Gastos por dia (últimos 30 dias)
        $sql = "SELECT DATE(date) as day, SUM(amount_brl) as total
                FROM expenses
                WHERE $whereClause
                AND status = 'approved'
                AND date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
                GROUP BY DATE(date)
                ORDER BY date ASC";
        
        $byDay = $this->db->fetchAll($sql, [$userId]);
        
        // Para gerentes e admins: gastos por usuário
        $byUser = [];
        if ($userType >= USER_TYPE_MANAGER) {
            $userWhere = $userType == USER_TYPE_MANAGER 
                ? "e.user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . ")" 
                : "1=1";
            
            $sql = "SELECT u.name, SUM(e.amount_brl) as total
                    FROM expenses e
                    LEFT JOIN users u ON e.user_id = u.id
                    WHERE $userWhere
                    AND e.status = 'approved'
                    AND e.date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
                    GROUP BY e.user_id, u.name
                    ORDER BY total DESC
                    LIMIT 10";
            
            $byUser = $this->db->fetchAll($sql);
        }
        
        return [
            'by_category' => $byCategory,
            'by_day' => $byDay,
            'by_user' => $byUser
        ];
    }

    /**
     * Define cláusula WHERE baseada no tipo de usuário
     */
    private function getWhereClause($userType, $userId) {
        switch ($userType) {
            case USER_TYPE_SELLER:
                return "user_id = ?";
            
            case USER_TYPE_MANAGER:
                return "(user_id = ? OR user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . "))";
            
            case USER_TYPE_ADMIN:
                return "1=1 OR user_id = ?"; // Admin vê tudo, mas mantém ? para compatibilidade
            
            default:
                return "user_id = ?";
        }
    }
}