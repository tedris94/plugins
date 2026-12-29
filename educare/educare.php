<?php
/**
 * @package		Educare
 * @version 	3.4.9
 * @author	  	FixBD <fixbd.org@gmail.com>
 * @copyright  	GPL-2.0+
 * @link		http://github.com/fixbd/educare
 * @license  	https://codecanyon.net/licenses/standard
 * 
 * Plugin Name:  Educare
 * Plugin URI:	 https://github.com/tedris94/plugins/tree/main/educare
 * Description:	 Proprietary Educare school and results management system. Lifetime-licensed Educare codebase, now owned and extensively customized by Hyperion Tech Hub (Idris Bala Usman / tedris94) for live school portals, fees, report cards, role control, and result publishing.
 * Version:      3.4.9
 * Author:       Hyperion Tech Hub (Idris Bala Usman)
 * Author URI:   https://github.com/tedris94
 * License:		 GPL-2.0+
 * Text Domain:  educare
 * 
 * OWNERSHIP AND CUSTOMIZATION:
 * Lifetime Educare license purchased by Hyperion Tech Hub (Idris Bala Usman).
 * This tree is the proprietary, heavily customized Educare used on live school sites.
 * Original Educare codebase by FixBD. Subsequent product work by tedris94.
 * Contact: u.idris@hyperiontechhub.com
 * Website: https://hyperiontechhub.com
 * GitHub: https://github.com/tedris94/plugins
 * 
 * Custom modifications include:
 * - Enhanced access control system with proper capability checks
 * - Fixed teacher subject assignment and filtering vulnerabilities
 * - Improved marksheet security with deletion protection
 * - Enhanced password handling during teacher profile editing
 * - Comprehensive security audit and vulnerability patching
 * - Integration with custom role management system
 * - Fee management, payment blacklist, and payment gateway flows
 * - Results filler with OCR, bulk results, prior-term backfill, and subject/email sync
 * - Forced password reset, impersonation, signatures, and school report-card workflows
 * 
 * Attention please...
 * Educare is a free software; you can redistribute it and/or modify it under the terms of the GNU
 * General Public License as published by the Free Software Foundation. either version 2 of the License,
 * or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without
 * even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * You should have received a copy of the GNU General Public License along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

// Prevent direct access to the file
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Make it simple! (Define paths)
// You can use ### include "your/url/files.php";
define('EDUCARE_VERSION', '3.4.9');
define('EDUCARE_SETTINGS_VERSION', '1.0');
define('EDUCARE_RESULTS_VERSION', '1.0');
define('EDUCARE_DIR', plugin_dir_path(__FILE__));
define('EDUCARE_INC', EDUCARE_DIR.'includes'.'/');
define('EDUCARE_ADMIN', EDUCARE_INC.'admin'.'/');
define('EDUCARE_TEMP', EDUCARE_DIR.'templates'.'/');
define('EDUCARE_FOLDER', basename(dirname(__FILE__)));
define('EDUCARE_URL', plugin_dir_url(EDUCARE_FOLDER).EDUCARE_FOLDER.'/');

function educare_load_translation() {
    load_plugin_textdomain('educare', false, EDUCARE_FOLDER . '/languages/');
}

add_action('plugins_loaded', 'educare_load_translation');

// Load compatibility layer for missing dependencies
// Use plugins_loaded hook with low priority to ensure School Management Pro loads first
add_action('plugins_loaded', 'educare_load_compatibility_layer', 5);

function educare_load_compatibility_layer() {
    // Only load compatibility shim if School Management Pro is NOT active
    // School Management Pro provides the full WLSM_Helper class; our shim is only a fallback
    if (!defined('WLSM_PLUGIN_DIR_PATH') && !defined('WLSM_PLUGIN_URL')) {
        require_once(EDUCARE_INC.'educare-compatibility.php');
    }
}

// Include plugin functions
require_once(EDUCARE_INC.'functions.php');
// Keep result and School Management emails aligned with Educare students
require_once(EDUCARE_INC.'educare-email-sync.php');
// Create a database table for plugin settings and student results system
require_once(EDUCARE_INC.'database/educare-database.php');
// Include deletion whitelist management
require_once(EDUCARE_INC.'admin/deletion-whitelist.php');
// Include payment default blacklist (blocks fee defaulters from login, results, result emails)
require_once(EDUCARE_INC.'admin/payment-blacklist.php');
// Include principal setup menu
require_once(EDUCARE_INC.'admin/principal-setup-menu.php');
// Include masters/mistresss setup menu
require_once(EDUCARE_INC.'admin/masters-mistresss-setup-menu.php');
// Include master/mistress class signature page (teacher-facing)
require_once(EDUCARE_INC.'admin/master-mistress-signature-menu.php');
// Include upload handler for secure signature uploads and related AJAX endpoints
require_once(EDUCARE_INC.'upload-handler.php');
// Include Profile Link Setter module (consolidated wp-login-styler functionality)
require_once(EDUCARE_INC.'admin/profile-link-setter.php');
// Temporary password enforcement (redirect to edit-profiles until password changed)
require_once(EDUCARE_INC.'educare-forced-password-reset.php');
// Include Profile Link Setter migration script
require_once(EDUCARE_INC.'admin/profile-link-setter-migration.php');
// Include secure admin-only user impersonation module (fail-safe include).
$educare_user_impersonation_file = EDUCARE_INC . 'admin/user-impersonation.php';
if (file_exists($educare_user_impersonation_file)) {
	require_once($educare_user_impersonation_file);
}
// Include Export/Import functionality
require_once(EDUCARE_INC.'support/educare-import-export.php');
// Results Filler wizard (totals → CA/exam split → ratings → download)
require_once(EDUCARE_INC.'support/educare-results-filler.php');
require_once(EDUCARE_INC.'support/educare-results-filler-ocr.php');
// Class-wise bulk result editing on All Results
require_once(EDUCARE_INC.'support/educare-bulk-results.php');
// Batch backfill for missing 1st/2nd Term (100%) columns
require_once(EDUCARE_INC.'support/educare-prior-term-backfill.php');
// Include Fee Management Database
require_once(EDUCARE_INC.'database/educare-fees-database.php');
// Include Payment Gateway Integration
require_once(EDUCARE_INC.'payment-gateway.php');
// Include Fee Management AJAX Handlers
require_once(EDUCARE_INC.'fee-ajax-handlers.php');
// Include Fee Payment Shortcode
require_once(EDUCARE_INC.'support/shortcode/educare-fee-payment.php');
// Include Payment Receipt Shortcode
require_once(EDUCARE_INC.'support/shortcode/educare-payment-receipt.php');
// Include Fee Payment Setup
require_once(EDUCARE_INC.'fee-payment-setup.php');

// Active action
register_activation_hook( __FILE__, 'educare_database_table' );
// Create fee management tables on activation
register_activation_hook( __FILE__, 'educare_create_fee_tables' );
// Add educare roles and capabilites when active
register_activation_hook( __FILE__, 'educare_roles_caps' );
// Uninstall action
register_uninstall_hook( __FILE__, 'educare_uninstall_action' );

// Early hook to catch marks form submission before any redirects
add_action('init', 'educare_catch_marks_submission', 1);
function educare_catch_marks_submission() {
	// Only process on admin pages and if POST data exists
	if (!is_admin() || empty($_POST)) {
		return;
	}
	
	// Check if this is a marks form submission
	if (isset($_POST['crud_marks']) || isset($_POST['add_marks']) || isset($_POST['publish_marks'])) {
		// Determine if this is a publish action
		// Check multiple ways: direct publish_marks POST, or check if it's in the raw POST data
		$publish = false;
		
		// Method 1: Check if publish_marks is in $_POST
		if (isset($_POST['publish_marks'])) {
			$publish_val = $_POST['publish_marks'];
			if (is_array($publish_val)) {
				$publish_val = end($publish_val);
			}
			if ($publish_val === 'Publish' || $publish_val === '1' || (is_string($publish_val) && trim($publish_val) !== '')) {
				$publish = true;
			}
		}
		
		// Method 2: Check raw input stream for publish_marks (in case it's not in $_POST)
		if (!$publish) {
			$raw_input = file_get_contents('php://input');
			if (strpos($raw_input, 'publish_marks') !== false) {
				// Parse the raw input to find publish_marks value
				if (preg_match('/publish_marks=([^&]*)/', $raw_input, $matches)) {
					$publish_val = urldecode($matches[1]);
					if ($publish_val === 'Publish' || $publish_val === '1') {
						$publish = true;
						// Add it to $_POST so educare_save_marks can see it
						$_POST['publish_marks'] = '1';
					}
				}
			}
		}
		
		// If publish is detected, ensure it's in $_POST for the normal processing flow
		// Don't call educare_save_marks directly here - let the normal WordPress flow handle it
		// This ensures all required functions are loaded
		if ($publish && !isset($_POST['publish_marks'])) {
			$_POST['publish_marks'] = '1';
		}
		
		// If publish is true but no marks, initialize empty marks array to allow publishing with empty marks
		if ($publish && (!isset($_POST['marks']) || !is_array($_POST['marks']))) {
			$_POST['marks'] = array();
		}
	}
}

/**
 * Adds custom action links to the plugin entry in the WordPress admin dashboard.
 *
 * This function is used to modify the action links displayed for the plugin in the
 * list of installed plugins in the WordPress admin dashboard. The action links provide
 * quick access to specific pages or actions related to the plugin.
 *
 * @param array $links An array of existing action links for the plugin.
 * @param string $file The main file of the current plugin.
 * @return array Modified array of action links.
 */
if (!function_exists('educare_action_links')) {
    
    function educare_action_links( $links, $file ) {
        static $educare;
        
        if (!$educare) {
            $educare = plugin_basename(__FILE__);
        }

        $action_links = array (
            // 'link || lug' => 'titile',
            'settings' => 'Settings',
            'management' => 'Management',
            'all-results' => 'All Results',
            'all-students' => 'All Students'
        );

        foreach ($action_links as $url => $title) {
            if ($file == $educare) {
                $url = admin_url( 'admin.php?page=educare-' . $url );
                $in = '<a href="'. esc_url($url) .'">'. esc_html($title) .'</a>';
                 // Add action link
                array_unshift($links, $in);
            }
        }
        
        return $links;
    }

    // add options after plugin activation
    add_filter( 'plugin_action_links', 'educare_action_links', 10, 2 );
}