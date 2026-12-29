<?php
defined( 'ABSPATH' ) || die();

$school_id  = $current_school['id'];
$session_id = $current_session['ID'];
$page_url   = WLSM_M_Staff_Accountant::get_consolidated_fee_reminder_page_url();
$nonce_action = 'consolidated-fee-reminder';
$nonce        = wp_create_nonce( $nonce_action );
$can_edit_template = WLSM_M_Role::can( 'manage_settings' );
$reminder_settings = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
$reminder_placeholders = WLSM_Email::outstanding_fee_reminder_placeholders();
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-2 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-envelope-open-text"></i>
				<?php esc_html_e( 'Consolidated Fee Reminder', 'school-management' ); ?>
			</span>
		</div>
		<div class="alert alert-info">
			<?php esc_html_e( 'Students who share the same student email address are grouped as one family. Use Preview Reminder / Send Reminder (top buttons) to email all children together. After searching by email, use Preview or Send on an individual child in the table below to email one student only.', 'school-management' ); ?>
		</div>

		<?php if ( $can_edit_template ) { ?>
		<div class="wlsm-form-section mb-3">
			<button type="button" class="btn btn-outline-primary btn-block text-left" data-toggle="collapse" data-target="#wlsm-consolidated-reminder-template-fields" aria-expanded="false" aria-controls="wlsm-consolidated-reminder-template-fields">
				<i class="fas fa-edit"></i>
				<?php esc_html_e( 'Edit Reminder Email Template', 'school-management' ); ?>
			</button>
			<div class="collapse border border-top-0 border-primary p-3" id="wlsm-consolidated-reminder-template-fields">
				<form id="wlsm-consolidated-reminder-template-form">
					<input type="hidden" name="save-consolidated-fee-reminder-template" value="<?php echo esc_attr( wp_create_nonce( 'save-consolidated-fee-reminder-template' ) ); ?>">
					<div class="form-group">
						<label for="wlsm_consolidated_reminder_subject" class="wlsm-font-bold"><?php esc_html_e( 'Email Subject', 'school-management' ); ?>:</label>
						<input type="text" name="subject" id="wlsm_consolidated_reminder_subject" class="form-control" value="<?php echo esc_attr( $reminder_settings['subject'] ); ?>">
					</div>
					<div class="form-group">
						<label for="wlsm_consolidated_reminder_body" class="wlsm-font-bold"><?php esc_html_e( 'Email Body', 'school-management' ); ?>:</label>
						<?php
						wp_editor(
							wp_kses_post( stripslashes( $reminder_settings['body'] ) ),
							'wlsm_consolidated_reminder_body',
							array(
								'media_buttons' => false,
								'textarea_name' => 'body',
								'textarea_rows' => 12,
								'wpautop'       => false,
							)
						);
						?>
					</div>
					<div class="small text-muted mb-3">
						<strong><?php esc_html_e( 'Available variables:', 'school-management' ); ?></strong>
						<?php foreach ( $reminder_placeholders as $placeholder => $label ) { ?>
							<code class="mr-2"><?php echo esc_html( $placeholder ); ?></code>
						<?php } ?>
						<div><?php esc_html_e( 'Keep [OUTSTANDING_FEE_STATEMENT] where the live fee breakdown should appear.', 'school-management' ); ?></div>
					</div>
					<button type="submit" class="btn btn-primary" id="wlsm-save-consolidated-reminder-template-btn">
						<i class="fas fa-save"></i>
						<?php esc_html_e( 'Save Template', 'school-management' ); ?>
					</button>
					<span id="wlsm-consolidated-reminder-template-status" class="ml-2"></span>
				</form>
			</div>
		</div>
		<?php } ?>

		<div class="wlsm-students-block wlsm-form-section">
			<div class="row">
				<div class="col-md-12">
					<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-consolidated-fee-reminder-form" class="mb-3">
						<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">

						<div class="form-row align-items-end">
							<div class="form-group col-md-5">
								<label for="wlsm_family_email_search" class="wlsm-font-bold">
									<?php esc_html_e( 'Search by Student Email', 'school-management' ); ?>:
								</label>
								<input type="email" name="student_email" class="form-control" id="wlsm_family_email_search" placeholder="<?php esc_attr_e( 'student@example.com', 'school-management' ); ?>">
							</div>
							<div class="form-group col-md-7">
								<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-search-family-reminder-btn">
									<i class="fas fa-search"></i>
									<?php esc_html_e( 'Search Family', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-secondary" id="wlsm-list-all-families-btn">
									<i class="fas fa-list"></i>
									<?php esc_html_e( 'List All Families', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-info" id="wlsm-preview-family-reminder-btn" style="display: none;">
									<i class="fas fa-eye"></i>
									<?php esc_html_e( 'Preview Reminder', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-warning" id="wlsm-send-family-reminder-btn" style="display: none;">
									<i class="fas fa-paper-plane"></i>
									<?php esc_html_e( 'Send Reminder', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-danger" id="wlsm-send-bulk-family-reminders-btn">
									<i class="fas fa-mail-bulk"></i>
									<?php esc_html_e( 'Bulk Send to All Families', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<input type="hidden" name="selected_email" id="wlsm_selected_family_email" value="">
						<input type="hidden" name="selected_student_id" id="wlsm_selected_student_id" value="">
					</form>

					<div id="wlsm-family-list-wrap" class="mt-3" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Families', 'school-management' ); ?></h6>
						<div id="wlsm-family-list-content"></div>
					</div>

					<div id="wlsm-family-reminder-preview-wrap" class="mt-4" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Reminder Preview', 'school-management' ); ?></h6>
						<div id="wlsm-family-reminder-summary" class="alert alert-light border mb-2"></div>
						<div id="wlsm-family-reminder-preview-content" class="border p-3 bg-white" style="max-height: 480px; overflow: auto;"></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
