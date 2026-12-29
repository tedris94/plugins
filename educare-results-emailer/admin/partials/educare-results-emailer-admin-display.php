<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap" style="max-width: 100% !important; margin: 0 !important; padding: 20px !important; box-sizing: border-box;">
    <h1 style="margin-bottom: 30px;"><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php
    // Get the admin instance to check permissions
    global $educare_results_emailer_admin;
    
    // Check if user should see sections - this will properly control what gets rendered
    $can_see_pdf_generation = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('pdf-generation');
    $can_see_pdf_merging = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('pdf-merging');
    $can_see_script_management = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('script-management');
    $can_see_whatsapp = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('whatsapp-integration');
    $can_see_teacher_email = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('teacher-email');
    $can_see_teacher_template = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('teacher-email-template');
    $can_see_smtp_settings = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('smtp-settings');
    $can_see_email_template = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('email-template');
    $can_see_role_assignment = !$educare_results_emailer_admin || $educare_results_emailer_admin->should_show_section('role-assignment');
    ?>

    <?php if ($can_see_pdf_generation) : ?>
    <!-- PDF Generation Section -->
    <div class="card collapsible-section" data-section="pdf-generation">
        <div class="section-header">
            <h2>📄 PDF Generation</h2>
            <button type="button" class="collapse-toggle" data-target="pdf-generation-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="pdf-generation-content" style="display: none;">
        <p>Generate PDFs for students before sending emails. PDFs will be stored in the <code>/wp-content/uploads/educare-student-pdfs/</code> folder.</p>
        
        <div class="pdf-generation-controls">
            <h3>Generate PDFs</h3>
            <div class="form-group">
                <label for="pdf_class">Class:</label>
                <select id="pdf_class" name="pdf_class">
                    <option value="">Select Class</option>
                    <?php
                    global $wpdb;
                    $table = $wpdb->prefix . 'educare_results';
                    $classes = $wpdb->get_col("SELECT DISTINCT Class FROM $table ORDER BY Class");
                    foreach ($classes as $class) {
                        echo '<option value="' . esc_attr($class) . '">' . esc_html($class) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="pdf_year">Year:</label>
                <select id="pdf_year" name="pdf_year">
                    <option value="">Select Year</option>
                    <?php
                    $years = $wpdb->get_col("SELECT DISTINCT Year FROM $table ORDER BY Year DESC");
                    foreach ($years as $year) {
                        echo '<option value="' . esc_attr($year) . '">' . esc_html($year) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="pdf_exam">Exam:</label>
                <select id="pdf_exam" name="pdf_exam">
                    <option value="">Select Exam</option>
                    <?php
                    $exams = $wpdb->get_col("SELECT DISTINCT Exam FROM $table ORDER BY Exam");
                    foreach ($exams as $exam) {
                        echo '<option value="' . esc_attr($exam) . '">' . esc_html($exam) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="pdf_group">Group (Optional):</label>
                <select id="pdf_group" name="pdf_group">
                    <option value="">All Groups</option>
                    <?php
                    $groups = $wpdb->get_col("SELECT DISTINCT `Group` FROM $table WHERE `Group` IS NOT NULL AND `Group` != '' ORDER BY `Group`");
                    foreach ($groups as $group) {
                        echo '<option value="' . esc_attr($group) . '">' . esc_html($group) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <button type="button" id="load_pdf_students" class="button button-secondary">Load Students</button>
            <button type="button" id="generate_pdfs" class="button button-primary" style="display: none;">Generate PDFs</button>
        </div>
        
        <div id="pdf_students_list" style="display: none;">
            <h3>Students for PDF Generation</h3>
            <div id="pdf_students_table"></div>
        </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_see_pdf_generation) : ?>
    <!-- PDF Status Section -->
    <div class="card collapsible-section" data-section="pdf-status">
        <div class="section-header">
            <h2>📊 PDF Status</h2>
            <button type="button" class="collapse-toggle" data-target="pdf-status-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="pdf-status-content" style="display: none;">
            <p>View and manage all generated PDF files. Filter by year (e.g., 20242025, 20252026) or any text in the filename.</p>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="pdf_filter" style="display: block; margin-bottom: 5px;"><strong>Filter by Filename:</strong></label>
                <input type="text" id="pdf_filter" name="pdf_filter" placeholder="e.g., 20242025, 20252026, or any text" style="width: 300px; padding: 5px;">
                <button type="button" id="clear_pdf_filter" class="button button-secondary" style="margin-left: 10px;">Clear Filter</button>
            </div>
            
            <div id="pdf_status_content"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_see_pdf_merging) : ?>
    <!-- PDF Merging Section - Hidden from Exam Admin -->
    <div class="card collapsible-section" data-section="pdf-merging">
        <div class="section-header">
            <h2>🔗 PDF Merging</h2>
            <button type="button" class="collapse-toggle" data-target="pdf-merging-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="pdf-merging-content" style="display: none;">
            <p>Merge student result PDFs with their answer scripts. This creates combined PDFs that include both the results and the original answer scripts.</p>
            
            <div class="pdf-merging-controls">
                <h3>Bulk PDF Merging</h3>
                <div class="form-group">
                    <label for="merge_class">Class:</label>
                    <select id="merge_class" name="merge_class">
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class) { ?>
                            <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="merge_year">Year:</label>
                    <select id="merge_year" name="merge_year">
                        <option value="">Select Year</option>
                        <?php foreach ($years as $year) { ?>
                            <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="merge_exam">Exam:</label>
                    <select id="merge_exam" name="merge_exam">
                        <option value="">Select Exam</option>
                        <?php foreach ($exams as $exam) { ?>
                            <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <button type="button" id="merge_bulk_pdfs" class="button button-primary">Merge Bulk PDFs</button>
                <button type="button" id="view_merged_pdfs" class="button button-secondary">View Merged PDFs</button>
            </div>
            
            <div id="merge_status" style="display: none;">
                <h3>Merge Status</h3>
                <div id="merge_status_content"></div>
            </div>
            
            <div id="merged_pdfs_list" style="display: none;">
                <h3>Merged PDFs</h3>
                <div id="merged_pdfs_table"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_see_script_management) : ?>
    <!-- Script Management Section -->
    <div class="card collapsible-section" data-section="script-management">
        <div class="section-header">
            <h2>📝 Student Script Management</h2>
            <button type="button" class="collapse-toggle" data-target="script-management-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="script-management-content" style="display: none;">
        <p>Upload and manage student exam scripts. Scripts will be stored in the <code>/wp-content/uploads/educare-student-scripts/</code> folder and automatically attached to emails.</p>
        
        <div class="script-config-controls">
            <h3>Script Configuration</h3>
            <div class="form-group">
                <label for="school_prefix">School Registration Prefix</label>
                <input type="text" id="school_prefix" name="school_prefix" placeholder="e.g., HMIS/2025/" value="<?php echo esc_attr(get_option('educare_school_prefix', 'HMIS/2025/')); ?>">
                <small>This prefix will be automatically added to registration numbers when matching scripts. Leave empty if not needed.</small>
            </div>
            <button type="button" id="save_prefix" class="button button-primary">Save Prefix</button>
            <button type="button" id="migrate_scripts" class="button button-secondary">Migrate Existing Scripts</button>
            <small>Use this if you have scripts uploaded before the prefix system was implemented.</small>
        </div>
        
        <!-- Single Script Upload Section -->
        <div class="script-upload-controls">
            <h3>Upload Single Student Script</h3>
            <div class="form-group">
                <label for="script_class">Class:</label>
                <select id="script_class" name="script_class" required>
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class) { ?>
                        <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="script_year">Year:</label>
                <select id="script_year" name="script_year" required>
                    <option value="">Select Year</option>
                    <?php foreach ($years as $year) { ?>
                        <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="script_exam">Exam:</label>
                <select id="script_exam" name="script_exam" required>
                    <option value="">Select Exam</option>
                    <?php foreach ($exams as $exam) { ?>
                        <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="script_group">Group (Optional):</label>
                <select id="script_group" name="script_group">
                    <option value="">All Groups</option>
                    <?php foreach ($groups as $group) { ?>
                        <option value="<?php echo esc_attr($group); ?>"><?php echo esc_html($group); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="script_reg_no">Student Registration No:</label>
                <input type="text" id="script_reg_no" name="script_reg_no" placeholder="Enter student registration number" required />
            </div>
            
            <div class="form-group">
                <label for="script_file">Script File (PDF):</label>
                <input type="file" id="script_file" name="script_file" accept=".pdf" required />
                <small>Only PDF files are allowed. File will be renamed as: {reg_no}_Script_{exam}_{year}.pdf</small>
            </div>
            
            <button type="button" id="upload_script" class="button button-primary">Upload Script</button>
        </div>

        <!-- Bulk Script Upload Section -->
        <div class="bulk-script-upload-controls" style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd;">
            <h3>Bulk Upload Student Scripts</h3>
            <p><strong>Upload multiple scripts at once for faster processing.</strong> Perfect for classes with 100+ students.</p>
            
            <div class="form-group">
                <label for="bulk_script_class">Class:</label>
                <select id="bulk_script_class" name="bulk_script_class" required>
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class) { ?>
                        <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="bulk_script_year">Year:</label>
                <select id="bulk_script_year" name="bulk_script_year" required>
                    <option value="">Select Year</option>
                    <?php foreach ($years as $year) { ?>
                        <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="bulk_script_exam">Exam:</label>
                <select id="bulk_script_exam" name="bulk_script_exam" required>
                    <option value="">Select Exam</option>
                    <?php foreach ($exams as $exam) { ?>
                        <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="bulk_script_group">Group (Optional):</label>
                <select id="bulk_script_group" name="bulk_script_group">
                    <option value="">All Groups</option>
                    <?php foreach ($groups as $group) { ?>
                        <option value="<?php echo esc_attr($group); ?>"><?php echo esc_html($group); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="bulk_script_files">Script Files (PDF):</label>
                <input type="file" id="bulk_script_files" name="bulk_script_files[]" accept=".pdf" multiple required />
                <small>
                    <strong>Instructions:</strong><br>
                    • Select multiple PDF files at once (Ctrl+Click or Cmd+Click)<br>
                    • Files should be named with student registration numbers (e.g., "12345.pdf", "67890.pdf")<br>
                    • Only PDF files are allowed<br>
                    • Files will be automatically renamed as: {reg_no}_Script_{exam}_{year}.pdf
                </small>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" id="bulk_auto_rename" checked />
                    Auto-rename files based on registration numbers
                </label>
                <small>If unchecked, files will keep their original names but still be processed.</small>
            </div>
            
            <button type="button" id="bulk_upload_scripts" class="button button-primary">Upload All Scripts</button>
            <button type="button" id="clear_bulk_files" class="button button-secondary">Clear Selection</button>
        </div>
        
        <div class="script-management-controls">
            <h3>Manage Scripts</h3>
            <div class="form-group">
                <label for="manage_script_class">Class:</label>
                <select id="manage_script_class" name="manage_script_class">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class) { ?>
                        <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="manage_script_year">Year:</label>
                <select id="manage_script_year" name="manage_script_year">
                    <option value="">All Years</option>
                    <?php foreach ($years as $year) { ?>
                        <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="manage_script_exam">Exam:</label>
                <select id="manage_script_exam" name="manage_script_exam">
                    <option value="">All Exams</option>
                    <?php foreach ($exams as $exam) { ?>
                        <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="manage_script_group">Group:</label>
                <select id="manage_script_group" name="manage_script_group">
                    <option value="">All Groups</option>
                    <?php foreach ($groups as $group) { ?>
                        <option value="<?php echo esc_attr($group); ?>"><?php echo esc_html($group); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <button type="button" id="load_scripts" class="button button-secondary">Load Scripts</button>
            <button type="button" id="delete_all_scripts" class="button button-danger">Delete All Scripts</button>
        </div>
        
        <div id="scripts_list" style="display: none;">
            <h3>Uploaded Scripts</h3>
            <div id="scripts_table"></div>
        </div>
        
        <div id="script_upload_status" style="display: none;">
            <h3>Script Upload Status</h3>
            <div id="script_upload_status_content"></div>
        </div>
        
        <div id="bulk_script_upload_status" style="display: none;">
            <h3>Bulk Upload Status</h3>
            <div id="bulk_script_upload_status_content"></div>
            <div id="bulk_upload_progress" style="display: none;">
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%;"></div>
                </div>
                <div class="progress-text">0% Complete</div>
            </div>
        </div>
        </div>
    </div>

    <!-- Single Email Section -->
    <div class="card collapsible-section" data-section="single-email">
        <div class="section-header">
            <h2>📧 Send Single Result Email</h2>
            <button type="button" class="collapse-toggle" data-target="single-email-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="single-email-content" style="display: none;">
        <p>Send a result email to a single student's parent.</p>
        
        <div class="single-email-controls">
            <div class="form-group">
                <label for="single_student">Select Student:</label>
                <select id="single_student" name="single_student">
                    <option value="">Select Student</option>
                    <?php
                    $students = $wpdb->get_results("SELECT id, Name, Roll_No, Class, Year, Exam FROM $table ORDER BY Name");
                    foreach ($students as $student) {
                        $display_name = $student->Name . ' (' . $student->Roll_No . ') - ' . $student->Class . ' - ' . $student->Exam;
                        echo '<option value="' . esc_attr($student->id) . '">' . esc_html($display_name) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="parent_email">Parent Email:</label>
                <input type="email" id="parent_email" name="parent_email" placeholder="Enter parent email address" />
            </div>
            
            <div class="form-group">
                <label for="single_email_attachment">Attachment Type:</label>
                <select id="single_email_attachment" name="single_email_attachment">
                    <option value="result">Result PDF Only</option>
                    <option value="script">Script PDF Only</option>
                    <option value="both">Both Result + Script PDFs</option>
                    <option value="none">No Attachment</option>
                </select>
                <small>Choose which attachment(s) to include in the email</small>
            </div>
            
            <button type="button" id="send_single_email" class="button button-primary">Send Single Email</button>
            <button type="button" id="preview_result" class="button button-secondary">Preview Result</button>
        </div>
        
        <div id="single_email_status" style="display: none;">
            <h3>Email Status</h3>
            <div id="single_email_status_content"></div>
        </div>
        </div>
    </div>
    
    <!-- Email Sending Section -->
    <div class="card collapsible-section" data-section="email-sending">
        <div class="section-header">
            <h2>📧 Bulk Send Results via Email</h2>
            <button type="button" class="collapse-toggle" data-target="email-sending-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="email-sending-content" style="display: none;">
        <p>Send result PDFs to parents via email. Make sure PDFs are generated first.</p>
        
        <div class="email-controls">
            <h3>Select Students for Email</h3>
            <div class="form-group">
                <label for="email_class">Class:</label>
                <select id="email_class" name="email_class">
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class) { ?>
                        <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="email_year">Year:</label>
                <select id="email_year" name="email_year">
                    <option value="">Select Year</option>
                    <?php foreach ($years as $year) { ?>
                        <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="email_exam">Exam:</label>
                <select id="email_exam" name="email_exam">
                    <option value="">Select Exam</option>
                    <?php foreach ($exams as $exam) { ?>
                        <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="email_group">Group (Optional):</label>
                <select id="email_group" name="email_group">
                    <option value="">All Groups</option>
                    <?php foreach ($groups as $group) { ?>
                        <option value="<?php echo esc_attr($group); ?>"><?php echo esc_html($group); ?></option>
                    <?php } ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="bulk_email_attachment">Attachment Type:</label>
                <select id="bulk_email_attachment" name="bulk_email_attachment">
                    <option value="result">Result PDF Only</option>
                    <option value="script">Script PDF Only</option>
                    <option value="both">Both Result + Script PDFs</option>
                    <option value="none">No Attachment</option>
                </select>
                <small>Choose which attachment(s) to include in all emails</small>
            </div>
            
            <button type="button" id="load_email_students" class="button button-secondary">Load Students</button>
            <button type="button" id="send_bulk_emails" class="button button-primary" style="display: none;">Send Bulk Emails</button>
        </div>
        
        <div id="email_students_list" style="display: none;">
            <h3>Students for Email</h3>
            <div id="email_students_table"></div>
        </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_see_whatsapp) : ?>
    <!-- WhatsApp Integration Section - Hidden from Exam Admin -->
    <div class="card collapsible-section" data-section="whatsapp-integration">
        <div class="section-header">
            <h2>📱 WhatsApp Integration</h2>
            <button type="button" class="collapse-toggle" data-target="whatsapp-integration-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="whatsapp-integration-content" style="display: none;">
        <p>Send student results directly to parents via WhatsApp with PDF attachments. Configure your WhatsApp Business API settings below.</p>
        
        <!-- WhatsApp Settings -->
        <div class="whatsapp-settings-section">
            <h3>⚙️ WhatsApp Business API Settings</h3>
            <form method="post" action="">
                <?php wp_nonce_field('educare_whatsapp_settings', 'whatsapp_settings_nonce'); ?>
                <div class="form-group">
                    <label for="whatsapp_enabled">Enable WhatsApp:</label>
                    <input type="checkbox" name="whatsapp_enabled" id="whatsapp_enabled" value="1" <?php checked(get_option('educare_whatsapp_enabled', '0'), '1'); ?> />
                    <span class="description">Enable WhatsApp integration</span>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_access_token">Access Token:</label>
                    <input type="text" name="whatsapp_access_token" id="whatsapp_access_token" class="regular-text" 
                           value="<?php echo esc_attr(get_option('educare_whatsapp_access_token', '')); ?>" 
                           placeholder="Enter your WhatsApp Business API access token" />
                    <p class="description">Get this from your WhatsApp Business API dashboard</p>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_phone_number_id">Phone Number ID:</label>
                    <input type="text" name="whatsapp_phone_number_id" id="whatsapp_phone_number_id" class="regular-text" 
                           value="<?php echo esc_attr(get_option('educare_whatsapp_phone_number_id', '')); ?>" 
                           placeholder="Enter your WhatsApp phone number ID" />
                    <p class="description">The ID of your WhatsApp Business phone number</p>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_business_account_id">Business Account ID (Optional):</label>
                    <input type="text" name="whatsapp_business_account_id" id="whatsapp_business_account_id" class="regular-text" 
                           value="<?php echo esc_attr(get_option('educare_whatsapp_business_account_id', '')); ?>" 
                           placeholder="Enter your WhatsApp Business Account ID" />
                    <p class="description">Your WhatsApp Business Account ID (optional)</p>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_message_template">Message Template:</label>
                    <textarea name="whatsapp_message_template" id="whatsapp_message_template" rows="6" class="large-text" 
                              placeholder="Enter your WhatsApp message template"><?php echo esc_textarea(get_option('educare_whatsapp_message_template', '')); ?></textarea>
                    <p class="description">Available placeholders: {student_name}, {class}, {year}, {exam}, {school_name}, {date}</p>
                </div>
                
                <button type="submit" name="save_whatsapp_settings" class="button button-primary">Save WhatsApp Settings</button>
                <button type="button" id="test_whatsapp" class="button button-secondary">Test Connection</button>
            </form>
        </div>
        
        <hr style="margin: 30px 0;" />
        
        <!-- Single WhatsApp Message -->
        <div class="single-whatsapp-section">
            <h3>📱 Send Single WhatsApp Message</h3>
            <p>Send a result message to a single student's parent via WhatsApp.</p>
            
            <div class="single-whatsapp-controls">
                <div class="form-group">
                    <label for="single_student_whatsapp">Select Student:</label>
                    <select id="single_student_whatsapp" name="single_student_whatsapp">
                        <option value="">Select Student</option>
                        <?php
                        $students = $wpdb->get_results("SELECT id, Name, Roll_No, Class, Year, Exam FROM $table ORDER BY Name");
                        foreach ($students as $student) {
                            $display_name = $student->Name . ' (' . $student->Roll_No . ') - ' . $student->Class . ' - ' . $student->Exam;
                            echo '<option value="' . esc_attr($student->id) . '">' . esc_html($display_name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="parent_whatsapp">Parent WhatsApp Number:</label>
                    <input type="text" id="parent_whatsapp" name="parent_whatsapp" placeholder="Enter parent WhatsApp number (e.g., +2348012345678)" />
                </div>
                
                <button type="button" id="send_single_whatsapp" class="button button-primary">Send WhatsApp Message</button>
            </div>
        </div>
        
        <hr style="margin: 30px 0;" />
        
        <!-- Bulk WhatsApp Messages -->
        <div class="bulk-whatsapp-section">
            <h3>📱 Send Bulk WhatsApp Messages</h3>
            <p>Send result messages to multiple students' parents via WhatsApp. Make sure PDFs are generated first.</p>
            
            <div class="whatsapp-controls">
                <h4>Select Students for WhatsApp</h4>
                <div class="form-group">
                    <label for="whatsapp_class">Class:</label>
                    <select id="whatsapp_class" name="whatsapp_class">
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class) { ?>
                            <option value="<?php echo esc_attr($class); ?>"><?php echo esc_html($class); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_year">Year:</label>
                    <select id="whatsapp_year" name="whatsapp_year">
                        <option value="">Select Year</option>
                        <?php foreach ($years as $year) { ?>
                            <option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_exam">Exam:</label>
                    <select id="whatsapp_exam" name="whatsapp_exam">
                        <option value="">Select Exam</option>
                        <?php foreach ($exams as $exam) { ?>
                            <option value="<?php echo esc_attr($exam); ?>"><?php echo esc_html($exam); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_group">Group (Optional):</label>
                    <select id="whatsapp_group" name="whatsapp_group">
                        <option value="">All Groups</option>
                        <?php foreach ($groups as $group) { ?>
                            <option value="<?php echo esc_attr($group); ?>"><?php echo esc_html($group); ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <button type="button" id="load_whatsapp_students" class="button button-secondary">Load Students</button>
                <button type="button" id="send_bulk_whatsapp" class="button button-primary" style="display: none;">Send Bulk WhatsApp Messages</button>
            </div>
            
            <div id="whatsapp_students_list" style="display: none;">
                <h4>Students for WhatsApp</h4>
                <div id="whatsapp_students_table"></div>
            </div>
        </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Teacher Email Section - Hidden from Exam Admin -->
    <?php 
    // Check if user has teacher email access - hide from exam admin
    $user_has_teacher_email_access = false;
    if (is_super_admin()) {
        $user_has_teacher_email_access = true;
    } else {
        // Check full access roles
        $allowed_roles = get_option('educare_allowed_roles', array());
        if (!empty($allowed_roles)) {
            $current_user = wp_get_current_user();
            if ($current_user && $current_user->exists()) {
                foreach ($allowed_roles as $role) {
                    if (in_array($role, $current_user->roles)) {
                        $user_has_teacher_email_access = true;
                        break;
                    }
                }
            }
        }
        
        // DO NOT allow exam admin access (view-only roles) - this reverses previous logic
        // Exam admin should NOT see teacher email functionality
    }
    ?>
    <?php if ($user_has_teacher_email_access) : ?>
    <div class="card collapsible-section" data-section="teacher-email">
        <div class="section-header">
            <h2>👩‍🏫 Send Emails to Teachers</h2>
            <button type="button" class="collapse-toggle" data-target="teacher-email-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="teacher-email-content" style="display: none;">
        <?php if (is_super_admin()) : ?>
            <p class="description" style="color: #d63638; font-weight: bold;">🔒 Super Admin: These functions control teacher communication.</p>
        <?php else : ?>
            <p class="description" style="color: #2271b1; font-weight: bold;">✅ Role Access: You have been granted access to send emails to teachers.</p>
        <?php endif; ?>
        <p>Send notifications and updates to teachers regarding academic results and school information.</p>
        
        <!-- Single Teacher Email -->
        <div class="teacher-email-section">
            <h3>📧 Send Single Email to Teacher</h3>
            <div class="teacher-email-controls">
                <button type="button" id="load_teachers" class="button button-secondary">Load Teachers</button>
            </div>
            
            <div id="single_teacher_section" style="display: none; margin-top: 20px;">
                <div class="form-group">
                    <label for="single_teacher">Select Teacher:</label>
                    <select id="single_teacher" name="single_teacher">
                        <option value="">Select Teacher</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="teacher_email_address">Teacher Email:</label>
                    <input type="email" id="teacher_email_address" name="teacher_email_address" placeholder="Teacher email will auto-populate" readonly />
                </div>
                
                <div class="form-group">
                    <label for="teacher_custom_message">Custom Message (Optional):</label>
                    <textarea id="teacher_custom_message" name="teacher_custom_message" rows="4" placeholder="Add a custom message to include in the email..."></textarea>
                </div>
                
                <div class="teacher-email-buttons">
                    <button type="button" id="send_single_teacher_email" class="button button-primary">Send Email</button>
                    <button type="button" id="preview_teacher_email" class="button button-secondary">Preview Email</button>
                </div>
            </div>
        </div>
        
        <hr style="margin: 30px 0;" />
        
        <!-- Bulk Teacher Email -->
        <div class="bulk-teacher-email-section">
            <h3>📧 Send Bulk Emails to All Teachers</h3>
            <div class="bulk-teacher-controls">
                <div class="form-group">
                    <label for="bulk_teacher_message">Custom Message (Optional):</label>
                    <textarea id="bulk_teacher_message" name="bulk_teacher_message" rows="4" placeholder="Add a custom message to include in all teacher emails..."></textarea>
                </div>
                
                <button type="button" id="load_bulk_teachers" class="button button-secondary">Load Teachers for Bulk Email</button>
                <button type="button" id="send_bulk_teacher_emails" class="button button-primary" style="display: none;">Send Bulk Emails to All Teachers</button>
            </div>
            
            <div id="bulk_teachers_list" style="display: none; margin-top: 20px;">
                <h4>Teachers to Receive Email:</h4>
                <div id="bulk_teachers_table"></div>
            </div>
        </div>
        
        <!-- Teacher Email Status -->
        <div id="teacher_email_status" style="display: none; margin-top: 20px;">
            <h3>Email Status</h3>
            <div id="teacher_email_status_content"></div>
        </div>
        </div>
    </div>
    <?php else : ?>
    <div class="card">
        <h2>👩‍🏫 Send Emails to Teachers</h2>
        <div class="notice notice-info">
            <p><strong>🔒 Access Restricted:</strong> Teacher email functionality is only accessible to Super Administrators and users with <strong>Full Access</strong> roles to prevent unauthorized communication with teachers.</p>
            <p>Current Access Level: <?php 
                $current_user = wp_get_current_user();
                $view_only_roles = get_option('educare_view_only_roles', array());
                $user_has_view_only = false;
                if ($current_user && $current_user->exists()) {
                    foreach ($view_only_roles as $role) {
                        if (in_array($role, $current_user->roles)) {
                            $user_has_view_only = true;
                            break;
                        }
                    }
                }
                if ($user_has_view_only) {
                    echo '<span style="color: blue;">👁️ View-Only Access</span> - You can send student emails but cannot communicate with teachers.';
                } else {
                    echo '<span style="color: orange;">⚠️ No Access</span> - Contact your administrator for access.';
                }
            ?></p>
            <?php
            $allowed_roles = get_option('educare_allowed_roles', array());
            $wp_roles = wp_roles();
            $all_roles = $wp_roles->get_names();
            
            if (!empty($allowed_roles)) {
                $role_names = array();
                foreach ($allowed_roles as $role) {
                    if (isset($all_roles[$role])) {
                        $role_names[] = $all_roles[$role];
                    }
                }
                if (!empty($role_names)) {
                    echo '<p><strong>Roles with Full Access:</strong> ' . implode(', ', $role_names) . '</p>';
                }
            }
            ?>
            <p>If you need to send emails to teachers, please contact your system administrator to assign Full Access role.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Teacher Email Template Section - Hidden from Exam Admin -->
    <?php 
    // Check if user has teacher template access - hide from exam admin
    $user_has_teacher_access = false;
    if (is_super_admin()) {
        $user_has_teacher_access = true;
    } else {
        // Check full access roles
        $allowed_roles = get_option('educare_allowed_roles', array());
        if (!empty($allowed_roles)) {
            $current_user = wp_get_current_user();
            if ($current_user && $current_user->exists()) {
                foreach ($allowed_roles as $role) {
                    if (in_array($role, $current_user->roles)) {
                        $user_has_teacher_access = true;
                        break;
                    }
                }
            }
        }
        
        // DO NOT allow exam admin access (view-only roles)
        // Exam admin should NOT see teacher email template functionality
    }
    ?>
    <?php if ($user_has_teacher_access) : ?>
    <div class="card collapsible-section" data-section="teacher-email-template">
        <div class="section-header">
            <h2>📝 Teacher Email Template</h2>
            <button type="button" class="collapse-toggle" data-target="teacher-email-template-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="teacher-email-template-content" style="display: none;">
        <?php if (is_super_admin()) : ?>
            <p class="description" style="color: #d63638; font-weight: bold;">🔒 Super Admin: These templates control teacher communication systems.</p>
        <?php else : ?>
            <p class="description" style="color: #2271b1; font-weight: bold;">✅ Role Access: You have been granted access to modify teacher email templates.</p>
        <?php endif; ?>
        <p>Customize the email template that will be sent to teachers. You can use HTML and the available placeholders.</p>
        
        <div class="email-template-container">
            <div class="template-editor-section">
                <h3>Template Editor</h3>
                <form method="post" action="">
                    <?php wp_nonce_field('educare_teacher_email_template', 'teacher_email_template_nonce'); ?>
                    <div class="form-group">
                        <label for="teacher_email_subject">Email Subject:</label>
                        <input type="text" name="teacher_email_subject" id="teacher_email_subject" class="regular-text" 
                               value="<?php echo esc_attr($this->get_teacher_email_subject_for_admin()); ?>" 
                               placeholder="Enter email subject template" />
                        <p class="description">Available placeholders: {teacher_name}, {school_name}, {date}, {academic_year}, {term}</p>
                    </div>
                    <div class="form-group">
                        <label for="teacher_email_template">Email Template:</label>
                        <div class="editor-toolbar">
                            <!-- Editor Mode Toggle -->
                            <div class="toolbar-group">
                                <button type="button" id="teacher_visual_mode" class="button button-small active" title="Visual Editor">Visual</button>
                                <button type="button" id="teacher_code_mode" class="button button-small" title="HTML/CSS Code Editor">Code</button>
                            </div>
                            
                            <!-- Separator -->
                            <div class="toolbar-separator"></div>
                            
                            <!-- Text Formatting -->
                            <div class="toolbar-group teacher-visual-only">
                                <button type="button" class="button button-small" onclick="formatTeacherText('bold')" title="Bold"><strong>B</strong></button>
                                <button type="button" class="button button-small" onclick="formatTeacherText('italic')" title="Italic"><em>I</em></button>
                                <button type="button" class="button button-small" onclick="formatTeacherText('underline')" title="Underline"><u>U</u></button>
                            </div>
                            
                            <!-- Text Alignment -->
                            <div class="toolbar-group teacher-visual-only">
                                <button type="button" class="button button-small" onclick="formatTeacherText('justifyLeft')" title="Align Left">⟨</button>
                                <button type="button" class="button button-small" onclick="formatTeacherText('justifyCenter')" title="Align Center">⫯</button>
                                <button type="button" class="button button-small" onclick="formatTeacherText('justifyRight')" title="Align Right">⟩</button>
                            </div>
                            
                            <!-- Lists -->
                            <div class="toolbar-group teacher-visual-only">
                                <button type="button" class="button button-small" onclick="formatTeacherText('insertUnorderedList')" title="Bullet List">•</button>
                                <button type="button" class="button button-small" onclick="formatTeacherText('insertOrderedList')" title="Numbered List">1.</button>
                            </div>
                            
                            <!-- Headings -->
                            <div class="toolbar-group teacher-visual-only">
                                <select onchange="formatTeacherText('formatBlock', this.value)" class="heading-select">
                                    <option value="">Heading</option>
                                    <option value="h1">Heading 1</option>
                                    <option value="h2">Heading 2</option>
                                    <option value="h3">Heading 3</option>
                                    <option value="h4">Heading 4</option>
                                    <option value="p">Paragraph</option>
                                </select>
                            </div>
                            
                            <!-- Links -->
                            <div class="toolbar-group teacher-visual-only">
                                <button type="button" class="button button-small" onclick="insertTeacherLink()" title="Insert Link">🔗</button>
                            </div>
                            
                            <!-- Separator -->
                            <div class="toolbar-separator"></div>
                            
                            <!-- Placeholders -->
                            <div class="toolbar-group">
                                <span class="placeholder-label">Placeholders:</span>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('teacher_name')">Teacher Name</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('message')">Message</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('school_name')">School Name</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('school_logo')">School Logo</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('date')">Date</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('academic_year')">Academic Year</button>
                                <button type="button" class="button button-small" onclick="insertTeacherPlaceholder('term')">Term</button>
                            </div>
                        </div>
                        <div class="editor-container">
                            <div id="teacher_rich_editor" class="rich-editor" contenteditable="true"><?php echo wp_kses_post($this->get_teacher_template_for_admin()); ?></div>
                            <div id="teacher_code_editor" class="code-editor" style="display: none;">
                                <textarea id="teacher_code_textarea" class="code-textarea"><?php echo esc_textarea($this->get_teacher_template_for_admin()); ?></textarea>
                            </div>
                        </div>
                        <textarea name="teacher_email_template" id="teacher_email_template" style="display: none;"><?php echo esc_textarea($this->get_teacher_template_for_admin()); ?></textarea>
                    </div>
                    <div class="template-actions">
                        <button type="button" id="preview_teacher_template" class="button button-secondary">Preview Template</button>
                        <input type="submit" name="save_teacher_email_template" class="button button-primary" value="Save Template" />
                        <button type="button" id="reset_teacher_template" class="button button-secondary">Reset to Default</button>
                    </div>
                </form>
                
                <div class="template-preview-section">
                    <h3>Template Preview</h3>
                    <div id="teacher_template_preview" class="preview-container">
                        <p class="preview-placeholder">Click "Preview Template" to see how your teacher email will look.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="template-info-sections">
            <div class="info-section placeholders-info">
                <h3>📋 Available Placeholders</h3>
                <div class="placeholder-grid">
                    <div class="placeholder-item">
                        <code>{teacher_name}</code>
                        <span>Teacher's full name</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{message}</code>
                        <span>Custom message content</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{school_name}</code>
                        <span>School name</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{school_logo}</code>
                        <span>School logo/header</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{date}</code>
                        <span>Current date</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{academic_year}</code>
                        <span>Current academic year</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{term}</code>
                        <span>Current term/semester</span>
                    </div>
                </div>
            </div>
            
            <div class="info-section template-tips">
                <h3>💡 Teacher Email Template Tips</h3>
                <ul class="tips-list">
                    <li>Use HTML tags for formatting (e.g., &lt;strong&gt;, &lt;em&gt;, &lt;br&gt;)</li>
                    <li>Keep the template professional and concise</li>
                    <li>Test your template with the preview function</li>
                    <li>Include clear information about the notification purpose</li>
                    <li>Use placeholders to personalize each email</li>
                    <li>Consider adding your school logo using the logo settings</li>
                </ul>
            </div>
        </div>
    </div>
    <?php else : ?>
    <div class="card">
        <h2>📝 Teacher Email Template</h2>
        <div class="notice notice-info">
            <p><strong>🔒 Access Restricted:</strong> Teacher email templates are only accessible to Super Administrators and users with <strong>Full Access</strong> roles to prevent unauthorized changes to teacher communication systems.</p>
            <p>Current Access Level: <?php 
                $current_user = wp_get_current_user();
                $view_only_roles = get_option('educare_view_only_roles', array());
                $user_has_view_only = false;
                if ($current_user && $current_user->exists()) {
                    foreach ($view_only_roles as $role) {
                        if (in_array($role, $current_user->roles)) {
                            $user_has_view_only = true;
                            break;
                        }
                    }
                }
                if ($user_has_view_only) {
                    echo '<span style="color: blue;">👁️ View-Only Access</span> - You can send emails but cannot modify templates.';
                } else {
                    echo '<span style="color: orange;">⚠️ No Access</span> - Contact your administrator for access.';
                }
            ?></p>
            <?php
            $allowed_roles = get_option('educare_allowed_roles', array());
            $wp_roles = wp_roles();
            $all_roles = $wp_roles->get_names();
            
            if (!empty($allowed_roles)) {
                $role_names = array();
                foreach ($allowed_roles as $role) {
                    if (isset($all_roles[$role])) {
                        $role_names[] = $all_roles[$role];
                    }
                }
                if (!empty($role_names)) {
                    echo '<p><strong>Roles with Full Access:</strong> ' . implode(', ', $role_names) . '</p>';
                }
            }
            ?>
            <p>If you need to modify teacher email templates, please contact your system administrator to assign Full Access role.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Logo Settings Section -->
    <div class="card">
        <h2>🖼️ Logo Settings</h2>
        <p>Select school logo from WordPress Media Library for email templates.</p>
        
        <form method="post" action="">
            <?php wp_nonce_field('educare_email_logo_settings', 'email_logo_nonce'); ?>
            
            <div class="form-group">
                <label for="school_logo_id">School Logo:</label>
                <div class="logo-selector">
                    <?php
                    $current_logo_id = get_option('educare_email_school_logo_id');
                    $current_logo_url = '';
                    if ($current_logo_id) {
                        $current_logo_url = wp_get_attachment_image_url($current_logo_id, 'medium');
                    }
                    ?>
                    <input type="hidden" name="school_logo_id" id="school_logo_id" value="<?php echo esc_attr($current_logo_id); ?>" />
                    
                    <div class="logo-preview">
                        <?php if ($current_logo_url) : ?>
                            <img id="logo_preview_img" src="<?php echo esc_url($current_logo_url); ?>" alt="Current Logo" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 5px;" />
                        <?php else : ?>
                            <div id="logo_preview_placeholder" style="width: 200px; height: 100px; border: 2px dashed #ddd; display: flex; align-items: center; justify-content: center; color: #666;">
                                No logo selected
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="logo-buttons" style="margin-top: 10px;">
                        <button type="button" id="select_logo_btn" class="button button-secondary">Select from Media Library</button>
                        <?php if ($current_logo_id) : ?>
                            <button type="button" id="remove_logo_btn" class="button button-secondary">Remove Logo</button>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="description">Select a logo image from your WordPress Media Library. Recommended size: 200x100 pixels.</p>
            </div>
            
            <p class="submit">
                <input type="submit" name="save_logo_settings" class="button button-primary" value="Save Logo Settings" />
            </p>
        </form>
        </div>
    </div>

    <!-- SMTP Settings Section - Hidden from Exam Admin -->
    <?php 
    // Check if user has SMTP access - hide from exam admin
    $user_has_smtp_access = false;
    if (is_super_admin()) {
        $user_has_smtp_access = true;
    } else {
        // Check full access roles
        $allowed_roles = get_option('educare_allowed_roles', array());
        if (!empty($allowed_roles)) {
            $current_user = wp_get_current_user();
            if ($current_user && $current_user->exists()) {
                foreach ($allowed_roles as $role) {
                    if (in_array($role, $current_user->roles)) {
                        $user_has_smtp_access = true;
                        break;
                    }
                }
            }
        }
        
        // DO NOT allow exam admin access (view-only roles)
        // Exam admin should NOT see SMTP settings
    }
    ?>
    <?php if ($user_has_smtp_access) : ?>
    <div class="card collapsible-section" data-section="smtp-settings">
        <div class="section-header">
            <h2>⚙️ SMTP Settings</h2>
            <button type="button" class="collapse-toggle" data-target="smtp-settings-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="smtp-settings-content" style="display: none;">
        <?php if (is_super_admin()) : ?>
            <p class="description" style="color: #d63638; font-weight: bold;">🔒 Super Admin: These settings control global email configuration.</p>
        <?php else : ?>
            <p class="description" style="color: #2271b1; font-weight: bold;">✅ Role Access: You have been granted access to modify SMTP settings.</p>
        <?php endif; ?>
        <form method="post" action="">
            <?php wp_nonce_field('educare_smtp_settings', 'smtp_settings_nonce'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Enable SMTP</th>
                    <td>
                        <input type="checkbox" name="smtp_enabled" value="1" <?php checked(get_option('educare_smtp_enabled')); ?> />
                        <p class="description">Enable custom SMTP settings</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">SMTP Host</th>
                    <td>
                        <input type="text" name="smtp_host" value="<?php echo esc_attr(get_option('educare_smtp_host', 'smtp-relay.brevo.com')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">SMTP Port</th>
                    <td>
                        <input type="text" name="smtp_port" value="<?php echo esc_attr(get_option('educare_smtp_port', '587')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">Encryption</th>
                    <td>
                        <select name="smtp_encryption">
                            <option value="tls" <?php selected(get_option('educare_smtp_encryption'), 'tls'); ?>>TLS</option>
                            <option value="ssl" <?php selected(get_option('educare_smtp_encryption'), 'ssl'); ?>>SSL</option>
                            <option value="" <?php selected(get_option('educare_smtp_encryption'), ''); ?>>None</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">SMTP Username</th>
                    <td>
                        <input type="text" name="smtp_username" value="<?php echo esc_attr(get_option('educare_smtp_username', '8f31f7001@smtp-brevo.com')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">SMTP Password</th>
                    <td>
                        <input type="password" name="smtp_password" value="<?php echo esc_attr(get_option('educare_smtp_password')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">From Email</th>
                    <td>
                        <input type="email" name="smtp_from_email" value="<?php echo esc_attr(get_option('educare_smtp_from_email', 'admin@bos.hyperiontechhub.com')); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">From Name</th>
                    <td>
                        <input type="text" name="smtp_from_name" value="<?php echo esc_attr(get_option('educare_smtp_from_name', 'Bright Olivelight Schools')); ?>" class="regular-text" />
                    </td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="save_smtp_settings" class="button button-primary" value="Save SMTP Settings" />
                <button type="button" id="test_smtp" class="button button-secondary">Test SMTP Connection</button>
            </p>
        </form>
    </div>
    <?php else : ?>
    <div class="card">
        <h2>⚙️ SMTP Settings</h2>
        <div class="notice notice-info">
            <p><strong>🔒 Access Restricted:</strong> SMTP settings are only accessible to Super Administrators and users with <strong>Full Access</strong> roles to prevent unauthorized changes to email configuration.</p>
            <p>Current SMTP Status: <?php echo get_option('educare_smtp_enabled') ? '<span style="color: green;">✅ Enabled</span>' : '<span style="color: red;">❌ Disabled</span>'; ?></p>
            <?php
            $allowed_roles = get_option('educare_allowed_roles', array());
            $view_only_roles = get_option('educare_view_only_roles', array());
            $wp_roles = wp_roles();
            $all_roles = $wp_roles->get_names();
            
            if (!empty($allowed_roles)) {
                $role_names = array();
                foreach ($allowed_roles as $role) {
                    if (isset($all_roles[$role])) {
                        $role_names[] = $all_roles[$role];
                    }
                }
                if (!empty($role_names)) {
                    echo '<p><strong>Roles with Full Access:</strong> ' . implode(', ', $role_names) . '</p>';
                }
            }
            
            // Check if current user has view-only access
            $current_user = wp_get_current_user();
            $user_has_view_only = false;
            if ($current_user && $current_user->exists()) {
                foreach ($view_only_roles as $role) {
                    if (in_array($role, $current_user->roles)) {
                        $user_has_view_only = true;
                        break;
                    }
                }
            }
            
            if ($user_has_view_only) {
                echo '<p><strong>Your Access Level:</strong> <span style="color: blue;">👁️ View-Only Access</span> - You can send emails but cannot modify SMTP settings.</p>';
            }
            ?>
            <p>If you need to modify SMTP settings, please contact your system administrator to assign Full Access role.</p>
        </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Role Assignment Section - Super Admin Only -->
    <?php if (is_super_admin()) : ?>
    <div class="card collapsible-section" data-section="role-assignment">
        <div class="section-header">
            <h2>👥 Role Assignment & Access Control</h2>
            <button type="button" class="collapse-toggle" data-target="role-assignment-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="role-assignment-content" style="display: none;">
        <p class="description" style="color: #d63638; font-weight: bold;">🔒 Super Admin Only: Configure role-based access to plugin features.</p>
        <form method="post" action="">
            <?php wp_nonce_field('educare_role_assignment', 'role_assignment_nonce'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">SMTP Full Access Roles</th>
                    <td>
                        <?php
                        $allowed_roles = get_option('educare_allowed_roles', array());
                        $wp_roles = wp_roles();
                        $all_roles = $wp_roles->get_names();
                        
                        // Remove super admin role as it's always allowed
                        unset($all_roles['super_admin']);
                        ?>
                        <fieldset>
                            <legend class="screen-reader-text">Select roles that can access SMTP settings</legend>
                            <?php foreach ($all_roles as $role_key => $role_name) : ?>
                                <label>
                                    <input type="checkbox" name="allowed_roles[]" value="<?php echo esc_attr($role_key); ?>" 
                                           <?php checked(in_array($role_key, $allowed_roles)); ?> />
                                    <?php echo esc_html($role_name); ?>
                                </label><br>
                            <?php endforeach; ?>
                            <p class="description">
                                <strong>Full Access:</strong> These roles can view and modify SMTP settings, send emails, and access all plugin features.
                                Super Administrator always has full access.
                            </p>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row">View-Only Access Roles</th>
                    <td>
                        <?php
                        $view_only_roles = get_option('educare_view_only_roles', array());
                        ?>
                        <fieldset>
                            <legend class="screen-reader-text">Select roles that can view plugin but not SMTP settings</legend>
                            <?php foreach ($all_roles as $role_key => $role_name) : ?>
                                <label>
                                    <input type="checkbox" name="view_only_roles[]" value="<?php echo esc_attr($role_key); ?>" 
                                           <?php checked(in_array($role_key, $view_only_roles)); ?> />
                                    <?php echo esc_html($role_name); ?>
                                </label><br>
                            <?php endforeach; ?>
                            <p class="description">
                                <strong>View-Only Access:</strong> These roles can access the plugin page and send emails but cannot view or modify SMTP settings.
                                Perfect for teachers or staff who need to send results but shouldn't change email configuration.
                            </p>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Current Access Status</th>
                    <td>
                        <div class="role-access-status">
                            <h4>Roles with Access:</h4>
                            <ul>
                                <li><strong>Super Administrator</strong> - <span style="color: green;">✅ Full Access (Always)</span></li>
                                <?php if (!empty($allowed_roles)) : ?>
                                    <?php foreach ($allowed_roles as $role) : ?>
                                        <?php if (isset($all_roles[$role])) : ?>
                                            <li><strong><?php echo esc_html($all_roles[$role]); ?></strong> - <span style="color: green;">✅ Full Access (SMTP + Email)</span></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if (!empty($view_only_roles)) : ?>
                                    <?php foreach ($view_only_roles as $role) : ?>
                                        <?php if (isset($all_roles[$role])) : ?>
                                            <li><strong><?php echo esc_html($all_roles[$role]); ?></strong> - <span style="color: blue;">👁️ View-Only Access (Email Only)</span></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if (empty($allowed_roles) && empty($view_only_roles)) : ?>
                                    <li><em>No additional roles assigned</em></li>
                                <?php endif; ?>
                            </ul>
                            
                            <h4>Users with Current Access:</h4>
                            <div class="users-with-access">
                                <?php
                                $users_with_access = array();
                                
                                // Get super admins
                                if (is_multisite()) {
                                    $super_admins = get_super_admins();
                                    foreach ($super_admins as $super_admin) {
                                        $user = get_user_by('login', $super_admin);
                                        if ($user) {
                                            $users_with_access[] = array(
                                                'name' => $user->display_name,
                                                'email' => $user->user_email,
                                                'role' => 'Super Administrator'
                                            );
                                        }
                                    }
                                } else {
                                    // Single site - get administrators
                                    $admin_users = get_users(array('role' => 'administrator'));
                                    foreach ($admin_users as $admin) {
                                        $users_with_access[] = array(
                                            'name' => $admin->display_name,
                                            'email' => $admin->user_email,
                                            'role' => 'Administrator'
                                        );
                                    }
                                }
                                
                                // Get users with full access roles
                                if (!empty($allowed_roles)) {
                                    foreach ($allowed_roles as $role) {
                                        $role_users = get_users(array('role' => $role));
                                        foreach ($role_users as $user) {
                                            $users_with_access[] = array(
                                                'name' => $user->display_name,
                                                'email' => $user->user_email,
                                                'role' => $all_roles[$role] ?? $role,
                                                'access_type' => 'Full Access'
                                            );
                                        }
                                    }
                                }
                                
                                // Get users with view-only access roles
                                if (!empty($view_only_roles)) {
                                    foreach ($view_only_roles as $role) {
                                        $role_users = get_users(array('role' => $role));
                                        foreach ($role_users as $user) {
                                            $users_with_access[] = array(
                                                'name' => $user->display_name,
                                                'email' => $user->user_email,
                                                'role' => $all_roles[$role] ?? $role,
                                                'access_type' => 'View-Only'
                                            );
                                        }
                                    }
                                }
                                ?>
                                
                                <?php if (!empty($users_with_access)) : ?>
                                    <table class="wp-list-table widefat fixed striped" style="max-width: 700px;">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Access Type</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users_with_access as $user) : ?>
                                                <tr>
                                                    <td><?php echo esc_html($user['name']); ?></td>
                                                    <td><?php echo esc_html($user['email']); ?></td>
                                                    <td><?php echo esc_html($user['role']); ?></td>
                                                    <td>
                                                        <?php if (isset($user['access_type'])) : ?>
                                                            <span style="color: <?php echo $user['access_type'] === 'Full Access' ? 'green' : 'blue'; ?>;">
                                                                <?php echo $user['access_type'] === 'Full Access' ? '✅' : '👁️'; ?> <?php echo esc_html($user['access_type']); ?>
                                                            </span>
                                                        <?php else : ?>
                                                            <span style="color: green;">✅ Full Access</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else : ?>
                                    <p><em>No users found with access.</em></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="save_role_assignment" class="button button-primary" value="Save Role Assignment" />
                <button type="button" class="button button-secondary" onclick="if(confirm('Are you sure you want to reset role assignments? This will remove all custom role access.')) { document.getElementById('reset_roles').value = '1'; this.form.submit(); }">Reset to Default</button>
                <input type="hidden" name="reset_roles" id="reset_roles" value="" />
            </p>
        </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Email Template Section -->
    <div class="card collapsible-section" data-section="email-template">
        <div class="section-header">
            <h2>📝 Email Template</h2>
            <button type="button" class="collapse-toggle" data-target="email-template-content">
                <span class="collapse-icon">▼</span>
            </button>
        </div>
        <div class="section-content" id="email-template-content" style="display: none;">
        <p>Customize the email template that will be sent to parents. You can use HTML and the available placeholders.</p>
        
        <div class="email-template-container">
            <div class="template-editor-section">
                <h3>Template Editor</h3>
                <form method="post" action="">
                    <?php wp_nonce_field('educare_bulk_mail_template', 'bulk_mail_template_nonce'); ?>
                    <div class="form-group">
                        <label for="student_email_subject">Email Subject:</label>
                        <input type="text" name="student_email_subject" id="student_email_subject" class="regular-text" 
                               value="<?php echo esc_attr($this->get_student_email_subject_for_admin()); ?>" 
                               placeholder="Enter email subject template" />
                        <p class="description">Available placeholders: {student_name}, {class}, {year}, {exam}, {school_name}, {date}, {user_login}</p>
                    </div>
                    <div class="form-group">
                        <label for="bulk_mail_template">Email Template:</label>
                        <div class="editor-toolbar">
                            <!-- Editor Mode Toggle -->
                            <div class="toolbar-group">
                                <button type="button" id="student_visual_mode" class="button button-small active" title="Visual Editor">Visual</button>
                                <button type="button" id="student_code_mode" class="button button-small" title="HTML/CSS Code Editor">Code</button>
                            </div>
                            
                            <!-- Separator -->
                            <div class="toolbar-separator"></div>
                            
                            <!-- Text Formatting -->
                            <div class="toolbar-group student-visual-only">
                                <button type="button" class="button button-small" onclick="formatText('bold')" title="Bold"><strong>B</strong></button>
                                <button type="button" class="button button-small" onclick="formatText('italic')" title="Italic"><em>I</em></button>
                                <button type="button" class="button button-small" onclick="formatText('underline')" title="Underline"><u>U</u></button>
                            </div>
                            
                            <!-- Text Alignment -->
                            <div class="toolbar-group student-visual-only">
                                <button type="button" class="button button-small" onclick="formatText('justifyLeft')" title="Align Left">⟨</button>
                                <button type="button" class="button button-small" onclick="formatText('justifyCenter')" title="Align Center">⫯</button>
                                <button type="button" class="button button-small" onclick="formatText('justifyRight')" title="Align Right">⟩</button>
                            </div>
                            
                            <!-- Lists -->
                            <div class="toolbar-group student-visual-only">
                                <button type="button" class="button button-small" onclick="formatText('insertUnorderedList')" title="Bullet List">•</button>
                                <button type="button" class="button button-small" onclick="formatText('insertOrderedList')" title="Numbered List">1.</button>
                            </div>
                            
                            <!-- Headings -->
                            <div class="toolbar-group student-visual-only">
                                <select onchange="formatText('formatBlock', this.value)" class="heading-select">
                                    <option value="">Heading</option>
                                    <option value="h1">Heading 1</option>
                                    <option value="h2">Heading 2</option>
                                    <option value="h3">Heading 3</option>
                                    <option value="h4">Heading 4</option>
                                    <option value="p">Paragraph</option>
                                </select>
                            </div>
                            
                            <!-- Links -->
                            <div class="toolbar-group student-visual-only">
                                <button type="button" class="button button-small" onclick="insertLink()" title="Insert Link">🔗</button>
                            </div>
                            
                            <!-- Separator -->
                            <div class="toolbar-separator"></div>
                            
                            <!-- Placeholders -->
                            <div class="toolbar-group">
                                <span class="placeholder-label">Placeholders:</span>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('student_name')">Student Name</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('class')">Class</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('year')">Year</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('exam')">Exam</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('message')">Message</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('school_name')">School Name</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('school_logo')">School Logo</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('date')">Date</button>
                                <button type="button" class="button button-small" onclick="insertPlaceholder('parent_name')">Parent Name</button>
                            </div>
                        </div>
                        <div class="editor-container">
                            <div id="rich_editor" class="rich-editor" contenteditable="true"><?php echo wp_kses_post($this->get_student_template_for_admin()); ?></div>
                            <div id="student_code_editor" class="code-editor" style="display: none;">
                                <textarea id="student_code_textarea" class="code-textarea"><?php echo esc_textarea($this->get_student_template_for_admin()); ?></textarea>
                            </div>
                        </div>
                        <textarea name="bulk_mail_template" id="bulk_mail_template" style="display: none;"><?php echo esc_textarea($this->get_student_template_for_admin()); ?></textarea>
                    </div>
                    <div class="template-actions">
                        <button type="button" id="preview_template" class="button button-secondary">Preview Template</button>
                        <input type="submit" name="save_bulk_mail_template" class="button button-primary" value="Save Template" />
                        <button type="button" id="reset_template" class="button button-secondary">Reset to Default</button>
                        <button type="button" id="clear_template_cache" class="button button-secondary">Clear Template Cache</button>
                        <button type="button" id="test_template_debug" class="button button-secondary">Test Template Debug</button>
                    </div>
                </form>
                
                <div class="template-preview-section">
                    <h3>Template Preview</h3>
                    <div id="template_preview" class="preview-container">
                        <p class="preview-placeholder">Click "Preview Template" to see how your email will look.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="template-info-sections">
            <div class="info-section placeholders-info">
                <h3>📋 Available Placeholders</h3>
                <div class="placeholder-grid">
                    <div class="placeholder-item">
                        <code>{student_name}</code>
                        <span>Student's full name</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{class}</code>
                        <span>Student's class</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{year}</code>
                        <span>Academic year</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{exam}</code>
                        <span>Exam name/term</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{message}</code>
                        <span>Custom message content</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{school_name}</code>
                        <span>School name</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{school_logo}</code>
                        <span>School logo/header</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{date}</code>
                        <span>Current date</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{parent_name}</code>
                        <span>Parent's name (if available)</span>
                    </div>
                    <div class="placeholder-item">
                        <code>{user_login}</code>
                        <span>Student's login username</span>
                    </div>
                </div>
            </div>
            
            <div class="info-section smtp-info">
                <h3>⚙️ SMTP Configuration</h3>
                <div class="smtp-status">
                    <?php
                    $smtp_enabled = get_option('educare_smtp_enabled');
                    $smtp_host = get_option('educare_smtp_host');
                    $smtp_port = get_option('educare_smtp_port');
                    $smtp_username = get_option('educare_smtp_username');
                    $smtp_from_email = get_option('educare_smtp_from_email');
                    $smtp_from_name = get_option('educare_smtp_from_name');
                    ?>
                    <div class="status-item">
                        <span class="status-label">SMTP Status:</span>
                        <span class="status-value <?php echo $smtp_enabled ? 'enabled' : 'disabled'; ?>">
                            <?php echo $smtp_enabled ? 'Enabled' : 'Disabled'; ?>
                        </span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">SMTP Host:</span>
                        <span class="status-value"><?php echo esc_html($smtp_host ?: 'Not configured'); ?></span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">SMTP Port:</span>
                        <span class="status-value"><?php echo esc_html($smtp_port ?: 'Not configured'); ?></span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">From Email:</span>
                        <span class="status-value"><?php echo esc_html($smtp_from_email ?: 'Not configured'); ?></span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">From Name:</span>
                        <span class="status-value"><?php echo esc_html($smtp_from_name ?: 'Not configured'); ?></span>
                    </div>
                </div>
                <p class="info-note">
                    <strong>Note:</strong> Make sure your SMTP settings are properly configured above before sending emails.
                </p>
            </div>
            
            <div class="info-section template-tips">
                <h3>💡 Template Tips</h3>
                <ul class="tips-list">
                    <li>Use HTML tags for formatting (e.g., &lt;strong&gt;, &lt;em&gt;, &lt;br&gt;)</li>
                    <li>Keep the template professional and concise</li>
                    <li>Test your template with the preview function</li>
                    <li>Make sure to include a clear call-to-action</li>
                    <li>Use placeholders to personalize each email</li>
                    <li>Consider adding your school logo using the logo settings</li>
                </ul>
            </div>
        </div>
    </div>

    <style>
        @media print {
            /* Hide UI elements when printing */
            .button, .close-modal, #wpadminbar, .wrap > h1, .educare-card, form {
                display: none !important;
            }
            
            /* Reset background and margins for printing */
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            
            /* Make the preview modal full screen when printing */
            #result-preview-modal {
                position: static !important;
                width: 100% !important;
                height: auto !important;
                background: none !important;
            }
            
            #result-preview-modal > div {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
            
            #preview-content {
                max-height: none !important;
                overflow: visible !important;
            }
            
            /* Ensure content is visible */
            * {
                visibility: visible !important;
            }
        }
        
        /* Main container - 100% width */
        .wrap {
            max-width: 100% !important;
            margin: 0 !important;
            padding: 20px !important;
            box-sizing: border-box;
            width: 100% !important;
        }
        
        .card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 20px;
            width: 100% !important;
            box-sizing: border-box;
            max-width: none !important;
        }
        
        .form-group {
            margin-bottom: 15px;
            width: 100% !important;
        }
        
        .form-group label {
            display: inline-block;
            width: 100px;
            font-weight: bold;
        }
        
        .form-group select, .form-group input {
            width: 200px;
        }
        
        #pdf_students_table, #email_students_table {
            margin-top: 15px;
            width: 100% !important;
        }
        
        .student-row {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
            width: 100% !important;
        }
        
        .student-row:hover {
            background-color: #f9f9f9;
        }
        
        .student-checkbox {
            margin-right: 10px;
        }
        
        .student-info {
            flex-grow: 1;
        }
        
        .student-email {
            color: #666;
            font-size: 0.9em;
        }
        
        .pdf-status {
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
        }
        
        .pdf-status.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .pdf-status.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .pdf-status.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        /* Email Template Section Styles - 100% width */
        .email-template-container {
            width: 100% !important;
            margin-bottom: 30px;
        }
        
        .template-editor-section {
            width: 100% !important;
        }
        
        .template-editor-section textarea {
            width: 100% !important;
            min-height: 400px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.4;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            resize: vertical;
            box-sizing: border-box;
        }
        
        .editor-toolbar {
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 4px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        
        .toolbar-group {
            display: flex;
            gap: 2px;
            align-items: center;
            padding: 2px;
            border-right: 1px solid #ddd;
            padding-right: 10px;
        }
        
        .toolbar-group:last-child {
            border-right: none;
        }
        
        .toolbar-separator {
            width: 1px;
            height: 20px;
            background: #ddd;
            margin: 0 5px;
        }
        
        .placeholder-label {
            font-size: 11px;
            font-weight: bold;
            color: #666;
            margin-right: 5px;
        }
        
        .editor-toolbar .button {
            margin: 0;
            font-size: 11px;
            padding: 4px 8px;
            height: auto;
            line-height: 1.2;
            min-width: 30px;
        }
        
        .heading-select {
            font-size: 11px;
            padding: 4px;
            border: 1px solid #ddd;
            border-radius: 3px;
            background: #fff;
        }
        
        .rich-editor {
            width: 100% !important;
            min-height: 400px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            background: #fff;
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            overflow-y: auto;
            box-sizing: border-box;
            outline: none;
        }
        
        .rich-editor:focus {
            border-color: #0073aa;
            box-shadow: 0 0 0 1px #0073aa;
        }
        
        .rich-editor h1, .rich-editor h2, .rich-editor h3, .rich-editor h4 {
            margin: 10px 0 5px 0;
            color: #333;
        }
        
        .rich-editor h1 { font-size: 24px; }
        .rich-editor h2 { font-size: 20px; }
        .rich-editor h3 { font-size: 18px; }
        .rich-editor h4 { font-size: 16px; }
        
        .rich-editor p {
            margin: 0 0 10px 0;
        }
        
        .rich-editor ul, .rich-editor ol {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .rich-editor li {
            margin: 5px 0;
        }
        
        .rich-editor a {
            color: #0073aa;
            text-decoration: underline;
        }
        
        .rich-editor a:hover {
            color: #005a87;
        }
        
        /* Editor Container Styles */
        .editor-container {
            position: relative;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: #fff;
            margin-top: 5px;
        }
        
        .code-editor {
            position: relative;
        }
        
        .code-textarea {
            width: 100%;
            min-height: 400px;
            padding: 15px;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 13px;
            line-height: 1.4;
            background: #f8f9fa;
            border: none;
            border-radius: 4px;
            resize: vertical;
            box-sizing: border-box;
            outline: none;
            white-space: pre;
            overflow-wrap: normal;
            overflow-x: auto;
        }
        
        .code-textarea:focus {
            background: #fff;
            box-shadow: inset 0 0 0 2px #0073aa;
        }
        
        /* Editor Mode Toggle Styles */
        .toolbar-group .button.active {
            background: #0073aa;
            color: #fff;
            border-color: #0073aa;
        }
        
        .toolbar-separator {
            width: 1px;
            height: 20px;
            background: #ddd;
            margin: 0 8px;
            display: inline-block;
            vertical-align: middle;
        }
        
        .template-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            width: 100% !important;
        }
        
        .template-preview-section {
            margin-top: 30px;
            width: 100% !important;
        }
        
        .preview-container {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            min-height: 300px;
            background: #fff;
            overflow-y: auto;
            width: 100% !important;
            box-sizing: border-box;
        }
        
        .preview-placeholder {
            color: #666;
            font-style: italic;
            text-align: center;
            margin-top: 50px;
        }
        
        .template-info-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
            width: 100% !important;
        }
        
        .info-section {
            background: #f9f9f9;
            border: 1px solid #e1e1e1;
            border-radius: 6px;
            padding: 20px;
            width: 100% !important;
            box-sizing: border-box;
        }
        
        .info-section h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #0073aa;
            padding-bottom: 8px;
        }
        
        .placeholder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            width: 100% !important;
        }
        
        .placeholder-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100% !important;
            box-sizing: border-box;
        }
        
        .placeholder-item code {
            background: #f1f1f1;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
            color: #d63384;
            font-weight: bold;
        }
        
        .placeholder-item span {
            font-size: 13px;
            color: #666;
        }
        
        .smtp-status {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            width: 100% !important;
            box-sizing: border-box;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
            width: 100% !important;
        }
        
        .status-item:last-child {
            border-bottom: none;
        }
        
        .status-label {
            font-weight: bold;
            color: #333;
        }
        
        .status-value {
            font-family: monospace;
            font-size: 12px;
        }
        
        .status-value.enabled {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-value.disabled {
            color: #dc3545;
            font-weight: bold;
        }
        
        .info-note {
            margin-top: 15px;
            padding: 10px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            color: #856404;
            font-size: 13px;
            width: 100% !important;
            box-sizing: border-box;
        }
        
        .tips-list {
            margin: 0;
            padding-left: 20px;
            width: 100% !important;
        }
        
        .tips-list li {
            margin-bottom: 8px;
            color: #555;
            line-height: 1.4;
        }
        
        /* Rich Text Editor Enhancements */
        .template-editor-section .form-group {
            margin-bottom: 20px;
            width: 100% !important;
        }
        
        .template-editor-section label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        /* Form table styles for 100% width */
        .form-table {
            width: 100% !important;
        }
        
        .form-table th {
            width: 200px;
        }
        
        .form-table td {
            width: calc(100% - 200px);
        }
        
        .form-table input[type="text"],
        .form-table input[type="email"],
        .form-table input[type="password"],
        .form-table select {
            width: 100% !important;
            max-width: 400px;
        }
        
        /* Override any WordPress admin styles that might limit width */
        .wp-admin .wrap {
            max-width: none !important;
            width: 100% !important;
        }
        
        .wp-admin .card {
            max-width: none !important;
            width: 100% !important;
        }
        
        /* Ensure all divs use full width */
        div {
            max-width: none !important;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .template-info-sections {
                grid-template-columns: 1fr;
            }
            
            .placeholder-grid {
                grid-template-columns: 1fr;
            }
            
            .form-table th,
            .form-table td {
                display: block;
                width: 100% !important;
            }
            
            .form-table th {
                padding-bottom: 5px;
            }
            
            .editor-toolbar {
                flex-direction: column;
            }
            
            .editor-toolbar .button {
                width: 100%;
                margin-bottom: 5px;
            }
        }

    <style>
        /* Mobile-First Responsive Design */
        .wrap {
            max-width: 100% !important;
            margin: 0 !important;
            padding: 15px !important;
            box-sizing: border-box;
        }
        
        /* Collapsible Section Styles */
        .collapsible-section {
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 20px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .section-header {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #ddd;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .section-header:hover {
            background: #e9ecef;
        }
        
        .section-header h2 {
            margin: 0;
            flex-grow: 1;
            font-size: 18px;
        }
        
        .collapse-toggle {
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 3px;
            transition: background-color 0.3s ease;
        }
        
        .collapse-toggle:hover {
            background: #dee2e6;
        }
        
        .collapse-icon {
            display: inline-block;
            transition: transform 0.3s ease;
            font-size: 14px;
            font-weight: bold;
        }
        
        .collapse-toggle.collapsed .collapse-icon {
            transform: rotate(-90deg);
        }
        
        .section-content {
            padding: 20px;
            overflow-x: auto;
        }
        
        /* Mobile Responsive Enhancements */
        @media (max-width: 768px) {
            .wrap {
                padding: 10px !important;
            }
            
            .section-header {
                padding: 12px 15px;
            }
            
            .section-header h2 {
                font-size: 16px;
            }
            
            .section-content {
                padding: 15px;
            }
            
            /* Form elements mobile optimization */
            .form-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .form-table th,
            .form-table td {
                display: block;
                width: 100% !important;
                padding: 8px 0;
                border: none;
            }
            
            .form-table th {
                padding-bottom: 5px;
                font-weight: bold;
            }
            
            /* Input fields responsive */
            input[type="text"],
            input[type="email"],
            input[type="password"],
            input[type="number"],
            select,
            textarea {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box;
            }
            
            /* Button responsiveness */
            .button, .btn {
                width: 100% !important;
                margin-bottom: 10px;
                padding: 12px !important;
                box-sizing: border-box;
            }
            
            /* File upload controls */
            .file-upload-controls {
                flex-direction: column;
            }
            
            /* Grid layouts responsive */
            .placeholder-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            /* Editor toolbar mobile */
            .editor-toolbar {
                flex-direction: column;
            }
            
            .editor-toolbar .button {
                width: 100%;
                margin-bottom: 5px;
            }
            
            /* Content overflow prevention */
            pre {
                white-space: pre-wrap;
                word-wrap: break-word;
                overflow-x: auto;
            }
            
            /* Tables responsive */
            table {
                width: 100%;
                overflow-x: auto;
                display: block;
                white-space: nowrap;
            }
            
            /* Progress indicators */
            .progress-container {
                width: 100% !important;
            }
        }
        
        /* Additional responsive utilities */
        .mobile-hidden {
            display: none;
        }
        
        @media (min-width: 769px) {
            .mobile-hidden {
                display: block;
            }
        }
        
    </style>

    <script>
        // Student Editor Functions
        function insertPlaceholder(placeholder) {
            var isCodeMode = document.getElementById('student_code_mode').classList.contains('active');
            var placeholderText = '{' + placeholder + '}';
            
            if (isCodeMode) {
                var textarea = document.getElementById('student_code_textarea');
                insertTextAtCursor(textarea, placeholderText);
                syncStudentFromCode();
            } else {
                var editor = document.getElementById('rich_editor');
                insertTextAtCursor(editor, placeholderText);
                syncStudentTextarea();
            }
        }
        
        function formatText(command, value) {
            var editor = document.getElementById('rich_editor');
            editor.focus();
            
            try {
                if (value) {
                    document.execCommand(command, false, value);
                } else {
                    document.execCommand(command, false, null);
                }
            } catch (e) {
                // Command not supported
            }
            
            syncStudentTextarea();
        }
        
        function insertLink() {
            var url = prompt('Enter URL:', 'https://');
            if (url) {
                var editor = document.getElementById('rich_editor');
                editor.focus();
                
                var selection = window.getSelection();
                var selectedText = selection.toString();
                
                if (selectedText) {
                    document.execCommand('createLink', false, url);
                } else {
                    var linkText = prompt('Enter link text:', 'Click here');
                    if (linkText) {
                        var linkHtml = '<a href="' + url + '">' + linkText + '</a>';
                        insertHtmlAtCursor(linkHtml);
                    }
                }
                syncStudentTextarea();
            }
        }
        
        // Teacher Editor Functions
        function insertTeacherPlaceholder(placeholder) {
            var isCodeMode = document.getElementById('teacher_code_mode').classList.contains('active');
            var placeholderText = '{' + placeholder + '}';
            
            if (isCodeMode) {
                var textarea = document.getElementById('teacher_code_textarea');
                insertTextAtCursor(textarea, placeholderText);
                syncTeacherFromCode();
            } else {
                var editor = document.getElementById('teacher_rich_editor');
                insertTextAtCursor(editor, placeholderText);
                syncTeacherTextarea();
            }
        }
        
        function formatTeacherText(command, value) {
            var editor = document.getElementById('teacher_rich_editor');
            editor.focus();
            
            try {
                if (value) {
                    document.execCommand(command, false, value);
                } else {
                    document.execCommand(command, false, null);
                }
            } catch (e) {
                // Command not supported
            }
            
            syncTeacherTextarea();
        }
        
        function insertTeacherLink() {
            var url = prompt('Enter URL:', 'https://');
            if (url) {
                var editor = document.getElementById('teacher_rich_editor');
                editor.focus();
                
                var selection = window.getSelection();
                var selectedText = selection.toString();
                
                if (selectedText) {
                    document.execCommand('createLink', false, url);
                } else {
                    var linkText = prompt('Enter link text:', 'Click here');
                    if (linkText) {
                        var linkHtml = '<a href="' + url + '">' + linkText + '</a>';
                        insertHtmlAtCursor(linkHtml);
                    }
                }
                syncTeacherTextarea();
            }
        }
        
        // Utility Functions
        function insertTextAtCursor(element, text) {
            element.focus();
            
            if (element.contentEditable === 'true') {
                insertHtmlAtCursor(text);
            } else if (element.tagName.toLowerCase() === 'textarea') {
                var start = element.selectionStart;
                var end = element.selectionEnd;
                var content = element.value;
                element.value = content.substring(0, start) + text + content.substring(end);
                element.selectionStart = element.selectionEnd = start + text.length;
            }
        }
        
        function insertHtmlAtCursor(html) {
            var selection = window.getSelection();
            if (selection.rangeCount > 0) {
                var range = selection.getRangeAt(0);
                range.deleteContents();
                
                var div = document.createElement('div');
                div.innerHTML = html;
                var fragment = document.createDocumentFragment();
                var child;
                while ((child = div.firstChild)) {
                    fragment.appendChild(child);
                }
                
                range.insertNode(fragment);
                range.collapse(false);
                selection.removeAllRanges();
                selection.addRange(range);
            }
        }
        
        // Sync Functions
        function syncStudentTextarea() {
            var editor = document.getElementById('rich_editor');
            var textarea = document.getElementById('bulk_mail_template');
            if (editor && textarea) {
                textarea.value = editor.innerHTML;
            }
        }
        
        function syncStudentFromCode() {
            var codeTextarea = document.getElementById('student_code_textarea');
            var richEditor = document.getElementById('rich_editor');
            var hiddenTextarea = document.getElementById('bulk_mail_template');
            
            if (codeTextarea && richEditor && hiddenTextarea) {
                richEditor.innerHTML = codeTextarea.value;
                hiddenTextarea.value = codeTextarea.value;
            }
        }
        
        function syncTeacherTextarea() {
            var editor = document.getElementById('teacher_rich_editor');
            var textarea = document.getElementById('teacher_email_template');
            if (editor && textarea) {
                textarea.value = editor.innerHTML;
            }
        }
        
        function syncTeacherFromCode() {
            var codeTextarea = document.getElementById('teacher_code_textarea');
            var richEditor = document.getElementById('teacher_rich_editor');
            var hiddenTextarea = document.getElementById('teacher_email_template');
            
            if (codeTextarea && richEditor && hiddenTextarea) {
                richEditor.innerHTML = codeTextarea.value;
                hiddenTextarea.value = codeTextarea.value;
            }
        }
        
        // Additional sync functions
        function syncStudentToCode() {
            var richEditor = document.getElementById('rich_editor');
            var codeTextarea = document.getElementById('student_code_textarea');
            
            if (richEditor && codeTextarea) {
                codeTextarea.value = richEditor.innerHTML;
            }
        }
        
        function syncTeacherToCode() {
            var richEditor = document.getElementById('teacher_rich_editor');
            var codeTextarea = document.getElementById('teacher_code_textarea');
            
            if (richEditor && codeTextarea) {
                codeTextarea.value = richEditor.innerHTML;
            }
        }
        
        // Initialize editors
        function initializeEditors() {
            // Ensure visual mode is active by default
            var studentVisualBtn = document.getElementById('student_visual_mode');
            var teacherVisualBtn = document.getElementById('teacher_visual_mode');
            
            if (studentVisualBtn) {
                studentVisualBtn.classList.add('active');
            }
            if (teacherVisualBtn) {
                teacherVisualBtn.classList.add('active');
            }
            
            // Hide code editors initially
            var studentCodeEditor = document.getElementById('student_code_editor');
            var teacherCodeEditor = document.getElementById('teacher_code_editor');
            
            if (studentCodeEditor) {
                studentCodeEditor.style.display = 'none';
            }
            if (teacherCodeEditor) {
                teacherCodeEditor.style.display = 'none';
            }
            
            // Sync initial content to code textareas
            syncStudentToCode();
            syncTeacherToCode();
        }
        
        // Legacy functions for backward compatibility
        function syncTextarea() {
            syncStudentTextarea();
        }
        
        function syncEditor() {
            syncStudentTextarea();
        }

        // Ensure script management JS is loaded
        if (typeof window.scriptManagementLoaded === 'undefined') {
            var script = document.createElement('script');
            script.src = '<?php echo EDUCARE_RESULTS_EMAILER_URL; ?>assets/js/script-management.js';
            document.head.appendChild(script);
        }
        
        jQuery(document).ready(function($) {
            // Define ajaxurl for WordPress admin
            if (typeof ajaxurl === 'undefined') {
                var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
            }
            
            // Initialize Rich Text Editors
            initializeEditors();
            
            // Student Editor Mode Toggle
            $('#student_visual_mode').click(function() {
                if (!$(this).hasClass('active')) {
                    // Switch to visual mode
                    syncStudentFromCode();
                    
                    $('#student_code_editor').hide();
                    $('#rich_editor').show();
                    $('.student-visual-only').show();
                    
                    $(this).addClass('active');
                    $('#student_code_mode').removeClass('active');
                }
            });
            
            $('#student_code_mode').click(function() {
                if (!$(this).hasClass('active')) {
                    // Switch to code mode
                    syncStudentToCode();
                    
                    $('#rich_editor').hide();
                    $('#student_code_editor').show();
                    $('.student-visual-only').hide();
                    
                    $(this).addClass('active');
                    $('#student_visual_mode').removeClass('active');
                }
            });
            
            // Teacher Editor Mode Toggle
            $('#teacher_visual_mode').click(function() {
                if (!$(this).hasClass('active')) {
                    // Switch to visual mode
                    syncTeacherFromCode();
                    
                    $('#teacher_code_editor').hide();
                    $('#teacher_rich_editor').show();
                    $('.teacher-visual-only').show();
                    
                    $(this).addClass('active');
                    $('#teacher_code_mode').removeClass('active');
                }
            });
            
            $('#teacher_code_mode').click(function() {
                if (!$(this).hasClass('active')) {
                    // Switch to code mode
                    syncTeacherToCode();
                    
                    $('#teacher_rich_editor').hide();
                    $('#teacher_code_editor').show();
                    $('.teacher-visual-only').hide();
                    
                    $(this).addClass('active');
                    $('#teacher_visual_mode').removeClass('active');
                }
            });
            
            // Auto-sync content as user types
            $('#rich_editor').on('input keyup paste', function() {
                syncStudentTextarea();
            });
            
            $('#teacher_rich_editor').on('input keyup paste', function() {
                syncTeacherTextarea();
            });
            
            $('#student_code_textarea').on('input keyup paste', function() {
                syncStudentFromCode();
            });
            
            $('#teacher_code_textarea').on('input keyup paste', function() {
                syncTeacherFromCode();
            });
            
            // Sync on form submission
            $('form').on('submit', function() {
                var studentCodeMode = $('#student_code_mode').hasClass('active');
                var teacherCodeMode = $('#teacher_code_mode').hasClass('active');
                
                if (studentCodeMode) {
                    syncStudentFromCode();
                } else {
                    syncStudentTextarea();
                }
                
                if (teacherCodeMode) {
                    syncTeacherFromCode();
                } else {
                    syncTeacherTextarea();
                }
            });
            
            // PDF Generation
            $('#load_pdf_students').click(function() {
                var class_val = $('#pdf_class').val();
                var year_val = $('#pdf_year').val();
                var exam_val = $('#pdf_exam').val();
                var group_val = $('#pdf_group').val();
                
                if (!class_val || !year_val || !exam_val) {
                    alert('Please select Class, Year, and Exam');
                    return;
                }
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_students',
                        class: class_val,
                        year: year_val,
                        exam: exam_val,
                        group: group_val,
                        nonce: '<?php echo wp_create_nonce('educare_get_students'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            displayPdfStudents(response.data);
                            $('#generate_pdfs').show();
                        } else {
                            alert('Error: ' + response.data);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Error loading students');
                    }
                });
            });
            
            $('#generate_pdfs').click(function() {
                var selectedStudents = [];
                $('.pdf-student-checkbox:checked').each(function() {
                    selectedStudents.push($(this).val());
                });
                
                if (selectedStudents.length === 0) {
                    alert('Please select at least one student');
                    return;
                }
                
                $(this).prop('disabled', true).text('Generating PDFs...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_generate_bulk_pdfs',
                        student_ids: selectedStudents,
                        nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            if (response.data && response.data.message) {
                                alert(response.data.message);
                            } else {
                                alert('PDFs generated successfully!');
                            }
                            loadPdfStatus();
                        } else {
                            var errorMsg = 'Unknown error occurred';
                            if (response.data && typeof response.data === 'string') {
                                errorMsg = response.data;
                            } else if (response.data && response.data.message) {
                                errorMsg = response.data.message;
                            } else if (response.data) {
                                errorMsg = JSON.stringify(response.data);
                            }
                            alert('Error: ' + errorMsg);
                        }
                    },
                    error: function(xhr, status, error) {
                        // Check if it's actually a successful response (HTTP 200) but with parsing issues
                        if (xhr.status === 200 || xhr.status === 0) {
                            try {
                                var response = JSON.parse(xhr.responseText);
                                if (response.success) {
                                    // It's actually a success response, treat it as such
                                    var message = 'PDFs generated successfully!';
                                    if (response.data && response.data.message) {
                                        message = response.data.message;
                                    }
                                    alert(message);
                                    loadPdfStatus();
                                    return;
                                }
                            } catch (parseError) {
                                // Check if response contains success indicators
                                if (xhr.responseText && (
                                    xhr.responseText.includes('Generated PDFs for') ||
                                    xhr.responseText.includes('Priority fallback system successful') ||
                                    xhr.responseText.includes('"success":true')
                                )) {
                                    // Extract success count from logs if possible
                                    var successMatch = xhr.responseText.match(/Generated PDFs for (\d+) students? successfully/);
                                    var message = successMatch ? 
                                        'Generated PDFs for ' + successMatch[1] + ' student' + (successMatch[1] == '1' ? '' : 's') + ' successfully!' :
                                        'PDFs generated successfully!';
                                    alert(message);
                                    loadPdfStatus();
                                    return;
                                }
                            }
                        }
                        
                        // Handle actual errors
                        var errorMsg = 'Network error occurred';
                        if (xhr.responseJSON && xhr.responseJSON.data) {
                            errorMsg = xhr.responseJSON.data;
                        } else if (xhr.responseText) {
                            try {
                                var response = JSON.parse(xhr.responseText);
                                if (response.data) {
                                    errorMsg = response.data;
                                }
                            } catch (e) {
                                errorMsg = 'Server error: ' + xhr.status;
                            }
                        }
                        alert('Error generating PDFs: ' + errorMsg);
                    },
                    complete: function() {
                        $('#generate_pdfs').prop('disabled', false).text('Generate PDFs');
                    }
                });
            });
            
            // Email Sending
            $('#load_email_students').click(function() {
                var class_val = $('#email_class').val();
                var year_val = $('#email_year').val();
                var exam_val = $('#email_exam').val();
                var group_val = $('#email_group').val();
                
                if (!class_val || !year_val || !exam_val) {
                    alert('Please select Class, Year, and Exam');
                    return;
                }
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_students',
                        class: class_val,
                        year: year_val,
                        exam: exam_val,
                        group: group_val,
                        nonce: '<?php echo wp_create_nonce('educare_get_students'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            displayEmailStudents(response.data);
                            $('#send_bulk_emails').show();
                        } else {
                            alert('Error: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error loading students');
                    }
                });
            });
            
            $('#send_bulk_emails').click(function() {
                var selectedStudents = [];
                $('.email-student-checkbox:checked').each(function() {
                    selectedStudents.push($(this).val());
                });
                
                var attachmentType = $('#bulk_email_attachment').val();
                
                if (selectedStudents.length === 0) {
                    alert('Please select at least one student');
                    return;
                }
                
                if (!confirm('Are you sure you want to send emails to ' + selectedStudents.length + ' students with ' + attachmentType + ' attachment(s)?')) {
                    return;
                }
                
                $(this).prop('disabled', true).text('Sending Emails...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_bulk_mail',
                        student_ids: selectedStudents,
                        attachment_type: attachmentType,
                        nonce: '<?php echo wp_create_nonce('educare_bulk_mail'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.data.message);
                        } else {
                            alert('Error: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error sending emails');
                    },
                    complete: function() {
                        $('#send_bulk_emails').prop('disabled', false).text('Send Bulk Emails');
                    }
                });
            });
            
            // SMTP Test
            $('#test_smtp').click(function() {
                var smtpData = {
                    action: 'educare_test_smtp',
                    smtp_host: $('input[name="smtp_host"]').val(),
                    smtp_port: $('input[name="smtp_port"]').val(),
                    smtp_encryption: $('select[name="smtp_encryption"]').val(),
                    smtp_username: $('input[name="smtp_username"]').val(),
                    smtp_password: $('input[name="smtp_password"]').val(),
                    smtp_from_email: $('input[name="smtp_from_email"]').val(),
                    smtp_from_name: $('input[name="smtp_from_name"]').val(),
                    nonce: '<?php echo wp_create_nonce('educare_test_smtp'); ?>'
                };
                
                $(this).prop('disabled', true).text('Testing...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: smtpData,
                    success: function(response) {
                        if (response.success) {
                            alert('SMTP test successful!');
                        } else {
                            alert('SMTP test failed: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error testing SMTP');
                    },
                    complete: function() {
                        $('#test_smtp').prop('disabled', false).text('Test SMTP Connection');
                    }
                });
            });
            
            // Load PDF status on page load
            loadPdfStatus();
            
            // PDF Filter functionality
            $('#pdf_filter').on('input keyup', function() {
                if (pdfFilesData.length > 0) {
                    renderPdfStatus(pdfFilesData);
                }
            });
            
            $('#clear_pdf_filter').on('click', function() {
                $('#pdf_filter').val('');
                if (pdfFilesData.length > 0) {
                    renderPdfStatus(pdfFilesData);
                }
            });
            
            // Logo Media Library Functionality
            var logoMediaFrame;
            
            $('#select_logo_btn').click(function(e) {
                e.preventDefault();
                
                // If the media frame already exists, reopen it
                if (logoMediaFrame) {
                    logoMediaFrame.open();
                    return;
                }
                
                // Create a new media frame
                logoMediaFrame = wp.media({
                    title: 'Select School Logo',
                    button: {
                        text: 'Use this image'
                    },
                    library: {
                        type: 'image'
                    },
                    multiple: false
                });
                
                // When an image is selected in the media frame
                logoMediaFrame.on('select', function() {
                    var attachment = logoMediaFrame.state().get('selection').first().toJSON();
                    
                    // Update the hidden input with the attachment ID
                    $('#school_logo_id').val(attachment.id);
                    
                    // Update the preview image
                    var previewUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
                    $('#logo_preview_placeholder').hide();
                    $('#logo_preview_img').remove();
                    $('.logo-preview').append('<img id="logo_preview_img" src="' + previewUrl + '" alt="Selected Logo" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 5px;" />');
                    
                    // Show remove button
                    if ($('#remove_logo_btn').length === 0) {
                        $('.logo-buttons').append('<button type="button" id="remove_logo_btn" class="button button-secondary">Remove Logo</button>');
                    }
                });
                
                // Open the media frame
                logoMediaFrame.open();
            });
            
            // Remove logo functionality
            $(document).on('click', '#remove_logo_btn', function(e) {
                e.preventDefault();
                
                if (confirm('Are you sure you want to remove the current logo?')) {
                    $('#school_logo_id').val('');
                    $('#logo_preview_img').remove();
                    $('#logo_preview_placeholder').show();
                    $(this).remove();
                }
            });
            
            // Template Preview Functionality
            $('#preview_template').click(function() {
                // Sync rich editor content to textarea first
                syncEditor();
                
                var template = $('#bulk_mail_template').val();
                if (!template.trim()) {
                    alert('Please enter some template content first.');
                    return;
                }
                
                // Create sample data for preview
                var sampleData = {
                    student_name: 'John Doe',
                    class: 'Class 10',
                    year: '2024',
                    exam: 'Mid Term',
                    message: 'Please find attached your result.',
                    school_name: 'Bright Olivelight Schools',
                    date: new Date().toLocaleDateString(),
                    parent_name: 'Mr. & Mrs. Doe',
                    user_login: 'john_doe_student'
                };
                
                // Replace placeholders with sample data
                var previewContent = template;
                Object.keys(sampleData).forEach(function(key) {
                    var placeholder = '{' + key + '}';
                    previewContent = previewContent.replace(new RegExp(placeholder, 'g'), sampleData[key]);
                });
                
                // Display preview
                $('#template_preview').html(previewContent);
            });
            
            // Reset Template Functionality
            $('#reset_template').click(function() {
                if (confirm('Are you sure you want to reset the template to default? This will replace your current template.')) {
                    var defaultTemplate = '<!DOCTYPE html>\n<html>\n<head>\n    <meta charset="UTF-8">\n    <style>\n        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }\n        .header { background: #f8f9fa; padding: 20px; border-bottom: 2px solid #0073aa; }\n        .content { padding: 20px; }\n        .footer { background: #f8f9fa; padding: 15px; text-align: center; font-size: 12px; color: #666; }\n        .highlight { background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107; margin: 15px 0; }\n    </style>\n</head>\n<body>\n    <div class="header">\n        <h2>Academic Result Notification</h2>\n        <p><strong>School:</strong> {school_name}</p>\n        <p><strong>Date:</strong> {date}</p>\n    </div>\n    \n    <div class="content">\n        <p>Dear Parent/Guardian,</p>\n        \n        <p>We are pleased to inform you that the results for <strong>{student_name}</strong> ({class}) for the {exam} examination ({year}) are now available.</p>\n        \n        <div class="highlight">\n            <p><strong>Student Details:</strong></p>\n            <ul>\n                <li><strong>Name:</strong> {student_name}</li>\n                <li><strong>Class:</strong> {class}</li>\n                <li><strong>Academic Year:</strong> {year}</li>\n                <li><strong>Examination:</strong> {exam}</li>\n            </ul>\n        </div>\n        \n        <p>{message}</p>\n        \n        <p>The detailed result card is attached to this email for your reference.</p>\n        \n        <p>If you have any questions or concerns regarding the results, please do not hesitate to contact us.</p>\n        \n        <p>Best regards,<br>\n        <strong>{school_name}</strong></p>\n    </div>\n    \n    <div class="footer">\n        <p>This is an automated message. Please do not reply to this email.</p>\n        <p>For inquiries, please contact the school administration.</p>\n    </div>\n</body>\n</html>';
                    $('#rich_editor').html(defaultTemplate);
                    syncTextarea();
                }
            });
            
            // Clear Template Cache Functionality
            $('#clear_template_cache').click(function() {
                if (confirm('Are you sure you want to clear the template cache? This will force the system to use your latest saved template.')) {
                    $(this).prop('disabled', true).text('Clearing Cache...');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'educare_clear_template_cache',
                            nonce: '<?php echo wp_create_nonce('educare_clear_template_cache'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('Template cache cleared successfully! Your new template should now be used when sending emails.');
                            } else {
                                alert('Error: ' + response.data);
                            }
                        },
                        error: function() {
                            alert('Error clearing template cache');
                        },
                        complete: function() {
                            $('#clear_template_cache').prop('disabled', false).text('Clear Template Cache');
                        }
                    });
                }
            });
            
            // Test Template Debug Functionality
            $('#test_template_debug').click(function() {
                $(this).prop('disabled', true).text('Testing...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_clear_template_cache',
                        nonce: '<?php echo wp_create_nonce('educare_clear_template_cache'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Template cache cleared! Now check the debug log for template retrieval information when you send an email.');
                        } else {
                            alert('Error: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error testing template debug');
                    },
                    complete: function() {
                        $('#test_template_debug').prop('disabled', false).text('Test Template Debug');
                    }
                });
            });
            
            // Add event listeners for rich editor
            $('#rich_editor').on('input keyup paste', function() {
                syncTextarea();
            });
            
            // Sync on form submission
            $('form').on('submit', function() {
                syncEditor();
            });
            
            // Single Email Functionality
            $('#send_single_email').click(function() {
                var studentId = $('#single_student').val();
                var parentEmail = $('#parent_email').val();
                var attachmentType = $('#single_email_attachment').val();
                
                if (!studentId) {
                    alert('Please select a student');
                    return;
                }
                
                if (!parentEmail) {
                    alert('Please enter parent email address');
                    return;
                }
                
                if (!confirm('Are you sure you want to send an email to ' + parentEmail + ' with ' + attachmentType + ' attachment(s)?')) {
                    return;
                }
                
                $(this).prop('disabled', true).text('Sending...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_single_email',
                        student_id: studentId,
                        parent_email: parentEmail,
                        attachment_type: attachmentType,
                        nonce: '<?php echo wp_create_nonce('educare_single_email'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#single_email_status_content').html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                            $('#single_email_status').show();
                        } else {
                            $('#single_email_status_content').html('<div class="notice notice-error"><p>Error: ' + response.data + '</p></div>');
                            $('#single_email_status').show();
                        }
                    },
                    error: function() {
                        $('#single_email_status_content').html('<div class="notice notice-error"><p>Error sending email</p></div>');
                        $('#single_email_status').show();
                    },
                    complete: function() {
                        $('#send_single_email').prop('disabled', false).text('Send Single Email');
                    }
                });
            });
            
            $('#preview_result').click(function() {
                var studentId = $('#single_student').val();
                
                if (!studentId) {
                    alert('Please select a student');
                    return;
                }
                
                // Open preview in new window
                var previewUrl = '<?php echo admin_url('admin-ajax.php'); ?>?action=educare_preview_result&student_id=' + studentId + '&nonce=<?php echo wp_create_nonce('educare_preview_result'); ?>';
                window.open(previewUrl, '_blank', 'width=800,height=600');
            });
            
            // Update parent email when student is selected
            $('#single_student').change(function() {
                var studentId = $(this).val();
                if (studentId) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'educare_get_student_email',
                            student_id: studentId,
                            nonce: '<?php echo wp_create_nonce('educare_get_student_email'); ?>'
                        },
                        success: function(response) {
                            if (response.success && response.data.email) {
                                $('#parent_email').val(response.data.email);
                            } else {
                                // Clear the field if no email found
                                $('#parent_email').val('');
                            }
                        },
                        error: function() {
                            // Clear the field on error
                            $('#parent_email').val('');
                        }
                    });
                }
            });
            
            function displayPdfStudents(students) {
                var html = '<table class="wp-list-table widefat fixed striped">';
                html += '<thead><tr><th><input type="checkbox" id="select_all_pdf"></th><th>Name</th><th>Roll No</th><th>Class</th><th>Group</th><th>Parent Email</th></tr></thead><tbody>';
                
                students.forEach(function(student) {
                    html += '<tr>';
                    html += '<td><input type="checkbox" class="pdf-student-checkbox" value="' + student.id + '"></td>';
                    html += '<td>' + student.Name + '</td>';
                    html += '<td>' + student.Roll_No + '</td>';
                    html += '<td>' + student.Class + '</td>';
                    html += '<td>' + (student.Group || '') + '</td>';
                    html += '<td>' + (student.parent_email || 'Not set') + '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                $('#pdf_students_table').html(html);
                $('#pdf_students_list').show();
                
                // Select all functionality
                $('#select_all_pdf').change(function() {
                    $('.pdf-student-checkbox').prop('checked', $(this).is(':checked'));
                });
            }
            
            function displayEmailStudents(students) {
                var html = '<table class="wp-list-table widefat fixed striped">';
                html += '<thead><tr><th><input type="checkbox" id="select_all_email"></th><th>Name</th><th>Roll No</th><th>Class</th><th>Group</th><th>Parent Email</th><th>PDF Status</th></tr></thead><tbody>';
                
                students.forEach(function(student) {
                    var pdfStatus = 'Not Generated';
                    var pdfClass = 'error';
                    
                    // Check if PDF exists using the pdf_exists flag from server
                    if (student.pdf_exists) {
                        pdfStatus = 'Generated';
                        pdfClass = 'success';
                    }
                    
                    html += '<tr>';
                    html += '<td><input type="checkbox" class="email-student-checkbox" value="' + student.id + '"></td>';
                    html += '<td>' + student.Name + '</td>';
                    html += '<td>' + student.Roll_No + '</td>';
                    html += '<td>' + student.Class + '</td>';
                    html += '<td>' + (student.Group || '') + '</td>';
                    html += '<td>' + (student.parent_email || 'Not set') + '</td>';
                    html += '<td><span class="pdf-status ' + pdfClass + '">' + pdfStatus + '</span></td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                $('#email_students_table').html(html);
                $('#email_students_list').show();
                
                // Select all functionality
                $('#select_all_email').change(function() {
                    $('.email-student-checkbox').prop('checked', $(this).is(':checked'));
                });
            }
            
            // Store PDF files data for filtering
            var pdfFilesData = [];
            
            function loadPdfStatus() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_pdf_status',
                        nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Store the PDF files data for filtering
                            pdfFilesData = response.data.pdf_files || [];
                            
                            // Render the PDF status with current filter
                            renderPdfStatus(pdfFilesData);
                        }
                    }
                });
            }
            
            function renderPdfStatus(files) {
                var filterText = $('#pdf_filter').val().toLowerCase().trim();
                var filteredFiles = files;
                
                // Apply filter if filter text is provided
                if (filterText) {
                    filteredFiles = files.filter(function(file) {
                        return file.filename.toLowerCase().indexOf(filterText) !== -1;
                    });
                }
                
                var html = '<p><strong>Total PDFs:</strong> ' + pdfFilesData.length;
                if (filterText) {
                    html += ' <span style="color: #666;">(Filtered: ' + filteredFiles.length + ')</span>';
                }
                html += '</p>';
                
                if (filteredFiles.length > 0) {
                    html += '<div style="margin-bottom: 10px;">';
                    html += '<button type="button" id="delete_all_pdfs" class="button button-danger">Delete All PDFs</button>';
                    if (filterText) {
                        html += ' <button type="button" id="delete_filtered_pdfs" class="button button-danger">Delete Filtered PDFs</button>';
                    }
                    html += '</div>';
                    
                    html += '<table class="wp-list-table widefat fixed striped" id="pdf_status_table">';
                    html += '<thead><tr><th>Filename</th><th>Size</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
                    
                    filteredFiles.forEach(function(file) {
                        html += '<tr>';
                        html += '<td>' + file.filename + '</td>';
                        html += '<td>' + (file.size / 1024).toFixed(1) + ' KB</td>';
                        html += '<td>' + file.date + '</td>';
                        html += '<td>';
                        html += '<a href="' + file.url + '" target="_blank" class="button button-small">Download</a> ';
                        html += '<button type="button" class="button button-small button-danger delete-pdf" data-filename="' + file.filename + '">Delete</button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                } else {
                    if (filterText) {
                        html += '<p style="color: #666;">No PDFs found matching "' + filterText + '"</p>';
                    } else {
                        html += '<p>No PDFs found.</p>';
                    }
                }
                
                $('#pdf_status_content').html(html);
                
                // Add event listeners for delete buttons
                $('.delete-pdf').off('click').on('click', function() {
                    var filename = $(this).data('filename');
                    if (confirm('Are you sure you want to delete "' + filename + '"?')) {
                        deletePdf(filename);
                    }
                });
                
                $('#delete_all_pdfs').off('click').on('click', function() {
                    if (confirm('Are you sure you want to delete ALL PDF files? This action cannot be undone.')) {
                        deleteAllPdfs();
                    }
                });
                
                $('#delete_filtered_pdfs').off('click').on('click', function() {
                    var filterText = $('#pdf_filter').val().toLowerCase().trim();
                    var filesToDelete = filteredFiles.map(function(f) { return f.filename; });
                    if (confirm('Are you sure you want to delete ' + filesToDelete.length + ' filtered PDF file(s)? This action cannot be undone.')) {
                        deleteFilteredPdfs(filesToDelete);
                    }
                });
            }
            
            function deleteFilteredPdfs(filenames) {
                if (!filenames || filenames.length === 0) {
                    return;
                }
                
                var deletedCount = 0;
                var errorCount = 0;
                var total = filenames.length;
                
                // Delete files one by one
                filenames.forEach(function(filename, index) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'educare_delete_pdf',
                            filename: filename,
                            nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                deletedCount++;
                            } else {
                                errorCount++;
                            }
                            
                            // Check if all deletions are complete
                            if (deletedCount + errorCount === total) {
                                var message = 'Deleted ' + deletedCount + ' PDF file(s)';
                                if (errorCount > 0) {
                                    message += ' (' + errorCount + ' error(s))';
                                }
                                alert(message);
                                loadPdfStatus(); // Reload the status
                            }
                        },
                        error: function() {
                            errorCount++;
                            if (deletedCount + errorCount === total) {
                                var message = 'Deleted ' + deletedCount + ' PDF file(s)';
                                if (errorCount > 0) {
                                    message += ' (' + errorCount + ' error(s))';
                                }
                                alert(message);
                                loadPdfStatus(); // Reload the status
                            }
                        }
                    });
                });
            }
            
            function deletePdf(filename) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_delete_pdf',
                        filename: filename,
                        nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('PDF deleted successfully');
                            loadPdfStatus(); // Reload the status
                        } else {
                            alert('Error deleting PDF: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error deleting PDF');
                    }
                });
            }
            
            function deleteAllPdfs() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_delete_all_pdfs',
                        nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Deleted ' + response.data.deleted_count + ' PDF files');
                            loadPdfStatus(); // Reload the status
                        } else {
                            alert('Error deleting PDFs: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error deleting PDFs');
                    }
                });
            }

            // ==============================
            // TEACHER EMAIL FUNCTIONALITY
            // ==============================

            // Load teachers for single email
            $('#load_teachers').click(function() {
                $(this).prop('disabled', true).text('Loading...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_teachers',
                        nonce: '<?php echo wp_create_nonce('educare_get_teachers'); ?>'
                    },
                    success: function(response) {
                        if (response.success && response.data.length > 0) {
                            var options = '<option value="">Select Teacher</option>';
                            response.data.forEach(function(teacher) {
                                options += '<option value="' + teacher.id + '">' + teacher.name + ' (' + teacher.email + ')</option>';
                            });
                            $('#single_teacher').html(options);
                            $('#single_teacher_section').show();
                        } else {
                            alert('No teachers found');
                        }
                    },
                    error: function() {
                        alert('Error loading teachers');
                    },
                    complete: function() {
                        $('#load_teachers').prop('disabled', false).text('Load Teachers');
                    }
                });
            });

            // Update teacher email when teacher is selected
            $('#single_teacher').change(function() {
                var teacherId = $(this).val();
                if (teacherId) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'educare_get_teacher_email',
                            teacher_id: teacherId,
                            nonce: '<?php echo wp_create_nonce('educare_get_teacher_email'); ?>'
                        },
                        success: function(response) {
                            if (response.success && response.data.email) {
                                $('#teacher_email_address').val(response.data.email);
                            } else {
                                $('#teacher_email_address').val('');
                            }
                        },
                        error: function() {
                            $('#teacher_email_address').val('');
                        }
                    });
                } else {
                    $('#teacher_email_address').val('');
                }
            });

            // Send single teacher email
            $('#send_single_teacher_email').click(function() {
                var teacherId = $('#single_teacher').val();
                var customMessage = $('#teacher_custom_message').val();
                
                if (!teacherId) {
                    alert('Please select a teacher first');
                    return;
                }
                
                $(this).prop('disabled', true).text('Sending...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_single_teacher_email',
                        teacher_id: teacherId,
                        custom_message: customMessage,
                        nonce: '<?php echo wp_create_nonce('educare_send_single_teacher_email'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#teacher_email_status_content').html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                        } else {
                            $('#teacher_email_status_content').html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                        }
                        $('#teacher_email_status').show();
                    },
                    error: function() {
                        $('#teacher_email_status_content').html('<div class="notice notice-error"><p>Error sending email</p></div>');
                        $('#teacher_email_status').show();
                    },
                    complete: function() {
                        $('#send_single_teacher_email').prop('disabled', false).text('Send Email');
                    }
                });
            });

            // Preview teacher email
            $('#preview_teacher_email').click(function() {
                var teacherId = $('#single_teacher').val();
                var customMessage = $('#teacher_custom_message').val();
                
                if (!teacherId) {
                    alert('Please select a teacher first');
                    return;
                }
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_preview_teacher_email',
                        teacher_id: teacherId,
                        custom_message: customMessage,
                        nonce: '<?php echo wp_create_nonce('educare_preview_teacher_email'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Open preview in new window
                            var previewWindow = window.open('', '_blank', 'width=800,height=600');
                            previewWindow.document.write('<html><head><title>' + response.data.subject + '</title></head><body>' + response.data.content + '</body></html>');
                            previewWindow.document.close();
                        } else {
                            alert('Error generating preview: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error generating preview');
                    }
                });
            });

            // Load teachers for bulk email
            $('#load_bulk_teachers').click(function() {
                $(this).prop('disabled', true).text('Loading...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_teachers',
                        nonce: '<?php echo wp_create_nonce('educare_get_teachers'); ?>'
                    },
                    success: function(response) {
                        if (response.success && response.data.length > 0) {
                            displayBulkTeachers(response.data);
                            $('#send_bulk_teacher_emails').show();
                        } else {
                            alert('No teachers found');
                        }
                    },
                    error: function() {
                        alert('Error loading teachers');
                    },
                    complete: function() {
                        $('#load_bulk_teachers').prop('disabled', false).text('Load Teachers for Bulk Email');
                    }
                });
            });

            // Send bulk teacher emails
            $('#send_bulk_teacher_emails').click(function() {
                var bulkMessage = $('#bulk_teacher_message').val();
                
                if (!confirm('Are you sure you want to send emails to all teachers? This action cannot be undone.')) {
                    return;
                }
                
                $(this).prop('disabled', true).text('Sending Bulk Emails...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_bulk_teacher_emails',
                        custom_message: bulkMessage,
                        nonce: '<?php echo wp_create_nonce('educare_send_bulk_teacher_emails'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            var html = '<div class="notice notice-success"><p>';
                            html += 'Bulk email completed! Sent: ' + response.data.sent + ', Failed: ' + response.data.failed + ', Total: ' + response.data.total;
                            html += '</p></div>';
                            
                            if (response.data.results && response.data.results.length > 0) {
                                html += '<h4>Detailed Results:</h4>';
                                html += '<table class="wp-list-table widefat fixed striped">';
                                html += '<thead><tr><th>Teacher</th><th>Status</th><th>Message</th></tr></thead><tbody>';
                                
                                response.data.results.forEach(function(result) {
                                    var statusClass = result.status === 'success' ? 'success' : 'error';
                                    html += '<tr>';
                                    html += '<td>' + result.teacher + '</td>';
                                    html += '<td><span class="status ' + statusClass + '">' + result.status + '</span></td>';
                                    html += '<td>' + result.message + '</td>';
                                    html += '</tr>';
                                });
                                
                                html += '</tbody></table>';
                            }
                            
                            $('#teacher_email_status_content').html(html);
                        } else {
                            $('#teacher_email_status_content').html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                        }
                        $('#teacher_email_status').show();
                    },
                    error: function() {
                        $('#teacher_email_status_content').html('<div class="notice notice-error"><p>Error sending bulk emails</p></div>');
                        $('#teacher_email_status').show();
                    },
                    complete: function() {
                        $('#send_bulk_teacher_emails').prop('disabled', false).text('Send Bulk Emails to All Teachers');
                    }
                });
            });

            function displayBulkTeachers(teachers) {
                var html = '<table class="wp-list-table widefat fixed striped">';
                html += '<thead><tr><th>Name</th><th>Email</th><th>Username</th></tr></thead><tbody>';
                
                teachers.forEach(function(teacher) {
                    html += '<tr>';
                    html += '<td>' + teacher.name + '</td>';
                    html += '<td>' + teacher.email + '</td>';
                    html += '<td>' + teacher.username + '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                html += '<p><strong>Total Teachers:</strong> ' + teachers.length + '</p>';
                
                $('#bulk_teachers_table').html(html);
                $('#bulk_teachers_list').show();
            }

            // ==============================
            // TEACHER EMAIL TEMPLATE EDITOR
            // ==============================

            // Initialize teacher template editor
            var teacherEditor = $('#teacher_rich_editor');
            var teacherTextarea = $('#teacher_email_template');

            // Update textarea when editor content changes
            teacherEditor.on('input', function() {
                teacherTextarea.val($(this).html());
            });

            // Teacher template formatting functions
            function formatTeacherText(command, value) {
                teacherEditor.focus();
                document.execCommand(command, false, value);
                teacherTextarea.val(teacherEditor.html());
            }

            function insertTeacherLink() {
                teacherEditor.focus();
                var url = prompt('Enter URL:');
                if (url) {
                    document.execCommand('createLink', false, url);
                    teacherTextarea.val(teacherEditor.html());
                }
            }

            function insertTeacherPlaceholder(placeholder) {
                try {
                    // Focus on the editor first
                    teacherEditor[0].focus();
                    
                    var selection = window.getSelection();
                    var range;
                    var editorElement = teacherEditor[0];
                    
                    // Create placeholder text
                    var placeholderText = '{' + placeholder + '}';
                    
                    // Method 1: Try to use the current selection/cursor position
                    if (selection.rangeCount > 0) {
                        range = selection.getRangeAt(0);
                        
                        // Check if the range is within our editor
                        var isInEditor = false;
                        var container = range.commonAncestorContainer;
                        
                        // Walk up the DOM tree to check if we're in the editor
                        while (container) {
                            if (container === editorElement) {
                                isInEditor = true;
                                break;
                            }
                            container = container.parentNode;
                        }
                        
                        if (isInEditor) {
                            // We have a valid cursor position, insert here
                            var placeholderSpan = document.createElement('span');
                            placeholderSpan.textContent = placeholderText;
                            placeholderSpan.style.background = '#e3f2fd';
                            placeholderSpan.style.padding = '2px 4px';
                            placeholderSpan.style.borderRadius = '3px';
                            placeholderSpan.style.fontWeight = 'bold';
                            placeholderSpan.style.margin = '0 2px';
                            placeholderSpan.style.display = 'inline';
                            
                            range.deleteContents();
                            range.insertNode(placeholderSpan);
                            
                            // Position cursor after the placeholder
                            range.setStartAfter(placeholderSpan);
                            range.setEndAfter(placeholderSpan);
                            selection.removeAllRanges();
                            selection.addRange(range);
                            
                            teacherTextarea.val(teacherEditor.html());
                            return;
                        }
                    }
                    
                    // Method 2: Use document.execCommand as fallback
                    if (document.queryCommandSupported('insertHTML')) {
                        var placeholderHtml = '<span style="background: #e3f2fd; padding: 2px 4px; border-radius: 3px; font-weight: bold; margin: 0 2px; display: inline;">' + placeholderText + '</span>';
                        document.execCommand('insertHTML', false, placeholderHtml);
                        teacherTextarea.val(teacherEditor.html());
                        return;
                    }
                    
                    // Method 3: Append to the end as final fallback
                    var placeholderSpan = document.createElement('span');
                    placeholderSpan.textContent = placeholderText;
                    placeholderSpan.style.background = '#e3f2fd';
                    placeholderSpan.style.padding = '2px 4px';
                    placeholderSpan.style.borderRadius = '3px';
                    placeholderSpan.style.fontWeight = 'bold';
                    placeholderSpan.style.margin = '0 2px';
                    placeholderSpan.style.display = 'inline';
                    
                    editorElement.appendChild(placeholderSpan);
                    
                    // Set cursor after the new placeholder
                    range = document.createRange();
                    range.setStartAfter(placeholderSpan);
                    range.setEndAfter(placeholderSpan);
                    selection.removeAllRanges();
                    selection.addRange(range);
                    
                    teacherTextarea.val(teacherEditor.html());
                    
                } catch (error) {
                    // Ultimate fallback - just append text
                    var currentContent = teacherEditor.html();
                    var newContent = currentContent + ' ' + '{' + placeholder + '}' + ' ';
                    teacherEditor.html(newContent);
                    teacherTextarea.val(newContent);
                }
            }

            // Preview teacher template
            $('#preview_teacher_template').click(function() {
                var content = teacherEditor.html();
                if (!content.trim()) {
                    alert('Template is empty');
                    return;
                }

                // Replace placeholders with sample data for preview
                var previewContent = content.replace(/{teacher_name}/g, 'John Doe')
                    .replace(/{message}/g, 'This is a sample message')
                    .replace(/{school_name}/g, '<?php echo esc_js(get_option('educare_smtp_from_name', get_bloginfo('name'))); ?>')
                    .replace(/{school_logo}/g, '<img src="<?php echo esc_url(get_option('educare_email_school_logo', '')); ?>" alt="School Logo" style="max-width: 200px; height: auto;">')
                    .replace(/{date}/g, new Date().toLocaleDateString())
                    .replace(/{academic_year}/g, new Date().getFullYear() + '-' + (new Date().getFullYear() + 1))
                    .replace(/{term}/g, 'Current Term');

                $('#teacher_template_preview').html(previewContent);
            });

            // Reset teacher template to default
            $('#reset_teacher_template').click(function() {
                if (confirm('Are you sure you want to reset the template to default? This will overwrite your current template.')) {
                    var defaultTemplate = `<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #fff; border: 1px solid #ddd;">
                        <div style="background: #f8f9fa; padding: 20px; text-align: center; border-bottom: 1px solid #ddd;">
                            {school_logo}
                            <h1 style="margin: 0; color: #2c3e50;">{school_name}</h1>
                            <p style="margin: 5px 0 0; color: #666;">Teacher Notification</p>
                        </div>
                        <div style="padding: 30px;">
                            <h2 style="color: #2c3e50; margin-bottom: 20px;">Dear {teacher_name},</h2>
                            <p>We hope this message finds you well. This notification is being sent to keep you informed about important updates from the school.</p>
                            
                            {message}
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #007bff;">
                                <h3 style="margin-top: 0; color: #2c3e50;">Notification Details</h3>
                                <p><strong>Date:</strong> {date}</p>
                                <p><strong>Academic Year:</strong> {academic_year}</p>
                                <p><strong>Term:</strong> {term}</p>
                            </div>
                            
                            <p>Thank you for your continued dedication to our students' academic success. Please feel free to reach out to the administration if you need any additional information.</p>
                            
                            <p>Best regards,<br><strong>{school_name} Administration</strong></p>
                        </div>
                        <div style="background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #ddd; color: #666; font-size: 12px;">
                            <p>This is an automated notification. Please do not reply to this email.</p>
                        </div>
                    </div>`;
                    
                    teacherEditor.html(defaultTemplate);
                    teacherTextarea.val(defaultTemplate);
                }
            });

            // ==============================
            // WHATSAPP INTEGRATION
            // ==============================

            // Test WhatsApp connection
            $('#test_whatsapp').click(function() {
                var accessToken = $('#whatsapp_access_token').val();
                var phoneNumberId = $('#whatsapp_phone_number_id').val();

                if (!accessToken || !phoneNumberId) {
                    alert('Please enter both Access Token and Phone Number ID');
                    return;
                }

                $('#test_whatsapp').prop('disabled', true).text('Testing...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_test_whatsapp',
                        nonce: '<?php echo wp_create_nonce('educare_test_whatsapp'); ?>',
                        access_token: accessToken,
                        phone_number_id: phoneNumberId
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('WhatsApp connection successful!\nPhone Number: ' + response.data.phone_number + '\nVerified Name: ' + response.data.verified_name);
                        } else {
                            alert('WhatsApp connection failed: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error testing WhatsApp connection');
                    },
                    complete: function() {
                        $('#test_whatsapp').prop('disabled', false).text('Test Connection');
                    }
                });
            });

            // Get parent WhatsApp number
            $('#single_student_whatsapp').change(function() {
                var studentId = $(this).val();
                if (studentId) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'educare_get_parent_whatsapp',
                            nonce: '<?php echo wp_create_nonce('educare_get_parent_whatsapp'); ?>',
                            student_id: studentId
                        },
                        success: function(response) {
                            if (response.success) {
                                $('#parent_whatsapp').val(response.data.whatsapp_number);
                            } else {
                                $('#parent_whatsapp').val('');
                            }
                        }
                    });
                }
            });

            // Send single WhatsApp message
            $('#send_single_whatsapp').click(function() {
                var studentId = $('#single_student').val();
                var whatsappNumber = $('#parent_whatsapp').val();

                if (!studentId) {
                    alert('Please select a student');
                    return;
                }

                if (!whatsappNumber) {
                    alert('Please enter WhatsApp number');
                    return;
                }

                if (!confirm('Send WhatsApp message to ' + whatsappNumber + '?')) {
                    return;
                }

                $('#send_single_whatsapp').prop('disabled', true).text('Sending...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_single_whatsapp',
                        nonce: '<?php echo wp_create_nonce('educare_send_single_whatsapp'); ?>',
                        student_id: studentId,
                        whatsapp_number: whatsappNumber
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('WhatsApp message sent successfully!');
                        } else {
                            alert('Failed to send WhatsApp message: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error sending WhatsApp message');
                    },
                    complete: function() {
                        $('#send_single_whatsapp').prop('disabled', false).text('Send WhatsApp Message');
                    }
                });
            });

            // Load students for WhatsApp
            $('#load_whatsapp_students').click(function() {
                var classVal = $('#whatsapp_class').val();
                var yearVal = $('#whatsapp_year').val();
                var examVal = $('#whatsapp_exam').val();
                var groupVal = $('#whatsapp_group').val();

                if (!classVal || !yearVal || !examVal) {
                    alert('Please select Class, Year, and Exam');
                    return;
                }

                $('#load_whatsapp_students').prop('disabled', true).text('Loading...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_students',
                        nonce: '<?php echo wp_create_nonce('educare_get_students'); ?>',
                        class: classVal,
                        year: yearVal,
                        exam: examVal,
                        group: groupVal
                    },
                    success: function(response) {
                        if (response.success) {
                            displayWhatsAppStudents(response.data);
                            $('#send_bulk_whatsapp').show();
                        } else {
                            alert('Error loading students: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error loading students');
                    },
                    complete: function() {
                        $('#load_whatsapp_students').prop('disabled', false).text('Load Students');
                    }
                });
            });

            function displayWhatsAppStudents(students) {
                var html = '<table class="wp-list-table widefat fixed striped">';
                html += '<thead><tr><th><input type="checkbox" id="select_all_whatsapp"></th><th>Name</th><th>Roll No</th><th>Class</th><th>WhatsApp Number</th></tr></thead><tbody>';
                
                students.forEach(function(student) {
                    html += '<tr>';
                    html += '<td><input type="checkbox" name="whatsapp_student_ids[]" value="' + student.id + '" class="whatsapp-student-checkbox"></td>';
                    html += '<td>' + student.name + '</td>';
                    html += '<td>' + student.roll_no + '</td>';
                    html += '<td>' + student.class + '</td>';
                    html += '<td>' + (student.whatsapp_number || 'Not available') + '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                html += '<p><strong>Total Students:</strong> ' + students.length + '</p>';
                
                $('#whatsapp_students_table').html(html);
                $('#whatsapp_students_list').show();

                // Handle select all checkbox
                $('#select_all_whatsapp').change(function() {
                    $('.whatsapp-student-checkbox').prop('checked', $(this).is(':checked'));
                });
            }

            // Send bulk WhatsApp messages
            $('#send_bulk_whatsapp').click(function() {
                var selectedStudents = $('.whatsapp-student-checkbox:checked').map(function() {
                    return $(this).val();
                }).get();

                if (selectedStudents.length === 0) {
                    alert('Please select at least one student');
                    return;
                }

                if (!confirm('Send WhatsApp messages to ' + selectedStudents.length + ' students?')) {
                    return;
                }

                $('#send_bulk_whatsapp').prop('disabled', true).text('Sending...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_send_bulk_whatsapp',
                        nonce: '<?php echo wp_create_nonce('educare_send_bulk_whatsapp'); ?>',
                        student_ids: selectedStudents
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('WhatsApp messages sent!\nSuccessful: ' + response.data.success_count + '\nFailed: ' + response.data.error_count);
                        } else {
                            alert('Failed to send WhatsApp messages: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error sending WhatsApp messages');
                    },
                    complete: function() {
                        $('#send_bulk_whatsapp').prop('disabled', false).text('Send Bulk WhatsApp Messages');
                    }
                });
            });

            // Collapsible sections functionality
            $('.section-header').click(function() {
                var target = $(this).find('.collapse-toggle').data('target');
                var content = $('#' + target);
                var icon = $(this).find('.collapse-icon');
                var toggle = $(this).find('.collapse-toggle');
                
                content.slideToggle('fast');
                toggle.toggleClass('collapsed');
            });

            // Initialize all sections as collapsed except the first one
            $('.collapsible-section').each(function(index) {
                if (index > 0) { // Keep first section open, collapse others
                    var content = $(this).find('.section-content');
                    var toggle = $(this).find('.collapse-toggle');
                    content.hide();
                    toggle.addClass('collapsed');
                }
            });

            // PDF Merging functionality
            $('#merge_bulk_pdfs').click(function() {
                var className = $('#merge_class').val();
                var year = $('#merge_year').val();
                var exam = $('#merge_exam').val();

                if (!className || !year || !exam) {
                    alert('Please select Class, Year, and Exam');
                    return;
                }

                if (!confirm('Merge PDFs for all students in ' + className + ' (' + year + ' - ' + exam + ')?')) {
                    return;
                }

                $(this).prop('disabled', true).text('Merging...');
                $('#merge_status').show();
                $('#merge_status_content').html('<div class="notice notice-info"><p>Starting PDF merge process...</p></div>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_merge_bulk_pdf',
                        nonce: '<?php echo wp_create_nonce('educare_merge_pdf'); ?>',
                        class_name: className,
                        year: year,
                        exam: exam
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#merge_status_content').html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                        } else {
                            $('#merge_status_content').html('<div class="notice notice-error"><p>Error: ' + response.data + '</p></div>');
                        }
                    },
                    error: function() {
                        $('#merge_status_content').html('<div class="notice notice-error"><p>Error merging PDFs</p></div>');
                    },
                    complete: function() {
                        $('#merge_bulk_pdfs').prop('disabled', false).text('Merge Bulk PDFs');
                    }
                });
            });

            // View Merged PDFs functionality
            $('#view_merged_pdfs').click(function() {
                $(this).prop('disabled', true).text('Loading...');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_get_merged_pdfs',
                        nonce: '<?php echo wp_create_nonce('educare_merge_pdf'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            displayMergedPDFs(response.data.pdfs);
                            $('#merged_pdfs_list').show();
                        } else {
                            alert('Error loading merged PDFs: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error loading merged PDFs');
                    },
                    complete: function() {
                        $('#view_merged_pdfs').prop('disabled', false).text('View Merged PDFs');
                    }
                });
            });

            function displayMergedPDFs(pdfs) {
                if (pdfs.length === 0) {
                    $('#merged_pdfs_table').html('<p>No merged PDFs found.</p>');
                    return;
                }

                var html = '<table class="wp-list-table widefat fixed striped">';
                html += '<thead><tr><th>Student Name</th><th>Filename</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead><tbody>';
                
                pdfs.forEach(function(pdf) {
                    html += '<tr>';
                    html += '<td>' + (pdf.student_name || 'Unknown') + '</td>';
                    html += '<td>' + pdf.filename + '</td>';
                    html += '<td>' + pdf.size + '</td>';
                    html += '<td>' + pdf.created + '</td>';
                    html += '<td>';
                    html += '<a href="' + pdf.url + '" target="_blank" class="button button-small">Download</a> ';
                    html += '<button class="button button-small button-secondary delete-merged-pdf" data-filename="' + pdf.filename + '">Delete</button>';
                    html += '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                html += '<p><strong>Total Merged PDFs:</strong> ' + pdfs.length + '</p>';
                
                $('#merged_pdfs_table').html(html);
            }

            // Delete merged PDF functionality
            $(document).on('click', '.delete-merged-pdf', function() {
                var filename = $(this).data('filename');
                var row = $(this).closest('tr');

                if (!confirm('Delete merged PDF: ' + filename + '?')) {
                    return;
                }

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'educare_delete_merged_pdf',
                        nonce: '<?php echo wp_create_nonce('educare_merge_pdf'); ?>',
                        filename: filename
                    },
                    success: function(response) {
                        if (response.success) {
                            row.fadeOut();
                        } else {
                            alert('Error deleting PDF: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error deleting PDF');
                    }
                });
            });

        });
    </script>
</div> 