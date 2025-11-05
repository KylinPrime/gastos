<?php
/**
 * Model de Gastos
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseModel.php';

class Expense extends BaseModel {
    protected static $table = 'expenses';
    protected static $fillable = [
        'user_id', 'category_id', 'title', 'description', 'amount', 
        'currency', 'amount_brl', 'date', 'status', 'approved_by', 
        'approved_at', 'rejection_reason', 'is_recurring', 'recurring_id'
    ];

    /**
     * Cria gasto com conversão de moeda
     */
    public static function createExpense($data, $exchangeRate = 1) {
        // Calcula amount_brl
        if ($data['currency'] === 'BRL') {
            $data['amount_brl'] = $data['amount'];
        } else {
            $data['amount_brl'] = $data['amount'] * $exchangeRate;
        }

        $data['status'] = EXPENSE_STATUS_PENDING;
        $data['can_edit'] = true;
        $data['created_at'] = date('Y-m-d H:i:s');

        return self::create($data);
    }

    /**
     * Busca gastos com joins
     */
    public static function getWithDetails($expenseId) {
        self::init();
        $sql = "SELECT e.*, 
                       c.name as category_name,
                       u.name as user_name,
                       u.type as user_type,
                       approver.name as approver_name
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.user_id = u.id
                LEFT JOIN users approver ON e.approved_by = approver.id
                WHERE e.id = ?";
        
        return self::$db->fetchOne($sql, [$expenseId]);
    }

    /**
     * Lista gastos com filtros
     */
    public static function listWithFilters($filters = [], $page = 1, $perPage = 20) {
        self::init();
        
        $where = [];
        $params = [];

        // Filtro por usuário (baseado em permissões)
        if (isset($filters['user_type'])) {
            switch ($filters['user_type']) {
                case USER_TYPE_SELLER:
                    $where[] = "e.user_id = ?";
                    $params[] = $filters['user_id'];
                    break;
                
                case USER_TYPE_MANAGER:
                    $where[] = "(e.user_id = ? OR e.user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . "))";
                    $params[] = $filters['user_id'];
                    break;
                
                case USER_TYPE_ADMIN:
                    // Admin vê tudo, sem filtro
                    break;
            }
        }

        // Filtro por status
        if (!empty($filters['status'])) {
            $where[] = "e.status = ?";
            $params[] = $filters['status'];
        }

        // Filtro por categoria
        if (!empty($filters['category_id'])) {
            $where[] = "e.category_id = ?";
            $params[] = $filters['category_id'];
        }

        // Filtro por período
        if (!empty($filters['date_from'])) {
            $where[] = "e.date >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "e.date <= ?";
            $params[] = $filters['date_to'];
        }

        // Filtro por usuário específico (para gerentes/admins)
        if (!empty($filters['filter_user_id'])) {
            $where[] = "e.user_id = ?";
            $params[] = $filters['filter_user_id'];
        }

        // Busca por texto
        if (!empty($filters['search'])) {
            $where[] = "(e.title LIKE ? OR e.description LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = !empty($where) ? implode(' AND ', $where) : '1=1';
        
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT e.*, 
                       c.name as category_name,
                       u.name as user_name,
                       u.type as user_type
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.user_id = u.id
                WHERE $whereClause
                ORDER BY e.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = self::$db->fetchAll($sql, $params);

        // Total de registros
        $countSql = "SELECT COUNT(*) FROM expenses e WHERE $whereClause";
        array_pop($params); // Remove LIMIT
        array_pop($params); // Remove OFFSET
        $stmt = self::$db->query($countSql, $params);
        $total = $stmt->fetchColumn();

        return [
            'data' => $items,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => ceil($total / $perPage)
        ];
    }

    /**
     * Aprova gasto
     */
    public static function approve($expenseId, $approverId) {
        self::init();
        
        $sql = "UPDATE expenses 
                SET status = ?, 
                    approved_by = ?, 
                    approved_at = NOW(),
                    can_edit = FALSE,
                    updated_at = NOW()
                WHERE id = ?";
        
        self::$db->query($sql, [EXPENSE_STATUS_APPROVED, $approverId, $expenseId]);
        
        return true;
    }

    /**
     * Rejeita gasto
     */
    public static function reject($expenseId, $approverId, $reason) {
        self::init();
        
        $sql = "UPDATE expenses 
                SET status = ?, 
                    approved_by = ?, 
                    approved_at = NOW(),
                    rejection_reason = ?,
                    can_edit = TRUE,
                    updated_at = NOW()
                WHERE id = ?";
        
        self::$db->query($sql, [EXPENSE_STATUS_REJECTED, $approverId, $reason, $expenseId]);
        
        return true;
    }

    /**
     * Verifica se usuário pode editar
     */
    public static function canEdit($expenseId, $userId, $userType) {
        $expense = self::find($expenseId);
        
        if (!$expense) {
            return false;
        }

        // Admin pode editar tudo
        if ($userType == USER_TYPE_ADMIN) {
            return true;
        }

        // Dono pode editar apenas se pendente ou rejeitado e can_edit = true
        if ($expense['user_id'] == $userId) {
            return in_array($expense['status'], [EXPENSE_STATUS_PENDING, EXPENSE_STATUS_REJECTED]) 
                   && $expense['can_edit'];
        }

        return false;
    }

    /**
     * Verifica se usuário pode aprovar
     */
    public static function canApprove($expenseId, $userId, $userType) {
        $expense = self::getWithDetails($expenseId);
        
        if (!$expense || $expense['status'] != EXPENSE_STATUS_PENDING) {
            return false;
        }

        // Não pode aprovar próprio gasto
        if ($expense['user_id'] == $userId) {
            return false;
        }

        // Admin pode aprovar tudo
        if ($userType == USER_TYPE_ADMIN) {
            return true;
        }

        // Gerente pode aprovar de vendedores (se dentro do limite)
        if ($userType == USER_TYPE_MANAGER && $expense['user_type'] == USER_TYPE_SELLER) {
            return true; // Validação de limite será feita no controller
        }

        return false;
    }

    /**
     * Obtém anexos do gasto
     */
    public static function getAttachments($expenseId) {
        self::init();
        $sql = "SELECT * FROM expense_attachments WHERE expense_id = ? ORDER BY uploaded_at DESC";
        return self::$db->fetchAll($sql, [$expenseId]);
    }

    /**
     * Adiciona anexo
     */
    public static function addAttachment($expenseId, $data) {
        self::init();
        
        $sql = "INSERT INTO expense_attachments 
                (expense_id, filename, original_name, file_path, file_size, mime_type, uploaded_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        self::$db->query($sql, [
            $expenseId,
            $data['filename'],
            $data['original_name'],
            $data['file_path'],
            $data['file_size'],
            $data['mime_type']
        ]);

        return self::$db->lastInsertId();
    }

    /**
     * Remove anexo
     */
    public static function removeAttachment($attachmentId) {
        self::init();
        
        // Busca caminho do arquivo
        $sql = "SELECT file_path FROM expense_attachments WHERE id = ?";
        $attachment = self::$db->fetchOne($sql, [$attachmentId]);
        
        if ($attachment && file_exists($attachment['file_path'])) {
            unlink($attachment['file_path']);
        }

        // Remove do banco
        $sql = "DELETE FROM expense_attachments WHERE id = ?";
        self::$db->query($sql, [$attachmentId]);
        
        return true;
    }

    /**
     * Estatísticas por usuário
     */
    public static function getUserStats($userId, $period = 'month') {
        self::init();
        
        $dateFilter = match($period) {
            'today' => "DATE(date) = CURRENT_DATE()",
            'week' => "YEARWEEK(date) = YEARWEEK(CURRENT_DATE())",
            'month' => "MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())",
            'year' => "YEAR(date) = YEAR(CURRENT_DATE())",
            default => "1=1"
        };

        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_approved,
                    SUM(CASE WHEN status = 'pending' THEN amount_brl ELSE 0 END) as total_pending,
                    SUM(CASE WHEN status = 'rejected' THEN amount_brl ELSE 0 END) as total_rejected
                FROM expenses
                WHERE user_id = ? AND $dateFilter";

        return self::$db->fetchOne($sql, [$userId]);
    }

    /**
     * Top categorias por valor
     */
    public static function getTopCategories($userId = null, $limit = 10) {
        self::init();
        
        $where = $userId ? "WHERE e.user_id = ?" : "WHERE 1=1";
        $params = $userId ? [$limit] : [$limit];
        array_unshift($params, $userId);

        $sql = "SELECT c.name, SUM(e.amount_brl) as total, COUNT(*) as count
                FROM expenses e
                LEFT JOIN categories c ON e.category_id = c.id
                $where
                AND e.status = 'approved'
                AND e.date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
                GROUP BY e.category_id, c.name
                ORDER BY total DESC
                LIMIT ?";

        if (!$userId) {
            array_shift($params);
        }

        return self::$db->fetchAll($sql, $params);
    }
}