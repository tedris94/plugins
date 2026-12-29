<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Library.php';

$books_page_url        = WLSM_M_Staff_Library::get_books_page_url();
$books_issued_page_url = WLSM_M_Staff_Library::get_books_issued_page_url();

$school_id  = $current_school['id'];
$session_id = $current_session['ID'];
$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );

$pending_count  = WLSM_M_Staff_Library::count_issued_by_status( $school_id, $session_id, 'pending' );
$overdue_count  = WLSM_M_Staff_Library::count_issued_by_status( $school_id, $session_id, 'overdue' );
$returned_count = WLSM_M_Staff_Library::count_issued_by_status( $school_id, $session_id, 'returned' );
?>

<div class="row">
	<div class="col-md-12">
		<div class="text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading">
				<i class="fas fa-id-card"></i>
				<?php esc_html_e( 'Books Issued', 'school-management' ); ?>
			</span>
			<span class="float-md-right">
			<?php if ( WLSM_M_Role::can('issue_books') ) : ?>
				<a href="<?php echo esc_url( $books_page_url ); ?>" class="btn btn-sm btn-outline-light">
					<i class="fas fa-plus-square"></i>&nbsp;
					<?php echo esc_html__( 'Issue Book', 'school-management' ); ?>
				</a>
			<?php endif; ?>
			<?php if ( ! empty( $policies['send_due_reminders'] ) ) : ?>
				<button type="button" class="btn btn-sm btn-outline-light" id="wlsm-send-library-due-reminders-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'send-library-due-reminders' ) ); ?>">
					<i class="fas fa-bell"></i>&nbsp;
					<?php echo esc_html__( 'Send Due Reminders', 'school-management' ); ?>
				</button>
			<?php endif; ?>
			</span>
		</div>

		<div class="row mt-3 mb-2">
			<div class="col-md-12">
				<div class="btn-group btn-group-sm" role="group" id="wlsm-books-issued-filters">
					<button type="button" class="btn btn-primary wlsm-books-issued-filter active" data-filter=""><?php esc_html_e( 'All', 'school-management' ); ?></button>
					<button type="button" class="btn btn-outline-primary wlsm-books-issued-filter" data-filter="pending"><?php echo esc_html__( 'Pending', 'school-management' ) . ' (' . absint( $pending_count ) . ')'; ?></button>
					<button type="button" class="btn btn-outline-danger wlsm-books-issued-filter" data-filter="overdue"><?php echo esc_html__( 'Overdue', 'school-management' ) . ' (' . absint( $overdue_count ) . ')'; ?></button>
					<button type="button" class="btn btn-outline-success wlsm-books-issued-filter" data-filter="returned"><?php echo esc_html__( 'Returned', 'school-management' ) . ' (' . absint( $returned_count ) . ')'; ?></button>
				</div>
			</div>
		</div>

		<div class="wlsm-table-block">
			<table class="table table-hover table-bordered" id="wlsm-books-issued-table">
				<thead>
					<tr class="text-white bg-primary">
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Book Title', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Issued to', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Enrollment Number', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Class', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Section', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Issued Quantity', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Date Issued', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Return Date', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Status', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Author', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Subject', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Rack Number', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Book Number', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'ISBN Number', 'school-management' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Price', 'school-management' ); ?></th>
						<th scope="col" class="text-nowrap"><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
