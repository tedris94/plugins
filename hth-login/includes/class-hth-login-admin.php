<?php
/**
 * HTH Login Admin Class
 * 
 * Handles the WordPress admin interface and settings
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class HTH_Login_Admin {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Plugin options
     */
    private $options;
    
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
        $this->options = get_option('hth_login_options', array());
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Add admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Add plugin action links
        add_filter('plugin_action_links_' . HTH_LOGIN_PLUGIN_BASENAME, array($this, 'add_plugin_action_links'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('HTH Login Settings', 'hth-login'),
            __('HTH Login', 'hth-login'),
            'manage_options',
            'hth-login-settings',
            array($this, 'render_admin_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('hth_login_options', 'hth_login_options', array($this, 'sanitize_options'));
        
        // General Settings Section
        add_settings_section(
            'hth_login_general',
            __('General Settings', 'hth-login'),
            array($this, 'render_general_section'),
            'hth-login-settings'
        );
        
        // Color Settings Section
        add_settings_section(
            'hth_login_colors',
            __('Color Settings', 'hth-login'),
            array($this, 'render_colors_section'),
            'hth-login-settings'
        );
        
        // Form Settings Section
        add_settings_section(
            'hth_login_form',
            __('Form Settings', 'hth-login'),
            array($this, 'render_form_section'),
            'hth-login-settings'
        );
        
        // Advanced Settings Section
        add_settings_section(
            'hth_login_advanced',
            __('Advanced Settings', 'hth-login'),
            array($this, 'render_advanced_section'),
            'hth-login-settings'
        );
        
        // Add settings fields
        $this->add_settings_fields();
    }
    
    /**
     * Add settings fields
     */
    private function add_settings_fields() {
        // General Settings Fields
        add_settings_field(
            'form_title',
            __('Form Title', 'hth-login'),
            array($this, 'render_text_field'),
            'hth-login-settings',
            'hth_login_general',
            array(
                'name' => 'form_title',
                'description' => __('The main title displayed on the login form.', 'hth-login')
            )
        );
        
        add_settings_field(
            'form_subtitle',
            __('Form Subtitle', 'hth-login'),
            array($this, 'render_text_field'),
            'hth-login-settings',
            'hth_login_general',
            array(
                'name' => 'form_subtitle',
                'description' => __('The subtitle displayed below the main title.', 'hth-login')
            )
        );
        
        add_settings_field(
            'redirect_url',
            __('Default Redirect URL', 'hth-login'),
            array($this, 'render_text_field'),
            'hth-login-settings',
            'hth_login_general',
            array(
                'name' => 'redirect_url',
                'description' => __('Default URL to redirect users after successful login. Leave empty for default admin dashboard.', 'hth-login')
            )
        );
        
        add_settings_field(
            'role_redirects',
            __('Role-Based Redirects', 'hth-login'),
            array($this, 'render_role_redirects_field'),
            'hth-login-settings',
            'hth_login_general',
            array(
                'name' => 'role_redirects',
                'description' => __('Configure specific redirect URLs for different user roles. These will override the default redirect URL.', 'hth-login')
            )
        );

        add_settings_field(
            'bulk_reset_temp_password',
            __('Bulk / forced reset password', 'hth-login'),
            array($this, 'render_text_field'),
            'hth-login-settings',
            'hth_login_general',
            array(
                'name' => 'bulk_reset_temp_password',
                'description' => __('Temporary password for bulk account resets and Educare “must change password” flows. If Educare → Settings defines this, that value wins. Leave empty to use the built-in default.', 'hth-login'),
            )
        );
        
        // Color Settings Fields
        add_settings_field(
            'primary_color',
            __('Primary Color', 'hth-login'),
            array($this, 'render_color_field'),
            'hth-login-settings',
            'hth_login_colors',
            array(
                'name' => 'primary_color',
                'description' => __('Primary brand color for the login form.', 'hth-login')
            )
        );
        
        add_settings_field(
            'secondary_color',
            __('Secondary Color', 'hth-login'),
            array($this, 'render_color_field'),
            'hth-login-settings',
            'hth_login_colors',
            array(
                'name' => 'secondary_color',
                'description' => __('Secondary brand color for the login form.', 'hth-login')
            )
        );
        
        add_settings_field(
            'accent_color',
            __('Accent Color', 'hth-login'),
            array($this, 'render_color_field'),
            'hth-login-settings',
            'hth_login_colors',
            array(
                'name' => 'accent_color',
                'description' => __('Accent color for highlights and interactive elements.', 'hth-login')
            )
        );
        
        // Form Settings Fields
        add_settings_field(
            'logo_type',
            __('Logo Type', 'hth-login'),
            array($this, 'render_select_field'),
            'hth-login-settings',
            'hth_login_form',
            array(
                'name' => 'logo_type',
                'options' => array(
                    'icon' => __('Bootstrap Icon', 'hth-login'),
                    'custom' => __('Custom Logo', 'hth-login')
                ),
                'description' => __('Choose between a Bootstrap icon or custom logo image.', 'hth-login')
            )
        );
        
        add_settings_field(
            'custom_logo_url',
            __('Custom Logo URL', 'hth-login'),
            array($this, 'render_text_field'),
            'hth-login-settings',
            'hth_login_form',
            array(
                'name' => 'custom_logo_url',
                'description' => __('URL to your custom logo image. Only used when Logo Type is set to Custom Logo.', 'hth-login')
            )
        );
        
        add_settings_field(
            'enable_remember_me',
            __('Enable Remember Me', 'hth-login'),
            array($this, 'render_checkbox_field'),
            'hth-login-settings',
            'hth_login_form',
            array(
                'name' => 'enable_remember_me',
                'description' => __('Show the "Remember Me" checkbox on the login form.', 'hth-login')
            )
        );
        
        add_settings_field(
            'enable_forgot_password',
            __('Enable Forgot Password', 'hth-login'),
            array($this, 'render_checkbox_field'),
            'hth-login-settings',
            'hth_login_form',
            array(
                'name' => 'enable_forgot_password',
                'description' => __('Show the "Forgot Password" link on the login form.', 'hth-login')
            )
        );
        
        add_settings_field(
            'enable_back_to_website',
            __('Enable Back to Website', 'hth-login'),
            array($this, 'render_checkbox_field'),
            'hth-login-settings',
            'hth_login_form',
            array(
                'name' => 'enable_back_to_website',
                'description' => __('Show the "Back to Website" link on the login form.', 'hth-login')
            )
        );
        
        // Advanced Settings Fields
        add_settings_field(
            'enable_animations',
            __('Enable Animations', 'hth-login'),
            array($this, 'render_checkbox_field'),
            'hth-login-settings',
            'hth_login_advanced',
            array(
                'name' => 'enable_animations',
                'description' => __('Enable smooth animations and hover effects.', 'hth-login')
            )
        );
        
        add_settings_field(
            'custom_css',
            __('Custom CSS', 'hth-login'),
            array($this, 'render_textarea_field'),
            'hth-login-settings',
            'hth_login_advanced',
            array(
                'name' => 'custom_css',
                'description' => __('Add custom CSS to override default styles.', 'hth-login')
            )
        );
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="hth-login-admin-header">
                <div class="hth-login-admin-info">
                    <h2><?php _e('HTH Login Form Settings', 'hth-login'); ?></h2>
                    <p><?php _e('Customize your login form appearance and behavior. Use the shortcode <code>[hth_login_form]</code> to display the login form on any page or post.', 'hth-login'); ?></p>
                </div>
                
                <div class="hth-login-admin-preview">
                    <h3><?php _e('Shortcode Usage', 'hth-login'); ?></h3>
                    <code>[hth_login_form]</code>
                    <p><?php _e('Add this shortcode to any page or post to display the login form.', 'hth-login'); ?></p>
                    
                    <h3><?php _e('Advanced Shortcode Options', 'hth-login'); ?></h3>
                    <code>[hth_login_form title="Custom Title" subtitle="Custom Subtitle" redirect_to="https://example.com"]</code>
                </div>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('hth_login_options');
                do_settings_sections('hth-login-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render general section
     */
    public function render_general_section() {
        echo '<p>' . __('Configure the basic appearance and behavior of your login form.', 'hth-login') . '</p>';
    }
    
    /**
     * Render colors section
     */
    public function render_colors_section() {
        echo '<p>' . __('Customize the color scheme of your login form to match your brand.', 'hth-login') . '</p>';
    }
    
    /**
     * Render form section
     */
    public function render_form_section() {
        echo '<p>' . __('Configure form elements and display options.', 'hth-login') . '</p>';
    }
    
    /**
     * Render advanced section
     */
    public function render_advanced_section() {
        echo '<p>' . __('Advanced customization options for developers.', 'hth-login') . '</p>';
    }
    
    /**
     * Render text field
     */
    public function render_text_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : '';
        $description = isset($args['description']) ? $args['description'] : '';
        
        $extra = ( 'bulk_reset_temp_password' === $name ) ? ' autocomplete="off"' : '';
        echo '<input type="text" name="hth_login_options[' . esc_attr($name) . ']" value="' . esc_attr($value) . '" class="regular-text"' . $extra . ' />';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }
    
    /**
     * Render color field
     */
    public function render_color_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : '';
        $description = isset($args['description']) ? $args['description'] : '';
        
        echo '<input type="color" name="hth_login_options[' . esc_attr($name) . ']" value="' . esc_attr($value) . '" />';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }
    
    /**
     * Render select field
     */
    public function render_select_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : '';
        $options = $args['options'];
        $description = isset($args['description']) ? $args['description'] : '';
        
        echo '<select name="hth_login_options[' . esc_attr($name) . ']">';
        foreach ($options as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }
    
    /**
     * Render checkbox field
     */
    public function render_checkbox_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : false;
        $description = isset($args['description']) ? $args['description'] : '';
        
        echo '<input type="checkbox" name="hth_login_options[' . esc_attr($name) . ']" value="1" ' . checked($value, true, false) . ' />';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }
    
    /**
     * Render textarea field
     */
    public function render_textarea_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : '';
        $description = isset($args['description']) ? $args['description'] : '';
        
        echo '<textarea name="hth_login_options[' . esc_attr($name) . ']" rows="5" cols="50" class="large-text">' . esc_textarea($value) . '</textarea>';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }
    
    /**
     * Render role redirects field
     */
    public function render_role_redirects_field($args) {
        $name = $args['name'];
        $value = isset($this->options[$name]) ? $this->options[$name] : array();
        $description = isset($args['description']) ? $args['description'] : '';
        
        // Get all available WordPress roles
        $wp_roles = wp_roles();
        $roles = $wp_roles->get_names();
        
        echo '<div class="hth-role-redirects-container">';
        echo '<p class="description">' . esc_html($description) . '</p>';
        
        if (!empty($roles)) {
            echo '<table class="widefat hth-role-redirects-table">';
            echo '<thead><tr>';
            echo '<th>' . __('User Role', 'hth-login') . '</th>';
            echo '<th>' . __('Redirect URL', 'hth-login') . '</th>';
            echo '<th>' . __('Actions', 'hth-login') . '</th>';
            echo '</tr></thead>';
            echo '<tbody>';
            
            foreach ($roles as $role_key => $role_name) {
                $redirect_url = isset($value[$role_key]) ? $value[$role_key] : '';
                echo '<tr>';
                echo '<td><strong>' . esc_html($role_name) . '</strong></td>';
                echo '<td>';
                echo '<input type="url" name="hth_login_options[' . esc_attr($name) . '][' . esc_attr($role_key) . ']" value="' . esc_attr($redirect_url) . '" class="regular-text" placeholder="https://example.com" />';
                echo '</td>';
                echo '<td>';
                echo '<button type="button" class="button hth-clear-redirect" data-role="' . esc_attr($role_key) . '">' . __('Clear', 'hth-login') . '</button>';
                echo '</td>';
                echo '</tr>';
            }
            
            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p>' . __('No user roles found.', 'hth-login') . '</p>';
        }
        
        echo '<p class="description">' . __('<strong>Note:</strong> Leave a role\'s redirect URL empty to use the default redirect URL or WordPress default behavior.', 'hth-login') . '</p>';
        echo '</div>';
        
        // Add some basic styling
        echo '<style>
        .hth-role-redirects-table th { font-weight: 600; }
        .hth-role-redirects-table td { vertical-align: middle; }
        .hth-role-redirects-table input[type="url"] { width: 100%; }
        .hth-clear-redirect { margin: 0; }
        </style>';
        
        // Add JavaScript for clear functionality
        echo '<script>
        jQuery(document).ready(function($) {
            $(".hth-clear-redirect").on("click", function() {
                var role = $(this).data("role");
                var input = $("input[name=\'hth_login_options[role_redirects][" + role + "]\']");
                input.val("");
            });
        });
        </script>';
    }
    
    /**
     * Sanitize options
     */
    public function sanitize_options($input) {
        if (!is_array($input)) {
            return get_option('hth_login_options', array());
        }

        $previous = get_option('hth_login_options', array());
        $sanitized = array();

        // General settings
        $sanitized['form_title'] = isset($input['form_title']) ? sanitize_text_field($input['form_title']) : '';
        $sanitized['form_subtitle'] = isset($input['form_subtitle']) ? sanitize_text_field($input['form_subtitle']) : '';
        $sanitized['redirect_url'] = isset($input['redirect_url']) ? esc_url_raw($input['redirect_url']) : '';
        
        // Role redirects
        if (isset($input['role_redirects']) && is_array($input['role_redirects'])) {
            $sanitized['role_redirects'] = array();
            foreach ($input['role_redirects'] as $role => $url) {
                if (!empty($url)) {
                    $sanitized['role_redirects'][sanitize_text_field($role)] = esc_url_raw($url);
                }
            }
        } elseif (isset($previous['role_redirects']) && is_array($previous['role_redirects'])) {
            $sanitized['role_redirects'] = $previous['role_redirects'];
        }

        if (array_key_exists('bulk_reset_temp_password', $input)) {
            $sanitized['bulk_reset_temp_password'] = str_replace("\0", '', wp_unslash((string) $input['bulk_reset_temp_password']));
        } elseif (isset($previous['bulk_reset_temp_password'])) {
            $sanitized['bulk_reset_temp_password'] = $previous['bulk_reset_temp_password'];
        } else {
            $sanitized['bulk_reset_temp_password'] = '';
        }

        // Color settings
        $sanitized['primary_color'] = isset($input['primary_color']) ? sanitize_hex_color($input['primary_color']) : '';
        $sanitized['secondary_color'] = isset($input['secondary_color']) ? sanitize_hex_color($input['secondary_color']) : '';
        $sanitized['accent_color'] = isset($input['accent_color']) ? sanitize_hex_color($input['accent_color']) : '';

        // Form settings
        $sanitized['logo_type'] = isset($input['logo_type']) ? sanitize_text_field($input['logo_type']) : 'icon';
        $sanitized['custom_logo_url'] = isset($input['custom_logo_url']) ? esc_url_raw($input['custom_logo_url']) : '';
        $sanitized['enable_remember_me'] = isset($input['enable_remember_me']);
        $sanitized['enable_forgot_password'] = isset($input['enable_forgot_password']);
        $sanitized['enable_back_to_website'] = isset($input['enable_back_to_website']);
        
        // Advanced settings
        $sanitized['enable_animations'] = isset($input['enable_animations']);
        $sanitized['custom_css'] = isset($input['custom_css']) ? wp_kses_post($input['custom_css']) : '';
        
        // Clear any caches when settings are updated
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        // Add a timestamp to help with cache busting
        $sanitized['last_updated'] = current_time('timestamp');
        
        return $sanitized;
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ('settings_page_hth-login-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('hth-login-admin', HTH_LOGIN_PLUGIN_URL . 'assets/js/hth-login-admin.js', array('jquery', 'wp-color-picker'), HTH_LOGIN_VERSION, true);
    }
    
    /**
     * Add plugin action links
     */
    public function add_plugin_action_links($links) {
        $settings_link = '<a href="' . admin_url('options-general.php?page=hth-login-settings') . '">' . __('Settings', 'hth-login') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
}
