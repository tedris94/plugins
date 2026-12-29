/**
 * Educare Signature Upload Handler
 * Handles file uploads for Master/Mistress and Principal signatures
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
    
    // Handle signature upload with flexible selectors
    function handleSignatureUpload(uploadType) {
        // Try multiple selectors to find the file input
        var fileInput = null;
        var selectors = [
            'input[type="file"][name*="' + uploadType + '"]',
            'input[type="file"][name*="signature"]',
            'input[type="file"][id*="' + uploadType + '"]',
            'input[type="file"][id*="signature"]',
            'input[type="file"][class*="' + uploadType + '"]',
            'input[type="file"][class*="signature"]'
        ];
        
        for (var i = 0; i < selectors.length; i++) {
            var found = $(selectors[i]);
            if (found.length > 0) {
                fileInput = found;
                break;
            }
        }
        
        if (!fileInput || fileInput.length === 0) {
            return;
        }
        
        var previewImg = $('img[src*="' + uploadType + '"], img[alt*="' + uploadType + '"]');
        var hiddenInput = $('input[type="hidden"][name*="' + uploadType + '_signature"], input[type="hidden"][name*="signature"]');
        
        fileInput.on('change', function() {
            // Principal / Masters setup pages bind their own AJAX (correct capability checks).
            if (this.id === 'principal_signature_file' || this.id === 'master_mistress_signature_file') {
                return;
            }
            var file = this.files[0];
            if (!file) {
                return;
            }
            
            // Validate file type
            var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (allowedTypes.indexOf(file.type) === -1) {
                alert('Please select a valid image file (JPG, PNG, GIF)');
                this.value = '';
                return;
            }
            
            // Validate file size (2MB max)
            if (file.size > 2 * 1024 * 1024) {
                alert('File size must be less than 2MB');
                this.value = '';
                return;
            }
            
            // Check if educare_upload_ajax is available
            if (typeof educare_upload_ajax === 'undefined') {
                alert('Upload system not properly initialized');
                return;
            }
            
            // Create FormData
            var formData = new FormData();
            formData.append('action', 'educare_upload_signature');
            formData.append('nonce', educare_upload_ajax.nonce);
            formData.append('upload_type', uploadType);
            formData.append('signature', file);
            
            $.ajax({
                url: educare_upload_ajax.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                timeout: 30000,
                success: function(response) {
                    if (response.success) {
                        // Update preview image
                        if (previewImg.length) {
                            previewImg.attr('src', response.data.url);
                        }
                        
                        // Update hidden input
                        if (hiddenInput.length) {
                            hiddenInput.val(response.data.url);
                        }
                        
                        alert('Signature uploaded successfully!');
                    } else {
                        var errMsg = typeof response.data === 'string' ? response.data : (response.data && response.data.message ? response.data.message : 'Unknown error');
                        alert('Upload failed: ' + errMsg);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Upload failed: ' + status + ' - ' + error);
                }
            });
        });
    }
    
    // Initialize upload handlers
    handleSignatureUpload('master');
    handleSignatureUpload('principal');
}); 