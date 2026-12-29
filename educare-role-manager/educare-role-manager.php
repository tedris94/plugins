<?php
/**
 * @package     Educare Role Manager
 * @version     1.0.0
 * @author      Hyperion Tech Hub (Idris Bala Usman) <u.idris@hyperiontechhub.com>
 * @copyright   GPL-2.0+
 * @link        https://github.com/tedris94/plugins/tree/main/educare-role-manager
 * @license     https://www.gnu.org/licenses/gpl-2.0.html
 * 
 * Plugin Name:     Educare Role Manager
 * Plugin URI:      https://github.com/tedris94/plugins/tree/main/educare-role-manager
 * Description:     Advanced role and capability management system for Educare plugin. Manage user permissions, create custom roles, and control access to Educare features with fine-grained control.
 * Version:         1.0.0
 * Author:          Hyperion Tech Hub (Idris Bala Usman)
 * Author URI:      https://github.com/tedris94
 * License:         GPL-2.0+
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:     educare-role-manager
 * Domain Path:     /languages
 * Requires at least: 5.0
 * Tested up to:    6.4
 * Requires PHP:    7.4
 * Requires Plugins: educare
 * Network:         false
 * 
 * Educare Role Manager is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 * 
 * Educare Role Manager is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with Educare Role Manager. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 * 
 * For support and inquiries, contact:
 * Website: https://hyperiontechhub.com
 * Email: info@hyperiontechhub.com
 * Author: u.idris@hyperiontechhub.com
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('EDUCARE_ROLE_MANAGER_VERSION', '1.0.0');
define('EDUCARE_ROLE_MANAGER_PLUGIN_FILE', __FILE__);
define('EDUCARE_ROLE_MANAGER_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('EDUCARE_ROLE_MANAGER_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('EDUCARE_ROLE_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EDUCARE_ROLE_MANAGER_INCLUDES_PATH', EDUCARE_ROLE_MANAGER_PLUGIN_PATH . 'includes/');
define('EDUCARE_ROLE_MANAGER_ASSETS_URL', EDUCARE_ROLE_MANAGER_PLUGIN_URL . 'assets/');

/**
 * Main Educare Role Manager Plugin Class
 */
class Educare_Role_Manager {

    /**
     * Plugin instance
     */
    private static $instance = null;

    /**
     * Admin instance
     */
    public $admin;

    /**
     * Role handler instance
     */
    public $role_handler;

    /**
     * Capability handler instance
     */
    public $capability_handler;

    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array('Educare_Role_Manager', 'uninstall'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Check if Educare is active
        if (!$this->is_educare_active()) {
            add_action('admin_notices', array($this, 'educare_required_notice'));
            return;
        }

        // Load text domain
        load_plugin_textdomain('educare-role-manager', false, dirname(EDUCARE_ROLE_MANAGER_PLUGIN_BASENAME) . '/languages');

        // Load dependencies
        $this->load_dependencies();

        // Initialize components
        $this->init_components();

        // Add action links
        add_filter('plugin_action_links_' . EDUCARE_ROLE_MANAGER_PLUGIN_BASENAME, array($this, 'plugin_action_links'));

        // Initialize hooks
        $this->init_hooks();
    }

    /**
     * Check if Educare plugin is active
     */
    private function is_educare_active() {
        return class_exists('Educare') || function_exists('educare_get_users_data');
    }

    /**
     * Show notice if Educare is not active
     */
    public function educare_required_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e('Educare Role Manager requires the Educare plugin to be installed and activated.', 'educare-role-manager'); ?></p>
        </div>
        <?php
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-role-handler.php';
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-capability-handler.php';
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-role-manager-admin.php';
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-role-manager-security.php';
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-role-manager-ajax.php';
        
        // Helper functions
        require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'functions.php';
    }

    /**
     * Initialize plugin components
     */
    private function init_components() {
        // Initialize security first
        new Educare_Role_Manager_Security();

        // Initialize core handlers
        $this->role_handler = new Educare_Role_Handler();
        $this->capability_handler = new Educare_Capability_Handler();

        // Initialize admin interface
        if (is_admin()) {
            $this->admin = new Educare_Role_Manager_Admin();
            new Educare_Role_Manager_Ajax();
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));

        // User profile hooks
        add_action('show_user_profile', array($this, 'show_user_role_fields'));
        add_action('edit_user_profile', array($this, 'show_user_role_fields'));
        add_action('personal_options_update', array($this, 'save_user_role_fields'));
        add_action('edit_user_profile_update', array($this, 'save_user_role_fields'));
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        // Only load on our admin pages
        if (strpos($hook, 'educare-role-manager') === false) {
            return;
        }

        wp_enqueue_style(
            'educare-role-manager-admin',
            EDUCARE_ROLE_MANAGER_ASSETS_URL . 'css/admin.css',
            array(),
            EDUCARE_ROLE_MANAGER_VERSION
        );

        wp_enqueue_script(
            'educare-role-manager-admin',
            EDUCARE_ROLE_MANAGER_ASSETS_URL . 'js/admin.js',
            array('jquery', 'wp-util'),
            EDUCARE_ROLE_MANAGER_VERSION,
            true
        );

        // Localize script
        wp_localize_script('educare-role-manager-admin', 'educareRoleManager', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('educare_role_manager_nonce'),
            'strings' => array(
                'confirm_delete' => __('Are you sure you want to delete this role? This action cannot be undone.', 'educare-role-manager'),
                'confirm_reset' => __('Are you sure you want to reset capabilities? This will restore default permissions.', 'educare-role-manager'),
                'saving' => __('Saving...', 'educare-role-manager'),
                'saved' => __('Saved!', 'educare-role-manager'),
                'error' => __('Error occurred. Please try again.', 'educare-role-manager'),
            )
        ));
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function frontend_enqueue_scripts() {
        wp_enqueue_style(
            'educare-role-manager-frontend',
            EDUCARE_ROLE_MANAGER_ASSETS_URL . 'css/frontend.css',
            array(),
            EDUCARE_ROLE_MANAGER_VERSION
        );
    }

    /**
     * Show user role fields on profile page
     */
    public function show_user_role_fields($user) {
        if (!current_user_can('manage_options')) {
            return;
        }

        $educare_roles = $this->role_handler->get_educare_roles();
        $user_educare_role = get_user_meta($user->ID, 'educare_role', true);
        ?>
        <h3><?php esc_html_e('Educare Role Management', 'educare-role-manager'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="educare_role"><?php esc_html_e('Educare Role', 'educare-role-manager'); ?></label></th>
                <td>
                    <select name="educare_role" id="educare_role">
                        <option value=""><?php esc_html_e('No Educare Role', 'educare-role-manager'); ?></option>
                        <?php foreach ($educare_roles as $role_key => $role_data) : ?>
                            <option value="<?php echo esc_attr($role_key); ?>" <?php selected($user_educare_role, $role_key); ?>>
                                <?php echo esc_html($role_data['display_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Select an Educare-specific role for this user.', 'educare-role-manager'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Save user role fields
     */
    public function save_user_role_fields($user_id) {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['educare_role'])) {
            $educare_role = sanitize_text_field($_POST['educare_role']);
            if (empty($educare_role)) {
                delete_user_meta($user_id, 'educare_role');
            } else {
                update_user_meta($user_id, 'educare_role', $educare_role);
            }
        }
    }

    /**
     * Add plugin action links
     */
    public function plugin_action_links($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=educare-role-manager'),
            __('Settings', 'educare-role-manager')
        );

        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Set plugin activation option
        add_option('educare_role_manager_activated', true);
        
        // Create default roles if they don't exist
        $this->create_default_roles();
        
        // Assign new fine-grained capabilities to existing roles
        $this->assign_fine_grained_capabilities();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Assign new fine-grained capabilities to existing roles
     */
    private function assign_fine_grained_capabilities() {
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
        
        // Get roles
        $administrator = get_role('administrator');
        
        // ONLY assign all capabilities to super administrators
        // All other roles must be granted capabilities individually through the role manager
        if ($administrator) {
            foreach (array_merge($student_capabilities, $teacher_capabilities, $marksheet_capabilities, $result_capabilities) as $capability) {
                $administrator->add_cap($capability, true);
            }
        }
        
        // Note: educare_admin, educare_class_admin, and educare_teachers do NOT get automatic access
        // These capabilities must be assigned individually through the Educare Role Manager interface
        // This ensures fine-grained control where only super admins have full access by default
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up temporary data
        delete_transient('educare_role_manager_cache');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin uninstall
     */
    public static function uninstall() {
        // Remove plugin options
        delete_option('educare_role_manager_activated');
        delete_option('educare_role_manager_version');
        delete_option('educare_role_manager_settings');

        // Remove user meta
        delete_metadata('user', 0, 'educare_role', '', true);

        // Remove custom roles (optional - user choice)
        $remove_roles = get_option('educare_role_manager_remove_roles_on_uninstall', false);
        if ($remove_roles) {
            $roles = array('educare_teacher', 'educare_student', 'educare_parent', 'educare_administrator');
            foreach ($roles as $role) {
                remove_role($role);
            }
        }

        // Clean up database
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'educare_role_manager_%'");
    }

    /**
     * Create default Educare roles
     */
    private function create_default_roles() {
        // Only create if they don't exist
        if (!get_role('educare_teacher') && class_exists('Educare_Role_Handler')) {
            require_once EDUCARE_ROLE_MANAGER_INCLUDES_PATH . 'class-educare-role-handler.php';
            $role_handler = new Educare_Role_Handler();
            $role_handler->create_default_roles();
        }
    }
}

/**
 * Initialize the plugin
 */
function educare_role_manager() {
    return Educare_Role_Manager::get_instance();
}

// Start the plugin
educare_role_manager(); 