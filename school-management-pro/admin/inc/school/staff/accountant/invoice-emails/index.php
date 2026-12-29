<?php
defined( 'ABSPATH' ) || die();

$school_id    = $current_school['id'];
$session_id   = $current_session['ID'];
$page_url     = WLSM_M_Staff_Accountant::get_invoice_emails_page_url();
$nonce_action = 'invoice-emails';
$nonce        = wp_create_nonce( $nonce_action );
$can_edit_template = WLSM_M_Role::can( 'manage_settings' );
$invoice_settings = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
$invoice_placeholders = WLSM_Email::invoice_generated_placeholders();
$recommended_invoice_subject = WLSM_M_Setting::get_default_invoice_generated_email_subject();
$recommended_invoice_body = '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; line-height: 1.5; max-width: 640px;">'
	. '<div style="text-align: center; margin-bottom: 20px;">'
	. '<img src="[SCHOOL_LOGO_URL]" alt="[SCHOOL_NAME]" style="height: 70px; width: auto; margin-bottom: 12px;" />'
	. '<h2 style="margin: 0 0 8px; font-size: 20px;">[SCHOOL_NAME]</h2>'
	. '<h3 style="margin: 0 0 4px; font-size: 16px; font-weight: normal;">Fee Invoice Notification</h3>'
	. '<p style="margin: 0; color: #555;">Academic Session [SESSION]</p>'
	. '</div>'
	. '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">'
	. '<p style="margin: 0 0 12px;">Assalamu Alaikum Wa Rahmatullahi Wa Barakatuhu.</p>'
	. '<p style="margin: 0 0 16px;">Dear Parent/Guardian,</p>'
	. '<p style="margin: 0 0 16px;">Please find below the fee invoice(s) generated for your child(ren).</p>'
	. '[FEE_ITEMS_BREAKDOWN]'
	. '<p style="margin: 16px 0 0;">Thank you.<br><strong>[SCHOOL_NAME]</strong></p>'
	. '<p style="margin: 16px 0 0;">Payment proof may be sent to the School Cashier via WhatsApp: <strong>+234 811 705 9299</strong></p>'
	. '</div>';
$stored_invoice_body = $invoice_settings['body'];
$editor_invoice_body = ( ! empty( $invoice_settings['is_legacy_body'] ) || false === strpos( (string) $stored_invoice_body, '[FEE_ITEMS_BREAKDOWN]' ) ) ? $recommended_invoice_body : $stored_invoice_body;
$editor_invoice_subject = ( '' === trim( (string) $invoice_settings['subject'] ) || ! empty( $invoice_settings['is_legacy_body'] ) ) ? $recommended_invoice_subject : $invoice_settings['subject'];
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-2 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-file-invoice"></i>
				<?php esc_html_e( 'Invoice Emails', 'school-management' ); ?>
			</span>
		</div>
		<div class="alert alert-info">
			<?php esc_html_e( 'Automatic invoice emails are disabled. Use this page to email fee invoices manually. Students who share the same student email address are grouped as one family. Use Preview / Send (top buttons) to email all children in one message, or use Preview / Send on an individual child in the table below to email one student only. Only not-fully-paid invoices for the current session are included.', 'school-management' ); ?>
		</div>

		<?php if ( $can_edit_template ) { ?>
		<div class="wlsm-form-section mb-3">
			<button type="button" class="btn btn-outline-primary btn-block text-left" data-toggle="collapse" data-target="#wlsm-invoice-email-template-fields" aria-expanded="false" aria-controls="wlsm-invoice-email-template-fields">
				<i class="fas fa-edit"></i>
				<?php esc_html_e( 'Edit Invoice Generated Email Template', 'school-management' ); ?>
			</button>
			<div class="collapse border border-top-0 border-primary p-3" id="wlsm-invoice-email-template-fields">
				<form id="wlsm-invoice-email-template-form">
					<input type="hidden" name="save-invoice-email-template" value="<?php echo esc_attr( wp_create_nonce( 'save-invoice-email-template' ) ); ?>">
					<div class="form-group">
						<label for="wlsm_invoice_email_template_enable" class="wlsm-font-bold">
							<input <?php checked( $invoice_settings['enable'], true, true ); ?> type="checkbox" name="enable" id="wlsm_invoice_email_template_enable" value="1">
							<?php esc_html_e( 'Enable Invoice Generated Email', 'school-management' ); ?>
						</label>
					</div>
					<div class="form-group">
						<label for="wlsm_invoice_email_template_subject" class="wlsm-font-bold"><?php esc_html_e( 'Email Subject', 'school-management' ); ?>:</label>
						<input type="text" name="subject" id="wlsm_invoice_email_template_subject" class="form-control" value="<?php echo esc_attr( $editor_invoice_subject ); ?>" placeholder="<?php echo esc_attr( $recommended_invoice_subject ); ?>">
					</div>
					<div class="form-group">
						<label for="wlsm_invoice_email_template_body" class="wlsm-font-bold"><?php esc_html_e( 'Email Body', 'school-management' ); ?>:</label>
						<?php
						wp_editor(
							wp_kses_post( stripslashes( $editor_invoice_body ) ),
							'wlsm_invoice_email_template_body',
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
						<?php foreach ( $invoice_placeholders as $placeholder => $label ) { ?>
							<code class="mr-2"><?php echo esc_html( $placeholder ); ?></code>
						<?php } ?>
						<div><?php esc_html_e( 'Use [FEE_ITEMS_BREAKDOWN] where the invoice details table should appear.', 'school-management' ); ?></div>
					</div>
					<button type="submit" class="btn btn-primary" id="wlsm-save-invoice-email-template-btn">
						<i class="fas fa-save"></i>
						<?php esc_html_e( 'Save Template', 'school-management' ); ?>
					</button>
					<span id="wlsm-invoice-email-template-status" class="ml-2"></span>
				</form>
			</div>
		</div>
		<?php } ?>

		<div class="wlsm-students-block wlsm-form-section">
			<div class="row">
				<div class="col-md-12">
					<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-invoice-emails-form" class="mb-3">
						<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">

						<div class="form-row align-items-end">
							<div class="form-group col-md-5">
								<label for="wlsm_invoice_email_search" class="wlsm-font-bold">
									<?php esc_html_e( 'Search by Student Email', 'school-management' ); ?>:
								</label>
								<input type="email" name="student_email" class="form-control" id="wlsm_invoice_email_search" placeholder="<?php esc_attr_e( 'student@example.com', 'school-management' ); ?>">
							</div>
							<div class="form-group col-md-7">
								<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-search-invoice-email-btn">
									<i class="fas fa-search"></i>
									<?php esc_html_e( 'Search Family', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-secondary" id="wlsm-list-all-invoice-emails-btn">
									<i class="fas fa-list"></i>
									<?php esc_html_e( 'List All Families', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-info" id="wlsm-preview-invoice-email-btn" style="display: none;">
									<i class="fas fa-eye"></i>
									<?php esc_html_e( 'Preview Invoice Email', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-warning" id="wlsm-send-invoice-email-family-btn" style="display: none;">
									<i class="fas fa-paper-plane"></i>
									<?php esc_html_e( 'Send Invoice Email', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-danger" id="wlsm-send-bulk-invoice-emails-btn">
									<i class="fas fa-mail-bulk"></i>
									<?php esc_html_e( 'Bulk Send to All Families', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<input type="hidden" name="selected_email" id="wlsm_invoice_selected_email" value="">
						<input type="hidden" name="selected_student_id" id="wlsm_invoice_selected_student_id" value="">
					</form>

					<div id="wlsm-invoice-email-list-wrap" class="mt-3" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Families', 'school-management' ); ?></h6>
						<div id="wlsm-invoice-email-list-content"></div>
					</div>

					<div id="wlsm-invoice-email-preview-wrap" class="mt-4" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Invoice Email Preview', 'school-management' ); ?></h6>
						<div id="wlsm-invoice-email-summary" class="alert alert-light border mb-2"></div>
						<div id="wlsm-invoice-email-preview-content" class="border p-3 bg-white" style="max-height: 480px; overflow: auto;"></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
