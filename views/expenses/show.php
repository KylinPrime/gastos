<?php
$pageTitle = $expense['title'] . ' - ' . $config['app_name'];
$currentPage = 'expenses';
ob_start();
?>

<style>
    .expense-header { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .expense-header-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
    .expense-title { font-size: 28px; font-weight: 700; color: #2d3748; margin-bottom: 10px; }
    .expense-meta { display: flex; gap: 20px; flex-wrap: wrap; color: #718096; font-size: 14px; }
    .meta-item { display: flex; align-items: center; gap: 5px; }
    .actions-group { display: flex; gap: 10px; flex-wrap: wrap; }
    .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s; text-decoration: none; font-size: 14px; }
    .btn-primary { background: var(--gradient); color: white; }
    .btn-success { background: #28a745; color: white; }
    .btn-danger { background: #dc3545; color: white; }
    .btn-secondary { background: #e2e8f0; color: #4a5568; }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .detail-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .detail-label { font-size: 13px; color: #718096; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .detail-value { font-size: 16px; color: #2d3748; font-weight: 600; }
    .detail-amount { font-size: 32px; color: var(--primary-color); font-weight: 700; }
    .badge { display: inline-block; padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; }
    .badge-pending { background: #fef5e7; color: #f39c12; }
    .badge-approved { background: #d4edda; color: #28a745; }
    .badge-rejected { background: #f8d7da; color: #dc3545; }
    .attachments-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
    .attachment-card { border: 2px solid #e2e8f0; border-radius: 10px; padding: 15px; text-align: center; transition: all 0.3s; cursor: pointer; }
    .attachment-card:hover { border-color: var(--primary-color); transform: translateY(-3px); }
    .attachment-icon { font-size: 48px; margin-bottom: 10px; color: var(--primary-color); }
    .attachment-name { font-size: 13px; color: #4a5568; word-break: break-word; }
    .modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
    .modal.show { display: flex; }
    .modal-content { background: white; border-radius: 15px; padding: 30px; max-width: 500px; width: 90%; animation: slideDown 0.3s; }
    @keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .modal-title { font-size: 20px; font-weight: 700; color: #2d3748; }
    .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #718096; }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; color: #4a5568; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
    .form-control { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 15px; }
    textarea.form-control { min-height: 100px; resize: vertical; }
    @media (max-width: 768px) { .details-grid { grid-template-columns: 1fr; } }
</style>

<div class="expense-header">
    <div class="expense-header-top">
        <div>
            <h1 class="expense-title"><?php echo htmlspecialchars($expense['title']); ?></h1>
            <div class="expense-meta">
                <span class="meta-item">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($expense['user_name']); ?>
                </span>
                <span class="meta-item">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('d/m/Y', strtotime($expense['date'])); ?>
                </span>
                <span class="meta-item">
                    <i class="fas fa-tag"></i>
                    <?php echo htmlspecialchars($expense['category_name']); ?>
                </span>
                <span class="meta-item">
                    <?php 
                    $statusClass = 'badge-' . $expense['status'];
                    $statusText = $lang['status_' . $expense['status']];
                    ?>
                    <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                </span>
            </div>
        </div>

        <div class="actions-group">
            <a href="<?php echo Router::url('/expenses'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> <?php echo $lang['back']; ?>
            </a>

            <?php if ($canEdit): ?>
                <a href="<?php echo Router::url('/expenses/' . $expense['id'] . '/edit'); ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> <?php echo $lang['edit']; ?>
                </a>
            <?php endif; ?>

            <?php if ($canApprove): ?>
                <button onclick="showApproveModal()" class="btn btn-success">
                    <i class="fas fa-check"></i> <?php echo $lang['approve']; ?>
                </button>
                <button onclick="showRejectModal()" class="btn btn-danger">
                    <i class="fas fa-times"></i> <?php echo $lang['reject']; ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="details-grid">
    <div class="detail-card">
        <div class="detail-label"><?php echo $lang['amount']; ?></div>
        <div class="detail-amount">
            <?php echo $expense['currency']; ?> <?php echo number_format($expense['amount'], 2, ',', '.'); ?>
        </div>
        <?php if ($expense['currency'] !== 'BRL'): ?>
            <div style="color: #718096; margin-top: 10px;">
                ≈ R$ <?php echo number_format($expense['amount_brl'], 2, ',', '.'); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="detail-card">
        <div class="detail-label"><?php echo $lang['status']; ?></div>
        <div class="detail-value">
            <span class="badge <?php echo 'badge-' . $expense['status']; ?>">
                <?php echo $lang['status_' . $expense['status']]; ?>
            </span>
        </div>
        <?php if ($expense['approved_by']): ?>
            <div style="color: #718096; margin-top: 10px; font-size: 13px;">
                Por: <?php echo htmlspecialchars($expense['approver_name']); ?><br>
                Em: <?php echo date('d/m/Y H:i', strtotime($expense['approved_at'])); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($expense['description']): ?>
    <div class="detail-card" style="margin-bottom: 20px;">
        <div class="detail-label"><?php echo $lang['description']; ?></div>
        <div class="detail-value" style="line-height: 1.6; white-space: pre-wrap;">
            <?php echo htmlspecialchars($expense['description']); ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($expense['status'] === EXPENSE_STATUS_REJECTED && $expense['rejection_reason']): ?>
    <div class="detail-card" style="margin-bottom: 20px; border-left: 4px solid #dc3545;">
        <div class="detail-label" style="color: #dc3545;"><?php echo $lang['rejection_reason']; ?></div>
        <div class="detail-value" style="color: #dc3545;">
            <?php echo htmlspecialchars($expense['rejection_reason']); ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($canApprove && $approvalLimit): ?>
    <div class="detail-card" style="margin-bottom: 20px; background: #fef5e7; border-left: 4px solid #f39c12;">
        <div class="detail-label" style="color: #f39c12;">
            <i class="fas fa-exclamation-triangle"></i> Seu limite de aprovação
        </div>
        <div class="detail-value" style="color: #f39c12;">
            R$ <?php echo number_format($approvalLimit, 2, ',', '.'); ?>
        </div>
        <?php if ($expense['amount_brl'] > $approvalLimit): ?>
            <div style="color: #dc3545; margin-top: 10px; font-weight: 600;">
                ⚠️ Este gasto excede seu limite de aprovação
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="detail-card">
    <div class="detail-label">
        <i class="fas fa-paperclip"></i> <?php echo $lang['receipt']; ?> (<?php echo count($attachments); ?>)
    </div>
    
    <?php if (!empty($attachments)): ?>
        <div class="attachments-grid" style="margin-top: 15px;">
            <?php foreach ($attachments as $attachment): ?>
                <a href="<?php echo Router::url('/uploads/receipts/' . $attachment['filename']); ?>" 
                   target="_blank" 
                   class="attachment-card">
                    <div class="attachment-icon">
                        <?php
                        $ext = pathinfo($attachment['filename'], PATHINFO_EXTENSION);
                        $icon = match(strtolower($ext)) {
                            'pdf' => 'fa-file-pdf',
                            'jpg', 'jpeg', 'png', 'webp' => 'fa-file-image',
                            default => 'fa-file'
                        };
                        ?>
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                    <div class="attachment-name">
                        <?php echo htmlspecialchars($attachment['original_name']); ?>
                    </div>
                    <div style="font-size: 11px; color: #a0aec0; margin-top: 5px;">
                        <?php echo number_format($attachment['file_size'] / 1024, 2); ?> KB
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px 20px; color: #a0aec0;">
            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
            <p>Nenhum comprovante anexado</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal de Aprovação -->
<div id="approveModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-check-circle" style="color: #28a745;"></i>
                Aprovar Gasto
            </h3>
            <button class="modal-close" onclick="closeModal('approveModal')">&times;</button>
        </div>
        <p style="margin-bottom: 20px; color: #4a5568;">
            Tem certeza que deseja aprovar este gasto de 
            <strong><?php echo $expense['currency']; ?> <?php echo number_format($expense['amount'], 2, ',', '.'); ?></strong>?
        </p>
        <div style="display: flex; gap: 10px; justify-content: flex-end;">
            <button onclick="closeModal('approveModal')" class="btn btn-secondary">
                <?php echo $lang['cancel']; ?>
            </button>
            <button onclick="approveExpense()" class="btn btn-success">
                <i class="fas fa-check"></i> Confirmar Aprovação
            </button>
        </div>
    </div>
</div>

<!-- Modal de Rejeição -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-times-circle" style="color: #dc3545;"></i>
                Rejeitar Gasto
            </h3>
            <button class="modal-close" onclick="closeModal('rejectModal')">&times;</button>
        </div>
        <form id="rejectForm">
            <div class="form-group">
                <label class="form-label"><?php echo $lang['rejection_reason']; ?> *</label>
                <textarea name="reason" class="form-control" required 
                          placeholder="Explique o motivo da rejeição..."></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeModal('rejectModal')" class="btn btn-secondary">
                    <?php echo $lang['cancel']; ?>
                </button>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-times"></i> Confirmar Rejeição
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function showApproveModal() {
        document.getElementById('approveModal').classList.add('show');
    }

    function showRejectModal() {
        document.getElementById('rejectModal').classList.add('show');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
    }

    function approveExpense() {
        fetch('<?php echo Router::url('/expenses/' . $expense['id'] . '/approve'); ?>', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ ' + data.message);
            }
        })
        .catch(err => {
            alert('❌ Erro ao aprovar gasto');
            console.error(err);
        });
    }

    document.getElementById('rejectForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const reason = this.reason.value;

        fetch('<?php echo Router::url('/expenses/' . $expense['id'] . '/reject'); ?>', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ ' + data.message);
            }
        })
        .catch(err => {
            alert('❌ Erro ao rejeitar gasto');
            console.error(err);
        });
    });

    // Fecha modal ao clicar fora
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>