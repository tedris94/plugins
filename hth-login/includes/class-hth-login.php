<?php
/**
 * Main HTH Login Class
 * 
 * Handles the core login functionality and form rendering
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class HTH_Login {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Plugin options
     */
    private $options;

    /**
     * Whether hth-login-script has been localized (avoid duplicate inline data if enqueue runs twice).
     *
     * @var bool
     */
    private $login_script_localized = false;
    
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
        $this->options = get_option('hth_login_options', array());
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Register assets early; enqueue in head when we can detect the shortcode (reduces FOUC).
        add_action('wp_enqueue_scripts', array($this, 'register_login_assets'), 5);
        add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_login_assets_early'), 15);

        // Shortcode still calls enqueue_login_assets() for Elementor/widgets/FSE where the shortcode
        // is not present in raw post_content (late enqueue is unavoidable there).
        
        // Handle AJAX login
        add_action('wp_ajax_hth_login', array($this, 'handle_ajax_login'));
        add_action('wp_ajax_nopriv_hth_login', array($this, 'handle_ajax_login'));
        
        // Handle form submission
        add_action('wp_ajax_hth_process_login', array($this, 'process_login'));
        add_action('wp_ajax_nopriv_hth_process_login', array($this, 'process_login'));
        
        // Handle nonce refresh
        add_action('wp_ajax_hth_refresh_nonce', array($this, 'refresh_nonce'));
        add_action('wp_ajax_nopriv_hth_refresh_nonce', array($this, 'refresh_nonce'));
        
        // Fix logout redirect to use current site URL instead of hardcoded URL
        add_filter('logout_redirect', array($this, 'fix_logout_redirect'), 999999, 3);

        // Role-based redirects for core/native wp-login (and 2FA) — AJAX path already handles this.
        add_filter('login_redirect', array($this, 'filter_login_redirect'), 100, 3);

        // Educare students are allowed in wp-admin (all logins redirect there).
        // add_action('admin_init', array($this, 'redirect_educare_students_from_admin'), 1);

        // Brand wp-login.php (password step + WP‑2FA / Loginizer / Two-Factor challenge screens).
        add_action('login_enqueue_scripts', array($this, 'enqueue_wp_login_branding_assets'), 20);
        add_filter('login_headerurl', array($this, 'get_branded_login_header_url'));
        add_filter('login_headertext', array($this, 'get_branded_login_header_text'));

        // Avoid full-page cache serving stale HTML (wrong form action / AJAX vs native) on login surfaces.
        add_action('template_redirect', array($this, 'maybe_nocache_hth_login_pages'), 0);

        // Temporary mail diagnostics for OTP troubleshooting (Loginizer/WP-2FA/Brevo transport).
        add_action('wp_mail_failed', array($this, 'log_wp_mail_failed_event'), 10, 1);
        add_action('wp_mail_succeeded', array($this, 'log_wp_mail_succeeded_event'), 10, 1);
        add_action('phpmailer_init', array($this, 'log_phpmailer_transport_event'), 10, 1);
    }

    /**
     * Send no-cache headers on pages that render the HTH login shortcode (logged-out only).
     *
     * @return void
     */
    public function maybe_nocache_hth_login_pages() {
        if (is_admin() || is_user_logged_in()) {
            return;
        }

        $check_post = null;
        if (is_singular()) {
            global $post;
            if ($post instanceof WP_Post) {
                $check_post = $post;
            }
        }

        if (!$check_post && is_front_page()) {
            $front_id = (int) get_option('page_on_front');
            if ($front_id > 0) {
                $front_post = get_post($front_id);
                if ($front_post instanceof WP_Post) {
                    $check_post = $front_post;
                }
            }
        }

        if ($check_post instanceof WP_Post && has_shortcode($check_post->post_content, 'hth_login_form')) {
            nocache_headers();
        }
    }
    
    /**
     * Register frontend styles/scripts (enqueue happens when the form is rendered).
     */
    public function register_login_assets() {
        wp_register_style('hth-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css', array(), '5.3.2');
        wp_register_style('hth-bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css', array(), '1.11.1');
        wp_register_style('hth-google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap', array(), null);
        wp_register_style('hth-login-style', HTH_LOGIN_PLUGIN_URL . 'assets/css/hth-login.css', array(), HTH_LOGIN_VERSION);

        wp_register_script('hth-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', array(), '5.3.2', true);
        wp_register_script('hth-login-script', HTH_LOGIN_PLUGIN_URL . 'assets/js/hth-login.js', array('jquery'), HTH_LOGIN_VERSION, true);
    }

    /**
     * Enqueue login CSS/JS in the head when the current singular content includes the shortcode.
     * Prevents a flash of unstyled markup (Bootstrap loads after first paint if enqueue only runs mid-page).
     */
    public function maybe_enqueue_login_assets_early() {
        if (is_admin()) {
            return;
        }

        $posts_to_check = array();

        if (is_singular()) {
            global $post;
            if ($post instanceof WP_Post) {
                $posts_to_check[] = $post;
            }
        }

        // Static front page can be the Login page; ensure we still enqueue when $post is unset or differs.
        if (is_front_page()) {
            $front_id = (int) get_option('page_on_front');
            if ($front_id > 0) {
                $front_post = get_post($front_id);
                if ($front_post instanceof WP_Post) {
                    $already = false;
                    foreach ($posts_to_check as $p) {
                        if ((int) $p->ID === $front_id) {
                            $already = true;
                            break;
                        }
                    }
                    if (!$already) {
                        $posts_to_check[] = $front_post;
                    }
                }
            }
        }

        foreach ($posts_to_check as $check_post) {
            $should = has_shortcode($check_post->post_content, 'hth_login_form');
            /**
             * Allow forcing early asset load on pages built with page builders (e.g. Elementor) where
             * the shortcode does not appear in post_content.
             *
             * @param bool    $should Whether to enqueue in head.
             * @param WP_Post $post   Post being checked.
             */
            $should = (bool) apply_filters('hth_login_enqueue_assets_early', $should, $check_post);

            if ($should) {
                $this->enqueue_login_assets();
                return;
            }
        }
    }

    /**
     * Enqueue login form assets and localize AJAX config. Call from the shortcode when the form is shown.
     */
    public function enqueue_login_assets() {
        wp_enqueue_style('hth-bootstrap');
        wp_enqueue_style('hth-bootstrap-icons');
        wp_enqueue_style('hth-google-fonts');
        wp_enqueue_style('hth-login-style');

        wp_enqueue_script('hth-bootstrap');
        wp_enqueue_script('hth-login-script');

        if (!$this->login_script_localized) {
            wp_localize_script(
                'hth-login-script',
                'hth_login_ajax',
                array(
                    'ajax_url' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('hth_login_nonce'),
                    'native_login_url' => wp_login_url(),
                    'use_native_login' => $this->should_use_native_login_flow(),
                    'refresh_nonce_action' => 'hth_refresh_nonce',
                    'strings' => array(
                        'login_success' => __('Login successful!', 'hth-login'),
                        'login_error' => __('Login failed. Please check your credentials.', 'hth-login'),
                        'invalid_credentials' => __('Invalid username or password.', 'hth-login'),
                        'required_fields' => __('Please fill in all required fields.', 'hth-login'),
                        'username_not_found' => __('Username not found. Please check your username or contact support.', 'hth-login'),
                        'email_not_found' => __('No account found with this email address. Please check your email or contact support.', 'hth-login'),
                        'incorrect_password' => __('The password you entered is incorrect. Please try again or use the "Forgot Password" link.', 'hth-login'),
                        'account_pending' => __('Your account is pending approval. Please wait for confirmation or contact support.', 'hth-login'),
                        'account_disabled' => __('Your account has been disabled. Please contact support for assistance.', 'hth-login'),
                        'user_not_exists' => __('This account does not exist or has been deactivated. Please contact support.', 'hth-login'),
                    ),
                )
            );
            $this->login_script_localized = true;
        }
    }

    /**
     * Whether the branded form should POST to wp-login.php (core handles password + 2FA challenge).
     *
     * Supported stacks: WP‑2FA (Melapress), Loginizer Security 2FA, wordpress.org Two-Factor.
     * Use {@see uses_native_wordpress_login_flow()} from outside this class.
     *
     * @return bool
     */
    private function should_use_native_login_flow() {
        $native = false;

        // Official wordpress.org Two-Factor plugin (challenge on wp-login.php).
        if (class_exists('Two_Factor_Core', false)) {
            $native = true;
        }

        // WP 2FA (Melapress) — constants load with the main plugin file; class may autoload later.
        if (defined('WP_2FA_VERSION') || defined('WP_2FA_PATH') || class_exists('\WP2FA\WP2FA', false)) {
            $native = true;
        }

        // Loginizer Security add-on: 2FA runs on wp-login.php via authenticate filters.
        if (function_exists('loginizer_is_2fa_enabled') && loginizer_is_2fa_enabled()) {
            $native = true;
        } else {
            $lz2fa = get_option('loginizer_2fa', array());
            if (!empty($lz2fa['2fa_app']) || !empty($lz2fa['2fa_email']) || !empty($lz2fa['2fa_sms'])
                || !empty($lz2fa['question']) || !empty($lz2fa['2fa_email_force'])) {
                $native = true;
            }
        }

        /**
         * Allow forcing or disabling native login flow.
         *
         * @param bool $native Current native mode decision.
         */
        return (bool) apply_filters('hth_login_use_native_login_flow', $native);
    }

    /**
     * Public alias for themes / other plugins: native core login (and 2FA) is active.
     *
     * @return bool
     */
    public function uses_native_wordpress_login_flow() {
        return $this->should_use_native_login_flow();
    }

    /**
     * Merge template $options with native WordPress login settings (wp-login POST + 2FA).
     * The shortcode path must use this so HTML matches what enqueue_login_assets() localizes.
     *
     * @param array $options Options for templates/login-form.php (must include redirect_url when known).
     * @return array
     */
    public function merge_native_login_template_options(array $options) {
        $use_native = $this->should_use_native_login_flow();
        $options['use_native_login'] = $use_native;

        $redirect = isset($options['redirect_url']) ? $options['redirect_url'] : admin_url();
        if ($use_native) {
            $options['redirect_url'] = $this->resolve_native_redirect_target($redirect);
            $options['login_form_action'] = wp_login_url();
        } else {
            $options['login_form_action'] = isset($options['login_form_action']) ? $options['login_form_action'] : '';
        }

        return $options;
    }

    /**
     * Apply HTH branding on core login / 2FA challenge screens (e.g. WP-2FA, Loginizer).
     *
     * @return void
     */
    public function enqueue_wp_login_branding_assets() {
        if (!$this->should_use_native_login_flow()) {
            return;
        }

        $this->options = get_option('hth_login_options', array());

        $primary_color = !empty($this->options['primary_color']) ? $this->options['primary_color'] : '#6D1B72';
        $secondary_color = !empty($this->options['secondary_color']) ? $this->options['secondary_color'] : '#36136D';
        $accent_color = !empty($this->options['accent_color']) ? $this->options['accent_color'] : '#CF7088';
        $custom_logo_url = !empty($this->options['custom_logo_url']) ? esc_url_raw($this->options['custom_logo_url']) : '';

        wp_enqueue_style('hth-google-fonts-login', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap', array(), null);

        $logo_css = '';
        if (!empty($custom_logo_url)) {
            $logo_css = "
            .login h1 a {
                background-image: url('" . esc_url($custom_logo_url) . "') !important;
                background-size: contain !important;
                width: 96px !important;
                height: 96px !important;
            }";
        }

        $css = "
        body.login {
            background: linear-gradient(135deg, {$primary_color} 0%, {$secondary_color} 100%) !important;
            font-family: 'Inter', sans-serif !important;
            min-height: 100vh;
        }
        .login #login {
            width: 420px;
            max-width: calc(100vw - 32px);
            padding-top: 4%;
        }
        .login form {
            border: 0 !important;
            border-radius: 14px !important;
            box-shadow: 0 16px 40px rgba(0,0,0,0.18) !important;
            background: #ffffff !important;
        }
        .login.wp-2fa-login #loginform p label,
        .login label {
            color: #233041 !important;
            font-weight: 600;
        }
        .login.wp-2fa-login #loginform input[type='text'],
        .login.wp-2fa-login #loginform input[type='password'],
        .login input[type='text'],
        .login input[type='password'],
        .login input[type='tel'] {
            border-radius: 10px !important;
            border: 1px solid #d7deea !important;
            min-height: 44px;
        }
        .login.wp-2fa-login .button-primary,
        .login .button-primary {
            background: linear-gradient(135deg, {$primary_color} 0%, {$accent_color} 100%) !important;
            border: 0 !important;
            border-radius: 10px !important;
            min-height: 44px;
            width: 100%;
        }
        .login #backtoblog a,
        .login #nav a,
        .backup-methods-wrap a {
            color: #ffffff !important;
        }
        .login #login_error,
        .login .message {
            border-left-color: {$accent_color} !important;
            border-radius: 8px;
        }
        {$logo_css}
        ";

        wp_register_style('hth-login-wp-auth-branding', false);
        wp_enqueue_style('hth-login-wp-auth-branding');
        wp_add_inline_style('hth-login-wp-auth-branding', $css);

        // Loginizer outputs OTP as type=text (no inputmode); mobile shows full keyboard. Match WP-2FA-style tel + pattern.
        wp_register_script('hth-login-wp-login-ux', false, array(), HTH_LOGIN_VERSION, true);
        wp_enqueue_script('hth-login-wp-login-ux');
        wp_add_inline_script('hth-login-wp-login-ux', $this->get_loginizer_otp_mobile_keyboard_js());
    }

    /**
     * Inline JS for wp-login.php: Loginizer 2FA field #lus_value uses type=text; switch OTP steps to numeric keypad.
     * Skips security-question flow (free-text answer) by detecting Loginizer's question markup.
     *
     * @return string
     */
    private function get_loginizer_otp_mobile_keyboard_js() {
        return '(function(){var el=document.getElementById("lus_value");'
            . 'if(!el||el.tagName!=="INPUT"||!document.getElementById("lus_submit")){return;}'
            . 'var form=el.form;if(!form){return;}'
            . 'if(form.querySelector("span[style*=\"font-size:16px\"]")){return;}'
            . 'el.type="tel";el.setAttribute("inputmode","numeric");'
            . 'el.setAttribute("autocomplete","one-time-code");el.setAttribute("pattern","[0-9]*");})();';
    }

    /**
     * Branded login header URL.
     *
     * @return string
     */
    public function get_branded_login_header_url() {
        return home_url('/');
    }

    /**
     * Branded login header text.
     *
     * @return string
     */
    public function get_branded_login_header_text() {
        return get_bloginfo('name');
    }

    /**
     * Whether temporary mail diagnostics should be written to debug.log.
     *
     * @return bool
     */
    private function should_log_mail_diagnostics() {
        return defined('WP_DEBUG_LOG') && WP_DEBUG_LOG;
    }

    /**
     * Normalize email recipient list for log output.
     *
     * @param mixed $to Recipient(s) from wp_mail payload.
     * @return string
     */
    private function normalize_mail_recipients_for_log($to) {
        if (is_array($to)) {
            $to = implode(',', $to);
        }
        return sanitize_text_field((string) $to);
    }

    /**
     * Log failed wp_mail attempts with safe metadata only.
     *
     * @param WP_Error $error Mail error.
     * @return void
     */
    public function log_wp_mail_failed_event($error) {
        if (!$this->should_log_mail_diagnostics() || !is_wp_error($error)) {
            return;
        }

        $data = $error->get_error_data();
        $to = '';
        $subject = '';
        if (is_array($data)) {
            $to = isset($data['to']) ? $this->normalize_mail_recipients_for_log($data['to']) : '';
            $subject = isset($data['subject']) ? sanitize_text_field((string) $data['subject']) : '';
        }

        error_log(sprintf(
            '[hth-login][mail][failed] code=%s message=%s to=%s subject=%s',
            sanitize_key((string) $error->get_error_code()),
            sanitize_text_field((string) $error->get_error_message()),
            $to,
            $subject
        ));
    }

    /**
     * Log successful wp_mail sends with minimal metadata.
     *
     * @param array $mail_data Mail payload.
     * @return void
     */
    public function log_wp_mail_succeeded_event($mail_data) {
        if (!$this->should_log_mail_diagnostics() || !is_array($mail_data)) {
            return;
        }

        $to = isset($mail_data['to']) ? $this->normalize_mail_recipients_for_log($mail_data['to']) : '';
        $subject = isset($mail_data['subject']) ? sanitize_text_field((string) $mail_data['subject']) : '';
        error_log(sprintf(
            '[hth-login][mail][sent] to=%s subject=%s',
            $to,
            $subject
        ));
    }

    /**
     * Log active PHPMailer transport settings (no secrets) at send time.
     *
     * @param PHPMailer $phpmailer Mailer instance.
     * @return void
     */
    public function log_phpmailer_transport_event($phpmailer) {
        if (!$this->should_log_mail_diagnostics() || !is_object($phpmailer)) {
            return;
        }

        $mailer = property_exists($phpmailer, 'Mailer') ? sanitize_text_field((string) $phpmailer->Mailer) : '';
        $host = property_exists($phpmailer, 'Host') ? sanitize_text_field((string) $phpmailer->Host) : '';
        $port = property_exists($phpmailer, 'Port') ? (int) $phpmailer->Port : 0;
        $secure = property_exists($phpmailer, 'SMTPSecure') ? sanitize_text_field((string) $phpmailer->SMTPSecure) : '';
        $from = property_exists($phpmailer, 'From') ? sanitize_email((string) $phpmailer->From) : '';

        error_log(sprintf(
            '[hth-login][mail][transport] mailer=%s host=%s port=%d secure=%s from=%s',
            $mailer,
            $host,
            $port,
            $secure,
            $from
        ));
    }

    /**
     * Resolve safe redirect target for native login flow.
     *
     * Prevents redirect loops back to the same login page.
     *
     * @param string $candidate Redirect candidate.
     * @return string
     */
    private function resolve_native_redirect_target($candidate) {
        $fallback = admin_url();
        $candidate = is_string($candidate) ? trim($candidate) : '';

        if ($candidate === '') {
            return $fallback;
        }

        $validated = wp_validate_redirect($candidate, $fallback);
        if (!$validated) {
            return $fallback;
        }

        if ($this->is_native_redirect_login_surface($validated)) {
            return $fallback;
        }

        $current_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        $current_path = wp_parse_url(home_url($current_uri), PHP_URL_PATH);
        $candidate_path = wp_parse_url($validated, PHP_URL_PATH);
        $login_path = wp_parse_url(wp_login_url(), PHP_URL_PATH);

        if (!empty($current_path) && !empty($candidate_path) && untrailingslashit($current_path) === untrailingslashit($candidate_path)) {
            return $fallback;
        }

        if (!empty($login_path) && !empty($candidate_path) && untrailingslashit($login_path) === untrailingslashit($candidate_path)) {
            return $fallback;
        }

        return $validated;
    }

    /**
     * Whether a URL points at the login UI (hidden login slug or front page with HTH shortcode).
     * Such URLs must not be used as post-login redirect or WP-2FA can return users to the password form.
     *
     * @param string $url Absolute URL.
     * @return bool
     */
    private function is_native_redirect_login_surface($url) {
        $path = wp_parse_url($url, PHP_URL_PATH);
        if ($path === null || $path === '') {
            return false;
        }

        $login_path = wp_parse_url(wp_login_url(), PHP_URL_PATH);
        if ($login_path && untrailingslashit($path) === untrailingslashit($login_path)) {
            return true;
        }

        $front_id = (int) get_option('page_on_front');
        if ($front_id > 0) {
            $front_url = get_permalink($front_id);
            if ($front_url) {
                $front_path = wp_parse_url($front_url, PHP_URL_PATH);
                if ($front_path && untrailingslashit($path) === untrailingslashit($front_path)) {
                    $page = get_post($front_id);
                    if ($page instanceof WP_Post && has_shortcode($page->post_content, 'hth_login_form')) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
    
    /**
     * Get appropriate redirect URL based on user role
     */
    private function get_redirect_url_for_user($user, $requested_redirect = '') {
        // All successful logins go to wp-admin.
        return admin_url();
    }

    /**
     * Whether URL is essentially the wp-admin root (common mistaken default).
     *
     * @param string $url
     * @return bool
     */
    private function is_bare_wp_admin_url($url) {
        if (!is_string($url) || $url === '') {
            return false;
        }
        $path = wp_parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return false;
        }
        $path = untrailingslashit($path);
        return (bool) preg_match('#/wp-admin$#', $path);
    }

    /**
     * Keep configured redirects on the current site host (avoids wp_validate_redirect falling back to admin).
     *
     * @param string $url
     * @return string
     */
    private function normalize_redirect_to_current_host($url) {
        if (!is_string($url) || $url === '') {
            return $url;
        }

        $path = wp_parse_url($url, PHP_URL_PATH);
        $query = wp_parse_url($url, PHP_URL_QUERY);
        $host = wp_parse_url($url, PHP_URL_HOST);
        $current_host = wp_parse_url(home_url(), PHP_URL_HOST);

        if ($host && $current_host && strcasecmp($host, $current_host) !== 0 && is_string($path) && $path !== '') {
            $normalized = home_url($path);
            if (!empty($query)) {
                $normalized .= (strpos($normalized, '?') === false ? '?' : '&') . $query;
            }
            return $normalized;
        }

        return $url;
    }

    /**
     * Determine whether this user is an Educare student.
     */
    private function is_educare_student_user($user) {
        if (!$user || !($user instanceof WP_User)) {
            return false;
        }

        $wp_roles = (array) $user->roles;
        if (in_array('educare_students', $wp_roles, true)) {
            return true;
        }

        $educare_role = get_user_meta($user->ID, 'roles', true);
        return ($educare_role === 'students');
    }

    /**
     * Resolve students landing URL with options fallback.
     */
    private function get_educare_profiles_landing_url() {
        if (isset($this->options['role_redirects']['educare_students']) && !empty($this->options['role_redirects']['educare_students'])) {
            $configured = $this->normalize_redirect_to_current_host($this->options['role_redirects']['educare_students']);
            $path = wp_parse_url($configured, PHP_URL_PATH);
            // Prefer canonical /profiles/ on current host when config points at profiles.
            if (is_string($path) && preg_match('#/profiles/?$#i', $path)) {
                return home_url('/profiles/');
            }
            return $configured;
        }

        // Educare setting for front profiles page slug.
        if (function_exists('educare_check_status')) {
            $slug = educare_check_status('profiles_page');
            if (is_string($slug) && $slug !== '' && $slug !== 'checked') {
                return home_url('/' . ltrim($slug, '/') . '/');
            }
        }

        return home_url('/profiles/');
    }

    /**
     * Apply role redirects on core WordPress login (including 2FA / native form POST).
     *
     * @param string           $redirect_to           Default redirect.
     * @param string           $requested_redirect_to Requested redirect.
     * @param WP_User|WP_Error $user                  Authenticated user.
     * @return string
     */
    public function filter_login_redirect($redirect_to, $requested_redirect_to, $user) {
        if ($user instanceof WP_Error || !($user instanceof WP_User)) {
            return $redirect_to;
        }

        $this->options = get_option('hth_login_options', array());
        $candidate = $this->get_redirect_url_for_user($user, $requested_redirect_to);
        $fallback = $this->is_educare_student_user($user)
            ? $this->get_educare_profiles_landing_url()
            : admin_url( 'index.php' );

        return $this->sanitize_login_redirect($candidate, $fallback);
    }

    /**
     * Bounce Educare students away from wp-admin to their profiles page.
     */
    public function redirect_educare_students_from_admin() {
        if (!is_user_logged_in() || !is_admin() || wp_doing_ajax()) {
            return;
        }

        // Allow admin-post / async uploads if ever needed, but keep students out of the dashboard UI.
        if (defined('DOING_CRON') && DOING_CRON) {
            return;
        }

        $user = wp_get_current_user();
        if (!$this->is_educare_student_user($user)) {
            return;
        }

        // Super-admins / users who also have manage_options should not be blocked.
        if (user_can($user, 'manage_options')) {
            return;
        }

        $this->options = get_option('hth_login_options', array());
        wp_safe_redirect($this->get_educare_profiles_landing_url());
        exit;
    }
    
    /**
     * Custom authentication with specific error messages
     */
    private function authenticate_user($username, $password) {
        // First, try to get the user by username or email
        $user = null;
        
        // Check if input is an email
        if (is_email($username)) {
            $user = get_user_by('email', $username);
            if (!$user) {
                return new WP_Error('email_not_found', __('No account found with this email address. Please check your email or contact support.', 'hth-login'));
            }
        } else {
            // Try to get user by login name
            $user = get_user_by('login', $username);
            if (!$user) {
                // Also check if they entered an email as username
                if (strpos($username, '@') !== false) {
                    $user = get_user_by('email', $username);
                    if (!$user) {
                        return new WP_Error('email_not_found', __('No account found with this email address. Please check your email or contact support.', 'hth-login'));
                    }
                } else {
                    return new WP_Error('username_not_found', __('Username not found. Please check your username or contact support.', 'hth-login'));
                }
            }
        }
        
        // Check if user account is active and not spam/deleted
        if (!$user || !$user->exists()) {
            return new WP_Error('user_not_exists', __('This account does not exist or has been deactivated. Please contact support.', 'hth-login'));
        }

        // Educare integration: block users explicitly marked as login-disabled.
        if (get_user_meta($user->ID, 'educare_login_disabled', true) === '1') {
            return new WP_Error(
                'educare_login_disabled',
                sprintf(__('%s has left the school hence, login disabled!', 'hth-login'), $user->user_login)
            );
        }

        // Educare payment-default blacklist: block fee defaulters with custom message.
        if (function_exists('educare_user_is_payment_blacklisted') && educare_user_is_payment_blacklisted((int) $user->ID)) {
            $message = function_exists('educare_get_payment_blacklist_message')
                ? educare_get_payment_blacklist_message()
                : __('Your account has been restricted due to outstanding school fees. Please contact the school bursary/accounts office.', 'hth-login');
            return new WP_Error('educare_payment_blacklisted', $message);
        }
        
        // Now check the password
        if (!wp_check_password($password, $user->user_pass, $user->ID)) {
            return new WP_Error('incorrect_password', __('The password you entered is incorrect. Please try again or use the "Forgot Password" link.', 'hth-login'));
        }
        
        // Check for additional WordPress user validation (user status, etc.)
        $user_data = apply_filters('wp_authenticate_user', $user, $password);
        if (is_wp_error($user_data)) {
            // If there are any other authentication errors, use specific messages or the default
            $error_code = $user_data->get_error_code();
            switch ($error_code) {
                case 'pending_user':
                    return new WP_Error('account_pending', __('Your account is pending approval. Please wait for confirmation or contact support.', 'hth-login'));
                case 'spam_user':
                    return new WP_Error('account_disabled', __('Your account has been disabled. Please contact support for assistance.', 'hth-login'));
                default:
                    return $user_data; // Return the original error
            }
        }
        
        return $user;
    }
    
    /**
     * Verify login nonce (WordPress core handles tick window, including previous tick).
     *
     * @param string $nonce The nonce to verify.
     * @return bool True if nonce is valid, false otherwise.
     */
    private function verify_login_nonce($nonce) {
        if (!is_string($nonce) || $nonce === '') {
            return false;
        }

        // Caller must pass wp_unslash()'d POST values; do not use sanitize_text_field() on nonces.
        $nonce = trim($nonce);

        return (bool) wp_verify_nonce($nonce, 'hth_login_nonce');
    }

    /**
     * Sanitize redirect target to same host / allowed hosts (prevents open redirects after login).
     *
     * @param string $url Requested redirect URL.
     * @param string $fallback Fallback URL.
     * @return string Safe URL.
     */
    private function sanitize_login_redirect($url, $fallback) {
        $url = is_string($url) ? esc_url_raw(wp_unslash($url)) : '';
        if ($url === '') {
            return $fallback;
        }
        $validated = wp_validate_redirect($url, $fallback);
        return $validated ? $validated : $fallback;
    }

    /**
     * Public-safe login error message (avoid username/email/password enumeration).
     *
     * @return string
     */
    private function get_public_login_error_message() {
        return __('Invalid login credentials or account access is restricted. Please try again or contact support.', 'hth-login');
    }

    /**
     * Resolve which auth error message is safe to show publicly.
     * Educare account-restriction messages are intentional and may be shown;
     * credential failures stay generic to avoid enumeration.
     *
     * @param WP_Error $error Auth error.
     * @return string
     */
    private function get_login_error_message_for_client($error) {
        if (!is_wp_error($error)) {
            return $this->get_public_login_error_message();
        }

        $code = $error->get_error_code();
        $allowed = array('educare_login_disabled', 'educare_payment_blacklisted');
        if (in_array($code, $allowed, true)) {
            $message = $error->get_error_message();
            if (is_string($message) && trim($message) !== '') {
                return $message;
            }
        }

        return $this->get_public_login_error_message();
    }

    /**
     * Log detailed auth failure to debug.log when debug logging is enabled.
     *
     * @param WP_Error $error    Internal auth error.
     * @param string   $username Submitted username/email (already unslashed).
     * @param string   $context  Source context (ajax/process/native).
     * @return void
     */
    private function log_login_error_details($error, $username, $context = 'unknown') {
        if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG || !is_wp_error($error)) {
            return;
        }

        $u = is_string($username) ? trim($username) : '';
        $entry = sprintf(
            '[hth-login] auth_failed context=%s code=%s username=%s message=%s',
            sanitize_key((string) $context),
            sanitize_key((string) $error->get_error_code()),
            sanitize_text_field($u),
            sanitize_text_field((string) $error->get_error_message())
        );
        error_log($entry);
    }
    
    /**
     * Handle AJAX login
     */
    public function handle_ajax_login() {
        nocache_headers();

        // Never complete login via AJAX when core login + 2FA is required (would bypass OTP).
        if ($this->should_use_native_login_flow()) {
            wp_send_json_error(
                array(
                    'message' => __('Please refresh the page and sign in again. (Two-step verification requires the standard login flow.)', 'hth-login'),
                    'force_native_login' => true,
                    'native_login_url' => wp_login_url(),
                )
            );
            return;
        }

        // Get and sanitize input
        $username = isset($_POST['username']) ? sanitize_text_field(wp_unslash($_POST['username'])) : '';
        $password = isset($_POST['password']) ? wp_unslash($_POST['password']) : '';
        $remember = isset($_POST['remember']);
        $nonce = isset($_POST['nonce']) ? wp_unslash($_POST['nonce']) : '';

        // Validate required fields first
        if ($username === '' || $password === '') {
            wp_send_json_error(array('message' => __('Please enter both username and password.', 'hth-login')));
            return;
        }

        // CSRF / stale page (full-page cache, long-lived tabs): fail fast with a fresh nonce so JS can retry once.
        if (!$this->verify_login_nonce($nonce)) {
            wp_send_json_error(
                array(
                    'message' => __('Your session has expired. Please try signing in again.', 'hth-login'),
                    'refresh_nonce' => true,
                    'new_nonce' => wp_create_nonce('hth_login_nonce'),
                )
            );
            return;
        }

        $auth_result = $this->authenticate_user($username, $password);

        if (is_wp_error($auth_result)) {
            $this->log_login_error_details($auth_result, $username, 'ajax');
            wp_send_json_error(array('message' => $this->get_login_error_message_for_client($auth_result)));
            return;
        }

        $user = $auth_result;

        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, $remember, is_ssl());

        /** This action is documented in wp-includes/user.php. */
        do_action('wp_login', $user->user_login, $user);

        $requested = isset($_POST['redirect_to']) ? wp_unslash($_POST['redirect_to']) : '';
        $candidate = apply_filters('hth_login_redirect_url', $this->get_redirect_url_for_user($user, $requested), $user, $requested);
        $fallback = $this->is_educare_student_user($user)
            ? $this->get_educare_profiles_landing_url()
            : admin_url();
        $redirect_url = $this->sanitize_login_redirect($candidate, $fallback);

        wp_send_json_success(
            array(
                'message' => __('Login successful!', 'hth-login'),
                'redirect_url' => $redirect_url,
            )
        );
    }
    
    /**
     * Process login form submission
     */
    public function process_login() {
        if ($this->should_use_native_login_flow()) {
            wp_send_json_error(
                array(
                    'message' => __('Please refresh the page and sign in again. (Two-step verification requires the standard login flow.)', 'hth-login'),
                    'force_native_login' => true,
                    'native_login_url' => wp_login_url(),
                )
            );
            return;
        }

        $username = isset($_POST['username']) ? sanitize_text_field(wp_unslash($_POST['username'])) : '';
        $password = isset($_POST['password']) ? wp_unslash($_POST['password']) : '';
        $remember = isset($_POST['remember']);
        $nonce = isset($_POST['nonce']) ? wp_unslash($_POST['nonce']) : '';

        if ($username === '' || $password === '') {
            wp_send_json_error(array('message' => __('Please enter both username and password.', 'hth-login')));
            return;
        }

        if (!$this->verify_login_nonce($nonce)) {
            wp_send_json_error(
                array(
                    'message' => __('Your session has expired. Please refresh the page and try again.', 'hth-login'),
                    'refresh_nonce' => true,
                    'new_nonce' => wp_create_nonce('hth_login_nonce'),
                )
            );
            return;
        }

        $auth_result = $this->authenticate_user($username, $password);

        if (is_wp_error($auth_result)) {
            $this->log_login_error_details($auth_result, $username, 'process');
            wp_send_json_error(array('message' => $this->get_login_error_message_for_client($auth_result)));
            return;
        }

        $user = $auth_result;

        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, $remember, is_ssl());

        /** This action is documented in wp-includes/user.php. */
        do_action('wp_login', $user->user_login, $user);

        $requested = isset($_POST['redirect_to']) ? wp_unslash($_POST['redirect_to']) : '';
        $candidate = apply_filters('hth_login_redirect_url', $this->get_redirect_url_for_user($user, $requested), $user, $requested);
        $fallback = $this->is_educare_student_user($user)
            ? $this->get_educare_profiles_landing_url()
            : admin_url();
        $redirect_url = $this->sanitize_login_redirect($candidate, $fallback);

        wp_safe_redirect($redirect_url);
        exit;
    }
    
    /**
     * Render login form
     */
    public function render_login_form($atts = array()) {
        // Refresh options to get latest changes from admin
        $this->options = get_option('hth_login_options', array());
        
        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'redirect_to' => $this->options['redirect_url'],
            'title' => $this->options['form_title'],
            'subtitle' => $this->options['form_subtitle'],
            'show_remember' => $this->options['enable_remember_me'],
            'show_forgot_password' => $this->options['enable_forgot_password'],
            'show_back_to_website' => $this->options['enable_back_to_website']
        ), $atts, 'hth_login_form');
        
        $options = array(
            'primary_color' => $this->options['primary_color'],
            'secondary_color' => $this->options['secondary_color'],
            'accent_color' => $this->options['accent_color'],
            'form_title' => $atts['title'],
            'form_subtitle' => $atts['subtitle'],
            'logo_type' => $this->options['logo_type'],
            'custom_logo_url' => $this->options['custom_logo_url'],
            'redirect_url' => $atts['redirect_to'],
            'enable_remember_me' => $atts['show_remember'],
            'enable_forgot_password' => $atts['show_forgot_password'],
            'enable_back_to_website' => $atts['show_back_to_website'],
            'enable_animations' => $this->options['enable_animations'],
            'custom_css' => $this->options['custom_css'],
        );
        $options = $this->merge_native_login_template_options($options);

        $wrapper_attrs_string = isset($wrapper_attrs_string) ? $wrapper_attrs_string : '';

        // Start output buffering
        ob_start();

        // Include the form template with options
        include HTH_LOGIN_PLUGIN_DIR . 'templates/login-form.php';
        
        // Return the buffered content
        return ob_get_clean();
    }
    
    /**
     * Refresh nonce via AJAX
     */
    public function refresh_nonce() {
        nocache_headers();

        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $key = 'hth_login_nr_' . md5($ip);
        $count = (int) get_transient($key);
        // Generous cap: each login does prefetch + possible retries; many users may share one school/NAT IP.
        if ($count > 400) {
            wp_send_json_error(array('message' => __('Too many requests. Please wait a moment.', 'hth-login')));
            return;
        }
        set_transient($key, $count + 1, MINUTE_IN_SECONDS);

        wp_send_json_success(
            array(
                'nonce' => wp_create_nonce('hth_login_nonce'),
            )
        );
    }
    
    /**
     * Get plugin options
     */
    public function get_options() {
        return $this->options;
    }
    
    /**
     * Update plugin options
     */
    public function update_options($new_options) {
        $this->options = wp_parse_args($new_options, $this->options);
        return update_option('hth_login_options', $this->options);
    }
    
    /**
     * Fix logout redirect to prevent hardcoded redirects to external sites
     * 
     * @param string $redirect_to The redirect URL
     * @param string $requested_redirect_to The requested redirect URL
     * @param WP_User $user The user being logged out
     * @return string The corrected redirect URL
     */
    public function fix_logout_redirect($redirect_to, $requested_redirect_to, $user) {
        // Local/dev requirement: never land on wp-login.php after logout.
        if (!empty($redirect_to) && strpos($redirect_to, 'wp-login.php') !== false) {
            return home_url('/');
        }

        // If redirect is to the hardcoded HMIS site, replace it with current site
        if (!empty($redirect_to) && strpos($redirect_to, 'hmis.hyperiontechhub.com') !== false) {
            // Use requested redirect if provided and valid, otherwise use current page or home URL
            if (!empty($requested_redirect_to) && strpos($requested_redirect_to, 'hmis.hyperiontechhub.com') === false) {
                return $requested_redirect_to;
            }
            
            // Try to get the current page URL using WordPress functions
            $current_url = '';
            if (isset($_SERVER['HTTP_HOST']) && isset($_SERVER['REQUEST_URI'])) {
                $protocol = is_ssl() ? 'https://' : 'http://';
                $current_url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                // Remove query parameters that might cause issues
                $current_url = remove_query_arg(array('loggedout', 'action'), $current_url);
                
                // Only use if it's not pointing to the hardcoded site
                if (strpos($current_url, 'hmis.hyperiontechhub.com') === false) {
                    return $current_url;
                }
            }
            
            // Fallback to home URL of current site
            return home_url();
        }
        
        // If no redirect is set, use current page or home URL
        if (empty($redirect_to)) {
            // Try to get the current page URL using WordPress functions
            if (isset($_SERVER['HTTP_HOST']) && isset($_SERVER['REQUEST_URI'])) {
                $protocol = is_ssl() ? 'https://' : 'http://';
                $current_url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                // Remove query parameters that might cause issues
                $current_url = remove_query_arg(array('loggedout', 'action'), $current_url);
                
                if (!empty($current_url)) {
                    return $current_url;
                }
            }
            
            // Fallback to home URL
            return home_url();
        }
        
        return $redirect_to;
    }
}
