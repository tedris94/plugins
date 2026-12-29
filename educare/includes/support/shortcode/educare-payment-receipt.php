<?php
/**
 * Educare Payment Receipt Generator
 * 
 * Generates and displays payment receipts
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
 * Payment receipt shortcode
 * Usage: [educare_payment_receipt]
 */
function educare_payment_receipt_shortcode($atts) {
    $atts = shortcode_atts(array(
        'receipt' => ''
    ), $atts);
    
    $receipt_number = !empty($atts['receipt']) ? sanitize_text_field($atts['receipt']) : 
                     (isset($_GET['receipt']) ? sanitize_text_field($_GET['receipt']) : '');
    
    if (empty($receipt_number)) {
        return '<div class="educare-notice educare-notice-error">Invalid receipt number.</div>';
    }
    
    global $wpdb;
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    $students_table = $wpdb->prefix . "educare_students";
    $fee_structure_table = $wpdb->prefix . "educare_fee_structure";
    
    // Get payment details
    $payment = $wpdb->get_row($wpdb->prepare(
        "SELECT p.*, s.Name as student_name, s.Class, s.Regi_No, s.Roll_No,
                f.fee_name, f.description as fee_description
         FROM $payments_table p
         LEFT JOIN $students_table s ON p.student_id = s.id
         LEFT JOIN $fee_structure_table f ON p.fee_structure_id = f.id
         WHERE p.receipt_number = %s AND p.payment_status = 'success'",
        $receipt_number
    ));
    
    if (!$payment) {
        return '<div class="educare-notice educare-notice-error">Receipt not found or payment not successful.</div>';
    }
    
    // Get school information
    $school_name = get_bloginfo('name');
    $school_logo = get_site_icon_url(200);
    
    ob_start();
    ?>
    <div class="educare-receipt-container">
        <div class="receipt-wrapper" id="receipt-content">
            <div class="receipt-header">
                <?php if ($school_logo) : ?>
                    <img src="<?php echo esc_url($school_logo); ?>" alt="School Logo" class="school-logo">
                <?php endif; ?>
                <h1><?php echo esc_html($school_name); ?></h1>
                <p class="school-address"><?php echo esc_html(get_bloginfo('description')); ?></p>
                <h2 class="receipt-title"><?php _e('FEE PAYMENT RECEIPT', 'educare'); ?></h2>
            </div>
            
            <div class="receipt-info">
                <div class="info-row">
                    <div class="info-col">
                        <strong><?php _e('Receipt No:', 'educare'); ?></strong>
                        <span><?php echo esc_html($payment->receipt_number); ?></span>
                    </div>
                    <div class="info-col">
                        <strong><?php _e('Payment Date:', 'educare'); ?></strong>
                        <span><?php echo date('F d, Y', strtotime($payment->payment_date)); ?></span>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-col">
                        <strong><?php _e('Transaction Ref:', 'educare'); ?></strong>
                        <span><?php echo esc_html($payment->transaction_reference); ?></span>
                    </div>
                    <div class="info-col">
                        <strong><?php _e('Payment Method:', 'educare'); ?></strong>
                        <span><?php echo esc_html(ucfirst($payment->payment_gateway)); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="student-details">
                <h3><?php _e('Student Details', 'educare'); ?></h3>
                <table class="details-table">
                    <tr>
                        <td><strong><?php _e('Name:', 'educare'); ?></strong></td>
                        <td><?php echo esc_html($payment->student_name); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Class:', 'educare'); ?></strong></td>
                        <td><?php echo esc_html($payment->Class); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Registration No:', 'educare'); ?></strong></td>
                        <td><?php echo esc_html($payment->Regi_No); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Roll No:', 'educare'); ?></strong></td>
                        <td><?php echo esc_html($payment->Roll_No); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="payment-details">
                <h3><?php _e('Payment Details', 'educare'); ?></h3>
                <table class="payment-table">
                    <thead>
                        <tr>
                            <th><?php _e('Description', 'educare'); ?></th>
                            <th><?php _e('Term', 'educare'); ?></th>
                            <th><?php _e('Year', 'educare'); ?></th>
                            <th style="text-align: right;"><?php _e('Amount', 'educare'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo esc_html($payment->payment_for); ?></td>
                            <td><?php echo esc_html($payment->term); ?></td>
                            <td><?php echo esc_html($payment->year); ?></td>
                            <td style="text-align: right;"><?php echo esc_html($payment->currency . ' ' . number_format($payment->amount, 2)); ?></td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" style="text-align: right;"><strong><?php _e('Total Amount Paid:', 'educare'); ?></strong></td>
                            <td style="text-align: right;"><strong><?php echo esc_html($payment->currency . ' ' . number_format($payment->amount, 2)); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="receipt-footer">
                <div class="verification-section">
                    <p><strong><?php _e('Payment Status:', 'educare'); ?></strong> <span class="status-success"><?php _e('PAID', 'educare'); ?></span></p>
                    <p><strong><?php _e('Verified At:', 'educare'); ?></strong> <?php echo date('F d, Y h:i A', strtotime($payment->verified_at)); ?></p>
                </div>
                
                <div class="signature-section">
                    <div class="signature">
                        <p>_______________________</p>
                        <p><?php _e('Authorized Signature', 'educare'); ?></p>
                    </div>
                    <div class="stamp">
                        <p><?php _e('Official Stamp', 'educare'); ?></p>
                    </div>
                </div>
                
                <div class="footer-note">
                    <p><?php _e('This is a computer-generated receipt and does not require a physical signature.', 'educare'); ?></p>
                    <p><?php _e('For inquiries, please contact the school administration.', 'educare'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="receipt-actions">
            <button type="button" class="educare-btn educare-btn-primary" onclick="window.print()">
                <i class="dashicons dashicons-printer"></i> <?php _e('Print Receipt', 'educare'); ?>
            </button>
            <button type="button" class="educare-btn educare-btn-secondary" onclick="downloadReceipt()">
                <i class="dashicons dashicons-download"></i> <?php _e('Download PDF', 'educare'); ?>
            </button>
        </div>
    </div>
    
    <style>
    .educare-receipt-container {
        max-width: 900px;
        margin: 40px auto;
        padding: 20px;
    }
    
    .receipt-wrapper {
        background: white;
        border: 2px solid #333;
        padding: 40px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .receipt-header {
        text-align: center;
        border-bottom: 3px double #333;
        padding-bottom: 20px;
        margin-bottom: 30px;
    }
    
    .school-logo {
        max-width: 100px;
        height: auto;
        margin-bottom: 15px;
    }
    
    .receipt-header h1 {
        margin: 10px 0;
        font-size: 28px;
        color: #2271b1;
        text-transform: uppercase;
    }
    
    .school-address {
        margin: 10px 0;
        font-size: 14px;
        color: #666;
    }
    
    .receipt-title {
        margin: 20px 0 0;
        font-size: 20px;
        color: #333;
        background: #f0f0f0;
        padding: 10px;
        border-radius: 4px;
    }
    
    .receipt-info {
        margin-bottom: 30px;
    }
    
    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
    }
    
    .info-col {
        flex: 1;
    }
    
    .info-col strong {
        display: inline-block;
        width: 140px;
        color: #555;
    }
    
    .student-details, .payment-details {
        margin-bottom: 30px;
    }
    
    .student-details h3, .payment-details h3 {
        background: #2271b1;
        color: white;
        padding: 10px 15px;
        margin-bottom: 15px;
        border-radius: 4px;
    }
    
    .details-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .details-table td {
        padding: 10px;
        border-bottom: 1px solid #ddd;
    }
    
    .details-table td:first-child {
        width: 200px;
        color: #555;
    }
    
    .payment-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    
    .payment-table th, .payment-table td {
        padding: 12px;
        border: 1px solid #ddd;
    }
    
    .payment-table th {
        background: #f0f0f0;
        font-weight: 600;
        text-align: left;
    }
    
    .payment-table tr.total-row {
        background: #f9f9f9;
        font-size: 16px;
    }
    
    .receipt-footer {
        margin-top: 40px;
        border-top: 2px solid #333;
        padding-top: 30px;
    }
    
    .verification-section {
        margin-bottom: 30px;
        padding: 15px;
        background: #e8f5e9;
        border-left: 4px solid #4caf50;
    }
    
    .status-success {
        color: #4caf50;
        font-weight: bold;
        font-size: 18px;
    }
    
    .signature-section {
        display: flex;
        justify-content: space-around;
        margin: 40px 0;
    }
    
    .signature, .stamp {
        text-align: center;
    }
    
    .signature p:first-child, .stamp p {
        margin-bottom: 10px;
        font-weight: 600;
    }
    
    .footer-note {
        text-align: center;
        font-size: 12px;
        color: #666;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px dashed #ccc;
    }
    
    .footer-note p {
        margin: 5px 0;
    }
    
    .receipt-actions {
        text-align: center;
        margin-top: 30px;
        display: flex;
        gap: 15px;
        justify-content: center;
    }
    
    .educare-btn {
        padding: 12px 24px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .educare-btn-primary {
        background: #2271b1;
        color: white;
    }
    
    .educare-btn-primary:hover {
        background: #135e96;
    }
    
    .educare-btn-secondary {
        background: #50575e;
        color: white;
    }
    
    .educare-btn-secondary:hover {
        background: #3c434a;
    }
    
    .educare-btn .dashicons {
        font-size: 20px;
        width: 20px;
        height: 20px;
    }
    
    @media print {
        .receipt-actions {
            display: none !important;
        }
        
        .educare-receipt-container {
            margin: 0;
            padding: 0;
        }
        
        .receipt-wrapper {
            border: 2px solid #000;
            box-shadow: none;
        }
        
        body {
            background: white !important;
        }
    }
    
    @media (max-width: 768px) {
        .educare-receipt-container {
            padding: 10px;
        }
        
        .receipt-wrapper {
            padding: 20px;
        }
        
        .receipt-header h1 {
            font-size: 22px;
        }
        
        .info-row {
            flex-direction: column;
        }
        
        .info-col {
            margin-bottom: 10px;
        }
        
        .signature-section {
            flex-direction: column;
            gap: 30px;
        }
        
        .receipt-actions {
            flex-direction: column;
        }
        
        .educare-btn {
            width: 100%;
            justify-content: center;
        }
    }
    </style>
    
    <script>
    function downloadReceipt() {
        // Simple download implementation - redirect to print
        // For actual PDF generation, you'd need a library like jsPDF or server-side PDF generation
        alert('<?php _e('Please use the Print button and select "Save as PDF" from your printer options.', 'educare'); ?>');
        window.print();
    }
    </script>
    <?php
    
    return ob_get_clean();
}
add_shortcode('educare_payment_receipt', 'educare_payment_receipt_shortcode');

/**
 * AJAX handler for verifying payment
 */
function educare_ajax_verify_payment() {
    check_ajax_referer('educare_payment_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $reference = isset($_POST['reference']) ? sanitize_text_field($_POST['reference']) : '';
    
    if (empty($reference)) {
        wp_send_json_error(array('message' => 'Invalid reference'));
    }
    
    $result = educare_verify_fee_payment($reference);
    
    if ($result['status']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
add_action('wp_ajax_educare_verify_payment', 'educare_ajax_verify_payment');

