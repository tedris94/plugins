<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ASSETS );
$can_add  = WLSM_M_Role::can( 'manage_assets' );
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-desktop"></i>
				<?php esc_html_e( 'Asset Register', 'school-management' ); ?>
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
			<table class="table table-hover table-bordered" id="wlsm-inv-assets-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col"><?php esc_html_e( 'Asset Tag', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Name', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Serial', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Store', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Condition', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Purchase Cost', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
