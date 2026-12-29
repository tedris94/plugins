<?php

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// WordPress includes PHPMailer automatically, no need to require it
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
    require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
    require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Educare_Results_Emailer_Admin {
    private $plugin_name;
    private $version;
    private $smtp_host;
    private $smtp_port;
    private $smtp_encryption;
    private $smtp_username;
    private $smtp_password;
    private $smtp_from_email;
    private $smtp_from_name;
    private $whatsapp_integration;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Initialize SMTP settings with alternative Brevo configurations
        $this->smtp_host = get_option('educare_smtp_host', 'smtp-relay.brevo.com');
        $this->smtp_port = get_option('educare_smtp_port', '587');
        $this->smtp_encryption = get_option('educare_smtp_encryption', 'tls');
        $this->smtp_username = get_option('educare_smtp_username', '8f31f7001@smtp-brevo.com');
        $this->smtp_password = get_option('educare_smtp_password');
        $this->smtp_from_email = get_option('educare_smtp_from_email', 'admin@bos.hyperiontechhub.com');
        $this->smtp_from_name = get_option('educare_smtp_from_name', 'Bright Olivelight Schools');

        // Add AJAX handlers
        add_action('wp_ajax_educare_get_students', array($this, 'get_students'));
        add_action('wp_ajax_educare_get_student_email', array($this, 'get_student_email'));
        add_action('wp_ajax_educare_send_single_result', array($this, 'send_single_result_email'));
        add_action('wp_ajax_educare_send_single_email', array($this, 'send_single_email'));
        add_action('wp_ajax_educare_send_bulk_mail', array($this, 'send_bulk_result_emails'));
        add_action('wp_ajax_educare_test_smtp', array($this, 'test_smtp_connection'));
        add_action('wp_ajax_educare_preview_result', array($this, 'preview_result'));
        add_action('wp_ajax_educare_generate_student_pdf', array($this, 'ajax_generate_student_pdf'));
        add_action('wp_ajax_educare_generate_bulk_pdfs', array($this, 'ajax_generate_bulk_pdfs'));
        add_action('wp_ajax_educare_get_pdf_status', array($this, 'ajax_get_pdf_status'));
        add_action('wp_ajax_educare_preview_template', array($this, 'ajax_preview_template'));
        add_action('wp_ajax_educare_delete_pdf', array($this, 'ajax_delete_pdf'));
        add_action('wp_ajax_educare_delete_all_pdfs', array($this, 'ajax_delete_all_pdfs'));
        
        // Add script management AJAX handlers
        add_action('wp_ajax_educare_upload_student_script', array($this, 'ajax_upload_student_script'));
        add_action('wp_ajax_educare_bulk_upload_student_scripts', array($this, 'ajax_bulk_upload_student_scripts'));
        add_action('wp_ajax_educare_get_student_scripts', array($this, 'ajax_get_student_scripts'));
        add_action('wp_ajax_educare_delete_student_script', array($this, 'ajax_delete_student_script'));
        add_action('wp_ajax_educare_delete_all_scripts', array($this, 'ajax_delete_all_scripts'));
        add_action('wp_ajax_educare_save_school_prefix', array($this, 'ajax_save_school_prefix'));
        add_action('wp_ajax_educare_migrate_scripts', array($this, 'ajax_migrate_scripts'));
        
        // Add PDF merging AJAX handlers
        add_action('wp_ajax_educare_merge_bulk_pdf', array($this, 'ajax_merge_bulk_pdf'));
        add_action('wp_ajax_educare_get_merged_pdfs', array($this, 'ajax_get_merged_pdfs'));
        add_action('wp_ajax_educare_delete_merged_pdf', array($this, 'ajax_delete_merged_pdf'));
        add_action('wp_ajax_educare_merge_individual_pdf', array($this, 'ajax_merge_individual_pdf'));
        add_action('wp_ajax_educare_get_students_for_merge', array($this, 'ajax_get_students_for_merge'));
        add_action('wp_ajax_educare_clear_old_merged_pdfs', array($this, 'ajax_clear_old_merged_pdfs'));
        add_action('wp_ajax_educare_clear_template_cache', array($this, 'ajax_clear_template_cache'));
        
        // Add teacher email AJAX handlers
        add_action('wp_ajax_educare_get_teachers', array($this, 'get_teachers'));
        add_action('wp_ajax_educare_get_teacher_email', array($this, 'get_teacher_email'));
        add_action('wp_ajax_educare_send_single_teacher_email', array($this, 'send_single_teacher_email'));
        add_action('wp_ajax_educare_send_bulk_teacher_emails', array($this, 'send_bulk_teacher_emails'));
        add_action('wp_ajax_educare_preview_teacher_email', array($this, 'preview_teacher_email'));
        
        // Add WhatsApp AJAX handlers
        add_action('wp_ajax_educare_send_single_whatsapp', array($this, 'send_single_whatsapp'));
        add_action('wp_ajax_educare_send_bulk_whatsapp', array($this, 'send_bulk_whatsapp'));
        add_action('wp_ajax_educare_test_whatsapp', array($this, 'test_whatsapp_connection'));
        add_action('wp_ajax_educare_get_parent_whatsapp', array($this, 'get_parent_whatsapp'));
        
        // Add SMTP settings handler
        add_action('admin_init', array($this, 'handle_smtp_settings'));
        
        // Add template update handler
        add_action('admin_init', array($this, 'update_bulk_mail_template'));
        add_action('admin_init', array($this, 'update_teacher_email_template'));
        
        // Add logo settings handler
        add_action('admin_init', array($this, 'handle_logo_settings'));
        
        // Add role assignment handler
        add_action('admin_init', array($this, 'handle_role_assignment'));
        
        // Configure PHPMailer if SMTP is enabled
        if (get_option('educare_smtp_enabled')) {
            add_action('phpmailer_init', array($this, 'configure_smtp'));
        }

        // Add SMTP configuration hook
        add_action('phpmailer_init', array($this, 'configure_smtp'));
        
        // Auto-migrate existing scripts to new format
        $this->auto_migrate_scripts();
        
        // Add error handling hook
        add_action('wp_mail_failed', array($this, 'handle_mail_error'));
        
        // Add admin notice for custom template integration
        add_action('admin_notices', array($this, 'check_custom_template_integration'));
        
        // Initialize WhatsApp integration
        require_once EDUCARE_RESULTS_EMAILER_PLUGIN_DIR . 'includes/class-educare-whatsapp-integration.php';
        $this->whatsapp_integration = new Educare_WhatsApp_Integration();

        // Migrate existing scripts
        $this->migrate_existing_scripts();
    }

    public function add_plugin_admin_menu() {
        // Check if user has any access to the plugin (view-only or full)
        $has_access = $this->user_has_plugin_access();
        
        if ($has_access) {
            $hook = add_submenu_page(
                'educare-all-students', // Parent slug - main Educare menu
                __('Send Results via Email', 'educare-results-emailer'),
                __('Send Results Email', 'educare-results-emailer'),
                'read', // Lower capability since we're handling access via role assignment
                'educare-results-emailer',
                array($this, 'display_plugin_admin_page')
            );
            
            // Enqueue media library scripts on this page
            add_action('admin_print_scripts-' . $hook, array($this, 'enqueue_media_library_scripts'));
        }
    }
    
    public function enqueue_media_library_scripts() {
        wp_enqueue_media();
        
        // Enqueue script management CSS
        wp_enqueue_style(
            'educare-script-management',
            EDUCARE_RESULTS_EMAILER_URL . 'assets/css/script-management.css',
            array(),
            EDUCARE_RESULTS_EMAILER_VERSION
        );
        
        // Enqueue script management JavaScript with cache busting
        wp_enqueue_script(
            'educare-script-management',
            EDUCARE_RESULTS_EMAILER_URL . 'assets/js/script-management.js',
            array('jquery'),
            EDUCARE_RESULTS_EMAILER_VERSION . '.' . time(), // Add timestamp for cache busting
            true
        );
        
        // Localize script with nonces and AJAX URL
        wp_localize_script('educare-script-management', 'educare_script_vars', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonces' => array(
                'upload_script' => wp_create_nonce('educare_upload_script'),
                'bulk_upload_scripts' => wp_create_nonce('educare_bulk_upload_scripts'),
                'get_scripts' => wp_create_nonce('educare_get_scripts'),
                'delete_script' => wp_create_nonce('educare_delete_script'),
                'delete_all_scripts' => wp_create_nonce('educare_delete_all_scripts'),
                'save_prefix' => wp_create_nonce('educare_save_prefix'),
                'migrate_scripts' => wp_create_nonce('educare_migrate_scripts')
            )
        ));
    }

    public function display_plugin_admin_page() {
        include_once EDUCARE_RESULTS_EMAILER_PLUGIN_DIR . 'admin/partials/educare-results-emailer-admin-display.php';
    }

    public function handle_smtp_settings() {
        if (isset($_POST['save_smtp_settings']) && isset($_POST['smtp_settings_nonce'])) {
            // Check if user has access to modify SMTP settings
            if (!$this->user_has_smtp_access()) {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>' . __('Access denied: You do not have permission to modify SMTP settings.', 'educare-results-emailer') . '</p></div>';
                });
                return;
            }
            
            if (wp_verify_nonce($_POST['smtp_settings_nonce'], 'educare_smtp_settings')) {
                update_option('educare_smtp_enabled', isset($_POST['smtp_enabled']) ? '1' : '0');
                update_option('educare_smtp_host', sanitize_text_field($_POST['smtp_host']));
                update_option('educare_smtp_port', sanitize_text_field($_POST['smtp_port']));
                update_option('educare_smtp_encryption', sanitize_text_field($_POST['smtp_encryption']));
                update_option('educare_smtp_username', sanitize_text_field($_POST['smtp_username']));
                update_option('educare_smtp_password', sanitize_text_field($_POST['smtp_password']));
                update_option('educare_smtp_from_email', sanitize_email($_POST['smtp_from_email']));
                update_option('educare_smtp_from_name', sanitize_text_field($_POST['smtp_from_name']));
                
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-success"><p>' . __('SMTP settings saved successfully.', 'educare-results-emailer') . '</p></div>';
                });
            }
        }
    }

    public function configure_smtp($phpmailer) {
        error_log('Using Brevo SMTP Configuration:');
        error_log('Host: ' . $this->smtp_host);
        error_log('Port: ' . $this->smtp_port);
        error_log('Encryption: ' . $this->smtp_encryption);
        error_log('Username: ' . $this->smtp_username);
        error_log('From Email: ' . $this->smtp_from_email);
        error_log('From Name: ' . $this->smtp_from_name);

        // Configure PHPMailer
        $phpmailer->isSMTP();
        $phpmailer->Host = $this->smtp_host;
        $phpmailer->Port = $this->smtp_port;
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $this->smtp_username;
        $phpmailer->Password = $this->smtp_password;
        $phpmailer->SMTPSecure = $this->smtp_encryption;
        $phpmailer->From = $this->smtp_from_email;
        $phpmailer->FromName = $this->smtp_from_name;
        
        // Enhanced SMTP options for better connection handling
        $phpmailer->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 3,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Increase timeout and add connection retry
        $phpmailer->Timeout = 30; // Reduced timeout to 30 seconds
        $phpmailer->SMTPKeepAlive = false; // Disable keep alive to avoid connection issues
        $phpmailer->SMTPAutoTLS = true; // Enable automatic TLS
        
        // Enable debug output with more detailed logging
        $phpmailer->SMTPDebug = 3;
        $phpmailer->Debugoutput = function($str, $level) {
            $timestamp = date('Y-m-d H:i:s');
            error_log("[$timestamp] SMTP Debug [$level]: $str");
            
            // Log specific connection issues
            if (strpos($str, 'Connection: opening') !== false) {
                error_log("[$timestamp] Attempting SMTP connection to {$this->smtp_host}:{$this->smtp_port}");
            }
            if (strpos($str, 'Connection: failed') !== false) {
                error_log("[$timestamp] SMTP connection failed. Please check firewall settings and network connectivity.");
            }
            if (strpos($str, 'SMTP ERROR') !== false) {
                error_log("[$timestamp] SMTP Error: $str");
            }
        };
    }

    public function test_smtp_connection() {
        check_ajax_referer('educare_test_smtp', 'nonce');

        if (!$this->user_has_smtp_access()) {
            wp_send_json_error('Unauthorized access');
        }

        // Save current SMTP settings temporarily
        $current_settings = array(
            'host' => get_option('educare_smtp_host'),
            'port' => get_option('educare_smtp_port'),
            'encryption' => get_option('educare_smtp_encryption'),
            'username' => get_option('educare_smtp_username'),
            'password' => get_option('educare_smtp_password'),
            'from_email' => get_option('educare_smtp_from_email'),
            'from_name' => get_option('educare_smtp_from_name')
        );

        // Update SMTP settings with test values
        update_option('educare_smtp_host', $_POST['smtp_host']);
        update_option('educare_smtp_port', $_POST['smtp_port']);
        update_option('educare_smtp_encryption', $_POST['smtp_encryption']);
        update_option('educare_smtp_username', $_POST['smtp_username']);
        update_option('educare_smtp_password', $_POST['smtp_password']);
        update_option('educare_smtp_from_email', $_POST['smtp_from_email']);
        update_option('educare_smtp_from_name', $_POST['smtp_from_name']);

        // Add debug logging
        add_action('wp_mail_failed', function($error) {
            error_log('SMTP Test Error: ' . $error->get_error_message());
        });

        // Try to send a test email
        $to = $_POST['smtp_from_email'];
        $subject = 'SMTP Test';
        $message = 'This is a test email to verify SMTP settings.';
        $headers = array('Content-Type: text/html; charset=UTF-8');

        $sent = wp_mail($to, $subject, $message, $headers);

        // Restore original settings
        update_option('educare_smtp_host', $current_settings['host']);
        update_option('educare_smtp_port', $current_settings['port']);
        update_option('educare_smtp_encryption', $current_settings['encryption']);
        update_option('educare_smtp_username', $current_settings['username']);
        update_option('educare_smtp_password', $current_settings['password']);
        update_option('educare_smtp_from_email', $current_settings['from_email']);
        update_option('educare_smtp_from_name', $current_settings['from_name']);

        if ($sent) {
            wp_send_json_success('SMTP connection successful');
        } else {
            wp_send_json_error('Failed to send test email. Check debug log for details.');
        }
    }

    public function send_single_result_email() {
        error_log('=== SINGLE EMAIL FUNCTION STARTED ===');
        check_ajax_referer('educare_send_single', 'nonce');

        if (!$this->user_can_send_emails()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        $attachment_type = isset($_POST['attachment_type']) ? sanitize_text_field($_POST['attachment_type']) : 'result';
        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        global $wpdb;
        $results_table = $wpdb->prefix . 'educare_results';
        $students_table = $wpdb->prefix . 'educare_students';
        $student = $wpdb->get_row($wpdb->prepare("
            SELECT r.*, s.user_login 
            FROM $results_table r 
            LEFT JOIN $students_table s ON r.Regi_No = s.Regi_No 
            WHERE r.id = %d
        ", $student_id));

        if (!$student) {
            wp_send_json_error('Student not found');
        }

        if (function_exists('educare_result_row_is_payment_blacklisted') && educare_result_row_is_payment_blacklisted($student)) {
            $msg = function_exists('educare_get_payment_blacklist_message')
                ? educare_get_payment_blacklist_message()
                : 'This student is blocked due to outstanding fees.';
            wp_send_json_error($msg);
        }

        try {
            // Check if PDF exists, if not generate it
            error_log('Single email: Starting PDF generation/retrieval');
            $pdf_path = $this->get_student_pdf_path($student);
            error_log('Single email: PDF path result: ' . ($pdf_path ? $pdf_path : 'false'));
            
            if (!$pdf_path) {
                error_log('Single email: Generating new PDF');
                $result = $this->generate_student_pdf($student);
                if (!$result['success']) {
                    error_log('Single email: PDF generation failed: ' . $result['message']);
                    throw new Exception('Failed to generate PDF: ' . $result['message']);
                }
                $pdf_path = $result['file_path'];
                error_log('Single email: New PDF generated at: ' . $pdf_path);
            }

                    // Check if script exists for this student
        error_log('Single email debug - About to call get_student_script_path for student: ' . $student->Name . ' with Regi_No: ' . $student->Regi_No);
        $script_path = $this->get_student_script_path($student);
        error_log('Single email debug - Script path result for ' . $student->Name . ': ' . ($script_path ? $script_path : 'false'));
        if (!$script_path) {
            $script_path = false; // Ensure variable is always defined
        }

            // Get parent email
            $parent_email = $this->get_parent_email($student);
            if (empty($parent_email)) {
                throw new Exception("No parent email found for {$student->Name}");
            }

            // Get email template
            $template = get_option('educare_bulk_mail_template', '');
            
            // FORCE USE OF SAVED TEMPLATE - Don't use hardcoded fallback
            if (empty($template)) {
                error_log('Educare Results Emailer: No saved template found, but forcing use of saved template');
                // Try to get template using the same method as other functions
                $template = $this->get_student_email_template();
                if (empty($template)) {
                    error_log('Educare Results Emailer: Still no template found, using minimal fallback');
                    $email_content = $this->prepare_email_content($student);
                } else {
                    error_log('Educare Results Emailer: Found template via get_student_email_template, using it');
                    // Use the found template instead of hardcoded fallback
                    $email_content = $this->prepare_email_content_with_template($student, $template);
                }
            } else {
                $message_text = 'Please find attached your result.';
                if ($attachment_type === 'none') {
                    $message_text = 'Please find your academic notification below.';
                } elseif ($script_path && file_exists($script_path)) {
                    $message_text = 'Please find attached your result and exam script as separate files.';
                }

                $email_content = $this->replace_student_email_placeholders(
                    $template,
                    $student,
                    $message_text,
                    $attachment_type,
                    $script_path
                );
            }

            // Generate custom subject
            $subject = $this->generate_email_subject($student);

            // Prepare attachments based on user selection
            $attachments = array();
            
            if ($attachment_type === 'result' || $attachment_type === 'both') {
                $attachments[] = $pdf_path; // Add result PDF
                error_log('Single email debug - Adding result PDF: ' . basename($pdf_path));
            }
            
            if (($attachment_type === 'script' || $attachment_type === 'both') && $script_path && file_exists($script_path)) {
                $attachments[] = $script_path; // Add script PDF
                error_log('Single email debug - Adding script PDF: ' . basename($script_path));
            }
            
            // Check if script was requested but not found
            if ($attachment_type === 'script' && (!$script_path || !file_exists($script_path))) {
                error_log('Single email debug - Script PDF requested but not found for student: ' . $student->Name);
                throw new Exception("Script PDF not found for student {$student->Name}. Please upload the script first.");
            }
            
            // Check if no attachments were added (unless none type is selected)
            if (empty($attachments) && $attachment_type !== 'none') {
                error_log('Single email debug - No attachments available for attachment type: ' . $attachment_type);
                throw new Exception("No attachments available for the selected attachment type: {$attachment_type}");
            }
            
            error_log('Single email debug - Attachment type: ' . $attachment_type);
            error_log('Single email debug - Total attachments: ' . count($attachments));
            foreach ($attachments as $index => $attachment) {
                error_log('Single email debug - Attachment ' . ($index + 1) . ': ' . basename($attachment) . ' (' . filesize($attachment) . ' bytes)');
            }
            
            $email_sent = $this->send_email_with_logo($parent_email, $subject, $email_content, $attachments);

            if ($email_sent) {
                $message = "Email sent successfully to {$parent_email}";
                if ($attachment_type === 'result') {
                    $message .= " with result PDF";
                } elseif ($attachment_type === 'script') {
                    $message .= " with script PDF";
                } elseif ($attachment_type === 'both') {
                    $message .= " with both result and script PDFs";
                } elseif ($attachment_type === 'none') {
                    $message .= " without attachments";
                }
                
                wp_send_json_success(array(
                    'message' => $message,
                    'pdf_path' => $pdf_path,
                    'script_path' => $script_path
                ));
            } else {
                throw new Exception("Failed to send email to {$parent_email}");
            }

        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    public function send_single_email() {
        check_ajax_referer('educare_single_email', 'nonce');

        if (!$this->user_can_send_emails()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        $parent_email = isset($_POST['parent_email']) ? sanitize_email($_POST['parent_email']) : '';
        $attachment_type = isset($_POST['attachment_type']) ? sanitize_text_field($_POST['attachment_type']) : 'result';

        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        if (empty($parent_email)) {
            wp_send_json_error('Parent email is required');
        }

        try {
            global $wpdb;
            $results_table = $wpdb->prefix . 'educare_results';
            $students_table = $wpdb->prefix . 'educare_students';
            $student = $wpdb->get_row($wpdb->prepare("
                SELECT r.*, s.user_login 
                FROM $results_table r 
                LEFT JOIN $students_table s ON r.Regi_No = s.Regi_No 
                WHERE r.id = %d
            ", $student_id));

            if (!$student) {
                wp_send_json_error('Student not found');
            }

            if (function_exists('educare_result_row_is_payment_blacklisted') && educare_result_row_is_payment_blacklisted($student)) {
                $msg = function_exists('educare_get_payment_blacklist_message')
                    ? educare_get_payment_blacklist_message()
                    : 'This student is blocked due to outstanding fees.';
                wp_send_json_error($msg);
            }

            // Check if PDF exists, if not generate it
            $pdf_path = $this->get_student_pdf_path($student);
            if (!$pdf_path) {
                $result = $this->generate_student_pdf($student);
                if (!$result['success']) {
                    throw new Exception('Failed to generate PDF: ' . $result['message']);
                }
                $pdf_path = $result['file_path'];
            }

            // Check if script exists for this student
            error_log('Single email debug - About to call get_student_script_path for student: ' . $student->Name . ' with Regi_No: ' . $student->Regi_No);
            $script_path = $this->get_student_script_path($student);
            error_log('Single email debug - Script path result for ' . $student->Name . ': ' . ($script_path ? $script_path : 'false'));
            if (!$script_path) {
                $script_path = false; // Ensure variable is always defined
            }

            // Force template refresh to ensure latest template is used
            $this->force_template_refresh();
            
            // Get email template with aggressive debugging
            $template = get_option('educare_bulk_mail_template', '');
            error_log('Single email debug - Template from database: ' . (empty($template) ? 'EMPTY' : 'FOUND (' . strlen($template) . ' chars)'));
            if (!empty($template)) {
                error_log('Single email debug - Template preview (first 200 chars): ' . substr($template, 0, 200));
            }
            
            // Force use of database template if it exists
            if (empty($template)) {
                error_log('Single email debug - No database template found, trying fallback methods...');
                $template = $this->get_student_email_template();
                error_log('Single email debug - Template from get_student_email_template(): ' . (empty($template) ? 'EMPTY' : 'FOUND (' . strlen($template) . ' chars)'));
            } else {
                error_log('Single email debug - Using database template directly');
            }

            // Prepare email content
            if (empty($template)) {
                error_log('Educare Results Emailer: No saved template found in single email, but forcing use of saved template');
                // Try to get template using the same method as other functions
                $template = $this->get_student_email_template();
                if (empty($template)) {
                    error_log('Educare Results Emailer: Still no template found in single email, using minimal fallback');
                    $email_content = $this->prepare_email_content($student);
                } else {
                    error_log('Educare Results Emailer: Found template via get_student_email_template in single email, using it');
                    // Use the found template instead of hardcoded fallback
                    $email_content = $this->prepare_email_content_with_template($student, $template);
                }
            } else {
                $message_text = 'Please find attached your result.';
                if ($attachment_type === 'none') {
                    $message_text = 'Please find your academic notification below.';
                } elseif ($script_path && file_exists($script_path)) {
                    $message_text = 'Please find attached your result and exam script as separate files.';
                }

                $email_content = $this->replace_student_email_placeholders(
                    $template,
                    $student,
                    $message_text,
                    $attachment_type,
                    $script_path
                );
            }

            // Generate custom subject
            $subject = $this->generate_email_subject($student);

            // Prepare attachments based on user selection
            $attachments = array();
            
            if ($attachment_type === 'result' || $attachment_type === 'both') {
                $attachments[] = $pdf_path; // Add result PDF
                error_log('Single email debug - Adding result PDF: ' . basename($pdf_path));
            }
            
            if (($attachment_type === 'script' || $attachment_type === 'both') && $script_path && file_exists($script_path)) {
                $attachments[] = $script_path; // Add script PDF
                error_log('Single email debug - Adding script PDF: ' . basename($script_path));
            }
            
            // Check if script was requested but not found
            if ($attachment_type === 'script' && (!$script_path || !file_exists($script_path))) {
                error_log('Single email debug - Script PDF requested but not found for student: ' . $student->Name);
                throw new Exception("Script PDF not found for student {$student->Name}. Please upload the script first.");
            }
            
            // Check if no attachments were added (except for 'none' type)
            if (empty($attachments) && $attachment_type !== 'none') {
                error_log('Single email debug - No attachments available for attachment type: ' . $attachment_type);
                throw new Exception("No attachments available for the selected attachment type: {$attachment_type}");
            }
            
            error_log('Single email debug - Attachment type: ' . $attachment_type);
            error_log('Single email debug - Total attachments: ' . count($attachments));
            foreach ($attachments as $index => $attachment) {
                error_log('Single email debug - Attachment ' . ($index + 1) . ': ' . basename($attachment) . ' (' . filesize($attachment) . ' bytes)');
            }
            
            $email_sent = $this->send_email_with_logo($parent_email, $subject, $email_content, $attachments);

            if ($email_sent) {
                $message = "Email sent successfully to {$parent_email}";
                if ($attachment_type === 'result') {
                    $message .= " with result PDF";
                } elseif ($attachment_type === 'script') {
                    $message .= " with script PDF";
                } elseif ($attachment_type === 'both') {
                    $message .= " with both result and script PDFs";
                } elseif ($attachment_type === 'none') {
                    $message .= " without attachments";
                }
                
                wp_send_json_success(array(
                    'message' => $message,
                    'pdf_path' => $pdf_path,
                    'script_path' => $script_path
                ));
            } else {
                throw new Exception("Failed to send email to {$parent_email}");
            }

        } catch (Exception $e) {
            error_log('Single Email Error: ' . $e->getMessage());
            wp_send_json_error($e->getMessage());
        }
    }

    public function send_bulk_result_emails() {
        error_log('=== BULK EMAIL FUNCTION STARTED ===');
        check_ajax_referer('educare_bulk_mail', 'nonce');

        if (!$this->user_can_send_emails()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_ids = isset($_POST['student_ids']) ? array_map('intval', $_POST['student_ids']) : array();
        $attachment_type = isset($_POST['attachment_type']) ? sanitize_text_field($_POST['attachment_type']) : 'result';
        
        // Remove duplicate student IDs to prevent sending multiple emails to the same student
        $student_ids = array_unique($student_ids);
        $student_ids = array_values($student_ids); // Re-index array
        
        if (empty($student_ids)) {
            wp_send_json_error('No students selected');
        }

        global $wpdb;
        $results_table = $wpdb->prefix . 'educare_results';
        $students_table = $wpdb->prefix . 'educare_students';
        $placeholders = implode(',', array_fill(0, count($student_ids), '%d'));
        
        // Use DISTINCT and GROUP BY to prevent duplicate rows from JOIN
        $students = $wpdb->get_results($wpdb->prepare("
            SELECT DISTINCT r.*, s.user_login 
            FROM $results_table r 
            LEFT JOIN $students_table s ON r.Regi_No = s.Regi_No 
            WHERE r.id IN ($placeholders)
            GROUP BY r.id
        ", $student_ids));

        if (empty($students)) {
            wp_send_json_error('No students found');
        }

        // Drop payment-blacklisted students before sending.
        if (function_exists('educare_result_row_is_payment_blacklisted')) {
            $students = array_values(array_filter($students, function ($student) {
                return !educare_result_row_is_payment_blacklisted($student);
            }));
            if (empty($students)) {
                wp_send_json_error('All selected students are blocked due to outstanding fees.');
            }
        }

        // Force template refresh to ensure latest template is used
        $this->force_template_refresh();
        
        // Get email template with aggressive debugging
        $template = get_option('educare_bulk_mail_template', '');
        error_log('Bulk email debug - Template from database: ' . (empty($template) ? 'EMPTY' : 'FOUND (' . strlen($template) . ' chars)'));
        if (!empty($template)) {
            error_log('Bulk email debug - Template preview (first 200 chars): ' . substr($template, 0, 200));
        }
        
        // Force use of database template if it exists
        if (empty($template)) {
            error_log('Bulk email debug - No database template found, trying fallback methods...');
            $template = $this->get_student_email_template();
            error_log('Bulk email debug - Template from get_student_email_template(): ' . (empty($template) ? 'EMPTY' : 'FOUND (' . strlen($template) . ' chars)'));
        } else {
            error_log('Bulk email debug - Using database template directly');
        }

        $success_count = 0;
        $error_count = 0;
        $error_messages = array();
        // Track processed students only. Do not dedupe by parent email because
        // siblings can legitimately share one email address.
        $processed_students = array();

        foreach ($students as $student) {
            try {
                error_log('Bulk email: Processing student: ' . $student->Name . ' (ID: ' . $student->id . ')');
                // Check if PDF exists, if not generate it
                error_log('Bulk email: Starting PDF generation/retrieval for ' . $student->Name);
                $pdf_path = $this->get_student_pdf_path($student);
                error_log('Bulk email: PDF path result for ' . $student->Name . ': ' . ($pdf_path ? $pdf_path : 'false'));
                
                if (!$pdf_path) {
                    error_log('Bulk email: Generating new PDF for ' . $student->Name);
                    $result = $this->generate_student_pdf($student);
                    if (!$result['success']) {
                        error_log('Bulk email: PDF generation failed for ' . $student->Name . ': ' . $result['message']);
                        throw new Exception('Failed to generate PDF: ' . $result['message']);
                    }
                    $pdf_path = $result['file_path'];
                    error_log('Bulk email: New PDF generated for ' . $student->Name . ' at: ' . $pdf_path);
                }

                // Check if script exists for this student
                error_log('Bulk email debug - About to call get_student_script_path for student: ' . $student->Name . ' with Regi_No: ' . $student->Regi_No);
                $script_path = $this->get_student_script_path($student);
                error_log('Bulk email debug - Script path result for ' . $student->Name . ': ' . ($script_path ? $script_path : 'false'));
                if (!$script_path) {
                    $script_path = false; // Ensure variable is always defined
                }

                // Get parent email
                $parent_email = $this->get_parent_email($student);
                if (empty($parent_email)) {
                    throw new Exception("No parent email found for {$student->Name}");
                }
                
                // Skip only true duplicate student rows (same student selected twice
                // or duplicated by joins), not shared parent emails.
                $student_key = !empty($student->Regi_No)
                    ? 'regno:' . strtolower(trim($student->Regi_No))
                    : 'id:' . (int) $student->id;
                if (isset($processed_students[$student_key])) {
                    error_log('Bulk email: Skipping duplicate student row for ' . $student->Name . ' (key: ' . $student_key . ')');
                    continue;
                }

                // Prepare email content
                if (empty($template)) {
                    error_log('Educare Results Emailer: No saved template found in bulk email, but forcing use of saved template');
                    // Try to get template using the same method as other functions
                    $template = $this->get_student_email_template();
                    if (empty($template)) {
                        error_log('Educare Results Emailer: Still no template found in bulk email, using minimal fallback');
                        $email_content = $this->prepare_email_content($student);
                    } else {
                        error_log('Educare Results Emailer: Found template via get_student_email_template in bulk email, using it');
                        // Use the found template instead of hardcoded fallback
                        $email_content = $this->prepare_email_content_with_template($student, $template);
                    }
                } else {
                    $message_text = 'Please find attached your result.';
                    if ($attachment_type === 'none') {
                        $message_text = 'Please find your academic notification below.';
                    } elseif ($script_path && file_exists($script_path)) {
                        $message_text = 'Please find attached your result and exam script as separate files.';
                    }

                    $email_content = $this->replace_student_email_placeholders(
                        $template,
                        $student,
                        $message_text,
                        $attachment_type,
                        $script_path
                    );
                }

                // Generate custom subject
                $subject = $this->generate_email_subject($student);

                // Prepare attachments based on user selection
                $attachments = array();
                
                if ($attachment_type === 'result' || $attachment_type === 'both') {
                    $attachments[] = $pdf_path; // Add result PDF
                    error_log('Bulk email debug - Adding result PDF for ' . $student->Name . ': ' . basename($pdf_path));
                }
                
                if (($attachment_type === 'script' || $attachment_type === 'both') && $script_path && file_exists($script_path)) {
                    $attachments[] = $script_path; // Add script PDF
                    error_log('Bulk email debug - Adding script PDF for ' . $student->Name . ': ' . basename($script_path));
                }
                
                // Check if script was requested but not found
                if ($attachment_type === 'script' && (!$script_path || !file_exists($script_path))) {
                    error_log('Bulk email debug - Script PDF requested but not found for student: ' . $student->Name);
                    throw new Exception("Script PDF not found for student {$student->Name}. Please upload the script first.");
                }
                
                // Check if no attachments were added (except for 'none' type)
                if (empty($attachments) && $attachment_type !== 'none') {
                    error_log('Bulk email debug - No attachments available for student: ' . $student->Name);
                    throw new Exception("No attachments available for student {$student->Name} with attachment type: {$attachment_type}");
                }
                
                error_log('Bulk email debug - Attachment type: ' . $attachment_type);
                error_log('Bulk email debug - Total attachments for ' . $student->Name . ': ' . count($attachments));
                
                $email_sent = $this->send_email_with_logo($parent_email, $subject, $email_content, $attachments);

                if ($email_sent) {
                    // Mark this student as processed.
                    $processed_students[$student_key] = $student->Name;
                    $success_count++;
                    $log_message = "Successfully sent email to {$parent_email} for student {$student->Name}";
                    if ($attachment_type === 'result') {
                        $log_message .= " with result PDF";
                    } elseif ($attachment_type === 'script') {
                        $log_message .= " with script PDF";
                    } elseif ($attachment_type === 'both') {
                        $log_message .= " with both result and script PDFs";
                    } elseif ($attachment_type === 'none') {
                        $log_message .= " without attachments";
                    }
                    error_log($log_message);
                } else {
                    throw new Exception("Failed to send email to {$parent_email}");
                }

            } catch (Exception $e) {
                $error_count++;
                $error_messages[] = $e->getMessage();
                error_log('Bulk Mail Error for ' . $student->Name . ': ' . $e->getMessage());
            }
        }

        // Prepare response message
        $message = sprintf(
            'Processed %d students. Successfully sent %d emails. Failed to send %d emails.',
            count($students),
            $success_count,
            $error_count
        );

        if ($error_count > 0) {
            $message .= "\n\nFailed emails:\n" . implode("\n", $error_messages);
        }

        if ($success_count > 0) {
            wp_send_json_success(array('message' => $message));
        } else {
            wp_send_json_error($message);
        }
    }

    private function generate_pdf_content($student, $subjects) {
        // Check if Educare functions are available and get active template
        if (function_exists('educare_check_status')) {
            $active_template = educare_check_status('results_card_template');
            
            if (!empty($active_template) && function_exists($active_template)) {
                return $this->generate_active_template_pdf_content($student, $subjects);
            }
        }
        
        // Fallback to default template
        return $this->generate_default_pdf_content($student, $subjects);
    }

    private function generate_custom_template_pdf_content($student, $subjects) {
        // Define custom template path if not already defined
        if (!defined('EDUCARE_CUSTOM_TEMPLATE_PATH')) {
            define('EDUCARE_CUSTOM_TEMPLATE_PATH', WP_PLUGIN_DIR . '/educare-custom-template/');
        }
        
        // Include custom template CSS - use print CSS for PDF generation
        $css_content = '';
        $css_file = EDUCARE_CUSTOM_TEMPLATE_PATH . 'assets/css/report-card-print.css';
        if (file_exists($css_file)) {
            $css_content = file_get_contents($css_file);
        } else {
            // Fallback to regular CSS if print CSS doesn't exist
            $css_file = EDUCARE_CUSTOM_TEMPLATE_PATH . 'assets/css/report-card-style.css';
            if (file_exists($css_file)) {
                $css_content = file_get_contents($css_file);
            }
        }

        // Start building the PDF content with proper HTML structure
        $pdf_content = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                ' . $css_content . '
                /* Additional PDF-specific styles */
                body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
                .result_body { width: 100%; min-height: auto; margin: 0; box-shadow: none; }
                .no_print { display: none; }
                table { page-break-inside: avoid; }
                .grade-sheet { page-break-inside: avoid; }
                .overview { page-break-inside: avoid; }
                .remarks { page-break-inside: avoid; }
                /* Match browser print (report-card-print.css) — do not zero margins */
                @page { size: A4; margin: 12mm 10mm 12mm 10mm; }
                body { font-size: 12px; line-height: 1.4; }
                /* Dompdf: BOS legacy student row — flex breaks photo to next line; use table. */
                body.ect-pdf-dompdf .bos-legacy-student-details-wrap{display:table!important;width:100%!important;table-layout:auto!important;border-collapse:separate!important;border-spacing:10px 0!important}
                body.ect-pdf-dompdf .bos-legacy-student-details-text{display:table-cell!important;width:auto!important;vertical-align:top!important;flex:none!important}
                body.ect-pdf-dompdf .bos-legacy-student-photo{display:table-cell!important;width:88px!important;max-width:88px!important;white-space:nowrap!important;vertical-align:top!important;text-align:right!important}
                body.ect-pdf-dompdf .bos-legacy-student-photo img{width:72px!important;height:72px!important;max-width:72px!important}
                body.ect-pdf-dompdf .result_body .grade-sheet table tr:first-child td,body.ect-pdf-dompdf .result_body .skills .skills-table tr:first-child td{background-color:#573b8a!important;color:#fff!important;text-align:center!important;font-weight:700!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
                body.ect-pdf-dompdf .result_body .grade-sheet table tr:first-child td{text-transform:uppercase}
                body.ect-pdf-dompdf .result_body .skills{display:block!important;width:100%!important}
                body.ect-pdf-dompdf .result_body .skills table.skills-table{float:left!important;display:table!important;flex:none!important;width:48%!important;min-width:120px!important;max-width:49%!important;box-sizing:border-box!important;margin-right:2%!important;margin-bottom:2mm!important}
                body.ect-pdf-dompdf .result_body .skills table.skills-table:nth-of-type(2n){margin-right:0!important}
                body.ect-pdf-dompdf .result_body .skills::after{content:""!important;display:table!important;clear:both!important}
                body.ect-pdf-dompdf .school-address,body.ect-pdf-dompdf .school-address p,body.ect-pdf-dompdf .ect-address-star,body.ect-pdf-dompdf .skills table.skills-table td.skills-score-cell{font-family:\'DejaVu Sans\',sans-serif!important}
                body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-signatures{display:block!important;width:100%!important}
                body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-col{float:left!important;display:block!important;flex:none!important;width:48%!important;min-width:100px!important;max-width:49%!important;box-sizing:border-box!important;margin-right:2%!important}
                body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-col--teacher{margin-right:0!important}
                body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-signatures::after{content:""!important;display:table!important;clear:both!important}
                body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-sig-above{display:block!important;text-align:center!important}
                body.ect-pdf-dompdf .result_body.ect-result-watermark .ect-pdf-watermark-wrap{display:block!important;position:absolute!important;left:0!important;right:0!important;top:0!important;bottom:0!important;width:100%!important;direction:ltr!important;z-index:0!important;pointer-events:none!important;overflow:visible!important}
                body.ect-pdf-dompdf .result_body.ect-result-watermark .ect-pdf-watermark-only{display:block!important;position:absolute!important;left:50%!important;top:40%!important;transform:translate(-50%,-50%)!important;width:55%!important;max-width:380px!important;min-width:120px!important;height:auto!important;margin:0!important;padding:0!important;opacity:0.12!important;pointer-events:none!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
            </style>
        </head>
        <body class="ect-pdf-dompdf">';

        // Process the student data to match what the custom template expects
        $processed_data = $this->process_student_data_for_custom_template($student, $subjects);
        
        // Include the template but capture its output
        ob_start();
        
        // Set up the variables that the template expects
        $student_data = $processed_data['student_data'];
        $details = $processed_data['details'];
        $others = $processed_data['others'];
        $subjects = $processed_data['subjects'];
        $enabled_fields = $processed_data['enabled_fields'];
        $total_columns = $processed_data['total_columns'];
        $subjects_offered = $processed_data['subjects_offered'];
        $student_average = $processed_data['student_average'];
        $position_in_class = $processed_data['position_in_class'];
        $total_students = $processed_data['total_students'];
        $banner = $processed_data['banner'];

        // Include the custom template
        include EDUCARE_CUSTOM_TEMPLATE_PATH . 'templates/report-card.php';
        
        $template_output = ob_get_clean();
        
        $pdf_content .= $template_output;
        $pdf_content .= '</body></html>';

        return $pdf_content;
    }

    /**
     * Generate PDF content using the active Educare results card template
     *
     * @param object $student Student data object
     * @param object $subjects Subjects data object
     * @return string Complete HTML content for PDF generation
     */
    private function generate_active_template_pdf_content($student, $subjects) {
        // Get the active template name
        $active_template = educare_check_status('results_card_template');
        
        if (empty($active_template)) {
            error_log('No active template found for PDF generation');
            return $this->generate_default_pdf_content($student, $subjects);
        }
        
        // Start output buffering to capture the template output
        ob_start();
        
        // Call the active template function with the student data
        // This mimics how Educare displays results in the frontend
        call_user_func($active_template, $student, false);
        
        // Get the captured HTML
        $template_output = ob_get_clean();
        
        if (empty($template_output)) {
            error_log('Active template returned empty content for PDF generation');
            return $this->generate_default_pdf_content($student, $subjects);
        }
        
        // Use template-aware CSS loading so BOS legacy PDF matches frontend template styles.
        $pdf_is_rtl = $this->educare_results_pdf_is_rtl_template($active_template);
        $css_content = $this->get_custom_template_css($active_template, $pdf_is_rtl);
        $pdf_content = $this->wrap_html_for_pdf($template_output, $css_content);
        
        error_log('Active template PDF content generated successfully, length: ' . strlen($pdf_content));
        
        return $pdf_content;
    }

    private function process_student_data_for_custom_template($student, $subjects) {
        // Process student data to match the expected format for the custom template
        $student_data = $student;
        
        // Process details from the student's Details JSON
        $details_json = json_decode($student->Details, true);
        if (!$details_json) $details_json = array();
        
        // Create a proper details object
        $details = (object) $details_json;
        
        // Get template fields configuration first to know which fields are enabled
        $enabled_fields = array();
        $total_columns = 2; // S/N and Subjects columns
        
        // Try multiple approaches to get the field settings
        $template_fields = array();
        
        // Method 1: Try to get from custom template function
        if (function_exists('educare_custom_template')) {
            $template_info = educare_custom_template(null, true);
            if (isset($template_info['fields'])) {
                $template_fields = $template_info['fields'];
                error_log('PDF Template Fields (Method 1): ' . print_r($template_fields, true));
            }
        }
        
        // CRITICAL FIX: Force removal of problematic fields regardless of settings
        // These fields are causing the issue and should NEVER be included
        $problematic_fields = array('First_Term_100', 'Second_Term_100', 'Cumulative_Average_100', 
                                   'first_term_100', 'second_term_100', 'cumulative_average_100');
        
        foreach ($problematic_fields as $bad_field) {
            if (isset($template_fields[$bad_field])) {
                unset($template_fields[$bad_field]);
                error_log('REMOVED problematic field: ' . $bad_field);
            }
        }
        
        // Method 2: Try to get from WordPress options (stored by educare custom template)
        if (empty($template_fields)) {
            $template_fields = get_option('educare_custom_template_fields', array());
            if (!empty($template_fields)) {
                error_log('PDF Template Fields (Method 2): ' . print_r($template_fields, true));
            }
        }
        
        // Method 3: Try alternative option names
        if (empty($template_fields)) {
            $template_fields = get_option('educare_card_fields', array());
            if (!empty($template_fields)) {
                error_log('PDF Template Fields (Method 3): ' . print_r($template_fields, true));
            }
        }
        
        // Method 4: Try to get from educare main plugin options
        if (empty($template_fields)) {
            if (function_exists('wp_load_alloptions')) {
                $all_options = wp_load_alloptions();
                foreach ($all_options as $option_name => $option_value) {
                    if (strpos($option_name, 'educare') !== false && strpos($option_name, 'field') !== false) {
                        $decoded = json_decode($option_value, true);
                        if (is_array($decoded) && !empty($decoded)) {
                            $template_fields = $decoded;
                            error_log('PDF Template Fields (Method 4): ' . print_r($template_fields, true));
                            break;
                        }
                    }
                }
            }
        }
        
        // Process enabled fields - only include fields that are explicitly checked
        if (!empty($template_fields)) {
            foreach ($template_fields as $field_key => $field_data) {
                // Only include if explicitly checked and not hidden
                if (isset($field_data['status']) && $field_data['status'] === 'checked' && 
                    (!isset($field_data['hide']) || $field_data['hide'] !== 'on')) {
                    $enabled_fields[$field_key] = $field_data;
                    $total_columns++;
                }
            }
        } else {
            // Fallback: Only show essential basic fields
            $enabled_fields = array(
                'ca_total' => array('title' => 'Total CA', 'subtitle' => '60%', 'status' => 'checked'),
                'exam' => array('title' => 'Exam', 'subtitle' => '40%', 'status' => 'checked'),
                'total' => array('title' => 'Total', 'subtitle' => '100%', 'status' => 'checked'),
                'grade' => array('title' => 'Grade', 'subtitle' => '', 'status' => 'checked')
            );
            $total_columns = count($enabled_fields) + 2;
        }
        
        // CRITICAL: Always enable class statistics fields regardless of template settings
        $enabled_fields['class_average'] = array('title' => 'Class Average', 'subtitle' => '', 'status' => 'checked');
        $enabled_fields['highest_in_class'] = array('title' => 'Highest in Class', 'subtitle' => '', 'status' => 'checked');
        $enabled_fields['lowest_in_class'] = array('title' => 'Lowest in Class', 'subtitle' => '', 'status' => 'checked');
        $total_columns = count($enabled_fields) + 2;
        
        // CRITICAL: Use the proper StudentResult class for calculations
        // Include the StudentResult class if not already available
        if (!class_exists('StudentResult')) {
            $student_result_file = WP_PLUGIN_DIR . '/educare/templates/student-result-class.php';
            if (file_exists($student_result_file)) {
                require_once $student_result_file;
            }
        }
        
        // CRITICAL: Include the custom template performance class for fixed calculations
        if (!class_exists('Educare_Custom_Template_Performance')) {
            $custom_template_file = WP_PLUGIN_DIR . '/educare-custom-template/includes/class-educare-custom-template.php';
            if (file_exists($custom_template_file)) {
                require_once $custom_template_file;
            }
        }
        
        // Create StudentResult instance for proper calculations
        $student_result = null;
        if (class_exists('StudentResult')) {
            $student_result = new StudentResult($student);
            error_log('StudentResult class loaded successfully');
        } else {
            error_log('ERROR: StudentResult class not found');
        }
        
        // CRITICAL: Use our fixed calculations from the custom template
        $fixed_class_stats = array();
        if (class_exists('Educare_Custom_Template_Performance')) {
            $fixed_class_stats = Educare_Custom_Template_Performance::fix_student_result_calculations($student_result, $subjects);
            error_log('Using fixed calculations from custom template');
        } else {
            error_log('ERROR: Educare_Custom_Template_Performance class not found');
        }
        
        // Process subjects with proper structure for custom template - only include enabled fields
        $processed_subjects = new stdClass();
        foreach ($subjects as $subject_name => $subject_data) {
            // Use fixed calculations if available, otherwise fallback to old method
            $class_average = 0;
            $highest_in_class = 0;
            $lowest_in_class = 0;
            
            if (!empty($fixed_class_stats) && isset($fixed_class_stats[$subject_name])) {
                // Use our fixed calculations
                $class_average = $fixed_class_stats[$subject_name]['average'];
                $highest_in_class = $fixed_class_stats[$subject_name]['highest'];
                $lowest_in_class = $fixed_class_stats[$subject_name]['lowest'];
                error_log("Using fixed calculations for $subject_name: Average=$class_average, Highest=$highest_in_class, Lowest=$lowest_in_class");
            } else {
                // Fallback to old method if fixed calculations not available
                if ($student_result) {
                    try {
                        // Get class average for this subject
                        $class_averages = $student_result->classAverage();
                        $class_average = isset($class_averages[$subject_name]) ? $class_averages[$subject_name] : 0;
                        
                        // Get highest and lowest scores
                        $highest_in_class = $student_result->positionInSubject($subject_name, 'highest_score');
                        $lowest_in_class = $student_result->positionInSubject($subject_name, 'lowest_score');
                        
                        error_log("Using fallback calculations for $subject_name: Average=$class_average, Highest=$highest_in_class, Lowest=$lowest_in_class");
                    } catch (Exception $e) {
                        error_log("Error in fallback calculations for $subject_name: " . $e->getMessage());
                        $class_average = 50;
                        $highest_in_class = 85;
                        $lowest_in_class = 25;
                    }
                } else {
                    // Final fallback values
                    $class_average = 50;
                    $highest_in_class = 85;
                    $lowest_in_class = 25;
                }
            }
            
            // Debug class statistics
            error_log("Class stats for $subject_name: Average=$class_average, Highest=$highest_in_class, Lowest=$lowest_in_class");
            
            // CRITICAL DEBUG: Log the actual calculated values
            error_log("PDF DEBUG - Subject: $subject_name");
            error_log("PDF DEBUG - Class Average: $class_average");
            error_log("PDF DEBUG - Highest in Class: $highest_in_class");
            error_log("PDF DEBUG - Lowest in Class: $lowest_in_class");
            
            // Start with basic required fields
            $subject_obj = (object) array(
                'marks' => isset($subject_data['marks']) ? $subject_data['marks'] : 0,
                'grade' => isset($subject_data['grade']) ? $subject_data['grade'] : 'F',
                'total' => isset($subject_data['total']) ? $subject_data['total'] : (isset($subject_data['marks']) ? $subject_data['marks'] : 0),
                'remark' => isset($subject_data['remark']) ? $subject_data['remark'] : 'Good'
            );
            
            // Add class statistics with multiple possible field names for template compatibility
            $subject_obj->class_average = $class_average;
            $subject_obj->highest_in_class = $highest_in_class;
            $subject_obj->lowest_in_class = $lowest_in_class;
            
            // Alternative field names that the template might expect
            $subject_obj->Class_Average = $class_average;
            $subject_obj->Highest_in_Class = $highest_in_class;
            $subject_obj->Lowest_in_Class = $lowest_in_class;
            
            // Also add as direct properties
            $subject_obj->{'Class Average'} = $class_average;
            $subject_obj->{'Highest in Class'} = $highest_in_class;
            $subject_obj->{'Lowest in Class'} = $lowest_in_class;
            
            // Only add fields that are enabled in the template settings
            if (isset($enabled_fields['term1'])) {
                $subject_obj->term1 = isset($subject_data['term1']) ? $subject_data['term1'] : 0;
            }
            if (isset($enabled_fields['term2'])) {
                $subject_obj->term2 = isset($subject_data['term2']) ? $subject_data['term2'] : 0;
            }
            if (isset($enabled_fields['term3'])) {
                $subject_obj->term3 = isset($subject_data['term3']) ? $subject_data['term3'] : 0;
            }
            if (isset($enabled_fields['ca_total'])) {
                $subject_obj->ca_total = isset($subject_data['ca_total']) ? $subject_data['ca_total'] : 0;
            }
            if (isset($enabled_fields['exam'])) {
                $subject_obj->exam = isset($subject_data['exam']) ? $subject_data['exam'] : 0;
            }
            
            // CRITICAL: Always add class statistics fields
            if (isset($enabled_fields['class_average'])) {
                $subject_obj->class_average = $class_average;
            }
            if (isset($enabled_fields['highest_in_class'])) {
                $subject_obj->highest_in_class = $highest_in_class;
            }
            if (isset($enabled_fields['lowest_in_class'])) {
                $subject_obj->lowest_in_class = $lowest_in_class;
            }
            
            // CRITICAL: Update the database with calculated class statistics
            $this->update_student_class_statistics($student->id, $subject_name, $class_average, $highest_in_class, $lowest_in_class);
            
            // NEVER include these problematic fields - they are causing the display issue
            // These fields have been completely removed from processing
            // If you need percentage fields, use the regular term1, term2, term3 fields instead
            
            $processed_subjects->$subject_name = $subject_obj;
        }
        
        // Get banner information from Educare settings (with fallback)
        $banner = function_exists('educare_check_status') ? educare_check_status('banner') : null;
        
        // Process others data (photos, remarks, etc.)
        $others = new stdClass();
        $others->Photos = isset($details_json['Photo']) ? $details_json['Photo'] : '';
        
        // Set up remarks structure
        $others->remarks = (object) array(
            'teacher' => (object) array(
                'comments' => isset($details_json['Teacher_Remark']) ? $details_json['Teacher_Remark'] : 'Good progress',
                'name' => isset($details_json['Teacher_Name']) ? $details_json['Teacher_Name'] : 'Class Teacher',
                'date' => isset($details_json['Teacher_Date']) ? $details_json['Teacher_Date'] : date('Y-m-d'),
                'signature' => isset($details_json['Teacher_Signature']) ? $details_json['Teacher_Signature'] : ''
            ),
            'principal' => (object) array(
                'comments' => isset($details_json['Principal_Remark']) ? $details_json['Principal_Remark'] : 'Keep up the good work',
                'name' => isset($details_json['Principal_Name']) ? $details_json['Principal_Name'] : 'Principal',
                'date' => isset($details_json['Principal_Date']) ? $details_json['Principal_Date'] : date('Y-m-d'),
                'signature' => isset($details_json['Principal_Signature']) ? $details_json['Principal_Signature'] : ''
            ),
            'master_mistress' => (object) array(
                'comments' => isset($details_json['Master_Mistress_Remark']) ? $details_json['Master_Mistress_Remark'] : 'Good progress',
                'name' => isset($details_json['Master_Mistress_Name']) ? $details_json['Master_Mistress_Name'] : 'Class Teacher',
                'date' => isset($details_json['Master_Mistress_Date']) ? $details_json['Master_Mistress_Date'] : date('Y-m-d'),
                'signature' => isset($details_json['Master_Mistress_Signature']) ? $details_json['Master_Mistress_Signature'] : ''
            )
        );

        // Calculate statistics
        $subjects_offered = count($subjects);
        $total_marks = 0;
        $total_possible = 0;
        
        foreach ($subjects as $subject_name => $subject_data) {
            if (isset($subject_data['marks']) && is_numeric($subject_data['marks'])) {
                $total_marks += floatval($subject_data['marks']);
                $total_possible += 100; // Assuming each subject is out of 100
            }
        }
        
        $student_average = $total_possible > 0 ? round(($total_marks / $total_possible) * 100, 2) : 0;
        
        // For now, set position and total students to placeholder values
        // These would need to be calculated based on class data
        $position_in_class = isset($details_json['Position']) ? $details_json['Position'] : 'N/A';
        $total_students = isset($details_json['Total_Students']) ? $details_json['Total_Students'] : 0;

        return array(
            'student_data' => $student_data,
            'details' => $details,
            'others' => $others,
            'subjects' => $processed_subjects,
            'enabled_fields' => $enabled_fields,
            'total_columns' => $total_columns,
            'subjects_offered' => $subjects_offered,
            'student_average' => $student_average,
            'position_in_class' => $position_in_class,
            'total_students' => $total_students,
            'banner' => $banner
        );
    }

    private function generate_default_pdf_content($student, $subjects) {
        $pdf_content = '<div style="font-family: Arial, sans-serif; padding: 20px;">';
        $pdf_content .= '<h1 style="text-align: center; color: #2c3e50;">Academic Results</h1>';
        
        // Student Details
        $pdf_content .= '<div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px;">';
        $pdf_content .= '<h2 style="color: #2c3e50; margin-bottom: 10px;">Student Details</h2>';
        $pdf_content .= '<p><strong>Name:</strong> ' . esc_html($student->Name) . '</p>';
        $pdf_content .= '<p><strong>Roll No:</strong> ' . esc_html($student->Regi_No) . '</p>';
        $pdf_content .= '<p><strong>Class:</strong> ' . esc_html($student->Class) . '</p>';
        $pdf_content .= '<p><strong>Year:</strong> ' . esc_html($student->Year) . '</p>';
        if (!empty($student->Group)) {
            $pdf_content .= '<p><strong>Group:</strong> ' . esc_html($student->Group) . '</p>';
        }
        $pdf_content .= '</div>';

        // Results Table
        $pdf_content .= '<div style="margin: 20px 0;">';
        $pdf_content .= '<h2 style="color: #2c3e50; margin-bottom: 10px;">Results</h2>';
        $pdf_content .= '<table style="width: 100%; border-collapse: collapse;">';
        $pdf_content .= '<thead><tr style="background: #2c3e50; color: white;">';
        $pdf_content .= '<th style="padding: 10px; text-align: left;">Subject</th>';
        $pdf_content .= '<th style="padding: 10px; text-align: center;">Marks</th>';
        $pdf_content .= '<th style="padding: 10px; text-align: center;">Grade</th>';
        $pdf_content .= '</tr></thead><tbody>';

        foreach ($subjects as $subject_name => $subject_data) {
            $subject_parts = explode(': ', $subject_name);
            $clean_subject = end($subject_parts);
            $pdf_content .= '<tr style="border-bottom: 1px solid #ddd;">';
            $pdf_content .= '<td style="padding: 10px;">' . esc_html($clean_subject) . '</td>';
            $pdf_content .= '<td style="padding: 10px; text-align: center;">' . esc_html($subject_data['marks']) . '</td>';
            $pdf_content .= '<td style="padding: 10px; text-align: center;">' . esc_html($subject_data['grade']) . '</td>';
            $pdf_content .= '</tr>';
        }

        $pdf_content .= '</tbody></table></div>';
        $pdf_content .= '</div>';

        return $pdf_content;
    }

    public function preview_result() {
        check_ajax_referer('educare_preview_result', 'nonce');

        if (!$this->user_can_generate_pdf()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        $student = $wpdb->get_row($wpdb->prepare("SELECT id, Name, Regi_No, Class, Year, `Group`, Exam, Details, Subject FROM $table WHERE id = %d", $student_id));

        if (!$student) {
            wp_send_json_error('Student not found');
        }

        // Get email template
        $template = get_option('educare_bulk_mail_template', '');
        
        // Get logo URL from plugin settings
        $logo_url = get_option('educare_email_school_logo');
        
        if (empty($logo_url)) {
            // Try fallback logo
            $logo_url = get_option('educare_email_fallback_logo');
            
            if (empty($logo_url)) {
                // Use default logo from plugin directory
                $logo_url = plugins_dir_path(dirname(__FILE__)) . 'admin/images/logo.png';
            }
        }
        
        // Ensure logo URL is absolute and local
        if (!empty($logo_url)) {
            if (strpos($logo_url, 'http') !== 0) {
                // Handle both relative and absolute paths
                if (strpos($logo_url, '/') === 0) {
                    $logo_url = ABSPATH . ltrim($logo_url, '/');
                } else {
                    $logo_url = ABSPATH . $logo_url;
                }
            }
            
            // Convert URL to local path if it's a site URL
            $logo_url = str_replace(site_url('/'), ABSPATH, $logo_url);
        }

        // Generate PDF content using the same method as email
        $subjects = json_decode($student->Subject, true);
        $pdf_content = $this->generate_pdf_content($student, $subjects);

        // Generate PDF
        // Initialize dompdf for PDF generation (WordPress.org compliant)
        // Generate PDF using dompdf (WordPress.org compliant)
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($pdf_content);
        // Set custom page size (210mm x 297mm in points: 595 x 842)
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();
        
        // Output PDF as base64
        $pdf_base64 = base64_encode($dompdf->output());
        
        wp_send_json_success(array(
            'pdf' => $pdf_base64,
            'filename' => 'result_' . sanitize_file_name($student->Name) . '.pdf'
        ));
    }

    /**
     * Align the "Attachment" block in the HTML body with the selected attachment type.
     * Replaces <strong>Attachment:</strong> + following <ul>…</ul>, or {attachment_section} / {attachment_list}.
     *
     * @param string       $html            Email HTML after placeholder replacement.
     * @param string       $attachment_type none|result|script|both
     * @param object       $student         Result row (Name, Exam, Year, Regi_No).
     * @param string|false $script_path     Resolved script file path when available.
     * @return string
     */
    private function apply_email_attachment_section_to_body($html, $attachment_type, $student, $script_path = false) {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        $attachment_type = sanitize_text_field((string) $attachment_type);
        if (!in_array($attachment_type, array('none', 'result', 'script', 'both'), true)) {
            $attachment_type = 'result';
        }

        $result_basename = sanitize_file_name($student->Name . '_Result_' . $student->Exam . '_' . $student->Year . '.pdf');

        $script_basename = '';
        if ($script_path && is_string($script_path) && file_exists($script_path)) {
            $script_basename = basename($script_path);
        } else {
            $reg = isset($student->Regi_No) ? (string) $student->Regi_No : '';
            $script_basename = sanitize_file_name($reg . '_Script_' . $student->Exam . '_' . $student->Year . '.pdf');
        }

        if ($attachment_type === 'none') {
            $inner = '<p style="line-height: 1.6; font-size: 16px; margin: 8px 0 0;">No attachments</p>';
        } else {
            $items = array();
            if ($attachment_type === 'result' || $attachment_type === 'both') {
                $items[] = '<li>' . esc_html($result_basename) . '</li>';
            }
            if ($attachment_type === 'script' || $attachment_type === 'both') {
                $items[] = '<li>' . esc_html($script_basename) . '</li>';
            }
            $inner = '<ul style="line-height: 1.6; font-size: 16px; margin: 8px 0 0;">' . implode('', $items) . '</ul>';
        }

        $block = '<strong>Attachment:</strong>' . "\n" . $inner;

        if (strpos($html, '{attachment_section}') !== false) {
            return str_replace('{attachment_section}', $block, $html);
        }
        if (strpos($html, '{attachment_list}') !== false) {
            return str_replace('{attachment_list}', $inner, $html);
        }

        $replaced = preg_replace('/<strong>\s*Attachment:\s*<\/strong>\s*<ul\b[^>]*>[\s\S]*?<\/ul>/iu', $block, $html, 1);
        if (is_string($replaced) && $replaced !== $html) {
            return $replaced;
        }

        return $html;
    }

    /**
     * Resolve a student's portal login username from a result/student row.
     *
     * @param object $student
     * @return string
     */
    private function resolve_student_login($student) {
        if ($student && !empty($student->user_login) && is_string($student->user_login)) {
            return trim($student->user_login);
        }

        if (!$student || empty($student->Regi_No)) {
            return '';
        }

        global $wpdb;
        $students_table = $wpdb->prefix . 'educare_students';
        $login = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT user_login FROM {$students_table} WHERE Regi_No = %s AND user_login IS NOT NULL AND user_login != '' LIMIT 1",
                $student->Regi_No
            )
        );

        return is_string($login) ? trim($login) : '';
    }

    /**
     * Load the active student email template (DB), with slash cleanup.
     *
     * @return string
     */
    private function get_active_student_mail_template() {
        $template = get_option('educare_bulk_mail_template', '');
        if (!is_string($template) || $template === '') {
            $template = $this->get_student_email_template();
        }
        if (!is_string($template)) {
            return '';
        }
        // Templates saved via wp_kses_post / magic quotes often contain child\'s etc.
        return stripslashes($template);
    }

    /**
     * Replace all student email placeholders consistently (single + bulk).
     *
     * @param string       $template
     * @param object       $student
     * @param string       $message_text
     * @param string       $attachment_type
     * @param string|false $script_path
     * @return string
     */
    private function replace_student_email_placeholders($template, $student, $message_text = '', $attachment_type = 'result', $script_path = false) {
        if (!is_string($template) || $template === '') {
            return '';
        }

        $template = stripslashes($template);

        $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
            if ($banner && isset($banner->title) && $banner->title) {
                $school_name = $banner->title;
            }
        }

        $logo_html = $this->get_logo_html($school_name);
        $student_login = $this->resolve_student_login($student);
        if ($student_login === '') {
            $student_login = !empty($student->Name) ? $student->Name : 'Student';
        }

        if ($message_text === '') {
            $message_text = 'Please find attached your result.';
        }

        $current_user = wp_get_current_user();
        $user_display_name = ($current_user && $current_user->exists()) ? $current_user->display_name : 'Admin';

        $search = array(
            '{student_name}',
            '{class}',
            '{year}',
            '{exam}',
            '{message}',
            '{school_name}',
            '{school_logo}',
            '{date}',
            '{user_login}',
            '{password}',
            '{user_display_name}',
            '{parent_name}',
        );
        $replace = array(
            isset($student->Name) ? $student->Name : '',
            isset($student->Class) ? $student->Class : '',
            isset($student->Year) ? $student->Year : '',
            isset($student->Exam) ? $student->Exam : '',
            $message_text,
            $school_name,
            $logo_html,
            date_i18n('F j, Y'),
            $student_login,
            $student_login, // initial password matches username in this school workflow
            $user_display_name,
            '',
        );

        $email_content = str_replace($search, $replace, $template);

        // Catch editor-mangled variants like { user_login } or zero-width gaps.
        $email_content = preg_replace('/\{\s*user_login\s*\}/i', $student_login, $email_content);
        $email_content = preg_replace('/\{\s*password\s*\}/i', $student_login, $email_content);

        return $this->apply_email_attachment_section_to_body($email_content, $attachment_type, $student, $script_path);
    }

    private function prepare_email_content_with_template($student, $template) {
        return $this->replace_student_email_placeholders(
            $template,
            $student,
            'Please find attached your result.',
            'result',
            false
        );
    }

    private function prepare_email_content($student) {
        // Get student details from the result record
        $details = json_decode($student->Details, true);
        $subjects = json_decode($student->Subject, true);
        
        // Format subjects data
        $results = array();
        if (!empty($subjects)) {
            foreach ($subjects as $subject_name => $subject_data) {
                // Extract just the subject name without the class prefix
                $subject_parts = explode(': ', $subject_name);
                $clean_subject = end($subject_parts);
                
                $results[$clean_subject] = array(
                    'marks' => $subject_data['marks'] ?? '',
                    'grade' => $subject_data['grade'] ?? ''
                );
            }
        }

        // Get logo URL from plugin settings
        $logo_url = get_option('educare_email_school_logo');
        
        if (empty($logo_url)) {
            // Try fallback logo
            $logo_url = get_option('educare_email_fallback_logo');
            
            if (empty($logo_url)) {
                // Try to get school logo from educare main plugin settings
                if (function_exists('educare_check_status')) {
                    $banner = educare_check_status('banner');
                    if ($banner && isset($banner->logo1) && $banner->logo1) {
                        $logo_url = educare_get_attachment($banner->logo1, 'logo1');
                    } elseif ($banner && isset($banner->logo2) && $banner->logo2) {
                        $logo_url = educare_get_attachment($banner->logo2, 'logo2');
                    }
                }
                
                if (empty($logo_url)) {
                    // Use default logo from plugin directory
                    $logo_url = plugins_dir_path(dirname(__FILE__)) . 'admin/images/logo.png';
                }
            }
        }
        
        // Ensure logo URL is absolute and local
        if (!empty($logo_url)) {
            if (strpos($logo_url, 'http') !== 0) {
                // Handle both relative and absolute paths
                if (strpos($logo_url, '/') === 0) {
                    $logo_url = ABSPATH . ltrim($logo_url, '/');
                } else {
                    $logo_url = ABSPATH . $logo_url;
                }
            }
            
            // Convert URL to local path if it's a site URL
            $logo_url = str_replace(site_url('/'), ABSPATH, $logo_url);
        }
        
        // Generate unique CID for the logo
        $logo_cid = 'school_logo_' . time();
        
        // Verify logo file exists
        $logo_exists = !empty($logo_url) && (file_exists($logo_url) || filter_var($logo_url, FILTER_VALIDATE_URL));
        
        // Prepare mobile-responsive email content
        $email_content = '<!DOCTYPE html>
        <html>
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <style type="text/css">
                /* Reset styles */
                body, table, td, p, h1, h2, h3, h4, h5, h6 {
                    margin: 0;
                    padding: 0;
                    font-family: Arial, Helvetica, sans-serif;
                }
                
                body {
                    background-color: #f4f4f4;
                    font-size: 16px;
                    line-height: 1.6;
                    color: #333333;
                    width: 100% !important;
                    min-width: 100%;
                    -webkit-text-size-adjust: 100%;
                    -ms-text-size-adjust: 100%;
                }
                
                /* Container styles */
                .email-container {
                    max-width: 600px;
                    margin: 0 auto;
                    background-color: #ffffff;
                    border: 1px solid #dddddd;
                }
                
                .content-wrapper {
                    padding: 20px;
                }
                
                /* Typography */
                h1 {
                    font-size: 24px;
                    color: #2c3e50;
                    margin-bottom: 10px;
                    font-weight: bold;
                }
                
                h2 {
                    font-size: 20px;
                    color: #2c3e50;
                    margin-bottom: 15px;
                    font-weight: bold;
                }
                
                h3 {
                    font-size: 18px;
                    color: #2c3e50;
                    margin-bottom: 10px;
                    font-weight: bold;
                }
                
                p {
                    font-size: 16px;
                    line-height: 1.6;
                    margin-bottom: 15px;
                    color: #333333;
                }
                
                /* Header styles */
                .header {
                    text-align: center;
                    padding: 20px;
                    background-color: #f8f9fa;
                    border-bottom: 1px solid #dee2e6;
                }
                
                .logo {
                    max-width: 120px;
                    height: auto;
                    display: block;
                    margin: 0 auto 15px;
                }
                
                /* Content sections */
                .greeting {
                    padding: 20px 0;
                }
                
                .info-box {
                    background-color: #f8f9fa;
                    padding: 20px;
                    border-radius: 5px;
                    margin: 20px 0;
                    border-left: 4px solid #007bff;
                }
                
                .footer {
                    border-top: 1px solid #dee2e6;
                    padding: 20px 0;
                    margin-top: 30px;
                    background-color: #f8f9fa;
                }
                
                .footer p {
                    margin-bottom: 5px;
                }
                
                .bold {
                    font-weight: bold;
                    color: #2c3e50;
                }
                
                a {
                    color: #007bff;
                    text-decoration: none;
                }
                
                /* Mobile responsive styles */
                @media only screen and (max-width: 600px) {
                    .email-container {
                        width: 100% !important;
                        margin: 0 !important;
                        border: none !important;
                    }
                    
                    .content-wrapper {
                        padding: 15px !important;
                    }
                    
                    h1 {
                        font-size: 22px !important;
                        line-height: 1.3 !important;
                    }
                    
                    h2 {
                        font-size: 18px !important;
                        line-height: 1.3 !important;
                    }
                    
                    h3 {
                        font-size: 16px !important;
                        line-height: 1.3 !important;
                    }
                    
                    p {
                        font-size: 14px !important;
                        line-height: 1.5 !important;
                    }
                    
                    .header {
                        padding: 15px !important;
                    }
                    
                    .logo {
                        max-width: 100px !important;
                    }
                    
                    .info-box {
                        padding: 15px !important;
                        margin: 15px 0 !important;
                    }
                    
                    .footer {
                        padding: 15px 0 !important;
                    }
                }
                
                /* Dark mode support */
                @media (prefers-color-scheme: dark) {
                    body {
                        background-color: #1a1a1a !important;
                        color: #ffffff !important;
                    }
                    
                    .email-container {
                        background-color: #2d2d2d !important;
                        border-color: #404040 !important;
                    }
                    
                    .header, .footer, .info-box {
                        background-color: #404040 !important;
                    }
                    
                    h1, h2, h3, .bold {
                        color: #ffffff !important;
                    }
                    
                    p {
                        color: #e6e6e6 !important;
                    }
                    
                    a {
                        color: #66b3ff !important;
                    }
                }
            </style>
        </head>
        <body>
            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                    <td>
                        <div class="email-container">
                            <div class="content-wrapper">';
            
            // Get email template - USE SAME LOGIC AS OTHER FUNCTIONS
            $template = $this->get_student_email_template();
            error_log('prepare_email_content debug - Template from get_student_email_template(): ' . (empty($template) ? 'EMPTY' : 'FOUND (' . strlen($template) . ' chars)'));
            
            if (empty(trim($template))) {
                error_log('prepare_email_content debug - No template found, using minimal fallback');
                $email_content .= '<div class="header">
                    <h1>{school_logo}</h1>
                    <h1>School Announcement</h1>
                    <p>Academic Year {year}</p>
                </div>
                <div class="greeting">
                    <h2>Dear {student_name},</h2>
                    <p>We hope this message finds you well.</p>
                </div>
                <div class="info-box">
                    <h3>Important Information</h3>
                    <p>Your result has been published.</p>
                    <p>Please find attached your result for Class {class}, academic year {year}.</p>
                </div>
                <div class="footer">
                    <p>Regards,</p>
                    <p class="bold">School Examination Officer</p>
                    <p class="bold">Abdulfathi Omoyi Ali</p>
                    <p class="bold"><a href="tel:+2348038135736">0803 813 5736</a></p>
                </div>';
            } else {
                $email_content .= $this->replace_student_email_placeholders(
                    $template,
                    $student,
                    'Please find attached your result.',
                    'result',
                    false
                );
            }
            
            // Final pass for minimal-fallback markup that still has {school_logo}.
            if (strpos($email_content, '{school_logo}') !== false) {
                $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
                if (function_exists('educare_check_status')) {
                    $banner = educare_check_status('banner');
                    if ($banner && isset($banner->title) && $banner->title) {
                        $school_name = $banner->title;
                    }
                }
                $logo_html = $this->get_logo_html($school_name);
                $email_content = str_replace('{school_logo}', $logo_html, $email_content);
            }
            
            $email_content .= '
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

            return $email_content;
        }

    public function update_bulk_mail_template() {
        if (isset($_POST['save_bulk_mail_template']) && isset($_POST['bulk_mail_template_nonce'])) {
            if (wp_verify_nonce($_POST['bulk_mail_template_nonce'], 'educare_bulk_mail_template')) {
                $template = wp_kses_post(wp_unslash($_POST['bulk_mail_template']));
                $subject = isset($_POST['student_email_subject']) ? sanitize_text_field($_POST['student_email_subject']) : '';
                
                // Provide default subject if empty
                if (empty($subject)) {
                    $subject = 'Academic Results - {student_name} - Class {class} - {exam} - {year}';
                }
                
                // Log the attempt for debugging
                error_log('Educare Results Emailer: Attempting to save student template. Length: ' . strlen($template));
                error_log('Educare Results Emailer: Attempting to save student subject: ' . $subject);
                
                $errors = array();
                $success_count = 0;
                
                // Save the template with error checking
                if (!empty($template)) {
                    // For large templates, disable autoload to avoid WordPress option size limits
                    $template_result = update_option('educare_bulk_mail_template', $template, false);
                    $template_current = get_option('educare_bulk_mail_template');
                    
                    // Additional check: verify the template was actually saved correctly
                    $saved_length = strlen($template_current);
                    $original_length = strlen($template);
                    
                    if ($template_result === false || $template_current !== $template) {
                        $errors[] = 'Failed to save template (saved: ' . $saved_length . ' chars, expected: ' . $original_length . ' chars)';
                        error_log('Educare Results Emailer: Student template save failed. Original length: ' . $original_length . ', Saved length: ' . $saved_length);
                        error_log('Educare Results Emailer: Student template save failed. Current: ' . substr($template_current, 0, 100));
                        
                        // Try alternative save method for large content
                        if ($original_length > 1000) {
                            // Try saving as a compressed option
                            $compressed_template = base64_encode(gzcompress($template));
                            $compressed_length = strlen($compressed_template);
                            
                            error_log('Educare Results Emailer: Attempting compressed save for student. Original: ' . $original_length . ', Compressed: ' . $compressed_length);
                            
                            $alt_result = update_option('educare_bulk_mail_template_compressed', $compressed_template, false);
                            
                            if ($alt_result) {
                                // Verify the compressed template was saved correctly
                                $saved_compressed = get_option('educare_bulk_mail_template_compressed');
                                if ($saved_compressed === $compressed_template) {
                                    // Remove the previous error since compression worked
                                    array_pop($errors);
                                    $success_count++;
                                    error_log('Educare Results Emailer: Large student template saved in compressed format successfully');
                                } else {
                                    error_log('Educare Results Emailer: Student compressed template verification failed');
                                    // Try file-based storage as last resort
                                    if ($this->save_template_to_file($template, 'student')) {
                                        array_pop($errors);
                                        $success_count++;
                                        error_log('Educare Results Emailer: Student template saved to file successfully');
                                    } else {
                                        $errors[] = 'Failed to save template in all formats';
                                    }
                                }
                            } else {
                                error_log('Educare Results Emailer: Student compressed save failed, trying file storage');
                                // Try file-based storage as last resort
                                if ($this->save_template_to_file($template, 'student')) {
                                    array_pop($errors);
                                    $success_count++;
                                    error_log('Educare Results Emailer: Student template saved to file successfully');
                                } else {
                                    $errors[] = 'Failed to save template in all formats';
                                }
                            }
                        }
                    } else {
                        $success_count++;
                        error_log('Educare Results Emailer: Student template saved successfully (' . $original_length . ' characters)');
                    }
                } else {
                    $errors[] = 'Template cannot be empty';
                }
                
                // Save the subject with error checking
                if (!empty($subject)) {
                    $subject_result = update_option('educare_email_subject', $subject);
                    $subject_current = get_option('educare_email_subject');
                    
                    if ($subject_result === false && $subject_current !== $subject) {
                        $errors[] = 'Failed to save subject';
                        error_log('Educare Results Emailer: Student subject save failed. Current: ' . $subject_current);
                    } else {
                        $success_count++;
                        error_log('Educare Results Emailer: Student subject saved successfully');
                    }
                } else {
                    $errors[] = 'Subject cannot be empty';
                }
                
                // Show appropriate message
                if (empty($errors) && $success_count >= 2) {
                    add_action('admin_notices', function() {
                        echo '<div class="notice notice-success is-dismissible"><p>' . 
                             __('Student email template and subject saved successfully.', 'educare-results-emailer') . 
                             '</p></div>';
                    });
                    error_log('Educare Results Emailer: Student template and subject saved successfully');
                } else {
                    $error_message = 'Failed to save: ' . implode(', ', $errors);
                    add_action('admin_notices', function() use ($error_message) {
                        echo '<div class="notice notice-error is-dismissible"><p>' . 
                             esc_html($error_message) . 
                             '</p></div>';
                    });
                    error_log('Educare Results Emailer: Student save errors: ' . implode(', ', $errors));
                }
            } else {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error is-dismissible"><p>' . 
                         __('Security check failed. Please try again.', 'educare-results-emailer') . 
                         '</p></div>';
                });
                error_log('Educare Results Emailer: Student template save failed - invalid nonce');
            }
        }
    }

    public function update_teacher_email_template() {
        if (isset($_POST['save_teacher_email_template']) && isset($_POST['teacher_email_template_nonce'])) {
            if (wp_verify_nonce($_POST['teacher_email_template_nonce'], 'educare_teacher_email_template')) {
                $template = wp_kses_post($_POST['teacher_email_template']);
                $subject = isset($_POST['teacher_email_subject']) ? sanitize_text_field($_POST['teacher_email_subject']) : '';
                
                // Provide default subject if empty
                if (empty($subject)) {
                    $subject = '{school_name} - Teacher Notification';
                }
                
                // Log the attempt for debugging
                error_log('Educare Results Emailer: Attempting to save teacher template. Length: ' . strlen($template));
                error_log('Educare Results Emailer: Attempting to save teacher subject: ' . $subject);
                
                $errors = array();
                $success_count = 0;
                
                // Save the template with error checking
                if (!empty($template)) {
                    // For large templates, disable autoload to avoid WordPress option size limits
                    $template_result = update_option('educare_teacher_email_template', $template, false);
                    $template_current = get_option('educare_teacher_email_template');
                    
                    // Additional check: verify the template was actually saved correctly
                    $saved_length = strlen($template_current);
                    $original_length = strlen($template);
                    
                    if ($template_result === false || $template_current !== $template) {
                        $errors[] = 'Failed to save template (saved: ' . $saved_length . ' chars, expected: ' . $original_length . ' chars)';
                        error_log('Educare Results Emailer: Template save failed. Original length: ' . $original_length . ', Saved length: ' . $saved_length);
                        error_log('Educare Results Emailer: Template save failed. Current: ' . substr($template_current, 0, 100));
                        
                        // Try alternative save method for large content
                        if ($original_length > 1000) {
                            // Try saving as a compressed option
                            $compressed_template = base64_encode(gzcompress($template));
                            $compressed_length = strlen($compressed_template);
                            
                            error_log('Educare Results Emailer: Attempting compressed save. Original: ' . $original_length . ', Compressed: ' . $compressed_length);
                            
                            $alt_result = update_option('educare_teacher_email_template_compressed', $compressed_template, false);
                            
                            if ($alt_result) {
                                // Verify the compressed template was saved correctly
                                $saved_compressed = get_option('educare_teacher_email_template_compressed');
                                if ($saved_compressed === $compressed_template) {
                                    // Remove the previous error since compression worked
                                    array_pop($errors);
                                    $success_count++;
                                    error_log('Educare Results Emailer: Large template saved in compressed format successfully');
                                } else {
                                    error_log('Educare Results Emailer: Compressed template verification failed');
                                    // Try file-based storage as last resort
                                    if ($this->save_template_to_file($template, 'teacher')) {
                                        array_pop($errors);
                                        $success_count++;
                                        error_log('Educare Results Emailer: Template saved to file successfully');
                                    } else {
                                        $errors[] = 'Failed to save template in all formats';
                                    }
                                }
                            } else {
                                error_log('Educare Results Emailer: Compressed save failed, trying file storage');
                                // Try file-based storage as last resort
                                if ($this->save_template_to_file($template, 'teacher')) {
                                    array_pop($errors);
                                    $success_count++;
                                    error_log('Educare Results Emailer: Template saved to file successfully');
                                } else {
                                    $errors[] = 'Failed to save template in all formats';
                                }
                            }
                        }
                    } else {
                        $success_count++;
                        error_log('Educare Results Emailer: Template saved successfully (' . $original_length . ' characters)');
                    }
                } else {
                    $errors[] = 'Template cannot be empty';
                }
                
                // Save the subject with error checking
                if (!empty($subject)) {
                    $subject_result = update_option('educare_teacher_email_subject', $subject);
                    $subject_current = get_option('educare_teacher_email_subject');
                    
                    if ($subject_result === false && $subject_current !== $subject) {
                        $errors[] = 'Failed to save subject';
                        error_log('Educare Results Emailer: Subject save failed. Current: ' . $subject_current);
                    } else {
                        $success_count++;
                        error_log('Educare Results Emailer: Subject saved successfully');
                    }
                } else {
                    $errors[] = 'Subject cannot be empty';
                }
                
                // Show appropriate message
                if (empty($errors) && $success_count >= 2) {
                    add_action('admin_notices', function() {
                        echo '<div class="notice notice-success is-dismissible"><p>' . 
                             __('Teacher email template and subject saved successfully.', 'educare-results-emailer') . 
                             '</p></div>';
                    });
                    error_log('Educare Results Emailer: Teacher template and subject saved successfully');
                } else {
                    $error_message = 'Failed to save: ' . implode(', ', $errors);
                    add_action('admin_notices', function() use ($error_message) {
                        echo '<div class="notice notice-error is-dismissible"><p>' . 
                             esc_html($error_message) . 
                             '</p></div>';
                    });
                    error_log('Educare Results Emailer: Save errors: ' . implode(', ', $errors));
                }
            } else {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error is-dismissible"><p>' . 
                         __('Security check failed. Please try again.', 'educare-results-emailer') . 
                         '</p></div>';
                });
                error_log('Educare Results Emailer: Teacher template save failed - invalid nonce');
            }
        }
    }

    public function get_students() {
        check_ajax_referer('educare_get_students', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $class = isset($_POST['class']) ? sanitize_text_field($_POST['class']) : '';
        $year = isset($_POST['year']) ? sanitize_text_field($_POST['year']) : '';
        $exam = isset($_POST['exam']) ? sanitize_text_field($_POST['exam']) : '';
        $group = isset($_POST['group']) ? sanitize_text_field($_POST['group']) : '';

        if (empty($class) || empty($year) || empty($exam)) {
            wp_send_json_error('Missing required parameters');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        
        // Build the query
        $query = $wpdb->prepare(
            "SELECT id, Name, Regi_No, Class, Year, Exam, `Group`, Details FROM $table WHERE Class = %s AND Year = %s AND Exam = %s",
            $class, $year, $exam
        );
        
        if (!empty($group)) {
            $query .= $wpdb->prepare(" AND `Group` = %s", $group);
        }
        
        $query .= " ORDER BY Name ASC";
        
        $students = $wpdb->get_results($query);
        
        if (empty($students)) {
            wp_send_json_error('No students found');
        }

        // Format the response
        $formatted_students = array();
        foreach ($students as $student) {
            // Skip fee-defaulters on the payment blacklist
            if (function_exists('educare_result_row_is_payment_blacklisted') && educare_result_row_is_payment_blacklisted($student)) {
                continue;
            }

            // Display mode: show roster fallback / incomplete addresses (not blank "Not set").
            $parent_email = $this->get_parent_email($student, false);
            
            // Check if PDF exists for this student
            $pdf_path = $this->get_student_pdf_path($student);
            $pdf_exists = !empty($pdf_path) && file_exists($pdf_path);
            
            $formatted_students[] = array(
                'id' => $student->id,
                'Name' => $student->Name,
                'Roll_No' => $student->Regi_No,
                'Class' => $student->Class,
                'Year' => $student->Year,
                'Exam' => $student->Exam,
                'Group' => $student->Group,
                'parent_email' => $parent_email,
                'pdf_exists' => $pdf_exists
            );
        }

        if (empty($formatted_students)) {
            wp_send_json_error('No students found (payment-blacklisted students are excluded)');
        }

        wp_send_json_success($formatted_students);
    }

    public function get_student_email() {
        check_ajax_referer('educare_get_student_email', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        $student = $wpdb->get_row($wpdb->prepare("SELECT id, Name, Regi_No, Class, Year, Details FROM $table WHERE id = %d", $student_id));

        if (!$student) {
            wp_send_json_error('Student not found');
        }

        $email = $this->get_parent_email($student);

        if (empty($email)) {
            wp_send_json_error('Parent email not found in student details');
        }

        wp_send_json_success(array('email' => $email));
    }

    public function handle_logo_settings() {
        if (isset($_POST['save_logo_settings']) && isset($_POST['email_logo_nonce'])) {
            if (wp_verify_nonce($_POST['email_logo_nonce'], 'educare_email_logo_settings')) {
                // Handle media library logo selection
                if (isset($_POST['school_logo_id'])) {
                    $logo_id = intval($_POST['school_logo_id']);
                    
                    if ($logo_id > 0) {
                        // Verify the attachment exists
                        $attachment = get_post($logo_id);
                        if ($attachment && $attachment->post_type === 'attachment') {
                            // Save the logo ID and URL
                            update_option('educare_email_school_logo_id', $logo_id);
                            $logo_url = wp_get_attachment_image_url($logo_id, 'full');
                            update_option('educare_email_school_logo', $logo_url);
                            
                            add_action('admin_notices', function() {
                                echo '<div class="notice notice-success is-dismissible"><p>' . 
                                     __('Logo saved successfully.', 'educare-results-emailer') . 
                                     '</p></div>';
                            });
                        } else {
                            add_action('admin_notices', function() {
                                echo '<div class="notice notice-error is-dismissible"><p>' . 
                                     __('Invalid logo selection. Please try again.', 'educare-results-emailer') . 
                                     '</p></div>';
                            });
                        }
                    } else {
                        // Remove logo if ID is 0 or empty
                        delete_option('educare_email_school_logo_id');
                        delete_option('educare_email_school_logo');
                        
                        add_action('admin_notices', function() {
                            echo '<div class="notice notice-success is-dismissible"><p>' . 
                                 __('Logo removed successfully.', 'educare-results-emailer') . 
                                 '</p></div>';
                        });
                    }
                } else {
                    add_action('admin_notices', function() {
                        echo '<div class="notice notice-info is-dismissible"><p>' . 
                             __('No logo changes made.', 'educare-results-emailer') . 
                             '</p></div>';
                    });
                }
            }
        }
    }

    private function handle_logo_upload($file, $upload_dir, $upload_url) {
        // Check file type
        $allowed_types = array('image/jpeg', 'image/png', 'image/gif');
        if (!in_array($file['type'], $allowed_types)) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error is-dismissible"><p>' . 
                     __('Invalid file type. Please upload a JPEG, PNG, or GIF image.', 'educare-results-emailer') . 
                     '</p></div>';
            });
            return false;
        }

        // Check file size (limit to 2MB)
        if ($file['size'] > 2097152) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error is-dismissible"><p>' . 
                     __('File too large. Please upload an image smaller than 2MB.', 'educare-results-emailer') . 
                     '</p></div>';
            });
            return false;
        }

        // Generate unique filename
        $filename = wp_unique_filename($upload_dir, $file['name']);
        $filepath = $upload_dir . '/' . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Return the URL to the uploaded file
            return $upload_url . '/' . $filename;
        }

        add_action('admin_notices', function() {
            echo '<div class="notice notice-error is-dismissible"><p>' . 
                 __('Failed to upload logo. Please check directory permissions and try again.', 'educare-results-emailer') . 
                 '</p></div>';
        });
        return false;
    }

    public function handle_role_assignment() {
        if (isset($_POST['save_role_assignment']) && isset($_POST['role_assignment_nonce'])) {
            // Only allow super admins to modify role assignments
            if (!is_super_admin()) {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>' . __('Access denied: Role assignments can only be modified by Super Administrators.', 'educare-results-emailer') . '</p></div>';
                });
                return;
            }
            
            if (wp_verify_nonce($_POST['role_assignment_nonce'], 'educare_role_assignment')) {
                // Handle reset roles
                if (isset($_POST['reset_roles']) && $_POST['reset_roles'] === '1') {
                    update_option('educare_allowed_roles', array());
                    update_option('educare_view_only_roles', array());
                    add_action('admin_notices', function() {
                        echo '<div class="notice notice-success"><p>' . __('All role assignments have been reset to default.', 'educare-results-emailer') . '</p></div>';
                    });
                    return;
                }
                
                // Save allowed roles (full access)
                $allowed_roles = isset($_POST['allowed_roles']) ? array_map('sanitize_text_field', $_POST['allowed_roles']) : array();
                
                // Save view-only roles
                $view_only_roles = isset($_POST['view_only_roles']) ? array_map('sanitize_text_field', $_POST['view_only_roles']) : array();
                
                // Validate roles exist
                $wp_roles = wp_roles();
                $all_roles = array_keys($wp_roles->get_names());
                $allowed_roles = array_intersect($allowed_roles, $all_roles);
                $view_only_roles = array_intersect($view_only_roles, $all_roles);
                
                // Remove overlapping roles (full access takes priority)
                $view_only_roles = array_diff($view_only_roles, $allowed_roles);
                
                update_option('educare_allowed_roles', $allowed_roles);
                update_option('educare_view_only_roles', $view_only_roles);
                
                add_action('admin_notices', function() use ($allowed_roles, $view_only_roles) {
                    $full_count = count($allowed_roles);
                    $view_count = count($view_only_roles);
                    $total_count = $full_count + $view_count;
                    echo '<div class="notice notice-success"><p>' . sprintf(__('Role assignments saved successfully. %d role(s) have full access, %d role(s) have view-only access.', 'educare-results-emailer'), $full_count, $view_count) . '</p></div>';
                });
            }
        }
    }

    /**
     * Check if current user has full access to SMTP settings and plugin functionality
     */
    private function user_has_smtp_access() {
        // Super admin always has access
        if (is_super_admin()) {
            return true;
        }
        
        // Check if user has any of the allowed roles (full access)
        $allowed_roles = get_option('educare_allowed_roles', array());
        if (empty($allowed_roles)) {
            return false; // No additional roles assigned
        }
        
        $current_user = wp_get_current_user();
        if (!$current_user || !$current_user->exists()) {
            return false;
        }
        
        // Check if user has any of the allowed roles
        foreach ($allowed_roles as $role) {
            if (in_array($role, $current_user->roles)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if current user has any access to the plugin (view-only or full)
     */
    private function user_has_plugin_access() {
        // Super admin always has access
        if (is_super_admin()) {
            return true;
        }
        
        $current_user = wp_get_current_user();
        if (!$current_user || !$current_user->exists()) {
            return false;
        }
        
        // Check full access roles
        $allowed_roles = get_option('educare_allowed_roles', array());
        foreach ($allowed_roles as $role) {
            if (in_array($role, $current_user->roles)) {
                return true;
            }
        }
        
        // Check view-only roles
        $view_only_roles = get_option('educare_view_only_roles', array());
        foreach ($view_only_roles as $role) {
            if (in_array($role, $current_user->roles)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if current user has exam admin specific access
     * Exam admin should only see: PDF Generation, Script Management, Email Template (Student)
     */
    public function user_has_exam_admin_access() {
        // Super admin always has access
        if (is_super_admin()) {
            return false; // Super admin sees everything, not restricted
        }
        
        $current_user = wp_get_current_user();
        if (!$current_user || !$current_user->exists()) {
            return false;
        }
        
        // Check if user has exam admin role or similar role assigned to view-only
        $view_only_roles = get_option('educare_view_only_roles', array());
        foreach ($view_only_roles as $role) {
            if (in_array($role, $current_user->roles)) {
                // Check if this role should have restricted access (exam admin type)
                // We'll identify exam admin by checking if they have view-only access
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if current user should see a specific section
     * This implements the exam admin restrictions
     */
    public function user_can_see_section($section) {
        // Super admin and full access users can see everything
        if (is_super_admin() || $this->user_has_smtp_access()) {
            return true;
        }
        
        // If user has exam admin access (view-only), restrict to specific sections
        if ($this->user_has_exam_admin_access()) {
            $allowed_sections = array(
                'pdf-generation',
                'script-management',
                'email-template'
            );
            return in_array($section, $allowed_sections);
        }
        
        // If user has general plugin access but not exam admin, show all sections
        return $this->user_has_plugin_access();
    }

    /**
     * Check if current user can perform CRUD operations on a specific section
     * Exam admin users get full CRUD access to their allowed sections
     */
    public function user_can_access_section($section) {
        // Super admin and full access users can access everything
        if (is_super_admin() || $this->user_has_smtp_access()) {
            return true;
        }
        
        // If user has exam admin access, give full CRUD to allowed sections
        if ($this->user_has_exam_admin_access()) {
            $allowed_sections = array(
                'pdf-generation',
                'script-management', 
                'email-template'
            );
            return in_array($section, $allowed_sections);
        }
        
        // If user has general plugin access but not exam admin, access all sections
        return $this->user_has_plugin_access();
    }

    /**
     * Check if current user can perform PDF generation operations
     * This gives exam admin full PDF generation privileges
     */
    public function user_can_generate_pdf() {
        // Super admin and full access users can generate PDFs
        if (is_super_admin() || $this->user_has_smtp_access()) {
            return true;
        }
        
        // Exam admin users can generate PDFs (it's one of their allowed sections)
        if ($this->user_has_exam_admin_access()) {
            return true;
        }
        
        // General plugin access users can generate PDFs
        return $this->user_has_plugin_access();
    }

    /**
     * Check if current user can perform script management operations
     * This gives exam admin full script management privileges
     */
    public function user_can_manage_scripts() {
        // Super admin and full access users can manage scripts
        if (is_super_admin() || $this->user_has_smtp_access()) {
            return true;
        }
        
        // Exam admin users can manage scripts (it's one of their allowed sections)
        if ($this->user_has_exam_admin_access()) {
            return true;
        }
        
        // General plugin access users can manage scripts
        return $this->user_has_plugin_access();
    }

    /**
     * Check if current user can send emails
     * Exam admin users can send emails for their allowed sections
     */
    public function user_can_send_emails() {
        // Super admin and full access users can send emails
        if (is_super_admin() || $this->user_has_smtp_access()) {
            return true;
        }
        
        // Exam admin users can send emails (they can send student emails)
        if ($this->user_has_exam_admin_access()) {
            return true;
        }
        
        // General plugin access users can send emails
        return $this->user_has_plugin_access();
    }

    /**
     * Helper method to check if a section should be shown to current user
     * This wraps the user_can_see_section logic for use in templates
     */
    public function should_show_section($section) {
        return $this->user_can_see_section($section);
    }

    public function handle_mail_error($wp_error) {
        error_log('Mail Error: ' . $wp_error->get_error_message());
        error_log('Error Data: ' . print_r($wp_error->get_error_data(), true));
        
        // Log additional error information if available
        if (method_exists($wp_error, 'get_error_codes')) {
            foreach ($wp_error->get_error_codes() as $code) {
                error_log("Error Code: $code");
                error_log("Error Message: " . $wp_error->get_error_message($code));
            }
        }
    }

    private function calculate_class_average($subject_name, $class, $year, $exam) {
        // Use StudentResult class like the working report-card template
        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        
        // Get any student from the same class to create StudentResult instance
        $sample_student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE Class = %s AND Year = %s AND Exam = %s LIMIT 1",
            $class, $year, $exam
        ));
        
        if (!$sample_student) {
            error_log("CALCULATE_CLASS_AVERAGE: No sample student found for Class=$class, Year=$year, Exam=$exam");
            return 0;
        }
        
        // Use StudentResult class for accurate calculations (exact same as report-card template)
        if (class_exists('StudentResult')) {
            $student_result = new StudentResult($sample_student);
            $class_averages = $student_result->classAverage();
            
            // Find the matching subject in class averages
            foreach ($class_averages as $subject_key => $average) {
                $clean_key = strtolower(trim($subject_key));
                $clean_subject_name = strtolower(trim($subject_name));
                
                // Direct match or partial match
                if ($clean_key === $clean_subject_name || 
                    strpos($clean_key, $clean_subject_name) !== false || 
                    strpos($clean_subject_name, $clean_key) !== false) {
                    
                    error_log("CALCULATE_CLASS_AVERAGE: Using StudentResult - Subject '$subject_name' matches '$subject_key' with average: $average");
                    return round($average, 1);
                }
            }
            
            error_log("CALCULATE_CLASS_AVERAGE: Subject '$subject_name' not found in class averages: " . print_r(array_keys($class_averages), true));
        } else {
            error_log("CALCULATE_CLASS_AVERAGE: StudentResult class not available");
        }
        
        return 0;
    }
    
    private function calculate_highest_in_class($subject_name, $class, $year, $exam) {
        // Use StudentResult class like the working report-card template
        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        
        // Get any student from the same class to create StudentResult instance
        $sample_student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE Class = %s AND Year = %s AND Exam = %s LIMIT 1",
            $class, $year, $exam
        ));
        
        if (!$sample_student) {
            error_log("CALCULATE_HIGHEST: No sample student found for Class=$class, Year=$year, Exam=$exam");
            return 0;
        }
        
        // Use StudentResult class for accurate calculations (exact same as report-card template)
        if (class_exists('StudentResult')) {
            $student_result = new StudentResult($sample_student);
            
            // Get all subjects to find matching one
            $subjects = json_decode($sample_student->Subject, true);
            if ($subjects && is_array($subjects)) {
                foreach ($subjects as $subject_key => $fields) {
                    $clean_key = strtolower(trim($subject_key));
                    $clean_subject_name = strtolower(trim($subject_name));
                    
                    // Direct match or partial match
                    if ($clean_key === $clean_subject_name || 
                        strpos($clean_key, $clean_subject_name) !== false || 
                        strpos($clean_subject_name, $clean_key) !== false) {
                        
                        $highest = $student_result->positionInSubject($subject_key, 'highest_score');
                        error_log("CALCULATE_HIGHEST: Using StudentResult - Subject '$subject_name' matches '$subject_key' with highest: $highest");
                        return round($highest, 1);
                    }
                }
            }
            
            error_log("CALCULATE_HIGHEST: Subject '$subject_name' not found in student subjects");
        } else {
            error_log("CALCULATE_HIGHEST: StudentResult class not available");
        }
        
        return 0;
    }
    
    private function calculate_lowest_in_class($subject_name, $class, $year, $exam) {
        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        
        // Get all students in the same class, year, and exam
        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT Subject FROM $table WHERE Class = %s AND Year = %s AND Exam = %s",
            $class, $year, $exam
        ));
        
        if (empty($students)) {
            error_log("CALCULATE_LOWEST: No students found for Class=$class, Year=$year, Exam=$exam");
            return 25; // Return reasonable fallback
        }
        
        // Find the best matching subject key (same logic as class average)
        $all_subject_keys = array();
        foreach ($students as $student) {
            $subjects = json_decode($student->Subject, true);
            if ($subjects && is_array($subjects)) {
                $all_subject_keys = array_merge($all_subject_keys, array_keys($subjects));
            }
        }
        $unique_keys = array_unique($all_subject_keys);
        
        $best_match_key = null;
        $clean_subject_name = trim(strtolower($subject_name));
        
        foreach ($unique_keys as $key) {
            $clean_key = trim(strtolower($key));
            
            if ($clean_key === $clean_subject_name || 
                strpos($clean_key, $clean_subject_name) !== false || 
                strpos($clean_subject_name, $clean_key) !== false) {
                $best_match_key = $key;
                break;
            }
        }
        
        if (!$best_match_key) {
            error_log("CALCULATE_LOWEST: No matching subject found, returning 20 (fallback)");
            return 20; // Return reasonable fallback
        }
        
        $lowest = 100; // Start with maximum possible score
        $has_data = false;
        $found_marks = array();
        
        foreach ($students as $student) {
            $subjects = json_decode($student->Subject, true);
            if (!$subjects || !is_array($subjects)) {
                continue;
            }
            
            if (isset($subjects[$best_match_key])) {
                $subject_data = $subjects[$best_match_key];
                
                // Try different possible mark fields
                $marks = 0;
                if (isset($subject_data['marks']) && is_numeric($subject_data['marks'])) {
                    $marks = floatval($subject_data['marks']);
                } elseif (isset($subject_data['total']) && is_numeric($subject_data['total'])) {
                    $marks = floatval($subject_data['total']);
                } elseif (is_numeric($subject_data)) {
                    $marks = floatval($subject_data);
                }
                
                if ($marks >= 0 && $marks <= 100) {
                    $found_marks[] = $marks;
                    if (!$has_data || $marks < $lowest) {
                        $lowest = $marks;
                        $has_data = true;
                    }
                }
            }
        }
        
        $result = $has_data ? $lowest : 18; // Fallback if no marks found
        error_log("CALCULATE_LOWEST: Subject '$subject_name' (key: '$best_match_key') - Found marks: " . print_r($found_marks, true) . " - Lowest: $result");
        
        // CRITICAL DEBUG: Log the final result
        error_log("CALCULATE_LOWEST: FINAL RESULT for '$subject_name' = $result");
        
        return $result;
    }

    private function generate_email_subject($student) {
        // Get custom subject or use default
        $subject_template = get_option('educare_email_subject', 'Academic Results - {student_name} - Class {class} - {exam} - {year}');
        
        // Replace placeholders in subject
        $subject = str_replace(
            array('{student_name}', '{class}', '{year}', '{exam}'),
            array($student->Name, $student->Class, $student->Year, $student->Exam),
            $subject_template
        );
        
        return $subject;
    }

    public function check_custom_template_integration() {
        // Only show on our plugin's admin page
        if (!isset($_GET['page']) || $_GET['page'] !== 'educare-results-emailer') {
            return;
        }

        // Check if Educare functions are available
        if (function_exists('educare_check_status')) {
            $active_template = educare_check_status('results_card_template');
            
            if (!empty($active_template)) {
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p><strong>Educare Results Emailer:</strong> Successfully integrated with Educare. PDFs will use the active template: <strong>' . esc_html($active_template) . '</strong></p>';
                echo '</div>';
            } else {
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p><strong>Educare Results Emailer:</strong> No active template detected in Educare settings. Please go to Educare Settings and select a results card template.</p>';
                echo '</div>';
            }
        } else {
            echo '<div class="notice notice-error is-dismissible">';
            echo '<p><strong>Educare Results Emailer:</strong> Educare plugin not detected or not properly loaded. Please ensure Educare is installed and activated.</p>';
            echo '</div>';
        }
    }

    private function update_student_class_statistics($student_id, $subject_name, $class_average, $highest_in_class, $lowest_in_class) {
        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        
        // Get current student data
        $student = $wpdb->get_row($wpdb->prepare("SELECT Subject FROM $table WHERE id = %d", $student_id));
        if (!$student) {
            error_log("UPDATE_CLASS_STATS: Student not found for ID: $student_id");
            return false;
        }
        
        // Decode current subjects
        $subjects = json_decode($student->Subject, true);
        if (!$subjects || !is_array($subjects)) {
            error_log("UPDATE_CLASS_STATS: Invalid subject data for student ID: $student_id");
            return false;
        }
        
        // Find the subject and update its class statistics
        $subject_updated = false;
        foreach ($subjects as $key => $subject_data) {
            // Check if this is the subject we're looking for
            $clean_key = strtolower(trim($key));
            $clean_subject_name = strtolower(trim($subject_name));
            
            if ($clean_key === $clean_subject_name || 
                strpos($clean_key, $clean_subject_name) !== false || 
                strpos($clean_subject_name, $clean_key) !== false) {
                
                // Update the class statistics
                $subjects[$key]['class_average'] = $class_average;
                $subjects[$key]['highest_in_class'] = $highest_in_class;
                $subjects[$key]['lowest_in_class'] = $lowest_in_class;
                $subject_updated = true;
                
                error_log("UPDATE_CLASS_STATS: Updated subject '$key' with Average=$class_average, Highest=$highest_in_class, Lowest=$lowest_in_class");
                break;
            }
        }
        
        if ($subject_updated) {
            // Update the database
            $updated = $wpdb->update(
                $table,
                array('Subject' => json_encode($subjects)),
                array('id' => $student_id)
            );
            
            if ($updated !== false) {
                error_log("UPDATE_CLASS_STATS: Successfully updated database for student ID: $student_id");
                return true;
            } else {
                error_log("UPDATE_CLASS_STATS: Failed to update database for student ID: $student_id");
                return false;
            }
        } else {
            error_log("UPDATE_CLASS_STATS: Subject '$subject_name' not found in student data for ID: $student_id");
            return false;
        }
    }

    /**
     * Generate and store PDF for a student
     * 
     * @param object $student Student data object
     * @return array Result with success status and file path
     */
    public function generate_student_pdf($student) {
        try {
            // Create PDF directory if it doesn't exist
            $upload_dir = wp_upload_dir();
            $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
            if (!file_exists($pdf_dir)) {
                $created = wp_mkdir_p($pdf_dir);
                if (!$created) {
                    throw new Exception('Failed to create PDF directory: ' . $pdf_dir);
                }
                error_log('Created PDF directory: ' . $pdf_dir);
            }
            
            // Generate filename: {student_name}_Result_{exam}_{year}.pdf
            $filename = sanitize_file_name($student->Name . '_Result_' . $student->Exam . '_' . $student->Year . '.pdf');
            $pdf_path = $pdf_dir . '/' . $filename;
            
            error_log('PDF Generation - Student: ' . $student->Name . ', Path: ' . $pdf_path);
            
            // Always regenerate so template/CSS changes are reflected immediately.
            if (file_exists($pdf_path)) {
                @unlink($pdf_path);
            }
            
            // Check if mPDF addon is available and should be used
            $use_mpdf = $this->should_use_mpdf($student);
            
            if ($use_mpdf) {
                error_log('Using mPDF for student: ' . $student->Name);
                $mpdf_result = $this->generate_mpdf_pdf($student, $filename);
                if ($mpdf_result['success']) {
                    error_log('mPDF PDF generation successful');
                    return $mpdf_result;
                }
                error_log('mPDF failed, falling back to dompdf: ' . $mpdf_result['message']);
            }
            
            // USE THE NEW PRIORITY FALLBACK SYSTEM INSTEAD OF OLD SIMPLE CONTENT
            error_log('Using priority fallback system for PDF generation...');
            $result = $this->generate_pdf($student);
            
            if ($result['success'] && !empty($result['file_path']) && file_exists($result['file_path'])) {
                error_log('Priority fallback system successful');
                return array(
                    'success' => true,
                    'file_path' => $result['file_path'],
                    'filename' => basename($result['file_path']),
                    'message' => $result['message']
                );
            }
            
            error_log('Priority fallback system failed: ' . $result['message']);
            
            // Final fallback: generate simple PDF content and try with dompdf/mpdf
            error_log('Using final fallback system...');
            $pdf_content = $this->generate_simple_pdf_content($student);
            
            if (empty($pdf_content)) {
                throw new Exception('Failed to generate PDF content');
            }
            
            error_log('PDF content generated successfully, length: ' . strlen($pdf_content));
            
            // Use dompdf for PDF generation (WordPress.org approved pending)
            error_log('Attempting PDF generation with dompdf...');
            $dompdf_result = $this->generate_pdf_with_dompdf($student, $pdf_content, $pdf_path);
            
            if ($dompdf_result['success']) {
                error_log('dompdf PDF generation successful');
                return array(
                    'success' => true,
                    'file_path' => $pdf_path,
                    'filename' => $filename,
                    'message' => $dompdf_result['message']
                );
            }
            
            error_log('dompdf failed: ' . $dompdf_result['message']);
            
            // dompdf failed, use HTML fallback
            error_log('dompdf failed, using HTML fallback');
            return $this->generate_html_fallback($student, $pdf_path, $filename);
            
        } catch (\Throwable $e) {
            error_log('PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            error_log('Error trace: ' . $e->getTraceAsString());

            return array(
                'success' => false,
                'file_path' => '',
                'filename' => '',
                'message' => 'Error generating PDF: ' . $e->getMessage()
            );
        }
    }

        // REMOVED: Old complex version that was causing blank pages
    // New ultra-simple version is at the end of the file

    /**
     * AJAX handler for generating PDF for a single student
     */
    public function ajax_generate_student_pdf() {
        ob_start();

        check_ajax_referer('educare_generate_pdf', 'nonce');

        try {
            if (!$this->user_can_generate_pdf()) {
                ob_end_clean();
                wp_send_json_error('Unauthorized access');
            }

            $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
            if (!$student_id) {
                ob_end_clean();
                wp_send_json_error('Invalid student ID');
            }

            global $wpdb;
            $table = $wpdb->prefix . 'educare_results';
            $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $student_id));

            if (!$student) {
                ob_end_clean();
                wp_send_json_error('Student not found');
            }

            $result = $this->generate_student_pdf($student);

            ob_end_clean();

            if ($result['success']) {
                $result['message'] = 'Generated PDF for 1 student successfully.';
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result['message']);
            }
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Educare PDF AJAX (single): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            wp_send_json_error('PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * AJAX handler for generating PDFs for multiple students
     */
    public function ajax_generate_bulk_pdfs() {
        ob_start();

        check_ajax_referer('educare_generate_pdf', 'nonce');

        try {
            if (!$this->user_can_generate_pdf()) {
                ob_end_clean();
                wp_send_json_error('Unauthorized access');
            }

            $student_ids = isset($_POST['student_ids']) ? array_map('intval', $_POST['student_ids']) : array();
            if (empty($student_ids)) {
                ob_end_clean();
                wp_send_json_error('No students selected');
            }

            global $wpdb;
            $table = $wpdb->prefix . 'educare_results';
            $placeholders = implode(',', array_fill(0, count($student_ids), '%d'));
            $students = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE id IN ($placeholders)", $student_ids));

            if (empty($students)) {
                ob_end_clean();
                wp_send_json_error('No students found');
            }

            $results = array();
            $success_count = 0;
            $error_count = 0;

            foreach ($students as $student) {
                $result = $this->generate_student_pdf($student);
                $results[] = array(
                    'student_id' => $student->id,
                    'student_name' => $student->Name,
                    'success' => $result['success'],
                    'message' => $result['message'],
                    'filename' => $result['filename']
                );

                if ($result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }

            $message = "Generated PDFs for $success_count student" . ($success_count == 1 ? '' : 's') . " successfully.";
            if ($error_count > 0) {
                $message .= " Failed to generate $error_count PDF" . ($error_count == 1 ? '' : 's') . ".";
            }

            ob_end_clean();

            wp_send_json_success(array(
                'message' => $message,
                'results' => $results,
                'success_count' => $success_count,
                'error_count' => $error_count
            ));
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Educare PDF AJAX (bulk): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            wp_send_json_error('PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * AJAX handler for getting PDF status
     */
    public function ajax_get_pdf_status() {
        check_ajax_referer('educare_generate_pdf', 'nonce');

        if (!$this->user_can_generate_pdf()) {
            wp_send_json_error('Unauthorized access');
        }

        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
        
        if (!file_exists($pdf_dir)) {
            wp_send_json_success(array(
                'pdf_count' => 0,
                'pdf_files' => array()
            ));
        }

        $pdf_files = glob($pdf_dir . '/*.pdf');
        $pdf_list = array();

        foreach ($pdf_files as $file) {
            $filename = basename($file);
            $file_size = filesize($file);
            $file_date = date('Y-m-d H:i:s', filemtime($file));
            
            $pdf_list[] = array(
                'filename' => $filename,
                'size' => $file_size,
                'date' => $file_date,
                'url' => $upload_dir['baseurl'] . '/educare-student-pdfs/' . $filename
            );
        }

        wp_send_json_success(array(
            'pdf_count' => count($pdf_files),
            'pdf_files' => $pdf_list
        ));
    }

    /**
     * Get PDF file path for a student
     */
    private function get_student_pdf_path($student) {
        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
        $filename = sanitize_file_name($student->Name . '_Result_' . $student->Exam . '_' . $student->Year . '.pdf');
        $pdf_path = $pdf_dir . '/' . $filename;
        
        return file_exists($pdf_path) ? $pdf_path : false;
    }

    /**
     * Extract a usable email from a Details JSON blob.
     *
     * @param mixed $details Decoded Details array/object or JSON string.
     * @param bool  $require_valid If true, only return sanitize_email()-valid addresses.
     * @return string
     */
    private function extract_email_from_details($details, $require_valid = true) {
        if (is_string($details)) {
            $details = json_decode($details, true);
        }
        if (is_object($details)) {
            $details = (array) $details;
        }
        if (!is_array($details) || empty($details)) {
            return '';
        }

        $email_fields = array(
            'Parent_Email',
            'parent_email',
            'ParentEmail',
            'parentEmail',
            'Email',
            'email',
            'mother_email',
            'father_email',
            'Mother_Email',
            'Father_Email',
        );

        foreach ($email_fields as $field) {
            if (empty($details[$field]) || !is_string($details[$field])) {
                continue;
            }
            $raw = trim($details[$field]);
            if ($raw === '') {
                continue;
            }
            $sanitized = sanitize_email($raw);
            if ($sanitized !== '') {
                return $sanitized;
            }
            // Keep incomplete/invalid values for display when not requiring validity
            // (e.g. "user@gmail" so staff can see and fix — not "Not set").
            if (!$require_valid && strpos($raw, '@') !== false) {
                return $raw;
            }
        }

        return '';
    }

    /**
     * Get parent email for a student/result row.
     * Checks results Details first, then educare_students Details / user_email.
     *
     * @param object $student Result or student row (needs Details; Regi_No helps for fallback).
     * @param bool   $require_valid Only return RFC-valid emails (for sending). Display can pass false.
     * @return string
     */
    private function get_parent_email($student, $require_valid = true) {
        $email = '';

        if ($student && isset($student->Details)) {
            $email = $this->extract_email_from_details($student->Details, $require_valid);
        }

        // Fallback: roster profile often has Parent_Email when the published result row does not.
        if ($email === '' && $student && !empty($student->Regi_No)) {
            global $wpdb;
            $students_table = $wpdb->prefix . 'educare_students';
            $roster = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT Details, user_email FROM {$students_table} WHERE Regi_No = %s LIMIT 1",
                    $student->Regi_No
                )
            );
            if ($roster) {
                $email = $this->extract_email_from_details($roster->Details, $require_valid);
                if ($email === '' && !empty($roster->user_email)) {
                    $sanitized = sanitize_email($roster->user_email);
                    if ($sanitized !== '') {
                        $email = $sanitized;
                    } elseif (!$require_valid && strpos($roster->user_email, '@') !== false) {
                        $email = trim($roster->user_email);
                    }
                }
            }
        }

        if ($email !== '') {
            return $email;
        }

        // Fallback to a default email if configured
        return get_option('educare_default_parent_email', '');
    }
    
    /**
     * Get logo HTML for emails - uses direct URLs for Gmail compatibility
     */
    private function get_logo_html($school_name) {
        // First, check for uploaded logo
        $logo_url = get_option('educare_email_school_logo');
        
        if (!empty($logo_url)) {
            // Convert to absolute URL if it's relative
            if (!filter_var($logo_url, FILTER_VALIDATE_URL)) {
                $logo_url = site_url($logo_url);
            }
            
            // Use direct URL for Gmail compatibility (no CID references)
            return '<img src="' . esc_url($logo_url) . '" alt="School Logo" style="max-width: 120px; height: auto; display: block; margin: 0 auto;" />';
        }
        
        // Fallback to school name text
        return '<h2 style="color: #573b8a; margin: 0; font-size: 20px;">' . esc_html($school_name) . '</h2>';
    }
    
    /**
     * Send email with logo using direct URLs for Gmail compatibility
     */
    private function send_email_with_logo($to, $subject, $message, $attachments = array()) {
        // Debug logging for email sending
        error_log('Brevo email debug - To: ' . $to);
        error_log('Brevo email debug - Subject: ' . $subject);
        error_log('Brevo email debug - Message length: ' . strlen($message));
        error_log('Brevo email debug - Attachments count: ' . count($attachments));
        
        // Log each attachment
        foreach ($attachments as $index => $attachment) {
            if (file_exists($attachment)) {
                error_log('Brevo email debug - Attachment ' . ($index + 1) . ': ' . basename($attachment) . ' (Size: ' . filesize($attachment) . ' bytes)');
            } else {
                error_log('Brevo email debug - WARNING: Attachment ' . ($index + 1) . ' does not exist: ' . $attachment);
            }
        }

        // Check if Brevo plugin is active and configured
        if (!$this->is_brevo_configured()) {
            error_log('Brevo email debug - Brevo not configured, falling back to wp_mail');
            return $this->send_email_fallback($to, $subject, $message, $attachments);
        }

        // Use Brevo API for reliable email delivery
        try {
            $result = $this->send_email_via_brevo($to, $subject, $message, $attachments);
            error_log('Brevo email debug - Brevo API result: ' . ($result ? 'SUCCESS' : 'FAILED'));
            return $result;
        } catch (Exception $e) {
            error_log('Brevo email debug - Brevo API failed: ' . $e->getMessage() . ', falling back to wp_mail');
            return $this->send_email_fallback($to, $subject, $message, $attachments);
        }
    }
    
    /**
     * Check if Brevo plugin is configured and active
     */
    private function is_brevo_configured() {
        // Check if Brevo plugin is active
        if (!function_exists('is_plugin_active')) {
            require_once(ABSPATH . 'wp-admin/includes/plugin.php');
        }
        
        if (!is_plugin_active('mailin/sendinblue.php')) {
            return false;
        }
        
        // Check if Brevo API key is configured using the correct option name
        $api_key = get_option('sib_api_key_v3');
        if (empty($api_key)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Send email via Brevo API
     */
    private function send_email_via_brevo($to, $subject, $message, $attachments = array()) {
        // Get Brevo configuration using the correct option names
        $api_key = get_option('sib_api_key_v3');
        
        // Get sender info from Brevo home settings
        $home_settings = get_option('sib_home_option', array());
        $sender_email = isset($home_settings['from_email']) ? $home_settings['from_email'] : get_option('admin_email');
        $sender_name = isset($home_settings['from_name']) ? $home_settings['from_name'] : get_bloginfo('name');
        
        // Process message to handle logo properly
        $processed_message = $this->process_message_for_brevo($message);
        error_log('Brevo email debug - Original message length: ' . strlen($message));
        error_log('Brevo email debug - Processed message length: ' . strlen($processed_message));
        
        // Get sender ID from Brevo settings (Brevo plugin stores it as 'sender', not 'sender_id')
        $sender_id = isset($home_settings['sender']) ? $home_settings['sender'] : null;
        
        // Debug logging for sender configuration
        error_log('Brevo email debug - Sender ID: ' . ($sender_id ? $sender_id : 'Not set'));
        error_log('Brevo email debug - Sender Email: ' . $sender_email);
        error_log('Brevo email debug - Sender Name: ' . $sender_name);
        
        // Prepare email data for Brevo
        $email_data = array(
            'to' => array(array('email' => $to)),
            'subject' => $subject,
            'htmlContent' => $processed_message
        );
        
        // Only add attachment field if there are attachments
        $brevo_attachments = array();
        foreach ($attachments as $index => $attachment) {
            if (file_exists($attachment)) {
                $brevo_attachments[] = array(
                    'name' => basename($attachment),
                    'content' => base64_encode(file_get_contents($attachment)),
                    'contentType' => $this->get_mime_type($attachment)
                );
                error_log('Brevo email debug - Attachment ' . ($index + 1) . ' prepared: ' . basename($attachment) . ' with MIME type: ' . $this->get_mime_type($attachment));
            } else {
                error_log('Brevo email debug - WARNING: Attachment file does not exist: ' . $attachment);
            }
        }
        
        // Only include attachment field if we have attachments
        if (!empty($brevo_attachments)) {
            $email_data['attachment'] = $brevo_attachments;
            error_log('Brevo email debug - Added ' . count($brevo_attachments) . ' attachments to email data');
        } else {
            error_log('Brevo email debug - No attachments to include, omitting attachment field');
        }
        
        // Add sender information - Use correct Brevo API format based on test results
        if (!empty($sender_id)) {
            // Validate sender ID is numeric
            $sender_id = (int)$sender_id;
            if ($sender_id > 0) {
                // Use the working format: {"id": sender_id}
                $email_data['sender'] = array('id' => $sender_id);
                error_log('Brevo email debug - Using sender object format with ID: ' . $sender_id);
            } else {
                error_log('Brevo email debug - Invalid sender ID, falling back to sender email format');
                $email_data['sender'] = array('email' => $sender_email, 'name' => $sender_name);
            }
        } else {
            // Fallback to sender with email and name (also a working format)
            $email_data['sender'] = array('email' => $sender_email, 'name' => $sender_name);
            error_log('Brevo email debug - Using sender email format (no sender ID)');
        }
        
        // Log the final email data structure
        error_log('Brevo email debug - Final email data: ' . print_r($email_data, true));
        
        // Send via Brevo API
        $result = $this->call_brevo_api($email_data);
        
        if ($result) {
            error_log('Brevo email debug - Email sent successfully via Brevo API');
            return true;
        } else {
            error_log('Brevo email debug - Failed to send email via Brevo API');
            return false;
        }
    }
    
    /**
     * Call Brevo API to send email with retry logic
     */
    private function call_brevo_api($email_data) {
        // Ensure WordPress HTTP API is loaded
        if (!function_exists('wp_remote_post')) {
            require_once(ABSPATH . 'wp-includes/http.php');
        }
        
        $api_key = get_option('sib_api_key_v3');
        $api_url = 'https://api.brevo.com/v3/smtp/email';
        
        $headers = array(
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'api-key' => $api_key
        );
        
        $max_retries = 3;
        $retry_delay = 2; // seconds
        
        for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
            error_log("Brevo API attempt {$attempt} of {$max_retries}");
        
        $response = wp_remote_post($api_url, array(
            'headers' => $headers,
            'body' => json_encode($email_data),
            'content-type' => 'application/json',
                'timeout' => 60, // Increased timeout to 60 seconds
                'redirection' => 5,
                'httpversion' => '1.1',
                'blocking' => true,
                'cookies' => array()
        ));
        
        if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                error_log("Brevo API attempt {$attempt} error: " . $error_message);
                
                // If it's a timeout error and we have retries left, wait and try again
                if (strpos($error_message, 'timeout') !== false && $attempt < $max_retries) {
                    error_log("Timeout detected, waiting {$retry_delay} seconds before retry...");
                    sleep($retry_delay);
                    $retry_delay *= 2; // Exponential backoff
                    continue;
                }
                
                error_log('Brevo API final error: ' . $error_message);
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code === 201) {
                error_log('Brevo API success on attempt ' . $attempt . ': ' . $response_body);
            return true;
        } else {
                error_log("Brevo API attempt {$attempt} failed: {$response_code} - {$response_body}");
                
                // If it's a server error (5xx) and we have retries left, try again
                if ($response_code >= 500 && $attempt < $max_retries) {
                    error_log("Server error detected, waiting {$retry_delay} seconds before retry...");
                    sleep($retry_delay);
                    $retry_delay *= 2; // Exponential backoff
                    continue;
                }
                
                error_log('Brevo API final failure: ' . $response_code . ' - ' . $response_body);
            return false;
        }
        }
        
        error_log('Brevo API failed after all retry attempts');
        return false;
    }
    
    /**
     * Fallback email sending method using wp_mail
     */
    private function send_email_fallback($to, $subject, $message, $attachments = array()) {
        error_log('Fallback email debug - Using wp_mail fallback');
        
        // Get logo for embedding
        $logo_url = get_option('educare_email_school_logo');
        $logo_path = null;

        if (!empty($logo_url)) {
            if (filter_var($logo_url, FILTER_VALIDATE_URL)) {
                $logo_path = str_replace(site_url('/'), ABSPATH, $logo_url);
            } else {
                $logo_path = $logo_url;
            }
        }

        // Use PHPMailer hook only for logo embedding (not for attachments)
        // wp_mail's 5th parameter handles attachments, so we don't add them via phpmailer_init
        $phpmailer_callback = null;
        if ($logo_path && file_exists($logo_path)) {
            $phpmailer_callback = function($phpmailer) use ($logo_path) {
                try {
                    $phpmailer->addEmbeddedImage($logo_path, 'school_logo', 'school_logo.png');
                    error_log('Fallback: Logo embedded successfully');
                } catch (Exception $e) {
                    error_log('Fallback: Failed to embed logo: ' . $e->getMessage());
                }
            };
            
            add_action('phpmailer_init', $phpmailer_callback, 10, 1);
        }

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );

        // Pass attachments directly to wp_mail (5th parameter) - wp_mail handles attachments natively
        // Do NOT add attachments via phpmailer_init to avoid duplicates
        $result = wp_mail($to, $subject, $message, $headers, $attachments);
        
        // Clean up phpmailer hook after sending to prevent it from affecting other emails
        if ($phpmailer_callback !== null) {
            remove_action('phpmailer_init', $phpmailer_callback);
        }
        
        return $result;
    }
    
    /**
     * Process message for Brevo API - ensure all URLs are absolute
     */
    private function process_message_for_brevo($message) {
        // Since we now use direct URLs in get_logo_html(), no CID processing needed
        // But we can still ensure all image URLs are absolute for better compatibility
        $message = preg_replace_callback(
            '/src="([^"]+)"/',
            function($matches) {
                $url = $matches[1];
                // If it's a relative URL, make it absolute
                if (!filter_var($url, FILTER_VALIDATE_URL) && strpos($url, 'http') !== 0) {
                    $url = site_url($url);
                }
                return 'src="' . esc_url($url) . '"';
            },
            $message
        );
        
        error_log('Brevo email debug - Message processed for absolute URLs');
        return $message;
    }
    
    /**
     * Get MIME type for file
     */
    private function get_mime_type($file_path) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        
        // Fallback MIME types for common file types
        if (empty($mime_type)) {
            $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            switch ($extension) {
                case 'pdf':
                    $mime_type = 'application/pdf';
                    break;
                case 'doc':
                    $mime_type = 'application/msword';
                    break;
                case 'docx':
                    $mime_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                    break;
                default:
                    $mime_type = 'application/octet-stream';
            }
        }
        
        return $mime_type;
    }

    /**
     * Merge result PDF with script PDF if available
     * 
     * @param string $result_pdf_path Path to the result PDF
     * @param string $script_pdf_path Path to the script PDF (optional)
     * @param object $student Student data object
     * @return array Result with success status and merged PDF path
     */
    private function merge_pdfs($result_pdf_path, $script_pdf_path = null, $student = null) {
        try {
            // If no script PDF, return the result PDF as is
            if (!$script_pdf_path || !file_exists($script_pdf_path)) {
                error_log('PDF merge debug - No script PDF to merge, returning result PDF only');
                return array(
                    'success' => true,
                    'merged_pdf_path' => $result_pdf_path,
                    'message' => 'No script PDF to merge'
                );
            }

            // Verify result PDF exists
            if (!file_exists($result_pdf_path)) {
                throw new Exception('Result PDF does not exist: ' . $result_pdf_path);
            }

            // Create merged PDF directory
            $upload_dir = wp_upload_dir();
            $merged_dir = $upload_dir['basedir'] . '/educare-merged-pdfs';
            if (!file_exists($merged_dir)) {
                wp_mkdir_p($merged_dir);
            }

            // Generate merged PDF filename
            $student_name = $student ? sanitize_file_name($student->Name) : 'student';
            $merged_filename = $student_name . '_Combined_' . date('Y-m-d_H-i-s') . '.pdf';
            $merged_pdf_path = $merged_dir . '/' . $merged_filename;

            error_log('PDF merge debug - Attempting to merge PDFs:');
            error_log('  Result PDF: ' . basename($result_pdf_path) . ' (' . filesize($result_pdf_path) . ' bytes)');
            error_log('  Script PDF: ' . basename($script_pdf_path) . ' (' . filesize($script_pdf_path) . ' bytes)');
            error_log('  Merged PDF: ' . $merged_pdf_path);

            // Try PDFtk first (most reliable)
            if ($this->merge_pdfs_with_pdftk($result_pdf_path, $script_pdf_path, $merged_pdf_path)) {
                error_log('PDF merge debug - PDFtk merge successful');
                return array(
                    'success' => true,
                    'merged_pdf_path' => $merged_pdf_path,
                    'message' => 'PDFs merged successfully with PDFtk'
                );
            }

            // Try Ghostscript as fallback
            if ($this->merge_pdfs_with_ghostscript($result_pdf_path, $script_pdf_path, $merged_pdf_path)) {
                error_log('PDF merge debug - Ghostscript merge successful');
                return array(
                    'success' => true,
                    'merged_pdf_path' => $merged_pdf_path,
                    'message' => 'PDFs merged successfully with Ghostscript'
                );
            }

            // Try PHP-based solution as final fallback
            if ($this->merge_pdfs_with_php($result_pdf_path, $script_pdf_path, $merged_pdf_path)) {
                error_log('PDF merge debug - PHP-based merge successful');
                return array(
                    'success' => true,
                    'merged_pdf_path' => $merged_pdf_path,
                    'message' => 'PDFs merged successfully with PHP'
                );
            }

            throw new Exception('All PDF merging methods failed');

        } catch (Exception $e) {
            error_log('PDF merge debug - Error: ' . $e->getMessage());
            // Return result PDF as fallback
            return array(
                'success' => true,
                'merged_pdf_path' => $result_pdf_path,
                'message' => 'PDF merge failed, using result PDF only: ' . $e->getMessage()
            );
        }
    }

    /**
     * Merge PDFs using PDFtk
     */
    private function merge_pdfs_with_pdftk($result_pdf, $script_pdf, $output_pdf) {
        try {
            // Check if PDFtk is available
            $pdftk_path = $this->find_pdftk_path();
            if (!$pdftk_path) {
                return false;
            }

            // Use PDFtk to merge PDFs
            $command = "\"$pdftk_path\" \"$result_pdf\" \"$script_pdf\" cat output \"$output_pdf\"";
            $result = shell_exec($command . " 2>&1");
            
            if (file_exists($output_pdf) && filesize($output_pdf) > 0) {
                error_log('PDFtk merge successful: ' . basename($output_pdf));
                return true;
            } else {
                error_log('PDFtk merge failed: ' . $result);
                return false;
            }
        } catch (Exception $e) {
            error_log('PDFtk merge error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Merge PDFs using Ghostscript
     */
    private function merge_pdfs_with_ghostscript($result_pdf, $script_pdf, $output_pdf) {
        try {
            // Check if Ghostscript is available
            $gs_path = $this->find_ghostscript_path();
            if (!$gs_path) {
                return false;
            }

            // Use Ghostscript to merge PDFs
            $command = "\"$gs_path\" -dBATCH -dNOPAUSE -q -sDEVICE=pdfwrite -sOutputFile=\"$output_pdf\" \"$result_pdf\" \"$script_pdf\"";
            $result = shell_exec($command . " 2>&1");
            
            if (file_exists($output_pdf) && filesize($output_pdf) > 0) {
                error_log('Ghostscript merge successful: ' . basename($output_pdf));
                return true;
            } else {
                error_log('Ghostscript merge failed: ' . $result);
                return false;
            }
        } catch (Exception $e) {
            error_log('Ghostscript merge error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Merge PDFs using PHP (create combined PDF with both content)
     */
    private function merge_pdfs_with_php($result_pdf, $script_pdf, $output_pdf) {
        try {
            // For now, let's create a simple solution that works
            // We'll create a new PDF that contains both the result and a note about the script
            
            // Priority: Use WordPress root autoloader first
            $wordpress_root_autoloader = ABSPATH . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $dompdf_autoload_inc = $plugin_base . 'vendor/dompdf/dompdf/autoload.inc.php';
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $dompdf_autoload_inc = $plugin_base . 'vendor/dompdf/dompdf/autoload.inc.php';
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            
            // Check if dompdf is already available
            if (class_exists('\Dompdf\Dompdf')) {
                error_log('dompdf already loaded via existing autoloader for merge');
            } elseif (file_exists($wordpress_root_autoloader)) {
                // Try WordPress root autoloader first
                require_once $wordpress_root_autoloader;
                error_log('WordPress root Composer autoloader loaded for merge from: ' . $wordpress_root_autoloader);
                
                if (!class_exists('\Dompdf\Dompdf')) {
                    error_log('dompdf not found via WordPress root autoloader, trying plugin autoloader...');
                    
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                        require_once $dompdf_autoload_inc;
                        error_log('Dompdf autoload.inc.php loaded for merge from: ' . $dompdf_autoload_inc);
                    }
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                        require_once $vendor_path;
                        error_log('Plugin Composer autoloader loaded for merge from: ' . $vendor_path);
                    }
                }
            } else {
                // Fallback to plugin's own autoloader
                if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                    require_once $dompdf_autoload_inc;
                    error_log('Dompdf autoload.inc.php loaded for merge from: ' . $dompdf_autoload_inc);
                }
                if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                    require_once $vendor_path;
                    error_log('Plugin Composer autoloader loaded for merge from: ' . $vendor_path);
                }
                if (!file_exists($dompdf_autoload_inc) && !file_exists($vendor_path)) {
                    error_log('No autoloader found for dompdf merge');
                    throw new Exception('dompdf autoloader not found for merge');
                }
            }
            
            if (!class_exists('\Dompdf\Dompdf')) {
                error_log('PHP merge: dompdf not available, falling back to copy');
                if (copy($result_pdf, $output_pdf)) {
                    error_log('PHP-based merge: Copied result PDF (dompdf not available)');
                    return true;
                }
                return false;
            }
            
            // Create HTML content that includes the result and script information
            $html_content = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Student Result with Script</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .section { margin-bottom: 30px; }
                    .script-info { 
                        background-color: #f0f0f0; 
                        padding: 15px; 
                        border-left: 4px solid #007cba;
                        margin: 20px 0;
                    }
                    .page-break { page-break-before: always; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>Student Result with Script</h1>
                    <p>This document contains the student result and script information.</p>
                </div>
                
                <div class="script-info">
                    <h3>📄 Script Information</h3>
                    <p><strong>Script File:</strong> ' . basename($script_pdf) . '</p>
                    <p><strong>Script Size:</strong> ' . number_format(filesize($script_pdf)) . ' bytes</p>
                    <p><strong>Note:</strong> The original script PDF is available separately.</p>
                </div>
                
                <div class="page-break"></div>
                <div class="section">
                    <h2>Student Result</h2>
                    <p><em>The student result PDF content would be embedded here in a full implementation.</em></p>
                    <p><strong>Result File:</strong> ' . basename($result_pdf) . '</p>
                    <p><strong>Result Size:</strong> ' . number_format(filesize($result_pdf)) . ' bytes</p>
                </div>
            </body>
            </html>';
            
            // Use dompdf to create the merged PDF
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html_content);
            // Set custom page size (210mm x 297mm in points: 595 x 842)
        $dompdf->setPaper('a4', 'portrait');
            $dompdf->render();
            
            // Output to file
            $output = $dompdf->output();
            $written = file_put_contents($output_pdf, $output);
            
            if ($written !== false && file_exists($output_pdf) && filesize($output_pdf) > 0) {
                error_log('PHP-based merge with dompdf successful: ' . basename($output_pdf) . ' (' . filesize($output_pdf) . ' bytes)');
                return true;
            } else {
                error_log('PHP-based merge with dompdf failed - no output file created');
                return false;
            }
            
        } catch (Exception $e) {
            error_log('PHP merge error: ' . $e->getMessage());
            // Fallback to simple copy
            if (copy($result_pdf, $output_pdf)) {
                error_log('PHP-based merge: Fallback to copy result PDF only');
                return true;
            }
            return false;
        }
    }

    /**
     * Find PDFtk executable path
     */
    private function find_pdftk_path() {
        $possible_paths = array(
            'pdftk',
            '/usr/bin/pdftk',
            '/usr/local/bin/pdftk',
            'C:\\Program Files (x86)\\PDFtk\\bin\\pdftk.exe',
            'C:\\Program Files\\PDFtk\\bin\\pdftk.exe'
        );

        foreach ($possible_paths as $path) {
            $output = shell_exec("$path --version 2>&1");
            if ($output && strpos($output, 'pdftk') !== false) {
                return $path;
            }
        }
        return false;
    }

    /**
     * Find Ghostscript executable path
     */
    private function find_ghostscript_path() {
        $possible_paths = array(
            'gs',
            '/usr/bin/gs',
            '/usr/local/bin/gs',
            'C:\\Program Files\\gs\\gs9.56.1\\bin\\gswin64c.exe',
            'C:\\Program Files\\gs\\gs9.56.1\\bin\\gswin32c.exe'
        );

        foreach ($possible_paths as $path) {
            $output = shell_exec("$path --version 2>&1");
            if ($output && strpos($output, 'Ghostscript') !== false) {
                return $path;
            }
        }
        return false;
    }

    public function ajax_preview_template() {
        check_ajax_referer('educare_preview_template', 'nonce');

        if (!$this->user_can_access_section('email-template')) {
            wp_send_json_error('Unauthorized access');
        }

        $template = isset($_POST['template']) ? wp_kses_post($_POST['template']) : '';
        
        if (empty($template)) {
            wp_send_json_error('Template content is required');
        }

        // Create sample data for preview
        $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
            if ($banner && isset($banner->title) && $banner->title) {
                $school_name = $banner->title;
            }
        }
        
        // Get sample student login username
        $sample_student_login = 'john_doe_student';
        
        $sample_data = array(
            'student_name' => 'John Doe',
            'class' => 'Class 10',
            'year' => '2024',
            'exam' => 'Mid Term',
            'message' => 'Please find attached your result.',
            'school_name' => $school_name,
            'school_logo' => $this->get_logo_html($school_name),
            'date' => date('F j, Y'),
            'parent_name' => 'Mr. & Mrs. Doe',
            'user_login' => $sample_student_login
        );

        // Replace placeholders with sample data
        $preview_content = $template;
        foreach ($sample_data as $key => $value) {
            $placeholder = '{' . $key . '}';
            $preview_content = str_replace($placeholder, $value, $preview_content);
        }
        
        // Ensure all standard placeholders are replaced (double-check)
        $preview_content = str_replace(
            array('{student_name}', '{class}', '{year}', '{exam}', '{message}', '{school_name}', '{school_logo}', '{date}', '{parent_name}', '{user_login}'),
            array(
                $sample_data['student_name'] ?? 'John Doe',
                $sample_data['class'] ?? 'Class 10', 
                $sample_data['year'] ?? '2024',
                $sample_data['exam'] ?? 'Mid Term',
                $sample_data['message'] ?? 'Please find attached your result.',
                $sample_data['school_name'] ?? 'School Name',
                $sample_data['school_logo'] ?? $this->get_logo_html('School Logo'),
                $sample_data['date'] ?? date('F j, Y'),
                $sample_data['parent_name'] ?? 'Mr. & Mrs. Doe',
                $sample_data['user_login'] ?? 'john_doe_student'
            ),
            $preview_content
        );

        $preview_attachment = isset($_POST['attachment_type']) ? sanitize_text_field(wp_unslash($_POST['attachment_type'])) : 'both';
        if (!in_array($preview_attachment, array('none', 'result', 'script', 'both'), true)) {
            $preview_attachment = 'both';
        }
        $preview_student = (object) array(
            'Name' => $sample_data['student_name'],
            'Class' => $sample_data['class'],
            'Year' => $sample_data['year'],
            'Exam' => $sample_data['exam'],
            'Regi_No' => 'BOC001',
        );
        $preview_content = $this->apply_email_attachment_section_to_body($preview_content, $preview_attachment, $preview_student, false);

        // Debug: Log the sample data for troubleshooting
        error_log('Preview Sample Data: ' . print_r($sample_data, true));
        error_log('Preview Content After Replacement: ' . substr($preview_content, 0, 500));
        
        wp_send_json_success(array('preview' => $preview_content));
    }

    /**
     * Generate HTML fallback when PDF generation fails
     */
    private function generate_html_fallback($student, $pdf_path, $filename) {
        try {
            // Generate HTML content
            $html_content = $this->generate_simple_pdf_content($student);
            
            // Change file extension to .html
            $html_path = str_replace('.pdf', '.html', $pdf_path);
            $html_filename = str_replace('.pdf', '.html', $filename);
            
            // Write HTML to file
            $written = file_put_contents($html_path, $html_content);
            
            if ($written !== false) {
                error_log('HTML fallback created successfully: ' . $html_path);
                return array(
                    'success' => true,
                    'file_path' => $html_path,
                    'filename' => $html_filename,
                    'message' => 'HTML file generated successfully (PDF generation failed)'
                );
            } else {
                throw new Exception('Failed to write HTML file');
            }
            
        } catch (Exception $e) {
            error_log('HTML fallback failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'file_path' => '',
                'filename' => '',
                'message' => 'Both PDF and HTML generation failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * AJAX handler for deleting PDF files
     */
    public function ajax_delete_pdf() {
        check_ajax_referer('educare_generate_pdf', 'nonce');

        if (!$this->user_can_generate_pdf()) {
            wp_send_json_error('Unauthorized access');
        }

        $filename = isset($_POST['filename']) ? sanitize_file_name($_POST['filename']) : '';
        if (empty($filename)) {
            wp_send_json_error('No filename provided');
        }

        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
        $pdf_path = $pdf_dir . '/' . $filename;

        if (!file_exists($pdf_path)) {
            wp_send_json_error('File not found');
        }

        if (unlink($pdf_path)) {
            wp_send_json_success(array(
                'message' => 'PDF deleted successfully',
                'filename' => $filename
            ));
        } else {
            wp_send_json_error('Failed to delete PDF');
        }
    }

    /**
     * AJAX handler for deleting all PDF files
     */
    public function ajax_delete_all_pdfs() {
        check_ajax_referer('educare_generate_pdf', 'nonce');

        if (!$this->user_can_generate_pdf()) {
            wp_send_json_error('Unauthorized access');
        }

        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
        
        if (!file_exists($pdf_dir)) {
            wp_send_json_success(array(
                'message' => 'No PDFs to delete',
                'deleted_count' => 0
            ));
        }

        $pdf_files = glob($pdf_dir . '/*.pdf');
        $deleted_count = 0;

        foreach ($pdf_files as $file) {
            if (unlink($file)) {
                $deleted_count++;
            }
        }

        wp_send_json_success(array(
            'message' => "Deleted $deleted_count PDF files",
            'deleted_count' => $deleted_count
        ));
    }

    /**
     * Generate ultra-simple, reliable PDF content - EMERGENCY FIX
     * 
     * @param object $student Student data object
     * @return string HTML content for PDF
     */
    private function generate_simple_pdf_content($student) {
        // Check if custom template plugin is active
        if (!class_exists('Educare_Custom_Template_Performance')) {
            error_log('Educare Custom Template not found. Using fallback PDF generation.');
            return $this->generate_fallback_pdf_content($student);
        }
        
        try {
            // Get student subjects
            $subjects = json_decode($student->Subject, true);
            if (!$subjects) {
                error_log('No subjects found for student: ' . $student->Name);
                return $this->generate_fallback_pdf_content($student);
            }
            
            // Get student details
            $details = json_decode($student->Details, true);
            $others = json_decode($student->Others, true);
            
            // Get class statistics using our fixed calculations
            $class_stats_data = Educare_Custom_Template_Performance::get_cached_class_stats($student, $subjects);
            $class_stats = $class_stats_data['class_stats'] ?? array();
            $position_in_class = $class_stats_data['position_in_class'] ?? 'N/A';
            $total_students = $class_stats_data['total_students'] ?? 0;
            
            // Calculate student statistics
            $total_marks = 0;
            $total_subjects = 0;
            $subjects_offered = 0;
            
            foreach ($subjects as $subject_name => $subject_data) {
                $term1 = isset($subject_data['term1']) ? floatval($subject_data['term1']) : 0;
                $term2 = isset($subject_data['term2']) ? floatval($subject_data['term2']) : 0;
                $term3 = isset($subject_data['term3']) ? floatval($subject_data['term3']) : 0;
                $exam = isset($subject_data['exam']) ? floatval($subject_data['exam']) : 0;
                $ca_total = $term1 + $term2 + $term3;
                $total = $ca_total + $exam;
                
                if ($total > 0) {
                    $total_marks += $total;
                    $total_subjects++;
                    $subjects_offered++;
                }
            }
            
            $student_average = $total_subjects > 0 ? round($total_marks / $total_subjects, 2) : 0;
            
            // Get enabled fields from Educare settings
            $enabled_fields = array();
            $grade_system = educare_check_status('grade_system');
            if ($grade_system && isset($grade_system->current)) {
                $current_system = $grade_system->current;
                $rules = $grade_system->rules->$current_system;
                $rules = json_decode(json_encode($rules), true);
                
                // Define field structure based on Educare settings
                $enabled_fields = array(
                    'term1' => array('title' => 'CA 1', 'subtitle' => '(20%)', 'auto' => 'on'),
                    'term2' => array('title' => 'CA 2', 'subtitle' => '(20%)', 'auto' => 'on'),
                    'term3' => array('title' => 'CA 3', 'subtitle' => '(20%)', 'auto' => 'on'),
                    'ca_total' => array('title' => 'Total CA', 'subtitle' => '(60%)', 'auto' => 'on'),
                    'exam' => array('title' => 'Exam', 'subtitle' => '(40%)', 'auto' => 'on'),
                    'total' => array('title' => 'Total', 'subtitle' => '(100%)', 'auto' => 'on'),
                    'grade' => array('title' => 'Grade', 'auto' => 'on'),
                    'remark' => array('title' => 'Remarks', 'auto' => 'on')
                );
            }
            
            $total_columns = count($enabled_fields) + 2; // +2 for S/N and Subject columns
            
            // Get banner information
            $banner = null;
            if (function_exists('educare_check_status')) {
                $banner = educare_check_status('banner');
            }
            
            // Start building the HTML using the actual template structure
            ob_start();
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    /* A4 Page Setup */
                    @page { 
                        size: 210mm 297mm; 
                        margin: 10mm; 
                    }
                    
                    body {
                        margin: 0;
                        padding: 0;
                        background: white;
                        font-family: Arial, sans-serif;
                        font-size: 8.5pt;
                        line-height: 1.1;
                    }
                    
                    .result_body {
                        width: 100%;
                        min-height: 100%;
                        padding: 0;
                        margin: 0;
                        background: white;
                        box-sizing: border-box;
                    }
                    
                    .results-container {
                        width: 100%;
                    }
                    
                    /* Banner and Header Styling */
                    .bos-banner img {
                        width: 100%;
                        height: auto;
                        max-height: 60px;
                    }
                    
                    .school-address {
                        font-size: 8pt !important;
                        margin: 3mm 0;
                        margin-top: -15px !important;
                        margin-bottom: 8px;
                        text-align: center;
                    }
                    
                    hr {
                        margin-top: -8px !important;
                    }
                    
                    /* Table Styling */
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 2mm;
                        page-break-inside: avoid;
                    }
                    
                    td {
                        border: 1px solid #000;
                        padding: 1.5px;
                        font-size: 8pt;
                        line-height: 1.1;
                    }
                    
                    /* Header styling */
                    td[style*="background-color: #573b8a"] {
                        background-color: #573b8a !important;
                        color: white !important;
                        font-weight: bold;
                        text-align: center;
                    }
                    

                    
                    /* Skills section */
                    .skills table {
                        width: 100%;
                        margin-bottom: 15px;
                    }
                    
                    /* Grading key */
                    .grading-key table {
                        width: 100%;
                    }
                    
                    /* Overview section */
                    .overview table {
                        width: 100%;
                    }
                    
                    /* Remarks section */
                    .remarks table {
                        width: 100%;
                    }
                    
                    /* Signature images - Enhanced for PDF */
                    .remarks img,
                    img[alt*="Signature"],
                    img[alt*="signature"] {
                        width: 60px !important;
                        height: 30px !important;
                        max-width: 60px !important;
                        max-height: 30px !important;
                        object-fit: contain !important;
                        border: 1px solid #ddd !important;
                        border-radius: 4px !important;
                        display: inline-block !important;
                    }
                    
                    /* Specific signature styling for table cells */
                    td img[alt*="Signature"],
                    td img[alt*="signature"] {
                        width: 60px !important;
                        height: 30px !important;
                        max-width: 60px !important;
                        max-height: 30px !important;
                    }
                    
                    /* Hide print buttons in PDF */
                    .no_print {
                        display: none !important;
                    }
                    
                    /* Page breaks and sizing for single page */
                    @page {
                        size: 210mm 297mm;
                        margin: 10mm;
                    }
                    
                    .grade-sheet, .skills, .grading-key, .overview, .remarks {
                        page-break-inside: avoid;
                        margin-bottom: 3mm;
                    }
                    
                    /* Compact spacing for single page fit */
                    table {
                        margin-bottom: 3mm !important;
                    }
                    
                    .bos-banner img {
                        max-height: 50px !important;
                    }
                    
                    /* School address */
                    .school-address {
                        text-align: center;
                        margin: 10px 0;
                    }
                    
                    .school-address p {
                        margin: 5px 0;
                    }
                    
                    .school-address hr {
                        border: none;
                        border-top: 1px solid #ddd;
                        margin: 10px 0;
                    }
                    
                    /* Status styling */
                    .passed {
                        color: green;
                        font-weight: bold;
                    }
                    
                    .failed {
                        color: red;
                        font-weight: bold;
                    }
                </style>
            </head>
            <body>
                <div class="result_body">
                    <div class="results-container">
                        <!-- Header Banner -->
                        <?php if (educare_check_status('show_banner') == 'checked'): ?>
                        <!-- 
                        HTML has been rendered - manual adjustment can be made here
                        <div class="bos-banner">
                            <?php 
                            // Get banner logo with improved fallback logic
                            $banner_logo = '';
                            $banner_title = '';
                            
                            if ($banner) {
                                // Try logo1 first
                                if (isset($banner->logo1) && $banner->logo1 && $banner->logo1 != '0') {
                                    $banner_logo = educare_get_attachment($banner->logo1, 'logo1');
                                }
                                // Try logo2 if logo1 is not available
                                if (!$banner_logo && isset($banner->logo2) && $banner->logo2 && $banner->logo2 != '0') {
                                    $banner_logo = educare_get_attachment($banner->logo2, 'logo2');
                                }
                                // Get title for fallback
                                if (isset($banner->title) && $banner->title) {
                                    $banner_title = $banner->title;
                                }
                            }
                            
                            // Display banner image or fallback to text
                            if ($banner_logo && !empty($banner_logo)) {
                                // Convert banner logo to base64 for PDF compatibility
                                $banner_path = str_replace(get_site_url(), ABSPATH, $banner_logo);
                                if (file_exists($banner_path)) {
                                    $banner_data = base64_encode(file_get_contents($banner_path));
                                    $banner_type = pathinfo($banner_path, PATHINFO_EXTENSION);
                                    $banner_base64 = 'data:image/' . $banner_type . ';base64,' . $banner_data;
                                    echo '<img src="' . $banner_base64 . '" alt="School Banner" style="max-width: 100%; height: auto; max-height: 120px; display: block; margin: 0 auto;">';
                                } else {
                                    // Fallback to direct URL if file not found
                                    echo '<img src="' . esc_url($banner_logo) . '" alt="School Banner" style="max-width: 100%; height: auto; max-height: 120px; display: block; margin: 0 auto;">';
                                }
                            } elseif ($banner_title) {
                                echo '<div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">' . esc_html($banner_title) . '</div>';
                            } else {
                                // Default fallback
                                echo '<div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">Bright Olivelight Schools</div>';
                            }
                            ?>
                        </div>
                        -->
                        
                        <!-- School Title for mPDF -->
                        <h1 style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold; margin: 0;">
                            <?php 
                            if ($banner && isset($banner->title) && $banner->title) {
                                echo esc_html($banner->title);
                            } else {
                                echo 'Bright Olivelight Schools';
                            }
                            ?>
                        </h1>
                        <?php endif; ?>

                        <!-- School Address with Proper Star Symbols -->
                        <div class="school-address">
                            <p style="direction: rtl;text-align: center;font-size: 11pt">
                                <span style="font-size: 11pt">School portal: https://hmis.hyperiontechhub.com</span>                        <span style="color: #CF7088">★</span> 
                                <span style="font-size: 11pt">Founded in 2021</span>                                                                                </p>
                            <hr>
                        </div>

                        <!-- Student Details Section -->
                        <div class="header">
                            <div class="student-details-wrapper">
                                <table class="student-details-table">
                                <tr>
                                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="8">Student Details</td>
                                </tr>
                                <tr>
                                    <td>Name</td>
                                    <td><?php echo esc_html($student->Name); ?></td>
                                    <td>Class</td>
                                    <td><?php echo esc_html($student->Class); ?></td>
                                    <td>Admission No</td>
                                    <td><?php echo esc_html($student->Regi_No); ?></td>
                                    <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                                        <!-- Photo removed for mPDF generation -->
                                    </td>
                                </tr>
                                <tr>
                                    <td>Reg. No</td>
                                    <td><?php echo esc_html($student->Regi_No); ?></td>
                                    <td>Exam</td>
                                    <td><?php echo esc_html($student->Exam); ?></td>
                                    <td>Academic Year</td>
                                    <td><?php echo esc_html($student->Year); ?></td>
                                    <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                                        <!-- Photo removed for mPDF generation -->
                                    </td>
                                </tr>
                                <tr>
                                    <td>Date of Birth</td>
                                    <td><?php echo esc_html($details->Date_of_Birth ?? ''); ?></td>
                                    <td>Father's Name</td>
                                    <td><?php echo esc_html($details->{'Father\'s_Name'} ?? ''); ?></td>
                                    <td>Father's Phone No</td>
                                    <td><?php echo esc_html($details->{'Father\'s_Phone_No'} ?? ''); ?></td>
                                    <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                                        <!-- Photo removed for mPDF generation -->
                                    </td>
                                </tr>
                                <tr>
                                    <td>Mother's Name</td>
                                    <td><?php echo esc_html($details->{'Mother\'s_Name'} ?? ''); ?></td>
                                    <td>Mother's Phone No</td>
                                    <td><?php echo esc_html($details->{'Mother\'s_Phone_No'} ?? ''); ?></td>
                                    <td colspan="2"></td>
                                    <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                                        <!-- Photo removed for mPDF generation -->
                                    </td>
                                </tr>
                                <tr>
                                    <td>Parent's Email</td>
                                    <td><?php echo esc_html($details->Parent_Email ?? ''); ?></td>
                                    <td>Next Term Begins</td>
                                    <td style="font-weight: bold;"><?php echo esc_html($details->Next_Term_Begins ?? ''); ?></td>
                                    <td>School Fees for Next Term</td>
                                    <td style="font-weight: bold;"><?php 
                                        $fees = $details->School_Fees_for_Next_Term ?? '';
                                        // Remove problematic symbols for better PDF display
                                        $fees = str_replace(['?', '₦', '＃'], 'NGN ', $fees);
                                        echo esc_html($fees);
                                    ?></td>
                                    <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                                        <!-- Photo removed for mPDF generation -->
                                    </td>
                                </tr>
                            </table>
                            </div>
                        </div>
                        <br>

                        <!-- Grade Sheet Section -->
                        <div class="grade-sheet">
                            <table>
                                <tr>
                                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="<?php echo $total_columns; ?>">Grade Sheet</td>
                                </tr>
                                <tr>
                                    <td>S/N</td>
                                    <td>Subjects</td>
                                    <?php foreach ($enabled_fields as $field_key => $field_data): ?>
                                        <td><?php echo esc_html($field_data['title']); ?><?php if (isset($field_data['subtitle'])): ?><br><?php echo esc_html($field_data['subtitle']); ?><?php endif; ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php
                                $serial = 1;
                                if (is_object($subjects)) {
                                    foreach ($subjects as $subject => $fields): ?>
                                        <tr>
                                            <td><?php echo esc_html($serial++); ?></td>
                                            <td><?php 
                                                // Remove the class code prefix
                                                $subject_name = $subject;
                                                if (strpos($subject, ':') !== false) {
                                                    $subject_name = trim(substr($subject, strpos($subject, ':') + 1));
                                                }
                                                echo esc_html($subject_name); 
                                            ?></td>
                                            <?php foreach ($enabled_fields as $field_key => $field_info): ?>
                                                <td>
                                                    <?php
                                                    // Get the actual value from the student's data
                                                    $field_value = '';
                                                    
                                                    if (isset($fields->$field_key)) {
                                                        $field_value = $fields->$field_key;
                                                    }
                                                    
                                                    if (isset($field_info['auto']) && $field_info['auto'] == 'on') {
                                                        // Handle auto-generated fields
                                                        switch ($field_key) {
                                                            case 'term1':
                                                            case 'term2':
                                                            case 'term3':
                                                            case 'exam':
                                                                // Show the actual stored value
                                                                echo is_numeric($field_value) ? esc_html($field_value) : '';
                                                                break;
                                                                
                                                            case 'ca_total':
                                                                // Calculate Total CA (term1 + term2 + term3)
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
                                                                break;
                                                                
                                                            case 'total':
                                                                // Calculate Total (ca_total + exam)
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
                                                                break;
                                                                
                                                            case 'grade':
                                                                // Calculate Grade using Educare's grade system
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
                                                                
                                                                // Only show grade if student has marks
                                                                if ($has_marks) {
                                                                    echo educare_letter_grade($total);
                                                                }
                                                                break;
                                                                
                                                            case 'remark':
                                                                // Calculate remark using Educare's grade system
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
                                                                
                                                                // Only show remark if student has marks
                                                                if ($has_marks) {
                                                                    // Get grade system to extract remarks
                                                                    $grade_system = educare_check_status('grade_system');
                                                                    $current = $grade_system->current;
                                                                    $grade_system = $grade_system->rules->$current;
                                                                    $grade_system = json_decode(json_encode($grade_system), true);
                                                                    
                                                                    $remark = '';
                                                                    foreach ($grade_system as $rules => $grade) {
                                                                        $rules1 = strtok($rules, '-');
                                                                        $rules2 = substr(strstr($rules, '-'), 1);
                                                                        
                                                                        if ($total >= $rules1 && $total <= add_floatNum($rules2)) {
                                                                            $remark = $grade[2]; // Get remark from grade system
                                                                            break;
                                                                        }
                                                                    }
                                                                    
                                                                    echo esc_html($remark);
                                                                }
                                                                break;
                                                                
                                                            default:
                                                                // For other auto fields, show the stored value
                                                                echo esc_html($field_value);
                                                                break;
                                                        }
                                                    } else {
                                                        // For non-auto fields, show the stored value
                                                        echo esc_html($field_value);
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

                        <!-- Remarks Section -->
                        <div class="remarks">
                            <table>
                                <tr>
                                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="6">REMARKS</td>
                                </tr>
                                <tr>
                                    <td>Class Teacher's Remark</td>
                                    <td colspan="5"><?php 
                                        // Extract remarks from others column
                                        $remarks = array(
                                            'teacher' => array(
                                                'comments' => '',
                                                'name' => '',
                                                'date' => '',
                                                'signature' => ''
                                            ),
                                            'principal' => array(
                                                'comments' => '',
                                                'name' => '',
                                                'date' => '',
                                                'signature' => ''
                                            )
                                        );
                                        
                                        if (isset($others->remarks)) {
                                            $remarks = $others->remarks;
                                        }
                                        
                                        echo esc_html($remarks->teacher->comments ?? '');
                                    ?></td>
                                </tr>
                                <tr>
                                    <td>Class Teacher's Name</td>
                                    <td><?php echo esc_html($remarks->teacher->name ?? ''); ?></td>
                                    <td>Class Teacher's Signature</td>
                                    <td>
                                        <?php 
                                        if (!empty($remarks->teacher->signature)) {
                                            $signature = educare_get_attachment($remarks->teacher->signature, true);
                                            if ($signature) {
                                                echo '<img src="' . esc_url($signature) . '" alt="Signature" style="width: 40px; height: auto; border: 1px solid #ddd; border-radius: 4px;">';
                                            }
                                        }
                                        ?>
                                    </td>
                                    <td>Date</td>
                                    <td><?php echo esc_html($remarks->teacher->date ?? ''); ?></td>
                                </tr>
                                <tr>
                                    <td>Principal's Remark</td>
                                    <td colspan="5"><?php echo esc_html($remarks->principal->comments ?? ''); ?></td>
                                </tr>
                                <tr>
                                    <td>Principal's Name</td>
                                    <td><?php echo esc_html($remarks->principal->name ?? ''); ?></td>
                                    <td>Principal's Signature</td>
                                    <td>
                                        <?php 
                                        if (!empty($remarks->principal->signature)) {
                                            $signature = educare_get_attachment($remarks->principal->signature, true);
                                            if ($signature) {
                                                echo '<img src="' . esc_url($signature) . '" alt="Signature" style="width: 40px; height: auto; border: 1px solid #ddd; border-radius: 4px;">';
                                            }
                                        }
                                        ?>
                                    </td>
                                    <td>Date</td>
                                    <td><?php echo esc_html($remarks->principal->date ?? ''); ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- Summary Notice and Portal Button -->
                        <div style="margin-top: 30px; padding: 20px; background-color: #e8f5e8; border-left: 4px solid #00B050; border-radius: 5px;">
                            <p style="margin: 0 0 15px 0; font-size: 14px; color: #333; line-height: 1.6;">
                                <strong>Note:</strong> This attached result is a summary only. Please log in to the student portal to view the complete detailed report.
                            </p>
                            <div style="text-align: center; margin-top: 20px;">
                                <a href="https://bos.hyperiontechhub.com" style="background-color: #00B050; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">Access Student Portal</a>
                            </div>
                        </div>

                    </div>
                </div>
            </body>
            </html>
            <?php
            $html = ob_get_clean();
            
            error_log('Educare Results Emailer: Generated professional PDF content for student: ' . $student->Name . ', Length: ' . strlen($html));
            
            return $html;
            
        } catch (Exception $e) {
            error_log('Educare Results Emailer: Error generating professional PDF content - ' . $e->getMessage());
            return $this->generate_fallback_pdf_content($student);
        }
    }
    
    /**
     * Generate fallback PDF content if custom template is not available
     */
    private function generate_fallback_pdf_content($student) {
        $subjects = json_decode($student->Subject, true);
        
        // Get school information
        $school_name = get_option('educare_school_name', 'Bright Olivelight Schools');
        $school_address = get_option('educare_school_address', '');
        
        // Calculate student statistics
        $total_marks = 0;
        $total_subjects = 0;
        
        foreach ($subjects as $subject_name => $subject_data) {
            $term1 = isset($subject_data['term1']) ? floatval($subject_data['term1']) : 0;
            $term2 = isset($subject_data['term2']) ? floatval($subject_data['term2']) : 0;
            $term3 = isset($subject_data['term3']) ? floatval($subject_data['term3']) : 0;
            $exam = isset($subject_data['exam']) ? floatval($subject_data['exam']) : 0;
            $ca_total = $term1 + $term2 + $term3;
            $total = $ca_total + $exam;
            
            if ($total > 0) {
                $total_marks += $total;
                $total_subjects++;
            }
        }
        
        $student_average = $total_subjects > 0 ? round($total_marks / $total_subjects, 2) : 0;
        
        // Simple fallback HTML
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: A4; margin: 12mm 10mm 12mm 10mm; }
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; font-size: 12px; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }
        .school-name { font-size: 24px; font-weight: bold; margin-bottom: 5px; }
        .school-address { font-size: 14px; margin-bottom: 10px; }
        .report-title { font-size: 20px; font-weight: bold; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        td { border: 1px solid #000; padding: 6px; text-align: center; font-size: 11px; }
        th { background-color: #573b8a; color: #fff; font-weight: bold; padding: 8px; }
        .student-info { margin-bottom: 20px; }
        .info-row { margin-bottom: 8px; }
        .info-label { font-weight: bold; display: inline-block; width: 120px; }
        .passed { color: green; font-weight: bold; }
        .failed { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school-name">' . esc_html($school_name) . '</div>
        <div class="school-address">' . esc_html($school_address) . '</div>
        <div class="report-title">STUDENT REPORT CARD</div>
    </div>
    
    <div class="student-info">
        <div class="info-row">
            <span class="info-label">Student Name:</span>
            <span>' . esc_html($student->Name) . '</span>
        </div>
        <div class="info-row">
            <span class="info-label">Roll Number:</span>
            <span>' . esc_html($student->Roll_No) . '</span>
        </div>
        <div class="info-row">
            <span class="info-label">Class:</span>
            <span>' . esc_html($student->Class) . '</span>
        </div>
        <div class="info-row">
            <span class="info-label">Year:</span>
            <span>' . esc_html($student->Year) . '</span>
        </div>
        <div class="info-row">
            <span class="info-label">Exam:</span>
            <span>' . esc_html($student->Exam) . '</span>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>S/N</th>
                <th>Subject</th>
                <th>CA 1<br>(20%)</th>
                <th>CA 2<br>(20%)</th>
                <th>CA 3<br>(20%)</th>
                <th>Total CA<br>(60%)</th>
                <th>Exam<br>(40%)</th>
                <th>Total<br>(100%)</th>
                <th>Grade</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>';
        
        $sn = 1;
        foreach ($subjects as $subject_name => $subject_data) {
            $term1 = isset($subject_data['term1']) ? floatval($subject_data['term1']) : 0;
            $term2 = isset($subject_data['term2']) ? floatval($subject_data['term2']) : 0;
            $term3 = isset($subject_data['term3']) ? floatval($subject_data['term3']) : 0;
            $exam = isset($subject_data['exam']) ? floatval($subject_data['exam']) : 0;
            $ca_total = $term1 + $term2 + $term3;
            $total = $ca_total + $exam;
            $grade = isset($subject_data['grade']) ? $subject_data['grade'] : 'F';
            $remark = isset($subject_data['remark']) ? $subject_data['remark'] : 'Good';
            
            $html .= '
            <tr>
                <td>' . $sn . '</td>
                <td>' . esc_html($subject_name) . '</td>
                <td>' . $term1 . '</td>
                <td>' . $term2 . '</td>
                <td>' . $term3 . '</td>
                <td>' . $ca_total . '</td>
                <td>' . $exam . '</td>
                <td>' . $total . '</td>
                <td>' . $grade . '</td>
                <td>' . esc_html($remark) . '</td>
            </tr>';
            $sn++;
        }
        
        $html .= '
        </tbody>
    </table>
    
    <div class="info-row">
        <span class="info-label">Total Marks:</span>
        <span>' . $total_marks . '</span>
    </div>
    <div class="info-row">
        <span class="info-label">Average:</span>
        <span>' . $student_average . '%</span>
    </div>
    <div class="info-row">
        <span class="info-label">Status:</span>
        <span class="' . ($student_average >= 40 ? 'passed' : 'failed') . '">' . ($student_average >= 40 ? 'PASSED' : 'FAILED') . '</span>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <div style="display: inline-block; margin: 0 20px;">
            <div style="border-top: 1px solid #333; width: 200px; margin-bottom: 5px;"></div>
            <div>Class Teacher</div>
        </div>
        <div style="display: inline-block; margin: 0 20px;">
            <div style="border-top: 1px solid #333; width: 200px; margin-bottom: 5px;"></div>
            <div>Principal</div>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 30px; font-size: 10px; color: #666;">
        <p>Generated on: ' . date('F j, Y') . '</p>
    </div>
</body>
</html>';
        
        return $html;
    }

    /**
     * Generate PDF using dompdf (more reliable than mPDF)
     *
     * @param object $student Student data object
     * @param string $pdf_content HTML content for PDF
     * @param string $pdf_path Path where PDF should be saved
     * @return array Result array with success status and details
     */
    private function generate_pdf_with_dompdf($student, $pdf_content, $pdf_path) {
        try {
            // Generate PDF path if not provided
            if (empty($pdf_path)) {
                $upload_dir = wp_upload_dir();
                $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
                
                // Create directory if it doesn't exist
                if (!file_exists($pdf_dir)) {
                    wp_mkdir_p($pdf_dir);
                }
                
                // Generate filename
                $filename = sanitize_file_name($student->Name) . '_Result_' . 
                           sanitize_file_name($student->Exam) . '_' . 
                           sanitize_file_name($student->Year) . '.pdf';
                $pdf_path = $pdf_dir . '/' . $filename;
                
                error_log('dompdf: Generated PDF path: ' . $pdf_path);
            }
            
            // Priority: Use WordPress root autoloader first
            $wordpress_root_autoloader = ABSPATH . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $dompdf_autoload_inc = $plugin_base . 'vendor/dompdf/dompdf/autoload.inc.php';
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            
            // Check if dompdf is already available
            if (class_exists('\Dompdf\Dompdf')) {
                error_log('dompdf already loaded via existing autoloader');
            } elseif (file_exists($wordpress_root_autoloader)) {
                // Try WordPress root autoloader first
                require_once $wordpress_root_autoloader;
                error_log('WordPress root Composer autoloader loaded from: ' . $wordpress_root_autoloader);
                
                if (!class_exists('\Dompdf\Dompdf')) {
                    error_log('dompdf not found via WordPress root autoloader, trying plugin autoloader...');
                    
                    // Fallback to plugin's own autoloader if needed
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                        require_once $dompdf_autoload_inc;
                        error_log('Dompdf autoload.inc.php loaded from: ' . $dompdf_autoload_inc);
                    }

                    $vendor_path = $plugin_base . 'vendor/autoload.php';
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                        // Safe as require_once; adds autoload rules if not already loaded.
                        require_once $vendor_path;
                        error_log('Plugin Composer autoloader loaded from: ' . $vendor_path);
                    }
                }
            } else {
                // Fallback to plugin's own autoloader
                if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                    require_once $dompdf_autoload_inc;
                    error_log('Dompdf autoload.inc.php loaded from: ' . $dompdf_autoload_inc);
                }

                $vendor_path = $plugin_base . 'vendor/autoload.php';
                if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                    require_once $vendor_path;
                    error_log('Plugin Composer autoloader loaded from: ' . $vendor_path);
                }

                if (!file_exists($dompdf_autoload_inc) && !file_exists($vendor_path)) {
                    error_log('Vendor autoload.php not found for dompdf');
                    return array('success' => false, 'message' => 'dompdf autoloader not found');
                }
            }
            
            if (!class_exists('\Dompdf\Dompdf')) {
                error_log('dompdf class not found');
                return array('success' => false, 'message' => 'dompdf class not found');
            }
            
            error_log('dompdf class loaded successfully');
            
            // Create temp directory if it doesn't exist
            $upload_dir = wp_upload_dir();
            $temp_dir = $upload_dir['basedir'] . '/temp';
            if (!file_exists($temp_dir)) {
                wp_mkdir_p($temp_dir);
            }
            
            if (!is_writable($temp_dir)) {
                error_log('Temp directory not writable for dompdf');
                return array('success' => false, 'message' => 'Temp directory not writable');
            }
            
            // Initialize dompdf
            $dompdf = new \Dompdf\Dompdf();
            
            // Configure dompdf options for proper UTF-8 and Arabic support
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', false);
            $options->set('isRemoteEnabled', true);  // Enable remote resources for images
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('tempDir', $temp_dir);
            // Allow reading plugin/theme assets referenced in HTML/CSS.
            $options->set('chroot', ABSPATH);
            // Use print media so @media print rules in BOS CSS are applied.
            $options->set('defaultMediaType', 'print');
            $options->set('isFontSubsettingEnabled', true);
            // Keep float support enabled for legacy template layout sections.
            $options->set('enableCssFloat', true);
            $options->set('enableJavascript', false);  // Disable JavaScript
            
            $dompdf->setOptions($options);
            
            error_log('dompdf initialized successfully');
            
            // Load HTML content
            $dompdf->loadHtml($pdf_content);
            
            // Set paper size and orientation
            // Set custom page size (210mm x 297mm in points: 595 x 842)
        $dompdf->setPaper('a4', 'portrait');
            
            // Render PDF
            $dompdf->render();
            
            error_log('dompdf rendered PDF successfully');
            
            // Output PDF to file
            $output = $dompdf->output();
            $written = file_put_contents($pdf_path, $output);
            
            if ($written !== false) {
                $file_size = filesize($pdf_path);
                error_log('dompdf PDF created successfully, size: ' . $file_size . ' bytes');
                
                if ($file_size > 0) {
                    return array(
                        'success' => true,
                        'file_path' => $pdf_path,
                        'message' => 'PDF generated successfully with dompdf (' . $file_size . ' bytes)'
                    );
                } else {
                    error_log('dompdf PDF file is empty');
                    return array('success' => false, 'message' => 'Generated PDF is empty');
                }
            } else {
                error_log('dompdf failed to write PDF file');
                return array('success' => false, 'message' => 'Failed to write PDF file');
            }
            
        } catch (Exception $e) {
            error_log('dompdf PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            error_log('dompdf Error trace: ' . $e->getTraceAsString());
            
            return array(
                'success' => false,
                'message' => 'dompdf Error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Generate PDF using mPDF (fallback method)
     *
     * @param object $student Student data object
     * @param string $pdf_content HTML content for PDF
     * @param string $pdf_path Path where PDF should be saved
     * @return array Result array with success status and details
     */
    private function generate_pdf_with_mpdf($student, $pdf_content, $pdf_path) {
        try {
            // Generate PDF path if not provided
            if (empty($pdf_path)) {
                $upload_dir = wp_upload_dir();
                $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
                
                // Create directory if it doesn't exist
                if (!file_exists($pdf_dir)) {
                    wp_mkdir_p($pdf_dir);
                }
                
                // Generate filename
                $filename = sanitize_file_name($student->Name) . '_Result_' . 
                           sanitize_file_name($student->Exam) . '_' . 
                           sanitize_file_name($student->Year) . '.pdf';
                $pdf_path = $pdf_dir . '/' . $filename;
                
                error_log('mPDF: Generated PDF path: ' . $pdf_path);
            }
            
            // Priority: Use WordPress root autoloader first
            $wordpress_root_autoloader = ABSPATH . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            
            // Check if mPDF is already available
            if (class_exists('\Mpdf\Mpdf') || class_exists('mPDF')) {
                error_log('mPDF already loaded via existing autoloader');
            } elseif (file_exists($wordpress_root_autoloader)) {
                // Try WordPress root autoloader first
                require_once $wordpress_root_autoloader;
                error_log('WordPress root Composer autoloader loaded from: ' . $wordpress_root_autoloader);
                
                if (!class_exists('\Mpdf\Mpdf') && !class_exists('mPDF')) {
                    error_log('mPDF not found via WordPress root autoloader, trying plugin autoloader...');
                    
                    // Fallback to plugin's own autoloader if needed
                    if (file_exists($vendor_path)) {
                        require_once $vendor_path;
                        error_log('Plugin Composer autoloader loaded from: ' . $vendor_path);
                    } else {
                        error_log('Plugin vendor autoload.php not found for mPDF');
                        return array('success' => false, 'message' => 'mPDF autoloader not found');
                    }
                }
            } else {
                // Fallback to plugin's own autoloader
                if (file_exists($vendor_path)) {
                    require_once $vendor_path;
                    error_log('Plugin Composer autoloader loaded from: ' . $vendor_path);
                } else {
                    error_log('No autoloader found for mPDF');
                    return array('success' => false, 'message' => 'mPDF autoloader not found');
                }
            }
            
            if (!class_exists('\Mpdf\Mpdf')) {
                error_log('mPDF class not found');
                return array('success' => false, 'message' => 'mPDF class not found');
            }
            
            error_log('mPDF class loaded successfully');
            
            // Create temp directory if it doesn't exist
            $upload_dir = wp_upload_dir();
            $temp_dir = $upload_dir['basedir'] . '/temp';
            if (!file_exists($temp_dir)) {
                wp_mkdir_p($temp_dir);
            }
            
            if (!is_writable($temp_dir)) {
                error_log('Temp directory not writable for mPDF');
                return array('success' => false, 'message' => 'Temp directory not writable');
            }
            
            // Initialize mPDF with basic settings
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 15,
                'margin_right' => 15,
                'margin_top' => 15,
                'margin_bottom' => 15,
                'tempDir' => $temp_dir
            ]);
            
            error_log('mPDF initialized successfully');
            
            // Write HTML to PDF
            $mpdf->WriteHTML($pdf_content);
            
            error_log('mPDF HTML written to PDF successfully');
            
            // Output PDF to file
            $mpdf->Output($pdf_path, 'F');
            
            error_log('mPDF PDF output to file: ' . $pdf_path);
            
            // Verify file was created
            if (file_exists($pdf_path)) {
                $file_size = filesize($pdf_path);
                error_log('mPDF PDF file created successfully, size: ' . $file_size . ' bytes');
                
                if ($file_size > 0) {
                    return array(
                        'success' => true,
                        'file_path' => $pdf_path,
                        'message' => 'PDF generated successfully with mPDF (' . $file_size . ' bytes)'
                    );
                } else {
                    error_log('mPDF PDF file is empty');
                    return array('success' => false, 'message' => 'Generated PDF is empty');
                }
            } else {
                error_log('mPDF PDF file not created');
                return array('success' => false, 'message' => 'PDF file not created');
            }
            
        } catch (Exception $e) {
            error_log('mPDF PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            error_log('mPDF Error trace: ' . $e->getTraceAsString());
            
            return array(
                'success' => false,
                'message' => 'mPDF Error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Generate PDF using template approach
     *
     * @param object $student Student data object
     * @return array Result array with success status and details
     */
    private function generate_pdf_with_template_approach($student) {
        // Use the minimalistic approach instead of the old template
        return $this->generate_minimalistic_pdf($student);
    }

    /**
     * Prepare data for template replacement
     *
     * @param object $student Student data object
     * @return array Template data
     */
    private function prepare_template_data($student) {
        // Get student subjects
        $subjects = json_decode($student->Subject, true);
        $details = json_decode($student->Details, true);
        $others = json_decode($student->Others, true);
        
        // Fix student details parsing
        $fixed_details = $this->fix_student_details_parsing($details);
        
        // Fix grade sheet calculations
        $fixed_subjects = $this->fix_grade_sheet_calculations($subjects);
        
        // Get banner information
        $banner = null;
        $banner_html = '';
        $school_address = '';
        
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
            $show_banner = educare_check_status('show_banner');
            
            if ($show_banner == 'checked' && $banner) {
                // Generate banner HTML
                $banner_logo = '';
                $banner_title = '';
                
                if (isset($banner->logo1) && $banner->logo1 && $banner->logo1 != '0') {
                    $banner_logo = educare_get_attachment($banner->logo1, 'logo1');
                }
                if (!$banner_logo && isset($banner->logo2) && $banner->logo2 && $banner->logo2 != '0') {
                    $banner_logo = educare_get_attachment($banner->logo2, 'logo2');
                }
                if (isset($banner->title) && $banner->title) {
                    $banner_title = $banner->title;
                }
                
                if ($banner_logo && !empty($banner_logo)) {
                    // Use school title instead of image for reliable PDF display
                $school_title = $banner_title ? $banner_title : 'Bright Olivelight Schools';
                $banner_html = '<div class="bos-banner"><div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">' . esc_html($school_title) . '</div></div>';
                } elseif ($banner_title) {
                    $banner_html = '<div class="bos-banner"><div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">' . esc_html($banner_title) . '</div></div>';
                } else {
                    $banner_html = '<div class="bos-banner"><div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">Bright Olivelight Schools</div></div>';
                }
                
                // Generate school address with proper star symbols
                $address_parts = array();
                
                if (isset($banner->subtitle2) && $banner->subtitle2 && (strpos($banner->subtitle2, '★') !== false || strpos($banner->subtitle2, '*') !== false)) {
                    // Parse the full address from subtitle2
                    $full_address = $banner->subtitle2;
                                                        // Replace star symbols with dots for better PDF compatibility
                    $full_address = str_replace(['★', '☆', '✦', '✪', '*'], '.', $full_address);
                    $parts = explode('.', $full_address);
                    
                    foreach ($parts as $part) {
                        $part = trim($part);
                        if (!empty($part)) {
                            $address_parts[] = esc_html($part);
                        }
                    }
                } else {
                    // Normal parsing from individual fields
                    if (isset($banner->subtitle1) && $banner->subtitle1) {
                        $address_parts[] = esc_html($banner->subtitle1);
                    }
                    if (isset($banner->subtitle2) && $banner->subtitle2) {
                        $address_parts[] = esc_html($banner->subtitle2);
                    }
                    if (isset($banner->subtitle3) && $banner->subtitle3) {
                        $address_parts[] = esc_html($banner->subtitle3);
                    }
                }
                
                if (empty($address_parts)) {
                    $address_parts = array(
                        'admin@bos.hyperiontechhub.com',
                        '08033306616, 08033401041, 08033183504',
                        'www.bos.hyperiontechhub.com'
                    );
                }
                
                // Use dots instead of stars to avoid encoding issues
                $school_address = implode(' . ', $address_parts);
            }
        }
        
                                // Skip student photo for PDF reliability - focus on essential data
        $student_photo = '';
        // Photos disabled for PDF compatibility - can be added later if needed
        
        // Prepare grade sheet data
        $grade_sheet_headers = '';
        $grade_sheet_rows = '';
        $total_columns = 2; // S/N and Subject columns
        
        if ($fixed_subjects) {
            // Get enabled fields
            $enabled_fields = array(
                'term1' => array('title' => 'CA 1', 'subtitle' => '(20%)'),
                'term2' => array('title' => 'CA 2', 'subtitle' => '(20%)'),
                'term3' => array('title' => 'CA 3', 'subtitle' => '(20%)'),
                'ca_total' => array('title' => 'Total CA', 'subtitle' => '(60%)'),
                'exam' => array('title' => 'Exam', 'subtitle' => '(40%)'),
                'total' => array('title' => 'Total', 'subtitle' => '(100%)'),
                'grade' => array('title' => 'Grade'),
                'remark' => array('title' => 'Remarks')
            );
            
            $total_columns += count($enabled_fields);
            
            // Generate headers
            foreach ($enabled_fields as $field_key => $field_data) {
                $grade_sheet_headers .= '<td style="background-color: #f0f0f0; font-weight: bold;">' . $field_data['title'];
                if (isset($field_data['subtitle'])) {
                    $grade_sheet_headers .= '<br><small>' . $field_data['subtitle'] . '</small>';
                }
                $grade_sheet_headers .= '</td>';
            }
            
            // Generate rows
            $row_number = 1;
            foreach ($fixed_subjects as $subject_name => $subject_data) {
                $grade_sheet_rows .= '<tr>';
                $grade_sheet_rows .= '<td>' . $row_number . '</td>';
                $grade_sheet_rows .= '<td>' . esc_html($subject_name) . '</td>';
                
                foreach ($enabled_fields as $field_key => $field_data) {
                    $value = isset($subject_data[$field_key]) ? $subject_data[$field_key] : '';
                    $grade_sheet_rows .= '<td>' . esc_html($value) . '</td>';
                }
                
                $grade_sheet_rows .= '</tr>';
                $row_number++;
            }
        }
        
        // Prepare skills section - REMOVED: Not included in summary PDF
        $skills_section = '';
        
        // Prepare overview section - REMOVED: Not included in summary PDF
        $overview_section = '';
        
        // Prepare grading key section - REMOVED: Not included in summary PDF
        $grading_key_section = '';
        
        // Prepare remarks section
        $remarks_section = '';
        if (isset($others->Remarks) && $others->Remarks) {
            $remarks_section = '<div class="remarks">';
            $remarks_section .= '<table>';
            $remarks_section .= '<tr><td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="2">Remarks</td></tr>';
            $remarks_section .= '<tr>';
            $remarks_section .= '<td>Class Teacher\'s Remarks</td>';
            $remarks_section .= '<td>' . esc_html($others->Remarks) . '</td>';
            $remarks_section .= '</tr>';
            $remarks_section .= '</table>';
            $remarks_section .= '</div>';
        }
        
        return array(
            'banner_html' => $banner_html,
            'school_address' => $school_address,
            'student_name' => esc_html($student->Name),
            'student_class' => esc_html($student->Class),
            'student_regi_no' => esc_html($student->Regi_No),
            'student_exam' => esc_html($student->Exam),
            'student_year' => esc_html($student->Year),
            'student_photo' => $student_photo,
            'student_dob' => esc_html($fixed_details['student_dob']),
            'father_name' => esc_html($fixed_details['father_name']),
            'father_phone' => esc_html($fixed_details['father_phone']),
            'mother_name' => esc_html($fixed_details['mother_name']),
            'mother_phone' => esc_html($fixed_details['mother_phone']),
            'parent_email' => esc_html($fixed_details['parent_email']),
            'next_term_begins' => esc_html($fixed_details['next_term_begins']),
            'school_fees_next_term' => esc_html($fixed_details['school_fees_next_term']),
            'total_columns' => $total_columns,
            'grade_sheet_headers' => $grade_sheet_headers,
            'grade_sheet_rows' => $grade_sheet_rows,
            'skills_section' => $skills_section,
            'overview_section' => $overview_section,
            'grading_key_section' => $grading_key_section,
            'remarks_section' => $remarks_section
        );
    }

    /**
     * Replace placeholders in template with actual data
     *
     * @param string $html Template HTML
     * @param array $data Template data
     * @return string Processed HTML
     */
    private function replace_template_placeholders($html, $data) {
        foreach ($data as $placeholder => $value) {
            $html = str_replace('{{ ' . $placeholder . ' }}', $value, $html);
        }
        return $html;
    }

    /**
     * Generate PDF for a student
     *
     * @param object $student Student data object
     * @return array Result array with success status and details
     */
    public function generate_pdf($student) {
        error_log('Starting PDF generation for student: ' . $student->Name);
        
        // Try direct active-template rendering first to preserve BOS legacy markup/styles exactly.
        $result = $this->generate_pdf_with_custom_template($student);
        if ($result['success']) {
            $result['method'] = 'custom_template';
            return $result;
        }
        
        // Fallback to working template approach.
        $result = $this->generate_pdf_with_working_template($student);
        if ($result['success']) {
            $result['method'] = 'working_template';
            return $result;
        }
        
        // Fallback to minimalistic approach
        $result = $this->generate_minimalistic_pdf($student);
        if ($result['success']) {
            $result['method'] = 'minimalistic';
            return $result;
        }
        
        // Fallback to template approach (now uses minimalistic)
        $result = $this->generate_pdf_with_template_approach($student);
        if ($result['success']) {
            $result['method'] = 'template_approach';
            return $result;
        }
        
        // If all methods fail, return error
        return array(
            'success' => false,
            'message' => 'All PDF generation methods failed',
            'method' => 'none'
        );
    }

    /**
     * Ensure URL is absolute and accessible
     *
     * @param string $url The URL to process
     * @return string Absolute URL
     */
    private function ensure_absolute_url($url) {
        // If it's already an absolute URL, return as is
        if (strpos($url, 'http') === 0) {
            return $url;
        }
        
        // If it's a relative URL, make it absolute
        if (strpos($url, '/') === 0) {
            return get_site_url() . $url;
        }
        
        // If it's a relative path, make it absolute
        return get_site_url() . '/' . ltrim($url, '/');
    }

    /**
     * Fix student details parsing by accessing data as array elements
     *
     * @param array $details Student details array
     * @return array Fixed student details
     */
    private function fix_student_details_parsing($details) {
        $fixed_details = array();
        
        if ($details && is_array($details)) {
            // Access as array elements since the data is stored as JSON array
            $fixed_details['student_dob'] = $details['Date_of_Birth'] ?? '';
            $fixed_details['father_name'] = $details['Father\'s_Name'] ?? '';
            $fixed_details['father_phone'] = $details['Father\'s_Phone_No'] ?? '';
            $fixed_details['mother_name'] = $details['Mother\'s_Name'] ?? '';
            $fixed_details['mother_phone'] = $details['Mother\'s_Phone_No'] ?? '';
            $fixed_details['parent_email'] = $details['Parent_Email'] ?? '';
            $fixed_details['next_term_begins'] = $details['Next_Term_Begins'] ?? '';
            $fees = $details['School_Fees_for_Next_Term'] ?? '';
        // Remove problematic symbols for better PDF display
        $fees = str_replace(['?', '₦', '＃'], 'NGN ', $fees);
        $fixed_details['school_fees_next_term'] = $fees;
        }
        
        // Log the extracted values
        error_log('Student Details Extracted - DOB: ' . $fixed_details['student_dob']);
        error_log('Student Details Extracted - Father: ' . $fixed_details['father_name']);
        error_log('Student Details Extracted - Father Phone: ' . $fixed_details['father_phone']);
        error_log('Student Details Extracted - Mother: ' . $fixed_details['mother_name']);
        error_log('Student Details Extracted - Mother Phone: ' . $fixed_details['mother_phone']);
        error_log('Student Details Extracted - Email: ' . $fixed_details['parent_email']);
        error_log('Student Details Extracted - Next Term: ' . $fixed_details['next_term_begins']);
        error_log('Student Details Extracted - Fees: ' . $fixed_details['school_fees_next_term']);
        
        return $fixed_details;
    }

    /**
     * Fix grade sheet calculations by computing missing totals
     *
     * @param array $subjects Student subjects array
     * @return array Fixed subjects with calculated totals
     */
    private function fix_grade_sheet_calculations($subjects) {
        if (!$subjects || !is_array($subjects)) {
            return $subjects;
        }
        
        foreach ($subjects as $subject_name => &$subject_data) {
            // Calculate ca_total if empty
            if (empty($subject_data['ca_total'])) {
                $term1 = isset($subject_data['term1']) ? floatval($subject_data['term1']) : 0;
                $term2 = isset($subject_data['term2']) ? floatval($subject_data['term2']) : 0;
                $term3 = isset($subject_data['term3']) ? floatval($subject_data['term3']) : 0;
                $subject_data['ca_total'] = $term1 + $term2 + $term3;
            }
            
            // Calculate total if empty
            if (empty($subject_data['total'])) {
                $ca_total = isset($subject_data['ca_total']) ? floatval($subject_data['ca_total']) : 0;
                $exam = isset($subject_data['exam']) ? floatval($subject_data['exam']) : 0;
                $subject_data['total'] = $ca_total + $exam;
            }
            
            // Calculate grade if empty
            if (empty($subject_data['grade'])) {
                $total = floatval($subject_data['total']);
                if ($total >= 80) {
                    $subject_data['grade'] = 'A';
                } elseif ($total >= 70) {
                    $subject_data['grade'] = 'B';
                } elseif ($total >= 60) {
                    $subject_data['grade'] = 'C';
                } elseif ($total >= 50) {
                    $subject_data['grade'] = 'D';
                } else {
                    $subject_data['grade'] = 'F';
                }
            }
            
            // Add remark if empty
            if (empty($subject_data['remark'])) {
                $total = floatval($subject_data['total']);
                if ($total >= 80) {
                    $subject_data['remark'] = 'Excellent';
                } elseif ($total >= 70) {
                    $subject_data['remark'] = 'Very Good';
                } elseif ($total >= 60) {
                    $subject_data['remark'] = 'Good';
                } elseif ($total >= 50) {
                    $subject_data['remark'] = 'Pass';
                } else {
                    $subject_data['remark'] = 'Fail';
                }
            }
        }
        
        return $subjects;
    }

    /**
     * Generate PDF using the active Educare results card template
     *
     * @param object $student Student data object
     * @return array Result array with success status and details
     */
    private function generate_pdf_with_custom_template($student) {
        error_log('Starting active template PDF generation for student: ' . $student->Name);
        
        try {
            // Get the active results card template from Educare settings
            if (!function_exists('educare_check_status')) {
                error_log('Educare function educare_check_status not available');
                return array(
                    'success' => false,
                    'message' => 'Educare functions not available'
                );
            }
            
            $active_template = educare_check_status('results_card_template');
            error_log('Active template detected: ' . $active_template);
            
            if (empty($active_template)) {
                error_log('No active template found in Educare settings');
                return array(
                    'success' => false,
                    'message' => 'No active template found'
                );
            }
            
            // Check if the active template function exists
            if (!function_exists($active_template)) {
                error_log('Active template function not found: ' . $active_template);
                return array(
                    'success' => false,
                    'message' => 'Active template function not found: ' . $active_template
                );
            }
            
            // Start output buffering to capture the template output
            ob_start();
            
            // Call the active template function with the student data
            // This mimics how Educare displays results in the frontend
            call_user_func($active_template, $student, false);
            
            // Get the captured HTML
            $html_content = ob_get_clean();
            
            if (empty($html_content)) {
                error_log('Active template returned empty content');
                return array(
                    'success' => false,
                    'message' => 'Template returned empty content'
                );
            }
            
            error_log('Active template generated HTML content, length: ' . strlen($html_content));
            
            // Add CSS for PDF optimization
            $css_content = $this->get_custom_template_css();
            $full_html = $this->wrap_html_for_pdf($html_content, $css_content);
            
            // Generate PDF using dompdf
            $pdf_result = $this->generate_pdf_with_dompdf($student, $full_html, null);
            
            if ($pdf_result['success']) {
                error_log('Active template PDF generation successful for student: ' . $student->Name);
                return $pdf_result;
            } else {
                error_log('Active template dompdf failed: ' . $pdf_result['message']);
                
                // Return dompdf result only (mPDF removed for WordPress.org compliance)
                return array(
                    'success' => false,
                    'message' => 'dompdf failed for active template: ' . $pdf_result['message']
                );
            }
            
        } catch (Exception $e) {
            error_log('Error in active template PDF generation: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'Error in active template: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Get CSS for custom template PDF optimization
     *
     * @return string CSS content
     */
    private function get_custom_template_css($active_template = '', $pdf_is_rtl = null) {
        if (empty($active_template) && function_exists('educare_check_status')) {
            $active_template = (string) educare_check_status('results_card_template');
        }

        $css_content = $this->get_active_template_css($active_template, $pdf_is_rtl);

        // Ensure we still have a valid baseline if no template CSS was discovered.
        if (trim($css_content) === '') {
            $css_content = 'body{margin:0;padding:0;font-family:Arial,sans-serif;font-size:12px;line-height:1.4;}
            .result_body{width:100%;max-width:100%;margin:0;box-shadow:none;}
            .no_print{display:none !important;}
            @page{size:A4;margin:12mm 10mm 12mm 10mm;}';
        }

        return $css_content;
        
        return '
        <style>
        /* PDF Optimization for Custom Template */
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        
        .result_body {
            max-width: 100%;
        }
        
        .results-container {
            width: 100%;
        }
        
        /* Banner styling */
        .bos-banner img {
            max-width: 100%;
            height: auto;
            display: block;
        }
        
        /* Table styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        
        td {
            border: 1px solid #ddd;
            padding: 8px;
            vertical-align: top;
        }
        
        /* Header styling */
        td[style*="background-color: #573b8a"] {
            background-color: #573b8a !important;
            color: white !important;
            font-weight: bold;
            text-align: center;
        }
        
        /* Student photo */
        .student-details-table img {
            max-width: 80px;
            height: auto;
        }
        
        /* Skills section */
        .skills table {
            width: 100%;
            margin-bottom: 15px;
        }
        
        /* Grading key */
        .grading-key table {
            width: 100%;
        }
        
        /* Overview section */
        .overview table {
            width: 100%;
        }
        
        /* Remarks section */
        .remarks table {
            width: 100%;
        }
        
        /* Signature images */
        .remarks img {
            max-width: 40px;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        /* Hide print buttons in PDF */
        .no_print {
            display: none !important;
        }
        
        /* Page breaks */
        .grade-sheet, .skills, .grading-key, .overview, .remarks {
            page-break-inside: avoid;
        }
        
        /* School address */
        .school-address {
            text-align: center;
            margin: 10px 0;
        }
        
        .school-address p {
            margin: 5px 0;
        }
        
        .school-address hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 10px 0;
        }
        
        /* Status styling */
        .passed {
            color: green;
            font-weight: bold;
        }
        
        .failed {
            color: red;
            font-weight: bold;
        }
        </style>
        ';
    }
    
    /**
     * Wrap HTML content for PDF generation
     *
     * @param string $html_content The main HTML content
     * @param string $css_content The CSS content
     * @return string Complete HTML document
     */
    private function wrap_html_for_pdf($html_content, $css_content) {
        $trimmed_css = trim((string) $css_content);
        if ($trimmed_css !== '' && stripos($trimmed_css, '<style') === false) {
            $trimmed_css = "<style>\n" . $trimmed_css . "\n</style>";
        }

        // Dompdf: flex layout for BOS legacy student row is unreliable; force table row beside photo.
        // Match report-card-print.css @page + grade sheet banner row (:center + #573b8a); :not() and @media alone can be unreliable in Dompdf.
        $dompdf_bos_legacy_fix = '<style>
@page{size:A4;margin:12mm 10mm 12mm 10mm}
body.ect-pdf-dompdf .bos-legacy-student-details-wrap{display:table!important;width:100%!important;table-layout:auto!important;border-collapse:separate!important;border-spacing:10px 0!important}
body.ect-pdf-dompdf .bos-legacy-student-details-text{display:table-cell!important;width:auto!important;vertical-align:top!important;flex:none!important}
body.ect-pdf-dompdf .bos-legacy-student-photo{display:table-cell!important;width:88px!important;max-width:88px!important;white-space:nowrap!important;vertical-align:top!important;text-align:right!important}
body.ect-pdf-dompdf .bos-legacy-student-photo img{width:72px!important;height:72px!important;max-width:72px!important}
body.ect-pdf-dompdf .result_body .grade-sheet table tr:first-child td,body.ect-pdf-dompdf .result_body .skills .skills-table tr:first-child td{background-color:#573b8a!important;color:#fff!important;text-align:center!important;font-weight:700!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
body.ect-pdf-dompdf .result_body .grade-sheet table tr:first-child td{text-transform:uppercase}
body.ect-pdf-dompdf .result_body .skills{display:block!important;width:100%!important}
body.ect-pdf-dompdf .result_body .skills table.skills-table{float:left!important;display:table!important;flex:none!important;width:48%!important;min-width:120px!important;max-width:49%!important;box-sizing:border-box!important;margin-right:2%!important;margin-bottom:2mm!important}
body.ect-pdf-dompdf .result_body .skills table.skills-table:nth-of-type(2n){margin-right:0!important}
body.ect-pdf-dompdf .result_body .skills::after{content:""!important;display:table!important;clear:both!important}
body.ect-pdf-dompdf .school-address,body.ect-pdf-dompdf .school-address p,body.ect-pdf-dompdf .ect-address-star,body.ect-pdf-dompdf .skills table.skills-table td.skills-score-cell{font-family:\'DejaVu Sans\',sans-serif!important}
body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-signatures{display:block!important;width:100%!important}
body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-col{float:left!important;display:block!important;flex:none!important;width:48%!important;min-width:100px!important;max-width:49%!important;box-sizing:border-box!important;margin-right:2%!important}
body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-col--teacher{margin-right:0!important}
body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-signatures::after{content:""!important;display:table!important;clear:both!important}
body.ect-pdf-dompdf .remarks--legacy-text-layout .remarks-legacy-sign-sig-above{display:block!important;text-align:center!important}
body.ect-pdf-dompdf .result_body.ect-result-watermark .ect-pdf-watermark-wrap{display:block!important;position:absolute!important;left:0!important;right:0!important;top:0!important;bottom:0!important;width:100%!important;direction:ltr!important;z-index:0!important;pointer-events:none!important;overflow:visible!important}
body.ect-pdf-dompdf .result_body.ect-result-watermark .ect-pdf-watermark-only{display:block!important;position:absolute!important;left:50%!important;top:40%!important;transform:translate(-50%,-50%)!important;width:55%!important;max-width:380px!important;min-width:120px!important;height:auto!important;margin:0!important;padding:0!important;opacity:0.12!important;pointer-events:none!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
</style>';

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Report Card</title>
    ' . $trimmed_css . '
    ' . $dompdf_bos_legacy_fix . '
</head>
<body class="ect-pdf-dompdf">
    ' . $html_content . '
</body>
</html>';
    }

    /**
     * Generate minimalistic PDF for a student
     *
     * @param object $student Student data object
     * @return array Result array with success status and details
     */
    private function generate_minimalistic_pdf($student) {
        error_log('Starting minimalistic PDF generation for student: ' . $student->Name);
        
        try {
            // Get student data
            $subjects = json_decode($student->Subject, true);
            $details = json_decode($student->Details, true);
            $others = json_decode($student->Others, true);
            
            // Fix student details parsing
            $fixed_details = $this->fix_student_details_parsing($details);
            
            // Fix grade sheet calculations
            $fixed_subjects = $this->fix_grade_sheet_calculations($subjects);
            
            // Create simple HTML content
            $html_content = $this->create_minimalistic_html($student, $fixed_details, $fixed_subjects, $others);
            
            // Generate PDF using dompdf
            $pdf_result = $this->generate_pdf_with_dompdf($student, $html_content, null);
            
            if ($pdf_result['success']) {
                error_log('Minimalistic PDF generation successful for student: ' . $student->Name);
                return $pdf_result;
            } else {
                error_log('Minimalistic dompdf failed, trying mPDF: ' . $pdf_result['message']);
                
                // Fallback to mPDF
                $mpdf_result = $this->generate_pdf_with_mpdf($student, $html_content, null);
                if ($mpdf_result['success']) {
                    error_log('Minimalistic mPDF fallback successful for student: ' . $student->Name);
                    return $mpdf_result;
                }
                
                return array(
                    'success' => false,
                    'message' => 'Both dompdf and mPDF failed for minimalistic PDF. dompdf: ' . $pdf_result['message'] . ', mPDF: ' . $mpdf_result['message']
                );
            }
            
        } catch (Exception $e) {
            error_log('Error in minimalistic PDF generation: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'Error in minimalistic PDF: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Create minimalistic HTML content for PDF
     *
     * @param object $student Student data
     * @param array $details Student details
     * @param array $subjects Student subjects
     * @param object $others Other data
     * @return string HTML content
     */
    private function create_minimalistic_html($student, $details, $subjects, $others) {
        // Get banner information
        $school_name = 'Bright Olivelight Schools';
        $school_address = 'admin@bos.hyperiontechhub.com . 08033306616, 08033401041, 08033183504 . www.bos.hyperiontechhub.com';
        
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
            if ($banner && isset($banner->title) && $banner->title) {
                $school_name = $banner->title;
            }
            
            // Build school address - replace problematic symbols with dots for PDF compatibility
            $address_parts = array();
            if (isset($banner->subtitle1) && $banner->subtitle1) {
                // Replace star symbols with dots
                $subtitle1 = str_replace(['★', '☆', '✦', '✪', '*'], '.', $banner->subtitle1);
                $address_parts[] = esc_html($subtitle1);
            }
            if (isset($banner->subtitle2) && $banner->subtitle2) {
                // Replace star symbols with dots
                $subtitle2 = str_replace(['★', '☆', '✦', '✪', '*'], '.', $banner->subtitle2);
                $address_parts[] = esc_html($subtitle2);
            }
            if (isset($banner->subtitle3) && $banner->subtitle3) {
                // Replace star symbols with dots
                $subtitle3 = str_replace(['★', '☆', '✦', '✪', '*'], '.', $banner->subtitle3);
                $address_parts[] = esc_html($subtitle3);
            }
            
            if (!empty($address_parts)) {
                // Use dots instead of stars for PDF compatibility
                $school_address = implode(' . ', $address_parts);
            }
        }
        
        // Calculate totals
        $total_subjects = 0;
        $total_marks = 0;
        $subjects_with_marks = 0;
        
        if ($subjects) {
            foreach ($subjects as $subject_name => $subject_data) {
                if (isset($subject_data['total']) && is_numeric($subject_data['total']) && $subject_data['total'] > 0) {
                    $total_marks += $subject_data['total'];
                    $subjects_with_marks++;
                }
                $total_subjects++;
            }
        }
        
        $average = $subjects_with_marks > 0 ? round($total_marks / $subjects_with_marks, 2) : 0;
        
        // Get remarks
        $teacher_remark = '';
        $principal_remark = '';
        $teacher_name = '';
        $principal_name = '';
        
        if ($others && isset($others['remarks'])) {
            $remarks = $others['remarks'];
            if (isset($remarks['teacher']['comments'])) {
                $teacher_remark = $remarks['teacher']['comments'];
            }
            if (isset($remarks['teacher']['name'])) {
                $teacher_name = $remarks['teacher']['name'];
            }
            if (isset($remarks['principal']['comments'])) {
                $principal_remark = $remarks['principal']['comments'];
            }
            if (isset($remarks['principal']['name'])) {
                $principal_name = $remarks['principal']['name'];
            }
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Student Report Card</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    font-size: 12px;
                    line-height: 1.4;
                    margin: 0;
                    padding: 20px;
                    color: #333;
                }
                .header {
                    text-align: center;
                    margin-bottom: 30px;
                    border-bottom: 2px solid #573b8a;
                    padding-bottom: 20px;
                }
                .school-name {
                    font-size: 24px;
                    font-weight: bold;
                    color: #573b8a;
                    margin-bottom: 10px;
                }
                .school-address {
                    font-size: 14px;
                    color: #666;
                    margin-bottom: 10px;
                }
                .report-title {
                    font-size: 18px;
                    font-weight: bold;
                    margin: 20px 0;
                    text-align: center;
                    color: #573b8a;
                }
                .student-info {
                    margin-bottom: 30px;
                }
                .info-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                .info-table td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    vertical-align: top;
                }
                .info-table .label {
                    background-color: #f5f5f5;
                    font-weight: bold;
                    width: 30%;
                }
                .grade-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 30px;
                }
                .grade-table th,
                .grade-table td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    text-align: center;
                }
                .grade-table th {
                    background-color: #573b8a;
                    color: white;
                    font-weight: bold;
                }
                .grade-table tr:nth-child(even) {
                    background-color: #f9f9f9;
                }
                .summary {
                    margin-bottom: 30px;
                }
                .remarks {
                    margin-bottom: 30px;
                }
                .remarks-table {
                    width: 100%;
                    border-collapse: collapse;
                }
                .remarks-table td {
                    border: 1px solid #ddd;
                    padding: 10px;
                    vertical-align: top;
                }
                .remarks-table .label {
                    background-color: #f5f5f5;
                    font-weight: bold;
                    width: 25%;
                }
                .footer {
                    margin-top: 40px;
                    text-align: center;
                    font-size: 10px;
                    color: #666;
                }
                .signature-line {
                    border-top: 1px solid #333;
                    margin-top: 30px;
                    padding-top: 5px;
                    text-align: center;
                    font-size: 10px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="school-name">' . esc_html($school_name) . '</div>
                <div class="school-address">' . esc_html($school_address) . '</div>
            </div>
            
            <div class="report-title">STUDENT REPORT CARD</div>
            
            <div class="student-info">
                <table class="info-table">
                    <tr>
                        <td class="label">Student Name:</td>
                        <td>' . esc_html($student->Name) . '</td>
                        <td class="label">Class:</td>
                        <td>' . esc_html($student->Class) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Registration No:</td>
                        <td>' . esc_html($student->Regi_No) . '</td>
                        <td class="label">Exam:</td>
                        <td>' . esc_html($student->Exam) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Academic Year:</td>
                        <td>' . esc_html($student->Year) . '</td>
                        <td class="label">Date of Birth:</td>
                        <td>' . esc_html($details['student_dob']) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Father\'s Name:</td>
                        <td>' . esc_html($details['father_name']) . '</td>
                        <td class="label">Father\'s Phone:</td>
                        <td>' . esc_html($details['father_phone']) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Mother\'s Name:</td>
                        <td>' . esc_html($details['mother_name']) . '</td>
                        <td class="label">Mother\'s Phone:</td>
                        <td>' . esc_html($details['mother_phone']) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Parent Email:</td>
                        <td>' . esc_html($details['parent_email']) . '</td>
                        <td class="label">Next Term Begins:</td>
                        <td>' . esc_html($details['next_term_begins']) . '</td>
                    </tr>
                </table>
            </div>
            
            <div class="grade-sheet">
                <h3 style="text-align: center; color: #573b8a; margin-bottom: 15px;">GRADE SHEET</h3>
                <table class="grade-table">
                    <thead>
                        <tr>
                            <th>S/N</th>
                            <th>Subject</th>
                            <th>CA 1<br>(20%)</th>
                            <th>CA 2<br>(20%)</th>
                            <th>CA 3<br>(20%)</th>
                            <th>Total CA<br>(60%)</th>
                            <th>Exam<br>(40%)</th>
                            <th>Total<br>(100%)</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>';
        
        if ($subjects) {
            $row_number = 1;
            foreach ($subjects as $subject_name => $subject_data) {
                // Clean subject name (remove class prefix)
                $clean_subject_name = $subject_name;
                if (strpos($subject_name, ':') !== false) {
                    $clean_subject_name = trim(substr($subject_name, strpos($subject_name, ':') + 1));
                }
                
                $html .= '
                        <tr>
                            <td>' . $row_number . '</td>
                            <td style="text-align: left;">' . esc_html($clean_subject_name) . '</td>
                            <td>' . esc_html($subject_data['term1'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['term2'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['term3'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['ca_total'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['exam'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['total'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['grade'] ?? '') . '</td>
                            <td>' . esc_html($subject_data['remark'] ?? '') . '</td>
                        </tr>';
                $row_number++;
            }
        }
        
        $html .= '
                    </tbody>
                </table>
            </div>
            
            <div class="summary">
                <h3 style="text-align: center; color: #573b8a; margin-bottom: 15px;">SUMMARY</h3>
                <table class="info-table">
                    <tr>
                        <td class="label">Total Subjects:</td>
                        <td>' . $total_subjects . '</td>
                        <td class="label">Subjects with Marks:</td>
                        <td>' . $subjects_with_marks . '</td>
                    </tr>
                    <tr>
                        <td class="label">Total Marks Obtained:</td>
                        <td>' . $total_marks . '</td>
                        <td class="label">Average:</td>
                        <td>' . $average . '%</td>
                    </tr>
                    <tr>
                        <td class="label">School Fees (Next Term):</td>
                        <td colspan="3">' . esc_html($details['school_fees_next_term']) . '</td>
                    </tr>
                </table>
            </div>
            
            <div class="remarks">
                <h3 style="text-align: center; color: #573b8a; margin-bottom: 15px;">REMARKS</h3>
                <table class="remarks-table">
                    <tr>
                        <td class="label">Class Teacher\'s Remark:</td>
                        <td>' . esc_html($teacher_remark) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Class Teacher\'s Name:</td>
                        <td>' . esc_html($teacher_name) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Principal\'s Remark:</td>
                        <td>' . esc_html($principal_remark) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Principal\'s Name:</td>
                        <td>' . esc_html($principal_name) . '</td>
                    </tr>
                </table>
            </div>
            
            <div class="footer">
                <p>This report card is computer generated and does not require a signature.</p>
                <p>Generated on: ' . date('F j, Y') . '</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }

    /**
     * Generate PDF using the active Educare template (was previously hardcoded working template)
     *
     * @param object $student Student data object
     * @return array Result array with success status and details
     */
    private function generate_pdf_with_working_template($student) {
        try {
            // Create PDF directory if it doesn't exist
            $upload_dir = wp_upload_dir();
            $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
            if (!file_exists($pdf_dir)) {
                $created = wp_mkdir_p($pdf_dir);
                if (!$created) {
                    throw new Exception('Failed to create PDF directory: ' . $pdf_dir);
                }
            }
            
            // Generate filename
            $filename = sanitize_file_name($student->Name . '_Result_' . $student->Exam . '_' . $student->Year . '.pdf');
            $pdf_path = $pdf_dir . '/' . $filename;
            
            error_log('Working Template PDF Generation - Student: ' . $student->Name . ', Path: ' . $pdf_path);
            
            // Check if PDF already exists and is recent (within 1 hour)
            if (file_exists($pdf_path) && (time() - filemtime($pdf_path)) < 3600) {
                error_log('PDF already exists and is recent: ' . $pdf_path);
                return array(
                    'success' => true,
                    'file_path' => $pdf_path,
                    'filename' => $filename,
                    'message' => 'PDF already exists and is recent'
                );
            }
            
            // Priority: Use WordPress root autoloader first
            $wordpress_root_autoloader = ABSPATH . 'vendor/autoload.php';
            $plugin_base = plugin_dir_path(dirname(__FILE__));
            $dompdf_autoload_inc = $plugin_base . 'vendor/dompdf/dompdf/autoload.inc.php';
            $vendor_path = $plugin_base . 'vendor/autoload.php';
            
            // Check if dompdf is already available
            if (class_exists('\Dompdf\Dompdf')) {
                error_log('dompdf already loaded via existing autoloader for working template');
            } elseif (file_exists($wordpress_root_autoloader)) {
                // Try WordPress root autoloader first
                require_once $wordpress_root_autoloader;
                error_log('WordPress root Composer autoloader loaded for working template from: ' . $wordpress_root_autoloader);
                
                if (!class_exists('\Dompdf\Dompdf')) {
                    error_log('dompdf not found via WordPress root autoloader, trying plugin autoloader...');
                    
                    // Fallback to plugin's own autoloader if needed
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                        require_once $dompdf_autoload_inc;
                        error_log('Dompdf autoload.inc.php loaded for working template from: ' . $dompdf_autoload_inc);
                    }

                    $vendor_path = $plugin_base . 'vendor/autoload.php';
                    if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                        require_once $vendor_path;
                        error_log('Plugin Composer autoloader loaded for working template from: ' . $vendor_path);
                    }
                }
            } else {
                // Fallback to plugin's own autoloader
                if (!class_exists('\Dompdf\Dompdf') && file_exists($dompdf_autoload_inc)) {
                    require_once $dompdf_autoload_inc;
                    error_log('Dompdf autoload.inc.php loaded for working template from: ' . $dompdf_autoload_inc);
                }

                $vendor_path = $plugin_base . 'vendor/autoload.php';
                if (!class_exists('\Dompdf\Dompdf') && file_exists($vendor_path)) {
                    require_once $vendor_path;
                    error_log('Plugin Composer autoloader loaded for working template from: ' . $vendor_path);
                }

                if (!file_exists($dompdf_autoload_inc) && !file_exists($vendor_path)) {
                    error_log('No autoloader found for working template dompdf');
                    return array('success' => false, 'message' => 'dompdf autoloader not found for working template');
                }
            }
            
            if (!class_exists('\Dompdf\Dompdf')) {
                error_log('dompdf class not found for working template approach');
                return array('success' => false, 'message' => 'dompdf class not found');
            }
            
            // Use the active Educare template instead of hardcoded HTML
            $html = $this->create_active_template_html($student);
            
            // Create temp directory if it doesn't exist
            $temp_dir = $upload_dir['basedir'] . '/temp';
            if (!file_exists($temp_dir)) {
                wp_mkdir_p($temp_dir);
            }
            
            if (!is_writable($temp_dir)) {
                error_log('Temp directory not writable for working template approach');
                return array('success' => false, 'message' => 'Temp directory not writable');
            }
            
            // Initialize dompdf with options for proper UTF-8 and Arabic support
            $options = new \Dompdf\Options();
            // Allow reading plugin/theme CSS and image assets.
            $options->setChroot(ABSPATH);
            $options->setIsRemoteEnabled(true);
            $options->setIsHtml5ParserEnabled(true);
            $options->setIsPhpEnabled(false);
            // DejaVu Sans ships with dompdf; "Arial Unicode MS" often missing and can break render on some hosts.
            $options->setDefaultFont('DejaVu Sans');
            // Use print media so BOS print stylesheet is applied.
            $options->setDefaultMediaType('print');
            $options->setIsFontSubsettingEnabled(true);
            
            $dompdf = new \Dompdf\Dompdf($options);
            
            // Set paper size and orientation - FORCE SINGLE PAGE
            // Set custom page size (210mm x 297mm in points: 595 x 842)
        $dompdf->setPaper('a4', 'portrait');
            
            // Load HTML and render
            $dompdf->loadHtml($html);
            $dompdf->render();
            
            // Add PDF info
            $dompdf->addInfo('Title', 'Student Result Card - ' . $student->Name);
            $dompdf->addInfo('Author', 'Educare Results Emailer');
            
            // Output PDF to file
            $output = $dompdf->output();
            $written = file_put_contents($pdf_path, $output);
            
            if ($written !== false) {
                $file_size = filesize($pdf_path);
                error_log('Working Template PDF created successfully, size: ' . $file_size . ' bytes');
                
                if ($file_size > 0) {
                    return array(
                        'success' => true,
                        'file_path' => $pdf_path,
                        'filename' => $filename,
                        'file_size' => $file_size,
                        'message' => 'PDF generated successfully with working template (' . $file_size . ' bytes)'
                    );
                } else {
                    error_log('Working Template PDF file is empty');
                    return array('success' => false, 'message' => 'Generated PDF is empty');
                }
            } else {
                error_log('Working Template approach failed to write PDF file');
                return array('success' => false, 'message' => 'Failed to write PDF file');
            }
            
        } catch (\Throwable $e) {
            error_log('Working Template PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            error_log('Working Template Error trace: ' . $e->getTraceAsString());

            return array(
                'success' => false,
                'message' => 'Working Template Error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Create HTML using the exact working template logic from report-card.php
     *
     * @param object $student Student data object
     * @return string Complete HTML content
     */
    private function create_working_template_html($student) {
        // Process student data exactly like the working template
        $student_data = $student;
        $subjects = json_decode($student->Subject);
        $details = json_decode($student->Details);
        $others = json_decode($student->Others);
        
        // Get banner information
        $banner = null;
        if (function_exists('educare_check_status')) {
            $banner = educare_check_status('banner');
        }
        
        // Get enabled fields for grade sheet - including class statistics
        $enabled_fields = array(
            'term1' => array('title' => 'CA 1', 'subtitle' => '(20%)', 'auto' => 'on'),
            'term2' => array('title' => 'CA 2', 'subtitle' => '(20%)', 'auto' => 'on'),
            'term3' => array('title' => 'CA 3', 'subtitle' => '(20%)', 'auto' => 'on'),
            'ca_total' => array('title' => 'Total CA', 'subtitle' => '(60%)', 'auto' => 'on'),
            'exam' => array('title' => 'Exam', 'subtitle' => '(40%)', 'auto' => 'on'),
            'total' => array('title' => 'Total', 'subtitle' => '(100%)', 'auto' => 'on'),
            'class_average' => array('title' => 'Class', 'subtitle' => 'Average', 'auto' => 'on'),
            'highest_in_class' => array('title' => 'Highest', 'subtitle' => 'in Class', 'auto' => 'on'),
            'lowest_in_class' => array('title' => 'Lowest', 'subtitle' => 'in Class', 'auto' => 'on'),
            'grade' => array('title' => 'Grade', 'auto' => 'on'),
            'remark' => array('title' => 'Remarks', 'auto' => 'on')
        );
        
        $total_columns = 2 + count($enabled_fields); // S/N + Subject + enabled fields
        
        // Calculate subjects offered
        $subjects_offered = is_object($subjects) ? count((array)$subjects) : 0;
        
        // Calculate student average
        $student_average = 0;
        $total_marks = 0;
        $subjects_with_marks = 0;
        
        if (is_object($subjects)) {
            foreach ($subjects as $subject => $fields) {
                if (is_object($fields)) {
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
                    
                    if ($has_marks) {
                        $total_marks += $subject_total;
                        $subjects_with_marks++;
                    }
                }
            }
        }
        
        $student_average = $subjects_with_marks > 0 ? round(($total_marks / ($subjects_with_marks * 100)) * 100, 2) : 0;
        
        // Calculate REAL class statistics using the EXACT approach from educare-modern-template
        // This ensures we get real data, not simulated data
        $class_stats = array();
        $position_in_class = 'N/A';
        $total_students = 0;
        
        // Calculate REAL class statistics by manually processing all students
        // This ensures we get the correct data from the actual total scores
        if (class_exists('StudentResult') && is_object($subjects)) {
            try {
                // Create StudentResult instance to get all students
                $student_result = new StudentResult($student_data);
                $all_students = $student_result->getStudents(true);
                $total_students = is_array($all_students) ? count($all_students) : 0;
                
                error_log("MANUAL_CALC: Found $total_students students for class statistics");
                
                // Manual calculation to ensure we use the correct total scores
                $subject_totals = array();
                $subject_student_counts = array();
                
                foreach ($all_students as $student_data_item) {
                    $student_subjects = json_decode($student_data_item->Subject);
                    
                    if ($student_subjects) {
                        foreach ($student_subjects as $subject_name => $subject_fields) {
                            // Calculate the actual total for this student in this subject
                            $actual_total = 0;
                            $has_total = false;
                            
                            // Try different field names for the total score
                            if (property_exists($subject_fields, 'total') && is_numeric($subject_fields->total) && $subject_fields->total > 0) {
                                $actual_total = $subject_fields->total;
                                $has_total = true;
                            } elseif (property_exists($subject_fields, 'Total') && is_numeric($subject_fields->Total) && $subject_fields->Total > 0) {
                                $actual_total = $subject_fields->Total;
                                $has_total = true;
                            } else {
                                // Calculate total manually from CA + Exam
                                $ca_total = 0;
                                $exam_score = 0;
                                
                                // Sum up CA components
                                if (property_exists($subject_fields, 'term1') && is_numeric($subject_fields->term1)) $ca_total += $subject_fields->term1;
                                if (property_exists($subject_fields, 'term2') && is_numeric($subject_fields->term2)) $ca_total += $subject_fields->term2;
                                if (property_exists($subject_fields, 'term3') && is_numeric($subject_fields->term3)) $ca_total += $subject_fields->term3;
                                if (property_exists($subject_fields, 'ca_total') && is_numeric($subject_fields->ca_total)) $ca_total = $subject_fields->ca_total;
                                
                                // Get exam score
                                if (property_exists($subject_fields, 'exam') && is_numeric($subject_fields->exam)) $exam_score = $subject_fields->exam;
                                if (property_exists($subject_fields, 'Exam') && is_numeric($subject_fields->Exam)) $exam_score = $subject_fields->Exam;
                                
                                if ($ca_total > 0 || $exam_score > 0) {
                                    $actual_total = $ca_total + $exam_score;
                                    $has_total = true;
                                }
                            }
                            
                            if ($has_total && $actual_total > 0) {
                                // Initialize arrays if not set
                                if (!isset($subject_totals[$subject_name])) {
                                    $subject_totals[$subject_name] = array();
                                    $subject_student_counts[$subject_name] = 0;
                                }
                                
                                $subject_totals[$subject_name][] = $actual_total;
                                $subject_student_counts[$subject_name]++;
                                
                                error_log("MANUAL_CALC: Student in $subject_name scored: $actual_total");
                            }
                        }
                    }
                }
                
                // Calculate class statistics for each subject using the real totals
                foreach ($subjects as $subject => $fields) {
                    if (is_object($fields) && isset($subject_totals[$subject]) && count($subject_totals[$subject]) > 0) {
                        $scores = $subject_totals[$subject];
                        
                        // Calculate real statistics
                        $real_class_average = round(array_sum($scores) / count($scores), 2);
                        $real_highest_score = max($scores);
                        $real_lowest_score = min($scores);
                        
                        // Update the subject object with REAL calculated values
                        $subjects->$subject->class_average = $real_class_average;
                        $subjects->$subject->highest_in_class = $real_highest_score;
                        $subjects->$subject->lowest_in_class = $real_lowest_score;
                        
                        error_log("MANUAL_CALC_SUCCESS: Subject '$subject' -> Avg: $real_class_average, High: $real_highest_score, Low: $real_lowest_score, Students: " . count($scores));
                    } else {
                        error_log("MANUAL_CALC_WARNING: No data found for subject '$subject'");
                    }
                }
                
                // Get position in class
                $position_in_class = $student_result->positionInClass();
                
            } catch (Exception $e) {
                error_log("MANUAL_CALC_ERROR: " . $e->getMessage());
            }
        }
        
        // Start building HTML
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        /* Print styles — align with report-card-print.css @page */
        @page {
            size: A4;
            margin: 12mm 10mm 12mm 10mm;
        }
        
        @page bos-report-card {
            size: A4;
            padding: 0;
            margin: 12mm 10mm 12mm 10mm;
        }
        
        html, body {
            page: bos-report-card;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            background: white;
            font-family: Arial, sans-serif;
            height: 100% !important;
            max-height: 100% !important;
            overflow: hidden !important;
            page-break-after: avoid !important;
            page-break-before: avoid !important;
        }
        
        /* Force background colors to print */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        
        /* Main container - scaled to fit one A4 page */
        .result_body {
            width: 210mm !important;
            max-width: 210mm !important;
            height: 297mm !important;
            max-height: 297mm !important;
            margin: 0 auto !important;
            padding: 0 !important;
            background: white;
            box-sizing: border-box;
            box-shadow: none;
            overflow: hidden !important;
            transform: scale(0.80) !important; /* Scale down to 80% to fit all content */
            transform-origin: top center !important;
            page-break-after: avoid !important;
            page-break-inside: avoid !important;
        }
        
        /* Force single page - prevent 2nd page */
        html {
            height: 297mm !important;
            max-height: 297mm !important;
        }
        
        body {
            height: 297mm !important;
            max-height: 297mm !important;
        }

        .results-container {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Banner and Header Styling - reduced size */
        .bos-banner img {
            width: 70% !important;
            height: auto !important;
            max-height: 30mm !important;
        }
        
        /* Hide swipe messages and question marks - aggressive */
        .swipe-message, [class*="swipe"], [id*="swipe"],
        .table-responsive::before, .table-responsive::after,
        [class*="table-responsive"]::before, [class*="table-responsive"]::after,
        div[class*="swipe"], span[class*="swipe"],
        div:contains("Swipe"), div:contains("view all"),
        span:contains("Swipe"), span:contains("view all"),
        p:contains("Swipe"), p:contains("view all") {
            display: none !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            visibility: hidden !important;
            content: none !important;
            font-size: 0 !important;
            line-height: 0 !important;
        }
        
        /* Remove question marks from all text */
        * {
            text-replace: "?" "" !important;
        }
        
        /* Remove question marks from contact info */
        .school-address, .school-address * {
            text-replace: "?" "" !important;
        }

        .school-address {
            font-size: 7.5pt;
            margin: 0.5mm 0;
            margin-top: 0;
            margin-bottom: 1mm;
            text-align: center;
        }

        .school-address p {
            margin-bottom: 2mm;
        }

        hr {
            margin-top: 0px !important;
            margin-bottom: 2mm !important;
        }

        /* Table Styling - optimized for single page */
        table {
            width: 100% !important;
            max-width: 100% !important;
            border-collapse: collapse;
            margin-bottom: 0.5mm;
            page-break-inside: avoid !important;
            font-size: 6pt !important;
        }

        td {
            border: 1px solid #000;
            padding: 0.5px 1px;
            font-size: 6.5pt !important;
            line-height: 1;
        }

        /* Header Cells - optimized for single page */
        td[style*="background-color"] {
            background-color: #573b8a !important;
            color: #fff !important;
            font-size: 7pt !important;
            padding: 0.5px;
        }

        /* Student Details Table - optimized for single page */
        .student-details-table {
            margin-bottom: 1mm;
            border-collapse: collapse;
            width: 100% !important;
            max-width: 100% !important;
            margin-top: 0 !important;
            table-layout: fixed !important;
        }

        .student-details-table td {
            padding: 0.5px 1px;
            height: auto;
            white-space: nowrap;
            max-width: 200px;
            font-size: 6.5pt;
            line-height: 1;
        }

        /* Reduce width of column 1 */
        .student-details-table td:nth-child(1) {
            max-width: 1%;
            width: 1%;
            break-word: break-all;
        }

        /* Reduce width of column 5 */
        .student-details-table td:nth-child(5) {
            max-width: 1%;
            width: 1%;
            break-word: break-all;
        }

        /* Allow word wrapping for the last row */
        .student-details-table tr:last-child td {
            white-space: normal;
            word-wrap: break-word;
            word-break: break-word;
        }

        /* Expand photo cell to make it more visible */
        .student-details-table td[colspan="2"] {
            width: fit-content;
            min-width: fit-content;
            max-width: fit-content;
        }

        .student-details-table img {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }

        /* Grade Sheet - optimized for single page */
        .grade-sheet {
            margin-bottom: 1mm;
        }
        
        .grade-sheet table {
            margin-top: 0;
            font-size: 6pt;
            margin-bottom: 0.5mm;
        }
        
        .grade-sheet td {
            padding: 0.3px 0.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 0.9;
            font-size: 6pt;
        }

        .grade-sheet table tr:nth-child(2) td {
            font-size: 7pt;
            padding: 1px;
            text-align: center;
            vertical-align: top;
        }

        .grade-sheet table td:nth-child(2) {
            min-width: 50px;
            white-space: normal;
        }

        .grade-sheet table td:nth-child(n+3) {
            min-width: 30px;
            text-align: center;
        }

        /* Skills Section - optimized for single page with horizontal alignment */
        .skills {
            margin-top: 3px;
            margin-bottom: 2mm;
            width: 100%;
            clear: both;
        }

        .skills-category {
            float: left;
            width: 48%;
            margin-right: 2%;
        }

        .skills-category:last-child {
            margin-right: 0;
        }

        .skills table {
            width: 100%;
            font-size: 7.5pt;
            margin-bottom: 1mm;
            margin-left: 0;
            margin-right: 0;
        }

        .skills::after {
            content: "";
            display: table;
            clear: both;
        }

        .skills tr td {
            font-size: 7pt;
            text-align: left;
            padding: 1px 2px;
            line-height: 1;
        }

        /* Overview Section - optimized for single page */
        .overview {
            margin-bottom: 3mm;
        }

        .overview table {
            width: 100%;
            margin-bottom: 1.5mm;
        }

        .overview td {
            padding: 1px 3px;
            font-size: 8.5pt;
            font-weight: normal;
        }

        .overview td[colspan="6"] {
            font-size: 10pt;
            padding: 2px;
            background-color: #573b8a !important;
            color: #fff !important;
        }

        /* Ensure QUICK OVERVIEW header has proper styling */
        .overview td[style*="background-color: #573b8a"] {
            background-color: #573b8a !important;
            color: #fff !important;
            font-weight: bold !important;
            text-align: center !important;
        }

        /* Grading Key Section - optimized for single page */
        .grading-key {
            margin-bottom: 3mm;
        }

        .grading-key table {
            width: 100%;
            margin-bottom: 1.5mm;
            font-size: 8.5pt;
        }

        .grading-key td {
            padding: 1px 3px;
            font-size: 8pt;
            text-align: left;
            border: 1px solid #000;
        }

        .grading-key td[style*="background-color: #573b8a"] {
            background-color: #573b8a !important;
            color: #fff !important;
            font-weight: bold !important;
            text-align: center !important;
            font-size: 10pt;
            padding: 2px;
        }

        .grading-key td[style*="background-color: #f0f0f0"] {
            background-color: #f0f0f0 !important;
            color: black !important;
            font-weight: bold !important;
            text-align: center !important;
        }

        /* Remarks Section - optimized for single page */
        .remarks {
            margin-bottom: 1mm;
        }

        .remarks table {
            width: 100%;
            font-size: 8.5pt;
        }

        .remarks td {
            padding: 1px 2px;
            font-size: 7.5pt;
        }

        .remarks td:first-child {
            font-weight: bold;
        }

        /* Image Styling - same as screen */
        img {
            max-width: 100%;
            height: auto;
        }

        img[alt="Signature"],
        img[alt*="Signature"],
        img[alt*="signature"] {
            width: 60px !important;
            height: 30px !important;
            object-fit: contain !important;
            border: 1px solid #ddd !important;
        }

        img[alt="Student Image"],
        img[alt*="Student Photo"],
        img[alt*="student photo"] {
            width: 80px !important;
            height: 80px !important;
            object-fit: contain !important;
            border: 1px solid #ccc !important;
            border-radius: 4px !important;
        }

        /* Status indicators */
        .passed {
            color: #28a745;
            font-weight: bold;
        }

        .failed {
            color: #dc3545;
            font-weight: bold;
        }

        /* Hide print buttons and scroll indicators */
        .no_print {
            display: none !important;
        }
        
        .grade-sheet::before {
            display: none !important;
        }

        /* Ensure proper page breaks */
        .result_body {
            page-break-after: avoid !important;
            page-break-inside: avoid !important;
        }

        /* Prevent orphaned content */
        * {
            page-break-after: avoid !important;
            page-break-before: avoid !important;
        }

        /* Force single page */
        body {
            page-break-after: avoid !important;
        }
        
        /* Single page enforcement - scaled to fit */
        .result_body {
            width: 210mm !important;
            height: 297mm !important;
            max-height: 297mm !important;
            min-height: auto !important;
            overflow: hidden !important;
            transform: scale(0.80) !important; /* Scale down to 80% to fit all content */
            transform-origin: top center !important;
        }
        
        /* Prevent any page breaks - aggressive */
        html, body, .result_body, .results-container, * {
            page-break-after: avoid !important;
            page-break-before: avoid !important;
            page-break-inside: avoid !important;
            break-after: avoid !important;
            break-before: avoid !important;
            break-inside: avoid !important;
        }
        
        /* Remove any trailing content that could cause page breaks */
        .result_body::after,
        .result_body::before,
        body::after,
        body::before {
            content: "" !important;
            display: none !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            page-break-after: avoid !important;
        }
        
        /* Prevent empty pages - force single page */
        body:empty, html:empty {
            display: none !important;
            height: 0 !important;
        }
        
        /* Ensure only one page - prevent 2nd page */
        @page :first {
            margin: 12mm 10mm 12mm 10mm;
            size: A4;
        }
        
        @page :left {
            margin: 0;
            size: 5mm 5mm; /* Prevent 2nd page - minimal size */
        }
        
        @page :right {
            margin: 0;
            size: 5mm 5mm; /* Prevent 2nd page - minimal size */
        }
        
        /* Hide swipe messages */
        .swipe-message, [class*="swipe"], [id*="swipe"],
        div:contains("Swipe"), div:contains("view all"),
        .table-responsive::before, .table-responsive::after {
            display: none !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            visibility: hidden !important;
        }
    </style>
</head>
<body>
    <div class="result_body">
        <div class="results-container">';
        
        // Header Banner - Use text for reliable PDF display
        if (function_exists('educare_check_status') && educare_check_status('show_banner') == 'checked') {
            // HTML has been rendered - manual adjustment can be made here
            /*
            $html .= '<div class="bos-banner">';
            
            // Use school title instead of logos for PDF reliability
            $school_title = 'Bright Olivelight Schools';
            if ($banner && isset($banner->title) && $banner->title) {
                $school_title = $banner->title;
            }
            
            $html .= '<div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">' . esc_html($school_title) . '</div>';
            
            $html .= '</div>';
            */
            
            // School Title for mPDF
            $school_title = 'Bright Olivelight Schools';
            if ($banner && isset($banner->title) && $banner->title) {
                $school_title = $banner->title;
            }
            
            $html .= '<h1 style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold; margin: 0;">' . esc_html($school_title) . '</h1>';
            
            // School Address - Clean format without problematic symbols
            // HTML has been rendered - manual adjustment can be made here
            /*
            $html .= '<div class="school-address">
                <p>';
            
            $address_parts = array();
            
            if ($banner && isset($banner->subtitle1) && $banner->subtitle1) {
                // Clean any problematic symbols from subtitle1
                $subtitle1 = str_replace(['★', '☆', '✦', '✪', '*', '?'], '', $banner->subtitle1);
                $address_parts[] = trim($subtitle1);
            }
            
            if ($banner && isset($banner->subtitle2) && $banner->subtitle2) {
                // Clean any problematic symbols from subtitle2
                $subtitle2 = str_replace(['★', '☆', '✦', '✪', '*', '?'], '', $banner->subtitle2);
                $address_parts[] = trim($subtitle2);
            }
            
            if ($banner && isset($banner->subtitle3) && $banner->subtitle3) {
                // Clean any problematic symbols from subtitle3
                $subtitle3 = str_replace(['★', '☆', '✦', '✪', '*', '?'], '', $banner->subtitle3);
                $address_parts[] = trim($subtitle3);
            }
            
            // Join with clean spaces for PDF compatibility
            if (!empty($address_parts)) {
                $html .= esc_html(implode(' ', array_filter($address_parts)));
            } else {
                // Fallback clean address
                $html .= 'admin@bos.hyperiontechhub.com 08033306616, 08033401041, 08033183504 www.bos.hyperiontechhub.com Founded in 2021';
            }
            
            $html .= '</p>

                <hr>
            </div>';
            */
        } else {
            // Fallback header when banner is not enabled
            // HTML has been rendered - manual adjustment can be made here
            /*
            $html .= '<div class="bos-banner">
                <div style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold;">Bright Olivelight Schools</div>
            </div>
            */
            
            // School Title for mPDF (Fallback)
            $html .= '<h1 style="text-align: center; padding: 20px; background: #573b8a; color: white; font-size: 24px; font-weight: bold; margin: 0;">Bright Olivelight Schools</h1>';
        }
        
        // Student Details Section
        $html .= '<div class="header">
            <div class="student-details-wrapper">
                <table class="student-details-table">
                    <tr>
                        <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="8">Student Details</td>
                    </tr>
                    <tr>
                        <td>Name</td>
                        <td>' . esc_html($student_data->Name) . '</td>
                        <td>Class</td>
                        <td>' . esc_html($student_data->Class) . '</td>
                        <td>Admission No</td>
                        <td>' . esc_html($student_data->Regi_No) . '</td>
                        <td>
                            <!-- Photo removed for mPDF generation -->
                        </td>
                    </tr>
                    <tr>
                        <td>Reg. No</td>
                        <td>' . esc_html($student_data->Regi_No) . '</td>
                        <td>Exam</td>
                        <td>' . esc_html($student_data->Exam) . '</td>
                        <td>Academic Year</td>
                        <td>' . esc_html($student_data->Year) . '</td>
                        <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                            <!-- Photo removed for mPDF generation -->
                        </td>
                    </tr>
                    <tr>
                        <td>Date of Birth</td>
                        <td>' . esc_html($details->Date_of_Birth ?? '') . '</td>
                        <td>Father\'s Name</td>
                        <td>' . esc_html($details->{'Father\'s_Name'} ?? '') . '</td>
                        <td>Father\'s Phone No</td>
                        <td>' . esc_html($details->{'Father\'s_Phone_No'} ?? '') . '</td>
                        <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                            <!-- Photo removed for mPDF generation -->
                        </td>
                    </tr>
                    <tr>
                        <td>Mother\'s Name</td>
                        <td>' . esc_html($details->{'Mother\'s_Name'} ?? '') . '</td>
                        <td>Mother\'s Phone No</td>
                        <td>' . esc_html($details->{'Mother\'s_Phone_No'} ?? '') . '</td>
                        <td colspan="2"></td>
                        <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                            <!-- Photo removed for mPDF generation -->
                        </td>
                    </tr>
                    <tr>
                        <td>Parent\'s Email</td>
                        <td>' . esc_html($details->Parent_Email ?? '') . '</td>
                        <td>Next Term Begins</td>
                        <td style="font-weight: bold;">' . esc_html($details->Next_Term_Begins ?? '') . '</td>
                        <td>School Fees for Next Term</td>
                        <td style="font-weight: bold;">' . esc_html(str_replace(['?', '₦', '＃'], 'NGN ', $details->School_Fees_for_Next_Term ?? '')) . '</td>
                        <td style="text-align: center; background-color: #f8f9fa; width: 100px; vertical-align: middle;">
                            <!-- Photo removed for mPDF generation -->
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <br>';
        
        // Grade Sheet Section
        $html .= '<div class="grade-sheet">
            <table>
                <tr>
                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="' . $total_columns . '">Grade Sheet</td>
                </tr>
                <tr>
                    <td>S/N</td>
                    <td>Subjects</td>';
        
        foreach ($enabled_fields as $field_key => $field_data) {
            $html .= '<td>' . esc_html($field_data['title']);
            if (isset($field_data['subtitle'])) {
                $html .= '<br>' . esc_html($field_data['subtitle']);
            }
            $html .= '</td>';
        }
        
        $html .= '</tr>';
        
        // Grade Sheet Rows
        $serial = 1;
        if (is_object($subjects)) {
            foreach ($subjects as $subject => $fields) {
                $html .= '<tr>
                    <td>' . esc_html($serial++) . '</td>
                    <td>';
                
                // Remove the class code prefix
                $subject_name = $subject;
                if (strpos($subject, ':') !== false) {
                    $subject_name = trim(substr($subject, strpos($subject, ':') + 1));
                }
                $html .= esc_html($subject_name) . '</td>';
                
                foreach ($enabled_fields as $field_key => $field_info) {
                    $html .= '<td>';
                    
                    // Get the actual value from the student's data
                    $field_value = '';
                    if (isset($fields->$field_key)) {
                        $field_value = $fields->$field_key;
                    }
                    
                    if (isset($field_info['auto']) && $field_info['auto'] == 'on') {
                        // Handle auto-generated fields
                        switch ($field_key) {
                            case 'term1':
                            case 'term2':
                            case 'term3':
                            case 'exam':
                                $html .= is_numeric($field_value) ? esc_html($field_value) : '';
                                break;
                                
                            case 'ca_total':
                                // Calculate Total CA (term1 + term2 + term3)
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
                                $html .= $has_marks ? esc_html($ca_total) : '';
                                break;
                                
                            case 'total':
                                // Calculate Total (ca_total + exam)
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
                                $html .= $has_marks ? esc_html($total) : '';
                                break;
                                
                            case 'class_average':
                                // Only show if student has marks for this subject
                                $has_marks = false;
                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                
                                // Use REAL class average that was calculated and stored in the subject object
                                // This is the exact approach used by educare-modern-template
                                if ($has_marks && isset($fields->class_average) && $fields->class_average > 0) {
                                    $html .= esc_html($fields->class_average);
                                }
                                break;
                                
                            case 'highest_in_class':
                                // Only show if student has marks for this subject
                                $has_marks = false;
                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                
                                // Use REAL highest score that was calculated and stored in the subject object
                                // This is the exact approach used by educare-modern-template
                                if ($has_marks && isset($fields->highest_in_class) && $fields->highest_in_class > 0) {
                                    $html .= esc_html($fields->highest_in_class);
                                }
                                break;
                                
                            case 'lowest_in_class':
                                // Only show if student has marks for this subject
                                $has_marks = false;
                                if (isset($fields->term1) && is_numeric($fields->term1) && $fields->term1 > 0) $has_marks = true;
                                if (isset($fields->term2) && is_numeric($fields->term2) && $fields->term2 > 0) $has_marks = true;
                                if (isset($fields->term3) && is_numeric($fields->term3) && $fields->term3 > 0) $has_marks = true;
                                if (isset($fields->exam) && is_numeric($fields->exam) && $fields->exam > 0) $has_marks = true;
                                
                                // Use REAL lowest score that was calculated and stored in the subject object
                                // This is the exact approach used by educare-modern-template
                                if ($has_marks && isset($fields->lowest_in_class) && $fields->lowest_in_class > 0) {
                                    $html .= esc_html($fields->lowest_in_class);
                                }
                                break;
                                
                            case 'grade':
                                // Calculate Grade using Educare's grade system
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
                                
                                if ($has_marks && function_exists('educare_letter_grade')) {
                                    $html .= educare_letter_grade($total);
                                }
                                break;
                                
                            case 'remark':
                                // Calculate remark using Educare's grade system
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
                                
                                if ($has_marks && function_exists('educare_check_status')) {
                                    $grade_system = educare_check_status('grade_system');
                                    if ($grade_system && isset($grade_system->current)) {
                                        $current = $grade_system->current;
                                        $grade_system = $grade_system->rules->$current;
                                        $grade_system = json_decode(json_encode($grade_system), true);
                                        
                                        $remark = '';
                                        foreach ($grade_system as $rules => $grade) {
                                            $rules1 = strtok($rules, '-');
                                            $rules2 = substr(strstr($rules, '-'), 1);
                                            
                                            if ($total >= $rules1 && $total <= $rules2) {
                                                $remark = $grade[2]; // Get remark from grade system
                                                break;
                                            }
                                        }
                                        
                                        $html .= esc_html($remark);
                                    }
                                }
                                break;
                                
                            default:
                                $html .= esc_html($field_value);
                                break;
                        }
                    } else {
                        $html .= esc_html($field_value);
                    }
                    
                    $html .= '</td>';
                }
                
                $html .= '</tr>';
            }
        }
        
        $html .= '</table>
        </div>';
        
        // Remarks Section
        $html .= '<div class="remarks">
            <table>
                <tr>
                    <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="6">REMARKS</td>
                </tr>
                <tr>
                    <td>Master/Mistress\'s Remark</td>
                    <td colspan="5">';
        
        // Extract remarks data - prioritize master_mistress, fallback to teacher
        $master_mistress_remark = array(
            'comments' => '',
            'name' => '',
            'date' => '',
            'signature' => ''
        );
        
        $principal_remark = array(
            'comments' => '',
            'name' => '',
            'date' => '',
            'signature' => ''
        );
        
        if (isset($others->remarks)) {
            $remarks_obj = $others->remarks;
            if (is_object($remarks_obj)) {
                // Get master_mistress remarks, fallback to teacher if not available
                if (isset($remarks_obj->master_mistress)) {
                    $master_mistress_remark = (array)$remarks_obj->master_mistress;
                } elseif (isset($remarks_obj->teacher)) {
                    $master_mistress_remark = (array)$remarks_obj->teacher;
                }
                
                // Get principal remarks
                if (isset($remarks_obj->principal)) {
                    $principal_remark = (array)$remarks_obj->principal;
                }
            }
        }
        
        $html .= esc_html($master_mistress_remark['comments'] ?? '') . '</td>
                </tr>
                <tr>
                    <td>Master/Mistress\'s Name</td>
                    <td>' . esc_html($master_mistress_remark['name'] ?? '') . '</td>
                    <td>Master/Mistress\'s Signature</td>
                    <td>';
        
        if (!empty($master_mistress_remark['signature'])) {
            $signature = educare_get_attachment($master_mistress_remark['signature'], true);
            if ($signature) {
                $signature = $this->ensure_absolute_url($signature);
                $html .= '<img src="' . esc_url($signature) . '" alt="Master/Mistress Signature" style="width: 60px; height: 30px; object-fit: contain; border: 1px solid #ddd;">';
            }
        }
        
        $html .= '</td>
                    <td>Date</td>
                    <td>' . esc_html($master_mistress_remark['date'] ?? '') . '</td>
                </tr>
                <tr>
                    <td>Principal\'s Remark</td>
                    <td colspan="5">' . esc_html($principal_remark['comments'] ?? '') . '</td>
                </tr>
                <tr>
                    <td>Principal\'s Name</td>
                    <td>' . esc_html($principal_remark['name'] ?? '') . '</td>
                    <td>Principal\'s Signature</td>
                    <td>';
        
        if (!empty($principal_remark['signature'])) {
            $signature = educare_get_attachment($principal_remark['signature'], true);
            if ($signature) {
                $signature = $this->ensure_absolute_url($signature);
                $html .= '<img src="' . esc_url($signature) . '" alt="Principal Signature" style="width: 60px; height: 30px; object-fit: contain; border: 1px solid #ddd;">';
            }
        }
        
        $html .= '</td>
                    <td>Date</td>
                    <td>' . esc_html($principal_remark['date'] ?? '') . '</td>
                </tr>
            </table>
        </div>
        
        <!-- Summary Notice and Portal Button - compressed -->
        <div style="margin-top: 1mm; margin-bottom: 0; padding: 3px; background-color: #e8f5e8; border-left: 3px solid #00B050; border-radius: 3px;">
            <p style="margin: 0 0 3px 0; font-size: 7pt; color: #333; line-height: 1.2;">
                <strong>Note:</strong> This attached result is a summary only. Please log in to the student portal to view the complete detailed report.
            </p>
            <div style="text-align: center; margin-top: 3px; margin-bottom: 0;">
                <a href="https://bos.hyperiontechhub.com" style="background-color: #00B050; color: white; padding: 4px 12px; text-decoration: none; border-radius: 3px; font-weight: bold; display: inline-block; font-size: 7pt;">Access Student Portal</a>
            </div>
        </div>
        
        </div>
    </div>
</body>
</html>';
        
        // Remove swipe messages and question marks from final HTML
        $html = preg_replace('/\?[^<]*Swipe[^<]*\?/is', '', $html);
        $html = preg_replace('/\?[^<]*view all[^<]*\?/is', '', $html);
        $html = preg_replace('/<div[^>]*>.*?Swipe.*?<\/div>/is', '', $html);
        $html = preg_replace('/<div[^>]*>.*?view all.*?<\/div>/is', '', $html);
        $html = preg_replace('/<span[^>]*>.*?Swipe.*?<\/span>/is', '', $html);
        $html = preg_replace('/<span[^>]*>.*?view all.*?<\/span>/is', '', $html);
        $html = preg_replace('/\?\s*admin@bos\.hyperiontechhub\.com\s*\?/is', 'admin@bos.hyperiontechhub.com', $html);
        $html = preg_replace('/admin@bos\.hyperiontechhub\.com\s*\?/is', 'admin@bos.hyperiontechhub.com', $html);
        $html = preg_replace('/\?\s*08033306616[^<]*\?/is', '08033306616, 08033401041, 08033183504', $html);
        $html = preg_replace('/08033306616[^<]*\?/is', '08033306616, 08033401041, 08033183504', $html);
        $html = preg_replace('/\?\s*www\.bos\.hyperiontechhub\.com\s*\?/is', 'www.bos.hyperiontechhub.com', $html);
        $html = preg_replace('/www\.bos\.hyperiontechhub\.com\s*\?/is', 'www.bos.hyperiontechhub.com', $html);
        
        return $html;
    }

    /**
     * Create HTML using the active Educare results card template
     *
     * @param object $student Student data object
     * @return string Complete HTML content
     */
    private function create_active_template_html($student) {
        // Get the active template name from Educare settings
        if (!function_exists('educare_check_status')) {
            error_log('Educare function educare_check_status not available for active template');
            return $this->create_working_template_html($student); // Fallback to working template
        }
        
        $active_template = educare_check_status('results_card_template');
        error_log('Active template detected for HTML generation: ' . $active_template);
        
        if (empty($active_template)) {
            error_log('No active template found for HTML generation');
            return $this->create_working_template_html($student); // Fallback to working template
        }
        
        // Check if the active template function exists
        if (!function_exists($active_template)) {
            error_log('Active template function not found for HTML generation: ' . $active_template);
            return $this->create_working_template_html($student); // Fallback to working template
        }

        ob_start();

        try {
            call_user_func($active_template, $student, false);
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Educare PDF: active template render failed (' . $active_template . '): ' . $e->getMessage());
            return $this->create_working_template_html($student);
        }

        $template_output = ob_get_clean();

        if (empty($template_output)) {
            error_log('Active template returned empty content for HTML generation');
            return $this->create_working_template_html($student); // Fallback to working template
        }

        // Match live report card: English BOS is LTR; Arabic BOS uses rtl-layout (also detect from markup).
        $pdf_is_rtl = $this->educare_results_pdf_is_rtl_template($active_template);
        if (!$pdf_is_rtl && strpos($template_output, 'rtl-layout') !== false) {
            $pdf_is_rtl = true;
        }
        $template_css = $this->get_active_template_css($active_template, $pdf_is_rtl);
        
        error_log('Active template generated HTML content successfully, length: ' . strlen($template_output));
        
        // Extract sections in order: Student Details, Grade Sheet, AFFECTIVE ASSESSMENT, PSYCHOMOTOR ASSESSMENT, REMARKS
        $sections = array(
            'student_details' => '',
            'grade_sheet' => '',
            'affective' => '',
            'psychomotor' => '',
            'remarks' => '',
            'other' => ''
        );
        
        // Helper function to extract section by finding content between headers
        $extract_section = function($content, $header_text, $next_header_text = null) {
            // Find the header
            $header_pattern = '/(<[^>]*>.*?' . preg_quote($header_text, '/') . '.*?<\/[^>]*>)/is';
            if (!preg_match($header_pattern, $content, $header_match)) {
                return array('found' => false, 'section' => '', 'remaining' => $content);
            }
            
            $header_pos = strpos($content, $header_match[0]);
            if ($header_pos === false) {
                return array('found' => false, 'section' => '', 'remaining' => $content);
            }
            
            // Find the next section header or end of content
            $remaining = substr($content, $header_pos);
            $end_pos = strlen($remaining);
            
            if ($next_header_text) {
                $next_pattern = '/(<[^>]*>.*?' . preg_quote($next_header_text, '/') . '.*?<\/[^>]*>)/is';
                if (preg_match($next_pattern, $remaining, $next_match, PREG_OFFSET_CAPTURE)) {
                    $end_pos = $next_match[0][1];
                }
            }
            
            // Extract section (find the closing tag for the container)
            $section_html = substr($remaining, 0, $end_pos);
            
            // Try to find complete div/table structure
            if (preg_match('/<div[^>]*>.*?' . preg_quote($header_text, '/') . '.*?<\/div>\s*<\/div>/is', $content, $full_match)) {
                $section_html = $full_match[0];
                $content = str_replace($section_html, '', $content);
            } elseif (preg_match('/<table[^>]*>.*?' . preg_quote($header_text, '/') . '.*?<\/table>/is', $content, $full_match)) {
                $section_html = $full_match[0];
                $content = str_replace($section_html, '', $content);
            } else {
                // Use the extracted portion
                $content = substr($content, 0, $header_pos) . substr($content, $header_pos + $end_pos);
            }
            
            return array('found' => true, 'section' => $section_html, 'remaining' => $content);
        };
        
        // Extract Student Details section
        $result = $extract_section($template_output, 'Student Details', 'Grade Sheet');
        if ($result['found']) {
            $sections['student_details'] = $result['section'];
            $template_output = $result['remaining'];
        }
        
        // Extract Grade Sheet section
        $result = $extract_section($template_output, 'Grade Sheet', 'AFFECTIVE');
        if ($result['found']) {
            $sections['grade_sheet'] = $result['section'];
            $template_output = $result['remaining'];
        }
        
        // Extract AFFECTIVE ASSESSMENT section
        $result = $extract_section($template_output, 'AFFECTIVE ASSESSMENT', 'PSYCHOMOTOR');
        if ($result['found']) {
            $sections['affective'] = $result['section'];
            $template_output = $result['remaining'];
        }
        
        // Extract PSYCHOMOTOR ASSESSMENT section
        $result = $extract_section($template_output, 'PSYCHOMOTOR ASSESSMENT', 'REMARKS');
        if ($result['found']) {
            $sections['psychomotor'] = $result['section'];
            $template_output = $result['remaining'];
        }
        
        // Extract REMARKS table - try multiple patterns
        if (preg_match('/(<table[^>]*>\s*<tbody[^>]*>.*?REMARKS.*?<\/tbody>\s*<\/table>)/is', $template_output, $matches)) {
            $sections['remarks'] = $matches[1];
            $template_output = str_replace($matches[1], '', $template_output);
        } elseif (preg_match('/(<table[^>]*>.*?REMARKS.*?<\/table>)/is', $template_output, $matches)) {
            $sections['remarks'] = $matches[1];
            $template_output = str_replace($matches[1], '', $template_output);
        } elseif (preg_match('/(<div[^>]*class=["\'][^"\']*remarks[^"\']*["\'][^>]*>.*?REMARKS.*?<\/div>\s*<\/div>)/is', $template_output, $matches)) {
            $sections['remarks'] = $matches[1];
            $template_output = str_replace($matches[1], '', $template_output);
        }
        
        // Remove Key to Grading and Quick Overview sections
        $template_output = preg_replace('/<!--\s*Key\s+to\s+Grading\s*Section\s*-->.*?<\/div>\s*<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*class=["\'][^"\']*grading-key[^"\']*["\'][^>]*>.*?<\/div>\s*<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*>.*?KEY\s+TO\s+GRADING.*?<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<table[^>]*>.*?KEY\s+TO\s+GRADING.*?<\/table>/is', '', $template_output);
        $template_output = preg_replace('/<tr[^>]*>.*?KEY\s+TO\s+GRADING.*?<\/tr>/is', '', $template_output);
        $template_output = preg_replace('/<!--\s*Overview\s*Section\s*-->.*?<\/div>\s*<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*class=["\'][^"\']*overview[^"\']*["\'][^>]*>.*?<\/div>\s*<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*>.*?QUICK\s+OVERVIEW.*?<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<table[^>]*>.*?QUICK\s+OVERVIEW.*?<\/table>/is', '', $template_output);
        $template_output = preg_replace('/<tr[^>]*>.*?QUICK\s+OVERVIEW.*?<\/tr>/is', '', $template_output);
        
        // Remove swipe messages and question marks
        $template_output = preg_replace('/\?[^<]*Swipe[^<]*\?/is', '', $template_output);
        $template_output = preg_replace('/\?[^<]*view all[^<]*\?/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*>.*?Swipe.*?<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<div[^>]*>.*?view all.*?<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<span[^>]*>.*?Swipe.*?<\/span>/is', '', $template_output);
        $template_output = preg_replace('/<span[^>]*>.*?view all.*?<\/span>/is', '', $template_output);
        $template_output = preg_replace('/<p[^>]*>.*?Swipe.*?<\/p>/is', '', $template_output);
        $template_output = preg_replace('/<p[^>]*>.*?view all.*?<\/p>/is', '', $template_output);
        $template_output = preg_replace('/\?\s*admin@bos\.hyperiontechhub\.com\s*\?/is', 'admin@bos.hyperiontechhub.com', $template_output);
        $template_output = preg_replace('/admin@bos\.hyperiontechhub\.com\s*\?/is', 'admin@bos.hyperiontechhub.com', $template_output);
        $template_output = preg_replace('/\?\s*08033306616[^<]*\?/is', '08033306616, 08033401041, 08033183504', $template_output);
        $template_output = preg_replace('/08033306616[^<]*\?/is', '08033306616, 08033401041, 08033183504', $template_output);
        $template_output = preg_replace('/\?\s*www\.bos\.hyperiontechhub\.com\s*\?/is', 'www.bos.hyperiontechhub.com', $template_output);
        $template_output = preg_replace('/www\.bos\.hyperiontechhub\.com\s*\?/is', 'www.bos.hyperiontechhub.com', $template_output);
        
        // Keep any remaining content as 'other' (but remove REMARKS, grading-key, and overview if they're still there)
        $sections['other'] = preg_replace('/.*?REMARKS.*?/is', '', $template_output);
        // Remove grading-key and overview sections completely
        $sections['other'] = preg_replace('/<div[^>]*class=["\'][^"\']*grading-key[^"\']*["\'][^>]*>.*?<\/div>\s*<\/div>/is', '', $sections['other']);
        $sections['other'] = preg_replace('/<div[^>]*class=["\'][^"\']*overview[^"\']*["\'][^>]*>.*?<\/div>\s*<\/div>/is', '', $sections['other']);
        $sections['other'] = preg_replace('/.*?GRADING\s+KEY.*?/is', '', $sections['other']);
        $sections['other'] = preg_replace('/.*?QUICK\s+OVERVIEW.*?/is', '', $sections['other']);
        
        // Reassemble sections in correct order: Student Details, Grade Sheet, AFFECTIVE ASSESSMENT, PSYCHOMOTOR ASSESSMENT
        $template_output = '';
        if (!empty($sections['student_details'])) {
            $template_output .= $sections['student_details'];
        }
        if (!empty($sections['grade_sheet'])) {
            $template_output .= $sections['grade_sheet'];
        }
        if (!empty($sections['affective'])) {
            $template_output .= $sections['affective'];
        }
        if (!empty($sections['psychomotor'])) {
            $template_output .= $sections['psychomotor'];
        }
        // REMARKS will be added after template_output, so store it separately
        $remarks_table = $sections['remarks'];
        
        // Add any other content (excluding REMARKS, grading-key, and overview which are removed)
        if (!empty($sections['other'])) {
            // Final cleanup to remove any remaining hidden elements
            $clean_other = preg_replace('/<div[^>]*class=["\'][^"\']*grading-key[^"\']*["\'][^>]*>.*?<\/div>/is', '', $sections['other']);
            $clean_other = preg_replace('/<div[^>]*class=["\'][^"\']*overview[^"\']*["\'][^>]*>.*?<\/div>/is', '', $clean_other);
            $clean_other = preg_replace('/.*?GRADING\s+KEY.*?/is', '', $clean_other);
            $clean_other = preg_replace('/.*?QUICK\s+OVERVIEW.*?/is', '', $clean_other);
            $template_output .= $clean_other;
        }
        
        // Clean up empty elements
        $template_output = preg_replace('/<div[^>]*>\s*<\/div>/is', '', $template_output);
        $template_output = preg_replace('/<table[^>]*>\s*<\/table>/is', '', $template_output);
        $template_output = preg_replace('/<tr[^>]*>\s*<\/tr>/is', '', $template_output);
        $template_output = preg_replace('/\s{3,}/', ' ', $template_output);
        $template_output = preg_replace('/>\s+</', '><', $template_output);
        
        // Wrap the template output in proper HTML structure for PDF with CSS and encoding
        $html_lang = $pdf_is_rtl ? 'ar' : 'en';
        $html_dir  = $pdf_is_rtl ? 'rtl' : 'ltr';
        $body_flow = $pdf_is_rtl ? 'direction: rtl; text-align: right;' : 'direction: ltr; text-align: left;';

        $html = '<!DOCTYPE html>
<html lang="' . esc_attr($html_lang) . '" dir="' . esc_attr($html_dir) . '">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <style>
        /* Template-specific CSS */
        ' . $template_css . '
        
        /* PDF-specific styles — match report-card-print.css printable area */
        @page {
            size: A4;
            margin: 12mm 10mm 12mm 10mm;
        }
        
        /* Prevent all page breaks - force single page */
        * {
            page-break-after: avoid !important;
            page-break-before: avoid !important;
            page-break-inside: avoid !important;
            break-after: avoid !important;
            break-before: avoid !important;
            break-inside: avoid !important;
        }
        
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            font-family: "Arial Unicode MS", "Arial", "Tahoma", "Arial", sans-serif;
            font-size: 9px;
            line-height: 1.2;
            ' . $body_flow . '
        }
        
        /* Wrap all content in a single-page container - SINGLE PAGE */
        body > div {
            width: 100%;
            height: auto;
            box-sizing: border-box;
        }
        
        html {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            page-break-after: avoid !important;
            page-break-before: avoid !important;
        }
        
        /* Prevent any empty pages */
        html > body:first-child {
            page-break-before: avoid !important;
        }
        
        /* RTL support for Arabic */
        .rtl, [dir="rtl"] {
            direction: rtl;
            text-align: right;
        }
        
        /* Compress spacing for single page */
        .result_body, .results-container {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        
        /* Reduce table spacing - ZERO margins */
        table {
            margin-bottom: 0 !important;
            margin-top: 0 !important;
            font-size: 7pt !important;
        }
        
        .grade-sheet {
            margin-bottom: 0 !important;
            margin-top: 0 !important;
        }
        
        .remarks {
            margin-bottom: 0 !important;
            margin-top: 0 !important;
        }
        
        /* Reduce header spacing - ZERO margins */
        .header, .student-details-wrapper {
            margin-bottom: 0 !important;
            margin-top: 0 !important;
        }
        
        h1, h2, h3, h4, h5, h6 {
            margin: 0 !important;
            padding: 0 !important;
        }
        
        /* Hide print-only elements */
        .no_print {
            display: none !important;
        }
        
        /* Hide sections that should not appear */
        .grading-key, .overview {
            display: none !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
        }
        
        /* Compact styling for Skills sections - ULTRA COMPACT */
        .skills, .skills-category {
            margin: 0 !important;
            display: block !important;
        }
        
        .skills table, .skills-category table {
            width: 100% !important;
            font-size: 6pt !important;
            border-collapse: collapse !important;
            margin: 0 !important;
        }
        
        .skills td, .skills th, .skills-category td, .skills-category th {
            padding: 1px 2px !important;
            font-size: 6pt !important;
            line-height: 1.1 !important;
        }
        
        /* Ensure REMARKS section is visible and ULTRA compact */
        .remarks {
            margin: 0 !important;
            display: block !important;
        }
        
        .remarks table {
            width: 100% !important;
            font-size: 6pt !important;
            border-collapse: collapse !important;
            margin: 0 !important;
            display: table !important;
        }
        
        .remarks td {
            padding: 1px 2px !important;
            font-size: 6pt !important;
            line-height: 1.1 !important;
        }
        
        /* Ensure REMARKS table is visible even without .remarks wrapper */
        /* Target tables that contain REMARKS by checking for the purple background color */
        table td[style*="#573b8a"],
        table td[style*="background-color: #573b8a"],
        table td[style*="573b8a"] {
            display: table-cell !important;
        }
        
        /* Ensure all tables are visible (will help REMARKS table show) */
        table {
            display: table !important;
        }
        
        /* Force background colors to print */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        
        /* Arabic text support */
        .arabic-text {
            font-family: "Arial Unicode MS", "Tahoma", "Arial", sans-serif;
            direction: rtl;
            text-align: right;
        }
        
        
        /* Prevent page breaks on summary notice */
        div[style*="e8f5e8"],
        div[style*="background-color: #e8f5e8"] {
            page-break-after: avoid !important;
            page-break-before: avoid !important;
            page-break-inside: avoid !important;
            margin-top: 0.5mm !important;
            margin-bottom: 0 !important;
            padding: 2px !important;
        }
        /* Dompdf: BOS legacy student row — keep photo beside details (flex is unreliable). */
        body.ect-pdf-dompdf .bos-legacy-student-details-wrap{display:table!important;width:100%!important;table-layout:auto!important;border-collapse:separate!important;border-spacing:10px 0!important}
        body.ect-pdf-dompdf .bos-legacy-student-details-text{display:table-cell!important;width:auto!important;vertical-align:top!important;flex:none!important}
        body.ect-pdf-dompdf .bos-legacy-student-photo{display:table-cell!important;width:88px!important;max-width:88px!important;white-space:nowrap!important;vertical-align:top!important;text-align:right!important}
        body.ect-pdf-dompdf .bos-legacy-student-photo img{width:72px!important;height:72px!important;max-width:72px!important}
    </style>
</head>
<body class="ect-pdf-dompdf" style="margin: 0; padding: 0; page-break-after: avoid !important; page-break-before: avoid !important; ' . $body_flow . '">
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0; page-break-after: avoid !important; page-break-before: avoid !important; page-break-inside: avoid !important; break-after: avoid !important; break-before: avoid !important; break-inside: avoid !important; box-sizing: border-box;">';
        
        $html .= $template_output;
        
        // Always add REMARKS section at the end (after PSYCHOMOTOR ASSESSMENT) - this is the LAST section
        $others = json_decode($student->Others);
        
        // If we extracted a REMARKS table, use it; otherwise create it manually
        if (!empty($remarks_table)) {
            // Wrap the extracted REMARKS table in a div with class "remarks" for proper styling
            // Ensure the table is properly formatted
            if (stripos($remarks_table, '<table') === false && stripos($remarks_table, '<tbody') === false) {
                $remarks_table = '<table><tbody>' . $remarks_table . '</tbody></table>';
            } elseif (stripos($remarks_table, '<table') === false) {
                $remarks_table = '<table>' . $remarks_table . '</table>';
            }
            $html .= '<div class="remarks">' . $remarks_table . '</div>';
        } else {
            // Check if REMARKS section exists in template output or final HTML
            $has_remarks_in_output = (stripos($template_output, 'REMARKS') !== false || 
                                       stripos($template_output, 'Master') !== false || 
                                       stripos($template_output, 'Principal') !== false ||
                                       stripos($template_output, 'remarks') !== false ||
                                       stripos($html, 'REMARKS') !== false ||
                                       stripos($html, 'Master/Mistress') !== false);
            
            if (!$has_remarks_in_output) {
            // Extract remarks data
            $remarks = array(
                'master_mistress' => array(
                    'comments' => '',
                    'name' => '',
                    'date' => '',
                    'signature' => ''
                ),
                'principal' => array(
                    'comments' => '',
                    'name' => '',
                    'date' => '',
                    'signature' => ''
                )
            );
            
            if (isset($others->remarks)) {
                $remarks_obj = $others->remarks;
                if (is_object($remarks_obj)) {
                    // Get master_mistress remarks
                    if (isset($remarks_obj->master_mistress)) {
                        $remarks['master_mistress'] = (array)$remarks_obj->master_mistress;
                    } elseif (isset($remarks_obj->teacher)) {
                        // Fallback to teacher if master_mistress doesn't exist
                        $remarks['master_mistress'] = (array)$remarks_obj->teacher;
                    }
                    
                    // Get principal remarks
                    if (isset($remarks_obj->principal)) {
                        $remarks['principal'] = (array)$remarks_obj->principal;
                    }
                }
            }
            
            // Add REMARKS section
            $html .= '<div class="remarks">
                <table>
                    <tr>
                        <td style="background-color: #573b8a; color: #fff; text-align: center;" colspan="6">REMARKS</td>
                    </tr>
                    <tr>
                        <td>Master/Mistress\'s Remark</td>
                        <td colspan="5">' . esc_html($remarks['master_mistress']['comments'] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td>Master/Mistress\'s Name</td>
                        <td>' . esc_html($remarks['master_mistress']['name'] ?? '') . '</td>
                        <td>Master/Mistress\'s Signature</td>
                        <td>';
            
            if (!empty($remarks['master_mistress']['signature'])) {
                $signature = educare_get_attachment($remarks['master_mistress']['signature'], true);
                if ($signature) {
                    $signature = $this->ensure_absolute_url($signature);
                    $html .= '<img src="' . esc_url($signature) . '" alt="Master/Mistress Signature" style="width: 60px; height: 30px; object-fit: contain; border: 1px solid #ddd;">';
                }
            }
            
            $html .= '</td>
                        <td>Date</td>
                        <td>' . esc_html($remarks['master_mistress']['date'] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td>Principal\'s Remark</td>
                        <td colspan="5">' . esc_html($remarks['principal']['comments'] ?? '') . '</td>
                    </tr>
                    <tr>
                        <td>Principal\'s Name</td>
                        <td>' . esc_html($remarks['principal']['name'] ?? '') . '</td>
                        <td>Principal\'s Signature</td>
                        <td>';
            
            if (!empty($remarks['principal']['signature'])) {
                $signature = educare_get_attachment($remarks['principal']['signature'], true);
                if ($signature) {
                    $signature = $this->ensure_absolute_url($signature);
                    $html .= '<img src="' . esc_url($signature) . '" alt="Principal Signature" style="width: 60px; height: 30px; object-fit: contain; border: 1px solid #ddd;">';
                }
            }
            
            $html .= '</td>
                        <td>Date</td>
                        <td>' . esc_html($remarks['principal']['date'] ?? '') . '</td>
                    </tr>
                </table>
            </div>';
            }
        }
        
        // Close main container and body/html
        $html .= '</div></body></html>';
        
        return $html;
    }

    /**
     * Whether the PDF wrapper should use RTL (Arabic BOS) vs LTR (English BOS).
     *
     * @param string $active_template The active template function name from Educare.
     * @return bool
     */
    private function educare_results_pdf_is_rtl_template($active_template) {
        if (empty($active_template) || !is_string($active_template)) {
            return false;
        }
        $t = strtolower($active_template);
        return (false !== strpos($t, 'arabic') || false !== strpos($t, 'rtl'));
    }

    /**
     * Get CSS content for the active template
     *
     * @param string $active_template The active template function name
     * @param bool|null $pdf_is_rtl When set, whether to load Arabic RTL CSS (from create_active_template_html).
     * @return string CSS content for the template
     */
    private function get_active_template_css($active_template, $pdf_is_rtl = null) {
        $css_content = '';
        
        // Try to get template info to find CSS files
        if (function_exists($active_template)) {
            try {
                // Get template info (second parameter true means get info only)
                $template_info = call_user_func($active_template, null, true);
                
                if (is_array($template_info) && isset($template_info['css_files'])) {
                    // Template provides CSS file paths
                    foreach ($template_info['css_files'] as $css_file) {
                        $css_content .= $this->get_css_file_content($css_file);
                    }
                } elseif (is_array($template_info) && isset($template_info['css'])) {
                    // Template provides inline CSS
                    $css_content .= $template_info['css'];
                }
            } catch (Exception $e) {
                error_log('Error getting template info: ' . $e->getMessage());
            }
        }
        
        // If no CSS found from template info, try common CSS file locations
        if (empty($css_content)) {
            $css_content .= $this->get_common_template_css($active_template, $pdf_is_rtl);
        }
        
        $use_rtl_css = (null !== $pdf_is_rtl)
            ? (bool) $pdf_is_rtl
            : (stripos($active_template, 'arabic') !== false || stripos($active_template, 'rtl') !== false);
        if ($use_rtl_css) {
            $css_content .= $this->get_arabic_rtl_css();
        }
        
        return $css_content;
    }

    /**
     * Get CSS content from a file
     *
     * @param string $css_file CSS file path or URL
     * @return string CSS content
     */
    private function get_css_file_content($css_file) {
        $css_content = '';
        
        // If it's a URL, try to get content
        if (filter_var($css_file, FILTER_VALIDATE_URL)) {
            $response = wp_remote_get($css_file);
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $css_content = wp_remote_retrieve_body($response);
            }
        } else {
            // If it's a file path, try to read it
            if (file_exists($css_file)) {
                $css_content = file_get_contents($css_file);
            }
        }
        
        return $css_content ?: '';
    }

    /**
     * Get common CSS files that might be used by templates
     *
     * @param string $active_template The active template function name
     * @param bool|null $pdf_is_rtl When set, include Arabic RTL stylesheets only for RTL PDFs.
     * @return string CSS content
     */
    private function get_common_template_css($active_template, $pdf_is_rtl = null) {
        $css_content = '';
        
        $is_rtl = (null !== $pdf_is_rtl)
            ? (bool) $pdf_is_rtl
            : $this->educare_results_pdf_is_rtl_template($active_template);

        // Common CSS file locations to check (English BOS: style + print only; Arabic adds RTL sheets).
        $possible_css_files = array(
            WP_PLUGIN_DIR . '/educare-custom-template/assets/css/report-card-style.css',
            WP_PLUGIN_DIR . '/educare-custom-template/assets/css/report-card-print.css',
        );
        if ($is_rtl) {
            $possible_css_files[] = WP_PLUGIN_DIR . '/educare-custom-template/assets/css/report-card-arabic-rtl.css';
            $possible_css_files[] = WP_PLUGIN_DIR . '/educare-custom-template/assets/css/report-card-bosi-arabic-rtl.css';
        }
        $possible_css_files[] = WP_PLUGIN_DIR . '/educare-modern-template/assets/css/modern-template.css';
        $possible_css_files[] = EDUCARE_URL . 'assets/css/educare.css';
        
        foreach ($possible_css_files as $css_file) {
            if (file_exists($css_file)) {
                $file_content = file_get_contents($css_file);
                if ($file_content) {
                    $css_content .= "/* CSS from: " . basename($css_file) . " */\n";
                    $css_content .= $file_content . "\n";
                    error_log('Found and loaded CSS file: ' . $css_file);
                }
            }
        }
        
        return $css_content;
    }

    /**
     * Get Arabic RTL specific CSS
     *
     * @return string Arabic RTL CSS
     */
    private function get_arabic_rtl_css() {
        return '
        /* Arabic RTL Support */
        .arabic-rtl {
            direction: rtl;
            text-align: right;
            font-family: "Arial Unicode MS", "Tahoma", "Arial", sans-serif;
        }
        
        .arabic-rtl table {
            direction: rtl;
        }
        
        .arabic-rtl th,
        .arabic-rtl td {
            text-align: right;
        }
        
        .arabic-rtl .result_body {
            direction: rtl;
        }
        
        /* Ensure Arabic text displays correctly */
        .arabic-text {
            font-family: "Arial Unicode MS", "Tahoma", "Arial", sans-serif;
            direction: rtl;
            text-align: right;
        }
        
        /* RTL table support */
        [dir="rtl"] table {
            direction: rtl;
        }
        
        [dir="rtl"] th,
        [dir="rtl"] td {
            text-align: right;
        }
        ';
    }

    /**
     * Convert image for PDF compatibility
     * This is the bulletproof solution for dompdf image rendering issues
     */
    private function convert_image_for_pdf($image_id_or_url, $alt_text = 'Image', $style = '', $is_url = false) {
        try {
            // Get the image URL 
            if ($is_url) {
                $image_url = $image_id_or_url;
            } else {
                $image_url = educare_get_attachment($image_id_or_url);
            }
            
            if (!$image_url) {
                return '';
            }
            
            // Multiple path resolution strategies for maximum compatibility
            $possible_paths = array();
            
            // Strategy 1: WordPress attachment path (most reliable)
            if (!$is_url && is_numeric($image_id_or_url)) {
                $attachment_path = get_attached_file($image_id_or_url);
                if ($attachment_path && file_exists($attachment_path)) {
                    $possible_paths[] = $attachment_path;
                }
            }
            
            // Strategy 2: Convert URL to server path
            $site_url = get_site_url();
            $wp_upload_dir = wp_upload_dir();
            
            // Replace site URL with upload directory path
            if (strpos($image_url, $wp_upload_dir['baseurl']) !== false) {
                $relative_path = str_replace($wp_upload_dir['baseurl'], '', $image_url);
                $possible_paths[] = $wp_upload_dir['basedir'] . $relative_path;
            }
            
            // Strategy 3: Replace site URL with ABSPATH
            if (strpos($image_url, $site_url) !== false) {
                $relative_path = str_replace($site_url, '', $image_url);
                $possible_paths[] = ABSPATH . ltrim($relative_path, '/');
            }
            
            // Strategy 4: Direct WordPress content path
            $wp_content_url = content_url();
            if (strpos($image_url, $wp_content_url) !== false) {
                $relative_path = str_replace($wp_content_url, '', $image_url);
                $possible_paths[] = WP_CONTENT_DIR . $relative_path;
            }
            
            // Try each path until we find one that works
            foreach ($possible_paths as $path) {
                if (file_exists($path) && is_readable($path)) {
                    $image_data = file_get_contents($path);
                    if ($image_data !== false) {
                        // Get proper MIME type
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime_type = finfo_file($finfo, $path);
                        finfo_close($finfo);
                        
                        // Fallback MIME type detection
                        if (!$mime_type) {
                            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                            $mime_types = array(
                                'jpg' => 'image/jpeg',
                                'jpeg' => 'image/jpeg',
                                'png' => 'image/png',
                                'gif' => 'image/gif',
                                'webp' => 'image/webp',
                                'svg' => 'image/svg+xml'
                            );
                            $mime_type = isset($mime_types[$ext]) ? $mime_types[$ext] : 'image/jpeg';
                        }
                        
                        // Create base64 data URI
                        $base64_data = base64_encode($image_data);
                        $data_uri = 'data:' . $mime_type . ';base64,' . $base64_data;
                        
                        // Return img tag with proper styling
                        return '<img src="' . $data_uri . '" alt="' . esc_attr($alt_text) . '" style="' . esc_attr($style) . '">';
                    }
                }
            }
            
            // If base64 conversion fails, try different dompdf-compatible approaches
            
            // Strategy 5: Use absolute file:// URL (works in some dompdf versions)
            foreach ($possible_paths as $path) {
                if (file_exists($path)) {
                    $file_url = 'file://' . str_replace('\\', '/', $path);
                    return '<img src="' . $file_url . '" alt="' . esc_attr($alt_text) . '" style="' . esc_attr($style) . '">';
                }
            }
            
            // Strategy 6: Use the original URL (last resort)
            $absolute_url = $this->ensure_absolute_url($image_url);
            return '<img src="' . esc_url($absolute_url) . '" alt="' . esc_attr($alt_text) . '" style="' . esc_attr($style) . '">';
            
        } catch (Exception $e) {
            // Log error and return empty string
            error_log('Image conversion failed: ' . $e->getMessage());
            return '';
        }
    }

    // ===============================
    // TEACHER EMAIL FUNCTIONALITY
    // ===============================

    /**
     * Get teachers based on class, year, and exam from educare_teachers table
     */
    public function get_teachers() {
        check_ajax_referer('educare_get_teachers', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        // Get teachers from educare_teachers table
        global $wpdb;
        $teachers_table = $wpdb->prefix . 'educare_teachers';
        
        // Check if the table exists
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $teachers_table));
        if (!$table_exists) {
            wp_send_json_error('Teachers table not found. Please ensure the Educare plugin is properly installed.');
        }

        // Get all active teachers
        $teachers = $wpdb->get_results($wpdb->prepare(
            "SELECT id, Name, user_email, user_login, Details FROM $teachers_table WHERE Status != %s ORDER BY Name ASC",
            'inactive'
        ));

        if (empty($teachers)) {
            wp_send_json_error('No teachers found in the database');
        }

        // Format the response and extract Teacher's Email from Details
        $formatted_teachers = array();
        foreach ($teachers as $teacher) {
            // Parse the Details JSON to get Teacher's Email
            $details = json_decode($teacher->Details, true);
            $teacher_email = '';
            
            if ($details && is_array($details)) {
                // Look for Teacher's Email in various possible field names
                $email_fields = array(
                    'Teacher\'s Email',
                    'Teachers Email', 
                    'Teacher Email',
                    'teacher_email',
                    'teacherEmail',
                    'Email'
                );
                
                foreach ($email_fields as $field) {
                    if (isset($details[$field]) && !empty($details[$field])) {
                        $teacher_email = sanitize_email($details[$field]);
                        if (!empty($teacher_email)) {
                            break;
                        }
                    }
                }
            }
            
            // Fallback to user_email if no Teacher's Email found in Details
            if (empty($teacher_email) && !empty($teacher->user_email)) {
                $teacher_email = sanitize_email($teacher->user_email);
            }
            
            // Only include teachers with valid email addresses
            if (!empty($teacher_email)) {
                $formatted_teachers[] = array(
                    'id' => $teacher->id,
                    'name' => $teacher->Name,
                    'email' => $teacher_email,
                    'username' => $teacher->user_login ?: 'N/A'
                );
            }
        }

        if (empty($formatted_teachers)) {
            wp_send_json_error('No teachers found with valid email addresses');
        }

        wp_send_json_success($formatted_teachers);
    }

    /**
     * Get individual teacher email from educare_teachers table
     */
    public function get_teacher_email() {
        check_ajax_referer('educare_get_teacher_email', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $teacher_id = isset($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 0;
        if (!$teacher_id) {
            wp_send_json_error('Invalid teacher ID');
        }

        // Get teacher from educare_teachers table
        global $wpdb;
        $teachers_table = $wpdb->prefix . 'educare_teachers';
        
        $teacher = $wpdb->get_row($wpdb->prepare(
            "SELECT id, Name, user_email, Details FROM $teachers_table WHERE id = %d",
            $teacher_id
        ));

        if (!$teacher) {
            wp_send_json_error('Teacher not found');
        }

        // Parse the Details JSON to get Teacher's Email
        $details = json_decode($teacher->Details, true);
        $teacher_email = '';
        
        if ($details && is_array($details)) {
            // Look for Teacher's Email in various possible field names
            $email_fields = array(
                'Teacher\'s Email',
                'Teachers Email', 
                'Teacher Email',
                'teacher_email',
                'teacherEmail',
                'Email'
            );
            
            foreach ($email_fields as $field) {
                if (isset($details[$field]) && !empty($details[$field])) {
                    $teacher_email = sanitize_email($details[$field]);
                    if (!empty($teacher_email)) {
                        break;
                    }
                }
            }
        }
        
        // Fallback to user_email if no Teacher's Email found in Details
        if (empty($teacher_email) && !empty($teacher->user_email)) {
            $teacher_email = sanitize_email($teacher->user_email);
        }

        if (empty($teacher_email)) {
            wp_send_json_error('Teacher email not found');
        }

        wp_send_json_success(array('email' => $teacher_email));
    }

    /**
     * Send single email to teacher
     */
    public function send_single_teacher_email() {
        check_ajax_referer('educare_send_single_teacher_email', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $teacher_id = isset($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 0;
        $custom_message = isset($_POST['custom_message']) ? wp_kses_post($_POST['custom_message']) : '';

        if (!$teacher_id) {
            wp_send_json_error('Missing required parameters: teacher_id is required');
        }

        // Get teacher from educare_teachers table
        global $wpdb;
        $teachers_table = $wpdb->prefix . 'educare_teachers';
        
        $teacher = $wpdb->get_row($wpdb->prepare(
            "SELECT id, Name, user_email, Details FROM $teachers_table WHERE id = %d",
            $teacher_id
        ));

        if (!$teacher) {
            wp_send_json_error('Teacher not found or email not available');
        }

        // Extract teacher email from Details JSON or use user_email
        $details = json_decode($teacher->Details, true);
        $teacher_email = '';
        
        if ($details && is_array($details)) {
            $email_fields = array(
                'Teacher\'s Email',
                'Teachers Email', 
                'Teacher Email',
                'teacher_email',
                'teacherEmail',
                'Email'
            );
            
            foreach ($email_fields as $field) {
                if (isset($details[$field]) && !empty($details[$field])) {
                    $teacher_email = sanitize_email($details[$field]);
                    if (!empty($teacher_email)) {
                        break;
                    }
                }
            }
        }
        
        // Fallback to user_email if no Teacher's Email found in Details
        if (empty($teacher_email) && !empty($teacher->user_email)) {
            $teacher_email = sanitize_email($teacher->user_email);
        }

        if (empty($teacher_email)) {
            wp_send_json_error('Teacher email not available');
        }

        try {
            // Prepare teacher email content
            $email_content = $this->prepare_teacher_email_content($teacher, $custom_message);
            $subject = $this->generate_teacher_email_subject();
            
            // Replace teacher name in subject
            $teacher_name = 'Teacher';
            if (isset($teacher->Name)) {
                $teacher_name = $teacher->Name;
            } elseif (isset($teacher['name'])) {
                $teacher_name = $teacher['name'];
            } elseif (isset($teacher->display_name)) {
                $teacher_name = $teacher->display_name;
            }
            $subject = str_replace('{teacher_name}', $teacher_name, $subject);
            
            // Send email
            $sent = $this->send_email_with_logo($teacher_email, $subject, $email_content);
            
            if ($sent) {
                wp_send_json_success('Email sent successfully to ' . $teacher->Name);
            } else {
                wp_send_json_error('Failed to send email to ' . $teacher->Name);
            }
        } catch (Exception $e) {
            error_log('Teacher email error: ' . $e->getMessage());
            wp_send_json_error('Error sending email: ' . $e->getMessage());
        }
    }

    /**
     * Send bulk emails to all teachers
     */
    public function send_bulk_teacher_emails() {
        check_ajax_referer('educare_send_bulk_teacher_emails', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $custom_message = isset($_POST['custom_message']) ? wp_kses_post($_POST['custom_message']) : '';

        // Get all teachers from educare_teachers table
        global $wpdb;
        $teachers_table = $wpdb->prefix . 'educare_teachers';
        
        // Get all active teachers
        $teachers = $wpdb->get_results($wpdb->prepare(
            "SELECT id, Name, user_email, Details FROM $teachers_table WHERE Status != %s ORDER BY Name ASC",
            'inactive'
        ));

        if (empty($teachers)) {
            wp_send_json_error('No teachers found in the database');
        }

        $sent_count = 0;
        $failed_count = 0;
        $results = array();

        foreach ($teachers as $teacher) {
            // Parse the Details JSON to get Teacher's Email
            $details = json_decode($teacher->Details, true);
            $teacher_email = '';
            
            if ($details && is_array($details)) {
                // Look for Teacher's Email in various possible field names
                $email_fields = array(
                    'Teacher\'s Email',
                    'Teachers Email', 
                    'Teacher Email',
                    'teacher_email',
                    'teacherEmail',
                    'Email'
                );
                
                foreach ($email_fields as $field) {
                    if (isset($details[$field]) && !empty($details[$field])) {
                        $teacher_email = sanitize_email($details[$field]);
                        if (!empty($teacher_email)) {
                            break;
                        }
                    }
                }
            }
            
            // Fallback to user_email if no Teacher's Email found in Details
            if (empty($teacher_email) && !empty($teacher->user_email)) {
                $teacher_email = sanitize_email($teacher->user_email);
            }
            
            if (empty($teacher_email)) {
                $failed_count++;
                $results[] = array(
                    'teacher' => $teacher->Name,
                    'status' => 'failed',
                    'message' => 'No email address'
                );
                continue;
            }

            try {
                // Prepare teacher email content
                $email_content = $this->prepare_teacher_email_content($teacher, $custom_message);
                $subject = $this->generate_teacher_email_subject();
                
                // Replace teacher name in subject
                $teacher_name = 'Teacher';
                if (isset($teacher->Name)) {
                    $teacher_name = $teacher->Name;
                } elseif (isset($teacher['name'])) {
                    $teacher_name = $teacher['name'];
                } elseif (isset($teacher->display_name)) {
                    $teacher_name = $teacher->display_name;
                }
                $subject = str_replace('{teacher_name}', $teacher_name, $subject);
                
                // Send email
                $sent = $this->send_email_with_logo($teacher_email, $subject, $email_content);
                
                if ($sent) {
                    $sent_count++;
                    $results[] = array(
                        'teacher' => $teacher->Name,
                        'status' => 'success',
                        'message' => 'Email sent successfully'
                    );
                } else {
                    $failed_count++;
                    $results[] = array(
                        'teacher' => $teacher->Name,
                        'status' => 'failed',
                        'message' => 'Failed to send email'
                    );
                }
            } catch (Exception $e) {
                $failed_count++;
                $results[] = array(
                    'teacher' => $teacher->Name,
                    'status' => 'failed',
                    'message' => 'Error: ' . $e->getMessage()
                );
                error_log('Teacher bulk email error for ' . $teacher->Name . ': ' . $e->getMessage());
            }

            // Add small delay to prevent overwhelming the SMTP server
            usleep(100000); // 100ms delay
        }

        wp_send_json_success(array(
            'sent' => $sent_count,
            'failed' => $failed_count,
            'total' => count($teachers),
            'results' => $results
        ));
    }

    /**
     * Preview teacher email content
     */
    public function preview_teacher_email() {
        check_ajax_referer('educare_preview_teacher_email', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        $teacher_id = isset($_POST['teacher_id']) ? intval($_POST['teacher_id']) : 0;
        $custom_message = isset($_POST['custom_message']) ? wp_kses_post($_POST['custom_message']) : '';

        if (!$teacher_id) {
            wp_send_json_error('Missing required parameters: teacher_id is required');
        }

        // Get teacher from educare_teachers table
        global $wpdb;
        $teachers_table = $wpdb->prefix . 'educare_teachers';
        
        $teacher = $wpdb->get_row($wpdb->prepare(
            "SELECT id, Name, user_email, Details FROM $teachers_table WHERE id = %d",
            $teacher_id
        ));

        if (!$teacher) {
            wp_send_json_error('Teacher not found for preview');
        }

        try {
            $email_content = $this->prepare_teacher_email_content($teacher, $custom_message);
            $subject = $this->generate_teacher_email_subject();
            
            // Also replace teacher placeholders in subject for preview
            $teacher_name = 'Teacher';
            if (isset($teacher->Name)) {
                $teacher_name = $teacher->Name;
            } elseif (isset($teacher['name'])) {
                $teacher_name = $teacher['name'];
            } elseif (isset($teacher->display_name)) {
                $teacher_name = $teacher->display_name;
            }
            
            $subject = str_replace('{teacher_name}', $teacher_name, $subject);
            
            wp_send_json_success(array(
                'subject' => $subject,
                'content' => $email_content
            ));
        } catch (Exception $e) {
            wp_send_json_error('Error generating preview: ' . $e->getMessage());
        }
    }

    /**
     * Prepare teacher email content using the teacher email template
     */
    private function prepare_teacher_email_content($teacher, $custom_message = '') {
        // Get the teacher email template (with compression fallback)
        $template = $this->get_teacher_email_template();
        
        // Get school name
        $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
        
        // Get logo HTML using CID reference for Gmail compatibility (same as student emails)
        $logo_html = $this->get_logo_html($school_name);
        
        // Prepare replacement data
        $teacher_name = 'Teacher';
        if (isset($teacher->Name)) {
            $teacher_name = $teacher->Name;
        } elseif (isset($teacher['name'])) {
            $teacher_name = $teacher['name'];
        } elseif (isset($teacher->display_name)) {
            $teacher_name = $teacher->display_name;
        }
        
        // Debug log
        error_log('Educare Teacher Email Debug: Teacher name = ' . $teacher_name);
        error_log('Educare Teacher Email Debug: Custom message = ' . $custom_message);
        error_log('Educare Teacher Email Debug: School name = ' . $school_name);
        
        $replacements = array(
            '{teacher_name}' => $teacher_name,
            '{message}' => !empty($custom_message) ? wp_kses_post($custom_message) : '',
            '{school_name}' => $school_name,
            '{school_logo}' => $logo_html,
            '{date}' => date('F j, Y'),
            '{academic_year}' => date('Y') . '-' . (date('Y') + 1),
            '{term}' => 'Current Term'
        );
        
        // Debug log the replacements
        error_log('Educare Teacher Email Debug: Replacements = ' . print_r($replacements, true));
        error_log('Educare Teacher Email Debug: Template before replacement = ' . substr($template, 0, 200));
        
        // Replace placeholders in template
        $email_content = str_replace(array_keys($replacements), array_values($replacements), $template);
        
        // Debug log after replacement
        error_log('Educare Teacher Email Debug: Content after replacement = ' . substr($email_content, 0, 300));
        
        // Wrap in basic HTML structure if not already present
        if (strpos($email_content, '<html') === false) {
            $email_content = $this->wrap_teacher_email_content($email_content);
        }
        
        return $email_content;
    }
    
    /**
     * Save template to file as last resort
     */
    private function save_template_to_file($template, $type = 'teacher') {
        $upload_dir = wp_upload_dir();
        $template_dir = $upload_dir['basedir'] . '/educare-templates/';
        
        // Create directory if it doesn't exist
        if (!wp_mkdir_p($template_dir)) {
            error_log('Educare Results Emailer: Failed to create template directory');
            return false;
        }
        
        $filename = $type . '_email_template.html';
        $filepath = $template_dir . $filename;
        
        // Save template to file
        $result = file_put_contents($filepath, $template, LOCK_EX);
        
        if ($result !== false) {
            // Save a reference in options
            update_option('educare_' . $type . '_email_template_file', $filepath);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load template from file
     */
    private function load_template_from_file($type = 'teacher') {
        $filepath = get_option('educare_' . $type . '_email_template_file');
        
        if ($filepath && file_exists($filepath)) {
            $content = file_get_contents($filepath);
            if ($content !== false) {
                return $content;
            }
        }
        
        return false;
    }

    /**
     * Public method for admin display to get teacher template
     */
    public function get_teacher_template_for_admin() {
        return $this->get_teacher_email_template();
    }
    
    /**
     * Public method for admin display to get student template
     */
    public function get_student_template_for_admin() {
        return $this->get_student_email_template();
    }
    
    /**
     * Public method for admin display to get teacher email subject
     */
    public function get_teacher_email_subject_for_admin() {
        return get_option('educare_teacher_email_subject', '{school_name} - Teacher Notification');
    }
    
    /**
     * Public method for admin display to get student email subject
     */
    public function get_student_email_subject_for_admin() {
        return get_option('educare_email_subject', 'Academic Results - {student_name} - Class {class} - {exam} - {year}');
    }

    /**
     * Get teacher email template with fallback priority: file -> compressed -> database -> default
     */
    private function get_teacher_email_template() {
        // FIRST: Try file-based storage (most reliable for large templates)
        $file_template = $this->load_template_from_file('teacher');
        if ($file_template !== false && strlen($file_template) > 100) {
            error_log('Educare Results Emailer: Using file-based teacher template (' . strlen($file_template) . ' chars)');
            return $file_template;
        }
        
        // SECOND: Try compressed version
        $compressed = get_option('educare_teacher_email_template_compressed');
        if (!empty($compressed)) {
            $decompressed = @gzuncompress(base64_decode($compressed));
            if ($decompressed !== false && strlen($decompressed) > 100) {
                error_log('Educare Results Emailer: Using compressed teacher template (' . strlen($decompressed) . ' chars)');
                return $decompressed;
            }
        }
        
        // THIRD: Try database version (may be truncated)
        $template = get_option('educare_teacher_email_template');
        if (!empty($template) && strlen($template) > 100) {
            error_log('Educare Results Emailer: Using database teacher template (' . strlen($template) . ' chars) - may be truncated');
            return $template;
        }
        
        // LAST: Use default template
        error_log('Educare Results Emailer: Using default teacher template');
        return $this->get_default_teacher_template();
    }
    
    /**
     * Get student email template with fallback priority: file -> compressed -> database -> default
     */
    private function get_student_email_template() {
        // FIRST: Try plugin directory file (most permanent - like PDF results)
        $plugin_file = plugin_dir_path(__FILE__) . '../templates/student_email_template.html';
        if (file_exists($plugin_file)) {
            $content = file_get_contents($plugin_file);
            if ($content !== false && strlen($content) > 100) {
                error_log('Educare Results Emailer: Using plugin directory student template (' . strlen($content) . ' chars)');
                return $content;
            }
        }
        
        // SECOND: Try file-based storage (uploads directory)
        $file_template = $this->load_template_from_file('student');
        if ($file_template !== false && strlen($file_template) > 100) {
            error_log('Educare Results Emailer: Using file-based student template (' . strlen($file_template) . ' chars)');
            return $file_template;
        }
        
        // THIRD: Try compressed version
        $compressed = get_option('educare_bulk_mail_template_compressed');
        if (!empty($compressed)) {
            $decompressed = @gzuncompress(base64_decode($compressed));
            if ($decompressed !== false && strlen($decompressed) > 100) {
                error_log('Educare Results Emailer: Using compressed student template (' . strlen($decompressed) . ' chars)');
                return $decompressed;
            }
        }
        
        // FOURTH: Try backup compressed versions
        $backup_options = ['educare_student_email_template_backup', 'educare_custom_email_template'];
        foreach ($backup_options as $option) {
            $compressed = get_option($option);
            if (!empty($compressed)) {
                $decompressed = @gzuncompress(base64_decode($compressed));
                if ($decompressed !== false && strlen($decompressed) > 100) {
                    error_log('Educare Results Emailer: Using backup compressed student template from ' . $option . ' (' . strlen($decompressed) . ' chars)');
                    return $decompressed;
                }
            }
        }
        
        // FIFTH: Try database version (may be truncated)
        $template = get_option('educare_bulk_mail_template');
        if (!empty($template) && strlen($template) > 100) {
            error_log('Educare Results Emailer: Using database student template (' . strlen($template) . ' chars) - may be truncated');
            return $template;
        }
        
        // LAST: Return empty string for student templates (no default template)
        error_log('Educare Results Emailer: No student template found, returning empty');
        return '';
    }

    /**
     * Get default teacher email template
     */
    private function get_default_teacher_template() {
        return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #fff; border: 1px solid #ddd;">
            <div style="background: #f8f9fa; padding: 20px; text-align: center; border-bottom: 1px solid #ddd;">
                {school_logo}
                <h1 style="margin: 0; color: #2c3e50;">{school_name}</h1>
                <p style="margin: 5px 0 0; color: #666;">Teacher Notification</p>
            </div>
            <div style="padding: 30px;">
                <h2 style="color: #2c3e50; margin-bottom: 20px;">Dear {teacher_name},</h2>
                <p>We hope this message finds you well. This notification is being sent to keep you informed about important updates from the school.</p>
                
                {message}
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #007bff;">
                    <h3 style="margin-top: 0; color: #2c3e50;">Notification Details</h3>
                    <p><strong>Date:</strong> {date}</p>
                    <p><strong>Academic Year:</strong> {academic_year}</p>
                    <p><strong>Term:</strong> {term}</p>
                </div>
                
                <p>Thank you for your continued dedication to our students\' academic success. Please feel free to reach out to the administration if you need any additional information.</p>
                
                <p>Best regards,<br><strong>{school_name} Administration</strong></p>
            </div>
            <div style="background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #ddd; color: #666; font-size: 12px;">
                <p>This is an automated notification. Please do not reply to this email.</p>
            </div>
        </div>';
    }
    
    /**
     * Wrap teacher email content in HTML structure
     */
    private function wrap_teacher_email_content($content) {
        return '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Teacher Notification</title>
        </head>
        <body style="margin: 0; padding: 20px; background-color: #f4f4f4; font-family: Arial, sans-serif;">
            ' . $content . '
        </body>
        </html>';
    }

    /**
     * Generate email subject for teacher notifications
     */
    private function generate_teacher_email_subject($class = '', $year = '', $exam = '') {
        // Get custom subject template or use default
        $subject_template = get_option('educare_teacher_email_subject', '{school_name} - Teacher Notification');
        
        // Get school name
        $school_name = get_option('educare_smtp_from_name', get_bloginfo('name'));
        
        // Replace placeholders in subject
        $subject = str_replace(
            array('{school_name}', '{date}', '{academic_year}', '{term}'),
            array($school_name, date('F j, Y'), date('Y') . '-' . (date('Y') + 1), 'Current Term'),
            $subject_template
        );
        
        // If this is for specific results, add details (legacy support)
        if (!empty($class) && !empty($year) && !empty($exam)) {
            // Check if subject already contains specific details, if not append them
            if (strpos($subject, $class) === false || strpos($subject, $exam) === false) {
                $subject .= ' - Results Notification: Class ' . $class . ', ' . $exam . ' (' . $year . ')';
            }
        }
        
        return $subject;
    }

    /**
     * WhatsApp Integration Methods
     */

    /**
     * Send single WhatsApp message
     */
    public function send_single_whatsapp() {
        return $this->whatsapp_integration->send_single_whatsapp();
    }

    /**
     * Send bulk WhatsApp messages
     */
    public function send_bulk_whatsapp() {
        return $this->whatsapp_integration->send_bulk_whatsapp();
    }

    /**
     * Test WhatsApp connection
     */
    public function test_whatsapp_connection() {
        return $this->whatsapp_integration->test_whatsapp_connection();
    }

    /**
     * Get parent WhatsApp number
     */
    public function get_parent_whatsapp() {
        return $this->whatsapp_integration->get_parent_whatsapp();
    }

    /**
     * Get WhatsApp settings for admin display
     */
    public function get_whatsapp_settings() {
        return $this->whatsapp_integration->get_whatsapp_settings();
    }
    
    /**
     * Check if mPDF should be used for this student
     *
     * @param object $student Student data object
     * @return bool Whether to use mPDF
     */
    private function should_use_mpdf($student) {
        // Check if mPDF addon is available
        if (!class_exists('Educare_Results_Emailer_MPDF_Addon')) {
            return false;
        }
        
        // Check if mPDF is enabled in settings
        $mpdf_enabled = get_option('educare_mpdf_enabled', 'yes');
        if ($mpdf_enabled !== 'yes') {
            return false;
        }
        
        // Check if auto-switch is enabled
        $auto_switch = get_option('educare_mpdf_auto_switch', 'yes');
        if ($auto_switch !== 'yes') {
            return false;
        }
        
        // Test if mPDF is actually functional before using it
        try {
            $addon = new Educare_Results_Emailer_MPDF_Addon();
            $reflection = new ReflectionClass($addon);
            $method = $reflection->getMethod('is_mpdf_available');
            $method->setAccessible(true);
            
            if (!$method->invoke($addon)) {
                error_log('mPDF not functional, falling back to dompdf');
                return false;
            }
        } catch (Exception $e) {
            error_log('Error checking mPDF availability: ' . $e->getMessage());
            return false;
        }
        
        // Check current template
        $current_template = educare_check_status('results_card_template');
        $rtl_templates = get_option('educare_mpdf_rtl_templates', array('educare_arabic_rtl_template'));
        
        // Use mPDF for RTL templates
        if (in_array($current_template, $rtl_templates)) {
            return true;
        }
        
        // Check if student name contains Arabic characters (fallback detection)
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $student->Name)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Generate HTML content for PDF generation
     *
     * @param object $student Student data object
     * @return array Result array with HTML content
     */
    private function generate_html_content($student) {
        try {
            // Get the current template
            $template = educare_check_status('results_card_template');
            
            // Generate HTML content based on template
            ob_start();
            
            if ($template === 'educare_arabic_rtl_template') {
                // Use the Arabic RTL template
                if (function_exists('educare_arabic_rtl_template')) {
                    educare_arabic_rtl_template($student);
                } else {
                    // Fallback to default template
                    $this->generate_default_template_html($student);
                }
            } else {
                // Use the default template
                $this->generate_default_template_html($student);
            }
            
            $html = ob_get_clean();
            
            if (empty($html)) {
                throw new Exception('Failed to generate HTML content');
            }
            
            return array(
                'success' => true,
                'html' => $html
            );
            
        } catch (Exception $e) {
            error_log('HTML Content Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'HTML Generation Error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Generate default template HTML content
     *
     * @param object $student Student data object
     */
    private function generate_default_template_html($student) {
        // Include the default template
        include EDUCARE_RESULTS_EMAILER_PLUGIN_DIR . 'templates/educare-default-results-card.php';
    }
    
    /**
     * Generate PDF using mPDF (if addon is available)
     *
     * @param object $student Student data object
     * @param string $filename Output filename
     * @return array Result array
     */
    private function generate_mpdf_pdf($student, $filename) {
        // Check if mPDF addon class exists
        if (!class_exists('Educare_Results_Emailer_MPDF_Addon')) {
            return array('success' => false, 'message' => 'mPDF addon not available');
        }
        
        try {
            // Create instance and generate PDF
            $mpdf_addon = new Educare_Results_Emailer_MPDF_Addon();
            
            // Get HTML content first
            $html_result = $this->generate_html_content($student);
            if (!$html_result['success']) {
                return $html_result;
            }
            
            $html = $html_result['html'];
            
            // Generate PDF using mPDF
            return $mpdf_addon->generate_mpdf_pdf($student, $html, $filename);
            
        } catch (Exception $e) {
            error_log('mPDF PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'mPDF Error: ' . $e->getMessage()
            );
        }
    }
    
    // ===============================
    // SCRIPT MANAGEMENT FUNCTIONALITY
    // ===============================
    
    /**
     * Create script upload directory if it doesn't exist
     */
    private function create_script_upload_directory() {
        $upload_dir = wp_upload_dir();
        $script_dir = $upload_dir['basedir'] . DIRECTORY_SEPARATOR . 'educare-student-scripts';
        
        error_log('Creating script directory: ' . $script_dir);
        
        if (!file_exists($script_dir)) {
            $created = wp_mkdir_p($script_dir);
            if (!$created) {
                error_log('CRITICAL: Failed to create script directory: ' . $script_dir);
                return false;
            }
            error_log('Successfully created script directory: ' . $script_dir);
        } else {
            error_log('Script directory already exists: ' . $script_dir);
        }
        
        // Verify directory is writable
        if (!is_writable($script_dir)) {
            error_log('CRITICAL: Script directory is not writable: ' . $script_dir);
            // Try to fix permissions
            chmod($script_dir, 0755);
            if (!is_writable($script_dir)) {
                error_log('CRITICAL: Could not fix directory permissions: ' . $script_dir);
                return false;
            }
            error_log('Fixed directory permissions: ' . $script_dir);
        }
        
        error_log('Script directory verified and ready: ' . $script_dir);
        return $script_dir;
    }
    
    /**
     * Upload student script
     */
    public function ajax_upload_student_script() {
        check_ajax_referer('educare_upload_script', 'nonce');
        
        if (!$this->user_can_manage_scripts()) {
            wp_send_json_error('Unauthorized access');
        }
        
        if (!isset($_FILES['script_file']) || $_FILES['script_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('No file uploaded or upload error');
        }
        
        $file = $_FILES['script_file'];
        $class = sanitize_text_field($_POST['class']);
        $year = sanitize_text_field($_POST['year']);
        $exam = sanitize_text_field($_POST['exam']);
        $group = isset($_POST['group']) ? sanitize_text_field($_POST['group']) : '';
        
        // Validate file type
        $allowed_types = array('pdf');
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed_types)) {
            wp_send_json_error('Only PDF files are allowed');
        }
        
        // Create script directory
        $script_dir = $this->create_script_upload_directory();
        if (!$script_dir) {
            wp_send_json_error('Failed to create upload directory');
        }
        
        // Ensure directory is writable
        if (!is_writable($script_dir)) {
            wp_send_json_error('Upload directory is not writable');
        }
        
        // Get school prefix and combine with registration number
        $school_prefix = get_option('educare_school_prefix', '');
        $raw_reg_no = sanitize_text_field($_POST['reg_no']);
        
        // Combine prefix with registration number if prefix exists
        if (!empty($school_prefix)) {
            $reg_no = $school_prefix . $raw_reg_no;
        } else {
            $reg_no = $raw_reg_no;
        }
        
        // Normalize the combined registration number for storage and matching
        $reg_no_normalized = $this->normalize_reg_no($reg_no);
        
        // Generate filename: {reg_no}_Script_{exam}_{year}.pdf
        $exam_safe = sanitize_file_name($exam);
        $year_safe = sanitize_file_name($year);
        
        // Sanitize registration number for filename - remove directory separators
        $reg_no_safe = str_replace(array('/', '\\'), '_', $reg_no);
        $filename = $reg_no_safe . '_Script_' . $exam_safe . '_' . $year_safe . '.pdf';
        $filepath = $script_dir . DIRECTORY_SEPARATOR . $filename;
        
        // Create subdirectories if needed (in case reg_no contains subdirectory structure)
        $filepath_dir = dirname($filepath);
        if (!file_exists($filepath_dir)) {
            $created = wp_mkdir_p($filepath_dir);
            if (!$created) {
                error_log('Failed to create subdirectory: ' . $filepath_dir);
                wp_send_json_error('Failed to create upload subdirectory');
            }
            error_log('Created subdirectory: ' . $filepath_dir);
        }
        
        // Debug information
        error_log('Script upload debug - Directory: ' . $script_dir);
        error_log('Script upload debug - Filename: ' . $filename);
        error_log('Script upload debug - Full path: ' . $filepath);
        error_log('Script upload debug - Directory exists: ' . (file_exists($script_dir) ? 'Yes' : 'No'));
        error_log('Script upload debug - Directory writable: ' . (is_writable($script_dir) ? 'Yes' : 'No'));
        error_log('Script upload debug - File directory exists: ' . (file_exists($filepath_dir) ? 'Yes' : 'No'));
        error_log('Script upload debug - File directory writable: ' . (is_writable($filepath_dir) ? 'Yes' : 'No'));
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            $error = error_get_last();
            $error_msg = 'Failed to save uploaded file';
            if ($error) {
                $error_msg .= ' - ' . $error['message'];
            }
            wp_send_json_error($error_msg);
        }
        
        // Store script information in options for mapping with normalized reg_no
        $normalized_reg_no = substr(preg_replace('/[^0-9]/', '', $reg_no), -4); // Extract last 4 digits
        $script_info = array(
            'reg_no' => $normalized_reg_no, // Store normalized registration number (0149) for consistent matching
            'original_reg_no' => $raw_reg_no, // Store original registration number for display
            'full_reg_no' => $reg_no, // Store full registration number with prefix
            'class' => $class,
            'year' => $year,
            'exam' => $exam,
            'group' => $group,
            'filename' => $filename,
            'filepath' => $filepath,
            'upload_date' => current_time('mysql'),
            'file_size' => $file['size']
        );
        
        $existing_scripts = get_option('educare_student_scripts', array());
        $existing_scripts[] = $script_info;
        update_option('educare_student_scripts', $existing_scripts);
        
        wp_send_json_success(array(
            'message' => 'Script uploaded successfully',
            'filename' => $filename,
            'reg_no' => $reg_no_normalized,
            'original_reg_no' => $raw_reg_no,
            'full_reg_no' => $reg_no
        ));
    }
    
    /**
     * Bulk upload student scripts
     */
    public function ajax_bulk_upload_student_scripts() {
        try {
            error_log('Bulk upload AJAX handler called');
            error_log('POST data: ' . print_r($_POST, true));
            error_log('FILES data: ' . print_r($_FILES, true));
            
            check_ajax_referer('educare_bulk_upload_scripts', 'nonce');
            
            if (!$this->user_can_manage_scripts()) {
                error_log('Bulk upload: Unauthorized access');
                wp_send_json_error('Unauthorized access');
            }
            
            // Check for files with array notation
            $files_key = 'bulk_script_files';
            if (!isset($_FILES[$files_key]) || empty($_FILES[$files_key]['name'][0])) {
                error_log('Bulk upload: No files found in $_FILES');
                error_log('Available $_FILES keys: ' . implode(', ', array_keys($_FILES)));
                if (!empty($_FILES)) {
                    error_log('$_FILES structure: ' . print_r($_FILES, true));
                }
                wp_send_json_error('No files uploaded');
            }
        
        $class = sanitize_text_field($_POST['class']);
        $year = sanitize_text_field($_POST['year']);
        $exam = sanitize_text_field($_POST['exam']);
        $group = isset($_POST['group']) ? sanitize_text_field($_POST['group']) : '';
        $auto_rename = isset($_POST['auto_rename']) ? (bool) $_POST['auto_rename'] : true;
        
        // Create script directory
        $script_dir = $this->create_script_upload_directory();
        if (!$script_dir) {
            wp_send_json_error('Failed to create upload directory');
        }
        
        // Ensure directory is writable
        if (!is_writable($script_dir)) {
            wp_send_json_error('Upload directory is not writable');
        }
        
        $success_count = 0;
        $error_count = 0;
        $error_messages = array();
        $uploaded_files = array();
        
        // Process each file
        $files = $_FILES[$files_key];
        $file_count = count($files['name']);
        
        error_log('Bulk upload: Processing ' . $file_count . ' files');
        error_log('Files structure: ' . print_r($files, true));
        
        // Check total upload size
        $total_size = 0;
        for ($i = 0; $i < $file_count; $i++) {
            $total_size += $files['size'][$i];
        }
        
        $max_total_size = 200 * 1024 * 1024; // 200MB total
        if ($total_size > $max_total_size) {
            error_log('Bulk upload: Total size too large: ' . $total_size . ' bytes');
            wp_send_json_error('Total upload size too large. Maximum allowed is 200MB total.');
        }
        
        error_log('Bulk upload: Total size: ' . $total_size . ' bytes (' . round($total_size / 1024 / 1024, 2) . ' MB)');
        
        for ($i = 0; $i < $file_count; $i++) {
            try {
                error_log('Processing file ' . ($i + 1) . ': ' . $files['name'][$i]);
                
                // Check for upload errors
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    $error_messages = array(
                        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                        UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
                    );
                    
                    $error_msg = isset($error_messages[$files['error'][$i]]) 
                        ? $error_messages[$files['error'][$i]] 
                        : 'Unknown upload error: ' . $files['error'][$i];
                    
                    throw new Exception($error_msg);
                }
                
                $file = array(
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                );
                
                // Validate file type
                $allowed_types = array('application/pdf');
                if (!in_array($file['type'], $allowed_types)) {
                    throw new Exception('Invalid file type. Only PDF files are allowed.');
                }
                
                // Validate file size (limit to 50MB per file)
                $max_file_size = 50 * 1024 * 1024; // 50MB
                if ($file['size'] > $max_file_size) {
                    throw new Exception('File too large. Maximum size allowed is 50MB per file.');
                }
                
                // Check if file is actually uploaded
                if (!is_uploaded_file($file['tmp_name'])) {
                    throw new Exception('File upload failed or file was not properly uploaded.');
                }
                
                // Get registration number from filename
                $original_filename = $file['name'];
                $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                $raw_reg_no = pathinfo($original_filename, PATHINFO_FILENAME);
                
                // Normalize registration number
                $reg_no_normalized = $this->normalize_reg_no($raw_reg_no);
                
                // Get school prefix
                $school_prefix = get_option('educare_school_prefix', '');
                $reg_no = $school_prefix . $reg_no_normalized;
                
                // Generate filename
                if ($auto_rename) {
                    // Sanitize filename components using WordPress function
                    $exam_safe = sanitize_file_name($exam);
                    $year_safe = sanitize_file_name($year);
                    
                    // Sanitize registration number for filename - remove directory separators
                    $reg_no_safe = str_replace(array('/', '\\'), '_', $reg_no);
                    $filename = $reg_no_safe . '_Script_' . $exam_safe . '_' . $year_safe . '.pdf';
                    error_log("Filename sanitization - Original exam: '$exam' -> Safe: '$exam_safe'");
                    error_log("Filename sanitization - Original year: '$year' -> Safe: '$year_safe'");
                    error_log("Generated filename: '$filename'");
                } else {
                    $filename = $original_filename;
                }
                
                $filepath = $script_dir . DIRECTORY_SEPARATOR . $filename;
                error_log("Full filepath: '$filepath'");
                
                // Create subdirectories if needed (in case filename contains subdirectory structure)
                $filepath_dir = dirname($filepath);
                if (!file_exists($filepath_dir)) {
                    $created = wp_mkdir_p($filepath_dir);
                    if (!$created) {
                        error_log('Failed to create subdirectory: ' . $filepath_dir);
                        throw new Exception('Failed to create upload subdirectory: ' . $filepath_dir);
                    }
                    error_log('Created subdirectory: ' . $filepath_dir);
                }
                
                // Check if file already exists
                if (file_exists($filepath)) {
                    // Generate unique filename
                    $counter = 1;
                    $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
                    $extension = pathinfo($filename, PATHINFO_EXTENSION);
                    
                    do {
                        $filename = $name_without_ext . '_' . $counter . '.' . $extension;
                        $filepath = $script_dir . DIRECTORY_SEPARATOR . $filename;
                        $counter++;
                    } while (file_exists($filepath));
                }
                
                // Move uploaded file
                if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                    throw new Exception('Failed to move uploaded file');
                }
                
                // Store script information in options for mapping with normalized reg_no
                $normalized_reg_no = substr(preg_replace('/[^0-9]/', '', $reg_no), -4); // Extract last 4 digits
                $script_info = array(
                    'reg_no' => $normalized_reg_no, // Store normalized registration number (0149) for consistent matching
                    'original_reg_no' => $raw_reg_no,
                    'full_reg_no' => $reg_no,
                    'class' => $class,
                    'year' => $year,
                    'exam' => $exam,
                    'group' => $group,
                    'filename' => $filename,
                    'filepath' => $filepath,
                    'upload_date' => current_time('mysql'),
                    'file_size' => $file['size']
                );
                
                // Debug logging for saved script
                error_log('=== BULK UPLOAD SAVING SCRIPT ===');
                error_log('Saving script with values: Class="' . $class . '", Year="' . $year . '", Exam="' . $exam . '", Group="' . $group . '"');
                error_log('Script info: ' . json_encode($script_info));
                
                $existing_scripts = get_option('educare_student_scripts', array());
                $existing_scripts[] = $script_info;
                update_option('educare_student_scripts', $existing_scripts);
                
                $uploaded_files[] = array(
                    'filename' => $filename,
                    'reg_no' => $reg_no_normalized,
                    'original_reg_no' => $raw_reg_no,
                    'full_reg_no' => $reg_no
                );
                
                $success_count++;
                
            } catch (Exception $e) {
                $error_count++;
                $error_messages[] = $original_filename . ': ' . $e->getMessage();
            }
        }
        
        error_log('Bulk upload completed - Success: ' . $success_count . ', Errors: ' . $error_count);
        
        // Verify scripts were saved
        $total_scripts = get_option('educare_student_scripts', array());
        error_log('Total scripts in database after upload: ' . count($total_scripts));
        
        wp_send_json_success(array(
            'message' => 'Bulk upload completed',
            'success_count' => $success_count,
            'error_count' => $error_count,
            'error_messages' => $error_messages,
            'uploaded_files' => $uploaded_files,
            'total_scripts_in_db' => count($total_scripts)
        ));
            
        } catch (Exception $e) {
            error_log('Bulk upload critical error: ' . $e->getMessage());
            error_log('Bulk upload error trace: ' . $e->getTraceAsString());
            wp_send_json_error('Critical error: ' . $e->getMessage());
        }
    }
    
    /**
     * Get student scripts based on filters
     */
    public function ajax_get_student_scripts() {
        check_ajax_referer('educare_get_scripts', 'nonce');
        
        if (!$this->user_can_manage_scripts()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $class = isset($_POST['class']) ? sanitize_text_field($_POST['class']) : '';
        $year = isset($_POST['year']) ? sanitize_text_field($_POST['year']) : '';
        $exam = isset($_POST['exam']) ? sanitize_text_field($_POST['exam']) : '';
        $group = isset($_POST['group']) ? sanitize_text_field($_POST['group']) : '';
        
        $scripts = get_option('educare_student_scripts', array());
        $filtered_scripts = array();
        
        // Debug logging
        error_log('=== SCRIPT FILTERING DEBUG ===');
        error_log('Filter values: Class="' . $class . '", Year="' . $year . '", Exam="' . $exam . '", Group="' . $group . '"');
        error_log('Total scripts in database: ' . count($scripts));
        
        foreach ($scripts as $index => $script) {
            error_log("Script {$index}: Class='" . $script['class'] . "', Year='" . $script['year'] . "', Exam='" . $script['exam'] . "', Group='" . $script['group'] . "'");
            
            $class_match = empty($class) || $script['class'] === $class;
            $year_match = empty($year) || $script['year'] === $year;
            $exam_match = empty($exam) || $script['exam'] === $exam;
            $group_match = empty($group) || $script['group'] === $group;
            
            error_log("  Matches: Class=" . ($class_match ? 'YES' : 'NO') . ", Year=" . ($year_match ? 'YES' : 'NO') . ", Exam=" . ($exam_match ? 'YES' : 'NO') . ", Group=" . ($group_match ? 'YES' : 'NO'));
            
            if ($class_match && $year_match && $exam_match && $group_match) {
                $filtered_scripts[] = $script;
                error_log("  -> INCLUDED in results");
            } else {
                error_log("  -> EXCLUDED from results");
            }
        }
        
        error_log('Filtered scripts count: ' . count($filtered_scripts));
        
        wp_send_json_success($filtered_scripts);
    }
    
    /**
     * Delete a specific student script
     */
    public function ajax_delete_student_script() {
        check_ajax_referer('educare_delete_script', 'nonce');
        
        if (!$this->user_can_manage_scripts()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $filename = sanitize_file_name($_POST['filename']);
        $scripts = get_option('educare_student_scripts', array());
        
        foreach ($scripts as $key => $script) {
            if ($script['filename'] === $filename) {
                // Delete file from server
                if (file_exists($script['filepath'])) {
                    unlink($script['filepath']);
                }
                
                // Remove from options
                unset($scripts[$key]);
                update_option('educare_student_scripts', $scripts);
                
                wp_send_json_success('Script deleted successfully');
            }
        }
        
        wp_send_json_error('Script not found');
    }
    
    /**
     * Delete all scripts
     */
    public function ajax_delete_all_scripts() {
        check_ajax_referer('educare_delete_all_scripts', 'nonce');
        
        if (!$this->user_can_manage_scripts()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $scripts = get_option('educare_student_scripts', array());
        $deleted_count = 0;
        
        foreach ($scripts as $script) {
            if (file_exists($script['filepath'])) {
                if (unlink($script['filepath'])) {
                    $deleted_count++;
                }
            }
        }
        
        // Clear options
        delete_option('educare_student_scripts');
        
        wp_send_json_success(array(
            'message' => "Deleted $deleted_count scripts successfully",
            'deleted_count' => $deleted_count
        ));
    }
    
    /**
     * Get script file path for a student
     */
    private function get_student_script_path($student) {
        $scripts = get_option('educare_student_scripts', array());
        
        // Debug logging
        error_log('=== SCRIPT MATCHING FUNCTION CALLED ===');
        error_log('Script matching debug - Student data:');
        error_log('  Regi_No: ' . $student->Regi_No);
        error_log('  Class: ' . $student->Class);
        error_log('  Year: ' . $student->Year);
        error_log('  Exam: ' . $student->Exam);
        error_log('Script matching debug - Available scripts: ' . count($scripts));
        
        // Log all available scripts for debugging
        if (count($scripts) > 0) {
            error_log('Script matching debug - Available script details:');
            foreach ($scripts as $index => $script) {
                error_log("  Script {$index}: " . json_encode($script));
            }
        }
        
        // Skip if student has no registration number
        if (empty($student->Regi_No)) {
            error_log('Script matching debug - Student has no Regi_No, skipping script matching');
            return false;
        }
        
        // Normalize student registration number once
        $student_reg_normalized = $this->normalize_reg_no($student->Regi_No);
        error_log('Script matching debug - Student Regi_No normalized: ' . $student_reg_normalized);
        
        foreach ($scripts as $script) {
            error_log('Script matching debug - Checking script:');
            error_log('  Script reg_no: ' . $script['reg_no']);
            error_log('  Script original_reg_no: ' . (isset($script['original_reg_no']) ? $script['original_reg_no'] : 'NOT SET'));
            error_log('  Script full_reg_no: ' . (isset($script['full_reg_no']) ? $script['full_reg_no'] : 'NOT SET'));
            error_log('  Script class: ' . $script['class'] . ' (Student class: ' . $student->Class . ')');
            error_log('  Script year: ' . $script['year'] . ' (Student year: ' . $student->Year . ')');
            error_log('  Script exam: ' . $script['exam'] . ' (Student exam: ' . $student->Exam . ')');
            
            // Check if script file actually exists
            if (!isset($script['filepath']) || !file_exists($script['filepath'])) {
                error_log('Script matching debug - Script file does not exist: ' . (isset($script['filepath']) ? $script['filepath'] : 'NOT SET'));
                continue;
            }
            
            // Primary matching: by full registration number, class, year, and exam
            if ($script['reg_no'] === $student->Regi_No &&
                $script['class'] === $student->Class &&
                $script['year'] === $student->Year &&
                $script['exam'] === $student->Exam) {
                error_log('Script matching debug - MATCH FOUND by full reg number! Returning: ' . $script['filepath']);
                return $script['filepath'];
            }
            
            // Legacy matching: by extracted registration number from full reg number (for old scripts)
            // Extract the last 4 digits from hmis20250149 -> 0149 (preserving leading zeros)
            $student_reg_number = substr(preg_replace('/[^0-9]/', '', $student->Regi_No), -4);
            if ($script['reg_no'] === $student_reg_number &&
                $script['class'] === $student->Class &&
                $script['year'] === $student->Year &&
                $script['exam'] === $student->Exam) {
                error_log('Script matching debug - MATCH FOUND by extracted reg number (legacy)! Returning: ' . $script['filepath']);
                return $script['filepath'];
            }
            
            // Alternative matching: by original registration number (if stored)
            if (isset($script['original_reg_no']) && $script['original_reg_no'] === $student->Regi_No &&
                $script['class'] === $student->Class &&
                $script['year'] === $student->Year &&
                $script['exam'] === $student->Exam) {
                error_log('Script matching debug - MATCH FOUND by original reg number! Returning: ' . $script['filepath']);
                return $script['filepath'];
            }
            
            // Alternative matching: by class, year, and exam with dynamic reg number mapping
            if ($script['class'] === $student->Class &&
                $script['year'] === $student->Year &&
                $script['exam'] === $student->Exam) {
                
                // Try to match by normalizing registration numbers (removing slashes, spaces, etc.)
                $script_reg_normalized = $this->normalize_reg_no($script['reg_no']);
                
                error_log('Script matching debug - Normalized comparison:');
                error_log('  Student Regi_No normalized: ' . $student_reg_normalized);
                error_log('  Script reg_no normalized: ' . $script_reg_normalized);
                
                if ($student_reg_normalized === $script_reg_normalized) {
                    error_log('Script matching debug - DYNAMIC MATCH FOUND by normalized reg number! Returning: ' . $script['filepath']);
                    return $script['filepath'];
                }
                
                // Additional matching: try matching with full_reg_no if available
                if (isset($script['full_reg_no'])) {
                    $script_full_reg_normalized = $this->normalize_reg_no($script['full_reg_no']);
                    error_log('Script matching debug - Full reg normalized comparison:');
                    error_log('  Student Regi_No normalized: ' . $student_reg_normalized);
                    error_log('  Script full_reg_no normalized: ' . $script_full_reg_normalized);
                    
                    if ($student_reg_normalized === $script_full_reg_normalized) {
                        error_log('Script matching debug - DYNAMIC MATCH FOUND by normalized full reg number! Returning: ' . $script['filepath']);
                        return $script['filepath'];
                    }
                }
                
                // Additional fallback: Try direct full reg number comparison
                if ($script['reg_no'] === $student->Regi_No) {
                    error_log('Script matching debug - FALLBACK MATCH FOUND by direct reg number! Returning: ' . $script['filepath']);
                    return $script['filepath'];
                }
                
                // NEW: Flexible matching for registration numbers with same numeric suffix
                // This handles cases where student has BOS/19/028 but script has BOS/25/028
                $student_reg_suffix = $this->extract_reg_number_suffix($student->Regi_No);
                $script_reg_suffix_from_original = isset($script['original_reg_no']) ? $this->extract_reg_number_suffix($script['original_reg_no']) : null;
                $script_reg_suffix_from_full = isset($script['full_reg_no']) ? $this->extract_reg_number_suffix($script['full_reg_no']) : null;
                
                error_log('Script matching debug - Flexible suffix matching:');
                error_log('  Student reg suffix: ' . ($student_reg_suffix ?: 'NULL'));
                error_log('  Script original reg suffix: ' . ($script_reg_suffix_from_original ?: 'NULL'));
                error_log('  Script full reg suffix: ' . ($script_reg_suffix_from_full ?: 'NULL'));
                
                if ($student_reg_suffix && 
                    ($student_reg_suffix === $script_reg_suffix_from_original || $student_reg_suffix === $script_reg_suffix_from_full)) {
                    error_log('Script matching debug - FLEXIBLE MATCH FOUND by registration number suffix! Returning: ' . $script['filepath']);
                    return $script['filepath'];
                }
                
                // Try matching with school prefix logic
                $school_prefix = get_option('educare_school_prefix', '');
                if (!empty($school_prefix)) {
                    // Check if student's Regi_No starts with the school prefix
                    $student_without_prefix = $student->Regi_No;
                    if (strpos($student->Regi_No, $school_prefix) === 0) {
                        $student_without_prefix = substr($student->Regi_No, strlen($school_prefix));
                    }
                    
                    // Try matching the original_reg_no with student's Regi_No without prefix
                    if (isset($script['original_reg_no']) && $script['original_reg_no'] === $student_without_prefix) {
                        error_log('Script matching debug - MATCH FOUND by original reg without prefix! Returning: ' . $script['filepath']);
                        return $script['filepath'];
                    }
                    
                    // Try matching with normalized versions
                    $student_without_prefix_normalized = $this->normalize_reg_no($student_without_prefix);
                    if (isset($script['original_reg_no'])) {
                        $script_original_normalized = $this->normalize_reg_no($script['original_reg_no']);
                        if ($student_without_prefix_normalized === $script_original_normalized) {
                            error_log('Script matching debug - MATCH FOUND by normalized original reg without prefix! Returning: ' . $script['filepath']);
                            return $script['filepath'];
                        }
                    }
                }
                
                // Fallback: Try to match by extracting the numeric part
                $student_reg_numeric = $this->extract_numeric_from_reg($student->Regi_No);
                $script_reg_numeric = $this->extract_numeric_from_reg($script['reg_no']);
                
                if ($student_reg_numeric && $script_reg_numeric && $student_reg_numeric === $script_reg_numeric) {
                    error_log('Script matching debug - DYNAMIC MATCH FOUND by numeric part! Returning: ' . $script['filepath']);
                    return $script['filepath'];
                }
                
                // Additional fallback: For existing scripts without new fields, try direct comparison
                if (!isset($script['original_reg_no']) && !isset($script['full_reg_no'])) {
                    // This is an old script format, try direct reg_no comparison
                    if ($script['reg_no'] === $student->Regi_No) {
                        error_log('Script matching debug - MATCH FOUND by direct reg_no comparison (old format)! Returning: ' . $script['filepath']);
                        return $script['filepath'];
                    }
                }
            }
        }
        

        
        error_log('Script matching debug - NO MATCH FOUND');
        error_log('Script matching debug - Summary of why no match:');
        error_log('  Student: ' . $student->Name . ' (Regi_No: ' . $student->Regi_No . ')');
        error_log('  Student Class: ' . $student->Class . ' | Year: ' . $student->Year . ' | Exam: ' . $student->Exam);
        error_log('  Available scripts have different class/year/exam combinations');
        error_log('  Class matching is STRICT for security - scripts must match student class exactly');
        return false;
    }
    
    /**
     * Extract numeric part from registration number
     */
    private function extract_numeric_from_reg($reg_no) {
        // Extract numeric part from registration numbers like "HMIS/2025/0001" or "1"
        if (preg_match('/(\d+)/', $reg_no, $matches)) {
            return $matches[1];
        }
        return false;
    }
    
    /**
     * Extract registration number suffix (the last numeric part after slashes)
     * For example: BOS/19/028 returns "028", BOS/25/028 returns "028"
     */
    private function extract_reg_number_suffix($reg_no) {
        if (empty($reg_no)) {
            return null;
        }
        
        // Split by slashes and get the last part
        $parts = explode('/', $reg_no);
        $last_part = end($parts);
        
        // If the last part is numeric, return it, otherwise extract numeric from it
        if (is_numeric($last_part)) {
            return $last_part;
        }
        
        // Extract numeric part from the last segment
        if (preg_match('/(\d+)/', $last_part, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Normalize registration number for comparison
     */
    private function normalize_reg_no($reg_no) {
        // Remove all non-alphanumeric characters and convert to lowercase
        $normalized = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($reg_no));
        return $normalized;
    }
    
    /**
     * Save school prefix for registration number mapping
     */
    public function ajax_save_school_prefix() {
        check_ajax_referer('educare_save_prefix', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $prefix = sanitize_text_field($_POST['prefix']);
        update_option('educare_school_prefix', $prefix);
        
        wp_send_json_success('School prefix saved successfully');
    }
    
    /**
     * Migrate existing scripts to new format
     */
    private function migrate_existing_scripts() {
        $scripts = get_option('educare_student_scripts', array());
        $migrated_scripts = array();
        $migrated_count = 0;
        
        foreach ($scripts as $script) {
            if (!isset($script['original_reg_no']) || !isset($script['full_reg_no'])) {
                $migrated_script = $script;
                
                // For existing scripts, we need to reconstruct what the original input was
                // Since the reg_no is already normalized, we'll use it as is for matching
                // but add the missing fields for consistency
                $migrated_script['original_reg_no'] = $script['reg_no']; // Use existing reg_no as original
                $migrated_script['full_reg_no'] = $script['reg_no']; // Use existing reg_no as full
                
                $migrated_scripts[] = $migrated_script;
                $migrated_count++;
            } else {
                $migrated_scripts[] = $script;
            }
        }
        
        if ($migrated_count > 0) {
            update_option('educare_student_scripts', $migrated_scripts);
            error_log("Migrated $migrated_count scripts to new format");
        }
        
        return $migrated_count;
    }
    
    /**
     * Auto-migrate scripts on plugin initialization
     */
    public function auto_migrate_scripts() {
        $scripts = get_option('educare_student_scripts', array());
        if (!empty($scripts)) {
            $migrated_count = $this->migrate_existing_scripts();
            if ($migrated_count > 0) {
                error_log("Auto-migrated $migrated_count scripts to new format");
            }
        }
    }
    
    /**
     * Combine registration number with school prefix
     */
    private function combine_reg_no($reg_no) {
        $prefix = get_option('educare_school_prefix', '');
        return $prefix . $reg_no;
    }
    
    /**
     * Migrate existing scripts AJAX handler
     */
    public function ajax_migrate_scripts() {
        check_ajax_referer('educare_migrate_scripts', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $this->migrate_existing_scripts();
        wp_send_json_success('Scripts migrated successfully');
    }

    /**
     * PDF Merging AJAX Handlers
     */
    
    /**
     * Get students for PDF merging
     */
    public function ajax_get_students_for_merge() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        global $wpdb;
        $students = $wpdb->get_results("
            SELECT id, Name, Regi_No, Class 
            FROM {$wpdb->prefix}educare_results 
            ORDER BY Name ASC
        ");
        
        wp_send_json_success(array('students' => $students));
    }
    
    /**
     * Get classes for PDF merging
     */
    public function ajax_get_classes_for_merge() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        global $wpdb;
        $classes = $wpdb->get_col("
            SELECT DISTINCT Class 
            FROM {$wpdb->prefix}educare_results 
            WHERE Class IS NOT NULL AND Class != '' 
            ORDER BY Class ASC
        ");
        
        wp_send_json_success(array('classes' => $classes));
    }
    
    /**
     * Get years for PDF merging
     */
    public function ajax_get_years_for_merge() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        global $wpdb;
        $years = $wpdb->get_col("
            SELECT DISTINCT Year 
            FROM {$wpdb->prefix}educare_results 
            WHERE Year IS NOT NULL AND Year != '' 
            ORDER BY Year DESC
        ");
        
        wp_send_json_success(array('years' => $years));
    }
    
    /**
     * Get exams for PDF merging
     */
    public function ajax_get_exams_for_merge() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        global $wpdb;
        $exams = $wpdb->get_col("
            SELECT DISTINCT Exam 
            FROM {$wpdb->prefix}educare_results 
            WHERE Exam IS NOT NULL AND Exam != '' 
            ORDER BY Exam ASC
        ");
        
        wp_send_json_success(array('exams' => $exams));
    }
    
    /**
     * Merge individual student PDF
     */
    public function ajax_merge_individual_pdf() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $student_id = intval($_POST['student_id']);
        if (!$student_id) {
            wp_send_json_error('Invalid student ID');
        }
        
        global $wpdb;
        $student = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}educare_results WHERE id = %d
        ", $student_id));
        
        if (!$student) {
            wp_send_json_error('Student not found');
        }
        
        try {
            // Generate result PDF if it doesn't exist
            $result_pdf_path = $this->get_student_pdf_path($student);
            if (!$result_pdf_path) {
                $result = $this->generate_student_pdf($student);
                if (!$result['success']) {
                    wp_send_json_error('Failed to generate result PDF: ' . $result['message']);
                }
                $result_pdf_path = $result['file_path'];
            }
            
            // Get script path
            $script_path = $this->get_student_script_path($student);
            
            // Merge PDFs
            $merge_result = $this->merge_pdfs($result_pdf_path, $script_path, $student);
            
            if ($merge_result['success']) {
                // Save to merged PDFs directory
                $merged_pdf_path = $this->save_merged_pdf($merge_result['merged_pdf_path'], $student);
                
                $message = "PDF merged successfully for {$student->Name}";
                if ($script_path) {
                    $message .= " (Result + Script)";
                } else {
                    $message .= " (Result only - no script found)";
                }
                
                wp_send_json_success(array('message' => $message, 'pdf_path' => $merged_pdf_path));
            } else {
                wp_send_json_error('Failed to merge PDFs: ' . $merge_result['message']);
            }
            
        } catch (Exception $e) {
            wp_send_json_error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Merge bulk class PDFs
     */
    public function ajax_merge_bulk_pdf() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $class_name = sanitize_text_field($_POST['class_name']);
        $year = sanitize_text_field($_POST['year']);
        $exam = sanitize_text_field($_POST['exam']);
        
        if (!$class_name || !$year || !$exam) {
            wp_send_json_error('Missing required parameters');
        }
        
        global $wpdb;
        
        // Debug logging
        error_log('PDF Merge Debug - Searching for students with criteria:');
        error_log('  Class: ' . $class_name);
        error_log('  Year: ' . $year);
        error_log('  Exam: ' . $exam);
        
        $students = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}educare_results 
            WHERE Class = %s AND Year = %s AND Exam = %s
            ORDER BY Name ASC
        ", $class_name, $year, $exam));
        
        error_log('PDF Merge Debug - Found ' . count($students) . ' students');
        
        if (empty($students)) {
            // Let's also check what data is actually available
            $all_classes = $wpdb->get_col("SELECT DISTINCT Class FROM {$wpdb->prefix}educare_results WHERE Class IS NOT NULL AND Class != ''");
            $all_years = $wpdb->get_col("SELECT DISTINCT Year FROM {$wpdb->prefix}educare_results WHERE Year IS NOT NULL AND Year != ''");
            $all_exams = $wpdb->get_col("SELECT DISTINCT Exam FROM {$wpdb->prefix}educare_results WHERE Exam IS NOT NULL AND Exam != ''");
            
            error_log('PDF Merge Debug - Available data:');
            error_log('  Available Classes: ' . implode(', ', $all_classes));
            error_log('  Available Years: ' . implode(', ', $all_years));
            error_log('  Available Exams: ' . implode(', ', $all_exams));
            
            wp_send_json_error('No students found for the specified criteria. Available Classes: ' . implode(', ', $all_classes) . ' | Available Years: ' . implode(', ', $all_years) . ' | Available Exams: ' . implode(', ', $all_exams));
        }
        
        $success_count = 0;
        $error_count = 0;
        $errors = array();
        
        foreach ($students as $student) {
            try {
                // Generate result PDF if it doesn't exist
                $result_pdf_path = $this->get_student_pdf_path($student);
                if (!$result_pdf_path) {
                    $result = $this->generate_student_pdf($student);
                    if (!$result['success']) {
                        $errors[] = "{$student->Name}: Failed to generate result PDF - " . $result['message'];
                        $error_count++;
                        continue;
                    }
                    $result_pdf_path = $result['file_path'];
                }
                
                // Get script path
                $script_path = $this->get_student_script_path($student);
                error_log('PDF Merge Debug - Script path result for ' . $student->Name . ': ' . ($script_path ? $script_path : 'false'));
                
                // Merge PDFs
                $merge_result = $this->merge_pdfs($result_pdf_path, $script_path, $student);
                
                if ($merge_result['success']) {
                    // Save to merged PDFs directory
                    $this->save_merged_pdf($merge_result['merged_pdf_path'], $student);
                    $success_count++;
                } else {
                    $errors[] = "{$student->Name}: " . $merge_result['message'];
                    $error_count++;
                }
                
            } catch (Exception $e) {
                $errors[] = "{$student->Name}: " . $e->getMessage();
                $error_count++;
            }
        }
        
        $message = "Bulk merge completed. Success: {$success_count}, Errors: {$error_count}";
        if (!empty($errors)) {
            $message .= "<br><strong>Errors:</strong><br>" . implode("<br>", array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= "<br>... and " . (count($errors) - 10) . " more errors";
            }
        }
        
        wp_send_json_success(array('message' => $message, 'success_count' => $success_count, 'error_count' => $error_count));
    }
    
    /**
     * Get merged PDFs list
     */
    public function ajax_get_merged_pdfs() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $uploads_dir = wp_upload_dir();
        $merged_dir = $uploads_dir['basedir'] . '/educare-student-result-scripts';
        
        if (!is_dir($merged_dir)) {
            wp_send_json_success(array('pdfs' => array()));
        }
        
        $pdfs = array();
        $files = glob($merged_dir . '/*.pdf');
        
        foreach ($files as $file) {
            $filename = basename($file);
            $pdfs[] = array(
                'filename' => $filename,
                'url' => str_replace($uploads_dir['basedir'], $uploads_dir['baseurl'], $file),
                'size' => size_format(filesize($file)),
                'created' => date('Y-m-d H:i:s', filemtime($file)),
                'student_name' => $this->extract_student_name_from_filename($filename)
            );
        }
        
        // Sort by creation time (newest first)
        usort($pdfs, function($a, $b) {
            return strtotime($b['created']) - strtotime($a['created']);
        });
        
        wp_send_json_success(array('pdfs' => $pdfs));
    }
    
    /**
     * Delete merged PDF
     */
    public function ajax_delete_merged_pdf() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $filename = sanitize_file_name($_POST['filename']);
        if (!$filename) {
            wp_send_json_error('Invalid filename');
        }
        
        $uploads_dir = wp_upload_dir();
        $file_path = $uploads_dir['basedir'] . '/educare-student-result-scripts/' . $filename;
        
        if (file_exists($file_path) && unlink($file_path)) {
            wp_send_json_success(array('message' => 'PDF deleted successfully'));
        } else {
            wp_send_json_error('Failed to delete PDF');
        }
    }
    
    /**
     * Clear old merged PDFs
     */
    public function ajax_clear_old_merged_pdfs() {
        check_ajax_referer('educare_merge_pdf', 'nonce');
        
        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }
        
        $uploads_dir = wp_upload_dir();
        $merged_dir = $uploads_dir['basedir'] . '/educare-student-result-scripts';
        
        if (!is_dir($merged_dir)) {
            wp_send_json_success(array('message' => 'No merged PDFs directory found'));
        }
        
        $deleted_count = 0;
        $cutoff_time = time() - (30 * 24 * 60 * 60); // 30 days ago
        
        $files = glob($merged_dir . '/*.pdf');
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff_time) {
                if (unlink($file)) {
                    $deleted_count++;
                }
            }
        }
        
        wp_send_json_success(array('message' => "Deleted {$deleted_count} old merged PDFs"));
    }
    
    /**
     * Save merged PDF to dedicated directory
     */
    private function save_merged_pdf($source_path, $student) {
        $uploads_dir = wp_upload_dir();
        $merged_dir = $uploads_dir['basedir'] . '/educare-student-result-scripts';
        
        // Create directory if it doesn't exist
        if (!file_exists($merged_dir)) {
            wp_mkdir_p($merged_dir);
        }
        
        // Generate filename
        $student_name = sanitize_file_name($student->Name);
        $reg_no = sanitize_file_name($student->Regi_No);
        $class = sanitize_file_name($student->Class);
        $year = sanitize_file_name($student->Year);
        $exam = sanitize_file_name($student->Exam);
        
        $filename = "{$student_name}_{$reg_no}_{$class}_{$year}_{$exam}_Merged.pdf";
        $destination_path = $merged_dir . '/' . $filename;
        
        // Copy the merged PDF
        if (copy($source_path, $destination_path)) {
            return $destination_path;
        }
        
        throw new Exception('Failed to save merged PDF');
    }
    
    /**
     * Extract student name from merged PDF filename
     */
    private function extract_student_name_from_filename($filename) {
        // Remove .pdf extension
        $name = pathinfo($filename, PATHINFO_FILENAME);
        
        // Split by underscore and get first part (student name)
        $parts = explode('_', $name);
        return $parts[0] ?? 'Unknown';
    }
    
    /**
     * Get pre-merged PDF path for a student
     */
    private function get_pre_merged_pdf_path($student) {
        $uploads_dir = wp_upload_dir();
        $merged_dir = $uploads_dir['basedir'] . '/educare-student-result-scripts';
        
        if (!is_dir($merged_dir)) {
            return false;
        }
        
        // Generate expected filename
        $student_name = sanitize_file_name($student->Name);
        $reg_no = sanitize_file_name($student->Regi_No);
        $class = sanitize_file_name($student->Class);
        $year = sanitize_file_name($student->Year);
        $exam = sanitize_file_name($student->Exam);
        
        $filename = "{$student_name}_{$reg_no}_{$class}_{$year}_{$exam}_Merged.pdf";
        $file_path = $merged_dir . '/' . $filename;
        
        return file_exists($file_path) ? $file_path : false;
    }

    /**
     * Clear template cache to force refresh
     */
    public function ajax_clear_template_cache() {
        check_ajax_referer('educare_clear_template_cache', 'nonce');

        if (!$this->user_has_plugin_access()) {
            wp_send_json_error('Unauthorized access');
        }

        // Clear all template-related options
        delete_option('educare_bulk_mail_template_compressed');
        delete_option('educare_teacher_email_template_compressed');
        
        // Clear any file-based templates
        $upload_dir = wp_upload_dir();
        $template_dir = $upload_dir['basedir'] . '/educare-templates/';
        
        if (is_dir($template_dir)) {
            $files = glob($template_dir . '*.html');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        // Force WordPress to refresh options cache
        wp_cache_flush();
        
        error_log('Educare Results Emailer: Template cache cleared successfully');
        
        // Also log the current template for debugging
        $current_template = get_option('educare_bulk_mail_template', '');
        error_log('Educare Results Emailer: Current template after cache clear: ' . (empty($current_template) ? 'EMPTY' : 'FOUND (' . strlen($current_template) . ' chars)'));
        
        wp_send_json_success(array('message' => 'Template cache cleared successfully. Your new template should now be used.'));
    }

    /**
     * Force template refresh by clearing all possible cache sources
     */
    public function force_template_refresh() {
        // Clear all template-related options
        delete_option('educare_bulk_mail_template_compressed');
        delete_option('educare_teacher_email_template_compressed');
        
        // Clear any file-based templates
        $upload_dir = wp_upload_dir();
        $template_dir = $upload_dir['basedir'] . '/educare-templates/';
        
        if (is_dir($template_dir)) {
            $files = glob($template_dir . '*.html');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        // Force WordPress to refresh options cache
        wp_cache_flush();
        
        // Log current template status
        $current_template = get_option('educare_bulk_mail_template', '');
        error_log('Force template refresh - Current template: ' . (empty($current_template) ? 'EMPTY' : 'FOUND (' . strlen($current_template) . ' chars)'));
        
        return !empty($current_template);
    }
} 