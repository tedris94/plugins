<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsFamilyReminderService.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/InvoiceEmailBuilder.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';

/**
 * Sends fee invoice emails manually - individually or grouped by family (parent email).
 *
 * Families are discovered via SmsFamilyReminderService (grouping by student email);
 * this service attaches each student's not-fully-paid invoices and composes the email.
 */
class InvoiceEmailService {

	/**
	 * List families (grouped by student email) for the current session.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email_like Optional email search filter.
	 * @return array
	 */
	public static function list_families( $school_id, $session_id, $email_like = '' ) {
		return SmsFamilyReminderService::list_families( $school_id, $session_id, $email_like );
	}

	/**
	 * Build family invoice payload for one parent email.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email      Parent/student email.
	 * @return array|null
	 */
	public static function get_family_invoices( $school_id, $session_id, $email ) {
		$family = SmsFamilyReminderService::get_family_by_email( $school_id, $session_id, $email );
		if ( ! $family ) {
			return null;
		}
		return self::attach_invoices( $family, $school_id, $session_id );
	}

	/**
	 * Build invoice payload for one student only.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @return array|null
	 */
	public static function get_student_invoices( $school_id, $session_id, $student_record_id ) {
		$family = SmsFamilyReminderService::get_student_reminder_family( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			return null;
		}
		return self::attach_invoices( $family, $school_id, $session_id );
	}

	/**
	 * Attach not-fully-paid invoices to each student in a family payload.
	 *
	 * @param array $family     Family payload from SmsFamilyReminderService.
	 * @param int   $school_id  School ID.
	 * @param int   $session_id Session ID.
	 * @return array
	 */
	private static function attach_invoices( $family, $school_id, $session_id ) {
		$students        = array();
		$family_payable  = 0.0;
		$family_balance  = 0.0;
		$invoice_count   = 0;

		foreach ( $family['students'] as $student ) {
			$student_id = isset( $student['student_id'] ) ? absint( $student['student_id'] ) : 0;
			$invoices   = self::fetch_student_invoices( $school_id, $session_id, $student_id );

			$student_payable = 0.0;
			$student_balance = 0.0;
			foreach ( $invoices as $invoice ) {
				$student_payable += (float) $invoice['payable'];
				$student_balance += (float) $invoice['balance'];
			}

			$family_payable += $student_payable;
			$family_balance += $student_balance;
			$invoice_count  += count( $invoices );

			$students[] = array(
				'student_id'            => $student_id,
				'name'                  => isset( $student['name'] ) ? $student['name'] : '',
				'enrollment_number'     => isset( $student['enrollment_number'] ) ? $student['enrollment_number'] : '',
				'class_label'           => isset( $student['class_label'] ) ? $student['class_label'] : '',
				'invoices'              => $invoices,
				'student_total_payable' => $student_payable,
				'student_total_balance' => $student_balance,
				'invoice_count'         => count( $invoices ),
			);
		}

		return array(
			'email'                => $family['email'],
			'school_name'          => isset( $family['school_name'] ) ? $family['school_name'] : '',
			'session_label'        => isset( $family['session_label'] ) ? $family['session_label'] : '',
			'students'             => $students,
			'family_total_payable' => $family_payable,
			'family_total_balance' => $family_balance,
			'invoice_count'        => $invoice_count,
			'single_student_mode'  => ! empty( $family['single_student_mode'] ),
			'student_name'         => isset( $family['student_name'] ) ? $family['student_name'] : '',
		);
	}

	/**
	 * Fetch not-fully-paid invoices for a student record.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @return array
	 */
	private static function fetch_student_invoices( $school_id, $session_id, $student_record_id ) {
		global $wpdb;

		$student_record_id = absint( $student_record_id );
		if ( ! $student_record_id ) {
			return array();
		}

		$paid_key = WLSM_M_Invoice::get_paid_key();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT i.ID, i.invoice_number, i.label AS invoice_title, i.amount AS payable, i.status, i.date_issued, i.fee_list, cs.class_id,
					( SELECT COALESCE( SUM( p.amount ), 0 ) FROM ' . WLSM_PAYMENTS . ' AS p WHERE p.invoice_id = i.ID ) AS paid
				FROM ' . WLSM_INVOICES . ' AS i
				JOIN ' . WLSM_STUDENT_RECORDS . ' AS sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' AS ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' AS se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' AS cs ON cs.ID = se.class_school_id
				WHERE i.student_record_id = %d AND sr.session_id = %d AND cs.school_id = %d AND i.status != %s
				ORDER BY i.date_issued DESC, i.ID DESC',
				$student_record_id,
				absint( $session_id ),
				absint( $school_id ),
				$paid_key
			)
		);

		$invoices = array();
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$payable = (float) $row->payable;
				$paid    = (float) $row->paid;
				$balance = max( 0, $payable - $paid );

				$term = '';
				if ( method_exists( 'WLSM_M_Staff_Accountant', 'get_invoice_terms_display_text' ) ) {
					try {
						$term = WLSM_M_Staff_Accountant::get_invoice_terms_display_text( $row->fee_list, $school_id, $session_id, absint( $row->class_id ) );
					} catch ( Throwable $e ) {
						$term = '';
					}
				}

				$invoices[] = array(
					'id'          => (int) $row->ID,
					'number'      => $row->invoice_number ? $row->invoice_number : ( '#' . (int) $row->ID ),
					'title'       => $row->invoice_title ? stripcslashes( $row->invoice_title ) : '',
					'term'        => $term ? $term : '-',
					'payable'     => $payable,
					'paid'        => $paid,
					'balance'     => $balance,
					'fee_items'   => self::get_invoice_fee_items( $row->fee_list, $payable, $paid, $school_id, $session_id, absint( $row->class_id ) ),
					'status'      => $row->status,
					'date_issued' => $row->date_issued,
				);
			}
		}

		return $invoices;
	}

	private static function get_invoice_fee_items( $fee_list_raw, $invoice_payable, $invoice_paid, $school_id, $session_id, $class_id ) {
		$fee_list = maybe_unserialize( $fee_list_raw );
		if ( ! is_array( $fee_list ) ) {
			$fee_list = maybe_unserialize( stripslashes( (string) $fee_list_raw ) );
		}
		if ( ! is_array( $fee_list ) || empty( $fee_list ) ) {
			return array();
		}

		global $wpdb;
		$fee_ids = array();
		foreach ( $fee_list as $fee_row ) {
			if ( is_array( $fee_row ) && ! empty( $fee_row['fee_type_id'] ) ) {
				$fee_ids[] = absint( $fee_row['fee_type_id'] );
			}
		}
		$fee_ids = array_values( array_unique( array_filter( $fee_ids ) ) );
		$term_map = array();
		if ( ! empty( $fee_ids ) ) {
			$fee_rows = $wpdb->get_results( 'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . implode( ',', $fee_ids ) . ')' );
			foreach ( $fee_rows as $fee_row ) {
				$term_map[ absint( $fee_row->ID ) ] = trim( (string) $fee_row->term );
			}
		}

		$label_term_map = array();
		$class_fee_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT label, term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND class_id = %d AND (session_id = %d OR session_id IS NULL)', $school_id, absint( $class_id ), absint( $session_id ) ) );
		foreach ( $class_fee_rows as $class_fee_row ) {
			$label_term_map[ strtolower( trim( wp_unslash( (string) $class_fee_row->label ) ) ) ] = trim( (string) $class_fee_row->term );
		}

		$items = array();
		$paid_ratio = min( 1, (float) $invoice_paid / max( (float) $invoice_payable, 0.01 ) );
		foreach ( $fee_list as $fee_row ) {
			if ( ! is_array( $fee_row ) ) {
				continue;
			}
			$term = isset( $fee_row['term'] ) ? trim( (string) $fee_row['term'] ) : '';
			$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
			if ( '' === $term && $fee_type_id && isset( $term_map[ $fee_type_id ] ) ) {
				$term = $term_map[ $fee_type_id ];
			}
			$label = isset( $fee_row['label'] ) ? trim( wp_unslash( (string) $fee_row['label'] ) ) : '';
			if ( '' === $term && '' !== $label ) {
				$label_key = strtolower( $label );
				$term = isset( $label_term_map[ $label_key ] ) ? $label_term_map[ $label_key ] : '';
			}
			$amount = isset( $fee_row['discounted_amount'] ) ? (float) $fee_row['discounted_amount'] : ( isset( $fee_row['amount'] ) ? (float) $fee_row['amount'] : 0.0 );
			if ( $amount <= 0 || '' === $term ) {
				continue;
			}
			$items[] = array( 'term' => $term, 'label' => '' !== $label ? $label : esc_html__( 'Fee', 'school-management' ), 'amount' => $amount, 'paid' => $amount * $paid_ratio );
		}

		return $items;
	}

	/**
	 * Compose subject/body for a family invoice email.
	 *
	 * @param array  $family    Family invoice payload.
	 * @param int    $school_id School ID.
	 * @param string $email     Parent email.
	 * @return array
	 */
	public static function compose_family_invoice_email( $family, $school_id, $email = '' ) {
		$invoice_body = InvoiceEmailBuilder::build_html( $family, $school_id );
		$logo_data    = WLSM_Helper::get_school_logo_for_email( $school_id );
		$school_name = isset( $family['school_name'] ) ? $family['school_name'] : '';
		$session    = isset( $family['session_label'] ) ? $family['session_label'] : '';
		$student    = ! empty( $family['students'][0] ) ? $family['students'][0] : array();
		$invoice    = ! empty( $student['invoices'][0] ) ? $student['invoices'][0] : array();
		$student_name = isset( $student['name'] ) ? $student['name'] : ( isset( $family['student_name'] ) ? $family['student_name'] : '' );
		$breakdown = '<table style="width: 100%; border-collapse: collapse; font-size: 13px;">';
		$breakdown .= '<tr style="background: #f5f5f5;"><th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Invoice', 'school-management' ) . '</th><th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Term', 'school-management' ) . '</th><th style="padding: 6px; border: 1px solid #ddd; text-align: right;">' . esc_html__( 'Payable', 'school-management' ) . '</th><th style="padding: 6px; border: 1px solid #ddd; text-align: right;">' . esc_html__( 'Balance', 'school-management' ) . '</th></tr>';
		foreach ( $family['students'] as $invoice_student ) {
			foreach ( $invoice_student['invoices'] as $invoice_row ) {
				$breakdown .= '<tr><td style="padding: 6px; border: 1px solid #ddd;">' . esc_html( $invoice_row['number'] ) . '</td><td style="padding: 6px; border: 1px solid #ddd;">' . esc_html( $invoice_row['term'] ) . '</td><td style="padding: 6px; border: 1px solid #ddd; text-align: right;">' . esc_html( WLSM_Config::get_money_text( $invoice_row['payable'], $school_id ) ) . '</td><td style="padding: 6px; border: 1px solid #ddd; text-align: right;">' . esc_html( WLSM_Config::get_money_text( $invoice_row['balance'], $school_id ) ) . '</td></tr>';
			}
		}
		$breakdown .= '</table>';
		$settings = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
		$placeholders = array(
			'[INVOICE_TITLE]'       => isset( $invoice['title'] ) ? $invoice['title'] : '',
			'[INVOICE_TERM]'        => isset( $invoice['term'] ) ? $invoice['term'] : '',
			'[INVOICE_NUMBER]'      => isset( $invoice['number'] ) ? $invoice['number'] : '',
			'[INVOICE_PAYABLE]'     => WLSM_Config::get_money_text( isset( $invoice['payable'] ) ? $invoice['payable'] : 0, $school_id ),
			'[INVOICE_DATE_ISSUED]' => isset( $invoice['date_issued'] ) ? WLSM_Config::get_date_text( $invoice['date_issued'] ) : '',
			'[INVOICE_DUE_DATE]'    => '',
			'[STUDENT_NAME]'        => $student_name,
			'[CLASS]'               => isset( $student['class_label'] ) ? $student['class_label'] : '',
			'[SECTION]'             => '',
			'[ROLL_NUMBER]'         => '',
			'[ENROLLMENT_NUMBER]'   => isset( $student['enrollment_number'] ) ? $student['enrollment_number'] : '',
			'[ADMISSION_NUMBER]'    => '',
			'[SCHOOL_NAME]'         => $school_name,
			'[SESSION]'             => $session,
			'[SCHOOL_LOGO_URL]'     => isset( $logo_data['src'] ) ? $logo_data['src'] : '',
			'[TOTAL_PAYABLE]'       => WLSM_Config::get_money_text( isset( $family['family_total_payable'] ) ? $family['family_total_payable'] : 0, $school_id ),
			'[BALANCE]'             => WLSM_Config::get_money_text( isset( $family['family_total_balance'] ) ? $family['family_total_balance'] : 0, $school_id ),
			'[FEE_ITEMS_BREAKDOWN]' => $breakdown,
		);
		$subject  = $settings['subject'];
		$body     = $settings['body'];
		$default_body = WLSM_M_Setting::get_default_invoice_generated_email_body();

		if ( ! empty( $settings['is_legacy_body'] ) || $body === $default_body || false === strpos( (string) $body, '[FEE_ITEMS_BREAKDOWN]' ) ) {
			$body = $invoice_body;
		}
		$placeholders['[FEE_ITEMS_BREAKDOWN]'] = $invoice_body;
		foreach ( $placeholders as $key => $value ) {
			$subject = str_replace( $key, $value, $subject );
			$body    = str_replace( $key, $value, $body );
		}

		return array(
			'subject'       => $subject,
			'body'          => $body,
			'placeholders'  => $placeholders,
			'inline_images' => isset( $logo_data['inline'] ) ? $logo_data['inline'] : array(),
		);
	}

	/**
	 * Send one consolidated invoice email to a family.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email      Parent email.
	 * @return array
	 */
	public static function send_family_invoice_email( $school_id, $session_id, $email ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$settings = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
		if ( empty( $settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Invoice Generated email is disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$family = self::get_family_invoices( $school_id, $session_id, $email );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'No students found for this email address.', 'school-management' );
			return $result;
		}

		if ( empty( $family['invoice_count'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This family has no pending invoices to email.', 'school-management' );
			return $result;
		}

		$composed = self::compose_family_invoice_email( $family, $school_id, $email );

		$sent = WLSM_Email::send_email(
			$school_id,
			$email,
			$composed['subject'],
			$composed['body'],
			esc_html__( 'Parent/Guardian', 'school-management' ),
			'invoice_generated',
			$composed['placeholders'],
			null,
			$composed['inline_images']
		);

		if ( $sent ) {
			$result['sent']    = true;
			$result['message'] = esc_html__( 'Invoice email sent successfully.', 'school-management' );
		} else {
			$result['message'] = esc_html__( 'Failed to send invoice email. Check email settings and the student email address.', 'school-management' );
		}

		return $result;
	}

	/**
	 * Send an invoice email for one student only.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @return array
	 */
	public static function send_student_invoice_email( $school_id, $session_id, $student_record_id ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$settings = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
		if ( empty( $settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Invoice Generated email is disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$family = self::get_student_invoices( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'Student not found.', 'school-management' );
			return $result;
		}

		if ( empty( $family['invoice_count'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This student has no pending invoices to email.', 'school-management' );
			return $result;
		}

		$email    = $family['email'];
		$composed = self::compose_family_invoice_email( $family, $school_id, $email );

		$sent = WLSM_Email::send_email(
			$school_id,
			$email,
			$composed['subject'],
			$composed['body'],
			esc_html__( 'Parent/Guardian', 'school-management' ),
			'invoice_generated',
			$composed['placeholders'],
			null,
			$composed['inline_images']
		);

		if ( $sent ) {
			$result['sent']    = true;
			$result['message'] = sprintf(
				/* translators: %s: student name */
				esc_html__( 'Invoice email sent for %s.', 'school-management' ),
				$family['student_name'] ? $family['student_name'] : $email
			);
		} else {
			$result['message'] = esc_html__( 'Failed to send invoice email. Check email settings and the student email address.', 'school-management' );
		}

		return $result;
	}

	/**
	 * Bulk-send invoice emails to all families with pending invoices.
	 *
	 * @param int   $school_id  School ID.
	 * @param int   $session_id Session ID.
	 * @param array $emails     Optional list of emails; empty = all families with pending invoices.
	 * @return array
	 */
	public static function send_bulk_invoice_emails( $school_id, $session_id, $emails = array() ) {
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
			$families = self::list_families( $school_id, $session_id );
			$targets  = array();
			foreach ( $families as $family ) {
				$targets[] = $family['email'];
			}
		}

		$targets = array_unique( $targets );

		foreach ( $targets as $email ) {
			$result = self::send_family_invoice_email( $school_id, $session_id, $email );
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
				esc_html__( 'Invoice emails: %1$d sent, %2$d skipped (no pending invoices), %3$d failed.', 'school-management' ),
				$sent,
				$skipped,
				$failed
			),
		);
	}
}
