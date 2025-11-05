<?php
/**
 * Report Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Expense.php';

class ReportController extends BaseController {
    
    /**
     * Página de relatórios
     */
    public function index() {
        // Período padrão: mês atual
        $period = $_GET['period'] ?? 'month';
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');
        $categoryId = $_GET['category'] ?? '';
        $userId = $_GET['user'] ?? '';

        // Ajusta datas baseado no período
        switch ($period) {
            case 'today':
                $dateFrom = $dateTo = date('Y-m-d');
                break;
            case 'week':
                $dateFrom = date('Y-m-d', strtotime('monday this week'));
                $dateTo = date('Y-m-d', strtotime('sunday this week'));
                break;
            case 'month':
                $dateFrom = date('Y-m-01');
                $dateTo = date('Y-m-t');
                break;
            case 'year':
                $dateFrom = date('Y-01-01');
                $dateTo = date('Y-12-31');
                break;
        }

        // Filtra por permissão
        $filters = [
            'user_type' => $this->user['type'],
            'user_id' => $this->user['id'],
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category_id' => $categoryId,
            'filter_user_id' => $userId,
            'status' => 'approved' // Apenas aprovados para relatórios
        ];

        // Estatísticas gerais
        $stats = $this->getReportStats($filters);
        
        // Gastos por categoria
        $byCategory = $this->getExpensesByCategory($filters);
        
        // Gastos por usuário (gerentes/admins)
        $byUser = [];
        if ($this->user['type'] >= USER_TYPE_MANAGER) {
            $byUser = $this->getExpensesByUser($filters);
        }
        
        // Gastos por dia/mês
        $timeline = $this->getTimeline($filters, $period);
        
        // Top 10 gastos
        $topExpenses = $this->getTopExpenses($filters);

        // Categorias para filtro
        $categories = Category::getActive();
        
        // Usuários para filtro
        $users = [];
        if ($this->user['type'] >= USER_TYPE_MANAGER) {
            $users = $this->user['type'] == USER_TYPE_MANAGER 
                ? User::findByType(USER_TYPE_SELLER)
                : User::all('name', 'ASC');
        }

        $this->view('reports/index', [
            'stats' => $stats,
            'byCategory' => $byCategory,
            'byUser' => $byUser,
            'timeline' => $timeline,
            'topExpenses' => $topExpenses,
            'period' => $period,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'categories' => $categories,
            'users' => $users,
            'filters' => $filters
        ]);
    }

    /**
     * Exporta relatório para PDF
     */
    public function exportPDF() {
        // Implementação futura com biblioteca TCPDF ou DOMPDF
        $this->redirect('/reports', 'Funcionalidade em desenvolvimento', 'info');
    }

    /**
     * Exporta relatório para Excel
     */
    public function exportExcel() {
        // Busca dados
        $filters = $this->getFiltersFromRequest();
        $expenses = Expense::listWithFilters($filters, 1, 10000);

        // Cria CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=relatorio_gastos_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Cabeçalhos
        fputcsv($output, [
            'ID',
            'Título',
            'Categoria',
            'Usuário',
            'Data',
            'Valor',
            'Moeda',
            'Valor BRL',
            'Status',
            'Aprovado Por',
            'Data Aprovação'
        ], ';');

        // Dados
        foreach ($expenses['data'] as $expense) {
            fputcsv($output, [
                $expense['id'],
                $expense['title'],
                $expense['category_name'],
                $expense['user_name'],
                date('d/m/Y', strtotime($expense['date'])),
                number_format($expense['amount'], 2, ',', '.'),
                $expense['currency'],
                number_format($expense['amount_brl'], 2, ',', '.'),
                $this->lang['status_' . $expense['status']],
                $expense['approver_name'] ?? '',
                $expense['approved_at'] ? date('d/m/Y H:i', strtotime($expense['approved_at'])) : ''
            ], ';');
        }

        fclose($output);
        exit;
    }

    /**
     * Estatísticas do relatório
     */
    private function getReportStats($filters) {
        $whereClause = $this->buildWhereClause($filters);
        $params = $this->buildParams($filters);

        $sql = "SELECT 
                    COUNT(*) as total_expenses,
                    SUM(amount_brl) as total_amount,
                    AVG(amount_brl) as avg_amount,
                    MIN(amount_brl) as min_amount,
                    MAX(amount_brl) as max_amount,
                    COUNT(DISTINCT user_id) as total_users,
                    COUNT(DISTINCT category_id) as total_categories
                FROM expenses
                WHERE $whereClause";

        return $this->db->fetchOne($sql, $params);
    }

    /**
     * Gastos por categoria
     */
    private function getExpensesByCategory($filters) {
        $whereClause = $this->buildWhereClause($filters);
        $params = $this->buildParams($filters);

        $sql = "SELECT 
                    c.name,
                    c.color,
                    COUNT(e.id) as count,
                    SUM(e.amount_brl) as total,
                    AVG(e.amount_brl) as average
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE $whereClause
                GROUP BY e.category_id, c.name, c.color
                ORDER BY total DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Gastos por usuário
     */
    private function getExpensesByUser($filters) {
        $whereClause = $this->buildWhereClause($filters);
        $params = $this->buildParams($filters);

        $sql = "SELECT 
                    u.name,
                    u.type,
                    COUNT(e.id) as count,
                    SUM(e.amount_brl) as total,
                    AVG(e.amount_brl) as average
                FROM expenses e
                LEFT JOIN users u ON e.user_id = u.id
                WHERE $whereClause
                GROUP BY e.user_id, u.name, u.type
                ORDER BY total DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Timeline de gastos
     */
    private function getTimeline($filters, $period) {
        $whereClause = $this->buildWhereClause($filters);
        $params = $this->buildParams($filters);

        $groupBy = match($period) {
            'today', 'week' => 'DATE(e.date)',
            'month' => 'DATE(e.date)',
            'year' => 'DATE_FORMAT(e.date, "%Y-%m")',
            default => 'DATE(e.date)'
        };

        $sql = "SELECT 
                    $groupBy as period,
                    COUNT(e.id) as count,
                    SUM(e.amount_brl) as total
                FROM expenses e
                WHERE $whereClause
                GROUP BY period
                ORDER BY period ASC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Top 10 gastos
     */
    private function getTopExpenses($filters) {
        $whereClause = $this->buildWhereClause($filters);
        $params = $this->buildParams($filters);

        $sql = "SELECT 
                    e.*,
                    c.name as category_name,
                    u.name as user_name
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.user_id = u.id
                WHERE $whereClause
                ORDER BY e.amount_brl DESC
                LIMIT 10";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Constrói cláusula WHERE
     */
    private function buildWhereClause($filters) {
        $where = [];

        // Filtro por permissão
        switch ($filters['user_type']) {
            case USER_TYPE_SELLER:
                $where[] = "e.user_id = ?";
                break;
            case USER_TYPE_MANAGER:
                $where[] = "(e.user_id = ? OR e.user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . "))";
                break;
            case USER_TYPE_ADMIN:
                $where[] = "1=1";
                break;
        }

        // Período
        if (!empty($filters['date_from'])) {
            $where[] = "e.date >= ?";
        }
        if (!empty($filters['date_to'])) {
            $where[] = "e.date <= ?";
        }

        // Categoria
        if (!empty($filters['category_id'])) {
            $where[] = "e.category_id = ?";
        }

        // Usuário específico
        if (!empty($filters['filter_user_id'])) {
            $where[] = "e.user_id = ?";
        }

        // Status
        if (!empty($filters['status'])) {
            $where[] = "e.status = ?";
        }

        return implode(' AND ', $where);
    }

    /**
     * Constrói array de parâmetros
     */
    private function buildParams($filters) {
        $params = [];

        // User ID (para vendedor/gerente)
        if ($filters['user_type'] != USER_TYPE_ADMIN) {
            $params[] = $filters['user_id'];
        }

        // Datas
        if (!empty($filters['date_from'])) {
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $params[] = $filters['date_to'];
        }

        // Categoria
        if (!empty($filters['category_id'])) {
            $params[] = $filters['category_id'];
        }

        // Usuário específico
        if (!empty($filters['filter_user_id'])) {
            $params[] = $filters['filter_user_id'];
        }

        // Status
        if (!empty($filters['status'])) {
            $params[] = $filters['status'];
        }

        return $params;
    }

    /**
     * Obtém filtros da requisição
     */
    private function getFiltersFromRequest() {
        $period = $_GET['period'] ?? 'month';
        
        switch ($period) {
            case 'today':
                $dateFrom = $dateTo = date('Y-m-d');
                break;
            case 'week':
                $dateFrom = date('Y-m-d', strtotime('monday this week'));
                $dateTo = date('Y-m-d', strtotime('sunday this week'));
                break;
            case 'month':
                $dateFrom = date('Y-m-01');
                $dateTo = date('Y-m-t');
                break;
            case 'year':
                $dateFrom = date('Y-01-01');
                $dateTo = date('Y-12-31');
                break;
            default:
                $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
                $dateTo = $_GET['date_to'] ?? date('Y-m-t');
        }

        return [
            'user_type' => $this->user['type'],
            'user_id' => $this->user['id'],
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category_id' => $_GET['category'] ?? '',
            'filter_user_id' => $_GET['user'] ?? '',
            'status' => 'approved'
        ];
    }
}