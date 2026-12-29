<?php
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Check whether current user is strictly an administrator role user.
 *
 * @return bool
 */
function educare_can_impersonate_users() {
	$current_user = wp_get_current_user();

	if (!$current_user || empty($current_user->ID)) {
		return false;
	}

	if (!current_user_can('manage_options')) {
		return false;
	}

	return in_array('administrator', (array) $current_user->roles, true);
}

/**
 * Check 2FA requirement for impersonation.
 *
 * Supports the official "Two-Factor" plugin (enabled providers) and Loginizer
 * Security 2FA (user preference or enforced email OTP).
 *
 * You can extend this with:
 * add_filter('educare_user_impersonation_2fa_passed', '__return_true');
 *
 * @return bool
 */
function educare_impersonation_2fa_passed() {
	$current_user_id = get_current_user_id();

	if (!$current_user_id) {
		return false;
	}

	$passed = false;

	// Official WordPress Two-Factor plugin compatibility.
	if (class_exists('Two_Factor_Core')) {
		$enabled_providers = get_user_meta($current_user_id, '_two_factor_enabled_providers', true);
		if (is_array($enabled_providers) && !empty($enabled_providers)) {
			$passed = true;
		}
	}

	// Loginizer Security add-on: second factor preference or forced email OTP.
	if (!$passed) {
		$lz2fa_opt = get_option('loginizer_2fa', array());
		$lz_2fa_on  = !empty($lz2fa_opt['2fa_app']) || !empty($lz2fa_opt['2fa_email']) || !empty($lz2fa_opt['2fa_sms'])
			|| !empty($lz2fa_opt['question']) || !empty($lz2fa_opt['2fa_email_force']);
		if ($lz_2fa_on) {
			$settings = get_user_meta($current_user_id, 'loginizer_user_settings', true);
			$pref     = (is_array($settings) && isset($settings['pref'])) ? $settings['pref'] : '';
			if (in_array($pref, array('2fa_app', '2fa_email', '2fa_sms', 'question'), true)) {
				$passed = true;
			} elseif (!empty($lz2fa_opt['2fa_email_force'])) {
				$u = get_userdata($current_user_id);
				if ($u && is_email($u->user_email)) {
					$passed = true;
				}
			}
		}
	}

	/**
	 * Allow integrations to signal successful 2FA validation for current session.
	 *
	 * @param bool $passed Default 2FA status.
	 * @param int  $current_user_id Current admin user ID.
	 */
	return (bool) apply_filters('educare_user_impersonation_2fa_passed', $passed, $current_user_id);
}

/**
 * Resolve post-impersonation landing URL for the target user.
 *
 * Mirrors HTH role redirect behavior when available so impersonation lands on
 * the same page users normally reach after a successful login.
 *
 * @param WP_User $user Target user object.
 * @return string
 */
function educare_get_impersonation_landing_url($user) {
	$fallback = home_url('/');

	if (!$user || !($user instanceof WP_User)) {
		return $fallback;
	}

	// Reuse Educare forced-reset role resolver when available.
	if (function_exists('educare_forced_reset_role_landing_url')) {
		$url = wp_validate_redirect(educare_forced_reset_role_landing_url($user), $fallback);
		if (!empty($url)) {
			return $url;
		}
	}

	$options = get_option('hth_login_options', array());
	if (!empty($options['role_redirects']) && is_array($options['role_redirects'])) {
		foreach ((array) $user->roles as $role) {
			if (!empty($options['role_redirects'][$role])) {
				$url = wp_validate_redirect($options['role_redirects'][$role], $fallback);
				if (!empty($url)) {
					return $url;
				}
			}
		}
	}

	if (!empty($options['redirect_url'])) {
		$url = wp_validate_redirect($options['redirect_url'], $fallback);
		if (!empty($url)) {
			return $url;
		}
	}

	return $fallback;
}

/**
 * Build switch-back URL for current impersonated session.
 *
 * @return string
 */
function educare_get_switch_back_url() {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'educare_switch_back_user',
			),
			admin_url('admin-post.php')
		),
		'educare_switch_back_user'
	);
}

/**
 * Add "Login as User" row action on Users list.
 *
 * @param array   $actions Existing row actions.
 * @param WP_User $user_object User row object.
 * @return array
 */
function educare_add_login_as_user_action($actions, $user_object) {
	if (!is_admin() || !educare_can_impersonate_users()) {
		return $actions;
	}

	$target_user_id = isset($user_object->ID) ? (int) $user_object->ID : 0;
	$current_user_id = get_current_user_id();

	if (!$target_user_id || $target_user_id === $current_user_id) {
		return $actions;
	}

	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action'  => 'educare_login_as_user',
				'user_id' => $target_user_id,
			),
			admin_url('admin-post.php')
		),
		'educare_login_as_user_' . $target_user_id
	);

	$actions['educare_login_as_user'] = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url($url),
		esc_html__('Login as User', 'educare')
	);

	return $actions;
}
add_filter('user_row_actions', 'educare_add_login_as_user_action', 10, 2);

/**
 * Handle admin impersonation request.
 *
 * @return void
 */
function educare_handle_login_as_user() {
	if (!educare_can_impersonate_users()) {
		wp_die(esc_html__('Access denied. Administrator role required.', 'educare'));
	}

	$target_user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;

	if (!$target_user_id) {
		wp_safe_redirect(add_query_arg('educare_impersonation', 'invalid-user', admin_url('users.php')));
		exit;
	}

	check_admin_referer('educare_login_as_user_' . $target_user_id);

	if (!educare_impersonation_2fa_passed()) {
		wp_safe_redirect(add_query_arg('educare_impersonation', '2fa-required', admin_url('users.php')));
		exit;
	}

	$target_user = get_user_by('id', $target_user_id);
	if (!$target_user) {
		wp_safe_redirect(add_query_arg('educare_impersonation', 'invalid-user', admin_url('users.php')));
		exit;
	}

	// Preserve original admin ID for "switch back" flow.
	update_user_meta($target_user_id, '_educare_impersonated_by', get_current_user_id());

	wp_set_current_user($target_user_id);
	wp_set_auth_cookie($target_user_id, false, is_ssl());
	do_action('wp_login', $target_user->user_login, $target_user);

	wp_safe_redirect(educare_get_impersonation_landing_url($target_user));
	exit;
}
add_action('admin_post_educare_login_as_user', 'educare_handle_login_as_user');

/**
 * Add "Switch back to Admin" menu item while impersonating.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
 * @return void
 */
function educare_add_switch_back_admin_bar_item($wp_admin_bar) {
	if (!is_user_logged_in()) {
		return;
	}

	$current_user_id = get_current_user_id();
	$original_admin_id = (int) get_user_meta($current_user_id, '_educare_impersonated_by', true);

	if (!$original_admin_id) {
		return;
	}

	$original_admin = get_user_by('id', $original_admin_id);
	if (!$original_admin || !in_array('administrator', (array) $original_admin->roles, true)) {
		return;
	}

	$url = educare_get_switch_back_url();

	$wp_admin_bar->add_node(
		array(
			'id'    => 'educare-switch-back-user',
			'title' => esc_html__('Switch Back to Admin', 'educare'),
			'href'  => esc_url($url),
			'meta'  => array(
				'class' => 'educare-switch-back-user',
			),
		)
	);
}
add_action('admin_bar_menu', 'educare_add_switch_back_admin_bar_item', 1000);

/**
 * Front-end fallback switch-back button when admin bar is hidden by user preferences.
 *
 * @return void
 */
function educare_render_switch_back_button_fallback() {
	if (is_admin() || !is_user_logged_in() || is_admin_bar_showing()) {
		return;
	}

	$current_user_id = get_current_user_id();
	$original_admin_id = (int) get_user_meta($current_user_id, '_educare_impersonated_by', true);
	if (!$original_admin_id) {
		return;
	}

	$original_admin = get_user_by('id', $original_admin_id);
	if (!$original_admin || !in_array('administrator', (array) $original_admin->roles, true)) {
		return;
	}

	$url = educare_get_switch_back_url();
	echo '<a href="' . esc_url($url) . '"'
		. ' style="position:fixed;right:16px;bottom:16px;z-index:99999;background:#6D1B72;color:#fff;'
		. 'padding:10px 14px;border-radius:6px;text-decoration:none;font-weight:600;box-shadow:0 8px 18px rgba(0,0,0,.2);">'
		. esc_html__('Switch Back to Admin', 'educare')
		. '</a>';
}
add_action('wp_footer', 'educare_render_switch_back_button_fallback', 9999);

/**
 * Handle switch-back from impersonated account to original admin.
 *
 * @return void
 */
function educare_handle_switch_back_user() {
	$current_user_id = get_current_user_id();
	$original_admin_id = (int) get_user_meta($current_user_id, '_educare_impersonated_by', true);

	check_admin_referer('educare_switch_back_user');

	if (!$original_admin_id) {
		wp_safe_redirect(admin_url());
		exit;
	}

	$original_admin = get_user_by('id', $original_admin_id);
	if (!$original_admin || !in_array('administrator', (array) $original_admin->roles, true)) {
		delete_user_meta($current_user_id, '_educare_impersonated_by');
		wp_safe_redirect(admin_url());
		exit;
	}

	delete_user_meta($current_user_id, '_educare_impersonated_by');

	wp_set_current_user($original_admin_id);
	wp_set_auth_cookie($original_admin_id, false, is_ssl());
	do_action('wp_login', $original_admin->user_login, $original_admin);

	wp_safe_redirect(admin_url('users.php'));
	exit;
}
add_action('admin_post_educare_switch_back_user', 'educare_handle_switch_back_user');

/**
 * Add lightweight admin notices for impersonation guardrails.
 *
 * @return void
 */
function educare_user_impersonation_admin_notice() {
	if (!is_admin() || !educare_can_impersonate_users()) {
		return;
	}

	if (!isset($_GET['educare_impersonation'])) {
		return;
	}

	$status = sanitize_key(wp_unslash($_GET['educare_impersonation']));
	$message = '';

	if ('2fa-required' === $status) {
		$message = __('User switching is blocked. Enable 2FA on your Administrator account first.', 'educare');
	} elseif ('invalid-user' === $status) {
		$message = __('Unable to switch user. The selected account is invalid.', 'educare');
	}

	if (!$message) {
		return;
	}

	echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($message) . '</p></div>';
}
add_action('admin_notices', 'educare_user_impersonation_admin_notice');
