<?php
/**
 * Principal Setup Admin Menu Integration
 * 
 * Adds a menu item to WordPress admin for easy access to principal role setup
 * 
 * @package Educare
 * @since 1.4.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add principal setup menu to WordPress admin
 */
function educare_add_principal_setup_menu() {
    // Show to administrators and users with principal capabilities
    if (!current_user_can('manage_options') && !educare_can_access_principal_fields()) {
        return;
    }
    
    	add_submenu_page(
		'educare-all-students', // Parent slug (Educare main menu)
		'Principal Setup', // Page title
		'Principal Setup', // Menu title
		'read', // Capability required (basic read access)
		'educare-principal-setup', // Menu slug
		'educare_principal_setup_page' // Callback function
	);
}

/**
 * Principal setup page callback
 */
function educare_principal_setup_page() {
    // Security check - allow administrators and users with principal capabilities
    if (!current_user_can('manage_options') && !educare_can_access_principal_fields()) {
        wp_die('You do not have permission to access this page.');
    }
    
    ?>
    <div class="wrap">
        <h1>🏫 Educare Principal Role Setup</h1>
        <p>This tool helps you set up principal roles and assign principal signature capabilities.</p>

        <?php
        // Handle form submissions
        if ($_POST) {
            if (isset($_POST['create_role'])) {
                // Create principal role using the new function
                $result = educare_create_principal_role_if_not_exists();
                
                if ($result) {
                    echo '<div class="notice notice-success"><p>✅ Principal role created successfully!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ Failed to create principal role.</p></div>';
                }
            }
            
            if (isset($_POST['assign_user']) && !empty($_POST['username'])) {
                $username = sanitize_text_field($_POST['username']);
                $result = educare_grant_principal_capabilities($username);
                
                if ($result) {
                    $user = get_user_by('login', $username);
                    echo '<div class="notice notice-success"><p>✅ Principal capabilities granted to ' . esc_html($user->display_name) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ User "' . esc_html($username) . '" not found or failed to grant capabilities.</p></div>';
                }
            }
            
            if (isset($_POST['set_role']) && !empty($_POST['username_role'])) {
                $username = sanitize_text_field($_POST['username_role']);
                $user = get_user_by('login', $username);
                
                if ($user) {
                    // First ensure the role exists
                    educare_create_principal_role_if_not_exists();
                    
                    // Set the user's role to principal
                    $user->set_role('educare_principal');
                    echo '<div class="notice notice-success"><p>✅ User ' . esc_html($user->display_name) . ' assigned to Principal role</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ User "' . esc_html($username) . '" not found.</p></div>';
                }
            }
            
            if (isset($_POST['revoke_capabilities']) && !empty($_POST['username_revoke'])) {
                $username = sanitize_text_field($_POST['username_revoke']);
                $result = educare_revoke_principal_capabilities($username);
                
                if ($result) {
                    $user = get_user_by('login', $username);
                    echo '<div class="notice notice-success"><p>✅ Principal capabilities revoked from ' . esc_html($user->display_name) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ User "' . esc_html($username) . '" not found or failed to revoke capabilities.</p></div>';
                }
            }
            
            if (isset($_POST['remove_role']) && !empty($_POST['username_remove_role'])) {
                $username = sanitize_text_field($_POST['username_remove_role']);
                $user = get_user_by('login', $username);
                
                if ($user) {
                    // Remove the principal role and set to subscriber as default
                    $user->set_role('subscriber');
                    echo '<div class="notice notice-success"><p>✅ Principal role removed from ' . esc_html($user->display_name) . ' (set to Subscriber)</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>❌ User "' . esc_html($username) . '" not found.</p></div>';
                }
            }
        }
        ?>

        <div class="notice notice-info">
            <h3>📋 Principal Signature Capabilities</h3>
            <p>Users need <strong>ANY ONE</strong> of these capabilities to sign as principal:</p>
            <ul>
                <li><code>manage_educare_principal_signatures</code> - Full principal signature management</li>
                <li><code>access_educare_principal_signatures</code> - Access to principal signature functions</li>
                <li><code>manage_educare_principal_fields</code> - Manage principal-related fields</li>
                <li><code>edit_educare_principal_remarks</code> - Edit principal remarks</li>
            </ul>
        </div>

        <h2>🔧 Setup Options</h2>

        <!-- Global Principal Remarks Setup -->
        <div class="card" style="max-width: 800px; margin: 20px 0;">
            <h3>🌍 Global Principal Remarks Setup</h3>
            <p>Configure automatic principal remarks that will be applied to all published results. This eliminates the need to add individual remarks for each student.</p>
            
            <?php
            // Handle global remarks form submission
            if (isset($_POST['save_global_remarks'])) {
                if (wp_verify_nonce($_POST['global_remarks_nonce'], 'educare_global_remarks')) {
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
                        'principal_name' => sanitize_text_field($_POST['principal_name'] ?? ''),
                        'principal_signature' => sanitize_text_field($_POST['principal_signature'] ?? ''),
                        'use_grading_comments' => isset($_POST['use_grading_comments']) ? 'yes' : 'no',
                        'custom_comments' => $custom_comments
                    );
                    
                    update_option('educare_global_principal_remarks', $global_remarks);
                    echo '<div class="notice notice-success"><p>✅ Global principal remarks saved successfully!</p></div>';
                }
            }
            
            // Default custom comments with new ranges
            $default_comments = array(
                '0-39' => 'Work harder; you can do better.',
                '40-49' => 'Fair attempt, but more effort is needed.',
                '50-59' => 'Average performance; aim higher.',
                '60-69' => 'Good effort; keep improving.',
                '70-79' => 'Very good work; maintain the progress.',
                '80-100' => 'Excellent result; keep it up.'
            );
            
            $global_remarks = get_option('educare_global_principal_remarks', array(
                'enabled' => 'no',
                'principal_name' => '',
                'principal_signature' => '',
                'use_grading_comments' => 'yes',
                'custom_comments' => $default_comments
            ));
            
            // Ensure $global_remarks is an array
            if (!is_array($global_remarks)) {
                $global_remarks = array(
                    'enabled' => 'no',
                    'principal_name' => '',
                    'principal_signature' => '',
                    'use_grading_comments' => 'yes',
                    'custom_comments' => $default_comments
                );
            }
            
            // Ensure custom_comments is an array and merge with defaults if empty
            if (!isset($global_remarks['custom_comments']) || !is_array($global_remarks['custom_comments']) || empty($global_remarks['custom_comments'])) {
                $global_remarks['custom_comments'] = $default_comments;
            }
            ?>
            
            <form method="post">
                <?php wp_nonce_field('educare_global_remarks', 'global_remarks_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="enable_global_remarks">Enable Global Remarks:</label>
                        </th>
                        <td>
                            <input type="checkbox" id="enable_global_remarks" name="enable_global_remarks" 
                                   value="1" <?php checked($global_remarks['enabled'], 'yes'); ?>>
                            <label for="enable_global_remarks">Enable automatic principal remarks for all results</label>
                            <p class="description">When enabled, these remarks will automatically apply to all published results.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="principal_name">Principal Name:</label>
                        </th>
                        <td>
                            <input type="text" id="principal_name" name="principal_name" class="regular-text" 
                                   value="<?php echo esc_attr($global_remarks['principal_name']); ?>" 
                                   placeholder="Enter Principal's full name">
                            <p class="description">This name will appear on all result cards.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="principal_signature">Principal Signature:</label>
                        </th>
                        <td>
                            <div class="signature-upload-section">
                                <div class="signature-preview">
                                    <?php
                                    if (!empty($global_remarks['principal_signature'])) {
                                        echo '<img src="' . esc_url($global_remarks['principal_signature']) . '" alt="Principal Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">';
                                    }
                                    ?>
                                </div>
                                <input type="hidden" id="principal_signature" name="principal_signature" 
                                       value="<?php echo esc_attr($global_remarks['principal_signature']); ?>">
                                <input type="file" id="principal_signature_file" name="principal_signature_file" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif" style="display: none;">
                                <button type="button" class="button" onclick="document.getElementById('principal_signature_file').click();">Upload Signature</button>
                                <button type="button" class="button" onclick="educareRemovePrincipalSignature('principal_signature')">Remove</button>
                            </div>
                            <p class="description">Upload the principal's digital signature for all result cards.</p>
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
                            <p class="description"><strong>Checked:</strong> use the remark text from <strong>Educare Settings → Grading System</strong> for the band that matches the pupil’s average (0–100%). <strong>Unchecked:</strong> use the <strong>Custom Comments by Grade Range</strong> table below. The average is calculated like the report card: per subject, continuous assessment (terms) plus examination, then averaged across subjects.</p>
                        </td>
                    </tr>
                </table>
                
                <h4>📝 Custom Comments by Grade Range</h4>
                <p>Define custom comments for different average mark ranges (0–100). These are used when <strong>Use Grading-Based Comments</strong> is <strong>unchecked</strong>.</p>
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
                <p>Apply global principal remarks to existing results. <strong>Filter by Year and Exam</strong> to target specific terms and sessions. This prevents overwriting comments from previous principals.</p>
                
                <?php
                if (isset($_POST['apply_to_existing'])) {
                    if (wp_verify_nonce($_POST['apply_existing_nonce'], 'educare_apply_existing')) {
                        $selected_year = isset($_POST['filter_year']) ? sanitize_text_field($_POST['filter_year']) : '';
                        $selected_exam = isset($_POST['filter_exam']) ? sanitize_text_field($_POST['filter_exam']) : '';
                        
                        $result = educare_apply_global_remarks_to_existing_results($selected_year, $selected_exam);
                        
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
                
                // Get available Years and Exams from database
                global $wpdb;
                $educare_results = $wpdb->prefix . 'educare_results';
                $available_years = $wpdb->get_col("SELECT DISTINCT Year FROM $educare_results WHERE Year IS NOT NULL AND Year != '' ORDER BY Year DESC");
                $available_exams = $wpdb->get_col("SELECT DISTINCT Exam FROM $educare_results WHERE Exam IS NOT NULL AND Exam != '' ORDER BY Exam ASC");
                ?>
                
                <form method="post" style="margin-top: 10px;">
                    <?php wp_nonce_field('educare_apply_existing', 'apply_existing_nonce'); ?>
                    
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
                    </table>
                    
                    <p class="description" style="margin-top: 10px; padding: 10px; background: #dc3545; color: white; border-left: 4px solid #a71d2a;">
                        <strong>🔒 REQUIRED:</strong> You MUST select at least one filter (Year OR Exam) to proceed. 
                        This is a safety measure to prevent accidental updates to all results in the database.
                    </p>
                    
                    <button type="submit" name="apply_to_existing" class="button button-secondary" style="margin-top: 10px;"
                            onclick="return educareConfirmApplyRemarks()">
                        Apply Global Remarks to Filtered Results
                    </button>
                </form>
                
                <script type="text/javascript">
                function educareConfirmApplyRemarks() {
                    var year = document.getElementById('filter_year').value;
                    var exam = document.getElementById('filter_exam').value;
                    
                    // ENFORCE: At least one filter must be selected
                    if (!year && !exam) {
                        alert('⚠️ SAFETY CHECK FAILED!\n\nYou MUST select at least one filter:\n- Year (Session), OR\n- Exam (Term)\n\nThis prevents accidental updates to ALL results in the database.\n\nPlease select at least one filter and try again.');
                        return false;
                    }
                    
                    var message = '⚠️ CONFIRMATION REQUIRED\n\nThis will update results with global principal remarks.\n\n';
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
                    
                    message += '─────────────────────\n';
                    message += '\n⚠️ This action will UPDATE existing remarks.\n';
                    message += 'Previous Principal remarks will be OVERWRITTEN.\n\n';
                    message += 'Are you absolutely sure you want to proceed?';
                    
                    return confirm(message);
                }
                </script>
            </div>
        </div>

        <?php if (current_user_can('manage_options')): ?>
        <!-- Create Principal Role -->
        <div class="card" style="max-width: 600px; margin: 20px 0;">
            <h3>1️⃣ Create Principal Role</h3>
            <p>Creates a dedicated "Educare Principal" role with all necessary capabilities.</p>
            <form method="post">
                <?php wp_nonce_field('educare_principal_setup', 'principal_setup_nonce'); ?>
                <button type="submit" name="create_role" class="button button-primary">Create Principal Role</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('manage_options')): ?>
        <!-- Assign Capabilities to User -->
        <div class="card" style="max-width: 600px; margin: 20px 0;">
            <h3>2️⃣ Grant Principal Capabilities to User</h3>
            <p>Add principal capabilities to an existing user (keeps their current role).</p>
            <form method="post">
                <?php wp_nonce_field('educare_principal_setup', 'principal_setup_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="username">Select User:</label></th>
                        <td>
                            <select name="username" id="username" class="regular-text" required>
                                <option value="">-- Select a user --</option>
                                <?php
                                $users = get_users(array('orderby' => 'display_name'));
                                foreach ($users as $user) {
                                    $current_roles = implode(', ', $user->roles);
                                    $has_principal_caps = false;
                                    
                                    // Check if user already has principal capabilities
                                    $principal_capabilities = array(
                                        'manage_educare_principal_signatures',
                                        'access_educare_principal_signatures',
                                        'manage_educare_principal_fields',
                                        'edit_educare_principal_remarks'
                                    );
                                    
                                    foreach ($principal_capabilities as $cap) {
                                        if ($user->has_cap($cap)) {
                                            $has_principal_caps = true;
                                            break;
                                        }
                                    }
                                    
                                    $status = $has_principal_caps ? ' (Already has Principal capabilities)' : '';
                                    $selected = (isset($_POST['username']) && $_POST['username'] == $user->user_login) ? 'selected' : '';
                                    
                                    echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>';
                                    echo esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ') - ' . esc_html($current_roles) . $status;
                                    echo '</option>';
                                }
                                ?>
                            </select>
                            <p class="description">Select a user to grant principal capabilities. Users who already have principal capabilities are marked.</p>
                        </td>
                    </tr>
                </table>
                <button type="submit" name="assign_user" class="button button-primary">Grant Principal Capabilities</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('manage_options')): ?>
        <!-- Assign User to Principal Role -->
        <div class="card" style="max-width: 600px; margin: 20px 0;">
            <h3>3️⃣ Assign User to Principal Role</h3>
            <p>Change user's role to "Educare Principal" (replaces their current role).</p>
            <form method="post">
                <?php wp_nonce_field('educare_principal_setup', 'principal_setup_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="username_role">Select User:</label></th>
                        <td>
                            <select name="username_role" id="username_role" class="regular-text" required>
                                <option value="">-- Select a user --</option>
                                <?php
                                $users = get_users(array('orderby' => 'display_name'));
                                foreach ($users as $user) {
                                    $current_roles = implode(', ', $user->roles);
                                    $is_principal = in_array('educare_principal', $user->roles);
                                    
                                    $status = $is_principal ? ' (Already Principal)' : '';
                                    $selected = (isset($_POST['username_role']) && $_POST['username_role'] == $user->user_login) ? 'selected' : '';
                                    
                                    echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>';
                                    echo esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ') - ' . esc_html($current_roles) . $status;
                                    echo '</option>';
                                }
                                ?>
                            </select>
                            <p class="description">Select a user to assign the Principal role. Users who are already Principals are marked.</p>
                        </td>
                    </tr>
                </table>
                <button type="submit" name="set_role" class="button button-primary">Set as Principal</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('manage_options')): ?>
        <!-- Revoke Principal Capabilities -->
        <div class="card" style="max-width: 600px; margin: 20px 0; border-left: 4px solid #dc3232;">
            <h3>4️⃣ Revoke Principal Capabilities</h3>
            <p><strong>⚠️ Warning:</strong> This will remove principal capabilities from a user but keep their current role.</p>
            <form method="post">
                <?php wp_nonce_field('educare_principal_setup', 'principal_setup_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="username_revoke">Select User:</label></th>
                        <td>
                            <select name="username_revoke" id="username_revoke" class="regular-text" required>
                                <option value="">-- Select a user --</option>
                                <?php
                                $users = get_users(array('orderby' => 'display_name'));
                                foreach ($users as $user) {
                                    $current_roles = implode(', ', $user->roles);
                                    $has_principal_caps = false;
                                    
                                    // Check if user has principal capabilities
                                    $principal_capabilities = array(
                                        'manage_educare_principal_signatures',
                                        'access_educare_principal_signatures',
                                        'manage_educare_principal_fields',
                                        'edit_educare_principal_remarks'
                                    );
                                    
                                    foreach ($principal_capabilities as $cap) {
                                        if ($user->has_cap($cap)) {
                                            $has_principal_caps = true;
                                            break;
                                        }
                                    }
                                    
                                    // Only show users who actually have principal capabilities
                                    if ($has_principal_caps) {
                                        $status = ' (Has Principal capabilities)';
                                        $selected = (isset($_POST['username_revoke']) && $_POST['username_revoke'] == $user->user_login) ? 'selected' : '';
                                        
                                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>';
                                        echo esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ') - ' . esc_html($current_roles) . $status;
                                        echo '</option>';
                                    }
                                }
                                ?>
                            </select>
                            <p class="description">Select a user to revoke principal capabilities. Only users with principal capabilities are shown.</p>
                        </td>
                    </tr>
                </table>
                <button type="submit" name="revoke_capabilities" class="button button-secondary" style="background-color: #dc3232; border-color: #dc3232; color: white;" onclick="return confirm('Are you sure you want to revoke principal capabilities from this user?')">Revoke Principal Capabilities</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('manage_options')): ?>
        <!-- Remove Principal Role -->
        <div class="card" style="max-width: 600px; margin: 20px 0; border-left: 4px solid #dc3232;">
            <h3>5️⃣ Remove Principal Role</h3>
            <p><strong>⚠️ Warning:</strong> This will remove the Principal role from a user and set them to Subscriber role.</p>
            <form method="post">
                <?php wp_nonce_field('educare_principal_setup', 'principal_setup_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="username_remove_role">Select User:</label></th>
                        <td>
                            <select name="username_remove_role" id="username_remove_role" class="regular-text" required>
                                <option value="">-- Select a user --</option>
                                <?php
                                $users = get_users(array('orderby' => 'display_name'));
                                foreach ($users as $user) {
                                    $current_roles = implode(', ', $user->roles);
                                    $is_principal = in_array('educare_principal', $user->roles);
                                    
                                    // Only show users who are actually principals
                                    if ($is_principal) {
                                        $status = ' (Principal)';
                                        $selected = (isset($_POST['username_remove_role']) && $_POST['username_remove_role'] == $user->user_login) ? 'selected' : '';
                                        
                                        echo '<option value="' . esc_attr($user->user_login) . '" ' . $selected . '>';
                                        echo esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ') - ' . esc_html($current_roles) . $status;
                                        echo '</option>';
                                    }
                                }
                                ?>
                            </select>
                            <p class="description">Select a user to remove the Principal role. Only users with Principal role are shown.</p>
                        </td>
                    </tr>
                </table>
                <button type="submit" name="remove_role" class="button button-secondary" style="background-color: #dc3232; border-color: #dc3232; color: white;" onclick="return confirm('Are you sure you want to remove the Principal role from this user? They will be set to Subscriber role.')">Remove Principal Role</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('manage_options')): ?>
        <h2>👥 Current Users with Principal Capabilities</h2>
        
        <div class="notice notice-info">
            <h3>📋 Available Roles in System</h3>
            <p><strong>Current WordPress and Educare roles:</strong></p>
            <ul>
                <?php
                $roles = wp_roles()->get_names();
                foreach ($roles as $role_key => $role_name) {
                    $role = get_role($role_key);
                    $capabilities = array_keys($role->capabilities);
                    $principal_caps = array_intersect($capabilities, array(
                        'manage_educare_principal_signatures',
                        'access_educare_principal_signatures',
                        'manage_educare_principal_fields',
                        'edit_educare_principal_remarks'
                    ));
                    
                    $has_principal_caps = !empty($principal_caps);
                    $status = $has_principal_caps ? ' <span style="color: green;">✓ Has Principal capabilities</span>' : '';
                    
                    echo '<li><strong>' . esc_html($role_name) . '</strong> (' . esc_html($role_key) . ')' . $status . '</li>';
                }
                ?>
            </ul>
        </div>
        <?php
        $users = get_users();
        $principal_users = array();
        
        foreach ($users as $user) {
            $has_principal_caps = false;
            $caps = array();
            
            $principal_capabilities = array(
                'manage_educare_principal_signatures',
                'access_educare_principal_signatures',
                'manage_educare_principal_fields',
                'edit_educare_principal_remarks'
            );
            
            foreach ($principal_capabilities as $cap) {
                if ($user->has_cap($cap)) {
                    $has_principal_caps = true;
                    $caps[] = $cap;
                }
            }
            
            if ($has_principal_caps) {
                $principal_users[] = array(
                    'user' => $user,
                    'capabilities' => $caps
                );
            }
        }
        
        if (empty($principal_users)) {
            echo '<div class="notice notice-info"><p>No users currently have principal capabilities.</p></div>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th>User</th><th>Role</th><th>Principal Capabilities</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($principal_users as $principal_user) {
                $user = $principal_user['user'];
                $caps = $principal_user['capabilities'];
                
                echo '<tr>';
                echo '<td>' . esc_html($user->display_name) . ' (' . esc_html($user->user_login) . ')</td>';
                echo '<td>' . esc_html(implode(', ', $user->roles)) . '</td>';
                echo '<td><code>' . esc_html(implode(', ', $caps)) . '</code></td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
        }
        ?>
        <?php endif; ?>

        <h2>📝 Usage Instructions</h2>
        <div class="notice notice-info">
            <h3>How to Use Principal Comments and Signatures:</h3>
            <ol>
                <li><strong>Create the Principal Role:</strong> Click "Create Principal Role" above</li>
                <li><strong>Assign to User:</strong> Either grant capabilities to an existing user or assign them to the Principal role</li>
                <li><strong>Access Results:</strong> Go to Educare → All Results → Edit any result</li>
                <li><strong>Principal Section:</strong> Scroll down to the "Remarks" section and find "Principal's Remarks"</li>
                <li><strong>Add Comments:</strong> Users with principal capabilities can add comments, name, date, and upload signature</li>
                <li><strong>Security:</strong> Only users with principal capabilities can modify these fields</li>
            </ol>
            
            <h3>Programmatic Usage:</h3>
            <pre><code>// Create principal role
educare_create_principal_role_if_not_exists();

// Grant capabilities to user
educare_grant_principal_capabilities('username');

// Check if user can access principal fields
if (educare_can_access_principal_fields()) {
    // User can modify principal remarks
}</code></pre>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Add search functionality to user dropdowns
            $('#username, #username_role, #username_revoke, #username_remove_role').each(function() {
                var $select = $(this);
                var $options = $select.find('option');
                
                // Add search input
                $select.before('<input type="text" class="user-search" placeholder="Search users..." style="width: 100%; margin-bottom: 5px; padding: 5px;">');
                var $search = $select.prev('.user-search');
                
                $search.on('keyup', function() {
                    var searchTerm = $(this).val().toLowerCase();
                    
                    $options.each(function() {
                        var $option = $(this);
                        var text = $option.text().toLowerCase();
                        
                        if (text.indexOf(searchTerm) > -1 || $option.val() === '') {
                            $option.show();
                        } else {
                            $option.hide();
                        }
                    });
                });
            });
            
            // Highlight users with principal capabilities
            $('#username option, #username_role option').each(function() {
                var $option = $(this);
                if ($option.text().indexOf('Already has Principal capabilities') > -1 || 
                    $option.text().indexOf('Already Principal') > -1) {
                    $option.css('background-color', '#e7f7e7');
                }
            });
        });
        </script>

    </div>
    <?php
}

// Hook the menu function with priority 20 to come after other Educare menus
add_action('admin_menu', 'educare_add_principal_setup_menu', 20);

// Add JavaScript for signature upload functionality
add_action('admin_enqueue_scripts', 'educare_enqueue_principal_setup_scripts');
add_action('admin_footer', 'educare_principal_setup_scripts');

function educare_enqueue_principal_setup_scripts($hook) {
    // Check if we're on the principal setup page
    if (strpos($hook, 'educare-principal-setup') !== false) {
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');
    }
}

function educare_principal_setup_scripts() {
    $screen = get_current_screen();
    // Check both possible screen IDs
    if ($screen && ($screen->id === 'educare-all-students_page_educare-principal-setup' || strpos($screen->id, 'educare-principal-setup') !== false)) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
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
            
            // Handle principal signature file upload
            $('#principal_signature_file').change(function() {
                var file = this.files[0];
                if (file) {
                    var formData = new FormData();
                    formData.append('action', 'educare_upload_principal_signature');
                    formData.append('signature', file);
                    formData.append('nonce', '<?php echo wp_create_nonce('educare_upload_principal_signature'); ?>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response && response.success && response.data && response.data.url) {
                                $('#principal_signature').val(response.data.url);
                                $('.signature-preview').html('<img src="' + response.data.url + '" alt="Principal Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">');
                            } else {
                                var err = response && response.data;
                                var errText = typeof err === 'string' ? err : (err && err.message ? err.message : '<?php echo esc_js(__('Upload failed. Please try again.', 'educare')); ?>');
                                alert(errText);
                            }
                        },
                        error: function(xhr, status) {
                            var msg = '<?php echo esc_js(__('Upload failed. Please try again.', 'educare')); ?>';
                            if (xhr.responseJSON && xhr.responseJSON.data) {
                                var d = xhr.responseJSON.data;
                                msg = typeof d === 'string' ? d : (d.message || msg);
                            }
                            alert(msg);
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
        });

        function educareRemovePrincipalSignature(fieldId) {
            jQuery('#' + fieldId).val('');
            jQuery('.signature-preview').html('');
        }
        </script>
        <?php
    }
}
?> 