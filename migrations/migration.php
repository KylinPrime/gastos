<?php
/**
 * Script de Migração do Banco de Dados
 * Kylin Prime - Sistema de Controle de Gastos
 * 
 * Execute este arquivo via navegador ou CLI para criar/atualizar o banco
 */

// Configurações
$dbConfig = require __DIR__ . '/../config/database.php';

// Conectar ao banco
try {
    $dsn = sprintf(
        "mysql:host=%s;charset=%s",
        $dbConfig['host'],
        $dbConfig['charset']
    );

    $pdo = new PDO(
        $dsn,
        $dbConfig['username'],
        $dbConfig['password'],
        $dbConfig['options']
    );

    echo "✓ Conexão com MySQL estabelecida\n<br>";

    // Criar banco de dados se não existir
    $dbName = $dbConfig['database'];
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Banco de dados '$dbName' verificado/criado\n<br>";

    // Selecionar banco
    $pdo->exec("USE `$dbName`");

    // Ler arquivo SQL
    $sqlFile = __DIR__ . '/001_create_tables.sql';
    
    if (!file_exists($sqlFile)) {
        die("❌ Arquivo SQL não encontrado: $sqlFile\n<br>");
    }

    $sql = file_get_contents($sqlFile);
    
    // Remover comentários e dividir em statements
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^(SET|USE)/i', $stmt);
        }
    );

    echo "\n<br>🔄 Executando migrações...\n<br><br>";

    $success = 0;
    $errors = 0;

    foreach ($statements as $statement) {
        try {
            $pdo->exec($statement);
            
            // Identificar o tipo de statement
            if (preg_match('/CREATE TABLE.*`(\w+)`/i', $statement, $matches)) {
                echo "✓ Tabela '{$matches[1]}' criada/verificada\n<br>";
                $success++;
            } elseif (preg_match('/INSERT INTO.*`(\w+)`/i', $statement, $matches)) {
                echo "✓ Dados inseridos em '{$matches[1]}'\n<br>";
                $success++;
            }
        } catch (PDOException $e) {
            // Ignora erro se tabela já existe
            if ($e->getCode() != '42S01') {
                echo "❌ Erro: " . $e->getMessage() . "\n<br>";
                $errors++;
            }
        }
    }

    echo "\n<br>========================================\n<br>";
    echo "✅ Migração concluída!\n<br>";
    echo "✓ $success operações bem-sucedidas\n<br>";
    
    if ($errors > 0) {
        echo "⚠ $errors erros encontrados\n<br>";
    }
    
    echo "========================================\n<br><br>";

    // Verificar usuário admin
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE type = 3");
    $adminCount = $stmt->fetchColumn();

    if ($adminCount == 0) {
        echo "⚠ ATENÇÃO: Nenhum administrador encontrado!\n<br>";
        echo "Por favor, execute novamente a migração ou crie um administrador manualmente.\n<br>";
    } else {
        echo "✓ Administrador padrão criado\n<br>";
        echo "  Email: admin@kylinprime.com.br\n<br>";
        echo "  Usuário: admin\n<br>";
        echo "  Senha: Admin@2025\n<br><br>";
        echo "⚠ IMPORTANTE: Altere a senha após o primeiro login!\n<br>";
    }

    // Estatísticas
    echo "\n<br>📊 Estatísticas do Banco:\n<br>";
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ " . count($tables) . " tabelas criadas\n<br>";
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            echo "  - $table: $count registro(s)\n<br>";
        }
    }

    echo "\n<br>========================================\n<br>";
    echo "🎉 Sistema pronto para uso!\n<br>";
    echo "Acesse: https://kylinprime.com.br/gastos\n<br>";
    echo "========================================\n<br>";

} catch (PDOException $e) {
    echo "❌ ERRO DE CONEXÃO:\n<br>";
    echo $e->getMessage() . "\n<br><br>";
    echo "Verifique as configurações em config/database.php\n<br>";
    exit(1);
}

// Estilo para melhor visualização
echo "<style>
    body {
        font-family: 'Courier New', monospace;
        background: #1e1e1e;
        color: #00ff00;
        padding: 20px;
        line-height: 1.6;
    }
    br { display: block; margin: 3px 0; content: ''; }
</style>";