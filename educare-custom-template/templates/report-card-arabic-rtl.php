<?php
// This template file is included by report-card-template.php
// All variables are already processed and available from the parent template

if (! isset($educare_bos_legacy_report_card)) {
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

<!-- DEBUG: HMIS Arabic RTL Custom Template Loaded -->
<div class="result_body rtl-layout<?php echo esc_attr( $ect_watermark_class ); ?>"<?php echo $ect_watermark_attr; ?>>
    <?php if ( $ect_results_watermark_url ) : ?>
    <div class="ect-pdf-watermark-wrap" aria-hidden="true">
        <img src="<?php echo esc_url( $ect_results_watermark_url ); ?>" alt="" class="ect-pdf-watermark-only" decoding="async" />
    </div>
    <?php endif; ?>
    <div class="results-container<?php echo ! empty($educare_bos_legacy_report_card) ? ' bos-legacy-results' : ''; ?>">
    <!-- Header Banner -->
    <?php if (educare_check_status('show_banner') == 'checked'): ?>
    <div class="hmis-banner">
        <?php 
        // Get banner logo with fallback - try logo1 first, then logo2
        $banner_logo = '';
        if ($banner && isset($banner->logo1) && $banner->logo1) {
            // Check if logo1 is a URL (direct link) or attachment ID
            if (filter_var($banner->logo1, FILTER_VALIDATE_URL)) {
                $banner_logo = $banner->logo1; // Direct URL
            } else {
                $banner_logo = educare_get_attachment($banner->logo1, 'logo1'); // Attachment ID
            }
        } elseif ($banner && isset($banner->logo2) && $banner->logo2) {
            // Check if logo2 is a URL (direct link) or attachment ID
            if (filter_var($banner->logo2, FILTER_VALIDATE_URL)) {
                $banner_logo = $banner->logo2; // Direct URL
            } else {
                $banner_logo = educare_get_attachment($banner->logo2, 'logo2'); // Attachment ID
            }
        }
        
        // If we have a banner logo, display it
        if ($banner_logo) {
            echo '<img src="' . esc_url($banner_logo) . '" alt="شعار المدرسة">';
        } else {
            // Show HMIS branded text banner if no logo
            if ($banner && isset($banner->title) && $banner->title) {
                echo '<div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #6D1B72 0%, #36136D 100%); color: white; font-size: 24px; font-weight: bold; direction: rtl; box-shadow: 0 2px 4px rgba(109, 27, 114, 0.3);">' . esc_html($banner->title) . '</div>';
            } else {
                // Default HMIS banner if no title is set
                echo '<div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #6D1B72 0%, #36136D 100%); color: white; font-size: 24px; font-weight: bold; direction: rtl; box-shadow: 0 2px 4px rgba(109, 27, 114, 0.3);">مدارس حق المبین الإسلامیة</div>';
            }
        }
        ?>
    </div>

    <!-- School Address -->
    <div class="school-address">
        <p style="direction: rtl; text-align: center; font-size: 11pt;">
            <?php 
            if ($banner && isset($banner->subtitle1) && $banner->subtitle1) {
                echo '<span style="font-size: 11pt;">' . esc_html($banner->subtitle1) . '</span>';
            }
            ?>
            <?php if ($banner && isset($banner->subtitle1) && $banner->subtitle1 && ((isset($banner->subtitle2) && $banner->subtitle2) || (isset($banner->subtitle3) && $banner->subtitle3) || (isset($banner->phone) && $banner->phone) || (isset($banner->email) && $banner->email))): ?>
            <span class="ect-address-star" style="color: #CF7088;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            if ($banner && isset($banner->subtitle2) && $banner->subtitle2) {
                echo '<span style="font-size: 11pt;">' . esc_html($banner->subtitle2) . '</span>';
            }
            ?>
            <?php if ($banner && isset($banner->subtitle2) && $banner->subtitle2 && ((isset($banner->subtitle3) && $banner->subtitle3) || (isset($banner->phone) && $banner->phone) || (isset($banner->email) && $banner->email))): ?>
            <span class="ect-address-star" style="color: #CF7088;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            if ($banner && isset($banner->subtitle3) && $banner->subtitle3) {
                echo '<span style="font-size: 11pt;">' . esc_html($banner->subtitle3) . '</span>';
            }
            ?>
            <?php if ($banner && isset($banner->subtitle3) && $banner->subtitle3 && ((isset($banner->phone) && $banner->phone) || (isset($banner->email) && $banner->email))): ?>
            <span class="ect-address-star" style="color: #CF7088;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            // Add phone number if available (no auto-formatting, display as-is)
            if ($banner && isset($banner->phone) && $banner->phone) {
                echo '<span style="direction: ltr; unicode-bidi: embed; font-size: 11pt;">' . esc_html($banner->phone) . '</span>';
            }
            ?>
            <?php if ($banner && isset($banner->phone) && $banner->phone && isset($banner->email) && $banner->email): ?>
            <span class="ect-address-star" style="color: #CF7088;">&#9733;</span> 
            <?php endif; ?>
            <?php 
            // Add email address if available
            if ($banner && isset($banner->email) && $banner->email) {
                echo '<span style="direction: ltr; unicode-bidi: embed; font-size: 11pt;">' . esc_html($banner->email) . '</span>';
            }
            ?>
        </p>
        <hr>
    </div>
    
    
    <?php endif; ?>

    <!-- Student Details Section -->
    <div class="header<?php echo ! empty($educare_bos_legacy_report_card) ? ' bos-legacy-header' : ''; ?>">
        <div class="student-details-wrapper<?php echo $educare_bos_legacy_report_card ? ' bos-legacy-student-details-outer' : ''; ?>">
            <?php if ($educare_bos_legacy_report_card) : ?>
                <?php require __DIR__ . '/report-card-student-details-legacy-arabic-rtl.php'; ?>
            <?php else : ?>
            <table class="student-details-table" style="font-family: 'Times New Roman', serif !important;">
            <tr>
        <td colspan="8" style="background-color:#6D1B72; color:#fff; text-align:center; font-family:'Times New Roman', serif !important;">
            <strong>بيانات الطالب &nbsp;<small>STUDENT DETAILS</small></strong>
        </td>
    </tr>

    <tr>
        <td style="font-family:'Times New Roman', serif !important;">الاسم<br><small>Name</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Name); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">الصف<br><small>Class</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Class); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">رقم القبول<br><small>Admission Number</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Regi_No); ?></td>

        <td rowspan="5" style="width:120px; text-align:center; vertical-align:middle; font-family:'Times New Roman', serif !important;">
            <?php 
            $student_photo = '';
            $photo_alt = 'صورة الطالب / Student Photo';

            if (educare_check_status('photos') == 'checked' && !empty($others->Photos)) {
                $student_photo = educare_get_attachment($others->Photos, false);
            }

            if ($student_photo): ?>
                <img src="<?php echo esc_url($student_photo); ?>" 
                     alt="<?php echo esc_attr($photo_alt); ?>"
                     class="student-photo">
            <?php else: ?>
                <div class="photo-placeholder">
                    <div class="placeholder-icon">📷</div>
                    <div>أضف الصورة<br><small>Add Photo</small></div>
                </div>
            <?php endif; ?>
        </td>
    </tr>

    <tr>
        <td style="font-family:'Times New Roman', serif !important;">رقم التسجيل<br><small>Registration Number</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Regi_No); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">الامتحان<br><small>Examination</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Exam); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">السنة الدراسية<br><small>Academic Year</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($student_data->Year); ?></td>
    </tr>

    <tr>
        <td style="font-family:'Times New Roman', serif !important;">اسم الأب<br><small>Father's Name</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($details->{'Father\'s_Name'} ?? ''); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">رقم هاتف الأب<br><small>Father's Phone Number</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($details->{'Father\'s_Phone_No'} ?? ''); ?></td>

        <td colspan="2" style="font-family:'Times New Roman', serif !important;"></td>
    </tr>

    <tr>
        <td style="font-family:'Times New Roman', serif !important;">اسم الأم<br><small>Mother's Name</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($details->{'Mother\'s_Name'} ?? ''); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">رقم هاتف الأم<br><small>Mother's Phone Number</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($details->{'Mother\'s_Phone_No'} ?? ''); ?></td>

        <td colspan="2" style="font-family:'Times New Roman', serif !important;"></td>
    </tr>

    <tr>
        <td style="font-family:'Times New Roman', serif !important;">البريد الإلكتروني للوالدين<br><small>Parents' Email</small></td>
        <td style="font-family:'Times New Roman', serif !important;"><?php echo esc_html($details->Parent_Email ?? ''); ?></td>

        <td style="font-family:'Times New Roman', serif !important;">بداية الفصل القادم<br><small>Next Term Begins</small></td>
        <td style="font-weight:bold; font-family:'Times New Roman', serif !important;">
            <?php 
            $others_data = is_object($others)
                ? json_decode(json_encode($others), true)
                : (is_string($others) ? json_decode($others, true) : $others);

            echo esc_html($others_data['Next_Term_Begins'] ?? ''); 
            ?>
        </td>

        <td style="font-family:'Times New Roman', serif !important;">رسوم المدرسة للفصل القادم<br><small>School Fees for Next Term</small></td>
        <td style="font-weight:bold; font-family:'Times New Roman', serif !important;">
            <?php echo esc_html($others_data['School_Fees_Next_Term'] ?? ''); ?>
        </td>
    </tr>
        </table>
            <?php endif; ?>
        </div>
    </div>
    <br>

    <?php
    /** Bilingual grade-sheet column headers (HMIS Arabic RTL). Unknown keys fall back to Educare titles. */
    $ect_hmis_gs_hdr = static function ( $field_key, $field_data ) {
        $fixed = array(
            'term1'            => '<strong>' . esc_html( 'الاختبار الأول' ) . '</strong><br><small dir="ltr">1st C.A</small>',
            'term2'            => '<strong>' . esc_html( 'الاختبار الثاني' ) . '</strong><br><small dir="ltr">2nd C.A</small>',
            'term3'            => '<strong>' . esc_html( 'الاختبار الثالث' ) . '</strong><br><small dir="ltr">3rd C.A</small>',
            'ca_total'         => '<strong>' . esc_html( 'مجموع الاختبارات' ) . '</strong><br><small dir="ltr">Total C.A</small>',
            'exam'             => '<strong>' . esc_html( 'الامتحان' ) . '</strong><br><small dir="ltr">Exam</small>',
            'total'            => '<strong>' . esc_html( 'المجموع' ) . '</strong><br><small dir="ltr">Total</small>',
            'class_average'    => '<strong>' . esc_html( 'معدل المواد' ) . '</strong><br><small dir="ltr">Subject Average</small>',
            'highest_in_class' => '<strong>' . esc_html( 'أعلى درجة في الفصل' ) . '</strong><br><small dir="ltr">Highest in Class</small>',
            'lowest_in_class'  => '<strong>' . esc_html( 'أدنى درجة في الفصل' ) . '</strong><br><small dir="ltr">Lowest in Class</small>',
            'grade'            => '<strong>' . esc_html( 'درجة' ) . '</strong><br><small dir="ltr">Grade</small>',
            'remark'           => '<strong>' . esc_html( 'الملاحظة' ) . '</strong><br><small dir="ltr">Remarks</small>',
        );
        if ( isset( $fixed[ $field_key ] ) ) {
            return $fixed[ $field_key ];
        }
        $html = isset( $field_data['title'] ) ? esc_html( (string) $field_data['title'] ) : '';
        if ( ! empty( $field_data['subtitle'] ) ) {
            $html .= '<br><small>' . esc_html( (string) $field_data['subtitle'] ) . '</small>';
        }
        return $html;
    };

    $ect_hmis_subject_label_pair = static function ( $subject_name ) {
        $subject_name = trim( (string) $subject_name );
        $map = array(
            'القرآن'           => 'Quran',
            'التحفيظ'          => 'Memorization',
            'العربية'          => 'Arabic',
            'الحروف'           => 'Huruf',
            'الأذكار'          => 'Adhkar',
            'الخط'             => 'Handwriting',
            'الحديث'           => 'Hadith',
            'التوحيد'          => 'Tawhid',
            'الفقه'            => 'Fiqh',
            'التجويد'          => 'Tajweed',
            'القرآن / التحفيظ' => 'Quran / Memorization',
        );

        $norm = preg_replace( '/\s+/', ' ', $subject_name );
        $norm = trim( (string) $norm );
        if ( isset( $map[ $norm ] ) ) {
            // Force stable bilingual visual order: English / Arabic
            return '<span dir="ltr" style="unicode-bidi:isolate; white-space:normal;">'
               
               . '<span dir="rtl" style="unicode-bidi:isolate;">' . esc_html( $norm ) . '</span>' 
                . '<span dir="ltr" style="unicode-bidi:isolate;"> / </span>'
                 . '<span dir="ltr" style="unicode-bidi:isolate;">' . esc_html( $map[ $norm ] ) . '</span>'
                . '</span>';
        }

        return '<span dir="rtl" style="unicode-bidi:isolate;">' . esc_html( $norm ) . '</span>';
    };
    ?>

    <!-- Grade Sheet Section -->
    <div class="grade-sheet">
        <table class="grade-sheet-hm-table" style="table-layout: auto; width: 100%; border-collapse: collapse;">
            <tr>
                <td colspan="<?php echo esc_attr( (string) $total_columns ); ?>">
                    <strong>كشف الدرجات &nbsp;<small>GRADE SHEET</small></strong>
                </td>
            </tr>
            <tr class="grade-sheet-hm-head-row">
                <td class="grade-sheet-hm-subject-head" style="min-width:80px; max-width:140px; font-weight:700; padding:2px;">
                    <span dir="rtl"><?php echo esc_html( 'المواد' ); ?></span><br><strong dir="ltr">Subjects</strong>
                </td>
                <?php foreach ($enabled_fields as $field_key => $field_data): ?>
                    <td class="grade-sheet-hm-field-head" style="min-width:45px; max-width:70px; padding:2px 1px; white-space:normal;">
                        <?php echo wp_kses_post( $ect_hmis_gs_hdr( $field_key, $field_data ) ); ?>
                    </td>
                <?php endforeach; ?>
            </tr>
            <?php
            if (is_object($subjects)) {
                foreach ($subjects as $subject => $fields): ?>
                    <tr>
                        <td class="grade-sheet-hm-subject-cell" style="min-width: 80px; max-width: 140px; text-align: right; font-weight: bold; padding: 2px; white-space: normal; word-wrap: break-word;"><?php 
                            // Remove the class code prefix (e.g., "SSS1-SCI: MATHEMATICS" -> "MATHEMATICS")
                            $subject_name = $subject;
                            if (strpos($subject, ':') !== false) {
                                $subject_name = trim(substr($subject, strpos($subject, ':') + 1));
                            }
                            echo wp_kses_post( $ect_hmis_subject_label_pair( $subject_name ) ); 
                        ?></td>
                        <?php foreach ($enabled_fields as $field_key => $field_info): ?>
                            <td style="min-width: 45px; max-width: 70px; text-align: center; padding: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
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
                                    $field_summary = function_exists('educare_subject_fields_summary')
                                        ? educare_subject_fields_summary($fields)
                                        : null;
                                    switch ($field_key) {
                                        case 'term1':
                                        case 'term2':
                                        case 'term3':
                                        case 'exam':
                                            // Show stored score or ABS
                                            if (function_exists('educare_format_mark_display')) {
                                                echo esc_html(educare_format_mark_display($field_value));
                                            } else {
                                                echo is_numeric($field_value) ? esc_html($field_value) : '';
                                            }
                                            break;
                                            
                                        case 'First_Term_100':
                                        case 'Second_Term_100':
                                            // Check if we have stored data for this field
                                            $term_value = '';
                                            
                                            if (isset($fields->$field_key) && function_exists('educare_mark_has_entry') && educare_mark_has_entry($fields->$field_key)) {
                                                $term_value = educare_format_mark_display($fields->$field_key);
                                            } elseif (isset($fields->$field_key) && is_numeric($fields->$field_key) && $fields->$field_key > 0) {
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
                                            if ($field_summary) {
                                                echo $field_summary['ca_display'] !== '' ? esc_html($field_summary['ca_display']) : '';
                                            } else {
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
                                                echo $has_marks ? esc_html($ca_total) : '';
                                            }
                                            break;
                                            
                                        case 'total':
                                            if ($field_summary) {
                                                echo $field_summary['total_display'] !== '' ? esc_html($field_summary['total_display']) : '';
                                            } else {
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
                                                echo $has_marks ? esc_html($total) : '';
                                            }
                                            break;
                                            
                                        case 'class_average':
                                            $has_marks = $field_summary ? $field_summary['has_entry'] : false;
                                            if (!$field_summary) {
                                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            }
                                            
                                            $use_pupil_avg_for_grade_sheet = function_exists('educare_check_status')
                                                && educare_check_status('grade_sheet_class_average_from_pupil_averages') === 'checked'
                                                && isset($bos_class_summary_from_pupils)
                                                && is_array($bos_class_summary_from_pupils)
                                                && isset($bos_class_summary_from_pupils['class_average'])
                                                && $bos_class_summary_from_pupils['class_average'] !== ''
                                                && is_numeric($bos_class_summary_from_pupils['class_average']);

                                            $class_average_value = ($has_marks && isset($class_stats[$subject]['average'])) ? $class_stats[$subject]['average'] : '';
                                            if ($has_marks && $use_pupil_avg_for_grade_sheet) {
                                                $class_average_value = $bos_class_summary_from_pupils['class_average'];
                                            }
                                            echo esc_html($class_average_value);
                                            break;
                                            
                                        case 'highest_in_class':
                                            $has_marks = $field_summary ? $field_summary['has_entry'] : false;
                                            if (!$field_summary) {
                                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            }
                                            echo ($has_marks && isset($class_stats[$subject]['highest'])) ? esc_html($class_stats[$subject]['highest']) : '';
                                            break;
                                            
                                        case 'lowest_in_class':
                                            $has_marks = $field_summary ? $field_summary['has_entry'] : false;
                                            if (!$field_summary) {
                                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                            }
                                            echo ($has_marks && isset($class_stats[$subject]['lowest'])) ? esc_html($class_stats[$subject]['lowest']) : '';
                                            break;
                                            
                                        case 'grade':
                                            if ($field_summary && $field_summary['has_entry']) {
                                                if ($field_summary['all_absent']) {
                                                    echo esc_html('ABS');
                                                } else {
                                                    echo educare_letter_grade($field_summary['total']);
                                                }
                                            } else {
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
                                                
                                                if ($has_marks) {
                                                    echo educare_letter_grade($total);
                                                }
                                            }
                                            break;
                                            
                                        case 'remark':
                                            if ($field_summary && $field_summary['has_entry'] && $field_summary['all_absent']) {
                                                echo esc_html__('Absent', 'educare-custom-template');
                                                break;
                                            }
                                            $ca_total = 0;
                                            $has_marks = false;
                                            if ($field_summary && $field_summary['has_entry']) {
                                                $total = $field_summary['total'];
                                                $has_marks = true;
                                            } else {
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
                                            }
                                            
                                            if ($has_marks) {
                                                $grade_system = educare_check_status('grade_system');
                                                $current = $grade_system->current;
                                                $grade_system = $grade_system->rules->$current;
                                                $grade_system = json_decode(json_encode($grade_system), true);
                                                
                                                $remark = '';
                                                foreach ($grade_system as $rules => $grade) {
                                                    $rules1 = strtok($rules, '-');
                                                    $rules2 = substr(strstr($rules, '-'), 1);
                                                    
                                                    if ($total >= $rules1 && $total <= add_floatNum($rules2)) {
                                                        $remark = $grade[2];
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
                                            
                                            // Calculate current term total (ABS counts as 0 but still includes the term)
                                            $current_total = 0;
                                            $has_current = false;
                                            if ($field_summary && $field_summary['has_entry']) {
                                                $current_total = $field_summary['total'];
                                                $has_current = true;
                                            } else {
                                                $ca_total = 0;
                                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                                                    $ca_total += $fields->term1;
                                                    $has_current = true;
                                                }
                                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                                                    $ca_total += $fields->term2;
                                                    $has_current = true;
                                                }
                                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                                                    $ca_total += $fields->term3;
                                                    $has_current = true;
                                                }
                                                
                                                $exam = isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0 ? $fields->exam : 0;
                                                if ($exam > 0) {
                                                    $has_current = true;
                                                }
                                                if (isset($fields->exam) && function_exists('educare_is_absent_mark') && educare_is_absent_mark($fields->exam)) {
                                                    $has_current = true;
                                                }
                                                $current_total = $ca_total + $exam;
                                            }
                                            
                                            if ($has_current) {
                                                $cumulative_total += $current_total;
                                                $term_count++;
                                                $debug_terms[] = 'Current Term: ' . (($field_summary && $field_summary['all_absent']) ? 'ABS' : $current_total);
                                            }
                                            
                                            // Get previous terms from current record (First_Term_100 and Second_Term_100)
                                            $first_term = 0;
                                            $second_term = 0;
                                            $has_first = false;
                                            $has_second = false;
                                            if (isset($fields->First_Term_100) && function_exists('educare_mark_has_entry') && educare_mark_has_entry($fields->First_Term_100)) {
                                                $first_term = (float) educare_mark_to_float($fields->First_Term_100);
                                                $has_first = true;
                                            } elseif (isset($fields->First_Term_100) && is_numeric($fields->First_Term_100) && $fields->First_Term_100 > 0) {
                                                $first_term = $fields->First_Term_100;
                                                $has_first = true;
                                            }
                                            if (isset($fields->Second_Term_100) && function_exists('educare_mark_has_entry') && educare_mark_has_entry($fields->Second_Term_100)) {
                                                $second_term = (float) educare_mark_to_float($fields->Second_Term_100);
                                                $has_second = true;
                                            } elseif (isset($fields->Second_Term_100) && is_numeric($fields->Second_Term_100) && $fields->Second_Term_100 > 0) {
                                                $second_term = $fields->Second_Term_100;
                                                $has_second = true;
                                            }
                                            
                                            // Debug: Show what we found in current record
                                            echo '<!-- DEBUG: First_Term_100 from current record: ' . $first_term . ' -->';
                                            echo '<!-- DEBUG: Second_Term_100 from current record: ' . $second_term . ' -->';
                                            
                                            if ($has_first) {
                                                $cumulative_total += $first_term;
                                                $term_count++;
                                                $debug_terms[] = '1ST TERM: ' . (function_exists('educare_is_absent_mark') && educare_is_absent_mark($fields->First_Term_100) ? 'ABS' : $first_term);
                                            }
                                            
                                            if ($has_second) {
                                                $cumulative_total += $second_term;
                                                $term_count++;
                                                $debug_terms[] = '2ND TERM: ' . (function_exists('educare_is_absent_mark') && educare_is_absent_mark($fields->Second_Term_100) ? 'ABS' : $second_term);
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
                                            // For other auto fields, show the stored value (including ABS)
                                            if (function_exists('educare_format_mark_display') && educare_mark_has_entry($field_value)) {
                                                echo esc_html(educare_format_mark_display($field_value));
                                            } else {
                                                echo esc_html($field_value);
                                            }
                                            break;
                                    }
                                } else {
                                    // For non-auto fields, show the stored value (including ABS)
                                    if (function_exists('educare_format_mark_display') && educare_mark_has_entry($field_value)) {
                                        echo esc_html(educare_format_mark_display($field_value));
                                    } else {
                                        echo esc_html($field_value);
                                    }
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
    $gk_sentence_rtl = '';
    if ( $grade_system_gk && isset( $grade_system_gk->current, $grade_system_gk->rules ) && isset( $grade_system_gk->rules->{$grade_system_gk->current} ) ) {
        $gk_current_rtl = $grade_system_gk->current;
        $grade_rules_gk_rtl = json_decode( wp_json_encode( $grade_system_gk->rules->$gk_current_rtl ), true );
        if ( is_array( $grade_rules_gk_rtl ) ) {
            $gk_parts_rtl = array();
            foreach ( $grade_rules_gk_rtl as $marks_range_rtl => $grade_info_rtl ) {
                if ( ! is_array( $grade_info_rtl ) || ! isset( $grade_info_rtl[1], $grade_info_rtl[2] ) ) {
                    continue;
                }
                $marks_parts_rtl = explode( '-', (string) $marks_range_rtl );
                $min_marks_rtl   = isset( $marks_parts_rtl[0] ) ? trim( $marks_parts_rtl[0] ) : '';
                $max_marks_rtl   = isset( $marks_parts_rtl[1] ) ? trim( $marks_parts_rtl[1] ) : $min_marks_rtl;
                $display_range_rtl = $min_marks_rtl . ' - ' . $max_marks_rtl;
                $grade_letter_rtl  = $grade_info_rtl[1];
                $grade_remark_rtl  = $grade_info_rtl[2];
                $gk_parts_rtl[]    = $display_range_rtl . '; ' . $grade_letter_rtl . ' = ' . $grade_remark_rtl;
            }
            if ( ! empty( $gk_parts_rtl ) ) {
                $gk_sentence_rtl = 'Key to Grading: ' . implode( ', ', $gk_parts_rtl );
            }
        }
    }
    ?>
    <?php if ( $gk_sentence_rtl !== '' ) : ?>
    <div class="grading-key grading-key--text-block">
        <p class="grading-key-inline-body"><?php echo esc_html( $gk_sentence_rtl ); ?></p>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Skills Section: same storage keys as report-card.php / Educare Management → Ratings (fixes missing checks on /results). -->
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

            foreach ( $schema_rc as $gkey_rc => $group_rc_schema ) :
                $meta_rc = function_exists( 'educare_skill_ratings_group_display_meta' )
                    ? educare_skill_ratings_group_display_meta( $mgmt_ratings_rc, $gkey_rc, $group_rc_schema )
                    : array(
                        'title' => isset( $group_rc_schema['title'] ) ? $group_rc_schema['title'] : (string) $gkey_rc,
                        'items' => isset( $group_rc_schema['items'] ) && is_array( $group_rc_schema['items'] ) ? $group_rc_schema['items'] : array(),
                    );

                $ect_rtl_group_title = (string) $meta_rc['title'];

                if ( 'skill_score' === $rattings_mode_rc ) :
                    ?>
        <table class="skills-table" style="margin-bottom:8px;" dir="rtl">
            <colgroup>
                <col class="skills-col-sn" />
                <col class="skills-col-label" />
                <col class="skills-col-score" span="5" />
            </colgroup>
            <tr>
                <td class="skills-label" colspan="7"><?php echo esc_html( $ect_rtl_group_title ); ?></td>
            </tr>
            <tr style="background:#e8e8e8;font-weight:bold;">
                <td class="skills-sn"><?php esc_html_e( 'No.', 'educare' ); ?></td>
                <td class="skills-label"><?php esc_html_e( 'Item', 'educare' ); ?></td>
                    <?php foreach ( $scores_rc as $sc_head_rc ) : ?>
                <td class="skills-score"><?php echo esc_html( $sc_head_rc ); ?></td>
                    <?php endforeach; ?>
            </tr>
                    <?php
                    $n_skill_rc = 0;
                    foreach ( $meta_rc['items'] as $ikey_rc => $ilabel_rc ) :
                        $val_rc = educare_skill_rattings_stored_value( $others, $gkey_rc, $ikey_rc, $ilabel_rc );
                        $ect_rtl_item_cell = (string) $ilabel_rc;
                        ++$n_skill_rc;
                        ?>
            <tr>
                <td class="skills-sn"><?php echo esc_html( (string) $n_skill_rc ); ?></td>
                <td class="skills-label skills-item"><?php echo esc_html( $ect_rtl_item_cell ); ?></td>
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
        <table class="skills-table skills-table--classic-ratings" style="margin-bottom:8px;" dir="rtl">
            <colgroup>
                <col class="skills-col-sn" />
                <col class="skills-col-label" />
                <col class="skills-col-rating-text" />
            </colgroup>
            <tr>
                <td class="skills-label" colspan="3"><?php echo esc_html( $ect_rtl_group_title ); ?></td>
            </tr>
            <tr style="background:#e8e8e8;font-weight:bold;">
                <td class="skills-sn"><?php esc_html_e( 'No.', 'educare' ); ?></td>
                <td class="skills-label"><?php esc_html_e( 'Item', 'educare' ); ?></td>
                <td class="skills-rating-value"><?php esc_html_e( 'Rating', 'educare' ); ?></td>
            </tr>
                    <?php
                    $n_skill_cl = 0;
                    foreach ( $meta_rc['items'] as $ikey_cl => $ilabel_cl ) :
                        $val_cl = educare_skill_rattings_stored_value( $others, $gkey_rc, $ikey_cl, $ilabel_cl );
                        $ect_rtl_item_cell_cl = (string) $ilabel_cl;
                        ++$n_skill_cl;
                        ?>
            <tr>
                <td class="skills-sn"><?php echo esc_html( (string) $n_skill_cl ); ?></td>
                <td class="skills-label skills-item"><?php echo esc_html( $ect_rtl_item_cell_cl ); ?></td>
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
                <td colspan="6" style="background-color: #6D1B72; color: #fff; font-weight: bold; text-align: center;"><strong>نظرة عامة سريعة</strong> / QUICK OVERVIEW</td>
            </tr>
            <tr>
                <td><strong>عدد المواد</strong><br>Subjects Offered</td>
                <td><?php echo esc_html($subjects_offered); ?></td>
                <td><strong>إجمالي الدرجات الممكنة</strong><br>Total Obtainable Marks</td>
                <td><?php 
                    // Calculate total obtainable marks: subjects offered × 100
                    $total_obtainable = $subjects_offered * 100;
                    echo esc_html($total_obtainable);
                ?></td>
                <td><strong>الدرجات المحصلة</strong><br>Marks Obtained</td>
                <td><?php 
                    // Calculate marks obtained: sum of subject totals (ABS counts as 0)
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
                <td><strong>المعدل العام</strong><br>Overall Average</td>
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
                    <td><strong>المرتبة في الفصل</strong><br>Class Position</td>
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
                                echo ' من ' . esc_html($total_students);
                            }
                        } else {
                            echo esc_html($position_in_class);
                        }
                    ?></td>
                    <td><strong>نجح/رسب</strong><br>Pass/Fail</td>
                    <td><?php 
                        // Determine if student passed based on overall average
                        // Using Educare's default passing mark (usually 40% or 50%)
                        $passing_mark = 40; // You can adjust this based on your school's policy
                        $status = $student_average >= $passing_mark ? 'نجح' : 'رسب';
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
                    <td><strong>نجح/رسب</strong><br>Pass/Fail</td>
                    <td><?php 
                        // Determine if student passed based on overall average
                        // Using Educare's default passing mark (usually 40% or 50%)
                        $passing_mark = 40; // You can adjust this based on your school's policy
                        $status = $student_average >= $passing_mark ? 'نجح' : 'رسب';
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
    $ect_overall_average = 0;
    $ect_subject_count   = 0;
    if (is_object($subjects)) {
        foreach ($subjects as $subject => $fields) {
            if (is_object($fields)) {
                $subject_total = 0;
                $term_count    = 0;
                $has_marks     = false;

                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) {
                    $subject_total += $fields->term1;
                    $term_count++;
                    $has_marks = true;
                }
                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) {
                    $subject_total += $fields->term2;
                    $term_count++;
                    $has_marks = true;
                }
                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) {
                    $subject_total += $fields->term3;
                    $term_count++;
                    $has_marks = true;
                }
                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) {
                    $subject_total += $fields->exam;
                    $term_count++;
                    $has_marks = true;
                }

                if ($has_marks && $term_count > 0) {
                    $ect_overall_average += $subject_total / $term_count;
                    $ect_subject_count++;
                }
            }
        }
    }
    if ($ect_subject_count > 0) {
        $ect_overall_average = $ect_overall_average / $ect_subject_count;
    }
    $overall_average = $ect_overall_average;

    $remarks = (object) array(
        'teacher'         => (object) array('comments' => '', 'name' => '', 'date' => '', 'signature' => ''),
        'principal'       => (object) array('comments' => '', 'name' => '', 'date' => '', 'signature' => ''),
        'master_mistress' => (object) array('comments' => '', 'name' => '', 'date' => '', 'signature' => ''),
    );
    if (isset($others->remarks)) {
        $remarks = $others->remarks;
    }
    if (! is_object($remarks)) {
        $remarks = json_decode(wp_json_encode($remarks));
    }

    $master_remark = (isset($remarks->master_mistress) && is_object($remarks->master_mistress)) ? ($remarks->master_mistress->comments ?? '') : '';
    if ($master_remark === '' && function_exists('educare_generate_master_mistress_comment')) {
        $master_remark = educare_generate_master_mistress_comment($overall_average);
    }

    $principal_remark = (isset($remarks->principal) && is_object($remarks->principal)) ? ($remarks->principal->comments ?? '') : '';
    if (function_exists('educare_resolve_principal_comment_for_display')) {
        $principal_remark = educare_resolve_principal_comment_for_display($principal_remark, $overall_average);
    } elseif ($principal_remark === '' && function_exists('educare_generate_principal_comment')) {
        $principal_remark = educare_generate_principal_comment($overall_average);
    }
    ?>
    <div class="remarks<?php echo ! empty($educare_bos_legacy_report_card) ? ' remarks--legacy-text-layout' : ''; ?>">
        <?php if (! empty($educare_bos_legacy_report_card)) : ?>
            <?php require __DIR__ . '/report-card-remarks-legacy-arabic-rtl.php'; ?>
        <?php else : ?>
        <table>
            <tr>
                <td colspan="6" style="background-color:#6D1B72; color:#fff; text-align:center;">
                    <strong>الملاحظات &nbsp;<small>REMARKS</small></strong>
                </td>
            </tr>
            <tr>
                <td>
                    ملاحظة المعلم/المعلمة<br>
                    <small>Class Teacher's Remark</small>
                </td>
                <td colspan="5" style="direction:ltr; text-align:left;"><?php echo '<!-- Overall Average Calculated: ' . esc_html(number_format($overall_average, 2)) . '% -->'; ?><?php echo esc_html($master_remark); ?></td>
            </tr>
            <tr>
                <td>
                    اسم المعلم/المعلمة<br>
                    <small>Teacher's Name</small>
                </td>
                <td><?php echo esc_html($remarks->master_mistress->name ?? ''); ?></td>
                <td>
                    توقيع المعلم/المعلمة<br>
                    <small>Teacher's Signature</small>
                </td>
                <td>
                    <?php
                    if (! empty($remarks->master_mistress->signature)) {
                        $signature = educare_get_attachment($remarks->master_mistress->signature, true);
                        if ($signature) {
                            echo '<img src="' . esc_url($signature) . '" alt="توقيع المعلم/المعلمة" class="signature-image" style="width: 40px; height: auto;">';
                        }
                    }
                    ?>
                </td>
                <td>
                    التاريخ<br>
                    <small>Date</small>
                </td>
                <td><?php echo esc_html($remarks->master_mistress->date ?? ''); ?></td>
            </tr>
            <tr>
                <td>
                    ملاحظة المدير<br>
                    <small>Head of School's Remark</small>
                </td>
                <td colspan="5" style="direction:ltr; text-align:left;"><?php echo esc_html($principal_remark); ?></td>
            </tr>
            <tr>
                <td>
                    اسم المدير<br>
                    <small>Head of School's Name</small>
                </td>
                <td><?php echo esc_html($remarks->principal->name ?? ''); ?></td>
                <td>
                    توقيع المدير<br>
                    <small>Head of School's Signature</small>
                </td>
                <td>
                    <?php
                    if (! empty($remarks->principal->signature)) {
                        $signature = educare_get_attachment($remarks->principal->signature, true);
                        if ($signature) {
                            echo '<img src="' . esc_url($signature) . '" alt="توقيع المدير" class="signature-image" style="width: 40px; height: auto;">';
                        }
                    }
                    ?>
                </td>
                <td>
                    التاريخ<br>
                    <small>Date</small>
                </td>
                <td><?php echo esc_html($remarks->principal->date ?? ''); ?></td>
            </tr>
        </table>
        <?php endif; ?>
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
</div> 

