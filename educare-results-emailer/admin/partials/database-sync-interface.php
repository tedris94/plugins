<?php
/**
 * Database Sync Interface for Educare Results Emailer
 * Provides admin interface for syncing Others column between tables
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check user permissions
if (!current_user_can('manage_options')) {
    wp_die('Access denied. You must be an administrator to access this page.');
}

// Handle AJAX requests
if (isset($_POST['action']) && $_POST['action'] === 'educare_sync_others_column') {
    check_admin_referer('educare_sync_others', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_die('Access denied');
    }
    
    $sync_type = sanitize_text_field($_POST['sync_type'] ?? 'preview');
    
    global $wpdb;
    $results_table = $wpdb->prefix . 'educare_results';
    $students_table = $wpdb->prefix . 'educare_students';
    
    if ($sync_type === 'preview') {
        // Preview mode - show what will be updated
        $preview_data = $wpdb->get_results("
            SELECT 
                r.id,
                r.Name,
                r.Regi_No,
                r.Class,
                r.Others as Current_Others,
                s.Others as Student_Others,
                CASE 
                    WHEN s.Others IS NULL THEN 'NO STUDENT DATA'
                    WHEN r.Others = s.Others THEN 'ALREADY SYNCED'
                    ELSE 'NEEDS UPDATE'
                END as Status
            FROM $results_table r
            LEFT JOIN $students_table s ON r.Regi_No = s.Regi_No AND r.Class = s.Class
            WHERE r.Status = 'publish'
            ORDER BY r.Class, r.Name
            LIMIT 50
        ");
        
        $counts = $wpdb->get_row("
            SELECT 
                COUNT(*) as Total_Records,
                SUM(CASE WHEN s.Others IS NULL THEN 1 ELSE 0 END) as No_Student_Data,
                SUM(CASE WHEN r.Others = s.Others THEN 1 ELSE 0 END) as Already_Synced,
                SUM(CASE WHEN r.Others != s.Others AND s.Others IS NOT NULL THEN 1 ELSE 0 END) as Needs_Update
            FROM $results_table r
            LEFT JOIN $students_table s ON r.Regi_No = s.Regi_No AND r.Class = s.Class
            WHERE r.Status = 'publish'
        ");
        
        wp_send_json_success([
            'preview_data' => $preview_data,
            'counts' => $counts,
            'message' => 'Preview data loaded successfully'
        ]);
        
    } elseif ($sync_type === 'execute') {
        // Execute the sync
        $merge_mode = sanitize_text_field($_POST['merge_mode'] ?? 'merge');
        
        if ($merge_mode === 'replace') {
            // Complete replace
            $updated = $wpdb->query("
                UPDATE $results_table r
                INNER JOIN $students_table s ON r.Regi_No = s.Regi_No AND r.Class = s.Class
                SET r.Others = s.Others
                WHERE r.Status = 'publish'
                AND s.Others IS NOT NULL 
                AND s.Others != ''
                AND s.Others != '{}'
            ");
        } else {
            // Merge mode (default)
            $updated = $wpdb->query("
                UPDATE $results_table r
                INNER JOIN $students_table s ON r.Regi_No = s.Regi_No AND r.Class = s.Class
                SET r.Others = CASE 
                    WHEN r.Others IS NULL OR r.Others = '' OR r.Others = '{}' THEN s.Others
                    WHEN s.Others IS NULL OR s.Others = '' OR s.Others = '{}' THEN r.Others
                    ELSE JSON_MERGE_PATCH(r.Others, s.Others)
                END
                WHERE r.Status = 'publish'
                AND s.Others IS NOT NULL 
                AND s.Others != ''
                AND s.Others != '{}'
            ");
        }
        
        if ($updated !== false) {
            wp_send_json_success([
                'message' => "Successfully updated $updated records",
                'updated_count' => $updated
            ]);
        } else {
            wp_send_json_error('Database update failed: ' . $wpdb->last_error);
        }
    }
}

?>

<div class="wrap">
    <h1>🔄 Database Sync: Others Column</h1>
    <p>Synchronize the 'Others' column from <code>wppg_educare_students</code> to <code>wppg_educare_results</code> based on matching Regi_No and Class.</p>
    
    <div class="card">
        <h2>📊 Sync Overview</h2>
        <p>This tool will update the 'Others' column in the results table with data from the students table, ensuring consistency across your database.</p>
        
        <div class="sync-controls">
            <h3>Sync Options</h3>
            <table class="form-table">
                <tr>
                    <th scope="row">Sync Mode</th>
                    <td>
                        <label>
                            <input type="radio" name="merge_mode" value="merge" checked />
                            <strong>Merge Mode</strong> - Preserve existing data, add/update from students table
                        </label><br>
                        <label>
                            <input type="radio" name="merge_mode" value="replace" />
                            <strong>Replace Mode</strong> - Completely replace with students table data
                        </label>
                    </td>
                </tr>
            </table>
            
            <div class="sync-actions">
                <button type="button" id="preview-sync" class="button button-secondary">
                    🔍 Preview Changes
                </button>
                <button type="button" id="execute-sync" class="button button-primary" disabled>
                    ⚡ Execute Sync
                </button>
            </div>
        </div>
    </div>
    
    <div id="sync-results" class="card" style="display: none;">
        <h2>📈 Sync Results</h2>
        <div id="sync-content"></div>
    </div>
    
    <div class="card">
        <h2>⚠️ Important Notes</h2>
        <ul>
            <li><strong>Backup First:</strong> Always backup your database before running any sync operations</li>
            <li><strong>Preview Mode:</strong> Use preview mode first to see what will be changed</li>
            <li><strong>Merge vs Replace:</strong> Merge mode preserves existing data, Replace mode overwrites completely</li>
            <li><strong>Matching Criteria:</strong> Records are matched by Regi_No and Class fields</li>
            <li><strong>Status Filter:</strong> Only processes records with Status = 'publish'</li>
        </ul>
    </div>
</div>

<style>
.sync-controls {
    background: #f9f9f9;
    padding: 20px;
    border-radius: 5px;
    margin: 20px 0;
}

.sync-actions {
    margin-top: 20px;
}

.sync-actions button {
    margin-right: 10px;
}

#sync-results {
    margin-top: 20px;
}

.sync-preview-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.sync-preview-table th,
.sync-preview-table td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
}

.sync-preview-table th {
    background-color: #f2f2f2;
}

.status-needs-update {
    color: #d63638;
    font-weight: bold;
}

.status-already-synced {
    color: #00a32a;
}

.status-no-data {
    color: #8c8f94;
}

.sync-summary {
    background: #e7f3ff;
    padding: 15px;
    border-radius: 5px;
    margin: 15px 0;
}

.sync-summary h4 {
    margin-top: 0;
    color: #0073aa;
}
</style>

<script>
jQuery(document).ready(function($) {
    let previewData = null;
    
    // Preview sync
    $('#preview-sync').click(function() {
        const $button = $(this);
        $button.prop('disabled', true).text('Loading Preview...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_sync_others_column',
                sync_type: 'preview',
                nonce: '<?php echo wp_create_nonce('educare_sync_others'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    previewData = response.data;
                    displayPreview(response.data);
                    $('#execute-sync').prop('disabled', false);
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('Error loading preview data');
            },
            complete: function() {
                $button.prop('disabled', false).text('🔍 Preview Changes');
            }
        });
    });
    
    // Execute sync
    $('#execute-sync').click(function() {
        if (!previewData) {
            alert('Please run preview first');
            return;
        }
        
        const mergeMode = $('input[name="merge_mode"]:checked').val();
        const needsUpdate = previewData.counts.Needs_Update;
        
        if (needsUpdate == 0) {
            alert('No records need updating');
            return;
        }
        
        if (!confirm(`Are you sure you want to update ${needsUpdate} records? This action cannot be undone.`)) {
            return;
        }
        
        const $button = $(this);
        $button.prop('disabled', true).text('Executing Sync...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'educare_sync_others_column',
                sync_type: 'execute',
                merge_mode: mergeMode,
                nonce: '<?php echo wp_create_nonce('educare_sync_others'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Sync completed successfully! ' + response.data.message);
                    $('#preview-sync').click(); // Refresh preview
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('Error executing sync');
            },
            complete: function() {
                $button.prop('disabled', false).text('⚡ Execute Sync');
            }
        });
    });
    
    function displayPreview(data) {
        let html = '<div class="sync-summary">';
        html += '<h4>📊 Summary</h4>';
        html += '<p><strong>Total Records:</strong> ' + data.counts.Total_Records + '</p>';
        html += '<p><strong>Already Synced:</strong> ' + data.counts.Already_Synced + '</p>';
        html += '<p><strong>Needs Update:</strong> ' + data.counts.Needs_Update + '</p>';
        html += '<p><strong>No Student Data:</strong> ' + data.counts.No_Student_Data + '</p>';
        html += '</div>';
        
        if (data.preview_data.length > 0) {
            html += '<h4>📋 Preview (First 50 Records)</h4>';
            html += '<table class="sync-preview-table">';
            html += '<thead><tr><th>ID</th><th>Name</th><th>Regi_No</th><th>Class</th><th>Status</th><th>Current Others</th><th>Student Others</th></tr></thead>';
            html += '<tbody>';
            
            data.preview_data.forEach(function(row) {
                const statusClass = row.Status === 'NEEDS UPDATE' ? 'status-needs-update' : 
                                  row.Status === 'ALREADY SYNCED' ? 'status-already-synced' : 'status-no-data';
                
                html += '<tr>';
                html += '<td>' + row.id + '</td>';
                html += '<td>' + row.Name + '</td>';
                html += '<td>' + row.Regi_No + '</td>';
                html += '<td>' + row.Class + '</td>';
                html += '<td class="' + statusClass + '">' + row.Status + '</td>';
                html += '<td>' + (row.Current_Others ? row.Current_Others.substring(0, 50) + '...' : 'Empty') + '</td>';
                html += '<td>' + (row.Student_Others ? row.Student_Others.substring(0, 50) + '...' : 'Empty') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
        }
        
        $('#sync-content').html(html);
        $('#sync-results').show();
    }
});
</script>
