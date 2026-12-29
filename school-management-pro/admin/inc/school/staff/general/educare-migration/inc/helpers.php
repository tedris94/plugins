<?php
defined('ABSPATH') || die();

class WLSM_Educare_Migration_Helper {
	
	/**
	 * Get educare students table name
	 */
	public static function get_educare_students_table() {
		global $wpdb;
		return $wpdb->prefix . 'educare_students';
	}

	/**
	 * Check if educare plugin is active and table exists
	 */
	public static function is_educare_available() {
		global $wpdb;
		$table = self::get_educare_students_table();
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") == $table;
		return $table_exists;
	}

	/**
	 * Get total count of educare students
	 */
	public static function get_educare_students_count() {
		global $wpdb;
		$table = self::get_educare_students_table();
		
		if (!self::is_educare_available()) {
			return 0;
		}

		return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
	}

	/**
	 * Get educare students with pagination
	 */
	public static function get_educare_students($offset = 0, $limit = 10) {
		global $wpdb;
		$table = self::get_educare_students_table();
		
		if (!self::is_educare_available()) {
			return array();
		}

		$query = $wpdb->prepare(
			"SELECT * FROM $table ORDER BY id ASC LIMIT %d OFFSET %d",
			$limit,
			$offset
		);

		return $wpdb->get_results($query);
	}

	/**
	 * Get all unique classes from educare students
	 */
	public static function get_educare_classes() {
		global $wpdb;
		$table = self::get_educare_students_table();
		
		if (!self::is_educare_available()) {
			return array();
		}

		$query = "SELECT DISTINCT Class FROM $table WHERE Class != '' ORDER BY Class ASC";
		$classes = $wpdb->get_col($query);
		
		return $classes;
	}

	/**
	 * Get educare students by class
	 */
	public static function get_educare_students_by_class($class_name, $offset = 0, $limit = 100) {
		global $wpdb;
		$table = self::get_educare_students_table();
		
		if (!self::is_educare_available()) {
			return array();
		}

		$query = $wpdb->prepare(
			"SELECT * FROM $table WHERE Class = %s ORDER BY id ASC LIMIT %d OFFSET %d",
			$class_name,
			$limit,
			$offset
		);

		return $wpdb->get_results($query);
	}

	/**
	 * Get educare students by IDs (optionally restricted to a class).
	 *
	 * @param int[]  $student_ids Educare student IDs.
	 * @param string $class_name  Optional class filter.
	 * @return array
	 */
	public static function get_educare_students_by_ids( $student_ids, $class_name = '' ) {
		global $wpdb;
		$table = self::get_educare_students_table();

		if ( ! self::is_educare_available() ) {
			return array();
		}

		$ids = array_values( array_filter( array_map( 'absint', (array) $student_ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = "SELECT * FROM $table WHERE id IN ($placeholders)";
		$params       = $ids;

		if ( ! empty( $class_name ) ) {
			$sql     .= ' AND Class = %s';
			$params[] = $class_name;
		}

		$sql   .= ' ORDER BY id ASC';
		$query = $wpdb->prepare( $sql, ...$params );

		return $wpdb->get_results( $query );
	}

	/**
	 * Get count of educare students by class
	 */
	public static function get_educare_students_count_by_class($class_name) {
		global $wpdb;
		$table = self::get_educare_students_table();
		
		if (!self::is_educare_available()) {
			return 0;
		}

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $table WHERE Class = %s",
				$class_name
			)
		);

		return (int) $count;
	}

	/**
	 * Parse Details JSON field
	 */
	public static function parse_details($details_json) {
		if (empty($details_json)) {
			return array();
		}

		$details = json_decode($details_json, true);
		if (json_last_error() !== JSON_ERROR_NONE) {
			// Try to decode if it's serialized
			$details = maybe_unserialize($details_json);
			if (!is_array($details)) {
				return array();
			}
		}

		return $details;
	}

	/**
	 * Parse Others JSON field
	 */
	public static function parse_others($others_json) {
		if (empty($others_json)) {
			return array();
		}

		$others = json_decode($others_json, true);
		if (json_last_error() !== JSON_ERROR_NONE) {
			$others = maybe_unserialize($others_json);
			if (!is_array($others)) {
				return array();
			}
		}

		return $others;
	}

	/**
	 * Convert date from DD/MM/YYYY to Y-m-d format
	 */
	public static function convert_date($date_string) {
		if (empty($date_string)) {
			return null;
		}

		// Try DD/MM/YYYY format
		$date = DateTime::createFromFormat('d/m/Y', $date_string);
		if ($date) {
			return $date->format('Y-m-d');
		}

		// Try other formats
		$date = DateTime::createFromFormat('Y-m-d', $date_string);
		if ($date) {
			return $date->format('Y-m-d');
		}

		$date = strtotime($date_string);
		if ($date) {
			return date('Y-m-d', $date);
		}

		return null;
	}

	/**
	 * Find class by name
	 */
	public static function find_class_by_name($school_id, $class_name) {
		global $wpdb;
		
		$class = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT c.ID, c.label 
				FROM " . WLSM_CLASSES . " as c
				JOIN " . WLSM_CLASS_SCHOOL . " as cs ON cs.class_id = c.ID
				WHERE cs.school_id = %d AND c.label = %s
				LIMIT 1",
				$school_id,
				$class_name
			),
			OBJECT
		);

		return $class;
	}

	/**
	 * Find section by name and class
	 */
	public static function find_section_by_name($school_id, $class_id, $section_name) {
		global $wpdb;
		
		// First get class_school_id
		$class_school = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT cs.ID as class_school_id
				FROM " . WLSM_CLASS_SCHOOL . " as cs
				WHERE cs.school_id = %d AND cs.class_id = %d
				LIMIT 1",
				$school_id,
				$class_id
			),
			OBJECT
		);

		if (!$class_school) {
			return null;
		}

		$section = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT se.ID, se.label
				FROM " . WLSM_SECTIONS . " as se
				WHERE se.class_school_id = %d AND se.label = %s
				LIMIT 1",
				$class_school->class_school_id,
				$section_name
			),
			OBJECT
		);

		return $section;
	}

	/**
	 * Check if student already exists
	 */
	public static function student_exists($school_id, $email, $user_id = null, $session_id = null) {
		return ! empty(self::find_existing_students($school_id, $email, $user_id, 1, $session_id));
	}

	/**
	 * Find existing WLSM student records matched by email or user_id.
	 *
	 * @return array List of match arrays with record details.
	 */
	public static function find_existing_students($school_id, $email, $user_id = null, $limit = 3, $session_id = null) {
		global $wpdb;

		$conditions = array();
		$params     = array( absint( $school_id ) );

		if ( ! empty( $session_id ) ) {
			$conditions[] = 'sr.session_id = %d';
			$params[]     = absint( $session_id );
		}

		$match_conditions = array();
		if ( ! empty( $email ) ) {
			$match_conditions[] = 'sr.email = %s';
			$params[]           = $email;
		}

		if ( ! empty( $user_id ) ) {
			$match_conditions[] = 'sr.user_id = %d';
			$params[]           = (int) $user_id;
		}

		if ( empty( $match_conditions ) ) {
			return array();
		}

		$where_parts = array_merge( $conditions, array( '(' . implode( ' OR ', $match_conditions ) . ')' ) );
		$params[]    = absint( $limit );

		$query = 'SELECT sr.ID, sr.name, sr.email, sr.user_id, sr.admission_number, sr.enrollment_number,
				sr.is_active, sr.session_id, c.label AS class_label, se.label AS section_label, ss.label AS session_label
			FROM ' . WLSM_STUDENT_RECORDS . ' AS sr
			JOIN ' . WLSM_SESSIONS . ' AS ss ON ss.ID = sr.session_id
			JOIN ' . WLSM_SECTIONS . ' AS se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' AS cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' AS c ON c.ID = cs.class_id
			WHERE cs.school_id = %d AND ' . implode( ' AND ', $where_parts ) . '
			ORDER BY sr.ID DESC
			LIMIT %d';

		$rows = $wpdb->get_results( $wpdb->prepare( $query, $params ) );

		if ( empty( $rows ) ) {
			return array();
		}

		$matches = array();
		foreach ( $rows as $row ) {
			$reasons = array();
			if ( ! empty( $email ) && $row->email === $email ) {
				$reasons[] = 'Email match';
			}
			if ( ! empty( $user_id ) && (int) $row->user_id === (int) $user_id ) {
				$reasons[] = 'User ID match';
			}

			$admission = $row->admission_number ? $row->admission_number : $row->enrollment_number;

			$matches[] = array(
				'record_id'        => (int) $row->ID,
				'name'             => $row->name,
				'class'            => $row->class_label,
				'section'          => $row->section_label,
				'session'          => $row->session_label,
				'session_id'       => (int) $row->session_id,
				'admission_number' => $admission ? $admission : '',
				'is_active'        => (int) $row->is_active,
				'match_reason'     => implode( ', ', $reasons ),
			);
		}

		return $matches;
	}

	/**
	 * Format existing student matches for display in logs or preview.
	 */
	public static function format_existing_student_matches($matches) {
		if (empty($matches)) {
			return '';
		}

		$parts = array();
		foreach ($matches as $match) {
			$status = $match['is_active'] ? 'Active' : 'Inactive';
			$parts[] = sprintf(
				'%s | Class: %s | Section: %s | Session: %s | Admission: %s | %s (%s)',
				$match['name'],
				$match['class'] ? $match['class'] : '—',
				$match['section'] ? $match['section'] : '—',
				$match['session'] ? $match['session'] : '—',
				$match['admission_number'] ? $match['admission_number'] : '—',
				$status,
				$match['match_reason']
			);
		}

		return implode(' || ', $parts);
	}

	/**
	 * Get existing student reason (short summary for migration log).
	 */
	public static function get_existing_student_reason($school_id, $email, $user_id = null, $session_id = null) {
		$matches = self::find_existing_students($school_id, $email, $user_id, 1, $session_id);

		if (empty($matches)) {
			return null;
		}

		$match = $matches[0];
		return 'Already exists — ' . self::format_existing_student_matches(array($match));
	}

	/**
	 * Check if WordPress user exists
	 */
	public static function user_exists($user_id) {
		if (empty($user_id)) {
			return false;
		}

		global $wpdb;
		$user = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM " . WLSM_USERS . " WHERE ID = %d LIMIT 1",
				$user_id
			)
		);

		return $user ? true : false;
	}
}

