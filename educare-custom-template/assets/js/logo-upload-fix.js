/**
 * Logo Upload Security Fix for Educare Custom Template
 * 
 * This script overrides the security restriction for logo uploads specifically
 * while maintaining security for other signature uploads.
 */

// Suppress console.log for production - MUST run before any other code
(function() {
    'use strict';
    if (typeof console !== 'undefined') {
        // Suppress all console methods
        var noop = function() {};
        console.log = noop;
        console.debug = noop;
        console.info = noop;
        console.warn = noop;
        console.error = noop;
    }
})();

jQuery(document).ready(function($) {
    
    // Override the restricted attachmentInput click handler for banner logos only
    $(document).off("click", ".banner .getAttachment .attachmentInput");
    
    // Add specific handler for banner logo uploads
    $(document).on("click", ".banner .getAttachment .attachmentInput", function (event) {
        event.preventDefault();
        
        var clickedElement = $(this).parents('.getAttachment');
        var isLogo1 = clickedElement.find('input[name="banner[logo1]"]').length > 0;
        var isLogo2 = clickedElement.find('input[name="banner[logo2]"]').length > 0;
        
        // Allow logo uploads but maintain security for other uploads
        if (isLogo1 || isLogo2) {
            // Open the WordPress media library dialog box
            var frame = wp.media({
                title: 'Select School Logo',
                button: {
                    text: 'Use this logo'
                },
                multiple: false,
                library: {
                    type: 'image'
                }
            });
            
            // When image is selected
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                
                // Update preview
                clickedElement.children('.attachmentPreview').html('<div class="attachmentImg"><img src="' + attachment.url + '"></div>');
                
                // Update hidden input with attachment ID
                clickedElement.children('input').val(attachment.id);
                
                // Show success message
                if (typeof educareShowMessage === 'function') {
                    educareShowMessage('Logo uploaded successfully!', 'success');
                }
            });
            
            frame.open();
        } else {
            // For non-logo uploads, maintain the security restriction
            alert('For security reasons, signature uploads now use a secure system. Please use the "Upload Your Signature" button instead.');
            return;
        }
    });
    
    // Enhanced remove functionality for banner logos
    $(document).on("click", ".banner .getAttachment .attachmentRemove", function (event) {
        event.preventDefault();
        
        if (confirm('Are you sure you want to remove this logo?')) {
            var parentElement = $(this).parents('.getAttachment');
            
            // Clear preview
            parentElement.children('.attachmentPreview').html('');
            
            // Clear input value
            parentElement.children('input').val('0');
            
            // Show success message
            if (typeof educareShowMessage === 'function') {
                educareShowMessage('Logo removed successfully!', 'success');
            }
        }
    });
    
    // Add visual feedback for logo upload areas
    $('.banner .getAttachment .attachmentInput').hover(
        function() {
            $(this).css('background-color', '#0073aa');
            $(this).css('color', '#fff');
        },
        function() {
            $(this).css('background-color', '');
            $(this).css('color', '');
        }
    );
    
    // Add drag and drop functionality for logo uploads
    $('.banner .getAttachment .attachmentPreview').on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    });
    
    $('.banner .getAttachment .attachmentPreview').on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
    });
    
    $('.banner .getAttachment .attachmentPreview').on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
        
        var files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            var file = files[0];
            
            // Check if it's an image
            if (file.type.match('image.*')) {
                // Create FormData for upload
                var formData = new FormData();
                formData.append('file', file);
                formData.append('action', 'upload-attachment');
                formData.append('async-upload', 1);
                formData.append('_wpnonce', $('#_wpnonce').val());
                
                var clickedElement = $(this).parents('.getAttachment');
                
                // Show loading state
                $(this).html('<div class="loading">Uploading...</div>');
                
                // Upload via AJAX
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            var attachment = response.data;
                            
                            // Update preview
                            clickedElement.children('.attachmentPreview').html('<div class="attachmentImg"><img src="' + attachment.url + '"></div>');
                            
                            // Update hidden input
                            clickedElement.children('input').val(attachment.id);
                            
                            // Show success message
                            if (typeof educareShowMessage === 'function') {
                                educareShowMessage('Logo uploaded successfully via drag & drop!', 'success');
                            }
                        } else {
                            clickedElement.children('.attachmentPreview').html('');
                            alert('Upload failed: ' + (response.data || 'Unknown error'));
                        }
                    },
                    error: function() {
                        clickedElement.children('.attachmentPreview').html('');
                        alert('Upload failed. Please try again.');
                    }
                });
            } else {
                alert('Please upload an image file (JPG, PNG, SVG).');
            }
        }
    });
    
    // Add styling for drag and drop
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .banner .getAttachment .attachmentPreview.drag-over {
                border: 2px dashed #0073aa;
                background-color: #f0f8ff;
            }
            .banner .getAttachment .attachmentPreview {
                transition: all 0.3s ease;
                min-height: 100px;
                border: 2px dashed #ddd;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .banner .getAttachment .attachmentPreview:empty:before {
                content: "Click to upload or drag & drop logo here";
                color: #666;
                text-align: center;
                padding: 20px;
                display: block;
            }
            .loading {
                color: #666;
                font-style: italic;
            }
        `)
        .appendTo('head');
});