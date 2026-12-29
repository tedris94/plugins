<?php
/**
 * HMIS Arabic RTL legacy: same non-table paragraph layout as BOS legacy (`bos-legacy-*` classes), bilingual labels and HMIS field order.
 *
 * Expects parent scope: $student_data, $others, $subjects, $subjects_offered,
 * $student_average, $class_stats, and optionally $bos_class_summary_from_pupils.
 *
 * @package Educare_Custom_Template
 */

$others_data = is_object($others) ? json_decode(json_encode($others), true) : (is_string($others) ? json_decode($others, true) : $others);
if (! is_array($others_data)) {
	$others_data = array();
}

$bos_total_obtainable = isset($subjects_offered) && $subjects_offered > 0 ? $subjects_offered * 100 : 0;

$marks_obtained = 0;
if (is_object($subjects)) {
	foreach ($subjects as $subject => $fields) {
		if (function_exists('educare_subject_fields_summary')) {
			$summary = educare_subject_fields_summary($fields);
			if ($summary['has_entry']) {
				$marks_obtained += $summary['total'];
			}
			continue;
		}
		if (is_object($fields)) {
			$subject_total = 0;
			$has_marks     = false;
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
} elseif (isset($class_stats) && is_array($class_stats) && ! empty($class_stats)) {
	$sum   = 0;
	$count = 0;
	foreach ($class_stats as $stats_data) {
		if (isset($stats_data['average']) && is_numeric($stats_data['average']) && $stats_data['average'] > 0) {
			$sum += $stats_data['average'];
			++$count;
		}
	}
	if ($count > 0) {
		$bos_class_average = round($sum / $count, 2);
	}
	foreach ($class_stats as $stats_data) {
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

$days_absent_str = '';
if (isset($others_data['Days_Absent']) && $others_data['Days_Absent'] !== '' && is_numeric($others_data['Days_Absent'])) {
	$days_absent_str = (string) (int) $others_data['Days_Absent'];
} else {
	$d_open = isset($others_data['Days_School_Opened']) && is_numeric($others_data['Days_School_Opened']) ? (int) $others_data['Days_School_Opened'] : null;
	$d_pres = isset($others_data['Days_Present']) && is_numeric($others_data['Days_Present']) ? (int) $others_data['Days_Present'] : null;
	if ($d_open !== null && $d_pres !== null && $d_open >= 0 && $d_pres >= 0) {
		$days_absent_str = (string) max(0, $d_open - $d_pres);
	}
}

$v_class   = isset($student_data->Class) ? (string) $student_data->Class : '';
$v_name    = isset($student_data->Name) ? (string) $student_data->Name : '';
$v_term    = isset($student_data->Exam) ? (string) $student_data->Exam : '';
$v_adm     = isset($student_data->Regi_No) ? (string) $student_data->Regi_No : '';
$v_opened  = isset($others_data['Days_School_Opened']) ? (string) $others_data['Days_School_Opened'] : '';
$v_year    = isset($student_data->Year) ? (string) $student_data->Year : '';
$v_present = isset($others_data['Days_Present']) ? (string) $others_data['Days_Present'] : '';
$v_cls_avg = $bos_class_average !== '' ? (string) $bos_class_average : '';
$v_hi      = $bos_highest_avg !== '' ? (string) $bos_highest_avg : '';
$v_lo      = $bos_lowest_avg !== '' ? (string) $bos_lowest_avg : '';
$v_tot_ob  = (string) $bos_total_obtainable;
$v_marks   = (string) $marks_obtained;
$v_pup_avg = (string) $student_average;

/**
 * Same as BOS legacy: one label + value pair (inline).
 *
 * @param string $label Field label (colon appended if missing).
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
		<div class="bos-legacy-result-sheet-title bos-legacy-result-sheet-title--hmis-oneline" role="heading" aria-level="2">
			<span dir="rtl"><?php echo esc_html( 'كشف الدرجات الفترية' ); ?></span>
			<span dir="ltr"><?php echo esc_html( ' Termly Report Sheet' ); ?></span>
		</div>
		<p class="bos-legacy-line bos-legacy-line--fields">
			<?php
			$bos_legacy_pair( "اسم التلميذ / التلميذة / Pupil's Name", $v_name );
			$bos_legacy_pair( "الفصل / Pupil's Class", $v_class );
			$bos_legacy_pair( 'رقم القبول / Admission No.', $v_adm );
			$bos_legacy_pair( 'الفترة / Term', $v_term );
			$bos_legacy_pair( 'العام الدراسي / Academic Year', $v_year );
			$bos_legacy_pair( 'عدد أيام الدراسة المفتوحة / No of Days School Opened', $v_opened );
			$bos_legacy_pair( 'عدد أيام الحضور / No of Days Present', $v_present );
			$bos_legacy_pair( 'عدد أيام الغياب / No of days Absent', $days_absent_str );
			$bos_legacy_pair( 'الدرجات الممكنة الإجمالي / Total Obtainable', $v_tot_ob );
			$bos_legacy_pair( 'الدرجات المحصلة / Marks Obtained', $v_marks );
			$bos_legacy_pair( 'المعدل العام الفصلي / Overall Class Average', $v_cls_avg );
			$bos_legacy_pair( 'أعلى المعدل الفصلي / Highest Class Average', $v_hi );
			$bos_legacy_pair( 'أدنى المعدل الفصلي / Lowest Class Average', $v_lo );
			$bos_legacy_pair( "المعدل العام لدرجات مواد التلميذ / Pupil's Subjects Average Score", $v_pup_avg );
			?>
		</p>
	</div>
	<?php if ( educare_check_status( 'photos' ) === 'checked' && ! empty( $others->Photos ) ) : ?>
	<div class="bos-legacy-student-photo">
		<img src="<?php echo esc_url( educare_get_attachment( $others->Photos, false ) ); ?>" alt="<?php echo esc_attr__( 'صورة الطالب / Student photo', 'educare-custom-template' ); ?>" class="student-photo">
	</div>
	<?php endif; ?>
</div>
