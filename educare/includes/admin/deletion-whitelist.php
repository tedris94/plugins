<?php
/**
 * Educare Deletion Whitelist Management
 * 
 * Admin interface for managing which users and roles can delete records
 * 
 * @package Educare
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add menu item for deletion whitelist management
 */
function educare_add_deletion_whitelist_menu() {
    add_submenu_page(
        'educare-all-students',  // This is the correct parent slug for Educare
        __('Deletion Whitelist', 'educare'),
        __('Deletion Whitelist', 'educare'),
        'manage_options',
        'educare-deletion-whitelist',
        'educare_deletion_whitelist_page'
    );
}
add_action('admin_menu', 'educare_add_deletion_whitelist_menu', 20);

/**
 * Handle form submission for whitelist management
 */
function educare_handle_whitelist_form() {
    if (!isset($_POST['educare_whitelist_nonce']) || !wp_verify_nonce($_POST['educare_whitelist_nonce'], 'educare_whitelist_action')) {
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    // Handle adding user to whitelist
    if (isset($_POST['add_user_to_whitelist']) && !empty($_POST['whitelist_user'])) {
        $user_id = intval($_POST['whitelist_user']);
        $user = get_userdata($user_id);
        
        if ($user) {
            $current_whitelist = get_option('educare_deletion_whitelist_users', array());
            if (!in_array($user_id, $current_whitelist)) {
                $current_whitelist[] = $user_id;
                update_option('educare_deletion_whitelist_users', $current_whitelist);
                add_settings_error('educare_whitelist', 'user_added', 'User "' . $user->display_name . '" added to deletion whitelist.', 'updated');
            } else {
                add_settings_error('educare_whitelist', 'user_exists', 'User "' . $user->display_name . '" is already in the whitelist.', 'error');
            }
        }
    }

    // Handle adding role to whitelist
    if (isset($_POST['add_role_to_whitelist']) && !empty($_POST['whitelist_role'])) {
        $role_name = sanitize_text_field($_POST['whitelist_role']);
        $role = get_role($role_name);
        
        if ($role) {
            $current_whitelist = get_option('educare_deletion_whitelist_roles', array());
            if (!in_array($role_name, $current_whitelist)) {
                $current_whitelist[] = $role_name;
                update_option('educare_deletion_whitelist_roles', $current_whitelist);
                add_settings_error('educare_whitelist', 'role_added', 'Role "' . $role->name . '" added to deletion whitelist.', 'updated');
            } else {
                add_settings_error('educare_whitelist', 'role_exists', 'Role "' . $role->name . '" is already in the whitelist.', 'error');
            }
        }
    }

    // Handle removing user from whitelist
    if (isset($_POST['remove_user_from_whitelist']) && !empty($_POST['remove_user_id'])) {
        $user_id = intval($_POST['remove_user_id']);
        $current_whitelist = get_option('educare_deletion_whitelist_users', array());
        $key = array_search($user_id, $current_whitelist);
        
        if ($key !== false) {
            unset($current_whitelist[$key]);
            update_option('educare_deletion_whitelist_users', array_values($current_whitelist));
            $user = get_userdata($user_id);
            $user_name = $user ? $user->display_name : 'Unknown User';
            add_settings_error('educare_whitelist', 'user_removed', 'User "' . $user_name . '" removed from deletion whitelist.', 'updated');
        }
    }

    // Handle removing role from whitelist
    if (isset($_POST['remove_role_from_whitelist']) && !empty($_POST['remove_role_name'])) {
        $role_name = sanitize_text_field($_POST['remove_role_name']);
        $current_whitelist = get_option('educare_deletion_whitelist_roles', array());
        $key = array_search($role_name, $current_whitelist);
        
        if ($key !== false) {
            unset($current_whitelist[$key]);
            update_option('educare_deletion_whitelist_roles', array_values($current_whitelist));
            add_settings_error('educare_whitelist', 'role_removed', 'Role "' . $role_name . '" removed from deletion whitelist.', 'updated');
        }
    }
}
add_action('admin_init', 'educare_handle_whitelist_form');

/**
 * Display the deletion whitelist management page
 */
function educare_deletion_whitelist_page() {
    ?>
    <div class="wrap">
        <h1><?php _e('Educare Deletion Whitelist Management', 'educare'); ?></h1>
        <p><?php _e('Manage which users and roles are allowed to delete records in the Educare system. Only whitelisted users and roles can delete students, teachers, and marksheets.', 'educare'); ?></p>
        
        <?php settings_errors('educare_whitelist'); ?>
        
        <div style="display: flex; gap: 30px;">
            <!-- Add Users Section -->
            <div style="flex: 1; background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
                <h2><?php _e('Add User to Whitelist', 'educare'); ?></h2>
                <form method="post" action="">
                    <?php wp_nonce_field('educare_whitelist_action', 'educare_whitelist_nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="whitelist_user"><?php _e('Select User', 'educare'); ?></label>
                            </th>
                            <td>
                                <select name="whitelist_user" id="whitelist_user" class="regular-text" required>
                                    <option value=""><?php _e('Select a user...', 'educare'); ?></option>
                                    <?php
                                    $users = get_users(array('orderby' => 'display_name'));
                                    foreach ($users as $user) {
                                        echo '<option value="' . esc_attr($user->ID) . '">' . esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ')</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <?php submit_button(__('Add User to Whitelist', 'educare'), 'primary', 'add_user_to_whitelist'); ?>
                </form>
            </div>
            
            <!-- Add Roles Section -->
            <div style="flex: 1; background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
                <h2><?php _e('Add Role to Whitelist', 'educare'); ?></h2>
                <form method="post" action="">
                    <?php wp_nonce_field('educare_whitelist_action', 'educare_whitelist_nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="whitelist_role"><?php _e('Select Role', 'educare'); ?></label>
                            </th>
                            <td>
                                <select name="whitelist_role" id="whitelist_role" class="regular-text" required>
                                    <option value=""><?php _e('Select a role...', 'educare'); ?></option>
                                    <?php
                                    global $wp_roles;
                                    $roles = $wp_roles->get_names();
                                    foreach ($roles as $role_key => $role_name) {
                                        echo '<option value="' . esc_attr($role_key) . '">' . esc_html($role_name) . '</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <?php submit_button(__('Add Role to Whitelist', 'educare'), 'primary', 'add_role_to_whitelist'); ?>
                </form>
            </div>
        </div>
        
        <div style="margin-top: 30px;">
            <h2><?php _e('Current Whitelist', 'educare'); ?></h2>
            
            <!-- Whitelisted Users -->
            <div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px;">
                <h3><?php _e('Whitelisted Users', 'educare'); ?></h3>
                <?php
                $whitelisted_users = get_option('educare_deletion_whitelist_users', array());
                if (empty($whitelisted_users)) {
                    echo '<p><em>' . __('No users are currently whitelisted for deletion.', 'educare') . '</em></p>';
                } else {
                    echo '<table class="wp-list-table widefat fixed striped">';
                    echo '<thead><tr><th>' . __('User', 'educare') . '</th><th>' . __('Role', 'educare') . '</th><th>' . __('Actions', 'educare') . '</th></tr></thead>';
                    echo '<tbody>';
                    
                    foreach ($whitelisted_users as $user_id) {
                        $user = get_userdata($user_id);
                        if ($user) {
                            $user_roles = implode(', ', $user->roles);
                            echo '<tr>';
                            echo '<td>' . esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ')</td>';
                            echo '<td>' . esc_html($user_roles) . '</td>';
                            echo '<td>';
                            echo '<form method="post" style="display: inline;">';
                            wp_nonce_field('educare_whitelist_action', 'educare_whitelist_nonce');
                            echo '<input type="hidden" name="remove_user_id" value="' . esc_attr($user_id) . '">';
                            echo '<input type="submit" name="remove_user_from_whitelist" value="' . __('Remove', 'educare') . '" class="button button-secondary" onclick="return confirm(\'' . __('Are you sure you want to remove this user from the whitelist?', 'educare') . '\')">';
                            echo '</form>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    }
                    
                    echo '</tbody></table>';
                }
                ?>
            </div>
            
            <!-- Whitelisted Roles -->
            <div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
                <h3><?php _e('Whitelisted Roles', 'educare'); ?></h3>
                <?php
                $whitelisted_roles = get_option('educare_deletion_whitelist_roles', array());
                if (empty($whitelisted_roles)) {
                    echo '<p><em>' . __('No roles are currently whitelisted for deletion.', 'educare') . '</em></p>';
                } else {
                    echo '<table class="wp-list-table widefat fixed striped">';
                    echo '<thead><tr><th>' . __('Role', 'educare') . '</th><th>' . __('Actions', 'educare') . '</th></tr></thead>';
                    echo '<tbody>';
                    
                    global $wp_roles;
                    $all_roles = $wp_roles->get_names();
                    
                    foreach ($whitelisted_roles as $role_name) {
                        $role_display_name = isset($all_roles[$role_name]) ? $all_roles[$role_name] : $role_name;
                        echo '<tr>';
                        echo '<td>' . esc_html($role_display_name) . ' (' . esc_html($role_name) . ')</td>';
                        echo '<td>';
                        echo '<form method="post" style="display: inline;">';
                        wp_nonce_field('educare_whitelist_action', 'educare_whitelist_nonce');
                        echo '<input type="hidden" name="remove_role_name" value="' . esc_attr($role_name) . '">';
                        echo '<input type="submit" name="remove_role_from_whitelist" value="' . __('Remove', 'educare') . '" class="button button-secondary" onclick="return confirm(\'' . __('Are you sure you want to remove this role from the whitelist?', 'educare') . '\')">';
                        echo '</form>';
                        echo '</td>';
                        echo '</tr>';
                    }
                    
                    echo '</tbody></table>';
                }
                ?>
            </div>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px;">
            <h3 style="color: #856404;"><?php _e('Security Notice', 'educare'); ?></h3>
            <p style="color: #856404;">
                <?php _e('Only users and roles added to this whitelist can delete records in the Educare system. This includes deleting students, teachers, and marksheets. Be very careful when adding users or roles to this whitelist.', 'educare'); ?>
            </p>
            <p style="color: #856404;">
                <strong><?php _e('Important:', 'educare'); ?></strong> 
                <?php _e('Even whitelisted users must have the "manage_options" capability (WordPress Administrator) to actually perform deletions on All Results, Mark Sheet, Students, and Teachers.', 'educare'); ?>
            </p>
        </div>
    </div>
    <?php
}

/**
 * Check if current user is whitelisted for deletion
 */
function educare_is_user_whitelisted_for_deletion() {
    $current_user = wp_get_current_user();
    
    // Check if user ID is in whitelist (loose compare: options may store string IDs)
    $whitelisted_users = get_option('educare_deletion_whitelist_users', array());
    if (in_array( (int) $current_user->ID, array_map( 'intval', (array) $whitelisted_users ), true )) {
        return true;
    }
    
    // Check if any of user's roles are in whitelist
    $whitelisted_roles = get_option('educare_deletion_whitelist_roles', array());
    foreach ( (array) $current_user->roles as $role ) {
        if (in_array($role, $whitelisted_roles, true)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Whether the current user may delete Educare records (list pages + forms).
 *
 * Requires whitelist membership AND manage_options, matching the Deletion Whitelist UI.
 *
 * @return bool
 */
function educare_user_can_delete_records() {
    if ( ! educare_is_user_whitelisted_for_deletion() ) {
        return false;
    }

    return current_user_can( 'manage_options' );
}
?> 