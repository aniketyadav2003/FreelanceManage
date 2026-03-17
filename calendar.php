<?php
$pageTitle = "Calendar";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'];
$isAdmin = isAdmin();

// Fetch events combining Tasks and Meetings

$events = [];

// 1. Fetch Tasks (Deadlines)
if ($isAdmin) {
    $stmtTasks = $pdo->query("SELECT id, title, deadline, status FROM tasks");
} else {
    $stmtTasks = $pdo->prepare("SELECT id, title, deadline, status FROM tasks WHERE assigned_to = ? OR created_by = ?");
    $stmtTasks->execute([$userId, $userId]);
}
while ($task = $stmtTasks->fetch()) {
    $color = $task['status'] === 'Completed' ? '#10b981' : '#f59e0b';
    $events[] = [
        'id' => 'task_' . $task['id'],
        'title' => 'Task Deadline: ' . $task['title'],
        'start' => $task['deadline'],
        'color' => $color,
        'url' => 'task_detail.php?id=' . $task['id'],
        'extendedProps' => ['type' => 'task']
    ];
}

// 2. Fetch Meetings
if ($isAdmin) {
    $stmtMeetings = $pdo->query("SELECT id, title, meeting_date, meeting_time FROM meetings");
} else {
    $stmtMeetings = $pdo->prepare("SELECT m.id, m.title, m.meeting_date, m.meeting_time 
                                   FROM meetings m 
                                   JOIN meeting_participants mp ON m.id = mp.meeting_id 
                                   WHERE mp.user_id = ?");
    $stmtMeetings->execute([$userId]);
}

while ($meeting = $stmtMeetings->fetch()) {
    // combine date and time
    $startDateTime = $meeting['meeting_date'] . 'T' . $meeting['meeting_time'];
    $events[] = [
        'id' => 'meeting_' . $meeting['id'],
        'title' => 'Meeting: ' . $meeting['title'],
        'start' => $startDateTime,
        'color' => '#4f46e5',
        'url' => 'meetings.php',
        'extendedProps' => ['type' => 'meeting']
    ];
}

$eventsJson = json_encode($events);
?>

<!-- FullCalendar Integration -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <h1>Calendar</h1>
</div>

<div class="glass-panel"
    style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px; height: 75vh;">
    <div id='calendar' style="height: 100%;"></div>
</div>

<style>
    /* Adjust FullCalendar colors to match the dark modern theme */
    .fc-theme-standard td,
    .fc-theme-standard th,
    .fc-theme-standard .fc-scrollgrid {
        border-color: var(--border) !important;
    }

    .fc-daygrid-day-number {
        color: var(--text-primary) !important;
        text-decoration: none !important;
    }

    .fc-col-header-cell-cushion {
        color: var(--text-primary) !important;
        text-decoration: none !important;
    }

    .fc .fc-toolbar-title {
        color: var(--text-primary);
    }

    .fc .fc-button-primary {
        background-color: var(--accent) !important;
        border-color: var(--accent) !important;
    }

    .fc .fc-button-primary:not(:disabled).fc-button-active,
    .fc .fc-button-primary:not(:disabled):active {
        background-color: #4338ca !important;
        border-color: #4338ca !important;
    }

    .fc-event {
        cursor: pointer;
        border-radius: 4px;
        padding: 2px 4px;
        font-size: 0.8rem;
        border: none;
    }

    a.fc-event {
        text-decoration: none;
        color: white !important;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var calendarEl = document.getElementById('calendar');

        var eventsData = <?php echo $eventsJson; ?>;

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: eventsData,
            selectable: true,
            dateClick: function (info) {
                document.getElementById('selectedDateText').innerText = 'Selected Date: ' + info.dateStr;
                document.getElementById('createTaskBtn').href = 'tasks.php?action=new&date=' + info.dateStr;
                document.getElementById('createMeetingBtn').href = 'meetings.php?action=new&date=' + info.dateStr;
                document.getElementById('dateClickModal').style.display = 'block';
            },
            eventClick: function (info) {
                // let the browser navigate to the url natively
            }
        });

        calendar.render();
    });
</script>

<!-- Date Click Modal -->
<div id="dateClickModal" class="modal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
    <div
        style="background: var(--bg-secondary); width: 100%; max-width: 400px; margin: 15% auto; padding: 2rem; border-radius: 12px; border: 1px solid var(--border); text-align: center;">
        <h2 style="margin-bottom: 0.5rem;">Schedule Event</h2>
        <p id="selectedDateText" style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9rem;"></p>

        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php if (hasPermission('create_tasks')): ?>
                <a href="#" id="createTaskBtn" class="btn btn-primary" style="text-decoration: none;"><i
                        class="fas fa-tasks"></i> Create Task</a>
            <?php endif; ?>

            <?php if (hasPermission('manage_meetings')): ?>
                <a href="#" id="createMeetingBtn" class="btn btn-secondary"
                    style="text-decoration: none; border: 1px solid var(--accent); color: var(--accent); background: transparent;"><i
                        class="fas fa-video"></i> Schedule Meeting</a>
            <?php endif; ?>
        </div>

        <button onclick="document.getElementById('dateClickModal').style.display='none'"
            style="margin-top: 1.5rem; background: transparent; border: none; color: var(--text-secondary); cursor: pointer; text-decoration: underline;">Cancel</button>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>