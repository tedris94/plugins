<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Accountant.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/accountant/WLSM_Staff_Accountant.php';

/**
 * Calculates per-student, per-term fee balances for outstanding fee reminders.
 */
class SmsStudentBalanceService {

	/**
	 * Standard academic terms (excludes all_terms).
	 *
	 * @return array
	 */
	public static function get_academic_terms() {
		$terms = WLSM_Helper::fee_term_list();
		unset( $terms['all_terms'] );
		return $terms;
	}

	/**
	 * Build full balance profile for one student in the current session.
	 *
	 * @param int  $school_id         School ID.
	 * @param int  $session_id        Session ID.
	 * @param int  $student_record_id Student record ID.
	 * @param bool $include_prior     Include prior-session outstanding debts.
	 * @return array|null
	 */
	public static function get_student_balance( $school_id, $session_id, $student_record_id, $include_prior = true ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		$school_id         = absint( $school_id );
		$session_id        = absint( $session_id );

		if ( ! $student_record_id || ! $school_id || ! $session_id ) {
			return null;
		}

		$student = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT sr.ID, sr.name, sr.enrollment_number, sr.admission_number, sr.email, sr.parent_user_id,
					c.label as class_label, se.label as section_label, cs.class_id,
					ss.label as session_label, u.user_email as login_email, s.label as school_name
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
				LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
				LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
				WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d AND tf.ID IS NULL',
				$school_id,
				$session_id,
				$student_record_id
			)
		);

		if ( ! $student ) {
			return null;
		}

		$terms_data          = self::build_session_term_balances( $school_id, $session_id, $student_record_id, absint( $student->class_id ) );
		$prior_session_debts = array();

		if ( $include_prior && ! empty( $student->admission_number ) ) {
			$prior_session_debts = self::get_prior_session_debts( $school_id, $session_id, $student->admission_number );
		}

		$total_outstanding = self::sum_term_outstanding( $terms_data );
		foreach ( $prior_session_debts as $prior ) {
			$total_outstanding += isset( $prior['outstanding'] ) ? (float) $prior['outstanding'] : 0.0;
		}

		return array(
			'student_id'          => (int) $student->ID,
			'name'                => stripcslashes( $student->name ),
			'enrollment_number'   => $student->enrollment_number,
			'admission_number'    => $student->admission_number,
			'class_label'         => stripcslashes( $student->class_label ),
			'section_label'       => stripcslashes( $student->section_label ),
			'session_label'       => stripcslashes( $student->session_label ),
			'parent_email'        => self::resolve_parent_email( $student ),
			'terms'               => $terms_data,
			'prior_session_debts' => $prior_session_debts,
			'total_outstanding'   => $total_outstanding,
		);
	}

	/**
	 * Term-wise balances for one student record in a session.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @param int $class_id          Class ID.
	 * @return array
	 */
	public static function build_session_term_balances( $school_id, $session_id, $student_record_id, $class_id ) {
		$term_labels = self::get_academic_terms();
		$result      = array();

		foreach ( $term_labels as $term_key => $term_label ) {
			$term_totals = WLSM_Staff_Accountant::get_student_term_report_totals(
				$school_id,
				$session_id,
				$student_record_id,
				$term_key
			);

			$fee_lines = self::get_term_fee_lines(
				$school_id,
				$session_id,
				$student_record_id,
				$class_id,
				$term_key
			);

			$payable     = (float) $term_totals['payable'];
			$paid        = (float) $term_totals['paid'];
			$outstanding = (float) $term_totals['due'];
			$has_fees    = $payable > 0 || ! empty( $fee_lines );
			$cleared     = $has_fees && $outstanding <= 0.009;

			$result[ $term_key ] = array(
				'key'         => $term_key,
				'label'       => $term_label,
				'fee_lines'   => $fee_lines,
				'payable'     => $payable,
				'paid'        => $paid,
				'outstanding' => $outstanding,
				'has_fees'    => $has_fees,
				'cleared'     => $cleared,
			);
		}

		return $result;
	}

	/**
	 * Aggregate fee line amounts for a term across all student invoices.
	 *
	 * @param int    $school_id         School ID.
	 * @param int    $session_id        Session ID.
	 * @param int    $student_record_id Student record ID.
	 * @param int    $class_id          Class ID.
	 * @param string $term              Term key.
	 * @return array<int, array{label:string,amount:float}>
	 */
	public static function get_term_fee_lines( $school_id, $session_id, $student_record_id, $class_id, $term ) {
		global $wpdb;

		$invoices = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT i.amount, i.fee_list, COALESCE(SUM(p.amount), 0) as paid_total
				FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				WHERE sr.ID = %d AND sr.session_id = %d
				GROUP BY i.ID',
				$student_record_id,
				$session_id
			)
		);

		if ( empty( $invoices ) ) {
			return array();
		}

		$fee_term_map       = self::build_fee_term_map( $school_id, $invoices );
		$fee_term_label_map = self::build_fee_term_label_map( $school_id, $session_id, $class_id );
		$aggregated         = array();

		foreach ( $invoices as $invoice ) {
			$fee_list = self::parse_fee_list( $invoice->fee_list );
			if ( ! is_array( $fee_list ) ) {
				continue;
			}

			// Skip fully settled invoices for fee line totals (term totals still include partial).
			$invoice_amount = (float) $invoice->amount;
			$paid_total     = (float) $invoice->paid_total;
			if ( $invoice_amount > 0 && $paid_total >= $invoice_amount - 0.009 ) {
				continue;
			}

			foreach ( $fee_list as $fee_row ) {
				if ( ! is_array( $fee_row ) ) {
					continue;
				}
				$fee_term = WLSM_M_Staff_Accountant::resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map );
				if ( $fee_term !== $term ) {
					continue;
				}
				$label  = isset( $fee_row['label'] ) ? trim( wp_unslash( (string) $fee_row['label'] ) ) : esc_html__( 'Fee', 'school-management' );
				$amount = isset( $fee_row['discounted_amount'] ) ? (float) $fee_row['discounted_amount'] : ( isset( $fee_row['amount'] ) ? (float) $fee_row['amount'] : 0.0 );
				$amount = max( 0, $amount );
				if ( $amount <= 0 ) {
					continue;
				}
				if ( ! isset( $aggregated[ $label ] ) ) {
					$aggregated[ $label ] = 0.0;
				}
				$aggregated[ $label ] += $amount;
			}
		}

		$lines = array();
		foreach ( $aggregated as $label => $amount ) {
			$lines[] = array(
				'label'  => $label,
				'amount' => $amount,
			);
		}

		return $lines;
	}

	/**
	 * Outstanding balances from prior academic sessions (same admission number).
	 *
	 * @param int    $school_id        School ID.
	 * @param int    $current_session  Current session ID.
	 * @param string $admission_number Admission number.
	 * @return array
	 */
	public static function get_prior_session_debts( $school_id, $current_session, $admission_number ) {
		global $wpdb;

		$admission_number = trim( (string) $admission_number );
		if ( '' === $admission_number ) {
			return array();
		}

		$prior_students = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT sr.ID, sr.session_id, ss.label as session_label, cs.class_id
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
				WHERE cs.school_id = %d AND sr.admission_number = %s AND sr.session_id != %d AND tf.ID IS NULL
				ORDER BY ss.start_date ASC',
				absint( $school_id ),
				$admission_number,
				absint( $current_session )
			)
		);

		$debts = array();
		foreach ( $prior_students as $prior_student ) {
			$terms       = self::build_session_term_balances(
				$school_id,
				$prior_student->session_id,
				$prior_student->ID,
				absint( $prior_student->class_id )
			);
			$outstanding = self::sum_term_outstanding( $terms );
			if ( $outstanding <= 0.009 ) {
				continue;
			}
			$debts[] = array(
				'session_id'    => (int) $prior_student->session_id,
				'session_label' => stripcslashes( $prior_student->session_label ),
				'terms'         => $terms,
				'outstanding'   => $outstanding,
			);
		}

		return $debts;
	}

	/**
	 * Sum outstanding across term buckets.
	 *
	 * @param array $terms Term balance array.
	 * @return float
	 */
	public static function sum_term_outstanding( $terms ) {
		$total = 0.0;
		foreach ( $terms as $term ) {
			if ( ! empty( $term['outstanding'] ) ) {
				$total += (float) $term['outstanding'];
			}
		}
		return $total;
	}

	/**
	 * Student email field used for notifications (primary grouping key).
	 *
	 * @param object $student Student DB row.
	 * @return string
	 */
	public static function resolve_student_notification_email( $student ) {
		if ( empty( $student->email ) ) {
			return '';
		}
		$email = trim( (string) $student->email );
		return is_email( $email ) ? strtolower( $email ) : '';
	}

	/**
	 * Resolve notification email with fallbacks (login / parent user).
	 *
	 * @param object $student Student DB row.
	 * @return string
	 */
	public static function resolve_parent_email( $student ) {
		$email = self::resolve_student_notification_email( $student );
		if ( '' !== $email ) {
			return $email;
		}
		if ( ! empty( $student->login_email ) ) {
			$email = $student->login_email;
		} elseif ( ! empty( $student->parent_user_id ) ) {
			$parent = get_userdata( absint( $student->parent_user_id ) );
			if ( $parent && ! empty( $parent->user_email ) ) {
				$email = $parent->user_email;
			}
		}
		return strtolower( trim( (string) $email ) );
	}

	/**
	 * Parse serialized/json fee_list column.
	 *
	 * @param string $raw_fee_list Raw value.
	 * @return array|false
	 */
	public static function parse_fee_list( $raw_fee_list ) {
		if ( ! is_string( $raw_fee_list ) || '' === $raw_fee_list ) {
			return false;
		}
		$candidates = array( $raw_fee_list, stripslashes( $raw_fee_list ) );
		if ( function_exists( 'wp_unslash' ) ) {
			$candidates[] = wp_unslash( $raw_fee_list );
		}
		foreach ( $candidates as $candidate ) {
			$parsed = function_exists( 'maybe_unserialize' ) ? maybe_unserialize( $candidate ) : @unserialize( $candidate );
			if ( is_array( $parsed ) && ! empty( $parsed ) ) {
				return $parsed;
			}
			$json = json_decode( $candidate, true );
			if ( is_array( $json ) && ! empty( $json ) ) {
				return $json;
			}
		}
		return false;
	}

	/**
	 * @param int   $school_id School ID.
	 * @param array $invoices  Invoice rows with fee_list.
	 * @return array
	 */
	private static function build_fee_term_map( $school_id, $invoices ) {
		global $wpdb;

		$all_fee_type_ids = array();
		foreach ( $invoices as $invoice ) {
			$fee_list = self::parse_fee_list( $invoice->fee_list );
			if ( ! is_array( $fee_list ) ) {
				continue;
			}
			foreach ( $fee_list as $fee_row ) {
				if ( ! is_array( $fee_row ) ) {
					continue;
				}
				$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
				if ( $fee_type_id > 0 ) {
					$all_fee_type_ids[] = $fee_type_id;
				}
			}
		}

		$fee_term_map     = array();
		$all_fee_type_ids = array_values( array_unique( array_filter( $all_fee_type_ids ) ) );
		if ( empty( $all_fee_type_ids ) ) {
			return $fee_term_map;
		}

		$fee_ids_sql = implode( ',', array_map( 'absint', $all_fee_type_ids ) );
		$fee_rows    = $wpdb->get_results(
			'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . $fee_ids_sql . ')'
		);
		foreach ( $fee_rows as $fee_row ) {
			$fee_term_map[ absint( $fee_row->ID ) ] = isset( $fee_row->term ) ? trim( (string) $fee_row->term ) : '';
		}

		return $fee_term_map;
	}

	/**
	 * @param int $school_id  School ID.
	 * @param int $session_id Session ID.
	 * @param int $class_id   Class ID.
	 * @return array
	 */
	private static function build_fee_term_label_map( $school_id, $session_id, $class_id ) {
		global $wpdb;

		$fee_term_label_map = array();
		$class_id           = absint( $class_id );
		if ( $class_id <= 0 ) {
			return $fee_term_label_map;
		}

		$class_fee_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT label, term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND class_id = %d AND (session_id = %d OR session_id IS NULL)',
				$school_id,
				$class_id,
				$session_id
			)
		);
		foreach ( $class_fee_rows as $class_fee_row ) {
			$fee_label_key = strtolower( trim( wp_unslash( (string) $class_fee_row->label ) ) );
			if ( '' === $fee_label_key ) {
				continue;
			}
			if ( ! isset( $fee_term_label_map[ $fee_label_key ] ) ) {
				$fee_term_label_map[ $fee_label_key ] = isset( $class_fee_row->term ) ? trim( (string) $class_fee_row->term ) : '';
			}
		}

		return $fee_term_label_map;
	}
}
