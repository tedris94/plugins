<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ITEMS );
$school_id = $current_school['id'];
$row       = NULL;
$nonce_action = 'add-inv-item';
$sku = '';
$name = '';
$category_id = '';
$unit = 'pcs';
$reorder_level = '';
$unit_cost = '';
$sell_price = '';
$is_active = 0;
$description = '';
$categories = WLSM_M_Staff_Inventory::get_categories( $school_id );

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id  = absint( $_GET['id'] );
	$row = WLSM_M_Staff_Inventory::fetch_item( $school_id, $id );
	if ( $row ) {
		$nonce_action = 'edit-inv-item-' . $row->ID;
		$sku = $row->sku;
		$name = $row->name;
		$category_id = $row->category_id;
		$unit = $row->unit;
		$reorder_level = $row->reorder_level;
		$unit_cost = $row->unit_cost;
		$sell_price = $row->sell_price;
		$is_active = $row->is_active;
		$description = $row->description;
	}
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php echo $row ? esc_html__( 'Edit', 'school-management' ) : esc_html__( 'Add New', 'school-management' ); ?>
					<?php esc_html_e( 'Items', 'school-management' ); ?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-list"></i>&nbsp;<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-item-form">
			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-inv-item">
			<?php if ( $row ) { ?>
			<input type="hidden" name="item_id" value="<?php echo esc_attr( $row->ID ); ?>">
			<?php } ?>
			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-6">
						<label for="wlsm_sku" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'SKU', 'school-management' ); ?>:
						</label>
						<input type="text" name="sku" class="form-control" id="wlsm_sku" value="<?php echo esc_attr( $sku ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_name" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Name', 'school-management' ); ?>:
						</label>
						<input type="text" name="name" class="form-control" id="wlsm_name" value="<?php echo esc_attr( $name ); ?>">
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
						<label for="wlsm_unit" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Unit', 'school-management' ); ?>:
						</label>
						<input type="text" name="unit" class="form-control" id="wlsm_unit" value="<?php echo esc_attr( $unit ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_reorder_level" class="wlsm-font-bold">
							<?php esc_html_e( 'Reorder Level', 'school-management' ); ?>:
						</label>
						<input type="number" step="0.01" name="reorder_level" class="form-control" id="wlsm_reorder_level" value="<?php echo esc_attr( $reorder_level ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_unit_cost" class="wlsm-font-bold">
							<?php esc_html_e( 'Unit Cost', 'school-management' ); ?>:
						</label>
						<input type="number" step="0.01" name="unit_cost" class="form-control" id="wlsm_unit_cost" value="<?php echo esc_attr( $unit_cost ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_sell_price" class="wlsm-font-bold">
							<?php esc_html_e( 'Sell Price', 'school-management' ); ?>:
						</label>
						<input type="number" step="0.01" name="sell_price" class="form-control" id="wlsm_sell_price" value="<?php echo esc_attr( $sell_price ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label class="wlsm-font-bold d-block"><?php esc_html_e( 'Active', 'school-management' ); ?></label>
						<input type="checkbox" name="is_active" id="wlsm_is_active" value="1" <?php checked( $is_active, 1 ); ?>>
					</div>
					<div class="form-group col-md-12">
						<label for="wlsm_description" class="wlsm-font-bold">
							<?php esc_html_e( 'Description', 'school-management' ); ?>:
						</label>
						<textarea name="description" class="form-control" id="wlsm_description" rows="3"><?php echo esc_textarea( $description ); ?></textarea>
					</div>
				</div>
			</div>
			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-inv-item-btn">
						<?php esc_html_e( 'Save', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
