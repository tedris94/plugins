<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Leave_Service.php';

global $wpdb;

$page_url = WLSM_M_Staff_General::get_staff_leaves_page_url();

$school_id = $current_school['id'];

$session_id = $current_session['ID'];

$staff_leave = NULL;

$nonce_action = 'add-staff-leave';

// Check permissions with enhanced security model including ownership
$can_modify_content = false;
$can_approve = false;
$can_add = false;
$can_edit_own = false;
$is_own_request = false;
$can_edit_own_request = false;
$current_user_id = get_current_user_id();

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	// Editing existing leave - check specific permissions
	$can_modify_content = WLSM_M_Role::can( 'modify_staff_leaves' );
	$can_approve = WLSM_M_Role::can( 'approve_staff_leaves' );
	$can_edit_own = WLSM_M_Role::can( 'edit_own_staff_leaves' );
	$legacy_edit = WLSM_M_Role::can( 'edit_staff_leaves' );
	
	// Check ownership and editing restrictions for own requests
	if ( $staff_leave && $can_edit_own ) {
		$is_own_request = ( $staff_leave->added_by == $current_user_id );
		$is_pending = ! $staff_leave->is_approved;
		$is_recent = ( strtotime( $staff_leave->created_at ) > strtotime( '-48 hours' ) );
		$can_edit_own_request = $is_own_request && $is_pending && $is_recent;
	}
	
	// Allow access if user has any editing permission or can edit own
	$current_user = $can_modify_content || $can_approve || $legacy_edit || $can_edit_own_request;
	
	// Adjust permissions based on ownership
	if ( $can_edit_own_request && ! $can_modify_content && ! $can_approve && ! $legacy_edit ) {
		// User can only edit their own request content, not approve
		$can_modify_content = true;
		$can_approve = false;
	}
	
	// Legacy support: if only has edit_staff_leaves, grant both permissions
	if ( $legacy_edit && ! $can_modify_content && ! $can_approve ) {
		$can_modify_content = true;
		$can_approve = true;
	}
} else {
	// Adding new leave
	$can_add = WLSM_M_Role::can( 'add_staff_leaves' );
	$current_user = $can_add;
}

if ( ! $current_user ) {
	die();
}

$description   = '';
$start_date    = '';
$end_date      = '';
$is_approved   = 0;
$leave_type_id = 0;
$half_day      = 0;

$multiple_days = true;
$leave_types   = WLSM_Leave_Service::get_types( $school_id, 'staff' );

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id          = absint( $_GET['id'] );
	$staff_leave = WLSM_M_Staff_General::fetch_staff_leave( $school_id, $id );

	if ( $staff_leave ) {
		$nonce_action = 'edit-staff-leave-' . $staff_leave->ID;

		$description   = $staff_leave->description;
		$start_date    = $staff_leave->start_date;
		$end_date      = $staff_leave->end_date;
		$is_approved   = $staff_leave->is_approved;
		$leave_type_id = isset( $staff_leave->leave_type_id ) ? absint( $staff_leave->leave_type_id ) : 0;
		$half_day      = ! empty( $staff_leave->half_day ) ? 1 : 0;

		if ( ! $end_date ) {
			$multiple_days = false;
		}
	}
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php
					if ( $staff_leave ) {
						/* translators: 1: staff name, 2: staff phone */
						printf( esc_html__( 'Edit Staff Leave: %1$s (Phone - %2$s)', 'school-management' ), esc_html( WLSM_M_Staff_Class::get_name_text( $staff_leave->name ) ), esc_html( WLSM_M_Staff_Class::get_phone_text( $staff_leave->phone ) ) );
						
						// Show ownership status and editing restrictions
						if ( $is_own_request ) {
							echo '<br><small class="badge badge-info mt-1">' . esc_html__( 'Your Request', 'school-management' ) . '</small>';
							if ( ! $can_edit_own_request ) {
								if ( $staff_leave->is_approved ) {
									echo ' <small class="badge badge-warning mt-1">' . esc_html__( 'Cannot edit - Already approved', 'school-management' ) . '</small>';
								} elseif ( strtotime( $staff_leave->created_at ) <= strtotime( '-48 hours' ) ) {
									echo ' <small class="badge badge-warning mt-1">' . esc_html__( 'Cannot edit - Time limit exceeded (48 hours)', 'school-management' ) . '</small>';
								}
							} else {
								echo ' <small class="badge badge-success mt-1">' . esc_html__( 'Editable until approved', 'school-management' ) . '</small>';
							}
						}
					} else {
						esc_html_e( 'Add Staff Leave', 'school-management' );
					}
					?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-calendar-alt"></i>&nbsp;
					<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-staff-leave-form">

			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">

			<input type="hidden" name="action" value="wlsm-save-staff-leave">

			<?php if ( $staff_leave ) { ?>
			<input type="hidden" name="staff_leave_id" value="<?php echo esc_attr( $staff_leave->ID ); ?>">
			<input type="hidden" name="staff" value="<?php echo esc_attr( $staff_leave->admin_id ); ?>">
			<?php } ?>

			<div class="wlsm-form-section">
				<?php if ( ! $staff_leave ) { ?>
				<div class="form-row">
					<div class="form-group col-md-6">
						<label for="wlsm_single_admin_search" class="font-weight-bold"><?php esc_html_e( 'Search Staff', 'school-management' ); ?>:</label>
						<input type="text" name="keyword" class="form-control" id="wlsm_single_admin_search" placeholder="<?php esc_attr_e( 'Type 1 or more characters... then click to select', 'school-management' ); ?>" autocomplete="off">

						<div class="wlsm_single_admin"></div>
					</div>
				</div>
				<?php } ?>

				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="wlsm_leave_type_id" class="wlsm-font-bold"><?php esc_html_e( 'Leave Type', 'school-management' ); ?>:</label>
						<select name="leave_type_id" class="form-control selectpicker" id="wlsm_leave_type_id" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select', 'school-management' ); ?></option>
							<?php foreach ( $leave_types as $type ) { ?>
							<option value="<?php echo esc_attr( $type->ID ); ?>" <?php selected( $leave_type_id, $type->ID, true ); ?>><?php echo esc_html( $type->name ); ?></option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Half Day', 'school-management' ); ?>:</label><br>
						<input type="checkbox" name="half_day" value="1" <?php checked( $half_day, 1, true ); ?>>
					</div>
				</div>

				<div class="form-row">
					<div class="form-group col-md-4">
						<label class="wlsm-font-bold">
							<?php esc_html_e( 'Number of Leave Days', 'school-management' ); ?>:
						</label>
						<br>
					<?php if ( $staff_leave && ! $can_modify_content && $can_approve && ! $legacy_edit ) : // Approval-only mode (not legacy edit) ?>
						<div class="form-check form-check-inline">
							<input <?php checked( $multiple_days, false, true ); ?> class="form-check-input" type="radio" disabled>
							<label class="ml-1 form-check-label wlsm-font-bold text-muted">
								<?php esc_html_e( 'Single Day' ); ?>
							</label>
						</div>
						<div class="form-check form-check-inline">
							<input <?php checked( $multiple_days, true, true ); ?> class="form-check-input" type="radio" disabled>
							<label class="ml-1 form-check-label wlsm-font-bold text-muted">
								<?php esc_html_e( 'Multiple Days' ); ?>
							</label>
						</div>
						<input type="hidden" name="multiple_days" value="<?php echo esc_attr( $multiple_days ? '1' : '0' ); ?>">
						<small class="form-text text-muted"><?php esc_html_e( 'Leave type cannot be changed (approval-only mode)', 'school-management' ); ?></small>
					<?php else : // Full edit mode ?>
						<div class="form-check form-check-inline">
							<input <?php checked( $multiple_days, false, true ); ?> class="form-check-input" type="radio" name="multiple_days" id="wlsm_multiple_days_0" value="0">
							<label class="ml-1 form-check-label wlsm-font-bold" for="wlsm_multiple_days_0">
								<?php esc_html_e( 'Single Day' ); ?>
							</label>
						</div>
						<div class="form-check form-check-inline">
							<input <?php checked( $multiple_days, true, true ); ?> class="form-check-input" type="radio" name="multiple_days" id="wlsm_multiple_days_1" value="1">
							<label class="ml-1 form-check-label wlsm-font-bold" for="wlsm_multiple_days_1">
								<?php esc_html_e( 'Multiple Days' ); ?>
							</label>
						</div>
					<?php endif; ?>
					</div>

					<div class="form-group col-md-4">
						<label for="wlsm_leave_start_date" class="wlsm-font-bold">
							<?php
							if ( $multiple_days ) {
								esc_html_e( 'Start Date:', 'school-management' );
							} else {
								esc_html_e( 'Leave Date:', 'school-management' );
							}
							?>
						</label>
					<?php if ( $staff_leave && ! $can_modify_content && $can_approve && ! $legacy_edit ) : // Approval-only mode (not legacy edit) ?>
						<input type="text" class="form-control" value="<?php echo esc_attr( WLSM_Config::get_date_text( $start_date ) ); ?>" readonly>
						<input type="hidden" name="start_date" value="<?php echo esc_attr( $start_date ); ?>">
						<small class="form-text text-muted"><?php esc_html_e( 'Date cannot be changed (approval-only mode)', 'school-management' ); ?></small>
					<?php else : // Full edit mode ?>
						<input data-single="<?php esc_attr_e( 'Leave Date:', 'school-management' ); ?>" data-multiple="<?php esc_attr_e( 'Start Date:', 'school-management' ); ?>" type="text" name="start_date" class="form-control" id="wlsm_leave_start_date" placeholder="<?php
					if ( $multiple_days ) {
						esc_attr_e( 'Start Date', 'school-management' );
					} else {
						esc_attr_e( 'Leave Date', 'school-management' );
					}; ?>" value="<?php echo esc_attr( WLSM_Config::get_date_text( $start_date ) ); ?>">
					<?php endif; ?>
					</div>

					<div class="form-group col-md-4 wlsm_leave_end_date">
						<label for="wlsm_leave_end_date" class="wlsm-font-bold">
							<?php esc_html_e( 'End Date:', 'school-management' ); ?>
						</label>
						<?php if ( $staff_leave && ! $can_modify_content && $can_approve ) : // Approval-only mode ?>
						<input type="text" class="form-control" value="<?php echo esc_attr( WLSM_Config::get_date_text( $end_date ) ); ?>" readonly>
						<input type="hidden" name="end_date" value="<?php echo esc_attr( $end_date ); ?>">
						<small class="form-text text-muted"><?php esc_html_e( 'End date cannot be changed (approval-only mode)', 'school-management' ); ?></small>
					<?php else : // Full edit mode ?>
						<input type="text" name="end_date" class="form-control" id="wlsm_leave_end_date" placeholder="<?php esc_attr_e( 'End Date', 'school-management' ); ?>" value="<?php echo esc_attr( WLSM_Config::get_date_text( $end_date ) ); ?>">
					<?php endif; ?>
					</div>
				</div>

				<div class="form-row">
					<div class="form-group col-md-8">
						<label for="wlsm_description" class="wlsm-font-bold">
							<?php esc_html_e( 'Leave Request Reason', 'school-management' ); ?>:
						</label>
						<?php if ( $staff_leave && ! $can_modify_content && $can_approve && ! $legacy_edit ) : // Approval-only mode (not legacy edit) ?>
						<textarea class="form-control" cols="30" rows="3" readonly><?php echo esc_html( stripslashes( $description ) ); ?></textarea>
						<input type="hidden" name="description" value="<?php echo esc_attr( $description ); ?>">
						<small class="form-text text-muted"><?php esc_html_e( 'Request reason cannot be changed (approval-only mode)', 'school-management' ); ?></small>
					<?php else : // Full edit mode ?>
						<textarea name="description" class="form-control" id="wlsm_description" placeholder="<?php esc_attr_e( 'Enter reason', 'school-management' ); ?>" cols="30" rows="5"><?php echo esc_html( stripslashes( $description ) ); ?></textarea>
					<?php endif; ?>
					</div>

					<div class="form-group col-md-4">
						<label for="wlsm_is_approved" class="wlsm-font-bold">
							<?php esc_html_e( 'Approval Status', 'school-management' ); ?>:
						</label>
						<br>
						<?php if ( $staff_leave && ! $can_modify_content && $can_approve && ! $legacy_edit ) : // Approval-only mode ?>
							<div class="form-check form-check-inline">
								<input <?php checked( 1, $is_approved, true ); ?> class="form-check-input" type="radio" name="is_approved" id="wlsm_is_approved_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_is_approved_1">
									<?php echo esc_html( WLSM_M_Staff_Class::get_approved_text() ); ?>
								</label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, $is_approved, true ); ?> class="form-check-input" type="radio" name="is_approved" id="wlsm_is_approved_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_is_approved_0">
									<?php echo esc_html( WLSM_M_Staff_Class::get_unapproved_text() ); ?>
								</label>
							</div>
							<?php
							// Determine if currently pending (not approved (0) and approved_by is NULL)
							$is_pending_status = ($is_approved == 0 && empty($staff_leave->approved_by));
							?>
							<div class="form-check form-check-inline">
								<input <?php checked( $is_pending_status, true ); ?> class="form-check-input" type="radio" name="is_approved" id="wlsm_is_approved_pending" value="pending">
								<label class="ml-1 form-check-label text-warning font-weight-bold" for="wlsm_is_approved_pending">
									<?php esc_html_e( 'Pending', 'school-management' ); ?>
								</label>
							</div>
						<?php else : // Full edit mode ?>
							<div class="form-check form-check-inline">
								<input <?php checked( 1, $is_approved, true ); ?> class="form-check-input" type="radio" name="is_approved" id="wlsm_is_approved_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_is_approved_1">
									<?php echo esc_html( WLSM_M_Staff_Class::get_approved_text() ); ?>
								</label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, $is_approved, true ); ?> class="form-check-input" type="radio" name="is_approved" id="wlsm_is_approved_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_is_approved_0">
									<?php echo esc_html( WLSM_M_Staff_Class::get_unapproved_text() ); ?>
								</label>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $staff_leave && ! $can_modify_content && $can_approve && ! $legacy_edit ) : // Approval-only mode - show response field ?>
				<div class="form-row">
					<div class="form-group col-md-12">
						<label for="wlsm_approval_response" class="wlsm-font-bold">
							<?php esc_html_e( 'Approval Response / Notes', 'school-management' ); ?>:
						</label>
						<textarea name="approval_response" class="form-control" id="wlsm_approval_response" placeholder="<?php esc_attr_e( 'Enter your response, notes, or reason for approval/rejection...', 'school-management' ); ?>" cols="30" rows="4"><?php echo isset($staff_leave->approval_response) ? esc_html( stripslashes( $staff_leave->approval_response ) ) : ''; ?></textarea>
						<small class="form-text text-muted"><?php esc_html_e( 'Add your response or notes regarding this leave request', 'school-management' ); ?></small>
					</div>
				</div>
				<?php endif; ?>
			</div>

			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-staff-leave-btn">
						<?php
						if ( $staff_leave ) {
							?>
							<i class="fas fa-save"></i>&nbsp;
							<?php
							esc_html_e( 'Update Staff Leave', 'school-management' );
						} else {
							?>
							<i class="fas fa-plus-square"></i>&nbsp;
							<?php
							esc_html_e( 'Add Staff Leave', 'school-management' );
						}
						?>
					</button>
				</div>
			</div>

		</form>
	</div>
</div>
