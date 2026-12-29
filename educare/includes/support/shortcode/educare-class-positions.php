<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

if (!function_exists('educare_build_position_map')) {
	/**
	 * Build a position map for a class/exam/year cohort.
	 *
	 * @param array $students
	 * @param StudentResult $calculator
	 * @return array
	 */
	function educare_build_position_map($students, $calculator) {
		$serial = array();

		if (!$students) {
			return array();
		}

		foreach ($students as $student_data) {
			$id = $student_data->id;
			$subject = json_decode($student_data->Subject);
			$serial[$id] = $calculator->getAverage($subject);
		}

		$serial = educare_position_filtering($serial);
		$position_map = array();
		$position = 0;

		foreach ($serial as $pos_id => $value) {
			$position++;
			$position_map[$pos_id] = $position;
		}

		return $position_map;
	}
}

/**
 * ### Front end class position report
 *
 * Usage =>
 * in WordPress Editor: [educare_class_positions]
 * in PHP files: do_shortcode('[educare_class_positions]');
 *
 * @since 3.5.0
 * @return mixed
 */
function educare_class_positions_shortcode($atts) {
	global $wpdb;

	$atts = shortcode_atts(
		array(
			'per_page' => '',
		),
		$atts,
		'educare_class_positions'
	);

	$roles = 'results';
	$table = $wpdb->prefix . EDUCARE_PREFIX . $roles;
	$page_no = 1;
	$per_page = $atts['per_page'] !== '' ? intval($atts['per_page']) : educare_check_status('data_per_page');
	$Class = $Group = $Exam = $Year = $Status = $change_status = $pin_status = $change_pin_status = $search = $order_by = $order = '';

	if (isset($_GET['page-no']) && $_GET['page-no'] !== '' && $_GET['page-no'] !== '0') {
		$page_no = (int) $_GET['page-no'];
	}

	if (isset($_GET['per-page']) && $_GET['per-page'] !== '' && $_GET['per-page'] !== '0') {
		$per_page = (int) $_GET['per-page'];
	}

	$offset = ($page_no - 1) * $per_page;

	// Build base query params from GET (same filtering rules as admin list)
	$offset_query = array();
	foreach ($_GET as $key => $value) {
		if ($key === 'page' || $key === 'page-no' || $key === 'action' || $key === 'tab' || $key === 'action_for' || $key === 'change_status' || $key === 'change_pin_status' || !$value) {
			continue;
		}
		$offset_query[$key] = sanitize_text_field($value);
	}

	if (!array_key_exists('order_by', $offset_query)) {
		$offset_query['order_by'] = 'id';
	}
	if (!array_key_exists('order', $offset_query)) {
		$offset_query['order'] = 'DESC';
	}

	$user_school = get_user_meta(get_current_user_id(), 'School', true);
	if ($user_school) {
		unset($offset_query['school']);
		$offset_query['School'] = $user_school;
	}

	// Enforce class restrictions for users with assigned classes (skip for exam admins and users with comprehensive filters access)
	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('manage_options') && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams') && !current_user_can('access_educare_comprehensive_filters')) {
		$user_accessible_classes = educare_get_user_accessible_classes(null, 'results');
		if (!empty($user_accessible_classes)) {
			$all_classes = educare_get_all_classes();
			$has_all_classes = !empty($all_classes) &&
				count($user_accessible_classes) >= count($all_classes) &&
				count(array_diff($all_classes, $user_accessible_classes)) === 0;

			if (!$has_all_classes) {
				if (!isset($offset_query['Class']) || $offset_query['Class'] === '') {
					$offset_query['Class'] = $user_accessible_classes[0];
				}

				if (isset($offset_query['Class']) && !in_array($offset_query['Class'], $user_accessible_classes, true)) {
					$offset_query['Class'] = $user_accessible_classes[0];
				}
			}
		}
	}

	// Assign selected values for form state
	foreach ($offset_query as $key => $value) {
		$$key = $value;
	}

	$total_query = $offset_query;
	unset($total_query['per-page']);

	$total_sql = educare_dynamic_sql($total_query, $roles);

	$offset_query['offset'] = $offset;
	$offset_query['per-page'] = $per_page;
	$offset_sql = educare_dynamic_sql($offset_query, $roles);

	$total_data = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table $total_sql");
	$rows = $wpdb->get_results("SELECT * FROM $table $offset_sql");

	// Build position maps per class/exam/year group
	$positions_cache = array();
	$user_has_class_restrictions = false;
	$user_accessible_classes = array();

	if (function_exists('educare_get_user_accessible_classes') && !current_user_can('educare_examadmin') && !current_user_can('manage_educare_exams') && !current_user_can('access_educare_comprehensive_filters')) {
		$user_accessible_classes = educare_get_user_accessible_classes();
		$user_has_class_restrictions = !empty($user_accessible_classes) && !current_user_can('manage_options');
	}

	// Build pagination base URL
	$page_query = array();
	foreach ($_GET as $key => $value) {
		if ($key === 'page-no' || $value === '') {
			continue;
		}
		$page_query[$key] = $value;
	}
	$pageURL = add_query_arg($page_query, get_permalink());
	$page_sep = (strpos($pageURL, '?') !== false) ? '&' : '?';
	$total_pages = $per_page > 0 ? (int) ceil($total_data / $per_page) : 0;
	$second_last = $total_pages - 1;
	$previous = $page_no - 1;
	$next = $page_no + 1;

	ob_start();
	?>
	<div class="educare-container educare-class-positions">
		<form method="get" id="educare_position_filter" class="add_results">
			<?php
			foreach ($_GET as $key => $value) {
				if ($key === 'page-no') {
					continue;
				}
				echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
			}
			?>

			<div class="content">
				<?php
				if ($user_has_class_restrictions) {
					echo '<div class="notice notice-info" style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #0c5460;">';
					echo '<strong>🔒 Class Access Control Active</strong><br>';
					echo 'You can only view and filter data for your assigned classes: <strong>' . esc_html(implode(', ', $user_accessible_classes)) . '</strong><br>';
					echo '<small>The "All" filter option has been removed for security reasons. Your first assigned class has been automatically selected.</small>';
					echo '</div>';
				}
				?>

				<div class="select add-subject">
					<div class="select">
						<div>
							<p id="Class_label"><?php _e('Select Class', 'educare'); ?>:</p>
							<select id="Class" name="Class">
								<?php if (!$user_has_class_restrictions) : ?>
								<option value=""><?php _e('All', 'educare'); ?></option>
								<?php endif; ?>
								<?php educare_get_options('Class', $Class); ?>
							</select>
						</div>
						<div>
							<p id="Exam_label"><?php _e('Select Exam', 'educare'); ?>:</p>
							<select id="Exam" name="Exam">
								<option value=""><?php _e('All', 'educare'); ?></option>
								<?php educare_get_options('Exam', $Exam); ?>
							</select>
						</div>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e('Select Group', 'educare'); ?>:</p>
						<select id="Groups" name="Group">
							<option value=""><?php _e('All', 'educare'); ?></option>
							<?php educare_get_options('Group', $Group); ?>
						</select>
					</div>
					<div>
						<p><?php _e('Select Year', 'educare'); ?>:</p>
						<select id="Year" name="Year">
							<option value=""><?php _e('All', 'educare'); ?></option>
							<?php educare_get_options('Year', $Year); ?>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e('Order By', 'educare'); ?>:</p>
						<select id="order_by" name="order_by">
							<option value="id" <?php esc_attr(selected('id', $order_by)); ?>><?php _e('Time', 'educare'); ?></option>
							<option value="Name" <?php esc_attr(selected('Name', $order_by)); ?>><?php _e('Name', 'educare'); ?></option>
							<option value="Roll_No" <?php esc_attr(selected('Roll_No', $order_by)); ?>><?php _e('Roll No', 'educare'); ?></option>
							<option value="Regi_No" <?php esc_attr(selected('Regi_No', $order_by)); ?>><?php _e('Regi No', 'educare'); ?></option>
						</select>
					</div>
					<div>
						<p><?php _e('Asc', 'educare'); ?>/<?php _e('Desc', 'educare'); ?>:</p>
						<select id="select_order" name="order">
							<option value="DESC" <?php esc_attr(selected('DESC', $order)); ?>><?php _e('Desc', 'educare'); ?></option>
							<option value="ASC" <?php esc_attr(selected('ASC', $order)); ?>><?php _e('Asc', 'educare'); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e('User Pin', 'educare'); ?>:</p>
						<select id="pin_status" name="pin_status">
							<option value=""><?php _e('All', 'educare'); ?></option>
							<option value="valid" <?php esc_attr(selected('valid', $pin_status)); ?>><?php _e('Valid', 'educare'); ?></option>
							<option value="expire" <?php esc_attr(selected('expire', $pin_status)); ?>><?php _e('Expire', 'educare'); ?></option>
						</select>
					</div>
					<div>
						<p><?php _e('Change User Pin', 'educare'); ?>:</p>
						<select id="changepin_status" name="change_pin_status">
							<option value=""><?php _e('No Change', 'educare'); ?></option>
							<option value="valid" <?php esc_attr(selected('valid', $change_pin_status)); ?>><?php _e('Valid', 'educare'); ?></option>
							<option value="expire" <?php esc_attr(selected('expire', $change_pin_status)); ?>><?php _e('Expire', 'educare'); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<div>
						<p><?php _e('Visibility', 'educare'); ?>:</p>
						<select id="Status" name="Status">
							<option value=""><?php _e('All', 'educare'); ?></option>
							<option value="publish" <?php esc_attr(selected('publish', $Status)); ?>><?php _e('Publish', 'educare'); ?></option>
							<option value="scheduled" <?php esc_attr(selected('scheduled', $Status)); ?>><?php _e('Scheduled', 'educare'); ?></option>
						</select>
					</div>
					<div>
						<p><?php _e('Change Visibility', 'educare'); ?>:</p>
						<select id="changeStatus" name="change_status">
							<option value=""><?php _e('No Change', 'educare'); ?></option>
							<option value="publish" <?php esc_attr(selected('publish', $change_status)); ?>><?php _e('Publish', 'educare'); ?></option>
							<option value="scheduled" <?php esc_attr(selected('scheduled', $change_status)); ?>><?php _e('Scheduled', 'educare'); ?></option>
						</select>
					</div>
				</div>

				<div class="select">
					<?php
					$selected_school = isset($_GET['School']) ? $_GET['School'] : '';
					educare_show_school($selected_school);
					?>
					<div>
						<p><?php _e('Search', 'educare'); ?>:</p>
						<input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php _e('Type here for search', 'educare'); ?>">
					</div>
				</div>

				<div class="button-container select">
					<button id="filter" type="submit" name="filter" class="educare_button" style="margin: 0;"><i class="dashicons dashicons-filter"></i> <?php _e('Filter', 'educare'); ?></button>
				</div>
			</div>
		</form>

		<?php if ($search) : ?>
			<h4 class="center"><?php echo esc_html__('Search results for', 'educare') . ' : ' . esc_html($search); ?></h4>
		<?php endif; ?>

		<h5 class="center"><?php echo sprintf(__('Total %s data found', 'educare'), esc_html($total_data)); ?></h5>

		<div class="table_container">
			<table class="view_results results">
				<thead>
					<tr>
						<th class="serial-no"><?php _e('No.', 'educare'); ?></th>
						<th><?php _e('Name', 'educare'); ?></th>
						<th><?php _e('Roll No', 'educare'); ?></th>
						<th><?php _e('Regi No', 'educare'); ?></th>
						<th><?php _e('Class', 'educare'); ?></th>
						<th><?php _e('Group', 'educare'); ?></th>
						<th><?php _e('Exam', 'educare'); ?></th>
						<th><?php _e('Year', 'educare'); ?></th>
						<th><?php _e('Average', 'educare'); ?></th>
						<th><?php _e('Position', 'educare'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					if ($rows) {
						$count = $offset + 1;

						foreach ($rows as $row) {
							$group_key = sanitize_text_field($row->Class) . '|' . sanitize_text_field($row->Exam) . '|' . sanitize_text_field($row->Year);

							if (!isset($positions_cache[$group_key])) {
								$calculator = new StudentResult($row);
								$all_students = $calculator->getStudents(true);
								$positions_cache[$group_key] = educare_build_position_map($all_students, $calculator);
							}

							$calculator = new StudentResult($row);
							$average = $calculator->getAverage(json_decode($row->Subject));
							$position = isset($positions_cache[$group_key][$row->id]) ? $positions_cache[$group_key][$row->id] : '';

							echo '<tr>';
							echo '<td>' . esc_html($count++) . '</td>';
							echo '<td>' . esc_html($row->Name) . '</td>';
							echo '<td>' . esc_html($row->Roll_No) . '</td>';
							echo '<td>' . esc_html($row->Regi_No) . '</td>';
							echo '<td>' . esc_html($row->Class) . '</td>';
							echo '<td>' . esc_html($row->Group) . '</td>';
							echo '<td>' . esc_html($row->Exam) . '</td>';
							echo '<td>' . esc_html($row->Year) . '</td>';
							echo '<td>' . esc_html($average) . '</td>';
							echo '<td>' . esc_html($position) . '</td>';
							echo '</tr>';
						}
					} else {
						echo '<tr><td colspan="10"><span class="error">' . esc_html__('Results not found', 'educare') . '</span></td></tr>';
					}
					?>
				</tbody>
			</table>
		</div>

		<?php if ($total_data && $total_pages > 1) : ?>
			<div class="page_status center">
				<small><?php echo sprintf(__('Page %d Of %d', 'educare'), esc_html($page_no), esc_html($total_pages)); ?></small>
			</div>

			<ul class="pagination">
				<li <?php if ($page_no <= 1) { echo "class='disabled'"; } ?>>
					<a <?php echo "data-id='$previous'"; ?> <?php if ($page_no > 1) { echo "href='" . esc_url($pageURL . $page_sep . "page-no=$previous") . "'"; } ?>>&laquo;</a>
				</li>

				<?php
				$first_page = "<li><a data-id='1' href='" . esc_url($pageURL . $page_sep . "page-no=1") . "'>1</a></li>
				<li><a data-id='2' href='" . esc_url($pageURL . $page_sep . "page-no=2") . "'>2</a></li>
				<li><span>...</span></li>";
				$last_page = "<li><span>...</span></li>
				<li><a data-id='$second_last' href='" . esc_url($pageURL . $page_sep . "page-no=$second_last") . "'>$second_last</a></li>
				<li><a data-id='$total_pages' href='" . esc_url($pageURL . $page_sep . "page-no=$total_pages") . "'>$total_pages</a></li>";

				$render_page = function ($counter) use ($page_no, $pageURL, $page_sep) {
					if ($counter == $page_no) {
						echo "<li class='current'>$counter</li>";
					} else {
						echo "<li><a data-id='$counter' href='" . esc_url($pageURL . $page_sep . "page-no=$counter") . "'>$counter</a></li>";
					}
				};

				if ($total_pages <= 10) {
					for ($counter = 1; $counter <= $total_pages; $counter++) {
						$render_page($counter);
					}
				} elseif ($total_pages > 10) {
					if ($page_no <= 4) {
						for ($counter = 1; $counter < 8; $counter++) {
							$render_page($counter);
						}
						echo $last_page;
					} elseif ($page_no > 4 && $page_no < $total_pages - 4) {
						echo $first_page;
						for ($counter = $page_no - 2; $counter <= $page_no + 2; $counter++) {
							$render_page($counter);
						}
						echo $last_page;
					} else {
						echo $first_page;
						for ($counter = $total_pages - 6; $counter <= $total_pages; $counter++) {
							$render_page($counter);
						}
					}
				}
				?>

				<li <?php if ($page_no >= $total_pages) { echo "class='disabled'"; } ?>>
					<a <?php echo "data-id='$next'"; ?> <?php if ($page_no < $total_pages) { echo "href='" . esc_url($pageURL . $page_sep . "page-no=$next") . "'"; } ?>>&raquo;</a>
				</li>
			</ul>
		<?php endif; ?>
	</div>
	<?php

	return ob_get_clean();
}

add_shortcode('educare_class_positions', 'educare_class_positions_shortcode');
add_action('wp_ajax_nopriv_educare_class_positions', 'educare_class_positions_shortcode');
add_action('wp_ajax_educare_class_positions', 'educare_class_positions_shortcode');

