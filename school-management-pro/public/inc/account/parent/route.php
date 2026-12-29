<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Parent.php';

$action = '';
if ( isset( $_GET['action'] ) && ! empty( $_GET['action'] ) ) {
	$action = sanitize_text_field( $_GET['action'] );
}

$student_id = '';
if ( isset( $_GET['student_id'] ) && ! empty( $_GET['student_id'] ) ) {
	$student_id = absint( $_GET['student_id'] );
}
?>
<div class="wlsm-container wlsm-container-parent">
<?php

if ( $student_id && ! in_array( $student_id, $unique_student_ids ) ) {
	die;
}

if ( 'fee-invoices' === $action ) {
	wp_enqueue_script( 'razorpay-checkout', '//checkout.razorpay.com/v1/checkout.js', array(), NULL, true );
	wp_enqueue_script( 'paystack-checkout', '//js.paystack.co/v1/inline.js', array(), NULL, true );
	wp_enqueue_script( 'stripe-checkout', '//checkout.stripe.com/checkout.js', array(), NULL, true );
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/fee_invoices.php';
} elseif ( 'payment-history' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/payment_history.php';
} elseif ( 'attendance' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/attendance.php';
} elseif ( 'leave-request' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/leave_request.php';
} elseif ( 'homework' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/homework.php';
} elseif ( 'study-materials' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/study_materials.php';
} elseif ( 'events' === $action ) {
	$id = '';
	if ( isset( $_GET['id'] ) && ! empty( $_GET['id'] ) ) {
		$id = absint( $_GET['id'] );
	}

	if ( ! empty( $id ) ) {
		require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/event.php';
	} else {
		require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/events.php';
	}
} elseif ( 'tickets' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/tickets.php';
}elseif ( 'add_ticket' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/student_add_tickets.php';
} elseif ( 'noticeboard' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/noticeboard.php';
} elseif ( 'class-time-table' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/class_time_table.php';
} elseif ( 'exam-results' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/exam_results.php';
} elseif ( 'settings' === $action ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/settings.php';
} else {
	require_once WLSM_PLUGIN_DIR_PATH . 'public/inc/account/parent/dashboard.php';
}
?>
</div>
