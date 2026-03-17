<?php
ob_start(); // Prevent 'headers already sent' error when processing POST requests/redirects after including header
require_once __DIR__ . '/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo $pageTitle ?? 'Dashboard'; ?> - <?php echo htmlspecialchars($product_name ?? 'FreelanceManage'); ?>
    </title>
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

<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo"
                style="display: flex; align-items: center; font-weight: 700; font-size: 1.25rem; margin-bottom: 2rem; flex-wrap: wrap;">
                <?php if (!empty($logo_path)): ?>
                    <img src="<?php echo htmlspecialchars(BASE_URL . $logo_path); ?>" alt="Logo"
                        style="max-height: 28px; margin-right: 0.5rem; border-radius: 4px;">
                <?php else: ?>
                    <i class="fas fa-rocket" style="color: var(--accent); margin-right: 0.5rem;"></i>
                <?php endif; ?>
                <span><?php echo htmlspecialchars($product_name ?? 'FreelanceManage'); ?></span>
            </div>

            <nav>
                <ul class="nav-links">
                    <li><a href="dashboard.php"
                            class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i
                                class="fas fa-home" style="margin-right: 10px;"></i> Dashboard</a></li>
                    <li><a href="tasks.php"
                            class="<?php echo basename($_SERVER['PHP_SELF']) == 'tasks.php' ? 'active' : ''; ?>"><i
                                class="fas fa-tasks" style="margin-right: 10px;"></i> Tasks</a></li>
                    <li><a href="calendar.php"
                            class="<?php echo basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'active' : ''; ?>"><i
                                class="fas fa-calendar-alt" style="margin-right: 10px;"></i> Calendar</a></li>
                    <li><a href="meetings.php"
                            class="<?php echo basename($_SERVER['PHP_SELF']) == 'meetings.php' ? 'active' : ''; ?>"><i
                                class="fas fa-video" style="margin-right: 10px;"></i> Meetings</a></li>

                    <?php if (hasPermission('view_reports')): ?>
                        <li><a href="reports.php"
                                class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>"><i
                                    class="fas fa-chart-pie" style="margin-right: 10px;"></i> Reports</a></li>
                    <?php endif; ?>

                    <?php if (isAdmin()): ?>
                        <div
                            style="margin-top: 2rem; padding: 0 0.8rem; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary);">
                            Administration</div>
                        <li><a href="users.php"
                                class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>"><i
                                    class="fas fa-users" style="margin-right: 10px;"></i> Team</a></li>
                        <li><a href="roles.php"
                                class="<?php echo basename($_SERVER['PHP_SELF']) == 'roles.php' ? 'active' : ''; ?>"><i
                                    class="fas fa-user-shield" style="margin-right: 10px;"></i> Roles</a></li>
                        <li><a href="settings.php"
                                class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>"><i
                                    class="fas fa-cog" style="margin-right: 10px;"></i> Settings</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div style="margin-top: auto; padding-top: 2rem; border-top: 1px solid var(--border);">
                <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                    <div
                        style="width: 32px; height: 32px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 10px;">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 600;">
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </div>
                        <div style="font-size: 0.7rem; color: var(--text-secondary);">
                            <?php echo htmlspecialchars($_SESSION['role_name']); ?>
                        </div>
                    </div>
                </div>
                <a href="logout.php" style="color: var(--danger); text-decoration: none; font-size: 0.85rem;"><i
                        class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">