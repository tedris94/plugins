<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Educare Results Emailer - mPDF Settings</h1>
    
    <div class="notice notice-info">
        <p><strong>mPDF Addon:</strong> Enhanced PDF generation (Arabic/RTL-friendly). Composer ships many fonts (~90MB); after updating dependencies run <code>php <?php echo esc_html(str_replace('\\', '/', dirname(__DIR__)) . '/bin/prune-mpdf-fonts.php'); ?></code> in this plugin folder to remove unused bundles and reclaim disk space.</p>
    </div>
    
    <?php
    // Check if mPDF is available
    $mpdf_available = class_exists('mPDF') || class_exists('Mpdf\Mpdf');
    if (!$mpdf_available) {
        echo '<div class="notice notice-warning">';
        echo '<p><strong>mPDF Library Not Available:</strong> Please install mPDF via Composer: <code>composer require mpdf/mpdf</code></p>';
        echo '</div>';
    }
    ?>
    
    <div class="card">
        <h2>mPDF Status</h2>
        <table class="form-table">
            <tr>
                <th>mPDF Library</th>
                <td>
                    <?php if ($mpdf_available): ?>
                        <span style="color: green;">✓ Available</span>
                    <?php else: ?>
                        <span style="color: red;">✗ Not Available</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Current Template</th>
                <td>
                    <?php 
                    if (function_exists('educare_check_status')) {
                        $current_template = educare_check_status('results_card_template');
                        echo esc_html($current_template ?: 'Default Template');
                    } else {
                        echo 'Educare not available';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <th>Auto-Switch Status</th>
                <td>
                    <?php 
                    $auto_switch = get_option('educare_mpdf_auto_switch', 'yes');
                    echo esc_html($auto_switch === 'yes' ? 'Enabled' : 'Disabled');
                    ?>
                </td>
            </tr>
        </table>
        
        <p>
            <button type="button" id="test_mpdf" class="button button-secondary" <?php echo $mpdf_available ? '' : 'disabled'; ?>>
                Test mPDF Configuration
            </button>
            <span id="test_result"></span>
        </p>
    </div>
    
    <form method="post" action="options.php">
        <?php settings_fields('educare_mpdf_settings'); ?>
        
        <div class="card">
            <h2>mPDF Configuration</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_enabled">Enable mPDF</label>
                    </th>
                    <td>
                        <select name="educare_mpdf_enabled" id="educare_mpdf_enabled">
                            <option value="yes" <?php selected(get_option('educare_mpdf_enabled', 'yes'), 'yes'); ?>>Yes</option>
                            <option value="no" <?php selected(get_option('educare_mpdf_enabled', 'yes'), 'no'); ?>>No</option>
                        </select>
                        <p class="description">Enable mPDF for enhanced PDF generation with better Arabic and RTL support.</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_primary_for_pdfs"><?php esc_html_e('Prefer mPDF for PDF files', 'educare-results-emailer-mpdf'); ?></label>
                    </th>
                    <td>
                        <select name="educare_mpdf_primary_for_pdfs" id="educare_mpdf_primary_for_pdfs">
                            <option value="yes" <?php selected(get_option('educare_mpdf_primary_for_pdfs', 'yes'), 'yes'); ?>><?php esc_html_e('Yes (recommended)', 'educare-results-emailer-mpdf'); ?></option>
                            <option value="no" <?php selected(get_option('educare_mpdf_primary_for_pdfs', 'yes'), 'no'); ?>><?php esc_html_e('No — only for Arabic / RTL templates (legacy)', 'educare-results-emailer-mpdf'); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e('When Yes, bulk and server-generated report PDFs use mPDF first whenever this addon loads. Disable only if you need dompdf-first routing.', 'educare-results-emailer-mpdf'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_auto_switch"><?php esc_html_e('Arabic selective mode (legacy)', 'educare-results-emailer-mpdf'); ?></label>
                    </th>
                    <td>
                        <select name="educare_mpdf_auto_switch" id="educare_mpdf_auto_switch">
                            <option value="yes" <?php selected(get_option('educare_mpdf_auto_switch', 'yes'), 'yes'); ?>>Yes</option>
                            <option value="no" <?php selected(get_option('educare_mpdf_auto_switch', 'yes'), 'no'); ?>>No</option>
                        </select>
                        <p class="description"><?php esc_html_e('Only used when Prefer mPDF is set to No. Chooses mPDF for RTL templates / Arabic student names.', 'educare-results-emailer-mpdf'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_rtl_templates">RTL Templates</label>
                    </th>
                    <td>
                        <?php 
                        $rtl_templates = get_option('educare_mpdf_rtl_templates', array('educare_arabic_rtl_template'));
                        $available_templates = array(
                            'educare_arabic_rtl_template' => 'Arabic RTL Template (educare-custom-template)',
                            'educare_custom_template' => 'Custom Template (educare-custom-template)',
                            'educare_modern_template' => 'Modern Template (educare-modern-template)',
                            'educare_default_results_card' => 'Default Results Card (educare)'
                        );
                        
                        foreach ($available_templates as $template_id => $template_name):
                            $checked = in_array($template_id, $rtl_templates) ? 'checked' : '';
                        ?>
                            <label style="display: block; margin-bottom: 5px;">
                                <input type="checkbox" name="educare_mpdf_rtl_templates[]" 
                                       value="<?php echo esc_attr($template_id); ?>" 
                                       <?php echo $checked; ?>>
                                <?php echo esc_html($template_name); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">Select which templates should automatically use mPDF for better RTL support. By default, Arabic RTL template is enabled.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_font_family">Default Font Family</label>
                    </th>
                    <td>
                        <select name="educare_mpdf_font_family" id="educare_mpdf_font_family">
                            <option value="DejaVuSansCondensed" <?php selected(get_option('educare_mpdf_font_family', 'DejaVuSansCondensed'), 'DejaVuSansCondensed'); ?>>DejaVu Sans Condensed (Best for Arabic)</option>
                            <option value="DejaVuSans" <?php selected(get_option('educare_mpdf_font_family', 'DejaVuSansCondensed'), 'DejaVuSans'); ?>>DejaVu Sans</option>
                            <option value="DejaVuSerif" <?php selected(get_option('educare_mpdf_font_family', 'DejaVuSansCondensed'), 'DejaVuSerif'); ?>>DejaVu Serif</option>
                            <option value="FreeSans" <?php selected(get_option('educare_mpdf_font_family', 'DejaVuSansCondensed'), 'FreeSans'); ?>>Free Sans</option>
                            <option value="FreeSerif" <?php selected(get_option('educare_mpdf_font_family', 'DejaVuSansCondensed'), 'FreeSerif'); ?>>Free Serif</option>
                        </select>
                        <p class="description">Select the default font family for PDF generation. DejaVu fonts have excellent Arabic support.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="educare_mpdf_font_size">Default Font Size</label>
                    </th>
                    <td>
                        <input type="number" name="educare_mpdf_font_size" id="educare_mpdf_font_size" 
                               value="<?php echo esc_attr(get_option('educare_mpdf_font_size', 12)); ?>" 
                               min="8" max="24" step="1">
                        <p class="description">Set the default font size for PDF generation (8-24).</p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>Template Priority</h2>
            <p>When mPDF is enabled, the system will use the following priority for PDF generation:</p>
            <ol>
                <li><strong>mPDF</strong> - For Arabic and RTL templates (best quality)</li>
                <li><strong>dompdf</strong> - For LTR templates (fallback)</li>
            </ol>
            <p><strong>Note:</strong> The current LTR implementation will not be affected. mPDF will only be used when explicitly configured or for RTL templates.</p>
        </div>
        
        <?php submit_button('Save Settings'); ?>
    </form>
    
    <div class="card">
        <h2>Test mPDF Generation</h2>
        <p>Test mPDF functionality by generating a sample PDF. Select the class, year, and exam to test with:</p>
        
        <table class="form-table">
            <tr>
                <th scope="row"><label for="test_class">Class</label></th>
                <td>
                    <select name="test_class" id="test_class" style="min-width: 200px;">
                        <option value="">Select Class</option>
                        <?php
                        if (function_exists('educare_get_options')) {
                            educare_get_options('Class', '');
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="test_year">Academic Year</label></th>
                <td>
                    <select name="test_year" id="test_year" style="min-width: 200px;">
                        <option value="">Select Year</option>
                        <?php
                        if (function_exists('educare_get_options')) {
                            educare_get_options('Year', '');
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="test_exam">Exam</label></th>
                <td>
                    <select name="test_exam" id="test_exam" style="min-width: 200px;">
                        <option value="">Select Exam</option>
                        <?php
                        if (function_exists('educare_get_options')) {
                            educare_get_options('Exam', '');
                        }
                        ?>
                    </select>
                </td>
            </tr>
        </table>
        
        <p>
            <button type="button" id="test_mpdf_generation" class="button button-primary" <?php echo $mpdf_available ? '' : 'disabled'; ?>>
                Generate Test PDF
            </button>
            <span id="test_generation_result"></span>
        </p>
    </div>
    
    <div class="card">
        <h2>📊 PDF Status</h2>
        <p>View and manage all generated PDF files. Files are stored under <code>year/exam/class/</code> folders (e.g. <code>2025-2026/First-Term/Class-3/</code>). Filter by year, exam, class, or filename.</p>
        
        <div class="form-group" style="margin-bottom: 15px;">
            <label for="pdf_filter" style="display: block; margin-bottom: 5px;"><strong>Filter by Filename:</strong></label>
            <input type="text" id="pdf_filter" name="pdf_filter" placeholder="e.g., 20242025, 20252026, or any text" style="width: 300px; padding: 5px;">
            <button type="button" id="clear_pdf_filter" class="button button-secondary" style="margin-left: 10px;">Clear Filter</button>
        </div>
        
        <div id="pdf_status_content">
            <p>Loading PDF status...</p>
        </div>
    </div>
    
    <div class="card">
        <h2>Installation Instructions</h2>
        <h3>1. Install mPDF Library</h3>
        <p>Install mPDF via Composer in your WordPress root directory:</p>
        <code>composer require mpdf/mpdf</code>
        
        <h3>2. Verify Installation</h3>
        <p>After installation, refresh this page. The mPDF status should show "Available".</p>
        
        <h3>3. Configure Settings</h3>
        <p>Configure the settings above to enable mPDF for your preferred templates.</p>
        
        <h3>4. Test Generation</h3>
        <p>Use the test buttons above to verify mPDF is working correctly.</p>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Test mPDF Configuration
    $('#test_mpdf').click(function() {
        var button = $(this);
        var resultSpan = $('#test_result');
        
        button.prop('disabled', true).text('Testing...');
        resultSpan.html('');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_mpdf_test',
                nonce: '<?php echo wp_create_nonce('educare_mpdf_test'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var result = '<div style="margin-top: 10px; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;">';
                    result += '<strong>Test Results:</strong><br>';
                    result += '• mPDF Available: ' + (data.mpdf_available ? 'Yes' : 'No') + '<br>';
                    result += '• Current Template: ' + (data.current_template || 'Default') + '<br>';
                    result += '• Auto-Switch: ' + (data.auto_switch_enabled ? 'Enabled' : 'Disabled') + '<br>';
                    result += '• RTL Templates: ' + data.rtl_templates.join(', ');
                    result += '</div>';
                    resultSpan.html(result);
                } else {
                    resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">Error: ' + response.data + '</div>');
                }
            },
            error: function() {
                resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">AJAX Error: Failed to test mPDF configuration</div>');
            },
            complete: function() {
                button.prop('disabled', false).text('Test mPDF Configuration');
            }
        });
    });
    
    // Test mPDF Generation
    $('#test_mpdf_generation').click(function() {
        var button = $(this);
        var resultSpan = $('#test_generation_result');
        
        // Get selected values
        var testClass = $('#test_class').val();
        var testYear = $('#test_year').val();
        var testExam = $('#test_exam').val();
        
        // Validate selections
        if (!testClass || !testYear || !testExam) {
            resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #fff3cd; border: 1px solid #ffeeba; border-radius: 4px; color: #856404;">Please select Class, Year, and Exam before generating test PDF.</div>');
            return;
        }
        
        button.prop('disabled', true).text('Generating...');
        resultSpan.html('');
        
        // Get first available student for testing
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_get_students',
                class: testClass,
                year: testYear,
                exam: testExam,
                nonce: '<?php echo wp_create_nonce('educare_get_students'); ?>'
            },
            success: function(response) {
                if (response.success && response.data && response.data.length > 0) {
                    var student = response.data[0];
                    testMpdfGeneration(student.id);
                } else {
                    resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">No students found for Class: ' + testClass + ', Year: ' + testYear + ', Exam: ' + testExam + '. Please try different selections.</div>');
                    button.prop('disabled', false).text('Generate Test PDF');
                }
            },
            error: function() {
                resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">Failed to get students for testing</div>');
                button.prop('disabled', false).text('Generate Test PDF');
            }
        });
    });
    
    function testMpdfGeneration(studentId) {
        var button = $('#test_mpdf_generation');
        var resultSpan = $('#test_generation_result');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_mpdf_generate_pdf',
                student_id: studentId,
                nonce: '<?php echo wp_create_nonce('educare_mpdf_generate'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var result = '<div style="margin-top: 10px; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;">';
                    result += '<strong>Test PDF Generated Successfully!</strong><br>';
                    result += '• File: ' + data.filename + '<br>';
                    result += '• Size: ' + data.file_size + ' bytes<br>';
                    result += '• Method: ' + data.method + '<br>';
                    result += '• Message: ' + data.message;
                    result += '</div>';
                    resultSpan.html(result);
                    // Reload PDF status after successful generation
                    loadPdfStatus();
                } else {
                    resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">Error: ' + response.data + '</div>');
                }
            },
            error: function() {
                resultSpan.html('<div style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">AJAX Error: Failed to generate test PDF</div>');
            },
            complete: function() {
                button.prop('disabled', false).text('Generate Test PDF');
            }
        });
    }
    
    // PDF Status Management
    var pdfFilesData = [];
    
    function loadPdfStatus() {
        $('#pdf_status_content').html('<p>Loading PDF status...</p>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_get_pdf_status',
                nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    pdfFilesData = response.data.pdf_files || [];
                    renderPdfStatus(pdfFilesData);
                } else {
                    $('#pdf_status_content').html('<p style="color: #dc3232;">Error loading PDF status</p>');
                }
            },
            error: function() {
                $('#pdf_status_content').html('<p style="color: #dc3232;">AJAX Error: Failed to load PDF status</p>');
            }
        });
    }
    
    function renderPdfStatus(files) {
        var filterText = $('#pdf_filter').val().toLowerCase().trim();
        var filteredFiles = files;
        
        // Apply filter if filter text is provided
        if (filterText) {
            filteredFiles = files.filter(function(file) {
                var haystack = [
                    file.filename || '',
                    file.relative_path || '',
                    file.exam || '',
                    file.year || '',
                    file.class || ''
                ].join(' ').toLowerCase();
                return haystack.indexOf(filterText) !== -1;
            });
        }
        
        var html = '<p><strong>Total PDFs:</strong> ' + pdfFilesData.length;
        if (filterText) {
            html += ' <span style="color: #666;">(Filtered: ' + filteredFiles.length + ')</span>';
        }
        html += '</p>';
        
        if (filteredFiles.length > 0) {
            html += '<div style="margin-bottom: 10px;">';
            html += '<button type="button" id="delete_all_pdfs" class="button button-danger" style="background: #dc3232; color: #fff; border-color: #dc3232;">Delete All PDFs</button>';
            if (filterText) {
                html += ' <button type="button" id="delete_filtered_pdfs" class="button button-danger" style="background: #dc3232; color: #fff; border-color: #dc3232;">Delete Filtered PDFs</button>';
            }
            html += '</div>';
            
            html += '<table class="wp-list-table widefat fixed striped" id="pdf_status_table">';
            html += '<thead><tr><th>Exam</th><th>Year</th><th>Class</th><th>Filename</th><th>Size</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
            
            filteredFiles.forEach(function(file) {
                html += '<tr>';
                html += '<td>' + (file.exam || '—') + '</td>';
                html += '<td>' + (file.year || '—') + '</td>';
                html += '<td>' + (file.class || '—') + '</td>';
                html += '<td>' + file.filename + '</td>';
                html += '<td>' + (file.size / 1024).toFixed(1) + ' KB</td>';
                html += '<td>' + file.date + '</td>';
                html += '<td>';
                html += '<a href="' + file.url + '" target="_blank" class="button button-small">Download</a> ';
                html += '<button type="button" class="button button-small delete-pdf" data-relative-path="' + (file.relative_path || file.filename) + '" style="background: #dc3232; color: #fff; border-color: #dc3232;">Delete</button>';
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
            var relativePath = $(this).data('relative-path');
            if (confirm('Are you sure you want to delete "' + relativePath + '"?')) {
                deletePdf(relativePath);
            }
        });
        
        $('#delete_all_pdfs').off('click').on('click', function() {
            if (confirm('Are you sure you want to delete ALL PDF files? This action cannot be undone.')) {
                deleteAllPdfs();
            }
        });
        
        $('#delete_filtered_pdfs').off('click').on('click', function() {
            var filesToDelete = filteredFiles.map(function(f) { return f.relative_path || f.filename; });
            if (confirm('Are you sure you want to delete ' + filesToDelete.length + ' filtered PDF file(s)? This action cannot be undone.')) {
                deleteFilteredPdfs(filesToDelete);
            }
        });
    }
    
    function deletePdf(relativePath) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_delete_pdf',
                relative_path: relativePath,
                nonce: '<?php echo wp_create_nonce('educare_generate_pdf'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('PDF deleted successfully');
                    loadPdfStatus();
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
                    alert('All PDFs deleted successfully');
                    loadPdfStatus();
                } else {
                    alert('Error deleting PDFs: ' + response.data);
                }
            },
            error: function() {
                alert('Error deleting PDFs');
            }
        });
    }
    
    function deleteFilteredPdfs(relativePaths) {
        if (!relativePaths || relativePaths.length === 0) {
            return;
        }
        
        var deletedCount = 0;
        var errorCount = 0;
        var total = relativePaths.length;
        
        relativePaths.forEach(function(relativePath) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'educare_delete_pdf',
                    relative_path: relativePath,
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
                        loadPdfStatus();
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
                        loadPdfStatus();
                    }
                }
            });
        });
    }
    
    // Filter functionality
    $('#pdf_filter').on('input', function() {
        renderPdfStatus(pdfFilesData);
    });
    
    $('#clear_pdf_filter').on('click', function() {
        $('#pdf_filter').val('');
        renderPdfStatus(pdfFilesData);
    });
    
    // Load PDF status on page load
    loadPdfStatus();
});
</script>
