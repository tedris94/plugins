<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_GR );
$school_id = $current_school['id'];
global $wpdb;
$pos = $wpdb->get_results( $wpdb->prepare(
	'SELECT po.ID, po.po_number, su.name AS supplier_name FROM ' . WLSM_INV_PURCHASE_ORDERS . ' po
	LEFT JOIN ' . WLSM_INV_SUPPLIERS . ' su ON su.ID = po.supplier_id
	WHERE po.school_id = %d AND po.status IN ("approved","partial") ORDER BY po.ID DESC',
	$school_id
) );
$selected_po = isset( $_GET['po_id'] ) ? absint( $_GET['po_id'] ) : 0;
$po_items = $selected_po ? WLSM_M_Staff_Inventory::get_po_items( $selected_po ) : array();
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block">
	<span class="wlsm-section-heading"><?php esc_html_e( 'Receive Goods', 'school-management' ); ?></span>
	<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span>
</div>
<form method="get" class="mb-3">
	<input type="hidden" name="page" value="<?php echo esc_attr( WLSM_MENU_STAFF_INV_GR ); ?>">
	<input type="hidden" name="action" value="save">
	<label><?php esc_html_e( 'Purchase Order', 'school-management' ); ?></label>
	<select name="po_id" class="form-control" onchange="this.form.submit()">
		<option value=""><?php esc_html_e( 'Select PO', 'school-management' ); ?></option>
		<?php foreach ( $pos as $p ) { ?>
		<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( $selected_po, $p->ID ); ?>><?php echo esc_html( $p->po_number . ' - ' . $p->supplier_name ); ?></option>
		<?php } ?>
	</select>
</form>
<?php if ( $selected_po && $po_items ) { ?>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-gr-form">
	<?php $nonce = wp_create_nonce( 'add-inv-gr' ); ?>
	<input type="hidden" name="add-inv-gr" value="<?php echo esc_attr( $nonce ); ?>">
	<input type="hidden" name="action" value="wlsm-save-inv-gr">
	<input type="hidden" name="po_id" value="<?php echo esc_attr( $selected_po ); ?>">
	<div class="form-group"><label><?php esc_html_e( 'Receipt Date', 'school-management' ); ?></label><input type="text" name="receipt_date" id="wlsm_gr_date" class="form-control"></div>
	<table class="table table-bordered"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Ordered', 'school-management' ); ?></th><th><?php esc_html_e( 'Already Received', 'school-management' ); ?></th><th><?php esc_html_e( 'Receive Now', 'school-management' ); ?></th></tr></thead><tbody>
	<?php foreach ( $po_items as $line ) {
		$rem = floatval( $line->qty_ordered ) - floatval( $line->qty_received );
		if ( $rem <= 0 ) { continue; }
		?>
		<tr>
			<td><?php echo esc_html( $line->sku . ' - ' . $line->item_name ); ?></td>
			<td><?php echo esc_html( $line->qty_ordered ); ?></td>
			<td><?php echo esc_html( $line->qty_received ); ?></td>
			<td><input type="number" step="0.01" max="<?php echo esc_attr( $rem ); ?>" name="qty_received[<?php echo esc_attr( $line->ID ); ?>]" class="form-control" value="<?php echo esc_attr( $rem ); ?>"></td>
		</tr>
	<?php } ?>
	</tbody></table>
	<div class="form-group"><label><?php esc_html_e( 'Notes', 'school-management' ); ?></label><textarea name="notes" class="form-control" rows="2"></textarea></div>
	<button type="submit" class="btn btn-primary" id="wlsm-save-inv-gr-btn"><?php esc_html_e( 'Post Receipt', 'school-management' ); ?></button>
</form>
<?php } ?>
</div></div>
