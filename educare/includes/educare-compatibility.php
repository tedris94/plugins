<?php
/**
 * Educare Compatibility Layer
 * 
 * Provides fallback functionality for missing dependencies
 * 
 * @package Educare
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if WLSM_Helper class exists, if not, create a compatibility shim
 */
if (!class_exists('WLSM_Helper')) {
    /**
     * WLSM_Helper Compatibility Shim
     * 
     * Provides basic functionality when School Management Pro plugin is not installed
     */
    class WLSM_Helper {
        
        /**
         * Get list of subject types
         * 
         * @return array
         */
        public static function subject_type_list() {
            return array(
                'theory'     => __('Theory', 'educare'),
                'practical'  => __('Practical', 'educare'),
                'subjective' => __('Subjective', 'educare'),
                'objective'  => __('Objective', 'educare'),
            );
        }
        
        /**
         * Validate if a given subject type is valid
         * 
         * @param string $type Subject type to validate
         * @return bool True if valid, false otherwise
         */
        public static function validate_subject_type($type) {
            // If type is empty or null, return true (don't block)
            if (empty($type)) {
                return true;
            }
            
            // Check if it's one of the predefined types
            $valid_types = array_keys(self::subject_type_list());
            if (in_array($type, $valid_types)) {
                return true;
            }
            
            // For educare compatibility: also accept any non-empty string as valid
            // This allows subject names to pass through
            return is_string($type) && !empty(trim($type));
        }
        
        /**
         * Get subject type text
         * 
         * @param string $key Subject type key
         * @return string
         */
        public static function get_subject_type_text($key) {
            $types = self::subject_type_list();
            if (isset($types[$key])) {
                return $types[$key];
            }
            return '';
        }
        
        /**
         * Get subject type
         * 
         * @param string|int $key Subject type key
         * @return string
         */
        public static function get_subject_type($key) {
            if (is_numeric($key)) {
                $subject_types = self::subject_type_list();
                if (isset($subject_types[$key])) {
                    return $subject_types[$key];
                }
            }
            return $key;
        }
        
        /**
         * Currency symbols (basic list)
         * 
         * @return array
         */
        public static function currency_symbols() {
            return array(
                'USD' => '&#36;',
                'EUR' => '&#8364;',
                'GBP' => '&#163;',
                'INR' => '&#8377;',
                'NGN' => '&#8358;',
                'JPY' => '&#165;',
                'CNY' => '&#165;',
                'AUD' => '&#36;',
                'CAD' => '&#36;',
                // Add more as needed
            );
        }
    }
    
    // Log that compatibility shim was loaded (for debugging)
    // Only log if School Management Pro is not active
    if (defined('WP_DEBUG') && WP_DEBUG && !defined('WLSM_PLUGIN_FILE')) {
        error_log('Educare: WLSM_Helper compatibility shim loaded (School Management Pro not detected)');
    }
}

