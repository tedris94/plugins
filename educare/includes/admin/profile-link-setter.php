<?php
/**
 * Educare Profile Link Setter
 * 
 * This module consolidates the wp-login-styler functionality into the educare plugin
 * to avoid having too many unnecessary plugins.
 * 
 * @package Educare
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Class Educare_Profile_Link_Setter
 * 
 * Handles all profile link and login styling functionality
 */
class Educare_Profile_Link_Setter {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'), 20);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('login_enqueue_scripts', array($this, 'enqueue_login_assets'));
        add_action('login_init', array($this, 'wrap_login_form'));
        add_filter('authenticate', array($this, 'block_disabled_educare_login'), 30, 3);
        add_action('wp_login_failed', array($this, 'login_failed_redirect'));
        add_filter('wp_login_errors', array($this, 'suppress_login_errors'));
        add_action('admin_bar_menu', array($this, 'add_admin_bar_link'), 90);
        add_filter('plugin_action_links_' . plugin_basename(EDUCARE_DIR . 'educare.php'), array($this, 'add_settings_link'));
        add_action('template_redirect', array($this, 'check_custom_link_access'));
        add_action('init', array($this, 'remove_duplicate_logout_links'));
        add_action('wp_ajax_get_page_permalink', array($this, 'get_page_permalink'));
    }
    
    /**
     * Initialize the module
     */
    public function init() {
        // Redirect registration page
        if ($_SERVER['REQUEST_URI'] === '/wp-login.php?action=register') {
            wp_redirect(home_url());
            exit;
        }

        // Force disabled Educare users out of any existing session.
        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            if ($current_user && !empty($current_user->ID) && get_user_meta($current_user->ID, 'educare_login_disabled', true) === '1') {
                $disabled_user = $current_user->user_login;
                wp_logout();
                wp_safe_redirect(
                    add_query_arg(
                        array(
                            'login' => 'disabled',
                            'disabled_user' => $disabled_user,
                        ),
                        wp_login_url()
                    )
                );
                exit;
            }
        }
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'educare-all-students',
            __('Profile Link Setter', 'educare'),
            __('Profile Link Setter', 'educare'),
            'manage_options',
            'educare-profile-link-setter',
            array($this, 'settings_page')
        );
        
        // Add custom link to admin menu if configured
        $custom_link_url = get_option('educare_profile_link_setter_custom_link_url', '');
        $custom_link_name = get_option('educare_profile_link_setter_custom_link_name', '');
        $add_to_menu = get_option('educare_profile_link_setter_add_to_menu', false);
        $allowed_roles = get_option('educare_profile_link_setter_allowed_roles', []);
        
        if ($add_to_menu && !empty($custom_link_url) && !empty($custom_link_name)) {
            $current_user = wp_get_current_user();
            $user_roles = (array) $current_user->roles;
            
            if (!empty(array_intersect($allowed_roles, $user_roles))) {
                add_menu_page(
                    esc_html($custom_link_name),
                    esc_html($custom_link_name),
                    'read',
                    esc_url($custom_link_url),
                    '',
                    'dashicons-admin-links',
                    91
                );
            }
        }
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'educare-profile-link-setter') !== false) {
            wp_enqueue_media();
            
            // Enqueue CodeMirror for professional CSS editing
            wp_enqueue_style(
                'codemirror-css',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.css',
                array(),
                '6.65.7'
            );
            wp_enqueue_style(
                'codemirror-theme',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/theme/monokai.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            wp_enqueue_style(
                'codemirror-theme-eclipse',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/theme/eclipse.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            wp_enqueue_style(
                'codemirror-theme-neat',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/theme/neat.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            wp_enqueue_style(
                'codemirror-theme-material',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/theme/material.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            wp_enqueue_style(
                'codemirror-theme-dracula',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/theme/dracula.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            wp_enqueue_script(
                'codemirror-js',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/codemirror.min.js',
                array(),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-css-mode',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/mode/css/css.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-active-line',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/selection/active-line.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-brackets',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/edit/closebrackets.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-matchbrackets',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/edit/matchbrackets.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-fold',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/fold/foldcode.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-foldgutter',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/fold/foldgutter.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-brace-fold',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/fold/brace-fold.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-comment-fold',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/fold/comment-fold.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-search',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/search/search.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-searchcursor',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/search/searchcursor.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_script(
                'codemirror-dialog',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/dialog/dialog.min.js',
                array('codemirror-js'),
                '6.65.7',
                true
            );
            wp_enqueue_style(
                'codemirror-dialog-css',
                'https://cdnjs.cloudflare.com/ajax/libs/codemirror/6.65.7/addon/dialog/dialog.min.css',
                array('codemirror-css'),
                '6.65.7'
            );
            
            wp_enqueue_script(
                'educare-profile-link-setter-admin',
                EDUCARE_URL . 'assets/js/profile-link-setter-admin.js',
                array('jquery', 'codemirror-js'),
                '1.0.0',
                true
            );
            wp_enqueue_style(
                'educare-profile-link-setter-admin',
                EDUCARE_URL . 'assets/css/profile-link-setter-admin.css',
                array('codemirror-css'),
                '1.0.0'
            );
        }
    }
    
    /**
     * Enqueue login page assets
     */
    public function enqueue_login_assets() {
        if ('wp-login.php' === $GLOBALS['pagenow']) {
            wp_enqueue_style(
                'educare-profile-link-setter-login',
                EDUCARE_URL . 'assets/css/profile-link-setter-login.css',
                array(),
                '1.0.0'
            );
            wp_enqueue_script(
                'educare-profile-link-setter-login',
                EDUCARE_URL . 'assets/js/profile-link-setter-login.js',
                array('jquery'),
                '1.0.0',
                true
            );
            
            // Add dynamic CSS from styling options
            $this->add_dynamic_login_styles();
        }
    }
    
    /**
     * Add dynamic CSS styles to login page
     */
    public function add_dynamic_login_styles() {
        // Get styling options
        $background_color = get_option('educare_profile_link_setter_background_color', '#667eea');
        $primary_color = get_option('educare_profile_link_setter_primary_color', '#0073aa');
        $secondary_color = get_option('educare_profile_link_setter_secondary_color', '#005a87');
        $text_color = get_option('educare_profile_link_setter_text_color', '#333333');
        $border_radius = get_option('educare_profile_link_setter_border_radius', '8');
        $shadow_intensity = get_option('educare_profile_link_setter_shadow_intensity', 'medium');
        $font_family = get_option('educare_profile_link_setter_font_family', 'default');
        $button_style = get_option('educare_profile_link_setter_button_style', 'rounded');
        $input_style = get_option('educare_profile_link_setter_input_style', 'modern');
        $custom_css = get_option('educare_profile_link_setter_custom_css', '');
        
        // Generate dynamic CSS
        $dynamic_css = $this->generate_dynamic_css($background_color, $primary_color, $secondary_color, $text_color, $border_radius, $shadow_intensity, $font_family, $button_style, $input_style);
        
        // Add custom CSS
        if (!empty($custom_css)) {
            $dynamic_css .= "\n/* Custom CSS from Admin */\n" . $custom_css;
        }
        
        // Output the CSS
        if (!empty($dynamic_css)) {
            echo '<style type="text/css" id="educare-dynamic-styles">' . "\n";
            echo $dynamic_css;
            echo '</style>' . "\n";
        }
    }
    
    /**
     * Generate dynamic CSS based on styling options
     */
    private function generate_dynamic_css($bg_color, $primary_color, $secondary_color, $text_color, $border_radius, $shadow_intensity, $font_family, $button_style, $input_style) {
        $css = '';
        
        // Font family mapping
        $font_stack = $this->get_font_stack($font_family);
        
        // Shadow mapping
        $shadow_value = $this->get_shadow_value($shadow_intensity);
        
        // Generate CSS
        $css .= "/* Dynamic Styles Generated by Educare Profile Link Setter */\n";
        
        // Background color
        if ($bg_color !== '#667eea') {
            $css .= "body.login {\n";
            $css .= "    background: {$bg_color} !important;\n";
            $css .= "}\n\n";
        }
        
        // Font family
        if ($font_family !== 'default') {
            $css .= "body.login, .login form, .login form .input, .login form .button {\n";
            $css .= "    font-family: {$font_stack} !important;\n";
            $css .= "}\n\n";
        }
        
        // Text color
        if ($text_color !== '#333333') {
            $css .= ".login form label, .login form .input, .login form .button {\n";
            $css .= "    color: {$text_color} !important;\n";
            $css .= "}\n\n";
        }
        
        // Primary color for buttons and links
        if ($primary_color !== '#0073aa') {
            $css .= ".login form .submit .button, .login form input[type=\"submit\"], .login #nav a, .login #backtoblog a {\n";
            $css .= "    background-color: {$primary_color} !important;\n";
            $css .= "    border-color: {$primary_color} !important;\n";
            $css .= "}\n\n";
            
            $css .= ".login form .input:focus, .login form input[type=\"text\"]:focus, .login form input[type=\"password\"]:focus {\n";
            $css .= "    border-color: {$primary_color} !important;\n";
            $css .= "    box-shadow: 0 0 0 3px " . $this->hex_to_rgba($primary_color, 0.15) . " !important;\n";
            $css .= "}\n\n";
        }
        
        // Secondary color for hover states
        if ($secondary_color !== '#005a87') {
            $css .= ".login form .submit .button:hover, .login form input[type=\"submit\"]:hover, .login #nav a:hover, .login #backtoblog a:hover {\n";
            $css .= "    background-color: {$secondary_color} !important;\n";
            $css .= "    border-color: {$secondary_color} !important;\n";
            $css .= "}\n\n";
        }
        
        // Border radius
        if ($border_radius !== '8') {
            $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"], .login form .submit .button, .login form input[type=\"submit\"] {\n";
            $css .= "    border-radius: {$border_radius}px !important;\n";
            $css .= "}\n\n";
        }
        
        // Shadow intensity
        if ($shadow_intensity !== 'medium') {
            $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"], .login form .submit .button, .login form input[type=\"submit\"] {\n";
            $css .= "    box-shadow: {$shadow_value} !important;\n";
            $css .= "}\n\n";
        }
        
        // Button style
        $css .= $this->get_button_style_css($button_style, $primary_color, $secondary_color);
        
        // Input style
        $css .= $this->get_input_style_css($input_style, $primary_color);
        
        // Password toggle button styling
        $css .= ".wp-hide-pw {\n";
        $css .= "    background: {$primary_color} !important;\n";
        $css .= "    border-color: {$primary_color} !important;\n";
        $css .= "    color: #fff !important;\n";
        $css .= "    border-radius: " . ($border_radius - 2) . "px !important;\n";
        $css .= "}\n\n";
        
        $css .= ".wp-hide-pw:hover {\n";
        $css .= "    background: {$secondary_color} !important;\n";
        $css .= "    border-color: {$secondary_color} !important;\n";
        $css .= "}\n\n";
        
        return $css;
    }
    
    /**
     * Get font stack based on selected font
     */
    private function get_font_stack($font_family) {
        $fonts = array(
            'google-sans' => "'Google Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
            'roboto' => "'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
            'open-sans' => "'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
            'lato' => "'Lato', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
            'montserrat' => "'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
            'default' => "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, 'Helvetica Neue', sans-serif"
        );
        
        return isset($fonts[$font_family]) ? $fonts[$font_family] : $fonts['default'];
    }
    
    /**
     * Get shadow value based on intensity
     */
    private function get_shadow_value($shadow_intensity) {
        $shadows = array(
            'none' => 'none',
            'light' => '0 2px 4px rgba(0,0,0,0.1)',
            'medium' => '0 4px 8px rgba(0,0,0,0.15)',
            'heavy' => '0 8px 16px rgba(0,0,0,0.2)'
        );
        
        return isset($shadows[$shadow_intensity]) ? $shadows[$shadow_intensity] : $shadows['medium'];
    }
    
    /**
     * Get button style CSS
     */
    private function get_button_style_css($button_style, $primary_color, $secondary_color) {
        $css = '';
        
        switch ($button_style) {
            case 'square':
                $css .= ".login form .submit .button, .login form input[type=\"submit\"] {\n";
                $css .= "    border-radius: 0 !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'pill':
                $css .= ".login form .submit .button, .login form input[type=\"submit\"] {\n";
                $css .= "    border-radius: 50px !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'outline':
                $css .= ".login form .submit .button, .login form input[type=\"submit\"] {\n";
                $css .= "    background: transparent !important;\n";
                $css .= "    border: 2px solid {$primary_color} !important;\n";
                $css .= "    color: {$primary_color} !important;\n";
                $css .= "}\n\n";
                
                $css .= ".login form .submit .button:hover, .login form input[type=\"submit\"]:hover {\n";
                $css .= "    background: {$primary_color} !important;\n";
                $css .= "    color: #fff !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'gradient':
                $css .= ".login form .submit .button, .login form input[type=\"submit\"] {\n";
                $css .= "    background: linear-gradient(135deg, {$primary_color} 0%, {$secondary_color} 100%) !important;\n";
                $css .= "    border: none !important;\n";
                $css .= "}\n\n";
                break;
        }
        
        return $css;
    }
    
    /**
     * Get input style CSS
     */
    private function get_input_style_css($input_style, $primary_color) {
        $css = '';
        
        switch ($input_style) {
            case 'classic':
                $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"] {\n";
                $css .= "    border-width: 1px !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'minimal':
                $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"] {\n";
                $css .= "    border: none !important;\n";
                $css .= "    border-bottom: 2px solid {$primary_color} !important;\n";
                $css .= "    border-radius: 0 !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'bordered':
                $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"] {\n";
                $css .= "    border-width: 2px !important;\n";
                $css .= "}\n\n";
                break;
                
            case 'floating':
                $css .= ".login form .input, .login form input[type=\"text\"], .login form input[type=\"password\"] {\n";
                $css .= "    border: 1px solid #ddd !important;\n";
                $css .= "    background-color: #f8f9fa !important;\n";
                $css .= "}\n\n";
                break;
        }
        
        return $css;
    }
    
    /**
     * Convert hex color to rgba
     */
    private function hex_to_rgba($hex, $alpha) {
        $hex = str_replace('#', '', $hex);
        
        if (strlen($hex) == 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } else {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        }
        
        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }
    
    /**
     * Wrap login form with custom styling
     */
    public function wrap_login_form() {
        add_action('login_header', array($this, 'display_login_message'), 0);
        add_action('login_header', array($this, 'add_login_logo'), 0);
        add_action('login_footer', array($this, 'close_login_container'), 999);
    }
    
    /**
     * Display dynamic login message
     */
    public function display_login_message() {
        $message = '';
        
        if (isset($_GET['login']) && $_GET['login'] === 'failed') {
            $message = __('Invalid username or password. Please try again.', 'educare');
        } elseif (isset($_GET['login']) && $_GET['login'] === 'disabled') {
            $disabled_user = isset($_GET['disabled_user']) ? sanitize_user(wp_unslash($_GET['disabled_user']), true) : '';
            if (!empty($disabled_user)) {
                /* translators: %s is the attempted login username */
                $message = sprintf(__('%s has left the school hence, login disabled!', 'educare'), $disabled_user);
            } else {
                $message = __('This account has left the school hence, login disabled!', 'educare');
            }
        } elseif (isset($_GET['registration']) && $_GET['registration'] === 'disabled') {
            $message = __('Registration is currently disabled.', 'educare');
        } elseif (isset($_GET['checkemail']) && $_GET['checkemail'] === 'confirm') {
            $message = __('Check your email for confirmation instructions.', 'educare');
        } elseif (isset($_GET['loggedout'])) {
            $message = __('You have been successfully logged out.', 'educare');
        } elseif (isset($_GET['action']) && $_GET['action'] === 'lostpassword') {
            $message = __('Password reset instructions have been sent to your email.', 'educare');
        }
        
        if ($message) {
            echo '<div class="educare-login-message">';
            echo esc_html($message);
            echo '<button class="dismiss-message" onclick="dismissMessage()">×</button>';
            echo '</div>';
        }
    }
    
    /**
     * Add login logo
     */
    public function add_login_logo() {
        $primary_logo_url = get_option('educare_profile_link_setter_logo_url', '');
        $fallback_logo_url = get_option('educare_profile_link_setter_fallback_logo_url', '');
        
        $logo_url = !empty($primary_logo_url) ? $primary_logo_url : $fallback_logo_url;
        
        if (empty($logo_url)) {
            $logo_url = EDUCARE_URL . 'assets/img/default-logo.png';
        }
        
        echo '<div class="educare-login-container">';
        echo '<div class="educare-login-logo">';
        if (!empty($logo_url)) {
            echo '<img src="' . esc_url($logo_url) . '" alt="Site Logo">';
        } else {
            echo '<p>' . __('No logo set', 'educare') . '</p>';
        }
        echo '</div>';
    }
    
    /**
     * Close login container
     */
    public function close_login_container() {
        echo '</div>';
    }
    
    /**
     * Redirect on login failure
     */
    public function login_failed_redirect($username) {
        $referrer = wp_get_referer();
        
        if (!$referrer) {
            return;
        }

        $user_login = $this->resolve_wp_user_login($username);
        if (!empty($user_login)) {
            $wp_user = get_user_by('login', $user_login);
            if ($wp_user && get_user_meta($wp_user->ID, 'educare_login_disabled', true) === '1') {
                $target_url = add_query_arg(
                    array(
                        'login' => 'disabled',
                        'disabled_user' => $wp_user->user_login,
                    ),
                    $referrer
                );
                wp_redirect($target_url);
                exit;
            }
        }

        if (!strstr($referrer, 'login=failed')) {
            $target_url = add_query_arg('login', 'failed', $referrer);
            wp_redirect($target_url);
            exit;
        }
    }

    /**
     * Stop authentication for users explicitly disabled in Educare.
     */
    public function block_disabled_educare_login($user, $username, $password) {
        if (is_wp_error($user)) {
            return $user;
        }

        if (!is_string($username) || $username === '') {
            return $user;
        }

        $user_login = $this->resolve_wp_user_login($username);
        if (empty($user_login)) {
            return $user;
        }

        $wp_user = get_user_by('login', $user_login);
        if (!$wp_user) {
            return $user;
        }

        if (get_user_meta($wp_user->ID, 'educare_login_disabled', true) === '1') {
            return new WP_Error(
                'educare_login_disabled',
                sprintf(__('%s has left the school hence, login disabled!', 'educare'), $wp_user->user_login)
            );
        }

        return $user;
    }

    /**
     * Resolve attempted identifier to actual wp user_login.
     */
    private function resolve_wp_user_login($username) {
        $username = sanitize_text_field(wp_unslash($username));
        if ($username === '') {
            return '';
        }

        $user = get_user_by('login', $username);
        if ($user) {
            return $user->user_login;
        }

        if (is_email($username)) {
            $user = get_user_by('email', $username);
            if ($user) {
                return $user->user_login;
            }
        }

        return '';
    }
    
    /**
     * Suppress default login errors
     */
    public function suppress_login_errors($errors) {
        $errors->errors = [];
        $errors->error_data = [];
        return $errors;
    }
    
    /**
     * Add admin bar link
     */
    public function add_admin_bar_link($wp_admin_bar) {
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        $hidden_roles = get_option('educare_profile_link_setter_hidden_admin_bar_roles', []);
        
        if (!empty($hidden_roles) && array_intersect($user_roles, $hidden_roles)) {
            return;
        }
        
        $args = array(
            'id' => 'educare-profile-link-setter',
            'title' => __('Profile Link Setter', 'educare'),
            'href' => admin_url('admin.php?page=educare-profile-link-setter'),
        );
        $wp_admin_bar->add_node($args);
    }
    
    /**
     * Add settings link to plugins page
     */
    public function add_settings_link($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=educare-profile-link-setter') . '">' . __('Settings', 'educare') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
    
    /**
     * Check custom link access
     */
    public function check_custom_link_access() {
        if (is_admin()) {
            return;
        }
        
        $custom_link_url = get_option('educare_profile_link_setter_custom_link_url', '');
        if (empty($custom_link_url)) {
            return;
        }
        
        $current_url = home_url(add_query_arg(array(), $GLOBALS['wp']->request));
        $custom_link_path = parse_url($custom_link_url, PHP_URL_PATH);
        $current_path = parse_url($current_url, PHP_URL_PATH);
        // Normalize so /profiles and /profiles/ match stored custom URL.
        $norm = function ($path) {
            if (!is_string($path) || $path === '') {
                return '';
            }
            return untrailingslashit('/' . trim($path, '/'));
        };
        $custom_link_path = $norm($custom_link_path);
        $current_path = $norm($current_path);

        if ($custom_link_path !== $current_path) {
            return;
        }

        // Not logged in: send to login instead of wp_die (misreads as "wrong role" after password reset / expired session).
        if (!is_user_logged_in()) {
            $req = ( isset( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->request ) ) ? $GLOBALS['wp']->request : '';
            wp_safe_redirect( wp_login_url( home_url( add_query_arg( array(), $req ) ) ) );
            exit;
        }

        $allowed_roles = get_option('educare_profile_link_setter_allowed_roles', []);
        if (!empty($allowed_roles)) {
            $current_user = wp_get_current_user();
            $user_roles = (array) $current_user->roles;

            if (!array_intersect($allowed_roles, $user_roles)) {
                wp_die(
                    __('You do not have sufficient permissions to access this page.', 'educare'),
                    __('Access Denied', 'educare'),
                    array('response' => 403)
                );
            }
        }
    }
    
    /**
     * Remove duplicate logout links
     */
    public function remove_duplicate_logout_links() {
        $menus = wp_get_nav_menus();
        
        foreach ($menus as $menu) {
            $menu_items = wp_get_nav_menu_items($menu);
            
            if ($menu_items) {
                foreach ($menu_items as $item) {
                    $logout_url = wp_logout_url(home_url());
                    
                    if ($item->type === 'custom' && $item->url === $logout_url) {
                        wp_delete_post($item->ID, true);
                    }
                }
            }
        }
    }
    
    /**
     * Get page permalink via AJAX
     */
    public function get_page_permalink() {
        if (!current_user_can('manage_options') || !isset($_POST['page_id'])) {
            wp_send_json_error(array('message' => __('Unauthorized or invalid request', 'educare')));
        }
        
        $page_id = intval($_POST['page_id']);
        $page = get_post($page_id);
        
        if ($page) {
            wp_send_json_success(array(
                'permalink' => get_permalink($page_id),
                'title'     => $page->post_title,
            ));
        } else {
            wp_send_json_error(array('message' => __('Invalid page ID or page not found', 'educare')));
        }
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Educare Profile Link Setter', 'educare'); ?></h1>
            
            <!-- Debug Info -->
            <div class="notice notice-info">
                <p><strong><?php _e('Debug Info:', 'educare'); ?></strong> <?php _e('If collapsible sections are not working, check the browser console for JavaScript errors.', 'educare'); ?></p>
            </div>
            
            <!-- Logo Upload Settings -->
            <div class="educare-settings-section">
                <div class="educare-section-header" data-section="logo">
                    <h2><span class="dashicons dashicons-admin-customizer"></span> <?php _e('Logo Upload Settings', 'educare'); ?></h2>
                    <span class="educare-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                </div>
                <div class="educare-section-content" id="logo-section">
                    <form method="post" action="options.php" enctype="multipart/form-data">
                        <?php
                        settings_fields('educare_profile_link_setter_logo_options_group');
                        do_settings_sections('educare-profile-link-setter-logo');
                        submit_button(__('Save Logo Settings', 'educare'));
                        ?>
                    </form>
                </div>
            </div>
            
            <!-- Login Page Styling Settings -->
            <div class="educare-settings-section">
                <div class="educare-section-header" data-section="styling">
                    <h2><span class="dashicons dashicons-art"></span> <?php _e('Login Page Styling', 'educare'); ?></h2>
                    <span class="educare-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                </div>
                <div class="educare-section-content" id="styling-section">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields('educare_profile_link_setter_styling_options_group');
                        do_settings_sections('educare-profile-link-setter-styling');
                        submit_button(__('Save Styling Settings', 'educare'));
                        ?>
                    </form>
                </div>
            </div>
            
            <!-- Custom Links Settings -->
            <div class="educare-settings-section">
                <div class="educare-section-header" data-section="links">
                    <h2><span class="dashicons dashicons-admin-links"></span> <?php _e('Custom Link Settings', 'educare'); ?></h2>
                    <span class="educare-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                </div>
                <div class="educare-section-content" id="links-section">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields('educare_profile_link_setter_link_options_group');
                        do_settings_sections('educare-profile-link-setter-links');
                        submit_button(__('Save Custom Link Settings', 'educare'));
                        ?>
                    </form>
                </div>
            </div>
            
            <!-- Admin NavBar Link Settings -->
            <div class="educare-settings-section">
                <div class="educare-section-header" data-section="navbar">
                    <h2><span class="dashicons dashicons-admin-tools"></span> <?php _e('Admin NavBar Link Settings', 'educare'); ?></h2>
                    <span class="educare-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                </div>
                <div class="educare-section-content" id="navbar-section">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields('educare_profile_link_setter_navbar_options_group');
                        do_settings_sections('educare-profile-link-setter-navbar');
                        submit_button(__('Save Admin NavBar Link Settings', 'educare'));
                        ?>
                    </form>
                </div>
            </div>
            
            <!-- CSS Selectors Reference -->
            <div class="educare-settings-section">
                <div class="educare-section-header" data-section="selectors">
                    <h2><span class="dashicons dashicons-editor-code"></span> <?php _e('CSS Selectors Reference', 'educare'); ?></h2>
                    <span class="educare-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                </div>
                <div class="educare-section-content" id="selectors-section">
                    <div class="css-selectors-reference">
                        <h3><?php _e('WordPress Login Page CSS Selectors', 'educare'); ?></h3>
                        <p><?php _e('Use these CSS selectors in the Custom CSS field above to target specific elements:', 'educare'); ?></p>
                        
                        <div class="selectors-grid">
                            <div class="selector-group">
                                <h4><?php _e('Main Container Elements', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>body.login</code></td><td><?php _e('Main login page body', 'educare'); ?></td></tr>
                                    <tr><td><code>#login</code></td><td><?php _e('Main login container', 'educare'); ?></td></tr>
                                    <tr><td><code>.login h1</code></td><td><?php _e('WordPress logo/title', 'educare'); ?></td></tr>
                                    <tr><td><code>.login h1 a</code></td><td><?php _e('WordPress logo link', 'educare'); ?></td></tr>
                                </table>
                            </div>
                            
                            <div class="selector-group">
                                <h4><?php _e('Form Elements', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>.login form</code></td><td><?php _e('Login form container', 'educare'); ?></td></tr>
                                    <tr><td><code>.login form .input</code></td><td><?php _e('Input fields (username/password)', 'educare'); ?></td></tr>
                                    <tr><td><code>.login form input[type="text"]</code></td><td><?php _e('Username field', 'educare'); ?></td></tr>
                                    <tr><td><code>.login form input[type="password"]</code></td><td><?php _e('Password field', 'educare'); ?></td></tr>
                                    <tr><td><code>.login form input[type="submit"]</code></td><td><?php _e('Submit button', 'educare'); ?></td></tr>
                                    <tr><td><code>.login form .submit .button</code></td><td><?php _e('Submit button (alternative)', 'educare'); ?></td></tr>
                                </table>
                            </div>
                            
                            <div class="selector-group">
                                <h4><?php _e('Password Toggle Button', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>.wp-hide-pw</code></td><td><?php _e('Password visibility toggle button', 'educare'); ?></td></tr>
                                    <tr><td><code>.wp-hide-pw .dashicons</code></td><td><?php _e('Toggle button icon', 'educare'); ?></td></tr>
                                    <tr><td><code>.user-pass-wrap</code></td><td><?php _e('Password field container', 'educare'); ?></td></tr>
                                </table>
                            </div>
                            
                            <div class="selector-group">
                                <h4><?php _e('Checkbox & Links', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>.login .forgetmenot</code></td><td><?php _e('Remember me checkbox container', 'educare'); ?></td></tr>
                                    <tr><td><code>.login .forgetmenot input[type="checkbox"]</code></td><td><?php _e('Remember me checkbox', 'educare'); ?></td></tr>
                                    <tr><td><code>.login .forgetmenot label</code></td><td><?php _e('Remember me label', 'educare'); ?></td></tr>
                                    <tr><td><code>.login #nav</code></td><td><?php _e('Navigation links container', 'educare'); ?></td></tr>
                                    <tr><td><code>.login #backtoblog</code></td><td><?php _e('Back to blog link', 'educare'); ?></td></tr>
                                </table>
                            </div>
                            
                            <div class="selector-group">
                                <h4><?php _e('Messages & Errors', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>#login_error</code></td><td><?php _e('Login error message', 'educare'); ?></td></tr>
                                    <tr><td><code>.login .message</code></td><td><?php _e('Success/info messages', 'educare'); ?></td></tr>
                                    <tr><td><code>.educare-login-message</code></td><td><?php _e('Custom educare messages', 'educare'); ?></td></tr>
                                </table>
                            </div>
                            
                            <div class="selector-group">
                                <h4><?php _e('Custom Educare Elements', 'educare'); ?></h4>
                                <table class="selectors-table">
                                    <tr><td><code>.educare-login-container</code></td><td><?php _e('Custom login container', 'educare'); ?></td></tr>
                                    <tr><td><code>.educare-login-logo</code></td><td><?php _e('Custom logo container', 'educare'); ?></td></tr>
                                    <tr><td><code>.educare-login-logo img</code></td><td><?php _e('Custom logo image', 'educare'); ?></td></tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="css-examples">
                            <h4><?php _e('Example CSS Usage', 'educare'); ?></h4>
                            <div class="example-code">
                                <p><strong><?php _e('Change button colors:', 'educare'); ?></strong></p>
                                <pre><code>.login form .submit .button {
    background: #your-color !important;
    border-color: #your-color !important;
}</code></pre>
                                
                                <p><strong><?php _e('Style input fields:', 'educare'); ?></strong></p>
                                <pre><code>.login form .input {
    border: 2px solid #your-color !important;
    border-radius: 8px !important;
}</code></pre>
                                
                                <p><strong><?php _e('Customize password toggle:', 'educare'); ?></strong></p>
                                <pre><code>.wp-hide-pw {
    background: #your-color !important;
    border-color: #your-color !important;
}</code></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Inline JavaScript for Collapsible Functionality -->
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Enhanced collapsible functionality
            function initializeCollapsibleSections() {
                var $headers = $('.educare-section-header');
                
                $headers.off('click').on('click', function(e) {
                    // Don't trigger if clicking on form elements inside the header
                    if ($(e.target).is('input, select, button, textarea, a')) {
                        return;
                    }
                    
                    var section = $(this);
                    var content = section.next('.educare-section-content');
                    var icon = section.find('.educare-toggle-icon');
                    
                    if (section.hasClass('collapsed')) {
                        // Expand section
                        section.removeClass('collapsed');
                        content.slideDown(300);
                        icon.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                    } else {
                        // Collapse section
                        section.addClass('collapsed');
                        content.slideUp(300);
                        icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
                    }
                });
            }
            
            // Initialize collapsible sections
            initializeCollapsibleSections();
            
            // Add expand/collapse all buttons if they don't exist
            if ($('.expand-all-btn').length === 0) {
                var $expandBtn = $('<button type="button" class="button button-secondary expand-all-btn" style="margin-bottom: 20px; margin-right: 10px;">Expand All Sections</button>');
                var $collapseBtn = $('<button type="button" class="button button-secondary collapse-all-btn" style="margin-bottom: 20px;">Collapse All Sections</button>');
                
                $('.educare-settings-section:first').before($expandBtn);
                $('.expand-all-btn').after($collapseBtn);
                
                $('.expand-all-btn').on('click', function() {
                    $('.educare-section-header').removeClass('collapsed');
                    $('.educare-section-content').slideDown(300);
                    $('.educare-toggle-icon').removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                });
                
                $('.collapse-all-btn').on('click', function() {
                    $('.educare-section-header').addClass('collapsed');
                    $('.educare-section-content').slideUp(300);
                    $('.educare-toggle-icon').removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
                });
            }
            
            // Set initial state - all sections expanded by default
            $('.educare-section-header').removeClass('collapsed');
            $('.educare-section-content').show();
            $('.educare-toggle-icon').removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
            
            // Re-initialize after any dynamic content changes
            $(document).on('DOMNodeInserted', function() {
                if ($('.educare-section-header').length > 0) {
                    initializeCollapsibleSections();
                }
            });
            
            // Ensure sections work after page load
            setTimeout(function() {
                initializeCollapsibleSections();
            }, 1000);
        });
        </script>
        
        <style type="text/css">
        .css-editor-container {
            margin: 20px 0;
        }
        
        .css-editor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .css-editor-header h4 {
            margin: 0;
            color: #333;
        }
        
        .css-editor-controls {
            display: flex;
            gap: 10px;
        }
        
        .css-editor-controls .button {
            font-size: 12px;
            padding: 5px 10px;
            height: auto;
        }
        
        .css-editor-footer {
            margin-top: 15px;
            padding: 15px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .css-editor-footer .description {
            margin: 5px 0;
            font-size: 13px;
        }
        
        .css-editor-footer code {
            background: #fff;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        /* CodeMirror customizations */
        .CodeMirror {
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 14px;
            border-radius: 4px;
        }
        
        .CodeMirror-gutters {
            background: #f5f5f5;
            border-right: 1px solid #ddd;
        }
        
        .CodeMirror-linenumber {
            color: #999;
            font-size: 12px;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .css-editor-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .css-editor-controls {
                flex-wrap: wrap;
            }
            
            #css-editor {
                height: 400px;
            }
        }
        </style>
        <?php
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // Logo Upload Settings
        register_setting('educare_profile_link_setter_logo_options_group', 'educare_profile_link_setter_logo_url');
        register_setting('educare_profile_link_setter_logo_options_group', 'educare_profile_link_setter_fallback_logo_url');
        
        add_settings_section(
            'educare_profile_link_setter_logo_section',
            __('Logo Upload Settings', 'educare'),
            null,
            'educare-profile-link-setter-logo'
        );
        
        add_settings_field(
            'logo_upload_field',
            __('Upload Logo', 'educare'),
            array($this, 'logo_upload_field'),
            'educare-profile-link-setter-logo',
            'educare_profile_link_setter_logo_section'
        );
        
        add_settings_field(
            'fallback_logo_upload_field',
            __('Upload Fallback Logo', 'educare'),
            array($this, 'fallback_logo_upload_field'),
            'educare-profile-link-setter-logo',
            'educare_profile_link_setter_logo_section'
        );
        
        // Custom Link Settings
        register_setting('educare_profile_link_setter_link_options_group', 'educare_profile_link_setter_custom_link_url');
        register_setting('educare_profile_link_setter_link_options_group', 'educare_profile_link_setter_custom_link_name');
        register_setting('educare_profile_link_setter_link_options_group', 'educare_profile_link_setter_add_to_menu');
        register_setting('educare_profile_link_setter_link_options_group', 'educare_profile_link_setter_selected_page');
        register_setting('educare_profile_link_setter_link_options_group', 'educare_profile_link_setter_allowed_roles');
        
        add_settings_section(
            'educare_profile_link_setter_link_section',
            __('Custom Link Settings', 'educare'),
            null,
            'educare-profile-link-setter-links'
        );
        
        add_settings_field(
            'page_selector_field',
            __('Select Existing Page', 'educare'),
            array($this, 'page_selector_field'),
            'educare-profile-link-setter-links',
            'educare_profile_link_setter_link_section'
        );
        
        add_settings_field(
            'custom_link_name_field',
            __('Custom Link Name', 'educare'),
            array($this, 'custom_link_name_field'),
            'educare-profile-link-setter-links',
            'educare_profile_link_setter_link_section'
        );
        
        add_settings_field(
            'custom_link_url_field',
            __('Custom Link URL', 'educare'),
            array($this, 'custom_link_url_field'),
            'educare-profile-link-setter-links',
            'educare_profile_link_setter_link_section'
        );
        
        add_settings_field(
            'add_to_menu_field',
            __('Add Custom Link to Admin Menu', 'educare'),
            array($this, 'add_to_menu_field'),
            'educare-profile-link-setter-links',
            'educare_profile_link_setter_link_section'
        );
        
        add_settings_field(
            'allowed_roles_field',
            __('Allowed Roles for Custom Link', 'educare'),
            array($this, 'allowed_roles_field'),
            'educare-profile-link-setter-links',
            'educare_profile_link_setter_link_section'
        );
        
        // Admin NavBar Settings
        register_setting('educare_profile_link_setter_navbar_options_group', 'educare_profile_link_setter_hidden_admin_bar_roles', array(
            'type' => 'array',
            'sanitize_callback' => function ($roles) {
                return is_array($roles) ? array_map('sanitize_text_field', (array) $roles) : [];
            },
            'default' => [],
        ));
        
        add_settings_section(
            'educare_profile_link_setter_navbar_section',
            __('Hide Admin NavBar Link', 'educare'),
            null,
            'educare-profile-link-setter-navbar'
        );
        
        add_settings_field(
            'hidden_admin_bar_roles_field',
            __('Hide Admin Bar Link for Selected Roles', 'educare'),
            array($this, 'hidden_admin_bar_roles_field'),
            'educare-profile-link-setter-navbar',
            'educare_profile_link_setter_navbar_section'
        );
        
        // Login Page Styling Settings
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_background_color');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_primary_color');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_secondary_color');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_text_color');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_border_radius');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_shadow_intensity');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_font_family');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_button_style');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_input_style');
        register_setting('educare_profile_link_setter_styling_options_group', 'educare_profile_link_setter_custom_css');
        
        add_settings_section(
            'educare_profile_link_setter_styling_section',
            __('Login Page Styling Options', 'educare'),
            array($this, 'styling_section_description'),
            'educare-profile-link-setter-styling'
        );
        
        add_settings_field(
            'background_color_field',
            __('Background Color', 'educare'),
            array($this, 'background_color_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'primary_color_field',
            __('Primary Color (Buttons, Links)', 'educare'),
            array($this, 'primary_color_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'secondary_color_field',
            __('Secondary Color (Hover States)', 'educare'),
            array($this, 'secondary_color_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'text_color_field',
            __('Text Color', 'educare'),
            array($this, 'text_color_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'border_radius_field',
            __('Border Radius', 'educare'),
            array($this, 'border_radius_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'shadow_intensity_field',
            __('Shadow Intensity', 'educare'),
            array($this, 'shadow_intensity_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'font_family_field',
            __('Font Family', 'educare'),
            array($this, 'font_family_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'button_style_field',
            __('Button Style', 'educare'),
            array($this, 'button_style_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'input_style_field',
            __('Input Field Style', 'educare'),
            array($this, 'input_style_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
        
        add_settings_field(
            'custom_css_field',
            __('Custom CSS', 'educare'),
            array($this, 'custom_css_field'),
            'educare-profile-link-setter-styling',
            'educare_profile_link_setter_styling_section'
        );
    }
    
    /**
     * Logo upload field
     */
    public function logo_upload_field() {
        $logo_url = get_option('educare_profile_link_setter_logo_url', '');
        ?>
        <input type="text" name="educare_profile_link_setter_logo_url" id="educare_profile_link_setter_logo_url"
               value="<?php echo esc_url($logo_url); ?>" style="width: 80%;" />
        <input type="button" class="button upload-logo-button" value="<?php _e('Upload Logo', 'educare'); ?>" />
        <?php
    }
    
    /**
     * Fallback logo upload field
     */
    public function fallback_logo_upload_field() {
        $fallback_logo_url = get_option('educare_profile_link_setter_fallback_logo_url', '');
        ?>
        <input type="text" name="educare_profile_link_setter_fallback_logo_url" id="educare_profile_link_setter_fallback_logo_url"
               value="<?php echo esc_url($fallback_logo_url); ?>" style="width: 80%;" />
        <input type="button" class="button upload-fallback-logo-button" value="<?php _e('Upload Fallback Logo', 'educare'); ?>" />
        <?php
    }
    
    /**
     * Page selector field
     */
    public function page_selector_field() {
        $selected_page_id = get_option('educare_profile_link_setter_selected_page', '');
        $pages = get_pages();
        
        echo '<select name="educare_profile_link_setter_selected_page" id="educare_profile_link_setter_selected_page" style="width: 80%;">';
        echo '<option value="">-- ' . __('Select a Page', 'educare') . ' --</option>';
        foreach ($pages as $page) {
            echo '<option value="' . esc_attr($page->ID) . '" ' . selected($page->ID, $selected_page_id, false) . '>';
            echo esc_html($page->post_title);
            echo '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Selecting a page will automatically populate the Custom Link URL field with the page\'s permalink.', 'educare') . '</p>';
    }
    
    /**
     * Custom link name field
     */
    public function custom_link_name_field() {
        $name = get_option('educare_profile_link_setter_custom_link_name', '');
        echo '<input type="text" name="educare_profile_link_setter_custom_link_name" value="' . esc_attr($name) . '" style="width: 80%;" />';
    }
    
    /**
     * Custom link URL field
     */
    public function custom_link_url_field() {
        $url = get_option('educare_profile_link_setter_custom_link_url', '');
        echo '<input type="text" name="educare_profile_link_setter_custom_link_url" value="' . esc_url($url) . '" style="width: 80%;" />';
    }
    
    /**
     * Add to menu field
     */
    public function add_to_menu_field() {
        $checked = get_option('educare_profile_link_setter_add_to_menu', false);
        echo '<input type="checkbox" name="educare_profile_link_setter_add_to_menu" value="1" ' . checked(1, $checked, false) . ' />';
    }
    
    /**
     * Allowed roles field
     */
    public function allowed_roles_field() {
        $allowed_roles = get_option('educare_profile_link_setter_allowed_roles', []);
        $roles = wp_roles()->roles;
        
        foreach ($roles as $role => $details) {
            $checked = in_array($role, (array) $allowed_roles);
            echo '<label>';
            echo '<input type="checkbox" name="educare_profile_link_setter_allowed_roles[]" value="' . esc_attr($role) . '" ' . checked($checked, true, false) . ' />';
            echo ' ' . esc_html($details['name']);
            echo '</label><br>';
        }
    }
    
    /**
     * Hidden admin bar roles field
     */
    public function hidden_admin_bar_roles_field() {
        $hidden_roles = get_option('educare_profile_link_setter_hidden_admin_bar_roles', []);
        $roles = wp_roles()->roles;
        
        foreach ($roles as $role => $details) {
            $checked = in_array($role, (array) $hidden_roles);
            echo '<label>';
            echo '<input type="checkbox" name="educare_profile_link_setter_hidden_admin_bar_roles[]" value="' . esc_attr($role) . '" ' . checked($checked, true, false) . ' />';
            echo ' ' . esc_html($details['name']);
            echo '</label><br>';
        }
    }
    
    /**
     * Styling section description
     */
    public function styling_section_description() {
        echo '<p>' . __('Customize the appearance of your WordPress login page. These settings will override the default styling.', 'educare') . '</p>';
    }
    
    /**
     * Background color field
     */
    public function background_color_field() {
        $color = get_option('educare_profile_link_setter_background_color', '#667eea');
        echo '<input type="color" name="educare_profile_link_setter_background_color" value="' . esc_attr($color) . '" />';
        echo '<p class="description">' . __('Choose the background color for the login page.', 'educare') . '</p>';
    }
    
    /**
     * Primary color field
     */
    public function primary_color_field() {
        $color = get_option('educare_profile_link_setter_primary_color', '#0073aa');
        echo '<input type="color" name="educare_profile_link_setter_primary_color" value="' . esc_attr($color) . '" />';
        echo '<p class="description">' . __('Primary color for buttons, links, and focus states.', 'educare') . '</p>';
    }
    
    /**
     * Secondary color field
     */
    public function secondary_color_field() {
        $color = get_option('educare_profile_link_setter_secondary_color', '#005a87');
        echo '<input type="color" name="educare_profile_link_setter_secondary_color" value="' . esc_attr($color) . '" />';
        echo '<p class="description">' . __('Secondary color for hover states and secondary elements.', 'educare') . '</p>';
    }
    
    /**
     * Text color field
     */
    public function text_color_field() {
        $color = get_option('educare_profile_link_setter_text_color', '#333333');
        echo '<input type="color" name="educare_profile_link_setter_text_color" value="' . esc_attr($color) . '" />';
        echo '<p class="description">' . __('Color for text elements on the login page.', 'educare') . '</p>';
    }
    
    /**
     * Border radius field
     */
    public function border_radius_field() {
        $radius = get_option('educare_profile_link_setter_border_radius', '8');
        echo '<input type="range" name="educare_profile_link_setter_border_radius" min="0" max="20" value="' . esc_attr($radius) . '" />';
        echo '<span class="radius-value">' . esc_html($radius) . 'px</span>';
        echo '<p class="description">' . __('Adjust the border radius for form elements (0-20px).', 'educare') . '</p>';
    }
    
    /**
     * Shadow intensity field
     */
    public function shadow_intensity_field() {
        $intensity = get_option('educare_profile_link_setter_shadow_intensity', 'medium');
        $options = array(
            'none' => __('None', 'educare'),
            'light' => __('Light', 'educare'),
            'medium' => __('Medium', 'educare'),
            'heavy' => __('Heavy', 'educare')
        );
        
        echo '<select name="educare_profile_link_setter_shadow_intensity">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($value, $intensity, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Choose the shadow intensity for form elements.', 'educare') . '</p>';
    }
    
    /**
     * Font family field
     */
    public function font_family_field() {
        $font = get_option('educare_profile_link_setter_font_family', 'default');
        $options = array(
            'default' => __('Default (System Fonts)', 'educare'),
            'google-sans' => __('Google Sans', 'educare'),
            'roboto' => __('Roboto', 'educare'),
            'open-sans' => __('Open Sans', 'educare'),
            'lato' => __('Lato', 'educare'),
            'montserrat' => __('Montserrat', 'educare')
        );
        
        echo '<select name="educare_profile_link_setter_font_family">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($value, $font, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Choose the font family for the login page.', 'educare') . '</p>';
    }
    
    /**
     * Button style field
     */
    public function button_style_field() {
        $style = get_option('educare_profile_link_setter_button_style', 'rounded');
        $options = array(
            'rounded' => __('Rounded', 'educare'),
            'square' => __('Square', 'educare'),
            'pill' => __('Pill', 'educare'),
            'outline' => __('Outline', 'educare'),
            'gradient' => __('Gradient', 'educare')
        );
        
        echo '<select name="educare_profile_link_setter_button_style">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($value, $style, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Choose the button style for the login form.', 'educare') . '</p>';
    }
    
    /**
     * Input style field
     */
    public function input_style_field() {
        $style = get_option('educare_profile_link_setter_input_style', 'modern');
        $options = array(
            'modern' => __('Modern', 'educare'),
            'classic' => __('Classic', 'educare'),
            'minimal' => __('Minimal', 'educare'),
            'bordered' => __('Bordered', 'educare'),
            'floating' => __('Floating Labels', 'educare')
        );
        
        echo '<select name="educare_profile_link_setter_input_style">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($value, $style, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('Choose the input field style for the login form.', 'educare') . '</p>';
    }
    
    /**
     * Custom CSS field with CodeMirror Editor
     */
    public function custom_css_field() {
        $css = get_option('educare_profile_link_setter_custom_css', '');
        ?>
        <div class="css-editor-container">
            <div class="css-editor-header">
                <h4><?php _e('Professional CSS Editor', 'educare'); ?></h4>
                <div class="css-editor-controls">
                    <button type="button" class="button button-secondary" id="css-expand-all"><?php _e('Expand All', 'educare'); ?></button>
                    <button type="button" class="button button-secondary" id="css-collapse-all"><?php _e('Collapse All', 'educare'); ?></button>
                    <button type="button" class="button button-secondary" id="css-format"><?php _e('Format CSS', 'educare'); ?></button>
                    <button type="button" class="button button-secondary" id="css-clear"><?php _e('Clear', 'educare'); ?></button>
                </div>
            </div>
            
            <!-- Hidden textarea for form submission -->
            <textarea name="educare_profile_link_setter_custom_css" id="educare-custom-css-textarea" style="display: none;"><?php echo esc_textarea($css); ?></textarea>
            
            <!-- CodeMirror Editor Container -->
            <div id="css-editor" style="height: 500px; border: 1px solid #ddd; border-radius: 4px; margin: 10px 0;"></div>
            
            <div class="css-editor-footer">
                <p class="description">
                    <strong><?php _e('Features:', 'educare'); ?></strong> 
                    <?php _e('Line numbers, syntax highlighting, auto-completion, search & replace, code folding, bracket matching, and more.', 'educare'); ?>
                </p>
                <p class="description">
                    <strong><?php _e('Shortcuts:', 'educare'); ?></strong> 
                    <code>Ctrl+F</code> <?php _e('Search', 'educare'); ?> | 
                    <code>Ctrl+H</code> <?php _e('Replace', 'educare'); ?> | 
                    <code>Ctrl+S</code> <?php _e('Save', 'educare'); ?> | 
                    <code>Ctrl+Z</code> <?php _e('Undo', 'educare'); ?> | 
                    <code>Ctrl+Y</code> <?php _e('Redo', 'educare'); ?>
                </p>
                <p class="description">
                    <strong><?php _e('Example:', 'educare'); ?></strong> 
                    <code>#login { width: 80%; }</code> <?php _e('to make the login container 80% width.', 'educare'); ?>
                </p>
            </div>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Check if CodeMirror is loaded
            if (typeof CodeMirror === 'undefined') {
                alert('<?php _e('CodeMirror editor failed to load. Please refresh the page or check for JavaScript errors.', 'educare'); ?>');
                return;
            }
            
            // Wait a bit for DOM to be fully ready
            setTimeout(function() {
                try {
                    // Initialize CodeMirror Editor
                    var editor = CodeMirror.fromTextArea(document.getElementById('educare-custom-css-textarea'), {
                        mode: 'css',
                        theme: 'monokai',
                        lineNumbers: true,
                        autoCloseBrackets: true,
                        matchBrackets: true,
                        indentUnit: 4,
                        tabSize: 4,
                        lineWrapping: true,
                        foldGutter: true,
                        gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter'],
                        extraKeys: {
                            'Ctrl-S': function(cm) {
                                // Auto-save functionality
                                $('#css-editor').closest('form').submit();
                            },
                            'Ctrl-F': function(cm) {
                                // Search functionality
                                cm.execCommand('find');
                            },
                            'Ctrl-H': function(cm) {
                                // Replace functionality
                                cm.execCommand('replace');
                            },
                            'Ctrl-D': function(cm) {
                                // Select next occurrence
                                cm.execCommand('selectNextOccurrence');
                            },
                            'Ctrl-U': function(cm) {
                                // Undo selection
                                cm.execCommand('undoSelection');
                            },
                            'Tab': function(cm) {
                                // Smart tab handling
                                if (cm.somethingSelected()) {
                                    cm.indentSelection('add');
                                } else {
                                    cm.replaceSelection('    ', 'end');
                                }
                            },
                            'Shift-Tab': function(cm) {
                                cm.indentSelection('subtract');
                            }
                        },
                        foldOptions: {
                            widget: '...'
                        },
                        autofocus: true,
                        lineWiseCopyCut: true,
                        pasteLinesPerSelection: true
                    });
                    
                    // Set initial value
                    editor.setValue(document.getElementById('educare-custom-css-textarea').value);
                    
                    // Sync with hidden textarea on form submit
                    $('form').on('submit', function() {
                        editor.save();
                    });
                    
                    // Expand All button
                    $('#css-expand-all').on('click', function() {
                        editor.execCommand('unfoldAll');
                        $(this).addClass('button-primary').removeClass('button-secondary');
                        $('#css-collapse-all').removeClass('button-primary').addClass('button-secondary');
                    });
                    
                    // Collapse All button
                    $('#css-collapse-all').on('click', function() {
                        editor.execCommand('foldAll');
                        $(this).addClass('button-primary').removeClass('button-secondary');
                        $('#css-expand-all').removeClass('button-primary').removeClass('button-secondary');
                    });
                    
                    // Format CSS button
                    $('#css-format').on('click', function() {
                        var value = editor.getValue();
                        if (!value.trim()) {
                            alert('<?php _e('No CSS to format!', 'educare'); ?>');
                            return;
                        }
                        
                        try {
                            // Enhanced CSS formatting
                            value = value
                                .replace(/\s*{\s*/g, ' {\n    ')
                                .replace(/;\s*/g, ';\n    ')
                                .replace(/\s*}/g, '\n}\n')
                                .replace(/\n\s*\n\s*\n/g, '\n\n') // Remove excessive empty lines
                                .replace(/^\s+|\s+$/gm, ''); // Trim lines
                            
                            editor.setValue(value);
                            
                            // Show success feedback
                            var $container = $('.css-editor-container');
                            $container.removeClass('error').addClass('success');
                            setTimeout(function() {
                                $container.removeClass('success');
                            }, 2000);
                            
                        } catch (e) {
                            alert('<?php _e('Error formatting CSS. Please check your syntax.', 'educare'); ?>');
                        }
                    });
                    
                    // Clear button
                    $('#css-clear').on('click', function() {
                        if (confirm('<?php _e('Are you sure you want to clear all CSS?', 'educare'); ?>')) {
                            editor.setValue('');
                            editor.focus();
                        }
                    });
                    
                    // Auto-resize editor on window resize
                    $(window).on('resize', function() {
                        editor.refresh();
                    });
                    
                    // Add line count display
                    var $statusBar = $('<div class="css-editor-status"><div class="line-info">Line: 1, Column: 1</div><div class="theme-switcher"><label>Theme: <select id="theme-selector"><option value="monokai">Monokai (Dark)</option><option value="default">Default (Light)</option><option value="eclipse">Eclipse (Light)</option><option value="neat">Neat (Light)</option><option value="material">Material (Dark)</option><option value="dracula">Dracula (Dark)</option></select></label></div></div>');
                    $('.css-editor-container').append($statusBar);
                    
                    // Theme switching
                    $('#theme-selector').on('change', function() {
                        var theme = $(this).val();
                        editor.setOption('theme', theme);
                        
                        // Store theme preference
                        localStorage.setItem('educare_css_editor_theme', theme);
                    });
                    
                    // Load saved theme preference
                    var savedTheme = localStorage.getItem('educare_css_editor_theme');
                    if (savedTheme) {
                        $('#theme-selector').val(savedTheme);
                        editor.setOption('theme', savedTheme);
                    }
                    
                    // Update line/column info
                    editor.on('cursorActivity', function() {
                        var pos = editor.getCursor();
                        $('.line-info').text('Line: ' + (pos.line + 1) + ', Column: ' + (pos.ch + 1));
                    });
                    
                    // Add some sample CSS if editor is empty
                    if (!editor.getValue().trim()) {
                        var sampleCSS = '/* Sample CSS - Feel free to modify or remove */\n' +
                                      '#login {\n' +
                                      '    /* Custom login container styles */\n' +
                                      '    max-width: 400px;\n' +
                                      '    margin: 0 auto;\n' +
                                      '}\n\n' +
                                      '.login form .input {\n' +
                                      '    /* Custom input field styles */\n' +
                                      '    border: 2px solid #0073aa;\n' +
                                      '    border-radius: 8px;\n' +
                                      '}\n\n' +
                                      '.wp-hide-pw {\n' +
                                      '    /* Custom password toggle button styles */\n' +
                                      '    background: #0073aa !important;\n' +
                                      '    border-color: #0073aa !important;\n' +
                                      '}';
                        editor.setValue(sampleCSS);
                    }
                    
                    // Add keyboard shortcuts info to buttons
                    $('#css-expand-all').attr('title', '<?php _e('Expand all code blocks (Ctrl+Shift+])', 'educare'); ?>');
                    $('#css-collapse-all').attr('title', '<?php _e('Collapse all code blocks (Ctrl+Shift+[)', 'educare'); ?>');
                    $('#css-format').attr('title', '<?php _e('Format and beautify CSS code', 'educare'); ?>');
                    $('#css-clear').attr('title', '<?php _e('Clear all CSS content', 'educare'); ?>');
                    
                    // Add loading state management
                    $('form').on('submit', function() {
                        $('.css-editor-container').addClass('loading');
                    });
                    
                    // Error handling for editor
                    editor.on('error', function() {
                        $('.css-editor-container').addClass('error');
                        setTimeout(function() {
                            $('.css-editor-container').removeClass('error');
                        }, 3000);
                    });
                    
                    // Focus editor when page loads
                    setTimeout(function() {
                        editor.focus();
                    }, 500);
                    
                } catch (error) {
                    alert('<?php _e('Failed to initialize CodeMirror editor. Error: ', 'educare'); ?>' + error.message);
                }
            }, 100);
        });
        </script>
        <?php
    }
}

// Initialize the Profile Link Setter only when WordPress is fully loaded
add_action('plugins_loaded', function() {
    new Educare_Profile_Link_Setter();
});
