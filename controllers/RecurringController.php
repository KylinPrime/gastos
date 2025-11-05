<?php
/**
 * Recurring Expense Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/RecurringExpense.php';

class RecurringController extends BaseController {
    
    /**
     * Lista gastos recorrentes
     */
    public function index() {
        // Apenas gerentes e admins
        if ($this->user['type'] < USER_TYPE_MANAGER) {
            $this->redirect('/dashboard', 'Acesso negado', 'error');
        }

        $recurrings = RecurringExpense::getActive($this->user['id'], $this->user['type']);
        $categories = Category::getActive();
        $users = $this->user['type'] == USER_TYPE_ADMIN 
            ? User::all('name', 'ASC')
            : User::findByType(USER_TYPE_SELLER);

        $this->view('recurring/index', [
            'recurrings' => $recurrings,
            'categories' => $categories,
            'users' => $users
        ]);
    }

    /**
     * Cria gasto recorrente
     */
    public function create() {
        CSRF::verify();

        // Verifica permissão
        if ($this->user['type'] < USER_TYPE_MANAGER) {
            $this->redirect('/expenses', 'Acesso negado', 'error');
        }

        $validator = new Validator($_POST);
        $validator->required('title')
                  ->min('title', 3)
                  ->required('category_id')
                  ->required('amount')
                  ->numeric('amount')
                  ->positive('amount')
                  ->required('frequency')
                  ->in('frequency', [RECURRING_DAILY, RECURRING_WEEKLY, RECURRING_MONTHLY])
                  ->required('start_date')
                  ->date('start_date');

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect('/recurring', null, 'error');
        }

        // Gerentes criam com requires_approval = true
        // Admins criam com requires_approval = false
        $requiresApproval = $this->user['type'] == USER_TYPE_MANAGER;

        $recurringId = RecurringExpense::createRecurring([
            'user_id' => $_POST['user_id'] ?? $this->user['id'],
            'category_id' => $_POST['category_id'],
            'title' => Validator::sanitize($_POST['title']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'amount' => $_POST['amount'],
            'currency' => $_POST['currency'] ?? 'BRL',
            'frequency' => $_POST['frequency'],
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'] ?? null,
            'requires_approval' => $requiresApproval,
            'created_by' => $this->user['id']
        ]);

        // Notifica admins se criado por gerente
        if ($requiresApproval) {
            $admins = User::findByType(USER_TYPE_ADMIN);
            foreach ($admins as $admin) {
                $this->createNotification(
                    $admin['id'],
                    NOTIFICATION_RECURRING_PENDING,
                    'Gasto Recorrente Pendente',
                    "Novo gasto recorrente criado: " . $_POST['title'],
                    "/recurring"
                );
            }
        }

        $this->redirect('/recurring', 'Gasto recorrente criado com sucesso', 'success');
    }

    /**
     * Atualiza recorrente
     */
    public function update($params) {
        CSRF::verify();

        $recurringId = $params['id'];
        
        if (!RecurringExpense::canEdit($recurringId, $this->user['id'], $this->user['type'])) {
            $this->json(['success' => false, 'message' => 'Sem permissão'], 403);
        }

        RecurringExpense::update($recurringId, [
            'title' => Validator::sanitize($_POST['title']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'amount' => $_POST['amount'],
            'category_id' => $_POST['category_id'],
            'frequency' => $_POST['frequency'],
            'end_date' => $_POST['end_date'] ?? null
        ]);

        $this->json(['success' => true, 'message' => 'Atualizado com sucesso']);
    }

    /**
     * Desativa recorrente
     */
    public function deactivate($params) {
        CSRF::verify();

        $recurringId = $params['id'];
        
        if (!RecurringExpense::canEdit($recurringId, $this->user['id'], $this->user['type'])) {
            $this->json(['success' => false, 'message' => 'Sem permissão'], 403);
        }

        RecurringExpense::deactivate($recurringId);

        $this->json(['success' => true, 'message' => 'Desativado com sucesso']);
    }

    /**
     * Gera gasto manualmente
     */
    public function generateNow($params) {
        CSRF::verify();

        $recurringId = $params['id'];
        
        // Apenas admins podem gerar manualmente
        if ($this->user['type'] != USER_TYPE_ADMIN) {
            $this->json(['success' => false, 'message' => 'Sem permissão'], 403);
        }

        $expenseId = RecurringExpense::generateExpense($recurringId);

        if ($expenseId) {
            $this->json(['success' => true, 'message' => 'Gasto gerado', 'expense_id' => $expenseId]);
        } else {
            $this->json(['success' => false, 'message' => 'Erro ao gerar'], 500);
        }
    }

    /**
     * Processa todos os recorrentes (cron)
     */
    public function processRecurring() {
        // Apenas via CLI ou admin
        if (php_sapi_name() !== 'cli' && $this->user['type'] != USER_TYPE_ADMIN) {
            $this->json(['success' => false, 'message' => 'Acesso negado'], 403);
        }

        $pending = RecurringExpense::getPendingGeneration();
        $generated = 0;
        $errors = [];

        foreach ($pending as $recurring) {
            try {
                $expenseId = RecurringExpense::generateExpense($recurring['id']);
                if ($expenseId) {
                    $generated++;
                    
                    // Notifica o usuário
                    $this->createNotification(
                        $recurring['user_id'],
                        NOTIFICATION_EXPENSE_CREATED,
                        'Gasto Recorrente Gerado',
                        "Gasto '{$recurring['title']}' foi gerado automaticamente",
                        "/expenses/{$expenseId}"
                    );
                }
            } catch (Exception $e) {
                $errors[] = "ID {$recurring['id']}: " . $e->getMessage();
            }
        }

        $this->json([
            'success' => true,
            'generated' => $generated,
            'total' => count($pending),
            'errors' => $errors
        ]);
    }
}