/**
 * Educare Profile Link Setter - Admin Interface JavaScript
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Initialize collapsible sections
    initCollapsibleSections();
    
    // Initialize styling controls
    initStylingControls();
    
    // Initialize media upload buttons
    initMediaUpload();
    
    // Initialize range slider updates
    initRangeSliders();
    
    /**
     * Initialize collapsible sections
     */
    function initCollapsibleSections() {
        // Add click handlers to section headers
        $('.educare-section-header').on('click', function(e) {
            var section = $(this);
            var content = section.next('.educare-section-content');
            var sectionId = section.data('section');
            
            // Toggle collapsed state
            if (section.hasClass('collapsed')) {
                // Expand section
                section.removeClass('collapsed');
                content.removeClass('collapsed').slideDown(300);
                
                // Save state to localStorage
                localStorage.setItem('educare_section_' + sectionId, 'expanded');
            } else {
                // Collapse section
                section.addClass('collapsed');
                content.addClass('collapsed').slideUp(300);
                
                // Save state to localStorage
                localStorage.setItem('educare_section_' + sectionId, 'collapsed');
            }
        });
        
        // Restore section states from localStorage
        $('.educare-section-header').each(function() {
            var section = $(this);
            var content = section.next('.educare-section-content');
            var sectionId = section.data('section');
            var savedState = localStorage.getItem('educare_section_' + sectionId);
            
            if (savedState === 'collapsed') {
                section.addClass('collapsed');
                content.addClass('collapsed').hide();
            }
        });
        
        // Expand all sections button
        $('<button>', {
            type: 'button',
            class: 'button button-secondary',
            text: 'Expand All Sections',
            style: 'margin-bottom: 20px; margin-right: 10px;'
        }).insertBefore('.educare-settings-section:first').on('click', function() {
            $('.educare-section-header').each(function() {
                var section = $(this);
                var content = section.next('.educare-section-content');
                
                if (section.hasClass('collapsed')) {
                    section.removeClass('collapsed');
                    content.removeClass('collapsed').slideDown(300);
                    localStorage.setItem('educare_section_' + section.data('section'), 'expanded');
                }
            });
        });
        
        // Collapse all sections button
        $('<button>', {
            type: 'button',
            class: 'button button-secondary',
            text: 'Collapse All Sections',
            style: 'margin-bottom: 20px;'
        }).insertAfter('.button:first').on('click', function() {
            $('.educare-section-header').each(function() {
                var section = $(this);
                var content = section.next('.educare-section-content');
                
                if (!section.hasClass('collapsed')) {
                    section.addClass('collapsed');
                    content.addClass('collapsed').slideUp(300);
                    localStorage.setItem('educare_section_' + section.data('section'), 'collapsed');
                }
            });
        });
    }
    
    /**
     * Initialize styling controls
     */
    function initStylingControls() {
        // Color picker change handlers
        $('input[type="color"]').on('change', function() {
            updateStylingPreview();
        });
        
        // Range slider change handlers
        $('input[type="range"]').on('input', function() {
            var value = $(this).val();
            var display = $(this).next('.radius-value');
            if (display.length) {
                display.text(value + 'px');
            }
            updateStylingPreview();
        });
        
        // Select change handlers
        $('select').on('change', function() {
            updateStylingPreview();
        });
        
        // Text input change handlers
        $('input[type="text"], textarea').on('input', function() {
            updateStylingPreview();
        });
        
        // Add live preview section
        addStylingPreview();
    }
    
    /**
     * Add styling preview section
     */
    function addStylingPreview() {
        var previewHtml = `
            <div class="styling-preview">
                <h3><span class="dashicons dashicons-visibility"></span> Live Preview</h3>
                <div class="preview-element">
                    <strong>Button Preview:</strong><br>
                    <a href="#" class="preview-button" id="preview-button">Sample Button</a>
                </div>
                <div class="preview-element">
                    <strong>Input Field Preview:</strong><br>
                    <input type="text" class="preview-input" id="preview-input" placeholder="Sample input field" />
                </div>
                <div class="preview-element">
                    <strong>Color Scheme:</strong><br>
                    <div id="color-scheme-preview"></div>
                </div>
            </div>
        `;
        
        // Insert after the styling section
        $('#styling-section form').after(previewHtml);
        
        // Initial preview update
        updateStylingPreview();
    }
    
    /**
     * Update styling preview
     */
    function updateStylingPreview() {
        // Get current values
        var bgColor = $('input[name="educare_profile_link_setter_background_color"]').val() || '#667eea';
        var primaryColor = $('input[name="educare_profile_link_setter_primary_color"]').val() || '#0073aa';
        var secondaryColor = $('input[name="educare_profile_link_setter_secondary_color"]').val() || '#005a87';
        var textColor = $('input[name="educare_profile_link_setter_text_color"]').val() || '#333333';
        var borderRadius = $('input[name="educare_profile_link_setter_border_radius"]').val() || '8';
        var shadowIntensity = $('select[name="educare_profile_link_setter_shadow_intensity"]').val() || 'medium';
        var buttonStyle = $('select[name="educare_profile_link_setter_button_style"]').val() || 'rounded';
        var inputStyle = $('select[name="educare_profile_link_setter_input_style"]').val() || 'modern';
        
        // Update button preview
        var previewButton = $('#preview-button');
        previewButton.css({
            'background-color': primaryColor,
            'border-radius': borderRadius + 'px',
            'color': '#fff'
        });
        
        // Apply button style
        switch(buttonStyle) {
            case 'square':
                previewButton.css('border-radius', '0');
                break;
            case 'pill':
                previewButton.css('border-radius', '50px');
                break;
            case 'outline':
                previewButton.css({
                    'background-color': 'transparent',
                    'border': '2px solid ' + primaryColor,
                    'color': primaryColor
                });
                break;
            case 'gradient':
                previewButton.css({
                    'background': 'linear-gradient(135deg, ' + primaryColor + ' 0%, ' + secondaryColor + ' 100%)'
                });
                break;
        }
        
        // Update input preview
        var previewInput = $('#preview-input');
        previewInput.css({
            'border-color': primaryColor,
            'border-radius': borderRadius + 'px',
            'color': textColor
        });
        
        // Apply input style
        switch(inputStyle) {
            case 'classic':
                previewInput.css('border-width', '1px');
                break;
            case 'minimal':
                previewInput.css({
                    'border': 'none',
                    'border-bottom': '2px solid ' + primaryColor,
                    'border-radius': '0'
                });
                break;
            case 'bordered':
                previewInput.css('border-width', '2px');
                break;
            case 'floating':
                previewInput.css({
                    'border': '1px solid #ddd',
                    'background-color': '#f8f9fa'
                });
                break;
        }
        
        // Update shadow intensity
        var shadowValue = '';
        switch(shadowIntensity) {
            case 'none':
                shadowValue = 'none';
                break;
            case 'light':
                shadowValue = '0 2px 4px rgba(0,0,0,0.1)';
                break;
            case 'medium':
                shadowValue = '0 4px 8px rgba(0,0,0,0.15)';
                break;
            case 'heavy':
                shadowValue = '0 8px 16px rgba(0,0,0,0.2)';
                break;
        }
        
        previewButton.css('box-shadow', shadowValue);
        previewInput.css('box-shadow', shadowValue);
        
        // Update color scheme preview
        updateColorSchemePreview(bgColor, primaryColor, secondaryColor, textColor);
    }
    
    /**
     * Update color scheme preview
     */
    function updateColorSchemePreview(bgColor, primaryColor, secondaryColor, textColor) {
        var colorPreview = $('#color-scheme-preview');
        var colors = [
            { name: 'Background', color: bgColor },
            { name: 'Primary', color: primaryColor },
            { name: 'Secondary', color: secondaryColor },
            { name: 'Text', color: textColor }
        ];
        
        var html = '';
        colors.forEach(function(item) {
            html += '<div style="display: inline-block; margin: 5px; text-align: center;">';
            html += '<div style="width: 30px; height: 30px; background-color: ' + item.color + '; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 5px;"></div>';
            html += '<small style="font-size: 11px; color: #666;">' + item.name + '</small>';
            html += '</div>';
        });
        
        colorPreview.html(html);
    }
    
    /**
     * Initialize media upload buttons
     */
    function initMediaUpload() {
        // Logo upload button
        $('.upload-logo-button').on('click', function(e) {
            e.preventDefault();
            var button = $(this);
            var input = button.prev('input[type="text"]');
            
            var frame = wp.media({
                title: 'Select Logo',
                button: {
                    text: 'Use this logo'
                },
                multiple: false
            });
            
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                input.val(attachment.url);
                
                // Show preview
                showLogoPreview(input, attachment.url);
            });
            
            frame.open();
        });
        
        // Fallback logo upload button
        $('.upload-fallback-logo-button').on('click', function(e) {
            e.preventDefault();
            var button = $(this);
            var input = button.prev('input[type="text"]');
            
            var frame = wp.media({
                title: 'Select Fallback Logo',
                button: {
                    text: 'Use this logo'
                },
                multiple: false
            });
            
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                input.val(attachment.url);
                
                // Show preview
                showLogoPreview(input, attachment.url);
            });
            
            frame.open();
        });
    }
    
    /**
     * Show logo preview
     */
    function showLogoPreview(input, url) {
        var preview = input.next('.logo-preview');
        if (preview.length === 0) {
            preview = $('<div class="logo-preview" style="margin-top: 10px;"></div>');
            input.after(preview);
        }
        
        if (url) {
            preview.html('<img src="' + url + '" style="max-width: 200px; max-height: 100px; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);" />');
        } else {
            preview.html('<div class="no-logo" style="color: #666; font-style: italic;">No logo set</div>');
        }
    }
    
    /**
     * Initialize range sliders
     */
    function initRangeSliders() {
        $('input[type="range"]').each(function() {
            var slider = $(this);
            var display = slider.next('.radius-value');
            
            if (display.length) {
                // Update display on load
                display.text(slider.val() + 'px');
                
                // Update display on change
                slider.on('input', function() {
                    display.text($(this).val() + 'px');
                });
            }
        });
    }
    
    /**
     * Form submission handling
     */
    $('form').on('submit', function() {
        var form = $(this);
        var submitButton = form.find('.button-primary');
        var originalText = submitButton.text();
        
        // Show loading state
        submitButton.prop('disabled', true).text('Saving...');
        
        // Re-enable after a delay (in case of validation errors)
        setTimeout(function() {
            submitButton.prop('disabled', false).text(originalText);
        }, 5000);
    });
    
    /**
     * Auto-save functionality
     */
    var autoSaveTimer;
    $('input, select, textarea').on('change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            // Show auto-save indicator
            showAutoSaveIndicator();
        }, 2000);
    });
    
    /**
     * Show auto-save indicator
     */
    function showAutoSaveIndicator() {
        var indicator = $('.auto-save-indicator');
        if (indicator.length === 0) {
            indicator = $('<div class="auto-save-indicator" style="position: fixed; top: 32px; right: 20px; background: #0073aa; color: #fff; padding: 10px 15px; border-radius: 4px; z-index: 9999; display: none;"></div>');
            $('body').append(indicator);
        }
        
        indicator.text('Auto-saving...').fadeIn().delay(2000).fadeOut();
    }
    
    /**
     * Keyboard shortcuts
     */
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + S to save
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            $('.button-primary').click();
        }
        
        // Escape to collapse current section
        if (e.key === 'Escape') {
            var currentSection = $('.educare-section-content:visible').first();
            if (currentSection.length) {
                currentSection.prev('.educare-section-header').click();
            }
        }
    });
    
    /**
     * Responsive behavior
     */
    function handleResponsive() {
        if ($(window).width() <= 768) {
            $('.educare-section-content').removeClass('collapsed').show();
            $('.educare-section-header').removeClass('collapsed');
        }
    }
    
    // Handle responsive on load and resize
    handleResponsive();
    $(window).on('resize', handleResponsive);
});
