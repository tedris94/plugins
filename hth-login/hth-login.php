<?php
/**
 * Plugin Name: HTH (Hyperion Tech Hub Login)
 * Plugin URI: https://hyperiontechhub.com
 * Description: Branded login shortcode using core wp-login.php when WP‑2FA, Loginizer Security 2FA, or the Two‑Factor plugin is active (2FA challenge + redirects). Bootstrap styling elsewhere.
 * Version: 1.1.9
 * Author: Hyperion Tech Hub
 * Author URI: https://hyperiontechhub.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hth-login
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.7
 * Requires PHP: 7.4
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('HTH_LOGIN_VERSION', '1.1.9');
define('HTH_LOGIN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HTH_LOGIN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HTH_LOGIN_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once HTH_LOGIN_PLUGIN_DIR . 'includes/class-hth-login.php';
require_once HTH_LOGIN_PLUGIN_DIR . 'includes/class-hth-login-admin.php';
require_once HTH_LOGIN_PLUGIN_DIR . 'includes/class-hth-login-shortcode.php';

/**
 * Main plugin class
 */
class HTH_Login_Plugin {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get single instance of this class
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
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Initialize plugin
        add_action('plugins_loaded', array($this, 'init'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Load text domain
        add_action('init', array($this, 'load_textdomain'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize main plugin class
        HTH_Login::get_instance();
        
        // Initialize admin if in admin area
        if (is_admin()) {
            HTH_Login_Admin::get_instance();
        }
        
        // Initialize shortcode
        HTH_Login_Shortcode::get_instance();
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_options = array(
            'primary_color' => '#6D1B72',
            'secondary_color' => '#36136D',
            'accent_color' => '#CF7088',
            'form_title' => 'Welcome Back',
            'form_subtitle' => 'Sign in to your account',
            'logo_type' => 'icon',
            'custom_logo_url' => '',
            'redirect_url' => admin_url(),
            'role_redirects' => array(
                'administrator' => admin_url(),
                'editor' => admin_url('edit.php'),
                'author' => admin_url('edit.php?post_type=post'),
                'contributor' => admin_url('edit.php?post_type=post'),
                'subscriber' => home_url('/profiles/')
            ),
            'enable_remember_me' => true,
            'enable_forgot_password' => true,
            'enable_back_to_website' => true,
            'custom_css' => '',
            'enable_animations' => true
        );
        
        add_option('hth_login_options', $default_options);
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'hth-login',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }
}

// Initialize the plugin
HTH_Login_Plugin::get_instance();
