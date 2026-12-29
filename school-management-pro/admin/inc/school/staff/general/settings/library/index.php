<?php
defined( 'ABSPATH' ) || die();

$settings_library = WLSM_M_Setting::get_settings_library( $school_id );
?>
<div class="tab-pane fade" id="wlsm-school-library" role="tabpanel" aria-labelledby="wlsm-school-library-tab">

	<div class="row">
		<div class="col-md-10">
			<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-school-library-settings-form">
				<?php
				$nonce_action = 'save-school-library-settings';
				$nonce        = wp_create_nonce( $nonce_action );
				?>
				<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
				<input type="hidden" name="action" value="wlsm-save-school-library-settings">

				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Loan Period', 'school-management' ); ?></h5>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_default_loan_days" class="wlsm-font-bold"><?php esc_html_e( 'Default Loan Days', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="1" name="default_loan_days" class="form-control" id="wlsm_default_loan_days" value="<?php echo esc_attr( $settings_library['default_loan_days'] ); ?>">
							<p class="description"><?php esc_html_e( 'Used to auto-fill return date when issuing books.', 'school-management' ); ?></p>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Require Return Date', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['require_return_date'], true ); ?> class="form-check-input" type="radio" name="require_return_date" id="wlsm_require_return_date_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_require_return_date_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['require_return_date'], true ); ?> class="form-check-input" type="radio" name="require_return_date" id="wlsm_require_return_date_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_require_return_date_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<hr>
				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Issue Policies', 'school-management' ); ?></h5>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_max_books_per_student" class="wlsm-font-bold"><?php esc_html_e( 'Max Pending Books / Student', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="1" name="max_books_per_student" class="form-control" id="wlsm_max_books_per_student" value="<?php echo esc_attr( $settings_library['max_books_per_student'] ); ?>">
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Enforce Max Books Limit', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['enforce_max_books'], true ); ?> class="form-check-input" type="radio" name="enforce_max_books" id="wlsm_enforce_max_books_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_enforce_max_books_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['enforce_max_books'], true ); ?> class="form-check-input" type="radio" name="enforce_max_books" id="wlsm_enforce_max_books_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_enforce_max_books_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Require Library Card', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['require_library_card'], true ); ?> class="form-check-input" type="radio" name="require_library_card" id="wlsm_require_library_card_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_require_library_card_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['require_library_card'], true ); ?> class="form-check-input" type="radio" name="require_library_card" id="wlsm_require_library_card_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_require_library_card_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Allow Duplicate Title While Pending', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['allow_duplicate_title'], true ); ?> class="form-check-input" type="radio" name="allow_duplicate_title" id="wlsm_allow_duplicate_title_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_allow_duplicate_title_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['allow_duplicate_title'], true ); ?> class="form-check-input" type="radio" name="allow_duplicate_title" id="wlsm_allow_duplicate_title_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_allow_duplicate_title_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Enforce Stock Availability', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['enforce_stock'], true ); ?> class="form-check-input" type="radio" name="enforce_stock" id="wlsm_enforce_stock_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_enforce_stock_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['enforce_stock'], true ); ?> class="form-check-input" type="radio" name="enforce_stock" id="wlsm_enforce_stock_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_enforce_stock_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Allow Quantity Edit', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['allow_quantity_edit'], true ); ?> class="form-check-input" type="radio" name="allow_quantity_edit" id="wlsm_allow_quantity_edit_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_allow_quantity_edit_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['allow_quantity_edit'], true ); ?> class="form-check-input" type="radio" name="allow_quantity_edit" id="wlsm_allow_quantity_edit_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_allow_quantity_edit_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_max_quantity_per_issue" class="wlsm-font-bold"><?php esc_html_e( 'Max Quantity Per Student / Issue', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="1" step="1" name="max_quantity_per_issue" class="form-control" id="wlsm_max_quantity_per_issue" value="<?php echo esc_attr( $settings_library['max_quantity_per_issue'] ); ?>">
						</div>
					</div>
				</div>

				<hr>
				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Renewals', 'school-management' ); ?></h5>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Allow Renewal', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['allow_renewal'], true ); ?> class="form-check-input" type="radio" name="allow_renewal" id="wlsm_allow_renewal_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_allow_renewal_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['allow_renewal'], true ); ?> class="form-check-input" type="radio" name="allow_renewal" id="wlsm_allow_renewal_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_allow_renewal_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_max_renewals" class="wlsm-font-bold"><?php esc_html_e( 'Max Renewals', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="1" name="max_renewals" class="form-control" id="wlsm_max_renewals" value="<?php echo esc_attr( $settings_library['max_renewals'] ); ?>">
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_renewal_days" class="wlsm-font-bold"><?php esc_html_e( 'Days Added On Renewal', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="1" step="1" name="renewal_days" class="form-control" id="wlsm_renewal_days" value="<?php echo esc_attr( $settings_library['renewal_days'] ); ?>">
						</div>
					</div>
				</div>

				<hr>
				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Fines & Overdue', 'school-management' ); ?></h5>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Enable Fines', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['enable_fines'], true ); ?> class="form-check-input" type="radio" name="enable_fines" id="wlsm_enable_fines_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_enable_fines_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['enable_fines'], true ); ?> class="form-check-input" type="radio" name="enable_fines" id="wlsm_enable_fines_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_enable_fines_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_fine_per_day" class="wlsm-font-bold"><?php esc_html_e( 'Fine Per Day', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="0.01" name="fine_per_day" class="form-control" id="wlsm_fine_per_day" value="<?php echo esc_attr( $settings_library['fine_per_day'] ); ?>">
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_fine_grace_days" class="wlsm-font-bold"><?php esc_html_e( 'Grace Days', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="1" name="fine_grace_days" class="form-control" id="wlsm_fine_grace_days" value="<?php echo esc_attr( $settings_library['fine_grace_days'] ); ?>">
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Auto-Create Unpaid Fine Invoice', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['auto_create_fine_invoice'], true ); ?> class="form-check-input" type="radio" name="auto_create_fine_invoice" id="wlsm_auto_create_fine_invoice_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_auto_create_fine_invoice_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['auto_create_fine_invoice'], true ); ?> class="form-check-input" type="radio" name="auto_create_fine_invoice" id="wlsm_auto_create_fine_invoice_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_auto_create_fine_invoice_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<hr>
				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Reminders & Permissions', 'school-management' ); ?></h5>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Send Due Reminders', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['send_due_reminders'], true ); ?> class="form-check-input" type="radio" name="send_due_reminders" id="wlsm_send_due_reminders_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_send_due_reminders_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['send_due_reminders'], true ); ?> class="form-check-input" type="radio" name="send_due_reminders" id="wlsm_send_due_reminders_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_send_due_reminders_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_reminder_days_before" class="wlsm-font-bold"><?php esc_html_e( 'Remind Days Before Due', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<input type="number" min="0" step="1" name="reminder_days_before" class="form-control" id="wlsm_reminder_days_before" value="<?php echo esc_attr( $settings_library['reminder_days_before'] ); ?>">
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Soft-Delete (Void) Issues', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['soft_delete_issues'], true ); ?> class="form-check-input" type="radio" name="soft_delete_issues" id="wlsm_soft_delete_issues_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_soft_delete_issues_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['soft_delete_issues'], true ); ?> class="form-check-input" type="radio" name="soft_delete_issues" id="wlsm_soft_delete_issues_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_soft_delete_issues_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Strict Return Permission', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( true, $settings_library['return_permission_strict'], true ); ?> class="form-check-input" type="radio" name="return_permission_strict" id="wlsm_return_permission_strict_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_return_permission_strict_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( false, $settings_library['return_permission_strict'], true ); ?> class="form-check-input" type="radio" name="return_permission_strict" id="wlsm_return_permission_strict_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_return_permission_strict_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
							<p class="description"><?php esc_html_e( 'When Yes, staff need Return Books permission. When No, View Library is enough.', 'school-management' ); ?></p>
						</div>
					</div>
				</div>

				<div class="row mt-2">
					<div class="col-md-12 text-center">
						<button type="submit" class="btn btn-primary" id="wlsm-save-school-library-settings-btn">
							<i class="fas fa-save"></i>&nbsp;
							<?php esc_html_e( 'Save', 'school-management' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>

</div>
