<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_SMS.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Helper.php';

class WLSM_Notify {
	private static $last_payment_receipt_error = '';

	public static function get_last_payment_receipt_error() {
		return self::$last_payment_receipt_error;
	}

	private static function set_last_payment_receipt_error( $message ) {
		self::$last_payment_receipt_error = $message;
	}

	public static function notify_for_student_admission( $data ) {
		$school_id = $data['school_id'];

		$settings_email_student_admission = WLSM_M_Setting::get_settings_email_student_admission( $school_id );
		$email_student_admission_enable   = $settings_email_student_admission['enable'];

		$settings_sms_student_admission = WLSM_M_Setting::get_settings_sms_student_admission( $school_id );
		$sms_student_admission_enable   = $settings_sms_student_admission['enable'];

		if ( $email_student_admission_enable || $sms_student_admission_enable ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.email, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, ss.label as session_label, sr.roll_number, u.user_email as login_email, u.user_login as username, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$email_to = $student->email ? $student->email : $student->login_email;
			$sms_to   = $student->phone ? $student->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'student_admission';

			$name = stripcslashes( $student->student_name );

			// Handle password: use provided password, or show message if empty
			$password_value = $data['password'];
			if ( empty( $password_value ) && ! empty( $student->username ) ) {
				// Fallback: if password is still empty (shouldn't happen with new enrollment logic)
				$password_value = esc_html__( 'Use your existing password', 'school-management' );
			}

			$placeholders = array(
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[LOGIN_USERNAME]'    => $student->username,
				'[LOGIN_EMAIL]'       => $student->login_email,
				'[LOGIN_PASSWORD]'    => $password_value,
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
				'[SESSION]'           => stripcslashes( $student->session_label ),
			);

			if ( $email_student_admission_enable && $email_to ) {
				// Student Admission Email template.
				$subject = $settings_email_student_admission['subject'];
				$body    = $settings_email_student_admission['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_student_admission_enable && $sms_to ) {
				// Student Admission SMS template.
				$message = $settings_sms_student_admission['message'];
				$template_id = $settings_sms_student_admission['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_invoice_generated( $data ) {
		// Automatic emails on invoice creation are disabled; manual send from Fee Invoices passes manual => true.
		if ( empty( $data['manual'] ) ) {
			return false;
		}

		$school_id = $data['school_id'];
		$session_id = $data['session_id'];
		$invoice_id = $data['invoice_id'];

		// Prevent duplicate email sends - check if email was already sent for this invoice
		$email_sent_key = 'wlsm_invoice_email_sent_' . $invoice_id;
		if ( get_transient($email_sent_key) ) {
			error_log("WLSM: Duplicate email prevented for invoice ID {$invoice_id} - email already sent");
			return false;
		}

		$settings_email_invoice_generated = WLSM_M_Setting::get_settings_email_invoice_generated( $school_id );
		$email_invoice_generated_enable   = $settings_email_invoice_generated['enable'];

		$settings_sms_invoice_generated = WLSM_M_Setting::get_settings_sms_invoice_generated( $school_id );
		$sms_invoice_generated_enable   = $settings_sms_invoice_generated['enable'];

		if ( $email_invoice_generated_enable || $sms_invoice_generated_enable ) {
			global $wpdb;
			$invoice = $wpdb->get_row(
				$wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, i.amount as payable, i.fee_list, i.invoice_amount_total, i.discount, sr.name as student_name, sr.phone, sr.email, sr.admission_number, sr.enrollment_number, sr.roll_number, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND i.ID = %d AND sr.is_active = 1', $school_id, $data['session_id'], $data['invoice_id'] )
			);

			if ( ! $invoice ) {
				return false;
			}

			$email_to = $invoice->email ? $invoice->email : $invoice->login_email;
			$sms_to   = $invoice->phone ? $invoice->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			// Get school logo URL - ensure absolute URL for email clients.
			$logo_data       = WLSM_Helper::get_school_logo_for_email( $school_id );
			$school_logo_url = $logo_data['src'];
			$logo_display_url = WLSM_Helper::get_school_logo_display_url( $school_id );
			if ( '' === $school_logo_url ) {
				$school_logo_url = $logo_display_url;
			}

			// Get invoice total paid amount
			$invoice_total_paid = 0;
			if ( $invoice->ID ) {
				$invoice_total_paid = WLSM_M_Staff_Accountant::get_invoice_payments_total( $invoice->ID );
			}

			// Calculate invoice details
			$invoice_amount_total = $invoice->invoice_amount_total ? floatval( $invoice->invoice_amount_total ) : 0;
			$invoice_amount = $invoice->payable ? floatval( $invoice->payable ) : 0;
			$discount_percent = $invoice->discount ? floatval( $invoice->discount ) : 0;

			// Get discount data from WLSM_DISCOUNTS table
			$total_discount_amount = 0;
			$fee_items_html = '';
			$fee_items_array = array();

			// Get all discounts for this invoice
			$discounts = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM " . WLSM_DISCOUNTS . " WHERE invoice_id = %d",
					$invoice->ID
				)
			);

			// Create a discount lookup array by fee label
			$discount_lookup = array();
			if ( $discounts ) {
				foreach ( $discounts as $discount ) {
					$discount_label = isset( $discount->fee_label ) ? $discount->fee_label : '';
					if ( $discount_label ) {
						$discount_lookup[ $discount_label ] = array(
							'percent' => isset( $discount->discount_percent ) ? floatval( $discount->discount_percent ) : 0,
							'amount'  => isset( $discount->amount ) ? floatval( $discount->amount ) : 0,
						);
					}
				}
			}
			
			// Parse fee_list to calculate fees and build detailed breakdown
			if ( $invoice->fee_list ) {
				$fee_list = @unserialize( $invoice->fee_list );
				// If unserialize fails, try json_decode as fallback
				if ( $fee_list === false && is_string( $invoice->fee_list ) ) {
					$fee_list = json_decode( $invoice->fee_list, true );
				}
				
				if ( is_array( $fee_list ) && ! empty( $fee_list ) ) {
					foreach ( $fee_list as $fee ) {
						$fee_label = isset( $fee['label'] ) ? $fee['label'] : '';
						$fee_amount = isset( $fee['amount'] ) ? floatval( $fee['amount'] ) : 0;
						
						// Check if fee has discounted_amount (new structure with concessions)
						$fee_discounted_amount = isset( $fee['discounted_amount'] ) ? floatval( $fee['discounted_amount'] ) : $fee_amount;
						$fee_discount_applied = isset( $fee['discount_applied'] ) ? floatval( $fee['discount_applied'] ) : 0;
						$fee_concession_applied = isset( $fee['concession_applied'] ) ? floatval( $fee['concession_applied'] ) : 0;
						
						// Calculate discount amounts
						$fee_discount_amount = $fee_discount_applied;
						$fee_discount_percent = 0;
						$fee_net_amount = $fee_discounted_amount; // Use discounted amount (after discount and concession)
						
						// Try to find matching discount from WLSM_DISCOUNTS table (for backward compatibility)
						if ( $fee_discount_amount == 0 ) {
							foreach ( $discount_lookup as $discount_label => $discount_data ) {
								if ( stripos( $fee_label, $discount_label ) !== false || stripos( $discount_label, $fee_label ) !== false ) {
									if ( $discount_data['percent'] > 0 ) {
										$fee_discount_amount = ( $fee_amount * $discount_data['percent'] ) / 100;
										$fee_discount_percent = $discount_data['percent'];
									} else if ( $discount_data['amount'] > 0 ) {
										$fee_discount_amount = $discount_data['amount'];
									}
									$fee_net_amount = $fee_amount - $fee_discount_amount;
									$total_discount_amount += $fee_discount_amount;
									break;
								}
							}
						} else {
							// Calculate discount percent if we have discount amount
							if ( $fee_amount > 0 && $fee_discount_amount > 0 ) {
								$fee_discount_percent = ( $fee_discount_amount / $fee_amount ) * 100;
							}
							$total_discount_amount += $fee_discount_amount;
						}
						
						// Store fee item for HTML generation
						$fee_items_array[] = array(
							'label' => $fee_label,
							'amount' => $fee_amount,
							'discounted_amount' => $fee_discounted_amount,
							'discount_percent' => $fee_discount_percent,
							'discount_amount' => $fee_discount_amount,
							'concession_amount' => $fee_concession_applied,
							'net_amount' => $fee_net_amount,
							'fee_type_id' => isset( $fee['fee_type_id'] ) ? absint( $fee['fee_type_id'] ) : 0,
						);
					}
				}
			}

			// Resolve invoice term from fee mappings, fallback to invoice title text.
			$invoice_term = '';
			$fee_term_list = WLSM_Helper::fee_term_list();
			$fee_type_ids = array();
			if ( ! empty( $fee_items_array ) ) {
				foreach ( $fee_items_array as $fee_item ) {
					if ( isset( $fee_item['fee_type_id'] ) ) {
						$fee_type_id = absint( $fee_item['fee_type_id'] );
						if ( $fee_type_id ) {
							$fee_type_ids[] = $fee_type_id;
						}
					}
				}
			}
			$fee_type_ids = array_values( array_unique( array_filter( $fee_type_ids ) ) );
			if ( ! empty( $fee_type_ids ) ) {
				$ids_sql       = implode( ',', array_map( 'intval', $fee_type_ids ) );
				$fee_term_rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND ID IN (' . $ids_sql . ')',
						$school_id
					)
				);
				if ( $fee_term_rows ) {
					$term_labels = array();
					foreach ( $fee_term_rows as $fee_term_row ) {
						$term_key = isset( $fee_term_row->term ) ? trim( (string) $fee_term_row->term ) : '';
						if ( $term_key && isset( $fee_term_list[ $term_key ] ) ) {
							$term_labels[] = $fee_term_list[ $term_key ];
						}
					}
					$term_labels = array_values( array_unique( array_filter( $term_labels ) ) );
					if ( ! empty( $term_labels ) ) {
						$invoice_term = implode( ', ', $term_labels );
					}
				}
			}
			if ( empty( $invoice_term ) ) {
				$title_lower = strtolower( (string) $invoice->invoice_title );
				foreach ( $fee_term_list as $term_key => $term_label ) {
					if ( false !== strpos( $title_lower, strtolower( $term_label ) ) ) {
						$invoice_term = $term_label;
						break;
					}
				}
			}

			// When fee_list omits fee_type_id, resolve term from fee label against fee types for this school/session.
			if ( empty( $invoice_term ) && ! empty( $fee_items_array ) ) {
				$resolved_terms = array();
				foreach ( $fee_items_array as $fee_item ) {
					$fee_label_lookup = isset( $fee_item['label'] ) ? trim( (string) $fee_item['label'] ) : '';
					if ( '' === $fee_label_lookup ) {
						continue;
					}
					$db_term = $wpdb->get_var(
						$wpdb->prepare(
							'SELECT term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND session_id = %d AND label = %s ORDER BY ID DESC LIMIT 1',
							$school_id,
							$session_id,
							$fee_label_lookup
						)
					);
					if ( ! $db_term ) {
						$db_term = $wpdb->get_var(
							$wpdb->prepare(
								'SELECT term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND label = %s ORDER BY ID DESC LIMIT 1',
								$school_id,
								$fee_label_lookup
							)
						);
					}
					if ( $db_term && isset( $fee_term_list[ $db_term ] ) ) {
						$resolved_terms[] = $fee_term_list[ $db_term ];
					}
				}
				$resolved_terms = array_values( array_unique( array_filter( $resolved_terms ) ) );
				if ( ! empty( $resolved_terms ) ) {
					$invoice_term = implode( ', ', $resolved_terms );
				}
			}

			// Build HTML for fee items breakdown
			if ( ! empty( $fee_items_array ) ) {
				// Start table with proper structure
				$fee_items_html .= '<table style="width:100%; border-collapse:collapse; margin:15px 0; background-color:#ffffff;">';
				$fee_items_html .= '<thead>';
				$fee_items_html .= '<tr style="background-color:#f3f4f6;">';
				$fee_items_html .= '<th style="padding:12px; text-align:left; border-bottom:2px solid #d1d5db; font-weight:bold; color:#111827;">Item</th>';
				$fee_items_html .= '<th style="padding:12px; text-align:right; border-bottom:2px solid #d1d5db; font-weight:bold; color:#111827;">Amount</th>';
				$fee_items_html .= '</tr>';
				$fee_items_html .= '</thead>';
				$fee_items_html .= '<tbody>';
				
				foreach ( $fee_items_array as $fee_item ) {
					$fee_label_display = esc_html( stripcslashes( $fee_item['label'] ) );
					$fee_amount_display = WLSM_Config::sanitize_money( $fee_item['amount'] );
					$fee_net_amount_display = WLSM_Config::sanitize_money( $fee_item['net_amount'] );
					
					// Show original amount
					$fee_items_html .= '<tr>';
					$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; color:#111827;">' . $fee_label_display . '</td>';
					$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#111827;">₦' . $fee_amount_display . '</td>';
					$fee_items_html .= '</tr>';
					
					// Show discount if any
					if ( $fee_item['discount_amount'] > 0 ) {
						$discount_display = '';
						if ( $fee_item['discount_percent'] > 0 ) {
							$discount_display = ' (' . number_format( $fee_item['discount_percent'], 2 ) . '%)';
						}
						$fee_items_html .= '<tr>';
						$fee_items_html .= '<td style="padding:8px 10px 8px 30px; border-bottom:1px solid #e5e7eb; color:#059669; font-size:14px;">&nbsp;&nbsp;&nbsp;Discount' . $discount_display . '</td>';
						$fee_items_html .= '<td style="padding:8px 10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#059669; font-size:14px;">-₦' . WLSM_Config::sanitize_money( $fee_item['discount_amount'] ) . '</td>';
						$fee_items_html .= '</tr>';
					}
					
					// Show concession if any
					if ( $fee_item['concession_amount'] > 0 ) {
						$fee_items_html .= '<tr>';
						$fee_items_html .= '<td style="padding:8px 10px 8px 30px; border-bottom:1px solid #e5e7eb; color:#2563eb; font-size:14px;">&nbsp;&nbsp;&nbsp;Concession</td>';
						$fee_items_html .= '<td style="padding:8px 10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#2563eb; font-size:14px;">-₦' . WLSM_Config::sanitize_money( $fee_item['concession_amount'] ) . '</td>';
						$fee_items_html .= '</tr>';
					}
					
					// Show final amount if different from original
					if ( $fee_item['net_amount'] != $fee_item['amount'] ) {
						$fee_items_html .= '<tr>';
						$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; font-weight:bold; color:#111827;">' . $fee_label_display . ' (After Discount/Concession)</td>';
						$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; text-align:right; font-weight:bold; color:#111827;">₦' . $fee_net_amount_display . '</td>';
						$fee_items_html .= '</tr>';
					}
				}
				
				// Close table
				$fee_items_html .= '</tbody>';
				$fee_items_html .= '</table>';
			} else {
				// Fallback: if no fee_list, use invoice_amount_total
				$fee_items_html = '<table style="width:100%; border-collapse:collapse; margin:15px 0;">';
				$fee_items_html .= '<tr><td style="padding:10px; border-bottom:1px solid #e5e7eb; color:#6b7280;" colspan="2">No fee breakdown available</td></tr>';
				$fee_items_html .= '</table>';
			}

			// Calculate total payable
			if ( ! empty( $fee_items_array ) ) {
				$total_payable = 0;
				foreach ( $fee_items_array as $fee_item ) {
					$total_payable += $fee_item['net_amount'];
				}
			} else {
				// Fallback to invoice amount if no fee_list
				$total_payable = $invoice_amount > 0 ? $invoice_amount : $invoice_amount_total;
			}
			
			$balance = $total_payable - $invoice_total_paid;

			$for = 'invoice_generated';

			$name = stripcslashes( $invoice->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'       => $invoice->invoice_title,
				'[INVOICE_TERM]'        => $invoice_term,
				'[INVOICE_NUMBER]'      => $invoice->invoice_number,
				'[INVOICE_PAYABLE]'     => WLSM_Config::sanitize_money( $invoice->payable ),
				'[INVOICE_DATE_ISSUED]' => WLSM_Config::get_date_text( $invoice->date_issued ),
				'[INVOICE_DUE_DATE]'    => WLSM_Config::get_date_text( $invoice->due_date ),
				'[STUDENT_NAME]'        => $name,
				'[CLASS]'               => stripcslashes( $invoice->class_label ),
				'[SECTION]'             => stripcslashes( $invoice->section_label ),
				'[ROLL_NUMBER]'         => $invoice->roll_number,
				'[ENROLLMENT_NUMBER]'   => $invoice->enrollment_number,
				'[ADMISSION_NUMBER]'    => $invoice->admission_number,
				'[SCHOOL_NAME]'         => stripcslashes( $invoice->school_name ),
				'[SESSION]'             => stripcslashes( $invoice->session_label ),
				'[SCHOOL_LOGO_URL]'     => $logo_display_url,
				'[TOTAL_PAYABLE]'       => WLSM_Config::sanitize_money( $total_payable ),
				'[BALANCE]'             => WLSM_Config::sanitize_money( $balance ),
				'[FEE_ITEMS_BREAKDOWN]' => $fee_items_html,
			);

			$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);

			require_once WLSM_PLUGIN_DIR_PATH . 'includes/vendor/autoload.php';

			// $payments = WLSM_M_Staff_Accountant::get_invoice_payments($invoice_id);

			ob_start();
			require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/invoice_email.php';

			$html = ob_get_clean();

			// $mpdf = new \Mpdf\Mpdf();
			// $mpdf->WriteHTML($html);
			// $mpdf->Output();

			// // $mpdf->WriteHTML(utf8_encode($html));
			// $attachments = $mpdf->Output('invoice.pdf', 'S');
			$attachments= [];

			if ( $email_invoice_generated_enable && $email_to ) {
				// Invoice Generated Email template.
				$subject = $settings_email_invoice_generated['subject'];
				$body    = $settings_email_invoice_generated['body'];

				// Backward-compatible content upgrade for invoice term in existing templates.
				if ( false !== strpos( $subject, 'New Fee Invoice - [INVOICE_TITLE] for [STUDENT_NAME]' ) ) {
					$subject = '[INVOICE_TERM] Fee Invoice';
				}

				$session_line = '<p style="margin: 6px 0 0; color: #6b7280; font-size: 14px;">Academic Session: [SESSION]</p>';
				$term_line    = '<p style="margin: 6px 0 0; color: #6b7280; font-size: 14px;">Invoice Term: [INVOICE_TERM]</p>';
				if ( false !== strpos( $body, $session_line ) && false === strpos( $body, $term_line ) ) {
					$body = str_replace( $session_line, $term_line . $session_line, $body );
				}
				$body = str_replace(
					'A new fee invoice has been generated for ',
					'[INVOICE_TERM] fee invoice has been generated for ',
					$body
				);

				// Always substitute term here so mail is correct even if an older WLSM_Email build omits [INVOICE_TERM] from its whitelist.
				$subject = str_replace( '[INVOICE_TERM]', $invoice_term, $subject );
				$body    = str_replace( '[INVOICE_TERM]', $invoice_term, $body );

				$logo_html = WLSM_Helper::get_school_logo_email_html( $school_id, stripcslashes( $invoice->school_name ), $school_logo_url );
				if ( false === stripos( $body, '[SCHOOL_LOGO' ) && '' !== $logo_html ) {
					$body = $logo_html . $body;
				}

				WLSM_Email::send_email( $school_id, $email_to, $subject, $body, $name, $for, $placeholders, $attachments, $logo_data['inline'] );

				// Mark email as sent to prevent duplicates (expires in 24 hours)
				set_transient($email_sent_key, true, 86400);
				error_log("WLSM: Invoice email sent for invoice ID {$invoice_id} to {$email_to}");
			}

			if ( $sms_invoice_generated_enable && $sms_to ) {
				// Invoice Generated SMS template.
				$message = $settings_sms_invoice_generated['message'];
				$template_id = $settings_sms_invoice_generated['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_online_fee_submission( $data ) {
		$school_id = $data['school_id'];

		$settings_email_online_fee_submission = WLSM_M_Setting::get_settings_email_online_fee_submission( $school_id );
		$email_online_fee_submission_enable   = $settings_email_online_fee_submission['enable'];

		$settings_sms_online_fee_submission = WLSM_M_Setting::get_settings_sms_online_fee_submission( $school_id );
		$sms_online_fee_submission_enable   = $settings_sms_online_fee_submission['enable'];

		if ( $email_online_fee_submission_enable || $sms_online_fee_submission_enable ) {
			global $wpdb;
			$payment = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.email, p.receipt_number, p.amount, p.payment_method, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $data['session_id'], $data['payment_id'] )
			);

			if ( ! $payment ) {
				return false;
			}

			$email_to = $payment->email ? $payment->email : $payment->login_email;
			$sms_to   = $payment->phone ? $payment->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'online_fee_submission';

			$name = stripcslashes( $payment->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'     => $payment->invoice_title ? $payment->invoice_title : $payment->invoice_label,
				'[RECEIPT_NUMBER]'    => $payment->receipt_number,
				'[AMOUNT]'            => WLSM_Config::sanitize_money( $payment->amount ),
				'[PAYMENT_METHOD]'    => WLSM_M_Invoice::get_payment_method_text( $payment->payment_method ),
				'[DATE]'              => WLSM_Config::get_date_text( $payment->created_at ),
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $payment->class_label ),
				'[SECTION]'           => stripcslashes( $payment->section_label ),
				'[ROLL_NUMBER]'       => $payment->roll_number,
				'[ENROLLMENT_NUMBER]' => $payment->enrollment_number,
				'[ADMISSION_NUMBER]'  => $payment->admission_number,
				'[SCHOOL_NAME]'       => stripcslashes( $payment->school_name ),
				'[SESSION]'          => stripcslashes( $payment->session_label ),
			);

			if ( $email_online_fee_submission_enable && $email_to ) {
				// Online Fee Submission Email template.
				$subject = $settings_email_online_fee_submission['subject'];
				$body    = $settings_email_online_fee_submission['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_online_fee_submission_enable && $sms_to ) {
				// Online Fee Submission SMS template.
				$message = $settings_sms_online_fee_submission['message'];
				$template_id = $settings_sms_online_fee_submission['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message,$template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_offline_fee_submission( $data ) {
		$school_id = $data['school_id'];

		$settings_email_offline_fee_submission = WLSM_M_Setting::get_settings_email_offline_fee_submission( $school_id );
		$email_offline_fee_submission_enable   = $settings_email_offline_fee_submission['enable'];

		$settings_sms_offline_fee_submission = WLSM_M_Setting::get_settings_sms_offline_fee_submission( $school_id );
		$sms_offline_fee_submission_enable   = $settings_sms_offline_fee_submission['enable'];

		if ( $email_offline_fee_submission_enable || $sms_offline_fee_submission_enable ) {
			global $wpdb;
			$payment = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.email, p.receipt_number, p.amount, p.payment_method, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $data['session_id'], $data['payment_id'] )
			);

			if ( ! $payment ) {
				return false;
			}

			$email_to = $payment->email ? $payment->email : $payment->login_email;
			$sms_to   = $payment->phone ? $payment->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'offline_fee_submission';

			$name = stripcslashes( $payment->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'     => $payment->invoice_title ? $payment->invoice_title : $payment->invoice_label,
				'[RECEIPT_NUMBER]'    => $payment->receipt_number,
				'[AMOUNT]'            => WLSM_Config::sanitize_money( $payment->amount ),
				'[PAYMENT_METHOD]'    => WLSM_M_Invoice::get_payment_method_text( $payment->payment_method ),
				'[DATE]'              => WLSM_Config::get_date_text( $payment->created_at ),
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $payment->class_label ),
				'[SECTION]'           => stripcslashes( $payment->section_label ),
				'[ROLL_NUMBER]'       => $payment->roll_number,
				'[ENROLLMENT_NUMBER]' => $payment->enrollment_number,
				'[ADMISSION_NUMBER]'  => $payment->admission_number,
				'[SCHOOL_NAME]'       => stripcslashes( $payment->school_name ),
				'[SESSION]'          => stripcslashes( $payment->session_label ),
			);

			if ( $email_offline_fee_submission_enable && $email_to ) {
				// Offline Fee Submission Email template.
				$subject = $settings_email_offline_fee_submission['subject'];
				$body    = $settings_email_offline_fee_submission['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_offline_fee_submission_enable && $sms_to ) {
				// Offline Fee Submission SMS template.
				$message = $settings_sms_offline_fee_submission['message'];
				$template_id = $settings_sms_offline_fee_submission['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function compose_payment_receipt_email( $school_id, $payment_id ) {
		$result = array(
			'success'           => false,
			'error'             => '',
			'subject'           => '',
			'body'              => '',
			'placeholders'      => array(),
			'inline_images'     => array(),
			'email_to'          => '',
			'student_name'      => '',
			'student_record_id' => 0,
			'payment_id'        => absint( $payment_id ),
		);

		$settings_email_payment_receipt = WLSM_M_Setting::get_settings_email_payment_receipt( $school_id );
		$subject                        = $settings_email_payment_receipt['subject'];
		$body                           = $settings_email_payment_receipt['body'];

		if ( empty( $subject ) || empty( $body ) ) {
			$result['error'] = esc_html__( 'Payment receipt email template subject or body is empty.', 'school-management' );
			return $result;
		}

		global $wpdb;
		$payment = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT sr.ID as student_record_id, sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.email, p.receipt_number, p.amount as payment_amount, p.payment_method, p.transaction_id, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, i.invoice_number, i.fee_list, i.invoice_amount_total, i.amount as invoice_amount, i.discount, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
				LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
				WHERE p.school_id = %d AND p.ID = %d',
				absint( $school_id ),
				absint( $payment_id )
			)
		);

		if ( ! $payment ) {
			$result['error'] = esc_html__( 'Payment not found.', 'school-management' );
			return $result;
		}

		$email_to = $payment->email ? $payment->email : $payment->login_email;
		if ( ! $email_to ) {
			$result['error'] = esc_html__( 'Student has no email address.', 'school-management' );
			return $result;
		}

		$logo_data       = WLSM_Helper::get_school_logo_for_email( $school_id );
		$school_logo_url = $logo_data['src'];

		$invoice_total_paid = 0;
		if ( $payment->invoice_id ) {
			$invoice_total_paid = WLSM_M_Staff_Accountant::get_invoice_payments_total( $payment->invoice_id );
		}

		$invoice_amount_total = $payment->invoice_amount_total ? floatval( $payment->invoice_amount_total ) : 0;
		$invoice_amount       = $payment->invoice_amount ? floatval( $payment->invoice_amount ) : 0;

		$tuition_fee              = 0;
		$tuition_discount_amount  = 0;
		$tuition_discount_percent   = 0;
		$other_fees_total         = 0;
		$fee_items_html           = '';
		$fee_items_array          = array();

		if ( $payment->invoice_id ) {
			$discounts = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM ' . WLSM_DISCOUNTS . ' WHERE invoice_id = %d',
					$payment->invoice_id
				)
			);

			$discount_lookup = array();
			if ( $discounts ) {
				foreach ( $discounts as $discount ) {
					$discount_label = isset( $discount->fee_label ) ? $discount->fee_label : '';
					if ( $discount_label ) {
						$discount_lookup[ $discount_label ] = array(
							'percent' => isset( $discount->discount_percent ) ? floatval( $discount->discount_percent ) : 0,
							'amount'  => isset( $discount->amount ) ? floatval( $discount->amount ) : 0,
						);
					}
				}
			}

			if ( $payment->fee_list ) {
				$fee_list = @unserialize( $payment->fee_list );
				if ( false === $fee_list && is_string( $payment->fee_list ) ) {
					$fee_list = json_decode( $payment->fee_list, true );
				}

				if ( is_array( $fee_list ) && ! empty( $fee_list ) ) {
					foreach ( $fee_list as $fee ) {
						$fee_label              = isset( $fee['label'] ) ? $fee['label'] : '';
						$fee_amount             = isset( $fee['amount'] ) ? floatval( $fee['amount'] ) : 0;
						$fee_discounted_amount  = isset( $fee['discounted_amount'] ) ? floatval( $fee['discounted_amount'] ) : $fee_amount;
						$fee_discount_applied   = isset( $fee['discount_applied'] ) ? floatval( $fee['discount_applied'] ) : 0;
						$fee_concession_applied = isset( $fee['concession_applied'] ) ? floatval( $fee['concession_applied'] ) : 0;
						$fee_discount_amount    = $fee_discount_applied;
						$fee_discount_percent   = 0;
						$fee_net_amount         = $fee_discounted_amount;

						if ( 0 == $fee_discount_amount ) {
							foreach ( $discount_lookup as $discount_label => $discount_data ) {
								if ( stripos( $fee_label, $discount_label ) !== false || stripos( $discount_label, $fee_label ) !== false ) {
									if ( $discount_data['percent'] > 0 ) {
										$fee_discount_amount  = ( $fee_amount * $discount_data['percent'] ) / 100;
										$fee_discount_percent = $discount_data['percent'];
									} elseif ( $discount_data['amount'] > 0 ) {
										$fee_discount_amount = $discount_data['amount'];
									}
									$fee_net_amount = $fee_amount - $fee_discount_amount;
									break;
								}
							}
						} elseif ( $fee_amount > 0 && $fee_discount_amount > 0 ) {
							$fee_discount_percent = ( $fee_discount_amount / $fee_amount ) * 100;
						}

						$fee_items_array[] = array(
							'label'             => $fee_label,
							'amount'            => $fee_amount,
							'discounted_amount' => $fee_discounted_amount,
							'discount_percent'  => $fee_discount_percent,
							'discount_amount'   => $fee_discount_amount,
							'concession_amount' => $fee_concession_applied,
							'net_amount'        => $fee_net_amount,
						);

						if ( stripos( $fee_label, 'tuition' ) !== false ) {
							$tuition_fee += $fee_amount;
							if ( $fee_discount_percent > 0 ) {
								$tuition_discount_percent = $fee_discount_percent;
							}
							$tuition_discount_amount += $fee_discount_amount;
						} else {
							$other_fees_total += $fee_net_amount;
						}
					}
				}
			}

			if ( ! empty( $fee_items_array ) ) {
				$fee_items_html .= '<table style="width:100%; border-collapse:collapse; margin:15px 0; background-color:#ffffff;">';
				$fee_items_html .= '<thead><tr style="background-color:#f3f4f6;">';
				$fee_items_html .= '<th style="padding:12px; text-align:left; border-bottom:2px solid #d1d5db; font-weight:bold; color:#111827;">Item</th>';
				$fee_items_html .= '<th style="padding:12px; text-align:right; border-bottom:2px solid #d1d5db; font-weight:bold; color:#111827;">Amount</th>';
				$fee_items_html .= '</tr></thead><tbody>';

				foreach ( $fee_items_array as $fee_item ) {
					$fee_label_display      = esc_html( stripcslashes( $fee_item['label'] ) );
					$fee_amount_display     = WLSM_Config::sanitize_money( $fee_item['amount'] );
					$fee_net_amount_display = WLSM_Config::sanitize_money( $fee_item['net_amount'] );

					$fee_items_html .= '<tr><td style="padding:10px; border-bottom:1px solid #e5e7eb; color:#111827;">' . $fee_label_display . '</td>';
					$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#111827;">₦' . $fee_amount_display . '</td></tr>';

					if ( $fee_item['discount_amount'] > 0 ) {
						$discount_display = '';
						if ( $fee_item['discount_percent'] > 0 ) {
							$discount_display = ' (' . number_format( $fee_item['discount_percent'], 2 ) . '%)';
						}
						$fee_items_html .= '<tr><td style="padding:8px 10px 8px 30px; border-bottom:1px solid #e5e7eb; color:#059669; font-size:14px;">&nbsp;&nbsp;&nbsp;Discount' . $discount_display . '</td>';
						$fee_items_html .= '<td style="padding:8px 10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#059669; font-size:14px;">-₦' . WLSM_Config::sanitize_money( $fee_item['discount_amount'] ) . '</td></tr>';
					}

					if ( $fee_item['concession_amount'] > 0 ) {
						$fee_items_html .= '<tr><td style="padding:8px 10px 8px 30px; border-bottom:1px solid #e5e7eb; color:#2563eb; font-size:14px;">&nbsp;&nbsp;&nbsp;Concession</td>';
						$fee_items_html .= '<td style="padding:8px 10px; border-bottom:1px solid #e5e7eb; text-align:right; color:#2563eb; font-size:14px;">-₦' . WLSM_Config::sanitize_money( $fee_item['concession_amount'] ) . '</td></tr>';
					}

					if ( $fee_item['net_amount'] != $fee_item['amount'] ) {
						$fee_items_html .= '<tr><td style="padding:10px; border-bottom:1px solid #e5e7eb; font-weight:bold; color:#111827;">' . $fee_label_display . ' (After Discount/Concession)</td>';
						$fee_items_html .= '<td style="padding:10px; border-bottom:1px solid #e5e7eb; text-align:right; font-weight:bold; color:#111827;">₦' . $fee_net_amount_display . '</td></tr>';
					}
				}

				$fee_items_html .= '</tbody></table>';
			} else {
				$fee_items_html = '<table style="width:100%; border-collapse:collapse; margin:15px 0;"><tr><td style="padding:10px; border-bottom:1px solid #e5e7eb; color:#6b7280;" colspan="2">No fee breakdown available</td></tr></table>';
			}
		}

		$net_tuition = $tuition_fee - $tuition_discount_amount;
		if ( ! empty( $fee_items_array ) ) {
			$total_payable = 0;
			foreach ( $fee_items_array as $fee_item ) {
				$total_payable += $fee_item['net_amount'];
			}
		} else {
			$total_payable = $invoice_amount > 0 ? $invoice_amount : ( $net_tuition + $other_fees_total );
		}

		$amount_paid     = floatval( $payment->payment_amount );
		$balance         = $total_payable - $invoice_total_paid;
		$balance_display = ( floatval( $balance ) <= 0 )
			? esc_html__( 'Cleared/Paid', 'school-management' )
			: WLSM_Config::sanitize_money( $balance );

		$name = stripcslashes( $payment->student_name );

		$placeholders = array(
			'[INVOICE_TITLE]'       => $payment->invoice_title ? $payment->invoice_title : $payment->invoice_label,
			'[INVOICE_NUMBER]'      => $payment->invoice_number ? $payment->invoice_number : '',
			'[RECEIPT_NUMBER]'      => $payment->receipt_number,
			'[AMOUNT_PAID]'         => WLSM_Config::sanitize_money( $amount_paid ),
			'[AMOUNT]'              => WLSM_Config::sanitize_money( $amount_paid ),
			'[PAYMENT_METHOD]'      => WLSM_M_Invoice::get_payment_method_text( $payment->payment_method ),
			'[TRANSACTION_ID]'      => $payment->transaction_id ? $payment->transaction_id : '',
			'[DATE]'                => WLSM_Config::get_date_text( $payment->created_at ),
			'[STUDENT_NAME]'        => $name,
			'[CLASS]'               => stripcslashes( $payment->class_label ),
			'[SECTION]'             => stripcslashes( $payment->section_label ),
			'[ROLL_NUMBER]'         => $payment->roll_number,
			'[ENROLLMENT_NUMBER]'   => $payment->enrollment_number,
			'[ADMISSION_NUMBER]'    => $payment->admission_number,
			'[SCHOOL_NAME]'         => stripcslashes( $payment->school_name ),
			'[SESSION]'             => stripcslashes( $payment->session_label ),
			'[SCHOOL_LOGO_URL]'     => $school_logo_url,
			'[TUITION_FEE]'         => WLSM_Config::sanitize_money( $tuition_fee ),
			'[DISCOUNT_PERCENT]'    => $tuition_discount_percent > 0 ? WLSM_Config::sanitize_money( $tuition_discount_percent ) : '0',
			'[DISCOUNT_AMOUNT]'     => WLSM_Config::sanitize_money( $tuition_discount_amount ),
			'[NET_TUITION]'         => WLSM_Config::sanitize_money( $net_tuition ),
			'[OTHER_FEES_TOTAL]'    => WLSM_Config::sanitize_money( $other_fees_total ),
			'[TOTAL_PAYABLE]'       => WLSM_Config::sanitize_money( $total_payable ),
			'[BALANCE]'             => $balance_display,
			'[FEE_ITEMS_BREAKDOWN]' => $fee_items_html,
		);

		$result['success']           = true;
		$result['subject']           = $subject;
		$result['body']              = $body;
		$result['placeholders']      = $placeholders;
		$result['inline_images']     = isset( $logo_data['inline'] ) ? $logo_data['inline'] : array();
		$result['email_to']          = $email_to;
		$result['student_name']      = $name;
		$result['student_record_id'] = (int) $payment->student_record_id;

		return $result;
	}

	public static function notify_for_payment_receipt( $data ) {
		self::set_last_payment_receipt_error( '' );
		$school_id = $data['school_id'];

		$settings_email_payment_receipt = WLSM_M_Setting::get_settings_email_payment_receipt( $school_id );
		$email_payment_receipt_enable   = $settings_email_payment_receipt['enable'];

		if ( ! $email_payment_receipt_enable ) {
			self::set_last_payment_receipt_error( esc_html__( 'Payment receipt email is disabled in settings.', 'school-management' ) );
			return false;
		}

		$composed = self::compose_payment_receipt_email( $school_id, $data['payment_id'] );

		if ( empty( $composed['success'] ) ) {
			self::set_last_payment_receipt_error( $composed['error'] );
			if ( esc_html__( 'Student has no email address.', 'school-management' ) === $composed['error'] ) {
				self::log_email_audit_trail(
					array(
						'school_id'         => $school_id,
						'payment_id'        => $data['payment_id'],
						'student_record_id' => null,
						'email_type'        => 'payment_receipt',
						'recipient_email'   => 'No email address',
						'subject'           => 'No recipient',
						'status'            => 'failed',
						'error_message'     => 'Student has no email address',
					)
				);
			} elseif ( esc_html__( 'Payment receipt email template subject or body is empty.', 'school-management' ) === $composed['error'] ) {
				self::log_email_audit_trail(
					array(
						'school_id'         => $school_id,
						'payment_id'        => $data['payment_id'],
						'student_record_id' => null,
						'email_type'        => 'payment_receipt',
						'recipient_email'   => isset( $composed['email_to'] ) ? $composed['email_to'] : '',
						'subject'           => isset( $composed['subject'] ) ? $composed['subject'] : 'No subject set',
						'status'            => 'failed',
						'error_message'     => 'Email template subject or body is empty',
					)
				);
			}
			return false;
		}

		$sent       = WLSM_Email::send_email(
			$school_id,
			$composed['email_to'],
			$composed['subject'],
			$composed['body'],
			$composed['student_name'],
			'payment_receipt',
			$composed['placeholders'],
			null,
			$composed['inline_images']
		);
		$smtp_error = WLSM_Email::get_last_error();

		self::log_email_audit_trail(
			array(
				'school_id'         => $school_id,
				'payment_id'        => $data['payment_id'],
				'student_record_id' => $composed['student_record_id'],
				'email_type'        => 'payment_receipt',
				'recipient_email'   => $composed['email_to'],
				'subject'           => $composed['subject'],
				'status'            => $sent ? 'sent' : 'failed',
				'error_message'     => $sent ? null : ( $smtp_error ? $smtp_error : 'Email sending failed' ),
			)
		);

		if ( ! $sent ) {
			self::set_last_payment_receipt_error( $smtp_error ? $smtp_error : esc_html__( 'Email sending failed. Please verify email/SMTP settings.', 'school-management' ) );
		}

		return $sent;
	}

	public static function log_email_audit_trail( $data ) {
		global $wpdb;
		
		$audit_data = array(
			'school_id' => isset( $data['school_id'] ) ? $data['school_id'] : null,
			'payment_id' => isset( $data['payment_id'] ) ? $data['payment_id'] : null,
			'student_record_id' => isset( $data['student_record_id'] ) ? $data['student_record_id'] : null,
			'email_type' => isset( $data['email_type'] ) ? $data['email_type'] : '',
			'recipient_email' => isset( $data['recipient_email'] ) ? $data['recipient_email'] : '',
			'subject' => isset( $data['subject'] ) ? $data['subject'] : '',
			'status' => isset( $data['status'] ) ? $data['status'] : 'sent',
			'error_message' => isset( $data['error_message'] ) ? $data['error_message'] : null,
			'sent_at' => current_time( 'mysql' ),
		);

		$sent_by = isset( $data['sent_by'] ) ? $data['sent_by'] : get_current_user_id();
		if ( $sent_by ) {
			$audit_data['sent_by'] = $sent_by;
		}
		
		$wpdb->insert( WLSM_EMAIL_AUDIT_TRAIL, $audit_data );
		
		return $wpdb->insert_id;
	}

	public static function notify_for_student_admission_to_parent( $data ) {
		$school_id = $data['school_id'];

		$settings_sms_student_admission_to_parent = WLSM_M_Setting::get_settings_sms_student_admission_to_parent( $school_id );
		$sms_student_admission_to_parent_enable   = $settings_sms_student_admission_to_parent['enable'];

		if ( $sms_student_admission_to_parent_enable ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.email, sr.phone, sr.father_phone, sr.mother_phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, ss.label as session_label, sr.roll_number, u.user_email as login_email, u.user_login as username, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$sms_to = $student->father_phone ? $student->father_phone : ( $student->mother_phone ? $student->mother_phone : '' );

			if ( ! $sms_to ) {
				return false;
			}

			$for = 'student_admission_to_parent';

			$name = stripcslashes( $student->student_name );

			// Handle password: use provided password, or show message if empty
			$password_value = $data['password'];
			if ( empty( $password_value ) && ! empty( $student->username ) ) {
				// Fallback: if password is still empty (shouldn't happen with new enrollment logic)
				$password_value = esc_html__( 'Use your existing password', 'school-management' );
			}

			$placeholders = array(
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[LOGIN_USERNAME]'    => $student->username,
				'[LOGIN_EMAIL]'       => $student->login_email,
				'[LOGIN_PASSWORD]'    => $password_value,
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
				'[SESSION]'           => stripcslashes( $student->session_label ),
			);

			if ( $sms_student_admission_to_parent_enable && $sms_to ) {
				// Student Admission To Parent SMS template.
				$message = $settings_sms_student_admission_to_parent['message'];
				$template_id = $settings_sms_student_admission_to_parent['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_invoice_generated_to_parent( $data ) {
		// Automatic per-invoice parent SMS is disabled — use manual outstanding fee reminders.
		return false;

		$school_id = $data['school_id'];
		$invoice_id = $data['invoice_id'];

		// Prevent duplicate parent notifications - check if notification was already sent for this invoice
		$parent_notification_sent_key = 'wlsm_invoice_parent_notification_sent_' . $invoice_id;
		if ( get_transient($parent_notification_sent_key) ) {
			error_log("WLSM: Duplicate parent notification prevented for invoice ID {$invoice_id} - notification already sent");
			return false;
		}

		$settings_sms_invoice_generated_to_parent = WLSM_M_Setting::get_settings_sms_invoice_generated_to_parent( $school_id );
		$sms_invoice_generated_to_parent_enable   = $settings_sms_invoice_generated_to_parent['enable'];

		if ( $sms_invoice_generated_to_parent_enable ) {
			global $wpdb;
			$invoice = $wpdb->get_row(
				$wpdb->prepare( 'SELECT i.ID, i.label as invoice_title, i.invoice_number, i.date_issued, i.due_date, (i.amount ) as payable, sr.name as student_name, sr.phone, sr.father_phone, sr.mother_phone, sr.email, sr.admission_number, sr.enrollment_number, sr.roll_number, c.label as class_label, se.label as section_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND i.ID = %d AND sr.is_active = 1', $school_id, $data['session_id'], $data['invoice_id'] )
			);

			if ( ! $invoice ) {
				return false;
			}

			$sms_to = $invoice->father_phone ? $invoice->father_phone : ( $invoice->mother_phone ? $invoice->mother_phone : '' );

			if ( ! $sms_to ) {
				return false;
			}

			$for = 'invoice_generated_to_parent';

			$name = stripcslashes( $invoice->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'       => $invoice->invoice_title,
				'[INVOICE_NUMBER]'      => $invoice->invoice_number,
				'[INVOICE_PAYABLE]'     => WLSM_Config::sanitize_money( $invoice->payable ),
				'[INVOICE_DATE_ISSUED]' => WLSM_Config::get_date_text( $invoice->date_issued ),
				'[INVOICE_DUE_DATE]'    => WLSM_Config::get_date_text( $invoice->due_date ),
				'[STUDENT_NAME]'        => $name,
				'[CLASS]'               => stripcslashes( $invoice->class_label ),
				'[SECTION]'             => stripcslashes( $invoice->section_label ),
				'[ROLL_NUMBER]'         => $invoice->roll_number,
				'[ENROLLMENT_NUMBER]'   => $invoice->enrollment_number,
				'[ADMISSION_NUMBER]'    => $invoice->admission_number,
				'[SCHOOL_NAME]'         => stripcslashes( $invoice->school_name ),
			);

			if ( $sms_invoice_generated_to_parent_enable && $sms_to ) {
				// Invoice Generated SMS template.
				$message = $settings_sms_invoice_generated_to_parent['message'];
				$template_id = $settings_sms_invoice_generated_to_parent['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
				
				// Mark parent notification as sent to prevent duplicates (expires in 24 hours)
				set_transient($parent_notification_sent_key, true, 86400);
				error_log("WLSM: Invoice parent notification sent for invoice ID {$invoice_id} to {$sms_to}");
			}
		}
	}

	public static function notify_for_online_fee_submission_to_parent( $data ) {
		$school_id = $data['school_id'];

		$settings_sms_online_fee_submission_to_parent = WLSM_M_Setting::get_settings_sms_online_fee_submission_to_parent( $school_id );
		$sms_online_fee_submission_to_parent_enable   = $settings_sms_online_fee_submission_to_parent['enable'];

		if ( $sms_online_fee_submission_to_parent_enable ) {
			global $wpdb;
			$payment = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.father_phone, sr.mother_phone, sr.email, p.receipt_number, p.amount, p.payment_method, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $data['session_id'], $data['payment_id'] )
			);

			if ( ! $payment ) {
				return false;
			}

			$sms_to = $payment->father_phone ? $payment->father_phone : ( $payment->mother_phone ? $payment->mother_phone : '' );

			if ( ! $sms_to ) {
				return false;
			}

			$for = 'online_fee_submission_to_parent';

			$name = stripcslashes( $payment->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'     => $payment->invoice_title ? $payment->invoice_title : $payment->invoice_label,
				'[RECEIPT_NUMBER]'    => $payment->receipt_number,
				'[AMOUNT]'            => WLSM_Config::sanitize_money( $payment->amount ),
				'[PAYMENT_METHOD]'    => WLSM_M_Invoice::get_payment_method_text( $payment->payment_method ),
				'[DATE]'              => WLSM_Config::get_date_text( $payment->created_at ),
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $payment->class_label ),
				'[SECTION]'           => stripcslashes( $payment->section_label ),
				'[ROLL_NUMBER]'       => $payment->roll_number,
				'[ENROLLMENT_NUMBER]' => $payment->enrollment_number,
				'[ADMISSION_NUMBER]'  => $payment->admission_number,
				'[SCHOOL_NAME]'       => stripcslashes( $payment->school_name ),
				'[SESSION]'           => stripcslashes( $payment->session_label ),
			);

			if ( $sms_online_fee_submission_to_parent_enable && $sms_to ) {
				// Online Fee Submission To Parent SMS template.
				$message = $settings_sms_online_fee_submission_to_parent['message'];
				$template_id = $settings_sms_online_fee_submission_to_parent['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_offline_fee_submission_to_parent( $data ) {
		$school_id = $data['school_id'];

		$settings_sms_offline_fee_submission_to_parent = WLSM_M_Setting::get_settings_sms_offline_fee_submission_to_parent( $school_id );
		$sms_offline_fee_submission_to_parent_enable   = $settings_sms_offline_fee_submission_to_parent['enable'];

		if ( $sms_offline_fee_submission_to_parent_enable ) {
			global $wpdb;
			$payment = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.admission_number, sr.enrollment_number, sr.roll_number, sr.phone, sr.father_phone, sr.mother_phone, sr.email, p.receipt_number, p.amount, p.payment_method, p.created_at, p.invoice_label, p.invoice_id, i.label as invoice_title, c.label as class_label, se.label as section_label, ss.label as session_label, u.user_email as login_email, s.label as school_name FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = p.school_id
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					LEFT OUTER JOIN ' . WLSM_INVOICES . ' as i ON i.ID = p.invoice_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE p.school_id = %d AND ss.ID = %d AND p.ID = %d', $school_id, $data['session_id'], $data['payment_id'] )
			);

			if ( ! $payment ) {
				return false;
			}

			$sms_to = $payment->father_phone ? $payment->father_phone : ( $payment->mother_phone ? $payment->mother_phone : '' );

			if ( ! $sms_to ) {
				return false;
			}

			$for = 'offline_fee_submission_to_parent';

			$name = stripcslashes( $payment->student_name );

			$placeholders = array(
				'[INVOICE_TITLE]'     => $payment->invoice_title ? $payment->invoice_title : $payment->invoice_label,
				'[RECEIPT_NUMBER]'    => $payment->receipt_number,
				'[AMOUNT]'            => WLSM_Config::sanitize_money( $payment->amount ),
				'[PAYMENT_METHOD]'    => WLSM_M_Invoice::get_payment_method_text( $payment->payment_method ),
				'[DATE]'              => WLSM_Config::get_date_text( $payment->created_at ),
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $payment->class_label ),
				'[SECTION]'           => stripcslashes( $payment->section_label ),
				'[ROLL_NUMBER]'       => $payment->roll_number,
				'[ENROLLMENT_NUMBER]' => $payment->enrollment_number,
				'[ADMISSION_NUMBER]'  => $payment->admission_number,
				'[SCHOOL_NAME]'       => stripcslashes( $payment->school_name ),
				'[SESSION]'           => stripcslashes( $payment->session_label ),
				'[SESSION]'          => stripcslashes( $payment->session_label ),
			);

			if ( $sms_offline_fee_submission_to_parent_enable && $sms_to ) {
				// Offline Fee Submission To Parent SMS template.
				$message = $settings_sms_offline_fee_submission_to_parent['message'];
				$template_id = $settings_sms_offline_fee_submission_to_parent['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_absent_student( $data ) {
		$school_id       = $data['school_id'];
		$attendance_date = $data['attendance_date'];

		$settings_sms_absent_student = WLSM_M_Setting::get_settings_sms_absent_student( $school_id );
		$sms_absent_student_enable   = $settings_sms_absent_student['enable'];

		$settings_email_student_absent_to_student = WLSM_M_Setting::get_settings_email_student_absent_to_student( $school_id );
		$email_student_absent_to_student_enable   = $settings_email_student_absent_to_student['enable'];

		if (  $email_student_absent_to_student_enable || $sms_absent_student_enable) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name,  sr.phone, sr.father_phone, sr.mother_phone, sr.email, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, sr.roll_number, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$sms_to = $student->father_phone ? $student->father_phone : ( $student->phone ? $student->phone : '' );

			$email_to = $student->email ? $student->email : $student->login_email;

			$for = 'absent_student';

			$name = stripcslashes( $student->student_name );

			$placeholders = array(
				'[ATTENDANCE_DATE]'   => $attendance_date,
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
			);
			error_log( print_r( $sms_to, true  ) );
			if ( $sms_absent_student_enable && $sms_to ) {
				// Absent Student SMS template.
				$message = $settings_sms_absent_student['message'];
				$template_id = $settings_sms_absent_student['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}

			if ( $email_student_absent_to_student_enable && $email_to ) {
				// Student Absent to Student Email template.
				$subject = $settings_email_student_absent_to_student['subject'];
				$body    = $settings_email_student_absent_to_student['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );

			}

		}
	}

	public static function notify_for_invoice_due_date() {
		// Automatic due date reminders are disabled — use notify_for_invoice_due_date_manual().
		return false;
	}

	/**
	 * Manually send a due date reminder for a single invoice.
	 * Skips fully paid invoices and uses the outstanding balance in placeholders.
	 *
	 * @param array $data Keys: school_id, session_id, invoice_id.
	 * @return array Result with sent, skipped, email_sent, sms_sent, message.
	 */
	public static function notify_for_invoice_due_date_manual( $data ) {
		$school_id  = absint( $data['school_id'] );
		$session_id = absint( $data['session_id'] );
		$invoice_id = absint( $data['invoice_id'] );

		$result = array(
			'sent'        => false,
			'skipped'     => false,
			'skip_reason' => '',
			'email_sent'  => false,
			'sms_sent'    => false,
			'message'     => '',
		);

		$settings_email_invoice_due_date = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
		$email_invoice_due_date_enable   = $settings_email_invoice_due_date['enable'];

		$settings_sms_invoice_due_date = WLSM_M_Setting::get_settings_sms_student_invoice_due_date_student( $school_id );
		$sms_invoice_due_date_enable   = $settings_sms_invoice_due_date['enable'];

		if ( ! $email_invoice_due_date_enable && ! $sms_invoice_due_date_enable ) {
			$result['message'] = esc_html__( 'Due date email/SMS templates are disabled in Settings.', 'school-management' );
			return $result;
		}

		$invoice = WLSM_M_Staff_Accountant::fetch_invoice( $school_id, $session_id, $invoice_id );

		if ( ! $invoice ) {
			$result['message'] = esc_html__( 'Invoice not found.', 'school-management' );
			return $result;
		}

		if ( WLSM_M_Invoice::get_paid_key() === $invoice->status ) {
			$result['skipped']     = true;
			$result['skip_reason'] = 'paid';
			$result['message']     = esc_html__( 'Invoice is already fully paid.', 'school-management' );
			return $result;
		}

		$due_amount = max( 0, floatval( $invoice->payable ) - floatval( $invoice->paid ) );
		if ( $due_amount <= 0 ) {
			$result['skipped']     = true;
			$result['skip_reason'] = 'paid';
			$result['message']     = esc_html__( 'Invoice has no outstanding balance.', 'school-management' );
			return $result;
		}

		global $wpdb;
		$student_contact = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT u.user_email as login_email, ss.label as session_label, s.label as school_name
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
				LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
				WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d',
				$school_id,
				$session_id,
				$invoice->student_id
			)
		);

		$email_to = $invoice->email ? $invoice->email : ( $student_contact ? $student_contact->login_email : '' );
		$sms_to   = $invoice->phone ? $invoice->phone : '';

		if ( ! ( $email_to || $sms_to ) ) {
			$result['message'] = esc_html__( 'No parent email or phone number on file for this student.', 'school-management' );
			return $result;
		}

		$for  = 'invoice_due_date';
		$name = stripcslashes( $invoice->student_name );

		$placeholders = array(
			'[INVOICE_TITLE]'       => $invoice->invoice_title,
			'[INVOICE_NUMBER]'      => $invoice->invoice_number,
			'[INVOICE_PAYABLE]'     => WLSM_Config::sanitize_money( $due_amount ),
			'[BALANCE]'             => WLSM_Config::sanitize_money( $due_amount ),
			'[INVOICE_DATE_ISSUED]' => WLSM_Config::get_date_text( $invoice->date_issued ),
			'[INVOICE_DUE_DATE]'    => WLSM_Config::get_date_text( $invoice->due_date ),
			'[STUDENT_NAME]'        => $name,
			'[CLASS]'               => stripcslashes( $invoice->class_label ),
			'[SECTION]'             => stripcslashes( $invoice->section_label ),
			'[ROLL_NUMBER]'         => $invoice->roll_number,
			'[ENROLLMENT_NUMBER]'   => $invoice->enrollment_number,
			'[ADMISSION_NUMBER]'    => $invoice->admission_number,
			'[SCHOOL_NAME]'         => $student_contact ? stripcslashes( $student_contact->school_name ) : '',
			'[SESSION]'             => $student_contact ? stripcslashes( $student_contact->session_label ) : '',
		);

		if ( $email_invoice_due_date_enable && $email_to ) {
			$subject = $settings_email_invoice_due_date['subject'];
			$body    = $settings_email_invoice_due_date['body'];
			$result['email_sent'] = (bool) WLSM_Email::send_email( $school_id, $email_to, $subject, $body, $name, $for, $placeholders );
		}

		if ( $sms_invoice_due_date_enable && $sms_to ) {
			$message     = $settings_sms_invoice_due_date['message'];
			$template_id = $settings_sms_invoice_due_date['template_id'];
			$result['sms_sent'] = (bool) WLSM_SMS::send_sms( $school_id, $sms_to, $message, $template_id, $for, $placeholders );
		}

		if ( $result['email_sent'] || $result['sms_sent'] ) {
			$result['sent']    = true;
			$result['message'] = esc_html__( 'Due date reminder sent successfully.', 'school-management' );
		} else {
			$result['message'] = esc_html__( 'Failed to send due date reminder. Check template settings and recipient contact details.', 'school-management' );
		}

		return $result;
	}

	public static function notify_for_custom_message( $data ) {
		$school_id  = $data['school_id'];
		$student_id = $data['student_id'];
		$email      = $data['email'];
		$sms        = $data['sms'];

		if ( $email['send'] || $sms['send'] ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.email, sr.phone, sr.father_phone, sr.mother_phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, sr.roll_number, u.user_email as login_email, u.user_login as username, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$email_to = $student->email ? $student->email : $student->login_email;

			if ( isset( $sms['to_parent'] ) && $sms['to_parent'] ) {
				$sms_to = $student->father_phone ? $student->father_phone : ( $student->mother_phone ? $student->mother_phone : '' );
			} else {
				$sms_to = $student->phone ? $student->phone : '';
			}

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'custom_message';

			$name = stripcslashes( $student->student_name );

			$placeholders = array(
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[LOGIN_USERNAME]'    => $student->username,
				'[LOGIN_EMAIL]'       => $student->login_email,
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
			);

			if ( $email['send'] && $email_to ) {
				// Custom Message Email template.
				$subject = $email['subject'];
				$body    = $email['body'];

				$email_result = WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms['send'] && $sms_to ) {
				// Custom Message SMS template.
				$message     = $sms['message'];
				$template_id = $sms['template_id'];

				$sms_result = WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_homework_message( $data ) {
		$school_id  = $data['school_id'];
		$student_id = $data['student_id'];

		$settings_sms_student_homework = WLSM_M_Setting::get_settings_sms_student_homework( $school_id );
		$sms_student_homework_enable   = $settings_sms_student_homework['enable'];
		$message                       = $settings_sms_student_homework['message'];
		$template_id                   = $settings_sms_student_homework['template_id'];

		$options        = $data['sms'];

		global $wpdb;
		$student = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT sr.phone, sr.father_phone, sr.mother_phone, sr.name as student_name, sr.email, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, sr.roll_number, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
				WHERE cs.school_id = %d AND sr.ID = %d',
				$school_id,
				$student_id
			)
		);

		if ( ! $student ) {
			return false;
		}

		$for = 'student_registration_to_student';

		$placeholders = array(
			'[STUDENT_NAME]'      => $student->student_name,
			'[CLASS]'             => stripcslashes( $student->class_label ),
			'[SECTION]'           => stripcslashes( $student->section_label ),
			'[ROLL_NUMBER]'       => $student->roll_number,
			'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
			'[ADMISSION_NUMBER]'  => $student->admission_number,
			'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
		);

		if ( $sms_student_homework_enable ) {
			$sms_to_parent = $student->father_phone ? $student->father_phone : ( $student->mother_phone ? $student->mother_phone : '' );
			$sms_to = $student->phone ? $student->phone :  '' ;

			if (( $options['to_student'] )) {
				if ( $sms_to ) {
					WLSM_SMS::send_sms( $school_id, $sms_to, $message, $template_id, $for );
				}
			}


			if (isset( $options['to_parent'] )) {
				if ( $sms_to_parent ) {
					WLSM_SMS::send_sms( $school_id, $sms_to_parent, $message, $template_id, $for );
				}
			}

		}
	}

	public static function notify_for_inquiry_received_to_inquisitor( $data ) {
		$school_id = $data['school_id'];

		$settings_email_inquiry_received_to_inquisitor = WLSM_M_Setting::get_settings_email_inquiry_received_to_inquisitor( $school_id );
		$email_inquiry_received_to_inquisitor_enable   = $settings_email_inquiry_received_to_inquisitor['enable'];

		$settings_sms_inquiry_received_to_inquisitor = WLSM_M_Setting::get_settings_sms_inquiry_received_to_inquisitor( $school_id );
		$sms_inquiry_received_to_inquisitor_enable   = $settings_sms_inquiry_received_to_inquisitor['enable'];

		if ( $email_inquiry_received_to_inquisitor_enable || $sms_inquiry_received_to_inquisitor_enable ) {
			global $wpdb;
			$inquiry = $wpdb->get_row(
				$wpdb->prepare( 'SELECT iq.ID, iq.name, iq.phone, iq.email, c.label as class_label FROM ' . WLSM_INQUIRIES . ' as iq
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = iq.school_id
					LEFT OUTER JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = iq.class_school_id
					LEFT OUTER JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					WHERE iq.school_id = %d AND iq.ID = %d', $school_id, $data['inquiry_id'] )
			);

			if ( ! $inquiry ) {
				return false;
			}

			$email_to = $inquiry->email ? $inquiry->email : '';
			$sms_to   = $inquiry->phone ? $inquiry->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'inquiry_received_to_inquisitor';

			$name = stripcslashes( $inquiry->name );

			$placeholders = array(
				'[NAME]'  => $name,
				'[PHONE]' => $inquiry->phone,
				'[EMAIL]' => $inquiry->email,
				'[CLASS]' => stripcslashes( $inquiry->class_label ),
			);

			if ( $email_inquiry_received_to_inquisitor_enable && $email_to ) {
				// Inquiry Received to Inquisitor Email template.
				$subject = $settings_email_inquiry_received_to_inquisitor['subject'];
				$body    = $settings_email_inquiry_received_to_inquisitor['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_inquiry_received_to_inquisitor_enable && $sms_to ) {
				// Inquiry Received to Inquisitor SMS template.
				$message = $settings_sms_inquiry_received_to_inquisitor['message'];
				$template_id = $settings_sms_inquiry_received_to_inquisitor['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_inquiry_received_to_admin( $data ) {
		$school_id = $data['school_id'];

		$settings_email_inquiry_received_to_admin = WLSM_M_Setting::get_settings_email_inquiry_received_to_admin( $school_id );
		$email_inquiry_received_to_admin_enable   = $settings_email_inquiry_received_to_admin['enable'];

		$settings_sms_inquiry_received_to_admin = WLSM_M_Setting::get_settings_sms_inquiry_received_to_admin( $school_id );
		$sms_inquiry_received_to_admin_enable   = $settings_sms_inquiry_received_to_admin['enable'];

		if ( $email_inquiry_received_to_admin_enable || $sms_inquiry_received_to_admin_enable ) {
			global $wpdb;
			$inquiry = $wpdb->get_row(
				$wpdb->prepare( 'SELECT iq.ID, iq.name, iq.phone, iq.email, c.label as class_label FROM ' . WLSM_INQUIRIES . ' as iq
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = iq.school_id
					LEFT OUTER JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = iq.class_school_id
					LEFT OUTER JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					WHERE iq.school_id = %d AND iq.ID = %d', $school_id, $data['inquiry_id'] )
			);

			if ( ! $inquiry ) {
				return false;
			}

			$settings_inquiry = WLSM_M_Setting::get_settings_inquiry( $school_id );
			$email_to         = $settings_inquiry['admin_email'];
			$sms_to           = $settings_inquiry['admin_phone'];

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'inquiry_received_to_admin';

			$name = stripcslashes( $inquiry->name );

			$placeholders = array(
				'[NAME]'  => $name,
				'[PHONE]' => $inquiry->phone,
				'[EMAIL]' => $inquiry->email,
				'[CLASS]' => stripcslashes( $inquiry->class_label ),
			);

			if ( $email_inquiry_received_to_admin_enable && $email_to ) {
				// Inquiry Received to Admin Email template.
				$subject = $settings_email_inquiry_received_to_admin['subject'];
				$body    = $settings_email_inquiry_received_to_admin['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, '', $for, $placeholders );
			}

			if ( $sms_inquiry_received_to_admin_enable && $sms_to ) {
				// Inquiry Received to Admin SMS template.
				$message = $settings_sms_inquiry_received_to_admin['message'];
				$template_id = $settings_sms_inquiry_received_to_admin['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_student_registration_to_student( $data ) {
		$school_id = $data['school_id'];

		$settings_email_student_registration_to_student = WLSM_M_Setting::get_settings_email_student_registration_to_student( $school_id );
		$email_student_registration_to_student_enable   = $settings_email_student_registration_to_student['enable'];

		$settings_sms_student_registration_to_student = WLSM_M_Setting::get_settings_sms_student_registration_to_student( $school_id );
		$sms_student_registration_to_student_enable   = $settings_sms_student_registration_to_student['enable'];

		if ( $email_student_registration_to_student_enable || $sms_student_registration_to_student_enable ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.email, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, sr.roll_number, u.user_email as login_email, u.user_login as username, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$email_to = $student->email ? $student->email : $student->login_email;
			$sms_to   = $student->phone ? $student->phone : '';

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'student_registration_to_student';

			$name = stripcslashes( $student->student_name );

			$placeholders = array(
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[LOGIN_USERNAME]'    => $student->username,
				'[LOGIN_EMAIL]'       => $student->login_email,
				'[LOGIN_PASSWORD]'    => $data['password'],
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
			);

			if ( $email_student_registration_to_student_enable && $email_to ) {
				// Student Registration to Student Email template.
				$subject = $settings_email_student_registration_to_student['subject'];
				$body    = $settings_email_student_registration_to_student['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_student_registration_to_student_enable && $sms_to ) {
				// Student Registration to Student SMS template.
				$message = $settings_sms_student_registration_to_student['message'];
				$template_id = $settings_sms_student_registration_to_student['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	public static function notify_for_student_registration_to_admin( $data ) {
		$school_id = $data['school_id'];

		$settings_email_student_registration_to_admin = WLSM_M_Setting::get_settings_email_student_registration_to_admin( $school_id );
		$email_student_registration_to_admin_enable   = $settings_email_student_registration_to_admin['enable'];

		$settings_sms_student_registration_to_admin = WLSM_M_Setting::get_settings_sms_student_registration_to_admin( $school_id );
		$sms_student_registration_to_admin_enable   = $settings_sms_student_registration_to_admin['enable'];

		if ( $email_student_registration_to_admin_enable || $sms_student_registration_to_admin_enable ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare( 'SELECT sr.name as student_name, sr.email, sr.phone, sr.admission_number, sr.enrollment_number, c.label as class_label, se.label as section_label, sr.roll_number, u.user_email as login_email, u.user_login as username, s.label as school_name FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
					JOIN ' . WLSM_SCHOOLS . ' as s ON s.ID = cs.school_id
					LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
					WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $data['session_id'], $data['student_id'] )
			);

			if ( ! $student ) {
				return false;
			}

			$settings_registration = WLSM_M_Setting::get_settings_registration( $school_id );
			$email_to              = $settings_registration['admin_email'];
			$sms_to                = $settings_registration['admin_phone'];

			if ( ! ( $email_to || $sms_to ) ) {
				return false;
			}

			$for = 'student_registration_to_admin';

			$name = stripcslashes( $student->student_name );

			$placeholders = array(
				'[STUDENT_NAME]'      => $name,
				'[CLASS]'             => stripcslashes( $student->class_label ),
				'[SECTION]'           => stripcslashes( $student->section_label ),
				'[ROLL_NUMBER]'       => $student->roll_number,
				'[ENROLLMENT_NUMBER]' => $student->enrollment_number,
				'[ADMISSION_NUMBER]'  => $student->admission_number,
				'[LOGIN_USERNAME]'    => $student->username,
				'[LOGIN_EMAIL]'       => $student->login_email,
				'[LOGIN_PASSWORD]'    => $data['password'],
				'[SCHOOL_NAME]'       => stripcslashes( $student->school_name ),
			);

			if ( $email_student_registration_to_admin_enable && $email_to ) {
				// Student Registration to Admin Email template.
				$subject = $settings_email_student_registration_to_admin['subject'];
				$body    = $settings_email_student_registration_to_admin['body'];

				WLSM_Email::send_email( $data['school_id'], $email_to, $subject, $body, $name, $for, $placeholders );
			}

			if ( $sms_student_registration_to_admin_enable && $sms_to ) {
				// Student Registration to Admin SMS template.
				$message = $settings_sms_student_registration_to_admin['message'];
				$template_id = $settings_sms_student_registration_to_admin['template_id'];

				WLSM_SMS::send_sms( $data['school_id'], $sms_to, $message, $template_id, $for, $placeholders );
			}
		}
	}

	/**
	 * Notify on leave status changes (staff or student).
	 *
	 * @param object $leave Leave row.
	 * @param string $new_status New status.
	 * @param string $old_status Old status.
	 * @return void
	 */
	public static function notify_leave_event( $leave, $new_status, $old_status ) {
		if ( ! $leave || $new_status === $old_status ) {
			return;
		}
		global $wpdb;
		$school_id = isset( $leave->school_id ) ? absint( $leave->school_id ) : 0;
		$subject   = sprintf(
			/* translators: %s: leave status */
			esc_html__( 'Leave request %s', 'school-management' ),
			$new_status
		);
		$body = sprintf(
			/* translators: 1: status, 2: start, 3: end */
			esc_html__( 'Your leave request is now %1$s (%2$s – %3$s).', 'school-management' ),
			$new_status,
			$leave->start_date,
			! empty( $leave->end_date ) ? $leave->end_date : $leave->start_date
		);

		$email_to = '';
		$sms_to   = '';
		$name     = '';

		if ( ! empty( $leave->student_record_id ) ) {
			$student = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT sr.name, sr.email, sr.phone, sr.father_phone FROM ' . WLSM_STUDENT_RECORDS . ' as sr WHERE sr.ID = %d',
					$leave->student_record_id
				)
			);
			if ( $student ) {
				$name     = $student->name;
				$email_to = $student->email;
				$sms_to   = $student->phone ? $student->phone : $student->father_phone;
			}
		} elseif ( ! empty( $leave->admin_id ) ) {
			$admin = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT name, email, phone FROM ' . WLSM_ADMINS . ' WHERE ID = %d',
					$leave->admin_id
				)
			);
			if ( $admin ) {
				$name     = $admin->name;
				$email_to = $admin->email;
				$sms_to   = $admin->phone;
			}
		}

		if ( $email_to && $school_id ) {
			WLSM_Email::send_email( $school_id, $email_to, $subject, $body, $name, 'leave_event', array() );
		}
		if ( $sms_to && $school_id ) {
			WLSM_SMS::send_sms( $school_id, $sms_to, $body, '', 'leave_event', array() );
		}
	}

	/**
	 * Generic event notify for tickets, lessons, homework, transport, etc.
	 *
	 * @param int    $school_id School ID.
	 * @param string $email_to Email.
	 * @param string $sms_to Phone.
	 * @param string $subject Subject.
	 * @param string $body Body.
	 * @param string $name Recipient name.
	 * @param string $for Event key.
	 * @return void
	 */
	public static function notify_generic( $school_id, $email_to, $sms_to, $subject, $body, $name = '', $for = 'generic' ) {
		if ( $email_to && $school_id ) {
			WLSM_Email::send_email( $school_id, $email_to, $subject, $body, $name, $for, array() );
		}
		if ( $sms_to && $school_id ) {
			WLSM_SMS::send_sms( $school_id, $sms_to, $body, '', $for, array() );
		}
	}
}
