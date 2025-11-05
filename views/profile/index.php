<?php
/**
 * Profile View
 * Kylin Prime - Sistema de Controle de Gastos
 */

$pageTitle = $lang['profile'] . ' - ' . $config['app_name'];
$currentPage = 'profile';

require_once __DIR__ . '/../../config/constants.php';

ob_start();
?>

<style>
    .profile-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .profile-header {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 25px;
    }

    .profile-avatar-large {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: var(--gradient);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        font-weight: 700;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }

    .profile-info h1 {
        font-size: 28px;
        color: #2d3748;
        margin-bottom: 5px;
    }

    .profile-meta {
        color: #718096;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    .profile-meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .profile-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid #e2e8f0;
    }

    .tab-button {
        padding: 12px 24px;
        background: none;
        border: none;
        border-bottom: 3px solid transparent;
        color: #718096;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-bottom: -2px;
    }

    .tab-button:hover {
        color: var(--primary-color);
    }

    .tab-button.active {
        color: var(--primary-color);
        border-bottom-color: var(--primary-color);
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .form-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }

    .form-card-header {
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e2e8f0;
    }

    .form-card-title {
        font-size: 20px;
        font-weight: 600;
        color: #2d3748;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        color: #4a5568;
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        font-size: 15px;
        transition: all 0.3s ease;
        outline: none;
    }

    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(255,81,47,0.1);
    }

    .form-control:disabled {
        background: #f7fafc;
        cursor: not-allowed;
    }

    .form-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23718096' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        padding-right: 40px;
    }

    .form-help {
        font-size: 13px;
        color: #718096;
        margin-top: 5px;
    }

    .form-error {
        font-size: 13px;
        color: #e53e3e;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary {
        background: var(--gradient);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(255,81,47,0.3);
    }

    .btn-secondary {
        background: #e2e8f0;
        color: #4a5568;
    }

    .btn-secondary:hover {
        background: #cbd5e0;
    }

    .btn-danger {
        background: #fc8181;
        color: white;
    }

    .btn-danger:hover {
        background: #f56565;
    }

    .theme-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }

    .theme-card {
        border: 3px solid #e2e8f0;
        border-radius: 10px;
        padding: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .theme-card:hover {
        border-color: var(--primary-color);
        transform: translateY(-3px);
    }

    .theme-card.active {
        border-color: var(--primary-color);
        background: #f7fafc;
    }

    .theme-preview {
        height: 60px;
        border-radius: 8px;
        margin-bottom: 10px;
    }

    .theme-name {
        font-weight: 600;
        color: #2d3748;
        text-align: center;
    }

    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 28px;
    }

    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e0;
        transition: .4s;
        border-radius: 28px;
    }

    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 20px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }

    input:checked + .toggle-slider {
        background: var(--gradient);
    }

    input:checked + .toggle-slider:before {
        transform: translateX(22px);
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }

        .profile-header {
            flex-direction: column;
            text-align: center;
        }

        .profile-meta {
            justify-content: center;
        }

        .theme-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="profile-container">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar-large">
            <?php echo strtoupper(substr($userDetails['name'], 0, 1)); ?>
        </div>
        <div class="profile-info">
            <h1><?php echo htmlspecialchars($userDetails['name']); ?></h1>
            <div class="profile-meta">
                <span class="profile-meta-item">
                    <i class="fas fa-envelope"></i>
                    <?php echo htmlspecialchars($userDetails['email']); ?>
                </span>
                <span class="profile-meta-item">
                    <i class="fas fa-user"></i>
                    <?php 
                    $types = [
                        USER_TYPE_SELLER => $lang['seller'],
                        USER_TYPE_MANAGER => $lang['manager'],
                        USER_TYPE_ADMIN => $lang['admin']
                    ];
                    echo $types[$userDetails['type']];
                    ?>
                </span>
                <span class="profile-meta-item">
                    <i class="fas fa-clock"></i>
                    <?php echo $lang['last_login']; ?>: 
                    <?php echo $userDetails['last_login'] ? date('d/m/Y H:i', strtotime($userDetails['last_login'])) : 'N/A'; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="profile-tabs">
        <button class="tab-button active" onclick="switchTab('info')">
            <i class="fas fa-user"></i> <?php echo $lang['edit_profile']; ?>
        </button>
        <button class="tab-button" onclick="switchTab('preferences')">
            <i class="fas fa-cog"></i> <?php echo $lang['preferences']; ?>
        </button>
        <button class="tab-button" onclick="switchTab('security')">
            <i class="fas fa-lock"></i> <?php echo $lang['change_password']; ?>
        </button>
    </div>

    <!-- Tab: Personal Info -->
    <div id="tab-info" class="tab-content active">
        <div class="form-card">
            <div class="form-card-header">
                <h2 class="form-card-title"><?php echo $lang['edit_profile']; ?></h2>
            </div>

            <form method="POST" action="<?php echo Router::url('/profile/update'); ?>">
                <?php echo CSRF::field(); ?>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['name']; ?> *</label>
                        <input 
                            type="text" 
                            name="name" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($userDetails['name']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['username']; ?> *</label>
                        <input 
                            type="text" 
                            name="username" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($userDetails['username']); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><?php echo $lang['email']; ?> *</label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control" 
                        value="<?php echo htmlspecialchars($userDetails['email']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label"><?php echo $lang['type']; ?></label>
                    <input 
                        type="text" 
                        class="form-control" 
                        value="<?php echo $types[$userDetails['type']]; ?>"
                        disabled
                    >
                    <small class="form-help">
                        <?php echo $lang['type']; ?> não pode ser alterado
                    </small>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $lang['save']; ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Tab: Preferences -->
    <div id="tab-preferences" class="tab-content">
        <form method="POST" action="<?php echo Router::url('/profile/preferences'); ?>">
            <?php echo CSRF::field(); ?>

            <!-- Idioma e Moeda -->
            <div class="form-card">
                <div class="form-card-header">
                    <h2 class="form-card-title"><?php echo $lang['language']; ?> & <?php echo $lang['currency']; ?></h2>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['language']; ?></label>
                        <select name="language" class="form-control form-select">
                            <option value="pt_BR" <?php echo $userDetails['language'] == 'pt_BR' ? 'selected' : ''; ?>>
                                🇧🇷 Português (Brasil)
                            </option>
                            <option value="zh_CN" <?php echo $userDetails['language'] == 'zh_CN' ? 'selected' : ''; ?>>
                                🇨🇳 中文 (简体)
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['currency']; ?></label>
                        <select name="currency" class="form-control form-select">
                            <option value="BRL" <?php echo $userDetails['currency'] == 'BRL' ? 'selected' : ''; ?>>
                                🇧🇷 Real (R$)
                            </option>
                            <option value="CNY" <?php echo $userDetails['currency'] == 'CNY' ? 'selected' : ''; ?>>
                                🇨🇳 Yuan (¥)
                            </option>
                        </select>
                        <small class="form-help">
                            Conversão em tempo real será aplicada automaticamente
                        </small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $lang['save']; ?>
                </button>
            </div>
        </form>

        <!-- Tema -->
        <div class="form-card">
            <div class="form-card-header">
                <h2 class="form-card-title"><?php echo $lang['theme']; ?></h2>
            </div>

            <form method="POST" action="<?php echo Router::url('/profile/preferences'); ?>" id="themeForm">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="language" value="<?php echo $userDetails['language']; ?>">
                <input type="hidden" name="currency" value="<?php echo $userDetails['currency']; ?>">
                <input type="hidden" name="theme" id="selectedTheme" value="<?php echo $userDetails['theme']; ?>">

                <div class="theme-grid">
                    <?php foreach ($AVAILABLE_THEMES as $key => $theme): ?>
                        <label class="theme-card <?php echo $userDetails['theme'] == $key ? 'active' : ''; ?>">
                            <input 
                                type="radio" 
                                name="theme_radio" 
                                value="<?php echo $key; ?>" 
                                <?php echo $userDetails['theme'] == $key ? 'checked' : ''; ?>
                                style="display: none;"
                                onchange="selectTheme('<?php echo $key; ?>')"
                            >
                            <div class="theme-preview" style="background: <?php echo $theme['gradient']; ?>;"></div>
                            <div class="theme-name"><?php echo $theme['name']; ?></div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tab: Security -->
    <div id="tab-security" class="tab-content">
        <!-- Change Password -->
        <div class="form-card">
            <div class="form-card-header">
                <h2 class="form-card-title"><?php echo $lang['change_password']; ?></h2>
            </div>

            <form method="POST" action="<?php echo Router::url('/profile/password'); ?>">
                <?php echo CSRF::field(); ?>

                <div class="form-group">
                    <label class="form-label"><?php echo $lang['current_password']; ?> *</label>
                    <input 
                        type="password" 
                        name="current_password" 
                        class="form-control" 
                        required
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['new_password']; ?> *</label>
                        <input 
                            type="password" 
                            name="new_password" 
                            class="form-control" 
                            required
                            minlength="8"
                        >
                        <small class="form-help">
                            Mínimo 8 caracteres com maiúsculas, minúsculas, números e símbolos
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?php echo $lang['confirm_password']; ?> *</label>
                        <input 
                            type="password" 
                            name="new_password_confirmation" 
                            class="form-control" 
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $lang['change_password']; ?>
                </button>
            </form>
        </div>

        <!-- 2FA -->
        <div class="form-card">
            <div class="form-card-header">
                <h2 class="form-card-title">Autenticação de Dois Fatores (2FA)</h2>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; padding: 20px; background: #f7fafc; border-radius: 10px;">
                <div>
                    <div style="font-weight: 600; color: #2d3748; margin-bottom: 5px;">
                        Status: <?php echo $userDetails['two_factor_enabled'] ? 'Ativado' : 'Desativado'; ?>
                    </div>
                    <div style="font-size: 14px; color: #718096;">
                        <?php if ($userDetails['two_factor_enabled']): ?>
                            2FA está protegendo sua conta
                        <?php else: ?>
                            Adicione uma camada extra de segurança
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" action="<?php echo Router::url('/profile/toggle-2fa'); ?>">
                    <?php echo CSRF::field(); ?>
                    <label class="toggle-switch">
                        <input 
                            type="checkbox" 
                            <?php echo $userDetails['two_factor_enabled'] ? 'checked' : ''; ?>
                            onchange="this.form.submit()"
                        >
                        <span class="toggle-slider"></span>
                    </label>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function switchTab(tabName) {
        // Remove active class from all tabs and contents
        document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

        // Add active class to selected tab and content
        event.target.classList.add('active');
        document.getElementById('tab-' + tabName).classList.add('active');
    }

    function selectTheme(themeName) {
        document.getElementById('selectedTheme').value = themeName;
        
        // Update active state
        document.querySelectorAll('.theme-card').forEach(card => {
            card.classList.remove('active');
        });
        event.target.closest('.theme-card').classList.add('active');

        // Submit form
        document.getElementById('themeForm').submit();
    }
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>