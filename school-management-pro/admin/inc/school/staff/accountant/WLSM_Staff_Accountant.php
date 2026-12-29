<?php
defined('ABSPATH') || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Class.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_General.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Accountant.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Invoice.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Notify.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Schedule.php';

class WLSM_Staff_Accountant {
	/**
	 * Backward-compatible wrapper for concession fee mappings.
	 *
	 * Some deployments may still call this method on WLSM_Staff_Accountant.
	 * Delegate to the model helper to avoid fatal errors.
	 */
	public static function get_concession_fee_mappings( $concession_id ) {
		return WLSM_M_Staff_Accountant::get_concession_fee_mappings( $concession_id );
	}

	public static function get_invoices() {

		$current_user   	= WLSM_M_Role::can('view_invoices');

		if ( !$current_user ) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_invoices = WLSM_M_Role::check_permission(array('delete_invoices'), $current_school['permissions']);
		$can_edit_invoices 	 = WLSM_M_Role::check_permission(array('edit_invoices'), $current_school['permissions']);

		$school_id     = $current_user['school']['id'];
		$session_id    = $current_user['session']['ID'];
		$session_label = $current_user['session']['label'];

		if (!isset($_POST['get-invoices']) || !wp_verify_nonce(wp_unslash($_POST['get-invoices']), 'get-invoices')) {
			if (wp_doing_ajax()) {
				wp_send_json(
					array(
						'draw'            => isset($_POST['draw']) ? intval($_POST['draw']) : 0,
						'recordsTotal'    => 0,
						'recordsFiltered' => 0,
						'data'            => array(),
						'error'           => 'bad_nonce',
					)
				);
			}
			die();
		}

		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		$draw_response = isset($_POST['draw']) ? intval($_POST['draw']) : 0;

		$output = array(
			'draw'            => $draw_response,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		// Match default UI (keyword search selected); empty POST often means DataTables-only payload.
		$search_students_by = isset($_POST['search_students_by']) ? sanitize_text_field(wp_unslash($_POST['search_students_by'])) : 'search_by_keyword';
		if ('' === $search_students_by) {
			$search_students_by = 'search_by_keyword';
		}

		$search_field   = isset($_POST['search_field']) ? sanitize_text_field($_POST['search_field']) : '';
		$search_keyword = isset($_POST['search_keyword']) ? sanitize_text_field($_POST['search_keyword']) : '';

		$class_id   = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
		$section_id = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
		// Collect payment form historically used name="sections[]"; keep compatibility.
		if (!$section_id && isset($_POST['sections'])) {
			$sections_raw = wp_unslash($_POST['sections']);
			if (is_array($sections_raw)) {
				foreach ($sections_raw as $sid) {
					if ('' !== (string) $sid && 'all' !== strtolower((string) $sid)) {
						$section_id = absint($sid);
						break;
					}
				}
			} elseif (is_string($sections_raw) && '' !== $sections_raw && 'all' !== strtolower($sections_raw)) {
				$section_id = absint($sections_raw);
			}
		}

		$student_id = 0;
		if (isset($_POST['student_id'])) {
			$student_raw = wp_unslash($_POST['student_id']);
			if (is_scalar($student_raw) && '' !== (string) $student_raw && 'all' !== strtolower((string) $student_raw)) {
				$student_id = absint($student_raw);
			}
		}

		// Collect page omits search mode radios; if class filters are present, treat as class search (not keyword-only).
		if ('search_by_keyword' === $search_students_by && $class_id) {
			$search_students_by = 'search_by_class';
		}
		$status     = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
		$term       = isset($_POST['term']) ? sanitize_text_field(wp_unslash($_POST['term'])) : '';
		$term       = trim((string) $term);
		if (in_array(strtolower($term), array('all', 'all_terms', 'null', 'undefined'), true)) {
			$term = '';
		}

		$search_all_sessions = !empty($_POST['search_all_sessions']);

		$invoices_table_mode = isset($_POST['invoices_table_mode']) ? sanitize_text_field(wp_unslash($_POST['invoices_table_mode'])) : '';

		try {
			ob_start();
			global $wpdb;

			// Start validation.
			$errors = array();

			if (!in_array($search_students_by, array('search_by_keyword', 'search_by_class', 'search_by_date'))) {
				throw new Exception(esc_html__('Please specify search criteria.', 'school-management'));
			}

			if ('search_by_keyword' === $search_students_by) {
				if (!empty($search_field) && empty($search_keyword)) {
					$errors['search_keyword'] = esc_html__('Please enter search keyword.', 'school-management');
				} else if (!empty($search_keyword) && empty($search_field)) {
					$errors['search_field'] = esc_html__('Please specify search field.', 'school-management');
				}

				$filter = array(
					'search_field'        => $search_field,
					'search_keyword'      => $search_keyword,
					'term'                => $term,
					'search_all_sessions' => $search_all_sessions,
				);
			} else if ('search_by_date' === $search_students_by) {
				$start_date = isset($_POST['start_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['start_date'])) : NULL;
				$end_date = isset($_POST['end_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['end_date'])) : NULL;

				if ($start_date) {
					$start_date = $start_date->format('Y-m-d');
				}
				if ($end_date) {
					$end_date = $end_date->format('Y-m-d');
				}

				if (empty($start_date)) {
					$errors['start_date'] = esc_html__('Please select date.', 'school-management');
				}
				if (empty($end_date)) {
					$errors['end_date'] = esc_html__('Please select date.', 'school-management');
				}

				$filter = array(
					'start_date'          => $start_date,
					'end_date'            => $end_date,
					'term'                => $term,
					'search_all_sessions' => $search_all_sessions,
				);
			} else {
				if (empty($class_id)) {
					$errors['class_id'] = esc_html__('Please select a class.', 'school-management');
				}

				$filter = array(
					'class_id'            => $class_id,
					'student_id'          => $student_id,
					'section_id'          => $section_id,
					'status'              => $status,
					'term'                => $term,
					'search_all_sessions' => $search_all_sessions,
				);

			}
		} catch (Exception $exception) {
			if ($from_table) {
				$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
				echo json_encode($output);
				die();
			}
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			if (!$from_table) {
				wp_send_json_success();
			}
			try {
				$filter['search_by'] = $search_students_by;

				$page_url = WLSM_M_Staff_Accountant::get_invoices_page_url();

				$sql_filter = $filter;
				if (!empty($term)) {
					$sql_filter['term'] = '';
				}

				$query = WLSM_M_Staff_Accountant::fetch_invoices_query($school_id, $session_id, $sql_filter);

				$query_filter = $query;

				// Grouping.
				$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_invoices_query_group_by();

				$query        .= $group_by;
				$query_filter .= $group_by;

				// Searching.
				$condition = '';
				if (isset($_POST['search']['value'])) {
					$search_value = sanitize_text_field($_POST['search']['value']);
					if ('' !== $search_value) {
						$condition .= '' .
							'(i.invoice_number LIKE "%' . $search_value . '%") OR ' .
							'(i.label LIKE "%' . $search_value . '%") OR ' .
							'(sr.name LIKE "%' . $search_value . '%") OR ' .
							'(sr.admission_number LIKE "%' . $search_value . '%") OR ' .
							'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
							'(sr.phone LIKE "%' . $search_value . '%") OR ' .
							'(c.label LIKE "%' . $search_value . '%") OR ' .
							'(se.label LIKE "%' . $search_value . '%")';

						$search_value_lowercase = strtolower($search_value);
						if (preg_match('/^paid$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_paid_key();
						} else if (preg_match('/^unpa(|i|id)$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_unpaid_key();
						} else if (preg_match('/^partially(| p| pa| pai| paid)$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_partially_paid_key();
						}

						if (isset($status)) {
							$condition .= ' OR (i.status = "' . $status . '")';
						}

						$date_issued = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

						if ($date_issued) {
							$format_date_issued = 'Y-m-d';
						} else {
							if ('d-m-Y' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('m-Y', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('d/m/Y' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('m/Y', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('Y-m-d' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('Y-m', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('Y/m/d' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('Y/m', $search_value);
									$format_date_issued = 'Y-m';
								}
							}

							if (!$date_issued) {
								$date_issued        = DateTime::createFromFormat('Y', $search_value);
								$format_date_issued = 'Y';
							}
						}

						if ($date_issued && isset($format_date_issued)) {
							$date_issued = $date_issued->format($format_date_issued);
							$date_issued = ' OR (i.date_issued LIKE "%' . $date_issued . '%")';

							$condition .= $date_issued;
						}

						$due_date = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

						if ($due_date) {
							$format_due_date = 'Y-m-d';
						} else {
							if ('d-m-Y' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('m-Y', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('d/m/Y' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('m/Y', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('Y-m-d' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('Y-m', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('Y/m/d' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('Y/m', $search_value);
									$format_due_date = 'Y-m';
								}
							}

							if (!$due_date) {
								$due_date        = DateTime::createFromFormat('Y', $search_value);
								$format_due_date = 'Y';
							}
						}

						if ($due_date && isset($format_due_date)) {
							$due_date = $due_date->format($format_due_date);
							$due_date = ' OR (i.due_date LIKE "%' . $due_date . '%")';

							$condition .= $due_date;
						}

						$query_filter .= (' HAVING ' . $condition);
					}
				}

				// Ordering (column index must match DataTables thead).
				if ('standard' === $invoices_table_mode) {
					$columns = array('sr.name', 'sr.admission_number', 'i.invoice_number', 'i.label', 'payable', 'paid', 'i.label', 'i.status', 'i.date_issued');
				} else {
					// Collect payment: checkbox col 0, action col 16; empty string = non-sortable.
					$columns = array(
						'',
						'sr.name',
						'sr.father_name',
						'sr.admission_number',
						'i.invoice_number',
						'i.label',
						'payable',
						'paid',
						'due',
						'i.status',
						'i.date_issued',
						'i.due_date',
						'sr.phone',
						'c.label',
						'se.label',
						'sr.enrollment_number',
						'',
					);
				}
				$order_applied = false;
				if (isset($_POST['order']) && isset($_POST['order'][0]['column'])) {
					$order_col = absint($_POST['order'][0]['column']);
					if (isset($columns[$order_col]) && is_string($columns[$order_col]) && '' !== $columns[$order_col]) {
						$order_by  = sanitize_text_field($columns[$order_col]);
						$order_dir = isset($_POST['order'][0]['dir']) ? sanitize_text_field(wp_unslash($_POST['order'][0]['dir'])) : 'desc';

						$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
						$order_applied = true;
					}
				}
				if (!$order_applied) {
					$query_filter .= ' ORDER BY i.ID DESC';
				}

				// Limiting.
				$start  = 0;
				$length = -1;
				$limit  = '';
				if (-1 != $_POST['length']) {
					$start  = absint($_POST['start']);
					$length = absint($_POST['length']);

					$limit  = ' LIMIT ' . $start . ', ' . $length;
				}

				$term_label = '-';
				if (!empty($term)) {
					$fee_terms  = WLSM_Helper::fee_term_list();
					$term_label = isset($fee_terms[$term]) ? $fee_terms[$term] : $term;

					$all_rows = $wpdb->get_results($query_filter);
					if (!is_array($all_rows)) {
						$all_rows = array();
					}

					$rows_matching_term = array();
					foreach ($all_rows as $row) {
						$fee_list_raw    = isset($row->invoice_fee_list) ? $row->invoice_fee_list : '';
						$class_for_terms = isset($row->student_class_id) ? absint($row->student_class_id) : 0;

						if (!WLSM_M_Staff_Accountant::invoice_fee_list_has_term($fee_list_raw, $term, $school_id, $session_id, $class_for_terms)) {
							continue;
						}

						$term_amounts = WLSM_M_Staff_Accountant::get_invoice_term_amounts_for_row(
							$fee_list_raw,
							isset($row->payable) ? (float) $row->payable : (float) $row->amount,
							isset($row->paid) ? (float) $row->paid : 0.0,
							$term,
							$school_id,
							$session_id,
							$class_for_terms
						);

						if ($term_amounts['payable'] <= 0 && $term_amounts['paid'] <= 0) {
							continue;
						}

						$row->payable = $term_amounts['payable'];
						$row->paid    = $term_amounts['paid'];
						$rows_matching_term[] = $row;
					}

					$total_rows_count  = count($rows_matching_term);
					$filter_rows_count = $total_rows_count;

					if (-1 != $_POST['length']) {
						$filter_rows_limit = array_slice($rows_matching_term, $start, $length);
					} else {
						$filter_rows_limit = $rows_matching_term;
					}
				} else {
					// Total query.
					$rows_query = WLSM_M_Staff_Accountant::fetch_invoices_query_count($school_id, $session_id, $filter);

					// Total rows count.
					$total_rows_count = $wpdb->get_var($rows_query);

					// Filtered rows count.
					if ($condition) {
						$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
					} else {
						$filter_rows_count = $total_rows_count;
					}

					// Filtered limit rows.
					$filter_rows_limit = $wpdb->get_results($query_filter . $limit);
					if (!is_array($filter_rows_limit)) {
						$filter_rows_limit = array();
					}
				}

				$data = array();
				if (count($filter_rows_limit)) {
					foreach ($filter_rows_limit as $row) {
						$due_amount = max(0, $row->payable - $row->paid);
						$collect_payment = (WLSM_M_Invoice::get_paid_key() !== $row->status) ? '<br><a href="' . esc_url($page_url . '&action=collect_payment&id=' . $row->ID . '#wlsm-fee-invoice-status') . '" class="btn wlsm-btn-xs btn-success">' . esc_html__('Collect Payment', 'school-management') . '</a>' : '';


						// Show edit action to anyone with the Edit Invoices permission, including for paid invoices.
						$edit = ($can_edit_invoices) ? '&nbsp;&nbsp; <a class="text-primary" href="' . esc_url($page_url . "&action=save&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>' : '';

						$fee_list_raw = isset($row->invoice_fee_list) ? $row->invoice_fee_list : '';
						$class_for_terms = isset($row->student_class_id) ? absint($row->student_class_id) : 0;
						if (!empty($term)) {
							$term_display = $term_label;
						} else {
							try {
								$term_display = WLSM_M_Staff_Accountant::get_invoice_terms_display_text($fee_list_raw, $school_id, $session_id, $class_for_terms);
							} catch (Throwable $e) {
								$term_display = '-';
							}
						}

						$student_name_display = WLSM_M_Staff_Class::get_name_text($row->student_name);
						if (!empty($row->student_session_id) && (int) $row->student_session_id !== (int) $session_id && !empty($row->session_label)) {
							$student_name_display .= ' (' . WLSM_M_Session::get_label_text($row->session_label) . ')';
						}

						$action_cell = '<a class="text-success wlsm-print-invoice" data-nonce="' . esc_attr(wp_create_nonce('print-invoice-' . $row->ID)) . '" data-invoice="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Print Invoice', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><i class="fas fa-print"></i></a>&nbsp;&nbsp;<a class="text-primary wlsm-send-invoice-email" data-nonce="' . esc_attr(wp_create_nonce('send-invoice-email-' . $row->ID)) . '" data-invoice-id="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Send Invoice Email', 'school-management') . '"><i class="fas fa-envelope"></i></a>' . $edit . ($can_delete_invoices ? ('&nbsp;&nbsp;
							<a class="text-danger wlsm-delete-invoice" data-nonce="' . esc_attr(wp_create_nonce('delete-invoice-' . $row->ID)) . '" data-invoice="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . sprintf(esc_attr__('This will delete the invoice along with payment detail if invoice is paid', 'school-management'), esc_html(WLSM_M_Session::get_label_text($session_label))) . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>') : '');

						if ('standard' === $invoices_table_mode) {
							$data[] = array(
								esc_html($student_name_display),
								esc_html(WLSM_M_Staff_Class::get_admission_no_text($row->admission_number)),
								esc_html($row->invoice_number),
								esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_title)),
								esc_html(WLSM_Config::get_money_text($row->payable, $school_id)),
								esc_html(WLSM_Config::get_money_text($row->paid, $school_id)),
								esc_html($term_display),
								wp_kses(
									WLSM_M_Invoice::get_status_text($row->status),
									array('span' => array('class' => array()))
								) . $collect_payment,
								esc_html(WLSM_Config::get_date_text($row->date_issued)),
								$action_cell,
							);
						} else {
							// Legacy layout (collect payments): thead has checkbox + phone/class/section/enrollment before action.
							$checkbox_cell = '';
							if ($can_delete_invoices) {
								$checkbox_cell = '<input type="checkbox" class="wlsm-select-single" name="bulk_data[]" value="' . esc_attr($row->ID) . '">';
							}

							$phone_val          = isset($row->phone) ? $row->phone : '';
							$class_val          = isset($row->class_label) ? $row->class_label : '';
							$section_val        = isset($row->section_label) ? $row->section_label : '';
							$enrollment_val     = isset($row->enrollment_number) ? $row->enrollment_number : '';

							$data[] = array(
								wp_kses(
									$checkbox_cell,
									array(
										'input' => array(
											'type'     => array(),
											'class'    => array(),
											'name'     => array(),
											'value'    => array(),
										),
									)
								),
								esc_html($student_name_display),
								esc_html(WLSM_M_Staff_Class::get_name_text($row->father_name)),
								esc_html(WLSM_M_Staff_Class::get_admission_no_text($row->admission_number)),
								esc_html($row->invoice_number),
								esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_title)),
								esc_html(WLSM_Config::get_money_text($row->payable, $school_id)),
								esc_html(WLSM_Config::get_money_text($row->paid, $school_id)),
								'<span class="wlsm-font-bold">' . esc_html(WLSM_Config::get_money_text($due_amount, $school_id)) . '</span>',
								wp_kses(
									WLSM_M_Invoice::get_status_text($row->status),
									array('span' => array('class' => array()))
								) . $collect_payment,
								esc_html(WLSM_Config::get_date_text($row->date_issued)),
								esc_html(WLSM_Config::get_date_text($row->due_date)),
								esc_html(WLSM_M_Staff_Class::get_phone_text($phone_val)),
								esc_html(WLSM_M_Class::get_label_text($class_val)),
								esc_html(WLSM_M_Staff_Class::get_section_label_text($section_val)),
								esc_html(WLSM_M_Staff_Class::get_admission_no_text($enrollment_val)),
								$action_cell,
							);
						}
					}
				}

				$export_filter = array(
					'search_students_by'  => $search_students_by,
					'search_field'        => $search_field,
					'search_keyword'      => $search_keyword,
					'class_id'            => $class_id,
					'section_id'          => $section_id,
					'student_id'          => $student_id,
					'status'              => $status,
					'term'                => $term,
					'search_all_sessions' => $search_all_sessions,
				);
				if ('standard' === $invoices_table_mode) {
					$export_filter['invoices_table_mode'] = 'standard';
				}

				$output = array(
					'draw'            => isset($_POST['draw']) ? intval($_POST['draw']) : 0,
					'recordsTotal'    => $total_rows_count,
					'recordsFiltered' => $filter_rows_count,
					'data'            => $data,
					'export'          => array(
						'nonce'  => wp_create_nonce('export-staff-invoices-table'),
						'action' => 'wlsm-export-staff-invoices-table',
						'filter' => json_encode($export_filter)
					)
				);

				echo json_encode($output);
				die();
			} catch (Exception $exception) {
				if ($from_table) {
					$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
					echo json_encode($output);
					die();
				}
				wp_send_json_error($exception->getMessage());
			}
		}

		if ($from_table) {
			$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
			echo json_encode($output);
			die();
		}
		if (defined('WP_DEBUG') && WP_DEBUG) {
			error_log('WLSM save_invoice: validation errors=' . print_r($errors, true));
		}
		wp_send_json_error($errors);

		// Fallback: if nothing sent, send generic error
		if (defined('WP_DEBUG') && WP_DEBUG) {
			error_log('WLSM save_invoice: reached fallback');
		}
		wp_send_json_error('Unknown error occurred in save_invoice.');
	}

	public static function get_invoices_report_total() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];
		$school_id     = $current_user['school']['id'];
		$session_id    = $current_user['session']['ID'];
		$session_label = $current_user['session']['label'];

		// if (!wp_verify_nonce($_POST['nonce'], 'wlsm-get-fees-total')) {
		// 	die();
		// }

		$class_id   = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
		$section_id = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
		$payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : 0;
		$term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
		$term = trim((string) $term);
		if (in_array(strtolower($term), array('all', 'all_terms', 'null', 'undefined'), true)) {
			$term = '';
		}

		try {
			ob_start();
			global $wpdb;

			// get total fees paid and pending.
			$fees_total = WLSM_M_Staff_Accountant::get_invoices_report_total($school_id, $session_id, $class_id, $section_id, $payment_method, $term);
			$fees = ['total_pending'=> $fees_total->due, 'total_paid'=> $fees_total->paid ];

			wp_send_json($fees);
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json(array());
		}

	}

	public static function get_invoices_report() {
		$current_user = WLSM_M_Role::can('view_invoices');


		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_invoices = WLSM_M_Role::check_permission(array('delete_invoices'), $current_school['permissions']);

		$school_id     = $current_user['school']['id'];
		$session_id    = $current_user['session']['ID'];
		$session_label = $current_user['session']['label'];

		if (!wp_verify_nonce($_POST['get-invoices-report'], 'get-invoices-report')) {
			die();
		}

		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		$draw_response = isset($_POST['draw']) ? intval($_POST['draw']) : 0;

		$output = array(
			'draw'            => $draw_response,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		$class_id   = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
		$section_id = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
		$status     = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
		$payment_method     = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
		$term       = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
		$term       = trim((string) $term);
		if (in_array(strtolower($term), array('all', 'all_terms', 'null', 'undefined'), true)) {
			$term = '';
		}

		try {
			ob_start();
			global $wpdb;

			// Start validation.
			$errors = array();

			$filter = array(
				'class_id'   => $class_id,
				'section_id' => $section_id,
				'status'     => $status,
				'payment_method' => $payment_method,
				'term'       => $term,
			);

		} catch (Exception $exception) {
			if ($from_table) {
				$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
				echo json_encode($output);
				die();
			}
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			if (!$from_table) {
				wp_send_json_success();
			}

			$report_table_mode = isset( $_POST['report_table_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['report_table_mode'] ) ) : 'standard';
			if ( 'consolidated' === $report_table_mode ) {
				self::get_invoices_report_consolidated( $school_id, $session_id, $class_id, $section_id );
			}

			try {
				$filter['search_by'] = 'search_by_class';
				$session_display     = WLSM_M_Session::get_label_text($session_label);

				$sql_filter = $filter;
				if (!empty($term)) {
					$sql_filter['term'] = '';
				}

				$query = WLSM_M_Staff_Accountant::fetch_invoices_report($school_id, $session_id, $sql_filter);


				$query_filter = $query;

				// Grouping.
				$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_invoices_report_query_group_by();

				$query        .= $group_by;
				$query_filter .= $group_by;

				// var_dump($query); die;

				// Searching.
				$condition = '';
				if (isset($_POST['search']['value'])) {
					$search_value = sanitize_text_field($_POST['search']['value']);
					if ('' !== $search_value) {
						$condition .= '' .
							'(sr.name LIKE "%' . $search_value . '%") OR ' .
							'(sr.admission_number LIKE "%' . $search_value . '%") OR ' .
							'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
							'(sr.phone LIKE "%' . $search_value . '%") OR ' .
							'(c.label LIKE "%' . $search_value . '%") OR ' .
							'(se.label LIKE "%' . $search_value . '%")';

						$search_value_lowercase = strtolower($search_value);
						if (preg_match('/^paid$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_paid_key();
						} else if (preg_match('/^unpa(|i|id)$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_unpaid_key();
						} else if (preg_match('/^partially(| p| pa| pai| paid)$/', $search_value_lowercase)) {
							$status = WLSM_M_Invoice::get_partially_paid_key();
						}

						if (isset($status)) {
							$condition .= ' OR (i.status = "' . $status . '")';
						}

						$date_issued = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

						if ($date_issued) {
							$format_date_issued = 'Y-m-d';
						} else {
							if ('d-m-Y' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('m-Y', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('d/m/Y' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('m/Y', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('Y-m-d' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('Y-m', $search_value);
									$format_date_issued = 'Y-m';
								}
							} else if ('Y/m/d' === WLSM_Config::date_format()) {
								if (!$date_issued) {
									$date_issued        = DateTime::createFromFormat('Y/m', $search_value);
									$format_date_issued = 'Y-m';
								}
							}

							if (!$date_issued) {
								$date_issued        = DateTime::createFromFormat('Y', $search_value);
								$format_date_issued = 'Y';
							}
						}

						if ($date_issued && isset($format_date_issued)) {
							$date_issued = $date_issued->format($format_date_issued);
							$date_issued = ' OR (i.date_issued LIKE "%' . $date_issued . '%")';

							$condition .= $date_issued;
						}

						$due_date = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

						if ($due_date) {
							$format_due_date = 'Y-m-d';
						} else {
							if ('d-m-Y' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('m-Y', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('d/m/Y' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('m/Y', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('Y-m-d' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('Y-m', $search_value);
									$format_due_date = 'Y-m';
								}
							} else if ('Y/m/d' === WLSM_Config::date_format()) {
								if (!$due_date) {
									$due_date        = DateTime::createFromFormat('Y/m', $search_value);
									$format_due_date = 'Y-m';
								}
							}

							if (!$due_date) {
								$due_date        = DateTime::createFromFormat('Y', $search_value);
								$format_due_date = 'Y';
							}
						}

						if ($due_date && isset($format_due_date)) {
							$due_date = $due_date->format($format_due_date);
							$due_date = ' OR (i.due_date LIKE "%' . $due_date . '%")';

							$condition .= $due_date;
						}

						$query_filter .= (' HAVING ' . $condition);
					}
				}

				// Ordering (must match DataTable column order: sn, name, admission, class, term, session, payable, paid, outstanding).
				$columns = array(
					'sr.ID',
					'sr.name',
					'sr.admission_number',
					'c.label',
					'sr.name',
					'sr.name',
					'payable',
					'paid',
					'payable',
				);
				$order_col = isset($_POST['order'][0]['column']) ? absint($_POST['order'][0]['column']) : null;
				if (null !== $order_col && isset($columns[ $order_col ]) && isset($_POST['order'][0]['dir'])) {
					$order_by  = sanitize_text_field($columns[ $order_col ]);
					$order_dir = sanitize_text_field(wp_unslash($_POST['order'][0]['dir']));

					$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
				} else {
					$query_filter .= ' ORDER BY sr.ID DESC';
				}

				// Limiting.
				$limit = '';
				if (-1 != $_POST['length']) {
					$start  = absint($_POST['start']);
					$length = absint($_POST['length']);

					$limit  = ' LIMIT ' . $start . ', ' . $length;
				}

				// Total query.
				$rows_query = WLSM_M_Staff_Accountant::fetch_invoices_query_count($school_id, $session_id, $filter);

				// Total rows count.
				$total_rows_count = $wpdb->get_var($rows_query);

				// Filtered rows count.
				if ($condition) {
					$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
				} else {
					$filter_rows_count = $total_rows_count;
				}

				// Filtered limit rows.
				$filter_rows_limit = $wpdb->get_results($query_filter . $limit);
				if (!is_array($filter_rows_limit)) {
					$filter_rows_limit = array();
				}
				$term_label        = '-';
				if ( ! empty( $term ) ) {
					$fee_terms  = WLSM_Helper::fee_term_list();
					$term_label = isset( $fee_terms[ $term ] ) ? $fee_terms[ $term ] : $term;
				}

				$use_term_specific_totals = ! empty( $term );
				if ( $use_term_specific_totals ) {
					$all_rows = $wpdb->get_results( $query_filter );
					$rows_with_term_totals = array();
					foreach ( $all_rows as $row ) {
						$term_totals = self::get_student_term_report_totals(
							$school_id,
							$session_id,
							isset( $row->student_record_id ) ? absint( $row->student_record_id ) : 0,
							$term
						);
						if ( $term_totals['payable'] > 0 || $term_totals['paid'] > 0 ) {
							$row->payable = $term_totals['payable'];
							$row->paid    = $term_totals['paid'];
							$row->due     = $term_totals['due'];
							$rows_with_term_totals[] = $row;
						}
					}
					$total_rows_count  = count( $rows_with_term_totals );
					$filter_rows_count = $total_rows_count;
					if ( -1 != $_POST['length'] ) {
						$filter_rows_limit = array_slice( $rows_with_term_totals, $start, $length );
					} else {
						$filter_rows_limit = $rows_with_term_totals;
					}
				}

				$data       = array();
				$row_offset = isset($_POST['start']) ? absint($_POST['start']) : 0;
				$serial     = $row_offset;
				if (count($filter_rows_limit)) {
					foreach ($filter_rows_limit as $row) {
						++$serial;
						$payable_amount = (float) $row->payable;
						$paid_amount    = (float) $row->paid;
						$due_amount     = max(0, $payable_amount - $paid_amount);
						$outstanding    = esc_html('-');
						if ($due_amount > 0) {
							$outstanding = esc_html(WLSM_Config::get_money_text($due_amount, $school_id));
						}

						// Table columns (sn, name, admission, class, term, session, payable, paid, outstanding).
						$data[] = array(
							esc_html((string) $serial),
							esc_html(WLSM_M_Staff_Class::get_name_text($row->student_name)),
							esc_html(WLSM_M_Staff_Class::get_admission_no_text($row->admission_number)),
							esc_html(WLSM_M_Class::get_label_text($row->class_label)),
							esc_html($term_label),
							esc_html($session_display),
							esc_html(WLSM_Config::get_money_text($row->payable, $school_id)),
							esc_html(WLSM_Config::get_money_text($row->paid, $school_id)),
							$outstanding,
						);
					}
				}

				$output = array(
					'draw'            => intval($_POST['draw']),
					'recordsTotal'    => $total_rows_count,
					'recordsFiltered' => $filter_rows_count,
					'data'            => $data,
					'export'          => array(
						'nonce'  => wp_create_nonce('export-staff-invoices-table'),
						'action' => 'wlsm-export-staff-invoices-table',
						'filter' => json_encode(
							array(
								'class_id'           => $class_id,
								'section_id'         => $section_id,
								'status'             => $status,
								'term'               => $term,
							)
						)
					)
				);

				echo json_encode($output);
				die();
			} catch (Exception $exception) {
				if ($from_table) {
					$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
					echo json_encode($output);
					die();
				}
				wp_send_json_error($exception->getMessage());
			}
		}

		if ($from_table) {
			$output['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
			echo json_encode($output);
			die();
		}
		wp_send_json_error($errors);
	}

	public static function get_student_term_report_totals( $school_id, $session_id, $student_record_id, $term ) {
		global $wpdb;

		$totals = array(
			'payable' => 0.0,
			'paid'    => 0.0,
			'due'     => 0.0,
		);

		$student_record_id = absint( $student_record_id );
		$term              = trim( (string) $term );
		if ( ! $student_record_id || '' === $term ) {
			return $totals;
		}

		$parse_fee_list = function( $raw_fee_list ) {
			if ( ! is_string( $raw_fee_list ) || '' === $raw_fee_list ) {
				return false;
			}
			$candidates = array( $raw_fee_list, stripslashes( $raw_fee_list ) );
			if ( function_exists( 'wp_unslash' ) ) {
				$candidates[] = wp_unslash( $raw_fee_list );
			}
			foreach ( $candidates as $candidate ) {
				$parsed = function_exists( 'maybe_unserialize' ) ? maybe_unserialize( $candidate ) : @unserialize( $candidate );
				if ( is_array( $parsed ) && ! empty( $parsed ) ) {
					return $parsed;
				}
				$json = json_decode( $candidate, true );
				if ( is_array( $json ) && ! empty( $json ) ) {
					return $json;
				}
			}
			return false;
		};

		$invoices = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT i.ID, i.amount, i.fee_list, cs.class_id, COALESCE(SUM(p.amount), 0) as paid_total
				FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
				WHERE sr.ID = %d AND ss.ID = %d
				GROUP BY i.ID',
				$student_record_id,
				$session_id
			)
		);

		if ( empty( $invoices ) ) {
			return $totals;
		}

		$all_fee_type_ids = array();
		foreach ( $invoices as $invoice ) {
			$fee_list = $parse_fee_list( $invoice->fee_list );
			if ( ! is_array( $fee_list ) ) {
				continue;
			}
			foreach ( $fee_list as $fee_row ) {
				$fee_type_id = isset( $fee_row['fee_type_id'] ) ? absint( $fee_row['fee_type_id'] ) : 0;
				if ( $fee_type_id > 0 ) {
					$all_fee_type_ids[] = $fee_type_id;
				}
			}
		}

		$fee_term_map = array();
		$fee_term_label_map = array();
		$all_fee_type_ids = array_values( array_unique( array_filter( $all_fee_type_ids ) ) );
		if ( ! empty( $all_fee_type_ids ) ) {
			$fee_ids_sql = implode( ',', array_map( 'absint', $all_fee_type_ids ) );
			$fee_rows = $wpdb->get_results(
				'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = ' . absint( $school_id ) . ' AND ID IN (' . $fee_ids_sql . ')'
			);
			foreach ( $fee_rows as $fee_row ) {
				$fee_term_map[ absint( $fee_row->ID ) ] = isset( $fee_row->term ) ? trim( (string) $fee_row->term ) : '';
			}
		}

		// Legacy invoices may not store fee_type_id/term in fee_list.
		// Build fallback map from class fee label => term.
		$class_id = isset( $invoices[0]->class_id ) ? absint( $invoices[0]->class_id ) : 0;
		if ( $class_id > 0 ) {
			$class_fee_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT label, term FROM ' . WLSM_FEES . ' WHERE school_id = %d AND class_id = %d AND (session_id = %d OR session_id IS NULL)',
					$school_id,
					$class_id,
					$session_id
				)
			);
			foreach ( $class_fee_rows as $class_fee_row ) {
				$fee_label_key = WLSM_M_Staff_Accountant::normalize_fee_label( (string) $class_fee_row->label );
				if ( '' === $fee_label_key ) {
					continue;
				}
				if ( ! isset( $fee_term_label_map[ $fee_label_key ] ) ) {
					$fee_term_label_map[ $fee_label_key ] = isset( $class_fee_row->term ) ? trim( (string) $class_fee_row->term ) : '';
				}
			}
		}

		foreach ( $invoices as $invoice ) {
			$invoice_amount = isset( $invoice->amount ) ? (float) $invoice->amount : 0.0;
			if ( $invoice_amount <= 0 ) {
				continue;
			}

			$fee_list = $parse_fee_list( $invoice->fee_list );
			if ( ! is_array( $fee_list ) || empty( $fee_list ) ) {
				continue;
			}

			$term_payable_for_invoice = 0.0;
			foreach ( $fee_list as $fee_row ) {
				$fee_term = WLSM_M_Staff_Accountant::resolve_fee_line_term( $fee_row, $fee_term_map, $fee_term_label_map );
				if ( $fee_term !== $term ) {
					continue;
				}
				$fee_amount = isset( $fee_row['discounted_amount'] ) ? (float) $fee_row['discounted_amount'] : ( isset( $fee_row['amount'] ) ? (float) $fee_row['amount'] : 0.0 );
				$term_payable_for_invoice += max( 0, $fee_amount );
			}

			if ( $term_payable_for_invoice <= 0 ) {
				continue;
			}

			$paid_total_for_invoice = isset( $invoice->paid_total ) ? (float) $invoice->paid_total : 0.0;
			$paid_ratio = min( 1, $paid_total_for_invoice / max( $invoice_amount, 0.01 ) );
			$term_paid_for_invoice = min( $term_payable_for_invoice, $term_payable_for_invoice * $paid_ratio );

			$totals['payable'] += $term_payable_for_invoice;
			$totals['paid']    += $term_paid_for_invoice;
		}

		$totals['due'] = max( 0, $totals['payable'] - $totals['paid'] );

		return $totals;
	}

	public static function save_invoice() {
		// Enhanced debug logging
		$debug_log = function($message, $data = null) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				$log_message = 'WLSM INVOICE DEBUG: ' . $message;
				if ($data !== null) {
					$log_message .= ' - Data: ' . print_r($data, true);
				}
				error_log($log_message);
			}
		};

		$debug_log('save_invoice function called', ['post_data' => $_POST]);
		
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			$debug_log('No current user permission');
			wp_send_json_error('No permission to save invoice.');
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			if ($invoice_id) {
				if (!isset($_POST['edit-invoice-' . $invoice_id]) || !wp_verify_nonce($_POST['edit-invoice-' . $invoice_id], 'edit-invoice-' . $invoice_id)) {
					if (defined('WP_DEBUG') && WP_DEBUG) {
						error_log('WLSM save_invoice: failed edit nonce for invoice ' . $invoice_id);
					}
					wp_send_json_error(__('Security check failed (edit invoice nonce).', 'school-management'));
				}
			} else {
				if (!isset($_POST['add-invoice']) || !wp_verify_nonce($_POST['add-invoice'], 'add-invoice')) {
					$debug_log('Failed add invoice nonce', ['nonce_value' => isset($_POST['add-invoice']) ? $_POST['add-invoice'] : 'MISSING']);
					wp_send_json_error(__('Security check failed (add invoice nonce).', 'school-management'));
				}
				$debug_log('Nonce verification passed for new invoice');
			}

			// Checks if invoice exists.
			if ($invoice_id) {
				$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);

				if (!$invoice) {
					throw new Exception(esc_html__('Invoice not found.', 'school-management'));
				}

				$can_edit_paid_invoice = current_user_can('administrator') || WLSM_M_Role::check_permission(array('edit_invoices'), $current_user['school']['permissions']);
				if (!$can_edit_paid_invoice && $invoice->status === WLSM_M_Invoice::get_paid_key()) {
					throw new Exception(esc_html__('Unable to update because (Invoice Is Paid)', 'school-management'));
				}
			}

			$invoice_title        = isset($_POST['invoice_label']) ? sanitize_text_field($_POST['invoice_label']) : '';
			$discount_note        = isset($_POST['invoice_description']) ? sanitize_text_field($_POST['invoice_description']) : '';
			$invoice_amount       = isset($_POST['invoice_amount']) ? WLSM_Config::sanitize_money($_POST['invoice_amount']) : 0;
			$invoice_discount     = isset($_POST['invoice_discount']) ? WLSM_Config::sanitize_money($_POST['invoice_discount']) : 0;
			$discount_amount      = isset($_POST['invoice_discount_amount']) ? WLSM_Config::sanitize_money($_POST['invoice_discount_amount']) : 0;
			$invoice_amount_total = isset($_POST['invoice_amount_total']) ? WLSM_Config::sanitize_money($_POST['invoice_amount_total']) : 0;
			$invoice_date_issued  = isset($_POST['invoice_date_issued']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['invoice_date_issued'])) : NULL;
			$partial_payment      = isset($_POST['partial_payment']) ? (bool) $_POST['partial_payment'] : 0;

			$due_date_amount = isset($_POST['due_date_amount']) ? WLSM_Config::sanitize_money($_POST['due_date_amount']) : 0;
			$due_date_period = isset($_POST['due_date_period']) ? sanitize_text_field($_POST['due_date_period']) : '';


			// Fees.
			$fee_id     = (isset($_POST['fee_id']) && is_array($_POST['fee_id'])) ? $_POST['fee_id'] : array();
			$fee_label  = (isset($_POST['fee_label']) && is_array($_POST['fee_label'])) ? $_POST['fee_label'] : array();
			$fee_period = (isset($_POST['fee_period']) && is_array($_POST['fee_period'])) ? $_POST['fee_period'] : array();
			$fee_amount = (isset($_POST['fee_amount']) && is_array($_POST['fee_amount'])) ? $_POST['fee_amount'] : array();
			
			// Discount per fee type
			$fee_discount_labels = (isset($_POST['fee_discount_labels']) && is_array($_POST['fee_discount_labels'])) ? $_POST['fee_discount_labels'] : array();
			$fee_discount_amounts = (isset($_POST['fee_discount_amounts']) && is_array($_POST['fee_discount_amounts'])) ? array_map('WLSM_Config::sanitize_money', $_POST['fee_discount_amounts']) : array();
			$fee_discount_percents = (isset($_POST['fee_discount_percents']) && is_array($_POST['fee_discount_percents'])) ? array_map('WLSM_Config::sanitize_money', $_POST['fee_discount_percents']) : array();

			if (!$invoice_id) {
				$invoice_type = isset($_POST['invoice_type']) ? sanitize_text_field($_POST['invoice_type']) : '';
			}

			$debug_log('Starting invoice validation', ['invoice_type' => isset($invoice_type) ? $invoice_type : 'edit']);
			
			// Start validation.
			$errors = array();

			if (empty($invoice_title)) {
				$errors['invoice_label'] = esc_html__('Please provide invoice title.', 'school-management');
			} else {
				if (strlen($invoice_title) > 50) {
					$errors['invoice_label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
				}
			}

			// if ($partial_payment && $due_date_amount) {
			// 	$errors['due_date_amount'] = esc_html__('You can not have Due Date Amount in Partial Payment.', 'school-management');
			// }

			if (empty($invoice_date_issued)) {
				$errors['invoice_date_issued'] = esc_html__('Please provide date issued.', 'school-management');
			} else {
				$invoice_date_issued = $invoice_date_issued->format('Y-m-d');
			}

			if (!$invoice_id) {
				if (!in_array($invoice_type, array('single_invoice', 'bulk_invoice', 'single_invoice_fee_type'))) {
					throw new Exception(esc_html__('Please select either single invoice or bulk invoice option.', 'school-management'));
				}

				if ('single_invoice' === $invoice_type) {
					$student_id = isset($_POST['student']) ? absint($_POST['student']) : 0;

					$collect_invoice_payment = isset($_POST['collect_invoice_payment']) ? (bool) $_POST['collect_invoice_payment'] : 0;

					if (empty($student_id)) {
						$errors['student'] = esc_html__('Please select a student.', 'school-management');
						wp_send_json_error($errors);
					}

					// Checks if student exists.
					$student = WLSM_M_Staff_General::get_student($school_id, $session_id, $student_id, true, true);

					if (!$student) {
						throw new Exception(esc_html__('Student not found.', 'school-management'));
					}

					if ($collect_invoice_payment) {
						$payment_amount = isset($_POST['payment_amount']) ? WLSM_Config::sanitize_money($_POST['payment_amount']) : 0;
						$payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
						$transaction_id = isset($_POST['transaction_id']) ? sanitize_text_field($_POST['transaction_id']) : '';
						
						// Auto-generate transaction ID if not provided
						if ( empty( $transaction_id ) ) {
							$transaction_id = WLSM_M_Invoice::get_transaction_id( $school_id );
						}
						
						$payment_note   = isset($_POST['payment_note']) ? sanitize_text_field($_POST['payment_note']) : '';

						$due = WLSM_M_Invoice::get_due_amount(
							array(
								'total'    => $invoice_amount,
								'discount' => $invoice_discount,
							)
						);

						$errors = self::validate_invoice_payment($errors, $partial_payment, $due, $payment_amount, $payment_method);
					}
				} else if ('single_invoice_fee_type' === $invoice_type) {
					$student_id = isset($_POST['student']) ? absint($_POST['student']) : 0;

					$collect_invoice_payment = isset($_POST['collect_invoice_payment']) ? (bool) $_POST['collect_invoice_payment'] : 0;

					if (empty($student_id)) {
						$errors['student'] = esc_html__('Please select a student.', 'school-management');
						wp_send_json_error($errors);
					}

					// Checks if student exists.
					$student = WLSM_M_Staff_General::get_student($school_id, $session_id, $student_id, true, true);

					if (!$student) {
						throw new Exception(esc_html__('Student not found.', 'school-management'));
					}

					// Student fees.
					if (count($fee_label)) {
						if (1 !== count(array_unique(array(count($fee_label), count($fee_period), count($fee_amount))))) {
							wp_send_json_error(esc_html__('Invalid fees.', 'school-management'));
						} elseif (count($fee_label) !== count(array_unique($fee_label))) {
							wp_send_json_error(esc_html__('Fee type must be different.', 'school-management'));
						} else {
							foreach ($fee_label as $key => $value) {
								$fee_id    [$key]  = sanitize_text_field($fee_id[$key]);
								$fee_label [$key] = sanitize_text_field($fee_label[$key]);
								$fee_period[$key] = sanitize_text_field($fee_period[$key]);
								$fee_amount[$key] = WLSM_Config::sanitize_money($fee_amount[$key]);

								if (empty($fee_label[$key])) {
									wp_send_json_error(esc_html__('Please specify fee type.', 'school-management'));
								} elseif (strlen($fee_label[$key]) > 100) {
									wp_send_json_error(esc_html__('Maximum length cannot exceed 100 characters.', 'school-management'));
								}

								if (!in_array($fee_period[$key], array_keys(WLSM_Helper::fee_period_list()))) {
									wp_send_json_error(esc_html__('Please specify fee period.', 'school-management'));
								}

								if ($fee_amount[$key] < 0) {
									$fee_amount[$key] = 0;
								}
							}
						}
					}

					if ($collect_invoice_payment) {
						$payment_amount = isset($_POST['payment_amount']) ? WLSM_Config::sanitize_money($_POST['payment_amount']) : 0;
						$payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
						$transaction_id = isset($_POST['transaction_id']) ? sanitize_text_field($_POST['transaction_id']) : '';
						
						// Auto-generate transaction ID if not provided
						if ( empty( $transaction_id ) ) {
							$transaction_id = WLSM_M_Invoice::get_transaction_id( $school_id );
						}
						
						$payment_note   = isset($_POST['payment_note']) ? sanitize_text_field($_POST['payment_note']) : '';

						$due = WLSM_M_Invoice::get_due_amount(
							array(
								'total'    => $invoice_amount,
								'discount' => $invoice_discount,
							)
						);

						$errors = self::validate_invoice_payment($errors, $partial_payment, $due, $payment_amount, $payment_method);
					}
				} else {
					$student_ids = (isset($_POST['student']) && is_array($_POST['student'])) ? $_POST['student'] : array();

					if (!count($student_ids)) {
						$errors['student[]'] = esc_html__('Please select students.', 'school-management');
					}

					// Checks if students exists.
					$students_count = WLSM_M_Staff_General::get_students_count($school_id, $session_id, $student_ids, true, true);

					if ($students_count != count($student_ids)) {
						throw new Exception(esc_html__('Student(s) not found.', 'school-management'));
					}
					
					// Validate fee types for bulk invoices (if fee types are provided)
					if (count($fee_label)) {
						if (1 !== count(array_unique(array(count($fee_label), count($fee_period), count($fee_amount))))) {
							wp_send_json_error(esc_html__('Invalid fees.', 'school-management'));
						} elseif (count($fee_label) !== count(array_unique($fee_label))) {
							wp_send_json_error(esc_html__('Fee type must be different.', 'school-management'));
						} else {
							foreach ($fee_label as $key => $value) {
								$fee_id    [$key]  = sanitize_text_field($fee_id[$key]);
								$fee_label [$key] = sanitize_text_field($fee_label[$key]);
								$fee_period[$key] = sanitize_text_field($fee_period[$key]);
								$fee_amount[$key] = WLSM_Config::sanitize_money($fee_amount[$key]);

								if (empty($fee_label[$key])) {
									wp_send_json_error(esc_html__('Please specify fee type.', 'school-management'));
								} elseif (strlen($fee_label[$key]) > 100) {
									wp_send_json_error(esc_html__('Maximum length cannot exceed 100 characters.', 'school-management'));
								}

								if (!in_array($fee_period[$key], array_keys(WLSM_Helper::fee_period_list()))) {
									wp_send_json_error(esc_html__('Please specify fee period.', 'school-management'));
								}

								if ($fee_amount[$key] < 0) {
									$fee_amount[$key] = 0;
								}
							}
						}
					}
				}
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		$debug_log('Validation complete', ['errors_count' => count($errors), 'errors' => $errors]);

		if (count($errors) < 1) {
			$debug_log('Starting database operations');
			try {
				$wpdb->query('BEGIN;');

				$school_fee_term_map   = array();
				$fee_term_rows         = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT ID, term FROM ' . WLSM_FEES . ' WHERE school_id = %d',
						$school_id
					)
				);
				foreach ( $fee_term_rows as $fee_term_row ) {
					$school_fee_term_map[ absint( $fee_term_row->ID ) ] = isset( $fee_term_row->term ) ? trim( (string) $fee_term_row->term ) : '';
				}
				$invoice_term_selected = isset( $_POST['invoice_term'] ) ? sanitize_text_field( wp_unslash( $_POST['invoice_term'] ) ) : '';

				// Invoice data.
				$invoice_data = array(
					'label'                => $invoice_title,
					'description'          => $discount_note,
					'amount'               => $invoice_amount,
					'invoice_amount_total' => $invoice_amount_total,
					'discount'             => $invoice_discount,
					'date_issued'          => $invoice_date_issued,
					'partial_payment'      => $partial_payment,
					'due_date_amount'      => $due_date_amount,
					'due_date_period'      => $due_date_period,
				);

				// Checks if update or insert.

				if ($invoice_id) {
					$message = esc_html__('Invoice updated successfully.', 'school-management');
					$reset = false;

					$invoice_data['updated_at'] = current_time('Y-m-d H:i:s');
					$success = $wpdb->update(WLSM_INVOICES, $invoice_data, array('ID' => $invoice_id));

					$buffer = ob_get_clean();
					if (!empty($buffer)) {
						throw new Exception($buffer);
					}

					// Insert or update discount data
					$discount_data = array(
						'amount'           => $discount_amount,
						'discount_percent' => $invoice_discount,
						'note'             => $discount_note,
						'invoice_id'       => $invoice_id,
						'updated_at'       => current_time('Y-m-d H:i:s'),
					);

					$existing_discount = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM " . WLSM_DISCOUNTS . " WHERE invoice_id = %d",
							$invoice_id
						)
					);

					if ($existing_discount) {
						// Log the discount change
						$change_data = array(
							'invoice_id'  => $invoice_id,
							'discount_id' => $existing_discount->ID,
							'old_amount'  => $existing_discount->amount,
							'new_amount'  => $discount_amount,
							'change_note' => $discount_note,
							'staff_id'    => get_current_user_id(),
							'change_date' => current_time('Y-m-d H:i:s'),
						);
						$wpdb->insert(WLSM_INVOICE_DISCOUNT_CHANGES, $change_data);

						// Update the existing discount
						$wpdb->update(WLSM_DISCOUNTS, $discount_data, array('ID' => $existing_discount->ID));
					} else {
						// Insert new discount
						$discount_data['created_at'] = current_time('Y-m-d H:i:s');
						$wpdb->insert(WLSM_DISCOUNTS, $discount_data);
					}

					WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);
				} else {
					$message = esc_html__('Invoice added successfully.', 'school-management');
					$reset   = true;

					if ('bulk_invoice' === $invoice_type) {
						// Calculate total from fee types if provided, otherwise use invoice_amount
						$calculated_amount = $invoice_amount;
						if (count($fee_label) > 0) {
							$total_original_amount = 0;
							$total_discounted_amount = 0;
							
							foreach ($fee_label as $key => $value) {
								$original_fee_amount = (float) $fee_amount[$key];
								$total_original_amount += $original_fee_amount;
								
								// Apply discount to this specific fee type if discount is set for it
								$discounted_fee_amount = $original_fee_amount;
								
								if (!empty($fee_discount_labels) && in_array($value, $fee_discount_labels)) {
									$discount_index = array_search($value, $fee_discount_labels);
									if ($discount_index !== false) {
										if (isset($fee_discount_percents[$discount_index]) && $fee_discount_percents[$discount_index] > 0) {
											// Percentage discount
											$fee_discount_applied = ($original_fee_amount * $fee_discount_percents[$discount_index]) / 100;
											$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
										} elseif (isset($fee_discount_amounts[$discount_index]) && $fee_discount_amounts[$discount_index] > 0) {
											// Fixed amount discount
											$fee_discount_applied = min($fee_discount_amounts[$discount_index], $original_fee_amount);
											$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
										}
									}
								}
								
								$total_discounted_amount += $discounted_fee_amount;
							}
							
							// Use calculated amount from fee types
							$calculated_amount = $total_discounted_amount;
							$invoice_data['invoice_amount_total'] = $total_original_amount;
						}
						
						$bulk_invoice_ids = array();
						foreach ($student_ids as $student_id) {
							$student_id = absint( $student_id );
							// For each student, recalculate invoice with their individual concessions
							$student_invoice_data = $invoice_data;
							$student_total_original = 0;
							$student_total_discounted = 0;
							$student_list_data = array();

							$student_row = WLSM_M_Staff_General::get_student( $school_id, $session_id, $student_id, true, false );
							$student_class_fee_ids_by_label = array();
							if ( $student_row && ! empty( $student_row->class_id ) ) {
								$student_class_fee_ids_by_label = WLSM_M_Staff_Accountant::get_student_class_fee_ids_by_label(
									$school_id,
									$session_id,
									$student_row->class_id,
									isset( $student_row->student_type ) ? $student_row->student_type : null,
									$invoice_term_selected
								);
							}
							
							// Get student's approved concession and its fee mappings
							$student_concession = WLSM_M_Staff_General::fetch_student_concession( $student_id, $session_id, $school_id, true );
							$concession_targets = array(
								'applies_to_all_fees' => false,
								'fee_type_ids'        => array(),
								'fee_labels'          => array(),
							);
							
							if ( $student_concession ) {
								$concession_mappings = WLSM_M_Staff_Accountant::get_concession_fee_mappings( $student_concession->concession_type_id );
								$concession_targets  = WLSM_M_Staff_Accountant::parse_concession_fee_targets( $concession_mappings );
							}
							
							// Process each fee type and apply concessions per fee type
							if (count($fee_label)) {
								foreach ($fee_label as $key => $value) {
									$original_fee_amount = (float) $fee_amount[$key];
									$student_total_original += $original_fee_amount;
									
									// Apply discount to this specific fee type if discount is set for it
									$discounted_fee_amount = $original_fee_amount;
									$fee_discount_applied = 0;
									$concession_applied = 0;
									
									// Apply manual discount first (if any)
									if (!empty($fee_discount_labels) && in_array($value, $fee_discount_labels)) {
										$discount_index = array_search($value, $fee_discount_labels);
										if ($discount_index !== false) {
											if (isset($fee_discount_percents[$discount_index]) && $fee_discount_percents[$discount_index] > 0) {
												$fee_discount_applied = ($original_fee_amount * $fee_discount_percents[$discount_index]) / 100;
												$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
											} elseif (isset($fee_discount_amounts[$discount_index]) && $fee_discount_amounts[$discount_index] > 0) {
												$fee_discount_applied = min($fee_discount_amounts[$discount_index], $original_fee_amount);
												$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
											}
										}
									}
									
									// Apply concession to this fee type
									$current_fee_id = isset($fee_id[$key]) ? absint($fee_id[$key]) : 0;
									$current_fee_label_key = WLSM_M_Staff_Accountant::normalize_fee_label($value);
									$should_apply_concession = false;
									
									if ( $student_concession ) {
										$should_apply_concession = WLSM_M_Staff_Accountant::fee_line_applies_to_concession(
											$current_fee_id,
											$value,
											$concession_targets,
											$student_class_fee_ids_by_label
										);
									}
									
									if ($should_apply_concession) {
										// Concession applies to this fee type - apply to the original amount
										if ($student_concession->concession_type === 'percentage') {
											// Calculate concession on original amount
											$concession_applied = ($original_fee_amount * $student_concession->percentage_value) / 100;
											// Apply concession: start from original, subtract manual discount, then subtract concession
											$discounted_fee_amount = $original_fee_amount - $fee_discount_applied - $concession_applied;
											error_log("WLSM Bulk Invoice: Student {$student_id}, Fee '{$value}' (ID: {$current_fee_id}) - Applied {$student_concession->percentage_value}% concession: {$concession_applied}, Final amount: {$discounted_fee_amount}");
										} else if ($student_concession->concession_type === 'fixed_amount') {
											// For fixed amount concession, calculate total of all applicable fees first
											$concession_applicable_total = 0;
											foreach ($fee_label as $k => $v) {
												$fid = isset($fee_id[$k]) ? absint($fee_id[$k]) : 0;
												if (
													WLSM_M_Staff_Accountant::fee_line_applies_to_concession(
														$fid,
														$v,
														$concession_targets,
														$student_class_fee_ids_by_label
													)
												) {
													$concession_applicable_total += (float) $fee_amount[$k];
												}
											}
											// Apply fixed amount proportionally based on original amounts
											if ($concession_applicable_total > 0) {
												$proportion = $original_fee_amount / $concession_applicable_total;
												$concession_applied = min($student_concession->fixed_amount * $proportion, $original_fee_amount);
												// Apply concession: start from original, subtract manual discount, then subtract concession
												$discounted_fee_amount = $original_fee_amount - $fee_discount_applied - $concession_applied;
												error_log("WLSM Bulk Invoice: Student {$student_id}, Fee '{$value}' (ID: {$current_fee_id}) - Applied fixed amount concession: {$concession_applied} (proportion: {$proportion}), Final amount: {$discounted_fee_amount}");
											}
										}
									} else if ( $student_concession ) {
										error_log("WLSM Bulk Invoice: Student {$student_id}, Fee '{$value}' (ID: {$current_fee_id}) - Concession NOT applied (fee not in concession mapping)");
									}
									
									$student_total_discounted += $discounted_fee_amount;
									
									$line_fee_id = isset( $fee_id[ $key ] ) ? absint( $fee_id[ $key ] ) : 0;
									if ( $line_fee_id > 0 && ! empty( $current_fee_label_key ) && ! empty( $student_class_fee_ids_by_label[ $current_fee_label_key ] ) ) {
										$line_fee_id = $student_class_fee_ids_by_label[ $current_fee_label_key ];
									}
									$line_term   = ( $line_fee_id > 0 && isset( $school_fee_term_map[ $line_fee_id ] ) ) ? $school_fee_term_map[ $line_fee_id ] : '';
									if ( '' === $line_term && '' !== $invoice_term_selected ) {
										$line_term = $invoice_term_selected;
									}

									// Store fee data for this student's invoice
									$fee_data = array(
										'label'           => sanitize_text_field($value),
										'period'          => sanitize_text_field($fee_period[$key]),
										'amount'          => $original_fee_amount,
										'discounted_amount' => $discounted_fee_amount,
										'discount_applied' => $fee_discount_applied,
										'concession_applied' => $concession_applied,
										'partial_payment' => 0,
										'fee_type_id'     => $line_fee_id,
										'term'            => $line_term,
									);
									
									$student_list_data[] = $fee_data;
								}
								
								// Update invoice amount to reflect discounted fees and concessions for this student
								$student_invoice_data['amount'] = $student_total_discounted;
								$student_invoice_data['invoice_amount_total'] = $student_total_original;
								$student_invoice_data['fee_list'] = serialize($student_list_data);
							} else {
								// No fee types provided, use calculated amount
								$student_invoice_data['amount'] = $calculated_amount;
							}
							
							$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);
							$student_invoice_data['invoice_number']    = $invoice_number;
							$student_invoice_data['student_record_id'] = $student_id;

							$student_invoice_data['added_by'] = get_current_user_id();
							$student_invoice_data['created_at'] = current_time('Y-m-d H:i:s');

							$success = $wpdb->insert(WLSM_INVOICES, $student_invoice_data);

							if (false === $success) {
								// Log error but continue with other students
								error_log('WLSM Invoice Error: Failed to create invoice for student ID ' . $student_id . ' - ' . $wpdb->last_error);
								continue;
							}

							$bulk_invoice_id = $wpdb->insert_id;
							array_push($bulk_invoice_ids, $bulk_invoice_id);

							// Insert discount data if any discount is applied
							if ($discount_amount > 0 || $invoice_discount > 0) {
								$discount_data = array(
									'amount'           => $discount_amount,
									'discount_percent' => $invoice_discount,
									'note'             => $discount_note,
									'invoice_id'       => $bulk_invoice_id,
									'created_at'       => current_time('Y-m-d H:i:s'),
								);
								$wpdb->insert(WLSM_DISCOUNTS, $discount_data);
							}
						}
						
						// Check output buffer only once after all invoices are created
						$buffer = ob_get_clean();
						if (!empty($buffer) && trim($buffer)) {
							// Log the buffer content but don't throw exception for whitespace or minor warnings
							error_log('WLSM Invoice Buffer Content: ' . $buffer);
							// Only throw if it's a real error (not just whitespace or PHP notices)
							$trimmed_buffer = trim($buffer);
							if (strlen($trimmed_buffer) > 0 && !preg_match('/^\s+$/', $trimmed_buffer)) {
								// Check if it's just a PHP notice/warning (common from other plugins)
								if (!preg_match('/^(Notice|Warning|Deprecated):/i', $trimmed_buffer)) {
									throw new Exception('Output buffer error: ' . $trimmed_buffer);
								}
							}
						}
						
						// Check if any invoices were created
						if (empty($bulk_invoice_ids)) {
							throw new Exception(esc_html__('Failed to create invoices for selected students.', 'school-management'));
						}
					} else if (('single_invoice' === $invoice_type)) {
						$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

						// Auto-apply concessions for single invoices
						// Note: "single_invoice" type doesn't have fee breakdown, so we can only apply
						// concessions that apply to all fees (no fee type restrictions)
						$original_amount = $invoice_data['amount'];
						
						// Get student's approved concession
						$student_concession = WLSM_M_Staff_General::fetch_student_concession($student_id, $session_id, $school_id, true);
						$concession_applied_amount = $original_amount;
						
						if ($student_concession && $student_concession->status === 'approved') {
							// Check if concession has fee type mappings
							$concession_mappings = WLSM_M_Staff_Accountant::get_concession_fee_mappings($student_concession->concession_type_id);
							
							// If concession has fee type mappings, it should only apply to those specific fee types
							// Since "single_invoice" doesn't have fee breakdown, we can't apply per-fee-type concessions
							// Only apply if concession has no fee type restrictions (applies to all fees)
							if (empty($concession_mappings)) {
								// Concession applies to all fees - safe to apply to total amount
								if ($student_concession->concession_type === 'percentage') {
									$concession_amount = ($original_amount * $student_concession->percentage_value) / 100;
									$concession_applied_amount = $original_amount - $concession_amount;
								} else if ($student_concession->concession_type === 'fixed_amount') {
									$concession_amount = min($student_concession->fixed_amount, $original_amount);
									$concession_applied_amount = $original_amount - $concession_amount;
								}
								
								// Only apply concession if it reduces the amount
								if ($concession_applied_amount < $original_amount) {
									$invoice_data['amount'] = $concession_applied_amount;
									$invoice_data['invoice_amount_total'] = $original_amount;
									$debug_log('Applied concession for single invoice (no fee type restrictions)', [
										'student_id' => $student_id,
										'original_amount' => $original_amount,
										'concession_amount' => $concession_amount,
										'final_amount' => $concession_applied_amount
									]);
								}
							} else {
								// Concession has fee type restrictions - cannot apply to "single_invoice" type
								// User should use "single_invoice_fee_type" instead for per-fee-type concessions
								$debug_log('Concession has fee type restrictions - cannot apply to single_invoice type', [
									'student_id' => $student_id,
									'concession_type_id' => $student_concession->concession_type_id,
									'fee_mappings_count' => count($concession_mappings)
								]);
							}
						}

						$invoice_data['invoice_number']    = $invoice_number;
						$invoice_data['student_record_id'] = $student_id;

						$invoice_data['added_by'] = get_current_user_id();

						$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

						$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);

						$single_invoice_id = $wpdb->insert_id;

						// Insert discount data if any discount is applied
						if ($discount_amount > 0 || $invoice_discount > 0) {
							$discount_data = array(
								'amount'           => $discount_amount,
								'discount_percent' => $invoice_discount,
								'note'             => $discount_note,
								'invoice_id'       => $single_invoice_id,
								'created_at'       => current_time('Y-m-d H:i:s'),
							);
							$wpdb->insert(WLSM_DISCOUNTS, $discount_data);
						}

						if ($collect_invoice_payment) {
							$invoice_id = $wpdb->insert_id;

							$receipt_number = WLSM_M_Invoice::get_receipt_number($school_id);

							?><?php
							// Payment data.
							$payment_data = array(
								'receipt_number'    => $receipt_number,
								'amount'            => $payment_amount,
								'payment_method'    => $payment_method,
								'transaction_id'    => $transaction_id,
								'note'              => $payment_note,
								'invoice_label'     => $invoice_title,
								'invoice_payable'   => $due,
								'student_record_id' => $student_id,
								'invoice_id'        => $invoice_id,
								'school_id'         => $school_id,
							);

							$payment_data['added_by'] = get_current_user_id();

							$payment_data['created_at'] = current_time('Y-m-d H:i:s');

							$success = $wpdb->insert(WLSM_PAYMENTS, $payment_data);

							$new_payment_id = $wpdb->insert_id;

							$buffer = ob_get_clean();
							if (!empty($buffer)) {
								throw new Exception($buffer);
							}

							WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);
						}
					} else if (('single_invoice_fee_type' === $invoice_type)) {
						// Fees.
					$place_holders_fee_labels = array();
					$list_data = array();
					$fee_order = 10;
					$total_discounted_amount = 0;
					$total_original_amount = 0;
					
					// Get student's approved concession and its fee mappings
					$student_concession = WLSM_M_Staff_General::fetch_student_concession($student_id, $session_id, $school_id, true);
					$concession_targets = array(
						'applies_to_all_fees' => false,
						'fee_type_ids'        => array(),
						'fee_labels'          => array(),
					);
					if ($student_concession && $student_concession->status === 'approved') {
						$concession_mappings = WLSM_M_Staff_Accountant::get_concession_fee_mappings($student_concession->concession_type_id);
						$concession_targets  = WLSM_M_Staff_Accountant::parse_concession_fee_targets($concession_mappings);
					}
					$concession_fee_type_ids = $concession_targets['fee_type_ids'];
					$concession_fee_labels = $concession_targets['fee_labels'];
					$concession_applies_to_all_fees = !empty($concession_targets['applies_to_all_fees']);
					
					foreach ($fee_label as $key => $value) {
						array_push($place_holders_fee_labels, '%s');
						$fee_order++;

						$original_fee_amount = (float) $fee_amount[$key];
						$total_original_amount += $original_fee_amount;
						
						// Apply discount to this specific fee type if discount is set for it
						$discounted_fee_amount = $original_fee_amount;
						$fee_discount_applied = 0;
						$concession_applied = 0;
						
						// Apply manual discount first (if any)
						if (!empty($fee_discount_labels) && in_array($value, $fee_discount_labels)) {
							$discount_index = array_search($value, $fee_discount_labels);
							if ($discount_index !== false) {
								if (isset($fee_discount_percents[$discount_index]) && $fee_discount_percents[$discount_index] > 0) {
									// Percentage discount
									$fee_discount_applied = ($original_fee_amount * $fee_discount_percents[$discount_index]) / 100;
									$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
								} elseif (isset($fee_discount_amounts[$discount_index]) && $fee_discount_amounts[$discount_index] > 0) {
									// Fixed amount discount
									$fee_discount_applied = min($fee_discount_amounts[$discount_index], $original_fee_amount);
									$discounted_fee_amount = $original_fee_amount - $fee_discount_applied;
								}
							}
						}
						
						// Apply concession to this fee type if mapping includes it or concession applies to all fees
						$current_fee_id = isset($fee_id[$key]) ? absint($fee_id[$key]) : 0;
						$current_fee_label_key = WLSM_M_Staff_Accountant::normalize_fee_label($value);
						$should_apply_concession = false;
						if ($student_concession && $student_concession->status === 'approved') {
							$should_apply_concession = WLSM_M_Staff_Accountant::fee_line_applies_to_concession(
								$current_fee_id,
								$value,
								$concession_targets
							);
						}
						if ($should_apply_concession) {
							// Concession applies to this fee type - apply to the original amount
							if ($student_concession->concession_type === 'percentage') {
								// Calculate concession on original amount
								$concession_applied = ($original_fee_amount * $student_concession->percentage_value) / 100;
								// Apply concession: start from original, subtract manual discount, then subtract concession
								$discounted_fee_amount = $original_fee_amount - $fee_discount_applied - $concession_applied;
							} else if ($student_concession->concession_type === 'fixed_amount') {
								// For fixed amount concession, calculate total of all applicable fees first
								$concession_applicable_total = 0;
								foreach ($fee_label as $k => $v) {
									$fid = isset($fee_id[$k]) ? absint($fee_id[$k]) : 0;
									$line_label_key = WLSM_M_Staff_Accountant::normalize_fee_label($v);
									if ( WLSM_M_Staff_Accountant::fee_line_applies_to_concession( $fid, $v, $concession_targets ) ) {
										$concession_applicable_total += (float) $fee_amount[$k];
									}
								}
								// Apply fixed amount proportionally based on original amounts
								if ($concession_applicable_total > 0) {
									$proportion = $original_fee_amount / $concession_applicable_total;
									$concession_applied = min($student_concession->fixed_amount * $proportion, $original_fee_amount);
									// Apply concession: start from original, subtract manual discount, then subtract concession
									$discounted_fee_amount = $original_fee_amount - $fee_discount_applied - $concession_applied;
								}
							}
						}
						
						$total_discounted_amount += $discounted_fee_amount;

						// Student fee data.
						$student_fee_data = array(
							'id'        => $fee_id[$key],
							'amount'    => $discounted_fee_amount,
							'period'    => $fee_period[$key],
							'label'     => $fee_label[$key],
							'fee_order' => $fee_order,
						);
							$line_term = ( $current_fee_id > 0 && isset( $school_fee_term_map[ $current_fee_id ] ) ) ? $school_fee_term_map[ $current_fee_id ] : '';
							if ( '' === $line_term && '' !== $invoice_term_selected ) {
								$line_term = $invoice_term_selected;
							}

							// Invoice data.
							$fee_data = array(
								'label'           => $student_fee_data['label'],
								'period'          => $student_fee_data['period'],
								'amount'          => $original_fee_amount,
								'discounted_amount' => $discounted_fee_amount,
								'discount_applied' => $fee_discount_applied,
								'concession_applied' => $concession_applied,
								'partial_payment' => 0,
								'fee_type_id'     => $current_fee_id,
								'term'            => $line_term,
							);

							array_push($list_data, $fee_data );
						}
					
					// Update invoice amount to reflect discounted fees and concessions
					$invoice_data['amount'] = $total_discounted_amount;
					$invoice_data['invoice_amount_total'] = $total_original_amount;

						$list_data_fee = serialize($list_data);

						$invoice_data['fee_list'] = $list_data_fee;
						
						$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);
						$invoice_data['invoice_number']    = $invoice_number;
						$invoice_data['student_record_id'] = $student_id;
						$invoice_data['added_by'] = get_current_user_id();
						$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

						// Invoice data.
						$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
						$single_invoice_id = $wpdb->insert_id;

						// Insert discount data if any discount is applied
						if ($discount_amount > 0 || $invoice_discount > 0) {
							$discount_data = array(
								'amount'           => $discount_amount,
								'discount_percent' => $invoice_discount,
								'note'             => $discount_note,
								'invoice_id'       => $single_invoice_id,
								'created_at'       => current_time('Y-m-d H:i:s'),
							);
							$wpdb->insert(WLSM_DISCOUNTS, $discount_data);
						}
					}
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				// Automatic per-invoice email/SMS notifications are disabled.
				// Staff send outstanding fee reminders manually from Fee Invoices or Consolidated Fee Reminder.

				if (isset($new_payment_id)) {
					// Notify for offline fee submission.
					$data = array(
						'school_id'  => $school_id,
						'session_id' => $session_id,
						'payment_id' => $new_payment_id,
					);

					// Send emails immediately
					WLSM_Schedule::notify_for_offline_fee_submission($data['school_id'], $data['session_id'], $data['payment_id']);
					WLSM_Schedule::notify_for_offline_fee_submission_to_parent($data['school_id'], $data['session_id'], $data['payment_id']);
					WLSM_Notify::notify_for_payment_receipt($data);
				}

				$debug_log('Database operations completed successfully');
				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$debug_log('Exception caught during database operations', [
					'message' => $exception->getMessage(),
					'file' => $exception->getFile(),
					'line' => $exception->getLine(),
					'wpdb_last_error' => $wpdb->last_error,
					'wpdb_last_query' => $wpdb->last_query
				]);
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		$debug_log('Validation failed, sending errors', ['errors' => $errors]);
		wp_send_json_error($errors);
	}

	public static function delete_invoice() {
		$current_user = WLSM_M_Role::can('delete_invoices');

		if (!$current_user) {
			die();
		}
		WLSM_Helper::check_demo();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-invoice-' . $invoice_id], 'delete-invoice-' . $invoice_id)) {
				die();
			}

			// Checks if invoice exists.
			$invoice = WLSM_M_Staff_Accountant::get_invoice($school_id, $session_id, $invoice_id);

			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_INVOICES, array('ID' => $invoice_id));
			$success = $wpdb->delete(WLSM_PAYMENTS, array('ID' => $invoice->payment_id));
			$message = esc_html__('Invoice deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function print_invoice() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			if (!wp_verify_nonce($_POST['print-invoice-' . $invoice_id], 'print-invoice-' . $invoice_id)) {
				die();
			}

			// Checks if invoice exists.
			$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);

			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}

			$payments = WLSM_M_Staff_Accountant::get_invoice_payments($invoice_id);
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/invoice.php';

		$html = ob_get_clean();

		wp_send_json_success(array('html' => $html));
	}

	public static function send_invoice_email() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			if (!wp_verify_nonce($_POST['send-invoice-email-' . $invoice_id], 'send-invoice-email-' . $invoice_id)) {
				die();
			}

			$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);
			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}

			$email_sent_key = 'wlsm_invoice_email_sent_' . $invoice_id;
			delete_transient($email_sent_key);

			$data = array(
				'school_id'  => $school_id,
				'session_id' => $session_id,
				'invoice_id' => $invoice_id,
				'manual'     => true,
			);

			WLSM_Notify::notify_for_invoice_generated($data);
			$sent = get_transient($email_sent_key);

			ob_get_clean();

			if ($sent) {
				wp_send_json_success(array('message' => esc_html__('Invoice email sent successfully.', 'school-management')));
			} else {
				wp_send_json_error(esc_html__('Failed to send invoice email. Enable Invoice Generated Email in Settings and check the student email address.', 'school-management'));
			}
		} catch (Exception $exception) {
			ob_get_clean();
			wp_send_json_error($exception->getMessage());
		}
	}

	/**
	 * Load consolidated fee reminder service classes.
	 */
	private static function load_family_reminder_services() {
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsStudentBalanceService.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsFamilyReminderService.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/SmsReminderEmailBuilder.php';
	}

	/**
	 * Verify consolidated fee reminder AJAX nonce.
	 */
	private static function verify_consolidated_fee_reminder_nonce() {
		if ( ! isset( $_POST['consolidated-fee-reminder'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['consolidated-fee-reminder'] ) ), 'consolidated-fee-reminder' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'school-management' ) );
		}
	}

	/**
	 * Save the consolidated outstanding fee reminder email template.
	 */
	public static function save_consolidated_fee_reminder_template() {
		$current_user = WLSM_M_Role::can( 'manage_settings' );
		if ( ! $current_user ) {
			die();
		}

		if ( ! isset( $_POST['save-consolidated-fee-reminder-template'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['save-consolidated-fee-reminder-template'] ) ), 'save-consolidated-fee-reminder-template' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'school-management' ) );
		}

		global $wpdb;
		$school_id = $current_user['school']['id'];
		$subject   = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$body      = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';

		if ( '' === trim( $subject ) || '' === trim( $body ) ) {
			wp_send_json_error( esc_html__( 'Email subject and body are required.', 'school-management' ) );
		}

		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT ID, setting_value FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = "email_student_invoice_due_date_student"', $school_id ) );
		$settings = $existing ? maybe_unserialize( $existing->setting_value ) : array();
		$settings = is_array( $settings ) ? $settings : array();
		$settings['subject'] = $subject;
		$settings['body']    = $body;
		if ( ! isset( $settings['enable'] ) ) {
			$settings['enable'] = 0;
		}

		if ( $existing ) {
			$updated = $wpdb->update( WLSM_SETTINGS, array( 'setting_value' => serialize( $settings ) ), array( 'ID' => $existing->ID ) );
		} else {
			$updated = $wpdb->insert( WLSM_SETTINGS, array( 'setting_key' => 'email_student_invoice_due_date_student', 'setting_value' => serialize( $settings ), 'school_id' => $school_id ) );
		}

		if ( false === $updated ) {
			wp_send_json_error( esc_html__( 'Template could not be saved.', 'school-management' ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Reminder email template saved.', 'school-management' ) ) );
	}

	/**
	 * Save the invoice generated email template from the invoice emails page.
	 */
	public static function save_invoice_email_template() {
		$current_user = WLSM_M_Role::can( 'manage_settings' );
		if ( ! $current_user ) {
			die();
		}

		if ( ! isset( $_POST['save-invoice-email-template'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['save-invoice-email-template'] ) ), 'save-invoice-email-template' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'school-management' ) );
		}

		global $wpdb;
		$school_id = $current_user['school']['id'];
		$enable    = isset( $_POST['enable'] ) ? 1 : 0;
		$subject   = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$body      = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';

		if ( '' === trim( $subject ) || '' === trim( $body ) ) {
			wp_send_json_error( esc_html__( 'Email subject and body are required.', 'school-management' ) );
		}

		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = "email_invoice_generated"', $school_id ) );
		$settings = array( 'enable' => $enable, 'subject' => $subject, 'body' => $body );

		if ( $existing ) {
			$updated = $wpdb->update( WLSM_SETTINGS, array( 'setting_value' => serialize( $settings ) ), array( 'ID' => $existing->ID ) );
		} else {
			$updated = $wpdb->insert( WLSM_SETTINGS, array( 'setting_key' => 'email_invoice_generated', 'setting_value' => serialize( $settings ), 'school_id' => $school_id ) );
		}

		if ( false === $updated ) {
			wp_send_json_error( esc_html__( 'Template could not be saved.', 'school-management' ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Invoice email template saved.', 'school-management' ) ) );
	}

	/**
	 * Consolidated outstanding report (term-wise per student).
	 *
	 * @param int $school_id  School ID.
	 * @param int $session_id Session ID.
	 * @param int $class_id   Class filter.
	 * @param int $section_id Section filter.
	 */
	private static function get_invoices_report_consolidated( $school_id, $session_id, $class_id, $section_id ) {
		self::load_family_reminder_services();

		$draw_response = isset( $_POST['draw'] ) ? intval( $_POST['draw'] ) : 0;
		$output        = array(
			'draw'            => $draw_response,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		$rows = SmsFamilyReminderService::list_report_student_rows( $school_id, $session_id, $class_id, $section_id, true );

		if ( isset( $_POST['search']['value'] ) ) {
			$search_value = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['search']['value'] ) ) ) );
			if ( '' !== $search_value ) {
				$rows = array_values(
					array_filter(
						$rows,
						function( $row ) use ( $search_value ) {
							$haystack = strtolower(
								$row['email'] . ' ' . $row['name'] . ' ' . $row['class_label'] . ' ' . $row['enrollment_number']
							);
							return false !== strpos( $haystack, $search_value );
						}
					)
				);
			}
		}

		$total_rows_count  = count( $rows );
		$filter_rows_count = $total_rows_count;
		$start             = isset( $_POST['start'] ) ? absint( $_POST['start'] ) : 0;
		$length            = isset( $_POST['length'] ) ? intval( $_POST['length'] ) : -1;

		if ( -1 !== $length ) {
			$rows = array_slice( $rows, $start, absint( $length ) );
		}

		$term_keys = array( 'first_term', 'second_term', 'third_term' );
		$data      = array();
		$serial    = $start;

		foreach ( $rows as $row ) {
			$serial++;
			$term_cells = array();
			foreach ( $term_keys as $term_key ) {
				$amount       = isset( $row['term_outstanding'][ $term_key ] ) ? (float) $row['term_outstanding'][ $term_key ] : 0.0;
				$term_cells[] = esc_html( WLSM_Config::get_money_text( $amount, $school_id ) );
			}

			$data[] = array(
				(string) $serial,
				esc_html( $row['email'] ),
				esc_html( $row['name'] ),
				esc_html( $row['class_label'] ),
				esc_html( $row['enrollment_number'] ),
				$term_cells[0],
				$term_cells[1],
				$term_cells[2],
				esc_html( WLSM_Config::get_money_text( $row['prior_outstanding'], $school_id ) ),
				'<span class="wlsm-font-bold">' . esc_html( WLSM_Config::get_money_text( $row['total_outstanding'], $school_id ) ) . '</span>',
				self::render_student_statement_action_buttons( $row['student_id'], $row['email'], $row['name'], $row['total_outstanding'] ),
			);
		}

		$output['recordsTotal']    = $total_rows_count;
		$output['recordsFiltered'] = $filter_rows_count;
		$output['data']            = $data;

		echo wp_json_encode( $output );
		die();
	}

	/**
	 * @param int    $student_id   Student record ID.
	 * @param string $email        Notification email.
	 * @param string $student_name Student name.
	 * @param float  $outstanding  Outstanding amount.
	 * @return string
	 */
	private static function render_student_statement_action_buttons( $student_id, $email, $student_name, $outstanding = 0 ) {
		$disabled = ( (float) $outstanding <= 0.009 ) ? ' disabled' : '';
		ob_start();
		?>
		<button type="button" class="btn btn-link btn-sm p-0 wlsm-preview-student-reminder" data-student-id="<?php echo esc_attr( $student_id ); ?>" data-email="<?php echo esc_attr( $email ); ?>" data-student-name="<?php echo esc_attr( $student_name ); ?>">
			<?php esc_html_e( 'Preview', 'school-management' ); ?>
		</button>
		<span class="text-muted mx-1">|</span>
		<button type="button" class="btn btn-link btn-sm p-0 wlsm-send-student-reminder" data-student-id="<?php echo esc_attr( $student_id ); ?>" data-email="<?php echo esc_attr( $email ); ?>" data-student-name="<?php echo esc_attr( $student_name ); ?>"<?php echo $disabled ? ' disabled' : ''; ?>>
			<?php esc_html_e( 'Send', 'school-management' ); ?>
		</button>
		<?php
		return ob_get_clean();
	}

	public static function list_family_reminders() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email_like = isset( $_POST['student_email'] ) ? sanitize_text_field( wp_unslash( $_POST['student_email'] ) ) : '';
		if ( '' === $email_like && isset( $_POST['parent_email'] ) ) {
			$email_like = sanitize_text_field( wp_unslash( $_POST['parent_email'] ) );
		}

		$families = SmsFamilyReminderService::list_families( $school_id, $session_id, $email_like );
		$html     = self::render_family_reminder_list_table( $families, $school_id );

		wp_send_json_success(
			array(
				'html'  => $html,
				'count' => count( $families ),
			)
		);
	}

	public static function preview_family_reminder() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select or search for a valid parent email.', 'school-management' ) );
		}

		$family = SmsFamilyReminderService::get_family_by_email( $school_id, $session_id, $email );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'No students found for this email address.', 'school-management' ) );
		}

		$composed = SmsFamilyReminderService::compose_family_reminder_email( $family, $school_id, $email );
		$preview_html = $composed['body'];
		foreach ( $composed['placeholders'] as $placeholder_key => $placeholder_value ) {
			$preview_html = str_replace( $placeholder_key, $placeholder_value, $preview_html );
		}

		$summary = self::format_reminder_preview_summary(
			$email,
			count( $family['students'] ),
			$family['family_total_outstanding'],
			$school_id
		);

		wp_send_json_success(
			array(
				'html'    => $preview_html,
				'summary' => $summary,
				'email'   => $email,
			)
		);
	}

	public static function preview_student_reminder() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = SmsFamilyReminderService::get_student_reminder_family( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'Student not found.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$email    = $family['email'];
		$composed = SmsFamilyReminderService::compose_family_reminder_email( $family, $school_id, $email );
		$preview_html = $composed['body'];
		foreach ( $composed['placeholders'] as $placeholder_key => $placeholder_value ) {
			$preview_html = str_replace( $placeholder_key, $placeholder_value, $preview_html );
		}

		$summary = self::format_reminder_preview_summary(
			$email,
			1,
			$family['family_total_outstanding'],
			$school_id,
			$family['student_name']
		);

		wp_send_json_success(
			array(
				'html'              => $preview_html,
				'summary'           => $summary,
				'email'             => $email,
				'student_record_id' => $student_record_id,
				'student_name'      => $family['student_name'],
			)
		);
	}

	public static function send_family_reminder() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select a valid parent email.', 'school-management' ) );
		}

		$result = SmsFamilyReminderService::send_family_reminder( $school_id, $session_id, $email );

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_student_reminder() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = SmsFamilyReminderService::get_student_reminder_family( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'Student not found.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$result = SmsFamilyReminderService::send_student_reminder( $school_id, $session_id, $student_record_id );

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_bulk_family_reminders() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_consolidated_fee_reminder_nonce();
		self::load_family_reminder_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$emails     = isset( $_POST['family_emails'] ) ? array_map( 'sanitize_email', (array) wp_unslash( $_POST['family_emails'] ) ) : array();
		$emails     = array_filter( array_unique( $emails ), 'is_email' );

		$result = SmsFamilyReminderService::send_bulk_family_reminders( $school_id, $session_id, $emails );

		if ( $result['sent'] > 0 ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * @param string $email         Notification email.
	 * @param int    $student_count Number of students in reminder.
	 * @param float  $total         Outstanding total.
	 * @param int    $school_id     School ID.
	 * @param string $student_name  Optional single-student name.
	 * @return string
	 */
	private static function format_reminder_preview_summary( $email, $student_count, $total, $school_id, $student_name = '' ) {
		$money = WLSM_Config::get_money_text( $total, $school_id );

		if ( '' !== $student_name ) {
			return sprintf(
				/* translators: 1: email, 2: student name, 3: amount */
				esc_html__( 'Email: %1$s | Student: %2$s | Outstanding: %3$s', 'school-management' ),
				esc_html( $email ),
				esc_html( $student_name ),
				$money
			);
		}

		return sprintf(
			/* translators: 1: email, 2: student count, 3: amount */
			esc_html__( 'Email: %1$s | Students: %2$d | Family total outstanding: %3$s', 'school-management' ),
			esc_html( $email ),
			(int) $student_count,
			$money
		);
	}

	/**
	 * @param array $families  Family list rows.
	 * @param int   $school_id School ID.
	 * @return string
	 */
	private static function render_family_reminder_list_table( $families, $school_id ) {
		if ( empty( $families ) ) {
			return '<p class="text-muted mb-0">' . esc_html__( 'No families found.', 'school-management' ) . '</p>';
		}

		ob_start();
		?>
		<div class="table-responsive">
			<table class="table table-bordered table-hover table-sm" id="wlsm-family-reminder-table">
				<thead class="thead-light">
					<tr>
						<th><input type="checkbox" id="wlsm-family-reminder-select-all" checked></th>
						<th><?php esc_html_e( 'Student Email', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Students', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Family Outstanding', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $families as $family ) { ?>
					<tr class="wlsm-family-reminder-row">
						<td>
							<input type="checkbox" class="wlsm-family-reminder-select" name="family_emails[]" value="<?php echo esc_attr( $family['email'] ); ?>" <?php checked( $family['family_outstanding'] > 0.009 ); ?>>
						</td>
						<td><?php echo esc_html( $family['email'] ); ?></td>
						<td>
							<?php echo esc_html( (string) $family['student_count'] ); ?>
							<?php if ( empty( $family['students'] ) ) { ?>
							<small class="d-block text-muted"><?php echo esc_html( implode( ', ', $family['student_names'] ) ); ?></small>
							<?php } ?>
						</td>
						<td><?php echo esc_html( WLSM_Config::get_money_text( $family['family_outstanding'], $school_id ) ); ?></td>
						<td>
							<button type="button" class="btn btn-link btn-sm p-0 wlsm-select-family-email" data-email="<?php echo esc_attr( $family['email'] ); ?>">
								<?php esc_html_e( 'Select all children', 'school-management' ); ?>
							</button>
						</td>
					</tr>
					<?php if ( ! empty( $family['students'] ) ) { ?>
					<tr class="wlsm-family-students-row">
						<td colspan="5" class="p-0 border-top-0">
							<div class="px-3 py-2 bg-light">
								<p class="mb-2 small text-muted"><?php esc_html_e( 'Send a reminder for one child only using the buttons below.', 'school-management' ); ?></p>
								<div class="table-responsive">
									<table class="table table-sm table-bordered mb-0 bg-white">
										<thead class="thead-light">
											<tr>
												<th><?php esc_html_e( 'Student', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Reg. No.', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Outstanding', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $family['students'] as $student ) { ?>
											<tr>
												<td><?php echo esc_html( $student['name'] ); ?></td>
												<td><?php echo esc_html( $student['enrollment_number'] ); ?></td>
												<td><?php echo esc_html( WLSM_Config::get_money_text( $student['outstanding'], $school_id ) ); ?></td>
												<td class="text-nowrap">
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-preview-student-reminder" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>">
														<?php esc_html_e( 'Preview', 'school-management' ); ?>
													</button>
													<span class="text-muted mx-1">|</span>
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-send-student-reminder" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>" <?php disabled( $student['outstanding'] <= 0.009 ); ?>>
														<?php esc_html_e( 'Send', 'school-management' ); ?>
													</button>
												</td>
											</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>
						</td>
					</tr>
					<?php } ?>
					<?php } ?>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Load invoice email service classes.
	 */
	private static function load_invoice_email_services() {
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/InvoiceEmailService.php';
	}

	private static function verify_invoice_emails_nonce() {
		if ( ! isset( $_POST['invoice-emails'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['invoice-emails'] ) ), 'invoice-emails' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'school-management' ) );
		}
	}

	public static function list_invoice_email_families() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email_like = isset( $_POST['student_email'] ) ? sanitize_text_field( wp_unslash( $_POST['student_email'] ) ) : '';

		$families = InvoiceEmailService::list_families( $school_id, $session_id, $email_like );
		$html     = self::render_invoice_email_list_table( $families, $school_id );

		wp_send_json_success(
			array(
				'html'  => $html,
				'count' => count( $families ),
			)
		);
	}

	public static function preview_invoice_email_family() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select or search for a valid parent email.', 'school-management' ) );
		}

		$family = InvoiceEmailService::get_family_invoices( $school_id, $session_id, $email );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'No students found for this email address.', 'school-management' ) );
		}

		$composed = InvoiceEmailService::compose_family_invoice_email( $family, $school_id, $email );

		$summary = self::format_invoice_email_preview_summary(
			$email,
			count( $family['students'] ),
			$family['invoice_count'],
			$family['family_total_balance'],
			$school_id
		);

		wp_send_json_success(
			array(
				'html'    => $composed['body'],
				'summary' => $summary,
				'email'   => $email,
			)
		);
	}

	public static function preview_invoice_email_student() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = InvoiceEmailService::get_student_invoices( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'Student not found.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$email    = $family['email'];
		$composed = InvoiceEmailService::compose_family_invoice_email( $family, $school_id, $email );

		$summary = self::format_invoice_email_preview_summary(
			$email,
			1,
			$family['invoice_count'],
			$family['family_total_balance'],
			$school_id,
			$family['student_name']
		);

		wp_send_json_success(
			array(
				'html'              => $composed['body'],
				'summary'           => $summary,
				'email'             => $email,
				'student_record_id' => $student_record_id,
				'student_name'      => $family['student_name'],
			)
		);
	}

	public static function send_invoice_email_family() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select a valid parent email.', 'school-management' ) );
		}

		$result = InvoiceEmailService::send_family_invoice_email( $school_id, $session_id, $email );

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_invoice_email_student() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = InvoiceEmailService::get_student_invoices( $school_id, $session_id, $student_record_id );
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'Student not found.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$result = InvoiceEmailService::send_student_invoice_email( $school_id, $session_id, $student_record_id );

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_bulk_invoice_emails() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_invoice_emails_nonce();
		self::load_invoice_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$emails     = isset( $_POST['family_emails'] ) ? array_map( 'sanitize_email', (array) wp_unslash( $_POST['family_emails'] ) ) : array();
		$emails     = array_filter( array_unique( $emails ), 'is_email' );

		$result = InvoiceEmailService::send_bulk_invoice_emails( $school_id, $session_id, $emails );

		if ( $result['sent'] > 0 ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * @param string $email         Notification email.
	 * @param int    $student_count Number of students.
	 * @param int    $invoice_count Number of pending invoices.
	 * @param float  $balance       Outstanding balance.
	 * @param int    $school_id     School ID.
	 * @param string $student_name  Optional single-student name.
	 * @return string
	 */
	private static function format_invoice_email_preview_summary( $email, $student_count, $invoice_count, $balance, $school_id, $student_name = '' ) {
		$money = WLSM_Config::get_money_text( $balance, $school_id );

		if ( '' !== $student_name ) {
			return sprintf(
				/* translators: 1: email, 2: student name, 3: invoice count, 4: amount */
				esc_html__( 'Email: %1$s | Student: %2$s | Pending invoices: %3$d | Outstanding: %4$s', 'school-management' ),
				esc_html( $email ),
				esc_html( $student_name ),
				(int) $invoice_count,
				$money
			);
		}

		return sprintf(
			/* translators: 1: email, 2: student count, 3: invoice count, 4: amount */
			esc_html__( 'Email: %1$s | Students: %2$d | Pending invoices: %3$d | Family outstanding: %4$s', 'school-management' ),
			esc_html( $email ),
			(int) $student_count,
			(int) $invoice_count,
			$money
		);
	}

	private static function render_invoice_email_list_table( $families, $school_id ) {
		if ( empty( $families ) ) {
			return '<p class="text-muted mb-0">' . esc_html__( 'No families found.', 'school-management' ) . '</p>';
		}

		ob_start();
		?>
		<div class="table-responsive">
			<table class="table table-bordered table-hover table-sm" id="wlsm-invoice-email-table">
				<thead class="thead-light">
					<tr>
						<th><input type="checkbox" id="wlsm-invoice-email-select-all" checked></th>
						<th><?php esc_html_e( 'Student Email', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Students', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Family Balance', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $families as $family ) { ?>
					<tr class="wlsm-invoice-email-row">
						<td>
							<input type="checkbox" class="wlsm-invoice-email-select" name="family_emails[]" value="<?php echo esc_attr( $family['email'] ); ?>" checked>
						</td>
						<td><?php echo esc_html( $family['email'] ); ?></td>
						<td>
							<?php echo esc_html( (string) $family['student_count'] ); ?>
							<?php if ( empty( $family['students'] ) ) { ?>
							<small class="d-block text-muted"><?php echo esc_html( implode( ', ', $family['student_names'] ) ); ?></small>
							<?php } ?>
						</td>
						<td><?php echo esc_html( WLSM_Config::get_money_text( $family['family_outstanding'], $school_id ) ); ?></td>
						<td>
							<button type="button" class="btn btn-link btn-sm p-0 wlsm-select-invoice-email" data-email="<?php echo esc_attr( $family['email'] ); ?>">
								<?php esc_html_e( 'Select this family', 'school-management' ); ?>
							</button>
						</td>
					</tr>
					<?php if ( ! empty( $family['students'] ) ) { ?>
					<tr class="wlsm-invoice-email-students-row">
						<td colspan="5" class="p-0 border-top-0">
							<div class="px-3 py-2 bg-light">
								<p class="mb-2 small text-muted"><?php esc_html_e( 'Send an invoice email for one child only using the buttons below.', 'school-management' ); ?></p>
								<div class="table-responsive">
									<table class="table table-sm table-bordered mb-0 bg-white">
										<thead class="thead-light">
											<tr>
												<th><?php esc_html_e( 'Student', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Reg. No.', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Balance', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $family['students'] as $student ) { ?>
											<tr>
												<td><?php echo esc_html( $student['name'] ); ?></td>
												<td><?php echo esc_html( $student['enrollment_number'] ); ?></td>
												<td><?php echo esc_html( WLSM_Config::get_money_text( $student['outstanding'], $school_id ) ); ?></td>
												<td class="text-nowrap">
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-preview-invoice-student" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>">
														<?php esc_html_e( 'Preview', 'school-management' ); ?>
													</button>
													<span class="text-muted mx-1">|</span>
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-send-invoice-student" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>">
														<?php esc_html_e( 'Send', 'school-management' ); ?>
													</button>
												</td>
											</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>
						</td>
					</tr>
					<?php } ?>
					<?php } ?>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Load receipt email service classes.
	 */
	private static function load_receipt_email_services() {
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/family-reminder/ReceiptEmailService.php';
	}

	private static function verify_receipt_emails_nonce() {
		if ( ! isset( $_POST['receipt-emails'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['receipt-emails'] ) ), 'receipt-emails' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'school-management' ) );
		}
	}

	/**
	 * @return array{class_id:int,section_id:int,term:string}
	 */
	private static function get_receipt_email_filters_from_request() {
		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
		if ( in_array( strtolower( $term ), array( 'all', 'all_terms' ), true ) ) {
			$term = '';
		}

		return array(
			'class_id'   => isset( $_POST['class_id'] ) ? absint( $_POST['class_id'] ) : 0,
			'section_id' => isset( $_POST['section_id'] ) ? absint( $_POST['section_id'] ) : 0,
			'term'       => $term,
		);
	}

	public static function list_receipt_email_families() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email_like = isset( $_POST['student_email'] ) ? sanitize_text_field( wp_unslash( $_POST['student_email'] ) ) : '';
		$filters    = self::get_receipt_email_filters_from_request();

		$families = ReceiptEmailService::list_families(
			$school_id,
			$session_id,
			$email_like,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);
		$html = self::render_receipt_email_list_table( $families, $school_id );

		wp_send_json_success(
			array(
				'html'  => $html,
				'count' => count( $families ),
			)
		);
	}

	public static function preview_receipt_email_family() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';
		$filters    = self::get_receipt_email_filters_from_request();

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select or search for a valid parent email.', 'school-management' ) );
		}

		$family = ReceiptEmailService::get_family_receipts(
			$school_id,
			$session_id,
			$email,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);
		if ( ! $family || empty( $family['payment_count'] ) ) {
			wp_send_json_error( esc_html__( 'No payments found for this email address with the selected filters.', 'school-management' ) );
		}

		$composed = ReceiptEmailService::compose_family_receipt_email( $family, $school_id, $email );
		$summary  = self::format_receipt_email_preview_summary(
			$email,
			count( $family['students'] ),
			$family['payment_count'],
			$family['family_total_paid'],
			$school_id,
			'',
			isset( $family['term_label'] ) ? $family['term_label'] : ''
		);

		wp_send_json_success(
			array(
				'html'    => $composed['body'],
				'summary' => $summary,
				'email'   => $email,
			)
		);
	}

	public static function preview_receipt_email_student() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';
		$filters           = self::get_receipt_email_filters_from_request();

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = ReceiptEmailService::get_student_receipts(
			$school_id,
			$session_id,
			$student_record_id,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);
		if ( ! $family || empty( $family['payment_count'] ) ) {
			wp_send_json_error( esc_html__( 'No payments found for this student with the selected filters.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$email    = $family['email'];
		$composed = ReceiptEmailService::compose_family_receipt_email( $family, $school_id, $email );
		$summary  = self::format_receipt_email_preview_summary(
			$email,
			1,
			$family['payment_count'],
			$family['family_total_paid'],
			$school_id,
			$family['student_name'],
			isset( $family['term_label'] ) ? $family['term_label'] : ''
		);

		wp_send_json_success(
			array(
				'html'              => $composed['body'],
				'summary'           => $summary,
				'email'             => $email,
				'student_record_id' => $student_record_id,
				'student_name'      => $family['student_name'],
			)
		);
	}

	public static function send_receipt_email_family() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$email      = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';
		$filters    = self::get_receipt_email_filters_from_request();

		if ( ! is_email( $email ) ) {
			wp_send_json_error( esc_html__( 'Please select a valid parent email.', 'school-management' ) );
		}

		$result = ReceiptEmailService::send_family_receipt_email(
			$school_id,
			$session_id,
			$email,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_receipt_email_student() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id         = $current_user['school']['id'];
		$session_id        = $current_user['session']['ID'];
		$student_record_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$email             = isset( $_POST['selected_email'] ) ? sanitize_email( wp_unslash( $_POST['selected_email'] ) ) : '';
		$filters           = self::get_receipt_email_filters_from_request();

		if ( ! $student_record_id ) {
			wp_send_json_error( esc_html__( 'Please select a student.', 'school-management' ) );
		}

		$family = ReceiptEmailService::get_student_receipts(
			$school_id,
			$session_id,
			$student_record_id,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);
		if ( ! $family ) {
			wp_send_json_error( esc_html__( 'Student not found.', 'school-management' ) );
		}

		if ( is_email( $email ) && strtolower( $email ) !== $family['email'] ) {
			wp_send_json_error( esc_html__( 'Student does not belong to the selected email address.', 'school-management' ) );
		}

		$result = ReceiptEmailService::send_student_receipt_email(
			$school_id,
			$session_id,
			$student_record_id,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);

		if ( ! empty( $result['skipped'] ) ) {
			wp_send_json_error( $result['message'] );
		} elseif ( ! empty( $result['sent'] ) ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	public static function send_bulk_receipt_emails() {
		$current_user = WLSM_M_Role::can( 'view_invoices' );
		if ( ! $current_user ) {
			die();
		}

		self::verify_receipt_emails_nonce();
		self::load_receipt_email_services();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$emails     = isset( $_POST['family_emails'] ) ? array_map( 'sanitize_email', (array) wp_unslash( $_POST['family_emails'] ) ) : array();
		$emails     = array_filter( array_unique( $emails ), 'is_email' );
		$filters    = self::get_receipt_email_filters_from_request();

		$result = ReceiptEmailService::send_bulk_receipt_emails(
			$school_id,
			$session_id,
			$emails,
			$filters['class_id'],
			$filters['section_id'],
			$filters['term']
		);

		if ( $result['sent'] > 0 ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * @param string $email          Notification email.
	 * @param int    $student_count  Number of students.
	 * @param int    $payment_count  Number of payments.
	 * @param float  $total_paid     Total paid amount.
	 * @param int    $school_id      School ID.
	 * @param string $student_name   Optional single-student name.
	 * @return string
	 */
	private static function format_receipt_email_preview_summary( $email, $student_count, $payment_count, $total_paid, $school_id, $student_name = '', $term_label = '' ) {
		$money = WLSM_Config::get_money_text( $total_paid, $school_id );
		$term_suffix = '';
		if ( '' !== trim( (string) $term_label ) && '-' !== $term_label ) {
			$term_suffix = ' | ' . sprintf(
				/* translators: %s: term label */
				esc_html__( 'Term: %s', 'school-management' ),
				esc_html( $term_label )
			);
		}

		if ( '' !== $student_name ) {
			return sprintf(
				/* translators: 1: email, 2: student name, 3: payment count, 4: amount */
				esc_html__( 'Email: %1$s | Student: %2$s | Payments: %3$d | Total paid: %4$s', 'school-management' ),
				esc_html( $email ),
				esc_html( $student_name ),
				(int) $payment_count,
				$money
			) . $term_suffix;
		}

		return sprintf(
			/* translators: 1: email, 2: student count, 3: payment count, 4: amount */
			esc_html__( 'Email: %1$s | Students: %2$d | Payments: %3$d | Family total paid: %4$s', 'school-management' ),
			esc_html( $email ),
			(int) $student_count,
			(int) $payment_count,
			$money
		) . $term_suffix;
	}

	private static function render_receipt_email_list_table( $families, $school_id ) {
		if ( empty( $families ) ) {
			return '<p class="text-muted mb-0">' . esc_html__( 'No families found.', 'school-management' ) . '</p>';
		}

		ob_start();
		?>
		<div class="table-responsive">
			<table class="table table-bordered table-hover table-sm" id="wlsm-receipt-email-table">
				<thead class="thead-light">
					<tr>
						<th><input type="checkbox" id="wlsm-receipt-email-select-all" checked></th>
						<th><?php esc_html_e( 'Student Email', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Students', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Payments', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Total Paid', 'school-management' ); ?></th>
						<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $families as $family ) { ?>
					<tr class="wlsm-receipt-email-row">
						<td>
							<input type="checkbox" class="wlsm-receipt-email-select" name="family_emails[]" value="<?php echo esc_attr( $family['email'] ); ?>" checked>
						</td>
						<td><?php echo esc_html( $family['email'] ); ?></td>
						<td>
							<?php echo esc_html( (string) $family['student_count'] ); ?>
							<?php if ( empty( $family['students'] ) ) { ?>
							<small class="d-block text-muted"><?php echo esc_html( implode( ', ', $family['student_names'] ) ); ?></small>
							<?php } ?>
						</td>
						<td><?php echo esc_html( (string) $family['payment_count'] ); ?></td>
						<td><?php echo esc_html( WLSM_Config::get_money_text( $family['family_total'], $school_id ) ); ?></td>
						<td>
							<button type="button" class="btn btn-link btn-sm p-0 wlsm-select-receipt-email" data-email="<?php echo esc_attr( $family['email'] ); ?>">
								<?php esc_html_e( 'Select this family', 'school-management' ); ?>
							</button>
						</td>
					</tr>
					<?php if ( ! empty( $family['students'] ) ) { ?>
					<tr class="wlsm-receipt-email-students-row">
						<td colspan="6" class="p-0 border-top-0">
							<div class="px-3 py-2 bg-light">
								<p class="mb-2 small text-muted"><?php esc_html_e( 'Send a receipt email for one child only using the buttons below.', 'school-management' ); ?></p>
								<div class="table-responsive">
									<table class="table table-sm table-bordered mb-0 bg-white">
										<thead class="thead-light">
											<tr>
												<th><?php esc_html_e( 'Student', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Reg. No.', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Payments', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Total Paid', 'school-management' ); ?></th>
												<th><?php esc_html_e( 'Action', 'school-management' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $family['students'] as $student ) { ?>
											<tr>
												<td><?php echo esc_html( $student['name'] ); ?></td>
												<td><?php echo esc_html( $student['enrollment_number'] ); ?></td>
												<td><?php echo esc_html( (string) $student['payment_count'] ); ?></td>
												<td><?php echo esc_html( WLSM_Config::get_money_text( $student['total_paid'], $school_id ) ); ?></td>
												<td class="text-nowrap">
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-preview-receipt-student" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>">
														<?php esc_html_e( 'Preview', 'school-management' ); ?>
													</button>
													<span class="text-muted mx-1">|</span>
													<button type="button" class="btn btn-link btn-sm p-0 wlsm-send-receipt-student" data-student-id="<?php echo esc_attr( $student['student_id'] ); ?>" data-email="<?php echo esc_attr( $family['email'] ); ?>" data-student-name="<?php echo esc_attr( $student['name'] ); ?>">
														<?php esc_html_e( 'Send', 'school-management' ); ?>
													</button>
												</td>
											</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							</div>
						</td>
					</tr>
					<?php } ?>
					<?php } ?>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function print_bulk_invoices() {

		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		$class_id   = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
		$section_id = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
		$is_paid    = isset($_POST['paid']) ? sanitize_text_field($_POST['paid']) : null;

		try {
			ob_start();
			global $wpdb;

			// Start validation.
			$errors = array();

			if (empty($class_id)) {
				$errors['class_id'] = esc_html__('Please select a class.', 'school-management');
			} else {
				// Checks if class exists in the school.
				$class_school = WLSM_M_Staff_Class::get_class($school_id, $class_id);

				if (!$class_school) {
					$errors['class_id'] = esc_html__('Class not found.', 'school-management');
				} else {
					$class_school_id = $class_school->ID;

					if ($section_id) {
						$section = WLSM_M_Staff_Class::fetch_section($school_id, $section_id, $class_school_id);
						if (!$section) {
							$errors['section_id'] = esc_html__('Section not found.', 'school-management');
						} else {
							$section_label = WLSM_M_Staff_Class::get_section_label_text($section->label);
						}
					} else {
						$section_label = esc_html__('All', 'school-management');
					}

					$class       = WLSM_M_Class::fetch_class($class_id);
					$class_label = WLSM_M_Class::get_label_text($class->label);
				}
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {

			$query = WLSM_M_Staff_Accountant::fetch_bulk_invoices($school_id, $session_id, $class_id);

			if ($section_id) {
				$query .= " AND sr.section_id = $section_id";
			}

			if($is_paid == 'unpaid'){
				$query .= " AND i.status = 'unpaid'";
			} elseif ( $is_paid == 'partially_paid') {
				$query .= " AND i.status = 'partially_paid'";
			} else {
				$query .= " AND i.status = 'paid'";
			}

			$invoices = $wpdb->get_results($query);
			ob_start();

			if (!empty($invoices) ) {
				require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/bulk_invoices.php';
			}

			$html = ob_get_clean();

			if (empty($invoices) ) {
				$json = json_encode(array(
					'message_title' => esc_html__('No Invoices Found.', 'school-management'),
				));
			} else {
				$json = json_encode(array(
					'message_title' => esc_html__('Print Invoices Cards', 'school-management'),
				));
			}

			wp_send_json_success(array('html' => $html, 'json' => $json));
		}

		wp_send_json_error($errors);
	}

	public static function print_invoice_fee_structure() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$student_id = isset($_POST['student_id']) ? absint($_POST['student_id']) : 0;

			if (!wp_verify_nonce($_POST['print-invoice-fee-structure'], 'print-invoice-fee-structure')) {
				die();
			}

			// Checks if student exists.
			$student = WLSM_M_Staff_General::fetch_student($school_id, $session_id, $student_id);

			if (!$student) {
				throw new Exception(esc_html__('Student not found.', 'school-management'));
			}

			$fee_structure = WLSM_M_Staff_Accountant::fetch_student_assigned_fees($school_id, $student_id);


			$fees     = WLSM_M_Staff_Accountant::fetch_student_fees($school_id, $student_id);
			$invoices = WLSM_M_Staff_Accountant::get_student_invoices($student_id);
			$payments = WLSM_M_Staff_Accountant::get_student_payments($student_id);
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/fee_structure.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/partials/student_invoices.php';
		require_once WLSM_PLUGIN_DIR_PATH . 'includes/partials/student_payments.php';
		$html = ob_get_clean();

		wp_send_json_success(array('html' => $html));
	}

	public static function invoice_fee_auto_generate() {
		// Get the current active school and session id
		$auto_invoice_generate= unserialize(get_option('auto_invoice_generate'));

		$school_id  = $auto_invoice_generate['school_id'];
		$session_id = $auto_invoice_generate['session_id'];

		if ($school_id) {
			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_invoice_auto                = $settings_general['invoice_auto'];
		}

		try {
			ob_start();
			global $wpdb;
			$period = 'monthly';
			if ($school_invoice_auto === true) {
				$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, $period);
				
				// Check if no invoices found
				if (empty($invoices)) {
					wp_send_json_error(esc_html__('No fee structure found for invoice generation. Please ensure students have assigned fees.', 'school-management'));
				}
			} else {
				wp_send_json_error(esc_html__('Auto invoice generation is disabled for this school.', 'school-management'));
			}

		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			// Calculate last date of current month for due date
			$last_date_of_month = date('Y-m-t');
			$created_invoice_ids = array();

			$success_count = 0;
			$error_count = 0;

			foreach ($invoices as $invoice) {
				// check if session end date is greater then current date
				if (current_time('Y-m-d') < $invoice->end_date) {

					// Get student's session payable amount (with concessions)
					$student_session_payable = self::get_student_session_payable_amount($invoice->student_record_id, $school_id, $session_id);

					// Get total amount already invoiced for this student
					$total_invoiced = self::get_student_total_invoiced_amount($invoice->student_record_id, $school_id, $session_id);

					// Calculate remaining amount to be invoiced
					$remaining_amount = $student_session_payable - $total_invoiced;

					// Skip if no remaining amount or if already fully invoiced
					if ($remaining_amount <= 0) {
						continue;
					}

					// Adjust invoice amount if it exceeds remaining amount
					$invoice_amount = min($invoice->amount, $remaining_amount);

					$invoice_data = array(
						'description'          => 'Auto generated monthly invoice',
						'label'                => $invoice->label,
						'amount'               => $invoice_amount,
						'invoice_amount_total' => $invoice_amount,
						'date_issued'          => current_time('Y-m-d H:i:s'),
						'due_date'             => $last_date_of_month,
					);

					$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

					$invoice_data['invoice_number']    = $invoice_number;
					$invoice_data['student_record_id'] = $invoice->student_record_id;

					$invoice_data['added_by'] = null;

					$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
					
					if ($success) {
						$created_invoice_ids[] = $wpdb->insert_id;
						$success_count++;
					} else {
						$error_count++;
						error_log('Invoice creation failed: ' . $wpdb->last_error);
					}
				}
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if ($success_count === 0 && $error_count > 0) {
				throw new Exception('Failed to create any invoices. Check error logs for details.');
			}

			$message = sprintf(
				esc_html__('Invoice creation completed. %d successful, %d failed.', 'school-management'),
				$success_count,
				$error_count
			);

			$wpdb->query('COMMIT;');

			// Smart notification handling
			if (!empty($created_invoice_ids)) {
				require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Smart_Notify.php';
				$notification_result = WLSM_Smart_Notify::smart_notify_auto_invoices($school_id, $session_id, $created_invoice_ids, 'auto_generate_monthly');
				
				if ($notification_result['success']) {
					$message .= ' ' . $notification_result['message'];
				}
			}

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function wlsm_three_month() {
		// Get the current active school and session id
		$auto_invoice_generate= unserialize(get_option('auto_invoice_generate'));

		$school_id  = $auto_invoice_generate['school_id'];
		$session_id = $auto_invoice_generate['session_id'];
		if ($school_id) {
			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_invoice_auto                = $settings_general['invoice_auto'];
		}

		try {
			ob_start();
			global $wpdb;
			$period = 'quarterly';
			if ($school_invoice_auto === true) {
				$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, $period);
				
				// Check if no invoices found
				if (empty($invoices)) {
					wp_send_json_error(esc_html__('No fee structure found for quarterly invoice generation. Please ensure students have assigned fees.', 'school-management'));
				}
			} else {
				wp_send_json_error(esc_html__('Auto invoice generation is disabled for this school.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			// Calculate due date 3 months from current date for quarterly invoices
			$due_date_three_months = date('Y-m-d', strtotime('+3 months'));
			$created_invoice_ids = array();

			$success_count = 0;
			$error_count = 0;

			foreach ($invoices as $invoice) {
				// check if session end date is greater then current date
				if (current_time('Y-m-d') < $invoice->end_date) {

					// Get student's session payable amount (with concessions)
					$student_session_payable = self::get_student_session_payable_amount($invoice->student_record_id, $school_id, $session_id);

					// Get total amount already invoiced for this student
					$total_invoiced = self::get_student_total_invoiced_amount($invoice->student_record_id, $school_id, $session_id);

					// Calculate remaining amount to be invoiced
					$remaining_amount = $student_session_payable - $total_invoiced;

					// Skip if no remaining amount or if already fully invoiced
					if ($remaining_amount <= 0) {
						continue;
					}

					// Adjust invoice amount if it exceeds remaining amount
					$invoice_amount = min($invoice->amount, $remaining_amount);

					$invoice_data = array(
						'description'          => 'Auto generated quarterly invoice',
						'label'                => $invoice->label,
						'amount'               => $invoice_amount,
						'invoice_amount_total' => $invoice_amount,
						'date_issued'          => current_time('Y-m-d H:i:s'),
						'due_date'             => $due_date_three_months,
					);

					$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

					$invoice_data['invoice_number']    = $invoice_number;
					$invoice_data['student_record_id'] = $invoice->student_record_id;

					$invoice_data['added_by'] = null;

					$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
					
					if ($success) {
						$created_invoice_ids[] = $wpdb->insert_id;
						$success_count++;
					} else {
						$error_count++;
						error_log('Invoice creation failed: ' . $wpdb->last_error);
					}
				}
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if ($success_count === 0 && $error_count > 0) {
				throw new Exception('Failed to create any invoices. Check error logs for details.');
			}

			$message = sprintf(
				esc_html__('Invoice creation completed. %d successful, %d failed.', 'school-management'),
				$success_count,
				$error_count
			);

			$wpdb->query('COMMIT;');

			// Smart notification handling
			if (!empty($created_invoice_ids)) {
				require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_Smart_Notify.php';
				$notification_result = WLSM_Smart_Notify::smart_notify_auto_invoices($school_id, $session_id, $created_invoice_ids, 'auto_generate_quarterly');
				
				if ($notification_result['success']) {
					$message .= ' ' . $notification_result['message'];
				}
			}

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function wlsm_half_yearly() {
		// Get the current active school and session id
		$auto_invoice_generate= unserialize(get_option('auto_invoice_generate'));

		$school_id  = $auto_invoice_generate['school_id'];
		$session_id = $auto_invoice_generate['session_id'];
		if ($school_id) {
			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_invoice_auto                = $settings_general['invoice_auto'];
		}

		try {
			ob_start();
			global $wpdb;
			$period = 'half-yearly';
			if ($school_invoice_auto === true) {
				$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, $period);
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			// Calculate due date 6 months from current date for half-yearly invoices
			$due_date_six_months = date('Y-m-d', strtotime('+6 months'));
			$success_count = 0;
			$error_count = 0;

			foreach ($invoices as $invoice) {
				// check if session end date is greater then current date
				if (current_time('Y-m-d') < $invoice->end_date) {

					// Get student's session payable amount (with concessions)
					$student_session_payable = self::get_student_session_payable_amount($invoice->student_record_id, $school_id, $session_id);

					// Get total amount already invoiced for this student
					$total_invoiced = self::get_student_total_invoiced_amount($invoice->student_record_id, $school_id, $session_id);

					// Calculate remaining amount to be invoiced
					$remaining_amount = $student_session_payable - $total_invoiced;

					// Skip if no remaining amount or if already fully invoiced
					if ($remaining_amount <= 0) {
						continue;
					}

					// Adjust invoice amount if it exceeds remaining amount
					$invoice_amount = min($invoice->amount, $remaining_amount);

					$invoice_data = array(
						'description'          => 'Auto generated half-yearly invoice',
						'label'                => $invoice->label,
						'amount'               => $invoice_amount,
						'invoice_amount_total' => $invoice_amount,
						'date_issued'          => current_time('Y-m-d H:i:s'),
						'due_date'             => $due_date_six_months,
					);

					$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

					$invoice_data['invoice_number']    = $invoice_number;
					$invoice_data['student_record_id'] = $invoice->student_record_id;

					$invoice_data['added_by'] = null;

					$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
					
					if ($success) {
						$success_count++;
					} else {
						$error_count++;
						error_log('Invoice creation failed: ' . $wpdb->last_error);
					}
				}
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if ($success_count === 0 && $error_count > 0) {
				throw new Exception('Failed to create any invoices. Check error logs for details.');
			}

			$message = sprintf(
				esc_html__('Invoice creation completed. %d successful, %d failed.', 'school-management'),
				$success_count,
				$error_count
			);

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function wlsm_quadrimester() {
		// Get the current active school and session id
		$auto_invoice_generate= unserialize(get_option('auto_invoice_generate'));

		$school_id  = $auto_invoice_generate['school_id'];
		$session_id = $auto_invoice_generate['session_id'];
		if ($school_id) {
			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_invoice_auto                = $settings_general['invoice_auto'];
		}

		try {
			ob_start();
			global $wpdb;
			$period = 'quadrimester';
			if ($school_invoice_auto === true) {
				$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, $period);
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			// Calculate due date 4 months from current date for quadrimester invoices
			$due_date_four_months = date('Y-m-d', strtotime('+4 months'));
			$success_count = 0;
			$error_count = 0;

			foreach ($invoices as $invoice) {
				// check if session end date is greater then current date
				if (current_time('Y-m-d') < $invoice->end_date) {

					// Get student's session payable amount (with concessions)
					$student_session_payable = self::get_student_session_payable_amount($invoice->student_record_id, $school_id, $session_id);

					// Get total amount already invoiced for this student
					$total_invoiced = self::get_student_total_invoiced_amount($invoice->student_record_id, $school_id, $session_id);

					// Calculate remaining amount to be invoiced
					$remaining_amount = $student_session_payable - $total_invoiced;

					// Skip if no remaining amount or if already fully invoiced
					if ($remaining_amount <= 0) {
						continue;
					}

					// Adjust invoice amount if it exceeds remaining amount
					$invoice_amount = min($invoice->amount, $remaining_amount);

					$invoice_data = array(
						'description'          => 'Auto generated quadrimester invoice',
						'label'                => $invoice->label,
						'amount'               => $invoice_amount,
						'invoice_amount_total' => $invoice_amount,
						'date_issued'          => current_time('Y-m-d H:i:s'),
						'due_date'             => $due_date_four_months,
					);

					$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

					$invoice_data['invoice_number']    = $invoice_number;
					$invoice_data['student_record_id'] = $invoice->student_record_id;

					$invoice_data['added_by'] = null;

					$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
					
					if ($success) {
						$success_count++;
					} else {
						$error_count++;
						error_log('Invoice creation failed: ' . $wpdb->last_error);
					}
				}
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if ($success_count === 0 && $error_count > 0) {
				throw new Exception('Failed to create any invoices. Check error logs for details.');
			}

			$message = sprintf(
				esc_html__('Invoice creation completed. %d successful, %d failed.', 'school-management'),
				$success_count,
				$error_count
			);

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function wlsm_annually() {
		// Get the current active school and session id
		$auto_invoice_generate= unserialize(get_option('auto_invoice_generate'));

		$school_id  = $auto_invoice_generate['school_id'];
		$session_id = $auto_invoice_generate['session_id'];
		if ($school_id) {
			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_invoice_auto                = $settings_general['invoice_auto'];
		}

		try {
			ob_start();
			global $wpdb;
			$period = 'annually';
			if ($school_invoice_auto === true) {
				$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, $period);
				
				// Check if no invoices found
				if (empty($invoices)) {
					wp_send_json_error(esc_html__('No fee structure found for annual invoice generation. Please ensure students have assigned fees.', 'school-management'));
				}
			} else {
				wp_send_json_error(esc_html__('Auto invoice generation is disabled for this school.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success_count = 0;
			$error_count = 0;

			foreach ($invoices as $invoice) {
				// check if session end date is greater then current date
				if (current_time('Y-m-d') < $invoice->end_date) {

					$invoice_data = array(
						'description'          => 'Auto generated annually invoice',
						'label'                => $invoice->label,
						'amount'               => $invoice->amount,
						'invoice_amount_total' => $invoice->amount,
						'date_issued'          => current_time('Y-m-d H:i:s'),
					);

					$invoice_number = WLSM_M_Invoice::get_invoice_number($school_id);

					$invoice_data['invoice_number']    = $invoice_number;
					$invoice_data['student_record_id'] = $invoice->student_record_id;

					$invoice_data['added_by'] = null;

					$invoice_data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_INVOICES, $invoice_data);
					
					if ($success) {
						$success_count++;
					} else {
						$error_count++;
						error_log('Invoice creation failed: ' . $wpdb->last_error);
					}
				}
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if ($success_count === 0 && $error_count > 0) {
				throw new Exception('Failed to create any invoices. Check error logs for details.');
			}

			$message = sprintf(
				esc_html__('Invoice creation completed. %d successful, %d failed.', 'school-management'),
				$success_count,
				$error_count
			);

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function debug_invoice_creation() {
		$current_user = WLSM_M_Role::can('manage_invoices');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['school']['session_id'];

		global $wpdb;

		// Check if auto invoice generation is enabled
		$settings_general = WLSM_M_Setting::get_settings_general($school_id);
		$invoice_auto_enabled = $settings_general['invoice_auto'];

		// Get fee structures
		$invoices = WLSM_M_Staff_General::fetch_invoices($school_id, $session_id, 'monthly');

		$debug_info = array(
			'school_id' => $school_id,
			'session_id' => $session_id,
			'auto_invoice_enabled' => $invoice_auto_enabled,
			'fee_structures_found' => count($invoices),
			'fee_structures' => array(),
			'database_connection' => $wpdb->last_error ? false : true,
			'last_error' => $wpdb->last_error
		);

		foreach ($invoices as $invoice) {
			$student_session_payable = self::get_student_session_payable_amount($invoice->student_record_id, $school_id, $session_id);
			$total_invoiced = self::get_student_total_invoiced_amount($invoice->student_record_id, $school_id, $session_id);
			$remaining_amount = $student_session_payable - $total_invoiced;

			$debug_info['fee_structures'][] = array(
				'student_record_id' => $invoice->student_record_id,
				'label' => $invoice->label,
				'amount' => $invoice->amount,
				'student_session_payable' => $student_session_payable,
				'total_invoiced' => $total_invoiced,
				'remaining_amount' => $remaining_amount,
				'will_create_invoice' => $remaining_amount > 0
			);
		}

		wp_send_json_success($debug_info);
	}

	public static function fetch_invoice_payments() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_payments = WLSM_M_Role::check_permission(array('delete_payments'), $current_school['permissions']);

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		global $wpdb;

		$invoice_id = isset($_POST['invoice']) ? absint($_POST['invoice']) : 0;

		if (!wp_verify_nonce($_POST['invoice-payments-' . $invoice_id], 'invoice-payments-' . $invoice_id)) {
			die();
		}

		$query = WLSM_M_Staff_Accountant::fetch_invoice_payments_query($school_id, $session_id, $invoice_id);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_payments_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(p.receipt_number LIKE "%' . $search_value . '%") OR ' .
					'(p.amount LIKE "%' . $search_value . '%") OR ' .
					'(p.transaction_id LIKE "%' . $search_value . '%") OR ' .
					'(p.note LIKE "%' . $search_value . '%")';

				$payment_method = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $search_value));
				if (isset($payment_method)) {
					$condition .= ' OR (p.payment_method LIKE "%' . $payment_method . '%")';
				}

				$created_at = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($created_at) {
					$format_created_at = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m-Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m/Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y-m', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y/m', $search_value);
							$format_created_at = 'Y-m';
						}
					}

					if (!$created_at) {
						$created_at        = DateTime::createFromFormat('Y', $search_value);
						$format_created_at = 'Y';
					}
				}

				if ($created_at && isset($format_created_at)) {
					$created_at = $created_at->format($format_created_at);
					$created_at = ' OR (p.created_at LIKE "%' . $created_at . '%")';

					$condition .= $created_at;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('p.receipt_number', 'p.amount', 'p.payment_method', 'p.transaction_id', 'p.created_at', 'p.note');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY p.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_invoice_payments_query_count($school_id, $session_id, $invoice_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();
		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				if ($row->note) {
					$view_note = '<a class="text-primary wlsm-view-payment-note" data-nonce="' . esc_attr(wp_create_nonce('view-payment-note-' . $row->ID)) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Payment Note', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><span class="dashicons dashicons-search"></span></a>';
				} else {
					$view_note = '-';
				}

				// Table columns.
				$columns = array(
					esc_html(WLSM_M_Invoice::get_receipt_number_text($row->receipt_number)),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html(WLSM_M_Invoice::get_payment_method_text($row->payment_method)),
					esc_html(WLSM_M_Invoice::get_transaction_id_text($row->transaction_id)),
					esc_html(WLSM_Config::get_date_text($row->created_at)),
					$view_note,
				);

				$columns[] = '<a class="text-success wlsm-print-invoice-payment" data-nonce="' . esc_attr(wp_create_nonce('print-invoice-payment-' . $row->ID)) . '" data-invoice-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Print Payment Receipt', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><i class="fas fa-print"></i></a>';

				$columns[] = '<a class="text-primary wlsm-send-payment-receipt" data-nonce="' . esc_attr(wp_create_nonce('send-payment-receipt-' . $row->ID)) . '" data-payment-id="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Send Payment Receipt', 'school-management') . '"><i class="fas fa-envelope"></i></a>';

				if ($can_delete_payments) {
					$columns[] = '<a class="text-danger wlsm-delete-invoice-payment" data-nonce="' . esc_attr(wp_create_nonce('delete-payment-' . $row->ID)) . '" data-invoice="' . esc_attr($invoice_id) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the payment from invoice.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>';
				}

				$data[] = $columns;
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
		);

		echo json_encode($output);
		die;
	}

	public static function collect_invoice_payment() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

		if (!wp_verify_nonce($_POST['collect-invoice-payment-' . $invoice_id], 'collect-invoice-payment-' . $invoice_id)) {
			die();
		}

		try {
			ob_start();
			global $wpdb;

			// Checks if invoice exists.
			$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);

			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}

			$invoice_id = $invoice->ID;

			$partial_payment = $invoice->partial_payment;

			$payment_amount = isset($_POST['payment_amount']) ? WLSM_Config::sanitize_money($_POST['payment_amount']) : 0;
			$payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
			$transaction_id = isset($_POST['transaction_id']) ? sanitize_text_field($_POST['transaction_id']) : '';
			
			// Auto-generate transaction ID if not provided
			if ( empty( $transaction_id ) ) {
				$transaction_id = WLSM_M_Invoice::get_transaction_id( $school_id );
			}
			
			$payment_note   = isset($_POST['payment_note']) ? sanitize_text_field($_POST['payment_note']) : '';
			$payment_date   = isset($_POST['payment_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['payment_date'])) : NULL;
			$bank_name 		= isset($_POST['bank_name']) ? sanitize_text_field($_POST['bank_name']) : '';
			$cheque_number 	= isset($_POST['cheque_number']) ? sanitize_text_field($_POST['cheque_number']) : '';
			$cheque_date   	= isset($_POST['cheque_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['cheque_date'])) : NULL;
			$authorized_by 	= isset($_POST['authorized_by']) ? sanitize_text_field($_POST['authorized_by']) : '';

			// Start validation.
			$errors = array();

			if (strlen($payment_method) > 50) {
				$errors['payment_method'] = esc_html__('Maximum length cannot exceed 50 characters.', 'school-management');
			}

			if (empty($payment_date)) {
				$errors['payment_date'] = esc_html__('Please specify payment date.', 'school-management');
			} else {
				$payment_date = $payment_date->format('Y-m-d');
			}

			if ( !empty($cheque_date)) {
				$cheque_date = $cheque_date->format('Y-m-d');
			}else{
				$cheque_date = NULL;
			}

			$due = $invoice->payable - $invoice->paid;

			$errors = self::validate_invoice_payment($errors, $partial_payment, $due, $payment_amount, $payment_method);
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				$message = esc_html__('Payment added successfully.', 'school-management');
				$reset   = true;

				$receipt_number = WLSM_M_Invoice::get_receipt_number($school_id);

				// Payment data.
				$payment_data = array(
					'receipt_number'    => $receipt_number,
					'amount'            => $payment_amount,
					'transaction_id'    => $transaction_id,
					'payment_method'    => $payment_method,
					'note'              => $payment_note,
					'invoice_label'     => $invoice->invoice_title,
					'invoice_payable'   => $invoice->payable,
					'student_record_id' => $invoice->student_id,
					'invoice_id'        => $invoice_id,
					'school_id'         => $school_id,
					'created_at'        => $payment_date,
					'bank_name'        	=> $bank_name,
					'cheque_number'     => $cheque_number,
					'cheque_date'       => $cheque_date,
					'authorized_by'     => $authorized_by,
				);

				$payment_data['added_by'] = get_current_user_id();

				$success = $wpdb->insert(WLSM_PAYMENTS, $payment_data);

				$new_payment_id = $wpdb->insert_id;

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$invoice_status = WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);

				if (WLSM_M_Invoice::get_paid_key() === $invoice_status && ($invoice_status !== $invoice->status)) {
					$reload = true;
				} else {
					$reload = false;
				}

				$wpdb->query('COMMIT;');


				if (isset($new_payment_id)) {
					// Notify for offline fee submission.
					$data = array(
						'school_id'  => $school_id,
						'session_id' => $session_id,
						'payment_id' => $new_payment_id,
					);

					// Send emails immediately
					WLSM_Schedule::notify_for_offline_fee_submission($data['school_id'], $data['session_id'], $data['payment_id']);
					WLSM_Schedule::notify_for_offline_fee_submission_to_parent($data['school_id'], $data['session_id'], $data['payment_id']);
					
					// Send payment receipt email immediately when payment is collected
					WLSM_Notify::notify_for_payment_receipt($data);
				}

				wp_send_json_success(array('message' => $message, 'reset' => $reset, 'reload' => $reload));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_invoice_payment() {
		$current_user = WLSM_M_Role::can('delete_payments');

		if (!$current_user) {
			die();
		}
		WLSM_Helper::check_demo();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-payment-' . $payment_id], 'delete-payment-' . $payment_id)) {
				die();
			}

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			// Checks if invoice exists.
			$invoice = WLSM_M_Staff_Accountant::get_invoice($school_id, $session_id, $invoice_id);

			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}

			$invoice_id = $invoice->ID;

			// Checks if payment exists.
			$payment = WLSM_M_Staff_Accountant::get_invoice_payment($invoice_id, $payment_id);

			if (!$payment) {
				throw new Exception(esc_html__('Payment not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_PAYMENTS, array('ID' => $payment_id));
			$message = esc_html__('Payment deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$invoice_status = WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);

			if (WLSM_M_Invoice::get_paid_key() === $invoice->status && ($invoice_status !== $invoice->status)) {
				$reload = true;
			} else {
				$reload = false;
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message, 'reload' => $reload));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function send_payment_receipt() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['send-payment-receipt-' . $payment_id], 'send-payment-receipt-' . $payment_id)) {
				die();
			}

			// Get payment details
			$payment = $wpdb->get_row(
				$wpdb->prepare('SELECT p.ID, p.invoice_id, p.student_record_id FROM ' . WLSM_PAYMENTS . ' as p WHERE p.ID = %d AND p.school_id = %d', $payment_id, $school_id)
			);

			if (!$payment) {
				throw new Exception(esc_html__('Payment not found.', 'school-management'));
			}

			// Send payment receipt email
			$data = array(
				'school_id'  => $school_id,
				'session_id' => $session_id,
				'payment_id' => $payment_id,
			);

			$sent = WLSM_Notify::notify_for_payment_receipt($data);

			$buffer = ob_get_clean();

			if ($sent) {
				wp_send_json_success(array('message' => esc_html__('Payment receipt email sent successfully.', 'school-management')));
			} else {
				wp_send_json_error( WLSM_Notify::get_last_payment_receipt_error() ? WLSM_Notify::get_last_payment_receipt_error() : esc_html__( 'Failed to send payment receipt email.', 'school-management' ) );
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function validate_invoice_payment($errors, $partial_payment, $due, $payment_amount, $payment_method) {

		if (strlen($payment_method) > 50) {
			$errors['payment_method'] = esc_html__('Maximum length cannot exceed 50 characters.', 'school-management');
		}

		if (!in_array($payment_method, array_keys(WLSM_M_Invoice::collect_payment_methods()))) {
			$errors['payment_method'] = esc_html__('Please select a valid payment method.', 'school-management');
		}

		return $errors;
	}

	public static function fetch_pending_payments() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_payments = WLSM_M_Role::check_permission(array('delete_payments'), $current_school['permissions']);

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_invoices_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_pending_payments_query($school_id, $session_id);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_payments_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(p.receipt_number LIKE "%' . $search_value . '%") OR ' .
					'(p.amount LIKE "%' . $search_value . '%") OR ' .
					'(p.transaction_id LIKE "%' . $search_value . '%") OR ' .
					'(p.note LIKE "%' . $search_value . '%") OR ' .
					'(sr.name LIKE "%' . $search_value . '%") OR ' .
					'(sr.admission_number LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_name LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_phone LIKE "%' . $search_value . '%") OR ' .
					'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
					'(i.label LIKE "%' . $search_value . '%") OR ' .
					'(c.label LIKE "%' . $search_value . '%") OR ' .
					'(se.label LIKE "%' . $search_value . '%")';

				$payment_method = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $search_value));
				if (isset($payment_method)) {
					$condition .= ' OR (p.payment_method LIKE "%' . $payment_method . '%")';
				}

				$created_at = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($created_at) {
					$format_created_at = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m-Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m/Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y-m', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y/m', $search_value);
							$format_created_at = 'Y-m';
						}
					}

					if (!$created_at) {
						$created_at        = DateTime::createFromFormat('Y', $search_value);
						$format_created_at = 'Y';
					}
				}

				if ($created_at && isset($format_created_at)) {
					$created_at = $created_at->format($format_created_at);
					$created_at = ' OR (p.created_at LIKE "%' . $created_at . '%")';

					$condition .= $created_at;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('p.receipt_number', 'p.amount', 'p.payment_method', 'p.transaction_id', 'p.created_at', 'p.note', 'i.label', 'sr.name', 'sr.admission_number', 'c.label', 'se.label', 'sr.enrollment_number', 'sr.phone', 'sr.father_name', 'sr.father_phone');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY p.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_pending_payments_query_count($school_id, $session_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();
		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				if ($row->invoice_id) {
					$invoice_title = '<a target="_blank" href="' . esc_url($page_url . '&action=save&id=' . $row->invoice_id) . '">' . esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_title)) . '</a>';
				} else {
					$invoice_title = '<span class="text-danger">' . esc_html__('Deleted', 'school-management') . '<br><span class="text-secondary">' . esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_label)) . '<br><small>' . esc_html(WLSM_Config::get_money_text($row->invoice_payable, $school_id))  . ' ' . esc_html__('Payable', 'school-management') . '</small></span></span>';
				}

				if (!empty($row->attachment)) {
					$attachment_url = '<a target="_blank" href="' . esc_url(wp_get_attachment_url($row->attachment)) . '"><i class="fas fa-search"></i></a>';
				} else {
					$attachment_url = '-';
				}

				$approve_button = '<a class="btn btn-sm btn-outline-success wlsm-font-bold wlsm-font-small wlsm-approve-pending-payment" data-nonce="' . esc_attr(wp_create_nonce('approve-pending-payment-' . $row->ID)) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Approve Payment', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '" data-message-content="' . esc_attr__('Are you sure to mark this payment as approved?', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Approve Payment', 'school-management') . '">' . esc_html__('Approve', 'school-management') . '</a>';

				// Table columns.
				$columns = array(
					esc_html(WLSM_M_Invoice::get_receipt_number_text($row->receipt_number)),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html(WLSM_M_Invoice::get_payment_method_text($row->payment_method)),
					esc_html(WLSM_M_Invoice::get_transaction_id_text($row->transaction_id)),
					$attachment_url,
					esc_html(WLSM_Config::get_date_text($row->created_at)),
					$invoice_title,
					$approve_button,
					esc_html(WLSM_M_Staff_Class::get_name_text($row->student_name)),
					esc_html(WLSM_M_Staff_Class::get_admission_no_text($row->admission_number)),
					esc_html(WLSM_M_Class::get_label_text($row->class_label)),
					esc_html(WLSM_M_Staff_Class::get_section_label_text($row->section_label)),
					esc_html($row->enrollment_number),
					esc_html(WLSM_M_Staff_Class::get_phone_text($row->phone)),
					esc_html(WLSM_M_Staff_Class::get_name_text($row->father_name)),
					esc_html(WLSM_M_Staff_Class::get_phone_text($row->father_phone))
				);

				if ($can_delete_payments) {
					$columns[] = '<a class="text-danger wlsm-delete-pending-payment" data-nonce="' . esc_attr(wp_create_nonce('delete-payment-' . $row->ID)) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the payment.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>';
				}

				$data[] = $columns;
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
		);

		echo json_encode($output);
		die;
	}

	public static function delete_pending_payment() {
		$current_user = WLSM_M_Role::can('delete_payments');

		if (!$current_user) {
			die();
		}
		WLSM_Helper::check_demo();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-payment-' . $payment_id], 'delete-payment-' . $payment_id)) {
				die();
			}

			// Checks if payment exists.
			$payment = WLSM_M_Staff_Accountant::get_pending_payment($school_id, $session_id, $payment_id);

			if (!$payment) {
				throw new Exception(esc_html__('Pending payment not found.', 'school-management'));
			}

			$invoice_id = $payment->invoice_id;
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_PENDING_PAYMENTS, array('ID' => $payment_id));
			$message = esc_html__('Pending payment deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function approve_pending_payment() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$pending_payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['approve-pending-payment-' . $pending_payment_id], 'approve-pending-payment-' . $pending_payment_id)) {
				die();
			}

			// Checks if pending payment exists.
			$pending_payment = WLSM_M_Staff_Accountant::fetch_pending_payment($school_id, $session_id, $pending_payment_id);

			if (!$pending_payment) {
				throw new Exception(esc_html__('Pending payment not found.', 'school-management'));
			}

			$payment_amount = $pending_payment->amount;
			$invoice_id     = $pending_payment->invoice_id;

			if ($invoice_id) {
				// Checks if invoice exists.
				$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);

				if ($invoice) {
					$due = $invoice->payable - $invoice->paid;
					if ($payment_amount > $due) {
						throw new Exception(
							sprintf(
								/* translators: %s: payable amount */
								__('Amount cannot exceed invoice payable amount: %s', 'school-management'),
								WLSM_Config::get_money_text($due, $school_id)
							)
						);
					}
				}
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$now = current_time('Y-m-d H:i:s');

			$receipt_number    = $pending_payment->receipt_number;
			$transaction_id    = $pending_payment->transaction_id;
			$payment_method    = $pending_payment->payment_method;
			$attachment        = $pending_payment->attachment;
			$created_at        = $pending_payment->created_at;
			$payment_note      = $pending_payment->note;
			$invoice_label     = $pending_payment->invoice_label;
			$invoice_payable   = $pending_payment->invoice_payable;
			$student_record_id = $pending_payment->student_record_id;

			// Payment data.
			$payment_data = array(
				'receipt_number'    => $receipt_number,
				'amount'            => $payment_amount,
				'transaction_id'    => $transaction_id,
				'attachment'        => $attachment,
				'payment_method'    => $payment_method,
				'note'              => $payment_note,
				'invoice_label'     => $invoice_label,
				'invoice_payable'   => $invoice_payable,
				'student_record_id' => $student_record_id,
				'invoice_id'        => $invoice_id,
				'school_id'         => $school_id,
				'created_at'        => $created_at,
			);

			$payment_data['added_by'] = get_current_user_id();

			$payment_data['updated_at'] = current_time('Y-m-d H:i:s');

			$success = $wpdb->insert(WLSM_PAYMENTS, $payment_data);

			$new_payment_id = $wpdb->insert_id;

			$buffer = ob_get_clean();
			if (!empty($buffer)) {
				throw new Exception($buffer);
			}

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$invoice_status = WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);

			$success = $wpdb->delete(WLSM_PENDING_PAYMENTS, array('ID' => $pending_payment_id));

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			if (isset($new_payment_id)) {
				// Notify for offline fee submission.
				$data = array(
					'school_id'  => $school_id,
					'session_id' => $session_id,
					'payment_id' => $new_payment_id,
				);

				wp_schedule_single_event(time() + 30, 'wlsm_notify_for_offline_fee_submission', $data);
				wp_schedule_single_event(time() + 30, 'wlsm_notify_for_offline_fee_submission_to_parent', $data);
				WLSM_Notify::notify_for_payment_receipt($data);
			}

			$message = esc_html__('Payment has been approved.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function fetch_payments() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_payments = WLSM_M_Role::check_permission(array('delete_payments'), $current_school['permissions']);

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		$output = array(
			'draw'            => 1,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		$start_date = isset($_POST['start_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['start_date'])) : NULL;
		$end_date = isset($_POST['end_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['end_date'])) : NULL;

		if ($start_date) {
			$start_date = $start_date->format('Y-m-d');
		}
		if ($end_date) {
			$end_date = $end_date->format('Y-m-d');
		}
		global $wpdb;
		if ($start_date && $end_date) {
			$total = $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(we.amount), 0) as sum FROM ' . WLSM_PAYMENTS . ' as we WHERE we.school_id ='.$school_id.' AND we.created_at BETWEEN ' . "'$start_date'" . ' AND ' . "'$end_date'"));
		}

		$page_url = WLSM_M_Staff_Accountant::get_invoices_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_payments_query($school_id, $session_id, $start_date, $end_date);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_payments_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(p.receipt_number LIKE "%' . $search_value . '%") OR ' .
					'(p.amount LIKE "%' . $search_value . '%") OR ' .
					'(p.transaction_id LIKE "%' . $search_value . '%") OR ' .
					'(p.note LIKE "%' . $search_value . '%") OR ' .
					'(sr.name LIKE "%' . $search_value . '%") OR ' .
					'(sr.admission_number LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_name LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_phone LIKE "%' . $search_value . '%") OR ' .
					'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
					'(i.label LIKE "%' . $search_value . '%") OR ' .
					'(c.label LIKE "%' . $search_value . '%") OR ' .
					'(se.label LIKE "%' . $search_value . '%")';

				$payment_method = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $search_value));
				if (isset($payment_method)) {
					$condition .= ' OR (p.payment_method LIKE "%' . $payment_method . '%")';
				}

				$created_at = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($created_at) {
					$format_created_at = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m-Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('m/Y', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y-m', $search_value);
							$format_created_at = 'Y-m';
						}
					} else if ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$created_at) {
							$created_at        = DateTime::createFromFormat('Y/m', $search_value);
							$format_created_at = 'Y-m';
						}
					}

					if (!$created_at) {
						$created_at        = DateTime::createFromFormat('Y', $search_value);
						$format_created_at = 'Y';
					}
				}

				if ($created_at && isset($format_created_at)) {
					$created_at = $created_at->format($format_created_at);
					$created_at = ' OR (p.created_at LIKE "%' . $created_at . '%")';

					$condition .= $created_at;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('p.receipt_number', 'p.amount', 'p.payment_method', 'p.transaction_id', 'p.created_at', 'p.note', 'i.label', 'sr.name', 'sr.admission_number', 'c.label', 'se.label', 'sr.enrollment_number', 'sr.phone', 'sr.father_name', 'sr.father_phone');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY p.ID';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_payments_query_count($school_id, $session_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		if (!empty($start_date)) {
			$filter_rows_limit = $wpdb->get_results($query_filter);
		} else {
			$filter_rows_limit = $wpdb->get_results($query_filter . $limit);
		}

		$data = array();
		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				if ($row->invoice_id) {
					$invoice_title = '<a target="_blank" href="' . esc_url($page_url . '&action=save&id=' . $row->invoice_id) . '">' . esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_title)) . '</a>';
				} else {
					$invoice_title = '<span class="text-danger">' . esc_html__('Deleted', 'school-management') . '<br><span class="text-secondary">' . esc_html(WLSM_M_Staff_Accountant::get_invoice_title_text($row->invoice_label)) . '<br><small>' . esc_html(WLSM_Config::get_money_text($row->invoice_payable, $school_id))  . ' ' . esc_html__('Payable', 'school-management') . '</small></span></span>';
				}

				if ($row->note) {
					$view_note = '<a class="text-primary wlsm-view-payment-note" data-nonce="' . esc_attr(wp_create_nonce('view-payment-note-' . $row->ID)) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Payment Note', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><span class="dashicons dashicons-search"></span></a>';
				} else {
					$view_note = '-';
				}

				// Table columns.
				$columns = array(
					esc_html(WLSM_M_Invoice::get_receipt_number_text($row->receipt_number)),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html(WLSM_M_Invoice::get_payment_method_text($row->payment_method)),
					esc_html(WLSM_M_Invoice::get_transaction_id_text($row->transaction_id)),
					esc_html(WLSM_Config::get_date_text($row->created_at)),
					$view_note,
					$invoice_title,
					esc_html(WLSM_M_Staff_Class::get_name_text($row->student_name)),
					esc_html(WLSM_M_Staff_Class::get_admission_no_text($row->admission_number)),
					esc_html(WLSM_M_Class::get_label_text($row->class_label)),
					esc_html(WLSM_M_Staff_Class::get_section_label_text($row->section_label)),
					esc_html($row->enrollment_number),
					esc_html(WLSM_M_Staff_Class::get_phone_text($row->phone)),
					esc_html(WLSM_M_Staff_Class::get_name_text($row->father_name)),
					esc_html(WLSM_M_Staff_Class::get_phone_text($row->father_phone)),
					'<a class="text-success wlsm-print-invoice-payment" data-nonce="' . esc_attr(wp_create_nonce('print-invoice-payment-' . $row->ID)) . '" data-invoice-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Print Payment Receipt', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><i class="fas fa-print"></i></a>'
				);

				if ($can_delete_payments) {
					$columns[] = '<a class="text-danger wlsm-delete-payment" data-nonce="' . esc_attr(wp_create_nonce('delete-payment-' . $row->ID)) . '" data-payment="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the payment.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>';
				}

				$data[] = $columns;
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
			'export'          => array(
				'nonce'  => wp_create_nonce('export-staff-payments-table'),
				'action' => 'wlsm-export-staff-payments-table',
				'filter' => json_encode(
					array(
						'start_date' => $start_date,
						'end_date'   => $end_date,
					)
				)
					),
			'total' => $total
		);

		echo json_encode($output);
		die;
	}

	public static function delete_payment() {
		$current_user = WLSM_M_Role::can('delete_payments');

		if (!$current_user) {
			die();
		}

		WLSM_Helper::check_demo();

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-payment-' . $payment_id], 'delete-payment-' . $payment_id)) {
				die();
			}

			// Checks if payment exists.
			$payment = WLSM_M_Staff_Accountant::get_payment($school_id, $session_id, $payment_id);

			if (!$payment) {
				throw new Exception(esc_html__('Payment not found.', 'school-management'));
			}

			$invoice_id = $payment->invoice_id;
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_PAYMENTS, array('ID' => $payment_id));
			$message = esc_html__('Payment deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			if ($invoice_id) {
				$invoice_status = WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function view_payment_note() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['view-payment-note-' . $payment_id], 'view-payment-note-' . $payment_id)) {
				die();
			}

			// Checks if payment exists.
			$payment = WLSM_M_Staff_Accountant::get_payment_note($school_id, $session_id, $payment_id);

			if (!$payment) {
				throw new Exception(esc_html__('Payment not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		wp_send_json_success(esc_html(WLSM_Config::get_note_text($payment->note)));
	}

	public static function print_payment() {
		$current_user = WLSM_M_Role::can('view_invoices');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$payment_id = isset($_POST['payment_id']) ? absint($_POST['payment_id']) : 0;

			if (!wp_verify_nonce($_POST['print-invoice-payment-' . $payment_id], 'print-invoice-payment-' . $payment_id)) {
				die();
			}

			// Checks if payment exists.
			$payment = WLSM_M_Staff_Accountant::fetch_payment($school_id, $session_id, $payment_id);

			if (!$payment) {
				throw new Exception(esc_html__('Payment not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/payment.php';
		$html = ob_get_clean();

		wp_send_json_success(array('html' => $html));
	}

	public static function fetch_expense_categories() {
		$current_user = WLSM_M_Role::can('view_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_expenses_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_expense_category_query($school_id);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_expense_category_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(ec.label LIKE "%' . $search_value . '%")';

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('ec.label');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY ec.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_expense_category_query_count($school_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				// Table columns.
				$data[] = array(
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->label)),
					'<a class="text-primary" href="' . esc_url($page_url . "&action=category&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;
					<a class="text-danger wlsm-delete-expense-category" data-nonce="' . esc_attr(wp_create_nonce('delete-expense-category-' . $row->ID)) . '" data-expense-category="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the expense category.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>'
				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
		);

		echo json_encode($output);
		die();
	}

	public static function save_expense_category() {
		$current_user = WLSM_M_Role::can('add_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$expense_category_id = isset($_POST['expense_category_id']) ? absint($_POST['expense_category_id']) : 0;

			if ($expense_category_id) {
				if (!wp_verify_nonce($_POST['edit-expense-category-' . $expense_category_id], 'edit-expense-category-' . $expense_category_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-expense-category'], 'add-expense-category')) {
					die();
				}
			}

			// Checks if expense category exists.
			if ($expense_category_id) {
				$expense_category = WLSM_M_Staff_Accountant::get_expense_category($school_id, $expense_category_id);

				if (!$expense_category) {
					throw new Exception(esc_html__('Expense category not found.', 'school-management'));
				}
			}

			$label = isset($_POST['label']) ? sanitize_text_field($_POST['label']) : '';

			// Start validation.
			$errors = array();

			if (empty($label)) {
				$errors['label'] = esc_html__('Please specify expense category.', 'school-management');
			}
			if (strlen($label) > 100) {
				$errors['label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			// Checks if expense category already exists with this label.
			if ($expense_category_id) {
				$expense_category_exist = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) as count FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec WHERE ec.label = %s AND ec.school_id = %d AND ec.ID != %d', $label, $school_id, $expense_category_id));
			} else {
				$expense_category_exist = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) as count FROM ' . WLSM_EXPENSE_CATEGORIES . ' as ec WHERE ec.label = %s AND ec.school_id = %d', $label, $school_id));
			}

			if ($expense_category_exist) {
				$errors['label'] = esc_html__('Expense category already exists with this label.', 'school-management');
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($expense_category_id) {
					$message = esc_html__('Expense category updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Expense category added successfully.', 'school-management');
					$reset   = true;
				}

				// Expense category data.
				$data = array(
					'label' => $label,
				);

				if ($expense_category_id) {
					$data['updated_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->update(WLSM_EXPENSE_CATEGORIES, $data, array('ID' => $expense_category_id, 'school_id' => $school_id));
				} else {
					$data['created_at'] = current_time('Y-m-d H:i:s');

					$data['school_id'] = $school_id;

					$success = $wpdb->insert(WLSM_EXPENSE_CATEGORIES, $data);
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_expense_category() {
		$current_user = WLSM_M_Role::can('delete_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$expense_category_id = isset($_POST['expense_category_id']) ? absint($_POST['expense_category_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-expense-category-' . $expense_category_id], 'delete-expense-category-' . $expense_category_id)) {
				die();
			}

			// Checks if expense category exists.
			$expense_category = WLSM_M_Staff_Accountant::get_expense_category($school_id, $expense_category_id);

			if (!$expense_category) {
				throw new Exception(esc_html__('Expense category not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_EXPENSE_CATEGORIES, array('ID' => $expense_category_id));
			$message = esc_html__('Expense category deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function print_expense() {
		$current_user = WLSM_M_Role::can('view_expenses');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$expense_id = isset($_POST['expense_id']) ? absint($_POST['expense_id']) : 0;

			if (!wp_verify_nonce($_POST['print-expense-' . $expense_id], 'print-expense-' . $expense_id)) {
				die();
			}

			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_signature = $settings_general['school_signature'];

			// Checks if expense exists.
			$expense = WLSM_M_Staff_Accountant::fetch_expense($school_id, $expense_id);
			$receiver_signature = $expense->receiver_signature;

			if (!$expense) {
				throw new Exception(esc_html__('Expense not found.', 'school-management'));
			}

		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/expense.php';

		$html = ob_get_clean();

		wp_send_json_success(array('html' => $html));
	}

	public static function fetch_income_categories() {
		$current_user = WLSM_M_Role::can('view_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_income_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_income_category_query($school_id);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_income_category_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(ic.label LIKE "%' . $search_value . '%")';

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('ic.label');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY ic.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_income_category_query_count($school_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				// Table columns.
				$data[] = array(
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->label)),
					'<a class="text-primary" href="' . esc_url($page_url . "&action=category&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;
					<a class="text-danger wlsm-delete-income-category" data-nonce="' . esc_attr(wp_create_nonce('delete-income-category-' . $row->ID)) . '" data-income-category="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the income category.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>'
				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
		);

		echo json_encode($output);
		die();
	}

	public static function save_income_category() {
		$current_user = WLSM_M_Role::can('add_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$income_category_id = isset($_POST['income_category_id']) ? absint($_POST['income_category_id']) : 0;

			if ($income_category_id) {
				if (!wp_verify_nonce($_POST['edit-income-category-' . $income_category_id], 'edit-income-category-' . $income_category_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-income-category'], 'add-income-category')) {
					die();
				}
			}

			// Checks if income category exists.
			if ($income_category_id) {
				$income_category = WLSM_M_Staff_Accountant::get_income_category($school_id, $income_category_id);

				if (!$income_category) {
					throw new Exception(esc_html__('Donation category not found.', 'school-management'));
				}
			}

			$label = isset($_POST['label']) ? sanitize_text_field($_POST['label']) : '';

			// Start validation.
			$errors = array();

			if (empty($label)) {
				$errors['label'] = esc_html__('Please specify income category.', 'school-management');
			}
			if (strlen($label) > 100) {
				$errors['label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			// Checks if income category already exists with this label.
			if ($income_category_id) {
				$income_category_exist = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) as count FROM ' . WLSM_INCOME_CATEGORIES . ' as ic WHERE ic.label = %s AND ic.school_id = %d AND ic.ID != %d', $label, $school_id, $income_category_id));
			} else {
				$income_category_exist = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) as count FROM ' . WLSM_INCOME_CATEGORIES . ' as ic WHERE ic.label = %s AND ic.school_id = %d', $label, $school_id));
			}

			if ($income_category_exist) {
				$errors['label'] = esc_html__('Donation category already exists with this label.', 'school-management');
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($income_category_id) {
					$message = esc_html__('Donation category updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Donation category added successfully.', 'school-management');
					$reset   = true;
				}

				// Donation category data.
				$data = array(
					'label' => $label,
				);

				if ($income_category_id) {
					$data['updated_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->update(WLSM_INCOME_CATEGORIES, $data, array('ID' => $income_category_id, 'school_id' => $school_id));
				} else {
					$data['created_at'] = current_time('Y-m-d H:i:s');

					$data['school_id'] = $school_id;

					$success = $wpdb->insert(WLSM_INCOME_CATEGORIES, $data);
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_income_category() {
		$current_user = WLSM_M_Role::can('delete_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$income_category_id = isset($_POST['income_category_id']) ? absint($_POST['income_category_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-income-category-' . $income_category_id], 'delete-income-category-' . $income_category_id)) {
				die();
			}

			// Checks if income category exists.
			$income_category = WLSM_M_Staff_Accountant::get_income_category($school_id, $income_category_id);

			if (!$income_category) {
				throw new Exception(esc_html__('Donation category not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_INCOME_CATEGORIES, array('ID' => $income_category_id));
			$message = esc_html__('Donation category deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function fetch_expenses() {
		// Clear any output buffers to prevent JSON corruption
		while (ob_get_level()) {
			ob_end_clean();
		}
		
		$current_user = WLSM_M_Role::can('view_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		$session_start_date = !empty($current_user['session']['start_date']) ? date('Y-m-d', strtotime($current_user['session']['start_date'])) : null;
		$session_end_date   = !empty($current_user['session']['end_date']) ? date('Y-m-d', strtotime($current_user['session']['end_date'])) : null;

		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		// Initialize draw parameter from POST (DataTables requirement)
		$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
		
		$output = array(
			'draw'            => $draw,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		// Only apply date filter when the user explicitly selects dates.
		$start_date = null;
		$end_date   = null;
		if (!empty($_POST['start_date'])) {
			$parsed_start = DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['start_date']));
			if ($parsed_start) {
				$start_date = $parsed_start->format('Y-m-d');
			}
		}
		if (!empty($_POST['end_date'])) {
			$parsed_end = DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['end_date']));
			if ($parsed_end) {
				$end_date = $parsed_end->format('Y-m-d');
			}
		}

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_expenses_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_expense_query($school_id, $session_id, $start_date, $end_date, $session_start_date, $session_end_date);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_expense_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(ep.label LIKE "%' . $search_value . '%") OR ' .
					'(ep.supplier_name LIKE "%' . $search_value . '%") OR ' .
					'(ep.invoice_number LIKE "%' . $search_value . '%") OR ' .
					'(ep.amount LIKE "%' . $search_value . '%") OR ' .
					'(ep.note LIKE "%' . $search_value . '%") OR ' .
					'(ec.label LIKE "%' . $search_value . '%")';

				$expense_date = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($expense_date) {
					$format_expense_date = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$expense_date) {
							$expense_date        = DateTime::createFromFormat('m-Y', $search_value);
							$format_expense_date = 'Y-m';
						}
					} else if ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$expense_date) {
							$expense_date        = DateTime::createFromFormat('m/Y', $search_value);
							$format_expense_date = 'Y-m';
						}
					} else if ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$expense_date) {
							$expense_date        = DateTime::createFromFormat('Y-m', $search_value);
							$format_expense_date = 'Y-m';
						}
					} else if ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$expense_date) {
							$expense_date        = DateTime::createFromFormat('Y/m', $search_value);
							$format_expense_date = 'Y-m';
						}
					}

					if (!$expense_date) {
						$expense_date        = DateTime::createFromFormat('Y', $search_value);
						$format_expense_date = 'Y';
					}
				}

				if ($expense_date && isset($format_expense_date)) {
					$expense_date = $expense_date->format($format_expense_date);
					$expense_date = ' OR (ep.expense_date LIKE "%' . $expense_date . '%")';

					$condition .= $expense_date;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('ep.label', 'ec.label', 'ep.supplier_name', 'ep.amount', 'ep.invoice_number', 'ep.invoice_date', 'ep.note');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY ep.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_expense_query_count($school_id, $session_id, $start_date, $end_date, $session_start_date, $session_end_date);

		// Calculate expense total for the current session (optionally narrowed by date).
		$expense_total = WLSM_Config::get_money_text(
			WLSM_M_Staff_Accountant::get_expenses_total($school_id, $session_id, $start_date, $end_date, $session_start_date, $session_end_date),
			$school_id
		);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				if ($row->note) {
					$view_note = '<a class="text-primary wlsm-view-expense-note" data-nonce="' . esc_attr(wp_create_nonce('view-expense-note-' . $row->ID)) . '" data-expense="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Expense Note', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><span class="dashicons dashicons-search"></span></a>';
				} else {
					$view_note = '-';
				}

				// View button
				$view_button = WLSM_M_Role::can('view_expenses') ?
					'<a class="text-success wlsm-print-expense" data-nonce="' . esc_attr(wp_create_nonce('print-expense-' . $row->ID)) . '" data-expense="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Print Expense', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><i class="fas fa-print"></i></a>&nbsp;&nbsp;':
					'<span class="text-muted"><i class="fas fa-print"></i></span>&nbsp;&nbsp;';

				// Edit button
				$edit_button = WLSM_M_Role::can('edit_expenses') ?
					'<a class="text-primary" href="' . esc_url($page_url . "&action=save&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;' :
					'<span class="text-muted"><span class="dashicons dashicons-edit"></span></span>&nbsp;&nbsp;';

				// Delete button
				$delete_button = WLSM_M_Role::can('delete_expenses') ?
					'<a class="text-danger wlsm-delete-expense" data-nonce="' . esc_attr(wp_create_nonce('delete-expense-' . $row->ID)) . '" data-expense="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the expense.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>' :
					'<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				// Table columns.
				$data[] = array(
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->label)),
					esc_html(WLSM_M_Staff_Accountant::get_category_label_text($row->expense_category)),
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->supplier_name)),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html($row->invoice_number),
					esc_html(WLSM_Config::get_date_text($row->expense_date)),
					$view_note,
					$view_button . $edit_button . $delete_button
				);
			}
		}

		$output = array(
			'draw'            => isset($_POST['draw']) ? intval($_POST['draw']) : $draw,
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
			'export'          => array(
				'nonce'  => wp_create_nonce('export-staff-expenses-table'),
				'action' => 'wlsm-export-staff-expenses-table',
				'filter' => ''
			),
			'total'           => $expense_total,
		);

		// Use wp_send_json to ensure clean JSON output
		wp_send_json($output);
	}

	public static function fetch_student_birthdays() {
		$current_user = WLSM_M_Role::can('view_students');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		$start_date = !empty($_POST['start_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['start_date'])) : null;
		$end_date = !empty($_POST['end_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['end_date'])) : null;
		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		$output = array(
			'draw'            => 1,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		// Initialize date variables properly
		$start_date_formatted = '';
		$end_date_formatted = '';

		if (!empty($_POST['start_date']) && $start_date !== false) {
			$start_date_formatted = $start_date->format('Y-m-d');
		}
		if (!empty($_POST['end_date']) && $end_date !== false) {
			$end_date_formatted = $end_date->format('Y-m-d');
		}

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_expenses_page_url();

		$query = WLSM_M_Staff_General::fetch_students_birthdays_query($school_id, $session_id, $start_date_formatted, $end_date_formatted);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_General::fetch_students_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(sr.name LIKE "%' . $search_value . '%") OR ' .
					'(sr.admission_number LIKE "%' . $search_value . '%") OR ' .
					'(sr.enrollment_number LIKE "%' . $search_value . '%") OR ' .
					'(sr.phone LIKE "%' . $search_value . '%") OR ' .
					'(sr.email LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_name LIKE "%' . $search_value . '%") OR ' .
					'(sr.father_phone LIKE "%' . $search_value . '%") OR ' .
					'(u.user_email LIKE "%' . $search_value . '%") OR ' .
					'(u.user_login LIKE "%' . $search_value . '%") OR ' .
					'(c.label LIKE "%' . $search_value . '%") OR ' .
					'(se.label LIKE "%' . $search_value . '%") OR ' .
					'(sr.roll_number LIKE "%' . $search_value . '%")';

				$search_value_lowercase = strtolower($search_value);
				if (preg_match('/^inac(|t|ti|tiv|tive)$/', $search_value_lowercase)) {
					$is_active = 0;
				} elseif (preg_match('/^acti(|v|ve)$/', $search_value_lowercase)) {
					$is_active = 1;
				}
				if (isset($is_active)) {
					$condition .= ' OR (sr.is_active = ' . $is_active . ')';
				}

				$admission_date = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($admission_date) {
					$format_admission_date = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$admission_date) {
							$admission_date        = DateTime::createFromFormat('m-Y', $search_value);
							$format_admission_date = 'Y-m';
						}
					} elseif ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$admission_date) {
							$admission_date        = DateTime::createFromFormat('m/Y', $search_value);
							$format_admission_date = 'Y-m';
						}
					} elseif ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$admission_date) {
							$admission_date        = DateTime::createFromFormat('Y-m', $search_value);
							$format_admission_date = 'Y-m';
						}
					} elseif ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$admission_date) {
							$admission_date        = DateTime::createFromFormat('Y/m', $search_value);
							$format_admission_date = 'Y-m';
						}
					}

					if (!$admission_date) {
						$admission_date        = DateTime::createFromFormat('Y', $search_value);
						$format_admission_date = 'Y';
					}
				}

				if ($admission_date && isset($format_admission_date)) {
					$admission_date = $admission_date->format($format_admission_date);
					$admission_date = ' OR (sr.admission_date LIKE "%' . $admission_date . '%")';

					$condition .= $admission_date;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('sr.name', 'sr.name', 'sr.admission_number', 'sr.student_type', 'sr.phone', 'sr.email', 'c.label', 'se.label', 'sr.roll_number', 'sr.father_name', 'sr.father_phone', 'u.user_email', 'u.user_login', 'sr.admission_date', 'sr.enrollment_number', 'sr.is_active', 'sr.from_front');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY sr.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		// $rows_query = WLSM_M_Staff_Accountant::fetch_expense_query_count($school_id, $session_id,  $start_date, $end_date);
		$rows_query = WLSM_M_Staff_General::fetch_students_birthdays_count($school_id, $session_id);

		// Calculate expense total only if dates are provided
		$expense_total = 0;
		if (!empty($start_date_formatted) && !empty($end_date_formatted)) {
			$expense_total = $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(we.amount), 0) as sum FROM ' . WLSM_EXPENSES . ' as we WHERE we.school_id = %d AND we.expense_date BETWEEN %s AND %s', $school_id, $start_date_formatted, $end_date_formatted));
		}

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				// Table columns.
				$data[] = array(
					esc_html($row->admission_number),
					esc_html($row->student_name),
					esc_html($row->class_label),
					esc_html($row->section_label),
					esc_html($row->phone),
					esc_html($row->dob),
					esc_html($row->email),

				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
			'export'          => array(
				'nonce'  => wp_create_nonce('export-staff-expenses-table'),
				'action' => 'wlsm-export-staff-expenses-table',
				'filter' => ''
			),
			'total'           => $expense_total,
		);

		echo json_encode($output);
		die();
	}

	public static function save_expense() {
		$current_user = WLSM_M_Role::can('add_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$expense_id = isset($_POST['expense_id']) ? absint($_POST['expense_id']) : 0;

			if ($expense_id) {
				if (!wp_verify_nonce($_POST['edit-expense-' . $expense_id], 'edit-expense-' . $expense_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-expense'], 'add-expense')) {
					die();
				}
			}

			// Checks if expense exists.
			if ($expense_id) {
				$expense = WLSM_M_Staff_Accountant::get_expense($school_id, $expense_id);

				if (!$expense) {
					throw new Exception(esc_html__('Expense not found.', 'school-management'));
				}
			}

			$label          	= isset($_POST['label']) ? sanitize_text_field($_POST['label']) : '';
			$category_id    	= isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
			$supplier_name  	= isset($_POST['supplier_name']) ? sanitize_text_field($_POST['supplier_name']) : '';
			$amount         	= isset($_POST['amount']) ? WLSM_Config::sanitize_money($_POST['amount']) : 0;
			$invoice_number 	= isset($_POST['invoice_number']) ? sanitize_text_field($_POST['invoice_number']) : '';
			$expense_date   	= isset($_POST['expense_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['expense_date'])) : NULL;
			$note           	= isset($_POST['note']) ? sanitize_text_field($_POST['note']) : '';
			$attachment     	= (isset($_FILES['attachment']) && is_array($_FILES['attachment'])) ? $_FILES['attachment'] : NULL;
			$receiver_signature = (isset($_FILES['receiver_signature']) && is_array($_FILES['receiver_signature'])) ? $_FILES['receiver_signature'] : NULL;

			// Start validation.
			$errors = array();

			if (isset($attachment['tmp_name']) && !empty($attachment['tmp_name'])) {
				if (!WLSM_Helper::is_valid_file($attachment, 'attachment')) {
					$errors['attachment'] = esc_html__('File type is not supported.', 'school-management');
				}
			}

			if (isset($receiver_signature['tmp_name']) && !empty($receiver_signature['tmp_name'])) {
				if (!WLSM_Helper::get_attachment_mime($receiver_signature, 'receiver_signature')) {
					$errors['receiver_signature'] = esc_html__('File type is not supported.', 'school-management');
				}
			}

			if (empty($label)) {
				$errors['label'] = esc_html__('Please specify expense title.', 'school-management');
			}
			if (strlen($label) > 100) {
				$errors['label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			if (empty($category_id)) {
				$category_id = NULL;
			} else {
				$category = WLSM_M_Staff_Accountant::get_expense_category($school_id, $category_id);
				if (!$category) {
					$errors['category_id'] = esc_html__('Please select a valid category.', 'school-management');
				}
			}

			if ($amount <= 0) {
				$errors['amount'] = esc_html__('Please specify a valid amount.', 'school-management');
			}

			if (strlen($invoice_number) > 80) {
				$errors['invoice_number'] = esc_html__('Maximum length cannot exceed 80 characters.', 'school-management');
			}

			if (empty($expense_date)) {
				$errors['expense_date'] = esc_html__('Please provide expense date.', 'school-management');
			} else {
				$expense_date = $expense_date->format('Y-m-d');
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($expense_id) {
					$message = esc_html__('Expense updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Expense added successfully.', 'school-management');
					$reset   = true;
				}

				// Expense data.
				$data = array(
					'label'               => $label,
					'expense_category_id' => $category_id,
					'supplier_name'       => $supplier_name,
					'amount'              => $amount,
					'invoice_number'      => $invoice_number,
					'amount'              => $amount,
					'expense_date'        => $expense_date,
					'note'                => $note,
					'session_id'          => $session_id,
				);

				if ($expense_id) {
					$data['updated_at'] = current_time('Y-m-d H:i:s');

					$expense = WLSM_M_Staff_Accountant::fetch_expense( $school_id, $expense_id );

					if (!empty($attachment)) {
						$attachment = media_handle_upload('attachment', 0);
						if (is_wp_error($attachment)) {
							throw new Exception($attachment->get_error_message());
						}
						$data['attachment'] = $attachment;
					} else {
						$data['attachment'] = $expense->attachment;
					}

					if (!empty($receiver_signature)) {
						$receiver_signature = media_handle_upload('receiver_signature', 0);
						if (is_wp_error($receiver_signature)) {
							throw new Exception($receiver_signature->get_error_message());
						}
						$data['receiver_signature'] = $receiver_signature;
					} else {
						$data['receiver_signature'] = $expense->receiver_signature;
					}

					$success = $wpdb->update(WLSM_EXPENSES, $data, array('ID' => $expense_id, 'school_id' => $school_id));
				} else {
					$data['added_by'] = get_current_user_id();

					$data['created_at'] = current_time('Y-m-d H:i:s');

					$data['school_id'] = $school_id;

					if (!empty($attachment)) {
						$attachment = media_handle_upload('attachment', 0);
						if (is_wp_error($attachment)) {
							throw new Exception($attachment->get_error_message());
						}
						$data['attachment'] = $attachment;
					}

					if (!empty($receiver_signature)) {
						$receiver_signature = media_handle_upload('receiver_signature', 0);
						if (is_wp_error($receiver_signature)) {
							throw new Exception($receiver_signature->get_error_message());
						}
						$data['receiver_signature'] = $receiver_signature;
					}

					$success = $wpdb->insert(WLSM_EXPENSES, $data);
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_expense() {
		$current_user = WLSM_M_Role::can('delete_expenses');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$expense_id = isset($_POST['expense_id']) ? absint($_POST['expense_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-expense-' . $expense_id], 'delete-expense-' . $expense_id)) {
				die();
			}

			// Checks if expense exists.
			$expense = WLSM_M_Staff_Accountant::get_expense($school_id, $expense_id);

			if (!$expense) {
				throw new Exception(esc_html__('Expense not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_EXPENSES, array('ID' => $expense_id));
			$message = esc_html__('Expense deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function view_expense_note() {
		$current_user = WLSM_M_Role::can('view_expenses');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$expense_id = isset($_POST['expense_id']) ? absint($_POST['expense_id']) : 0;

			if (!wp_verify_nonce($_POST['view-expense-note-' . $expense_id], 'view-expense-note-' . $expense_id)) {
				die();
			}

			// Checks if expense exists.
			$expense = WLSM_M_Staff_Accountant::get_expense_note($school_id, $expense_id);

			if (!$expense) {
				throw new Exception(esc_html__('Expense not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		wp_send_json_success(esc_html(WLSM_Config::get_note_text($expense->note)));
	}

	public static function fetch_income() {
		$current_user = WLSM_M_Role::can('view_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		$start_date = isset($_POST['start_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['start_date'])) : NULL;
		$end_date = isset($_POST['end_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['end_date'])) : NULL;

		$from_table = isset($_POST['from_table']) ? (bool) ($_POST['from_table']) : 0;

		$output = array(
			'draw'            => 1,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		if ($start_date) {
			$start_date = $start_date->format('Y-m-d');
		}
		if ($end_date) {
			$end_date = $end_date->format('Y-m-d');
		}

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_income_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_income_query($school_id, $start_date, $end_date);

		$query_filter = $query;

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_income_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(im.label LIKE "%' . $search_value . '%") OR ' .
					'(im.invoice_number LIKE "%' . $search_value . '%") OR ' .
					'(im.doner_name LIKE "%' . $search_value . '%") OR ' .
					'(im.amount LIKE "%' . $search_value . '%") OR ' .
					'(im.note LIKE "%' . $search_value . '%") OR ' .
					'(ic.label LIKE "%' . $search_value . '%")';

				$income_date = DateTime::createFromFormat(WLSM_Config::date_format(), $search_value);

				if ($income_date) {
					$format_income_date = 'Y-m-d';
				} else {
					if ('d-m-Y' === WLSM_Config::date_format()) {
						if (!$income_date) {
							$income_date        = DateTime::createFromFormat('m-Y', $search_value);
							$format_income_date = 'Y-m';
						}
					} else if ('d/m/Y' === WLSM_Config::date_format()) {
						if (!$income_date) {
							$income_date        = DateTime::createFromFormat('m/Y', $search_value);
							$format_income_date = 'Y-m';
						}
					} else if ('Y-m-d' === WLSM_Config::date_format()) {
						if (!$income_date) {
							$income_date        = DateTime::createFromFormat('Y-m', $search_value);
							$format_income_date = 'Y-m';
						}
					} else if ('Y/m/d' === WLSM_Config::date_format()) {
						if (!$income_date) {
							$income_date        = DateTime::createFromFormat('Y/m', $search_value);
							$format_income_date = 'Y-m';
						}
					}

					if (!$income_date) {
						$income_date        = DateTime::createFromFormat('Y', $search_value);
						$format_income_date = 'Y';
					}
				}

				if ($income_date && isset($format_income_date)) {
					$income_date = $income_date->format($format_income_date);
					$income_date = ' OR (im.income_date LIKE "%' . $income_date . '%")';

					$condition .= $income_date;
				}

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('im.label', 'im.label', 'im.doner_name', 'im.amount', 'im.invoice_number', 'im.invoice_date', 'im.note');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY im.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_income_query_count($school_id);

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		// if ($date_from && $date_to) {
		// 	$filter_rows_limit = $wpdb->get_results($query_filter);
		// }

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				if ($row->note) {
					$view_note = '<a class="text-primary wlsm-view-income-note" data-nonce="' . esc_attr(wp_create_nonce('view-income-note-' . $row->ID)) . '" data-income="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Donation Note', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><span class="dashicons dashicons-search"></span></a>';
				} else {
					$view_note = '-';
				}

				// View button
				$view_button = WLSM_M_Role::can('view_income') ?
					'<a class="text-success wlsm-print-income" data-nonce="' . esc_attr(wp_create_nonce('print-income-' . $row->ID)) . '" data-income="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Print Income', 'school-management') . '" data-close="' . esc_attr__('Close', 'school-management') . '"><i class="fas fa-print"></i></a>&nbsp;&nbsp;':
					'<span class="text-muted"><i class="fas fa-print"></i></span>&nbsp;&nbsp;';

				// Edit button
				$edit_button = WLSM_M_Role::can('edit_income') ?
					'<a class="text-primary" href="' . esc_url($page_url . "&action=save&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;' :
					'<span class="text-muted"><span class="dashicons dashicons-edit"></span></span>&nbsp;&nbsp;';

				// Delete button
				$delete_button = WLSM_M_Role::can('delete_income') ?
					'<a class="text-danger wlsm-delete-income" data-nonce="' . esc_attr(wp_create_nonce('delete-income-' . $row->ID)) . '" data-income="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the income.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>' :
					'<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				// Table columns.
				$data[] = array(
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->label)),
					esc_html(WLSM_M_Staff_Accountant::get_category_label_text($row->income_category)),
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->doner_name)),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html($row->invoice_number),
					esc_html(WLSM_Config::get_date_text($row->income_date)),
					$view_note,
					$view_button . $edit_button . $delete_button
				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
			'export'          => array(
				'nonce'  => wp_create_nonce('export-staff-income-table'),
				'action' => 'wlsm-export-staff-income-table',
				'filter' => ''
			)
		);

		echo json_encode($output);
		die();
	}

	public static function save_income() {
		$current_user = WLSM_M_Role::can('add_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$income_id = isset($_POST['income_id']) ? absint($_POST['income_id']) : 0;

			if ($income_id) {
				if (!wp_verify_nonce($_POST['edit-income-' . $income_id], 'edit-income-' . $income_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-income'], 'add-income')) {
					die();
				}
			}

			// Checks if income exists.
			if ($income_id) {
				$income = WLSM_M_Staff_Accountant::get_income($school_id, $income_id);

				if (!$income) {
					throw new Exception(esc_html__('Donation not found.', 'school-management'));
				}
			}

			$label          	= isset($_POST['label']) ? sanitize_text_field($_POST['label']) : '';
			$category_id    	= isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
			$doner_name     	= isset($_POST['doner_name']) ? sanitize_text_field($_POST['doner_name']) : '';
			$amount         	= isset($_POST['amount']) ? WLSM_Config::sanitize_money($_POST['amount']) : 0;
			$invoice_number 	= isset($_POST['invoice_number']) ? sanitize_text_field($_POST['invoice_number']) : '';
			$income_date    	= isset($_POST['income_date']) ? DateTime::createFromFormat(WLSM_Config::date_format(), sanitize_text_field($_POST['income_date'])) : NULL;
			$note           	= isset($_POST['note']) ? sanitize_text_field($_POST['note']) : '';
			$attachment     	= (isset($_FILES['attachment']) && is_array($_FILES['attachment'])) ? $_FILES['attachment'] : NULL;
			$receiver_signature = (isset($_FILES['receiver_signature']) && is_array($_FILES['receiver_signature'])) ? $_FILES['receiver_signature'] : NULL;

			// Start validation.
			$errors = array();

			if (isset($attachment['tmp_name']) && !empty($attachment['tmp_name'])) {
				if (!WLSM_Helper::is_valid_file($attachment, 'attachment')) {
					$errors['attachment'] = esc_html__('File type is not supported.', 'school-management');
				}
			}

			if (isset($receiver_signature['tmp_name']) && !empty($receiver_signature['tmp_name'])) {
				if (!WLSM_Helper::get_attachment_mime($receiver_signature, 'receiver_signature')) {
					$errors['receiver_signature'] = esc_html__('File type is not supported.', 'school-management');
				}
			}

			if (empty($label)) {
				$errors['label'] = esc_html__('Please specify income title.', 'school-management');
			}
			if (strlen($label) > 100) {
				$errors['label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			if (empty($category_id)) {
				$category_id = NULL;
			} else {
				$category = WLSM_M_Staff_Accountant::get_income_category($school_id, $category_id);
				if (!$category) {
					$errors['category_id'] = esc_html__('Please select a valid category.', 'school-management');
				}
			}

			if ($amount <= 0) {
				$errors['amount'] = esc_html__('Please specify a valid amount.', 'school-management');
			}

			if (strlen($invoice_number) > 80) {
				$errors['invoice_number'] = esc_html__('Maximum length cannot exceed 80 characters.', 'school-management');
			}

			if (empty($income_date)) {
				$errors['income_date'] = esc_html__('Please provide income date.', 'school-management');
			} else {
				$income_date = $income_date->format('Y-m-d');
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($income_id) {
					$message = esc_html__('Donation updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Donation added successfully.', 'school-management');
					$reset   = true;
				}

				// Donation data.
				$data = array(
					'label'              => $label,
					'income_category_id' => $category_id,
					'doner_name'         => $doner_name,
					'amount'             => $amount,
					'invoice_number'     => $invoice_number,
					'amount'             => $amount,
					'income_date'        => $income_date,
					'note'               => $note,
				);

				if ($income_id) {
					$income = WLSM_M_Staff_Accountant::fetch_income( $school_id, $income_id );

					if (!empty($attachment)) {
						$attachment = media_handle_upload('attachment', 0);
						if (is_wp_error($attachment)) {
							throw new Exception($attachment->get_error_message());
						}
						$data['attachment'] = $attachment;
					} else {
						$data['attachment'] = $income->attachment;
					}

					if (!empty($receiver_signature)) {
						$receiver_signature = media_handle_upload('receiver_signature', 0);
						if (is_wp_error($receiver_signature)) {
							throw new Exception($receiver_signature->get_error_message());
						}
						$data['receiver_signature'] = $receiver_signature;
					} else {
						$data['receiver_signature'] = $income->receiver_signature;
					}

					$data['updated_at'] = current_time('Y-m-d H:i:s');
					$success = $wpdb->update(WLSM_INCOME, $data, array('ID' => $income_id, 'school_id' => $school_id));
				} else {
					$data['added_by'] = get_current_user_id();

					$data['created_at'] = current_time('Y-m-d H:i:s');

					$data['school_id'] = $school_id;

					if (!empty($attachment)) {
						$attachment = media_handle_upload('attachment', 0);
						if (is_wp_error($attachment)) {
							throw new Exception($attachment->get_error_message());
						}
						$data['attachment'] = $attachment;
					}

					if (!empty($receiver_signature)) {
						$receiver_signature = media_handle_upload('receiver_signature', 0);
						if (is_wp_error($receiver_signature)) {
							throw new Exception($receiver_signature->get_error_message());
						}
						$data['receiver_signature'] = $receiver_signature;
					}

					$success = $wpdb->insert(WLSM_INCOME, $data);
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_income() {
		$current_user = WLSM_M_Role::can('delete_income');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$income_id = isset($_POST['income_id']) ? absint($_POST['income_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-income-' . $income_id], 'delete-income-' . $income_id)) {
				die();
			}

			// Checks if income exists.
			$income = WLSM_M_Staff_Accountant::get_income($school_id, $income_id);

			if (!$income) {
				throw new Exception(esc_html__('Donation not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			$success = $wpdb->delete(WLSM_INCOME, array('ID' => $income_id));
			$message = esc_html__('Donation deleted successfully.', 'school-management');

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function print_income() {
		$current_user = WLSM_M_Role::can('view_income');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$income_id = isset($_POST['income_id']) ? absint($_POST['income_id']) : 0;

			if (!wp_verify_nonce($_POST['print-income-' . $income_id], 'print-income-' . $income_id)) {
				die();
			}

			$settings_general = WLSM_M_Setting::get_settings_general( $school_id );
			$school_signature = $settings_general['school_signature'];

			// Checks if income exists.
			$income 			= WLSM_M_Staff_Accountant::fetch_income($school_id, $income_id);
			$receiver_signature = $income->receiver_signature;

			if (!$income) {
				throw new Exception(esc_html__('Donation not found.', 'school-management'));
			}

		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		ob_start();
		require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/print/income.php';

		$html = ob_get_clean();

		wp_send_json_success(array('html' => $html));
	}

	public static function view_income_note() {
		$current_user = WLSM_M_Role::can('view_income');

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$income_id = isset($_POST['income_id']) ? absint($_POST['income_id']) : 0;

			if (!wp_verify_nonce($_POST['view-income-note-' . $income_id], 'view-income-note-' . $income_id)) {
				die();
			}

			// Checks if income exists.
			$income = WLSM_M_Staff_Accountant::get_income_note($school_id, $income_id);

			if (!$income) {
				throw new Exception(esc_html__('Donation not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		wp_send_json_success(esc_html(WLSM_Config::get_note_text($income->note)));
	}

	public static function fetch_fees() {
		$current_user = WLSM_M_Role::can('view_fees');

		if (!$current_user) {
			die();
		}

		$school_id 				= $current_user['school']['id'];
		$current_session_label = isset( $current_user['session']['label'] ) ? $current_user['session']['label'] : '';
		$restrict_to_section   = false;

		$current_user = WLSM_M_Role::can('assigned_class');
		if( $current_user ) {
			$current_school 		= $current_user['school'];
			$restrict_to_section 	= WLSM_M_Role::restrict_to_section($current_school);
		}

		global $wpdb;

		$page_url = WLSM_M_Staff_Accountant::get_fees_page_url();

		$query = WLSM_M_Staff_Accountant::fetch_fee_query($school_id, $restrict_to_section);

		$query_filter = $query;

		$term_filter = isset($_POST['fee_term_filter']) ? sanitize_text_field($_POST['fee_term_filter']) : '';
		$session_filter = isset($_POST['fee_session_filter']) ? absint($_POST['fee_session_filter']) : 0;

		if ( '' !== $term_filter ) {
			$query        .= $wpdb->prepare(' AND ft.term = %s', $term_filter);
			$query_filter .= $wpdb->prepare(' AND ft.term = %s', $term_filter);
		}

		if ( ! empty( $session_filter ) ) {
			$query        .= $wpdb->prepare(' AND ft.session_id = %d', $session_filter);
			$query_filter .= $wpdb->prepare(' AND ft.session_id = %d', $session_filter);
		}

		// Grouping.
		$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_fee_query_group_by();

		$query        .= $group_by;
		$query_filter .= $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= '' .
					'(ft.label LIKE "%' . $search_value . '%") OR ' .
					'(ft.amount LIKE "%' . $search_value . '%") OR ' .
					'(ft.period LIKE "%' . $search_value . '%") OR ' .
					'(ft.term LIKE "%' . $search_value . '%") OR ' .
					'(ss.label LIKE "%' . $search_value . '%")';

				$query_filter .= (' HAVING ' . $condition);
			}
		}

		// Ordering.
		$columns = array('ft.label', 'c.label', 'ft.amount', 'ft.period', 'ft.term', 'ss.label');
		if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
			$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
			$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ORDER BY ft.ID DESC';
		}

		// Limiting.
		$limit = '';
		if (-1 != $_POST['length']) {
			$start  = absint($_POST['start']);
			$length = absint($_POST['length']);

			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		// Total query.
		$rows_query = WLSM_M_Staff_Accountant::fetch_fee_query_count($school_id, $restrict_to_section);
		if ( '' !== $term_filter ) {
			$rows_query .= $wpdb->prepare(' AND ft.term = %s', $term_filter);
		}
		if ( ! empty( $session_filter ) ) {
			$rows_query .= $wpdb->prepare(' AND ft.session_id = %d', $session_filter);
		}

		// Total rows count.
		$total_rows_count = $wpdb->get_var($rows_query);

		// Filtered rows count.
		if ($condition) {
			$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
		} else {
			$filter_rows_count = $total_rows_count;
		}

		// Filtered limit rows.
		$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

		$data = array();

		if (count($filter_rows_limit)) {
			foreach ($filter_rows_limit as $row) {
				// Edit button
				$edit_button = WLSM_M_Role::can('edit_fees') ?
					'<a class="text-primary" href="' . esc_url($page_url . "&action=save&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;' :
					'<span class="text-muted"><span class="dashicons dashicons-edit"></span></span>&nbsp;&nbsp;';

				// Delete button
				$delete_button = WLSM_M_Role::can('delete_fees') ?
					'<a class="text-danger wlsm-delete-fee" data-nonce="' . esc_attr(wp_create_nonce('delete-fee-' . $row->ID)) . '" data-fee="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the fee type.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>' :
					'<span class="text-muted"><span class="dashicons dashicons-trash"></span></span>';

				$fee_term_text = '-';
				if ( ! empty( $row->term ) ) {
					$fee_terms = WLSM_Helper::fee_term_list();
					$fee_term_text = isset( $fee_terms[ $row->term ] ) ? $fee_terms[ $row->term ] : $row->term;
				}

				$fee_session_text = ! empty( $row->session_label ) ? $row->session_label : $current_session_label;
				if ( empty( $fee_session_text ) ) {
					$fee_session_text = '-';
				}

				// Table columns.
				$data[] = array(
					esc_html(WLSM_M_Staff_Accountant::get_label_text($row->fee_label)),
					esc_html($row->label),
					esc_html(WLSM_Config::get_money_text($row->amount, $school_id)),
					esc_html(WLSM_M_Staff_Accountant::get_fee_period_text($row->period)),
					esc_html($fee_term_text),
					esc_html( $fee_session_text ),
					$edit_button . $delete_button
				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => $total_rows_count,
			'recordsFiltered' => $filter_rows_count,
			'data'            => $data,
		);

		echo json_encode($output);
		die();
	}

	public static function save_fee() {
		$current_user = WLSM_M_Role::can('view_fees');

		WLSM_Helper::check_demo();

		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = isset( $current_user['session']['ID'] ) ? absint( $current_user['session']['ID'] ) : 0;

		try {
			ob_start();
			global $wpdb;

			$fee_id = isset($_POST['fee_id']) ? absint($_POST['fee_id']) : 0;

			if ($fee_id) {
				if (!wp_verify_nonce($_POST['edit-fee-' . $fee_id], 'edit-fee-' . $fee_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-fee'], 'add-fee')) {
					die();
				}
			}

			// Checks if fee exists.
			if ($fee_id) {
				$fee = WLSM_M_Staff_Accountant::get_fee($school_id, $fee_id);

				if (!$fee) {
					throw new Exception(esc_html__('Fee not found.', 'school-management'));
				}
			}

			$label               = isset($_POST['label']) ? sanitize_text_field($_POST['label']) : '';
			$amount              = isset($_POST['amount']) ? WLSM_Config::sanitize_money($_POST['amount']) : 0;
			$period              = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '';
			$term                = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
			$class_id            = (isset($_POST['class_id']) && is_array($_POST['class_id'])) ? $_POST['class_id'] : array();
			$active_on_admission = isset($_POST['active_on_admission']) ? (bool) ($_POST['active_on_admission']) : 0;
			$active_on_dashboard = isset($_POST['active_on_dashboard']) ? (bool) ($_POST['active_on_dashboard']) : 0;
			$student_type        = (isset($_POST['student_type']) && is_array($_POST['student_type'])) ? $_POST['student_type'] : array();
			$student_type        = serialize($student_type);

			// Start validation.
			$errors = array();

			if (empty($label)) {
				$errors['label'] = esc_html__('Please specify fee type.', 'school-management');
			}
			if (strlen($label) > 100) {
				$errors['label'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			if ($amount < 0) {
				$amount = 0;
			}

			if (!in_array($period, array_keys(WLSM_Helper::fee_period_list()))) {
				$errors['period'] = esc_html__('Please specify fee period.', 'school-management');
			}

			if ( empty( $session_id ) ) {
				$errors['session_id'] = esc_html__( 'Please select an active session before saving fee type.', 'school-management' );
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($fee_id) {
					$message = esc_html__('Fee type updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Fee type added successfully.', 'school-management');
					$reset   = true;
				}

				$normalized_term = trim( (string) $term );

				// Fee type data.
				$data = array(
					'label'                => $label,
					'amount'               => $amount,
					'period'               => $period,
					'term'                 => $normalized_term,
					'active_on_admission'  => $active_on_admission,
					'active_on_dashboard'  => $active_on_dashboard,
					'student_type'         => $student_type,
					'session_id'           => $session_id,
				);

				if ($fee_id) {
					$existing_fee = WLSM_M_Staff_Accountant::fetch_fee($school_id, $fee_id);
					if ( ! $existing_fee ) {
						throw new Exception(esc_html__('Fee not found.', 'school-management'));
					}

					$duplicate_fee_id = $wpdb->get_var(
						$wpdb->prepare(
							'SELECT ID FROM ' . WLSM_FEES . '
							WHERE school_id = %d
							AND class_id = %s
							AND label = %s
							AND COALESCE(term, "") = %s
							AND COALESCE(session_id, %d) = %d
							AND ID != %d
							LIMIT 1',
							$school_id,
							$existing_fee->class_id,
							$label,
							$normalized_term,
							$session_id,
							$session_id,
							$fee_id
						)
					);

					if ( $duplicate_fee_id ) {
						throw new Exception(esc_html__('A fee type with same label, class, term and session already exists.', 'school-management'));
					}

					$data['updated_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->update(WLSM_FEES, $data, array('ID' => $fee_id, 'school_id' => $school_id));
				} else {
					$success = false;
					$inserted_count = 0;
					$duplicate_class_ids = array();

					foreach ($class_id as $id) {
						$id = absint( $id );
						if ( ! $id ) {
							continue;
						}

						// Duplicate rule: label + class + term + session must be unique in the same school.
						$existing_fee = $wpdb->get_var($wpdb->prepare(
							"SELECT ID FROM " . WLSM_FEES . "
							WHERE class_id = %d
							AND label = %s
							AND school_id = %d
							AND COALESCE(term, '') = %s
							AND COALESCE(session_id, %d) = %d",
							$id, $label, $school_id, $normalized_term, $session_id, $session_id
						));

						if (!$existing_fee) {
							$data['class_id']   = $id;
							$data['created_at'] = current_time('Y-m-d H:i:s');
							$data['school_id']  = $school_id;

							$success = $wpdb->insert(WLSM_FEES, $data);
							if ( false === $success ) {
								throw new Exception($wpdb->last_error);
							}
							$inserted_count++;

							// Note: Fees with active_on_admission = 1 will be automatically assigned
							// to students during the admission process, not when the fee type is created.
							// This prevents assigning fees to existing students when creating new fee types.
						} else {
							$duplicate_class_ids[] = $id;
						}
					}

					if ( empty( $inserted_count ) ) {
						throw new Exception(esc_html__('Fee type already exists for selected class(es), term and session.', 'school-management'));
					}

					if ( ! empty( $duplicate_class_ids ) ) {
						$message .= ' ' . esc_html__('Some selected classes were skipped because same fee label, term and session already exist.', 'school-management');
					}
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success && $fee_id) {
					throw new Exception($wpdb->last_error);
				}

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}
		wp_send_json_error($errors);
	}

	public static function delete_fee() {
		$current_user = WLSM_M_Role::can('view_fees');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$fee_id = isset($_POST['fee_id']) ? absint($_POST['fee_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-fee-' . $fee_id], 'delete-fee-' . $fee_id)) {
				die();
			}

			// Checks if fee exists.
			$fee = WLSM_M_Staff_Accountant::get_fee($school_id, $fee_id);

			if (!$fee) {
				throw new Exception(esc_html__('Fee type not found.', 'school-management'));
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		try {
			$wpdb->query('BEGIN;');

			// Get fee details before deleting (we need the label and class_id to delete student fees)
			$fee_details = WLSM_M_Staff_Accountant::fetch_fee($school_id, $fee_id);
			
			if (!$fee_details) {
				throw new Exception(esc_html__('Fee type not found.', 'school-management'));
			}

			$fee_label = $fee_details->label;
			$fee_class_id = $fee_details->class_id;

			// Delete related student fees
			// Match by label and ensure the student belongs to the same class as the fee
			$student_fees_deleted = 0;
			if ($fee_class_id) {
				// Handle multiple classes (comma-separated) or single class
				$class_ids = array_map('trim', explode(',', $fee_class_id));
				$class_ids = array_filter($class_ids, function($id) { return !empty($id) && is_numeric($id); });
				
				if (!empty($class_ids)) {
					// Sanitize class IDs
					$class_ids = array_map('absint', $class_ids);
					$class_ids_placeholders = implode(',', array_fill(0, count($class_ids), '%d'));
					$query = $wpdb->prepare(
						'DELETE sft FROM ' . WLSM_STUDENT_FEES . ' as sft
						INNER JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = sft.student_record_id
						INNER JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
						INNER JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
						WHERE sft.label = %s AND cs.class_id IN (' . $class_ids_placeholders . ')',
						array_merge(array($fee_label), $class_ids)
					);
					$student_fees_deleted = $wpdb->query($query);
				} else {
					// If class_id is empty or invalid, delete by label only
					$student_fees_deleted = $wpdb->delete(
						WLSM_STUDENT_FEES,
						array('label' => $fee_label),
						array('%s')
					);
				}
			} else {
				// If no class_id, delete by label only (less safe but necessary)
				$student_fees_deleted = $wpdb->delete(
					WLSM_STUDENT_FEES,
					array('label' => $fee_label),
					array('%s')
				);
			}

			// Delete related concession fee mappings (matching by fee_type_id)
			$concession_mappings_deleted = $wpdb->delete(
				WLSM_CONCESSION_FEE_MAPPINGS,
				array('fee_type_id' => $fee_id),
				array('%d')
			);

			// Finally, delete the fee type itself
			$success = $wpdb->delete(WLSM_FEES, array('ID' => $fee_id, 'school_id' => $school_id), array('%d', '%d'));
			
			$message = esc_html__('Fee type deleted successfully.', 'school-management');
			
			// Add details about what was deleted
			if ($student_fees_deleted > 0) {
				$message .= ' ' . sprintf(esc_html__('Deleted %d associated student fee record(s).', 'school-management'), $student_fees_deleted);
			}
			
			if ($concession_mappings_deleted > 0) {
				$message .= ' ' . sprintf(esc_html__('Deleted %d concession mapping(s).', 'school-management'), $concession_mappings_deleted);
			}

			$exception = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			wp_send_json_success(array(
				'message' => $message,
				'deleted_student_fees' => $student_fees_deleted,
				'deleted_concession_mappings' => $concession_mappings_deleted !== false ? $concession_mappings_deleted : 0
			));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function save_concession() {
		$current_user = WLSM_M_Role::can('add_concession_types');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$concession_id = isset($_POST['concession_id']) ? absint($_POST['concession_id']) : 0;

			if ($concession_id) {
				if (!wp_verify_nonce($_POST['edit-concession_types-' . $concession_id], 'edit-concession_types-' . $concession_id)) {
					die();
				}
			} else {
				if (!wp_verify_nonce($_POST['add-concession-types'], 'add-concession-types')) {
					die();
				}
			}

			// Checks if concession type exists.
			if ($concession_id) {
				$concession_types = WLSM_M_Staff_Accountant::fetch_concession_types($school_id, $concession_id);

				if (!$concession_types) {
					throw new Exception(esc_html__('Concession type not found.', 'school-management'));
				}
			}

			$concession_name      = isset($_POST['concession_name']) ? sanitize_text_field($_POST['concession_name']) : '';
			$concession_type      = isset($_POST['concession_type']) ? sanitize_text_field($_POST['concession_type']) : 'percentage';
			// For percentage values, use floatval directly to preserve exact decimal value (don't use sanitize_money which rounds)
			$percentage_value     = isset($_POST['percentage_value']) && $_POST['percentage_value'] !== '' ? floatval($_POST['percentage_value']) : null;
			$fixed_amount         = isset($_POST['fixed_amount']) ? WLSM_Config::sanitize_money($_POST['fixed_amount']) : null;
			$eligibility_criteria = isset($_POST['eligibility_criteria']) ? sanitize_textarea_field($_POST['eligibility_criteria']) : '';
			$class_id             = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
			$is_active            = isset($_POST['is_active']) ? (bool) ($_POST['is_active']) : 0;
			// Get selected fee types from checkboxes (selected_fee_types[]) or fallback to fee_type_ids for backward compatibility
			$fee_type_ids         = isset($_POST['selected_fee_types']) && is_array($_POST['selected_fee_types']) ? array_map('absint', $_POST['selected_fee_types']) : (isset($_POST['fee_type_ids']) && is_array($_POST['fee_type_ids']) ? array_map('absint', $_POST['fee_type_ids']) : array());

			// Start validation.
			$errors = array();

			if (empty($concession_name)) {
				$errors['concession_name'] = esc_html__('Please specify concession name.', 'school-management');
			}
			if (strlen($concession_name) > 100) {
				$errors['concession_name'] = esc_html__('Maximum length cannot exceed 100 characters.', 'school-management');
			}

			if (!in_array($concession_type, array('percentage', 'fixed_amount'))) {
				$errors['concession_type'] = esc_html__('Please specify valid concession type.', 'school-management');
			}

			if ($concession_type === 'percentage') {
				if (empty($percentage_value) || $percentage_value < 0 || $percentage_value > 100) {
					$errors['percentage_value'] = esc_html__('Please specify valid percentage value (0-100).', 'school-management');
				}
				$fixed_amount = null; // Clear fixed amount if percentage is selected
			} else if ($concession_type === 'fixed_amount') {
				if (empty($fixed_amount) || $fixed_amount < 0) {
					$errors['fixed_amount'] = esc_html__('Please specify valid fixed amount.', 'school-management');
				}
				$percentage_value = null; // Clear percentage if fixed amount is selected
			}

			if (empty($class_id)) {
				$errors['class_id'] = esc_html__('Please select a class.', 'school-management');
			}

			// Fee type selection is optional - if none selected, concession applies to all fees
			if (!empty($class_id)) {
				$available_fee_ids = wp_list_pluck(
					WLSM_M_Staff_Accountant::fetch_fees_by_class($school_id, $class_id, false),
					'ID'
				);
				$available_fee_ids = array_map('absint', $available_fee_ids);
				if (array_diff($fee_type_ids, $available_fee_ids)) {
					$errors['selected_fee_types'] = esc_html__('Please select valid fee types for this class.', 'school-management');
				}
			}
			if (empty($fee_type_ids)) {
				$errors['selected_fee_types'] = esc_html__('Please select at least one fee type.', 'school-management');
			}

		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}

		if (count($errors) < 1) {
			try {
				$wpdb->query('BEGIN;');

				if ($concession_id) {
					$message = esc_html__('Concession type updated successfully.', 'school-management');
					$reset   = false;
				} else {
					$message = esc_html__('Concession type added successfully.', 'school-management');
					$reset   = true;
				}

				// Concession type data.
				$data = array(
					'concession_name'      => $concession_name,
					'concession_type'      => $concession_type,
					'percentage_value'     => $percentage_value,
					'fixed_amount'         => $fixed_amount,
					'eligibility_criteria' => $eligibility_criteria,
					'is_active'            => $is_active,
					'school_id'            => $school_id,
					'class_id'             => $class_id,
				);

				if ($concession_id) {
					$data['updated_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->update(WLSM_CONCESSION_TYPES, $data, array('ID' => $concession_id, 'school_id' => $school_id));
					$saved_concession_id = $concession_id;
				} else {
					$data['created_at'] = current_time('Y-m-d H:i:s');

					$success = $wpdb->insert(WLSM_CONCESSION_TYPES, $data);
					$saved_concession_id = $wpdb->insert_id;
				}

				$buffer = ob_get_clean();
				// Skip buffer check to avoid false errors from other plugins

				if (false === $success) {
					throw new Exception($wpdb->last_error);
				}

				// Always synchronize mappings so unchecked fee types are removed too.
				WLSM_M_Staff_Accountant::save_concession_fee_mappings($saved_concession_id, $fee_type_ids);

				$wpdb->query('COMMIT;');

				wp_send_json_success(array('message' => $message, 'reset' => $reset));
			} catch (Exception $exception) {
				$wpdb->query('ROLLBACK;');
				wp_send_json_error($exception->getMessage());
			}
		}

		wp_send_json_error($errors);
	}

	public static function fetch_concession_types() {
		$current_user = WLSM_M_Role::can('view_concession_types');

		if (!$current_user) {
			die();
		}

		$current_school = $current_user['school'];

		$can_delete_concession_types = WLSM_M_Role::check_permission(array('delete_concession_types'), $current_school['permissions']);
		$can_edit_concession_types   = WLSM_M_Role::check_permission(array('edit_concession_types'), $current_school['permissions']);

		$school_id = $current_user['school']['id'];

		$output = array(
			'draw'            => 1,
			'recordsTotal'    => 0,
			'recordsFiltered' => 0,
			'data'            => array(),
		);

		try {
			ob_start();
			global $wpdb;

			$page_url = WLSM_M_Staff_Accountant::get_concession_types_page_url();

			$query = WLSM_M_Staff_Accountant::fetch_concession_types_query($school_id);

			$query_filter = $query;

			// Grouping.
			$group_by = ' ' . WLSM_M_Staff_Accountant::fetch_concession_types_query_group_by();

			$query        .= $group_by;
			$query_filter .= $group_by;

			// Searching.
			$condition = '';
			if (isset($_POST['search']['value'])) {
				$search_value = sanitize_text_field($_POST['search']['value']);
				if ('' !== $search_value) {
					$condition .= '' .
						'(ct.concession_name LIKE "%' . $search_value . '%") OR ' .
						'(ct.concession_type LIKE "%' . $search_value . '%") OR ' .
						'(ct.eligibility_criteria LIKE "%' . $search_value . '%") OR ' .
						'(c.label LIKE "%' . $search_value . '%")';

					$search_value_lowercase = strtolower($search_value);
					if (preg_match('/^active$/', $search_value_lowercase)) {
						$condition .= ' OR (ct.is_active = 1)';
					} else if (preg_match('/^inactive$/', $search_value_lowercase)) {
						$condition .= ' OR (ct.is_active = 0)';
					} else if (preg_match('/^percentage$/', $search_value_lowercase)) {
						$condition .= ' OR (ct.concession_type = "percentage")';
					} else if (preg_match('/^fixed.*amount$/', $search_value_lowercase)) {
						$condition .= ' OR (ct.concession_type = "fixed_amount")';
					}

					$query_filter .= (' HAVING ' . $condition);
				}
			}

			// Ordering.
			$columns = array('ct.concession_name', 'ct.concession_type', 'ct.percentage_value', 'ct.fixed_amount', 'c.label', 'ct.is_active');
			if (isset($_POST['order']) && isset($columns[$_POST['order']['0']['column']])) {
				$order_by  = sanitize_text_field($columns[$_POST['order']['0']['column']]);
				$order_dir = sanitize_text_field($_POST['order']['0']['dir']);

				$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
			} else {
				$query_filter .= ' ORDER BY ct.ID DESC';
			}

			// Limiting.
			$limit = '';
			if (-1 != $_POST['length']) {
				$start  = absint($_POST['start']);
				$length = absint($_POST['length']);

				$limit  = ' LIMIT ' . $start . ', ' . $length;
			}

			// Total query.
			$rows_query = WLSM_M_Staff_Accountant::fetch_concession_types_query_count($school_id);

			// Total rows count.
			$total_rows_count = $wpdb->get_var($rows_query);

			// Filtered rows count.
			if ($condition) {
				$filter_rows_count = $wpdb->get_var($rows_query . ' AND (' . $condition . ')');
			} else {
				$filter_rows_count = $total_rows_count;
			}

			// Filtered limit rows.
			$filter_rows_limit = $wpdb->get_results($query_filter . $limit);

			$data = array();
			if (count($filter_rows_limit)) {
				foreach ($filter_rows_limit as $row) {
					// Format concession value based on type
					$concession_value = '';
					if ($row->concession_type === 'percentage') {
						$concession_value = $row->percentage_value . '%';
					} else if ($row->concession_type === 'fixed_amount') {
						$concession_value = WLSM_Config::get_money_text($row->fixed_amount, $school_id);
					}

					// Format concession type display
					$concession_type_display = '';
					if ($row->concession_type === 'percentage') {
						$concession_type_display = esc_html__('Percentage', 'school-management');
					} else if ($row->concession_type === 'fixed_amount') {
						$concession_type_display = esc_html__('Fixed Amount', 'school-management');
					}

					// Status display
					$status_display = $row->is_active ?
						'<span class="wlsm-font-bold text-success">' . esc_html__('Active', 'school-management') . '</span>' :
						'<span class="wlsm-font-bold text-danger">' . esc_html__('Inactive', 'school-management') . '</span>';

					// Action buttons
					$actions = '';
					if ($can_edit_concession_types) {
						$actions .= '<a class="text-primary" href="' . esc_url($page_url . "&action=save&id=" . $row->ID) . '"><span class="dashicons dashicons-edit"></span></a>';
					}
					if ($can_delete_concession_types) {
						$actions .= '&nbsp;&nbsp;<a class="text-danger wlsm-delete-concession" data-nonce="' . esc_attr(wp_create_nonce('delete-concession-' . $row->ID)) . '" data-concession="' . esc_attr($row->ID) . '" href="#" data-message-title="' . esc_attr__('Please Confirm!', 'school-management') . '" data-message-content="' . esc_attr__('This will delete the concession type.', 'school-management') . '" data-cancel="' . esc_attr__('Cancel', 'school-management') . '" data-submit="' . esc_attr__('Confirm', 'school-management') . '"><span class="dashicons dashicons-trash"></span></a>';
					}

					// Table columns.
					$data[] = array(
						esc_html(WLSM_M_Staff_Accountant::get_label_text($row->concession_name)),
						esc_html($concession_type_display),
						esc_html($concession_value),
						esc_html(WLSM_M_Class::get_label_text($row->class_label)),
						$status_display,
						$actions
					);
				}
			}

			$output = array(
				'draw'            => intval($_POST['draw']),
				'recordsTotal'    => $total_rows_count,
				'recordsFiltered' => $filter_rows_count,
				'data'            => $data,
			);

			echo json_encode($output);
			die();
		} catch (Exception $exception) {
			echo json_encode($output);
			die();
		}
	}

	public static function delete_concession() {
		$current_user = WLSM_M_Role::can('delete_concession_types');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			ob_start();
			global $wpdb;

			$concession_id = isset($_POST['concession_id']) ? absint($_POST['concession_id']) : 0;

			if (!wp_verify_nonce($_POST['delete-concession-' . $concession_id], 'delete-concession-' . $concession_id)) {
				die();
			}

			// Checks if concession type exists.
			$concession_types = WLSM_M_Staff_Accountant::get_concession_types($school_id, $concession_id);

			if (!$concession_types) {
				throw new Exception(esc_html__('Concession type not found.', 'school-management'));
			}

			$wpdb->query('BEGIN;');

			// Delete fee mappings first
			WLSM_M_Staff_Accountant::delete_concession_fee_mappings($concession_id);

			$success = $wpdb->delete(WLSM_CONCESSION_TYPES, array('ID' => $concession_id, 'school_id' => $school_id));

			$buffer = ob_get_clean();
			if (!empty($buffer)) {
				throw new Exception($buffer);
			}

			if (false === $success) {
				throw new Exception($wpdb->last_error);
			}

			$wpdb->query('COMMIT;');

			$message = esc_html__('Concession type deleted successfully.', 'school-management');

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function get_class_fee_types() {
		$current_user = WLSM_M_Role::can('view_concession_types');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];

		try {
			$class_id = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
			// $nonce = isset($_POST['get-class-fee-types']) ? sanitize_text_field($_POST['get-class-fee-types']) : '';

			// if (!wp_verify_nonce($nonce, 'get-class-fee-types')) {
			// 	throw new Exception(esc_html__('Security check failed.', 'school-management'));
			// }

			if (empty($class_id)) {
				throw new Exception(esc_html__('Please select a class.', 'school-management'));
			}

			// Get fee types for the selected class
			$fee_types = WLSM_M_Staff_Accountant::fetch_fees_by_class($school_id, $class_id, false);

			$options = array();
			if (!empty($fee_types)) {
				foreach ($fee_types as $fee_type) {
					$options[] = array(
						'value' => $fee_type->ID,
						'text' => $fee_type->label . ' - ' . WLSM_Config::get_money_text($fee_type->amount, $school_id)
					);
				}
			}

			wp_send_json_success(array(
				'fee_types' => $options,
				'message' => count($options) > 0 ?
					sprintf(esc_html__('%d fee types found for this class.', 'school-management'), count($options)) :
					esc_html__('No fee types found for this class.', 'school-management')
			));

		} catch (Exception $exception) {
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function get_concession_fee_types() {
		$current_user = WLSM_M_Role::can('view_concession_types');

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			$class_id = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;

			if (empty($class_id)) {
				throw new Exception(esc_html__('Please select a class.', 'school-management'));
			}

			// Get fee types for the selected class
			$fee_types = WLSM_M_Staff_Accountant::fetch_fees_by_class($school_id, $class_id, false);

			// Get session data for calculation
			$session_data = WLSM_M_Session::get_session_dates($session_id);
			$session_months = 12; // Default fallback

			if ($session_data && !empty($session_data->start_date) && !empty($session_data->end_date)) {
				$start_date = new DateTime($session_data->start_date);
				$end_date = new DateTime($session_data->end_date);
				$interval = $start_date->diff($end_date);
				$session_months = ($interval->y * 12) + $interval->m;
				if ($interval->d > 0) {
					$session_months++; // Round up if there are additional days
				}
			}

			$options = array();
			if (!empty($fee_types)) {
				foreach ($fee_types as $fee_type) {
					// Convert period to readable format and calculate frequency multiplier
					$period_text = '-';
					$frequency_multiplier = 1; // How many times this fee applies in the session

					if (!empty($fee_type->period)) {
						switch ($fee_type->period) {
							case 'one_time':
							case 'one-time':
								$period_text = esc_html__('One Time', 'school-management');
								$frequency_multiplier = 1;
								break;
							case 'monthly':
								$period_text = esc_html__('Monthly', 'school-management');
								$frequency_multiplier = $session_months;
								break;
							case 'quarterly':
								$period_text = esc_html__('Quarterly (3 Months)', 'school-management');
								$frequency_multiplier = ceil($session_months / 3);
								break;
							case 'quadrimester':
								$period_text = esc_html__('Quadrimester (4 Months)', 'school-management');
								$frequency_multiplier = ceil($session_months / 4);
								break;
							case 'half_yearly':
							case 'half-yearly':
								$period_text = esc_html__('Half Yearly (6 Months)', 'school-management');
								$frequency_multiplier = ceil($session_months / 6);
								break;
							case 'yearly':
							case 'annually':
								$period_text = esc_html__('Annually (12 Months)', 'school-management');
								$frequency_multiplier = ceil($session_months / 12);
								break;
							default:
								$period_text = esc_html(ucfirst(str_replace('_', ' ', $fee_type->period)));
								$frequency_multiplier = 1;
								break;
						}
					}

					// Calculate session total
					$session_total = $fee_type->amount * $frequency_multiplier;

					// Create calculation display text for clarity
					$calculation_text = '';
					if ($frequency_multiplier > 1) {
						$calculation_text = sprintf(' (%s × %d = %s)',
							WLSM_Config::get_money_text($fee_type->amount, $school_id),
							$frequency_multiplier,
							WLSM_Config::get_money_text($session_total, $school_id)
						);
					}

					$options[] = array(
						'value' => $fee_type->ID,
						'text' => $fee_type->label,
						'amount' => WLSM_Config::get_money_text($fee_type->amount, $school_id),
						'period' => $period_text,
						'session_total' => WLSM_Config::get_money_text($session_total, $school_id),
						'calculation_text' => $calculation_text,
						'raw_amount' => $fee_type->amount,
						'raw_session_total' => $session_total,
						'frequency_multiplier' => $frequency_multiplier
					);
				}
			}

			wp_send_json_success(array(
				'fee_types' => $options,
				'message' => count($options) > 0 ?
					sprintf(esc_html__('%d fee types found for this class.', 'school-management'), count($options)) :
					esc_html__('No fee types found for this class.', 'school-management')
			));

		} catch (Exception $exception) {
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function fetch_students_concession() {
		error_log("DEBUG: fetch_students_concession called");
		
		$current_user = WLSM_M_Role::can('view_students_concession');
		if (!$current_user) {
			error_log("DEBUG: Permission check failed for view_students_concession");
			die();
		}

		error_log("DEBUG: Permission check passed");

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		// Debug: Log the values and user structure
		error_log("DEBUG: School ID = $school_id, Session ID = $session_id");
		error_log("DEBUG: Current user structure = " . print_r($current_user, true));

		// If session ID is 0 or empty, try to get current session for this school
		if (empty($session_id) || $session_id == 0) {
			global $wpdb;
			
			// First try to get the current session from global option
			$default_session_id = get_option('wlsm_current_session');
			if ($default_session_id) {
				// Verify this session exists and is for the correct school
				$session_check = $wpdb->get_var($wpdb->prepare(
					"SELECT ID FROM " . WLSM_SESSIONS . " WHERE ID = %d AND school_id = %d", 
					$default_session_id, $school_id
				));
				if ($session_check) {
					$session_id = $default_session_id;
					error_log("DEBUG: Using global session ID = $session_id");
				}
			}
			
			// If still no valid session, get the most recent session for this school
			if (empty($session_id) || $session_id == 0) {
				$session_id = $wpdb->get_var($wpdb->prepare(
					"SELECT ID FROM " . WLSM_SESSIONS . " WHERE school_id = %d ORDER BY ID DESC LIMIT 1", 
					$school_id
				));
				error_log("DEBUG: Fallback to school's latest session ID = $session_id");
			}
		}

		// Final validation: ensure we have a valid session ID
		if (empty($session_id) || $session_id == 0) {
			error_log("DEBUG: No valid session found for school ID $school_id");
			$output = array(
				'draw'            => intval($_POST['draw']),
				'recordsTotal'    => 0,
				'recordsFiltered' => 0,
				'data'            => array(),
			);
			echo json_encode($output);
			die();
		}

		$query = WLSM_M_Staff_Accountant::fetch_students_concession_query($school_id, $session_id);

		$query_filter = $query;

		// Grouping records.
		$group_by = WLSM_M_Staff_Accountant::fetch_students_concession_query_group_by();

		$query        .= ' ' . $group_by;
		$query_filter .= ' ' . $group_by;

		// Searching.
		$condition = '';
		if (isset($_POST['search']['value'])) {
			$search_value = sanitize_text_field($_POST['search']['value']);
			if ('' !== $search_value) {
				$condition .= " AND (sr.name LIKE '%{$search_value}%' OR sr.admission_number LIKE '%{$search_value}%' OR ct.concession_name LIKE '%{$search_value}%' OR c.label LIKE '%{$search_value}%' OR se.label LIKE '%{$search_value}%') ";

				$query_filter .= " HAVING 1 " . $condition;
			}
		}

		$query .= " HAVING 1 " . $condition;

		// Ordering.
		$columns = array('sr.name', 'sr.admission_number', 'c.label', 'se.label', 'ct.concession_name', 'sc.status', 'sc.approved_by', 'sc.created_at', '');

		if (isset($_POST['order'])) {
			$order_column = sanitize_text_field($_POST['order'][0]['column']);
			$order_dir    = sanitize_text_field($_POST['order'][0]['dir']);

			if (isset($columns[$order_column])) {
				$query .= ' ORDER BY ' . $columns[$order_column] . ' ' . $order_dir;
			}
		} else {
			$query .= ' ORDER BY sc.ID DESC';
		}

		// Total records.
		global $wpdb;
		$total_records = $wpdb->get_var("SELECT COUNT(*) as total FROM ({$query_filter}) as combined");

		// Limiting.
		$length = 10;
		if (isset($_POST['length'])) {
			$length = absint($_POST['length']);
		}

		$start = 0;
		if (isset($_POST['start'])) {
			$start = absint($_POST['start']);
		}

		$query .= " LIMIT {$start}, {$length}";

		// Debug: Log the final query
		error_log("DEBUG: Final Query = $query");

		$students_concession = $wpdb->get_results($query);

		// Debug: Log results and any errors
		error_log("DEBUG: Results count = " . count($students_concession));
		if ($wpdb->last_error) {
			error_log("DEBUG: SQL Error = " . $wpdb->last_error);
		}

		$data = array();

		if (count($students_concession)) {
			foreach ($students_concession as $row) {
				$student_name = WLSM_M_Staff_Accountant::get_label_text($row->student_name);
				$admission_number = $row->admission_number;
				$class_label = WLSM_M_Staff_Accountant::get_label_text($row->class_label);
				$section_label = WLSM_M_Staff_Accountant::get_label_text($row->section_label);
				$concession_name = WLSM_M_Staff_Accountant::get_label_text($row->concession_name);
				$status = WLSM_M_Staff_Accountant::get_concession_status_text($row->status);
				// Resolve "Approved By" display: show approver display_name if available and status is approved
				$approved_by_display = '-';
				if ('approved' === strtolower($row->status)) {
					// Use approved_by_user_id if available (preferred), otherwise fallback to approved_by for backward compatibility
					$user_id = !empty($row->approved_by_user_id) ? $row->approved_by_user_id : $row->approved_by;
					if (!empty($user_id)) {
						$user = get_userdata($user_id);
						if ($user && !empty($user->display_name)) {
							$approved_by_display = esc_html($user->display_name);
						} else {
							$approved_by_display = esc_html($user_id);
						}
					}
				}
				$applied_date = WLSM_Config::get_date_text($row->created_at);

				$action = '';
				if (WLSM_M_Role::can('approve_students_concession')) {
					$action .= '<a class="btn btn-primary btn-sm" href="' . esc_url(WLSM_M_Staff_Accountant::get_students_concession_page_url() . '&action=edit&id=' . $row->ID) . '"><i class="fas fa-edit"></i>&nbsp;' . esc_html__('Edit', 'school-management') . '</a>';
				}

				$data[] = array(
					esc_html($student_name),
					esc_html($admission_number),
					esc_html($class_label),
					esc_html($section_label),
					esc_html($concession_name),
					$status,
					$approved_by_display,
					esc_html($applied_date),
					$action
				);
			}
		}

		$output = array(
			'draw'            => intval($_POST['draw']),
			'recordsTotal'    => count($students_concession),
			'recordsFiltered' => intval($total_records),
			'data'            => $data,
		);

		echo json_encode($output);
		die();
	}

	public static function edit_student_concession() {
		// Check if user has either edit_students_concession OR approve_students_concession permission
		$current_user = WLSM_M_Role::can(array('approve_students_concession', 'edit_students_concession'));
		if (!$current_user) {
			// Clear any output buffers before sending error
			if (ob_get_length()) {
				ob_end_clean();
			}
			wp_send_json_error(esc_html__('You do not have permission to update student concessions. Please contact your administrator to grant you the "approve_students_concession" or "edit_students_concession" permission.', 'school-management'));
			// Ensure we exit after sending error
			wp_die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		// Initialize response variable
		$response = array();

		try {
			ob_start();
			global $wpdb;

			$concession_record_id = isset($_POST['concession_record_id']) ? absint($_POST['concession_record_id']) : 0;

			if (!wp_verify_nonce($_POST['edit-student-concession'], 'edit-student-concession-' . $concession_record_id)) {
				throw new Exception(esc_html__('Security check failed. Please refresh the page and try again.', 'school-management'));
			}

			// Verify the concession record exists and belongs to this school/session
			$existing_concession = WLSM_M_Staff_Accountant::get_student_concession($school_id, $session_id, $concession_record_id);
			if (!$existing_concession) {
				throw new Exception(esc_html__('Concession record not found.', 'school-management'));
			}

			// Validation
			$concession_id = isset($_POST['concession_id']) ? absint($_POST['concession_id']) : 0;
			$concession_status = isset($_POST['concession_status']) ? sanitize_text_field($_POST['concession_status']) : '';
			$concession_remarks = isset($_POST['concession_remarks']) ? sanitize_textarea_field($_POST['concession_remarks']) : '';
			$concession_rejection_reason = isset($_POST['concession_rejection_reason']) ? sanitize_textarea_field($_POST['concession_rejection_reason']) : '';
			$concession_approval_date = isset($_POST['concession_approval_date']) ? sanitize_text_field($_POST['concession_approval_date']) : '';
			$concession_approved_by = isset($_POST['concession_approved_by']) ? absint($_POST['concession_approved_by']) : 0;

			$errors = array();

			if (empty($concession_id)) {
				$errors['concession_id'] = esc_html__('Please select a concession type.', 'school-management');
			}

			if (empty($concession_status)) {
				$errors['concession_status'] = esc_html__('Please select a status.', 'school-management');
			}

			if ($concession_status === 'rejected' && empty($concession_rejection_reason)) {
				$errors['concession_rejection_reason'] = esc_html__('Please provide a rejection reason.', 'school-management');
			}

			if (count($errors) < 1) {
				$data = array(
					'concession_type_id' => $concession_id,
					'status' => $concession_status,
					'remarks' => $concession_remarks,
					'updated_at' => current_time('Y-m-d H:i:s')
				);

				if ($concession_status === 'approved') {
					// Get the staff ID for the approval
					$approved_by_staff_id = null;
					$user_id_for_approval = $concession_approved_by ?: get_current_user_id();
					
					// Query staff table to get staff ID from user ID
					if ($user_id_for_approval) {
						$staff_record = $wpdb->get_row($wpdb->prepare(
							'SELECT ID FROM ' . WLSM_STAFF . ' WHERE school_id = %d AND user_id = %d LIMIT 1',
							$school_id,
							$user_id_for_approval
						));
						
						if ($staff_record) {
							$approved_by_staff_id = $staff_record->ID;
						}
					}
					
					$data['approved_by'] = $approved_by_staff_id;
					$data['approval_date'] = !empty($concession_approval_date) ? date('Y-m-d H:i:s', strtotime($concession_approval_date)) : current_time('Y-m-d H:i:s');
					$data['rejection_reason'] = null; // Clear rejection reason if approved
				} elseif ($concession_status === 'rejected') {
					$data['rejection_reason'] = $concession_rejection_reason;
					$data['approved_by'] = null; // Clear approval data if rejected
					$data['approval_date'] = null;
				} else {
					// For pending or expired status, clear both approval and rejection data
					$data['approved_by'] = null;
					$data['approval_date'] = null;
					$data['rejection_reason'] = null;
				}

				$success = $wpdb->update(WLSM_STUDENT_CONCESSION, $data, array('ID' => $concession_record_id));

				if ($success === false) {
					throw new Exception($wpdb->last_error);
				}

				$message = esc_html__('Student concession updated successfully.', 'school-management');

				$response = array(
					'success' => true,
					'message' => $message,
				);
			} else {
				$response = array(
					'success' => false,
					'message' => esc_html__('Please fill all required fields.', 'school-management'),
					'errors'  => $errors,
				);
			}
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			if (ob_get_length()) {
				ob_end_clean();
			}
			wp_send_json_error($response);
			return; // Ensure we return after sending error
		}

		if (ob_get_length()) {
			ob_end_clean();
		}
		wp_send_json($response);
	}

	/**
	 * Get student's session payable amount (total fees minus concessions)
	 */
	public static function get_student_session_payable_amount($student_record_id, $school_id, $session_id) {
		global $wpdb;

		// Get total fee amount for the session
		$total_fees = $wpdb->get_var($wpdb->prepare(
			"SELECT SUM(amount) FROM " . WLSM_FEES . "
			WHERE school_id = %d AND session_id = %d AND student_record_id = %d",
			$school_id, $session_id, $student_record_id
		));

		if (!$total_fees) {
			$total_fees = 0;
		}

		// Get student's approved concession
		$student_concession = WLSM_M_Staff_General::fetch_student_concession($student_record_id, $session_id, $school_id, true);

		$concession_amount = 0;
		if ($student_concession && $student_concession->status === 'approved') {
			if ($student_concession->concession_type === 'percentage') {
				$concession_amount = ($total_fees * $student_concession->percentage_value) / 100;
			} else if ($student_concession->concession_type === 'fixed_amount') {
				$concession_amount = min($student_concession->fixed_amount, $total_fees);
			}
		}

		return $total_fees - $concession_amount;
	}

	/**
	 * Get total amount already invoiced for a student in the session
	 */
	public static function get_student_total_invoiced_amount($student_record_id, $school_id, $session_id) {
		global $wpdb;

		$total_invoiced = $wpdb->get_var($wpdb->prepare(
			"SELECT SUM(amount) FROM " . WLSM_INVOICES . "
			WHERE student_record_id = %d AND school_id = %d AND session_id = %d",
			$student_record_id, $school_id, $session_id
		));

		return $total_invoiced ? $total_invoiced : 0;
	}

	/**
	 * Recalculate invoice amount based on current approved concessions
	 * Only works for unpaid invoices
	 */
	public static function recalculate_invoice_with_concession() {
		$current_user = WLSM_M_Role::can(array('edit_invoices', 'view_invoices'));
		if (!$current_user) {
			wp_send_json_error(esc_html__('You do not have permission to recalculate invoices.', 'school-management'));
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			$invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;

			if (!wp_verify_nonce($_POST['recalculate-invoice-with-concession'], 'recalculate-invoice-with-concession-' . $invoice_id)) {
				throw new Exception(esc_html__('Security check failed. Please refresh the page and try again.', 'school-management'));
			}

			// Get invoice
			$invoice = WLSM_M_Staff_Accountant::fetch_invoice($school_id, $session_id, $invoice_id);
			if (!$invoice) {
				throw new Exception(esc_html__('Invoice not found.', 'school-management'));
			}

			// Safety check: Only allow recalculation for unpaid invoices
			if ($invoice->status === 'paid') {
				throw new Exception(esc_html__('Cannot recalculate paid invoices to maintain payment integrity.', 'school-management'));
			}

			$student_concession = WLSM_M_Staff_General::fetch_student_concession($invoice->student_id, $session_id, $school_id, true);

			$concession_targets = array(
				'applies_to_all_fees' => false,
				'fee_type_ids'        => array(),
				'fee_labels'          => array(),
			);
			if ($student_concession && $student_concession->status === 'approved') {
				$concession_mappings = WLSM_M_Staff_Accountant::get_concession_fee_mappings($student_concession->concession_type_id);
				$concession_targets  = WLSM_M_Staff_Accountant::parse_concession_fee_targets($concession_mappings);
			}
			$concession_fee_type_ids = $concession_targets['fee_type_ids'];
			$concession_fee_labels = $concession_targets['fee_labels'];
			$concession_applies_to_all_fees = !empty($concession_targets['applies_to_all_fees']);

			$fee_list = false;
			if (!empty($invoice->fee_list)) {
				$fee_list = @unserialize($invoice->fee_list);
				if ($fee_list === false && is_string($invoice->fee_list)) {
					$fee_list = json_decode($invoice->fee_list, true);
				}
			}

			$use_fee_lines = is_array($fee_list) && count($fee_list) > 0;
			if ($use_fee_lines) {
				foreach ($fee_list as $row) {
					if (!is_array($row) || !array_key_exists('amount', $row)) {
						$use_fee_lines = false;
						break;
					}
				}
			}

			$new_amount = null;
			$new_invoice_amount_total = null;
			$new_fee_list_serialized = null;
			$concession_total = 0;
			$concession_applied = false;

			if ($use_fee_lines) {
				$school_fees = WLSM_M_Staff_Accountant::fetch_fees($school_id, false);
				$label_to_id = array();
				$valid_fee_type_ids = array();
				if ($school_fees) {
					foreach ($school_fees as $sf) {
						$valid_fee_type_ids[] = absint($sf->ID);
						$lk = WLSM_M_Staff_Accountant::normalize_fee_label($sf->label);
						if ($lk !== '' && !isset($label_to_id[$lk])) {
							$label_to_id[$lk] = absint($sf->ID);
						}
					}
				}
				$valid_fee_type_ids = array_values(array_unique(array_filter($valid_fee_type_ids)));

				$resolved = array();
				foreach ($fee_list as $fee) {
					$original = isset($fee['amount']) ? (float) $fee['amount'] : 0;
					$fee_discount_applied = isset($fee['discount_applied']) ? (float) $fee['discount_applied'] : 0;
					$fid = 0;
					$candidate_ids = array();
					if (!empty($fee['fee_type_id'])) {
						$candidate_ids[] = absint($fee['fee_type_id']);
					}
					if (!empty($fee['id'])) {
						$candidate_ids[] = absint($fee['id']);
					}
					foreach ($candidate_ids as $candidate_id) {
						if ($candidate_id > 0 && in_array($candidate_id, $valid_fee_type_ids, true)) {
							$fid = $candidate_id;
							break;
						}
					}
					// Older invoices may carry class-fee IDs; resolve by label in that case.
					$fee_label = '';
					if (!empty($fee['label'])) {
						$fee_label = $fee['label'];
					} elseif (!empty($fee['fee_label'])) {
						$fee_label = $fee['fee_label'];
					}
					if ($fid < 1 && $fee_label !== '') {
						$lk = WLSM_M_Staff_Accountant::normalize_fee_label($fee_label);
						if (isset($label_to_id[$lk])) {
							$fid = $label_to_id[$lk];
						}
					}
					$resolved[] = array(
						'fee' => $fee,
						'original' => $original,
						'fee_discount_applied' => $fee_discount_applied,
						'fee_type_id' => $fid,
						'fee_label_key' => $fee_label !== '' ? WLSM_M_Staff_Accountant::normalize_fee_label($fee_label) : '',
					);
				}

				$concession_applicable_total = 0;
				foreach ($resolved as $line) {
					$fid = $line['fee_type_id'];
					$line_label_key = isset($line['fee_label_key']) ? $line['fee_label_key'] : '';
					$line_label = '';
					if ( ! empty( $line['fee']['label'] ) ) {
						$line_label = $line['fee']['label'];
					} elseif ( ! empty( $line['fee']['fee_label'] ) ) {
						$line_label = $line['fee']['fee_label'];
					} elseif ( $line_label_key !== '' ) {
						$line_label = $line_label_key;
					}
					$applicable = $student_concession && $student_concession->status === 'approved'
						&& WLSM_M_Staff_Accountant::fee_line_applies_to_concession( $fid, $line_label, $concession_targets );
					if ($applicable) {
						$concession_applicable_total += $line['original'];
					}
				}

				$new_fee_list = array();
				$total_discounted = 0;
				$total_original = 0;

				foreach ($resolved as $line) {
					$fee = $line['fee'];
					$original = $line['original'];
					$fee_discount_applied = $line['fee_discount_applied'];
					$fid = $line['fee_type_id'];
					$concession_applied_line = 0;

					$line_label_key = isset($line['fee_label_key']) ? $line['fee_label_key'] : '';
					$line_label = '';
					if ( ! empty( $line['fee']['label'] ) ) {
						$line_label = $line['fee']['label'];
					} elseif ( ! empty( $line['fee']['fee_label'] ) ) {
						$line_label = $line['fee']['fee_label'];
					} elseif ( $line_label_key !== '' ) {
						$line_label = $line_label_key;
					}
					$applicable = $student_concession && $student_concession->status === 'approved'
						&& WLSM_M_Staff_Accountant::fee_line_applies_to_concession( $fid, $line_label, $concession_targets );

					if ($applicable) {
						if ($student_concession->concession_type === 'percentage') {
							$concession_applied_line = ($original * (float) $student_concession->percentage_value) / 100;
						} elseif ($student_concession->concession_type === 'fixed_amount' && $concession_applicable_total > 0) {
							$proportion = $original / $concession_applicable_total;
							$concession_applied_line = min((float) $student_concession->fixed_amount * $proportion, $original);
						}
					}

					$concession_total += $concession_applied_line;
					$discounted = max(0, $original - $fee_discount_applied - $concession_applied_line);
					$total_original += $original;
					$total_discounted += $discounted;

					$fee['discounted_amount'] = WLSM_Config::sanitize_money($discounted);
					$fee['concession_applied'] = WLSM_Config::sanitize_money($concession_applied_line);
					if ($fid > 0) {
						$fee['fee_type_id'] = $fid;
					}
					$new_fee_list[] = $fee;
				}

				$new_amount = WLSM_Config::sanitize_money($total_discounted);
				$new_invoice_amount_total = WLSM_Config::sanitize_money($total_original);
				$new_fee_list_serialized = serialize($new_fee_list);
				$concession_applied = ( (float) $concession_total > 0 );
			} else {
				// Invoices without fee line breakdown: adjust payable only (legacy behaviour).
				$concession_total = 0;
				$original_amount = $invoice->invoice_amount_total ?: $invoice->amount;
				$new_amount = $original_amount;
				if ($student_concession && $student_concession->status === 'approved') {
					if ($student_concession->concession_type === 'percentage') {
						$concession_total = ($original_amount * $student_concession->percentage_value) / 100;
					} elseif ($student_concession->concession_type === 'fixed_amount') {
						$concession_total = min($student_concession->fixed_amount, $original_amount);
					}
					$new_amount = $original_amount - $concession_total;
					$concession_applied = ( (float) $concession_total > 0 );
				}
				$new_amount = WLSM_Config::sanitize_money($new_amount);
			}

			$prev_amount = WLSM_Config::sanitize_money($invoice->amount);
			$amount_changed = (string) $new_amount !== (string) $prev_amount;
			$fee_list_changed = $use_fee_lines && (string) $new_fee_list_serialized !== (string) $invoice->fee_list;

			if ($amount_changed || $fee_list_changed) {
				$data = array(
					'amount' => $new_amount,
					'updated_at' => current_time('Y-m-d H:i:s'),
				);
				if ($use_fee_lines) {
					$data['invoice_amount_total'] = $new_invoice_amount_total;
					$data['fee_list'] = $new_fee_list_serialized;
				}

				$success = $wpdb->update(
					WLSM_INVOICES,
					$data,
					array('ID' => $invoice_id)
				);

				if (false === $success) {
					throw new Exception($wpdb->last_error ?: esc_html__('Failed to update invoice amount.', 'school-management'));
				}

				WLSM_M_Staff_Accountant::refresh_invoice_status($invoice_id);

				$buffer = ob_get_clean();
				if (ob_get_length()) {
					ob_end_clean();
				}

				$message = sprintf(
					esc_html__('Invoice amount recalculated successfully. Previous amount: %s, New amount: %s %s', 'school-management'),
					WLSM_Config::get_money_text($invoice->amount),
					WLSM_Config::get_money_text($new_amount),
					$concession_applied ? '<br>' . sprintf(esc_html__('(Concession: %s applied)', 'school-management'), WLSM_Config::get_money_text($concession_total)) : ''
				);

				wp_send_json_success(array(
					'message' => $message,
					'previous_amount' => $invoice->amount,
					'new_amount' => $new_amount,
					'amount_changed' => true
				));
			} else {
				$buffer = ob_get_clean();
				if (ob_get_length()) {
					ob_end_clean();
				}

				wp_send_json_success(array(
					'message' => esc_html__('Invoice amount is already correct. No changes needed.', 'school-management'),
					'amount_changed' => false
				));
			}

		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			if (ob_get_length()) {
				ob_end_clean();
			}
			wp_send_json_error(esc_html($exception->getMessage()));
		}
	}

	/**
	 * Fetch accounting statistics for date range via AJAX
	 */
	public static function fetch_accounting_stats() {
		$current_user = WLSM_M_Role::can(array('view_invoices', 'view_expenses'));

		if (!$current_user) {
			die();
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];
		$current_school = $current_user['school'];

		try {
			global $wpdb;

			if (!wp_verify_nonce($_POST['nonce'], 'fetch-accounting-stats')) {
				die();
			}

			// Get date range from POST parameters
			$start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
			$end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';

			// If dates are empty, use session start and end dates as defaults
			if (empty($start_date) || empty($end_date)) {
				$session = $current_user['session'];
				$session_start_date = new DateTime($session['start_date']);
				$session_end_date = new DateTime($session['end_date']);

				if (empty($start_date)) {
					$start_date = $session_start_date->format('Y-m-d');
				}
				if (empty($end_date)) {
					$end_date = $session_end_date->format('Y-m-d');
				}
			}

			// Ensure dates are in correct format (Y-m-d)
			$start_date = date('Y-m-d', strtotime($start_date));
			$end_date = date('Y-m-d', strtotime($end_date));

			// Initialize stats array
			$stats = array();

			// Calculate stats based on permissions
			if (WLSM_M_Role::check_permission(array('view_invoices'), $current_school['permissions'])) {
				// Total Invoices
				$total_invoices_count = $wpdb->get_var($wpdb->prepare(
					'SELECT COUNT(i.ID) FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					WHERE cs.school_id = %d AND i.date_issued BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				// Paid Invoices
				$invoices_paid_count = $wpdb->get_var($wpdb->prepare(
					'SELECT COUNT(i.ID) FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					WHERE cs.school_id = %d AND i.status = "paid" AND i.date_issued BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				// Unpaid Invoices
				$invoices_unpaid_count = $wpdb->get_var($wpdb->prepare(
					'SELECT COUNT(i.ID) FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					WHERE cs.school_id = %d AND i.status = "unpaid" AND i.date_issued BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				// Partially Paid Invoices
				$invoices_partially_paid_count = $wpdb->get_var($wpdb->prepare(
					'SELECT COUNT(i.ID) FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					WHERE cs.school_id = %d AND i.status = "partially_paid" AND i.date_issued BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				$stats['total_invoices'] = $total_invoices_count;
				$stats['paid_invoices'] = $invoices_paid_count;
				$stats['unpaid_invoices'] = $invoices_unpaid_count;
				$stats['partially_paid_invoices'] = $invoices_partially_paid_count;
			}

			if (WLSM_M_Role::check_permission(array('stats_payments'), $current_school['permissions'])) {
				// Total Payments Count
				$total_payments_count = $wpdb->get_var($wpdb->prepare(
					'SELECT COUNT(p.ID) FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					WHERE p.school_id = %d AND DATE(p.created_at) BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				// Total Payment Received
				$total_payment_received = $wpdb->get_var($wpdb->prepare(
					'SELECT COALESCE(SUM(p.amount), 0) FROM ' . WLSM_PAYMENTS . ' as p
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
					WHERE p.school_id = %d AND DATE(p.created_at) BETWEEN %s AND %s',
					$school_id, $start_date, $end_date
				));

				$stats['total_payments_count'] = $total_payments_count;
				$stats['total_payment_received'] = WLSM_Config::get_money_text($total_payment_received, $school_id);
				$stats['total_payment_received_raw'] = $total_payment_received;
			}

			// Remove permission check - Amount Pending (for invoices issued in date range)
			$invoices_pending_amount = $wpdb->get_var($wpdb->prepare(
				'SELECT COALESCE(SUM(i.amount - COALESCE(paid_amounts.total_paid, 0)), 0)
				FROM ' . WLSM_INVOICES . ' as i
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				LEFT JOIN (
					SELECT invoice_id, SUM(amount) as total_paid
					FROM ' . WLSM_PAYMENTS . '
					GROUP BY invoice_id
				) as paid_amounts ON paid_amounts.invoice_id = i.ID
				WHERE cs.school_id = %d AND i.date_issued BETWEEN %s AND %s
				AND i.status != "paid"',
				$school_id, $start_date, $end_date
			));

			$stats['invoices_pending_amount'] = WLSM_Config::get_money_text($invoices_pending_amount, $school_id);
			$stats['invoices_pending_amount_raw'] = $invoices_pending_amount;

			// Remove permission check - Total Expenses
			$total_expenses_sum = $wpdb->get_var($wpdb->prepare(
				'SELECT COALESCE(SUM(ep.amount), 0) FROM ' . WLSM_EXPENSES . ' as ep
				WHERE ep.school_id = %d AND ep.expense_date BETWEEN %s AND %s',
				$school_id, $start_date, $end_date
			));

			$stats['total_expenses_sum'] = WLSM_Config::get_money_text($total_expenses_sum, $school_id);
			$stats['total_expenses_sum_raw'] = $total_expenses_sum;

			// Remove permission check - Total Income/Donation
			$total_income_sum = $wpdb->get_var($wpdb->prepare(
				'SELECT COALESCE(SUM(im.amount), 0) FROM ' . WLSM_INCOME . ' as im
				WHERE im.school_id = %d AND im.income_date BETWEEN %s AND %s',
				$school_id, $start_date, $end_date
			));

			$stats['total_income_sum'] = WLSM_Config::get_money_text($total_income_sum, $school_id);
			$stats['total_income_sum_raw'] = $total_income_sum;

			// Daily Payments Total (Today only)
			$today_date = date('Y-m-d');
			$daily_payments_total = $wpdb->get_var($wpdb->prepare(
				'SELECT COALESCE(SUM(p.amount), 0) FROM ' . WLSM_PAYMENTS . ' as p
				JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = p.student_record_id
				WHERE p.school_id = %d AND sr.session_id = %d
				AND DATE(p.created_at) = %s',
				$school_id, $session_id, $today_date
			));

			$stats['daily_payments_total'] = WLSM_Config::get_money_text($daily_payments_total, $school_id);
			$stats['daily_payments_total_raw'] = $daily_payments_total;

			// Daily Expenses Total (Today only)
			$daily_expenses_total = $wpdb->get_var($wpdb->prepare(
				'SELECT COALESCE(SUM(we.amount), 0) FROM ' . WLSM_EXPENSES . ' as we
				WHERE we.school_id = %d AND we.expense_date = %s',
				$school_id, $today_date
			));

			$stats['daily_expenses_total'] = WLSM_Config::get_money_text($daily_expenses_total, $school_id);
			$stats['daily_expenses_total_raw'] = $daily_expenses_total;

			// Previous Session Pending Amount
			$previous_session = WLSM_M_Session::get_pre_session($session_id);
			$previous_session_pending = 0;
			$previous_session_label = 'Not Exists';

			if ($previous_session) {
				$previous_session_id = $previous_session->ID;
				$previous_session_label = $previous_session->label;

				$previous_session_pending_amounts = $wpdb->get_col($wpdb->prepare(
					'SELECT ((i.amount) - COALESCE(SUM(p.amount), 0)) as due
					FROM ' . WLSM_INVOICES . ' as i
					JOIN ' . WLSM_STUDENT_RECORDS . ' as sr ON sr.ID = i.student_record_id
					JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					LEFT OUTER JOIN ' . WLSM_PAYMENTS . ' as p ON p.invoice_id = i.ID
					WHERE cs.school_id = %d AND ss.ID = %d
					AND (i.status = "unpaid" OR i.status = "partially_paid")
					GROUP BY i.ID',
					$school_id, $previous_session_id
				));

				$previous_session_pending = array_sum($previous_session_pending_amounts);
			}

			$stats['previous_session_pending'] = WLSM_Config::get_money_text($previous_session_pending, $school_id);
			$stats['previous_session_pending_raw'] = $previous_session_pending;
			$stats['previous_session_label'] = $previous_session_label;

			// Add date range to response
			$stats['date_range'] = array(
				'start_date' => $start_date,
				'end_date' => $end_date,
				'formatted_start' => date('M j, Y', strtotime($start_date)),
				'formatted_end' => date('M j, Y', strtotime($end_date))
			);

			// Generate HTML for the stats cards - Remove all permission checks
			ob_start();
			?>
			<!-- Invoice Stats - No permission checks -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-file-invoice wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['total_invoices'] ?? 0); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Total Invoices', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-file-invoice wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['paid_invoices'] ?? 0); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Paid Invoices', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-file-invoice wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['unpaid_invoices'] ?? 0); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Unpaid Invoices', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-file-invoice wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['partially_paid_invoices'] ?? 0); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Partially Paid Invoices', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<!-- Payment Stats - No permission checks -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-file-invoice wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['total_payments_count'] ?? 0); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Total Payments', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['total_payment_received'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Payment Received', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<!-- Amount Pending - No permission checks -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['invoices_pending_amount'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Amount Pending', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<!-- Expense Stats - No permission checks -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['total_expenses_sum'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Expense', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<!-- Income/Donation Stats - No permission checks -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['total_income_sum'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Donation', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html($stats['date_range']['formatted_start']); ?> to <?php echo esc_html($stats['date_range']['formatted_end']); ?></small>
					</div>
				</div>
			</div>

			<!-- NEW: Daily Payment Total (Today) -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['daily_payments_total'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Daily Payments Total (Today)', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html(date('M j, Y')); ?></small>
					</div>
				</div>
			</div>

			<!-- NEW: Daily Expense Total (Today) -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['daily_expenses_total'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Daily Expense Total', 'school-management'); ?><br>
						<small class="text-secondary"> - <?php echo esc_html(date('M j, Y')); ?></small>
					</div>
				</div>
			</div>

			<!-- NEW: Previous Session Pending -->
			<div class="col-md-4 col-lg-3">
				<div class="wlsm-stats-block">
					<i class="fas fa-dollar-sign wlsm-stats-icon"></i>
					<div class="wlsm-stats-counter"><?php echo esc_html($stats['previous_session_pending'] ?? WLSM_Config::get_money_text(0, $school_id)); ?></div>
					<div class="wlsm-stats-label">
						<?php esc_html_e('Previous Year Total Pending', 'school-management'); ?><br>
						<small class="text-secondary"> - Session: <?php echo esc_html($stats['previous_session_label'] ?? 'N/A'); ?></small>
					</div>
				</div>
			</div>
			<?php
			$stats['html'] = ob_get_clean();

			wp_send_json_success($stats);

		} catch (Exception $exception) {
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function cleanup_orphaned_fees() {
		$current_user = WLSM_M_Role::can('delete_fees');

		if (!$current_user) {
			wp_send_json_error('Permission denied');
		}

		$school_id = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		if (!wp_verify_nonce($_POST['cleanup-orphaned-fees'], 'cleanup-orphaned-fees')) {
			wp_send_json_error('Invalid nonce');
		}

		try {
			ob_start();
			global $wpdb;

			$wpdb->query('BEGIN;');

		// Get orphaned student fees (fees that don't have corresponding fee types)
		// First check if there are any fees in the fees table for this school
		$fees_count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . WLSM_FEES . ' WHERE school_id = %d',
				$school_id
			)
		);

		if ($fees_count == 0) {
			// If no fees exist in the fees table, all student fees are orphaned
			$orphaned_fees = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT sf.ID, sf.label, sf.student_record_id, sr.name as student_name, sr.admission_number 
					FROM ' . WLSM_STUDENT_FEES . ' sf
					JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = sf.student_record_id
					JOIN ' . WLSM_SECTIONS . ' se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' cs ON cs.ID = se.class_school_id
					WHERE cs.school_id = %d',
					$school_id
				)
			);
		} else {
			// If fees exist, find orphaned ones by matching label and class
			$orphaned_fees = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT sf.ID, sf.label, sf.student_record_id, sr.name as student_name, sr.admission_number 
					FROM ' . WLSM_STUDENT_FEES . ' sf
					JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = sf.student_record_id
					JOIN ' . WLSM_SECTIONS . ' se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' cs ON cs.ID = se.class_school_id
					LEFT JOIN ' . WLSM_FEES . ' f ON f.label = sf.label AND f.school_id = %d AND f.class_id = cs.class_id
					WHERE cs.school_id = %d AND f.ID IS NULL',
					$school_id,
					$school_id
				)
			);
		}

			$deleted_count = 0;
			$deleted_fees = array();

			if (!empty($orphaned_fees)) {
				foreach ($orphaned_fees as $orphaned_fee) {
					// Delete the orphaned student fee
					$success = $wpdb->delete(
						WLSM_STUDENT_FEES,
						array('ID' => $orphaned_fee->ID)
					);

					if ($success) {
						$deleted_count++;
						$deleted_fees[] = array(
							'label' => $orphaned_fee->label,
							'student_name' => $orphaned_fee->student_name,
							'admission_number' => $orphaned_fee->admission_number
						);
					}
				}
			}

			$wpdb->query('COMMIT;');

			$buffer = ob_get_clean();
			if (!empty($buffer)) {
				throw new Exception($buffer);
			}

			$message = sprintf(
				esc_html__('Cleanup completed successfully. %d orphaned fee records were removed.', 'school-management'),
				$deleted_count
			);

			wp_send_json_success(array(
				'message' => $message,
				'deleted_count' => $deleted_count,
				'deleted_fees' => $deleted_fees
			));

		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK;');
			$buffer = ob_get_clean();
			// Skip buffer check to avoid false errors from other plugins
			$response = $exception->getMessage();
			wp_send_json_error($response);
		}
	}

	public static function get_orphaned_fees_count() {
		$current_user = WLSM_M_Role::can('view_fees');

		if (!$current_user) {
			wp_send_json_error('Permission denied');
		}

		$school_id = $current_user['school']['id'];

		if (!wp_verify_nonce($_POST['get-orphaned-fees-count'], 'cleanup-orphaned-fees')) {
			wp_send_json_error('Invalid nonce');
		}

		try {
			global $wpdb;

	// First check if there are any fees in the fees table for this school
	$fees_count = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_FEES . ' WHERE school_id = %d',
			$school_id
		)
	);

	if ($fees_count == 0) {
		// If no fees exist in the fees table, all student fees are orphaned
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(sf.ID)
				FROM ' . WLSM_STUDENT_FEES . ' sf
				JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = sf.student_record_id
				JOIN ' . WLSM_SECTIONS . ' se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' cs ON cs.ID = se.class_school_id
				WHERE cs.school_id = %d',
				$school_id
			)
		);
	} else {
		// If fees exist, find orphaned ones by matching label and class
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(sf.ID)
				FROM ' . WLSM_STUDENT_FEES . ' sf
				JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = sf.student_record_id
				JOIN ' . WLSM_SECTIONS . ' se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' cs ON cs.ID = se.class_school_id
				LEFT JOIN ' . WLSM_FEES . ' f ON f.label = sf.label AND f.school_id = %d AND f.class_id = cs.class_id
				WHERE cs.school_id = %d AND f.ID IS NULL',
				$school_id,
				$school_id
			)
		);
	}

			wp_send_json_success(array('count' => intval($count)));

		} catch (Exception $exception) {
			wp_send_json_error($exception->getMessage());
		}
	}

	public static function bulk_search_students_concession() {
		$current_user = WLSM_M_Role::can('view_students_concession');
		if (!$current_user) {
			die();
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			if (!wp_verify_nonce($_POST['nonce'], 'bulk-concession-assignment')) {
				die();
			}

			$search_students_by = isset($_POST['search_students_by']) ? sanitize_text_field($_POST['search_students_by']) : '';
			$search_field   = isset($_POST['search_field']) ? sanitize_text_field($_POST['search_field']) : '';
			$search_keyword = isset($_POST['search_keyword']) ? sanitize_text_field($_POST['search_keyword']) : '';
			$class_id   = isset($_POST['class_id']) ? absint($_POST['class_id']) : 0;
			$section_id = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;

			$errors = array();

			if (!in_array($search_students_by, array('search_by_keyword', 'search_by_class'))) {
				throw new Exception(esc_html__('Please specify search criteria.', 'school-management'));
			}

			if ('search_by_keyword' === $search_students_by) {
				if (!empty($search_field) && empty($search_keyword)) {
					$errors['search_keyword'] = esc_html__('Please enter search keyword.', 'school-management');
				} elseif (!empty($search_keyword) && empty($search_field)) {
					$errors['search_field'] = esc_html__('Please specify search field.', 'school-management');
				}
			} else {
				if (empty($class_id)) {
					$errors['class_id'] = esc_html__('Please select a class.', 'school-management');
				}
			}

			if (count($errors) > 0) {
				wp_send_json_error($errors);
			}

			// Build query to fetch students
			$query = 'SELECT sr.ID, sr.name, sr.admission_number, sr.enrollment_number, sr.roll_number, c.label as class_label, se.label as section_label, sc.concession_type_id, ct.concession_name
				FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SESSIONS . ' as ss ON ss.ID = sr.session_id
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				JOIN ' . WLSM_CLASSES . ' as c ON c.ID = cs.class_id
				LEFT JOIN ' . WLSM_STUDENT_CONCESSION . ' as sc ON sc.student_record_id = sr.ID AND sc.session_id = %d AND sc.school_id = %d
				LEFT JOIN ' . WLSM_CONCESSION_TYPES . ' as ct ON ct.ID = sc.concession_type_id
				WHERE cs.school_id = %d AND ss.ID = %d AND sr.is_active = 1';

			if ('search_by_keyword' === $search_students_by && !empty($search_field) && !empty($search_keyword)) {
				switch ($search_field) {
					case 'name':
						$query .= ' AND sr.name LIKE %s';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%');
						break;
					case 'admission_number':
						$query .= ' AND sr.admission_number LIKE %s';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%');
						break;
					case 'enrollment_number':
						$query .= ' AND sr.enrollment_number LIKE %s';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%');
						break;
					case 'phone':
						$query .= ' AND sr.phone LIKE %s';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%');
						break;
					case 'email':
						$query .= ' AND sr.email LIKE %s';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%');
						break;
					default:
						$query .= ' AND (sr.name LIKE %s OR sr.admission_number LIKE %s OR sr.enrollment_number LIKE %s)';
						$params = array($session_id, $school_id, $school_id, $session_id, '%' . $wpdb->esc_like($search_keyword) . '%', '%' . $wpdb->esc_like($search_keyword) . '%', '%' . $wpdb->esc_like($search_keyword) . '%');
				}
			} else {
				$params = array($session_id, $school_id, $school_id, $session_id);
				if ($class_id) {
					$query .= ' AND cs.class_id = %d';
					$params[] = $class_id;
					if ($section_id) {
						$query .= ' AND se.ID = %d';
						$params[] = $section_id;
					}
				}
			}

			$query .= ' ORDER BY sr.name ASC';

			// Use call_user_func_array to properly pass variable number of parameters to prepare
			$students = $wpdb->get_results(call_user_func_array(array($wpdb, 'prepare'), array_merge(array($query), $params)));

			$data = array();
			foreach ($students as $student) {
				$data[] = array(
					'ID' => $student->ID,
					'name' => $student->name,
					'admission_number' => $student->admission_number,
					'enrollment_number' => $student->enrollment_number,
					'roll_number' => $student->roll_number,
					'class_label' => $student->class_label,
					'section_label' => $student->section_label,
					'current_concession' => $student->concession_name ? $student->concession_name : '-'
				);
			}

			wp_send_json_success($data);
		} catch (Exception $exception) {
			$buffer = ob_get_clean();
			if (!empty($buffer)) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error($response);
		}
	}

	public static function bulk_concession_assignment() {
		$current_user = WLSM_M_Role::can(array('approve_students_concession', 'edit_students_concession'));
		if (!$current_user) {
			wp_send_json_error(esc_html__('You do not have permission to assign concessions.', 'school-management'));
		}

		$school_id  = $current_user['school']['id'];
		$session_id = $current_user['session']['ID'];

		try {
			ob_start();
			global $wpdb;

			if (!wp_verify_nonce($_POST['bulk-concession-assignment'], 'bulk-concession-assignment')) {
				die();
			}

			$concession_type_id = isset($_POST['concession_type_id']) ? absint($_POST['concession_type_id']) : 0;
			$student_ids = isset($_POST['student_ids']) && is_array($_POST['student_ids']) ? array_map('absint', $_POST['student_ids']) : array();
			$remarks = isset($_POST['remarks']) ? sanitize_textarea_field($_POST['remarks']) : '';

			$errors = array();

			if (empty($concession_type_id)) {
				$errors['concession_type_id'] = esc_html__('Please select a concession type.', 'school-management');
			}

			if (empty($student_ids)) {
				$errors['student_ids'] = esc_html__('Please select at least one student.', 'school-management');
			}

			if (count($errors) > 0) {
				wp_send_json_error($errors);
			}

			// Verify concession type exists
			$concession_type = $wpdb->get_row($wpdb->prepare(
				'SELECT * FROM ' . WLSM_CONCESSION_TYPES . ' WHERE ID = %d AND school_id = %d',
				$concession_type_id,
				$school_id
			));

			if (!$concession_type) {
				throw new Exception(esc_html__('Concession type not found.', 'school-management'));
			}

			$wpdb->query('START TRANSACTION');

			$success_count = 0;
			$failed_count = 0;

			// applied_by FK references wlsm_staff.ID, not wp_users.ID
			$applied_by_staff_id = null;
			$current_wp_user_id = get_current_user_id();
			if ($current_wp_user_id) {
				$staff_record = $wpdb->get_row($wpdb->prepare(
					'SELECT ID FROM ' . WLSM_STAFF . ' WHERE school_id = %d AND user_id = %d LIMIT 1',
					$school_id,
					$current_wp_user_id
				));
				if ($staff_record) {
					$applied_by_staff_id = $staff_record->ID;
				}
			}

			foreach ($student_ids as $student_id) {
				// Verify student exists and belongs to school
				$student = $wpdb->get_row($wpdb->prepare(
					'SELECT sr.ID FROM ' . WLSM_STUDENT_RECORDS . ' as sr
					JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
					JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
					WHERE sr.ID = %d AND cs.school_id = %d AND sr.session_id = %d',
					$student_id,
					$school_id,
					$session_id
				));

				if (!$student) {
					$failed_count++;
					continue;
				}

				// Check if student already has a concession for this session
				$existing_concession = $wpdb->get_row($wpdb->prepare(
					'SELECT ID FROM ' . WLSM_STUDENT_CONCESSION . '
					WHERE student_record_id = %d AND session_id = %d AND school_id = %d',
					$student_id,
					$session_id,
					$school_id
				));

				$concession_data = array(
					'student_record_id' => $student_id,
					'concession_type_id' => $concession_type_id,
					'session_id' => $session_id,
					'school_id' => $school_id,
					'applied_by' => $applied_by_staff_id,
					'application_date' => current_time('Y-m-d H:i:s'),
					'status' => 'pending',
					'remarks' => $remarks,
					'updated_at' => current_time('Y-m-d H:i:s')
				);

				if ($existing_concession) {
					// Update existing concession
					$result = $wpdb->update(
						WLSM_STUDENT_CONCESSION,
						$concession_data,
						array('ID' => $existing_concession->ID)
					);
				} else {
					// Insert new concession
					$concession_data['created_at'] = current_time('Y-m-d H:i:s');
					$result = $wpdb->insert(WLSM_STUDENT_CONCESSION, $concession_data);
				}

				if ($result !== false) {
					$success_count++;
				} else {
					$failed_count++;
				}
			}

			$wpdb->query('COMMIT');

			$message = sprintf(
				esc_html__('Concession assigned successfully to %d student(s).', 'school-management'),
				$success_count
			);

			if ($failed_count > 0) {
				$message .= ' ' . sprintf(
					esc_html__('%d student(s) could not be processed.', 'school-management'),
					$failed_count
				);
			}

			wp_send_json_success(array('message' => $message));
		} catch (Exception $exception) {
			$wpdb->query('ROLLBACK');
			$buffer = ob_get_clean();
			if (!empty($buffer)) {
				$response = $buffer;
			} else {
				$response = $exception->getMessage();
			}
			wp_send_json_error($response);
		}
	}

	public static function notify_student_birthdays_daily() {
		global $wpdb;

		if ( ! class_exists( 'WLSM_Notify' ) ) {
			return;
		}

		$today_md = gmdate( 'm-d' );
		$students = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT sr.ID, sr.name, sr.email, sr.phone, cs.school_id FROM ' . WLSM_STUDENT_RECORDS . ' as sr
				JOIN ' . WLSM_SECTIONS . ' as se ON se.ID = sr.section_id
				JOIN ' . WLSM_CLASS_SCHOOL . ' as cs ON cs.ID = se.class_school_id
				WHERE sr.is_active = 1 AND sr.date_of_birth IS NOT NULL AND DATE_FORMAT(sr.date_of_birth, %%m-%%d) = %s',
				$today_md
			)
		);

		foreach ( $students as $student ) {
			WLSM_Notify::notify_generic(
				$student->school_id,
				$student->email,
				$student->phone,
				esc_html__( 'Happy Birthday!', 'school-management' ),
				sprintf( esc_html__( 'Happy birthday, %s! Wishing you a wonderful day from your school.', 'school-management' ), $student->name ),
				$student->name,
				'student_birthday'
			);
		}
	}
}
