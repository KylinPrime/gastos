<?php
$pageTitle = $lang['add_expense'] . ' - ' . $config['app_name'];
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
    .form-control { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 15px; transition: all 0.3s ease; }
    .form-control:focus { border-color: var(--primary-color); outline: none; }
    textarea.form-control { min-height: 100px; resize: vertical; }
    .file-upload { border: 2px dashed #e2e8f0; border-radius: 10px; padding: 30px; text-align: center; cursor: pointer; transition: all 0.3s; }
    .file-upload:hover { border-color: var(--primary-color); background: #f7fafc; }
    .file-upload input { display: none; }
    .file-list { margin-top: 15px; display: flex; flex-direction: column; gap: 10px; }
    .file-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 15px; background: #f7fafc; border-radius: 8px; }
    .btn { padding: 12px 24px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s; }
    .btn-primary { background: var(--gradient); color: white; }
    .btn-secondary { background: #e2e8f0; color: #4a5568; }
    .form-actions { display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px; }
    @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
</style>

<div class="form-card">
    <div class="form-header">
        <h1 class="form-title"><?php echo $lang['add_expense']; ?></h1>
    </div>

    <form method="POST" action="<?php echo Router::url('/expenses/store'); ?>" enctype="multipart/form-data">
        <?php echo CSRF::field(); ?>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label"><?php echo $lang['title']; ?> *</label>
                <input type="text" name="title" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label"><?php echo $lang['category']; ?> *</label>
                <select name="category_id" class="form-control" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo $lang['description']; ?></label>
            <textarea name="description" class="form-control"></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label"><?php echo $lang['amount']; ?> *</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
            </div>

            <div class="form-group">
                <label class="form-label"><?php echo $lang['currency']; ?></label>
                <select name="currency" class="form-control">
                    <option value="BRL" <?php echo $user['currency'] == 'BRL' ? 'selected' : ''; ?>>🇧🇷 Real (R$)</option>
                    <option value="CNY" <?php echo $user['currency'] == 'CNY' ? 'selected' : ''; ?>>🇨🇳 Yuan (¥)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo $lang['date']; ?> *</label>
            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo $lang['receipt']; ?> (Máx: <?php echo $config['max_attachments']; ?>)</label>
            <div class="file-upload" onclick="document.getElementById('fileInput').click()">
                <i class="fas fa-cloud-upload-alt" style="font-size: 48px; color: var(--primary-color); margin-bottom: 10px;"></i>
                <p style="margin: 0; color: #4a5568;">Clique para adicionar comprovantes</p>
                <small style="color: #718096;">JPG, PNG, PDF (Máx: 5MB cada)</small>
                <input type="file" id="fileInput" name="receipts[]" multiple accept=".jpg,.jpeg,.png,.pdf,.webp" onchange="displayFiles(this)">
            </div>
            <div id="fileList" class="file-list"></div>
        </div>

        <div class="form-actions">
            <a href="<?php echo Router::url('/expenses'); ?>" class="btn btn-secondary">
                <i class="fas fa-times"></i> <?php echo $lang['cancel']; ?>
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> <?php echo $lang['save']; ?>
            </button>
        </div>
    </form>
</div>

<script>
function displayFiles(input) {
    const fileList = document.getElementById('fileList');
    fileList.innerHTML = '';
    
    if (input.files.length > 0) {
        Array.from(input.files).forEach((file, index) => {
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            fileItem.innerHTML = `
                <span><i class="fas fa-file"></i> ${file.name} (${(file.size / 1024).toFixed(2)} KB)</span>
            `;
            fileList.appendChild(fileItem);
        });
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>