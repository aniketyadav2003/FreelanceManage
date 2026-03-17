<?php
require_once __DIR__ . '/config/db.php';

// Check if any admin already exists
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() > 0) {
        header("Location: login.php");
        exit();
    }
} catch (PDOException $e) {
    // Database might not be ready, help user import it
    $dbError = "Please ensure you have created the database 'freelance_manage' and imported 'database.sql'.";
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($dbError)) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username && $email && $password) {
        // Create Admin role if not exists
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'Admin'");
        $stmt->execute();
        $role = $stmt->fetch();

        if (!$role) {
            $pdo->prepare("INSERT INTO roles (name, permissions) VALUES ('Admin', '[\"all\"]')")->execute();
            $roleId = $pdo->lastInsertId();
        } else {
            $roleId = $role['id'];
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashedPassword, $roleId]);
            $success = "Initial admin created! Redirecting to login...";
            header("refresh:2;url=login.php");
        } catch (PDOException $e) {
            $error = "Error creating admin: " . $e->getMessage();
        }
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Setup - <?php echo htmlspecialchars($product_name ?? 'FreelanceManage'); ?></title>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="auth-container">
    <div class="auth-card">
        <div class="auth-card">
            <div style="text-align: center; margin-bottom: 2rem;">
                <?php if (!empty($logo_path)): ?>
                    <img src="<?php echo htmlspecialchars(BASE_URL . $logo_path); ?>" alt="Logo"
                        style="max-height: 48px; border-radius: 4px; margin-bottom: 1rem;">
                <?php else: ?>
                    <i class="fas fa-rocket" style="color: var(--accent); font-size: 2rem; margin-bottom: 1rem;"></i>
                <?php endif; ?>
                <h1 style="margin-bottom: 0; font-size: 1.5rem;">Initial Setup</h1>
                <p style="color: var(--text-secondary); margin-top: 0.5rem;">Create the primary administrator account
                </p>
            </div>

            <?php if (isset($dbError)): ?>
                <div
                    style="background: var(--danger); color: white; padding: 0.75rem; border-radius: var(--radius); margin-bottom: 1.5rem;">
                    <?php echo $dbError; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div
                    style="background: var(--danger); color: white; padding: 0.75rem; border-radius: var(--radius); margin-bottom: 1.5rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div
                    style="background: var(--success); color: white; padding: 0.75rem; border-radius: var(--radius); margin-bottom: 1.5rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (!isset($dbError)): ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="username">Admin Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Admin Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Create Admin</button>
                </form>
            <?php endif; ?>
        </div>
</body>

</html>