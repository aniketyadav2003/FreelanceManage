<?php
$pageTitle = "Manage Roles";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

if (!isAdmin()) {
    echo "<div class='alert alert-danger'>Access Denied. Admins only.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$availablePermissions = [
    'create_tasks' => 'Create Tasks',
    'assign_tasks' => 'Assign Tasks',
    'manage_meetings' => 'Manage Meetings',
    'view_reports' => 'View Reports',
    'add_remarks' => 'Add Remarks'
];

// Handle creation and deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_role') {
        $roleName = $_POST['role_name'];
        $permissions = $_POST['permissions'] ?? [];
        $permissionsJson = json_encode($permissions);

        $stmt = $pdo->prepare("INSERT INTO roles (name, permissions) VALUES (?, ?)");
        try {
            $stmt->execute([$roleName, $permissionsJson]);
        } catch (PDOException $e) {
            $error = "Role already exists or database error.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_role') {
        $roleId = $_POST['role_id'];
        if ($roleId != 1) { // Prevent deleting default Admin
            $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
            $stmt->execute([$roleId]);
        }
    }

    // Refresh to prevent resubmission
    if (!isset($error)) {
        header("Location: roles.php");
        exit();
    }
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Role Management</h1>
    <button onclick="openModal('roleModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Role</button>
</div>

<?php if (isset($error)): ?>
    <div style="background: var(--danger); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="glass-panel"
    style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr
                style="text-align: left; color: var(--text-secondary); font-size: 0.8rem; border-bottom: 1px solid var(--border);">
                <th style="padding: 1rem 0;">ROLE NAME</th>
                <th style="padding: 1rem 0;">PERMISSIONS</th>
                <th style="padding: 1rem 0;">CREATED AT</th>
                <th style="padding: 1rem 0;">ACTIONS</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($roles as $role):
                $perms = json_decode($role['permissions'], true) ?? [];
                $permLabels = [];
                if (in_array('all', $perms)) {
                    $permLabels[] = '<span style="background: var(--accent); color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.75rem;">All Permissions</span>';
                } else {
                    foreach ($perms as $p) {
                        if (isset($availablePermissions[$p])) {
                            $permLabels[] = '<span style="background: var(--bg-tertiary); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; margin-right: 5px; display: inline-block; margin-bottom: 5px;">' . $availablePermissions[$p] . '</span>';
                        }
                    }
                }
                ?>
                <tr style="border-bottom: 1px solid var(--border); font-size: 0.9rem;">
                    <td style="padding: 1rem 0; font-weight: 500;">
                        <?php echo htmlspecialchars($role['name']); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php echo implode(' ', $permLabels); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php echo date('M j, Y', strtotime($role['created_at'])); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php if ($role['name'] !== 'Admin'): ?>
                            <form method="POST" style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this role?');">
                                <input type="hidden" name="action" value="delete_role">
                                <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                                <button type="submit" class="btn btn-secondary"
                                    style="background: transparent; color: var(--danger); padding: 0.5rem; border: none; cursor: pointer;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Role Modal -->
<div id="roleModal" class="modal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
    <div
        style="background: var(--bg-secondary); width: 100%; max-width: 500px; margin: 100px auto; padding: 2rem; border-radius: 12px; border: 1px solid var(--border);">
        <h2 style="margin-bottom: 1.5rem;">Create New Role</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_role">
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Role
                    Name</label>
                <input type="text" name="role_name" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Permissions</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <?php foreach ($availablePermissions as $key => $label): ?>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                            <input type="checkbox" name="permissions[]" value="<?php echo $key; ?>">
                            <?php echo $label; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Create Role</button>
                <button type="button" onclick="closeModal('roleModal')" class="btn"
                    style="background: var(--bg-tertiary); color: white; flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).style.display = 'block'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>