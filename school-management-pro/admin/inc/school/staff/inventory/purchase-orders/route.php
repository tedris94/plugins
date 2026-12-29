<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/global.php';
$action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : '';
?>
<div class="wlsm container-fluid">
	<?php
	$disallow_session_change = true;
	require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/partials/header.php';
	if ( 'save' === $action ) {
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/inventory/purchase-orders/save.php';
	} elseif ( 'view' === $action ) {
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/inventory/purchase-orders/view.php';
	} else {
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/inventory/purchase-orders/index.php';
	}
	?>
</div>
