<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];
$id        = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$type      = null;
if ( $id ) {
	global $wpdb;
	$type = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_LEAVE_TYPES . ' WHERE ID = %d AND school_id = %d', $id, $school_id ) );
}
$name          = $type ? $type->name : '';
$for           = $type ? $type->for : 'both';
$max_days_year = $type ? $type->max_days_year : 12;
$paid          = $type ? (int) $type->paid : 1;
$nonce_action  = $id ? 'edit-leave-type-' . $id : 'add-leave-type';
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading"><?php echo $id ? esc_html__( 'Edit Leave Type', 'school-management' ) : esc_html__( 'Add Leave Type', 'school-management' ); ?></span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-leave-type-form">
			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-save-leave-type">
			<?php if ( $id ) { ?><input type="hidden" name="leave_type_id" value="<?php echo esc_attr( $id ); ?>"><?php } ?>
			<div class="form-row">
				<div class="form-group col-md-4">
					<label class="wlsm-font-bold"><?php esc_html_e( 'Name', 'school-management' ); ?></label>
					<input type="text" name="name" class="form-control" value="<?php echo esc_attr( $name ); ?>" required>
				</div>
				<div class="form-group col-md-4">
					<label class="wlsm-font-bold"><?php esc_html_e( 'For', 'school-management' ); ?></label>
					<select name="for" class="form-control">
						<option value="both" <?php selected( $for, 'both' ); ?>><?php esc_html_e( 'Both', 'school-management' ); ?></option>
						<option value="staff" <?php selected( $for, 'staff' ); ?>><?php esc_html_e( 'Staff', 'school-management' ); ?></option>
						<option value="student" <?php selected( $for, 'student' ); ?>><?php esc_html_e( 'Student', 'school-management' ); ?></option>
					</select>
				</div>
				<div class="form-group col-md-2">
					<label class="wlsm-font-bold"><?php esc_html_e( 'Max days/year', 'school-management' ); ?></label>
					<input type="number" name="max_days_year" class="form-control" value="<?php echo esc_attr( $max_days_year ); ?>" min="0">
				</div>
				<div class="form-group col-md-2">
					<label class="wlsm-font-bold"><?php esc_html_e( 'Paid', 'school-management' ); ?></label><br>
					<input type="checkbox" name="paid" value="1" <?php checked( $paid, 1 ); ?>>
				</div>
			</div>
			<button type="submit" class="btn btn-primary" id="wlsm-save-leave-type-btn"><?php esc_html_e( 'Save', 'school-management' ); ?></button>
		</form>
	</div>
</div>
<script>
jQuery(function($){
	$('#wlsm-save-leave-type-form').on('submit', function(e){
		e.preventDefault();
		var $f = $(this);
		$.post(ajaxurl, $f.serialize(), function(res){
			if (res.success) {
				toastr.success(res.data.message);
				if (res.data.redirect) { window.location = res.data.redirect; }
			} else {
				toastr.error(res.data || 'Error');
			}
		});
	});
});
</script>
