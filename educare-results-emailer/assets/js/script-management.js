jQuery(document).ready(function($) {
    'use strict';
    
    // Set flag to prevent double loading
    window.scriptManagementLoaded = true;
    
    // Script Management Variables
    let currentScripts = [];
    
    // Initialize script management
    function initScriptManagement() {
        // Bind events
        $('#upload_script').on('click', handleScriptUpload);
        $('#load_scripts').on('click', loadScripts);
        $('#delete_all_scripts').on('click', deleteAllScripts);
        $('#save_prefix').on('click', saveSchoolPrefix);
        $('#migrate_scripts').on('click', migrateExistingScripts);
        
        // Bulk upload events
        if ($('#bulk_upload_scripts').length > 0) {
            $('#bulk_upload_scripts').on('click', function(e) {
                e.preventDefault();
                handleBulkScriptUpload();
            });
            $('#clear_bulk_files').on('click', clearBulkFiles);
            $('#bulk_script_files').on('change', displaySelectedFiles);
        }
        
        // Auto-load scripts on page load
        loadScripts();
    }
    
    // Handle script upload
    function handleScriptUpload() {
        const $button = $('#upload_script');
        const $status = $('#script_upload_status');
        const $statusContent = $('#script_upload_status_content');
        
        // Validate form
        const classVal = $('#script_class').val();
        const yearVal = $('#script_year').val();
        const examVal = $('#script_exam').val();
        const regNo = $('#script_reg_no').val();
        const fileInput = $('#script_file')[0];
        
        if (!classVal || !yearVal || !examVal || !regNo || !fileInput.files[0]) {
            showScriptStatus('Please fill in all required fields and select a file.', 'error');
            return;
        }
        
        // Validate file type
        const file = fileInput.files[0];
        if (file.type !== 'application/pdf') {
            showScriptStatus('Only PDF files are allowed.', 'error');
            return;
        }
        
        // Create FormData
        const formData = new FormData();
        formData.append('action', 'educare_upload_student_script');
        formData.append('nonce', educare_script_vars.nonces.upload_script);
        formData.append('class', classVal);
        formData.append('year', yearVal);
        formData.append('exam', examVal);
        formData.append('group', $('#script_group').val());
        formData.append('reg_no', regNo);
        formData.append('script_file', file);
        
        // Disable button and show loading
        $button.prop('disabled', true).text('Uploading...');
        showScriptStatus('Uploading script...', 'info');
        
        // Send AJAX request
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showScriptStatus(response.data.message, 'success');
                    // Reset form
                    $('#script_class, #script_year, #script_exam, #script_group').val('');
                    $('#script_reg_no').val('');
                    $('#script_file').val('');
                    // Reload scripts list
                    loadScripts();
                } else {
                    showScriptStatus(response.data || 'Upload failed.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Upload failed. Please try again.', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text('Upload Script');
            }
        });
    }
    
    // Load scripts based on filters
    function loadScripts() {
        const $status = $('#script_upload_status');
        const $statusContent = $('#script_upload_status_content');
        
        const filters = {
            action: 'educare_get_student_scripts',
            nonce: educare_script_vars.nonces.get_scripts,
            class: $('#manage_script_class').val(),
            year: $('#manage_script_year').val(),
            exam: $('#manage_script_exam').val(),
            group: $('#manage_script_group').val()
        };
        
        showScriptStatus('Loading scripts...', 'info');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: filters,
            success: function(response) {
                if (response.success) {
                    currentScripts = response.data;
                    displayScripts(currentScripts);
                    showScriptStatus(`Loaded ${currentScripts.length} scripts.`, 'success');
                } else {
                    showScriptStatus(response.data || 'Failed to load scripts.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Failed to load scripts. Please try again.', 'error');
            }
        });
    }
    
    // Display scripts in table
    function displayScripts(scripts) {
        const $table = $('#scripts_table');
        
        if (scripts.length === 0) {
            $table.html('<p>No scripts found matching the selected filters.</p>');
            $('#scripts_list').show();
            return;
        }
        
        let html = `
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Registration No<br><small>(Original | Full)</small></th>
                        <th>Class</th>
                        <th>Year</th>
                        <th>Exam</th>
                        <th>Group</th>
                        <th>Filename</th>
                        <th>Upload Date</th>
                        <th>File Size</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        scripts.forEach(function(script) {
            const fileSize = formatFileSize(script.file_size);
            const uploadDate = new Date(script.upload_date).toLocaleDateString();
            
            html += `
                <tr>
                                         <td>
                         <strong>${script.original_reg_no || script.reg_no}</strong>
                         ${script.full_reg_no && script.full_reg_no !== script.original_reg_no ? 
                             '<br><small>Full: ' + script.full_reg_no + '</small>' : ''}
                     </td>
                    <td>${script.class}</td>
                    <td>${script.year}</td>
                    <td>${script.exam}</td>
                    <td>${script.group || 'N/A'}</td>
                    <td>${script.filename}</td>
                    <td>${uploadDate}</td>
                    <td>${fileSize}</td>
                    <td>
                        <button type="button" class="button button-small button-danger delete-script" 
                                data-filename="${script.filename}">Delete</button>
                    </td>
                </tr>
            `;
        });
        
        html += '</tbody></table>';
        $table.html(html);
        $('#scripts_list').show();
        
        // Bind delete events
        $('.delete-script').on('click', function() {
            const filename = $(this).data('filename');
            deleteScript(filename);
        });
    }
    
    // Delete a specific script
    function deleteScript(filename) {
        if (!confirm('Are you sure you want to delete this script?')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_delete_student_script',
                nonce: educare_script_vars.nonces.delete_script,
                filename: filename
            },
            success: function(response) {
                if (response.success) {
                    showScriptStatus(response.data, 'success');
                    loadScripts(); // Reload the list
                } else {
                    showScriptStatus(response.data || 'Failed to delete script.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Failed to delete script. Please try again.', 'error');
            }
        });
    }
    
    // Delete all scripts
    function deleteAllScripts() {
        if (!confirm('Are you sure you want to delete ALL scripts? This action cannot be undone.')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_delete_all_scripts',
                nonce: educare_script_vars.nonces.delete_all_scripts
            },
            success: function(response) {
                if (response.success) {
                    showScriptStatus(response.data.message, 'success');
                    currentScripts = [];
                    $('#scripts_table').html('<p>No scripts found.</p>');
                    $('#scripts_list').show();
                } else {
                    showScriptStatus(response.data || 'Failed to delete scripts.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Failed to delete scripts. Please try again.', 'error');
            }
        });
    }
    
    // Show script status message
    function showScriptStatus(message, type) {
        const $status = $('#script_upload_status');
        const $statusContent = $('#script_upload_status_content');
        
        let cssClass = 'notice';
        if (type === 'success') cssClass += ' notice-success';
        else if (type === 'error') cssClass += ' notice-error';
        else if (type === 'info') cssClass += ' notice-info';
        
        $statusContent.html(`<div class="${cssClass}"><p>${message}</p></div>`);
        $status.show();
        
        // Auto-hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $status.hide();
            }, 5000);
        }
    }
    
    // Format file size
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Save school prefix
    function saveSchoolPrefix() {
        const prefix = $('#school_prefix').val();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_save_school_prefix',
                nonce: educare_script_vars.nonces.save_prefix,
                prefix: prefix
            },
            success: function(response) {
                if (response.success) {
                    showScriptStatus('School prefix saved successfully.', 'success');
                } else {
                    showScriptStatus(response.data || 'Failed to save prefix.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Failed to save prefix. Please try again.', 'error');
            }
        });
    }
    
    // Migrate existing scripts to new format
    function migrateExistingScripts() {
        if (!confirm('This will migrate existing scripts to the new format. Continue?')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_migrate_scripts',
                nonce: educare_script_vars.nonces.migrate_scripts || 'nonce_placeholder'
            },
            success: function(response) {
                if (response.success) {
                    showScriptStatus('Scripts migrated successfully. Reloading script list...', 'success');
                    setTimeout(function() {
                        loadScripts();
                    }, 1000);
                } else {
                    showScriptStatus(response.data || 'Failed to migrate scripts.', 'error');
                }
            },
            error: function() {
                showScriptStatus('Failed to migrate scripts. Please try again.', 'error');
            }
        });
    }
    
    // Display selected files for bulk upload
    function displaySelectedFiles() {
        const fileInput = $('#bulk_script_files')[0];
        const files = fileInput.files;
        
        if (files.length === 0) {
            $('#bulk_file_list').remove();
            return;
        }
        
        let fileListHtml = '<div id="bulk_file_list"><h4>Selected Files (' + files.length + '):</h4>';
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            const fileSize = formatFileSize(file.size);
            fileListHtml += `
                <div class="file-item">
                    <span class="file-name">${file.name}</span>
                    <span class="file-size">${fileSize}</span>
                </div>
            `;
        }
        
        fileListHtml += '</div>';
        
        // Remove existing file list and add new one
        $('#bulk_file_list').remove();
        $('#bulk_script_files').after(fileListHtml);
    }
    
    // Clear bulk files selection
    function clearBulkFiles() {
        $('#bulk_script_files').val('');
        $('#bulk_file_list').remove();
        showBulkScriptStatus('File selection cleared.', 'info');
    }
    
    // Handle bulk script upload
    function handleBulkScriptUpload() {
        const $button = $('#bulk_upload_scripts');
        const $status = $('#bulk_script_upload_status');
        const $statusContent = $('#bulk_script_upload_status_content');
        const $progress = $('#bulk_upload_progress');
        
        // Validate form
        const classVal = $('#bulk_script_class').val();
        const yearVal = $('#bulk_script_year').val();
        const examVal = $('#bulk_script_exam').val();
        const fileInput = $('#bulk_script_files')[0];
        
        if (!classVal || !yearVal || !examVal || !fileInput.files.length) {
            showBulkScriptStatus('Please fill in all required fields and select files.', 'error');
            return;
        }
        
        // Validate files
        const files = Array.from(fileInput.files);
        const invalidFiles = files.filter(file => file.type !== 'application/pdf');
        
        if (invalidFiles.length > 0) {
            showBulkScriptStatus('Only PDF files are allowed. Invalid files: ' + invalidFiles.map(f => f.name).join(', '), 'error');
            return;
        }
        
        // Check file sizes
        const maxFileSize = 50 * 1024 * 1024; // 50MB per file
        const maxTotalSize = 200 * 1024 * 1024; // 200MB total
        const largeFiles = files.filter(file => file.size > maxFileSize);
        const totalSize = files.reduce((sum, file) => sum + file.size, 0);
        
        if (largeFiles.length > 0) {
            showBulkScriptStatus('Some files are too large. Maximum size per file is 50MB. Large files: ' + largeFiles.map(f => f.name + ' (' + Math.round(f.size / 1024 / 1024) + 'MB)').join(', '), 'error');
            return;
        }
        
        if (totalSize > maxTotalSize) {
            showBulkScriptStatus('Total upload size too large. Maximum total size is 200MB. Current total: ' + Math.round(totalSize / 1024 / 1024) + 'MB', 'error');
            return;
        }
        
        // Create FormData
        const formData = new FormData();
        formData.append('action', 'educare_bulk_upload_student_scripts');
        
        // Get nonce with fallback
        let nonce = 'nonce_placeholder';
        if (typeof educare_script_vars !== 'undefined' && educare_script_vars.nonces && educare_script_vars.nonces.bulk_upload_scripts) {
            nonce = educare_script_vars.nonces.bulk_upload_scripts;
        }
        
        formData.append('nonce', nonce);
        formData.append('class', classVal);
        formData.append('year', yearVal);
        formData.append('exam', examVal);
        formData.append('group', $('#bulk_script_group').val());
        formData.append('auto_rename', $('#bulk_auto_rename').is(':checked') ? '1' : '0');
        
        // Add all files
        files.forEach((file, index) => {
            formData.append('bulk_script_files[]', file);
        });
        
        // Disable button and show loading
        $button.prop('disabled', true).text('Uploading...');
        showBulkScriptStatus('Starting bulk upload of ' + files.length + ' files...', 'info');
        $progress.show();
        updateProgress(0, files.length);
        

        
        // Send AJAX request
        const ajaxUrl = (typeof educare_script_vars !== 'undefined' && educare_script_vars.ajaxurl) ? educare_script_vars.ajaxurl : '/wp-admin/admin-ajax.php';
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        const percentComplete = Math.round((evt.loaded / evt.total) * 100);
                        updateProgress(percentComplete, files.length);
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                    let message = `Bulk upload completed!<br>`;
                    message += `✅ Successfully uploaded: ${data.success_count} files<br>`;
                    if (data.error_count > 0) {
                        message += `❌ Failed: ${data.error_count} files<br>`;
                        if (data.error_messages && data.error_messages.length > 0) {
                            message += `<details><summary>Error Details</summary><ul>`;
                            data.error_messages.forEach(error => {
                                message += `<li>${error}</li>`;
                            });
                            message += `</ul></details>`;
                        }
                    }
                    showBulkScriptStatus(message, 'success');
                    
                    // Reset form if all successful
                    if (data.error_count === 0) {
                        $('#bulk_script_class, #bulk_script_year, #bulk_script_exam, #bulk_script_group').val('');
                        $('#bulk_script_files').val('');
                        $('#bulk_file_list').remove();
                    }
                    
                    // Set the filters to match the upload and reload scripts list
                    $('#manage_script_class').val(classVal);
                    $('#manage_script_year').val(yearVal);
                    $('#manage_script_exam').val(examVal);
                    $('#manage_script_group').val($('#bulk_script_group').val());
                    
                    // Show the scripts list section
                    $('#scripts_list').show();
                    
                    // Reload scripts list with matching filters
                    loadScripts();
                } else {
                    showBulkScriptStatus(response.data || 'Bulk upload failed.', 'error');
                }
            },
            error: function(xhr, status, error) {
                let errorMessage = 'Bulk upload failed. Please try again.';
                if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        errorMessage = errorResponse.data || errorMessage;
                    } catch (e) {
                        errorMessage += ' Error: ' + error + ' (Status: ' + xhr.status + ')';
                    }
                } else {
                    errorMessage += ' Error: ' + error + ' (Status: ' + xhr.status + ')';
                }
                showBulkScriptStatus(errorMessage, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text('Upload All Scripts');
                $progress.hide();
            }
        });
    }
    
    // Update progress bar
    function updateProgress(percent, totalFiles) {
        $('.progress-fill').css('width', percent + '%');
        $('.progress-text').text(`${percent}% Complete (${totalFiles} files)`);
    }
    
    // Show bulk script status message
    function showBulkScriptStatus(message, type) {
        const $status = $('#bulk_script_upload_status');
        const $statusContent = $('#bulk_script_upload_status_content');
        
        let cssClass = 'notice';
        if (type === 'success') cssClass += ' notice-success';
        else if (type === 'error') cssClass += ' notice-error';
        else if (type === 'info') cssClass += ' notice-info';
        
        $statusContent.html(`<div class="${cssClass}"><p>${message}</p></div>`);
        $status.show();
        
        // Auto-hide success messages after 10 seconds
        if (type === 'success') {
            setTimeout(function() {
                $status.hide();
            }, 10000);
        }
    }
    
    // Initialize when document is ready
    // Add a small delay to ensure DOM is fully loaded
    setTimeout(function() {
        initScriptManagement();
    }, 100);
});
