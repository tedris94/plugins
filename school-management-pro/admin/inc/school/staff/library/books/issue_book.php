<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Library.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';

$books_page_url        = WLSM_M_Staff_Library::get_books_page_url();
$books_issued_page_url = WLSM_M_Staff_Library::get_books_issued_page_url();

$school_id = $current_school['id'];

$book = NULL;

if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
	$id   = absint( $_GET['id'] );
	$book = WLSM_M_Staff_Library::fetch_book( $school_id, $id );
	$book_issued_quantity = WLSM_M_Staff_Library::query_issued( $id );
}

if ( ! $book ) {
	die;
}

$policies          = WLSM_M_Staff_Library::get_library_policies( $school_id );
$available_qty     = max( 0, absint( $book->quantity ) - absint( $book_issued_quantity ) );
$default_loan_days = absint( $policies['default_loan_days'] );
$allow_qty_edit    = ! empty( $policies['allow_quantity_edit'] );
$max_qty_per_issue = max( 1, absint( $policies['max_quantity_per_issue'] ) );

$nonce_action = 'issue-book-' . $book->ID;

if ( ! current_user_can( 'administrator' ) ) {
	$current_user 	= WLSM_M_Role::can('assigned_class');
	if ( $current_user ) {
		$role 			= $current_user['school']['role'];
	}
	if ( $current_user && $role !== 'admin' ) {
		$classes  = WLSM_M_Staff_Class::fetch_class_by_section_id( $school_id, absint($current_school['section_id']) );	
	}else{
		$classes  = WLSM_M_Staff_Class::fetch_classes( $school_id );	
	}
}else{
	$classes  = WLSM_M_Staff_Class::fetch_classes( $school_id );	
}

$today_text = WLSM_Config::get_date_text( current_time( 'Y-m-d' ) );
$default_return = '';
if ( $default_loan_days > 0 ) {
	$default_return = WLSM_Config::get_date_text( date( 'Y-m-d', strtotime( '+' . $default_loan_days . ' days', current_time( 'timestamp' ) ) ) );
}
?>
<div class="row">
	<div class="col-md-12">
		<div class="mt-3 text-center wlsm-section-heading-block">
			<span class="wlsm-section-heading-box">
				<span class="wlsm-section-heading">
					<i class="fas fa-plus"></i>
					<?php esc_html_e( 'Issue Book', 'school-management' ); ?>
				</span>
				<span class="float-md-right">
					<a href="<?php echo esc_url( $books_issued_page_url ); ?>" class="btn btn-sm btn-outline-light">
						<i class="fas fa-id-card"></i>&nbsp;
						<?php echo esc_html__( 'View Books Issued', 'school-management' ); ?>
					</a>&nbsp;
					<?php if ( WLSM_M_Role::can('add_library') ) : ?>
					<a href="<?php echo esc_url( $books_page_url ); ?>" class="btn btn-sm btn-outline-light">
						<i class="fas fa-book"></i>&nbsp;
						<?php echo esc_html__( 'Books', 'school-management' ); ?>
					</a>
					<?php endif; ?>
				</span>
			</span>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-issue-book-form"
			data-available="<?php echo esc_attr( $available_qty ); ?>"
			data-allow-qty="<?php echo esc_attr( $allow_qty_edit ? 1 : 0 ); ?>"
			data-max-qty="<?php echo esc_attr( $max_qty_per_issue ); ?>"
			data-loan-days="<?php echo esc_attr( $default_loan_days ); ?>">

			<?php $nonce = wp_create_nonce( $nonce_action ); ?>
			<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
			<input type="hidden" name="action" value="wlsm-issue-book">
			<input type="hidden" name="book_id" value="<?php echo esc_attr( $book->ID ); ?>">

			<div class="row">
				<div class="col-md-6">
					<ul class="list-group list-group-flush wlsm-book-details">
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Book Title', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( stripcslashes( $book->title ) ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Author', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( stripcslashes( $book->author ) ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Subject', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( stripcslashes( $book->subject ) ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Rack Number', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( $book->rack_number ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Book Number', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( $book->book_number ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'ISBN Number', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( $book->isbn_number ); ?></span>
						</li>
					</ul>
				</div>
				<div class="col-md-6">
					<ul class="list-group list-group-flush wlsm-book-details">
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Total Quantity', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( ( $book->quantity ) ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Currently Issued', 'school-management' ); ?>:</span>
							<span id="wlsm-book-issued-qty"><?php echo esc_html( ( $book_issued_quantity ) ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Available Copies', 'school-management' ); ?>:</span>
							<span class="text-success wlsm-font-bold" id="wlsm-book-available-qty"><?php echo esc_html( $available_qty ); ?></span>
						</li>
						<li class="list-group-item">
							<span class="wlsm-font-bold"><?php esc_html_e( 'Price', 'school-management' ); ?>:</span>
							<span><?php echo esc_html( ( $book->price ) ); ?></span>
						</li>
					</ul>
				</div>
			</div>

			<div class="wlsm-form-section">
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="wlsm_class" class="wlsm-font-bold">
							<span class="wlsm-important">*</span> <?php esc_html_e( 'Class', 'school-management' ); ?>:
						</label>
						<select name="class_id" class="form-control selectpicker" data-nonce="<?php echo esc_attr( wp_create_nonce( 'get-class-sections' ) ); ?>" id="wlsm_class" data-live-search="true">
							<option value=""><?php esc_html_e( 'Select Class', 'school-management' ); ?></option>
							<?php foreach ( $classes as $class ) { ?>
							<option value="<?php echo esc_attr( $class->ID ); ?>">
								<?php echo esc_html( WLSM_M_Class::get_label_text( $class->label ) ); ?>
							</option>
							<?php } ?>
						</select>
					</div>
					<div class="form-group col-md-4">
						<label for="wlsm_section" class="wlsm-font-bold">
							<?php esc_html_e( 'Section', 'school-management' ); ?>:
						</label>
						<select name="section_id" class="form-control selectpicker wlsm_section" id="wlsm_section" data-live-search="true" title="<?php esc_attr_e( 'All Sections', 'school-management' ); ?>" data-all-sections="1">
						</select>
					</div>
					<div class="form-group col-md-4">
						<label for="wlsm_default_date_issued" class="font-weight-bold">
							<?php esc_html_e( 'Default Date Issued', 'school-management' ); ?>:
						</label>
						<input type="text" name="default_date_issued" class="form-control" id="wlsm_default_date_issued" value="<?php echo esc_attr( $today_text ); ?>" placeholder="<?php esc_attr_e( 'Default for each student', 'school-management' ); ?>">
						<small class="form-text text-muted"><?php esc_html_e( 'Pre-fills each student row. You can change the date per student after loading.', 'school-management' ); ?></small>
					</div>
				</div>
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="wlsm_return_date" class="font-weight-bold">
							<?php if ( ! empty( $policies['require_return_date'] ) ) : ?><span class="wlsm-important">*</span> <?php endif; ?>
							<?php esc_html_e( 'Date to Return', 'school-management' ); ?>:
						</label>
						<input type="text" name="return_date" class="form-control" id="wlsm_return_date" value="<?php echo esc_attr( $default_return ); ?>" placeholder="<?php esc_attr_e( 'Enter date to return', 'school-management' ); ?>">
					</div>
					<div class="form-group col-md-8 d-flex align-items-end">
						<button type="button" class="btn btn-sm btn-primary" id="wlsm-manage-issue-book-students-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'manage-issue-book-students' ) ); ?>">
							<i class="fas fa-users"></i>&nbsp;
							<?php esc_html_e( 'Load Students', 'school-management' ); ?>
						</button>
					</div>
				</div>
			</div>

			<div class="wlsm-issue-book-students mt-2"></div>

			<div class="row mt-3 wlsm-issue-book-summary d-none">
				<div class="col-md-12">
					<div class="alert alert-info mb-2">
						<span class="wlsm-font-bold"><?php esc_html_e( 'Selected students', 'school-management' ); ?>:</span>
						<span id="wlsm-issue-selected-count">0</span>
						&nbsp;|&nbsp;
						<span class="wlsm-font-bold"><?php esc_html_e( 'Total quantity', 'school-management' ); ?>:</span>
						<span id="wlsm-issue-total-qty">0</span>
						&nbsp;|&nbsp;
						<span class="wlsm-font-bold"><?php esc_html_e( 'Remaining available', 'school-management' ); ?>:</span>
						<span id="wlsm-issue-remaining-qty"><?php echo esc_html( $available_qty ); ?></span>
					</div>
					<div class="text-center">
						<button type="submit" class="btn btn-primary" id="wlsm-issue-book-btn" data-message-title="<?php esc_attr_e( 'Confirm!', 'school-management' ); ?>" data-message-content="<?php esc_attr_e( 'Are you sure to issue this book to the selected students?', 'school-management' ); ?>" data-submit="<?php esc_attr_e( 'Issue Book', 'school-management' ); ?>" data-cancel="<?php esc_attr_e( 'Cancel', 'school-management' ); ?>">
							<i class="fas fa-book"></i>&nbsp;
							<?php esc_html_e( 'Issue Book', 'school-management' ); ?>
						</button>
					</div>
				</div>
			</div>

		</form>
	</div>
</div>
