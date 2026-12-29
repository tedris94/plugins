<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Notify.php';

class WLSM_Smart_Notify {
	
	// Rate limiting constants
	const MAX_EMAILS_PER_HOUR = 50;
	const MAX_EMAILS_PER_DAY = 500;
	const BATCH_SIZE = 10;
	const BATCH_DELAY = 30; // seconds between batches
	
	// Business hours (24-hour format)
	const BUSINESS_START_HOUR = 9;
	const BUSINESS_END_HOUR = 17;
	
	/**
	 * Smart notification controller for auto-generated invoices
	 */
	public static function smart_notify_auto_invoices($school_id, $session_id, $invoice_ids, $notification_type = 'auto_generate') {
		// Get notification preferences
		$preferences = self::get_notification_preferences($school_id);
		
		// Check if auto-notifications are enabled
		if (!$preferences['auto_notify_enabled']) {
			return array(
				'success' => false,
				'message' => 'Auto-notifications are disabled for this school'
			);
		}
		
		// Check rate limits
		if (!self::check_rate_limits($school_id)) {
			return array(
				'success' => false,
				'message' => 'Rate limit exceeded. Notifications queued for later sending.'
			);
		}
		
		// Check business hours
		if (!$preferences['send_outside_business_hours'] && !self::is_business_hours()) {
			// Queue for business hours
			self::queue_notifications($school_id, $session_id, $invoice_ids, $notification_type);
			return array(
				'success' => true,
				'message' => 'Notifications queued for business hours'
			);
		}
		
		// Process notifications in batches
		return self::process_notification_batches($school_id, $session_id, $invoice_ids, $notification_type, $preferences);
	}
	
	/**
	 * Get notification preferences for a school
	 */
	public static function get_notification_preferences($school_id) {
		global $wpdb;
		
		$defaults = array(
			'auto_notify_enabled' => false,
			'send_outside_business_hours' => false,
			'batch_processing' => true,
			'rate_limiting' => true,
			'email_frequency' => 'immediate', // immediate, daily, weekly
			'notification_types' => array('invoice_generated', 'invoice_due_date'),
			'max_emails_per_hour' => self::MAX_EMAILS_PER_HOUR,
			'max_emails_per_day' => self::MAX_EMAILS_PER_DAY,
			'business_hours_start' => self::BUSINESS_START_HOUR,
			'business_hours_end' => self::BUSINESS_END_HOUR
		);
		
		$settings = $wpdb->get_row($wpdb->prepare(
			'SELECT setting_value FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = "notification_preferences"',
			$school_id
		));
		
		if ($settings) {
			$preferences = unserialize($settings->setting_value);
			return wp_parse_args($preferences, $defaults);
		}
		
		return $defaults;
	}
	
	/**
	 * Save notification preferences for a school
	 */
	public static function save_notification_preferences($school_id, $preferences) {
		global $wpdb;
		
		$existing = $wpdb->get_row($wpdb->prepare(
			'SELECT ID FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = "notification_preferences"',
			$school_id
		));
		
		$data = array(
			'setting_key' => 'notification_preferences',
			'setting_value' => serialize($preferences),
			'school_id' => $school_id
		);
		
		if ($existing) {
			$wpdb->update(
				WLSM_SETTINGS,
				array('setting_value' => serialize($preferences)),
				array('ID' => $existing->ID)
			);
		} else {
			$wpdb->insert(WLSM_SETTINGS, $data);
		}
	}
	
	/**
	 * Check if current time is within business hours
	 */
	public static function is_business_hours() {
		$current_hour = (int) current_time('H');
		$current_day = (int) current_time('w'); // 0 = Sunday, 6 = Saturday
		
		// Skip weekends
		if ($current_day == 0 || $current_day == 6) {
			return false;
		}
		
		return $current_hour >= self::BUSINESS_START_HOUR && $current_hour < self::BUSINESS_END_HOUR;
	}
	
	/**
	 * Check rate limits
	 */
	public static function check_rate_limits($school_id) {
		$preferences = self::get_notification_preferences($school_id);
		
		if (!$preferences['rate_limiting']) {
			return true;
		}
		
		$hourly_count = self::get_notification_count($school_id, '1 HOUR');
		$daily_count = self::get_notification_count($school_id, '1 DAY');
		
		return $hourly_count < $preferences['max_emails_per_hour'] && 
			   $daily_count < $preferences['max_emails_per_day'];
	}
	
	/**
	 * Get notification count for time period
	 */
	public static function get_notification_count($school_id, $time_period) {
		global $wpdb;
		
		$count = $wpdb->get_var($wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_NOTIFICATION_QUEUE . ' 
			 WHERE school_id = %d AND sent_at > DATE_SUB(NOW(), INTERVAL %s)',
			$school_id,
			$time_period
		));
		
		return (int) $count;
	}
	
	/**
	 * Process notifications in batches
	 */
	public static function process_notification_batches($school_id, $session_id, $invoice_ids, $notification_type, $preferences) {
		if ( 'invoice_generated' === $notification_type ) {
			return array(
				'success' => true,
				'message' => esc_html__( 'Automatic invoice emails are disabled. Send outstanding fee reminders manually.', 'school-management' ),
				'stats'   => array(
					'total'      => count( $invoice_ids ),
					'batches'    => 0,
					'successful' => 0,
					'errors'     => 0,
				),
			);
		}

		$total_invoices = count($invoice_ids);
		$batches = array_chunk($invoice_ids, self::BATCH_SIZE);
		$batch_count = count($batches);
		$success_count = 0;
		$error_count = 0;
		
		foreach ($batches as $batch_index => $batch) {
			$delay = $batch_index * self::BATCH_DELAY;
			
			foreach ($batch as $invoice_id) {
				$data = array(
					'school_id' => $school_id,
					'session_id' => $session_id,
					'invoice_id' => $invoice_id,
					'notification_type' => $notification_type,
					'scheduled_for' => current_time('Y-m-d H:i:s', true) + $delay
				);
				
				// Schedule individual notifications
				wp_schedule_single_event(
					time() + $delay,
					'wlsm_notify_for_invoice_generated',
					$data
				);
				
				wp_schedule_single_event(
					time() + $delay,
					'wlsm_notify_for_invoice_generated_to_parent',
					$data
				);
				
				// Log to notification queue
				self::log_notification($school_id, $invoice_id, $notification_type);
				$success_count++;
			}
		}
		
		return array(
			'success' => true,
			'message' => sprintf(
				'Processed %d invoices in %d batches. %d successful, %d errors.',
				$total_invoices,
				$batch_count,
				$success_count,
				$error_count
			),
			'stats' => array(
				'total' => $total_invoices,
				'batches' => $batch_count,
				'successful' => $success_count,
				'errors' => $error_count
			)
		);
	}
	
	/**
	 * Queue notifications for later processing
	 */
	public static function queue_notifications($school_id, $session_id, $invoice_ids, $notification_type) {
		global $wpdb;
		
		// Create notification queue table if it doesn't exist
		self::create_notification_queue_table();
		
		$next_business_hour = self::get_next_business_hour();
		
		foreach ($invoice_ids as $invoice_id) {
			$wpdb->insert(
				WLSM_NOTIFICATION_QUEUE,
				array(
					'school_id' => $school_id,
					'session_id' => $session_id,
					'invoice_id' => $invoice_id,
					'notification_type' => $notification_type,
					'scheduled_for' => $next_business_hour,
					'status' => 'queued',
					'created_at' => current_time('Y-m-d H:i:s')
				)
			);
		}
		
		// Schedule queue processing
		wp_schedule_single_event(
			strtotime($next_business_hour),
			'wlsm_process_notification_queue',
			array('school_id' => $school_id)
		);
	}
	
	/**
	 * Get next business hour timestamp
	 */
	public static function get_next_business_hour() {
		$current_time = current_time('Y-m-d H:i:s');
		$current_day = (int) current_time('w');
		$current_hour = (int) current_time('H');
		
		// If it's weekend, go to Monday 9 AM
		if ($current_day == 0) { // Sunday
			return date('Y-m-d 09:00:00', strtotime('+1 day'));
		} elseif ($current_day == 6) { // Saturday
			return date('Y-m-d 09:00:00', strtotime('+2 days'));
		}
		
		// If before business hours, start at 9 AM today
		if ($current_hour < self::BUSINESS_START_HOUR) {
			return date('Y-m-d 09:00:00');
		}
		
		// If after business hours, start at 9 AM tomorrow
		if ($current_hour >= self::BUSINESS_END_HOUR) {
			return date('Y-m-d 09:00:00', strtotime('+1 day'));
		}
		
		// Within business hours, send immediately
		return $current_time;
	}
	
	/**
	 * Log notification to queue
	 */
	public static function log_notification($school_id, $invoice_id, $notification_type) {
		global $wpdb;
		
		self::create_notification_queue_table();
		
		$wpdb->insert(
			WLSM_NOTIFICATION_QUEUE,
			array(
				'school_id' => $school_id,
				'invoice_id' => $invoice_id,
				'notification_type' => $notification_type,
				'status' => 'sent',
				'sent_at' => current_time('Y-m-d H:i:s'),
				'created_at' => current_time('Y-m-d H:i:s')
			)
		);
	}
	
	/**
	 * Create notification queue table
	 */
	public static function create_notification_queue_table() {
		global $wpdb;
		
		$charset_collate = $wpdb->get_charset_collate();
		
		$sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wlsm_notification_queue (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			school_id bigint(20) NOT NULL,
			session_id bigint(20) DEFAULT NULL,
			invoice_id bigint(20) DEFAULT NULL,
			notification_type varchar(50) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'queued',
			scheduled_for datetime DEFAULT NULL,
			sent_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY school_id (school_id),
			KEY status (status),
			KEY scheduled_for (scheduled_for)
		) $charset_collate;";
		
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		dbDelta($sql);
	}
	
	/**
	 * Process queued notifications
	 */
	public static function process_queued_notifications($school_id) {
		global $wpdb;
		
		$queued_notifications = $wpdb->get_results($wpdb->prepare(
			'SELECT * FROM ' . WLSM_NOTIFICATION_QUEUE . ' 
			 WHERE school_id = %d AND status = "queued" AND scheduled_for <= NOW()
			 ORDER BY scheduled_for ASC
			 LIMIT %d',
			$school_id,
			self::BATCH_SIZE
		));
		
		foreach ($queued_notifications as $notification) {
			if ( 'invoice_generated' === $notification->notification_type ) {
				$wpdb->update(
					WLSM_NOTIFICATION_QUEUE,
					array( 'status' => 'skipped' ),
					array( 'id' => $notification->id )
				);
				continue;
			}

			$data = array(
				'school_id' => $notification->school_id,
				'session_id' => $notification->session_id,
				'invoice_id' => $notification->invoice_id
			);
			
			// Send notifications
			wp_schedule_single_event(
				time(),
				'wlsm_notify_for_invoice_generated',
				$data
			);
			
			wp_schedule_single_event(
				time(),
				'wlsm_notify_for_invoice_generated_to_parent',
				$data
			);
			
			// Update status
			$wpdb->update(
				WLSM_NOTIFICATION_QUEUE,
				array(
					'status' => 'sent',
					'sent_at' => current_time('Y-m-d H:i:s')
				),
				array('id' => $notification->id)
			);
		}
		
		return count($queued_notifications);
	}
	
	/**
	 * Get notification statistics
	 */
	public static function get_notification_stats($school_id, $days = 7) {
		global $wpdb;
		
		// Ensure table exists
		self::create_notification_queue_table();
		
		$stats = $wpdb->get_row($wpdb->prepare(
			'SELECT 
				COUNT(*) as total,
				SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent,
				SUM(CASE WHEN status = "queued" THEN 1 ELSE 0 END) as queued,
				SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed
			 FROM ' . WLSM_NOTIFICATION_QUEUE . ' 
			 WHERE school_id = %d AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)',
			$school_id,
			$days
		));
		
		return $stats;
	}
}
