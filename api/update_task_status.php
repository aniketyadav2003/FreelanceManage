<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['taskId']) && isset($data['status'])) {
    $taskId = $data['taskId'];
    $status = $data['status'];
    $userId = $_SESSION['user_id'];

    // Check if user has permission to update this task
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$taskId]);
    $task = $stmt->fetch();

    if (!$task) {
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        exit;
    }

    if (!isAdmin() && $task['assigned_to'] != $userId && $task['created_by'] != $userId) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $updateStmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
    if ($updateStmt->execute([$status, $taskId])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
}
