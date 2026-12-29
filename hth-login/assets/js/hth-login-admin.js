/**
 * HTH Login Admin JavaScript
 * 
 * Handles the WordPress admin interface functionality
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        initHTHLoginAdmin();
    });
    
    /**
     * Initialize HTH Login Admin functionality
     */
    function initHTHLoginAdmin() {
        // Initialize color pickers
        initColorPickers();
        
        // Add admin styling
        addAdminStyling();
        
        // Add form validation
        addFormValidation();
        
        // Add preview functionality
        addPreviewFunctionality();
    }
    
    /**
     * Initialize color pickers
     */
    function initColorPickers() {
        if (typeof wp !== 'undefined' && wp.colorPicker) {
            $('.wp-color-picker').wpColorPicker({
                change: function(event, ui) {
                    // Update preview when colors change
                    updateColorPreview();
                }
            });
        }
    }
    
    /**
     * Add admin styling
     */
    function addAdminStyling() {
        const adminCSS = `
            <style>
                .hth-login-admin-header {
                    display: flex;
                    gap: 30px;
                    margin: 20px 0;
                    padding: 20px;
                    background: #fff;
                    border: 1px solid #ccd0d4;
                    border-radius: 4px;
                }
                
                .hth-login-admin-info {
                    flex: 2;
                }
                
                .hth-login-admin-preview {
                    flex: 1;
                    background: #f9f9f9;
                    padding: 20px;
                    border-radius: 4px;
                    border-left: 4px solid #0073aa;
                }
                
                .hth-login-admin-preview h3 {
                    margin-top: 0;
                    color: #0073aa;
                }
                
                .hth-login-admin-preview code {
                    background: #fff;
                    padding: 8px 12px;
                    border-radius: 3px;
                    border: 1px solid #ddd;
                    display: inline-block;
                    margin: 5px 0;
                }
                
                .hth-login-admin-preview p {
                    margin: 10px 0;
                    color: #666;
                }
                
                .form-table th {
                    width: 200px;
                }
                
                .form-table td {
                    padding: 15px 10px;
                }
                
                .form-table input[type="color"] {
                    width: 60px;
                    height: 40px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                }
                
                .form-table input[type="text"],
                .form-table input[type="url"] {
                    width: 100%;
                    max-width: 400px;
                }
                
                .form-table textarea {
                    width: 100%;
                    max-width: 600px;
                }
                
                .form-table select {
                    min-width: 200px;
                }
                
                .form-table .description {
                    margin-top: 5px;
                    color: #666;
                    font-style: italic;
                }
                
                .hth-login-color-preview {
                    display: inline-block;
                    width: 20px;
                    height: 20px;
                    border-radius: 3px;
                    margin-left: 10px;
                    vertical-align: middle;
                    border: 1px solid #ddd;
                }
                
                .hth-login-section-header {
                    background: #f1f1f1;
                    padding: 15px 20px;
                    margin: 20px 0;
                    border-left: 4px solid #0073aa;
                    border-radius: 0 4px 4px 0;
                }
                
                .hth-login-section-header h2 {
                    margin: 0;
                    color: #0073aa;
                }
                
                .hth-login-section-header p {
                    margin: 5px 0 0 0;
                    color: #666;
                }
                
                .hth-login-import-export {
                    background: #fff;
                    border: 1px solid #ccd0d4;
                    border-radius: 4px;
                    padding: 20px;
                    margin: 20px 0;
                }
                
                .hth-login-import-export h3 {
                    margin-top: 0;
                    color: #0073aa;
                }
                
                .hth-login-import-export .button {
                    margin-right: 10px;
                }
                
                .hth-login-reset-section {
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    border-radius: 4px;
                    padding: 20px;
                    margin: 20px 0;
                }
                
                .hth-login-reset-section h3 {
                    margin-top: 0;
                    color: #856404;
                }
                
                .hth-login-reset-section .button {
                    background: #dc3545;
                    border-color: #dc3545;
                }
                
                .hth-login-reset-section .button:hover {
                    background: #c82333;
                    border-color: #bd2130;
                }
                
                .hth-login-help-tabs {
                    margin: 20px 0;
                }
                
                .hth-login-help-tabs .nav-tab-wrapper {
                    border-bottom: 1px solid #c3c4c7;
                }
                
                .hth-login-help-tabs .nav-tab {
                    margin-left: 0;
                    margin-right: 0;
                    border-radius: 0;
                }
                
                .hth-login-help-tabs .nav-tab.active {
                    background: #fff;
                    border-bottom-color: #fff;
                }
                
                .hth-login-help-content {
                    background: #fff;
                    border: 1px solid #c3c4c7;
                    border-top: none;
                    padding: 20px;
                    border-radius: 0 0 4px 4px;
                }
                
                .hth-login-help-content h3 {
                    margin-top: 0;
                    color: #0073aa;
                }
                
                .hth-login-help-content code {
                    background: #f1f1f1;
                    padding: 2px 4px;
                    border-radius: 3px;
                }
                
                .hth-login-help-content pre {
                    background: #f1f1f1;
                    padding: 15px;
                    border-radius: 4px;
                    overflow-x: auto;
                }
                
                .hth-login-help-content ul {
                    margin-left: 20px;
                }
                
                .hth-login-help-content li {
                    margin-bottom: 10px;
                }
            </style>
        `;
        
        $('head').append(adminCSS);
    }
    
    /**
     * Add form validation
     */
    function addFormValidation() {
        $('form').on('submit', function(e) {
            const $form = $(this);
            let isValid = true;
            
            // Validate required fields
            $form.find('[required]').each(function() {
                const $field = $(this);
                const value = $field.val().trim();
                
                if (!value) {
                    showFieldError($field, 'This field is required.');
                    isValid = false;
                } else {
                    clearFieldError($field);
                }
            });
            
            // Validate color fields
            $form.find('input[type="color"]').each(function() {
                const $field = $(this);
                const value = $field.val();
                
                if (!value || !isValidHexColor(value)) {
                    showFieldError($field, 'Please select a valid color.');
                    isValid = false;
                } else {
                    clearFieldError($field);
                }
            });
            
            // Validate URL fields
            $form.find('input[type="url"]').each(function() {
                const $field = $(this);
                const value = $field.val().trim();
                
                if (value && !isValidUrl(value)) {
                    showFieldError($field, 'Please enter a valid URL.');
                    isValid = false;
                } else {
                    clearFieldError($field);
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showAdminMessage('Please fix the errors above.', 'error');
                
                // Scroll to first error
                const $firstError = $form.find('.is-invalid').first();
                if ($firstError.length) {
                    $('html, body').animate({
                        scrollTop: $firstError.offset().top - 100
                    }, 500);
                }
            }
        });
        
        // Real-time validation
        $('input, select, textarea').on('blur', function() {
            validateField($(this));
        });
        
        // Clear errors on input
        $('input, select, textarea').on('input change', function() {
            clearFieldError($(this));
        });
    }
    
    /**
     * Validate individual field
     */
    function validateField($field) {
        const value = $field.val().trim();
        const type = $field.attr('type');
        const required = $field.attr('required');
        
        // Check required fields
        if (required && !value) {
            showFieldError($field, 'This field is required.');
            return false;
        }
        
        // Validate based on field type
        if (type === 'color' && value && !isValidHexColor(value)) {
            showFieldError($field, 'Please select a valid color.');
            return false;
        }
        
        if (type === 'url' && value && !isValidUrl(value)) {
            showFieldError($field, 'Please enter a valid URL.');
            return false;
        }
        
        if (type === 'email' && value && !isValidEmail(value)) {
            showFieldError($field, 'Please enter a valid email address.');
            return false;
        }
        
        clearFieldError($field);
        return true;
    }
    
    /**
     * Show field error
     */
    function showFieldError($field, message) {
        // Remove existing error
        clearFieldError($field);
        
        // Add error class
        $field.addClass('is-invalid');
        
        // Create error message
        const $error = $('<div class="invalid-feedback" style="color: #dc3545; font-size: 12px; margin-top: 5px;">' + message + '</div>');
        $field.after($error);
        
        // Add error styling
        $field.css('border-color', '#dc3545');
    }
    
    /**
     * Clear field error
     */
    function clearFieldError($field) {
        $field.removeClass('is-invalid');
        $field.css('border-color', '');
        $field.siblings('.invalid-feedback').remove();
    }
    
    /**
     * Add preview functionality
     */
    function addPreviewFunctionality() {
        // Add preview button
        const $previewBtn = $('<button type="button" class="button button-secondary" id="hth-preview-btn">Preview Form</button>');
        $('.submit').before($previewBtn);
        
        // Handle preview button click
        $previewBtn.on('click', function() {
            showFormPreview();
        });
        
        // Add live preview updates
        $('input, select, textarea').on('input change', function() {
            updateLivePreview();
        });
    }
    
    /**
     * Show form preview
     */
    function showFormPreview() {
        // Get current form values
        const formData = getFormData();
        
        // Create preview modal
        const $modal = $(`
            <div id="hth-preview-modal" style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.8);
                z-index: 100000;
                display: flex;
                align-items: center;
                justify-content: center;
            ">
                <div style="
                    background: white;
                    padding: 20px;
                    border-radius: 8px;
                    max-width: 90%;
                    max-height: 90%;
                    overflow: auto;
                ">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>Form Preview</h2>
                        <button type="button" id="hth-close-preview" style="
                            background: none;
                            border: none;
                            font-size: 24px;
                            cursor: pointer;
                            color: #666;
                        ">&times;</button>
                    </div>
                    <div id="hth-preview-content"></div>
                </div>
            </div>
        `);
        
        $('body').append($modal);
        
        // Load preview content
        loadPreviewContent(formData);
        
        // Handle close button
        $('#hth-close-preview').on('click', function() {
            $('#hth-preview-modal').remove();
        });
        
        // Close on outside click
        $('#hth-preview-modal').on('click', function(e) {
            if (e.target === this) {
                $(this).remove();
            }
        });
    }
    
    /**
     * Get form data
     */
    function getFormData() {
        const data = {};
        
        $('form input, form select, form textarea').each(function() {
            const $field = $(this);
            const name = $field.attr('name');
            const type = $field.attr('type');
            
            if (name && name.includes('hth_login_options')) {
                const key = name.replace('hth_login_options[', '').replace(']', '');
                
                if (type === 'checkbox') {
                    data[key] = $field.is(':checked');
                } else {
                    data[key] = $field.val();
                }
            }
        });
        
        return data;
    }
    
    /**
     * Load preview content
     */
    function loadPreviewContent(formData) {
        // Create a simple preview of the form
        const previewHTML = `
            <div style="text-align: center; padding: 20px;">
                <h3 style="color: ${formData.primary_color || '#6D1B72'};">${formData.form_title || 'Welcome Back'}</h3>
                <p style="color: #666;">${formData.form_subtitle || 'Sign in to your account'}</p>
                
                <div style="
                    background: white;
                    border: 2px solid ${formData.primary_color || '#6D1B72'};
                    border-radius: 12px;
                    padding: 20px;
                    margin: 20px auto;
                    max-width: 300px;
                ">
                    <div style="margin-bottom: 15px;">
                        <input type="text" placeholder="Username or Email" style="
                            width: 100%;
                            padding: 10px;
                            border: 1px solid #ddd;
                            border-radius: 6px;
                        " disabled>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <input type="password" placeholder="Password" style="
                            width: 100%;
                            padding: 10px;
                            border: 1px solid #ddd;
                            border-radius: 6px;
                        " disabled>
                    </div>
                    
                    ${formData.enable_remember_me ? '<div style="text-align: left; margin-bottom: 15px;"><input type="checkbox" disabled> Remember me</div>' : ''}
                    
                    <button type="button" style="
                        width: 100%;
                        padding: 12px;
                        background: linear-gradient(135deg, ${formData.primary_color || '#6D1B72'} 0%, ${formData.secondary_color || '#36136D'} 100%);
                        color: white;
                        border: none;
                        border-radius: 6px;
                        font-weight: bold;
                        cursor: pointer;
                    ">Sign In</button>
                </div>
                
                <p style="font-size: 12px; color: #999;">
                    This is a preview. The actual form will use the shortcode <code>[hth_login_form]</code>
                </p>
            </div>
        `;
        
        $('#hth-preview-content').html(previewHTML);
    }
    
    /**
     * Update live preview
     */
    function updateLivePreview() {
        // This could be enhanced to show real-time updates
        // For now, we'll just update the color previews
        updateColorPreview();
    }
    
    /**
     * Update color preview
     */
    function updateColorPreview() {
        $('input[type="color"]').each(function() {
            const $field = $(this);
            const value = $field.val();
            
            if (value) {
                let $preview = $field.siblings('.hth-login-color-preview');
                if (!$preview.length) {
                    $preview = $('<div class="hth-login-color-preview"></div>');
                    $field.after($preview);
                }
                $preview.css('background-color', value);
            }
        });
    }
    
    /**
     * Show admin message
     */
    function showAdminMessage(message, type = 'info') {
        const alertClass = type === 'error' ? 'notice-error' : 'notice-info';
        const $notice = $(`
            <div class="notice ${alertClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `);
        
        $('.wrap h1').after($notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $notice.fadeOut();
        }, 5000);
    }
    
    /**
     * Utility functions
     */
    function isValidHexColor(color) {
        return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(color);
    }
    
    function isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
})(jQuery);


