<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

// Fetch stats
$userId = $_SESSION['user_id'];
$isAdmin = isAdmin();

if ($isAdmin) {
    $totalTasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $pendingTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status != 'Completed'")->fetchColumn();
    $teamSize = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $upcomingMeetings = $pdo->query("SELECT COUNT(*) FROM meetings WHERE meeting_date >= CURDATE()")->fetchColumn();
} else {
    $totalTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
    $totalTasks->execute([$userId]);
    $totalTasks = $totalTasks->fetchColumn();

    $pendingTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status != 'Completed'");
    $pendingTasks->execute([$userId]);
    $pendingTasks = $pendingTasks->fetchColumn();

    $teamSize = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); // Still show team size

    $upcomingMeetings = $pdo->prepare("SELECT COUNT(*) FROM meetings m JOIN meeting_participants mp ON m.id = mp.meeting_id WHERE mp.user_id = ? AND m.meeting_date >= CURDATE()");
    $upcomingMeetings->execute([$userId]);
    $upcomingMeetings = $upcomingMeetings->fetchColumn();
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Welcome,
        <?php echo htmlspecialchars($_SESSION['username']); ?>
    </h1>
    <div style="color: var(--text-secondary); font-size: 0.9rem;">
        <?php echo date('F j, Y'); ?>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h5>Total Tasks</h5>
        <p>
            <?php echo $totalTasks; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Pending</h5>
        <p style="color: var(--warning);">
            <?php echo $pendingTasks; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Team Members</h5>
        <p>
            <?php echo $teamSize; ?>
        </p>
    </div>
    <div class="stat-card">
        <h5>Meetings</h5>
        <p style="color: var(--accent);">
            <?php echo $upcomingMeetings; ?>
        </p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
    <!-- Recent Tasks -->
    <div class="glass-panel"
        style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
        <h3 style="margin-bottom: 1.5rem;">Recent Tasks</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr
                    style="text-align: left; color: var(--text-secondary); font-size: 0.8rem; border-bottom: 1px solid var(--border);">
                    <th style="padding: 1rem 0;">TITLE</th>
                    <th style="padding: 1rem 0;">PRIORITY</th>
                    <th style="padding: 1rem 0;">STATUS</th>
                    <th style="padding: 1rem 0;">DEADLINE</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($isAdmin) {
                    $stmt = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC LIMIT 5");
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute([$userId]);
                }
                while ($task = $stmt->fetch()):
                    $priorityClass = 'priority-' . strtolower($task['priority']);
                    ?>
                    <tr style="border-bottom: 1px solid var(--border); font-size: 0.9rem;">
                        <td style="padding: 1rem 0;">
                            <?php echo htmlspecialchars($task['title']); ?>
                        </td>
                        <td style="padding: 1rem 0;"><span class="priority-badge <?php echo $priorityClass; ?>">
                                <?php echo $task['priority']; ?>
                            </span></td>
                        <td style="padding: 1rem 0;">
                            <?php echo $task['status']; ?>
                        </td>
                        <td style="padding: 1rem 0;">
                            <?php echo date('M j', strtotime($task['deadline'])); ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Notifications/Quick Actions -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <div
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
            <h3 style="margin-bottom: 1rem;">Quick Actions</h3>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php if (isAdmin()): ?>
                    <a href="users.php?action=add" class="btn btn-primary" style="text-align: left;"><i
                            class="fas fa-user-plus"></i> Add Teammate</a>
                <?php endif; ?>
                <?php if (hasPermission('create_tasks')): ?>
                    <a href="tasks.php?action=new" class="btn btn-secondary"
                        style="background: var(--bg-tertiary); color: white; text-align: left; border: 1px solid var(--border);"><i
                            class="fas fa-plus"></i> Create Task</a>
                <?php endif; ?>
                <a href="calendar.php" class="btn btn-secondary"
                    style="background: var(--bg-tertiary); color: white; text-align: left; border: 1px solid var(--border);"><i
                        class="fas fa-calendar-day"></i> View Calendar</a>
            </div>
        </div>

        <div
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
            <h3 style="margin-bottom: 1rem;">Upcoming Meetings</h3>
            <?php
            if ($isAdmin) {
                $mStmt = $pdo->query("SELECT * FROM meetings WHERE meeting_date >= CURDATE() ORDER BY meeting_date LIMIT 3");
            } else {
                $mStmt = $pdo->prepare("SELECT m.* FROM meetings m JOIN meeting_participants mp ON m.id = mp.meeting_id WHERE mp.user_id = ? AND m.meeting_date >= CURDATE() ORDER BY m.meeting_date LIMIT 3");
                $mStmt->execute([$userId]);
            }
            while ($meeting = $mStmt->fetch()):
                ?>
                <div style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border);">
                    <div style="font-weight: 600; font-size: 0.9rem;">
                        <?php echo htmlspecialchars($meeting['title']); ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 4px;">
                        <i class="far fa-calendar"></i>
                        <?php echo date('M j', strtotime($meeting['meeting_date'])); ?>
                        at
                        <?php echo date('g:i A', strtotime($meeting['meeting_time'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
            <h3 style="margin-bottom: 1rem;"><i class="fas fa-bell"></i> Recent Notifications</h3>
            <?php
            // Create approaching deadline notifications automatically
            $checkDeadlines = $pdo->prepare("SELECT id, title, deadline FROM tasks WHERE assigned_to = ? AND status != 'Completed' AND deadline > NOW() AND deadline <= DATE_ADD(NOW(), INTERVAL 2 DAY)");
            $checkDeadlines->execute([$userId]);
            while ($t = $checkDeadlines->fetch()) {
                $existing = $pdo->prepare("SELECT id FROM notifications WHERE user_id = ? AND type = 'deadline' AND related_id = ?");
                $existing->execute([$userId, $t['id']]);
                if (!$existing->fetchColumn()) {
                    $msg = "Approaching Deadline: " . $t['title'] . " is due on " . date('M j', strtotime($t['deadline']));
                    $ins = $pdo->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'deadline', ?)");
                    $ins->execute([$userId, $msg, $t['id']]);
                }
            }

            $nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
            $nStmt->execute([$userId]);
            $notifications = $nStmt->fetchAll();

            if (count($notifications) === 0): ?>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">No recent notifications.</div>
            <?php else:
                foreach ($notifications as $notif):
                    switch ($notif['type']) {
                        case 'task_assignment':
                            $icon = 'fas fa-tasks';
                            $color = 'var(--text-primary)';
                            break;
                        case 'remark':
                            $icon = 'far fa-comment';
                            $color = 'var(--text-primary)';
                            break;
                        case 'meeting':
                            $icon = 'fas fa-video';
                            $color = 'var(--text-primary)';
                            break;
                        default:
                            $icon = 'fas fa-bell';
                            $color = 'var(--text-secondary)';
                    }

                    // Determine URL based on type
                    $url = '#';
                    if ($notif['type'] == 'task_assignment' || $notif['type'] == 'remark') {
                        $url = "task_detail.php?id=" . $notif['related_id'];
                    } elseif ($notif['type'] == 'meeting') {
                        $url = "meetings.php";
                    }
                    ?>
                    <div
                        style="margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border); display: flex; gap: 0.75rem; align-items: flex-start;">
                        <div style="color: <?php echo $color; ?>; padding-top: 3px;"><i class="<?php echo $icon; ?>"></i></div>
                        <div>
                            <a href="<?php echo $url; ?>"
                                style="color: var(--text-primary); text-decoration: none; font-size: 0.85rem; display: block; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($notif['message']); ?>
                            </a>
                            <div style="font-size: 0.7rem; color: var(--text-secondary);">
                                <?php echo date('M j, g:i a', strtotime($notif['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php
                endforeach;
            endif;
            ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>