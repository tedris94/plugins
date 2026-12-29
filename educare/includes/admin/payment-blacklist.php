<?php
/**
 * Educare Payment Default Blacklist
 *
 * Block selected students from logging in and from viewing/receiving results
 * when they have outstanding fee defaults. Admins (and assigned users/roles)
 * manage the list via Class / Year / Term (Exam) / Group filters.
 *
 * @package Educare
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Option keys */
define('EDUCARE_PAYMENT_BLACKLIST_OPTION', 'educare_payment_blacklist');
define('EDUCARE_PAYMENT_BLACKLIST_MESSAGE_OPTION', 'educare_payment_blacklist_message');
define('EDUCARE_PAYMENT_BLACKLIST_ROLES_OPTION', 'educare_payment_blacklist_roles');
define('EDUCARE_PAYMENT_BLACKLIST_USERS_OPTION', 'educare_payment_blacklist_users');

/** Capability that grants access to manage the blacklist (shows in Educare roles & caps). */
define('EDUCARE_PAYMENT_BLACKLIST_CAP', 'access_educare_payment_blacklist');

/**
 * Default message shown when a blacklisted student tries to log in.
 *
 * @return string
 */
function educare_payment_blacklist_default_message() {
	return __('Your account has been restricted due to outstanding school fees. Please contact the school bursary/accounts office to clear your balance, then try again.', 'educare');
}

/**
 * Get stored blacklist entries.
 *
 * @return array
 */
function educare_get_payment_blacklist() {
	$list = get_option(EDUCARE_PAYMENT_BLACKLIST_OPTION, array());
	return is_array($list) ? $list : array();
}

/**
 * Persist blacklist entries.
 *
 * @param array $list
 * @return bool
 */
function educare_save_payment_blacklist($list) {
	return update_option(EDUCARE_PAYMENT_BLACKLIST_OPTION, array_values($list), false);
}

/**
 * Custom (or default) login/results restriction message.
 *
 * @return string
 */
function educare_get_payment_blacklist_message() {
	$message = get_option(EDUCARE_PAYMENT_BLACKLIST_MESSAGE_OPTION, '');
	if (!is_string($message) || trim($message) === '') {
		return educare_payment_blacklist_default_message();
	}
	return $message;
}

/**
 * Whether the current user may manage the payment blacklist.
 *
 * @param int|null $user_id
 * @return bool
 */
function educare_can_manage_payment_blacklist($user_id = null) {
	if ($user_id === null) {
		$user_id = get_current_user_id();
	}
	$user_id = (int) $user_id;
	if ($user_id <= 0) {
		return false;
	}

	if (user_can($user_id, 'manage_options')) {
		return true;
	}

	// Capability-based access (assign "access_educare_payment_blacklist" in Educare roles & caps).
	if (user_can($user_id, EDUCARE_PAYMENT_BLACKLIST_CAP)) {
		return true;
	}

	$allowed_users = get_option(EDUCARE_PAYMENT_BLACKLIST_USERS_OPTION, array());
	if (is_array($allowed_users) && in_array($user_id, array_map('intval', $allowed_users), true)) {
		return true;
	}

	$user = get_userdata($user_id);
	if (!$user) {
		return false;
	}

	$allowed_roles = get_option(EDUCARE_PAYMENT_BLACKLIST_ROLES_OPTION, array());
	if (!is_array($allowed_roles) || empty($allowed_roles)) {
		return false;
	}

	return !empty(array_intersect((array) $user->roles, $allowed_roles));
}

/**
 * Build a stable identity key for a student (Regi_No preferred).
 *
 * @param object|array $student
 * @return string
 */
function educare_payment_blacklist_identity_key($student) {
	$data = (array) $student;
	$regi = isset($data['Regi_No']) ? trim((string) $data['Regi_No']) : '';
	$class = isset($data['Class']) ? trim((string) $data['Class']) : '';
	$year = isset($data['Year']) ? trim((string) $data['Year']) : '';

	if ($regi !== '') {
		return strtolower($regi . '|' . $class . '|' . $year);
	}

	$id = isset($data['id']) ? (int) $data['id'] : 0;
	return $id > 0 ? 'id:' . $id : '';
}

/**
 * Find a blacklist entry matching student identifiers.
 *
 * @param array $criteria Keys: student_id, user_id, regi_no, class, year, user_login
 * @return array|null
 */
function educare_find_payment_blacklist_entry($criteria) {
	$list = educare_get_payment_blacklist();
	if (empty($list)) {
		return null;
	}

	$student_id = isset($criteria['student_id']) ? (int) $criteria['student_id'] : 0;
	$user_id = isset($criteria['user_id']) ? (int) $criteria['user_id'] : 0;
	$regi_no = isset($criteria['regi_no']) ? trim((string) $criteria['regi_no']) : '';
	$class = isset($criteria['class']) ? trim((string) $criteria['class']) : '';
	$year = isset($criteria['year']) ? trim((string) $criteria['year']) : '';
	$user_login = isset($criteria['user_login']) ? trim((string) $criteria['user_login']) : '';

	foreach ($list as $entry) {
		if (!is_array($entry)) {
			continue;
		}

		if ($student_id > 0 && isset($entry['student_id']) && (int) $entry['student_id'] === $student_id) {
			return $entry;
		}

		if ($user_id > 0 && isset($entry['user_id']) && (int) $entry['user_id'] === $user_id) {
			return $entry;
		}

		if ($user_login !== '' && isset($entry['user_login']) && strcasecmp((string) $entry['user_login'], $user_login) === 0) {
			return $entry;
		}

		if ($regi_no !== '' && isset($entry['regi_no']) && strcasecmp((string) $entry['regi_no'], $regi_no) === 0) {
			$entry_class = isset($entry['class']) ? (string) $entry['class'] : '';
			$entry_year = isset($entry['year']) ? (string) $entry['year'] : '';

			// Regi_No alone is enough when class/year not supplied; otherwise require match.
			if ($class === '' && $year === '') {
				return $entry;
			}
			if (($class === '' || strcasecmp($entry_class, $class) === 0)
				&& ($year === '' || strcasecmp($entry_year, $year) === 0)
			) {
				return $entry;
			}
		}
	}

	return null;
}

/**
 * Whether a student (by various identifiers) is payment-blacklisted.
 *
 * @param array $criteria
 * @return bool
 */
function educare_is_payment_blacklisted($criteria) {
	return educare_find_payment_blacklist_entry($criteria) !== null;
}

/**
 * Whether a WP user is on the payment blacklist.
 *
 * @param int $user_id
 * @return bool
 */
function educare_user_is_payment_blacklisted($user_id) {
	$user_id = (int) $user_id;
	if ($user_id <= 0) {
		return false;
	}

	if (educare_is_payment_blacklisted(array('user_id' => $user_id))) {
		return true;
	}

	$user = get_userdata($user_id);
	if (!$user) {
		return false;
	}

	if (educare_is_payment_blacklisted(array('user_login' => $user->user_login))) {
		return true;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'educare_students';
	$student = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, Regi_No, Class, Year, user_login, user_id FROM {$table} WHERE user_id = %d OR user_login = %s LIMIT 1",
			$user_id,
			$user->user_login
		)
	);

	if (!$student) {
		return false;
	}

	return educare_is_payment_blacklisted(
		array(
			'student_id' => (int) $student->id,
			'user_id' => (int) $student->user_id,
			'regi_no' => $student->Regi_No,
			'class' => $student->Class,
			'year' => $student->Year,
			'user_login' => $student->user_login,
		)
	);
}

/**
 * Whether a results-row object is blacklisted (for public results / emailer).
 *
 * @param object $row educare_results row
 * @return bool
 */
function educare_result_row_is_payment_blacklisted($row) {
	if (!$row || !is_object($row)) {
		return false;
	}

	$criteria = array(
		'regi_no' => isset($row->Regi_No) ? $row->Regi_No : '',
		'class' => isset($row->Class) ? $row->Class : '',
		'year' => isset($row->Year) ? $row->Year : '',
	);

	if (educare_is_payment_blacklisted($criteria)) {
		return true;
	}

	// Resolve via students table when Regi_No/Class/Year alone did not match.
	global $wpdb;
	$students_table = $wpdb->prefix . 'educare_students';
	$student = null;

	if (!empty($row->Regi_No)) {
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, user_id, user_login, Regi_No, Class, Year FROM {$students_table} WHERE Regi_No = %s LIMIT 1",
				$row->Regi_No
			)
		);
	}

	if (!$student && !empty($row->Roll_No) && !empty($row->Class) && !empty($row->Year)) {
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, user_id, user_login, Regi_No, Class, Year FROM {$students_table} WHERE Roll_No = %s AND Class = %s AND Year = %s LIMIT 1",
				$row->Roll_No,
				$row->Class,
				$row->Year
			)
		);
	}

	if (!$student) {
		return false;
	}

	return educare_is_payment_blacklisted(
		array(
			'student_id' => (int) $student->id,
			'user_id' => (int) $student->user_id,
			'regi_no' => $student->Regi_No,
			'class' => $student->Class,
			'year' => $student->Year,
			'user_login' => $student->user_login,
		)
	);
}

/**
 * Register admin menu.
 */
function educare_add_payment_blacklist_menu() {
	$cap = educare_can_manage_payment_blacklist() ? 'read' : 'manage_options';

	add_submenu_page(
		'educare-all-students',
		__('Payment Blacklist', 'educare'),
		__('Payment Blacklist', 'educare'),
		$cap,
		'educare-payment-blacklist',
		'educare_payment_blacklist_page'
	);
}
add_action('admin_menu', 'educare_add_payment_blacklist_menu', 25);

/**
 * Hide menu for users without access (registered with read for assigned users).
 */
function educare_payment_blacklist_restrict_menu() {
	if (!is_admin() || !function_exists('remove_submenu_page')) {
		return;
	}
	if (!educare_can_manage_payment_blacklist()) {
		remove_submenu_page('educare-all-students', 'educare-payment-blacklist');
	}
}
add_action('admin_menu', 'educare_payment_blacklist_restrict_menu', 999);

/**
 * Handle non-AJAX form posts (message + access settings).
 */
function educare_handle_payment_blacklist_form() {
	if (!isset($_POST['educare_payment_blacklist_nonce'])) {
		return;
	}

	if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['educare_payment_blacklist_nonce'])), 'educare_payment_blacklist_action')) {
		return;
	}

	if (!educare_can_manage_payment_blacklist()) {
		wp_die(esc_html__('You do not have sufficient permissions to manage the payment blacklist.', 'educare'));
	}

	// Save custom message
	if (isset($_POST['save_blacklist_message'])) {
		$message = isset($_POST['blacklist_message']) ? wp_kses_post(wp_unslash($_POST['blacklist_message'])) : '';
		update_option(EDUCARE_PAYMENT_BLACKLIST_MESSAGE_OPTION, $message, false);
		add_settings_error('educare_payment_blacklist', 'message_saved', __('Restriction message saved.', 'educare'), 'updated');
	}

	// Access settings — only administrators
	if (isset($_POST['save_blacklist_access']) && current_user_can('manage_options')) {
		$roles = isset($_POST['blacklist_roles']) && is_array($_POST['blacklist_roles'])
			? array_map('sanitize_text_field', wp_unslash($_POST['blacklist_roles']))
			: array();
		$users = isset($_POST['blacklist_users']) && is_array($_POST['blacklist_users'])
			? array_map('intval', wp_unslash($_POST['blacklist_users']))
			: array();

		update_option(EDUCARE_PAYMENT_BLACKLIST_ROLES_OPTION, array_values(array_filter($roles)), false);
		update_option(EDUCARE_PAYMENT_BLACKLIST_USERS_OPTION, array_values(array_filter($users)), false);
		add_settings_error('educare_payment_blacklist', 'access_saved', __('Access settings saved.', 'educare'), 'updated');
	}

	// Remove one entry via classic form
	if (isset($_POST['remove_blacklist_entry']) && isset($_POST['remove_key'])) {
		$key = sanitize_text_field(wp_unslash($_POST['remove_key']));
		$list = educare_get_payment_blacklist();
		$new_list = array();
		foreach ($list as $entry) {
			$entry_key = isset($entry['key']) ? $entry['key'] : educare_payment_blacklist_identity_key($entry);
			if ($entry_key !== $key) {
				$new_list[] = $entry;
			}
		}
		educare_save_payment_blacklist($new_list);
		add_settings_error('educare_payment_blacklist', 'entry_removed', __('Student removed from blacklist.', 'educare'), 'updated');
	}
}
add_action('admin_init', 'educare_handle_payment_blacklist_form');

/**
 * Enqueue admin assets on the blacklist page.
 *
 * @param string $hook
 */
function educare_payment_blacklist_enqueue($hook) {
	if (strpos($hook, 'educare-payment-blacklist') === false) {
		return;
	}

	wp_enqueue_style(
		'educare-payment-blacklist',
		EDUCARE_URL . 'assets/css/payment-blacklist.css',
		array(),
		EDUCARE_VERSION
	);

	wp_enqueue_script(
		'educare-payment-blacklist',
		EDUCARE_URL . 'assets/js/payment-blacklist.js',
		array('jquery'),
		EDUCARE_VERSION,
		true
	);

	wp_localize_script(
		'educare-payment-blacklist',
		'educarePaymentBlacklist',
		array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('educare_payment_blacklist_ajax'),
			'i18n' => array(
				'loading' => __('Loading students…', 'educare'),
				'noStudents' => __('No students found for the selected filters.', 'educare'),
				'selectFilters' => __('Please select Class and Year (Term and Group are optional).', 'educare'),
				'selectStudents' => __('Select at least one student.', 'educare'),
				'added' => __('Students added to blacklist.', 'educare'),
				'removed' => __('Student removed from blacklist.', 'educare'),
				'error' => __('Something went wrong. Please try again.', 'educare'),
				'confirmRemove' => __('Remove this student from the blacklist?', 'educare'),
			),
		)
	);
}
add_action('admin_enqueue_scripts', 'educare_payment_blacklist_enqueue');

/**
 * AJAX: load students for filters.
 */
function educare_ajax_payment_blacklist_get_students() {
	check_ajax_referer('educare_payment_blacklist_ajax', 'nonce');

	if (!educare_can_manage_payment_blacklist()) {
		wp_send_json_error(array('message' => __('Unauthorized.', 'educare')), 403);
	}

	$class = isset($_POST['class']) ? sanitize_text_field(wp_unslash($_POST['class'])) : '';
	$year = isset($_POST['year']) ? sanitize_text_field(wp_unslash($_POST['year'])) : '';
	$exam = isset($_POST['exam']) ? sanitize_text_field(wp_unslash($_POST['exam'])) : '';
	$group = isset($_POST['group']) ? sanitize_text_field(wp_unslash($_POST['group'])) : '';

	if ($class === '' || $year === '') {
		wp_send_json_error(array('message' => __('Class and Year are required.', 'educare')));
	}

	global $wpdb;
	$students_table = $wpdb->prefix . 'educare_students';
	$results_table = $wpdb->prefix . 'educare_results';

	// When Term (Exam) is set, prefer students who have a result for that term.
	if ($exam !== '') {
		$sql = "SELECT DISTINCT s.id, s.Name, s.Roll_No, s.Regi_No, s.Class, s.Year, s.`Group`, s.user_id, s.user_login
			FROM {$results_table} r
			INNER JOIN {$students_table} s ON s.Regi_No = r.Regi_No
			WHERE r.Class = %s AND r.Year = %s AND r.Exam = %s";
		$params = array($class, $year, $exam);

		if ($group !== '') {
			$sql .= ' AND r.`Group` = %s';
			$params[] = $group;
		}

		$sql .= ' ORDER BY s.Name ASC';
		$students = $wpdb->get_results($wpdb->prepare($sql, $params));
	} else {
		$sql = "SELECT id, Name, Roll_No, Regi_No, Class, Year, `Group`, user_id, user_login
			FROM {$students_table}
			WHERE Class = %s AND Year = %s";
		$params = array($class, $year);

		if ($group !== '') {
			$sql .= ' AND `Group` = %s';
			$params[] = $group;
		}

		$sql .= ' ORDER BY Name ASC';
		$students = $wpdb->get_results($wpdb->prepare($sql, $params));
	}

	if (empty($students)) {
		wp_send_json_error(array('message' => __('No students found for the selected filters.', 'educare')));
	}

	$blacklist = educare_get_payment_blacklist();
	$blacklisted_keys = array();
	foreach ($blacklist as $entry) {
		$key = isset($entry['key']) ? $entry['key'] : educare_payment_blacklist_identity_key($entry);
		if ($key !== '') {
			$blacklisted_keys[$key] = true;
		}
		if (!empty($entry['student_id'])) {
			$blacklisted_keys['id:' . (int) $entry['student_id']] = true;
		}
	}

	$formatted = array();
	foreach ($students as $student) {
		$key = educare_payment_blacklist_identity_key($student);
		$id_key = 'id:' . (int) $student->id;
		$already = isset($blacklisted_keys[$key]) || isset($blacklisted_keys[$id_key]);

		$formatted[] = array(
			'id' => (int) $student->id,
			'Name' => $student->Name,
			'Roll_No' => $student->Roll_No,
			'Regi_No' => $student->Regi_No,
			'Class' => $student->Class,
			'Year' => $student->Year,
			'Group' => $student->Group,
			'user_id' => (int) $student->user_id,
			'user_login' => $student->user_login,
			'key' => $key,
			'blacklisted' => $already,
		);
	}

	wp_send_json_success($formatted);
}
add_action('wp_ajax_educare_payment_blacklist_get_students', 'educare_ajax_payment_blacklist_get_students');

/**
 * AJAX: add selected students to blacklist.
 */
function educare_ajax_payment_blacklist_add() {
	check_ajax_referer('educare_payment_blacklist_ajax', 'nonce');

	if (!educare_can_manage_payment_blacklist()) {
		wp_send_json_error(array('message' => __('Unauthorized.', 'educare')), 403);
	}

	$raw = isset($_POST['students']) ? wp_unslash($_POST['students']) : array();
	if (is_string($raw)) {
		$decoded = json_decode($raw, true);
		$raw = is_array($decoded) ? $decoded : array();
	}
	if (!is_array($raw) || empty($raw)) {
		wp_send_json_error(array('message' => __('No students selected.', 'educare')));
	}

	$list = educare_get_payment_blacklist();
	$existing_keys = array();
	foreach ($list as $entry) {
		$k = isset($entry['key']) ? $entry['key'] : educare_payment_blacklist_identity_key($entry);
		if ($k !== '') {
			$existing_keys[$k] = true;
		}
	}

	$added = 0;
	$now = current_time('mysql');
	$by = get_current_user_id();

	foreach ($raw as $item) {
		if (!is_array($item)) {
			continue;
		}

		$student_id = isset($item['id']) ? (int) $item['id'] : 0;
		$name = isset($item['Name']) ? sanitize_text_field($item['Name']) : '';
		$regi = isset($item['Regi_No']) ? sanitize_text_field($item['Regi_No']) : '';
		$class = isset($item['Class']) ? sanitize_text_field($item['Class']) : '';
		$year = isset($item['Year']) ? sanitize_text_field($item['Year']) : '';
		$group = isset($item['Group']) ? sanitize_text_field($item['Group']) : '';
		$roll = isset($item['Roll_No']) ? sanitize_text_field($item['Roll_No']) : '';
		$user_id = isset($item['user_id']) ? (int) $item['user_id'] : 0;
		$user_login = isset($item['user_login']) ? sanitize_user($item['user_login'], true) : '';

		$entry = array(
			'student_id' => $student_id,
			'user_id' => $user_id,
			'user_login' => $user_login,
			'name' => $name,
			'roll_no' => $roll,
			'regi_no' => $regi,
			'class' => $class,
			'year' => $year,
			'group' => $group,
			'added_at' => $now,
			'added_by' => $by,
		);
		$entry['key'] = educare_payment_blacklist_identity_key(
			array(
				'id' => $student_id,
				'Regi_No' => $regi,
				'Class' => $class,
				'Year' => $year,
			)
		);

		if ($entry['key'] === '' || isset($existing_keys[$entry['key']])) {
			continue;
		}

		$list[] = $entry;
		$existing_keys[$entry['key']] = true;
		$added++;
	}

	educare_save_payment_blacklist($list);

	wp_send_json_success(
		array(
			'added' => $added,
			'message' => sprintf(
				/* translators: %d: number of students added */
				_n('%d student added to blacklist.', '%d students added to blacklist.', $added, 'educare'),
				$added
			),
			'blacklist' => educare_get_payment_blacklist(),
		)
	);
}
add_action('wp_ajax_educare_payment_blacklist_add', 'educare_ajax_payment_blacklist_add');

/**
 * AJAX: remove one student from blacklist.
 */
function educare_ajax_payment_blacklist_remove() {
	check_ajax_referer('educare_payment_blacklist_ajax', 'nonce');

	if (!educare_can_manage_payment_blacklist()) {
		wp_send_json_error(array('message' => __('Unauthorized.', 'educare')), 403);
	}

	$key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
	if ($key === '') {
		wp_send_json_error(array('message' => __('Invalid entry.', 'educare')));
	}

	$list = educare_get_payment_blacklist();
	$new_list = array();
	$removed = false;

	foreach ($list as $entry) {
		$entry_key = isset($entry['key']) ? $entry['key'] : educare_payment_blacklist_identity_key($entry);
		if ($entry_key === $key) {
			$removed = true;
			continue;
		}
		$new_list[] = $entry;
	}

	if (!$removed) {
		wp_send_json_error(array('message' => __('Entry not found.', 'educare')));
	}

	educare_save_payment_blacklist($new_list);
	wp_send_json_success(
		array(
			'message' => __('Student removed from blacklist.', 'educare'),
			'blacklist' => educare_get_payment_blacklist(),
		)
	);
}
add_action('wp_ajax_educare_payment_blacklist_remove', 'educare_ajax_payment_blacklist_remove');

/**
 * Admin page markup.
 */
function educare_payment_blacklist_page() {
	if (!educare_can_manage_payment_blacklist()) {
		wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'educare'));
	}

	$blacklist = educare_get_payment_blacklist();
	$message = get_option(EDUCARE_PAYMENT_BLACKLIST_MESSAGE_OPTION, '');
	if (!is_string($message) || $message === '') {
		$message = educare_payment_blacklist_default_message();
	}

	$allowed_roles = get_option(EDUCARE_PAYMENT_BLACKLIST_ROLES_OPTION, array());
	$allowed_users = get_option(EDUCARE_PAYMENT_BLACKLIST_USERS_OPTION, array());
	if (!is_array($allowed_roles)) {
		$allowed_roles = array();
	}
	if (!is_array($allowed_users)) {
		$allowed_users = array();
	}

	$class = isset($_GET['Class']) ? sanitize_text_field(wp_unslash($_GET['Class'])) : '';
	$year = isset($_GET['Year']) ? sanitize_text_field(wp_unslash($_GET['Year'])) : '';
	$exam = isset($_GET['Exam']) ? sanitize_text_field(wp_unslash($_GET['Exam'])) : '';
	$group = isset($_GET['Group']) ? sanitize_text_field(wp_unslash($_GET['Group'])) : '';
	?>
	<div class="wrap educare-payment-blacklist-wrap">
		<h1><?php esc_html_e('Payment Default Blacklist', 'educare'); ?></h1>
		<p class="description">
			<?php esc_html_e('Block students who have outstanding fees from logging in and from viewing or receiving results. Filter by Class, Year, Term (Exam), and Group, then select students to blacklist. The custom message below is shown when they attempt to log in.', 'educare'); ?>
		</p>

		<?php settings_errors('educare_payment_blacklist'); ?>

		<div class="educare-pb-grid">
			<div class="educare-pb-card">
				<h2><?php esc_html_e('Find &amp; blacklist students', 'educare'); ?></h2>

				<div class="educare-pb-filters">
					<label>
						<span><?php esc_html_e('Class', 'educare'); ?></span>
						<select id="educare-pb-class" name="Class">
							<option value=""><?php esc_html_e('Select Class', 'educare'); ?></option>
							<?php
							if (function_exists('educare_get_options')) {
								educare_get_options('Class', $class);
							}
							?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e('Year', 'educare'); ?></span>
						<select id="educare-pb-year" name="Year">
							<option value=""><?php esc_html_e('Select Year', 'educare'); ?></option>
							<?php
							if (function_exists('educare_get_options')) {
								educare_get_options('Year', $year);
							}
							?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e('Term (Exam)', 'educare'); ?></span>
						<select id="educare-pb-exam" name="Exam">
							<option value=""><?php esc_html_e('All / Optional', 'educare'); ?></option>
							<?php
							if (function_exists('educare_get_options')) {
								educare_get_options('Exam', $exam);
							}
							?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e('Group', 'educare'); ?></span>
						<select id="educare-pb-group" name="Group">
							<option value=""><?php esc_html_e('All / Optional', 'educare'); ?></option>
							<?php
							if (function_exists('educare_get_options')) {
								educare_get_options('Group', $group);
							}
							?>
						</select>
					</label>
					<button type="button" class="button button-primary" id="educare-pb-load">
						<?php esc_html_e('Load Students', 'educare'); ?>
					</button>
				</div>

				<div id="educare-pb-status" class="educare-pb-status" aria-live="polite"></div>

				<div id="educare-pb-students-panel" class="educare-pb-students-panel" hidden>
					<div class="educare-pb-toolbar">
						<label>
							<input type="checkbox" id="educare-pb-select-all" />
							<?php esc_html_e('Select all', 'educare'); ?>
						</label>
						<button type="button" class="button button-primary" id="educare-pb-add">
							<?php esc_html_e('Add selected to blacklist', 'educare'); ?>
						</button>
					</div>
					<table class="widefat striped" id="educare-pb-students-table">
						<thead>
							<tr>
								<th class="check-column"></th>
								<th><?php esc_html_e('Name', 'educare'); ?></th>
								<th><?php esc_html_e('Roll No', 'educare'); ?></th>
								<th><?php esc_html_e('Regi No', 'educare'); ?></th>
								<th><?php esc_html_e('Group', 'educare'); ?></th>
								<th><?php esc_html_e('Login', 'educare'); ?></th>
								<th><?php esc_html_e('Status', 'educare'); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>

			<div class="educare-pb-card">
				<h2><?php esc_html_e('Login restriction message', 'educare'); ?></h2>
				<p class="description">
					<?php esc_html_e('Shown when a blacklisted student tries to sign in with their credentials. Also used when they attempt to view results publicly.', 'educare'); ?>
				</p>
				<form method="post" action="">
					<?php wp_nonce_field('educare_payment_blacklist_action', 'educare_payment_blacklist_nonce'); ?>
					<textarea name="blacklist_message" id="educare-pb-message" rows="6" class="large-text"><?php echo esc_textarea($message); ?></textarea>
					<?php submit_button(__('Save message', 'educare'), 'secondary', 'save_blacklist_message'); ?>
				</form>
			</div>
		</div>

		<div class="educare-pb-card educare-pb-current">
			<h2>
				<?php esc_html_e('Currently blacklisted', 'educare'); ?>
				<span class="educare-pb-count" id="educare-pb-count">(<?php echo (int) count($blacklist); ?>)</span>
			</h2>
			<table class="widefat striped" id="educare-pb-blacklist-table">
				<thead>
					<tr>
						<th><?php esc_html_e('Name', 'educare'); ?></th>
						<th><?php esc_html_e('Regi No', 'educare'); ?></th>
						<th><?php esc_html_e('Class', 'educare'); ?></th>
						<th><?php esc_html_e('Year', 'educare'); ?></th>
						<th><?php esc_html_e('Group', 'educare'); ?></th>
						<th><?php esc_html_e('Login', 'educare'); ?></th>
						<th><?php esc_html_e('Added', 'educare'); ?></th>
						<th><?php esc_html_e('Action', 'educare'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($blacklist)) : ?>
						<tr class="educare-pb-empty">
							<td colspan="8"><?php esc_html_e('No students are currently blacklisted.', 'educare'); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ($blacklist as $entry) : ?>
							<?php
							$key = isset($entry['key']) ? $entry['key'] : educare_payment_blacklist_identity_key($entry);
							?>
							<tr data-key="<?php echo esc_attr($key); ?>">
								<td><?php echo esc_html(isset($entry['name']) ? $entry['name'] : ''); ?></td>
								<td><?php echo esc_html(isset($entry['regi_no']) ? $entry['regi_no'] : ''); ?></td>
								<td><?php echo esc_html(isset($entry['class']) ? $entry['class'] : ''); ?></td>
								<td><?php echo esc_html(isset($entry['year']) ? $entry['year'] : ''); ?></td>
								<td><?php echo esc_html(isset($entry['group']) ? $entry['group'] : ''); ?></td>
								<td><?php echo esc_html(isset($entry['user_login']) ? $entry['user_login'] : '—'); ?></td>
								<td><?php echo esc_html(isset($entry['added_at']) ? $entry['added_at'] : ''); ?></td>
								<td>
									<button type="button" class="button button-small educare-pb-remove" data-key="<?php echo esc_attr($key); ?>">
										<?php esc_html_e('Remove', 'educare'); ?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if (current_user_can('manage_options')) : ?>
			<div class="educare-pb-card">
				<h2><?php esc_html_e('Who can manage this blacklist', 'educare'); ?></h2>
				<p class="description">
					<?php esc_html_e('Administrators always have access. Optionally assign roles or specific users (e.g. bursary staff).', 'educare'); ?>
				</p>
				<form method="post" action="">
					<?php wp_nonce_field('educare_payment_blacklist_action', 'educare_payment_blacklist_nonce'); ?>
					<div class="educare-pb-access">
						<fieldset>
							<legend><?php esc_html_e('Roles', 'educare'); ?></legend>
							<?php
							$wp_roles = wp_roles();
							foreach ($wp_roles->roles as $role_key => $role_data) {
								$checked = in_array($role_key, $allowed_roles, true) ? 'checked' : '';
								printf(
									'<label><input type="checkbox" name="blacklist_roles[]" value="%s" %s /> %s</label>',
									esc_attr($role_key),
									$checked,
									esc_html(translate_user_role($role_data['name']))
								);
							}
							?>
						</fieldset>
						<fieldset>
							<legend><?php esc_html_e('Users', 'educare'); ?></legend>
							<select name="blacklist_users[]" multiple size="8" class="educare-pb-users-select">
								<?php
								$users = get_users(array('orderby' => 'display_name', 'fields' => array('ID', 'display_name', 'user_login')));
								foreach ($users as $user) {
									$selected = in_array((int) $user->ID, array_map('intval', $allowed_users), true) ? 'selected' : '';
									printf(
										'<option value="%d" %s>%s (%s)</option>',
										(int) $user->ID,
										$selected,
										esc_html($user->display_name),
										esc_html($user->user_login)
									);
								}
								?>
							</select>
							<p class="description"><?php esc_html_e('Hold Ctrl/Cmd to select multiple users.', 'educare'); ?></p>
						</fieldset>
					</div>
					<?php submit_button(__('Save access settings', 'educare'), 'secondary', 'save_blacklist_access'); ?>
				</form>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Block WP login for payment-blacklisted students; show custom message.
 *
 * @param WP_User|WP_Error|null $user
 * @param string                $username
 * @param string                $password
 * @return WP_User|WP_Error|null
 */
function educare_block_payment_blacklisted_login($user, $username, $password) {
	if (is_wp_error($user)) {
		return $user;
	}

	if (!is_string($username) || $username === '') {
		return $user;
	}

	$username = sanitize_text_field(wp_unslash($username));
	$wp_user = get_user_by('login', $username);
	if (!$wp_user && is_email($username)) {
		$wp_user = get_user_by('email', $username);
	}

	if (!$wp_user) {
		return $user;
	}

	if (!educare_user_is_payment_blacklisted((int) $wp_user->ID)) {
		return $user;
	}

	$message = educare_get_payment_blacklist_message();

	return new WP_Error(
		'educare_payment_blacklisted',
		$message
	);
}
add_filter('authenticate', 'educare_block_payment_blacklisted_login', 31, 3);

/**
 * Kick out already-logged-in blacklisted users and redirect with message.
 */
function educare_force_logout_payment_blacklisted() {
	if (!is_user_logged_in()) {
		return;
	}

	$current_user = wp_get_current_user();
	if (!$current_user || empty($current_user->ID)) {
		return;
	}

	if (!educare_user_is_payment_blacklisted((int) $current_user->ID)) {
		return;
	}

	$login = $current_user->user_login;
	wp_logout();
	wp_safe_redirect(
		add_query_arg(
			array(
				'login' => 'payment_blocked',
				'blocked_user' => $login,
			),
			wp_login_url()
		)
	);
	exit;
}
add_action('init', 'educare_force_logout_payment_blacklisted', 5);

/**
 * Redirect failed login when cause is payment blacklist.
 *
 * @param string $username
 */
function educare_payment_blacklist_login_failed_redirect($username) {
	$referrer = wp_get_referer();
	if (!$referrer) {
		return;
	}

	$username = sanitize_text_field(wp_unslash($username));
	$wp_user = get_user_by('login', $username);
	if (!$wp_user && is_email($username)) {
		$wp_user = get_user_by('email', $username);
	}

	if (!$wp_user || !educare_user_is_payment_blacklisted((int) $wp_user->ID)) {
		return;
	}

	$target_url = add_query_arg(
		array(
			'login' => 'payment_blocked',
			'blocked_user' => $wp_user->user_login,
		),
		$referrer
	);
	wp_safe_redirect($target_url);
	exit;
}
add_action('wp_login_failed', 'educare_payment_blacklist_login_failed_redirect', 5);

/**
 * Show custom payment-block message on the login screen.
 */
function educare_payment_blacklist_login_message_display() {
	if (!isset($_GET['login']) || $_GET['login'] !== 'payment_blocked') {
		return;
	}

	$message = educare_get_payment_blacklist_message();
	echo '<div class="educare-login-message educare-login-message--payment-blocked">';
	echo wp_kses_post(nl2br(esc_html($message)));
	echo '<button class="dismiss-message" type="button" onclick="if(typeof dismissMessage===\'function\'){dismissMessage();}">×</button>';
	echo '</div>';
}
add_action('login_header', 'educare_payment_blacklist_login_message_display', 1);
