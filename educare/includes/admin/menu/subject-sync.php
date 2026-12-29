<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'educare' ) );
}

global $wpdb;

$notice = '';
$error  = '';

$current_school = get_user_meta( get_current_user_id(), 'School', true );

$filter_class = isset( $_POST['filter_class'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_class'] ) ) : ( isset( $_GET['filter_class'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_class'] ) ) : '' );
$filter_group = isset( $_POST['filter_group'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_group'] ) ) : ( isset( $_GET['filter_group'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_group'] ) ) : '' );
$filter_exam  = isset( $_POST['filter_exam'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_exam'] ) ) : ( isset( $_GET['filter_exam'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_exam'] ) ) : '' );
$filter_year  = isset( $_POST['filter_year'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_year'] ) ) : ( isset( $_GET['filter_year'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_year'] ) ) : '' );
$ignore_school = ! empty( $_POST['ignore_school'] ) || ! empty( $_GET['ignore_school'] );
$sync_mode     = isset( $_POST['sync_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_mode'] ) ) : 'add';
if ( ! in_array( $sync_mode, array( 'add', 'remove', 'both' ), true ) ) {
	$sync_mode = 'add';
}

$settings_values = function ( $key ) {
	$values = array();
	if ( function_exists( 'educare_check_settings' ) ) {
		$raw = educare_check_settings( $key );
		if ( is_object( $raw ) ) {
			$values = array_keys( (array) $raw );
		} elseif ( is_array( $raw ) ) {
			$values = array_keys( $raw );
		}
	}
	return array_values( array_unique( array_filter( array_map( 'strval', $values ) ) ) );
};

$db_distinct = function ( $table, $column ) use ( $wpdb ) {
	$col_sql = ( 'Group' === $column ) ? '`Group`' : $column;
	$rows    = $wpdb->get_col(
		"SELECT DISTINCT {$col_sql} FROM {$table} WHERE {$col_sql} IS NOT NULL AND {$col_sql} <> '' ORDER BY {$col_sql} ASC"
	);
	if ( ! is_array( $rows ) ) {
		return array();
	}
	return array_values( array_unique( array_filter( array_map( 'strval', $rows ) ) ) );
};

$merge_options = function ( $a, $b ) {
	return array_values( array_unique( array_merge( $a, $b ) ) );
};

$students_table = $wpdb->prefix . 'educare_students';
$results_table  = $wpdb->prefix . 'educare_results';
$marks_table    = $wpdb->prefix . 'educare_marks';

$class_options = $merge_options( $settings_values( 'Class' ), $db_distinct( $students_table, 'Class' ) );
$group_options = $merge_options( $settings_values( 'Group' ), $db_distinct( $students_table, 'Group' ) );
$exam_options  = $merge_options( $settings_values( 'Exam' ), $db_distinct( $results_table, 'Exam' ) );
$year_options  = $merge_options( $settings_values( 'Year' ), $db_distinct( $results_table, 'Year' ) );

$management_subjects = array();
if ( $filter_class !== '' && function_exists( 'educare_get_management_subjects_for_class' ) ) {
	$management_subjects = educare_get_management_subjects_for_class( $filter_class, $filter_group );
}

$selected_subjects = array();
if ( isset( $_POST['sync_subjects'] ) && is_array( $_POST['sync_subjects'] ) ) {
	$selected_subjects = array_map(
		'sanitize_text_field',
		array_map( 'wp_unslash', $_POST['sync_subjects'] )
	);
}

$sync_students = ! empty( $_POST['sync_students'] );
$sync_results  = ! empty( $_POST['sync_results'] );
$sync_marks    = ! empty( $_POST['sync_marks'] );
$sync_all      = ! empty( $_POST['sync_all'] );

if ( isset( $_POST['educare_subject_sync_action'] ) ) {
	check_admin_referer( 'educare_subject_sync' );

	if ( $sync_all ) {
		$sync_students = true;
		$sync_results  = true;
		$sync_marks    = true;
	}

	$targets = array();
	if ( $sync_students ) {
		$targets[] = 'students';
	}
	if ( $sync_results ) {
		$targets[] = 'results';
	}
	if ( $sync_marks ) {
		$targets[] = 'marks';
	}

	$dry_run = ( 'preview' === $_POST['educare_subject_sync_action'] );

	$school_scope = ( ! $ignore_school && ! empty( $current_school ) ) ? $current_school : '';

	$stats = educare_subject_sync_run(
		array(
			'class'         => $filter_class,
			'group'         => $filter_group,
			'exam'          => $filter_exam,
			'year'          => $filter_year,
			'school'        => $school_scope,
			'ignore_school' => $ignore_school,
			'mode'          => $sync_mode,
			'targets'       => $targets,
			'only_subjects' => $selected_subjects,
			'dry_run'       => $dry_run,
		)
	);

	if ( ! empty( $stats['errors'] ) ) {
		$error = implode( ' ', $stats['errors'] );
	} else {
		$action_label = $dry_run ? __( 'Preview', 'educare' ) : __( 'Sync', 'educare' );
		$parts        = array();
		if ( in_array( 'students', $targets, true ) ) {
			$parts[] = sprintf(
				__( 'Students: %1$s %2$d / %3$d', 'educare' ),
				$action_label,
				(int) $stats['students_updated'],
				(int) $stats['students_checked']
			);
		}
		if ( in_array( 'results', $targets, true ) ) {
			$parts[] = sprintf(
				__( 'Results: %1$s %2$d / %3$d', 'educare' ),
				$action_label,
				(int) $stats['results_updated'],
				(int) $stats['results_checked']
			);
		}
		if ( in_array( 'marks', $targets, true ) ) {
			$parts[] = sprintf(
				__( 'Marks: %1$s %2$d / %3$d', 'educare' ),
				$action_label,
				(int) $stats['marks_updated'],
				(int) $stats['marks_checked']
			);
		}
		if ( ! empty( $parts ) ) {
			$parts[] = sprintf( __( 'Subject keys added: %d', 'educare' ), (int) $stats['subjects_added'] );
			$parts[] = sprintf( __( 'Subject keys removed: %d', 'educare' ), (int) $stats['subjects_removed'] );
		}
		if ( ! empty( $stats['encoding_repaired'] ) ) {
			$parts[] = sprintf( __( 'Encoding repaired: %d', 'educare' ), (int) $stats['encoding_repaired'] );
		}
		$notice = implode( ' | ', $parts );
		if ( $dry_run ) {
			$notice .= ' ' . __( '(no database changes made)', 'educare' );
		}
	}
}

$scope_counts = array(
	'students' => 0,
	'results'  => 0,
	'marks'    => 0,
);
if ( $filter_class !== '' && function_exists( 'educare_subject_sync_scope_counts' ) ) {
	$scope_school = ( ! $ignore_school && ! empty( $current_school ) ) ? $current_school : '';
	$scope_counts = educare_subject_sync_scope_counts(
		array(
			'class'         => $filter_class,
			'group'         => $filter_group,
			'exam'          => $filter_exam,
			'year'          => $filter_year,
			'school'        => $scope_school,
			'ignore_school' => $ignore_school,
		)
	);
}

$confirm_messages = array(
	'add'    => __( 'Merge missing subjects into the selected tables?', 'educare' ),
	'remove' => __( 'Remove subjects not in Management from student lists (and empty buckets on results/marks)?', 'educare' ),
	'both'   => __( 'Add missing subjects and soft-remove extras in the selected tables?', 'educare' ),
);
$run_confirm = isset( $confirm_messages[ $sync_mode ] ) ? $confirm_messages[ $sync_mode ] : $confirm_messages['add'];

?>
<div class="wrap">
	<h1><?php esc_html_e( 'Educare Subject Sync', 'educare' ); ?></h1>

	<?php if ( ! empty( $notice ) ) : ?>
		<div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $error ) ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php esc_html_e( 'After adding or removing subjects in Management, use this tool to align student profiles, results, and mark sheets. Adding never overwrites existing marks. Soft-remove cleans student subject lists; results and marks keep subjects that still have scores.', 'educare' ); ?>
	</p>

	<?php if ( $filter_class !== '' ) : ?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'Matching rows for current filters:', 'educare' ); ?></strong>
				<?php
				printf(
					esc_html__( 'Students: %1$d | Results: %2$d | Marks: %3$d', 'educare' ),
					(int) $scope_counts['students'],
					(int) $scope_counts['results'],
					(int) $scope_counts['marks']
				);
				?>
			</p>
			<?php if ( 0 === (int) $scope_counts['students'] && 0 === (int) $scope_counts['results'] && 0 === (int) $scope_counts['marks'] ) : ?>
				<p><?php esc_html_e( 'No rows match these filters. Try clearing Group or Year, or enable “Ignore school scope” if your account has a School restriction.', 'educare' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'educare_subject_sync' ); ?>

		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Scope filters', 'educare' ); ?></th>
				<td>
					<p>
						<label>
							<?php esc_html_e( 'Class', 'educare' ); ?> <span class="required">*</span>
							<select name="filter_class" required>
								<option value=""><?php esc_html_e( 'Select class', 'educare' ); ?></option>
								<?php foreach ( $class_options as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter_class, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</p>
					<p>
						<label>
							<?php esc_html_e( 'Group', 'educare' ); ?>
							<select name="filter_group">
								<option value=""><?php esc_html_e( 'All groups', 'educare' ); ?></option>
								<?php foreach ( $group_options as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter_group, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</p>
					<p>
						<label>
							<?php esc_html_e( 'Exam / Term', 'educare' ); ?>
							<select name="filter_exam">
								<option value=""><?php esc_html_e( 'All exams (results & marks)', 'educare' ); ?></option>
								<?php foreach ( $exam_options as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter_exam, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<span class="description"><?php esc_html_e( 'Optional. Narrows results and marks rows only.', 'educare' ); ?></span>
					</p>
					<p>
						<label>
							<?php esc_html_e( 'Year', 'educare' ); ?>
							<select name="filter_year">
								<option value=""><?php esc_html_e( 'All years', 'educare' ); ?></option>
								<?php foreach ( $year_options as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter_year, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<span class="description"><?php esc_html_e( 'Optional. Narrows students, results, and marks when set.', 'educare' ); ?></span>
					</p>
					<?php if ( ! empty( $current_school ) ) : ?>
						<p>
							<label>
								<input type="checkbox" name="ignore_school" value="1" <?php checked( $ignore_school ); ?> />
								<?php
								printf(
									esc_html__( 'Ignore school scope (current: %s)', 'educare' ),
									esc_html( $current_school )
								);
								?>
							</label>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Sync mode', 'educare' ); ?></th>
				<td>
					<label><input type="radio" name="sync_mode" value="add" <?php checked( $sync_mode, 'add' ); ?> /> <?php esc_html_e( 'Add missing subjects', 'educare' ); ?></label><br>
					<label><input type="radio" name="sync_mode" value="remove" <?php checked( $sync_mode, 'remove' ); ?> /> <?php esc_html_e( 'Soft-remove extras (students; empty buckets on results/marks)', 'educare' ); ?></label><br>
					<label><input type="radio" name="sync_mode" value="both" <?php checked( $sync_mode, 'both' ); ?> /> <?php esc_html_e( 'Both — add missing and soft-remove extras', 'educare' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Tables to update', 'educare' ); ?></th>
				<td>
					<label><input type="checkbox" name="sync_students" value="1" <?php checked( $sync_students || ( ! isset( $_POST['educare_subject_sync_action'] ) ) ); ?> /> <?php esc_html_e( 'Students — educare_students.Subject', 'educare' ); ?></label><br>
					<label><input type="checkbox" name="sync_results" value="1" <?php checked( $sync_results ); ?> /> <?php esc_html_e( 'Results — educare_results.Subject', 'educare' ); ?></label><br>
					<label><input type="checkbox" name="sync_marks" value="1" <?php checked( $sync_marks ); ?> /> <?php esc_html_e( 'Marks — educare_marks.Marks', 'educare' ); ?></label><br>
					<label><input type="checkbox" name="sync_all" value="1" <?php checked( $sync_all ); ?> /> <strong><?php esc_html_e( 'Update all three at once', 'educare' ); ?></strong></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Subjects', 'educare' ); ?></th>
				<td>
					<?php if ( $filter_class === '' ) : ?>
						<p class="description"><?php esc_html_e( 'Select a class to list Management subjects.', 'educare' ); ?></p>
					<?php elseif ( empty( $management_subjects ) ) : ?>
						<p class="description"><?php esc_html_e( 'No subjects configured in Management for this class.', 'educare' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Leave all unchecked to sync every Management subject for the class. Check specific subjects to limit add/remove to those only.', 'educare' ); ?></p>
						<div style="max-height:220px;overflow:auto;border:1px solid #ccd0d4;padding:8px;background:#fff;">
							<?php foreach ( $management_subjects as $sub ) : ?>
								<label style="display:block;margin-bottom:4px;">
									<input type="checkbox" name="sync_subjects[]" value="<?php echo esc_attr( $sub ); ?>" <?php checked( in_array( $sub, $selected_subjects, true ) ); ?> />
									<?php echo esc_html( $sub ); ?>
								</label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<p>
			<button type="submit" class="button" name="educare_subject_sync_action" value="preview"><?php esc_html_e( 'Preview (dry run)', 'educare' ); ?></button>
			<button type="submit" class="button button-primary" name="educare_subject_sync_action" value="run" onclick="return confirm('<?php echo esc_js( $run_confirm ); ?>');"><?php esc_html_e( 'Run sync', 'educare' ); ?></button>
		</p>
	</form>

	<h2><?php esc_html_e( 'How it works', 'educare' ); ?></h2>
	<ul class="ul-disc">
		<li><?php esc_html_e( 'Subject list comes from Educare → Management for the selected class (and group subjects if a group is chosen).', 'educare' ); ?></li>
		<li><?php esc_html_e( 'New keys match existing style (e.g. "Class: Subject" vs plain name).', 'educare' ); ?></li>
		<li><?php esc_html_e( 'Students: filtered by Class, optional Group and Year.', 'educare' ); ?></li>
		<li><?php esc_html_e( 'Results & marks: filtered by Class, optional Group, Exam/Term, and Year.', 'educare' ); ?></li>
		<li><?php esc_html_e( 'Soft-remove drops extra subjects from student lists. Results and marks only lose a subject when its bucket has no scores or remarks.', 'educare' ); ?></li>
		<li><?php esc_html_e( 'Mojibake subject names (e.g. Ø§Ù„Ù...) are automatically repaired using Management subject names while keeping marks data.', 'educare' ); ?></li>
	</ul>
</div>
