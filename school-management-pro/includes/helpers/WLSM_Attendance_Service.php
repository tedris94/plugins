<?php
defined( 'ABSPATH' ) || die();

/**
 * Unified attendance upsert for students and staff.
 */
class WLSM_Attendance_Service {

	/**
	 * Check whether a student meets the school's minimum attendance requirement for exams.
	 *
	 * @param int $student_record_id Student record ID.
	 * @param int $school_id School ID.
	 * @return array{eligible:bool,message:string,percentage:float}
	 */
	public static function check_exam_eligibility( $student_record_id, $school_id ) {
		$min_pct = get_option( 'wlsm_min_attendance_percent_' . absint( $school_id ) );
		if ( '' === $min_pct || false === $min_pct ) {
			$min_pct = get_option( 'wlsm_min_attendance_percent' );
		}

		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_General.php';
		$stats = WLSM_M_Staff_General::get_student_attendance_stats( $student_record_id );
		$percentage = isset( $stats['percentage_value'] ) ? floatval( $stats['percentage_value'] ) : 0;

		if ( '' === $min_pct || false === $min_pct ) {
			return array(
				'eligible'   => true,
				'message'    => '',
				'percentage' => $percentage,
			);
		}

		$eligible = $percentage >= floatval( $min_pct );
		$message  = $eligible ? '' : sprintf(
			esc_html__( 'Minimum attendance required is %1$s%%. Current attendance is %2$s%%.', 'school-management' ),
			floatval( $min_pct ),
			$percentage
		);

		return array(
			'eligible'   => $eligible,
			'message'    => $message,
			'percentage' => $percentage,
		);
	}

	/**
	 * Upsert student day or subject attendance.
	 *
	 * @param string   $attendance_date Y-m-d.
	 * @param int      $student_record_id Student record ID.
	 * @param string   $status Status code.
	 * @param string   $reason Reason text.
	 * @param int|null $subject_id Subject ID or 0/null for day-level.
	 * @return bool
	 */
	public static function upsert_student( $attendance_date, $student_record_id, $status, $reason = '', $subject_id = 0 ) {
		global $wpdb;

		$attendance_date    = sanitize_text_field( $attendance_date );
		$student_record_id  = absint( $student_record_id );
		$status             = sanitize_text_field( $status );
		$reason             = sanitize_text_field( $reason );
		$subject_id         = absint( $subject_id );
		$added_by           = get_current_user_id();
		$added_by           = $added_by ? absint( $added_by ) : null;
		$now                = current_time( 'Y-m-d H:i:s' );

		if ( empty( $status ) ) {
			if ( $subject_id ) {
				$wpdb->delete(
					WLSM_ATTENDANCE,
					array(
						'attendance_date'   => $attendance_date,
						'student_record_id' => $student_record_id,
						'subject_id'        => $subject_id,
					)
				);
			} else {
				$wpdb->query(
					$wpdb->prepare(
						'DELETE FROM ' . WLSM_ATTENDANCE . ' WHERE attendance_date = %s AND student_record_id = %d AND (subject_id IS NULL OR subject_id = 0)',
						$attendance_date,
						$student_record_id
					)
				);
			}
			return true;
		}

		if ( $subject_id ) {
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT ID FROM ' . WLSM_ATTENDANCE . ' WHERE attendance_date = %s AND student_record_id = %d AND subject_id = %d LIMIT 1',
					$attendance_date,
					$student_record_id,
					$subject_id
				)
			);
		} else {
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT ID FROM ' . WLSM_ATTENDANCE . ' WHERE attendance_date = %s AND student_record_id = %d AND (subject_id IS NULL OR subject_id = 0) LIMIT 1',
					$attendance_date,
					$student_record_id
				)
			);
		}

		$data = array(
			'attendance_date'   => $attendance_date,
			'student_record_id' => $student_record_id,
			'status'            => $status,
			'reason'            => $reason,
			'subject_id'        => $subject_id ? $subject_id : 0,
			'subject_norm'      => $subject_id ? $subject_id : 0,
			'updated_at'        => $now,
		);
		if ( $added_by ) {
			$data['added_by'] = $added_by;
		}

		if ( $existing ) {
			return false !== $wpdb->update( WLSM_ATTENDANCE, $data, array( 'ID' => $existing->ID ) );
		}

		$data['created_at'] = $now;
		return false !== $wpdb->insert( WLSM_ATTENDANCE, $data );
	}

	/**
	 * Upsert staff attendance.
	 *
	 * @param string $attendance_date Y-m-d.
	 * @param int    $admin_id Admin ID.
	 * @param string $status Status.
	 * @param string $reason Reason.
	 * @param string $check_in Optional H:i:s.
	 * @param string $check_out Optional H:i:s.
	 * @return bool
	 */
	public static function upsert_staff( $attendance_date, $admin_id, $status, $reason = '', $check_in = null, $check_out = null ) {
		global $wpdb;

		$attendance_date = sanitize_text_field( $attendance_date );
		$admin_id        = absint( $admin_id );
		$status          = sanitize_text_field( $status );
		$reason          = sanitize_text_field( $reason );
		$added_by        = get_current_user_id();
		$added_by        = $added_by ? absint( $added_by ) : null;
		$now             = current_time( 'Y-m-d H:i:s' );

		if ( empty( $status ) ) {
			$wpdb->delete(
				WLSM_STAFF_ATTENDANCE,
				array(
					'attendance_date' => $attendance_date,
					'admin_id'        => $admin_id,
				)
			);
			return true;
		}

		$existing = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT ID FROM ' . WLSM_STAFF_ATTENDANCE . ' WHERE attendance_date = %s AND admin_id = %d LIMIT 1',
				$attendance_date,
				$admin_id
			)
		);

		$data = array(
			'attendance_date' => $attendance_date,
			'admin_id'        => $admin_id,
			'status'          => $status,
			'reason'          => $reason,
			'check_in'        => $check_in,
			'check_out'       => $check_out,
			'updated_at'      => $now,
		);
		if ( $added_by ) {
			$data['added_by'] = $added_by;
		}

		if ( $existing ) {
			return false !== $wpdb->update( WLSM_STAFF_ATTENDANCE, $data, array( 'ID' => $existing->ID ) );
		}

		$data['created_at'] = $now;
		return false !== $wpdb->insert( WLSM_STAFF_ATTENDANCE, $data );
	}

	/**
	 * Mark leave status for a date range (inclusive).
	 *
	 * @param string $person_type staff|student.
	 * @param int    $person_id Admin or student_record ID.
	 * @param string $start_date Y-m-d.
	 * @param string $end_date Y-m-d or empty.
	 * @param string $status Default lv.
	 * @param string $reason Reason.
	 * @param bool   $half_day If true use hd.
	 * @return void
	 */
	public static function sync_leave_range( $person_type, $person_id, $start_date, $end_date = '', $status = 'lv', $reason = 'Approved leave', $half_day = false ) {
		$start = new DateTime( $start_date );
		$end   = $end_date ? new DateTime( $end_date ) : clone $start;
		if ( $half_day ) {
			$status = 'hd';
		}

		$period = new DatePeriod( $start, new DateInterval( 'P1D' ), ( clone $end )->modify( '+1 day' ) );
		foreach ( $period as $day ) {
			$date = $day->format( 'Y-m-d' );
			if ( 'staff' === $person_type ) {
				self::upsert_staff( $date, $person_id, $status, $reason );
			} else {
				self::upsert_student( $date, $person_id, $status, $reason, 0 );
			}
		}
	}

	/**
	 * Clear leave-marked attendance for a range (only lv/hd with leave reason).
	 *
	 * @param string $person_type staff|student.
	 * @param int    $person_id Person ID.
	 * @param string $start_date Start.
	 * @param string $end_date End.
	 * @return void
	 */
	public static function clear_leave_range( $person_type, $person_id, $start_date, $end_date = '' ) {
		global $wpdb;

		$start = new DateTime( $start_date );
		$end   = $end_date ? new DateTime( $end_date ) : clone $start;
		$period = new DatePeriod( $start, new DateInterval( 'P1D' ), ( clone $end )->modify( '+1 day' ) );

		foreach ( $period as $day ) {
			$date = $day->format( 'Y-m-d' );
			if ( 'staff' === $person_type ) {
				$wpdb->query(
					$wpdb->prepare(
						'DELETE FROM ' . WLSM_STAFF_ATTENDANCE . ' WHERE attendance_date = %s AND admin_id = %d AND status IN ("lv","hd")',
						$date,
						absint( $person_id )
					)
				);
			} else {
				$wpdb->query(
					$wpdb->prepare(
						'DELETE FROM ' . WLSM_ATTENDANCE . ' WHERE attendance_date = %s AND student_record_id = %d AND status IN ("lv","hd") AND (subject_id IS NULL OR subject_id = 0)',
						$date,
						absint( $person_id )
					)
				);
			}
		}
	}

	/**
	 * Whether staff has approved leave on a date.
	 *
	 * @param int    $admin_id Admin ID.
	 * @param string $date Y-m-d.
	 * @return bool
	 */
	public static function staff_on_leave( $admin_id, $date ) {
		global $wpdb;
		$id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT ID FROM ' . WLSM_LEAVES . ' WHERE admin_id = %d AND is_approved = 1
				AND start_date <= %s AND (end_date IS NULL OR end_date = "0000-00-00" OR end_date >= %s) LIMIT 1',
				absint( $admin_id ),
				$date,
				$date
			)
		);
		return ! empty( $id );
	}

	/**
	 * Whether student has approved leave on a date.
	 *
	 * @param int    $student_record_id Student record ID.
	 * @param string $date Y-m-d.
	 * @return bool
	 */
	public static function student_on_leave( $student_record_id, $date ) {
		global $wpdb;
		$id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT ID FROM ' . WLSM_LEAVES . ' WHERE student_record_id = %d AND is_approved = 1
				AND start_date <= %s AND (end_date IS NULL OR end_date = "0000-00-00" OR end_date >= %s) LIMIT 1',
				absint( $student_record_id ),
				$date,
				$date
			)
		);
		return ! empty( $id );
	}
}
