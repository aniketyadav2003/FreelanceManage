<?php
$pageTitle = "Task Details";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

if (!isset($_GET['id'])) {
    echo "Task ID missing.";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
$taskId = $_GET['id'];
$userId = $_SESSION['user_id'];
$isAdmin = isAdmin();

// Fetch task
$stmt = $pdo->prepare("SELECT t.*, u.username as assigned_user, c.username as creator_user FROM tasks t 
                       LEFT JOIN users u ON t.assigned_to = u.id 
                       LEFT JOIN users c ON t.created_by = c.id 
                       WHERE t.id = ?");
$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) {
    echo "Task not found.";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Check permission
if (!$isAdmin && $task['assigned_to'] != $userId && $task['created_by'] != $userId) {
    echo "Access denied.";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Handle Remarks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_remark') {
        if (!hasPermission('add_remarks')) {
            die("Unauthorized access. Missing 'add_remarks' permission.");
        }
        $content = $_POST['content'];
        $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;
        $stmt = $pdo->prepare("INSERT INTO remarks (task_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$taskId, $userId, $parent_id, $content]);

        // Notification
        $notifyUserId = ($userId == $task['assigned_to']) ? $task['created_by'] : $task['assigned_to'];
        if ($notifyUserId && $notifyUserId != $userId) {
            $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'remark', ?)");
            $nStmt->execute([$notifyUserId, "New remark on task: " . $task['title'], $taskId]);
        }
    } elseif ($_POST['action'] === 'upload_file' && isset($_FILES['file'])) {
        $file = $_FILES['file'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0777, true);
            }
            $fileName = basename($file['name']);
            // Make name unique
            $uniqueName = uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $fileName);
            $targetPath = UPLOAD_DIR . $uniqueName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $stmt = $pdo->prepare("INSERT INTO task_attachments (task_id, file_name, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$taskId, $fileName, $uniqueName, $userId]);
            }
        }
    }

    // Refresh
    header("Location: task_detail.php?id=$taskId");
    exit();
}

$remarksStmt = $pdo->prepare("SELECT r.*, u.username, u.profile_pic FROM remarks r JOIN users u ON r.user_id = u.id WHERE r.task_id = ? ORDER BY r.created_at ASC");
$remarksStmt->execute([$taskId]);
$allRemarks = $remarksStmt->fetchAll();

// Organize remarks into a tree structure
$remarksTree = [];
$remarksMap = [];
foreach ($allRemarks as $remark) {
    $remarksMap[$remark['id']] = $remark;
    $remarksMap[$remark['id']]['children'] = [];
}
foreach ($remarksMap as $id => &$remark) {
    if ($remark['parent_id']) {
        $remarksMap[$remark['parent_id']]['children'][] = &$remark;
    } else {
        $remarksTree[] = &$remark;
    }
}
unset($remark); // break reference

function renderRemarks($remarksArray, $userId, $depth = 0)
{
    $html = '';
    $margin = $depth * 2;
    foreach ($remarksArray as $remark) {
        $isAuthor = $remark['user_id'] == $userId;
        $avatarLetter = strtoupper(substr($remark['username'], 0, 1));
        $dateStr = date('M j, g:i a', strtotime($remark['created_at']));
        $content = nl2br(htmlspecialchars($remark['content']));
        $remarkId = $remark['id'];

        $html .= "
        <div style='display: flex; gap: 1rem; margin-left: {$margin}rem; margin-bottom: 1rem;'>
            <div style='width: 32px; height: 32px; background: var(--bg-tertiary); color: var(--text-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0; font-size: 0.8rem;'>
                {$avatarLetter}
            </div>
            <div style='flex: 1; background: var(--bg-primary); padding: 1rem; border-radius: 12px; border: 1px solid var(--border); box-shadow: var(--shadow-sm);'>
                <div style='display: flex; justify-content: space-between; gap: 1rem; margin-bottom: 0.5rem; font-size: 0.8rem;'>
                    <strong>" . htmlspecialchars($remark['username']) . "</strong>
                    <span style='color: var(--text-secondary);'>{$dateStr}</span>
                </div>
                <div style='font-size: 0.95rem; line-height: 1.5; color: var(--text-primary); margin-bottom: 0.75rem;'>
                    {$content}
                </div>
                <button onclick=\"document.getElementById('reply-to').value='{$remarkId}'; document.getElementById('remark-form').scrollIntoView(); document.getElementById('remark-content').focus();\" style='background:none; border:none; color: var(--accent); cursor: pointer; font-size: 0.8rem;'><i class='fas fa-reply'></i> Reply</button>
            </div>
        </div>";

        if (!empty($remark['children'])) {
            $html .= renderRemarks($remark['children'], $userId, $depth + 1);
        }
    }
    return $html;
}


$attachments = $pdo->prepare("SELECT a.*, u.username FROM task_attachments a JOIN users u ON a.uploaded_by = u.id WHERE a.task_id = ? ORDER BY a.uploaded_at DESC");
$attachments->execute([$taskId]);
$attachments = $attachments->fetchAll();

$priorityClass = 'priority-' . strtolower($task['priority']);
?>

<div style="display: flex; gap: 2rem; align-items: flex-start;">
    <!-- Main Task Content -->
    <div style="flex: 2;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem;">
            <div>
                <a href="tasks.php"
                    style="color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; margin-bottom: 0.5rem; display: inline-block;"><i
                        class="fas fa-arrow-left"></i> Back to Tasks</a>
                <h1 style="margin: 0; display: flex; align-items: center; gap: 1rem;">
                    <?php echo htmlspecialchars($task['title']); ?>
                </h1>
            </div>
            <div>
                <span class="priority-badge <?php echo $priorityClass; ?>">
                    <?php echo $task['priority']; ?>
                </span>
                <span
                    style="background: var(--bg-tertiary); padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; border: 1px solid var(--border); margin-left: 0.5rem;">
                    <?php echo $task['status']; ?>
                </span>
            </div>
        </div>

        <div class="glass-panel"
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem;">
            <p
                style="white-space: pre-wrap; font-size: 0.95rem; color: var(--text-primary); line-height: 1.6; margin: 0;">
                <?php echo htmlspecialchars($task['description']); ?>
            </p>
        </div>

        <!-- Remarks Section -->
        <h3 style="margin-bottom: 1rem; color: var(--text-primary);"><i class="far fa-comments"></i> Discussion</h3>

        <div
            style="background: var(--bg-secondary); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem;">
            <?php if (count($remarksTree) === 0): ?>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">No remarks yet. Start the
                    conversation!</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; margin-bottom: 1.5rem;">
                    <?php echo renderRemarks($remarksTree, $userId); ?>
                </div>
            <?php endif; ?>

            <!-- Add Remark Form -->
            <?php if (hasPermission('add_remarks')): ?>
                <form id="remark-form" method="POST"
                    style="margin-top: 1.5rem; border-top: 1px solid var(--border); padding-top: 1.5rem;">
                    <input type="hidden" name="action" value="add_remark">
                    <input type="hidden" name="parent_id" id="reply-to" value="">

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <label for="remark-content" style="font-size: 0.85rem; color: var(--text-secondary);">Your
                            Remark</label>
                        <button type="button" onclick="document.getElementById('reply-to').value='';"
                            style="background:none; border:none; color: var(--text-secondary); cursor: pointer; font-size: 0.75rem;"><i
                                class="fas fa-times"></i> Clear Reply</button>
                    </div>

                    <textarea id="remark-content" name="content" rows="3" required placeholder="Add a remark..."
                        style="width: 100%; padding: 1rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); resize: vertical; margin-bottom: 1rem; font-family: inherit; font-size: 0.95rem; transition: border-color 0.2s, box-shadow 0.2s;"></textarea>

                    <div style="text-align: right;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post
                            Remark</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar with Meta and Attachments -->
    <div style="flex: 1; display: flex; flex-direction: column; gap: 1.5rem;">

        <div class="glass-panel"
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
            <h3 style="margin-bottom: 1.5rem; font-size: 1.1rem;">Details</h3>

            <div style="display: flex; flex-direction: column; gap: 1rem; font-size: 0.9rem;">
                <div>
                    <div style="color: var(--text-secondary); font-size: 0.8rem; margin-bottom: 0.25rem;">Assigned To
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div
                            style="width: 20px; height: 20px; background: var(--accent); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.6rem; font-weight: bold;">
                            <?php echo strtoupper(substr($task['assigned_user'] ?? '?', 0, 1)); ?>
                        </div>
                        <?php echo htmlspecialchars($task['assigned_user'] ?? 'Unassigned'); ?>
                    </div>
                </div>
                <div>
                    <div style="color: var(--text-secondary); font-size: 0.8rem; margin-bottom: 0.25rem;">Created By
                    </div>
                    <div>
                        <?php echo htmlspecialchars($task['creator_user'] ?? 'Unknown'); ?>
                    </div>
                </div>
                <div>
                    <div style="color: var(--text-secondary); font-size: 0.8rem; margin-bottom: 0.25rem;">Deadline</div>
                    <div
                        style="color: <?php echo strtotime($task['deadline']) < time() ? 'var(--danger)' : 'var(--text-primary)'; ?>">
                        <i class="far fa-calendar-alt"></i>
                        <?php echo date('M j, Y', strtotime($task['deadline'])); ?>
                    </div>
                </div>
                <div>
                    <div style="color: var(--text-secondary); font-size: 0.8rem; margin-bottom: 0.25rem;">Created At
                    </div>
                    <div>
                        <?php echo date('M j, Y', strtotime($task['created_at'])); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="glass-panel"
            style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
            <h3 style="margin-bottom: 1rem; font-size: 1.1rem;"><i class="fas fa-paperclip"></i> Attachments</h3>

            <?php if (count($attachments) === 0): ?>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1rem;">No attachments.</p>
            <?php else: ?>
                <ul style="list-style: none; padding: 0; margin: 0 0 1rem 0;">
                    <?php foreach ($attachments as $att): ?>
                        <li
                            style="margin-bottom: 0.5rem; background: var(--bg-primary); border: 1px solid var(--border); border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 70%;"
                                    title="<?php echo htmlspecialchars($att['file_name']); ?>">
                                    <i class="fas fa-file" style="color: var(--text-secondary); margin-right: 0.5rem;"></i>
                                    <a href="uploads/<?php echo htmlspecialchars($att['file_path']); ?>" target="_blank"
                                        style="color: var(--accent); text-decoration: none;">
                                        <?php echo htmlspecialchars($att['file_name']); ?>
                                    </a>
                                </div>
                                <span style="font-size: 0.75rem; color: var(--text-secondary);">
                                    <?php echo htmlspecialchars($att['username']); ?>
                                </span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_file">
                <input type="file" name="file" required
                    style="width: 100%; font-size: 0.8rem; margin-bottom: 0.5rem; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px; background: var(--bg-primary); color: var(--text-primary);">
                <button type="submit" class="btn btn-secondary"
                    style="width: 100%; padding: 0.5rem; font-size: 0.85rem; background: transparent; border: 1px solid var(--border);">
                    <i class="fas fa-upload"></i> Upload
                </button>
            </form>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>