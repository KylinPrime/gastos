<?php
/**
 * Expenses List View
 * Kylin Prime - Sistema de Controle de Gastos
 */

$pageTitle = $lang['expenses'] . ' - ' . $config['app_name'];
$currentPage = 'expenses';

ob_start();
?>

<style>
    .page-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .btn-primary {
        background: var(--gradient);
        color: white;
        padding: 12px 24px;
        border-radius: 10px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(255,81,47,0.3);
    }

    .filters-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }

    .form-group {
        margin-bottom: 0;
    }

    .form-label {
        display: block;
        color: #4a5568;
        font-weight: 600;
        margin-bottom: 5px;
        font-size: 13px;
    }

    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
        outline: none;
    }

    .form-control:focus {
        border-color: var(--primary-color);
    }

    .form-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23718096' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        padding-right: 35px;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
    }

    .btn-filter {
        background: var(--gradient);
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        font-size: 14px;
    }

    .btn-clear {
        background: #e2e8f0;
        color: #4a5568;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        font-size: 14px;
    }

    .table-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow-x: auto;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table thead {
        background: #f7fafc;
    }

    .table th {
        padding: 15px;
        text-align: left;
        font-weight: 600;
        color: #2d3748;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table td {
        padding: 15px;
        border-top: 1px solid #e2e8f0;
        color: #4a5568;
    }

    .table tbody tr {
        transition: background 0.2s ease;
    }

    .table tbody tr:hover {
        background: #f7fafc;
    }

    .expense-title {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 3px;
    }

    .expense-category {
        font-size: 12px;
        color: #718096;
    }

    .badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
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

    .actions-dropdown {
        position: relative;
    }

    .btn-actions {
        background: #e2e8f0;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        color: #4a5568;
    }

    .dropdown-actions {
        position: absolute;
        right: 0;
        top: calc(100% + 5px);
        background: white;
        border-radius: 8px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        min-width: 150px;
        display: none;
        z-index: 100;
    }

    .dropdown-actions.show {
        display: block;
    }

    .dropdown-actions a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 15px;
        color: #4a5568;
        text-decoration: none;
        font-size: 14px;
        transition: background 0.2s;
    }

    .dropdown-actions a:hover {
        background: #f7fafc;
    }

    .dropdown-actions a:first-child {
        border-radius: 8px 8px 0 0;
    }

    .dropdown-actions a:last-child {
        border-radius: 0 0 8px 8px;
    }

    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-top: 20px;
    }

    .page-link {
        padding: 8px 16px;
        background: white;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        color: #4a5568;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }

    .page-link:hover {
        border-color: var(--primary-color);
        color: var(--primary-color);
    }

    .page-link.active {
        background: var(--gradient);
        color: white;
        border-color: transparent;
    }

    .page-link.disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #a0aec0;
    }

    .empty-state i {
        font-size: 64px;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .empty-state h3 {
        font-size: 20px;
        margin-bottom: 10px;
        color: #4a5568;
    }

    @media (max-width: 768px) {
        .table-card {
            padding: 15px;
        }

        .table {
            font-size: 13px;
        }

        .table th, .table td {
            padding: 10px;
        }

        .filters-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-actions">
    <h1 class="page-title"><?php echo $lang['expenses']; ?></h1>
    <a href="<?php echo Router::url('/expenses/create'); ?>" class="btn-primary">
        <i class="fas fa-plus"></i>
        <?php echo $lang['add_expense']; ?>
    </a>
</div>

<!-- Filters -->
<div class="filters-card">
    <form method="GET" action="<?php echo Router::url('/expenses'); ?>">
        <div class="filters-grid">
            <!-- Status -->
            <div class="form-group">
                <label class="form-label"><?php echo $lang['status']; ?></label>
                <select name="status" class="form-control form-select">
                    <option value=""><?php echo $lang['all']; ?></option>
                    <option value="pending" <?php echo $filters['status'] == 'pending' ? 'selected' : ''; ?>>
                        <?php echo $lang['status_pending']; ?>
                    </option>
                    <option value="approved" <?php echo $filters['status'] == 'approved' ? 'selected' : ''; ?>>
                        <?php echo $lang['status_approved']; ?>
                    </option>
                    <option value="rejected" <?php echo $filters['status'] == 'rejected' ? 'selected' : ''; ?>>
                        <?php echo $lang['status_rejected']; ?>
                    </option>
                </select>
            </div>

            <!-- Category -->
            <div class="form-group">
                <label class="form-label"><?php echo $lang['category']; ?></label>
                <select name="category" class="form-control form-select">
                    <option value=""><?php echo $lang['all']; ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo $filters['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- User (for managers/admins) -->
            <?php if (!empty($users)): ?>
                <div class="form-group">
                    <label class="form-label"><?php echo $lang['user']; ?></label>
                    <select name="user" class="form-control form-select">
                        <option value=""><?php echo $lang['all']; ?></option>
                        <?php foreach ($users as $filterUser): ?>
                            <option value="<?php echo $filterUser['id']; ?>" 
                                    <?php echo $filters['filter_user_id'] == $filterUser['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($filterUser['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Date From -->
            <div class="form-group">
                <label class="form-label"><?php echo $lang['date']; ?> (De)</label>
                <input type="date" name="date_from" class="form-control" 
                       value="<?php echo htmlspecialchars($filters['date_from']); ?>">
            </div>

            <!-- Date To -->
            <div class="form-group">
                <label class="form-label"><?php echo $lang['date']; ?> (Até)</label>
                <input type="date" name="date_to" class="form-control" 
                       value="<?php echo htmlspecialchars($filters['date_to']); ?>">
            </div>

            <!-- Search -->
            <div class="form-group">
                <label class="form-label"><?php echo $lang['search']; ?></label>
                <input type="text" name="search" class="form-control" 
                       placeholder="Título ou descrição..."
                       value="<?php echo htmlspecialchars($filters['search']); ?>">
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn-filter">
                <i class="fas fa-filter"></i> <?php echo $lang['filter']; ?>
            </button>
            <a href="<?php echo Router::url('/expenses'); ?>" class="btn-clear">
                <i class="fas fa-times"></i> Limpar
            </a>
        </div>
    </form>
</div>

<!-- Table -->
<div class="table-card">
    <?php if (!empty($expenses['data'])): ?>
        <table class="table">
            <thead>
                <tr>
                    <th><?php echo $lang['title']; ?></th>
                    <?php if ($user['type'] >= USER_TYPE_MANAGER): ?>
                        <th><?php echo $lang['user']; ?></th>
                    <?php endif; ?>
                    <th><?php echo $lang['date']; ?></th>
                    <th><?php echo $lang['amount']; ?></th>
                    <th><?php echo $lang['status']; ?></th>
                    <th><?php echo $lang['actions']; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($expenses['data'] as $expense): ?>
                    <tr>
                        <td>
                            <div class="expense-title">
                                <?php echo htmlspecialchars($expense['title']); ?>
                            </div>
                            <div class="expense-category">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($expense['category_name']); ?>
                            </div>
                        </td>
                        <?php if ($user['type'] >= USER_TYPE_MANAGER): ?>
                            <td><?php echo htmlspecialchars($expense['user_name']); ?></td>
                        <?php endif; ?>
                        <td><?php echo date('d/m/Y', strtotime($expense['date'])); ?></td>
                        <td>
                            <strong><?php echo $expense['currency']; ?> 
                            <?php echo number_format($expense['amount'], 2, ',', '.'); ?></strong>
                            <?php if ($expense['currency'] !== 'BRL'): ?>
                                <br>
                                <small style="color: #718096;">
                                    R$ <?php echo number_format($expense['amount_brl'], 2, ',', '.'); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $expense['status']; ?>">
                                <?php echo $lang['status_' . $expense['status']]; ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions-dropdown">
                                <button class="btn-actions" onclick="toggleDropdown(event, <?php echo $expense['id']; ?>)">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-actions" id="dropdown-<?php echo $expense['id']; ?>">
                                    <a href="<?php echo Router::url('/expenses/' . $expense['id']); ?>">
                                        <i class="fas fa-eye"></i> <?php echo $lang['view']; ?>
                                    </a>
                                    <?php if (Expense::canEdit($expense['id'], $user['id'], $user['type'])): ?>
                                        <a href="<?php echo Router::url('/expenses/' . $expense['id'] . '/edit'); ?>">
                                            <i class="fas fa-edit"></i> <?php echo $lang['edit']; ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($expenses['last_page'] > 1): ?>
            <div class="pagination">
                <?php if ($expenses['current_page'] > 1): ?>
                    <a href="?page=<?php echo $expenses['current_page'] - 1; ?><?php echo http_build_query(array_diff_key($filters, ['page' => ''])); ?>" 
                       class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $expenses['last_page']; $i++): ?>
                    <?php if ($i == $expenses['current_page'] || $i == 1 || $i == $expenses['last_page'] || abs($i - $expenses['current_page']) <= 2): ?>
                        <a href="?page=<?php echo $i; ?>" 
                           class="page-link <?php echo $i == $expenses['current_page'] ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php elseif (abs($i - $expenses['current_page']) == 3): ?>
                        <span class="page-link disabled">...</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($expenses['current_page'] < $expenses['last_page']): ?>
                    <a href="?page=<?php echo $expenses['current_page'] + 1; ?>" 
                       class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3><?php echo $lang['no_data']; ?></h3>
            <p>Nenhum gasto encontrado com os filtros aplicados</p>
        </div>
    <?php endif; ?>
</div>

<script>
    function toggleDropdown(event, expenseId) {
        event.stopPropagation();
        
        // Fecha outros dropdowns
        document.querySelectorAll('.dropdown-actions').forEach(d => {
            if (d.id !== 'dropdown-' + expenseId) {
                d.classList.remove('show');
            }
        });

        // Toggle atual
        document.getElementById('dropdown-' + expenseId).classList.toggle('show');
    }

    // Fecha dropdowns ao clicar fora
    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-actions').forEach(d => {
            d.classList.remove('show');
        });
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>