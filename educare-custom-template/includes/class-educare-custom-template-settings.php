<?php
/**
 * Enhanced Settings Class for Educare Custom Template
 * 
 * Adds Phone/Email fields and Logo Upload functionality
 * Compatible with PHP 7.4+ and 8.x
 * 
 * @package    Educare_Custom_Template
 * @subpackage Educare_Custom_Template/includes
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Educare_Custom_Template_Settings {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('wp_ajax_educare_upload_logo', array($this, 'handle_logo_upload'));
        add_action('wp_ajax_educare_remove_logo', array($this, 'handle_logo_remove'));
        add_filter('educare_banner_settings', array($this, 'enhance_banner_settings'));
        // Template thumbnail AJAX handlers
        add_action('wp_ajax_educare_set_template_thumbnail', array($this, 'handle_set_template_thumbnail'));
        add_action('wp_ajax_educare_remove_template_thumbnail', array($this, 'handle_remove_template_thumbnail'));
    }
    
    /**
     * Initialize settings
     */
    public function init_settings() {
        // Add phone and email fields to banner settings
        add_action('educare_after_banner_settings', array($this, 'add_contact_fields'));
        
        // Add logo upload functionality
        add_action('educare_after_logo_settings', array($this, 'add_logo_upload_fields'));
        
        // Add template thumbnail controls (super admin only)
        add_action('educare_after_logo_settings', array($this, 'add_template_thumbnail_fields'));

        // Results card watermark (saved with Card Settings form as banner[results_watermark])
        add_action('educare_after_logo_settings', array($this, 'add_results_watermark_field'), 25);
    }
    
    /**
     * Add contact fields (phone and email) to banner settings
     */
    public function add_contact_fields() {
        $banner = educare_check_status('banner');
        ?>
        <div class="contact-fields-section">
            <h3><?php esc_html_e('Contact Information', 'educare-custom-template'); ?></h3>
            
            <div class="contact-field">
                <label for="banner_phone"><?php esc_html_e('Phone Number:', 'educare-custom-template'); ?></label>
                <input type="tel" 
                       id="banner_phone" 
                       name="banner[phone]" 
                       value="<?php echo esc_attr($this->get_banner_field($banner, 'phone')); ?>" 
                       placeholder="<?php esc_attr_e('Enter phone number', 'educare-custom-template'); ?>"
                       class="regular-text">
                <p class="description"><?php esc_html_e('This will be displayed on the report card', 'educare-custom-template'); ?></p>
            </div>
            
            <div class="contact-field">
                <label for="banner_email"><?php esc_html_e('Email Address:', 'educare-custom-template'); ?></label>
                <input type="email" 
                       id="banner_email" 
                       name="banner[email]" 
                       value="<?php echo esc_attr($this->get_banner_field($banner, 'email')); ?>" 
                       placeholder="<?php esc_attr_e('Enter email address', 'educare-custom-template'); ?>"
                       class="regular-text">
                <p class="description"><?php esc_html_e('This will be displayed on the report card', 'educare-custom-template'); ?></p>
            </div>
        </div>
        <?php
    }
    
    /**
     * Safely get banner field value with fallback
     */
    private function get_banner_field($banner, $field) {
        if (is_object($banner) && isset($banner->$field)) {
            return $banner->$field;
        }
        if (is_array($banner) && isset($banner[$field])) {
            return $banner[$field];
        }
        return '';
    }
    
    /**
     * Add enhanced logo upload fields
     */
    public function add_logo_upload_fields() {
        $banner = educare_check_status('banner');
        ?>
        <div class="enhanced-logo-upload">
            <h3><?php esc_html_e('Logo Upload', 'educare-custom-template'); ?></h3>
            
            <!-- Logo 1 Upload -->
            <div class="logo-upload-section">
                <h4><?php esc_html_e('Primary Logo (Logo 1)', 'educare-custom-template'); ?></h4>
                <div class="logo-upload-container">
                    <div class="logo-preview" id="logo1-preview">
                        <?php 
                        $logo1_value = $this->get_banner_field($banner, 'logo1');
                        if ($logo1_value) {
                            $logo1_url = $this->get_logo_url($logo1_value);
                            if ($logo1_url) {
                                echo '<img src="' . esc_url($logo1_url) . '" alt="Logo 1" class="logo-preview-img">';
                            }
                        }
                        ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-logo1">
                            <?php esc_html_e('Upload Logo 1', 'educare-custom-template'); ?>
                        </button>
                        <button type="button" class="button button-link-delete" id="remove-logo1" <?php echo (!$logo1_value) ? 'style="display:none;"' : ''; ?>>
                            <?php esc_html_e('Remove', 'educare-custom-template'); ?>
                        </button>
                    </div>
                    <input type="hidden" name="banner[logo1]" id="logo1-input" value="<?php echo esc_attr($logo1_value); ?>">
                </div>
            </div>
            
            <!-- Logo 2 Upload -->
            <div class="logo-upload-section">
                <h4><?php esc_html_e('Secondary Logo (Logo 2)', 'educare-custom-template'); ?></h4>
                <div class="logo-upload-container">
                    <div class="logo-preview" id="logo2-preview">
                        <?php 
                        $logo2_value = $this->get_banner_field($banner, 'logo2');
                        if ($logo2_value) {
                            $logo2_url = $this->get_logo_url($logo2_value);
                            if ($logo2_url) {
                                echo '<img src="' . esc_url($logo2_url) . '" alt="Logo 2" class="logo-preview-img">';
                            }
                        }
                        ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-logo2">
                            <?php esc_html_e('Upload Logo 2', 'educare-custom-template'); ?>
                        </button>
                        <button type="button" class="button button-link-delete" id="remove-logo2" <?php echo (!$logo2_value) ? 'style="display:none;"' : ''; ?>>
                            <?php esc_html_e('Remove', 'educare-custom-template'); ?>
                        </button>
                    </div>
                    <input type="hidden" name="banner[logo2]" id="logo2-input" value="<?php echo esc_attr($logo2_value); ?>">
                </div>
            </div>
            
            <p class="description">
                <?php esc_html_e('Upload your school logos. These will be displayed on the report cards. Supported formats: JPG, PNG, SVG. Recommended size: 200x200px.', 'educare-custom-template'); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Super-admin only UI for managing template thumbnails
     */
    public function add_template_thumbnail_fields() {
        if (!$this->current_user_is_super_admin()) {
            return;
        }

        // Current values or fallback
        $bos_thumb = get_option('educare_custom_template_thumbnail');
        $hmis_thumb = get_option('educare_arabic_rtl_template_thumbnail');
        $hmis_legacy_thumb = get_option('educare_arabic_rtl_template_legacy_thumbnail');

        $fallback = trailingslashit(EDUCARE_CUSTOM_TEMPLATE_URL) . 'assets/img/template-thumbnail.jpg';

        $bos_url = $this->resolve_thumb_url($bos_thumb, $fallback);
        $hmis_url = $this->resolve_thumb_url($hmis_thumb, $fallback);
        $hmis_legacy_url = $this->resolve_thumb_url($hmis_legacy_thumb, $fallback);
        ?>
        <div class="enhanced-logo-upload">
            <h3><?php esc_html_e('Template Thumbnails (Super Admin)', 'educare-custom-template'); ?></h3>

            <div class="logo-upload-section">
                <h4><?php esc_html_e('BOS Report Card Template Thumbnail', 'educare-custom-template'); ?></h4>
                <div class="logo-upload-container">
                    <div class="logo-preview" id="thumb-bos-preview" data-default="<?php echo esc_url($fallback); ?>">
                        <?php echo '<img src="' . esc_url($bos_url) . '" alt="BOS Template Thumbnail" class="logo-preview-img">'; ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-thumb-bos"><?php esc_html_e('Upload BOS Thumbnail', 'educare-custom-template'); ?></button>
                        <button type="button" class="button button-link-delete" id="remove-thumb-bos"><?php esc_html_e('Remove', 'educare-custom-template'); ?></button>
                    </div>
                </div>
            </div>

            <div class="logo-upload-section">
                <h4><?php esc_html_e('HMIS Arabic RTL Template Thumbnail', 'educare-custom-template'); ?></h4>
                <div class="logo-upload-container">
                    <div class="logo-preview" id="thumb-hmis-preview" data-default="<?php echo esc_url($fallback); ?>">
                        <?php echo '<img src="' . esc_url($hmis_url) . '" alt="HMIS RTL Template Thumbnail" class="logo-preview-img">'; ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-thumb-hmis"><?php esc_html_e('Upload HMIS Thumbnail', 'educare-custom-template'); ?></button>
                        <button type="button" class="button button-link-delete" id="remove-thumb-hmis"><?php esc_html_e('Remove', 'educare-custom-template'); ?></button>
                    </div>
                </div>
            </div>

            <div class="logo-upload-section">
                <h4><?php esc_html_e('HMIS Arabic RTL Legacy Template Thumbnail', 'educare-custom-template'); ?></h4>
                <div class="logo-upload-container">
                    <div class="logo-preview" id="thumb-hmis-legacy-preview" data-default="<?php echo esc_url($fallback); ?>">
                        <?php echo '<img src="' . esc_url($hmis_legacy_url) . '" alt="HMIS Arabic RTL Legacy Thumbnail" class="logo-preview-img">'; ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-thumb-hmis-legacy"><?php esc_html_e('Upload HMIS Legacy Thumbnail', 'educare-custom-template'); ?></button>
                        <button type="button" class="button button-link-delete" id="remove-thumb-hmis-legacy"><?php esc_html_e('Remove', 'educare-custom-template'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /** Resolve a thumbnail URL from option value */
    private function resolve_thumb_url($value, $fallback) {
        if (empty($value)) {
            return $fallback;
        }
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        if (is_numeric($value)) {
            $url = wp_get_attachment_image_url((int)$value, 'full');
            return $url ?: $fallback;
        }
        // treat as filename in our assets/img
        return trailingslashit(EDUCARE_CUSTOM_TEMPLATE_URL) . 'assets/img/' . ltrim($value, '/');
    }
    
    /**
     * Get logo URL from attachment ID or direct URL
     */
    private function get_logo_url($logo_value) {
        if (empty($logo_value)) {
            return false;
        }
        
        // Check if it's a direct URL
        if (filter_var($logo_value, FILTER_VALIDATE_URL)) {
            return $logo_value;
        }
        
        // Check if it's an attachment ID
        if (is_numeric($logo_value)) {
            $attachment_url = wp_get_attachment_image_url((int)$logo_value, 'full');
            if ($attachment_url) {
                return $attachment_url;
            }
        }
        
        // Fallback to Educare's attachment function
        if (function_exists('educare_get_attachment')) {
            return educare_get_attachment($logo_value, 'logo');
        }
        
        return false;
    }
    
    /**
     * Handle logo upload via AJAX
     */
    public function handle_logo_upload() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'educare_logo_upload')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $logo_type = sanitize_text_field($_POST['logo_type'] ?? ''); // logo1 or logo2
        
        if (!isset($_FILES['logo_file'])) {
            wp_send_json_error('No file uploaded');
        }
        
        $file = $_FILES['logo_file'];
        
        // Validate file
        $allowed_types = array('image/jpeg', 'image/png', 'image/svg+xml');
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error('Invalid file type. Only JPG, PNG, and SVG are allowed.');
        }
        
        // Check file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            wp_send_json_error('File too large. Maximum size is 2MB.');
        }
        
        // Upload file
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $attachment_id = media_handle_upload('logo_file', 0);
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error('Upload failed: ' . $attachment_id->get_error_message());
        }
        
        // Get attachment URL
        $attachment_url = wp_get_attachment_image_url($attachment_id, 'full');
        
        // Update banner settings
        $banner = educare_check_status('banner');
        if (is_object($banner)) {
            $banner->$logo_type = $attachment_id;
        } elseif (is_array($banner)) {
            $banner[$logo_type] = $attachment_id;
        }
        
        // Save to database
        $results_card = educare_check_status('results_card');
        if (is_object($results_card)) {
            $results_card->banner = $banner;
        } elseif (is_array($results_card)) {
            $results_card['banner'] = $banner;
        }
        update_option('educare_results_card', $results_card);
        
        wp_send_json_success(array(
            'attachment_id' => $attachment_id,
            'url' => $attachment_url,
            'message' => 'Logo uploaded successfully'
        ));
    }
    
    /**
     * Handle logo removal via AJAX
     */
    public function handle_logo_remove() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'educare_logo_remove')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $logo_type = sanitize_text_field($_POST['logo_type'] ?? ''); // logo1 or logo2
        
        // Update banner settings
        $banner = educare_check_status('banner');
        if (is_object($banner)) {
            $banner->$logo_type = 0;
        } elseif (is_array($banner)) {
            $banner[$logo_type] = 0;
        }
        
        // Save to database
        $results_card = educare_check_status('results_card');
        if (is_object($results_card)) {
            $results_card->banner = $banner;
        } elseif (is_array($results_card)) {
            $results_card['banner'] = $banner;
        }
        update_option('educare_results_card', $results_card);
        
        wp_send_json_success('Logo removed successfully');
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        // Ensure media and our admin JS/CSS are available on all admin pages.
        // Handlers bind only if relevant elements exist.
        wp_enqueue_media();
        wp_enqueue_script(
            'educare-custom-template-admin',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/js/admin-settings.js',
            array('jquery'),
            EDUCARE_CUSTOM_TEMPLATE_VERSION,
            true
        );
        
        wp_localize_script('educare-custom-template-admin', 'educareCustomTemplate', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'uploadNonce' => wp_create_nonce('educare_logo_upload'),
            'removeNonce' => wp_create_nonce('educare_logo_remove'),
            'templateThumbNonce' => wp_create_nonce('educare_template_thumb'),
            'strings' => array(
                'uploadSuccess' => __('Logo uploaded successfully!', 'educare-custom-template'),
                'uploadError' => __('Upload failed. Please try again.', 'educare-custom-template'),
                'removeSuccess' => __('Logo removed successfully!', 'educare-custom-template'),
                'removeError' => __('Failed to remove logo. Please try again.', 'educare-custom-template'),
                'selectFile' => __('Please select a file to upload.', 'educare-custom-template'),
                'invalidFile' => __('Invalid file type. Only JPG, PNG, and SVG are allowed.', 'educare-custom-template'),
                'fileTooLarge' => __('File too large. Maximum size is 2MB.', 'educare-custom-template')
            ),
            'fallbackThumb' => trailingslashit(EDUCARE_CUSTOM_TEMPLATE_URL) . 'assets/img/template-thumbnail.jpg'
        ));
        
        wp_enqueue_style(
            'educare-custom-template-admin',
            EDUCARE_CUSTOM_TEMPLATE_URL . 'assets/css/admin-settings.css',
            array(),
            EDUCARE_CUSTOM_TEMPLATE_VERSION
        );
    }

    /**
     * Register a super-admin-only submenu under Educare for managing template thumbnails
     */
    public function register_admin_menu() {
        // Show only to super admin on multisite, else to administrators
        if (!$this->current_user_is_super_admin()) {
            return;
        }

        add_submenu_page(
            'educare-all-students',
            __('Template Thumbnails', 'educare-custom-template'),
            __('Template Thumbnails', 'educare-custom-template'),
            'manage_options',
            'educare-template-thumbnails',
            array($this, 'render_template_thumbnails_page')
        );
    }

    /** Render the thumbnails admin page */
    public function render_template_thumbnails_page() {
        if (!$this->current_user_is_super_admin()) {
            wp_die(__('You do not have permission to access this page.', 'educare-custom-template'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('Template Thumbnails', 'educare-custom-template') . '</h1>';
        $this->add_template_thumbnail_fields();
        echo '</div>';
    }
    
    /**
     * Enhance banner settings with contact fields
     */
    public function enhance_banner_settings($banner) {
        // Add default contact fields if they don't exist
        if (is_object($banner)) {
            if (!isset($banner->phone)) {
                $banner->phone = '';
            }
            if (!isset($banner->email)) {
                $banner->email = '';
            }
            if (!isset($banner->results_watermark)) {
                $banner->results_watermark = '';
            }
        } elseif (is_array($banner)) {
            if (!isset($banner['phone'])) {
                $banner['phone'] = '';
            }
            if (!isset($banner['email'])) {
                $banner['email'] = '';
            }
            if (!isset($banner['results_watermark'])) {
                $banner['results_watermark'] = '';
            }
        }
        
        return $banner;
    }

    /**
     * Results card background watermark — Educare Card Settings (same form as banner/logos).
     */
    public function add_results_watermark_field() {
        $banner   = educare_check_status('banner');
        $wm_value = $this->get_banner_field($banner, 'results_watermark');
        $wm_url   = $wm_value ? $this->get_logo_url($wm_value) : false;
        ?>
        <div class="enhanced-logo-upload ect-results-watermark-settings">
            <h3><?php esc_html_e('Results Card Watermark', 'educare-custom-template'); ?></h3>
            <p class="description">
                <?php esc_html_e('Optional faint background image on the student results card (front-end and print). Upload a PNG or JPG with transparency or light artwork. Save Card Settings after choosing an image.', 'educare-custom-template'); ?>
            </p>
            <div class="logo-upload-section">
                <div class="logo-upload-container">
                    <div class="logo-preview" id="results-watermark-preview">
                        <?php
                        if ( $wm_url ) {
                            echo '<img src="' . esc_url( $wm_url ) . '" alt="" class="logo-preview-img">';
                        }
                        ?>
                    </div>
                    <div class="logo-upload-controls">
                        <button type="button" class="button button-secondary" id="upload-results-watermark">
                            <?php esc_html_e('Select watermark image', 'educare-custom-template'); ?>
                        </button>
                        <button type="button" class="button button-link-delete" id="remove-results-watermark" <?php echo $wm_value ? '' : ' style="display:none;"'; ?>>
                            <?php esc_html_e('Remove', 'educare-custom-template'); ?>
                        </button>
                    </div>
                    <input type="hidden" name="banner[results_watermark]" id="results-watermark-input" value="<?php echo esc_attr( (string) $wm_value ); ?>">
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Permissions: super admin on multisite, else manage_options
     */
    private function current_user_is_super_admin() {
        if (is_multisite()) {
            return is_super_admin();
        }
        return current_user_can('manage_options');
    }

    /** AJAX: set template thumbnail */
    public function handle_set_template_thumbnail() {
        check_ajax_referer('educare_template_thumb', 'nonce');

        if (!$this->current_user_is_super_admin()) {
            wp_send_json_error('Insufficient permissions');
        }

        $template = sanitize_text_field($_POST['template'] ?? ''); // 'bos', 'hmis', or 'hmis_legacy'
        $attachment_id = isset($_POST['attachment_id']) ? (int)$_POST['attachment_id'] : 0;
        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';

        if (!$template || (!$attachment_id && !$url)) {
            wp_send_json_error('Missing data');
        }

        $thumb_options = array(
            'bos'         => 'educare_custom_template_thumbnail',
            'hmis'        => 'educare_arabic_rtl_template_thumbnail',
            'hmis_legacy' => 'educare_arabic_rtl_template_legacy_thumbnail',
        );
        $option_key = isset($thumb_options[ $template ]) ? $thumb_options[ $template ] : 'educare_custom_template_thumbnail';

        // Prefer URL; fallback to attachment ID
        $value = $url ?: $attachment_id;
        update_option($option_key, $value);

        wp_send_json_success(array(
            'message' => __('Template thumbnail updated.', 'educare-custom-template'),
            'url' => $url ?: wp_get_attachment_image_url($attachment_id, 'full')
        ));
    }

    /** AJAX: remove template thumbnail */
    public function handle_remove_template_thumbnail() {
        check_ajax_referer('educare_template_thumb', 'nonce');

        if (!$this->current_user_is_super_admin()) {
            wp_send_json_error('Insufficient permissions');
        }

        $template = sanitize_text_field($_POST['template'] ?? '');
        if (!$template) {
            wp_send_json_error('Missing data');
        }
        $thumb_options = array(
            'bos'         => 'educare_custom_template_thumbnail',
            'hmis'        => 'educare_arabic_rtl_template_thumbnail',
            'hmis_legacy' => 'educare_arabic_rtl_template_legacy_thumbnail',
        );
        $option_key = isset($thumb_options[ $template ]) ? $thumb_options[ $template ] : 'educare_custom_template_thumbnail';
        delete_option($option_key);

        wp_send_json_success(array(
            'message' => __('Template thumbnail removed.', 'educare-custom-template')
        ));
    }
}

// Initialization happens from the main plugin bootstrap to avoid duplicate instances