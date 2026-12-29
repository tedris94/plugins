<?php
/**
 * Mark-sheet student roster helpers.
 *
 * Excludes students with disallowed Educare login from mark-sheet creation lists.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the mark-sheet UI is in edit mode (vs create/add).
 *
 * @return bool
 */
function educare_marksheet_is_edit_mode() {
	return isset( $_GET['update-data'] ) || isset( $_POST['update-data'] );
}

/**
 * Check if a student row is linked to a WP user with login disabled.
 *
 * @param object $student Row from educare_students.
 * @return bool
 */
function educare_student_login_is_disabled( $student ) {
	if ( ! is_object( $student ) ) {
		return false;
	}

	$user_id = 0;
	if ( ! empty( $student->user_id ) ) {
		$user_id = (int) $student->user_id;
	}

	if ( $user_id <= 0 && ! empty( $student->user_login ) ) {
		$user = get_user_by( 'login', $student->user_login );
		if ( $user ) {
			$user_id = (int) $user->ID;
		}
	}

	if ( $user_id <= 0 && ! empty( $student->user_email ) && is_email( $student->user_email ) ) {
		$user = get_user_by( 'email', $student->user_email );
		if ( $user ) {
			$user_id = (int) $user->ID;
		}
	}

	if ( $user_id <= 0 ) {
		return false;
	}

	return get_user_meta( $user_id, 'educare_login_disabled', true ) === '1';
}

/**
 * Remove students whose Educare login is disallowed from a mark-sheet student list.
 *
 * @param array $students Student rows from educare_students.
 * @return array
 */
function educare_exclude_login_disabled_from_marksheet_students( $students ) {
	if ( ! is_array( $students ) || empty( $students ) ) {
		return is_array( $students ) ? $students : array();
	}

	return array_values(
		array_filter(
			$students,
			function ( $student ) {
				return ! educare_student_login_is_disabled( $student );
			}
		)
	);
}

/**
 * Find the saved marks row for a Class/Exam/Year[/Group][/School] context.
 *
 * @param string $Class  Class name.
 * @param string $Exam   Exam name.
 * @param string $Year   Session/year.
 * @param string $Group  Optional group.
 * @param string $School Optional school.
 * @return object|null
 */
function educare_get_saved_marks_row_for_context( $Class, $Exam, $Year, $Group = '', $School = '' ) {
	global $wpdb;

	if ( ! $Class || ! $Exam || ! $Year ) {
		return null;
	}

	$educare_marks = $wpdb->prefix . 'educare_marks';
	$Group         = (string) $Group;
	$School        = (string) $School;

	$exact = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $educare_marks WHERE Class=%s AND Exam=%s AND Year=%s AND (`Group`=%s OR (`Group` IS NULL AND %s='')) AND (`School`=%s OR (`School` IS NULL AND %s='')) LIMIT 1",
			$Class,
			$Exam,
			$Year,
			$Group,
			$Group,
			$School,
			$School
		)
	);

	if ( $exact ) {
		return $exact;
	}

	if ( $Group === '' && $School === '' ) {
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM $educare_marks WHERE Class=%s AND Exam=%s AND Year=%s LIMIT 1",
				$Class,
				$Exam,
				$Year
			)
		);
	}

	return null;
}

/**
 * Get student-id keys saved on a marksheet row.
 *
 * @param object|null $marks_row Marks row from educare_marks.
 * @return int[]
 */
function educare_get_marksheet_student_ids( $marks_row ) {
	if ( ! $marks_row || empty( $marks_row->Marks ) ) {
		return array();
	}

	$marks_data = json_decode( $marks_row->Marks, true );
	if ( ! is_array( $marks_data ) ) {
		return array();
	}

	return array_values( array_filter( array_map( 'intval', array_keys( $marks_data ) ) ) );
}

/**
 * Filter mark-sheet student rows for create vs edit mode.
 *
 * @param array       $opset_data Student rows from educare_students.
 * @param object|null $marks_row  Saved marks row.
 * @return array
 */
function educare_filter_opset_data_for_marksheet( $opset_data, $marks_row ) {
	$opset_data = is_array( $opset_data ) ? $opset_data : array();

	if ( educare_marksheet_is_edit_mode() ) {
		// Explicit preview selection already narrowed the list — keep that subset
		// so unchecked students can be removed on the next Save.
		if ( ! empty( $_GET['selected_student_ids'] ) || ! empty( $_POST['selected_student_ids'] ) ) {
			return $opset_data;
		}

		$saved_ids = educare_get_marksheet_student_ids( $marks_row );
		if ( empty( $opset_data ) || empty( $saved_ids ) ) {
			return $opset_data;
		}

		return array_values(
			array_filter(
				$opset_data,
				function ( $student ) use ( $saved_ids ) {
					return isset( $student->id ) && in_array( (int) $student->id, $saved_ids, true );
				}
			)
		);
	}

	return educare_exclude_login_disabled_from_marksheet_students( $opset_data );
}

/**
 * Query students for the current mark-sheet class filters.
 *
 * @param array  $search_arr Filter fields (Class, Year, Group, School, search, ...).
 * @param string $roles      Educare table role suffix (default students).
 * @return array
 */
function educare_query_marksheet_class_students( $search_arr, $roles = 'students' ) {
	global $wpdb;

	$educare_students = $wpdb->prefix . EDUCARE_PREFIX . $roles;
	$query_arr        = $search_arr;

	if ( empty( $query_arr['Group'] ) ) {
		unset( $query_arr['Group'] );
	}

	unset( $query_arr['Subject'], $query_arr['Exam'], $query_arr['offset'], $query_arr['per-page'] );

	$sql  = educare_dynamic_sql( $query_arr, $roles );
	$rows = $wpdb->get_results( "SELECT * FROM $educare_students $sql" );

	if ( ! $rows && isset( $search_arr['School'] ) ) {
		unset( $query_arr['School'] );
		$sql  = educare_dynamic_sql( $query_arr, $roles );
		$rows = $wpdb->get_results( "SELECT * FROM $educare_students $sql" );
	}

	if ( ! $rows ) {
		return array();
	}

	return educare_exclude_login_disabled_from_marksheet_students( $rows );
}

/**
 * On mark-sheet create, merge the full class roster (excluding disallowed login).
 *
 * @param array  $opset_data Current student rows.
 * @param array  $search_arr Class/Year/Group filters used for the mark sheet.
 * @param string $roles      Educare table role suffix.
 * @return array
 */
function educare_ensure_marksheet_class_roster_on_create( $opset_data, $search_arr, $roles = 'students' ) {
	if ( educare_marksheet_is_edit_mode() ) {
		return is_array( $opset_data ) ? $opset_data : array();
	}

	$all_students = educare_query_marksheet_class_students( $search_arr, $roles );
	if ( empty( $all_students ) ) {
		return educare_exclude_login_disabled_from_marksheet_students( $opset_data );
	}

	$by_id = array();
	foreach ( educare_exclude_login_disabled_from_marksheet_students( (array) $opset_data ) as $student ) {
		if ( isset( $student->id ) ) {
			$by_id[ (int) $student->id ] = $student;
		}
	}

	foreach ( $all_students as $student ) {
		if ( ! isset( $student->id ) ) {
			continue;
		}
		$by_id[ (int) $student->id ] = $student;
	}

	return array_values( $by_id );
}

/**
 * AJAX: preview students for mark-sheet creation.
 */
function educare_preview_marksheet() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( 'Permission denied' );
	}

	if ( ! current_user_can( 'access_educare_mark_sheet' ) && ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Permission denied' );
	}

	if ( empty( $_POST['form_data'] ) ) {
		wp_send_json_error( 'No data' );
	}

	parse_str( wp_unslash( $_POST['form_data'] ), $data );

	$Class  = isset( $data['Class'] ) ? sanitize_text_field( $data['Class'] ) : '';
	$Year   = isset( $data['Year'] ) ? sanitize_text_field( $data['Year'] ) : '';
	$Group  = isset( $data['Group'] ) ? sanitize_text_field( $data['Group'] ) : '';
	$School = isset( $data['School'] ) ? sanitize_text_field( $data['School'] ) : '';

	$search_arr = array(
		'Class' => $Class,
		'Year'  => $Year,
	);
	if ( $Group !== '' && strtolower( $Group ) !== 'all group' ) {
		$search_arr['Group'] = $Group;
	}
	if ( $School !== '' ) {
		$search_arr['School'] = $School;
	}

	$students = educare_query_marksheet_class_students( $search_arr );
	$list     = array();

	foreach ( $students as $student ) {
		$list[] = array(
			'id'      => isset( $student->id ) ? (int) $student->id : 0,
			'name'    => isset( $student->Name ) ? (string) $student->Name : '',
			'roll_no' => isset( $student->Roll_No ) ? (string) $student->Roll_No : '',
			'regi_no' => isset( $student->Regi_No ) ? (string) $student->Regi_No : '',
			'Class'   => isset( $student->Class ) ? (string) $student->Class : '',
			'Group'   => isset( $student->Group ) ? (string) $student->Group : '',
		);
	}

	wp_send_json_success(
		array(
			'students' => $list,
			'total'    => count( $list ),
		)
	);
}

add_action( 'wp_ajax_educare_preview_marksheet', 'educare_preview_marksheet' );
