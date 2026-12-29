<?php
/**
 * HTH Login Shortcode Class
 * 
 * Handles the shortcode functionality for displaying the login form
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class HTH_Login_Shortcode {
    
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
        // Register shortcode
        add_shortcode('hth_login_form', array($this, 'render_shortcode'));
        
        // Add shortcode button to editor
        add_action('media_buttons', array($this, 'add_shortcode_button'));
        add_action('admin_footer', array($this, 'add_shortcode_modal'));
    }
    
    /**
     * Render shortcode
     */
    public function render_shortcode($atts) {
        // Load scripts/styles whenever the form is output (Elementor, widgets, templates, etc.).
        HTH_Login::get_instance()->enqueue_login_assets();

        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'redirect_to' => '',
            'title' => '',
            'subtitle' => '',
            'show_remember' => '',
            'show_forgot_password' => '',
            'show_back_to_website' => '',
            'class' => '',
            'id' => ''
        ), $atts, 'hth_login_form');
        
        // Get plugin options
        $options = get_option('hth_login_options', array());
        
        // Override options with shortcode attributes if provided
        if (!empty($atts['redirect_to'])) {
            $options['redirect_url'] = $atts['redirect_to'];
        }
        if (!empty($atts['title'])) {
            $options['form_title'] = $atts['title'];
        }
        if (!empty($atts['subtitle'])) {
            $options['form_subtitle'] = $atts['subtitle'];
        }
        if ($atts['show_remember'] !== '') {
            $options['enable_remember_me'] = filter_var($atts['show_remember'], FILTER_VALIDATE_BOOLEAN);
        }
        if ($atts['show_forgot_password'] !== '') {
            $options['enable_forgot_password'] = filter_var($atts['show_forgot_password'], FILTER_VALIDATE_BOOLEAN);
        }
        if ($atts['show_back_to_website'] !== '') {
            $options['enable_back_to_website'] = filter_var($atts['show_back_to_website'], FILTER_VALIDATE_BOOLEAN);
        }
        
        // Build CSS classes
        $css_classes = array('hth-login-form-wrapper', 'hth-login-form');
        if (!empty($atts['class'])) {
            $css_classes[] = sanitize_html_class($atts['class']);
        }
        
        // Build wrapper attributes
        $wrapper_attrs = array(
            'class' => implode(' ', $css_classes)
        );
        if (!empty($atts['id'])) {
            $wrapper_attrs['id'] = sanitize_html_class($atts['id']);
        }
        
        // Start output buffering
        ob_start();
        
        // Render the form
        $this->render_form($options, $wrapper_attrs);
        
        // Return the buffered content
        return ob_get_clean();
    }
    
    /**
     * Render the login form
     */
    private function render_form($options, $wrapper_attrs) {
        // Build wrapper attributes string
        $wrapper_attrs_string = '';
        foreach ($wrapper_attrs as $attr => $value) {
            $wrapper_attrs_string .= ' ' . $attr . '="' . esc_attr($value) . '"';
        }
        
        // Get current user to check if already logged in
        $current_user = wp_get_current_user();
        if ($current_user->exists()) {
            $this->render_already_logged_in_message($current_user);
            return;
        }

        // Shortcode must POST to wp-login.php when 2FA plugins are active (same as render_login_form()).
        $options = HTH_Login::get_instance()->merge_native_login_template_options($options);

        // Include the form template
        include HTH_LOGIN_PLUGIN_DIR . 'templates/login-form.php';
    }
    
    /**
     * Render already logged in message
     */
    private function render_already_logged_in_message($user) {
        ?>
        <div class="hth-login-already-logged-in">
            <div class="alert alert-info" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <?php printf(
                    __('You are already logged in as <strong>%s</strong>.', 'hth-login'),
                    esc_html($user->display_name)
                ); ?>
            </div>
            <div class="hth-login-actions">
                <a href="<?php echo esc_url(admin_url()); ?>" class="btn btn-primary">
                    <i class="bi bi-speedometer2 me-2"></i>
                    <?php _e('Go to Dashboard', 'hth-login'); ?>
                </a>
                <a href="<?php echo esc_url(wp_logout_url(home_url())); ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-box-arrow-right me-2"></i>
                    <?php _e('Logout', 'hth-login'); ?>
                </a>
            </div>
        </div>
        <?php
    }
    
    /**
     * Add shortcode button to editor
     */
    public function add_shortcode_button() {
        echo '<button type="button" id="hth-login-shortcode-btn" class="button">';
        echo '<span class="dashicons dashicons-admin-users" style="margin: 3px 5px 0 -2px;"></span>';
        echo __('HTH Login Form', 'hth-login');
        echo '</button>';
    }
    
    /**
     * Add shortcode modal
     */
    public function add_shortcode_modal() {
        ?>
        <div id="hth-login-shortcode-modal" class="hth-login-modal" style="display: none;">
            <div class="hth-login-modal-content">
                <div class="hth-login-modal-header">
                    <h3><?php _e('HTH Login Form Shortcode', 'hth-login'); ?></h3>
                    <span class="hth-login-modal-close">&times;</span>
                </div>
                <div class="hth-login-modal-body">
                    <p><?php _e('Configure your login form shortcode options:', 'hth-login'); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="hth-shortcode-title"><?php _e('Custom Title', 'hth-login'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="hth-shortcode-title" class="regular-text" placeholder="<?php _e('Leave empty for default', 'hth-login'); ?>">
                                <p class="description"><?php _e('Override the default form title.', 'hth-login'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="hth-shortcode-subtitle"><?php _e('Custom Subtitle', 'hth-login'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="hth-shortcode-subtitle" class="regular-text" placeholder="<?php _e('Leave empty for default', 'hth-login'); ?>">
                                <p class="description"><?php _e('Override the default form subtitle.', 'hth-login'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="hth-shortcode-redirect"><?php _e('Redirect URL', 'hth-login'); ?></label>
                            </th>
                            <td>
                                <input type="url" id="hth-shortcode-redirect" class="regular-text" placeholder="<?php _e('Leave empty for default', 'hth-login'); ?>">
                                <p class="description"><?php _e('Custom redirect URL after login.', 'hth-login'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Form Elements', 'hth-login'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="hth-shortcode-remember" checked>
                                    <?php _e('Show Remember Me checkbox', 'hth-login'); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" id="hth-shortcode-forgot" checked>
                                    <?php _e('Show Forgot Password link', 'hth-login'); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" id="hth-shortcode-back" checked>
                                    <?php _e('Show Back to Website link', 'hth-login'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="hth-login-modal-footer">
                    <button type="button" id="hth-shortcode-insert" class="button button-primary">
                        <?php _e('Insert Shortcode', 'hth-login'); ?>
                    </button>
                    <button type="button" id="hth-shortcode-cancel" class="button">
                        <?php _e('Cancel', 'hth-login'); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <style>
            .hth-login-modal {
                position: fixed;
                z-index: 100000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0,0,0,0.5);
            }
            .hth-login-modal-content {
                background-color: #fefefe;
                margin: 5% auto;
                padding: 0;
                border: 1px solid #888;
                width: 80%;
                max-width: 600px;
                border-radius: 5px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            }
            .hth-login-modal-header {
                padding: 15px 20px;
                border-bottom: 1px solid #ddd;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .hth-login-modal-close {
                color: #aaa;
                font-size: 28px;
                font-weight: bold;
                cursor: pointer;
            }
            .hth-login-modal-close:hover {
                color: #000;
            }
            .hth-login-modal-body {
                padding: 20px;
            }
            .hth-login-modal-footer {
                padding: 15px 20px;
                border-top: 1px solid #ddd;
                text-align: right;
            }
            .hth-login-modal-footer .button {
                margin-left: 10px;
            }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Open modal
            $('#hth-login-shortcode-btn').click(function() {
                $('#hth-login-shortcode-modal').show();
            });
            
            // Close modal
            $('.hth-login-modal-close, #hth-shortcode-cancel').click(function() {
                $('#hth-login-shortcode-modal').hide();
            });
            
            // Close modal when clicking outside
            $(window).click(function(event) {
                if (event.target == document.getElementById('hth-login-shortcode-modal')) {
                    $('#hth-login-shortcode-modal').hide();
                }
            });
            
            // Insert shortcode
            $('#hth-shortcode-insert').click(function() {
                var shortcode = '[hth_login_form';
                
                var title = $('#hth-shortcode-title').val();
                if (title) {
                    shortcode += ' title="' + title + '"';
                }
                
                var subtitle = $('#hth-shortcode-subtitle').val();
                if (subtitle) {
                    shortcode += ' subtitle="' + subtitle + '"';
                }
                
                var redirect = $('#hth-shortcode-redirect').val();
                if (redirect) {
                    shortcode += ' redirect_to="' + redirect + '"';
                }
                
                if (!$('#hth-shortcode-remember').is(':checked')) {
                    shortcode += ' show_remember="false"';
                }
                
                if (!$('#hth-shortcode-forgot').is(':checked')) {
                    shortcode += ' show_forgot_password="false"';
                }
                
                if (!$('#hth-shortcode-back').is(':checked')) {
                    shortcode += ' show_back_to_website="false"';
                }
                
                shortcode += ']';
                
                // Insert into editor
                if (typeof wp !== 'undefined' && wp.data && wp.data.dispatch) {
                    // Gutenberg editor
                    wp.data.dispatch('core/editor').insertBlocks(
                        wp.blocks.createBlock('core/shortcode', {
                            text: shortcode
                        })
                    );
                } else {
                    // Classic editor
                    if (typeof tinyMCE !== 'undefined' && tinyMCE.activeEditor) {
                        tinyMCE.activeEditor.execCommand('mceInsertContent', false, shortcode);
                    } else {
                        // Fallback to textarea
                        var textarea = $('#content');
                        if (textarea.length) {
                            var cursorPos = textarea[0].selectionStart;
                            var textBefore = textarea.val().substring(0, cursorPos);
                            var textAfter = textarea.val().substring(cursorPos);
                            textarea.val(textBefore + shortcode + textAfter);
                            textarea[0].setSelectionRange(cursorPos + shortcode.length, cursorPos + shortcode.length);
                        }
                    }
                }
                
                $('#hth-login-shortcode-modal').hide();
            });
        });
        </script>
        <?php
    }
}


