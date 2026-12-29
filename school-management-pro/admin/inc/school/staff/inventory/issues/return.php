<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ISSUES );
$school_id = $current_school['id'];
global $wpdb;
$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$issue = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_INV_ISSUES . ' WHERE school_id = %d AND ID = %d', $school_id, $id ) );
if ( ! $issue ) { echo '<div class="alert alert-danger">' . esc_html__( 'Not found.', 'school-management' ) . '</div>'; return; }
$items = $wpdb->get_results( $wpdb->prepare(
	'SELECT ii.*, i.name, i.sku FROM ' . WLSM_INV_ISSUE_ITEMS . ' ii LEFT JOIN ' . WLSM_INV_ITEMS . ' i ON i.ID = ii.item_id WHERE ii.issue_id = %d',
	$id
) );
?>
<div class="row"><div class="col-md-12">
<div class="mt-3 text-center wlsm-section-heading-block"><span class="wlsm-section-heading"><?php esc_html_e( 'Return Stock', 'school-management' ); ?></span>
<span class="float-md-right"><a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'Back', 'school-management' ); ?></a></span></div>
<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-return-inv-issue-form">
<?php $nonce = wp_create_nonce( 'return-inv-issue-' . $id ); ?>
<input type="hidden" name="return-inv-issue-<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
<input type="hidden" name="action" value="wlsm-return-inv-issue">
<input type="hidden" name="issue_id" value="<?php echo esc_attr( $id ); ?>">
<table class="table table-bordered"><thead><tr><th><?php esc_html_e( 'Item', 'school-management' ); ?></th><th><?php esc_html_e( 'Issued', 'school-management' ); ?></th><th><?php esc_html_e( 'Already Returned', 'school-management' ); ?></th><th><?php esc_html_e( 'Return Now', 'school-management' ); ?></th></tr></thead><tbody>
<?php foreach ( $items as $line ) {
	$rem = floatval( $line->qty_issued ) - floatval( $line->qty_returned );
	?>
	<tr>
		<td><?php echo esc_html( $line->sku . ' - ' . $line->name ); ?></td>
		<td><?php echo esc_html( $line->qty_issued ); ?></td>
		<td><?php echo esc_html( $line->qty_returned ); ?></td>
		<td><?php if ( $rem > 0 ) { ?><input type="number" step="0.01" max="<?php echo esc_attr( $rem ); ?>" name="qty_returned[<?php echo esc_attr( $line->ID ); ?>]" class="form-control" value="<?php echo esc_attr( $rem ); ?>"><?php } else { echo '-'; } ?></td>
	</tr>
<?php } ?>
</tbody></table>
<button type="submit" class="btn btn-primary" id="wlsm-return-inv-issue-btn"><?php esc_html_e( 'Record Return', 'school-management' ); ?></button>
</form></div></div>
