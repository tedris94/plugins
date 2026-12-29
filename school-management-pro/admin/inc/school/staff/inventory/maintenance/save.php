<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_MAINTENANCE );
$school_id = $current_school['id'];
global $wpdb;
$row = NULL;
$nonce_action = 'add-inv-maintenance';
$asset_id = 0; $service_date = $vendor = $cost = $description = $next_due_date = '';
$assets = $wpdb->get_results( $wpdb->prepare( 'SELECT ID, asset_tag, name FROM ' . WLSM_INV_ASSETS . ' WHERE school_id = %d AND status != "disposed" ORDER BY name', $school_id ) );
if ( isset( $_GET['id'] ) && absint( $_GET['id'] ) ) {
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_INV_ASSET_MAINTENANCE . ' WHERE school_id = %d AND ID = %d', $school_id, absint( $_GET['id'] ) ) );
	if ( $row ) {
		$nonce_action = 'edit-inv-maintenance-' . $row->ID;
		$asset_id = $row->asset_id; $vendor = $row->vendor; $cost = $row->cost; $description = $row->description;
		$service_date = $row->service_date ? WLSM_Config::get_date_text( $row->service_date ) : '';
		$next_due_date = $row->next_due_date ? WLSM_Config::get_date_text( $row->next_due_date ) : '';
	}
}
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php echo $row ? esc_html__( 'Edit Maintenance', 'school-management' ) : esc_html__( 'Add Maintenance', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-maintenance-form">
<?php $nonce = wp_create_nonce( $nonce_action ); ?>
<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-save-inv-maintenance">
<?php if ( $row ) { ?><input type="hidden" name="maintenance_id" value="<?php echo esc_attr( $row->ID ); ?>"><?php } ?>
<div class="form-row">
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Asset', 'school-management' ); ?></label>
<select name="asset_id" class="form-control selectpicker" data-live-search="true"><?php foreach ( $assets as $a ) { ?><option value="<?php echo esc_attr( $a->ID ); ?>" <?php selected( $asset_id, $a->ID ); ?>><?php echo esc_html( $a->asset_tag . ' - ' . $a->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Service Date', 'school-management' ); ?></label><input type="text" name="service_date" id="wlsm_maint_date" class="form-control" value="<?php echo esc_attr( $service_date ); ?>"></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Next Due', 'school-management' ); ?></label><input type="text" name="next_due_date" id="wlsm_maint_next" class="form-control" value="<?php echo esc_attr( $next_due_date ); ?>"></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Vendor', 'school-management' ); ?></label><input type="text" name="vendor" class="form-control" value="<?php echo esc_attr( $vendor ); ?>"></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Cost', 'school-management' ); ?></label><input type="number" step="0.01" name="cost" class="form-control" value="<?php echo esc_attr( $cost ); ?>"></div>
</div>
<div class="form-group"><textarea name="description" class="form-control" rows="3"><?php echo esc_textarea( $description ); ?></textarea></div>
<button type="submit" class="btn btn-primary" id="wlsm-save-inv-maintenance-btn"><?php esc_html_e( 'Save', 'school-management' ); ?></button>
</form></div></div>
