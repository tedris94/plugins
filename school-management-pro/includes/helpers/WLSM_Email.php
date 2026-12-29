<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';

class WLSM_Email {
	private static $last_error = '';
	private static $inline_images = array();

	public static function get_last_error() {
		return self::$last_error;
	}

	public static function phpmailer_add_inline_images( $phpmailer ) {
		foreach ( self::$inline_images as $cid => $path ) {
			if ( is_string( $path ) && file_exists( $path ) ) {
				$phpmailer->addEmbeddedImage( $path, $cid );
			}
		}
	}

	public static function email_carriers() {
		return array(
			'wp_mail' => esc_html__( 'WP Mail', 'school-management' ),
			'smtp'    => esc_html__( 'SMTP', 'school-management' ),
		);
	}

	public static function send_email( $school_id, $to, $subject, $body, $name = '', $email_for = '', $placeholders = array(), $attachments = null, $inline_images = array() ) {
		self::$last_error = '';
		self::$inline_images = is_array( $inline_images ) ? $inline_images : array();

		if ( ! empty( $email_for ) && count( $placeholders ) ) {
			if ( 'student_admission' === $email_for ) {
				$available_placeholders = array_keys( self::student_admission_placeholders() );
			} elseif ( 'invoice_generated' === $email_for ) {
				$available_placeholders = array_keys( self::invoice_generated_placeholders() );
			} elseif ( 'invoice_due_date' === $email_for ) {
				$available_placeholders = array_keys( self::invoice_generated_placeholders() );
			} elseif ( 'outstanding_fee_reminder' === $email_for ) {
				$available_placeholders = array_keys( self::outstanding_fee_reminder_placeholders() );
			} elseif ( 'online_fee_submission' === $email_for ) {
				$available_placeholders = array_keys( self::online_fee_submission_placeholders() );
			} elseif ( 'offline_fee_submission' === $email_for ) {
				$available_placeholders = array_keys( self::offline_fee_submission_placeholders() );
			} elseif ( 'absent_student' === $email_for ) {
				$available_placeholders = array_keys( self::absent_student_placeholders() );
			} elseif ( 'custom_message' === $email_for ) {
				$available_placeholders = array_keys( self::custom_message_placeholders() );
			} elseif ( 'inquiry_received_to_inquisitor' === $email_for ) {
				$available_placeholders = array_keys( self::inquiry_received_to_inquisitor_placeholders() );
			} elseif ( 'inquiry_received_to_admin' === $email_for ) {
				$available_placeholders = array_keys( self::inquiry_received_to_admin_placeholders() );
			} elseif ( 'student_registration_to_student' === $email_for ) {
				$available_placeholders = array_keys( self::student_registration_to_student_placeholders() );
			} elseif ( 'student_registration_to_admin' === $email_for ) {
				$available_placeholders = array_keys( self::student_registration_to_admin_placeholders() );
			} elseif ( 'payment_receipt' === $email_for ) {
				$available_placeholders = array_keys( self::payment_receipt_placeholders() );
			}

		if ( isset( $available_placeholders ) ) {
			foreach ( $placeholders as $key => $value ) {
				if ( in_array( $key, $available_placeholders ) ) {
					// Convert null to empty string to prevent PHP 8.1+ deprecation warnings
					$replace_value = ( $value !== null ) ? $value : '';
					$subject = str_replace( $key, $replace_value, $subject );
					$body    = str_replace( $key, $replace_value, $body );
				}
			}

			if ( 'payment_receipt' === $email_for ) {
				$cleared_label = esc_html__( 'Cleared/Paid', 'school-management' );
				$body    = str_replace( array( '₦' . $cleared_label, '&#8358;' . $cleared_label, '&amp;#8358;' . $cleared_label ), $cleared_label, $body );
				$subject = str_replace( array( '₦' . $cleared_label, '&#8358;' . $cleared_label, '&amp;#8358;' . $cleared_label ), $cleared_label, $subject );
			}
		}
		}

		$settings_email = WLSM_M_Setting::get_settings_email( $school_id );
		$email_carrier  = $settings_email['carrier'];

		if ( 'wp_mail' === $email_carrier ) {
			$wp_mail    = WLSM_M_Setting::get_settings_wp_mail( $school_id );
			$from_name  = $wp_mail['from_name'];
			$from_email = $wp_mail['from_email'];

			if ( is_array( $to ) ) {
				foreach ( $to as $key => $value ) {
					$to[ $key ]	= $name[ $key ] . ' <' . $value . '>';
				}
			} else {
				if ( ! empty( $name ) ) {
					$to = "$name <$to>";
				}
			}

			$headers = array();
			array_push( $headers, 'Content-Type: text/html; charset=UTF-8' );
			if ( ! empty( $from_name ) ) {
				array_push( $headers, "From: $from_name <$from_email>" );
			}

			if ( ! empty( self::$inline_images ) ) {
				add_action( 'phpmailer_init', array( __CLASS__, 'phpmailer_add_inline_images' ) );
			}

			$status = wp_mail( $to, html_entity_decode( $subject ), $body, $headers, $attachments ? array( $attachments ) : array() );

			if ( ! empty( self::$inline_images ) ) {
				remove_action( 'phpmailer_init', array( __CLASS__, 'phpmailer_add_inline_images' ) );
				self::$inline_images = array();
			}

			return $status;

		} elseif ( 'smtp' === $email_carrier ) {
			$smtp       = WLSM_M_Setting::get_settings_smtp( $school_id );
			$from_name  = $smtp['from_name'];
			$from_email = $smtp['from_email'];
			$host       = $smtp['host'];
			$username   = $smtp['username'];
			$password   = $smtp['password'];
			$encryption = $smtp['encryption'];
			$port       = $smtp['port'];

			if ( empty( $from_email ) || ! filter_var( $from_email, FILTER_VALIDATE_EMAIL ) ) {
				self::$last_error = esc_html__( 'SMTP From Email is missing or invalid. Use a sender address verified in your SMTP provider.', 'school-management' );
				return false;
			}

			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
			$mail = new PHPMailer\PHPMailer\PHPMailer( true );

			try {
				$mail->CharSet  = 'UTF-8';
				$mail->Encoding = 'base64';

				if ( $host && $port ) {
					$mail->isSMTP();
					$mail->Host       = $host;
					$mail->Port       = (int) $port;
					$mail->SMTPAuth   = ! empty( $username ) && ! empty( $password );
					$mail->Username   = $username;
					$mail->Password   = $password;
					if ( ! empty( $encryption ) ) {
						$mail->SMTPSecure = $encryption;
					}
				}

				$mail->setFrom( $from_email, $from_name );
				$mail->addReplyTo( $from_email, $from_name );

				$mail->Subject = html_entity_decode( $subject );
				$mail->Body    = $body;
				$mail->isHTML( true );

				if ( $attachments ) {
					$mail->addStringAttachment( $attachments, 'invoice.pdf', 'base64', 'application/pdf' );
				}

				foreach ( self::$inline_images as $cid => $path ) {
					if ( is_string( $path ) && file_exists( $path ) ) {
						$mail->addEmbeddedImage( $path, $cid );
					}
				}

				if ( is_array( $to ) ) {
					foreach ( $to as $key => $value ) {
						$mail->addAddress( $value, $name[ $key ] );
					}
				} else {
					$mail->addAddress( $to, $name );
				}

				$status = $mail->send();
				self::$inline_images = array();
				return $status;

			} catch ( Exception $e ) {
				self::$last_error = ! empty( $mail->ErrorInfo ) ? $mail->ErrorInfo : $e->getMessage();
				self::$inline_images = array();
				return false;
			}
		}

		self::$last_error = esc_html__( 'No email carrier configured.', 'school-management' );
		return false;
	}

	public static function student_admission_placeholders() {
		return array(
			'[STUDENT_NAME]'      => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'             => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'           => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'       => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]' => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'  => esc_html__( 'Admission Number', 'school-management' ),
			'[LOGIN_USERNAME]'    => esc_html__( 'Login Username', 'school-management' ),
			'[LOGIN_EMAIL]'       => esc_html__( 'Login Email Number', 'school-management' ),
			'[LOGIN_PASSWORD]'    => esc_html__( 'Login Password', 'school-management' ),
			'[SCHOOL_NAME]'       => esc_html__( 'School Name', 'school-management' ),
			'[SESSION]'           => esc_html__( 'Session', 'school-management' ),
		);
	}

	public static function student_registration_to_student_placeholders() {
		return array(
			'[STUDENT_NAME]'      => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'             => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'           => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'       => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]' => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'  => esc_html__( 'Admission Number', 'school-management' ),
			'[LOGIN_USERNAME]'    => esc_html__( 'Login Username', 'school-management' ),
			'[LOGIN_EMAIL]'       => esc_html__( 'Login Email Number', 'school-management' ),
			'[LOGIN_PASSWORD]'    => esc_html__( 'Login Password', 'school-management' ),
			'[SCHOOL_NAME]'       => esc_html__( 'School Name', 'school-management' ),
		);
	}

	public static function student_registration_to_admin_placeholders() {
		return array(
			'[STUDENT_NAME]'      => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'             => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'           => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'       => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]' => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'  => esc_html__( 'Admission Number', 'school-management' ),
			'[LOGIN_USERNAME]'    => esc_html__( 'Login Username', 'school-management' ),
			'[LOGIN_EMAIL]'       => esc_html__( 'Login Email Number', 'school-management' ),
			'[LOGIN_PASSWORD]'    => esc_html__( 'Login Password', 'school-management' ),
			'[SCHOOL_NAME]'       => esc_html__( 'School Name', 'school-management' ),
		);
	}

	public static function outstanding_fee_reminder_placeholders() {
		return array(
			'[SCHOOL_NAME]'                => esc_html__( 'School Name', 'school-management' ),
			'[SESSION]'                    => esc_html__( 'Academic Session', 'school-management' ),
			'[STUDENT_NAME]'               => esc_html__( 'Student Name (single-student reminders)', 'school-management' ),
			'[FAMILY_TOTAL_OUTSTANDING]'   => esc_html__( 'Family Total Outstanding', 'school-management' ),
			'[OUTSTANDING_FEE_STATEMENT]'  => esc_html__( 'Full dynamic fee statement (all children, term breakdown, family summary, payment instructions)', 'school-management' ),
			'[PARENT_EMAIL]'               => esc_html__( 'Parent Email Address', 'school-management' ),
			'[SCHOOL_LOGO_URL]'            => esc_html__( 'School Logo URL', 'school-management' ),
		);
	}

	public static function invoice_generated_placeholders() {
		return array(
			'[INVOICE_TITLE]'       => esc_html__( 'Invoice Title', 'school-management' ),
			'[INVOICE_TERM]'        => esc_html__( 'Invoice Term', 'school-management' ),
			'[INVOICE_NUMBER]'      => esc_html__( 'Invoice Number', 'school-management' ),
			'[INVOICE_PAYABLE]'     => esc_html__( 'Invoice Payable', 'school-management' ),
			'[INVOICE_DATE_ISSUED]' => esc_html__( 'Invoice Date Issued', 'school-management' ),
			'[INVOICE_DUE_DATE]'    => esc_html__( 'Invoice Due Date', 'school-management' ),
			'[STUDENT_NAME]'        => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'               => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'             => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'         => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]'   => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'    => esc_html__( 'Admission Number', 'school-management' ),
			'[SCHOOL_NAME]'         => esc_html__( 'School Name', 'school-management' ),
			'[SESSION]'             => esc_html__( 'Session', 'school-management' ),
			'[SCHOOL_LOGO_URL]'     => esc_html__( 'School Logo URL', 'school-management' ),
			'[TOTAL_PAYABLE]'       => esc_html__( 'Total Payable', 'school-management' ),
			'[BALANCE]'             => esc_html__( 'Balance', 'school-management' ),
			'[FEE_ITEMS_BREAKDOWN]' => esc_html__( 'Detailed Fee Items Breakdown (HTML table rows)', 'school-management' ),
		);
	}

	public static function online_fee_submission_placeholders() {
		return array(
			'[INVOICE_TITLE]'       => esc_html__( 'Invoice Title', 'school-management' ),
			'[RECEIPT_NUMBER]'      => esc_html__( 'Receipt Number', 'school-management' ),
			'[AMOUNT]'              => esc_html__( 'AMOUNT', 'school-management' ),
			'[PAYMENT_METHOD]'      => esc_html__( 'Payment Method', 'school-management' ),
			'[DATE]'                => esc_html__( 'Date', 'school-management' ),
			'[STUDENT_NAME]'        => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'               => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'             => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'         => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]'   => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'    => esc_html__( 'Admission Number', 'school-management' ),
			'[SCHOOL_NAME]'         => esc_html__( 'School Name', 'school-management' ),
		);
	}

	public static function offline_fee_submission_placeholders() {
		return array(
			'[INVOICE_TITLE]'       => esc_html__( 'Invoice Title', 'school-management' ),
			'[RECEIPT_NUMBER]'      => esc_html__( 'Receipt Number', 'school-management' ),
			'[AMOUNT]'              => esc_html__( 'AMOUNT', 'school-management' ),
			'[PAYMENT_METHOD]'      => esc_html__( 'Payment Method', 'school-management' ),
			'[DATE]'                => esc_html__( 'Date', 'school-management' ),
			'[STUDENT_NAME]'        => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'               => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'             => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'         => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]'   => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'    => esc_html__( 'Admission Number', 'school-management' ),
			'[SCHOOL_NAME]'         => esc_html__( 'School Name', 'school-management' ),
			'[SESSION]'             => esc_html__( 'Session', 'school-management' ),
		);
	}

	public static function absent_student_placeholders() {
		return array(
			'[ATTENDANCE_DATE]'   => esc_html__('Attendance Date', 'school-management'),
			'[STUDENT_NAME]'      => esc_html__('Student Name', 'school-management'),
			'[CLASS]'             => esc_html__('Class', 'school-management'),
			'[SECTION]'           => esc_html__('Section', 'school-management'),
			'[ROLL_NUMBER]'       => esc_html__('Roll Number', 'school-management'),
			'[ENROLLMENT_NUMBER]' => esc_html__('Enrollment Number', 'school-management'),
			'[ADMISSION_NUMBER]'  => esc_html__('Admission Number', 'school-management'),
			'[SCHOOL_NAME]'       => esc_html__('School Name', 'school-management'),
		);
	}

	public static function inquiry_received_to_inquisitor_placeholders() {
		return array(
			'[NAME]'  => esc_html__( 'Inquisitor Name', 'school-management' ),
			'[PHONE]' => esc_html__( 'Inquisitor Phone', 'school-management' ),
			'[EMAIL]' => esc_html__( 'Inquisitor Email', 'school-management' ),
			'[CLASS]' => esc_html__( 'Inquisitor Class', 'school-management' )
		);
	}

	public static function inquiry_received_to_admin_placeholders() {
		return array(
			'[NAME]'  => esc_html__( 'Inquisitor Name', 'school-management' ),
			'[PHONE]' => esc_html__( 'Inquisitor Phone', 'school-management' ),
			'[EMAIL]' => esc_html__( 'Inquisitor Email', 'school-management' ),
			'[CLASS]' => esc_html__( 'Inquisitor Class', 'school-management' )
		);
	}

	public static function custom_message_placeholders() {
		return array(
			'[STUDENT_NAME]'      => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'             => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'           => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'       => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]' => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'  => esc_html__( 'Admission Number', 'school-management' ),
			'[LOGIN_USERNAME]'    => esc_html__( 'Login Username', 'school-management' ),
			'[LOGIN_EMAIL]'       => esc_html__( 'Login Email Number', 'school-management' ),
			'[SCHOOL_NAME]'       => esc_html__( 'School Name', 'school-management' ),
		);
	}

	public static function payment_receipt_placeholders() {
		return array(
			'[INVOICE_TITLE]'       => esc_html__( 'Invoice Title', 'school-management' ),
			'[INVOICE_NUMBER]'      => esc_html__( 'Invoice Number', 'school-management' ),
			'[RECEIPT_NUMBER]'      => esc_html__( 'Receipt Number', 'school-management' ),
			'[AMOUNT]'              => esc_html__( 'Amount Paid', 'school-management' ),
			'[AMOUNT_PAID]'         => esc_html__( 'Amount Paid', 'school-management' ),
			'[PAYMENT_METHOD]'      => esc_html__( 'Payment Method', 'school-management' ),
			'[TRANSACTION_ID]'      => esc_html__( 'Transaction ID', 'school-management' ),
			'[DATE]'                => esc_html__( 'Payment Date', 'school-management' ),
			'[STUDENT_NAME]'        => esc_html__( 'Student Name', 'school-management' ),
			'[CLASS]'               => esc_html__( 'Class', 'school-management' ),
			'[SECTION]'             => esc_html__( 'Section', 'school-management' ),
			'[ROLL_NUMBER]'         => esc_html__( 'Roll Number', 'school-management' ),
			'[ENROLLMENT_NUMBER]'   => esc_html__( 'Enrollment Number', 'school-management' ),
			'[ADMISSION_NUMBER]'    => esc_html__( 'Admission Number', 'school-management' ),
			'[SCHOOL_NAME]'         => esc_html__( 'School Name', 'school-management' ),
			'[SESSION]'             => esc_html__( 'Session', 'school-management' ),
			'[SCHOOL_LOGO_URL]'     => esc_html__( 'School Logo URL', 'school-management' ),
			'[TUITION_FEE]'         => esc_html__( 'Tuition Fee', 'school-management' ),
			'[DISCOUNT_PERCENT]'    => esc_html__( 'Discount Percentage', 'school-management' ),
			'[DISCOUNT_AMOUNT]'     => esc_html__( 'Discount Amount', 'school-management' ),
			'[NET_TUITION]'         => esc_html__( 'Net Tuition (after discount)', 'school-management' ),
			'[OTHER_FEES_TOTAL]'   => esc_html__( 'Other Fees Total', 'school-management' ),
			'[TOTAL_PAYABLE]'      => esc_html__( 'Total Payable', 'school-management' ),
			'[BALANCE]'             => esc_html__( 'Balance', 'school-management' ),
			'[FEE_ITEMS_BREAKDOWN]' => esc_html__( 'Detailed Fee Items Breakdown (HTML table rows)', 'school-management' ),
		);
	}
}
