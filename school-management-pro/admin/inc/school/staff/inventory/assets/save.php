<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ASSETS );
$school_id = $current_school['id'];
$row       = NULL;
$nonce_action = 'add-inv-asset';
$asset_tag = '';
$name = '';
$serial_no = '';
$category_id = '';
$store_id = '';
$asset_condition = '';
$purchase_date = '';
$purchase_cost = '';
$warranty_expiry = '';
$status = 'available';
$notes = '';
$categories = WLSM_M_Staff_Inventory::get_categories( $school_id );
$stores = WLSM_M_Staff_Inventory::get_stores( $school_id );

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id  = absint( $_GET['id'] );
	$row = WLSM_M_Staff_Inventory::fetch_asset( $school_id, $id );
	if ( $row ) {
		$nonce_action = 'edit-inv-asset-' . $row->ID;
		$asset_tag = $row->asset_tag;
		$name = $row->name;
		$serial_no = $row->serial_no;
		$category_id = $row->category_id;
		$store_id = $row->store_id;
		$asset_condition = $row->asset_condition;
		$purchase_date = $row->purchase_date;
		$purchase_cost = $row->purchase_cost;
		$warranty_expiry = $row->warranty_expiry;
		$status = $row->status;
		$notes = $row->notes;
	}
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php echo $row ? esc_html__( 'Edit', 'school-management' ) : esc_html__( 'Add New', 'school-management' ); ?>
					<?php esc_html_e( 'Asset Register', 'school-management' ); ?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-list"></i>&nbsp;<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-asset-form">
			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-inv-asset">
			<?php if ( $row ) { ?>
			<input type="hidden" name="asset_id" value="<?php echo esc_attr( $row->ID ); ?>">
			<?php } ?>
			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-6">
						<label for="wlsm_asset_tag" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Asset Tag', 'school-management' ); ?>:
						</label>
						<input type="text" name="asset_tag" class="form-control" id="wlsm_asset_tag" value="<?php echo esc_attr( $asset_tag ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_name" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Name', 'school-management' ); ?>:
						</label>
						<input type="text" name="name" class="form-control" id="wlsm_name" value="<?php echo esc_attr( $name ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_serial_no" class="wlsm-font-bold">
							<?php esc_html_e( 'Serial Number', 'school-management' ); ?>:
						</label>
						<input type="text" name="serial_no" class="form-control" id="wlsm_serial_no" value="<?php echo esc_attr( $serial_no ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_category_id" class="wlsm-font-bold">
							<?php esc_html_e( 'Category', 'school-management' ); ?>:
						</label>
						<select name="category_id" class="form-control selectpicker" id="wlsm_category_id" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select', 'school-management' ); ?></option>
							<?php foreach ( $categories as $cat ) { ?>
							<option value="<?php echo esc_attr( $cat->ID ); ?>" <?php selected( $category_id, $cat->ID ); ?>><?php echo esc_html( $cat->name ); ?></option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_store_id" class="wlsm-font-bold">
							<?php esc_html_e( 'Store', 'school-management' ); ?>:
						</label>
						<select name="store_id" class="form-control selectpicker" id="wlsm_store_id" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select', 'school-management' ); ?></option>
							<?php foreach ( $stores as $st ) { ?>
							<option value="<?php echo esc_attr( $st->ID ); ?>" <?php selected( $store_id, $st->ID ); ?>><?php echo esc_html( $st->name ); ?></option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_asset_condition" class="wlsm-font-bold">
							<?php esc_html_e( 'Condition', 'school-management' ); ?>:
						</label>
						<input type="text" name="asset_condition" class="form-control" id="wlsm_asset_condition" value="<?php echo esc_attr( $asset_condition ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_purchase_date" class="wlsm-font-bold">
							<?php esc_html_e( 'Purchase Date', 'school-management' ); ?>:
						</label>
						<input type="text" name="purchase_date" class="form-control" id="wlsm_purchase_date" value="<?php echo esc_attr( $purchase_date ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_purchase_cost" class="wlsm-font-bold">
							<?php esc_html_e( 'Purchase Cost', 'school-management' ); ?>:
						</label>
						<input type="number" step="0.01" name="purchase_cost" class="form-control" id="wlsm_purchase_cost" value="<?php echo esc_attr( $purchase_cost ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_warranty_expiry" class="wlsm-font-bold">
							<?php esc_html_e( 'Warranty Expiry', 'school-management' ); ?>:
						</label>
						<input type="text" name="warranty_expiry" class="form-control" id="wlsm_warranty_expiry" value="<?php echo esc_attr( $warranty_expiry ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_status" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Status', 'school-management' ); ?>:
						</label>
						<select name="status" class="form-control" id="wlsm_status">
							<?php foreach ( WLSM_M_Staff_Inventory::asset_statuses() as $key => $label_text ) { ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label_text ); ?></option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-12">
						<label for="wlsm_notes" class="wlsm-font-bold">
							<?php esc_html_e( 'Notes', 'school-management' ); ?>:
						</label>
						<textarea name="notes" class="form-control" id="wlsm_notes" rows="3"><?php echo esc_textarea( $notes ); ?></textarea>
					</div>
				</div>
			</div>
			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-inv-asset-btn">
						<?php esc_html_e( 'Save', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
