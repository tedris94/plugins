<?php
/**
 * Results Filler Wizard — parse templates, split totals into CA+exam, build import-ready XLSX.
 *
 * @package Educare
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether the current user may use the Results Filler.
 *
 * @return bool
 */
function educare_filler_user_can() {
    return current_user_can('educare_import_results') || current_user_can('educare_export_results') || current_user_can('manage_options');
}

/**
 * Load PHPExcel if available.
 *
 * @return bool
 */
function educare_filler_load_phpexcel() {
    if (class_exists('PHPExcel_IOFactory')) {
        return true;
    }
    $path = WP_PLUGIN_DIR . '/educare-import-system/support/PHPExcel/PHPExcel.php';
    if (file_exists($path)) {
        require_once $path;
    }
    return class_exists('PHPExcel_IOFactory');
}

/**
 * Directory for temporary filler workbooks.
 *
 * @return string|WP_Error
 */
function educare_filler_temp_dir() {
    $upload = wp_upload_dir();
    if (!empty($upload['error'])) {
        return new WP_Error('educare_filler_upload', $upload['error']);
    }
    $dir = trailingslashit($upload['basedir']) . 'educare-results-filler';
    if (!wp_mkdir_p($dir)) {
        return new WP_Error('educare_filler_mkdir', __('Could not create temporary folder.', 'educare'));
    }
    // Soften directory listing
    $index = $dir . '/index.php';
    if (!file_exists($index)) {
        file_put_contents($index, "<?php\n// Silence is golden.\n");
    }
    return $dir;
}

/**
 * Create a new filler session token and store workbook path.
 *
 * @param string $file_path Absolute path to xlsx.
 * @param string $source_label Optional label for UI.
 * @return string|WP_Error Session token.
 */
function educare_filler_store_session($file_path, $source_label = '') {
    if (!is_readable($file_path)) {
        return new WP_Error('educare_filler_file', __('Template file is not readable.', 'educare'));
    }
    $token = wp_generate_password(20, false, false);
    $user_id = get_current_user_id();
    set_transient(
        'educare_filler_' . $token,
        array(
            'path' => $file_path,
            'user' => $user_id,
            'label' => $source_label,
            'created' => time(),
        ),
        6 * HOUR_IN_SECONDS
    );
    return $token;
}

/**
 * Load session meta for current user.
 *
 * @param string $token
 * @return array|WP_Error
 */
function educare_filler_get_session($token) {
    $token = preg_replace('/[^a-zA-Z0-9]/', '', (string) $token);
    if ($token === '') {
        return new WP_Error('educare_filler_session', __('Missing session.', 'educare'));
    }
    $data = get_transient('educare_filler_' . $token);
    if (!is_array($data) || empty($data['path'])) {
        return new WP_Error('educare_filler_session', __('Session expired. Please load the template again.', 'educare'));
    }
    if ((int) $data['user'] !== get_current_user_id() && !current_user_can('manage_options')) {
        return new WP_Error('educare_filler_session', __('Session does not belong to this user.', 'educare'));
    }
    if (!is_readable($data['path'])) {
        return new WP_Error('educare_filler_session', __('Template file is missing. Please load it again.', 'educare'));
    }
    return $data;
}

/**
 * Short display label for a subject (text after last colon when present).
 *
 * @param string $subject
 * @return string
 */
function educare_filler_subject_label($subject) {
    $subject = trim((string) $subject);
    if ($subject === '') {
        return $subject;
    }
    if (function_exists('educare_marking_scheme_subject_label')) {
        return educare_marking_scheme_subject_label($subject);
    }
    if (strpos($subject, ':') !== false) {
        $parts = explode(':', $subject);
        return trim(end($parts));
    }
    return $subject;
}

/**
 * Parse a Results Template workbook into wizard JSON payload.
 *
 * @param string $file_path
 * @return array|WP_Error
 */
function educare_filler_parse_workbook($file_path) {
    if (!educare_filler_load_phpexcel()) {
        return new WP_Error('educare_filler_phpexcel', __('PHPExcel is not available. Activate educare-import-system.', 'educare'));
    }

    try {
        $book = PHPExcel_IOFactory::load($file_path);
    } catch (Exception $e) {
        return new WP_Error('educare_filler_read', __('Could not read the Excel file.', 'educare'));
    }

    $sheet = $book->getSheetByName('Results Template');
    if (!$sheet) {
        $sheet = $book->getSheet(0);
    }

    $highest_col = PHPExcel_Cell::columnIndexFromString($sheet->getHighestColumn());
    $headers = array();
    for ($c = 0; $c < $highest_col; $c++) {
        $headers[] = trim((string) $sheet->getCellByColumnAndRow($c, 1)->getValue());
    }

    $fixed = function_exists('educare_detect_results_fixed_columns')
        ? educare_detect_results_fixed_columns($headers)
        : 7;
    $groups = function_exists('educare_parse_score_column_groups')
        ? educare_parse_score_column_groups($headers, $fixed)
        : array();

    if (empty($groups)) {
        return new WP_Error('educare_filler_subjects', __('No subject score columns found in this template.', 'educare'));
    }

    $limits = function_exists('educare_score_limits_from_settings')
        ? educare_score_limits_from_settings((int) $groups[0]['test_count'])
        : array(
            'max_test' => 20,
            'max_exam' => 40,
            'ca_maxes' => array(),
            'ca_total_max' => 60,
            'total_max' => 100,
            'test_count' => (int) $groups[0]['test_count'],
        );
    $ca_maxes = isset($limits['ca_maxes']) && is_array($limits['ca_maxes']) ? $limits['ca_maxes'] : array();

    $subjects = array();
    foreach ($groups as $g) {
        $cols = array();
        $test_i = 0;
        foreach ($g['columns'] as $ci => $col) {
            $is_exam = ($ci === (int) $g['exam_index']);
            if ($is_exam) {
                $max = (int) $limits['max_exam'];
            } elseif (isset($ca_maxes[$test_i])) {
                $max = (int) $ca_maxes[$test_i];
                $test_i++;
            } else {
                $max = (int) $limits['max_test'];
                $test_i++;
            }
            $cols[] = array(
                'index' => (int) $col['index'],
                'title' => isset($col['title']) ? (string) $col['title'] : '',
                'kind' => $is_exam ? 'exam' : 'test',
                'max' => max(1, $max),
            );
        }
        $subjects[] = array(
            'key' => $g['subject'],
            'label' => educare_filler_subject_label($g['subject']),
            'test_count' => (int) $g['test_count'],
            'exam_index' => (int) $g['exam_index'],
            'max_test' => (int) $limits['max_test'],
            'max_exam' => (int) $limits['max_exam'],
            'ca_total_max' => (int) $limits['ca_total_max'],
            'columns' => $cols,
        );
    }

    // Map trailing extras (email / ratings / comments)
    $rating_columns = array();
    $comment_col = null;
    $email_col = null;
    for ($i = $fixed; $i < count($headers); $i++) {
        $h = $headers[$i];
        if ($h === '') {
            continue;
        }
        // Skip subject score headers
        if (preg_match('/^.+\s+\(.+\)\s*$/u', $h)) {
            continue;
        }
        if ($h === 'Parent Email') {
            $email_col = $i;
            continue;
        }
        if ($h === 'Master/Mistress Comments') {
            $comment_col = $i;
            continue;
        }
        if (stripos($h, 'Rating') === 0) {
            $group = '';
            $item = '';
            if (preg_match('/^Rating(?:\s*\(1-5\))?\s*:\s*(.*?)\s*::\s*(.+)$/u', $h, $m)) {
                $group = trim($m[1]);
                $item = trim($m[2]);
            }
            $rating_columns[] = array(
                'index' => $i,
                'header' => $h,
                'group' => $group,
                'item' => $item,
            );
        }
    }

    $name_col = 2; // default Name after Roll_No, Regi_No
    $regi_col = 1;
    $roll_col = 0;
    for ($i = 0; $i < $fixed; $i++) {
        $h = strtolower($headers[$i]);
        if ($h === 'name') {
            $name_col = $i;
        } elseif ($h === 'regi_no') {
            $regi_col = $i;
        } elseif ($h === 'roll_no') {
            $roll_col = $i;
        }
    }

    $last_row = (int) $sheet->getHighestRow();
    $students = array();
    for ($row = 2; $row <= $last_row; $row++) {
        $name = trim((string) $sheet->getCellByColumnAndRow($name_col, $row)->getValue());
        $regi = trim((string) $sheet->getCellByColumnAndRow($regi_col, $row)->getValue());
        $roll = trim((string) $sheet->getCellByColumnAndRow($roll_col, $row)->getValue());
        if ($name === '' && $regi === '') {
            continue;
        }

        // Pre-fill: keep CA/exam parts when present; use total only when exam-only.
        $totals = array();
        $scores = array();
        $ca_totals = array();
        foreach ($groups as $g) {
            $cols = $g['columns'];
            $parts = array();
            $tests_filled = false;
            $tests_sum = 0.0;
            $any_filled = false;
            for ($t = 0; $t < count($cols); $t++) {
                $tv = educare_xlsx_cell_number($sheet->getCellByColumnAndRow($cols[$t]['index'], $row));
                if ($tv === null) {
                    $parts[] = '';
                    continue;
                }
                $parts[] = (int) round($tv);
                $any_filled = true;
                if ($t < (int) $g['test_count']) {
                    $tests_filled = true;
                    $tests_sum += $tv;
                }
            }
            $exam_val = $parts[(int) $g['exam_index']];
            $exam_numeric = ($exam_val !== '');

            if ($tests_filled) {
                $scores[$g['subject']] = $parts;
                $ca_totals[$g['subject']] = array(
                    (int) round($tests_sum),
                    $exam_numeric ? (int) $exam_val : '',
                );
                if ($exam_numeric) {
                    $totals[$g['subject']] = (int) round($tests_sum + (float) $exam_val);
                } elseif ($tests_sum > 0) {
                    $totals[$g['subject']] = (int) round($tests_sum);
                }
            } elseif ($exam_numeric && !$tests_filled) {
                // Exam-only → treat as subject total for auto-split mode.
                $totals[$g['subject']] = (int) round((float) $exam_val);
            } elseif ($any_filled) {
                $scores[$g['subject']] = $parts;
            }
        }

        $ratings = array();
        foreach ($rating_columns as $rc) {
            $val = $sheet->getCellByColumnAndRow($rc['index'], $row)->getValue();
            if ($val !== null && $val !== '') {
                $ratings[(string) $rc['index']] = is_numeric($val) ? (int) $val : (string) $val;
            }
        }

        $comment = '';
        if ($comment_col !== null) {
            $comment = trim((string) $sheet->getCellByColumnAndRow($comment_col, $row)->getValue());
        }

        $students[] = array(
            'row' => $row,
            'roll_no' => $roll,
            'regi_no' => $regi,
            'name' => $name,
            'totals' => $totals,
            'scores' => $scores,
            'ca_totals' => $ca_totals,
            'ratings' => $ratings,
            'comment' => $comment,
        );
    }

    if (empty($students)) {
        return new WP_Error('educare_filler_students', __('No students found in this template.', 'educare'));
    }

    $has_ca_scores = false;
    foreach ($students as $stu) {
        if (!empty($stu['scores'])) {
            $has_ca_scores = true;
            break;
        }
    }

    return array(
        'headers' => $headers,
        'fixed_columns' => $fixed,
        'subjects' => $subjects,
        'students' => $students,
        'ratings' => $rating_columns,
        'comment_column' => $comment_col,
        'email_column' => $email_col,
        'student_count' => count($students),
        'subject_count' => count($subjects),
        'preferred_mode' => $has_ca_scores ? 'parts' : 'totals',
        'has_ca_scores' => $has_ca_scores,
        'limits' => array(
            'max_test' => (int) $limits['max_test'],
            'max_exam' => (int) $limits['max_exam'],
            'ca_total_max' => (int) $limits['ca_total_max'],
            'total_max' => (int) $limits['total_max'],
            'test_count' => (int) $limits['test_count'],
            'ca_maxes' => array_map('intval', $ca_maxes),
        ),
    );
}

/**
 * Split a CA total (e.g. out of 60) across CA1..CAn with varied, non-static values.
 *
 * Each CA is capped at $max_test. When feasible, every CA stays below the exam score
 * (exam must be higher than each CA).
 *
 * @param int    $ca_total  Sum of all CA columns.
 * @param int    $num_tests Number of CA columns (usually 3).
 * @param int    $exam      Exam score already known (0-40).
 * @param string $seed      Stable seed for repeatable variation.
 * @param int    $max_test  Max per CA column.
 * @return array<int,int>   CA values; sum equals $ca_total (after clamping to capacity).
 */
function educare_filler_split_ca_total($ca_total, $num_tests, $exam, $seed = '', $max_test = 20) {
    $num_tests = max(1, (int) $num_tests);
    $max_test = max(1, (int) $max_test);
    $exam = max(0, (int) $exam);
    $ca_total = (int) round(max(0, min($num_tests * $max_test, (float) $ca_total)));

    if ($ca_total === 0) {
        return array_fill(0, $num_tests, 0);
    }

    // Prefer CAs strictly below the exam when the numbers allow it.
    $cap = $max_test;
    if ($exam > 0 && $ca_total <= $num_tests * ($exam - 1)) {
        $cap = min($max_test, $exam - 1);
    }
    $cap = max(1, $cap);
    if ($ca_total > $num_tests * $cap) {
        $cap = $max_test;
    }

    $base = (int) floor($ca_total / $num_tests);
    $parts = array_fill(0, $num_tests, $base);
    $rem = $ca_total - ($base * $num_tests);
    $hash = crc32($seed . ':catotal');
    for ($r = 0; $r < $rem; $r++) {
        $parts[($hash + $r * 7) % $num_tests]++;
    }

    // Deterministic transfers between columns for natural-looking variation.
    $passes = 6;
    for ($p = 0; $p < $passes; $p++) {
        $h = crc32($seed . ':pass' . $p);
        $from = $h % $num_tests;
        $to = ($from + 1 + (($h >> 3) % max(1, $num_tests - 1))) % $num_tests;
        if ($from === $to) {
            continue;
        }
        $delta = 1 + (($h >> 7) % 3); // 1..3
        // Keep every CA within +/-3 of an even split so results look natural, not extreme.
        $delta = min($delta, $parts[$from] - max(0, $base - 3), min($cap, $base + 3) - $parts[$to]);
        if ($delta > 0) {
            $parts[$from] -= $delta;
            $parts[$to] += $delta;
        }
    }

    // Enforce caps and keep the sum intact.
    for ($guard = 0; $guard < 60; $guard++) {
        $changed = false;
        for ($i = 0; $i < $num_tests; $i++) {
            if ($parts[$i] > $cap) {
                $excess = $parts[$i] - $cap;
                $parts[$i] = $cap;
                for ($j = 0; $j < $num_tests && $excess > 0; $j++) {
                    if ($j === $i) {
                        continue;
                    }
                    $room = $cap - $parts[$j];
                    if ($room > 0) {
                        $move = min($room, $excess);
                        $parts[$j] += $move;
                        $excess -= $move;
                        $changed = true;
                    }
                }
            }
        }
        if (!$changed) {
            break;
        }
    }

    return array_values($parts);
}

/**
 * Preview one total split (for UI).
 *
 * @param int    $total
 * @param int    $num_tests
 * @param string $seed
 * @return array
 */
function educare_filler_preview_split($total, $num_tests = 3, $seed = '') {
    $num_tests = max(1, min(3, (int) $num_tests));
    $parts = educare_distribute_total_score($total, 20, 40, $num_tests, $seed);
    return array(
        'tests' => array_slice($parts, 0, $num_tests),
        'exam' => $parts[$num_tests],
        'total' => (int) array_sum($parts),
    );
}

/**
 * Apply wizard payload onto workbook and return path to filled file.
 *
 * Payload student shape (precedence: scores > ca_totals > totals):
 * - scores: { subjectKey: [ca1, ca2, ca3, exam] } → write as-is
 * - ca_totals: { subjectKey: [caTotal, exam] } → split caTotal into CA1..CA3, keep exam
 * - totals: { subjectKey: number } → exam-only / whole total out of 100, auto-split
 *
 * @param string $token
 * @param array  $payload
 * @return array|WP_Error
 */
function educare_filler_build_filled_xlsx($token, $payload) {
    $session = educare_filler_get_session($token);
    if (is_wp_error($session)) {
        return $session;
    }
    if (!educare_filler_load_phpexcel()) {
        return new WP_Error('educare_filler_phpexcel', __('PHPExcel is not available.', 'educare'));
    }

    try {
        $book = PHPExcel_IOFactory::load($session['path']);
    } catch (Exception $e) {
        return new WP_Error('educare_filler_read', __('Could not read the template workbook.', 'educare'));
    }

    $sheet = $book->getSheetByName('Results Template');
    if (!$sheet) {
        $sheet = $book->getSheet(0);
    }

    $highest_col = PHPExcel_Cell::columnIndexFromString($sheet->getHighestColumn());
    $headers = array();
    for ($c = 0; $c < $highest_col; $c++) {
        $headers[] = trim((string) $sheet->getCellByColumnAndRow($c, 1)->getValue());
    }
    $fixed = educare_detect_results_fixed_columns($headers);
    $groups = educare_parse_score_column_groups($headers, $fixed);
    $group_by_subject = array();
    foreach ($groups as $g) {
        $group_by_subject[$g['subject']] = $g;
    }

    $students_in = isset($payload['students']) && is_array($payload['students']) ? $payload['students'] : array();
    $cells_written = 0;
    $subjects_filled = 0;
    $subjects_from_parts = 0;
    $subjects_from_totals = 0;
    $subjects_from_ca_total = 0;

    $score_limits = function_exists('educare_score_limits_from_settings')
        ? educare_score_limits_from_settings(!empty($groups) ? (int) $groups[0]['test_count'] : 3)
        : array('max_test' => 20, 'max_exam' => 40, 'ca_total_max' => 60, 'ca_maxes' => array());
    $max_test = max(1, (int) $score_limits['max_test']);
    $max_exam = max(1, (int) $score_limits['max_exam']);
    $ca_maxes = isset($score_limits['ca_maxes']) && is_array($score_limits['ca_maxes'])
        ? $score_limits['ca_maxes']
        : array();

    foreach ($students_in as $stu) {
        $row = isset($stu['row']) ? (int) $stu['row'] : 0;
        if ($row < 2) {
            continue;
        }

        $regi = trim((string) $sheet->getCellByColumnAndRow(1, $row)->getValue());
        $totals = isset($stu['totals']) && is_array($stu['totals']) ? $stu['totals'] : array();
        $scores = isset($stu['scores']) && is_array($stu['scores']) ? $stu['scores'] : array();
        $ca_totals_in = isset($stu['ca_totals']) && is_array($stu['ca_totals']) ? $stu['ca_totals'] : array();

        $subjects_touched = array();

        // 1) Explicit CA + exam parts (when teacher already has them)
        foreach ($scores as $subject => $parts) {
            if (!isset($group_by_subject[$subject]) || !is_array($parts)) {
                continue;
            }
            $g = $group_by_subject[$subject];
            $wrote_any = false;
            $test_i = 0;
            foreach ($g['columns'] as $ci => $col) {
                $is_exam = ($ci === (int) $g['exam_index']);
                if ($is_exam) {
                    $max = $max_exam;
                } elseif (isset($ca_maxes[$test_i])) {
                    $max = max(1, (int) $ca_maxes[$test_i]);
                    $test_i++;
                } else {
                    $max = $max_test;
                    $test_i++;
                }
                if (!array_key_exists($ci, $parts)) {
                    continue;
                }
                $raw = $parts[$ci];
                if ($raw === '' || $raw === null || !is_numeric($raw)) {
                    continue;
                }
                $val = (int) round((float) $raw);
                if ($val < 0) {
                    $val = 0;
                }
                if ($val > $max) {
                    $val = $max;
                }
                $sheet->setCellValueByColumnAndRow($col['index'], $row, $val);
                $cells_written++;
                $wrote_any = true;
            }
            if ($wrote_any) {
                $subjects_touched[$subject] = true;
                $subjects_filled++;
                $subjects_from_parts++;
            }
        }

        // 2) CA total + exam → split CA total across CA1..CAn, keep exam as entered
        foreach ($ca_totals_in as $subject => $pair) {
            if (isset($subjects_touched[$subject]) || !isset($group_by_subject[$subject]) || !is_array($pair)) {
                continue;
            }
            $ca_raw = isset($pair[0]) ? $pair[0] : '';
            $exam_raw = isset($pair[1]) ? $pair[1] : '';
            $has_ca = ($ca_raw !== '' && $ca_raw !== null && is_numeric($ca_raw));
            $has_exam = ($exam_raw !== '' && $exam_raw !== null && is_numeric($exam_raw));
            if (!$has_ca && !$has_exam) {
                continue;
            }

            $g = $group_by_subject[$subject];
            $test_count = (int) $g['test_count'];
            $exam_col = $g['columns'][$g['exam_index']]['index'];
            $exam_val = $has_exam ? max(0, min($max_exam, (int) round((float) $exam_raw))) : null;
            $ca_cap = isset($score_limits['ca_total_max'])
                ? (int) $score_limits['ca_total_max']
                : ($test_count * $max_test);

            if ($has_ca) {
                $ca_total = (int) round((float) $ca_raw);
                $ca_total = max(0, min($ca_cap, $ca_total));
                $seed = $regi . '|' . $subject . '|' . $row . '|ca';
                $ca_parts = educare_filler_split_ca_total($ca_total, $test_count, $exam_val === null ? 0 : $exam_val, $seed, $max_test);
                for ($t = 0; $t < $test_count; $t++) {
                    $sheet->setCellValueByColumnAndRow($g['columns'][$t]['index'], $row, $ca_parts[$t]);
                    $cells_written++;
                }
            }
            if ($has_exam) {
                $sheet->setCellValueByColumnAndRow($exam_col, $row, $exam_val);
                $cells_written++;
            }

            $subjects_touched[$subject] = true;
            $subjects_filled++;
            $subjects_from_ca_total++;
        }

        // 3) Totals → auto-split (skip subjects already written)
        foreach ($totals as $subject => $total) {
            if (isset($subjects_touched[$subject])) {
                continue;
            }
            if ($total === '' || $total === null) {
                continue;
            }
            if (!is_numeric($total)) {
                continue;
            }
            $total = (int) round($total);
            $total_max = isset($score_limits['total_max']) ? max(1, (int) $score_limits['total_max']) : 100;
            if ($total < 0 || $total > $total_max) {
                continue;
            }
            if (!isset($group_by_subject[$subject])) {
                continue;
            }
            $g = $group_by_subject[$subject];
            $test_count = (int) $g['test_count'];
            $seed = $regi . '|' . $subject . '|' . $row;
            $parts = educare_distribute_total_score($total, $max_test, $max_exam, $test_count, $seed);
            for ($t = 0; $t < $test_count; $t++) {
                $sheet->setCellValueByColumnAndRow($g['columns'][$t]['index'], $row, $parts[$t]);
                $cells_written++;
            }
            $sheet->setCellValueByColumnAndRow($g['columns'][$g['exam_index']]['index'], $row, $parts[$test_count]);
            $cells_written++;
            $subjects_filled++;
            $subjects_from_totals++;
        }

        if (isset($stu['ratings']) && is_array($stu['ratings'])) {
            foreach ($stu['ratings'] as $col_index => $val) {
                $col_index = (int) $col_index;
                if ($col_index < 0) {
                    continue;
                }
                if ($val === '' || $val === null) {
                    continue;
                }
                if (is_numeric($val)) {
                    $sheet->setCellValueByColumnAndRow($col_index, $row, (int) $val);
                } else {
                    $sheet->setCellValueByColumnAndRow($col_index, $row, sanitize_text_field((string) $val));
                }
                $cells_written++;
            }
        }

        if (array_key_exists('comment', $stu)) {
            $comment_col = null;
            for ($i = 0; $i < count($headers); $i++) {
                if ($headers[$i] === 'Master/Mistress Comments') {
                    $comment_col = $i;
                    break;
                }
            }
            if ($comment_col !== null) {
                $comment = sanitize_text_field((string) $stu['comment']);
                if ($comment !== '') {
                    $sheet->setCellValueByColumnAndRow($comment_col, $row, $comment);
                    $cells_written++;
                }
            }
        }
    }

    $dir = educare_filler_temp_dir();
    if (is_wp_error($dir)) {
        return $dir;
    }
    $out = $dir . '/filled-' . get_current_user_id() . '-' . time() . '-' . wp_generate_password(6, false, false) . '.xlsx';

    try {
        $writer = PHPExcel_IOFactory::createWriter($book, 'Excel2007');
        $writer->setPreCalculateFormulas(false);
        $error_level = error_reporting();
        error_reporting($error_level & ~E_NOTICE & ~E_WARNING);
        ob_start();
        $writer->save($out);
        ob_end_clean();
        error_reporting($error_level);
    } catch (Exception $e) {
        return new WP_Error('educare_filler_write', __('Could not write the filled workbook.', 'educare'));
    }

    if (!is_readable($out) || filesize($out) < 100) {
        return new WP_Error('educare_filler_write', __('Filled workbook was not created correctly.', 'educare'));
    }

    return array(
        'path' => $out,
        'cells_written' => $cells_written,
        'subjects_filled' => $subjects_filled,
        'subjects_from_parts' => $subjects_from_parts,
        'subjects_from_totals' => $subjects_from_totals,
        'subjects_from_ca_total' => $subjects_from_ca_total,
        'filename' => 'educare-results-filled-' . date('Y-m-d') . '.xlsx',
    );
}

/**
 * Build a lookup of schema rating columns keyed by normalized "group|item".
 *
 * @return array<string,array>
 */
function educare_filler_rating_schema_map() {
    $map = array();
    if (!function_exists('educare_result_transfer_extra_columns')) {
        return $map;
    }
    foreach (educare_result_transfer_extra_columns() as $col) {
        if (empty($col['kind']) || $col['kind'] !== 'rating') {
            continue;
        }
        $group = isset($col['group_title']) ? $col['group_title'] : (isset($col['group_key']) ? $col['group_key'] : '');
        $item = isset($col['item_label']) ? $col['item_label'] : (isset($col['item_key']) ? $col['item_key'] : '');
        $keys = array();
        if (function_exists('educare_normalize_ratings_group_for_match')) {
            $keys[] = educare_normalize_ratings_group_for_match($group) . '|' . strtolower(trim((string) $item));
            if (!empty($col['group_key'])) {
                $keys[] = educare_normalize_ratings_group_for_match($col['group_key']) . '|' . strtolower(trim((string) $item));
            }
            if (!empty($col['item_key'])) {
                $keys[] = educare_normalize_ratings_group_for_match($group) . '|' . strtolower(trim((string) $col['item_key']));
            }
        } else {
            $keys[] = strtolower(trim((string) $group)) . '|' . strtolower(trim((string) $item));
        }
        foreach ($keys as $k) {
            if ($k !== '|') {
                $map[$k] = $col;
            }
        }
    }
    return $map;
}

/**
 * Extract ratings + Master/Mistress comment from one previous result row.
 *
 * @param object|null $result
 * @param array       $rating_columns Template rating columns [{index,group,item}].
 * @return array{ratings:array,comment:string}
 */
function educare_filler_skills_from_result($result, $rating_columns) {
    $out = array('ratings' => array(), 'comment' => '');
    if (!$result) {
        return $out;
    }

    $others_raw = isset($result->Others) ? $result->Others : '';
    $others = function_exists('educare_result_transfer_decode_assoc')
        ? educare_result_transfer_decode_assoc($others_raw)
        : array();
    if (isset($others['remarks']['master_mistress']['comments']) && is_scalar($others['remarks']['master_mistress']['comments'])) {
        $out['comment'] = trim((string) $others['remarks']['master_mistress']['comments']);
    }

    $others_obj = (is_string($others_raw) && $others_raw !== '') ? json_decode($others_raw) : null;
    if (!$others_obj || empty($rating_columns) || !is_array($rating_columns)) {
        return $out;
    }

    $schema_map = educare_filler_rating_schema_map();
    foreach ($rating_columns as $rc) {
        if (!is_array($rc) || !isset($rc['index'])) {
            continue;
        }
        $group = isset($rc['group']) ? (string) $rc['group'] : '';
        $item = isset($rc['item']) ? (string) $rc['item'] : '';
        if ($group === '' && $item === '') {
            continue;
        }

        $val = '';
        $lookup = (function_exists('educare_normalize_ratings_group_for_match')
            ? educare_normalize_ratings_group_for_match($group)
            : strtolower(trim($group))) . '|' . strtolower(trim($item));

        if (isset($schema_map[$lookup]) && function_exists('educare_skill_rattings_stored_value')) {
            $col = $schema_map[$lookup];
            $val = educare_skill_rattings_stored_value(
                $others_obj,
                $col['group_key'],
                $col['item_key'],
                isset($col['item_label']) ? $col['item_label'] : $item
            );
        } elseif (function_exists('educare_skill_rattings_stored_value')) {
            $val = educare_skill_rattings_stored_value($others_obj, $group, $item, $item);
        }

        if ($val === '' || $val === null) {
            continue;
        }
        $out['ratings'][(string) $rc['index']] = is_numeric($val) ? (int) $val : (string) $val;
    }

    return $out;
}

/**
 * Prefill students' ratings and comments from a previous Class / Exam / Year.
 *
 * Matching order: Regi_No → Roll_No → Name (same as Result Export).
 *
 * @param array  $students       Students from the parsed template.
 * @param array  $rating_columns Rating column meta from the template.
 * @param string $class
 * @param string $exam
 * @param string $year
 * @param bool   $replace        When false, only fill empty ratings/comments.
 * @return array{students:array,matched:int,with_ratings:int,with_comments:int,source_count:int}
 */
function educare_filler_apply_previous_skills($students, $rating_columns, $class, $exam, $year, $replace = true) {
    $stats = array(
        'students' => $students,
        'matched' => 0,
        'with_ratings' => 0,
        'with_comments' => 0,
        'source_count' => 0,
    );

    $class = trim((string) $class);
    $exam = trim((string) $exam);
    $year = trim((string) $year);
    if ($class === '' || $exam === '' || !is_array($students) || !function_exists('educare_result_transfer_index_results')) {
        return $stats;
    }

    $index = educare_result_transfer_index_results($class, $exam, $year);
    $seen_ids = array();
    foreach (array('regi', 'roll', 'name') as $bucket) {
        if (empty($index[$bucket]) || !is_array($index[$bucket])) {
            continue;
        }
        foreach ($index[$bucket] as $row) {
            if (is_object($row) && isset($row->id)) {
                $seen_ids[(string) $row->id] = true;
            }
        }
    }
    $stats['source_count'] = count($seen_ids);

    foreach ($students as $i => $stu) {
        if (!is_array($stu)) {
            continue;
        }
        $roll = isset($stu['roll_no']) ? (string) $stu['roll_no'] : '';
        $regi = isset($stu['regi_no']) ? (string) $stu['regi_no'] : '';
        $name = isset($stu['name']) ? (string) $stu['name'] : '';
        $result = educare_result_transfer_match_indexed($index, $roll, $regi, $name);
        if (!$result) {
            continue;
        }
        $stats['matched']++;
        $skills = educare_filler_skills_from_result($result, $rating_columns);

        if (!isset($students[$i]['ratings']) || !is_array($students[$i]['ratings'])) {
            $students[$i]['ratings'] = array();
        }
        $wrote_rating = false;
        foreach ($skills['ratings'] as $col => $val) {
            if (!$replace && isset($students[$i]['ratings'][$col]) && $students[$i]['ratings'][$col] !== '' && $students[$i]['ratings'][$col] !== null) {
                continue;
            }
            $students[$i]['ratings'][$col] = $val;
            $wrote_rating = true;
        }
        if ($wrote_rating) {
            $stats['with_ratings']++;
        }

        $comment = isset($skills['comment']) ? $skills['comment'] : '';
        if ($comment !== '') {
            $existing = isset($students[$i]['comment']) ? trim((string) $students[$i]['comment']) : '';
            if ($replace || $existing === '') {
                $students[$i]['comment'] = $comment;
                $stats['with_comments']++;
            }
        }
    }

    $stats['students'] = $students;
    return $stats;
}

/**
 * Capability gate for AJAX.
 */
function educare_filler_ajax_guard() {
    if (!educare_filler_user_can()) {
        wp_send_json_error(array('message' => __('Permission denied.', 'educare')), 403);
    }
    check_ajax_referer('educare_results_filler', 'nonce');
}

/**
 * AJAX: parse uploaded template.
 */
function educare_filler_ajax_parse_template() {
    educare_filler_ajax_guard();

    if (empty($_FILES['template_file']) || !isset($_FILES['template_file']['error']) || $_FILES['template_file']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(array('message' => __('Please upload a Results Template .xlsx file.', 'educare')));
    }

    $file = $_FILES['template_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'xlsx' && $ext !== 'xls') {
        wp_send_json_error(array('message' => __('Only Excel (.xlsx) templates are supported.', 'educare')));
    }

    $dir = educare_filler_temp_dir();
    if (is_wp_error($dir)) {
        wp_send_json_error(array('message' => $dir->get_error_message()));
    }

    $dest = $dir . '/tpl-' . get_current_user_id() . '-' . time() . '-' . wp_generate_password(6, false, false) . '.xlsx';
    if (!@move_uploaded_file($file['tmp_name'], $dest)) {
        wp_send_json_error(array('message' => __('Could not store the uploaded file.', 'educare')));
    }

    $parsed = educare_filler_parse_workbook($dest);
    if (is_wp_error($parsed)) {
        @unlink($dest);
        wp_send_json_error(array('message' => $parsed->get_error_message()));
    }

    $token = educare_filler_store_session($dest, sanitize_file_name($file['name']));
    if (is_wp_error($token)) {
        @unlink($dest);
        wp_send_json_error(array('message' => $token->get_error_message()));
    }

    $parsed['session'] = $token;
    $parsed['source'] = sanitize_file_name($file['name']);
    wp_send_json_success($parsed);
}
add_action('wp_ajax_educare_filler_parse_template', 'educare_filler_ajax_parse_template');

/**
 * AJAX: create template from Class / Exam / Year.
 */
function educare_filler_ajax_create_template() {
    educare_filler_ajax_guard();

    $class = isset($_POST['class']) ? sanitize_text_field(wp_unslash($_POST['class'])) : '';
    $exam = isset($_POST['exam']) ? sanitize_text_field(wp_unslash($_POST['exam'])) : '';
    $year = isset($_POST['year']) ? sanitize_text_field(wp_unslash($_POST['year'])) : '';

    if ($class === '') {
        wp_send_json_error(array('message' => __('Please select a class.', 'educare')));
    }

    $dir = educare_filler_temp_dir();
    if (is_wp_error($dir)) {
        wp_send_json_error(array('message' => $dir->get_error_message()));
    }

    $dest = $dir . '/gen-' . get_current_user_id() . '-' . time() . '-' . wp_generate_password(6, false, false) . '.xlsx';
    $result = educare_export_results_template($class, $exam, $year, 'xlsx', $dest);
    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
    }
    if (!is_string($result) || !is_readable($result)) {
        wp_send_json_error(array('message' => __('Could not generate the results template. Try Result Export, then upload the file here.', 'educare')));
    }

    $parsed = educare_filler_parse_workbook($result);
    if (is_wp_error($parsed)) {
        @unlink($result);
        wp_send_json_error(array('message' => $parsed->get_error_message()));
    }

    $label = $class . ($exam ? '-' . $exam : '') . ($year ? '-' . $year : '');
    $token = educare_filler_store_session($result, $label);
    if (is_wp_error($token)) {
        @unlink($result);
        wp_send_json_error(array('message' => $token->get_error_message()));
    }

    $parsed['session'] = $token;
    $parsed['source'] = $label;

    // Optional: copy ratings + comments from a previous Class / Exam / Year.
    $copy_class = isset($_POST['copy_class']) ? sanitize_text_field(wp_unslash($_POST['copy_class'])) : '';
    $copy_exam = isset($_POST['copy_exam']) ? sanitize_text_field(wp_unslash($_POST['copy_exam'])) : '';
    $copy_year = isset($_POST['copy_year']) ? sanitize_text_field(wp_unslash($_POST['copy_year'])) : '';
    if ($copy_class !== '' && $copy_exam !== '') {
        $applied = educare_filler_apply_previous_skills(
            $parsed['students'],
            isset($parsed['ratings']) ? $parsed['ratings'] : array(),
            $copy_class,
            $copy_exam,
            $copy_year,
            true
        );
        $parsed['students'] = $applied['students'];
        $parsed['skills_from'] = array(
            'class' => $copy_class,
            'exam' => $copy_exam,
            'year' => $copy_year,
            'matched' => $applied['matched'],
            'with_ratings' => $applied['with_ratings'],
            'with_comments' => $applied['with_comments'],
            'source_count' => $applied['source_count'],
        );
    }

    wp_send_json_success($parsed);
}
add_action('wp_ajax_educare_filler_create_template', 'educare_filler_ajax_create_template');

/**
 * AJAX: load previous ratings/comments into the current student list.
 */
function educare_filler_ajax_load_previous_skills() {
    educare_filler_ajax_guard();

    $class = isset($_POST['class']) ? sanitize_text_field(wp_unslash($_POST['class'])) : '';
    $exam = isset($_POST['exam']) ? sanitize_text_field(wp_unslash($_POST['exam'])) : '';
    $year = isset($_POST['year']) ? sanitize_text_field(wp_unslash($_POST['year'])) : '';
    $replace = !isset($_POST['replace']) || $_POST['replace'] === '1' || $_POST['replace'] === 'true';

    if ($class === '' || $exam === '') {
        wp_send_json_error(array('message' => __('Select the previous Class and Exam to copy skills from.', 'educare')));
    }

    $students_raw = isset($_POST['students']) ? wp_unslash($_POST['students']) : '';
    $ratings_raw = isset($_POST['ratings']) ? wp_unslash($_POST['ratings']) : '';
    $students = json_decode($students_raw, true);
    $rating_columns = json_decode($ratings_raw, true);
    if (!is_array($students) || empty($students)) {
        wp_send_json_error(array('message' => __('No students in the current template.', 'educare')));
    }
    if (!is_array($rating_columns)) {
        $rating_columns = array();
    }

    // Only identity + current skills are needed for matching/merge.
    $slim = array();
    foreach ($students as $stu) {
        if (!is_array($stu)) {
            continue;
        }
        $slim[] = array(
            'roll_no' => isset($stu['roll_no']) ? (string) $stu['roll_no'] : '',
            'regi_no' => isset($stu['regi_no']) ? (string) $stu['regi_no'] : '',
            'name' => isset($stu['name']) ? (string) $stu['name'] : '',
            'ratings' => (isset($stu['ratings']) && is_array($stu['ratings'])) ? $stu['ratings'] : array(),
            'comment' => isset($stu['comment']) ? (string) $stu['comment'] : '',
        );
    }

    $applied = educare_filler_apply_previous_skills($slim, $rating_columns, $class, $exam, $year, $replace);
    if ($applied['source_count'] === 0) {
        wp_send_json_error(array(
            'message' => sprintf(
                /* translators: 1: class, 2: exam, 3: year */
                __('No previous results found for %1$s · %2$s · %3$s.', 'educare'),
                $class,
                $exam,
                $year !== '' ? $year : __('any year', 'educare')
            ),
        ));
    }

    wp_send_json_success(array(
        'students' => $applied['students'],
        'matched' => $applied['matched'],
        'with_ratings' => $applied['with_ratings'],
        'with_comments' => $applied['with_comments'],
        'source_count' => $applied['source_count'],
        'class' => $class,
        'exam' => $exam,
        'year' => $year,
    ));
}
add_action('wp_ajax_educare_filler_load_previous_skills', 'educare_filler_ajax_load_previous_skills');

/**
 * AJAX: preview a split for one total.
 */
function educare_filler_ajax_preview_split() {
    educare_filler_ajax_guard();
    $total = isset($_POST['total']) ? (int) $_POST['total'] : 0;
    $num_tests = isset($_POST['num_tests']) ? (int) $_POST['num_tests'] : 3;
    $seed = isset($_POST['seed']) ? sanitize_text_field(wp_unslash($_POST['seed'])) : 'preview';
    wp_send_json_success(educare_filler_preview_split($total, $num_tests, $seed));
}
add_action('wp_ajax_educare_filler_preview_split', 'educare_filler_ajax_preview_split');

/**
 * AJAX: build filled XLSX and return download URL via nonce ticket.
 */
function educare_filler_ajax_build_xlsx() {
    educare_filler_ajax_guard();

    $token = isset($_POST['session']) ? sanitize_text_field(wp_unslash($_POST['session'])) : '';
    $raw = isset($_POST['payload']) ? wp_unslash($_POST['payload']) : '';
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        wp_send_json_error(array('message' => __('Invalid payload.', 'educare')));
    }

    $built = educare_filler_build_filled_xlsx($token, $payload);
    if (is_wp_error($built)) {
        wp_send_json_error(array('message' => $built->get_error_message()));
    }

    $dl_token = wp_generate_password(16, false, false);
    set_transient(
        'educare_filler_dl_' . $dl_token,
        array(
            'path' => $built['path'],
            'filename' => $built['filename'],
            'user' => get_current_user_id(),
        ),
        HOUR_IN_SECONDS
    );

    wp_send_json_success(array(
        'download_token' => $dl_token,
        'filename' => $built['filename'],
        'cells_written' => $built['cells_written'],
        'subjects_filled' => $built['subjects_filled'],
        'subjects_from_parts' => isset($built['subjects_from_parts']) ? $built['subjects_from_parts'] : 0,
        'subjects_from_totals' => isset($built['subjects_from_totals']) ? $built['subjects_from_totals'] : 0,
        'subjects_from_ca_total' => isset($built['subjects_from_ca_total']) ? $built['subjects_from_ca_total'] : 0,
        'download_url' => add_query_arg(
            array(
                'action' => 'educare_filler_download',
                'token' => $dl_token,
                'nonce' => wp_create_nonce('educare_results_filler_dl'),
            ),
            admin_url('admin-ajax.php')
        ),
    ));
}
add_action('wp_ajax_educare_filler_build_xlsx', 'educare_filler_ajax_build_xlsx');

/**
 * Stream filled XLSX download.
 */
function educare_filler_ajax_download() {
    if (!educare_filler_user_can()) {
        wp_die(esc_html__('Permission denied.', 'educare'));
    }
    check_ajax_referer('educare_results_filler_dl', 'nonce');

    $token = isset($_GET['token']) ? preg_replace('/[^a-zA-Z0-9]/', '', wp_unslash($_GET['token'])) : '';
    $data = get_transient('educare_filler_dl_' . $token);
    if (!is_array($data) || empty($data['path']) || !is_readable($data['path'])) {
        wp_die(esc_html__('Download expired. Please build the file again.', 'educare'));
    }
    if ((int) $data['user'] !== get_current_user_id() && !current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'educare'));
    }

    $filename = !empty($data['filename']) ? $data['filename'] : 'educare-results-filled.xlsx';
    $path = $data['path'];
    $bytes = file_get_contents($path);
    if ($bytes === false || $bytes === '') {
        wp_die(esc_html__('Could not read the filled file.', 'educare'));
    }

    // XLSX is a ZIP. Strip any accidental UTF-8 BOM / whitespace so Excel + Result Import
    // still recognize the file (other plugins sometimes leak output into admin-ajax).
    $pk = strpos($bytes, "PK\x03\x04");
    if ($pk === false) {
        $pk = strpos($bytes, 'PK');
    }
    if ($pk !== false && $pk > 0) {
        $bytes = substr($bytes, $pk);
    }
    if (strpos($bytes, 'PK') !== 0) {
        wp_die(esc_html__('The filled file is corrupted. Please build it again.', 'educare'));
    }

    // Discard any buffered HTML/BOM before sending binary.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (function_exists('nocache_headers')) {
        nocache_headers();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Transfer-Encoding: binary');
    header('Content-Disposition: attachment; filename="' . str_replace(array('"', "\r", "\n"), '', $filename) . '"');
    header('Content-Length: ' . strlen($bytes));
    header('X-Content-Type-Options: nosniff');

    echo $bytes;
    exit;
}
add_action('wp_ajax_educare_filler_download', 'educare_filler_ajax_download');
