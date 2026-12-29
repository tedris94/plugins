/**
 * Admin Settings JavaScript for Educare Custom Template
 * 
 * Handles logo uploads and removals with multiple fallback methods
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
    // Function to ensure wp.media is available
    function ensureMediaLibrary() {
        return new Promise((resolve, reject) => {
            if (window.wp && window.wp.media) {
                resolve();
                return;
            }
            
            let attempts = 0;
            const maxAttempts = 50;
            
            function checkMedia() {
                attempts++;
                
                if (window.wp && window.wp.media) {
                    resolve();
                    return;
                }
                
                if (attempts >= maxAttempts) {
                    reject(new Error('Media library failed to load'));
                    return;
                }
                
                setTimeout(checkMedia, 100);
            }
            
            checkMedia();
        });
    }
    
    // Function to create media frame with fallback
    function createMediaFrame(options) {
        return new Promise((resolve, reject) => {
            ensureMediaLibrary().then(() => {
                try {
                    const frame = wp.media(options);
                    resolve(frame);
                } catch (error) {
                    reject(error);
                }
            }).catch(reject);
        });
    }
    
    // Template thumbnail upload helpers
    function initTemplateThumbUpload(idPrefix, templateKey) {
        const uploadBtn = $('#upload-' + idPrefix);
        const removeBtn = $('#remove-' + idPrefix);
        const preview = $('#' + idPrefix + '-preview');
        const fallback = preview.data('default') || (window.educareCustomTemplate ? educareCustomTemplate.fallbackThumb : '');

        if (!uploadBtn.length) {
            return;
        }

        // Upload
        uploadBtn.on('click', function(e) {
            e.preventDefault();

            createMediaFrame({
                title: 'Select Thumbnail',
                button: { text: 'Use this thumbnail' },
                multiple: false,
                library: { type: 'image' }
            }).then(frame => {
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    
                    preview.html('<img src="' + attachment.url + '" alt="Template Thumbnail" class="logo-preview-img">');

                    // AJAX call to save thumbnail
                    if (window.educareCustomTemplate && educareCustomTemplate.ajaxUrl) {
                        $.post(educareCustomTemplate.ajaxUrl, {
                            action: 'educare_set_template_thumbnail',
                            nonce: educareCustomTemplate.templateThumbNonce,
                            template: templateKey,
                            attachment_id: attachment.id,
                            url: attachment.url
                        }).done(function(resp) {
                            showMessage('Thumbnail updated successfully!', 'success');
                        }).fail(function(xhr, status, error) {
                            showMessage('Failed to save thumbnail. Please try again.', 'error');
                        });
                    } else {
                        showMessage('Thumbnail preview updated!', 'success');
                    }
                });
                
                frame.open();
            }).catch(error => {
                showMessage('Failed to open media library. Please try again.', 'error');
            });
        });

        // Remove
        removeBtn.on('click', function(e) {
            e.preventDefault();
            if (!confirm('Remove this template thumbnail?')) return;

            if (window.educareCustomTemplate && educareCustomTemplate.ajaxUrl) {
                $.post(educareCustomTemplate.ajaxUrl, {
                    action: 'educare_remove_template_thumbnail',
                    nonce: educareCustomTemplate.templateThumbNonce,
                    template: templateKey
                }).done(function(resp) {
                    preview.html('<img src="' + fallback + '" alt="Template Thumbnail" class="logo-preview-img">');
                    showMessage('Thumbnail removed successfully!', 'success');
                }).fail(function(xhr, status, error) {
                    showMessage('Failed to remove thumbnail. Please try again.', 'error');
                });
            } else {
                preview.html('<img src="' + fallback + '" alt="Template Thumbnail" class="logo-preview-img">');
                showMessage('Thumbnail preview removed!', 'success');
            }
        });
    }

    function templateThumbIdPrefix(templateKey) {
        if (templateKey === 'bos') {
            return 'thumb-bos';
        }
        if (templateKey === 'hmis_legacy') {
            return 'thumb-hmis-legacy';
        }
        return 'thumb-hmis';
    }

    // Delegated handlers
    function handleDelegatedUpload(templateKey) {
        return function(e) {
            e.preventDefault();
            
            const idPrefix = templateThumbIdPrefix(templateKey);
            const preview = $('#' + idPrefix + '-preview');
            const fallback = preview.data('default') || (window.educareCustomTemplate ? educareCustomTemplate.fallbackThumb : '');
            
            createMediaFrame({
                title: 'Select Thumbnail',
                button: { text: 'Use this thumbnail' },
                multiple: false,
                library: { type: 'image' }
            }).then(frame => {
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    
                    preview.html('<img src="' + attachment.url + '" alt="Template Thumbnail" class="logo-preview-img">');
                    
                    if (window.educareCustomTemplate && educareCustomTemplate.ajaxUrl) {
                        $.post(educareCustomTemplate.ajaxUrl, {
                            action: 'educare_set_template_thumbnail',
                            nonce: educareCustomTemplate.templateThumbNonce,
                            template: templateKey,
                            attachment_id: attachment.id,
                            url: attachment.url
                        }).done(function(resp) {
                            showMessage('Thumbnail updated successfully!', 'success');
                        }).fail(function(xhr, status, error) {
                            showMessage('Failed to save thumbnail. Please try again.', 'error');
                        });
                    }
                });
                
                frame.open();
            }).catch(error => {
                showMessage('Failed to open media library. Please try again.', 'error');
            });
        };
    }

    function handleDelegatedRemove(templateKey) {
        return function(e) {
            e.preventDefault();
            if (!confirm('Remove this template thumbnail?')) return;
            
            const idPrefix = templateThumbIdPrefix(templateKey);
            const preview = $('#' + idPrefix + '-preview');
            const fallback = preview.data('default') || (window.educareCustomTemplate ? educareCustomTemplate.fallbackThumb : '');
            
            if (window.educareCustomTemplate && educareCustomTemplate.ajaxUrl) {
                $.post(educareCustomTemplate.ajaxUrl, {
                    action: 'educare_remove_template_thumbnail',
                    nonce: educareCustomTemplate.templateThumbNonce,
                    template: templateKey
                }).done(function(resp) {
                    preview.html('<img src="' + fallback + '" alt="Template Thumbnail" class="logo-preview-img">');
                    showMessage('Thumbnail removed successfully!', 'success');
                }).fail(function(xhr, status, error) {
                    showMessage('Failed to remove thumbnail. Please try again.', 'error');
                });
            } else {
                preview.html('<img src="' + fallback + '" alt="Template Thumbnail" class="logo-preview-img">');
                showMessage('Thumbnail preview removed!', 'success');
            }
        };
    }

    // Initialize template thumbnail uploads
    if ($('#upload-thumb-bos').length && $('#thumb-bos-preview').length) {
        initTemplateThumbUpload('thumb-bos', 'bos');
    }
    if ($('#upload-thumb-hmis').length && $('#thumb-hmis-preview').length) {
        initTemplateThumbUpload('thumb-hmis', 'hmis');
    }
    if ($('#upload-thumb-hmis-legacy').length && $('#thumb-hmis-legacy-preview').length) {
        initTemplateThumbUpload('thumb-hmis-legacy', 'hmis_legacy');
    }

    // Delegated listeners
    $(document).on('click', '#upload-thumb-bos', handleDelegatedUpload('bos'));
    $(document).on('click', '#remove-thumb-bos', handleDelegatedRemove('bos'));
    $(document).on('click', '#upload-thumb-hmis', handleDelegatedUpload('hmis'));
    $(document).on('click', '#remove-thumb-hmis', handleDelegatedRemove('hmis'));
    $(document).on('click', '#upload-thumb-hmis-legacy', handleDelegatedUpload('hmis_legacy'));
    $(document).on('click', '#remove-thumb-hmis-legacy', handleDelegatedRemove('hmis_legacy'));

    // Show message function
    function showMessage(message, type) {
        const messageDiv = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.wrap h1').after(messageDiv);
        
        setTimeout(function() {
            messageDiv.fadeOut();
        }, 3000);
    }

    // Results card watermark: media library → hidden banner[results_watermark]; save Card Settings to persist.
    // Use delegated handlers: Educare Card Settings HTML is injected into #educare-data via AJAX after load,
    // so direct .on() on #upload-results-watermark would never bind if the field was not in the DOM at ready.
    function initResultsWatermarkUpload() {
        $(document).off('click.ectWatermark');

        function openResultsWatermarkPicker() {
            const input = $('#results-watermark-input');
            const preview = $('#results-watermark-preview');
            const removeBtn = $('#remove-results-watermark');
            if (!input.length) {
                return;
            }
            createMediaFrame({
                title: 'Select watermark image',
                button: { text: 'Use this image' },
                multiple: false,
                library: { type: 'image' }
            }).then(function(frame) {
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    input.val(String(attachment.id));
                    preview.html('<img src="' + attachment.url + '" alt="" class="logo-preview-img">');
                    removeBtn.show();
                });
                frame.open();
            }).catch(function() {
                showMessage('Failed to open media library.', 'error');
            });
        }

        $(document).on('click.ectWatermark', '#upload-results-watermark, #results-watermark-preview', function(e) {
            e.preventDefault();
            openResultsWatermarkPicker();
        });

        $(document).on('click.ectWatermark', '#remove-results-watermark', function(e) {
            e.preventDefault();
            const input = $('#results-watermark-input');
            const preview = $('#results-watermark-preview');
            const removeBtn = $('#remove-results-watermark');
            if (!input.length) {
                return;
            }
            input.val('');
            preview.empty();
            removeBtn.hide();
        });
    }

    initResultsWatermarkUpload();
}); 