/**
 * Educare front-end functionality
 *
 * Autor: FixBD
 * Autor Link: https://fixbd.net
 * Source: https://github.com/fixbd/educare/assets/js/educare.js
 *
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

// jQuery 
jQuery(document).ready(function($) {
  $(document).on("click", "#educareResults #educareForm .results_button", function(event) {
    // prevent the default form submission
    event.preventDefault();
    // Retrieve the name attribute of the submit button that triggered the form submission.
    var actionFor = $(this).attr('name');
    var form_data = $(this).parents('form').serialize();
    // disables all submit buttons and buttons within the form whenever a form is submitted.
    $(this).parents('form').find(':submit', 'button').prop('disabled', true);

    $.ajax({
      url: educareAjax.url,
      type: 'POST',
      data: {
        action: 'educare_results_form', // call educare shortcode
        nonce: educareAjax.nonce,       // form security
        form_data: form_data,           // form data to pass
        action_for: actionFor,          // results || certificate
        settings: shortcodeSettings     // sent shortcode_atts() || $attr
      },
      beforeSend: function(event) {
        // Show loading spinner
        $('#educare-loading').fadeIn();
      },
      success: function(data) {
        // Show data
        $('#educareResults').html(data);
      },
      error: function(data) {
        // Show error
        // console.log(data);
        $('#educareResults').html('<div class="notice notice-error is-dismissible"><p>Sorry, database connection error!</p></div>');
      },
      complete: function() {
        // anabled all submit buttons and buttons within the form whenever process is complete.
        $(this).parents('form').find(':submit', 'button').prop('disabled', false);
        // Hide loading spinner
        $('#educare-loading').fadeOut();
        // Reset google reCHAPTCHA
        grecaptcha.reset();
      }
    });
  });

  $(document).on("click", ".print_button", function(event) {
    // Check if user is principal and disable print functionality
    var isPrincipal = false;
    if (typeof educare_ajax !== 'undefined' && educare_ajax.is_principal) {
      isPrincipal = true;
    } else if (typeof educare_ajax !== 'undefined' && educare_ajax.user_roles) {
      // Check if user has educare_principal role
      isPrincipal = educare_ajax.user_roles.indexOf('educare_principal') !== -1;
    }
    
    if (isPrincipal) {
      event.preventDefault();
      alert('Print functionality is not available for principals.');
      return false;
    }
    window.print();
  });

  $(document).on("click", ".undo-button", function(event) {
    window.location.href = window.location.href;
  });

  // After page load, add the 'tab-pane' class to #Pathways-Mapping
  setTimeout(function() {
    $('#Progress-Report').addClass('tab-pane');
  }, 1000); // 1000 milliseconds = 1 second
  
  // Additional check: If educare_ajax is not available, try to check user role directly
  var isPrincipal = false;
  if (typeof educare_ajax !== 'undefined' && educare_ajax.is_principal) {
    isPrincipal = true;
  } else if (typeof educare_ajax !== 'undefined' && educare_ajax.user_roles) {
    // Check if user has educare_principal role
    isPrincipal = educare_ajax.user_roles.indexOf('educare_principal') !== -1;
  }
  
  // If we couldn't determine the role yet, wait a bit and check again
  if (!isPrincipal && typeof educare_ajax !== 'undefined' && educare_ajax.debug_info && educare_ajax.debug_info.is_logged_in) {
    // Check multiple times to ensure we catch the role
    var checkCount = 0;
    var maxChecks = 10;
    
    function checkRolePeriodically() {
      checkCount++;
      
      if (educare_ajax.is_principal || (educare_ajax.user_roles && educare_ajax.user_roles.indexOf('educare_principal') !== -1)) {
        disablePrintForPrincipal();
        return;
      }
      
      if (checkCount < maxChecks) {
        setTimeout(checkRolePeriodically, 1000); // Check every second
      }
    }
    
    setTimeout(checkRolePeriodically, 1000); // Start checking after 1 second
  }
  
  // Function to disable print functionality for principals
  function disablePrintForPrincipal() {
    // Disable browser print shortcuts (Ctrl+P, Cmd+P)
    $(document).off('keydown.principalPrint').on('keydown.principalPrint', function(event) {
      if ((event.ctrlKey || event.metaKey) && event.key === 'p') {
        event.preventDefault();
        alert('Print functionality is not available for principals.');
        return false;
      }
    });
    
    // Disable right-click context menu
    $(document).off('contextmenu.principalPrint').on('contextmenu.principalPrint', function(event) {
      event.preventDefault();
      return false;
    });
    
    // Disable browser print dialog
    if (window.principalPrintListener) {
      window.removeEventListener('beforeprint', window.principalPrintListener);
    }
    window.principalPrintListener = function(event) {
      event.preventDefault();
      alert('Print functionality is not available for principals.');
      return false;
    };
    window.addEventListener('beforeprint', window.principalPrintListener);
    
    // Override window.print function
    window.originalPrint = window.print;
    window.print = function() {
      alert('Print functionality is not available for principals.');
      return false;
    };
  }
  
  // Disable print functionality for principals
  if (isPrincipal) {
    disablePrintForPrincipal();
    
    // Also hide any print buttons that might be visible
    $('.print_button').hide();
  }
  
  // Additional safety: Check for print buttons every few seconds and hide them for principals
  setInterval(function() {
    if (isPrincipal || (typeof educare_ajax !== 'undefined' && educare_ajax.is_principal)) {
      var printButtons = $('.print_button');
      if (printButtons.length > 0) {
        printButtons.hide();
      }
    }
  }, 3000); // Check every 3 seconds
});