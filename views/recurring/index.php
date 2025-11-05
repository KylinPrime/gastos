<?php
$pageTitle = 'Gastos Recorrentes - ' . $config['app_name'];
$currentPage = 'recurring';
ob_start();
?>

<style>
    .recurring-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .recurring-item { display: flex; align-items: center; gap: 20px; padding: 20px; border-radius: 12px; background: #f7fafc; margin-bottom: 15px; transition: all 0.3s; }
    .recurring-item:hover { background: #edf2f7; transform: translateY(-2px); }
    .recurring-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--gradient); color: white; font-size: 24px; flex-shrink: 0; }
    .recurring-content { flex: 1; }
    .recurring-title { font-size: 18px; font-weight: 600; color: #2d3748; margin-bottom: 5px; }
    .recurring-meta { font-size: 13px; color: #718096; display: flex; gap: 15px; flex-wrap: wrap; }
    .recurring-amount { text-align: right; }
    .recurring-value { font-size: 24px; font-weight: 700; color: var(--primary-color); }
    .recurring-freq { font-size: 12px; color: #718096; margin-top: 5px; }
    .badge-frequency { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .badge-daily { background: #fff3cd; color: #856404; }
    .badge-weekly { background: #d1ecf1; color: #0c5460; }
    .badge-monthly { background: #d4edda; color: #155724; }
    .btn-icon { background: #e2e8f0; border: none; padding: 10px 12px; border-radius: 8px; cursor: pointer; margin-left: 5px; }
    .btn-icon:hover { background: #cbd5e0; }
    .modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
    .modal.show { display: flex; }
    .modal-content { background: white; border-radius: 15px; padding: 30px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; color: #4a5568; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
    .form-control { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 15px; }
</style>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h1 style="font-size: 28px; font-weight: 700; color: #2d3748;">
        <i class="fas fa-sync-alt"></i> Gastos Recorrentes
    </h1>
    <button onclick="showCreateModal()" class="btn btn-primary">
        <i class="fas fa-plus"></i> Novo Recorrente
    </button>
</div>

<div class="recurring-card">
    <?php if (!empty($recurrings)): ?>
        <?php foreach ($recurrings as $recurring): ?>
            <div class="recurring-item">
                <div class="recurring-icon">
                    <i class="fas fa-redo"></i>
                </div>
                <div class="recurring-content">
                    <div class="recurring-title"><?php echo htmlspecialchars($recurring['title']); ?></div>
                    <div class="recurring-meta">
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($recurring['category_name']); ?></span>
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($recurring['user_name']); ?></span>
                        <span>
                            <?php
                            $freqLabels = [
                                'daily' => 'Diário',
                                'weekly' => 'Semanal',
                                'monthly' => 'Mensal'
                            ];
                            $freqClass = 'badge-' . $recurring['frequency'];
                            ?>
                            <span class="badge-frequency <?php echo $freqClass; ?>">
                                <?php echo $freqLabels[$recurring['frequency']]; ?>
                            </span>
                        </span>
                        <span><i class="fas fa-calendar"></i> Próximo: <?php echo date('d/m/Y', strtotime($recurring['next_generation'])); ?></span>
                    </div>
                </div>
                <div class="recurring-amount">
                    <div class="recurring-value">
                        <?php echo $recurring['currency']; ?> <?php echo number_format($recurring['amount'], 2, ',', '.'); ?>
                    </div>
                    <div class="recurring-freq">
                        Desde <?php echo date('d/m/Y', strtotime($recurring['start_date'])); ?>
                    </div>
                </div>
                <div>
                    <?php if ($user['type'] == USER_TYPE_ADMIN): ?>
                        <button onclick="generateNow(<?php echo $recurring['id']; ?>)" class="btn-icon" title="Gerar Agora">
                            <i class="fas fa-play"></i>
                        </button>
                    <?php endif; ?>
                    <button onclick="deactivate(<?php echo $recurring['id']; ?>, '<?php echo htmlspecialchars($recurring['title']); ?>')" 
                            class="btn-icon" style="background: #dc3545; color: white;" title="Desativar">
                        <i class="fas fa-stop"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; color: #a0aec0;">
            <i class="fas fa-sync-alt" style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;"></i>
            <h3 style="font-size: 20px; margin-bottom: 10px; color: #4a5568;">Nenhum gasto recorrente</h3>
            <p>Crie gastos que se repetem automaticamente</p>
        </div>
    <?php endif; ?>
</div>

<!-- Create Modal -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-bottom: 20px;">Novo Gasto Recorrente</h3>
        <form method="POST" action="<?php echo Router::url('/recurring/create'); ?>">
            <?php echo CSRF::field(); ?>
            
            <div class="form-group">
                <label class="form-label">Título *</label>
                <input type="text" name="title" class="form-control" required>
            </div>

            <?php if ($user['type'] == USER_TYPE_ADMIN): ?>
                <div class="form-group">
                    <label class="form-label">Usuário *</label>
                    <select name="user_id" class="form-control" required>
                        <?php foreach ($users as $userItem): ?>
                            <option value="<?php echo $userItem['id']; ?>"><?php echo htmlspecialchars($userItem['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Categoria *</label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Descrição</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label class="form-label">Valor *</label>
                    <input type="number" name="amount" class="form-control" step="0.01" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Moeda</label>
                    <select name="currency" class="form-control">
                        <option value="BRL">🇧🇷 Real (R$)</option>
                        <option value="CNY">🇨🇳 Yuan (¥)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Frequência *</label>
                <select name="frequency" class="form-control" required>
                    <option value="daily">Diário</option>
                    <option value="weekly">Semanal</option>
                    <option value="monthly">Mensal</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label class="form-label">Data Início *</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Data Fim (opcional)</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
            </div>

            <div style="background: #fef5e7; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <strong style="color: #f39c12;">
                    <?php if ($user['type'] == USER_TYPE_MANAGER): ?>
                        ⚠️ Gastos gerados precisarão de aprovação do administrador
                    <?php else: ?>
                        ✓ Gastos serão gerados e aprovados automaticamente
                    <?php endif; ?>
                </strong>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeModal('createModal')" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Criar</button>
            </div>
        </form>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function showCreateModal() {
        document.getElementById('createModal').classList.add('show');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
    }

    function deactivate(id, title) {
        if (!confirm(`Desativar "${title}"?`)) return;

        fetch(`/gastos/recurring/${id}/deactivate`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken }
        })
        .then(r => r.json())
        .then(data => {
            alert(data.message);
            if (data.success) location.reload();
        });
    }

    function generateNow(id) {
        if (!confirm('Gerar gasto agora?')) return;

        fetch(`/gastos/recurring/${id}/generate`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken }
        })
        .then(r => r.json())
        .then(data => {
            alert(data.message);
            if (data.success) location.reload();
        });
    }

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('show');
        });
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>