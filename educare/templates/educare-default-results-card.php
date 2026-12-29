<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Processes and calculates various student result details using the default result system.
 *
 * This function takes a student data object and performs calculations for result-related details such as combined marks,
 * class average, highest and lowest marks in the class, position out of all students, and overall GPA. It utilizes the
 * predefined `StudentResult` class to perform these calculations. The function also updates subject data based on a
 * provided template, including auto-generated fields like GPA and grade. The modified student data object is returned
 * after processing.
 *
 * @param object $print The student data object containing details like marks, subjects, and remarks.
 * @return object The modified student data object with calculated result details and updated subject data.
 */
function educare_process_default_result_system($print) {
	$print->Details = json_decode($print->Details);
	$print->Others = json_decode($print->Others);
	$Subject = json_decode($print->Subject);

	// Prefill empty 1st/2nd Term columns from earlier exams so report cards stay correct
	// even when those values were never persisted on the third-term row.
	if ( $Subject && function_exists( 'educare_enrich_subject_map_with_prior_term_scores' ) ) {
		$subject_map = json_decode( wp_json_encode( $Subject ), true );
		if ( is_array( $subject_map ) ) {
			$class = isset( $print->Class ) ? (string) $print->Class : '';
			$year  = isset( $print->Year ) ? (string) $print->Year : '';
			$exam  = isset( $print->Exam ) ? (string) $print->Exam : '';
			$group = isset( $print->Group ) ? (string) $print->Group : '';
			$roll  = isset( $print->Roll_No ) ? (string) $print->Roll_No : '';
			$regi  = isset( $print->Regi_No ) ? (string) $print->Regi_No : '';
			educare_enrich_subject_map_with_prior_term_scores( $subject_map, $class, $year, $exam, $group, $roll, $regi, false, isset( $print->Name ) ? (string) $print->Name : '' );
			$Subject = json_decode( wp_json_encode( $subject_map ) );
		}
	}

	if ($Subject) {
		// We use Educare pre build class StudentResult(). So we just provide student data ($print) into StudentResult() for getting combineMarks, classAverage, highestInClass, lowestInClass, positionOutofAllStudents. also getAllStudent to get all students based on Class, Exam, Year
		$student = new StudentResult($print);
		// Calculate combined marks and class average
		$combineMarks = $student->combineMarks(null, true, array('marks'));
		// Set 'Result' and 'GPA' properties based on student's status
		$print->Result = $student->getStatus('Result', $combineMarks);
		$print->GPA = $student->getStatus('GPA', $combineMarks);

		// Fetch terms and fields based on a template
		$terms = educare_get_template_data('fields', false);

		// Process and update subject data based on the template
		foreach ($Subject as $subject => $fields) {
			foreach ($terms as $term => $termInfo) {
				if (property_exists($fields, $term)) {
					$value = sanitize_text_field($fields->$term);
				} else {
					$value = '';
				}

				// Handle auto-generated fields (e.g., GPA, grade, combine, etc.)
				if ($termInfo['auto'] == 'on') {
					if ($term == 'gpa' or $term == 'grade') {
						// $value = $combineMarks[$subject];
						$value = sanitize_text_field($fields->marks);
						
						if ($term == 'gpa') {
							$value = educare_letter_grade($value, true);
						} else {
							$value = educare_letter_grade($value);
						}
					}
				}

				// Update the subject's term with the calculated value
				$Subject->$subject->$term = $value;
			}
		}

		// Update the $print object with the modified subject data
		$print->Subject = $Subject;
	}

	// Return the modified student data object
	return $print;
}



/**
 * Generates a table displaying student's marks for different terms along with optional remarks and rattings.
 *
 * This function constructs a table layout to display a student's marks for different terms and subjects. It fetches
 * template data for terms fields and displays the default grades and terms. Additionally, if the 'rattings_system'
 * is enabled, it displays remarks and rattings in separate tables. The function provides a comprehensive view of the
 * student's performance and optional remarks through a visually organized table.
 *
 * @param object $student_data The object containing student's data including subjects, marks, and remarks.
 * @return void
 */
function educare_get_marks_terms($student_data) {
	// Extract subject data from the student_data object
	$subject = $student_data->Subject;
	
	// Fetch template data for terms fields (optional: hide term breakdown columns on card only)
	$terms = educare_get_template_data('fields', false);
	if ( function_exists( 'educare_filter_template_terms_for_grade_sheet_display' ) ) {
		$terms = educare_filter_template_terms_for_grade_sheet_display( $terms );
	}

	// Fetch results_card data and checked grade_sheet data
	$results_card = educare_check_status('results_card');
	$default_terms = educare_checked_data($results_card->grade_sheet, false);
	$default_terms = json_decode(json_encode($default_terms), true);

	// Display the title and subtitle if 'grade_sheet' is defined in template data
	if (key_exists('grade_sheet', $default_terms)) {
			$subtitle = '';

			if (key_exists('subtitle', $default_terms['grade_sheet'])) {
				$subtitle = $default_terms['grade_sheet']['subtitle'];
				if ($subtitle) {
					$subtitle = '<small clss="subtitle">' . esc_html__($subtitle, 'educare') . '</small>';
				}
			}

			echo '<h2 class="head">' . esc_html__($default_terms['grade_sheet']['title'], 'educare') . wp_kses_post($subtitle) . '</h2>';
	}

	// Initialize variables for ratings data (JSON key Ratings; legacy Rattings still read).
	$rattings = $fullWidth = '';
	$rattings_system = educare_check_status('rattings_system');
	$rattings_mode    = function_exists( 'educare_get_rattings_display_mode' ) ? educare_get_rattings_display_mode() : 'default';
	$others           = null;

	if ( $rattings_system == 'checked' && property_exists( $student_data, 'Others' ) ) {
		$others = $student_data->Others;
		if ( function_exists( 'educare_get_others_ratings_root' ) ) {
			$rattings = educare_get_others_ratings_root( $others );
		} elseif ( is_object( $others ) && property_exists( $others, 'Rattings' ) ) {
			$rattings = $others->Rattings;
		}
	}

	// Set full width class if rattings data is not available, or skill layout uses a wide block below
	if (!$rattings || 'skill_score' === $rattings_mode) {
		$fullWidth = 'w-100';
	}

	$marks_col_class = ( 'skill_score' === $rattings_mode ) ? 'col-md-12' : 'col-md-9';

	// Start HTML output for the main grade sheet table
	?>
	<div class="row">
		<div class="<?php echo esc_attr( $marks_col_class . ' ' . $fullWidth ); ?>">
			<div class="table-responsive">
				<table class="grade_sheet list">
					<thead>
						<tr>
							<?php
							// Generate table headers for default_terms and terms
							educare_grade_sheet_th($default_terms);
							educare_grade_sheet_th($terms);
							// Uncomment the line below to add an extra header
							// echo '<th>Some Extra Header</th>';
							?>
						</tr>
					</thead>

					<tbody>
						<?php
						if ($subject) {
							// Initialize serial number for subjects
							$serialNo = 1;

							// Loop through each subject and its fields
							foreach ($subject as $sub_name => $fields) {
								$optional = $value = '';
								
								// Check if optional field is defined for the subject
								if (property_exists($fields, 'optional')) {
									$optional = educare_check_status('optional_sybmbol');
									$optional = sanitize_text_field($fields->optional) ? ' ' . $optional : '';
								}

								// Start a new row for each subject
								echo '<tr>';

								// Loop through default_terms and display the corresponding data
								foreach ($default_terms as $term => $termInfo) {
									if ($term == 'grade_sheet') continue;
									if ($term == 'no') echo '<td>' . esc_html($serialNo++) . '</td>';
									if ($term == 'subject') echo '<td>' . esc_html($sub_name . $optional) . '</td>';

									if (property_exists($fields, $term)) {
										echo '<td>' . esc_html__($fields->$term, 'educare') . '</td>';
									}
								}

								// Loop through terms and display corresponding data
								foreach ($terms as $term => $termInfo) {
									if (property_exists($fields, $term)) {
										if ($term == 'gpa' or $term == 'grade') {
											$value = wp_kses_post($fields->$term);
										} else {
											$value = sanitize_text_field($fields->$term);
										}
									}

									echo '<td>' . wp_kses_post($value) . '</td>';
								}

								// End row for the subject
								echo '</tr>';
							}
						} else {
							// Subject not found
							$span = count($default_terms) + count($terms);
							echo '<tr><td colspan="' . esc_attr($span) . '">'.__('No Data', 'educare').'</td></tr>';
						}
						?>
					</tbody>
				</table>
			</div>
		</div>

		<?php
		// Ratings system — default layout: sidebar; skill layout: separate full-width row below
		if ( $rattings && 'skill_score' !== $rattings_mode && function_exists( 'educare_get_skill_rattings_schema' ) && function_exists( 'educare_skill_rattings_stored_value' ) ) {
			echo '<div class="col-md-3">';

			$schema_side = educare_get_skill_rattings_schema();
			foreach ( $schema_side as $gkey_side => $group_side ) {
				$items_side = isset( $group_side['items'] ) ? $group_side['items'] : array();
				$title_side = isset( $group_side['title'] ) ? $group_side['title'] : $gkey_side;
				if ( ! $items_side ) {
					continue;
				}
				echo '<div class="table-responsive">
				<table class="grade_sheet rattings">
				<thead>
					<tr>
						<th>' . esc_html( $title_side ) . '</th>
						<th>' . esc_html__( 'Ratings', 'educare' ) . '</th>
					</tr>
				</thead>
				<tbody>
				';

				foreach ( $items_side as $ikey_side => $ilabel_side ) {
					$cell_val = educare_skill_rattings_stored_value( $others, $gkey_side, $ikey_side, $ilabel_side );
					echo '<tr>
						<td>' . esc_html( $ilabel_side ) . '</td>
						<td class="rattings-status">' . esc_html( $cell_val ) . '</td>
					</tr>';
				}

				echo '</tbody></table></div>';
			}
			echo '</div>';
		} elseif ( ! $rattings && $rattings_system == 'checked' && 'skill_score' !== $rattings_mode ) {
			// Display a message if rattings are not available (default layout only; skill layout handles empty below)
			echo '<div class="text-center text-danger">'.__('Rating data not found', 'educare').'</div>';
		}
		?>
	</div>
	<?php
	if ( $rattings && 'skill_score' === $rattings_mode && function_exists( 'educare_get_skill_rattings_schema' ) && function_exists( 'educare_skill_rattings_stored_value' ) ) {
		$schema = educare_get_skill_rattings_schema();
		$mgmt_ratings = educare_check_settings( 'Rattings' );
		$scores = array( '5', '4', '3', '2', '1' );
		echo '<div class="row"><div class="col-md-12"><div class="table-responsive educare-skill-rattings-public-wrap">';
		foreach ( $schema as $gkey => $group ) {
			$meta = function_exists( 'educare_skill_ratings_group_display_meta' )
				? educare_skill_ratings_group_display_meta( $mgmt_ratings, $gkey, $group )
				: array( 'title' => $group['title'], 'items' => $group['items'] );
			echo '<table class="grade_sheet rattings" style="width:100%;margin-bottom:12px;">';
			echo '<thead><tr><th colspan="' . esc_attr( (string) ( 2 + count( $scores ) ) ) . '" style="text-align:center;background:#cfe8e8;">' . esc_html( $meta['title'] ) . '</th></tr>';
			echo '<tr><th>' . esc_html__( 'No.', 'educare' ) . '</th><th>' . esc_html__( 'Item', 'educare' ) . '</th>';
			foreach ( $scores as $sc ) {
				echo '<th style="text-align:center;">' . esc_html( $sc ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			$n = 1;
			foreach ( $meta['items'] as $ikey => $ilabel ) {
				$val = educare_skill_rattings_stored_value( $others, $gkey, $ikey, $ilabel );
				echo '<tr><td>' . esc_html( (string) $n++ ) . '</td><td>' . esc_html( $ilabel ) . '</td>';
				foreach ( $scores as $sc ) {
					$mark = ( $val !== '' && (string) $val === (string) $sc ) ? '&#10003;' : '';
					echo '<td style="text-align:center;border:1px solid #ddd;">' . ( $mark ? wp_kses_post( $mark ) : '&nbsp;' ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div></div></div>';
	} elseif ( $rattings_system == 'checked' && 'skill_score' === $rattings_mode && ! $rattings ) {
		echo '<div class="row"><div class="col-md-12"><div class="text-center text-danger">' . esc_html__( 'Rating data not found', 'educare' ) . '</div></div></div>';
	}
}


/**
 * function for default results card
 * 
 * How to customize educare results card?
 * For more info about custom results card (PREMIUM):
 * @link FixBD: https://fixbd.net/docs/educare/How-to-customize-educare-results-card
 * @see Plugin Dir: educare/includes/support/educare-custom-results-card.php
 *
 * @since 1.4.2
 * @last-update 1.4.2
 * 
 * @param object|array $print 							Students data
 * @param object|array $template_details 		Template details
 * @return mixed
 */

/**
 * Generates the default results card layout and displays student result details using the default results card template.
 *
 * This function is responsible for generating and displaying the results card layout for student result details. It takes a
 * student data object and template details as parameters. If template details are provided, it returns the default template
 * information. If a student data object is provided, it processes the data, calculates various result details, and displays
 * the results card layout with the student's information, marks, GPA, grades, and remarks. The function also handles the printing
 * of the results card. The generated layout is based on the default results card template and can be customized using the
 * provided template information.
 * 
 * How to customize educare results card?
 * For more info about custom results card (PREMIUM):
 * @link FixBD: https://fixbd.net/docs/educare/How-to-customize-educare-results-card
 * @see Plugin Dir: educare/includes/support/educare-custom-results-card.php
 *
 * @since 1.4.2
 * @last-update 1.4.2
 *
 * @param object|null $print The student data object containing details like marks, subjects, and remarks.
 * @param bool $template_details Optional. If true, returns the default template information. Default is false.
 * @param bool $sttings Optional. Not used in this function.
 * @return array|null The default template information if $template_details is true, otherwise null.
 */
function educare_default_results_card($print = null, $template_details = false, $sttings = false) {
	// Set template information (title or thumbnail)
	if (!$print && $template_details) {
		// Define all terms/fields
    $fields = array(
			'marks' => array(
				'title' => 'Marks',
				'subtitle' => 'Exam Marks',
				'status' => 'checked',
				'default_value' => '80',
				'placeholder' => '00',
				'type' => 'number',
				'auto' => 'off'
			),
			'term1' => array(
				'title' => '1st Term',
				'subtitle' => 'First Term Marks',
				'status' => 'unchecked',
				'default_value' => '0',
				'placeholder' => '00',
				'type' => 'number',
				'auto' => 'off'
			),
			'term2' => array(
				'title' => '2nd Term',
				'subtitle' => 'Second Term Marks',
				'status' => 'unchecked',
				'default_value' => '0',
				'placeholder' => '00',
				'type' => 'number',
				'auto' => 'off'
			),
			'cumulative_average' => array(
				'title' => 'Cumulative Average',
				'subtitle' => 'Average of All Terms',
				'status' => 'unchecked',
				'default_value' => '0',
				'placeholder' => '00',
				'type' => 'number',
				'auto' => 'on'
			),
			'gpa' => array(
				'title' => 'GPA',
				'subtitle' => 'Number Points',
				'status' => 'checked',
				'default_value' => '5',
				'placeholder' => '5',
				'type' => 'number',
				'auto' => 'on'
			),
			'grade' => array(
				'title' => 'Grade',
				'subtitle' => 'Letter Grade',
				'status' => 'checked',
				'default_value' => 'A+',
				'placeholder' => 'A+',
				'type' => 'text',
				'auto' => 'on'
			),
    );

		$template_info = array (
			'title' => 'Default Template',
			'thumbnail' => EDUCARE_URL . 'assets/img/default-results-template.jpg', // for default use EDUCARE_TEMPLATE_THUMBNAIL
			'fields' => $fields,
			'import' => true,
		);
		// return info
		return $template_info;
	}

	$student_data = educare_process_default_result_system($print);

	// For certificate template
	if ($print && $template_details) {
		return $student_data;
	}
	
	$banner = educare_check_status('banner');
	$info = educare_check_status('details');
	// Check requred fields data
	$requred = educare_check_status('display');
	// Getting all requered field key and title
	$requred_title = educare_requred_data($requred, true);

	$details = $student_data->Details;
	$others = $student_data->Others;

	?>
	<!-- Begin (Front-End) Results Body -->
	<div class="result_body default-template">
		<div class="results-container">
			<?php
			if (educare_check_status('show_banner') == 'checked') {?>
				<div class="fixbd-flex banner">
					<div>
						<?php
						$educare_banner_logo1 = educare_get_attachment( $banner->logo1, 'logo1' );
						if ( $educare_banner_logo1 ) {
							echo '<img src="' . esc_url( $educare_banner_logo1 ) . '" alt="">';
						}
						?>
					</div>
					<div class="title">
						<h1><?php echo esc_html($banner->title)?></h1>
						<p class="sub-title"><?php echo esc_html($banner->subtitle1)?></p>
						<p class="sub-title"><?php echo esc_html($banner->subtitle2)?></p>
						<p class="sub-title"><?php echo esc_html($banner->subtitle3)?></p>
					</div>
					<div>
						<?php
						$educare_banner_logo2 = educare_get_attachment( $banner->logo2, 'logo2' );
						if ( $educare_banner_logo2 ) {
							echo '<img src="' . esc_url( $educare_banner_logo2 ) . '" alt="">';
						}
						?>
					</div>
				</div>
				<?php
			}

			if (educare_check_status('student_info') == 'checked') {
				?>
				<div class="fixbd-flex student-photos">
					<div class="student-details">
						<div class="student-info-list">
							<?php
							$field = array (
								'Name',
								'Class',
								'Roll_No',
								'Regi_No',
								'Exam'
							);

							foreach ($field as $field_name) {
								if (key_exists($field_name, $requred_title)) {
									echo '
									<div class="info-row">
										<span class="info-label">'.esc_html__( $requred_title[$field_name], 'educare' ).'</span>
										<span class="info-separator">:</span>
										<span class="info-value">'.esc_html($print->$field_name).'</span>
									</div>
									';
								}
							}
							?>
						</div>
					</div>

					<?php
					// Admin can hide (students) name from result card
					if (key_exists('Name', $requred_title)) {
						echo "<h2 class='".esc_attr( $requred_title['Name'] )."'> ".esc_html($print->Name)."</h2>";
					}

					if (educare_check_status('photos') == 'checked') {
						echo '<div class="s-photos">';
						$Photos = isset($others->Photos) ? educare_get_attachment($others->Photos) : educare_get_attachment(null);
						echo "<div class='img'><img src='".esc_url($Photos)."' alt='".esc_attr($print->Name)."' width='100%'/></div>";
						echo '</div>';
					}
					?>
				</div>
				<?php
			}

			$results_card = educare_get_card_data();
			$results_card = educare_requred_data($results_card, true);
			$info = educare_check_status('details');

			// Getting checked data
			$results_card = educare_check_status('results_card');
			// getting results_card checked data
			$card_details = educare_checked_data($results_card->details, false);
			$card_details = json_decode(json_encode($card_details), true);

			// Admin can hide students details from result card
			if ($info == 'checked') {
				// Admin can hide (students) name from result card
				if (key_exists('details', $card_details)) {
					$subtitle = '';
					
					if (key_exists('subtitle', $card_details['details'])) {
						$subtitle = $card_details['details']['subtitle'];
						if ($subtitle) {
							$subtitle = '<small clss="subtitle">'.esc_html__($subtitle, 'educare').'</small>';
						}
					}
			
					echo '<h2 class="details">'. esc_html__($card_details['details']['title'], 'educare') . wp_kses_post( $subtitle ).'</h2>';
				}
				
				echo '<div class="table_body">
				<table class="result_details">';
					echo '<tr>';
					if (key_exists('Roll_No', $requred_title) and key_exists('Regi_No', $requred_title)) {
						echo '<td>'.esc_html__( $requred_title['Roll_No'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Roll_No).'</td>';

							if (key_exists('Name', $requred_title)) {
							echo '<td>'.esc_html__( $requred_title['Name'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Name).'</td>';
						} else {
							echo '<td></td>
							<td></td>';
						}
						echo '</tr>';

						echo '<tr>
							<td>'.esc_html__( $requred_title['Regi_No'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Regi_No).'</td>
							<td>'.esc_html__( $requred_title['Class'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Class).'</td>
						</tr>';
					} else {
						if (key_exists('Roll_No', $requred_title)) {
							echo '<tr>';
							echo '<td>'.esc_html__( $requred_title['Roll_No'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Roll_No).'</td>';
							echo '</tr>';
						}

						if (key_exists('Regi_No', $requred_title)) {
							echo '<tr>';
							echo '<td>'.esc_html__( $requred_title['Regi_No'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Regi_No).'</td>';
							echo '</tr>';
						}

						if (key_exists('Name', $requred_title)) {
							echo '<tr>';
							echo '<td>'.esc_html__( $requred_title['Name'], 'educare' ).'</td>
							<td>'.esc_html($student_data->Name).'</td>';
							echo '</tr>';
						}
					}
					
					// Extra field
					$count = 1; // for add specific tags (div/tr/ul) in every 4 foreach loop

					foreach ($details as $key => $value) {
						if ($count%2 == 1) {  
							echo "<tr>";
						}
							
						echo "<td>".esc_html__(str_replace('_', ' ', $key), 'educare')."</td><td>".esc_html($value)."</td>"; 
						
						if ($count%2 == 0) {
							echo "</tr>";
						}
					
						$count++;
					}
					
					// Close any open row if count is odd
					if ($count%2 == 0) {
						echo "</tr>";
					}
					
					$count = 1;
					$field = array (
						'result',
						'year',
						'gpa',
					);
		
					foreach ($field as $value) {
						if (key_exists($value, $card_details)) {
							$key = $value == 'gpa' ? strtoupper($value) : ucfirst($value);

							if ($key == 'Result') {
								$key = $student_data->Result;
							}

							if ($key == 'Year') {
								$key = $student_data->Year;
							}

							if ($key == 'GPA') {
								$key = $student_data->GPA;
							}

							if ($count%2 == 1) {  
								echo "<tr>";
							}

							echo '<td>'.esc_html__( $card_details[$value]['title'], 'educare' ).'</td><td>'.wp_kses_post($key).'</td>';

							if ($count%2 == 0) {
								echo "</tr>";
							}

							$count++;
						}
					}
					
					// Close any open row if count is odd
					if ($count%2 == 0) {
						echo "</tr>";
					}
					?>
					
				</table>
				</div>
				<?php
			}

			educare_get_marks_terms($student_data);

			if (educare_check_status('remarks') == 'checked') {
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
					]
				);

				$print_only_remarks = '';
				$remarks = json_decode(json_encode($remarks));

				if (isset($others->remarks)) {
					$remarks = $others->remarks;
				}

				if (educare_check_status('print_only_remarks') == 'checked') {
					$print_only_remarks = 'print_only_remarks';
				}
				
				?>
				<div class="table_body educare_remarks <?php echo esc_attr($print_only_remarks);?>">
					<table class="remarks">
						<thead>
							<tr>
								<th colspan="6" class="remarks_head"><?php _e('Remarks', 'educare');?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><?php _e('Master/Mistress Remarks', 'educare');?>:</td>
								<td colspan="5"><?php echo esc_html(isset($remarks->master_mistress->comments) ? $remarks->master_mistress->comments : 'Good progress');?></td>
							</tr>

							<tr>
								<td><?php _e('Name', 'educare');?>:</td>
								<td><?php echo esc_html(isset($remarks->master_mistress->name) ? $remarks->master_mistress->name : 'Class Teacher');?></td>
								<td class="remarks-sign"><?php _e('Signature', 'educare');?>:</td>
								<td class="remarks-sign-field">
									<?php
									if (isset($remarks->master_mistress->signature) && !empty($remarks->master_mistress->signature)) {
										$signature = educare_get_attachment($remarks->master_mistress->signature, true);
										
										if ($signature) {
											echo '<img src="'.esc_url($signature).'" alt="Master/Mistress Sign" width="100%"/>';
										}
									}
									?>
								</td>
								<td class="remarks-date"><?php _e('Date', 'educare');?>:</td>
								<td class="remarks-date-field"><?php echo esc_html(isset($remarks->master_mistress->date) ? $remarks->master_mistress->date : date('Y-m-d'));?></td>
							</tr>

							<tr>
								<td><?php _e("Principal's Remarks", 'educare');?>:</td>
								<td colspan="5"><?php echo esc_html(isset($remarks->principal->comments) ? $remarks->principal->comments : 'Keep up the good work');?></td>
							</tr>

							<tr>
								<td><?php _e('Name of Principal', 'educare');?>:</td>
								<td><?php echo esc_html(isset($remarks->principal->name) ? $remarks->principal->name : 'Principal');?></td>
								<td class="remarks_sign"><?php _e('Signature', 'educare');?>:</td>
								<td>
									<?php
									if (isset($remarks->principal->signature) && !empty($remarks->principal->signature)) {
										$signature = educare_get_attachment($remarks->principal->signature, true);
										
										if ($signature) {
											echo '<img src="'.esc_url($signature).'" alt="Principal Sign" width="100%"/>';
										}
									}
									?>
								</td>
								<td class="remarks_sign"><?php _e('Date', 'educare');?>:</td>
								<td class="remarks_sign"><?php echo esc_html(isset($remarks->principal->date) ? $remarks->principal->date : date('Y-m-d'));?></td>
							</tr>
						</tbody>
					</table>
				</div>
				<?php
			}

		echo '</div>';

		?>
		<div class="no_print">
			<?php 
			// Hide print button for educare_principal role
			if (!educare_is_principal()) {
			?>
			<button onClick="<?php echo esc_js('window.print()');?>" class="print_button"><i class="fa fa-print"></i> <?php _e('Print', 'educare');?></button>
			<?php } ?>
			<button id="educare-undo" class="undo-button" onClick="window.location.href = window.location.href;"><i class="fa fa-undo"></i> <?php _e('Search Again', 'educare');?></button>
		</div>
		<?php
	echo '</div>';
}

// Apply or Install template
// Hook the function to the educare_results_card_template card action
add_action( 'educare_results_card_template', 'educare_default_results_card' );




















/**
 * function for classic results card
 * This function adds a custom field to the results card and this functinality
 *
 * @since 1.4.2
 * @last-update 1.4.2
 * 
 * @param object|array $print 		Students data
 * @param bool $template_details 	Display template thumbnail
 * @return mixed
 */

 function educare_classic_results_card($print = null, $template_details = false, $sttings = false) {
	// Set template information (title or thumbnail)
	if (!$print && $template_details) {
		// Define all terms/fields
    $fields = array(
			'marks' => array(
				'title' => 'Marks',
				'subtitle' => 'Exam Marks',
				'status' => 'checked',
				'default_value' => '80',
				'placeholder' => '00',
				'type' => 'number',
				'auto' => 'off'
			),
			'gpa' => array(
				'title' => 'GPA',
				'subtitle' => 'Number Points',
				'status' => 'checked',
				'default_value' => '5',
				'placeholder' => '5',
				'type' => 'number',
				'auto' => 'on'
			),
			'grade' => array(
				'title' => 'Grade',
				'subtitle' => 'Letter Grade',
				'status' => 'checked',
				'default_value' => 'A+',
				'placeholder' => 'A+',
				'type' => 'text',
				'auto' => 'on'
			),
    );

		$template_info = array (
			'title' => 'Classic Template',
			'thumbnail' => EDUCARE_URL . 'assets/img/classic-template.png', // for default use EDUCARE_TEMPLATE_THUMBNAIL
			'fields' => $fields,
			'import' => true,
		);
		// return info
		return $template_info;
	}

	$student_data = educare_process_default_result_system($print);

	// For certificate template
	if ($print && $template_details) {
		return $student_data;
	}
	
	$details = $student_data->Details;
	$others = $student_data->Others;

	// Begin (Front-End) Results Body
	?>

	<div class="result_body">
		<div class="results-container">
			<?php
			$requred_data = educare_check_status('display');
			$requred_data = educare_requred_data($requred_data, true);
			
			$results_card = educare_get_card_data();
			$results_card = educare_requred_data($results_card, true);
			$name_class = '';
			
			if (educare_check_status('photos') == 'checked') {
				$Photos = isset($others->Photos) ? educare_get_attachment($others->Photos) : educare_get_attachment(null);
				
				echo "<div class='student_photos'>
				<img src='".esc_url($Photos)."' class='img' alt='".esc_attr($print->Name)."'/></center>
				</div>";
			}

			if (key_exists('details', $results_card)) {
				$name_class = 'students_name';
			}

			// Admin can hide (students) name from result card
			if (key_exists('Name', $requred_data)) {
				echo "<h2 class='".$name_class." ".esc_attr( $requred_data['Name'] )."'> ".esc_html($print->Name)."</h2>";
			}
			// Students Details
			if (key_exists('details', $results_card)) {
				echo "<h2 class='head classic-template ".esc_attr( $results_card['details'] )."'>".esc_html($results_card['details'])."</h2>";
			}

			echo '<table class="table result_details table-striped table-hover classic-card table-light">';
			// For add specific tags (div/tr/ul) in every 4 loops
			foreach ($requred_data as $key => $title) {
				if (key_exists($key, $requred_data)) {
					echo '<tr>
					<td>'.esc_html($title).'</td>
					<td>'.esc_html($print->$key).'</td>
					</tr>';
				}
			}
			
			$count = 1;

			foreach ($details as $fields => $value) {
				// ignore photos
				if ($fields == 'Photos') {
					break;
				}

				if ($count%1 == 1) {
					echo "<tr>";
				}
				
				echo "<td>".esc_html(str_replace('_', ' ', $fields))."</td><td>".esc_html($value)."</td>";
				
				if ($count%1 == 0) {
					echo "</tr>";
				}
			
				$count++;
			}
			

			if (key_exists('result', $results_card)) {
				echo '<tr>
				<td>'.esc_html($results_card['result']).'</td>
				<td>'.wp_kses_post($print->Result).'</td>
				</tr>';
			}

			echo '</table>';

			// Students Grade Sheet
			// educare_get_marks_terms($print);

		echo '</div>';

		?>
		<div class="no_print">
			<?php 
			// Hide print button for educare_principal role
			if (!educare_is_principal()) {
			?>
			<button onClick="<?php echo esc_js('window.print()');?>" class="print_button"><i class="fa fa-print"></i> Print</button>
			<?php } ?>
			<button id="educare-undo" class="undo-button" onClick="window.location.href = window.location.href;"><i class="fa fa-undo"></i> Undo</button>
		</div>
		<?php
	echo '</div>';
}

// Apply or Install template
// Hook the function to the educare_results_card_template card action
add_action( 'educare_results_card_template', 'educare_classic_results_card' );

?>