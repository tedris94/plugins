<?php
/**
 * Results Filler — AI OCR (Gemini free tier) endpoints.
 *
 * The API key is stored server-side only and is never sent to the browser.
 * The browser queue (assets/js/results-filler-ocr.js) calls these actions one image at a time
 * and falls back to in-browser Tesseract.js when Gemini is unavailable or rate-limited.
 *
 * @package Educare
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Default Gemini model (free-tier Flash-Lite). Editable in the wizard settings. */
function educare_filler_ocr_default_model() {
    return 'gemini-3.5-flash-lite';
}

/**
 * Read OCR settings. The key itself is only returned when $with_key is true (server use).
 *
 * @param bool $with_key
 * @return array
 */
function educare_filler_ocr_get_settings($with_key = false) {
    $opt = get_option('educare_filler_ocr', array());
    if (!is_array($opt)) {
        $opt = array();
    }
    $key = (string) get_option('educare_filler_ocr_key', '');
    $model = !empty($opt['model']) ? (string) $opt['model'] : educare_filler_ocr_default_model();

    $out = array(
        'enabled' => !empty($opt['enabled']),
        'model' => $model,
        'key_set' => $key !== '',
        'key_hint' => $key !== '' ? '••••' . substr($key, -4) : '',
    );
    if ($with_key) {
        $out['key'] = $key;
    }
    return $out;
}

/**
 * Convert Arabic-Indic / Persian digits and decimal separators to ASCII.
 *
 * @param string $text
 * @return string
 */
function educare_filler_ocr_ascii_digits($text) {
    $map = array(
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '،' => '.', ',' => '.',
    );
    return strtr((string) $text, $map);
}

/**
 * Parse a cell into a number, or null when it is blank / not numeric (e.g. "ABS", "-", "غ").
 *
 * @param mixed $value
 * @return float|int|null
 */
function educare_filler_ocr_parse_number($value) {
    if ($value === null || is_bool($value)) {
        return null;
    }
    if (is_int($value) || is_float($value)) {
        return $value;
    }
    $text = trim(educare_filler_ocr_ascii_digits((string) $value));
    if ($text === '') {
        return null;
    }
    // Allow a trailing "/100" style denominator by ignoring it, e.g. "78/100".
    if (preg_match('/^(-?\d+(?:\.\d+)?)\s*\/\s*\d+$/', $text, $m)) {
        $text = $m[1];
    }
    if (!preg_match('/^-?\d+(?:\.\d+)?$/', $text)) {
        return null;
    }
    $num = (float) $text;
    if ($num < 0) {
        return null;
    }
    $num = round($num, 2);
    return ($num == (int) $num) ? (int) $num : $num;
}

/**
 * Parse the retry delay Gemini reports (header or error details, e.g. "26s").
 *
 * @param array|WP_Error $response
 * @param array|null $json
 * @return int Seconds (0 when unknown).
 */
function educare_filler_ocr_retry_after($response, $json) {
    $header = wp_remote_retrieve_header($response, 'retry-after');
    if ($header !== '' && is_numeric($header)) {
        return (int) ceil((float) $header);
    }
    if (is_array($json) && !empty($json['error']['details']) && is_array($json['error']['details'])) {
        foreach ($json['error']['details'] as $detail) {
            if (is_array($detail) && !empty($detail['retryDelay']) && preg_match('/([\d.]+)s/', (string) $detail['retryDelay'], $m)) {
                return (int) ceil((float) $m[1]);
            }
        }
    }
    return 0;
}

/**
 * Low-level Gemini generateContent call.
 *
 * @param string $key
 * @param string $model
 * @param array  $body
 * @return array|WP_Error  array('json' => array) on success, WP_Error with data['code'|'retry_after'] on failure.
 */
function educare_filler_gemini_request($key, $model, $body) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $response = wp_remote_post(
        $url,
        array(
            'timeout' => 90,
            'headers' => array(
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $key,
            ),
            'body' => wp_json_encode($body),
        )
    );

    if (is_wp_error($response)) {
        return new WP_Error('educare_ocr', $response->get_error_message(), array('code' => 'api_error', 'retry_after' => 0));
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $json = json_decode(wp_remote_retrieve_body($response), true);

    if ($status >= 200 && $status < 300 && is_array($json)) {
        return array('json' => $json);
    }

    $message = (is_array($json) && !empty($json['error']['message'])) ? (string) $json['error']['message'] : sprintf('HTTP %d', $status);

    if ($status === 429) {
        // Daily quota exhaustion should not be retried in the same session.
        $is_daily = (stripos($message, 'PerDay') !== false) || (stripos($message, 'per day') !== false) || (stripos($message, 'daily') !== false);
        return new WP_Error(
            'educare_ocr',
            $message,
            array('code' => $is_daily ? 'quota' : 'rate_limited', 'retry_after' => educare_filler_ocr_retry_after($response, $json))
        );
    }
    if ($status === 401 || $status === 403 || ($status === 400 && stripos($message, 'API key') !== false)) {
        return new WP_Error('educare_ocr', $message, array('code' => 'bad_key', 'retry_after' => 0));
    }
    if ($status === 400 && stripos($message, 'model') !== false) {
        return new WP_Error('educare_ocr', $message, array('code' => 'bad_model', 'retry_after' => 0));
    }
    return new WP_Error('educare_ocr', $message, array('code' => 'api_error', 'retry_after' => 0));
}

/**
 * Prompt used to read a score table.
 *
 * @param array $hints subjects[], students[], mode
 * @return string
 */
function educare_filler_ocr_prompt($hints) {
    $subjects = !empty($hints['subjects']) ? implode(' | ', $hints['subjects']) : '';
    $students = !empty($hints['students']) ? implode(' | ', $hints['students']) : '';
    $mode = !empty($hints['mode']) ? (string) $hints['mode'] : 'totals';
    if (!in_array($mode, array('totals', 'ca_total', 'parts'), true)) {
        $mode = 'totals';
    }

    $limits = function_exists('educare_score_limits_from_settings')
        ? educare_score_limits_from_settings(3)
        : array('max_test' => 20, 'max_exam' => 40, 'ca_total_max' => 60, 'total_max' => 100);
    if (!empty($hints['limits']) && is_array($hints['limits'])) {
        foreach (array('max_test', 'max_exam', 'ca_total_max', 'total_max') as $lk) {
            if (isset($hints['limits'][$lk]) && is_numeric($hints['limits'][$lk])) {
                $limits[$lk] = (int) $hints['limits'][$lk];
            }
        }
    }
    $max_test = (int) $limits['max_test'];
    $max_exam = (int) $limits['max_exam'];
    $ca_total_max = (int) $limits['ca_total_max'];
    $total_max = (int) $limits['total_max'];
    $test_count = !empty($limits['test_count']) ? (int) $limits['test_count'] : 3;
    $test_count = max(1, min(3, $test_count));

    $mode_labels = array(
        'totals' => 'Exam only — one total out of ' . $total_max . ' per subject',
        'ca_total' => 'Exam + CA total — CA/Test (max ' . $ca_total_max . ') and Exam (max ' . $max_exam . ') per subject',
        'parts' => 'Exam + CA1–CA' . $test_count . ' — each CA (max ' . $max_test . ') and Exam (max ' . $max_exam . ') per subject',
    );

    $prompt = "You are reading a photographed school score sheet (handwritten or printed, Arabic and/or English).\n"
        . "ACTIVE ENTRY MODE: {$mode_labels[$mode]} (mode key: {$mode}).\n"
        . "Transcribe the table into JSON that matches this mode so scores drop straight into the same grid a teacher would fill by hand.\n"
        . "Common rules:\n"
        . "- 'columns' = score columns only (never serial/roll, never the name column), left-to-right as in the image.\n"
        . "- Subject labels may be vertical/rotated — still use them as headers.\n"
        . "- Each row: 'number' (serial/roll digits or empty), 'name' (as written), 'values' aligned 1:1 with 'columns'.\n"
        . "- Convert Arabic-Indic digits to Latin (٧٥ -> 75). No invented decimals.\n"
        . "- Blank/unreadable/absent cells → empty string. Never invent a score.\n"
        . "- Ignore titles, averages, signatures, stamps. Include every visible student row.\n"
        . "- Put uncertainties in 'notes'.\n";

    if ($mode === 'totals') {
        $prompt .= "Mode 'totals' output rules:\n"
            . "- Exactly ONE score column per subject: the overall mark out of {$total_max}.\n"
            . "- Header = subject name only (or 'Total — Subject').\n"
            . "- If the sheet shows separate الاختبار/CA and الامتحان/Exam blocks for the same subjects, ADD them per student into one total (CA + Exam) for that subject. Do not output two columns for the same subject.\n"
            . "- If the sheet already has a single total column per subject, copy it as-is.\n";
    } elseif ($mode === 'ca_total') {
        $prompt .= "Mode 'ca_total' output rules:\n"
            . "- TWO score columns per subject: CA/Test total (max {$ca_total_max}) and Exam (max {$max_exam}).\n"
            . "- Arabic sheets often have side-by-side banners الاختبار (CA/Test) and الامتحان (Exam) with the SAME subjects under both. Output BOTH blocks — never drop one.\n"
            . "- Prefix every header with its section, e.g. 'الاختبار — القرآن' and 'الامتحان — القرآن', or 'CA — Maths' and 'Exam — Maths'. Never bare subject names when the section is known.\n"
            . "- Do not merge CA and Exam into one number.\n";
    } else {
        $ca_list = array();
        for ($i = 1; $i <= $test_count; $i++) {
            $ca_list[] = 'CA' . $i . ' (max ' . $max_test . ')';
        }
        $prompt .= "Mode 'parts' output rules:\n"
            . "- Per subject output these columns in order when present: " . implode(', ', $ca_list) . ", then Exam (max {$max_exam}).\n"
            . "- Prefix headers clearly, e.g. 'CA1 — Subject', 'CA2 — Subject', 'Exam — Subject', or Arabic equivalents (الاختبار الأول, الثاني, الثالث, الامتحان).\n"
            . "- If the sheet only has a combined CA/Test total (not split CA1–CA{$test_count}), leave individual CA columns empty and still read Exam; note that in 'notes'. Do not invent CA splits.\n"
            . "- Do not merge columns.\n";
    }

    if ($subjects !== '') {
        $prompt .= 'Expected subjects: ' . $subjects . "\n";
    }
    if ($students !== '') {
        $prompt .= 'Expected students (spelling hint only): ' . $students . "\n";
    }
    return $prompt;
}

/** Gemini structured-output schema for score tables. */
function educare_filler_ocr_schema() {
    return array(
        'type' => 'OBJECT',
        'properties' => array(
            'columns' => array(
                'type' => 'ARRAY',
                'items' => array('type' => 'STRING'),
            ),
            'rows' => array(
                'type' => 'ARRAY',
                'items' => array(
                    'type' => 'OBJECT',
                    'properties' => array(
                        'number' => array('type' => 'STRING'),
                        'name' => array('type' => 'STRING'),
                        'values' => array(
                            'type' => 'ARRAY',
                            'items' => array('type' => 'STRING'),
                        ),
                    ),
                    'required' => array('name', 'values'),
                ),
            ),
            'notes' => array('type' => 'STRING'),
        ),
        'required' => array('columns', 'rows'),
    );
}

/**
 * Normalize the model's JSON into the shape the browser expects.
 *
 * @param array $data Decoded model JSON.
 * @return array{columns:array,rows:array,notes:string}
 */
function educare_filler_ocr_normalize_result($data) {
    $columns = array();
    if (!empty($data['columns']) && is_array($data['columns'])) {
        foreach ($data['columns'] as $col) {
            $columns[] = trim(wp_strip_all_tags((string) $col));
        }
    }

    $rows = array();
    if (!empty($data['rows']) && is_array($data['rows'])) {
        foreach ($data['rows'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim(wp_strip_all_tags(isset($row['name']) ? (string) $row['name'] : ''));
            $number_raw = isset($row['number']) ? educare_filler_ocr_ascii_digits((string) $row['number']) : '';
            $number = preg_match('/(\d+)/', $number_raw, $m) ? (int) $m[1] : null;
            $raw_values = (!empty($row['values']) && is_array($row['values'])) ? array_values($row['values']) : array();

            $count = max(count($columns), count($raw_values));
            $values = array();
            for ($i = 0; $i < $count; $i++) {
                $values[] = educare_filler_ocr_parse_number(isset($raw_values[$i]) ? $raw_values[$i] : null);
            }

            if ($name === '' && $number === null && count(array_filter($values, static function ($v) {
                return $v !== null;
            })) === 0) {
                continue;
            }
            $rows[] = array('number' => $number, 'name' => $name, 'values' => $values);
        }
    }

    // Keep headers aligned with the widest row.
    $width = count($columns);
    foreach ($rows as $row) {
        $width = max($width, count($row['values']));
    }
    while (count($columns) < $width) {
        $columns[] = '';
    }
    foreach ($rows as &$row) {
        while (count($row['values']) < $width) {
            $row['values'][] = null;
        }
    }
    unset($row);

    return array(
        'columns' => $columns,
        'rows' => $rows,
        'notes' => isset($data['notes']) ? trim(wp_strip_all_tags((string) $data['notes'])) : '',
    );
}

/**
 * Extract the model's JSON from a generateContent response.
 *
 * @param array $response Decoded API response.
 * @return array|WP_Error
 */
function educare_filler_ocr_parse_gemini_response($response) {
    if (!empty($response['promptFeedback']['blockReason'])) {
        return new WP_Error('educare_ocr', __('The image was blocked by the AI provider.', 'educare'), array('code' => 'bad_image', 'retry_after' => 0));
    }
    $text = '';
    if (!empty($response['candidates'][0]['content']['parts']) && is_array($response['candidates'][0]['content']['parts'])) {
        foreach ($response['candidates'][0]['content']['parts'] as $part) {
            if (isset($part['text']) && empty($part['thought'])) {
                $text .= $part['text'];
            }
        }
    }
    $text = trim($text);
    // Tolerate a fenced JSON block.
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $text, $m)) {
        $text = $m[1];
    }
    $data = json_decode($text, true);
    if (!is_array($data)) {
        return new WP_Error('educare_ocr', __('The AI returned an unreadable answer.', 'educare'), array('code' => 'api_error', 'retry_after' => 0));
    }
    return educare_filler_ocr_normalize_result($data);
}

/** Capability gate for settings changes. */
function educare_filler_ocr_admin_guard() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Only administrators can change the AI OCR settings.', 'educare'), 'code' => 'forbidden'), 403);
    }
}

/**
 * AJAX: get / save / test OCR settings.
 */
function educare_filler_ajax_ocr_settings() {
    educare_filler_ajax_guard();

    $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : 'get';

    if ($op === 'get') {
        $settings = educare_filler_ocr_get_settings();
        $settings['can_edit'] = current_user_can('manage_options');
        wp_send_json_success($settings);
    }

    educare_filler_ocr_admin_guard();

    if ($op === 'save') {
        $current = get_option('educare_filler_ocr', array());
        if (!is_array($current)) {
            $current = array();
        }

        $model = isset($_POST['model']) ? trim(wp_unslash($_POST['model'])) : '';
        if ($model === '') {
            $model = educare_filler_ocr_default_model();
        }
        if (!preg_match('/^[A-Za-z0-9._\-]{3,80}$/', $model)) {
            wp_send_json_error(array('message' => __('That model name is not valid.', 'educare')));
        }
        $current['model'] = $model;
        $current['enabled'] = !empty($_POST['enabled']) && $_POST['enabled'] !== '0' && $_POST['enabled'] !== 'false';
        update_option('educare_filler_ocr', $current, false);

        if (!empty($_POST['clear_key'])) {
            delete_option('educare_filler_ocr_key');
        } elseif (isset($_POST['api_key'])) {
            $key = trim(wp_unslash($_POST['api_key']));
            if ($key !== '') {
                // Google keys come in several shapes (e.g. "AIza..." and newer "AQ.Ab8..." with a dot).
                if (!preg_match('/^[A-Za-z0-9._~\-]{20,256}$/', $key)) {
                    wp_send_json_error(array('message' => __('That does not look like a valid API key.', 'educare')));
                }
                update_option('educare_filler_ocr_key', $key, false);
            }
        }

        $settings = educare_filler_ocr_get_settings();
        $settings['can_edit'] = true;
        wp_send_json_success($settings);
    }

    if ($op === 'test') {
        $settings = educare_filler_ocr_get_settings(true);
        $key = $settings['key'];
        if (isset($_POST['api_key']) && trim(wp_unslash($_POST['api_key'])) !== '') {
            $key = trim(wp_unslash($_POST['api_key']));
        }
        if ($key === '') {
            wp_send_json_error(array('message' => __('Enter an API key first.', 'educare')));
        }
        $model = isset($_POST['model']) && trim(wp_unslash($_POST['model'])) !== '' ? trim(wp_unslash($_POST['model'])) : $settings['model'];
        if (!preg_match('/^[A-Za-z0-9._\-]{3,80}$/', $model)) {
            wp_send_json_error(array('message' => __('That model name is not valid.', 'educare')));
        }

        $result = educare_filler_gemini_request(
            $key,
            $model,
            array(
                'contents' => array(array('parts' => array(array('text' => 'Reply with the single word OK.')))),
                'generationConfig' => array('temperature' => 0, 'maxOutputTokens' => 16),
            )
        );
        if (is_wp_error($result)) {
            $data = $result->get_error_data();
            wp_send_json_error(array(
                'message' => $result->get_error_message(),
                'code' => is_array($data) && isset($data['code']) ? $data['code'] : 'api_error',
            ));
        }
        wp_send_json_success(array('message' => __('Connected. Gemini replied successfully.', 'educare')));
    }

    wp_send_json_error(array('message' => __('Unknown settings operation.', 'educare')));
}
add_action('wp_ajax_educare_filler_ocr_settings', 'educare_filler_ajax_ocr_settings');

/**
 * Validate an uploaded marksheet image.
 *
 * @param array $file $_FILES entry.
 * @return array|WP_Error array('bytes' => string, 'mime' => string)
 */
function educare_filler_ocr_read_image($file) {
    $bad = static function ($msg) {
        return new WP_Error('educare_ocr', $msg, array('code' => 'bad_image', 'retry_after' => 0));
    };
    if (empty($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return $bad(__('No image received.', 'educare'));
    }
    if ((int) $file['size'] > 8 * 1024 * 1024) {
        return $bad(__('Image is larger than 8 MB.', 'educare'));
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = array('image/jpeg', 'image/png', 'image/webp');
    if (!$info || empty($info['mime']) || !in_array($info['mime'], $allowed, true)) {
        return $bad(__('Only JPG, PNG or WebP images are supported.', 'educare'));
    }
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false || $bytes === '') {
        return $bad(__('Could not read the image.', 'educare'));
    }
    return array('bytes' => $bytes, 'mime' => $info['mime']);
}

/**
 * Run Gemini OCR on one image. Separated from the AJAX layer so it can be tested.
 *
 * @param string $bytes  Raw image bytes.
 * @param string $mime
 * @param array  $hints
 * @param array  $settings Result of educare_filler_ocr_get_settings(true).
 * @return array|WP_Error
 */
function educare_filler_ocr_run_gemini($bytes, $mime, $hints, $settings) {
    if (empty($settings['enabled']) || empty($settings['key'])) {
        return new WP_Error('educare_ocr', __('Gemini is not set up. Falling back to on-device reading.', 'educare'), array('code' => 'no_key', 'retry_after' => 0));
    }

    $body = array(
        'contents' => array(
            array(
                'parts' => array(
                    array('text' => educare_filler_ocr_prompt($hints)),
                    array(
                        'inline_data' => array(
                            'mime_type' => $mime,
                            'data' => base64_encode($bytes),
                        ),
                    ),
                ),
            ),
        ),
        'generationConfig' => array(
            'temperature' => 0,
            'responseMimeType' => 'application/json',
            'responseSchema' => educare_filler_ocr_schema(),
        ),
    );

    $result = educare_filler_gemini_request($settings['key'], $settings['model'], $body);
    if (is_wp_error($result)) {
        return $result;
    }
    $parsed = educare_filler_ocr_parse_gemini_response($result['json']);
    if (is_wp_error($parsed)) {
        return $parsed;
    }
    $parsed['engine'] = 'gemini';
    $parsed['model'] = $settings['model'];
    return $parsed;
}

/**
 * AJAX: OCR one marksheet image with Gemini.
 */
function educare_filler_ajax_ocr_extract() {
    educare_filler_ajax_guard();

    $image = educare_filler_ocr_read_image(isset($_FILES['image']) ? $_FILES['image'] : array());
    if (is_wp_error($image)) {
        wp_send_json_error(array('message' => $image->get_error_message(), 'code' => 'bad_image', 'retry_after' => 0));
    }

    $hints = array('subjects' => array(), 'students' => array(), 'mode' => '');
    if (!empty($_POST['hints'])) {
        $raw = json_decode(wp_unslash($_POST['hints']), true);
        if (is_array($raw)) {
            foreach (array('subjects', 'students') as $list) {
                if (!empty($raw[$list]) && is_array($raw[$list])) {
                    foreach (array_slice($raw[$list], 0, 80) as $item) {
                        $item = trim(wp_strip_all_tags((string) $item));
                        if ($item !== '') {
                            $hints[$list][] = mb_substr($item, 0, 80);
                        }
                    }
                }
            }
            if (!empty($raw['mode']) && in_array($raw['mode'], array('totals', 'ca_total', 'parts'), true)) {
                $hints['mode'] = $raw['mode'];
            }
        }
    }

    $result = educare_filler_ocr_run_gemini($image['bytes'], $image['mime'], $hints, educare_filler_ocr_get_settings(true));
    if (is_wp_error($result)) {
        $data = $result->get_error_data();
        wp_send_json_error(array(
            'message' => $result->get_error_message(),
            'code' => is_array($data) && isset($data['code']) ? $data['code'] : 'api_error',
            'retry_after' => is_array($data) && isset($data['retry_after']) ? (int) $data['retry_after'] : 0,
        ));
    }
    wp_send_json_success($result);
}
add_action('wp_ajax_educare_filler_ocr_extract', 'educare_filler_ajax_ocr_extract');
