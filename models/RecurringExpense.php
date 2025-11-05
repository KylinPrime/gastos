<?php
/**
 * Model de Gastos Recorrentes
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseModel.php';

class RecurringExpense extends BaseModel {
    protected static $table = 'recurring_expenses';
    protected static $fillable = [
        'user_id', 'category_id', 'title', 'description', 'amount', 
        'currency', 'frequency', 'start_date', 'end_date', 'next_generation',
        'is_active', 'requires_approval', 'created_by'
    ];

    /**
     * Cria gasto recorrente
     */
    public static function createRecurring($data) {
        // Calcula próxima geração
        $data['next_generation'] = self::calculateNextDate($data['start_date'], $data['frequency']);
        $data['is_active'] = true;
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return self::create($data);
    }

    /**
     * Lista recorrentes ativos
     */
    public static function getActive($userId = null, $userType = null) {
        self::init();
        
        $where = "is_active = 1";
        $params = [];
        
        if ($userId && $userType == USER_TYPE_SELLER) {
            $where .= " AND user_id = ?";
            $params[] = $userId;
        } elseif ($userId && $userType == USER_TYPE_MANAGER) {
            $where .= " AND (user_id = ? OR user_id IN (SELECT id FROM users WHERE type = " . USER_TYPE_SELLER . "))";
            $params[] = $userId;
        }
        
        $sql = "SELECT r.*, c.name as category_name, u.name as user_name
                FROM recurring_expenses r
                LEFT JOIN categories c ON r.category_id = c.id
                LEFT JOIN users u ON r.user_id = u.id
                WHERE $where
                ORDER BY r.next_generation ASC";
        
        return self::$db->fetchAll($sql, $params);
    }

    /**
     * Gastos prontos para gerar
     */
    public static function getPendingGeneration() {
        self::init();
        
        $sql = "SELECT r.*, c.name as category_name, u.name as user_name
                FROM recurring_expenses r
                LEFT JOIN categories c ON r.category_id = c.id
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.is_active = 1 
                AND r.next_generation <= CURRENT_DATE()
                AND (r.end_date IS NULL OR r.end_date >= CURRENT_DATE())";
        
        return self::$db->fetchAll($sql);
    }

    /**
     * Gera gasto a partir do recorrente
     */
    public static function generateExpense($recurringId) {
        self::init();
        
        $recurring = self::getWithDetails($recurringId);
        if (!$recurring || !$recurring['is_active']) {
            return false;
        }

        // Busca taxa de câmbio se necessário
        $exchangeRate = 1;
        if ($recurring['currency'] !== 'BRL') {
            $url = "https://api.exchangerate-api.com/v4/latest/" . $recurring['currency'];
            $response = @file_get_contents($url);
            if ($response) {
                $data = json_decode($response, true);
                $exchangeRate = $data['rates']['BRL'] ?? 1;
            }
        }

        // Calcula amount_brl
        $amountBrl = $recurring['currency'] === 'BRL' 
            ? $recurring['amount'] 
            : $recurring['amount'] * $exchangeRate;

        // Cria gasto
        $status = $recurring['requires_approval'] ? EXPENSE_STATUS_PENDING : EXPENSE_STATUS_APPROVED;
        
        $sql = "INSERT INTO expenses 
                (user_id, category_id, title, description, amount, currency, amount_brl, 
                 date, status, is_recurring, recurring_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())";
        
        self::$db->query($sql, [
            $recurring['user_id'],
            $recurring['category_id'],
            $recurring['title'],
            $recurring['description'],
            $recurring['amount'],
            $recurring['currency'],
            $amountBrl,
            date('Y-m-d'),
            $status,
            $recurringId
        ]);

        $expenseId = self::$db->lastInsertId();

        // Atualiza próxima geração
        $nextDate = self::calculateNextDate($recurring['next_generation'], $recurring['frequency']);
        self::update($recurringId, [
            'next_generation' => $nextDate
        ]);

        return $expenseId;
    }

    /**
     * Calcula próxima data
     */
    private static function calculateNextDate($currentDate, $frequency) {
        $date = new DateTime($currentDate);
        
        switch ($frequency) {
            case RECURRING_DAILY:
                $date->modify('+1 day');
                break;
            case RECURRING_WEEKLY:
                $date->modify('+1 week');
                break;
            case RECURRING_MONTHLY:
                $date->modify('+1 month');
                break;
        }
        
        return $date->format('Y-m-d');
    }

    /**
     * Desativa recorrente
     */
    public static function deactivate($recurringId) {
        return self::update($recurringId, ['is_active' => false]);
    }

    /**
     * Busca com detalhes
     */
    public static function getWithDetails($recurringId) {
        self::init();
        
        $sql = "SELECT r.*, c.name as category_name, u.name as user_name
                FROM recurring_expenses r
                LEFT JOIN categories c ON r.category_id = c.id
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.id = ?";
        
        return self::$db->fetchOne($sql, [$recurringId]);
    }

    /**
     * Verifica se pode editar
     */
    public static function canEdit($recurringId, $userId, $userType) {
        $recurring = self::find($recurringId);
        
        if (!$recurring) {
            return false;
        }

        // Admin pode editar tudo
        if ($userType == USER_TYPE_ADMIN) {
            return true;
        }

        // Criador pode editar
        if ($recurring['created_by'] == $userId) {
            return true;
        }

        return false;
    }

    /**
     * Estatísticas
     */
    public static function getStats($userId = null) {
        self::init();
        
        $where = "1=1";
        $params = [];
        
        if ($userId) {
            $where .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN frequency = 'daily' THEN 1 ELSE 0 END) as daily,
                    SUM(CASE WHEN frequency = 'weekly' THEN 1 ELSE 0 END) as weekly,
                    SUM(CASE WHEN frequency = 'monthly' THEN 1 ELSE 0 END) as monthly
                FROM recurring_expenses
                WHERE $where";
        
        return self::$db->fetchOne($sql, $params);
    }
}