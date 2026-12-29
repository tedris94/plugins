<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];
$types     = WLSM_Leave_Service::get_types( $school_id );
$page_url  = admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_LEAVE_TYPES );
?>
<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading"><i class="fas fa-tags"></i> <?php esc_html_e( 'Leave Types', 'school-management' ); ?></span>
			<span class="float-md-right">
				<a href="<?php echo esc_url( $page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light"><?php esc_html_e( 'Add New', 'school-management' ); ?></a>
			</span>
		</div>

		<table class="table table-hover table-bordered table-striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'school-management' ); ?></th>
					<th><?php esc_html_e( 'For', 'school-management' ); ?></th>
					<th><?php esc_html_e( 'Max days/year', 'school-management' ); ?></th>
					<th><?php esc_html_e( 'Paid', 'school-management' ); ?></th>
					<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $types ) ) { ?>
				<tr><td colspan="5"><?php esc_html_e( 'No leave types yet. Add Annual / Sick / Casual to get started.', 'school-management' ); ?></td></tr>
				<?php } else { foreach ( $types as $type ) { ?>
				<tr>
					<td><?php echo esc_html( $type->name ); ?></td>
					<td><?php echo esc_html( $type->for ); ?></td>
					<td><?php echo esc_html( $type->max_days_year ); ?></td>
					<td><?php echo $type->paid ? esc_html__( 'Yes', 'school-management' ) : esc_html__( 'No', 'school-management' ); ?></td>
					<td>
						<a class="btn btn-primary btn-sm" href="<?php echo esc_url( $page_url . '&action=save&id=' . $type->ID ); ?>"><?php esc_html_e( 'Edit', 'school-management' ); ?></a>
					</td>
				</tr>
				<?php } } ?>
			</tbody>
		</table>
	</div>
</div>
