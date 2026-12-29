<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * ### Student Management - Move Students Between Terms
 * 
 * Allows super admin and assigned users to move students individually or in bulk 
 * from one term to another (Exam + Year combination).
 * 
 * @since 1.4.2
 * @last-update 1.4.2
 */

// Check user capability - allow administrators and users with student management capabilities
if (!current_user_can('administrator') && 
    !current_user_can('manage_options') && 
    !current_user_can('access_educare_all_students') && 
    !current_user_can('manage_educare_student_terms') &&
    !current_user_can('manage_educare_exams')) {
    wp_die(__('You do not have sufficient permissions to access this page.'));
}

// Process form submissions
if (isset($_POST['move_students'])) {
    if (function_exists('educare_process_student_term_movement')) {
        educare_process_student_term_movement();
    }
}

// Provide safe fallbacks to avoid fatal errors if helper functions are missing
if (!function_exists('educare_student_management_interface')) {
    /**
     * Temporary fallback UI for Student Management
     * Prevents fatal errors on PHP 8+ if the expected function is not present.
     */
    function educare_student_management_interface() {
        // Basic, non-destructive placeholder UI
        wp_nonce_field('educare_move_students');
        echo '<div class="notice notice-warning"><p>' . esc_html__('Student Management tools are temporarily limited on this site. Please contact the site administrator to enable full functionality.', 'educare') . '</p></div>';
        echo '<p>' . esc_html__('No destructive actions will be performed from this placeholder interface.', 'educare') . '</p>';
        echo '<form method="post"><p><button type="submit" name="move_students" class="button" disabled>' . esc_html__('Run Movement (Disabled)', 'educare') . '</button></p></form>';
    }
}

if (!function_exists('educare_process_student_term_movement')) {
    /**
     * Temporary no-op processor to avoid fatal errors when submitting the form
     */
    function educare_process_student_term_movement() {
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'educare_move_students')) {
            return;
        }
        add_action('admin_notices', function () {
            echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__('Student movement processing is currently disabled. No changes were made.', 'educare') . '</p></div>';
        });
    }
}
?>

<div class="wrap">
    <h1><?php _e('Student Management', 'educare'); ?></h1>
    <p><?php _e('Move students individually or in bulk from one term to another. Terms are represented by Exam (term type) and Year (session).', 'educare'); ?></p>
    
    <?php 
    if (function_exists('educare_student_management_interface')) {
        educare_student_management_interface();
    }
    ?>
</div> 