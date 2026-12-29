<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$school_id = $current_school['id'];
$counts = WLSM_M_Staff_Inventory::dashboard_counts( $school_id );

$cards = array(
	array(
		'count' => $counts['active_items'],
		'label' => __( 'Active Items', 'school-management' ),
		'url'   => admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INV_ITEMS ),
		'icon'  => 'fa-boxes',
		'class' => '',
		'menu'  => 'items',
	),
	array(
		'count' => $counts['active_assets'],
		'label' => __( 'Assets', 'school-management' ),
		'url'   => admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INV_ASSETS ),
		'icon'  => 'fa-laptop',
		'class' => '',
		'menu'  => 'assets',
	),
	array(
		'count' => $counts['low_stock'],
		'label' => __( 'Low Stock', 'school-management' ),
		'url'   => admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INV_REPORTS ),
		'icon'  => 'fa-exclamation-triangle',
		'class' => 'border-warning',
		'menu'  => 'reports',
	),
	array(
		'count' => $counts['open_pos'],
		'label' => __( 'Open Purchase Orders', 'school-management' ),
		'url'   => admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INV_PO ),
		'icon'  => 'fa-file-invoice',
		'class' => '',
		'menu'  => 'purchase_orders',
	),
	array(
		'count' => $counts['maintenance_due'],
		'label' => __( 'Maintenance Due (30d)', 'school-management' ),
		'url'   => admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INV_MAINTENANCE ),
		'icon'  => 'fa-tools',
		'class' => 'border-danger',
		'menu'  => 'maintenance',
	),
);
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading"><i class="fas fa-boxes"></i> <?php esc_html_e( 'Inventory Dashboard', 'school-management' ); ?></span>
		</div>
	</div>
</div>
<div class="row mt-1 wlsm-stats-blocks">
	<?php foreach ( $cards as $card ) {
		if ( ! WLSM_M_Staff_Inventory::is_menu_enabled( $school_id, $card['menu'] ) ) {
			continue;
		}
		?>
		<div class="col-md-4 col-lg-3">
			<a href="<?php echo esc_url( $card['url'] ); ?>" class="text-decoration-none" style="color: inherit;">
				<div class="wlsm-stats-block <?php echo esc_attr( $card['class'] ); ?>" style="cursor: pointer;">
					<i class="fas <?php echo esc_attr( $card['icon'] ); ?> wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html( $card['count'] ); ?></div>
					<div class="wlsm-stats-label"><?php echo esc_html( $card['label'] ); ?></div>
				</div>
			</a>
		</div>
	<?php } ?>
</div>
