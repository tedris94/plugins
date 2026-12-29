<?php
/**
 * Fix Assignment Scope for Class Teachers
 * 
 * This script updates existing class teacher assignments to have 
 * assignment_scope = 'both' so they can access both students and results.
 * 
 * @since 1.4.3
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Only administrators can access this
if (!current_user_can('manage_options')) {
    wp_die(__('You do not have permission to access this page.', 'educare'));
}

global $wpdb;
$table = $wpdb->prefix . 'educare_master_mistress_assignments';

$message = '';
$error = '';

// Check if fix button was clicked
if (isset($_POST['fix_assignment_scope']) && check_admin_referer('fix_assignment_scope_nonce')) {
    
    // Update all active assignments with NULL or empty assignment_scope to 'both'
    $updated = $wpdb->query(
        "UPDATE $table 
         SET assignment_scope = 'both' 
         WHERE status = 'active' 
         AND (assignment_scope IS NULL OR assignment_scope = '')"
    );
    
    if ($updated === false) {
        $error = __('Error updating assignment scopes. Please check the database.', 'educare');
    } elseif ($updated === 0) {
        $message = __('No assignments needed updating. All assignments already have proper scope values.', 'educare');
    } else {
        $message = sprintf(
            __('Successfully updated %d assignment(s) to have scope = "both".', 'educare'),
            $updated
        );
    }
}

// Get current assignment statistics
$total_assignments = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'active'");
$null_scope_count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'active' AND (assignment_scope IS NULL OR assignment_scope = '')");
$both_scope_count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'active' AND assignment_scope = 'both'");
$results_scope_count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'active' AND assignment_scope = 'results'");
$students_scope_count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'active' AND assignment_scope = 'students'");

// Get all active assignments for display
$assignments = $wpdb->get_results(
    "SELECT * FROM $table WHERE status = 'active' ORDER BY user_login, class_name"
);

?>

<div class="wrap">
    <h1><?php _e('Fix Assignment Scope for Class Teachers', 'educare'); ?></h1>
    
    <?php if ($message): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($message); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="notice notice-error is-dismissible">
            <p><?php echo esc_html($error); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="card" style="max-width: none;">
        <h2><?php _e('Assignment Scope Statistics', 'educare'); ?></h2>
        <table class="widefat fixed" style="margin-bottom: 20px;">
            <thead>
                <tr>
                    <th><?php _e('Scope Type', 'educare'); ?></th>
                    <th><?php _e('Count', 'educare'); ?></th>
                    <th><?php _e('Description', 'educare'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?php _e('Total Active Assignments', 'educare'); ?></strong></td>
                    <td><strong><?php echo esc_html($total_assignments); ?></strong></td>
                    <td><?php _e('All active class teacher assignments', 'educare'); ?></td>
                </tr>
                <tr<?php if ($null_scope_count > 0) echo ' style="background-color: #fff3cd;"'; ?>>
                    <td><?php _e('NULL or Empty Scope', 'educare'); ?></td>
                    <td><?php echo esc_html($null_scope_count); ?></td>
                    <td>
                        <?php if ($null_scope_count > 0): ?>
                            <span style="color: #856404;">⚠️ <?php _e('These assignments need to be fixed!', 'educare'); ?></span>
                        <?php else: ?>
                            ✅ <?php _e('No assignments with NULL scope', 'educare'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?php _e('Scope = "both"', 'educare'); ?></td>
                    <td><?php echo esc_html($both_scope_count); ?></td>
                    <td>✅ <?php _e('Can access both students and results', 'educare'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Scope = "results"', 'educare'); ?></td>
                    <td><?php echo esc_html($results_scope_count); ?></td>
                    <td><?php _e('Can only access results', 'educare'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Scope = "students"', 'educare'); ?></td>
                    <td><?php echo esc_html($students_scope_count); ?></td>
                    <td><?php _e('Can only access students', 'educare'); ?></td>
                </tr>
            </tbody>
        </table>
        
        <?php if ($null_scope_count > 0): ?>
            <form method="post" onsubmit="return confirm('<?php echo esc_js(__('Are you sure you want to update all assignments with NULL scope to \'both\'? This will allow class teachers to access both students and results for their assigned classes.', 'educare')); ?>');">
                <?php wp_nonce_field('fix_assignment_scope_nonce'); ?>
                <button type="submit" name="fix_assignment_scope" class="button button-primary button-large">
                    <span class="dashicons dashicons-admin-tools" style="margin-top: 3px;"></span>
                    <?php _e('Fix All Assignment Scopes', 'educare'); ?>
                </button>
                <p class="description">
                    <?php _e('This will update all active assignments with NULL or empty assignment_scope to "both", allowing class teachers to access both students and results.', 'educare'); ?>
                </p>
            </form>
        <?php else: ?>
            <div class="notice notice-success inline">
                <p>✅ <?php _e('All assignments have proper scope values. No fix needed!', 'educare'); ?></p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="card" style="max-width: none; margin-top: 20px;">
        <h2><?php _e('Current Active Assignments', 'educare'); ?></h2>
        <?php if (empty($assignments)): ?>
            <p><?php _e('No active assignments found.', 'educare'); ?></p>
        <?php else: ?>
            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'educare'); ?></th>
                        <th><?php _e('User Login', 'educare'); ?></th>
                        <th><?php _e('User ID', 'educare'); ?></th>
                        <th><?php _e('Class Name', 'educare'); ?></th>
                        <th><?php _e('Assignment Scope', 'educare'); ?></th>
                        <th><?php _e('Assigned Date', 'educare'); ?></th>
                        <th><?php _e('Status', 'educare'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr<?php if (empty($assignment->assignment_scope)) echo ' style="background-color: #fff3cd;"'; ?>>
                            <td><?php echo esc_html($assignment->id); ?></td>
                            <td><?php echo esc_html($assignment->user_login); ?></td>
                            <td><?php echo esc_html($assignment->user_id); ?></td>
                            <td><strong><?php echo esc_html($assignment->class_name); ?></strong></td>
                            <td>
                                <?php if (empty($assignment->assignment_scope)): ?>
                                    <span style="color: #856404;">⚠️ NULL</span>
                                <?php else: ?>
                                    <?php echo esc_html($assignment->assignment_scope); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($assignment->assigned_date); ?></td>
                            <td><?php echo esc_html($assignment->status); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <div class="card" style="max-width: none; margin-top: 20px;">
        <h2><?php _e('About Assignment Scopes', 'educare'); ?></h2>
        <p><?php _e('Assignment scopes control what data class teachers can access:', 'educare'); ?></p>
        <ul style="list-style-type: disc; margin-left: 20px;">
            <li><strong>both</strong>: <?php _e('Class teacher can access both students and results for the assigned class (recommended for most cases)', 'educare'); ?></li>
            <li><strong>students</strong>: <?php _e('Class teacher can only access student data for the assigned class', 'educare'); ?></li>
            <li><strong>results</strong>: <?php _e('Class teacher can only access results for the assigned class', 'educare'); ?></li>
            <li><strong>NULL</strong>: <?php _e('Legacy assignments without a scope value (may cause filtering issues)', 'educare'); ?></li>
        </ul>
        <p>
            <?php _e('If class teachers are seeing 0 records when filtering results by year or other criteria, it\'s likely because their assignments have NULL scope values. Use the "Fix All Assignment Scopes" button above to resolve this.', 'educare'); ?>
        </p>
    </div>
</div>

<style>
.card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
}
.card h2 {
    margin-top: 0;
    border-bottom: 1px solid #ccd0d4;
    padding-bottom: 10px;
}
</style>
