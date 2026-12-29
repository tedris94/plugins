<?php
defined( 'ABSPATH' ) || die();

$page_url = WLSM_M_Staff_Accountant::get_fees_page_url();
$school_id = isset( $current_school['id'] ) ? absint( $current_school['id'] ) : 0;
$fee_terms = WLSM_Helper::fee_term_list();

global $wpdb;
$sessions = array();
if ( $school_id ) {
	$sessions = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT DISTINCT ft.session_id as ID, ss.label
			FROM ' . WLSM_FEES . ' as ft
			LEFT OUTER JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = ft.session_id
			WHERE ft.school_id = %d AND ft.session_id IS NOT NULL
			ORDER BY ft.session_id DESC',
			$school_id
		)
	);
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-file-invoice"></i>
				<?php esc_html_e( 'Fee Types', 'school-management' ); ?>
			</span>
			<span class="float-md-right">
			<?php if( WLSM_M_Role::can('add_fees')): ?>
				<a href="<?php echo esc_url( $page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-plus-square"></i>&nbsp;
					<?php echo esc_html__( 'Add New Fee Type', 'school-management' ); ?>
				</a>
			<?php endif; ?>
			<?php if( WLSM_M_Role::can('delete_fees')): ?>
				<button type="button" class="btn btn-sm btn-warning ml-2" id="wlsm-cleanup-orphaned-fees-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'cleanup-orphaned-fees' ) ); ?>">
					<i class="fas fa-broom"></i>&nbsp;
					<?php echo esc_html__( 'Clean Orphaned Fees', 'school-management' ); ?>
				</button>
			<?php endif; ?>
			</span>
		</div>
		<div class="wlsm-table-block">
			<div class="row mb-2">
				<div class="col-md-3">
					<label for="wlsm-fee-term-filter" class="wlsm-font-bold"><?php esc_html_e( 'Filter by Term', 'school-management' ); ?></label>
					<select id="wlsm-fee-term-filter" class="form-control selectpicker" data-live-search="true">
						<option value=""><?php esc_html_e( 'All Terms', 'school-management' ); ?></option>
						<?php foreach ( $fee_terms as $term_key => $term_label ) { ?>
							<option value="<?php echo esc_attr( $term_key ); ?>"><?php echo esc_html( $term_label ); ?></option>
						<?php } ?>
					</select>
				</div>
				<div class="col-md-4">
					<label for="wlsm-fee-session-filter" class="wlsm-font-bold"><?php esc_html_e( 'Filter by Session', 'school-management' ); ?></label>
					<select id="wlsm-fee-session-filter" class="form-control selectpicker" data-live-search="true">
						<option value=""><?php esc_html_e( 'All Sessions', 'school-management' ); ?></option>
						<?php foreach ( $sessions as $session ) { ?>
							<option value="<?php echo esc_attr( $session->ID ); ?>"><?php echo esc_html( WLSM_M_Session::get_label_text( $session->label ) ); ?></option>
						<?php } ?>
					</select>
				</div>
				<div class="col-md-3 d-flex align-items-end">
					<button type="button" id="wlsm-fees-filter-search-btn" class="btn btn-primary mr-2"><?php esc_html_e( 'Search', 'school-management' ); ?></button>
					<button type="button" id="wlsm-fees-filter-reset-btn" class="btn btn-secondary"><?php esc_html_e( 'Reset', 'school-management' ); ?></button>
				</div>
			</div>
			<table class="table table-hover table-bordered" id="wlsm-fees-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col"><?php esc_html_e( 'Fee Type', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Class', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Period', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Term', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Session', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
