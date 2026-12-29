<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_SUPPLIERS );
$school_id = $current_school['id'];
$row       = NULL;
$nonce_action = 'add-inv-supplier';
$name = '';
$contact_person = '';
$phone = '';
$email = '';
$address = '';

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id  = absint( $_GET['id'] );
	$row = WLSM_M_Staff_Inventory::fetch_supplier( $school_id, $id );
	if ( $row ) {
		$nonce_action = 'edit-inv-supplier-' . $row->ID;
		$name = $row->name;
		$contact_person = $row->contact_person;
		$phone = $row->phone;
		$email = $row->email;
		$address = $row->address;
	}
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php echo $row ? esc_html__( 'Edit', 'school-management' ) : esc_html__( 'Add New', 'school-management' ); ?>
					<?php esc_html_e( 'Suppliers', 'school-management' ); ?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-list"></i>&nbsp;<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-supplier-form">
			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-inv-supplier">
			<?php if ( $row ) { ?>
			<input type="hidden" name="supplier_id" value="<?php echo esc_attr( $row->ID ); ?>">
			<?php } ?>
			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-6">
						<label for="wlsm_name" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Name', 'school-management' ); ?>:
						</label>
						<input type="text" name="name" class="form-control" id="wlsm_name" value="<?php echo esc_attr( $name ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_contact_person" class="wlsm-font-bold">
							<?php esc_html_e( 'Contact Person', 'school-management' ); ?>:
						</label>
						<input type="text" name="contact_person" class="form-control" id="wlsm_contact_person" value="<?php echo esc_attr( $contact_person ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_phone" class="wlsm-font-bold">
							<?php esc_html_e( 'Phone', 'school-management' ); ?>:
						</label>
						<input type="text" name="phone" class="form-control" id="wlsm_phone" value="<?php echo esc_attr( $phone ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_email" class="wlsm-font-bold">
							<?php esc_html_e( 'Email', 'school-management' ); ?>:
						</label>
						<input type="text" name="email" class="form-control" id="wlsm_email" value="<?php echo esc_attr( $email ); ?>">
					</div>
					<div class="form-group col-md-12">
						<label for="wlsm_address" class="wlsm-font-bold">
							<?php esc_html_e( 'Address', 'school-management' ); ?>:
						</label>
						<textarea name="address" class="form-control" id="wlsm_address" rows="3"><?php echo esc_textarea( $address ); ?></textarea>
					</div>
				</div>
			</div>
			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-inv-supplier-btn">
						<?php esc_html_e( 'Save', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
