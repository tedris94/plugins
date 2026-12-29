/**
 * Auto-populate previous term data in Educare forms
 */
jQuery(document).ready(function($) {
    
    // Function to auto-populate previous term data
    function autoPopulatePreviousTerms() {
        // Get student details from the form
        var studentName = $('#Name').val();
        var studentClass = $('#Class').val();
        var studentYear = $('#Year').val();
        var currentExam = $('#Exam').val();
        
        if (!studentName || !studentClass || !studentYear) {
            return;
        }
        
        // Define previous terms mapping
        var previousTerms = {
            'First_Term_100': '1ST TERM EXAM',
            'Second_Term_100': '2ND TERM EXAM'
        };
        
        // For each previous term field
        Object.keys(previousTerms).forEach(function(fieldName) {
            var examName = previousTerms[fieldName];
            
            // Skip if this is the same exam (editing current term)
            if (currentExam === examName) {
                return;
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
                    exam_name: examName,
                    field_name: fieldName,
                    nonce: educare_ajax.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        // Populate the fields with previous term data
                        Object.keys(response.data).forEach(function(subjectName) {
                            var fieldValue = response.data[subjectName];
                            var fieldSelector = 'input[name="Subject[' + subjectName + '][' + fieldName + ']"]';
                            $(fieldSelector).val(fieldValue);
                        });
                    }
                },
                error: function() {
                    // Silently fail
                }
            });
        });
    }
    
    // Auto-populate when student details change
    $('#Name, #Class, #Year, #Exam').on('change', function() {
        // Add a small delay to ensure all fields are updated
        setTimeout(autoPopulatePreviousTerms, 500);
    });
    
    // Auto-populate when form loads (if student details are already filled)
    if ($('#Name').val() && $('#Class').val() && $('#Year').val()) {
        setTimeout(autoPopulatePreviousTerms, 1000);
    }
    
    // Add a button to manually trigger auto-population
    $('<button type="button" id="auto-populate-btn" class="button">Auto-fill Previous Terms</button>')
        .insertAfter('#Exam')
        .on('click', function() {
            autoPopulatePreviousTerms();
            $(this).text('Auto-filling...').prop('disabled', true);
            setTimeout(function() {
                $('#auto-populate-btn').text('Auto-fill Previous Terms').prop('disabled', false);
            }, 2000);
        });
}); 