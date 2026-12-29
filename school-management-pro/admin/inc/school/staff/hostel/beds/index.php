<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Transport.php';

$beds_page_url = WLSM_M_Staff_Transport::get_beds_page_url();
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-bed"></i>
				<?php esc_html_e( 'Beds', 'school-management' ); ?>
			</span>
			<span class="float-md-right">
			<?php if ( WLSM_M_Role::can( 'add_hostel' ) ) : ?>
				<a href="<?php echo esc_url( $beds_page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-plus-square"></i>&nbsp;
					<?php echo esc_html__( 'Add New Bed', 'school-management' ); ?>
				</a>
			<?php endif; ?>
			</span>
		</div>
		<div class="wlsm-table-block">
			<table class="table table-hover table-bordered" id="wlsm-beds-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'ID', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Bed Label', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Room', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Hostel', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
