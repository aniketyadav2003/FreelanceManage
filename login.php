<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

// Check if any admin exists. If not, redirect to setup.
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    if ($userCount == 0) {
        header("Location: setup.php");
        exit();
    }
} catch (PDOException $e) {
    // Database might not be ready
    $error = "Database error. Please ensure database.sql is imported.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT u.*, r.name as role_name, r.permissions 
                               FROM users u 
                               LEFT JOIN roles r ON u.role_id = r.id 
                               WHERE u.username = ? OR u.email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['permissions'] = json_decode($user['permissions'], true);

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid credentials.";
        }
    } else {
        $error = "Please enter both username and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($product_name ?? 'FreelanceManage'); ?></title>
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" href="<?php echo htmlspecialchars(BASE_URL . $favicon_path); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --accent:
                <?php echo htmlspecialchars($primary_color ?? '#5e6ad2'); ?>
                !important;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="auth-container">
    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 2rem;">
            <?php if (!empty($logo_path)): ?>
                <img src="<?php echo htmlspecialchars(BASE_URL . $logo_path); ?>" alt="Logo"
                    style="max-height: 48px; border-radius: 4px; margin-bottom: 1rem;">
            <?php else: ?>
                <i class="fas fa-rocket" style="color: var(--accent); font-size: 2rem; margin-bottom: 1rem;"></i>
            <?php endif; ?>
            <h1 style="margin-bottom: 0; font-size: 1.5rem;">
                <?php echo htmlspecialchars($product_name ?? 'FreelanceManage'); ?>
            </h1>
            <p style="color: var(--text-secondary); margin-top: 0.5rem;">Sign in to your workspace</p>
        </div>

        <?php if ($error): ?>
            <div
                style="background: var(--danger); color: white; padding: 0.75rem; border-radius: var(--radius); margin-bottom: 1.5rem; font-size: 0.875rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>
    </div>
</body>

</html>