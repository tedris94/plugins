<?php
/**
 * Educare Payment Gateway Integration
 * 
 * Handles integration with Paystack and Flutterwave payment gateways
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
 * Paystack Payment Gateway Class
 */
class Educare_Paystack_Gateway {
    
    private $public_key;
    private $secret_key;
    private $api_url = 'https://api.paystack.co';
    
    public function __construct() {
        $this->public_key = educare_get_payment_setting('paystack_public_key');
        $this->secret_key = educare_get_payment_setting('paystack_secret_key');
    }
    
    /**
     * Initialize payment
     */
    public function initialize_payment($amount, $email, $reference, $metadata = array()) {
        $url = $this->api_url . '/transaction/initialize';
        
        $fields = array(
            'amount' => $amount * 100, // Convert to kobo
            'email' => $email,
            'reference' => $reference,
            'currency' => educare_get_payment_setting('payment_currency', '') ?: 'NGN',
            'callback_url' => add_query_arg(
                array('educare_payment_callback' => 'paystack'),
                home_url()
            ),
            'metadata' => $metadata
        );
        
        $response = $this->make_request($url, 'POST', $fields);
        
        return $response;
    }
    
    /**
     * Verify payment
     */
    public function verify_payment($reference) {
        $url = $this->api_url . '/transaction/verify/' . $reference;
        
        $response = $this->make_request($url, 'GET');
        
        return $response;
    }
    
    /**
     * Make HTTP request
     */
    private function make_request($url, $method = 'GET', $data = array()) {
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type' => 'application/json',
                'Cache-Control' => 'no-cache'
            ),
            'timeout' => 60
        );
        
        if ($method === 'POST' && !empty($data)) {
            $args['body'] = json_encode($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return array(
                'status' => false,
                'message' => $response->get_error_message()
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        return $result;
    }
    
    /**
     * Get payment URL
     */
    public function get_payment_url($reference) {
        $init = $this->initialize_payment(
            0, // Amount will be set from metadata
            '',
            $reference
        );
        
        if (isset($init['status']) && $init['status'] === true) {
            return $init['data']['authorization_url'];
        }
        
        return false;
    }
}

/**
 * Flutterwave Payment Gateway Class
 */
class Educare_Flutterwave_Gateway {
    
    private $public_key;
    private $secret_key;
    private $api_url = 'https://api.flutterwave.com/v3';
    
    public function __construct() {
        $this->public_key = educare_get_payment_setting('flutterwave_public_key');
        $this->secret_key = educare_get_payment_setting('flutterwave_secret_key');
    }
    
    /**
     * Initialize payment
     */
    public function initialize_payment($amount, $email, $reference, $metadata = array()) {
        $url = $this->api_url . '/payments';
        
        $fields = array(
            'tx_ref' => $reference,
            'amount' => $amount,
            'currency' => educare_get_payment_setting('payment_currency', '') ?: 'NGN',
            'redirect_url' => add_query_arg(
                array('educare_payment_callback' => 'flutterwave'),
                home_url()
            ),
            'customer' => array(
                'email' => $email,
                'name' => isset($metadata['student_name']) ? $metadata['student_name'] : ''
            ),
            'customizations' => array(
                'title' => get_bloginfo('name') . ' - Fee Payment',
                'description' => isset($metadata['payment_for']) ? $metadata['payment_for'] : 'School Fee Payment',
                'logo' => get_site_icon_url()
            ),
            'meta' => $metadata
        );
        
        $response = $this->make_request($url, 'POST', $fields);
        
        return $response;
    }
    
    /**
     * Verify payment
     */
    public function verify_payment($transaction_id) {
        $url = $this->api_url . '/transactions/' . $transaction_id . '/verify';
        
        $response = $this->make_request($url, 'GET');
        
        return $response;
    }
    
    /**
     * Make HTTP request
     */
    private function make_request($url, $method = 'GET', $data = array()) {
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 60
        );
        
        if ($method === 'POST' && !empty($data)) {
            $args['body'] = json_encode($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return array(
                'status' => 'error',
                'message' => $response->get_error_message()
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        return $result;
    }
    
    /**
     * Get payment link
     */
    public function get_payment_link($reference, $amount, $email, $metadata = array()) {
        $init = $this->initialize_payment($amount, $email, $reference, $metadata);
        
        if (isset($init['status']) && $init['status'] === 'success') {
            return $init['data']['link'];
        }
        
        return false;
    }
}

/**
 * Payment Gateway Factory
 */
class Educare_Payment_Gateway_Factory {
    
    /**
     * Get gateway instance
     */
    public static function get_gateway($gateway_name = null) {
        if ($gateway_name === null) {
            $gateway_name = educare_get_payment_setting('payment_gateway', '');
        }
        
        switch (strtolower($gateway_name)) {
            case 'paystack':
                return new Educare_Paystack_Gateway();
            case 'flutterwave':
                return new Educare_Flutterwave_Gateway();
            default:
                return new Educare_Paystack_Gateway();
        }
    }
}

/**
 * Initialize payment transaction
 */
function educare_initialize_fee_payment($student_id, $fee_id, $amount, $metadata = array()) {
    global $wpdb;
    
    $students_table = $wpdb->prefix . "educare_students";
    $fee_structure_table = $wpdb->prefix . "educare_fee_structure";
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    
    // Get student info
    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $students_table WHERE id = %d",
        $student_id
    ));
    
    if (!$student) {
        return array('status' => false, 'message' => 'Student not found');
    }
    
    // Get fee info
    $fee = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $fee_structure_table WHERE id = %d",
        $fee_id
    ));
    
    if (!$fee) {
        return array('status' => false, 'message' => 'Fee structure not found');
    }
    
    // Generate transaction reference
    $reference = 'EDU-' . time() . '-' . $student_id . '-' . $fee_id;
    
    // Insert payment record
    $insert_data = array(
        'student_id' => $student_id,
        'user_id' => $student->user_id,
        'fee_structure_id' => $fee_id,
        'transaction_reference' => $reference,
        'payment_method' => 'online',
        'payment_gateway' => educare_get_payment_setting('payment_gateway', ''),
        'amount' => $amount,
        'currency' => educare_get_payment_setting('payment_currency', '') ?: 'NGN',
        'payment_status' => 'pending',
        'payment_for' => $fee->fee_name,
        'class' => $student->Class,
        'term' => $fee->term,
        'year' => $fee->year,
        'school' => $student->School,
        'created_at' => current_time('mysql')
    );
    
    $wpdb->insert($payments_table, $insert_data);
    
    // Initialize with gateway
    $gateway = Educare_Payment_Gateway_Factory::get_gateway();
    
    $payment_metadata = array_merge(array(
        'student_id' => $student_id,
        'student_name' => $student->Name,
        'student_class' => $student->Class,
        'fee_id' => $fee_id,
        'fee_name' => $fee->fee_name,
        'payment_reference' => $reference
    ), $metadata);
    
    $email = !empty($student->user_email) ? $student->user_email : 'student' . $student_id . '@' . parse_url(home_url(), PHP_URL_HOST);
    
    if ($gateway instanceof Educare_Paystack_Gateway) {
        $result = $gateway->initialize_payment($amount, $email, $reference, $payment_metadata);
        
        if (isset($result['status']) && $result['status'] === true) {
            return array(
                'status' => true,
                'payment_url' => $result['data']['authorization_url'],
                'reference' => $reference
            );
        }
    } elseif ($gateway instanceof Educare_Flutterwave_Gateway) {
        $payment_url = $gateway->get_payment_link($reference, $amount, $email, $payment_metadata);
        
        if ($payment_url) {
            return array(
                'status' => true,
                'payment_url' => $payment_url,
                'reference' => $reference
            );
        }
    }
    
    return array('status' => false, 'message' => 'Failed to initialize payment');
}

/**
 * Verify payment and update status
 */
function educare_verify_fee_payment($reference) {
    global $wpdb;
    
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    
    // Get payment record
    $payment = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $payments_table WHERE transaction_reference = %s",
        $reference
    ));
    
    if (!$payment) {
        return array('status' => false, 'message' => 'Payment record not found');
    }
    
    // Already verified
    if ($payment->payment_status === 'success') {
        return array(
            'status' => true,
            'message' => 'Payment already verified',
            'payment' => $payment
        );
    }
    
    // Verify with gateway
    $gateway = Educare_Payment_Gateway_Factory::get_gateway($payment->payment_gateway);
    
    if ($gateway instanceof Educare_Paystack_Gateway) {
        $result = $gateway->verify_payment($reference);
        
        if (isset($result['status']) && $result['status'] === true && $result['data']['status'] === 'success') {
            // Update payment status
            $wpdb->update(
                $payments_table,
                array(
                    'payment_status' => 'success',
                    'payment_date' => current_time('mysql'),
                    'verified_at' => current_time('mysql'),
                    'gateway_response' => json_encode($result),
                    'receipt_number' => educare_generate_receipt_number()
                ),
                array('id' => $payment->id),
                array('%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            
            return array(
                'status' => true,
                'message' => 'Payment verified successfully',
                'payment' => $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $payments_table WHERE id = %d",
                    $payment->id
                ))
            );
        }
    } elseif ($gateway instanceof Educare_Flutterwave_Gateway) {
        // For Flutterwave, we need transaction ID from callback
        $transaction_id = isset($_GET['transaction_id']) ? sanitize_text_field($_GET['transaction_id']) : '';
        
        if ($transaction_id) {
            $result = $gateway->verify_payment($transaction_id);
            
            if (isset($result['status']) && $result['status'] === 'success' && $result['data']['status'] === 'successful') {
                $wpdb->update(
                    $payments_table,
                    array(
                        'payment_status' => 'success',
                        'payment_date' => current_time('mysql'),
                        'verified_at' => current_time('mysql'),
                        'gateway_response' => json_encode($result),
                        'receipt_number' => educare_generate_receipt_number()
                    ),
                    array('id' => $payment->id),
                    array('%s', '%s', '%s', '%s', '%s'),
                    array('%d')
                );
                
                return array(
                    'status' => true,
                    'message' => 'Payment verified successfully',
                    'payment' => $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM $payments_table WHERE id = %d",
                        $payment->id
                    ))
                );
            }
        }
    }
    
    return array('status' => false, 'message' => 'Payment verification failed');
}

/**
 * Handle payment callback
 */
function educare_handle_payment_callback() {
    if (isset($_GET['educare_payment_callback'])) {
        $gateway_type = sanitize_text_field($_GET['educare_payment_callback']);
        
        if ($gateway_type === 'paystack') {
            $reference = isset($_GET['reference']) ? sanitize_text_field($_GET['reference']) : '';
            
            if ($reference) {
                $result = educare_verify_fee_payment($reference);
                
                if ($result['status']) {
                    wp_redirect(add_query_arg(
                        array(
                            'payment_status' => 'success',
                            'receipt' => $result['payment']->receipt_number
                        ),
                        home_url('/payment-success/')
                    ));
                    exit;
                } else {
                    wp_redirect(add_query_arg(
                        array('payment_status' => 'failed'),
                        home_url('/payment-failed/')
                    ));
                    exit;
                }
            }
        } elseif ($gateway_type === 'flutterwave') {
            $reference = isset($_GET['tx_ref']) ? sanitize_text_field($_GET['tx_ref']) : '';
            $transaction_id = isset($_GET['transaction_id']) ? sanitize_text_field($_GET['transaction_id']) : '';
            
            if ($reference && $transaction_id) {
                $result = educare_verify_fee_payment($reference);
                
                if ($result['status']) {
                    wp_redirect(add_query_arg(
                        array(
                            'payment_status' => 'success',
                            'receipt' => $result['payment']->receipt_number
                        ),
                        home_url('/payment-success/')
                    ));
                    exit;
                } else {
                    wp_redirect(add_query_arg(
                        array('payment_status' => 'failed'),
                        home_url('/payment-failed/')
                    ));
                    exit;
                }
            }
        }
    }
}

add_action('init', 'educare_handle_payment_callback');

