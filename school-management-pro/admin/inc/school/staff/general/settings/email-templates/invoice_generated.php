<?php
defined( 'ABSPATH' ) || die();

// Email Invoice Generated settings.
$settings_email_invoice_generated = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
$email_invoice_generated_enable   = $settings_email_invoice_generated['enable'];
$email_invoice_generated_subject  = $settings_email_invoice_generated['subject'];
$email_invoice_generated_body     = $settings_email_invoice_generated['body'];
$is_legacy_invoice_body           = ! empty( $settings_email_invoice_generated['is_legacy_body'] );

$email_invoice_generated_placeholders = WLSM_Email::invoice_generated_placeholders();
$recommended_invoice_subject = WLSM_M_Setting::get_default_invoice_generated_email_subject();
$recommended_invoice_body    = WLSM_M_Setting::get_default_invoice_generated_email_body();
$editor_invoice_body         = $is_legacy_invoice_body ? $recommended_invoice_body : $email_invoice_generated_body;
$editor_invoice_subject      = ( '' === trim( (string) $email_invoice_generated_subject ) || $is_legacy_invoice_body ) ? $recommended_invoice_subject : $email_invoice_generated_subject;
?>
<button type="button" class="mt-2 btn btn-block btn-primary" data-toggle="collapse" data-target="#wlsm_email_invoice_generated_fields" aria-expanded="true" aria-controls="wlsm_email_invoice_generated_fields">
	<?php esc_html_e( 'Invoice Generated Email Template', 'school-management' ); ?>
</button>

<div class="collapse border border-top-0 border-primary p-3" id="wlsm_email_invoice_generated_fields">

	<div class="alert alert-warning mb-3">
		<?php esc_html_e( 'Automatic invoice emails are disabled when invoices are created. Use the Send action on Fee Invoices to email a new invoice manually. This template is for invoice notification — not outstanding balance reminders (use Outstanding Fee Reminder template for those).', 'school-management' ); ?>
	</div>

	<?php
	?>
	<?php if ( $is_legacy_invoice_body ) { ?>
	<div class="alert alert-warning">
		<strong><?php esc_html_e( 'Recommended template loaded:', 'school-management' ); ?></strong>
		<?php esc_html_e( 'The editor below shows the recommended invoice email with school logo. Click Save at the bottom of Settings to store it.', 'school-management' ); ?>
	</div>
	<?php } ?>
	<div class="wlsm_email_template wlsm_email_invoice_generated">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_invoice_generated_enable" class="wlsm-font-bold">
					<?php esc_html_e( 'Invoice Generated Email', 'school-management' ); ?>:
				</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<label for="wlsm_email_invoice_generated_enable" class="wlsm-font-bold">
						<input <?php checked( $email_invoice_generated_enable, true, true ); ?> type="checkbox" name="email_invoice_generated_enable" id="wlsm_email_invoice_generated_enable" value="1">
						<?php esc_html_e( 'Enable', 'school-management' ); ?>
					</label>
				</div>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_invoice_generated mb-3">
		<div class="row">
			<div class="col-md-12">
				<span class="wlsm-font-bold text-dark"><?php esc_html_e( 'You can use the following variables:', 'school-management' ); ?></span>
				<div class="row">
					<?php foreach ( $email_invoice_generated_placeholders as $key => $value ) { ?>
					<div class="col-sm-6 col-md-3 pb-1 pt-1 border">
						<span class="wlsm-font-bold text-secondary"><?php echo esc_html( $value ); ?></span>
						<br>
						<span><?php echo esc_html( $key ); ?></span>
					</div>
					<?php } ?>
				</div>
				<p class="text-muted small mt-2 mb-0">
					<?php esc_html_e( 'Recommended subject:', 'school-management' ); ?>
					<code><?php echo esc_html( $recommended_invoice_subject ); ?></code>
				</p>
				<details class="mt-2">
					<summary class="text-primary" style="cursor: pointer;"><?php esc_html_e( 'Copy recommended HTML body', 'school-management' ); ?></summary>
					<textarea class="form-control mt-2" rows="12" readonly onclick="this.select();"><?php echo esc_textarea( $recommended_invoice_body ); ?></textarea>
				</details>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_invoice_generated">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_invoice_generated_subject" class="wlsm-font-bold"><?php esc_html_e( 'Email Subject', 'school-management' ); ?>:</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<input name="email_invoice_generated_subject" type="text" id="wlsm_email_invoice_generated_subject" value="<?php echo esc_attr( $editor_invoice_subject ); ?>" class="form-control" placeholder="<?php echo esc_attr( $recommended_invoice_subject ); ?>">
				</div>
			</div>
		</div>
	</div>

	<div class="wlsm_email_template wlsm_email_invoice_generated">
		<div class="row">
			<div class="col-md-3">
				<label for="wlsm_email_invoice_generated_body" class="wlsm-font-bold"><?php esc_html_e( 'Email Body', 'school-management' ); ?>:</label>
			</div>
			<div class="col-md-9">
				<div class="form-group">
					<?php
					$settings = array(
						'media_buttons' => false,
						'textarea_name' => 'email_invoice_generated_body',
						'textarea_rows' => 10,
						'wpautop'       => false,
					);
					wp_editor( wp_kses_post( stripslashes( $editor_invoice_body ) ), 'wlsm_email_invoice_generated_body', $settings );
					?>
					<p class="text-muted small mt-2 mb-0">
						<?php esc_html_e( 'Includes [SCHOOL_LOGO_URL], invoice details, and optional [FEE_ITEMS_BREAKDOWN]. Save Settings to apply.', 'school-management' ); ?>
					</p>
				</div>
			</div>
		</div>
	</div>

	<?php
	$email_template = 'invoice_generated';
	require WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/settings/email-templates/test_email.php';
	?>

</div>
