<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Add Lead";
$success = '';
$error = '';
$import_results = null;
$active_tab = $_GET['tab'] ?? 'single';

// Get users for assignment (admin can assign to anyone, employees can only assign to themselves)
$users = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
    $users = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $users = $stmt->fetchAll();
}

// Lead sources
$lead_sources = ['Facebook', 'Google Ads', 'Website', 'Referral', 'LinkedIn', 'Cold Call', 'Email Campaign', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_upload'])) {
    // Handle bulk upload
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['excel_file'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Validate file type
        if (!in_array($file_ext, ['csv', 'xls', 'xlsx'])) {
            $error = 'Invalid file type. Please upload CSV, XLS, or XLSX file.';
        } else {
            $assigned_to = $_POST['bulk_assigned_to'] ?? $_SESSION['user_id'];
            $import_results = processBulkImport($pdo, $file, $lead_sources, $assigned_to);
            $active_tab = 'bulk';
        }
    } else {
        $error = 'Please select a file to upload.';
        $active_tab = 'bulk';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $source = $_POST['source'] ?? '';
    $priority = $_POST['priority'] ?? 'warm';
    $assigned_to = $_POST['assigned_to'] ?? $_SESSION['user_id'];
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($name) || empty($source)) {
        $error = 'Name and Source are required fields.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO leads (name, email, phone, source, priority, assigned_to, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'new')");
            $stmt->execute([
                $name,
                $email ?: null,
                $phone ?: null,
                $source,
                $priority,
                $assigned_to,
                $notes ?: null
            ]);
            $success = 'Lead added successfully!';
            // Reset form
            $_POST = [];
        } catch (PDOException $e) {
            $error = 'Failed to add lead: ' . $e->getMessage();
        }
    }
}

// Function to process bulk import
function processBulkImport($pdo, $file, $lead_sources, $assigned_to) {
    $results = [
        'success' => 0,
        'failed' => 0,
        'errors' => []
    ];
    
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $file_path = $file['tmp_name'];
    
    try {
        $pdo->beginTransaction();
        
        // Read CSV file
        if ($file_ext === 'csv') {
            $handle = fopen($file_path, 'r');
            if ($handle === false) {
                throw new Exception('Could not open file');
            }
            
            // Skip header row
            $header = fgetcsv($handle);
            $row_num = 1;
            
            while (($data = fgetcsv($handle)) !== false) {
                $row_num++;
                
                // Expected columns: Name, Email, Phone, Source, Priority, Notes
                $name = trim($data[0] ?? '');
                $email = trim($data[1] ?? '');
                $phone = trim($data[2] ?? '');
                $source = trim($data[3] ?? '');
                $priority = trim($data[4] ?? 'warm');
                $notes = trim($data[5] ?? '');
                
                // Validation
                if (empty($name)) {
                    $results['errors'][] = "Row $row_num: Name is required";
                    $results['failed']++;
                    continue;
                }
                
                if (empty($source)) {
                    $results['errors'][] = "Row $row_num: Source is required";
                    $results['failed']++;
                    continue;
                }
                
                if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $results['errors'][] = "Row $row_num: Invalid email address";
                    $results['failed']++;
                    continue;
                }
                
                // Validate priority
                if (!in_array(strtolower($priority), ['hot', 'warm', 'cold'])) {
                    $priority = 'warm';
                } else {
                    $priority = strtolower($priority);
                }
                
                // Validate source (if not in list, use 'Other')
                if (!in_array($source, $lead_sources)) {
                    // Check if it's close to any existing source
                    $found = false;
                    foreach ($lead_sources as $ls) {
                        if (strtolower($source) === strtolower($ls)) {
                            $source = $ls;
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $source = 'Other';
                    }
                }
                
                // Insert lead
                try {
                    $stmt = $pdo->prepare("INSERT INTO leads (name, email, phone, source, priority, assigned_to, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'new')");
                    $stmt->execute([
                        $name,
                        $email ?: null,
                        $phone ?: null,
                        $source,
                        $priority,
                        $assigned_to,
                        $notes ?: null
                    ]);
                    $results['success']++;
                } catch (PDOException $e) {
                    $results['errors'][] = "Row $row_num: " . $e->getMessage();
                    $results['failed']++;
                }
            }
            
            fclose($handle);
        } else {
            // For XLS/XLSX, convert to CSV first or use a library
            // For simplicity, we'll ask users to save as CSV
            throw new Exception('XLS/XLSX files are not directly supported. Please save your Excel file as CSV format and upload again.');
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $results['errors'][] = $e->getMessage();
    }
    
    return $results;
}

include '../includes/header.php';
?>

<style>
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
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

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

@keyframes shimmer {
    0% { background-position: -1000px 0; }
    100% { background-position: 1000px 0; }
}

.animate-slide-in {
    animation: slideIn 0.5s ease-out;
}

.animate-fade-in {
    animation: fadeIn 0.4s ease-out;
}

.animate-slide-up {
    animation: slideInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Modern Form Input Styles */
.form-group {
    position: relative;
    margin-bottom: 1.5rem;
}

.form-input {
    width: 100%;
    padding: 1rem 1rem 1rem 3rem;
    font-size: 0.95rem;
    border: 2px solid rgba(229, 231, 235, 0.8);
    border-radius: 1rem;
    background: rgba(255, 255, 255, 0.9);
    color: #111827;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    outline: none;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
}

.dark .form-input {
    background: rgba(31, 41, 55, 0.8);
    border-color: rgba(75, 85, 99, 0.6);
    color: #f9fafb;
}

.form-input:hover {
    border-color: rgba(59, 130, 246, 0.5);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
    transform: translateY(-1px);
}

.form-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1), 0 8px 16px rgba(59, 130, 246, 0.15);
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 1);
}

.dark .form-input:focus {
    background: rgba(31, 41, 55, 1);
    border-color: #60a5fa;
    box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.1), 0 8px 16px rgba(96, 165, 250, 0.15);
}

.form-input::placeholder {
    color: #9ca3af;
    font-weight: 400;
}

.dark .form-input::placeholder {
    color: #6b7280;
}

.input-icon-wrapper {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #6b7280;
    transition: all 0.3s ease;
    pointer-events: none;
    z-index: 1;
}

.form-input:focus ~ .input-icon-wrapper,
.form-input:not(:placeholder-shown) ~ .input-icon-wrapper {
    color: #3b82f6;
    transform: translateY(-50%) scale(1.1);
}

.dark .input-icon-wrapper {
    color: #9ca3af;
}

.dark .form-input:focus ~ .input-icon-wrapper {
    color: #60a5fa;
}

.form-label {
    display: block;
    font-size: 0.875rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.5rem;
    transition: all 0.3s ease;
    letter-spacing: 0.025em;
}

.dark .form-label {
    color: #d1d5db;
}

.form-label .required {
    color: #ef4444;
    margin-left: 0.25rem;
}

/* Select Input Styling */
select.form-input {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1.25em 1.25em;
    padding-right: 2.5rem;
    cursor: pointer;
}

/* Textarea Styling */
textarea.form-input {
    resize: vertical;
    min-height: 120px;
    padding-top: 1rem;
    line-height: 1.6;
}

/* Glass Morphism Card */
.glass-morphism {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}

.dark .glass-morphism {
    background: rgba(17, 24, 39, 0.85);
    border: 1px solid rgba(75, 85, 99, 0.3);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

/* Modern Buttons */
.btn-primary {
    position: relative;
    padding: 0.875rem 2rem;
    font-size: 0.95rem;
    font-weight: 600;
    color: white;
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    border: none;
    border-radius: 0.875rem;
    box-shadow: 0 4px 14px rgba(59, 130, 246, 0.4);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    cursor: pointer;
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s;
}

.btn-primary:hover::before {
    left: 100%;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.5);
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
}

.btn-primary:active {
    transform: translateY(0);
    box-shadow: 0 4px 14px rgba(59, 130, 246, 0.4);
}

.btn-secondary {
    padding: 0.875rem 2rem;
    font-size: 0.95rem;
    font-weight: 600;
    color: #374151;
    background: rgba(255, 255, 255, 0.9);
    border: 2px solid rgba(229, 231, 235, 0.8);
    border-radius: 0.875rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
}

.dark .btn-secondary {
    color: #d1d5db;
    background: rgba(31, 41, 55, 0.9);
    border-color: rgba(75, 85, 99, 0.6);
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border-color: #3b82f6;
    background: rgba(255, 255, 255, 1);
}

.dark .btn-secondary:hover {
    background: rgba(31, 41, 55, 1);
    border-color: #60a5fa;
}

/* Tab Buttons */
.tab-button {
    position: relative;
    padding: 1rem 1.5rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: #6b7280;
    transition: all 0.3s ease;
    border-bottom: 3px solid transparent;
    cursor: pointer;
}

.tab-button:hover {
    color: #3b82f6;
    background: rgba(59, 130, 246, 0.05);
}

.tab-button-active {
    color: #3b82f6;
    background: rgba(59, 130, 246, 0.05);
}

.dark .tab-button-active {
    color: #60a5fa;
    background: rgba(96, 165, 250, 0.1);
}

.tab-button-active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #3b82f6, #2563eb);
    border-radius: 3px 3px 0 0;
    animation: slideIn 0.3s ease-out;
}

/* File Drop Zone */
.file-drop-zone {
    position: relative;
    border: 3px dashed rgba(156, 163, 175, 0.5);
    border-radius: 1.25rem;
    padding: 3rem 2rem;
    text-align: center;
    background: linear-gradient(135deg, rgba(249, 250, 251, 0.5), rgba(243, 244, 246, 0.5));
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    overflow: hidden;
}

.dark .file-drop-zone {
    background: linear-gradient(135deg, rgba(31, 41, 55, 0.5), rgba(17, 24, 39, 0.5));
    border-color: rgba(75, 85, 99, 0.5);
}

.file-drop-zone::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
    transition: left 0.6s;
}

.file-drop-zone:hover::before {
    left: 100%;
}

.file-drop-zone:hover {
    border-color: #3b82f6;
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(59, 130, 246, 0.15);
    background: linear-gradient(135deg, rgba(239, 246, 255, 0.8), rgba(219, 234, 254, 0.8));
}

.dark .file-drop-zone:hover {
    background: linear-gradient(135deg, rgba(30, 58, 138, 0.3), rgba(30, 64, 175, 0.3));
}

/* Form Field Animation */
.form-group {
    animation: slideInUp 0.5s ease-out backwards;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }
.form-group:nth-child(5) { animation-delay: 0.5s; }
.form-group:nth-child(6) { animation-delay: 0.6s; }

/* Shake Animation for Validation */
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); }
    20%, 40%, 60%, 80% { transform: translateX(8px); }
}

.shake {
    animation: shake 0.5s;
    border-color: #ef4444 !important;
}

/* Loading State */
.loading {
    position: relative;
    pointer-events: none;
    opacity: 0.7;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid rgba(59, 130, 246, 0.3);
    border-top-color: #3b82f6;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive Improvements */
@media (max-width: 640px) {
    .form-input {
        padding: 0.875rem 0.875rem 0.875rem 2.75rem;
        font-size: 16px; /* Prevents zoom on iOS */
    }
    
    .input-icon-wrapper {
        left: 0.875rem;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
        padding: 1rem;
    }
}
</style>

<div class="min-h-screen py-8 px-4">
    <div class="max-w-4xl mx-auto">
        <!-- Header Section -->
        <div class="mb-8 animate-slide-in">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center shadow-lg">
                    <i class="fas fa-user-plus text-white text-xl"></i>
                </div>
                <div>
                    <h1 class="text-4xl font-bold text-gray-900 dark:text-white bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        Add New Lead
                    </h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Create single leads or import multiple leads at once</p>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="glass-morphism rounded-3xl shadow-2xl overflow-hidden animate-slide-in">
            
            <!-- Tabs -->
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex px-6">
                    <a href="?tab=single" class="tab-button <?php echo $active_tab === 'single' ? 'tab-button-active' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'; ?>">
                        <i class="fas fa-user-plus mr-2"></i> Single Lead
                    </a>
                    <a href="?tab=bulk" class="tab-button <?php echo $active_tab === 'bulk' ? 'tab-button-active' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'; ?>">
                        <i class="fas fa-file-excel mr-2"></i> Bulk Upload
                    </a>
                </nav>
            </div>

            <div class="p-8">
                
                <?php if ($success): ?>
                <div class="mb-6 bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 
                            border-l-4 border-green-500 rounded-xl p-4 animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                        <span class="text-green-800 dark:text-green-300 font-medium"><?php echo escape($success); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                <div class="mb-6 bg-gradient-to-r from-red-50 to-pink-50 dark:from-red-900/20 dark:to-pink-900/20 
                            border-l-4 border-red-500 rounded-xl p-4 animate-fade-in">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        <span class="text-red-800 dark:text-red-300 font-medium"><?php echo escape($error); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($import_results): ?>
                <div class="mb-6 rounded-xl overflow-hidden animate-fade-in <?php echo $import_results['success'] > 0 ? 'bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20' : 'bg-gradient-to-r from-red-50 to-pink-50 dark:from-red-900/20 dark:to-pink-900/20'; ?>">
                    <div class="p-6">
                        <h3 class="font-bold text-lg text-gray-900 dark:text-white mb-3 flex items-center">
                            <i class="fas fa-chart-bar mr-2"></i> Import Results
                        </h3>
                        <div class="flex items-center gap-6 mb-3">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                <span class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $import_results['success']; ?></span>
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">successful</span>
                            </div>
                            <?php if ($import_results['failed'] > 0): ?>
                            <div class="flex items-center">
                                <i class="fas fa-times-circle text-red-500 mr-2"></i>
                                <span class="text-2xl font-bold text-red-600 dark:text-red-400"><?php echo $import_results['failed']; ?></span>
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">failed</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($import_results['errors'])): ?>
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-semibold text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                                View error details
                            </summary>
                            <div class="mt-3 max-h-40 overflow-y-auto bg-white/50 dark:bg-gray-800/50 rounded-lg p-3">
                                <ul class="text-xs text-red-600 dark:text-red-400 space-y-1">
                                    <?php foreach (array_slice($import_results['errors'], 0, 10) as $err): ?>
                                    <li class="flex items-start">
                                        <i class="fas fa-dot-circle text-xs mr-2 mt-0.5"></i>
                                        <?php echo escape($err); ?>
                                    </li>
                                    <?php endforeach; ?>
                                    <?php if (count($import_results['errors']) > 10): ?>
                                    <li class="flex items-start font-semibold">
                                        <i class="fas fa-ellipsis-h text-xs mr-2 mt-0.5"></i>
                                        and <?php echo count($import_results['errors']) - 10; ?> more errors
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </details>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($active_tab === 'single'): ?>
                <!-- Single Lead Form -->
                <form method="POST" action="" class="space-y-6">
                    
                    <!-- Name Field -->
                    <div class="form-group">
                        <label for="name" class="form-label">
                            Full Name <span class="required">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo isset($_POST['name']) ? escape($_POST['name']) : ''; ?>" 
                                   placeholder="Enter lead's full name"
                                   class="form-input">
                            <div class="input-icon-wrapper">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email & Phone -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="email" class="form-label">
                                Email Address
                            </label>
                            <div class="relative">
                                <input type="email" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? escape($_POST['email']) : ''; ?>" 
                                       placeholder="email@example.com"
                                       class="form-input">
                                <div class="input-icon-wrapper">
                                    <i class="fas fa-envelope"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">
                                Phone Number
                            </label>
                            <div class="relative">
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? escape($_POST['phone']) : ''; ?>" 
                                       placeholder="+1 (555) 000-0000"
                                       class="form-input">
                                <div class="input-icon-wrapper">
                                    <i class="fas fa-phone"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Source & Priority -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="source" class="form-label">
                                Lead Source <span class="required">*</span>
                            </label>
                            <div class="relative">
                                <select id="source" name="source" required class="form-input">
                                    <option value="">Select a source...</option>
                                    <?php foreach ($lead_sources as $ls): ?>
                                    <option value="<?php echo escape($ls); ?>" <?php echo (isset($_POST['source']) && $_POST['source'] == $ls) ? 'selected' : ''; ?>>
                                        <?php echo escape($ls); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="input-icon-wrapper">
                                    <i class="fas fa-bullseye"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="priority" class="form-label">
                                Priority Level
                            </label>
                            <div class="relative">
                                <select id="priority" name="priority" class="form-input">
                                    <option value="hot" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'hot') ? 'selected' : ''; ?>>🔥 Hot</option>
                                    <option value="warm" <?php echo (!isset($_POST['priority']) || $_POST['priority'] == 'warm') ? 'selected' : ''; ?>>☀️ Warm</option>
                                    <option value="cold" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'cold') ? 'selected' : ''; ?>>❄️ Cold</option>
                                </select>
                                <div class="input-icon-wrapper">
                                    <i class="fas fa-fire"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Assign To -->
                    <?php if (isAdmin()): ?>
                    <div class="form-group">
                        <label for="assigned_to" class="form-label">
                            Assign To
                        </label>
                        <div class="relative">
                            <select id="assigned_to" name="assigned_to" class="form-input">
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo (isset($_POST['assigned_to']) && $_POST['assigned_to'] == $user['id']) || (!isset($_POST['assigned_to']) && $user['id'] == $_SESSION['user_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($user['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="input-icon-wrapper">
                                <i class="fas fa-user-tag"></i>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="assigned_to" value="<?php echo $_SESSION['user_id']; ?>">
                    <?php endif; ?>
                    
                    <!-- Notes -->
                    <div class="form-group">
                        <label for="notes" class="form-label">
                            Additional Notes
                        </label>
                        <div class="relative">
                            <textarea id="notes" name="notes" rows="4" 
                                      placeholder="Add any relevant notes or context about this lead..."
                                      class="form-input resize-none"><?php echo isset($_POST['notes']) ? escape($_POST['notes']) : ''; ?></textarea>
                            <div class="input-icon-wrapper" style="top: 1rem; transform: translateY(0);">
                                <i class="fas fa-sticky-note"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row justify-end gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <a href="../pages/view-leads.php" class="btn-secondary text-center inline-flex items-center justify-center">
                            <i class="fas fa-times mr-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn-primary inline-flex items-center justify-center">
                            <i class="fas fa-save mr-2"></i> Add Lead
                        </button>
                    </div>
                </form>
                
                <?php else: ?>
                <!-- Bulk Upload Form -->
                <div class="space-y-6">
                    
                    <!-- Instructions Card -->
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 
                                border-l-4 border-blue-500 rounded-xl p-6 animate-fade-in">
                        <h3 class="font-bold text-lg text-blue-900 dark:text-blue-300 mb-4 flex items-center">
                            <i class="fas fa-info-circle mr-2"></i> Quick Guide
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-blue-800 dark:text-blue-200">
                            <div class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Download the sample template below</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Fill in your lead data following the format</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Required: Name, Source columns</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Optional: Email, Phone, Priority, Notes</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Download Template Button -->
                    <div class="flex justify-center">
                        <a href="../pages/download-lead-template.php" 
                           class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-green-600 to-emerald-600 
                                  hover:from-green-700 hover:to-emerald-700 text-white font-semibold rounded-xl 
                                  shadow-lg shadow-green-500/30 hover:shadow-xl hover:shadow-green-500/40
                                  transition-all duration-200 transform hover:scale-[1.02]">
                            <i class="fas fa-download mr-2"></i> Download Sample Template
                        </a>
                    </div>
                    
                    <!-- Upload Form -->
                    <form method="POST" action="" enctype="multipart/form-data" class="space-y-6 mt-8">
                        <input type="hidden" name="bulk_upload" value="1">
                        
                        <!-- File Upload Area -->
                        <div>
                            <label class="form-label mb-4">
                                <i class="fas fa-cloud-upload-alt text-blue-500 mr-1"></i> Upload CSV File <span class="text-red-500">*</span>
                            </label>
                            <div class="file-drop-zone border-3 border-dashed border-gray-300 dark:border-gray-600 
                                        rounded-2xl p-12 text-center bg-gradient-to-br from-gray-50 to-gray-100 
                                        dark:from-gray-800/50 dark:to-gray-900/50 cursor-pointer group">
                                <input id="excel_file" name="excel_file" type="file" accept=".csv,.xls,.xlsx" required 
                                       class="hidden" 
                                       onchange="updateFileName(this)">
                                <label for="excel_file" class="cursor-pointer">
                                    <div class="mb-4">
                                        <i class="fas fa-file-excel text-6xl text-green-500 group-hover:text-green-600 
                                                  transition-colors duration-200"></i>
                                    </div>
                                    <div class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                        Click to upload or drag and drop
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400" id="file-name">
                                        CSV, XLS, XLSX up to 10MB
                                    </p>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Assign To -->
                        <?php if (isAdmin()): ?>
                        <div class="form-group">
                            <label for="bulk_assigned_to" class="form-label">
                                Assign All Leads To
                            </label>
                            <div class="relative">
                                <select id="bulk_assigned_to" name="bulk_assigned_to" class="form-input">
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $user['id'] == $_SESSION['user_id'] ? 'selected' : ''; ?>>
                                        <?php echo escape($user['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="input-icon-wrapper">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <input type="hidden" name="bulk_assigned_to" value="<?php echo $_SESSION['user_id']; ?>">
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <div class="flex flex-col sm:flex-row justify-end gap-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <a href="../pages/view-leads.php" class="btn-secondary text-center inline-flex items-center justify-center">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </a>
                            <button type="submit" class="btn-primary inline-flex items-center justify-center">
                                <i class="fas fa-upload mr-2"></i> Upload & Import Leads
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
</div>

<script>
// Update file name display with animation
function updateFileName(input) {
    const fileNameEl = document.getElementById('file-name');
    if (!fileNameEl) return;
    
    const fileName = input.files[0]?.name || 'CSV, XLS, XLSX up to 10MB';
    
    fileNameEl.style.opacity = '0';
    setTimeout(() => {
        fileNameEl.textContent = fileName;
        fileNameEl.style.opacity = '1';
        fileNameEl.style.transition = 'opacity 0.3s ease';
        
        if (input.files[0]) {
            fileNameEl.classList.add('text-blue-600', 'dark:text-blue-400', 'font-semibold');
        }
    }, 150);
}

// Enhanced form input interactions
document.querySelectorAll('.form-input').forEach(input => {
    // Focus effect
    input.addEventListener('focus', function() {
        const formGroup = this.closest('.form-group');
        if (formGroup) {
            const label = formGroup.querySelector('.form-label');
            if (label) {
                label.style.color = '';
                label.style.transform = '';
            }
        }
        this.style.transform = 'translateY(-2px)';
    });
    
    // Blur effect
    input.addEventListener('blur', function() {
        this.style.transform = '';
    });
    
    // Real-time validation
    input.addEventListener('input', function() {
        if (this.hasAttribute('required') && !this.value.trim()) {
            this.classList.remove('shake');
        } else {
            this.classList.remove('shake');
        }
    });
});

// Enhanced drag and drop functionality
const dropZone = document.querySelector('.file-drop-zone');
const fileInput = document.getElementById('excel_file');

if (dropZone && fileInput) {
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => {
            dropZone.style.borderColor = '#3b82f6';
            dropZone.style.transform = 'translateY(-4px) scale(1.02)';
            dropZone.style.boxShadow = '0 12px 24px rgba(59, 130, 246, 0.2)';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => {
            dropZone.style.borderColor = '';
            dropZone.style.transform = '';
            dropZone.style.boxShadow = '';
        }, false);
    });

    dropZone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length > 0) {
            fileInput.files = files;
            updateFileName(fileInput);
            
            // Visual feedback
            dropZone.style.background = 'linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(16, 185, 129, 0.1))';
            setTimeout(() => {
                dropZone.style.background = '';
            }, 1000);
        }
    }, false);
}

// Enhanced form validation with visual feedback
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;
        let firstInvalidField = null;
        
        requiredFields.forEach(field => {
            const formGroup = field.closest('.form-group');
            
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('shake');
                
                // Add error styling
                field.style.borderColor = '#ef4444';
                field.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.1)';
                
                if (!firstInvalidField) {
                    firstInvalidField = field;
                }
                
                // Remove error styling after animation
                setTimeout(() => {
                    field.classList.remove('shake');
                }, 500);
                
                // Remove error styling on input
                field.addEventListener('input', function removeError() {
                    this.style.borderColor = '';
                    this.style.boxShadow = '';
                    this.removeEventListener('input', removeError);
                });
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            
            // Scroll to first invalid field
            if (firstInvalidField) {
                firstInvalidField.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                firstInvalidField.focus();
            }
            
            // Show error message
            const errorMsg = document.createElement('div');
            errorMsg.className = 'mb-4 bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 rounded-xl p-4 animate-fade-in';
            errorMsg.innerHTML = '<div class="flex items-center"><i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i><span class="text-red-800 dark:text-red-300 font-medium">Please fill in all required fields.</span></div>';
            
            const existingError = form.querySelector('.validation-error');
            if (existingError) {
                existingError.remove();
            }
            
            errorMsg.classList.add('validation-error');
            form.insertBefore(errorMsg, form.firstChild);
            
            // Remove error message after 5 seconds
            setTimeout(() => {
                errorMsg.style.opacity = '0';
                errorMsg.style.transition = 'opacity 0.3s';
                setTimeout(() => errorMsg.remove(), 300);
            }, 5000);
        } else {
            // Add loading state to submit button
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
            }
        }
    });
});

// Add smooth scroll behavior
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Add character counter for textarea (optional enhancement)
const notesTextarea = document.getElementById('notes');
if (notesTextarea) {
    const counter = document.createElement('div');
    counter.className = 'text-xs text-gray-500 dark:text-gray-400 mt-1 text-right';
    counter.id = 'notes-counter';
    notesTextarea.parentElement.appendChild(counter);
    
    function updateCounter() {
        const length = notesTextarea.value.length;
        counter.textContent = `${length} characters`;
        if (length > 500) {
            counter.classList.add('text-orange-500');
        } else {
            counter.classList.remove('text-orange-500');
        }
    }
    
    notesTextarea.addEventListener('input', updateCounter);
    updateCounter();
}
</script>

<?php include '../includes/footer.php'; ?>