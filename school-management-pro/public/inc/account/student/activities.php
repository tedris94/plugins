<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Activity_Enrollment.php';

global $wpdb;

$enrollments = WLSM_Activity_Enrollment::get_student_enrollments( $student->ID );
$available   = WLSM_Activity_Enrollment::get_available_activities( $school_id, $student->class_id );

$enrolled_ids = array();
foreach ( $enrollments as $enrollment ) {
	$enrolled_ids[] = (int) $enrollment->activity_id;
}

require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/student/partials/navigation.php';
?>
<div class="wlsm-content-area wlsm-section-activities wlsm-student-activities">
	<div class="wlsm-section-heading">
		<h2><i class="fas fa-running"></i> <?php esc_html_e( 'Activities', 'school-management' ); ?></h2>
	</div>

	<div class="row">
		<div class="col-md-6">
			<div class="wlsm-card">
				<h4><?php esc_html_e( 'My Enrollments', 'school-management' ); ?></h4>
				<?php if ( $enrollments ) : ?>
					<ul class="list-group">
						<?php foreach ( $enrollments as $enrollment ) : ?>
						<li class="list-group-item d-flex justify-content-between align-items-center">
							<div>
								<strong><?php echo esc_html( $enrollment->title ); ?></strong>
								<?php if ( ! empty( $enrollment->venue ) ) : ?>
									<div><small><?php echo esc_html( $enrollment->venue ); ?></small></div>
								<?php endif; ?>
							</div>
							<span class="badge badge-<?php echo 'waitlisted' === $enrollment->status ? 'warning' : 'success'; ?>">
								<?php echo esc_html( ucfirst( $enrollment->status ) ); ?>
							</span>
						</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'You are not enrolled in any activities yet.', 'school-management' ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<div class="col-md-6">
			<div class="wlsm-card">
				<h4><?php esc_html_e( 'Available Activities', 'school-management' ); ?></h4>
				<?php if ( $available ) : ?>
					<ul class="list-group">
						<?php foreach ( $available as $activity ) :
							if ( in_array( (int) $activity->ID, $enrolled_ids, true ) ) {
								continue;
							}
							?>
						<li class="list-group-item d-flex justify-content-between align-items-center">
							<div>
								<strong><?php echo esc_html( $activity->title ); ?></strong>
								<div><small><?php echo esc_html( WLSM_Config::get_money_text( $activity->fees, $school_id ) ); ?></small></div>
							</div>
							<button type="button"
								class="btn btn-sm btn-primary wlsm-st-enroll-activity"
								data-activity="<?php echo esc_attr( $activity->ID ); ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'st-enroll-activity-' . $activity->ID ) ); ?>">
								<?php esc_html_e( 'Enroll', 'school-management' ); ?>
							</button>
						</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'No activities are available for your class.', 'school-management' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
