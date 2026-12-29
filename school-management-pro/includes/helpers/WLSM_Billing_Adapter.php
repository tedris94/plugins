<?php
defined( 'ABSPATH' ) || die();

if ( ! class_exists( 'WLSM_M_Invoice' ) ) {
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Invoice.php';
}

/**
 * Shared student fee / invoice helper for transport, hostel, and activities.
 */
class WLSM_Billing_Adapter {

	/**
	 * Upsert a labeled student fee row; optionally return invoice line payload.
	 *
	 * @param int    $student_record_id Student record ID.
	 * @param string $label             Fee label.
	 * @param float  $amount            Amount.
	 * @param string $period            Billing period.
	 * @param string $source            Source key (transport|hostel|activity).
	 * @param int    $source_id         Related entity ID.
	 * @return array{fee_id:int,line:array}
	 */
	public static function upsert_student_fee( $student_record_id, $label, $amount, $period = 'one-time', $source = '', $source_id = 0 ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		$label             = sanitize_text_field( $label );
		$amount            = floatval( $amount );
		$period            = sanitize_text_field( $period );
		$source            = sanitize_key( $source );
		$source_id         = absint( $source_id );

		$existing = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT ID FROM ' . WLSM_STUDENT_FEES . ' WHERE student_record_id = %d AND label = %s LIMIT 1',
				$student_record_id,
				$label
			)
		);

		$data = array(
			'student_record_id' => $student_record_id,
			'label'             => $label,
			'amount'            => $amount,
			'period'            => $period,
		);

		if ( $existing ) {
			$wpdb->update( WLSM_STUDENT_FEES, $data, array( 'ID' => $existing->ID ) );
			$fee_id = (int) $existing->ID;
		} else {
			$wpdb->insert( WLSM_STUDENT_FEES, $data );
			$fee_id = (int) $wpdb->insert_id;
		}

		$line = array(
			'label'     => $label,
			'amount'    => $amount,
			'period'    => $period,
			'source'    => $source,
			'source_id' => $source_id,
			'fee_id'    => $fee_id,
		);

		return array(
			'fee_id' => $fee_id,
			'line'   => $line,
		);
	}

	/**
	 * Create a standalone invoice for a fee source (e.g. public registration).
	 *
	 * @param int    $student_record_id Student record ID.
	 * @param int    $school_id         School ID.
	 * @param int    $session_id        Session ID.
	 * @param string $label             Invoice label.
	 * @param float  $amount            Amount.
	 * @param string $period            Period.
	 * @return int|false Invoice ID or false.
	 */
	public static function create_invoice( $student_record_id, $school_id, $session_id, $label, $amount, $period = 'one-time' ) {
		global $wpdb;

		$invoice_number = WLSM_M_Invoice::get_invoice_number( $school_id );
		$data           = array(
			'invoice_number'    => $invoice_number,
			'label'             => sanitize_text_field( $label ),
			'amount'            => floatval( $amount ),
			'discount'          => 0,
			'date_issued'       => current_time( 'Y-m-d H:i:s' ),
			'due_date'          => current_time( 'Y-m-d H:i:s' ),
			'status'            => WLSM_M_Invoice::get_unpaid_key(),
			'school_id'         => absint( $school_id ),
			'session_id'        => absint( $session_id ),
			'student_record_id' => absint( $student_record_id ),
		);

		$fee_list = array(
			array(
				'label'  => $label,
				'amount' => floatval( $amount ),
				'period' => sanitize_text_field( $period ),
			),
		);
		$data['fee_list'] = serialize( $fee_list );

		$success = $wpdb->insert( WLSM_INVOICES, $data );
		if ( false === $success ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Check whether a student fee/invoice line already exists for a label.
	 *
	 * @param int    $student_record_id Student record ID.
	 * @param string $label             Label.
	 * @return bool
	 */
	public static function fee_exists( $student_record_id, $label ) {
		global $wpdb;
		$id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT ID FROM ' . WLSM_STUDENT_FEES . ' WHERE student_record_id = %d AND label = %s LIMIT 1',
				absint( $student_record_id ),
				sanitize_text_field( $label )
			)
		);
		return ! empty( $id );
	}
}
