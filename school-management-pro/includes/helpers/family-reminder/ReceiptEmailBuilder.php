<?php
defined( 'ABSPATH' ) || die();

/**
 * Builds HTML email bodies for manual (individual / family-wise) payment receipt emails.
 */
class ReceiptEmailBuilder {

	/**
	 * Build full HTML receipt email for a family (one or more children).
	 *
	 * @param array $family    Family data from ReceiptEmailService.
	 * @param int   $school_id School ID for currency formatting.
	 * @return string
	 */
	public static function build_html( $family, $school_id ) {
		$school_name   = isset( $family['school_name'] ) ? esc_html( $family['school_name'] ) : '';
		$session_label = isset( $family['session_label'] ) ? esc_html( $family['session_label'] ) : '';
		$term_label    = isset( $family['term_label'] ) ? esc_html( $family['term_label'] ) : '';
		$students      = isset( $family['students'] ) ? $family['students'] : array();
		$family_total  = isset( $family['family_total_paid'] ) ? (float) $family['family_total_paid'] : 0.0;
		$single_mode   = ! empty( $family['single_student_mode'] );

		$body  = '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; line-height: 1.5; max-width: 640px;">';
		$body .= self::build_header( $school_name, $session_label, $school_id, $term_label );
		$body .= self::build_greeting( $single_mode );

		foreach ( $students as $student ) {
			$body .= self::build_student_section( $student, $school_id );
		}

		if ( ! $single_mode && count( $students ) > 1 ) {
			$body .= self::build_family_summary( $family_total, $school_id );
		}

		$body .= self::build_footer( $school_name );
		$body .= '</div>';

		return $body;
	}

	private static function build_header( $school_name, $session_label, $school_id = 0, $term_label = '' ) {
		$html = '<div style="text-align: center; margin-bottom: 20px;">';
		if ( $school_id ) {
			$logo_html = WLSM_Helper::get_school_logo_email_html( $school_id, wp_strip_all_tags( $school_name ) );
			if ( '' !== $logo_html ) {
				$html .= $logo_html;
			}
		}
		$html .= '<h2 style="margin: 0 0 8px; font-size: 20px;">' . $school_name . '</h2>';
		$html .= '<h3 style="margin: 0 0 4px; font-size: 16px; font-weight: normal;">' . esc_html__( 'Payment Receipt Notification', 'school-management' ) . '</h3>';
		$html .= '<p style="margin: 0; color: #555;">' . esc_html__( 'Academic Session', 'school-management' ) . ' ' . $session_label . '</p>';
		if ( '' !== $term_label && '-' !== $term_label ) {
			$html .= '<p style="margin: 4px 0 0; color: #555;">' . esc_html__( 'Term', 'school-management' ) . ': ' . $term_label . '</p>';
		}
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">';
		return $html;
	}

	private static function build_greeting( $single_student = false ) {
		$html  = '<p style="margin: 0 0 12px;">' . esc_html__( 'Assalamu Alaikum Wa Rahmatullahi Wa Barakatuhu.', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Dear Parent/Guardian,', 'school-management' ) . '</p>';
		if ( $single_student ) {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Please find below the payment receipt(s) for your child.', 'school-management' ) . '</p>';
		} else {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Please find below the payment receipt(s) for your child(ren).', 'school-management' ) . '</p>';
		}
		return $html;
	}

	private static function build_student_section( $student, $school_id ) {
		$name              = isset( $student['name'] ) ? esc_html( $student['name'] ) : '';
		$enrollment_number = isset( $student['enrollment_number'] ) ? esc_html( $student['enrollment_number'] ) : '';
		$class_label       = isset( $student['class_label'] ) ? esc_html( $student['class_label'] ) : '';
		$section_label     = isset( $student['section_label'] ) ? esc_html( $student['section_label'] ) : '';
		$term_label        = isset( $student['term_label'] ) ? esc_html( $student['term_label'] ) : '';
		$payments          = isset( $student['payments'] ) ? $student['payments'] : array();

		$html  = '<div style="margin: 20px 0; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">';
		$html .= '<h3 style="margin: 0 0 12px; font-size: 16px; border-bottom: 2px solid #333; padding-bottom: 6px;">' . $name . '</h3>';
		$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Registration Number', 'school-management' ) . ':</strong> ' . $enrollment_number . '</p>';
		$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Class', 'school-management' ) . ':</strong> ' . $class_label;
		if ( '' !== $section_label ) {
			$html .= ' / ' . $section_label;
		}
		$html .= '</p>';
		if ( '' !== $term_label && '-' !== $term_label ) {
			$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Term', 'school-management' ) . ':</strong> ' . $term_label . '</p>';
		}

		if ( empty( $payments ) ) {
			$html .= '<p style="margin: 12px 0 0; color: #666;">' . esc_html__( 'No payments found for this student.', 'school-management' ) . '</p>';
			$html .= '</div>';
			return $html;
		}

		$html .= '<table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 12px;">';
		$html .= '<tr style="background: #f5f5f5;">';
		$html .= '<th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Receipt', 'school-management' ) . '</th>';
		$html .= '<th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Invoice', 'school-management' ) . '</th>';
		$html .= '<th style="padding: 6px; border: 1px solid #ddd; text-align: right;">' . esc_html__( 'Amount', 'school-management' ) . '</th>';
		$html .= '<th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Method', 'school-management' ) . '</th>';
		$html .= '<th style="padding: 6px; border: 1px solid #ddd; text-align: left;">' . esc_html__( 'Date', 'school-management' ) . '</th>';
		$html .= '</tr>';

		foreach ( $payments as $payment ) {
			$html .= '<tr>';
			$html .= '<td style="padding: 6px; border: 1px solid #ddd;">' . esc_html( $payment['receipt_number'] ) . '</td>';
			$html .= '<td style="padding: 6px; border: 1px solid #ddd;">' . esc_html( $payment['invoice_label'] ) . '</td>';
			$html .= '<td style="padding: 6px; border: 1px solid #ddd; text-align: right; white-space: nowrap;">' . esc_html( self::format_money( $payment['amount'], $school_id ) ) . '</td>';
			$html .= '<td style="padding: 6px; border: 1px solid #ddd;">' . esc_html( $payment['payment_method'] ) . '</td>';
			$html .= '<td style="padding: 6px; border: 1px solid #ddd; white-space: nowrap;">' . esc_html( $payment['date'] ) . '</td>';
			$html .= '</tr>';
		}

		$html .= '</table>';

		$student_total = isset( $student['student_total_paid'] ) ? (float) $student['student_total_paid'] : 0.0;
		$html .= '<p style="margin: 10px 0 0; text-align: right;">' . esc_html__( 'Student Total Paid', 'school-management' ) . ': <strong>' . esc_html( self::format_money( $student_total, $school_id ) ) . '</strong></p>';
		$html .= '</div>';

		return $html;
	}

	private static function build_family_summary( $total, $school_id ) {
		$html  = '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		$html .= '<div style="text-align: center; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . esc_html__( 'FAMILY SUMMARY', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0;">' . esc_html__( 'Total Amount Paid Across All Children:', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 4px 0 0; font-size: 18px; font-weight: bold; color: #2e7d32;">' . esc_html( self::format_money( $total, $school_id ) ) . '</p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		return $html;
	}

	private static function build_footer( $school_name ) {
		$html  = '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px;">' . esc_html__( 'Thank you.', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . $school_name . '</p>';
		$html .= '<p style="margin: 0; color: #555;">' . esc_html__( 'Excellence in Education', 'school-management' ) . '</p>';
		return $html;
	}

	private static function format_money( $amount, $school_id ) {
		$text = WLSM_Config::get_money_text( $amount, $school_id );
		return ( '-' === $text ) ? WLSM_Config::get_money_text( 0, $school_id ) : $text;
	}
}
