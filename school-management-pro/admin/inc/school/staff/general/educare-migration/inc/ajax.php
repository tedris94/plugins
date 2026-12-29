<?php
defined('ABSPATH') || die();

// Load helpers first
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Config.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/educare-migration/inc/helpers.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/educare-migration/inc/migration.php';

class WLSM_Educare_Migration_Ajax {
	
	/**
	 * Get classes from educare
	 */
	public static function get_classes() {
		if (!wp_verify_nonce($_POST['nonce'], 'educare-migration')) {
			wp_send_json_error(array('message' => 'Invalid nonce'));
		}

		$school_id = isset($_POST['school_id']) ? absint($_POST['school_id']) : 0;
		
		if (!$school_id) {
			wp_send_json_error(array('message' => 'School ID is required'));
		}

		$classes = WLSM_Educare_Migration_Helper::get_educare_classes();
		$classes_data = array();

		foreach ($classes as $class_name) {
			$count = WLSM_Educare_Migration_Helper::get_educare_students_count_by_class($class_name);
			$classes_data[] = array(
				'name' => $class_name,
				'count' => $count
			);
		}

		wp_send_json_success(array('classes' => $classes_data));
	}

	/**
	 * Get total count of educare students
	 */
	public static function get_count() {
		if (!wp_verify_nonce($_POST['nonce'], 'educare-migration')) {
			wp_send_json_error(array('message' => 'Invalid nonce'));
		}

		$school_id = isset($_POST['school_id']) ? absint($_POST['school_id']) : 0;
		$class_name = isset($_POST['class_name']) ? sanitize_text_field($_POST['class_name']) : '';
		
		if (!$school_id) {
			wp_send_json_error(array('message' => 'School ID is required'));
		}

		if (!empty($class_name)) {
			$total = WLSM_Educare_Migration_Helper::get_educare_students_count_by_class($class_name);
		} else {
			$total = WLSM_Educare_Migration_Helper::get_educare_students_count();
		}

		wp_send_json_success(array('total' => $total));
	}

	/**
	 * Migrate students by class
	 */
	public static function migrate_students() {
		if (!wp_verify_nonce($_POST['nonce'], 'educare-migration')) {
			wp_send_json_error(array('message' => 'Invalid nonce'));
		}

		$school_id = isset($_POST['school_id']) ? absint($_POST['school_id']) : 0;
		$session_id = isset($_POST['session_id']) ? absint($_POST['session_id']) : 0;
		$skip_existing = ! isset( $_POST['skip_existing'] ) || (string) $_POST['skip_existing'] === '1';
		$class_name = isset($_POST['class_name']) ? sanitize_text_field($_POST['class_name']) : '';
		$offset = isset($_POST['offset']) ? absint($_POST['offset']) : 0;
		$batch_size = isset($_POST['batch_size']) ? absint($_POST['batch_size']) : 100;
		$student_ids = null;

		if ( isset( $_POST['student_ids'] ) ) {
			$raw_ids = $_POST['student_ids'];
			if ( is_string( $raw_ids ) ) {
				$decoded = json_decode( wp_unslash( $raw_ids ), true );
				$raw_ids = is_array( $decoded ) ? $decoded : explode( ',', $raw_ids );
			}
			$student_ids = array_values( array_filter( array_map( 'absint', (array) $raw_ids ) ) );
		}

		if (!$session_id) {
			$current_session = WLSM_Config::current_session();
			$session_id = ! empty( $current_session['ID'] ) ? absint( $current_session['ID'] ) : 0;
		}

		if (!$school_id) {
			wp_send_json_error(array('message' => 'School ID is required'));
		}

		if (!$session_id) {
			wp_send_json_error(array('message' => 'Active session is required'));
		}

		if (empty($class_name)) {
			wp_send_json_error(array('message' => 'Class name is required'));
		}

		if ( is_array( $student_ids ) && empty( $student_ids ) ) {
			wp_send_json_error(array('message' => 'Please select at least one ready student to migrate'));
		}

		if ($batch_size < 1 || $batch_size > 100) {
			$batch_size = 100;
		}

		try {
			$results = WLSM_Educare_Migration::migrate_students_by_class($school_id, $session_id, $class_name, $skip_existing, $offset, $batch_size, $student_ids);
			wp_send_json_success($results);
		} catch (Exception $e) {
			wp_send_json_error(array('message' => 'Migration error: ' . $e->getMessage()));
		}
	}

	/**
	 * Preview migration
	 */
	public static function preview_migration() {
		if (!wp_verify_nonce($_POST['nonce'], 'educare-migration')) {
			wp_send_json_error(array('message' => 'Invalid nonce'));
		}

		$school_id = isset($_POST['school_id']) ? absint($_POST['school_id']) : 0;
		$session_id = isset($_POST['session_id']) ? absint($_POST['session_id']) : 0;
		$limit = isset($_POST['limit']) ? absint($_POST['limit']) : 500;
		$class_name = isset($_POST['class_name']) ? sanitize_text_field($_POST['class_name']) : '';
		$skip_existing = ! isset( $_POST['skip_existing'] ) || (string) $_POST['skip_existing'] === '1';

		if (!$session_id) {
			$current_session = WLSM_Config::current_session();
			$session_id = ! empty( $current_session['ID'] ) ? absint( $current_session['ID'] ) : 0;
		}

		if (!$school_id) {
			wp_send_json_error(array('message' => 'School ID is required'));
		}

		if (!$session_id) {
			wp_send_json_error(array('message' => 'Active session is required'));
		}

		if ($limit < 1 || $limit > 2000) {
			$limit = 500;
		}

		try {
			$preview = WLSM_Educare_Migration::preview_migration($school_id, $session_id, $limit, $class_name, $skip_existing);
			$ready_count = 0;
			foreach ( $preview as $row ) {
				if ( ! empty( $row['selectable'] ) ) {
					$ready_count++;
				}
			}
			wp_send_json_success(array(
				'students'    => $preview,
				'ready_count' => $ready_count,
				'total'       => count( $preview ),
			));
		} catch (Exception $e) {
			wp_send_json_error(array('message' => 'Preview error: ' . $e->getMessage()));
		}
	}
}

