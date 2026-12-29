<?php
/**
 * BOS legacy: paragraph-style student details (non-table), same data as table layout.
 *
 * Expects parent scope: $student_data, $others, $details, $subjects, $subjects_offered,
 * $student_average, $class_stats, and optionally $bos_class_summary_from_pupils (from report-card-template).
 *
 * @package Educare_Custom_Template
 */

$others_data = is_object($others) ? json_decode(json_encode($others), true) : (is_string($others) ? json_decode($others, true) : $others);
if (!is_array($others_data)) {
	$others_data = array();
}

$bos_total_obtainable = isset($subjects_offered) && $subjects_offered > 0 ? $subjects_offered * 100 : 0;

$marks_obtained = 0;
if (is_object($subjects)) {
	foreach ($subjects as $subject => $fields) {
		if (is_object($fields)) {
			$subject_total   = 0;
			$has_marks       = false;
			if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
				$subject_total += $fields->term1;
				$has_marks      = true;
			}
			if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
				$subject_total += $fields->term2;
				$has_marks      = true;
			}
			if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
				$subject_total += $fields->term3;
				$has_marks      = true;
			}
			if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
				$subject_total += $fields->exam;
				$has_marks      = true;
			}
			if ($has_marks) {
				$marks_obtained += $subject_total;
			}
		}
	}
}

$bos_class_average = '';
$bos_highest_avg   = '';
$bos_lowest_avg    = '';

$use_pupil_class_summary = function_exists( 'educare_check_status' )
	&& educare_check_status( 'report_card_class_summary_pupil_averages' ) === 'checked'
	&& isset( $bos_class_summary_from_pupils )
	&& is_array( $bos_class_summary_from_pupils );

if ( $use_pupil_class_summary ) {
	if ( isset( $bos_class_summary_from_pupils['class_average'] ) && $bos_class_summary_from_pupils['class_average'] !== '' && is_numeric( $bos_class_summary_from_pupils['class_average'] ) ) {
		$bos_class_average = $bos_class_summary_from_pupils['class_average'];
	}
	if ( isset( $bos_class_summary_from_pupils['highest'] ) && $bos_class_summary_from_pupils['highest'] !== '' && is_numeric( $bos_class_summary_from_pupils['highest'] ) ) {
		$bos_highest_avg = $bos_class_summary_from_pupils['highest'];
	}
	if ( isset( $bos_class_summary_from_pupils['lowest'] ) && $bos_class_summary_from_pupils['lowest'] !== '' && is_numeric( $bos_class_summary_from_pupils['lowest'] ) ) {
		$bos_lowest_avg = $bos_class_summary_from_pupils['lowest'];
	}
} elseif ( isset( $class_stats ) && is_array( $class_stats ) && ! empty( $class_stats ) ) {
	$sum   = 0;
	$count = 0;
	foreach ( $class_stats as $stats_data ) {
		if ( isset( $stats_data['average'] ) && is_numeric( $stats_data['average'] ) && $stats_data['average'] > 0 ) {
			$sum += $stats_data['average'];
			++$count;
		}
	}
	if ( $count > 0 ) {
		$bos_class_average = round( $sum / $count, 2 );
	}
	foreach ( $class_stats as $stats_data ) {
		if ( isset( $stats_data['average'] ) && is_numeric( $stats_data['average'] ) && $stats_data['average'] > 0 ) {
			if ( $bos_highest_avg === '' || $stats_data['average'] > $bos_highest_avg ) {
				$bos_highest_avg = $stats_data['average'];
			}
			if ( $bos_lowest_avg === '' || $stats_data['average'] < $bos_lowest_avg ) {
				$bos_lowest_avg = $stats_data['average'];
			}
		}
	}
}

$cumulative_sum   = 0;
$cumulative_count = 0;
if (is_object($subjects)) {
	foreach ($subjects as $subject => $fields) {
		if (! is_object($fields)) {
			continue;
		}
		$current_total     = 0;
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
			++$cumulative_count;
		}
		$first_term_100  = (isset($fields->First_Term_100) && is_numeric($fields->First_Term_100) && $fields->First_Term_100 > 0) ? $fields->First_Term_100 : 0;
		$second_term_100 = (isset($fields->Second_Term_100) && is_numeric($fields->Second_Term_100) && $fields->Second_Term_100 > 0) ? $fields->Second_Term_100 : 0;
		if ($first_term_100 > 0) {
			$cumulative_sum += $first_term_100;
			++$cumulative_count;
		}
		if ($second_term_100 > 0) {
			$cumulative_sum += $second_term_100;
			++$cumulative_count;
		}
	}
}
$bos_cumulative = $cumulative_count > 0 ? round($cumulative_sum / $cumulative_count, 2) : $student_average;

$general_grade_display = '';
if (function_exists('educare_letter_grade')) {
	$general_grade_display = wp_strip_all_tags((string) educare_letter_grade($student_average));
}

$exam_raw = isset($student_data->Exam) ? trim((string) $student_data->Exam) : '';
$s_exam   = strtolower($exam_raw);
// Map Educare exam names (e.g. 1ST TERM EXAM, 1st term exam) to ordinal for the sheet title.
if ($exam_raw !== '' && preg_match('/(1\s*st|first)\s+term|1st\s*term/', $s_exam)) {
	$bos_legacy_result_sheet_title = 'First Term Examination Result Sheet';
} elseif ($exam_raw !== '' && preg_match('/(2\s*nd|second)\s+term|2nd\s*term/', $s_exam)) {
	$bos_legacy_result_sheet_title = 'Second Term Examination Result Sheet';
} elseif ($exam_raw !== '' && preg_match('/(3\s*rd|third)\s+term|3rd\s*term/', $s_exam)) {
	$bos_legacy_result_sheet_title = 'Third Term Examination Result Sheet';
} elseif ($exam_raw !== '') {
	$bos_legacy_result_sheet_title = $exam_raw . ' Term Examination Result Sheet';
} else {
	$bos_legacy_result_sheet_title = 'Term Examination Result Sheet';
}

/**
 * Echo one label + value pair (inline).
 *
 * @param string $label Field label (with or without trailing colon; colon added if missing).
 * @param string $value Display value.
 */
$bos_legacy_pair = static function ( $label, $value ) {
	$label = trim( (string) $label );
	if ( $label !== '' && substr( $label, -1 ) !== ':' ) {
		$label .= ':';
	}
	echo '<span class="bos-legacy-pair"><span class="bos-legacy-label">' . esc_html( $label ) . '</span> ';
	echo '<span class="bos-legacy-value">' . esc_html( (string) $value ) . '</span></span> ';
};
?>

<div class="bos-legacy-student-details-wrap">
	<div class="bos-legacy-student-details-text">
		<p class="bos-legacy-result-sheet-title"><?php echo esc_html( $bos_legacy_result_sheet_title ); ?></p>
		<p class="bos-legacy-line bos-legacy-line--fields">
			<?php
			$bos_legacy_pair( "Pupils' Name", isset( $student_data->Name ) ? $student_data->Name : '' );
			$bos_legacy_pair( "Pupils' Class", isset( $student_data->Class ) ? $student_data->Class : '' );
			$bos_legacy_pair( 'Admission No.', isset( $student_data->Regi_No ) ? $student_data->Regi_No : '' );
			$bos_legacy_pair( 'Academic Year', isset( $student_data->Year ) ? $student_data->Year : '' );
			$bos_legacy_pair( 'Total Obtainable Marks', (string) $bos_total_obtainable );
			$bos_legacy_pair( 'Total Marks Obtained', (string) $marks_obtained );
			$bos_legacy_pair( 'Class Average', $bos_class_average !== '' ? (string) $bos_class_average : '' );
			$bos_legacy_pair( 'Highest Class Average', $bos_highest_avg !== '' ? (string) $bos_highest_avg : '' );
			$bos_legacy_pair( 'Lowest Class Average', $bos_lowest_avg !== '' ? (string) $bos_lowest_avg : '' );
			$bos_legacy_pair( "Pupil's Average", (string) $student_average );
			$bos_legacy_pair( 'General Grade', $general_grade_display );
			$bos_legacy_pair( 'Cumulative Average', (string) $bos_cumulative );
			$bos_legacy_pair( 'Number of Days Sch. Opened', isset( $others_data['Days_School_Opened'] ) ? (string) $others_data['Days_School_Opened'] : '' );
			$bos_legacy_pair( 'Number of Days Present', isset( $others_data['Days_Present'] ) ? (string) $others_data['Days_Present'] : '' );
			?>
		</p>
	</div>
	<?php if ( educare_check_status( 'photos' ) === 'checked' && ! empty( $others->Photos ) ) : ?>
	<div class="bos-legacy-student-photo">
		<img src="<?php echo esc_url( educare_get_attachment( $others->Photos ) ); ?>" alt="<?php echo esc_attr__( 'Student photo', 'educare-custom-template' ); ?>">
	</div>
	<?php endif; ?>
</div>
