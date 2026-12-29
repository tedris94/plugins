/**
 * Simple Auto-fill for Previous Term Data
 * This script will auto-populate 1st Term and 2nd Term fields
 */
jQuery(document).ready(function($) {
    
    // Immediately remove any existing auto-fill buttons
    $('#auto-fill-btn').remove();
    $('button[data-auto-fill]').remove();
    $('button:contains("Auto-fill Previous Terms")').remove();
    
    // Function to auto-fill previous term data
    function autoFillPreviousTerms() {
        var studentName = $('#Name').val();
        var studentClass = $('#Class').val();
        var studentYear = $('#Year').val();
        var currentExam = $('#Exam').val();
        
        if (!studentName || !studentClass || !studentYear) {
            return;
        }
        
        // Show loading message
        if ($('#auto-fill-status').length === 0) {
            $('<div id="auto-fill-status" style="background: #e7f3ff; padding: 10px; margin: 10px 0; border-left: 4px solid #0073aa;"></div>')
                .insertAfter('#Exam')
                .html('Auto-filling previous term data...');
        }
        
        // Make AJAX request to get previous term data
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_get_previous_term_data',
                student_name: studentName,
                student_class: studentClass,
                student_year: studentYear,
                nonce: educare_ajax.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    var filledCount = 0;
                    
                    // Fill 1st Term data
                    if (response.data.first_term) {
                        Object.keys(response.data.first_term).forEach(function(subject) {
                            var value = response.data.first_term[subject];
                            var fieldSelector = 'input[name="Subject[' + subject + '][First_Term_100]"]';
                            $(fieldSelector).val(value);
                            filledCount++;
                        });
                    }
                    
                    // Fill 2nd Term data
                    if (response.data.second_term) {
                        Object.keys(response.data.second_term).forEach(function(subject) {
                            var value = response.data.second_term[subject];
                            var fieldSelector = 'input[name="Subject[' + subject + '][Second_Term_100]"]';
                            $(fieldSelector).val(value);
                            filledCount++;
                        });
                    }
                    
                    if (filledCount > 0) {
                        $('#auto-fill-status').html('✓ Auto-filled ' + filledCount + ' previous term fields').css('background', '#d4edda').css('border-left-color', '#28a745');
                    } else {
                        $('#auto-fill-status').html('No previous term data found').css('background', '#f8d7da').css('border-left-color', '#dc3545');
                    }
                } else {
                    $('#auto-fill-status').html('No previous term data available').css('background', '#fff3cd').css('border-left-color', '#ffc107');
                }
            },
            error: function() {
                $('#auto-fill-status').html('Error loading previous term data').css('background', '#f8d7da').css('border-left-color', '#dc3545');
            }
        });
    }
    
    // Auto-fill when student details change
    $('#Name, #Class, #Year').on('change', function() {
        setTimeout(autoFillPreviousTerms, 1000);
    });
    
    // Auto-fill when form loads (if student details are already filled)
    if ($('#Name').val() && $('#Class').val() && $('#Year').val()) {
        setTimeout(autoFillPreviousTerms, 2000);
    }
    
    // Auto-fill button removed as requested - no manual trigger button
}); 