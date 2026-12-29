<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ITEMS );
$can_add  = WLSM_M_Role::can( 'add_inventory' );
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-boxes"></i>
				<?php esc_html_e( 'Items', 'school-management' ); ?>
			</span>
			<span class="float-md-right">
				<?php if ( $can_add ) : ?>
				<a href="<?php echo esc_url( $page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-plus-square"></i>&nbsp;
					<?php esc_html_e( 'Add New', 'school-management' ); ?>
				</a>
				<?php endif; ?>
			</span>
		</div>
		<div class="wlsm-table-block">
			<table class="table table-hover table-bordered" id="wlsm-inv-items-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col"><?php esc_html_e( 'SKU', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Name', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Category', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Unit', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Reorder Level', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Unit Cost', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Sell Price', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Stock', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
