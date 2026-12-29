<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_PO );
$school_id = $current_school['id'];
$po = NULL; $nonce_action = 'add-inv-po';
$supplier_id = $store_id = 0; $order_date = $expected_date = $notes = ''; $po_items = array();
$suppliers = WLSM_M_Staff_Inventory::get_suppliers( $school_id );
$stores = WLSM_M_Staff_Inventory::get_stores( $school_id );
$items = WLSM_M_Staff_Inventory::get_items( $school_id );
if ( isset( $_GET['id'] ) && absint( $_GET['id'] ) ) {
	$po = WLSM_M_Staff_Inventory::fetch_po( $school_id, absint( $_GET['id'] ) );
	if ( $po ) {
		$nonce_action = 'edit-inv-po-' . $po->ID;
		$supplier_id = $po->supplier_id; $store_id = $po->store_id; $notes = $po->notes;
		$order_date = $po->order_date ? WLSM_Config::get_date_text( $po->order_date ) : '';
		$expected_date = $po->expected_date ? WLSM_Config::get_date_text( $po->expected_date ) : '';
		$po_items = WLSM_M_Staff_Inventory::get_po_items( $po->ID );
	}
}
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php echo $po ? esc_html__( 'Edit Purchase Order', 'school-management' ) : esc_html__( 'New Purchase Order', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-po-form">
<?php $nonce = wp_create_nonce( $nonce_action ); ?>
<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-save-inv-po">
<?php if ( $po ) { ?><input type="hidden" name="po_id" value="<?php echo esc_attr( $po->ID ); ?>"><?php } ?>
<div class="wlsm-form-section"><div class="form-row">
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Supplier', 'school-management' ); ?></label>
<select name="supplier_id" class="form-control selectpicker" data-live-search="true"><?php foreach ( $suppliers as $s ) { ?><option value="<?php echo esc_attr( $s->ID ); ?>" <?php selected( $supplier_id, $s->ID ); ?>><?php echo esc_html( $s->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Store', 'school-management' ); ?></label>
<select name="store_id" class="form-control selectpicker" data-live-search="true"><?php foreach ( $stores as $s ) { ?><option value="<?php echo esc_attr( $s->ID ); ?>" <?php selected( $store_id, $s->ID ); ?>><?php echo esc_html( $s->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-2"><label class="wlsm-font-bold"><?php esc_html_e( 'Order Date', 'school-management' ); ?></label><input type="text" name="order_date" class="form-control" id="wlsm_po_order_date" value="<?php echo esc_attr( $order_date ); ?>"></div>
<div class="form-group col-md-2"><label class="wlsm-font-bold"><?php esc_html_e( 'Expected', 'school-management' ); ?></label><input type="text" name="expected_date" class="form-control" id="wlsm_po_expected_date" value="<?php echo esc_attr( $expected_date ); ?>"></div>
</div>
<table class="table table-bordered" id="wlsm-po-lines"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty', 'school-management' ); ?></th><th><?php esc_html_e( 'Unit Cost', 'school-management' ); ?></th><th></th></tr></thead><tbody>
<?php if ( $po_items ) { foreach ( $po_items as $line ) { ?>
<tr>
<td><select name="item_id[]" class="form-control"><?php foreach ( $items as $it ) { ?><option value="<?php echo esc_attr( $it->ID ); ?>" <?php selected( $line->item_id, $it->ID ); ?>><?php echo esc_html( $it->sku . ' - ' . $it->name ); ?></option><?php } ?></select></td>
<td><input type="number" step="0.01" name="qty[]" class="form-control" value="<?php echo esc_attr( $line->qty_ordered ); ?>"></td>
<td><input type="number" step="0.01" name="unit_cost[]" class="form-control" value="<?php echo esc_attr( $line->unit_cost ); ?>"></td>
<td><button type="button" class="btn btn-sm btn-danger wlsm-remove-line">&times;</button></td>
</tr>
<?php } } else { ?>
<tr>
<td><select name="item_id[]" class="form-control"><?php foreach ( $items as $it ) { ?><option value="<?php echo esc_attr( $it->ID ); ?>"><?php echo esc_html( $it->sku . ' - ' . $it->name ); ?></option><?php } ?></select></td>
<td><input type="number" step="0.01" name="qty[]" class="form-control" value="1"></td>
<td><input type="number" step="0.01" name="unit_cost[]" class="form-control" value="0"></td>
<td><button type="button" class="btn btn-sm btn-danger wlsm-remove-line">&times;</button></td>
</tr>
<?php } ?>
</tbody></table>
<button type="button" class="btn btn-sm btn-secondary" id="wlsm-add-po-line"><?php esc_html_e( 'Add Line', 'school-management' ); ?></button>
<div class="form-group mt-2"><label class="wlsm-font-bold"><?php esc_html_e( 'Notes', 'school-management' ); ?></label><textarea name="notes" class="form-control" rows="2"><?php echo esc_textarea( $notes ); ?></textarea></div>
</div>
<div class="text-center mt-2"><button type="submit" class="btn btn-primary" id="wlsm-save-inv-po-btn"><?php esc_html_e( 'Save', 'school-management' ); ?></button></div>
</form></div></div>
