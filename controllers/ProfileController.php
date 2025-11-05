<?php
/**
 * Profile Controller
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseController.php';

class ProfileController extends BaseController {
    
    /**
     * Página de perfil
     */
    public function index() {
        $userDetails = User::find($this->user['id']);
        
        $this->view('profile/index', [
            'userDetails' => $userDetails
        ]);
    }

    /**
     * Atualiza informações do perfil
     */
    public function updateProfile() {
        CSRF::verify();

        $validator = new Validator($_POST);
        $validator->required('name', $this->lang['required'])
                  ->min('name', 3)
                  ->required('email', $this->lang['required'])
                  ->email('email', $this->lang['invalid_email'])
                  ->required('username', $this->lang['required'])
                  ->min('username', 3);

        // Verifica unicidade de email (exceto o próprio)
        if (User::exists('email', $_POST['email'])) {
            $existing = User::whereOne('email', $_POST['email']);
            if ($existing['id'] != $this->user['id']) {
                $validator->custom('email', function() { return false; }, 'Email já está em uso');
            }
        }

        // Verifica unicidade de username (exceto o próprio)
        if (User::exists('username', $_POST['username'])) {
            $existing = User::whereOne('username', $_POST['username']);
            if ($existing['id'] != $this->user['id']) {
                $validator->custom('username', function() { return false; }, 'Username já está em uso');
            }
        }

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            Session::set('old', $_POST);
            $this->redirect('/profile', null, 'error');
        }

        // Atualiza perfil
        User::updateProfile($this->user['id'], [
            'name' => Validator::sanitize($_POST['name']),
            'email' => Validator::sanitize($_POST['email']),
            'username' => Validator::sanitize($_POST['username'])
        ]);

        // Atualiza sessão
        Session::set('user_name', $_POST['name']);
        Session::set('user_email', $_POST['email']);

        // Log de auditoria
        $this->logAudit(AUDIT_EDIT_USER, [
            'user_id' => $this->user['id'],
            'action' => 'update_profile'
        ]);

        $this->redirect('/profile', 'Perfil atualizado com sucesso', 'success');
    }

    /**
     * Atualiza preferências
     */
    public function updatePreferences() {
        CSRF::verify();

        $language = $_POST['language'] ?? 'pt_BR';
        $theme = $_POST['theme'] ?? 'sunset';
        $currency = $_POST['currency'] ?? 'BRL';

        // Valida valores
        $validLanguages = $this->config['available_languages'];
        $validCurrencies = $this->config['available_currencies'];

        if (!in_array($language, $validLanguages)) {
            $language = 'pt_BR';
        }

        if (!in_array($currency, $validCurrencies)) {
            $currency = 'BRL';
        }

        // Atualiza no banco
        User::updatePreferences($this->user['id'], $language, $theme, $currency);

        // Atualiza sessão
        Session::set('user_language', $language);
        Session::set('user_theme', $theme);
        Session::set('user_currency', $currency);

        $this->redirect('/profile', 'Preferências atualizadas com sucesso', 'success');
    }

    /**
     * Atualiza senha
     */
    public function updatePassword() {
        CSRF::verify();

        $validator = new Validator($_POST);
        $validator->required('current_password')
                  ->required('new_password')
                  ->min('new_password', 8)
                  ->strongPassword('new_password')
                  ->required('new_password_confirmation')
                  ->confirmed('new_password');

        if ($validator->fails()) {
            Session::set('errors', $validator->errors());
            $this->redirect('/profile', 'Erro ao atualizar senha', 'error');
        }

        // Verifica senha atual
        $userDetails = User::find($this->user['id']);
        if (!password_verify($_POST['current_password'], $userDetails['password'])) {
            Session::set('error', 'Senha atual incorreta');
            $this->redirect('/profile', null, 'error');
        }

        // Atualiza senha
        User::updatePassword($this->user['id'], $_POST['new_password']);

        // Log de auditoria
        $this->logAudit(AUDIT_EDIT_USER, [
            'user_id' => $this->user['id'],
            'action' => 'change_password'
        ]);

        $this->redirect('/profile', 'Senha atualizada com sucesso', 'success');
    }

    /**
     * Toggle 2FA
     */
    public function toggle2FA() {
        CSRF::verify();

        User::toggle2FA($this->user['id']);

        $userDetails = User::find($this->user['id']);
        $status = $userDetails['two_factor_enabled'] ? 'ativado' : 'desativado';

        // Log de auditoria
        $this->logAudit(AUDIT_EDIT_USER, [
            'user_id' => $this->user['id'],
            'action' => 'toggle_2fa',
            'status' => $status
        ]);

        $this->redirect('/profile', "2FA $status com sucesso", 'success');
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