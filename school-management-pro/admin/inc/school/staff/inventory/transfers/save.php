<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_TRANSFERS );
$school_id = $current_school['id'];
$stores = WLSM_M_Staff_Inventory::get_stores( $school_id );
$items  = WLSM_M_Staff_Inventory::get_items( $school_id );
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php esc_html_e( 'New Stock Transfer', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-transfer-form">
<?php $nonce = wp_create_nonce( 'add-inv-transfer' ); ?>
<input type="hidden" name="add-inv-transfer" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-save-inv-transfer">
<div class="form-row">
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'From Store', 'school-management' ); ?></label>
<select name="from_store_id" class="form-control"><?php foreach ( $stores as $s ) { ?><option value="<?php echo esc_attr( $s->ID ); ?>"><?php echo esc_html( $s->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'To Store', 'school-management' ); ?></label>
<select name="to_store_id" class="form-control"><?php foreach ( $stores as $s ) { ?><option value="<?php echo esc_attr( $s->ID ); ?>"><?php echo esc_html( $s->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Date', 'school-management' ); ?></label><input type="text" name="transfer_date" id="wlsm_transfer_date" class="form-control"></div>
</div>
<table class="table table-bordered" id="wlsm-transfer-lines"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty', 'school-management' ); ?></th><th></th></tr></thead><tbody>
<tr><td><select name="item_id[]" class="form-control"><?php foreach ( $items as $it ) { ?><option value="<?php echo esc_attr( $it->ID ); ?>"><?php echo esc_html( $it->sku . ' - ' . $it->name ); ?></option><?php } ?></select></td>
<td><input type="number" step="0.01" name="qty[]" class="form-control" value="1"></td>
<td><button type="button" class="btn btn-sm btn-danger wlsm-remove-line">&times;</button></td></tr>
</tbody></table>
<button type="button" class="btn btn-sm btn-secondary wlsm-add-line" data-target="#wlsm-transfer-lines"><?php esc_html_e( 'Add Line', 'school-management' ); ?></button>
<div class="form-group mt-2"><textarea name="notes" class="form-control" rows="2" placeholder="<?php esc_attr_e( 'Notes', 'school-management' ); ?>"></textarea></div>
<button type="submit" class="btn btn-primary" id="wlsm-save-inv-transfer-btn"><?php esc_html_e( 'Transfer', 'school-management' ); ?></button>
</form></div></div>
