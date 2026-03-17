<?php
$pageTitle = "Global Settings";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

if (!isAdmin()) {
    echo "<div class='alert alert-danger'>Access Denied. Admins only.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_branding') {
        $product_name_post = $_POST['product_name'] ?? 'FreelanceManage';
        $company_name_post = $_POST['company_name'] ?? 'FreelanceManage Inc.';
        $primary_color_post = $_POST['primary_color'] ?? '#5e6ad2';

        // Update basic settings
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('product_name', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$product_name_post, $product_name_post]);
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('company_name', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$company_name_post, $company_name_post]);
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('primary_color', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$primary_color_post, $primary_color_post]);

        // Handle uploads for logo
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $logoFileName = 'logo_' . time() . '.' . $ext;
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0777, true);
                }
                if (move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_DIR . $logoFileName)) {
                    $logoPath = '/uploads/' . $logoFileName;
                    $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('logo_path', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$logoPath, $logoPath]);
                }
            } else {
                $error = "Invalid logo format.";
            }
        }

        // Handle uploads for favicon
        if (!empty($_FILES['favicon']['name']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['ico', 'png', 'svg'])) {
                $faviconFileName = 'favicon_' . time() . '.' . $ext;
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0777, true);
                }
                if (move_uploaded_file($_FILES['favicon']['tmp_name'], UPLOAD_DIR . $faviconFileName)) {
                    $faviconPath = '/uploads/' . $faviconFileName;
                    $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('favicon_path', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$faviconPath, $faviconPath]);
                }
            } else {
                $error = "Invalid favicon format (use .ico, .png, or .svg).";
            }
        }

        if (!$error) {
            $success = "Branding settings updated successfully. (Please refresh to see all visual changes)";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update_admin') {
        $new_username = trim($_POST['username']);
        $new_email = trim($_POST['email']);
        $new_password = $_POST['password'];

        if (!empty($new_username) && !empty($new_email)) {
            $updateQuery = "UPDATE users SET username = ?, email = ? WHERE id = ?";
            $params = [$new_username, $new_email, $_SESSION['user_id']];

            if (!empty($new_password)) {
                $updateQuery = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
                $params = [$new_username, $new_email, password_hash($new_password, PASSWORD_DEFAULT), $_SESSION['user_id']];
            }

            try {
                $pdo->prepare($updateQuery)->execute($params);
                $_SESSION['username'] = $new_username; // Update active session username
                $success = "Primary admin account updated successfully.";
            } catch (PDOException $e) {
                $error = "Failed to update account. Username or email might already be taken by another team member.";
            }
        } else {
            $error = "Username and email cannot be empty.";
        }
    }
}

// Fetch fresh settings
$settingsMap = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settingsMap[$row['setting_key']] = $row['setting_value'];
}
$current_product_name = $settingsMap['product_name'] ?? 'FreelanceManage';
$current_company_name = $settingsMap['company_name'] ?? 'FreelanceManage Inc.';
$current_primary_color = $settingsMap['primary_color'] ?? '#5e6ad2';

// Fetch current user details
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$currentUser = $userStmt->fetch();

?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>System Settings</h1>
</div>

<?php if ($error): ?>
    <div style="background: var(--danger); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div style="background: var(--success); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: flex-start;">

    <!-- Left Column: Branding Settings -->
    <div class="glass-panel"
        style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 2rem; border-radius: var(--radius-lg);">
        <h3
            style="margin-bottom: 1.5rem; font-size: 1.1rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem;">
            <i class="fas fa-paint-brush" style="color: var(--accent); margin-right: 0.5rem;"></i> White-Label Branding
        </h3>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_branding">

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Product
                    Name</label>
                <input type="text" name="product_name" value="<?php echo htmlspecialchars($current_product_name); ?>"
                    required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Company
                    Name</label>
                <input type="text" name="company_name" value="<?php echo htmlspecialchars($current_company_name); ?>"
                    required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Theme
                    Primary Color</label>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <input type="color" name="primary_color"
                        value="<?php echo htmlspecialchars($current_primary_color); ?>"
                        style="width: 50px; height: 50px; padding: 2px; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); cursor: pointer;">
                    <span style="font-family: monospace; color: var(--text-secondary);">
                        <?php echo htmlspecialchars($current_primary_color); ?>
                    </span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Product
                    Logo</label>
                <input type="file" name="logo" accept="image/*"
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
                <small style="display: block; color: var(--text-secondary); margin-top: 0.25rem;">Leave empty to keep
                    current logo. SVG, PNG, JPG (Max height 48px ideal)</small>
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Favicon
                    (.ico, .png)</label>
                <input type="file" name="favicon" accept=".ico,.png,.svg"
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"
                    style="margin-right: 0.5rem;"></i> Save Branding Updates</button>
        </form>
    </div>

    <!-- Right Column: Admin Account Details -->
    <div class="glass-panel"
        style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 2rem; border-radius: var(--radius-lg);">
        <h3
            style="margin-bottom: 1.5rem; font-size: 1.1rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem;">
            <i class="fas fa-user-shield" style="color: var(--warning); margin-right: 0.5rem;"></i> Primary Admin
            Details</h3>
        <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1.5rem;">Update the main admin
            username, email, and password. This will update the primary super-admin properties across deployments.</p>

        <form method="POST">
            <input type="hidden" name="action" value="update_admin">

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Admin
                    Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($currentUser['username']); ?>"
                    required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">Admin
                    Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.85rem;">New
                    Password</label>
                <input type="password" name="password" placeholder="Leave empty to keep current password"
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <button type="submit" class="btn btn-secondary"
                style="width: 100%; background: transparent; border: 1px solid var(--accent); color: var(--accent);"><i
                    class="fas fa-key" style="margin-right: 0.5rem;"></i> Update Admin Account</button>
        </form>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>