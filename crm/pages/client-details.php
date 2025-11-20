<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

$pageTitle = "Client Details";
$success = '';
$error = '';

$client_id = $_GET['id'] ?? 0;

// Get client details
$stmt = $pdo->prepare("SELECT c.*, l.name as lead_name, l.source as lead_source FROM clients c LEFT JOIN leads l ON c.lead_id = l.id WHERE c.id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch();

if (!$client) {
    header("Location: " . BASE_URL . "/pages/view-clients.php");
    exit();
}

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {
    $document_name = trim($_POST['document_name'] ?? '');
    $document_type = trim($_POST['document_type'] ?? '');
    
    if (empty($document_name)) {
        $error = 'Document name is required.';
    } elseif (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['document_file'];
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error = 'Invalid file type. Only PDF, JPG, PNG, and DOC files are allowed.';
        } elseif ($file['size'] > $max_size) {
            $error = 'File size exceeds 10MB limit.';
        } else {
            $upload_dir = CLIENT_DOCS_DIR;
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $file_name = time() . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . '/' . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO client_documents (client_id, document_name, document_file, document_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$client_id, $document_name, $file_name, $document_type ?: null, $_SESSION['user_id']]);
                    $success = 'Document uploaded successfully!';
                } catch (PDOException $e) {
                    $error = 'Failed to save document record: ' . $e->getMessage();
                    @unlink($file_path);
                }
            } else {
                $error = 'Failed to upload file.';
            }
        }
    } else {
        $error = 'Please select a file to upload.';
    }
}

// Handle add note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $note = trim($_POST['note'] ?? '');
    if (!empty($note)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO client_notes (client_id, user_id, note) VALUES (?, ?, ?)");
            $stmt->execute([$client_id, $_SESSION['user_id'], $note]);
            $success = 'Note added successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to add note: ' . $e->getMessage();
        }
    } else {
        $error = 'Note cannot be empty.';
    }
}

// Handle update client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_client'])) {
    $name = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $services = trim($_POST['services'] ?? '');
    $kyc_details = trim($_POST['kyc_details'] ?? '');
    
    if (empty($name)) {
        $error = 'Client name is required.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE clients SET name = ?, company = ?, email = ?, phone = ?, address = ?, services = ?, kyc_details = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $company ?: null, $email ?: null, $phone ?: null, $address ?: null, $services ?: null, $kyc_details ?: null, $client_id]);
            $success = 'Client updated successfully!';
            // Refresh client data
            $stmt = $pdo->prepare("SELECT c.*, l.name as lead_name, l.source as lead_source FROM clients c LEFT JOIN leads l ON c.lead_id = l.id WHERE c.id = ?");
            $stmt->execute([$client_id]);
            $client = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Failed to update client: ' . $e->getMessage();
        }
    }
}

// Get documents
$stmt = $pdo->prepare("SELECT cd.*, u.name as uploaded_by_name FROM client_documents cd INNER JOIN users u ON cd.uploaded_by = u.id WHERE cd.client_id = ? ORDER BY cd.created_at DESC");
$stmt->execute([$client_id]);
$documents = $stmt->fetchAll();

// Get notes
$stmt = $pdo->prepare("SELECT cn.*, u.name as user_name FROM client_notes cn INNER JOIN users u ON cn.user_id = u.id WHERE cn.client_id = ? ORDER BY cn.created_at DESC");
$stmt->execute([$client_id]);
$notes = $stmt->fetchAll();

// Check if converted from lead
$converted = isset($_GET['converted']) && $_GET['converted'] == '1';

include '../includes/header.php';
?>

<div>
    <?php if ($converted): ?>
    <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline">Lead successfully converted to client!</span>
    </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?php echo escape($success); ?></span>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?php echo escape($error); ?></span>
    </div>
    <?php endif; ?>
    
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo escape($client['name']); ?></h2>
                <?php if ($client['company']): ?>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo escape($client['company']); ?></p>
                <?php endif; ?>
            </div>
            <div class="flex space-x-2">
                <a href="../pages/view-clients.php" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
                <a href="../pages/client-invoices.php?client_id=<?php echo $client_id; ?>" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                    <i class="fas fa-file-invoice-dollar mr-2"></i> View Invoices
                </a>
                <button onclick="document.getElementById('editForm').classList.toggle('hidden')" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i> Edit
                </button>
            </div>
        </div>
        
        <!-- Edit Form (Hidden by default) -->
        <div id="editForm" class="hidden mb-6 border-t border-gray-200 dark:border-gray-700 pt-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Edit Client Information</h3>
            <form method="POST" action="" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required value="<?php echo escape($client['name']); ?>" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Company</label>
                        <input type="text" name="company" value="<?php echo escape($client['company'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                        <input type="email" name="email" value="<?php echo escape($client['email'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                        <input type="tel" name="phone" value="<?php echo escape($client['phone'] ?? ''); ?>" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address</label>
                    <textarea name="address" rows="2" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm"><?php echo escape($client['address'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Services</label>
                    <textarea name="services" rows="3" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm"><?php echo escape($client['services'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">KYC Details</label>
                    <textarea name="kyc_details" rows="3" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm"><?php echo escape($client['kyc_details'] ?? ''); ?></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="update_client" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Client Information -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Contact Information</h3>
                <dl class="space-y-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo $client['email'] ? escape($client['email']) : '<span class="text-gray-400">Not provided</span>'; ?></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Phone</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo $client['phone'] ? escape($client['phone']) : '<span class="text-gray-400">Not provided</span>'; ?></dd>
                    </div>
                    <?php if ($client['address']): ?>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Address</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo nl2br(escape($client['address'])); ?></dd>
                    </div>
                    <?php endif; ?>
                </dl>
            </div>
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Client Details</h3>
                <dl class="space-y-2">
                    <?php if ($client['lead_source']): ?>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Lead Source</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200">
                                <?php echo escape($client['lead_source']); ?>
                            </span>
                        </dd>
                    </div>
                    <?php endif; ?>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Created</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo formatDate($client['created_at']); ?></dd>
                    </div>
                    <?php if ($client['updated_at'] != $client['created_at']): ?>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Last Updated</dt>
                        <dd class="text-sm text-gray-900 dark:text-white"><?php echo formatDate($client['updated_at']); ?></dd>
                    </div>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
        
        <?php if ($client['services']): ?>
        <div class="mt-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Services/Packages</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-4 rounded"><?php echo nl2br(escape($client['services'])); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($client['kyc_details']): ?>
        <div class="mt-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">KYC Details</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 p-4 rounded"><?php echo nl2br(escape($client['kyc_details'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Documents Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Documents</h3>
        <form method="POST" action="" enctype="multipart/form-data" class="mb-4 bg-gray-50 dark:bg-gray-700 p-4 rounded">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Document Name <span class="text-red-500">*</span></label>
                    <input type="text" name="document_name" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Document Type</label>
                    <input type="text" name="document_type" placeholder="e.g., Contract, KYC, Invoice" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">File <span class="text-red-500">*</span></label>
                    <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 dark:file:bg-blue-900 file:text-blue-700 dark:file:text-blue-300 hover:file:bg-blue-100 dark:hover:file:bg-blue-800">
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" name="upload_document" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-upload mr-2"></i> Upload Document
                </button>
            </div>
        </form>
        <div class="space-y-2">
            <?php if (empty($documents)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No documents uploaded yet.</p>
            <?php else: ?>
            <?php foreach ($documents as $doc): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded">
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-white"><?php echo escape($doc['document_name']); ?></p>
                    <?php if ($doc['document_type']): ?>
                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo escape($doc['document_type']); ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Uploaded by <?php echo escape($doc['uploaded_by_name']); ?> on <?php echo formatDate($doc['created_at']); ?>
                    </p>
                </div>
                <a href="<?php echo CLIENT_DOCS_URL . '/' . escape($doc['document_file']); ?>" target="_blank" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Notes Section -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Notes</h3>
        <form method="POST" action="" class="mb-4">
            <textarea name="note" rows="3" required class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 mb-2" placeholder="Add a note..."></textarea>
            <button type="submit" name="add_note" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i> Add Note
            </button>
        </form>
        <div class="space-y-4">
            <?php if (empty($notes)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No notes yet.</p>
            <?php else: ?>
            <?php foreach ($notes as $note): ?>
            <div class="border-l-4 border-blue-500 pl-4 py-2">
                <p class="text-sm text-gray-900 dark:text-white"><?php echo nl2br(escape($note['note'])); ?></p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    By <?php echo escape($note['user_name']); ?> on <?php echo formatDate($note['created_at']); ?>
                </p>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

