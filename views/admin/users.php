<?php
$pageTitle = 'Gestão de Usuários - ' . $config['app_name'];
$currentPage = 'admin';
ob_start();
?>

<style>
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .btn-primary { background: var(--gradient); color: white; padding: 12px 24px; border-radius: 10px; border: none; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .table-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .table { width: 100%; border-collapse: collapse; }
    .table th { padding: 15px; text-align: left; font-weight: 600; color: #2d3748; background: #f7fafc; font-size: 13px; }
    .table td { padding: 15px; border-top: 1px solid #e2e8f0; color: #4a5568; }
    .badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .badge-seller { background: #e3f2fd; color: #1976d2; }
    .badge-manager { background: #fff3e0; color: #f57c00; }
    .badge-admin { background: #f3e5f5; color: #7b1fa2; }
    .badge-active { background: #d4edda; color: #28a745; }
    .badge-inactive { background: #f8d7da; color: #dc3545; }
    .modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
    .modal.show { display: flex; }
    .modal-content { background: white; border-radius: 15px; padding: 30px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; color: #4a5568; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
    .form-control { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 15px; }
</style>

<div class="page-header">
    <h1 style="font-size: 28px; font-weight: 700; color: #2d3748;">
        <i class="fas fa-users"></i> Usuários (<?php echo $users['total']; ?>)
    </h1>
    <button onclick="showCreateModal()" class="btn-primary">
        <i class="fas fa-plus"></i> Novo Usuário
    </button>
</div>

<div class="table-card">
    <table class="table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Tipo</th>
                <th>Status</th>
                <th>Último Login</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users['data'] as $userItem): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($userItem['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($userItem['email']); ?></td>
                    <td>
                        <?php
                        $types = [
                            USER_TYPE_SELLER => ['Vendedor', 'badge-seller'],
                            USER_TYPE_MANAGER => ['Gerente', 'badge-manager'],
                            USER_TYPE_ADMIN => ['Admin', 'badge-admin']
                        ];
                        [$typeName, $typeClass] = $types[$userItem['type']];
                        ?>
                        <span class="badge <?php echo $typeClass; ?>"><?php echo $typeName; ?></span>
                    </td>
                    <td>
                        <span class="badge <?php echo $userItem['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                            <?php echo $userItem['is_active'] ? 'Ativo' : 'Inativo'; ?>
                        </span>
                    </td>
                    <td><?php echo $userItem['last_login'] ? date('d/m/Y H:i', strtotime($userItem['last_login'])) : 'Nunca'; ?></td>
                    <td>
                        <button onclick="editUser(<?php echo htmlspecialchars(json_encode($userItem)); ?>)" 
                                style="background: #e2e8f0; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; margin-right: 5px;">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if ($userItem['id'] != $user['id']): ?>
                            <button onclick="deleteUser(<?php echo $userItem['id']; ?>, '<?php echo htmlspecialchars($userItem['name']); ?>')" 
                                    style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer;">
                                <i class="fas fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Create Modal -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-bottom: 20px;">Novo Usuário</h3>
        <form method="POST" action="<?php echo Router::url('/admin/users/create'); ?>">
            <?php echo CSRF::field(); ?>
            
            <div class="form-group">
                <label class="form-label">Nome *</label>
                <input type="text" name="name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Usuário *</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Senha *</label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>

            <div class="form-group">
                <label class="form-label">Tipo *</label>
                <select name="type" class="form-control" required>
                    <option value="<?php echo USER_TYPE_SELLER; ?>">Vendedor</option>
                    <option value="<?php echo USER_TYPE_MANAGER; ?>">Gerente</option>
                    <option value="<?php echo USER_TYPE_ADMIN; ?>">Administrador</option>
                </select>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" onclick="closeModal('createModal')" style="background: #e2e8f0; color: #4a5568; padding: 12px 24px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">
                    Cancelar
                </button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Criar Usuário
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-bottom: 20px;">Editar Usuário</h3>
        <form id="editForm" method="POST">
            <?php echo CSRF::field(); ?>
            
            <div class="form-group">
                <label class="form-label">Nome *</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" id="edit_email" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Tipo *</label>
                <select name="type" id="edit_type" class="form-control" required>
                    <option value="<?php echo USER_TYPE_SELLER; ?>">Vendedor</option>
                    <option value="<?php echo USER_TYPE_MANAGER; ?>">Gerente</option>
                    <option value="<?php echo USER_TYPE_ADMIN; ?>">Administrador</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <input type="checkbox" name="is_active" id="edit_is_active" style="margin-right: 5px;">
                    Ativo
                </label>
            </div>

            <div class="form-group">
                <label class="form-label">Nova Senha (deixe em branco para não alterar)</label>
                <input type="password" name="password" class="form-control" minlength="8">
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" onclick="closeModal('editModal')" style="background: #e2e8f0; color: #4a5568; padding: 12px 24px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">
                    Cancelar
                </button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Salvar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function showCreateModal() {
        document.getElementById('createModal').classList.add('show');
    }

    function editUser(userData) {
        document.getElementById('edit_name').value = userData.name;
        document.getElementById('edit_email').value = userData.email;
        document.getElementById('edit_type').value = userData.type;
        document.getElementById('edit_is_active').checked = userData.is_active == 1;
        document.getElementById('editForm').action = '/gastos/admin/users/' + userData.id + '/update';
        document.getElementById('editModal').classList.add('show');
    }

    function deleteUser(userId, userName) {
        if (!confirm(`Tem certeza que deseja excluir ${userName}?`)) {
            return;
        }

        fetch(`/gastos/admin/users/${userId}/delete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken }
        })
        .then(r => r.json())
        .then(data => {
            alert(data.message);
            if (data.success) location.reload();
        });
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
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