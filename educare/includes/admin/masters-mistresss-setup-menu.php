<?php
/**
 * Masters/Mistresss Setup Admin Menu Integration
 * 
 * Adds a menu item to WordPress admin for easy access to masters/mistresss role setup
 * 
 * @package Educare
 * @since 1.4.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add masters/mistresss setup menu to WordPress admin
 */
function educare_add_masters_mistresss_setup_menu() {
    // ONLY show to super admins (manage_options capability)
    if (!current_user_can('manage_options')) {
        return;
    }
    
    add_submenu_page(
        'educare-all-students', // Parent slug (Educare main menu)
       'Masters/Mistresss Setup', // Page title
        'Masters/Mistresss Setup', // Menu title
        'manage_options', // Capability required - super admin only
        'educare-masters-mistresss-setup', // Menu slug
        'educare_masters_mistresss_setup_page' // Callback function
    );
}

// Hook the menu function with priority 20 to come after other Educare menus
add_action('admin_menu', 'educare_add_masters_mistresss_setup_menu', 20);

// Disabled: no admin notices for Master/Mistress
// add_action('admin_notices', 'educare_masters_mistresss_menu_debug_notice');

function educare_masters_mistresss_menu_debug_notice() {
    // Only show on Educare admin pages
    if (!isset($_GET['page']) || strpos($_GET['page'], 'educare') === false) {
        return;
    }
    
    // Only show to administrators
    if (!current_user_can('manage_options')) {
        return;
    }
    
    // Master/Mistress role removed; hide related debug
    
    // Check if user has Master/Mistress capabilities
    $current_user = wp_get_current_user();
    $has_caps = educare_can_access_master_mistress_fields();
    
    echo '<div class="notice notice-info is-dismissible">';
    echo '<p><strong>Educare Debug:</strong> Current user: ' . esc_html($current_user->user_login) . '</p>';
    echo '<p>Has Master/Mistress capabilities: ' . ($has_caps ? 'Yes' : 'No') . '</p>';
    echo '<p>Can manage options: ' . (current_user_can('manage_options') ? 'Yes' : 'No') . '</p>';
    echo '</div>';
}

/**
 * Enqueue scripts and styles for masters/mistresss setup page
 */
function educare_enqueue_masters_mistresss_setup_scripts($hook) {
    // Check if we're on the masters/mistresss setup page
    if (strpos($hook, 'educare-masters-mistresss-setup') !== false) {
        // Enqueue jQuery and jQuery UI Sortable
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');
        
        // Enqueue Select2 for searchable dropdowns
        wp_enqueue_style('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css');
        wp_enqueue_script('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js', array('jquery'), null, true);
    }
}
// Enqueue scripts for Master/Mistress setup
add_action('admin_enqueue_scripts', 'educare_enqueue_masters_mistresss_setup_scripts');

/**
 * Masters/Mistresss setup page callback
 */
function educare_masters_mistresss_setup_page() {
    // Security check - super admin only
    if (!current_user_can('manage_options')) {
        wp_die(
            '<h1>Access Restricted</h1>' .
            '<p><strong>You do not have permission to access this page.</strong></p>' .
            '<p>This feature is restricted to super administrators only.</p>' .
            '<p><a href="' . admin_url() . '">← Back to Dashboard</a></p>',
            'Access Restricted',
            array('response' => 403, 'back_link' => true)
        );
    }
    
    ?>
    <div class="wrap">
        <h1>👨‍🏫👩‍🏫 Educare Masters/Mistresss Setup</h1>
        <p>This tool helps you set up master/mistress roles and assign master/mistress signature capabilities.</p>

        <?php
        // Handle form submissions (non-AJAX fallback)
        if ($_POST) {
            // Handle role creation
            if (isset($_POST['create_role'])) {
                $result = educare_create_master_mistress_role_if_not_exists();
                if ($result) {
                    echo '<div class="notice notice-success"><p>✅ Master/Mistress role created successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to create Master/Mistress role.</p></div>';
                }
            }
            
            // Handle capability grant
            if (isset($_POST['grant_capabilities']) && !empty($_POST['username'])) {
                $username = sanitize_text_field($_POST['username']);
                $result = educare_grant_master_mistress_capabilities($username);
                if ($result) {
                    echo '<div class="notice notice-success"><p>✅ Master/Mistress capabilities granted to ' . esc_html($username) . ' successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to grant capabilities to ' . esc_html($username) . '.</p></div>';
                }
            }
            
            // Handle bulk role assignment
            if (isset($_POST['bulk_set_role']) && !empty($_POST['current_role_select']) && !empty($_POST['target_role_select'])) {
                $current_role = sanitize_text_field($_POST['current_role_select']);
                $target_role = sanitize_text_field($_POST['target_role_select']);
                
                // Get all users with the current role
                $users_to_update = get_users(array('role' => $current_role));
                
                if (!empty($users_to_update)) {
                    $success_count = 0;
                    $failed_count = 0;
                    
                    foreach ($users_to_update as $user) {
                        try {
                            $user->set_role($target_role);
                            $success_count++;
                        } catch (Exception $e) {
                            $failed_count++;
                        }
                    }
                    
                    if ($success_count > 0) {
                        echo '<div class="notice notice-success"><p>✅ Successfully updated ' . $success_count . ' users from role "' . esc_html($current_role) . '" to "' . esc_html($target_role) . '"</p></div>';
                    }
                    
                    if ($failed_count > 0) {
                        echo '<div class="notice notice-warning"><p>⚠️ Failed to update ' . $failed_count . ' users</p></div>';
                    }
                } else {
                    echo '<div class="notice notice-info"><p>ℹ️ No users found with the selected role "' . esc_html($current_role) . '"</p></div>';
                }
            }
            
            // Handle individual role assignment
            if (isset($_POST['set_role']) && !empty($_POST['username_role'])) {
                $username = sanitize_text_field($_POST['username_role']);
                $user = get_user_by('login', $username);
                if ($user) {
                    $user->set_role('educare_master_mistress');
                    echo '<div class="notice notice-success"><p>✅ Role set to Master/Mistress for ' . esc_html($username) . ' successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to set role for ' . esc_html($username) . '.</p></div>';
                }
            }
            
            // Handle capability revoke
            if (isset($_POST['revoke_capabilities']) && !empty($_POST['username_revoke'])) {
                $username = sanitize_text_field($_POST['username_revoke']);
                $result = educare_revoke_master_mistress_capabilities($username);
                if ($result) {
                    echo '<div class="notice notice-success"><p>✅ Master/Mistress capabilities revoked from ' . esc_html($username) . ' successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to revoke capabilities from ' . esc_html($username) . '.</p></div>';
                }
            }
            
            // Handle role removal
            if (isset($_POST['remove_role']) && !empty($_POST['username_remove_role'])) {
                $username = sanitize_text_field($_POST['username_remove_role']);
                $user = get_user_by('login', $username);
                if ($user) {
                    $user->set_role('subscriber'); // Set to basic subscriber role
                    echo '<div class="notice notice-success"><p>✅ Master/Mistress role removed from ' . esc_html($username) . ' successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to remove role from ' . esc_html($username) . '.</p></div>';
                }
            }
            
            // Handle global remarks setup
            if (isset($_POST['save_global_remarks'])) {
                if (wp_verify_nonce($_POST['global_remarks_nonce'], 'educare_global_master_mistress_remarks')) {
                    $custom_comments = array();
                    
                    // Process dynamic range inputs
                    if (isset($_POST['custom_ranges']) && is_array($_POST['custom_ranges'])) {
                        foreach ($_POST['custom_ranges'] as $range_data) {
                            if (isset($range_data['range_min']) && isset($range_data['range_max']) && isset($range_data['comment'])) {
                                $min = intval($range_data['range_min']);
                                $max = intval($range_data['range_max']);
                                $comment = sanitize_text_field($range_data['comment']);
                                
                                // Validate range
                                if ($min >= 0 && $max <= 100 && $min <= $max && !empty($comment)) {
                                    $range = $min . '-' . $max;
                                    $custom_comments[$range] = $comment;
                                }
                            }
                        }
                    }
                    
                    $global_remarks = array(
                        'enabled' => isset($_POST['enable_global_remarks']) ? 'yes' : 'no',
                        'master_mistress_name' => sanitize_text_field($_POST['master_mistress_name'] ?? ''),
                        'master_mistress_signature' => sanitize_text_field($_POST['master_mistress_signature'] ?? ''),
                        'use_grading_comments' => isset($_POST['use_grading_comments']) ? 'yes' : 'no',
                        'custom_comments' => $custom_comments
                    );
                    
                    update_option('educare_global_master_mistress_remarks', $global_remarks);
                    echo '<div class="notice notice-success"><p>✅ Global Master/Mistress remarks settings saved successfully!</p></div>';
                }
            }
            
            // Handle apply to existing results
            if (isset($_POST['apply_to_existing'])) {
                if (wp_verify_nonce($_POST['apply_existing_nonce'], 'educare_apply_existing_master_mistress')) {
                    $selected_year = isset($_POST['filter_year']) ? sanitize_text_field($_POST['filter_year']) : '';
                    $selected_exam = isset($_POST['filter_exam']) ? sanitize_text_field($_POST['filter_exam']) : '';
                    $selected_class = isset($_POST['filter_class']) ? sanitize_text_field($_POST['filter_class']) : '';
                    
                    $result = educare_apply_global_master_mistress_remarks_to_existing_results($selected_year, $selected_exam, $selected_class);
                    
                    if ($result['success']) {
                        echo '<div class="notice notice-success"><p>✅ ' . esc_html($result['message']) . '</p>';
                        echo '<p><strong>Updated:</strong> ' . esc_html($result['updated']) . ' results</p>';
                        if ($result['errors'] > 0) {
                            echo '<p><strong>Errors:</strong> ' . esc_html($result['errors']) . ' results</p>';
                        }
                        echo '</div>';
                    } else {
                        echo '<div class="notice notice-error"><p>❌ ' . esc_html($result['message']) . '</p></div>';
                    }
                }
            }
            
            // Handle class assignment
            if (isset($_POST['assign_class']) && !empty($_POST['assign_user_class']) && !empty($_POST['assign_class_name'])) {
                $user_id = intval($_POST['assign_user_class']);
                $class_name = sanitize_text_field($_POST['assign_class_name']);
                $assignment_scope = isset($_POST['assignment_scope']) ? sanitize_text_field($_POST['assignment_scope']) : 'both';
                
                $result = educare_assign_master_mistress_to_class($user_id, $class_name, $assignment_scope);
                
                if ($result) {
                    $user = get_user_by('id', $user_id);
                    echo '<div class="notice notice-success"><p>✅ Successfully assigned ' . esc_html($user->display_name) . ' to class ' . esc_html($class_name) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to assign Master/Mistress to class.</p></div>';
                }
            }
            
            // Handle class removal
            if (isset($_POST['remove_user_class']) && !empty($_POST['remove_class_name'])) {
                $user_id = intval($_POST['remove_user_class']);
                $class_name = sanitize_text_field($_POST['remove_class_name']);
                $assignment_scope = isset($_POST['remove_assignment_scope']) ? sanitize_text_field($_POST['remove_assignment_scope']) : 'both';
                
                $result = educare_remove_master_mistress_from_class($user_id, $class_name, $assignment_scope);
                
                if ($result) {
                    $user = get_user_by('id', $user_id);
                    echo '<div class="notice notice-success"><p>✅ Successfully removed ' . esc_html($user->display_name) . ' from class ' . esc_html($class_name) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to remove Master/Mistress from class.</p></div>';
                }
            }
        }
        ?>

        <div class="notice notice-info">
            <h3>📋 Master/Mistress Signature Capabilities</h3>
            <p>The following capabilities are available for master/mistress users:</p>
            <ul>
                <li><strong>manage_educare_master_mistress_signatures</strong> - Can manage master/mistress signatures</li>
                <li><strong>access_educare_master_mistress_signatures</strong> - Can access master/mistress signature features</li>
                <li><strong>manage_educare_master_mistress_fields</strong> - Can manage master/mistress fields</li>
                <li><strong>edit_educare_master_mistress_remarks</strong> - Can edit master/mistress remarks</li>
            </ul>
            
            <h4>🔒 Enhanced Class-Based Access Control</h4>
            <p><strong>Comprehensive Security Feature:</strong> Master/Mistress users now have complete access control for ALL data operations.</p>
            <ul>
                <li>✅ <strong>Assigned Classes:</strong> Full access to view, edit, and manage all student data</li>
                <li>❌ <strong>Unassigned Classes:</strong> Completely hidden from view and cannot be accessed</li>
                <li>🔒 <strong>Complete Data Protection:</strong> Marks, remarks, signatures, and all fields are restricted</li>
                <li>👑 <strong>Administrators:</strong> Can access all classes regardless of assignment</li>
            </ul>
            <p><em>This provides comprehensive security by preventing Master/Mistress users from seeing or editing ANY data for classes they're not assigned to.</em></p>
        </div>

        <?php
        // Only show Role Management and Current Users sections to super admins
        if (current_user_can('manage_options')) {
        ?>
        <div class="card">
            <h2>🔧 Role Management</h2>
            
            <form method="post" style="margin-bottom: 20px;">
                <h3>Create Master/Mistress Role</h3>
                <p>Create the Master/Mistress role with appropriate capabilities:</p>
                <input type="submit" name="create_role" class="button button-primary" value="Create Master/Mistress Role">
            </form>

            <form method="post" style="margin-bottom: 20px;">
                <h3>Grant Master/Mistress Capabilities</h3>
                <p>Grant Master/Mistress capabilities to a user:</p>
                <select name="username" required style="width: 300px;">
                    <option value="">Select a user...</option>
                    <?php
                    $users = get_users(array('orderby' => 'display_name'));
                    foreach ($users as $user) {
                        $selected = (isset($_POST['username']) && $_POST['username'] === $user->user_login) ? 'selected' : '';
                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>' . 
                             esc_html($user->display_name . ' (' . $user->user_login . ')') . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" name="grant_capabilities" class="button button-secondary" value="Grant Capabilities">
            </form>

            <form method="post" style="margin-bottom: 20px;">
                <h3>Bulk Role Assignment</h3>
                <p>Assign the Master/Mistress role to multiple users at once by selecting their current role:</p>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="current_role_select">Select Current Role:</label>
                        </th>
                        <td>
                            <select name="current_role_select" id="current_role_select" style="width: 300px;">
                                <option value="">Select a role to convert...</option>
                                <?php
                                $wp_roles = wp_roles();
                                $role_names = $wp_roles->get_names();
                                
                                // Filter out the Master/Mistress role itself and administrator
                                foreach ($role_names as $role_key => $role_name) {
                                    if ($role_key !== 'educare_master_mistress' && $role_key !== 'administrator') {
                                        $user_count = count(get_users(array('role' => $role_key)));
                                        echo '<option value="' . esc_attr($role_key) . '">' . 
                                             esc_html($role_name . ' (' . $user_count . ' users)') . '</option>';
                                    }
                                }
                                ?>
                            </select>
                            <p class="description">Select a role to convert all users with that role to Master/Mistress</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="target_role_select">Target Role:</label>
                        </th>
                        <td>
                            <select name="target_role_select" id="target_role_select" style="width: 300px;">
                                <option value="educare_master_mistress">Master/Mistress</option>
                                <option value="subscriber">Subscriber</option>
                                <option value="contributor">Contributor</option>
                                <option value="author">Author</option>
                                <option value="editor">Editor</option>
                            </select>
                            <p class="description">Select the role you want to assign to the selected users</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="bulk_set_role" class="button button-primary" value="Bulk Assign Role">
                </p>
            </form>

            <hr style="margin: 20px 0;">

            <form method="post" style="margin-bottom: 20px;">
                <h3>Individual User Role Assignment</h3>
                <p>Set a specific user's role to Master/Mistress:</p>
                <select name="username_role" required style="width: 300px;">
                    <option value="">Select a user...</option>
                    <?php
                    foreach ($users as $user) {
                        $selected = (isset($_POST['username_role']) && $_POST['username_role'] === $user->user_login) ? 'selected' : '';
                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>' . 
                             esc_html($user->display_name . ' (' . $user->user_login . ') - Current Role: ' . implode(', ', $user->roles)) . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" name="set_role" class="button button-secondary" value="Set Role">
            </form>

            <form method="post" style="margin-bottom: 20px;">
                <h3>Revoke Master/Mistress Capabilities</h3>
                <p>Revoke Master/Mistress capabilities from a user:</p>
                <select name="username_revoke" required style="width: 300px;">
                    <option value="">Select a user...</option>
                    <?php
                    foreach ($users as $user) {
                        $selected = (isset($_POST['username_revoke']) && $_POST['username_revoke'] === $user->user_login) ? 'selected' : '';
                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>' . 
                             esc_html($user->display_name . ' (' . $user->user_login . ')') . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" name="revoke_capabilities" class="button button-secondary" value="Revoke Capabilities">
            </form>

            <form method="post" style="margin-bottom: 20px;">
                <h3>Remove Master/Mistress Role</h3>
                <p>Remove Master/Mistress role from a user:</p>
                <select name="username_remove_role" required style="width: 300px;">
                    <option value="">Select a user...</option>
                    <?php
                    foreach ($users as $user) {
                        $selected = (isset($_POST['username_remove_role']) && $_POST['username_remove_role'] === $user->user_login) ? 'selected' : '';
                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>' . 
                             esc_html($user->display_name . ' (' . $user->user_login . ') - Current Role: ' . implode(', ', $user->roles)) . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" name="remove_role" class="button button-secondary" value="Remove Role">
            </form>
        </div>

        <div class="card">
            <h2>📊 Current Role Distribution</h2>
            <p>Overview of users by their current roles:</p>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>User Count</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $wp_roles = wp_roles();
                    $role_names = $wp_roles->get_names();
                    
                    foreach ($role_names as $role_key => $role_name) {
                        $user_count = count(get_users(array('role' => $role_key)));
                        if ($user_count > 0) {
                            echo '<tr>';
                            echo '<td><strong>' . esc_html($role_name) . '</strong></td>';
                            echo '<td>' . esc_html($user_count) . ' users</td>';
                            echo '<td>';
                            if ($role_key !== 'educare_master_mistress' && $role_key !== 'administrator') {
                                echo '<button type="button" class="button button-small" onclick="quickConvertRole(\'' . esc_js($role_key) . '\', \'educare_master_mistress\')">Convert to Master/Mistress</button>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>👥 Current Users and Roles <span class="toggle-icon" onclick="toggleSection('current-users-section')" style="cursor: pointer; float: right; font-size: 16px;">▼</span></h2>
            <div id="current-users-section">
                <p>View existing users and their current roles:</p>
                
                <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Current Roles</th>
                        <th>Master/Mistress Capabilities</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $users = get_users(array('orderby' => 'display_name'));
                    foreach ($users as $user) {
                        // Check if user has any master/mistress capabilities
                        $has_master_mistress_caps = false;
                        $capabilities_status = $has_master_mistress_caps ? 
                            '<span style="color: green;">✓ Has capabilities</span>' : 
                            '<span style="color: red;">✗ No capabilities</span>';
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html($user->display_name); ?></strong></td>
                            <td><?php echo esc_html($user->user_login); ?></td>
                            <td><?php echo esc_html($user->user_email); ?></td>
                            <td><?php echo esc_html(implode(', ', $user->roles)); ?></td>
                            <td><?php echo $capabilities_status; ?></td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php
        } else {
            // Show a notice for non-super admins
            echo '<div class="notice notice-info"><p><strong>ℹ️ Information:</strong> Role management and user administration features are only available to super administrators.</p></div>';
        }
        ?>

        <?php
        // Get current global remarks settings
        $global_remarks = get_option('educare_global_master_mistress_remarks', array(
            'enabled' => 'no',
            'master_mistress_name' => '',
            'master_mistress_signature' => '',
            'use_grading_comments' => 'yes',
            'custom_comments' => array(
                '0-49' => 'Need Improvement, try harder next time',
                '50-59' => 'A fair result, put more effort',
                '60-69' => 'A good result, put more effort next term',
                '70-79' => 'A good performance, you can do better',
                '80-89' => 'A wonderful performance, keep it up',
                '90-100' => 'An Excellent performance, Keep it up!'
            )
        ));
        
        // Ensure $global_remarks is an array
        if (!is_array($global_remarks)) {
            $global_remarks = array(
                'enabled' => 'no',
                'master_mistress_name' => '',
                'master_mistress_signature' => '',
                'use_grading_comments' => 'yes',
                'custom_comments' => array(
                    '0-49' => 'Need Improvement, try harder next time',
                    '50-59' => 'A fair result, put more effort',
                    '60-69' => 'A good result, put more effort next term',
                    '70-79' => 'A good performance, you can do better',
                    '80-89' => 'A wonderful performance, keep it up',
                    '90-100' => 'An Excellent performance, Keep it up!'
                )
            );
        }
        
        // Ensure custom_comments is an array
        if (!isset($global_remarks['custom_comments']) || !is_array($global_remarks['custom_comments'])) {
            $global_remarks['custom_comments'] = array(
                '0-49' => 'Need Improvement, try harder next time',
                '50-59' => 'A fair result, put more effort',
                '60-69' => 'A good result, put more effort next term',
                '70-79' => 'A good performance, you can do better',
                '80-89' => 'A wonderful performance, keep it up',
                '90-100' => 'An Excellent performance, Keep it up!'
            );
                }
        ?>

        <?php
        // Only show Class Assignment section to super admins
        if (current_user_can('manage_options')) {
        ?>
        <div class="card">
            <h2>🏫 Master/Mistress Class Assignment</h2>
            <p>Assign Masters/Mistresses to specific classes. Use separate assignments for Students page vs Results page.</p>

            <form method="post" id="assign-class-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="assign_user_class">Select Master/Mistress:</label>
                        </th>
                        <td>
                            <select name="assign_user_class" id="assign_user_class" class="regular-text" required>
                                <?php
                                $users = get_users(array('orderby' => 'display_name'));
                                echo '<option value="">Select Master/Mistress</option>';
                                if (!empty($users)) {
                                    foreach ($users as $user) {
                                        echo '<option value="' . esc_attr($user->ID) . '">' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</option>';
                                    }
                                } else {
                                    echo '<option value="" disabled>No users found</option>';
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="assign_class_name">Select Class:</label>
                        </th>
                        <td>
                            <select name="assign_class_name" id="assign_class_name" class="regular-text" required>
                                <?php
                                $classes = educare_get_all_classes();
                                echo '<option value="">Select Class</option>';
                                if (!empty($classes)) {
                                    foreach ($classes as $class) {
                                        echo '<option value="' . esc_attr($class) . '">' . esc_html($class) . '</option>';
                                    }
                                } else {
                                    echo '<option value="" disabled>No classes found in database</option>';
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="assignment_scope">Assignment For:</label>
                        </th>
                        <td>
                            <select name="assignment_scope" id="assignment_scope" class="regular-text" required>
                                <option value="students">All Students page</option>
                                <option value="results">All Results page</option>
                                <option value="both">Both</option>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="hidden" name="assign_class" value="1">
                    <input type="hidden" name="assign_mm_nonce" value="<?php echo esc_attr( wp_create_nonce('educare_assign_mm') ); ?>">
                    <button type="submit" class="button-primary">Assign Master/Mistress to Class</button>
                </p>
            </form>

            <h3>Current Class Assignments</h3>
            <table class="wp-list-table widefat fixed striped" id="assignments-table">
                <thead>
                    <tr>
                        <th>Master/Mistress</th>
                        <th>Assigned Classes</th>
                        <th>Scope</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="assignments-rows">
                    <?php
                    global $wpdb;
                    // Gather users who have any class assignments (regardless of role) and include administrators
                    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
                    $assigned_user_ids = $wpdb->get_col("SELECT DISTINCT user_id FROM $table WHERE status = 'active'");
                    $admins = get_users(array('role' => 'administrator', 'fields' => array('ID')));
                    $admin_ids = array_map(function($u){ return $u->ID; }, $admins);
                    $all_ids = array_unique(array_merge($assigned_user_ids ? $assigned_user_ids : array(), $admin_ids));
                    $users = array();
                    if (!empty($all_ids)) {
                        foreach ($all_ids as $uid) {
                            $u = get_user_by('id', $uid);
                            if ($u) { $users[] = $u; }
                        }
                    }

                    if (empty($users)) {
                        echo '<tr><td colspan="4">No class assignments found yet.</td></tr>';
                    } else {
                        foreach ($users as $user) {
                            // Fetch all scopes by running separate queries
                            $assigned_students = educare_get_master_mistress_classes($user->ID, 'students');
                            $assigned_results = educare_get_master_mistress_classes($user->ID, 'results');
                            $assigned_both = educare_get_master_mistress_classes($user->ID, 'both');
                            $rows = array();
                            if (!empty($assigned_students)) { $rows[] = array('scope' => 'students', 'classes' => $assigned_students); }
                            if (!empty($assigned_results)) { $rows[] = array('scope' => 'results', 'classes' => $assigned_results); }
                            if (!empty($assigned_both)) { $rows[] = array('scope' => 'both', 'classes' => $assigned_both); }
                            if (!empty($rows)) {
                                foreach ($rows as $row) {
                                    echo '<tr>';
                                    echo '<td>' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</td>';
                                    echo '<td>' . esc_html(implode(', ', $row['classes'])) . '</td>';
                                    echo '<td>' . esc_html(ucfirst($row['scope'])) . '</td>';
                                    echo '<td>';
                                    foreach ($row['classes'] as $class) {
                                        echo '<button type="button" class="button button-small remove-assignment" data-user="' . esc_attr($user->ID) . '" data-class="' . esc_attr($class) . '" data-scope="' . esc_attr($row['scope']) . '" data-nonce="' . esc_attr( wp_create_nonce('educare_remove_mm') ) . '">Remove</button> ';
                                    }
                                    echo '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td>' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</td><td colspan="3">No classes assigned</td></tr>';
                            }
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <?php
        } else {
            // Show a notice for non-super admins about class assignment
            echo '<div class="notice notice-info"><p><strong>ℹ️ Information:</strong> Class assignment features are only available to super administrators.</p></div>';
        }
        ?>

        <div class="card" style="max-width: 800px; margin: 20px 0;">
            <h2>🌍 Global Master/Mistress Remarks Setup</h2>
            <p>Configure automatic master/mistress remarks that will be applied to all published results for classes where Masters/Mistresses are assigned. This eliminates the need to add individual remarks for each student.</p>

            <form method="post">
                <?php wp_nonce_field('educare_global_master_mistress_remarks', 'global_remarks_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="enable_global_remarks">Enable Global Remarks:</label>
                        </th>
                        <td>
                            <input type="checkbox" id="enable_global_remarks" name="enable_global_remarks" 
                                   value="1" <?php checked($global_remarks['enabled'], 'yes'); ?>>
                            <label for="enable_global_remarks">Enable automatic master/mistress remarks for all results</label>
                            <p class="description">When enabled, these remarks will automatically apply to all published results for assigned classes.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="master_mistress_name">Master/Mistress Name:</label>
                        </th>
                        <td>
                            <input type="text" id="master_mistress_name" name="master_mistress_name" class="regular-text" 
                                   value="<?php echo esc_attr($global_remarks['master_mistress_name']); ?>" 
                                   placeholder="Enter Master/Mistress's full name">
                            <p class="description">This name will appear on all result cards.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="master_mistress_signature">Master/Mistress Signature:</label>
                        </th>
                        <td>
                            <div class="signature-upload-section">
                                <div class="signature-preview">
                                    <?php
                                    if (!empty($global_remarks['master_mistress_signature'])) {
                                        echo '<img src="' . esc_url($global_remarks['master_mistress_signature']) . '" alt="Master/Mistress Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">';
                                    }
                                    ?>
                                </div>
                                <input type="hidden" id="master_mistress_signature" name="master_mistress_signature" 
                                       value="<?php echo esc_attr($global_remarks['master_mistress_signature']); ?>">
                                <input type="file" id="master_mistress_signature_file" name="master_mistress_signature_file" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif" style="display: none;">
                                <button type="button" class="button" onclick="document.getElementById('master_mistress_signature_file').click();">Upload Signature</button>
                                <button type="button" class="button" onclick="educareRemoveMasterMistressSignature('master_mistress_signature')">Remove</button>
                            </div>
                            <p class="description">Upload the master/mistress's digital signature for all result cards.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="use_grading_comments">Use Grading-Based Comments:</label>
                        </th>
                        <td>
                            <input type="checkbox" id="use_grading_comments" name="use_grading_comments" 
                                   value="1" <?php checked($global_remarks['use_grading_comments'], 'yes'); ?>>
                            <label for="use_grading_comments">Automatically generate comments based on student performance</label>
                            <p class="description">Comments will be generated using the grading system rules from Educare Settings.</p>
                        </td>
                    </tr>
                </table>
                
                <h4>📝 Custom Comments by Grade Range</h4>
                <p>Define custom comments for different performance ranges. These will be used when grading-based comments are enabled.</p>
                <p><strong>Instructions:</strong> Drag rows to reorder, edit ranges and comments, delete ranges, or add new ones.</p>
                
                <div id="custom-ranges-container" style="margin: 20px 0;">
                    <table class="wp-list-table widefat fixed striped" id="custom-ranges-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">Order</th>
                                <th style="width: 150px;">Range (Min-Max)</th>
                                <th style="width: 100px;">Grade</th>
                                <th>Comment</th>
                                <th style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="custom-ranges-tbody">
                            <?php
                            // Sort ranges by minimum value (ascending)
                            $sorted_ranges = $global_remarks['custom_comments'];
                            uksort($sorted_ranges, function($a, $b) {
                                $a_min = intval(explode('-', $a)[0]);
                                $b_min = intval(explode('-', $b)[0]);
                                return $a_min - $b_min;
                            });
                            
                            $range_index = 0;
                            foreach ($sorted_ranges as $range => $comment):
                                $range_parts = explode('-', $range);
                                $min = isset($range_parts[0]) ? $range_parts[0] : '';
                                $max = isset($range_parts[1]) ? $range_parts[1] : '';
                                
                                // Determine grade based on range
                                $grade = '';
                                if ($min >= 0 && $max <= 39) $grade = 'F';
                                elseif ($min >= 40 && $max <= 49) $grade = 'E';
                                elseif ($min >= 50 && $max <= 59) $grade = 'D';
                                elseif ($min >= 60 && $max <= 69) $grade = 'C';
                                elseif ($min >= 70 && $max <= 79) $grade = 'B';
                                elseif ($min >= 80 && $max <= 100) $grade = 'A';
                            ?>
                            <tr class="range-row" data-range-index="<?php echo $range_index; ?>">
                                <td class="drag-handle" style="cursor: move; text-align: center;">
                                    <span class="dashicons dashicons-menu-alt"></span>
                                </td>
                                <td>
                                    <input type="number" name="custom_ranges[<?php echo $range_index; ?>][range_min]" 
                                           class="range-min small-text" value="<?php echo esc_attr($min); ?>" 
                                           min="0" max="100" placeholder="Min" style="width: 60px;">
                                    <span> - </span>
                                    <input type="number" name="custom_ranges[<?php echo $range_index; ?>][range_max]" 
                                           class="range-max small-text" value="<?php echo esc_attr($max); ?>" 
                                           min="0" max="100" placeholder="Max" style="width: 60px;">
                                    <input type="hidden" name="custom_ranges[<?php echo $range_index; ?>][range]" 
                                           class="range-value" value="<?php echo esc_attr($range); ?>">
                                </td>
                                <td>
                                    <input type="text" name="custom_ranges[<?php echo $range_index; ?>][grade]" 
                                           class="grade-input small-text" value="<?php echo esc_attr($grade); ?>" 
                                           placeholder="Grade" style="width: 60px;" maxlength="2">
                                </td>
                                <td>
                                    <input type="text" name="custom_ranges[<?php echo $range_index; ?>][comment]" 
                                           class="comment-input regular-text" value="<?php echo esc_attr($comment); ?>" 
                                           placeholder="Enter comment">
                                </td>
                                <td>
                                    <button type="button" class="button button-small remove-range" 
                                            onclick="educareRemoveRange(this)">Delete</button>
                                </td>
                            </tr>
                            <?php
                                $range_index++;
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                    <button type="button" class="button" id="add-range-btn" style="margin-top: 10px;">
                        <span class="dashicons dashicons-plus-alt"></span> Add New Range
                    </button>
                </div>
                
                <button type="submit" name="save_global_remarks" class="button button-primary">Save Global Remarks</button>
            </form>
            
            <!-- Apply to Existing Results -->
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <h4>🔄 Apply to Existing Results</h4>
                <p>Apply global master/mistress remarks to existing results. <strong>Filter by Year and Exam</strong> to target specific terms and sessions. This prevents overwriting comments from previous terms.</p>
                
                <?php
                // Get available Years, Exams, and Classes from database
                global $wpdb;
                $educare_results = $wpdb->prefix . 'educare_results';
                $available_years = $wpdb->get_col("SELECT DISTINCT Year FROM $educare_results WHERE Year IS NOT NULL AND Year != '' ORDER BY Year DESC");
                $available_exams = $wpdb->get_col("SELECT DISTINCT Exam FROM $educare_results WHERE Exam IS NOT NULL AND Exam != '' ORDER BY Exam ASC");
                
                // Get classes that have Master/Mistress assigned
                $assigned_classes = educare_get_all_master_mistress_assigned_classes();
                ?>
                
                <form method="post" style="margin-top: 10px;">
                    <?php wp_nonce_field('educare_apply_existing_master_mistress', 'apply_existing_nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="filter_year">Filter by Year (Session):</label>
                            </th>
                            <td>
                                <select name="filter_year" id="filter_year" class="regular-text">
                                    <option value="">-- All Years --</option>
                                    <?php
                                    foreach ($available_years as $year) {
                                        $selected = (isset($_POST['filter_year']) && $_POST['filter_year'] === $year) ? 'selected' : '';
                                        echo '<option value="' . esc_attr($year) . '" ' . $selected . '>' . esc_html($year) . '</option>';
                                    }
                                    ?>
                                </select>
                                <p class="description">Select a specific year/session, or leave as "All Years" to include all sessions.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="filter_exam">Filter by Exam (Term):</label>
                            </th>
                            <td>
                                <select name="filter_exam" id="filter_exam" class="regular-text">
                                    <option value="">-- All Exams --</option>
                                    <?php
                                    foreach ($available_exams as $exam) {
                                        $selected = (isset($_POST['filter_exam']) && $_POST['filter_exam'] === $exam) ? 'selected' : '';
                                        echo '<option value="' . esc_attr($exam) . '" ' . $selected . '>' . esc_html($exam) . '</option>';
                                    }
                                    ?>
                                </select>
                                <p class="description">Select a specific exam/term, or leave as "All Exams" to include all terms.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="filter_class">Filter by Class:</label>
                            </th>
                            <td>
                                <select name="filter_class" id="filter_class" class="regular-text">
                                    <option value="">-- All Classes (with Master/Mistress) --</option>
                                    <?php
                                    if (!empty($assigned_classes)) {
                                        foreach ($assigned_classes as $class) {
                                            $selected = (isset($_POST['filter_class']) && $_POST['filter_class'] === $class) ? 'selected' : '';
                                            echo '<option value="' . esc_attr($class) . '" ' . $selected . '>' . esc_html($class) . '</option>';
                                        }
                                    } else {
                                        echo '<option value="" disabled>No classes with Master/Mistress assigned</option>';
                                    }
                                    ?>
                                </select>
                                <p class="description">Select a specific class, or leave as "All Classes" to update all classes with assigned Master/Mistress.</p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="description" style="margin-top: 10px; padding: 10px; background: #dc3545; color: white; border-left: 4px solid #a71d2a;">
                        <strong>🔒 REQUIRED:</strong> You MUST select at least one filter (Year, Exam, OR Class) to proceed. 
                        This is a safety measure to prevent accidental updates to all results in the database.
                    </p>
                    
                    <button type="submit" name="apply_to_existing" class="button button-secondary" style="margin-top: 10px;"
                            onclick="return educareConfirmApplyMasterMistressRemarks()">
                        Apply Global Remarks to Filtered Results
                    </button>
                </form>
                
                <script type="text/javascript">
                function educareConfirmApplyMasterMistressRemarks() {
                    var year = document.getElementById('filter_year').value;
                    var exam = document.getElementById('filter_exam').value;
                    var classFilter = document.getElementById('filter_class').value;
                    
                    // ENFORCE: At least one filter must be selected
                    if (!year && !exam && !classFilter) {
                        alert('⚠️ SAFETY CHECK FAILED!\n\nYou MUST select at least one filter:\n- Year (Session), OR\n- Exam (Term), OR\n- Class\n\nThis prevents accidental updates to ALL results in the database.\n\nPlease select at least one filter and try again.');
                        return false;
                    }
                    
                    var message = '⚠️ CONFIRMATION REQUIRED\n\nThis will update results with global master/mistress remarks.\n\n';
                    message += '📋 Selected Filters:\n';
                    message += '─────────────────────\n';
                    
                    if (year) {
                        message += '✓ Year: ' + year + '\n';
                    } else {
                        message += '✗ Year: ALL YEARS\n';
                    }
                    
                    if (exam) {
                        message += '✓ Exam: ' + exam + '\n';
                    } else {
                        message += '✗ Exam: ALL EXAMS\n';
                    }
                    
                    if (classFilter) {
                        message += '✓ Class: ' + classFilter + '\n';
                    } else {
                        message += '✗ Class: ALL CLASSES (with Master/Mistress)\n';
                    }
                    
                    message += '─────────────────────\n';
                    message += '\n⚠️ This action will UPDATE existing remarks.\n';
                    message += 'Previous Master/Mistress remarks will be OVERWRITTEN.\n\n';
                    message += 'Are you absolutely sure you want to proceed?';
                    
                    return confirm(message);
                }
                </script>
            </div>
        </div>
    </div>

    <style>
    .select2-container {
        width: 300px !important;
    }
    .select2-results__option {
        padding: 8px 12px;
        border-bottom: 1px solid #eee;
    }
    .select2-results__option:last-child {
        border-bottom: none;
    }
    .select2-results__option--highlighted {
        background-color: #0073aa;
        color: white;
    }
    .select2-selection {
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        min-height: 35px !important;
    }
    .select2-selection__rendered {
        line-height: 33px !important;
        padding-left: 12px !important;
    }
    .select2-selection__arrow {
        height: 33px !important;
    }
    </style>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Initialize Select2 for searchable dropdowns
        $('select[name="username"], select[name="username_role"], select[name="username_revoke"], select[name="username_remove_role"], #assign_user_class, #assign_class_name, #current_role_select, #target_role_select').select2({
            placeholder: 'Search and select...',
            allowClear: true,
            width: '300px',
            templateResult: function(data) {
                if (data.loading) return data.text;
                if (!data.id) return data.text;
                return $('<span>' + data.text + '</span>');
            },
            templateSelection: function(data) {
                if (!data.id) return data.text;
                return $('<span>' + data.text + '</span>');
            }
        });

        // Custom Ranges Management
        // Initialize counter based on existing rows
        var rangeCounter = $('#custom-ranges-tbody tr').length;
        
        // Make table rows sortable
        if ($('#custom-ranges-tbody').length) {
            $('#custom-ranges-tbody').sortable({
                handle: '.drag-handle',
                axis: 'y',
                cursor: 'move',
                opacity: 0.6,
                update: function(event, ui) {
                    updateRangeIndices();
                }
            });
        }
        
        // Update range indices after reordering
        function updateRangeIndices() {
            $('#custom-ranges-tbody tr').each(function(index) {
                $(this).attr('data-range-index', index);
                $(this).find('input[name*="[range_min]"]').attr('name', 'custom_ranges[' + index + '][range_min]');
                $(this).find('input[name*="[range_max]"]').attr('name', 'custom_ranges[' + index + '][range_max]');
                $(this).find('input[name*="[range]"]').attr('name', 'custom_ranges[' + index + '][range]');
                $(this).find('input[name*="[grade]"]').attr('name', 'custom_ranges[' + index + '][grade]');
                $(this).find('input[name*="[comment]"]').attr('name', 'custom_ranges[' + index + '][comment]');
            });
        }
        
        // Update range value when min/max changes
        $(document).on('input', '.range-min, .range-max', function() {
            var $row = $(this).closest('tr');
            var min = parseInt($row.find('.range-min').val()) || 0;
            var max = parseInt($row.find('.range-max').val()) || 100;
            
            if (min >= 0 && max <= 100 && min <= max) {
                $row.find('.range-value').val(min + '-' + max);
            }
        });
        
        // Auto-detect grade based on range
        $(document).on('input', '.range-min, .range-max', function() {
            var $row = $(this).closest('tr');
            var min = parseInt($row.find('.range-min').val()) || 0;
            var max = parseInt($row.find('.range-max').val()) || 100;
            
            var grade = '';
            if (min >= 0 && max <= 39) grade = 'F';
            else if (min >= 40 && max <= 49) grade = 'E';
            else if (min >= 50 && max <= 59) grade = 'D';
            else if (min >= 60 && max <= 69) grade = 'C';
            else if (min >= 70 && max <= 79) grade = 'B';
            else if (min >= 80 && max <= 100) grade = 'A';
            
            if (grade) {
                $row.find('.grade-input').val(grade);
            }
        });
        
        // Add new range
        $('#add-range-btn').on('click', function() {
            var newRow = '<tr class="range-row" data-range-index="' + rangeCounter + '">' +
                '<td class="drag-handle" style="cursor: move; text-align: center;">' +
                '<span class="dashicons dashicons-menu-alt"></span></td>' +
                '<td>' +
                '<input type="number" name="custom_ranges[' + rangeCounter + '][range_min]" class="range-min small-text" value="0" min="0" max="100" placeholder="Min" style="width: 60px;">' +
                '<span> - </span>' +
                '<input type="number" name="custom_ranges[' + rangeCounter + '][range_max]" class="range-max small-text" value="100" min="0" max="100" placeholder="Max" style="width: 60px;">' +
                '<input type="hidden" name="custom_ranges[' + rangeCounter + '][range]" class="range-value" value="0-100">' +
                '</td>' +
                '<td>' +
                '<input type="text" name="custom_ranges[' + rangeCounter + '][grade]" class="grade-input small-text" value="A" placeholder="Grade" style="width: 60px;" maxlength="2">' +
                '</td>' +
                '<td>' +
                '<input type="text" name="custom_ranges[' + rangeCounter + '][comment]" class="comment-input regular-text" value="" placeholder="Enter comment">' +
                '</td>' +
                '<td>' +
                '<button type="button" class="button button-small remove-range" onclick="educareRemoveRange(this)">Delete</button>' +
                '</td>' +
                '</tr>';
            
            $('#custom-ranges-tbody').append(newRow);
            rangeCounter++;
            updateRangeIndices();
        });
        
        // Remove range function (global for onclick)
        window.educareRemoveRange = function(button) {
            if (confirm('Are you sure you want to delete this range?')) {
                $(button).closest('tr').remove();
                updateRangeIndices();
            }
        };
        
        // Validate form before submit
        $('form').on('submit', function(e) {
            // Skip validation for forms without ranges
            if ($(this).find('#custom-ranges-tbody').length === 0) {
                return true;
            }
            
            var hasError = false;
            var errorMsg = '';
            
            $('#custom-ranges-tbody tr').each(function() {
                var min = parseInt($(this).find('.range-min').val());
                var max = parseInt($(this).find('.range-max').val());
                var comment = $(this).find('.comment-input').val().trim();
                
                if (isNaN(min) || isNaN(max)) {
                    hasError = true;
                    errorMsg = 'Please enter valid numbers for all ranges.';
                    return false;
                }
                
                if (min < 0 || max > 100 || min > max) {
                    hasError = true;
                    errorMsg = 'Invalid range: Min must be 0-100, Max must be 0-100, and Min must be <= Max.';
                    return false;
                }
                
                if (!comment) {
                    hasError = true;
                    errorMsg = 'Please enter a comment for all ranges.';
                    return false;
                }
            });
            
            if (hasError) {
                e.preventDefault();
                alert(errorMsg);
                return false;
            }
        });

        // Handle master_mistress_signature file upload
        $('#master_mistress_signature_file').change(function() {
            var file = this.files[0];
            if (file) {
                var formData = new FormData();
                formData.append('action', 'educare_upload_master_mistress_signature');
                formData.append('signature', file);
                formData.append('nonce', '<?php echo wp_create_nonce('educare_upload_master_mistress_signature'); ?>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#master_mistress_signature').val(response.data.url);
                            $('.signature-preview').html('<img src="' + response.data.url + '" alt="Master/Mistress Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">');
                        } else {
                            alert('Upload failed: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Upload failed. Please try again.');
                    }
                });
            }
        });

        // Add some helpful tooltips and validation
        $('form').on('submit', function() {
            var selectElement = $(this).find('select[required]');
            if (selectElement.length && !selectElement.val()) {
                alert('Please select a user before submitting.');
                return false;
            }
        });

        // AJAX: Assign class without page reload
        $('#assign-class-form').on('submit', function(e){
            e.preventDefault();
            var data = {
                action: 'educare_assign_master_mistress_class',
                nonce: $('input[name="assign_mm_nonce"]').val(),
                user_id: $('#assign_user_class').val(),
                class_name: $('#assign_class_name').val(),
                assignment_scope: $('#assignment_scope').val()
            };
            if (!data.user_id || !data.class_name) { alert('Please select user and class'); return; }
            var btn = $(this).find('button[type="submit"]');
            btn.prop('disabled', true);
            $.post(ajaxurl, data, function(resp){
                if (resp && resp.success) {
                    $('#assignments-rows').html(resp.data.html);
                } else {
                    alert(resp && resp.data ? resp.data : 'Failed to assign');
                }
            }).always(function(){ btn.prop('disabled', false); });
        });

        // AJAX: Remove assignment
        $(document).on('click', '.remove-assignment', function(){
            if (!confirm('Remove this assignment?')) return;
            var btn = $(this);
            btn.prop('disabled', true);
            $.post(ajaxurl, {
                action: 'educare_remove_master_mistress_class',
                nonce: btn.data('nonce'),
                user_id: btn.data('user'),
                class_name: btn.data('class'),
                assignment_scope: btn.data('scope')
            }, function(resp){
                if (resp && resp.success) {
                    $('#assignments-rows').html(resp.data.html);
                } else {
                    alert(resp && resp.data ? resp.data : 'Failed to remove');
                }
            }).always(function(){ btn.prop('disabled', false); });
        });
    });

    function educareRemoveMasterMistressSignature(fieldId) {
        jQuery('#' + fieldId).val('');
        jQuery('.signature-preview').html('');
    }

    function toggleSection(sectionId) {
        var section = document.getElementById(sectionId);
        var toggleIcon = event.target;
        
        if (section.style.display === 'none') {
            section.style.display = 'block';
            toggleIcon.textContent = '▼';
        } else {
            section.style.display = 'none';
            toggleIcon.textContent = '▶';
        }
    }

    function quickConvertRole(currentRole, targetRole) {
        if (confirm('Are you sure you want to convert all users with role "' + currentRole + '" to "' + targetRole + '"? This action cannot be undone.')) {
            // Create a temporary form and submit it
            var form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            var currentRoleInput = document.createElement('input');
            currentRoleInput.type = 'hidden';
            currentRoleInput.name = 'current_role_select';
            currentRoleInput.value = currentRole;
            
            var targetRoleInput = document.createElement('input');
            targetRoleInput.type = 'hidden';
            targetRoleInput.name = 'target_role_select';
            targetRoleInput.value = targetRole;
            
            var submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'bulk_set_role';
            submitInput.value = '1';
            
            form.appendChild(currentRoleInput);
            form.appendChild(targetRoleInput);
            form.appendChild(submitInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
    <?php
}

// === AJAX helpers for class assignments ===
if (!function_exists('educare_render_master_mistress_assignment_rows')) {
    function educare_render_master_mistress_assignment_rows() {
        global $wpdb;
        $table = $wpdb->prefix . 'educare_master_mistress_assignments';
        $assigned_user_ids = $wpdb->get_col("SELECT DISTINCT user_id FROM $table WHERE status = 'active'");
        $admins = get_users(array('role' => 'administrator', 'fields' => array('ID')));
        $admin_ids = array_map(function($u){ return $u->ID; }, $admins);
        $all_ids = array_unique(array_merge($assigned_user_ids ? $assigned_user_ids : array(), $admin_ids));
        $html = '';
        if (empty($all_ids)) {
            return '<tr><td colspan="4">No class assignments found yet.</td></tr>';
        }
        foreach ($all_ids as $uid) {
            $user = get_user_by('id', $uid);
            if (!$user) continue;
            $assigned_students = educare_get_master_mistress_classes($user->ID, 'students');
            $assigned_results = educare_get_master_mistress_classes($user->ID, 'results');
            $assigned_both = educare_get_master_mistress_classes($user->ID, 'both');
            $rows = array();
            if (!empty($assigned_students)) { $rows[] = array('scope' => 'students', 'classes' => $assigned_students); }
            if (!empty($assigned_results)) { $rows[] = array('scope' => 'results', 'classes' => $assigned_results); }
            if (!empty($assigned_both)) { $rows[] = array('scope' => 'both', 'classes' => $assigned_both); }
            if (!empty($rows)) {
                foreach ($rows as $row) {
                    $html .= '<tr>';
                    $html .= '<td>' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</td>';
                    $html .= '<td>' . esc_html(implode(', ', $row['classes'])) . '</td>';
                    $html .= '<td>' . esc_html(ucfirst($row['scope'])) . '</td>';
                    $html .= '<td>';
                    foreach ($row['classes'] as $class) {
                        $html .= '<button type="button" class="button button-small remove-assignment" data-user="' . esc_attr($user->ID) . '" data-class="' . esc_attr($class) . '" data-scope="' . esc_attr($row['scope']) . '" data-nonce="' . esc_attr( wp_create_nonce('educare_remove_mm') ) . '">Remove</button> ';
                    }
                    $html .= '</td>';
                    $html .= '</tr>';
                }
            } else {
                $html .= '<tr><td>' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</td><td colspan="3">No classes assigned</td></tr>';
            }
        }
        return $html;
    }
}

function educare_ajax_assign_master_mistress_class() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permission denied');
    }
    check_ajax_referer('educare_assign_mm', 'nonce');
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $class_name = isset($_POST['class_name']) ? sanitize_text_field($_POST['class_name']) : '';
    $scope = isset($_POST['assignment_scope']) ? sanitize_text_field($_POST['assignment_scope']) : 'both';
    if (!$user_id || !$class_name) {
        wp_send_json_error('Missing fields');
    }
    $ok = educare_assign_master_mistress_to_class($user_id, $class_name, $scope);
    if (!$ok) wp_send_json_error('Failed to assign');
    $html = educare_render_master_mistress_assignment_rows();
    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_educare_assign_master_mistress_class', 'educare_ajax_assign_master_mistress_class');

function educare_ajax_remove_master_mistress_class() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permission denied');
    }
    check_ajax_referer('educare_remove_mm', 'nonce');
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $class_name = isset($_POST['class_name']) ? sanitize_text_field($_POST['class_name']) : '';
    $scope = isset($_POST['assignment_scope']) ? sanitize_text_field($_POST['assignment_scope']) : 'both';
    if (!$user_id || !$class_name) {
        wp_send_json_error('Missing fields');
    }
    $ok = educare_remove_master_mistress_from_class($user_id, $class_name, $scope);
    if (!$ok) wp_send_json_error('Failed to remove');
    $html = educare_render_master_mistress_assignment_rows();
    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_educare_remove_master_mistress_class', 'educare_ajax_remove_master_mistress_class');

?>