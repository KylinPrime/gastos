<?php
$pageTitle = $lang['edit_expense'] . ' - ' . $config['app_name'];
$currentPage = 'expenses';
ob_start();
?>

<style>
    .form-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; }
    .form-header { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #e2e8f0; }
    .form-title { font-size: 24px; font-weight: 700; color: #2d3748; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; color: #4a5568; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
    .form-control { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 15px; }
    textarea.form-control { min-height: 100px; resize: vertical; }
    .btn { padding: 12px 24px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary { background: var(--gradient); color: white; }
    .btn-secondary { background: #e2e8f0; color: #4a5568; }
    .btn-danger { background: #dc3545; color: white; }
    .form-actions { display: flex; gap: 15px; justify-content: space-between; margin-top: 30px; }
    .existing-attachments { margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; }
    .attachment-item { display: flex; align-items: center; gap: 10px; padding: 10px 15px; background: #f7fafc; border-radius: 8px; border: 2px solid #e2e8f0; }
    .btn-remove { background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
    @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
</style>

<div class="form-card">
    <div class="form-header">
        <h1 class="form-title"><?php echo $lang['edit_expense']; ?></h1>
    </div>

    <form method="POST" action="<?php echo Router::url('/expenses/' . $expense['id'] . '/update'); ?>" enctype="multipart/form-data">
        <?php echo CSRF::field(); ?>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label"><?php echo $lang['title']; ?> *</label>
                <input type="text" name="title" class="form-control" 
                       value="<?php echo htmlspecialchars($expense['title']); ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label"><?php echo $lang['category']; ?> *</label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo $expense['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo $lang['description']; ?></label>
            <textarea name="description" class="form-control"><?php echo htmlspecialchars($expense['description']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label"><?php echo $lang['amount']; ?> *</label>
                <input type="number" name="amount" class="form-control" step="0.01" 
                       value="<?php echo $expense['amount']; ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label"><?php echo $lang['currency']; ?></label>
                <select name="currency" class="form-control">
                    <option value="BRL" <?php echo $expense['currency'] == 'BRL' ? 'selected' : ''; ?>>🇧🇷 Real (R$)</option>
                    <option value="CNY" <?php echo $expense['currency'] == 'CNY' ? 'selected' : ''; ?>>🇨🇳 Yuan (¥)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo $lang['date']; ?> *</label>
            <input type="date" name="date" class="form-control" 
                   value="<?php echo $expense['date']; ?>" required>
        </div>

        <!-- Anexos Existentes -->
        <?php if (!empty($attachments)): ?>
            <div class="form-group">
                <label class="form-label">Comprovantes Atuais</label>
                <div class="existing-attachments">
                    <?php foreach ($attachments as $attachment): ?>
                        <div class="attachment-item" id="attachment-<?php echo $attachment['id']; ?>">
                            <i class="fas fa-file"></i>
                            <span><?php echo htmlspecialchars($attachment['original_name']); ?></span>
                            <button type="button" class="btn-remove" onclick="removeAttachment(<?php echo $attachment['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Novos Anexos -->
        <div class="form-group">
            <label class="form-label">Adicionar Novos Comprovantes</label>
            <input type="file" name="receipts[]" class="form-control" multiple 
                   accept=".jpg,.jpeg,.png,.pdf,.webp">
            <small style="color: #718096; font-size: 13px;">Máx: <?php echo $config['max_attachments']; ?> arquivos, 5MB cada</small>
        </div>

        <div class="form-actions">
            <a href="<?php echo Router::url('/expenses/' . $expense['id']); ?>" class="btn btn-secondary">
                <i class="fas fa-times"></i> <?php echo $lang['cancel']; ?>
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> <?php echo $lang['save']; ?>
            </button>
        </div>
    </form>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function removeAttachment(attachmentId) {
        if (!confirm('Tem certeza que deseja remover este anexo?')) {
            return;
        }

        fetch('<?php echo Router::url('/attachments/'); ?>' + attachmentId + '/delete', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('attachment-' + attachmentId).remove();
            } else {
                alert('Erro ao remover anexo');
            }
        });
    }
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>