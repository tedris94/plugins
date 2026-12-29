<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$page_url  = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_CATEGORIES );
$school_id = $current_school['id'];
$row       = NULL;
$nonce_action = 'add-inv-category';
$name = '';
$type = 'both';

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id  = absint( $_GET['id'] );
	$row = WLSM_M_Staff_Inventory::fetch_category( $school_id, $id );
	if ( $row ) {
		$nonce_action = 'edit-inv-category-' . $row->ID;
		$name = $row->name;
		$type = $row->type;
	}
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php echo $row ? esc_html__( 'Edit', 'school-management' ) : esc_html__( 'Add New', 'school-management' ); ?>
					<?php esc_html_e( 'Categories', 'school-management' ); ?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-list"></i>&nbsp;<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-inv-category-form">
			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-inv-category">
			<?php if ( $row ) { ?>
			<input type="hidden" name="category_id" value="<?php echo esc_attr( $row->ID ); ?>">
			<?php } ?>
			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-6">
						<label for="wlsm_name" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Name', 'school-management' ); ?>:
						</label>
						<input type="text" name="name" class="form-control" id="wlsm_name" value="<?php echo esc_attr( $name ); ?>">
					</div>
					<div class="form-group col-md-6">
						<label for="wlsm_type" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Type', 'school-management' ); ?>:
						</label>
						<select name="type" class="form-control" id="wlsm_type">
							<option value="both" <?php selected( $type, 'both' ); ?>><?php esc_html_e( 'Both', 'school-management' ); ?></option>
							<option value="consumable" <?php selected( $type, 'consumable' ); ?>><?php esc_html_e( 'Consumable', 'school-management' ); ?></option>
							<option value="asset" <?php selected( $type, 'asset' ); ?>><?php esc_html_e( 'Asset', 'school-management' ); ?></option>
						</select>
					</div>
				</div>
			</div>
			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-inv-category-btn">
						<?php esc_html_e( 'Save', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
