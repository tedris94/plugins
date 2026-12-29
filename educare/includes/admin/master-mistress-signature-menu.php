<?php
/**
 * Master/Mistress Class Signature — teacher-facing standalone page.
 *
 * Lets assigned Masters/Mistresses set name, signature, and date per class,
 * academic year, and exam term, then apply to existing results.
 *
 * @package Educare
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether the current user should see the Class Signature admin menu.
 */
function educare_user_can_see_class_signature_menu() {
    if (current_user_can('manage_options')) {
        return true;
    }

    if (function_exists('educare_can_access_master_mistress_fields') && educare_can_access_master_mistress_fields()) {
        return true;
    }

    if (current_user_can('access_educare_master_mistress_signatures')
        || current_user_can('manage_educare_master_mistress_signatures')
        || current_user_can('edit_educare_master_mistress_remarks')) {
        return true;
    }

    $assigned_classes = educare_get_master_mistress_classes(get_current_user_id());
    return !empty($assigned_classes);
}

/**
 * Register the Class Signature submenu under Educare.
 */
function educare_add_master_mistress_signature_menu() {
    if (!educare_user_can_see_class_signature_menu()) {
        return;
    }

    add_submenu_page(
        'educare-all-students',
        'Class Signature',
        'Class Signature',
        'read',
        'educare-mm-signature',
        'educare_master_mistress_signature_page'
    );
}
add_action('admin_menu', 'educare_add_master_mistress_signature_menu', 12);

/**
 * Enqueue assets for the Class Signature page.
 */
function educare_enqueue_mm_signature_scripts($hook) {
    if (strpos($hook, 'educare-mm-signature') === false) {
        return;
    }

    wp_enqueue_script('jquery');
}
add_action('admin_enqueue_scripts', 'educare_enqueue_mm_signature_scripts');

/**
 * Get classes the current user may manage on this page.
 */
function educare_mm_signature_get_user_classes() {
    if (current_user_can('manage_options')) {
        return educare_get_all_classes();
    }

    $user_id = get_current_user_id();
    $classes = educare_get_master_mistress_classes($user_id, 'results');
    if (empty($classes)) {
        $classes = educare_get_master_mistress_classes($user_id, 'both');
    }
    if (empty($classes)) {
        $classes = educare_get_master_mistress_classes($user_id);
    }

    return $classes;
}

/**
 * Check whether the current user can manage signatures for a class.
 */
function educare_mm_signature_user_can_manage_class($class_name, $allowed_classes) {
    $target = function_exists('educare_normalize_mm_scope_value')
        ? educare_normalize_mm_scope_value($class_name)
        : trim((string) $class_name);

    foreach ((array) $allowed_classes as $allowed_class) {
        $normalized = function_exists('educare_normalize_mm_scope_value')
            ? educare_normalize_mm_scope_value($allowed_class)
            : trim((string) $allowed_class);

        if ($normalized === $target) {
            return true;
        }
    }

    return false;
}

/**
 * Get exam and year option lists from Educare settings.
 */
function educare_mm_signature_get_terms() {
    $exams = educare_check_settings('Exam');
    $years = educare_check_settings('Year');

    return array(
        'exams' => is_array($exams) ? array_values($exams) : (array) $exams,
        'years' => is_array($years) ? array_values($years) : (array) $years,
    );
}

/**
 * Class Signature page callback.
 */
function educare_master_mistress_signature_page() {
    if (!educare_user_can_see_class_signature_menu()) {
        wp_die('You do not have permission to access this page.');
    }

    $user_classes = educare_mm_signature_get_user_classes();
    $terms = educare_mm_signature_get_terms();
    $notice = '';
    $notice_type = 'success';

    $selected_class = isset($_GET['class']) ? sanitize_text_field(wp_unslash($_GET['class'])) : '';
    $selected_year = isset($_GET['year']) ? sanitize_text_field(wp_unslash($_GET['year'])) : '';
    $selected_exam = isset($_GET['exam']) ? sanitize_text_field(wp_unslash($_GET['exam'])) : '';

    if ($_POST) {
        if (isset($_POST['save_mm_signature']) && wp_verify_nonce($_POST['mm_signature_nonce'] ?? '', 'educare_mm_signature')) {
            $selected_class = sanitize_text_field($_POST['class_name'] ?? '');
            $selected_year = sanitize_text_field($_POST['year'] ?? '');
            $selected_exam = sanitize_text_field($_POST['exam'] ?? '');
            $name = sanitize_text_field($_POST['mm_name'] ?? '');
            $signature = esc_url_raw($_POST['mm_signature'] ?? '');
            $date = sanitize_text_field($_POST['mm_date'] ?? current_time('Y-m-d'));

            if (empty($selected_class) || empty($selected_year) || empty($selected_exam)) {
                $notice = 'Please select Class, Year, and Exam before saving.';
                $notice_type = 'error';
            } elseif (!current_user_can('manage_options') && !educare_mm_signature_user_can_manage_class($selected_class, $user_classes)) {
                $notice = 'You are not assigned to the selected class.';
                $notice_type = 'error';
            } elseif (empty($name)) {
                $notice = 'Please enter your name.';
                $notice_type = 'error';
            } else {
                $saved = educare_save_scoped_master_mistress_signature(
                    $selected_class,
                    $selected_year,
                    $selected_exam,
                    array(
                        'name' => $name,
                        'signature' => $signature,
                        'date' => $date,
                    )
                );

                if ($saved) {
                    $notice = 'Class signature saved for ' . esc_html($selected_class) . ' — ' . esc_html($selected_year) . ' / ' . esc_html($selected_exam) . '.';
                } else {
                    $notice = 'Failed to save class signature. Please try again.';
                    $notice_type = 'error';
                }
            }
        }

        if (isset($_POST['apply_mm_signature']) && wp_verify_nonce($_POST['mm_signature_nonce'] ?? '', 'educare_mm_signature')) {
            $selected_class = sanitize_text_field($_POST['class_name'] ?? $_POST['apply_class_name'] ?? '');
            $selected_year = sanitize_text_field($_POST['year'] ?? $_POST['apply_year'] ?? '');
            $selected_exam = sanitize_text_field($_POST['exam'] ?? $_POST['apply_exam'] ?? '');

            if (!current_user_can('manage_options') && !educare_mm_signature_user_can_manage_class($selected_class, $user_classes)) {
                $notice = 'You are not assigned to the selected class.';
                $notice_type = 'error';
            } else {
                $result = educare_apply_scoped_master_mistress_signature_to_results(
                    $selected_class,
                    $selected_year,
                    $selected_exam,
                    array(
                        'name' => sanitize_text_field($_POST['mm_name'] ?? ''),
                        'signature' => esc_url_raw($_POST['mm_signature'] ?? ''),
                        'date' => sanitize_text_field($_POST['mm_date'] ?? current_time('Y-m-d')),
                    )
                );

                if (!empty($result['success'])) {
                    $notice = $result['message'] . ' Updated: ' . (int) $result['updated'] . ' result(s).';
                    if (!empty($result['errors'])) {
                        $notice .= ' Errors: ' . (int) $result['errors'] . '.';
                        $notice_type = 'warning';
                    }
                } else {
                    $notice = $result['message'] ?? 'Failed to apply signature to results.';
                    $notice_type = 'error';
                }
            }
        }
    }

    $current_record = null;
    if ($selected_class && $selected_year && $selected_exam) {
        $current_record = educare_get_scoped_master_mistress_signature($selected_class, $selected_year, $selected_exam);
    }

    $default_name = '';
    if (empty($current_record['name'])) {
        $current_user = wp_get_current_user();
        $default_name = $current_user->display_name;
    }

    $saved_records = educare_get_scoped_master_mistress_signatures();
    $user_saved = array();
    foreach ($saved_records as $record) {
        if (!is_array($record)) {
            continue;
        }
        $record_class = $record['class_name'] ?? '';
        if (current_user_can('manage_options') || educare_mm_signature_user_can_manage_class($record_class, $user_classes)) {
            $user_saved[] = $record;
        }
    }

    usort($user_saved, function ($a, $b) {
        $cmp = strcmp($b['year'] ?? '', $a['year'] ?? '');
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp($a['class_name'] ?? '', $b['class_name'] ?? '');
    });

    ?>
    <div class="wrap educare-mm-signature-wrap">
        <h1>Class Signature</h1>
        <p class="description">Set your name, signature, and date for each assigned class, academic year, and exam term. These details appear on student result cards.</p>

        <?php if ($notice) : ?>
            <div class="notice notice-<?php echo esc_attr($notice_type); ?> is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
        <?php endif; ?>

        <?php if (empty($user_classes)) : ?>
            <div class="notice notice-warning">
                <p><strong>No classes assigned.</strong> Ask an administrator to assign you as Master/Mistress to your class(es) via <em>Masters/Mistresss Setup</em>.</p>
            </div>
        <?php else : ?>

        <div class="educare-mm-signature-grid">
            <div class="educare-mm-signature-card">
                <h2>Configure Signature</h2>

                <form method="get" action="" class="educare-mm-filter-form">
                    <input type="hidden" name="page" value="educare-mm-signature">
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="mm_class">Class</label></th>
                            <td>
                                <select name="class" id="mm_class" class="regular-text" required>
                                    <option value="">— Select Class —</option>
                                    <?php foreach ($user_classes as $class) : ?>
                                        <option value="<?php echo esc_attr($class); ?>" <?php selected($selected_class, $class); ?>><?php echo esc_html($class); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="mm_year">Academic Year</label></th>
                            <td>
                                <select name="year" id="mm_year" class="regular-text" required>
                                    <option value="">— Select Year —</option>
                                    <?php foreach ($terms['years'] as $year) : ?>
                                        <option value="<?php echo esc_attr($year); ?>" <?php selected($selected_year, $year); ?>><?php echo esc_html($year); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="mm_exam">Exam / Term</label></th>
                            <td>
                                <select name="exam" id="mm_exam" class="regular-text" required>
                                    <option value="">— Select Exam —</option>
                                    <?php foreach ($terms['exams'] as $exam) : ?>
                                        <option value="<?php echo esc_attr($exam); ?>" <?php selected($selected_exam, $exam); ?>><?php echo esc_html($exam); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                    <p><button type="submit" class="button">Load Selection</button></p>
                </form>

                <?php if ($selected_class && $selected_year && $selected_exam) : ?>
                <form method="post" action="" id="educare-mm-signature-form">
                    <?php wp_nonce_field('educare_mm_signature', 'mm_signature_nonce'); ?>
                    <input type="hidden" name="class_name" value="<?php echo esc_attr($selected_class); ?>">
                    <input type="hidden" name="year" value="<?php echo esc_attr($selected_year); ?>">
                    <input type="hidden" name="exam" value="<?php echo esc_attr($selected_exam); ?>">

                    <div class="educare-mm-selection-banner">
                        <strong><?php echo esc_html($selected_class); ?></strong>
                        &nbsp;·&nbsp; <?php echo esc_html($selected_year); ?>
                        &nbsp;·&nbsp; <?php echo esc_html($selected_exam); ?>
                    </div>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="mm_name">Your Name</label></th>
                            <td>
                                <input type="text" id="mm_name" name="mm_name" class="regular-text"
                                       value="<?php echo esc_attr($current_record['name'] ?? $default_name); ?>"
                                       placeholder="Master / Mistress full name" required>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="mm_date">Date</label></th>
                            <td>
                                <input type="date" id="mm_date" name="mm_date"
                                       value="<?php echo esc_attr($current_record['date'] ?? current_time('Y-m-d')); ?>">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Signature</th>
                            <td>
                                <div class="educare-mm-signature-upload">
                                    <div class="educare-mm-signature-preview">
                                        <?php if (!empty($current_record['signature'])) : ?>
                                            <img src="<?php echo esc_url($current_record['signature']); ?>" alt="Signature preview">
                                        <?php else : ?>
                                            <span class="educare-mm-no-preview">No signature uploaded</span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" id="mm_signature" name="mm_signature"
                                           value="<?php echo esc_attr($current_record['signature'] ?? ''); ?>">
                                    <input type="file" id="mm_signature_file" accept="image/jpeg,image/jpg,image/png,image/gif" style="display:none;">
                                    <button type="button" class="button" id="mm_upload_btn">Upload Signature</button>
                                    <button type="button" class="button" id="mm_remove_btn">Remove</button>
                                    <p class="description">JPG, PNG, or GIF — max 2 MB. After uploading, click <strong>Save Class Signature</strong> before applying to results.</p>
                                </div>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="submit" name="save_mm_signature" class="button button-primary button-hero">Save Class Signature</button>
                        <button type="submit" name="apply_mm_signature" class="button button-secondary"
                                onclick="return confirm('Apply this signature to all existing results for <?php echo esc_js($selected_class); ?> — <?php echo esc_js($selected_year); ?> / <?php echo esc_js($selected_exam); ?>?\n\nExisting Master/Mistress remarks will be overwritten.');">
                            Apply to Existing Results
                        </button>
                    </p>

                    <p class="description">Apply uses the name, date, and signature above. If you have not saved yet, Apply will save them automatically first.</p>
                </form>
                <?php endif; ?>
            </div>

            <div class="educare-mm-signature-card educare-mm-saved-list">
                <h2>Saved Signatures</h2>
                <?php if (empty($user_saved)) : ?>
                    <p class="description">No signatures saved yet. Select a class, year, and exam to get started.</p>
                <?php else : ?>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Year</th>
                                <th>Exam</th>
                                <th>Name</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_saved as $record) : ?>
                                <tr>
                                    <td><?php echo esc_html($record['class_name'] ?? ''); ?></td>
                                    <td><?php echo esc_html($record['year'] ?? ''); ?></td>
                                    <td><?php echo esc_html($record['exam'] ?? ''); ?></td>
                                    <td><?php echo esc_html($record['name'] ?? ''); ?></td>
                                    <td><?php echo esc_html($record['date'] ?? ''); ?></td>
                                    <td>
                                        <a class="button button-small"
                                           href="<?php echo esc_url(add_query_arg(array(
                                               'page' => 'educare-mm-signature',
                                               'class' => $record['class_name'] ?? '',
                                               'year' => $record['year'] ?? '',
                                               'exam' => $record['exam'] ?? '',
                                           ), admin_url('admin.php'))); ?>">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <style>
        .educare-mm-signature-wrap .educare-mm-signature-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(280px, 1fr);
            gap: 24px;
            margin-top: 16px;
            align-items: start;
        }
        .educare-mm-signature-card {
            background: #fff;
            border: 1px solid #c3c4c7;
            border-radius: 8px;
            padding: 20px 24px;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
        .educare-mm-signature-card h2 {
            margin-top: 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .educare-mm-selection-banner {
            background: #f0f6fc;
            border-left: 4px solid #2271b1;
            padding: 10px 14px;
            margin: 16px 0;
        }
        .educare-mm-signature-preview {
            min-height: 80px;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px dashed #c3c4c7;
            border-radius: 4px;
            background: #fafafa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .educare-mm-signature-preview img {
            max-width: 180px;
            max-height: 90px;
            object-fit: contain;
        }
        .educare-mm-no-preview {
            color: #646970;
            font-style: italic;
        }
        @media (max-width: 960px) {
            .educare-mm-signature-wrap .educare-mm-signature-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
    jQuery(function($) {
        var uploadNonce = <?php echo wp_json_encode(wp_create_nonce('educare_upload_master_mistress_signature')); ?>;
        var className = <?php echo wp_json_encode($selected_class); ?>;

        $('#mm_upload_btn').on('click', function() {
            $('#mm_signature_file').click();
        });

        $('#mm_remove_btn').on('click', function() {
            $('#mm_signature').val('');
            $('.educare-mm-signature-preview').html('<span class="educare-mm-no-preview">No signature uploaded</span>');
        });

        $('#mm_signature_file').on('change', function() {
            var file = this.files[0];
            if (!file) {
                return;
            }

            var allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (allowed.indexOf(file.type) === -1) {
                alert('Please select a valid image (JPG, PNG, or GIF).');
                this.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert('File must be under 2 MB.');
                this.value = '';
                return;
            }

            var formData = new FormData();
            formData.append('action', 'educare_upload_master_mistress_signature');
            formData.append('signature', file);
            formData.append('nonce', uploadNonce);
            if (className) {
                formData.append('class_name', className);
            }

            $('#mm_upload_btn').prop('disabled', true).text('Uploading…');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#mm_signature').val(response.data.url);
                        $('.educare-mm-signature-preview').html(
                            '<img src="' + response.data.url + '" alt="Signature preview">'
                        );
                        alert('Signature uploaded. Click "Save Class Signature" to store it, or use "Apply to Existing Results" to save and apply in one step.');
                    } else {
                        alert('Upload failed: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function() {
                    alert('Upload failed. Please try again.');
                },
                complete: function() {
                    $('#mm_upload_btn').prop('disabled', false).text('Upload Signature');
                }
            });
        });
    });
    </script>
    <?php
}
