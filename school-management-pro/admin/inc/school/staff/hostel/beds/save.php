<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Transport.php';

$page_url  = WLSM_M_Staff_Transport::get_beds_page_url();
$school_id = $current_school['id'];

$bed          = null;
$nonce_action = 'add-bed';
$bed_label    = '';
$room_id      = 0;
$is_active    = 1;

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id  = absint( $_GET['id'] );
	$bed = WLSM_M_Staff_Transport::fetch_bed( $school_id, $id );
	if ( $bed ) {
		$nonce_action = 'edit-bed-' . $bed->ID;
		$bed_label    = $bed->bed_label;
		$room_id      = $bed->room_id;
		$is_active    = $bed->is_active;
	}
}

$rooms = WLSM_M_Staff_Transport::fetch_hostel_rooms( $school_id );
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php
					if ( $bed ) {
						printf(
							esc_html__( 'Edit Bed: %s', 'school-management' ),
							esc_html( $bed_label )
						);
					} else {
						esc_html_e( 'Add New Bed', 'school-management' );
					}
					?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-bed"></i>&nbsp;
					<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-bed-form">

			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-bed">
			<?php if ( $bed ) { ?>
			<input type="hidden" name="bed_id" value="<?php echo esc_attr( $bed->ID ); ?>">
			<?php } ?>

			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="wlsm_bed_label" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Bed Label', 'school-management' ); ?>:
						</label>
						<input type="text" name="bed_label" class="form-control" id="wlsm_bed_label" placeholder="<?php esc_attr_e( 'Enter bed label', 'school-management' ); ?>" value="<?php echo esc_attr( $bed_label ); ?>">
					</div>
					<div class="form-group col-md-4">
						<label for="wlsm_bed_room" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Room', 'school-management' ); ?>:
						</label>
						<select name="room_id" class="form-control selectpicker" id="wlsm_bed_room" data-live-search="true" title="<?php esc_attr_e( 'Select', 'school-management' ); ?>">
							<?php foreach ( $rooms as $room ) { ?>
							<option <?php selected( $room_id, $room->ID, true ); ?> value="<?php echo esc_attr( $room->ID ); ?>">
								<?php echo esc_html( $room->room_name . ' [' . $room->hostel_name . ']' ); ?>
							</option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-4">
						<label class="wlsm-font-bold d-block"><?php esc_html_e( 'Status', 'school-management' ); ?>:</label>
						<div class="form-check mt-2">
							<input class="form-check-input" type="checkbox" name="is_active" id="wlsm_bed_active" value="1" <?php checked( $is_active, 1 ); ?>>
							<label class="form-check-label" for="wlsm_bed_active"><?php esc_html_e( 'Active', 'school-management' ); ?></label>
						</div>
					</div>
				</div>
			</div>

			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-bed-btn">
						<?php echo $bed ? esc_html__( 'Update Bed', 'school-management' ) : esc_html__( 'Add New Bed', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
