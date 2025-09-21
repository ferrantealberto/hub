/**
 * WAPower SaaS Admin JavaScript
 * 
 * Main JavaScript functionality for admin dashboard
 * Handles AJAX operations, modals, and interactive elements
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

(function($) {
    'use strict';

    /**
     * WAPower Admin object
     */
    const WAPowerAdmin = {
        
        // Configuration
        config: {
            ajaxUrl: ajaxurl,
            nonce: wapower_admin_vars?.nonce || '',
            strings: wapower_admin_vars?.strings || {}
        },

        // Initialize
        init: function() {
            this.bindEvents();
            this.initializeComponents();
            this.setupAjaxErrorHandling();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Modal events
            $(document).on('click', '.wapower-modal-trigger', this.openModal);
            $(document).on('click', '.wapower-modal-close, .wapower-modal-backdrop', this.closeModal);
            $(document).on('keydown', this.handleModalKeydown);

            // Form events
            $(document).on('submit', '.wapower-ajax-form', this.handleAjaxForm);
            $(document).on('click', '.wapower-delete-item', this.handleDelete);

            // Table events
            $(document).on('click', '.wapower-bulk-action', this.handleBulkAction);
            $(document).on('change', '.wapower-select-all', this.handleSelectAll);

            // Tab events
            $(document).on('click', '.wapower-tabs .tab-item', this.handleTabSwitch);

            // Search and filter events
            $(document).on('input', '.wapower-search-input', this.debounce(this.handleSearch, 300));
            $(document).on('change', '.wapower-filter-select', this.handleFilter);

            // Notification events
            $(document).on('click', '.wapower-notification .close-btn', this.dismissNotification);

            // Copy to clipboard
            $(document).on('click', '.wapower-copy-btn', this.handleCopyToClipboard);

            // Auto-refresh
            if (typeof wapower_admin_vars !== 'undefined' && wapower_admin_vars.auto_refresh) {
                setInterval(this.autoRefresh, wapower_admin_vars.refresh_interval || 300000);
            }
        },

        /**
         * Initialize components
         */
        initializeComponents: function() {
            this.initializeTooltips();
            this.initializeCharts();
            this.initializeDatePickers();
            this.initializeSortables();
        },

        /**
         * Setup global AJAX error handling
         */
        setupAjaxErrorHandling: function() {
            $(document).ajaxError(function(event, xhr, settings, thrownError) {
                if (xhr.status !== 0) { // Ignore aborted requests
                    console.error('AJAX Error:', thrownError, xhr);
                    WAPowerAdmin.showNotification(
                        WAPowerAdmin.config.strings.ajax_error || 'An error occurred. Please try again.',
                        'error'
                    );
                }
            });
        },

        /**
         * Modal Management
         */
        openModal: function(e) {
            e.preventDefault();
            const modalId = $(this).data('modal');
            const $modal = $('#' + modalId);
            
            if ($modal.length) {
                $modal.addClass('active');
                $('body').addClass('wapower-modal-open');
                
                // Focus management
                $modal.find('.wapower-modal-content').focus();
            }
        },

        closeModal: function(e) {
            if (e.type === 'click' && !$(e.target).hasClass('wapower-modal-close') && !$(e.target).hasClass('wapower-modal-backdrop')) {
                return;
            }
            
            $('.wapower-modal.active').removeClass('active');
            $('body').removeClass('wapower-modal-open');
        },

        handleModalKeydown: function(e) {
            if (e.key === 'Escape') {
                WAPowerAdmin.closeModal(e);
            }
        },

        /**
         * AJAX Form Handling
         */
        handleAjaxForm: function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const originalText = $submitBtn.text();
            
            // Disable form and show loading
            $form.find('input, select, textarea, button').prop('disabled', true);
            $submitBtn.html('<span class="wapower-spinner"></span> ' + (WAPowerAdmin.config.strings.loading || 'Loading...'));
            
            // Prepare form data
            const formData = new FormData(this);
            formData.append('action', $form.data('action'));
            formData.append('nonce', WAPowerAdmin.config.nonce);
            
            $.ajax({
                url: WAPowerAdmin.config.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        WAPowerAdmin.showNotification(response.data.message || 'Success!', 'success');
                        
                        // Handle specific actions
                        if (response.data.redirect) {
                            setTimeout(() => {
                                window.location.href = response.data.redirect;
                            }, 1500);
                        } else if (response.data.reload) {
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else if (response.data.close_modal) {
                            WAPowerAdmin.closeModal(e);
                        }
                    } else {
                        WAPowerAdmin.showNotification(response.data || 'An error occurred.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    WAPowerAdmin.showNotification('Network error. Please try again.', 'error');
                },
                complete: function() {
                    // Re-enable form
                    $form.find('input, select, textarea, button').prop('disabled', false);
                    $submitBtn.text(originalText);
                }
            });
        },

        /**
         * Delete Item Handler
         */
        handleDelete: function(e) {
            e.preventDefault();
            
            const $btn = $(this);
            const itemType = $btn.data('type') || 'item';
            const itemId = $btn.data('id');
            const confirmMessage = $btn.data('confirm') || `Are you sure you want to delete this ${itemType}?`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            const $row = $btn.closest('tr, .wapower-card, .wapower-item');
            
            $.ajax({
                url: WAPowerAdmin.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wapower_delete_' + itemType,
                    id: itemId,
                    nonce: WAPowerAdmin.config.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $row.fadeOut(300, function() {
                            $(this).remove();
                        });
                        WAPowerAdmin.showNotification(response.data.message || 'Item deleted successfully.', 'success');
                    } else {
                        WAPowerAdmin.showNotification(response.data || 'Error deleting item.', 'error');
                    }
                }
            });
        },

        /**
         * Bulk Actions Handler
         */
        handleBulkAction: function(e) {
            e.preventDefault();
            
            const action = $('.wapower-bulk-select').val();
            const selectedIds = $('.wapower-item-checkbox:checked').map(function() {
                return $(this).val();
            }).get();
            
            if (!action) {
                WAPowerAdmin.showNotification('Please select an action.', 'warning');
                return;
            }
            
            if (selectedIds.length === 0) {
                WAPowerAdmin.showNotification('Please select items to process.', 'warning');
                return;
            }
            
            if (!confirm(`Are you sure you want to ${action} ${selectedIds.length} item(s)?`)) {
                return;
            }
            
            $.ajax({
                url: WAPowerAdmin.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wapower_bulk_action',
                    bulk_action: action,
                    ids: selectedIds,
                    nonce: WAPowerAdmin.config.nonce
                },
                success: function(response) {
                    if (response.success) {
                        WAPowerAdmin.showNotification(response.data.message, 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        WAPowerAdmin.showNotification(response.data || 'Error processing bulk action.', 'error');
                    }
                }
            });
        },

        /**
         * Select All Handler
         */
        handleSelectAll: function() {
            const isChecked = $(this).prop('checked');
            $('.wapower-item-checkbox').prop('checked', isChecked);
        },

        /**
         * Tab Switching
         */
        handleTabSwitch: function(e) {
            e.preventDefault();
            
            const $tab = $(this);
            const targetTab = $tab.data('tab');
            
            // Update active tab
            $tab.closest('.wapower-tabs').find('.tab-item').removeClass('active');
            $tab.addClass('active');
            
            // Show target content
            $('.wapower-tab-content').removeClass('active');
            $('#' + targetTab).addClass('active');
            
            // Update URL hash
            if (history.pushState) {
                history.pushState(null, null, '#' + targetTab);
            }
        },

        /**
         * Search Functionality
         */
        handleSearch: function() {
            const query = $(this).val();
            const $container = $($(this).data('target'));
            
            if (!$container.length) return;
            
            if (query.length >= 2 || query.length === 0) {
                $.ajax({
                    url: WAPowerAdmin.config.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'wapower_search',
                        query: query,
                        type: $(this).data('search-type'),
                        nonce: WAPowerAdmin.config.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            $container.html(response.data.html);
                        }
                    }
                });
            }
        },

        /**
         * Filter Functionality
         */
        handleFilter: function() {
            const $select = $(this);
            const filterType = $select.data('filter');
            const filterValue = $select.val();
            
            $.ajax({
                url: WAPowerAdmin.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wapower_filter',
                    filter_type: filterType,
                    filter_value: filterValue,
                    nonce: WAPowerAdmin.config.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('.wapower-filterable-content').html(response.data.html);
                    }
                }
            });
        },

        /**
         * Notification System
         */
        showNotification: function(message, type = 'info', duration = 5000) {
            const $notification = $(`
                <div class="wapower-notification wapower-notification-${type}">
                    <span class="message">${message}</span>
                    <button type="button" class="close-btn">&times;</button>
                </div>
            `);
            
            $('#wapower-notifications').append($notification);
            
            // Auto dismiss
            if (duration > 0) {
                setTimeout(() => {
                    $notification.fadeOut(300, function() {
                        $(this).remove();
                    });
                }, duration);
            }
        },

        dismissNotification: function() {
            $(this).closest('.wapower-notification').fadeOut(300, function() {
                $(this).remove();
            });
        },

        /**
         * Copy to Clipboard
         */
        handleCopyToClipboard: function(e) {
            e.preventDefault();
            
            const $btn = $(this);
            const text = $btn.data('copy') || $btn.siblings('input').val() || $btn.prev('input').val();
            
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    WAPowerAdmin.showCopySuccess($btn);
                }).catch(() => {
                    WAPowerAdmin.fallbackCopy(text, $btn);
                });
            } else {
                WAPowerAdmin.fallbackCopy(text, $btn);
            }
        },

        showCopySuccess: function($btn) {
            const originalText = $btn.text();
            $btn.text('Copied!').addClass('copied');
            
            setTimeout(() => {
                $btn.text(originalText).removeClass('copied');
            }, 2000);
        },

        fallbackCopy: function(text, $btn) {
            const $temp = $('<textarea>').val(text).appendTo('body').select();
            
            try {
                document.execCommand('copy');
                WAPowerAdmin.showCopySuccess($btn);
            } catch (err) {
                WAPowerAdmin.showNotification('Copy failed. Please copy manually.', 'error');
            }
            
            $temp.remove();
        },

        /**
         * Initialize Tooltips
         */
        initializeTooltips: function() {
            if (typeof $.fn.tooltip === 'function') {
                $('[data-tooltip]').tooltip({
                    placement: 'top',
                    trigger: 'hover focus'
                });
            }
        },

        /**
         * Initialize Charts
         */
        initializeCharts: function() {
            if (typeof Chart !== 'undefined') {
                $('.wapower-chart').each(function() {
                    const $canvas = $(this);
                    const config = $canvas.data('chart-config');
                    
                    if (config) {
                        new Chart($canvas[0], config);
                    }
                });
            }
        },

        /**
         * Initialize Date Pickers
         */
        initializeDatePickers: function() {
            if (typeof $.fn.datepicker === 'function') {
                $('.wapower-datepicker').datepicker({
                    dateFormat: 'yy-mm-dd',
                    changeMonth: true,
                    changeYear: true
                });
            }
        },

        /**
         * Initialize Sortables
         */
        initializeSortables: function() {
            if (typeof $.fn.sortable === 'function') {
                $('.wapower-sortable').sortable({
                    handle: '.sort-handle',
                    placeholder: 'sort-placeholder',
                    update: function(event, ui) {
                        const ids = $(this).sortable('toArray', { attribute: 'data-id' });
                        
                        $.ajax({
                            url: WAPowerAdmin.config.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'wapower_update_order',
                                ids: ids,
                                type: $(this).data('sortable-type'),
                                nonce: WAPowerAdmin.config.nonce
                            }
                        });
                    }
                });
            }
        },

        /**
         * Auto Refresh
         */
        autoRefresh: function() {
            $('.wapower-auto-refresh').each(function() {
                const $container = $(this);
                const refreshAction = $container.data('refresh-action');
                
                if (refreshAction) {
                    $.ajax({
                        url: WAPowerAdmin.config.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: refreshAction,
                            nonce: WAPowerAdmin.config.nonce
                        },
                        success: function(response) {
                            if (response.success && response.data.html) {
                                $container.html(response.data.html);
                            }
                        }
                    });
                }
            });
        },

        /**
         * Utility Functions
         */
        debounce: function(func, wait, immediate) {
            let timeout;
            return function() {
                const context = this;
                const args = arguments;
                
                const later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                
                const callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                
                if (callNow) func.apply(context, args);
            };
        },

        formatNumber: function(num, decimals = 0) {
            return new Intl.NumberFormat('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }).format(num);
        },

        formatCurrency: function(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },

        formatDate: function(date, options = {}) {
            const defaultOptions = {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            };
            
            return new Intl.DateTimeFormat('en-US', { ...defaultOptions, ...options }).format(new Date(date));
        },

        /**
         * Data Export Functionality
         */
        exportData: function(type, format = 'csv', filters = {}) {
            const params = new URLSearchParams({
                action: 'wapower_export_data',
                export_type: type,
                export_format: format,
                nonce: WAPowerAdmin.config.nonce,
                ...filters
            });
            
            const exportUrl = `${WAPowerAdmin.config.ajaxUrl}?${params}`;
            
            // Create temporary link for download
            const link = document.createElement('a');
            link.href = exportUrl;
            link.download = `wapower-${type}-export.${format}`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        /**
         * Real-time Updates
         */
        initializeRealTimeUpdates: function() {
            if (typeof EventSource !== 'undefined' && wapower_admin_vars.real_time_updates) {
                const eventSource = new EventSource(wapower_admin_vars.sse_endpoint);
                
                eventSource.onmessage = function(event) {
                    const data = JSON.parse(event.data);
                    WAPowerAdmin.handleRealTimeUpdate(data);
                };
                
                eventSource.onerror = function() {
                    console.warn('Real-time updates connection lost');
                };
            }
        },

        handleRealTimeUpdate: function(data) {
            switch (data.type) {
                case 'notification':
                    this.showNotification(data.message, data.level || 'info');
                    break;
                case 'stats_update':
                    this.updateStatsDisplay(data.stats);
                    break;
                case 'activity_update':
                    this.updateActivityFeed(data.activity);
                    break;
            }
        },

        updateStatsDisplay: function(stats) {
            Object.keys(stats).forEach(key => {
                const $element = $(`.stat-${key} .stat-number`);
                if ($element.length) {
                    $element.text(this.formatNumber(stats[key]));
                }
            });
        },

        updateActivityFeed: function(activity) {
            const $feed = $('.wapower-activity-feed');
            if ($feed.length) {
                $feed.prepend(`
                    <div class="activity-item new-activity">
                        <div class="activity-icon ${activity.type}">
                            <span class="dashicons dashicons-${activity.icon}"></span>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">${activity.title}</div>
                            <div class="activity-description">${activity.description}</div>
                            <div class="activity-time">Just now</div>
                        </div>
                    </div>
                `);
                
                // Remove the highlight after a few seconds
                setTimeout(() => {
                    $feed.find('.new-activity').removeClass('new-activity');
                }, 3000);
                
                // Keep only the latest 10 items
                $feed.find('.activity-item:gt(9)').remove();
            }
        }
    };

    /**
     * Statistics Dashboard specific functionality
     */
    const WAPowerStats = {
        
        init: function() {
            this.initializeCharts();
            this.bindEvents();
        },

        bindEvents: function() {
            $(document).on('change', '.stats-date-range', this.handleDateRangeChange);
            $(document).on('click', '.export-stats-btn', this.handleExport);
            $(document).on('click', '.refresh-stats-btn', this.refreshStats);
        },

        handleDateRangeChange: function() {
            const range = $(this).val();
            const $form = $(this).closest('form');
            
            if (range === 'custom') {
                $form.find('.custom-date-inputs').show();
            } else {
                $form.find('.custom-date-inputs').hide();
                $form.submit();
            }
        },

        handleExport: function(e) {
            e.preventDefault();
            
            const format = $(this).data('format') || 'csv';
            const dateRange = $('.stats-date-range').val();
            const customStart = $('input[name="start_date"]').val();
            const customEnd = $('input[name="end_date"]').val();
            
            WAPowerAdmin.exportData('stats', format, {
                date_range: dateRange,
                start_date: customStart,
                end_date: customEnd
            });
        },

        refreshStats: function(e) {
            e.preventDefault();
            window.location.reload();
        },

        initializeCharts: function() {
            // Initialize Chart.js charts if available
            if (typeof Chart !== 'undefined') {
                this.initActivityChart();
                this.initUsageChart();
                this.initPerformanceChart();
            }
        },

        initActivityChart: function() {
            const $canvas = $('#activity-chart');
            if (!$canvas.length) return;
            
            const data = $canvas.data('chart-data');
            if (!data) return;
            
            new Chart($canvas[0], {
                type: 'line',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        },

        initUsageChart: function() {
            const $canvas = $('#usage-chart');
            if (!$canvas.length) return;
            
            const data = $canvas.data('chart-data');
            if (!data) return;
            
            new Chart($canvas[0], {
                type: 'doughnut',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        },

        initPerformanceChart: function() {
            const $canvas = $('#performance-chart');
            if (!$canvas.length) return;
            
            const data = $canvas.data('chart-data');
            if (!data) return;
            
            new Chart($canvas[0], {
                type: 'bar',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    };

    /**
     * Initialize everything when DOM is ready
     */
    $(document).ready(function() {
        // Create notification container if it doesn't exist
        if (!$('#wapower-notifications').length) {
            $('body').append('<div id="wapower-notifications"></div>');
        }
        
        // Initialize main admin functionality
        WAPowerAdmin.init();
        
        // Initialize stats functionality if on stats page
        if ($('.wapower-stats').length) {
            WAPowerStats.init();
        }
        
        // Initialize real-time updates if enabled
        if (typeof wapower_admin_vars !== 'undefined' && wapower_admin_vars.real_time_updates) {
            WAPowerAdmin.initializeRealTimeUpdates();
        }
        
        // Handle tab switching based on URL hash
        if (window.location.hash) {
            const tab = window.location.hash.substring(1);
            $('.wapower-tabs .tab-item[data-tab="' + tab + '"]').click();
        }
    });

    // Export to global scope for external access
    window.WAPowerAdmin = WAPowerAdmin;
    window.WAPowerStats = WAPowerStats;

})(jQuery);