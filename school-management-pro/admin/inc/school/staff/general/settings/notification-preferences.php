<?php
defined( 'ABSPATH' ) || die();

$school_id = $current_school['id'];

$settings_notification_preferences = WLSM_M_Setting::get_settings_notification_preferences( $school_id );
$auto_notify_enabled = $settings_notification_preferences['auto_notify_enabled'];
$send_outside_business_hours = $settings_notification_preferences['send_outside_business_hours'];
$batch_processing = $settings_notification_preferences['batch_processing'];
$rate_limiting = $settings_notification_preferences['rate_limiting'];
$email_frequency = $settings_notification_preferences['email_frequency'];
$notification_types = $settings_notification_preferences['notification_types'];
$max_emails_per_hour = $settings_notification_preferences['max_emails_per_hour'];
$max_emails_per_day = $settings_notification_preferences['max_emails_per_day'];
$business_hours_start = $settings_notification_preferences['business_hours_start'];
$business_hours_end = $settings_notification_preferences['business_hours_end'];
?>

<button type="button" class="mt-2 btn btn-block btn-primary" data-toggle="collapse" data-target="#wlsm_notification_preferences_fields" aria-expanded="true" aria-controls="wlsm_notification_preferences_fields">
	<?php esc_html_e( 'Smart Notification Preferences', 'school-management' ); ?>
</button>

<div class="collapse border border-top-0 rounded-bottom" id="wlsm_notification_preferences_fields">
	<div class="p-3">
		<div class="wlsm-notification-preferences">
			<div class="row">
				<div class="col-md-12">
					<div class="wlsm-heading-bordered">
						<small class="text-secondary">
							<?php esc_html_e( 'Configure smart notification settings for auto-generated invoices', 'school-management' ); ?>
						</small>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_auto_notify_enabled" class="wlsm-font-bold">
							<?php esc_html_e( 'Enable Auto Notifications', 'school-management' ); ?>
						</label>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="auto_notify_enabled" id="wlsm_auto_notify_enabled" value="1" <?php checked( $auto_notify_enabled, true, true ); ?>>
							<label class="form-check-label" for="wlsm_auto_notify_enabled">
								<?php esc_html_e( 'Send notifications automatically when invoices are auto-generated', 'school-management' ); ?>
							</label>
						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_send_outside_business_hours" class="wlsm-font-bold">
							<?php esc_html_e( 'Send Outside Business Hours', 'school-management' ); ?>
						</label>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="send_outside_business_hours" id="wlsm_send_outside_business_hours" value="1" <?php checked( $send_outside_business_hours, true, true ); ?>>
							<label class="form-check-label" for="wlsm_send_outside_business_hours">
								<?php esc_html_e( 'Send notifications outside business hours (9 AM - 5 PM)', 'school-management' ); ?>
							</label>
						</div>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_batch_processing" class="wlsm-font-bold">
							<?php esc_html_e( 'Batch Processing', 'school-management' ); ?>
						</label>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="batch_processing" id="wlsm_batch_processing" value="1" <?php checked( $batch_processing, true, true ); ?>>
							<label class="form-check-label" for="wlsm_batch_processing">
								<?php esc_html_e( 'Process notifications in batches to avoid overwhelming email servers', 'school-management' ); ?>
							</label>
						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_rate_limiting" class="wlsm-font-bold">
							<?php esc_html_e( 'Rate Limiting', 'school-management' ); ?>
						</label>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="rate_limiting" id="wlsm_rate_limiting" value="1" <?php checked( $rate_limiting, true, true ); ?>>
							<label class="form-check-label" for="wlsm_rate_limiting">
								<?php esc_html_e( 'Limit number of emails sent per hour/day to prevent spam issues', 'school-management' ); ?>
							</label>
						</div>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_email_frequency" class="wlsm-font-bold">
							<?php esc_html_e( 'Email Frequency', 'school-management' ); ?>
						</label>
						<select name="email_frequency" id="wlsm_email_frequency" class="form-control">
							<option value="immediate" <?php selected( $email_frequency, 'immediate', true ); ?>>
								<?php esc_html_e( 'Immediate', 'school-management' ); ?>
							</option>
							<option value="daily" <?php selected( $email_frequency, 'daily', true ); ?>>
								<?php esc_html_e( 'Daily Digest', 'school-management' ); ?>
							</option>
							<option value="weekly" <?php selected( $email_frequency, 'weekly', true ); ?>>
								<?php esc_html_e( 'Weekly Digest', 'school-management' ); ?>
							</option>
						</select>
					</div>
				</div>

				<div class="col-md-6">
					<div class="form-group">
						<label class="wlsm-font-bold">
							<?php esc_html_e( 'Notification Types', 'school-management' ); ?>
						</label>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="notification_types[]" id="wlsm_notification_invoice_generated" value="invoice_generated" <?php checked( in_array( 'invoice_generated', $notification_types ), true, true ); ?>>
							<label class="form-check-label" for="wlsm_notification_invoice_generated">
								<?php esc_html_e( 'Invoice Generated', 'school-management' ); ?>
							</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="notification_types[]" id="wlsm_notification_invoice_due_date" value="invoice_due_date" <?php checked( in_array( 'invoice_due_date', $notification_types ), true, true ); ?>>
							<label class="form-check-label" for="wlsm_notification_invoice_due_date">
								<?php esc_html_e( 'Outstanding Fee Reminders', 'school-management' ); ?>
							</label>
						</div>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_max_emails_per_hour" class="wlsm-font-bold">
							<?php esc_html_e( 'Max Emails Per Hour', 'school-management' ); ?>
						</label>
						<input type="number" name="max_emails_per_hour" id="wlsm_max_emails_per_hour" class="form-control" value="<?php echo esc_attr( $max_emails_per_hour ); ?>" min="1" max="1000">
						<small class="form-text text-muted">
							<?php esc_html_e( 'Maximum number of emails to send per hour (recommended: 50)', 'school-management' ); ?>
						</small>
					</div>
				</div>

				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_max_emails_per_day" class="wlsm-font-bold">
							<?php esc_html_e( 'Max Emails Per Day', 'school-management' ); ?>
						</label>
						<input type="number" name="max_emails_per_day" id="wlsm_max_emails_per_day" class="form-control" value="<?php echo esc_attr( $max_emails_per_day ); ?>" min="1" max="10000">
						<small class="form-text text-muted">
							<?php esc_html_e( 'Maximum number of emails to send per day (recommended: 500)', 'school-management' ); ?>
						</small>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_business_hours_start" class="wlsm-font-bold">
							<?php esc_html_e( 'Business Hours Start', 'school-management' ); ?>
						</label>
						<select name="business_hours_start" id="wlsm_business_hours_start" class="form-control">
							<?php for ( $i = 0; $i < 24; $i++ ) : ?>
								<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $business_hours_start, $i, true ); ?>>
									<?php echo esc_html( sprintf( '%02d:00', $i ) ); ?>
								</option>
							<?php endfor; ?>
						</select>
					</div>
				</div>

				<div class="col-md-6">
					<div class="form-group">
						<label for="wlsm_business_hours_end" class="wlsm-font-bold">
							<?php esc_html_e( 'Business Hours End', 'school-management' ); ?>
						</label>
						<select name="business_hours_end" id="wlsm_business_hours_end" class="form-control">
							<?php for ( $i = 0; $i < 24; $i++ ) : ?>
								<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $business_hours_end, $i, true ); ?>>
									<?php echo esc_html( sprintf( '%02d:00', $i ) ); ?>
								</option>
							<?php endfor; ?>
						</select>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-12">
					<div class="alert alert-info">
						<h6><?php esc_html_e( 'Smart Notification Features:', 'school-management' ); ?></h6>
						<ul class="mb-0">
							<li><?php esc_html_e( 'Rate limiting prevents email server overload and spam issues', 'school-management' ); ?></li>
							<li><?php esc_html_e( 'Batch processing sends emails in small groups with delays', 'school-management' ); ?></li>
							<li><?php esc_html_e( 'Business hours control ensures notifications are sent at appropriate times', 'school-management' ); ?></li>
							<li><?php esc_html_e( 'Queued notifications are processed automatically when conditions are met', 'school-management' ); ?></li>
						</ul>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="col-md-12">
					<div class="form-group text-center">
						<button type="submit" class="btn btn-primary" id="wlsm-save-notification-preferences-btn">
							<i class="fas fa-save"></i>
							<?php esc_html_e( 'Save Notification Preferences', 'school-management' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row mt-3">
		<div class="col-md-12">
			<div class="card">
				<div class="card-header">
					<h5 class="card-title">
						<i class="fas fa-chart-bar text-primary"></i>
						<?php esc_html_e( 'Notification Statistics', 'school-management' ); ?>
					</h5>
				</div>
				<div class="card-body">
					<div class="row" id="notification-stats">
						<div class="col-md-3">
							<div class="text-center">
								<h3 class="text-primary" id="total-notifications">-</h3>
								<p class="text-muted"><?php esc_html_e( 'Total Notifications', 'school-management' ); ?></p>
							</div>
						</div>
						<div class="col-md-3">
							<div class="text-center">
								<h3 class="text-success" id="sent-notifications">-</h3>
								<p class="text-muted"><?php esc_html_e( 'Sent', 'school-management' ); ?></p>
							</div>
						</div>
						<div class="col-md-3">
							<div class="text-center">
								<h3 class="text-warning" id="queued-notifications">-</h3>
								<p class="text-muted"><?php esc_html_e( 'Queued', 'school-management' ); ?></p>
							</div>
						</div>
						<div class="col-md-3">
							<div class="text-center">
								<h3 class="text-danger" id="failed-notifications">-</h3>
								<p class="text-muted"><?php esc_html_e( 'Failed', 'school-management' ); ?></p>
							</div>
						</div>
					</div>
					<div class="row mt-3">
						<div class="col-md-6">
							<button type="button" class="btn btn-info btn-sm" id="refresh-stats">
								<i class="fas fa-sync-alt"></i>
								<?php esc_html_e( 'Refresh Stats', 'school-management' ); ?>
							</button>
							<button type="button" class="btn btn-warning btn-sm ml-2" id="clear-queue">
								<i class="fas fa-trash"></i>
								<?php esc_html_e( 'Clear Queue', 'school-management' ); ?>
							</button>
							<button type="button" class="btn btn-secondary btn-sm ml-2" id="debug-invoices">
								<i class="fas fa-bug"></i>
								<?php esc_html_e( 'Debug Invoices', 'school-management' ); ?>
							</button>
						</div>
						<div class="col-md-6">
							<div class="form-group mb-0">
								<label for="stats-days" class="sr-only"><?php esc_html_e( 'Days', 'school-management' ); ?></label>
								<select id="stats-days" class="form-control form-control-sm" style="width: auto; display: inline-block;">
									<option value="1"><?php esc_html_e( 'Last 24 hours', 'school-management' ); ?></option>
									<option value="7" selected><?php esc_html_e( 'Last 7 days', 'school-management' ); ?></option>
									<option value="30"><?php esc_html_e( 'Last 30 days', 'school-management' ); ?></option>
								</select>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row mt-3">
		<div class="col-md-12">
			<div class="card">
				<div class="card-header">
					<h5 class="card-title">
						<i class="fas fa-vial text-primary"></i>
						<?php esc_html_e( 'Test Notifications', 'school-management' ); ?>
					</h5>
				</div>
				<div class="card-body">
					<form id="test-notification-form">
						<div class="row">
							<div class="col-md-6">
								<div class="form-group">
									<label for="test-email"><?php esc_html_e( 'Test Email Address', 'school-management' ); ?></label>
									<input type="email" class="form-control" id="test-email" name="test_email">
									<small class="form-text text-muted">
										<?php esc_html_e( 'Enter an email address to send a test notification', 'school-management' ); ?>
									</small>
								</div>
							</div>
							<div class="col-md-6">
								<div class="form-group">
									<label>&nbsp;</label>
									<div>
										<button type="submit" class="btn btn-primary">
											<i class="fas fa-paper-plane"></i>
											<?php esc_html_e( 'Send Test Notification', 'school-management' ); ?>
										</button>
									</div>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
