<?php
require_once '../../includes/db.php';
require_once '../../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

if (isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Admins cannot use attendance system']);
    exit();
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

try {
    // Check if attendance_logs table exists, create if not
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        date DATE NOT NULL,
        clock_in DATETIME,
        break_start DATETIME,
        break_end DATETIME,
        clock_out DATETIME,
        total_hours DECIMAL(5,2),
        late_mark TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_date (user_id, date),
        INDEX idx_user_id (user_id),
        INDEX idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Get today's attendance
    $stmt = $pdo->prepare("SELECT * FROM attendance_logs WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $today]);
    $attendance = $stmt->fetch();
    
    if ($action === 'clock_in') {
        if ($attendance && $attendance['clock_in']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Already clocked in today']);
            exit();
        }
        
        $clock_in_time = date('Y-m-d H:i:s');
        
        if ($attendance) {
            $stmt = $pdo->prepare("UPDATE attendance_logs SET clock_in = ?, updated_at = NOW() WHERE user_id = ? AND date = ?");
            $stmt->execute([$clock_in_time, $user_id, $today]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (user_id, date, clock_in) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $today, $clock_in_time]);
        }
        
        // Redirect to dashboard
        header("Location: " . BASE_URL . "/pages/employee-dashboard.php");
        exit();
        
    } elseif ($action === 'break_start') {
        if (!$attendance || !$attendance['clock_in']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Must clock in first']);
            exit();
        }
        
        if ($attendance['break_start'] && !$attendance['break_end']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Break already started']);
            exit();
        }
        
        $break_start = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("UPDATE attendance_logs SET break_start = ?, updated_at = NOW() WHERE user_id = ? AND date = ?");
        $stmt->execute([$break_start, $user_id, $today]);
        
        // Redirect to dashboard
        header("Location: " . BASE_URL . "/pages/employee-dashboard.php");
        exit();
        
    } elseif ($action === 'break_end') {
        if (!$attendance || !$attendance['break_start']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Break not started']);
            exit();
        }
        
        if ($attendance['break_end']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Break already ended']);
            exit();
        }
        
        $break_end = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("UPDATE attendance_logs SET break_end = ?, updated_at = NOW() WHERE user_id = ? AND date = ?");
        $stmt->execute([$break_end, $user_id, $today]);
        
        // Redirect to dashboard
        header("Location: " . BASE_URL . "/pages/employee-dashboard.php");
        exit();
        
    } elseif ($action === 'clock_out') {
        if (!$attendance || !$attendance['clock_in']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Must clock in first']);
            exit();
        }
        
        if ($attendance['clock_out']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Already clocked out']);
            exit();
        }
        
        $clock_out = date('Y-m-d H:i:s');
        
        // Calculate total hours
        $clock_in = strtotime($attendance['clock_in']);
        $break_duration = 0;
        if ($attendance['break_start'] && $attendance['break_end']) {
            $break_duration = strtotime($attendance['break_end']) - strtotime($attendance['break_start']);
        }
        $total_seconds = strtotime($clock_out) - $clock_in - $break_duration;
        $total_hours = round($total_seconds / 3600, 2);
        
        $stmt = $pdo->prepare("UPDATE attendance_logs SET clock_out = ?, total_hours = ?, updated_at = NOW() WHERE user_id = ? AND date = ?");
        $stmt->execute([$clock_out, $total_hours, $user_id, $today]);
        
        // Redirect to dashboard
        header("Location: " . BASE_URL . "/pages/employee-dashboard.php");
        exit();
        
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

