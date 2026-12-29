<?php
/**
 * @package     Educare Custom Template
 * @version     1.0.1
 * @author      Hyperion Tech Hub (Idris Bala Usman) <u.idris@hyperiontechhub.com>
 * @copyright   GPL-2.0+
 * @link        https://github.com/tedris94/plugins/tree/main/educare-custom-template
 * @license     https://www.gnu.org/licenses/gpl-2.0.html
 * 
 * Plugin Name:     Educare Custom Template
 * Plugin URI:      https://github.com/tedris94/plugins/tree/main/educare-custom-template
 * Description:     Custom report card template addon for Educare plugin with advanced grading system and professional layout design.
 * Version:         1.0.1
 * Author:          Hyperion Tech Hub (Idris Bala Usman)
 * Author URI:      https://github.com/tedris94
 * License:         GPL-2.0+
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:     educare-custom-template
 * Domain Path:     /languages
 * Requires at least: 5.0
 * Tested up to:    6.4
 * Requires PHP:    7.2
 * Requires Plugins: educare
 * Network:         false
 * 
 * Educare Custom Template is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 * 
 * Educare Custom Template is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with Educare Custom Template. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 * 
 * For support and inquiries, contact:
 * Website: https://hyperiontechhub.com
 * Email: info@hyperiontechhub.com
 * Author: u.idris@hyperiontechhub.com
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('EDUCARE_CUSTOM_TEMPLATE_VERSION', '1.0.2');
define('EDUCARE_CUSTOM_TEMPLATE_PATH', plugin_dir_path(__FILE__));
define('EDUCARE_CUSTOM_TEMPLATE_URL', plugin_dir_url(__FILE__));

/**
 * One-time migration: typo fix lagacy → legacy for stored results_card_template value.
 */
function educare_custom_template_migrate_lagacy_name() {
    if (get_option('educare_ct_migrated_lagacy_legacy')) {
        return;
    }
    global $wpdb;
    $table = $wpdb->prefix . 'educare_settings';
    $row = $wpdb->get_row($wpdb->prepare("SELECT id, data FROM {$table} WHERE list = %s LIMIT 1", 'Settings'));
    if (!$row || empty($row->data)) {
        update_option('educare_ct_migrated_lagacy_legacy', '1');
        return;
    }
    $data = json_decode($row->data);
    if (!is_object($data) || !isset($data->results_card_template) || $data->results_card_template !== 'educare_custom_template_lagacy') {
        update_option('educare_ct_migrated_lagacy_legacy', '1');
        return;
    }
    $data->results_card_template = 'educare_custom_template_legacy';
    $wpdb->update(
        $table,
        array('data' => wp_json_encode($data)),
        array('id' => (int) $row->id),
        array('%s'),
        array('%d')
    );
    update_option('educare_ct_migrated_lagacy_legacy', '1');
}

/**
 * Copy custom thumbnail option if only the old typo key was set.
 */
function educare_custom_template_migrate_lagacy_thumbnail_option() {
    $old = get_option('educare_custom_template_lagacy_thumbnail', '');
    if ($old !== '' && get_option('educare_custom_template_legacy_thumbnail', '') === '') {
        update_option('educare_custom_template_legacy_thumbnail', $old);
    }
}
add_action('plugins_loaded', 'educare_custom_template_migrate_lagacy_thumbnail_option', 3);

add_action('plugins_loaded', 'educare_custom_template_migrate_lagacy_name', 3);

/**
 * Initialize the plugin
 */
function educare_custom_template_init() {
    // Check if Educare plugin is active
    if (!function_exists('educare_check_status')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>' . __('Educare Custom Template requires the Educare plugin to be installed and activated.', 'educare-custom-template') . '</p></div>';
        });
        return;
    }

    // Include required files
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'includes/class-educare-custom-template.php';
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'includes/class-educare-custom-template-settings.php';
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'templates/report-card-template.php';
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'templates/report-card-template-legacy.php';
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'templates/report-card-template-arabic-rtl.php';
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'templates/report-card-template-arabic-rtl-legacy.php';
    
    // Include enhanced banner settings for phone/email and logo upload fix
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'enhance-banner-settings.php';
    
    // Include phone formatting fix
    require_once EDUCARE_CUSTOM_TEMPLATE_PATH . 'fix-phone-formatting.php';
    
    // Initialize classes
    global $educare_custom_template;
    $educare_custom_template = new Educare_Custom_Template();
    new Educare_Custom_Template_Settings();
    

}

// Hook into WordPress
add_action('plugins_loaded', 'educare_custom_template_init');

/**
 * Return the same CSS bundle as /results (fonts, screen, print, RTL) for PDF generation.
 *
 * @param bool|null $include_rtl Pass null to auto-detect from active template name.
 * @param bool      $use_local_font_urls Use file:// font paths for browser PDF generation.
 * @return string
 */
function educare_ct_results_print_css_bundle( $include_rtl = null, $use_local_font_urls = false ) {
    global $educare_custom_template;

    if ( ! $educare_custom_template instanceof Educare_Custom_Template ) {
        return '';
    }

    if ( null === $include_rtl && function_exists( 'educare_check_status' ) ) {
        $template = (string) educare_check_status( 'results_card_template' );
        $include_rtl = ( stripos( $template, 'arabic' ) !== false || stripos( $template, 'rtl' ) !== false );
    }

    if ( null === $include_rtl ) {
        $include_rtl = true;
    }

    return $educare_custom_template->get_results_print_stylesheet_bundle( (bool) $include_rtl, (bool) $use_local_font_urls );
}

// Activation hook to register grading key setting
register_activation_hook(__FILE__, 'educare_custom_template_activate');

function educare_custom_template_activate() {
    // Add grading_key setting to Educare settings
    if (function_exists('educare_check_status')) {
        $settings = get_option('educare_settings', array());
        if (!isset($settings['grading_key'])) {
            $settings['grading_key'] = 'unchecked';
            update_option('educare_settings', $settings);
        }
    }
} 