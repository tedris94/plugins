<?php
// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

global $wpdb;
$active_table = $wpdb->prefix . 'educare_results';

// Discover any other results tables in this DB
$db_name = $wpdb->dbname;
$like = '%educare_results%';
$other_tables = $wpdb->get_col($wpdb->prepare(
  "SELECT table_name FROM information_schema.tables WHERE table_schema = %s AND table_name LIKE %s",
  $db_name,
  $like
));

$status_counts = array();
$latest_rows = array();
$active_error = null;
$notice = '';

// Handle quick actions
if (current_user_can('manage_options') && isset($_POST['educare_results_debug_action'])) {
  check_admin_referer('educare_results_debug');

  if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $active_table)) === $active_table) {
    if ($_POST['educare_results_debug_action'] === 'publish_latest') {
      $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
      if ($limit < 1) { $limit = 1; }
      if ($limit > 500) { $limit = 500; }
      $updated = $wpdb->query("UPDATE $active_table SET Status='publish' WHERE Status <> 'publish' ORDER BY id DESC LIMIT $limit");
      if ($updated === false) {
        $notice = __('Failed to update latest rows to publish.', 'educare');
      } else {
        $notice = sprintf(__('Updated %d row(s) to publish.', 'educare'), intval($updated));
      }
    } elseif ($_POST['educare_results_debug_action'] === 'publish_selected' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
      $ids = array_map('intval', $_POST['ids']);
      $ids = array_filter($ids, function($v){ return $v > 0; });
      if (!empty($ids)) {
        $in = implode(',', $ids);
        $updated = $wpdb->query("UPDATE $active_table SET Status='publish' WHERE id IN ($in)");
        if ($updated === false) {
          $notice = __('Failed to publish selected rows.', 'educare');
        } else {
          $notice = sprintf(__('Published %d selected row(s).', 'educare'), intval($updated));
        }
      }
    }
  }
}

if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $active_table)) === $active_table) {
  $status_counts = $wpdb->get_results("SELECT Status, COUNT(*) as count FROM $active_table GROUP BY Status", ARRAY_A);
  // Select only columns that are guaranteed to exist in educare_results
  $latest_rows = $wpdb->get_results("SELECT id, Name, Class, Year, Status, Student_ID, Regi_No, user_id, School FROM $active_table ORDER BY id DESC LIMIT 10", ARRAY_A);
} else {
  $active_error = sprintf(__('Active results table %s does not exist.', 'educare'), esc_html($active_table));
}

?>
<div class="wrap">
  <h1><?php _e('Educare Results Debug', 'educare'); ?></h1>

  <?php if (!empty($notice)): ?>
    <div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div>
  <?php endif; ?>

  <h2><?php _e('Active Results Table', 'educare'); ?></h2>
  <p><code><?php echo esc_html($active_table); ?></code></p>
  <?php if ($active_error): ?>
    <div class="notice notice-error"><p><?php echo esc_html($active_error); ?></p></div>
  <?php endif; ?>

  <h2><?php _e('Status Counts', 'educare'); ?></h2>
  <?php if (!empty($status_counts)): ?>
    <table class="widefat striped">
      <thead><tr><th><?php _e('Status', 'educare'); ?></th><th><?php _e('Count', 'educare'); ?></th></tr></thead>
      <tbody>
      <?php foreach ($status_counts as $row): ?>
        <tr><td><?php echo esc_html($row['Status']); ?></td><td><?php echo esc_html($row['count']); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <form method="post" style="margin-top:10px;">
      <?php wp_nonce_field('educare_results_debug'); ?>
      <input type="hidden" name="educare_results_debug_action" value="publish_latest" />
      <label><?php _e('Publish latest', 'educare'); ?>
        <input type="number" name="limit" value="10" min="1" max="500" style="width:80px;" />
        <?php _e('rows (set Status = publish)', 'educare'); ?>
      </label>
      <button class="button button-primary" type="submit"><?php _e('Apply', 'educare'); ?></button>
    </form>
  <?php else: ?>
    <p><?php _e('No rows found or table missing.', 'educare'); ?></p>
  <?php endif; ?>

  <h2><?php _e('Latest 10 Rows', 'educare'); ?></h2>
  <?php if (!empty($latest_rows)): ?>
    <form method="post">
    <?php wp_nonce_field('educare_results_debug'); ?>
    <input type="hidden" name="educare_results_debug_action" value="publish_selected" />
    <table class="widefat striped">
      <thead>
        <tr>
          <th></th><th>ID</th><th><?php _e('Name','educare'); ?></th><th><?php _e('Class','educare'); ?></th><th><?php _e('Exam','educare'); ?></th><th><?php _e('Year','educare'); ?></th><th><?php _e('Status','educare'); ?></th><th><?php _e('Student_ID','educare'); ?></th><th><?php _e('Regi_No','educare'); ?></th><th><?php _e('user_id','educare'); ?></th><th><?php _e('School','educare'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($latest_rows as $row): ?>
          <tr>
            <td><input type="checkbox" name="ids[]" value="<?php echo esc_attr($row['id']); ?>" /></td>
            <td><?php echo esc_html($row['id']); ?></td>
            <td><?php echo esc_html($row['Name']); ?></td>
            <td><?php echo esc_html($row['Class']); ?></td>
            <td><?php echo esc_html($row['Exam']); ?></td>
            <td><?php echo esc_html($row['Year']); ?></td>
            <td><?php echo esc_html($row['Status']); ?></td>
            <td><?php echo esc_html($row['Student_ID']); ?></td>
            <td><?php echo esc_html($row['Regi_No']); ?></td>
            <td><?php echo esc_html($row['user_id']); ?></td>
            <td><?php echo esc_html($row['School']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p>
      <button class="button button-secondary" type="submit"><?php _e('Publish Selected', 'educare'); ?></button>
    </p>
    </form>
  <?php else: ?>
    <p><?php _e('No recent rows found.', 'educare'); ?></p>
  <?php endif; ?>

  <h2><?php _e('Detected Results Tables', 'educare'); ?></h2>
  <?php if (!empty($other_tables)): ?>
    <ul>
      <?php foreach ($other_tables as $tbl): ?>
        <li><code><?php echo esc_html($tbl); ?></code></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p><?php _e('No other results tables found.', 'educare'); ?></p>
  <?php endif; ?>

  <p class="description"><?php _e('Use this page to verify where results are being written and their status. If rows are not present here after publishing, check table prefix or required fields.', 'educare'); ?></p>
</div>


