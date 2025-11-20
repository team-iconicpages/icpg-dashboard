            </main>
            
            <!-- Mobile Bottom Navigation (Visible only on mobile) -->
            <?php 
            // Determine base path
            $base_path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
            
            // Get current page for active state (if not already set in header.php)
            if (!isset($current_page)) {
                $current_page = basename($_SERVER['PHP_SELF']);
            }
            ?>
            <nav id="mobile-footer" class="lg:hidden fixed bottom-0 left-0 right-0 bg-gray-900 border-t border-gray-700/50 z-50 shadow-[0_-4px_20px_rgba(0,0,0,0.3)] transition-transform duration-300">
                <div class="flex items-center justify-around h-16 px-2">
                    <!-- Dashboard -->
                    <a href="<?php echo $base_path; ?>index.php" 
                       class="flex flex-col items-center justify-center space-y-1 flex-1 py-2 rounded-lg transition-all duration-200 <?php echo isActive('index.php', $current_page) ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400">
                        <i class="fas fa-chart-line text-lg <?php echo isActive('index.php', $current_page) ? 'scale-110' : ''; ?> transition-transform"></i>
                        <span class="text-xs font-medium">Dashboard</span>
                    </a>
                    
                    <!-- Leads (Admin Only) -->
                    <?php if (isAdmin()): ?>
                    <a href="<?php echo $base_path; ?>pages/view-leads.php" 
                       class="flex flex-col items-center justify-center space-y-1 flex-1 py-2 rounded-lg transition-all duration-200 <?php echo isActive('view-leads.php', $current_page) || isActive('add-lead.php', $current_page) || isActive('lead-details.php', $current_page) ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400">
                        <i class="fas fa-user-friends text-lg <?php echo isActive('view-leads.php', $current_page) || isActive('add-lead.php', $current_page) || isActive('lead-details.php', $current_page) ? 'scale-110' : ''; ?> transition-transform"></i>
                        <span class="text-xs font-medium">Leads</span>
                    </a>
                    <?php endif; ?>
                    
                    <!-- Invoices (Admin Only) -->
                    <?php if (isAdmin()): ?>
                    <a href="<?php echo $base_path; ?>pages/invoices.php" 
                       class="flex flex-col items-center justify-center space-y-1 flex-1 py-2 rounded-lg transition-all duration-200 <?php echo isActive('invoices.php', $current_page) || isActive('invoice-create.php', $current_page) || isActive('invoice-view.php', $current_page) ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400">
                        <i class="fas fa-file-invoice text-lg <?php echo isActive('invoices.php', $current_page) || isActive('invoice-create.php', $current_page) || isActive('invoice-view.php', $current_page) ? 'scale-110' : ''; ?> transition-transform"></i>
                        <span class="text-xs font-medium">Invoices</span>
                    </a>
                    <?php endif; ?>
                    
                    <!-- Tasks -->
                    <a href="<?php echo $base_path; ?>pages/view-tasks.php" 
                       class="flex flex-col items-center justify-center space-y-1 flex-1 py-2 rounded-lg transition-all duration-200 <?php echo isActive('view-tasks.php', $current_page) || isActive('add-task.php', $current_page) || isActive('task-details.php', $current_page) || isActive('task-dashboard.php', $current_page) ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400">
                        <i class="fas fa-tasks text-lg <?php echo isActive('view-tasks.php', $current_page) || isActive('add-task.php', $current_page) || isActive('task-details.php', $current_page) || isActive('task-dashboard.php', $current_page) ? 'scale-110' : ''; ?> transition-transform"></i>
                        <span class="text-xs font-medium">Tasks</span>
                    </a>
                    
                    <!-- Profile -->
                    <a href="<?php echo $base_path; ?>pages/profile.php" 
                       class="flex flex-col items-center justify-center space-y-1 flex-1 py-2 rounded-lg transition-all duration-200 <?php echo isActive('profile.php', $current_page) ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400">
                        <i class="fas fa-user text-lg <?php echo isActive('profile.php', $current_page) ? 'scale-110' : ''; ?> transition-transform"></i>
                        <span class="text-xs font-medium">Profile</span>
                    </a>
                </div>
            </nav>
            
            <!-- Footer -->
            <footer class="glass-navbar border-t border-gray-200/50 dark:border-gray-800/50 px-6 lg:px-8 py-4 mb-16 lg:mb-0">
            </footer>
        </div>
    </div>
    <?php 
    // Include JavaScript
    $asset_path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
    if (!defined('BASE_URL')) {
        $js_path = $asset_path . 'assets/js/main.js';
    } else {
        $js_path = BASE_URL . '/assets/js/main.js';
    }
    ?>
    <script src="<?php echo $js_path; ?>"></script>
</body>
</html>
