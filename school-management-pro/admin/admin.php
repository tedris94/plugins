<?php
defined('ABSPATH') || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/constants.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Log.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Helper.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Billing_Adapter.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Attendance_Service.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Activity_Enrollment.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Leave_Service.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/WLSM_Menu.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/WLSM_Bulk_Action.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/manager/WLSM_School.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/manager/WLSM_Class.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/manager/WLSM_Category.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/manager/WLSM_Session.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/manager/WLSM_Setting.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/WLSM_Staff_School.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/WLSM_Staff_Export.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/WLSM_Staff_Import.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/WLSM_Staff_Chart.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/class/WLSM_Staff_Class.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/WLSM_Staff_General.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/WLSM_Setup_Wizard.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/WLSM_Staff_Notification_Manager.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/accountant/WLSM_Staff_Accountant.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/examination/WLSM_Staff_Examination.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/library/WLSM_Staff_Library.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/inventory/WLSM_Staff_Inventory.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/transport/WLSM_Staff_Transport.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/lectures/WLSM_Lectures.php';
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/tickets/WLSM_Tickets.php';
add_filter('doing_it_wrong_trigger_error', function () {
	return false;
}, 10, 0);
add_action('admin_menu', array('WLSM_Menu', 'create_menu'));

// Ensure inventory tables exist for upgrades without reactivation.
add_action(
	'admin_init',
	static function () {
		if ( get_option( 'wlsm_inventory_db_version' ) === '1.0' ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/WLSM_Database.php';
		WLSM_Database::create_inventory_tables( $wpdb->get_charset_collate() );
		update_option( 'wlsm_inventory_db_version', '1.0' );
	}
);

// SM Improvement Plan schema (leaves, beds, stops, tickets, lessons, etc.).
add_action(
	'admin_init',
	static function () {
		if ( get_option( 'wlsm_sm_improvements_version' ) === '1.0.0' ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/WLSM_Database.php';
		WLSM_Database::upgrade_sm_improvements( $wpdb->get_charset_collate() );
	}
);

// Remove trailing " — WordPress" / " - WordPress" from browser title and DataTables export filenames on plugin screens.
add_filter(
	'admin_title',
	static function ($admin_title) {
		$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
		if ('' === $page) {
			return $admin_title;
		}
		$wlsm = (0 === strpos($page, 'sm-'))
			|| (0 === strpos($page, 'wlsm-'))
			|| ('school-management' === $page)
			|| in_array(
				$page,
				array(
					'submit-homework',
					'submit-homework-edit',
					'homework',
					'admit-cards-bulk-print',
				),
				true
			);
		if (!$wlsm) {
			return $admin_title;
		}

		return preg_replace('/\s*[\x{2013}\x{2014}\-]\s*WordPress\s*$/iu', '', $admin_title);
	},
	999,
	1
);

// Add theme color class to admin body
add_filter('admin_body_class', array('WLSM_Menu', 'add_admin_body_class'));

// Manager: Schools.
add_action('wp_ajax_wlsm-fetch-schools', array('WLSM_School', 'fetch_schools'));
add_action('wp_ajax_wlsm-save-school', array('WLSM_School', 'save'));
add_action('wp_ajax_wlsm-delete-school', array('WLSM_School', 'delete'));
add_action('wp_ajax_wlsm-fetch-school-classes', array('WLSM_School', 'fetch_school_classes'));
add_action('wp_ajax_wlsm-delete-school-class', array('WLSM_School', 'delete_school_class'));
add_action('wp_ajax_wlsm-get-keyword-classes', array('WLSM_School', 'get_keyword_classes'));
add_action('wp_ajax_wlsm-assign-classes', array('WLSM_School', 'assign_classes'));
add_action('wp_ajax_wlsm-unassign-classes', array('WLSM_Staff_General', 'unassign_classes'));
add_action('wp_ajax_wlsm-fetch-school-admins', array('WLSM_School', 'fetch_school_admins'));
add_action('wp_ajax_wlsm-assign-admin', array('WLSM_School', 'assign_admin'));
add_action('wp_ajax_wlsm-delete-school-admin', array('WLSM_School', 'delete_school_admin'));
add_action('wp_ajax_wlsm-edit-school-admin', array('WLSM_School', 'save_school_admin'));
add_action('wp_ajax_wlsm-set-school', array('WLSM_School', 'set_school'));

// Manager: Classes.
add_action('wp_ajax_wlsm-fetch-classes', array('WLSM_Class', 'fetch_classes'));
add_action('wp_ajax_wlsm-save-class', array('WLSM_Class', 'save'));
add_action('wp_ajax_wlsm-delete-class', array('WLSM_Class', 'delete'));

// Manager: Category.
add_action('wp_ajax_wlsm-fetch-category', array('WLSM_Category', 'fetch_category'));
add_action('wp_ajax_wlsm-save-category', array('WLSM_Category', 'save'));
add_action('wp_ajax_wlsm-delete-category', array('WLSM_Category', 'delete'));

// Manager: Sessions.
add_action('wp_ajax_wlsm-fetch-sessions', array('WLSM_Session', 'fetch_sessions'));
add_action('wp_ajax_wlsm-save-session', array('WLSM_Session', 'save'));
add_action('wp_ajax_wlsm-delete-session', array('WLSM_Session', 'delete'));

// Manager: Settings.
add_action('wp_ajax_wlsm-save-general-settings', array('WLSM_Setting', 'save_general_settings'));
add_action('wp_ajax_wlsm-save-appearance-settings', array('WLSM_Setting', 'save_appearance_settings'));
add_action('wp_ajax_wlsm-reset-plugin', array('WLSM_Setting', 'reset_plugin'));
add_action('wp_ajax_wlsm-save-uninstall-settings', array('WLSM_Setting', 'save_uninstall_settings'));
add_action('wp_ajax_wlsm-generate-dummy-data', array('WLSM_Setting', 'generate_dummy_data'));
add_action('wp_ajax_wlsm-cleanup-demo-data', array('WLSM_Setting', 'cleanup_demo_data'));

// Staff: Set school.
add_action('wp_ajax_wlsm-staff-set-school', array('WLSM_Staff_School', 'set_school'));

// Staff: Set session.
add_action('wp_ajax_wlsm-staff-set-session', array('WLSM_Staff_School', 'set_session'));

// Staff: Classes & Sections.
add_action('wp_ajax_wlsm-fetch-staff-classes', array('WLSM_Staff_Class', 'fetch_classes'));
add_action('wp_ajax_wlsm-fetch-class-sections', array('WLSM_Staff_Class', 'fetch_class_sections'));
add_action('wp_ajax_wlsm-save-section', array('WLSM_Staff_Class', 'save_section'));
add_action('wp_ajax_wlsm-delete-section', array('WLSM_Staff_Class', 'delete_section'));

// add_action( 'wp_ajax_wlsm-fetch-staff-classes', array( 'WLSM_Staff_Class', 'fetch_classes' ) );
add_action('wp_ajax_wlsm-fetch-class-medium', array('WLSM_Staff_Class', 'fetch_class_medium'));
add_action('wp_ajax_wlsm-save-medium', array('WLSM_Staff_Class', 'save_medium'));
add_action('wp_ajax_wlsm-delete-medium', array('WLSM_Staff_Class', 'delete_medium'));

add_action('wp_ajax_wlsm-fetch-class-student-type', array('WLSM_Staff_Class', 'fetch_class_student_type'));
add_action('wp_ajax_wlsm-save-student-type', array('WLSM_Staff_Class', 'save_student_type'));
add_action('wp_ajax_wlsm-delete-student-type', array('WLSM_Staff_Class', 'delete_student_type'));

add_action('wp_ajax_wlsm-save-subject-type', array('WLSM_Staff_Class', 'save_subject_type'));
add_action('wp_ajax_wlsm-fetch-subject-type', array('WLSM_Staff_Class', 'fetch_subject_type'));
add_action('wp_ajax_wlsm-delete-subject-type', array('WLSM_Staff_Class', 'delete_subject_type'));

// Staff: Admissions.
add_action('wp_ajax_wlsm-add-admission', array('WLSM_Staff_General', 'add_admission'));

// Staff: Students.
add_action('wp_ajax_wlsm-edit-student', array('WLSM_Staff_General', 'edit_student'));
add_action('wp_ajax_wlsm-get-students', array('WLSM_Staff_General', 'get_students'));
add_action('wp_ajax_wlsm-delete-student', array('WLSM_Staff_General', 'delete_student'));
add_action('wp_ajax_wlsm-view-session-records', array('WLSM_Staff_General', 'view_session_records'));
add_action('wp_ajax_wlsm-print-id-card', array('WLSM_Staff_General', 'print_id_card'));
add_action('wp_ajax_wlsm-student-id', array('WLSM_Staff_General', 'print_student_proof_id'));
add_action('wp_ajax_wlsm-print-bulk-id-cards', array('WLSM_Staff_General', 'print_id_cards'));
add_action('wp_ajax_wlsm-print-bulk-staff-id-cards', array('WLSM_Staff_General', 'print_staff_id_cards'));
add_action('wp_ajax_wlsm-print-fee-structure', array('WLSM_Staff_General', 'print_fee_structure'));
add_action('wp_ajax_wlsm-view-attendance-report', array('WLSM_Staff_General', 'view_attendance_report'));
add_action('wp_ajax_wlsm-view-student-detail', array('WLSM_Staff_General', 'view_student_detail'));
add_action('wp_ajax_wlsm-fetch-student-birthdays', array('WLSM_Staff_Accountant', 'fetch_student_birthdays'));

// Staff: Bulk Import Students.
add_action('wp_ajax_wlsm-student-sample-csv-export', array('WLSM_Staff_Export', 'student_sample_csv_export'));
add_action('wp_ajax_wlsm-bulk-import-student', array('WLSM_Staff_Import', 'bulk_import_student'));

// Staff: Bulk Import books.
add_action('wp_ajax_wlsm-books-sample-csv-export', array('WLSM_Staff_Export', 'books_sample_csv_export'));
add_action('wp_ajax_wlsm-bulk-import-books', array('WLSM_Staff_Import', 'bulk_import_books'));

// Staff: Bulk Import staff.
add_action('wp_ajax_wlsm-staff-sample-csv-export', array('WLSM_Staff_Export', 'staff_sample_csv_export'));
add_action('wp_ajax_wlsm-bulk-import-staff', array('WLSM_Staff_Import', 'bulk_import_staff'));

// Staff: Student Attendance.
add_action('wp_ajax_wlsm-manage-attendance', array('WLSM_Staff_Class', 'manage_attendance'));
add_action('wp_ajax_wlsm-take-attendance', array('WLSM_Staff_Class', 'take_attendance'));
add_action('wp_ajax_wlsm-view-attendance', array('WLSM_Staff_Class', 'view_attendance'));

// Staff: Employee Attendance.
add_action('wp_ajax_wlsm-manage-staff-attendance', array('WLSM_Staff_General', 'manage_staff_attendance'));
add_action('wp_ajax_wlsm-take-staff-attendance', array('WLSM_Staff_General', 'take_staff_attendance'));
add_action('wp_ajax_wlsm-view-staff-attendance', array('WLSM_Staff_General', 'view_staff_attendance'));

// Staff: Promote.
add_action('wp_ajax_wlsm-manage-promotion', array('WLSM_Staff_General', 'manage_promotion'));
add_action('wp_ajax_wlsm-promote-student', array('WLSM_Staff_General', 'promote_student'));

// Staff: Move class (same session).
add_action('wp_ajax_wlsm-manage-class-move', array('WLSM_Staff_General', 'manage_class_move'));
add_action('wp_ajax_wlsm-move-student-class', array('WLSM_Staff_General', 'move_student_class'));

// Staff: Transfer student.
add_action('wp_ajax_wlsm-transfer-student', array('WLSM_Staff_General', 'transfer_student'));

// Staff: Transferred to Other School.
add_action('wp_ajax_wlsm-fetch-transferred-to-school', array('WLSM_Staff_General', 'fetch_transferred_to_school'));
add_action('wp_ajax_wlsm-view-transferred-to-note', array('WLSM_Staff_General', 'view_transferred_to_note'));
add_action('wp_ajax_wlsm-delete-transferred-to', array('WLSM_Staff_General', 'delete_transferred_to'));

// Staff: Transferred to this School.
add_action('wp_ajax_wlsm-fetch-transferred-from-school', array('WLSM_Staff_General', 'fetch_transferred_from_school'));
add_action('wp_ajax_wlsm-view-transferred-from-note', array('WLSM_Staff_General', 'view_transferred_from_note'));
add_action('wp_ajax_wlsm-delete-transferred-from', array('WLSM_Staff_General', 'delete_transferred_from'));

// Staff: Admins.
add_action('wp_ajax_wlsm-fetch-staff-admin', array('WLSM_Staff_General', 'fetch_admins'));
add_action('wp_ajax_wlsm-save-admin', array('WLSM_Staff_General', 'save_admin'));
add_action('wp_ajax_wlsm-delete-admin', array('WLSM_Staff_General', 'delete_admin'));

// Staff: Roles.
add_action('wp_ajax_wlsm-fetch-roles', array('WLSM_Staff_General', 'fetch_roles'));
add_action('wp_ajax_wlsm-save-role', array('WLSM_Staff_General', 'save_role'));
add_action('wp_ajax_wlsm-delete-role', array('WLSM_Staff_General', 'delete_role'));
add_action('wp_ajax_wlsm-get-role-permissions', array('WLSM_Staff_General', 'get_role_permissions'));

// Staff: Certificates.
add_action('wp_ajax_wlsm-fetch-certificates', array('WLSM_Staff_General', 'fetch_certificates'));
add_action('wp_ajax_wlsm-save-certificate', array('WLSM_Staff_General', 'save_certificate'));
add_action('wp_ajax_wlsm-delete-certificate', array('WLSM_Staff_General', 'delete_certificate'));
add_action('wp_ajax_wlsm-distribute-certificate', array('WLSM_Staff_General', 'distribute_certificate'));
add_action('wp_ajax_wlsm-fetch-certificates-distributed', array('WLSM_Staff_General', 'fetch_certificates_distributed'));
add_action('wp_ajax_wlsm-delete-certificate-distributed', array('WLSM_Staff_General', 'delete_certificate_distributed'));

// Staff: Notifications.
add_action('wp_ajax_wlsm-send-notification', array('WLSM_Staff_General', 'send_notification'));

// Staff: Inquiries.
add_action('wp_ajax_wlsm-fetch-inquiries', array('WLSM_Staff_General', 'fetch_inquiries'));
add_action('wp_ajax_wlsm-save-inquiry', array('WLSM_Staff_General', 'save_inquiry'));
add_action('wp_ajax_wlsm-delete-inquiry', array('WLSM_Staff_General', 'delete_inquiry'));
add_action('wp_ajax_wlsm-view-inquiry-message', array('WLSM_Staff_General', 'view_inquiry_message'));

// Staff: Notices.
add_action('wp_ajax_wlsm-fetch-notices', array('WLSM_Staff_Class', 'fetch_notices'));
add_action('wp_ajax_wlsm-save-notice', array('WLSM_Staff_Class', 'save_notice'));
add_action('wp_ajax_wlsm-delete-notice', array('WLSM_Staff_Class', 'delete_notice'));

// Staff: Events.
add_action('wp_ajax_wlsm-fetch-events', array('WLSM_Staff_Class', 'fetch_events'));
add_action('wp_ajax_wlsm-save-event', array('WLSM_Staff_Class', 'save_event'));
add_action('wp_ajax_wlsm-delete-event', array('WLSM_Staff_Class', 'delete_event'));
add_action('wp_ajax_wlsm-fetch-event-participants', array('WLSM_Staff_Class', 'fetch_event_participants'));
add_action('wp_ajax_wlsm-delete-event-participant', array('WLSM_Staff_Class', 'delete_event_participant'));

// Staff: Subjects.
add_action('wp_ajax_wlsm-fetch-class-subjects', array('WLSM_Staff_Class', 'fetch_subjects_by_class'));
add_action('wp_ajax_wlsm-fetch-subjects', array('WLSM_Staff_Class', 'fetch_subjects'));
add_action('wp_ajax_wlsm-save-subject', array('WLSM_Staff_Class', 'save_subject'));
add_action('wp_ajax_wlsm-delete-subject', array('WLSM_Staff_Class', 'delete_subject'));
add_action('wp_ajax_wlsm-fetch-subject-admins', array('WLSM_Staff_Class', 'fetch_subject_admins'));
add_action('wp_ajax_wlsm-delete-subject-admin', array('WLSM_Staff_Class', 'delete_subject_admin'));
add_action('wp_ajax_wlsm-get-keyword-admins', array('WLSM_Staff_Class', 'get_keyword_admins'));
add_action('wp_ajax_wlsm-assign-subject-admins', array('WLSM_Staff_Class', 'assign_subject_admins'));

// Staff: Timetable.
add_action('wp_ajax_wlsm-fetch-timetable', array('WLSM_Staff_Class', 'fetch_timetable'));
add_action('wp_ajax_wlsm-delete-timetable', array('WLSM_Staff_Class', 'delete_timetable'));
add_action('wp_ajax_wlsm-save-routine', array('WLSM_Staff_Class', 'save_routine'));
add_action('wp_ajax_wlsm-delete-routine', array('WLSM_Staff_Class', 'delete_routine'));

// staff member timetable
add_action('wp_ajax_wlsm-fetch-staff-timetable', array('WLSM_Staff_Class', 'fetch_staff_timetable'));

// Staff: Meetings.
add_action('wp_ajax_wlsm-fetch-meetings', array('WLSM_Staff_Class', 'fetch_meetings'));
add_action('wp_ajax_wlsm-save-meeting', array('WLSM_Staff_Class', 'save_meeting'));
add_action('wp_ajax_wlsm-delete-meeting', array('WLSM_Staff_Class', 'delete_meeting'));
add_action('wp_ajax_wlsm-fetch-staff-meetings', array('WLSM_Staff_Class', 'fetch_staff_meetings'));
add_action('wp_ajax_wlsm-fetch-ratting', array('WLSM_Staff_Class', 'fetch_ratting'));
add_action('wp_ajax_wlsm-bbb-start-meeting', array('WLSM_Staff_Class', 'bbb_start_meeting'));
add_action('wp_ajax_wlsm-bbb-join-meeting', array('WLSM_Staff_Class', 'bbb_join_meeting'));

// Staff: Exams.
add_action('wp_ajax_wlsm-fetch-exams', array('WLSM_Staff_Examination', 'fetch_exams'));
add_action('wp_ajax_wlsm-save-exam', array('WLSM_Staff_Examination', 'save_exam'));
add_action('wp_ajax_wlsm-save-exam-group', array('WLSM_Staff_Examination', 'save_exam_group'));
add_action('wp_ajax_wlsm-fetch-exams-group', array('WLSM_Staff_Examination', 'fetch_exams_group'));
add_action('wp_ajax_wlsm-delete-exam-group', array('WLSM_Staff_Examination', 'delete_exams_group'));
add_action('wp_ajax_wlsm-delete-exam', array('WLSM_Staff_Examination', 'delete_exam'));
add_action('wp_ajax_wlsm-view-exam-time-table', array('WLSM_Staff_Examination', 'view_exam_time_table'));
add_action('wp_ajax_wlsm-fetch-exams-admit-cards', array('WLSM_Staff_Examination', 'fetch_exams_admit_cards'));
add_action('wp_ajax_wlsm-fetch-exams-results', array('WLSM_Staff_Examination', 'fetch_exams_results'));
add_action('wp_ajax_wlsm-save-report', array('WLSM_Staff_Examination', 'save_academic_report'));
add_action('wp_ajax_wlsm-fetch-academic-report', array('WLSM_Staff_Examination', 'fetch_academic_report'));
add_action('wp_ajax_wlsm-delete-academic-report', array('WLSM_Staff_Examination', 'delete_academic_report'));

// Staff: Exam Admit Cards.
add_action('wp_ajax_wlsm-fetch-exam-admit-cards', array('WLSM_Staff_Examination', 'fetch_exam_admit_cards'));
add_action('wp_ajax_wlsm-print-exam-admit-card', array('WLSM_Staff_Examination', 'print_exam_admit_card'));
add_action('wp_ajax_wlsm-print-bulk-admit-cards', array('WLSM_Staff_General', 'print_admit_cards'));
add_action('wp_ajax_wlsm-generate-admit-cards', array('WLSM_Staff_Examination', 'generate_admit_cards'));
add_action('wp_ajax_wlsm-delete-exam-admit-card', array('WLSM_Staff_Examination', 'delete_admit_card'));
add_action('wp_ajax_wlsm-save-exam-admit-card', array('WLSM_Staff_Examination', 'save_admit_card'));

// Staff: Exam Results.
add_action('wp_ajax_wlsm-fetch-exam-results', array('WLSM_Staff_Examination', 'fetch_exam_results'));
add_action('wp_ajax_wlsm-save-exam-results', array('WLSM_Staff_Examination', 'save_exam_results'));
add_action('wp_ajax_wlsm-delete-exam-results', array('WLSM_Staff_Examination', 'delete_exam_results'));
add_action('wp_ajax_wlsm-print-exam-results', array('WLSM_Staff_Examination', 'print_exam_results'));
add_action('wp_ajax_wlsm-print-bulk-result', array('WLSM_Staff_Examination', 'bulk_print_result'));

// Staff: Bulk Import Exam Results.
add_action('wp_ajax_wlsm-exam-results-csv-export', array('WLSM_Staff_Export', 'exam_results_csv_export'));
add_action('wp_ajax_wlsm-bulk-import-exam-results', array('WLSM_Staff_Import', 'bulk_import_exam_results'));

// Staff: Bulk Import Attendance.
add_action('wp_ajax_wlsm-attendance-csv-export', array('WLSM_Staff_Export', 'attendance_csv_export'));
add_action('wp_ajax_wlsm-upload-attendance', array('WLSM_Staff_Import', 'bulk_import_attendance'));

// Staff: Exam Results Assessment.
add_action('wp_ajax_wlsm-get-results-assessment', array('WLSM_Staff_Examination', 'get_results_assessment'));
add_action('wp_ajax_wlsm-get-result-assessment', array('WLSM_Staff_Examination', 'get_result_assessment'));
add_action('wp_ajax_wlsm-get-result-subject-wise', array('WLSM_Staff_Examination', 'get_result_subject_wise'));
add_action('wp_ajax_wlsm-get-result-bulk', array('WLSM_Staff_Examination', 'get_result_bulk'));
add_action('wp_ajax_wlsm-get-academic-report', array('WLSM_Staff_Examination', 'get_academic_report'));
add_action('wp_ajax_wlsm-get-result-subject-wise-front', array('WLSM_Staff_Examination', 'result_subject_wise'));

// Staff: Study Materials.
add_action('wp_ajax_wlsm-fetch-study-materials', array('WLSM_Staff_Class', 'fetch_study_materials'));
add_action('wp_ajax_wlsm-save-study-material', array('WLSM_Staff_Class', 'save_study_material'));
add_action('wp_ajax_wlsm-delete-study-material', array('WLSM_Staff_Class', 'delete_study_material'));

// Staff: Homework.
add_action('wp_ajax_wlsm-fetch-homeworks', array('WLSM_Staff_Class', 'fetch_homeworks'));
add_action('wp_ajax_wlsm-fetch-student-homeworks', array('WLSM_Staff_Class', 'fetch_homeworks_submission'));
add_action('wp_ajax_wlsm-save-homework', array('WLSM_Staff_Class', 'save_homework'));
add_action('wp_ajax_wlsm-grade-homework', array('WLSM_Staff_Class', 'grade_homework'));
add_action('wp_ajax_wlsm-delete-homework', array('WLSM_Staff_Class', 'delete_homework'));

// Staff: Employees.
add_action('wp_ajax_wlsm-fetch-staff-employee', array('WLSM_Staff_General', 'fetch_employees'));
add_action('wp_ajax_wlsm-save-employee', array('WLSM_Staff_General', 'save_employee'));
add_action('wp_ajax_wlsm-delete-employee', array('WLSM_Staff_General', 'delete_employee'));
add_action('wp_ajax_wlsm-view-staff-attendance-report', array('WLSM_Staff_General', 'view_staff_attendance_report'));

// Staff: Settings.
add_action('wp_ajax_wlsm-save-school-general-settings', array('WLSM_Staff_General', 'save_school_general_settings'));
add_action('wp_ajax_wlsm-save-school-firebase-settings', array('WLSM_Staff_General', 'save_school_firebase_settings'));
add_action('wp_ajax_wlsm-save-school-email-carrier-settings', array('WLSM_Staff_General', 'save_school_email_carrier_settings'));
add_action('wp_ajax_wlsm-save-school-email-templates-settings', array('WLSM_Staff_General', 'save_school_email_templates_settings'));
add_action('wp_ajax_wlsm-save-school-notification-preferences-settings', array('WLSM_Staff_General', 'save_school_notification_preferences_settings'));
add_action('wp_ajax_wlsm-get-notification-stats', array('WLSM_Staff_Notification_Manager', 'get_notification_stats'));
add_action('wp_ajax_wlsm-clear-notification-queue', array('WLSM_Staff_Notification_Manager', 'clear_notification_queue'));
add_action('wp_ajax_wlsm-send-test-notification', array('WLSM_Staff_Notification_Manager', 'send_test_notification'));
add_action('wp_ajax_wlsm-debug-invoice-creation', array('WLSM_Staff_Accountant', 'debug_invoice_creation'));
add_action('wp_ajax_wlsm-send-test-email', array('WLSM_Staff_General', 'send_test_email'));
add_action('wp_ajax_wlsm-save-school-sms-carrier-settings', array('WLSM_Staff_General', 'save_school_sms_carrier_settings'));
add_action('wp_ajax_wlsm-save-school-sms-templates-settings', array('WLSM_Staff_General', 'save_school_sms_templates_settings'));
add_action('wp_ajax_wlsm-send-test-sms', array('WLSM_Staff_General', 'send_test_sms'));
add_action('wp_ajax_wlsm-save-school-payment-method-settings', array('WLSM_Staff_General', 'save_school_payment_method_settings'));
add_action('wp_ajax_wlsm-save-school-inquiry-settings', array('WLSM_Staff_General', 'save_school_inquiry_settings'));
add_action('wp_ajax_wlsm-save-school-registration-settings', array('WLSM_Staff_General', 'save_school_registration_settings'));

// Gender management AJAX handlers
add_action('wp_ajax_wlsm-add-gender-option', array('WLSM_Staff_General', 'add_gender_option'));
add_action('wp_ajax_wlsm-edit-gender-option', array('WLSM_Staff_General', 'edit_gender_option'));
add_action('wp_ajax_wlsm-delete-gender-option', array('WLSM_Staff_General', 'delete_gender_option'));
add_action('wp_ajax_wlsm-reorder-gender-options', array('WLSM_Staff_General', 'reorder_gender_options'));
add_action('wp_ajax_wlsm-save-school-dashboard-settings', array('WLSM_Staff_General', 'save_school_dashboard_settings'));
add_action('wp_ajax_wlsm-save-school-charts-settings', array('WLSM_Staff_General', 'save_school_charts_settings'));

// Educare Migration AJAX handlers
require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/educare-migration/inc/ajax.php';
add_action('wp_ajax_wlsm-educare-get-classes', array('WLSM_Educare_Migration_Ajax', 'get_classes'));
add_action('wp_ajax_wlsm-educare-get-count', array('WLSM_Educare_Migration_Ajax', 'get_count'));
add_action('wp_ajax_wlsm-educare-migrate-students', array('WLSM_Educare_Migration_Ajax', 'migrate_students'));
add_action('wp_ajax_wlsm-educare-preview-migration', array('WLSM_Educare_Migration_Ajax', 'preview_migration'));
add_action('wp_ajax_wlsm-save-school-zoom-settings', array('WLSM_Staff_General', 'save_school_zoom_settings'));
add_action('wp_ajax_wlsm-save-school-url-settings', array('WLSM_Staff_General', 'save_school_url_settings'));
add_action('wp_ajax_wlsm-save-school-logs-settings', array('WLSM_Staff_General', 'save_school_logs_settings'));
add_action('wp_ajax_wlsm-save-school-lessons-settings', array('WLSM_Staff_General', 'save_school_lessons_settings'));
add_action('wp_ajax_wlsm-save-school-library-settings', array('WLSM_Staff_General', 'save_school_library_settings'));
add_action('wp_ajax_wlsm-save-school-card-backgrounds-settings', array('WLSM_Staff_General', 'save_school_backgrounds_settings'));

// staff : invoice report
add_action('wp_ajax_wlsm-get-invoices-report', array('WLSM_Staff_Accountant', 'get_invoices_report'));
add_action('wp_ajax_wlsm-get-fees-total', array('WLSM_Staff_Accountant', 'get_invoices_report_total'));

add_action('wp_ajax_wlsm-filter-payments-by-method', array('WLSM_Staff_Accountant', 'get_payments_by_method'));

// Staff: Invoices.
add_action('wp_ajax_wlsm-get-invoices', array('WLSM_Staff_Accountant', 'get_invoices'));
add_action('wp_ajax_wlsm-save-invoice', array('WLSM_Staff_Accountant', 'save_invoice'));
add_action('wp_ajax_wlsm-delete-invoice', array('WLSM_Staff_Accountant', 'delete_invoice'));
add_action('wp_ajax_wlsm-print-invoice', array('WLSM_Staff_Accountant', 'print_invoice'));
add_action('wp_ajax_wlsm-send-invoice-email', array('WLSM_Staff_Accountant', 'send_invoice_email'));
add_action('wp_ajax_wlsm-list-family-reminders', array('WLSM_Staff_Accountant', 'list_family_reminders'));
add_action('wp_ajax_wlsm-preview-family-reminder', array('WLSM_Staff_Accountant', 'preview_family_reminder'));
add_action('wp_ajax_wlsm-preview-student-reminder', array('WLSM_Staff_Accountant', 'preview_student_reminder'));
add_action('wp_ajax_wlsm-send-family-reminder', array('WLSM_Staff_Accountant', 'send_family_reminder'));
add_action('wp_ajax_wlsm-send-student-reminder', array('WLSM_Staff_Accountant', 'send_student_reminder'));
add_action('wp_ajax_wlsm-send-bulk-family-reminders', array('WLSM_Staff_Accountant', 'send_bulk_family_reminders'));
add_action('wp_ajax_wlsm-save-consolidated-fee-reminder-template', array('WLSM_Staff_Accountant', 'save_consolidated_fee_reminder_template'));
add_action('wp_ajax_wlsm-list-invoice-email-families', array('WLSM_Staff_Accountant', 'list_invoice_email_families'));
add_action('wp_ajax_wlsm-preview-invoice-email-family', array('WLSM_Staff_Accountant', 'preview_invoice_email_family'));
add_action('wp_ajax_wlsm-preview-invoice-email-student', array('WLSM_Staff_Accountant', 'preview_invoice_email_student'));
add_action('wp_ajax_wlsm-send-invoice-email-family', array('WLSM_Staff_Accountant', 'send_invoice_email_family'));
add_action('wp_ajax_wlsm-send-invoice-email-student', array('WLSM_Staff_Accountant', 'send_invoice_email_student'));
add_action('wp_ajax_wlsm-send-bulk-invoice-emails', array('WLSM_Staff_Accountant', 'send_bulk_invoice_emails'));
add_action('wp_ajax_wlsm-save-invoice-email-template', array('WLSM_Staff_Accountant', 'save_invoice_email_template'));
add_action('wp_ajax_wlsm-list-receipt-email-families', array('WLSM_Staff_Accountant', 'list_receipt_email_families'));
add_action('wp_ajax_wlsm-preview-receipt-email-family', array('WLSM_Staff_Accountant', 'preview_receipt_email_family'));
add_action('wp_ajax_wlsm-preview-receipt-email-student', array('WLSM_Staff_Accountant', 'preview_receipt_email_student'));
add_action('wp_ajax_wlsm-send-receipt-email-family', array('WLSM_Staff_Accountant', 'send_receipt_email_family'));
add_action('wp_ajax_wlsm-send-receipt-email-student', array('WLSM_Staff_Accountant', 'send_receipt_email_student'));
add_action('wp_ajax_wlsm-send-bulk-receipt-emails', array('WLSM_Staff_Accountant', 'send_bulk_receipt_emails'));
add_action('wp_ajax_wlsm-print-bulk-invoices', array('WLSM_Staff_Accountant', 'print_bulk_invoices'));
add_action('wp_ajax_wlsm-print-invoice-fee-structure', array('WLSM_Staff_Accountant', 'print_invoice_fee_structure'));
add_action('wp_ajax_wlsm-invoice-auto-generate', array('WLSM_Staff_Accountant', 'invoice_fee_auto_generate'));
add_action('wp_ajax_wlsm-recalculate-invoice-with-concession', array('WLSM_Staff_Accountant', 'recalculate_invoice_with_concession'));

// Staff: Invoice Payments.
add_action('wp_ajax_wlsm-fetch-invoice-payments', array('WLSM_Staff_Accountant', 'fetch_invoice_payments'));
add_action('wp_ajax_wlsm-send-payment-receipt', array('WLSM_Staff_Accountant', 'send_payment_receipt'));
add_action('wp_ajax_wlsm-collect-invoice-payment', array('WLSM_Staff_Accountant', 'collect_invoice_payment'));
add_action('wp_ajax_wlsm-delete-invoice-payment', array('WLSM_Staff_Accountant', 'delete_invoice_payment'));
add_action('wp_ajax_wlsm-print-invoice-payment', array('WLSM_Staff_Accountant', 'print_payment'));

// Staff: Payments.
add_action('wp_ajax_wlsm-fetch-pending-payments', array('WLSM_Staff_Accountant', 'fetch_pending_payments'));
add_action('wp_ajax_wlsm-delete-pending-payment', array('WLSM_Staff_Accountant', 'delete_pending_payment'));
add_action('wp_ajax_wlsm-approve-pending-payment', array('WLSM_Staff_Accountant', 'approve_pending_payment'));
add_action('wp_ajax_wlsm-fetch-payments', array('WLSM_Staff_Accountant', 'fetch_payments'));
add_action('wp_ajax_wlsm-delete-payment', array('WLSM_Staff_Accountant', 'delete_payment'));
add_action('wp_ajax_wlsm-view-payment-note', array('WLSM_Staff_Accountant', 'view_payment_note'));

// Staff: Fee Cleanup.
add_action('wp_ajax_wlsm-cleanup-orphaned-fees', array('WLSM_Staff_Accountant', 'cleanup_orphaned_fees'));
add_action('wp_ajax_wlsm-get-orphaned-fees-count', array('WLSM_Staff_Accountant', 'get_orphaned_fees_count'));

// Staff: Expenses.
add_action('wp_ajax_wlsm-fetch-expense-categories', array('WLSM_Staff_Accountant', 'fetch_expense_categories'));
add_action('wp_ajax_wlsm-save-expense-category', array('WLSM_Staff_Accountant', 'save_expense_category'));
add_action('wp_ajax_wlsm-delete-expense-category', array('WLSM_Staff_Accountant', 'delete_expense_category'));
add_action('wp_ajax_wlsm-fetch-expenses', array('WLSM_Staff_Accountant', 'fetch_expenses'));
add_action('wp_ajax_wlsm-save-expense', array('WLSM_Staff_Accountant', 'save_expense'));
add_action('wp_ajax_wlsm-delete-expense', array('WLSM_Staff_Accountant', 'delete_expense'));
add_action('wp_ajax_wlsm-print-expense', array('WLSM_Staff_Accountant', 'print_expense'));
add_action('wp_ajax_wlsm-view-expense-note', array('WLSM_Staff_Accountant', 'view_expense_note'));

// Staff: Donation.
add_action('wp_ajax_wlsm-fetch-income-categories', array('WLSM_Staff_Accountant', 'fetch_income_categories'));
add_action('wp_ajax_wlsm-save-income-category', array('WLSM_Staff_Accountant', 'save_income_category'));
add_action('wp_ajax_wlsm-delete-income-category', array('WLSM_Staff_Accountant', 'delete_income_category'));
add_action('wp_ajax_wlsm-fetch-income', array('WLSM_Staff_Accountant', 'fetch_income'));
add_action('wp_ajax_wlsm-save-income', array('WLSM_Staff_Accountant', 'save_income'));
add_action('wp_ajax_wlsm-delete-income', array('WLSM_Staff_Accountant', 'delete_income'));
add_action('wp_ajax_wlsm-print-income', array('WLSM_Staff_Accountant', 'print_income'));
add_action('wp_ajax_wlsm-view-income-note', array('WLSM_Staff_Accountant', 'view_income_note'));

// Staff: Fee Types.
add_action('wp_ajax_wlsm-fetch-fees', array('WLSM_Staff_Accountant', 'fetch_fees'));
add_action('wp_ajax_wlsm-save-fee', array('WLSM_Staff_Accountant', 'save_fee'));
add_action('wp_ajax_wlsm-delete-fee', array('WLSM_Staff_Accountant', 'delete_fee'));

// Staff: Concession Types.
add_action('wp_ajax_wlsm-fetch-concession-types', array('WLSM_Staff_Accountant', 'fetch_concession_types'));
add_action('wp_ajax_wlsm-save-concession', array('WLSM_Staff_Accountant', 'save_concession'));
add_action('wp_ajax_wlsm-delete-concession', array('WLSM_Staff_Accountant', 'delete_concession'));
add_action('wp_ajax_wlsm-get-class-fee-types', array('WLSM_Staff_Accountant', 'get_class_fee_types'));
add_action('wp_ajax_wlsm-get-concession-fee-types', array('WLSM_Staff_Accountant', 'get_concession_fee_types'));

// Staff: Students Concession.
add_action('wp_ajax_wlsm-fetch-students-concession', array('WLSM_Staff_Accountant', 'fetch_students_concession'));
add_action('wp_ajax_wlsm-edit-student-concession', array('WLSM_Staff_Accountant', 'edit_student_concession'));
add_action('wp_ajax_wlsm-bulk-search-students-concession', array('WLSM_Staff_Accountant', 'bulk_search_students_concession'));
add_action('wp_ajax_wlsm-bulk-concession-assignment', array('WLSM_Staff_Accountant', 'bulk_concession_assignment'));


// Staff: Library.
add_action('wp_ajax_wlsm-fetch-books', array('WLSM_Staff_Library', 'fetch_books'));
add_action('wp_ajax_wlsm-save-book', array('WLSM_Staff_Library', 'save_book'));
add_action('wp_ajax_wlsm-delete-book', array('WLSM_Staff_Library', 'delete_book'));
add_action('wp_ajax_wlsm-issue-book', array('WLSM_Staff_Library', 'issue_book'));
add_action('wp_ajax_wlsm-manage-issue-book-students', array('WLSM_Staff_Library', 'manage_issue_book_students'));
add_action('wp_ajax_wlsm-fetch-books-issued', array('WLSM_Staff_Library', 'fetch_books_issued'));
add_action('wp_ajax_wlsm-delete-book-issued', array('WLSM_Staff_Library', 'delete_book_issued'));
add_action('wp_ajax_wlsm-mark-book-as-returned', array('WLSM_Staff_Library', 'mark_book_as_returned'));
add_action('wp_ajax_wlsm-renew-book', array('WLSM_Staff_Library', 'renew_book'));
add_action('wp_ajax_wlsm-mark-book-lost-or-damaged', array('WLSM_Staff_Library', 'mark_book_lost_or_damaged'));
add_action('wp_ajax_wlsm-send-library-due-reminders', array('WLSM_Staff_Library', 'send_library_due_reminders'));
add_action('wp_ajax_wlsm-fetch-library-cards', array('WLSM_Staff_Library', 'fetch_library_cards'));
add_action('wp_ajax_wlsm-manage-library-cards', array('WLSM_Staff_Library', 'manage_library_cards'));
add_action('wp_ajax_wlsm-issue-library-cards', array('WLSM_Staff_Library', 'issue_library_cards'));
add_action('wp_ajax_wlsm-delete-library-card', array('WLSM_Staff_Library', 'delete_library_card'));
add_action('wp_ajax_wlsm-print-library-card', array('WLSM_Staff_Library', 'print_library_card'));
add_action('wp_ajax_wlsm-view-library-card', array('WLSM_Staff_Library', 'view_library_card'));

// Staff: Inventory.
add_action('wp_ajax_wlsm-fetch-inv-categories', array('WLSM_Staff_Inventory', 'fetch_categories'));
add_action('wp_ajax_wlsm-save-inv-category', array('WLSM_Staff_Inventory', 'save_category'));
add_action('wp_ajax_wlsm-delete-inv-category', array('WLSM_Staff_Inventory', 'delete_category'));
add_action('wp_ajax_wlsm-fetch-inv-suppliers', array('WLSM_Staff_Inventory', 'fetch_suppliers'));
add_action('wp_ajax_wlsm-save-inv-supplier', array('WLSM_Staff_Inventory', 'save_supplier'));
add_action('wp_ajax_wlsm-delete-inv-supplier', array('WLSM_Staff_Inventory', 'delete_supplier'));
add_action('wp_ajax_wlsm-fetch-inv-stores', array('WLSM_Staff_Inventory', 'fetch_stores'));
add_action('wp_ajax_wlsm-save-inv-store', array('WLSM_Staff_Inventory', 'save_store'));
add_action('wp_ajax_wlsm-delete-inv-store', array('WLSM_Staff_Inventory', 'delete_store'));
add_action('wp_ajax_wlsm-fetch-inv-items', array('WLSM_Staff_Inventory', 'fetch_items'));
add_action('wp_ajax_wlsm-save-inv-item', array('WLSM_Staff_Inventory', 'save_item'));
add_action('wp_ajax_wlsm-delete-inv-item', array('WLSM_Staff_Inventory', 'delete_item'));
add_action('wp_ajax_wlsm-fetch-inv-assets', array('WLSM_Staff_Inventory', 'fetch_assets'));
add_action('wp_ajax_wlsm-save-inv-asset', array('WLSM_Staff_Inventory', 'save_asset'));
add_action('wp_ajax_wlsm-delete-inv-asset', array('WLSM_Staff_Inventory', 'delete_asset'));
add_action('wp_ajax_wlsm-dispose-inv-asset', array('WLSM_Staff_Inventory', 'dispose_asset'));
add_action('wp_ajax_wlsm-fetch-inv-po', array('WLSM_Staff_Inventory', 'fetch_purchase_orders'));
add_action('wp_ajax_wlsm-save-inv-po', array('WLSM_Staff_Inventory', 'save_purchase_order'));
add_action('wp_ajax_wlsm-approve-inv-po', array('WLSM_Staff_Inventory', 'approve_purchase_order'));
add_action('wp_ajax_wlsm-cancel-inv-po', array('WLSM_Staff_Inventory', 'cancel_purchase_order'));
add_action('wp_ajax_wlsm-fetch-inv-gr', array('WLSM_Staff_Inventory', 'fetch_goods_receipts'));
add_action('wp_ajax_wlsm-save-inv-gr', array('WLSM_Staff_Inventory', 'receive_goods'));
add_action('wp_ajax_wlsm-fetch-inv-transfers', array('WLSM_Staff_Inventory', 'fetch_transfers'));
add_action('wp_ajax_wlsm-save-inv-transfer', array('WLSM_Staff_Inventory', 'save_transfer'));
add_action('wp_ajax_wlsm-fetch-inv-adjustments', array('WLSM_Staff_Inventory', 'fetch_adjustments'));
add_action('wp_ajax_wlsm-save-inv-adjustment', array('WLSM_Staff_Inventory', 'save_adjustment'));
add_action('wp_ajax_wlsm-fetch-inv-issues', array('WLSM_Staff_Inventory', 'fetch_issues'));
add_action('wp_ajax_wlsm-save-inv-issue', array('WLSM_Staff_Inventory', 'save_issue'));
add_action('wp_ajax_wlsm-return-inv-issue', array('WLSM_Staff_Inventory', 'return_issue'));
add_action('wp_ajax_wlsm-fetch-inv-sales', array('WLSM_Staff_Inventory', 'fetch_store_sales'));
add_action('wp_ajax_wlsm-save-inv-sale', array('WLSM_Staff_Inventory', 'save_store_sale'));
add_action('wp_ajax_wlsm-fetch-inv-assignments', array('WLSM_Staff_Inventory', 'fetch_asset_assignments'));
add_action('wp_ajax_wlsm-save-inv-assignment', array('WLSM_Staff_Inventory', 'save_asset_assignment'));
add_action('wp_ajax_wlsm-return-inv-assignment', array('WLSM_Staff_Inventory', 'return_asset_assignment'));
add_action('wp_ajax_wlsm-fetch-inv-maintenance', array('WLSM_Staff_Inventory', 'fetch_maintenance'));
add_action('wp_ajax_wlsm-save-inv-maintenance', array('WLSM_Staff_Inventory', 'save_maintenance'));
add_action('wp_ajax_wlsm-delete-inv-maintenance', array('WLSM_Staff_Inventory', 'delete_maintenance'));
add_action('wp_ajax_wlsm-save-school-inventory-settings', array('WLSM_Staff_Inventory', 'save_inventory_settings'));
add_action('wp_ajax_wlsm-seed-inventory-data', array('WLSM_Staff_Inventory', 'seed_inventory_data'));
add_action('wp_ajax_wlsm-fetch-inv-report-stock', array('WLSM_Staff_Inventory', 'fetch_report_stock'));
add_action('wp_ajax_wlsm-fetch-inv-report-movements', array('WLSM_Staff_Inventory', 'fetch_report_movements'));
add_action('wp_ajax_wlsm-fetch-inv-report-low-stock', array('WLSM_Staff_Inventory', 'fetch_report_low_stock'));

// Staff: Transport.
add_action('wp_ajax_wlsm-fetch-vehicles', array('WLSM_Staff_Transport', 'fetch_vehicles'));
add_action('wp_ajax_wlsm-save-vehicle', array('WLSM_Staff_Transport', 'save_vehicle'));
add_action('wp_ajax_wlsm-delete-vehicle', array('WLSM_Staff_Transport', 'delete_vehicle'));
add_action('wp_ajax_wlsm-fetch-routes', array('WLSM_Staff_Transport', 'fetch_routes'));
add_action('wp_ajax_wlsm-save-route', array('WLSM_Staff_Transport', 'save_route'));
add_action('wp_ajax_wlsm-delete-route', array('WLSM_Staff_Transport', 'delete_route'));
add_action('wp_ajax_wlsm-get-transport-report', array('WLSM_Staff_Transport', 'get_transport_report'));

// Staff: Logs.
add_action('wp_ajax_wlsm-fetch-logs', array('WLSM_Staff_General', 'fetch_logs'));

// Staff: Leave Request.
add_action('wp_ajax_wlsm-fetch-staff-leave-requests', array('WLSM_Staff_General', 'fetch_staff_leave_requests'));
add_action('wp_ajax_wlsm-submit-staff-leave-request', array('WLSM_Staff_General', 'submit_staff_leave_request'));

// Staff: Student Leaves.
add_action('wp_ajax_wlsm-fetch-student-leaves', array('WLSM_Staff_Class', 'fetch_student_leaves'));
add_action('wp_ajax_wlsm-save-student-leave', array('WLSM_Staff_Class', 'save_student_leave'));
add_action('wp_ajax_wlsm-delete-student-leave', array('WLSM_Staff_Class', 'delete_student_leave'));

// Staff: Student Activity.
add_action('wp_ajax_wlsm-fetch-student-activity', array('WLSM_Staff_Class', 'fetch_student_activity'));
add_action('wp_ajax_wlsm-save-student-activity', array('WLSM_Staff_Class', 'save_student_activity'));
add_action('wp_ajax_wlsm-delete-student-activity', array('WLSM_Staff_Class', 'delete_student_activity'));

// Staff: Employees Leaves.
add_action('wp_ajax_wlsm-fetch-staff-leaves', array('WLSM_Staff_General', 'fetch_staff_leaves'));
add_action('wp_ajax_wlsm-save-staff-leave', array('WLSM_Staff_General', 'save_staff_leave'));
add_action('wp_ajax_wlsm-delete-staff-leave', array('WLSM_Staff_General', 'delete_staff_leave'));

// Staff: Dashboard.
add_action('wp_ajax_wlsm-fetch-stats-payments', array('WLSM_Staff_General', 'fetch_stats_payments'));

// Staff: Dashboard - Charts.
add_action('wp_ajax_wlsm-fetch-monthly-admissions', array('WLSM_Staff_Chart', 'fetch_monthly_admissions'));
add_action('wp_ajax_wlsm-fetch-monthly-payments', array('WLSM_Staff_Chart', 'fetch_monthly_payments'));
add_action('wp_ajax_wlsm-fetch-monthly-income-expense', array('WLSM_Staff_Chart', 'fetch_monthly_income_expense'));
add_action('wp_ajax_wlsm-fetch-accounting-payment-expense', array('WLSM_Staff_Chart', 'fetch_accounting_payment_expense'));

// Staff: Accounting Stats.
add_action('wp_ajax_wlsm-fetch-accounting-stats', array('WLSM_Staff_Accountant', 'fetch_accounting_stats'));

// Staff: Export.
add_action('wp_ajax_wlsm-export-staff-students-table', array('WLSM_Staff_Export', 'export_staff_students_table'));
add_action('wp_ajax_wlsm-export-staff-inquiries-table', array('WLSM_Staff_Export', 'export_staff_inquiries_table'));
add_action('wp_ajax_wlsm-export-staff-invoices-table', array('WLSM_Staff_Export', 'export_staff_invoices_table'));
add_action('wp_ajax_wlsm-export-staff-expenses-table', array('WLSM_Staff_Export', 'export_staff_expenses_table'));
add_action('wp_ajax_wlsm-export-staff-income-table', array('WLSM_Staff_Export', 'export_staff_income_table'));
add_action('wp_ajax_wlsm-export-staff-event-participants-table', array('WLSM_Staff_Export', 'export_staff_event_participants_table'));
add_action('wp_ajax_wlsm-export-staff-payments-table', array('WLSM_Staff_Export', 'export_staff_payments_table'));

// Staff: General Actions.
add_action('wp_ajax_wlsm-get-class-sections', array('WLSM_Staff_General', 'get_class_sections'));
add_action('wp_ajax_wlsm-get-class-concessions', array('WLSM_Staff_General', 'get_class_concessions'));
add_action('wp_ajax_wlsm-get-fresh-nonce', array('WLSM_Staff_General', 'get_fresh_nonce'));
add_action('wp_ajax_wlsm-get-section-students', array('WLSM_Staff_General', 'get_section_students'));
add_action('wp_ajax_wlsm-get-school-classes', array('WLSM_Staff_General', 'get_school_classes'));
add_action('wp_ajax_wlsm-get-school-class-sections', array('WLSM_Staff_General', 'get_school_class_sections'));
add_action('wp_ajax_wlsm-get-class-subjects', array('WLSM_Staff_General', 'get_class_subjects'));
add_action('wp_ajax_wlsm-get-class-chapter', array('WLSM_Staff_General', 'get_class_chapter'));
add_action('wp_ajax_wlsm-get-subject-teachers', array('WLSM_Staff_General', 'get_subject_teachers'));
add_action('wp_ajax_wlsm-get-students-subjects', array('WLSM_Staff_General', 'get_students_subjects'));

// Fee type get for students_page_url
add_action('wp_ajax_wlsm-get-fee-type', array('WLSM_Staff_General', 'get_fee_type'));
add_action('wp_ajax_wlsm-get-student-concession', array('WLSM_Staff_General', 'get_student_concession'));

// Staff: Hostel.
add_action('wp_ajax_wlsm-fetch-hostels', array('WLSM_Staff_Transport', 'fetch_hostels'));
add_action('wp_ajax_wlsm-save-hostel', array('WLSM_Staff_Transport', 'save_hostel'));
add_action('wp_ajax_wlsm-delete-hostel', array('WLSM_Staff_Transport', 'delete_hostel'));

// staff: room
add_action('wp_ajax_wlsm-fetch-rooms', array('WLSM_Staff_Transport', 'fetch_rooms'));
add_action('wp_ajax_wlsm-save-room', array('WLSM_Staff_Transport', 'save_room'));
add_action('wp_ajax_wlsm-delete-room', array('WLSM_Staff_Transport', 'delete_room'));
add_action('wp_ajax_wlsm-save-boarding', array('WLSM_Staff_Transport', 'save_boarding'));
add_action('wp_ajax_wlsm-save-leave-type', array('WLSM_Staff_General', 'save_leave_type'));
add_action('wp_ajax_wlsm-save-hostel-visitor', array('WLSM_Staff_Transport', 'save_hostel_visitor'));

// Staff: beds
add_action('wp_ajax_wlsm-fetch-beds', array('WLSM_Staff_Transport', 'fetch_beds'));
add_action('wp_ajax_wlsm-save-bed', array('WLSM_Staff_Transport', 'save_bed'));
add_action('wp_ajax_wlsm-delete-bed', array('WLSM_Staff_Transport', 'delete_bed'));

// Staff: route stops
add_action('wp_ajax_wlsm-fetch-stops', array('WLSM_Staff_Transport', 'fetch_stops'));
add_action('wp_ajax_wlsm-save-stop', array('WLSM_Staff_Transport', 'save_stop'));
add_action('wp_ajax_wlsm-delete-stop', array('WLSM_Staff_Transport', 'delete_stop'));

// Lecture.
add_action('wp_ajax_wlsm-fetch-lecture', array('WLSM_Lecture', 'fetch_lecture'));
add_action('wp_ajax_wlsm-save-lecture', array('WLSM_Lecture', 'save_lecture'));
add_action('wp_ajax_wlsm-delete-lecture', array('WLSM_Lecture', 'delete_lecture'));

add_action('wp_ajax_wlsm-fetch-chapter', array('WLSM_Lecture', 'fetch_chapter'));
add_action('wp_ajax_wlsm-save-chapter', array('WLSM_Lecture', 'save_chapter'));
add_action('wp_ajax_wlsm-delete-chapter', array('WLSM_Lecture', 'delete_chapter'));

// Tickets.
add_action('wp_ajax_wlsm-fetch-tickets', array('WLSM_Tickets', 'fetch_tickets'));
add_action('wp_ajax_wlsm-save-ticket', array('WLSM_Tickets', 'save_ticket'));
add_action('wp_ajax_wlsm-delete-ticket', array('WLSM_Tickets', 'delete_ticket'));
add_action('wp_ajax_wlsm-fetch-ticket-categories', array('WLSM_Tickets', 'fetch_ticket_categories'));
add_action('wp_ajax_wlsm-save-ticket-category', array('WLSM_Tickets', 'save_ticket_category'));
add_action('wp_ajax_wlsm-delete-ticket-category', array('WLSM_Tickets', 'delete_ticket_category'));
add_action('wp_ajax_wlsm-add-ticket-reply', array('WLSM_Tickets', 'add_reply'));

// Bulk Action.
add_action('wp_ajax_wlsm-bulk-action', array('WLSM_Bulk_Action', 'bulk_action'));

// Examination class subjects fetch Action.
add_action('wp_ajax_wlsm-get-class-exam-subjects', array('WLSM_Staff_General', 'get_class_subjects_exam'));
add_action('wp_ajax_wlsm-get-class-exams', array('WLSM_Staff_General', 'get_class_exams'));
add_action('wp_ajax_wlsm-get-class-admit-card-exams', array('WLSM_Staff_General', 'get_class_admit_card_exams'));
add_action('wp_ajax_wlsm-get-class-result-exams', array('WLSM_Staff_General', 'get_class_result_exams'));

// zoom api settings
add_action('show_user_profile', 'extra_user_profile_fields');
add_action('edit_user_profile', 'extra_user_profile_fields');

function extra_user_profile_fields($user)
{ ?>
    <h3><?php _e("Zoom API Settings", "blank"); ?></h3>

    <table class="form-table">
        <tr>
            <th><label for="redirect_url"><?php _e("Redirect URI"); ?></label></th>
            <td>
                <input type="text" name="redirect_url" id="redirect_url" value="<?php echo esc_attr(get_the_author_meta('redirect_url', $user->ID)); ?>" class="regular-text" /><br />
                <span class="description"><?php _e("Please enter your API KEY."); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="api_key"><?php _e("API KEY"); ?></label></th>
            <td>
                <input type="text" name="api_key" id="api_key" value="<?php echo esc_attr(get_the_author_meta('api_key', $user->ID)); ?>" class="regular-text" /><br />
                <span class="description"><?php _e("Please enter your API KEY."); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="api_secret"><?php _e("API SECRET"); ?></label></th>
            <td>
                <input type="text" name="api_secret" id="api_secret" value="<?php echo esc_attr(get_the_author_meta('api_secret', $user->ID)); ?>" class="regular-text" /><br />
                <span class="description"><?php _e("Please enter your api secret."); ?></span>
            </td>
            <h5><?php esc_html_e('Accessing your Zoom API Key & Secret', 'school-management'); ?></h5>
            <p>
                <?php esc_html_e('To access the API Key and Secret, Create a oauth App on the Marketplace. After providing basic information about your app, locate your API Key and Secret in the App Credentials page.', 'school-management'); ?>
                <a target="_blank" href="https://developers.zoom.us/docs/integrations/"><?php esc_html_e('Click here for more information', 'school-management'); ?></a>
            </p>
        </tr>
    </table>
<?php }

add_action('personal_options_update', 'save_extra_user_profile_fields');
add_action('edit_user_profile_update', 'save_extra_user_profile_fields');

function save_extra_user_profile_fields($user_id)
{
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }
    update_user_meta($user_id, 'api_key', $_POST['api_key']);
    update_user_meta($user_id, 'api_secret', $_POST['api_secret']);
    update_user_meta($user_id, 'redirect_url', $_POST['redirect_url']);
}

// Ensure administrators have the capability
function wlsm_ensure_admin_capabilities()
{
    $admin_role = get_role('administrator');
    if ($admin_role) {
        $admin_role->add_cap('manage_school_management');
    }
}
add_action('admin_init', 'wlsm_ensure_admin_capabilities');

// Database migration: Add term column to fees table if it doesn't exist
function wlsm_migrate_add_term_column()
{
    global $wpdb;
    
    // Check if term column exists in wlsm_fees table
    $row = $wpdb->get_results("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = '" . WLSM_FEES . "' AND COLUMN_NAME = 'term'");
    if (empty($row)) {
        $wpdb->query("ALTER TABLE " . WLSM_FEES . " ADD term varchar(30) DEFAULT NULL");
    }
    
    // Check if term column exists in wlsm_student_fees table
    $row = $wpdb->get_results("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = '" . WLSM_STUDENT_FEES . "' AND COLUMN_NAME = 'term'");
    if (empty($row)) {
        $wpdb->query("ALTER TABLE " . WLSM_STUDENT_FEES . " ADD term varchar(30) DEFAULT NULL");
    }

    // Check if session_id column exists in wlsm_fees table.
    $row = $wpdb->get_results("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = '" . WLSM_FEES . "' AND COLUMN_NAME = 'session_id'");
    if (empty($row)) {
        $wpdb->query("ALTER TABLE " . WLSM_FEES . " ADD session_id bigint(20) UNSIGNED DEFAULT NULL");
    }
}
add_action('admin_init', 'wlsm_migrate_add_term_column');

function wlsm_migrate_books_issued_circulation_columns() {
	global $wpdb;

	$table = WLSM_BOOKS_ISSUED;
	$columns = array(
		'issued_by'       => "ALTER TABLE {$table} ADD issued_by bigint(20) UNSIGNED DEFAULT NULL",
		'returned_by'     => "ALTER TABLE {$table} ADD returned_by bigint(20) UNSIGNED DEFAULT NULL",
		'renewal_count'   => "ALTER TABLE {$table} ADD renewal_count smallint(4) UNSIGNED DEFAULT 0",
		'status'          => "ALTER TABLE {$table} ADD status varchar(20) DEFAULT 'issued'",
		'notes'           => "ALTER TABLE {$table} ADD notes text DEFAULT NULL",
		'fine_amount'     => "ALTER TABLE {$table} ADD fine_amount decimal(12,2) UNSIGNED DEFAULT NULL",
		'fine_invoice_id' => "ALTER TABLE {$table} ADD fine_invoice_id bigint(20) UNSIGNED DEFAULT NULL",
		'book_copy_id'    => "ALTER TABLE {$table} ADD book_copy_id bigint(20) UNSIGNED DEFAULT NULL",
		'voided_at'       => "ALTER TABLE {$table} ADD voided_at timestamp NULL DEFAULT NULL",
		'voided_by'       => "ALTER TABLE {$table} ADD voided_by bigint(20) UNSIGNED DEFAULT NULL",
	);

	foreach ( $columns as $column => $sql ) {
		$exists = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = %s",
				DB_NAME,
				$table,
				$column
			)
		);
		if ( empty( $exists ) ) {
			$wpdb->query( $sql );
		}
	}

	// Backfill status for existing rows.
	$wpdb->query( "UPDATE {$table} SET status = 'returned' WHERE returned_at IS NOT NULL AND (status IS NULL OR status = '' OR status = 'issued')" );
	$wpdb->query( "UPDATE {$table} SET status = 'issued' WHERE returned_at IS NULL AND (status IS NULL OR status = '')" );
}
add_action( 'admin_init', 'wlsm_migrate_books_issued_circulation_columns' );

function wlsm_schedule_library_due_reminders_cron() {
	if ( ! wp_next_scheduled( 'wlsm_library_due_reminders_cron' ) ) {
		wp_schedule_event( time(), 'daily', 'wlsm_library_due_reminders_cron' );
	}
}
add_action( 'init', 'wlsm_schedule_library_due_reminders_cron' );

function wlsm_run_library_due_reminders_cron() {
	global $wpdb;
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Setting.php';
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Library.php';
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_SMS.php';
	require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Config.php';

	$schools = $wpdb->get_results( 'SELECT ID, label FROM ' . WLSM_SCHOOLS );
	if ( ! $schools ) {
		return;
	}

	foreach ( $schools as $school ) {
		$policies = WLSM_M_Staff_Library::get_library_policies( $school->ID );
		if ( empty( $policies['send_due_reminders'] ) ) {
			continue;
		}
		$days_before = absint( $policies['reminder_days_before'] );
		$target_date = date( 'Y-m-d', strtotime( '+' . $days_before . ' days', current_time( 'timestamp' ) ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bki.ID, bki.return_date, bk.title, sr.name as student_name, sr.email, sr.phone FROM ' . WLSM_BOOKS_ISSUED . ' as bki
				JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id
				WHERE bk.school_id = %d AND bki.return_date = %s AND ' . WLSM_M_Staff_Library::pending_issue_where( 'bki' ),
				$school->ID,
				$target_date
			)
		);

		foreach ( $rows as $row ) {
			$subject = sprintf( __( 'Library book due reminder: %s', 'school-management' ), $row->title );
			$body = sprintf(
				__( "Dear %1\$s,\n\nThis is a reminder that the book \"%2\$s\" is due on %3\$s.\n\nRegards,\n%4\$s", 'school-management' ),
				$row->student_name,
				$row->title,
				WLSM_Config::get_date_text( $row->return_date ),
				$school->label
			);
			if ( ! empty( $row->email ) ) {
				WLSM_Email::send_email( $school->ID, $row->email, $subject, nl2br( esc_html( $body ) ), $row->student_name );
			}
			if ( ! empty( $row->phone ) ) {
				WLSM_SMS::send_sms( $school->ID, $row->phone, $body, '' );
			}
		}
	}
}
add_action( 'wlsm_library_due_reminders_cron', 'wlsm_run_library_due_reminders_cron' );

// Use this function to assign capabilities to specific users
function wlsm_assign_capability_to_users()
{
    // Example: Add specific user IDs here
    $user_ids = []; // Replace with actual user IDs // for demo  ---- add 2
    WLSM_Helper::assign_school_management_capability($user_ids);
    // Remove capability from users
    // WLSM_Helper::remove_school_management_capability(20);
}
add_action('init', 'wlsm_assign_capability_to_users');

// Setup Wizard.
add_action('wp_ajax_wlsm-setup-wizard-subjects', array('WLSM_Setup_Wizard', 'handle_subjects_step'));
add_action('wp_ajax_wlsm-setup-wizard-student-types', array('WLSM_Setup_Wizard', 'handle_student_types_step'));
add_action('wp_ajax_wlsm-setup-wizard-fee-types', array('WLSM_Setup_Wizard', 'handle_fee_types_step'));
add_action('wp_ajax_wlsm-setup-wizard-general-settings', array('WLSM_Setup_Wizard', 'handle_general_settings_step'));
add_action('wp_ajax_wlsm-setup-wizard-registration-settings', array('WLSM_Setup_Wizard', 'handle_registration_settings_step'));
add_action('wp_ajax_wlsm-setup-wizard-complete', array('WLSM_Setup_Wizard', 'handle_complete_step'));

// Public AJAX actions for BigBlueButton
add_action('wp_ajax_wlsm-student-bbb-join', array('WLSM_P_General', 'student_bbb_join_meeting'));
add_action('wp_ajax_nopriv_wlsm-student-bbb-join', array('WLSM_P_General', 'student_bbb_join_meeting'));
