<?php
/**
 * Expense Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Expense.php';
require_once __DIR__ . '/../models/Category.php';

class ExpenseController extends BaseController {
    
    /**
     * Lista de gastos
     */
    public function index() {
        // Filtros
        $filters = [
            'user_type' => $this->user['type'],
            'user_id' => $this->user['id'],
            'status' => $_GET['status'] ?? '',
            'category_id' => $_GET['category'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
            'filter_user_id' => $_GET['user'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $page = $_GET['page'] ?? 1;
        $perPage = 20;

        // Busca gastos
        $expenses = Expense::listWithFilters($filters, $page, $perPage);

        // Categorias para filtro
        $categories = Category::getActive();

        // Usuários para filtro (apenas gerentes/admins)
        $users = [];
        if ($this->user['type'] >= USER_TYPE_MANAGER) {
            if ($this->user['type'] == USER_TYPE_MANAGER) {
                $users = User::findByType(USER_TYPE_SELLER);
            } else {
                $users = User::all('name', 'ASC');
            }
        }

        $this->view('expenses/index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'users' => $users,
            'filters' => $filters
        ]);
    }

    /**
     * Formulário de criação
     */
    public function create() {
        $categories = Category::getActive();
        
        $this->view('expenses/create', [
            'categories' => $categories
        ]);
    }

    /**
     * Salva novo gasto
     */
    public function store() {
        CSRF::verify();

        // Validação
        $validator = new Validator($_POST);
        $validator->required('title', $this->lang['required'])
                  ->min('title', 3)
                  ->required('category_id', $this->lang['required'])
                  ->required('amount', $this->lang['required'])
                  ->numeric('amount')
                  ->positive('amount')
                  ->required('date', $this->lang['required'])
                  ->date('date');

        // Valida arquivos
        if (isset($_FILES['receipts']) && !empty($_FILES['receipts']['name'][0])) {
            $maxFiles = $this->config['max_attachments'];
            if (count($_FILES['receipts']['name']) > $maxFiles) {
                $validator->custom('receipts', function() { return false; }, "Máximo de $maxFiles arquivos");
            }
        }

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect('/expenses/create', null, 'error');
        }

        // Busca taxa de câmbio se necessário
        $currency = $_POST['currency'] ?? $this->user['currency'];
        $exchangeRate = 1;

        if ($currency !== 'BRL') {
            $exchangeRate = $this->getExchangeRate($currency, 'BRL');
            if (!$exchangeRate) {
                $this->redirect('/expenses/create', 'Erro ao obter taxa de câmbio', 'error');
            }
        }

        // Cria gasto
        $expenseData = [
            'user_id' => $this->user['id'],
            'category_id' => $_POST['category_id'],
            'title' => Validator::sanitize($_POST['title']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'amount' => $_POST['amount'],
            'currency' => $currency,
            'date' => $_POST['date']
        ];

        $expenseId = Expense::createExpense($expenseData, $exchangeRate);

        // Upload de arquivos
        if (isset($_FILES['receipts']) && !empty($_FILES['receipts']['name'][0])) {
            $this->handleFileUploads($expenseId, $_FILES['receipts']);
        }

        // Notifica gerentes/admins
        $this->notifyApprovers($expenseId);

        // Log de auditoria
        $this->logAudit(AUDIT_CREATE_EXPENSE, [
            'expense_id' => $expenseId,
            'amount' => $_POST['amount'],
            'currency' => $currency
        ]);

        $this->redirect('/expenses', $this->lang['success_save'], 'success');
    }

    /**
     * Visualiza gasto
     */
    public function show($params) {
        $expenseId = $params['id'];
        $expense = Expense::getWithDetails($expenseId);

        if (!$expense) {
            $this->redirect('/expenses', 'Gasto não encontrado', 'error');
        }

        // Verifica permissão de visualização
        if (!$this->canView($expense)) {
            $this->redirect('/expenses', $this->lang['error_permission'], 'error');
        }

        // Busca anexos
        $attachments = Expense::getAttachments($expenseId);

        // Verifica permissões de ação
        $canEdit = Expense::canEdit($expenseId, $this->user['id'], $this->user['type']);
        $canApprove = Expense::canApprove($expenseId, $this->user['id'], $this->user['type']);

        // Busca limite de aprovação (para gerentes)
        $approvalLimit = null;
        if ($this->user['type'] == USER_TYPE_MANAGER) {
            $approvalLimit = $this->getApprovalLimit($this->user['id']);
        }

        $this->view('expenses/show', [
            'expense' => $expense,
            'attachments' => $attachments,
            'canEdit' => $canEdit,
            'canApprove' => $canApprove,
            'approvalLimit' => $approvalLimit
        ]);
    }

    /**
     * Formulário de edição
     */
    public function edit($params) {
        $expenseId = $params['id'];
        $expense = Expense::getWithDetails($expenseId);

        if (!$expense) {
            $this->redirect('/expenses', 'Gasto não encontrado', 'error');
        }

        // Verifica permissão de edição
        if (!Expense::canEdit($expenseId, $this->user['id'], $this->user['type'])) {
            $this->redirect('/expenses', 'Você não pode editar este gasto', 'error');
        }

        $categories = Category::getActive();
        $attachments = Expense::getAttachments($expenseId);

        $this->view('expenses/edit', [
            'expense' => $expense,
            'categories' => $categories,
            'attachments' => $attachments
        ]);
    }

    /**
     * Atualiza gasto
     */
    public function update($params) {
        CSRF::verify();

        $expenseId = $params['id'];
        $expense = Expense::find($expenseId);

        if (!$expense) {
            $this->redirect('/expenses', 'Gasto não encontrado', 'error');
        }

        // Verifica permissão
        if (!Expense::canEdit($expenseId, $this->user['id'], $this->user['type'])) {
            $this->redirect('/expenses', 'Você não pode editar este gasto', 'error');
        }

        // Validação
        $validator = new Validator($_POST);
        $validator->required('title', $this->lang['required'])
                  ->min('title', 3)
                  ->required('category_id', $this->lang['required'])
                  ->required('amount', $this->lang['required'])
                  ->numeric('amount')
                  ->positive('amount')
                  ->required('date', $this->lang['required'])
                  ->date('date');

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect("/expenses/{$expenseId}/edit", null, 'error');
        }

        // Busca taxa de câmbio se moeda mudou
        $currency = $_POST['currency'] ?? $expense['currency'];
        $exchangeRate = 1;

        if ($currency !== 'BRL') {
            $exchangeRate = $this->getExchangeRate($currency, 'BRL');
            if (!$exchangeRate) {
                $this->redirect("/expenses/{$expenseId}/edit", 'Erro ao obter taxa de câmbio', 'error');
            }
        }

        // Calcula amount_brl
        $amountBrl = $currency === 'BRL' ? $_POST['amount'] : $_POST['amount'] * $exchangeRate;

        // Atualiza
        Expense::update($expenseId, [
            'category_id' => $_POST['category_id'],
            'title' => Validator::sanitize($_POST['title']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'amount' => $_POST['amount'],
            'currency' => $currency,
            'amount_brl' => $amountBrl,
            'date' => $_POST['date'],
            'status' => EXPENSE_STATUS_PENDING // Volta para pendente se foi rejeitado
        ]);

        // Upload de novos arquivos
        if (isset($_FILES['receipts']) && !empty($_FILES['receipts']['name'][0])) {
            $this->handleFileUploads($expenseId, $_FILES['receipts']);
        }

        // Log de auditoria
        $this->logAudit(AUDIT_EDIT_EXPENSE, [
            'expense_id' => $expenseId,
            'amount' => $_POST['amount'],
            'currency' => $currency
        ]);

        $this->redirect("/expenses/{$expenseId}", 'Gasto atualizado com sucesso', 'success');
    }

    /**
     * Aprova gasto
     */
    public function approve($params) {
        CSRF::verify();

        $expenseId = $params['id'];
        $expense = Expense::getWithDetails($expenseId);

        if (!$expense) {
            $this->json(['success' => false, 'message' => 'Gasto não encontrado'], 404);
        }

        // Verifica permissão
        if (!Expense::canApprove($expenseId, $this->user['id'], $this->user['type'])) {
            $this->json(['success' => false, 'message' => 'Sem permissão para aprovar'], 403);
        }

        // Verifica limite (para gerentes)
        if ($this->user['type'] == USER_TYPE_MANAGER) {
            $limit = $this->getApprovalLimit($this->user['id']);
            if ($limit && $expense['amount_brl'] > $limit) {
                $this->json([
                    'success' => false, 
                    'message' => "Valor excede seu limite de aprovação (" . $this->formatCurrency($limit) . ")"
                ], 403);
            }
        }

        // Aprova
        Expense::approve($expenseId, $this->user['id']);

        // Notifica o dono do gasto
        $this->createNotification(
            $expense['user_id'],
            NOTIFICATION_EXPENSE_APPROVED,
            'Gasto Aprovado',
            "Seu gasto '{$expense['title']}' foi aprovado",
            "/expenses/{$expenseId}"
        );

        // Log de auditoria
        $this->logAudit(AUDIT_APPROVE_EXPENSE, [
            'expense_id' => $expenseId,
            'amount' => $expense['amount_brl']
        ]);

        $this->json(['success' => true, 'message' => 'Gasto aprovado com sucesso']);
    }

    /**
     * Rejeita gasto
     */
    public function reject($params) {
        CSRF::verify();

        $expenseId = $params['id'];
        $expense = Expense::getWithDetails($expenseId);

        if (!$expense) {
            $this->json(['success' => false, 'message' => 'Gasto não encontrado'], 404);
        }

        // Verifica permissão
        if (!Expense::canApprove($expenseId, $this->user['id'], $this->user['type'])) {
            $this->json(['success' => false, 'message' => 'Sem permissão para rejeitar'], 403);
        }

        $reason = $_POST['reason'] ?? 'Sem justificativa';

        // Rejeita
        Expense::reject($expenseId, $this->user['id'], $reason);

        // Notifica o dono do gasto
        $this->createNotification(
            $expense['user_id'],
            NOTIFICATION_EXPENSE_REJECTED,
            'Gasto Rejeitado',
            "Seu gasto '{$expense['title']}' foi rejeitado: {$reason}",
            "/expenses/{$expenseId}"
        );

        // Log de auditoria
        $this->logAudit(AUDIT_REJECT_EXPENSE, [
            'expense_id' => $expenseId,
            'reason' => $reason
        ]);

        $this->json(['success' => true, 'message' => 'Gasto rejeitado com sucesso']);
    }

    /**
     * Deleta gasto
     */
    public function delete($params) {
        CSRF::verify();

        $expenseId = $params['id'];
        $expense = Expense::find($expenseId);

        if (!$expense) {
            $this->json(['success' => false, 'message' => 'Gasto não encontrado'], 404);
        }

        // Apenas admin ou dono (se pendente/rejeitado)
        $canDelete = $this->user['type'] == USER_TYPE_ADMIN || 
                     ($expense['user_id'] == $this->user['id'] && 
                      in_array($expense['status'], [EXPENSE_STATUS_PENDING, EXPENSE_STATUS_REJECTED]));

        if (!$canDelete) {
            $this->json(['success' => false, 'message' => 'Sem permissão para excluir'], 403);
        }

        // Remove anexos
        $attachments = Expense::getAttachments($expenseId);
        foreach ($attachments as $attachment) {
            Expense::removeAttachment($attachment['id']);
        }

        // Remove gasto
        Expense::delete($expenseId);

        // Log de auditoria
        $this->logAudit(AUDIT_DELETE_EXPENSE, [
            'expense_id' => $expenseId,
            'amount' => $expense['amount']
        ]);

        $this->json(['success' => true, 'message' => 'Gasto excluído com sucesso']);
    }

    /**
     * Remove anexo
     */
    public function removeAttachment($params) {
        CSRF::verify();

        $attachmentId = $params['id'];
        
        // Busca anexo
        $sql = "SELECT ea.*, e.user_id, e.status 
                FROM expense_attachments ea
                LEFT JOIN expenses e ON ea.expense_id = e.id
                WHERE ea.id = ?";
        
        $attachment = $this->db->fetchOne($sql, [$attachmentId]);

        if (!$attachment) {
            $this->json(['success' => false, 'message' => 'Anexo não encontrado'], 404);
        }

        // Verifica permissão
        $canRemove = $this->user['type'] == USER_TYPE_ADMIN || 
                     ($attachment['user_id'] == $this->user['id'] && 
                      in_array($attachment['status'], [EXPENSE_STATUS_PENDING, EXPENSE_STATUS_REJECTED]));

        if (!$canRemove) {
            $this->json(['success' => false, 'message' => 'Sem permissão'], 403);
        }

        Expense::removeAttachment($attachmentId);

        $this->json(['success' => true, 'message' => 'Anexo removido']);
    }

    /**
     * Handle file uploads
     */
    private function handleFileUploads($expenseId, $files) {
        $uploadPath = $this->config['upload_path'];
        
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $allowedExtensions = $this->config['allowed_extensions'];
        $maxSize = $this->config['max_file_size'];

        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $originalName = $files['name'][$i];
            $tmpName = $files['tmp_name'][$i];
            $size = $files['size'][$i];
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            // Valida extensão
            if (!in_array($ext, $allowedExtensions)) {
                continue;
            }

            // Valida tamanho
            if ($size > $maxSize) {
                continue;
            }

            // Gera nome único
            $filename = uniqid() . '_' . time() . '.' . $ext;
            $filePath = $uploadPath . $filename;

            // Move arquivo
            if (move_uploaded_file($tmpName, $filePath)) {
                Expense::addAttachment($expenseId, [
                    'filename' => $filename,
                    'original_name' => $originalName,
                    'file_path' => $filePath,
                    'file_size' => $size,
                    'mime_type' => mime_content_type($filePath)
                ]);
            }
        }
    }

    /**
     * Verifica se usuário pode visualizar gasto
     */
    private function canView($expense) {
        switch ($this->user['type']) {
            case USER_TYPE_SELLER:
                return $expense['user_id'] == $this->user['id'];
            
            case USER_TYPE_MANAGER:
                return $expense['user_id'] == $this->user['id'] || 
                       $expense['user_type'] == USER_TYPE_SELLER;
            
            case USER_TYPE_ADMIN:
                return true;
            
            default:
                return false;
        }
    }

    /**
     * Busca taxa de câmbio
     */
    private function getExchangeRate($from, $to) {
        $url = $this->config['exchange_api'] . $from;
        $response = @file_get_contents($url);
        
        if ($response) {
            $data = json_decode($response, true);
            return $data['rates'][$to] ?? null;
        }
        
        return null;
    }

    /**
     * Busca limite de aprovação
     */
    private function getApprovalLimit($userId) {
        // Busca limite individual
        $sql = "SELECT limit_amount FROM approval_limits WHERE user_id = ?";
        $result = $this->db->fetchOne($sql, [$userId]);
        
        if ($result) {
            return $result['limit_amount'];
        }

        // Busca limite geral do tipo
        $sql = "SELECT limit_amount FROM approval_limits WHERE user_type = ?";
        $result = $this->db->fetchOne($sql, [$this->user['type']]);
        
        return $result['limit_amount'] ?? null;
    }

    /**
     * Notifica aprovadores sobre novo gasto
     */
    private function notifyApprovers($expenseId) {
        $expense = Expense::getWithDetails($expenseId);
        
        // Busca gerentes e admins
        $sql = "SELECT id FROM users WHERE type >= ? AND id != ? AND is_active = 1";
        $approvers = $this->db->fetchAll($sql, [USER_TYPE_MANAGER, $this->user['id']]);

        foreach ($approvers as $approver) {
            $this->createNotification(
                $approver['id'],
                NOTIFICATION_EXPENSE_CREATED,
                'Novo Gasto Pendente',
                "{$expense['user_name']} criou um gasto: {$expense['title']}",
                "/expenses/{$expenseId}"
            );
        }
    }

    /**
     * Log de auditoria
     */
    private function logAudit($action, $details = null) {
        if (!$this->config['enable_audit_logs']) {
            return;
        }

        $sql = "INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";

        $this->db->query($sql, [
            $this->user['id'],
            $action,
            $details ? json_encode($details) : null,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
}