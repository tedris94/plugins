<?php
defined( 'ABSPATH' ) || die();

/**
 * Builds HTML email bodies for manual (individual / family-wise) invoice emails.
 */
class InvoiceEmailBuilder {

	/**
	 * Build full HTML invoice email for a family (one or more children).
	 *
	 * @param array $family    Family invoice data from InvoiceEmailService.
	 * @param int   $school_id School ID for currency formatting.
	 * @return string
	 */
	public static function build_html( $family, $school_id ) {
		$school_name   = isset( $family['school_name'] ) ? esc_html( $family['school_name'] ) : '';
		$session_label = isset( $family['session_label'] ) ? esc_html( $family['session_label'] ) : '';
		$students      = isset( $family['students'] ) ? $family['students'] : array();
		$family_payable = isset( $family['family_total_payable'] ) ? (float) $family['family_total_payable'] : 0.0;
		$family_balance = isset( $family['family_total_balance'] ) ? (float) $family['family_total_balance'] : 0.0;
		$single_mode   = ! empty( $family['single_student_mode'] );

		$body  = '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; line-height: 1.5; max-width: 640px;">';
		$body .= self::build_header( $school_name, $session_label, $school_id );
		$body .= self::build_greeting( $single_mode );

		foreach ( $students as $student ) {
			$body .= self::build_student_section( $student, $school_id );
		}

		if ( ! $single_mode && count( $students ) > 1 ) {
			$body .= self::build_family_summary( $family_payable, $family_balance, $school_id );
		}

		$body .= self::build_payment_instructions( $students );
		$body .= self::build_footer( $school_name );
		$body .= '</div>';

		return $body;
	}

	private static function build_header( $school_name, $session_label, $school_id = 0 ) {
		$html = '<div style="text-align: center; margin-bottom: 20px;">';
		if ( $school_id ) {
			$logo_html = WLSM_Helper::get_school_logo_email_html( $school_id, wp_strip_all_tags( $school_name ) );
			if ( '' !== $logo_html ) {
				$html .= $logo_html;
			}
		}
		$html .= '<h2 style="margin: 0 0 8px; font-size: 20px;">' . $school_name . '</h2>';
		$html .= '<h3 style="margin: 0 0 4px; font-size: 16px; font-weight: normal;">' . esc_html__( 'Fee Invoice Notification', 'school-management' ) . '</h3>';
		$html .= '<p style="margin: 0; color: #555;">' . esc_html__( 'Academic Session', 'school-management' ) . ' ' . $session_label . '</p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">';
		return $html;
	}

	private static function build_greeting( $single_student = false ) {
		$html  = '<p style="margin: 0 0 12px;">' . esc_html__( 'Assalamu Alaikum Wa Rahmatullahi Wa Barakatuhu.', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Dear Parent/Guardian,', 'school-management' ) . '</p>';
		if ( $single_student ) {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Please find below the fee invoice(s) generated for your child.', 'school-management' ) . '</p>';
		} else {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Please find below the fee invoice(s) generated for your child(ren).', 'school-management' ) . '</p>';
		}
		return $html;
	}

	private static function build_student_section( $student, $school_id ) {
		$name              = isset( $student['name'] ) ? esc_html( $student['name'] ) : '';
		$enrollment_number = isset( $student['enrollment_number'] ) ? esc_html( $student['enrollment_number'] ) : '';
		$class_label       = isset( $student['class_label'] ) ? esc_html( $student['class_label'] ) : '';
		$invoices          = isset( $student['invoices'] ) ? $student['invoices'] : array();

		$html  = '<div style="margin: 20px 0; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">';
		$html .= '<h3 style="margin: 0 0 12px; font-size: 16px; border-bottom: 2px solid #333; padding-bottom: 6px;">' . $name . '</h3>';
		$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Registration Number', 'school-management' ) . ':</strong> ' . $enrollment_number . '</p>';
		$html .= '<p style="margin: 0 0 12px;"><strong>' . esc_html__( 'Class', 'school-management' ) . ':</strong> ' . $class_label . '</p>';

		if ( empty( $invoices ) ) {
			$html .= '<p style="margin: 0; color: #666;">' . esc_html__( 'No pending invoices for this student.', 'school-management' ) . '</p>';
			$html .= '</div>';
			return $html;
		}

		$terms = array();
		foreach ( $invoices as $invoice ) {
			$items = ! empty( $invoice['fee_items'] ) ? $invoice['fee_items'] : array( array( 'term' => $invoice['term'], 'label' => $invoice['number'], 'amount' => $invoice['payable'], 'paid' => $invoice['paid'] ) );
			foreach ( $items as $item ) {
				$term = trim( (string) $item['term'] );
				if ( '' !== $term && '-' !== $term ) {
					$terms[ $term ][] = $item;
				}
			}
		}
		$term_order = array_keys( WLSM_Helper::fee_term_list() );
		uksort( $terms, function( $a, $b ) use ( $term_order ) {
			$position_a = array_search( $a, $term_order, true );
			$position_b = array_search( $b, $term_order, true );
			return ( false === $position_a ? 999 : $position_a ) <=> ( false === $position_b ? 999 : $position_b );
		} );
		foreach ( $terms as $term => $items ) {
			$term_label = WLSM_Helper::fee_term_list();
			$term_label = isset( $term_label[ $term ] ) ? $term_label[ $term ] : $term;
			$html .= '<div style="margin: 16px 0;">';
			$html .= '<p style="margin: 0 0 6px; font-weight: bold; text-transform: uppercase;">' . esc_html( $term_label ) . '</p>';
			$term_total = 0.0;
			foreach ( $items as $item ) {
				$amount = (float) $item['amount'];
				$term_total += max( 0, $amount - (float) $item['paid'] );
				$html .= '<p style="margin: 0 0 3px;">' . esc_html( $item['label'] ) . '<span style="float: right;">' . esc_html( self::format_money( $amount, $school_id ) ) . '</span></p>';
			}
			$html .= '<p style="border-top: 1px dotted #aaa; margin: 6px 0 0; padding-top: 4px; font-weight: bold;">' . esc_html__( 'Outstanding', 'school-management' ) . '<span style="float: right; color: #c0392b;">' . esc_html( self::format_money( $term_total, $school_id ) ) . '</span></p>';
			$html .= '</div>';
		}

		$student_payable = isset( $student['student_total_payable'] ) ? (float) $student['student_total_payable'] : 0.0;
		$student_balance = isset( $student['student_total_balance'] ) ? (float) $student['student_total_balance'] : 0.0;
		$html .= '<p style="margin: 10px 0 0; text-align: right;">' . esc_html__( 'Total Payable', 'school-management' ) . ': <strong>' . esc_html( self::format_money( $student_payable, $school_id ) ) . '</strong></p>';
		$html .= '<p style="margin: 2px 0 0; text-align: right;">' . esc_html__( 'Outstanding Balance', 'school-management' ) . ': <strong style="color:#c0392b;">' . esc_html( self::format_money( $student_balance, $school_id ) ) . '</strong></p>';

		$html .= '</div>';
		return $html;
	}

	private static function build_family_summary( $payable, $balance, $school_id ) {
		$html  = '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		$html .= '<div style="text-align: center; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . esc_html__( 'FAMILY SUMMARY', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 4px;">' . esc_html__( 'Total Payable Across All Children:', 'school-management' ) . ' <strong>' . esc_html( self::format_money( $payable, $school_id ) ) . '</strong></p>';
		$html .= '<p style="margin: 0; font-size: 16px;">' . esc_html__( 'Total Outstanding:', 'school-management' ) . ' <strong style="color:#c0392b;">' . esc_html( self::format_money( $balance, $school_id ) ) . '</strong></p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		return $html;
	}

	private static function build_payment_instructions( $students ) {
		$html  = '<div style="margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 8px; font-weight: bold;">' . esc_html__( 'PAYMENT INSTRUCTIONS', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 8px;">' . esc_html__( 'Make bank transfer using the following as payment description:', 'school-management' ) . '</p>';
		$html .= '<ul style="margin: 0 0 12px; padding-left: 20px;">';
		foreach ( $students as $student ) {
			$class_label = isset( $student['class_label'] ) ? esc_html( $student['class_label'] ) : '';
			$html .= '<li><em>' . esc_html( $student['name'] ) . ' - ' . $class_label . '</em></li>';
		}
		$html .= '</ul>';
		$html .= '<p style="margin: 0;">' . esc_html__( 'and send proof of payment to the School Cashier via WhatsApp:', 'school-management' ) . '</p>';
		$html .= '<strong>' . esc_html__( '+234 811 705 9299', 'school-management' ) . '</strong>';
		// Broken down to safely inject <strong> tags around the uniform requirements
	$html .= '<p style="margin: 0;">';
	$html .= esc_html__( 'Other requirements include ', 'school-management' );
	$html .= '<strong>' . esc_html__( 'black shoes with white socks', 'school-management' ) . '</strong>';
	$html .= esc_html__( ' for Mondays, Tuesdays, and Thursdays, and ', 'school-management' );
	$html .= '<strong>' . esc_html__( 'white canvas shoes', 'school-management' ) . '</strong>';
	$html .= esc_html__( ' for Wednesdays only.', 'school-management' );
	$html .= '</p>';
		$html .= '</div>';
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
