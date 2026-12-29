<?php
/*
 * Plugin Name: School Management Pro
 * Plugin URI: https://github.com/tedris94/plugins/tree/main/school-management-pro
 * Description: Proprietary Hyperion EduSuite / School Management Pro. Lifetime-licensed Weblizar codebase, now owned and extensively customized, updated, restructured, and reconstructed by Hyperion Tech Hub (Idris Bala Usman / tedris94) for live school portals, fees, inventory, and Educare migration.
 * Version: 10.6.3.3
 * Author: Hyperion Tech Hub (Idris Bala Usman)
 * Author URI: https://github.com/tedris94
 * Text Domain: school-management
 *
 * OWNERSHIP AND CUSTOMIZATION:
 * Lifetime School Management Pro license purchased by Hyperion Tech Hub (Idris Bala Usman).
 * This tree is the proprietary, heavily customized product used on live school sites.
 * Original School Management Pro codebase by Weblizar. Subsequent product work by tedris94.
 * Contact: u.idris@hyperiontechhub.com
 * Website: https://hyperiontechhub.com
 * GitHub: https://github.com/tedris94/plugins
 */

defined( 'ABSPATH' ) || die();

if ( ! defined( 'WLSM_PLUGIN_URL' ) ) {
	define( 'WLSM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'WLSM_PLUGIN_DIR_PATH' ) ) {
	define( 'WLSM_PLUGIN_DIR_PATH', plugin_dir_path( __FILE__ ) );
}

define( 'WLSM_WEBLIZAR_PLUGIN_URL', 'https://weblizar.com/plugins/school-management/' );
define( 'WLSM_VERSION', '10.6.3.3' );

final class WLSM_School_Management {
	private static $instance = NULL;

	private function __construct() {
		$this->initialize_hooks();
		$this->setup_database();
	}

	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function initialize_hooks() {
		if ( is_admin() ) {
			require_once WLSM_PLUGIN_DIR_PATH . 'admin/admin.php';
		}
		require_once WLSM_PLUGIN_DIR_PATH . 'public/public.php';
	}

	private function setup_database() {
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/WLSM_Database.php';
		register_activation_hook( __FILE__, array( 'WLSM_Database', 'activation' ) );
		register_deactivation_hook( __FILE__, array( 'WLSM_Database', 'deactivation' ) );
		register_uninstall_hook( __FILE__, array( 'WLSM_Database', 'uninstall' ) );
	}
}
WLSM_School_Management::get_instance();
