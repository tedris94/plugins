<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Library.php';

class WLSM_Staff_Library {
	public static function fetch_books() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id = $current_user['school']['id'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Library::get_books_page_url();

		$query = WLSM_M_Staff_Library::fetch_book_query( $school_id );


		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Library::fetch_book_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if ( isset( $_POST['search']['value'] ) ) {
			$search_value = sanitize_text_field( $_POST['search']['value'] );
			if ( '' !== $search_value ) {
				$condition .= '' .
				'(bk.title LIKE "%' . $search_value . '%") OR ' .
				'(bk.author LIKE "%' . $search_value . '%") OR ' .
				'(bk.subject LIKE "%' . $search_value . '%") OR ' .
				'(bk.rack_number LIKE "%' . $search_value . '%") OR ' .
				'(bk.book_number LIKE "%' . $search_value . '%") OR ' .
				'(bk.isbn_number LIKE "%' . $search_value . '%")';

				$query_filter .= ( ' HAVING ' . $condition );
			}
		}

		// Ordering.
		$columns = array( 'bk.title', 'bk.author', 'bk.subject', 'bk.rack_number', 'bk.book_number', 'bk.isbn_number', 'bk.price', 'bk.quantity' );
		if ( isset( $_POST['order'] ) && isset( $columns[ $_POST['order']['0']['column'] ] ) ) {
			$order_by  = sanitize_text_field( $columns[ $_POST['order']['0']['column'] ] );
			$order_dir = sanitize_text_field( $_POST['order']['0']['dir'] );

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY bk.ID DESC';
		}

		// Limiting.
		$limit = '';
		if ( -1 != $_POST['length'] ) {
			$start  = absint( $_POST['start'] );
			$length = absint( $_POST['length'] );

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Library::fetch_book_query_count( $school_id );

		// Total rows count.
		$total_rows_count = $wpdb->get_var( $rows_query );

		// Filtered rows count.
		if ( $condition ) {
			$filter_rows_count = $wpdb->get_var( $rows_query . ' AND (' . $condition . ')' );
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results( $query_filter . $limit );

		$data = array();
		// $issued = WLSM_M_Staff_Library::fetch_book_query_issued( $school_id,  );

		if ( count( $filter_rows_limit ) ) {
			foreach ( $filter_rows_limit as $row ) {
				// Table columns.
				$book_issued_quantity = WLSM_M_Staff_Library::query_issued($row->ID);

				$edit_button = WLSM_M_Role::can('edit_library') ?
					'<a class="text-primary" href="' . esc_url( $page_url . "&action=save&id=" . $row->ID ) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;' :
					'<span class="text-muted"><span class="dashicons dashicons-edit"></span></span>&nbsp;&nbsp;';

				$delete_button = WLSM_M_Role::can('delete_library') ?
					'<a class="text-danger wlsm-delete-book" data-nonce="' . esc_attr( wp_create_nonce( 'delete-book-' . $row->ID ) ) . '" data-book="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr__( 'This will delete the book.', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Confirm', 'school-management' ) . '"><span class="dashicons dashicons-trash"></span></a>' :
					'<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				$issue_button = WLSM_M_Role::can('issue_books') ?
					'<a class="btn btn-primary btn-sm" href="' . esc_url( $page_url . "&action=issue_book&id=" . $row->ID ) . '">' . esc_html__( 'Issue Book', 'school-management' ) . '</a>' :
					'<a class="btn btn-primary btn-sm disabled" href="#">' . esc_html__( 'Issue Book', 'school-management' ) . '</a>';


				$data[] = array(
					esc_html( WLSM_M_Staff_Library::get_book_title( $row->title ) ),
					esc_html( WLSM_M_Staff_Library::get_book_author( $row->author ) ),
					esc_html( WLSM_M_Staff_Library::get_book_subject( $row->subject ) ),
					esc_html( WLSM_M_Staff_Library::get_book_rack_number( $row->rack_number ) ),
					esc_html( WLSM_M_Staff_Library::get_book_number( $row->book_number ) ),
					esc_html( WLSM_M_Staff_Library::get_book_isbn_number( $row->isbn_number ) ),
					esc_html( WLSM_Config::get_money_text( $row->price, $school_id  ) ),
					wp_kses_post('Total: ' . WLSM_M_Staff_Library::get_book_quantity($row->quantity) . "&nbsp; Issued: " . $book_issued_quantity),
					$issue_button,
					$edit_button . $delete_button
				);
			}
		}

		$output = array(
			'draw'            => intval( $_POST['draw'] ),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data
		);

		echo json_encode( $output );
		die();
	}

	public static function save_book() {
		$current_user = WLSM_M_Role::can( 'add_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$book_id = isset( $_POST['book_id'] ) ? absint( $_POST['book_id'] ) : 0;

			if ( $book_id ) {
				if ( ! wp_verify_nonce( $_POST[ 'edit-book-' . $book_id ], 'edit-book-' . $book_id ) ) {
					die();
				}
			} else {
				if ( ! wp_verify_nonce( $_POST['add-book'], 'add-book' ) ) {
					die();
				}
			}

			// Checks if book exists.
			if ( $book_id ) {
				$book = WLSM_M_Staff_Library::get_book( $school_id, $book_id );

				if ( ! $book ) {
					throw new Exception( esc_html__( 'Book not found.', 'school-management' ) );
				}
			}

			$title       = isset( $_POST['title'] ) ? sanitize_text_field( $_POST['title'] ) : '';
			$author      = isset( $_POST['author'] ) ? sanitize_text_field( $_POST['author'] ) : '';
			$subject     = isset( $_POST['subject'] ) ? sanitize_text_field( $_POST['subject'] ) : '';
			$description = isset( $_POST['description'] ) ? sanitize_text_field( $_POST['description'] ) : '';
			$rack_number = isset( $_POST['rack_number'] ) ? sanitize_text_field( $_POST['rack_number'] ) : '';
			$book_number = isset( $_POST['book_number'] ) ? sanitize_text_field( $_POST['book_number'] ) : '';
			$isbn_number = isset( $_POST['isbn_number'] ) ? sanitize_text_field( $_POST['isbn_number'] ) : '';
			$price       = isset( $_POST['price'] ) ? WLSM_Config::sanitize_money( $_POST['price'] ) : 0;
			$quantity    = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 0;

			// Start validation.
			$errors = array();

			if ( empty( $title ) ) {
				$errors['title'] = esc_html__( 'Please specify book title.', 'school-management' );
			}
			if ( strlen( $title ) > 100 ) {
				$errors['title'] = esc_html__( 'Maximum length cannot exceed 100 characters.', 'school-management' );
			}

			if ( strlen( $author ) > 60 ) {
				$errors['author'] = esc_html__( 'Maximum length cannot exceed 60 characters.', 'school-management' );
			}

			if ( strlen( $subject ) > 100 ) {
				$errors['subject'] = esc_html__( 'Maximum length cannot exceed 100 characters.', 'school-management' );
			}

			if ( strlen( $rack_number ) > 40 ) {
				$errors['rack_number'] = esc_html__( 'Maximum length cannot exceed 40 characters.', 'school-management' );
			}

			if ( strlen( $book_number ) > 100 ) {
				$errors['book_number'] = esc_html__( 'Maximum length cannot exceed 100 characters.', 'school-management' );
			}

			if ( strlen( $isbn_number ) > 100 ) {
				$errors['isbn_number'] = esc_html__( 'Maximum length cannot exceed 100 characters.', 'school-management' );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		if ( count( $errors ) < 1 ) {
			try {
				$wpdb->query( 'BEGIN;' );

				if ( $book_id ) {
					$message = esc_html__( 'Book updated successfully.', 'school-management' );
					$reset   = false;
				} else {
					$message = esc_html__( 'Book added successfully.', 'school-management' );
					$reset   = true;
				}

				// Book data.
				$data = array(
					'title'       => $title,
					'author'      => $author,
					'subject'     => $subject,
					'description' => $description,
					'rack_number' => $rack_number,
					'book_number' => $book_number,
					'isbn_number' => $isbn_number,
					'price'       => $price,
					'quantity'    => $quantity
				);

				if ( $book_id ) {
					$data['updated_at'] = current_time( 'Y-m-d H:i:s' );

					$success = $wpdb->update( WLSM_BOOKS, $data, array( 'ID' => $book_id, 'school_id' => $school_id ) );
				} else {
					$data['created_at'] = current_time( 'Y-m-d H:i:s' );

					$data['school_id'] = $school_id;

					$success = $wpdb->insert( WLSM_BOOKS, $data );
				}

				$buffer = ob_get_clean();
				if ( ! empty( $buffer ) ) {
					throw new Exception( $buffer );
				}

				if ( false === $success ) {
					throw new Exception( $wpdb->last_error );
				}

				$wpdb->query( 'COMMIT;' );

				wp_send_json_success( array( 'message' => $message, 'reset' => $reset ) );
			} catch ( Exception $exception ) {
				$wpdb->query( 'ROLLBACK;' );
				wp_send_json_error( $exception->getMessage() );
			}
		}
		wp_send_json_error( $errors );
	}

	public static function delete_book() {
		$current_user = WLSM_M_Role::can( 'delete_library' );

		if ( ! $current_user ) {
			die();
		}
		WLSM_Helper::check_demo();

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$book_id = isset( $_POST['book_id'] ) ? absint( $_POST['book_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'delete-book-' . $book_id ], 'delete-book-' . $book_id ) ) {
				die();
			}

			// Checks if book exists.
			$book = WLSM_M_Staff_Library::get_book( $school_id, $book_id );

			if ( ! $book ) {
				throw new Exception( esc_html__( 'Book not found.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			$success = $wpdb->delete( WLSM_BOOKS, array( 'ID' => $book_id ) );
			$message = esc_html__( 'Book deleted successfully.', 'school-management' );

			$exception = ob_get_clean();
			if ( ! empty( $exception ) ) {
				throw new Exception( $exception );
			}

			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			$wpdb->query( 'COMMIT;' );

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function manage_issue_book_students() {
		$current_user = WLSM_M_Role::can( 'issue_books' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		if ( ! wp_verify_nonce( $_POST['nonce'], 'manage-issue-book-students' ) ) {
			die();
		}

		try {
			ob_start();
			global $wpdb;

			$book_id    = isset( $_POST['book_id'] ) ? absint( $_POST['book_id'] ) : 0;
			$class_id   = isset( $_POST['class_id'] ) ? absint( $_POST['class_id'] ) : 0;
			$section_id = isset( $_POST['section_id'] ) ? absint( $_POST['section_id'] ) : 0;
			$default_date_issued_raw = isset( $_POST['default_date_issued'] ) ? sanitize_text_field( wp_unslash( $_POST['default_date_issued'] ) ) : '';
			$default_date_issued = $default_date_issued_raw
				? ( DateTime::createFromFormat( WLSM_Config::date_format(), $default_date_issued_raw ) ?: null )
				: null;
			$default_date_issued_text = $default_date_issued
				? WLSM_Config::get_date_text( $default_date_issued->format( 'Y-m-d' ) )
				: WLSM_Config::get_date_text( current_time( 'Y-m-d' ) );

			$errors = array();
			$policies = WLSM_M_Staff_Library::get_library_policies( $school_id );
			$allow_qty_edit = ! empty( $policies['allow_quantity_edit'] );
			$max_qty = max( 1, absint( $policies['max_quantity_per_issue'] ) );

			$book = WLSM_M_Staff_Library::get_book( $school_id, $book_id );
			if ( ! $book ) {
				throw new Exception( esc_html__( 'Book not found.', 'school-management' ) );
			}

			$available = WLSM_M_Staff_Library::get_available_quantity( $school_id, $book_id );

			if ( empty( $class_id ) ) {
				$errors['class_id'] = esc_html__( 'Please select a class.', 'school-management' );
			} else {
				$class_school = WLSM_M_School::get_class_school( $class_id, $school_id );
				if ( ! $class_school ) {
					$errors['class_id'] = esc_html__( 'Class not found.', 'school-management' );
				} else {
					$class_school_id = $class_school->ID;
					if ( ! empty( $section_id ) ) {
						$section = WLSM_M_Staff_Class::fetch_section( $school_id, $section_id, $class_school_id );
						if ( ! $section ) {
							$errors['section_id'] = esc_html__( 'Section not found.', 'school-management' );
						} else {
							$section_label = $section->label;
						}
					} else {
						$section_label = esc_html__( 'All Sections', 'school-management' );
					}
				}
			}

			if ( count( $errors ) ) {
				wp_send_json_error( $errors );
			}

			if ( ! $section_id ) {
				$students = WLSM_M_Staff_Class::get_class_students( $school_id, $session_id, $class_id );
			} else {
				$students = WLSM_M_Staff_Class::get_section_students( $school_id, $session_id, $section_id );
			}

			if ( ! count( $students ) ) {
				wp_send_json_success( array(
					'html' => '<div class="alert alert-warning wlsm-font-bold"><i class="fas fa-exclamation-triangle"></i> ' . esc_html__( 'No students found in this class or section.', 'school-management' ) . '</div>',
				) );
			}

			ob_start();
			?>
			<div class="wlsm-issue-book-students-box">
				<input type="hidden" name="class_id_final" value="<?php echo esc_attr( $class_id ); ?>">
				<input type="hidden" name="section_id_final" value="<?php echo esc_attr( $section_id ); ?>">
				<div class="wlsm-form-section">
					<div class="wlsm-form-sub-heading-small wlsm-font-bold mb-2">
						<?php
						printf(
							wp_kses(
								__( 'Students - Class: <span class="text-secondary">%1$s</span> | Section: <span class="text-secondary">%2$s</span> | Available: <span class="text-success">%3$s</span>', 'school-management' ),
								array( 'span' => array( 'class' => array() ) )
							),
							esc_html( WLSM_M_Class::get_label_text( $class_school->label ) ),
							esc_html( WLSM_M_Staff_Class::get_section_label_text( $section_label ) ),
							esc_html( $available )
						);
						?>
					</div>
					<div class="table-responsive w-100">
						<table class="table table-bordered wlsm-issue-book-students-table">
							<thead>
								<tr class="bg-primary text-white">
									<th><input type="checkbox" name="select_all" id="wlsm-select-all" value="1"></th>
									<th><?php esc_html_e( 'Enrollment Number', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Student Name', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Section', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Pending', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Library Card', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Flags', 'school-management' ); ?></th>
									<th class="text-nowrap"><span class="wlsm-important">*</span> <?php esc_html_e( 'Date Issued', 'school-management' ); ?></th>
									<th><?php esc_html_e( 'Quantity', 'school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $students as $row ) {
									$pending_count = WLSM_M_Staff_Library::get_student_pending_books_count( $school_id, $session_id, $row->ID );
									$card = WLSM_M_Staff_Library::get_student_library_card( $school_id, $session_id, $row->ID );
									$has_overdue = WLSM_M_Staff_Library::student_has_overdue( $school_id, $session_id, $row->ID );
									$has_title = WLSM_M_Staff_Library::student_has_pending_title( $school_id, $session_id, $row->ID, $book_id );
									$row_max = min( $max_qty, max( 1, $available ) );
									?>
									<tr>
										<td>
											<input type="checkbox" class="wlsm-select-single wlsm-issue-student-check" name="students[<?php echo esc_attr( $row->ID ); ?>][id]" value="<?php echo esc_attr( $row->ID ); ?>">
										</td>
										<td><?php echo esc_html( $row->enrollment_number ); ?></td>
										<td><?php echo esc_html( WLSM_M_Staff_Class::get_name_text( $row->name ) ); ?></td>
										<td><?php echo esc_html( WLSM_M_Staff_Class::get_section_label_text( $row->section_label ) ); ?></td>
										<td><?php echo esc_html( $pending_count ); ?></td>
										<td>
											<?php if ( $card ) : ?>
												<span class="badge badge-success"><?php echo esc_html( $card->card_number ); ?></span>
											<?php else : ?>
												<span class="badge badge-secondary"><?php esc_html_e( 'None', 'school-management' ); ?></span>
											<?php endif; ?>
										</td>
										<td>
											<?php if ( $has_overdue ) : ?><span class="badge badge-danger"><?php esc_html_e( 'Overdue', 'school-management' ); ?></span> <?php endif; ?>
											<?php if ( $has_title ) : ?><span class="badge badge-warning"><?php esc_html_e( 'Has title', 'school-management' ); ?></span><?php endif; ?>
										</td>
										<td style="min-width:140px;">
											<input type="text" class="form-control form-control-sm wlsm-issue-student-date-issued" name="students[<?php echo esc_attr( $row->ID ); ?>][date_issued]" value="<?php echo esc_attr( $default_date_issued_text ); ?>" placeholder="<?php esc_attr_e( 'Date issued', 'school-management' ); ?>" required>
										</td>
										<td style="max-width:110px;">
											<input type="number" min="1" max="<?php echo esc_attr( $row_max ); ?>" step="1" class="form-control form-control-sm wlsm-issue-student-qty" name="students[<?php echo esc_attr( $row->ID ); ?>][qty]" value="1" <?php disabled( ! $allow_qty_edit ); ?>>
										</td>
									</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
			<?php
			$html = ob_get_clean();
			wp_send_json_success( array( 'html' => $html, 'available' => $available ) );
		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			wp_send_json_error( ! empty( $buffer ) ? $buffer : $exception->getMessage() );
		}
	}

	public static function issue_book() {
		$current_user = WLSM_M_Role::can( 'issue_books' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );

		try {
			ob_start();
			global $wpdb;

			$book_id = isset( $_POST['book_id'] ) ? absint( $_POST['book_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'issue-book-' . $book_id ], 'issue-book-' . $book_id ) ) {
				die();
			}

			$book = WLSM_M_Staff_Library::get_book( $school_id, $book_id );
			if ( ! $book ) {
				throw new Exception( esc_html__( 'Book not found.', 'school-management' ) );
			}

			$return_date = isset( $_POST['return_date'] ) ? DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['return_date'] ) ) : NULL;
			$fallback_date_issued = isset( $_POST['default_date_issued'] ) ? DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( wp_unslash( $_POST['default_date_issued'] ) ) ) : NULL;
			if ( ! $fallback_date_issued && isset( $_POST['date_issued'] ) ) {
				$fallback_date_issued = DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( wp_unslash( $_POST['date_issued'] ) ) );
			}

			$errors = array();

			if ( ! empty( $return_date ) ) {
				$return_date = $return_date->format( 'Y-m-d' );
			} else {
				$return_date = NULL;
				if ( ! empty( $policies['require_return_date'] ) ) {
					$errors['return_date'] = esc_html__( 'Please provide date to return.', 'school-management' );
				}
			}

			// Build student => [qty, date_issued] map (bulk or single).
			$issue_map = array();
			if ( isset( $_POST['students'] ) && is_array( $_POST['students'] ) ) {
				foreach ( $_POST['students'] as $student_key => $payload ) {
					if ( ! is_array( $payload ) || empty( $payload['id'] ) ) {
						continue;
					}
					$student_id = absint( $payload['id'] );
					$qty        = isset( $payload['qty'] ) ? absint( $payload['qty'] ) : 1;
					$row_date_raw = isset( $payload['date_issued'] ) ? sanitize_text_field( wp_unslash( $payload['date_issued'] ) ) : '';
					$row_date = $row_date_raw
						? DateTime::createFromFormat( WLSM_Config::date_format(), $row_date_raw )
						: $fallback_date_issued;
					if ( $student_id ) {
						if ( empty( $policies['allow_quantity_edit'] ) ) {
							$qty = 1;
						}
						if ( empty( $row_date ) ) {
							$errors[ 'students[' . $student_id . '][date_issued]' ] = esc_html__( 'Please provide date issued for each selected student.', 'school-management' );
							continue;
						}
						$qty = max( 1, $qty );
						$issue_map[ $student_id ] = array(
							'qty'         => $qty,
							'date_issued' => $row_date->format( 'Y-m-d' ),
						);
					}
				}
			} elseif ( ! empty( $_POST['student'] ) ) {
				$student_id = absint( $_POST['student'] );
				$qty        = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
				if ( empty( $policies['allow_quantity_edit'] ) ) {
					$qty = 1;
				}
				if ( $student_id ) {
					if ( empty( $fallback_date_issued ) ) {
						$errors['date_issued'] = esc_html__( 'Please provide date issued.', 'school-management' );
					} else {
						$issue_map[ $student_id ] = array(
							'qty'         => max( 1, $qty ),
							'date_issued' => $fallback_date_issued->format( 'Y-m-d' ),
						);
					}
				}
			}

			if ( ! count( $issue_map ) ) {
				$errors['students'] = esc_html__( 'Please select at least one student.', 'school-management' );
			}

			if ( count( $errors ) ) {
				wp_send_json_error( $errors );
			}

			$max_qty = max( 1, absint( $policies['max_quantity_per_issue'] ) );
			$total_requested = 0;
			foreach ( $issue_map as $sid => $entry ) {
				$qty = is_array( $entry ) ? absint( $entry['qty'] ) : absint( $entry );
				if ( $qty > $max_qty ) {
					throw new Exception( sprintf(
						/* translators: %d: max quantity */
						esc_html__( 'Quantity cannot exceed %d per student.', 'school-management' ),
						$max_qty
					) );
				}
				$total_requested += $qty;
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			wp_send_json_error( ! empty( $buffer ) ? $buffer : $exception->getMessage() );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			// Lock book row for stock check.
			$locked_book = $wpdb->get_row( $wpdb->prepare( 'SELECT ID, quantity, title FROM ' . WLSM_BOOKS . ' WHERE school_id = %d AND ID = %d FOR UPDATE', $school_id, $book_id ) );
			if ( ! $locked_book ) {
				throw new Exception( esc_html__( 'Book not found.', 'school-management' ) );
			}

			$available = WLSM_M_Staff_Library::get_available_quantity( $school_id, $book_id );
			if ( ! empty( $policies['enforce_stock'] ) && $total_requested > $available ) {
				throw new Exception( sprintf(
					/* translators: 1: requested, 2: available */
					esc_html__( 'Requested quantity (%1$d) exceeds available copies (%2$d).', 'school-management' ),
					$total_requested,
					$available
				) );
			}

			$issued_count = 0;
			$copies_count = 0;
			$user_id      = get_current_user_id();
			$now          = current_time( 'Y-m-d H:i:s' );

			foreach ( $issue_map as $student_id => $entry ) {
				$qty         = is_array( $entry ) ? absint( $entry['qty'] ) : absint( $entry );
				$date_issued = is_array( $entry ) && ! empty( $entry['date_issued'] ) ? $entry['date_issued'] : current_time( 'Y-m-d' );

				$student = WLSM_M_Staff_General::get_student( $school_id, $session_id, $student_id, true, true );
				if ( ! $student ) {
					throw new Exception( esc_html__( 'Student not found.', 'school-management' ) );
				}

				$student_name = $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . WLSM_STUDENT_RECORDS . ' WHERE ID = %d', $student_id ) );
				$student_label = WLSM_M_Staff_Class::get_name_text( $student_name );

				if ( ! empty( $policies['require_library_card'] ) ) {
					$card = WLSM_M_Staff_Library::get_student_library_card( $school_id, $session_id, $student_id );
					if ( ! $card ) {
						throw new Exception( sprintf(
							/* translators: %s: student name */
							esc_html__( '%s does not have a library card.', 'school-management' ),
							$student_label
						) );
					}
				}

				if ( ! empty( $policies['enforce_max_books'] ) ) {
					$pending = WLSM_M_Staff_Library::get_student_pending_books_count( $school_id, $session_id, $student_id );
					$max_books = absint( $policies['max_books_per_student'] );
					if ( $max_books > 0 && ( $pending + $qty ) > $max_books ) {
						throw new Exception( sprintf(
							/* translators: 1: student, 2: max */
							esc_html__( '%1$s would exceed the max pending books limit (%2$d).', 'school-management' ),
							$student_label,
							$max_books
						) );
					}
				}

				if ( empty( $policies['allow_duplicate_title'] ) && WLSM_M_Staff_Library::student_has_pending_title( $school_id, $session_id, $student_id, $book_id ) ) {
					throw new Exception( sprintf(
						/* translators: %s: student */
						esc_html__( '%s already has this book pending return.', 'school-management' ),
						$student_label
					) );
				}

				$data = array(
					'book_id'           => $book_id,
					'student_record_id' => $student_id,
					'quantity'          => $qty,
					'date_issued'       => $date_issued,
					'return_date'       => $return_date,
					'issued_by'         => $user_id,
					'status'            => 'issued',
					'renewal_count'     => 0,
					'created_at'        => $now,
				);

				$success = $wpdb->insert( WLSM_BOOKS_ISSUED, $data );
				if ( false === $success ) {
					throw new Exception( $wpdb->last_error );
				}

				$issued_count++;
				$copies_count += $qty;
			}

			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				throw new Exception( $buffer );
			}

			$wpdb->query( 'COMMIT;' );

			$message = sprintf(
				/* translators: 1: students count, 2: copies count */
				esc_html__( 'Book issued successfully to %1$d student(s) (%2$d copies).', 'school-management' ),
				$issued_count,
				$copies_count
			);

			wp_send_json_success( array( 'message' => $message, 'reload' => true ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function fetch_books_issued() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$current_school 		= $current_user['school'];
		$restrict_to_section 	= WLSM_M_Role::restrict_to_section($current_school);

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Library::get_books_issued_page_url();

		$status_filter = isset( $_POST['status_filter'] ) ? sanitize_text_field( $_POST['status_filter'] ) : '';

		$query = WLSM_M_Staff_Library::fetch_book_issued_query( $school_id, $session_id, $restrict_to_section, $status_filter );

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Library::fetch_book_issued_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if ( isset( $_POST['search']['value'] ) ) {
			$search_value = sanitize_text_field( $_POST['search']['value'] );
			if ( '' !== $search_value ) {
				$condition .= '' .
				'(sr.name LIKE "%' . $search_value . '%") OR ' .
				'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
				'(c.label LIKE "%' . $search_value . '%") OR ' .
				'(se.label LIKE "%' . $search_value . '%") OR ' .
				'(bk.title LIKE "%' . $search_value . '%") OR ' .
				'(bk.author LIKE "%' . $search_value . '%") OR ' .
				'(bk.subject LIKE "%' . $search_value . '%") OR ' .
				'(bk.rack_number LIKE "%' . $search_value . '%") OR ' .
				'(bk.book_number LIKE "%' . $search_value . '%") OR ' .
				'(bk.isbn_number LIKE "%' . $search_value . '%")';

				$search_value_lowercase = strtolower( $search_value );
				if ( preg_match( '/^pend(|i|in|ing)$/', $search_value_lowercase ) ) {
					$condition .= ' OR (bki.returned_at IS NULL)';
				}

				$date_issued = DateTime::createFromFormat( WLSM_Config::date_format(), $search_value );

				if ( $date_issued ) {
					$format_date_issued = 'Y-m-d';
				} else {
					if ( 'd-m-Y' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'm-Y', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'd/m/Y' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'm/Y', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'Y-m-d' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'Y-m', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'Y/m/d' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'Y/m', $search_value );
							$format_date_issued = 'Y-m';
						}
					}

					if ( ! $date_issued ) {
						$date_issued        = DateTime::createFromFormat( 'Y', $search_value );
						$format_date_issued = 'Y';
					}
				}

				if ( $date_issued && isset( $format_date_issued ) ) {
					$date_issued = $date_issued->format( $format_date_issued );
					$date_issued = ' OR (bki.date_issued LIKE "%' . $date_issued . '%")';

					$condition .= $date_issued;
				}

				$return_date = DateTime::createFromFormat( WLSM_Config::date_format(), $search_value );

				if ( $return_date ) {
					$format_return_date = 'Y-m-d';
				} else {
					if ( 'd-m-Y' === WLSM_Config::date_format() ) {
						if ( ! $return_date ) {
							$return_date        = DateTime::createFromFormat( 'm-Y', $search_value );
							$format_return_date = 'Y-m';
						}
					} elseif ( 'd/m/Y' === WLSM_Config::date_format() ) {
						if ( ! $return_date ) {
							$return_date        = DateTime::createFromFormat( 'm/Y', $search_value );
							$format_return_date = 'Y-m';
						}
					} elseif ( 'Y-m-d' === WLSM_Config::date_format() ) {
						if ( ! $return_date ) {
							$return_date        = DateTime::createFromFormat( 'Y-m', $search_value );
							$format_return_date = 'Y-m';
						}
					} elseif ( 'Y/m/d' === WLSM_Config::date_format() ) {
						if ( ! $return_date ) {
							$return_date        = DateTime::createFromFormat( 'Y/m', $search_value );
							$format_return_date = 'Y-m';
						}
					}

					if ( ! $return_date ) {
						$return_date        = DateTime::createFromFormat( 'Y', $search_value );
						$format_return_date = 'Y';
					}
				}

				if ( $return_date && isset( $format_return_date ) ) {
					$return_date = $return_date->format( $format_return_date );
					$return_date = ' OR (bki.return_date LIKE "%' . $return_date . '%")';

					$condition .= $return_date;
				}

				$query_filter .= ( ' HAVING ' . $condition );
			}
		}

		// Ordering.
		$columns = array( 'bk.title', 'sr.name', 'sr.enrollment_number', 'c.label', 'se.label', 'bki.quantity', 'bki.date_issued', 'bki.return_date', 'bki.returned_at', 'bk.author', 'bk.subject', 'bk.rack_number', 'bk.book_number', 'bk.isbn_number', 'bk.price' );
		if ( isset( $_POST['order'] ) && isset( $columns[ $_POST['order']['0']['column'] ] ) ) {
			$order_by  = sanitize_text_field( $columns[ $_POST['order']['0']['column'] ] );
			$order_dir = sanitize_text_field( $_POST['order']['0']['dir'] );

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY bki.ID DESC';
		}

		// Limiting.
		$limit = '';
		if ( -1 != $_POST['length'] ) {
			$start  = absint( $_POST['start'] );
			$length = absint( $_POST['length'] );

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Library::fetch_book_issued_query_count( $school_id, $session_id, $restrict_to_section, false, $status_filter );

		// Total rows count.
		$total_rows_count = $wpdb->get_var( $rows_query );

		// Filtered rows count.
		if ( $condition ) {
			$filter_rows_count = $wpdb->get_var( $rows_query . ' AND (' . $condition . ')' );
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results( $query_filter . $limit );

		$data = array();

		if ( count( $filter_rows_limit ) ) {
			$policies = WLSM_M_Staff_Library::get_library_policies( $school_id );
			$can_return = WLSM_M_Staff_Library::can_return_books( $school_id );
			$can_renew  = WLSM_M_Staff_Library::can_renew_books( $school_id );

			foreach ( $filter_rows_limit as $row ) {
				$status_val = isset( $row->status ) ? $row->status : ( $row->returned_at ? 'returned' : 'issued' );
				$is_pending = empty( $row->returned_at ) && ( empty( $status_val ) || 'issued' === $status_val );

				$action_buttons = '';
				if ( $is_pending ) {
					if ( $can_return ) {
						$action_buttons .= '<a class="btn btn-sm btn-success wlsm-font-bold wlsm-font-small wlsm-mark-book-as-returned" data-nonce="' . esc_attr( wp_create_nonce( 'mark-book-as-returned-' . $row->ID ) ) . '" data-book-issued="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Mark as Returned', 'school-management' ) . '" data-close="' . esc_attr__( 'Close', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Are you sure to mark this book as returned from student.', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Mark as Returned', 'school-management' ) . '">' . esc_html__( 'Return', 'school-management' ) . '</a> ';
					}
					if ( $can_renew ) {
						$action_buttons .= '<a class="btn btn-sm btn-info wlsm-font-bold wlsm-font-small wlsm-renew-book" data-nonce="' . esc_attr( wp_create_nonce( 'renew-book-' . $row->ID ) ) . '" data-book-issued="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Renew Book', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Extend the return date for this book?', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Renew', 'school-management' ) . '">' . esc_html__( 'Renew', 'school-management' ) . '</a> ';
					}
					if ( $can_return ) {
						$action_buttons .= '<a class="btn btn-sm btn-warning wlsm-font-bold wlsm-font-small wlsm-mark-book-lost" data-nonce="' . esc_attr( wp_create_nonce( 'mark-book-lost-' . $row->ID ) ) . '" data-book-issued="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Mark as Lost', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Mark this book as lost? A fine invoice may be created.', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Mark Lost', 'school-management' ) . '">' . esc_html__( 'Lost', 'school-management' ) . '</a> ';
						$action_buttons .= '<a class="btn btn-sm btn-secondary wlsm-font-bold wlsm-font-small wlsm-mark-book-damaged" data-nonce="' . esc_attr( wp_create_nonce( 'mark-book-damaged-' . $row->ID ) ) . '" data-book-issued="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Mark as Damaged', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Mark this book as damaged? A fine invoice may be created.', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Mark Damaged', 'school-management' ) . '">' . esc_html__( 'Damaged', 'school-management' ) . '</a> ';
					}
				} elseif ( $row->returned_at ) {
					$action_buttons .= '<span class="text-secondary wlsm-font-small">' . esc_html( WLSM_Config::get_date_text( $row->returned_at ) ) . '</span> ';
				}

				$delete_button = WLSM_M_Role::can('delete_library') ?
    '<a class="text-danger wlsm-delete-book-issued" data-nonce="' . esc_attr( wp_create_nonce( 'delete-book-issued-' . $row->ID ) ) . '" data-book-issued="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr__( ! empty( $policies['soft_delete_issues'] ) ? __( 'This will void the issue record.', 'school-management' ) : __( 'This will delete the record.', 'school-management' ) ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Confirm', 'school-management' ) . '"><span class="dashicons dashicons-trash"></span></a>' :
    '<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				$renewal_text = isset( $row->renewal_count ) && absint( $row->renewal_count ) ? ' <small class="text-muted">(' . sprintf( esc_html__( 'Renewed %d', 'school-management' ), absint( $row->renewal_count ) ) . ')</small>' : '';

				// Table columns.
				$data[] = array(
					esc_html( WLSM_M_Staff_Library::get_book_title( $row->title ) ),
					esc_html( WLSM_M_Staff_Class::get_name_text( $row->student_name ) ),
					esc_html( $row->enrollment_number ),
					esc_html( WLSM_M_Class::get_label_text( $row->class_label ) ),
					esc_html( WLSM_M_Staff_Class::get_section_label_text( $row->section_label ) ),
					esc_html( WLSM_M_Staff_Library::get_book_quantity( $row->issued_quantity ) ),
					esc_html( WLSM_Config::get_date_text( $row->date_issued ) ),
					esc_html( WLSM_Config::get_date_text( $row->return_date ) ) . $renewal_text,
					WLSM_M_Staff_Library::get_book_issued_status_text( $row->returned_at, $row->return_date, $status_val ),
					esc_html( WLSM_M_Staff_Library::get_book_author( $row->author ) ),
					esc_html( WLSM_M_Staff_Library::get_book_subject( $row->subject ) ),
					esc_html( WLSM_M_Staff_Library::get_book_rack_number( $row->rack_number ) ),
					esc_html( WLSM_M_Staff_Library::get_book_number( $row->book_number ) ),
					esc_html( WLSM_M_Staff_Library::get_book_isbn_number( $row->isbn_number ) ),
					esc_html( WLSM_Config::get_money_text( $row->price, $school_id  ) ),
					$action_buttons . $delete_button
				);
			}
		}

		$output = array(
			'draw'            => intval( $_POST['draw'] ),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data
		);

		echo json_encode( $output );
		die();
	}

	public static function delete_book_issued() {
		$current_user = WLSM_M_Role::can( 'delete_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );

		try {
			ob_start();
			global $wpdb;

			$book_issued_id = isset( $_POST['book_issued_id'] ) ? absint( $_POST['book_issued_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'delete-book-issued-' . $book_issued_id ], 'delete-book-issued-' . $book_issued_id ) ) {
				die();
			}

			$book_issued = WLSM_M_Staff_Library::get_book_issued( $school_id, $session_id, $book_issued_id );

			if ( ! $book_issued ) {
				throw new Exception( esc_html__( 'Record not found.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			wp_send_json_error( ! empty( $buffer ) ? $buffer : $exception->getMessage() );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			if ( ! empty( $policies['soft_delete_issues'] ) ) {
				$now = current_time( 'Y-m-d H:i:s' );
				$success = $wpdb->update(
					WLSM_BOOKS_ISSUED,
					array(
						'status'     => 'void',
						'voided_at'  => $now,
						'voided_by'  => get_current_user_id(),
						'updated_at' => $now,
					),
					array( 'ID' => $book_issued_id )
				);
				$message = esc_html__( 'Issue record voided successfully.', 'school-management' );
			} else {
				$success = $wpdb->delete( WLSM_BOOKS_ISSUED, array( 'ID' => $book_issued_id ) );
				$message = esc_html__( 'Record deleted successfully.', 'school-management' );
			}

			$exception = ob_get_clean();
			if ( ! empty( $exception ) ) {
				throw new Exception( $exception );
			}

			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			$wpdb->query( 'COMMIT;' );

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function mark_book_as_returned() {
		$auth = WLSM_M_Role::can( array( 'return_books', 'view_library', 'issue_books' ) );
		if ( ! $auth ) {
			die();
		}

		$school_id  = $auth['school']['id'];
		$session_id = $auth['session']['ID'];

		if ( ! WLSM_M_Staff_Library::can_return_books( $school_id ) ) {
			wp_send_json_error( esc_html__( 'You do not have permission to return books.', 'school-management' ) );
		}

		$policies = WLSM_M_Staff_Library::get_library_policies( $school_id );

		try {
			ob_start();
			global $wpdb;

			$book_issued_id = isset( $_POST['book_issued_id'] ) ? absint( $_POST['book_issued_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'mark-book-as-returned-' . $book_issued_id ], 'mark-book-as-returned-' . $book_issued_id ) ) {
				die();
			}

			$book_issued = WLSM_M_Staff_Library::get_book_issued( $school_id, $session_id, $book_issued_id );

			if ( ! $book_issued ) {
				throw new Exception( esc_html__( 'Record not found.', 'school-management' ) );
			}

			if ( $book_issued->returned_at || in_array( $book_issued->status, array( 'returned', 'void', 'lost', 'damaged' ), true ) ) {
				throw new Exception( esc_html__( 'Book was already marked as returned.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			wp_send_json_error( ! empty( $buffer ) ? $buffer : $exception->getMessage() );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			$now = current_time( 'Y-m-d H:i:s' );
			$fine_amount = WLSM_M_Staff_Library::calculate_overdue_fine( $book_issued->return_date, $policies, $book_issued->quantity );
			$fine_invoice_id = null;

			if ( $fine_amount > 0 && ! empty( $policies['auto_create_fine_invoice'] ) ) {
				$fine_invoice_id = WLSM_M_Staff_Library::create_fine_invoice(
					$school_id,
					$book_issued->student_record_id,
					$fine_amount,
					sprintf( __( 'Library overdue fine: %s', 'school-management' ), $book_issued->title ),
					sprintf( __( 'Overdue return for book "%s".', 'school-management' ), $book_issued->title )
				);
			}

			$data = array(
				'returned_at'  => $now,
				'returned_by'  => get_current_user_id(),
				'status'       => 'returned',
				'fine_amount'  => $fine_amount > 0 ? $fine_amount : null,
				'updated_at'   => $now,
			);
			if ( $fine_invoice_id ) {
				$data['fine_invoice_id'] = $fine_invoice_id;
			}

			$success = $wpdb->update(
				WLSM_BOOKS_ISSUED,
				$data,
				array( 'ID' => $book_issued_id )
			);

			$message = esc_html__( 'Book has been marked as returned.', 'school-management' );
			if ( $fine_amount > 0 ) {
				$message .= ' ' . sprintf(
					/* translators: %s: fine amount */
					esc_html__( 'Fine applied: %s', 'school-management' ),
					WLSM_Config::get_money_text( $fine_amount, $school_id )
				);
			}

			$exception = ob_get_clean();
			if ( ! empty( $exception ) ) {
				throw new Exception( $exception );
			}

			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			$wpdb->query( 'COMMIT;' );

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function renew_book() {
		$current_user = WLSM_M_Role::can( array( 'renew_books', 'issue_books', 'return_books' ) );
		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );

		if ( empty( $policies['allow_renewal'] ) ) {
			wp_send_json_error( esc_html__( 'Book renewals are disabled.', 'school-management' ) );
		}

		try {
			ob_start();
			global $wpdb;

			$book_issued_id = isset( $_POST['book_issued_id'] ) ? absint( $_POST['book_issued_id'] ) : 0;
			if ( ! wp_verify_nonce( $_POST[ 'renew-book-' . $book_issued_id ], 'renew-book-' . $book_issued_id ) ) {
				die();
			}

			$book_issued = WLSM_M_Staff_Library::get_book_issued( $school_id, $session_id, $book_issued_id );
			if ( ! $book_issued || $book_issued->returned_at || 'issued' !== ( $book_issued->status ? $book_issued->status : 'issued' ) ) {
				throw new Exception( esc_html__( 'Record not found or not renewable.', 'school-management' ) );
			}

			$renewal_count = absint( $book_issued->renewal_count );
			$max_renewals  = absint( $policies['max_renewals'] );
			if ( $max_renewals > 0 && $renewal_count >= $max_renewals ) {
				throw new Exception( esc_html__( 'Maximum renewals reached for this issue.', 'school-management' ) );
			}

			$renewal_days = max( 1, absint( $policies['renewal_days'] ) );
			$base_date = $book_issued->return_date ? $book_issued->return_date : current_time( 'Y-m-d' );
			$new_return = date( 'Y-m-d', strtotime( $base_date . ' +' . $renewal_days . ' days' ) );

			$wpdb->query( 'BEGIN;' );
			$success = $wpdb->update(
				WLSM_BOOKS_ISSUED,
				array(
					'return_date'   => $new_return,
					'renewal_count' => $renewal_count + 1,
					'updated_at'    => current_time( 'Y-m-d H:i:s' ),
				),
				array( 'ID' => $book_issued_id )
			);

			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				throw new Exception( $buffer );
			}
			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			$wpdb->query( 'COMMIT;' );
			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: %s: new return date */
					esc_html__( 'Book renewed. New return date: %s', 'school-management' ),
					WLSM_Config::get_date_text( $new_return )
				),
			) );
		} catch ( Exception $exception ) {
			if ( isset( $wpdb ) ) {
				$wpdb->query( 'ROLLBACK;' );
			}
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function mark_book_lost_or_damaged() {
		$current_user = WLSM_M_Role::can( array( 'return_books', 'view_library', 'issue_books' ) );
		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );
		$status     = isset( $_POST['issue_status'] ) ? sanitize_text_field( $_POST['issue_status'] ) : 'lost';
		if ( ! in_array( $status, array( 'lost', 'damaged' ), true ) ) {
			$status = 'lost';
		}

		$nonce_key = 'lost' === $status ? 'mark-book-lost-' : 'mark-book-damaged-';

		try {
			ob_start();
			global $wpdb;

			$book_issued_id = isset( $_POST['book_issued_id'] ) ? absint( $_POST['book_issued_id'] ) : 0;
			if ( ! wp_verify_nonce( $_POST[ $nonce_key . $book_issued_id ], $nonce_key . $book_issued_id ) ) {
				die();
			}

			$book_issued = WLSM_M_Staff_Library::get_book_issued( $school_id, $session_id, $book_issued_id );
			if ( ! $book_issued || $book_issued->returned_at ) {
				throw new Exception( esc_html__( 'Record not found.', 'school-management' ) );
			}

			$wpdb->query( 'BEGIN;' );
			$now = current_time( 'Y-m-d H:i:s' );
			$fine_amount = 0;
			$fine_invoice_id = null;

			if ( ! empty( $policies['enable_fines'] ) && ! empty( $policies['auto_create_fine_invoice'] ) && floatval( $book_issued->price ) > 0 ) {
				$fine_amount = floatval( $book_issued->price ) * max( 1, absint( $book_issued->quantity ) );
				$fine_invoice_id = WLSM_M_Staff_Library::create_fine_invoice(
					$school_id,
					$book_issued->student_record_id,
					$fine_amount,
					sprintf(
						'lost' === $status ? __( 'Library lost book fine: %s', 'school-management' ) : __( 'Library damaged book fine: %s', 'school-management' ),
						$book_issued->title
					),
					sprintf( __( 'Book marked as %s.', 'school-management' ), $status )
				);
			}

			$data = array(
				'status'      => $status,
				'returned_at' => $now,
				'returned_by' => get_current_user_id(),
				'fine_amount' => $fine_amount > 0 ? $fine_amount : null,
				'updated_at'  => $now,
			);
			if ( $fine_invoice_id ) {
				$data['fine_invoice_id'] = $fine_invoice_id;
			}

			$success = $wpdb->update( WLSM_BOOKS_ISSUED, $data, array( 'ID' => $book_issued_id ) );
			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			// Lost copies leave inventory permanently.
			if ( 'lost' === $status ) {
				$qty_lost = max( 1, absint( $book_issued->quantity ) );
				$wpdb->query(
					$wpdb->prepare(
						'UPDATE ' . WLSM_BOOKS . ' SET quantity = GREATEST(0, CAST(quantity AS SIGNED) - %d), updated_at = %s WHERE ID = %d',
						$qty_lost,
						$now,
						$book_issued->book_id
					)
				);
			}

			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				throw new Exception( $buffer );
			}

			$wpdb->query( 'COMMIT;' );

			$message = 'lost' === $status
				? esc_html__( 'Book marked as lost.', 'school-management' )
				: esc_html__( 'Book marked as damaged.', 'school-management' );
			if ( $fine_amount > 0 ) {
				$message .= ' ' . sprintf( esc_html__( 'Fine invoice created: %s', 'school-management' ), WLSM_Config::get_money_text( $fine_amount, $school_id ) );
			}

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			if ( isset( $wpdb ) ) {
				$wpdb->query( 'ROLLBACK;' );
			}
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function send_library_due_reminders() {
		$current_user = WLSM_M_Role::can( array( 'issue_books', 'view_library', 'return_books' ) );
		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$policies   = WLSM_M_Staff_Library::get_library_policies( $school_id );

		if ( empty( $policies['send_due_reminders'] ) ) {
			wp_send_json_error( esc_html__( 'Due reminders are disabled in library settings.', 'school-management' ) );
		}

		if ( ! wp_verify_nonce( $_POST['nonce'], 'send-library-due-reminders' ) ) {
			die();
		}

		global $wpdb;
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Email.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_SMS.php';

		$days_before = absint( $policies['reminder_days_before'] );
		$target_date = date( 'Y-m-d', strtotime( '+' . $days_before . ' days', current_time( 'timestamp' ) ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bki.ID, bki.return_date, bk.title, sr.name as student_name, sr.email, sr.phone FROM ' . WLSM_BOOKS_ISSUED . ' as bki
				JOIN ' . WLSM_BOOKS . ' as bk ON bk.ID = bki.book_id
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = bki.student_record_id
				WHERE sr.session_id = %d AND bk.school_id = %d AND bki.return_date = %s AND ' . WLSM_M_Staff_Library::pending_issue_where( 'bki' ),
				$session_id,
				$school_id,
				$target_date
			)
		);

		$sent = 0;
		$school_name = isset( $current_user['school']['name'] ) ? $current_user['school']['name'] : get_bloginfo( 'name' );

		foreach ( $rows as $row ) {
			$subject = sprintf( __( 'Library book due reminder: %s', 'school-management' ), $row->title );
			$body = sprintf(
				__( "Dear %1\$s,\n\nThis is a reminder that the book \"%2\$s\" is due on %3\$s.\n\nRegards,\n%4\$s", 'school-management' ),
				$row->student_name,
				$row->title,
				WLSM_Config::get_date_text( $row->return_date ),
				$school_name
			);

					if ( ! empty( $row->email ) ) {
						WLSM_Email::send_email( $school_id, $row->email, $subject, nl2br( esc_html( $body ) ), $row->student_name );
						$sent++;
					}
					if ( ! empty( $row->phone ) ) {
						WLSM_SMS::send_sms( $school_id, $row->phone, $body, '' );
					}
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: number sent */
				esc_html__( 'Due reminders processed for %d record(s).', 'school-management' ),
				$sent
			),
		) );
	}

	public static function fetch_library_cards() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$current_school 		= $current_user['school'];
		$restrict_to_section 	= WLSM_M_Role::restrict_to_section($current_school);

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Library::get_library_cards_page_url();

		$query = WLSM_M_Staff_Library::fetch_library_card_query( $school_id, $session_id, $restrict_to_section );

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Library::fetch_library_card_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if ( isset( $_POST['search']['value'] ) ) {
			$search_value = sanitize_text_field( $_POST['search']['value'] );
			if ( '' !== $search_value ) {
				$condition .= '' .
				'(sr.name LIKE "%' . $search_value . '%") OR ' .
				'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
				'(c.label LIKE "%' . $search_value . '%") OR ' .
				'(se.label LIKE "%' . $search_value . '%") OR ' .
				'(lc.card_number LIKE "%' . $search_value . '%")';

				$date_issued = DateTime::createFromFormat( WLSM_Config::date_format(), $search_value );

				if ( $date_issued ) {
					$format_date_issued = 'Y-m-d';
				} else {
					if ( 'd-m-Y' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'm-Y', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'd/m/Y' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'm/Y', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'Y-m-d' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'Y-m', $search_value );
							$format_date_issued = 'Y-m';
						}
					} elseif ( 'Y/m/d' === WLSM_Config::date_format() ) {
						if ( ! $date_issued ) {
							$date_issued        = DateTime::createFromFormat( 'Y/m', $search_value );
							$format_date_issued = 'Y-m';
						}
					}

					if ( ! $date_issued ) {
						$date_issued        = DateTime::createFromFormat( 'Y', $search_value );
						$format_date_issued = 'Y';
					}
				}

				if ( $date_issued && isset( $format_date_issued ) ) {
					$date_issued = $date_issued->format( $format_date_issued );
					$date_issued = ' OR (lc.date_issued LIKE "%' . $date_issued . '%")';

					$condition .= $date_issued;
				}

				$query_filter .= ( ' HAVING ' . $condition );
			}
		}

		// Ordering.
		$columns = array( 'lc.card_number', 'sr.name', 'sr.enrollment_number', 'c.label', 'se.label', 'lc.date_issued' );
		if ( isset( $_POST['order'] ) && isset( $columns[ $_POST['order']['0']['column'] ] ) ) {
			$order_by  = sanitize_text_field( $columns[ $_POST['order']['0']['column'] ] );
			$order_dir = sanitize_text_field( $_POST['order']['0']['dir'] );

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY lc.ID DESC';
		}

		// Limiting.
		$limit = '';
		if ( -1 != $_POST['length'] ) {
			$start  = absint( $_POST['start'] );
			$length = absint( $_POST['length'] );

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Library::fetch_library_card_query_count( $school_id, $session_id, $restrict_to_section );

		// Total rows count.
		$total_rows_count = $wpdb->get_var( $rows_query );

		// Filtered rows count.
		if ( $condition ) {
			$filter_rows_count = $wpdb->get_var( $rows_query . ' AND (' . $condition . ')' );
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results( $query_filter . $limit );

		$data = array();

		if ( count( $filter_rows_limit ) ) {
			foreach ( $filter_rows_limit as $row ) {

				$delete_button = WLSM_M_Role::can('delete_library') ?
    '<a class="text-danger wlsm-delete-library-card" data-nonce="' . esc_attr( wp_create_nonce( 'delete-library-card-' . $row->ID ) ) . '" data-library-card="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr__( 'This will delete the library card.', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Confirm', 'school-management' ) . '"><span class="dashicons dashicons-trash"></span></a>' :
    '<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				// Table columns.
				$data[] = array(
					esc_html( $row->card_number ),
					esc_html( WLSM_M_Staff_Class::get_name_text( $row->student_name ) ),
					esc_html( $row->enrollment_number ),
					esc_html( WLSM_M_Class::get_label_text( $row->class_label ) ),
					esc_html( WLSM_M_Staff_Class::get_section_label_text( $row->section_label ) ),
					esc_html( WLSM_Config::get_date_text( $row->date_issued ) ),
					'<a class="text-success wlsm-print-library-card" data-nonce="' . esc_attr( wp_create_nonce( 'print-library-card-' . $row->ID ) ) . '" data-library-card="' . esc_attr( $row->ID ) . '" href="#" data-message-title="' . esc_attr__( 'Print Library Card', 'school-management' ) . '" data-close="' . esc_attr__( 'Close', 'school-management' ) . '"><i class="fas fa-print"></i></a>',
					$delete_button
				);
			}
		}

		$output = array(
			'draw'            => intval( $_POST['draw'] ),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data
		);

		echo json_encode( $output );
		die();
	}

	public static function manage_library_cards() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		if ( ! wp_verify_nonce( $_POST[ 'nonce' ], 'manage-library-cards' ) ) {
			die();
		}

		try {
			ob_start();
			global $wpdb;

			$class_id   = isset( $_POST['class_id'] ) ? absint( $_POST['class_id'] ) : 0;
			$section_id = isset( $_POST['section_id'] ) ? absint( $_POST['section_id'] ) : 0;

			$date_issued = isset( $_POST['date_issued'] ) ? DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['date_issued'] ) ) : NULL;

			// Start validation.
			$errors = array();

			if ( empty( $class_id ) ) {
				$errors['class_id'] = esc_html__( 'Please select a class.', 'school-management' );
			} else {
				$class_school = WLSM_M_School::get_class_school( $class_id, $school_id );
				if ( ! $class_school ) {
					$errors['class_id'] = esc_html__( 'Class not found.', 'school-management' );
				} else {
					$class_school_id = $class_school->ID;
					if ( ! empty( $section_id ) ) {
						$section = WLSM_M_Staff_Class::fetch_section( $school_id, $section_id, $class_school_id );
						if ( ! $section ) {
							$errors['section_id'] = esc_html__( 'Section not found.', 'school-management' );
						} else {
							$section_label = $section->label;
						}
					} else {
						$section_label = esc_html__( 'All Sections', 'school-management' );
					}
				}
			}

			if ( empty( $date_issued ) ) {
				$errors['date_issued'] = esc_html__( 'Please specify date issued.', 'school-management' );
			} else {
				$date_issued = $date_issued->format( 'Y-m-d' );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		if ( count( $errors ) < 1 ) {
			try {
				ob_start();

				if ( ! $section_id ) {
					// Get class students in current session.
					$students = WLSM_M_Staff_Class::get_class_students( $school_id, $session_id, $class_id );
				} else {
					// Get section students in current session.
					$students = WLSM_M_Staff_Class::get_section_students( $school_id, $session_id, $section_id );
				}

				$all_student_ids = array_map( function( $student ) {
					return $student->ID;
				}, $students );

				// Get saved library cards.
				$all_student_ids_count = count( $all_student_ids );

				$place_holders = array_fill( 0, $all_student_ids_count, '%s' );

				$all_student_ids_format = implode( ', ', $place_holders );

				$saved_library_cards = $wpdb->get_results( $wpdb->prepare( 'SELECT student_record_id FROM ' . WLSM_LIBRARY_CARDS . ' WHERE student_record_id IN (' . $all_student_ids_format . ')', $all_student_ids ), OBJECT_K );

				$students = array_filter( $students, function ( $student ) use ( $saved_library_cards ) {
					if ( isset( $saved_library_cards[ $student->ID ] ) ) {
						return false;
					}
					return true;
				});

				if ( count( $students ) ) {
				?>
				<div class="wlsm-students-library-cards-box">
					<div class="wlsm-students-library-cards">
						<input type="hidden" name="class_id_final" value="<?php echo esc_attr( $class_id ); ?>">
						<input type="hidden" name="section_id_final" value="<?php echo esc_attr( $section_id ); ?>">
						<input type="hidden" name="date_issued_final" value="<?php echo esc_attr( $_POST['date_issued'] ); ?>">

						<!-- Students library cards. -->
						<div class="wlsm-form-section">
							<div class="wlsm-form-sub-heading-small wlsm-font-bold">
								<span>
								<?php
								printf(
									wp_kses(
										/* translators: 1: class label, 2: section label */
										__( 'Library Cards - Class: <span class="text-secondary">%1$s</span> | Section: <span class="text-secondary">%2$s</span>', 'school-management' ),
										array( 'span' => array( 'class' => array() ) )
									),
									esc_html( WLSM_M_Class::get_label_text( $class_school->label ) ),
									esc_html( WLSM_M_Staff_Class::get_section_label_text( $section_label ) )
								);
								?>
								</span>
								<span class="float-md-right">
								<?php
								printf(
									wp_kses(
										/* translators: %s: date issued */
										__( 'Date Issued: <span class="text-dark wlsm-font-bold">%s</span>', 'school-management' ),
										array( 'span' => array( 'class' => array() ) )
									),
									esc_html( WLSM_Config::get_date_text( $date_issued ) )
								);
								?>
								</span>
							</div>
							<div class="table-responsive w-100">
								<table class="table table-bordered wlsm-students-library-cards-table">
									<thead>
										<tr class="bg-primary text-white">
											<th><input type="checkbox" name="select_all" id="wlsm-select-all" value="1"></th>
											<th><?php esc_html_e( 'Enrollment Number', 'school-management' ); ?></th>
											<th><?php esc_html_e( 'Student Name', 'school-management' ); ?></th>
											<th><?php esc_html_e( 'Section', 'school-management' ); ?></th>
											<th><?php esc_html_e( 'Roll Number', 'school-management' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php
										foreach ( $students as $row ) {
										?>
										<tr>
											<td>
												<input type="checkbox" class="wlsm-select-single" name="student[<?php echo esc_attr( $row->ID ); ?>]" value="<?php echo esc_attr( $row->ID ); ?>">
											</td>
											<td>
												<?php echo esc_html( $row->enrollment_number ); ?>
											</td>
											<td>
												<?php echo esc_html( WLSM_M_Staff_Class::get_name_text( $row->name ) ); ?>
											</td>
											<td>
												<?php echo esc_html( WLSM_M_Staff_Class::get_section_label_text( $row->section_label ) ); ?>
											</td>
											<td>
												<?php echo esc_html( WLSM_M_Staff_Class::get_roll_no_text( $row->roll_number ) ); ?>
											</td>
										</tr>
										<?php
										}
										?>
									</tbody>
								</table>
							</div>
						</div>

						<div class="row mt-2 mb-2">
							<div class="col-md-12 text-center">
								<?php
								printf(
									wp_kses(
										/* translators: %s: date issued */
										__( 'Date Issued: <span class="wlsm-font-bold">%s</span>', 'school-management' ),
										array( 'span' => array( 'class' => array() ) )
									),
									esc_html( WLSM_Config::get_date_text( $date_issued ) )
								);
								?>
							</div>
						</div>

						<div class="row mt-2">
							<div class="col-md-12 text-center">
								<button type="submit" class="btn btn-sm btn-success" id="wlsm-issue-library-cards-btn" data-message-title="<?php esc_attr_e( 'Confirm!', 'school-management' ); ?>" data-message-content="<?php esc_attr_e( 'Are you sure to issue library cards for selected students?', 'school-management' ); ?>" data-submit="<?php esc_attr_e( 'Issue Library Cards', 'school-management' ); ?>" data-cancel="<?php esc_attr_e( 'Cancel', 'school-management' ); ?>">
									<i class="fas fa-id-card"></i>&nbsp;
									<?php esc_html_e( 'Issue Library Cards', 'school-management' ); ?>
								</button>
							</div>
						</div>
					</div>
				</div>
				<?php
				} else {
				?>
				<div class="alert alert-warning wlsm-font-bold">
					<i class="fas fa-exclamation-triangle"></i>
					<?php esc_html_e( 'There is no student without library card in this class or section.', 'school-management' ); ?>
				</div>
				<?php
				}
				$html = ob_get_clean();

				wp_send_json_success( array( 'html' => $html ) );

			} catch ( Exception $exception ) {
				$buffer = ob_get_clean();
				if ( ! empty( $buffer ) ) {
					$response = $buffer;
				} else {
					$response = $exception->getMessage();
				}
				wp_send_json_error( $response );
			}
		}
		wp_send_json_error( $errors );
	}

	public static function issue_library_cards() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		if ( ! wp_verify_nonce( $_POST[ 'issue-library-cards' ], 'issue-library-cards' ) ) {
			die();
		}

		try {
			ob_start();
			global $wpdb;

			$class_id   = isset( $_POST['class_id_final'] ) ? absint( $_POST['class_id_final'] ) : 0;
			$section_id = isset( $_POST['section_id_final'] ) ? absint( $_POST['section_id_final'] ) : 0;

			$date_issued = isset( $_POST['date_issued_final'] ) ? DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['date_issued_final'] ) ) : NULL;

			// Start validation.
			if ( empty( $class_id ) ) {
				throw new Exception( esc_html__( 'Please select a class.', 'school-management' ) );
			} else {
				$class_school = WLSM_M_School::get_class_school( $class_id, $school_id );
				if ( ! $class_school ) {
					throw new Exception( esc_html__( 'Class not found.', 'school-management' ) );
				} else {
					$class_school_id = $class_school->ID;
					if ( ! empty( $section_id ) ) {
						$section = WLSM_M_Staff_Class::get_section( $school_id, $section_id, $class_school_id );
						if ( ! $class_school ) {
							throw new Exception( esc_html__( 'Section not found.', 'school-management' ) );
						}
					}
				}
			}

			if ( empty( $date_issued ) ) {
				throw new Exception( esc_html__( 'Please specify date.', 'school-management' ) );
			} else {
				$date_issued = $date_issued->format( 'Y-m-d' );
			}

			if ( ! $section_id ) {
				// Get class students in current session.
				$students = WLSM_M_Staff_Class::get_class_students( $school_id, $session_id, $class_id );
			} else {
				// Get section students in current session.
				$students = WLSM_M_Staff_Class::get_section_students( $school_id, $session_id, $section_id );
			}

			$all_student_ids = array_map( function( $student ) {
				return $student->ID;
			}, $students );

			// Get saved library cards.
			$all_student_ids_count = count( $all_student_ids );

			$place_holders = array_fill( 0, $all_student_ids_count, '%s' );

			$all_student_ids_format = implode( ', ', $place_holders );

			$saved_library_cards = $wpdb->get_results( $wpdb->prepare( 'SELECT student_record_id FROM ' . WLSM_LIBRARY_CARDS . ' WHERE student_record_id IN (' . $all_student_ids_format . ')', $all_student_ids ), OBJECT_K );

			$students = array_filter( $students, function ( $student ) use ( $saved_library_cards ) {
				if ( isset( $saved_library_cards[ $student->ID ] ) ) {
					return false;
				}
				return true;
			});

			$student_ids         = ( isset( $_POST['student'] ) && is_array( $_POST['student'] ) ) ? $_POST['student'] : array();
			$card_number_prefix  = isset( $_POST['card_number_prefix'] ) ? sanitize_text_field( $_POST['card_number_prefix'] ) : '';
			$staring_card_number = isset( $_POST['staring_card_number'] ) ? absint( $_POST['staring_card_number'] ) : 1;

			$student_ids_keys = array_keys( $student_ids );

			if ( empty( $staring_card_number ) ) {
				wp_send_json_error( esc_html__( 'Please provide starting library card number.', 'school-management' ) );
			}

			$first_card_number = $card_number_prefix . $staring_card_number;

			if ( strlen( $first_card_number ) > 47 ) {
				wp_send_json_error( esc_html__( 'Library card number length is too large.', 'school-management' ) );
			}

			if ( ! count( $student_ids ) ) {
				wp_send_json_error( esc_html__( 'Please select atleast one student.', 'school-management' ) );
			} else if ( ( array_intersect( $student_ids, $all_student_ids ) != $student_ids ) || ( $student_ids_keys != array_values( $student_ids ) ) ) {
				wp_send_json_error( esc_html__( 'Please select valid students.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			$library_card_data = array(
				'date_issued' => $date_issued,
			);

			foreach ( $student_ids_keys as $student_id ) {
				if ( isset( $students[ $student_id ] ) ) {
					$student = $students[ $student_id ];

					$library_card_data['student_record_id'] = $student_id;
					$library_card_data['card_number']       = $card_number_prefix . $staring_card_number;

					// Checks if library card number already exists in this session.
					$library_card_number_exists = $wpdb->get_row(
						$wpdb->prepare(
							'SELECT lc.ID FROM ' . WLSM_LIBRARY_CARDS . ' as lc
							JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id
							JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
							JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
							JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
							WHERE cs.school_id = %d AND ss.ID = %d AND lc.card_number = %s', $school_id, $session_id, $library_card_data['card_number']
						)
					);

					if ( $library_card_number_exists ) {
						throw new Exception(
							sprintf(
								/* translators: %s: library card number */
								esc_html__( 'Library card number %s already exists for this session.', 'school-management' ),
								$library_card_data['card_number']
							)
						);
					}

					// Checks if student library card already exists.
					$student_library_card_exists = $wpdb->get_row(
						$wpdb->prepare(
							'SELECT lc.ID FROM ' . WLSM_LIBRARY_CARDS . ' as lc
							JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = lc.student_record_id
							JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
							JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
							JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
							WHERE cs.school_id = %d AND ss.ID = %d AND sr.ID = %d', $school_id, $session_id, $student->ID
						)
					);

					if ( $student_library_card_exists ) {
						throw new Exception(
							sprintf(
								/* translators: %s: enrollment number */
								esc_html__( 'Student library card already exists for enrollment %s.', 'school-management' ),
								$student->enrollment_number
							)
						);
					}

					$library_card_data['created_at'] = current_time( 'Y-m-d H:i:s' );

					$success = $wpdb->insert( WLSM_LIBRARY_CARDS, $library_card_data );

					$staring_card_number++;
				} else {
					throw new Exception( esc_html__( 'Please select valid students.', 'school-management' ) );
				}
			}

			$wpdb->query( 'COMMIT;' );

			$message = esc_html__( 'Library cards issued successfully.', 'school-management' );

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function delete_library_card() {
		$current_user = WLSM_M_Role::can( 'delete_library' );

		if ( ! $current_user ) {
			die();
		}
		WLSM_Helper::check_demo();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$library_card_id = isset( $_POST['library_card_id'] ) ? absint( $_POST['library_card_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'delete-library-card-' . $library_card_id ], 'delete-library-card-' . $library_card_id ) ) {
				die();
			}

			// Checks if library card exists.
			$library_card = WLSM_M_Staff_Library::get_library_card( $school_id, $session_id, $library_card_id );

			if ( ! $library_card ) {
				throw new Exception( esc_html__( 'Library card not found.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		try {
			$wpdb->query( 'BEGIN;' );

			$success = $wpdb->delete( WLSM_LIBRARY_CARDS, array( 'ID' => $library_card_id ) );
			$message = esc_html__( 'Library card deleted successfully.', 'school-management' );

			$exception = ob_get_clean();
			if ( ! empty( $exception ) ) {
				throw new Exception( $exception );
			}

			if ( false === $success ) {
				throw new Exception( $wpdb->last_error );
			}

			$wpdb->query( 'COMMIT;' );

			wp_send_json_success( array( 'message' => $message ) );
		} catch ( Exception $exception ) {
			$wpdb->query( 'ROLLBACK;' );
			wp_send_json_error( $exception->getMessage() );
		}
	}

	public static function print_library_card() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$library_card_id = isset( $_POST['library_card_id'] ) ? absint( $_POST['library_card_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'print-library-card-' . $library_card_id ], 'print-library-card-' . $library_card_id ) ) {
				die();
			}

			// Checks if library card exists.
			$library_card = WLSM_M_Staff_Library::get_library_card( $school_id, $session_id, $library_card_id );

			if ( ! $library_card ) {
				throw new Exception( esc_html__( 'Library card not found.', 'school-management' ) );
			}

			// Checks if student exists.
			$student = WLSM_M_Staff_General::fetch_student( $school_id, $session_id, $library_card->student_record_id );

			if ( ! $student ) {
				throw new Exception( esc_html__( 'Student not found.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/library_card.php';
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	public static function view_library_card() {
		$current_user = WLSM_M_Role::can( 'view_library' );

		if ( ! $current_user ) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$student_id = isset( $_POST['student_id'] ) ? absint( $_POST['student_id'] ) : 0;

			if ( ! wp_verify_nonce( $_POST[ 'view-library-card' ], 'view-library-card' ) ) {
				die();
			}

			// Checks if student library card exists.
			$library_card = WLSM_M_Staff_Library::get_student_library_card( $school_id, $session_id, $student_id );

			if ( ! $library_card ) {
				throw new Exception( esc_html__( 'Library card not found.', 'school-management' ) );
			}

			// Checks if student exists.
			$student = WLSM_M_Staff_General::fetch_student( $school_id, $session_id, $library_card->student_record_id );

			if ( ! $student ) {
				throw new Exception( esc_html__( 'Student not found.', 'school-management' ) );
			}

		} catch ( Exception $exception ) {
			$buffer = ob_get_clean();
			if ( ! empty( $buffer ) ) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error( $response );
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/library_card.php';
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}
}
