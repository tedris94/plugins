<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Smart_Notify.php';

class WLSM_Staff_Notification_Manager {
	
	public static function get_notification_stats() {
		$current_user = WLSM_M_Role::can('manage_settings');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$days = isset($_GET['days']) ? (int) $_GET['days'] : 7;

		$stats = WLSM_Smart_Notify::get_notification_stats($school_id, $days);
		$preferences = WLSM_Smart_Notify::get_notification_preferences($school_id);

		wp_send_json_success(array(
			'stats' => $stats,
			'preferences' => $preferences,
			'days' => $days
		));
	}

	public static function clear_notification_queue() {
		$current_user = WLSM_M_Role::can('manage_settings');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		global $wpdb;
		
		$deleted = $wpdb->delete(
			WLSM_NOTIFICATION_QUEUE,
			array('school_id' => $school_id, 'status' => 'queued')
		);

		if ($deleted !== false) {
			wp_send_json_success(array(
				'message' => sprintf(
					esc_html__('Cleared %d queued notifications.', 'school-management'),
					$deleted
				)
			));
		} else {
			wp_send_json_error(esc_html__('Failed to clear notification queue.', 'school-management'));
		}
	}

	public static function send_test_notification() {
		$current_user = WLSM_M_Role::can('manage_settings');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['school']['session_id'];

		if (!wp_verify_nonce($_POST['test_notification_nonce'], 'test_notification')) {
			wp_send_json_error(esc_html__('Invalid nonce.', 'school-management'));
		}

		$test_email = sanitize_email($_POST['test_email']);
		if (!is_email($test_email)) {
			wp_send_json_error(esc_html__('Please provide a valid email address.', 'school-management'));
		}

		// Create a test invoice for notification
		global $wpdb;
		
		$test_invoice_data = array(
			'description' => 'Test notification invoice',
			'label' => 'Test Invoice',
			'amount' => 100.00,
			'invoice_amount_total' => 100.00,
			'date_issued' => current_time('Y-m-d H:i:s'),
			'due_date' => date('Y-m-d', strtotime('+30 days')),
			'invoice_number' => 'TEST-' . time(),
			'student_record_id' => 0, // Test invoice
			'added_by' => null,
			'created_at' => current_time('Y-m-d H:i:s')
		);

		$success = $wpdb->insert(WLSM_INVOICES, $test_invoice_data);
		
		if ($success) {
			$invoice_id = $wpdb->insert_id;
			
			// Send test notification
			$data = array(
				'school_id' => $school_id,
				'session_id' => $session_id,
				'invoice_id' => $invoice_id
			);

			// Clean up test invoice after 1 hour
			wp_schedule_single_event(time() + 3600, 'wlsm_cleanup_test_invoice', array($invoice_id));

			wp_send_json_success(array(
				'message' => esc_html__( 'Automatic invoice emails are disabled. Use Consolidated Fee Reminder or the Send action on Fee Invoices.', 'school-management' ),
			));
		} else {
			wp_send_json_error(esc_html__('Failed to create test invoice.', 'school-management'));
		}
	}

	public static function cleanup_test_invoice($invoice_id) {
		global $wpdb;
		$wpdb->delete(WLSM_INVOICES, array('ID' => $invoice_id));
	}
}
