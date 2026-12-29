<?php
/**
 * Educare Role Manager AJAX Handler
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Role_Manager_Ajax {

    public function __construct() {
        // AJAX actions for logged in users
        add_action('wp_ajax_educare_get_role_capabilities', array($this, 'get_role_capabilities'));
        add_action('wp_ajax_educare_update_role_capabilities', array($this, 'update_role_capabilities'));
        add_action('wp_ajax_educare_create_role', array($this, 'create_role'));
        add_action('wp_ajax_educare_delete_role', array($this, 'delete_role'));
        add_action('wp_ajax_educare_assign_user_role', array($this, 'assign_user_role'));
        add_action('wp_ajax_educare_search_users', array($this, 'search_users'));
        add_action('wp_ajax_educare_get_user_capabilities', array($this, 'get_user_capabilities'));
        add_action('wp_ajax_educare_toggle_capability', array($this, 'toggle_capability'));
        add_action('wp_ajax_educare_bulk_toggle_capabilities', array($this, 'bulk_toggle_capabilities'));
        add_action('wp_ajax_educare_get_capability_status', array($this, 'get_capability_status'));
    }

    /**
     * Verify AJAX request
     */
    private function verify_request() {
        if (!check_ajax_referer('educare_role_manager_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed.', 'educare-role-manager'));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'educare-role-manager'));
        }
    }

    /**
     * Get role capabilities via AJAX
     */
    public function get_role_capabilities() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        $capability_handler = new Educare_Capability_Handler();
        
        $capabilities = $capability_handler->get_role_capabilities($role_key);
        
        wp_send_json_success($capabilities);
    }

    /**
     * Update role capabilities via AJAX
     */
    public function update_role_capabilities() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        $capabilities = isset($_POST['capabilities']) ? array_map('sanitize_key', $_POST['capabilities']) : array();
        
        $capability_handler = new Educare_Capability_Handler();
        $result = $capability_handler->bulk_update_role_capabilities($role_key, $capabilities);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(__('Capabilities updated successfully.', 'educare-role-manager'));
    }

    /**
     * Create role via AJAX
     */
    public function create_role() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        $display_name = sanitize_text_field($_POST['display_name']);
        $capabilities = isset($_POST['capabilities']) ? array_map('sanitize_key', $_POST['capabilities']) : array();
        
        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->create_custom_role($role_key, $display_name, array_fill_keys($capabilities, true));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(array(
            'role_key' => $result,
            'message' => __('Role created successfully.', 'educare-role-manager')
        ));
    }

    /**
     * Delete role via AJAX
     */
    public function delete_role() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        
        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->delete_role($role_key);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(__('Role deleted successfully.', 'educare-role-manager'));
    }

    /**
     * Assign user role via AJAX
     */
    public function assign_user_role() {
        $this->verify_request();

        $user_id = intval($_POST['user_id']);
        $role_key = sanitize_key($_POST['role_key']);
        
        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->assign_educare_role($user_id, $role_key);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(__('Role assigned successfully.', 'educare-role-manager'));
    }

    /**
     * Search users via AJAX
     */
    public function search_users() {
        $this->verify_request();

        $search = sanitize_text_field($_POST['search']);
        
        $users = get_users(array(
            'search' => '*' . $search . '*',
            'search_columns' => array('user_login', 'user_email', 'display_name'),
            'number' => 20
        ));
        
        $user_data = array();
        foreach ($users as $user) {
            $educare_role = get_user_meta($user->ID, 'educare_role', true);
            $user_data[] = array(
                'id' => $user->ID,
                'login' => $user->user_login,
                'email' => $user->user_email,
                'display_name' => $user->display_name,
                'roles' => $user->roles,
                'educare_role' => $educare_role
            );
        }
        
        wp_send_json_success($user_data);
    }

    /**
     * Get user capabilities via AJAX
     */
    public function get_user_capabilities() {
        $this->verify_request();

        $user_id = intval($_POST['user_id']);
        
        $capability_handler = new Educare_Capability_Handler();
        $capabilities = $capability_handler->get_user_capabilities($user_id);
        
        wp_send_json_success($capabilities);
    }

    /**
     * Toggle single capability for role via AJAX
     */
    public function toggle_capability() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        $capability = sanitize_key($_POST['capability']);
        
        $capability_handler = new Educare_Capability_Handler();
        $result = $capability_handler->toggle_role_capability($role_key, $capability);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }

    /**
     * Bulk toggle capabilities for role via AJAX
     */
    public function bulk_toggle_capabilities() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        $capabilities_to_add = isset($_POST['capabilities_to_add']) ? array_map('sanitize_key', $_POST['capabilities_to_add']) : array();
        $capabilities_to_remove = isset($_POST['capabilities_to_remove']) ? array_map('sanitize_key', $_POST['capabilities_to_remove']) : array();
        
        $capability_handler = new Educare_Capability_Handler();
        $result = $capability_handler->bulk_toggle_role_capabilities($role_key, $capabilities_to_add, $capabilities_to_remove);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success($result);
    }

    /**
     * Get capability status for role via AJAX
     */
    public function get_capability_status() {
        $this->verify_request();

        $role_key = sanitize_key($_POST['role_key']);
        
        $capability_handler = new Educare_Capability_Handler();
        $status = $capability_handler->get_role_capability_status($role_key);
        
        wp_send_json_success($status);
    }
} 