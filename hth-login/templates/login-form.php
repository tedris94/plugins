<?php
/**
 * HTH Login Form Template
 * 
 * This template renders the actual login form HTML
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get options with defaults
$options = wp_parse_args($options, array(
    'primary_color' => '#6D1B72',
    'secondary_color' => '#36136D',
    'accent_color' => '#CF7088',
    'form_title' => 'Welcome Back',
    'form_subtitle' => 'Sign in to your account',
    'logo_type' => 'icon',
    'custom_logo_url' => '',
    'redirect_url' => admin_url(),
    'enable_remember_me' => true,
    'enable_forgot_password' => true,
    'enable_back_to_website' => true,
    'enable_animations' => true,
    'use_native_login' => false,
    'login_form_action' => ''
));

// Surface native/core login outcomes on branded page (e.g. ?login=failed).
$hth_server_message = '';
$hth_server_message_type = '';
$hth_login_flag = isset($_GET['login']) ? sanitize_key(wp_unslash($_GET['login'])) : '';
if ($hth_login_flag === 'failed') {
    $hth_server_message = __('Invalid login credentials or account access is restricted. Please try again or contact support.', 'hth-login');
    $hth_server_message_type = 'error';
} elseif ($hth_login_flag === 'disabled') {
    $disabled_user = isset($_GET['disabled_user']) ? sanitize_user(wp_unslash($_GET['disabled_user']), true) : '';
    if ($disabled_user !== '') {
        $hth_server_message = sprintf(
            /* translators: %s: username */
            __('%s has left the school hence, login disabled!', 'hth-login'),
            $disabled_user
        );
    } else {
        $hth_server_message = __('This account has left the school hence, login disabled!', 'hth-login');
    }
    $hth_server_message_type = 'error';
} elseif ($hth_login_flag === 'payment_blocked') {
    $hth_server_message = function_exists('educare_get_payment_blacklist_message')
        ? educare_get_payment_blacklist_message()
        : __('Your account has been restricted due to outstanding school fees. Please contact the school bursary/accounts office.', 'hth-login');
    $hth_server_message_type = 'error';
} elseif ($hth_login_flag === 'loggedout') {
    $hth_server_message = __('You have been logged out successfully.', 'hth-login');
    $hth_server_message_type = 'success';
}

// Build dynamic CSS variables
$css_vars = array(
    '--primary-purple: ' . $options['primary_color'],
    '--secondary-purple: ' . $options['secondary_color'],
    '--accent-pink: ' . $options['accent_color']
);

// Add custom CSS if provided
if (!empty($options['custom_css'])) {
    echo '<style>' . $options['custom_css'] . '</style>';
}
?>

<style>
/* Dynamic CSS Variables - Updated <?php echo date('Y-m-d H:i:s'); ?> - Version: <?php echo isset($options['last_updated']) ? $options['last_updated'] : time(); ?> */
.hth-login-form,
.hth-login-form-wrapper {
    <?php echo implode('; ', $css_vars); ?>;
}

/* Apply variables to root for global access */
:root {
    <?php echo implode('; ', $css_vars); ?>;
}

/* Force override for immediate application */
body .hth-login-form,
body .hth-login-form-wrapper {
    <?php echo implode('; ', $css_vars); ?>;
}
</style>
<div class="hth-login-form"<?php echo $wrapper_attrs_string; ?>>
    <!-- Floating background shapes -->
    <?php if ($options['enable_animations']): ?>
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    <?php endif; ?>
    
    <div class="login-container">
        <div class="login-header">
            <div class="brand-logo">
                <?php if ($options['logo_type'] === 'custom' && !empty($options['custom_logo_url'])): ?>
                    <img src="<?php echo esc_url($options['custom_logo_url']); ?>" alt="<?php echo esc_attr($options['form_title']); ?>" style="width: 60px; height: 60px; object-fit: contain;">
                <?php else: ?>
                    <i class="bi bi-shield-lock"></i>
                <?php endif; ?>
            </div>
            <h1><?php echo esc_html($options['form_title']); ?></h1>
            <p><?php echo esc_html($options['form_subtitle']); ?></p>
        </div>
        
        <div class="login-body">
            <div id="hth-login-messages">
                <?php if (!empty($hth_server_message)): ?>
                    <div class="alert <?php echo $hth_server_message_type === 'success' ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                        <i class="bi <?php echo $hth_server_message_type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>
                        <?php echo esc_html($hth_server_message); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <form id="hth-login-form" method="post" action="<?php echo $options['use_native_login'] ? esc_url(!empty($options['login_form_action']) ? $options['login_form_action'] : wp_login_url()) : ''; ?>" data-hth-native-login="<?php echo !empty($options['use_native_login']) ? '1' : '0'; ?>">
                <div class="form-floating">
                    <input type="text" class="form-control" id="username" name="<?php echo $options['use_native_login'] ? 'log' : 'username'; ?>" placeholder="Username or Email" required>
                    <label for="username">
                        <i class="bi bi-person me-2"></i>Username or Email
                    </label>
                </div>
                
                <div class="form-floating">
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="<?php echo $options['use_native_login'] ? 'pwd' : 'password'; ?>" placeholder="Password" required>
                        <span class="input-group-text password-toggle" onclick="hthTogglePassword()">
                            <i class="bi bi-eye" id="password-icon"></i>
                        </span>
                        <label for="password">
                            <i class="bi bi-lock me-2"></i>Password
                        </label>
                    </div>
                </div>
                
                <?php if ($options['enable_remember_me']): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="<?php echo $options['use_native_login'] ? 'rememberme' : 'remember'; ?>" value="forever">
                    <label class="form-check-label" for="remember">
                        Remember me
                    </label>
                </div>
                <?php endif; ?>
                
                <?php if (!$options['use_native_login']): ?>
                <input type="hidden" name="action" value="hth_login">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('hth_login_nonce'); ?>">
                <?php endif; ?>
                <input type="hidden" name="redirect_to" value="<?php echo esc_url($options['redirect_url']); ?>">
                <?php if ($options['use_native_login']): ?>
                <input type="hidden" name="testcookie" value="1">
                <input type="hidden" name="wp-submit" value="Sign In">
                <?php endif; ?>
                
                <button type="submit" class="btn btn-login" id="hth-login-submit">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    <span class="btn-text">Sign In</span>
                    <span class="btn-loading">
                        <i class="bi bi-arrow-clockwise spin"></i>
                        Signing In...
                    </span>
                </button>
            </form>
        </div>
        
        <div class="login-footer">
            <?php if ($options['enable_forgot_password']): ?>
            <p class="mb-2">
                <a href="<?php echo esc_url(wp_lostpassword_url()); ?>">
                    <i class="bi bi-question-circle me-1"></i>Forgot your password?
                </a>
            </p>
            <?php endif; ?>
            
            <?php if ($options['enable_back_to_website']): ?>
            <p class="mb-0">
                <a href="<?php echo esc_url(home_url()); ?>">
                    <i class="bi bi-house me-1"></i>Back to website
                </a>
            </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function hthTogglePassword() {
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('password-icon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        passwordIcon.className = 'bi bi-eye-slash';
    } else {
        passwordInput.type = 'password';
        passwordIcon.className = 'bi bi-eye';
    }
}

<?php if ($options['enable_animations']): ?>
// Add smooth animations
document.addEventListener('DOMContentLoaded', function() {
    const loginContainer = document.querySelector('.login-container');
    if (loginContainer) {
        loginContainer.style.opacity = '0';
        loginContainer.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            loginContainer.style.transition = 'all 0.6s ease';
            loginContainer.style.opacity = '1';
            loginContainer.style.transform = 'translateY(0)';
        }, 100);
        
        // Add input focus effects
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    }
});
<?php endif; ?>

<?php if ($options['use_native_login']): ?>
// WordPress core checks this cookie during login POST.
document.cookie = 'wordpress_test_cookie=WP Cookie check; path=/';
<?php endif; ?>
</script>
