<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsStudentBalanceService.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsReminderEmailBuilder.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';

/**
 * Groups students by parent email and sends consolidated outstanding fee reminders.
 */
class SmsFamilyReminderService {

	/**
	 * List families (grouped by parent email) for the current session.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email_like Optional email search filter.
	 * @return array
	 */
	public static function list_families( $school_id, $session_id, $email_like = '' ) {
		$email_like = strtolower( trim( (string) $email_like ) );

		// Fast path: search by student notification email.
		if ( '' !== $email_like && is_email( $email_like ) ) {
			$family = self::get_family_by_email( $school_id, $session_id, $email_like );
			if ( ! $family || empty( $family['students'] ) ) {
				return array();
			}
			return array(
				array(
					'email'              => $family['email'],
					'student_count'      => count( $family['students'] ),
					'family_outstanding' => $family['family_total_outstanding'],
					'student_names'      => array_map(
						function( $s ) {
							return $s['name'];
						},
						$family['students']
					),
					'students'             => self::map_students_for_list_table( $family['students'] ),
				),
			);
		}

		$students = self::fetch_session_students( $school_id, $session_id );
		$families = self::group_students_by_email( $students );

		$result = array();
		foreach ( $families as $email => $family ) {
			$family_data = self::build_family_data( $school_id, $session_id, $email, $family['students'] );
			if ( empty( $family_data['students'] ) ) {
				continue;
			}
			$result[] = array(
				'email'              => $email,
				'student_count'      => count( $family_data['students'] ),
				'family_outstanding' => $family_data['family_total_outstanding'],
				'student_names'      => array_map(
					function( $s ) {
						return $s['name'];
					},
					$family_data['students']
				),
			);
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
	 * Build reminder payload for a single student (one child only).
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @return array|null
	 */
	public static function get_student_reminder_family( $school_id, $session_id, $student_record_id ) {
		$balance = SmsStudentBalanceService::get_student_balance(
			$school_id,
			$session_id,
			absint( $student_record_id ),
			true
		);

		if ( ! $balance ) {
			return null;
		}

		global $wpdb;

		$email = strtolower( trim( sanitize_email( $balance['parent_email'] ) ) );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$school_name = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT label FROM ' . WLSM_SCHOOLS . ' WHERE ID = %d',
				absint( $school_id )
			)
		);
		$school_name = $school_name ? stripcslashes( $school_name ) : '';

		return array(
			'email'                    => $email,
			'school_name'              => $school_name,
			'session_label'            => $balance['session_label'],
			'students'                 => array( $balance ),
			'family_total_outstanding' => (float) $balance['total_outstanding'],
			'single_student_mode'      => true,
			'student_name'             => $balance['name'],
		);
	}

	/**
	 * Send outstanding fee reminder for one student only.
	 *
	 * @param int $school_id         School ID.
	 * @param int $session_id        Session ID.
	 * @param int $student_record_id Student record ID.
	 * @return array
	 */
	public static function send_student_reminder( $school_id, $session_id, $student_record_id ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$family = self::get_student_reminder_family( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'Student not found.', 'school-management' );
			return $result;
		}

		if ( $family['family_total_outstanding'] <= 0.009 ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This student has no outstanding balance.', 'school-management' );
			return $result;
		}

		$email_settings = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
		if ( empty( $email_settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Outstanding fee reminder emails are disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$email    = $family['email'];
		$composed = self::compose_family_reminder_email( $family, $school_id, $email );

		$sent = WLSM_Email::send_email(
			$school_id,
			$email,
			$composed['subject'],
			$composed['body'],
			esc_html__( 'Parent/Guardian', 'school-management' ),
			'outstanding_fee_reminder',
			$composed['placeholders'],
			null,
			isset( $composed['inline_images'] ) ? $composed['inline_images'] : array()
		);

		if ( $sent ) {
			$result['sent']    = true;
			$result['message'] = sprintf(
				/* translators: %s: student name */
				esc_html__( 'Outstanding fee reminder sent for %s.', 'school-management' ),
				$family['student_name']
			);
		} else {
			$result['message'] = esc_html__( 'Failed to send reminder. Check email settings.', 'school-management' );
		}

		return $result;
	}

	/**
	 * Build consolidated family reminder payload for one email address.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email      Parent email.
	 * @return array|null
	 */
	public static function get_family_by_email( $school_id, $session_id, $email ) {
		$email = strtolower( trim( sanitize_email( $email ) ) );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$student_rows = self::fetch_students_by_notification_email( $school_id, $session_id, $email );
		if ( empty( $student_rows ) ) {
			return null;
		}

		return self::build_family_data( $school_id, $session_id, $email, $student_rows );
	}

	/**
	 * Send one consolidated reminder email to a family.
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email      Parent email.
	 * @return array
	 */
	public static function send_family_reminder( $school_id, $session_id, $email ) {
		$result = array(
			'sent'    => false,
			'skipped' => false,
			'message' => '',
		);

		$family = self::get_family_by_email( $school_id, $session_id, $email );
		if ( ! $family ) {
			$result['message'] = esc_html__( 'No students found for this email address.', 'school-management' );
			return $result;
		}

		if ( $family['family_total_outstanding'] <= 0.009 ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'This family has no outstanding balance.', 'school-management' );
			return $result;
		}

		$email_settings = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
		if ( empty( $email_settings['enable'] ) ) {
			$result['skipped'] = true;
			$result['message'] = esc_html__( 'Outstanding fee reminder emails are disabled in Settings > Email Templates.', 'school-management' );
			return $result;
		}

		$composed = self::compose_family_reminder_email( $family, $school_id, $email );

		$sent = WLSM_Email::send_email(
			$school_id,
			$email,
			$composed['subject'],
			$composed['body'],
			esc_html__( 'Parent/Guardian', 'school-management' ),
			'outstanding_fee_reminder',
			$composed['placeholders'],
			null,
			isset( $composed['inline_images'] ) ? $composed['inline_images'] : array()
		);

		if ( $sent ) {
			$result['sent']    = true;
			$result['message'] = esc_html__( 'Outstanding fee reminder sent successfully.', 'school-management' );
		} else {
			$result['message'] = esc_html__( 'Failed to send reminder. Check email settings.', 'school-management' );
		}

		return $result;
	}

	/**
	 * Build subject/body for one family using Settings email template + dynamic statement.
	 *
	 * @param array  $family    Family data.
	 * @param int    $school_id School ID.
	 * @param string $email     Parent email.
	 * @return array{subject:string,body:string,placeholders:array,html:string}
	 */
	public static function compose_family_reminder_email( $family, $school_id, $email = '' ) {
		$email_settings = WLSM_M_Setting::get_settings_email_student_invoice_due_date_student( $school_id );
		$statement_html = SmsReminderEmailBuilder::build_html( $family, $school_id );
		$logo_data      = WLSM_Helper::get_school_logo_for_email( $school_id );
		$logo_url       = WLSM_Helper::get_school_logo_display_url( $school_id );
		$school_name    = isset( $family['school_name'] ) ? $family['school_name'] : '';

		$student_name = '';
		if ( ! empty( $family['single_student_mode'] ) && ! empty( $family['students'][0]['name'] ) ) {
			$student_name = $family['students'][0]['name'];
		} elseif ( ! empty( $family['student_name'] ) ) {
			$student_name = $family['student_name'];
		}

		$placeholders = array(
			'[SCHOOL_NAME]'               => $school_name,
			'[SESSION]'                   => isset( $family['session_label'] ) ? $family['session_label'] : '',
			'[STUDENT_NAME]'              => $student_name,
			'[FAMILY_TOTAL_OUTSTANDING]'  => WLSM_Config::get_money_text( isset( $family['family_total_outstanding'] ) ? $family['family_total_outstanding'] : 0, $school_id ),
			'[OUTSTANDING_FEE_STATEMENT]' => $statement_html,
			'[PARENT_EMAIL]'              => $email,
			'[SCHOOL_LOGO_URL]'           => $logo_url,
		);

		$subject = $email_settings['subject'];
		$body    = $email_settings['body'];

		// Legacy due-date templates or bodies without the dynamic placeholder use the full builder output.
		if ( ! empty( $email_settings['is_legacy_body'] ) || false === strpos( (string) $body, '[OUTSTANDING_FEE_STATEMENT]' ) ) {
			$body = $statement_html;
		} elseif ( false === stripos( (string) $body, '[SCHOOL_LOGO' ) ) {
			$logo_html = WLSM_Helper::get_school_logo_email_html( $school_id, wp_strip_all_tags( $school_name ), $logo_data['src'] );
			if ( '' !== $logo_html ) {
				$body = $logo_html . $body;
			}
		}

		return array(
			'subject'        => $subject,
			'body'           => $body,
			'placeholders'   => $placeholders,
			'html'           => $statement_html,
			'inline_images'  => isset( $logo_data['inline'] ) ? $logo_data['inline'] : array(),
		);
	}

	/**
	 * Bulk-send reminders to all families with outstanding balances.
	 *
	 * @param int   $school_id  School ID.
	 * @param int   $session_id Session ID.
	 * @param array $emails     Optional list of emails; empty = all families with balance.
	 * @return array
	 */
	public static function send_bulk_family_reminders( $school_id, $session_id, $emails = array() ) {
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
				if ( $family['family_outstanding'] > 0.009 ) {
					$targets[] = $family['email'];
				}
			}
		}

		$targets = array_unique( $targets );

		foreach ( $targets as $email ) {
			$result = self::send_family_reminder( $school_id, $session_id, $email );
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
				esc_html__( 'Outstanding fee reminders: %1$d sent, %2$d skipped (no balance), %3$d failed.', 'school-management' ),
				$sent,
				$skipped,
				$failed
			),
		);
	}

	/**
	 * @param array $students Student balance profiles.
	 * @return array
	 */
	private static function map_students_for_list_table( $students ) {
		$rows = array();
		foreach ( $students as $student ) {
			$rows[] = array(
				'student_id'        => (int) $student['student_id'],
				'name'              => $student['name'],
				'enrollment_number' => $student['enrollment_number'],
				'outstanding'       => (float) $student['total_outstanding'],
			);
		}
		return $rows;
	}

	/**
	 * Student outstanding rows for consolidated invoice report (term-wise).
	 *
	 * @param int   $school_id        School ID.
	 * @param int   $session_id       Session ID.
	 * @param int   $class_id         Optional class filter.
	 * @param int   $section_id       Optional section filter.
	 * @param bool  $outstanding_only Only students with balance.
	 * @return array
	 */
	public static function list_report_student_rows( $school_id, $session_id, $class_id = 0, $section_id = 0, $outstanding_only = false ) {
		$students = self::fetch_session_students_filtered( $school_id, $session_id, $class_id, $section_id );
		$rows     = array();

		foreach ( $students as $student_row ) {
			$balance = SmsStudentBalanceService::get_student_balance(
				$school_id,
				$session_id,
				absint( $student_row->ID ),
				true
			);
			if ( ! $balance ) {
				continue;
			}
			if ( $outstanding_only && (float) $balance['total_outstanding'] <= 0.009 ) {
				continue;
			}

			$email = SmsStudentBalanceService::resolve_student_notification_email( $student_row );
			$terms = array();
			foreach ( $balance['terms'] as $term_key => $term_data ) {
				$terms[ $term_key ] = isset( $term_data['outstanding'] ) ? (float) $term_data['outstanding'] : 0.0;
			}
			$prior_total = 0.0;
			foreach ( $balance['prior_session_debts'] as $prior ) {
				$prior_total += isset( $prior['outstanding'] ) ? (float) $prior['outstanding'] : 0.0;
			}

			$rows[] = array(
				'student_id'        => (int) $balance['student_id'],
				'email'             => $email,
				'name'              => $balance['name'],
				'class_label'       => $balance['class_label'],
				'enrollment_number' => $balance['enrollment_number'],
				'term_outstanding'  => $terms,
				'prior_outstanding' => $prior_total,
				'total_outstanding' => (float) $balance['total_outstanding'],
			);
		}

		usort(
			$rows,
			function( $a, $b ) {
				$email_cmp = strcasecmp( $a['email'], $b['email'] );
				if ( 0 !== $email_cmp ) {
					return $email_cmp;
				}
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return $rows;
	}

	private static function build_family_data( $school_id, $session_id, $email, $student_rows ) {
		global $wpdb;

		$session_label = '';
		$school_name   = '';
		$students      = array();
		$total         = 0.0;

		foreach ( $student_rows as $row ) {
			$balance = SmsStudentBalanceService::get_student_balance(
				$school_id,
				$session_id,
				absint( $row->ID ),
				true
			);
			if ( ! $balance ) {
				continue;
			}
			$students[] = $balance;
			$total     += (float) $balance['total_outstanding'];
			if ( '' === $session_label ) {
				$session_label = $balance['session_label'];
			}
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
			'email'                    => $email,
			'school_name'              => $school_name,
			'session_label'            => $session_label,
			'students'                 => $students,
			'family_total_outstanding' => $total,
		);
	}

	/**
	 * Students in session that share the same student email field (notification address).
	 *
	 * @param int    $school_id  School ID.
	 * @param int    $session_id Session ID.
	 * @param string $email      Normalized student email.
	 * @return array
	 */
	private static function fetch_students_by_notification_email( $school_id, $session_id, $email ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT sr.ID, sr.name, sr.email, sr.parent_user_id, u.user_email as login_email
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				LEFT OUTER JOIN ' . WLSM_USERS . ' as u ON u.ID = sr.user_id
				LEFT OUTER JOIN ' . WLSM_TRANSFERS . ' as tf ON tf.from_student_record = sr.ID
				WHERE cs.school_id = %d AND sr.session_id = %d AND tf.ID IS NULL AND sr.is_active = 1
				AND LOWER(TRIM(sr.email)) = %s
				ORDER BY sr.name ASC',
				absint( $school_id ),
				absint( $session_id ),
				$email
			)
		);
	}

	private static function fetch_session_students( $school_id, $session_id ) {
		return self::fetch_session_students_filtered( $school_id, $session_id, 0, 0 );
	}

	/**
	 * @param int $school_id  School ID.
	 * @param int $session_id Session ID.
	 * @param int $class_id   Optional class filter.
	 * @param int $section_id Optional section filter.
	 * @return array
	 */
	private static function fetch_session_students_filtered( $school_id, $session_id, $class_id = 0, $section_id = 0 ) {
		global $wpdb;

		$class_id   = absint( $class_id );
		$section_id = absint( $section_id );

		$sql = 'SELECT sr.ID, sr.name, sr.email, sr.parent_user_id, u.user_email as login_email
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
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

	/**
	 * @param array $students Student rows.
	 * @return array
	 */
	private static function group_students_by_email( $students ) {
		$families = array();

		foreach ( $students as $student ) {
			$email = SmsStudentBalanceService::resolve_student_notification_email( $student );
			if ( ! is_email( $email ) ) {
				continue;
			}
			if ( ! isset( $families[ $email ] ) ) {
				$families[ $email ] = array(
					'email'    => $email,
					'students' => array(),
				);
			}
			$families[ $email ]['students'][] = $student;
		}

		return $families;
	}
}
