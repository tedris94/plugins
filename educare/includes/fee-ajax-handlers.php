<?php
/**
 * Educare Fee Management AJAX Handlers
 * 
 * AJAX functions for fee management operations
 * 
 * @package Educare
 * @version 1.0.0
 * @author Hyperion Tech Hub (Idris Bala Usman)
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get fee structures (AJAX)
 */
function educare_ajax_get_fee_structures() {
    check_ajax_referer('educare_fee_ajax', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    global $wpdb;
    $table = $wpdb->prefix . "educare_fee_structure";
    
    $class = isset($_POST['class']) ? sanitize_text_field($_POST['class']) : '';
    $year = isset($_POST['year']) ? sanitize_text_field($_POST['year']) : '';
    $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
    
    $query = "SELECT * FROM $table WHERE status = 'active'";
    $params = array();
    
    if (!empty($class)) {
        $query .= " AND (class = %s OR class = 'All')";
        $params[] = $class;
    }
    
    if (!empty($year)) {
        $query .= " AND year = %s";
        $params[] = $year;
    }
    
    if (!empty($term)) {
        $query .= " AND term = %s";
        $params[] = $term;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    if (!empty($params)) {
        $fees = $wpdb->get_results($wpdb->prepare($query, $params));
    } else {
        $fees = $wpdb->get_results($query);
    }
    
    ob_start();
    ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php _e('Fee Name', 'educare'); ?></th>
                <th><?php _e('Fee Code', 'educare'); ?></th>
                <th><?php _e('Class', 'educare'); ?></th>
                <th><?php _e('Amount', 'educare'); ?></th>
                <th><?php _e('Term', 'educare'); ?></th>
                <th><?php _e('Year', 'educare'); ?></th>
                <th><?php _e('Due Date', 'educare'); ?></th>
                <th><?php _e('Status', 'educare'); ?></th>
                <th><?php _e('Actions', 'educare'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($fees)) : ?>
                <tr>
                    <td colspan="9" style="text-align: center;">
                        <?php _e('No fee structures found.', 'educare'); ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($fees as $fee) : ?>
                    <tr>
                        <td><?php echo esc_html($fee->fee_name); ?></td>
                        <td><code><?php echo esc_html($fee->fee_code); ?></code></td>
                        <td><?php echo esc_html($fee->class); ?></td>
                        <td><?php echo number_format($fee->amount, 2); ?></td>
                        <td><?php echo esc_html($fee->term); ?></td>
                        <td><?php echo esc_html($fee->year); ?></td>
                        <td><?php echo $fee->due_date ? date('M d, Y', strtotime($fee->due_date)) : '—'; ?></td>
                        <td>
                            <?php if ($fee->is_mandatory) : ?>
                                <span class="badge badge-mandatory"><?php _e('Mandatory', 'educare'); ?></span>
                            <?php else : ?>
                                <span class="badge badge-optional"><?php _e('Optional', 'educare'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="button button-small edit-fee" data-fee-id="<?php echo $fee->id; ?>">
                                <?php _e('Edit', 'educare'); ?>
                            </button>
                            <button class="button button-small delete-fee" data-fee-id="<?php echo $fee->id; ?>">
                                <?php _e('Delete', 'educare'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <style>
    .badge {
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 12px;
        font-weight: 600;
    }
    .badge-mandatory {
        background: #d63638;
        color: white;
    }
    .badge-optional {
        background: #72aee6;
        color: white;
    }
    </style>
    <?php
    $html = ob_get_clean();
    
    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_educare_get_fee_structures', 'educare_ajax_get_fee_structures');

/**
 * Save fee structure (AJAX)
 */
function educare_ajax_save_fee_structure() {
    check_ajax_referer('educare_fee_structure', 'educare_fee_structure_nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    global $wpdb;
    $table = $wpdb->prefix . "educare_fee_structure";
    
    $fee_id = isset($_POST['fee_id']) ? intval($_POST['fee_id']) : 0;
    $fee_name = isset($_POST['fee_name']) ? sanitize_text_field($_POST['fee_name']) : '';
    $fee_code = isset($_POST['fee_code']) ? sanitize_text_field($_POST['fee_code']) : '';
    $class = isset($_POST['class']) ? sanitize_text_field($_POST['class']) : '';
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
    $year = isset($_POST['year']) ? sanitize_text_field($_POST['year']) : '';
    $due_date = isset($_POST['due_date']) ? sanitize_text_field($_POST['due_date']) : null;
    $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
    $is_mandatory = isset($_POST['is_mandatory']) ? 1 : 0;
    
    if (empty($fee_name) || empty($fee_code) || empty($class) || $amount <= 0) {
        wp_send_json_error(array('message' => 'Please fill all required fields.'));
    }
    
    $data = array(
        'fee_name' => $fee_name,
        'fee_code' => strtoupper($fee_code),
        'class' => $class,
        'amount' => $amount,
        'term' => $term,
        'year' => $year,
        'due_date' => $due_date,
        'description' => $description,
        'is_mandatory' => $is_mandatory,
        'school' => ''
    );
    
    if ($fee_id > 0) {
        // Update existing fee
        $data['updated_at'] = current_time('mysql');
        $result = $wpdb->update($table, $data, array('id' => $fee_id));
        
        if ($result !== false) {
            wp_send_json_success(array('message' => 'Fee structure updated successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to update fee structure.'));
        }
    } else {
        // Create new fee
        $data['created_by'] = get_current_user_id();
        $data['created_at'] = current_time('mysql');
        
        $result = $wpdb->insert($table, $data);
        
        if ($result) {
            wp_send_json_success(array('message' => 'Fee structure created successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to create fee structure.'));
        }
    }
}
add_action('wp_ajax_educare_save_fee_structure', 'educare_ajax_save_fee_structure');

/**
 * Get payment records (AJAX)
 */
function educare_ajax_get_payment_records() {
    check_ajax_referer('educare_fee_ajax', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    global $wpdb;
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    $students_table = $wpdb->prefix . "educare_students";
    
    $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
    $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
    $from = isset($_POST['from']) ? sanitize_text_field($_POST['from']) : '';
    $to = isset($_POST['to']) ? sanitize_text_field($_POST['to']) : '';
    
    $query = "SELECT p.*, s.Name as student_name 
              FROM $payments_table p 
              LEFT JOIN $students_table s ON p.student_id = s.id 
              WHERE 1=1";
    $params = array();
    
    if (!empty($search)) {
        $query .= " AND (s.Name LIKE %s OR p.receipt_number LIKE %s OR p.transaction_reference LIKE %s)";
        $search_term = '%' . $wpdb->esc_like($search) . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if (!empty($status)) {
        $query .= " AND p.payment_status = %s";
        $params[] = $status;
    }
    
    if (!empty($from)) {
        $query .= " AND DATE(p.created_at) >= %s";
        $params[] = $from;
    }
    
    if (!empty($to)) {
        $query .= " AND DATE(p.created_at) <= %s";
        $params[] = $to;
    }
    
    $query .= " ORDER BY p.created_at DESC LIMIT 100";
    
    if (!empty($params)) {
        $payments = $wpdb->get_results($wpdb->prepare($query, $params));
    } else {
        $payments = $wpdb->get_results($query);
    }
    
    ob_start();
    ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php _e('Receipt', 'educare'); ?></th>
                <th><?php _e('Student', 'educare'); ?></th>
                <th><?php _e('Payment For', 'educare'); ?></th>
                <th><?php _e('Amount', 'educare'); ?></th>
                <th><?php _e('Gateway', 'educare'); ?></th>
                <th><?php _e('Status', 'educare'); ?></th>
                <th><?php _e('Date', 'educare'); ?></th>
                <th><?php _e('Actions', 'educare'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($payments)) : ?>
                <tr>
                    <td colspan="8" style="text-align: center;">
                        <?php _e('No payment records found.', 'educare'); ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($payments as $payment) : ?>
                    <tr>
                        <td>
                            <?php if ($payment->receipt_number) : ?>
                                <strong><?php echo esc_html($payment->receipt_number); ?></strong>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($payment->student_name); ?></td>
                        <td><?php echo esc_html($payment->payment_for); ?></td>
                        <td><?php echo esc_html($payment->currency . ' ' . number_format($payment->amount, 2)); ?></td>
                        <td><?php echo esc_html(ucfirst($payment->payment_gateway)); ?></td>
                        <td>
                            <?php
                            $status_class = '';
                            switch ($payment->payment_status) {
                                case 'success':
                                    $status_class = 'badge-success';
                                    break;
                                case 'pending':
                                    $status_class = 'badge-pending';
                                    break;
                                case 'failed':
                                    $status_class = 'badge-failed';
                                    break;
                            }
                            ?>
                            <span class="badge <?php echo $status_class; ?>">
                                <?php echo esc_html(ucfirst($payment->payment_status)); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y H:i', strtotime($payment->created_at)); ?></td>
                        <td>
                            <?php if ($payment->payment_status === 'success') : ?>
                                <button class="button button-small view-receipt" data-payment-id="<?php echo $payment->id; ?>">
                                    <?php _e('Receipt', 'educare'); ?>
                                </button>
                            <?php endif; ?>
                            <button class="button button-small view-details" data-payment-id="<?php echo $payment->id; ?>">
                                <?php _e('Details', 'educare'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <style>
    .badge-success {
        background: #00a32a;
        color: white;
    }
    .badge-pending {
        background: #f0b849;
        color: white;
    }
    .badge-failed {
        background: #d63638;
        color: white;
    }
    </style>
    <?php
    $html = ob_get_clean();
    
    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_educare_get_payment_records', 'educare_ajax_get_payment_records');

/**
 * Save payment settings (AJAX)
 */
function educare_ajax_save_payment_settings() {
    check_ajax_referer('educare_payment_settings', 'educare_payment_settings_nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $settings = array(
        'enable_online_payment' => isset($_POST['enable_online_payment']) ? '1' : '0',
        'payment_gateway' => sanitize_text_field($_POST['payment_gateway']),
        'payment_currency' => sanitize_text_field($_POST['payment_currency']),
        'paystack_public_key' => sanitize_text_field($_POST['paystack_public_key']),
        'paystack_secret_key' => sanitize_text_field($_POST['paystack_secret_key']),
        'flutterwave_public_key' => sanitize_text_field($_POST['flutterwave_public_key']),
        'flutterwave_secret_key' => sanitize_text_field($_POST['flutterwave_secret_key']),
        'payment_success_message' => sanitize_textarea_field($_POST['payment_success_message']),
        'payment_failed_message' => sanitize_textarea_field($_POST['payment_failed_message'])
    );
    
    foreach ($settings as $key => $value) {
        $group = 'general';
        if (strpos($key, 'paystack_') === 0) {
            $group = 'paystack';
        } elseif (strpos($key, 'flutterwave_') === 0) {
            $group = 'flutterwave';
        }
        
        educare_update_payment_setting($key, $value, $group);
    }
    
    wp_send_json_success(array('message' => 'Payment settings saved successfully.'));
}
add_action('wp_ajax_educare_save_payment_settings', 'educare_ajax_save_payment_settings');

/**
 * Initialize payment (AJAX) - For student frontend
 */
function educare_ajax_initialize_payment() {
    check_ajax_referer('educare_payment_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please log in to make payment.'));
    }
    
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    $fee_id = isset($_POST['fee_id']) ? intval($_POST['fee_id']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    
    if ($student_id <= 0 || $fee_id <= 0 || $amount <= 0) {
        wp_send_json_error(array('message' => 'Invalid payment data.'));
    }
    
    // Verify student access
    $current_user = wp_get_current_user();
    global $wpdb;
    $students_table = $wpdb->prefix . "educare_students";
    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $students_table WHERE id = %d AND user_id = %d",
        $student_id,
        $current_user->ID
    ));
    
    if (!$student && !current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized access.'));
    }
    
    $result = educare_initialize_fee_payment($student_id, $fee_id, $amount);
    
    if ($result['status']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
add_action('wp_ajax_educare_initialize_payment', 'educare_ajax_initialize_payment');

/**
 * Get student outstanding fees (AJAX)
 */
function educare_ajax_get_student_fees() {
    check_ajax_referer('educare_payment_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please log in.'));
    }
    
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    
    if ($student_id <= 0) {
        wp_send_json_error(array('message' => 'Invalid student ID.'));
    }
    
    $fees = educare_get_student_outstanding_fees($student_id);
    
    wp_send_json_success(array('fees' => $fees));
}
add_action('wp_ajax_educare_get_student_fees', 'educare_ajax_get_student_fees');

