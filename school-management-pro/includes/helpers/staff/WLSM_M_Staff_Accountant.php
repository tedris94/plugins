<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Config.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Invoice.php';

class WLSM_M_Staff_Accountant {
	public static function get_invoices_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INVOICES );
	}

	public static function get_consolidated_fee_reminder_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_CONSOLIDATED_FEE_REMINDER );
	}

	public static function get_invoice_emails_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INVOICE_EMAILS );
	}

	public static function get_receipt_emails_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_RECEIPT_EMAILS );
	}

	public static function get_due_date_reminders_page_url() {
		return self::get_consolidated_fee_reminder_page_url();
	}

	public static function get_payment_method_statistics($school_id, $session_id) {
		global $wpdb;

		$payments_table = WLSM_PAYMENTS;
		$invoices_table = WLSM_INVOICES;
		$students_table = WLSM_STUDENT_RECORDS;
		$sessions_table = WLSM_SESSIONS;

		// Get payments grouped by payment method
		$payments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.payment_method, SUM(p.amount) as total_amount, COUNT(p.ID) as payment_count,
				COUNT(DISTINCT p.invoice_id) as invoice_count
				FROM {$payments_table} as p
				JOIN {$invoices_table} as i ON i.ID = p.invoice_id
				JOIN {$students_table} as sr ON sr.ID = p.student_record_id
				JOIN {$sessions_table} as ss ON ss.ID = sr.session_id
				WHERE p.school_id = %d
				AND ss.ID = %d
				GROUP BY p.payment_method",
				$school_id,
				$session_id
			)
		);

		$payment_statistics = array();
		foreach ($payments as $payment) {
			$payment_statistics[$payment->payment_method] = array(
				'amount' => $payment->total_amount,
				'count' => $payment->payment_count,
				'invoice_count' => $payment->invoice_count
			);
		}

		return $payment_statistics;
	}

	public static function 	fetch_invoices_query( $school_id, $session_id, $filter ) {
		require WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/partials/fetch_invoices_query.php';

		$session_sql = empty( $skip_session_filter ) ? ( ' AND ss.ID = ' . absint( $session_id ) ) : '';

		$query = 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.father_name,  sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, i.fee_list as invoice_fee_list, cs.class_id as student_class_id, ss.label as session_label, sr.session_id as student_session_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = ' . absint( $school_id ) . $session_sql . $where;
		return $query;
	}

	/**
	 * Human-readable fee term(s) for an invoice from serialized fee_list.
	 *
	 * @param string $fee_list_raw Raw fee_list column value.
	 * @param int    $school_id    School ID.
	 * @param int    $session_id   Session ID.
	 * @param int    $class_id     Student class ID (wp_wlsm_class_school.class_id).
	 * @return string
	 */
	public static function get_invoice_terms_display_text( $fee_list_raw, $school_id, $session_id, $class_id ) {
		global $wpdb;

		$fee_terms = WLSM_Helper::fee_term_list();
		unset( $fee_terms['all_terms'] );

		$parse_fee_list = function( $raw_fee_list ) {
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
		};

		$fee_list = $parse_fee_list( $fee_list_raw );
		if ( ! is_array( $fee_list ) || empty( $fee_list ) ) {
			return '-';
		}

		$all_fee_type_ids = array();
		foreach ( $fee_list as $fee_row ) {
			if ( ! is_array( $fee_row ) ) {
				continue;
			}
			$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
			if ( $fee_type_id > 0 ) {
				$all_fee_type_ids[] = $fee_type_id;
			}
		}

		$fee_term_map = array();
		$all_fee_type_ids = array_values( array_unique( array_filter( $all_fee_type_ids ) ) );
		if ( ! empty( $all_fee_type_ids ) ) {
			$fee_ids_sql = implode( ',', array_map( 'absint', $all_fee_type_ids ) );
			$fee_rows    = $wpdb->get_results(
				'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . $fee_ids_sql . ')'
			);
			foreach ( $fee_rows as $fee_row ) {
				$fee_term_map[ absint( $fee_row->ID ) ] = isset( $fee_row->term ) ? trim( (string) $fee_row->term ) : '';
			}
		}

		$fee_term_label_map = array();
		$class_id           = absint( $class_id );
		if ( $class_id > 0 ) {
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
		}

		$term_keys = array();
		foreach ( $fee_list as $fee_row ) {
			$fee_term = self::resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map );
			if ( '' !== $fee_term && isset( $fee_terms[ $fee_term ] ) ) {
				$term_keys[ $fee_term ] = $fee_terms[ $fee_term ];
			} elseif ( '' !== $fee_term ) {
				$term_keys[ $fee_term ] = $fee_term;
			}
		}

		if ( empty( $term_keys ) ) {
			return '-';
		}

		return implode( ', ', array_values( $term_keys ) );
	}

	/**
	 * Resolve academic term for one fee_list line (same rules as list display).
	 *
	 * @param array  $fee_row            One fee_list row.
	 * @param array  $fee_term_map       fee_type_id => term.
	 * @param array  $fee_term_label_map strtolower label => term.
	 * @return string Term key or empty.
	 */
	public static function resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map ) {
		if ( ! is_array( $fee_row ) ) {
			return '';
		}
		$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
		$fee_term    = isset( $fee_row['term'] ) ? trim( (string) $fee_row['term'] ) : '';
		if ( '' === $fee_term && $fee_type_id > 0 && isset( $fee_term_map[ $fee_type_id ] ) ) {
			$fee_term = $fee_term_map[ $fee_type_id ];
		}
		if ( '' === $fee_term && ! empty( $fee_row['label'] ) ) {
			$fee_label_key = strtolower( trim( wp_unslash( (string) $fee_row['label'] ) ) );
			if ( isset( $fee_term_label_map[ $fee_label_key ] ) ) {
				$fee_term = $fee_term_label_map[ $fee_label_key ];
			}
		}
		return $fee_term;
	}

	/**
	 * Whether an invoice fee_list includes at least one line for the given term (display/filter parity).
	 *
	 * @param string $fee_list_raw Raw fee_list column.
	 * @param string $term         Term key.
	 * @param int    $school_id    School ID.
	 * @param int    $session_id   Session ID.
	 * @param int    $class_id     Student class ID.
	 * @return bool
	 */
	public static function invoice_fee_list_has_term( $fee_list_raw, $term, $school_id, $session_id, $class_id ) {
		$term = trim( (string) $term );
		if ( '' === $term ) {
			return true;
		}

		$parse_fee_list = function( $raw ) {
			if ( ! is_string( $raw ) || '' === $raw ) {
				return false;
			}
			$candidates = array( $raw, stripslashes( $raw ) );
			if ( function_exists( 'wp_unslash' ) ) {
				$candidates[] = wp_unslash( $raw );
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
		};

		$fee_list = $parse_fee_list( $fee_list_raw );
		if ( ! is_array( $fee_list ) || empty( $fee_list ) ) {
			return false;
		}

		global $wpdb;

		$all_fee_type_ids = array();
		foreach ( $fee_list as $fee_row ) {
			if ( ! is_array( $fee_row ) ) {
				continue;
			}
			$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
			if ( $fee_type_id > 0 ) {
				$all_fee_type_ids[] = $fee_type_id;
			}
		}

		$fee_term_map = array();
		$all_fee_type_ids = array_values( array_unique( array_filter( $all_fee_type_ids ) ) );
		if ( ! empty( $all_fee_type_ids ) ) {
			$fee_ids_sql = implode( ',', array_map( 'absint', $all_fee_type_ids ) );
			$fee_rows    = $wpdb->get_results(
				'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . $fee_ids_sql . ')'
			);
			foreach ( $fee_rows as $fee_row ) {
				$fee_term_map[ absint( $fee_row->ID ) ] = isset( $fee_row->term ) ? trim( (string) $fee_row->term ) : '';
			}
		}

		$fee_term_label_map = array();
		$class_id           = absint( $class_id );
		if ( $class_id > 0 ) {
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
		}

		foreach ( $fee_list as $fee_row ) {
			if ( self::resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map ) === $term ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * SQL fragment: invoices with at least one fee_list line for this term.
	 *
	 * Matches explicit term in fee_list and implied term via fee_type_id / fee label (new invoices
	 * often omit term on lines; display resolves from the fee catalog).
	 *
	 * @param string $term      Fee term key (e.g. first_term, second_term).
	 * @param int    $school_id School ID (required for catalog fallback).
	 * @return string Empty string or " AND (...)" clause (expects invoice alias i).
	 */
	public static function get_invoice_term_sql_filter( $term, $school_id = 0 ) {
		global $wpdb;

		$term = trim( (string) $term );
		if ( '' === $term || in_array( strtolower( $term ), array( 'all', 'all_terms', 'null', 'undefined' ), true ) ) {
			return '';
		}

		$school_id = absint( $school_id );
		$len       = strlen( $term );
		$tl        = $wpdb->esc_like( $term );

		$likes = array(
			'%"term":"' . $tl . '%',
			'%"term": "' . $tl . '%',
			'%;s:' . $len . ':"' . $tl . '"%',
			'%s:' . $len . ':"' . $tl . '"%',
		);

		if ( $school_id > 0 ) {
			$fee_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT ID, label FROM ' . WLSM_FEES . ' WHERE school_id = %d AND term = %s',
					$school_id,
					$term
				)
			);
			if ( ! empty( $fee_rows ) ) {
				$fk     = 'fee_type_id';
				$fk_len = strlen( $fk );
				foreach ( $fee_rows as $fee_row ) {
					$fid = absint( $fee_row->ID );
					if ( $fid < 1 ) {
						continue;
					}
					$likes[] = '%"fee_type_id":' . $fid . '%';
					$likes[] = '%"fee_type_id":"' . $fid . '"%';
					$likes[] = '%;s:' . $fk_len . ':"' . $fk . '";i:' . $fid . ';%';
					$likes[] = '%s:' . $fk_len . ':"' . $fk . '";i:' . $fid . ';%';
				}
			}
		}

		$likes = array_values( array_unique( $likes ) );
		if ( empty( $likes ) ) {
			return '';
		}

		$placeholders = implode( ' OR ', array_fill( 0, count( $likes ), 'i.fee_list LIKE %s' ) );
		$sql          = ' AND ( i.fee_list IS NOT NULL AND i.fee_list != \'\' AND ( ' . $placeholders . ' ) )';

		return call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $sql ), $likes ) );
	}

	/**
	 * Payable/paid for one invoice limited to fee_list lines matching the given term.
	 *
	 * @param string $fee_list_raw   Raw fee_list column.
	 * @param float  $invoice_amount Full invoice amount.
	 * @param float  $paid_total     Total paid on invoice.
	 * @param string $term           Term key.
	 * @param int    $school_id      School ID.
	 * @param int    $session_id     Session ID.
	 * @param int    $class_id       Student class ID.
	 * @return array{payable:float,paid:float,due:float}
	 */
	public static function get_invoice_term_amounts_for_row( $fee_list_raw, $invoice_amount, $paid_total, $term, $school_id, $session_id, $class_id ) {
		$totals = array(
			'payable' => 0.0,
			'paid'    => 0.0,
			'due'     => 0.0,
		);

		$term = trim( (string) $term );
		if ( '' === $term ) {
			return $totals;
		}

		if ( ! self::invoice_fee_list_has_term( $fee_list_raw, $term, $school_id, $session_id, $class_id ) ) {
			return $totals;
		}

		$parse_fee_list = function( $raw_fee_list ) {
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
		};

		$fee_list = $parse_fee_list( $fee_list_raw );
		if ( ! is_array( $fee_list ) || empty( $fee_list ) ) {
			return $totals;
		}

		global $wpdb;

		$all_fee_type_ids = array();
		foreach ( $fee_list as $fee_row ) {
			if ( ! is_array( $fee_row ) ) {
				continue;
			}
			$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
			if ( $fee_type_id > 0 ) {
				$all_fee_type_ids[] = $fee_type_id;
			}
		}

		$fee_term_map       = array();
		$fee_term_label_map = array();
		$all_fee_type_ids   = array_values( array_unique( array_filter( $all_fee_type_ids ) ) );
		if ( ! empty( $all_fee_type_ids ) ) {
			$fee_ids_sql = implode( ',', array_map( 'absint', $all_fee_type_ids ) );
			$fee_rows    = $wpdb->get_results(
				'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . $fee_ids_sql . ')'
			);
			foreach ( $fee_rows as $fee_row ) {
				$fee_term_map[ absint( $fee_row->ID ) ] = isset( $fee_row->term ) ? trim( (string) $fee_row->term ) : '';
			}
		}

		$class_id = absint( $class_id );
		if ( $class_id > 0 ) {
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
		}

		$term_payable_for_invoice = 0.0;
		foreach ( $fee_list as $fee_row ) {
			if ( ! is_array( $fee_row ) ) {
				continue;
			}
			$fee_term = self::resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map );
			if ( $fee_term !== $term ) {
				continue;
			}
			$fee_amount = isset( $fee_row['discounted_amount'] ) ? (float) $fee_row['discounted_amount'] : ( isset( $fee_row['amount'] ) ? (float) $fee_row['amount'] : 0.0 );
			$term_payable_for_invoice += max( 0, $fee_amount );
		}

		if ( $term_payable_for_invoice <= 0 ) {
			return $totals;
		}

		$invoice_amount       = (float) $invoice_amount;
		$paid_total           = (float) $paid_total;
		$paid_ratio           = min( 1, $paid_total / max( $invoice_amount, 0.01 ) );
		$term_paid_for_invoice = min( $term_payable_for_invoice, $term_payable_for_invoice * $paid_ratio );

		$totals['payable'] = $term_payable_for_invoice;
		$totals['paid']    = $term_paid_for_invoice;
		$totals['due']     = max( 0, $term_payable_for_invoice - $term_paid_for_invoice );

		return $totals;
	}

	public static function 	fetch_invoices_query_collect_payments( $school_id, $session_id, $filter ) {


		require WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/partials/fetch_invoices_query.php';

		$session_sql = empty( $skip_session_filter ) ? ( ' AND ss.ID = ' . absint( $session_id ) ) : '';

		$query = 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.father_name,  sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, i.fee_list as invoice_fee_list, cs.class_id as student_class_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = ' . absint( $school_id ) . $session_sql . $where;
		return $query;
	}

		public static function fetch_invoices_report($school_id, $session_id, $filter) {
		require WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/partials/fetch_invoices_query.php';

		// Check if payment method filter is applied
		$payment_method_condition = '';
		if (!empty($filter['payment_method'])) {
			$payment_method_condition = " AND payment_method = '" . esc_sql($filter['payment_method']) . "'";
		}

		$query = 'SELECT sr.ID as student_record_id, COALESCE(SUM(i.amount)) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount) - COALESCE(SUM(p.amount), 0)) as due , sr.name as student_name, sr.father_name, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label FROM ' . WLSM_STUDENT_RECORDS . ' as sr
		JOIN ' . WLSM_INVOICES . ' as i ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN (SELECT invoice_id, SUM(amount) as amount FROM ' . WLSM_PAYMENTS . ' WHERE 1=1' . $payment_method_condition . ' GROUP BY invoice_id) as p ON p.invoice_id = i.ID
		WHERE cs.school_id = ' . absint($school_id) . ' AND ss.ID = ' . absint($session_id) . $where;

		return $query;
	}

	public static function get_invoices_report_total( $school_id, $session_id, $class_id, $section_id, $payment_method, $term = '' ) {
		global $wpdb;
		$term = trim( (string) $term );
		if ( in_array( strtolower( $term ), array( 'all', 'all_terms', 'null', 'undefined' ), true ) ) {
			$term = '';
		}

		if ( '' !== $term ) {
			$filter = array(
				'search_by'      => 'search_by_class',
				'class_id'       => absint( $class_id ),
				'section_id'     => absint( $section_id ),
				'status'         => '',
				'payment_method' => $payment_method,
				'term'           => '',
				'student_id'     => 0,
			);

			$query = self::fetch_invoices_report( $school_id, $session_id, $filter );
			$query .= ' ' . self::fetch_invoices_report_query_group_by();

			$rows = $wpdb->get_results( $query );
			if ( ! is_array( $rows ) ) {
				$rows = array();
			}

			$paid = 0.0;
			$due  = 0.0;
			foreach ( $rows as $row ) {
				$student_record_id = isset( $row->student_record_id ) ? absint( $row->student_record_id ) : 0;
				if ( ! $student_record_id ) {
					continue;
				}
				$term_totals = WLSM_Staff_Accountant::get_student_term_report_totals(
					$school_id,
					$session_id,
					$student_record_id,
					$term
				);
				if ( $term_totals['payable'] <= 0 && $term_totals['paid'] <= 0 ) {
					continue;
				}
				$paid += $term_totals['paid'];
				$due  += $term_totals['due'];
			}

			return (object) array(
				'paid' => $paid,
				'due'  => $due,
			);
		}

		$term_condition = self::get_invoice_term_sql_filter( $term, $school_id );

		if ($section_id === 0) {
			$query = $wpdb->get_row( $wpdb->prepare('SELECT COALESCE(SUM(p.amount), 0) as paid, SUM(i.amount - COALESCE(p.amount, 0)) as due FROM ' . WLSM_INVOICES . ' as i
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
			WHERE cs.school_id = %d AND ss.ID = %d AND c.ID = %d AND p.payment_method =%s', $school_id , $session_id , $class_id, $payment_method  ) . $term_condition );
		} else {
			$query = $wpdb->get_row( $wpdb->prepare('SELECT COALESCE(SUM(p.amount), 0) as paid, SUM(i.amount - COALESCE(p.amount, 0)) as due FROM ' . WLSM_INVOICES . ' as i
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
			WHERE cs.school_id = %d AND ss.ID = %d AND c.ID = %d AND se.ID = %d AND p.payment_method =%s', $school_id , $session_id , $class_id , $section_id, $payment_method ) . $term_condition );
		}
		return $query;
	}

	public static function fetch_invoices_report_query_group_by() {
		$group_by = 'GROUP BY sr.ID';
		return $group_by;
	}

	public static function fetch_invoices( $school_id, $session_id ) {
		require WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/partials/fetch_invoices_query.php';

		$query = 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount ) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id );
		return $query;
	}

	public static function fetch_invoices_query_group_by() {
		$group_by = 'GROUP BY i.ID';
		return $group_by;
	}

	public static function fetch_invoices_query_count( $school_id, $session_id, $filter ) {
		require WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/partials/fetch_invoices_query.php';

		$session_sql = empty( $skip_session_filter ) ? ( ' AND ss.ID = ' . absint( $session_id ) ) : '';

		$query = 'SELECT COUNT(DISTINCT i.ID) FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		WHERE cs.school_id = ' . absint( $school_id ) . $session_sql . $where;
		return $query;
	}

	public static function get_invoice( $school_id, $session_id, $id ) {
		global $wpdb;
		// Prefer current session, then fall back school-wide so prior-session invoices remain accessible.
		$invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT i.ID, i.status, p.ID as payment_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = %d AND ss.ID = %d AND i.ID = %d', $school_id, $session_id, $id ) );
		if ( $invoice ) {
			return $invoice;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT i.ID, i.status, p.ID as payment_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = %d AND i.ID = %d', $school_id, $id ) );
	}

	public static function fetch_invoice( $school_id, $session_id, $id ) {
		global $wpdb;
		$invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.fee_list, i.description as invoice_description, i.date_issued, i.due_date, i.amount, i.invoice_amount_total, i.discount, i.due_date_amount, (i.amount) as payable, COALESCE(SUM(p.amount), 0) as paid, i.partial_payment, i.status, sr.ID as student_id, sr.name as student_name, sr.phone, sr.email, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.father_name, sr.father_phone, c.label as class_label, se.label as section_label, sr.session_id as student_session_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = %d AND ss.ID = %d AND i.ID = %d', $school_id, $session_id, $id ) );
		if ( $invoice ) {
			return $invoice;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.fee_list, i.description as invoice_description, i.date_issued, i.due_date, i.amount, i.invoice_amount_total, i.discount, i.due_date_amount, (i.amount) as payable, COALESCE(SUM(p.amount), 0) as paid, i.partial_payment, i.status, sr.ID as student_id, sr.name as student_name, sr.phone, sr.email, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.father_name, sr.father_phone, c.label as class_label, se.label as section_label, sr.session_id as student_session_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = %d AND i.ID = %d', $school_id, $id ) );
	}

	public static function get_discount_data($invoice_id) {
		global $wpdb;

		// Fetch discount data based on invoice_id
		$discount_data = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM " . WLSM_DISCOUNTS . " WHERE invoice_id = %d",
				$invoice_id
			)
		);

		return $discount_data;
	}

	public static function fetch_bulk_invoices( $school_id, $session_id, $class_id ) {
		global $wpdb;
		$invoice =  ( $wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.fee_list, i.description as invoice_description, i.date_issued, i.due_date, i.amount, i.invoice_amount_total, i.discount, i.due_date_amount, (i.amount) as payable, p.amount as paid, i.partial_payment, i.status, sr.ID as student_id, sr.name as student_name, sr.phone, sr.email, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.father_name, sr.father_phone, c.label as class_label, se.label as section_label FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
		WHERE cs.school_id = %d AND ss.ID = %d AND cs.class_id = %d', $school_id, $session_id, $class_id ) );
		return $invoice;
	}

	public static function fetch_bulk_due_date_reminder_invoices( $school_id, $session_id, $class_id, $section_id = 0, $status = 'outstanding' ) {
		global $wpdb;

		$query = 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.due_date, (i.amount) as payable,
			COALESCE(SUM(p.amount), 0) as paid, i.status,
			sr.name as student_name, sr.admission_number, sr.email, sr.phone,
			c.label as class_label, se.label as section_label, u.user_email as login_email
			FROM ' . WLSM_INVOICES . ' as i
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
			LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
			WHERE cs.school_id = %d AND ss.ID = %d AND cs.class_id = %d';

		$query_params = array( $school_id, $session_id, $class_id );

		if ( $section_id ) {
			$query .= ' AND sr.section_id = %d';
			$query_params[] = $section_id;
		}

		if ( 'unpaid' === $status ) {
			$query .= ' AND i.status = %s';
			$query_params[] = WLSM_M_Invoice::get_unpaid_key();
		} elseif ( 'partially_paid' === $status ) {
			$query .= ' AND i.status = %s';
			$query_params[] = WLSM_M_Invoice::get_partially_paid_key();
		} else {
			$query .= ' AND i.status IN (%s, %s)';
			$query_params[] = WLSM_M_Invoice::get_unpaid_key();
			$query_params[] = WLSM_M_Invoice::get_partially_paid_key();
		}

		$query .= ' GROUP BY i.ID HAVING payable > paid ORDER BY sr.name ASC, i.invoice_number ASC';

		return $wpdb->get_results( $wpdb->prepare( $query, $query_params ) );
	}

	public static function get_invoice_payments( $invoice_id ) {
		global $wpdb;
		$payments = $wpdb->get_results( $wpdb->prepare( 'SELECT p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note FROM ' . WLSM_PAYMENTS . ' as p
		WHERE p.invoice_id = %d ORDER BY p.ID DESC', $invoice_id ) );
		return $payments;
	}

	public static function fetch_invoice_payments_query( $school_id, $session_id, $invoice_id ) {
		$query = 'SELECT p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . ' AND p.invoice_id = ' . absint( $invoice_id );
		return $query;
	}

	public static function fetch_payments_query_group_by() {
		$group_by = 'GROUP BY p.ID';
		return $group_by;
	}

	public static function fetch_invoice_payments_query_count( $school_id, $session_id, $invoice_id ) {
		$query = 'SELECT COUNT(DISTINCT p.ID) FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . ' AND p.invoice_id = ' . absint( $invoice_id );
		return $query;
	}

	public static function get_invoice_payments_total( $invoice_id ) {
		global $wpdb;
		$total = $wpdb->get_var(
			$wpdb->prepare( 'SELECT COALESCE(SUM(p.amount), 0) as paid FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
				WHERE i.ID = %d GROUP BY i.ID', $invoice_id )
		);
		return $total;
	}

	public static function get_invoice_payment( $invoice_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT p.ID FROM ' . WLSM_PAYMENTS . ' as p
		WHERE p.invoice_id = %d AND p.ID = %d', $invoice_id, $id ) );
		return $payment;
	}

	public static function get_invoice_by_id( $invoice_id ) {
		global $wpdb;
		$invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT i.ID, i.amount, i.discount FROM ' . WLSM_INVOICES . ' as i WHERE i.ID = %d', $invoice_id ) );
		return $invoice;
	}

	public static function fetch_payments_query( $school_id, $session_id, $start_date = null, $end_date = null ) {
		$query = 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.phone, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id );

		if (!empty($start_date)) {
		$query = ('SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.phone, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ). ' AND p.created_at BETWEEN "'.  $start_date.'"
		AND "'.($end_date).'"');
		}
		return $query;
	}

	public static function fetch_payments_query_count( $school_id, $session_id ) {
		$query = 'SELECT COUNT(DISTINCT p.ID) FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id );
		return $query;
	}

	public static function fetch_payment( $school_id, $session_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.email, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, p.added_by, p.bank_name, p.cheque_number, p.cheque_date, p.authorized_by FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $session_id, $id ) );
		return $payment;
	}

	public static function get_payment( $school_id, $session_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT p.ID, p.invoice_id FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $session_id, $id ) );
		return $payment;
	}

	public static function get_payment_note( $school_id, $session_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT p.ID, p.note FROM ' . WLSM_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $session_id, $id ) );
		return $payment;
	}

	public static function fetch_pending_payments_query( $school_id, $session_id ) {
		$query = 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.phone, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.attachment, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label FROM ' . WLSM_PENDING_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id );
		return $query;
	}

	public static function fetch_pending_payments_query_count( $school_id, $session_id ) {
		$query = 'SELECT COUNT(DISTINCT p.ID) FROM ' . WLSM_PENDING_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id );
		return $query;
	}

	public static function fetch_pending_payment( $school_id, $session_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT sr.ID as student_record_id, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.attachment, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id FROM ' . WLSM_PENDING_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $session_id, $id ) );
		return $payment;
	}

	public static function get_pending_payment( $school_id, $session_id, $id ) {
		global $wpdb;
		$payment = $wpdb->get_row( $wpdb->prepare( 'SELECT p.ID, p.invoice_id FROM ' . WLSM_PENDING_PAYMENTS . ' as p
		JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
		LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
		WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $session_id, $id ) );
		return $payment;
	}

	public static function calculate_payable_amount( $invoice ) {
		return $invoice->amount - $invoice->discount;
	}

	public static function refresh_invoice_status( $invoice_id ) {
		global $wpdb;

		ob_start();

		$invoice = self::get_invoice_by_id( $invoice_id );

		$paid    = self::get_invoice_payments_total( $invoice_id );

		$payable = self::calculate_payable_amount( $invoice );

		$invoice_status = WLSM_M_Invoice::get_status_key( $payable, $paid );

		$data = array(
			'status'     => $invoice_status,
			'updated_at' => current_time( 'Y-m-d H:i:s' ),
		);

		$success = $wpdb->update( WLSM_INVOICES, $data, array( 'ID' => $invoice_id ) );

		$buffer = ob_get_clean();
		if ( ! empty( $buffer ) ) {
			throw new Exception( $buffer );
		}

		if ( false === $success ) {
			throw new Exception( $wpdb->last_error );
		}

		return $invoice_status;
	}

	public static function get_expenses_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_EXPENSES );
	}

	public static function get_income_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INCOME );
	}

	public static function fetch_expense_category_query( $school_id ) {
		$query = 'SELECT ec.ID, ec.label FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec
		WHERE ec.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function fetch_expense_category_query_group_by() {
		$group_by = 'GROUP BY ec.ID';
		return $group_by;
	}

	public static function fetch_expense_category_query_count( $school_id ) {
		$query = 'SELECT COUNT(ec.ID) FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec
		WHERE ec.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function get_expense_category( $school_id, $id ) {
		global $wpdb;
		$expense_category = $wpdb->get_row( $wpdb->prepare( 'SELECT ec.ID FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec
		WHERE ec.school_id = %d AND ec.ID = %d', $school_id, $id ) );
		return $expense_category;
	}

	public static function fetch_expense_category( $school_id, $id ) {
		global $wpdb;
		$expense_category = $wpdb->get_row( $wpdb->prepare( 'SELECT ec.ID, ec.label FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec
		WHERE ec.school_id = %d AND ec.ID = %d', $school_id, $id ) );
		return $expense_category;
	}

	public static function fetch_income_category_query( $school_id ) {
		$query = 'SELECT ic.ID, ic.label FROM ' . WLSM_INCOME_CATEGORIES . ' as ic
		WHERE ic.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function fetch_income_category_query_group_by() {
		$group_by = 'GROUP BY ic.ID';
		return $group_by;
	}

	public static function fetch_income_category_query_count( $school_id ) {
		$query = 'SELECT COUNT(ic.ID) FROM ' . WLSM_INCOME_CATEGORIES . ' as ic
		WHERE ic.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function get_income_category( $school_id, $id ) {
		global $wpdb;
		$income_category = $wpdb->get_row( $wpdb->prepare( 'SELECT ic.ID FROM ' . WLSM_INCOME_CATEGORIES . ' as ic
		WHERE ic.school_id = %d AND ic.ID = %d', $school_id, $id ) );
		return $income_category;
	}

	public static function fetch_income_category( $school_id, $id ) {
		global $wpdb;
		$income_category = $wpdb->get_row( $wpdb->prepare( 'SELECT ic.ID, ic.label FROM ' . WLSM_INCOME_CATEGORIES . ' as ic
		WHERE ic.school_id = %d AND ic.ID = %d', $school_id, $id ) );
		return $income_category;
	}

	public static function fetch_expense_query( $school_id, $session_id, $start_date = null, $end_date = null, $session_start_date = null, $session_end_date = null ) {
		$query = 'SELECT ep.ID, ep.label, ep.invoice_number, ep.amount, ep.expense_date, ep.note, ec.label as expense_category, ep.supplier_name FROM ' . WLSM_EXPENSES . ' as ep
		LEFT OUTER JOIN ' . WLSM_EXPENSE_CATEGORIES . ' as ec ON ec.ID = ep.expense_category_id
		WHERE ep.school_id = ' . absint( $school_id );

		$query .= self::get_expense_session_condition( $session_id, $session_start_date, $session_end_date );

		// Optional date filter (only when user explicitly selects a range).
		if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
			$query .= ' AND ep.expense_date BETWEEN "' . esc_sql( $start_date ) . '" AND "' . esc_sql( $end_date ) . '"';
		}
		return $query;
	}

	public static function fetch_expense_query_group_by() {
		$group_by = 'GROUP BY ep.ID';
		return $group_by;
	}

	public static function fetch_expense_query_count( $school_id, $session_id, $start_date = null, $end_date = null, $session_start_date = null, $session_end_date = null ) {
		$query = 'SELECT COUNT(DISTINCT ep.ID) FROM ' . WLSM_EXPENSES . ' as ep
		LEFT OUTER JOIN ' . WLSM_EXPENSE_CATEGORIES . ' as ec ON ec.ID = ep.expense_category_id
		WHERE ep.school_id = ' . absint( $school_id );

		$query .= self::get_expense_session_condition( $session_id, $session_start_date, $session_end_date );

		// Optional date filter (only when user explicitly selects a range).
		if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
			$query .= ' AND ep.expense_date BETWEEN "' . esc_sql( $start_date ) . '" AND "' . esc_sql( $end_date ) . '"';
		}
		return $query;
	}

	/**
	 * Scope expenses to the selected session.
	 * Includes legacy rows with NULL session_id whose expense_date falls in the session range.
	 */
	public static function get_expense_session_condition( $session_id, $session_start_date = null, $session_end_date = null ) {
		$session_id = absint( $session_id );
		$condition  = ' AND (ep.session_id = ' . $session_id;

		if ( ! empty( $session_start_date ) && ! empty( $session_end_date ) ) {
			$condition .= ' OR (ep.session_id IS NULL AND ep.expense_date BETWEEN "' . esc_sql( $session_start_date ) . '" AND "' . esc_sql( $session_end_date ) . '")';
		}

		$condition .= ')';
		return $condition;
	}

	/**
	 * Sum expenses for a school/session, optionally narrowed by date range.
	 */
	public static function get_expenses_total( $school_id, $session_id, $start_date = null, $end_date = null, $session_start_date = null, $session_end_date = null ) {
		global $wpdb;

		$session_condition = self::get_expense_session_condition( $session_id, $session_start_date, $session_end_date );

		if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
			return $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COALESCE(SUM(ep.amount), 0) FROM ' . WLSM_EXPENSES . ' as ep
					WHERE ep.school_id = %d' . $session_condition . ' AND ep.expense_date BETWEEN %s AND %s',
					$school_id,
					$start_date,
					$end_date
				)
			);
		}

		return $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(ep.amount), 0) FROM ' . WLSM_EXPENSES . ' as ep
				WHERE ep.school_id = %d' . $session_condition,
				$school_id
			)
		);
	}

	public static function get_expense( $school_id, $id ) {
		global $wpdb;
		$expense = $wpdb->get_row( $wpdb->prepare( 'SELECT ep.ID FROM ' . WLSM_EXPENSES . ' as ep
		WHERE ep.school_id = %d AND ep.ID = %d', $school_id, $id ) );
		return $expense;
	}

	public static function fetch_expense( $school_id, $id ) {
		global $wpdb;
		$expense = $wpdb->get_row( $wpdb->prepare( 'SELECT ep.ID, ep.label, ep.invoice_number, ep.amount, ep.expense_date, ep.note, ep.attachment, ep.expense_category_id, ep.supplier_name, ep.receiver_signature FROM ' . WLSM_EXPENSES . ' as ep
		WHERE ep.school_id = %d AND ep.ID = %d', $school_id, $id ) );
		return $expense;
	}

	public static function fetch_expense_categories( $school_id ) {
		global $wpdb;
		$expense_categories = $wpdb->get_results( $wpdb->prepare( 'SELECT ec.ID, ec.label FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec WHERE ec.school_id = %d ORDER BY ec.ID ASC', $school_id ) );
		return $expense_categories;
	}

	public static function get_expense_note( $school_id, $id ) {
		global $wpdb;
		$expense = $wpdb->get_row( $wpdb->prepare( 'SELECT ep.ID, ep.note FROM ' . WLSM_EXPENSES . ' as ep
		WHERE ep.school_id = %d AND ep.ID = %d', $school_id, $id ) );
		return $expense;
	}

	public static function fetch_income_query( $school_id, $start_date, $end_date ) {
		$query = 'SELECT im.ID, im.label, im.invoice_number, im.amount, im.income_date, im.note, ic.label as income_category, im.doner_name FROM ' . WLSM_INCOME . ' as im
		LEFT OUTER JOIN ' . WLSM_INCOME_CATEGORIES . ' as ic ON ic.ID = im.income_category_id
		WHERE im.school_id = ' . absint( $school_id );

		if ($start_date && $end_date) {
			$query .= ' AND im.income_date BETWEEN "' . $start_date . '" AND "' . $end_date . '"';
		}

		return $query;
	}

	public static function fetch_income_query_group_by() {
		$group_by = 'GROUP BY im.ID';
		return $group_by;
	}

	public static function fetch_income_query_count( $school_id ) {
		$query = 'SELECT COUNT(DISTINCT im.ID) FROM ' . WLSM_INCOME . ' as im
		LEFT OUTER JOIN ' . WLSM_INCOME_CATEGORIES . ' as ic ON ic.ID = im.income_category_id
		WHERE im.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function get_income( $school_id, $id ) {
		global $wpdb;
		$income = $wpdb->get_row( $wpdb->prepare( 'SELECT im.ID FROM ' . WLSM_INCOME . ' as im
		WHERE im.school_id = %d AND im.ID = %d', $school_id, $id ) );
		return $income;
	}

	public static function fetch_income( $school_id, $id ) {
		global $wpdb;
		$income = $wpdb->get_row( $wpdb->prepare( 'SELECT im.ID, im.label, im.invoice_number, im.amount, im.income_date, im.note, im.attachment, im.income_category_id, im.doner_name, im.receiver_signature FROM ' . WLSM_INCOME . ' as im
		WHERE im.school_id = %d AND im.ID = %d', $school_id, $id ) );
		return $income;
	}

	public static function fetch_income_categories( $school_id ) {
		global $wpdb;
		$income_categories = $wpdb->get_results( $wpdb->prepare( 'SELECT ic.ID, ic.label FROM ' . WLSM_INCOME_CATEGORIES . ' as ic WHERE ic.school_id = %d ORDER BY ic.ID ASC', $school_id ) );
		return $income_categories;
	}

	public static function get_income_note( $school_id, $id ) {
		global $wpdb;
		$income = $wpdb->get_row( $wpdb->prepare( 'SELECT im.ID, im.note FROM ' . WLSM_INCOME . ' as im
		WHERE im.school_id = %d AND im.ID = %d', $school_id, $id ) );
		return $income;
	}

	public static function get_student_pending_invoices( $student_id ) {
		global $wpdb;
		$invoices = $wpdb->get_results(
			$wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount ) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.enrollment_number, c.label as class_label, se.label as section_label FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				WHERE sr.ID = %d AND (i.status = "%s" OR i.status = "%s") GROUP BY i.ID ORDER BY i.ID DESC', $student_id, WLSM_M_Invoice::get_unpaid_key(), WLSM_M_Invoice::get_partially_paid_key() )
		);
		return $invoices;
	}

	public static function get_student_pending_invoices_paid($student_id, $fee_paid)
	{
		global $wpdb;
		$invoices = $wpdb->get_results(
			$wpdb->prepare('SELECT i.ID, i.label as invoice_title, wif.label as fees_title, wif.active_on_dashboard, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount ) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.enrollment_number, c.label as class_label, se.label as section_label FROM ' . WLSM_INVOICES .' as i

				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES .' as c ON c.ID = cs.class_id
				JOIN ' . WLSM_FEES . ' as wif ON wif.label = i.label
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				WHERE sr.ID = %d AND wif.active_on_dashboard = '.$fee_paid.' AND (i.status = "%s" OR i.status = "%s") GROUP BY i.ID ORDER BY i.ID DESC', $student_id, WLSM_M_Invoice::get_unpaid_key(), WLSM_M_Invoice::get_partially_paid_key())
		);
		return $invoices;
	}

	public static function get_student_pending_invoice( $invoice_id ) {
		global $wpdb;
		$invoice = $wpdb->get_row(
			$wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount ) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, i.status, i.due_date_amount, i.partial_payment, i.student_record_id as student_id, sr.name as student_name, sr.phone, sr.email, sr.address, sr.admission_number, sr.enrollment_number, sr.admission_number, sr.session_id, c.label as class_label, se.label as section_label, cs.school_id, u.user_email as login_email FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
				WHERE (i.status = "%s" OR i.status = "%s") AND i.ID = %d', WLSM_M_Invoice::get_unpaid_key(), WLSM_M_Invoice::get_partially_paid_key(), $invoice_id )
		);
		return $invoice;
	}

	public static function get_student_invoices( $student_id ) {
		global $wpdb;
		$invoices = $wpdb->get_results(
			$wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount, (i.amount ) as payable, COALESCE(SUM(p.amount), 0) as paid, ((i.amount ) - COALESCE(SUM(p.amount), 0)) as due, i.status, sr.name as student_name, sr.enrollment_number, c.label as class_label, se.label as section_label FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				WHERE sr.ID = %d GROUP BY i.ID ORDER BY i.ID DESC', $student_id )
		);
		return $invoices;
	}

	public static function get_student_payments( $student_id ) {
		global $wpdb;
		$payments = $wpdb->get_results(
			$wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.phone, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
				WHERE sr.ID = %d GROUP BY p.ID ORDER BY p.ID DESC', $student_id )
		);
		return $payments;
	}

	public static function get_student_payment( $student_id, $payment_id ) {
		global $wpdb;
		$payment = $wpdb->get_row(
			$wpdb->prepare( 'SELECT sr.name as student_name, sr.roll_number, sr.admission_number, sr.enrollment_number, sr.phone, sr.email, sr.father_name, sr.father_phone, p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.note, p.invoice_label, p.invoice_payable, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label , p.school_id FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
				WHERE sr.ID = %d AND p.ID = %d', $student_id, $payment_id )
		);
		return $payment;
	}

	public static function get_total_payments_received( $school_id, $session_id ) {
		global $wpdb;

		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COALESCE(SUM(p.amount), 0) as sum FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				WHERE p.school_id = %d AND ss.ID = %d', $school_id, $session_id )
		);
	}

	public static function get_total_fees_structure_amount( $school_id, $session_id ) {
		global $wpdb;

		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COALESCE(SUM(sft.amount), 0) as sum FROM ' . WLSM_STUDENT_FEES . ' as sft
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sft.student_record_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				WHERE cs.school_id = %d AND ss.ID = %d', $school_id, $session_id )
		);
	}

	public static function get_fees_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_FEES );
	}

	public static function get_concession_types_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_CONCESSION );
	}

	public static function get_students_concession_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STUDENTS_CONCESSION );
	}

	public static function fetch_fee_query( $school_id, $restrict_to_section = null )
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND cs.default_section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}

		$query = 'SELECT ft.ID, c.label, ft.label as fee_label, ft.amount, ft.period, ft.term, ft.session_id, ss.label as session_label, ft.class_id FROM ' . WLSM_FEES . ' as ft
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.class_id = ft.class_id
        JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = cs.default_section_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = ft.class_id
		LEFT OUTER JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = ft.session_id
		WHERE ft.school_id = ' . absint( $school_id ) . $section_where;
		return $query;
	}

	public static function fetch_fee_query_group_by() {
		$group_by = 'GROUP BY ft.ID';
		return $group_by;
	}

	public static function fetch_fee_query_count( $school_id, $restrict_to_section = null )
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND cs.default_section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}
		$query = 'SELECT COUNT(DISTINCT ft.ID) FROM ' . WLSM_FEES . ' as ft
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.class_id = ft.class_id
        JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = cs.default_section_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = ft.class_id
		WHERE ft.school_id = ' . absint( $school_id ) . $section_where;
		return $query;
	}

	public static function get_fee( $school_id, $id ) {
		global $wpdb;
		$fee = $wpdb->get_row( $wpdb->prepare( 'SELECT ft.ID FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d AND ft.ID = %d', $school_id, $id ) );
		return $fee;
	}

	public static function fetch_fee( $school_id, $id ) {
		global $wpdb;
		$fee = $wpdb->get_row( $wpdb->prepare( 'SELECT ft.ID, ft.label, ft.amount, ft.period, ft.term, ft.active_on_admission, ft.active_on_dashboard,  ft.class_id, ft.student_type FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d AND ft.ID = %d', $school_id, $id ) );
		return $fee;
	}

	public static function fetch_fees( $school_id, $active_on_admission = true, $term = NULL ) {
		global $wpdb;

		$where = '';
		if ( $active_on_admission ) {
			$where .= ' AND ft.active_on_admission = 1';
		}

		// Filter by term if provided
		if ( $term !== NULL && $term !== '' ) {
			$where .= $wpdb->prepare( ' AND (ft.term = %s OR ft.term = %s OR ft.term IS NULL OR ft.term = %s)', $term, 'all_terms', '' );
		}

		$fees = $wpdb->get_results( $wpdb->prepare('SELECT ft.ID, ft.label, ft.amount, ft.period, ft.term, ft.active_on_dashboard, ft.active_on_admission, ft.class_id  FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d' . $where, $school_id ) );
		return $fees;
	}

	public static function fetch_fees_by_class( $school_id, $class_id, $active_on_admission = true, $term = NULL, $session_id = NULL ) {
		global $wpdb;

		$where = '';
		if ( $active_on_admission ) {
			$where .= ' AND ft.active_on_admission = 1';
		}

		// Filter by term if provided
		if ( $term !== NULL && $term !== '' ) {
			$where .= $wpdb->prepare( ' AND (ft.term = %s OR ft.term = %s OR ft.term IS NULL OR ft.term = %s)', $term, 'all_terms', '' );
		}

		// Filter by session if provided, but allow legacy rows without session.
		if ( $session_id !== NULL && $session_id > 0 ) {
			$where .= $wpdb->prepare( ' AND (ft.session_id = %d OR ft.session_id IS NULL)', $session_id );
		}

		// Handle class_id matching - class_id can be a single ID or comma-separated IDs
		// Match if class_id equals the student's class, or if class_id contains the student's class (for comma-separated values)
		$class_id_escaped = $wpdb->esc_like($class_id);
		$class_id_where = $wpdb->prepare(
			' AND (ft.class_id = %s OR ft.class_id LIKE %s OR ft.class_id LIKE %s OR ft.class_id LIKE %s)',
			$class_id,
			$class_id_escaped . ',%',
			'%,' . $class_id_escaped . ',%',
			'%,' . $class_id_escaped
		);

		$fees = $wpdb->get_results( $wpdb->prepare('SELECT ft.ID, ft.label, ft.amount, ft.period, ft.term, ft.active_on_dashboard, ft.active_on_admission, ft.class_id  FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d' . $class_id_where . $where, $school_id ) );
		return $fees;
	}

	public static function fetch_fees_by_class_student_type( $school_id, $class_id, $student_type = NULL, $term = NULL, $session_id = NULL ) {
		global $wpdb;

		$where = '';
		// Filter by term if provided
		if ( $term !== NULL && $term !== '' ) {
			$where .= $wpdb->prepare( ' AND (ft.term = %s OR ft.term = %s OR ft.term IS NULL OR ft.term = %s)', $term, 'all_terms', '' );
		}

		// Filter by session if provided, but allow legacy rows without session.
		if ( $session_id !== NULL && $session_id > 0 ) {
			$where .= $wpdb->prepare( ' AND (ft.session_id = %d OR ft.session_id IS NULL)', $session_id );
		}

		// Handle class_id matching - class_id can be a single ID or comma-separated IDs
		// Match if class_id equals the student's class, or if class_id contains the student's class (for comma-separated values)
		$class_id_escaped = $wpdb->esc_like($class_id);
		$class_id_where = $wpdb->prepare(
			' AND (ft.class_id = %s OR ft.class_id LIKE %s OR ft.class_id LIKE %s OR ft.class_id LIKE %s)',
			$class_id,
			$class_id_escaped . ',%',
			'%,' . $class_id_escaped . ',%',
			'%,' . $class_id_escaped
		);

		$fees = $wpdb->get_results( $wpdb->prepare('SELECT ft.ID, ft.label, ft.amount, ft.period, ft.term, ft.active_on_dashboard, ft.active_on_admission, ft.class_id, ft.student_type FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d' . $class_id_where . $where, $school_id ) );

		if ($student_type !== NULL) {
			$filtered_fees = array_filter($fees, function($fee) use ($student_type) {
				$student_types = unserialize($fee->student_type);
				return is_array($student_types) && in_array($student_type, $student_types);
			});
			return $filtered_fees;
		}

		return $fees;
	}

	public static function fetch_fees_paid_dashboard($school_id, $active_on_dashboard = true)
	{
		global $wpdb;

		$where = '';
		if ($active_on_dashboard) {
			$where .= ' AND ft.active_on_dashboard = 1';
		}

		$fees = $wpdb->get_results($wpdb->prepare('SELECT ft.ID, ft.label, ft.amount, , ft.period FROM ' . WLSM_FEES . ' as ft
		WHERE ft.school_id = %d' . $where, $school_id));
		return $fees;
	}

	public static function fetch_student_assigned_fees( $school_id, $student_id ) {
		global $wpdb;
		$fees = $wpdb->get_results( $wpdb->prepare( 'SELECT sft.ID, sft.label, sft.amount, sft.period, sft.fee_order, sft.student_record_id FROM ' . WLSM_STUDENT_FEES . ' as sft
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sft.student_record_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		WHERE cs.school_id = %d AND sft.student_record_id = %d ORDER BY sft.fee_order ASC', $school_id, $student_id ) );
		return $fees;
	}

	public static function fetch_student_fees( $school_id, $student_id, $validate_against_fee_types = true ) {
		global $wpdb;
		$fees = $wpdb->get_results( $wpdb->prepare( 'SELECT sft.ID, sft.label, sft.amount, sft.period, sft.term, sft.fee_order, sft.student_record_id FROM ' . WLSM_STUDENT_FEES . ' as sft
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sft.student_record_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		WHERE cs.school_id = %d AND sft.student_record_id = %d ORDER BY sft.fee_order ASC', $school_id, $student_id ) );
		
		// Filter out orphaned fees (fees that don't have a corresponding fee type)
		if ( $validate_against_fee_types && ! empty( $fees ) ) {
			// Get all existing fee type labels for this school (case-insensitive comparison)
			$existing_fee_labels = $wpdb->get_col( $wpdb->prepare(
				'SELECT DISTINCT label FROM ' . WLSM_FEES . ' WHERE school_id = %d',
				$school_id
			) );
			
			// Normalize labels for comparison (trim and lowercase)
			$existing_fee_labels_normalized = array_map( function( $label ) {
				return strtolower( trim( $label ) );
			}, $existing_fee_labels );
			
			// Filter fees to only include those with matching fee types (case-insensitive)
			$fees = array_filter( $fees, function( $fee ) use ( $existing_fee_labels_normalized ) {
				$fee_label_normalized = strtolower( trim( $fee->label ) );
				return in_array( $fee_label_normalized, $existing_fee_labels_normalized );
			} );
			
			// Re-index array
			$fees = array_values( $fees );
		}
		
		return $fees;
	}
	public static function fetch_student_fees_invoices( $school_id, $student_id ) {
		global $wpdb;
		$fees = $wpdb->get_results( $wpdb->prepare( 'SELECT i.ID, i.label, i.amount, i.student_record_id FROM ' . WLSM_INVOICES . ' as i
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id

		WHERE  sr.ID = ' . absint( $student_id )));

		return $fees;
	}

	public static function get_invoice_title_text( $invoice_title ) {
		if ( $invoice_title ) {
			return $invoice_title;
		}
		return '-';
	}

	public static function get_label_text( $label ) {
		if ( $label ) {
			return stripcslashes( $label );
		}
		return '';
	}

	public static function get_category_label_text( $label ) {
		if ( $label ) {
			return stripcslashes( $label );
		}
		return '-';
	}

	public static function get_partial_payments_allowed_text( $invoice_partial_payment ) {
		if ( $invoice_partial_payment ) {
			return esc_html__( 'Yes', 'school-management' );
		}
		return esc_html__( 'No', 'school-management' );
	}

	public static function get_fee_period_text( $period ) {
		if ( isset( WLSM_Helper::fee_period_list()[ $period ] ) ) {
			return WLSM_Helper::fee_period_list()[ $period ];
		}
		return '-';
	}

	public static function fetch_concession_types_query( $school_id ) {
		$query = 'SELECT ct.ID, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount, ct.eligibility_criteria, ct.is_active, c.label as class_label FROM ' . WLSM_CONCESSION_TYPES . ' as ct
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = ct.class_id
		WHERE ct.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function fetch_concession_types_query_group_by() {
		$group_by = 'GROUP BY ct.ID';
		return $group_by;
	}

	public static function fetch_concession_types_query_count( $school_id ) {
		$query = 'SELECT COUNT(DISTINCT ct.ID) FROM ' . WLSM_CONCESSION_TYPES . ' as ct
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = ct.class_id
		WHERE ct.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function fetch_concession_types( $school_id, $id ) {
		global $wpdb;
		$concession_types = $wpdb->get_row( $wpdb->prepare( 'SELECT ct.ID, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount, ct.eligibility_criteria, ct.is_active, ct.class_id FROM ' . WLSM_CONCESSION_TYPES . ' as ct
		WHERE ct.school_id = %d AND ct.ID = %d', $school_id, $id ) );
		return $concession_types;
	}

	public static function get_concession_types( $school_id, $id ) {
		global $wpdb;
		$concession_types = $wpdb->get_row( $wpdb->prepare( 'SELECT ct.ID FROM ' . WLSM_CONCESSION_TYPES . ' as ct
		WHERE ct.school_id = %d AND ct.ID = %d', $school_id, $id ) );
		return $concession_types;
	}

	// Concession-Fee Mapping Methods
	public static function get_concession_fee_mappings( $concession_id ) {
		global $wpdb;
		$mappings = $wpdb->get_results( $wpdb->prepare( 
			'SELECT cfm.fee_type_id, ft.label as fee_label FROM ' . WLSM_CONCESSION_FEE_MAPPINGS . ' as cfm
			LEFT JOIN ' . WLSM_FEES . ' as ft ON ft.ID = cfm.fee_type_id
			WHERE cfm.concession_type_id = %d ORDER BY ft.label ASC', 
			$concession_id 
		) );
		return $mappings;
	}

	/**
	 * Normalize a fee label for consistent matching across classes and invoice generation paths.
	 */
	public static function normalize_fee_label( $label ) {
		if ( ! is_string( $label ) ) {
			return '';
		}

		$label = wp_unslash( $label );
		$label = str_replace( array( "\xc2\xa0", "\u{00A0}" ), ' ', $label );
		$label = preg_replace( '/\s+/u', ' ', $label );
		$label = trim( $label );

		return strtolower( $label );
	}

	/**
	 * Canonical fee family so Tuition / Tuition fee / Exam / Exam fee match across sessions.
	 */
	public static function canonical_fee_label( $label ) {
		$key = self::normalize_fee_label( $label );
		if ( '' === $key ) {
			return '';
		}

		$aliases = array(
			'tuition'          => 'tuition',
			'tuition fee'      => 'tuition',
			'tuition fees'     => 'tuition',
			'may tuition fee'  => 'tuition',
			'exam'             => 'exam',
			'exam fee'         => 'exam',
			'exam fees'        => 'exam',
		);

		return isset( $aliases[ $key ] ) ? $aliases[ $key ] : $key;
	}

	/**
	 * Expand mapped fee labels with canonical aliases used by later sessions/terms.
	 */
	public static function expand_concession_fee_labels( $labels ) {
		$out = array();
		foreach ( (array) $labels as $label ) {
			$norm  = self::normalize_fee_label( $label );
			$canon = self::canonical_fee_label( $label );
			if ( $norm ) {
				$out[] = $norm;
			}
			if ( $canon ) {
				$out[] = $canon;
			}
			if ( 'tuition' === $canon ) {
				$out[] = 'tuition';
				$out[] = 'tuition fee';
				$out[] = 'tuition fees';
				$out[] = 'may tuition fee';
			}
			if ( 'exam' === $canon ) {
				$out[] = 'exam';
				$out[] = 'exam fee';
				$out[] = 'exam fees';
			}
		}

		return array_values( array_unique( array_filter( $out ) ) );
	}

	/**
	 * Normalize concession fee mappings into ID/label lists for invoice matching.
	 */
	public static function parse_concession_fee_targets( $concession_mappings ) {
		$fee_type_ids = array();
		$fee_labels   = array();

		if ( empty( $concession_mappings ) ) {
			return array(
				'applies_to_all_fees' => true,
				'fee_type_ids'        => $fee_type_ids,
				'fee_labels'          => $fee_labels,
			);
		}

		foreach ( $concession_mappings as $mapping ) {
			$fee_type_ids[] = absint( $mapping->fee_type_id );
			if ( ! empty( $mapping->fee_label ) ) {
				$fee_labels[] = $mapping->fee_label;
			}
		}

		$fee_type_ids = array_values( array_unique( array_filter( $fee_type_ids ) ) );
		$fee_labels   = self::expand_concession_fee_labels( $fee_labels );

		return array(
			'applies_to_all_fees' => false,
			'fee_type_ids'        => $fee_type_ids,
			'fee_labels'          => $fee_labels,
		);
	}

	/**
	 * Whether a fee line should receive the student's concession.
	 * Resolves class-specific fee IDs so bulk invoices match concession mappings by label.
	 */
	public static function fee_line_applies_to_concession( $posted_fee_id, $posted_fee_label, $targets, $student_class_fee_ids_by_label = array() ) {
		if ( ! empty( $targets['applies_to_all_fees'] ) ) {
			return true;
		}

		$label_key       = self::normalize_fee_label( $posted_fee_label );
		$canon_key       = self::canonical_fee_label( $posted_fee_label );
		$posted_fee_id   = absint( $posted_fee_id );
		$candidate_ids   = array();
		$target_labels   = isset( $targets['fee_labels'] ) ? (array) $targets['fee_labels'] : array();
		$target_ids      = isset( $targets['fee_type_ids'] ) ? (array) $targets['fee_type_ids'] : array();

		if ( $posted_fee_id > 0 ) {
			$candidate_ids[] = $posted_fee_id;
		}
		if ( $label_key && ! empty( $student_class_fee_ids_by_label[ $label_key ] ) ) {
			$candidate_ids[] = absint( $student_class_fee_ids_by_label[ $label_key ] );
		}
		if ( $canon_key && ! empty( $student_class_fee_ids_by_label[ $canon_key ] ) ) {
			$candidate_ids[] = absint( $student_class_fee_ids_by_label[ $canon_key ] );
		}

		$candidate_ids = array_values( array_unique( array_filter( $candidate_ids ) ) );

		foreach ( $candidate_ids as $candidate_id ) {
			if ( in_array( $candidate_id, $target_ids, true ) ) {
				return true;
			}
		}

		if ( $label_key && in_array( $label_key, $target_labels, true ) ) {
			return true;
		}
		if ( $canon_key && in_array( $canon_key, $target_labels, true ) ) {
			return true;
		}

		foreach ( $target_labels as $mapped_label ) {
			if ( $canon_key && self::canonical_fee_label( $mapped_label ) === $canon_key ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build label => fee ID map for a student's class fee structure.
	 */
	public static function get_student_class_fee_ids_by_label( $school_id, $session_id, $class_id, $student_type = null, $invoice_term = '' ) {
		$fees = self::fetch_fees_by_class_student_type( $school_id, $class_id, $student_type, $invoice_term, $session_id );
		if ( empty( $fees ) ) {
			$fees = self::fetch_fees_by_class( $school_id, $class_id, false, $invoice_term, $session_id );
		}

		$map = array();
		foreach ( $fees as $fee ) {
			$label_key = self::normalize_fee_label( $fee->label );
			$canon_key = self::canonical_fee_label( $fee->label );
			if ( $label_key ) {
				$map[ $label_key ] = absint( $fee->ID );
			}
			if ( $canon_key && empty( $map[ $canon_key ] ) ) {
				$map[ $canon_key ] = absint( $fee->ID );
			}
		}

		return $map;
	}

	public static function get_fee_concessions( $fee_id ) {
		global $wpdb;
		$concessions = $wpdb->get_results( $wpdb->prepare( 
			'SELECT cfm.concession_type_id, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount FROM ' . WLSM_CONCESSION_FEE_MAPPINGS . ' as cfm
			JOIN ' . WLSM_CONCESSION_TYPES . ' as ct ON ct.ID = cfm.concession_type_id
			WHERE cfm.fee_type_id = %d AND ct.is_active = 1 ORDER BY ct.concession_name ASC', 
			$fee_id 
		) );
		return $concessions;
	}

	public static function save_concession_fee_mappings( $concession_id, $fee_type_ids ) {
		global $wpdb;
		
		// Delete existing mappings
		$wpdb->delete( WLSM_CONCESSION_FEE_MAPPINGS, array( 'concession_type_id' => $concession_id ) );
		
		// Insert new mappings
		if ( !empty( $fee_type_ids ) && is_array( $fee_type_ids ) ) {
			foreach ( $fee_type_ids as $fee_id ) {
				$fee_id = absint( $fee_id );
				if ( $fee_id > 0 ) {
					$wpdb->insert( 
						WLSM_CONCESSION_FEE_MAPPINGS, 
						array(
							'concession_type_id' => $concession_id,
							'fee_type_id' => $fee_id,
							'created_at' => current_time( 'Y-m-d H:i:s' )
						)
					);
				}
			}
		}
	}

	public static function delete_concession_fee_mappings( $concession_id ) {
		global $wpdb;
		return $wpdb->delete( WLSM_CONCESSION_FEE_MAPPINGS, array( 'concession_type_id' => $concession_id ) );
	}

	public static function calculate_concession_amount( $fee_amount, $concession_type, $percentage_value, $fixed_amount ) {
		if ( $concession_type === 'percentage' && $percentage_value > 0 ) {
			return ( $fee_amount * $percentage_value ) / 100;
		} else if ( $concession_type === 'fixed_amount' && $fixed_amount > 0 ) {
			return min( $fixed_amount, $fee_amount ); // Don't exceed fee amount
		}
		return 0;
	}

	public static function get_concession_type_by_id( $concession_id ) {
		global $wpdb;
		
		if ( empty( $concession_id ) ) {
			return null;
		}
		
		$concession = $wpdb->get_row( $wpdb->prepare(
			'SELECT ct.ID, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount, ct.class_id
			FROM ' . WLSM_CONCESSION_TYPES . ' as ct 
			WHERE ct.ID = %d AND ct.is_active = 1',
			$concession_id
		) );
		
		return $concession;
	}

	public static function get_concessions_by_class( $school_id, $class_id ) {
		global $wpdb;
		
		if ( empty( $class_id ) ) {
			return array();
		}
		
		$concessions = $wpdb->get_results( $wpdb->prepare(
			'SELECT ct.ID, ct.concession_name, ct.concession_type, ct.percentage_value, ct.fixed_amount 
			FROM ' . WLSM_CONCESSION_TYPES . ' as ct 
			WHERE ct.school_id = %d AND ct.class_id = %d AND ct.is_active = 1
			ORDER BY ct.concession_name ASC',
			$school_id,
			$class_id
		) );
		
		return $concessions;
	}

	public static function fetch_students_concession_query( $school_id, $session_id ) {
		$query = 'SELECT sc.ID, sr.name as student_name, sr.admission_number, 
		c.label as class_label, se.label as section_label, ct.concession_name, 
		sc.status, sc.approved_by, sc.created_at, sf.user_id as approved_by_user_id
		FROM ' . WLSM_STUDENT_CONCESSION . ' as sc
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sc.student_record_id
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sc.session_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		JOIN ' . WLSM_CONCESSION_TYPES . ' as ct ON ct.ID = sc.concession_type_id
		LEFT JOIN ' . WLSM_STAFF . ' as sf ON sf.ID = sc.approved_by
		WHERE sc.school_id = ' . absint( $school_id ) . ' AND sc.session_id = ' . absint( $session_id );
		return $query;
	}

	public static function fetch_students_concession_query_group_by() {
		$group_by = 'GROUP BY sc.ID';
		return $group_by;
	}

	public static function fetch_students_concession_query_count( $school_id, $session_id ) {
		$query = 'SELECT COUNT(DISTINCT sc.ID) FROM ' . WLSM_STUDENT_CONCESSION . ' as sc
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sc.student_record_id
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
		JOIN ' . WLSM_CONCESSION_TYPES . ' as ct ON ct.ID = sc.concession_type_id
		WHERE sc.school_id = ' . absint( $school_id ) . ' AND sc.session_id = ' . absint( $session_id );
		return $query;
	}

	public static function get_concession_value_text( $concession_type, $percentage_value, $fixed_amount ) {
		if ( $concession_type === 'percentage' && $percentage_value > 0 ) {
			return $percentage_value . '%';
		} else if ( $concession_type === 'fixed_amount' && $fixed_amount > 0 ) {
			return WLSM_Config::get_money_text( $fixed_amount );
		}
		return '-';
	}

	public static function get_concession_status_text( $status ) {
		$status_list = array(
			'pending'  => esc_html__( 'Pending', 'school-management' ),
			'approved' => esc_html__( 'Approved', 'school-management' ),
			'rejected' => esc_html__( 'Rejected', 'school-management' ),
			'expired'  => esc_html__( 'Expired', 'school-management' )
		);
		
		if ( isset( $status_list[ $status ] ) ) {
			return $status_list[ $status ];
		}
		return '-';
	}

	public static function get_student_concession( $school_id, $session_id, $id ) {
		global $wpdb;
		$student_concession = $wpdb->get_row( $wpdb->prepare( 
			'SELECT sc.*, sr.name as student_name, sr.admission_number, c.label as class_label, se.label as section_label,
			sf.user_id as approved_by_user_id
			FROM ' . WLSM_STUDENT_CONCESSION . ' as sc
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sc.student_record_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			LEFT JOIN ' . WLSM_STAFF . ' as sf ON sf.ID = sc.approved_by
			WHERE sc.school_id = %d AND sc.session_id = %d AND sc.ID = %d', 
			$school_id, $session_id, $id 
		) );
		return $student_concession;
	}
}
