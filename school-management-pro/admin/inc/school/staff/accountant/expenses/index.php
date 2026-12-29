<?php
defined( 'ABSPATH' ) || die();

$page_url = WLSM_M_Staff_Accountant::get_expenses_page_url();

$school_id  = $current_school['id'];
$session_id = $current_session['ID'];
$session_start_date = ! empty( $current_session['start_date'] ) ? date( 'Y-m-d', strtotime( $current_session['start_date'] ) ) : null;
$session_end_date   = ! empty( $current_session['end_date'] ) ? date( 'Y-m-d', strtotime( $current_session['end_date'] ) ) : null;
$total_dailyexpencestotal_sum = WLSM_Config::get_money_text(
	WLSM_M_Staff_Accountant::get_expenses_total( $school_id, $session_id, null, null, $session_start_date, $session_end_date ),
	$school_id
);
?>

<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-file-invoice"></i>
				<?php esc_html_e( 'Expenses', 'school-management' ); ?>
			</span>
			<span class="float-md-right">
				<?php if( WLSM_M_Role::can('add_expenses')): ?>
					<a href="<?php echo esc_url( $page_url . '&action=category' ); ?>" class="btn btn-sm btn-outline-light">
						<i class="fas fa-tag"></i>&nbsp;
						<?php echo esc_html__( 'Expense Categories', 'school-management' ); ?>
					</a>&nbsp;
					<a href="<?php echo esc_url( $page_url . '&action=save' ); ?>" class="btn btn-sm btn-outline-light">
						<i class="fas fa-plus-square"></i>&nbsp;
						<?php echo esc_html__( 'Add New Expense', 'school-management' ); ?>
					</a>
				<?php endif; ?>
			</span>
		</div>

		<div class="col-md-8">
			<form action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" method="post" id="wlsm-fetch-expenses-form" class="mb-3">
				<?php
				$nonce_action = 'get-expenses';
				?>
				<?php $nonce = wp_create_nonce($nonce_action); ?>
				<input type="hidden" name="<?php echo esc_attr($nonce_action); ?>" value="<?php echo esc_attr($nonce); ?>">

				<input type="hidden" name="action" value="wlsm-fetch-expenses">

				<div class="wlsm-search-students wlsm-search-keyword-students pt-2">
					<div class="row">
						<div class="col-md-8 mb-1">
							<div class="h6">
								<span class="text-secondary border-bottom">
									<?php esc_html_e('Select Date', 'school-management'); ?>
								</span>
							</div>
						</div>
					</div>
					<div class="form-row">
						<div class="form-group col-md-4">
							<label for="wlsm_search_field" class="wlsm-font-bold">
								<?php esc_html_e('Start Date', 'school-management'); ?>:
							</label>
							<input type="text" name="start_date" class="form-control wlsm_payment_date" id="wlsm_search_keyword" placeholder="<?php esc_attr_e('Enter Search Keyword', 'school-management'); ?>">
						</div>
						<div class="form-group col-md-4">
							<label for="wlsm_search_keyword" class="wlsm-font-bold">
								<?php esc_html_e('End Date', 'school-management'); ?>:
							</label>
							<input type="text" name="end_date" class="form-control wlsm_payment_date" id="wlsm_search_keyword" placeholder="<?php esc_attr_e('Enter Search Keyword', 'school-management'); ?>">
						</div>

						<div class="form-group col-md-4">
							<label for="wlsm_search_keyword" class="wlsm-font-bold" >
								<?php esc_html_e('Total', 'school-management'); ?>:
								<span id="expense_total_by_date"><?php echo esc_html( $total_dailyexpencestotal_sum ); ?></span>
							</label>
						</div>
					</div>
				</div>
				<div class="form-row">
					<div class="col-md-12">
						<button type="button" class="btn btn-sm btn-outline-primary" id="wlsm-fetch-expenses-btn">
							<i class="fas fa-file-invoice"></i>&nbsp;
							<?php esc_html_e('Fetch Data', 'school-management'); ?>
						</button>
					</div>
				</div>
			</form>
		</div>

		<div class="wlsm-table-block">
			<table class="table table-hover table-bordered" id="wlsm-expenses-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col"><?php esc_html_e( 'Title', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Category', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Supplier Name', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Invoice Number', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Date', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Note', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
			<?php require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/partials/export.php'; ?>
		</div>
	</div>
</div>
