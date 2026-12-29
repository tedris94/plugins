<?php
/**
 * Educare Role Handler Class
 * 
 * Handles creation, modification, and management of Educare-specific user roles
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Role_Handler {

    /**
     * Default Educare roles and their capabilities
     */
    private $default_roles = array(
        'educare_administrator' => array(
            'display_name' => 'Educare Administrator',
            'capabilities' => array(
                // Full access to all Educare features
                'manage_educare',
                'manage_educare_users',
                'manage_educare_students',
                'manage_educare_teachers',
                'manage_educare_parents',
                'manage_educare_classes',
                'manage_educare_subjects',
                'manage_educare_grades',
                'manage_educare_attendance',
                'manage_educare_reports',
                'manage_educare_settings',
                'view_educare_dashboard',
                'create_educare_content',
                'edit_educare_content',
                'delete_educare_content',
                'publish_educare_content',
                'manage_educare_certificates',
                'export_educare_data',
                'import_educare_data',
            )
        ),
        'educare_teacher' => array(
            'display_name' => 'Educare Teacher',
            'capabilities' => array(
                // Teacher specific capabilities
                'view_educare_dashboard',
                'manage_educare_attendance',
                'view_educare_students',
                'edit_educare_grades',
                'view_educare_classes',
                'create_educare_assignments',
                'edit_educare_assignments',
                'view_educare_reports',
                'manage_teacher_profile',
                'communicate_with_parents',
                'manage_class_announcements',
            )
        ),
        'educare_student' => array(
            'display_name' => 'Educare Student',
            'capabilities' => array(
                // Student specific capabilities
                'view_educare_dashboard',
                'view_own_grades',
                'view_own_attendance',
                'view_own_assignments',
                'submit_assignments',
                'view_class_announcements',
                'view_own_certificates',
                'edit_student_profile',
                'view_own_reports',
            )
        ),
        'educare_parent' => array(
            'display_name' => 'Educare Parent',
            'capabilities' => array(
                // Parent specific capabilities
                'view_educare_dashboard',
                'view_child_grades',
                'view_child_attendance',
                'view_child_assignments',
                'view_class_announcements',
                'view_child_certificates',
                'view_child_reports',
                'communicate_with_teachers',
                'edit_parent_profile',
                'receive_notifications',
            )
        ),
        'educare_staff' => array(
            'display_name' => 'Educare Staff',
            'capabilities' => array(
                // General staff capabilities
                'view_educare_dashboard',
                'view_educare_students',
                'view_educare_teachers',
                'manage_educare_attendance',
                'view_educare_reports',
                'manage_staff_profile',
                'view_educare_classes',
            )
        )
    );

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize role handler
     */
    public function init() {
        // Hook into user role changes
        add_action('set_user_role', array($this, 'handle_role_change'), 10, 3);
        add_action('add_user_role', array($this, 'handle_role_addition'), 10, 2);
        add_action('remove_user_role', array($this, 'handle_role_removal'), 10, 2);
    }

    /**
     * Create default Educare roles
     */
    public function create_default_roles() {
        foreach ($this->default_roles as $role_key => $role_data) {
            if (!get_role($role_key)) {
                add_role(
                    $role_key,
                    $role_data['display_name'],
                    $role_data['capabilities']
                );
            }
        }

        // Log role creation
        error_log('Educare Role Manager: Default roles created');
    }

    /**
     * Get all Educare roles
     */
    public function get_educare_roles() {
        global $wp_roles;
        
        $educare_roles = array();
        $all_roles = $wp_roles->roles;

        foreach ($all_roles as $role_key => $role_data) {
            // Check if it's an Educare role
            if (strpos($role_key, 'educare_') === 0 || isset($role_data['capabilities']['manage_educare'])) {
                $educare_roles[$role_key] = array(
                    'display_name' => $role_data['name'],
                    'capabilities' => $role_data['capabilities']
                );
            }
        }

        return $educare_roles;
    }

    /**
     * Create a new custom role
     */
    public function create_custom_role($role_key, $display_name, $capabilities = array()) {
        // Validate input
        if (empty($role_key) || empty($display_name)) {
            return new WP_Error('invalid_role_data', __('Role key and display name are required.', 'educare-role-manager'));
        }

        // Check if role already exists
        if (get_role($role_key)) {
            return new WP_Error('role_exists', __('Role already exists.', 'educare-role-manager'));
        }

        // Sanitize role key
        $role_key = sanitize_key($role_key);

        // Ensure role key starts with educare_
        if (strpos($role_key, 'educare_') !== 0) {
            $role_key = 'educare_' . $role_key;
        }

        // Create the role
        $result = add_role($role_key, sanitize_text_field($display_name), $capabilities);

        if ($result) {
            do_action('educare_role_created', $role_key, $display_name, $capabilities);
            return $role_key;
        }

        return new WP_Error('role_creation_failed', __('Failed to create role.', 'educare-role-manager'));
    }

    /**
     * Update an existing role
     */
    public function update_role($role_key, $display_name = null, $capabilities = null) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        // Update display name if provided
        if ($display_name) {
            global $wp_roles;
            $wp_roles->roles[$role_key]['name'] = sanitize_text_field($display_name);
            update_option($wp_roles->role_key, $wp_roles->roles);
        }

        // Update capabilities if provided
        if (is_array($capabilities)) {
            // Remove all existing capabilities
            foreach ($role->capabilities as $cap => $granted) {
                $role->remove_cap($cap);
            }

            // Add new capabilities
            foreach ($capabilities as $cap) {
                $role->add_cap(sanitize_key($cap));
            }
        }

        do_action('educare_role_updated', $role_key, $display_name, $capabilities);
        return true;
    }

    /**
     * Delete a custom role
     */
    public function delete_role($role_key) {
        // Prevent deletion of default WordPress roles
        $protected_roles = array('administrator', 'editor', 'author', 'contributor', 'subscriber');
        
        if (in_array($role_key, $protected_roles)) {
            return new WP_Error('protected_role', __('Cannot delete protected WordPress roles.', 'educare-role-manager'));
        }

        // Check if role exists
        if (!get_role($role_key)) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        // Get users with this role before deletion
        $users_with_role = get_users(array('role' => $role_key));

        // Remove the role
        remove_role($role_key);

        // Assign default role to users who had this role
        foreach ($users_with_role as $user) {
            $user_obj = new WP_User($user->ID);
            
            // If user has no other roles, assign subscriber role
            if (empty($user_obj->roles)) {
                $user_obj->set_role('subscriber');
            }
        }

        do_action('educare_role_deleted', $role_key);
        return true;
    }

    /**
     * Clone an existing role
     */
    public function clone_role($source_role_key, $new_role_key, $new_display_name) {
        $source_role = get_role($source_role_key);
        
        if (!$source_role) {
            return new WP_Error('source_role_not_found', __('Source role not found.', 'educare-role-manager'));
        }

        return $this->create_custom_role($new_role_key, $new_display_name, $source_role->capabilities);
    }

    /**
     * Reset role to default capabilities
     */
    public function reset_role_to_default($role_key) {
        if (!isset($this->default_roles[$role_key])) {
            return new WP_Error('not_default_role', __('Role is not a default Educare role.', 'educare-role-manager'));
        }

        $default_data = $this->default_roles[$role_key];
        return $this->update_role($role_key, $default_data['display_name'], $default_data['capabilities']);
    }

    /**
     * Get role capabilities
     */
    public function get_role_capabilities($role_key) {
        $role = get_role($role_key);
        return $role ? $role->capabilities : array();
    }

    /**
     * Check if user has specific Educare capability
     */
    public function user_has_educare_capability($user_id, $capability) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return false;
        }

        // Check WordPress capabilities first
        if ($user->has_cap($capability)) {
            return true;
        }

        // Check Educare-specific role capabilities
        $educare_role = get_user_meta($user_id, 'educare_role', true);
        if ($educare_role) {
            $role_caps = $this->get_role_capabilities($educare_role);
            return isset($role_caps[$capability]) && $role_caps[$capability];
        }

        return false;
    }

    /**
     * Handle role change
     */
    public function handle_role_change($user_id, $role, $old_roles) {
        do_action('educare_user_role_changed', $user_id, $role, $old_roles);
        
        // Log role change
        error_log(sprintf(
            'Educare Role Manager: User %d role changed from %s to %s',
            $user_id,
            implode(', ', $old_roles),
            $role
        ));
    }

    /**
     * Handle role addition
     */
    public function handle_role_addition($user_id, $role) {
        do_action('educare_user_role_added', $user_id, $role);
    }

    /**
     * Handle role removal
     */
    public function handle_role_removal($user_id, $role) {
        do_action('educare_user_role_removed', $user_id, $role);
    }

    /**
     * Get users by Educare role
     */
    public function get_users_by_educare_role($role_key) {
        return get_users(array(
            'role' => $role_key,
            'meta_query' => array(
                array(
                    'key' => 'educare_role',
                    'value' => $role_key,
                    'compare' => '='
                )
            )
        ));
    }

    /**
     * Assign Educare role to user
     */
    public function assign_educare_role($user_id, $role_key) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found.', 'educare-role-manager'));
        }

        if (!get_role($role_key)) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        // Add WordPress role
        $user->add_role($role_key);

        // Set Educare role meta
        update_user_meta($user_id, 'educare_role', $role_key);

        do_action('educare_role_assigned', $user_id, $role_key);
        return true;
    }

    /**
     * Remove Educare role from user
     */
    public function remove_educare_role($user_id, $role_key) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found.', 'educare-role-manager'));
        }

        // Remove WordPress role
        $user->remove_role($role_key);

        // Remove Educare role meta
        delete_user_meta($user_id, 'educare_role');

        do_action('educare_role_removed', $user_id, $role_key);
        return true;
    }
} 