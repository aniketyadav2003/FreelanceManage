<?php
$pageTitle = "Tasks";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

$isAdmin = isAdmin();
$userId = $_SESSION['user_id'];

// Handle task creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_task') {
    if (!hasPermission('create_tasks')) {
        die("Unauthorized access. Missing 'create_tasks' permission.");
    }
    $title = $_POST['title'];
    $description = $_POST['description'];
    $priority = $_POST['priority'];
    $assigned_to = hasPermission('assign_tasks') ? $_POST['assigned_to'] : $userId;
    $deadline = $_POST['deadline'];
    $created_by = $userId;

    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, priority, assigned_to, deadline, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $description, $priority, $assigned_to, $deadline, $created_by]);

    // Add notification for the assigned user
    if ($assigned_to != $userId) {
        $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'task_assignment', ?)");
        $stmtNotify->execute([$assigned_to, "You have been assigned a new task: $title", 'task', $pdo->lastInsertId()]);
    }

    header("Location: tasks.php");
    exit();
}

// Fetch teammates for assignment
$teammates = $pdo->query("SELECT id, username FROM users")->fetchAll();

$statuses = ['To Do', 'In Progress', 'Review', 'Completed'];

// Fetch all tasks
if ($isAdmin) {
    $tasksStmt = $pdo->query("SELECT t.*, u.username as assigned_user FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id");
} else {
    $tasksStmt = $pdo->prepare("SELECT t.*, u.username as assigned_user FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id WHERE t.assigned_to = ? OR t.created_by = ?");
    $tasksStmt->execute([$userId, $userId]);
}

$allTasks = $tasksStmt->fetchAll();
$tasksByStatus = [];
foreach ($statuses as $status) {
    $tasksByStatus[$status] = array_filter($allTasks, function ($t) use ($status) {
        return $t['status'] === $status;
    });
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Project Tasks</h1>
    <?php if (hasPermission('create_tasks')): ?>
        <button onclick="openModal('taskModal')" class="btn btn-primary"><i class="fas fa-plus"></i> New Task</button>
    <?php endif; ?>
</div>

<div class="kanban-board">
    <?php foreach ($statuses as $status): ?>
        <div class="kanban-column" data-status="<?php echo $status; ?>" ondragover="allowDrop(event)" ondrop="drop(event)">
            <div class="column-header">
                <h3>
                    <?php echo $status; ?>
                </h3>
                <span style="background: var(--bg-tertiary); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem;">
                    <?php echo count($tasksByStatus[$status]); ?>
                </span>
            </div>

            <div class="column-tasks">
                <?php foreach ($tasksByStatus[$status] as $task):
                    $priorityClass = 'priority-' . strtolower($task['priority']);
                    ?>
                    <div class="task-card" draggable="true" ondragstart="drag(event)" id="task-<?php echo $task['id']; ?>"
                        data-id="<?php echo $task['id']; ?>">
                        <h4 style="margin: 0; margin-bottom: 0.5rem; font-size: 1rem;">
                            <a href="task_detail.php?id=<?php echo $task['id']; ?>"
                                style="color: var(--text-primary); text-decoration: none;">
                                <?php echo htmlspecialchars($task['title']); ?>
                            </a>
                        </h4>
                        <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1rem;">
                            <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                        </p>

                        <div class="task-meta">
                            <span class="priority-badge <?php echo $priorityClass; ?>">
                                <?php echo $task['priority']; ?>
                            </span>
                            <div style="display: flex; align-items: center;">
                                <div
                                    style="width: 20px; height: 20px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.6rem; color: white; margin-right: 5px;">
                                    <?php echo strtoupper(substr($task['assigned_user'] ?? '?', 0, 1)); ?>
                                </div>
                                <span>
                                    <?php echo date('M j', strtotime($task['deadline'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Task Modal -->
<div id="taskModal" class="modal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
    <div
        style="background: var(--bg-secondary); width: 100%; max-width: 500px; margin: 100px auto; padding: 2rem; border-radius: 12px; border: 1px solid var(--border);">
        <h2 style="margin-bottom: 1.5rem;">Create New Task</h2>
        <form method="POST">
            <input type="hidden" name="action" value="save_task">
            <div class="form-group">
                <label>Task Title</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" required></textarea>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>
                <div class="form-group">
                    <?php $defaultDate = $_GET['date'] ?? ''; ?>
                    <label>Deadline</label>
                    <input type="date" name="deadline" required value="<?php echo htmlspecialchars($defaultDate); ?>">
                </div>
            </div>
            <?php if (hasPermission('assign_tasks')): ?>
                <div class="form-group">
                    <label>Assign To</label>
                    <select name="assigned_to">
                        <?php foreach ($teammates as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $user['id'] == $userId ? 'selected' : ''; ?>>
                                <?php echo $user['username']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Create Task</button>
                <button type="button" onclick="closeModal('taskModal')" class="btn"
                    style="background: var(--bg-tertiary); color: white; flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).style.display = 'block'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    // Auto-open modal if we came from calendar action=new
    if (window.location.search.includes('action=new')) {
        openModal('taskModal');
    }

    function allowDrop(ev) {
        ev.preventDefault();
    }

    function drag(ev) {
        ev.dataTransfer.setData("text", ev.target.id);
        ev.target.style.opacity = '0.5';
    }

    function drop(ev) {
        ev.preventDefault();
        const data = ev.dataTransfer.getData("text");
        const taskCard = document.getElementById(data);
        taskCard.style.opacity = '1';

        // Find the column
        let column = ev.target;
        while (column && !column.classList.contains('kanban-column')) {
            column = column.parentElement;
        }

        if (column) {
            const newStatus = column.getAttribute('data-status');
            const taskId = taskCard.getAttribute('data-id');

            column.querySelector('.column-tasks').appendChild(taskCard);

            // Update database via API
            fetch('api/update_task_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ taskId: taskId, status: newStatus })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) alert('Failed to update task status');
                });
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>