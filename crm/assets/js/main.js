// Main JavaScript file for Agency CRM - Expense Tracking Module
// Using jQuery for AJAX operations

// Wait for jQuery and DOM to be ready
$(document).ready(function() {
    // Initialize all components
    initTheme();
    initSidebar();
    initMobileSearch();
    initTimeUpdates();
    initAutoHideAlerts();
    initFileValidation();
    initFormValidation();
    initAjaxForms();
    initAjaxDelete();
    initAjaxFilters();
    initAjaxSearch();
    initNumberFormatting();
});

// ==================== THEME MANAGEMENT ====================
function initTheme() {
    const getTheme = () => {
        const theme = localStorage.getItem('theme');
        return theme || 'light';
    };
    
    const setTheme = (theme) => {
        if (theme === 'dark') {
            $('html').addClass('dark');
            localStorage.setItem('theme', 'dark');
        } else {
            $('html').removeClass('dark');
            localStorage.setItem('theme', 'light');
        }
        updateThemeIcon(theme);
    };
    
    const updateThemeIcon = (theme) => {
        const $themeIcon = $('#theme-icon');
        if ($themeIcon.length) {
            if (theme === 'dark') {
                $themeIcon.removeClass('fa-moon').addClass('fa-sun');
            } else {
                $themeIcon.removeClass('fa-sun').addClass('fa-moon');
            }
        }
    };
    
    // Initialize theme on page load
        const theme = getTheme();
        setTheme(theme);
    
    // Theme toggle button
    $('#theme-toggle').on('click', function() {
        const currentTheme = getTheme();
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    });
    
    // Make toggleTheme available globally
    window.toggleTheme = () => {
        const currentTheme = getTheme();
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    };
}

// ==================== SIDEBAR MANAGEMENT ====================
function initSidebar() {
    const $sidebar = $('#sidebar');
    const $sidebarToggle = $('#sidebar-toggle');
    const $sidebarClose = $('#sidebar-close');
    const $sidebarOverlay = $('#sidebar-overlay');
    const $mobileFooter = $('#mobile-footer');
    
    // Helper function to check if mobile view
    const isMobile = () => $(window).width() < 1024;
    
    // Helper function to hide footer on mobile when sidebar is open
    const toggleFooter = (sidebarOpen) => {
        if (isMobile() && $mobileFooter.length) {
            if (sidebarOpen) {
                $mobileFooter.addClass('translate-y-full');
            } else {
                $mobileFooter.removeClass('translate-y-full');
            }
        } else if ($mobileFooter.length) {
            // On desktop, ensure footer is visible (if applicable)
            $mobileFooter.removeClass('translate-y-full');
        }
    };
    
    $sidebarToggle.on('click', function() {
        $sidebar.removeClass('-translate-x-full');
        $sidebarOverlay.removeClass('hidden');
        toggleFooter(true); // Hide footer when sidebar opens
    });
    
    $sidebarClose.on('click', function() {
        $sidebar.addClass('-translate-x-full');
        $sidebarOverlay.addClass('hidden');
        toggleFooter(false); // Show footer when sidebar closes
    });
    
    $sidebarOverlay.on('click', function() {
        $sidebar.addClass('-translate-x-full');
        $sidebarOverlay.addClass('hidden');
        toggleFooter(false); // Show footer when sidebar closes
    });
    
    // Close sidebar when clicking a link on mobile
    $sidebar.find('a').on('click', function() {
        if (isMobile()) {
            $sidebar.addClass('-translate-x-full');
            $sidebarOverlay.addClass('hidden');
            toggleFooter(false); // Show footer when sidebar closes
        }
    });
    
    // Handle window resize
    $(window).on('resize', function() {
        if ($(window).width() >= 1024) {
            $sidebar.removeClass('-translate-x-full');
            $sidebarOverlay.addClass('hidden');
            toggleFooter(false); // Ensure footer is visible on desktop
        } else {
            // On mobile resize, check sidebar state and update footer accordingly
            const isSidebarOpen = !$sidebar.hasClass('-translate-x-full');
            toggleFooter(isSidebarOpen);
        }
    });
}
    
// ==================== MOBILE SEARCH ====================
function initMobileSearch() {
    const $mobileSearchToggle = $('#mobile-search-toggle');
    const $mobileSearch = $('#mobile-search');
    const $mobileSearchClose = $('#mobile-search-close');
    
    $mobileSearchToggle.on('click', function() {
        $mobileSearch.toggleClass('hidden');
        const $searchInput = $mobileSearch.find('input');
        if ($searchInput.length && !$mobileSearch.hasClass('hidden')) {
            setTimeout(() => $searchInput.focus(), 100);
        }
    });
    
    $mobileSearchClose.on('click', function() {
        $mobileSearch.addClass('hidden');
    });
}

// ==================== TIME UPDATES ====================
function initTimeUpdates() {
    function updateTime() {
        const $timeElement = $('#current-time');
        if ($timeElement.length) {
            const now = new Date();
            $timeElement.text(now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            }));
        }
    }
    updateTime();
    setInterval(updateTime, 1000);
}

// ==================== AUTO-HIDE ALERTS ====================
function initAutoHideAlerts() {
    $('.bg-green-100, .bg-red-100, .bg-yellow-100, .bg-blue-100').each(function() {
        const $alert = $(this);
        setTimeout(function() {
            $alert.css('transition', 'opacity 0.5s').css('opacity', '0');
            setTimeout(() => $alert.remove(), 500);
        }, 5000);
    });
}

// ==================== FILE VALIDATION ====================
function initFileValidation() {
    $('input[type="file"]').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const maxSize = 5 * 1024 * 1024; // 5MB
                const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
                
                if (file.size > maxSize) {
                showAlert('File size exceeds 5MB limit.', 'error');
                $(this).val('');
                    return;
                }
                
                if (!allowedTypes.includes(file.type)) {
                showAlert('Invalid file type. Only PDF, JPG, and PNG files are allowed.', 'error');
                $(this).val('');
                    return;
                }
            }
        });
}

// ==================== FORM VALIDATION ====================
function initFormValidation() {
    $('form').on('submit', function(e) {
        const $form = $(this);
        const $requiredFields = $form.find('[required]');
            let isValid = true;
            
        $requiredFields.each(function() {
            const $field = $(this);
            if (!$field.val().trim()) {
                    isValid = false;
                $field.addClass('border-red-500');
                } else {
                $field.removeClass('border-red-500');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            showAlert('Please fill in all required fields.', 'error');
        }
    });
}

// ==================== NUMBER FORMATTING ====================
function initNumberFormatting() {
    $('input[type="number"][step="0.01"]').on('blur', function() {
        const value = parseFloat($(this).val());
        if (value && value > 0) {
            $(this).val(value.toFixed(2));
        }
    });
}

// ==================== AJAX HELPER FUNCTIONS ====================
const AjaxHelper = {
    // Base URL helper
    getBaseUrl: function() {
        return window.BASE_URL || '';
    },
    
    // Show loading spinner
    showLoading: function($element) {
        if ($element) {
            $element.prop('disabled', true).addClass('opacity-50 cursor-not-allowed');
            const $spinner = $('<i class="fas fa-spinner fa-spin ml-2"></i>');
            $element.append($spinner);
        }
    },
    
    // Hide loading spinner
    hideLoading: function($element) {
        if ($element) {
            $element.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
            $element.find('.fa-spinner').remove();
        }
    },
    
    // Show alert message
    showAlert: function(message, type = 'success', duration = 5000) {
        const alertClass = type === 'error' ? 'bg-red-100 dark:bg-red-900 border-red-400 dark:border-red-700 text-red-700 dark:text-red-300' :
                          type === 'warning' ? 'bg-yellow-100 dark:bg-yellow-900 border-yellow-400 dark:border-yellow-700 text-yellow-700 dark:text-yellow-300' :
                          'bg-green-100 dark:bg-green-900 border-green-400 dark:border-green-700 text-green-700 dark:text-green-300';
        
        const icon = type === 'error' ? 'fa-exclamation-circle' :
                    type === 'warning' ? 'fa-exclamation-triangle' :
                    'fa-check-circle';
        
        const $alert = $(`
            <div class="${alertClass} border px-4 py-3 rounded relative mb-4" role="alert">
                <div class="flex items-center">
                    <i class="fas ${icon} mr-2"></i>
                    <span>${message}</span>
                </div>
            </div>
        `);
        
        // Insert at the top of main content or a specific container
        const $container = $('main').first() || $('body');
        $container.prepend($alert);
        
        // Auto-hide after duration
        setTimeout(() => {
            $alert.css('transition', 'opacity 0.5s').css('opacity', '0');
            setTimeout(() => $alert.remove(), 500);
        }, duration);
    },
    
    // AJAX POST request
    post: function(url, data, options = {}) {
        const defaults = {
            showLoading: true,
            showAlert: true,
            redirect: null,
            callback: null,
            errorCallback: null
        };
        const opts = $.extend({}, defaults, options);
        
        const $button = opts.loadingElement || null;
        
        return $.ajax({
            url: url,
            type: 'POST',
            data: data,
            dataType: 'json',
            beforeSend: function() {
                if (opts.showLoading && $button) {
                    AjaxHelper.showLoading($button);
                }
            },
            success: function(response) {
                if (opts.showLoading && $button) {
                    AjaxHelper.hideLoading($button);
                }
                
                if (response.success) {
                    if (opts.showAlert) {
                        AjaxHelper.showAlert(response.message || 'Operation completed successfully!', 'success');
                    }
                    
                    if (opts.redirect) {
                        setTimeout(() => {
                            window.location.href = opts.redirect;
                        }, 1000);
                    } else if (opts.callback) {
                        opts.callback(response);
                    }
                } else {
                    if (opts.showAlert) {
                        AjaxHelper.showAlert(response.error || response.message || 'Operation failed!', 'error');
                    }
                    if (opts.errorCallback) {
                        opts.errorCallback(response);
                    }
                }
            },
            error: function(xhr, status, error) {
                if (opts.showLoading && $button) {
                    AjaxHelper.hideLoading($button);
                }
                
                const errorMsg = xhr.responseJSON?.error || xhr.responseJSON?.message || error || 'An error occurred!';
                if (opts.showAlert) {
                    AjaxHelper.showAlert(errorMsg, 'error');
                }
                if (opts.errorCallback) {
                    opts.errorCallback({ error: errorMsg });
                }
            }
        });
    },
    
    // AJAX GET request
    get: function(url, options = {}) {
        const defaults = {
            showLoading: true,
            callback: null,
            errorCallback: null
        };
        const opts = $.extend({}, defaults, options);
        
        return $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (opts.callback) {
                    opts.callback(response);
                }
            },
            error: function(xhr, status, error) {
                const errorMsg = xhr.responseJSON?.error || error || 'An error occurred!';
                if (opts.errorCallback) {
                    opts.errorCallback({ error: errorMsg });
                } else {
                    AjaxHelper.showAlert(errorMsg, 'error');
                }
            }
        });
    },
    
    // Form data to object
    formToObject: function($form) {
        const formData = {};
        $form.serializeArray().forEach(function(item) {
            if (formData[item.name]) {
                if (Array.isArray(formData[item.name])) {
                    formData[item.name].push(item.value);
                } else {
                    formData[item.name] = [formData[item.name], item.value];
                }
            } else {
                formData[item.name] = item.value;
            }
        });
        
        // Handle file inputs
        $form.find('input[type="file"]').each(function() {
            const $input = $(this);
            if ($input[0].files.length > 0) {
                formData[$input.attr('name')] = $input[0].files[0];
            }
        });
        
        return formData;
    }
};

// Make AjaxHelper globally available
window.AjaxHelper = AjaxHelper;
window.showAlert = function(message, type) {
    AjaxHelper.showAlert(message, type);
};

// ==================== AJAX FORMS ====================
function initAjaxForms() {
    // Forms with data-ajax attribute
    $('form[data-ajax="true"]').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const action = $form.attr('action') || window.location.href;
        const method = $form.attr('method') || 'POST';
        const redirect = $form.data('redirect');
        const callback = $form.data('callback');
        const $submitBtn = $form.find('button[type="submit"], input[type="submit"]');
        
        // Handle file uploads
        const formData = new FormData($form[0]);
        
        $.ajax({
            url: action,
            type: method,
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                AjaxHelper.showLoading($submitBtn);
            },
            success: function(response) {
                AjaxHelper.hideLoading($submitBtn);
                
                if (response.success) {
                    AjaxHelper.showAlert(response.message || 'Operation completed successfully!', 'success');
                    
                    if (redirect) {
                        setTimeout(() => {
                            window.location.href = redirect;
                        }, 1000);
                    } else if (callback && window[callback]) {
                        window[callback](response);
                    } else if (!redirect && !callback) {
                        // Reload page after 1 second
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    AjaxHelper.showAlert(response.error || response.message || 'Operation failed!', 'error');
                }
            },
            error: function(xhr) {
                AjaxHelper.hideLoading($submitBtn);
                const errorMsg = xhr.responseJSON?.error || xhr.responseJSON?.message || 'An error occurred!';
                AjaxHelper.showAlert(errorMsg, 'error');
            }
        });
    });
}

// ==================== AJAX DELETE ====================
function initAjaxDelete() {
    // Delete buttons with data-ajax-delete attribute
    $('[data-ajax-delete]').on('click', function(e) {
        e.preventDefault();
        
        const $btn = $(this);
        const url = $btn.data('ajax-delete');
        const confirmMsg = $btn.data('confirm') || 'Are you sure you want to delete this item?';
        const redirect = $btn.data('redirect');
        
        if (!confirm(confirmMsg)) {
            return;
        }
        
        AjaxHelper.post(url, {}, {
            showLoading: true,
            loadingElement: $btn,
            redirect: redirect,
            showAlert: true
    });
});
}

// ==================== AJAX FILTERS ====================
function initAjaxFilters() {
    // Filter forms with data-ajax-filter attribute
    $('form[data-ajax-filter="true"]').on('change', 'select, input', function() {
        const $form = $(this).closest('form');
        const url = $form.attr('action') || window.location.href;
        const formData = $form.serialize();
        
        $.ajax({
            url: url,
            type: 'GET',
            data: formData,
            success: function(response) {
                if (response.html) {
                    // Update content area
                    const $target = $($form.data('target') || '#filter-results');
                    $target.html(response.html);
                    
                    // Re-initialize any components in the new content
                    initAjaxDelete();
                    initAjaxForms();
                }
            }
        });
    });
}

// ==================== AJAX SEARCH ====================
function initAjaxSearch() {
    let searchTimeout;
    
    // Search inputs with data-ajax-search attribute
    $('input[data-ajax-search]').on('input', function() {
        const $input = $(this);
        const url = $input.data('ajax-search');
        const searchTerm = $input.val();
        const minLength = $input.data('min-length') || 2;
        
        clearTimeout(searchTimeout);
        
        if (searchTerm.length < minLength) {
            return;
        }
        
        searchTimeout = setTimeout(function() {
            $.ajax({
                url: url,
                type: 'GET',
                data: { search: searchTerm },
                dataType: 'json',
                success: function(response) {
                    if (response.html) {
                        const $target = $($input.data('target') || '#search-results');
                        $target.html(response.html);
                        
                        // Re-initialize components
                        initAjaxDelete();
                        initAjaxForms();
                    }
                }
            });
        }, 500); // Debounce 500ms
    });
}

// ==================== DASHBOARD AUTO-REFRESH ====================
function initDashboardRefresh() {
    // Auto-refresh dashboard data every 30 seconds
    if ($('#dashboard-auto-refresh').length) {
        setInterval(function() {
            const url = window.location.href;
            $.ajax({
                url: url,
                type: 'GET',
                data: { ajax: 1 },
                dataType: 'json',
                success: function(response) {
                    if (response.html) {
                        // Update specific sections
                        if (response.kpis) {
                            $('#kpi-cards').html(response.kpis);
                        }
                        if (response.charts) {
                            // Update charts if needed
                        }
                    }
                }
            });
        }, 30000); // 30 seconds
    }
}

// Initialize dashboard refresh if on dashboard
if ($('#dashboard-auto-refresh').length) {
    initDashboardRefresh();
}

// ==================== EXPORT TO CSV ====================
function exportToCSV(data, filename) {
    const csv = convertToCSV(data);
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', filename);
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

function convertToCSV(data) {
    if (!data || data.length === 0) return '';
    
    const headers = Object.keys(data[0]);
    const rows = data.map(row => headers.map(header => {
        const value = row[header];
        return typeof value === 'string' && value.includes(',') ? `"${value}"` : value;
    }));
    
    return [headers.join(','), ...rows.map(row => row.join(','))].join('\n');
}

// Make export function globally available
window.exportToCSV = exportToCSV;
