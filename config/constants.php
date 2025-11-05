<?php
/**
 * Constantes do Sistema
 * Kylin Prime - Sistema de Controle de Gastos
 */

// Tipos de Usuário
define('USER_TYPE_SELLER', 1);
define('USER_TYPE_MANAGER', 2);
define('USER_TYPE_ADMIN', 3);

// Status de Gastos
define('EXPENSE_STATUS_PENDING', 'pending');
define('EXPENSE_STATUS_APPROVED', 'approved');
define('EXPENSE_STATUS_REJECTED', 'rejected');

// Tipos de Recorrência
define('RECURRING_DAILY', 'daily');
define('RECURRING_WEEKLY', 'weekly');
define('RECURRING_MONTHLY', 'monthly');

// Tipos de Notificação
define('NOTIFICATION_EXPENSE_CREATED', 'expense_created');
define('NOTIFICATION_EXPENSE_APPROVED', 'expense_approved');
define('NOTIFICATION_EXPENSE_REJECTED', 'expense_rejected');
define('NOTIFICATION_EXPENSE_EDITED', 'expense_edited');
define('NOTIFICATION_LIMIT_CHANGED', 'limit_changed');
define('NOTIFICATION_RECURRING_PENDING', 'recurring_pending');

// Ações de Auditoria
define('AUDIT_LOGIN', 'login');
define('AUDIT_LOGOUT', 'logout');
define('AUDIT_CREATE_EXPENSE', 'create_expense');
define('AUDIT_EDIT_EXPENSE', 'edit_expense');
define('AUDIT_DELETE_EXPENSE', 'delete_expense');
define('AUDIT_APPROVE_EXPENSE', 'approve_expense');
define('AUDIT_REJECT_EXPENSE', 'reject_expense');
define('AUDIT_CREATE_USER', 'create_user');
define('AUDIT_EDIT_USER', 'edit_user');
define('AUDIT_DELETE_USER', 'delete_user');
define('AUDIT_CREATE_CATEGORY', 'create_category');
define('AUDIT_EDIT_CATEGORY', 'edit_category');
define('AUDIT_DELETE_CATEGORY', 'delete_category');
define('AUDIT_CHANGE_LIMIT', 'change_limit');
define('AUDIT_CHANGE_SETTINGS', 'change_settings');

// Permissões
$USER_PERMISSIONS = [
    USER_TYPE_SELLER => [
        'add_expense',
        'view_own_expenses',
        'edit_own_pending_expenses',
        'view_own_charts',
        'edit_profile'
    ],
    USER_TYPE_MANAGER => [
        'add_expense',
        'view_own_expenses',
        'view_sellers_expenses',
        'edit_own_pending_expenses',
        'approve_sellers_expenses',
        'reject_sellers_expenses',
        'view_own_charts',
        'view_sellers_charts',
        'create_recurring_expense',
        'edit_profile'
    ],
    USER_TYPE_ADMIN => [
        'add_expense',
        'view_all_expenses',
        'edit_all_expenses',
        'approve_all_expenses',
        'reject_all_expenses',
        'view_all_charts',
        'create_recurring_expense',
        'manage_users',
        'manage_categories',
        'manage_limits',
        'manage_settings',
        'view_audit_logs',
        'export_reports',
        'edit_profile',
        'bulk_operations'
    ]
];

// Temas Disponíveis
$AVAILABLE_THEMES = [
    'sunset' => [
        'name' => 'Sunset (Padrão)',
        'primary' => '#FF512F',
        'secondary' => '#F09819',
        'accent' => '#FF6B35',
        'gradient' => 'linear-gradient(135deg, #FF512F 0%, #F09819 50%, #FF6B35 100%)'
    ],
    'ocean' => [
        'name' => 'Ocean',
        'primary' => '#2E3192',
        'secondary' => '#1BFFFF',
        'accent' => '#4A90E2',
        'gradient' => 'linear-gradient(135deg, #2E3192 0%, #1BFFFF 100%)'
    ],
    'forest' => [
        'name' => 'Forest',
        'primary' => '#134E5E',
        'secondary' => '#71B280',
        'accent' => '#3CB371',
        'gradient' => 'linear-gradient(135deg, #134E5E 0%, #71B280 100%)'
    ],
    'royal' => [
        'name' => 'Royal',
        'primary' => '#4A00E0',
        'secondary' => '#8E2DE2',
        'accent' => '#B24BF3',
        'gradient' => 'linear-gradient(135deg, #4A00E0 0%, #8E2DE2 100%)'
    ],
    'cherry' => [
        'name' => 'Cherry',
        'primary' => '#EB3349',
        'secondary' => '#F45C43',
        'accent' => '#FF6B6B',
        'gradient' => 'linear-gradient(135deg, #EB3349 0%, #F45C43 100%)'
    ]
];

// Categorias Padrão
$DEFAULT_CATEGORIES = [
    'Transporte',
    'Alimentação',
    'Hospedagem',
    'Material de Escritório',
    'Marketing',
    'Telecomunicações',
    'Manutenção',
    'Combustível',
    'Treinamento',
    'Outros'
];