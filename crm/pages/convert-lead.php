<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "Convert Lead to Client";
$success = '';
$error = '';

$lead_id = $_GET['id'] ?? 0;

// Get lead details
$stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
$stmt->execute([$lead_id]);
$lead = $stmt->fetch();

if (!$lead) {
    header("Location: " . BASE_URL . "/pages/view-leads.php");
    exit();
}

// Check if already converted
if ($lead['status'] === 'converted') {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE lead_id = ?");
    $stmt->execute([$lead_id]);
    $existing_client = $stmt->fetch();
    if ($existing_client) {
        header("Location: " . BASE_URL . "/pages/client-details.php?id=" . $existing_client['id']);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $services = trim($_POST['services'] ?? '');
    $kyc_details = trim($_POST['kyc_details'] ?? '');
    
    if (empty($name)) {
        $error = 'Client name is required.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Create client
            $stmt = $pdo->prepare("INSERT INTO clients (lead_id, name, company, email, phone, address, services, kyc_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $lead_id,
                $name,
                $company ?: null,
                $email ?: null,
                $phone ?: null,
                $address ?: null,
                $services ?: null,
                $kyc_details ?: null
            ]);
            
            $client_id = $pdo->lastInsertId();
            
            // Update lead status
            $stmt = $pdo->prepare("UPDATE leads SET status = 'converted', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$lead_id]);
            
            $pdo->commit();
            
            header("Location: " . BASE_URL . "/pages/client-details.php?id=" . $client_id . "&converted=1");
            exit();
        } catch (PDOException $e) {
            // Only rollback if transaction is active
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to convert lead: ' . $e->getMessage();
        }
    }
}

// Pre-fill form with lead data
$form_data = [
    'name' => $lead['name'],
    'email' => $lead['email'] ?? '',
    'phone' => $lead['phone'] ?? '',
    'company' => '',
    'address' => '',
    'services' => '',
    'kyc_details' => ''
];

if (isset($_POST['name'])) {
    $form_data = $_POST;
}

include '../includes/header.php';
?>

<div>
    <div class="max-w-3xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Convert Lead to Client</h2>
            
            <div class="bg-blue-50 dark:bg-blue-900 border border-blue-200 dark:border-blue-700 text-blue-800 dark:text-blue-300 px-4 py-3 rounded relative mb-4">
                <p class="text-sm"><strong>Lead:</strong> <?php echo escape($lead['name']); ?> (<?php echo escape($lead['source']); ?>)</p>
            </div>
            
            <?php if ($error): ?>
            <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo escape($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Client Name <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required value="<?php echo escape($form_data['name']); ?>">
                </div>
                
                <div>
                    <label for="company" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Company</label>
                    <input type="text" id="company" name="company" value="<?php echo escape($form_data['company']); ?>">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo escape($form_data['email']); ?>">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo escape($form_data['phone']); ?>">
                    </div>
                </div>
                
                <div>
                    <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo escape($form_data['address']); ?></textarea>
                </div>
                
                <div>
                    <label for="services" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Services/Packages</label>
                    <textarea id="services" name="services" rows="3" placeholder="Describe the services or packages purchased..."><?php echo escape($form_data['services']); ?></textarea>
                </div>
                
                <div>
                    <label for="kyc_details" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">KYC Details</label>
                    <textarea id="kyc_details" name="kyc_details" rows="4" placeholder="KYC information, documents, etc..."><?php echo escape($form_data['kyc_details']); ?></textarea>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <a href="../pages/lead-details.php?id=<?php echo $lead_id; ?>" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                        <i class="fas fa-user-check mr-2"></i> Convert to Client
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

