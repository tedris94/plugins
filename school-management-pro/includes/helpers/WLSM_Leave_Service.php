<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Attendance_Service.php';

/**
 * Leave types, balances, approve/reject, and attendance sync.
 */
class WLSM_Leave_Service {

	const STATUS_PENDING   = 'pending';
	const STATUS_APPROVED  = 'approved';
	const STATUS_REJECTED  = 'rejected';
	const STATUS_CANCELLED = 'cancelled';

	/**
	 * Map legacy is_approved to status.
	 *
	 * @param int $is_approved 0|1.
	 * @return string
	 */
	public static function status_from_approved( $is_approved ) {
		return absint( $is_approved ) ? self::STATUS_APPROVED : self::STATUS_PENDING;
	}

	/**
	 * Sync is_approved from status.
	 *
	 * @param string $status Status.
	 * @return int
	 */
	public static function approved_from_status( $status ) {
		return ( self::STATUS_APPROVED === $status ) ? 1 : 0;
	}

	/**
	 * Get leave types for a school.
	 *
	 * @param int    $school_id School ID.
	 * @param string $for staff|student|both|empty.
	 * @return array
	 */
	public static function get_types( $school_id, $for = '' ) {
		global $wpdb;
		$sql    = 'SELECT * FROM ' . WLSM_LEAVE_TYPES . ' WHERE school_id = %d AND is_active = 1';
		$params = array( absint( $school_id ) );
		if ( $for ) {
			$sql     .= ' AND (`for` = %s OR `for` = %s)';
			$params[] = sanitize_text_field( $for );
			$params[] = 'both';
		}
		$sql .= ' ORDER BY name ASC';
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Save leave type.
	 *
	 * @param array $data Type data.
	 * @param int   $id Optional ID.
	 * @return int|false
	 */
	public static function save_type( $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'school_id'     => absint( $data['school_id'] ),
			'name'          => sanitize_text_field( $data['name'] ),
			'for'           => in_array( $data['for'], array( 'staff', 'student', 'both' ), true ) ? $data['for'] : 'both',
			'paid'          => ! empty( $data['paid'] ) ? 1 : 0,
			'max_days_year' => isset( $data['max_days_year'] ) ? absint( $data['max_days_year'] ) : 0,
			'is_active'     => isset( $data['is_active'] ) ? (int) $data['is_active'] : 1,
			'updated_at'    => current_time( 'Y-m-d H:i:s' ),
		);
		if ( $id ) {
			$wpdb->update( WLSM_LEAVE_TYPES, $row, array( 'ID' => absint( $id ) ) );
			return absint( $id );
		}
		$row['created_at'] = current_time( 'Y-m-d H:i:s' );
		$wpdb->insert( WLSM_LEAVE_TYPES, $row );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Get or create balance row.
	 *
	 * @param string $person_type staff|student.
	 * @param int    $person_id Person ID.
	 * @param int    $leave_type_id Type ID.
	 * @param int    $session_id Session ID.
	 * @param int    $entitled Default entitled days.
	 * @return object|null
	 */
	public static function get_balance( $person_type, $person_id, $leave_type_id, $session_id, $entitled = 0 ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . WLSM_LEAVE_BALANCES . ' WHERE person_type = %s AND person_id = %d AND leave_type_id = %d AND session_id = %d LIMIT 1',
				sanitize_key( $person_type ),
				absint( $person_id ),
				absint( $leave_type_id ),
				absint( $session_id )
			)
		);
		if ( $row ) {
			return $row;
		}
		$wpdb->insert(
			WLSM_LEAVE_BALANCES,
			array(
				'person_type'   => sanitize_key( $person_type ),
				'person_id'     => absint( $person_id ),
				'leave_type_id' => absint( $leave_type_id ),
				'session_id'    => absint( $session_id ),
				'entitled'      => absint( $entitled ),
				'used'          => 0,
				'created_at'    => current_time( 'Y-m-d H:i:s' ),
			)
		);
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_LEAVE_BALANCES . ' WHERE ID = %d', $wpdb->insert_id ) );
	}

	/**
	 * Count leave days between dates.
	 *
	 * @param string $start_date Start.
	 * @param string $end_date End.
	 * @param bool   $half_day Half day.
	 * @return float
	 */
	public static function count_days( $start_date, $end_date = '', $half_day = false ) {
		if ( $half_day ) {
			return 0.5;
		}
		$start = new DateTime( $start_date );
		$end   = $end_date ? new DateTime( $end_date ) : clone $start;
		return (float) ( $start->diff( $end )->days + 1 );
	}

	/**
	 * Adjust used balance.
	 *
	 * @param string $person_type staff|student.
	 * @param int    $person_id Person ID.
	 * @param int    $leave_type_id Type ID.
	 * @param int    $session_id Session ID.
	 * @param float  $delta Days to add (negative to restore).
	 * @param int    $entitled Default entitled if creating.
	 * @return void
	 */
	public static function adjust_balance( $person_type, $person_id, $leave_type_id, $session_id, $delta, $entitled = 0 ) {
		if ( ! $leave_type_id ) {
			return;
		}
		global $wpdb;
		$balance = self::get_balance( $person_type, $person_id, $leave_type_id, $session_id, $entitled );
		if ( ! $balance ) {
			return;
		}
		$used = max( 0, floatval( $balance->used ) + floatval( $delta ) );
		$wpdb->update(
			WLSM_LEAVE_BALANCES,
			array(
				'used'       => $used,
				'updated_at' => current_time( 'Y-m-d H:i:s' ),
			),
			array( 'ID' => $balance->ID )
		);
	}

	/**
	 * Apply approval side effects: attendance sync + balance.
	 *
	 * @param object $leave Leave row.
	 * @param string $new_status New status.
	 * @param string $old_status Previous status.
	 * @param int    $session_id Session ID.
	 * @return void
	 */
	public static function apply_status_change( $leave, $new_status, $old_status, $session_id = 0 ) {
		$person_type = ! empty( $leave->admin_id ) ? 'staff' : 'student';
		$person_id   = ! empty( $leave->admin_id ) ? (int) $leave->admin_id : (int) $leave->student_record_id;
		$start       = $leave->start_date;
		$end         = ( ! empty( $leave->end_date ) && '0000-00-00' !== $leave->end_date ) ? $leave->end_date : '';
		$half_day    = ! empty( $leave->half_day );
		$days        = self::count_days( $start, $end, $half_day );
		$leave_type  = isset( $leave->leave_type_id ) ? (int) $leave->leave_type_id : 0;
		$entitled    = 0;
		if ( $leave_type ) {
			global $wpdb;
			$type = $wpdb->get_row( $wpdb->prepare( 'SELECT max_days_year FROM ' . WLSM_LEAVE_TYPES . ' WHERE ID = %d', $leave_type ) );
			if ( $type ) {
				$entitled = (int) $type->max_days_year;
			}
		}

		$was_approved = ( self::STATUS_APPROVED === $old_status );
		$is_approved  = ( self::STATUS_APPROVED === $new_status );

		if ( $is_approved && ! $was_approved ) {
			WLSM_Attendance_Service::sync_leave_range( $person_type, $person_id, $start, $end, 'lv', 'Approved leave', $half_day );
			self::adjust_balance( $person_type, $person_id, $leave_type, $session_id, $days, $entitled );
		} elseif ( $was_approved && ! $is_approved ) {
			WLSM_Attendance_Service::clear_leave_range( $person_type, $person_id, $start, $end );
			self::adjust_balance( $person_type, $person_id, $leave_type, $session_id, -$days, $entitled );
		}
	}

	/**
	 * Persist leave row fields including new columns.
	 *
	 * @param array $data Leave data.
	 * @param int   $id Existing ID.
	 * @return int|false
	 */
	public static function save_leave( $data, $id = 0 ) {
		global $wpdb;

		$status = isset( $data['status'] ) ? sanitize_key( $data['status'] ) : self::STATUS_PENDING;
		if ( isset( $data['is_approved'] ) && ! isset( $data['status'] ) ) {
			$status = self::status_from_approved( $data['is_approved'] );
		}

		$row = array(
			'description'        => isset( $data['description'] ) ? sanitize_text_field( $data['description'] ) : '',
			'start_date'         => isset( $data['start_date'] ) ? $data['start_date'] : null,
			'end_date'           => isset( $data['end_date'] ) ? $data['end_date'] : null,
			'is_approved'        => self::approved_from_status( $status ),
			'status'             => $status,
			'school_id'          => isset( $data['school_id'] ) ? absint( $data['school_id'] ) : null,
			'student_record_id'  => isset( $data['student_record_id'] ) ? absint( $data['student_record_id'] ) : null,
			'admin_id'           => isset( $data['admin_id'] ) ? absint( $data['admin_id'] ) : null,
			'leave_type_id'      => isset( $data['leave_type_id'] ) ? absint( $data['leave_type_id'] ) : null,
			'half_day'           => ! empty( $data['half_day'] ) ? 1 : 0,
			'attachment_id'      => isset( $data['attachment_id'] ) ? absint( $data['attachment_id'] ) : null,
			'approval_response'  => isset( $data['approval_response'] ) ? sanitize_textarea_field( $data['approval_response'] ) : null,
			'updated_at'         => current_time( 'Y-m-d H:i:s' ),
		);

		if ( isset( $data['approved_by'] ) ) {
			$approved_by = absint( $data['approved_by'] );
			$row['approved_by'] = $approved_by ? $approved_by : null;
		}
		if ( isset( $data['added_by'] ) ) {
			$added_by = absint( $data['added_by'] );
			$row['added_by'] = $added_by ? $added_by : null;
		}

		$old_status = self::STATUS_PENDING;
		if ( $id ) {
			$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_LEAVES . ' WHERE ID = %d', absint( $id ) ) );
			if ( $existing ) {
				$old_status = ! empty( $existing->status ) ? $existing->status : self::status_from_approved( $existing->is_approved );
			}
			$wpdb->update( WLSM_LEAVES, $row, array( 'ID' => absint( $id ) ) );
			$leave_id = absint( $id );
		} else {
			$row['created_at'] = current_time( 'Y-m-d H:i:s' );
			if ( empty( $row['added_by'] ) ) {
				$uid = get_current_user_id();
				$row['added_by'] = $uid ? absint( $uid ) : null;
			}
			$wpdb->insert( WLSM_LEAVES, $row );
			$leave_id = (int) $wpdb->insert_id;
		}

		$leave = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_LEAVES . ' WHERE ID = %d', $leave_id ) );
		if ( $leave ) {
			$session_id = isset( $data['session_id'] ) ? absint( $data['session_id'] ) : 0;
			self::apply_status_change( $leave, $status, $old_status, $session_id );

			if ( function_exists( 'wlsm_notify_leave_event' ) ) {
				wlsm_notify_leave_event( $leave, $status, $old_status );
			} elseif ( class_exists( 'WLSM_Notify' ) && method_exists( 'WLSM_Notify', 'notify_leave_event' ) ) {
				WLSM_Notify::notify_leave_event( $leave, $status, $old_status );
			}
		}

		return $leave_id;
	}
}
