/**
 * WAPower SaaS Tenant JavaScript
 * 
 * JavaScript functionality for tenant dashboard and features
 * Handles form builder, trigger management, and dashboard interactions
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

(function($) {
    'use strict';

    /**
     * WAPower Tenant object
     */
    const WAPowerTenant = {
        
        // Configuration
        config: {
            ajaxUrl: ajaxurl,
            nonce: wapower_tenant_vars?.nonce || '',
            strings: wapower_tenant_vars?.strings || {}
        },

        // Initialize
        init: function() {
            this.bindEvents();
            this.initializeComponents();
            this.setupAutoRefresh();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Modal events
            $(document).on('click', '.open-modal, .wapower-modal-trigger', this.openModal);
            $(document).on('click', '.close-modal, .wapower-modal-close', this.closeModal);
            $(document).on('click', '.wapower-modal', this.handleModalBackdrop);
            $(document).on('keydown', this.handleEscapeKey);

            // Copy functionality
            $(document).on('click', '.copy-webhook-btn, .copy-url-btn', this.handleCopyToClipboard);

            // QR Code generation
            $(document).on('click', '.generate-qr-btn', this.handleQRGeneration);

            // Auto-refresh dashboard stats
            this.initAutoRefresh();
        },

        /**
         * Initialize components
         */
        initializeComponents: function() {
            this.initializeTooltips();
            this.initializeCharts();
            this.initializeDatePickers();
        },

        /**
         * Setup auto refresh for dashboard
         */
        setupAutoRefresh: function() {
            if ($('.wapower-tenant-dashboard').length && wapower_tenant_vars?.auto_refresh) {
                setInterval(() => {
                    this.refreshDashboardStats();
                }, wapower_tenant_vars.refresh_interval || 30000);
            }
        },

        /**
         * Modal Management
         */
        openModal: function(e) {
            e.preventDefault();
            
            let modalId;
            if ($(this).data('modal')) {
                modalId = $(this).data('modal');
            } else if ($(this).attr('href') && $(this).attr('href').startsWith('#')) {
                modalId = $(this).attr('href').substring(1);
            }
            
            if (modalId) {
                const $modal = $('#' + modalId);
                if ($modal.length) {
                    $modal.fadeIn(300);
                    $('body').addClass('modal-open');
                }
            }
        },

        closeModal: function(e) {
            e.preventDefault();
            $('.wapower-modal').fadeOut(300);
            $('body').removeClass('modal-open');
        },

        handleModalBackdrop: function(e) {
            if (e.target === this) {
                WAPowerTenant.closeModal(e);
            }
        },

        handleEscapeKey: function(e) {
            if (e.key === 'Escape') {
                WAPowerTenant.closeModal(e);
            }
        },

        /**
         * Copy to Clipboard functionality
         */
        handleCopyToClipboard: function(e) {
            e.preventDefault();
            
            const $btn = $(this);
            let textToCopy;
            
            // Try different methods to get the text
            if ($btn.data('clipboard-target')) {
                textToCopy = $($btn.data('clipboard-target')).val();
            } else if ($btn.siblings('input').length) {
                textToCopy = $btn.siblings('input').first().val();
            } else if ($btn.prev('input').length) {
                textToCopy = $btn.prev('input').val();
            } else if ($btn.data('copy-text')) {
                textToCopy = $btn.data('copy-text');
            }
            
            if (!textToCopy) {
                WAPowerTenant.showNotification('Nothing to copy', 'warning');
                return;
            }
            
            // Modern clipboard API
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    WAPowerTenant.showCopySuccess($btn);
                }).catch(() => {
                    WAPowerTenant.fallbackCopy(textToCopy, $btn);
                });
            } else {
                // Fallback method
                WAPowerTenant.fallbackCopy(textToCopy, $btn);
            }
        },

        showCopySuccess: function($btn) {
            const originalText = $btn.text();
            $btn.text(WAPowerTenant.config.strings.copied || 'Copied!')
                .addClass('copied');
            
            setTimeout(() => {
                $btn.text(originalText).removeClass('copied');
            }, 2000);
        },

        fallbackCopy: function(text, $btn) {
            // Create temporary textarea
            const $temp = $('<textarea>')
                .val(text)
                .appendTo('body')
                .select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    WAPowerTenant.showCopySuccess($btn);
                } else {
                    throw new Error('Copy command failed');
                }
            } catch (err) {
                console.error('Fallback copy failed:', err);
                WAPowerTenant.showNotification('Copy failed. Please copy manually.', 'error');
            } finally {
                $temp.remove();
            }
        },

        /**
         * QR Code Generation
         */
        handleQRGeneration: function(e) {
            e.preventDefault();
            
            const $btn = $(this);
            const formUrl = $btn.data('form-url');
            
            if (!formUrl) {
                WAPowerTenant.showNotification('No URL specified for QR code', 'error');
                return;
            }
            
            // Use QR Server API for generating QR code
            const qrSize = $btn.data('qr-size') || '300x300';
            const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=${qrSize}&data=${encodeURIComponent(formUrl)}`;
            
            // Create download link
            const link = document.createElement('a');
            link.href = qrUrl;
            link.download = 'qr-code.png';
            link.target = '_blank';
            
            // Trigger download
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            WAPowerTenant.showNotification('QR Code download started', 'success');
        },

        /**
         * Dashboard Stats Refresh
         */
        refreshDashboardStats: function() {
            $.ajax({
                url: WAPowerTenant.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wapower_refresh_tenant_stats',
                    nonce: WAPowerTenant.config.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        WAPowerTenant.updateStatsDisplay(response.data);
                    }
                },
                error: function() {
                    // Silently fail for auto-refresh
                }
            });
        },

        updateStatsDisplay: function(stats) {
            // Update stat numbers
            Object.keys(stats).forEach(key => {
                const $statNumber = $(`.stat-${key} .stat-number, .stat-card.${key} .stat-number`);
                if ($statNumber.length && stats[key] !== undefined) {
                    $statNumber.text(WAPowerTenant.formatNumber(stats[key]));
                }
            });
            
            // Update progress bars if present
            if (stats.usage_percentages) {
                Object.keys(stats.usage_percentages).forEach(key => {
                    const $progressFill = $(`.progress-${key} .progress-fill`);
                    if ($progressFill.length) {
                        $progressFill.css('width', stats.usage_percentages[key] + '%');
                    }
                });
            }
        },

        /**
         * Notification System
         */
        showNotification: function(message, type = 'info', duration = 5000) {
            // Remove existing notifications
            $('.wapower-notification').remove();
            
            const $notification = $(`
                <div class="wapower-notification wapower-notification-${type}" style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${this.getNotificationColor(type)};
                    color: white;
                    padding: 15px 20px;
                    border-radius: 5px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 100001;
                    max-width: 300px;
                    font-size: 14px;
                    font-weight: 500;
                ">
                    ${message}
                    <button type="button" class="close-notification" style="
                        background: none;
                        border: none;
                        color: white;
                        font-size: 18px;
                        margin-left: 10px;
                        cursor: pointer;
                        float: right;
                        line-height: 1;
                    ">&times;</button>
                </div>
            `);
            
            $('body').append($notification);
            
            // Auto remove after duration
            if (duration > 0) {
                setTimeout(() => {
                    $notification.fadeOut(300, function() {
                        $(this).remove();
                    });
                }, duration);
            }
            
            // Manual close
            $notification.find('.close-notification').on('click', function() {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            });
        },

        getNotificationColor: function(type) {
            const colors = {
                'success': '#46b450',
                'error': '#d63638',
                'warning': '#f56e28',
                'info': '#0073aa'
            };
            return colors[type] || colors.info;
        },

        /**
         * Initialize tooltips
         */
        initializeTooltips: function() {
            // Simple tooltip implementation
            $('[data-tooltip], [title]').each(function() {
                const $el = $(this);
                const tooltipText = $el.data('tooltip') || $el.attr('title');
                
                if (tooltipText) {
                    $el.removeAttr('title'); // Remove default browser tooltip
                    
                    $el.on('mouseenter', function(e) {
                        const $tooltip = $(`
                            <div class="wapower-tooltip" style="
                                position: absolute;
                                background: rgba(0,0,0,0.8);
                                color: white;
                                padding: 8px 12px;
                                border-radius: 4px;
                                font-size: 12px;
                                z-index: 100000;
                                pointer-events: none;
                                white-space: nowrap;
                                max-width: 200px;
                            ">${tooltipText}</div>
                        `);
                        
                        $('body').append($tooltip);
                        
                        // Position tooltip
                        const rect = this.getBoundingClientRect();
                        $tooltip.css({
                            top: rect.top - $tooltip.outerHeight() - 5,
                            left: rect.left + (rect.width / 2) - ($tooltip.outerWidth() / 2)
                        });
                    });
                    
                    $el.on('mouseleave', function() {
                        $('.wapower-tooltip').remove();
                    });
                }
            });
        },

        /**
         * Initialize charts if Chart.js is available
         */
        initializeCharts: function() {
            if (typeof Chart !== 'undefined') {
                // Activity chart for stats page
                const $activityChart = $('#activity-chart');
                if ($activityChart.length) {
                    this.initActivityChart($activityChart);
                }
                
                // Usage chart for dashboard
                const $usageChart = $('#usage-chart');
                if ($usageChart.length) {
                    this.initUsageChart($usageChart);
                }
            }
        },

        initActivityChart: function($canvas) {
            const chartData = $canvas.data('chart-data');
            if (!chartData) return;
            
            new Chart($canvas[0], {
                type: 'line',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false // We show custom legend
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#e0e0e0'
                            }
                        },
                        x: {
                            grid: {
                                color: '#e0e0e0'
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

        initUsageChart: function($canvas) {
            const chartData = $canvas.data('chart-data');
            if (!chartData) return;
            
            new Chart($canvas[0], {
                type: 'doughnut',
                data: chartData,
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

        /**
         * Initialize date pickers
         */
        initializeDatePickers: function() {
            // Simple date picker for browsers that don't support HTML5 date input
            if (!this.supportsDateInput()) {
                $('input[type="date"]').each(function() {
                    $(this).attr('type', 'text').attr('placeholder', 'YYYY-MM-DD');
                });
            }
        },

        supportsDateInput: function() {
            const input = document.createElement('input');
            input.setAttribute('type', 'date');
            return input.type === 'date';
        },

        /**
         * Initialize auto refresh
         */
        initAutoRefresh: function() {
            // Only auto-refresh on dashboard pages
            if ($('.wapower-tenant-dashboard, .wapower-stats').length) {
                // Refresh every 30 seconds by default
                setInterval(() => {
                    // Only refresh if page is visible
                    if (!document.hidden) {
                        this.refreshDashboardStats();
                    }
                }, 30000);
            }
        },

        /**
         * Utility functions
         */
        formatNumber: function(num) {
            if (num === null || num === undefined) return '0';
            return new Intl.NumberFormat().format(num);
        },

        formatCurrency: function(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },

        formatDate: function(date) {
            return new Intl.DateTimeFormat('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            }).format(new Date(date));
        },

        formatTime: function(date) {
            return new Intl.DateTimeFormat('en-US', {
                hour: '2-digit',
                minute: '2-digit'
            }).format(new Date(date));
        },

        /**
         * AJAX Helper
         */
        ajaxRequest: function(action, data = {}, options = {}) {
            const defaultOptions = {
                url: this.config.ajaxUrl,
                type: 'POST',
                data: {
                    action: action,
                    nonce: this.config.nonce,
                    ...data
                },
                dataType: 'json'
            };
            
            return $.ajax({ ...defaultOptions, ...options });
        },

        /**
         * Local Storage Helper
         */
        storage: {
            set: function(key, value) {
                try {
                    localStorage.setItem('wapower_' + key, JSON.stringify(value));
                } catch (e) {
                    // localStorage not available
                }
            },
            
            get: function(key, defaultValue = null) {
                try {
                    const item = localStorage.getItem('wapower_' + key);
                    return item ? JSON.parse(item) : defaultValue;
                } catch (e) {
                    return defaultValue;
                }
            },
            
            remove: function(key) {
                try {
                    localStorage.removeItem('wapower_' + key);
                } catch (e) {
                    // localStorage not available
                }
            }
        }
    };

    /**
     * Trigger Management functionality
     */
    const WAPowerTriggers = {
        
        init: function() {
            if (!$('.wapower-responder').length) return;
            
            this.bindEvents();
            this.loadSavedForms();
        },

        bindEvents: function() {
            // Add/Edit trigger
            $(document).on('click', '#add-trigger-btn, #add-first-trigger, .edit-trigger', this.openTriggerModal);
            
            // Delete trigger
            $(document).on('click', '.delete-trigger', this.deleteTrigger);
            
            // Form submission
            $(document).on('submit', '#trigger-form', this.saveTrigger);
        },

        openTriggerModal: function(e) {
            e.preventDefault();
            
            const isEdit = $(this).hasClass('edit-trigger');
            const $modal = $('#trigger-modal');
            
            if (isEdit) {
                const triggerId = $(this).closest('.trigger-card').data('trigger-id');
                WAPowerTriggers.loadTriggerData(triggerId);
                $modal.find('#modal-title').text('Edit Trigger');
            } else {
                WAPowerTriggers.resetTriggerForm();
                $modal.find('#modal-title').text('Add New Trigger');
            }
            
            $modal.fadeIn(300);
        },

        loadTriggerData: function(triggerId) {
            WAPowerTenant.ajaxRequest('wapower_get_trigger', { trigger_id: triggerId })
                .done(function(response) {
                    if (response.success && response.data) {
                        WAPowerTriggers.populateTriggerForm(response.data);
                    }
                });
        },

        populateTriggerForm: function(trigger) {
            $('#trigger_id').val(trigger.id);
            $('#trigger_name').val(trigger.name);
            $('#trigger_type').val(trigger.trigger_type);
            $('#keywords').val(trigger.keywords);
            $('#response_message').val(trigger.response_message);
            $('#response_delay').val(trigger.response_delay || 0);
            $('#media_url').val(trigger.media_url);
            $('#frequency_limit').val(trigger.frequency_limit || 0);
            $('#start_time').val(trigger.start_time);
            $('#end_time').val(trigger.end_time);
            $('#is_active').prop('checked', trigger.is_active == 1);
            $('#stop_processing').prop('checked', trigger.stop_processing == 1);
            
            // Handle days of week
            $('input[name="days_of_week[]"]').prop('checked', false);
            if (trigger.days_of_week) {
                const days = trigger.days_of_week.split(',');
                days.forEach(day => {
                    $(`input[name="days_of_week[]"][value="${day.trim()}"]`).prop('checked', true);
                });
            }
        },

        resetTriggerForm: function() {
            $('#trigger-form')[0].reset();
            $('#trigger_id').val('');
            // Check all days by default
            $('input[name="days_of_week[]"]').prop('checked', true);
        },

        saveTrigger: function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const formData = $form.serialize();
            
            WAPowerTenant.ajaxRequest('wapower_save_trigger', {}, {
                data: formData,
                type: 'POST'
            })
            .done(function(response) {
                if (response.success) {
                    WAPowerTenant.showNotification('Trigger saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    WAPowerTenant.showNotification(response.data || 'Error saving trigger', 'error');
                }
            })
            .fail(function() {
                WAPowerTenant.showNotification('Network error. Please try again.', 'error');
            });
        },

        deleteTrigger: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to delete this trigger?')) {
                return;
            }
            
            const $triggerCard = $(this).closest('.trigger-card');
            const triggerId = $triggerCard.data('trigger-id');
            
            WAPowerTenant.ajaxRequest('wapower_delete_trigger', { trigger_id: triggerId })
                .done(function(response) {
                    if (response.success) {
                        $triggerCard.fadeOut(300, function() {
                            $(this).remove();
                            
                            // Check if no triggers left
                            if ($('.trigger-card').length === 0) {
                                window.location.reload();
                            }
                        });
                        WAPowerTenant.showNotification('Trigger deleted successfully!', 'success');
                    } else {
                        WAPowerTenant.showNotification(response.data || 'Error deleting trigger', 'error');
                    }
                });
        },

        loadSavedForms: function() {
            // Load any saved form data from localStorage
            const savedData = WAPowerTenant.storage.get('trigger_form_data');
            if (savedData && savedData.timestamp > Date.now() - 3600000) { // 1 hour
                this.populateTriggerForm(savedData.data);
            }
        }
    };

    /**
     * QR Builder functionality
     */
    const WAPowerQRBuilder = {
        
        fieldIndex: 0,
        
        init: function() {
            if (!$('.wapower-qr-builder').length) return;
            
            this.bindEvents();
            this.initializeSortable();
        },

        bindEvents: function() {
            // Add/Edit form
            $(document).on('click', '#add-form-btn, #add-first-form, .edit-form', this.openFormModal);
            
            // Delete form
            $(document).on('click', '.delete-form', this.deleteForm);
            
            // Add field
            $(document).on('click', '.add-field-btn', this.addField);
            
            // Field events
            $(document).on('click', '.toggle-field', this.toggleFieldConfig);
            $(document).on('click', '.delete-field', this.deleteField);
            $(document).on('change', '.field-type', this.handleFieldTypeChange);
            $(document).on('input', '.field-label-input', this.updateFieldLabel);
            
            // Preview form
            $(document).on('click', '.preview-form, #preview-form-btn', this.previewForm);
            
            // Form submission
            $(document).on('submit', '#form-builder', this.saveForm);
        },

        openFormModal: function(e) {
            e.preventDefault();
            
            const isEdit = $(this).hasClass('edit-form');
            const $modal = $('#form-modal');
            
            if (isEdit) {
                const formId = $(this).closest('.form-card').data('form-id');
                WAPowerQRBuilder.loadFormData(formId);
                $modal.find('#modal-title').text('Edit Form');
            } else {
                WAPowerQRBuilder.resetFormBuilder();
                $modal.find('#modal-title').text('Create New Form');
            }
            
            $modal.fadeIn(300);
        },

        loadFormData: function(formId) {
            WAPowerTenant.ajaxRequest('wapower_get_qr_form', { form_id: formId })
                .done(function(response) {
                    if (response.success && response.data) {
                        WAPowerQRBuilder.populateFormBuilder(response.data);
                    }
                });
        },

        populateFormBuilder: function(form) {
            $('#form_id').val(form.id);
            $('#form_name').val(form.name);
            $('#form_description').val(form.description);
            $('#whatsapp_message').val(form.whatsapp_message);
            $('#whatsapp_phone').val(form.whatsapp_phone);
            $('#success_message').val(form.success_message);
            $('#form_is_active').prop('checked', form.is_active == 1);
            
            // Load fields
            $('#fields-container').empty();
            this.fieldIndex = 0;
            
            if (form.fields_config) {
                const fields = JSON.parse(form.fields_config);
                fields.forEach(field => {
                    this.addField();
                    const $field = $('.field-item').last();
                    
                    $field.find('.field-type').val(field.type).trigger('change');
                    $field.find('.field-label-input').val(field.label).trigger('input');
                    $field.find('.field-name-input').val(field.name);
                    $field.find('.field-placeholder').val(field.placeholder);
                    $field.find('.field-options').val(field.options);
                    $field.find('input[name*="[required]"]').prop('checked', field.required);
                });
            }
        },

        resetFormBuilder: function() {
            $('#form-builder')[0].reset();
            $('#form_id').val('');
            $('#fields-container').empty();
            this.fieldIndex = 0;
        },

        addField: function() {
            const template = $('#field-template .field-item').clone();
            let html = template.prop('outerHTML');
            
            // Replace placeholders
            html = html.replace(/{index}/g, WAPowerQRBuilder.fieldIndex);
            
            const $field = $(html);
            $('#fields-container').append($field);
            
            // Focus on the label input
            $field.find('.field-label-input').focus();
            
            WAPowerQRBuilder.fieldIndex++;
        },

        toggleFieldConfig: function() {
            const $config = $(this).closest('.field-item').find('.field-config');
            $config.toggleClass('active');
            
            const $icon = $(this).find('.dashicons');
            if ($config.hasClass('active')) {
                $icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
            } else {
                $icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
            }
        },

        deleteField: function() {
            $(this).closest('.field-item').fadeOut(300, function() {
                $(this).remove();
            });
        },

        handleFieldTypeChange: function() {
            const type = $(this).val();
            const $fieldItem = $(this).closest('.field-item');
            const $optionsRow = $fieldItem.find('.options-row');
            
            // Show/hide options for select, radio, checkbox
            if (['select', 'radio', 'checkbox'].includes(type)) {
                $optionsRow.show();
            } else {
                $optionsRow.hide();
            }
            
            // Update type label
            const $typeLabel = $fieldItem.find('.field-type-label');
            const selectedOption = $(this).find('option:selected');
            $typeLabel.text('(' + selectedOption.text() + ')');
        },

        updateFieldLabel: function() {
            const label = $(this).val() || 'New Field';
            const $fieldItem = $(this).closest('.field-item');
            $fieldItem.find('.field-label').text(label);
            
            // Auto-generate field name if empty
            const $nameInput = $fieldItem.find('.field-name-input');
            if (!$nameInput.val()) {
                const name = label.toLowerCase().replace(/[^a-z0-9]/g, '_').replace(/__+/g, '_');
                $nameInput.val(name);
            }
        },

        previewForm: function(e) {
            e.preventDefault();
            
            const formData = WAPowerQRBuilder.gatherFormData();
            WAPowerQRBuilder.generatePreview(formData);
            $('#preview-modal').fadeIn(300);
        },

        gatherFormData: function() {
            return {
                name: $('#form_name').val(),
                description: $('#form_description').val(),
                fields: this.gatherFieldsData()
            };
        },

        gatherFieldsData: function() {
            const fields = [];
            
            $('.field-item').each(function() {
                const $field = $(this);
                const fieldData = {
                    type: $field.find('.field-type').val(),
                    label: $field.find('.field-label-input').val(),
                    name: $field.find('.field-name-input').val(),
                    placeholder: $field.find('.field-placeholder').val(),
                    required: $field.find('input[name*="[required]"]').is(':checked'),
                    options: $field.find('.field-options').val()
                };
                
                if (fieldData.label && fieldData.name) {
                    fields.push(fieldData);
                }
            });
            
            return fields;
        },

        generatePreview: function(formData) {
            let html = '<div class="preview-form">';
            html += '<h2>' + (formData.name || 'Unnamed Form') + '</h2>';
            
            if (formData.description) {
                html += '<div class="form-description">' + formData.description + '</div>';
            }
            
            formData.fields.forEach(field => {
                html += '<div class="preview-field">';
                html += '<label>' + field.label;
                if (field.required) {
                    html += ' <span class="required">*</span>';
                }
                html += '</label>';
                
                switch (field.type) {
                    case 'textarea':
                        html += '<textarea placeholder="' + (field.placeholder || '') + '"></textarea>';
                        break;
                        
                    case 'select':
                        html += '<select><option value="">Select an option</option>';
                        if (field.options) {
                            field.options.split('\n').forEach(option => {
                                if (option.trim()) {
                                    html += '<option value="' + option.trim() + '">' + option.trim() + '</option>';
                                }
                            });
                        }
                        html += '</select>';
                        break;
                        
                    case 'radio':
                        html += '<div class="preview-radio-group">';
                        if (field.options) {
                            field.options.split('\n').forEach((option, index) => {
                                if (option.trim()) {
                                    html += '<div class="preview-radio-item">';
                                    html += '<input type="radio" id="radio_' + field.name + '_' + index + '" name="' + field.name + '" value="' + option.trim() + '">';
                                    html += '<label for="radio_' + field.name + '_' + index + '">' + option.trim() + '</label>';
                                    html += '</div>';
                                }
                            });
                        }
                        html += '</div>';
                        break;
                        
                    case 'checkbox':
                        html += '<div class="preview-checkbox-group">';
                        if (field.options) {
                            field.options.split('\n').forEach((option, index) => {
                                if (option.trim()) {
                                    html += '<div class="preview-checkbox-item">';
                                    html += '<input type="checkbox" id="checkbox_' + field.name + '_' + index + '" name="' + field.name + '[]" value="' + option.trim() + '">';
                                    html += '<label for="checkbox_' + field.name + '_' + index + '">' + option.trim() + '</label>';
                                    html += '</div>';
                                }
                            });
                        }
                        html += '</div>';
                        break;
                        
                    default:
                        html += '<input type="' + field.type + '" placeholder="' + (field.placeholder || '') + '">';
                }
                
                html += '</div>';
            });
            
            html += '<button type="submit" class="preview-submit">Send to WhatsApp</button>';
            html += '</div>';
            
            $('#form-preview-container').html(html);
        },

        saveForm: function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const formData = $form.serialize();
            const fieldsData = WAPowerQRBuilder.gatherFieldsData();
            
            WAPowerTenant.ajaxRequest('wapower_save_qr_form', {}, {
                data: formData + '&fields_config=' + encodeURIComponent(JSON.stringify(fieldsData)),
                type: 'POST'
            })
            .done(function(response) {
                if (response.success) {
                    WAPowerTenant.showNotification('Form saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    WAPowerTenant.showNotification(response.data || 'Error saving form', 'error');
                }
            });
        },

        deleteForm: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to delete this form?')) {
                return;
            }
            
            const $formCard = $(this).closest('.form-card');
            const formId = $formCard.data('form-id');
            
            WAPowerTenant.ajaxRequest('wapower_delete_qr_form', { form_id: formId })
                .done(function(response) {
                    if (response.success) {
                        $formCard.fadeOut(300, function() {
                            $(this).remove();
                            
                            // Check if no forms left
                            if ($('.form-card').length === 0) {
                                window.location.reload();
                            }
                        });
                        WAPowerTenant.showNotification('Form deleted successfully!', 'success');
                    } else {
                        WAPowerTenant.showNotification(response.data || 'Error deleting form', 'error');
                    }
                });
        },

        initializeSortable: function() {
            if (typeof $.fn.sortable === 'function') {
                $('#fields-container').sortable({
                    handle: '.field-handle',
                    placeholder: 'field-placeholder',
                    axis: 'y'
                });
            }
        }
    };

    /**
     * Initialize everything when DOM is ready
     */
    $(document).ready(function() {
        // Initialize main tenant functionality
        WAPowerTenant.init();
        
        // Initialize page-specific functionality
        if ($('.wapower-responder').length) {
            WAPowerTriggers.init();
        }
        
        if ($('.wapower-qr-builder').length) {
            WAPowerQRBuilder.init();
        }
        
        // Page visibility API for auto-refresh
        if (typeof document.hidden !== 'undefined') {
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden && (Date.now() - WAPowerTenant.lastRefresh > 60000)) {
                    WAPowerTenant.refreshDashboardStats();
                    WAPowerTenant.lastRefresh = Date.now();
                }
            });
        }
    });

    // Export to global scope
    window.WAPowerTenant = WAPowerTenant;
    window.WAPowerTriggers = WAPowerTriggers;
    window.WAPowerQRBuilder = WAPowerQRBuilder;

})(jQuery);