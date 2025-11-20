<?php
// Load configuration
require_once __DIR__ . '/config.php';

session_start();

// Database configuration
// Auto-detect environment based on hostname
$is_production = (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'iconicpages.com') !== false);

if ($is_production) {
    // Production database configuration
    $dsn = "mysql:host=localhost;dbname=u345348146_icpgcrm;charset=utf8";
    $username = "u345348146_icpgcrm";
    $password = "ICPGadmin1100@";
} else {
    // Local development database configuration
    $dsn = "mysql:host=localhost;dbname=agency_crm;charset=utf8";
    $username = "root";
    $password = "";
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Helper function to check if user is employee
function isEmployee() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'employee';
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        $login_url = BASE_URL . '/login.php';
        header("Location: $login_url");
        exit();
    }
}

// Redirect to login if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        $index_url = BASE_URL . '/index.php';
        header("Location: $index_url");
        exit();
    }
}

// Escape output for XSS prevention
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Format currency
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

// Format date
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

// Generate invoice number
function generateInvoiceNumber($pdo) {
    $year = date('Y');
    $month = date('m');
    
    $in_transaction = $pdo->inTransaction();
    
    try {
        if (!$in_transaction) {
            $pdo->beginTransaction();
        }
        
        // Try to get or create sequence for current year/month
        $stmt = $pdo->prepare("SELECT sequence FROM invoice_sequences WHERE year = ? AND month = ? FOR UPDATE");
        $stmt->execute([$year, $month]);
        $seq = $stmt->fetch();
        
        if ($seq) {
            $new_seq = $seq['sequence'] + 1;
            $stmt = $pdo->prepare("UPDATE invoice_sequences SET sequence = ? WHERE year = ? AND month = ?");
            $stmt->execute([$new_seq, $year, $month]);
        } else {
            $new_seq = 1;
            $stmt = $pdo->prepare("INSERT INTO invoice_sequences (year, month, sequence) VALUES (?, ?, ?)");
            $stmt->execute([$year, $month, $new_seq]);
        }
        
        if (!$in_transaction) {
            $pdo->commit();
        }
        
        // Format: ICPG/YYYY/MM/seq
        return sprintf('ICPG/%d/%02d/%04d', $year, $month, $new_seq);
    } catch (PDOException $e) {
        if (!$in_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Log invoice audit
function logInvoiceAudit($pdo, $invoice_id, $action, $remarks = null, $user_id = null) {
    try {
        if ($user_id === null) {
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1; // Default to system user
        }
        
        // Check if invoice_audit table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'invoice_audit'");
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare("INSERT INTO invoice_audit (invoice_id, action, performed_by, remarks) VALUES (?, ?, ?, ?)");
            $stmt->execute([$invoice_id, $action, $user_id, $remarks]);
        }
    } catch (PDOException $e) {
        // Silently fail audit logging - don't break invoice creation
        error_log("Failed to log invoice audit: " . $e->getMessage());
    }
}
?>
