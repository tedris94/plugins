<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Billing_Adapter.php';

/**
 * Activity enrollment helper using WLSM_ACTIVITY_ENROLLMENTS.
 */
class WLSM_Activity_Enrollment {

	/**
	 * Migrate serialized activities column into enrollment rows (first use).
	 *
	 * @param int $student_record_id Student record ID.
	 * @return int Number of enrollments created.
	 */
	public static function migrate_from_serialized( $student_record_id ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		if ( ! $student_record_id ) {
			return 0;
		}

		$activities = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT activities FROM ' . WLSM_STUDENT_RECORDS . ' WHERE ID = %d',
				$student_record_id
			)
		);

		if ( empty( $activities ) ) {
			return 0;
		}

		$activity_ids = maybe_unserialize( $activities );
		if ( ! is_array( $activity_ids ) || ! count( $activity_ids ) ) {
			return 0;
		}

		$created = 0;
		foreach ( $activity_ids as $activity_id ) {
			$activity_id = absint( $activity_id );
			if ( ! $activity_id ) {
				continue;
			}

			$exists = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT ID FROM ' . WLSM_ACTIVITY_ENROLLMENTS . ' WHERE student_record_id = %d AND activity_id = %d',
					$student_record_id,
					$activity_id
				)
			);

			if ( $exists ) {
				continue;
			}

			$wpdb->insert(
				WLSM_ACTIVITY_ENROLLMENTS,
				array(
					'student_record_id' => $student_record_id,
					'activity_id'         => $activity_id,
					'status'              => 'enrolled',
					'enrolled_at'         => current_time( 'mysql' ),
				)
			);
			++$created;
		}

		return $created;
	}

	/**
	 * Keep legacy serialized activities column in sync.
	 *
	 * @param int   $student_record_id Student record ID.
	 * @param array $activity_ids      Activity IDs.
	 */
	public static function sync_legacy_column( $student_record_id, $activity_ids ) {
		global $wpdb;

		$activity_ids = array_filter( array_map( 'absint', (array) $activity_ids ) );
		$activity_ids = array_values( array_unique( $activity_ids ) );

		$wpdb->update(
			WLSM_STUDENT_RECORDS,
			array(
				'activities' => serialize( $activity_ids ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'ID' => absint( $student_record_id ) )
		);
	}

	/**
	 * Count active enrollments for an activity.
	 *
	 * @param int $activity_id Activity ID.
	 * @return int
	 */
	public static function count_enrolled( $activity_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . WLSM_ACTIVITY_ENROLLMENTS . ' WHERE activity_id = %d AND status = %s',
				absint( $activity_id ),
				'enrolled'
			)
		);
	}

	/**
	 * Enroll a student in an activity with capacity and billing.
	 *
	 * @param int $student_record_id Student record ID.
	 * @param int $activity_id       Activity ID.
	 * @param int $school_id         School ID (optional, for invoices).
	 * @return array{status:string,enrollment_id:int}
	 */
	public static function enroll( $student_record_id, $activity_id, $school_id = 0, $create_invoice = false ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		$activity_id         = absint( $activity_id );
		$school_id           = absint( $school_id );

		$activity = WLSM_Helper::get_activity_fees( $activity_id );
		if ( empty( $activity ) ) {
			throw new Exception( esc_html__( 'Activity not found.', 'school-management' ) );
		}

		$existing = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT ID, status FROM ' . WLSM_ACTIVITY_ENROLLMENTS . ' WHERE student_record_id = %d AND activity_id = %d',
				$student_record_id,
				$activity_id
			)
		);

		$capacity = isset( $activity['capacity'] ) ? absint( $activity['capacity'] ) : 0;
		$status   = 'enrolled';

		if ( $capacity > 0 && self::count_enrolled( $activity_id ) >= $capacity ) {
			$status = 'waitlisted';
		}

		if ( $existing ) {
			if ( 'dropped' === $existing->status ) {
				$wpdb->update(
					WLSM_ACTIVITY_ENROLLMENTS,
					array(
						'status'     => $status,
						'updated_at' => current_time( 'mysql' ),
					),
					array( 'ID' => $existing->ID )
				);
				$enrollment_id = (int) $existing->ID;
			} else {
				return array(
					'status'        => $existing->status,
					'enrollment_id' => (int) $existing->ID,
				);
			}
		} else {
			$wpdb->insert(
				WLSM_ACTIVITY_ENROLLMENTS,
				array(
					'student_record_id' => $student_record_id,
					'activity_id'         => $activity_id,
					'status'              => $status,
					'enrolled_at'         => current_time( 'mysql' ),
				)
			);
			$enrollment_id = (int) $wpdb->insert_id;
		}

		if ( 'enrolled' === $status && ! empty( $activity['title'] ) ) {
			$label = sanitize_text_field( $activity['title'] );
			if ( ! WLSM_Billing_Adapter::fee_exists( $student_record_id, $label ) ) {
				$fee = WLSM_Billing_Adapter::upsert_student_fee(
					$student_record_id,
					$label,
					floatval( $activity['fees'] ),
					'one-time',
					'activity',
					$activity_id
				);

				if ( $create_invoice && $school_id && ! empty( $activity['fees'] ) ) {
					$session_id = $wpdb->get_var(
						$wpdb->prepare(
							'SELECT session_id FROM ' . WLSM_STUDENT_RECORDS . ' WHERE ID = %d',
							$student_record_id
						)
					);
					if ( $session_id ) {
						WLSM_Billing_Adapter::create_invoice(
							$student_record_id,
							$school_id,
							$session_id,
							$label,
							floatval( $activity['fees'] ),
							'one-time'
						);
					}
				}

				if ( ! empty( $fee['fee_id'] ) ) {
					$wpdb->update(
						WLSM_ACTIVITY_ENROLLMENTS,
						array(
							'fee_invoice_id' => $fee['fee_id'],
							'updated_at'     => current_time( 'mysql' ),
						),
						array( 'ID' => $enrollment_id )
					);
				}
			}
		}

		return array(
			'status'        => $status,
			'enrollment_id' => $enrollment_id,
		);
	}

	/**
	 * Drop a student from an activity.
	 *
	 * @param int $student_record_id Student record ID.
	 * @param int $activity_id       Activity ID.
	 * @return bool
	 */
	public static function drop( $student_record_id, $activity_id ) {
		global $wpdb;

		return (bool) $wpdb->update(
			WLSM_ACTIVITY_ENROLLMENTS,
			array(
				'status'     => 'dropped',
				'updated_at' => current_time( 'mysql' ),
			),
			array(
				'student_record_id' => absint( $student_record_id ),
				'activity_id'         => absint( $activity_id ),
			)
		);
	}

	/**
	 * Sync enrollments from an activity ID list (migrate, enroll, legacy column).
	 *
	 * @param int   $student_record_id Student record ID.
	 * @param array $activity_ids      Activity IDs.
	 * @param int   $school_id         School ID.
	 */
	public static function sync_student_activities( $student_record_id, $activity_ids, $school_id = 0, $create_invoice = false ) {
		self::migrate_from_serialized( $student_record_id );

		$activity_ids = array_filter( array_map( 'absint', (array) $activity_ids ) );
		$activity_ids = array_values( array_unique( $activity_ids ) );

		foreach ( $activity_ids as $activity_id ) {
			self::enroll( $student_record_id, $activity_id, $school_id, $create_invoice );
		}

		self::sync_legacy_column( $student_record_id, $activity_ids );
	}

	/**
	 * Fetch enrollments for a student.
	 *
	 * @param int $student_record_id Student record ID.
	 * @return array
	 */
	public static function get_student_enrollments( $student_record_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT ae.ID, ae.activity_id, ae.status, ae.enrolled_at, a.title, a.fees, a.capacity, a.venue
				FROM ' . WLSM_ACTIVITY_ENROLLMENTS . ' as ae
				JOIN ' . WLSM_ACTIVITIES . ' as a ON a.ID = ae.activity_id
				WHERE ae.student_record_id = %d AND ae.status != %s
				ORDER BY ae.enrolled_at DESC',
				absint( $student_record_id ),
				'dropped'
			)
		);
	}

	/**
	 * Fetch school activities available for portal enrollment.
	 *
	 * @param int $school_id School ID.
	 * @param int $class_id  Class ID.
	 * @return array
	 */
	public static function get_available_activities( $school_id, $class_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT a.ID, a.title, a.fees, a.capacity, a.venue, a.description
				FROM ' . WLSM_ACTIVITIES . ' as a
				WHERE a.school_id = %d AND a.class_id = %d AND a.is_approved = 1
				ORDER BY a.title ASC',
				absint( $school_id ),
				absint( $class_id )
			)
		);
	}
}
