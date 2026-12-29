<?php
/**
 * Educare Role Manager Helper Functions
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get Educare Role Manager instance
 */
function get_educare_role_manager() {
    return Educare_Role_Manager::get_instance();
}

/**
 * Check if user has Educare capability
 */
function educare_user_can($user_id, $capability) {
    $capability_handler = new Educare_Capability_Handler();
    return $capability_handler->user_has_capability($user_id, $capability);
}

/**
 * Check if current user has Educare capability
 */
function educare_current_user_can($capability) {
    return educare_user_can(get_current_user_id(), $capability);
}

/**
 * Get user's Educare role
 */
function get_user_educare_role($user_id) {
    return get_user_meta($user_id, 'educare_role', true);
}

/**
 * Set user's Educare role
 */
function set_user_educare_role($user_id, $role_key) {
    $role_handler = new Educare_Role_Handler();
    return $role_handler->assign_educare_role($user_id, $role_key);
}

/**
 * Remove user's Educare role
 */
function remove_user_educare_role($user_id) {
    $educare_role = get_user_educare_role($user_id);
    if ($educare_role) {
        $role_handler = new Educare_Role_Handler();
        return $role_handler->remove_educare_role($user_id, $educare_role);
    }
    return true;
}

/**
 * Get all Educare roles
 */
function get_educare_roles() {
    $role_handler = new Educare_Role_Handler();
    return $role_handler->get_educare_roles();
}

/**
 * Get Educare role capabilities
 */
function get_educare_role_capabilities($role_key) {
    $capability_handler = new Educare_Capability_Handler();
    return $capability_handler->get_role_capabilities($role_key);
}

/**
 * Get all available Educare capabilities
 */
function get_educare_capabilities() {
    $capability_handler = new Educare_Capability_Handler();
    return $capability_handler->get_available_capabilities();
}

/**
 * Check if role is an Educare role
 */
function is_educare_role($role_key) {
    return strpos($role_key, 'educare_') === 0;
}

/**
 * Get users by Educare role
 */
function get_users_by_educare_role($role_key) {
    $role_handler = new Educare_Role_Handler();
    return $role_handler->get_users_by_educare_role($role_key);
}

/**
 * Check if user can perform Educare action
 */
function educare_user_can_perform_action($user_id, $action) {
    $capability_handler = new Educare_Capability_Handler();
    return $capability_handler->user_can_perform_action($user_id, $action);
}

/**
 * Check if current user can perform Educare action
 */
function educare_current_user_can_perform_action($action) {
    return educare_user_can_perform_action(get_current_user_id(), $action);
}

/**
 * Get Educare role display name
 */
function get_educare_role_display_name($role_key) {
    $roles = get_educare_roles();
    return isset($roles[$role_key]) ? $roles[$role_key]['display_name'] : '';
}

/**
 * Get user's Educare capabilities
 */
function get_user_educare_capabilities($user_id) {
    $capability_handler = new Educare_Capability_Handler();
    return $capability_handler->get_user_capabilities($user_id);
}

/**
 * Log Educare role operation
 */
function log_educare_role_operation($operation, $details = array()) {
    if (apply_filters('educare_role_manager_enable_logging', true)) {
        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'operation' => $operation,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        );
        
        error_log('Educare Role Manager: ' . json_encode($log_entry));
        
        // Store in database option for admin review
        $logs = get_option('educare_role_manager_logs', array());
        $logs[] = $log_entry;
        
        // Keep only last 100 log entries
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('educare_role_manager_logs', $logs);
    }
}

/**
 * Get Educare role operation logs
 */
function get_educare_role_logs($limit = 50) {
    $logs = get_option('educare_role_manager_logs', array());
    return array_slice(array_reverse($logs), 0, $limit);
}

/**
 * Clear Educare role operation logs
 */
function clear_educare_role_logs() {
    delete_option('educare_role_manager_logs');
    log_educare_role_operation('logs_cleared');
}

/**
 * Generate role capability matrix
 */
function get_educare_role_capability_matrix() {
    $roles = get_educare_roles();
    $capabilities = get_educare_capabilities();
    $matrix = array();
    
    foreach ($roles as $role_key => $role_data) {
        $matrix[$role_key] = array(
            'display_name' => $role_data['display_name'],
            'capabilities' => array()
        );
        
        foreach ($capabilities as $cap_key => $cap_name) {
            $matrix[$role_key]['capabilities'][$cap_key] = isset($role_data['capabilities'][$cap_key]);
        }
    }
    
    return $matrix;
}

/**
 * Export Educare roles and capabilities
 */
function export_educare_roles_capabilities() {
    $data = array(
        'version' => EDUCARE_ROLE_MANAGER_VERSION,
        'export_date' => current_time('mysql'),
        'roles' => get_educare_roles(),
        'capabilities' => get_educare_capabilities(),
        'role_assignments' => array()
    );
    
    // Get role assignments
    $users = get_users(array('fields' => array('ID', 'user_login')));
    foreach ($users as $user) {
        $educare_role = get_user_educare_role($user->ID);
        if ($educare_role) {
            $data['role_assignments'][] = array(
                'user_id' => $user->ID,
                'user_login' => $user->user_login,
                'educare_role' => $educare_role
            );
        }
    }
    
    return $data;
}

/**
 * Import Educare roles and capabilities
 */
function import_educare_roles_capabilities($data) {
    if (!is_array($data) || !isset($data['roles'])) {
        return new WP_Error('invalid_data', __('Invalid import data.', 'educare-role-manager'));
    }
    
    $role_handler = new Educare_Role_Handler();
    $imported_count = 0;
    $errors = array();
    
    foreach ($data['roles'] as $role_key => $role_data) {
        if (!get_role($role_key)) {
            $result = $role_handler->create_custom_role(
                $role_key,
                $role_data['display_name'],
                $role_data['capabilities']
            );
            
            if (is_wp_error($result)) {
                $errors[] = sprintf(__('Failed to import role %s: %s', 'educare-role-manager'), $role_key, $result->get_error_message());
            } else {
                $imported_count++;
            }
        }
    }
    
    // Import role assignments if provided
    if (isset($data['role_assignments']) && is_array($data['role_assignments'])) {
        foreach ($data['role_assignments'] as $assignment) {
            if (isset($assignment['user_login']) && isset($assignment['educare_role'])) {
                $user = get_user_by('login', $assignment['user_login']);
                if ($user) {
                    set_user_educare_role($user->ID, $assignment['educare_role']);
                }
            }
        }
    }
    
    log_educare_role_operation('roles_imported', array(
        'imported_count' => $imported_count,
        'errors' => $errors
    ));
    
    return array(
        'imported_count' => $imported_count,
        'errors' => $errors
    );
}

/**
 * Get role hierarchy
 */
function get_educare_role_hierarchy() {
    return array(
        'educare_administrator' => array(
            'level' => 10,
            'can_manage' => array('educare_teacher', 'educare_student', 'educare_parent', 'educare_staff')
        ),
        'educare_teacher' => array(
            'level' => 5,
            'can_manage' => array('educare_student')
        ),
        'educare_staff' => array(
            'level' => 4,
            'can_manage' => array()
        ),
        'educare_parent' => array(
            'level' => 2,
            'can_manage' => array()
        ),
        'educare_student' => array(
            'level' => 1,
            'can_manage' => array()
        )
    );
}

/**
 * Check if user can manage another user's role
 */
function educare_user_can_manage_user_role($manager_user_id, $target_user_id) {
    $manager_role = get_user_educare_role($manager_user_id);
    $target_role = get_user_educare_role($target_user_id);
    
    if (!$manager_role || !$target_role) {
        return false;
    }
    
    $hierarchy = get_educare_role_hierarchy();
    
    if (!isset($hierarchy[$manager_role]) || !isset($hierarchy[$target_role])) {
        return false;
    }
    
    return in_array($target_role, $hierarchy[$manager_role]['can_manage']);
}

/**
 * Get default capabilities for role type
 */
function get_educare_default_capabilities_for_role_type($role_type) {
    $defaults = array(
        'administrator' => array(
            'manage_educare', 'manage_educare_users', 'manage_educare_students',
            'manage_educare_teachers', 'manage_educare_parents', 'manage_educare_classes',
            'manage_educare_subjects', 'manage_educare_grades', 'manage_educare_attendance',
            'manage_educare_reports', 'manage_educare_settings', 'view_educare_dashboard'
        ),
        'teacher' => array(
            'view_educare_dashboard', 'manage_educare_attendance', 'view_educare_students',
            'edit_educare_grades', 'view_educare_classes', 'create_educare_assignments',
            'edit_educare_assignments', 'view_educare_reports'
        ),
        'student' => array(
            'view_educare_dashboard', 'view_own_grades', 'view_own_attendance',
            'view_own_assignments', 'submit_assignments', 'view_class_announcements'
        ),
        'parent' => array(
            'view_educare_dashboard', 'view_child_grades', 'view_child_attendance',
            'view_child_assignments', 'view_class_announcements'
        ),
        'staff' => array(
            'view_educare_dashboard', 'view_educare_students', 'view_educare_teachers',
            'manage_educare_attendance', 'view_educare_reports'
        )
    );
    
    return isset($defaults[$role_type]) ? $defaults[$role_type] : array();
}

/**
 * Validate role name
 */
function validate_educare_role_name($role_name) {
    $errors = array();
    
    if (empty($role_name)) {
        $errors[] = __('Role name cannot be empty.', 'educare-role-manager');
    }
    
    if (strlen($role_name) > 100) {
        $errors[] = __('Role name cannot exceed 100 characters.', 'educare-role-manager');
    }
    
    if (preg_match('/[<>"\']/', $role_name)) {
        $errors[] = __('Role name contains invalid characters.', 'educare-role-manager');
    }
    
    return $errors;
}

/**
 * Get role usage statistics
 */
function get_educare_role_usage_stats() {
    $roles = get_educare_roles();
    $stats = array();
    
    foreach ($roles as $role_key => $role_data) {
        $user_count = count(get_users(array('role' => $role_key)));
        $stats[$role_key] = array(
            'display_name' => $role_data['display_name'],
            'user_count' => $user_count,
            'capability_count' => count($role_data['capabilities']),
            'usage_percentage' => 0 // Will be calculated after getting total
        );
    }
    
    $total_users = array_sum(array_column($stats, 'user_count'));
    if ($total_users > 0) {
        foreach ($stats as $role_key => &$stat) {
            $stat['usage_percentage'] = round(($stat['user_count'] / $total_users) * 100, 2);
        }
    }
    
    return $stats;
}

/**
 * Update fine-grained capabilities for all educare roles
 * This function can be called manually or via admin action to update capabilities
 */
function educare_role_manager_update_capabilities() {
    // Student management capabilities
    $student_capabilities = array(
        'add_educare_students',
        'edit_educare_students', 
        'import_educare_students',
        'view_educare_students'
    );
    
    // Teacher management capabilities
    $teacher_capabilities = array(
        'add_educare_teachers',
        'edit_educare_teachers',
        'import_educare_teachers',
        'view_educare_teachers'
    );
    
    // Marksheet management capabilities
    $marksheet_capabilities = array(
        'add_educare_marksheets',
        'edit_educare_marksheets',
        'view_educare_marksheets',
        'manage_educare_marks'
    );
    
    // Result management capabilities
    $result_capabilities = array(
        'view_educare_results',
        'edit_educare_results',
        'delete_educare_results',
        'publish_educare_results',
        'manage_educare_exams'
    );
    
    // Get administrator role
    $administrator = get_role('administrator');
    
    // ONLY assign all capabilities to super administrators
    // All other roles (educare_admin, educare_class_admin, educare_teachers) must be assigned individually
    if ($administrator) {
        foreach (array_merge($student_capabilities, $teacher_capabilities, $marksheet_capabilities, $result_capabilities) as $capability) {
            $administrator->add_cap($capability, true);
        }
    }
    
    // Update the flag to indicate capabilities have been updated
    update_option('educare_role_manager_capabilities_updated', time());
    
    return true;
}

/**
 * Check if capabilities need to be updated
 */
function educare_role_manager_need_capability_update() {
    $last_update = get_option('educare_role_manager_capabilities_updated', 0);
    
    // If never updated or updated before this version, update is needed
    return $last_update == 0;
}

/**
 * Hook to automatically update capabilities if needed
 */
function educare_role_manager_auto_update_capabilities() {
    if (educare_role_manager_need_capability_update()) {
        educare_role_manager_update_capabilities();
    }
}
add_action('init', 'educare_role_manager_auto_update_capabilities');

/**
 * Get current user's educare capabilities
 */
function educare_role_manager_get_user_capabilities($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    $user = get_userdata($user_id);
    if (!$user) {
        return array();
    }
    
    $educare_capabilities = array();
    
    // Student management capabilities
    $student_caps = array('add_educare_students', 'edit_educare_students', 'import_educare_students', 'view_educare_students');
    foreach ($student_caps as $cap) {
        if ($user->has_cap($cap)) {
            $educare_capabilities['students'][] = $cap;
        }
    }
    
    // Teacher management capabilities
    $teacher_caps = array('add_educare_teachers', 'edit_educare_teachers', 'import_educare_teachers', 'view_educare_teachers');
    foreach ($teacher_caps as $cap) {
        if ($user->has_cap($cap)) {
            $educare_capabilities['teachers'][] = $cap;
        }
    }
    
    return $educare_capabilities;
}

/**
 * Display capability status for debugging
 */
function educare_role_manager_display_capability_status() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    echo '<div class="notice notice-info">';
    echo '<p><strong>Educare Role Manager - Capability Status:</strong></p>';
    
    $capabilities = educare_role_manager_get_user_capabilities();
    
    if (!empty($capabilities['students'])) {
        echo '<p>Student Management: ' . implode(', ', $capabilities['students']) . '</p>';
    }
    
    if (!empty($capabilities['teachers'])) {
        echo '<p>Teacher Management: ' . implode(', ', $capabilities['teachers']) . '</p>';
    }
    
    if (empty($capabilities)) {
        echo '<p>No fine-grained educare capabilities found for current user.</p>';
    }
    
    echo '</div>';
} 