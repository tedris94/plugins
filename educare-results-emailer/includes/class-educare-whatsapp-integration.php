<?php

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Educare_WhatsApp_Integration {
    private $api_url;
    private $access_token;
    private $phone_number_id;
    private $business_account_id;

    public function __construct() {
        $this->api_url = 'https://graph.facebook.com/v18.0';
        $this->access_token = get_option('educare_whatsapp_access_token', '');
        $this->phone_number_id = get_option('educare_whatsapp_phone_number_id', '');
        $this->business_account_id = get_option('educare_whatsapp_business_account_id', '');
        
        // Add AJAX handlers for WhatsApp functionality
        add_action('wp_ajax_educare_send_single_whatsapp', array($this, 'send_single_whatsapp'));
        add_action('wp_ajax_educare_send_bulk_whatsapp', array($this, 'send_bulk_whatsapp'));
        add_action('wp_ajax_educare_test_whatsapp', array($this, 'test_whatsapp_connection'));
        add_action('wp_ajax_educare_get_parent_whatsapp', array($this, 'get_parent_whatsapp'));
        
        // Add settings handler
        add_action('admin_init', array($this, 'handle_whatsapp_settings'));
    }

    /**
     * Handle WhatsApp settings form submission
     */
    public function handle_whatsapp_settings() {
        if (isset($_POST['save_whatsapp_settings']) && isset($_POST['whatsapp_settings_nonce'])) {
            if (!$this->user_has_whatsapp_access()) {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>' . __('Access denied: You do not have permission to modify WhatsApp settings.', 'educare-results-emailer') . '</p></div>';
                });
                return;
            }
            
            if (wp_verify_nonce($_POST['whatsapp_settings_nonce'], 'educare_whatsapp_settings')) {
                update_option('educare_whatsapp_enabled', isset($_POST['whatsapp_enabled']) ? '1' : '0');
                update_option('educare_whatsapp_access_token', sanitize_text_field($_POST['whatsapp_access_token']));
                update_option('educare_whatsapp_phone_number_id', sanitize_text_field($_POST['whatsapp_phone_number_id']));
                update_option('educare_whatsapp_business_account_id', sanitize_text_field($_POST['whatsapp_business_account_id']));
                update_option('educare_whatsapp_message_template', wp_kses_post($_POST['whatsapp_message_template']));
                
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-success"><p>' . __('WhatsApp settings saved successfully.', 'educare-results-emailer') . '</p></div>';
                });
            }
        }
    }

    /**
     * Check if user has WhatsApp access
     */
    private function user_has_whatsapp_access() {
        if (is_super_admin()) {
            return true;
        }
        
        $allowed_roles = get_option('educare_allowed_roles', array());
        if (!empty($allowed_roles)) {
            $current_user = wp_get_current_user();
            if ($current_user && $current_user->exists()) {
                foreach ($allowed_roles as $role) {
                    if (in_array($role, $current_user->roles)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Test WhatsApp connection
     */
    public function test_whatsapp_connection() {
        check_ajax_referer('educare_test_whatsapp', 'nonce');

        if (!$this->user_has_whatsapp_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $access_token = sanitize_text_field($_POST['access_token']);
        $phone_number_id = sanitize_text_field($_POST['phone_number_id']);

        if (empty($access_token) || empty($phone_number_id)) {
            wp_send_json_error('Access token and phone number ID are required');
        }

        // Test the connection by getting phone number details
        $url = "{$this->api_url}/{$phone_number_id}";
        $response = wp_remote_get($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            )
        ));

        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['error'])) {
            wp_send_json_error('WhatsApp API Error: ' . $data['error']['message']);
        }

        if (isset($data['id']) && isset($data['display_phone_number'])) {
            wp_send_json_success(array(
                'message' => 'WhatsApp connection successful',
                'phone_number' => $data['display_phone_number'],
                'verified_name' => $data['verified_name'] ?? 'Not verified'
            ));
        } else {
            wp_send_json_error('Invalid response from WhatsApp API');
        }
    }

    /**
     * Get parent WhatsApp number
     */
    public function get_parent_whatsapp() {
        check_ajax_referer('educare_get_parent_whatsapp', 'nonce');

        if (!$this->user_has_whatsapp_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $student_id));

        if (!$student) {
            wp_send_json_error('Student not found');
        }

        $whatsapp_number = $this->extract_parent_whatsapp($student);
        if (empty($whatsapp_number)) {
            wp_send_json_error('No WhatsApp number found for this student');
        }

        wp_send_json_success(array('whatsapp_number' => $whatsapp_number));
    }

    /**
     * Send single WhatsApp message
     */
    public function send_single_whatsapp() {
        check_ajax_referer('educare_send_single_whatsapp', 'nonce');

        if (!$this->user_has_whatsapp_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        $whatsapp_number = isset($_POST['whatsapp_number']) ? sanitize_text_field($_POST['whatsapp_number']) : '';

        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        if (empty($whatsapp_number)) {
            wp_send_json_error('WhatsApp number is required');
        }

        try {
            global $wpdb;
            $table = $wpdb->prefix . 'educare_results';
            $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $student_id));

            if (!$student) {
                wp_send_json_error('Student not found');
            }

            if (function_exists('educare_result_row_is_payment_blacklisted') && educare_result_row_is_payment_blacklisted($student)) {
                $msg = function_exists('educare_get_payment_blacklist_message')
                    ? educare_get_payment_blacklist_message()
                    : 'This student is blocked due to outstanding fees.';
                wp_send_json_error($msg);
            }

            // Generate PDF if not exists
            $pdf_path = $this->get_student_pdf_path($student);
            if (!$pdf_path) {
                $result = $this->generate_student_pdf($student);
                if (!$result['success']) {
                    throw new Exception('Failed to generate PDF: ' . $result['message']);
                }
                $pdf_path = $result['file_path'];
            }

            // Prepare WhatsApp message
            $message = $this->prepare_whatsapp_message($student);
            
            // Send WhatsApp message with PDF
            $result = $this->send_whatsapp_message($whatsapp_number, $message, $pdf_path);

            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => "WhatsApp message sent successfully to {$whatsapp_number}",
                    'whatsapp_id' => $result['whatsapp_id']
                ));
            } else {
                throw new Exception($result['error']);
            }

        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * Send bulk WhatsApp messages
     */
    public function send_bulk_whatsapp() {
        check_ajax_referer('educare_send_bulk_whatsapp', 'nonce');

        if (!$this->user_has_whatsapp_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_ids = isset($_POST['student_ids']) ? array_map('intval', $_POST['student_ids']) : array();
        if (empty($student_ids)) {
            wp_send_json_error('No students selected');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        $placeholders = implode(',', array_fill(0, count($student_ids), '%d'));
        $students = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE id IN ($placeholders)", $student_ids));

        if (empty($students)) {
            wp_send_json_error('No students found');
        }

        if (function_exists('educare_result_row_is_payment_blacklisted')) {
            $students = array_values(array_filter($students, function ($student) {
                return !educare_result_row_is_payment_blacklisted($student);
            }));
            if (empty($students)) {
                wp_send_json_error('All selected students are blocked due to outstanding fees.');
            }
        }

        $success_count = 0;
        $error_count = 0;
        $error_messages = array();

        foreach ($students as $student) {
            try {
                $whatsapp_number = $this->extract_parent_whatsapp($student);
                if (empty($whatsapp_number)) {
                    $error_count++;
                    $error_messages[] = "No WhatsApp number found for {$student->Name}";
                    continue;
                }

                // Generate PDF if not exists
                $pdf_path = $this->get_student_pdf_path($student);
                if (!$pdf_path) {
                    $result = $this->generate_student_pdf($student);
                    if (!$result['success']) {
                        throw new Exception('Failed to generate PDF: ' . $result['message']);
                    }
                    $pdf_path = $result['file_path'];
                }

                // Prepare WhatsApp message
                $message = $this->prepare_whatsapp_message($student);
                
                // Send WhatsApp message
                $result = $this->send_whatsapp_message($whatsapp_number, $message, $pdf_path);

                if ($result['success']) {
                    $success_count++;
                    error_log("Successfully sent WhatsApp message to {$whatsapp_number} for student {$student->Name}");
                } else {
                    throw new Exception($result['error']);
                }

            } catch (Exception $e) {
                $error_count++;
                $error_messages[] = "Error sending WhatsApp to {$student->Name}: " . $e->getMessage();
                error_log('WhatsApp Error for ' . $student->Name . ': ' . $e->getMessage());
            }

            // Add delay to prevent rate limiting
            usleep(500000); // 0.5 second delay
        }

        wp_send_json_success(array(
            'success_count' => $success_count,
            'error_count' => $error_count,
            'error_messages' => $error_messages,
            'message' => "WhatsApp messages sent: {$success_count} successful, {$error_count} failed"
        ));
    }

    /**
     * Send WhatsApp message with PDF attachment
     */
    private function send_whatsapp_message($phone_number, $message, $pdf_path = null) {
        if (empty($this->access_token) || empty($this->phone_number_id)) {
            return array('success' => false, 'error' => 'WhatsApp not configured');
        }

        // Format phone number (remove + and add country code if needed)
        $formatted_number = $this->format_phone_number($phone_number);

        $url = "{$this->api_url}/{$this->phone_number_id}/messages";
        
        $data = array(
            'messaging_product' => 'whatsapp',
            'to' => $formatted_number,
            'type' => 'template',
            'template' => array(
                'name' => 'student_result_notification',
                'language' => array(
                    'code' => 'en'
                ),
                'components' => array()
            )
        );

        // Add text component with message
        $data['template']['components'][] = array(
            'type' => 'body',
            'parameters' => array(
                array(
                    'type' => 'text',
                    'text' => $message
                )
            )
        );

        // Add PDF document if available
        if ($pdf_path && file_exists($pdf_path)) {
            // First upload the document
            $upload_result = $this->upload_whatsapp_document($pdf_path);
            if ($upload_result['success']) {
                $data['template']['components'][] = array(
                    'type' => 'document',
                    'document' => array(
                        'id' => $upload_result['id'],
                        'caption' => 'Student Result Report'
                    )
                );
            }
        }

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));

        if (is_wp_error($response)) {
            return array('success' => false, 'error' => $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        if (isset($result['error'])) {
            return array('success' => false, 'error' => $result['error']['message']);
        }

        if (isset($result['messages'][0]['id'])) {
            return array('success' => true, 'whatsapp_id' => $result['messages'][0]['id']);
        }

        return array('success' => false, 'error' => 'Unknown response from WhatsApp API');
    }

    /**
     * Upload document to WhatsApp
     */
    private function upload_whatsapp_document($file_path) {
        $url = "{$this->api_url}/{$this->phone_number_id}/media";
        
        $boundary = wp_generate_password(24);
        
        $body = '';
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"messaging_product\"\r\n\r\n";
        $body .= "whatsapp\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . basename($file_path) . "\"\r\n";
        $body .= "Content-Type: application/pdf\r\n\r\n";
        $body .= file_get_contents($file_path) . "\r\n";
        $body .= "--{$boundary}--\r\n";

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type' => 'multipart/form-data; boundary=' . $boundary
            ),
            'body' => $body
        ));

        if (is_wp_error($response)) {
            return array('success' => false, 'error' => $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        if (isset($result['error'])) {
            return array('success' => false, 'error' => $result['error']['message']);
        }

        if (isset($result['id'])) {
            return array('success' => true, 'id' => $result['id']);
        }

        return array('success' => false, 'error' => 'Failed to upload document');
    }

    /**
     * Prepare WhatsApp message content
     */
    private function prepare_whatsapp_message($student) {
        $template = get_option('educare_whatsapp_message_template', '');
        
        if (empty($template)) {
            $template = "Dear Parent,\n\nYour child {student_name} has received their {exam} results for {class} ({year}).\n\nPlease find the detailed result report attached.\n\nBest regards,\n{school_name}";
        }

        // Get school name
        $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
            if ($banner && isset($banner->title) && $banner->title) {
                $school_name = $banner->title;
            }
        }

        // Replace placeholders
        $message = str_replace(
            array('{student_name}', '{class}', '{year}', '{exam}', '{school_name}', '{date}'),
            array($student->Name, $student->Class, $student->Year, $student->Exam, $school_name, date('F j, Y')),
            $template
        );

        return $message;
    }

    /**
     * Extract parent WhatsApp number from student details
     */
    private function extract_parent_whatsapp($student) {
        $details = json_decode($student->Details, true);
        
        // Look for WhatsApp number in various fields
        $whatsapp_fields = array('whatsapp', 'whatsapp_number', 'parent_whatsapp', 'phone', 'mobile', 'contact');
        
        foreach ($whatsapp_fields as $field) {
            if (isset($details[$field]) && !empty($details[$field])) {
                $number = $details[$field];
                // Clean the number
                $number = preg_replace('/[^0-9+]/', '', $number);
                if (!empty($number)) {
                    return $number;
                }
            }
        }

        return '';
    }

    /**
     * Format phone number for WhatsApp API
     */
    private function format_phone_number($phone_number) {
        // Remove all non-numeric characters except +
        $number = preg_replace('/[^0-9+]/', '', $phone_number);
        
        // If number doesn't start with +, assume it's a local number and add country code
        if (!str_starts_with($number, '+')) {
            // Default to +234 (Nigeria) - you can make this configurable
            $country_code = get_option('educare_whatsapp_country_code', '+234');
            $number = $country_code . $number;
        }
        
        return $number;
    }

    /**
     * Get student PDF path (reuse from main admin class)
     */
    private function get_student_pdf_path($student) {
        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs/';
        
        if (!file_exists($pdf_dir)) {
            wp_mkdir_p($pdf_dir);
        }
        
        $filename = 'result_' . sanitize_file_name($student->Name) . '_' . $student->id . '.pdf';
        $pdf_path = $pdf_dir . $filename;
        
        return file_exists($pdf_path) ? $pdf_path : false;
    }

    /**
     * Generate student PDF (reuse from main admin class)
     */
    private function generate_student_pdf($student) {
        // Get the global admin instance to reuse PDF generation
        global $educare_results_emailer_admin;
        if ($educare_results_emailer_admin) {
            return $educare_results_emailer_admin->generate_student_pdf($student);
        }
        
        return array('success' => false, 'message' => 'Admin class not available');
    }

    /**
     * Get WhatsApp settings for admin display
     */
    public function get_whatsapp_settings() {
        return array(
            'enabled' => get_option('educare_whatsapp_enabled', '0'),
            'access_token' => get_option('educare_whatsapp_access_token', ''),
            'phone_number_id' => get_option('educare_whatsapp_phone_number_id', ''),
            'business_account_id' => get_option('educare_whatsapp_business_account_id', ''),
            'message_template' => get_option('educare_whatsapp_message_template', ''),
            'country_code' => get_option('educare_whatsapp_country_code', '+234')
        );
    }
} 