<?php
/**
 * Configuração do Banco de Dados
 * Kylin Prime - Sistema de Controle de Gastos
 */

return [
    'host' => 'localhost',
    'database' => 'u220553158_kylin_gastos',
    'username' => 'u220553158_kylin_gastos',
    'password' => 'Adson1806@#$%',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]
];