<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Transport.php';

$page_url  = WLSM_M_Staff_Transport::get_stops_page_url();
$school_id = $current_school['id'];

$stop         = null;
$nonce_action = 'add-stop';
$name         = '';
$route_id     = 0;
$sequence     = 0;
$fare_override = '';

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id   = absint( $_GET['id'] );
	$stop = WLSM_M_Staff_Transport::fetch_stop( $school_id, $id );
	if ( $stop ) {
		$nonce_action  = 'edit-stop-' . $stop->ID;
		$name          = $stop->name;
		$route_id      = $stop->route_id;
		$sequence      = $stop->sequence;
		$fare_override = $stop->fare_override;
	}
}

$routes = WLSM_M_Staff_Transport::fetch_routes( $school_id );
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<?php
					if ( $stop ) {
						printf(
							esc_html__( 'Edit Stop: %s', 'school-management' ),
							esc_html( $name )
						);
					} else {
						esc_html_e( 'Add New Stop', 'school-management' );
					}
					?>
				</span>
			</span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-map-pin"></i>&nbsp;
					<?php esc_html_e( 'View All', 'school-management' ); ?>
				</a>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-stop-form">

			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-stop">
			<?php if ( $stop ) { ?>
			<input type="hidden" name="stop_id" value="<?php echo esc_attr( $stop->ID ); ?>">
			<?php } ?>

			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="wlsm_stop_name" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Stop Name', 'school-management' ); ?>:
						</label>
						<input type="text" name="name" class="form-control" id="wlsm_stop_name" placeholder="<?php esc_attr_e( 'Enter stop name', 'school-management' ); ?>" value="<?php echo esc_attr( $name ); ?>">
					</div>
					<div class="form-group col-md-4">
						<label for="wlsm_stop_route" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Route', 'school-management' ); ?>:
						</label>
						<select name="route_id" class="form-control selectpicker" id="wlsm_stop_route" data-live-search="true" title="<?php esc_attr_e( 'Select', 'school-management' ); ?>">
							<?php foreach ( $routes as $route ) { ?>
							<option <?php selected( $route_id, $route->ID, true ); ?> value="<?php echo esc_attr( $route->ID ); ?>">
								<?php echo esc_html( $route->name ); ?>
							</option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-2">
						<label for="wlsm_stop_sequence" class="wlsm-font-bold">
							<?php esc_html_e( 'Sequence', 'school-management' ); ?>:
						</label>
						<input type="number" min="0" name="sequence" class="form-control" id="wlsm_stop_sequence" value="<?php echo esc_attr( $sequence ); ?>">
					</div>
					<div class="form-group col-md-2">
						<label for="wlsm_stop_fare" class="wlsm-font-bold">
							<?php esc_html_e( 'Fare Override', 'school-management' ); ?>:
						</label>
						<input type="number" step="any" min="0" name="fare_override" class="form-control" id="wlsm_stop_fare" value="<?php echo esc_attr( $fare_override ); ?>">
					</div>
				</div>
			</div>

			<div class="row mt-2">
				<div class="col-md-12 text-center">
					<button type="submit" class="btn btn-primary" id="wlsm-save-stop-btn">
						<?php echo $stop ? esc_html__( 'Update Stop', 'school-management' ) : esc_html__( 'Add New Stop', 'school-management' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
