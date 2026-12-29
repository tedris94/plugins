<?php
// Prevent direct access
if (!defined('ABSPATH')) { exit; }

if (!current_user_can('manage_options')) {
  wp_die(__('You do not have sufficient permissions to access this page.', 'educare'));
}

global $wpdb;
$table = $wpdb->prefix . 'educare_results';
$students_table = $wpdb->prefix . 'educare_students';
$notice = '';
$error = '';

// Resolve user school constraint (so fixes are limited to the admin's school context if set)
$current_school = get_user_meta(get_current_user_id(), 'School', true);

// Current filter state (POST first, then GET).
$filter_class_current = isset($_POST['filter_class']) ? sanitize_text_field($_POST['filter_class']) : (isset($_GET['filter_class']) ? sanitize_text_field($_GET['filter_class']) : '');
$filter_exam_current = isset($_POST['filter_exam']) ? sanitize_text_field($_POST['filter_exam']) : (isset($_GET['filter_exam']) ? sanitize_text_field($_GET['filter_exam']) : '');
$filter_year_current = isset($_POST['filter_year']) ? sanitize_text_field($_POST['filter_year']) : (isset($_GET['filter_year']) ? sanitize_text_field($_GET['filter_year']) : '');
$filter_status_current = isset($_POST['filter_status']) ? sanitize_text_field($_POST['filter_status']) : (isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '');
$ignore_school_current = !empty($_POST['ignore_school']) || !empty($_GET['ignore_school']);

// Build dropdown options like other Educare pages (settings + existing DB values).
$settings_values = function($key) {
  $values = array();
  if (function_exists('educare_check_settings')) {
    $raw = educare_check_settings($key);
    if (is_object($raw)) {
      $values = array_keys((array) $raw);
    } elseif (is_array($raw)) {
      $values = array_keys($raw);
    }
  }
  return array_values(array_unique(array_filter(array_map('strval', $values))));
};

$db_distinct_values = function($column) use ($wpdb, $table) {
  $rows = $wpdb->get_col("SELECT DISTINCT {$column} FROM {$table} WHERE {$column} IS NOT NULL AND {$column} <> '' ORDER BY {$column} ASC");
  if (!is_array($rows)) {
    return array();
  }
  return array_values(array_unique(array_filter(array_map('strval', $rows))));
};

$merge_options = function($a, $b) {
  return array_values(array_unique(array_merge($a, $b)));
};

$class_options = $merge_options($settings_values('Class'), $db_distinct_values('Class'));
$exam_options = $merge_options($settings_values('Exam'), $db_distinct_values('Exam'));
$year_options = $merge_options($settings_values('Year'), $db_distinct_values('Year'));
$status_options = $merge_options(array('publish', 'scheduled', 'pending', 'draft'), $db_distinct_values('Status'));

if (isset($_POST['educare_results_fixer_action'])) {
  check_admin_referer('educare_results_fixer');

  // Collect filters and target values
  $filter_class = $filter_class_current;
  $filter_exam  = $filter_exam_current;
  $filter_year  = $filter_year_current;
  $filter_status = $filter_status_current;

  $set_year   = isset($_POST['set_year']) ? sanitize_text_field($_POST['set_year']) : '';
  $set_class  = isset($_POST['set_class']) ? sanitize_text_field($_POST['set_class']) : '';
  $set_status = isset($_POST['set_status']) ? sanitize_text_field($_POST['set_status']) : '';

  // Build WHERE parts safely
  $where = array();
  $params = array();

  if ($filter_class !== '') { $where[] = "Class = %s"; $params[] = $filter_class; }
  if ($filter_exam  !== '') { $where[] = "Exam = %s";  $params[] = $filter_exam; }
  if ($filter_year  !== '') { $where[] = "Year = %s";  $params[] = $filter_year; }
  if ($filter_status !== '') { $where[] = "Status = %s"; $params[] = $filter_status; }
  $ignore_school_post = !empty($_POST['ignore_school']);
  if (!$ignore_school_post && !empty($current_school)) { $where[] = "School = %s"; $params[] = $current_school; }

  $where_sql = '';
  if (!empty($where)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
  }

  if ($_POST['educare_results_fixer_action'] === 'publish_from_marks') {
    // Force publish results from existing marks table for Class + Exam + Year
    $pfm_class = $filter_class;
    $pfm_exam  = $filter_exam;
    $pfm_year  = $filter_year;
    if ($pfm_class === '' || $pfm_exam === '' || $pfm_year === '') {
      $error = __('Please provide Class, Exam and Year filters to publish from marks.', 'educare');
    } else {
      $marks_table = $wpdb->prefix . 'educare_marks';
      $marks_where = 'WHERE Class=%s AND Exam=%s AND Year=%s';
      $marks_params = array($pfm_class, $pfm_exam, $pfm_year);
      if (!$ignore_school_post && !empty($current_school)) { $marks_where .= ' AND School=%s'; $marks_params[] = $current_school; }
      $marks_sql = 'SELECT id, Class, Exam, Year, Marks, School FROM ' . $marks_table . ' ' . $marks_where . ' ORDER BY id DESC LIMIT 1';
      $row = $wpdb->get_row($wpdb->prepare($marks_sql, $marks_params));
      if (!$row) {
        $error = __('No marks found for given filters.', 'educare');
      } else {
        $details = json_decode($row->Marks, true);
        if (!is_array($details) || empty($details)) {
          $error = __('Marks row found, but contains no student marks.', 'educare');
        } else {
          $inserted = 0; $updated = 0; $skipped = 0; $errors = 0; $checked = 0;
          $students_table = $wpdb->prefix . 'educare_students';
          foreach ($details as $student_id => $subject) {
            $checked++;
            // Use helper if available; else attempt fallback lookup by students table id
            if (function_exists('educare_get_users_data')) {
              $student_obj = educare_get_users_data($student_id);
            } else {
              $student_obj = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $students_table . ' WHERE id=%d', intval($student_id)));
            }
            if (!$student_obj) { $skipped++; continue; }

            // Remove internal fields, build array
            $unset = array('id','Student_ID');
            foreach ($unset as $k) { if (is_object($student_obj) && property_exists($student_obj, $k)) { unset($student_obj->$k); } }
            $student_obj->Class = $pfm_class;
            $student_obj->Exam = $pfm_exam;
            $student_obj->Year = $pfm_year;
            if (!empty($row->School)) { $student_obj->School = $row->School; }
            $student_obj->Subject = json_encode($subject);
            $student_arr = json_decode(json_encode($student_obj), true);
            // Restrict and ensure columns
            $allowed = array('user_pin','pin_status','Name','Roll_No','Regi_No','Class','Exam','Year','Group','Details','Subject','Result','GPA','School','Others','Status');
            $student_arr = array_intersect_key($student_arr, array_flip($allowed));
            foreach (array('user_pin','pin_status','Name','Roll_No','Regi_No','Class','Exam','Year','Group','Details','Subject','School','Others') as $k) {
              if (!isset($student_arr[$k])) { $student_arr[$k] = ''; }
            }
            // Preserve profile photo (Others->Photos) from student into results if missing
            if (!empty($student_obj->Others)) {
              $stu_others = json_decode($student_obj->Others, true);
              if (is_array($stu_others)) {
                $res_others = array();
                if (!empty($student_arr['Others'])) {
                  $tmp = json_decode($student_arr['Others'], true);
                  if (is_array($tmp)) { $res_others = $tmp; }
                }
                if (!isset($res_others['Photos']) && isset($stu_others['Photos'])) {
                  $res_others['Photos'] = $stu_others['Photos'];
                  $student_arr['Others'] = json_encode($res_others);
                }
              }
            }
            $student_arr['Status'] = 'publish';

            // Upsert by Regi_No + Class + Exam + Year (+ School if present)
            $where_cols = array('Regi_No' => $student_arr['Regi_No'], 'Class' => $pfm_class, 'Exam' => $pfm_exam, 'Year' => $pfm_year);
            if (!empty($student_arr['School'])) { $where_cols['School'] = $student_arr['School']; }

            // Build SELECT
            $sel_where = array(); $sel_params = array();
            foreach ($where_cols as $k => $v) { $sel_where[] = "$k=%s"; $sel_params[] = $v; }
            $sel_sql = 'SELECT id FROM ' . $table . ' WHERE ' . implode(' AND ', $sel_where) . ' LIMIT 1';
            $existing_id = $wpdb->get_var($wpdb->prepare($sel_sql, $sel_params));
            if ($existing_id) {
              $res = $wpdb->update($table, $student_arr, array('id' => intval($existing_id)));
              if ($res === false) { $errors++; } else { $updated++; }
            } else {
              $res = $wpdb->insert($table, $student_arr);
              if ($res === false) { $errors++; } else { $inserted++; }
            }
          }
          $notice = sprintf(__('Publish from marks completed. Inserted: %1$d, Updated: %2$d, Skipped: %3$d, Errors: %4$d, Checked: %5$d', 'educare'), $inserted, $updated, $skipped, $errors, $checked);
        }
      }
    }
  } elseif ($_POST['educare_results_fixer_action'] === 'normalize_subjects') {
    // Normalize Subject keys in results JSON to match the student's own Subject key set
    // Limit batch size for safety
    $limit = isset($_POST['limit']) ? max(1, min(500, intval($_POST['limit']))) : 200;
    $select_sql = 'SELECT id, Regi_No, Class, School, Subject FROM ' . $table . ' ' . $where_sql . ' ORDER BY id DESC LIMIT %d';
    $rows = $wpdb->get_results($wpdb->prepare($select_sql, array_merge($params, array($limit))), ARRAY_A);
    $updated_count = 0; $checked = 0;
    if ($rows) {
      $students_table = $wpdb->prefix . 'educare_students';
      foreach ($rows as $r) {
        $checked++;
        $reg = isset($r['Regi_No']) ? $r['Regi_No'] : '';
        $cls = isset($r['Class']) ? $r['Class'] : '';
        $sch = isset($r['School']) ? $r['School'] : '';
        $subject_json = $r['Subject'];
        $subjects = json_decode($subject_json, true);
        if (!is_array($subjects) || empty($subjects)) { continue; }

        // Find the corresponding student by Regi_No + Class (+ School)
        $stu_where = 'WHERE Regi_No = %s AND Class = %s';
        $stu_params = array($reg, $cls);
        if (!empty($sch)) { $stu_where .= ' AND School = %s'; $stu_params[] = $sch; }
        $stu_sql = 'SELECT Subject FROM ' . $students_table . ' ' . $stu_where . ' ORDER BY id DESC LIMIT 1';
        $student_subject_json = $wpdb->get_var($wpdb->prepare($stu_sql, $stu_params));
        if (!$student_subject_json) { continue; }
        $student_subject_obj = json_decode($student_subject_json);
        if (!is_object($student_subject_obj)) { continue; }
        $student_keys = array_keys(get_object_vars($student_subject_obj));

        // Build a mapping from canonical name -> actual student key
        $canonical = function($key) {
          $k = strtolower(trim($key));
          if (strpos($k, ':') !== false) {
            $parts = explode(':', $k, 2);
            $k = trim($parts[1]);
          }
          return $k;
        };
        $student_map = array();
        foreach ($student_keys as $sk) { $student_map[$canonical($sk)] = $sk; }

        $changed = false; $new_subjects = array();
        foreach ($subjects as $key => $val) {
          $can = $canonical($key);
          if (isset($student_map[$can])) {
            $target = $student_map[$can];
          } else {
            $target = $key; // keep as-is if no close match
          }
          // Merge: last write wins. If duplicates map to same target, later value overwrites.
          $new_subjects[$target] = $val;
          if ($target !== $key) { $changed = true; }
        }

        if ($changed) {
          $wpdb->update($table, array('Subject' => json_encode($new_subjects)), array('id' => intval($r['id'])));
          if (empty($wpdb->last_error)) { $updated_count++; }
        }
      }
    }
    $notice = sprintf(__('Normalized subject keys for %1$d of %2$d checked rows.', 'educare'), intval($updated_count), intval($checked));
  } elseif ($_POST['educare_results_fixer_action'] === 'rebuild_student_details') {
    // One-time repair: fill missing/invalid student Details from latest valid results Details.
    $ignore_school_post = $ignore_school_current;
    $updated_rows = 0;

    // Build source filters (results table) so rebuild follows selected dropdown filters.
    $source_where = array(
      "Details IS NOT NULL",
      "Details <> ''",
      "Details <> '[]'",
      "Details <> 'Array'",
    );
    $source_params = array();
    if ($filter_class !== '') { $source_where[] = "Class = %s"; $source_params[] = $filter_class; }
    if ($filter_exam !== '') { $source_where[] = "Exam = %s"; $source_params[] = $filter_exam; }
    if ($filter_year !== '') { $source_where[] = "Year = %s"; $source_params[] = $filter_year; }
    if ($filter_status !== '') { $source_where[] = "Status = %s"; $source_params[] = $filter_status; }
    if (!$ignore_school_post && !empty($current_school)) { $source_where[] = "School = %s"; $source_params[] = $current_school; }
    $source_where_sql = 'WHERE ' . implode(' AND ', $source_where);

    // Optional school scope on students table.
    $student_scope_sql = '';
    $student_scope_params = array();
    if (!$ignore_school_post && !empty($current_school)) {
      $student_scope_sql = ' AND s.School = %s';
      $student_scope_params[] = $current_school;
    }

    $repair_sql = "
      UPDATE {$students_table} s
      JOIN (
        SELECT
          Regi_No,
          Class,
          Year,
          SUBSTRING_INDEX(GROUP_CONCAT(Details ORDER BY id DESC SEPARATOR '|||'), '|||', 1) AS latest_details
        FROM {$table}
        {$source_where_sql}
        GROUP BY Regi_No, Class, Year
      ) r
        ON r.Regi_No = s.Regi_No
       AND r.Class   = s.Class
       AND r.Year    = s.Year
      SET s.Details = r.latest_details
      WHERE (s.Details IS NULL
         OR s.Details = ''
         OR s.Details = '[]'
         OR s.Details = 'Array')
      {$student_scope_sql}
    ";

    $repair_params = array_merge($source_params, $student_scope_params);
    if (!empty($repair_params)) {
      $query = $wpdb->prepare($repair_sql, $repair_params);
    } else {
      $query = $repair_sql;
    }

    $result = $wpdb->query($query);
    if ($result === false) {
      $error = __('Failed to rebuild student details.', 'educare');
    } else {
      $updated_rows = intval($result);
      $notice = sprintf(__('Student details rebuild completed. Updated %d row(s).', 'educare'), $updated_rows);
    }
  } else {
    // Simple field updater: SET Year/Class/Status
    $set_parts = array();
    $set_params = array();
    if ($set_year !== '') { $set_parts[] = 'Year = %s'; $set_params[] = $set_year; }
    if ($set_class !== '') { $set_parts[] = 'Class = %s'; $set_params[] = $set_class; }
    if ($set_status !== '') { $set_parts[] = 'Status = %s'; $set_params[] = $set_status; }

    if (empty($set_parts)) {
      $error = __('Nothing to update. Please provide at least one field to set.', 'educare');
    } else {
      $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $set_parts) . ' ' . $where_sql;
      $prepared = $wpdb->prepare($sql, array_merge($set_params, $params));
      $updated = $wpdb->query($prepared);
      if ($updated === false) {
        $error = __('Failed to update rows.', 'educare');
      } else {
        $notice = sprintf(__('Updated %d row(s).', 'educare'), intval($updated));
      }
    }
  }
}

// Fetch a small preview of rows that match current filters.
$preview_rows = array();
if ((isset($_GET['page']) && $_GET['page'] === 'educare-results-fixer') || isset($_POST['educare_results_fixer_action'])) {
  $where = array();
  $params = array();

  $filter_class = $filter_class_current;
  $filter_exam  = $filter_exam_current;
  $filter_year  = $filter_year_current;
  $filter_status = $filter_status_current;
  $ignore_school_get = $ignore_school_current;

  if ($filter_class !== '') { $where[] = "Class = %s"; $params[] = $filter_class; }
  if ($filter_exam  !== '') { $where[] = "Exam = %s";  $params[] = $filter_exam; }
  if ($filter_year  !== '') { $where[] = "Year = %s";  $params[] = $filter_year; }
  if ($filter_status !== '') { $where[] = "Status = %s"; $params[] = $filter_status; }
  if (!$ignore_school_get && !empty($current_school)) { $where[] = "School = %s"; $params[] = $current_school; }

  $where_sql = '';
  if (!empty($where)) { $where_sql = 'WHERE ' . implode(' AND ', $where); }

  $preview_sql = 'SELECT id, Name, Class, Exam, Year, Status, Regi_No, School FROM ' . $table . ' ' . $where_sql . ' ORDER BY id DESC LIMIT 20';
  if (!empty($params)) {
    $preview_rows = $wpdb->get_results($wpdb->prepare($preview_sql, $params), ARRAY_A);
  } else {
    $preview_rows = $wpdb->get_results($preview_sql, ARRAY_A);
  }
}

// Preview for "Rebuild Student Details JSON" action.
$rebuild_preview_rows = array();
$rebuild_preview_count = 0;
$rebuild_source_where = array(
  "Details IS NOT NULL",
  "Details <> ''",
  "Details <> '[]'",
  "Details <> 'Array'",
);
$rebuild_source_params = array();
if ($filter_class_current !== '') { $rebuild_source_where[] = "Class = %s"; $rebuild_source_params[] = $filter_class_current; }
if ($filter_exam_current !== '') { $rebuild_source_where[] = "Exam = %s"; $rebuild_source_params[] = $filter_exam_current; }
if ($filter_year_current !== '') { $rebuild_source_where[] = "Year = %s"; $rebuild_source_params[] = $filter_year_current; }
if ($filter_status_current !== '') { $rebuild_source_where[] = "Status = %s"; $rebuild_source_params[] = $filter_status_current; }
if (!$ignore_school_current && !empty($current_school)) { $rebuild_source_where[] = "School = %s"; $rebuild_source_params[] = $current_school; }
$rebuild_source_where_sql = 'WHERE ' . implode(' AND ', $rebuild_source_where);

$rebuild_student_scope_sql = '';
$rebuild_student_scope_params = array();
if (!$ignore_school_current && !empty($current_school)) {
  $rebuild_student_scope_sql = ' AND s.School = %s';
  $rebuild_student_scope_params[] = $current_school;
}

$rebuild_preview_sql = "
  SELECT s.id, s.Name, s.Regi_No, s.Class, s.Year, s.School, s.Details, r.latest_details
  FROM {$students_table} s
  JOIN (
    SELECT Regi_No, Class, Year, SUBSTRING_INDEX(GROUP_CONCAT(Details ORDER BY id DESC SEPARATOR '|||'), '|||', 1) AS latest_details
    FROM {$table}
    {$rebuild_source_where_sql}
    GROUP BY Regi_No, Class, Year
  ) r
    ON r.Regi_No = s.Regi_No
   AND r.Class   = s.Class
   AND r.Year    = s.Year
  WHERE (s.Details IS NULL OR s.Details = '' OR s.Details = '[]' OR s.Details = 'Array')
  {$rebuild_student_scope_sql}
  ORDER BY s.id DESC
  LIMIT 20
";
$rebuild_count_sql = "
  SELECT COUNT(*)
  FROM {$students_table} s
  JOIN (
    SELECT Regi_No, Class, Year
    FROM {$table}
    {$rebuild_source_where_sql}
    GROUP BY Regi_No, Class, Year
  ) r
    ON r.Regi_No = s.Regi_No
   AND r.Class   = s.Class
   AND r.Year    = s.Year
  WHERE (s.Details IS NULL OR s.Details = '' OR s.Details = '[]' OR s.Details = 'Array')
  {$rebuild_student_scope_sql}
";
$rebuild_preview_params = array_merge($rebuild_source_params, $rebuild_student_scope_params);
if (!empty($rebuild_preview_params)) {
  $rebuild_preview_rows = $wpdb->get_results($wpdb->prepare($rebuild_preview_sql, $rebuild_preview_params), ARRAY_A);
  $rebuild_preview_count = intval($wpdb->get_var($wpdb->prepare($rebuild_count_sql, $rebuild_preview_params)));
} else {
  $rebuild_preview_rows = $wpdb->get_results($rebuild_preview_sql, ARRAY_A);
  $rebuild_preview_count = intval($wpdb->get_var($rebuild_count_sql));
}

?>
<div class="wrap">
  <h1><?php _e('Educare Results Fixer', 'educare'); ?></h1>

  <?php if (!empty($notice)): ?><div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>

  <p class="description"><?php _e('Use this tool to backfill Year/Class/Status for existing results. Filters are applied to choose which rows to modify. Updates are limited to your School context (if set).', 'educare'); ?></p>

  <h2><?php _e('Preview (based on current filters below)', 'educare'); ?></h2>
  <?php if (!empty($preview_rows)): ?>
    <table class="widefat striped">
      <thead>
        <tr><th>ID</th><th><?php _e('Name','educare'); ?></th><th><?php _e('Class','educare'); ?></th><th><?php _e('Exam','educare'); ?></th><th><?php _e('Year','educare'); ?></th><th><?php _e('Status','educare'); ?></th><th><?php _e('Regi_No','educare'); ?></th><th><?php _e('School','educare'); ?></th></tr>
      </thead>
      <tbody>
        <?php foreach ($preview_rows as $row): ?>
          <tr>
            <td><?php echo esc_html($row['id']); ?></td>
            <td><?php echo esc_html($row['Name']); ?></td>
            <td><?php echo esc_html($row['Class']); ?></td>
            <td><?php echo esc_html($row['Exam']); ?></td>
            <td><?php echo esc_html($row['Year']); ?></td>
            <td><?php echo esc_html($row['Status']); ?></td>
            <td><?php echo esc_html($row['Regi_No']); ?></td>
            <td><?php echo esc_html($row['School']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p><?php _e('No rows match current filters or table is empty.', 'educare'); ?></p>
  <?php endif; ?>

  <h2><?php _e('Results Fixer', 'educare'); ?></h2>
  <form method="post">
    <?php wp_nonce_field('educare_results_fixer'); ?>
    <input type="hidden" name="educare_results_fixer_action" value="run" />

    <table class="form-table">
      <tr>
        <th scope="row"><?php _e('Filters (apply to rows to update)', 'educare'); ?></th>
        <td>
          <label><?php _e('Class','educare'); ?>
            <select name="filter_class">
              <option value=""><?php _e('All', 'educare'); ?></option>
              <?php foreach ($class_options as $opt): ?>
                <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_class_current, $opt); ?>><?php echo esc_html($opt); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><?php _e('Exam','educare'); ?>
            <select name="filter_exam">
              <option value=""><?php _e('All', 'educare'); ?></option>
              <?php foreach ($exam_options as $opt): ?>
                <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_exam_current, $opt); ?>><?php echo esc_html($opt); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><?php _e('Year','educare'); ?>
            <select name="filter_year">
              <option value=""><?php _e('All', 'educare'); ?></option>
              <?php foreach ($year_options as $opt): ?>
                <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_year_current, $opt); ?>><?php echo esc_html($opt); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><?php _e('Status','educare'); ?>
            <select name="filter_status">
              <option value=""><?php _e('All', 'educare'); ?></option>
              <?php foreach ($status_options as $opt): ?>
                <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_status_current, $opt); ?>><?php echo esc_html($opt); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php if (!empty($current_school)): ?>
            <p>
              <label><input type="checkbox" name="ignore_school" value="1" <?php checked($ignore_school_current); ?> /> <?php printf(__('Ignore School scope (current: %s)', 'educare'), esc_html($current_school)); ?></label>
            </p>
          <?php endif; ?>
        </td>
      </tr>
      <tr>
        <th scope="row"><?php _e('Set values (what to change to)', 'educare'); ?></th>
        <td>
          <label><?php _e('Year','educare'); ?> <input type="text" name="set_year" value="" placeholder="e.g., 2024/2025" /></label>
          <label><?php _e('Class','educare'); ?> <input type="text" name="set_class" value="" placeholder="e.g., Pre-Nursery" /></label>
          <label><?php _e('Status','educare'); ?>
            <select name="set_status">
              <option value="">—</option>
              <option value="publish"><?php _e('Publish','educare'); ?></option>
              <option value="scheduled"><?php _e('Scheduled','educare'); ?></option>
            </select>
          </label>
        </td>
      </tr>
    </table>

    <p>
      <button type="submit" class="button button-primary"><?php _e('Run Fix', 'educare'); ?></button>
    </p>
  </form>

  <h2><?php _e('Normalize Subject Keys', 'educare'); ?></h2>
  <form method="post">
    <?php wp_nonce_field('educare_results_fixer'); ?>
    <input type="hidden" name="educare_results_fixer_action" value="normalize_subjects" />
    <input type="hidden" name="filter_class" value="<?php echo esc_attr($filter_class_current); ?>" />
    <input type="hidden" name="filter_exam" value="<?php echo esc_attr($filter_exam_current); ?>" />
    <input type="hidden" name="filter_year" value="<?php echo esc_attr($filter_year_current); ?>" />
    <input type="hidden" name="filter_status" value="<?php echo esc_attr($filter_status_current); ?>" />
    <input type="hidden" name="ignore_school" value="<?php echo $ignore_school_current ? '1' : ''; ?>" />
    <p>
      <label><?php _e('Max rows to check', 'educare'); ?> <input type="number" name="limit" value="200" min="1" max="500" /></label>
      <button type="submit" class="button"><?php _e('Normalize Now', 'educare'); ?></button>
    </p>
    <p class="description"><?php _e('This aligns result Subject keys (e.g., "Mathematics" vs "B5: Mathematics") to the student’s own subject mapping for consistency.', 'educare'); ?></p>
  </form>

  <h2><?php _e('Publish From Marksheet', 'educare'); ?></h2>
  <form method="post">
    <?php wp_nonce_field('educare_results_fixer'); ?>
    <input type="hidden" name="educare_results_fixer_action" value="publish_from_marks" />
    <input type="hidden" name="filter_class" value="<?php echo esc_attr($filter_class_current); ?>" />
    <input type="hidden" name="filter_exam" value="<?php echo esc_attr($filter_exam_current); ?>" />
    <input type="hidden" name="filter_year" value="<?php echo esc_attr($filter_year_current); ?>" />
    <input type="hidden" name="filter_status" value="<?php echo esc_attr($filter_status_current); ?>" />
    <p class="description"><?php _e('Create results from marks for the specified Class, Exam and Year. Uses current filters above. You must provide at least Class, Exam and Year in the Filters. Optionally tick Ignore School to include all schools.', 'educare'); ?></p>
    <p>
      <?php if (!empty($current_school)): ?>
        <label><input type="checkbox" name="ignore_school" value="1" <?php checked($ignore_school_current); ?>/> <?php printf(__('Ignore School scope (current: %s)', 'educare'), esc_html($current_school)); ?></label>
      <?php endif; ?>
      <button type="submit" class="button button-primary"><?php _e('Publish Now', 'educare'); ?></button>
    </p>
  </form>

  <h2><?php _e('Student Details Rebuild', 'educare'); ?></h2>
  <p class="description"><strong><?php _e('Preview count:', 'educare'); ?></strong> <?php echo esc_html($rebuild_preview_count); ?> <?php _e('row(s) will be updated with current filters.', 'educare'); ?></p>
  <?php if (!empty($rebuild_preview_rows)): ?>
    <table class="widefat striped" style="margin-bottom:12px;">
      <thead>
        <tr>
          <th>ID</th><th><?php _e('Name', 'educare'); ?></th><th><?php _e('Regi_No', 'educare'); ?></th>
          <th><?php _e('Class', 'educare'); ?></th><th><?php _e('Year', 'educare'); ?></th><th><?php _e('School', 'educare'); ?></th>
          <th><?php _e('Current Details', 'educare'); ?></th><th><?php _e('Will Update To', 'educare'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rebuild_preview_rows as $r): ?>
          <tr>
            <td><?php echo esc_html($r['id']); ?></td>
            <td><?php echo esc_html($r['Name']); ?></td>
            <td><?php echo esc_html($r['Regi_No']); ?></td>
            <td><?php echo esc_html($r['Class']); ?></td>
            <td><?php echo esc_html($r['Year']); ?></td>
            <td><?php echo esc_html($r['School']); ?></td>
            <td><code><?php echo esc_html(wp_trim_words((string) $r['Details'], 12, '...')); ?></code></td>
            <td><code><?php echo esc_html(wp_trim_words((string) $r['latest_details'], 12, '...')); ?></code></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p><?php _e('No candidate rows found for student-details rebuild with current filters.', 'educare'); ?></p>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="filter_class" value="<?php echo esc_attr($filter_class_current); ?>" />
    <input type="hidden" name="filter_exam" value="<?php echo esc_attr($filter_exam_current); ?>" />
    <input type="hidden" name="filter_year" value="<?php echo esc_attr($filter_year_current); ?>" />
    <input type="hidden" name="filter_status" value="<?php echo esc_attr($filter_status_current); ?>" />
    <?php wp_nonce_field('educare_results_fixer'); ?>
    <input type="hidden" name="educare_results_fixer_action" value="rebuild_student_details" />
    <p class="description">
      <?php _e('One-time repair: fills empty/broken student Details JSON from the latest valid Details in results rows (matched by Regi_No + Class + Year).', 'educare'); ?>
    </p>
    <p>
      <?php if (!empty($current_school)): ?>
        <label><input type="checkbox" name="ignore_school" value="1" <?php checked($ignore_school_current); ?>/> <?php printf(__('Ignore School scope (current: %s)', 'educare'), esc_html($current_school)); ?></label>
      <?php endif; ?>
    </p>
    <p>
      <button type="submit" class="button button-primary" onclick="return confirm('<?php echo esc_js(__('Run one-time rebuild for broken student Details now?', 'educare')); ?>');">
        <?php _e('Rebuild Student Details Now', 'educare'); ?>
      </button>
    </p>
  </form>

  <h2><?php _e('Preview Filters', 'educare'); ?></h2>
  <form method="get">
    <input type="hidden" name="page" value="educare-results-fixer" />
    <p>
      <label><?php _e('Class','educare'); ?>
        <select name="filter_class">
          <option value=""><?php _e('All', 'educare'); ?></option>
          <?php foreach ($class_options as $opt): ?>
            <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_class_current, $opt); ?>><?php echo esc_html($opt); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?php _e('Exam','educare'); ?>
        <select name="filter_exam">
          <option value=""><?php _e('All', 'educare'); ?></option>
          <?php foreach ($exam_options as $opt): ?>
            <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_exam_current, $opt); ?>><?php echo esc_html($opt); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?php _e('Year','educare'); ?>
        <select name="filter_year">
          <option value=""><?php _e('All', 'educare'); ?></option>
          <?php foreach ($year_options as $opt): ?>
            <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_year_current, $opt); ?>><?php echo esc_html($opt); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?php _e('Status','educare'); ?>
        <select name="filter_status">
          <option value=""><?php _e('All', 'educare'); ?></option>
          <?php foreach ($status_options as $opt): ?>
            <option value="<?php echo esc_attr($opt); ?>" <?php selected($filter_status_current, $opt); ?>><?php echo esc_html($opt); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (!empty($current_school)): ?>
        <label style="margin-left:10px;"><input type="checkbox" name="ignore_school" value="1" <?php checked($ignore_school_current); ?>/> <?php printf(__('Ignore School scope (current: %s)', 'educare'), esc_html($current_school)); ?></label>
      <?php endif; ?>
      <button type="submit" class="button"><?php _e('Apply Preview Filters','educare'); ?></button>
    </p>
  </form>

  <h2><?php _e('Quick Links', 'educare'); ?></h2>
  <p>
    <a class="button" href="<?php echo esc_url( admin_url('admin.php?page=educare-results-fixer&filter_class=&filter_exam=&filter_year=&filter_status=scheduled') ); ?>"><?php _e('Preview scheduled rows', 'educare'); ?></a>
    <a class="button" href="<?php echo esc_url( admin_url('admin.php?page=educare-results-fixer&filter_class=Pre-Nursery&filter_exam=3RD%20TERM%20EXAM&filter_year=2024/2025&filter_status=') ); ?>"><?php _e('Preview Pre-Nursery 3RD TERM EXAM 2024/2025', 'educare'); ?></a>
  </p>
</div>
