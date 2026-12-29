<?php
/**
 * Admin UI: backfill missing 1st/2nd Term (100%) from earlier saved results.
 *
 * @package Educare
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'educare_prior_term_backfill_user_can_run' ) || ! educare_prior_term_backfill_user_can_run() ) {
	wp_die( esc_html__( 'You do not have permission to use this tool.', 'educare' ) );
}

$filter         = educare_prior_term_backfill_get_filter();
$notice         = '';
$error          = '';
$preview        = array( 'rows' => array(), 'summary' => array() );
$current_school = get_user_meta( get_current_user_id(), 'School', true );
$ignore_school  = ! empty( $_POST['ignore_school'] ) || ! empty( $_GET['ignore_school'] );

$settings_values = static function ( $key ) {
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

global $wpdb;
$table = $wpdb->prefix . 'educare_results';
$db_distinct = static function ( $column ) use ( $wpdb, $table ) {
	$rows = $wpdb->get_col( "SELECT DISTINCT `{$column}` FROM {$table} WHERE `{$column}` IS NOT NULL AND `{$column}` <> '' ORDER BY `{$column}` ASC" );
	return is_array( $rows ) ? array_values( array_unique( array_filter( array_map( 'strval', $rows ) ) ) ) : array();
};

$merge_options = static function ( $a, $b ) {
	return array_values( array_unique( array_merge( $a, $b ) ) );
};

$class_options = $merge_options( $settings_values( 'Class' ), $db_distinct( 'Class' ) );
$exam_options  = $merge_options( $settings_values( 'Exam' ), $db_distinct( 'Exam' ) );
$year_options  = $merge_options( $settings_values( 'Year' ), $db_distinct( 'Year' ) );
$group_options = $merge_options( $settings_values( 'Group' ), $db_distinct( 'Group' ) );

if ( isset( $_POST['educare_prior_term_action'] ) ) {
	check_admin_referer( 'educare_prior_term_backfill' );

	if ( ! educare_prior_term_backfill_filter_is_complete( $filter ) ) {
		$error = __( 'Please select Class, Exam (term), and Year before continuing.', 'educare' );
	} else {
		$action = sanitize_text_field( wp_unslash( $_POST['educare_prior_term_action'] ) );

		if ( 'preview' === $action ) {
			$preview = educare_prior_term_backfill_preview( $filter );
		} elseif ( 'fill' === $action ) {
			$stats = educare_prior_term_backfill_run( $filter );
			if ( (int) $stats['updated'] > 0 ) {
				$notice = sprintf(
					/* translators: 1: updated pupils, 2: subject slots filled, 3: skipped, 4: errors, 5: checked */
					__( 'Backfill complete. Updated %1$d pupil(s), filled %2$d subject slot(s). Skipped: %3$d. Errors: %4$d. Checked: %5$d.', 'educare' ),
					(int) $stats['updated'],
					(int) $stats['subjects_filled'],
					(int) $stats['skipped'],
					(int) $stats['errors'],
					(int) $stats['checked']
				);
			} else {
				$error = sprintf(
					/* translators: 1: checked, 2: skipped */
					__( 'No rows were updated (checked %1$d, skipped %2$d). Either values are already filled, or no matching earlier-term result was found for the remaining empty slots. Use Preview to see details.', 'educare' ),
					(int) $stats['checked'],
					(int) $stats['skipped']
				);
			}
			$preview = educare_prior_term_backfill_preview( $filter );
		}
	}
} elseif ( educare_prior_term_backfill_filter_is_complete( $filter ) && ! empty( $_GET['auto_preview'] ) ) {
	$preview = educare_prior_term_backfill_preview( $filter );
}

$needs = educare_prior_term_backfill_filter_is_complete( $filter )
	? educare_prior_term_backfill_exam_needs( $filter['Exam'] )
	: array( 'need_first' => false, 'need_second' => false, 'cur_idx' => null );

?>
<div class="wrap educare-prior-term-backfill">
	<h1><?php esc_html_e( 'Fill Missing Previous-Term Scores', 'educare' ); ?></h1>

	<?php if ( $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>
	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php esc_html_e( 'Use this tool to copy 1st Term and 2nd Term (100%) totals from each pupil’s earlier saved results into the current term’s result row. Only empty slots are filled — existing CA marks, exam scores, and other data are not changed.', 'educare' ); ?>
	</p>

	<form method="post" class="educare-prior-term-filters">
		<?php wp_nonce_field( 'educare_prior_term_backfill' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="filter_class"><?php esc_html_e( 'Class', 'educare' ); ?></label></th>
				<td>
					<select name="filter_class" id="filter_class" required>
						<option value=""><?php esc_html_e( 'Select class', 'educare' ); ?></option>
						<?php foreach ( $class_options as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter['Class'], $opt ); ?>><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="filter_exam"><?php esc_html_e( 'Exam (term)', 'educare' ); ?></label></th>
				<td>
					<select name="filter_exam" id="filter_exam" required>
						<option value=""><?php esc_html_e( 'Select exam / term', 'educare' ); ?></option>
						<?php foreach ( $exam_options as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter['Exam'], $opt ); ?>><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( educare_prior_term_backfill_filter_is_complete( $filter ) ) : ?>
						<p class="description">
							<?php
							if ( $needs['need_first'] && $needs['need_second'] ) {
								esc_html_e( 'For this exam, both 1st Term and 2nd Term columns will be checked.', 'educare' );
							} elseif ( $needs['need_first'] ) {
								esc_html_e( 'For this exam, only the 1st Term column will be checked.', 'educare' );
							} else {
								esc_html_e( 'This exam does not require previous-term columns.', 'educare' );
							}
							?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="filter_year"><?php esc_html_e( 'Year (session)', 'educare' ); ?></label></th>
				<td>
					<select name="filter_year" id="filter_year" required>
						<option value=""><?php esc_html_e( 'Select year', 'educare' ); ?></option>
						<?php foreach ( $year_options as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter['Year'], $opt ); ?>><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="filter_group"><?php esc_html_e( 'Group', 'educare' ); ?></label></th>
				<td>
					<select name="filter_group" id="filter_group">
						<option value=""><?php esc_html_e( 'All groups', 'educare' ); ?></option>
						<?php foreach ( $group_options as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $filter['Group'], $opt ); ?>><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<?php if ( $current_school ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'School scope', 'educare' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="ignore_school" value="1" <?php checked( $ignore_school ); ?> />
							<?php
							printf(
								/* translators: %s: school name */
								esc_html__( 'Ignore school filter (current school: %s)', 'educare' ),
								esc_html( $current_school )
							);
							?>
						</label>
					</td>
				</tr>
			<?php endif; ?>
		</table>

		<p class="submit">
			<button type="submit" name="educare_prior_term_action" value="preview" class="button button-secondary">
				<?php esc_html_e( 'Preview missing pupils', 'educare' ); ?>
			</button>
			<button type="submit" name="educare_prior_term_action" value="fill" class="button button-primary"
				onclick="return confirm('<?php echo esc_js( __( 'Fill empty 1st/2nd Term values for all matching pupils? Existing marks will not be removed.', 'educare' ) ); ?>');">
				<?php esc_html_e( 'Fill missing previous-term scores', 'educare' ); ?>
			</button>
		</p>
	</form>

	<?php if ( ! empty( $preview['summary'] ) ) : ?>
		<?php $s = $preview['summary']; ?>
		<h2><?php esc_html_e( 'Preview', 'educare' ); ?></h2>
		<ul class="educare-prior-term-summary">
			<li><strong><?php esc_html_e( 'Total result rows:', 'educare' ); ?></strong> <?php echo (int) $s['total']; ?></li>
			<li><strong><?php esc_html_e( 'Pupils with empty prior-term slots:', 'educare' ); ?></strong> <?php echo (int) $s['with_gaps']; ?></li>
			<li><strong><?php esc_html_e( 'Can be auto-filled:', 'educare' ); ?></strong> <?php echo (int) $s['fillable']; ?></li>
			<li><strong><?php esc_html_e( 'Still missing after lookup:', 'educare' ); ?></strong> <?php echo (int) $s['still_missing']; ?></li>
			<?php if ( ! empty( $s['subjects_filled'] ) ) : ?>
				<li><strong><?php esc_html_e( 'Subject slots that would be / were filled:', 'educare' ); ?></strong> <?php echo (int) $s['subjects_filled']; ?></li>
			<?php endif; ?>
			<?php if ( ! empty( $s['need_first'] ) && ! empty( $s['searched_first'] ) ) : ?>
				<li><strong><?php esc_html_e( 'Looking up 1st Term from:', 'educare' ); ?></strong> <?php echo esc_html( $s['searched_first'] ); ?> (<?php echo esc_html( $filter['Year'] ); ?>)</li>
			<?php endif; ?>
			<?php if ( ! empty( $s['need_second'] ) && ! empty( $s['searched_second'] ) ) : ?>
				<li><strong><?php esc_html_e( 'Looking up 2nd Term from:', 'educare' ); ?></strong> <?php echo esc_html( $s['searched_second'] ); ?> (<?php echo esc_html( $filter['Year'] ); ?>)</li>
			<?php endif; ?>
		</ul>

		<?php if ( (int) $s['total'] === 0 ) : ?>
			<div class="notice notice-warning inline"><p>
				<?php esc_html_e( 'No result rows match these filters. Check that Year matches the year saved on the result rows (settings may list older years that have no data yet).', 'educare' ); ?>
			</p></div>
		<?php elseif ( (int) $s['still_missing'] > 0 && (int) $s['fillable'] === 0 ) : ?>
			<div class="notice notice-info inline"><p>
				<?php esc_html_e( 'Empty slots remain because no matching earlier-term result exists in this same Year/session for those pupils (common for mid-year admissions who only have 2nd/3rd term rows). Publish or import their earlier-term results first, then run Fill again.', 'educare' ); ?>
			</p></div>
		<?php endif; ?>

		<?php if ( ! empty( $preview['rows'] ) ) : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'educare' ); ?></th>
						<th><?php esc_html_e( 'Regi No', 'educare' ); ?></th>
						<th><?php esc_html_e( 'Class', 'educare' ); ?></th>
						<th><?php esc_html_e( 'Group', 'educare' ); ?></th>
						<?php if ( ! empty( $s['need_first'] ) ) : ?>
							<th><?php esc_html_e( 'Empty 1st Term', 'educare' ); ?></th>
							<th><?php esc_html_e( 'After fill', 'educare' ); ?></th>
						<?php endif; ?>
						<?php if ( ! empty( $s['need_second'] ) ) : ?>
							<th><?php esc_html_e( 'Empty 2nd Term', 'educare' ); ?></th>
							<th><?php esc_html_e( 'After fill', 'educare' ); ?></th>
						<?php endif; ?>
						<th><?php esc_html_e( 'Status', 'educare' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $preview['rows'] as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['name'] ); ?></td>
							<td><?php echo esc_html( $row['regi_no'] ); ?></td>
							<td><?php echo esc_html( $row['class'] ); ?></td>
							<td><?php echo esc_html( $row['group'] ); ?></td>
							<?php if ( ! empty( $s['need_first'] ) ) : ?>
								<td><?php echo (int) $row['missing_first']; ?></td>
								<td><?php echo (int) $row['after_first']; ?></td>
							<?php endif; ?>
							<?php if ( ! empty( $s['need_second'] ) ) : ?>
								<td><?php echo (int) $row['missing_second']; ?></td>
								<td><?php echo (int) $row['after_second']; ?></td>
							<?php endif; ?>
							<td><?php echo esc_html( isset( $row['reason'] ) ? $row['reason'] : ( $row['can_fill'] ? __( 'Ready to fill', 'educare' ) : __( 'No prior result found', 'educare' ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No pupils with missing prior-term values for the selected filters.', 'educare' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<p class="description" style="margin-top:24px;">
		<?php
		printf(
			/* translators: %s: settings URL */
			esc_html__( 'Tip: enable “Lock Previous-Term Fields” under %s to prevent accidental edits after backfill.', 'educare' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=educare-settings&menu=Results_System' ) ) . '">' . esc_html__( 'Educare Settings → Results System', 'educare' ) . '</a>'
		);
		?>
	</p>
</div>
