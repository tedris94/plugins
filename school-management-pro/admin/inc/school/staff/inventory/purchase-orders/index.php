<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_PO );
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading"><i class="fas fa-file-invoice"></i> <?php esc_html_e( 'Purchase Orders', 'school-management' ); ?></span>
			<span class="float-md-right">
				<?php if ( WLSM_M_Role::can( 'create_purchase_order' ) ) : ?>
				<a href="<?php echo esc_url( $page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light"><i class="fas fa-plus-square"></i> <?php esc_html_e( 'New Purchase Order', 'school-management' ); ?></a>
				<?php endif; ?>
			</span>
		</div>
		<div class="wlsm-table-block">
			<table class="table table-hover table-bordered" id="wlsm-inv-po-table">
				<thead><tr class="text-white bg-primary">
						<th><?php esc_html_e( "PO Number", "school-management" ); ?></th>
						<th><?php esc_html_e( "Supplier", "school-management" ); ?></th>
						<th><?php esc_html_e( "Store", "school-management" ); ?></th>
						<th><?php esc_html_e( "Status", "school-management" ); ?></th>
						<th><?php esc_html_e( "Order Date", "school-management" ); ?></th>
						<th><?php esc_html_e( "Total", "school-management" ); ?></th>
						<th><?php esc_html_e( "Action", "school-management" ); ?></th>
				</tr></thead>
			</table>
		</div>
	</div>
</div>
