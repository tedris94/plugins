<?php
/**
 * Keep Educare results and School Management student emails aligned
 * with the Educare student record.
 *
 * Contact email is Parent_Email when it is valid. When Parent_Email is empty,
 * the student login email is used only if it is the address already stored as
 * the contact, or the contact is being added from a blank record.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize an email for storage and comparison.
 *
 * @param mixed $email Raw email.
 * @return string Valid email or empty string.
 */
function educare_email_sync_normalize( $email ) {
	if ( ! is_string( $email ) && ! is_numeric( $email ) ) {
		return '';
	}

	$email = sanitize_email( trim( (string) $email ) );
	return ( $email && is_email( $email ) ) ? $email : '';
}

/**
 * Read Parent_Email and common aliases from a Details blob.
 *
 * @param mixed $details JSON string, array, or object.
 * @return string
 */
function educare_email_sync_parent_from_details( $details ) {
	if ( is_string( $details ) ) {
		$details = json_decode( $details, true );
	}
	if ( is_object( $details ) ) {
		$details = (array) $details;
	}
	if ( ! is_array( $details ) ) {
		return '';
	}

	$keys = array( 'Parent_Email', 'parent_email', 'ParentEmail', 'Guardian_Email', 'Email', 'email' );
	foreach ( $keys as $key ) {
		if ( empty( $details[ $key ] ) ) {
			continue;
		}
		$email = educare_email_sync_normalize( $details[ $key ] );
		if ( $email !== '' ) {
			return $email;
		}
	}

	return '';
}

/**
 * Decode Details JSON into an array.
 *
 * @param mixed $details Raw Details value.
 * @return array|null Array on success, null when existing non-empty Details cannot be decoded.
 */
function educare_email_sync_decode_details( $details ) {
	if ( is_array( $details ) ) {
		return $details;
	}
	if ( is_object( $details ) ) {
		return (array) $details;
	}

	$details = is_string( $details ) ? trim( $details ) : '';
	if ( $details === '' ) {
		return array();
	}

	$decoded = json_decode( $details, true );
	return is_array( $decoded ) ? $decoded : null;
}

/**
 * Snapshot the email fields of one Educare student row.
 *
 * @param int $student_id Student row ID.
 * @return array|null
 */
function educare_email_sync_snapshot( $student_id ) {
	global $wpdb;

	$student_id = absint( $student_id );
	if ( $student_id <= 0 ) {
		return null;
	}

	$table = $wpdb->prefix . 'educare_students';
	$row   = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, Regi_No, user_id, user_email, Details, Others FROM {$table} WHERE id = %d LIMIT 1",
			$student_id
		)
	);

	if ( ! $row ) {
		return null;
	}

	return array(
		'id'           => (int) $row->id,
		'regi_no'      => (string) $row->Regi_No,
		'user_id'      => (int) $row->user_id,
		'user_email'   => educare_email_sync_normalize( $row->user_email ),
		'parent_email' => educare_email_sync_parent_from_details( $row->Details ),
		'details'      => $row->Details,
		'others'       => isset( $row->Others ) ? $row->Others : '',
	);
}

/**
 * Decide the contact email that should be copied outward.
 *
 * @param array      $current Current student snapshot.
 * @param array|null $before  Snapshot taken before the save. Null on insert.
 * @return string
 */
function educare_email_sync_contact_email( $current, $before = null ) {
	$parent = isset( $current['parent_email'] ) ? $current['parent_email'] : '';
	$login  = isset( $current['user_email'] ) ? $current['user_email'] : '';

	if ( $parent !== '' ) {
		// Login email changed and Parent Email was the same old login address.
		if (
			is_array( $before )
			&& $login !== ''
			&& strcasecmp( $parent, (string) $before['user_email'] ) === 0
			&& strcasecmp( $login, (string) $before['user_email'] ) !== 0
		) {
			return $login;
		}
		return $parent;
	}

	if ( $login === '' ) {
		return '';
	}

	// Login email is the contact only when there is no separate Parent Email.
	if ( $before === null ) {
		return $login;
	}

	$old_parent = isset( $before['parent_email'] ) ? $before['parent_email'] : '';
	$old_login  = isset( $before['user_email'] ) ? $before['user_email'] : '';

	if ( $old_parent === '' || strcasecmp( $old_parent, $old_login ) === 0 ) {
		return $login;
	}

	return '';
}

/**
 * Whether the saved student email fields changed in a way that should sync.
 *
 * @param array      $current Current snapshot.
 * @param array|null $before  Previous snapshot.
 * @return bool
 */
function educare_email_sync_should_run( $current, $before = null ) {
	if ( $before === null ) {
		return educare_email_sync_contact_email( $current, null ) !== '';
	}

	$parent_changed = strcasecmp( (string) $current['parent_email'], (string) $before['parent_email'] ) !== 0;
	$login_changed  = strcasecmp( (string) $current['user_email'], (string) $before['user_email'] ) !== 0;

	if ( $parent_changed && $current['parent_email'] !== '' ) {
		return true;
	}

	if ( ! $login_changed || $current['user_email'] === '' ) {
		return false;
	}

	// Login changed, and it is the contact address for this student.
	if ( $current['parent_email'] === '' ) {
		return true;
	}

	return strcasecmp( $current['parent_email'], $before['user_email'] ) === 0
		|| strcasecmp( $before['parent_email'], $before['user_email'] ) === 0;
}

/**
 * Write Parent_Email into a Details JSON blob.
 *
 * @param mixed  $details Existing Details.
 * @param string $email   Contact email.
 * @return string|null Encoded Details, or null when existing Details must be left untouched.
 */
function educare_email_sync_details_with_email( $details, $email ) {
	$decoded = educare_email_sync_decode_details( $details );
	if ( $decoded === null ) {
		return null;
	}

	$decoded['Parent_Email'] = $email;
	return wp_json_encode( $decoded );
}

/**
 * Keep Parent_Email aligned in both student JSON columns.
 *
 * The student form displays Others first, while results and School Management
 * read Details.
 *
 * @param int    $student_id Student row ID.
 * @param string $email      Contact email.
 * @return void
 */
function educare_email_sync_write_student_parent_email( $student_id, $email ) {
	global $wpdb;

	$student_id = absint( $student_id );
	$email      = educare_email_sync_normalize( $email );
	if ( $student_id <= 0 || $email === '' ) {
		return;
	}

	$table = $wpdb->prefix . 'educare_students';
	$row   = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT Details, Others FROM {$table} WHERE id = %d LIMIT 1",
			$student_id
		)
	);
	if ( ! $row ) {
		return;
	}

	$update = array();
	if ( strcasecmp( educare_email_sync_parent_from_details( $row->Details ), $email ) !== 0 ) {
		$encoded = educare_email_sync_details_with_email( $row->Details, $email );
		if ( $encoded !== null ) {
			$update['Details'] = $encoded;
		}
	}
	if ( strcasecmp( educare_email_sync_parent_from_details( $row->Others ), $email ) !== 0 ) {
		$encoded_others = educare_email_sync_details_with_email( $row->Others, $email );
		if ( $encoded_others !== null ) {
			$update['Others'] = $encoded_others;
		}
	}

	if ( ! empty( $update ) ) {
		$wpdb->update(
			$table,
			$update,
			array( 'id' => $student_id )
		);
	}
}

/**
 * Sync one Educare student email to results and School Management.
 *
 * @param int        $student_id Student row ID.
 * @param array|null $before     Snapshot from before the save.
 * @return void
 */
function educare_sync_student_emails( $student_id, $before = null ) {
	static $running = false;

	if ( $running ) {
		return;
	}

	$current = educare_email_sync_snapshot( $student_id );
	if ( ! $current ) {
		return;
	}

	if ( ! educare_email_sync_should_run( $current, $before ) ) {
		return;
	}

	$contact = educare_email_sync_contact_email( $current, $before );
	if ( $contact === '' ) {
		return;
	}

	$running = true;

	global $wpdb;
	$students_table = $wpdb->prefix . 'educare_students';
	$results_table  = $wpdb->prefix . 'educare_results';
	$original_parent = $current['parent_email'];

	// Keep Parent_Email aligned in Details and Others.
	educare_email_sync_write_student_parent_email( $current['id'], $contact );
	$current['parent_email'] = $contact;

	$regi_no = trim( $current['regi_no'] );
	if ( $regi_no !== '' ) {
		$old_contact = '';
		if ( is_array( $before ) ) {
			$old_contact = $before['parent_email'] !== '' ? $before['parent_email'] : $before['user_email'];
		}

		$siblings = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, Details, Others FROM {$students_table} WHERE Regi_No = %s AND id <> %d",
				$regi_no,
				$current['id']
			)
		);
		if ( is_array( $siblings ) ) {
			foreach ( $siblings as $sibling ) {
				$sibling_parent = educare_email_sync_parent_from_details( $sibling->Details );
				if ( $sibling_parent === '' ) {
					$sibling_parent = educare_email_sync_parent_from_details( $sibling->Others );
				}
				$can_update = ( $sibling_parent === '' )
					|| strcasecmp( $sibling_parent, $contact ) === 0
					|| ( $old_contact !== '' && strcasecmp( $sibling_parent, $old_contact ) === 0 );
				if ( ! $can_update ) {
					continue;
				}
				educare_email_sync_write_student_parent_email( (int) $sibling->id, $contact );
			}
		}

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, Details FROM {$results_table} WHERE Regi_No = %s",
				$regi_no
			)
		);
		if ( is_array( $results ) ) {
			foreach ( $results as $result ) {
				$result_parent = educare_email_sync_parent_from_details( $result->Details );
				if ( strcasecmp( $result_parent, $contact ) === 0 ) {
					continue;
				}
				$encoded = educare_email_sync_details_with_email( $result->Details, $contact );
				if ( $encoded === null ) {
					continue;
				}
				$wpdb->update(
					$results_table,
					array( 'Details' => $encoded ),
					array( 'id' => (int) $result->id ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}

		$sm_table  = $wpdb->prefix . 'wlsm_student_records';
		$sm_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $sm_table ) ) );
		if ( $sm_exists === $sm_table && strlen( $contact ) <= 60 ) {
			$login_only_insert = ( $before === null && $original_parent === '' );
			if ( $login_only_insert ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$sm_table} SET email = %s WHERE admission_number = %s AND (email IS NULL OR email = '')",
						$contact,
						$regi_no
					)
				);
			} else {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$sm_table} SET email = %s WHERE admission_number = %s AND (email IS NULL OR email <> %s)",
						$contact,
						$regi_no,
						$contact
					)
				);
			}
		}
	}

	$running = false;
}

/**
 * When a linked WordPress login email changes, copy it onto the Educare student
 * and run the same outward sync.
 *
 * @param int     $user_id       User ID.
 * @param WP_User $old_user_data Previous user object.
 * @return void
 */
function educare_email_sync_on_profile_update( $user_id, $old_user_data ) {
	$user_id = absint( $user_id );
	if ( $user_id <= 0 || ! $old_user_data instanceof WP_User ) {
		return;
	}

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}

	$new_email = educare_email_sync_normalize( $user->user_email );
	$old_email = educare_email_sync_normalize( $old_user_data->user_email );
	if ( $new_email === '' || strcasecmp( $new_email, $old_email ) === 0 ) {
		return;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'educare_students';
	$ids   = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE user_id = %d",
			$user_id
		)
	);
	if ( ! is_array( $ids ) || empty( $ids ) ) {
		return;
	}

	foreach ( $ids as $student_id ) {
		$before = educare_email_sync_snapshot( $student_id );
		if ( ! $before ) {
			continue;
		}
		if ( strcasecmp( $before['user_email'], $new_email ) !== 0 ) {
			$wpdb->update(
				$table,
				array( 'user_email' => $new_email ),
				array( 'id' => (int) $student_id ),
				array( '%s' ),
				array( '%d' )
			);
		}
		educare_sync_student_emails( (int) $student_id, $before );
	}
}
add_action( 'profile_update', 'educare_email_sync_on_profile_update', 20, 2 );
