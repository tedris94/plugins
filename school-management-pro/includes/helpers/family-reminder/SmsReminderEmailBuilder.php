<?php
defined( 'ABSPATH' ) || die();

/**
 * Builds HTML email bodies for consolidated outstanding fee reminders.
 */
class SmsReminderEmailBuilder {

	/**
	 * Build full HTML email for a family.
	 *
	 * @param array $family    Family data from SmsFamilyReminderService.
	 * @param int   $school_id School ID for currency formatting.
	 * @return string
	 */
	public static function build_html( $family, $school_id ) {
		$school_name   = isset( $family['school_name'] ) ? esc_html( $family['school_name'] ) : '';
		$session_label = isset( $family['session_label'] ) ? esc_html( $family['session_label'] ) : '';
		$students      = isset( $family['students'] ) ? $family['students'] : array();
		$family_total  = isset( $family['family_total_outstanding'] ) ? (float) $family['family_total_outstanding'] : 0.0;
		$single_mode   = ! empty( $family['single_student_mode'] );

		$body  = '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; line-height: 1.5; max-width: 640px;">';
		$body .= self::build_header( $school_name, $session_label, $school_id );
		$body .= self::build_greeting( $single_mode );

		foreach ( $students as $student ) {
			$body .= self::build_student_section( $student, $school_id );
		}

		if ( $single_mode ) {
			$body .= self::build_student_summary( $family_total, $school_id );
		} else {
			$body .= self::build_family_summary( $family_total, $school_id );
		}
		$body .= self::build_payment_instructions( $students );
		$body .= self::build_footer( $school_name );
		$body .= '</div>';

		return $body;
	}

	/**
	 * Preview HTML (same as email, wrapped for admin display).
	 *
	 * @param array $family    Family data.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	public static function build_preview_html( $family, $school_id ) {
		return self::build_html( $family, $school_id );
	}

	/**
	 * @param string $school_name   School name.
	 * @param string $session_label Session label.
	 * @param int    $school_id     School ID for logo.
	 * @return string
	 */
	private static function build_header( $school_name, $session_label, $school_id = 0 ) {
		$html  = '<div style="text-align: center; margin-bottom: 20px;">';
		if ( $school_id ) {
			$logo_html = WLSM_Helper::get_school_logo_email_html( $school_id, wp_strip_all_tags( $school_name ) );
			if ( '' !== $logo_html ) {
				$html .= $logo_html;
			}
		}
		$html .= '<h2 style="margin: 0 0 8px; font-size: 20px;">' . $school_name . '</h2>';
		$html .= '<h3 style="margin: 0 0 4px; font-size: 16px; font-weight: normal;">' . esc_html__( 'Outstanding Fee Statement', 'school-management' ) . '</h3>';
		$html .= '<p style="margin: 0; color: #555;">' . esc_html__( 'Academic Session', 'school-management' ) . ' ' . $session_label . '</p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">';
		return $html;
	}

	/**
	 * @param bool $single_student Whether this reminder is for one child only.
	 * @return string
	 */
	private static function build_greeting( $single_student = false ) {
		$html  = '<p style="margin: 0 0 12px;">' . esc_html__( 'Assalamu Alaikum Wa Rahmatullahi Wa Barakatuhu.', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Dear Parent/Guardian,', 'school-management' ) . '</p>';
		if ( $single_student ) {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Kindly find below the fee status of your child. Balances are grouped by term for easy reference.', 'school-management' ) . '</p>';
		} else {
			$html .= '<p style="margin: 0 0 16px;">' . esc_html__( 'Kindly find below the fee status of your child(ren). Balances are grouped by term for easy reference.', 'school-management' ) . '</p>';
		}
		return $html;
	}

	/**
	 * @param array $student   Student balance profile.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function build_student_section( $student, $school_id ) {
		$html  = '<div style="margin: 20px 0; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">';
		$html .= '<h3 style="margin: 0 0 12px; font-size: 16px; border-bottom: 2px solid #333; padding-bottom: 6px;">' . esc_html( $student['name'] ) . '</h3>';
		$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Registration Number', 'school-management' ) . ':</strong> ' . esc_html( $student['enrollment_number'] ) . '</p>';
		$html .= '<p style="margin: 0 0 4px;"><strong>' . esc_html__( 'Class', 'school-management' ) . ':</strong> ' . esc_html( $student['class_label'] ) . '</p>';
		$html .= '<p style="margin: 0 0 12px;"><strong>' . esc_html__( 'Academic Session', 'school-management' ) . ':</strong> ' . esc_html( $student['session_label'] ) . '</p>';

		foreach ( $student['terms'] as $term ) {
			$html .= self::build_term_block( $term, $school_id );
		}

		if ( ! empty( $student['prior_session_debts'] ) ) {
			foreach ( $student['prior_session_debts'] as $prior ) {
				$html .= '<p style="margin: 12px 0 6px; font-weight: bold; color: #8a6d3b;">';
				$html .= esc_html__( 'Prior Session', 'school-management' ) . ': ' . esc_html( $prior['session_label'] );
				$html .= '</p>';
				foreach ( $prior['terms'] as $term ) {
					if ( empty( $term['has_fees'] ) || (float) $term['outstanding'] <= 0.009 ) {
						continue;
					}
					$html .= self::build_term_block( $term, $school_id );
				}
			}
		}

		$html .= '</div>';
		return $html;
	}

	/**
	 * @param array $term      Term balance data.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function build_term_block( $term, $school_id ) {
		$html  = '<div style="margin: 12px 0;">';
		$html .= '<p style="margin: 0 0 6px; font-weight: bold; text-transform: uppercase;">' . esc_html( $term['label'] ) . '</p>';

		if ( empty( $term['has_fees'] ) ) {
			$html .= '<p style="margin: 0; color: #666;">' . esc_html__( 'No outstanding balance for this term.', 'school-management' ) . '</p>';
		} elseif ( ! empty( $term['cleared'] ) ) {
			$html .= '<p style="margin: 0; color: #2e7d32;">&#10003; ' . esc_html__( 'CLEARED', 'school-management' ) . '</p>';
		} else {
			$html .= '<table style="width: 100%; border-collapse: collapse; font-size: 13px;">';
			foreach ( $term['fee_lines'] as $line ) {
				$html .= '<tr>';
				$html .= '<td style="padding: 2px 0;">' . esc_html( $line['label'] ) . '</td>';
				$html .= '<td style="padding: 2px 0; text-align: right; white-space: nowrap;">' . esc_html( self::format_money( $line['amount'], $school_id ) ) . '</td>';
				$html .= '</tr>';
			}
			if ( empty( $term['fee_lines'] ) && $term['payable'] > 0 ) {
				$html .= '<tr><td style="padding: 2px 0;">' . esc_html__( 'Fees', 'school-management' ) . '</td>';
				$html .= '<td style="padding: 2px 0; text-align: right;">' . esc_html( self::format_money( $term['payable'], $school_id ) ) . '</td></tr>';
			}
			$html .= '<tr><td style="padding: 4px 0; border-top: 1px dashed #ccc;">' . esc_html__( 'Paid', 'school-management' ) . '</td>';
			$html .= '<td style="padding: 4px 0; text-align: right; border-top: 1px dashed #ccc;">' . esc_html( self::format_money( $term['paid'], $school_id ) ) . '</td></tr>';
			$html .= '<tr><td style="padding: 2px 0; font-weight: bold;">' . esc_html__( 'Outstanding', 'school-management' ) . '</td>';
			$html .= '<td style="padding: 2px 0; text-align: right; font-weight: bold; color: #c0392b;">' . esc_html( self::format_money( $term['outstanding'], $school_id ) ) . '</td></tr>';
			$html .= '</table>';
		}

		$html .= '</div>';
		return $html;
	}

	/**
	 * @param float $total     Family total.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function build_family_summary( $total, $school_id ) {
		$html  = '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		$html .= '<div style="text-align: center; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . esc_html__( 'FAMILY SUMMARY', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 4px;">' . esc_html__( 'Total Outstanding Across All Children:', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0; font-size: 18px; font-weight: bold; color: #c0392b;">' . esc_html( self::format_money( $total, $school_id ) ) . '</p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		return $html;
	}

	/**
	 * @param float $total     Student total.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function build_student_summary( $total, $school_id ) {
		$html  = '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		$html .= '<div style="text-align: center; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . esc_html__( 'STUDENT SUMMARY', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 4px;">' . esc_html__( 'Total Outstanding:', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0; font-size: 18px; font-weight: bold; color: #c0392b;">' . esc_html( self::format_money( $total, $school_id ) ) . '</p>';
		$html .= '</div>';
		$html .= '<hr style="border: none; border-top: 2px solid #333; margin: 20px 0;">';
		return $html;
	}

	/**
	 * @param array $students Student profiles for payment description hints.
	 * @return string
	 */
	private static function build_payment_instructions( $students ) {
		$html  = '<div style="margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 8px; font-weight: bold;">' . esc_html__( 'PAYMENT INSTRUCTIONS', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 8px;">' . esc_html__( 'Make bank transfer using:', 'school-management' ) . '</p>';
		$html .= '<ul style="margin: 0 0 12px; padding-left: 20px;">';
		foreach ( $students as $student ) {
			$html .= '<li><em>' . esc_html( $student['name'] ) . ' - ' . esc_html( $student['class_label'] ) . '</em></li>';
		}
		$html .= '</ul>';
		$html .= '<p style="margin: 0;">' . esc_html__( 'as payment description and send proof of payment to the School Cashier via WhatsApp:', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 8px 0 0; font-weight: bold;">+234 811 705 9299</p>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * @param string $school_name School name.
	 * @return string
	 */
	private static function build_footer( $school_name ) {
		$html  = '<hr style="border: none; border-top: 1px solid #ccc; margin: 16px 0;">';
		$html .= '<p style="margin: 0 0 4px;">' . esc_html__( 'Thank you.', 'school-management' ) . '</p>';
		$html .= '<p style="margin: 0 0 4px; font-weight: bold;">' . $school_name . '</p>';
		$html .= '<p style="margin: 0; color: #555;">' . esc_html__( 'Excellence in Education', 'school-management' ) . '</p>';
		return $html;
	}

	/**
	 * @param float $amount    Amount.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function format_money( $amount, $school_id ) {
		$text = WLSM_Config::get_money_text( $amount, $school_id );
		return ( '-' === $text ) ? WLSM_Config::get_money_text( 0, $school_id ) : $text;
	}
}
