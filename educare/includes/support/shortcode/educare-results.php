<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}


function educare_search_form($atts) {
  $row = $error = $msgs = $ajaxRequest = $search_form = $control_data = $control_msgs = null;
	// Get active search form template
	$active_search_form = educare_check_status('search_form_template');

	if (!$active_search_form) {
		if (educare_can_access_comprehensive_filters()) {
			_e('Educare <b>Settings</b> database not found.', 'educare');
		}
		return;
	}

	if ( function_exists( 'educare_maybe_render_class_results_view' ) && educare_maybe_render_class_results_view() ) {
		if ( $ajaxRequest ) {
			die;
		}
		return;
	}
	
	// Check if active search form has custome requred fields
	if (function_exists($active_search_form)) {
		$search_form = $active_search_form('', true);

		if (isset($search_form['control_data']) && !empty($search_form['control_data'])) {
			$control_data = true;
		}

		if (isset($search_form['control_msgs']) && !empty($search_form['control_msgs'])) {
			$control_msgs = true;
		}
	}
	
	// if Ajax request
	if (isset($_POST['form_data'])) {
		$ajaxRequest = true;
		$nonce = sanitize_text_field($_POST['nonce']);
		$action_for = sanitize_text_field($_POST['action_for']);
		// Remove the backslash
		$_POST['form_data'] = stripslashes($_POST['form_data']);
		// parses query strings and sets the parsed values into the $_POST array.
		wp_parse_str($_POST['form_data'], $_POST);
		$_POST['nonce'] = $nonce;
		$_POST[$action_for] = true;
	}

  if (isset($_POST['id']) || isset($_POST['educare_results']) || isset($_POST['educare_certificate'])) {
		// Verify the nonce to ensure the request originated from the expected source
		educare_verify_nonce();
		
    // if request to get result by id
    if (isset($_POST['id'])) {
			// check if users is admin and can manage_options or not. Beacause, only admin can accsess results by ID
			if ( educare_can_access_comprehensive_filters() ) {
				// Get data only for specific ID, like this =>
				// $sql = "SELECT * FROM wp_educare_students WHERE `id`='10'";
				$requred_fields = array(
					'id' => sanitize_text_field( $_POST['id'] )
				);
			} else {
				$error = '<b>Sorry, you are not allowed to access this request.!</b><p>Please search results using this form.</p>';
				$requred_fields = array(
					'id' => ''
				);
			}
    } else {
      // Get data bassed on educare settings, like this =>
      // $sql = "SELECT * FROM wp_educare_students WHERE `Roll_No`='45' AND `Regi_No`='45' AND `Class`='JSS 1' AND `Year`='2022'";
      // in this function {educare_get_requred_fields('results', $_POST)} check educare settings and get all (default) checked field and combine with $_POST data value with all requred fields key
      $requred_fields = educare_get_requred_fields('results', $_POST);

			// Check if active search form has custome requred fields
			if ($search_form) {
				if (isset($search_form['requred_fields']) && !empty($search_form['requred_fields'])) {
					$requred_fields = educare_combine_fields($search_form['requred_fields'], '', $_POST, true);
				}
			}
			
			$re_captcha = educare_check_status('re_captcha');

			// check educare re_captcha status and execute
			if ($re_captcha == 'checked') {
					
				if (isset($_POST['g-recaptcha-response']) and $_POST['g-recaptcha-response'] != "") {
					$secret = educare_check_status('secret_key');
					$verifyResponse = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . $secret . '&response=' . $_POST['g-recaptcha-response']);
					$responseData = json_decode($verifyResponse);
					
					if (! $responseData->success) {
						$error = 'Invalid request!';
					}
					
				} else {
					$error = '<p>Make sure you are not a robot!</p>';

					if ( educare_can_access_comprehensive_filters() and educare_check_status('site_key') == '' ) {
						$error .= '<p>The Google Recaptcha checkbox field is hidden. Please enter/paste your google recaptcha v2 site key at </p><p><a href="'.esc_url( admin_url() ).'/admin.php?page=educare-settings&menu=Security" target="_blank"><code>Educare > Settings > Security > Site Key</code></a></p><p>To ignore these messages, please enter/paste google recaptcha key or disable Google Recaptcha options from educare settings</p><p>Notes: Only admin can view these messages</p>';
					}
				}
			}
    }

		if ($error) {
			// echo educare_show_msg($error, false);
			$msgs = array (
				'msgs' => $error,
				'type' => 'recaptcha',
				'status' => false
			);
		} else {
			// Check if any key value empty or not
			if (educare_is_empty($requred_fields)) {
				// Requred data/fields value is missing
				// echo educare_is_empty($requred_fields);
				$msgs = array (
					'msgs' => educare_is_empty($requred_fields, '', true),
					'type' => 'empty fields',
					'status' => false,
				);
			} else {
				// Requred data/fields value is valid or filled
				// Process data
				global $wpdb;
				$sql = educare_get_sql_new('results', $requred_fields);
				// execute the query and get the first row
				$row = $wpdb->get_row($sql);

				// data found
				if ($row !== null) {
					// data found or Data exists
					// Preview data
					// echo '<pre>';
					// print_r($row);
					// echo '</pre>';

					if ($control_data) {
						$msgs = array (
							'msgs' => 'Success, Data Found!',
							'type' => 'found',
							'data' => $row,
							'status' => true
						);
					} else {
						$access = true;

						if (key_exists('user_pin', $requred_fields)) {
							$studentData = new studentData($row);
							$student_info = $studentData->getStudents();

							$student_pin = $student_info->user_pin;
							$pin_status = $student_info->pin_status;
							$input_pin = sanitize_text_field( $requred_fields['user_pin'] );

							// Verify the password using educare_decrypt_data()
							if ($student_pin && educare_decrypt_data($student_pin) === $input_pin) {
								
								if ($pin_status === 'valid') {
									$access = true;
								} else {
									$access = false;
									$msgs = array (
										'msgs' => 'Pin Expire!',
										'type' => 'pin_expire',
										'data' => $row,
										'status' => false
									);
									
									$row = null;
								}
							} else {
								// return educare_show_msg('Wrong Password', false, false);
								// The password does not match
								// Handle the authentication failure
								$access = false;
								$msgs = array (
									'msgs' => 'Wrong Password!',
									'type' => 'wrong_pass',
									'data' => $row,
									'status' => false
								);
								
								$row = null;
							}
						}

						if ($access) {
							// Get active results card template to show results
							$active_results_card = educare_check_status('results_card_template');
							$active_template = $active_results_card;

							// if request for get certificate
							if (isset($_POST['educare_certificate'])) {
								// Get active certificate template to show certificate
								$active_template = educare_check_status('certificate_template');
								// get active certificate template settings
								if (function_exists($active_template)) {
									$template_data = call_user_func($active_template, null, true);

									// Get template based result system
									if (isset($template_data['prepare_data'])) {
										// Check active result card template function
										if (function_exists($active_results_card)) {
											$row = call_user_func($active_results_card, $row, true);
										}
									}
								}
								
							}
							
							// Check if function exists or not to ingnore php error
							if (function_exists($active_template)) {
								// echo educare_show_msg('Success, Data Found!', true, false);

								ob_start();
								call_user_func($active_template, $row, false, $atts);
								$print_data = ob_get_clean();
								echo wp_kses_post($print_data);

								// Record status
								$msgs = array (
									'msgs' => 'Success, Data Found!',
									'type' => 'found',
									'status' => true
								);
							} else {
								// Show error msgs for admin, when results_card_template function not found
								if (educare_can_access_comprehensive_filters()) {
									// return educare_show_msg('Sorry, Error to load results card template. Your active results card template ('.esc_html($active_template).') is missing. Please, go to educare settings and change your current results card template.', false);
									$msgs = array (
										'msgs' => 'Sorry, Error to load results card template. Your active results card template ('.esc_html($active_template).') is missing. Please, go to educare settings and change your current results card template.',
										'type' => 'template not found',
										'status' => false
									);
								} else {
									// Show error msgs for users
									// return educare_show_msg('Sorry, Error to load data', false);
									$msgs = array (
										'msgs' => 'Sorry, Error to load data',
										'type' => 'template not found',
										'status' => false
									);
								}
							}

							// if request by Ajax
							if ($ajaxRequest) {
								// Close or remove 0 from ajxa response
								die;
							} else {
								return;
							}
						}
					}
					
				} else {
					// Enhanced frontend empty state
					$msgs = array (
						'msgs' => '<div class="educare-frontend-empty-state">
							<div class="empty-state-icon">📊</div>
							<h3>'.__('No Results Found', 'educare').'</h3>
							<p>'.__('We couldn\'t find any results matching your search criteria. Please check the following:', 'educare').'</p>
							<ul>
								<li>'.__('• Verify your Roll Number/Registration Number is correct', 'educare').'</li>
								<li>'.__('• Ensure you\'ve selected the correct Class, Exam, and Year', 'educare').'</li>
								<li>'.__('• Check if results have been published for this exam', 'educare').'</li>
								<li>'.__('• Contact your school administration if you believe this is an error', 'educare').'</li>
							</ul>
							<div class="empty-state-help">
								<p><strong>'.__('Need Help?', 'educare').'</strong></p>
								<p>'.__('If you continue to have issues, please contact your school administration or check with your class teacher.', 'educare').'</p>
							</div>
						</div>',
						'type' => 'not found',
						'status' => true
					);
				}
			}
		}
  }
	
	// Add CSS for frontend empty state
	if (isset($msgs['type']) && $msgs['type'] == 'not found') {
		echo "<style>
		.educare-frontend-empty-state {
			text-align: center;
			padding: 40px 20px;
			background: #f8f9fa;
			border-radius: 12px;
			margin: 30px 0;
			border: 2px dashed #dee2e6;
			max-width: 600px;
			margin-left: auto;
			margin-right: auto;
		}
		.educare-frontend-empty-state .empty-state-icon {
			font-size: 64px;
			margin-bottom: 20px;
			opacity: 0.7;
		}
		.educare-frontend-empty-state h3 {
			color: #495057;
			margin: 0 0 15px 0;
			font-size: 28px;
			font-weight: 600;
		}
		.educare-frontend-empty-state p {
			color: #6c757d;
			margin: 0 0 20px 0;
			font-size: 16px;
			line-height: 1.6;
		}
		.educare-frontend-empty-state ul {
			text-align: left;
			max-width: 450px;
			margin: 0 auto 25px auto;
			color: #495057;
			line-height: 1.7;
			padding-left: 20px;
		}
		.educare-frontend-empty-state li {
			margin-bottom: 10px;
			font-size: 15px;
		}
		.educare-frontend-empty-state .empty-state-help {
			background: #e9ecef;
			padding: 20px;
			border-radius: 8px;
			margin-top: 25px;
		}
		.educare-frontend-empty-state .empty-state-help p {
			margin: 0 0 10px 0;
			color: #495057;
		}
		.educare-frontend-empty-state .empty-state-help p:last-child {
			margin-bottom: 0;
			font-size: 14px;
			color: #6c757d;
		}
		</style>";
	}

	// echo '<pre>';
	// print_r($msgs);
	// echo '</pre>';

	// Search Form
	if ($control_data) {
		echo $active_search_form($msgs, false, $atts);
	} else {
		if ($row === null) {
			// Show msgs
			if (isset($msgs['msgs'])) {
				if (!$control_msgs) {
					echo educare_show_msg($msgs['msgs'], $msgs['status'], false);
				}
			}

			// Show form for search the result
			// Check if function exists or not to ingnore php error
			if (function_exists($active_search_form)) {
				echo $active_search_form($msgs, false, $atts);
			} else {
				// Show error msgs for admin
				if (educare_can_access_comprehensive_filters()) {
					return educare_show_msg('Sorry, Error to load search form template. Your active search form template ('.esc_html($active_search_form).') is missing. Please, go to educare <a href="'.esc_url( admin_url() ).'/admin.php?page=educare-settings&menu=Search_Form" target="_blank"><code>Educare > Settings > Search Form > Site Key</code></a> and change your current search form template.', false, false);
				} else {
					// Show error msgs for users
					return educare_show_msg('Sorry, Error to load data', false, false);
				}
			}
		}
	}

	// if request by Ajax
	if ($ajaxRequest) {
		// Close or remove 0 from ajxa response
		die;
	}
}



/**
 * ### Front end educare results system
 * 
 * Usage =>
 * in WordPress Editor: [educare_results]
 * in PHP files: do_shortcode( '[educare_results]' );
 * 
 * @since 1.0.0
 * @last-update 1.4.2
 * 
 * @return mixed
 */
function educare_results_form($atts) {
	// Extract attributes and their default values
	$atts = shortcode_atts(array(
		'results' => 'true',
		'certificate' => 'false',
	), $atts, 'educare_results');

	// Shortcode attributes not passed through to AJAX functions in wordpres. So, we need to wp_localize_script $atts and pass this thought Ajax
	wp_enqueue_script('educare-shortcode-script', EDUCARE_URL.'assets/js/educare-shortcode.js', array('jquery'), '1.0', false);
	wp_localize_script( 'educare-shortcode-script', 'shortcodeSettings', $atts );

	// Get $atts thought Ajax
	if (isset($_POST['settings']) && is_array($_POST['settings'])) {
    // Escape the values in the $_POST['settings'] array
    $escaped_settings = array_map('sanitize_text_field', $_POST['settings']);
    // Assign the escaped array to the $atts variable
    $atts = $escaped_settings;
	}

	// start output buffering
	ob_start();
	// Main content
	echo '<div id="educareResults">';
	echo educare_search_form($atts);
	echo '</div>';
	// return the output buffer contents
	return ob_get_clean();
}

// Create shortcode for educare results and certificate system
add_shortcode('educare_results', 'educare_results_form' );
add_action('wp_ajax_nopriv_educare_results_form', 'educare_results_form');
add_action('wp_ajax_educare_results_form', 'educare_results_form');


?>