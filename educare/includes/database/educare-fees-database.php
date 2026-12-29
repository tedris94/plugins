<?php
/**
 * Educare Fee Management Database
 * 
 * Database tables and functions for online fee payment system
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
 * Create fee management tables
 */
function educare_create_fee_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    // Fee Structure Table
    $fee_structure = $wpdb->prefix . "educare_fee_structure";
    $sql_fee_structure = "CREATE TABLE $fee_structure (
        `id` mediumint(11) NOT NULL AUTO_INCREMENT,
        `fee_name` varchar(255) NOT NULL,
        `fee_code` varchar(100) NOT NULL,
        `class` varchar(80) NOT NULL,
        `amount` decimal(10,2) NOT NULL,
        `term` varchar(80) NOT NULL,
        `year` varchar(80) NOT NULL,
        `description` text NOT NULL,
        `is_mandatory` tinyint(1) DEFAULT 1,
        `due_date` date NULL,
        `created_by` bigint(20) NOT NULL,
        `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
        `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `status` varchar(20) DEFAULT 'active',
        `school` varchar(255) NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY unique_fee_code (fee_code),
        KEY class_year_term (class, year, term)
    ) $charset_collate;";
    
    // Fee Payments Table (Enhanced)
    $fee_payments = $wpdb->prefix . "educare_fee_payments";
    $sql_fee_payments = "CREATE TABLE $fee_payments (
        `id` mediumint(11) NOT NULL AUTO_INCREMENT,
        `student_id` mediumint(11) NOT NULL,
        `user_id` bigint(20) NOT NULL,
        `fee_structure_id` mediumint(11) NOT NULL,
        `transaction_reference` varchar(255) NOT NULL,
        `payment_method` varchar(50) NOT NULL,
        `payment_gateway` varchar(50) NOT NULL,
        `amount` decimal(10,2) NOT NULL,
        `currency` varchar(10) DEFAULT 'NGN',
        `payment_status` varchar(50) DEFAULT 'pending',
        `payment_date` datetime NULL,
        `verified_at` datetime NULL,
        `verified_by` bigint(20) NULL,
        `gateway_response` longtext NULL,
        `receipt_number` varchar(100) NULL,
        `payment_for` varchar(255) NOT NULL,
        `class` varchar(80) NOT NULL,
        `term` varchar(80) NOT NULL,
        `year` varchar(80) NOT NULL,
        `notes` text NULL,
        `school` varchar(255) NOT NULL,
        `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
        `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_transaction (transaction_reference),
        KEY student_id (student_id),
        KEY user_id (user_id),
        KEY payment_status (payment_status),
        KEY receipt_number (receipt_number)
    ) $charset_collate;";
    
    // Fee Waivers/Discounts Table
    $fee_waivers = $wpdb->prefix . "educare_fee_waivers";
    $sql_fee_waivers = "CREATE TABLE $fee_waivers (
        `id` mediumint(11) NOT NULL AUTO_INCREMENT,
        `student_id` mediumint(11) NOT NULL,
        `fee_structure_id` mediumint(11) NOT NULL,
        `waiver_type` varchar(50) NOT NULL,
        `waiver_amount` decimal(10,2) NOT NULL,
        `waiver_percentage` decimal(5,2) NULL,
        `reason` text NOT NULL,
        `approved_by` bigint(20) NOT NULL,
        `approved_at` datetime DEFAULT CURRENT_TIMESTAMP,
        `valid_from` date NOT NULL,
        `valid_to` date NOT NULL,
        `status` varchar(20) DEFAULT 'active',
        `school` varchar(255) NOT NULL,
        PRIMARY KEY (id),
        KEY student_fee (student_id, fee_structure_id)
    ) $charset_collate;";
    
    // Payment Settings Table
    $payment_settings = $wpdb->prefix . "educare_payment_settings";
    $sql_payment_settings = "CREATE TABLE $payment_settings (
        `id` mediumint(11) NOT NULL AUTO_INCREMENT,
        `setting_key` varchar(100) NOT NULL,
        `setting_value` longtext NOT NULL,
        `setting_group` varchar(50) NOT NULL,
        `school` varchar(255) NOT NULL,
        `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_setting (setting_key, school)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    
    dbDelta($sql_fee_structure);
    dbDelta($sql_fee_payments);
    dbDelta($sql_fee_waivers);
    dbDelta($sql_payment_settings);
    
    // Initialize default payment settings
    educare_init_payment_settings();
}

/**
 * Initialize default payment settings
 */
function educare_init_payment_settings() {
    global $wpdb;
    $table = $wpdb->prefix . "educare_payment_settings";
    
    $default_settings = array(
        array(
            'setting_key' => 'payment_gateway',
            'setting_value' => 'paystack',
            'setting_group' => 'general',
            'school' => ''
        ),
        array(
            'setting_key' => 'paystack_public_key',
            'setting_value' => '',
            'setting_group' => 'paystack',
            'school' => ''
        ),
        array(
            'setting_key' => 'paystack_secret_key',
            'setting_value' => '',
            'setting_group' => 'paystack',
            'school' => ''
        ),
        array(
            'setting_key' => 'flutterwave_public_key',
            'setting_value' => '',
            'setting_group' => 'flutterwave',
            'school' => ''
        ),
        array(
            'setting_key' => 'flutterwave_secret_key',
            'setting_value' => '',
            'setting_group' => 'flutterwave',
            'school' => ''
        ),
        array(
            'setting_key' => 'payment_currency',
            'setting_value' => 'NGN',
            'setting_group' => 'general',
            'school' => ''
        ),
        array(
            'setting_key' => 'enable_online_payment',
            'setting_value' => '1',
            'setting_group' => 'general',
            'school' => ''
        ),
        array(
            'setting_key' => 'payment_success_message',
            'setting_value' => 'Payment successful! Your receipt has been generated.',
            'setting_group' => 'general',
            'school' => ''
        ),
        array(
            'setting_key' => 'payment_failed_message',
            'setting_value' => 'Payment failed. Please try again or contact support.',
            'setting_group' => 'general',
            'school' => ''
        ),
        array(
            'setting_key' => 'require_payment_verification',
            'setting_value' => '1',
            'setting_group' => 'general',
            'school' => ''
        ),
    );
    
    foreach ($default_settings as $setting) {
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE setting_key = %s AND school = %s",
            $setting['setting_key'],
            $setting['school']
        ));
        
        if (!$exists) {
            $wpdb->insert($table, $setting);
        }
    }
}

/**
 * Get payment setting
 */
function educare_get_payment_setting($key, $school = '') {
    global $wpdb;
    $table = $wpdb->prefix . "educare_payment_settings";
    
    $value = $wpdb->get_var($wpdb->prepare(
        "SELECT setting_value FROM $table WHERE setting_key = %s AND school = %s",
        $key,
        $school
    ));
    
    return $value !== null ? $value : '';
}

/**
 * Update payment setting
 */
function educare_update_payment_setting($key, $value, $group = 'general', $school = '') {
    global $wpdb;
    $table = $wpdb->prefix . "educare_payment_settings";
    
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table WHERE setting_key = %s AND school = %s",
        $key,
        $school
    ));
    
    if ($exists) {
        return $wpdb->update(
            $table,
            array('setting_value' => $value, 'updated_at' => current_time('mysql')),
            array('setting_key' => $key, 'school' => $school),
            array('%s', '%s'),
            array('%s', '%s')
        );
    } else {
        return $wpdb->insert(
            $table,
            array(
                'setting_key' => $key,
                'setting_value' => $value,
                'setting_group' => $group,
                'school' => $school
            )
        );
    }
}

/**
 * Get student outstanding fees
 */
function educare_get_student_outstanding_fees($student_id, $class = '', $year = '', $term = '') {
    global $wpdb;
    
    $fee_structure_table = $wpdb->prefix . "educare_fee_structure";
    $payments_table = $wpdb->prefix . "educare_fee_payments";
    $students_table = $wpdb->prefix . "educare_students";
    
    // Get student info
    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $students_table WHERE id = %d",
        $student_id
    ));
    
    if (!$student) {
        return array();
    }
    
    $student_class = !empty($class) ? $class : $student->Class;
    $student_year = !empty($year) ? $year : $student->Year;
    
    // Get applicable fees
    $fees_query = "SELECT * FROM $fee_structure_table 
                   WHERE status = 'active' 
                   AND (class = %s OR class = 'All')";
    $params = array($student_class);
    
    if (!empty($year)) {
        $fees_query .= " AND year = %s";
        $params[] = $student_year;
    }
    
    if (!empty($term)) {
        $fees_query .= " AND term = %s";
        $params[] = $term;
    }
    
    $fees = $wpdb->get_results($wpdb->prepare($fees_query, $params));
    
    $outstanding = array();
    
    foreach ($fees as $fee) {
        // Check if already paid
        $paid_amount = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $payments_table 
             WHERE student_id = %d 
             AND fee_structure_id = %d 
             AND payment_status = 'success'",
            $student_id,
            $fee->id
        ));
        
        $paid_amount = $paid_amount ? floatval($paid_amount) : 0;
        $balance = floatval($fee->amount) - $paid_amount;
        
        if ($balance > 0) {
            $outstanding[] = array(
                'fee_id' => $fee->id,
                'fee_name' => $fee->fee_name,
                'fee_code' => $fee->fee_code,
                'total_amount' => floatval($fee->amount),
                'paid_amount' => $paid_amount,
                'balance' => $balance,
                'due_date' => $fee->due_date,
                'is_mandatory' => $fee->is_mandatory,
                'term' => $fee->term,
                'year' => $fee->year
            );
        }
    }
    
    return $outstanding;
}

/**
 * Generate receipt number
 */
function educare_generate_receipt_number() {
    $prefix = 'EDU-REC-';
    $timestamp = time();
    $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    return $prefix . $timestamp . '-' . $random;
}

/**
 * Check if tables exist
 */
function educare_fee_tables_exist() {
    global $wpdb;
    
    $tables = array(
        $wpdb->prefix . "educare_fee_structure",
        $wpdb->prefix . "educare_fee_payments",
        $wpdb->prefix . "educare_fee_waivers",
        $wpdb->prefix . "educare_payment_settings"
    );
    
    foreach ($tables as $table) {
        if ($wpdb->get_var("SHOW TABLES LIKE '$table'") != $table) {
            return false;
        }
    }
    
    return true;
}

// Hook to create tables on plugin activation
register_activation_hook(EDUCARE_DIR . 'educare.php', 'educare_create_fee_tables');

