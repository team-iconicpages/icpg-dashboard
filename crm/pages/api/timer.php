<?php
require_once '../../includes/db.php';
require_once '../../includes/config.php';

header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$action = $_GET['action'] ?? '';
$task_id = intval($_GET['task_id'] ?? 0);

if (empty($action) || $task_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters: action=' . $action . ', task_id=' . $task_id]);
    exit();
}

try {
    // Verify task exists and user has permission
    $stmt = $pdo->prepare("SELECT id, assigned_to FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        echo json_encode(['success' => false, 'error' => 'Task not found']);
        exit();
    }
    
    // Check if user is assigned to this task (for employees) or is admin
    if (!isAdmin() && $task['assigned_to'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        exit();
    }
    
    if ($action === 'start') {
        // Check if there's already an active timer for this task and user
        $stmt = $pdo->prepare("SELECT id FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Timer already running']);
            exit();
        }
        
        // Start new timer
        $stmt = $pdo->prepare("INSERT INTO task_timer (task_id, user_id, start_time) VALUES (?, ?, NOW())");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        
        // Update task status to in_progress if it's pending
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'in_progress', updated_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->execute([$task_id]);
        
        echo json_encode(['success' => true, 'message' => 'Timer started successfully']);
        
    } elseif ($action === 'pause') {
        // Find active timer
        $stmt = $pdo->prepare("SELECT id, start_time FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        $timer = $stmt->fetch();
        
        if (!$timer) {
            echo json_encode(['success' => false, 'error' => 'No active timer found']);
            exit();
        }
        
        // Calculate duration up to now
        $end_time = date('Y-m-d H:i:s');
        $start_time = strtotime($timer['start_time']);
        $end_timestamp = strtotime($end_time);
        
        // Only calculate if times are valid
        if ($start_time > 0 && $start_time <= $end_timestamp) {
            $elapsed_seconds = $end_timestamp - $start_time;
        } else {
            $elapsed_seconds = 0;
        }
        
        // Get existing total_seconds (if any from previous pauses) - only positive
        $stmt = $pdo->prepare("SELECT COALESCE(total_seconds, 0) as existing FROM task_timer WHERE id = ?");
        $stmt->execute([$timer['id']]);
        $existing = max(0, intval($stmt->fetchColumn()));
        
        // Update timer with elapsed time and pause it - ensure non-negative
        $total_seconds = max(0, $existing + max(0, $elapsed_seconds));
        $stmt = $pdo->prepare("UPDATE task_timer SET end_time = ?, total_seconds = ? WHERE id = ?");
        $stmt->execute([$end_time, $total_seconds, $timer['id']]);
        
        echo json_encode(['success' => true, 'seconds' => $total_seconds, 'message' => 'Timer paused']);
        
    } elseif ($action === 'stop') {
        // Find active timer
        $stmt = $pdo->prepare("SELECT id, start_time FROM task_timer WHERE task_id = ? AND user_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
        $timer = $stmt->fetch();
        
        if (!$timer) {
            echo json_encode(['success' => false, 'error' => 'No active timer found']);
            exit();
        }
        
        // Calculate duration
        $end_time = date('Y-m-d H:i:s');
        $start_time = strtotime($timer['start_time']);
        $end_timestamp = strtotime($end_time);
        
        // Only calculate if times are valid
        if ($start_time > 0 && $start_time <= $end_timestamp) {
            $elapsed_seconds = $end_timestamp - $start_time;
        } else {
            $elapsed_seconds = 0;
        }
        
        // Get existing total_seconds (if any from previous pauses) - only positive
        $stmt = $pdo->prepare("SELECT COALESCE(total_seconds, 0) as existing FROM task_timer WHERE id = ?");
        $stmt->execute([$timer['id']]);
        $existing = max(0, intval($stmt->fetchColumn()));
        
        // Final total seconds - ensure non-negative
        $total_seconds = max(0, $existing + max(0, $elapsed_seconds));
        
        // Update timer
        $stmt = $pdo->prepare("UPDATE task_timer SET end_time = ?, total_seconds = ? WHERE id = ?");
        $stmt->execute([$end_time, $total_seconds, $timer['id']]);
        
        echo json_encode(['success' => true, 'seconds' => $total_seconds]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

