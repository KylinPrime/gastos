<?php
$pageTitle = $lang['reports'] . ' - ' . $config['app_name'];
$currentPage = 'reports';
ob_start();
?>

<style>
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
    .page-title { font-size: 28px; font-weight: 700; color: #2d3748; }
    .period-tabs { display: flex; gap: 10px; background: white; padding: 5px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); flex-wrap: wrap; }
    .period-tab { padding: 10px 20px; border: none; background: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #718096; transition: all 0.3s; }
    .period-tab.active { background: var(--gradient); color: white; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
    .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .stat-label { font-size: 13px; color: #718096; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; }
    .stat-value { font-size: 28px; font-weight: 700; color: #2d3748; }
    .chart-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .chart-title { font-size: 18px; font-weight: 600; color: #2d3748; margin-bottom: 20px; }
    .chart-container { position: relative; height: 300px; }
    .export-buttons { display: flex; gap: 10px; }
    .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .btn-primary { background: var(--gradient); color: white; }
    .btn-secondary { background: #e2e8f0; color: #4a5568; }
    .table { width: 100%; border-collapse: collapse; }
    .table th { padding: 12px; text-align: left; font-weight: 600; color: #2d3748; background: #f7fafc; font-size: 13px; }
    .table td { padding: 12px; border-top: 1px solid #e2e8f0; color: #4a5568; }
</style>

<div class="page-header">
    <h1 class="page-title"><?php echo $lang['reports']; ?></h1>
    <div class="export-buttons">
        <a href="<?php echo Router::url('/reports/export/excel?' . http_build_query($_GET)); ?>" class="btn btn-primary">
            <i class="fas fa-file-excel"></i> Exportar Excel
        </a>
    </div>
</div>

<!-- Period Tabs -->
<div class="period-tabs">
    <button class="period-tab <?php echo $period == 'today' ? 'active' : ''; ?>" 
            onclick="changePeriod('today')">Hoje</button>
    <button class="period-tab <?php echo $period == 'week' ? 'active' : ''; ?>" 
            onclick="changePeriod('week')">Semana</button>
    <button class="period-tab <?php echo $period == 'month' ? 'active' : ''; ?>" 
            onclick="changePeriod('month')">Mês</button>
    <button class="period-tab <?php echo $period == 'year' ? 'active' : ''; ?>" 
            onclick="changePeriod('year')">Ano</button>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total de Gastos</div>
        <div class="stat-value"><?php echo number_format($stats['total_expenses'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Valor Total</div>
        <div class="stat-value" style="color: var(--primary-color);">
            R$ <?php echo number_format($stats['total_amount'] ?? 0, 2, ',', '.'); ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Média por Gasto</div>
        <div class="stat-value">
            R$ <?php echo number_format($stats['avg_amount'] ?? 0, 2, ',', '.'); ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Maior Gasto</div>
        <div class="stat-value" style="color: #dc3545;">
            R$ <?php echo number_format($stats['max_amount'] ?? 0, 2, ',', '.'); ?>
        </div>
    </div>
</div>

<!-- Charts -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="chart-card">
        <h3 class="chart-title">Gastos por Categoria</h3>
        <div class="chart-container">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <div class="chart-card">
        <h3 class="chart-title">Timeline</h3>
        <div class="chart-container">
            <canvas id="timelineChart"></canvas>
        </div>
    </div>
</div>

<!-- Top Expenses -->
<div class="chart-card">
    <h3 class="chart-title">Top 10 Maiores Gastos</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Título</th>
                <th>Categoria</th>
                <th>Usuário</th>
                <th>Data</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topExpenses as $expense): ?>
                <tr>
                    <td><?php echo htmlspecialchars($expense['title']); ?></td>
                    <td><?php echo htmlspecialchars($expense['category_name']); ?></td>
                    <td><?php echo htmlspecialchars($expense['user_name']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($expense['date'])); ?></td>
                    <td><strong>R$ <?php echo number_format($expense['amount_brl'], 2, ',', '.'); ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// Category Chart
const categoryData = <?php echo json_encode($byCategory); ?>;
if (categoryData.length > 0) {
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: categoryData.map(c => c.name),
            datasets: [{
                data: categoryData.map(c => c.total),
                backgroundColor: ['#FF512F', '#F09819', '#FF6B35', '#4A90E2', '#8E2DE2', '#3CB371', '#EB3349', '#FF6B6B', '#134E5E', '#6C757D']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

// Timeline Chart
const timelineData = <?php echo json_encode($timeline); ?>;
if (timelineData.length > 0) {
    new Chart(document.getElementById('timelineChart'), {
        type: 'line',
        data: {
            labels: timelineData.map(t => t.period),
            datasets: [{
                label: 'Total (R$)',
                data: timelineData.map(t => t.total),
                borderColor: '#FF512F',
                backgroundColor: 'rgba(255, 81, 47, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        }
    });
}

function changePeriod(period) {
    window.location.href = '<?php echo Router::url('/reports'); ?>?period=' + period;
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>