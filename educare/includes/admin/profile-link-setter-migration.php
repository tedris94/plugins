<?php
/**
 * Educare Profile Link Setter - Migration Script
 * 
 * This script migrates existing wp-login-styler settings to the new
 * educare Profile Link Setter module.
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Class Educare_Profile_Link_Setter_Migration
 * 
 * Handles migration from wp-login-styler to educare Profile Link Setter
 */
class Educare_Profile_Link_Setter_Migration {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'check_migration_status'));
        add_action('wp_ajax_migrate_wp_login_styler', array($this, 'migrate_settings'));
    }
    
    /**
     * Check if migration is needed
     */
    public function check_migration_status() {
        // Only show migration notice if wp-login-styler settings exist
        if ($this->has_wp_login_styler_settings() && !get_option('educare_profile_link_setter_migrated', false)) {
            add_action('admin_notices', array($this, 'show_migration_notice'));
        }
    }
    
    /**
     * Check if wp-login-styler settings exist
     */
    private function has_wp_login_styler_settings() {
        $settings = array(
            'wp_login_styler_logo_url',
            'wp_login_styler_fallback_logo_url',
            'wp_login_styler_custom_link_url',
            'wp_login_styler_custom_link_name',
            'wp_login_styler_add_to_menu',
            'wp_login_styler_allowed_roles',
            'wp_login_styler_hidden_admin_bar_roles'
        );
        
        foreach ($settings as $setting) {
            if (get_option($setting, false) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Show migration notice
     */
    public function show_migration_notice() {
        $current_screen = get_current_screen();
        
        // Only show on educare admin pages
        if (strpos($current_screen->id, 'educare') === false) {
            return;
        }
        
        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong>Educare Profile Link Setter:</strong> 
                We detected existing wp-login-styler settings that can be migrated to the new Profile Link Setter module. 
                <a href="#" id="migrate-wp-login-styler" class="button button-primary" style="margin-left: 10px;">
                    Migrate Settings
                </a>
                <span id="migration-status" style="margin-left: 10px;"></span>
            </p>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#migrate-wp-login-styler').on('click', function(e) {
                e.preventDefault();
                
                var button = $(this);
                var status = $('#migration-status');
                
                button.prop('disabled', true).text('Migrating...');
                status.html('<span style="color: #0073aa;">Migration in progress...</span>');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'migrate_wp_login_styler',
                        nonce: '<?php echo wp_create_nonce('educare_migrate_wp_login_styler'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            status.html('<span style="color: #28a745;">✓ Migration completed successfully!</span>');
                            button.text('Migrated').prop('disabled', true);
                            
                            // Reload page after 2 seconds to show new settings
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        } else {
                            status.html('<span style="color: #dc3545;">✗ Migration failed: ' + response.data.message + '</span>');
                            button.prop('disabled', false).text('Migrate Settings');
                        }
                    },
                    error: function() {
                        status.html('<span style="color: #dc3545;">✗ Migration failed: Network error</span>');
                        button.prop('disabled', false).text('Migrate Settings');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Migrate settings via AJAX
     */
    public function migrate_settings() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'educare_migrate_wp_login_styler')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        try {
            $this->perform_migration();
            wp_send_json_success(array('message' => 'Settings migrated successfully'));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * Perform the actual migration
     */
    private function perform_migration() {
        // Logo settings
        $logo_url = get_option('wp_login_styler_logo_url', '');
        if ($logo_url) {
            update_option('educare_profile_link_setter_logo_url', $logo_url);
        }
        
        $fallback_logo_url = get_option('wp_login_styler_fallback_logo_url', '');
        if ($fallback_logo_url) {
            update_option('educare_profile_link_setter_fallback_logo_url', $fallback_logo_url);
        }
        
        // Custom link settings
        $custom_link_url = get_option('wp_login_styler_custom_link_url', '');
        if ($custom_link_url) {
            update_option('educare_profile_link_setter_custom_link_url', $custom_link_url);
        }
        
        $custom_link_name = get_option('wp_login_styler_custom_link_name', '');
        if ($custom_link_name) {
            update_option('educare_profile_link_setter_custom_link_name', $custom_link_name);
        }
        
        $add_to_menu = get_option('wp_login_styler_add_to_menu', false);
        if ($add_to_menu) {
            update_option('educare_profile_link_setter_add_to_menu', $add_to_menu);
        }
        
        // Role settings
        $allowed_roles = get_option('wp_login_styler_allowed_roles', array());
        if (!empty($allowed_roles)) {
            update_option('educare_profile_link_setter_allowed_roles', $allowed_roles);
        }
        
        $hidden_admin_bar_roles = get_option('wp_login_styler_hidden_admin_bar_roles', array());
        if (!empty($hidden_admin_bar_roles)) {
            update_option('educare_profile_link_setter_hidden_admin_bar_roles', $hidden_admin_bar_roles);
        }
        
        // Mark migration as complete
        update_option('educare_profile_link_setter_migrated', true);
        update_option('educare_profile_link_setter_migration_date', current_time('mysql'));
        
        // Log migration
        $this->log_migration();
    }
    
    /**
     * Log migration details
     */
    private function log_migration() {
        $migration_log = array(
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'user_email' => wp_get_current_user()->user_email,
            'migrated_settings' => array(
                'logo_url' => get_option('wp_login_styler_logo_url', ''),
                'fallback_logo_url' => get_option('wp_login_styler_fallback_logo_url', ''),
                'custom_link_url' => get_option('wp_login_styler_custom_link_url', ''),
                'custom_link_name' => get_option('wp_login_styler_custom_link_name', ''),
                'add_to_menu' => get_option('wp_login_styler_add_to_menu', false),
                'allowed_roles' => get_option('wp_login_styler_allowed_roles', array()),
                'hidden_admin_bar_roles' => get_option('wp_login_styler_hidden_admin_bar_roles', array())
            )
        );
        
        update_option('educare_profile_link_setter_migration_log', $migration_log);
    }
    
    /**
     * Get migration status
     */
    public static function get_migration_status() {
        $instance = new self();
        return array(
            'migrated' => get_option('educare_profile_link_setter_migrated', false),
            'migration_date' => get_option('educare_profile_link_setter_migration_date', ''),
            'has_old_settings' => $instance->has_wp_login_styler_settings()
        );
    }
    
    /**
     * Check if wp-login-styler plugin is still active
     */
    public static function is_wp_login_styler_active() {
        return function_exists('is_plugin_active') && is_plugin_active('wp-login-styler/wp-login-styler.php');
    }
    
    /**
     * Get recommendations after migration
     */
    public static function get_migration_recommendations() {
        $recommendations = array();
        
        if (self::is_wp_login_styler_active()) {
            $recommendations[] = 'Consider deactivating the wp-login-styler plugin to avoid conflicts.';
        }
        
        if (self::get_migration_status()['migrated']) {
            $recommendations[] = 'Settings have been successfully migrated. You can now use the Profile Link Setter module.';
        }
        
        return $recommendations;
    }
}

// Initialize migration only when WordPress is fully loaded
add_action('plugins_loaded', function() {
    new Educare_Profile_Link_Setter_Migration();
});
