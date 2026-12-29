<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];

if ( ! current_user_can( 'administrator' ) ) {
	$current_user = WLSM_M_Role::can( 'assigned_class' );
	if ( $current_user ) {
		$role = $current_user['school']['role'];
	}
	if ( $current_user && $role !== 'admin' ) {
		$classes = WLSM_M_Staff_Class::fetch_class_by_section_id( $school_id, absint( $current_school['section_id'] ) );
	} else {
		$classes = WLSM_M_Staff_Class::fetch_classes( $school_id );
	}
} else {
	$classes = WLSM_M_Staff_Class::fetch_classes( $school_id );
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-2 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-bell"></i>
				<?php esc_html_e( 'Send Due Date Reminders', 'school-management' ); ?>
			</span>
		</div>
		<div class="alert alert-info">
			<?php esc_html_e( 'Automatic due date reminders are disabled. Preview outstanding invoices, select recipients, then send reminders manually. Fully paid invoices are never included.', 'school-management' ); ?>
		</div>
		<div class="wlsm-students-block wlsm-form-section">
			<div class="row">
				<div class="col-md-12">
					<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-send-bulk-due-date-reminders-form" class="mb-3">
						<?php
						$nonce_action = 'send-due-date-reminders';
						$nonce        = wp_create_nonce( $nonce_action );
						?>
						<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
						<input type="hidden" name="action" value="wlsm-send-bulk-due-date-reminders">

						<div class="pt-2">
							<div class="row">
								<div class="col-md-8 mb-1">
									<div class="h6">
										<span class="text-secondary border-bottom">
											<?php esc_html_e( 'Select Students By Class', 'school-management' ); ?>
										</span>
									</div>
								</div>
							</div>
							<div class="form-row">
								<div class="form-group col-md-3">
									<label for="wlsm_due_date_class" class="wlsm-font-bold">
										<?php esc_html_e( 'Class', 'school-management' ); ?>:
									</label>
									<select name="class_id" class="form-control selectpicker" data-nonce="<?php echo esc_attr( wp_create_nonce( 'get-class-sections' ) ); ?>" id="wlsm_due_date_class" data-live-search="true">
										<option value=""><?php esc_html_e( 'Select Class', 'school-management' ); ?></option>
										<?php foreach ( $classes as $class ) { ?>
										<option value="<?php echo esc_attr( $class->ID ); ?>">
											<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
										</option>
										<?php } ?>
									</select>
								</div>
								<div class="form-group col-md-3">
									<label for="wlsm_due_date_section" class="wlsm-font-bold">
										<?php esc_html_e( 'Section', 'school-management' ); ?>:
									</label>
									<select name="section_id" class="form-control selectpicker" id="wlsm_due_date_section" data-live-search="true" title="<?php esc_attr_e( 'All Sections', 'school-management' ); ?>" data-all-sections="1">
									</select>
								</div>
								<div class="form-group col-md-3">
									<label for="wlsm_due_reminder_status" class="wlsm-font-bold">
										<?php esc_html_e( 'Invoice Status', 'school-management' ); ?>:
									</label>
									<select name="status" class="form-control selectpicker" id="wlsm_due_reminder_status">
										<option value="outstanding"><?php esc_html_e( 'Unpaid & Partially Paid', 'school-management' ); ?></option>
										<option value="unpaid"><?php esc_html_e( 'Unpaid Only', 'school-management' ); ?></option>
										<option value="partially_paid"><?php esc_html_e( 'Partially Paid Only', 'school-management' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="col-md-12">
								<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-preview-bulk-due-date-reminders-btn">
									<i class="fas fa-search"></i>&nbsp;
									<?php esc_html_e( 'Preview Recipients', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<div id="wlsm-due-date-reminders-preview-wrap" class="mt-4" style="display: none;">
							<div class="h6 mb-2">
								<span class="text-secondary border-bottom">
									<?php esc_html_e( 'Preview & Select Recipients', 'school-management' ); ?>
								</span>
							</div>
							<div id="wlsm-due-date-reminders-preview-content"></div>
							<div class="form-row mt-3">
								<div class="col-md-12">
									<button type="submit" class="btn btn-sm btn-outline-warning" id="wlsm-send-bulk-due-date-reminders-btn" style="display: none;">
										<i class="fas fa-bell"></i>&nbsp;
										<?php esc_html_e( 'Send Selected Reminders', 'school-management' ); ?>
									</button>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
