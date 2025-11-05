<?php
/**
 * Admin Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';

class AdminController extends BaseController {
    
    public function __construct() {
        parent::__construct();
        // Verifica se é admin
        if ($this->user['type'] != USER_TYPE_ADMIN) {
            $this->redirect('/dashboard', 'Acesso negado', 'error');
        }
    }

    /**
     * Dashboard administrativo
     */
    public function index() {
        // Estatísticas gerais
        $stats = [
            'users' => User::getStats(),
            'expenses' => $this->getExpenseStats(),
            'categories' => Category::count(),
            'pending_approvals' => Expense::count('status = ?', ['pending'])
        ];

        // Atividades recentes
        $recentActivities = $this->getRecentActivities();

        // Sessões ativas
        $activeSessions = $this->getActiveSessions();

        $this->view('admin/index', [
            'stats' => $stats,
            'recentActivities' => $recentActivities,
            'activeSessions' => $activeSessions
        ]);
    }

    /**
     * Gestão de usuários
     */
    public function users() {
        $search = $_GET['search'] ?? '';
        $type = $_GET['type'] ?? '';
        $page = $_GET['page'] ?? 1;

        $users = User::search($search, $type, $page, 20);

        $this->view('admin/users', [
            'users' => $users,
            'search' => $search,
            'type' => $type
        ]);
    }

    /**
     * Cria usuário
     */
    public function createUser() {
        CSRF::verify();

        $validator = new Validator($_POST);
        $validator->required('name')
                  ->min('name', 3)
                  ->required('email')
                  ->email('email')
                  ->unique('email', 'users')
                  ->required('username')
                  ->min('username', 3)
                  ->unique('username', 'users')
                  ->required('password')
                  ->min('password', 8)
                  ->strongPassword('password')
                  ->required('type');

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect('/admin/users', null, 'error');
        }

        $userId = User::createUser([
            'name' => Validator::sanitize($_POST['name']),
            'email' => Validator::sanitize($_POST['email']),
            'username' => Validator::sanitize($_POST['username']),
            'password' => $_POST['password'],
            'type' => $_POST['type'],
            'language' => $_POST['language'] ?? 'pt_BR',
            'theme' => $_POST['theme'] ?? 'sunset',
            'currency' => $_POST['currency'] ?? 'BRL',
            'is_active' => true
        ]);

        $this->logAudit(AUDIT_CREATE_USER, ['user_id' => $userId, 'name' => $_POST['name']]);

        $this->redirect('/admin/users', 'Usuário criado com sucesso', 'success');
    }

    /**
     * Atualiza usuário
     */
    public function updateUser($params) {
        CSRF::verify();

        $userId = $params['id'];
        $user = User::find($userId);

        if (!$user) {
            $this->redirect('/admin/users', 'Usuário não encontrado', 'error');
        }

        $validator = new Validator($_POST);
        $validator->required('name')
                  ->min('name', 3)
                  ->required('email')
                  ->email('email')
                  ->required('type');

        // Verifica unicidade exceto o próprio
        if (User::exists('email', $_POST['email'])) {
            $existing = User::whereOne('email', $_POST['email']);
            if ($existing['id'] != $userId) {
                $validator->custom('email', function() { return false; }, 'Email já em uso');
            }
        }

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            $this->redirect('/admin/users', null, 'error');
        }

        User::update($userId, [
            'name' => Validator::sanitize($_POST['name']),
            'email' => Validator::sanitize($_POST['email']),
            'type' => $_POST['type'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ]);

        // Atualiza senha se fornecida
        if (!empty($_POST['password'])) {
            User::updatePassword($userId, $_POST['password']);
        }

        $this->logAudit(AUDIT_EDIT_USER, ['user_id' => $userId]);

        $this->redirect('/admin/users', 'Usuário atualizado com sucesso', 'success');
    }

    /**
     * Deleta usuário
     */
    public function deleteUser($params) {
        CSRF::verify();

        $userId = $params['id'];

        // Não pode deletar a si mesmo
        if ($userId == $this->user['id']) {
            $this->json(['success' => false, 'message' => 'Você não pode deletar sua própria conta'], 403);
        }

        $user = User::find($userId);
        if (!$user) {
            $this->json(['success' => false, 'message' => 'Usuário não encontrado'], 404);
        }

        // Verifica se tem gastos
        $hasExpenses = Expense::count('user_id = ?', [$userId]) > 0;
        if ($hasExpenses) {
            $this->json(['success' => false, 'message' => 'Usuário possui gastos cadastrados'], 400);
        }

        User::delete($userId);

        $this->logAudit(AUDIT_DELETE_USER, ['user_id' => $userId, 'name' => $user['name']]);

        $this->json(['success' => true, 'message' => 'Usuário excluído']);
    }

    /**
     * Gestão de categorias
     */
    public function categories() {
        $categories = Category::listWithStats();

        $this->view('admin/categories', [
            'categories' => $categories
        ]);
    }

    /**
     * Cria categoria
     */
    public function createCategory() {
        CSRF::verify();

        $validator = new Validator($_POST);
        $validator->required('name')
                  ->min('name', 3)
                  ->unique('name', 'categories');

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect('/admin/categories', null, 'error');
        }

        $categoryId = Category::createCategory([
            'name' => Validator::sanitize($_POST['name']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'icon' => $_POST['icon'] ?? 'fa-tag',
            'color' => $_POST['color'] ?? '#FF512F'
        ]);

        $this->logAudit(AUDIT_CREATE_CATEGORY, ['category_id' => $categoryId, 'name' => $_POST['name']]);

        $this->redirect('/admin/categories', 'Categoria criada com sucesso', 'success');
    }

    /**
     * Cria categorias em bulk
     */
    public function createCategoriesBulk() {
        CSRF::verify();

        $names = explode("\n", $_POST['bulk_names'] ?? '');
        $names = array_map('trim', $names);
        $names = array_filter($names);

        if (empty($names)) {
            $this->redirect('/admin/categories', 'Nenhuma categoria para adicionar', 'error');
        }

        $categories = [];
        foreach ($names as $name) {
            $categories[] = [
                'name' => $name,
                'icon' => 'fa-tag',
                'color' => '#' . substr(md5($name), 0, 6)
            ];
        }

        $result = Category::createBulk($categories);

        $message = "{$result['success']} categorias criadas";
        if (!empty($result['errors'])) {
            $message .= ". Erros: " . implode(', ', $result['errors']);
        }

        $this->logAudit(AUDIT_CREATE_CATEGORY, ['bulk' => true, 'count' => $result['success']]);

        $this->redirect('/admin/categories', $message, 'success');
    }

    /**
     * Atualiza categoria
     */
    public function updateCategory($params) {
        CSRF::verify();

        $categoryId = $params['id'];

        Category::update($categoryId, [
            'name' => Validator::sanitize($_POST['name']),
            'description' => Validator::sanitize($_POST['description'] ?? ''),
            'icon' => $_POST['icon'] ?? 'fa-tag',
            'color' => $_POST['color'] ?? '#FF512F',
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ]);

        $this->logAudit(AUDIT_EDIT_CATEGORY, ['category_id' => $categoryId]);

        $this->redirect('/admin/categories', 'Categoria atualizada', 'success');
    }

    /**
     * Deleta categoria
     */
    public function deleteCategory($params) {
        CSRF::verify();

        $categoryId = $params['id'];

        if (Category::isInUse($categoryId)) {
            $this->json(['success' => false, 'message' => 'Categoria em uso'], 400);
        }

        Category::delete($categoryId);

        $this->logAudit(AUDIT_DELETE_CATEGORY, ['category_id' => $categoryId]);

        $this->json(['success' => true, 'message' => 'Categoria excluída']);
    }

    /**
     * Configurações da empresa
     */
    public function settings() {
        $settings = $this->db->fetchOne("SELECT * FROM company_settings LIMIT 1");
        $limits = $this->db->fetchAll("SELECT * FROM approval_limits ORDER BY user_id IS NULL DESC");

        $this->view('admin/settings', [
            'settings' => $settings,
            'limits' => $limits
        ]);
    }

    /**
     * Atualiza configurações
     */
    public function updateSettings() {
        CSRF::verify();

        $settingsId = $this->db->fetchOne("SELECT id FROM company_settings LIMIT 1")['id'] ?? null;

        $data = [
            'name' => Validator::sanitize($_POST['company_name']),
            'slogan' => Validator::sanitize($_POST['slogan'] ?? ''),
            'cnpj' => Validator::sanitize($_POST['cnpj'] ?? ''),
            'address' => Validator::sanitize($_POST['address'] ?? ''),
            'phone' => Validator::sanitize($_POST['phone'] ?? ''),
            'email' => Validator::sanitize($_POST['email'] ?? ''),
            'website' => Validator::sanitize($_POST['website'] ?? '')
        ];

        if ($settingsId) {
            $this->db->query("UPDATE company_settings SET " . 
                implode(', ', array_map(fn($k) => "$k = ?", array_keys($data))) . 
                ", updated_at = NOW() WHERE id = ?",
                array_merge(array_values($data), [$settingsId])
            );
        } else {
            $this->db->query("INSERT INTO company_settings (" . 
                implode(', ', array_keys($data)) . 
                ") VALUES (" . implode(', ', array_fill(0, count($data), '?')) . ")",
                array_values($data)
            );
        }

        $this->logAudit(AUDIT_CHANGE_SETTINGS, ['section' => 'company']);

        $this->redirect('/admin/settings', 'Configurações atualizadas', 'success');
    }

    /**
     * Atualiza limite de aprovação
     */
    public function updateLimit() {
        CSRF::verify();

        $userId = $_POST['user_id'] ?? null;
        $userType = $_POST['user_type'] ?? null;
        $limitAmount = $_POST['limit_amount'];

        if ($userId) {
            $existing = $this->db->fetchOne("SELECT id FROM approval_limits WHERE user_id = ?", [$userId]);
            if ($existing) {
                $this->db->query("UPDATE approval_limits SET limit_amount = ? WHERE user_id = ?", 
                    [$limitAmount, $userId]);
            } else {
                $this->db->query("INSERT INTO approval_limits (user_id, limit_amount, currency) VALUES (?, ?, 'BRL')", 
                    [$userId, $limitAmount]);
            }
        } elseif ($userType) {
            $existing = $this->db->fetchOne("SELECT id FROM approval_limits WHERE user_type = ?", [$userType]);
            if ($existing) {
                $this->db->query("UPDATE approval_limits SET limit_amount = ? WHERE user_type = ?", 
                    [$limitAmount, $userType]);
            } else {
                $this->db->query("INSERT INTO approval_limits (user_type, limit_amount, currency) VALUES (?, ?, 'BRL')", 
                    [$userType, $limitAmount]);
            }
        }

        $this->logAudit(AUDIT_CHANGE_LIMIT, ['user_id' => $userId, 'type' => $userType, 'amount' => $limitAmount]);

        $this->redirect('/admin/settings', 'Limite atualizado', 'success');
    }

    /**
     * Logs de auditoria
     */
    public function auditLogs() {
        $page = $_GET['page'] ?? 1;
        $action = $_GET['action'] ?? '';
        $userId = $_GET['user'] ?? '';

        $where = "1=1";
        $params = [];

        if ($action) {
            $where .= " AND action = ?";
            $params[] = $action;
        }

        if ($userId) {
            $where .= " AND user_id = ?";
            $params[] = $userId;
        }

        $logs = $this->db->fetchAll(
            "SELECT a.*, u.name as user_name 
             FROM audit_logs a 
             LEFT JOIN users u ON a.user_id = u.id 
             WHERE $where 
             ORDER BY a.created_at DESC 
             LIMIT 50 OFFSET ?",
            array_merge($params, [($page - 1) * 50])
        );

        $users = User::all('name', 'ASC');

        $this->view('admin/audit-logs', [
            'logs' => $logs,
            'users' => $users,
            'action' => $action,
            'userId' => $userId
        ]);
    }

    /**
     * Estatísticas de gastos
     */
    private function getExpenseStats() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_approved
                FROM expenses";
        return $this->db->fetchOne($sql);
    }

    /**
     * Atividades recentes
     */
    private function getRecentActivities() {
        $sql = "SELECT a.*, u.name as user_name 
                FROM audit_logs a 
                LEFT JOIN users u ON a.user_id = u.id 
                ORDER BY a.created_at DESC 
                LIMIT 10";
        return $this->db->fetchAll($sql);
    }

    /**
     * Sessões ativas
     */
    private function getActiveSessions() {
        $sql = "SELECT s.*, u.name as user_name, u.email 
                FROM sessions s 
                LEFT JOIN users u ON s.user_id = u.id 
                WHERE s.expires_at > NOW() 
                ORDER BY s.last_activity DESC 
                LIMIT 20";
        return $this->db->fetchAll($sql);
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