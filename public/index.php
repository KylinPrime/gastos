<?php
/**
 * Entry Point - Kylin Prime
 * Sistema de Controle de Gastos
 */

// Configurações de erro
$appConfig = require __DIR__ . '/../config/app.php';
ini_set('display_errors', $appConfig['debug'] ? 1 : 0);
error_reporting($appConfig['debug'] ? E_ALL : 0);

// Timezone
date_default_timezone_set($appConfig['timezone']);

// Autoload de classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../core/' . $class . '.php',
        __DIR__ . '/../models/' . $class . '.php',
        __DIR__ . '/../controllers/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Carrega constantes
require_once __DIR__ . '/../config/constants.php';

// Inicia sessão
Session::start();

// Limpa sessões expiradas periodicamente (1 em 100 requisições)
if (rand(1, 100) === 1) {
    Session::cleanExpiredSessions();
}

// =====================================================
// ROTAS
// =====================================================

// Página de Login
Router::get('/', function() {
    if (Auth::check()) {
        Router::redirect('/dashboard');
    }
    require __DIR__ . '/../views/auth/login.php';
});

Router::get('/login', function() {
    if (Auth::check()) {
        Router::redirect('/dashboard');
    }
    require __DIR__ . '/../views/auth/login.php';
});

// Processa Login
Router::post('/login', function() {
    CSRF::verify();
    
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $result = Auth::login($email, $password, $remember);

    if ($result['success']) {
        if (isset($result['requires_2fa']) && $result['requires_2fa']) {
            Router::redirect('/verify-2fa');
        } else {
            Router::redirect('/dashboard');
        }
    } else {
        Session::set('error', $result['message']);
        Router::redirect('/login');
    }
});

// Verificação 2FA
Router::get('/verify-2fa', function() {
    if (!Session::has('2fa_required')) {
        Router::redirect('/login');
    }
    require __DIR__ . '/../views/auth/verify-2fa.php';
});

Router::post('/verify-2fa', function() {
    CSRF::verify();
    
    $code = $_POST['code'] ?? '';
    $result = Auth::verify2FA($code);

    if ($result['success']) {
        Router::redirect('/dashboard');
    } else {
        Session::set('error', $result['message']);
        Router::redirect('/verify-2fa');
    }
});

// Logout
Router::post('/logout', function() {
    CSRF::verify();
    Auth::logout();
    Router::redirect('/login');
});

Router::get('/logout', function() {
    Auth::logout();
    Router::redirect('/login');
});

// Dashboard (protegido)
Router::get('/dashboard', function() {
    Auth::middleware();
    $controller = new DashboardController();
    $controller->index();
});

// Perfil
Router::get('/profile', function() {
    Auth::middleware();
    $controller = new ProfileController();
    $controller->index();
});

Router::post('/profile/update', function() {
    Auth::middleware();
    $controller = new ProfileController();
    $controller->updateProfile();
});

Router::post('/profile/preferences', function() {
    Auth::middleware();
    $controller = new ProfileController();
    $controller->updatePreferences();
});

Router::post('/profile/password', function() {
    Auth::middleware();
    $controller = new ProfileController();
    $controller->updatePassword();
});

Router::post('/profile/toggle-2fa', function() {
    Auth::middleware();
    $controller = new ProfileController();
    $controller->toggle2FA();
});

// Gastos
Router::get('/expenses', function() {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->index();
});

Router::get('/expenses/create', function() {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->create();
});

Router::post('/expenses/store', function() {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->store();
});

Router::get('/expenses/{id}', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->show($params);
});

Router::get('/expenses/{id}/edit', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->edit($params);
});

Router::post('/expenses/{id}/update', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->update($params);
});

Router::post('/expenses/{id}/approve', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->approve($params);
});

Router::post('/expenses/{id}/reject', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->reject($params);
});

Router::post('/expenses/{id}/delete', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->delete($params);
});

Router::post('/attachments/{id}/delete', function($params) {
    Auth::middleware();
    $controller = new ExpenseController();
    $controller->removeAttachment($params);
});

// Admin
Router::get('/admin', function() {
    Auth::requirePermission('manage_users');
    $controller = new AdminController();
    $controller->index();
});

Router::get('/admin/users', function() {
    Auth::requirePermission('manage_users');
    $controller = new AdminController();
    $controller->users();
});

Router::post('/admin/users/create', function() {
    Auth::requirePermission('manage_users');
    $controller = new AdminController();
    $controller->createUser();
});

Router::post('/admin/users/{id}/update', function($params) {
    Auth::requirePermission('manage_users');
    $controller = new AdminController();
    $controller->updateUser($params);
});

Router::post('/admin/users/{id}/delete', function($params) {
    Auth::requirePermission('manage_users');
    $controller = new AdminController();
    $controller->deleteUser($params);
});

Router::get('/admin/categories', function() {
    Auth::requirePermission('manage_categories');
    $controller = new AdminController();
    $controller->categories();
});

Router::post('/admin/categories/create', function() {
    Auth::requirePermission('manage_categories');
    $controller = new AdminController();
    $controller->createCategory();
});

Router::post('/admin/categories/bulk', function() {
    Auth::requirePermission('manage_categories');
    $controller = new AdminController();
    $controller->createCategoriesBulk();
});

Router::post('/admin/categories/{id}/update', function($params) {
    Auth::requirePermission('manage_categories');
    $controller = new AdminController();
    $controller->updateCategory($params);
});

Router::post('/admin/categories/{id}/delete', function($params) {
    Auth::requirePermission('manage_categories');
    $controller = new AdminController();
    $controller->deleteCategory($params);
});

Router::get('/admin/settings', function() {
    Auth::requirePermission('manage_settings');
    $controller = new AdminController();
    $controller->settings();
});

Router::post('/admin/settings/update', function() {
    Auth::requirePermission('manage_settings');
    $controller = new AdminController();
    $controller->updateSettings();
});

Router::post('/admin/settings/limit', function() {
    Auth::requirePermission('manage_settings');
    $controller = new AdminController();
    $controller->updateLimit();
});

Router::get('/admin/audit-logs', function() {
    Auth::requirePermission('view_audit_logs');
    $controller = new AdminController();
    $controller->auditLogs();
});

// Reports
Router::get('/reports', function() {
    Auth::middleware();
    $controller = new ReportController();
    $controller->index();
});

Router::get('/reports/export/excel', function() {
    Auth::middleware();
    $controller = new ReportController();
    $controller->exportExcel();
});

Router::get('/reports/export/pdf', function() {
    Auth::middleware();
    $controller = new ReportController();
    $controller->exportPDF();
});

// Recurring Expenses
Router::get('/recurring', function() {
    Auth::middleware();
    $controller = new RecurringController();
    $controller->index();
});

Router::post('/recurring/create', function() {
    Auth::middleware();
    $controller = new RecurringController();
    $controller->create();
});

Router::post('/recurring/{id}/update', function($params) {
    Auth::middleware();
    $controller = new RecurringController();
    $controller->update($params);
});

Router::post('/recurring/{id}/deactivate', function($params) {
    Auth::middleware();
    $controller = new RecurringController();
    $controller->deactivate($params);
});

Router::post('/recurring/{id}/generate', function($params) {
    Auth::middleware();
    $controller = new RecurringController();
    $controller->generateNow($params);
});

Router::get('/recurring/process', function() {
    $controller = new RecurringController();
    $controller->processRecurring();
});

Router::get('/admin/users', function() {
    Auth::requirePermission('manage_users');
    require __DIR__ . '/../views/admin/users.php';
});

Router::get('/admin/categories', function() {
    Auth::requirePermission('manage_categories');
    require __DIR__ . '/../views/admin/categories.php';
});

Router::get('/admin/settings', function() {
    Auth::requirePermission('manage_settings');
    require __DIR__ . '/../views/admin/settings.php';
});

// API Routes (JSON responses)
Router::get('/api/notifications', function() {
    Auth::middleware();
    header('Content-Type: application/json');
    
    // Buscar notificações do usuário
    $userId = Session::get('user_id');
    // Implementar busca de notificações
    
    echo json_encode([
        'success' => true,
        'notifications' => []
    ]);
});

Router::post('/api/notifications/{id}/read', function($params) {
    Auth::middleware();
    header('Content-Type: application/json');
    
    // Marcar notificação como lida
    $notificationId = $params['id'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Notificação marcada como lida'
    ]);
});

Router::get('/api/exchange-rate/{from}/{to}', function($params) {
    Auth::middleware();
    header('Content-Type: application/json');
    
    $from = strtoupper($params['from']);
    $to = strtoupper($params['to']);
    
    // Buscar taxa de câmbio
    $appConfig = require __DIR__ . '/../config/app.php';
    $url = $appConfig['exchange_api'] . $from;
    
    $response = @file_get_contents($url);
    
    if ($response) {
        $data = json_decode($response, true);
        if (isset($data['rates'][$to])) {
            echo json_encode([
                'success' => true,
                'rate' => $data['rates'][$to],
                'from' => $from,
                'to' => $to
            ]);
            exit;
        }
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Não foi possível obter a taxa de câmbio'
    ]);
});

// Executa o roteamento
Router::dispatch();