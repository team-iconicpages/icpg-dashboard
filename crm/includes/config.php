<?php
/**
 * Configuration file for Agency CRM - Expense Tracking Module
 */

// Base URL for the application (without trailing slash)
// Auto-detect from document root and config file location
if (!defined('BASE_URL')) {
    // Get the directory where includes/config.php is located
    // This file is in /CRM/includes/, so dirname(dirname(__FILE__)) gives /CRM
    $project_root = dirname(dirname(__FILE__));
    $project_root = str_replace('\\', '/', $project_root);
    
    // Get document root (normalize path separators)
    $doc_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $doc_root = str_replace('\\', '/', $doc_root);
    $doc_root = rtrim($doc_root, '/');
    
    // Find the relative path from document root to project root
    if ($project_root && $doc_root && strpos($project_root, $doc_root) === 0) {
        // Project root is inside document root
        $base_url = substr($project_root, strlen($doc_root));
        $base_url = str_replace('\\', '/', $base_url);
        $base_url = trim($base_url, '/');
        // Add leading slash if not empty
        if ($base_url !== '') {
            $base_url = '/' . $base_url;
        }
    } else {
        // Fallback: try to extract from REQUEST_URI or SCRIPT_NAME
        $request_uri = $_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? '';
        if (preg_match('#^/([^/]+)/#', $request_uri, $matches)) {
            // Check if this subdirectory contains includes/config.php
            $potential_base = '/' . $matches[1];
            $test_path = $doc_root . $potential_base . '/includes/config.php';
            if (file_exists($test_path)) {
                $base_url = $potential_base;
            } else {
                $base_url = '';
            }
        } else {
            $base_url = '';
        }
    }
    
    define('BASE_URL', $base_url);
}

// Base path for file includes (relative)
// Change this based on your directory structure
define('BASE_PATH', dirname(dirname(__FILE__)));

// Upload directory path
define('UPLOAD_DIR', BASE_PATH . '/assets/uploads/invoices');

// Upload URL (for accessing uploaded files)
define('UPLOAD_URL', BASE_URL . '/assets/uploads/invoices');

// Client documents directory
define('CLIENT_DOCS_DIR', BASE_PATH . '/assets/uploads/client-documents');
define('CLIENT_DOCS_URL', BASE_URL . '/assets/uploads/client-documents');

// Task files directory
define('TASK_FILES_DIR', BASE_PATH . '/assets/uploads/task-files');
define('TASK_FILES_URL', BASE_URL . '/assets/uploads/task-files');

// Helper function to get base URL
function base_url($path = '') {
    return BASE_URL . ($path ? '/' . ltrim($path, '/') : '');
}

// Helper function to get asset URL
function asset_url($path) {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

// Helper function to get upload URL
function upload_url($filename) {
    return UPLOAD_URL . '/' . $filename;
}

// Helper function to determine relative path (for pages in subdirectories)
function get_base_path() {
    return (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
}
?>
