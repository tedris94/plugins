<?php
/**
 * Educare Fee Payment Setup Script
 * 
 * Run this script once to set up the fee payment system
 * Navigate to: Educare > Settings and find the "Fee Payment Setup" section
 * 
 * @package Educare
 * @version 1.0.0
 * @author Hyperion Tech Hub (Idris Bala Usman)
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Fee Payment Setup Section to Settings
 */
function educare_fee_payment_setup_section() {
    // Check if already set up
    $setup_complete = get_option('educare_fee_payment_setup_complete', false);
    
    ?>
    <div class="educare-setup-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 4px; margin: 20px 0;">
        <h2 style="margin-top: 0;">
            <span class="dashicons dashicons-money-alt" style="color: #2271b1;"></span>
            <?php _e('Online Fee Payment Setup', 'educare'); ?>
        </h2>
        
        <?php if ($setup_complete) : ?>
            <div style="padding: 15px; background: #d7f4dd; border-left: 4px solid #00a32a; margin-bottom: 15px;">
                <p style="margin: 0;">
                    <strong><?php _e('✓ Fee payment system is installed and active!', 'educare'); ?></strong>
                </p>
            </div>
            
            <div style="margin-top: 20px;">
                <h3><?php _e('Quick Actions', 'educare'); ?></h3>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=educare-fee-management'); ?>" class="button button-primary">
                        <?php _e('Manage Fees & Payments', 'educare'); ?>
                    </a>
                    <button type="button" class="button" onclick="if(confirm('Are you sure you want to re-run the setup?')) { jQuery('#run-fee-setup-btn').click(); }">
                        <?php _e('Re-run Setup', 'educare'); ?>
                    </button>
                </p>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #f0f0f1; border-radius: 4px;">
                <h4 style="margin-top: 0;"><?php _e('System Status', 'educare'); ?></h4>
                <?php educare_fee_payment_system_status(); ?>
            </div>
        <?php else : ?>
            <div style="padding: 15px; background: #fff8e5; border-left: 4px solid #f0b849; margin-bottom: 15px;">
                <p>
                    <?php _e('The online fee payment system needs to be set up. Click the button below to install database tables and configure the system.', 'educare'); ?>
                </p>
            </div>
            
            <button type="button" id="run-fee-setup-btn" class="button button-primary button-large">
                <span class="dashicons dashicons-admin-tools" style="margin-top: 3px;"></span>
                <?php _e('Run Fee Payment Setup', 'educare'); ?>
            </button>
            <span id="setup-status" style="margin-left: 15px;"></span>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
            <h3><?php _e('Documentation', 'educare'); ?></h3>
            <p>
                <?php _e('For complete setup instructions, payment gateway configuration, and usage guide, please see:', 'educare'); ?>
                <br>
                <a href="<?php echo EDUCARE_URL; ?>ONLINE_FEE_PAYMENT_GUIDE.md" target="_blank">
                    <?php _e('Online Fee Payment Guide', 'educare'); ?>
                </a>
            </p>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#run-fee-setup-btn').on('click', function() {
            var btn = $(this);
            var status = $('#setup-status');
            
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Setting up...');
            status.html('<span style="color: #666;">Please wait...</span>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'educare_run_fee_payment_setup',
                    nonce: '<?php echo wp_create_nonce('educare_fee_setup'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        status.html('<span style="color: #00a32a; font-weight: 600;">✓ ' + response.data.message + '</span>');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        status.html('<span style="color: #d63638; font-weight: 600;">✗ ' + response.data.message + '</span>');
                        btn.prop('disabled', false).html('<span class="dashicons dashicons-admin-tools"></span> Run Fee Payment Setup');
                    }
                },
                error: function() {
                    status.html('<span style="color: #d63638; font-weight: 600;">✗ Setup failed. Please try again.</span>');
                    btn.prop('disabled', false).html('<span class="dashicons dashicons-admin-tools"></span> Run Fee Payment Setup');
                }
            });
        });
    });
    </script>
    
    <style>
    .dashicons.spin {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    </style>
    <?php
}

/**
 * Display system status
 */
function educare_fee_payment_system_status() {
    global $wpdb;
    
    $tables = array(
        'educare_fee_structure' => 'Fee Structure Table',
        'educare_fee_payments' => 'Fee Payments Table',
        'educare_fee_waivers' => 'Fee Waivers Table',
        'educare_payment_settings' => 'Payment Settings Table'
    );
    
    echo '<ul style="margin: 0; padding-left: 20px;">';
    
    foreach ($tables as $table => $label) {
        $full_table_name = $wpdb->prefix . $table;
        $exists = $wpdb->get_var("SHOW TABLES LIKE '$full_table_name'") == $full_table_name;
        
        if ($exists) {
            $count = $wpdb->get_var("SELECT COUNT(*) FROM $full_table_name");
            echo '<li style="color: #00a32a;">';
            echo '<span class="dashicons dashicons-yes-alt"></span> ';
            echo esc_html($label) . ' <span style="color: #666;">(' . $count . ' records)</span>';
            echo '</li>';
        } else {
            echo '<li style="color: #d63638;">';
            echo '<span class="dashicons dashicons-dismiss"></span> ';
            echo esc_html($label) . ' <span style="color: #666;">(Missing)</span>';
            echo '</li>';
        }
    }
    
    echo '</ul>';
    
    // Check payment gateway configuration
    echo '<h4 style="margin-top: 15px; margin-bottom: 10px;">' . __('Payment Gateway Configuration', 'educare') . '</h4>';
    echo '<ul style="margin: 0; padding-left: 20px;">';
    
    $gateway = educare_get_payment_setting('payment_gateway', '');
    $enabled = educare_get_payment_setting('enable_online_payment', '');
    
    if ($enabled === '1') {
        echo '<li style="color: #00a32a;">';
        echo '<span class="dashicons dashicons-yes-alt"></span> ';
        echo __('Online Payment Enabled', 'educare');
        echo '</li>';
    } else {
        echo '<li style="color: #f0b849;">';
        echo '<span class="dashicons dashicons-warning"></span> ';
        echo __('Online Payment Disabled', 'educare');
        echo '</li>';
    }
    
    if (!empty($gateway)) {
        $key_setting = $gateway . '_secret_key';
        $has_keys = !empty(educare_get_payment_setting($key_setting, ''));
        
        echo '<li style="color: ' . ($has_keys ? '#00a32a' : '#f0b849') . ';">';
        echo '<span class="dashicons dashicons-' . ($has_keys ? 'yes-alt' : 'warning') . '"></span> ';
        echo ucfirst($gateway) . ' Gateway: ' . ($has_keys ? __('Configured', 'educare') : __('Not Configured', 'educare'));
        echo '</li>';
    } else {
        echo '<li style="color: #d63638;">';
        echo '<span class="dashicons dashicons-dismiss"></span> ';
        echo __('No Payment Gateway Selected', 'educare');
        echo '</li>';
    }
    
    echo '</ul>';
}

/**
 * AJAX handler for running setup
 */
function educare_ajax_run_fee_payment_setup() {
    check_ajax_referer('educare_fee_setup', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    try {
        // Create tables
        educare_create_fee_tables();
        
        // Mark setup as complete
        update_option('educare_fee_payment_setup_complete', true);
        
        // Log setup
        error_log('Educare Fee Payment Setup completed by user ID: ' . get_current_user_id());
        
        wp_send_json_success(array(
            'message' => 'Fee payment system installed successfully! Reloading...'
        ));
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => 'Setup failed: ' . $e->getMessage()
        ));
    }
}
add_action('wp_ajax_educare_run_fee_payment_setup', 'educare_ajax_run_fee_payment_setup');

/**
 * Add setup section to settings page
 */
add_action('educare_after_settings_tabs', 'educare_fee_payment_setup_section');

