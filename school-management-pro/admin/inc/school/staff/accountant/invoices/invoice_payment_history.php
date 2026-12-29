<?php
defined( 'ABSPATH' ) || die();

$can_delete_payments = WLSM_M_Role::check_permission( array( 'delete_payments' ), $current_school['permissions'] );
?>

<!-- Invoice Payment History -->
<div class="wlsm-form-section wlsm-invoice-payments">
	<div class="row">
		<div class="col-md-12">
			<div class="wlsm-form-sub-heading wlsm-font-bold">
				<?php esc_html_e( 'Payment History', 'school-management' ); ?>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-md-12">
			<table class="table table-hover table-bordered" id="wlsm-invoice-payments-table" data-invoice="<?php echo esc_attr( $invoice->ID ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'invoice-payments-' . $invoice->ID ) ); ?>">
				<thead>
					<tr class="text-white bg-primary">
						<th data-priority="1"><?php esc_html_e( 'Receipt Number', 'school-management' ); ?></th>
						<th data-priority="5"><?php esc_html_e( 'Amount', 'school-management' ); ?></th>
						<th data-priority="20"><?php esc_html_e( 'Payment Method', 'school-management' ); ?></th>
						<th data-priority="30"><?php esc_html_e( 'Transaction ID', 'school-management' ); ?></th>
						<th class="text-nowrap" data-priority="15"><?php esc_html_e( 'Date', 'school-management' ); ?></th>
						<th data-priority="25"><?php esc_html_e( 'Note', 'school-management' ); ?></th>
						<th data-priority="3"><?php esc_html_e( 'Print', 'school-management' ); ?></th>
						<th data-priority="2"><?php esc_html_e( 'Send Receipt', 'school-management' ); ?></th>
						<?php if ( $can_delete_payments ) { ?>
						<th class="text-nowrap" data-priority="4"><?php esc_html_e( 'Delete', 'school-management' ); ?></th>
						<?php } ?>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
