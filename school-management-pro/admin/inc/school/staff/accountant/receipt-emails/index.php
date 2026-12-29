<?php
defined( 'ABSPATH' ) || die();

$school_id  = $current_school['id'];
$session_id = $current_session['ID'];
$page_url   = WLSM_M_Staff_Accountant::get_receipt_emails_page_url();
$nonce_action = 'receipt-emails';
$nonce        = wp_create_nonce( $nonce_action );

if ( ! current_user_can( 'administrator' ) ) {
	$current_user = WLSM_M_Role::can( 'assigned_class' );
	if ( $current_user ) {
		$role = $current_user['school']['role'];
	}
	if ( $current_user && 'admin' !== $role ) {
		$classes = WLSM_M_Staff_Class::fetch_class_by_section_id( $school_id, absint( $current_school['section_id'] ) );
	} else {
		$classes = WLSM_M_Staff_Class::fetch_classes( $school_id );
	}
} else {
	$classes = WLSM_M_Staff_Class::fetch_classes( $school_id );
}

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Helper.php';
$fee_terms = WLSM_Helper::fee_term_list();
unset( $fee_terms['all_terms'] );
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-2 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-receipt"></i>
				<?php esc_html_e( 'Receipt Emails', 'school-management' ); ?>
			</span>
		</div>
		<div class="alert alert-info">
			<?php esc_html_e( 'Use this page to email payment receipts manually. Students who share the same student email address are grouped as one family. Filter by class, section, and term, then use Preview / Send (top buttons) to email all children together, or use Preview / Send on an individual child in the table below. Only payments from the current session are included.', 'school-management' ); ?>
		</div>

		<div class="wlsm-students-block wlsm-form-section">
			<div class="row">
				<div class="col-md-12">
					<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-receipt-emails-form" class="mb-3">
						<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">

						<div class="form-row align-items-end">
							<div class="form-group col-md-2">
								<label for="wlsm_class" class="wlsm-font-bold">
									<?php esc_html_e( 'Class', 'school-management' ); ?>:
								</label>
								<select name="class_id" class="form-control selectpicker" data-nonce="<?php echo esc_attr( wp_create_nonce( 'get-class-sections' ) ); ?>" id="wlsm_class" data-live-search="true">
									<option value=""><?php esc_html_e( 'All Classes', 'school-management' ); ?></option>
									<?php foreach ( $classes as $class ) { ?>
									<option value="<?php echo esc_attr( $class->ID ); ?>">
										<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
									</option>
									<?php } ?>
								</select>
							</div>
							<div class="form-group col-md-2">
								<label for="wlsm_section" class="wlsm-font-bold">
									<?php esc_html_e( 'Section', 'school-management' ); ?>:
								</label>
								<select name="section_id" class="form-control selectpicker" id="wlsm_section" data-live-search="true" title="<?php esc_attr_e( 'All Sections', 'school-management' ); ?>" data-all-sections="1">
								</select>
							</div>
							<div class="form-group col-md-2">
								<label for="wlsm_receipt_email_term" class="wlsm-font-bold">
									<?php esc_html_e( 'Term', 'school-management' ); ?>:
								</label>
								<select name="term" class="form-control selectpicker" id="wlsm_receipt_email_term" data-live-search="true" title="<?php esc_attr_e( 'All Terms', 'school-management' ); ?>">
									<option value=""><?php esc_html_e( 'All Terms', 'school-management' ); ?></option>
									<?php foreach ( $fee_terms as $key => $value ) { ?>
									<option value="<?php echo esc_attr( $key ); ?>">
										<?php echo esc_html( $value ); ?>
									</option>
									<?php } ?>
								</select>
							</div>
							<div class="form-group col-md-4">
								<label for="wlsm_receipt_email_search" class="wlsm-font-bold">
									<?php esc_html_e( 'Search by Student Email', 'school-management' ); ?>:
								</label>
								<input type="email" name="student_email" class="form-control" id="wlsm_receipt_email_search" placeholder="<?php esc_attr_e( 'student@example.com', 'school-management' ); ?>">
							</div>
							<div class="form-group col-md-2">
								<button type="button" class="btn btn-sm btn-outline-primary btn-block" id="wlsm-search-receipt-email-btn">
									<i class="fas fa-search"></i>
									<?php esc_html_e( 'Search Family', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<div class="form-row">
							<div class="form-group col-md-12">
								<button type="button" class="btn btn-sm btn-outline-secondary" id="wlsm-list-all-receipt-emails-btn">
									<i class="fas fa-list"></i>
									<?php esc_html_e( 'List All Families', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-info" id="wlsm-preview-receipt-email-btn" style="display: none;">
									<i class="fas fa-eye"></i>
									<?php esc_html_e( 'Preview Receipt Email', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-warning" id="wlsm-send-receipt-email-family-btn" style="display: none;">
									<i class="fas fa-paper-plane"></i>
									<?php esc_html_e( 'Send Receipt Email', 'school-management' ); ?>
								</button>
								<button type="button" class="btn btn-sm btn-outline-danger" id="wlsm-send-bulk-receipt-emails-btn">
									<i class="fas fa-mail-bulk"></i>
									<?php esc_html_e( 'Bulk Send to All Families', 'school-management' ); ?>
								</button>
							</div>
						</div>

						<input type="hidden" name="selected_email" id="wlsm_receipt_selected_email" value="">
						<input type="hidden" name="selected_student_id" id="wlsm_receipt_selected_student_id" value="">
					</form>

					<div id="wlsm-receipt-email-list-wrap" class="mt-3" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Families', 'school-management' ); ?></h6>
						<div id="wlsm-receipt-email-list-content"></div>
					</div>

					<div id="wlsm-receipt-email-preview-wrap" class="mt-4" style="display: none;">
						<h6 class="text-secondary border-bottom pb-1"><?php esc_html_e( 'Receipt Email Preview', 'school-management' ); ?></h6>
						<div id="wlsm-receipt-email-summary" class="alert alert-light border mb-2"></div>
						<div id="wlsm-receipt-email-preview-content" class="border p-3 bg-white" style="max-height: 480px; overflow: auto;"></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
