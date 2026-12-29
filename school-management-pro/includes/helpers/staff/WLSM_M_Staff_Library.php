<?php
defined( 'ABSPATH' ) || die();

class WLSM_M_Staff_Library {
	public static function get_books_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_BOOKS );
	}

	public static function get_books_issued_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_BOOKS_ISSUED );
	}

	public static function get_library_cards_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_LIBRARY_CARDS );
	}

	public static function get_library_policies( $school_id ) {
		return WLSM_M_Setting::get_settings_library( $school_id );
	}

	public static function pending_issue_where( $alias = 'bki' ) {
		return ' ( ' . $alias . '.returned_at IS NULL AND ( ' . $alias . '.status IS NULL OR ' . $alias . ".status = '' OR " . $alias . ".status = 'issued' ) ) ";
	}

	public static function fetch_book_query($school_id) {
		$query = 'SELECT bk.ID, bk.title, bk.author, bk.subject, bk.rack_number, bk.book_number, bk.isbn_number, bk.price, bk.quantity FROM ' . WLSM_BOOKS . ' as bk WHERE bk.school_id = ' . absint($school_id);
		return $query;
	}

	public static function fetch_book_query_issued( $book_id) {
		$query = 'SELECT bki.quantity as book_issued, bki.book_id, bki.returned_at FROM ' . WLSM_BOOKS_ISSUED . ' as bki 
		WHERE ' . self::pending_issue_where( 'bki' ) . ' AND bki.book_id = ' . absint( $book_id );
		return $query;
	}

	public static function query_issued($book_id) {
		global $wpdb;
		$total = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(bki.quantity), 0) FROM ' . WLSM_BOOKS_ISSUED . ' as bki WHERE ' . self::pending_issue_where( 'bki' ) . ' AND bki.book_id = %d',
				$book_id
			)
		);
		return absint( $total );
	}

	public static function fetch_book_query_group_by() {
		$group_by = 'GROUP BY bk.ID';
		return $group_by;
	}

	public static function fetch_book_query_count( $school_id ) {
		$query = 'SELECT COUNT(DISTINCT bk.ID) FROM ' . WLSM_BOOKS . ' as bk WHERE bk.school_id = ' . absint( $school_id );
		return $query;
	}

	public static function get_book( $school_id, $id ) {
		global $wpdb;
		$book = $wpdb->get_row( $wpdb->prepare( 'SELECT bk.ID, bk.quantity, bk.title, bk.price FROM ' . WLSM_BOOKS . ' as bk WHERE bk.school_id = %d AND bk.ID = %d', $school_id, $id ) );
		return $book;
	}

	public static function fetch_book( $school_id, $id ) {
		global $wpdb;
		$book = $wpdb->get_row( $wpdb->prepare( 'SELECT bk.ID, bk.title, bk.author, bk.subject, bk.description, bk.rack_number, bk.book_number, bk.isbn_number, bk.price, bk.quantity FROM ' . WLSM_BOOKS . ' as bk WHERE bk.school_id = %d AND bk.ID = %d', $school_id, $id ) );
		return $book;
	}

	public static function fetch_book_issued_query( $school_id, $session_id, $restrict_to_section = false, $status_filter = '' )
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND sr.section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}

		$status_where = '';
		if ( 'pending' === $status_filter ) {
			$status_where = ' AND ' . self::pending_issue_where( 'bki' );
		} elseif ( 'overdue' === $status_filter ) {
			$status_where = ' AND ' . self::pending_issue_where( 'bki' ) . " AND bki.return_date IS NOT NULL AND bki.return_date < CURDATE()";
		} elseif ( 'returned' === $status_filter ) {
			$status_where = " AND ( bki.returned_at IS NOT NULL OR bki.status = 'returned' )";
		} elseif ( 'void' === $status_filter ) {
			$status_where = " AND bki.status = 'void'";
		} else {
			$status_where = " AND ( bki.status IS NULL OR bki.status = '' OR bki.status != 'void' )";
		}

		$query = 'SELECT bki.ID, sr.name as student_name, sr.enrollment_number, c.label as class_label, se.label as section_label, bki.quantity as issued_quantity, bki.date_issued, bki.return_date, bki.returned_at, bki.status, bki.renewal_count, bki.fine_amount, bki.fine_invoice_id, bki.notes, bk.title, bk.author, bk.subject, bk.rack_number, bk.book_number, bk.isbn_number, bk.price FROM ' . WLSM_BOOKS_ISSUED . ' as bki 
		JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id 
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . $section_where . $status_where;
		return $query;
	}

	public static function fetch_book_issued_query_group_by() {
		$group_by = 'GROUP BY bki.ID';
		return $group_by;
	}

	public static function fetch_book_issued_query_count( $school_id, $session_id, $restrict_to_section = false, $pending = false, $status_filter = '' )
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND sr.section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}

		$status_where = '';
		if ( $pending || 'pending' === $status_filter ) {
			$status_where = ' AND ' . self::pending_issue_where( 'bki' );
		} elseif ( 'overdue' === $status_filter ) {
			$status_where = ' AND ' . self::pending_issue_where( 'bki' ) . " AND bki.return_date IS NOT NULL AND bki.return_date < CURDATE()";
		} elseif ( 'returned' === $status_filter ) {
			$status_where = " AND ( bki.returned_at IS NOT NULL OR bki.status = 'returned' )";
		} elseif ( 'void' === $status_filter ) {
			$status_where = " AND bki.status = 'void'";
		} else {
			$status_where = " AND ( bki.status IS NULL OR bki.status = '' OR bki.status != 'void' )";
		}

		$query = 'SELECT COUNT(DISTINCT bki.ID) FROM ' . WLSM_BOOKS_ISSUED . ' as bki 
		JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id 
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . $section_where . $status_where;
		return $query;
	}

	public static function get_book_issued( $school_id, $session_id, $id ) {
		global $wpdb;
		$book_issued = $wpdb->get_row( $wpdb->prepare( 'SELECT bki.ID, bki.book_id, bki.student_record_id, bki.quantity, bki.date_issued, bki.return_date, bki.returned_at, bki.status, bki.renewal_count, bki.fine_amount, bki.fine_invoice_id, bki.notes, bk.title, bk.price FROM ' . WLSM_BOOKS_ISSUED . ' as bki 
			JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id 
			JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id 
			JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
			JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
			JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
			WHERE cs.school_id = %d AND ss.ID = %d AND bki.ID = %d', $school_id, $session_id, $id ) );
		return $book_issued;
	}

	public static function get_total_book_copies_issued( $school_id, $session_id, $book_id ) {
		global $wpdb;

		$total_book_copies_issued = $wpdb->get_var(
			$wpdb->prepare( 'SELECT COALESCE(SUM(bki.quantity), 0) as total FROM ' . WLSM_BOOKS_ISSUED . ' as bki 
				JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id 
				WHERE bk.school_id = %d AND bk.ID = %d AND ' . self::pending_issue_where( 'bki' ),
				$school_id, $book_id )
		);

		return absint( $total_book_copies_issued );
	}

	public static function get_available_quantity( $school_id, $book_id ) {
		$book = self::get_book( $school_id, $book_id );
		if ( ! $book ) {
			return 0;
		}
		$issued = self::query_issued( $book_id );
		$available = absint( $book->quantity ) - $issued;
		return max( 0, $available );
	}

	public static function get_student_pending_books_count( $school_id, $session_id, $student_id ) {
		global $wpdb;
		$total = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(bki.quantity), 0) FROM ' . WLSM_BOOKS_ISSUED . ' as bki
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id
				WHERE sr.session_id = %d AND bki.student_record_id = %d AND ' . self::pending_issue_where( 'bki' ),
				$session_id,
				$student_id
			)
		);
		return absint( $total );
	}

	public static function student_has_pending_title( $school_id, $session_id, $student_id, $book_id ) {
		global $wpdb;
		$found = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT bki.ID FROM ' . WLSM_BOOKS_ISSUED . ' as bki
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id
				WHERE sr.session_id = %d AND bki.student_record_id = %d AND bki.book_id = %d AND ' . self::pending_issue_where( 'bki' ) . ' LIMIT 1',
				$session_id,
				$student_id,
				$book_id
			)
		);
		return ! empty( $found );
	}

	public static function student_has_overdue( $school_id, $session_id, $student_id ) {
		global $wpdb;
		$found = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT bki.ID FROM ' . WLSM_BOOKS_ISSUED . ' as bki
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id
				WHERE sr.session_id = %d AND bki.student_record_id = %d AND ' . self::pending_issue_where( 'bki' ) . ' AND bki.return_date IS NOT NULL AND bki.return_date < CURDATE() LIMIT 1',
				$session_id,
				$student_id
			)
		);
		return ! empty( $found );
	}

	public static function count_issued_by_status( $school_id, $session_id, $status_filter = 'pending', $restrict_to_section = false ) {
		global $wpdb;
		$query = self::fetch_book_issued_query_count( $school_id, $session_id, $restrict_to_section, false, $status_filter );
		return absint( $wpdb->get_var( $query ) );
	}

	public static function calculate_overdue_fine( $return_date, $policies, $quantity = 1 ) {
		if ( empty( $policies['enable_fines'] ) || empty( $return_date ) ) {
			return 0;
		}
		$fine_per_day = floatval( $policies['fine_per_day'] );
		if ( $fine_per_day <= 0 ) {
			return 0;
		}
		$grace = absint( $policies['fine_grace_days'] );
		$due   = strtotime( $return_date . ' 23:59:59' );
		$now   = current_time( 'timestamp' );
		if ( $now <= $due ) {
			return 0;
		}
		$days_late = (int) floor( ( $now - $due ) / DAY_IN_SECONDS );
		$days_late = max( 0, $days_late - $grace );
		if ( $days_late <= 0 ) {
			return 0;
		}
		return round( $days_late * $fine_per_day * max( 1, absint( $quantity ) ), 2 );
	}

	public static function create_fine_invoice( $school_id, $student_record_id, $amount, $label, $description = '' ) {
		global $wpdb;

		if ( $amount <= 0 ) {
			return 0;
		}

		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Invoice.php';

		$invoice_number = WLSM_M_Invoice::get_invoice_number( $school_id );
		$now_date       = current_time( 'Y-m-d' );

		$data = array(
			'label'                => $label,
			'description'          => $description,
			'amount'               => $amount,
			'invoice_amount_total' => $amount,
			'discount'             => 0,
			'date_issued'          => $now_date,
			'due_date'             => $now_date,
			'partial_payment'      => 0,
			'status'               => WLSM_M_Invoice::get_unpaid_key(),
			'invoice_number'       => $invoice_number,
			'student_record_id'    => $student_record_id,
			'added_by'             => get_current_user_id(),
			'created_at'           => current_time( 'Y-m-d H:i:s' ),
		);

		$success = $wpdb->insert( WLSM_INVOICES, $data );
		if ( false === $success ) {
			throw new Exception( $wpdb->last_error ? $wpdb->last_error : esc_html__( 'Unable to create fine invoice.', 'school-management' ) );
		}

		return absint( $wpdb->insert_id );
	}

	public static function fetch_library_card_query( $school_id, $session_id, $restrict_to_section = false ) 
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND sr.section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}

		$query = 'SELECT lc.ID, sr.name as student_name, sr.enrollment_number, c.label as class_label, se.label as section_label, lc.card_number, lc.date_issued FROM ' . WLSM_LIBRARY_CARDS . ' as lc 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id 
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . $section_where;
		return $query;
	}

	public static function fetch_library_card_query_group_by() {
		$group_by = 'GROUP BY lc.ID';
		return $group_by;
	}

	public static function fetch_library_card_query_count( $school_id, $session_id, $restrict_to_section = false ) 
	{
		if ( $restrict_to_section ) {
			$section_where = ' AND sr.section_id = ' . absint( $restrict_to_section );
		} else {
			$section_where = '';
		}

		$query = 'SELECT COUNT(DISTINCT lc.ID) FROM ' . WLSM_LIBRARY_CARDS . ' as lc 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id 
		WHERE cs.school_id = ' . absint( $school_id ) . ' AND ss.ID = ' . absint( $session_id ) . $section_where;
		return $query;
	}

	public static function get_library_card( $school_id, $session_id, $id ) {
		global $wpdb;
		$library_card = $wpdb->get_row( $wpdb->prepare( 'SELECT lc.ID, lc.card_number, lc.date_issued, lc.student_record_id FROM ' . WLSM_LIBRARY_CARDS . ' as lc 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		WHERE cs.school_id = %d AND ss.ID = %d AND lc.ID = %d', $school_id, $session_id, $id ) );
		return $library_card;
	}

	public static function get_student_library_card( $school_id, $session_id, $student_id ) {
		global $wpdb;
		$library_card = $wpdb->get_row( $wpdb->prepare( 'SELECT lc.ID, lc.card_number, lc.date_issued, lc.student_record_id FROM ' . WLSM_LIBRARY_CARDS . ' as lc 
		JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id 
		JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id 
		JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id 
		JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id 
		WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $session_id, $student_id ) );
		return $library_card;
	}

	public static function get_book_title( $title ) {
		if ( $title ) {
			return stripcslashes( $title );
		}
		return '';
	}

	public static function get_book_author( $author ) {
		if ( $author ) {
			return stripcslashes( $author );
		}
		return '-';
	}

	public static function get_book_subject( $subject ) {
		if ( $subject ) {
			return stripcslashes( $subject );
		}
		return '-';
	}

	public static function get_book_rack_number( $rack_number ) {
		if ( $rack_number ) {
			return $rack_number;
		}
		return '-';
	}

	public static function get_book_number( $number ) {
		if ( $number ) {
			return $number;
		}
		return '-';
	}

	public static function get_book_isbn_number( $isbn_number ) {
		if ( $isbn_number ) {
			return $isbn_number;
		}
		return '-';
	}

	public static function get_book_issued_status_text( $returned_at, $return_date = null, $status = null ) {
		if ( 'void' === $status ) {
			return '<span class="text-muted wlsm-font-bold">' . esc_html__( 'Void', 'school-management' ) . '</span>';
		}
		if ( 'lost' === $status ) {
			return '<span class="text-danger wlsm-font-bold">' . esc_html__( 'Lost', 'school-management' ) . '</span>';
		}
		if ( 'damaged' === $status ) {
			return '<span class="text-warning wlsm-font-bold">' . esc_html__( 'Damaged', 'school-management' ) . '</span>';
		}
		if ( $returned_at || 'returned' === $status ) {
			return '<span class="wlsm-text-success text-success wlsm-font-bold">' . esc_html__( 'Returned' ,'school-management' ) . '</span>';
		}
		if ( $return_date && strtotime( $return_date ) < strtotime( current_time( 'Y-m-d' ) ) ) {
			return '<span class="text-danger wlsm-font-bold">' . esc_html__( 'Overdue', 'school-management' ) . '</span>';
		}

		return '<span class="wlsm-text-primary text-primary wlsm-font-bold">' . esc_html__( 'Pending' ,'school-management' ) . '</span>';
	}

	public static function get_book_quantity( $quantity ) {
		$quantity = absint( $quantity );
		if ( $quantity ) {
			return $quantity;
		}
		return '-';
	}

	public static function can_return_books( $school_id ) {
		$policies = self::get_library_policies( $school_id );
		if ( ! empty( $policies['return_permission_strict'] ) ) {
			return (bool) WLSM_M_Role::can( 'return_books' );
		}
		return (bool) WLSM_M_Role::can( array( 'return_books', 'view_library' ) );
	}

	public static function can_renew_books( $school_id ) {
		$policies = self::get_library_policies( $school_id );
		if ( empty( $policies['allow_renewal'] ) ) {
			return false;
		}
		return (bool) WLSM_M_Role::can( array( 'renew_books', 'issue_books', 'return_books' ) );
	}
}
