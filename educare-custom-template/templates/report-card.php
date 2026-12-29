<?php
// This template file is included by report-card-template.php
// All variables are already processed and available from the parent template
if (!isset($educare_bos_legacy_report_card)) {
    $educare_bos_legacy_report_card = false;
}

$ect_results_watermark_url = '';
if ( isset( $banner ) && is_object( $banner ) && ! empty( $banner->results_watermark ) ) {
	$ect_wm_id = absint( $banner->results_watermark );
	if ( $ect_wm_id > 0 ) {
		$ect_results_watermark_url = wp_get_attachment_image_url( $ect_wm_id, 'full' );
	}
}
$ect_watermark_class = $ect_results_watermark_url ? ' ect-result-watermark' : '';
$ect_watermark_attr  = '';
if ( $ect_results_watermark_url ) {
	$ect_watermark_attr = sprintf(
		' style="--ect-watermark-img: url(\'%s\')"',
		esc_url( $ect_results_watermark_url )
	);
}
?>

<!-- DEBUG: BOS Custom Template Loaded -->
<div class="result_body<?php echo esc_attr( $ect_watermark_class ); ?>"<?php echo $ect_watermark_attr; ?>>
    <?php if ( $ect_results_watermark_url ) : ?>
    <div class="ect-pdf-watermark-wrap" aria-hidden="true">
        <img src="<?php echo esc_url( $ect_results_watermark_url ); ?>" alt="" class="ect-pdf-watermark-only" decoding="async" />
    </div>
    <?php endif; ?>
    <div class="results-container<?php echo ! empty( $educare_bos_legacy_report_card ) ? ' bos-legacy-results' : ''; ?>">
    <!-- Header Banner -->
    <?php if (educare_check_status('show_banner') == 'checked'): ?>
    <div class="bos-banner">
        <?php 
        // Get banner logo with fallback - try logo1 first, then logo2
        $banner_logo = '';
        if ($banner && isset($banner->logo1) && $banner->logo1) {
            $banner_logo = educare_get_attachment($banner->logo1, 'logo1');
        } elseif ($banner && isset($banner->logo2) && $banner->logo2) {
            $banner_logo = educare_get_attachment($banner->logo2, 'logo2');
        }
        
        // If we have a banner logo, display it
        if ($banner_logo) {
            echo '<img src="' . esc_url($banner_logo) . '" alt="School Banner">';
        } else {
            // Show school name as text banner if no logo
            if ($banner && isset($banner->title) && $banner->title) {
                echo '<div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">' . esc_html($banner->title) . '</div>';
            }
        }
        ?>
    </div>

    <!-- School Address -->
    <div class="school-address">
        <p>
            <?php 
            if ($banner && isset($banner->subtitle1) && $banner->subtitle1) {
                echo esc_html($banner->subtitle1);
            }
            ?>
            <?php if ($banner && isset($banner->subtitle1) && $banner->subtitle1 && ($banner->subtitle2 || $banner->subtitle3)): ?>
            <span class="ect-address-star" style="color: #573b8a;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            if ($banner && isset($banner->subtitle2) && $banner->subtitle2) {
                echo esc_html($banner->subtitle2);
            }
            ?>
            <?php if ($banner && isset($banner->subtitle2) && $banner->subtitle2 && $banner->subtitle3): ?>
            <span class="ect-address-star" style="color: #573b8a;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            if ($banner && isset($banner->subtitle3) && $banner->subtitle3) {
                echo esc_html($banner->subtitle3);
            }
            ?>
        </p>
        <hr>
    </div>
    
    
    <?php endif; ?>

    <!-- Student Details Section -->
    <div class="header<?php echo ! empty( $educare_bos_legacy_report_card ) ? ' bos-legacy-header' : ''; ?>">
        <div class="student-details-wrapper<?php echo $educare_bos_legacy_report_card ? ' bos-legacy-student-details-outer' : ''; ?>">
            <?php if ($educare_bos_legacy_report_card) : ?>
            <?php require __DIR__ . '/report-card-student-details-legacy.php'; ?>
            <?php else : ?>
            <!-- Table layout (default BOS report card) -->
            <table class="student-details-table">
                <tr>
                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="7">Student Details</td>
                </tr>
                <tr>
                    <td>Pupils' Name</td>
                    <td><?php echo esc_html($student_data->Name); ?></td>
                    <td>Class</td>
                    <td><?php echo esc_html($student_data->Class); ?></td>
                    <td>Admission No.</td>
                    <td><?php echo esc_html($student_data->Regi_No); ?></td>
                    <td rowspan="5">
                        <?php if (educare_check_status('photos') == 'checked' && !empty($others->Photos)): ?>
                            <img src="<?php echo esc_url(educare_get_attachment($others->Photos)); ?>" alt="Student Image">
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>Academic Year</td>
                    <td><?php echo esc_html($student_data->Year); ?></td>
                    <td>Total Obtainable<br>Marks</td>
                    <td>
                        <?php
                        // Reuse overview calculation: subjects_offered × 100
                        $bos_total_obtainable = isset($subjects_offered) && $subjects_offered > 0 ? $subjects_offered * 100 : 0;
                        echo esc_html($bos_total_obtainable);
                        ?>
                    </td>
                    <td>Total Marks<br>Obtained</td>
                    <td>
                        <?php
                        // Reuse overview calculation where possible
                        if (!isset($marks_obtained)) {
                            $marks_obtained = 0;
                            if (is_object($subjects)) {
                                foreach ($subjects as $subject => $fields) {
                                    if (is_object($fields)) {
                                        $subject_total = 0;
                                        $has_marks = false;

                                        if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                                            $subject_total += $fields->term1;
                                            $has_marks = true;
                                        }
                                        if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                                            $subject_total += $fields->term2;
                                            $has_marks = true;
                                        }
                                        if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                                            $subject_total += $fields->term3;
                                            $has_marks = true;
                                        }
                                        if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                                            $subject_total += $fields->exam;
                                            $has_marks = true;
                                        }

                                        if ($has_marks) {
                                            $marks_obtained += $subject_total;
                                        }
                                    }
                                }
                            }
                        }
                        echo esc_html($marks_obtained);
                        ?>
                    </td>
                </tr>
                <tr>
                    <?php
                    $bos_class_average = '';
                    $bos_highest_avg   = '';
                    $bos_lowest_avg    = '';
                    $use_pupil_class_summary = function_exists('educare_check_status')
                        && educare_check_status('report_card_class_summary_pupil_averages') === 'checked'
                        && isset($bos_class_summary_from_pupils)
                        && is_array($bos_class_summary_from_pupils);
                    if ($use_pupil_class_summary) {
                        if (isset($bos_class_summary_from_pupils['class_average']) && $bos_class_summary_from_pupils['class_average'] !== '' && is_numeric($bos_class_summary_from_pupils['class_average'])) {
                            $bos_class_average = $bos_class_summary_from_pupils['class_average'];
                        }
                        if (isset($bos_class_summary_from_pupils['highest']) && $bos_class_summary_from_pupils['highest'] !== '' && is_numeric($bos_class_summary_from_pupils['highest'])) {
                            $bos_highest_avg = $bos_class_summary_from_pupils['highest'];
                        }
                        if (isset($bos_class_summary_from_pupils['lowest']) && $bos_class_summary_from_pupils['lowest'] !== '' && is_numeric($bos_class_summary_from_pupils['lowest'])) {
                            $bos_lowest_avg = $bos_class_summary_from_pupils['lowest'];
                        }
                    } elseif (isset($class_stats) && is_array($class_stats) && !empty($class_stats)) {
                        $sum = 0;
                        $count = 0;
                        foreach ($class_stats as $stats_subject => $stats_data) {
                            if (isset($stats_data['average']) && is_numeric($stats_data['average']) && $stats_data['average'] > 0) {
                                $sum += $stats_data['average'];
                                $count++;
                            }
                        }
                        if ($count > 0) {
                            $bos_class_average = round($sum / $count, 2);
                        }
                        foreach ($class_stats as $stats_subject => $stats_data) {
                            if (isset($stats_data['average']) && is_numeric($stats_data['average']) && $stats_data['average'] > 0) {
                                if ($bos_highest_avg === '' || $stats_data['average'] > $bos_highest_avg) {
                                    $bos_highest_avg = $stats_data['average'];
                                }
                                if ($bos_lowest_avg === '' || $stats_data['average'] < $bos_lowest_avg) {
                                    $bos_lowest_avg = $stats_data['average'];
                                }
                            }
                        }
                    }
                    ?>
                    <td>Class Average</td>
                    <td><?php echo $bos_class_average !== '' ? esc_html((string) $bos_class_average) : ''; ?></td>
                    <td>Highest Class<br>Average</td>
                    <td><?php echo $bos_highest_avg !== '' ? esc_html((string) $bos_highest_avg) : ''; ?></td>
                    <td>Lowest Class<br>Average</td>
                    <td><?php echo $bos_lowest_avg !== '' ? esc_html((string) $bos_lowest_avg) : ''; ?></td>
                </tr>
                <tr>
                    <td>Pupil's Average</td>
                    <td>
                        <?php
                        // Use already computed $student_average (0-100)
                        echo esc_html($student_average);
                        ?>
                    </td>
                    <td>General Grade</td>
                    <td>
                        <?php
                        // Convert overall average to letter grade and strip helper HTML wrappers.
                        if (function_exists('educare_letter_grade')) {
                            $general_grade = educare_letter_grade($student_average);
                            echo esc_html(wp_strip_all_tags((string) $general_grade));
                        }
                        ?>
                    </td>
                    <td>Cumulative<br>Average</td>
                    <td>
                        <?php
                        // Multi-term cumulative average across subjects (1st, 2nd, current term).
                        // Falls back to current term average if prior-term data is unavailable.
                        $cumulative_sum = 0;
                        $cumulative_count = 0;

                        if (is_object($subjects)) {
                            foreach ($subjects as $subject => $fields) {
                                if (!is_object($fields)) {
                                    continue;
                                }

                                // Current term total (CA + Exam)
                                $current_total = 0;
                                $current_has_marks = false;

                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                                    $current_total += $fields->term1;
                                    $current_has_marks = true;
                                }
                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                                    $current_total += $fields->term2;
                                    $current_has_marks = true;
                                }
                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                                    $current_total += $fields->term3;
                                    $current_has_marks = true;
                                }
                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                                    $current_total += $fields->exam;
                                    $current_has_marks = true;
                                }

                                if ($current_has_marks) {
                                    $cumulative_sum += $current_total;
                                    $cumulative_count++;
                                }

                                // Previous terms stored as 100-point scores per subject
                                $first_term_100 = (isset($fields->First_Term_100) && is_numeric($fields->First_Term_100) && $fields->First_Term_100 > 0) ? $fields->First_Term_100 : 0;
                                $second_term_100 = (isset($fields->Second_Term_100) && is_numeric($fields->Second_Term_100) && $fields->Second_Term_100 > 0) ? $fields->Second_Term_100 : 0;

                                if ($first_term_100 > 0) {
                                    $cumulative_sum += $first_term_100;
                                    $cumulative_count++;
                                }
                                if ($second_term_100 > 0) {
                                    $cumulative_sum += $second_term_100;
                                    $cumulative_count++;
                                }
                            }
                        }

                        $bos_cumulative = $cumulative_count > 0 ? round($cumulative_sum / $cumulative_count, 2) : $student_average;
                        echo esc_html($bos_cumulative);
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Number of Days<br>Sch. Opened</td>
                    <td>
                        <?php
                        $others_data = is_object($others) ? json_decode(json_encode($others), true) : (is_string($others) ? json_decode($others, true) : $others);
                        echo esc_html($others_data['Days_School_Opened'] ?? '');
                        ?>
                    </td>
                    <td>Number of<br>Days Present</td>
                    <td>
                        <?php
                        if (!isset($others_data)) {
                            $others_data = is_object($others) ? json_decode(json_encode($others), true) : (is_string($others) ? json_decode($others, true) : $others);
                        }
                        echo esc_html($others_data['Days_Present'] ?? '');
                        ?>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <br>

    <!-- Grade Sheet Section -->
    <div class="grade-sheet">
        <table>
            <tr>
                <td colspan="<?php echo esc_attr( (string) $total_columns ); ?>">Grade Sheet</td>
            </tr>
            <tr>
                <td>S/N</td>
                <td>Subjects</td>
                <?php foreach ($enabled_fields as $field_key => $field_data): ?>
                    <td><?php echo esc_html($field_data['title']); ?><?php if (isset($field_data['subtitle'])): ?><br><?php echo esc_html($field_data['subtitle']); ?><?php endif; ?></td>
                <?php endforeach; ?>
            </tr>
            <?php
            $serial = 1;
            if (is_object($subjects)) {
                foreach ($subjects as $subject => $fields): ?>
                    <tr>
                        <td><?php echo esc_html($serial++); ?></td>
                        <td><?php 
                            // Remove the class code prefix (e.g., "SSS1-SCI: MATHEMATICS" -> "MATHEMATICS")
                            $subject_name = $subject;
                            if (strpos($subject, ':') !== false) {
                                $subject_name = trim(substr($subject, strpos($subject, ':') + 1));
                            }
                            echo esc_html($subject_name); 
                        ?></td>
                        <?php foreach ($enabled_fields as $field_key => $field_info): ?>
                            <td>
                                <?php
                                // Get the actual value from the student's data
                                $field_value = '';
                                
                                if (isset($fields->$field_key)) {
                                    $field_value = $fields->$field_key;
                                }
                                
                                // Enhanced auto field detection with debugging
                                $is_auto = false;
                                if (isset($field_info['auto']) && $field_info['auto'] == 'on') {
                                    $is_auto = true;
                                } elseif (isset($field_info->auto) && $field_info->auto == 'on') {
                                    $is_auto = true;
                                }
                                
                                // Force auto detection for known auto fields
                                $known_auto_fields = array('ca_total', 'total', 'grade', 'remark', 'class_average', 'highest_in_class', 'lowest_in_class', 'Cumulative_Average_100');
                                if (in_array($field_key, $known_auto_fields)) {
                                    $is_auto = true;
                                }
                                
                                // Debug output for auto fields
                                if ($field_key == 'ca_total' || $field_key == 'total' || $field_key == 'grade' || $field_key == 'Cumulative_Average_100') {
                                    echo '<!-- DEBUG: ' . $field_key . ' - auto=' . ($is_auto ? 'YES' : 'NO') . ' - field_info=' . json_encode($field_info) . ' -->';
                                }
                                
                                if ($is_auto) {
                                    // Handle auto-generated fields
                                    switch ($field_key) {
                                        case 'term1':
                                        case 'term2':
                                        case 'term3':
                                        case 'exam':
                                            // Show the actual stored value
                                            echo is_numeric($field_value) ? esc_html($field_value) : '';
                                            break;
                                            
                                        case 'First_Term_100':
                                        case 'Second_Term_100':
                                            // Check if we have stored data for this field
                                            $term_value = '';
                                            
                                            if (isset($fields->$field_key) && is_numeric($fields->$field_key) && $fields->$field_key > 0) {
                                                $term_value = $fields->$field_key;
                                            } else {
                                                // Try to get from previous term results
                                                global $wpdb;
                                                $previous_term = '';
                                                
                                                if ($field_key == 'First_Term_100') {
                                                    $previous_term = '1ST TERM EXAM';
                                                } elseif ($field_key == 'Second_Term_100') {
                                                    $previous_term = '2ND TERM EXAM';
                                                }
                                                
                                                if ($previous_term) {
                                                    $prev_result = $wpdb->get_row($wpdb->prepare(
                                                        "SELECT * FROM {$wpdb->prefix}educare_results 
                                                         WHERE Name = %s AND Class = %s AND Year = %s AND Exam = %s",
                                                        $student_data->Name, $student_data->Class, $student_data->Year, $previous_term
                                                    ));
                                                    
                                                    if ($prev_result) {
                                                        $prev_subjects = json_decode($prev_result->Subject);
                                                        if ($prev_subjects && isset($prev_subjects->$subject)) {
                                                            $prev_subject_data = $prev_subjects->$subject;
                                                            
                                                            // Calculate total from previous term
                                                            $prev_total = 0;
                                                            if (isset($prev_subject_data->total) && is_numeric($prev_subject_data->total)) {
                                                                $prev_total = $prev_subject_data->total;
                                                            } elseif (isset($prev_subject_data->exam) && is_numeric($prev_subject_data->exam)) {
                                                                $prev_total = $prev_subject_data->exam;
                                                            }
                                                            
                                                            if ($prev_total > 0) {
                                                                $term_value = $prev_total;
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                            
                                            echo esc_html($term_value);
                                            break;
                                            
                                        case 'ca_total':
                                            // Calculate Total CA (term1 + term2 + term3)
                                            $ca_total = 0;
                                            $has_marks = false;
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
                                            // Debug output
                                            echo '<!-- DEBUG ca_total: calculated=' . $ca_total . ', has_marks=' . ($has_marks ? 'YES' : 'NO') . ' -->';
                                            echo $has_marks ? esc_html($ca_total) : '';
                                            break;
                                            
                                        case 'total':
                                            // Calculate Total (ca_total + exam)
                                            $ca_total = 0;
                                            $has_marks = false;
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
                                            
                                            $exam = isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0 ? $fields->exam : 0;
                                            if ($exam > 0) $has_marks = true;
                                            
                                            $total = $ca_total + $exam;
                                            // Debug output
                                            echo '<!-- DEBUG total: calculated=' . $total . ', has_marks=' . ($has_marks ? 'YES' : 'NO') . ' -->';
                                            echo $has_marks ? esc_html($total) : '';
                                            break;
                                            
                                        case 'class_average':
                                            // Only show if student has marks for this subject
                                            $has_marks = false;
                                            if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                            if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                            if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                            if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            
                                            // Debug: Show what we have for class stats
                                            echo '<!-- DEBUG class_average: subject=' . $subject . ', has_marks=' . ($has_marks ? 'YES' : 'NO') . ' -->';
                                            echo '<!-- DEBUG class_average: class_stats exists=' . (isset($class_stats) ? 'YES' : 'NO') . ' -->';
                                            if (isset($class_stats)) {
                                                echo '<!-- DEBUG class_average: class_stats keys=' . implode(', ', array_keys($class_stats)) . ' -->';
                                                if (isset($class_stats[$subject])) {
                                                    echo '<!-- DEBUG class_average: subject_stats=' . json_encode($class_stats[$subject]) . ' -->';
                                                } else {
                                                    echo '<!-- DEBUG class_average: subject not found in class_stats -->';
                                                }
                                            }
                                            
                                            // Optionally use overall class average computed from pupils' overall averages
                                            $use_pupil_avg_for_grade_sheet = function_exists('educare_check_status')
                                                && educare_check_status('grade_sheet_class_average_from_pupil_averages') === 'checked'
                                                && isset($bos_class_summary_from_pupils)
                                                && is_array($bos_class_summary_from_pupils)
                                                && isset($bos_class_summary_from_pupils['class_average'])
                                                && $bos_class_summary_from_pupils['class_average'] !== ''
                                                && is_numeric($bos_class_summary_from_pupils['class_average']);

                                            // Default: per-subject class mean from StudentResult calculations
                                            $class_average_value = ($has_marks && isset($class_stats[$subject]['average']) && $class_stats[$subject]['average'] > 0) ? $class_stats[$subject]['average'] : '';
                                            if ($has_marks && $use_pupil_avg_for_grade_sheet) {
                                                $class_average_value = $bos_class_summary_from_pupils['class_average'];
                                            }
                                            echo '<!-- DEBUG class_average: final_value=' . $class_average_value . ' -->';
                                            echo esc_html($class_average_value);
                                            break;
                                            
                                        case 'highest_in_class':
                                            // Only show if student has marks for this subject
                                            $has_marks = false;
                                            if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                            if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                            if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                            if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            
                                            // Use real highest score from StudentResult calculations
                                            echo ($has_marks && isset($class_stats[$subject]['highest']) && $class_stats[$subject]['highest'] > 0) ? esc_html($class_stats[$subject]['highest']) : '';
                                            break;
                                            
                                        case 'lowest_in_class':
                                            // Only show if student has marks for this subject
                                            $has_marks = false;
                                            if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                            if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                            if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                            if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            
                                            // Use real lowest score from StudentResult calculations
                                            echo ($has_marks && isset($class_stats[$subject]['lowest']) && $class_stats[$subject]['lowest'] > 0) ? esc_html($class_stats[$subject]['lowest']) : '';
                                            break;
                                            
                                        case 'grade':
                                            // Calculate Grade using Educare's grade system
                                            $ca_total = 0;
                                            $has_marks = false;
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
                                            
                                            $exam = isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0 ? $fields->exam : 0;
                                            if ($exam > 0) $has_marks = true;
                                            
                                            $total = $ca_total + $exam;
                                            
                                            // Only show grade if student has marks
                                            if ($has_marks) {
                                                echo educare_letter_grade($total);
                                            }
                                            break;
                                            
                                        case 'remark':
                                            // Calculate remark using Educare's grade system
                                            $ca_total = 0;
                                            $has_marks = false;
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
                                            
                                            $exam = isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0 ? $fields->exam : 0;
                                            if ($exam > 0) $has_marks = true;
                                            
                                            $total = $ca_total + $exam;
                                            
                                            // Only show remark if student has marks
                                            if ($has_marks) {
                                                // Get grade system to extract remarks
                                                $grade_system = educare_check_status('grade_system');
                                                $current = $grade_system->current;
                                                $grade_system = $grade_system->rules->$current;
                                                $grade_system = json_decode(json_encode($grade_system), true);
                                                
                                                $remark = '';
                                                foreach ($grade_system as $rules => $grade) {
                                                    $rules1 = strtok($rules, '-');
                                                    $rules2 = substr(strstr($rules, '-'), 1);
                                                    
                                                    if ($total >= $rules1 && $total <= add_floatNum($rules2)) {
                                                        $remark = $grade[2]; // Get remark from grade system
                                                        break;
                                                    }
                                                }
                                                
                                                echo esc_html($remark);
                                            }
                                            break;
                                            
                                        case 'Cumulative_Average_100':
                                            // Debug: Confirm this case is being executed
                                            echo '<!-- DEBUG: Cumulative_Average_100 case executed -->';
                                            
                                            // Calculate cumulative average from all available terms
                                            $cumulative_total = 0;
                                            $term_count = 0;
                                            $debug_terms = array();
                                            
                                            // Calculate current term total
                                            $current_total = 0;
                                            $ca_total = 0;
                                            if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                                                $ca_total += $fields->term1;
                                            }
                                            if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                                                $ca_total += $fields->term2;
                                            }
                                            if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                                                $ca_total += $fields->term3;
                                            }
                                            
                                            $exam = isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0 ? $fields->exam : 0;
                                            $current_total = $ca_total + $exam;
                                            
                                            if ($current_total > 0) {
                                                $cumulative_total += $current_total;
                                                $term_count++;
                                                $debug_terms[] = 'Current Term: ' . $current_total;
                                            }
                                            
                                            // Get previous terms from current record (First_Term_100 and Second_Term_100)
                                            $first_term = isset($fields->First_Term_100) && is_numeric($fields->First_Term_100) && $fields->First_Term_100 > 0 ? $fields->First_Term_100 : 0;
                                            $second_term = isset($fields->Second_Term_100) && is_numeric($fields->Second_Term_100) && $fields->Second_Term_100 > 0 ? $fields->Second_Term_100 : 0;
                                            
                                            // Debug: Show what we found in current record
                                            echo '<!-- DEBUG: First_Term_100 from current record: ' . $first_term . ' -->';
                                            echo '<!-- DEBUG: Second_Term_100 from current record: ' . $second_term . ' -->';
                                            
                                            if ($first_term > 0) {
                                                $cumulative_total += $first_term;
                                                $term_count++;
                                                $debug_terms[] = '1ST TERM: ' . $first_term;
                                            }
                                            
                                            if ($second_term > 0) {
                                                $cumulative_total += $second_term;
                                                $term_count++;
                                                $debug_terms[] = '2ND TERM: ' . $second_term;
                                            }
                                            
                                            // Debug output with detailed breakdown
                                            echo '<!-- DEBUG Cumulative: current_total=' . $current_total . ', cumulative_total=' . $cumulative_total . ', term_count=' . $term_count . ' -->';
                                            echo '<!-- DEBUG Terms included: ' . implode(', ', $debug_terms) . ' -->';
                                            
                                            // Calculate average
                                            if ($term_count > 0) {
                                                $cumulative_average = round($cumulative_total / $term_count, 2);
                                                echo '<!-- DEBUG: Final cumulative_average=' . $cumulative_average . ' -->';
                                                echo esc_html($cumulative_average);
                                            } else {
                                                echo '<!-- DEBUG: No terms available for calculation -->';
                                                echo 'N/A';
                                            }
                                            break;
                                            
                                        default:
                                            // For other auto fields, show the stored value
                                            echo esc_html($field_value);
                                            break;
                                    }
                                } else {
                                    // For non-auto fields, show the stored value
                                    echo esc_html($field_value);
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach;
            }
            ?>
        </table>
    </div>

    <?php if ( educare_check_status( 'grading_key' ) === 'checked' ) : ?>
    <?php
    $grade_system_gk = educare_check_status( 'grade_system' );
    $gk_sentence     = '';
    if ( $grade_system_gk && isset( $grade_system_gk->current, $grade_system_gk->rules ) && isset( $grade_system_gk->rules->{$grade_system_gk->current} ) ) {
        $gk_current = $grade_system_gk->current;
        $grade_rules_gk = json_decode( wp_json_encode( $grade_system_gk->rules->$gk_current ), true );
        if ( is_array( $grade_rules_gk ) ) {
            $gk_parts = array();
            foreach ( $grade_rules_gk as $marks_range => $grade_info ) {
                if ( ! is_array( $grade_info ) || ! isset( $grade_info[1], $grade_info[2] ) ) {
                    continue;
                }
                $marks_parts = explode( '-', (string) $marks_range );
                $min_marks   = isset( $marks_parts[0] ) ? trim( $marks_parts[0] ) : '';
                $max_marks   = isset( $marks_parts[1] ) ? trim( $marks_parts[1] ) : $min_marks;
                $display_range = $min_marks . ' - ' . $max_marks;
                $grade_letter  = $grade_info[1];
                $grade_remark  = $grade_info[2];
                $gk_parts[]    = $display_range . '; ' . $grade_letter . ' = ' . $grade_remark;
            }
            if ( ! empty( $gk_parts ) ) {
                $gk_sentence = 'Key to Grading: ' . implode( ', ', $gk_parts );
            }
        }
    }
    ?>
    <?php if ( $gk_sentence !== '' ) : ?>
    <div class="grading-key grading-key--text-block">
        <p class="grading-key-inline-body"><?php echo esc_html( $gk_sentence ); ?></p>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Skills Section: layout follows Educare Settings → Ratings layout (classic vs skill score). -->
    <div class="skills">
        <?php
        $ect_rc_ratings_root = null;
        if ( isset( $others ) && is_object( $others ) ) {
            $ect_rc_ratings_root = function_exists( 'educare_get_others_ratings_root' )
                ? educare_get_others_ratings_root( $others )
                : ( ! empty( $others->Rattings ) ? $others->Rattings : null );
        }
        $rattings_mode_rc = function_exists( 'educare_get_rattings_display_mode' ) ? educare_get_rattings_display_mode() : 'default';
        if ( educare_check_status( 'rattings_system' ) == 'checked' && $ect_rc_ratings_root && function_exists( 'educare_get_skill_rattings_schema' ) && function_exists( 'educare_skill_rattings_stored_value' ) ) :
            $schema_rc = educare_get_skill_rattings_schema();
            $mgmt_ratings_rc = function_exists( 'educare_check_settings' ) ? educare_check_settings( 'Rattings' ) : false;
            $scores_rc = array( '5', '4', '3', '2', '1' );
            foreach ( $schema_rc as $gkey_rc => $group_rc ) :
                $meta_rc = function_exists( 'educare_skill_ratings_group_display_meta' )
                    ? educare_skill_ratings_group_display_meta( $mgmt_ratings_rc, $gkey_rc, $group_rc )
                    : array( 'title' => $group_rc['title'], 'items' => $group_rc['items'] );
                if ( 'skill_score' === $rattings_mode_rc ) :
                    ?>
                <table class="skills-table" style="margin-bottom:8px;">
                    <colgroup>
                        <col class="skills-col-sn" />
                        <col class="skills-col-label" />
                        <col class="skills-col-score" span="5" />
                    </colgroup>
                    <tr>
                        <td colspan="<?php echo esc_attr( (string) ( 2 + count( $scores_rc ) ) ); ?>"><?php echo esc_html( $meta_rc['title'] ); ?></td>
                    </tr>
                    <tr style="background:#e8e8e8;font-weight:bold;">
                        <td class="skills-sn"><?php esc_html_e( 'No.', 'educare' ); ?></td>
                        <td class="skills-label"><?php esc_html_e( 'Item', 'educare' ); ?></td>
                        <?php foreach ( $scores_rc as $sc_rc ) : ?>
                        <td class="skills-score"><?php echo esc_html( $sc_rc ); ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                    $n_rc = 1;
                    foreach ( $meta_rc['items'] as $ikey_rc => $ilabel_rc ) :
                        $val_rc = educare_skill_rattings_stored_value( $others, $gkey_rc, $ikey_rc, $ilabel_rc );
                        ?>
                    <tr>
                        <td class="skills-sn"><?php echo esc_html( (string) $n_rc++ ); ?></td>
                        <td class="skills-label skills-item"><?php echo esc_html( $ilabel_rc ); ?></td>
                        <?php foreach ( $scores_rc as $sc_rc ) : ?>
                        <td class="skills-score-cell"><?php echo ( $val_rc !== '' && (string) $val_rc === (string) $sc_rc ) ? '&#10003;' : '&nbsp;'; ?></td>
                        <?php endforeach; ?>
                    </tr>
                        <?php
                    endforeach;
                    ?>
                </table>
                    <?php
                else :
                    ?>
                <table class="skills-table skills-table--classic-ratings" style="margin-bottom:8px;">
                    <colgroup>
                        <col class="skills-col-sn" />
                        <col class="skills-col-label" />
                        <col class="skills-col-rating-text" />
                    </colgroup>
                    <tr>
                        <td colspan="3"><?php echo esc_html( $meta_rc['title'] ); ?></td>
                    </tr>
                    <tr style="background:#e8e8e8;font-weight:bold;">
                        <td class="skills-sn"><?php esc_html_e( 'No.', 'educare' ); ?></td>
                        <td class="skills-label"><?php esc_html_e( 'Item', 'educare' ); ?></td>
                        <td class="skills-rating-value"><?php esc_html_e( 'Rating', 'educare' ); ?></td>
                    </tr>
                    <?php
                    $n_cl = 1;
                    foreach ( $meta_rc['items'] as $ikey_cl => $ilabel_cl ) :
                        $val_cl = educare_skill_rattings_stored_value( $others, $gkey_rc, $ikey_cl, $ilabel_cl );
                        ?>
                    <tr>
                        <td class="skills-sn"><?php echo esc_html( (string) $n_cl++ ); ?></td>
                        <td class="skills-label skills-item"><?php echo esc_html( $ilabel_cl ); ?></td>
                        <td class="skills-rating-value"><?php echo esc_html( $val_cl !== '' ? $val_cl : '-' ); ?></td>
                    </tr>
                        <?php
                    endforeach;
                    ?>
                </table>
                    <?php
                endif;
            endforeach;
        endif;
        ?>
    </div>

    <?php if ( educare_check_status( 'quick_overview' ) === 'checked' ) : ?>
    <!-- Overview Section -->
    <div class="overview">
        <table>
            <tr>
                <td colspan="6" style="background-color: #573b8a; color: #fff; font-weight: bold; text-align: center;">QUICK OVERVIEW</td>
            </tr>
            <tr>
                <td>Number of Subject</td>
                <td><?php echo esc_html($subjects_offered); ?></td>
                <td>Total Obtainable Marks</td>
                <td><?php 
                    // Calculate total obtainable marks: subjects offered × 100
                    $total_obtainable = $subjects_offered * 100;
                    echo esc_html($total_obtainable);
                ?></td>
                <td>Marks Obtained</td>
                <td><?php 
                    // Calculate marks obtained: sum of total exam scores for each subject
                    $marks_obtained = 0;
                    if (is_object($subjects)) {
                        foreach ($subjects as $subject => $fields) {
                            if (is_object($fields)) {
                                // Calculate total for this subject (CA + Exam)
                                $subject_total = 0;
                                $has_marks = false;
                                
                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                                    $subject_total += $fields->term1;
                                    $has_marks = true;
                                }
                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                                    $subject_total += $fields->term2;
                                    $has_marks = true;
                                }
                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                                    $subject_total += $fields->term3;
                                    $has_marks = true;
                                }
                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                                    $subject_total += $fields->exam;
                                    $has_marks = true;
                                }
                                
                                // Add to total marks obtained if student has marks for this subject
                                if ($has_marks) {
                                    $marks_obtained += $subject_total;
                                }
                            }
                        }
                    }
                    
                    // Debug: Show the calculation
                    echo '<!-- DEBUG: Marks Obtained = ' . $marks_obtained . ', Subjects = ' . $subjects_offered . ' -->';
                    echo '<!-- DEBUG: Expected Average = ' . ($subjects_offered > 0 ? round($marks_obtained / $subjects_offered, 2) : 0) . '% -->';
                    
                    echo esc_html($marks_obtained);
                ?></td>
            </tr>
            <tr>
                <td>Overall Average</td>
                <?php
                // Check if Position in Class should be shown
                $show_position = educare_check_status('quick_overview_position_in_class');
                
                if ($show_position == 'checked') {
                    // Show Position in Class - Overall Average spans 2 columns
                    ?>
                    <td><?php 
                        // Overall Average = Marks Obtained / Number of Subjects
                        // This is calculated as: $student_average = $total_marks / $total_subjects
                        
                        // Debug: Show the calculation details
                        echo '<!-- DEBUG: student_average = ' . $student_average . ' -->';
                        echo '<!-- DEBUG: This should equal Marks Obtained / Subjects = ' . $marks_obtained . ' / ' . $subjects_offered . ' = ' . ($subjects_offered > 0 ? round($marks_obtained / $subjects_offered, 2) : 0) . ' -->';
                        
                        echo esc_html($student_average . '%'); 
                    ?></td>
                    <td>Position in Class</td>
                    <td><?php 
                        // Debug: Show position calculation details
                        echo '<!-- DEBUG: position_in_class = ' . $position_in_class . ' -->';
                        echo '<!-- DEBUG: total_students = ' . $total_students . ' -->';
                        echo '<!-- DEBUG: student_average = ' . $student_average . '% -->';
                        
                        // Additional debug info for tie handling
                        if ($position_in_class && $position_in_class != 'N/A') {
                            echo '<!-- DEBUG: Position calculation completed successfully -->';
                            if ($total_students > 0) {
                                echo '<!-- DEBUG: This is position ' . $position_in_class . ' out of ' . $total_students . ' total students -->';
                            }
                        } else {
                            echo '<!-- DEBUG: Position calculation failed or returned N/A -->';
                        }
                        
                        if ($position_in_class && $position_in_class != 'N/A') {
                            echo esc_html($position_in_class);
                            if ($total_students > 0) {
                                echo ' out of ' . esc_html($total_students);
                            }
                        } else {
                            echo esc_html($position_in_class);
                        }
                    ?></td>
                    <td>Passed/Failed</td>
                    <td><?php 
                        // Determine if student passed based on overall average
                        // Using Educare's default passing mark (usually 40% or 50%)
                        $passing_mark = 40; // You can adjust this based on your school's policy
                        $status = $student_average >= $passing_mark ? 'PASSED' : 'FAILED';
                        $status_class = $student_average >= $passing_mark ? 'passed' : 'failed';
                        echo '<span class="' . esc_attr($status_class) . '">' . esc_html($status) . '</span>';
                    ?></td>
                    <?php
                } else {
                    // Hide Position in Class - Overall Average spans 3 columns
                    ?>
                    <td colspan="3"><?php 
                        // Overall Average = Marks Obtained / Number of Subjects
                        // This is calculated as: $student_average = $total_marks / $total_subjects
                        
                        // Debug: Show the calculation details
                        echo '<!-- DEBUG: student_average = ' . $student_average . ' -->';
                        echo '<!-- DEBUG: This should equal Marks Obtained / Subjects = ' . $marks_obtained . ' / ' . $subjects_offered . ' = ' . ($subjects_offered > 0 ? round($marks_obtained / $subjects_offered, 2) : 0) . ' -->';
                        
                        echo esc_html($student_average . '%'); 
                    ?></td>
                    <td>Passed/Failed</td>
                    <td><?php 
                        // Determine if student passed based on overall average
                        // Using Educare's default passing mark (usually 40% or 50%)
                        $passing_mark = 40; // You can adjust this based on your school's policy
                        $status = $student_average >= $passing_mark ? 'PASSED' : 'FAILED';
                        $status_class = $student_average >= $passing_mark ? 'passed' : 'failed';
                        echo '<span class="' . esc_attr($status_class) . '">' . esc_html($status) . '</span>';
                    ?></td>
                    <?php
                }
                ?>
            </tr>
        </table>
    </div>
    <?php endif; ?>

    <!-- Remarks Section -->
    <?php
    $remarks = array(
        'teacher'         => array(
            'comments'  => '',
            'name'      => '',
            'date'      => '',
            'signature' => '',
        ),
        'principal'       => array(
            'comments'  => '',
            'name'      => '',
            'date'      => '',
            'signature' => '',
        ),
        'master_mistress' => array(
            'comments'  => '',
            'name'      => '',
            'date'      => '',
            'signature' => '',
        ),
    );
    if ( isset( $others->remarks ) ) {
        $remarks = $others->remarks;
    }
    if ( ! is_object( $remarks ) ) {
        $remarks = json_decode( wp_json_encode( $remarks ) );
    }

    $master_remark = ( isset( $remarks->master_mistress ) && is_object( $remarks->master_mistress ) ) ? ( $remarks->master_mistress->comments ?? '' ) : '';
    if ( $master_remark === '' && function_exists( 'educare_generate_master_mistress_comment' ) ) {
        $master_remark = educare_generate_master_mistress_comment( $student_average );
    }

    $principal_remark = ( isset( $remarks->principal ) && is_object( $remarks->principal ) ) ? ( $remarks->principal->comments ?? '' ) : '';
    if ( function_exists( 'educare_resolve_principal_comment_for_display' ) ) {
        $principal_remark = educare_resolve_principal_comment_for_display( $principal_remark, $student_average );
    } elseif ( $principal_remark === '' && function_exists( 'educare_generate_principal_comment' ) ) {
        $principal_remark = educare_generate_principal_comment( $student_average );
    }
    ?>
    <div class="remarks<?php echo ! empty( $educare_bos_legacy_report_card ) ? ' remarks--legacy-text-layout' : ''; ?>">
        <?php if ( ! empty( $educare_bos_legacy_report_card ) ) : ?>
            <?php require __DIR__ . '/report-card-remarks-legacy.php'; ?>
        <?php else : ?>
        <table>
            <tr>
                <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="6">REMARKS</td>
            </tr>
            <tr>
                <td>Class Teacher's Remark</td>
                <td colspan="5" style="direction: ltr; text-align: left;"><?php echo esc_html( $master_remark ); ?></td>
            </tr>
            <tr>
                <td>Class Teacher's Name</td>
                <td><?php echo esc_html( $remarks->master_mistress->name ?? '' ); ?></td>
                <td>Class Teacher's Signature</td>
                <td>
                    <?php
                    if ( ! empty( $remarks->master_mistress->signature ) ) {
                        $signature = educare_get_attachment( $remarks->master_mistress->signature, true );
                        if ( $signature ) {
                            echo '<img src="' . esc_url( $signature ) . '" alt="Class Teacher Signature" class="signature-image" style="width: 40px; height: auto;">';
                        }
                    }
                    ?>
                </td>
                <td>Date</td>
                <td><?php echo esc_html( $remarks->master_mistress->date ?? '' ); ?></td>
            </tr>
            <tr>
                <td>Head of School's Remark</td>
                <td colspan="5" style="direction: ltr; text-align: left;"><?php echo esc_html( $principal_remark ); ?></td>
            </tr>
            <tr>
                <td>Head of School's Name</td>
                <td><?php echo esc_html( $remarks->principal->name ?? '' ); ?></td>
                <td>Head of School's Signature</td>
                <td>
                    <?php
                    if ( ! empty( $remarks->principal->signature ) ) {
                        $signature = educare_get_attachment( $remarks->principal->signature, true );
                        if ( $signature ) {
                            echo '<img src="' . esc_url( $signature ) . '" alt="Head of School Signature" class="signature-image" style="width: 40px; height: auto;">';
                        }
                    }
                    ?>
                </td>
                <td>Date</td>
                <td><?php echo esc_html( $remarks->principal->date ?? '' ); ?></td>
            </tr>
        </table>
        <?php endif; ?>
    </div>

    </div>

    <!-- Print button for screen view -->
    <div class="no_print">
        <?php 
        // Hide print button for educare_principal role
        if (!educare_is_principal()) {
        ?>
        <button onClick="<?php echo esc_js('window.print()');?>" class="print_button"><i class="fa fa-print"></i> Print Report Card</button>
        <?php } ?>
        <button id="educare-undo" class="undo-button" onClick="window.location.href = window.location.href;"><i class="fa fa-undo"></i> Search Again</button>
    </div>
</div> 