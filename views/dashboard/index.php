<?php
/**
 * Dashboard View
 * Kylin Prime - Sistema de Controle de Gastos
 */

$pageTitle = $lang['dashboard'] . ' - ' . $config['app_name'];
$currentPage = 'dashboard';

ob_start();
?>

<style>
    .page-header {
        margin-bottom: 30px;
    }

    .page-title {
        font-size: 28px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 5px;
    }

    .page-subtitle {
        color: #718096;
        font-size: 14px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient);
    }

    .stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }

    .stat-title {
        font-size: 14px;
        color: #718096;
        font-weight: 500;
    }

    .stat-icon {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: white;
        background: var(--gradient);
    }

    .stat-value {
        font-size: 32px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 5px;
    }

    .stat-change {
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .stat-change.positive {
        color: #48bb78;
    }

    .stat-change.negative {
        color: #f56565;
    }

    .content-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }

    .card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e2e8f0;
    }

    .card-title {
        font-size: 18px;
        font-weight: 600;
        color: #2d3748;
    }

    .card-action {
        color: var(--primary-color);
        font-size: 14px;
        text-decoration: none;
        font-weight: 500;
    }

    .card-action:hover {
        text-decoration: underline;
    }

    .expense-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .expense-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        border-radius: 10px;
        background: #f7fafc;
        transition: background 0.2s ease;
    }

    .expense-item:hover {
        background: #edf2f7;
    }

    .expense-icon {
        width: 45px;
        height: 45px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        color: white;
        background: var(--gradient);
    }

    .expense-info {
        flex: 1;
    }

    .expense-title {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 3px;
    }

    .expense-meta {
        font-size: 12px;
        color: #718096;
    }

    .expense-amount {
        text-align: right;
    }

    .expense-value {
        font-weight: 700;
        color: #2d3748;
        font-size: 16px;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 5px;
    }

    .badge-pending {
        background: #fef5e7;
        color: #f39c12;
    }

    .badge-approved {
        background: #d4edda;
        color: #28a745;
    }

    .badge-rejected {
        background: #f8d7da;
        color: #dc3545;
    }

    .chart-container {
        position: relative;
        height: 300px;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #a0aec0;
    }

    .empty-state i {
        font-size: 48px;
        margin-bottom: 15px;
        opacity: 0.5;
    }

    @media (max-width: 1024px) {
        .content-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">
    <h1 class="page-title">
        <?php echo $lang['welcome_back']; ?>, <?php echo htmlspecialchars($user['name']); ?>! 👋
    </h1>
    <p class="page-subtitle">
        <?php echo date('l, d \d\e F \d\e Y'); ?>
    </p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?php echo $lang['total_expenses']; ?></span>
            <div class="stat-icon">
                <i class="fas fa-receipt"></i>
            </div>
        </div>
        <div class="stat-value"><?php echo number_format($stats['overall']['total'] ?? 0); ?></div>
        <div class="stat-change">
            <i class="fas fa-arrow-up"></i>
            <?php echo $lang['this_month']; ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?php echo $lang['pending_expenses']; ?></span>
            <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="stat-value"><?php echo number_format($stats['overall']['pending'] ?? 0); ?></div>
        <div class="stat-change">
            <?php echo number_format($stats['overall']['total_pending'] ?? 0, 2, ',', '.'); ?> BRL
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?php echo $lang['approved_expenses']; ?></span>
            <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stat-value"><?php echo number_format($stats['overall']['approved'] ?? 0); ?></div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i>
            <?php echo number_format($stats['overall']['total_approved'] ?? 0, 2, ',', '.'); ?> BRL
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?php echo $lang['this_month']; ?></span>
            <div class="stat-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                <i class="fas fa-calendar"></i>
            </div>
        </div>
        <div class="stat-value"><?php echo number_format($stats['this_month']['total'] ?? 0); ?></div>
        <div class="stat-change">
            <?php echo number_format($stats['this_month']['total_amount'] ?? 0, 2, ',', '.'); ?> BRL
        </div>
    </div>
</div>

<!-- Content Grid -->
<div class="content-grid">
    <!-- Recent Expenses -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $lang['recent_expenses']; ?></h2>
            <a href="<?php echo Router::url('/expenses'); ?>" class="card-action">
                <?php echo $lang['view']; ?> <?php echo $lang['expenses']; ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <?php if (!empty($recentExpenses)): ?>
            <div class="expense-list">
                <?php foreach (array_slice($recentExpenses, 0, 5) as $expense): ?>
                    <div class="expense-item">
                        <div class="expense-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="expense-info">
                            <div class="expense-title"><?php echo htmlspecialchars($expense['title']); ?></div>
                            <div class="expense-meta">
                                <?php echo htmlspecialchars($expense['category_name']); ?> • 
                                <?php echo date('d/m/Y', strtotime($expense['date'])); ?>
                                <?php if ($user['type'] >= USER_TYPE_MANAGER): ?>
                                    • <?php echo htmlspecialchars($expense['user_name']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="expense-amount">
                            <div class="expense-value">
                                <?php echo $expense['currency']; ?> <?php echo number_format($expense['amount'], 2, ',', '.'); ?>
                            </div>
                            <span class="badge badge-<?php echo $expense['status']; ?>">
                                <?php echo $lang['status_' . $expense['status']]; ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p><?php echo $lang['no_data']; ?></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions & Stats -->
    <div>
        <!-- Quick Actions -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h2 class="card-title"><?php echo $lang['actions']; ?></h2>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                <a href="<?php echo Router::url('/expenses/create'); ?>" class="expense-item" style="text-decoration: none; cursor: pointer;">
                    <div class="expense-icon">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div class="expense-info">
                        <div class="expense-title"><?php echo $lang['add_expense']; ?></div>
                        <div class="expense-meta"><?php echo $lang['expenses']; ?></div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #a0aec0;"></i>
                </a>

                <a href="<?php echo Router::url('/reports'); ?>" class="expense-item" style="text-decoration: none; cursor: pointer;">
                    <div class="expense-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="expense-info">
                        <div class="expense-title"><?php echo $lang['reports']; ?></div>
                        <div class="expense-meta"><?php echo $lang['charts']; ?></div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #a0aec0;"></i>
                </a>

                <?php if (isset($stats['pending_approval']) && $stats['pending_approval'] > 0): ?>
                    <a href="<?php echo Router::url('/expenses?status=pending'); ?>" class="expense-item" style="text-decoration: none; cursor: pointer; background: #fef5e7;">
                        <div class="expense-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="expense-info">
                            <div class="expense-title"><?php echo $lang['pending_expenses']; ?></div>
                            <div class="expense-meta"><?php echo $stats['pending_approval']; ?> pendentes</div>
                        </div>
                        <i class="fas fa-chevron-right" style="color: #a0aec0;"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Period Stats -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Períodos</h2>
            </div>

            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: #4a5568;"><?php echo $lang['today']; ?></span>
                        <span style="font-weight: 700; color: #2d3748;">
                            <?php echo number_format($stats['today']['total'] ?? 0); ?>
                        </span>
                    </div>
                    <div style="background: #e2e8f0; height: 6px; border-radius: 3px; overflow: hidden;">
                        <div style="background: var(--gradient); height: 100%; width: <?php echo min(100, ($stats['today']['total'] ?? 0) * 10); ?>%;"></div>
                    </div>
                </div>

                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: #4a5568;"><?php echo $lang['this_week']; ?></span>
                        <span style="font-weight: 700; color: #2d3748;">
                            <?php echo number_format($stats['this_week']['total'] ?? 0); ?>
                        </span>
                    </div>
                    <div style="background: #e2e8f0; height: 6px; border-radius: 3px; overflow: hidden;">
                        <div style="background: var(--gradient); height: 100%; width: <?php echo min(100, ($stats['this_week']['total'] ?? 0) * 5); ?>%;"></div>
                    </div>
                </div>

                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: #4a5568;"><?php echo $lang['this_month']; ?></span>
                        <span style="font-weight: 700; color: #2d3748;">
                            <?php echo number_format($stats['this_month']['total'] ?? 0); ?>
                        </span>
                    </div>
                    <div style="background: #e2e8f0; height: 6px; border-radius: 3px; overflow: hidden;">
                        <div style="background: var(--gradient); height: 100%; width: <?php echo min(100, ($stats['this_month']['total'] ?? 0) * 2); ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $lang['by_category']; ?></h2>
        </div>
        <div class="chart-container">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $lang['monthly']; ?> (30 dias)</h2>
        </div>
        <div class="chart-container">
            <canvas id="dailyChart"></canvas>
        </div>
    </div>
</div>

<script>
    // Dados para gráficos
    const chartData = <?php echo json_encode($chartData); ?>;

    // Gráfico por Categoria
    if (chartData.by_category.length > 0) {
        const ctxCategory = document.getElementById('categoryChart').getContext('2d');
        new Chart(ctxCategory, {
            type: 'doughnut',
            data: {
                labels: chartData.by_category.map(item => item.name),
                datasets: [{
                    data: chartData.by_category.map(item => item.total),
                    backgroundColor: [
                        '#FF512F', '#F09819', '#FF6B35', '#4A90E2', '#8E2DE2',
                        '#3CB371', '#EB3349', '#FF6B6B', '#134E5E', '#6C757D'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Gráfico por Dia
    if (chartData.by_day.length > 0) {
        const ctxDaily = document.getElementById('dailyChart').getContext('2d');
        new Chart(ctxDaily, {
            type: 'line',
            data: {
                labels: chartData.by_day.map(item => {
                    const date = new Date(item.day);
                    return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
                }),
                datasets: [{
                    label: 'Gastos',
                    data: chartData.by_day.map(item => item.total),
                    borderColor: '#FF512F',
                    backgroundColor: 'rgba(255, 81, 47, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR');
                            }
                        }
                    }
                }
            }
        });
    }
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>