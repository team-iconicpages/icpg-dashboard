<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "View Leads";
$success = '';
$error = '';
$active_tab = $_GET['tab'] ?? 'view';

// Get users for filter (admin only) - needed for bulk assignment
$users = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
    $users = $stmt->fetchAll();
}

// Handle bulk assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_assign']) && isAdmin()) {
    $lead_ids = $_POST['lead_ids'] ?? [];
    $assign_to = intval($_POST['assign_to'] ?? 0);
    
    if (empty($lead_ids)) {
        $error = 'Please select at least one lead to assign.';
        $active_tab = 'assign';
    } elseif ($assign_to <= 0) {
        $error = 'Please select a user to assign leads to.';
        $active_tab = 'assign';
    } else {
        try {
            $pdo->beginTransaction();
            $placeholders = implode(',', array_fill(0, count($lead_ids), '?'));
            $stmt = $pdo->prepare("UPDATE leads SET assigned_to = ?, updated_at = NOW() WHERE id IN ($placeholders)");
            $params = array_merge([$assign_to], $lead_ids);
            $stmt->execute($params);
            $pdo->commit();
            $user_name = 'User';
            foreach ($users as $user) {
                if ($user['id'] == $assign_to) {
                    $user_name = $user['name'];
                    break;
                }
            }
            $success = 'Successfully assigned ' . count($lead_ids) . ' lead(s) to ' . escape($user_name) . '.';
            $active_tab = 'assign';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to assign leads: ' . $e->getMessage();
            $active_tab = 'assign';
        }
    }
}

// Get filters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$source = $_GET['source'] ?? '';
$priority = $_GET['priority'] ?? '';
$assigned_to = $_GET['assigned_to'] ?? '';

// Build query
$where = [];
$params = [];

if (!isAdmin()) {
    $where[] = "l.assigned_to = ?";
    $params[] = $_SESSION['user_id'];
} elseif (!empty($assigned_to)) {
    $where[] = "l.assigned_to = ?";
    $params[] = $assigned_to;
}

if (!empty($search)) {
    $where[] = "(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status)) {
    $where[] = "l.status = ?";
    $params[] = $status;
}

if (!empty($source)) {
    $where[] = "l.source = ?";
    $params[] = $source;
}

if (!empty($priority)) {
    $where[] = "l.priority = ?";
    $params[] = $priority;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get unique sources for filter
$stmt = $pdo->query("SELECT DISTINCT source FROM leads WHERE source IS NOT NULL ORDER BY source");
$sources = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Users already fetched above for bulk assignment

// Pagination settings
$per_page = 12; // Items per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total 
              FROM leads l 
              $where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_leads = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_leads / $per_page);

// Get leads with pagination
$sql = "SELECT l.*, u.name as assigned_name 
        FROM leads l 
        LEFT JOIN users u ON l.assigned_to = u.id 
        $where_sql
        ORDER BY l.created_at DESC
        LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

// Status colors
$status_colors = [
    'new' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
    'contacted' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
    'followup' => 'bg-purple-100 dark:bg-purple-900 text-purple-800 dark:text-purple-200',
    'converted' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
    'lost' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'
];

// Priority colors
$priority_colors = [
    'hot' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200',
    'warm' => 'bg-orange-100 dark:bg-orange-900 text-orange-800 dark:text-orange-200',
    'cold' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'
];

// Check if this is an AJAX request
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == '1';

// Handle AJAX request - return JSON
if ($is_ajax && $active_tab === 'view') {
    header('Content-Type: application/json');
    
    // Build HTML for leads cards
    ob_start();
    if (empty($leads)) {
        echo '<div class="empty-state text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">';
        echo '<div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">';
        echo '<i class="fas fa-inbox text-5xl text-gray-400 dark:text-gray-500"></i>';
        echo '</div>';
        echo '<h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No leads found</h3>';
        echo '<p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No leads match your current filters</p>';
        echo '</div>';
    } else {
        echo '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="leadsGrid">';
        foreach ($leads as $index => $lead) {
            // Lead card HTML
            echo '<div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300">';
            echo '<div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">';
            echo '<div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>';
            echo '<div class="relative z-10 flex items-start justify-between gap-3">';
            echo '<div class="flex-1 min-w-0">';
            echo '<div class="flex items-center gap-2 mb-2">';
            echo '<div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg">';
            echo '<i class="fas fa-user text-white text-sm"></i>';
            echo '</div>';
            echo '<h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">' . escape($lead['name']) . '</h3>';
            echo '</div>';
            echo '<p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">';
            echo '<i class="fas fa-calendar-alt"></i>';
            echo formatDate($lead['created_at']);
            echo '</p>';
            echo '</div>';
            echo '<div class="flex-shrink-0">';
            $status_color = $status_colors[$lead['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200';
            echo '<span class="status-badge ' . $status_color . '">' . ucfirst($lead['status']) . '</span>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
            echo '<div class="p-6 space-y-4 bg-white dark:bg-gray-800">';
            if ($lead['email']) {
                echo '<div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">';
                echo '<div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">';
                echo '<i class="fas fa-envelope text-blue-600 dark:text-blue-400"></i>';
                echo '</div>';
                echo '<span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate flex-1">' . escape($lead['email']) . '</span>';
                echo '</div>';
            }
            if ($lead['phone']) {
                echo '<div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">';
                echo '<div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">';
                echo '<i class="fas fa-phone text-green-600 dark:text-green-400"></i>';
                echo '</div>';
                echo '<span class="text-sm font-medium text-gray-700 dark:text-gray-300">' . escape($lead['phone']) . '</span>';
                echo '</div>';
            }
            $priority_color = $priority_colors[$lead['priority']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200';
            echo '<div class="flex items-center gap-3 flex-wrap pt-2">';
            echo '<div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">';
            echo '<i class="fas fa-map-marker-alt text-gray-600 dark:text-gray-400"></i>';
            echo '<span class="text-gray-700 dark:text-gray-300">' . escape($lead['source']) . '</span>';
            echo '</div>';
            echo '<span class="px-4 py-2 inline-flex items-center text-xs font-bold rounded-xl shadow-sm ' . $priority_color . '">';
            echo '<i class="fas fa-fire mr-1.5"></i>';
            echo ucfirst($lead['priority']);
            echo '</span>';
            echo '</div>';
            if (isAdmin()) {
                echo '<div class="flex items-center gap-3 p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-200 dark:border-indigo-800">';
                echo '<div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">';
                echo '<i class="fas fa-user-tag text-indigo-600 dark:text-indigo-400 text-xs"></i>';
                echo '</div>';
                echo '<div class="flex-1">';
                echo '<p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Assigned To</p>';
                echo '<p class="text-sm font-semibold text-gray-900 dark:text-white">' . escape($lead['assigned_name'] ?? 'Unassigned') . '</p>';
                echo '</div>';
                echo '</div>';
            }
            echo '</div>';
            echo '<div class="p-6 bg-gradient-to-r from-gray-50 via-gray-100 to-gray-50 dark:from-gray-750 dark:via-gray-800 dark:to-gray-750 border-t-2 border-gray-200 dark:border-gray-700">';
            echo '<div class="flex items-center gap-3">';
            echo '<a href="../pages/lead-details.php?id=' . $lead['id'] . '" class="flex-1 btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2">';
            echo '<i class="fas fa-eye"></i><span>View Details</span></a>';
            if ($lead['status'] !== 'converted' && $lead['status'] !== 'lost') {
                echo '<a href="../pages/edit-lead.php?id=' . $lead['id'] . '" class="flex-1 btn-modern bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2">';
                echo '<i class="fas fa-edit"></i><span>Edit</span></a>';
            }
            echo '</div>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }
    $leads_html = ob_get_clean();
    
    // Build pagination HTML
    ob_start();
    $query_params = $_GET;
    unset($query_params['page'], $query_params['ajax']);
    $base_url = '?' . http_build_query($query_params);
    
    if ($total_pages > 1) {
        echo '<div class="flex flex-wrap items-center justify-center gap-2 mt-8" id="paginationControls">';
        // Previous button
        if ($page > 1) {
            echo '<a href="' . $base_url . '&page=' . ($page - 1) . '" class="pagination-btn pagination-prev bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">';
            echo '<i class="fas fa-chevron-left"></i> Prev</a>';
        }
        // Page numbers
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        if ($start_page > 1) {
            echo '<a href="' . $base_url . '&page=1" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">1</a>';
            if ($start_page > 2) echo '<span class="text-gray-400">...</span>';
        }
        for ($i = $start_page; $i <= $end_page; $i++) {
            if ($i == $page) {
                echo '<span class="pagination-btn pagination-active bg-blue-600 text-white px-4 py-2 rounded-lg">' . $i . '</span>';
            } else {
                echo '<a href="' . $base_url . '&page=' . $i . '" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">' . $i . '</a>';
            }
        }
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) echo '<span class="text-gray-400">...</span>';
            echo '<a href="' . $base_url . '&page=' . $total_pages . '" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">' . $total_pages . '</a>';
        }
        // Next button
        if ($page < $total_pages) {
            echo '<a href="' . $base_url . '&page=' . ($page + 1) . '" class="pagination-btn pagination-next bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">';
            echo 'Next <i class="fas fa-chevron-right"></i></a>';
        }
        echo '</div>';
    }
    $pagination_html = ob_get_clean();
    
    echo json_encode([
        'success' => true,
        'leads_html' => $leads_html,
        'pagination_html' => $pagination_html,
        'total_leads' => $total_leads,
        'current_page' => $page,
        'total_pages' => $total_pages
    ]);
    exit;
}

include '../includes/header.php';
?>

<style>
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
}

.alert-modern {
    animation: slideIn 0.3s ease-out;
}

.input-modern {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 2px solid rgba(229, 231, 235, 0.8);
}

.input-modern:focus {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(59, 130, 246, 0.2), 0 0 0 4px rgba(59, 130, 246, 0.1);
    border-color: #3b82f6;
}

.input-modern:hover {
    border-color: rgba(59, 130, 246, 0.5);
}

.btn-modern {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    font-weight: 600;
}

.btn-modern:before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.btn-modern:hover:before {
    width: 400px;
    height: 400px;
}

.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.btn-modern:active {
    transform: translateY(0) scale(0.98);
}

.card-modern {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    animation: slideInUp 0.5s ease-out backwards;
    border: 1px solid rgba(229, 231, 235, 0.8);
    background: rgba(255, 255, 255, 0.95);
}

.dark .card-modern {
    background: rgba(31, 41, 55, 0.95);
    border-color: rgba(75, 85, 99, 0.6);
}

.card-modern:hover {
    transform: translateY(-4px) scale(1.01);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12), 0 0 0 1px rgba(59, 130, 246, 0.1);
    border-color: rgba(59, 130, 246, 0.3);
}

.checkbox-modern {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    accent-color: #3b82f6;
}

.checkbox-modern:hover {
    transform: scale(1.1);
}

.checkbox-modern:checked {
    transform: scale(1.15);
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
}

.tab-modern {
    position: relative;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 0.75rem 0.75rem 0 0;
}

.tab-modern:after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 3px;
    background: linear-gradient(90deg, #3b82f6, #2563eb);
    border-radius: 2px;
    transition: width 0.3s ease;
}

.tab-modern:hover:after {
    width: 80%;
}

.tab-modern:hover {
    background: rgba(59, 130, 246, 0.05);
}

.filter-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(249, 250, 251, 0.98) 100%);
    backdrop-filter: blur(20px);
    border: 2px solid rgba(229, 231, 235, 0.8);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
}

.dark .filter-card {
    background: linear-gradient(135deg, rgba(31, 41, 55, 0.98) 0%, rgba(17, 24, 39, 0.98) 100%);
    border-color: rgba(75, 85, 99, 0.6);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

/* Enhanced table styles */
.table-modern {
    border-collapse: separate;
    border-spacing: 0;
}

.table-modern thead th {
    background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-size: 0.75rem;
}

.dark .table-modern thead th {
    background: linear-gradient(135deg, #374151 0%, #4b5563 100%);
}

.table-modern tbody tr {
    transition: all 0.2s ease;
}

.table-modern tbody tr:hover {
    background: rgba(59, 130, 246, 0.05);
    transform: scale(1.01);
}

/* Status badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    transition: all 0.2s ease;
}

.status-badge:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Mobile filter panel transition */
@media (max-width: 767px) {
    #filtersPanel {
        max-height: 0;
        overflow: hidden;
        padding: 0;
        margin-bottom: 0;
        opacity: 0;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    #filtersPanel.show {
        max-height: 2000px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        opacity: 1;
    }
}

/* Enhanced card hover effects */
.card-modern {
    position: relative;
}

.card-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(99, 102, 241, 0.05) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    border-radius: 1.5rem;
}

.card-modern:hover::before {
    opacity: 1;
}

/* Better input focus states */
.input-modern:focus {
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15), 0 0 0 4px rgba(59, 130, 246, 0.1);
}

@media (min-width: 768px) {
    #filtersPanel {
        display: block !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 1.5rem !important;
        margin-bottom: 1.5rem !important;
        opacity: 1 !important;
    }
}

/* Loading animation */
@keyframes shimmer {
    0% {
        background-position: -1000px 0;
    }
    100% {
        background-position: 1000px 0;
    }
}

.loading-shimmer {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 1000px 100%;
    animation: shimmer 2s infinite;
}

.dark .loading-shimmer {
    background: linear-gradient(90deg, #374151 25%, #4b5563 50%, #374151 75%);
    background-size: 1000px 100%;
}

/* Card header gradient */
.card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(99, 102, 241, 0.1) 100%);
    border-bottom: 2px solid rgba(59, 130, 246, 0.1);
}

.dark .card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(99, 102, 241, 0.15) 100%);
    border-bottom-color: rgba(59, 130, 246, 0.2);
}

/* Empty state */
.empty-state {
    animation: fadeIn 0.5s ease-out;
}

/* Action bar */
.action-bar {
    background: linear-gradient(135deg, rgba(249, 250, 251, 0.95) 0%, rgba(243, 244, 246, 0.95) 100%);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(229, 231, 235, 0.8);
}

.dark .action-bar {
    background: linear-gradient(135deg, rgba(31, 41, 55, 0.95) 0%, rgba(17, 24, 39, 0.95) 100%);
    border-color: rgba(75, 85, 99, 0.6);
}

/* Pagination styles */
.pagination-btn {
    transition: all 0.3s ease;
    cursor: pointer;
    user-select: none;
}

.pagination-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.pagination-active {
    font-weight: 700;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

#leadsContainer {
    transition: opacity 0.3s ease;
}
</style>

<div class="space-y-6">
    <!-- Header Card -->
    <div class="bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 dark:from-blue-800 dark:via-blue-900 dark:to-indigo-900 shadow-2xl rounded-3xl p-8 md:p-10 relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full -ml-24 -mb-24"></div>
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="flex items-center gap-4">
                <div class="bg-white/20 backdrop-blur-sm p-4 rounded-2xl">
                    <i class="fas fa-users text-white text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-white mb-2 drop-shadow-lg">Manage Leads</h2>
                    <p class="text-blue-100 text-sm md:text-base">View, filter, and assign leads to your team</p>
                </div>
            </div>
            <a href="../pages/add-lead.php" class="btn-modern bg-white hover:bg-gray-50 text-blue-600 px-6 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Add New Lead</span>
            </a>
        </div>
    </div>
    
    <div class="bg-gray-900 shadow-2xl rounded-3xl overflow-hidden border border-gray-700/50">
        <!-- Tabs (Admin only) -->
        <?php if (isAdmin()): ?>
        <div class="border-b border-gray-700 bg-gray-900">
            <nav class="flex space-x-2 px-6">
                <a href="?tab=view<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status) ? '&status=' . urlencode($status) : ''; ?><?php echo !empty($source) ? '&source=' . urlencode($source) : ''; ?><?php echo !empty($priority) ? '&priority=' . urlencode($priority) : ''; ?><?php echo !empty($assigned_to) ? '&assigned_to=' . urlencode($assigned_to) : ''; ?>" 
                   class="tab-modern <?php echo $active_tab === 'view' ? 'border-blue-500 text-blue-400 bg-gray-800 shadow-sm' : 'border-transparent text-gray-400 hover:text-gray-300'; ?> whitespace-nowrap py-4 px-6 border-b-3 font-bold text-sm inline-flex items-center gap-2 rounded-t-xl">
                    <i class="fas fa-list text-base"></i>
                    <span>View Leads</span>
                </a>
                <a href="?tab=assign" 
                   class="tab-modern <?php echo $active_tab === 'assign' ? 'border-blue-500 text-blue-400 bg-gray-800 shadow-sm' : 'border-transparent text-gray-400 hover:text-gray-300'; ?> whitespace-nowrap py-4 px-6 border-b-3 font-bold text-sm inline-flex items-center gap-2 rounded-t-xl">
                    <i class="fas fa-user-check text-base"></i>
                    <span>Assign Leads</span>
                </a>
            </nav>
        </div>
        <?php endif; ?>
        
        <div class="p-6 md:p-8 bg-gray-900">
            <?php if ($success): ?>
            <div class="alert-modern bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 border-l-4 border-green-500 text-green-700 dark:text-green-300 px-6 py-4 rounded-xl mb-6 shadow-md" role="alert">
                <div class="flex items-center gap-3">
                    <i class="fas fa-check-circle text-2xl"></i>
                    <span class="font-medium"><?php echo escape($success); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert-modern bg-gradient-to-r from-red-50 to-pink-50 dark:from-red-900/20 dark:to-pink-900/20 border-l-4 border-red-500 text-red-700 dark:text-red-300 px-6 py-4 rounded-xl mb-6 shadow-md" role="alert">
                <div class="flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-2xl"></i>
                    <span class="font-medium"><?php echo escape($error); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($active_tab === 'assign' && isAdmin()): ?>
            <!-- Assign Leads Tab -->
            <div class="space-y-6">
                <div class="card-modern bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-200 dark:border-blue-800 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="bg-blue-500 text-white p-3 rounded-xl">
                            <i class="fas fa-info-circle text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-blue-900 dark:text-blue-300 text-lg mb-2">Bulk Lead Assignment</h3>
                            <p class="text-sm text-blue-700 dark:text-blue-200">Select multiple leads from the list below and assign them to a team member. You can select all leads or choose specific ones based on your criteria.</p>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="" id="assignForm" class="space-y-6">
                    <input type="hidden" name="bulk_assign" value="1">
                    
                    <!-- Assignment Selection Card -->
                    <div class="card-modern bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-750 dark:to-gray-800 rounded-2xl p-6 shadow-md border border-gray-200 dark:border-gray-700">
                        <label for="assign_to" class="flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white mb-4">
                            <i class="fas fa-user-circle text-blue-600 dark:text-blue-400"></i>
                            Assign Selected Leads To
                            <span class="text-red-500">*</span>
                        </label>
                        <select id="assign_to" name="assign_to" required 
                                class="input-modern w-full px-4 py-3 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20 transition-all">
                            <option value="">Choose a team member...</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo escape($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Action Bar -->
                    <div class="action-bar flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 p-5 rounded-2xl shadow-lg">
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" onclick="selectAll()" class="btn-modern bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-md inline-flex items-center gap-2">
                                <i class="fas fa-check-double"></i>
                                <span>Select All</span>
                            </button>
                            <button type="button" onclick="deselectAll()" class="btn-modern bg-gray-500 hover:bg-gray-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-md inline-flex items-center gap-2">
                                <i class="fas fa-times"></i>
                                <span>Clear Selection</span>
                            </button>
                            <div id="selectedCount" class="bg-white dark:bg-gray-700 px-5 py-3 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-300 shadow-lg border-2 border-blue-200 dark:border-blue-800 transition-all">
                                <span class="text-blue-600 dark:text-blue-400">0</span> selected
                            </div>
                        </div>
                        <button type="submit" class="btn-modern bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-6 py-2.5 rounded-xl text-sm font-bold shadow-lg inline-flex items-center gap-2 justify-center">
                            <i class="fas fa-user-check"></i>
                            <span>Assign Selected Leads</span>
                        </button>
                    </div>
                    
                    <!-- Leads Table with Checkboxes -->
                    <div class="overflow-hidden rounded-3xl border-2 border-gray-200 dark:border-gray-700 shadow-2xl">
                        <div class="overflow-x-auto">
                            <table class="table-modern min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gradient-to-r from-gray-100 via-gray-150 to-gray-200 dark:from-gray-700 dark:via-gray-750 dark:to-gray-800">
                                <tr>
                                    <th class="px-6 py-4 text-left">
                                        <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll(this)" class="checkbox-modern w-5 h-5 rounded-lg border-2 border-gray-400 text-blue-600 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 cursor-pointer">
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Contact</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Source</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Priority</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Currently Assigned</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Created</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <?php if (empty($leads)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center">
                                        <i class="fas fa-inbox text-5xl text-gray-300 dark:text-gray-600 mb-4"></i>
                                        <p class="text-gray-500 dark:text-gray-400 font-medium">No leads found</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($leads as $lead): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                                    <td class="px-6 py-4">
                                        <input type="checkbox" name="lead_ids[]" value="<?php echo $lead['id']; ?>" class="lead-checkbox checkbox-modern w-5 h-5 rounded-lg border-2 border-gray-400 text-blue-600 focus:ring-2 focus:ring-blue-500 cursor-pointer" onchange="updateSelectedCount()">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo escape($lead['name']); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="space-y-1">
                                            <?php if ($lead['email']): ?>
                                            <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                                <i class="fas fa-envelope text-gray-400"></i>
                                                <?php echo escape($lead['email']); ?>
                                            </div>
                                            <?php endif; ?>
                                            <?php if ($lead['phone']): ?>
                                            <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                                <i class="fas fa-phone text-gray-400"></i>
                                                <?php echo escape($lead['phone']); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                        <?php echo escape($lead['source']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="status-badge <?php echo $status_colors[$lead['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                            <?php echo ucfirst($lead['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="status-badge <?php echo $priority_colors[$lead['priority']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                            <?php echo ucfirst($lead['priority']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                        <?php echo escape($lead['assigned_name'] ?? 'Unassigned'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        <?php echo formatDate($lead['created_at']); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <!-- View Leads Tab -->
            
            <!-- Mobile Filter Button (Mobile Only) -->
            <div class="md:hidden mb-6">
                <button onclick="toggleFilters()" class="w-full btn-modern bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white px-6 py-4 rounded-2xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center justify-center gap-3 transform hover:scale-[1.02] transition-all">
                    <i class="fas fa-filter text-lg"></i>
                    <span class="font-semibold">Filters</span>
                    <i class="fas fa-chevron-down ml-auto transition-transform duration-300" id="filterChevron"></i>
                </button>
            </div>
            
            <!-- Filters -->
            <div id="filtersPanel" class="filter-card rounded-3xl shadow-2xl mb-8 p-6 md:p-8">
                <div class="mb-6 pb-4 border-b-2 border-gray-200 dark:border-gray-700">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fas fa-filter text-blue-600 dark:text-blue-400"></i>
                        <span>Filter Leads</span>
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Refine your search to find specific leads</p>
                </div>
                <form method="GET" action="" class="space-y-6" id="filterForm">
                    <input type="hidden" name="tab" value="view">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-5">
                        <div class="xl:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-search mr-1"></i> Search
                            </label>
                            <input type="text" name="search" value="<?php echo escape($search); ?>" placeholder="Name, Email, or Phone..." 
                                   class="input-modern w-full px-4 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-flag mr-1"></i> Status
                            </label>
                            <select name="status" class="input-modern w-full px-4 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20">
                                <option value="">All Status</option>
                                <option value="new" <?php echo $status === 'new' ? 'selected' : ''; ?>>New</option>
                                <option value="contacted" <?php echo $status === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                                <option value="followup" <?php echo $status === 'followup' ? 'selected' : ''; ?>>Follow-up</option>
                                <option value="converted" <?php echo $status === 'converted' ? 'selected' : ''; ?>>Converted</option>
                                <option value="lost" <?php echo $status === 'lost' ? 'selected' : ''; ?>>Lost</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-map-marker-alt mr-1"></i> Source
                            </label>
                            <select name="source" class="input-modern w-full px-4 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20">
                                <option value="">All Sources</option>
                                <?php foreach ($sources as $src): ?>
                                <option value="<?php echo escape($src); ?>" <?php echo $source === $src ? 'selected' : ''; ?>>
                                    <?php echo escape($src); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-fire mr-1"></i> Priority
                            </label>
                            <select name="priority" class="input-modern w-full px-4 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20">
                                <option value="">All Priorities</option>
                                <option value="hot" <?php echo $priority === 'hot' ? 'selected' : ''; ?>>Hot</option>
                                <option value="warm" <?php echo $priority === 'warm' ? 'selected' : ''; ?>>Warm</option>
                                <option value="cold" <?php echo $priority === 'cold' ? 'selected' : ''; ?>>Cold</option>
                            </select>
                        </div>
                        <?php if (isAdmin()): ?>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-user mr-1"></i> Assigned To
                            </label>
                            <select name="assigned_to" class="input-modern w-full px-4 py-2.5 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $assigned_to == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo escape($user['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                        <button type="submit" class="btn-modern bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white px-8 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-filter text-base"></i>
                            <span>Apply Filters</span>
                        </button>
                        <a href="../pages/view-leads.php" class="btn-modern bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white px-8 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-redo text-base"></i>
                            <span>Clear Filters</span>
                        </a>
                        <?php if (!empty($search) || !empty($status) || !empty($source) || !empty($priority) || !empty($assigned_to)): ?>
                        <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                            <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                            <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Filters Active</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Leads Cards -->
            <?php if (empty($leads)): ?>
            <div class="empty-state text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">
                <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">
                    <i class="fas fa-inbox text-5xl text-gray-400 dark:text-gray-500"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No leads found</h3>
                <p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No leads match your current filters</p>
                <p class="text-sm text-gray-400 dark:text-gray-500 mb-8">Try adjusting your search criteria or add a new lead</p>
                <a href="../pages/add-lead.php" class="btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-8 py-4 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                    <i class="fas fa-plus-circle text-lg"></i>
                    <span>Add New Lead</span>
                </a>
            </div>
            <?php else: ?>
            <div class="mb-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                        <i class="fas fa-list text-blue-600 dark:text-blue-400 mr-2"></i>
                        All Leads
                    </h3>
                    <span class="px-4 py-1.5 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-full text-sm font-bold">
                        <?php echo $total_leads; ?> <?php echo $total_leads === 1 ? 'Lead' : 'Leads'; ?>
                        <?php if ($total_pages > 1): ?>
                            (Page <?php echo $page; ?> of <?php echo $total_pages; ?>)
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <div id="leadsContainer">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="leadsGrid">
                <?php foreach ($leads as $index => $lead): ?>
                <div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                    <!-- Card Header -->
                    <div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>
                        <div class="relative z-10 flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg">
                                        <i class="fas fa-user text-white text-sm"></i>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">
                                        <?php echo escape($lead['name']); ?>
                                    </h3>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo formatDate($lead['created_at']); ?>
                                </p>
                            </div>
                            <div class="flex-shrink-0">
                                <span class="status-badge <?php echo $status_colors[$lead['status']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                    <?php echo ucfirst($lead['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Body -->
                    <div class="p-6 space-y-4 bg-white dark:bg-gray-800">
                        <!-- Contact Info -->
                        <div class="space-y-3">
                            <?php if ($lead['email']): ?>
                            <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                    <i class="fas fa-envelope text-blue-600 dark:text-blue-400"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate flex-1"><?php echo escape($lead['email']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($lead['phone']): ?>
                            <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                                    <i class="fas fa-phone text-green-600 dark:text-green-400"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300"><?php echo escape($lead['phone']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Source & Priority -->
                        <div class="flex items-center gap-3 flex-wrap pt-2">
                            <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                                <i class="fas fa-map-marker-alt text-gray-600 dark:text-gray-400"></i>
                                <span class="text-gray-700 dark:text-gray-300"><?php echo escape($lead['source']); ?></span>
                            </div>
                            <span class="px-4 py-2 inline-flex items-center text-xs font-bold rounded-xl shadow-sm <?php echo $priority_colors[$lead['priority']] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200'; ?>">
                                <i class="fas fa-fire mr-1.5"></i>
                                <?php echo ucfirst($lead['priority']); ?>
                            </span>
                        </div>
                        
                        <!-- Assigned To (Admin only) -->
                        <?php if (isAdmin()): ?>
                        <div class="flex items-center gap-3 p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-200 dark:border-indigo-800">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                                <i class="fas fa-user-tag text-indigo-600 dark:text-indigo-400 text-xs"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-0.5">Assigned To</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo escape($lead['assigned_name'] ?? 'Unassigned'); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Card Footer -->
                    <div class="p-6 bg-gradient-to-r from-gray-50 via-gray-100 to-gray-50 dark:from-gray-750 dark:via-gray-800 dark:to-gray-750 border-t-2 border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <a href="../pages/lead-details.php?id=<?php echo $lead['id']; ?>" 
                               class="flex-1 btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                                <i class="fas fa-eye"></i>
                                <span>View Details</span>
                            </a>
                            <?php if ($lead['status'] !== 'converted' && $lead['status'] !== 'lost'): ?>
                            <a href="../pages/edit-lead.php?id=<?php echo $lead['id']; ?>" 
                               class="flex-1 btn-modern bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                                <i class="fas fa-edit"></i>
                                <span>Edit</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination Controls -->
            <?php if ($total_pages > 1): ?>
            <?php
            $query_params = $_GET;
            unset($query_params['page']);
            $base_url = '?' . http_build_query($query_params);
            ?>
            <div class="flex flex-wrap items-center justify-center gap-2 mt-8" id="paginationControls">
                <?php if ($page > 1): ?>
                <a href="<?php echo $base_url . '&page=' . ($page - 1); ?>" class="pagination-btn pagination-prev bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">
                    <i class="fas fa-chevron-left"></i> Prev
                </a>
                <?php endif; ?>
                
                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($start_page > 1): ?>
                    <a href="<?php echo $base_url . '&page=1'; ?>" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">1</a>
                    <?php if ($start_page > 2): ?>
                        <span class="text-gray-400">...</span>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="pagination-btn pagination-active bg-blue-600 text-white px-4 py-2 rounded-lg"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo $base_url . '&page=' . $i; ?>" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($end_page < $total_pages): ?>
                    <?php if ($end_page < $total_pages - 1): ?>
                        <span class="text-gray-400">...</span>
                    <?php endif; ?>
                    <a href="<?php echo $base_url . '&page=' . $total_pages; ?>" class="pagination-btn pagination-number bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all"><?php echo $total_pages; ?></a>
                <?php endif; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="<?php echo $base_url . '&page=' . ($page + 1); ?>" class="pagination-btn pagination-next bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-all">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function selectAll() {
    document.querySelectorAll('.lead-checkbox').forEach(cb => cb.checked = true);
    document.getElementById('selectAllCheckbox').checked = true;
    updateSelectedCount();
}

function deselectAll() {
    document.querySelectorAll('.lead-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAllCheckbox').checked = false;
    updateSelectedCount();
}

function toggleAll(checkbox) {
    document.querySelectorAll('.lead-checkbox').forEach(cb => cb.checked = checkbox.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const checked = document.querySelectorAll('.lead-checkbox:checked').length;
    const countElement = document.getElementById('selectedCount');
    countElement.textContent = checked + ' selected';
    
    // Add pulse animation when selection changes
    countElement.classList.add('scale-110');
    setTimeout(() => countElement.classList.remove('scale-110'), 200);
    
    // Update select all checkbox state
    const total = document.querySelectorAll('.lead-checkbox').length;
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = checked === total && total > 0;
        selectAllCheckbox.indeterminate = checked > 0 && checked < total;
    }
}

// Update count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateSelectedCount();
});

// Form validation with modern confirmation
document.getElementById('assignForm')?.addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('.lead-checkbox:checked').length;
    const assignTo = document.getElementById('assign_to').value;
    
    if (checked === 0) {
        e.preventDefault();
        alert('⚠️ Please select at least one lead to assign.');
        return false;
    }
    
    if (!assignTo) {
        e.preventDefault();
        alert('⚠️ Please select a user to assign leads to.');
        return false;
    }
    
    const userName = document.getElementById('assign_to').selectedOptions[0].text;
    return confirm(`✓ Assign ${checked} lead(s) to ${userName}?\n\nThis action will update the assignment for all selected leads.`);
});

// Toggle filters on mobile
function toggleFilters() {
    const filtersPanel = document.getElementById('filtersPanel');
    const chevron = document.getElementById('filterChevron');
    
    if (filtersPanel && chevron) {
        filtersPanel.classList.toggle('show');
        chevron.classList.toggle('rotate-180');
    }
}

// Add transition classes
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card-modern');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.3s ease';
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 50);
        }, index * 50);
    });
    
    // Function to re-attach pagination listeners after AJAX update
    function attachPaginationListeners() {
        const paginationControls = document.getElementById('paginationControls');
        if (paginationControls) {
            const paginationLinks = paginationControls.querySelectorAll('a.pagination-btn');
            paginationLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    const page = url.searchParams.get('page') || '1';
                    
                    url.searchParams.set('ajax', '1');
                    const ajaxUrl = url.toString();
                    
                    const leadsContainer = document.getElementById('leadsContainer');
                    if (leadsContainer) {
                        leadsContainer.style.opacity = '0.5';
                        leadsContainer.style.pointerEvents = 'none';
                    }
                    
                    fetch(ajaxUrl)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const leadsGrid = document.getElementById('leadsGrid');
                                if (leadsGrid && data.leads_html) {
                                    leadsGrid.outerHTML = data.leads_html;
                                }
                                
                                if (data.pagination_html) {
                                    paginationControls.outerHTML = data.pagination_html;
                                    attachPaginationListeners();
                                }
                                
                                const pageInfo = document.querySelector('.mb-4 .px-4');
                                if (pageInfo && data.total_pages > 1) {
                                    const totalText = data.total_leads === 1 ? 'Lead' : 'Leads';
                                    pageInfo.innerHTML = data.total_leads + ' ' + totalText + ' (Page ' + data.current_page + ' of ' + data.total_pages + ')';
                                }
                                
                                window.history.pushState({page: page}, '', url.pathname + url.search.replace('&ajax=1', ''));
                                window.scrollTo({top: 0, behavior: 'smooth'});
                                
                                setTimeout(() => {
                                    const newCards = document.querySelectorAll('.card-modern');
                                    newCards.forEach((card, index) => {
                                        card.style.opacity = '0';
                                        card.style.transform = 'translateY(20px)';
                                        setTimeout(() => {
                                            card.style.transition = 'all 0.3s ease';
                                            card.style.opacity = '1';
                                            card.style.transform = 'translateY(0)';
                                        }, index * 50);
                                    });
                                }, 100);
                            }
                        })
                        .catch(error => {
                            console.error('Error loading page:', error);
                            window.location.href = url.pathname + url.search.replace('&ajax=1', '');
                        })
                        .finally(() => {
                            if (leadsContainer) {
                                leadsContainer.style.opacity = '1';
                                leadsContainer.style.pointerEvents = 'auto';
                            }
                        });
                });
            });
        }
    }
    
    // AJAX Pagination - Initialize
    const paginationControls = document.getElementById('paginationControls');
    if (paginationControls) {
        attachPaginationListeners();
    }
    
    // Handle browser back/forward buttons
    window.addEventListener('popstate', function(e) {
        const url = new URL(window.location);
        const page = url.searchParams.get('page') || '1';
        url.searchParams.set('ajax', '1');
        
        fetch(url.toString())
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const leadsGrid = document.getElementById('leadsGrid');
                    if (leadsGrid && data.leads_html) {
                        leadsGrid.outerHTML = data.leads_html;
                    }
                    
                    const paginationControls = document.getElementById('paginationControls');
                    if (paginationControls && data.pagination_html) {
                        paginationControls.outerHTML = data.pagination_html;
                        attachPaginationListeners();
                    }
                    
                    const pageInfo = document.querySelector('.mb-4 .px-4');
                    if (pageInfo && data.total_pages > 1) {
                        const totalText = data.total_leads === 1 ? 'Lead' : 'Leads';
                        pageInfo.innerHTML = data.total_leads + ' ' + totalText + ' (Page ' + data.current_page + ' of ' + data.total_pages + ')';
                    }
                }
            });
    });
});
</script>

<?php include '../includes/footer.php'; ?>