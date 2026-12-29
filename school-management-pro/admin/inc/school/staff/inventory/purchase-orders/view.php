<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_PO );
$school_id = $current_school['id'];
$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$po = WLSM_M_Staff_Inventory::fetch_po( $school_id, $id );
if ( ! $po ) { echo '<div class="alert alert-danger">' . esc_html__( 'Not found.', 'school-management' ) . '</div>'; return; }
$lines = WLSM_M_Staff_Inventory::get_po_items( $po->ID );
$statuses = WLSM_M_Staff_Inventory::po_statuses();
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php echo esc_html( $po->po_number ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'Back', 'school-management' ); ?></a></span></div>
<p><strong><?php esc_html_e( 'Supplier', 'school-management' ); ?>:</strong> <?php echo esc_html( $po->supplier_name ); ?> |
<strong><?php esc_html_e( 'Store', 'school-management' ); ?>:</strong> <?php echo esc_html( $po->store_name ); ?> |
<strong><?php esc_html_e( 'Status', 'school-management' ); ?>:</strong> <?php echo esc_html( $statuses[ $po->status ] ?? $po->status ); ?></p>
<table class="table table-bordered"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Ordered', 'school-management' ); ?></th><th><?php esc_html_e( 'Received', 'school-management' ); ?></th><th><?php esc_html_e( 'Unit Cost', 'school-management' ); ?></th></tr></thead><tbody>
<?php foreach ( $lines as $l ) { ?><tr><td><?php echo esc_html( $l->sku . ' - ' . $l->item_name ); ?></td><td><?php echo esc_html( $l->qty_ordered ); ?></td><td><?php echo esc_html( $l->qty_received ); ?></td><td><?php echo esc_html( WLSM_Config::get_money_text( $l->unit_cost, $school_id ) ); ?></td></tr><?php } ?>
</tbody></table>
</div></div>
