<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/student/partials/navigation.php';

$student_id = $student->ID;
$class_id   = $student->class_id;
$section_id = $student->section_id;

$lesson_query   = WLSM_M::lesson_query( $school_id, $section_id );
$lesson_params  = array( $school_id, $section_id );
$lesson_total   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(1) FROM ({$lesson_query}) AS combined_table", $lesson_params ) );

$lessons_per_page = WLSM_M::lesson_per_page();
$lessons_page     = isset( $_GET['lessons_page'] ) ? absint( $_GET['lessons_page'] ) : 1;
$lessons_offset   = ( $lessons_page * $lessons_per_page ) - $lessons_per_page;

$lessons = $wpdb->get_results( $wpdb->prepare( $lesson_query . ' ORDER BY l.ID DESC LIMIT %d, %d', array_merge( $lesson_params, array( $lessons_offset, $lessons_per_page ) ) ) );

$progress_map = array();
if ( $lessons ) {
	$lecture_ids = wp_list_pluck( $lessons, 'ID' );
	$placeholders = implode( ', ', array_fill( 0, count( $lecture_ids ), '%d' ) );
	$progress_rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT lecture_id, status FROM ' . WLSM_LESSON_PROGRESS . ' WHERE student_record_id = %d AND lecture_id IN (' . $placeholders . ')',
			array_merge( array( $student_id ), $lecture_ids )
		)
	);
	foreach ( $progress_rows as $row ) {
		$progress_map[ $row->lecture_id ] = $row->status;
	}
}
?>
<div class="wlsm-content-area wlsm-section-lessons wlsm-student-lessons">
	<div class="wlsm-st-main-title">
		<span><?php esc_html_e( 'Lessons', 'school-management' ); ?></span>
	</div>

	<?php if ( empty( $lessons ) ) : ?>
		<p><?php esc_html_e( 'No lessons found.', 'school-management' ); ?></p>
	<?php else : ?>
		<div class="wlsm-table-section">
			<table class="wlsm-table wlsm-table-bordered">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Title', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Subject', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Chapter', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Progress', 'school-management' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $lessons as $lesson ) :
						$status = isset( $progress_map[ $lesson->ID ] ) ? $progress_map[ $lesson->ID ] : '';
					?>
					<tr>
						<td><?php echo esc_html( $lesson->title ); ?></td>
						<td><?php echo esc_html( $lesson->subject ); ?></td>
						<td><?php echo esc_html( $lesson->chapter ); ?></td>
						<td>
							<button type="button" class="btn btn-sm btn-primary wlsm-mark-lesson-complete" data-lesson-id="<?php echo esc_attr( $lesson->ID ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mark-lesson-progress' ) ); ?>" data-student-id="<?php echo esc_attr( $student_id ); ?>">
								<?php echo $status ? esc_html( ucfirst( $status ) ) : esc_html__( 'Mark Complete', 'school-management' ); ?>
							</button>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ( $lesson_total > $lessons_per_page ) : ?>
		<div class="wlsm-text-right wlsm-mt-2">
			<?php
			echo paginate_links(
				array(
					'base'      => add_query_arg( 'lessons_page', '%#%' ),
					'format'    => '',
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
					'total'     => ceil( $lesson_total / $lessons_per_page ),
					'current'   => $lessons_page,
				)
			);
			?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
