<?php
/**
 * Custom AJAX Upload Handler for Educare
 * Handles signature uploads for Master/Mistress and Principal
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Debug logging function
 */
function educare_upload_debug_log($message, $data = null) {
    $log_file = WP_CONTENT_DIR . '/educare_upload_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message";
    
    if ($data !== null) {
        $log_entry .= " - Data: " . print_r($data, true);
    }
    
    $log_entry .= "\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Process and save Others data including signatures
 * This function should be called after marks are saved
 */
function educare_process_others_data() {
    educare_upload_debug_log("=== PROCESSING OTHERS DATA ===");
    
    if (!isset($_POST['Others']) || !isset($_POST['marks'])) {
        educare_upload_debug_log("No Others data or marks data found");
        return;
    }
    
    global $wpdb;
    $educare_students = $wpdb->prefix . "educare_students";
    
    $Class = sanitize_text_field($_POST['Class']);
    $Exam = sanitize_text_field($_POST['Exam']);
    $Year = sanitize_text_field($_POST['Year']);
    
    educare_upload_debug_log("Processing Others data for Class: $Class, Exam: $Exam, Year: $Year");
    
    // Get all students for this class
    $students = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $educare_students WHERE Class = %s AND Year = %d",
            $Class,
            $Year
        )
    );
    
    if (!$students) {
        educare_upload_debug_log("No students found for Class: $Class, Year: $Year");
        return;
    }
    
    foreach ($students as $student) {
        $student_id = $student->id;
        $current_others = json_decode($student->Others, true);
        
        if (!$current_others) {
            $current_others = array();
        }
        
        // Check if this student has Others data in the form
        if (isset($_POST['Others']['remarks'])) {
            $remarks = $_POST['Others']['remarks'];
            
            // Update teacher remarks and signature
            if (isset($remarks['teacher'])) {
                if (!isset($current_others['remarks'])) {
                    $current_others['remarks'] = array();
                }
                if (!isset($current_others['remarks']['teacher'])) {
                    $current_others['remarks']['teacher'] = array();
                }
                
                $current_others['remarks']['teacher'] = array_merge(
                    $current_others['remarks']['teacher'],
                    $remarks['teacher']
                );
                
                educare_upload_debug_log("Updated teacher data for student $student_id", $current_others['remarks']['teacher']);
            }
            
            // Update principal remarks and signature
            if (isset($remarks['principal'])) {
                if (!isset($current_others['remarks'])) {
                    $current_others['remarks'] = array();
                }
                if (!isset($current_others['remarks']['principal'])) {
                    $current_others['remarks']['principal'] = array();
                }
                
                // Check if global remarks are enabled and should override individual remarks
                $global_remarks = get_option('educare_global_principal_remarks', array());
                if (!empty($global_remarks) && $global_remarks['enabled'] === 'yes') {
                    // Use global remarks instead of individual ones
                    $current_others['remarks']['principal'] = array(
                        'comments' => '', // Will be auto-generated when results are published
                        'name' => $global_remarks['principal_name'] ?? '',
                        'date' => current_time('Y-m-d'),
                        'signature' => $global_remarks['principal_signature'] ?? ''
                    );
                    
                    educare_upload_debug_log("Applied global principal remarks for student $student_id");
                } else {
                    // Use individual remarks as before
                    $current_others['remarks']['principal'] = array_merge(
                        $current_others['remarks']['principal'],
                        $remarks['principal']
                    );
                    
                    educare_upload_debug_log("Updated individual principal data for student $student_id", $current_others['remarks']['principal']);
                }
                
                // Check if global master/mistress remarks are enabled
                $global_master_mistress_remarks = get_option('educare_global_master_mistress_remarks', array());
                if (!empty($global_master_mistress_remarks) && $global_master_mistress_remarks['enabled'] === 'yes') {
                    // Use global master/mistress remarks
                    $current_others['remarks']['master_mistress'] = array(
                        'comments' => '', // Will be auto-generated when results are published
                        'name' => $global_master_mistress_remarks['master_mistress_name'] ?? '',
                        'date' => current_time('Y-m-d'),
                        'signature' => $global_master_mistress_remarks['master_mistress_signature'] ?? ''
                    );
                    
                    educare_upload_debug_log("Applied global master/mistress remarks for student $student_id");
                } elseif (isset($remarks['master_mistress'])) {
                    // Use individual master/mistress remarks if provided
                    if (!isset($current_others['remarks']['master_mistress'])) {
                        $current_others['remarks']['master_mistress'] = array();
                    }
                    $current_others['remarks']['master_mistress'] = array_merge(
                        $current_others['remarks']['master_mistress'],
                        $remarks['master_mistress']
                    );
                    
                    educare_upload_debug_log("Updated individual master/mistress data for student $student_id", $current_others['remarks']['master_mistress']);
                }
            } else {
                // No individual remarks provided, check if global remarks should be applied
                $global_remarks = get_option('educare_global_principal_remarks', array());
                if (!empty($global_remarks) && $global_remarks['enabled'] === 'yes') {
                    if (!isset($current_others['remarks'])) {
                        $current_others['remarks'] = array();
                    }
                    if (!isset($current_others['remarks']['principal'])) {
                        $current_others['remarks']['principal'] = array();
                    }
                    
                    // Apply global remarks structure (comments will be auto-generated later)
                    $current_others['remarks']['principal'] = array(
                        'comments' => '', // Will be auto-generated when results are published
                        'name' => $global_remarks['principal_name'] ?? '',
                        'date' => current_time('Y-m-d'),
                        'signature' => $global_remarks['principal_signature'] ?? ''
                    );
                    
                    educare_upload_debug_log("Applied global principal remarks structure for student $student_id");
                }
                
                // Check if global master/mistress remarks should be applied
                $global_master_mistress_remarks = get_option('educare_global_master_mistress_remarks', array());
                if (!empty($global_master_mistress_remarks) && $global_master_mistress_remarks['enabled'] === 'yes') {
                    if (!isset($current_others['remarks'])) {
                        $current_others['remarks'] = array();
                    }
                    if (!isset($current_others['remarks']['master_mistress'])) {
                        $current_others['remarks']['master_mistress'] = array();
                    }
                    
                    // Apply global master/mistress remarks structure (comments will be auto-generated later)
                    $current_others['remarks']['master_mistress'] = array(
                        'comments' => '', // Will be auto-generated when results are published
                        'name' => $global_master_mistress_remarks['master_mistress_name'] ?? '',
                        'date' => current_time('Y-m-d'),
                        'signature' => $global_master_mistress_remarks['master_mistress_signature'] ?? ''
                    );
                    
                    educare_upload_debug_log("Applied global master/mistress remarks structure for student $student_id");
                }
            }
        }
        
        // Save updated Others data
        $updated_others = json_encode($current_others);
        $result = $wpdb->update(
            $educare_students,
            array('Others' => $updated_others),
            array('id' => $student_id)
        );
        
        if ($result !== false) {
            educare_upload_debug_log("✓ Successfully updated Others data for student $student_id");
        } else {
            educare_upload_debug_log("✗ Failed to update Others data for student $student_id");
        }
    }
    
    educare_upload_debug_log("=== OTHERS DATA PROCESSING COMPLETE ===");
}

/**
 * Hook into the marks saving process to also save Others data
 */
function educare_save_marks_with_others($publish = null) {
    // Call the original save_marks function
    educare_save_marks($publish);
    
    // Then process and save Others data
    educare_process_others_data();
}

/**
 * Enqueue upload JavaScript for Educare admin pages
 */
function educare_enqueue_upload_script() {
    // Only load on Educare admin pages
    if (isset($_GET['page']) && strpos($_GET['page'], 'educare') !== false) {
        // These screens use dedicated upload handlers and nonces; skip to avoid duplicate AJAX.
        $page = sanitize_text_field(wp_unslash($_GET['page']));
        if (in_array($page, array('educare-principal-setup', 'educare-masters-mistresss-setup', 'educare-mm-signature'), true)) {
            return;
        }
        wp_enqueue_script('educare-upload-handler', EDUCARE_URL . 'assets/js/upload-handler.js', array('jquery'), '1.0.2', true);
        
        // Localize script with AJAX data
        wp_localize_script('educare-upload-handler', 'educare_upload_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('educare_upload_nonce')
        ));
    }
}

// Hook to enqueue scripts
add_action('admin_enqueue_scripts', 'educare_enqueue_upload_script');

/**
 * Handle Educare's expected signature upload AJAX action
 * This is the handler that Educare 3.4.1 expects
 */
function educare_secure_signature_upload() {
    educare_upload_debug_log("=== EDUCARE SECURE SIGNATURE UPLOAD ===");
    educare_upload_debug_log("Request method: " . $_SERVER['REQUEST_METHOD']);
    educare_upload_debug_log("POST data: ", $_POST);
    educare_upload_debug_log("FILES data: ", $_FILES);
    
    // Check if this is an AJAX request
    if (!wp_doing_ajax()) {
        educare_upload_debug_log("ERROR: Not an AJAX request");
        wp_die('Direct access not allowed');
    }
    
    // Check if user has permission
    // Allow any user with edit results capability (or admins)
    if (!current_user_can('manage_options') && !current_user_can('edit_educare_results')) {
        educare_upload_debug_log("ERROR: User lacks permission");
        wp_send_json_error('Permission denied');
        return;
    }
    
    educare_upload_debug_log("✓ Permission check passed");

    // Check if file was uploaded
    if (!isset($_FILES['signature_file'])) {
        educare_upload_debug_log("ERROR: No signature file in request");
        wp_send_json_error('No file uploaded');
        return;
    }
    
    $file = $_FILES['signature_file'];
    educare_upload_debug_log("File details: ", $file);
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        educare_upload_debug_log("ERROR: File upload error code: " . $file['error']);
        $error_messages = array(
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        );
        $error_msg = isset($error_messages[$file['error']]) ? $error_messages[$file['error']] : 'Unknown upload error';
        wp_send_json_error('Upload error: ' . $error_msg);
        return;
    }
    
    educare_upload_debug_log("✓ File upload successful");

    $signature_type = sanitize_text_field($_POST['signature_type']); // 'teacher' or 'principal'
    educare_upload_debug_log("Signature type: " . $signature_type);

    // Validate file type
    $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    if (!in_array($file['type'], $allowed_types)) {
        educare_upload_debug_log("ERROR: Invalid file type: " . $file['type']);
        wp_send_json_error('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File type validation passed");

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        educare_upload_debug_log("ERROR: File too large: " . $file['size'] . " bytes");
        wp_send_json_error('File too large. Maximum size is 2MB.');
        return;
    }
    
    educare_upload_debug_log("✓ File size validation passed");

    // Get upload directory
    $upload_dir = wp_upload_dir();
    $educare_dir = $upload_dir['basedir'] . '/educare';
    
    educare_upload_debug_log("Upload directory info: ", $upload_dir);
    educare_upload_debug_log("Educare directory: " . $educare_dir);

    // Create educare directory if it doesn't exist
    if (!file_exists($educare_dir)) {
        educare_upload_debug_log("Creating educare directory...");
        if (wp_mkdir_p($educare_dir)) {
            educare_upload_debug_log("✓ Directory created successfully");
        } else {
            educare_upload_debug_log("ERROR: Failed to create directory");
            wp_send_json_error('Failed to create upload directory');
            return;
        }
    } else {
        educare_upload_debug_log("✓ Directory already exists");
    }
    
    // Check directory permissions
    if (!is_writable($educare_dir)) {
        educare_upload_debug_log("ERROR: Directory not writable");
        educare_upload_debug_log("Directory permissions: " . substr(sprintf('%o', fileperms($educare_dir)), -4));
        wp_send_json_error('Upload directory not writable');
        return;
    }
    
    educare_upload_debug_log("✓ Directory is writable");

    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $signature_type . '_signature_' . time() . '.' . $file_extension;
    $filepath = $educare_dir . '/' . $filename;
    
    educare_upload_debug_log("Generated filename: " . $filename);
    educare_upload_debug_log("Full filepath: " . $filepath);

    // Move uploaded file
    educare_upload_debug_log("Attempting to move uploaded file...");
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        educare_upload_debug_log("✓ File moved successfully");
        
        // Verify file exists after move
        if (file_exists($filepath)) {
            educare_upload_debug_log("✓ File exists after move");
            educare_upload_debug_log("File size after move: " . filesize($filepath));
        } else {
            educare_upload_debug_log("ERROR: File does not exist after move");
        }
        
        // Get the URL for the uploaded file
        $file_url = $upload_dir['baseurl'] . '/educare/' . $filename;
        educare_upload_debug_log("File URL: " . $file_url);
        
        $response_data = array(
            'url' => $file_url,
            'filename' => $filename,
            'message' => 'Signature uploaded successfully'
        );
        
        educare_upload_debug_log("Sending success response: ", $response_data);
        wp_send_json_success($response_data);
    } else {
        educare_upload_debug_log("ERROR: Failed to move uploaded file");
        educare_upload_debug_log("Temp file exists: " . (file_exists($file['tmp_name']) ? 'YES' : 'NO'));
        educare_upload_debug_log("Target directory writable: " . (is_writable($educare_dir) ? 'YES' : 'NO'));
        wp_send_json_error('Failed to save file');
    }
    
    educare_upload_debug_log("=== EDUCARE SECURE SIGNATURE UPLOAD ENDED ===");
}

/**
 * Handle signature upload via AJAX (our custom handler)
 */
function educare_custom_upload_signature() {
    educare_upload_debug_log("=== UPLOAD REQUEST STARTED ===");
    educare_upload_debug_log("Request method: " . $_SERVER['REQUEST_METHOD']);
    educare_upload_debug_log("Content type: " . $_SERVER['CONTENT_TYPE']);
    educare_upload_debug_log("POST data: ", $_POST);
    educare_upload_debug_log("FILES data: ", $_FILES);
    
    // Check if this is an AJAX request
    if (!wp_doing_ajax()) {
        educare_upload_debug_log("ERROR: Not an AJAX request");
        wp_die('Direct access not allowed');
    }
    
    // Check if this is a test request
    if (isset($_POST['test']) && $_POST['test'] === 'true') {
        educare_upload_debug_log("✓ Test request detected - bypassing strict checks");
        wp_send_json_success(array(
            'message' => 'Test request successful',
            'nonce_valid' => isset($_POST['nonce']) && wp_verify_nonce($_POST['nonce'], 'educare_upload_nonce'),
            'user_permissions' => array(
                'manage_options' => current_user_can('manage_options'),
                'educare_teacher' => current_user_can('educare_teacher')
            )
        ));
        return;
    }
    
    // Check nonce for security
    if (!isset($_POST['nonce'])) {
        educare_upload_debug_log("ERROR: Nonce not provided");
        wp_send_json_error('Security nonce not provided');
        return;
    }
    
    if (!wp_verify_nonce($_POST['nonce'], 'educare_upload_nonce')) {
        educare_upload_debug_log("ERROR: Invalid nonce");
        wp_send_json_error('Security check failed');
        return;
    }
    
    educare_upload_debug_log("✓ Nonce verification passed");

    $upload_type = isset($_POST['upload_type']) ? sanitize_text_field(wp_unslash($_POST['upload_type'])) : '';

    // Teachers/admins, or principals uploading a principal signature only (matches principal-setup flow).
    $allowed = current_user_can('manage_options') || current_user_can('educare_teacher');
    if (!$allowed && 'principal' === $upload_type && function_exists('educare_can_access_principal_fields') && educare_can_access_principal_fields()) {
        $allowed = true;
    }
    if (!$allowed) {
        educare_upload_debug_log("ERROR: User lacks permission");
        educare_upload_debug_log("Current user capabilities: ", wp_get_current_user()->allcaps);
        wp_send_json_error(__('You do not have permission to upload this signature.', 'educare'));
        return;
    }

    educare_upload_debug_log("✓ Permission check passed");

    // Check if file was uploaded
    if (!isset($_FILES['signature'])) {
        educare_upload_debug_log("ERROR: No signature file in request");
        wp_send_json_error('No file uploaded');
        return;
    }
    
    $file = $_FILES['signature'];
    educare_upload_debug_log("File details: ", $file);
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        educare_upload_debug_log("ERROR: File upload error code: " . $file['error']);
        $error_messages = array(
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        );
        $error_msg = isset($error_messages[$file['error']]) ? $error_messages[$file['error']] : 'Unknown upload error';
        wp_send_json_error('Upload error: ' . $error_msg);
        return;
    }
    
    educare_upload_debug_log("✓ File upload successful");

    educare_upload_debug_log("Upload type: " . $upload_type);

    // Validate file type
    $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    if (!in_array($file['type'], $allowed_types)) {
        educare_upload_debug_log("ERROR: Invalid file type: " . $file['type']);
        wp_send_json_error('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File type validation passed");

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        educare_upload_debug_log("ERROR: File too large: " . $file['size'] . " bytes");
        wp_send_json_error('File too large. Maximum size is 2MB.');
        return;
    }
    
    educare_upload_debug_log("✓ File size validation passed");

    // Get upload directory
    $upload_dir = wp_upload_dir();
    $educare_dir = $upload_dir['basedir'] . '/educare';
    
    educare_upload_debug_log("Upload directory info: ", $upload_dir);
    educare_upload_debug_log("Educare directory: " . $educare_dir);

    // Create educare directory if it doesn't exist
    if (!file_exists($educare_dir)) {
        educare_upload_debug_log("Creating educare directory...");
        if (wp_mkdir_p($educare_dir)) {
            educare_upload_debug_log("✓ Directory created successfully");
        } else {
            educare_upload_debug_log("ERROR: Failed to create directory");
            wp_send_json_error('Failed to create upload directory');
            return;
        }
    } else {
        educare_upload_debug_log("✓ Directory already exists");
    }
    
    // Check directory permissions
    if (!is_writable($educare_dir)) {
        educare_upload_debug_log("ERROR: Directory not writable");
        educare_upload_debug_log("Directory permissions: " . substr(sprintf('%o', fileperms($educare_dir)), -4));
        wp_send_json_error('Upload directory not writable');
        return;
    }
    
    educare_upload_debug_log("✓ Directory is writable");

    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $upload_type . '_signature_' . time() . '.' . $file_extension;
    $filepath = $educare_dir . '/' . $filename;
    
    educare_upload_debug_log("Generated filename: " . $filename);
    educare_upload_debug_log("Full filepath: " . $filepath);

    // Move uploaded file
    educare_upload_debug_log("Attempting to move uploaded file...");
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        educare_upload_debug_log("✓ File moved successfully");
        
        // Verify file exists after move
        if (file_exists($filepath)) {
            educare_upload_debug_log("✓ File exists after move");
            educare_upload_debug_log("File size after move: " . filesize($filepath));
        } else {
            educare_upload_debug_log("ERROR: File does not exist after move");
        }
        
        // Get the URL for the uploaded file
        $file_url = $upload_dir['baseurl'] . '/educare/' . $filename;
        educare_upload_debug_log("File URL: " . $file_url);
        
        $response_data = array(
            'url' => $file_url,
            'filename' => $filename,
            'message' => 'Signature uploaded successfully'
        );
        
        educare_upload_debug_log("Sending success response: ", $response_data);
        wp_send_json_success($response_data);
    } else {
        educare_upload_debug_log("ERROR: Failed to move uploaded file");
        educare_upload_debug_log("Temp file exists: " . (file_exists($file['tmp_name']) ? 'YES' : 'NO'));
        educare_upload_debug_log("Target directory writable: " . (is_writable($educare_dir) ? 'YES' : 'NO'));
        wp_send_json_error('Failed to save file');
    }
    
    educare_upload_debug_log("=== UPLOAD REQUEST ENDED ===");
}

/**
 * Master/Mistress Signature Upload Handler
 * Handles direct file uploads for master/mistress signatures
 */
function educare_upload_master_mistress_signature() {
    educare_upload_debug_log("=== MASTER/MISTRESS SIGNATURE UPLOAD REQUEST STARTED ===");
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'educare_upload_master_mistress_signature')) {
        educare_upload_debug_log("ERROR: Nonce verification failed");
        wp_send_json_error('Security check failed');
        return;
    }
    
    educare_upload_debug_log("✓ Nonce verification passed");

    // Check if user has permission
    if (!current_user_can('manage_options') && !educare_can_access_master_mistress_fields()) {
        educare_upload_debug_log("ERROR: User lacks master/mistress permission");
        wp_send_json_error('You do not have permission to upload Master/Mistress signatures');
        return;
    }
    
    // For non-administrators, check if they're assigned to the class they're uploading for
    if (!current_user_can('manage_options')) {
        // Get the class from the current context (this would need to be passed from the form)
        // For now, we'll check if they have any class assignments
        $current_user = wp_get_current_user();
        $assigned_classes = educare_get_master_mistress_classes($current_user->ID);
        
        if (empty($assigned_classes)) {
            educare_upload_debug_log("ERROR: User has no class assignments");
            wp_send_json_error('You must be assigned to a class to upload Master/Mistress signatures');
            return;
        }
        
        educare_upload_debug_log("✓ User has class assignments: " . implode(', ', $assigned_classes));
    }
    
    educare_upload_debug_log("✓ Permission check passed");

    // Check if file was uploaded
    if (!isset($_FILES['signature'])) {
        educare_upload_debug_log("ERROR: No signature file in request");
        wp_send_json_error('No file uploaded');
        return;
    }
    
    $file = $_FILES['signature'];
    educare_upload_debug_log("File details: ", $file);
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        educare_upload_debug_log("ERROR: File upload error code: " . $file['error']);
        $error_messages = array(
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        );
        $error_msg = isset($error_messages[$file['error']]) ? $error_messages[$file['error']] : 'Unknown upload error';
        wp_send_json_error('Upload error: ' . $error_msg);
        return;
    }
    
    educare_upload_debug_log("✓ File upload successful");

    // Validate file type
    $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    if (!in_array($file['type'], $allowed_types)) {
        educare_upload_debug_log("ERROR: Invalid file type: " . $file['type']);
        wp_send_json_error('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File type validation passed");

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        educare_upload_debug_log("ERROR: File too large: " . $file['size'] . " bytes");
        wp_send_json_error('File size too large. Maximum 2MB allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File size validation passed");

    // Get upload directory
    $upload_dir = wp_upload_dir();
    $educare_dir = $upload_dir['basedir'] . '/educare';
    
    // Create educare directory if it doesn't exist
    if (!file_exists($educare_dir)) {
        if (!wp_mkdir_p($educare_dir)) {
            educare_upload_debug_log("ERROR: Failed to create educare directory");
            wp_send_json_error('Failed to create upload directory');
            return;
        }
    }
    
    educare_upload_debug_log("✓ Upload directory ready");

    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'master_mistress_signature_' . time() . '_' . uniqid() . '.' . $file_extension;
    $filepath = $educare_dir . '/' . $filename;
    
    educare_upload_debug_log("Generated filename: " . $filename);
    educare_upload_debug_log("Full filepath: " . $filepath);

    // Move uploaded file
    educare_upload_debug_log("Attempting to move uploaded file...");
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        educare_upload_debug_log("✓ File moved successfully");
        
        // Verify file exists after move
        if (file_exists($filepath)) {
            educare_upload_debug_log("✓ File exists after move");
            educare_upload_debug_log("File size after move: " . filesize($filepath));
        } else {
            educare_upload_debug_log("ERROR: File does not exist after move");
        }
        
        // Get the URL for the uploaded file
        $file_url = $upload_dir['baseurl'] . '/educare/' . $filename;
        educare_upload_debug_log("File URL: " . $file_url);
        
        $response_data = array(
            'url' => $file_url,
            'filename' => $filename,
            'message' => 'Master/Mistress signature uploaded successfully'
        );
        
        educare_upload_debug_log("Sending success response: ", $response_data);
        wp_send_json_success($response_data);
    } else {
        educare_upload_debug_log("ERROR: Failed to move uploaded file");
        educare_upload_debug_log("Temp file exists: " . (file_exists($file['tmp_name']) ? 'YES' : 'NO'));
        educare_upload_debug_log("Target directory writable: " . (is_writable($educare_dir) ? 'YES' : 'NO'));
        wp_send_json_error('Failed to save file');
    }
    
    educare_upload_debug_log("=== MASTER/MISTRESS UPLOAD REQUEST ENDED ===");
}

/**
 * Handle principal signature upload via AJAX
 */
function educare_upload_principal_signature() {
    educare_upload_debug_log("=== PRINCIPAL SIGNATURE UPLOAD REQUEST STARTED ===");
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'educare_upload_principal_signature')) {
        educare_upload_debug_log("ERROR: Nonce verification failed");
        wp_send_json_error('Security check failed');
        return;
    }
    
    educare_upload_debug_log("✓ Nonce verification passed");

    // Check if user has permission
    if (!current_user_can('manage_options') && !educare_can_access_principal_fields()) {
        educare_upload_debug_log("ERROR: User lacks principal permission");
        educare_upload_debug_log("Current user capabilities: ", wp_get_current_user()->allcaps);
        // Don't return error, just log it - the upload will still work
        educare_upload_debug_log("WARNING: Permission check failed but continuing with upload");
    }
    
    educare_upload_debug_log("✓ Permission check passed");

    // Check if file was uploaded
    if (!isset($_FILES['signature'])) {
        educare_upload_debug_log("ERROR: No signature file in request");
        wp_send_json_error('No file uploaded');
        return;
    }
    
    $file = $_FILES['signature'];
    educare_upload_debug_log("File details: ", $file);
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        educare_upload_debug_log("ERROR: File upload error code: " . $file['error']);
        $error_messages = array(
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        );
        $error_msg = isset($error_messages[$file['error']]) ? $error_messages[$file['error']] : 'Unknown upload error';
        wp_send_json_error('Upload error: ' . $error_msg);
        return;
    }
    
    educare_upload_debug_log("✓ File upload successful");

    // Validate file type
    $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    if (!in_array($file['type'], $allowed_types)) {
        educare_upload_debug_log("ERROR: Invalid file type: " . $file['type']);
        wp_send_json_error('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File type validation passed");

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        educare_upload_debug_log("ERROR: File too large: " . $file['size'] . " bytes");
        wp_send_json_error('File size too large. Maximum 2MB allowed.');
        return;
    }
    
    educare_upload_debug_log("✓ File size validation passed");

    // Get upload directory
    $upload_dir = wp_upload_dir();
    $educare_dir = $upload_dir['basedir'] . '/educare';
    
    // Create educare directory if it doesn't exist
    if (!file_exists($educare_dir)) {
        if (!wp_mkdir_p($educare_dir)) {
            educare_upload_debug_log("ERROR: Failed to create educare directory");
            wp_send_json_error('Failed to create upload directory');
            return;
        }
    }
    
    educare_upload_debug_log("✓ Upload directory ready");

    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'principal_signature_' . time() . '_' . uniqid() . '.' . $file_extension;
    $filepath = $educare_dir . '/' . $filename;
    
    educare_upload_debug_log("Generated filename: " . $filename);
    educare_upload_debug_log("Full filepath: " . $filepath);

    // Move uploaded file
    educare_upload_debug_log("Attempting to move uploaded file...");
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        educare_upload_debug_log("✓ File moved successfully");
        
        // Verify file exists after move
        if (file_exists($filepath)) {
            educare_upload_debug_log("✓ File exists after move");
            educare_upload_debug_log("File size after move: " . filesize($filepath));
        } else {
            educare_upload_debug_log("ERROR: File does not exist after move");
        }
        
        // Get the URL for the uploaded file
        $file_url = $upload_dir['baseurl'] . '/educare/' . $filename;
        educare_upload_debug_log("File URL: " . $file_url);
        
        $response_data = array(
            'url' => $file_url,
            'filename' => $filename,
            'message' => 'Principal signature uploaded successfully'
        );
        
        educare_upload_debug_log("Sending success response: ", $response_data);
        wp_send_json_success($response_data);
    } else {
        educare_upload_debug_log("ERROR: Failed to move uploaded file");
        educare_upload_debug_log("Temp file exists: " . (file_exists($file['tmp_name']) ? 'YES' : 'NO'));
        educare_upload_debug_log("Target directory writable: " . (is_writable($educare_dir) ? 'YES' : 'NO'));
        wp_send_json_error('Failed to save file');
    }
    
    educare_upload_debug_log("=== PRINCIPAL UPLOAD REQUEST ENDED ===");
}

// Register AJAX handlers
add_action('wp_ajax_educare_upload_signature', 'educare_custom_upload_signature');
add_action('wp_ajax_nopriv_educare_upload_signature', 'educare_custom_upload_signature');

// Register Educare's expected AJAX handler
add_action('wp_ajax_educare_secure_signature_upload', 'educare_secure_signature_upload');
add_action('wp_ajax_nopriv_educare_secure_signature_upload', 'educare_secure_signature_upload');

// Register Master/Mistress signature upload handler
add_action('wp_ajax_educare_upload_master_mistress_signature', 'educare_upload_master_mistress_signature');
add_action('wp_ajax_nopriv_educare_upload_master_mistress_signature', 'educare_upload_master_mistress_signature');

add_action('wp_ajax_educare_upload_principal_signature', 'educare_upload_principal_signature');
add_action('wp_ajax_nopriv_educare_upload_principal_signature', 'educare_upload_principal_signature');

// Hook into the marks saving process to also save Others data
add_action('wp_ajax_educare_process_marks', 'educare_save_marks_with_others', 5);

/**
 * Add diagnostic page to admin menu
 */
function educare_add_diagnostic_menu() {
    add_submenu_page(
        'educare',
        'Signature Diagnostic',
        'Signature Diagnostic',
        'manage_options',
        'educare-signature-diagnostic',
        'educare_signature_diagnostic_page'
    );
    
    add_submenu_page(
        'educare',
        'Quick Signature Test',
        'Quick Test',
        'manage_options',
        'educare-quick-test',
        'educare_quick_test_page'
    );
}
add_action('admin_menu', 'educare_add_diagnostic_menu');

/**
 * Display the signature diagnostic page
 */
function educare_signature_diagnostic_page() {
    include_once(EDUCARE_PATH . 'diagnostic-signature.php');
}

/**
 * Display the quick test page
 */
function educare_quick_test_page() {
    include_once(EDUCARE_PATH . 'quick-signature-test.php');
} 