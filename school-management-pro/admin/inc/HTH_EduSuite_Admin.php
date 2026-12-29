<?php
defined('ABSPATH') || die();

class HTH_EduSuite_Admin {
	const MENU_SLUG = 'hth-edusuite';
	private static $menu_map = array();

	public static function init() {
		self::$menu_map = array(
			'hth-admissions'   => WLSM_MENU_STAFF_ADMISSIONS,
			'hth-students'     => WLSM_MENU_STAFF_STUDENTS,
			'hth-staff'        => WLSM_MENU_STAFF_EMPLOYEES,
			'hth-classes'      => WLSM_MENU_STAFF_CLASSES,
			'hth-attendance'   => WLSM_MENU_STAFF_ATTENDANCE,
			'hth-exams'        => WLSM_MENU_STAFF_EXAMS,
			'hth-results'      => WLSM_MENU_STAFF_EXAM_RESULTS,
			'hth-fees'         => WLSM_MENU_STAFF_FEES,
			'hth-invoices'     => WLSM_MENU_STAFF_INVOICES,
			'hth-inventory'    => WLSM_MENU_STAFF_INVENTORY,
			'hth-notices'      => WLSM_MENU_STAFF_NOTICES,
			'hth-reports'      => WLSM_MENU_STAFF_ACADEMIC_REPORT,
			'hth-settings'     => WLSM_MENU_STAFF_SETTINGS,
			'hth-educare-migration' => WLSM_MENU_STAFF_EDUCARE_MIGRATION
		);

		add_action('admin_menu', array(__CLASS__, 'create_menu'), 5);
		add_action('admin_menu', array(__CLASS__, 'hide_legacy_menus'), 999);
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_assets'));
		add_filter('admin_body_class', array(__CLASS__, 'admin_body_class'));
	}

	public static function create_menu() {
		add_menu_page(
			esc_html__('Hyperion EduSuite', 'school-management'),
			esc_html__('Hyperion EduSuite', 'school-management'),
			'read',
			self::MENU_SLUG,
			array(__CLASS__, 'render_dashboard'),
			'dashicons-welcome-learn-more',
			26
		);

		$submenus = array(
			esc_html__('Admissions', 'school-management') => 'hth-admissions',
			esc_html__('Students', 'school-management') => 'hth-students',
			esc_html__('Staff', 'school-management') => 'hth-staff',
			esc_html__('Classes & Sections', 'school-management') => 'hth-classes',
			esc_html__('Attendance', 'school-management') => 'hth-attendance',
			esc_html__('Exams', 'school-management') => 'hth-exams',
			esc_html__('Results', 'school-management') => 'hth-results',
			esc_html__('Fees', 'school-management') => 'hth-fees',
			esc_html__('Invoices', 'school-management') => 'hth-invoices',
			esc_html__('Inventory', 'school-management') => 'hth-inventory',
			esc_html__('Notices', 'school-management') => 'hth-notices',
			esc_html__('Reports', 'school-management') => 'hth-reports',
			esc_html__('Settings', 'school-management') => 'hth-settings',
			esc_html__('Educare Migration', 'school-management') => 'hth-educare-migration'
		);

		foreach ($submenus as $title => $slug) {
			add_submenu_page(
				self::MENU_SLUG,
				$title,
				$title,
				'read',
				$slug,
				array(__CLASS__, 'render_redirect')
			);
		}
	}

	public static function hide_legacy_menus() {
		$legacy_menus = array(
			WLSM_MENU_SM,
			WLSM_MENU_SCHOOLS_ASSIGNED,
			WLSM_MENU_STAFF_SCHOOL,
			WLSM_MENU_STAFF_ACADEMIC,
			WLSM_MENU_STAFF_STUDENT,
			WLSM_MENU_STAFF_ADMINISTRATOR,
			WLSM_MENU_STAFF_EXAMINATION,
			WLSM_MENU_STAFF_ACCOUNTING,
			WLSM_MENU_STAFF_LIBRARY,
			WLSM_MENU_STAFF_INVENTORY,
			WLSM_MENU_STAFF_TRANSPORT,
			WLSM_MENU_STAFF_HOSTEL,
			WLSM_LECTURE,
			WLSM_ACTIVITIES,
			WLSM_TICKETS_DASHBOARD,
			'educare-all-students'
		);

		foreach ($legacy_menus as $menu_slug) {
			if (!empty($menu_slug)) {
				remove_menu_page($menu_slug);
			}
		}
	}

	public static function enqueue_admin_assets($hook) {
		if (empty($hook) || strpos($hook, self::MENU_SLUG) === false) {
			return;
		}

		wp_register_style(
			'hth-edusuite-branding',
			WLSM_PLUGIN_URL . 'assets/css/hth-edusuite-admin.css',
			array(),
			WLSM_VERSION
		);
		wp_enqueue_style('hth-edusuite-branding');
	}

	public static function admin_body_class($classes) {
		return $classes . ' hth-edusuite-admin';
	}

	public static function render_dashboard() {
		$educare_status = self::get_educare_status();
		$educare_link = admin_url('admin.php?page=' . WLSM_MENU_STAFF_EDUCARE_MIGRATION);

		echo '<div class="wrap hth-edusuite-dashboard">';
		echo '<h1>' . esc_html__('Hyperion EduSuite', 'school-management') . '</h1>';
		echo '<p class="hth-edusuite-subtitle">' . esc_html__('Unified dashboard for admissions, enrollment, academic records, and finance.', 'school-management') . '</p>';
		echo '<p class="hth-edusuite-subtitle">' . esc_html__('Lifetime School Management Pro license purchased by Hyperion Tech Hub. This is the proprietary, extensively customized and restructured school product maintained by Idris Bala Usman (tedris94).', 'school-management') . '</p>';

		echo '<div class="hth-edusuite-grid">';
		echo self::render_card(
			esc_html__('Admissions & Enrollment', 'school-management'),
			esc_html__('Manage new student admissions and enrollment workflows.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_ADMISSIONS)
		);

		echo self::render_card(
			esc_html__('Student Records', 'school-management'),
			esc_html__('Centralized student profiles, class assignments, and attendance.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_STUDENTS)
		);

		echo self::render_card(
			esc_html__('Academics', 'school-management'),
			esc_html__('Exams, results, report cards, and academic reporting.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_EXAMS)
		);

		echo self::render_card(
			esc_html__('Fees & Billing', 'school-management'),
			esc_html__('Fees, invoices, and payment tracking in one place.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_FEES)
		);

		echo self::render_card(
			esc_html__('Inventory', 'school-management'),
			esc_html__('Manage stores, purchase orders, stock, assets, and store sales.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_INVENTORY)
		);

		echo '</div>';

		echo '<div class="hth-edusuite-grid hth-edusuite-grid-secondary">';
		echo self::render_card(
			esc_html__('Legacy Educare Data', 'school-management'),
			$educare_status,
			$educare_link,
			esc_html__('Open migration tools', 'school-management')
		);

		echo self::render_card(
			esc_html__('System Settings', 'school-management'),
			esc_html__('Configure appearance, sessions, and operational settings.', 'school-management'),
			admin_url('admin.php?page=' . WLSM_MENU_STAFF_SETTINGS)
		);
		echo '</div>';

		echo '<div class="hth-edusuite-note">';
		echo '<strong>' . esc_html__('Unified Database:', 'school-management') . '</strong> ';
		echo esc_html__('Hyperion EduSuite uses the School Management Pro tables as the single source of truth. Migrate Educare data once, then deactivate Educare to avoid duplicate records.', 'school-management');
		echo '</div>';
		echo '</div>';
	}

	public static function render_redirect() {
		$page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
		if (!isset(self::$menu_map[$page])) {
			wp_die(esc_html__('Invalid destination.', 'school-management'));
		}

		$target = self::$menu_map[$page];
		$redirect = admin_url('admin.php?page=' . $target);
		wp_safe_redirect($redirect);
		exit;
	}

	private static function render_card($title, $description, $link, $link_label = null) {
		$link_text = $link_label ? $link_label : esc_html__('Open', 'school-management');
		$card  = '<div class="hth-edusuite-card">';
		$card .= '<h3>' . esc_html($title) . '</h3>';
		$card .= '<p>' . esc_html($description) . '</p>';
		$card .= '<a class="button button-primary" href="' . esc_url($link) . '">' . esc_html($link_text) . '</a>';
		$card .= '</div>';
		return $card;
	}

	private static function get_educare_status() {
		global $wpdb;
		$table = $wpdb->prefix . 'educare_students';
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;

		if (!$table_exists) {
			return esc_html__('No Educare tables detected. Migration is not required.', 'school-management');
		}

		$count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
		return sprintf(
			esc_html__('Educare data detected: %d student records ready for migration.', 'school-management'),
			$count
		);
	}
}

