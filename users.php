<?php
$pageTitle = "Manage Team";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

if (!isAdmin()) {
    echo "<div class='alert alert-danger'>Access Denied. Admins only.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

// Handle creation and deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_user') {
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $roleId = $_POST['role_id'];

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)");
        try {
            $stmt->execute([$username, $email, $password, $roleId]);
            $success = "Teammate added successfully.";
        } catch (PDOException $e) {
            $error = "User already exists or database error.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
        $userId = $_POST['user_id'];
        if ($userId != $_SESSION['user_id']) { // Prevent deleting self
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $success = "Teammate deleted successfully.";
        }
    }
}

$stmt = $pdo->query("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id ORDER BY u.created_at DESC");
$users = $stmt->fetchAll();

$rolesStmt = $pdo->query("SELECT * FROM roles ORDER BY name");
$roles = $rolesStmt->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Team Members</h1>
    <button onclick="openModal('userModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Teammate</button>
</div>

<?php if (isset($error)): ?>
    <div style="background: var(--danger); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div style="background: var(--success, #10b981); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<div class="glass-panel"
    style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr
                style="text-align: left; color: var(--text-secondary); font-size: 0.8rem; border-bottom: 1px solid var(--border);">
                <th style="padding: 1rem 0;">TEAMMATE</th>
                <th style="padding: 1rem 0;">ROLE</th>
                <th style="padding: 1rem 0;">EMAIL</th>
                <th style="padding: 1rem 0;">JOINED</th>
                <th style="padding: 1rem 0;">ACTIONS</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr style="border-bottom: 1px solid var(--border); font-size: 0.9rem;">
                    <td style="padding: 1rem 0; display: flex; align-items: center; gap: 0.75rem;">
                        <div
                            style="width: 32px; height: 32px; background: var(--bg-tertiary); color: var(--text-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        </div>
                        <span style="font-weight: 500; font-size: 0.95rem;">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </span>
                    </td>
                    <td style="padding: 1rem 0; font-weight: 500;">
                        <?php echo htmlspecialchars($user['role_name']); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php echo htmlspecialchars($user['email']); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this teammate?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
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

<!-- Add User Modal -->
<div id="userModal" class="modal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
    <div
        style="background: var(--bg-secondary); width: 100%; max-width: 500px; margin: 100px auto; padding: 2rem; border-radius: 12px; border: 1px solid var(--border);">
        <h2 style="margin-bottom: 1.5rem;">Add New Teammate</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_user">
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Username</label>
                <input type="text" name="username" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Email
                    Address</label>
                <input type="email" name="email" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Password</label>
                <input type="password" name="password" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Role</label>
                <select name="role_id" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?php echo $r['id']; ?>">
                            <?php echo htmlspecialchars($r['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Add Teammate</button>
                <button type="button" onclick="closeModal('userModal')" class="btn"
                    style="background: var(--bg-tertiary); color: white; flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).style.display = 'block'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
    // Auto-open modal if we came from dashboard Add Teammate click
    if (window.location.search.includes('action=add')) {
        openModal('userModal');
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>