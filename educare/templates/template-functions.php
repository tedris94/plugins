<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

// StudentResult class
require_once(EDUCARE_TEMP.'student-result-class.php');
// Educare all default search form template list
require_once(EDUCARE_TEMP.'educare-default-search-form.php');
// Educare all default profiles template list
require_once(EDUCARE_TEMP.'educare-default-profiles.php');
// Educare all default results card template list
require_once(EDUCARE_TEMP.'educare-default-results-card.php');
// Educare all default results card template list
require_once(EDUCARE_TEMP.'educare-default-certificate.php');
// Educare default edit profiles template
require_once(EDUCARE_TEMP.'educare-default-edit-profiles.php');

require_once(EDUCARE_ADMIN.'menu.php');
// Educare supported script for front-end 
require_once(EDUCARE_INC.'support/educare-themes.php');
// Educare roles and capabilities
require_once(EDUCARE_INC.'support/educare-roles.php');
// Educare grading systems fuctionality
require_once(EDUCARE_INC.'support/grading-systems.php');
// Educare results system (front view)
require_once(EDUCARE_INC.'support/results-systems.php');
// Educare profiles shortcode functionality
require_once(EDUCARE_INC.'support/shortcode/educare-profiles.php');
// Educare results and certificate shortcode functionality
require_once(EDUCARE_INC.'support/shortcode/educare-results.php');
// Educare Event Calender Class
require_once(EDUCARE_INC.'support/educare_event_calendar_class.php');
// Educare template list. Custom results card and this functinality
require_once(EDUCARE_TEMP.'template-functions.php');

// Begin educare template functionality


/**
 * Get template data for results card.
 * usage:
 * print_r(educare_get_template_data('fields'));	
 * 
 * @param string|null $key Optional. The specific key for template data retrieval.
 * @param bool $all Optional. Whether to retrieve all template data or only checked data.
 * @return mixed|array|null The retrieved template data based on the specified key and options.
 */
function educare_get_template_data($key = null, $all = true) {
	// Get the default template data
	$default_template = educare_default_results_card('', true);

	// Get the active/current template
	$active_template = educare_check_status('results_card_template');

	// Check if the active template function exists
	if ($active_template && function_exists($active_template)) {
		$template_data = $active_template('', true);

		$card_field = educare_check_status('results_card');
		$card_field = json_decode(json_encode($card_field), true);

		if (isset($card_field['template'][$active_template])) {
			$template_data['fields'] = $card_field['template'][$active_template];
		} else {
			$template_data = $active_template('', true);
		}
	} else {
		// If the active template function doesn't exist, use data from the default template
		$template_data = $default_template;
	}

	$new_template_data = array();

	if ($key) {
		// Retrieve specific key data/value
		if (key_exists($key, $template_data)) {
			$new_template_data = $template_data[$key];
	} else {
			// If the key doesn't exist in the active template, check the default template
			if (key_exists($key, $default_template)) {
				$new_template_data = $default_template[$key];
			}
		}
	} else {
		// Return all data
		$new_template_data = $template_data;
	}

	// Filter template data.
	$new_template_data = apply_filters( 'educare_filter_card_template', $new_template_data );

	if ($all) {
		return $new_template_data;
	} else {
		$checked_data = array();

		if ($new_template_data) {
			// Filter out data with status 'checked'
			foreach ($new_template_data as $key => $value) {
				if ($value['status'] == 'checked') {
					$checked_data[$key] = $value;
				}
			}
		}

		return $checked_data;
	}
}



/**
 * ### Get specific class or Group wise subject
 * Usage example: educare_get_options_for_subject('Class 6', 'Group');
 * Note: Return all data if $class_name is empty.
 * 
 * usage: 
 * print_r(educare_get_data('Year'));
 * 
 * @since 1.4.2
 * @last-update 1.4.2
 * @param string $class_name				For specific class or group subject
 * @param string $data_for					Select database (Class or Group);
 * 
 * @return array
 */
 function educare_get_data($data_for = 'Class', $class_name = false) {
	global $wpdb;
	$table = $wpdb->prefix.EDUCARE_PREFIX.'settings';
	
	$results = $wpdb->get_results(
		$wpdb->prepare("SELECT * FROM $table WHERE list = %s", $data_for)
	);
	
	if ($results) {
		foreach ( $results as $print ) {
			$data = $print->data;
			$data = json_decode($data, true);

			if ($class_name) {
				$subject_list = array();

				if (key_exists($class_name, $data)) {
					foreach ($data[$class_name] as $subject) {
						$subject_list[] = $subject;
					}

					return $subject_list;
				} else {
					return $subject_list;
				}

			} else {
				$all_calss = array();
				foreach ($data as $class => $sub) {
					if (is_array($sub)) {
						$all_calss[] = $class;
					} else {
						$all_calss[] = $sub;
					}
					
				}
				return $all_calss;
			}

		}
	}
}



/**
 * Output select options based on data retrieved from educare_get_data.
 *
 * usage: 
 * educare_get_option('Year')
 * 
 * @param string $data_for The data key for which options are to be retrieved.
 * @param bool $specific_key Optional. If true, retrieve options for a specific key within the data.
 * @return void Outputs HTML select options based on the retrieved data.
 */
function educare_get_option($data_for = 'Class', $specific_key = false) {
	$results = educare_get_data($data_for, $specific_key);
	if ($results) {
    if (isset($_POST['default'][$data_for])) {
      $current_value = sanitize_text_field( $_POST['default'][$data_for] );
    } else {
      $current_value = '';
    }

		foreach ($results as $value) {
			echo '<option value="'.esc_attr( $value ).'" '.selected($current_value, $value, false ).'>'.esc_html( $value ).'</option>';
		}
	} else {
		echo '<option value="">Not found</option>';
	}
}



/**
 * Retrieves data from a specified table in the WordPress database based on provided criteria.
 *
 * @param array $select An associative array containing query criteria:
 *                     - 'table': The table name to retrieve data from.
 *                     - 'row': Optional. The row/column name to filter by.
 *                     - 'value': Optional. The value to match in the specified row.
 *                     - 'data': Optional. The specific column/row to retrieve from each result.
 *                     - 'return_key': Optional. Return an array of keys only without data.
 *                     - 'target_key': Optional. Return a specific key's value from data.
 *                     - 'json_decode': Optional. If true, decode JSON-encoded data.
 *
 * @return mixed|array Returns the retrieved data as an array or a specific value, based on the criteria.
 *                     Returns false if no data is found.
 */
function educare_get_results($select) {
  /*
  // this is an sample table selection key and value
  $select = array (
		'table' => 'settings',     	// SELECT * FROM $select
		'row' => 'list',           	// WHERE $row (need to compare with value)
		'value' => 'Class',       	// WHERE $row equal to $value ($row='$value')
		'data' => 'data',          	// if found results print specific key/row (data) value
		'return_key' => false,			// Return key only without data
		'target_key' => 'Class 6',	// Return specific key value. ignore 'return_key' or set 'return_key' => false when target specific key for return data
	);
  */

  // table name is requred otherwise return
  if (!isset($select['table'])) return false;
  // All optional key and value
	isset($select['get_results']) ? : $select['get_results'] = 'get_results';
  // WHERE to select (WHERE $row='$value')
  isset($select['row']) ? : $select['row'] = '';
  // WHERE row equal to value (WHERE $row='$value')
  isset($select['value']) ? : $select['value'] = '';
  // if found results print specific key (data)
  isset($select['data']) ? : $select['data'] = '';
	// return key only
	isset($select['return_key']) ? : $select['return_key'] = '';
	// id data found target specific key for getting value
	isset($select['target_key']) ? : $select['target_key'] = '';
  isset($select['json_decode']) ? : $select['json_decode'] = false;
  
  global $wpdb;
  $table = $wpdb->prefix.EDUCARE_PREFIX.$select['table'];
  $row = $select['row'];
	$get_results = $select['get_results'];

  if ($row) {
    $val = $select['value'];
    if ($val) {
      $results = $wpdb->$get_results("SELECT * FROM $table WHERE $row='$val'");
    } else {
      $results = $wpdb->$get_results("SELECT $row FROM $table");
    }
    
  } else {
    $results = $wpdb->$get_results("SELECT * FROM $table");
  }

  if ($results) {
    $data = $select['data'];
    if ($data) {
      foreach ($results as $key => $value) {
        if (json_decode($value->$data)) {
					$data = json_decode($value->$data);

					if ($data) {
						$target = $select['target_key'];
						$return_key = $select['return_key'];

						if ($return_key) {
							$return_key_only = array();
							foreach ($data as $key => $value) {
								$return_key_only[] = $key;
							}

							return $return_key_only;
						}

						if ($target) {
							if (property_exists($data, $target)) {
								return $data->$target;
							} else {
								return false;
							}
						}
						return $data;
					} else {
						return false;
					}
        } else {
          return json_decode($value->$data);
        }
        
      }
    }

    if ($row and !$select['value']) {
      $new_data = array();
      
      foreach ($results as $key => $value) {
				if (property_exists($row,  $value)) {
					$new_data[] = $value->$row;
				}
      }

      return $new_data;
    }

    return $results;

  } else {
    return false;
  }
}



/**
 * Generates an HTML form for searching student or teacher records based on roles.
 *
 * This function generates a search form that allows users to search for student or teacher records
 * based on the specified roles. The form includes input fields and select dropdowns for entering
 * search criteria, such as Name, Roll Number, and Registration Number, and a Search button to submit
 * the search query. The form also includes a security nonce to prevent unauthorized access.
 *
 * @param string $roles The roles for which the search form is being generated. Default is 'results'.
 * @return void Outputs the HTML form for searching student or teacher records.
 */
function educare_get_search_form($roles = 'results') {
	if (isset($_POST['roles'])) {
		$roles = sanitize_text_field( $_POST['roles'] );
	}
	
  ?>
  <div id="educare-form">
		<form id="search-form" class="add_results" method="post" action="">
			<div class="content">
				<input type="hidden" name="roles" value="<?php echo esc_attr($roles) ;?>">

				<?php
				// Student details begin
				$requred = educare_check_status('display');
				$requred_title = educare_requred_data($requred, true);
				$requred_title = educare_roles_wise_filed(array('roles' => $roles, 'fields' => $requred_title));
				$requred_title['auto_fill'] = true;
				unset($requred_title['user_pin']);
				$i = 0;

				foreach ($requred_title as $key => $value) {
					if($key == 'Name' || $key == 'Roll_No' || $key == 'Regi_No') {
						$field_value = '';

						if ($roles != 'teachers' and $key == 'Name') continue;

						if (isset($_POST['default'])) {
							if (key_exists($key, $_POST['default'])) {
								$field_value  = sanitize_text_field( $_POST['default'][$key] );
							}
						}
						
						echo '<p>'.esc_html__($value, 'educare').':</p>';
						echo '<input type="text" name="default['.esc_attr($key).']" value="'.esc_attr($field_value).'" placeholder="'.sprintf(__('Enter %s', 'educare'), esc_attr__($value, 'educare')).'">';
					} else {
						$i++;
						if($i % 2 == 1) {
							echo '<div class="select">';
						}

						if ($key == 'auto_fill') {
							echo '<input type="submit" name="search" value="'.__('Search', 'educare').'" class="educare_button flex-end crud-forms"></input>';
						} else {
							echo '<div>';
							echo '<p>'.esc_html__($value, 'educare').':</p>';
							echo '<select id="'.esc_attr($key).'" name="default['.esc_attr($key).']">';
							educare_get_option($key);
							echo '</select>';
							echo '</div>';
						}

						if($i % 2 == 0) {
							echo '</div>';
						}
					}
				}

				if($i % 2 == 1) {
					echo '</div>';
				}
			echo '</div>';

			// Security nonce for this form.
			$nonce = wp_create_nonce( 'educare_crud_data' );
			echo '<input type="hidden" name="crud_data_nonce" value="'.esc_attr($nonce).'">';

    echo '</form>';
  echo '</div>';
}



/**
 * Adjusts and filters fields based on the specified roles.
 *
 * This function adjusts and filters the fields to be displayed in forms based on the specified roles.
 * It takes an array of data as input, which includes the roles, fields, additional fields, and an option
 * to ignore certain fields. It processes the data and returns an array of filtered and adjusted fields
 * based on the specified roles, ensuring that certain fields are ignored or added based on the role type.
 *
 * @param array $data An array containing roles, fields, additional fields, and ignore option.
 * @return array An array of adjusted and filtered fields based on the specified roles.
 */
function educare_roles_wise_filed($data) {
	isset($data['roles']) ? : $data['roles'] = null;
	isset($data['fields']) ? : $data['fields'] = array();
	isset($data['add_fields']) ? : $data['add_fields'] = array();
	isset($data['get_ignore']) ? : $data['get_ignore'] = false;
	// $roles, $fields, $add_fields = null

	if ($data['roles']) {
		// For add field
		$data['add_fields'] = array();

		// for ingnore fields
		if ($data['roles'] == 'students') {
			$ignore = array(
				'Exam',
				'Group',
				'Results',
				'GPA',
				'auto_fill',
				// 'user_pin'
			);
		} elseif ($data['roles'] == 'teachers') {
			$ignore = array(
				'Roll_No',
				'Regi_No',
				'Class',
				'Group',
				'Exam',
				'Year',
				'Results',
				'GPA',
				'auto_fill',
				'user_pin'
			);
		} elseif ($data['roles'] == 'marks') {
			$ignore = array(
				'Name',
				'Roll_No',
				'Regi_No',
				'Results',
				'GPA',
				'auto_fill',
				'user_pin'
			);
		} else {
			// if results. because our forms build for results system
			$ignore = array(
				'Group',
				// 'user_pin'
			);
		}

		if ($data['get_ignore']) {
			return $ignore;
		}
		
		if ($ignore) {
			foreach ($ignore as $value) {
				if (key_exists($value, $data['fields'])) {
					unset($data['fields'][$value]);
				}
			}
		}

		if ($data['add_fields']) {
			foreach ($data['add_fields'] as $key => $value) {
				$data['fields'][$key] = $value;
			}
		}

		if (!current_user_can( 'administrator' )) {
			$user_school = get_user_meta(get_current_user_id(), 'School', true);
			if ($user_school) {
				unset($data['fields']['School']);
			}
		}

		return $data['fields'];
	}
}



/**
 * Generates and displays extra fields based on settings data.
 *
 * usage: 
 * educare_get_extra_field();
 * 
 * This function retrieves and processes extra field details from the database settings and generates
 * corresponding input fields in the form. It first queries the database for extra field details,
 * such as the field type and display name. Then, it dynamically generates HTML input fields based on
 * the retrieved details, allowing users to input additional information.
 * 
 * @param str $roles check if data for teachers or students
 *
 * @return void
 */
function educare_get_extra_field($roles) {
	$select = array (
		'table' => 'settings',     // SELECT * FROM $select
		'row' => 'list',           // WHERE $row (need to compare with value)
		'value' => 'Extra_field',  // WHERE $row equal to $value ($row='$value')
		'data' => 'data',          // if found results print specific key/row (data) value
	);

	$results = educare_get_results($select);

	if ($results) {
		foreach ($results as $details) {
			// show specific data only based on roles
			$data_for = educare_sanitize_array( $details->for );

			if ($roles == 'results') {
				$roles = 'students';
			}

			if (in_array($roles, $data_for) || !$data_for) {
				$display = sanitize_text_field( $details->title );
				$name = str_replace(' ', '_', $display);
				$type = sanitize_text_field( $details->type );

				// These are rendered in a dedicated compact block in results Add/Edit form.
				if ($roles === 'results' && in_array($name, array('Date_of_Birth', 'Days_School_Opened', 'Days_Present', 'Resumption_Date'), true)) {
					continue;
				}

				// Check for existing values in Others, Details, and default arrays
				// to preserve all data when editing. Check in priority order:
				// 1. Others (bulk operations save here)
				// 2. Details (JSON field for student details)
				// 3. default (direct database columns like Date_of_Birth)
				$value = '';
				if (isset($_POST['Others'][$name])) {
					$value = sanitize_text_field( $_POST['Others'][$name] );
				} elseif (isset($_POST['Details'][$name])) {
					$value = sanitize_text_field( $_POST['Details'][$name] );
				} elseif (isset($_POST['default'][$name])) {
					$value = sanitize_text_field( $_POST['default'][$name] );
				}
				
				// Backward compatibility: Check for old field name variations
				// "School Fees for Next Term" may have been stored as "School_Fees_Next_Term"
				if ($value === '' && $name === 'School_Fees_for_Next_Term') {
					if (isset($_POST['Others']['School_Fees_Next_Term'])) {
						$value = sanitize_text_field( $_POST['Others']['School_Fees_Next_Term'] );
					}
				}
				
				// Convert date format for HTML5 date inputs
				// HTML5 date inputs require YYYY-MM-DD format
				// But data may be stored in DD/MM/YYYY or other formats
				if ($type === 'date' && !empty($value)) {
					// Try to parse various date formats and convert to YYYY-MM-DD
					$date_formats = array('d/m/Y', 'd-m-Y', 'Y-m-d', 'Y/m/d', 'm/d/Y', 'm-d-Y');
					foreach ($date_formats as $format) {
						$date_obj = DateTime::createFromFormat($format, $value);
						if ($date_obj && $date_obj->format($format) === $value) {
							// Successfully parsed, convert to HTML5 format
							$value = $date_obj->format('Y-m-d');
							break;
						}
					}
				}

				echo '
				<div class="wrap-input">
					<span class="input-for">'.esc_html__($display, 'educare').':</span>
					<label for="'.esc_attr($display).'" class="labels" id="'.esc_attr($display).'"></label>
					<input type="'.esc_attr($type).'" name="Others['.esc_attr($name).']" class="fields" value="'.esc_attr($value).'" placeholder="'.sprintf(__('Enter %s', 'educare'), esc_attr__($display, 'educare')).'">
					<span class="focus-input"></span>
				</div>';
			}
		}
	} else {
		// No extra fields found
	}
	
}



/**
 * Filters and returns checked data from an array of objects.
 *
 * This function takes an array of objects and filters out the objects based on their status property.
 * It returns a new stdClass object containing the filtered data, either as titles only or complete objects,
 * depending on the specified parameters. The status parameter allows selecting objects with a specific status,
 * such as 'checked'. If title_only is set to true, the function returns an object with only the titles of
 * the filtered objects; otherwise, it returns the complete filtered objects.
 *
 * @param array   $data        An array of objects to filter.
 * @param bool    $title_only  Whether to include only titles in the returned object.
 * @param string  $status      The status value to filter by (e.g., 'checked').
 *
 * @return stdClass A new stdClass object containing the filtered data.
 */
function educare_checked_data($data, $title_only = true, $status = 'checked') {
	$newObject = new stdClass();
	
	foreach ($data as $key => $object) {
    if ($title_only) {
      if ($status == 'all') {
        $newObject->$key =  $object->title;
      } else {
        if (property_exists($object, 'status')) {
          if ($object->status == $status) {
            $newObject->$key =  $object->title;
          }
        }
      }
    } else {
      if (property_exists($object, 'status')) {
        if ($object->status == $status) {
          $newObject->$key =  $object;
        }
      }
    }
	}

	return $newObject;
}



/**
 * Outputs table header cells for a grade sheet based on provided term data.
 *
 * This function generates and outputs table header cells for a grade sheet based on the given term data.
 * The term data should be provided as an associative array, where each key represents a term and its value
 * contains additional information about the term, such as title and subtitle. The front parameter controls
 * whether to display hidden terms when set to false (default), and it's particularly useful when generating
 * grade sheets for display purposes.
 *
 * @param array   $terms  An associative array of term data.
 * @param bool    $front  Whether to display hidden terms (default is false).
 *  @param bool 	$text_domain	for translation
 *
 * @return void Outputs the HTML table header cells for the grade sheet.
 */
function educare_grade_sheet_th($terms, $front = false, $text_domain = null) {
	if (!$text_domain) {
		$text_domain = 'educare';
	}

	foreach ($terms as $term => $termInfo) {
		if ($term == 'grade_sheet') continue;
		$title = $subtitle = '';
		
		if (key_exists('hide', $termInfo) && $front === true) {
			if ($termInfo['hide'] == 'on') {
				continue;
			}
		}

		if (key_exists('title', $termInfo)) {
			$title = $termInfo['title'];
		}
		
		if (key_exists('subtitle', $termInfo)) {
			$subtitle = $termInfo['subtitle'];
			if ($subtitle) {
				$subtitle = '<small>'.esc_html__($subtitle, $text_domain).'</small>';
			}
		}
		
		echo '<th>'. esc_html__($title, $text_domain) . wp_kses_post( $subtitle ).'</th>';
	}
}



/**
 * Outputs table cells for entering marks data based on provided term and subject information.
 *
 * This function generates and outputs table cells for entering marks data based on the given term and subject information.
 *
 * @param array   $terms      An associative array of term data.
 * @param string  $subArray   The subarray key for organizing the data structure.
 * @param string  $unique     Unique identifier for the data entry.
 * @param string  $subject    The subject for which marks are being entered.
 *
 * @return void Outputs the HTML table cells for entering marks data.
 */
function educare_get_marks_input($terms, $subArray, $unique, $subject) {

    // Helper to get the posted subject bucket, matching keys like "B5: Mathematics" to "Mathematics"
    $get_subject_bucket = function($subArray, $unique, $subject) {
        if (isset($_POST[$subArray][$unique][$subject]) && is_array($_POST[$subArray][$unique][$subject])) {
            return $_POST[$subArray][$unique][$subject];
        }
        if (isset($_POST[$subArray][$unique]) && is_array($_POST[$subArray][$unique])) {
            foreach ($_POST[$subArray][$unique] as $key => $bucket) {
                if (function_exists('educare_subject_keys_match') && educare_subject_keys_match($key, $subject)) {
                    if (is_array($bucket)) {
                        return $bucket;
                    }
                }
            }
        }
        return array();
    };

    $subjectBucket = $get_subject_bucket($subArray, $unique, $subject);
    
    // COMPLETE ACCESS CONTROL: Check if user can edit this class
    $can_edit_class = false;
    if (
        current_user_can('manage_options') ||
        current_user_can('educare_admin') ||
        current_user_can('educare_class_admin') ||
        current_user_can('edit_educare_students') ||
        current_user_can('edit_educare_results')
    ) {
        // Admin-level and explicit editors can edit all classes here.
        $can_edit_class = true;
    } else {
        // Check if user is assigned to this class (same rules as mark-sheet / class filter UI).
        $current_user = wp_get_current_user();
        $current_class = '';

        if (isset($_POST['Class']) && $_POST['Class'] !== '') {
            $current_class = sanitize_text_field(wp_unslash($_POST['Class']));
        } elseif (isset($_POST['default']['Class']) && $_POST['default']['Class'] !== '') {
            $current_class = sanitize_text_field(wp_unslash($_POST['default']['Class']));
        } elseif (isset($_GET['Class']) && $_GET['Class'] !== '') {
            // Admin mark sheet / filters use method="get"; Class is not in $_POST while viewing the grid.
            $current_class = sanitize_text_field(wp_unslash($_GET['Class']));
        }

        if ($current_class !== '' && function_exists('educare_get_user_accessible_classes')) {
            $accessible = educare_get_user_accessible_classes($current_user->ID);
            $norm = static function ($s) {
                return strtolower(trim((string) $s));
            };
            $want = $norm($current_class);
            foreach ((array) $accessible as $ac) {
                if ($norm($ac) === $want) {
                    $can_edit_class = true;
                    break;
                }
            }
        }
    }
    
    // If user cannot edit this class, show disabled fields with notice
    if (!$can_edit_class && !current_user_can('manage_options')) {
        echo '<td colspan="' . (count($terms) + 1) . '" style="text-align: center; background-color: #f9f9f9; color: #666;">';
        echo '<div style="padding: 20px;">';
        echo '<strong>⚠️ Access Restricted</strong><br>';
        echo 'You can only edit data for classes you are assigned to.<br>';
        echo '<small>Contact an administrator to assign you to the appropriate class.</small>';
        echo '</div>';
        echo '</td>';
        return;
    }

    foreach ($terms as $term => $termInfo) {
		// hide field based on fields settings
		if (key_exists('hide', $termInfo)) {
			if ($termInfo['hide'] == 'on') {
				continue;
			}
		}

		echo '<td>';

        if (isset($subjectBucket[$term])) {
            $value = sanitize_text_field( $subjectBucket[$term] );
        } else {
            $value = '';
        }
		
		// Show auto status
		if ($termInfo['auto'] == 'on') {
			$auto = 'Auto';

            if ($term == 'gpa' or $term == 'grade') {
                if ($termInfo['auto'] == 'on') {
                    $marks_value = '';
                    if (isset($subjectBucket['marks']) && !empty($subjectBucket['marks'])) {
                        $marks_value = $subjectBucket['marks'];
                    }
                    if ($marks_value !== '') {
                        if ($term == 'gpa') {
                            $auto = educare_letter_grade($marks_value, true);
                        } else {
                            $auto = educare_letter_grade($marks_value);
                        }
                    } else {
                        $auto = $auto;
                    }
                }
            }

			echo '<div class="auto-fields">'.wp_kses_post($auto).'</div>';
			echo '<input type="hidden" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']" value="' . $value . '">';
		} else {
			// Select field
			if ($termInfo['type'] == 'select') {
				echo '<select name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']">';
				foreach ($termInfo['value'] as $val) {
					echo '<option value="'.esc_attr($val).'" '.selected( $val, $value, false).'>' . esc_html($val) . '</option>';
				}
				echo '</select>';
			} else {
				$lock_prev = function_exists( 'educare_previous_term_fields_locked' )
					&& educare_previous_term_fields_locked()
					&& function_exists( 'educare_is_previous_term_column_key' )
					&& educare_is_previous_term_column_key( $term );
				$readonly_attr = $lock_prev ? ' readonly' : '';
				$title_attr    = $lock_prev
					? ' title="' . esc_attr__( 'Locked: loaded from previous term results. Disable “Lock Previous-Term Fields” in Educare Settings to edit.', 'educare' ) . '"'
					: '';
				$style_attr    = $lock_prev ? ' style="background:#f3f3f3;cursor:not-allowed;"' : '';
				// Input field — use readonly (not disabled) so values still serialize on save.
				// Number fields accept ABS for absent papers (text + inputmode).
				$input_meta = function_exists( 'educare_mark_input_type_attrs' )
					? educare_mark_input_type_attrs( $termInfo['type'] )
					: array( 'type' => $termInfo['type'], 'attrs' => ( $termInfo['type'] == 'number' ? ' step="any"' : '' ) );
				$display_value = function_exists( 'educare_normalize_mark_value' )
					? educare_normalize_mark_value( $value )
					: $value;
				if ( $display_value === '' && $value !== '' && $value !== null ) {
					$display_value = $value;
				}
				$step_attr = ( $termInfo['type'] == 'number' && $input_meta['type'] === 'number' ) ? ' step="any"' : '';
				$max_attr  = ( ! $lock_prev && function_exists( 'educare_mark_field_max_attrs' ) )
					? educare_mark_field_max_attrs( $termInfo )
					: '';
				echo '<input type="' . esc_attr( $input_meta['type'] ) . '" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']" value="' . esc_attr( $display_value ) . '"' . $step_attr . $input_meta['attrs'] . $max_attr . $readonly_attr . $title_attr . $style_attr . '>';
			}
		}

		echo '</td>';

	}

    if (isset($subjectBucket['optional'])) {
        $value = sanitize_text_field( $subjectBucket['optional'] );
    } else {
        $value = '';
    }

	echo '<td>
	<input type="hidden" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][optional]">
	<input type="checkbox" value="yes" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][optional]" '.checked($value, 'yes', false).'>
	</td>';
}



/**
 * Generates and outputs the HTML table for entering marks data based on provided roles and subjects.
 *
 * This function generates and outputs an HTML table for entering marks data based on the provided roles (e.g., 'results')
 * and subjects. It fetches information about the available terms and subjects, displays relevant table headers, and
 * provides input fields for entering marks. The function also handles the display of optional subject checkboxes.
 *
 * @param string  $roles      The role for which marks data is being entered (e.g., 'results').
 * @param array   $subjects   An array of subjects for which marks are being entered.
 * @param int     $unique     Optional. Unique identifier for the data entry.
 * @param string  $subArray   Optional. The subarray key for organizing the data structure.
 *
 * @return void Outputs the HTML table for entering marks data.
 */
function educare_get_marks_fields($roles, $subjects, $unique = 0, $subArray = 'Subject') {
	// Marks fields bassed on template
	if ($roles == 'results') {
		$terms = educare_get_template_data('fields', false);
	} else {
		$terms = array();
	}

	$results_card = educare_check_status('results_card');
	// getting grade_sheet checked data
	$default_terms = educare_checked_data($results_card->grade_sheet, false);
	$default_terms = json_decode(json_encode($default_terms), true);

	// Show Mark sheet fields
	?>
	<div class="table_container">
		<table class="grade_sheet list">
			<thead>
				<tr>
					<?php
					educare_grade_sheet_th($default_terms);
					educare_grade_sheet_th($terms, true);
					?>

					<th class="optional_sub">
						<div class="action_menu"><i class="dashicons action_button dashicons-info"></i> <menu class="action_link msg"><b>Optional Subject</b><hr>If this student or your results system has an optional subject, then mark this. otherwise ignore it.</menu></div>
					</th>
					<?php
					// Show publish column only if user has permission to publish and we're in marks page context
					if ($roles == 'results' && isset($_POST['Class']) && isset($_POST['Exam']) && isset($_POST['Year'])) {
						$has_publish_permission = current_user_can('manage_options') || 
							current_user_can('educare_admin') || 
							current_user_can('educare_class_admin') || 
							(current_user_can('educare_teachers') && educare_check_status('publish_results_by_teachers') == 'checked') ||
							current_user_can('educare_examadmin');
						
						if ($has_publish_permission) {
							echo '<th>' . __('Publish', 'educare') . '</th>';
						}
					}
					?>
				</tr>
			</thead>
			
			<tbody>
				<?php 
				$serialNo = 1;
				if ($subjects) {
					foreach ($subjects as $subject) {
						echo '<tr>';

						foreach ($default_terms as $term => $termInfo) {
							if ($term == 'grade_sheet') continue;
							if ($term == 'no') echo '<td>' . esc_html($serialNo++) . '</td>';
							if ($term == 'subject') echo '<td>' . esc_html($subject) . '</td>';
	
							if (property_exists($subject, $term)) {
								echo '<td>' . esc_html($subject->$term) . '</td>';
							}
						}

						// echo '<td>' . esc_html($serialNo) . '</td>';
						// echo '<td>' . esc_html($subject) . '</td>';

						educare_get_marks_input($terms, $subArray, $unique, $subject);
						
						// Add publish button column if we're in marks page context and user has permission
						if ($roles == 'results' && isset($_POST['Class']) && isset($_POST['Exam']) && isset($_POST['Year'])) {
							$has_publish_permission = current_user_can('manage_options') || 
								current_user_can('educare_admin') || 
								current_user_can('educare_class_admin') || 
								(current_user_can('educare_teachers') && educare_check_status('publish_results_by_teachers') == 'checked') ||
								current_user_can('educare_examadmin');
							
							if ($has_publish_permission) {
								// Get required variables
								$class_val = isset($_POST['Class']) ? sanitize_text_field($_POST['Class']) : '';
								$exam_val = isset($_POST['Exam']) ? sanitize_text_field($_POST['Exam']) : '';
								$year_val = isset($_POST['Year']) ? sanitize_text_field($_POST['Year']) : '';
								$group_val = isset($_POST['Group']) ? sanitize_text_field($_POST['Group']) : '';
								$student_id = $unique;
								
								// Get student data for roll_no and regi_no
								global $wpdb;
								$educare_students = $wpdb->prefix."educare_students";
								$student = $wpdb->get_row($wpdb->prepare("SELECT Roll_No, Regi_No FROM $educare_students WHERE id=%d", $student_id));
								
								if ($student) {
									$roll_no = $student->Roll_No;
									$regi_no = $student->Regi_No;
									
									// Check if this subject is already published
									$educare_results = $wpdb->prefix."educare_results";
									$is_published = false;
									
									if ($class_val && $exam_val && $year_val) {
										$published_query = $wpdb->prepare(
											"SELECT Subject, Status FROM $educare_results WHERE Roll_No=%s AND Regi_No=%s AND Class=%s AND Exam=%s AND Year=%s AND Status='publish'",
											$roll_no, $regi_no, $class_val, $exam_val, $year_val
										);
										$published_result = $wpdb->get_row($published_query);
										
										if ($published_result) {
											$pub_subjects = json_decode($published_result->Subject, true);
											if (is_array($pub_subjects)) {
												// Normalize subject key for comparison
												$normalizedSubject = function_exists('educare_normalize_subject_key_for_student') 
													? educare_normalize_subject_key_for_student($student_id, $subject)
													: $subject;
												$is_published = isset($pub_subjects[$normalizedSubject]) || isset($pub_subjects[$subject]);
											}
										}
									}
									
									$publish_status = $is_published ? 'published' : 'pending';
									$publish_text = $is_published ? __('Published', 'educare') : __('Publish', 'educare');
									$publish_class = $is_published ? 'educare_button published' : 'educare_button publish-single';
									
									echo '<td class="publish-student-cell">';
									echo '<button type="button" class="' . esc_attr($publish_class) . '" data-student-id="' . esc_attr($student_id) . '" data-roll-no="' . esc_attr($roll_no) . '" data-regi-no="' . esc_attr($regi_no) . '" data-class="' . esc_attr($class_val) . '" data-exam="' . esc_attr($exam_val) . '" data-year="' . esc_attr($year_val) . '" data-subject="' . esc_attr($subject) . '" data-group="' . esc_attr($group_val) . '" data-status="' . esc_attr($publish_status) . '">';
									echo esc_html($publish_text);
									echo '</button>';
									echo '</td>';
								}
							}
						}
						
						/*
						foreach ($terms as $term => $termInfo) { 
							echo '<td>';

							if (isset($_POST[$subArray][$unique][$subject][$term])) {
								$value = sanitize_text_field( $_POST[$subArray][$unique][$subject][$term] );
							} else {
								$value = '';
							}
							
							// Show auto status
							if ($termInfo['auto'] == 'on') {
								$auto = 'Auto';

								if ($term == 'gpa' or $term == 'grade') {
									if ($termInfo['auto'] == 'on') {
										if (isset($_POST[$subArray][$unique][$subject]['marks']) && !empty($_POST[$subArray][$unique][$subject]['marks'])) {
											if ($term == 'gpa') {
												$auto = educare_letter_grade($_POST[$subArray][$unique][$subject]['marks'], true);
											} else {
												$auto = educare_letter_grade($_POST[$subArray][$unique][$subject]['marks']);
											}
										} else {
											$auto = $auto;
										}
									}
								}

								echo '<div class="auto-fields">'.wp_kses_post($auto).'</div>';
								echo '<input type="hidden" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']" value="' . $value . '">';
							} else {
								// Select field
								if ($termInfo['type'] == 'select') {
									echo '<select name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']">';
									foreach ($termInfo['value'] as $val) {
										echo '<option value="'.esc_attr($val).'">' . esc_html($val) . '</option>';
									}
									echo '</select>';
								} else {
									// Input field
									echo '<input type="' . esc_attr($termInfo['type']) . '" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][' . $term . ']" value="' . $value . '">';
								}
							}

							echo '</td>';

						}

						if (isset($_POST[$subArray][$unique][$subject]['optional'])) {
							$value = sanitize_text_field( $_POST[$subArray][$unique][$subject]['optional'] );
						} else {
							$value = '';
						}

						echo '<td>
						<input type="hidden" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][optional]">
						<input type="checkbox" value="yes" name="' . esc_attr($subArray) . '[' . esc_attr($unique) . '][' . esc_attr($subject) . '][optional]" '.checked($value, 'yes', false).'>
						</td>';
						*/

						echo '</tr>';
					}
				} else {
					// Subject not found
					$url = admin_url().'/admin.php?page=educare-management&menu=Class';
					// wen don't need to additon optional field. beacuse $default_terms has 3 incliding grade_sheet!
					$span = count($default_terms) + count($terms);

					echo '<tr><td colspan="'.esc_attr( $span ).'">';
					echo educare_guide_for("Currently, you don't have added any subject in this class. Please add some subject by <a href='".esc_url( $url)."' target='_blank'>Click Here</a> or <a href='#Class'>Change Class</a>. Thanks", '', false);
					echo '</td></tr>';
				}

				// <!-- getting group wise subject list -->
				?>

				<tbody id="Group_list"></tbody>
			</tbody>
		</table>
	</div>
	<?php
}



/**
 * Retrieves and merges the details and grade sheet data of the results card.
 *
 * This function retrieves the details and grade sheet data of the results card from the database and
 * merges them into a single object. It fetches the results card information using the `educare_check_status`
 * function and combines the details and grade sheet data into a single object. The merged results card object
 * is returned for further processing.
 *
 * @return object|null The merged results card data as an object, or null if no data is found.
 */
function educare_get_card_data() {
	$results_card_all = educare_check_status('results_card');
	$results_card_details = $results_card_all->details;
	$results_card_grade_sheet = $results_card_all->grade_sheet;
	$results_card = (object) array_merge((array) $results_card_details, (array) $results_card_grade_sheet);
	return $results_card;
}



/**
 * Displays the subject fields and marks input fields based on the roles and class selection.
 *
 * This function is responsible for rendering the subject fields and marks input fields based on the provided roles
 * and class selection. It dynamically fetches and displays the subject options, marks input fields, and additional
 * controls based on the user's selections. The function also handles the display of error or success messages.
 *
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @param string|null $class_name The selected class name. Defaults to null.
 * @return void
 */
function educare_get_subject_field($roles = 'results', $class_name = null) {
	// if ($print) {
	// 	if (key_exists('default', $print)) {
	// 		if (key_exists('Class', $print['default'])) {
	// 			$class_name = $print['default']['Class'];
	// 		}
	// 	}
	// } else {
	// 	$print = $_POST;
	// }

	// echo '<pre>';	
	// print_r($_POST);	
	// echo '</pre>';
	
	if (key_exists('default', $_POST)) {
		if (key_exists('Class', $_POST['default'])) {
			$class_name = $_POST['default']['Class'];
		}
	}

	if (isset($_POST['default']['id']) or isset($_POST['Subject'][0])) {
		// getting selected class subject
		$subjects = educare_check_settings('Class', $_POST['default']['Class']);

		// getting selected group subject
		if (isset($_POST['default']['Group']) && !empty($_POST['default']['Group'])) {
			// getting selected group subject
			$get_group_sub = educare_check_settings('Group', $_POST['default']['Group']);
			// check if subject exists or not in the subject list '$_POST['Subject'][0]'
			if ($get_group_sub) {
				foreach ($get_group_sub as $sub_name) {
					if (key_exists($sub_name, $_POST['Subject'][0])) {
						$subjects[] =  $sub_name;
					}
				}
			}
		}

		// foreach ($_POST['Subject'] as $key => $value) {
		// 	$subjects[] = $key;
		// }
	} else {
		if ($class_name) {
			// getting class wise subject for specific class name
			$subjects = educare_get_data('Class', $class_name);
		} else {
			// if empty $class_name, then get first class name
			$first_class = educare_get_data('Class');
			$class_name = reset($first_class);
			// Now getting subject baseed on first class
			$subjects = educare_get_data('Class', $class_name);
		}
	}

  // Marge group wise subject
  if (isset($_POST['select_subject'])) {
    $group_sub = $_POST['select_subject'];
    if ($group_sub) {
			$subjects = educare_get_data('Class', $class_name);
      $subjects = array_unique(array_merge($subjects, $group_sub));
    }
  }

	// Define/Get all terms/fields that supported current template
	if (isset($_POST['roles'])) {
		$roles = sanitize_text_field( $_POST['roles'] );
	}

	$failed = educare_check_status('failed');
	$passed = educare_check_status('passed');
	$auto_results = educare_check_status('auto_results');
	$results_card = educare_get_card_data();

	$results_card = educare_requred_data($results_card, true, true);
	$result = $gpa = $Status = '';

	if (isset($_POST['default']['Result'])) {
		$result = sanitize_text_field( $_POST['default']['Result'] );
	}
	if (isset($_POST['default']['GPA'])) {
		$gpa = sanitize_text_field( $_POST['default']['GPA'] );
	}
	if (isset($_POST['default']['Status'])) {
		$Status = sanitize_text_field( $_POST['default']['Status'] );
	}

	if ($roles == 'results') {
		// Auto results guidelines
		if ($auto_results == 'checked') {
			echo educare_guide_for(
				sprintf(
					__(
						"Please <a href='%s' target='_blank'>Disable Auto Results</a> system from Educare settings to manually set <b>%s</b> or <b>%s</b>.",
						'educare'
					),
					esc_url('/wp-admin/admin.php?page=educare-settings&menu=Results_System'),
					esc_html($results_card["result"]),
					esc_html($results_card["gpa"])
				)
			);
		}

		// Show results and GPA fields
		?>
		<div class="select">
			<div>
				<p><?php echo esc_html( $results_card['result'] ) ;?>:</p>
				<select name="default[Result]" class="form-control" <?php disabled( 'checked', $auto_results ) ;?>>
					<option value="Passed" <?php selected( 'Passed', esc_attr($result) ) ;?>><?php echo esc_html( $passed ) ;?></option>
					<option value="Failed" <?php selected( 'Failed', esc_attr($result) ) ;?>><?php echo esc_html( $failed ) ;?></option>
				</select>
			</div>
			
			<div>
				<p><?php echo esc_html( $results_card['gpa'] ) ;?>:</p>
				<input type="number" name="default[GPA]" class="fields" value="<?php echo esc_attr($gpa) ;?>" placeholder="0.00" step="any" <?php disabled( 'checked', $auto_results ) ;?>>
			</div>
		</div>
	<?php
	}
	
	// Show subject guide
	if ($roles == 'results') {
		echo educare_guide_for('add_subject');
	} else {
		echo educare_guide_for(
			sprintf(
				__(
					"Click here to <a href='%s' target='_blank'>Add More Subject</a>.",
					'educare'
				),
				esc_url('/wp-admin/admin.php?page=educare-management&Subject'),
				esc_url('/wp-admin/admin.php?page=educare-settings&menu=Card_Settings')
			)
		);
	}
	
	// Prefill 1st/2nd term 100% columns from educare_results (same Year/session) when empty
	if ( $roles === 'results' && isset( $_POST['default'] ) && is_array( $_POST['default'] ) && function_exists( 'educare_enrich_marks_post_with_prior_term_scores' ) ) {
		$d     = $_POST['default'];
		$class = isset( $d['Class'] ) ? sanitize_text_field( (string) $d['Class'] ) : '';
		$year  = isset( $d['Year'] ) ? sanitize_text_field( (string) $d['Year'] ) : '';
		$exam  = isset( $d['Exam'] ) ? sanitize_text_field( (string) $d['Exam'] ) : '';
		$group = isset( $d['Group'] ) ? sanitize_text_field( (string) $d['Group'] ) : '';
		$roll  = isset( $d['Roll_No'] ) ? sanitize_text_field( (string) $d['Roll_No'] ) : '';
		$regi  = isset( $d['Regi_No'] ) ? sanitize_text_field( (string) $d['Regi_No'] ) : '';
		$name  = isset( $d['Name'] ) ? sanitize_text_field( (string) $d['Name'] ) : '';
		if ( ( $roll === '' || $regi === '' ) && ! empty( $d['id'] ) ) {
			global $wpdb;
			$rid = absint( $d['id'] );
			if ( $rid > 0 ) {
				$res_tbl = $wpdb->prefix . 'educare_results';
				$row     = $wpdb->get_row( $wpdb->prepare( "SELECT Roll_No, Regi_No, Name FROM {$res_tbl} WHERE id = %d", $rid ) );
				if ( $row ) {
					if ( $roll === '' && isset( $row->Roll_No ) ) {
						$roll = sanitize_text_field( (string) $row->Roll_No );
					}
					if ( $regi === '' && isset( $row->Regi_No ) ) {
						$regi = sanitize_text_field( (string) $row->Regi_No );
					}
					if ( $name === '' && isset( $row->Name ) ) {
						$name = sanitize_text_field( (string) $row->Name );
					}
				}
			}
		}
		if ( $roll === '' && $regi !== '' && $class !== '' && function_exists( 'educare_results_resolve_roll_no_for_results_lookup' ) ) {
			$roll = educare_results_resolve_roll_no_for_results_lookup( $roll, $regi, $class );
		}
		// Regi_No (or Name fallback) is enough to find prior rows.
		if ( $year !== '' && $exam !== '' && ( $regi !== '' || $name !== '' ) && ! empty( $subjects ) && is_array( $subjects ) ) {
			if ( ! isset( $_POST['Subject'][0] ) || ! is_array( $_POST['Subject'][0] ) ) {
				$_POST['Subject'][0] = array();
			}
			foreach ( $subjects as $sub_name ) {
				if ( is_string( $sub_name ) && ! isset( $_POST['Subject'][0][ $sub_name ] ) ) {
					$_POST['Subject'][0][ $sub_name ] = array();
				}
			}
			educare_enrich_marks_post_with_prior_term_scores( 'Subject', 0, $class, $year, $exam, $group, $roll, $regi, null, $name );
		}
	}

	// Show Mark sheet fields
	educare_get_marks_fields($roles, $subjects);

	?>

	<!-- display error or success msg -->
	<div id="sub_msgs"></div>
	<!-- Show button for add or edit group wise subject -->
	<div id="add_to_button">
		<div id='edit_add_subject' class='educare_button'>
			<i class='dashicons dashicons-edit'></i>
		</div>
	</div>

	<br>
	<!-- Begin Group -->
	<?php echo educare_guide_for(sprintf(__('Click here to <a href="%s" target="_blank">Add More Group</a>.', 'educare'), '/wp-admin/admin.php?page=educare-management&Group'));?>

	<div class="select">
		<!-- Show All Group -->
		<div>
			<p><?php _e('Select Group', 'educare')?>:</p>
			<select id="Group" name="default[Group]">
				<option value=""><?php _e('None (Default)', 'educare')?></option>
				<?php educare_get_option("Group");?>
			</select>
		</div>

		<div>
			<p><?php _e('Visibility Status', 'educare')?>:</p>
			<select id="publish" name="default[Status]">
				<option value="publish" <?php selected( 'publish', esc_attr($Status) ) ;?>><?php _e('Publish', 'educare')?></option>
				<option value="scheduled" <?php selected( 'scheduled', esc_attr($Status) ) ;?>><?php _e('Scheduled', 'educare')?></option>
			</select>
		</div>
		
	</div>
	
	<?php
}



/**
 * Retrieves the required fields based on user roles and field data.
 *
 * Educare Queary Functions 1. Getting Requred Fields
 * This function retrieves the required fields for a given set of user roles and field data. It filters out any fields
 * marked as ignored for the specified roles and adds additional conditions, such as excluding the 'Name' field for
 * roles other than 'teachers'. The resulting list of required fields is then returned.
 *
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @param array $fields_data An array containing field data for processing.
 * @return array An array containing the required fields based on the specified roles and field data.
 */
function educare_get_requred_fields($roles, $fields_data) {
	$ignore = educare_roles_wise_filed(array('roles' => $roles, 'get_ignore' => true));

	// Requred name field for teachers roles
	if ($roles != 'teachers') {
		array_push($ignore, 'Name');
	}
	
	$requred = educare_check_status('display');
	$requred_fields = educare_combine_fields($requred, $ignore, $fields_data);

	return $requred_fields;
}



/**
 * Get required fields based on roles and optionally return only the values.
 *
 * @param string|array $roles      The roles for which required fields are being fetched.
 * @param bool         $only_value Whether to return only the values or the full array.
 *
 * @return array|string Returns an array of required fields or sanitized values based on the conditions.
 */
function educare_required_fields($roles, $only_value = false) {
  // Get the display status
  $required = educare_check_status('display');

  // Get required data for display
  $required_title = educare_requred_data($required, true);

  // Filter required data based on roles
  $required_title = educare_roles_wise_filed(array('roles' => $roles, 'fields' => $required_title));

  // Get user profile status
  $user_profiles = educare_check_status('user_profiles');

  // If not 'results' role and user profiles are checked, add default user fields
  if ($roles != 'results' && $user_profiles == 'checked') {
    $required_title['user_login'] = 'User Login';
    $required_title['user_email'] = 'User Email';
    $required_title['user_pass'] = 'User Pass';
  }

  // If only returning values, sanitize and return
  if ($only_value) {
    $required_value = array();

    if ($required_title) {
      foreach ($required_title as $value) {
        $required_value[] = sanitize_text_field($value);
      }
    }

    return $required_value;
  }

  // Return the full array of required fields
  return $required_title;
}



/**
 * Generates dynamic SQL query based on provided filters and options.
 *
 * This function generates a dynamic SQL query based on the provided filters and options, such as required fields,
 * sorting criteria, and pagination. It constructs the SQL query using the WordPress $wpdb global object and prepares
 * the query with sanitized values. The resulting SQL query string is returned.
 *
 * @param array $requred_fields An array of required fields and filtering options.
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @return string The dynamically generated SQL query string.
 */




/**
 * Generates dynamic SQL query based on provided filters and options.
 *
 * This function generates a dynamic SQL query based on the provided filters and options, such as required fields,
 * sorting criteria, and pagination. It constructs the SQL query using the WordPress $wpdb global object and prepares
 * the query with sanitized values. The resulting SQL query string is returned.
 *
 * @param array $requred_fields An array of required fields and filtering options.
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @return string The dynamically generated SQL query string.
 */
function educare_dynamic_sql($requred_fields, $roles = 'results') {
	global $wpdb;
	// Define table name to access data
	$table = $wpdb->prefix.EDUCARE_PREFIX.$roles;
	$table_structure = $wpdb->get_results("DESCRIBE $table");
	$table_field = array();
	unset($requred_fields['dashboard'], $requred_fields['profiles_id'], $requred_fields['profiles_for']);

	// Getting table field for dynamically search
	if (!empty($table_structure)) {
		foreach ($table_structure as $column) {
			$table_field[] = $column->Field;
		}
	}

	// echo '<pre>';	
	// print_r($table_field);	
	// echo '</pre>';

	$prepared_values = array();
	$orderby = $limit = '';
	$sql = "WHERE 1=1 ";

	foreach ($requred_fields as $key => $value) {
		if ($key == 'search') {
			$sql .= "AND `id` LIKE '%" . esc_sql( $value ) . "%'";
			// Search form table
			if ($table_field) {
				foreach ($table_field as $field) {
					// Ignnore id. because previously we con it with $sql. Also, we need to ignore $requred_fields key for unique search
					if ($field == 'id' or key_exists($field, $requred_fields)) continue;
					$sql .= "OR `".esc_sql( $field )."` LIKE '%" . esc_sql( $value ) . "%' "; 
				}
			}
			// $sql .= "AND `Name` LIKE '%" . esc_sql( $value ) . "%' ";
			// $sql .= "AND `Name` LIKE '%" . esc_sql( $value ) . "%' OR `Roll_No` LIKE '%" . esc_sql( $value ) . "%' OR `Regi_No` LIKE '%" . esc_sql( $value ) . "%' ";
			// $sql .= "AND `Name` LIKE '%{$value}%' OR `Roll_No` LIKE '%{$value}%' ";
			continue;
		}

	if ($key == 'order_by' or $key == 'order') {
		$order_by_value = isset($requred_fields['order_by']) ? sanitize_text_field($requred_fields['order_by']) : '';
		$order_value = isset($requred_fields['order']) ? strtoupper(sanitize_text_field($requred_fields['order'])) : '';

		if ($order_value !== 'ASC' && $order_value !== 'DESC') {
			$order_value = 'ASC';
		}

		if ($order_by_value !== '') {
			if (empty($table_field) || in_array($order_by_value, $table_field, true)) {
				$orderby = "ORDER BY `$order_by_value` $order_value";
			}
		}
		continue;
	}

		// if ($key == 'order') {
		// 		$order = sanitize_text_field($value);
		// 		continue;
		// }

		if ($key == 'per-page' or $key == 'offset') {
			$limit = (int) sanitize_text_field($requred_fields['per-page']);
			$offset = (int) sanitize_text_field($requred_fields['offset']);
			$limit = "LIMIT $offset, $limit";
			continue;
		}

		// if ($key == 'offset') {
		// 	$offset = (int) $value;
		// 	continue;
		// }

		// Only add field to query if it exists in the table structure
		// This prevents errors when filtering students table with Exam column (which doesn't exist in students table)
		if (!empty($table_field) && !in_array($key, $table_field)) {
			continue; // Skip fields that don't exist in the table
		}

		$sql .= "AND `$key`=%s ";
		$prepared_values[] = sanitize_text_field($value);
	}

	$sql .= "$orderby $limit";
	if ($prepared_values) {
		$sql = $wpdb->prepare($sql, $prepared_values);
	}
	
	return $sql;
}



/**
 * Generates SQL query for fetching data from a specific table based on provided filters.
 *
 * This function generates an SQL query for fetching data from a specific table based on provided filters and options.
 * It constructs the SQL query using the WordPress $wpdb global object and prepares the query with sanitized values.
 * The resulting SQL query string is returned.
 *
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @param array $requred_fields An array of required fields and filtering options.
 * @param bool $crud Whether the query is for CRUD (Create, Read, Update, Delete) operations. Default is false.
 * @return string The dynamically generated SQL query string.
 */
function educare_get_sql_new($roles, $requred_fields, $crud = false) {
	global $wpdb;
	// Define table name
	$table = $roles;
	$table_name = $wpdb->prefix.EDUCARE_PREFIX.$table;

	// Build the SELECT query
	if ($requred_fields) {
		$sql = "SELECT * FROM $table_name WHERE ";
	} else {
		$sql = "SELECT * FROM $table_name ";
	}
	
	$prepared_values = array();

	foreach ($requred_fields as $key => $value) {
		// We need to encrypt the plain text password using wp_hash_password() to match the stored encrypted password in the user_pin field. But  wp_hash_password() generates a different hash each time it's called, even for the same password. In that case, you won't be able to directly compare the encrypted password stored in the database with the hashed password generated by wp_hash_password(). To verify the password, you can use the wp_check_password() function instead.
		if ($key == 'user_pin') {
			continue;
			// $value = wp_check_password($value);
		}

		$sql .= "`$key`=%s AND ";

		$prepared_values[] = $value;
	}

	// Check to ignore specific ID
	if ($crud) {
		if (isset($_POST['id']) && !empty($_POST['id'])) {
			$id = sanitize_text_field( $_POST['id'] );
			$sql .= $wpdb->prepare('id <> %d AND ', $id);
		}
	}
	
	// Remove the last 'AND'
	$sql = rtrim($sql, 'AND ');
	$sql = $wpdb->prepare($sql, $prepared_values);
	return $sql;
}

/**
 * Fill missing result details from prior term results, then students table.
 *
 * Priority:
 * 1) Same student, same class/year, other exam in results table with non-empty Details.
 * 2) Same student in students table (Details JSON) with key mapping.
 *
 * @param array $data Current row data being saved.
 * @return array Enriched details array.
 */
function educare_results_get_enriched_details_for_insert($data) {
	global $wpdb;

	$current_details = array();
	if (isset($_POST['Details']) && is_array($_POST['Details'])) {
		$current_details = $_POST['Details'];
	}

	$required_keys = array(
		'Date_of_Birth',
		"Father's_Name",
		"Mother's_Name",
		"Father's_Phone_No",
		"Mother's_Phone_No",
		'Parent_Email',
	);

	$is_missing = function ($arr, $key) {
		return !isset($arr[$key]) || trim((string) $arr[$key]) === '';
	};

	$has_missing = false;
	foreach ($required_keys as $k) {
		if ($is_missing($current_details, $k)) {
			$has_missing = true;
			break;
		}
	}

	if (!$has_missing) {
		return $current_details;
	}

	$class = isset($data['Class']) ? sanitize_text_field((string) $data['Class']) : '';
	$year = isset($data['Year']) ? sanitize_text_field((string) $data['Year']) : '';
	$exam = isset($data['Exam']) ? sanitize_text_field((string) $data['Exam']) : '';
	$regi_no = isset($data['Regi_No']) ? sanitize_text_field((string) $data['Regi_No']) : '';
	$student_id = isset($data['Student_ID']) ? absint($data['Student_ID']) : 0;
	$user_id = isset($data['user_id']) ? absint($data['user_id']) : 0;

	// 1) Try prior term details from results table (same year/class/student, different exam).
	if ($regi_no !== '' && $class !== '' && $year !== '' && $exam !== '') {
		$results_table = $wpdb->prefix . EDUCARE_PREFIX . 'results';
		$prior = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT Details
				FROM {$results_table}
				WHERE Regi_No = %s
				  AND Class = %s
				  AND Year = %s
				  AND Exam <> %s
				  AND Details <> ''
				ORDER BY id DESC
				LIMIT 1",
				$regi_no,
				$class,
				$year,
				$exam
			)
		);

		if (!empty($prior)) {
			$prior_details = json_decode($prior, true);
			if (is_array($prior_details)) {
				foreach ($required_keys as $k) {
					if ($is_missing($current_details, $k) && isset($prior_details[$k]) && trim((string) $prior_details[$k]) !== '') {
						$current_details[$k] = sanitize_text_field((string) $prior_details[$k]);
					}
				}
			}
		}
	}

	// 2) If still missing, fall back to students.Details with key mapping.
	$still_missing = false;
	foreach ($required_keys as $k) {
		if ($is_missing($current_details, $k)) {
			$still_missing = true;
			break;
		}
	}

	if ($still_missing) {
		$students_table = $wpdb->prefix . EDUCARE_PREFIX . 'students';
		$student_row = null;

		if ($student_id > 0) {
			$student_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT Details FROM {$students_table} WHERE id = %d LIMIT 1",
					$student_id
				)
			);
		}

		if (!$student_row && $regi_no !== '' && $class !== '') {
			$student_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT Details FROM {$students_table} WHERE Regi_No = %s AND Class = %s ORDER BY id DESC LIMIT 1",
					$regi_no,
					$class
				)
			);
		}

		if (!$student_row && $user_id > 0 && $class !== '') {
			$student_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT Details FROM {$students_table} WHERE user_id = %d AND Class = %s ORDER BY id DESC LIMIT 1",
					$user_id,
					$class
				)
			);
		}

		if ($student_row && !empty($student_row->Details)) {
			$student_details = json_decode($student_row->Details, true);
			if (is_array($student_details)) {
				$map = array(
					'Date_of_Birth' => 'Date_of_Birth',
					"Father's_Name" => 'Fathers_Name',
					"Mother's_Name" => 'Mothers_Name',
					"Father's_Phone_No" => 'Mobile_No',
					'Parent_Email' => 'Parent_Email',
				);

				foreach ($map as $result_key => $student_key) {
					if ($is_missing($current_details, $result_key) && isset($student_details[$student_key]) && trim((string) $student_details[$student_key]) !== '') {
						$current_details[$result_key] = sanitize_text_field((string) $student_details[$student_key]);
					}
				}

				// If Mother phone exists in students details, use it.
				if ($is_missing($current_details, "Mother's_Phone_No") && isset($student_details['Mothers_Phone_No']) && trim((string) $student_details['Mothers_Phone_No']) !== '') {
					$current_details["Mother's_Phone_No"] = sanitize_text_field((string) $student_details['Mothers_Phone_No']);
				}
			}
		}
	}

	return $current_details;
}

/**
 * Rebuild student Details JSON during edit/update flow.
 *
 * This helps recover missing Details JSON by combining:
 * 1) Existing stored Details (if any),
 * 2) Explicit Details[...] fields posted from the form,
 * 3) Known student profile keys posted under Others/default fields.
 *
 * @param array $data Current row payload being processed.
 * @return array Rebuilt Details payload.
 */
function educare_students_rebuild_details_for_update($data) {
	$details = array();

	// Start from existing DB value so we do not lose old keys.
	if (isset($data['Details']) && !empty($data['Details'])) {
		$decoded = json_decode($data['Details'], true);
		if (is_array($decoded)) {
			$details = $decoded;
		}
	}

	// Merge explicitly posted Details first (highest confidence).
	if (isset($_POST['Details']) && is_array($_POST['Details'])) {
		foreach ($_POST['Details'] as $k => $v) {
			$key = sanitize_text_field((string) $k);
			$val = sanitize_text_field((string) $v);
			if ($key !== '' && $val !== '') {
				$details[$key] = $val;
			}
		}
	}

	$get_post_value = function($bucket, $keys) {
		if (!isset($_POST[$bucket]) || !is_array($_POST[$bucket])) {
			return '';
		}
		foreach ($keys as $k) {
			if (isset($_POST[$bucket][$k])) {
				$v = sanitize_text_field((string) $_POST[$bucket][$k]);
				if ($v !== '') {
					return $v;
				}
			}
		}
		return '';
	};

	// Canonical Details keys with common aliases seen across imports/forms.
	$key_map = array(
		'Date_of_Birth'      => array('Date_of_Birth', 'DOB'),
		"Father's_Name"      => array("Father's_Name", 'Fathers_Name', 'Father_Name'),
		"Mother's_Name"      => array("Mother's_Name", 'Mothers_Name', 'Mother_Name'),
		"Father's_Phone_No"  => array("Father's_Phone_No", 'Fathers_Phone_No', 'Father_Phone_No'),
		"Mother's_Phone_No"  => array("Mother's_Phone_No", 'Mothers_Phone_No', 'Mother_Phone_No'),
		'Parent_Email'       => array('Parent_Email', 'Guardian_Email', 'Email'),
	);

	foreach ($key_map as $canonical => $aliases) {
		// Extra fields such as Parent Email are posted as Others[...].
		// A newly typed value must replace the stored Details value.
		$value = $get_post_value('Details', $aliases);
		if ($value === '') {
			$value = $get_post_value('Others', $aliases);
		}
		if ($value === '') {
			$value = $get_post_value('default', $aliases);
		}

		if ($value !== '') {
			$details[$canonical] = $value;
		}
	}

	return $details;
}



/**
 * Handles CRUD (Create, Read, Update, Delete) operations for educare data.
 *
 * This function processes the CRUD operations for educare data based on user input from POST requests.
 * It performs various checks, validations, and database operations to insert, update, or delete data records.
 *
 * @param bool $import Whether the function is used for data import. Default is false.
 * @return string|null A status message indicating the result of the CRUD operation or null.
 */
function educare_crud_data_new($import = false) {
	if ($_SERVER["REQUEST_METHOD"] == "POST") {
		$user_school = '';

		if (current_user_can( 'administrator' )) {
			if (isset($_POST['default']['School'])) {
				$user_school = sanitize_text_field($_POST['default']['School']);
			}
		} else {
			$user_school = get_user_meta(get_current_user_id(), 'School', true);
			if ($user_school) {
				$_POST['default']['School'] = sanitize_text_field( $user_school );
			}
		}

		if (isset($_POST['roles'])) {
			$roles = sanitize_text_field( $_POST['roles'] );
		} else {
			// return 'Roles Must be requred';
			$roles = 'results';
		}

		// Define sample data to be inserted
		// $data = array();
		// Define the ID to ignore
		$requred_fields = array();
		$id = $sql = '';
		$user_id = 0;
		
		$educare_email_sync_before = null;

		if (isset($_POST['id']) && !empty($_POST['id'])) {
			global $wpdb;
			$id = sanitize_text_field( $_POST['id'] );
			if ( isset( $_POST['roles'] ) && 'students' === sanitize_text_field( wp_unslash( $_POST['roles'] ) ) && function_exists( 'educare_email_sync_snapshot' ) ) {
				$educare_email_sync_before = educare_email_sync_snapshot( $id );
			}

			$requred_fields = array(
				'id' => $id
			);
			// Get data only for specific ID
			// SELECT * FROM wp_educare_students WHERE `id`='10'
			$sql = educare_get_sql_new($roles, $requred_fields);
			$results = $wpdb->get_row($sql);

			if ($results) {
				$data = json_decode(json_encode($results), true);
				unset($data['id']);
			}
		}
		
		// Process edit action otherwise CRUD
		if (!isset($_POST['edit'])) {
			// Process CRUD actions
			$requred_fields = educare_get_requred_fields($roles, $_POST['default']);
			$user_profiles = '';

			if ($roles != 'results' && !isset($_POST['auto_fill']) && !isset($_POST['search'])) {
				$user_profiles = educare_check_status('user_profiles');

				if ($user_profiles == 'checked') {
					// Get login option to determine which fields are required
					$login_option = isset($_POST['default']['login_option']) ? sanitize_text_field($_POST['default']['login_option']) : '';
					
					// Backward compatibility: if login_option is not set but user_login exists, assume "new user"
					if (empty($login_option) && isset($_POST['default']['user_login']) && !empty($_POST['default']['user_login'])) {
						$login_option = 'new';
					} elseif (empty($login_option)) {
						$login_option = 'disallow';
					}
					
					// Only require user fields based on login option
					if ($login_option == 'new') {
						// New user requires username, email, and password
						$user_data = array (
							'user_login',
							'user_email',
							'user_pass'
						);
						$user_data = educare_combine_fields($user_data, '', $_POST['default'], true);
						$requred_fields = array_merge($requred_fields, $user_data);
					} elseif ($login_option == 'existing') {
						// Existing user only requires existing_username
						// Check if existing_username is provided
						$existing_username = isset($_POST['default']['existing_username']) ? sanitize_text_field($_POST['default']['existing_username']) : '';
						if (empty($existing_username)) {
							// Add to required fields - use a key that will be recognized by educare_is_empty
							// We'll use 'existing_username' but need to make sure it gets the value from POST
							$requred_fields['existing_username'] = $existing_username; // This will be empty, triggering validation
						}
					}
					// For 'disallow', no user fields are required
				}
			}

			// During editing, only process password if explicitly requested
			$is_editing = isset($_POST['id']) || isset($_POST['search']);
			if ($is_editing) {
				unset($requred_fields['user_pass'], $requred_fields['user_pin']);
			}

			if (isset($_POST['auto_fill'])) {
				if (key_exists('user_pin', $requred_fields)) {
					unset($requred_fields['user_pin']);
				}
			}

			// remove user_pin if is results
			if ($roles == 'results') {
				unset($requred_fields['user_pin']);
			}
	
			// Notify when requred data is empty
			if (educare_is_empty($requred_fields)) {
				if ($import) {
					return 'empty';
				} else {
					// Notify Empty requred fields
					echo educare_is_empty($requred_fields);

					if(isset($_POST['search'])) {
						educare_get_search_form();
					}
				}
				
			} else {
				// Requred data is filled or not empty
				// SELECT * FROM wp_educare_students WHERE `Roll_No`='45' AND `Regi_No`='45' AND `Class`='JSS 1' AND `Year`='2022'
				global $wpdb;
				$requred_fields['School'] = $user_school;
				$sql = educare_get_sql_new($roles, $requred_fields, true);
				$results = $wpdb->get_row($sql);
				// get back to real
				unset($requred_fields['School']);
				
				if ($results) {
					$data = json_decode(json_encode($results), true);
					unset($data['id']);
				}
			
				// Procces data
				if (isset($_POST['default']) && !empty($_POST['default'])) {
					if ($roles != 'results') {
						$old_username = $user_id = '';
						$old_email = ''; // Initialize old_email variable
						
						if (isset($data)) {
							$old_username = sanitize_text_field($data['user_login']);
							$old_email = sanitize_text_field($data['user_email']);
							$user_id = sanitize_text_field($data['user_id']);	
						}
					}
					
					// The 'details' POST variable exists and is not empty
					// Fields that should not be stored in database (form-only fields)
					$excluded_fields = array('login_option', 'existing_username');
					
					foreach ($_POST['default'] as $key => $value) {
						// do something with details
						$key = sanitize_text_field( $key );
						
						// Skip form-only fields that shouldn't be stored in database
						if (in_array($key, $excluded_fields)) {
							continue;
						}
						
						// The wp_hash_password() function takes the plain-text password as input and returns the hashed password. 
						if ($key == 'user_pass') {
							// Skip password processing during editing unless explicitly provided
							if ($is_editing && empty($value)) {
								continue;
							}
							if (!$value) {
								continue;
							}
							$value = wp_hash_password($value);

						} elseif ($key == 'user_pin') {
							// Skip pin processing during editing unless explicitly provided
							if ($is_editing && empty($value)) {
								continue;
							}
							if (!$value) {
								continue;
							}
							$value = educare_encrypt_data($value);
						} else {
							$value = sanitize_text_field( $value );
						}
						
						if ($value) {
							$data[$key] = $value;
						}

					}
					
					if (isset($_POST['crud']) && $user_profiles == 'checked' && $roles != 'results') {
						// Get login option (disallow, existing, new)
						// Default to 'new' for backward compatibility if login_option is not set but user_login is provided
						$login_option = isset($_POST['default']['login_option']) ? sanitize_text_field($_POST['default']['login_option']) : '';
						
						// Backward compatibility: if login_option is not set but user_login exists, assume "new user"
						if (empty($login_option) && isset($_POST['default']['user_login']) && !empty($_POST['default']['user_login'])) {
							$login_option = 'new';
						} elseif (empty($login_option)) {
							$login_option = 'disallow';
						}
						
						// Handle Disallow Login option
						if ($login_option == 'disallow') {
							// Disable login on the linked WP user when editing an existing linked profile.
							$target_user_id = 0;
							if (!empty($existing_user_id)) {
								$target_user_id = (int) $existing_user_id;
							} elseif (!empty($data['user_id'])) {
								$target_user_id = (int) $data['user_id'];
							}
							if ($target_user_id <= 0) {
								$target_user_login = '';
								if (!empty($_POST['default']['existing_username'])) {
									$target_user_login = sanitize_text_field($_POST['default']['existing_username']);
								} elseif (!empty($_POST['default']['user_login'])) {
									$target_user_login = sanitize_text_field($_POST['default']['user_login']);
								} elseif (!empty($data['user_login'])) {
									$target_user_login = sanitize_text_field($data['user_login']);
								}

								if (!empty($target_user_login)) {
									$target_user = get_user_by('login', $target_user_login);
									if ($target_user) {
										$target_user_id = (int) $target_user->ID;
									}
								}
							}
							if ($target_user_id <= 0) {
								$target_user_email = '';
								if (!empty($_POST['default']['user_email'])) {
									$target_user_email = sanitize_text_field($_POST['default']['user_email']);
								} elseif (!empty($data['user_email'])) {
									$target_user_email = sanitize_text_field($data['user_email']);
								}

								if (!empty($target_user_email) && is_email($target_user_email)) {
									$target_user = get_user_by('email', $target_user_email);
									if ($target_user) {
										$target_user_id = (int) $target_user->ID;
									}
								}
							}
							if ($target_user_id > 0) {
								update_user_meta($target_user_id, 'educare_login_disabled', '1');
							}

							// Keep linked user identity when available so this status persists on future edits.
							if ($target_user_id > 0) {
								$linked_user = get_user_by('ID', $target_user_id);
								$data['user_id'] = $target_user_id;
								$data['user_login'] = $linked_user ? $linked_user->user_login : (isset($data['user_login']) ? $data['user_login'] : '');
								$data['user_email'] = $linked_user ? $linked_user->user_email : (isset($data['user_email']) ? $data['user_email'] : '');
								$data['user_pass'] = '';
							} else {
								// No linked WP user yet - keep blank credentials.
								$data['user_id'] = '';
								$data['user_login'] = '';
								$data['user_email'] = '';
								$data['user_pass'] = '';
							}
						}
						// Handle Existing User option
						elseif ($login_option == 'existing') {
							$existing_username = isset($_POST['default']['existing_username']) ? sanitize_text_field($_POST['default']['existing_username']) : '';
							
							if (empty($existing_username)) {
								return educare_show_msg('<b>Existing Username is required!</b> Please enter an existing username.', false);
							}
							
							// Find user by username
							$existing_user = get_user_by('login', $existing_username);
							
							if (!$existing_user) {
								return educare_show_msg('<b>User not found!</b> The username "'.esc_html($existing_username).'" does not exist. Please enter a valid existing username.', false);
							}
							
							// Link to existing user
							$data['user_id'] = $existing_user->ID;
							$data['user_login'] = $existing_user->user_login;
							$data['user_email'] = $existing_user->user_email;
							$data['user_pass'] = ''; // Don't store password for existing users
							delete_user_meta($existing_user->ID, 'educare_login_disabled');
							
							// Update user role if needed
							$roles = sanitize_text_field($roles);
							$educare_role = 'educare_'.$roles;
							
							// Check if the role exists, if not use subscriber as fallback
							if (!get_role($educare_role)) {
								$educare_role = 'subscriber';
							}
							
							// Update user role and meta
							$existing_user->set_role($educare_role);
							update_user_meta($existing_user->ID, 'roles', $roles);
						}
						// Handle New User option
						elseif ($login_option == 'new') {
							$new_username = isset($data['user_login']) ? sanitize_text_field($data['user_login']) : '';
							$new_email = isset($data['user_email']) ? sanitize_text_field($data['user_email']) : '';

							if (empty($new_username)) {
								return educare_show_msg('<b>Username is required!</b> Please enter a username.', false);
							}
							
							if (empty($new_email)) {
								return educare_show_msg('<b>Email is required!</b> Please enter a login email.', false);
							}

							$username_exists = username_exists($new_username);
							$email_exists = email_exists($new_email);

							// Ensure old_email is a string to prevent null being passed to email_exists()
							$old_email = $old_email ? $old_email : '';
							
							if ($username_exists && ($username_exists != username_exists($old_username)) && $email_exists && ($email_exists != email_exists($old_email))) {
								// Both username and email exist
								return educare_show_msg('<b>Username</b> and <b>Email</b> already exist.', false);
							} elseif ($username_exists && ($username_exists != username_exists($old_username))) {
								// Username exists
								return educare_show_msg('<b>Username</b> already exists.', false);
							} elseif ($email_exists && ($email_exists != email_exists($old_email))) {
								// Email exists
								return educare_show_msg('<b>Email</b> already exists.', false);
							} elseif (!is_email($new_email)) {
								// The email is not valid.
								return educare_show_msg('<b>Invalid Email.</b> Please enter a valid email address.', false);
							} else {
								$roles = sanitize_text_field($roles);
								$educare_role = 'educare_'.$roles;
								
								// Check if the role exists, if not use subscriber as fallback
								if (!get_role($educare_role)) {
									$educare_role = 'subscriber';
								}
								
								$user_data = array(
									'ID' => $user_id,
									'user_login' => $new_username,
									'user_email' => $new_email,
									'user_nicename' => $new_username,
									'display_name' => sanitize_text_field($data['Name']),
									'role' => $educare_role,
									'meta_input' => array (
										'roles' => $roles
									)
								);

								// Only process password if explicitly provided during editing, or if required for new user
								if (isset($_POST['default']['user_pass']) && !empty($_POST['default']['user_pass'])) {
									$user_data['user_pass'] = $_POST['default']['user_pass'];
								} else {
									// During editing, skip password processing unless explicitly requested
									if ($is_editing) {
										// Don't modify existing password during editing
										unset($user_data['user_pass']);
									} else {
										// For new users, password is required
										if (!isset($data['user_pass']) || empty($data['user_pass'])) {
											// Empty password
											return educare_show_msg('<b>Password should not be empty!</b> Please enter password.', false);
										} else {
											// Set the password from data array
											$user_data['user_pass'] = $data['user_pass'];
										}
									}
								}
								
								if ($user_id) {
									// Update the user
									$crud_user = wp_update_user($user_data);
									// Update user login
									$wpdb->update(
										$wpdb->users,
										['user_login' => $new_username],
										['ID' => $user_id]
									);
								} else {
									// Insert the user
									unset($user_data['ID']);
									
									// For debugging, log the user data being inserted (without password for security)
									if ($import) {
										$debug_data = $user_data;
										unset($debug_data['user_pass']); // Don't log passwords
										error_log('Educare Import - User data: ' . print_r($debug_data, true));
									}
									
									$crud_user = wp_insert_user($user_data);
								}

								if (!is_wp_error($crud_user)) {
									// User created/updated successfully
									$data['user_id'] = $crud_user;
									delete_user_meta((int) $crud_user, 'educare_login_disabled');
								} else {
									if ($import) {
										// For debugging, let's log the actual error
										error_log('Educare Import Error: ' . $crud_user->get_error_message());
										return 'error_creating_user';
									} else {
										return educare_show_msg('Error creating user: ' . $crud_user->get_error_message(), false);
									}
								}
							}
						}
					}
				} else {
					// The 'details' POST variable does not exist or is empty
					// Handle the error or set a default value
					if ($import) {
						return 'empty';
					} else {
						return educare_show_msg('Requred data is missing!');
					}
				}

				if ($roles === 'results' && empty($id)) {
					$_POST['Details'] = educare_results_get_enriched_details_for_insert($data);
				}

				// Rebuild student Details JSON on update so empty/missing Details
				// can be auto-recovered when admin clicks "Update".
				if ($roles === 'students' && !empty($id)) {
					$_POST['Details'] = educare_students_rebuild_details_for_update($data);
				}

				// Preserve existing JSON columns during update when form payload omits them.
				// This prevents accidental data loss (e.g., empty Details/Others/Subject being
				// written while editing from views that do not post all sections).
				if (isset($_POST['Details']) && !empty($_POST['Details'])) {
					$data['Details'] = wp_json_encode($_POST['Details']);
				} elseif (empty($id) && !isset($data['Details'])) {
					// For inserts, ensure column has a safe default.
					$data['Details'] = '';
				}

				if (isset($_POST['Others']) && !empty($_POST['Others'])) {
					$data['Others'] = wp_json_encode($_POST['Others']);
				} elseif (empty($id) && !isset($data['Others'])) {
					$data['Others'] = '';
				}

				if (isset($_POST['Subject'][0]) && !empty($_POST['Subject'][0])) {
					if ( $roles === 'results' && function_exists( 'educare_results_apply_prior_term_enrichment_before_save' ) ) {
						educare_results_apply_prior_term_enrichment_before_save();
					}
					if ( function_exists( 'educare_normalize_subject_marks_map' ) && is_array( $_POST['Subject'][0] ) ) {
						$_POST['Subject'][0] = educare_normalize_subject_marks_map( $_POST['Subject'][0] );
					}
					$data['Subject'] = wp_json_encode($_POST['Subject'][0]);
				} elseif (empty($id) && !isset($data['Subject'])) {
					$data['Subject'] = '';
				}
			}

		}

		// Check is requred data missing or not
		if (educare_is_empty($requred_fields)) {
			// 'No data found for insert'
			// return educare_show_msg('Requred data is missing!', false);
			return;
		}

		global $wpdb;
		// Define table name
		$table = $roles;
		$table_name = $wpdb->prefix.EDUCARE_PREFIX.$table;
		
		// execute the query and get the first row
		if ($sql) {
			$row = $wpdb->get_row($sql);
		} else {
			$row = null;
		}
		
		// if data not found
		if ($row !== null) {
			// data found or Data already exists
			if(isset($_POST['search']) or isset($_POST['edit']) or isset($_POST['auto_fill'])) {
				// Store all data in to post. 
				foreach ($row as $key => $value) {
					if ($key == 'Details' or $key == 'Others' or $key == 'Subject') {
						if ($key == 'Subject') {
							$_POST[$key][0] = json_decode($value, true);
						} else {
							$_POST[$key] = json_decode($value, true);
						}
						
					} else {
						if ($key == 'user_pin') {
							$_POST['default'][$key] = educare_decrypt_data( $value );
						} else {
							$_POST['default'][$key] = sanitize_text_field( $value );
						}
						
					}
				}
				
				// Show forms
				if (!isset($_POST['auto_fill'])) {
					educare_get_forms();
				}
				
				return;
			} else {
				// Data already exists, return error message or do something else
				if ($import) {
					return 'exist';
				} else {
					return educare_show_msg(esc_html( ucfirst($roles) ) . ' already exists', false);
				}
			}

		} else {
			// unique data or not found
			// if request for find results
			if (isset($_POST['search']) or isset($_POST['edit']) or isset($_POST['auto_fill'])) {
				echo educare_show_msg('Data not found', false);

				if (isset($_POST['search'])) {
					educare_get_search_form();
				}
				
				return;
			} else {
				// if request for update or edit
				if ($id) {
					// Define the where condition
					$where = array(
						// replace with the ID of the row to update
						'id' => $id,
					);

					// Perform the update
					if (isset($_POST['delete'])) {
						// Deletion Whitelist + manage_options (shared with All Results / Mark Sheet)
						$current_user = wp_get_current_user();
						$user_login = $current_user->user_login;
						$user_roles = $current_user->roles;

						if ( ! function_exists( 'educare_user_can_delete_records' ) || ! educare_user_can_delete_records() ) {
							$is_whitelisted = function_exists( 'educare_is_user_whitelisted_for_deletion' ) && educare_is_user_whitelisted_for_deletion();
							if ( ! $is_whitelisted ) {
								return educare_show_msg('<b>🚫 DELETION ABSOLUTELY DENIED:</b> User "' . esc_html($user_login) . '" is not authorized to delete ' . esc_html($roles) . '. Only specifically whitelisted administrators can delete records. Current user role: ' . esc_html(implode(', ', $user_roles)) . '. This action has been logged. <a href="' . esc_url(admin_url('admin.php?page=educare-deletion-whitelist')) . '">Manage Whitelist</a>', false);
							}
							return educare_show_msg('<b>🚫 DELETION DENIED:</b> Even whitelisted users must have Administrator privileges (manage_options). <a href="' . esc_url(admin_url('admin.php?page=educare-deletion-whitelist')) . '">Manage Whitelist</a>', false);
						}

						error_log("EDUCARE DELETION: User '$user_login' with roles [" . implode(', ', $user_roles) . "] attempted to delete $roles at " . date('Y-m-d H:i:s'));

						// Execute the DELETE query
						$process = $wpdb->delete( $table_name, $where );

						// Only remove linked WP users for students/teachers accounts
						if ( ( $roles === 'students' || $roles === 'teachers' ) && ! empty( $user_id ) ) {
							if ( get_userdata( $user_id ) !== false ) {
								if ( ! wp_delete_user( $user_id ) ) {
									echo educare_show_msg( 'Failed to delete user.', false );
								}
							}
						}

									} else {
					// RESTRICTED EDIT ACCESS: Use existing capabilities where available, restrict others to super admin
					$has_edit_permission = false;
					
					// Check if user can edit data in this context
					if (educare_can_edit_data($roles)) {
						$has_edit_permission = true;
					} elseif ($roles == 'results' && current_user_can('edit_educare_results')) {
						$has_edit_permission = true;
					} elseif (current_user_can('manage_options')) {
						$has_edit_permission = true;
					}
					
					if (!$has_edit_permission) {
						// Check if user is a principal trying to edit results
						if (educare_is_principal() && $roles === 'results') {
							return educare_show_msg('<b>🚫 PRINCIPAL EDIT DENIED:</b> As a Principal, you can only add your comments and signature to the Principal Remarks section. You cannot edit other result data.', false);
						} else {
							return educare_show_msg('<b>🚫 EDIT DENIED:</b> You do not have permission to edit ' . esc_html($roles) . '. Contact your system administrator if you believe you should have this permission.', false);
						}
					}
					
                    if ($roles === 'results') {
                        unset($data['user_id']);
                    }

					// Enforce Card Settings percentage caps (e.g. CA 1 at 20%) before update.
					if ( $roles === 'results' && isset( $_POST['Subject'][0] ) && is_array( $_POST['Subject'][0] )
						&& function_exists( 'educare_collect_mark_max_violations' ) ) {
						$mark_max_errors = educare_collect_mark_max_violations( $_POST['Subject'][0] );
						if ( ! empty( $mark_max_errors ) ) {
							return educare_show_msg( educare_mark_max_violation_message( $mark_max_errors ), false );
						}
					}

                    // Capture pre-update values for comparison
                    $pre_update_row = null;
                    if ($roles == 'results' && isset($data['Regi_No'])) {
                        $pre_update_row = $wpdb->get_row($wpdb->prepare("SELECT Name, Regi_No, Class, Year FROM $table_name WHERE id = %d", $id));
                    }

                    $process = $wpdb->update( $table_name, $data, $where );
                    if ($roles !== 'results' && !empty($user_id)) {
                        update_user_meta($user_id, 'user_id', $id);
                    }
                    
                    // Synchronize Regi_No changes between results and students tables (compare against pre-update value)
                    if ($roles == 'results' && isset($data['Regi_No'])) {
                        $educare_students = $wpdb->prefix . 'educare_students';
                        $linked_student_row = null;
                        if ($pre_update_row) {
                            $lookup_regi = $pre_update_row->Regi_No;
                            $lookup_class = isset($data['Class']) ? $data['Class'] : $pre_update_row->Class;
                            $lookup_year = isset($data['Year']) ? $data['Year'] : (isset($pre_update_row->Year) ? $pre_update_row->Year : '');
                            if ($lookup_regi !== '' && $lookup_class !== '') {
                                if ($lookup_year !== '') {
                                    $linked_student_row = $wpdb->get_row($wpdb->prepare(
                                        "SELECT id, user_id, user_login, user_email FROM $educare_students WHERE Regi_No = %s AND Class = %s AND Year = %s LIMIT 1",
                                        $lookup_regi,
                                        $lookup_class,
                                        $lookup_year
                                    ));
                                }
                                if (!$linked_student_row) {
                                    $linked_student_row = $wpdb->get_row($wpdb->prepare(
                                        "SELECT id, user_id, user_login, user_email FROM $educare_students WHERE Regi_No = %s AND Class = %s LIMIT 1",
                                        $lookup_regi,
                                        $lookup_class
                                    ));
                                }
                            }
                        }
                        $linked_user_id = $linked_student_row ? (int) $linked_student_row->user_id : 0;
                        $linked_user_login = $linked_student_row ? $linked_student_row->user_login : '';
                        $linked_user_email = $linked_student_row ? $linked_student_row->user_email : '';

                        if ($pre_update_row && $pre_update_row->Regi_No !== $data['Regi_No']) {
                            // Prefer linked student record, else fall back to user_id + Class + Year
                            $target_student_id = 0;
                            if ($linked_student_row) {
                                $target_student_id = (int) $linked_student_row->id;
                            } elseif (isset($data['Student_ID']) && (int)$data['Student_ID'] > 0) {
                                $target_student_id = (int)$data['Student_ID'];
                            }

                            if ($target_student_id > 0) {
                                $wpdb->update(
                                    $educare_students,
                                    array('Regi_No' => $data['Regi_No']),
                                    array('id' => $target_student_id)
                                );
                            } else {
                                // Build where using best available identifiers
                                $where = array(
                                    'user_id' => !empty($data['user_id']) ? $data['user_id'] : $linked_user_id,
                                    'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                );
                                // Include Year to target the correct session if available
                                $where_year = isset($data['Year']) ? $data['Year'] : (isset($pre_update_row->Year) ? $pre_update_row->Year : null);
                                if ($where_year !== null) {
                                    $where['Year'] = $where_year;
                                }
                                $wpdb->update(
                                    $educare_students,
                                    array('Regi_No' => $data['Regi_No']),
                                    $where
                                );

                                // Fallback 1: update by previous Regi_No + Class + Year if first attempt matched 0 rows
                                if ($wpdb->rows_affected === 0 && !empty($pre_update_row->Regi_No)) {
                                    $fallback_where = array(
                                        'Regi_No' => $pre_update_row->Regi_No,
                                        'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                    );
                                    if ($where_year !== null) {
                                        $fallback_where['Year'] = $where_year;
                                    }
                                    $wpdb->update(
                                        $educare_students,
                                        array('Regi_No' => $data['Regi_No']),
                                        $fallback_where
                                    );
                                }

                                // Fallback 2: update by Name + Class + Year
                                if ($wpdb->rows_affected === 0) {
                                    $student_name = isset($data['Name']) ? $data['Name'] : (isset($pre_update_row->Name) ? $pre_update_row->Name : '');
                                    if (!empty($student_name)) {
                                        $fallback_where2 = array(
                                            'Name' => $student_name,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        if ($where_year !== null) {
                                            $fallback_where2['Year'] = $where_year;
                                        }
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where2
                                        );
                                    }
                                }

                                // Fallback 3: update by user_login + Class + Year (helps when user_id mismatch)
                                if ($wpdb->rows_affected === 0) {
                                    $user_login = isset($data['user_login']) ? $data['user_login'] : '';
                                    if (empty($user_login)) {
                                        // Try fetch from students table via user_id
                                        $user_login = $wpdb->get_var($wpdb->prepare("SELECT user_login FROM $educare_students WHERE user_id = %d LIMIT 1", !empty($data['user_id']) ? $data['user_id'] : $linked_user_id));
                                        if (empty($user_login) && $linked_user_login !== '') {
                                            $user_login = $linked_user_login;
                                        }
                                    }
                                    if (!empty($user_login)) {
                                        $fallback_where3 = array(
                                            'user_login' => $user_login,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        if ($where_year !== null) {
                                            $fallback_where3['Year'] = $where_year;
                                        }
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where3
                                        );
                                    }
                                }

                                // Fallback 4: update by user_email + Class + Year
                                if ($wpdb->rows_affected === 0) {
                                    $user_email = isset($data['user_email']) ? $data['user_email'] : $linked_user_email;
                                    if (!empty($user_email)) {
                                        $fallback_where4 = array(
                                            'user_email' => $user_email,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        if ($where_year !== null) {
                                            $fallback_where4['Year'] = $where_year;
                                        }
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where4
                                        );
                                    }
                                }

                                // Fallback 5: update by user_id + Class (ignore Year) if still not matched
                                if ($wpdb->rows_affected === 0) {
                                    $fallback_where5 = array(
                                        'user_id' => !empty($data['user_id']) ? $data['user_id'] : $linked_user_id,
                                        'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                    );
                                    $wpdb->update(
                                        $educare_students,
                                        array('Regi_No' => $data['Regi_No']),
                                        $fallback_where5
                                    );
                                }

                                // Fallback 6: update by Name + Class (ignore Year)
                                if ($wpdb->rows_affected === 0) {
                                    $student_name = isset($data['Name']) ? $data['Name'] : (isset($pre_update_row->Name) ? $pre_update_row->Name : '');
                                    if (!empty($student_name)) {
                                        $fallback_where6 = array(
                                            'Name' => $student_name,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where6
                                        );
                                    }
                                }

                                // Fallback 7: update by user_email + Class (ignore Year)
                                if ($wpdb->rows_affected === 0) {
                                    $user_email = isset($data['user_email']) ? $data['user_email'] : $linked_user_email;
                                    if (!empty($user_email)) {
                                        $fallback_where7 = array(
                                            'user_email' => $user_email,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where7
                                        );
                                    }
                                }

                                // Fallback 8: update by user_login + Class (ignore Year)
                                if ($wpdb->rows_affected === 0) {
                                    $user_login = isset($data['user_login']) ? $data['user_login'] : $linked_user_login;
                                    if (!empty($user_login)) {
                                        $fallback_where8 = array(
                                            'user_login' => $user_login,
                                            'Class' => isset($data['Class']) ? $data['Class'] : $pre_update_row->Class,
                                        );
                                        $wpdb->update(
                                            $educare_students,
                                            array('Regi_No' => $data['Regi_No']),
                                            $fallback_where8
                                        );
                                    }
                                }

                                // Optional debug log for admins
                                if (current_user_can('manage_options')) {
                                    error_log('Educare Regi_No sync: rows_affected=' . $wpdb->rows_affected . ' target_regi_no=' . $data['Regi_No'] . ' student_table=' . $educare_students);
                                }
                            }
                        }
                    }
				}

					// Check if the update was successful
					if ( $process === false ) {
						// handle error
						// Error to porocess request
						return educare_show_msg('There was an error processing your request');
					} elseif ( $process == 0 ) {
						// no rows were updated, handle accordingly
						if ( $roles === 'students' && ! empty( $id ) && ! isset( $_POST['delete'] ) && function_exists( 'educare_sync_student_emails' ) ) {
							educare_sync_student_emails( $id, isset( $educare_email_sync_before ) ? $educare_email_sync_before : null );
						}
						return educare_show_msg('No changes were found in this request');
					} else {
						// update was successful, handle accordingly
						// Perform the update
						if (isset($_POST['delete'])) {
							// Execute the DELETE query
							$_POST = array();
							return educare_show_msg('Successfully deleted ' . esc_html( $roles ));
						} else {
							if ( $roles === 'students' && ! empty( $id ) && function_exists( 'educare_sync_student_emails' ) ) {
								educare_sync_student_emails( $id, isset( $educare_email_sync_before ) ? $educare_email_sync_before : null );
							}
							return educare_show_msg(esc_html( ucfirst($roles) ) . ' update was successful');
						}
					}

				} else {
					// if request for insert
					// RESTRICTED ADD ACCESS: Only super admin can add by default
					// Allow explicit capability for student admins to add students
					if (!current_user_can('manage_options')) {
						$can_add_override = ($roles === 'students' && current_user_can('add_educare_students'));
						if (!$can_add_override) {
							return educare_show_msg('<b>🚫 ADD DENIED:</b> You do not have permission to create ' . esc_html($roles) . '. Only super administrators can add new records. Contact your system administrator if you believe you should have this permission.', false);
						}
					}
					
					// Enforce Card Settings percentage caps before insert.
					if ( $roles === 'results' && isset( $_POST['Subject'][0] ) && is_array( $_POST['Subject'][0] )
						&& function_exists( 'educare_collect_mark_max_violations' ) ) {
						$mark_max_errors = educare_collect_mark_max_violations( $_POST['Subject'][0] );
						if ( ! empty( $mark_max_errors ) ) {
							if ( $import ) {
								return 'error';
							}
							return educare_show_msg( educare_mark_max_violation_message( $mark_max_errors ), false );
						}
					}

					// Data is unique, insert into table
					$insert = $wpdb->insert($table_name, $data);
					
					if ($insert === false) {
						// Error occurred, handle it
						// echo '<pre>';	
						// print_r($wpdb->last_error);	
						// echo '</pre>';
						
						if ($import) {
							return 'error';
						} else {
							return educare_show_msg('Error occurred to handle it', false);
						}

					} else {
						// Data inserted successfully
						$data_id = $wpdb->insert_id;
						$_POST['default']['id'] = $data_id;

						// Set educare user id in to wp user
						if ($roles != 'results') {
							if (isset($crud_user)) {
								update_user_meta($crud_user, 'user_id', $data_id);
							}
						}

						if ( $roles === 'students' && function_exists( 'educare_sync_student_emails' ) ) {
							educare_sync_student_emails( $data_id, null );
						}

						// Show success msgs
						if ($import) {
							return 'success';
						} else {
							return educare_show_msg(esc_html( ucfirst($roles) ) . ' inserted successfully');
						}
						
					}
				}
			}
		}
  }
}



/**
 * Generates and displays an HTML form for adding, editing, or viewing data based on user roles.
 *
 * This function generates and displays an HTML form for adding, editing, or viewing data based on user roles.
 * It takes an optional parameter `$roles` to specify the user's role (e.g., 'results', 'students', 'teachers').
 * If not provided, the default role is 'results'. The function constructs and outputs the HTML form elements
 * including input fields, dropdowns, buttons, and other necessary components for the form.
 *
 * @param string $roles The user's role (e.g., 'results', 'students', 'teachers').
 * @return void Outputs the HTML form elements for adding, editing, or viewing data.
 */
function educare_get_forms($roles = 'results', $args = array()) {
	if (isset($_POST['roles'])) {
		$roles = sanitize_text_field( $_POST['roles'] );
	}

	$args = wp_parse_args(
		is_array( $args ) ? $args : array(),
		array(
			'form_id'      => 'crud-forms',
			'wrapper_id'   => 'educare-form',
			'readonly'     => false,
			'bulk_context' => false,
			'bulk_filter'  => array(),
		)
	);
	
	?>
	<!-- <h1>Subject Form</h1> -->
	<div id="<?php echo esc_attr( $args['wrapper_id'] ); ?>" class="educare-form-wrapper">
		<form id="<?php echo esc_attr( $args['form_id'] ); ?>" class="add_results educare-crud-form" method="post" action="">
			<div class="content">
				<input type="hidden" name="roles" value="<?php echo esc_attr($roles) ;?>">
				<?php
				if ( $args['bulk_context'] && is_array( $args['bulk_filter'] ) ) {
					echo '<input type="hidden" name="bulk_results_stay" value="1">';
					foreach ( $args['bulk_filter'] as $filter_key => $filter_value ) {
						if ( $filter_value === '' || $filter_value === null ) {
							continue;
						}
						echo '<input type="hidden" name="bulk_filter_' . esc_attr( $filter_key ) . '" value="' . esc_attr( $filter_value ) . '">';
					}
					if ( ! empty( $_GET['page'] ) ) {
						echo '<input type="hidden" name="bulk_filter_page" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) . '">';
					}
					if ( isset( $_GET['update-data'] ) ) {
						echo '<input type="hidden" name="bulk_filter_update-data" value="1">';
					}
					if ( isset( $_GET['add-data'] ) ) {
						echo '<input type="hidden" name="bulk_filter_add-data" value="1">';
					}
					if ( ! empty( $_GET['view_only'] ) ) {
						echo '<input type="hidden" name="bulk_filter_view_only" value="1">';
					}
					echo '<input type="hidden" name="bulk_form_id" value="' . esc_attr( $args['form_id'] ) . '">';
					echo '<input type="hidden" name="bulk_wrapper_id" value="' . esc_attr( $args['wrapper_id'] ) . '">';
				}
				?>

				<?php
				$id = '';
				if (isset($_POST['default'])) {
					if (key_exists('id', $_POST['default'])) {
						$id = sanitize_text_field( $_POST['default']['id'] );
						echo '<input type="hidden" name="default[id]" value="'.esc_attr( $id ).'">';
					}
				}

				// Default Photos section - Restricted access based on user role
				// Get the current class from form data to check class-specific permissions
				$current_class = '';
				if (isset($_POST['default']['Class']) && !empty($_POST['default']['Class'])) {
					$current_class = sanitize_text_field($_POST['default']['Class']);
				} elseif (isset($_POST['Class']) && !empty($_POST['Class'])) {
					$current_class = sanitize_text_field($_POST['Class']);
				}
				
				// Debug information for administrators
				if (current_user_can('manage_options')) {
					echo '<div class="notice notice-info" style="margin: 10px 0; padding: 10px; background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px; font-size: 12px;">';
					echo '<strong>Debug Info:</strong> Current Class: "' . esc_html($current_class) . '", User ID: ' . get_current_user_id() . ', Can Edit: ' . (educare_can_edit_master_mistress_remarks_for_class($current_class) ? 'Yes' : 'No');
					echo '</div>';
				}
				
				// Check if user is super admin or has specific edit permissions for this class
				$can_edit_photos = current_user_can('manage_options') || 
								  (educare_is_principal() && $roles === 'results') ||
								  (current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class)) ||
								  current_user_can('add_educare_students');
				
				if ($can_edit_photos) {
					if (isset($_POST['Others']['Photos'])) {
						$photos = $_POST['Others']['Photos'];
					} else {
						$photos = '';
					}

					educare_files_selector($photos);
				} else {
					// Show restricted access message for Default Photos
					echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
					echo '<strong>'.__('Default Photos Access Restricted:', 'educare').'</strong> ';
					echo __('You cannot modify student photos. Contact your administrator for edit permissions.', 'educare');
					echo '</div>';
				}

				$show_roles = $roles;

				if ($roles == 'results') {
					$show_roles = 'students';
				}

				// Students Details section - Restricted access based on user role
				// Use the same class variable for consistency
				// Check if user is super admin or has specific edit permissions for this class
				$can_edit_details = current_user_can('manage_options') || 
								   (educare_is_principal() && $roles === 'results') ||
								   (current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class)) ||
								   current_user_can('add_educare_students');

				// Ensure loop counter is always defined for later closing div logic
				$i = 0;
				
				if ($can_edit_details) {
					echo '<h2>'.sprintf(__('%s Details', 'educare'), esc_html__(ucfirst($show_roles), 'educare')).'</h2>';
					
					$requred = educare_check_status('display');
					$requred_title = educare_requred_data($requred, true);
					// $requred_fields = educare_combine_fields($requred, $ignore);
					// $requred_data = educare_combine_fields($requred);
					$requred_title['auto_fill'] = true;
					$requred_title = educare_roles_wise_filed(array('roles' => $roles, 'fields' => $requred_title));
					

					// atik
					// if (!current_user_can( 'administrator' )) {
					// 	$user_school = get_user_meta(get_current_user_id(), 'School', true);
					// 	if ($user_school) {
					// 		unset($requred_title['School']);
					// 	}
					// }

					if ($roles == 'results') {
						unset($requred_title['user_pin']);
					}
					
					foreach ($requred_title as $key => $value) {
						if($key == 'user_pass' or $key == 'user_pin') {
							continue;
						}

						if($key == 'Name' || $key == 'Roll_No' || $key == 'Regi_No') {
							$field_value = '';

							if (isset($_POST['default'])) {
								if (key_exists($key, $_POST['default'])) {
									$field_value  = sanitize_text_field( $_POST['default'][$key] );
								}
							}
							
							echo '<p>'.esc_html__($value, 'educare').':</p>';
							echo '<input type="text" name="default['.esc_attr($key).']" value="'.esc_attr($field_value).'" placeholder="'.sprintf(__('Enter %s', 'educare'), esc_attr__($value, 'educare')).'">';
						} else {
							$i++;
							if($i % 2 == 1) {
								echo '<div class="select">';
							}

							if ($key == 'auto_fill') {
								// you need to remove name="auto_fill" when direcly request. otherwise it's auto fill bassed on old results. that massed query! (this is for AJAX only)
								echo '<div class="flex-end"><div name="auto_fill" class="educare_button crud-forms" style="margin: 0px;" title="'.__('Get data from specific student by roll no, regi no, class and year.', 'educare').'">'.__('Auto Fill', 'educare').'</div></div>';
							} else {
								echo '<div>';
								echo '<p>'.esc_html__($value, 'educare').':</p>';
								echo '<select id="'.esc_attr($key).'" name="default['.esc_attr($key).']">';
								educare_get_option($key);
								echo '</select>';
								echo '</div>';
							}

							if($i % 2 == 0) {
								echo '</div>';
							}
						}
					}
				} else {
					// Show restricted access message for Students Details
					echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
					echo '<strong>'.__('Students Details Access Restricted:', 'educare').'</strong> ';
					echo __('You cannot modify student details. Contact your administrator for edit permissions.', 'educare');
					echo '</div>';
				}

				if($i % 2 == 1) {
					echo '</div>';
				}

				// Login Form
				if ($roles != 'results') {
					$user_profiles = educare_check_status('user_profiles');

					if ($user_profiles == 'checked') {
						echo '<div class="pass-control">';
						$user_login = $user_email = $user_pass = '';
						$login_option = '';
						
						if (isset($_POST['default'])) {
							$user_login = sanitize_text_field( $_POST['default']['user_login'] );
							$user_email = sanitize_text_field( $_POST['default']['user_email'] );
							$user_pass = sanitize_text_field( $_POST['default']['user_pass'] );
							$login_option = isset($_POST['default']['login_option']) ? sanitize_text_field($_POST['default']['login_option']) : '';
						}

						// Check if editing existing record
						$is_editing = isset($_POST['id']) || isset($_POST['search']);
						
						// Check if there's an existing user_id in the POST data (from database)
						$existing_user_id = '';
						if (isset($_POST['default']['user_id']) && !empty($_POST['default']['user_id'])) {
							$existing_user_id = sanitize_text_field($_POST['default']['user_id']);
						}
						
						// If editing and user_id exists, default to existing user and populate username
						if ($is_editing && !empty($existing_user_id)) {
							$user_is_disabled = (get_user_meta((int) $existing_user_id, 'educare_login_disabled', true) === '1');
							if (empty($login_option)) {
								$login_option = $user_is_disabled ? 'disallow' : 'existing';
							}
							// Get the existing user's login name
							$existing_user_obj = get_user_by('ID', $existing_user_id);
							if ($existing_user_obj && empty($user_login)) {
								$user_login = $existing_user_obj->user_login;
							}
						}

						// Add mode fallback when editing records without a linked user.
						if ($is_editing && empty($existing_user_id) && empty($login_option)) {
							$login_option = 'disallow';
						}

						$user_pass = $disabled = '';
						$placegolder = 'Enter Password';

						if (isset($_POST['default'])) {
							$user_pass = sanitize_text_field( $_POST['default']['user_pass'] );
						}

						if ($is_editing) {
							$user_pass = '';
							$disabled = 'disabled';
							$placegolder = 'Click here for update';
						}

						// Add CSS for the login detail card
						echo '<style>
						.login-detail-card {
							background: #fff;
							border-radius: 8px;
							box-shadow: 0 2px 8px rgba(0,0,0,0.1);
							padding: 0;
							margin: 20px 0;
							overflow: hidden;
						}
						.login-detail-header {
							background: #2d5016;
							color: #fff;
							padding: 15px 20px;
							margin: 0;
							border-radius: 8px 8px 0 0;
							text-align: center;
							font-size: 18px;
							font-weight: 600;
						}
						.login-detail-body {
							padding: 20px;
						}
						.login-option-group {
							display: flex;
							gap: 20px;
							margin-bottom: 20px;
							flex-wrap: wrap;
						}
						.login-option-item {
							display: flex;
							align-items: center;
							gap: 8px;
						}
						.login-option-item input[type="radio"] {
							margin: 0 !important;
							cursor: pointer;
							width: 18px !important;
							height: 18px !important;
							opacity: 1 !important;
							visibility: visible !important;
							display: inline-block !important;
							position: relative !important;
							margin-right: 8px !important;
							-webkit-appearance: radio !important;
							-moz-appearance: radio !important;
							appearance: radio !important;
							flex-shrink: 0;
						}
						.login-option-item label {
							margin: 0;
							cursor: pointer;
							font-weight: 600;
							user-select: none;
						}
						.login-option-item input[type="radio"]:checked + label[for*="disallow"] {
							color: #666;
						}
						.login-option-item input[type="radio"]:checked + label[for*="existing"] {
							color: #2d5016;
						}
						.login-option-item input[type="radio"]:checked + label[for*="new"] {
							color: #d63638;
						}
						.login-fields-section {
							margin-top: 20px;
						}
						.login-fields-section p {
							margin: 10px 0 5px 0;
							font-weight: 600;
						}
						.login-fields-section p .required {
							color: #d63638;
						}
						.login-fields-section input[type="text"],
						.login-fields-section input[type="email"],
						.login-fields-section input[type="password"] {
							width: 100%;
							padding: 10px;
							border: 1px solid #ddd;
							border-radius: 4px;
							margin-bottom: 15px;
						}
						</style>';

						echo '<div class="login-detail-card">';
						echo '<div class="login-detail-header">'.__('Login Detail', 'educare').'</div>';
						echo '<div class="login-detail-body">';
						
						// Radio buttons for login options
						echo '<div class="login-option-group">';
						
						// Disallow Login option
						echo '<div class="login-option-item">';
						echo '<input type="radio" id="login_option_disallow" name="default[login_option]" value="disallow" '.checked($login_option, 'disallow', false).'>';
						echo '<label for="login_option_disallow" style="color: #666;">'.__('Disallow Login?', 'educare').'</label>';
						echo '</div>';
						
						// Existing User option
						echo '<div class="login-option-item">';
						echo '<input type="radio" id="login_option_existing" name="default[login_option]" value="existing" '.checked($login_option, 'existing', false).'>';
						echo '<label for="login_option_existing" style="color: #2d5016;">'.__('Existing User?', 'educare').'</label>';
						echo '</div>';
						
						// New User option
						echo '<div class="login-option-item">';
						echo '<input type="radio" id="login_option_new" name="default[login_option]" value="new" '.checked($login_option, 'new', false).'>';
						echo '<label for="login_option_new" style="color: #d63638;">'.__('New User?', 'educare').'</label>';
						echo '</div>';
						
						echo '</div>'; // End login-option-group
						
						// Hidden field to preserve user_id when editing
						if ($is_editing && !empty($existing_user_id)) {
							echo '<input type="hidden" name="default[user_id]" value="'.esc_attr($existing_user_id).'">';
						}
						
						// Fields section - will be shown/hidden by JavaScript
						echo '<div class="login-fields-section" id="login_fields_section">';
						
						// Existing User fields
						echo '<div id="existing_user_fields" style="display: none;">';
						echo '<p><span class="required">*</span> '.__('Existing Username:', 'educare').'</p>';
						echo '<input type="text" name="default[existing_username]" id="existing_username" value="'.esc_attr( $user_login ).'" placeholder="'.__('Enter existing username', 'educare').'">';
						
						// Password update section for existing users when editing
						if ($is_editing && !empty($existing_user_id)) {
							echo '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;" class="password-update-section">';
							echo '<p>'.__('Update Password:', 'educare').' <small>'.__('(Leave blank to keep current password)', 'educare').'</small></p>';
							echo '<input class="user_pass" type="password" name="default[user_pass]" id="existing_user_pass" value="" placeholder="'.__('Enter new password', 'educare').'" disabled>';
							echo '
							<span class="button updatePasswordBtn" style="display: inline-block;">'.__('Update', 'educare').'</span>
							<span class="button showHideBtn" style="display: none;">'.__('Show', 'educare').'</span>
							<span class="button cancelBtn" style="display: none;">'.__('Cancel', 'educare').'</span>
							';
							echo '</div>';
						}
						echo '</div>';
						
						// New User fields
						echo '<div id="new_user_fields" style="display: none;">';
						// Username
						echo '<p><span class="required">*</span> '.__('Username:', 'educare').'</p>';
						echo '<input type="text" name="default[user_login]" id="new_user_login" value="'.esc_attr( $user_login ).'" placeholder="'.__('Enter username', 'educare').'">';
						// Email
						echo '<p><span class="required">*</span> '.__('Login Email:', 'educare').'</p>';
						echo '<input type="email" name="default[user_email]" id="new_user_email" value="'.esc_attr( $user_email ).'" placeholder="'.__('Enter login email', 'educare').'">';
						// Password
						echo '<p><span class="required">*</span> '.__('Password:', 'educare').'</p>';
						echo '<input class="user_pass" type="password" name="default[user_pass]" id="new_user_pass" value="'.esc_attr( $user_pass ).'" placeholder="'.esc_attr( $placegolder ).'" '.esc_attr( $disabled ).'>';
						
						echo '
						<span class="button updatePasswordBtn" style="display: none;">'.__('Update', 'educare').'</span>
						<span class="button showHideBtn">'.__('Show', 'educare').'</span>
						<span class="button cancelBtn" style="display: none;">'.__('Cancel', 'educare').'</span>
						';
						echo '</div>';
						
						echo '</div>'; // End login-fields-section
						
						echo '</div>'; // End login-detail-body
						echo '</div>'; // End login-detail-card
						
						// JavaScript to handle show/hide of fields
						echo '<script>
						jQuery(document).ready(function($) {
							function toggleLoginFields() {
								var selectedOption = $("input[name=\'default[login_option]\']:checked").val();
								var existingFields = $("#existing_user_fields");
								var newUserFields = $("#new_user_fields");
								var fieldsSection = $("#login_fields_section");
								var isEditing = '.($is_editing ? 'true' : 'false').';
								
								if (selectedOption === "disallow") {
									fieldsSection.hide();
									existingFields.hide();
									newUserFields.hide();
								} else if (selectedOption === "existing") {
									fieldsSection.show();
									existingFields.show();
									newUserFields.hide();
									// Clear new user fields
									$("#new_user_login, #new_user_email, #new_user_pass").val("");
									// If editing, ensure password update section is visible
									if (isEditing && $("#existing_user_pass").length) {
										$("#existing_user_pass").closest("div").show();
									}
								} else if (selectedOption === "new") {
									fieldsSection.show();
									existingFields.hide();
									newUserFields.show();
									// Clear existing username field
									$("#existing_username").val("");
								}
							}
							
							// Initial state
							toggleLoginFields();
							
							// Handle radio button changes
							$("input[name=\'default[login_option]\']").on("change", function() {
								toggleLoginFields();
							});
						});
						</script>';

						echo '</div>'; // End pass-control
					}
				}

				// Protected Results
				if ($roles == 'students') {
					// Guard against undefined $requred_title when details section is restricted
					if (!isset($requred_title) || !is_array($requred_title)) {
						$requred_title = array();
					}
					if (isset($requred_title['user_pin'])) {
						echo '<div class="pass-control">';
						echo '<h2>'.__('Protected Results', 'educare').'</h2>';
						echo educare_guide_for(__('Secure results with password or pin code', 'educare'));

						if (isset($_POST['default'])) {
							$user_pin = sanitize_text_field( $_POST['default']['user_pin'] );
							// $user_pin = educare_decrypt_data($user_pin);
						} else {
							$user_pin = '';
						}

						if (!$user_pin) {
							// Generate a random number with 9 digits
							$user_pin = rand(100000000, 999999999);
						}

						$placegolder = __('Enter Password', 'educare');
						$disabled = '';
						// if (isset($_POST['id']) or isset($_POST['search'])) {
						// 	$user_pin = '';
						// 	$disabled = 'disabled';
						// 	$placegolder = 'Click here for update';
						// }

						// user_pin
						echo '<p>'.esc_html__( $requred_title['user_pin'], 'educare' ).':</p>';
						echo '<input class="user_pass user_pin" type="password" name="default[user_pin]" value="'.esc_attr( $user_pin ).'" placeholder="'.esc_attr( $placegolder ).'" '.esc_attr( $disabled ).'>';

						echo '
						<span class="button updatePasswordBtn">'.__('Update', 'educare').'</span>
						<span class="button showHideBtn" style="display: inline-block;">'.__('Show', 'educare').'</span>
						<span class="button cancelBtn" style="display: none;">'.__('Cancel', 'educare').'</span>
						';
						echo '</div>';

						echo '<p>'.sprintf(__( '%s Status', 'educare' ), esc_html__($requred_title['user_pin'], 'educare')).':</p>';
						if (isset($_POST['default']['pin_status'])) {
							$expire = sanitize_text_field($_POST['default']['pin_status'] );
						} else {
							$expire = '';
						}

						echo '<select name="default[pin_status]">
							<option value="valid" '.esc_attr(selected( $expire, 'valid', false )).'>'.__('Valid', 'educare').'</option>
							<option value="expire" '.esc_attr(selected( $expire, 'expire', false )).'>'.__('Expire', 'educare').'</option>
						</select>';
					}

				}

				?>
				<!-- Default value -->
				<div class="educare_data_field">
					<div class="educareTemplateForm_id" data-value="<?php echo esc_attr($id);?>"></div>
				</div>
				<?php

				// Others Info section - Restricted access based on user role
				// Use the same class variable for consistency
				// Check if user is super admin or has specific edit permissions for this class
				$can_edit_others = current_user_can('manage_options') || 
								  (educare_is_principal() && $roles === 'results') ||
								  (current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class)) ||
								  current_user_can('add_educare_students');
				
				if ($can_edit_others) {
					echo '<h2>'.__('Others Info', 'educare').'</h2>';
					echo educare_guide_for('add_extra_field');

					$dob_value = '';
					if (isset($_POST['Details']['Date_of_Birth'])) {
						$dob_value = sanitize_text_field($_POST['Details']['Date_of_Birth']);
					} elseif (isset($_POST['default']['Date_of_Birth'])) {
						$dob_value = sanitize_text_field($_POST['default']['Date_of_Birth']);
					}
					if (function_exists('educare_normalize_date_for_input')) {
						$dob_value = educare_normalize_date_for_input($dob_value);
					}

					$days_opened_value = isset($_POST['Others']['Days_School_Opened']) ? sanitize_text_field($_POST['Others']['Days_School_Opened']) : '';
					$days_present_value = isset($_POST['Others']['Days_Present']) ? sanitize_text_field($_POST['Others']['Days_Present']) : '';
					$resumption_date_value = isset($_POST['Others']['Resumption_Date']) ? sanitize_text_field($_POST['Others']['Resumption_Date']) : '';
					if (function_exists('educare_normalize_date_for_input')) {
						$resumption_date_value = educare_normalize_date_for_input($resumption_date_value);
					}

					echo '<div class="select" style="gap:12px;align-items:flex-end;">';
					echo '<div><p>' . esc_html__('Date of Birth', 'educare') . ':</p><input type="date" name="Details[Date_of_Birth]" value="' . esc_attr($dob_value) . '" placeholder="' . esc_attr__('YYYY-MM-DD', 'educare') . '" style="width:180px;"></div>';
					echo '<div><p>' . esc_html__('Number of Days Sch. Opened', 'educare') . ':</p><input type="number" min="0" step="1" name="Others[Days_School_Opened]" value="' . esc_attr($days_opened_value) . '" style="width:130px;"></div>';
					echo '<div><p>' . esc_html__('Number of Days Present', 'educare') . ':</p><input type="number" min="0" step="1" name="Others[Days_Present]" value="' . esc_attr($days_present_value) . '" style="width:130px;"></div>';
					echo '<div><p>' . esc_html__('Resumption Date', 'educare') . ':</p><input type="date" name="Others[Resumption_Date]" value="' . esc_attr($resumption_date_value) . '" placeholder="' . esc_attr__('YYYY-MM-DD', 'educare') . '" style="width:180px;"></div>';
					echo '</div>';

					educare_get_extra_field($roles);
				} else {
					// Show restricted access message for Others Info
					echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
					echo '<strong>'.__('Others Info Access Restricted:', 'educare').'</strong> ';
					echo __('You cannot modify additional information fields. Contact your administrator for edit permissions.', 'educare');
					echo '</div>';
				}

				// Ratings section - Restricted access based on user role
				if ($roles == 'results' && educare_check_status('rattings_system') == 'checked') {
					// Use the same class variable for consistency
					// Check if user is super admin or has specific edit permissions for this class
					$can_edit_rattings = current_user_can('manage_options') || 
										(educare_is_principal() && $roles === 'results') ||
										(current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class));
					
					$others_ratings_key = function_exists( 'educare_others_ratings_key' ) ? educare_others_ratings_key() : 'Ratings';

					if ($can_edit_rattings) {
						echo '<h3 class="center">'.__('Ratings', 'educare').'</h3>';

						echo educare_guide_for(
							sprintf(
								__(
									"You can <a href='%s' target='_blank'>Add more rating fields</a> from the Educare management menu. You can also <a href='%s' target='_blank'>disable the ratings system</a> in Educare settings.",
									'educare'
								),
								esc_url('/wp-admin/admin.php?page=educare-management&Rattings'),
								esc_url('/wp-admin/admin.php?page=educare-settings&menu=Results_System')
							)
						);

						$rattings_mode = function_exists( 'educare_get_rattings_display_mode' ) ? educare_get_rattings_display_mode() : 'default';

						if ( 'skill_score' === $rattings_mode && function_exists( 'educare_render_skill_rattings_admin_tables' ) ) {
							educare_render_skill_rattings_admin_tables( $args['form_id'] );
						} elseif ( function_exists( 'educare_get_skill_rattings_schema' ) ) {
							$ratings_schema_form = educare_get_skill_rattings_schema();
							foreach ( $ratings_schema_form as $gkey_form => $group_form ) {
								$items_form = isset( $group_form['items'] ) ? $group_form['items'] : array();
								$title_form = isset( $group_form['title'] ) ? $group_form['title'] : $gkey_form;
								if ( ! $items_form ) {
									continue;
								}
								echo '<div class="table_container rattings-table-wrapper">
								<table class="grade_sheet list rattings-table">
								<thead>
									<tr>
										<th>'.__('No.', 'educare').'</th>
										<th>'.esc_html( $title_form ).'</th>
										<th class="rattings-status">'.__('Rating', 'educare').'</th>
									</tr>
								</thead>
								<tbody>
								';
								$no = 1;
								foreach ( $items_form as $ikey_form => $ilabel_form ) {
									$value = function_exists( 'educare_ratings_cell_post_value' )
										? educare_ratings_cell_post_value( $gkey_form, $ikey_form, $title_form, $ilabel_form )
										: '';
									echo '<tr>
										<td>'.esc_html( (string) $no++ ).'</td>
										<td>'.esc_html( $ilabel_form ).'</td>
										<td><input type="text" value="'.esc_attr( $value ).'" name="Others['.esc_attr( $others_ratings_key ).']['.esc_attr( $gkey_form ).']['.esc_attr( $ikey_form ).']" step="any"></td>
									</tr>';
								}
								echo '</tbody></table></div><br>';
							}
						}
					} else {
						// Show restricted access message for ratings
						echo '<h3 class="center">'.__('Ratings', 'educare').'</h3>';
						echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
						echo '<strong>'.__('Ratings access restricted:', 'educare').'</strong> ';
						echo __('You cannot modify student ratings. Contact your administrator for edit permissions.', 'educare');
						echo '</div>';
					}
				}

				// Remarks sections begins - Restricted access based on user role
				if ($roles == 'results' && educare_check_status('remarks') == 'checked') {
					// Use the same class variable for consistency
					// Check if user is super admin or has specific edit permissions for this class
					$can_edit_remarks = current_user_can('manage_options') || 
									   (educare_is_principal() && $roles === 'results') ||
									   (current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class)) ||
									   educare_can_access_principal_fields() || 
									   educare_can_access_master_mistress_fields();
					
					if ($can_edit_remarks) {
					$remarks = array (
						'teacher' => [
							'comments' => '',
							'name' => '',
							'date' => '',
							'signature' => '',
						],
						'principal' => [
							'comments' => '',
							'name' => '',
							'date' => '',
							'signature' => '',
						],
						'master_mistress' => [
							'comments' => '',
							'name' => '',
							'date' => '',
							'signature' => '',
						]
					);

					if (isset($_POST['Others']['remarks'])) {
						$post_remarks = $_POST['Others']['remarks'];
						// Merge POST data with default structure to ensure all keys exist
						// Check if post_remarks is an array before merging
						if (is_array($post_remarks)) {
							$remarks = array_merge($remarks, $post_remarks);
						}
					}

					// Remarks sections
					echo '<h2>'.__('Remarks', 'educare').'</h2>';

					echo educare_guide_for(
						sprintf(
							__(
								"Click here to <a href='%s' target='_blank'>Disable Remarks System</a>.",
								'educare'
							),
							esc_url('/wp-admin/admin.php?page=educare-settings&menu=Results_System')
						)
					);



					// Principal remarks with enhanced security
					echo '<div class="educare-remarks-section principal-section">';
					echo '<h3>'.__("Principal's Remarks", "educare").'</h3>';
					
					// Check if global remarks are enabled
					$global_remarks = get_option('educare_global_principal_remarks', array());
					$global_enabled = !empty($global_remarks) && $global_remarks['enabled'] === 'yes';
					
					if ($global_enabled) {
						echo '<div class="global-remarks-notice" style="background: #d4edda; border: 1px solid #c3e6cb; padding: 10px; margin-bottom: 15px; border-radius: 4px; color: #155724;">';
						echo '<strong>'.__('🌍 Global Principal Remarks Enabled:', 'educare').'</strong> ';
						echo __('Automatic principal remarks will be applied to all published results based on student performance. Individual remarks below will be overridden.', 'educare');
						echo '<br><small>'.__('Configure global remarks in Educare → Principal Setup → Global Principal Remarks Setup', 'educare').'</small>';
						echo '</div>';
					}
					
                    // Principal remarks should only be editable by users with principal role or super admin
                    $can_edit_principal = educare_can_access_principal_fields() || current_user_can('manage_options');
                    $principal_disabled = !$can_edit_principal ? 'readonly style="background-color: #f9f9f9; cursor: not-allowed;" disabled' : '';
                    $principal_class = !$can_edit_principal ? 'disabled-field' : '';
					
					echo '<div class="remarks-field '.$principal_class.'">';
					echo '<label>'.__('Principal Comments', 'educare').':</label>';
					echo '<input type="text" name="Others[remarks][principal][comments]" value="'.esc_attr(isset($remarks['principal']['comments']) ? $remarks['principal']['comments'] : '').'" placeholder="'.__('Principal Comments', 'educare').'" '.$principal_disabled.'>';
					echo '</div>';
					
					echo '<div class="remarks-field '.$principal_class.'">';
					echo '<label>'.__('Principal Name', 'educare').':</label>';
					echo '<input type="text" name="Others[remarks][principal][name]" value="'.esc_attr(isset($remarks['principal']['name']) ? $remarks['principal']['name'] : '').'" placeholder="'.__('Name of Principal', 'educare').'" '.$principal_disabled.'>';
					echo '</div>';
					
					echo '<div class="remarks-field '.$principal_class.'">';
					echo '<label>'.__('Date', 'educare').':</label>';
					echo '<input type="date" name="Others[remarks][principal][date]" value="'.esc_attr(isset($remarks['principal']['date']) ? $remarks['principal']['date'] : '').'" placeholder="'.__('Date', 'educare').'" '.$principal_disabled.'>';
					echo '</div>';
					
					// Secure signature upload for principal
					echo '<div class="educare-secure-signature '.$principal_class.'" data-signature-type="principal">';
					echo '<label>'.__('Principal Signature', 'educare').':</label>';
					echo '<div class="signature-preview">';

					$signature = educare_get_attachment(isset($remarks['principal']['signature']) ? $remarks['principal']['signature'] : '', true);
					if ($signature) {
						echo '<img src="'.esc_url($signature).'" alt="Principal Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">';
					}

					echo '</div>';
					echo '<input type="hidden" name="Others[remarks][principal][signature]" value="'.esc_attr(isset($remarks['principal']['signature']) ? $remarks['principal']['signature'] : '').'" class="signature-input">';
					
                    if ($can_edit_principal) {
						echo '<div class="signature-controls">';
						echo '<button type="button" class="button educare-secure-signature-btn">'.__('Upload Principal Signature', 'educare').'</button>';
						echo '<button type="button" class="button educare-signature-remove">'.__('Remove', 'educare').'</button>';
						echo '</div>';
					} else {
                        echo '<p class="signature-disabled" style="color: #666; font-style: italic;">'.__('Principal signature can only be uploaded by users with Principal role.', 'educare').'</p>';
					}
					
					echo '</div>';
					echo '</div>';
				}
				
				// Master/Mistress remarks with enhanced security
				echo '<div class="educare-remarks-section master-mistress-section">';
				echo '<h3>'.__("Master/Mistress's Remarks", "educare").'</h3>';
					
					// Check if global master/mistress remarks are enabled
					$global_master_mistress_remarks = get_option('educare_global_master_mistress_remarks', array());
					$global_master_mistress_enabled = !empty($global_master_mistress_remarks) && $global_master_mistress_remarks['enabled'] === 'yes';
					
					if ($global_master_mistress_enabled) {
						echo '<div class="global-remarks-notice" style="background: #d4edda; border: 1px solid #c3e6cb; padding: 10px; margin-bottom: 15px; border-radius: 4px; color: #155724;">';
						echo '<strong>'.__('🌍 Global Master/Mistress Remarks Enabled:', 'educare').'</strong> ';
						echo __('Automatic master/mistress remarks will be applied to all published results based on student performance. Individual remarks below will be overridden.', 'educare');
						echo '<br><small>'.__('Configure global remarks in Educare → Masters/Mistresss Setup → Global Master/Mistress Remarks Setup', 'educare').'</small>';
						echo '</div>';
					}
					
                    // Master/Mistress remarks can be edited by users with edit results permission AND assigned to this class
                    $can_edit_results = current_user_can('edit_educare_results') || current_user_can('manage_options');
                    
                    // Check if user can edit Master/Mistress remarks for this specific class
                    $can_edit_master_mistress = false;
                    if ($can_edit_results) {
                        // Get the class from POST data if available
                        $current_class = '';
                        if (isset($_POST['Class']) && !empty($_POST['Class'])) {
                            $current_class = sanitize_text_field($_POST['Class']);
                        } elseif (isset($_POST['default']['Class']) && !empty($_POST['default']['Class'])) {
                            $current_class = sanitize_text_field($_POST['default']['Class']);
                        }
                        
                        if (!empty($current_class)) {
                            $can_edit_master_mistress = educare_can_edit_master_mistress_remarks_for_class($current_class);
                        } else {
                            // If no class is specified, only allow administrators
                            $can_edit_master_mistress = current_user_can('manage_options');
                        }
                    }
                    
                    $master_mistress_disabled = !$can_edit_master_mistress ? 'readonly style="background-color: #f9f9f9; cursor: not-allowed;" disabled' : '';
                    $master_mistress_class = !$can_edit_master_mistress ? 'disabled-field' : '';
                    
                    // Show access control notice for non-administrators
                    if (!$can_edit_master_mistress && educare_can_access_master_mistress_fields() && !current_user_can('manage_options')) {
                        echo '<div class="notice notice-warning" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; margin-bottom: 15px; border-radius: 4px; color: #856404;">';
                        echo '<strong>'.__('⚠️ Access Restricted:', 'educare').'</strong> ';
                        if (!empty($current_class)) {
                            echo sprintf(__('You can only edit Master/Mistress remarks for classes you are assigned to. You are not assigned to class "%s".', 'educare'), esc_html($current_class));
                        } else {
                            echo __('You can only edit Master/Mistress remarks for classes you are assigned to.', 'educare');
                        }
                        echo '<br><small>'.__('Contact an administrator to assign you to the appropriate class.', 'educare').'</small>';
                        echo '</div>';
                    }
					
					echo '<div class="remarks-field '.$master_mistress_class.'">';
					echo '<label>'.__('Master/Mistress Comments', 'educare').':</label>';
					echo '<input type="text" name="Others[remarks][master_mistress][comments]" value="'.esc_attr(isset($remarks['master_mistress']['comments']) ? $remarks['master_mistress']['comments'] : '').'" placeholder="'.__('Master/Mistress Comments', 'educare').'" '.$master_mistress_disabled.'>';
					echo '</div>';
					
					echo '<div class="remarks-field '.$master_mistress_class.'">';
					echo '<label>'.__('Master/Mistress Name', 'educare').':</label>';
					echo '<input type="text" name="Others[remarks][master_mistress][name]" value="'.esc_attr(isset($remarks['master_mistress']['name']) ? $remarks['master_mistress']['name'] : '').'" placeholder="'.__('Name of Master/Mistress', 'educare').'" '.$master_mistress_disabled.'>';
					echo '</div>';
					
					echo '<div class="remarks-field '.$master_mistress_class.'">';
					echo '<label>'.__('Date', 'educare').':</label>';
					echo '<input type="date" name="Others[remarks][master_mistress][date]" value="'.esc_attr(isset($remarks['master_mistress']['date']) ? $remarks['master_mistress']['date'] : '').'" placeholder="'.__('Date', 'educare').'" '.$master_mistress_disabled.'>';
					echo '</div>';
					
					// Secure signature upload for master/mistress
					echo '<div class="educare-secure-signature '.$master_mistress_class.'" data-signature-type="master_mistress">';
					echo '<label>'.__('Master/Mistress Signature', 'educare').':</label>';
					echo '<div class="signature-preview">';

					$signature = educare_get_attachment(isset($remarks['master_mistress']['signature']) ? $remarks['master_mistress']['signature'] : '', true);
					if ($signature) {
						echo '<img src="'.esc_url($signature).'" alt="Master/Mistress Signature" style="max-width: 150px; max-height: 75px; border: 1px solid #ddd;">';
					}

					echo '</div>';
					echo '<input type="hidden" name="Others[remarks][master_mistress][signature]" value="'.esc_attr(isset($remarks['master_mistress']['signature']) ? $remarks['master_mistress']['signature'] : '').'" class="signature-input">';
					
                    if ($can_edit_master_mistress) {
						echo '<div class="signature-controls">';
						echo '<button type="button" class="button educare-secure-signature-btn">'.__('Upload Master/Mistress Signature', 'educare').'</button>';
						echo '<button type="button" class="button educare-signature-remove">'.__('Remove', 'educare').'</button>';
						echo '</div>';
					} else {
                        if (educare_can_access_master_mistress_fields() && !current_user_can('manage_options')) {
                            echo '<p class="signature-disabled" style="color: #666; font-style: italic;">'.__('You can only upload signatures for classes you are assigned to.', 'educare').'</p>';
                        } else {
                            echo '<p class="signature-disabled" style="color: #666; font-style: italic;">'.__('You need edit results permission to upload signature.', 'educare').'</p>';
                        }
					}
					
					echo '</div>';
					echo '</div>';
				} else {
					// Show restricted access message for Remarks section
					echo '<h2>'.__('Remarks', 'educare').'</h2>';
					echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
					echo '<strong>'.__('Remarks Access Restricted:', 'educare').'</strong> ';
					echo __('You cannot modify remarks. Contact your administrator for edit permissions.', 'educare');
					echo '</div>';
				}
				
				if ($roles == 'students' or $roles == 'results') {
					echo '<h2>'.__('Subject List', 'educare').'</h2>';

					echo '<div id="result_msg">';
					educare_get_subject_field($roles);
					echo '</div>';
				} 
				
				else {
					// Teachers: class-based subject assignment
					echo '<p>'.__('Select Subject', 'educare').':</p>';
					echo educare_guide_for(__('You can select multiple subject by pressing <code>Ctrl + Subject</code>.', 'educare'));

					// Get existing teacher subjects if editing (flattened list)
					$selected_subjects = array();
					if (isset($_POST['default']['id']) && !empty($_POST['default']['id'])) {
						$teacher_id = sanitize_text_field($_POST['default']['id']);
						$teacher_data = educare_get_users_data($teacher_id, 'teachers');
						if ($teacher_data && !empty($teacher_data->Subject)) {
							$teacher_subjects = json_decode($teacher_data->Subject, true);
							if (is_array($teacher_subjects)) {
								// If stored as "all" => [subjects]
								if (isset($teacher_subjects['all']) && is_array($teacher_subjects['all'])) {
									$selected_subjects = $teacher_subjects['all'];
								} else {
									// If stored per class => [ 'Class Name' => [subjects...] ]
									foreach ($teacher_subjects as $key => $value) {
										if (is_array($value)) {
											$selected_subjects = array_merge($selected_subjects, $value);
										} else {
											$selected_subjects[] = $value;
										}
									}
									$selected_subjects = array_unique($selected_subjects);
								}
							}
						}
					} elseif (isset($_POST['Subject'][0]['all']) && is_array($_POST['Subject'][0]['all'])) {
						$selected_subjects = $_POST['Subject'][0]['all'];
					}

					// Determine current class from form (if available) to use as default filter
					$current_teacher_class = '';
					if (isset($_POST['default']['Class']) && !empty($_POST['default']['Class'])) {
						$current_teacher_class = sanitize_text_field($_POST['default']['Class']);
					} elseif (isset($_POST['Class']) && !empty($_POST['Class'])) {
						$current_teacher_class = sanitize_text_field($_POST['Class']);
					}

					// Get all classes and class-wise subjects from settings
					$classes = educare_get_data('Class');
					$class_subject_map = array();
					$all_subject_entries = array();

					if ($classes && is_array($classes)) {
						foreach ($classes as $class_name) {
							$class_subjects = educare_get_data('Class', $class_name);
							if ($class_subjects && is_array($class_subjects)) {
								$class_subject_map[$class_name] = $class_subjects;
								foreach ($class_subjects as $sub_name) {
									$all_subject_entries[] = array(
										'class'   => $class_name,
										'subject' => $sub_name
									);
								}
							}
						}
					}

					// Fallback: if no class-wise subjects found, keep backward-compatible behaviour
					if (empty($all_subject_entries)) {
						$subjects = educare_get_all_subject(false);
						if ($subjects && is_array($subjects)) {
							foreach ($subjects as $sub_name) {
								$all_subject_entries[] = array(
									'class'   => '',
									'subject' => $sub_name
								);
							}
						}
					}

					// Class filter dropdown
					echo '<p style="margin-top:10px;">'.__('Filter by Class', 'educare').':</p>';
					echo '<select id="teacher-subject-class-filter" class="regular-text" style="max-width: 260px;">';
					echo '<option value="">' . __('All Classes', 'educare') . '</option>';
					if (!empty($class_subject_map)) {
						foreach ($class_subject_map as $class_name => $_subjects) {
							echo '<option value="' . esc_attr($class_name) . '" ' . selected($current_teacher_class, $class_name, false) . '>' . esc_html($class_name) . '</option>';
						}
					}
					echo '</select>';

					// Subjects multiselect
					echo '<p style="margin-top:10px;">'.__('Assign Subjects', 'educare').':</p>';
					echo '<select name="Subject[0][all][]" id="teacher-subjects-select" multiple class="validate-subject-type" style="min-height: 220px; width: 100%;">';

					if (!empty($all_subject_entries)) {
						// Sort entries by class then subject
						usort($all_subject_entries, function($a, $b) {
							$ca = strtolower($a['class']);
							$cb = strtolower($b['class']);
							if ($ca === $cb) {
								return strcasecmp($a['subject'], $b['subject']);
							}
							return $ca <=> $cb;
						});

						foreach ($all_subject_entries as $entry) {
							$subject_name = $entry['subject'];
							if (empty($subject_name)) {
								continue;
							}
							$subject_class = $entry['class'];
							$is_selected   = in_array($subject_name, $selected_subjects, true);

							$label = $subject_name;
							// If subject names themselves don't contain class info, prefix for clarity
							if (!empty($subject_class) && strpos($subject_name, $subject_class) !== 0) {
								$label = $subject_class . ' — ' . $subject_name;
							}

							echo '<option value="' . esc_attr($subject_name) . '" data-class="' . esc_attr($subject_class) . '" ' . selected($is_selected, true, false) . '>' . esc_html($label) . '</option>';
						}
					} else {
						echo '<option value="">' . __('No subjects found. Please add subjects in Management → Subject first.', 'educare') . '</option>';
					}

					echo '</select>';

				
					$terms = educare_get_template_data('fields', false);

					if ($terms) {

						$selected_terms = array();
						if (isset($_POST['Others']['terms'])) {
							$selected_terms = $_POST['Others']['terms'];
						}

						echo '<p>'.__('Select Terms:', 'educare').'</p>';
						echo '<select name="Others[terms][]" multiple>';
						echo '<option value="0" '.selected(in_array(0, $selected_terms), true, false).'>All</option>';

						foreach ($terms as $terms_key => $terms_value) {
							$is_selected = in_array($terms_key, $selected_terms);

							echo '<option value="'.esc_attr($terms_key).'" '.selected($is_selected, true, false).'>'.esc_html($terms_value['title']).'</option>';
						}

						echo '</select>';
					}
				}
				
				$submit = 'Add';
				if (isset($_POST['default']['id'])) {
					$submit = 'Update';
				}

				echo '<br>';
				echo '<div class="select">';
				
				// Hide Add/Update buttons for restricted users
				$can_manage_current_role = false;
				if ($roles === 'students') {
					$can_manage_current_role = current_user_can('edit_educare_students') || current_user_can('add_educare_students');
				} elseif ($roles === 'teachers') {
					$can_manage_current_role = current_user_can('edit_educare_teachers') || current_user_can('add_educare_teachers');
				} elseif ($roles === 'results' || $roles === 'marks') {
					$can_manage_current_role = current_user_can('edit_educare_results') && educare_can_edit_master_mistress_remarks_for_class($current_class);
				}

				if ( ! empty( $args['readonly'] ) ) {
					if (isset($_POST['default']['id'])) {
						if ($roles == 'results') {
							$url = '/'.educare_check_status("results_page");
						} else {
							$url = admin_url();
							$url .= 'admin.php?page=educare-all-'.$roles.'';
							$url .= '&profiles=' . $id;
						}
						echo '<input type="hidden" name="id" value="'.esc_attr( $id ).'">';
						echo '<button type="submit" name="view" formaction="'.esc_url($url).'" formtarget="_blank" class="educare_button"><i class="dashicons dashicons-visibility"></i> '.__('View Result Card', 'educare').'</button>';
					}
				} elseif ($submit == 'Update') {
					// Only show Update button if user can edit data
					// Use the same class variable for consistency
					// Check if user is super admin or has specific edit permissions for this class
					$can_update_data = current_user_can('manage_options') || 
									  (educare_is_principal() && $roles === 'results') ||
									  $can_manage_current_role;
					
					if ($can_update_data) {
						echo '<button type="submit" name="crud" class="educare_button crud-forms"><i class="dashicons dashicons-update"></i> '.esc_html__($submit, 'educare').'</button>';
					} else {
						// Check if user is a principal trying to edit results
						if (educare_is_principal() && $roles === 'results') {
							echo '<div class="notice notice-info" style="margin: 10px 0; padding: 10px; background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px;">';
							echo '<strong>'.__('Principal Access:', 'educare').'</strong> ';
							echo __('As a Principal, you can only add your comments and signature to the Principal Remarks section. You cannot edit other result data.', 'educare');
							echo '</div>';
						} else {
							echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
							echo '<strong>'.__('Access Restricted:', 'educare').'</strong> ';
							echo __('You can view existing records, but cannot edit them. Contact your administrator for edit permissions.', 'educare');
							echo '</div>';
						}
					}
				} else {
					// Only show Add button if user can add data
					// Use the same class variable for consistency
					// Check if user is super admin or has specific add permissions for this class
					$can_add_data = current_user_can('manage_options') || 
								   (educare_is_principal() && $roles === 'results') ||
								   $can_manage_current_role ||
								   current_user_can('add_educare_students');
					
					if ($can_add_data) {
						echo '<button type="submit" name="crud" class="educare_button crud-forms"><i class="dashicons dashicons-plus-alt"></i> '.esc_html__($submit, 'educare').'</button>';
					} else {
						echo '<div class="notice notice-warning" style="margin: 10px 0; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">';
						echo '<strong>'.__('Access Restricted:', 'educare').'</strong> ';
						echo __('You can view existing records, but cannot add new records. Contact your administrator for add permissions.', 'educare');
						echo '</div>';
					}
				}

				if ( empty( $args['readonly'] ) && isset($_POST['default']['id'])) {
					if ($roles == 'results') {
						$url = '/'.educare_check_status("results_page");
					} else {
						$url = admin_url();
						$url .= 'admin.php?page=educare-all-'.$roles.'';
						$url .= '&profiles=' . $id;
					}

					echo '<input type="hidden" name="id" value="'.esc_attr( $id ).'">';
					echo '<button type="submit" name="view" formaction="'.esc_url($url).'" formtarget="_blank" class="educare_button"><i class="dashicons dashicons-visibility"></i> '.__('View', 'educare').'</button>';
					
					// Hide delete button for restricted users
					if (educare_can_delete_data()) {
						echo '<button type="submit" name="delete" class="educare_button crud-forms"><i class="dashicons dashicons-trash"></i> '.__('Delete', 'educare').'</button>';
					}
					
                    // Show Add New if user can add/edit this role data
                    if (current_user_can('manage_options') || $can_manage_current_role || current_user_can('add_educare_students')) {
						echo '<button type="button" class="educare_button" onclick="location.reload()"><i class="dashicons dashicons-plus-alt"></i> '.__('Add New', 'educare').'</button>';
					} else {
						echo '<div class="notice notice-info" style="margin: 10px 0; padding: 8px; background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px; font-size: 12px;">';
						echo '<strong>'.__('View Only Mode:', 'educare').'</strong> ';
						echo __('You are in view-only mode. Contact your administrator for edit/add permissions.', 'educare');
						echo '</div>';
					}
				}

				echo '</div>';

				// Security nonce for this form.
				$nonce = wp_create_nonce( 'educare_crud_data' );
				echo '<input type="hidden" name="crud_data_nonce" value="'.esc_attr($nonce).'">';
				$nonce = wp_create_nonce( 'educare_form_nonce' );
				echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';
				
				// Signature upload nonce for AJAX uploads
				$signature_nonce = wp_create_nonce( 'educare_signature_upload' );
				echo '<input type="hidden" id="educare_signature_nonce" name="signature_nonce" value="'.esc_attr($signature_nonce).'">';
				?>
				
			</div>
		</form>
	</div>
	
	<?php
}





/**
 * Filters the array elements based on position and returns the sorted array.
 *
 * @param array  $array  The input array to be filtered and sorted.
 * @param string $order  Optional. The order in which the elements should be sorted. Default is 'asc'.
 *
 * @return array The sorted array with elements arranged according to the specified order.
 */

function educare_position_filtering($array, $order = 'asc') {
	uasort($array, function($a, $b) use ($order) {
		$a_value = is_numeric($a) ? $a : substr($a, strpos($a, ' ') + 1);
		$b_value = is_numeric($b) ? $b : substr($b, strpos($b, ' ') + 1);

		if ($order == 'asc') {
			return $b_value <=> $a_value;
		} else {
			return $a_value <=> $b_value;
		}
	});

	return $array;
}