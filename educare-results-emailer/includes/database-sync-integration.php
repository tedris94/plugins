<?php
/**
 * Database Sync Integration for Educare Results Emailer
 * Adds database sync functionality to the existing admin interface
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Educare_Database_Sync_Integration {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_sync_submenu'));
        add_action('wp_ajax_educare_sync_others_column', array($this, 'handle_sync_ajax'));
    }
    
    /**
     * Add sync submenu to the existing educare results emailer menu
     */
    public function add_sync_submenu() {
        add_submenu_page(
            'educare-results-emailer',
            'Database Sync',
            '🔄 Database Sync',
            'manage_options',
            'educare-database-sync',
            array($this, 'display_sync_page')
        );
    }
    
    /**
     * Display the sync page
     */
    public function display_sync_page() {
        include_once EDUCARE_RESULTS_EMAILER_PLUGIN_DIR . 'admin/partials/database-sync-interface.php';
    }
    
    /**
     * Handle AJAX requests for sync operations
     */
    public function handle_sync_ajax() {
        check_ajax_referer('educare_sync_others', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access denied');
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
            
            // Log the sync operation
            error_log('Educare Database Sync: Starting sync operation with mode: ' . $merge_mode);
            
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
                error_log('Educare Database Sync: Successfully updated ' . $updated . ' records');
                wp_send_json_success([
                    'message' => "Successfully updated $updated records",
                    'updated_count' => $updated
                ]);
            } else {
                error_log('Educare Database Sync: Update failed - ' . $wpdb->last_error);
                wp_send_json_error('Database update failed: ' . $wpdb->last_error);
            }
        }
    }
}

// Initialize the integration
new Educare_Database_Sync_Integration();
