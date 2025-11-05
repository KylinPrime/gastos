<?php
/**
 * Configurações Gerais da Aplicação
 * Kylin Prime - Sistema de Controle de Gastos
 */

return [
    // Informações da Aplicação
    'app_name' => 'Kylin Prime - Controle de Gastos',
    'app_version' => '1.0.0',
    'app_url' => 'https://kylinprime.com.br/gastos',
    'base_path' => '/gastos',
    
    // Timezone
    'timezone' => 'America/Sao_Paulo',
    
    // Idioma Padrão
    'default_language' => 'pt_BR',
    'available_languages' => ['pt_BR', 'zh_CN'],
    
    // Tema Padrão
    'default_theme' => 'sunset',
    
    // Segurança
    'session_lifetime' => 7200, // 2 horas em segundos
    'max_login_attempts' => 5,
    'lockout_time' => 900, // 15 minutos em segundos
    'password_min_length' => 8,
    
    // Upload de Arquivos
    'upload_path' => __DIR__ . '/../uploads/receipts/',
    'max_file_size' => 5242880, // 5MB em bytes
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'pdf', 'webp'],
    'max_attachments' => 5,
    
    // Moedas
    'default_currency' => 'BRL',
    'available_currencies' => ['BRL', 'CNY'],
    'currency_symbols' => [
        'BRL' => 'R$',
        'CNY' => '¥'
    ],
    'exchange_api' => 'https://api.exchangerate-api.com/v4/latest/', // API gratuita
    
    // Paginação
    'items_per_page' => 20,
    
    // Logs
    'enable_audit_logs' => true,
    'log_path' => __DIR__ . '/../logs/',
    
    // Backup (para VPS futuro)
    'backup_enabled' => false,
    'backup_path' => __DIR__ . '/../backups/',
    
    // Email (configurar futuramente se necessário)
    'email_enabled' => false,
    'smtp_host' => '',
    'smtp_port' => 587,
    'smtp_user' => '',
    'smtp_password' => '',
    'email_from' => 'noreply@kylinprime.com.br',
    'email_from_name' => 'Kylin Prime',
    
    // 2FA
    'enable_2fa' => true,
    '2fa_required_for_admin' => true,
    
    // Cache
    'cache_enabled' => true,
    'cache_time' => 3600, // 1 hora
    
    // Debug (desabilitar em produção)
    'debug' => false,
    'display_errors' => false,
];