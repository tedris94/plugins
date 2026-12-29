<?php
/**
 * Educare Fee Management Admin Page
 * 
 * Admin interface for managing fee structures and payments
 * 
 * @package Educare
 * @version 1.0.0
 * @author Hyperion Tech Hub (Idris Bala Usman)
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Ensure fee tables exist
if (!educare_fee_tables_exist()) {
    educare_create_fee_tables();
}
?>

<div class="wrap educare-fee-management">
    <h1>
        <i class="dashicons dashicons-money-alt"></i> 
        <?php _e('Fee Management', 'educare'); ?>
    </h1>
    
    <div class="educare-tabs">
        <nav class="nav-tab-wrapper">
            <a href="#fee-structure" class="nav-tab nav-tab-active"><?php _e('Fee Structure', 'educare'); ?></a>
            <a href="#payment-records" class="nav-tab"><?php _e('Payment Records', 'educare'); ?></a>
            <a href="#payment-settings" class="nav-tab"><?php _e('Payment Settings', 'educare'); ?></a>
            <a href="#fee-waivers" class="nav-tab"><?php _e('Fee Waivers', 'educare'); ?></a>
        </nav>
        
        <!-- Fee Structure Tab -->
        <div id="fee-structure" class="tab-content active">
            <div class="educare-card">
                <div class="card-header">
                    <h2><?php _e('Fee Structure Management', 'educare'); ?></h2>
                    <button type="button" class="button button-primary" id="add-fee-structure-btn">
                        <i class="dashicons dashicons-plus-alt"></i> <?php _e('Add New Fee', 'educare'); ?>
                    </button>
                </div>
                
                <div class="card-body">
                    <div class="fee-filters">
                        <select id="filter-class" class="educare-select">
                            <option value=""><?php _e('All Classes', 'educare'); ?></option>
                            <?php
                            $classes = educare_get_data('Class');
                            if ($classes) {
                                foreach ($classes as $class) {
                                    echo '<option value="' . esc_attr($class) . '">' . esc_html($class) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        
                        <select id="filter-year" class="educare-select">
                            <option value=""><?php _e('All Years', 'educare'); ?></option>
                            <?php
                            $years = educare_get_data('Year');
                            if ($years) {
                                foreach ($years as $year) {
                                    echo '<option value="' . esc_attr($year) . '">' . esc_html($year) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        
                        <select id="filter-term" class="educare-select">
                            <option value=""><?php _e('All Terms', 'educare'); ?></option>
                            <option value="First Term">First Term</option>
                            <option value="Second Term">Second Term</option>
                            <option value="Third Term">Third Term</option>
                        </select>
                        
                        <button type="button" class="button" id="filter-fees-btn">
                            <?php _e('Filter', 'educare'); ?>
                        </button>
                    </div>
                    
                    <div id="fee-structure-list">
                        <!-- Fee structure list will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Payment Records Tab -->
        <div id="payment-records" class="tab-content">
            <div class="educare-card">
                <div class="card-header">
                    <h2><?php _e('Payment Records', 'educare'); ?></h2>
                    <div class="header-actions">
                        <button type="button" class="button" id="export-payments-btn">
                            <i class="dashicons dashicons-download"></i> <?php _e('Export', 'educare'); ?>
                        </button>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="payment-filters">
                        <input type="text" id="search-payment" class="educare-input" placeholder="<?php _e('Search by student name, receipt...', 'educare'); ?>">
                        
                        <select id="filter-payment-status" class="educare-select">
                            <option value=""><?php _e('All Status', 'educare'); ?></option>
                            <option value="success"><?php _e('Success', 'educare'); ?></option>
                            <option value="pending"><?php _e('Pending', 'educare'); ?></option>
                            <option value="failed"><?php _e('Failed', 'educare'); ?></option>
                        </select>
                        
                        <input type="date" id="filter-payment-from" class="educare-input">
                        <input type="date" id="filter-payment-to" class="educare-input">
                        
                        <button type="button" class="button" id="search-payments-btn">
                            <?php _e('Search', 'educare'); ?>
                        </button>
                    </div>
                    
                    <div id="payment-records-list">
                        <!-- Payment records will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Payment Settings Tab -->
        <div id="payment-settings" class="tab-content">
            <div class="educare-card">
                <div class="card-header">
                    <h2><?php _e('Payment Gateway Settings', 'educare'); ?></h2>
                </div>
                
                <div class="card-body">
                    <form id="payment-settings-form">
                        <?php wp_nonce_field('educare_payment_settings', 'educare_payment_settings_nonce'); ?>
                        
                        <div class="form-section">
                            <h3><?php _e('General Settings', 'educare'); ?></h3>
                            
                            <div class="form-group">
                                <label><?php _e('Enable Online Payment', 'educare'); ?></label>
                                <label class="switch">
                                    <input type="checkbox" name="enable_online_payment" value="1" <?php checked(educare_get_payment_setting('enable_online_payment'), '1'); ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Payment Gateway', 'educare'); ?></label>
                                <select name="payment_gateway" class="educare-select">
                                    <option value="paystack" <?php selected(educare_get_payment_setting('payment_gateway'), 'paystack'); ?>>Paystack</option>
                                    <option value="flutterwave" <?php selected(educare_get_payment_setting('payment_gateway'), 'flutterwave'); ?>>Flutterwave</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Currency', 'educare'); ?></label>
                                <select name="payment_currency" class="educare-select">
                                    <option value="NGN" <?php selected(educare_get_payment_setting('payment_currency'), 'NGN'); ?>>Nigerian Naira (NGN)</option>
                                    <option value="USD" <?php selected(educare_get_payment_setting('payment_currency'), 'USD'); ?>>US Dollar (USD)</option>
                                    <option value="GHS" <?php selected(educare_get_payment_setting('payment_currency'), 'GHS'); ?>>Ghana Cedi (GHS)</option>
                                    <option value="KES" <?php selected(educare_get_payment_setting('payment_currency'), 'KES'); ?>>Kenyan Shilling (KES)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-section paystack-settings">
                            <h3><?php _e('Paystack Settings', 'educare'); ?></h3>
                            
                            <div class="form-group">
                                <label><?php _e('Public Key', 'educare'); ?></label>
                                <input type="text" name="paystack_public_key" class="educare-input" value="<?php echo esc_attr(educare_get_payment_setting('paystack_public_key')); ?>" placeholder="pk_test_...">
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Secret Key', 'educare'); ?></label>
                                <input type="password" name="paystack_secret_key" class="educare-input" value="<?php echo esc_attr(educare_get_payment_setting('paystack_secret_key')); ?>" placeholder="sk_test_...">
                            </div>
                        </div>
                        
                        <div class="form-section flutterwave-settings">
                            <h3><?php _e('Flutterwave Settings', 'educare'); ?></h3>
                            
                            <div class="form-group">
                                <label><?php _e('Public Key', 'educare'); ?></label>
                                <input type="text" name="flutterwave_public_key" class="educare-input" value="<?php echo esc_attr(educare_get_payment_setting('flutterwave_public_key')); ?>" placeholder="FLWPUBK_TEST-...">
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Secret Key', 'educare'); ?></label>
                                <input type="password" name="flutterwave_secret_key" class="educare-input" value="<?php echo esc_attr(educare_get_payment_setting('flutterwave_secret_key')); ?>" placeholder="FLWSECK_TEST-...">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3><?php _e('Messages', 'educare'); ?></h3>
                            
                            <div class="form-group">
                                <label><?php _e('Success Message', 'educare'); ?></label>
                                <textarea name="payment_success_message" class="educare-textarea" rows="3"><?php echo esc_textarea(educare_get_payment_setting('payment_success_message')); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Failed Message', 'educare'); ?></label>
                                <textarea name="payment_failed_message" class="educare-textarea" rows="3"><?php echo esc_textarea(educare_get_payment_setting('payment_failed_message')); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="button button-primary">
                                <i class="dashicons dashicons-saved"></i> <?php _e('Save Settings', 'educare'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Fee Waivers Tab -->
        <div id="fee-waivers" class="tab-content">
            <div class="educare-card">
                <div class="card-header">
                    <h2><?php _e('Fee Waivers & Discounts', 'educare'); ?></h2>
                    <button type="button" class="button button-primary" id="add-waiver-btn">
                        <i class="dashicons dashicons-plus-alt"></i> <?php _e('Add Waiver', 'educare'); ?>
                    </button>
                </div>
                
                <div class="card-body">
                    <div id="waivers-list">
                        <!-- Waivers list will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Fee Structure Modal -->
<div id="fee-structure-modal" class="educare-modal" style="display: none;">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2 id="modal-title"><?php _e('Add Fee Structure', 'educare'); ?></h2>
        
        <form id="fee-structure-form">
            <input type="hidden" name="fee_id" id="fee_id">
            <?php wp_nonce_field('educare_fee_structure', 'educare_fee_structure_nonce'); ?>
            
            <div class="form-group">
                <label><?php _e('Fee Name', 'educare'); ?> <span class="required">*</span></label>
                <input type="text" name="fee_name" id="fee_name" class="educare-input" required>
            </div>
            
            <div class="form-group">
                <label><?php _e('Fee Code', 'educare'); ?> <span class="required">*</span></label>
                <input type="text" name="fee_code" id="fee_code" class="educare-input" required placeholder="e.g., TUITION, EXAM, SPORTS">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><?php _e('Class', 'educare'); ?> <span class="required">*</span></label>
                    <select name="class" id="fee_class" class="educare-select" required>
                        <option value="All"><?php _e('All Classes', 'educare'); ?></option>
                        <?php
                        $classes = educare_get_data('Class');
                        if ($classes) {
                            foreach ($classes as $class) {
                                echo '<option value="' . esc_attr($class) . '">' . esc_html($class) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><?php _e('Amount', 'educare'); ?> <span class="required">*</span></label>
                    <input type="number" name="amount" id="fee_amount" class="educare-input" required min="0" step="0.01">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><?php _e('Term', 'educare'); ?> <span class="required">*</span></label>
                    <select name="term" id="fee_term" class="educare-select" required>
                        <option value="First Term">First Term</option>
                        <option value="Second Term">Second Term</option>
                        <option value="Third Term">Third Term</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><?php _e('Year', 'educare'); ?> <span class="required">*</span></label>
                    <select name="year" id="fee_year" class="educare-select" required>
                        <?php
                        $years = educare_get_data('Year');
                        if ($years) {
                            foreach ($years as $year) {
                                echo '<option value="' . esc_attr($year) . '">' . esc_html($year) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><?php _e('Due Date', 'educare'); ?></label>
                <input type="date" name="due_date" id="fee_due_date" class="educare-input">
            </div>
            
            <div class="form-group">
                <label><?php _e('Description', 'educare'); ?></label>
                <textarea name="description" id="fee_description" class="educare-textarea" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_mandatory" id="fee_is_mandatory" value="1" checked>
                    <?php _e('Mandatory Fee', 'educare'); ?>
                </label>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="button button-primary">
                    <i class="dashicons dashicons-saved"></i> <?php _e('Save Fee', 'educare'); ?>
                </button>
                <button type="button" class="button close-modal">
                    <?php _e('Cancel', 'educare'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.educare-fee-management {
    padding: 20px;
}

.educare-tabs .nav-tab-wrapper {
    border-bottom: 1px solid #ccc;
    margin-bottom: 20px;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.educare-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 20px;
}

.educare-card .card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.educare-card .card-header h2 {
    margin: 0;
    font-size: 18px;
}

.educare-card .card-body {
    padding: 20px;
}

.fee-filters, .payment-filters {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.educare-select, .educare-input, .educare-textarea {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.educare-select {
    min-width: 150px;
}

.educare-input {
    min-width: 200px;
}

.form-section {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.form-section:last-child {
    border-bottom: none;
}

.form-section h3 {
    margin-top: 0;
    margin-bottom: 20px;
    font-size: 16px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.required {
    color: #d63638;
}

.switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 16px;
    width: 16px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: #2271b1;
}

input:checked + .slider:before {
    transform: translateX(26px);
}

.educare-modal {
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 30px;
    border: 1px solid #888;
    width: 90%;
    max-width: 700px;
    border-radius: 4px;
    position: relative;
}

.close-modal {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    right: 20px;
    top: 10px;
}

.close-modal:hover {
    color: #000;
}

.form-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Tab navigation
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        var target = $(this).attr('href');
        
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        $('.tab-content').removeClass('active');
        $(target).addClass('active');
    });
    
    // Modal controls
    $('#add-fee-structure-btn').on('click', function() {
        $('#modal-title').text('<?php _e('Add Fee Structure', 'educare'); ?>');
        $('#fee-structure-form')[0].reset();
        $('#fee_id').val('');
        $('#fee-structure-modal').show();
    });
    
    $('.close-modal').on('click', function() {
        $('.educare-modal').hide();
    });
    
    $(window).on('click', function(e) {
        if ($(e.target).hasClass('educare-modal')) {
            $('.educare-modal').hide();
        }
    });
    
    // Load fee structures
    function loadFeeStructures() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_get_fee_structures',
                nonce: '<?php echo wp_create_nonce('educare_fee_ajax'); ?>',
                class: $('#filter-class').val(),
                year: $('#filter-year').val(),
                term: $('#filter-term').val()
            },
            success: function(response) {
                if (response.success) {
                    $('#fee-structure-list').html(response.data.html);
                }
            }
        });
    }
    
    $('#filter-fees-btn').on('click', loadFeeStructures);
    loadFeeStructures();
    
    // Save fee structure
    $('#fee-structure-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: $(this).serialize() + '&action=educare_save_fee_structure',
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    $('#fee-structure-modal').hide();
                    loadFeeStructures();
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    // Load payment records
    function loadPaymentRecords() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_get_payment_records',
                nonce: '<?php echo wp_create_nonce('educare_fee_ajax'); ?>',
                search: $('#search-payment').val(),
                status: $('#filter-payment-status').val(),
                from: $('#filter-payment-from').val(),
                to: $('#filter-payment-to').val()
            },
            success: function(response) {
                if (response.success) {
                    $('#payment-records-list').html(response.data.html);
                }
            }
        });
    }
    
    $('#search-payments-btn').on('click', loadPaymentRecords);
    
    // Save payment settings
    $('#payment-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: $(this).serialize() + '&action=educare_save_payment_settings',
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
});
</script>

