<?php
defined( 'ABSPATH' ) || die();
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
$page_url = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_GR );
echo '<div class="alert alert-info">' . esc_html__( 'Use the list to review goods receipts.', 'school-management' ) . ' <a href="' . esc_url( $page_url ) . '">' . esc_html__( 'Back', 'school-management' ) . '</a></div>';
