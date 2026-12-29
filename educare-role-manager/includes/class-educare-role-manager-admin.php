<?php
/**
 * Educare Role Manager Admin Class
 * 
 * Handles the WordPress admin interface for role and capability management
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Role_Manager_Admin {

    /**
     * Page hooks
     */
    private $page_hooks = array();

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu page
        $this->page_hooks['main'] = add_menu_page(
            __('Educare Role Manager', 'educare-role-manager'),
            __('Role Manager', 'educare-role-manager'),
            'manage_options',
            'educare-role-manager',
            array($this, 'admin_page'),
            'dashicons-groups',
            30
        );

        // Roles submenu
        $this->page_hooks['roles'] = add_submenu_page(
            'educare-role-manager',
            __('Manage Roles', 'educare-role-manager'),
            __('Roles', 'educare-role-manager'),
            'manage_options',
            'educare-role-manager-roles',
            array($this, 'roles_page')
        );

        // Capabilities submenu
        $this->page_hooks['capabilities'] = add_submenu_page(
            'educare-role-manager',
            __('Manage Capabilities', 'educare-role-manager'),
            __('Capabilities', 'educare-role-manager'),
            'manage_options',
            'educare-role-manager-capabilities',
            array($this, 'capabilities_page')
        );

        // Users submenu
        $this->page_hooks['users'] = add_submenu_page(
            'educare-role-manager',
            __('User Role Assignment', 'educare-role-manager'),
            __('User Roles', 'educare-role-manager'),
            'manage_options',
            'educare-role-manager-users',
            array($this, 'users_page')
        );

        // Settings submenu
        $this->page_hooks['settings'] = add_submenu_page(
            'educare-role-manager',
            __('Role Manager Settings', 'educare-role-manager'),
            __('Settings', 'educare-role-manager'),
            'manage_options',
            'educare-role-manager-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Initialize admin
     */
    public function admin_init() {
        // Register settings
        register_setting('educare_role_manager_settings', 'educare_role_manager_settings');

        // Handle form submissions
        $this->handle_form_submissions();
    }

    /**
     * Handle form submissions
     */
    private function handle_form_submissions() {
        if (!isset($_POST['educare_role_manager_nonce']) || !wp_verify_nonce($_POST['educare_role_manager_nonce'], 'educare_role_manager_action')) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'educare-role-manager'));
        }

        $action = isset($_POST['action']) ? sanitize_key($_POST['action']) : '';

        switch ($action) {
            case 'create_role':
                $this->handle_create_role();
                break;
            case 'update_role':
                $this->handle_update_role();
                break;
            case 'delete_role':
                $this->handle_delete_role();
                break;
            case 'update_capabilities':
                $this->handle_update_capabilities();
                break;
            case 'assign_user_role':
                $this->handle_assign_user_role();
                break;
            case 'bulk_assign_roles':
                $this->handle_bulk_assign_roles();
                break;
        }
    }

    /**
     * Handle create role
     */
    private function handle_create_role() {
        $role_key = sanitize_key($_POST['role_key']);
        $display_name = sanitize_text_field($_POST['display_name']);
        $capabilities = isset($_POST['capabilities']) ? array_map('sanitize_key', $_POST['capabilities']) : array();

        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->create_custom_role($role_key, $display_name, array_fill_keys($capabilities, true));

        if (is_wp_error($result)) {
            add_settings_error('educare_role_manager', 'role_creation_failed', $result->get_error_message(), 'error');
        } else {
            add_settings_error('educare_role_manager', 'role_created', __('Role created successfully.', 'educare-role-manager'), 'updated');
        }
    }

    /**
     * Handle update role
     */
    private function handle_update_role() {
        $role_key = sanitize_key($_POST['role_key']);
        $display_name = sanitize_text_field($_POST['display_name']);
        $capabilities = isset($_POST['capabilities']) ? array_map('sanitize_key', $_POST['capabilities']) : array();

        $capability_handler = new Educare_Capability_Handler();
        $result = $capability_handler->bulk_update_role_capabilities($role_key, $capabilities);

        if (is_wp_error($result)) {
            add_settings_error('educare_role_manager', 'role_update_failed', $result->get_error_message(), 'error');
        } else {
            add_settings_error('educare_role_manager', 'role_updated', __('Role updated successfully.', 'educare-role-manager'), 'updated');
        }
    }

    /**
     * Handle delete role
     */
    private function handle_delete_role() {
        $role_key = sanitize_key($_POST['role_key']);

        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->delete_role($role_key);

        if (is_wp_error($result)) {
            add_settings_error('educare_role_manager', 'role_deletion_failed', $result->get_error_message(), 'error');
        } else {
            add_settings_error('educare_role_manager', 'role_deleted', __('Role deleted successfully.', 'educare-role-manager'), 'updated');
        }
    }

    /**
     * Handle update capabilities
     */
    private function handle_update_capabilities() {
        $role_key = sanitize_key($_POST['role_key']);
        $capabilities = isset($_POST['capabilities']) ? array_map('sanitize_key', $_POST['capabilities']) : array();

        $capability_handler = new Educare_Capability_Handler();
        $result = $capability_handler->bulk_update_role_capabilities($role_key, $capabilities);

        if (is_wp_error($result)) {
            add_settings_error('educare_role_manager', 'capabilities_update_failed', $result->get_error_message(), 'error');
        } else {
            add_settings_error('educare_role_manager', 'capabilities_updated', __('Capabilities updated successfully.', 'educare-role-manager'), 'updated');
        }
    }

    /**
     * Handle assign user role
     */
    private function handle_assign_user_role() {
        $user_id = intval($_POST['user_id']);
        $role_key = sanitize_key($_POST['role_key']);

        $role_handler = new Educare_Role_Handler();
        $result = $role_handler->assign_educare_role($user_id, $role_key);

        if (is_wp_error($result)) {
            add_settings_error('educare_role_manager', 'role_assignment_failed', $result->get_error_message(), 'error');
        } else {
            add_settings_error('educare_role_manager', 'role_assigned', __('Role assigned successfully.', 'educare-role-manager'), 'updated');
        }
    }

    /**
     * Handle bulk assign roles
     */
    private function handle_bulk_assign_roles() {
        $user_ids = isset($_POST['user_ids']) ? array_map('intval', $_POST['user_ids']) : array();
        $role_key = sanitize_key($_POST['role_key']);

        $role_handler = new Educare_Role_Handler();
        $success_count = 0;
        $error_count = 0;

        foreach ($user_ids as $user_id) {
            $result = $role_handler->assign_educare_role($user_id, $role_key);
            if (is_wp_error($result)) {
                $error_count++;
            } else {
                $success_count++;
            }
        }

        if ($success_count > 0) {
            add_settings_error('educare_role_manager', 'bulk_assignment_success', 
                sprintf(__('%d users assigned successfully.', 'educare-role-manager'), $success_count), 'updated');
        }

        if ($error_count > 0) {
            add_settings_error('educare_role_manager', 'bulk_assignment_errors', 
                sprintf(__('%d assignments failed.', 'educare-role-manager'), $error_count), 'error');
        }
    }

    /**
     * Show admin notices
     */
    public function admin_notices() {
        settings_errors('educare_role_manager');
    }

    /**
     * Main admin page
     */
    public function admin_page() {
        $role_handler = new Educare_Role_Handler();
        $capability_handler = new Educare_Capability_Handler();
        
        $educare_roles = $role_handler->get_educare_roles();
        $total_users = count_users();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="educare-role-manager-dashboard">
                <div class="dashboard-widgets">
                    <div class="dashboard-widget">
                        <h3><?php _e('Total Educare Roles', 'educare-role-manager'); ?></h3>
                        <div class="widget-value"><?php echo count($educare_roles); ?></div>
                    </div>
                    
                    <div class="dashboard-widget">
                        <h3><?php _e('Total Users', 'educare-role-manager'); ?></h3>
                        <div class="widget-value"><?php echo $total_users['total_users']; ?></div>
                    </div>
                    
                    <div class="dashboard-widget">
                        <h3><?php _e('Available Capabilities', 'educare-role-manager'); ?></h3>
                        <div class="widget-value"><?php echo count($capability_handler->get_available_capabilities()); ?></div>
                    </div>
                </div>

                <div class="dashboard-actions">
                    <h3><?php _e('Quick Actions', 'educare-role-manager'); ?></h3>
                    <a href="<?php echo admin_url('admin.php?page=educare-role-manager-roles'); ?>" class="button button-primary">
                        <?php _e('Manage Roles', 'educare-role-manager'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=educare-role-manager-capabilities'); ?>" class="button button-secondary">
                        <?php _e('Manage Capabilities', 'educare-role-manager'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=educare-role-manager-users'); ?>" class="button button-secondary">
                        <?php _e('Assign User Roles', 'educare-role-manager'); ?>
                    </a>
                </div>

                <div class="dashboard-overview">
                    <h3><?php _e('Role Overview', 'educare-role-manager'); ?></h3>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Role', 'educare-role-manager'); ?></th>
                                <th><?php _e('Users', 'educare-role-manager'); ?></th>
                                <th><?php _e('Capabilities', 'educare-role-manager'); ?></th>
                                <th><?php _e('Actions', 'educare-role-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($educare_roles as $role_key => $role_data) : ?>
                                <?php $user_count = count(get_users(array('role' => $role_key))); ?>
                                <tr>
                                    <td><strong><?php echo esc_html($role_data['display_name']); ?></strong></td>
                                    <td><?php echo $user_count; ?></td>
                                    <td><?php echo count($role_data['capabilities']); ?></td>
                                    <td>
                                        <a href="<?php echo admin_url('admin.php?page=educare-role-manager-roles&role=' . urlencode($role_key)); ?>" class="button button-small">
                                            <?php _e('Edit', 'educare-role-manager'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Roles management page
     */
    public function roles_page() {
        $role_handler = new Educare_Role_Handler();
        $capability_handler = new Educare_Capability_Handler();
        
        $educare_roles = $role_handler->get_educare_roles();
        $available_capabilities = $capability_handler->get_available_capabilities();
        $capability_groups = $capability_handler->get_capability_groups();
        
        $current_role = isset($_GET['role']) ? sanitize_key($_GET['role']) : '';
        $editing_role = !empty($current_role) && isset($educare_roles[$current_role]);
        ?>
        <div class="wrap">
            <h1>
                <?php echo esc_html(get_admin_page_title()); ?>
                <a href="<?php echo admin_url('admin.php?page=educare-role-manager-roles'); ?>" class="page-title-action">
                    <?php _e('Add New Role', 'educare-role-manager'); ?>
                </a>
            </h1>

            <div class="educare-roles-container">
                <div class="roles-list">
                    <h3><?php _e('Existing Roles', 'educare-role-manager'); ?></h3>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Role', 'educare-role-manager'); ?></th>
                                <th><?php _e('Users', 'educare-role-manager'); ?></th>
                                <th><?php _e('Capabilities', 'educare-role-manager'); ?></th>
                                <th><?php _e('Actions', 'educare-role-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($educare_roles as $role_key => $role_data) : ?>
                                <?php $user_count = count(get_users(array('role' => $role_key))); ?>
                                <tr <?php echo ($current_role === $role_key) ? 'class="highlight"' : ''; ?>>
                                    <td><strong><?php echo esc_html($role_data['display_name']); ?></strong></td>
                                    <td><?php echo $user_count; ?></td>
                                    <td><?php echo count($role_data['capabilities']); ?></td>
                                    <td>
                                        <a href="<?php echo admin_url('admin.php?page=educare-role-manager-roles&role=' . urlencode($role_key)); ?>" class="button button-small">
                                            <?php _e('Edit', 'educare-role-manager'); ?>
                                        </a>
                                        <?php if (strpos($role_key, 'educare_') === 0 && !in_array($role_key, array('educare_administrator', 'educare_teacher', 'educare_student', 'educare_parent'))) : ?>
                                            <form method="post" style="display: inline;" onsubmit="return confirm('<?php _e('Are you sure you want to delete this role?', 'educare-role-manager'); ?>');">
                                                <?php wp_nonce_field('educare_role_manager_action', 'educare_role_manager_nonce'); ?>
                                                <input type="hidden" name="action" value="delete_role">
                                                <input type="hidden" name="role_key" value="<?php echo esc_attr($role_key); ?>">
                                                <button type="submit" class="button button-small button-link-delete">
                                                    <?php _e('Delete', 'educare-role-manager'); ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="role-editor">
                    <?php if ($editing_role) : ?>
                        <h3><?php printf(__('Editing Role: %s', 'educare-role-manager'), esc_html($educare_roles[$current_role]['display_name'])); ?></h3>
                        <form method="post">
                            <?php wp_nonce_field('educare_role_manager_action', 'educare_role_manager_nonce'); ?>
                            <input type="hidden" name="action" value="update_role">
                            <input type="hidden" name="role_key" value="<?php echo esc_attr($current_role); ?>">
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('Display Name', 'educare-role-manager'); ?></th>
                                    <td>
                                        <input type="text" name="display_name" value="<?php echo esc_attr($educare_roles[$current_role]['display_name']); ?>" class="regular-text" required>
                                    </td>
                                </tr>
                            </table>

                            <h4><?php _e('Capabilities', 'educare-role-manager'); ?></h4>
                            <div class="capability-controls">
                                <div class="capability-actions">
                                    <button type="button" class="button select-all-capabilities"><?php _e('Select All', 'educare-role-manager'); ?></button>
                                    <button type="button" class="button deselect-all-capabilities"><?php _e('Deselect All', 'educare-role-manager'); ?></button>
                                    <button type="button" class="button toggle-create-caps"><?php _e('Toggle Create', 'educare-role-manager'); ?></button>
                                    <button type="button" class="button toggle-edit-caps"><?php _e('Toggle Edit', 'educare-role-manager'); ?></button>
                                    <button type="button" class="button toggle-delete-caps"><?php _e('Toggle Delete', 'educare-role-manager'); ?></button>
                                </div>
                            </div>
                            <div class="capability-groups">
                                <?php 
                                $capability_handler = new Educare_Capability_Handler();
                                $current_capabilities = $capability_handler->get_role_capability_status($current_role);
                                ?>
                                <?php foreach ($capability_groups as $group_key => $group_data) : ?>
                                    <div class="capability-group">
                                        <h5>
                                            <span class="group-toggle" data-group="<?php echo esc_attr($group_key); ?>">
                                                <?php echo esc_html($group_data['name']); ?>
                                                <span class="dashicons dashicons-arrow-down"></span>
                                            </span>
                                        </h5>
                                        <div class="capability-toggles" data-group="<?php echo esc_attr($group_key); ?>">
                                            <?php foreach ($group_data['capabilities'] as $cap_key) : ?>
                                                <?php if (isset($available_capabilities[$cap_key])) : ?>
                                                    <div class="capability-toggle-item">
                                                        <div class="toggle-switch">
                                                            <input type="checkbox" name="capabilities[]" value="<?php echo esc_attr($cap_key); ?>" 
                                                                   id="cap_<?php echo esc_attr($cap_key); ?>"
                                                                   class="capability-checkbox"
                                                                   data-capability="<?php echo esc_attr($cap_key); ?>"
                                                                   data-role="<?php echo esc_attr($current_role); ?>"
                                                                   <?php checked($current_capabilities[$cap_key] ?? false); ?>>
                                                            <label for="cap_<?php echo esc_attr($cap_key); ?>" class="switch-label">
                                                                <span class="switch-slider"></span>
                                                            </label>
                                                        </div>
                                                        <div class="capability-info">
                                                            <strong class="capability-name"><?php echo esc_html($available_capabilities[$cap_key]); ?></strong>
                                                            <small class="capability-key"><?php echo esc_html($cap_key); ?></small>
                                                        </div>
                                                        <div class="capability-status">
                                                            <span class="status-indicator <?php echo $current_capabilities[$cap_key] ? 'active' : 'inactive'; ?>">
                                                                <?php echo $current_capabilities[$cap_key] ? __('Enabled', 'educare-role-manager') : __('Disabled', 'educare-role-manager'); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <p class="submit">
                                <input type="submit" name="submit" class="button-primary" value="<?php _e('Update Role', 'educare-role-manager'); ?>">
                                <a href="<?php echo admin_url('admin.php?page=educare-role-manager-roles'); ?>" class="button">
                                    <?php _e('Cancel', 'educare-role-manager'); ?>
                                </a>
                            </p>
                        </form>
                    <?php else : ?>
                        <h3><?php _e('Create New Role', 'educare-role-manager'); ?></h3>
                        <form method="post">
                            <?php wp_nonce_field('educare_role_manager_action', 'educare_role_manager_nonce'); ?>
                            <input type="hidden" name="action" value="create_role">
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('Role Key', 'educare-role-manager'); ?></th>
                                    <td>
                                        <input type="text" name="role_key" class="regular-text" required>
                                        <p class="description"><?php _e('Unique identifier for the role (will be prefixed with "educare_").', 'educare-role-manager'); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php _e('Display Name', 'educare-role-manager'); ?></th>
                                    <td>
                                        <input type="text" name="display_name" class="regular-text" required>
                                        <p class="description"><?php _e('Human-readable name for the role.', 'educare-role-manager'); ?></p>
                                    </td>
                                </tr>
                            </table>

                            <h4><?php _e('Capabilities', 'educare-role-manager'); ?></h4>
                            <div class="capability-groups">
                                <?php foreach ($capability_groups as $group_key => $group_data) : ?>
                                    <div class="capability-group">
                                        <h5><?php echo esc_html($group_data['name']); ?></h5>
                                        <div class="capability-checkboxes">
                                            <?php foreach ($group_data['capabilities'] as $cap_key) : ?>
                                                <?php if (isset($available_capabilities[$cap_key])) : ?>
                                                    <label>
                                                        <input type="checkbox" name="capabilities[]" value="<?php echo esc_attr($cap_key); ?>">
                                                        <?php echo esc_html($available_capabilities[$cap_key]); ?>
                                                    </label>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <p class="submit">
                                <input type="submit" name="submit" class="button-primary" value="<?php _e('Create Role', 'educare-role-manager'); ?>">
                            </p>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Capabilities management page
     */
    public function capabilities_page() {
        $capability_handler = new Educare_Capability_Handler();
        $available_capabilities = $capability_handler->get_available_capabilities();
        $capability_groups = $capability_handler->get_capability_groups();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="capability-overview">
                <?php foreach ($capability_groups as $group_key => $group_data) : ?>
                    <div class="capability-group-display">
                        <h3><?php echo esc_html($group_data['name']); ?></h3>
                        <div class="capabilities-grid">
                            <?php foreach ($group_data['capabilities'] as $cap_key) : ?>
                                <?php if (isset($available_capabilities[$cap_key])) : ?>
                                    <div class="capability-item">
                                        <strong><?php echo esc_html($cap_key); ?></strong>
                                        <p><?php echo esc_html($available_capabilities[$cap_key]); ?></p>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Users page
     */
    public function users_page() {
        $role_handler = new Educare_Role_Handler();
        $educare_roles = $role_handler->get_educare_roles();
        
        // Get users with pagination
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $users_per_page = 20;
        $offset = ($paged - 1) * $users_per_page;
        
        $users = get_users(array(
            'number' => $users_per_page,
            'offset' => $offset,
            'orderby' => 'display_name',
            'order' => 'ASC'
        ));
        
        $total_users = count_users()['total_users'];
        $total_pages = ceil($total_users / $users_per_page);
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post">
                <?php wp_nonce_field('educare_role_manager_action', 'educare_role_manager_nonce'); ?>
                <input type="hidden" name="action" value="bulk_assign_roles">
                
                <div class="tablenav top">
                    <div class="alignleft actions bulkactions">
                        <select name="role_key">
                            <option value=""><?php _e('Select Role', 'educare-role-manager'); ?></option>
                            <?php foreach ($educare_roles as $role_key => $role_data) : ?>
                                <option value="<?php echo esc_attr($role_key); ?>">
                                    <?php echo esc_html($role_data['display_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="submit" class="button action" value="<?php _e('Assign Role', 'educare-role-manager'); ?>">
                    </div>
                </div>
                
                <table class="wp-list-table widefat fixed striped users">
                    <thead>
                        <tr>
                            <td class="manage-column column-cb check-column">
                                <input type="checkbox" id="cb-select-all-1">
                            </td>
                            <th><?php _e('User', 'educare-role-manager'); ?></th>
                            <th><?php _e('WordPress Role', 'educare-role-manager'); ?></th>
                            <th><?php _e('Educare Role', 'educare-role-manager'); ?></th>
                            <th><?php _e('Actions', 'educare-role-manager'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user) : ?>
                            <?php $educare_role = get_user_meta($user->ID, 'educare_role', true); ?>
                            <tr>
                                <th class="check-column">
                                    <input type="checkbox" name="user_ids[]" value="<?php echo $user->ID; ?>">
                                </th>
                                <td>
                                    <strong><?php echo esc_html($user->display_name); ?></strong><br>
                                    <small><?php echo esc_html($user->user_email); ?></small>
                                </td>
                                <td><?php echo implode(', ', $user->roles); ?></td>
                                <td>
                                    <?php if ($educare_role && isset($educare_roles[$educare_role])) : ?>
                                        <strong><?php echo esc_html($educare_roles[$educare_role]['display_name']); ?></strong>
                                    <?php else : ?>
                                        <em><?php _e('No Educare Role', 'educare-role-manager'); ?></em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->ID); ?>" class="button button-small">
                                        <?php _e('Edit User', 'educare-role-manager'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($total_pages > 1) : ?>
                    <div class="tablenav bottom">
                        <div class="tablenav-pages">
                            <?php
                            echo paginate_links(array(
                                'base' => add_query_arg('paged', '%#%'),
                                'format' => '',
                                'prev_text' => __('&laquo;'),
                                'next_text' => __('&raquo;'),
                                'total' => $total_pages,
                                'current' => $paged
                            ));
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    /**
     * Settings page
     */
    public function settings_page() {
        $settings = get_option('educare_role_manager_settings', array());
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('educare_role_manager_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Remove Roles on Uninstall', 'educare-role-manager'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="educare_role_manager_settings[remove_roles_on_uninstall]" value="1" 
                                       <?php checked(isset($settings['remove_roles_on_uninstall']) && $settings['remove_roles_on_uninstall']); ?>>
                                <?php _e('Remove all custom Educare roles when the plugin is uninstalled', 'educare-role-manager'); ?>
                            </label>
                            <p class="description"><?php _e('Warning: This will permanently delete all custom roles and their assignments.', 'educare-role-manager'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Debug Mode', 'educare-role-manager'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="educare_role_manager_settings[debug_mode]" value="1" 
                                       <?php checked(isset($settings['debug_mode']) && $settings['debug_mode']); ?>>
                                <?php _e('Enable debug logging for role and capability operations', 'educare-role-manager'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
} 