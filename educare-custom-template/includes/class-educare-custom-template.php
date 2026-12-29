<?php
/**
 * Main plugin class
 *
 * @package    Educare_Custom_Template
 * @subpackage Educare_Custom_Template/includes
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Performance optimization class for class statistics calculations
 */
class Educare_Custom_Template_Performance {
    
    /**
     * Batch process class statistics for better performance
     *
     * @param object $student_result StudentResult object
     * @param object $subjects Student subjects data
     * @return array Class statistics
     */
    public static function batch_process_class_stats($student_result, $subjects) {
        $class_stats = array();
        
        if (!$student_result || !$subjects) {
            return $class_stats;
        }
        
        // Use our fixed calculation method instead of the broken StudentResult methods
        $class_stats = self::fix_student_result_calculations($student_result, $subjects);
        
        return $class_stats;
    }
    
    /**
     * Get cached class statistics or calculate and cache them
     *
     * @param object $student_data Student data object
     * @param object $subjects Student subjects data
     * @return array Cached or calculated class statistics
     */
    public static function get_cached_class_stats($student_data, $subjects) {
        $pupil_summary_flag = (function_exists('educare_check_status') && (
            educare_check_status('report_card_class_summary_pupil_averages') === 'checked'
            || educare_check_status('grade_sheet_class_average_from_pupil_averages') === 'checked'
        )) ? '1' : '0';
        // Cache key includes pupil-summary mode so toggling settings does not serve stale aggregates.
        $cache_key = 'educare_class_stats_abs2_' . md5($student_data->Class . $student_data->Exam . $student_data->Year . $pupil_summary_flag);
        
        // Try to get cached data (shared class aggregates only — not per-student position).
        $cached_stats = wp_cache_get($cache_key, 'educare_results');
        
        if ($cached_stats !== false) {
            $stats = $cached_stats;
            $stats['position_in_class'] = self::resolve_position_in_class_for_student($student_data);
            return $stats;
        }
        
        // Calculate fresh statistics
        $stats = self::calculate_fresh_class_stats($student_data, $subjects);
        
        // Cache shared class data for 1 hour; position is pupil-specific and must not be cached.
        $cache_payload = $stats;
        unset($cache_payload['position_in_class']);
        wp_cache_set($cache_key, $cache_payload, 'educare_results', 3600);
        
        return $stats;
    }

    /**
     * Resolve class position for one pupil (never served from the class-wide object cache).
     *
     * @param object $student_data Current result row.
     * @return int|string Position number or 'N/A'.
     */
    private static function resolve_position_in_class_for_student($student_data) {
        if (!class_exists('StudentResult') || !is_object($student_data)) {
            return 'N/A';
        }

        try {
            $student_result = new StudentResult($student_data);
            return self::calculate_custom_position_in_class($student_data, $student_result);
        } catch (Exception $e) {
            return 'N/A';
        }
    }
    
    /**
     * Calculate fresh class statistics using ONLY real Educare calculations
     *
     * @param object $student_data Student data object
     * @param object $subjects Student subjects data
     * @return array Fresh class statistics
     */
    private static function calculate_fresh_class_stats($student_data, $subjects) {
        $stats = array(
            'class_stats' => array(),
            'position_in_class' => 'N/A',
            'total_students' => 0
        );
        
        // CRITICAL: Only use real Educare StudentResult calculations
        if (!class_exists('StudentResult')) {
            return $stats;
        }
        
        try {
            $student_result = new StudentResult($student_data);
            
            // Use our custom position calculation instead of the potentially broken StudentResult method
            $stats['position_in_class'] = self::calculate_custom_position_in_class($student_data, $student_result);
            
            $all_students = $student_result->getStudents(true);
            $stats['total_students'] = is_array($all_students) ? count($all_students) : 0;
            
            if ($stats['total_students'] > 0 && is_object($subjects)) {
                $stats['class_stats'] = self::batch_process_class_stats($student_result, $subjects);
            }

            if (function_exists('educare_check_status') && (
                educare_check_status('report_card_class_summary_pupil_averages') === 'checked'
                || educare_check_status('grade_sheet_class_average_from_pupil_averages') === 'checked'
            )) {
                $stats['class_summary_pupil_mode'] = self::compute_class_summary_from_pupil_averages($student_data);
            }
        } catch (Exception $e) {
            // Return empty stats instead of simulated ones
            return $stats;
        }
        
        return $stats;
    }

    /**
     * Pupil's Average for one student: mean of per-subject totals (term1+term2+term3+exam).
     * ABS marks count as 0 and still include the subject in the denominator.
     *
     * @param object|null $subjects Decoded Subject object for one student.
     * @return float|null Average or null if no countable subjects.
     */
    public static function pupil_average_from_subjects_object($subjects) {
        if (!is_object($subjects) && !is_array($subjects)) {
            return null;
        }
        if (function_exists('educare_apply_implicit_absent_marks_to_subjects')) {
            $subjects = educare_apply_implicit_absent_marks_to_subjects($subjects);
        }
        if (!is_object($subjects) && !is_array($subjects)) {
            return null;
        }
        // Normalize array to object iteration
        if (is_array($subjects)) {
            $subjects = json_decode(wp_json_encode($subjects));
        }
        if (!is_object($subjects)) {
            return null;
        }
        $total_marks = 0;
        $total_subjects = 0;
        foreach ($subjects as $subject => $fields) {
            if (!is_object($fields) && !is_array($fields)) {
                continue;
            }
            if (function_exists('educare_subject_fields_summary')) {
                $summary = educare_subject_fields_summary($fields);
                if ($summary['has_entry']) {
                    $total_marks += $summary['total'];
                    $total_subjects++;
                }
                continue;
            }
            $ca_total = 0;
            $has_marks = false;
            foreach (array('term1', 'term2', 'term3') as $t) {
                if (isset($fields->$t) && is_numeric($fields->$t) && $fields->$t > 0) {
                    $ca_total += (float) $fields->$t;
                    $has_marks = true;
                }
            }
            $exam_marks = 0;
            if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                $exam_marks = (float) $fields->exam;
                $has_marks = true;
            }
            $subject_total = $ca_total + $exam_marks;
            if ($has_marks && $subject_total > 0) {
                $total_marks += $subject_total;
                $total_subjects++;
            }
        }
        if ($total_subjects <= 0) {
            return null;
        }
        return round($total_marks / $total_subjects, 2);
    }

    /**
     * Class Average = mean of each pupil's overall average; Highest/Lowest = max/min of those averages.
     *
     * @param object $student_data Current row (provides class/exam/year via StudentResult).
     * @return array{ class_average: string|float, highest: string|float, lowest: string|float } Empty strings if unavailable.
     */
    public static function compute_class_summary_from_pupil_averages($student_data) {
        $out = array(
            'class_average' => '',
            'highest' => '',
            'lowest' => '',
        );
        if (!class_exists('StudentResult') || !is_object($student_data)) {
            return $out;
        }
        try {
            $student_result = new StudentResult($student_data);
            $all_students = $student_result->getStudents(true);
            if (!is_array($all_students) || empty($all_students)) {
                return $out;
            }
            $averages = array();
            foreach ($all_students as $student) {
                if (!isset($student->Subject)) {
                    continue;
                }
                $decoded = json_decode($student->Subject);
                $avg = self::pupil_average_from_subjects_object($decoded);
                if ($avg !== null) {
                    $averages[] = $avg;
                }
            }
            if (empty($averages)) {
                return $out;
            }
            $out['class_average'] = round(array_sum($averages) / count($averages), 2);
            $out['highest'] = round(max($averages), 2);
            $out['lowest'] = round(min($averages), 2);
        } catch (Exception $e) {
            return $out;
        }
        return $out;
    }

    /**
     * Custom position calculation that ensures proper ranking by overall average
     *
     * @param object $student_data Current student data
     * @param object $student_result StudentResult object
     * @return int Position in class
     */
    private static function calculate_custom_position_in_class($student_data, $student_result) {
        try {
            $all_students = $student_result->getStudents(true);
            
            if (!$all_students || !is_array($all_students)) {
                return 'N/A';
            }
            
            $student_averages = array();
            $current_student_id = $student_data->id;
            
            // Calculate average for each student using the same method as our template
            foreach ($all_students as $student) {
                $student_id = $student->id;
                $subjects = json_decode($student->Subject);
                $avg = self::pupil_average_from_subjects_object($subjects);
                $student_averages[$student_id] = ($avg !== null) ? $avg : 0;
            }
            
            // Sort students by average in descending order (highest first)
            arsort($student_averages);
            
            // Calculate positions with proper tie handling
            $positions = array();
            $current_position = 0; // Start at 0, will be set to 1 for first student
            $previous_average = null;
            $students_at_current_position = 0;
            
            foreach ($student_averages as $student_id => $average) {
                // If this is a tie with the previous student, give the same position
                if ($previous_average !== null && $average == $previous_average) {
                    // This is a tie - give the same position
                    $positions[$student_id] = $current_position;
                    $students_at_current_position++;
                } else {
                    // New position - increment by the number of students at the previous position
                    if ($students_at_current_position > 0) {
                        $current_position += $students_at_current_position;
                    } else {
                        $current_position = 1; // First student gets position 1
                    }
                    $positions[$student_id] = $current_position;
                    $students_at_current_position = 1;
                }
                
                $previous_average = $average;
            }
            
            // Find position of current student
            if (isset($positions[$current_student_id])) {
                $final_position = $positions[$current_student_id];
                return $final_position;
            }
            
            return 'N/A';
            
        } catch (Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Manual verification of class statistics calculations
     * This function helps debug and verify that calculations are correct
     *
     * @param object $student_data Student data object
     * @param object $subjects Student subjects data
     * @return array Manual verification results
     */
    public static function manual_verification($student_data, $subjects) {
        $verification = array();
        
        if (!class_exists('StudentResult')) {
            return $verification;
        }
        
        try {
            $student_result = new StudentResult($student_data);
            $all_students = $student_result->getStudents(true);
            
            if (!$all_students || !is_array($all_students)) {
                return $verification;
            }
            
            // Manual calculation for each subject
            if (is_object($subjects)) {
                foreach ($subjects as $subject_name => $subject_fields) {
                    
                    $subject_totals = array();
                    $subject_students = 0;
                    
                    // Calculate manually for each student
                    foreach ($all_students as $student) {
                        $student_subjects = json_decode($student->Subject);
                        if ($student_subjects && isset($student_subjects->$subject_name)) {
                            $student_marks = $student_subjects->$subject_name;
                            
                            // Calculate total marks for this student in this subject
                            $total_marks = 0;
                            $has_marks = false;
                            
                            // Check for different possible field names
                            $possible_fields = array('term1', 'term2', 'term3', 'exam', 'marks');
                            
                            foreach ($possible_fields as $field) {
                                if (isset($student_marks->$field) && is_numeric($student_marks->$field) && $student_marks->$field > 0) {
                                    $total_marks += $student_marks->$field;
                                    $has_marks = true;
                                }
                            }
                            
                            if ($has_marks) {
                                $subject_totals[] = $total_marks;
                                $subject_students++;
                            }
                        }
                    }
                    
                    if ($subject_students > 0) {
                        $manual_average = array_sum($subject_totals) / $subject_students;
                        $manual_highest = max($subject_totals);
                        $manual_lowest = min($subject_totals);
                        
                        $verification[$subject_name] = array(
                            'manual_average' => round($manual_average, 2),
                            'manual_highest' => $manual_highest,
                            'manual_lowest' => $manual_lowest,
                            'total_students' => $subject_students,
                            'all_totals' => $subject_totals
                        );
                    }
                }
            }
            
        } catch (Exception $e) {
            // Error handling
        }
        
        return $verification;
    }

    /**
     * Fix StudentResult calculations by providing correct field names
     * This method overrides the default combineMarks behavior to include 'exam' field
     *
     * @param object $student_result StudentResult object
     * @param object $subjects Student subjects data
     * @return array Fixed class statistics
     */
    public static function fix_student_result_calculations($student_result, $subjects) {
        $class_stats = array();
        
        if (!$student_result || !$subjects) {
            return $class_stats;
        }
        
        // Get all students for manual calculation
        $all_students = $student_result->getStudents(true);
        
        if (!$all_students || !is_array($all_students)) {
            return $class_stats;
        }
        
        // Calculate manually for each subject
        foreach ($subjects as $subject_name => $subject_fields) {
            $subject_totals = array();
            $subject_students = 0;
            
            // Calculate manually for each student
            foreach ($all_students as $student) {
                $student_subjects = json_decode($student->Subject);
                if (function_exists('educare_apply_implicit_absent_marks_to_subjects')) {
                    $student_subjects = educare_apply_implicit_absent_marks_to_subjects($student_subjects);
                }
                if ($student_subjects && isset($student_subjects->$subject_name)) {
                    $student_marks = $student_subjects->$subject_name;

                    if (function_exists('educare_subject_fields_summary')) {
                        $summary = educare_subject_fields_summary($student_marks);
                        if ($summary['has_entry']) {
                            $subject_totals[] = $summary['total'];
                            $subject_students++;
                        }
                        continue;
                    }
                    
                    // Calculate total marks for this student in this subject
                    $total_marks = 0;
                    $has_marks = false;
                    
                    // Calculate CA total (term1 + term2 + term3)
                    $ca_total = 0;
                    if (isset($student_marks->term1) && is_numeric($student_marks->term1) && $student_marks->term1 > 0) {
                        $ca_total += $student_marks->term1;
                        $has_marks = true;
                    }
                    if (isset($student_marks->term2) && is_numeric($student_marks->term2) && $student_marks->term2 > 0) {
                        $ca_total += $student_marks->term2;
                        $has_marks = true;
                    }
                    if (isset($student_marks->term3) && is_numeric($student_marks->term3) && $student_marks->term3 > 0) {
                        $ca_total += $student_marks->term3;
                        $has_marks = true;
                    }
                    
                    // Add exam marks
                    $exam_marks = 0;
                    if (isset($student_marks->exam) && is_numeric($student_marks->exam) && $student_marks->exam > 0) {
                        $exam_marks = $student_marks->exam;
                        $has_marks = true;
                    }
                    
                    // Total marks = CA total + exam marks
                    $total_marks = $ca_total + $exam_marks;
                    
                    if ($has_marks && $total_marks > 0) {
                        $subject_totals[] = $total_marks;
                        $subject_students++;
                    }
                }
            }
            
            if ($subject_students > 0) {
                $manual_average = array_sum($subject_totals) / $subject_students;
                $manual_highest = max($subject_totals);
                $manual_lowest = min($subject_totals);
                
                $class_stats[$subject_name] = array(
                    'average' => round($manual_average, 2),
                    'highest' => $manual_highest,
                    'lowest' => $manual_lowest
                );
            }
        }
        
        return $class_stats;
    }
}

/**
 * Main plugin class
 */
class Educare_Custom_Template {

    /**
     * Initialize the plugin
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Plugin initialization code here
        add_action('init', array($this, 'register_grading_key_setting'), 20);
        add_action('init', array($this, 'add_template'));
        add_action('init', array($this, 'auto_populate_previous_terms'), 10); // Add this line
    }

    /**
     * Register grading key setting
     */
    public function register_grading_key_setting() {
        // Only add this setting once
        if (!get_option('educare_grading_key_setting_added')) {
            add_action('init', function() {
                $settings = get_option('educare_settings', array());
                
                // Convert to object if it's an array
                if (is_array($settings)) {
                    $settings = (object) $settings;
                }
                
                // Add grading_key setting if it doesn't exist
                if (!isset($settings->grading_key)) {
                    $settings->grading_key = 'unchecked'; // Default to unchecked
                    update_option('educare_settings', $settings);
                }
                
                // Mark as added
                update_option('educare_grading_key_setting_added', true);
            });
            
            // Add admin notice to inform about the new setting
            add_action('admin_notices', function() {
                if (isset($_GET['page']) && $_GET['page'] === 'educare-settings') {
                    echo '<div class="notice notice-info is-dismissible">';
                    echo '<p><strong>Educare Custom Template:</strong> A new "Key to Grading" option has been added to Card Settings. You can enable it to show the grading system table on result cards.</p>';
                    echo '</div>';
                }
            });
        }
    }

    /**
     * Add custom template to Educare
     */
    public function add_template($templates) {
        $templates['educare-custom-template'] = array(
            'title' => 'BOS Report Card Template',
            'file' => plugin_dir_path(__FILE__) . '../templates/report-card-template.php',
            'function' => 'educare_custom_template'
        );
        $templates['educare-custom-template-legacy'] = array(
            'title' => 'BOS Report Card legacy',
            'file' => plugin_dir_path(__FILE__) . '../templates/report-card-template-legacy.php',
            'function' => 'educare_custom_template_legacy'
        );
        return $templates;
    }

    /**
     * Auto-populate previous term data when adding/editing marks
     */
    public function auto_populate_previous_terms() {
        // Hook into Educare's form processing
        add_action('wp_ajax_educare_add_results', array($this, 'populate_previous_term_data'), 5);
        add_action('wp_ajax_educare_update_results', array($this, 'populate_previous_term_data'), 5);
        
        // Add AJAX handler for JavaScript auto-populate
        add_action('wp_ajax_educare_get_previous_term_data', array($this, 'ajax_get_previous_term_data'));
        add_action('wp_ajax_nopriv_educare_get_previous_term_data', array($this, 'ajax_get_previous_term_data'));
    }

    /**
     * AJAX handler to get previous term data
     */
    public function ajax_get_previous_term_data() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'educare_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        $student_name = sanitize_text_field($_POST['student_name'] ?? '');
        $student_class = sanitize_text_field($_POST['student_class'] ?? '');
        $student_year = sanitize_text_field($_POST['student_year'] ?? '');
        
        if (!$student_name || !$student_class || !$student_year) {
            wp_send_json_error('Missing required data');
        }
        
        global $wpdb;
        $response_data = array();
        
        // Get 1st term data
        $first_term = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}educare_results 
             WHERE Name = %s AND Class = %s AND Year = %s AND Exam = %s",
            $student_name, $student_class, $student_year, '1ST TERM EXAM'
        ));
        
        if ($first_term) {
            $subjects = json_decode($first_term->Subject);
            if ($subjects) {
                $response_data['first_term'] = array();
                foreach ($subjects as $subject_name => $subject_data) {
                    // Use the actual total value, not calculated from term1+term2+term3
                    if (isset($subject_data->total) && is_numeric($subject_data->total)) {
                        $total = floatval($subject_data->total);
                        if ($total > 0) {
                            $response_data['first_term'][$subject_name] = $total;
                        }
                    }
                }
            }
        }
        
        // Get 2nd term data
        $second_term = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}educare_results 
             WHERE Name = %s AND Class = %s AND Year = %s AND Exam = %s",
            $student_name, $student_class, $student_year, '2ND TERM EXAM'
        ));
        
        if ($second_term) {
            $subjects = json_decode($second_term->Subject);
            if ($subjects) {
                $response_data['second_term'] = array();
                foreach ($subjects as $subject_name => $subject_data) {
                    // Use the actual total value, not calculated from term1+term2+term3
                    if (isset($subject_data->total) && is_numeric($subject_data->total)) {
                        $total = floatval($subject_data->total);
                        if ($total > 0) {
                            $response_data['second_term'][$subject_name] = $total;
                        }
                    }
                }
            }
        }
        
        wp_send_json_success($response_data);
    }

    /**
     * Populate previous term data in the form
     */
    public function populate_previous_term_data() {
        // Get the student data from the form
        $student_name = sanitize_text_field($_POST['Name'] ?? '');
        $student_class = sanitize_text_field($_POST['Class'] ?? '');
        $student_year = sanitize_text_field($_POST['Year'] ?? '');
        $current_exam = sanitize_text_field($_POST['Exam'] ?? '');
        
        if (!$student_name || !$student_class || !$student_year) {
            return;
        }

        // Get previous term results
        global $wpdb;
        $previous_terms = array(
            'First_Term_100' => '1ST TERM EXAM',
            'Second_Term_100' => '2ND TERM EXAM'
        );

        foreach ($previous_terms as $field_name => $exam_name) {
            // Skip if this is the same exam (editing current term)
            if ($current_exam === $exam_name) {
                continue;
            }

            $prev_result = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}educare_results 
                 WHERE Name = %s AND Class = %s AND Year = %s AND Exam = %s",
                $student_name, $student_class, $student_year, $exam_name
            ));

            if ($prev_result) {
                $prev_subjects = json_decode($prev_result->Subject);
                if ($prev_subjects) {
                    // For each subject, populate the previous term data
                    foreach ($prev_subjects as $subject_name => $subject_data) {
                        // Use the actual total value, not calculated from term1+term2+term3
                        if (isset($subject_data->total) && is_numeric($subject_data->total)) {
                            $prev_total = floatval($subject_data->total);
                            if ($prev_total > 0) {
                                // Add the previous term data to the form
                                $_POST['Subject'][$subject_name][$field_name] = $prev_total;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Absolute filesystem path to mPDF bundled ttfonts (Educare Results Emailer mPDF addon).
     *
     * @return string Directory with trailing slash, or empty string.
     */
    private function get_mpdf_ttfonts_dir() {
        if (!defined('WP_PLUGIN_DIR')) {
            return '';
        }
        $dir = WP_PLUGIN_DIR . '/educare-results-emailer-mpdf-addon/vendor/mpdf/mpdf/ttfonts';
        return is_dir($dir) ? trailingslashit($dir) : '';
    }

    /**
     * Public URL for one font file under mPDF ttfonts.
     *
     * @param string $filename Font file name.
     * @return string URL or empty.
     */
    private function get_mpdf_ttfont_url($filename) {
        $plugin_main = WP_PLUGIN_DIR . '/educare-results-emailer-mpdf-addon/educare-results-emailer-mpdf-addon.php';
        if (!file_exists($plugin_main)) {
            return '';
        }
        return plugins_url('vendor/mpdf/mpdf/ttfonts/' . ltrim($filename, '/'), $plugin_main);
    }

    /**
     * URI for @font-face — HTTP for /results, file:// for headless browser PDF when needed.
     *
     * @param string $filename Font file name.
     * @param bool   $use_local_file_urls Use absolute file path URI.
     * @return string
     */
    private function get_mpdf_ttfont_uri($filename, $use_local_file_urls = false) {
        $dir = $this->get_mpdf_ttfonts_dir();
        if ($dir === '' || !is_readable($dir . $filename)) {
            return '';
        }

        if ($use_local_file_urls) {
            $normalized = str_replace('\\', '/', wp_normalize_path($dir . $filename));
            if (preg_match('/^[A-Za-z]:\//', $normalized)) {
                return 'file:///' . $normalized;
            }
            return 'file://' . $normalized;
        }

        return esc_url_raw($this->get_mpdf_ttfont_url($filename));
    }

    /**
     * @font-face + :root variables to mirror mPDF admin font choices on /results and print preview.
     *
     * @param bool $use_local_file_urls Use file:// URIs (reliable for headless Chrome PDF).
     * @return string CSS (no wrapping style tag).
     */
    private function build_results_mpdf_font_css($use_local_file_urls = false) {
        $dir = $this->get_mpdf_ttfonts_dir();

        $mpdf_key = function_exists('get_option') ? get_option('educare_mpdf_font_family', 'DejaVuSansCondensed') : 'DejaVuSansCondensed';
        if (!is_string($mpdf_key) || $mpdf_key === '') {
            $mpdf_key = 'DejaVuSansCondensed';
        }

        $size = (int) (function_exists('get_option') ? get_option('educare_mpdf_font_size', 12) : 12);
        if ($size < 8) {
            $size = 8;
        }
        if ($size > 24) {
            $size = 24;
        }

        $body_stacks = array(
            'DejaVuSansCondensed' => "'DejaVu Sans Condensed', 'DejaVu Sans', 'Free Sans', Tahoma, sans-serif",
            'DejaVuSans'          => "'DejaVu Sans', 'DejaVu Sans Condensed', 'Free Sans', Tahoma, sans-serif",
            'DejaVuSerif'         => "'DejaVu Serif', 'DejaVu Serif Condensed', Georgia, 'Times New Roman', serif",
            'FreeSans'            => "'Free Sans', 'DejaVu Sans', 'DejaVu Sans Condensed', Tahoma, sans-serif",
            'FreeSerif'           => "'Free Serif', 'DejaVu Serif', Georgia, serif",
        );

        $body_stack = isset($body_stacks[$mpdf_key]) ? $body_stacks[$mpdf_key] : $body_stacks['DejaVuSansCondensed'];
        $arabic_stack = "'XB Riyaz', " . $body_stack;

        $face = function ($family_css, $style, $weight, $file) use ($use_local_file_urls) {
            $url = $this->get_mpdf_ttfont_uri($file, $use_local_file_urls);
            if ($url === '') {
                return '';
            }
            return '@font-face{font-family:' . $family_css . ';font-style:' . $style . ';font-weight:' . $weight . ';src:url("' . $url . '") format("truetype");font-display:swap;}' . "\n";
        };

        $css = '';

        if ($dir !== '') {
            $css .= $face("'DejaVu Sans Condensed'", 'normal', '400', 'DejaVuSansCondensed.ttf');
            $css .= $face("'DejaVu Sans Condensed'", 'italic', '400', 'DejaVuSansCondensed-Oblique.ttf');
            $css .= $face("'DejaVu Sans Condensed'", 'normal', '700', 'DejaVuSansCondensed-Bold.ttf');
            $css .= $face("'DejaVu Sans Condensed'", 'italic', '700', 'DejaVuSansCondensed-BoldOblique.ttf');

            $css .= $face("'DejaVu Sans'", 'normal', '400', 'DejaVuSans.ttf');
            $css .= $face("'DejaVu Sans'", 'italic', '400', 'DejaVuSans-Oblique.ttf');
            $css .= $face("'DejaVu Sans'", 'normal', '700', 'DejaVuSans-Bold.ttf');
            $css .= $face("'DejaVu Sans'", 'italic', '700', 'DejaVuSans-BoldOblique.ttf');

            $css .= $face("'DejaVu Serif'", 'normal', '400', 'DejaVuSerif.ttf');
            $css .= $face("'DejaVu Serif'", 'italic', '400', 'DejaVuSerif-Italic.ttf');
            $css .= $face("'DejaVu Serif'", 'normal', '700', 'DejaVuSerif-Bold.ttf');
            $css .= $face("'DejaVu Serif'", 'italic', '700', 'DejaVuSerif-BoldItalic.ttf');

            $css .= $face("'DejaVu Serif Condensed'", 'normal', '400', 'DejaVuSerifCondensed.ttf');
            $css .= $face("'DejaVu Serif Condensed'", 'italic', '400', 'DejaVuSerifCondensed-Italic.ttf');
            $css .= $face("'DejaVu Serif Condensed'", 'normal', '700', 'DejaVuSerifCondensed-Bold.ttf');
            $css .= $face("'DejaVu Serif Condensed'", 'italic', '700', 'DejaVuSerifCondensed-BoldItalic.ttf');

            $css .= $face("'Free Sans'", 'normal', '400', 'FreeSans.ttf');
            $css .= $face("'Free Sans'", 'italic', '400', 'FreeSansOblique.ttf');
            $css .= $face("'Free Sans'", 'normal', '700', 'FreeSansBold.ttf');
            $css .= $face("'Free Sans'", 'italic', '700', 'FreeSansBoldOblique.ttf');

            $css .= $face("'Free Serif'", 'normal', '400', 'FreeSerif.ttf');
            $css .= $face("'Free Serif'", 'italic', '400', 'FreeSerifItalic.ttf');
            $css .= $face("'Free Serif'", 'normal', '700', 'FreeSerifBold.ttf');
            $css .= $face("'Free Serif'", 'italic', '700', 'FreeSerifBoldItalic.ttf');

            $css .= $face("'XB Riyaz'", 'normal', '400', 'XB Riyaz.ttf');
            $css .= $face("'XB Riyaz'", 'italic', '400', 'XB RiyazIt.ttf');
            $css .= $face("'XB Riyaz'", 'normal', '700', 'XB RiyazBd.ttf');
            $css .= $face("'XB Riyaz'", 'italic', '700', 'XB RiyazBdIt.ttf');
        }

        $css .= ':root{';
        $css .= '--ect-report-font-stack:' . $body_stack . ';';
        $css .= '--ect-report-font-stack-arabic:' . $arabic_stack . ';';
        $css .= '--ect-report-font-size:' . (int) $size . 'px;';
        $css .= "}\n";

        $css .= "body.results,.results_page body,body[class*='results']{font-family:var(--ect-report-font-stack);font-size:var(--ect-report-font-size);}\n";
        $css .= ".result_body:not(.rtl-layout){font-family:var(--ect-report-font-stack);font-size:var(--ect-report-font-size);}\n";
        $css .= ".rtl-layout .results-container:not(.bos-legacy-results){font-family:var(--ect-report-font-stack-arabic);font-size:var(--ect-report-font-size);}\n";
        $css .= ".results-container.bos-legacy-results,.results-container.bos-legacy-results *{font-family:'Times New Roman',Times,serif !important;}\n";
        $css .= ".rtl-layout .student-details-table,.rtl-layout .grade-sheet,.rtl-layout .overview,.rtl-layout .grading-key,.rtl-layout .remarks,.rtl-layout .skills{font-family:inherit;}\n";
        $css .= ".bos-legacy-student-details-text,.remarks--legacy-text-layout{font-family:inherit;}\n";

        return $css;
    }

    /**
     * Stylesheet paths loaded on /results (same order as wp_enqueue_scripts).
     *
     * @param bool $include_rtl Include Arabic RTL sheet.
     * @return string[]
     */
    public function get_results_stylesheet_file_paths( $include_rtl = true ) {
        $paths = array();

        $results_css = WP_PLUGIN_DIR . '/educare/assets/css/results.css';
        if ( file_exists( $results_css ) ) {
            $paths[] = $results_css;
        }

        $paths[] = EDUCARE_CUSTOM_TEMPLATE_PATH . 'assets/css/report-card-style.css';
        $paths[] = EDUCARE_CUSTOM_TEMPLATE_PATH . 'assets/css/report-card-print.css';

        if ( $include_rtl ) {
            $paths[] = EDUCARE_CUSTOM_TEMPLATE_PATH . 'assets/css/report-card-arabic-rtl.css';
        }

        return array_values( array_filter( $paths, 'file_exists' ) );
    }

    /**
     * Full inline CSS bundle for print/PDF — mirrors /results enqueue order exactly.
     *
     * @param bool $include_rtl Include Arabic RTL sheet.
     * @param bool $use_local_font_urls Use file:// font URIs for headless browser PDF.
     * @return string Raw CSS (no style tag).
     */
    public function get_results_print_stylesheet_bundle( $include_rtl = true, $use_local_font_urls = false ) {
        $css = $this->build_results_mpdf_font_css( $use_local_font_urls );

        foreach ( $this->get_results_stylesheet_file_paths( $include_rtl ) as $path ) {
            $contents = file_get_contents( $path );
            if ( false === $contents || '' === $contents ) {
                continue;
            }
            $css .= "\n/* " . basename( $path ) . " */\n" . $contents . "\n";
        }

        return $css;
    }

    /**
     * Enqueue scripts and styles for frontend
     */
    public function enqueue_scripts() {
        wp_register_style('educare-ct-mpdf-fonts', false, array('educare-results'), EDUCARE_CUSTOM_TEMPLATE_VERSION);
        wp_enqueue_style('educare-ct-mpdf-fonts');
        wp_add_inline_style('educare-ct-mpdf-fonts', $this->build_results_mpdf_font_css());

        wp_enqueue_style(
            'educare-custom-template-style',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/css/report-card-style.css',
            array('educare-ct-mpdf-fonts', 'educare-results'),
            EDUCARE_CUSTOM_TEMPLATE_VERSION
        );

        wp_enqueue_style(
            'educare-custom-template-print-style',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/css/report-card-print.css',
            array('educare-ct-mpdf-fonts', 'educare-results'),
            EDUCARE_CUSTOM_TEMPLATE_VERSION,
            'print'
        );

        wp_enqueue_style(
            'educare-custom-template-arabic-rtl-style',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/css/report-card-arabic-rtl.css',
            array('educare-ct-mpdf-fonts', 'educare-results'),
            EDUCARE_CUSTOM_TEMPLATE_VERSION
        );
    }

    /**
     * Enqueue scripts and styles for admin
     */
    public function enqueue_admin_scripts($hook) {
        wp_enqueue_style(
            'educare-custom-template-admin-style',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/css/style.css',
            array(),
            EDUCARE_CUSTOM_TEMPLATE_VERSION
        );
        
        // Add auto-populate JavaScript
        wp_enqueue_script(
            'educare-simple-auto-fill',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/js/simple-auto-fill.js',
            array('jquery'),
            EDUCARE_CUSTOM_TEMPLATE_VERSION,
            true
        );
        
        // Logo upload security fix - only load on Educare settings pages
        if (strpos($hook, 'educare') !== false || strpos($hook, 'settings') !== false) {
            wp_enqueue_media(); // Ensure media library is available
            
            wp_enqueue_script(
                'educare-logo-upload-fix',
                EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/js/logo-upload-fix.js',
                array('jquery'),
                EDUCARE_CUSTOM_TEMPLATE_VERSION,
                true
            );
            
            // Localize script for logo upload
            wp_localize_script('educare-logo-upload-fix', 'educareLogoUpload', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('educare_logo_upload_nonce'),
                'strings' => array(
                    'confirmRemove' => __('Are you sure you want to remove this logo?', 'educare-custom-template'),
                    'uploadSuccess' => __('Logo uploaded successfully!', 'educare-custom-template'),
                    'uploadError' => __('Upload failed. Please try again.', 'educare-custom-template'),
                    'removeSuccess' => __('Logo removed successfully!', 'educare-custom-template'),
                    'invalidFileType' => __('Please upload an image file (JPG, PNG, SVG).', 'educare-custom-template'),
                    'selectLogo' => __('Select School Logo', 'educare-custom-template'),
                    'useThisLogo' => __('Use this logo', 'educare-custom-template')
                )
            ));
        }
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('educare-simple-auto-fill', 'educare_ajax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('educare_ajax_nonce')
        ));
    }
} 