<?php
/**
 * Force users on the shared temporary password to change it on the front-end edit-profiles page.
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Temporary password used for bulk resets and forced first-login change.
 *
 * Resolution order:
 * 1. Educare → Settings → "Bulk / forced reset password" (non-empty)
 * 2. Settings → HTH Login → same (non-empty)
 * 3. Built-in default (backward compatible)
 *
 * Filter: educare_forced_reset_temp_password (receives resolved string before return).
 *
 * @return string
 */
function educare_forced_reset_temp_password() {
	$resolved = '';
	if ( function_exists( 'educare_check_status' ) ) {
		$v = educare_check_status( 'bulk_reset_temp_password' );
		if ( is_string( $v ) && trim( $v ) !== '' ) {
			$resolved = trim( $v );
		}
	}
	if ( $resolved === '' ) {
		$hth = get_option( 'hth_login_options', array() );
		if ( ! empty( $hth['bulk_reset_temp_password'] ) && is_string( $hth['bulk_reset_temp_password'] ) && trim( $hth['bulk_reset_temp_password'] ) !== '' ) {
			$resolved = trim( $hth['bulk_reset_temp_password'] );
		}
	}
	if ( $resolved === '' ) {
		$resolved = 'Model_Islamic@123';
	}
	return (string) apply_filters( 'educare_forced_reset_temp_password', $resolved );
}

/**
 * Users who never go through this flow (admins / super admins).
 *
 * @param WP_User $user User object.
 * @return bool
 */
function educare_forced_reset_is_exempt( $user ) {
	if ( ! $user instanceof WP_User || ! $user->ID ) {
		return true;
	}
	if ( is_multisite() && is_super_admin( $user->ID ) ) {
		return true;
	}
	if ( in_array( 'administrator', (array) $user->roles, true ) ) {
		return true;
	}
	return (bool) apply_filters( 'educare_forced_reset_exempt', false, $user );
}

/**
 * Whether the account still uses the temporary password (hash matches).
 *
 * @param WP_User|null $user Defaults to current user.
 * @return bool
 */
function educare_forced_reset_password_active( $user = null ) {
	if ( ! $user instanceof WP_User || ! $user->ID ) {
		$user = wp_get_current_user();
	}
	if ( ! $user || ! $user->ID ) {
		return false;
	}
	if ( educare_forced_reset_is_exempt( $user ) ) {
		return false;
	}
	$temp = educare_forced_reset_temp_password();
	if ( $temp === '' ) {
		return false;
	}
	return wp_check_password( $temp, $user->user_pass, $user->ID );
}

/**
 * Front-end URL for [educare_edit_profiles] (Educare setting: edit_profiles_page).
 *
 * @return string
 */
function educare_forced_reset_edit_profiles_url() {
	$slug = 'edit-profiles';
	if ( function_exists( 'educare_check_status' ) ) {
		$cfg = educare_check_status( 'edit_profiles_page' );
		if ( is_string( $cfg ) && $cfg !== '' ) {
			$slug = sanitize_text_field( $cfg );
		}
	}
	$slug = trim( $slug, '/' );
	return trailingslashit( home_url( '/' . $slug ) );
}

/**
 * Post-reset landing URL: mirrors HTH Login role_redirects / default redirect when available.
 *
 * @param WP_User $user User object.
 * @return string
 */
function educare_forced_reset_role_landing_url( $user ) {
	if ( ! $user instanceof WP_User || ! $user->ID ) {
		return home_url( '/' );
	}
	$opts = get_option( 'hth_login_options', array() );
	if ( ! empty( $opts['role_redirects'] ) && is_array( $opts['role_redirects'] ) ) {
		foreach ( (array) $user->roles as $role ) {
			if ( ! empty( $opts['role_redirects'][ $role ] ) ) {
				$candidate = $opts['role_redirects'][ $role ];
				$validated = wp_validate_redirect( $candidate, home_url( '/' ) );
				return $validated ? $validated : home_url( '/' );
			}
		}
	}
	if ( ! empty( $opts['redirect_url'] ) ) {
		$validated = wp_validate_redirect( $opts['redirect_url'], home_url( '/' ) );
		return $validated ? $validated : home_url( '/' );
	}
	$url = apply_filters( 'educare_forced_reset_post_change_redirect', home_url( '/' ), $user );
	$validated = wp_validate_redirect( $url, home_url( '/' ) );
	return $validated ? $validated : home_url( '/' );
}

/**
 * @return bool
 */
function educare_forced_reset_is_edit_profiles_request() {
	$slug = 'edit-profiles';
	if ( function_exists( 'educare_check_status' ) ) {
		$cfg = educare_check_status( 'edit_profiles_page' );
		if ( is_string( $cfg ) && $cfg !== '' ) {
			$slug = $cfg;
		}
	}
	if ( function_exists( 'is_page' ) && is_page( $slug ) ) {
		return true;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	if ( $uri === '' ) {
		return false;
	}
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$path = trim( $path, '/' );
	if ( $path === '' ) {
		return false;
	}
	$parts = explode( '/', $path );
	$last  = end( $parts );
	return ( $last === $slug || $path === $slug );
}

/**
 * Front: block entire site except edit-profiles until password is changed.
 */
function educare_forced_reset_template_redirect() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$user = wp_get_current_user();
	if ( educare_forced_reset_is_exempt( $user ) ) {
		return;
	}
	if ( ! educare_forced_reset_password_active( $user ) ) {
		return;
	}
	if ( educare_forced_reset_is_edit_profiles_request() ) {
		return;
	}
	if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return;
	}

	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	if ( strpos( $uri, 'wp-login.php' ) !== false ) {
		return;
	}

	$target = add_query_arg( 'educare_pw_reset', 'required', educare_forced_reset_edit_profiles_url() );
	wp_safe_redirect( $target );
	exit;
}
add_action( 'template_redirect', 'educare_forced_reset_template_redirect', 0 );

/**
 * wp-admin: same rule for non-exempt users (ajax allowed for compatibility).
 */
function educare_forced_reset_admin_init() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	if ( wp_doing_ajax() ) {
		return;
	}
	$user = wp_get_current_user();
	if ( educare_forced_reset_is_exempt( $user ) ) {
		return;
	}
	if ( ! educare_forced_reset_password_active( $user ) ) {
		return;
	}
	$target = add_query_arg( 'educare_pw_reset', 'required', educare_forced_reset_edit_profiles_url() );
	wp_safe_redirect( $target );
	exit;
}
add_action( 'admin_init', 'educare_forced_reset_admin_init', 0 );

/**
 * Standard wp-login.php redirect after successful login.
 *
 * @param string           $redirect_to           Default redirect.
 * @param string           $requested_redirect_to Requested redirect.
 * @param WP_User|WP_Error $user                  User or error.
 * @return string
 */
function educare_forced_reset_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
	if ( $user instanceof WP_Error || ! $user instanceof WP_User ) {
		return $redirect_to;
	}
	if ( educare_forced_reset_is_exempt( $user ) ) {
		return $redirect_to;
	}
	if ( ! educare_forced_reset_password_active( $user ) ) {
		return $redirect_to;
	}
	return add_query_arg( 'educare_pw_reset', 'required', educare_forced_reset_edit_profiles_url() );
}
add_filter( 'login_redirect', 'educare_forced_reset_login_redirect', 99, 3 );

/**
 * HTH Login (and others): override redirect target after custom cookie login.
 *
 * @param string  $url      Redirect URL.
 * @param WP_User $user     User.
 * @param string  $requested Requested redirect from form.
 * @return string
 */
function educare_forced_reset_hth_login_redirect_url( $url, $user, $requested ) {
	if ( ! $user instanceof WP_User ) {
		return $url;
	}
	if ( educare_forced_reset_is_exempt( $user ) ) {
		return $url;
	}
	if ( ! educare_forced_reset_password_active( $user ) ) {
		return $url;
	}
	return add_query_arg( 'educare_pw_reset', 'required', educare_forced_reset_edit_profiles_url() );
}
add_filter( 'hth_login_redirect_url', 'educare_forced_reset_hth_login_redirect_url', 10, 3 );

/**
 * Process front-end edit-profile POST before any theme output.
 *
 * wp_set_auth_cookie() from inside the [educare_edit_profiles] shortcode runs too late (headers often
 * already sent), so the browser never receives Set-Cookie and the next redirect hits /profiles/ as logged out.
 *
 * @return void
 */
function educare_edit_profiles_early_post_handler() {
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	if ( empty( $_POST['action'] ) || 'update-user' !== $_POST['action'] ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	if ( ! function_exists( 'educare_forced_reset_is_edit_profiles_request' ) || ! educare_forced_reset_is_edit_profiles_request() ) {
		return;
	}

	$user    = wp_get_current_user();
	$user_id = (int) $user->ID;
	if ( ! $user_id ) {
		return;
	}

	$fallback = function_exists( 'educare_forced_reset_edit_profiles_url' ) ? educare_forced_reset_edit_profiles_url() : home_url( '/' );
	$ref      = function_exists( 'wp_get_referer' ) ? wp_get_referer() : '';
	$redirect_base = $ref ? wp_validate_redirect( $ref, $fallback ) : $fallback;

	$flash_key = 'educare_edit_profiles_flash_' . $user_id;

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-user' ) ) {
		set_transient(
			$flash_key,
			array(
				'error' => __( 'Security check failed. Please try again.', 'educare' ),
			),
			120
		);
		nocache_headers();
		wp_safe_redirect( $redirect_base );
		exit;
	}

	$error           = array();
	$was_forced_temp = function_exists( 'educare_forced_reset_password_active' ) && educare_forced_reset_password_active( $user );

	if ( ! empty( $_POST['pass1'] ) && empty( $_POST['pass2'] ) ) {
		$error[] = __( 'Please fill repeat password', 'educare' );
	} elseif ( ! empty( $_POST['pass1'] ) || ! empty( $_POST['pass2'] ) ) {
		if ( $_POST['pass1'] !== $_POST['pass2'] ) {
			$error[] = __( 'The passwords you entered do not match. Your password was not updated.', 'educare' );
		} elseif ( function_exists( 'educare_forced_reset_temp_password' ) && educare_forced_reset_temp_password() !== '' && $_POST['pass1'] === educare_forced_reset_temp_password() ) {
			$error[] = __( 'You cannot reuse the temporary password. Please choose a different password.', 'educare' );
		} else {
			$new_pass = wp_unslash( $_POST['pass1'] );
			wp_set_password( $new_pass, $user_id );

			// Re-authenticate to generate a fresh session token and cookies reliably (handles HTTPS/proxy setups).
			wp_clear_auth_cookie();
			$creds = array(
				'user_login'    => $user->user_login,
				'user_password' => $new_pass,
				'remember'      => false,
			);
			$logged_in = wp_signon( $creds, is_ssl() );
			if ( is_wp_error( $logged_in ) ) {
				set_transient(
					$flash_key,
					array(
						'error' => __( 'Password updated, but we could not keep you signed in. Please sign in again with your new password.', 'educare' ),
					),
					120
				);
				nocache_headers();
				wp_safe_redirect( $redirect_base );
				exit;
			}
		}
	}

	if ( ! empty( $_POST['url'] ) ) {
		wp_update_user(
			array(
				'ID'       => $user_id,
				'user_url' => esc_url_raw( wp_unslash( $_POST['url'] ) ),
			)
		);
	}

	if ( isset( $_POST['description'] ) ) {
		update_user_meta( $user_id, 'description', sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) );
	}

	if ( count( $error ) > 0 ) {
		set_transient( $flash_key, array( 'errors' => $error ), 120 );
		nocache_headers();
		wp_safe_redirect( $redirect_base );
		exit;
	}

	$password_changed = ! empty( $_POST['pass1'] ) && ! empty( $_POST['pass2'] ) && ( $_POST['pass1'] === $_POST['pass2'] );
	if ( $was_forced_temp && $password_changed && function_exists( 'educare_forced_reset_role_landing_url' ) && function_exists( 'educare_forced_reset_password_active' ) ) {
		$fresh = get_userdata( $user_id );
		if ( $fresh && ! educare_forced_reset_password_active( $fresh ) ) {
			nocache_headers();
			$dest = wp_validate_redirect( educare_forced_reset_role_landing_url( $fresh ), home_url( '/' ) );
			wp_safe_redirect( $dest );
			exit;
		}
	}

	nocache_headers();
	wp_safe_redirect( add_query_arg( 'educare_profile_updated', '1', $redirect_base ) );
	exit;
}
add_action( 'template_redirect', 'educare_edit_profiles_early_post_handler', 1 );
