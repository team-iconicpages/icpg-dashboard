<?php
require_once '../includes/db.php';
requireLogin();

$pageTitle = "View Clients";

// Get filters
$search = $_GET['search'] ?? '';

// Build query
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get clients
$sql = "SELECT c.*, l.name as lead_name, l.source as lead_source 
        FROM clients c 
        LEFT JOIN leads l ON c.lead_id = l.id 
        $where_sql
        ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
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

.card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(99, 102, 241, 0.1) 100%);
    border-bottom: 2px solid rgba(59, 130, 246, 0.1);
}

.dark .card-header-gradient {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(99, 102, 241, 0.15) 100%);
    border-bottom-color: rgba(59, 130, 246, 0.2);
}

.btn-modern {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    font-weight: 600;
}

.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.btn-modern:active {
    transform: translateY(0) scale(0.98);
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
                    <i class="fas fa-briefcase text-white text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-white mb-2 drop-shadow-lg">View Clients</h2>
                    <p class="text-blue-100 text-sm md:text-base">Manage all your clients</p>
                </div>
            </div>
            <a href="../pages/add-client.php" class="bg-white hover:bg-gray-50 text-blue-600 px-6 py-3.5 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Add New Client</span>
            </a>
        </div>
    </div>
    
    <div class="glass-card rounded-3xl shadow-2xl overflow-hidden border border-gray-200/50 dark:border-gray-700/50 p-6 md:p-8">
        <!-- Mobile Filter Button -->
        <div class="md:hidden mb-6">
            <button onclick="toggleFilters()" class="filter-toggle-btn">
                <i class="fas fa-filter text-lg"></i>
                <span class="font-semibold">Search & Filters</span>
                <i class="fas fa-chevron-down ml-auto transition-transform duration-300" id="filterChevron"></i>
            </button>
        </div>
        
        <!-- Search/Filters -->
        <div id="filtersPanel" class="filter-panel filter-card mb-6">
            <div class="mb-6 pb-4 border-b-2 border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fas fa-search text-blue-600 dark:text-blue-400"></i>
                    <span>Search Clients</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Search by name, company, email, or phone</p>
            </div>
            <form method="GET" action="" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        <i class="fas fa-search mr-1"></i> Search
                    </label>
                    <input type="text" name="search" value="<?php echo escape($search); ?>" placeholder="Search by name, company, email, or phone...">
                </div>
                <div class="flex flex-wrap gap-4 pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                    <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 hover:from-blue-700 hover:via-blue-800 hover:to-indigo-800 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-search text-base"></i>
                        <span>Search</span>
                    </button>
                    <?php if (!empty($search)): ?>
                    <a href="../pages/view-clients.php" class="px-8 py-3.5 bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                        <i class="fas fa-redo text-base"></i>
                        <span>Clear</span>
                    </a>
                    <div class="ml-auto flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                        <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">Search Active</span>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Clients Display -->
        <?php if (empty($clients)): ?>
        <div class="text-center py-20 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900 rounded-3xl border-2 border-dashed border-gray-300 dark:border-gray-700 shadow-lg">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-full mb-6 shadow-inner">
                <i class="fas fa-inbox text-5xl text-gray-400 dark:text-gray-500"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-3">No clients found</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium mb-2 text-lg">No clients match your current search</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mb-8">Try adjusting your search criteria or add a new client</p>
            <a href="../pages/add-client.php" class="btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-8 py-4 rounded-xl text-sm font-bold shadow-xl hover:shadow-2xl inline-flex items-center gap-2 transform hover:scale-105 transition-all">
                <i class="fas fa-plus-circle text-lg"></i>
                <span>Add New Client</span>
            </a>
        </div>
        <?php else: ?>
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                    <i class="fas fa-briefcase text-blue-600 dark:text-blue-400 mr-2"></i>
                    All Clients
                </h3>
                <span class="px-4 py-1.5 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-full text-sm font-bold">
                    <?php echo count($clients); ?> <?php echo count($clients) === 1 ? 'Client' : 'Clients'; ?>
                </span>
            </div>
        </div>
        
        <!-- Clients Cards (Mobile & Desktop) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($clients as $index => $client): ?>
            <div class="card-modern rounded-3xl shadow-xl hover:shadow-2xl overflow-hidden border-2 border-transparent hover:border-blue-200 dark:hover:border-blue-800 transition-all duration-300 relative" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <!-- Card Header -->
                <div class="card-header-gradient p-6 border-b-2 border-gray-200 dark:border-gray-700 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -mr-16 -mt-16"></div>
                    <div class="relative z-10 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg">
                                    <i class="fas fa-briefcase text-white text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white truncate">
                                        <?php echo escape($client['name']); ?>
                                    </h3>
                                    <?php if ($client['company']): ?>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        <?php echo escape($client['company']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo formatDate($client['created_at']); ?>
                            </p>
                        </div>
                        <?php if ($client['lead_source']): ?>
                        <div class="flex-shrink-0">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200">
                                <?php echo escape($client['lead_source']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="p-6 space-y-4 bg-white dark:bg-gray-800">
                    <!-- Contact Info -->
                    <div class="space-y-3">
                        <?php if ($client['email']): ?>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-envelope text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate flex-1"><?php echo escape($client['email']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($client['phone']): ?>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-phone text-green-600 dark:text-green-400"></i>
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300"><?php echo escape($client['phone']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($client['address']): ?>
                        <div class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-map-marker-alt text-purple-600 dark:text-purple-400"></i>
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 flex-1"><?php echo escape($client['address']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Source Badge -->
                    <?php if ($client['lead_source']): ?>
                    <div class="flex items-center gap-2 pt-2">
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                            <i class="fas fa-tag text-gray-600 dark:text-gray-400"></i>
                            <span class="text-gray-700 dark:text-gray-300">From: <?php echo escape($client['lead_source']); ?></span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="flex items-center gap-2 pt-2">
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-xl text-xs font-semibold shadow-sm">
                            <i class="fas fa-user-plus text-gray-600 dark:text-gray-400"></i>
                            <span class="text-gray-700 dark:text-gray-300">Direct Client</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Card Footer -->
                <div class="p-6 bg-gradient-to-r from-gray-50 via-gray-100 to-gray-50 dark:from-gray-750 dark:via-gray-800 dark:to-gray-750 border-t-2 border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <a href="../pages/client-details.php?id=<?php echo $client['id']; ?>" 
                           class="flex-1 btn-modern bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-eye"></i>
                            <span>View Details</span>
                        </a>
                        <a href="../pages/client-invoices.php?client_id=<?php echo $client['id']; ?>" 
                           class="flex-1 btn-modern bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-5 py-3.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl inline-flex items-center justify-center gap-2 transform hover:scale-105 transition-all">
                            <i class="fas fa-file-invoice-dollar"></i>
                            <span>Invoices</span>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Add transition classes for cards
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
});
</script>

<?php include '../includes/footer.php'; ?>

