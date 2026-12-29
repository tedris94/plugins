<?php
/**
 * Class-wise bulk result editing for All Results (direct educare_results save).
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render class filter + student result forms (img2-style) on All Results.
 *
 * @param bool $front         Front dashboard context.
 * @param bool $existing_only When true (Edit tab), only rows already in educare_results are shown.
 * @return void
 */
function educare_add_results_classwise( $front = false, $existing_only = true ) {
	educare_bulk_results_persist_post_to_get();

	if ( isset( $_POST['crud'] ) || isset( $_POST['delete'] ) ) {
		echo educare_crud_data_new();
	}

	$filter = educare_bulk_results_get_filter();
	$show   = ! empty( $_GET['students_list'] ) && educare_bulk_results_filter_is_complete( $filter );

	if ( $show && isset( $_GET['students_list_nonce'] ) ) {
		educare_verify_nonce( 'students_list', 'students_list_nonce', true );
	}

	if ( $front ) {
		$url = '/' . educare_check_status( 'profiles_page' ) . '/?';
	} else {
		$url = admin_url( 'admin.php?' );
	}

	$page_url = $url;
	if ( ! empty( $_GET ) ) {
		foreach ( $_GET as $key => $value ) {
			if ( ! $value || in_array( $key, array( 'page-no', 'students_list_nonce' ), true ) ) {
				continue;
			}
			$page_url .= rawurlencode( $key ) . '=' . rawurlencode( sanitize_text_field( wp_unslash( $value ) ) ) . '&';
		}
	}

	$readonly = ! empty( $_GET['view_only'] );
	$mode_flag = $existing_only ? 'update-data' : 'add-data';
	?>
	<form method="get" id="filter_data" class="add_results educare-bulk-results-filter" data-bulk-mode="<?php echo esc_attr( $mode_flag ); ?>">
		<?php
		// Always keep Add/Edit tab in the URL (add-data may be empty string from AJAX tabs).
		echo '<input type="hidden" name="' . esc_attr( $mode_flag ) . '" value="1">';
		if ( isset( $_GET['view_only'] ) ) {
			echo '<input type="hidden" name="view_only" value="1">';
		}

		$skip_hidden = array( 'page-no', 'students_list_nonce', 'add-data', 'update-data', 'view_only', 'Class', 'Exam', 'Year', 'Group', 'School', 'selected_student_ids', 'students_list' );
		foreach ( $_GET as $key => $value ) {
			if ( in_array( $key, $skip_hidden, true ) ) {
				continue;
			}
			if ( $value === '' || $value === null ) {
				continue;
			}
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) . '">';
		}
		?>
		<div class="content">
			<?php
			if ( function_exists( 'wp_create_nonce' ) ) {
				echo '<input type="hidden" name="students_list_nonce" value="' . esc_attr( wp_create_nonce( 'students_list' ) ) . '">';
			}
			educare_bulk_results_render_filter_fields( $filter );
			?>
			<div class="button-container select">
				<button id="students_list" type="submit" name="students_list" value="1" class="educare_button">
					<i class="dashicons dashicons-groups"></i> <?php esc_html_e( 'Show Students List', 'educare' ); ?>
				</button>
				<?php if ( ! $existing_only ) : ?>
				<button id="preview-bulk-results" type="button" class="educare_button" style="margin: 0 0 0 12px;">
					<i class="dashicons dashicons-visibility"></i> <?php esc_html_e( 'Preview / Select Students', 'educare' ); ?>
				</button>
				<?php endif; ?>
			</div>
		</div>
	</form>
	<?php

	if ( ! $show ) {
		return;
	}

	$students = $existing_only
		? educare_bulk_results_get_existing_results( $filter )
		: educare_bulk_results_get_students( $filter );

	$selected_student_ids = educare_bulk_results_get_selected_student_ids();
	if ( ! empty( $selected_student_ids ) && ! empty( $students ) ) {
		$students = educare_bulk_results_filter_by_selected_ids( $students, $selected_student_ids, $existing_only );
	}

	// Add mode: create missing result rows so selected students join the existing result group.
	$created_count = 0;
	if ( ! $existing_only && ! $readonly && ! empty( $students ) ) {
		$created_count = educare_bulk_results_ensure_result_rows( $students, $filter );
	}

	if ( empty( $students ) ) {
		if ( $existing_only ) {
			echo educare_show_msg( __( 'No existing results found for the selected filters.', 'educare' ), false );
		} elseif ( ! empty( $selected_student_ids ) ) {
			echo educare_show_msg( __( 'No selected students matched the filters. Use Preview to choose students again.', 'educare' ), false );
		} else {
			echo educare_show_msg( __( 'No students found for the selected class and filters.', 'educare' ), false );
		}
		return;
	}

	if ( $created_count > 0 ) {
		echo educare_show_msg(
			sprintf(
				/* translators: %d: number of new result rows */
				__( '%d student(s) were added to this result group. Fill in marks below, then click Update All Results (or save each form).', 'educare' ),
				$created_count
			),
			true
		);
	}

	echo '<h5 class="center">' . esc_html( sprintf( __( 'Total %d %s found', 'educare' ), count( $students ), $existing_only ? __( 'results', 'educare' ) : __( 'students', 'educare' ) ) ) . '</h5>';
	if ( ! $readonly ) {
		echo '<div class="educare-update-all-bar">';
		echo '<button type="button" id="educare-update-all-results" class="educare_button">';
		echo '<i class="dashicons dashicons-update"></i> ' . esc_html__( 'Update All Results', 'educare' );
		echo '</button>';
		echo '<span class="educare-update-all-status" aria-live="polite"></span>';
		echo '</div>';
	}

	echo '<style>
	.educare-bulk-result-panel { margin: 20px 0; border: 1px solid #ccd0d4; border-radius: 6px; background: #fff; }
	.educare-bulk-result-panel summary.bulk-result-student-summary { cursor: pointer; padding: 14px 16px; background: #f6f7f7; font-size: 15px; }
	.educare-bulk-result-panel .bulk-result-meta { color: #646970; font-weight: normal; }
	.educare-bulk-result-panel .bulk-result-badge { margin-left: 8px; font-size: 11px; padding: 2px 8px; border-radius: 10px; background: #dbeafe; color: #1e40af; }
	.educare-bulk-result-panel .bulk-result-badge-new { background: #fef3c7; color: #92400e; }
	.educare-bulk-result-panel .educare-form-wrapper { padding: 0 16px 16px; }
	.educare-update-all-bar { text-align: center; margin: 16px 0 24px; padding: 16px; background: #f6f7f7; border-radius: 8px; }
	.educare-update-all-bar .educare_button { margin: 0 8px; }
	.educare-update-all-status { display: block; margin-top: 10px; color: #1d2327; font-weight: 600; }
	.educare-update-all-status.is-error { color: #b32d2e; }
	.educare-update-all-status.is-success { color: #007017; }
	</style>';

	foreach ( $students as $row ) {
		if ( $existing_only ) {
			educare_render_bulk_student_result_form(
				educare_bulk_results_student_stub_from_result( $row ),
				$filter,
				$readonly,
				$row
			);
		} else {
			educare_render_bulk_student_result_form( $row, $filter, $readonly );
		}
	}
}

/**
 * Keep class/exam/year filters in the URL after POST (single-student save from bulk view).
 *
 * @return void
 */
function educare_bulk_results_persist_post_to_get() {
	if ( empty( $_POST['bulk_results_stay'] ) ) {
		return;
	}

	$keys = array( 'Class', 'Exam', 'Year', 'Group', 'School', 'page', 'update-data', 'add-data', 'view_only', 'students_list_nonce', 'selected_student_ids' );
	foreach ( $keys as $key ) {
		if ( isset( $_POST[ 'bulk_filter_' . $key ] ) && $_POST[ 'bulk_filter_' . $key ] !== '' ) {
			$_GET[ $key ] = sanitize_text_field( wp_unslash( $_POST[ 'bulk_filter_' . $key ] ) );
		}
	}

	if ( ! empty( $_POST['selected_student_ids'] ) ) {
		$_GET['selected_student_ids'] = sanitize_text_field( wp_unslash( $_POST['selected_student_ids'] ) );
	}

	$_GET['students_list'] = '1';
	if ( function_exists( 'wp_create_nonce' ) ) {
		$_GET['students_list_nonce'] = wp_create_nonce( 'students_list' );
	}
}

/**
 * Selected student IDs from preview checkboxes (Add new result).
 *
 * @return int[]
 */
function educare_bulk_results_get_selected_student_ids() {
	$raw = '';
	if ( ! empty( $_GET['selected_student_ids'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_GET['selected_student_ids'] ) );
	} elseif ( ! empty( $_POST['selected_student_ids'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_POST['selected_student_ids'] ) );
	}

	if ( $raw === '' ) {
		return array();
	}

	return array_values(
		array_unique(
			array_filter(
				array_map( 'absint', array_map( 'trim', explode( ',', $raw ) ) )
			)
		)
	);
}

/**
 * Keep only rows matching the preview selection.
 *
 * @param array $rows          Student or result rows.
 * @param int[] $selected_ids  Selected educare_students IDs.
 * @param bool  $existing_only When true, rows are result rows (match via student lookup).
 * @return array
 */
function educare_bulk_results_filter_by_selected_ids( $rows, $selected_ids, $existing_only = false ) {
	if ( empty( $rows ) || empty( $selected_ids ) ) {
		return is_array( $rows ) ? $rows : array();
	}

	$allowed = array_fill_keys( array_map( 'intval', $selected_ids ), true );

	if ( ! $existing_only ) {
		return array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $allowed ) {
					return isset( $row->id ) && isset( $allowed[ (int) $row->id ] );
				}
			)
		);
	}

	// Existing results: resolve student id via Roll_No/Regi_No/Name when possible.
	return array_values(
		array_filter(
			$rows,
			function ( $row ) use ( $allowed ) {
				$stub = educare_bulk_results_student_stub_from_result( $row );
				if ( isset( $stub->id ) && isset( $allowed[ (int) $stub->id ] ) ) {
					return true;
				}
				return false;
			}
		)
	);
}

/**
 * @return array{class:string,exam:string,year:string,group:string,school:string}
 */
function educare_bulk_results_get_filter() {
	$filter = array(
		'Class'  => '',
		'Exam'   => '',
		'Year'   => '',
		'Group'  => '',
		'School' => '',
	);

	foreach ( array_keys( $filter ) as $key ) {
		if ( isset( $_GET[ $key ] ) && $_GET[ $key ] !== '' ) {
			$filter[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		} elseif ( isset( $_POST[ 'bulk_filter_' . $key ] ) && $_POST[ 'bulk_filter_' . $key ] !== '' ) {
			$filter[ $key ] = sanitize_text_field( wp_unslash( $_POST[ 'bulk_filter_' . $key ] ) );
		}
	}

	$user_school = get_user_meta( get_current_user_id(), 'School', true );
	if ( $user_school && empty( $filter['School'] ) ) {
		$filter['School'] = $user_school;
	}

	return $filter;
}

/**
 * @param array $filter Filter array.
 * @return bool
 */
function educare_bulk_results_filter_is_complete( $filter ) {
	return ! empty( $filter['Class'] ) && ! empty( $filter['Exam'] ) && ! empty( $filter['Year'] );
}

/**
 * Output Class / Exam / Year / Group filter controls.
 *
 * @param array $filter Current filter values.
 * @return void
 */
function educare_bulk_results_render_filter_fields( $filter ) {
	$requred       = educare_check_status( 'display' );
	$requred_title = educare_requred_data( $requred, true, true );
	$Class         = $filter['Class'];
	$Exam          = $filter['Exam'];
	$Year          = $filter['Year'];
	$Group         = $filter['Group'];
	?>
	<div class="select add-subject">
		<div class="select">
			<div>
				<p id="Class_label"><?php echo esc_html( sprintf( __( 'Select %s', 'educare' ), __( $requred_title['Class'], 'educare' ) ) ); ?>:</p>
				<select id="Class" name="Class" required>
					<option value=""><?php esc_html_e( 'Select', 'educare' ); ?></option>
					<?php educare_get_options( 'Class', $Class ); ?>
				</select>
			</div>
			<div>
				<p id="Exam_label"><?php echo esc_html( sprintf( __( 'Select %s', 'educare' ), __( $requred_title['Exam'], 'educare' ) ) ); ?>:</p>
				<select id="Exam" name="Exam" required>
					<option value=""><?php esc_html_e( 'Select', 'educare' ); ?></option>
					<?php educare_get_options( 'Exam', $Exam ); ?>
				</select>
			</div>
		</div>
	</div>
	<div class="select">
		<div>
			<p><?php echo esc_html( sprintf( __( 'Select %s', 'educare' ), __( $requred_title['Group'], 'educare' ) ) ); ?>:</p>
			<select id="Groups" name="Group">
				<option value=""><?php esc_html_e( 'All', 'educare' ); ?></option>
				<?php educare_get_options( 'Group', $Group ); ?>
			</select>
		</div>
		<div>
			<p><?php echo esc_html( sprintf( __( 'Select %s', 'educare' ), __( $requred_title['Year'], 'educare' ) ) ); ?>:</p>
			<select id="Year" name="Year" required>
				<option value=""><?php esc_html_e( 'Select', 'educare' ); ?></option>
				<?php educare_get_options( 'Year', $Year ); ?>
			</select>
		</div>
	</div>
	<?php
	$selected_school = $filter['School'];
	educare_show_school( $selected_school );
}

/**
 * Query students for the bulk results grid.
 *
 * @param array $filter Filter values.
 * @return array<int,object>
 */
function educare_bulk_results_get_students( $filter ) {
	global $wpdb;

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'students';
	$query = array(
		'Class'    => $filter['Class'],
		'Year'     => $filter['Year'],
		'order_by' => 'Roll_No',
		'order'    => 'ASC',
	);

	if ( ! empty( $filter['Group'] ) ) {
		$query['Group'] = $filter['Group'];
	}
	if ( ! empty( $filter['School'] ) ) {
		$query['School'] = $filter['School'];
	}

	$sql      = educare_dynamic_sql( $query, 'students' );
	$students = $wpdb->get_results( "SELECT * FROM {$table} {$sql}" );

	if ( ! $students ) {
		return array();
	}

	return array_values( $students );
}

/**
 * Query existing result rows for bulk edit (matches Class / Exam / Year / Group filters).
 *
 * @param array $filter Filter values.
 * @return array<int,object>
 */
function educare_bulk_results_get_existing_results( $filter ) {
	global $wpdb;

	if ( ! educare_bulk_results_filter_is_complete( $filter ) ) {
		return array();
	}

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	$query = array(
		'Class'    => $filter['Class'],
		'Exam'     => $filter['Exam'],
		'Year'     => $filter['Year'],
		'order_by' => 'Roll_No',
		'order'    => 'ASC',
	);

	if ( ! empty( $filter['Group'] ) ) {
		$query['Group'] = $filter['Group'];
	}
	if ( ! empty( $filter['School'] ) ) {
		$query['School'] = $filter['School'];
	}

	$sql     = educare_dynamic_sql( $query, 'results' );
	$results = $wpdb->get_results( "SELECT * FROM {$table} {$sql}" );

	if ( ! $results ) {
		return array();
	}

	return array_values( $results );
}

/**
 * Strip ORDER BY / LIMIT from a dynamic SQL fragment.
 *
 * @param string $sql SQL from educare_dynamic_sql().
 * @return string
 */
function educare_results_sql_where_only( $sql ) {
	$sql = preg_replace( '/\s+LIMIT\s+\d+\s*,\s*\d+\s*$/i', '', $sql );
	$sql = preg_replace( '/\s+ORDER BY\s+.+$/i', '', $sql );
	return trim( $sql );
}

/**
 * Fetch grouped result list rows (Class + Group + Exam + Year), like Mark Sheet list.
 *
 * @param array $filter_fields Filter array (order_by, order, filters — no offset/per-page).
 * @param int   $offset        Pagination offset.
 * @param int   $per_page      Page size.
 * @return array{total:int,rows:array}
 */
function educare_results_get_grouped_list( $filter_fields, $offset, $per_page ) {
	global $wpdb;

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	unset( $filter_fields['offset'], $filter_fields['per-page'] );

	$order_by = isset( $filter_fields['order_by'] ) ? sanitize_text_field( $filter_fields['order_by'] ) : 'id';
	$order    = isset( $filter_fields['order'] ) ? strtoupper( sanitize_text_field( $filter_fields['order'] ) ) : 'DESC';
	$allowed  = array( 'id', 'Class', 'Group', 'Exam', 'Year', 'Roll_No', 'Name', 'Regi_No' );
	if ( ! in_array( $order_by, $allowed, true ) ) {
		$order_by = 'id';
	}
	if ( 'ASC' !== $order && 'DESC' !== $order ) {
		$order = 'DESC';
	}

	$where_sql       = educare_results_sql_where_only( educare_dynamic_sql( $filter_fields, 'results' ) );
	$group_expr      = 'Class, `Group`, Exam, Year, School';
	$aggregate_order = ( 'id' === $order_by ) ? 'MAX(id)' : '`' . esc_sql( $order_by ) . '`';

	$count_sql = "SELECT COUNT(*) FROM (
		SELECT 1 FROM {$table} {$where_sql} GROUP BY {$group_expr}
	) grouped_rows";
	$total     = (int) $wpdb->get_var( $count_sql );

	$list_sql = "SELECT MIN(id) AS id, Class, `Group`, Exam, Year, School, COUNT(*) AS result_count
		FROM {$table} {$where_sql}
		GROUP BY {$group_expr}
		ORDER BY {$aggregate_order} {$order}
		LIMIT " . (int) $offset . ', ' . (int) $per_page;

	$rows = $wpdb->get_results( $list_sql );

	return array(
		'total' => $total,
		'rows'  => $rows ? $rows : array(),
	);
}

/**
 * Delete every results row in a grouped All Results bundle (Class + Group + Exam + Year + School).
 *
 * @param object|array $context Result row or array with Class, Group, Exam, Year, School.
 * @return int|false Number of rows deleted, or false on failure.
 */
function educare_delete_results_group( $context ) {
	global $wpdb;

	if ( is_object( $context ) ) {
		$context = get_object_vars( $context );
	}
	if ( ! is_array( $context ) ) {
		return false;
	}

	$Class = isset( $context['Class'] ) ? sanitize_text_field( (string) $context['Class'] ) : '';
	$Exam  = isset( $context['Exam'] ) ? sanitize_text_field( (string) $context['Exam'] ) : '';
	$Year  = isset( $context['Year'] ) ? sanitize_text_field( (string) $context['Year'] ) : '';
	if ( $Class === '' || $Exam === '' || $Year === '' ) {
		return false;
	}

	$Group  = isset( $context['Group'] ) ? sanitize_text_field( (string) $context['Group'] ) : '';
	$School = isset( $context['School'] ) ? sanitize_text_field( (string) $context['School'] ) : '';

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	$sql   = "DELETE FROM {$table} WHERE Class = %s AND Exam = %s AND Year = %s";
	$args  = array( $Class, $Exam, $Year );

	$sql   .= " AND (`Group` = %s OR (`Group` IS NULL AND %s = ''))";
	$args[] = $Group;
	$args[] = $Group;

	$sql   .= " AND (`School` = %s OR (`School` IS NULL AND %s = ''))";
	$args[] = $School;
	$args[] = $School;

	return $wpdb->query( $wpdb->prepare( $sql, $args ) );
}

/**
 * Insert empty/publish result rows for students who do not yet have one for this filter.
 *
 * @param array $students Student rows.
 * @param array $filter   Class / Exam / Year / Group / School.
 * @return int Number of rows inserted.
 */
function educare_bulk_results_ensure_result_rows( $students, $filter ) {
	if ( empty( $students ) || ! is_array( $students ) || ! educare_bulk_results_filter_is_complete( $filter ) ) {
		return 0;
	}

	$created = 0;
	foreach ( $students as $student ) {
		if ( ! is_object( $student ) ) {
			continue;
		}
		if ( educare_bulk_results_get_result_row( $student, $filter ) ) {
			continue;
		}
		if ( educare_bulk_results_insert_result_row( $student, $filter ) ) {
			$created++;
		}
	}

	return $created;
}

/**
 * Create one educare_results row from a student + exam filter (for adding to an existing group).
 *
 * @param object $student Student row.
 * @param array  $filter  Filter values.
 * @return object|false Inserted row, or false on failure.
 */
function educare_bulk_results_insert_result_row( $student, $filter ) {
	global $wpdb;

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';

	$subject = array();
	if ( ! empty( $student->Subject ) ) {
		$decoded = json_decode( (string) $student->Subject, true );
		if ( is_array( $decoded ) ) {
			$subject = $decoded;
		}
	}

	$details = '';
	if ( ! empty( $student->Details ) ) {
		$details = is_string( $student->Details ) ? $student->Details : wp_json_encode( $student->Details );
	}

	$others = '';
	if ( ! empty( $student->Others ) ) {
		$others = is_string( $student->Others ) ? $student->Others : wp_json_encode( $student->Others );
	}

	$group = ! empty( $filter['Group'] )
		? $filter['Group']
		: ( isset( $student->Group ) ? (string) $student->Group : '' );
	$school = ! empty( $filter['School'] )
		? $filter['School']
		: ( isset( $student->School ) ? (string) $student->School : '' );

	$data = array(
		'user_pin'   => '',
		'pin_status' => '',
		'Name'       => isset( $student->Name ) ? sanitize_text_field( (string) $student->Name ) : '',
		'Roll_No'    => isset( $student->Roll_No ) ? sanitize_text_field( (string) $student->Roll_No ) : '',
		'Regi_No'    => isset( $student->Regi_No ) ? sanitize_text_field( (string) $student->Regi_No ) : '',
		'Class'      => sanitize_text_field( $filter['Class'] ),
		'Exam'       => sanitize_text_field( $filter['Exam'] ),
		'Year'       => sanitize_text_field( $filter['Year'] ),
		'Group'      => sanitize_text_field( $group ),
		'Details'    => $details ? $details : '',
		'Subject'    => wp_json_encode( $subject ),
		'Result'     => '',
		'GPA'        => '',
		'School'     => sanitize_text_field( $school ),
		'Others'     => $others ? $others : '',
		'Status'     => 'publish',
	);

	$inserted = $wpdb->insert( $table, $data );
	if ( false === $inserted ) {
		return false;
	}

	return educare_bulk_results_get_result_row( $student, $filter );
}

/**
 * Fetch an existing results row for a student + exam context (includes Mark Sheet published rows).
 *
 * @param object $student  Student row.
 * @param array  $filter   Class / Exam / Year / Group.
 * @return object|null
 */
function educare_bulk_results_get_result_row( $student, $filter ) {
	global $wpdb;

	$table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
	$sql   = 'SELECT * FROM ' . $table . ' WHERE Roll_No=%s AND Regi_No=%s AND Class=%s AND Exam=%s AND Year=%s';
	$args  = array(
		$student->Roll_No,
		$student->Regi_No,
		$filter['Class'],
		$filter['Exam'],
		$filter['Year'],
	);

	if ( ! empty( $filter['Group'] ) ) {
		$sql   .= ' AND `Group`=%s';
		$args[] = $filter['Group'];
	}

	$sql .= ' ORDER BY id DESC LIMIT 1';

	return $wpdb->get_row( $wpdb->prepare( $sql, $args ) );
}

/**
 * Build $_POST payload for educare_get_forms from student + optional result row.
 *
 * @param object     $student Student row.
 * @param object|null $result Result row or null.
 * @param array      $filter Filter values.
 * @return array
 */
function educare_bulk_results_build_post( $student, $result, $filter ) {
	$post = array(
		'roles'   => 'results',
		'Class'   => $filter['Class'],
		'Exam'    => $filter['Exam'],
		'Year'    => $filter['Year'],
		'default' => array(
			'Name'    => isset( $student->Name ) ? $student->Name : '',
			'Roll_No' => isset( $student->Roll_No ) ? $student->Roll_No : '',
			'Regi_No' => isset( $student->Regi_No ) ? $student->Regi_No : '',
			'Class'   => $filter['Class'],
			'Exam'    => $filter['Exam'],
			'Year'    => $filter['Year'],
			'Group'   => ! empty( $filter['Group'] ) ? $filter['Group'] : ( isset( $student->Group ) ? $student->Group : '' ),
			'School'  => ! empty( $filter['School'] ) ? $filter['School'] : ( isset( $student->School ) ? $student->School : '' ),
			'Student_ID' => isset( $student->id ) ? (string) $student->id : '',
		),
	);

	if ( $result ) {
		foreach ( get_object_vars( $result ) as $key => $value ) {
			if ( 'Subject' === $key ) {
				$decoded = json_decode( (string) $value, true );
				$post['Subject'][0] = is_array( $decoded ) ? $decoded : array();
			} elseif ( 'Details' === $key ) {
				$decoded = json_decode( (string) $value, true );
				$post['Details'] = is_array( $decoded ) ? $decoded : array();
			} elseif ( 'Others' === $key ) {
				$decoded = json_decode( (string) $value, true );
				$post['Others'] = is_array( $decoded ) ? $decoded : array();
			} elseif ( 'id' === $key ) {
				$post['default']['id'] = (string) $value;
			} elseif ( 'user_pin' === $key && $value ) {
				$post['default']['user_pin'] = educare_decrypt_data( $value );
			} elseif ( ! in_array( $key, array( 'Subject', 'Details', 'Others' ), true ) ) {
				$post['default'][ $key ] = sanitize_text_field( (string) $value );
			}
		}
	} else {
		$sub = isset( $student->Subject ) ? json_decode( $student->Subject, true ) : array();
		if ( is_array( $sub ) ) {
			$post['Subject'][0] = $sub;
		}
		$details = isset( $student->Details ) ? json_decode( $student->Details, true ) : array();
		if ( is_array( $details ) ) {
			$post['Details'] = $details;
		}
		$others = isset( $student->Others ) ? json_decode( $student->Others, true ) : array();
		if ( is_array( $others ) ) {
			$post['Others'] = $others;
		}
	}

	if ( empty( $post['default']['Status'] ) ) {
		$post['default']['Status'] = 'publish';
	}

	return $post;
}

/**
 * Build a minimal student-like object from a results table row.
 *
 * @param object $result Result row.
 * @return object
 */
function educare_bulk_results_student_stub_from_result( $result ) {
	return (object) array(
		'id'      => isset( $result->Student_ID ) ? (int) $result->Student_ID : 0,
		'Name'    => isset( $result->Name ) ? $result->Name : '',
		'Roll_No' => isset( $result->Roll_No ) ? $result->Roll_No : '',
		'Regi_No' => isset( $result->Regi_No ) ? $result->Regi_No : '',
		'Group'   => isset( $result->Group ) ? $result->Group : '',
		'School'  => isset( $result->School ) ? $result->School : '',
		'Subject' => isset( $result->Subject ) ? $result->Subject : '',
		'Details' => isset( $result->Details ) ? $result->Details : '',
		'Others'  => isset( $result->Others ) ? $result->Others : '',
	);
}

/**
 * Render one student's full result form (same as single edit / img2).
 *
 * @param object      $student     Student row (or stub built from a result row).
 * @param array       $filter      Filter values.
 * @param bool        $readonly    View-only mode.
 * @param object|null $result_row  When set, use this result row directly (existing-only edit).
 * @return void
 */
function educare_render_bulk_student_result_form( $student, $filter, $readonly = false, $result_row = null ) {
	$result = $result_row ? $result_row : educare_bulk_results_get_result_row( $student, $filter );

	$student_for_post = $result_row ? educare_bulk_results_student_stub_from_result( $result_row ) : $student;

	$saved_post = $_POST;
	$simulated  = educare_bulk_results_build_post( $student_for_post, $result, $filter );

	$_POST = array_merge( $saved_post, $simulated );

	$row_id   = $result ? (int) $result->id : ( isset( $student->id ) ? (int) $student->id : 0 );
	$form_id  = 'crud-forms-student-' . $row_id;
	$panel_id = 'bulk-result-panel-' . $row_id;
	$display_name = $result ? $result->Name : $student->Name;
	$display_regi = $result ? $result->Regi_No : ( isset( $student->Regi_No ) ? $student->Regi_No : '' );

	echo '<div class="bulk-result-student-panel educare-bulk-result-panel" id="' . esc_attr( $panel_id ) . '">';
	echo '<details open>';
	echo '<summary class="bulk-result-student-summary"><strong>' . esc_html( $display_name ) . '</strong>';
	if ( ! empty( $display_regi ) ) {
		echo ' <span class="bulk-result-meta">(' . esc_html( $display_regi ) . ')</span>';
	}
	if ( $result ) {
		echo ' <span class="bulk-result-badge">' . esc_html__( 'Existing result', 'educare' ) . '</span>';
	} else {
		echo ' <span class="bulk-result-badge bulk-result-badge-new">' . esc_html__( 'New result', 'educare' ) . '</span>';
	}
	echo '</summary>';

	educare_get_forms(
		'results',
		array(
			'form_id'       => $form_id,
			'wrapper_id'    => 'educare-form-' . $row_id,
			'readonly'      => $readonly,
			'bulk_context'  => true,
			'bulk_filter'   => $filter,
		)
	);

	echo '</details></div>';

	$_POST = $saved_post;
}

/**
 * Handle students_list POST from the All Results list actions.
 *
 * @return void
 */
function educare_bulk_results_handle_list_post() {
	if ( empty( $_POST['students_list'] ) ) {
		return;
	}

	$keys = array( 'Class', 'Exam', 'Year', 'Group', 'School' );
	foreach ( $keys as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$_GET[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
		}
	}

	if ( ! empty( $_POST['selected_student_ids'] ) ) {
		$_GET['selected_student_ids'] = sanitize_text_field( wp_unslash( $_POST['selected_student_ids'] ) );
	}

	$_GET['students_list'] = '1';
	if ( function_exists( 'wp_create_nonce' ) ) {
		$_GET['students_list_nonce'] = wp_create_nonce( 'students_list' );
	}
	if ( ! empty( $_POST['view'] ) && empty( $_POST['edit'] ) && 'results' !== ( $_POST['roles'] ?? '' ) ) {
		$_GET['view_only'] = '1';
	}
}

/**
 * AJAX: preview students for Add New Result (checkbox selection).
 *
 * @return void
 */
function educare_preview_bulk_results() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( 'Permission denied' );
	}

	if ( ! current_user_can( 'access_educare_all_results' )
		&& ! current_user_can( 'edit_educare_results' )
		&& ! current_user_can( 'manage_educare_exams' )
		&& ! current_user_can( 'educare_examadmin' )
		&& ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Permission denied' );
	}

	if ( empty( $_POST['form_data'] ) ) {
		wp_send_json_error( 'No data' );
	}

	parse_str( wp_unslash( $_POST['form_data'] ), $data );

	$filter = array(
		'Class'  => isset( $data['Class'] ) ? sanitize_text_field( $data['Class'] ) : '',
		'Exam'   => isset( $data['Exam'] ) ? sanitize_text_field( $data['Exam'] ) : '',
		'Year'   => isset( $data['Year'] ) ? sanitize_text_field( $data['Year'] ) : '',
		'Group'  => isset( $data['Group'] ) ? sanitize_text_field( $data['Group'] ) : '',
		'School' => isset( $data['School'] ) ? sanitize_text_field( $data['School'] ) : '',
	);

	if ( ! educare_bulk_results_filter_is_complete( $filter ) ) {
		wp_send_json_error( __( 'Please select Class, Exam, and Year.', 'educare' ) );
	}

	$students = educare_bulk_results_get_students( $filter );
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

add_action( 'wp_ajax_educare_preview_bulk_results', 'educare_preview_bulk_results' );

/**
 * Normalize Educare admin page slugs (WordPress may use educare_all-results in the URL).
 *
 * @param string $slug Raw page slug from $_GET['page'].
 * @return string
 */
function educare_normalize_admin_page_slug( $slug ) {
	$slug = sanitize_text_field( (string) $slug );
	if ( preg_match( '/^educare_/', $slug ) ) {
		return preg_replace( '/^educare_/', 'educare-', $slug, 1 );
	}
	return $slug;
}

/**
 * Whether two Educare admin page slugs refer to the same screen.
 *
 * @param string $expected Canonical slug (e.g. educare-all-results).
 * @param string $actual   Slug from the request.
 * @return bool
 */
function educare_admin_page_slug_matches( $expected, $actual ) {
	$expected = sanitize_text_field( (string) $expected );
	$actual   = sanitize_text_field( (string) $actual );
	if ( $expected === $actual ) {
		return true;
	}
	return educare_normalize_admin_page_slug( $actual ) === $expected;
}

/**
 * Current Educare admin page slug for link building.
 *
 * @param string $fallback Default when page is not in the request.
 * @return string
 */
function educare_get_current_educare_admin_page( $fallback = 'educare-all-results' ) {
	if ( isset( $_GET['page'] ) && $_GET['page'] !== '' ) {
		return sanitize_text_field( wp_unslash( $_GET['page'] ) );
	}
	return $fallback;
}

/**
 * Build a properly encoded wp-admin URL for bulk result edit/view from the All Results list.
 *
 * @param object $row  Grouped list row (Class, Exam, Year, Group, School).
 * @param string $mode edit|add|view_admin
 * @return string
 */
function educare_get_results_bulk_admin_url( $row, $mode = 'edit' ) {
	$args = array(
		'page'                => educare_get_current_educare_admin_page(),
		'students_list'       => '1',
		'students_list_nonce' => wp_create_nonce( 'students_list' ),
		'Class'               => isset( $row->Class ) ? $row->Class : '',
		'Exam'                => isset( $row->Exam ) ? $row->Exam : '',
		'Year'                => isset( $row->Year ) ? $row->Year : '',
	);

	if ( ! empty( $row->Group ) ) {
		$args['Group'] = $row->Group;
	}
	if ( ! empty( $row->School ) ) {
		$args['School'] = $row->School;
	}

	if ( 'edit' === $mode ) {
		$args['update-data'] = '1';
	} elseif ( 'add' === $mode ) {
		$args['add-data'] = '1';
	} elseif ( 'view_admin' === $mode ) {
		$args['update-data'] = '1';
		$args['view_only']   = '1';
	}

	return add_query_arg( $args, admin_url( 'admin.php' ) );
}

/**
 * Build front-end URL for class-wide result card view.
 *
 * @param object $row Grouped list row (Class, Exam, Year, Group, School).
 * @return string
 */
function educare_get_class_results_view_url( $row ) {
	$slug = educare_check_status( 'results_page' );
	if ( empty( $slug ) ) {
		$slug = 'results';
	}

	$url  = home_url( '/' . ltrim( $slug, '/' ) . '/' );
	$args = array(
		'educare_class_view'       => '1',
		'Class'                    => isset( $row->Class ) ? $row->Class : '',
		'Exam'                     => isset( $row->Exam ) ? $row->Exam : '',
		'Year'                     => isset( $row->Year ) ? $row->Year : '',
		'educare_class_view_nonce' => wp_create_nonce( 'educare_class_results_view' ),
	);

	if ( ! empty( $row->Group ) ) {
		$args['Group'] = $row->Group;
	}
	if ( ! empty( $row->School ) ) {
		$args['School'] = $row->School;
	}

	return add_query_arg( $args, $url );
}

/**
 * Render all result cards for a class/exam/year group on the front-end results page.
 *
 * @return bool True when class view was handled.
 */
function educare_maybe_render_class_results_view() {
	if ( empty( $_REQUEST['educare_class_view'] ) ) {
		return false;
	}

	if ( ! is_user_logged_in() ) {
		echo educare_show_msg( __( 'Please log in to view class results.', 'educare' ), false );
		return true;
	}

	$nonce = isset( $_REQUEST['educare_class_view_nonce'] )
		? sanitize_text_field( wp_unslash( $_REQUEST['educare_class_view_nonce'] ) )
		: '';

	if ( ! wp_verify_nonce( $nonce, 'educare_class_results_view' ) ) {
		echo educare_show_msg( __( 'Invalid or expired request.', 'educare' ), false );
		return true;
	}

	if ( ! educare_can_access_comprehensive_filters()
		&& ! current_user_can( 'edit_educare_results' )
		&& ! current_user_can( 'view_educare_results' )
		&& ! current_user_can( 'access_educare_all_results' ) ) {
		echo educare_show_msg( __( 'Sorry, you are not allowed to access this request.', 'educare' ), false );
		return true;
	}

	$filter = array(
		'Class'  => isset( $_REQUEST['Class'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['Class'] ) ) : '',
		'Exam'   => isset( $_REQUEST['Exam'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['Exam'] ) ) : '',
		'Year'   => isset( $_REQUEST['Year'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['Year'] ) ) : '',
		'Group'  => isset( $_REQUEST['Group'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['Group'] ) ) : '',
		'School' => isset( $_REQUEST['School'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['School'] ) ) : '',
	);

	if ( ! educare_bulk_results_filter_is_complete( $filter ) ) {
		echo educare_show_msg( __( 'Class, exam, and year are required to view results.', 'educare' ), false );
		return true;
	}

	educare_render_class_result_cards_view( $filter );
	return true;
}

/**
 * Output result cards for every student in the filtered class group.
 *
 * @param array $filter Class / Exam / Year / Group / School.
 * @return void
 */
function educare_render_class_result_cards_view( $filter ) {
	$rows = educare_bulk_results_get_existing_results( $filter );

	if ( empty( $rows ) ) {
		echo educare_show_msg( __( 'No results found for the selected class and filters.', 'educare' ), false );
		return;
	}

	$active_template = educare_check_status( 'results_card_template' );
	if ( empty( $active_template ) || ! function_exists( $active_template ) ) {
		echo educare_show_msg(
			sprintf(
				/* translators: %s: template function name */
				__( 'Result card template (%s) is missing or invalid.', 'educare' ),
				esc_html( (string) $active_template )
			),
			false
		);
		return;
	}

	$group_label = ! empty( $filter['Group'] ) ? $filter['Group'] : __( 'All Groups', 'educare' );

	echo '<div class="educare-class-results-view">';
	echo '<div class="no_print educare-print-all-bar">';
	echo '<h2 class="educare-class-results-heading">' . esc_html(
		sprintf(
			/* translators: 1: class, 2: exam, 3: year, 4: group */
			__( '%1$s — %2$s (%3$s) — %4$s', 'educare' ),
			$filter['Class'],
			$filter['Exam'],
			$filter['Year'],
			$group_label
		)
	) . '</h2>';
	echo '<p class="educare-class-results-count">' . esc_html(
		sprintf(
			/* translators: %d: number of students */
			_n( '%d student result', '%d student results', count( $rows ), 'educare' ),
			count( $rows )
		)
	) . '</p>';

	if ( ! educare_is_principal() ) {
		echo '<button type="button" class="print_button" onclick="window.print()"><i class="fa fa-print"></i> ' . esc_html__( 'Print All', 'educare' ) . '</button>';
	}

	echo '<button type="button" class="undo-button" onclick="window.history.back()"><i class="fa fa-undo"></i> ' . esc_html__( 'Back', 'educare' ) . '</button>';
	echo '</div>';

	$GLOBALS['educare_bulk_result_cards_context'] = true;

	foreach ( $rows as $row ) {
		$card_id = 'educare-result-card-' . (int) $row->id;
		echo '<div class="educare-result-card-item" id="' . esc_attr( $card_id ) . '">';

		ob_start();
		call_user_func( $active_template, $row, false, false );
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( ! educare_is_principal() ) {
			echo '<div class="no_print educare-card-print-actions">';
			echo '<button type="button" class="print_button" onclick="educarePrintResultCard(\'' . esc_js( $card_id ) . '\')"><i class="fa fa-print"></i> ' . esc_html__( 'Print Report Card', 'educare' ) . '</button>';
			echo '</div>';
		}

		echo '</div>';
	}

	unset( $GLOBALS['educare_bulk_result_cards_context'] );

	educare_class_results_view_assets();
	echo '</div>';
}

/**
 * Styles and script for class-wide result card printing.
 *
 * @return void
 */
function educare_class_results_view_assets() {
	static $loaded = false;
	if ( $loaded ) {
		return;
	}
	$loaded = true;
	?>
	<style>
	.educare-class-results-view { max-width: 100%; margin: 0 auto; }
	.educare-print-all-bar { text-align: center; margin: 20px 0 30px; padding: 16px; background: #f6f7f7; border-radius: 8px; }
	.educare-class-results-heading { margin: 0 0 8px; font-size: 1.35rem; }
	.educare-class-results-count { margin: 0 0 16px; color: #646970; }
	.educare-print-all-bar .print_button,
	.educare-print-all-bar .undo-button,
	.educare-card-print-actions .print_button { margin: 0 6px; }
	.educare-result-card-item { margin-bottom: 48px; }
	.educare-card-print-actions { text-align: center; margin: 16px 0 8px; }
	@media print {
		.no_print { display: none !important; }
		.educare-result-card-item { page-break-after: always; break-after: page; }
		.educare-result-card-item:last-child { page-break-after: auto; break-after: auto; }
		body.educare-print-single .educare-result-card-item:not(.educare-print-target) { display: none !important; }
	}
	</style>
	<script>
	function educarePrintResultCard(cardId) {
		document.body.classList.add('educare-print-single');
		document.querySelectorAll('.educare-result-card-item').forEach(function(el) {
			el.classList.toggle('educare-print-target', el.id === cardId);
		});
		window.print();
		document.body.classList.remove('educare-print-single');
		document.querySelectorAll('.educare-print-target').forEach(function(el) {
			el.classList.remove('educare-print-target');
		});
	}
	</script>
	<?php
}
