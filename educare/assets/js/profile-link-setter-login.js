/**
 * Educare Profile Link Setter - Login Page JavaScript
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Dismiss message functionality
    window.dismissMessage = function() {
        $('.educare-login-message').fadeOut();
    };
    
    // Add click handler for dismiss button
    $(document).on('click', '.dismiss-message', function() {
        dismissMessage();
    });
    
    // Auto-dismiss messages after 5 seconds
    setTimeout(function() {
        $('.educare-login-message').fadeOut();
    }, 5000);
    
    // Add loading state to login form
    $('#loginform').on('submit', function() {
        var form = $(this);
        var submitButton = form.find('#wp-submit');
        
        // Show loading state
        submitButton.prop('disabled', true).val('Logging in...');
        form.addClass('loading');
        
        // Re-enable after a delay (in case of validation errors)
        setTimeout(function() {
            submitButton.prop('disabled', false).val('Log In');
            form.removeClass('loading');
        }, 3000);
    });
    
    // Add focus effects to form fields
    $('#user_login, #user_pass').on('focus', function() {
        $(this).addClass('focused');
    }).on('blur', function() {
        $(this).removeClass('focused');
    });
    
    // Add keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Enter key to submit form
        if (e.key === 'Enter' && !$('#loginform').hasClass('loading')) {
            $('#wp-submit').click();
        }
        
        // Escape key to dismiss messages
        if (e.key === 'Escape') {
            $('.educare-login-message').fadeOut();
        }
    });
    
    // Add accessibility improvements
    $('.educare-login-message button.dismiss-message').attr('aria-label', 'Dismiss message');
    
    // Add smooth animations
    $('.educare-login-container').hide().fadeIn(500);
    
    // Handle form validation errors
    if ($('#login_error').length > 0) {
        $('#login_error').addClass('educare-login-message');
    }
    
    // Handle success messages
    if ($('.message').length > 0) {
        $('.message').addClass('educare-login-message');
    }
    
    // Mobile-specific enhancements
    function initMobileEnhancements() {
        // Check if device is mobile
        var isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || 
                      window.innerWidth <= 768;
        
        if (isMobile) {
            // Add mobile-specific classes
            $('body').addClass('educare-mobile');
            
            // Enhance touch interactions
            $('.educare-login-container').addClass('educare-touch-optimized');
            
            // Add swipe to dismiss for messages
            var startX, startY, endX, endY;
            
            $('.educare-login-message').on('touchstart', function(e) {
                startX = e.originalEvent.touches[0].clientX;
                startY = e.originalEvent.touches[0].clientY;
            });
            
            $('.educare-login-message').on('touchend', function(e) {
                endX = e.originalEvent.changedTouches[0].clientX;
                endY = e.originalEvent.changedTouches[0].clientY;
                
                var diffX = startX - endX;
                var diffY = startY - endY;
                
                // Swipe left or right to dismiss
                if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
                    dismissMessage();
                }
            });
            
            // Prevent zoom on input focus (iOS)
            $('input[type="text"], input[type="password"]').on('focus', function() {
                if (/iPad|iPhone|iPod/.test(navigator.userAgent)) {
                    $(this).css('font-size', '16px');
                }
            });
            
            // Add haptic feedback for buttons (if supported)
            $('.button, .wp-hide-pw').on('touchstart', function() {
                if (navigator.vibrate) {
                    navigator.vibrate(50);
                }
            });
        }
    }
    
    // Initialize mobile enhancements
    initMobileEnhancements();
    
    // Handle orientation change
    $(window).on('orientationchange', function() {
        setTimeout(function() {
            // Recalculate positions after orientation change
            $('.educare-login-container').css('margin-top', '');
            initMobileEnhancements();
        }, 100);
    });
    
    // Handle window resize
    $(window).on('resize', function() {
        clearTimeout(window.resizeTimer);
        window.resizeTimer = setTimeout(function() {
            initMobileEnhancements();
        }, 250);
    });
    
    // Add password toggle button enhancements
    function enhancePasswordToggle() {
        var toggleButton = $('.wp-hide-pw');
        var passwordField = $('#user_pass');
        
        if (toggleButton.length && passwordField.length) {
            // Ensure proper positioning
            $('.user-pass-wrap').css('position', 'relative');
            
            // Add aria-label for accessibility
            toggleButton.attr('aria-label', 'Toggle password visibility');
            
            // Add touch-friendly sizing for mobile
            if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
                toggleButton.css({
                    'min-width': '44px',
                    'min-height': '44px'
                });
            }
        }
    }
    
    // Initialize password toggle enhancements
    enhancePasswordToggle();
    
    // Handle dynamic content loading
    $(document).on('DOMNodeInserted', function(e) {
        if ($(e.target).hasClass('wp-hide-pw')) {
            enhancePasswordToggle();
        }
    });
    
    // Add viewport meta tag if not present (for better mobile experience)
    if (!$('meta[name="viewport"]').length) {
        $('head').append('<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">');
    }
    
    // Performance optimization: Debounce scroll events
    var scrollTimer;
    $(window).on('scroll', function() {
        clearTimeout(scrollTimer);
        scrollTimer = setTimeout(function() {
            // Handle scroll-based animations if needed
        }, 16); // 60fps
    });
    
    // Add error handling for failed image loads
    $('.educare-login-logo img').on('error', function() {
        $(this).hide();
        $(this).siblings('p').show().text('Logo not available');
    });
    
    // Add loading state for form submission
    $('#loginform').on('submit', function() {
        var submitBtn = $('#wp-submit');
        var originalText = submitBtn.val();
        
        submitBtn.prop('disabled', true)
                 .val('Logging in...')
                 .addClass('educare-loading');
        
        // Re-enable button after timeout (in case of validation errors)
        setTimeout(function() {
            submitBtn.prop('disabled', false)
                     .val(originalText)
                     .removeClass('educare-loading');
        }, 5000);
    });
});

