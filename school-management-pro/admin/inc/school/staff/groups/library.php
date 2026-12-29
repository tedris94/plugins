<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/global.php';

$page_url_books         = admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_BOOKS );
$page_url_books_issued  = admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_BOOKS_ISSUED );
$page_url_library_cards = admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_LIBRARY_CARDS );
?>
<div class="wlsm container-fluid">
	<?php
	require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/partials/header.php';
	?>

	<div class="row">
		<div class="col-md-12">
			<div class="text-center wlsm-section-heading-block">
				<span class="wlsm-section-heading">
					<i class="fas fa-book"></i>
					<?php esc_html_e( 'Library', 'school-management' ); ?>
				</span>
			</div>
		</div>
	</div>

	<div class="row mt-3 mb-3">
		<?php if ( WLSM_M_Role::check_permission( array( 'view_library' ), $current_school['permissions'] ) ) {
			require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Library.php';
			$pending_count = WLSM_M_Staff_Library::count_issued_by_status( $current_school['id'], $current_session['ID'], 'pending' );
			$overdue_count = WLSM_M_Staff_Library::count_issued_by_status( $current_school['id'], $current_session['ID'], 'overdue' );
		?>
		<div class="col-md-12 mb-3">
			<div class="alert alert-light border">
				<span class="wlsm-font-bold"><?php esc_html_e( 'Pending issues', 'school-management' ); ?>:</span> <?php echo esc_html( $pending_count ); ?>
				&nbsp;|&nbsp;
				<span class="wlsm-font-bold text-danger"><?php esc_html_e( 'Overdue', 'school-management' ); ?>:</span> <?php echo esc_html( $overdue_count ); ?>
				<a class="btn btn-sm btn-outline-danger ml-2" href="<?php echo esc_url( $page_url_books_issued ); ?>"><?php esc_html_e( 'View Books Issued', 'school-management' ); ?></a>
			</div>
		</div>
		<div class="col-md-4 col-sm-6">
			<div class="wlsm-group">
				<span class="wlsm-group-title"><?php esc_html_e( 'Books', 'school-management' ); ?></span>
				<div class="wlsm-group-actions">
					<a href="<?php echo esc_url( $page_url_books ); ?>" class="btn btn-sm btn-primary">
						<?php esc_html_e( 'View Books', 'school-management' ); ?>
					</a>
					<?php if ( WLSM_M_Role::can('add_library') ) : ?>
					<a href="<?php echo esc_url( $page_url_books . '&action=save' ); ?>" class="btn btn-sm btn-outline-primary">
						<?php esc_html_e( 'Add New Books', 'school-management' ); ?>
					</a>
					<a href="<?php echo esc_url( $page_url_books . '&action=save_bulk' ); ?>" class="btn btn-sm btn-outline-primary">
						<?php esc_html_e( 'Import Books', 'school-management' ); ?>
					</a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="col-md-4 col-sm-6">
			<div class="wlsm-group">
				<span class="wlsm-group-title"><?php esc_html_e( 'Issue Books', 'school-management' ); ?></span>
				<div class="wlsm-group-actions">
				<?php if ( WLSM_M_Role::can('issue_books') ) : ?>
					<a href="<?php echo esc_url( $page_url_books ); ?>" class="btn btn-sm btn-primary">
						<?php esc_html_e( 'Issue Books', 'school-management' ); ?>
					</a>
				<?php endif; ?>
					<a href="<?php echo esc_url( $page_url_books_issued ); ?>" class="btn btn-sm btn-outline-primary">
						<?php esc_html_e( 'View Books Issued', 'school-management' ); ?>
					</a>
				</div>
			</div>
		</div>

		<div class="col-md-4 col-sm-6">
			<div class="wlsm-group">
				<span class="wlsm-group-title"><?php esc_html_e( 'Library Cards', 'school-management' ); ?></span>
				<div class="wlsm-group-actions">
				<?php if ( WLSM_M_Role::can('issue_library_card') ) : ?>
					<a href="<?php echo esc_url( $page_url_library_cards ); ?>" class="btn btn-sm btn-primary">
						<?php esc_html_e( 'Issue Library Cards', 'school-management' ); ?>
					</a>
				<?php endif; ?>
					<a href="<?php echo esc_url( $page_url_library_cards ); ?>" class="btn btn-sm btn-outline-primary">
						<?php esc_html_e( 'View Library Cards', 'school-management' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php } ?>
	</div>
</div>
