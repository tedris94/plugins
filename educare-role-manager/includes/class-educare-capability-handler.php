<?php
/**
 * Educare Capability Handler Class
 * 
 * Handles creation, modification, and management of Educare-specific capabilities
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Capability_Handler {

    /**
     * All available Educare capabilities
     */
    private $available_capabilities = array(
        // Core Management
        'manage_educare' => 'Manage Educare System',
        'manage_educare_settings' => 'Manage Educare Settings',
        'view_educare_dashboard' => 'View Educare Dashboard',
        
        // User Management
        'manage_educare_users' => 'Manage All Educare Users',
        'manage_educare_students' => 'Manage Students',
        'manage_educare_teachers' => 'Manage Teachers',
        'manage_educare_parents' => 'Manage Parents',
        'manage_educare_staff' => 'Manage Staff',
        
        // Fine-grained Student Management
        'add_educare_students' => 'Add Students',
        'edit_educare_students' => 'Edit Students', 
        'import_educare_students' => 'Import Students',
        'view_educare_students' => 'View Students List',
        
        // Fine-grained Teacher Management
        'add_educare_teachers' => 'Add Teachers',
        'edit_educare_teachers' => 'Edit Teachers',
        'import_educare_teachers' => 'Import Teachers',
        'view_educare_teachers' => 'View Teachers List',
        
        // Academic Management
        'manage_educare_classes' => 'Manage Classes',
        'manage_educare_subjects' => 'Manage Subjects',
        'manage_educare_grades' => 'Manage Grades',
        'manage_educare_attendance' => 'Manage Attendance',
        'manage_educare_assignments' => 'Manage Assignments',
        'manage_educare_exams' => 'Manage Exams',
        
        // Content Management
        'create_educare_content' => 'Create Educare Content',
        'edit_educare_content' => 'Edit Educare Content',
        'delete_educare_content' => 'Delete Educare Content',
        'publish_educare_content' => 'Publish Educare Content',
        
        // Reports and Analytics
        'view_educare_reports' => 'View Reports',
        'generate_educare_reports' => 'Generate Reports',
        'export_educare_data' => 'Export Data',
        'import_educare_data' => 'Import Data',
        
        // Certificates and Documents
        'manage_educare_certificates' => 'Manage Certificates',
        'issue_certificates' => 'Issue Certificates',
        'view_certificates' => 'View Certificates',
        
        // Communication
        'communicate_with_parents' => 'Communicate with Parents',
        'communicate_with_teachers' => 'Communicate with Teachers',
        'communicate_with_students' => 'Communicate with Students',
        'send_notifications' => 'Send Notifications',
        'manage_announcements' => 'Manage Announcements',
        
        // Student Specific
        'view_own_grades' => 'View Own Grades',
        'view_own_attendance' => 'View Own Attendance',
        'view_own_assignments' => 'View Own Assignments',
        'submit_assignments' => 'Submit Assignments',
        'view_own_certificates' => 'View Own Certificates',
        'view_own_reports' => 'View Own Reports',
        'edit_student_profile' => 'Edit Student Profile',
        
        // Parent Specific
        'view_child_grades' => 'View Child Grades',
        'view_child_attendance' => 'View Child Attendance',
        'view_child_assignments' => 'View Child Assignments',
        'view_child_certificates' => 'View Child Certificates',
        'view_child_reports' => 'View Child Reports',
        'edit_parent_profile' => 'Edit Parent Profile',
        'receive_notifications' => 'Receive Notifications',
        
        // Teacher Specific
        'edit_educare_grades' => 'Edit Grades',
        'create_educare_assignments' => 'Create Assignments',
        'edit_educare_assignments' => 'Edit Assignments',
        'manage_class_announcements' => 'Manage Class Announcements',
        'manage_teacher_profile' => 'Manage Teacher Profile',
        'take_attendance' => 'Take Attendance',
        
        // Staff Specific
        'manage_staff_profile' => 'Manage Staff Profile',
        'view_educare_students' => 'View Students',
        'view_educare_teachers' => 'View Teachers',
        'view_educare_classes' => 'View Classes',
        
        // Advanced Features
        'manage_educare_backup' => 'Manage Backups',
        'manage_educare_integrations' => 'Manage Integrations',
        'manage_educare_themes' => 'Manage Themes',
        'manage_educare_plugins' => 'Manage Plugins',
        'view_educare_logs' => 'View System Logs',
        
        // Marksheet Management
        'add_educare_marksheets' => 'Add Marksheets',
        'edit_educare_marksheets' => 'Edit/Update Marksheets',
        'view_educare_marksheets' => 'View Marksheets List',
        'manage_educare_marks' => 'Full Marks Management',
        
        // Result Management  
        'view_educare_results' => 'View Results/Marksheets',
        'edit_educare_results' => 'Edit Results/Marksheets',
        'delete_educare_results' => 'Delete Results',
        'publish_educare_results' => 'Publish Results/Marksheets',
        'manage_educare_exams' => 'Exam Administrator (Full Access)',

        // Fees / Payment Blacklist
        'access_educare_payment_blacklist' => 'Manage Payment Blacklist (fee defaulters)',
    );

    /**
     * Capability groups for organization
     */
    private $capability_groups = array(
        'core' => array(
            'name' => 'Core Management',
            'capabilities' => array('manage_educare', 'manage_educare_settings', 'view_educare_dashboard')
        ),
        'users' => array(
            'name' => 'User Management',
            'capabilities' => array('manage_educare_users', 'manage_educare_students', 'manage_educare_teachers', 'manage_educare_parents', 'manage_educare_staff')
        ),
        'student_management' => array(
            'name' => 'Student Management',
            'capabilities' => array('add_educare_students', 'edit_educare_students', 'import_educare_students', 'view_educare_students')
        ),
        'teacher_management' => array(
            'name' => 'Teacher Management', 
            'capabilities' => array('add_educare_teachers', 'edit_educare_teachers', 'import_educare_teachers', 'view_educare_teachers')
        ),
        'academic' => array(
            'name' => 'Academic Management',
            'capabilities' => array('manage_educare_classes', 'manage_educare_subjects', 'manage_educare_grades', 'manage_educare_attendance', 'manage_educare_assignments', 'manage_educare_exams')
        ),
        'content' => array(
            'name' => 'Content Management',
            'capabilities' => array('create_educare_content', 'edit_educare_content', 'delete_educare_content', 'publish_educare_content')
        ),
        'reports' => array(
            'name' => 'Reports & Analytics',
            'capabilities' => array('view_educare_reports', 'generate_educare_reports', 'export_educare_data', 'import_educare_data')
        ),
        'certificates' => array(
            'name' => 'Certificates & Documents',
            'capabilities' => array('manage_educare_certificates', 'issue_certificates', 'view_certificates')
        ),
        'communication' => array(
            'name' => 'Communication',
            'capabilities' => array('communicate_with_parents', 'communicate_with_teachers', 'communicate_with_students', 'send_notifications', 'manage_announcements')
        ),
        'student' => array(
            'name' => 'Student Capabilities',
            'capabilities' => array('view_own_grades', 'view_own_attendance', 'view_own_assignments', 'submit_assignments', 'view_own_certificates', 'view_own_reports', 'edit_student_profile')
        ),
        'parent' => array(
            'name' => 'Parent Capabilities',
            'capabilities' => array('view_child_grades', 'view_child_attendance', 'view_child_assignments', 'view_child_certificates', 'view_child_reports', 'edit_parent_profile', 'receive_notifications')
        ),
        'teacher' => array(
            'name' => 'Teacher Capabilities',
            'capabilities' => array('edit_educare_grades', 'create_educare_assignments', 'edit_educare_assignments', 'manage_class_announcements', 'manage_teacher_profile', 'take_attendance')
        ),
        'staff' => array(
            'name' => 'Staff Capabilities',
            'capabilities' => array('manage_staff_profile', 'view_educare_students', 'view_educare_teachers', 'view_educare_classes')
        ),
        'advanced' => array(
            'name' => 'Advanced Features',
            'capabilities' => array('manage_educare_backup', 'manage_educare_integrations', 'manage_educare_themes', 'manage_educare_plugins', 'view_educare_logs')
        ),
        'marksheet_management' => array(
            'name' => 'Marksheet Management',
            'capabilities' => array('add_educare_marksheets', 'edit_educare_marksheets', 'view_educare_marksheets', 'manage_educare_marks')
        ),
        'result_management' => array(
            'name' => 'Result Management',
            'capabilities' => array('view_educare_results', 'edit_educare_results', 'delete_educare_results', 'publish_educare_results', 'manage_educare_exams')
        ),
        'fees_blacklist' => array(
            'name' => 'Fees / Payment Blacklist',
            'capabilities' => array('access_educare_payment_blacklist')
        )
    );

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize capability handler
     */
    public function init() {
        // Add custom capability checks
        add_filter('user_has_cap', array($this, 'check_educare_capabilities'), 10, 4);
        add_filter('map_meta_cap', array($this, 'map_educare_capabilities'), 10, 4);
    }

    /**
     * Get all available capabilities
     */
    public function get_available_capabilities() {
        return apply_filters('educare_available_capabilities', $this->available_capabilities);
    }

    /**
     * Get capability groups
     */
    public function get_capability_groups() {
        return apply_filters('educare_capability_groups', $this->capability_groups);
    }

    /**
     * Get capabilities by group
     */
    public function get_capabilities_by_group($group) {
        if (!isset($this->capability_groups[$group])) {
            return array();
        }

        $capabilities = array();
        foreach ($this->capability_groups[$group]['capabilities'] as $cap) {
            if (isset($this->available_capabilities[$cap])) {
                $capabilities[$cap] = $this->available_capabilities[$cap];
            }
        }

        return $capabilities;
    }

    /**
     * Add capability to role
     */
    public function add_capability_to_role($role_key, $capability) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        if (!isset($this->available_capabilities[$capability])) {
            return new WP_Error('capability_not_found', __('Capability not found.', 'educare-role-manager'));
        }

        $role->add_cap($capability);
        
        do_action('educare_capability_added_to_role', $role_key, $capability);
        return true;
    }

    /**
     * Remove capability from role
     */
    public function remove_capability_from_role($role_key, $capability) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        $role->remove_cap($capability);
        
        do_action('educare_capability_removed_from_role', $role_key, $capability);
        return true;
    }

    /**
     * Grant capability to user
     */
    public function grant_capability_to_user($user_id, $capability) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found.', 'educare-role-manager'));
        }

        if (!isset($this->available_capabilities[$capability])) {
            return new WP_Error('capability_not_found', __('Capability not found.', 'educare-role-manager'));
        }

        $user->add_cap($capability);
        
        do_action('educare_capability_granted_to_user', $user_id, $capability);
        return true;
    }

    /**
     * Revoke capability from user
     */
    public function revoke_capability_from_user($user_id, $capability) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return new WP_Error('user_not_found', __('User not found.', 'educare-role-manager'));
        }

        $user->remove_cap($capability);
        
        do_action('educare_capability_revoked_from_user', $user_id, $capability);
        return true;
    }

    /**
     * Check if user has Educare capability
     */
    public function user_has_capability($user_id, $capability) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return false;
        }

        // Check direct user capability
        if ($user->has_cap($capability)) {
            return true;
        }

        // Check Educare role capability
        $educare_role = get_user_meta($user_id, 'educare_role', true);
        if ($educare_role) {
            $role = get_role($educare_role);
            if ($role && isset($role->capabilities[$capability])) {
                return (bool) $role->capabilities[$capability];
            }
        }

        return false;
    }

    /**
     * Get user capabilities
     */
    public function get_user_capabilities($user_id) {
        $user = get_user_by('id', $user_id);
        
        if (!$user) {
            return array();
        }

        $capabilities = array();

        // Get direct user capabilities
        foreach ($user->allcaps as $cap => $granted) {
            if (isset($this->available_capabilities[$cap]) && $granted) {
                $capabilities[$cap] = $this->available_capabilities[$cap];
            }
        }

        // Get Educare role capabilities
        $educare_role = get_user_meta($user_id, 'educare_role', true);
        if ($educare_role) {
            $role = get_role($educare_role);
            if ($role) {
                foreach ($role->capabilities as $cap => $granted) {
                    if (isset($this->available_capabilities[$cap]) && $granted) {
                        $capabilities[$cap] = $this->available_capabilities[$cap];
                    }
                }
            }
        }

        return $capabilities;
    }

    /**
     * Get role capabilities
     */
    public function get_role_capabilities($role_key) {
        $role = get_role($role_key);
        
        if (!$role) {
            return array();
        }

        $capabilities = array();
        foreach ($role->capabilities as $cap => $granted) {
            if (isset($this->available_capabilities[$cap]) && $granted) {
                $capabilities[$cap] = $this->available_capabilities[$cap];
            }
        }

        return $capabilities;
    }

    /**
     * Bulk update role capabilities
     */
    public function bulk_update_role_capabilities($role_key, $capabilities) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        // Remove all existing Educare capabilities
        foreach ($this->available_capabilities as $cap => $name) {
            $role->remove_cap($cap);
        }

        // Add new capabilities
        foreach ($capabilities as $cap) {
            if (isset($this->available_capabilities[$cap])) {
                $role->add_cap($cap);
            }
        }

        do_action('educare_role_capabilities_updated', $role_key, $capabilities);
        return true;
    }

    /**
     * Toggle capability for role (add if not present, remove if present)
     */
    public function toggle_role_capability($role_key, $capability) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        if (!isset($this->available_capabilities[$capability])) {
            return new WP_Error('capability_not_found', __('Capability not found.', 'educare-role-manager'));
        }

        $has_capability = isset($role->capabilities[$capability]) && $role->capabilities[$capability];
        
        if ($has_capability) {
            $role->remove_cap($capability);
            $action = 'removed';
        } else {
            $role->add_cap($capability);
            $action = 'added';
        }

        do_action('educare_capability_toggled', $role_key, $capability, $action);
        
        return array(
            'action' => $action,
            'capability' => $capability,
            'role' => $role_key,
            'has_capability' => !$has_capability
        );
    }

    /**
     * Bulk toggle capabilities for role
     */
    public function bulk_toggle_role_capabilities($role_key, $capabilities_to_add, $capabilities_to_remove) {
        $role = get_role($role_key);
        
        if (!$role) {
            return new WP_Error('role_not_found', __('Role not found.', 'educare-role-manager'));
        }

        $results = array();

        // Add capabilities
        foreach ($capabilities_to_add as $capability) {
            if (isset($this->available_capabilities[$capability])) {
                $role->add_cap($capability);
                $results['added'][] = $capability;
            }
        }

        // Remove capabilities
        foreach ($capabilities_to_remove as $capability) {
            if (isset($this->available_capabilities[$capability])) {
                $role->remove_cap($capability);
                $results['removed'][] = $capability;
            }
        }

        do_action('educare_capabilities_bulk_toggled', $role_key, $results);
        
        return $results;
    }

    /**
     * Get capability status for role (returns true/false for each capability)
     */
    public function get_role_capability_status($role_key) {
        $role = get_role($role_key);
        
        if (!$role) {
            return array();
        }

        $status = array();
        foreach ($this->available_capabilities as $cap => $name) {
            $status[$cap] = isset($role->capabilities[$cap]) && $role->capabilities[$cap];
        }

        return $status;
    }

    /**
     * Check Educare capabilities filter
     */
    public function check_educare_capabilities($allcaps, $caps, $args, $user) {
        // Enhanced capability checking for Educare-specific permissions
        foreach ($caps as $cap) {
            if (isset($this->available_capabilities[$cap])) {
                // Check if user has this capability through Educare role
                $educare_role = get_user_meta($user->ID, 'educare_role', true);
                if ($educare_role) {
                    $role = get_role($educare_role);
                    if ($role && isset($role->capabilities[$cap]) && $role->capabilities[$cap]) {
                        $allcaps[$cap] = true;
                    }
                }
            }
        }

        return $allcaps;
    }

    /**
     * Map Educare capabilities
     */
    public function map_educare_capabilities($caps, $cap, $user_id, $args) {
        // Map complex capabilities to primitive ones
        switch ($cap) {
            case 'edit_educare_student':
                if (isset($args[0])) {
                    $student_id = $args[0];
                    // Teachers can edit their students, parents can edit their children
                    if ($this->user_has_capability($user_id, 'manage_educare_students')) {
                        $caps = array('manage_educare_students');
                    } elseif ($this->is_student_teacher($user_id, $student_id)) {
                        $caps = array('edit_educare_grades');
                    } elseif ($this->is_student_parent($user_id, $student_id)) {
                        $caps = array('view_child_grades');
                    }
                }
                break;

            case 'view_educare_student_data':
                if (isset($args[0])) {
                    $student_id = $args[0];
                    if ($user_id == $student_id) {
                        $caps = array('view_own_grades');
                    } elseif ($this->is_student_parent($user_id, $student_id)) {
                        $caps = array('view_child_grades');
                    } elseif ($this->is_student_teacher($user_id, $student_id)) {
                        $caps = array('view_educare_students');
                    }
                }
                break;
        }

        return $caps;
    }

    /**
     * Check if user is a student's teacher
     */
    private function is_student_teacher($teacher_id, $student_id) {
        // This would need to be implemented based on Educare's data structure
        // For now, return false as placeholder
        return apply_filters('educare_is_student_teacher', false, $teacher_id, $student_id);
    }

    /**
     * Check if user is a student's parent
     */
    private function is_student_parent($parent_id, $student_id) {
        // This would need to be implemented based on Educare's data structure
        // For now, return false as placeholder
        return apply_filters('educare_is_student_parent', false, $parent_id, $student_id);
    }

    /**
     * Get capability requirements for specific actions
     */
    public function get_action_requirements($action) {
        $requirements = array(
            'view_dashboard' => array('view_educare_dashboard'),
            'manage_students' => array('manage_educare_students'),
            'manage_teachers' => array('manage_educare_teachers'),
            'manage_classes' => array('manage_educare_classes'),
            'take_attendance' => array('manage_educare_attendance', 'take_attendance'),
            'grade_assignments' => array('edit_educare_grades'),
            'create_assignments' => array('create_educare_assignments'),
            'view_reports' => array('view_educare_reports'),
            'generate_reports' => array('generate_educare_reports'),
            'manage_certificates' => array('manage_educare_certificates'),
            'communicate_parents' => array('communicate_with_parents'),
            'communicate_teachers' => array('communicate_with_teachers'),
            'send_notifications' => array('send_notifications'),
        );

        return isset($requirements[$action]) ? $requirements[$action] : array();
    }

    /**
     * Check if user can perform action
     */
    public function user_can_perform_action($user_id, $action) {
        $requirements = $this->get_action_requirements($action);
        
        if (empty($requirements)) {
            return false;
        }

        foreach ($requirements as $capability) {
            if ($this->user_has_capability($user_id, $capability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create custom capability
     */
    public function create_custom_capability($capability_key, $capability_name, $group = 'custom') {
        // Validate input
        if (empty($capability_key) || empty($capability_name)) {
            return new WP_Error('invalid_capability_data', __('Capability key and name are required.', 'educare-role-manager'));
        }

        // Check if capability already exists
        if (isset($this->available_capabilities[$capability_key])) {
            return new WP_Error('capability_exists', __('Capability already exists.', 'educare-role-manager'));
        }

        // Sanitize capability key
        $capability_key = sanitize_key($capability_key);

        // Add to available capabilities
        $this->available_capabilities[$capability_key] = sanitize_text_field($capability_name);

        // Add to group
        if (!isset($this->capability_groups[$group])) {
            $this->capability_groups[$group] = array(
                'name' => ucfirst($group),
                'capabilities' => array()
            );
        }
        
        $this->capability_groups[$group]['capabilities'][] = $capability_key;

        // Save to database
        update_option('educare_custom_capabilities', $this->available_capabilities);
        update_option('educare_capability_groups', $this->capability_groups);

        do_action('educare_custom_capability_created', $capability_key, $capability_name, $group);
        return true;
    }
} 