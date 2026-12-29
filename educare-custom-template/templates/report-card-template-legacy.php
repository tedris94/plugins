<?php
/**
 * BOS Report Card legacy — duplicate of the default BOS template for independent design iteration.
 *
 * @package    Educare_Custom_Template
 * @subpackage Educare_Custom_Template/templates
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * BOS Report Card legacy template callback for Educare (duplicate of `educare_custom_template`).
 *
 * @param object|null $print The student data object containing details like marks, subjects, and remarks.
 * @param bool $template_details Optional. If true, returns the template information. Default is false.
 * @param bool $settings Optional. Not used in this function.
 * @return array|null The template information if $template_details is true, otherwise null.
 */
function educare_custom_template_legacy($print = null, $template_details = false, $settings = false) {
    // Debug: Add a simple test (commented out - uncomment for debugging)
    // echo '<!-- DEBUG: educare_custom_template_legacy called with: print=' . ($print ? 'YES' : 'NO') . ', template_details=' . ($template_details ? 'YES' : 'NO') . ' -->';

    // Return template information when called by Educare
    if (!$print && $template_details) {
        // Get custom thumbnail (allow override), fallback to this plugin's bundled thumbnail
        $custom_thumbnail = get_option('educare_custom_template_legacy_thumbnail');
        if (!empty($custom_thumbnail)) {
            // If a full URL is provided, use it; otherwise assume a filename inside this plugin's assets/img
            if (filter_var($custom_thumbnail, FILTER_VALIDATE_URL)) {
                $thumbnail_url = $custom_thumbnail;
            } else {
                $thumbnail_url = EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/img/' . ltrim($custom_thumbnail, '/');
            }
        } else {
            $thumbnail_url = EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/img/template-thumbnail.jpg';
        }

        // Define all terms/fields
        $fields = array(
            'term1' => array(
                'title' => 'CA 1',
                'subtitle' => '20%',
                'status' => 'checked',
                'default_value' => '20',
                'placeholder' => '20',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'term2' => array(
                'title' => 'CA 2',
                'subtitle' => '20%',
                'status' => 'checked',
                'default_value' => '20',
                'placeholder' => '20',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'term3' => array(
                'title' => 'CA 3',
                'subtitle' => '20%',
                'status' => 'checked',
                'default_value' => '20',
                'placeholder' => '20',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'ca_total' => array(
                'title' => 'Total CA',
                'subtitle' => '60%',
                'status' => 'checked',
                'default_value' => '60',
                'placeholder' => '60',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'exam' => array(
                'title' => 'Exam',
                'subtitle' => '40%',
                'status' => 'checked',
                'default_value' => '40',
                'placeholder' => '40',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'total' => array(
                'title' => 'Total',
                'subtitle' => '100%',
                'status' => 'checked',
                'default_value' => '100',
                'placeholder' => '100',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'First_Term_100' => array(
                'title' => '1st Term',
                'subtitle' => '100%',
                'status' => 'checked',
                'default_value' => '100',
                'placeholder' => '100',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'Second_Term_100' => array(
                'title' => '2nd Term',
                'subtitle' => '100%',
                'status' => 'checked',
                'default_value' => '100',
                'placeholder' => '100',
                'type' => 'number',
                'auto' => 'off',
                'hide' => 'off'
            ),
            'Cumulative_Average_100' => array(
                'title' => 'Cumulative',
                'subtitle' => 'Average',
                'status' => 'checked',
                'default_value' => '100',
                'placeholder' => '100',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'class_average' => array(
                'title' => 'Class',
                'subtitle' => 'Average',
                'status' => 'checked',
                'default_value' => '100.00',
                'placeholder' => '100.00',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'highest_in_class' => array(
                'title' => 'Highest',
                'subtitle' => 'in Class',
                'status' => 'checked',
                'default_value' => '100',
                'placeholder' => '100',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'lowest_in_class' => array(
                'title' => 'Lowest',
                'subtitle' => 'in Class',
                'status' => 'checked',
                'default_value' => '00',
                'placeholder' => '00',
                'type' => 'number',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'grade' => array(
                'title' => 'Grade',
                'subtitle' => '',
                'status' => 'checked',
                'default_value' => 'A',
                'placeholder' => 'A',
                'type' => 'text',
                'auto' => 'on',
                'hide' => 'off'
            ),
            'remark' => array(
                'title' => 'Remarks',
                'subtitle' => '',
                'status' => 'checked',
                'default_value' => 'Excellent',
                'placeholder' => 'Excellent',
                'type' => 'textarea',
                'auto' => 'on',
                'hide' => 'off'
            )
        );

        $template_info = array(
            'title' => 'BOS Report Card legacy',
            'thumbnail' => $thumbnail_url,
            'fields' => $fields,
            'import' => true
        );
        return $template_info;
    }

    // For certificate template
    if ($print && $template_details) {
        // Use our custom template's data processing instead of default
        return $print;
    }

    // Process student data using our custom template system
    // Don't use educare_process_default_result_system - use our own processing
    $student_data = $print; // Use the raw data directly

    // Get template settings
    $banner = educare_check_status('banner');
    $info = educare_check_status('details');
    $requred = educare_check_status('display');
    $requred_title = educare_requred_data($requred, true);

    // Get student details and others from the raw data
    $details = isset($student_data->Details) ? $student_data->Details : new stdClass();
    $others = isset($student_data->Others) ? $student_data->Others : new stdClass();
    
    // Ensure details is properly decoded
    if (is_string($details)) {
        $details = json_decode($details);
    }
    
    // Ensure others is properly decoded
    if (is_string($others)) {
        $others = json_decode($others);
    }

    // Get student data and calculate statistics using our custom approach
    // Don't use StudentResult class - use our own calculations
    $student_subjects = isset($student_data->Subject) ? $student_data->Subject : new stdClass();
    
    // Ensure subjects is properly decoded
    if (is_string($student_subjects)) {
        $student_subjects = json_decode($student_subjects);
    }
    
    // Get all subjects for the class from Educare settings to ensure all subjects are shown
    // even if they don't have data
    $all_class_subjects = array();
    
    // Try to get class-specific subjects first
    if (function_exists('educare_get_data') && !empty($student_data->Class)) {
        $class_subjects = educare_get_data('Class', $student_data->Class);
        if (is_array($class_subjects) && !empty($class_subjects)) {
            $all_class_subjects = $class_subjects;
        }
    }
    
    // Fallback to all subjects from global settings if class-specific not available
    if (empty($all_class_subjects)) {
        $subjects_list = educare_check_status('subjects');
        if ($subjects_list) {
            $subjects_obj = json_decode($subjects_list);
            if (is_object($subjects_obj)) {
                $all_class_subjects = array_keys((array) $subjects_obj);
            }
        }
    }
    
    // Merge student's actual subject data with all class subjects
    // This ensures all subjects appear in the Grade Sheet even if empty
    $subjects = new stdClass();
    
    // First, add all subjects from class settings with empty data structure
    foreach ($all_class_subjects as $subject_name) {
        if (!isset($student_subjects->$subject_name)) {
            // Create empty subject data structure
            $subjects->$subject_name = new stdClass();
        }
    }
    
    // Then, merge in the student's actual subject data (this will overwrite empty structures)
    if (is_object($student_subjects)) {
        foreach ($student_subjects as $subject_name => $subject_data) {
            $subjects->$subject_name = $subject_data;
        }
    }

    // Blank current-term cells + prior-term history + other subjects scored → treat as ABS
    if (function_exists('educare_apply_implicit_absent_marks_to_subjects')) {
        $subjects = educare_apply_implicit_absent_marks_to_subjects($subjects);
    }

    // Calculate total marks and subjects for current student
    $total_marks = 0;
    $total_subjects = 0;
    $subjects_offered = 0;
    $combineMarks = array();
    
    // Process subjects and calculate marks
    if (is_object($subjects)) {
        foreach ($subjects as $subject => $fields) {
            $subject_total = 0;
            $has_marks = false;

            if (function_exists('educare_subject_fields_summary')) {
                $summary = educare_subject_fields_summary($fields);
                $has_marks = $summary['has_entry'];
                $subject_total = $summary['total'];
            } elseif (is_object($fields)) {
                // Calculate CA total (term1 + term2 + term3)
                $ca_total = 0;
                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                    $ca_total += $fields->term1;
                    $has_marks = true;
                }
                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                    $ca_total += $fields->term2;
                    $has_marks = true;
                }
                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                    $ca_total += $fields->term3;
                    $has_marks = true;
                }
                
                // Add exam marks
                $exam_marks = 0;
                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                    $exam_marks = $fields->exam;
                    $has_marks = true;
                }
                
                // Total marks for this subject = CA total + exam marks
                $subject_total = $ca_total + $exam_marks;
            }
            
            if ($has_marks) {
                $combineMarks[$subject] = $subject_total;
                $total_marks += $subject_total;
                $total_subjects++;
                $subjects_offered++;
            }
        }
    }

    // Calculate student's average
    $student_average = $total_subjects > 0 ? round($total_marks / $total_subjects, 2) : 0;

    // Calculate position in class using Educare's StudentResult class with performance optimizations
    $position_in_class = 'N/A';
    $total_students = 0;
    $class_stats = array();
    $bos_class_summary_from_pupils = null;

    // Use the performance optimization class for better efficiency
    if (class_exists('Educare_Custom_Template_Performance')) {
        $stats = Educare_Custom_Template_Performance::get_cached_class_stats($student_data, $subjects);
        $class_stats = $stats['class_stats'];
        $position_in_class = $stats['position_in_class'];
        $total_students = $stats['total_students'];
        if (function_exists('educare_check_status') && (
            educare_check_status('report_card_class_summary_pupil_averages') === 'checked'
            || educare_check_status('grade_sheet_class_average_from_pupil_averages') === 'checked'
        ) && isset($stats['class_summary_pupil_mode']) && is_array($stats['class_summary_pupil_mode'])) {
            $bos_class_summary_from_pupils = $stats['class_summary_pupil_mode'];
        }
    } else {
        // Fallback to direct calculation if performance class is not available
        if (class_exists('StudentResult')) {
            $student_result = new StudentResult($student_data);
            $position_in_class = $student_result->positionInClass();
            $all_students = $student_result->getStudents(true);
            $total_students = is_array($all_students) ? count($all_students) : 0;
            
            if ($total_students > 0 && is_object($subjects)) {
                $class_averages = $student_result->classAverage();
                
                foreach ($subjects as $subject => $fields) {
                    if (is_object($fields)) {
                        $class_stats[$subject] = array(
                            'average' => isset($class_averages[$subject]) ? $class_averages[$subject] : 0,
                            'highest' => $student_result->positionInSubject($subject, 'highest_score'),
                            'lowest' => $student_result->positionInSubject($subject, 'lowest_score')
                        );
                    }
                }
            }
        }
    }

    // Get our custom template's field definitions
    // Get the actual field settings from Educare's card settings
    $results_card = educare_check_status('results_card');
    $grade_sheet_data = isset($results_card->grade_sheet) ? $results_card->grade_sheet : new stdClass();
    
    // DEBUG: Output the actual structure (commented out - uncomment for debugging)
    // echo '<!-- DEBUG: results_card type: ' . gettype($results_card) . ' -->';
    // if (is_object($results_card)) {
    //     echo '<!-- DEBUG: results_card properties: ' . implode(', ', array_keys((array)$results_card)) . ' -->';
    // }
    // echo '<!-- DEBUG: grade_sheet_data type: ' . gettype($grade_sheet_data) . ' -->';
    // if (is_object($grade_sheet_data)) {
    //     echo '<!-- DEBUG: grade_sheet_data properties: ' . implode(', ', array_keys((array)$grade_sheet_data)) . ' -->';
    //     // Output a sample of the structure
    //     if (!empty($grade_sheet_data)) {
    //         $sample = array_slice((array)$grade_sheet_data, 0, 5, true);
    //         echo '<!-- DEBUG: grade_sheet_data sample (first 5): ' . esc_html(print_r($sample, true)) . ' -->';
    //     }
    // }
    
    // Get the current template's field settings
    $current_template = educare_check_status('results_card_template');
    $template_fields = array();
    $using_fallback = false;
    $settings_source = 'none';
    
    // DEBUG: Check results_card->template structure (commented out - uncomment for debugging)
    // if (isset($results_card->template) && is_object($results_card->template)) {
    //     echo '<!-- DEBUG: results_card->template properties: ' . implode(', ', array_keys((array)$results_card->template)) . ' -->';
    //     if (isset($results_card->template->$current_template)) {
    //         echo '<!-- DEBUG: Found template->' . esc_html($current_template) . ' -->';
    //         $template_obj = $results_card->template->$current_template;
    //         if (is_object($template_obj) && isset($template_obj->grade_sheet)) {
    //             echo '<!-- DEBUG: template->' . esc_html($current_template) . '->grade_sheet properties: ' . implode(', ', array_keys((array)$template_obj->grade_sheet)) . ' -->';
    //         }
    //     }
    // }
    
    // Educare stores grade sheet settings in different possible structures:
    // 1. $results_card->template->{template_name}->grade_sheet (template-specific grade sheet fields)
    // 2. $results_card->template->{template_name} (template-specific, fields directly)
    // 3. $grade_sheet_data->fields (default fields)
    // 4. $grade_sheet_data itself IS the fields object (direct structure)
    
    // Try to get template-specific settings first - check results_card->template
    if (isset($results_card->template) && is_object($results_card->template)) {
        // Try current template name first
        if (isset($results_card->template->$current_template)) {
            $template_obj = $results_card->template->$current_template;
            // Check if it has a grade_sheet property
            if (is_object($template_obj) && isset($template_obj->grade_sheet) && is_object($template_obj->grade_sheet)) {
                $template_fields = $template_obj->grade_sheet;
                $settings_source = 'results_card->template->' . $current_template . '->grade_sheet';
            } elseif (is_object($template_obj)) {
                // Fields might be directly in the template object
                $template_fields = $template_obj;
                $settings_source = 'results_card->template->' . $current_template;
            }
        }
        // Try alternative template name
        if (empty($template_fields) && isset($results_card->template->{'educare-custom-template'})) {
            $template_obj = $results_card->template->{'educare-custom-template'};
            if (is_object($template_obj) && isset($template_obj->grade_sheet) && is_object($template_obj->grade_sheet)) {
                $template_fields = $template_obj->grade_sheet;
                $settings_source = 'results_card->template->educare-custom-template->grade_sheet';
            } elseif (is_object($template_obj)) {
                $template_fields = $template_obj;
                $settings_source = 'results_card->template->educare-custom-template';
            }
        }
        if (empty($template_fields) && isset($results_card->template->{'educare-custom-template-legacy'})) {
            $template_obj = $results_card->template->{'educare-custom-template-legacy'};
            if (is_object($template_obj) && isset($template_obj->grade_sheet) && is_object($template_obj->grade_sheet)) {
                $template_fields = $template_obj->grade_sheet;
                $settings_source = 'results_card->template->educare-custom-template-legacy->grade_sheet';
            } elseif (is_object($template_obj)) {
                $template_fields = $template_obj;
                $settings_source = 'results_card->template->educare-custom-template-legacy';
            }
        }
    }
    
    // If no template-specific settings, try default fields structure
    if (empty($template_fields)) {
        if (isset($grade_sheet_data->fields) && !empty($grade_sheet_data->fields)) {
            $template_fields = $grade_sheet_data->fields;
            $settings_source = 'grade_sheet_data->fields';
        } elseif (!empty($grade_sheet_data) && is_object($grade_sheet_data)) {
            // Check if grade_sheet_data itself is the fields object (direct structure)
            // This happens when settings are stored directly without a 'fields' wrapper
            $has_field_structure = false;
            $test_fields = array('term1', 'term2', 'term3', 'exam', 'total', 'First_Term_100', 'Second_Term_100', 'Cumulative_Average_100');
            foreach ($test_fields as $test_field) {
                if (isset($grade_sheet_data->$test_field) && is_object($grade_sheet_data->$test_field)) {
                    $has_field_structure = true;
                    break;
                }
            }
            
            if ($has_field_structure) {
                // grade_sheet_data IS the fields object
                $template_fields = $grade_sheet_data;
                $settings_source = 'grade_sheet_data (direct)';
            }
        }
    }
    
    // Ultimate fallback to hardcoded defaults
    if (empty($template_fields)) {
        $using_fallback = true;
        $settings_source = 'hardcoded_fallback';
            $template_fields = array(
                'term1' => (object)array(
                    'title' => 'CA 1',
                    'subtitle' => '20%',
                    'status' => 'checked'
                ),
                'term2' => (object)array(
                    'title' => 'CA 2',
                    'subtitle' => '20%',
                    'status' => 'checked'
                ),
                'term3' => (object)array(
                    'title' => 'CA 3',
                    'subtitle' => '20%',
                    'status' => 'checked'
                ),
                'ca_total' => (object)array(
                    'title' => 'Total CA',
                    'subtitle' => '60%',
                    'status' => 'checked'
                ),
                'exam' => (object)array(
                    'title' => 'Exam',
                    'subtitle' => '40%',
                    'status' => 'checked'
                ),
                'total' => (object)array(
                    'title' => 'Total',
                    'subtitle' => '100%',
                    'status' => 'checked'
                ),
                'First_Term_100' => (object)array(
                    'title' => '1st Term',
                    'subtitle' => 'Exam (100%)',
                    'status' => 'checked'
                ),
                'Second_Term_100' => (object)array(
                    'title' => '2nd Term',
                    'subtitle' => 'Exam (100%)',
                    'status' => 'checked'
                ),
                'Cumulative_Average_100' => (object)array(
                    'title' => 'Cumulative',
                    'subtitle' => 'Average',
                    'status' => 'checked'
                ),
                'class_average' => (object)array(
                    'title' => 'Class',
                    'subtitle' => 'Average',
                    'status' => 'checked'
                ),
                'highest_in_class' => (object)array(
                    'title' => 'Highest',
                    'subtitle' => 'in Class',
                    'status' => 'checked'
                ),
                'lowest_in_class' => (object)array(
                    'title' => 'Lowest',
                    'subtitle' => 'in Class',
                    'status' => 'checked'
                ),
                'grade' => (object)array(
                    'title' => 'Grade',
                    'subtitle' => '',
                    'status' => 'checked'
                ),
                'remark' => (object)array(
                    'title' => 'Remarks',
                    'subtitle' => '',
                    'status' => 'checked'
                )
            );
    }

    // Debug: Check template info
    // echo '<!-- DEBUG: Template fields count: ' . count($template_fields) . ' -->';

    // Use the actual field settings from Educare
    // Only include fields that are marked as 'checked' in settings
    // This ensures Cumulative_Average_100 and other fields are excluded when turned off
    $enabled_fields = array();
    
    // Ensure $template_fields is iterable (array or object)
    if (!is_array($template_fields) && !is_object($template_fields)) {
        $template_fields = array();
    }
    
    foreach ($template_fields as $field_key => $field_info) {
        // Handle both object and array formats
        $field_status = '';
        $field_title = '';
        $field_subtitle = '';
        $field_auto = 'off';
        $field_type = 'text';
        $field_default_value = '';
        $field_placeholder = '';
        
        if (is_object($field_info)) {
            $field_status = isset($field_info->status) ? $field_info->status : '';
            $field_title = isset($field_info->title) ? $field_info->title : '';
            $field_subtitle = isset($field_info->subtitle) ? $field_info->subtitle : '';
            $field_auto = isset($field_info->auto) ? $field_info->auto : 'off';
            $field_type = isset($field_info->type) ? $field_info->type : 'text';
            $field_default_value = isset($field_info->default_value) ? $field_info->default_value : '';
            $field_placeholder = isset($field_info->placeholder) ? $field_info->placeholder : '';
        } elseif (is_array($field_info)) {
            $field_status = isset($field_info['status']) ? $field_info['status'] : '';
            $field_title = isset($field_info['title']) ? $field_info['title'] : '';
            $field_subtitle = isset($field_info['subtitle']) ? $field_info['subtitle'] : '';
            $field_auto = isset($field_info['auto']) ? $field_info['auto'] : 'off';
            $field_type = isset($field_info['type']) ? $field_info['type'] : 'text';
            $field_default_value = isset($field_info['default_value']) ? $field_info['default_value'] : '';
            $field_placeholder = isset($field_info['placeholder']) ? $field_info['placeholder'] : '';
        }
        
        // Only add fields that are explicitly marked as 'checked'
        // Fields with status 'unchecked' or empty are excluded
        // This ensures Cumulative_Average_100 is not shown/calculated when turned off
        if ($field_status === 'checked') {
            $enabled_fields[$field_key] = array(
                'title' => $field_title,
                'subtitle' => $field_subtitle,
                'status' => $field_status,
                'auto' => $field_auto,
                'type' => $field_type,
                'default_value' => $field_default_value,
                'placeholder' => $field_placeholder
            );
        }
    }
    
    // Debug output - commented out (uncomment for debugging)
    // echo '<!-- DEBUG: Current template: ' . esc_html($current_template) . ' -->';
    // echo '<!-- DEBUG: Settings source: ' . esc_html($settings_source) . ' -->';
    // echo '<!-- DEBUG: Using fallback: ' . ($using_fallback ? 'YES' : 'NO') . ' -->';
    // $template_fields_count = is_array($template_fields) ? count($template_fields) : (is_object($template_fields) ? count((array)$template_fields) : 0);
    // echo '<!-- DEBUG: Template fields count: ' . $template_fields_count . ' -->';
    // echo '<!-- DEBUG: Enabled fields count: ' . count($enabled_fields) . ' -->';

    // Optional: hide 100%/cumulative term breakdown columns only; CA (term1–term3) columns always stay visible.
    if ( function_exists( 'educare_check_status' ) && function_exists( 'educare_is_grade_sheet_term_breakdown_column_key' ) && educare_check_status( 'grade_sheet_hide_term_breakdown_columns' ) === 'checked' ) {
        foreach ( array_keys( $enabled_fields ) as $_bos_hide_key ) {
            if ( educare_is_grade_sheet_term_breakdown_column_key( $_bos_hide_key ) ) {
                unset( $enabled_fields[ $_bos_hide_key ] );
            }
        }
    }

    // Calculate total columns for colspan
    $total_columns = count($enabled_fields) + 2; // +2 for S/N and Subjects columns

    // Marker for report-card.php (legacy-only layout tweaks)
    $educare_bos_legacy_report_card = true;

    // Use the report-card.php template file
    $template_path = __DIR__ . '/report-card.php';
    
    if (file_exists($template_path)) {
        include $template_path;
    } else {
        // Fallback to default template if file doesn't exist
        echo '<div class="error">Template file not found: ' . esc_html($template_path) . '</div>';
    }
}

// Apply or Install template
// Hook the function to the educare_results_card_template card action
add_action('educare_results_card_template', 'educare_custom_template_legacy', 1); 