<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Add menu in admin dashboard
 * 
 * == Valited menu are ==
 * - All Students 					(@since 1.2.4)
 * - All Teachers 					(@since 1.2.5)
 * - All Results 						(@since 1.0.0)
 * - Attendance							(@since 1.2.4)
 * - Mark Sheet							(@since 1.2.4)
 * - Performance						(@since 1.4.0)
 * - Management							(@since 1.4.0)
 * - Settings 							(@since 1.0.0)
 * - About Us								(@since 1.0.0)
 * 
 * @since 1.0.0
 * @last-update 1.4.0
 *
 * @return void
 */

/**
 * Capabilities that unlock any Educare admin submenu.
 *
 * @return string[]
 */
function educare_get_submenu_access_capabilities() {
	return array(
		'access_educare_all_students',
		'access_educare_all_teachers',
		'access_educare_all_results',
		'access_educare_attendance',
		'access_educare_mark_sheet',
		'access_educare_fee_management',
		'access_educare_performance',
		'access_educare_management',
		'access_educare_settings',
		'access_educare_about_us',
		'access_educare_payment_blacklist',
		'educare_export_results',
		'educare_import_results',
		'manage_educare_principal_signatures',
		'access_educare_principal_signatures',
		'manage_educare_master_mistress_signatures',
		'view_educare_results',
		'edit_educare_results',
		'manage_educare_exams',
		'educare_examadmin',
		'view_educare_marksheets',
		'edit_educare_marksheets',
		'manage_educare_marks',
		'view_educare_students',
		'edit_educare_students',
	);
}

/**
 * Map parent Educare menu access to any submenu capability the user already has.
 *
 * Teachers / master-mistress often have access_educare_all_results without
 * access_educare_all_students; without this, WordPress reparents the menu and
 * mobile browsers can resolve admin links against the front-end (404).
 *
 * @param string[] $caps    Primitive caps.
 * @param string   $cap     Requested cap.
 * @param int      $user_id User ID.
 * @param array    $args    Extra args.
 * @return string[]
 */
function educare_map_educare_dashboard_cap( $caps, $cap, $user_id, $args ) {
	if ( 'access_educare_dashboard' !== $cap ) {
		return $caps;
	}

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array( 'do_not_allow' );
	}

	foreach ( educare_get_submenu_access_capabilities() as $page_cap ) {
		if ( ! empty( $user->allcaps[ $page_cap ] ) ) {
			return array( 'exist' );
		}
	}

	return array( 'do_not_allow' );
}
add_filter( 'map_meta_cap', 'educare_map_educare_dashboard_cap', 10, 4 );

/**
 * Resolve the capability required for an Educare admin page slug.
 *
 * @param string $page_slug Page slug (educare-all-results or educare_all-results).
 * @return string
 */
function educare_get_capability_for_admin_page_slug( $page_slug ) {
	$page_slug = function_exists( 'educare_normalize_admin_page_slug' )
		? educare_normalize_admin_page_slug( $page_slug )
		: sanitize_text_field( (string) $page_slug );

	return 'access_' . str_replace( '-', '_', $page_slug );
}

/**
 * Whether a user may open a given Educare admin screen.
 *
 * @param string $page_slug Page slug.
 * @param int    $user_id   User ID. 0 = current user.
 * @return bool
 */
function educare_user_can_access_admin_page( $page_slug, $user_id = 0 ) {
	if ( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}
		if ( user_can( $user, 'manage_options' ) ) {
			return true;
		}
		$cap = educare_get_capability_for_admin_page_slug( $page_slug );
		return user_can( $user, $cap ) || educare_user_has_alternative_page_cap( $page_slug, $user_id );
	}

	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	return current_user_can( educare_get_capability_for_admin_page_slug( $page_slug ) )
		|| educare_user_has_alternative_page_cap( $page_slug );
}

/**
 * Fine-grained caps that also unlock a given Educare admin screen.
 *
 * @param string $page_cap Menu capability (e.g. access_educare_all_results).
 * @return string[]
 */
function educare_get_alternative_caps_for_page_cap( $page_cap ) {
	$map = array(
		'access_educare_all_results'  => array( 'view_educare_results', 'edit_educare_results', 'manage_educare_exams', 'educare_examadmin' ),
		'access_educare_mark_sheet'   => array( 'manage_educare_marks', 'view_educare_marksheets', 'edit_educare_marksheets' ),
		'access_educare_all_students' => array( 'view_educare_students', 'edit_educare_students', 'add_educare_students' ),
		'access_educare_all_teachers' => array( 'view_educare_teachers', 'edit_educare_teachers' ),
	);

	return isset( $map[ $page_cap ] ) ? $map[ $page_cap ] : array();
}

/**
 * @param string $page_slug Educare admin page slug.
 * @param int    $user_id   User ID. 0 = current user.
 * @return bool
 */
function educare_user_has_alternative_page_cap( $page_slug, $user_id = 0 ) {
	$page_cap = educare_get_capability_for_admin_page_slug( $page_slug );
	$alts     = educare_get_alternative_caps_for_page_cap( $page_cap );

	foreach ( $alts as $alt_cap ) {
		if ( $user_id ) {
			if ( user_can( $user_id, $alt_cap ) ) {
				return true;
			}
		} elseif ( current_user_can( $alt_cap ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Let result/mark/student menu caps pass when a user has the fine-grained equivalent.
 *
 * @param string[] $caps    Primitive caps.
 * @param string   $cap     Requested cap.
 * @param int      $user_id User ID.
 * @param array    $args    Extra args.
 * @return string[]
 */
function educare_map_educare_page_caps( $caps, $cap, $user_id, $args ) {
	$alts = educare_get_alternative_caps_for_page_cap( $cap );
	if ( empty( $alts ) ) {
		return $caps;
	}

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array( 'do_not_allow' );
	}

	if ( ! empty( $user->allcaps[ $cap ] ) ) {
		return array( 'exist' );
	}

	foreach ( $alts as $alt_cap ) {
		if ( ! empty( $user->allcaps[ $alt_cap ] ) ) {
			return array( 'exist' );
		}
	}

	return $caps;
}
add_filter( 'map_meta_cap', 'educare_map_educare_page_caps', 10, 4 );

/**
 * Redirect front-end requests that carry Educare wp-admin page slugs.
 *
 * On mobile, relative admin.php links can resolve against the site root and hit
 * the theme 404. Send logged-in users with the right cap to wp-admin instead.
 */
function educare_redirect_admin_page_queries_from_frontend() {
	if ( is_admin() ) {
		return;
	}

	$page = '';
	if ( ! empty( $_GET['page'] ) ) {
		$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
	} elseif ( ! empty( $_SERVER['REQUEST_URI'] ) && preg_match( '#/admin\.php\?.*[?&]page=([^&]+)#', wp_unslash( $_SERVER['REQUEST_URI'] ), $matches ) ) {
		$page = sanitize_text_field( rawurldecode( $matches[1] ) );
	}

	if ( '' === $page || ! preg_match( '/^educare[-_]/', $page ) ) {
		return;
	}

	$page = function_exists( 'educare_normalize_admin_page_slug' )
		? educare_normalize_admin_page_slug( $page )
		: $page;

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	if ( ! educare_user_can_access_admin_page( $page ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
	exit;
}
add_action( 'template_redirect', 'educare_redirect_admin_page_queries_from_frontend', 1 );

/**
 * Normalize educare_all-* page slugs before WordPress checks admin access.
 *
 * Core compares $_GET['page'] to submenu slugs with strict equality. Mobile or
 * reparented menus can send educare_all-results while the registered slug is
 * educare-all-results, which triggers "Sorry, you are not allowed…".
 */
function educare_normalize_admin_page_request() {
	if ( empty( $_GET['page'] ) ) {
		return;
	}

	$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
	if ( ! preg_match( '/^educare_/', $page ) ) {
		return;
	}

	$normalized = function_exists( 'educare_normalize_admin_page_slug' )
		? educare_normalize_admin_page_slug( $page )
		: preg_replace( '/^educare_/', 'educare-', $page, 1 );

	$_GET['page']     = $normalized;
	$_REQUEST['page'] = $normalized;

	global $plugin_page;
	if ( isset( $plugin_page ) ) {
		$plugin_page = $normalized;
	}
}
add_action( '_admin_menu', 'educare_normalize_admin_page_request', 0 );

/**
 * Ensure Educare screens stay registered after capability sync / map_meta_cap.
 */
function educare_repair_educare_admin_menu_access() {
	educare_sync_current_user_menu_page_caps();

	global $_wp_submenu_nopriv, $_registered_pages, $submenu;

	$parent_slug = 'educare-all-students';
	$pages       = array(
		'educare-all-students',
		'educare-all-teachers',
		'educare-all-results',
		'educare-attendance',
		'educare-mark-sheet',
		'educare-fee-management',
		'educare-performance',
		'educare-management',
		'educare-settings',
		'educare-about-us',
	);

	foreach ( $pages as $page_slug ) {
		if ( ! educare_user_can_access_admin_page( $page_slug ) ) {
			continue;
		}

		unset( $_wp_submenu_nopriv[ $parent_slug ][ $page_slug ] );

		$hookname = get_plugin_page_hookname( $page_slug, $parent_slug );
		$_registered_pages[ $hookname ] = true;
	}

	if ( empty( $submenu[ $parent_slug ] ) ) {
		return;
	}

	foreach ( $submenu[ $parent_slug ] as $item ) {
		$slug = isset( $item[2] ) ? (string) $item[2] : '';
		if ( '' === $slug || ! preg_match( '/^educare[-_]/', $slug ) ) {
			continue;
		}

		$canonical = function_exists( 'educare_normalize_admin_page_slug' )
			? educare_normalize_admin_page_slug( $slug )
			: $slug;

		if ( ! educare_user_can_access_admin_page( $canonical ) ) {
			continue;
		}

		unset( $_wp_submenu_nopriv[ $parent_slug ][ $slug ] );
		$_registered_pages[ get_plugin_page_hookname( $slug, $parent_slug ) ]         = true;
		$_registered_pages[ get_plugin_page_hookname( $canonical, $parent_slug ) ] = true;
	}
}
add_action( 'admin_menu', 'educare_repair_educare_admin_menu_access', 999 );

/**
 * Normalize Educare admin menu links on mobile (folded sidebar uses touch targets).
 */
function educare_admin_menu_mobile_link_fix() {
	?>
	<script id="educare-admin-menu-mobile-fix">
	(function () {
		function fixEducareAdminMenuLinks() {
			var links = document.querySelectorAll('#adminmenu a[href*="page=educare"]');
			if (!links.length) {
				return;
			}
			var adminBase = <?php echo wp_json_encode( trailingslashit( admin_url() ) ); ?>;
			links.forEach(function (link) {
				var href = link.getAttribute('href');
				if (!href || href.indexOf('http') === 0 || href.indexOf('//') === 0) {
					return;
				}
				if (href.indexOf('admin.php') === 0) {
					link.setAttribute('href', adminBase + href);
				} else if (href.charAt(0) === '?') {
					link.setAttribute('href', adminBase + 'admin.php' + href);
				}
			});
		}
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fixEducareAdminMenuLinks);
		} else {
			fixEducareAdminMenuLinks();
		}
	})();
	</script>
	<?php
}
add_action( 'admin_print_footer_scripts', 'educare_admin_menu_mobile_link_fix', 20 );

/**
 * Prevent Educare submenu hover flicker caused by a very long flyout menu.
 */
function educare_admin_menu_flicker_fix() {
	?>
	<style id="educare-admin-menu-fix">
	.folded #adminmenu #toplevel_page_educare-all-students .wp-submenu,
	.auto-fold #adminmenu #toplevel_page_educare-all-students .wp-submenu {
		max-height: calc(100vh - 48px);
		overflow-y: auto;
		overflow-x: hidden;
		scrollbar-width: thin;
	}
	.folded #adminmenu #toplevel_page_educare-all-students .wp-submenu::-webkit-scrollbar,
	.auto-fold #adminmenu #toplevel_page_educare-all-students .wp-submenu::-webkit-scrollbar {
		width: 6px;
	}
	.folded #adminmenu #toplevel_page_educare-all-students .wp-submenu::-webkit-scrollbar-thumb,
	.auto-fold #adminmenu #toplevel_page_educare-all-students .wp-submenu::-webkit-scrollbar-thumb {
		background: rgba(255, 255, 255, 0.25);
		border-radius: 3px;
	}
	</style>
	<?php
}
add_action( 'admin_head', 'educare_admin_menu_flicker_fix' );

/**
 * Ensure per-user Educare caps from the role manager also unlock the parent menu.
 */
function educare_sync_current_user_dashboard_cap() {
	if ( ! is_user_logged_in() || current_user_can( 'access_educare_dashboard' ) ) {
		return;
	}

	foreach ( educare_get_submenu_access_capabilities() as $cap ) {
		if ( current_user_can( $cap ) ) {
			$user = wp_get_current_user();
			$user->add_cap( 'access_educare_dashboard', true );
			break;
		}
	}

	educare_sync_current_user_menu_page_caps();
}
add_action( 'init', 'educare_sync_current_user_dashboard_cap', 20 );
add_action( 'admin_init', 'educare_sync_current_user_dashboard_cap', 1 );

/**
 * Mirror fine-grained result/student caps onto menu page caps when missing.
 */
function educare_sync_current_user_menu_page_caps() {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$user   = wp_get_current_user();
	$grants = array(
		'access_educare_all_results'  => array( 'view_educare_results', 'edit_educare_results', 'manage_educare_exams', 'educare_examadmin' ),
		'access_educare_mark_sheet'   => array( 'manage_educare_marks', 'view_educare_marksheets', 'edit_educare_marksheets' ),
		'access_educare_all_students' => array( 'view_educare_students', 'edit_educare_students', 'add_educare_students' ),
	);

	foreach ( $grants as $target_cap => $source_caps ) {
		if ( user_can( $user, $target_cap ) ) {
			continue;
		}
		foreach ( $source_caps as $source_cap ) {
			if ( user_can( $user, $source_cap ) ) {
				$user->add_cap( $target_cap, true );
				break;
			}
		}
	}
}

function educare_menu() {
	// make educare main menu and sub menu global for Enqueue style & script (educare_enqueue_styles)
	global $educare_main_menu, $educare_sub_menu, $educare_slug_hook;

	// main menu
	// $educare_main_menu = add_menu_page('View Results', 'Educare', 'manage_options','educare-view-results','view_results',plugins_url('/Educare/assets/img/icon.svg'), 2 /*56*/);
	
	// Register and render admin bar menu items.
	$educare_main_menu = add_menu_page(
		__('All Students', 'educare'),
		'Educare',
		'access_educare_dashboard',
		'educare-all-students',
		'educare_admin_menu',
		'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300"><g fill="#033e44"><path d="M208.1 63.8q-.1 0-.2.1l-.3.1-75.2 35.2c-21.8 9.3-38.4 14.6-55 20q-.1 0-.2.1 0 0-.1.1 0 .1 0 .1 0 .1 0 .2 0 0 0 .1l47.6 177q0 0 0 .1.1 0 .1 0 0 .1.1.1 0 0 0 .1 0 0 .1 0 0 0 0 0 0 0 .1 0c2.4.6 4.6 1 6.4 1.3 1.3.2 2.4.3 3.3.3 1.7 0 2.9-.3 4-.6h.1l117.7-50.7q.3-.1.3-.4v-.1l-12.1-45.8q0 0-.1 0 0-.1 0-.1 0 0 0 0 0-.1-.1-.1 0 0 0 0-.1 0-.1-.1 0 0 0 0-.1 0-.1 0 0 0 0 0 0 0-.1 0 0 0 0 0 0 0 0 0-.1 0-.1 0 0 0 0 0l-80 36.8-4.8-18.2 80-37.8q0 0 .1-.1 0 0 .1-.1 0 0 0-.1 0 0 0-.1v-.1l-12.6-47q-.1-.1-.1-.1 0-.1 0-.1 0 0-.1 0 0-.1 0-.1-.1 0-.1 0-.1 0-.1 0-.1-.1-.1 0-.1 0-.1 0l-79.7 37.5-4.8-17.7 79.5-37.8q0 0 .1-.1 0 0 .1-.1 0 0 0-.1 0-.1 0-.2l-13-51.2q0 0-.1 0 0-.1 0-.1 0-.1-.1-.1 0 0-.1 0-.1-.1-.2-.1z"/><path d="M117.1 113.5c-11.7 3.4-24 6.9-35.3 6.9q-4.1 0-8.2-.7c-13.5-2.4-25-11.7-29.3-21-4.5-9.6-1-18.6 1.8-26l6 3.5c-4 5-7.3 9.2-8.4 14.2s0 11 1.3 18v-.2l39.1 147.3-.3-.7.1.1c4.9 10 9.3 19 16.2 24.7 6.8 5.6 16.3 8.1 26.9 10.7q.7.2 1.3.6.6.4.9 1 .4.6.5 1.3.1.7-.1 1.4-.2.7-.6 1.2-.4.6-1 1-.6.4-1.3.5-.7.1-1.4-.1c-10.2-2.6-21.4-5.3-29.7-12.1-8.3-6.9-13.4-17.5-18.1-27.1h-.1q-.1-.4-.2-.7L38.1 110q0-.1-.1-.3c-1.2-6.6-2.7-14.2-1.2-20.9 1.5-6.8 6-12.3 9.8-17.1.5-.6 1.3-1.1 2.1-1.3.9-.1 1.7 0 2.4.5a3.14 3.14 0 0 1 1.6 1.8c.3.8.3 1.7 0 2.5-2.9 7.8-5 14-2 20.5 3.3 7 12.7 14.9 24.2 17q3.3.6 6.9.6c10.1 0 21.4-3.2 33.3-6.6q.7-.2 1.4-.1.7.1 1.3.4.7.3 1.1.9.4.6.6 1.2.2.7.1 1.4-.1.8-.4 1.4-.3.6-.9 1-.6.5-1.2.6z"/></g><path d="M146.7 4.4q0 0 0 0L71.8 99.6q0 0 0 .1 0 0 .1 0L165.4 29q0-.1 0-.1 0 0 0 0L146.8 4.4q0 0-.1 0z" fill="#d10f0f"/><path fill-rule="evenodd" d="M191.7 25.1q0 0 0 0L82.8 106q0 0 0 0 0 .1 0 .1.1 0 .1 0L197.3 55v-.1l-5.6-29.8q0 0 0 0zM82.8 106z" fill="#f80000"/><path d="M93.4 1q-.1 0-.1 0L60.1 94.3q0 0 .1.1 0 0 0 0l50.2-62.3L93.4 1q0 0 0 0z" fill="#b40c0c"/></svg>' ),
		4
	);
	
	$educare_slug_hook = array();
	// Create submenu
	$educare_sub_menu = array(
		'All Students',
		'All Teachers',
		'All Results',
		'Attendance',
		'Mark Sheet',
		'Fee Management',
		'Performance',
		'Management',
		'Settings',
		'About Us'
	);

	// Apply submenu
	foreach ($educare_sub_menu as $value) {
		$slug = 'educare-'.str_replace(' ', '-', strtolower($value));
		$cap = 'access_'. str_replace('-', '_', $slug);
		// Keep slug/cap from "Performance" for compatibility; show "Promote" in the UI.
		$menu_label = ( $value === 'Performance' ) ? 'Promote' : $value;
		
		add_submenu_page(
			'educare-all-students',           // parent slug
			__($menu_label, 'educare'),            // page title
			__($menu_label, 'educare'),         		// menu title
			$cap,         										// capability
			$slug,		 												// slug
			'educare_admin_menu'        			// callback
		);
		
		array_push($educare_slug_hook, 'educare_page_'.$slug);
	}

}

add_action("admin_menu", "educare_menu");

/**
 * Add Student Management submenu after Send Result Email
 * Uses later priority to ensure it comes after the emailer plugin
 * 
 * @since 1.4.2
 */
function educare_add_student_management_menu() {
	// Add Student Management submenu for administrators and users with appropriate capabilities
	add_submenu_page(
		'educare-all-students',                    // Parent slug
		__('Student Management', 'educare'),       // Page title  
		__('Student Management', 'educare'),       // Menu title
		'manage_options',                         // Capability - use WordPress admin capability
		'educare-student-management',             // Menu slug
		'educare_student_management_page'         // Callback function
	);
}

// Add with priority 15 to come after the emailer plugin
add_action("admin_menu", "educare_add_student_management_menu", 15);

/**
 * Add Result Export submenu
 * Simple capability: educare_export_results
 */
function educare_add_result_export_menu() {
	add_submenu_page(
		'educare-all-students',
		__('Result Export', 'educare'),
		__('Result Export', 'educare'),
		'educare_export_results',  // Simple capability check
		'educare-result-export',
		'educare_result_export_page'
	);
}

add_action("admin_menu", "educare_add_result_export_menu", 16);

/** Callback for Result Export page */
function educare_result_export_page() {
	if (function_exists('educare_render_export_page')) {
		educare_render_export_page();
	} else {
		echo '<div class="wrap"><p>' . __('Export functionality not available.', 'educare') . '</p></div>';
	}
}

/**
 * Add Result Import submenu
 * Simple capability: educare_import_results
 */
function educare_add_result_import_menu() {
	add_submenu_page(
		'educare-all-students',
		__('Result Import', 'educare'),
		__('Result Import', 'educare'),
		'educare_import_results',  // Simple capability check
		'educare-result-import',
		'educare_result_import_page'
	);
}

add_action("admin_menu", "educare_add_result_import_menu", 17);

/** Callback for Result Import page */
function educare_result_import_page() {
	if (function_exists('educare_render_import_page')) {
		educare_render_import_page();
	} else {
		echo '<div class="wrap"><p>' . __('Import functionality not available.', 'educare') . '</p></div>';
	}
}

/**
 * Results Filler wizard — enter subject totals, auto-split CA/exam, ratings, download.
 */
function educare_add_results_filler_menu() {
	add_submenu_page(
		'educare-all-students',
		__('Results Filler', 'educare'),
		__('Results Filler', 'educare'),
		'educare_import_results',
		'educare-results-filler',
		'educare_results_filler_page'
	);
}
add_action('admin_menu', 'educare_add_results_filler_menu', 17);

/** Callback for Results Filler page */
function educare_results_filler_page() {
	include EDUCARE_ADMIN . 'menu/results-filler.php';
}

/**
 * Fill missing 1st/2nd Term scores from earlier saved results (batch tool).
 */
function educare_add_prior_term_backfill_menu() {
	if ( ! function_exists( 'educare_prior_term_backfill_user_can_run' ) || ! educare_prior_term_backfill_user_can_run() ) {
		return;
	}

	add_submenu_page(
		'educare-all-students',
		__( 'Fill Previous Terms', 'educare' ),
		__( 'Fill Previous Terms', 'educare' ),
		'edit_educare_results',
		'educare-fill-previous-terms',
		'educare_prior_term_backfill_page'
	);
}

add_action( 'admin_menu', 'educare_add_prior_term_backfill_menu', 18 );

/** Callback for Fill Previous Terms page */
function educare_prior_term_backfill_page() {
	include EDUCARE_ADMIN . 'menu/prior-term-backfill.php';
}

/**
 * Add Results Debug submenu for administrators
 * 
 * Shows the active results table, counts and latest rows to help diagnose publishing issues
 */
function educare_add_results_debug_menu() {
    if (!current_user_can('manage_options')) {
        return;
    }

    add_submenu_page(
        'educare-all-students',
        __('Results Debug', 'educare'),
        __('Results Debug', 'educare'),
        'manage_options',
        'educare-results-debug',
        'educare_results_debug_page'
    );
}

add_action('admin_menu', 'educare_add_results_debug_menu', 16);

/**
 * Add Results Fixer submenu for administrators
 * Provides quick backfill tools for Year/Class/Status on existing results rows
 */
function educare_add_results_fixer_menu() {
    if (!current_user_can('manage_options')) {
        return;
    }

    add_submenu_page(
        'educare-all-students',
        __('Results Fixer', 'educare'),
        __('Results Fixer', 'educare'),
        'manage_options',
        'educare-results-fixer',
        'educare_results_fixer_page'
    );
}

add_action('admin_menu', 'educare_add_results_fixer_menu', 17);

/** Callback for Results Fixer page */
function educare_results_fixer_page() {
    // Include the admin page content
    include EDUCARE_ADMIN . 'menu/results-fixer.php';
}

/**
 * Add Subject Sync submenu for administrators.
 */
function educare_add_subject_sync_menu() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	add_submenu_page(
		'educare-all-students',
		__( 'Subject Sync', 'educare' ),
		__( 'Subject Sync', 'educare' ),
		'manage_options',
		'educare-subject-sync',
		'educare_subject_sync_page'
	);
}

add_action( 'admin_menu', 'educare_add_subject_sync_menu', 17 );

/** Callback for Subject Sync page */
function educare_subject_sync_page() {
	include EDUCARE_ADMIN . 'menu/subject-sync.php';
}

/**
 * Add Assignment Scope Fixer submenu for administrators
 * Fixes NULL assignment_scope values for class teacher assignments
 */
function educare_add_assignment_scope_fixer_menu() {
    if (!current_user_can('manage_options')) {
        return;
    }

    add_submenu_page(
        'educare-all-students',
        __('Fix Assignment Scope', 'educare'),
        __('Fix Assignment Scope', 'educare'),
        'manage_options',
        'educare-fix-assignment-scope',
        'educare_fix_assignment_scope_page'
    );
}

add_action('admin_menu', 'educare_add_assignment_scope_fixer_menu', 18);

/** Callback for Assignment Scope Fixer page */
function educare_fix_assignment_scope_page() {
    // Include the admin page content
    include EDUCARE_ADMIN . 'menu/fix-assignment-scope.php';
}

/**
 * ### Function for menu callback
 *
 * Load (admin) page for specific page
 *
 * @since 1.2.4
 * @last-update 1.2.4
 *
 * @return void
 */

function educare_admin_menu() {
	global $educare_sub_menu;
	$educare_sub_menu = array_map('strtolower', $educare_sub_menu);
	$slug = '';

	if (isset($_GET['page'])) {
		$slug = sanitize_text_field( $_GET['page'] );
	}

	foreach ($educare_sub_menu as $page) {
		// $value = 'access_educare_'. strtolower(str_replace(' ', '_', $page));
		$page = str_replace(' ', '-', $page);
		$expected_slug = "educare-$page";
		$slug_matches  = function_exists( 'educare_admin_page_slug_matches' )
			? educare_admin_page_slug_matches( $expected_slug, $slug )
			: ( $expected_slug === $slug );
		if ( $slug_matches ) {
			// Avoid persistent overlay for student admin if JS is blocked/not loaded
			$current_user = wp_get_current_user();
			$has_student_admin_role = in_array('educare_student_admin', (array) $current_user->roles, true);
			if (!$has_student_admin_role) {
				echo '<div id="educare-loading"><div class="educare-spinner"></div></div>';
			}
			
			if (educare_database_check('educare_settings')) {
				educare_database_error_notice(true, 'educare_settings');
			} else {
				// Auto fix if anythink wrong in educare database
				echo educare_ai_fix();
				// include page data for specific page
				include (EDUCARE_ADMIN."menu/$page.php");
			}
		}
	}
}



/**
 * Educare roles and capabilities
 * @since 1.4.2
 * @last-update 1.4.2
 *
 * @return void
 */

 function educare_roles_caps() {
	// remove_role('educare_teachers');
	add_role(
		'educare_admin',
		'Educare Admin',
		array(
			// Dashboard
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,
			'delete_posts' => true,
		)
	);

	add_role(
		'educare_class_admin',
		'Educare Class Admin',
		array(
			// Dashboard
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,
			'delete_posts' => true,
			
			// Export/Import capabilities
			'educare_export_results' => true,  // Can export templates
			'educare_import_results' => true,  // Can import completed results
		)
	);

	add_role(
		'educare_teachers',
		'Educare Teachers',
		array(
			// Dashboard
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,
			// 'delete_posts' => true,

			// Custome capability
			'access_educare_attendance' => true,
			'access_educare_mark_sheet' => true,
			
			// Export/Import capabilities
			'educare_export_results' => true,  // Can export templates
			// Note: Import is not granted by default - only admins/class teachers can import
		)
	);

	// NEW: Educare Restricted User - Only View and Edit capabilities (NO Add/Delete)
	add_role(
		'educare_restricted_user',
		'Educare Restricted User',
		array(
			// Basic WordPress capabilities
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,
			
			// Educare VIEW capabilities only
			'view_educare_students' => true,
			'view_educare_teachers' => true,
			'view_educare_marksheets' => true,
			'view_educare_results' => true,
			
			// Educare EDIT capabilities only
			'edit_educare_students' => true,
			'edit_educare_teachers' => true,
			'edit_educare_marksheets' => true,
			'edit_educare_results' => true,
			
			// Attendance and mark sheet access
			'access_educare_attendance' => true,
			'access_educare_mark_sheet' => true,
			
			// Export/Import capabilities
			'educare_export_results' => true,  // Can export templates
			// Note: Import is not granted - only admins/class teachers can import
			
			// NO ADD capabilities - these are intentionally excluded:
			// 'add_educare_students' => false,
			// 'add_educare_teachers' => false, 
			// 'add_educare_marksheets' => false,
			
			// NO DELETE capabilities - these are intentionally excluded:
			// 'delete_educare_results' => false,
			// 'delete_posts' => false,
		)
	);

	// NEW: Educare Student Admin - focused student administration without full WP admin
	add_role(
		'educare_student_admin',
		'Educare Student Admin',
		array(
			// Basic WordPress capabilities
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,

			// Access to Educare main Students area
			'access_educare_all_students' => true,

			// Student management capabilities
			'add_educare_students' => true,
			'edit_educare_students' => true,
			'view_educare_students' => true,
			'manage_educare_student_terms' => true,

			// Filters capability to see "All" options
			'access_educare_comprehensive_filters' => true,
		)
	);

    // Master/Mistress role removed: no longer registered by Educare

	// Create Principal role with signature capabilities
	add_role(
		'educare_principal',
		'Educare Principal',
		array(
			'read' => true,
			'upload_files' => true,
			'edit_files' => true,
			'manage_educare_principal_signatures' => true,
			'access_educare_principal_signatures' => true,
			'manage_educare_principal_fields' => true,
			'edit_educare_principal_remarks' => true,
			// Add access to view results
			'access_educare_all_results' => true,
			'view_educare_results' => true,
			'edit_educare_results' => true,
			// Export/Import capabilities
			'educare_export_results' => true,
			'educare_import_results' => true
		)
	);

	$cap = array (
		'All Students',
		'All Teachers',
		'All Results',
		'Attendance',
		'Mark Sheet',
		'Fee Management',
		'Performance',
		'Management',
		'Settings',
		'About Us'
	);

	// Gets the educare_rules_role role object.
	$administrator = get_role( 'administrator' );
	$educare_admin = get_role( 'educare_admin' );
	$educare_teachers = get_role( 'educare_teachers' );
	$educare_restricted_user = get_role( 'educare_restricted_user' );
	$educare_student_admin = get_role( 'educare_student_admin' );

	// Seed roles/caps only once to avoid overriding role editor changes
	$roles_seeded = get_option('educare_roles_seeded_v2');

	$custom_post = array(
		'educare_quiz',
		'study_material'
	);

	$user_role = array(
		'administrator',
		'educare_admin',
		'educare_teachers'
		// NOTE: educare_restricted_user is intentionally excluded from dangerous capabilities
	);

	foreach ($custom_post as $typeSingle) {
		$typePlural = $typeSingle.'s';

		foreach ($user_role as $role) {
			$$role->add_cap('edit_'. $typeSingle);
			$$role->add_cap('read_'. $typeSingle);
			$$role->add_cap('delete_'. $typeSingle);
			$$role->add_cap('edit_'. $typePlural);
			$$role->add_cap('publish_'. $typePlural);
			$$role->add_cap('delete_'. $typePlural);
			$$role->add_cap('delete_published_'. $typePlural);
			$$role->add_cap('edit_published_'. $typePlural);

			if ($role !== 'educare_teachers') {
				$$role->add_cap('edit_others_'. $typePlural);
				$$role->add_cap('read_private_'. $typePlural);
				$$role->add_cap('delete_private_'. $typePlural);
				$$role->add_cap('delete_others_'. $typePlural);
				$$role->add_cap('edit_private_'. $typePlural);
			}
		}
	}
	
	$administrator->add_cap('manage_academia_taxonomy', true);
	$educare_teachers->add_cap('manage_academia_taxonomy', true);
	$educare_admin->add_cap('manage_academia_taxonomy', true);

	foreach ($cap as $value) {
		$value = 'access_educare_'. strtolower(str_replace(' ', '_', $value));
		
		// Add educare capability into admin roles.
		$administrator->add_cap( $value, true );
		$educare_admin->add_cap( $value, true );
		// Respect role editor changes: do not force caps onto student admin on every init
		if (!$roles_seeded && $educare_student_admin) {
			$educare_student_admin->add_cap( $value, true );
		}
		
		// Add only VIEW capabilities to restricted user (exclude dangerous management/settings)
		if (!in_array($value, array('access_educare_management', 'access_educare_settings'))) {
			$educare_restricted_user->add_cap( $value, true );
		}
	}
	
	// Add export/import capabilities to admin roles
	$administrator->add_cap('educare_export_results', true);
	$administrator->add_cap('educare_import_results', true);

	// Payment Blacklist (fee defaulters): administrators always; other roles via role editor / Role Manager.
	$administrator->add_cap('access_educare_payment_blacklist', true);
	
	if ($educare_admin) {
		$educare_admin->add_cap('educare_export_results', true);
		$educare_admin->add_cap('educare_import_results', true);
	}

	// Ensure student admin has student-focused capabilities only on first seed
	if (!$roles_seeded && $educare_student_admin) {
		$educare_student_admin->add_cap('add_educare_students', true);
		$educare_student_admin->add_cap('edit_educare_students', true);
		$educare_student_admin->add_cap('view_educare_students', true);
		// Import is intentionally not granted for this role
		$educare_student_admin->add_cap('manage_educare_student_terms', true);
		$educare_student_admin->add_cap('access_educare_comprehensive_filters', true);
	}

	// Mark roles seeded
	if (!$roles_seeded) {
		update_option('educare_roles_seeded_v2', 1);
	}

	// Add new fine-grained student, teacher, marksheet, and result management capabilities
	$fine_grained_capabilities = array(
		// Student management capabilities
		'add_educare_students',
		'edit_educare_students', 
		'import_educare_students',
		'view_educare_students',
		'manage_educare_student_terms',  // New capability for student term management
		
		// Teacher management capabilities
		'add_educare_teachers',
		'edit_educare_teachers',
		'import_educare_teachers',
		'view_educare_teachers',
		
		// Marksheet management capabilities
		'add_educare_marksheets',
		'edit_educare_marksheets',
		'view_educare_marksheets',
		'manage_educare_marks',
		
		// Result management capabilities
		'view_educare_results',
		'edit_educare_results',
		'delete_educare_results',
		'publish_educare_results',
		'manage_educare_exams',
		
		// Comprehensive filters capability - allows access to "All" and "All Subjects" filters
		'access_educare_comprehensive_filters'
	);

	// ONLY assign all fine-grained capabilities to super administrators
	// All other roles (educare_admin, educare_class_admin, etc.) must be assigned through role manager
	foreach ($fine_grained_capabilities as $capability) {
		$administrator->add_cap( $capability, true );
	}

    // Update existing Principal role with new capabilities
    $educare_principal = get_role('educare_principal');
    if ($educare_principal) {
		$educare_principal->add_cap('access_educare_all_results', true);
		$educare_principal->add_cap('view_educare_results', true);
		$educare_principal->add_cap('edit_educare_results', true);
	}

	// Note: educare_admin, educare_class_admin, and educare_teachers do NOT get automatic access
	// These capabilities must be assigned individually through the Educare Role Manager

	// Keep parent Educare menu stable for roles that only have results/mark-sheet access.
	educare_sync_dashboard_cap_for_roles(
		array( 'educare_teachers', 'educare_master_mistress', 'educare_restricted_user', 'educare_class_admin' )
	);

	// add educare class admin
	// Add educare_admin capabilities into educare_class_admin role.
	$educare_admin_capabilities = $educare_admin->capabilities;
	$educare_class_admin = get_role('educare_class_admin');

	foreach ($educare_admin_capabilities as $capability => $value) {
		// Exclude certain capabilities from 'Performance', 'Management', 'Settings'
		if (!in_array($capability, array('access_educare_performance', 'access_educare_management', 'access_educare_settings'))) {
			$educare_class_admin->add_cap($capability, $value);
		}
	}
	
}

/**
 * Grant access_educare_dashboard when a role already has any Educare submenu cap.
 *
 * @param string[] $role_names Role slugs.
 * @return void
 */
function educare_sync_dashboard_cap_for_roles( $role_names ) {
	foreach ( (array) $role_names as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}

		foreach ( educare_get_submenu_access_capabilities() as $cap ) {
			if ( ! empty( $role->capabilities[ $cap ] ) ) {
				$role->add_cap( 'access_educare_dashboard', true );
				break;
			}
		}
	}
}

// Add educare_rules_role capabilities, priority must be after the initial role definition.
// Call this on init to ensure proper timing
add_action('init', 'educare_roles_caps');




function educare_posts_for_current_author($query) {
  global $user_level;

  if($query->is_admin && $user_level <= 7) { // Valid for all users except the administrators
    global $user_ID;
    $query->set('author', $user_ID);
    unset($user_ID);
  }
  unset($user_level);

  return $query;
}
// add_filter('pre_get_posts', 'educare_posts_for_current_author');




function educare_apply_school_admin() {
	$user_id = get_current_user_id(); // Replace with the user ID of the user from whom you want to remove capabilities.
	
	// remove settings and management from dashbord if current user is addmin for specific school
	$user = new WP_User($user_id);
	$get_school = get_user_meta($user_id, 'School', true);
	
	if ($get_school) {
		// Remove the specific capability from the user.
		$user->add_cap('access_educare_settings', false);
		$user->add_cap('access_educare_management', false);
	} else {
		if (current_user_can( 'educare_admin' )) {
			$user->add_cap('access_educare_settings', true);
			$user->add_cap('access_educare_management', true);
		}
	}

	// $user->remove_cap('access_educare_settings');
	// $user->remove_cap('access_educare_management');
}

// under constructions
add_action( 'init', 'educare_apply_school_admin');



function educare_hide_menu_items() {
	// Specify the capability required to see the menu
	$required_capability = 'access_educare_sttings'; // Replace with your desired capability

	// Remove menu if the user doesn't have the required capability
	if (!current_user_can($required_capability)) {
		$menu_slug = 'educare-all-students';
		// Specify the parent menu slug you want to hide
		// remove_menu_page($menu_slug);

		// Remove the submenus of the parent menu
		remove_submenu_page($menu_slug, 'educare-all-students');
		remove_submenu_page($menu_slug, 'educare-all-teachers');
		remove_submenu_page($menu_slug, 'educare-all-results');
		remove_submenu_page($menu_slug, 'educare-performance');
		remove_submenu_page($menu_slug, 'educare-management');
		remove_submenu_page($menu_slug, 'educare-settings');
		remove_submenu_page($menu_slug, 'educare-about-us');
		
		// Add more submenu pages to remove if needed
	}
}

// add_action('admin_menu', 'educare_hide_menu_items');




/**
 * ### Educare enqueue style & javascript
 * 
 * Load CSS, JS to specific pages from created menu and submenu ( only for Educare pages )
 * 
 * @since 1.0.0
 * @last-update 1.2.4
 * 
 * @param mixed $hook
 * @return void
 */

function educare_enqueue_styles( $hook) {
	// globalize educare main menu and sub menu '$educare_slug_hook'
	global $educare_main_menu, $educare_slug_hook;
	// add main (main menu) page
	array_push($educare_slug_hook, $educare_main_menu);

	// Results Filler wizard assets (hook may not be in $educare_slug_hook yet)
	if (is_string($hook) && strpos($hook, 'educare-results-filler') !== false) {
		wp_enqueue_style(
			'educare-results-filler',
			EDUCARE_URL . 'assets/css/results-filler.css',
			array(),
			'1.4.4'
		);
		wp_enqueue_script(
			'educare-results-filler-ocr',
			EDUCARE_URL . 'assets/js/results-filler-ocr.js',
			array(),
			'1.4.4',
			true
		);
		wp_enqueue_script(
			'educare-results-filler',
			EDUCARE_URL . 'assets/js/results-filler.js',
			array('educare-results-filler-ocr'),
			'1.4.4',
			true
		);
	}

	// ignore educare style and script if not a educare page
	if ( !in_array($hook, $educare_slug_hook) ) {
		return;
	}

	// Educare stylesheet
	wp_enqueue_style('educare', EDUCARE_URL.'assets/css/educare.css');
	wp_enqueue_style('clone-field', EDUCARE_URL.'assets/css/clone-field.css');
	// for educare file selector
	wp_enqueue_media();
	
	// JavaScript link
	wp_enqueue_script('jquery'); // That's men script now place at the bottom
	wp_enqueue_script('educare-admin', EDUCARE_URL.'assets/js/educare.js', array('jquery'), '1.0.8', true);
	wp_enqueue_script('e-pagination', EDUCARE_URL.'assets/js/paginate.js');
	wp_enqueue_script('cloneField', EDUCARE_URL.'assets/js/clone-field-1.0.js');
	wp_enqueue_script('unsaved-changes-script', EDUCARE_URL.'assets/js/unsaved-changes.js', array('jquery'), '1.0', true);

	wp_localize_script( 'educare-admin', 'educareSettings', array(
		'advance'   => educare_esc_str(educare_check_status('advance')),
		'confirmation' => educare_check_status('confirmation'),
		'db_error' => educare_guide_for('db_error', '', false),
		'photos' => educare_check_status('photos'),
		'group_subject' => educare_check_status('group_subject'),
	) );

	wp_localize_script( 'educare-admin', 'educareNonce', array(
		'edit_grade_system' => wp_create_nonce( 'edit_grade_system' ),
	) );

	// Admin AJAX helper used by educare.js (publish, marks, etc.)
	wp_localize_script( 'educare-admin', 'educareAjax', array(
		'url' => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'educare_crud_data' ),
	) );
	
	// Localize ajaxurl for signature upload functionality
	// Get current user info for role-based checks
	$current_user = wp_get_current_user();
	$has_student_admin_role = in_array('educare_student_admin', (array) $current_user->roles, true);
	$has_class_restrictions = false;
	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options') &&
		!current_user_can('add_educare_students') && !current_user_can('import_educare_students')) {
		$user_accessible_classes = educare_get_user_accessible_classes();
		$has_class_restrictions = !empty($user_accessible_classes);
	}
	
	wp_localize_script( 'educare-admin', 'educare_ajax', array(
		'ajaxurl' => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'educare_signature_upload' ),
		// Capability flags for UI controls
		'is_super_admin' => is_super_admin(),
		'is_principal' => current_user_can('educare_principal') || current_user_can('manage_educare_principal_fields') || current_user_can('manage_educare_principal_signatures'),
		'can_edit_results' => current_user_can('edit_educare_results'),
		'can_access_all_results' => current_user_can('access_educare_all_results'),
		'is_exam_admin' => current_user_can('educare_examadmin') || current_user_can('manage_educare_exams'),
		// New: allow JS to decide showing the Add tab for student admins
		'can_add_students' => current_user_can('add_educare_students'),
		'can_import_students' => current_user_can('import_educare_students'),
		// Role-based flags
		'is_student_admin' => $has_student_admin_role,
		'has_class_restrictions' => $has_class_restrictions
	) );
	
}

add_action( 'admin_enqueue_scripts', 'educare_enqueue_styles');


/**
 * Callback function for Student Management admin page
 * 
 * @since 1.4.2
 */
function educare_student_management_page() {
	include (EDUCARE_ADMIN."menu/student-management.php");
}

/**
 * Callback for Results Debug admin page
 */
function educare_results_debug_page() {
    include (EDUCARE_ADMIN."menu/results-debug.php");
}