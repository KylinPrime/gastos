<?php
$pageTitle = 'Administração - ' . $config['app_name'];
$currentPage = 'admin';
ob_start();
?>

<style>
    .admin-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; background: var(--gradient); margin-bottom: 15px; }
    .stat-label { font-size: 13px; color: #718096; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; }
    .stat-value { font-size: 32px; font-weight: 700; color: #2d3748; }
    .activity-card, .session-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .card-title { font-size: 18px; font-weight: 600; color: #2d3748; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #e2e8f0; }
    .activity-item, .session-item { display: flex; align-items: center; gap: 15px; padding: 15px; border-radius: 10px; background: #f7fafc; margin-bottom: 10px; }
    .activity-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--gradient); color: white; flex-shrink: 0; }
    .activity-content { flex: 1; }
    .activity-title { font-weight: 600; color: #2d3748; margin-bottom: 3px; }
    .activity-meta { font-size: 12px; color: #718096; }
    .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
    .action-btn { display: flex; align-items: center; gap: 12px; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-decoration: none; color: #2d3748; transition: all 0.3s; }
    .action-btn:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
    .action-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: var(--gradient); color: white; font-size: 20px; }
</style>

<h1 style="font-size: 28px; font-weight: 700; color: #2d3748; margin-bottom: 20px;">
    <i class="fas fa-cog"></i> Painel Administrativo
</h1>

<!-- Stats -->
<div class="admin-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-label">Usuários</div>
        <div class="stat-value"><?php echo $stats['users']['total'] ?? 0; ?></div>
        <div style="font-size: 13px; color: #718096; margin-top: 5px;">
            <?php echo $stats['users']['active'] ?? 0; ?> ativos
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);"><i class="fas fa-receipt"></i></div>
        <div class="stat-label">Gastos</div>
        <div class="stat-value"><?php echo $stats['expenses']['total'] ?? 0; ?></div>
        <div style="font-size: 13px; color: #718096; margin-top: 5px;">
            <?php echo $stats['expenses']['pending'] ?? 0; ?> pendentes
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-label">Total Aprovado</div>
        <div class="stat-value" style="font-size: 24px;">
            R$ <?php echo number_format($stats['expenses']['total_approved'] ?? 0, 0, ',', '.'); ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);"><i class="fas fa-tags"></i></div>
        <div class="stat-label">Categorias</div>
        <div class="stat-value"><?php echo $stats['categories'] ?? 0; ?></div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="<?php echo Router::url('/admin/users'); ?>" class="action-btn">
        <div class="action-icon"><i class="fas fa-users"></i></div>
        <div>
            <div style="font-weight: 600;">Usuários</div>
            <div style="font-size: 12px; color: #718096;">Gerenciar</div>
        </div>
    </a>

    <a href="<?php echo Router::url('/admin/categories'); ?>" class="action-btn">
        <div class="action-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);"><i class="fas fa-tags"></i></div>
        <div>
            <div style="font-weight: 600;">Categorias</div>
            <div style="font-size: 12px; color: #718096;">Gerenciar</div>
        </div>
    </a>

    <a href="<?php echo Router::url('/admin/settings'); ?>" class="action-btn">
        <div class="action-icon" style="background: linear-gradient(135deg, #28a745, #20c997);"><i class="fas fa-cog"></i></div>
        <div>
            <div style="font-weight: 600;">Configurações</div>
            <div style="font-size: 12px; color: #718096;">Sistema</div>
        </div>
    </a>

    <a href="<?php echo Router::url('/admin/audit-logs'); ?>" class="action-btn">
        <div class="action-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);"><i class="fas fa-history"></i></div>
        <div>
            <div style="font-weight: 600;">Logs</div>
            <div style="font-size: 12px; color: #718096;">Auditoria</div>
        </div>
    </a>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Recent Activities -->
    <div class="activity-card">
        <h3 class="card-title"><i class="fas fa-clock"></i> Atividades Recentes</h3>
        <?php foreach (array_slice($recentActivities, 0, 5) as $activity): ?>
            <div class="activity-item">
                <div class="activity-icon">
                    <?php
                    $icons = [
                        'login' => 'fa-sign-in-alt',
                        'create_expense' => 'fa-plus',
                        'approve_expense' => 'fa-check',
                        'create_user' => 'fa-user-plus',
                        'edit_user' => 'fa-user-edit'
                    ];
                    $icon = $icons[$activity['action']] ?? 'fa-info';
                    ?>
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-title">
                        <?php echo htmlspecialchars($activity['user_name']); ?>
                    </div>
                    <div class="activity-meta">
                        <?php echo ucfirst(str_replace('_', ' ', $activity['action'])); ?> • 
                        <?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Active Sessions -->
    <div class="session-card">
        <h3 class="card-title"><i class="fas fa-users-cog"></i> Sessões Ativas (<?php echo count($activeSessions); ?>)</h3>
        <?php foreach (array_slice($activeSessions, 0, 5) as $session): ?>
            <div class="session-item">
                <div class="activity-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    <i class="fas fa-user"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-title">
                        <?php echo htmlspecialchars($session['user_name']); ?>
                    </div>
                    <div class="activity-meta">
                        <?php echo htmlspecialchars($session['email']); ?> • 
                        <?php echo htmlspecialchars($session['ip_address']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>