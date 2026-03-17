<?php
$pageTitle = "Meetings";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'];
$isAdmin = isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'schedule_meeting') {
        if (!hasPermission('manage_meetings')) {
            die("Unauthorized access. Missing 'manage_meetings' permission.");
        }
        $title = $_POST['title'];
        $notes = $_POST['notes'];
        $meeting_date = $_POST['meeting_date'];
        $meeting_time = $_POST['meeting_time'];
        $google_meet_link = $_POST['google_meet_link'] ?? '';
        $participants = $_POST['participants'] ?? []; // Array of user IDs

        // Add current user to participants if not included
        if (!in_array($userId, $participants)) {
            $participants[] = $userId;
        }

        $stmt = $pdo->prepare("INSERT INTO meetings (title, notes, meeting_date, meeting_time, google_meet_link, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $notes, $meeting_date, $meeting_time, $google_meet_link, $userId]);
        $meetingId = $pdo->lastInsertId();

        // Add participants
        if (!empty($participants)) {
            $pStmt = $pdo->prepare("INSERT INTO meeting_participants (meeting_id, user_id) VALUES (?, ?)");
            $notifyStmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'meeting', ?)");
            foreach ($participants as $pId) {
                $pStmt->execute([$meetingId, $pId]);
                // Notify others
                if ($pId != $userId) {
                    $notifyStmt->execute([$pId, "You've been invited to a meeting: $title on $meeting_date", $meetingId]);
                }
            }
        }
        $success = "Meeting scheduled successfully.";
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_meeting') {
        $meetingId = $_POST['meeting_id'];
        $stmt = $pdo->prepare("DELETE FROM meetings WHERE id = ? AND (created_by = ? OR ? = 1)");
        $stmt->execute([$meetingId, $userId, $isAdmin ? 1 : 0]);
        $success = "Meeting cancelled.";
    }
}

// Fetch teammates for the multiselect
$teammates = $pdo->query("SELECT id, username FROM users")->fetchAll();

// Fetch meetings
// If admin, see all meetings, otherwise see meetings user is part of
if ($isAdmin) {
    $stmt = $pdo->query("SELECT m.*, u.username as creator_name FROM meetings m LEFT JOIN users u ON m.created_by = u.id ORDER BY m.meeting_date DESC, m.meeting_time DESC");
} else {
    $stmt = $pdo->prepare("SELECT m.*, u.username as creator_name FROM meetings m 
                           JOIN meeting_participants mp ON m.id = mp.meeting_id 
                           LEFT JOIN users u ON m.created_by = u.id 
                           WHERE mp.user_id = ? 
                           ORDER BY m.meeting_date DESC, m.meeting_time DESC");
    $stmt->execute([$userId]);
}
$meetings = $stmt->fetchAll();

// Get participants for each meeting
$meetingParticipants = [];
if (count($meetings) > 0) {
    $meetingIds = array_column($meetings, 'id');
    $inClause = str_repeat('?,', count($meetingIds) - 1) . '?';
    $pStmt = $pdo->prepare("SELECT mp.meeting_id, u.username FROM meeting_participants mp JOIN users u ON mp.user_id = u.id WHERE mp.meeting_id IN ($inClause)");
    $pStmt->execute($meetingIds);
    while ($row = $pStmt->fetch()) {
        $meetingParticipants[$row['meeting_id']][] = $row['username'];
    }
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Meetings</h1>
    <?php if (hasPermission('manage_meetings')): ?>
        <button onclick="openModal('meetingModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Schedule
            Meeting</button>
    <?php endif; ?>
</div>

<?php if (isset($success)): ?>
    <div style="background: var(--success, #10b981); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<div class="glass-panel"
    style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px;">
    <?php if (count($meetings) === 0): ?>
        <p style="color: var(--text-secondary);">No meetings scheduled.</p>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem;">
            <?php foreach ($meetings as $meeting):
                $isPast = strtotime($meeting['meeting_date'] . ' ' . $meeting['meeting_time']) < time();
                ?>
                <div
                    style="background: var(--bg-primary); border: 1px solid var(--border); border-radius: 8px; padding: 1.5rem; <?php echo $isPast ? 'opacity: 0.7;' : ''; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-primary);">
                            <?php echo htmlspecialchars($meeting['title']); ?>
                        </h3>
                        <?php if ($meeting['created_by'] == $userId || $isAdmin): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel this meeting?');">
                                <input type="hidden" name="action" value="delete_meeting">
                                <input type="hidden" name="meeting_id" value="<?php echo $meeting['id']; ?>">
                                <button type="submit"
                                    style="background: transparent; color: var(--danger); border: none; cursor: pointer; padding: 0.25rem;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div
                        style="display: flex; gap: 1rem; flex-wrap: wrap; font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.25rem;"><i class="far fa-calendar-alt"></i>
                            <?php echo date('M j, Y', strtotime($meeting['meeting_date'])); ?>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.25rem;"><i class="far fa-clock"></i>
                            <?php echo date('g:i A', strtotime($meeting['meeting_time'])); ?>
                        </div>
                        <?php if (!empty($meeting['google_meet_link'])): ?>
                            <a href="<?php echo htmlspecialchars($meeting['google_meet_link']); ?>" target="_blank"
                                style="color: var(--accent); text-decoration: none; display: flex; align-items: center; gap: 0.25rem; font-weight: 500;">
                                <i class="fas fa-video"></i> Join Meet
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($meeting['notes'])): ?>
                        <div
                            style="background: var(--bg-secondary); padding: 0.75rem; border-radius: 6px; font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                            <?php echo nl2br(htmlspecialchars($meeting['notes'])); ?>
                        </div>
                    <?php endif; ?>

                    <div>
                        <div
                            style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 0.5rem; font-weight: 600;">
                            Participants</div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            <?php
                            $parts = $meetingParticipants[$meeting['id']] ?? [];
                            foreach ($parts as $p):
                                ?>
                                <span
                                    style="background: var(--bg-tertiary); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem;">
                                    <?php echo htmlspecialchars($p); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Schedule Meeting Modal -->
<div id="meetingModal" class="modal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
    <div
        style="background: var(--bg-secondary); width: 100%; max-width: 500px; margin: 50px auto; padding: 2rem; border-radius: 12px; border: 1px solid var(--border); max-height: 90vh; overflow-y: auto;">
        <h2 style="margin-bottom: 1.5rem;">Schedule Meeting</h2>
        <form method="POST">
            <input type="hidden" name="action" value="schedule_meeting">

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Meeting
                    Title</label>
                <input type="text" name="title" required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                <div class="form-group">
                    <?php $defaultDate = $_GET['date'] ?? ''; ?>
                    <label
                        style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Date</label>
                    <input type="date" name="meeting_date" required
                        value="<?php echo htmlspecialchars($defaultDate); ?>"
                        style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
                </div>
                <div class="form-group">
                    <label
                        style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Time</label>
                    <input type="time" name="meeting_time" required
                        style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Google
                    Meet Link (Optional)</label>
                <input type="url" name="google_meet_link" placeholder="https://meet.google.com/..."
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary);">
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Agenda
                    / Notes</label>
                <textarea name="notes" rows="3"
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); resize: vertical;"></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label
                    style="display: block; margin-bottom: 0.5rem; color: var(--text-secondary); font-size: 0.9rem;">Participants</label>
                <select name="participants[]" multiple required
                    style="width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); height: 120px;">
                    <?php foreach ($teammates as $user): ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo $user['username']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">Hold Ctrl/Cmd to
                    select multiple. You will be added automatically.</div>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Schedule</button>
                <button type="button" onclick="closeModal('meetingModal')" class="btn"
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
        openModal("meetingModal");
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>