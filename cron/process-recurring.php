<?php
/**
 * Cron Job - Processamento de Gastos Recorrentes
 * Kylin Prime - Sistema de Controle de Gastos
 * 
 * Executar diariamente via cron:
 * 0 6 * * * /usr/bin/php /path/to/gastos/cron/process-recurring.php
 */

// Carrega configurações
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

// Autoload classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../core/' . $class . '.php',
        __DIR__ . '/../models/' . $class . '.php'
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Log de execução
$logFile = __DIR__ . '/../logs/recurring_' . date('Y-m-d') . '.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

logMessage("=== Iniciando processamento de gastos recorrentes ===");

try {
    // Busca gastos recorrentes prontos para gerar
    $pending = RecurringExpense::getPendingGeneration();
    
    logMessage("Encontrados " . count($pending) . " gastos recorrentes para processar");

    $generated = 0;
    $errors = [];

    foreach ($pending as $recurring) {
        try {
            logMessage("Processando: {$recurring['title']} (ID: {$recurring['id']})");
            
            $expenseId = RecurringExpense::generateExpense($recurring['id']);
            
            if ($expenseId) {
                $generated++;
                logMessage("✓ Gasto gerado com sucesso (Expense ID: $expenseId)");
                
                // Cria notificação para o usuário
                $db = Database::getInstance();
                $sql = "INSERT INTO notifications (user_id, type, title, message, link, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())";
                
                $db->query($sql, [
                    $recurring['user_id'],
                    NOTIFICATION_EXPENSE_CREATED,
                    'Gasto Recorrente Gerado',
                    "O gasto '{$recurring['title']}' foi gerado automaticamente",
                    "/expenses/{$expenseId}"
                ]);
                
                logMessage("✓ Notificação enviada para usuário {$recurring['user_id']}");
            } else {
                $errors[] = "Falha ao gerar gasto ID {$recurring['id']}";
                logMessage("✗ Falha ao gerar gasto");
            }
            
        } catch (Exception $e) {
            $errorMsg = "Erro no recorrente ID {$recurring['id']}: " . $e->getMessage();
            $errors[] = $errorMsg;
            logMessage("✗ ERRO: " . $errorMsg);
        }
    }

    logMessage("=== Processamento concluído ===");
    logMessage("Total processados: " . count($pending));
    logMessage("Gerados com sucesso: $generated");
    logMessage("Erros: " . count($errors));

    if (!empty($errors)) {
        logMessage("Lista de erros:");
        foreach ($errors as $error) {
            logMessage("  - $error");
        }
    }

    // Envia email para admins se houver erros (futuro)
    if (!empty($errors) && $appConfig['email_enabled']) {
        // TODO: Implementar envio de email
    }

    echo "Processamento concluído!\n";
    echo "Gerados: $generated\n";
    echo "Erros: " . count($errors) . "\n";

} catch (Exception $e) {
    logMessage("ERRO CRÍTICO: " . $e->getMessage());
    echo "ERRO: " . $e->getMessage() . "\n";
    exit(1);
}

logMessage("=== Fim da execução ===\n");