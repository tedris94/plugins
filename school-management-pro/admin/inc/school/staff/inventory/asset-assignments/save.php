<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ASSIGNMENTS );
$school_id = $current_school['id'];
global $wpdb;
$assets = $wpdb->get_results( $wpdb->prepare( 'SELECT ID, asset_tag, name FROM ' . WLSM_INV_ASSETS . ' WHERE school_id = %d AND status = "available" ORDER BY name', $school_id ) );
$staff = $wpdb->get_results( $wpdb->prepare( 'SELECT a.ID, a.name FROM ' . WLSM_ADMINS . ' as a INNER JOIN ' . WLSM_STAFF . ' as sf ON sf.ID = a.staff_id WHERE sf.school_id = %d ORDER BY a.name', $school_id ) );
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php esc_html_e( 'Assign Asset', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-assignment-form">
<?php $nonce = wp_create_nonce( 'add-inv-assignment' ); ?>
<input type="hidden" name="add-inv-assignment" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-save-inv-assignment">
<div class="form-row">
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Asset', 'school-management' ); ?></label>
<select name="asset_id" class="form-control selectpicker" data-live-search="true"><?php foreach ( $assets as $a ) { ?><option value="<?php echo esc_attr( $a->ID ); ?>"><?php echo esc_html( $a->asset_tag . ' - ' . $a->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4"><label class="wlsm-font-bold"><?php esc_html_e( 'Assignee Type', 'school-management' ); ?></label>
<select name="assignee_type" id="wlsm_assignee_type" class="form-control"><option value="staff"><?php esc_html_e( 'Staff', 'school-management' ); ?></option><option value="location"><?php esc_html_e( 'Location / Department', 'school-management' ); ?></option></select></div>
<div class="form-group col-md-4 wlsm-assign-staff"><label class="wlsm-font-bold"><?php esc_html_e( 'Staff', 'school-management' ); ?></label>
<select name="staff_id" class="form-control selectpicker" data-live-search="true"><?php foreach ( $staff as $st ) { ?><option value="<?php echo esc_attr( $st->ID ); ?>"><?php echo esc_html( $st->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-4 wlsm-assign-location d-none"><label class="wlsm-font-bold"><?php esc_html_e( 'Location', 'school-management' ); ?></label>
<input type="text" name="location_label" class="form-control"></div>
</div>
<div class="form-group"><textarea name="notes" class="form-control" rows="2"></textarea></div>
<button type="submit" class="btn btn-primary" id="wlsm-save-inv-assignment-btn"><?php esc_html_e( 'Assign', 'school-management' ); ?></button>
</form></div></div>
