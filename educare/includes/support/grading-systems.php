<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/** 
 * ### Educare Grading Systems
 * Modified by Idris Bala Usman
 * usage => echo educare_grade_system("85");
 * Default grading system is
 * 
 * $grade_system = array(
    'current' => 'Default',
    'rules' => [
      'Default' => [
       '80-100' => [5, 'A', 'Excellence'],
						'70-79'  => [4, 'B', 'Very Good'],
						'60-69'  => [3.5, 'C', 'Good'],
						'50-59'  => [3, 'D', 'Average'],
						'40-49'  => [2, 'E', 'Fair'],
						'0-39'   => [1, 'F', 'Very Poor']
      ]
    ]
  );
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @param $marks int/str  for grading system
 * @return str
 */

function educare_grade_system($marks) {
  $grade_system = educare_check_status('grade_system');
  $current = $grade_system->current;
  $grade_system = $grade_system->rules->$current;

  // check optional marks
  $optional_marks = substr(strstr($marks, ' '), 1);
  if ($optional_marks) {
    $marks = $optional_marks;
  }

  foreach ($grade_system as $rules => $grade) {
    if ($rules == 'failed' or $rules == 'success') break;
    // get first rules number to compare
    $rules1 = strtok($rules, '-');
    // get second rules number to compare
    $rules2 = substr(strstr($rules, '-'), 1);

    if ($marks >= $rules1 and $marks <= $rules2) {
      $marks = $grade;
    }
  }

  return $marks;
}



/**
 * ### Save Grading System
 * 
 * usage => echo educare_save_results_system();
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @return void
 */

function educare_save_results_system() {
  global $wpdb;
  $table = $wpdb->prefix . "educare_settings";

  $search = $wpdb->get_row("SELECT * FROM $table WHERE list='Settings'");

  if ($search) {
    // if (isset($_POST['update_grade_rules'])) {
      $id = $search->id;
      $data = $search->data;
      $data = json_decode($data);
      
      $rules_name = sanitize_text_field($_POST['rules']);
      $rules1 = array_map( 'sanitize_text_field', $_POST['rules1'] );
      $rules2 = array_map( 'sanitize_text_field', $_POST['rules2'] );
      $grade = array_map( 'sanitize_text_field', $_POST['grade'] );
      $point = array_map( 'sanitize_text_field', $_POST['point'] );
      $description = array_map('sanitize_text_field', $_POST['description']); // New: Sanitize descriptions

      $count1 = $count2 = $count3 = $count4 = 0;
      $rules = array();
      foreach ($grade as $value) {
        $key = $rules1[$count1++] . '-' . $rules2[$count2++];
        $rules[$key][0] = $point[$count3++];
        $rules[$key][1] = $value;
        $rules[$key][2] = $description[$count4++]; // New: Add description to the rules array
      }

      $grade_system = educare_check_status('grade_system');
      $grade_system->rules->$rules_name = $rules;
      $data->grade_system = $grade_system;

      // now update desired data
      $wpdb->update(
        $table, //table
        array(  // data
                // we need to encode our data for store array/object into databases
          "data" => json_encode($data)
        ),
        
        array( //where
          'ID' => $id
        )
        
      );

      echo "<div class='notice notice-success is-dismissible'><p>Successfully updated " . wp_kses_post($rules_name) . " grading systems</p></div>";
    // }
  } else {
    echo educare_guide_for('db_error');
  }
}



/**
 * ### Showing Grading System
 * 
 * usage => echo educare_show_grade_rule();
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @return void
 */

function educare_show_grade_rule() {
  $grade_system = educare_check_status('grade_system');
  $current = $grade_system->current;
  $grade_system = $grade_system->rules->$current;

  echo '<div class="table_container"><table class="grade_sheet grading-system">
  <thead>
    <tr>
      <th>'.__('Class interval', 'educare').'</th>
      <th style="text-align: center">'.__('Grade Points', 'educare').'</th>
      <th>'.__('Letter grade', 'educare').'</th>
      <th>'.__('Grade Remarks', 'educare').'</th>
    </tr>
    </thead>';

  foreach ($grade_system as $marks => $value) {
    echo '<tr>
      <td>'. esc_html($marks) .'</td>
      <td>'. esc_html($value[0]) .'</td>
      <td>'. esc_html($value[1]) .'</td>
      <td>'. esc_html($value[2]) .'</td>
    </tr>';
  }
  
  echo '</table></div>';
}



/**
 * ### Modify or update grading systems
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @return proceess data
 */

add_action('wp_ajax_educare_proccess_grade_system', 'educare_proccess_grade_system');

function educare_proccess_grade_system() {
  educare_verify_nonce('edit_grade_system');
  
	$rules = sanitize_text_field($_POST['class']);

	function educare_add_grade_system($rules = null, $point = null, $grade = null, $description = null) {
    // get first rules (less den) number to compare
    $rules1 = strtok($rules, '-');
    // get second rules (greater den) number to compare
    $rules2 =substr(strstr($rules, '-'), 1);

		if (!$rules1) {
			$rules1 = 0;
		}
		if (!$rules2) {
			$rules2 = 0;
		}
		if (!$point) {
			$point = 0;
		}
    if (!$description) {
      $description = ''; // Default empty description
  }
    ?>
		<tr class="cloneField">
			<td><input type="number" name="rules1[]" value="<?php echo esc_attr($rules1)?>" placeholder="<?php echo esc_attr($rules1)?>" step="any"></td>
			<td><input type="number" name="rules2[]" value="<?php echo esc_attr($rules2)?>" placeholder="<?php echo esc_attr($rules2)?>" step="any"></td>
			<td><input type="number" name="point[]" value="<?php echo esc_attr($point)?>" placeholder="<?php echo esc_attr($point)?>" step="any"></td>
			<td><input class="bold" type="text" name="grade[]" value="<?php echo esc_attr($grade)?>" placeholder="<?php echo esc_attr($grade)?>"/></td>
			<td><input type="text" name="description[]" value="<?php echo esc_attr($description); ?>" placeholder="Description" /></td>
      <td><a href="<?php echo esc_js( 'javascript:void(0);' );?>" class="remove_button"><i class="dashicons dashicons-no"></i></a></td>
		</tr>
    <?php
  }
  
	$grade_system = educare_check_status('grade_system');
	$grade_system = $grade_system->rules->$rules;

  ?>
	<div class="notice notice-success is-dismissible"><p>
		<form id='addForm' action="" method="post">
			<div class='fixbd_cloneField'>
				<h2>Edit Rules</h2>
				<p id='status' class='warning sticky'></p>
				
				<p>Rules Name:</p>
				<input type="text" name="rules" value="<?php echo esc_attr($rules)?>" placeholder=""/ disabled>
        <br>
				<input type="hidden" name="rules" value="<?php echo esc_attr($rules)?>">
				
        <div class="table_container">
        <table class="grade_sheet" id='cloneBody'>
            <thead>
              <tr>
                <th>Less Mark</th>
                <th>Greater Mark</th>
                <th>Grade point</th>
                <th>Letter grade</th>
                <th>Grade Remarks</th>
                <th>Close</th>
              </tr>
            </thead>
            <tbody id='cloneBody'>
              <?php
              // $count1 = $count2 = 0;
              foreach ( $grade_system as $rules => $grade ) {
                $description = isset($grade[2]) ? $grade[2] : ''; // Ensure compatibility with older records
                educare_add_grade_system($rules, $grade[0], $grade[1], $description);
              }
              ?>
            </tbody>
          </table>
        </div>

        <?php
        // Security nonce for this form.
        $nonce = wp_create_nonce( 'update_grade_rules' );
        echo '<input type="hidden" name="nonce" value="'.esc_attr($nonce).'">';
        ?>
				
				<div class="button-container">
				<a href='<?php echo esc_js( 'javascript:void(0);' );?>' class='addButton educare_button' title='Add more field'><i class='dashicons dashicons-plus-alt'></i></a>
				<button id='save_addForm' class="educare_button" name="update_grade_rules"><i class='dashicons dashicons-yes'></i></button>
				</div>
				
			</div>
		</form>
		
		<div id='cloneWrapper' style='display: none;'>
			<?php educare_add_grade_system();?>
		</div>
	</p><button class="notice-dismiss"></button></div>

  <script type="text/javascript"><?php echo esc_js( 'cloneField()' );?></script>
	<?php

	die;
}



/**
 * ### Save grading fields data
 * 
 * 
 * @since 1.2.0
 * @last-update 1.2.0
 * 
 * @return void
 */

add_action('wp_ajax_educare_save_grade_system', 'educare_save_grade_system');

function educare_save_grade_system() {
  // Remove the backslash
	$_POST['form_data'] = stripslashes($_POST['form_data']);
  // parses query strings and sets the parsed values into the $_POST array.
  wp_parse_str($_POST['form_data'], $_POST);

  // Verify the nonce to ensure the request originated from the expected source
  educare_verify_nonce('update_grade_rules');

  // Save data
  educare_save_results_system();
  // Show updated data
  educare_show_grade_rule();

  // Ignore (0) and stop ajax response
  die;
}

/**
 * Parse a mark range key like "80-100" (also accepts en/em dash).
 *
 * @param string $range_key Range string.
 * @return array{0:int,1:int}|null Min and max, or null if invalid.
 */
function educare_parse_mark_range_bounds($range_key) {
    if (!is_string($range_key) || $range_key === '') {
        return null;
    }
    $norm = preg_replace('/[\x{2013}\x{2014}]/u', '-', $range_key);
    $parts = explode('-', $norm, 2);
    if (count($parts) !== 2) {
        return null;
    }
    $min = intval(trim($parts[0]));
    $max = intval(trim($parts[1]));
    return array($min, $max);
}

/**
 * Pupil average % from Subject JSON (array form): per subject, CA (terms or ca_total) + exam,
 * then mean across subjects — aligned with BOS / custom report card templates.
 *
 * @param array $subject_data Decoded Subject field (subject name => fields array).
 * @return float Rounded average; 0 if nothing countable.
 */
function educare_calculate_student_average_percent_from_subjects_array($subject_data) {
    if (!is_array($subject_data) || empty($subject_data)) {
        return 0;
    }
    $total_marks = 0;
    $total_subjects = 0;
    $term_keys = array('term1', 'term2', 'term3', 'term4');

    foreach ($subject_data as $subject => $fields) {
        if (!is_array($fields)) {
            if (function_exists('educare_mark_has_entry') && educare_mark_has_entry($fields)) {
                $total_marks += (float) educare_mark_to_float($fields);
                $total_subjects++;
            } elseif (is_numeric($fields) && floatval($fields) > 0) {
                $total_marks += floatval($fields);
                $total_subjects++;
            }
            continue;
        }

        if (function_exists('educare_subject_fields_summary')) {
            $summary = educare_subject_fields_summary($fields, $term_keys, 'exam');
            if ($summary['has_entry']) {
                $total_marks += $summary['total'];
                $total_subjects++;
            }
            continue;
        }

        $ca = 0.0;
        $has_ca = false;
        foreach ($term_keys as $tk) {
            if (isset($fields[$tk]) && $fields[$tk] !== '' && is_numeric($fields[$tk]) && floatval($fields[$tk]) > 0) {
                $ca += floatval($fields[$tk]);
                $has_ca = true;
            }
        }
        if (!$has_ca && isset($fields['ca_total']) && $fields['ca_total'] !== '' && is_numeric($fields['ca_total']) && floatval($fields['ca_total']) > 0) {
            $ca = floatval($fields['ca_total']);
            $has_ca = true;
        }

        $exam = 0.0;
        $has_exam = false;
        if (isset($fields['exam']) && $fields['exam'] !== '' && is_numeric($fields['exam']) && floatval($fields['exam']) > 0) {
            $exam = floatval($fields['exam']);
            $has_exam = true;
        } elseif (isset($fields['Exam']) && $fields['Exam'] !== '' && is_numeric($fields['Exam']) && floatval($fields['Exam']) > 0) {
            $exam = floatval($fields['Exam']);
            $has_exam = true;
        }

        $subject_total = 0.0;
        if ($has_ca || $has_exam) {
            $subject_total = $ca + $exam;
        }
        if ($subject_total <= 0) {
            foreach (array('total', 'Total') as $tk) {
                if (isset($fields[$tk]) && $fields[$tk] !== '' && is_numeric($fields[$tk]) && floatval($fields[$tk]) > 0) {
                    $subject_total = floatval($fields[$tk]);
                    break;
                }
            }
        }

        if ($subject_total > 0) {
            $total_marks += $subject_total;
            $total_subjects++;
        }
    }

    return $total_subjects > 0 ? round($total_marks / $total_subjects, 2) : 0;
}

/**
 * Principal remark for display: regenerate when empty or legacy fallback mismatch.
 *
 * @param string $stored_comment Saved principal comment.
 * @param float  $student_average_percent Average matching the report card.
 * @return string
 */
function educare_resolve_principal_comment_for_display($stored_comment, $student_average_percent) {
    $stored = is_string($stored_comment) ? trim($stored_comment) : '';
    $fallback = 'Good performance, keep working hard!';
    if ($stored !== '' && $stored !== $fallback) {
        return $stored_comment;
    }
    if (function_exists('educare_generate_principal_comment')) {
        $gen = educare_generate_principal_comment($student_average_percent);
        if ($gen !== '') {
            return $gen;
        }
    }
    return $stored;
}

/**
 * ### Generate Automatic Principal Comments
 * 
 * Generates automatic principal comments based on student performance
 * using the grading system rules and custom comment templates
 * 
 * @since 1.4.2
 * @param float $average_marks Student's average marks
 * @return string Generated comment
 */
function educare_generate_principal_comment($average_marks) {
    // Get global remarks settings with default to use grading system
    $global_remarks = get_option('educare_global_principal_remarks', array(
        'use_grading_comments' => 'yes',
        'custom_comments' => array(
            '0-39' => 'Work harder; you can do better.',
            '40-49' => 'Fair attempt, but more effort is needed.',
            '50-59' => 'Average performance; aim higher.',
            '60-69' => 'Good effort; keep improving.',
            '70-79' => 'Very good work; maintain the progress.',
            '80-100' => 'Excellent result; keep it up.'
        )
    ));
    
    if (empty($global_remarks) || !isset($global_remarks['enabled']) || $global_remarks['enabled'] !== 'yes') {
        return '';
    }

    if (!empty($global_remarks['use_grading_comments']) && $global_remarks['use_grading_comments'] === 'yes') {
        $comment = educare_get_grading_based_comment($average_marks, $global_remarks);
    } else {
        $comment = educare_get_custom_range_comment($average_marks, $global_remarks);
    }

    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        error_log('Educare: Principal remarks - average: ' . $average_marks . ', comment: ' . $comment);
    }

    return $comment;
}

/**
 * ### Get Grading-Based Comment
 * 
 * Generates comment based on the grading system rules
 * 
 * @since 1.4.2
 * @param float $average_marks Student's average marks
 * @param array $global_remarks Global remarks settings
 * @return string Generated comment
 */
function educare_get_grading_based_comment($average_marks, $global_remarks) {
    $avg = (float) $average_marks;
    $avg_cmp = min(100.0, max(0.0, $avg));

    // Get current grading system
    $grade_system = educare_check_status('grade_system');
    if (!$grade_system) {
        return educare_get_custom_range_comment($average_marks, $global_remarks);
    }
    
    $current = $grade_system->current ?? '';
    if (empty($current)) {
        return educare_get_custom_range_comment($average_marks, $global_remarks);
    }
    
    // Safely access grade rules
    $grade_rules = null;
    if (isset($grade_system->rules) && is_object($grade_system->rules) && isset($grade_system->rules->$current)) {
        $grade_rules = $grade_system->rules->$current;
    } elseif (isset($grade_system->rules) && is_array($grade_system->rules) && isset($grade_system->rules[$current])) {
        $grade_rules = $grade_system->rules[$current];
    }
    
    if (!$grade_rules) {
        return educare_get_custom_range_comment($average_marks, $global_remarks);
    }
    
    // Find the appropriate grade range and get the description
    $best_match = null;
    $best_priority = -1;
    
    foreach ($grade_rules as $rules => $grade) {
        if ($rules == 'failed' || $rules == 'success') {
            continue;
        }

        $bounds = educare_parse_mark_range_bounds((string) $rules);
        if ($bounds === null) {
            continue;
        }
        $min = $bounds[0];
        $max = $bounds[1];

        if ($avg_cmp >= $min && $avg_cmp <= $max) {
            // Calculate priority based on how close the average is to the center of the range
            $range_center = ($min + $max) / 2;
            $priority = $max - abs($avg_cmp - $range_center);

            // Only update if this is a better match (higher priority)
            if ($priority > $best_priority) {
                $best_priority = $priority;
                if (is_array($grade) && isset($grade[2]) && !empty($grade[2])) {
                    $best_match = $grade[2];
                } elseif (is_string($grade) && !empty($grade)) {
                    $best_match = $grade;
                }
            }
        }
    }
    
    // Return the best match if found
    if ($best_match !== null) {
        return $best_match;
    }
    
    // Fallback to custom range comments
    return educare_get_custom_range_comment($average_marks, $global_remarks);
}

/**
 * ### Get Custom Range Comment
 * 
 * Generates comment based on custom mark ranges
 * 
 * @since 1.4.2
 * @param float $average_marks Student's average marks
 * @param array $global_remarks Global remarks settings
 * @return string Generated comment
 */
function educare_get_custom_range_comment($average_marks, $global_remarks) {
    $custom_comments = $global_remarks['custom_comments'] ?? array();
    $avg = (float) $average_marks;
    $avg_cmp = min(100.0, max(0.0, $avg));
    
    // Define default comments if custom ones are not set
    $default_comments = array(
        '0-39' => 'Work harder; you can do better.',
        '40-49' => 'Fair attempt, but more effort is needed.',
        '50-59' => 'Average performance; aim higher.',
        '60-69' => 'Good effort; keep improving.',
        '70-79' => 'Very good work; maintain the progress.',
        '80-100' => 'Excellent result; keep it up.'
    );
    
    $comments = array_merge($default_comments, $custom_comments);
    
    // Sort ranges by minimum value in descending order to check highest ranges first
    uksort($comments, function($a, $b) {
        $pa = educare_parse_mark_range_bounds((string) $a);
        $pb = educare_parse_mark_range_bounds((string) $b);
        if ($pa === null) {
            return 1;
        }
        if ($pb === null) {
            return -1;
        }
        return $pb[0] - $pa[0];
    });
    
    // Find the appropriate range
    foreach ($comments as $range => $comment) {
        $bounds = educare_parse_mark_range_bounds((string) $range);
        if ($bounds === null) {
            continue;
        }
        $min = $bounds[0];
        $max = $bounds[1];

        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log("Educare: Custom range check - Range: $range ($min-$max), Average: $avg_cmp, Comment: $comment");
        }

        if ($avg_cmp >= $min && $avg_cmp <= $max) {
            return $comment;
        }
    }
    
    // Default fallback
    return 'Good performance, keep working hard!';
}

/**
 * ### Apply Global Principal Remarks
 * 
 * Applies global principal remarks to a result record
 * 
 * @since 1.4.2
 * @param array $result_data Result data array
 * @return array Modified result data
 */
function educare_apply_global_principal_remarks($result_data) {
    $global_remarks = get_option('educare_global_principal_remarks', array());
    
    if (empty($global_remarks) || $global_remarks['enabled'] !== 'yes') {
        return $result_data;
    }

    $average_marks = 0;
    if (isset($result_data['Subject'])) {
        $subject_data = is_string($result_data['Subject']) ? json_decode($result_data['Subject'], true) : $result_data['Subject'];
        if (is_array($subject_data) && !empty($subject_data)) {
            $average_marks = educare_calculate_student_average_percent_from_subjects_array($subject_data);
        }
    }
    if ($average_marks <= 0 && isset($result_data['average_marks'])) {
        $average_marks = (float) $result_data['average_marks'];
    }
    
    // Generate automatic comment
    $auto_comment = educare_generate_principal_comment($average_marks);
    
    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        error_log('Educare: Principal remarks - Calculated average: ' . $average_marks . ' for comment: ' . $auto_comment);
    }
    
    // Prepare remarks data
    $remarks = array(
        'principal' => array(
            'comments' => $auto_comment,
            'name' => $global_remarks['principal_name'] ?? '',
            'date' => current_time('Y-m-d'),
            'signature' => $global_remarks['principal_signature'] ?? ''
        )
    );
    
    // Update or create Others field - preserve existing Master/Mistress remarks
    if (isset($result_data['Others'])) {
        $others = json_decode($result_data['Others'], true);
        if (!is_array($others)) {
            $others = array();
        }
    } else {
        $others = array();
    }
    
    // Preserve existing remarks structure and only update principal remarks
    if (!isset($others['remarks'])) {
        $others['remarks'] = array();
    }
    
    // Merge principal remarks with existing remarks (preserve Master/Mistress remarks)
    $others['remarks'] = array_merge($others['remarks'], $remarks);
    $result_data['Others'] = json_encode($others);
    
    return $result_data;
}

/**
 * ### Get Global Principal Remarks Status
 * 
 * Returns the current status of global principal remarks
 * 
 * @since 1.4.2
 * @return array Status information
 */
function educare_get_global_remarks_status() {
    $global_remarks = get_option('educare_global_principal_remarks', array());
    
    return array(
        'enabled' => $global_remarks['enabled'] ?? 'no',
        'principal_name' => $global_remarks['principal_name'] ?? '',
        'use_grading_comments' => $global_remarks['use_grading_comments'] ?? 'yes',
        'has_signature' => !empty($global_remarks['principal_signature']),
        'custom_comments' => $global_remarks['custom_comments'] ?? array()
    );
}

/**
 * Principal Role and Capability Functions
 * 
 * Note: These functions are now defined in educare/includes/functions.php
 * to avoid function redeclaration errors.
 */



/**
 * Master/Mistress Role and Capability Functions
 */

/**
 * Create master/mistress role if it doesn't exist
 */
function educare_create_master_mistress_role_if_not_exists() {
    // Check if role already exists
    $existing_role = get_role('educare_master_mistress');
    if ($existing_role) {
        // Top-up missing menu access caps for already-existing roles.
        $existing_role->add_cap('access_educare_dashboard', true);
        $existing_role->add_cap('access_educare_all_students', true);
        $existing_role->add_cap('access_educare_all_results', true);
        $existing_role->add_cap('view_educare_students', true);
        $existing_role->add_cap('view_educare_results', true);
        return true;
    }
    
    // Create the role with basic capabilities
    $role = add_role('educare_master_mistress', 'Master/Mistress', array(
        'read' => true,
        'edit_posts' => false,
        'delete_posts' => false,
        
        // Allow access to Educare admin menu pages.
        // Class-based visibility is still enforced via educare_get_user_accessible_classes().
        'access_educare_dashboard' => true,
        'access_educare_all_students' => true,
        'access_educare_all_results' => true,
        'view_educare_students' => true,
        'view_educare_results' => true,
        
        'manage_educare_master_mistress_signatures' => true,
        'access_educare_master_mistress_signatures' => true,
        'manage_educare_master_mistress_fields' => true,
        'edit_educare_master_mistress_remarks' => true
    ));
    
    return $role !== null;
}

/**
 * Grant master/mistress capabilities to a user
 */
function educare_grant_master_mistress_capabilities($username) {
    $user = get_user_by('login', $username);
    if (!$user) {
        return false;
    }
    
    // Grant the capabilities
    // Menu access (so user can see "All Students" / "All Results" pages)
    $user->add_cap('access_educare_dashboard', true);
    $user->add_cap('access_educare_all_students', true);
    $user->add_cap('access_educare_all_results', true);
    $user->add_cap('view_educare_students', true);
    $user->add_cap('view_educare_results', true);
    
    $user->add_cap('manage_educare_master_mistress_signatures');
    $user->add_cap('access_educare_master_mistress_signatures');
    $user->add_cap('manage_educare_master_mistress_fields');
    $user->add_cap('edit_educare_master_mistress_remarks');
    
    return true;
}

/**
 * Revoke master/mistress capabilities from a user
 */
function educare_revoke_master_mistress_capabilities($username) {
    $user = get_user_by('login', $username);
    if (!$user) {
        return false;
    }
    
    // Revoke the capabilities
    $user->remove_cap('access_educare_dashboard');
    $user->remove_cap('access_educare_all_students');
    $user->remove_cap('access_educare_all_results');
    $user->remove_cap('view_educare_students');
    $user->remove_cap('view_educare_results');
    
    $user->remove_cap('manage_educare_master_mistress_signatures');
    $user->remove_cap('access_educare_master_mistress_signatures');
    $user->remove_cap('manage_educare_master_mistress_fields');
    $user->remove_cap('edit_educare_master_mistress_remarks');
    
    return true;
}

/**
 * Check if user can access master/mistress fields
 */
function educare_can_access_master_mistress_fields() {
    // Check if user has administrator role
    if (current_user_can('manage_options')) {
        return true;
    }
    
    // Check if user has master/mistress role
    $current_user = wp_get_current_user();
    if (in_array('educare_master_mistress', $current_user->roles)) {
        return true;
    }
    
    // Check if user has specific master/mistress capabilities
    if (current_user_can('manage_educare_master_mistress_signatures') || 
        current_user_can('access_educare_master_mistress_signatures') ||
        current_user_can('manage_educare_master_mistress_fields') ||
        current_user_can('edit_educare_master_mistress_remarks')) {
        return true;
    }
    
    return false;
}

/**
 * Check if user can edit master/mistress remarks for a specific class
 */
function educare_can_edit_master_mistress_remarks_for_class($class_name) {
    // Administrators can edit all classes
    if (current_user_can('manage_options')) {
        return true;
    }
    
    // Check if user has master/mistress capabilities
    if (!educare_can_access_master_mistress_fields()) {
        return false;
    }
    
    // Get current user
    $current_user = wp_get_current_user();
    
    // Check if user is assigned to this specific class
    $assigned_classes = educare_get_master_mistress_classes($current_user->ID);
    
    if (in_array($class_name, $assigned_classes)) {
        return true;
    }
    
    return false;
}

/**
 * Generate master/mistress comment based on average marks
 */
function educare_generate_master_mistress_comment($average_marks) {
    $global_remarks = get_option('educare_global_master_mistress_remarks', array(
        'use_grading_comments' => 'yes',
        'custom_comments' => array(
            '0-49' => 'Need Improvement, try harder next time',
            '50-59' => 'A fair result, put more effort',
            '60-69' => 'A good result, put more effort next term',
            '70-79' => 'A good performance, you can do better',
            '80-89' => 'A wonderful performance, keep it up',
            '90-100' => 'An Excellent performance, Keep it up!'
        )
    ));
    
    if ($global_remarks['use_grading_comments'] === 'yes') {
        return educare_get_grading_based_comment($average_marks, $global_remarks);
    } else {
        return educare_get_custom_range_comment($average_marks, $global_remarks);
    }
}

/**
 * Apply global master/mistress remarks to result data
 */
function educare_apply_global_master_mistress_remarks($result_data) {
    $global_remarks = get_option('educare_global_master_mistress_remarks', array('enabled' => 'no'));
    
    if ($global_remarks['enabled'] !== 'yes') {
        return $result_data;
    }
    
    // Check if there's a Master/Mistress assigned to this class
    $class_name = $result_data['Class'] ?? '';
    if (empty($class_name)) {
        return $result_data; // No class specified, skip
    }
    
    $class_master_mistress = educare_get_class_master_mistress($class_name);
    if (!$class_master_mistress) {
        return $result_data; // No Master/Mistress assigned to this class, skip
    }

    $average_marks = 0;
    if (isset($result_data['Subject'])) {
        $subject_data = is_string($result_data['Subject']) ? json_decode($result_data['Subject'], true) : $result_data['Subject'];
        if (is_array($subject_data) && !empty($subject_data)) {
            $average_marks = educare_calculate_student_average_percent_from_subjects_array($subject_data);
        }
    }
    if ($average_marks <= 0 && isset($result_data['average_marks'])) {
        $average_marks = (float) $result_data['average_marks'];
    }
    $result_data['average_marks'] = $average_marks;

    // Generate comment based on average marks
    $comment = educare_generate_master_mistress_comment($average_marks);
    
    // Debug: Log the calculated average for verification
    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        error_log('Educare: Master/Mistress remarks - Calculated average: ' . $average_marks . ' for comment: ' . $comment);
    }
    
    // Get the Master/Mistress name from global settings (preferred) or user display name (fallback)
    $master_mistress_name = $global_remarks['master_mistress_name'] ?? '';
    if (empty($master_mistress_name)) {
        $master_mistress_user = get_user_by('id', $class_master_mistress->user_id);
        $master_mistress_name = $master_mistress_user ? $master_mistress_user->display_name : '';
    }
    
    // Apply global master/mistress remarks
    if (!isset($result_data['Others'])) {
        $result_data['Others'] = array();
    }
    if (!isset($result_data['Others']['remarks'])) {
        $result_data['Others']['remarks'] = array();
    }
    
    $result_data['Others']['remarks']['master_mistress'] = array(
        'name' => $master_mistress_name,
        'signature' => $global_remarks['master_mistress_signature'],
        'comments' => $comment,
        'date' => current_time('Y-m-d')
    );
    
    return $result_data;
}

/**
 * Get all classes that have a Master/Mistress assigned
 * 
 * @return array Array of class names
 */
function educare_get_all_master_mistress_assigned_classes() {
    global $wpdb;
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    $classes = $wpdb->get_col(
        "SELECT DISTINCT class_name 
        FROM $table 
        WHERE status = 'active' 
        ORDER BY class_name ASC"
    );
    
    return $classes ? $classes : array();
}

/**
 * Apply global master/mistress remarks to all existing results
 * 
 * @param string $filter_year Optional. Filter results by Year/Session. Empty string for all years.
 * @param string $filter_exam Optional. Filter results by Exam/Term. Empty string for all exams.
 * @param string $filter_class Optional. Filter results by Class. Empty string for all classes.
 * @return array Results of the operation
 */
function educare_apply_global_master_mistress_remarks_to_existing_results($filter_year = '', $filter_exam = '', $filter_class = '') {
    global $wpdb;
    $educare_results = $wpdb->prefix . "educare_results";
    
    $global_remarks = get_option('educare_global_master_mistress_remarks', array('enabled' => 'no'));
    
    if ($global_remarks['enabled'] !== 'yes') {
        return array(
            'success' => false,
            'message' => 'Global master/mistress remarks are not enabled'
        );
    }
    
    // Build WHERE clause with filters - MUST have at least one filter
    $where_conditions = array();
    $where_params = array();
    
    // Add filter conditions
    if (!empty($filter_year)) {
        $where_conditions[] = "Year = %s";
        $where_params[] = $filter_year;
    }
    
    if (!empty($filter_exam)) {
        $where_conditions[] = "Exam = %s";
        $where_params[] = $filter_exam;
    }
    
    if (!empty($filter_class)) {
        $where_conditions[] = "Class = %s";
        $where_params[] = $filter_class;
    }
    
    // Safety check: Require at least one filter to prevent accidental mass updates
    if (empty($where_conditions)) {
        return array(
            'success' => false,
            'message' => 'ERROR: At least one filter (Year, Exam, or Class) is required to prevent accidental updates to all results. Please select at least one filter.',
            'updated' => 0,
            'errors' => 0
        );
    }
    
    // Build final WHERE clause
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get results
    $query = $wpdb->prepare("SELECT * FROM $educare_results $where_clause", $where_params);
    $results = $wpdb->get_results($query);
    
    if (!$results) {
        return array(
            'success' => true,
            'message' => 'No existing results found to update with the selected filters',
            'updated' => 0,
            'errors' => 0
        );
    }
    
    $updated = 0;
    $errors = 0;
    
    foreach ($results as $result) {
        try {
            // Check if there's a Master/Mistress assigned to this class
            $class_name = $result->Class ?? '';
            if (empty($class_name)) {
                continue; // No class specified, skip
            }
            
            $class_master_mistress = educare_get_class_master_mistress($class_name);
            if (!$class_master_mistress) {
                continue; // No Master/Mistress assigned to this class, skip
            }
            
            $others_data = json_decode($result->Others, true);
            if (!$others_data) {
                $others_data = array();
            }
            
            $subject_data = json_decode($result->Subject, true);
            $average_marks = ($subject_data && is_array($subject_data))
                ? educare_calculate_student_average_percent_from_subjects_array($subject_data)
                : 0;
            
            // Generate comment
            $comment = educare_generate_master_mistress_comment($average_marks);
            
            // Debug: Log the calculated average for verification
            error_log("Educare: Master/Mistress remarks (existing) - Calculated average: " . $average_marks . " for student ID: " . $result->id . " comment: " . $comment);
            
            // Get the Master/Mistress name from global settings (preferred) or user display name (fallback)
            $master_mistress_name = $global_remarks['master_mistress_name'] ?? '';
            if (empty($master_mistress_name)) {
                $master_mistress_user = get_user_by('id', $class_master_mistress->user_id);
                $master_mistress_name = $master_mistress_user ? $master_mistress_user->display_name : '';
            }
            
            // Apply master/mistress remarks
            if (!isset($others_data['remarks'])) {
                $others_data['remarks'] = array();
            }
            
            $others_data['remarks']['master_mistress'] = array(
                'name' => $master_mistress_name,
                'signature' => $global_remarks['master_mistress_signature'] ?? '',
                'comments' => $comment,
                'date' => current_time('Y-m-d')
            );
            
            // Update database
            $update_result = $wpdb->update(
                $educare_results,
                array('Others' => json_encode($others_data)),
                array('id' => $result->id),
                array('%s'),
                array('%d')
            );
            
            if ($update_result !== false) {
                $updated++;
            } else {
                $errors++;
            }
            
        } catch (Exception $e) {
            $errors++;
        }
    }
    
    return array(
        'success' => true,
        'message' => 'Successfully updated existing results with global master/mistress remarks',
        'updated' => $updated,
        'errors' => $errors
    );
}

/**
 * Get global master/mistress remarks status
 */
function educare_get_global_master_mistress_remarks_status() {
    return get_option('educare_global_master_mistress_remarks', array('enabled' => 'no'));
}

/**
 * ### Apply Global Remarks to Existing Results
 * 
 * Utility function to apply global principal remarks to existing results with optional filtering
 * 
 * @since 1.4.2
 * @param string $filter_year Optional. Filter results by Year/Session. Empty string for all years.
 * @param string $filter_exam Optional. Filter results by Exam/Term. Empty string for all exams.
 * @return array Results of the operation with success status, message, updated count, and error count
 */
function educare_apply_global_remarks_to_existing_results($filter_year = '', $filter_exam = '') {
    global $wpdb;
    $educare_results = $wpdb->prefix . 'educare_results';
    
    $global_remarks = get_option('educare_global_principal_remarks', array());
    if (empty($global_remarks) || $global_remarks['enabled'] !== 'yes') {
        return array(
            'success' => false,
            'message' => 'Global principal remarks are not enabled.',
            'updated' => 0,
            'errors' => 0
        );
    }
    
    // Build query with filters
    $where_clauses = array();
    $where_values = array();
    
    if (!empty($filter_year)) {
        $where_clauses[] = "Year = %s";
        $where_values[] = $filter_year;
    }
    
    if (!empty($filter_exam)) {
        $where_clauses[] = "Exam = %s";
        $where_values[] = $filter_exam;
    }
    
    // Safety check: Require at least one filter to prevent accidental mass updates
    if (empty($where_clauses)) {
        return array(
            'success' => false,
            'message' => 'ERROR: At least one filter (Year or Exam) is required to prevent accidental updates to all results. Please select at least one filter.',
            'updated' => 0,
            'errors' => 0
        );
    }
    
    // Build the query
    $query = "SELECT * FROM $educare_results WHERE " . implode(" AND ", $where_clauses);
    $query = $wpdb->prepare($query, $where_values);
    
    // Get filtered results
    $results = $wpdb->get_results($query);
    
    if (!$results) {
        $filter_info = '';
        if (!empty($filter_year) || !empty($filter_exam)) {
            $filter_info = ' matching the selected filters';
        }
        return array(
            'success' => false,
            'message' => 'No results found' . $filter_info . ' in database.',
            'updated' => 0,
            'errors' => 0
        );
    }
    
    $updated = 0;
    $errors = 0;
    
    foreach ($results as $result) {
        try {
            $average_marks = 0;
            if (!empty($result->Subject)) {
                $subjects = json_decode($result->Subject, true);
                if (is_array($subjects)) {
                    $average_marks = educare_calculate_student_average_percent_from_subjects_array($subjects);
                }
            }

            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                error_log('Educare: Principal bulk apply - result id ' . $result->id . ', average: ' . $average_marks);
            }
            
            // Generate automatic comment
            $auto_comment = educare_generate_principal_comment($average_marks);
            
            // Prepare remarks data
            $remarks = array(
                'principal' => array(
                    'comments' => $auto_comment,
                    'name' => $global_remarks['principal_name'] ?? '',
                    'date' => current_time('Y-m-d'),
                    'signature' => $global_remarks['principal_signature'] ?? ''
                )
            );
            
            // Update or create Others field - preserve existing Master/Mistress remarks
            $others = array();
            if (!empty($result->Others)) {
                $others = json_decode($result->Others, true);
                if (!is_array($others)) {
                    $others = array();
                }
            }
            
            // Preserve existing remarks structure and only update principal remarks
            if (!isset($others['remarks'])) {
                $others['remarks'] = array();
            }
            
            // Merge principal remarks with existing remarks (preserve Master/Mistress remarks)
            $others['remarks'] = array_merge($others['remarks'], $remarks);
            $updated_others = json_encode($others);
            
            // Update the result
            $update_result = $wpdb->update(
                $educare_results,
                array('Others' => $updated_others),
                array('id' => $result->id)
            );
            
            if ($update_result !== false) {
                $updated++;
            } else {
                $errors++;
            }
            
        } catch (Exception $e) {
            $errors++;
        }
    }
    
    // Build filter description for message
    $filter_desc = '';
    if (!empty($filter_year) || !empty($filter_exam)) {
        $filters = array();
        if (!empty($filter_year)) {
            $filters[] = "Year: $filter_year";
        }
        if (!empty($filter_exam)) {
            $filters[] = "Exam: $filter_exam";
        }
        $filter_desc = ' (' . implode(', ', $filters) . ')';
    }
    
    return array(
        'success' => true,
        'message' => "Successfully updated $updated results with global principal remarks" . $filter_desc . ".",
        'updated' => $updated,
        'errors' => $errors
    );
}


// Dont't close

// Ensure master_mistress_assignments table exists on plugin load
add_action('plugins_loaded', 'educare_ensure_master_mistress_assignments_table');

/**
 * Ensure the master_mistress_assignments table exists
 */
function educare_ensure_master_mistress_assignments_table() {
    global $wpdb;
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    // Check if table exists
    if ($wpdb->get_var("SHOW TABLES LIKE '$table'") != $table) {
        // Table doesn't exist, create it
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table (
            `id` mediumint(11) NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) NOT NULL,
            `user_login` varchar(60) NOT NULL,
            `class_name` varchar(80) NOT NULL,
            `assigned_date` datetime DEFAULT CURRENT_TIMESTAMP,
            `status` varchar(20) DEFAULT 'active',
            `assignment_scope` varchar(20) DEFAULT 'both',
            PRIMARY KEY (id),
            UNIQUE KEY unique_user_class_scope (user_id, class_name, assignment_scope)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Log table creation for debugging
        error_log("Educare: Created master_mistress_assignments table: $table");
        
        return true;
    }
    
    // Ensure new column exists on previously created tables
    $columns = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'assignment_scope'");
    if (empty($columns)) {
        // Best-effort alter; ignore errors if it already exists
        $wpdb->query("ALTER TABLE $table ADD COLUMN assignment_scope varchar(20) DEFAULT 'both'");
        // Drop old unique key if present, then add new scoped key
        $wpdb->query("ALTER TABLE $table DROP INDEX unique_user_class");
        $wpdb->query("ALTER TABLE $table ADD UNIQUE INDEX unique_user_class_scope (user_id, class_name, assignment_scope)");
    }

    return false;
}

/**
 * Manually create the master_mistress_assignments table (for testing/debugging)
 */
function educare_create_master_mistress_assignments_table() {
    return educare_ensure_master_mistress_assignments_table();
}

/**
 * Assign a Master/Mistress to a specific class
 */
function educare_assign_master_mistress_to_class($user_id, $class_name, $assignment_scope = 'both') {
    global $wpdb;
    
    // Ensure table exists
    educare_ensure_master_mistress_assignments_table();
    
    $user = get_user_by('id', $user_id);
    if (!$user) {
        return false;
    }
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    // Check if assignment already exists
    $existing = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE user_id = %d AND class_name = %s AND assignment_scope = %s",
        $user_id, $class_name, $assignment_scope
    ));
    
    if ($existing) {
        // Update existing assignment
        $result = $wpdb->update(
            $table,
            array(
                'status' => 'active',
                'assigned_date' => current_time('mysql')
            ),
            array('user_id' => $user_id, 'class_name' => $class_name, 'assignment_scope' => $assignment_scope),
            array('%s', '%s'),
            array('%d', '%s', '%s')
        );
    } else {
        // Create new assignment
        $result = $wpdb->insert(
            $table,
            array(
                'user_id' => $user_id,
                'user_login' => $user->user_login,
                'class_name' => $class_name,
                'status' => 'active',
                'assignment_scope' => $assignment_scope
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );
    }
    
    return $result !== false;
}

/**
 * Remove a Master/Mistress assignment from a class
 */
function educare_remove_master_mistress_from_class($user_id, $class_name, $assignment_scope = 'both') {
    global $wpdb;
    
    // Ensure table exists
    educare_ensure_master_mistress_assignments_table();
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    $class_name = trim($class_name);

    $result = $wpdb->update(
        $table,
        array('status' => 'inactive'),
        array('user_id' => $user_id, 'class_name' => $class_name, 'assignment_scope' => $assignment_scope),
        array('%s'),
        array('%d', '%s', '%s')
    );
    // Only treat as success when at least one row changed
    if ($result && $result > 0) {
        return true;
    }
    
    // Fallback: explicitly handle legacy rows with NULL scope using a direct query
    $legacy = $wpdb->query($wpdb->prepare(
        "UPDATE $table SET status='inactive' WHERE user_id=%d AND class_name=%s AND (assignment_scope IS NULL OR assignment_scope=%s)",
        $user_id, $class_name, $assignment_scope
    ));
    if ($legacy && $legacy > 0) return true;

    // As a last resort, hard delete matching rows (handles corrupted status values)
    $deleted = $wpdb->query($wpdb->prepare(
        "DELETE FROM $table WHERE user_id=%d AND class_name=%s AND (assignment_scope=%s OR assignment_scope IS NULL)",
        $user_id, $class_name, $assignment_scope
    ));
    if ($deleted && $deleted > 0) return true;
    
    return false;
}

/**
 * Get all classes assigned to a Master/Mistress
 */
function educare_get_master_mistress_classes($user_id, $assignment_scope = null) {
    global $wpdb;
    
    // Ensure table exists
    educare_ensure_master_mistress_assignments_table();
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    if ($assignment_scope) {
        // Return classes for explicit scope, universal 'both', or NULL (legacy assignments)
        $classes = $wpdb->get_col($wpdb->prepare(
            "SELECT class_name FROM $table WHERE user_id = %d AND status = 'active' AND (assignment_scope = %s OR assignment_scope = 'both' OR assignment_scope IS NULL)",
            $user_id, $assignment_scope
        ));
        
        // If no classes found with scope filter, fallback to unscoped query for backward compatibility
        if (empty($classes)) {
            $classes = $wpdb->get_col($wpdb->prepare(
                "SELECT class_name FROM $table WHERE user_id = %d AND status = 'active'",
                $user_id
            ));
        }
    } else {
        $classes = $wpdb->get_col($wpdb->prepare(
            "SELECT class_name FROM $table WHERE user_id = %d AND status = 'active'",
            $user_id
        ));
    }
    
    return $classes;
}

/**
 * Get the Master/Mistress assigned to a specific class
 */
function educare_get_class_master_mistress($class_name) {
    global $wpdb;
    
    // Ensure table exists
    educare_ensure_master_mistress_assignments_table();
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    $assignment = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE class_name = %s AND status = 'active'",
        $class_name
    ));
    
    return $assignment;
}

/**
 * Get all available classes from the database
 */
function educare_get_all_classes() {
    // Use the existing Educare function to get class data
    $class_data = educare_check_settings('Class');
    
    if ($class_data && is_object($class_data)) {
        // Convert object to array and get class names (keys)
        $classes = array_keys((array) $class_data);
        return $classes;
    }
    
    return array();
}

/**
 * Get classes filtered by user access (only assigned classes for non-administrators)
 */
function educare_get_user_accessible_classes($user_id = null, $assignment_scope = null) {
    // If no user ID provided, get current user
    if ($user_id === null) {
        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
    }
    
    // Administrators, exam admins, and users with comprehensive filters access can see all classes
    if (current_user_can('manage_options') || current_user_can('educare_examadmin') || current_user_can('manage_educare_exams') || current_user_can('access_educare_comprehensive_filters')) {
        return educare_get_all_classes();
    }
    
    // For non-administrators, only return assigned classes
    // Auto-detect scope if not provided based on current admin page
    if ($assignment_scope === null && is_admin() && isset($_GET['page'])) {
        $page = sanitize_text_field($_GET['page']);
        if ( function_exists( 'educare_admin_page_slug_matches' ) ) {
            if ( educare_admin_page_slug_matches( 'educare-all-results', $page ) || educare_admin_page_slug_matches( 'educare-mark-sheet', $page ) ) {
                $assignment_scope = 'results';
            } elseif ( educare_admin_page_slug_matches( 'educare-all-students', $page ) ) {
                $assignment_scope = 'students';
            }
        } elseif ($page === 'educare-all-results' || $page === 'educare_all-results' || $page === 'educare-mark-sheet' || $page === 'educare_mark-sheet') {
            $assignment_scope = 'results';
        } elseif ($page === 'educare-all-students' || $page === 'educare_all-students') {
            $assignment_scope = 'students';
        }
    }

    $assigned_classes = educare_get_master_mistress_classes($user_id, $assignment_scope);
    
    // If user has no assigned classes, return empty array
    if (empty($assigned_classes)) {
        return array();
    }
    
    return $assigned_classes;
}

/**
 * Check if a user is assigned to a specific class as Master/Mistress
 */
function educare_is_user_master_mistress_of_class($user_id, $class_name) {
    global $wpdb;
    
    // Ensure table exists
    educare_ensure_master_mistress_assignments_table();
    
    $table = $wpdb->prefix . 'educare_master_mistress_assignments';
    
    $assignment = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE user_id = %d AND class_name = %s AND status = 'active'",
        $user_id, $class_name
    ));
    
    return $assignment !== null;
}

/**
 * Normalize scope values for consistent storage and lookup.
 */
function educare_normalize_mm_scope_value($value) {
    return trim((string) wp_strip_all_tags($value));
}

/**
 * Build storage key for scoped master/mistress signature settings.
 * Uses a hash so Arabic and other non-ASCII class names work correctly.
 */
function educare_scoped_mm_signature_key($class_name, $year, $exam) {
    $payload = educare_normalize_mm_scope_value($class_name) . '|'
        . educare_normalize_mm_scope_value($year) . '|'
        . educare_normalize_mm_scope_value($exam);

    return 'mm_' . md5($payload);
}

/**
 * Find a scoped signature record by class, year, and exam values.
 */
function educare_find_scoped_master_mistress_signature_record($class_name, $year, $exam) {
    $records = educare_get_scoped_master_mistress_signatures();
    $key = educare_scoped_mm_signature_key($class_name, $year, $exam);

    if (isset($records[$key]) && is_array($records[$key])) {
        return $records[$key];
    }

    $target_class = educare_normalize_mm_scope_value($class_name);
    $target_year = educare_normalize_mm_scope_value($year);
    $target_exam = educare_normalize_mm_scope_value($exam);

    foreach ($records as $record) {
        if (!is_array($record)) {
            continue;
        }

        if (educare_normalize_mm_scope_value($record['class_name'] ?? '') === $target_class
            && educare_normalize_mm_scope_value($record['year'] ?? '') === $target_year
            && educare_normalize_mm_scope_value($record['exam'] ?? '') === $target_exam) {
            return $record;
        }
    }

    return null;
}

/**
 * Re-key legacy scoped signature records that used sanitize_key().
 */
function educare_migrate_scoped_master_mistress_signatures() {
    $records = get_option('educare_scoped_master_mistress_signatures', array());
    if (!is_array($records) || empty($records)) {
        return;
    }

    $migrated = array();
    $changed = false;

    foreach ($records as $record) {
        if (!is_array($record)) {
            continue;
        }

        $class_name = $record['class_name'] ?? '';
        $year = $record['year'] ?? '';
        $exam = $record['exam'] ?? '';

        if ($class_name === '' || $year === '' || $exam === '') {
            continue;
        }

        $new_key = educare_scoped_mm_signature_key($class_name, $year, $exam);
        $migrated[$new_key] = $record;

        if (!isset($records[$new_key]) || $records[$new_key] !== $record) {
            $changed = true;
        }
    }

    if ($changed) {
        update_option('educare_scoped_master_mistress_signatures', $migrated);
    }
}

/**
 * Get all scoped master/mistress signature records.
 */
function educare_get_scoped_master_mistress_signatures() {
    educare_migrate_scoped_master_mistress_signatures();

    $records = get_option('educare_scoped_master_mistress_signatures', array());
    return is_array($records) ? $records : array();
}

/**
 * Get scoped master/mistress signature for a class, year, and exam.
 */
function educare_get_scoped_master_mistress_signature($class_name, $year, $exam) {
    if (empty($class_name) || empty($year) || empty($exam)) {
        return null;
    }

    return educare_find_scoped_master_mistress_signature_record($class_name, $year, $exam);
}

/**
 * Save scoped master/mistress signature for a class, year, and exam.
 */
function educare_save_scoped_master_mistress_signature($class_name, $year, $exam, $data, $user_id = null) {
    if (empty($class_name) || empty($year) || empty($exam)) {
        return false;
    }

    if ($user_id === null) {
        $user_id = get_current_user_id();
    }

    if (!current_user_can('manage_options') && !educare_can_edit_master_mistress_remarks_for_class($class_name)) {
        return false;
    }

    $records = educare_get_scoped_master_mistress_signatures();
    $key = educare_scoped_mm_signature_key($class_name, $year, $exam);

    $records[$key] = array(
        'class_name' => educare_normalize_mm_scope_value($class_name),
        'year' => educare_normalize_mm_scope_value($year),
        'exam' => educare_normalize_mm_scope_value($exam),
        'user_id' => (int) $user_id,
        'name' => sanitize_text_field($data['name'] ?? ''),
        'signature' => esc_url_raw($data['signature'] ?? ''),
        'date' => sanitize_text_field($data['date'] ?? current_time('Y-m-d')),
        'updated_at' => current_time('mysql'),
    );

    $updated = update_option('educare_scoped_master_mistress_signatures', $records);

    return $updated || educare_get_scoped_master_mistress_signature($class_name, $year, $exam) !== null;
}

/**
 * Resolve master/mistress name, signature, and date for a result context.
 * Scoped (class + year + exam) settings take priority over global settings.
 */
function educare_resolve_master_mistress_signature($class_name, $year = '', $exam = '') {
    $scoped = educare_get_scoped_master_mistress_signature($class_name, $year, $exam);
    if ($scoped && (!empty($scoped['name']) || !empty($scoped['signature']))) {
        return array(
            'name' => $scoped['name'] ?? '',
            'signature' => $scoped['signature'] ?? '',
            'date' => !empty($scoped['date']) ? $scoped['date'] : current_time('Y-m-d'),
            'source' => 'scoped',
        );
    }

    $global_remarks = get_option('educare_global_master_mistress_remarks', array('enabled' => 'no'));
    if (!empty($global_remarks) && ($global_remarks['enabled'] ?? 'no') === 'yes') {
        $name = $global_remarks['master_mistress_name'] ?? '';
        if (empty($name)) {
            $class_master_mistress = educare_get_class_master_mistress($class_name);
            if ($class_master_mistress) {
                $master_mistress_user = get_user_by('id', $class_master_mistress->user_id);
                $name = $master_mistress_user ? $master_mistress_user->display_name : '';
            }
        }

        return array(
            'name' => $name,
            'signature' => $global_remarks['master_mistress_signature'] ?? '',
            'date' => current_time('Y-m-d'),
            'source' => 'global',
        );
    }

    return null;
}

/**
 * Apply scoped master/mistress signature to existing results for a class, year, and exam.
 */
function educare_apply_scoped_master_mistress_signature_to_results($class_name, $year, $exam, $inline_data = null) {
    global $wpdb;

    if (empty($class_name) || empty($year) || empty($exam)) {
        return array(
            'success' => false,
            'message' => 'Class, Year, and Exam are all required.',
            'updated' => 0,
            'errors' => 0,
        );
    }

    $scoped = educare_get_scoped_master_mistress_signature($class_name, $year, $exam);

    if ((!$scoped || (empty($scoped['name']) && empty($scoped['signature']))) && is_array($inline_data)) {
        $inline_name = sanitize_text_field($inline_data['name'] ?? '');
        $inline_signature = esc_url_raw($inline_data['signature'] ?? '');
        $inline_date = sanitize_text_field($inline_data['date'] ?? current_time('Y-m-d'));

        if (!empty($inline_name) || !empty($inline_signature)) {
            educare_save_scoped_master_mistress_signature(
                $class_name,
                $year,
                $exam,
                array(
                    'name' => $inline_name,
                    'signature' => $inline_signature,
                    'date' => $inline_date,
                )
            );
            $scoped = educare_get_scoped_master_mistress_signature($class_name, $year, $exam);
        }
    }

    if (!$scoped || (empty($scoped['name']) && empty($scoped['signature']))) {
        return array(
            'success' => false,
            'message' => 'No saved signature found. Enter your name, upload a signature, then click Save Class Signature (or Apply again).',
            'updated' => 0,
            'errors' => 0,
        );
    }

    if (!current_user_can('manage_options')) {
        $class_master_mistress = educare_get_class_master_mistress($class_name);
        if (!$class_master_mistress) {
            return array(
                'success' => false,
                'message' => 'No Master/Mistress is assigned to this class.',
                'updated' => 0,
                'errors' => 0,
            );
        }
    }

    $educare_results = $wpdb->prefix . 'educare_results';
    $results = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $educare_results WHERE Class = %s AND Year = %s AND Exam = %s",
        $class_name,
        $year,
        $exam
    ));

    if (!$results) {
        return array(
            'success' => true,
            'message' => 'No results found for the selected class, year, and exam.',
            'updated' => 0,
            'errors' => 0,
        );
    }

    $updated = 0;
    $errors = 0;

    foreach ($results as $result) {
        try {
            $others_data = json_decode($result->Others, true);
            if (!$others_data) {
                $others_data = array();
            }

            $subject_data = json_decode($result->Subject, true);
            $average_marks = ($subject_data && is_array($subject_data))
                ? educare_calculate_student_average_percent_from_subjects_array($subject_data)
                : 0;

            $comment = educare_generate_master_mistress_comment($average_marks);

            if (!isset($others_data['remarks'])) {
                $others_data['remarks'] = array();
            }

            $others_data['remarks']['master_mistress'] = array(
                'name' => $scoped['name'] ?? '',
                'signature' => $scoped['signature'] ?? '',
                'comments' => $comment,
                'date' => !empty($scoped['date']) ? $scoped['date'] : current_time('Y-m-d'),
            );

            $update_result = $wpdb->update(
                $educare_results,
                array('Others' => wp_json_encode($others_data)),
                array('id' => $result->id),
                array('%s'),
                array('%d')
            );

            if ($update_result !== false) {
                $updated++;
            } else {
                $errors++;
            }
        } catch (Exception $e) {
            $errors++;
        }
    }

    return array(
        'success' => true,
        'message' => 'Applied class signature to existing results.',
        'updated' => $updated,
        'errors' => $errors,
    );
}

