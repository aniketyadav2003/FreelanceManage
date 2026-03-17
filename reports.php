<?php
$pageTitle = "Reports";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

requirePermission('view_reports');

// Fetch report stats
$totalTasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$completedTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Completed'")->fetchColumn();
$pendingTasks = $totalTasks - $completedTasks;
$completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

$tasksByUser = $pdo->query("SELECT u.username, COUNT(t.id) as assigned, SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed FROM users u LEFT JOIN tasks t ON u.id = t.assigned_to GROUP BY u.id")->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>System Reports</h1>
    <button onclick="window.print()" class="btn btn-secondary border border-border bg-bg-tertiary">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h5>Total Tasks</h5>
        <p>
            <?php echo $totalTasks; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Completed</h5>
        <p style="color: var(--success);">
            <?php echo $completedTasks; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Pending</h5>
        <p style="color: var(--warning);">
            <?php echo $pendingTasks; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Completion Rate</h5>
        <p style="color: var(--accent);">
            <?php echo $completionRate; ?>%
        </p>
    </div>
</div>

<div class="glass-panel"
    style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 2rem; border-radius: var(--radius-lg);">
    <h3 style="margin-bottom: 1.5rem; font-size: 1.1rem;">User Productivity</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr
                style="text-align: left; color: var(--text-secondary); font-size: 0.8rem; border-bottom: 1px solid var(--border);">
                <th style="padding: 1rem 0;">TEAMMATE</th>
                <th style="padding: 1rem 0;">ASSIGNED TASKS</th>
                <th style="padding: 1rem 0;">COMPLETED TASKS</th>
                <th style="padding: 1rem 0;">COMPLETION %</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tasksByUser as $userGroup):
                $rate = $userGroup['assigned'] > 0 ? round(($userGroup['completed'] / $userGroup['assigned']) * 100) : 0;
                ?>
                <tr style="border-bottom: 1px solid var(--border); font-size: 0.9rem;">
                    <td style="padding: 1rem 0; font-weight: 500;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div
                                style="width: 28px; height: 28px; background: var(--bg-tertiary); color: var(--text-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.75rem;">
                                <?php echo strtoupper(substr($userGroup['username'], 0, 1)); ?>
                            </div>
                            <?php echo htmlspecialchars($userGroup['username']); ?>
                        </div>
                    </td>
                    <td style="padding: 1rem 0; font-size: 1.05rem;">
                        <?php echo $userGroup['assigned']; ?>
                    </td>
                    <td style="padding: 1rem 0; font-size: 1.05rem; color: var(--success);">
                        <?php echo $userGroup['completed']; ?>
                    </td>
                    <td style="padding: 1rem 0;">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div
                                style="width: 100%; background: var(--bg-tertiary); border-radius: 4px; height: 6px; overflow: hidden; max-width: 150px;">
                                <div
                                    style="width: <?php echo $rate; ?>%; background: var(--accent); height: 100%; border-radius: 4px;">
                                </div>
                            </div>
                            <span style="font-size: 0.8rem; color: var(--text-secondary);">
                                <?php echo $rate; ?>%
                            </span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
    @media print {
        body {
            background: white !important;
            color: black !important;
        }

        .sidebar,
        .btn,
        nav {
            display: none !important;
        }

        .main-content {
            padding: 0 !important;
            background: none !important;
        }

        .glass-panel,
        .stat-card {
            border: 1px solid #ccc !important;
            box-shadow: none !important;
            background: none !important;
            color: black !important;
            padding: 10px;
            break-inside: avoid;
        }

        * {
            color: black !important;
            background: transparent !important;
            box-shadow: none !important;
        }
    }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>