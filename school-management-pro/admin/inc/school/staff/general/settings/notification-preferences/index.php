<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];
?>
<div class="tab-pane fade" id="wlsm-school-notification-preferences" role="tabpanel" aria-labelledby="wlsm-school-notification-preferences-tab">
	<div class="card col">
		<div class="card-header">
			<h3 class="card-title">
				<i class="fas fa-bell text-primary"></i>
				<?php esc_html_e( 'Smart Notification Preferences', 'school-management' ); ?>
			</h3>
		</div>
		<div class="card-body">
			<form id="wlsm-save-school-notification-preferences-settings-form" method="post">
				<?php wp_nonce_field('save-school-notification-preferences-settings', 'save-school-notification-preferences-settings'); ?>
				<input type="hidden" name="action" value="wlsm-save-school-notification-preferences-settings">
				<?php
				require_once WLSM_PLUGIN_DIR_PATH . 'admin/inc/school/staff/general/settings/notification-preferences.php';
				?>
			</form>
		</div>
	</div>
</div>
