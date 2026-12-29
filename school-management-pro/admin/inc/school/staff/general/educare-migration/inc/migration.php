<?php
defined('ABSPATH') || die();

class WLSM_Educare_Migration {
	
	/**
	 * Migrate educare students to school-management-pro (class-based)
	 *
	 * @param int[]|null $student_ids Optional Educare student IDs to migrate. When provided, only these are migrated.
	 */
	public static function migrate_students_by_class($school_id, $session_id, $class_name, $skip_existing = true, $offset = 0, $batch_size = 100, $student_ids = null) {
		global $wpdb;

		$results = array(
			'processed' => 0,
			'skipped' => 0,
			'errors' => 0,
			'log' => '',
			'has_more' => false,
			'current_class' => $class_name
		);

		if (!WLSM_Educare_Migration_Helper::is_educare_available()) {
			$results['log'] = "ERROR: Educare students table not found.\n";
			$results['errors'] = 1;
			return $results;
		}

		if (empty($class_name)) {
			$results['log'] = "ERROR: Class name is required.\n";
			$results['errors'] = 1;
			return $results;
		}

		$selected_ids = null;
		if ( is_array( $student_ids ) ) {
			$selected_ids = array_values( array_filter( array_map( 'absint', $student_ids ) ) );
			if ( empty( $selected_ids ) ) {
				$results['log'] = "ERROR: No students selected for migration.\n";
				$results['errors'] = 1;
				return $results;
			}
		}

		// Get students for this class (selected IDs or paginated batch)
		if ( null !== $selected_ids ) {
			$all_selected = WLSM_Educare_Migration_Helper::get_educare_students_by_ids( $selected_ids, $class_name );
			$students     = array_slice( $all_selected, $offset, $batch_size + 1 );
			$results['log'] .= "\n=== Processing Class: {$class_name} (Selected students, batch offset {$offset}) ===\n";
		} else {
			$students = WLSM_Educare_Migration_Helper::get_educare_students_by_class($class_name, $offset, $batch_size + 1);
			$results['log'] .= "\n=== Processing Class: {$class_name} (Batch starting at offset {$offset}) ===\n";
		}
		
		if (count($students) > $batch_size) {
			$results['has_more'] = true;
			$students = array_slice($students, 0, $batch_size);
		}

		foreach ($students as $educare_student) {
			try {
				// Parse Details JSON
				$details = WLSM_Educare_Migration_Helper::parse_details($educare_student->Details);
				
				// Get parent email from Details (as per requirement #8)
				$email = isset($details['Parent_Email']) ? sanitize_email($details['Parent_Email']) : '';
				if (empty($email)) {
					$email = sanitize_email($educare_student->user_email);
				}

				// Check if student already exists in the target session
				if ($skip_existing) {
					$user_id = !empty($educare_student->user_id) ? (int) $educare_student->user_id : null;
					if (WLSM_Educare_Migration_Helper::student_exists($school_id, $email, $user_id, $session_id)) {
						$reason = WLSM_Educare_Migration_Helper::get_existing_student_reason($school_id, $email, $user_id, $session_id);
						$results['log'] .= "SKIPPED: {$educare_student->Name} - {$reason}\n";
						$results['skipped']++;
						continue;
					}
				}

				// Find class by name
				$class = WLSM_Educare_Migration_Helper::find_class_by_name($school_id, $educare_student->Class);
				if (!$class) {
					$results['log'] .= "ERROR: {$educare_student->Name} - Class '{$educare_student->Class}' not found\n";
					$results['errors']++;
					continue;
				}

				// Find section by name (Group in educare = Section in WLSM)
				$section = WLSM_Educare_Migration_Helper::find_section_by_name($school_id, $class->ID, $educare_student->Group);
				if (!$section) {
					$results['log'] .= "ERROR: {$educare_student->Name} - Section '{$educare_student->Group}' not found in class '{$educare_student->Class}'\n";
					$results['errors']++;
					continue;
				}

				// Prepare student data
				$student_data = self::prepare_student_data($educare_student, $details, $section->ID, $session_id, $school_id);

				// Check if user_id was invalid and log a warning
				$user_warning = '';
				if (!empty($educare_student->user_id) && empty($student_data['user_id'])) {
					$user_warning = ' (Note: user_id ' . $educare_student->user_id . ' not found in WordPress, set to NULL)';
				}

				// Insert student record
				$success = $wpdb->insert(WLSM_STUDENT_RECORDS, $student_data);
				
				if ($success) {
					$results['log'] .= "SUCCESS: {$educare_student->Name} - Migrated successfully (ID: {$wpdb->insert_id}){$user_warning}\n";
					$results['processed']++;
				} else {
					$results['log'] .= "ERROR: {$educare_student->Name} - Database error: {$wpdb->last_error}\n";
					$results['errors']++;
				}

			} catch (Exception $e) {
				$results['log'] .= "ERROR: {$educare_student->Name} - Exception: {$e->getMessage()}\n";
				$results['errors']++;
			}
		}

		return $results;
	}

	/**
	 * Migrate educare students to school-management-pro (legacy batch-based - kept for compatibility)
	 */
	public static function migrate_students($school_id, $session_id, $skip_existing = true, $offset = 0, $batch_size = 10) {
		// Redirect to class-based migration
		return self::migrate_students_by_class($school_id, $session_id, '', $skip_existing, $offset, $batch_size);
	}

	/**
	 * Prepare student data for insertion
	 */
	public static function prepare_student_data($educare_student, $details, $section_id, $session_id, $school_id) {
		global $wpdb;

		// Get parent email from Details (requirement #8)
		$email = isset($details['Parent_Email']) ? sanitize_email($details['Parent_Email']) : '';
		if (empty($email)) {
			$email = sanitize_email($educare_student->user_email);
		}

		// Convert date of birth
		$dob = null;
		if (isset($details['Date_of_Birth'])) {
			$dob = WLSM_Educare_Migration_Helper::convert_date($details['Date_of_Birth']);
		}

		// Validate user_id - only use it if the user exists in WordPress AND is not already used
		$user_id = null;
		if (!empty($educare_student->user_id)) {
			$educare_user_id = (int) $educare_student->user_id;
			if (WLSM_Educare_Migration_Helper::user_exists($educare_user_id)) {
				// user_id is UNIQUE across student_records — skip if already assigned anywhere
				global $wpdb;
				$existing_user_student = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT ID FROM " . WLSM_STUDENT_RECORDS . " 
						WHERE user_id = %d
						LIMIT 1",
						$educare_user_id
					)
				);
				
				if (!$existing_user_student) {
					// User exists and is not assigned to another student, safe to use
					$user_id = $educare_user_id;
				}
				// If user_id is already assigned, set to null to avoid duplicate key error
			}
			// If user doesn't exist, user_id remains null (which is allowed by FK constraint)
		}

		// Prepare student record data
		$student_data = array(
			'name' => sanitize_text_field($educare_student->Name),
			'roll_number' => sanitize_text_field($educare_student->Roll_No),
			'enrollment_number' => sanitize_text_field($educare_student->Regi_No),
			'admission_number' => sanitize_text_field($educare_student->Regi_No), // Requirement #3: Regi_No maps to both
			'email' => $email,
			'section_id' => $section_id,
			'session_id' => $session_id,
			'user_id' => $user_id,
			'is_active' => ($educare_student->Status === 'active' || $educare_student->Status === '1') ? 1 : 0,
			'created_at' => current_time('Y-m-d H:i:s'),
			'updated_at' => current_time('Y-m-d H:i:s')
		);

		// Add optional fields from Details
		if (isset($details['Date_of_Birth']) && $dob) {
			$student_data['dob'] = $dob;
		}

		if (isset($details['Mobile_No'])) {
			$student_data['phone'] = sanitize_text_field($details['Mobile_No']);
		}

		if (isset($details['Fathers_Name'])) {
			$student_data['father_name'] = sanitize_text_field($details['Fathers_Name']);
		}

		if (isset($details['Mothers_Name'])) {
			$student_data['mother_name'] = sanitize_text_field($details['Mothers_Name']);
		}

		// Note: Photo handling from Others field can be added later if needed
		// The Others field contains: {"Photos":"https://..."}

		return $student_data;
	}

	/**
	 * Preview migration (first N students)
	 *
	 * @param bool $skip_existing When false, email/user_id matches stay selectable so siblings sharing a parent email can be force-migrated.
	 */
	public static function preview_migration($school_id, $session_id, $limit = 50, $class_name = '', $skip_existing = true) {
		if (!empty($class_name)) {
			$students = WLSM_Educare_Migration_Helper::get_educare_students_by_class($class_name, 0, $limit);
		} else {
			$students = WLSM_Educare_Migration_Helper::get_educare_students(0, $limit);
		}
		
		$preview = array();

		foreach ($students as $educare_student) {
			$details = WLSM_Educare_Migration_Helper::parse_details($educare_student->Details);
			$email = isset($details['Parent_Email']) ? $details['Parent_Email'] : $educare_student->user_email;

			$class = WLSM_Educare_Migration_Helper::find_class_by_name($school_id, $educare_student->Class);
			$section = null;
			if ($class) {
				$section = WLSM_Educare_Migration_Helper::find_section_by_name($school_id, $class->ID, $educare_student->Group);
			}

			$user_id          = ! empty($educare_student->user_id) ? (int) $educare_student->user_id : null;
			$existing_matches = WLSM_Educare_Migration_Helper::find_existing_students($school_id, $email, $user_id, 3, $session_id);
			$exists           = ! empty($existing_matches);
			$map_ok           = (bool) ( $class && $section );

			if ( $exists ) {
				$status = 'EXISTS';
				$status_detail = WLSM_Educare_Migration_Helper::format_existing_student_matches($existing_matches);
				// Soft match (email/user_id): allow selection when skip is off and class/section map.
				$selectable = ( ! $skip_existing && $map_ok );
			} elseif ( $map_ok ) {
				$status        = 'READY';
				$status_detail = 'Ready to migrate';
				$selectable    = true;
			} else {
				$status        = 'ERROR';
				$status_detail = $class ? 'Section not found' : 'Class not found';
				$selectable    = false;
			}

			$preview[] = array(
				'id'               => (int) $educare_student->id,
				'name'             => $educare_student->Name,
				'regi_no'          => $educare_student->Regi_No,
				'class'            => $educare_student->Class,
				'group'            => $educare_student->Group,
				'email'            => $email,
				'status'           => $status,
				'selectable'       => $selectable,
				'status_detail'    => $status_detail,
				'existing_matches' => $existing_matches,
				'force_allowed'    => ( $exists && $selectable ),
			);
		}

		return $preview;
	}
}

