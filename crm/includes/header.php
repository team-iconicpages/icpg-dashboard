<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?php echo isset($pageTitle) ? escape($pageTitle) : 'Agency CRM - Expense Tracking'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#1b3e98',
                    },
                    backdropBlur: {
                        xs: '2px',
                    }
                }
            }
        }
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php 
    $asset_path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
    ?>
    <link rel="stylesheet" href="<?php echo $asset_path; ?>assets/css/mobile.css">
    <style>
        [x-cloak] { display: none !important; }
        
        /* Glassmorphism Effects */
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .glass-dark {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px 0 rgba(27, 62, 152, 0.1);
        }
        
        .dark .glass-card {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px 0 rgba(27, 62, 152, 0.2);
        }
        
        .glass-sidebar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border-right: 1px solid rgba(27, 62, 152, 0.1);
        }
        
        .dark .glass-sidebar {
            background: rgba(0, 0, 0, 0.6);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .glass-navbar {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(27, 62, 152, 0.1);
        }
        
        .dark .glass-navbar {
            background: rgba(0, 0, 0, 0.5);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .menu-item {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .menu-item:hover {
            background: rgba(27, 62, 152, 0.1);
            transform: translateX(4px);
        }
        
        .dark .menu-item:hover {
            background: rgba(27, 62, 152, 0.2);
        }
        
        .menu-item.active {
            background: linear-gradient(135deg, rgba(27, 62, 152, 0.2), rgba(27, 62, 152, 0.1));
            border-left: 3px solid #1b3e98;
            box-shadow: 0 4px 12px rgba(27, 62, 152, 0.2);
        }
        
        .dark .menu-item.active {
            background: linear-gradient(135deg, rgba(27, 62, 152, 0.3), rgba(27, 62, 152, 0.15));
            box-shadow: 0 4px 12px rgba(27, 62, 152, 0.4);
        }
        
        .glow-primary {
            box-shadow: 0 0 20px rgba(27, 62, 152, 0.3);
        }
        
        .dark .glow-primary {
            box-shadow: 0 0 20px rgba(27, 62, 152, 0.5);
        }
        
        body {
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        
        .sidebar-transition {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Mobile optimizations */
        .touch-manipulation {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        
        /* Better mobile scrolling */
        @media (max-width: 640px) {
            body {
                -webkit-overflow-scrolling: touch;
            }
            
            /* Larger touch targets on mobile */
            button, a, input, select, textarea {
                min-height: 44px;
                min-width: 44px;
            }
            
            /* Better table scrolling on mobile */
            .mobile-table-container {
                -webkit-overflow-scrolling: touch;
                overflow-x: auto;
                -ms-overflow-style: -ms-autohiding-scrollbar;
            }
            
            /* Stack cards on mobile */
            .mobile-stack {
                flex-direction: column;
            }
        }
        
        /* Prevent text size adjustment on iOS */
        @media screen and (max-width: 768px) {
            input, select, textarea {
                font-size: 16px !important;
            }
        }
        
        /* Smooth scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        
        ::-webkit-scrollbar-thumb {
            background: rgba(27, 62, 152, 0.3);
            border-radius: 4px;
        }
        
        .dark ::-webkit-scrollbar-thumb {
            background: rgba(27, 62, 152, 0.5);
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(27, 62, 152, 0.5);
        }
        
        /* Dropdown animation */
        .dropdown-transition {
            transition: all 0.3s ease-in-out;
            overflow: hidden;
        }
        
        /* ============================================
           GLOBAL MODERN INPUT FIELD STYLES
           ============================================ */
        
        /* Modern Input Fields - Applied globally */
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="number"],
        input[type="date"],
        input[type="password"],
        input[type="search"],
        select,
        textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 0.95rem;
            border: 2px solid rgba(229, 231, 235, 0.8);
            border-radius: 0.75rem;
            background: rgba(255, 255, 255, 0.95);
            color: #111827;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }
        
        .dark input[type="text"],
        .dark input[type="email"],
        .dark input[type="tel"],
        .dark input[type="number"],
        .dark input[type="date"],
        .dark input[type="password"],
        .dark input[type="search"],
        .dark select,
        .dark textarea {
            background: rgba(31, 41, 55, 0.9);
            border-color: rgba(75, 85, 99, 0.6);
            color: #f9fafb;
        }
        
        input[type="text"]:hover,
        input[type="email"]:hover,
        input[type="tel"]:hover,
        input[type="number"]:hover,
        input[type="date"]:hover,
        input[type="password"]:hover,
        input[type="search"]:hover,
        select:hover,
        textarea:hover {
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
            transform: translateY(-1px);
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        input[type="number"]:focus,
        input[type="date"]:focus,
        input[type="password"]:focus,
        input[type="search"]:focus,
        select:focus,
        textarea:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1), 0 8px 16px rgba(59, 130, 246, 0.15);
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 1);
        }
        
        .dark input[type="text"]:focus,
        .dark input[type="email"]:focus,
        .dark input[type="tel"]:focus,
        .dark input[type="number"]:focus,
        .dark input[type="date"]:focus,
        .dark input[type="password"]:focus,
        .dark input[type="search"]:focus,
        .dark select:focus,
        .dark textarea:focus {
            background: rgba(31, 41, 55, 1);
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.1), 0 8px 16px rgba(96, 165, 250, 0.15);
        }
        
        input::placeholder,
        textarea::placeholder {
            color: #9ca3af;
            font-weight: 400;
        }
        
        .dark input::placeholder,
        .dark textarea::placeholder {
            color: #6b7280;
        }
        
        /* Select dropdown styling */
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1.25em 1.25em;
            padding-right: 2.5rem;
            cursor: pointer;
        }
        
        /* Textarea specific */
        textarea {
            resize: vertical;
            min-height: 100px;
            line-height: 1.6;
        }
        
        /* Label styling */
        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            letter-spacing: 0.025em;
        }
        
        .dark label {
            color: #d1d5db;
        }
        
        /* Filter Panel Styles */
        .filter-panel {
            max-height: 0;
            overflow: hidden;
            padding: 0;
            margin-bottom: 0;
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .filter-panel.show {
            max-height: 2000px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            opacity: 1;
        }
        
        @media (min-width: 768px) {
            .filter-panel {
                display: block !important;
                max-height: none !important;
                overflow: visible !important;
                padding: 1.5rem !important;
                margin-bottom: 1.5rem !important;
                opacity: 1 !important;
            }
        }
        
        .filter-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(249, 250, 251, 0.98) 100%);
            backdrop-filter: blur(20px);
            border: 2px solid rgba(229, 231, 235, 0.8);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            border-radius: 1.5rem;
        }
        
        .dark .filter-card {
            background: linear-gradient(135deg, rgba(31, 41, 55, 0.98) 0%, rgba(17, 24, 39, 0.98) 100%);
            border-color: rgba(75, 85, 99, 0.6);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        
        /* Filter Button */
        .filter-toggle-btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 1rem;
            font-size: 0.95rem;
            font-weight: 600;
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }
        
        .filter-toggle-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(59, 130, 246, 0.5);
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }
        
        .filter-toggle-btn:active {
            transform: translateY(0);
        }
        
        /* Override for specific cases where we want to keep old styles */
        input.old-style,
        select.old-style,
        textarea.old-style {
            all: revert;
        }
    </style>
    <script>
        // Set BASE_URL for JavaScript
        window.BASE_URL = '<?php echo BASE_URL; ?>';
        
        // Initialize theme immediately (before DOMContentLoaded) to prevent flash
        (function() {
            const currentTheme = localStorage.getItem('theme') || 'light';
            if (currentTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
        
        // Dropdown toggle function
        function toggleDropdown(id) {
            const dropdown = document.getElementById(id + '-dropdown');
            const arrow = document.getElementById(id + '-arrow');
            
            if (dropdown && arrow) {
                if (dropdown.classList.contains('hidden')) {
                    dropdown.classList.remove('hidden');
                    arrow.classList.add('rotate-180');
                } else {
                    dropdown.classList.add('hidden');
                    arrow.classList.remove('rotate-180');
                }
            }
        }
        
        // Global filter toggle function
        function toggleFilters(panelId = 'filtersPanel', chevronId = 'filterChevron') {
            const filtersPanel = document.getElementById(panelId);
            const chevron = document.getElementById(chevronId);
            
            if (filtersPanel && chevron) {
                filtersPanel.classList.toggle('show');
                chevron.classList.toggle('rotate-180');
            }
        }
        
        // Sidebar toggle for mobile
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebarClose = document.getElementById('sidebar-close');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const mobileFooter = document.getElementById('mobile-footer');
            const mobileSearchToggle = document.getElementById('mobile-search-toggle');
            const mobileSearch = document.getElementById('mobile-search');
            const mobileSearchClose = document.getElementById('mobile-search-close');
            
            // Helper function to check if mobile view
            const isMobile = () => window.innerWidth < 1024;
            
            // Helper function to toggle footer visibility
            const toggleFooter = (sidebarOpen) => {
                if (mobileFooter && isMobile()) {
                    if (sidebarOpen) {
                        mobileFooter.classList.add('translate-y-full');
                    } else {
                        mobileFooter.classList.remove('translate-y-full');
                    }
                } else if (mobileFooter) {
                    mobileFooter.classList.remove('translate-y-full');
                }
            };
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.remove('-translate-x-full');
                    sidebarOverlay.classList.remove('hidden');
                    toggleFooter(true); // Hide footer when sidebar opens
                });
            }
            
            if (sidebarClose) {
                sidebarClose.addEventListener('click', function() {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOverlay.classList.add('hidden');
                    toggleFooter(false); // Show footer when sidebar closes
                });
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOverlay.classList.add('hidden');
                    toggleFooter(false); // Show footer when sidebar closes
                });
            }
            
            // Mobile search toggle
            if (mobileSearchToggle) {
                mobileSearchToggle.addEventListener('click', function() {
                    mobileSearch.classList.remove('hidden');
                });
            }
            
            if (mobileSearchClose) {
                mobileSearchClose.addEventListener('click', function() {
                    mobileSearch.classList.add('hidden');
                });
            }
            
            // Dark mode toggle functionality
            let themeToggleInitialized = false;
            
            function initThemeToggle() {
                if (themeToggleInitialized) return;
                
                const themeToggle = document.getElementById('theme-toggle');
                const themeIcon = document.getElementById('theme-icon');
                
                if (!themeToggle || !themeIcon) {
                    // Retry if elements not found yet
                    setTimeout(initThemeToggle, 100);
                    return;
                }
                
                themeToggleInitialized = true;
                
                // Set initial icon state
                function updateThemeIcon(isDark) {
                    const icon = document.getElementById('theme-icon');
                    if (icon) {
                        if (isDark) {
                            icon.classList.remove('fa-moon');
                            icon.classList.add('fa-sun');
                        } else {
                            icon.classList.remove('fa-sun');
                            icon.classList.add('fa-moon');
                        }
                    }
                }
                
                // Check initial theme and update icon
                const isCurrentlyDark = document.documentElement.classList.contains('dark');
                updateThemeIcon(isCurrentlyDark);
                
                // Dark mode toggle handler
                themeToggle.onclick = function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isDark = document.documentElement.classList.toggle('dark');
                    localStorage.setItem('theme', isDark ? 'dark' : 'light');
                    updateThemeIcon(isDark);
                };
            }
            
            // Initialize theme toggle
            initThemeToggle();
            
            // Notification dropdown functionality
            const notificationToggle = document.getElementById('notification-toggle');
            const notificationDropdown = document.getElementById('notification-dropdown');
            const notificationClose = document.getElementById('notification-close');
            
            if (notificationToggle && notificationDropdown) {
                notificationToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    // Close settings dropdown if open
                    const settingsDropdown = document.getElementById('settings-dropdown');
                    if (settingsDropdown && !settingsDropdown.classList.contains('hidden')) {
                        settingsDropdown.classList.add('hidden');
                    }
                    notificationDropdown.classList.toggle('hidden');
                });
                
                if (notificationClose) {
                    notificationClose.addEventListener('click', function(e) {
                        e.stopPropagation();
                        notificationDropdown.classList.add('hidden');
                    });
                }
                
                // Close notification dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!notificationToggle.contains(e.target) && !notificationDropdown.contains(e.target)) {
                        notificationDropdown.classList.add('hidden');
                    }
                });
            }
            
            // Settings dropdown functionality
            const settingsToggle = document.getElementById('settings-toggle');
            const settingsDropdown = document.getElementById('settings-dropdown');
            const settingsThemeToggle = document.getElementById('settings-theme-toggle');
            const settingsThemeIcon = document.getElementById('settings-theme-icon');
            const settingsThemeText = document.getElementById('settings-theme-text');
            
            if (settingsToggle && settingsDropdown) {
                settingsToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    // Close notification dropdown if open
                    if (notificationDropdown && !notificationDropdown.classList.contains('hidden')) {
                        notificationDropdown.classList.add('hidden');
                    }
                    settingsDropdown.classList.toggle('hidden');
                });
                
                // Close settings dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!settingsToggle.contains(e.target) && !settingsDropdown.contains(e.target)) {
                        settingsDropdown.classList.add('hidden');
                    }
                });
                
                // Settings theme toggle
                if (settingsThemeToggle) {
                    function updateSettingsThemeIcon(isDark) {
                        if (settingsThemeIcon) {
                            if (isDark) {
                                settingsThemeIcon.classList.remove('fa-moon');
                                settingsThemeIcon.classList.add('fa-sun');
                            } else {
                                settingsThemeIcon.classList.remove('fa-sun');
                                settingsThemeIcon.classList.add('fa-moon');
                            }
                        }
                        if (settingsThemeText) {
                            settingsThemeText.textContent = isDark ? 'Light Mode' : 'Dark Mode';
                        }
                    }
                    
                    // Set initial state
                    const isCurrentlyDark = document.documentElement.classList.contains('dark');
                    updateSettingsThemeIcon(isCurrentlyDark);
                    
                    settingsThemeToggle.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const isDark = document.documentElement.classList.toggle('dark');
                        localStorage.setItem('theme', isDark ? 'dark' : 'light');
                        updateSettingsThemeIcon(isDark);
                        
                        // Also update main theme toggle icon
                        const themeIcon = document.getElementById('theme-icon');
                        if (themeIcon) {
                            if (isDark) {
                                themeIcon.classList.remove('fa-moon');
                                themeIcon.classList.add('fa-sun');
                            } else {
                                themeIcon.classList.remove('fa-sun');
                                themeIcon.classList.add('fa-moon');
                            }
                        }
                    });
                }
            }
        });
    </script>
</head>
<body class="bg-gradient-to-br from-white to-gray-50 dark:from-black dark:to-gray-900 transition-colors duration-300">
    <?php 
    // Determine base path
    $base_path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
    
    // Get current page for active state
    $current_page = basename($_SERVER['PHP_SELF']);
    $current_path = $_SERVER['REQUEST_URI'];
    
    // Function to check if link is active
    function isActive($path, $current_page) {
        if ($path === 'index.php') {
            return $current_page === 'index.php';
        }
        return $current_page === $path;
    }
    ?>
    <div class="flex h-screen bg-gradient-to-br from-white to-gray-50 dark:from-black dark:to-gray-900">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 sm:w-80 glass-sidebar sidebar-transition transform -translate-x-full lg:translate-x-0 lg:static lg:inset-0 shadow-2xl lg:shadow-none">
            <div class="flex flex-col h-full">
                <!-- Logo -->
                <div class="flex items-center justify-between h-20 px-6 border-b border-gray-200/50 dark:border-gray-800/50">
                    <div class="flex items-center space-x-3">
                        <!-- Light Mode Logo -->
                        <img src="<?php echo $base_path; ?>assets/images/logo-dark.png" alt="Agency CRM Logo" class="h-10 w-auto dark:hidden">
                        <!-- Dark Mode Logo -->
                        <img src="<?php echo $base_path; ?>assets/images/logo-light.png" alt="Agency CRM Logo" class="h-10 w-auto hidden dark:block">
                        
                    </div>
                    <button id="sidebar-close" class="lg:hidden text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <!-- User Info -->
                <a href="<?php echo $base_path; ?>pages/profile.php" class="block px-6 py-5 border-b border-gray-200/50 dark:border-gray-800/50 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                    <div class="flex items-center space-x-3">
                        <div class="relative">
                            <div class="h-12 w-12 rounded-2xl bg-gradient-to-br from-primary to-blue-600 flex items-center justify-center shadow-lg glow-primary">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 rounded-full border-2 border-white dark:border-black"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate"><?php echo escape($_SESSION['name']); ?></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo ucfirst(escape($_SESSION['role'])); ?></p>
                        </div>
                        <i class="fas fa-chevron-right text-gray-400 text-sm"></i>
                    </div>
                </a>
                
                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 overflow-y-auto">
                    <ul class="space-y-1">
                        <li>
                            <a href="<?php echo $base_path; ?>index.php" 
                               class="menu-item flex items-center px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl <?php echo isActive('index.php', $current_page) ? 'active text-primary dark:text-blue-400' : ''; ?>">
                                <i class="fas fa-chart-line mr-3 w-5 text-lg"></i>
                                <span class="font-medium">Dashboard</span>
                            </a>
                        </li>
                        
                        <!-- Leads Section - First -->
                        <?php if (isAdmin()): ?>
                        <?php 
                        $leads_pages = ['add-lead.php', 'view-leads.php', 'lead-details.php', 'edit-lead.php', 'convert-lead.php', 'lead-reports.php'];
                        $leads_active = in_array($current_page, $leads_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('leads')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-user-friends mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Leads</span>
                                </div>
                                <i id="leads-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $leads_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="leads-dropdown" class="mt-1 space-y-1 <?php echo $leads_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/add-lead.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('add-lead.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-user-plus mr-3 w-4 text-sm"></i>
                                        <span>Add Lead</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/view-leads.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('view-leads.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-users mr-3 w-4 text-sm"></i>
                                        <span>View Leads</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Invoices Section - Second -->
                        <?php if (isAdmin()): ?>
                        <?php 
                        $invoices_pages = ['invoices.php', 'invoice-create.php', 'invoice-view.php', 'invoice-pay.php', 'invoice-pdf.php', 'payments.php', 'recurring-invoices.php', 'delete-invoice.php'];
                        $invoices_active = in_array($current_page, $invoices_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('invoices')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-file-invoice mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Invoices</span>
                                </div>
                                <i id="invoices-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $invoices_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="invoices-dropdown" class="mt-1 space-y-1 <?php echo $invoices_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/invoices.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('invoices.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-list mr-3 w-4 text-sm"></i>
                                        <span>All Invoices</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/invoice-create.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('invoice-create.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-plus-circle mr-3 w-4 text-sm"></i>
                                        <span>Create Invoice</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/payments.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('payments.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-money-bill-wave mr-3 w-4 text-sm"></i>
                                        <span>Payments</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/recurring-invoices.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('recurring-invoices.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-redo mr-3 w-4 text-sm"></i>
                                        <span>Recurring</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Tasks Section (Employee Tracking) - Third -->
                        <?php 
                        $tasks_pages = ['add-task.php', 'view-tasks.php', 'task-dashboard.php', 'task-details.php', 'task-reports.php'];
                        $tasks_active = in_array($current_page, $tasks_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('tasks')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-tasks mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Tasks</span>
                                </div>
                                <i id="tasks-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $tasks_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="tasks-dropdown" class="mt-1 space-y-1 <?php echo $tasks_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/add-task.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('add-task.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-plus-circle mr-3 w-4 text-sm"></i>
                                        <span>Create Task</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/view-tasks.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('view-tasks.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-list mr-3 w-4 text-sm"></i>
                                        <span>View Tasks</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/task-dashboard.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('task-dashboard.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-chart-pie mr-3 w-4 text-sm"></i>
                                        <span>Task Dashboard</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        
                        <!-- Expenses Section -->
                        <?php 
                        $expenses_pages = ['add-expense.php', 'view-expenses.php', 'edit-expense.php', 'delete-expense.php', 'approve-expenses.php', 'expense-categories.php'];
                        $expenses_active = in_array($current_page, $expenses_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('expenses')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-wallet mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Expenses</span>
                                </div>
                                <i id="expenses-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $expenses_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="expenses-dropdown" class="mt-1 space-y-1 <?php echo $expenses_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/add-expense.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('add-expense.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-plus-circle mr-3 w-4 text-sm"></i>
                                        <span>Add Expense</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/view-expenses.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('view-expenses.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-list mr-3 w-4 text-sm"></i>
                                        <span>View Expenses</span>
                                    </a>
                                </li>
                                <?php if (isAdmin()): ?>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/approve-expenses.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('approve-expenses.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-check-circle mr-3 w-4 text-sm"></i>
                                        <span>Approve Expenses</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/expense-categories.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('expense-categories.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-tags mr-3 w-4 text-sm"></i>
                                        <span>Categories</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        
                        <!-- Clients Section -->
                        <?php if (isAdmin()): ?>
                        <?php 
                        $clients_pages = ['add-client.php', 'view-clients.php', 'client-details.php', 'client-invoices.php', 'edit-client.php'];
                        $clients_active = in_array($current_page, $clients_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('clients')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-briefcase mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Clients</span>
                                </div>
                                <i id="clients-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $clients_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="clients-dropdown" class="mt-1 space-y-1 <?php echo $clients_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/add-client.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('add-client.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-user-plus mr-3 w-4 text-sm"></i>
                                        <span>Add Client</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/view-clients.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('view-clients.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-list mr-3 w-4 text-sm"></i>
                                        <span>View Clients</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/client-invoices.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('client-invoices.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-file-invoice-dollar mr-3 w-4 text-sm"></i>
                                        <span>Client Invoices</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Reports Section -->
                        <?php if (isAdmin()): ?>
                        <?php 
                        $reports_pages = ['reports.php', 'lead-reports.php', 'task-reports.php'];
                        $reports_active = in_array($current_page, $reports_pages);
                        ?>
                        <li class="pt-4">
                            <button type="button" onclick="toggleDropdown('reports')" class="w-full flex items-center justify-between px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <div class="flex items-center">
                                    <i class="fas fa-chart-bar mr-3 w-5 text-lg"></i>
                                    <span class="font-semibold">Reports</span>
                                </div>
                                <i id="reports-arrow" class="fas fa-chevron-down text-xs transition-transform duration-300 <?php echo $reports_active ? 'rotate-180' : ''; ?>"></i>
                            </button>
                            <ul id="reports-dropdown" class="mt-1 space-y-1 <?php echo $reports_active ? '' : 'hidden'; ?>">
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/reports.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('reports.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-chart-bar mr-3 w-4 text-sm"></i>
                                        <span>Expense Reports</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/lead-reports.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('lead-reports.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-chart-line mr-3 w-4 text-sm"></i>
                                        <span>Lead Reports</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $base_path; ?>pages/task-reports.php" 
                                       class="menu-item flex items-center px-4 py-2.5 ml-4 text-sm text-gray-600 dark:text-gray-400 rounded-lg <?php echo isActive('task-reports.php', $current_page) ? 'active text-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-800'; ?>">
                                        <i class="fas fa-clock mr-3 w-4 text-sm"></i>
                                        <span>Task Reports</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                
                <!-- Profile & Logout -->
                <div class="p-4 border-t border-gray-200/50 dark:border-gray-800/50 space-y-2">
                    <a href="<?php echo $base_path; ?>pages/profile.php" 
                       class="menu-item flex items-center px-4 py-3 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-all">
                        <i class="fas fa-user-circle mr-3 w-5 text-lg"></i>
                        <span class="font-medium">My Profile</span>
                    </a>
                    <a href="<?php echo $base_path; ?>logout.php" 
                       class="menu-item flex items-center px-4 py-3 text-red-600 dark:text-red-400 rounded-xl hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                        <i class="fas fa-sign-out-alt mr-3 w-5 text-lg"></i>
                        <span class="font-medium">Logout</span>
                    </a>
                </div>
            </div>
        </aside>
        
        <!-- Overlay for mobile -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 lg:hidden hidden"></div>
        
        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <!-- Top Bar -->
            <header class="glass-navbar sticky top-0 z-30">
                <div class="flex items-center justify-between h-16 sm:h-20 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center space-x-2 sm:space-x-4 flex-1 min-w-0">
                        <button id="sidebar-toggle" class="lg:hidden p-2 -ml-2 text-gray-600 dark:text-gray-400 hover:text-primary dark:hover:text-blue-400 focus:outline-none transition-colors touch-manipulation">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900 dark:text-white truncate">
                                <?php echo isset($pageTitle) ? escape($pageTitle) : 'Dashboard'; ?>
                            </h2>
                            <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">Welcome back, <?php echo escape($_SESSION['name']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2 sm:space-x-4 flex-shrink-0">
                        <!-- Search Bar - Hidden on mobile -->
                       
                        <!-- Mobile Search Button -->
                        
                        <!-- Notifications Dropdown -->
                        <div class="relative">
                            <button type="button" id="notification-toggle" class="relative p-2 rounded-xl glass-card hover:scale-105 transition-transform touch-manipulation" title="Notifications" aria-label="Notifications">
                                <i class="fas fa-bell text-gray-600 dark:text-gray-400 text-sm sm:text-base"></i>
                                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                            </button>
                            <!-- Notifications Dropdown Menu -->
                            <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-700 z-50 max-h-96 overflow-y-auto">
                                <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Notifications</h3>
                                        <button type="button" id="notification-close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="p-4">
                                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                                        <i class="fas fa-bell-slash text-4xl mb-3 opacity-50"></i>
                                        <p class="text-sm">No new notifications</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Settings Dropdown -->
                        <div class="relative">
                            <button type="button" id="settings-toggle" class="p-2 rounded-xl glass-card hover:scale-105 transition-transform touch-manipulation" title="Settings" aria-label="Settings">
                                <i class="fas fa-cog text-gray-600 dark:text-gray-400 text-sm sm:text-base"></i>
                            </button>
                            <!-- Settings Dropdown Menu -->
                            <div id="settings-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-700 z-50">
                                <div class="p-2">
                                    <a href="<?php echo $base_path; ?>pages/profile.php" class="flex items-center px-4 py-3 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                        <i class="fas fa-user mr-3 w-5"></i>
                                        <span>My Profile</span>
                                    </a>
                                    <button type="button" id="settings-theme-toggle" class="w-full flex items-center px-4 py-3 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                        <i class="fas fa-moon mr-3 w-5" id="settings-theme-icon"></i>
                                        <span id="settings-theme-text">Dark Mode</span>
                                    </button>
                                    <div class="border-t border-gray-200 dark:border-gray-700 my-1"></div>
                                    <a href="<?php echo $base_path; ?>logout.php" class="flex items-center px-4 py-3 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <i class="fas fa-sign-out-alt mr-3 w-5"></i>
                                        <span>Logout</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                       
                    </div>
                </div>
                <!-- Mobile Search Bar -->
                <div id="mobile-search" class="hidden md:hidden px-4 pb-4">
                    <div class="flex items-center space-x-2 px-4 py-2 rounded-xl glass-card text-sm">
                        <i class="fas fa-search text-gray-400"></i>
                        <input type="text" placeholder="Search..." class="flex-1 bg-transparent border-none outline-none text-gray-700 dark:text-gray-300 placeholder-gray-400">
                        <button id="mobile-search-close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 touch-manipulation">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 pb-20 lg:pb-4 bg-gradient-to-br from-white to-gray-50 dark:from-black dark:to-gray-900">
