<?php
/**
 * Educare Role Manager Security Class
 * 
 * Handles security features and protection for role and capability management
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Role_Manager_Security {

    /**
     * Protected WordPress roles that cannot be modified
     */
    private $protected_roles = array(
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber'
    );

    /**
     * Protected capabilities that cannot be removed from administrators
     */
    private $protected_capabilities = array(
        'manage_options',
        'activate_plugins',
        'delete_plugins',
        'edit_plugins',
        'install_plugins',
        'update_plugins',
        'delete_users',
        'create_users',
        'edit_users',
        'list_users',
        'promote_users',
        'remove_users'
    );

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize security features
     */
    public function init() {
        // Security hooks
        add_action('wp_login', array($this, 'log_user_login'), 10, 2);
        add_action('wp_logout', array($this, 'log_user_logout'));
        add_action('set_user_role', array($this, 'log_role_change'), 10, 3);
        
        // Capability checks
        add_filter('user_has_cap', array($this, 'enforce_security_rules'), 10, 4);
        
        // Admin security
        add_action('admin_init', array($this, 'admin_security_check'));
        
        // AJAX security
        add_action('wp_ajax_educare_role_manager_action', array($this, 'verify_ajax_request'));
        add_action('wp_ajax_nopriv_educare_role_manager_action', array($this, 'deny_public_access'));
    }

    /**
     * Check if role is protected
     */
    public function is_protected_role($role_key) {
        return in_array($role_key, $this->protected_roles);
    }

    /**
     * Check if capability is protected
     */
    public function is_protected_capability($capability) {
        return in_array($capability, $this->protected_capabilities);
    }

    /**
     * Validate role creation
     */
    public function validate_role_creation($role_key, $display_name, $capabilities) {
        $errors = array();

        // Check role key format
        if (!preg_match('/^[a-z0-9_]+$/', $role_key)) {
            $errors[] = __('Role key can only contain lowercase letters, numbers, and underscores.', 'educare-role-manager');
        }

        // Check if role already exists
        if (get_role($role_key)) {
            $errors[] = __('Role already exists.', 'educare-role-manager');
        }

        // Check protected role names
        if ($this->is_protected_role($role_key)) {
            $errors[] = __('Cannot create protected WordPress role.', 'educare-role-manager');
        }

        // Validate display name
        if (empty($display_name) || strlen($display_name) > 100) {
            $errors[] = __('Display name must be between 1 and 100 characters.', 'educare-role-manager');
        }

        // Validate capabilities
        if (is_array($capabilities)) {
            $capability_handler = new Educare_Capability_Handler();
            $available_capabilities = $capability_handler->get_available_capabilities();
            
            foreach ($capabilities as $capability) {
                if (!isset($available_capabilities[$capability])) {
                    $errors[] = sprintf(__('Invalid capability: %s', 'educare-role-manager'), $capability);
                }
            }
        }

        return $errors;
    }

    /**
     * Validate role modification
     */
    public function validate_role_modification($role_key, $capabilities = null) {
        $errors = array();

        // Check if role exists
        $role = get_role($role_key);
        if (!$role) {
            $errors[] = __('Role does not exist.', 'educare-role-manager');
            return $errors;
        }

        // Check protected roles
        if ($this->is_protected_role($role_key)) {
            $errors[] = __('Cannot modify protected WordPress role.', 'educare-role-manager');
        }

        // Validate capabilities if provided
        if (is_array($capabilities)) {
            $capability_handler = new Educare_Capability_Handler();
            $available_capabilities = $capability_handler->get_available_capabilities();
            
            foreach ($capabilities as $capability) {
                if (!isset($available_capabilities[$capability])) {
                    $errors[] = sprintf(__('Invalid capability: %s', 'educare-role-manager'), $capability);
                }
                
                // Check if trying to remove protected capabilities from admin
                if ($role_key === 'administrator' && $this->is_protected_capability($capability)) {
                    $errors[] = sprintf(__('Cannot remove protected capability from administrator: %s', 'educare-role-manager'), $capability);
                }
            }
        }

        return $errors;
    }

    /**
     * Validate role deletion
     */
    public function validate_role_deletion($role_key) {
        $errors = array();

        // Check if role exists
        if (!get_role($role_key)) {
            $errors[] = __('Role does not exist.', 'educare-role-manager');
        }

        // Check protected roles
        if ($this->is_protected_role($role_key)) {
            $errors[] = __('Cannot delete protected WordPress role.', 'educare-role-manager');
        }

        // Check if users have this role
        $users_with_role = get_users(array('role' => $role_key));
        if (!empty($users_with_role)) {
            $errors[] = sprintf(__('Cannot delete role. %d users currently have this role.', 'educare-role-manager'), count($users_with_role));
        }

        return $errors;
    }

    /**
     * Validate user role assignment
     */
    public function validate_user_role_assignment($user_id, $role_key) {
        $errors = array();

        // Check if user exists
        $user = get_user_by('id', $user_id);
        if (!$user) {
            $errors[] = __('User does not exist.', 'educare-role-manager');
        }

        // Check if role exists
        if (!get_role($role_key)) {
            $errors[] = __('Role does not exist.', 'educare-role-manager');
        }

        // Check if current user can assign this role
        if (!current_user_can('promote_user', $user_id)) {
            $errors[] = __('You do not have permission to modify this user\'s roles.', 'educare-role-manager');
        }

        // Prevent privilege escalation
        if (!current_user_can('administrator') && $this->role_has_higher_privileges($role_key)) {
            $errors[] = __('Cannot assign role with higher privileges than your own.', 'educare-role-manager');
        }

        return $errors;
    }

    /**
     * Check if role has higher privileges than current user
     */
    private function role_has_higher_privileges($role_key) {
        $role = get_role($role_key);
        if (!$role) {
            return false;
        }

        // Check if role has manage_options capability
        if (isset($role->capabilities['manage_options']) && $role->capabilities['manage_options']) {
            return !current_user_can('manage_options');
        }

        return false;
    }

    /**
     * Sanitize role key
     */
    public function sanitize_role_key($role_key) {
        // Convert to lowercase
        $role_key = strtolower($role_key);
        
        // Remove invalid characters
        $role_key = preg_replace('/[^a-z0-9_]/', '_', $role_key);
        
        // Remove multiple underscores
        $role_key = preg_replace('/_+/', '_', $role_key);
        
        // Remove leading/trailing underscores
        $role_key = trim($role_key, '_');
        
        // Ensure it starts with educare_
        if (strpos($role_key, 'educare_') !== 0) {
            $role_key = 'educare_' . $role_key;
        }
        
        return $role_key;
    }

    /**
     * Log user login
     */
    public function log_user_login($user_login, $user) {
        $educare_role = get_user_meta($user->ID, 'educare_role', true);
        if ($educare_role) {
            error_log(sprintf(
                'Educare Role Manager: User %s (ID: %d) logged in with Educare role: %s',
                $user_login,
                $user->ID,
                $educare_role
            ));
        }
    }

    /**
     * Log user logout
     */
    public function log_user_logout() {
        $user = wp_get_current_user();
        if ($user && $user->ID) {
            $educare_role = get_user_meta($user->ID, 'educare_role', true);
            if ($educare_role) {
                error_log(sprintf(
                    'Educare Role Manager: User %s (ID: %d) logged out with Educare role: %s',
                    $user->user_login,
                    $user->ID,
                    $educare_role
                ));
            }
        }
    }

    /**
     * Log role changes
     */
    public function log_role_change($user_id, $role, $old_roles) {
        $user = get_user_by('id', $user_id);
        if ($user) {
            error_log(sprintf(
                'Educare Role Manager: Role changed for user %s (ID: %d) from %s to %s',
                $user->user_login,
                $user_id,
                implode(', ', $old_roles),
                $role
            ));
        }
    }

    /**
     * Enforce security rules
     */
    public function enforce_security_rules($allcaps, $caps, $args, $user) {
        // Prevent users from escalating their own privileges
        if (isset($args[0]) && $args[0] === 'promote_user') {
            $target_user_id = isset($args[1]) ? $args[1] : 0;
            
            // Users cannot promote themselves
            if ($target_user_id == $user->ID && !current_user_can('administrator')) {
                foreach ($caps as $cap) {
                    $allcaps[$cap] = false;
                }
            }
        }

        return $allcaps;
    }

    /**
     * Admin security check
     */
    public function admin_security_check() {
        // Check if accessing role manager pages
        $current_screen = get_current_screen();
        if ($current_screen && strpos($current_screen->id, 'educare-role-manager') !== false) {
            // Additional security checks for role manager pages
            if (!current_user_can('manage_options')) {
                wp_die(__('You do not have sufficient permissions to access this page.', 'educare-role-manager'));
            }

            // Rate limiting check
            $this->check_rate_limiting();
        }
    }

    /**
     * Check rate limiting for role operations
     */
    private function check_rate_limiting() {
        $user_id = get_current_user_id();
        $transient_key = 'educare_role_operations_' . $user_id;
        $operations = get_transient($transient_key);

        if ($operations === false) {
            $operations = 0;
        }

        // Allow maximum 10 operations per minute
        if ($operations >= 10) {
            wp_die(__('Too many role operations. Please wait a minute before trying again.', 'educare-role-manager'));
        }

        // Increment counter
        set_transient($transient_key, $operations + 1, MINUTE_IN_SECONDS);
    }

    /**
     * Verify AJAX request
     */
    public function verify_ajax_request() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'educare_role_manager_nonce')) {
            wp_die(__('Security check failed.', 'educare-role-manager'));
        }

        // Check capabilities
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'educare-role-manager'));
        }

        // Additional rate limiting for AJAX
        $this->check_rate_limiting();
    }

    /**
     * Deny public access to AJAX endpoints
     */
    public function deny_public_access() {
        wp_die(__('Access denied.', 'educare-role-manager'));
    }

    /**
     * Generate secure nonce for forms
     */
    public function generate_form_nonce($action = 'educare_role_manager_action') {
        return wp_nonce_field($action, 'educare_role_manager_nonce', true, false);
    }

    /**
     * Verify form nonce
     */
    public function verify_form_nonce($nonce_value, $action = 'educare_role_manager_action') {
        return wp_verify_nonce($nonce_value, $action);
    }

    /**
     * Hash sensitive data
     */
    public function hash_sensitive_data($data) {
        return wp_hash($data);
    }

    /**
     * Encrypt sensitive data
     */
    public function encrypt_data($data) {
        // Simple encryption using WordPress salts
        $key = wp_salt('secure_auth');
        return base64_encode(openssl_encrypt($data, 'AES-256-CBC', $key, 0, substr($key, 0, 16)));
    }

    /**
     * Decrypt sensitive data
     */
    public function decrypt_data($encrypted_data) {
        // Simple decryption using WordPress salts
        $key = wp_salt('secure_auth');
        return openssl_decrypt(base64_decode($encrypted_data), 'AES-256-CBC', $key, 0, substr($key, 0, 16));
    }

    /**
     * Clean up expired security logs
     */
    public function cleanup_security_logs() {
        // Clean up logs older than 30 days
        $cutoff_date = date('Y-m-d H:i:s', strtotime('-30 days'));
        
        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'educare_role_log_%' AND option_value < %s",
            $cutoff_date
        ));
    }

    /**
     * Get security status
     */
    public function get_security_status() {
        return array(
            'protected_roles' => count($this->protected_roles),
            'protected_capabilities' => count($this->protected_capabilities),
            'active_sessions' => $this->count_active_sessions(),
            'recent_operations' => $this->count_recent_operations(),
            'security_level' => $this->calculate_security_level()
        );
    }

    /**
     * Count active sessions with Educare roles
     */
    private function count_active_sessions() {
        $users = get_users(array(
            'fields' => 'ID',
            'meta_key' => 'educare_role',
            'meta_compare' => 'EXISTS'
        ));

        $active_count = 0;
        foreach ($users as $user_id) {
            $sessions = wp_get_all_sessions($user_id);
            if (!empty($sessions)) {
                $active_count++;
            }
        }

        return $active_count;
    }

    /**
     * Count recent role operations
     */
    private function count_recent_operations() {
        // This would require implementing operation logging
        // For now, return a placeholder
        return 0;
    }

    /**
     * Calculate overall security level
     */
    private function calculate_security_level() {
        $score = 100;

        // Deduct points for security issues
        if (!current_user_can('manage_options')) {
            $score -= 50;
        }

        if (defined('WP_DEBUG') && WP_DEBUG) {
            $score -= 10;
        }

        if (!is_ssl()) {
            $score -= 20;
        }

        return max(0, min(100, $score));
    }
} 