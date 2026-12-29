<?php
/**
 * Educare Student Fee Payment Frontend
 * 
 * Shortcode and frontend interface for students to pay fees online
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
 * Student fee payment shortcode
 * Usage: [educare_fee_payment]
 */
function educare_fee_payment_shortcode($atts) {
    $atts = shortcode_atts(array(
        'student_id' => 0
    ), $atts);
    
    // Check if online payment is enabled
    if (educare_get_payment_setting('enable_online_payment') !== '1') {
        return '<div class="educare-notice educare-notice-error">Online payment is currently disabled.</div>';
    }
    
    // Check if user is logged in
    if (!is_user_logged_in()) {
        return '<div class="educare-notice educare-notice-warning">Please <a href="' . wp_login_url(get_permalink()) . '">log in</a> to pay fees online.</div>';
    }
    
    $current_user = wp_get_current_user();
    global $wpdb;
    
    // Get student information
    $students_table = $wpdb->prefix . "educare_students";
    
    if ($atts['student_id'] > 0) {
        $student_id = intval($atts['student_id']);
    } else {
        // Try to get student ID from current user
        $student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $students_table WHERE user_id = %d LIMIT 1",
            $current_user->ID
        ));
        
        if (!$student) {
            return '<div class="educare-notice educare-notice-error">No student profile found for your account.</div>';
        }
        
        $student_id = $student->id;
    }
    
    // Get student details
    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $students_table WHERE id = %d",
        $student_id
    ));
    
    if (!$student) {
        return '<div class="educare-notice educare-notice-error">Student not found.</div>';
    }
    
    // Get outstanding fees
    $outstanding_fees = educare_get_student_outstanding_fees($student_id);
    
    // Get payment history
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    $payment_history = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $payments_table WHERE student_id = %d ORDER BY created_at DESC LIMIT 10",
        $student_id
    ));
    
    ob_start();
    ?>
    <div class="educare-fee-payment-container">
        <div class="student-info-card">
            <h3><?php _e('Student Information', 'educare'); ?></h3>
            <div class="info-grid">
                <div class="info-item">
                    <label><?php _e('Name:', 'educare'); ?></label>
                    <span><?php echo esc_html($student->Name); ?></span>
                </div>
                <div class="info-item">
                    <label><?php _e('Class:', 'educare'); ?></label>
                    <span><?php echo esc_html($student->Class); ?></span>
                </div>
                <div class="info-item">
                    <label><?php _e('Registration No:', 'educare'); ?></label>
                    <span><?php echo esc_html($student->Regi_No); ?></span>
                </div>
                <div class="info-item">
                    <label><?php _e('Roll No:', 'educare'); ?></label>
                    <span><?php echo esc_html($student->Roll_No); ?></span>
                </div>
            </div>
        </div>
        
        <div class="outstanding-fees-card">
            <h3><?php _e('Outstanding Fees', 'educare'); ?></h3>
            
            <?php if (empty($outstanding_fees)) : ?>
                <div class="educare-notice educare-notice-success">
                    <p><?php _e('✓ All fees have been paid. You have no outstanding fees.', 'educare'); ?></p>
                </div>
            <?php else : ?>
                <div class="fees-table-wrapper">
                    <table class="educare-fees-table">
                        <thead>
                            <tr>
                                <th><?php _e('Fee Name', 'educare'); ?></th>
                                <th><?php _e('Term', 'educare'); ?></th>
                                <th><?php _e('Total Amount', 'educare'); ?></th>
                                <th><?php _e('Paid', 'educare'); ?></th>
                                <th><?php _e('Balance', 'educare'); ?></th>
                                <th><?php _e('Due Date', 'educare'); ?></th>
                                <th><?php _e('Action', 'educare'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_outstanding = 0;
                            foreach ($outstanding_fees as $fee) : 
                                $total_outstanding += $fee['balance'];
                                $is_overdue = !empty($fee['due_date']) && strtotime($fee['due_date']) < time();
                            ?>
                                <tr class="<?php echo $is_overdue ? 'overdue' : ''; ?>">
                                    <td>
                                        <strong><?php echo esc_html($fee['fee_name']); ?></strong>
                                        <?php if ($fee['is_mandatory']) : ?>
                                            <span class="badge badge-mandatory"><?php _e('Mandatory', 'educare'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($fee['term']); ?></td>
                                    <td><?php echo educare_format_currency($fee['total_amount']); ?></td>
                                    <td><?php echo educare_format_currency($fee['paid_amount']); ?></td>
                                    <td><strong><?php echo educare_format_currency($fee['balance']); ?></strong></td>
                                    <td>
                                        <?php 
                                        if (!empty($fee['due_date'])) {
                                            echo date('M d, Y', strtotime($fee['due_date']));
                                            if ($is_overdue) {
                                                echo ' <span class="overdue-label">' . __('(Overdue)', 'educare') . '</span>';
                                            }
                                        } else {
                                            echo '—';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <button type="button" class="educare-btn educare-btn-primary pay-now-btn" 
                                                data-student-id="<?php echo $student_id; ?>"
                                                data-fee-id="<?php echo $fee['fee_id']; ?>"
                                                data-amount="<?php echo $fee['balance']; ?>"
                                                data-fee-name="<?php echo esc_attr($fee['fee_name']); ?>">
                                            <?php _e('Pay Now', 'educare'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="4" style="text-align: right;"><strong><?php _e('Total Outstanding:', 'educare'); ?></strong></td>
                                <td colspan="3"><strong style="color: #d63638; font-size: 1.1em;"><?php echo educare_format_currency($total_outstanding); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="payment-history-card">
            <h3><?php _e('Payment History', 'educare'); ?></h3>
            
            <?php if (empty($payment_history)) : ?>
                <p><?php _e('No payment history available.', 'educare'); ?></p>
            <?php else : ?>
                <div class="history-table-wrapper">
                    <table class="educare-payment-history-table">
                        <thead>
                            <tr>
                                <th><?php _e('Receipt', 'educare'); ?></th>
                                <th><?php _e('Payment For', 'educare'); ?></th>
                                <th><?php _e('Amount', 'educare'); ?></th>
                                <th><?php _e('Status', 'educare'); ?></th>
                                <th><?php _e('Date', 'educare'); ?></th>
                                <th><?php _e('Action', 'educare'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payment_history as $payment) : ?>
                                <tr>
                                    <td>
                                        <?php if ($payment->receipt_number) : ?>
                                            <code><?php echo esc_html($payment->receipt_number); ?></code>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($payment->payment_for); ?></td>
                                    <td><?php echo esc_html($payment->currency . ' ' . number_format($payment->amount, 2)); ?></td>
                                    <td>
                                        <?php
                                        $status_class = 'status-' . $payment->payment_status;
                                        ?>
                                        <span class="payment-status <?php echo $status_class; ?>">
                                            <?php echo esc_html(ucfirst($payment->payment_status)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($payment->created_at)); ?></td>
                                    <td>
                                        <?php if ($payment->payment_status === 'success' && $payment->receipt_number) : ?>
                                            <a href="<?php echo add_query_arg('receipt', $payment->receipt_number, home_url('/payment-receipt/')); ?>" 
                                               class="educare-btn educare-btn-small" target="_blank">
                                                <?php _e('View Receipt', 'educare'); ?>
                                            </a>
                                        <?php elseif ($payment->payment_status === 'pending') : ?>
                                            <button type="button" class="educare-btn educare-btn-small verify-payment-btn"
                                                    data-reference="<?php echo esc_attr($payment->transaction_reference); ?>">
                                                <?php _e('Verify', 'educare'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="payment-modal" class="educare-modal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2><?php _e('Confirm Payment', 'educare'); ?></h2>
            <div id="payment-details"></div>
            <div class="modal-actions">
                <button type="button" class="educare-btn educare-btn-primary" id="confirm-payment-btn">
                    <?php _e('Proceed to Payment', 'educare'); ?>
                </button>
                <button type="button" class="educare-btn educare-btn-secondary close-modal">
                    <?php _e('Cancel', 'educare'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <style>
    .educare-fee-payment-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .student-info-card, .outstanding-fees-card, .payment-history-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .student-info-card h3, .outstanding-fees-card h3, .payment-history-card h3 {
        margin-top: 0;
        margin-bottom: 20px;
        font-size: 20px;
        border-bottom: 2px solid #2271b1;
        padding-bottom: 10px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .info-item label {
        font-weight: 600;
        color: #555;
        display: block;
        margin-bottom: 5px;
    }
    
    .info-item span {
        font-size: 16px;
        color: #333;
    }
    
    .fees-table-wrapper, .history-table-wrapper {
        overflow-x: auto;
    }
    
    .educare-fees-table, .educare-payment-history-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    
    .educare-fees-table th, .educare-payment-history-table th {
        background: #2271b1;
        color: white;
        padding: 12px;
        text-align: left;
        font-weight: 600;
    }
    
    .educare-fees-table td, .educare-payment-history-table td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
    }
    
    .educare-fees-table tr:hover, .educare-payment-history-table tr:hover {
        background: #f9f9f9;
    }
    
    .educare-fees-table tr.overdue {
        background: #fff3cd;
    }
    
    .educare-fees-table tr.total-row {
        background: #f0f0f1;
        font-weight: 600;
    }
    
    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 11px;
        font-weight: 600;
        margin-left: 5px;
    }
    
    .badge-mandatory {
        background: #d63638;
        color: white;
    }
    
    .overdue-label {
        color: #d63638;
        font-weight: 600;
    }
    
    .payment-status {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .payment-status.status-success {
        background: #00a32a;
        color: white;
    }
    
    .payment-status.status-pending {
        background: #f0b849;
        color: white;
    }
    
    .payment-status.status-failed {
        background: #d63638;
        color: white;
    }
    
    .educare-btn {
        padding: 8px 16px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
    }
    
    .educare-btn-primary {
        background: #2271b1;
        color: white;
    }
    
    .educare-btn-primary:hover {
        background: #135e96;
    }
    
    .educare-btn-secondary {
        background: #ddd;
        color: #333;
    }
    
    .educare-btn-small {
        padding: 6px 12px;
        font-size: 13px;
    }
    
    .educare-notice {
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
    
    .educare-notice-success {
        background: #d7f4dd;
        border-left: 4px solid #00a32a;
        color: #00701a;
    }
    
    .educare-notice-error {
        background: #f9e5e6;
        border-left: 4px solid #d63638;
        color: #ab1e24;
    }
    
    .educare-notice-warning {
        background: #fff8e5;
        border-left: 4px solid #f0b849;
        color: #8a5e00;
    }
    
    .educare-modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.6);
    }
    
    .educare-modal .modal-content {
        background-color: #fefefe;
        margin: 10% auto;
        padding: 30px;
        border: 1px solid #888;
        width: 90%;
        max-width: 500px;
        border-radius: 8px;
        position: relative;
    }
    
    .educare-modal .close-modal {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        position: absolute;
        right: 20px;
        top: 10px;
        background: none;
        border: none;
    }
    
    .educare-modal .close-modal:hover {
        color: #000;
    }
    
    .modal-actions {
        margin-top: 25px;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
    
    #payment-details {
        margin: 20px 0;
        padding: 15px;
        background: #f9f9f9;
        border-radius: 4px;
    }
    
    #payment-details p {
        margin: 10px 0;
        display: flex;
        justify-content: space-between;
    }
    
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .educare-fees-table, .educare-payment-history-table {
            font-size: 13px;
        }
        
        .educare-fees-table th, .educare-fees-table td,
        .educare-payment-history-table th, .educare-payment-history-table td {
            padding: 8px;
        }
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        var currentPayment = {};
        
        // Pay Now button
        $('.pay-now-btn').on('click', function() {
            var btn = $(this);
            currentPayment = {
                student_id: btn.data('student-id'),
                fee_id: btn.data('fee-id'),
                amount: btn.data('amount'),
                fee_name: btn.data('fee-name')
            };
            
            $('#payment-details').html(
                '<p><strong><?php _e('Fee:', 'educare'); ?></strong> <span>' + currentPayment.fee_name + '</span></p>' +
                '<p><strong><?php _e('Amount:', 'educare'); ?></strong> <span><?php echo educare_get_payment_setting('payment_currency') ?: 'NGN'; ?> ' + parseFloat(currentPayment.amount).toFixed(2) + '</span></p>'
            );
            
            $('#payment-modal').fadeIn();
        });
        
        // Confirm payment
        $('#confirm-payment-btn').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).text('<?php _e('Processing...', 'educare'); ?>');
            
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'educare_initialize_payment',
                    nonce: '<?php echo wp_create_nonce('educare_payment_nonce'); ?>',
                    student_id: currentPayment.student_id,
                    fee_id: currentPayment.fee_id,
                    amount: currentPayment.amount
                },
                success: function(response) {
                    if (response.success && response.data.payment_url) {
                        window.location.href = response.data.payment_url;
                    } else {
                        alert(response.data.message || '<?php _e('Failed to initialize payment', 'educare'); ?>');
                        btn.prop('disabled', false).text('<?php _e('Proceed to Payment', 'educare'); ?>');
                    }
                },
                error: function() {
                    alert('<?php _e('An error occurred. Please try again.', 'educare'); ?>');
                    btn.prop('disabled', false).text('<?php _e('Proceed to Payment', 'educare'); ?>');
                }
            });
        });
        
        // Verify payment
        $('.verify-payment-btn').on('click', function() {
            var btn = $(this);
            var reference = btn.data('reference');
            
            btn.prop('disabled', true).text('<?php _e('Verifying...', 'educare'); ?>');
            
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'educare_verify_payment',
                    nonce: '<?php echo wp_create_nonce('educare_payment_nonce'); ?>',
                    reference: reference
                },
                success: function(response) {
                    if (response.success) {
                        alert('<?php _e('Payment verified successfully!', 'educare'); ?>');
                        location.reload();
                    } else {
                        alert(response.data.message || '<?php _e('Payment verification failed', 'educare'); ?>');
                        btn.prop('disabled', false).text('<?php _e('Verify', 'educare'); ?>');
                    }
                },
                error: function() {
                    alert('<?php _e('An error occurred. Please try again.', 'educare'); ?>');
                    btn.prop('disabled', false).text('<?php _e('Verify', 'educare'); ?>');
                }
            });
        });
        
        // Close modal
        $('.close-modal').on('click', function() {
            $('#payment-modal').fadeOut();
        });
        
        $(window).on('click', function(e) {
            if ($(e.target).hasClass('educare-modal')) {
                $('.educare-modal').fadeOut();
            }
        });
    });
    </script>
    <?php
    
    return ob_get_clean();
}
add_shortcode('educare_fee_payment', 'educare_fee_payment_shortcode');

/**
 * Helper function to format currency
 */
function educare_format_currency($amount) {
    $currency = educare_get_payment_setting('payment_currency', '') ?: 'NGN';
    return $currency . ' ' . number_format($amount, 2);
}

