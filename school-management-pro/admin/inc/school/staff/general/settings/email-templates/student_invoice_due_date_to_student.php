<?php
defined( 'ABSPATH' ) || die();

// Outstanding fee reminder email (stored under legacy setting key for backward compatibility).
$settings_email_student_invoice_due_date_student = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
$email_student_invoice_due_date_student_enable   = $settings_email_student_invoice_due_date_student['enable'];
$email_student_invoice_due_date_student_subject  = $settings_email_student_invoice_due_date_student['subject'];
$email_student_invoice_due_date_student_body     = $settings_email_student_invoice_due_date_student['body'];
$is_legacy_reminder_body                         = ! empty( $settings_email_student_invoice_due_date_student['is_legacy_body'] );

$email_student_invoice_due_date_student_placeholders = WLSM_Email::outstanding_fee_reminder_placeholders();

$recommended_body = WLSM_M_Setting::get_default_outstanding_fee_reminder_email_body();
$recommended_subject = WLSM_M_Setting::get_default_outstanding_fee_reminder_email_subject();

?>
<button type="button" class="mt-2 btn btn-block btn-primary" data-toggle="collapse" data-target="#wlsm_email_student_invoice_due_date_student_fields" aria-expanded="true" aria-controls="wlsm_email_student_invoice_due_date_student_fields">
	<?php esc_html_e( 'Outstanding Fee Reminder Email Template', 'school-management' ); ?>
</button>

<div class="collapse border border-top-0 border-primary p-3" id="wlsm_email_student_invoice_due_date_student_fields">

	<div class="alert alert-info">
		<?php esc_html_e( 'Used when sending consolidated outstanding fee reminders from Accounting > Consolidated Fee Reminder. One email is sent per parent email address (all children grouped). The dynamic term-wise breakdown is inserted via [OUTSTANDING_FEE_STATEMENT].', 'school-management' ); ?>
	</div>

	<?php if ( $is_legacy_reminder_body ) { ?>
	<div class="alert alert-warning">
		<strong><?php esc_html_e( 'Action required:', 'school-management' ); ?></strong>
		<?php esc_html_e( 'Your saved template uses the old due-date / outstanding format. The recommended template with school logo is loaded in the editor below. Click Save to apply it.', 'school-management' ); ?>
	</div>
	<?php } ?>

	<div class="wlsm_email_template wlsm_email_student_invoice_due_date_student">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_student_invoice_due_date_student_enable" class="wlsm-font-bold">
					<?php esc_html_e( 'Outstanding Fee Reminder Email', 'school-management' ); ?>:
				</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<label for="wlsm_email_student_invoice_due_date_student_enable" class="wlsm-font-bold">
						<input <?php checked( $email_student_invoice_due_date_student_enable, true, true ); ?> type="checkbox" name="email_student_invoice_due_date_student_enable" id="wlsm_email_student_invoice_due_date_student_enable" value="1">
						<?php esc_html_e( 'Enable', 'school-management' ); ?>
					</label>
				</div>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_student_invoice_due_date_student mb-3">
		<div class="row">
			<div class="col-md-12">
				<span class="wlsm-font-bold text-dark"><?php esc_html_e( 'You can use the following variables:', 'school-management' ); ?></span>
				<div class="row">
					<?php foreach ( $email_student_invoice_due_date_student_placeholders as $key => $value ) { ?>
					<div class="col-sm-6 col-md-4 pb-1 pt-1 border">
						<span class="wlsm-font-bold text-secondary"><?php echo esc_html( $value ); ?></span>
						<br>
						<span><?php echo esc_html( $key ); ?></span>
					</div>
					<?php } ?>
				</div>
				<p class="text-muted small mt-2 mb-0">
					<?php esc_html_e( 'Recommended subject:', 'school-management' ); ?>
					<code><?php echo esc_html( $recommended_subject ); ?></code>
				</p>
				<details class="mt-2">
					<summary class="text-primary" style="cursor: pointer;"><?php esc_html_e( 'Copy recommended HTML body', 'school-management' ); ?></summary>
					<textarea class="form-control mt-2" rows="12" readonly onclick="this.select();"><?php echo esc_textarea( $recommended_body ); ?></textarea>
				</details>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_student_invoice_due_date_student">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_student_invoice_due_date_student_subject" class="wlsm-font-bold"><?php esc_html_e( 'Email Subject', 'school-management' ); ?>:</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<input name="email_student_invoice_due_date_student_subject" type="text" id="wlsm_email_student_invoice_due_date_student_subject" value="<?php echo esc_attr( $email_student_invoice_due_date_student_subject ); ?>" class="form-control" placeholder="<?php echo esc_attr( $recommended_subject ); ?>">
				</div>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_student_invoice_due_date_student">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_student_invoice_due_date_student_body" class="wlsm-font-bold"><?php esc_html_e( 'Email Body', 'school-management' ); ?>:</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<?php
					$editor_body = $is_legacy_reminder_body ? $recommended_body : $email_student_invoice_due_date_student_body;
					$settings = array(
						'media_buttons' => false,
						'textarea_name' => 'email_student_invoice_due_date_student_body',
						'textarea_rows' => 10,
						'wpautop'       => false,
					);
					wp_editor( wp_kses_post( stripslashes( $editor_body ) ), 'wlsm_email_student_invoice_due_date_student_body', $settings );
					?>
					<p class="text-muted small mt-2 mb-0">
						<?php esc_html_e( 'Place [OUTSTANDING_FEE_STATEMENT] where the full fee breakdown should appear. If omitted, the system sends the built-in dynamic statement only.', 'school-management' ); ?>
					</p>
				</div>
			</div>
		</div>
	</div>

	<?php
	$email_template = 'student_invoice_due_date_student';
	require WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/settings/email-templates/test_email.php';
	?>

</div>
