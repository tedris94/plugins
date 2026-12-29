<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Class.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ISSUES );
$school_id = $current_school['id'];
$session_id = $current_session['ID'];
$stores = WLSM_M_Staff_Inventory::get_stores( $school_id );
$items  = WLSM_M_Staff_Inventory::get_items( $school_id );
global $wpdb;
$staff = $wpdb->get_results( $wpdb->prepare( 'SELECT a.ID, a.name FROM ' . WLSM_ADMINS . ' as a INNER JOIN ' . WLSM_STAFF . ' as sf ON sf.ID = a.staff_id WHERE sf.school_id = %d ORDER BY a.name', $school_id ) );
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php esc_html_e( 'Issue Stock', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'View All', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-issue-form">
<?php $nonce = wp_create_nonce( 'add-inv-issue' ); ?>
<input type="hidden" name="add-inv-issue" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-save-inv-issue">
<div class="form-row">
<div class="form-group col-md-3"><label class="wlsm-font-bold"><?php esc_html_e( 'Issue To', 'school-management' ); ?></label>
<select name="issue_to_type" id="wlsm_issue_to_type" class="form-control"><option value="staff"><?php esc_html_e( 'Staff', 'school-management' ); ?></option><option value="student"><?php esc_html_e( 'Student', 'school-management' ); ?></option></select></div>
<div class="form-group col-md-3 wlsm-issue-staff"><label class="wlsm-font-bold"><?php esc_html_e( 'Staff', 'school-management' ); ?></label>
<select name="staff_id" class="form-control selectpicker" data-live-search="true"><option value=""><?php esc_html_e( 'Select', 'school-management' ); ?></option><?php foreach ( $staff as $st ) { ?><option value="<?php echo esc_attr( $st->ID ); ?>"><?php echo esc_html( $st->name ); ?></option><?php } ?></select></div>
<div class="form-group col-md-3 wlsm-issue-student d-none"><label class="wlsm-font-bold"><?php esc_html_e( 'Student ID', 'school-management' ); ?></label>
<input type="number" name="student_record_id" class="form-control" placeholder="<?php esc_attr_e( 'Student record ID', 'school-management' ); ?>"></div>
<div class="form-group col-md-3"><label class="wlsm-font-bold"><?php esc_html_e( 'Store', 'school-management' ); ?></label>
<select name="store_id" class="form-control"><?php foreach ( $stores as $s ) { ?><option value="<?php echo esc_attr( $s->ID ); ?>"><?php echo esc_html( $s->name ); ?></option><?php } ?></select></div>
</div>
<table class="table table-bordered" id="wlsm-issue-lines"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Qty', 'school-management' ); ?></th><th></th></tr></thead><tbody>
<tr><td><select name="item_id[]" class="form-control"><?php foreach ( $items as $it ) { ?><option value="<?php echo esc_attr( $it->ID ); ?>"><?php echo esc_html( $it->sku . ' - ' . $it->name ); ?></option><?php } ?></select></td>
<td><input type="number" step="0.01" name="qty[]" class="form-control" value="1"></td>
<td><button type="button" class="btn btn-sm btn-danger wlsm-remove-line">&times;</button></td></tr>
</tbody></table>
<button type="button" class="btn btn-sm btn-secondary" id="wlsm-add-issue-line"><?php esc_html_e( 'Add Line', 'school-management' ); ?></button>
<div class="form-group mt-2"><textarea name="notes" class="form-control" rows="2"></textarea></div>
<button type="submit" class="btn btn-primary" id="wlsm-save-inv-issue-btn"><?php esc_html_e( 'Issue', 'school-management' ); ?></button>
</form></div></div>
