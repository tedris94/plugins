<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsStudentBalanceService.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/ReceiptEmailBuilder.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Notify.php';

/**
 * Sends payment receipt emails manually - individually or grouped by family (student email).
 */
class ReceiptEmailService {

	/**
	 * List families with payments in the current session, optionally filtered.
	 *
	 * @param int    $school_id   School ID.
	 * @param int    $session_id  Session ID.
	 * @param string $email_like  Optional email search filter.
	 * @param int    $class_id    Optional class filter.
	 * @param int    $section_id  Optional section filter.
	 * @param string $term        Optional fee term filter.
	 * @return array
	 */
	public static function list_families( $school_id, $session_id, $email_like = '', $class_id = 0, $section_id = 0, $term = '' ) {
		$email_like = strtolower( trim( (string) $email_like ) );
		$term       = self::normalize_term_filter( $term );

		if ( '' !== $email_like && is_email( $email_like ) ) {
			$family = self::get_family_receipts( $school_id, $session_id, $email_like, $class_id, $section_id, $term );
			if ( ! $family || empty( $family['payment_count'] ) ) {
				return array();
			}
			return array(
				self::map_family_for_list_table( $family ),
			);
		}

		$students = self::fetch_session_students_filtered( $school_id, $session_id, $class_id, $section_id );
		$families = self::group_students_by_email( $students );
		$result   = array();

		foreach ( $families as $email => $family_rows ) {
			$family_data = self::build_family_data( $school_id, $session_id, $email, $family_rows, $class_id, $section_id, $term );
			if ( empty( $family_data['payment_count'] ) ) {
				continue;
			}
			$result[] = self::map_family_for_list_table( $family_data );
		}

		usort(
			$result,
			function( $a, $b ) {
				return strcasecmp( $a['email'], $b['email'] );
			}
		);

		return $result;
	}

	/**
	 * Build family receipt payload for one email address.
	 *
	 * @param int    $school_id   School ID.
	 * @param int    $session_id  Session ID.
	 * @param string $email       Student/parent email.
	 * @param int    $class_id    Optional class filter.
	 * @param int    $section_id  Optional section filter.
	 * @param string $term        Optional fee term filter.
	 * @return array|null
	 */
	public static function get_family_receipts( $school_id, $session_id, $email, $class_id = 0, $section_id = 0, $term = '' ) {
		$email = strtolower( trim( sanitize_email( $email ) ) );
		$term  = self::normalize_term_filter( $term );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$student_rows = self::fetch_students_by_notification_email( $school_id, $session_id, $email, $class_id, $section_id );
		if ( empty( $student_rows ) ) {
			return null;
		}

		return self::build_family_data( $school_id, $session_id, $email, $student_rows, $class_id, $section_id, $term );
	}

	/**
	 * Build receipt payload for one student only.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @param int $class_id          Optional class filter.
	 * @param int $section_id        Optional section filter.
	 * @param string $term           Optional fee term filter.
	 * @return array|null
	 */
	public static function get_student_receipts( $school_id, $session_id, $student_record_id, $class_id = 0, $section_id = 0, $term = '' ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		$class_id          = absint( $class_id );
		$section_id        = absint( $section_id );
		$term              = self::normalize_term_filter( $term );

		$sql = 'SELECT sr.ID, sr.name, sr.email, sr.enrollment_number, sr.parent_user_id, u.user_email as login_email, c.ID as class_id, c.label as class_label, se.label as section_label, ss.label as session_label
			FROM ' . WLSM_STUDENT_RECORDS . ' as sr
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
			LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
			WHERE cs.school_id = %d AND sr.session_id = %d AND sr.ID = %d AND tf.ID IS NULL AND sr.is_active = 1';
		$args = array( absint( $school_id ), absint( $session_id ), $student_record_id );

		if ( $class_id ) {
			$sql   .= ' AND c.ID = %d';
			$args[] = $class_id;
		}
		if ( $section_id ) {
			$sql   .= ' AND se.ID = %d';
			$args[] = $section_id;
		}

		$student_row = $wpdb->get_row( $wpdb->prepare( $sql, $args ) );
		if ( ! $student_row ) {
			return null;
		}

		$email = SmsStudentBalanceService::resolve_student_notification_email( $student_row );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$family = self::build_family_data( $school_id, $session_id, $email, array( $student_row ), $class_id, $section_id, $term );
		$family['single_student_mode'] = true;
		$family['student_name']        = $student_row->name;
		if ( empty( $family['term_label'] ) && ! empty( $family['students'][0]['term_label'] ) ) {
			$family['term_label'] = $family['students'][0]['term_label'];
		}

		return $family;
	}

	/**
	 * Compose subject/body for a family receipt email.
	 *
	 * @param array  $family    Family receipt data.
	 * @param int    $school_id School ID.
	 * @param string $email     Parent email.
	 * @return array
	 */
	public static function compose_family_receipt_email( $family, $school_id, $email = '' ) {
		$body        = ReceiptEmailBuilder::build_html( $family, $school_id );
		$logo_data   = WLSM_Helper::get_school_logo_for_email( $school_id );
		$school_name = isset( $family['school_name'] ) ? $family['school_name'] : '';
		$session     = isset( $family['session_label'] ) ? $family['session_label'] : '';

		if ( ! empty( $family['single_student_mode'] ) && ! empty( $family['student_name'] ) ) {
			$subject = sprintf(
				/* translators: 1: student name, 2: session */
				esc_html__( 'Payment Receipt - %1$s (%2$s)', 'school-management' ),
				$family['student_name'],
				$session
			);
		} else {
			$subject = sprintf(
				/* translators: 1: school name, 2: session */
				esc_html__( 'Payment Receipt(s) - %1$s (%2$s)', 'school-management' ),
				wp_strip_all_tags( $school_name ),
				$session
			);
		}

		return array(
			'subject'       => $subject,
			'body'          => $body,
			'placeholders'  => array(),
			'inline_images' => isset( $logo_data['inline'] ) ? $logo_data['inline'] : array(),
		);
	}

	/**
	 * Send one consolidated receipt email to a family.
	 *
	 * @param int    $school_id   School ID.
	 * @param int    $session_id  Session ID.
	 * @param string $email       Parent email.
	 * @param int    $class_id    Optional class filter.
	 * @param int    $section_id  Optional section filter.
	 * @param string $term        Optional fee term filter.
	 * @return array
	 */
	public static function send_family_receipt_email( $school_id, $session_id, $email, $class_id = 0, $section_id = 0, $term = '' ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$settings = WLSM_M_Setting::get_settings_email_payment_receipt( $school_id );
		if ( empty( $settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Payment receipt email is disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$family = self::get_family_receipts( $school_id, $session_id, $email, $class_id, $section_id, $term );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'No students found for this email address.', 'school-management' );
			return $result;
		}

		if ( empty( $family['payment_count'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This family has no payments to email for the selected filters.', 'school-management' );
			return $result;
		}

		return self::send_composed_family_email( $family, $school_id, $email );
	}

	/**
	 * Send receipt email for one student only.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @param int $class_id          Optional class filter.
	 * @param int $section_id        Optional section filter.
	 * @param string $term           Optional fee term filter.
	 * @return array
	 */
	public static function send_student_receipt_email( $school_id, $session_id, $student_record_id, $class_id = 0, $section_id = 0, $term = '' ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$settings = WLSM_M_Setting::get_settings_email_payment_receipt( $school_id );
		if ( empty( $settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Payment receipt email is disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$family = self::get_student_receipts( $school_id, $session_id, $student_record_id, $class_id, $section_id, $term );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'Student not found.', 'school-management' );
			return $result;
		}

		if ( empty( $family['payment_count'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This student has no payments to email for the selected filters.', 'school-management' );
			return $result;
		}

		$send_result = self::send_composed_family_email( $family, $school_id, $family['email'] );
		if ( ! empty( $send_result['sent'] ) ) {
			$send_result['message'] = sprintf(
				/* translators: %s: student name */
				esc_html__( 'Payment receipt email sent for %s.', 'school-management' ),
				$family['student_name'] ? $family['student_name'] : $family['email']
			);
		}

		return $send_result;
	}

	/**
	 * Bulk-send receipt emails to selected families.
	 *
	 * @param int   $school_id   School ID.
	 * @param int   $session_id  Session ID.
	 * @param array $emails      Optional list of emails.
	 * @param int   $class_id    Optional class filter.
	 * @param int   $section_id  Optional section filter.
	 * @param string $term       Optional fee term filter.
	 * @return array
	 */
	public static function send_bulk_receipt_emails( $school_id, $session_id, $emails = array(), $class_id = 0, $section_id = 0, $term = '' ) {
		$term = self::normalize_term_filter( $term );
		$sent    = 0;
		$skipped = 0;
		$failed  = 0;

		if ( ! empty( $emails ) ) {
			$targets = array_map(
				function( $e ) {
					return strtolower( trim( sanitize_email( $e ) ) );
				},
				$emails
			);
			$targets = array_filter( $targets, 'is_email' );
		} else {
			$families = self::list_families( $school_id, $session_id, '', $class_id, $section_id, $term );
			$targets  = array();
			foreach ( $families as $family ) {
				$targets[] = $family['email'];
			}
		}

		$targets = array_unique( $targets );

		foreach ( $targets as $email ) {
			$result = self::send_family_receipt_email( $school_id, $session_id, $email, $class_id, $section_id, $term );
			if ( ! empty( $result['skipped'] ) ) {
				$skipped++;
			} elseif ( ! empty( $result['sent'] ) ) {
				$sent++;
			} else {
				$failed++;
			}
		}

		return array(
			'sent'    => $sent,
			'skipped' => $skipped,
			'failed'  => $failed,
			'message' => sprintf(
				/* translators: 1: sent count, 2: skipped count, 3: failed count */
				esc_html__( 'Payment receipt emails: %1$d sent, %2$d skipped (no payments), %3$d failed.', 'school-management' ),
				$sent,
				$skipped,
				$failed
			),
		);
	}

	/**
	 * @param array  $family    Family receipt payload.
	 * @param int    $school_id School ID.
	 * @param string $email     Recipient email.
	 * @return array
	 */
	private static function send_composed_family_email( $family, $school_id, $email ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$composed = self::compose_family_receipt_email( $family, $school_id, $email );

		$sent = WLSM_Email::send_email(
			$school_id,
			$email,
			$composed['subject'],
			$composed['body'],
			esc_html__( 'Parent/Guardian', 'school-management' ),
			'payment_receipt',
			$composed['placeholders'],
			null,
			$composed['inline_images']
		);

		if ( $sent ) {
			$result['sent']    = true;
			$result['message'] = esc_html__( 'Payment receipt email sent successfully.', 'school-management' );
		} else {
			$result['message'] = esc_html__( 'Failed to send payment receipt email. Check email settings and the student email address.', 'school-management' );
		}

		return $result;
	}

	/**
	 * @param array $family Family receipt payload.
	 * @return array
	 */
	private static function map_family_for_list_table( $family ) {
		$student_names = array();
		$students      = array();

		foreach ( $family['students'] as $student ) {
			$student_names[] = $student['name'];
			$students[]      = array(
				'student_id'        => (int) $student['student_id'],
				'name'              => $student['name'],
				'enrollment_number' => $student['enrollment_number'],
				'payment_count'     => (int) $student['payment_count'],
				'total_paid'        => (float) $student['student_total_paid'],
			);
		}

		return array(
			'email'          => $family['email'],
			'student_count'  => count( $family['students'] ),
			'payment_count'  => (int) $family['payment_count'],
			'family_total'   => (float) $family['family_total_paid'],
			'student_names'  => $student_names,
			'students'       => $students,
		);
	}

	/**
	 * @param int    $school_id      School ID.
	 * @param int    $session_id     Session ID.
	 * @param string $email          Email address.
	 * @param array  $student_rows   Student rows.
	 * @param int    $class_id       Optional class filter.
	 * @param int    $section_id     Optional section filter.
	 * @param string $term           Optional fee term filter.
	 * @return array
	 */
	private static function build_family_data( $school_id, $session_id, $email, $student_rows, $class_id = 0, $section_id = 0, $term = '' ) {
		global $wpdb;

		$term = self::normalize_term_filter( $term );

		$school_name   = '';
		$session_label = '';
		$students      = array();
		$payment_count = 0;
		$family_total  = 0.0;

		foreach ( $student_rows as $row ) {
			$student_class_id = isset( $row->class_id ) ? absint( $row->class_id ) : 0;
			$payments         = self::fetch_student_payments( $school_id, $session_id, absint( $row->ID ), $class_id, $section_id, $term, $student_class_id );
			if ( empty( $payments ) ) {
				continue;
			}

			$student_total = 0.0;
			foreach ( $payments as $payment ) {
				$student_total += (float) $payment['amount'];
			}

			$payment_count += count( $payments );
			$family_total  += $student_total;

			if ( '' === $session_label && ! empty( $row->session_label ) ) {
				$session_label = $row->session_label;
			}

			$students[] = array(
				'student_id'        => (int) $row->ID,
				'name'              => $row->name,
				'enrollment_number' => isset( $row->enrollment_number ) ? $row->enrollment_number : '',
				'class_id'          => $student_class_id,
				'class_label'       => isset( $row->class_label ) ? $row->class_label : '',
				'section_label'     => isset( $row->section_label ) ? $row->section_label : '',
				'term_label'        => self::resolve_student_term_label( $payments, $school_id, $session_id, $student_class_id, $term ),
				'payments'          => $payments,
				'student_total_paid'=> $student_total,
				'payment_count'     => count( $payments ),
			);
		}

		if ( '' === $school_name ) {
			$school_name = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT label FROM ' . WLSM_SCHOOLS . ' WHERE ID = %d',
					absint( $school_id )
				)
			);
			$school_name = $school_name ? stripcslashes( $school_name ) : '';
		}

		return array(
			'email'               => $email,
			'school_name'         => $school_name,
			'session_label'       => $session_label,
			'term'                => $term,
			'term_label'          => self::get_term_display_label( $term ),
			'students'            => $students,
			'family_total_paid'   => $family_total,
			'payment_count'       => $payment_count,
			'single_student_mode' => false,
			'student_name'        => '',
		);
	}

	/**
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @param int    $class_id          Optional class filter.
	 * @param int    $section_id        Optional section filter.
	 * @param string $term              Optional fee term filter.
	 * @param int    $student_class_id  Student class ID for term resolution.
	 * @return array
	 */
	private static function fetch_student_payments( $school_id, $session_id, $student_record_id, $class_id = 0, $section_id = 0, $term = '', $student_class_id = 0 ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		$class_id          = absint( $class_id );
		$section_id        = absint( $section_id );
		$student_class_id  = absint( $student_class_id );
		$term              = self::normalize_term_filter( $term );

		if ( ! $student_record_id ) {
			return array();
		}

		$sql = 'SELECT p.ID, p.receipt_number, p.amount, p.payment_method, p.transaction_id, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, i.invoice_number, i.fee_list, c.ID as class_id
			FROM ' . WLSM_PAYMENTS . ' as p
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
			WHERE p.school_id = %d AND ss.ID = %d AND sr.ID = %d';
		$args = array( absint( $school_id ), absint( $session_id ), $student_record_id );

		if ( $class_id ) {
			$sql   .= ' AND c.ID = %d';
			$args[] = $class_id;
		}
		if ( $section_id ) {
			$sql   .= ' AND se.ID = %d';
			$args[] = $section_id;
		}
		if ( '' !== $term ) {
			$sql .= WLSM_M_Staff_Accountant::get_invoice_term_sql_filter( $term, $school_id );
		}

		$sql .= ' ORDER BY p.created_at DESC, p.ID DESC';

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
		if ( ! $rows ) {
			return array();
		}

		$payments = array();
		foreach ( $rows as $row ) {
			$row_class_id = $student_class_id > 0 ? $student_class_id : absint( $row->class_id );
			if ( '' !== $term && ! empty( $row->fee_list ) ) {
				if ( ! WLSM_M_Staff_Accountant::invoice_fee_list_has_term( $row->fee_list, $term, $school_id, $session_id, $row_class_id ) ) {
					continue;
				}
			} elseif ( '' !== $term && empty( $row->invoice_id ) ) {
				continue;
			}

			$invoice_label = $row->invoice_title ? stripcslashes( $row->invoice_title ) : ( $row->invoice_label ? stripcslashes( $row->invoice_label ) : '-' );
			if ( $row->invoice_number ) {
				$invoice_label = $row->invoice_number . ( $invoice_label && '-' !== $invoice_label ? ' - ' . $invoice_label : '' );
			}

			$term_label = '';
			if ( ! empty( $row->fee_list ) && $row_class_id > 0 ) {
				$term_label = WLSM_M_Staff_Accountant::get_invoice_terms_display_text( $row->fee_list, $school_id, $session_id, $row_class_id );
			}

			$payments[] = array(
				'id'             => (int) $row->ID,
				'receipt_number' => $row->receipt_number ? $row->receipt_number : ( '#' . (int) $row->ID ),
				'amount'         => (float) $row->amount,
				'payment_method' => WLSM_M_Invoice::get_payment_method_text( $row->payment_method ),
				'transaction_id' => $row->transaction_id ? $row->transaction_id : '',
				'date'           => WLSM_Config::get_date_text( $row->created_at ),
				'invoice_label'  => $invoice_label,
				'term_label'     => $term_label,
				'fee_list'       => isset( $row->fee_list ) ? $row->fee_list : '',
			);
		}

		return $payments;
	}

	private static function fetch_students_by_notification_email( $school_id, $session_id, $email, $class_id = 0, $section_id = 0 ) {
		global $wpdb;

		$class_id   = absint( $class_id );
		$section_id = absint( $section_id );

		$sql = 'SELECT sr.ID, sr.name, sr.email, sr.enrollment_number, sr.parent_user_id, u.user_email as login_email, c.ID as class_id, c.label as class_label, se.label as section_label, ss.label as session_label
			FROM ' . WLSM_STUDENT_RECORDS . ' as sr
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
			LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
			WHERE cs.school_id = %d AND sr.session_id = %d AND tf.ID IS NULL AND sr.is_active = 1
			AND LOWER(TRIM(sr.email)) = %s';
		$args = array( absint( $school_id ), absint( $session_id ), $email );

		if ( $class_id ) {
			$sql   .= ' AND c.ID = %d';
			$args[] = $class_id;
		}
		if ( $section_id ) {
			$sql   .= ' AND se.ID = %d';
			$args[] = $section_id;
		}

		$sql .= ' ORDER BY sr.name ASC';

		return $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	}

	private static function fetch_session_students_filtered( $school_id, $session_id, $class_id = 0, $section_id = 0 ) {
		global $wpdb;

		$class_id   = absint( $class_id );
		$section_id = absint( $section_id );

		$sql = 'SELECT sr.ID, sr.name, sr.email, sr.enrollment_number, sr.parent_user_id, u.user_email as login_email, c.ID as class_id, c.label as class_label, se.label as section_label, ss.label as session_label
			FROM ' . WLSM_STUDENT_RECORDS . ' as sr
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
			JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
			LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
			LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
			WHERE cs.school_id = %d AND sr.session_id = %d AND tf.ID IS NULL AND sr.is_active = 1
			AND sr.email IS NOT NULL AND TRIM(sr.email) != \'\'';
		$args = array( absint( $school_id ), absint( $session_id ) );

		if ( $class_id ) {
			$sql   .= ' AND c.ID = %d';
			$args[] = $class_id;
		}
		if ( $section_id ) {
			$sql   .= ' AND se.ID = %d';
			$args[] = $section_id;
		}

		$sql .= ' ORDER BY sr.name ASC';

		return $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	}

	private static function group_students_by_email( $students ) {
		$families = array();

		foreach ( $students as $student ) {
			$email = SmsStudentBalanceService::resolve_student_notification_email( $student );
			if ( ! is_email( $email ) ) {
				continue;
			}
			if ( ! isset( $families[ $email ] ) ) {
				$families[ $email ] = array();
			}
			$families[ $email ][] = $student;
		}

		return $families;
	}

	private static function normalize_term_filter( $term ) {
		$term = trim( (string) $term );
		if ( in_array( strtolower( $term ), array( 'all', 'all_terms' ), true ) ) {
			return '';
		}
		return $term;
	}

	private static function get_term_display_label( $term ) {
		$term = self::normalize_term_filter( $term );
		if ( '' === $term ) {
			return '';
		}

		$fee_terms = WLSM_Helper::fee_term_list();
		if ( isset( $fee_terms[ $term ] ) ) {
			return wp_strip_all_tags( $fee_terms[ $term ] );
		}

		return $term;
	}

	private static function resolve_student_term_label( $payments, $school_id, $session_id, $class_id, $filter_term = '' ) {
		$filter_term = self::normalize_term_filter( $filter_term );
		if ( '' !== $filter_term ) {
			return self::get_term_display_label( $filter_term );
		}

		if ( empty( $payments ) || ! is_array( $payments ) ) {
			return '-';
		}

		$term_labels = array();
		foreach ( $payments as $payment ) {
			if ( ! empty( $payment['term_label'] ) && '-' !== $payment['term_label'] ) {
				$parts = array_map( 'trim', explode( ',', $payment['term_label'] ) );
				foreach ( $parts as $part ) {
					if ( '' !== $part ) {
						$term_labels[ $part ] = $part;
					}
				}
			} elseif ( ! empty( $payment['fee_list'] ) && $class_id > 0 ) {
				$label = WLSM_M_Staff_Accountant::get_invoice_terms_display_text( $payment['fee_list'], $school_id, $session_id, $class_id );
				if ( $label && '-' !== $label ) {
					$parts = array_map( 'trim', explode( ',', $label ) );
					foreach ( $parts as $part ) {
						if ( '' !== $part ) {
							$term_labels[ $part ] = $part;
						}
					}
				}
			}
		}

		if ( empty( $term_labels ) ) {
			return '-';
		}

		return implode( ', ', array_values( $term_labels ) );
	}
}
