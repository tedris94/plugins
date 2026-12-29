/**
 * HTH Login Frontend JavaScript
 * 
 * Handles form submission, AJAX requests, and user interactions
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        initHTHLogin();
    });
    
    /**
     * Initialize HTH Login functionality
     */
    function initHTHLogin() {
        const $form = $('#hth-login-form');
        const $submitBtn = $('#hth-login-submit');
        const $messages = $('#hth-login-messages');
        // Prefer server-rendered flag so HTML (field names, action) always matches submit behavior (avoids stale localized script vs fresh shortcode HTML).
        const formNativeAttr = $form.length ? $form.attr('data-hth-native-login') : undefined;
        const useNativeLogin = formNativeAttr === '1'
            || (formNativeAttr === undefined && typeof hth_login_ajax !== 'undefined' && !!hth_login_ajax.use_native_login);
        
        if ($form.length) {
            if (useNativeLogin) {
                // Let WordPress handle auth/2FA challenge natively.
                $form.on('submit', function(e) {
                    if (!validateForm($(this))) {
                        e.preventDefault();
                        return;
                    }
                    setLoadingState($submitBtn, true);
                });
            } else {
                // Handle AJAX form submission
                $form.on('submit', function(e) {
                    e.preventDefault();
                    handleLoginForm($(this), $submitBtn, $messages);
                });
            }
            
            // Add input validation
            addInputValidation($form);
            
            // Add loading states
            addLoadingStates($submitBtn);
        }
    }
    
    /**
     * Get a brand-new nonce from the server (not from cached HTML). Ignores failures — caller still submits with form nonce.
     */
    function prefetchNonce($form, callback) {
        if (typeof hth_login_ajax === 'undefined' || !hth_login_ajax.ajax_url) {
            callback();
            return;
        }
        $.ajax({
            url: hth_login_ajax.ajax_url,
            type: 'POST',
            cache: false,
            data: {
                action: 'hth_refresh_nonce'
            },
            dataType: 'json'
        }).done(function(res) {
            if (res && res.success && res.data && res.data.nonce) {
                var n = res.data.nonce;
                $form.find('input[name="nonce"]').val(n);
                hth_login_ajax.nonce = n;
            }
        }).always(function() {
            callback();
        });
    }

    /**
     * POST login after nonce is ready (form hidden field + FormData must match).
     */
    function submitLoginPayload($form, $submitBtn, $messages, retryCount) {
        const MAX_RETRIES = 3;
        const formData = new FormData($form[0]);

        const formNonce = $form.find('input[name="nonce"]').val();
        const nonceToUse = formNonce || (typeof hth_login_ajax !== 'undefined' ? hth_login_ajax.nonce : '');

        if (!nonceToUse) {
            console.error('HTH Login: No nonce available');
            showMessage($messages, 'error', 'Security token missing. Please refresh the page and try again.');
            setLoadingState($submitBtn, false);
            return;
        }

        formData.set('nonce', nonceToUse);

        if (!formData.get('action')) {
            formData.set('action', 'hth_login');
        }

        $.ajax({
            url: hth_login_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (typeof response === 'string') {
                    try {
                        response = JSON.parse(response);
                    } catch (e) {
                        showMessage($messages, 'error', 'Invalid response from server. Please try again.');
                        setLoadingState($submitBtn, false);
                        return;
                    }
                }

                if (response && response.success) {
                    showMessage($messages, 'success', response.data.message);

                    setTimeout(function() {
                        if (response.data.redirect_url) {
                            window.location.href = response.data.redirect_url;
                        } else {
                            window.location.reload();
                        }
                    }, 1500);
                    return;
                }

                var data = response && response.data;
                if (data && data.force_native_login) {
                    submitUsingNativeFlow($form, data.native_login_url);
                    return;
                }

                if (data && data.refresh_nonce && data.new_nonce && retryCount < MAX_RETRIES) {
                    $form.find('input[name="nonce"]').val(data.new_nonce);
                    hth_login_ajax.nonce = data.new_nonce;
                    setTimeout(function() {
                        handleLoginForm($form, $submitBtn, $messages, retryCount + 1);
                    }, 150);
                    return;
                }

                var errMsg = (data && data.message) ? data.message : 'Login failed. Please try again.';
                showMessage($messages, 'error', errMsg);
                setLoadingState($submitBtn, false);
            },
            error: function(xhr, status, error) {
                console.error('Login error:', error);
                showMessage($messages, 'error', 'An error occurred. Please try again.');
                setLoadingState($submitBtn, false);
            }
        });
    }

    /**
     * Emergency fallback: convert current form to native wp-login POST and submit.
     * Handles cache mismatch where frontend still uses AJAX while server now requires 2FA native flow.
     */
    function submitUsingNativeFlow($form, nativeUrl) {
        if (!$form || !$form.length) {
            return;
        }

        var target = nativeUrl || (typeof hth_login_ajax !== 'undefined' ? hth_login_ajax.native_login_url : '');
        if (!target) {
            target = window.location.href;
        }

        var $user = $form.find('input[name="username"], input[name="log"], #username').first();
        var $pass = $form.find('input[name="password"], input[name="pwd"], #password').first();
        var $remember = $form.find('input[name="remember"], input[name="rememberme"], #remember').first();

        if ($user.length) {
            $user.attr('name', 'log');
        }
        if ($pass.length) {
            $pass.attr('name', 'pwd');
        }
        if ($remember.length) {
            $remember.attr('name', 'rememberme');
            $remember.val('forever');
        }

        if (!$form.find('input[name="testcookie"]').length) {
            $form.append('<input type="hidden" name="testcookie" value="1">');
        }
        if (!$form.find('input[name="wp-submit"]').length) {
            $form.append('<input type="hidden" name="wp-submit" value="Sign In">');
        }

        // AJAX endpoint markers are not needed in native login flow.
        $form.find('input[name="action"][value="hth_login"]').remove();
        $form.find('input[name="nonce"]').remove();

        $form.attr('method', 'post');
        $form.attr('action', target);
        $form.attr('data-hth-native-login', '1');

        // Submit without jQuery handlers to avoid AJAX intercept loops.
        var formNode = $form.get(0);
        if (formNode && typeof formNode.submit === 'function') {
            formNode.submit();
        }
    }

    /**
     * Handle login form submission
     */
    function handleLoginForm($form, $submitBtn, $messages, retryCount) {
        retryCount = retryCount || 0;

        if (!validateForm($form)) {
            return;
        }

        setLoadingState($submitBtn, true);

        if (retryCount === 0) {
            clearMessages($messages);
        }

        function afterNonceReady() {
            submitLoginPayload($form, $submitBtn, $messages, retryCount);
        }

        // First attempt: always pull a live nonce from admin-ajax (fixes full-page cache / stale shortcode HTML).
        // Retries after server-sent new_nonce skip prefetch and use the updated hidden field.
        if (retryCount === 0) {
            prefetchNonce($form, afterNonceReady);
        } else {
            afterNonceReady();
        }
    }
    
    /**
     * Validate form inputs
     */
    function validateForm($form) {
        let isValid = true;
        
        // Check required fields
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
        
        // Validate email format if username looks like email
        const username = $form.find('#username').val().trim();
        if (username && username.includes('@')) {
            if (!isValidEmail(username)) {
                showFieldError($form.find('#username'), 'Please enter a valid email address.');
                isValid = false;
            }
        }
        
        return isValid;
    }
    
    /**
     * Add input validation
     */
    function addInputValidation($form) {
        // Real-time validation
        $form.find('input').on('blur', function() {
            const $field = $(this);
            const value = $field.val().trim();
            
            if ($field.attr('required') && !value) {
                showFieldError($field, 'This field is required.');
            } else if ($field.attr('type') === 'email' && value && !isValidEmail(value)) {
                showFieldError($field, 'Please enter a valid email address.');
            } else {
                clearFieldError($field);
            }
        });
        
        // Clear errors on input
        $form.find('input').on('input', function() {
            clearFieldError($(this));
        });
    }
    
    /**
     * Add loading states
     */
    function addLoadingStates($submitBtn) {
        // Store original button content
        if (!$submitBtn.data('original-content')) {
            $submitBtn.data('original-content', $submitBtn.html());
        }
    }
    
    /**
     * Set loading state
     */
    function setLoadingState($submitBtn, isLoading) {
        if (isLoading) {
            $submitBtn.prop('disabled', true);
            $submitBtn.find('.btn-text').hide();
            $submitBtn.find('.btn-loading').addClass('show');
        } else {
            $submitBtn.prop('disabled', false);
            $submitBtn.find('.btn-text').show();
            $submitBtn.find('.btn-loading').removeClass('show');
        }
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
        const $error = $('<div class="invalid-feedback">' + message + '</div>');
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
     * Show message
     */
    function showMessage($container, type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const iconClass = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
        
        const $message = $(`
            <div class="alert ${alertClass}" role="alert">
                <i class="bi ${iconClass} me-2"></i>
                ${message}
            </div>
        `);
        
        $container.html($message);
        
        // Auto-hide success messages
        if (type === 'success') {
            setTimeout(function() {
                $message.fadeOut();
            }, 5000);
        }
    }
    
    /**
     * Clear messages
     */
    function clearMessages($container) {
        $container.empty();
    }
    
    /**
     * Validate email format
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Add smooth scrolling to form
     */
    function addSmoothScrolling() {
        // Smooth scroll to form on page load if there are errors
        if (window.location.hash === '#login-error') {
            const $form = $('#hth-login-form');
            if ($form.length) {
                $('html, body').animate({
                    scrollTop: $form.offset().top - 100
                }, 800);
            }
        }
    }
    
    /**
     * Add keyboard navigation
     */
    function addKeyboardNavigation() {
        $(document).on('keydown', function(e) {
            // Submit form on Enter key
            if (e.key === 'Enter' && $(e.target).closest('#hth-login-form').length) {
                const $form = $('#hth-login-form');
                if ($form.length) {
                    $form.submit();
                }
            }
        });
    }
    
    /**
     * Add accessibility features
     */
    function addAccessibilityFeatures() {
        // Add ARIA labels
        $('#username').attr('aria-label', 'Username or Email Address');
        $('#password').attr('aria-label', 'Password');
        $('#remember').attr('aria-label', 'Remember me for future logins');
        
        // Add focus management
        $('#hth-login-form').on('submit', function() {
            // Focus on first error field or first input
            const $firstError = $(this).find('.is-invalid').first();
            if ($firstError.length) {
                $firstError.focus();
            } else {
                $(this).find('input:first').focus();
            }
        });
    }
    
    // Initialize additional features
    addSmoothScrolling();
    addKeyboardNavigation();
    addAccessibilityFeatures();
    
})(jQuery);


