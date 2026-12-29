<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';

$settings_inventory = WLSM_M_Staff_Inventory::get_settings( $school_id );
$stores             = WLSM_M_Staff_Inventory::get_stores( $school_id );
$menu_labels        = WLSM_M_Staff_Inventory::menu_module_labels();
$menu_flags         = isset( $settings_inventory['menus'] ) ? $settings_inventory['menus'] : WLSM_M_Staff_Inventory::default_menu_modules();
$seeded_at          = get_option( 'wlsm_inv_seeded_' . $school_id );
?>
<div class="tab-pane fade" id="wlsm-school-inventory" role="tabpanel" aria-labelledby="wlsm-school-inventory-tab">
	<div class="row">
		<div class="col-md-10">
			<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-save-school-inventory-settings-form">
				<?php
				$nonce_action = 'save-school-inventory-settings';
				$nonce        = wp_create_nonce( $nonce_action );
				?>
				<input type="hidden" name="<?php echo esc_attr( $nonce_action ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
				<input type="hidden" name="action" value="wlsm-save-school-inventory-settings">

				<h5 class="wlsm-font-bold mb-3"><?php esc_html_e( 'Operational Settings', 'school-management' ); ?></h5>

				<div class="row">
					<div class="col-md-4">
						<label for="wlsm_default_store_id" class="wlsm-font-bold"><?php esc_html_e( 'Default Store', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<select name="default_store_id" id="wlsm_default_store_id" class="form-control">
								<option value="0"><?php esc_html_e( 'Select', 'school-management' ); ?></option>
								<?php foreach ( $stores as $store ) { ?>
									<option value="<?php echo esc_attr( $store->ID ); ?>" <?php selected( $settings_inventory['default_store_id'], $store->ID ); ?>><?php echo esc_html( $store->name ); ?></option>
								<?php } ?>
							</select>
						</div>
					</div>
				</div>

				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'PO Approval Required', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( 1, (int) $settings_inventory['po_approval_required'], true ); ?> class="form-check-input" type="radio" name="po_approval_required" id="wlsm_po_approval_required_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_po_approval_required_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, (int) $settings_inventory['po_approval_required'], true ); ?> class="form-check-input" type="radio" name="po_approval_required" id="wlsm_po_approval_required_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_po_approval_required_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Allow Negative Stock', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( 1, (int) $settings_inventory['allow_negative_stock'], true ); ?> class="form-check-input" type="radio" name="allow_negative_stock" id="wlsm_allow_negative_stock_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_allow_negative_stock_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, (int) $settings_inventory['allow_negative_stock'], true ); ?> class="form-check-input" type="radio" name="allow_negative_stock" id="wlsm_allow_negative_stock_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_allow_negative_stock_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Auto-Create Expense on Goods Receipt', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( 1, (int) $settings_inventory['auto_create_expense'], true ); ?> class="form-check-input" type="radio" name="auto_create_expense" id="wlsm_auto_create_expense_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_auto_create_expense_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, (int) $settings_inventory['auto_create_expense'], true ); ?> class="form-check-input" type="radio" name="auto_create_expense" id="wlsm_auto_create_expense_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_auto_create_expense_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<div class="row">
					<div class="col-md-4">
						<label class="wlsm-font-bold"><?php esc_html_e( 'Low Stock Notifications', 'school-management' ); ?>:</label>
					</div>
					<div class="col-md-8">
						<div class="form-group">
							<div class="form-check form-check-inline">
								<input <?php checked( 1, (int) $settings_inventory['low_stock_notify'], true ); ?> class="form-check-input" type="radio" name="low_stock_notify" id="wlsm_low_stock_notify_1" value="1">
								<label class="ml-1 form-check-label text-primary font-weight-bold" for="wlsm_low_stock_notify_1"><?php esc_html_e( 'Yes', 'school-management' ); ?></label>
							</div>
							<div class="form-check form-check-inline">
								<input <?php checked( 0, (int) $settings_inventory['low_stock_notify'], true ); ?> class="form-check-input" type="radio" name="low_stock_notify" id="wlsm_low_stock_notify_0" value="0">
								<label class="ml-1 form-check-label text-danger font-weight-bold" for="wlsm_low_stock_notify_0"><?php esc_html_e( 'No', 'school-management' ); ?></label>
							</div>
						</div>
					</div>
				</div>

				<hr>
				<h5 class="wlsm-font-bold mb-2"><?php esc_html_e( 'Inventory Module Menus', 'school-management' ); ?></h5>
				<p class="text-secondary mb-3"><?php esc_html_e( 'Turn individual inventory menus on or off for this school. Dashboard remains available whenever Inventory is enabled.', 'school-management' ); ?></p>

				<div class="row">
					<?php foreach ( $menu_labels as $menu_key => $menu_label ) { ?>
						<div class="col-md-6 mb-2">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="menus[<?php echo esc_attr( $menu_key ); ?>]" id="wlsm_inv_menu_<?php echo esc_attr( $menu_key ); ?>" value="1" <?php checked( ! empty( $menu_flags[ $menu_key ] ) ); ?>>
								<label class="form-check-label wlsm-font-bold" for="wlsm_inv_menu_<?php echo esc_attr( $menu_key ); ?>">
									<?php echo esc_html( $menu_label ); ?>
								</label>
							</div>
						</div>
					<?php } ?>
				</div>

				<div class="row mt-3">
					<div class="col-md-12 text-center">
						<button type="submit" class="btn btn-primary" id="wlsm-save-school-inventory-settings-btn">
							<i class="fas fa-save"></i>&nbsp;
							<?php esc_html_e( 'Save', 'school-management' ); ?>
						</button>
					</div>
				</div>
			</form>

			<hr class="mt-4">
			<h5 class="wlsm-font-bold mb-2"><?php esc_html_e( 'Sample Data', 'school-management' ); ?></h5>
			<p class="text-secondary">
				<?php esc_html_e( 'Load starter categories, suppliers, stores, consumable items (with stock), assets, and one sample purchase order.', 'school-management' ); ?>
				<?php if ( $seeded_at ) { ?>
					<br><span class="text-success"><?php echo esc_html( sprintf( __( 'Last seeded: %s', 'school-management' ), $seeded_at ) ); ?></span>
				<?php } ?>
			</p>
			<form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" id="wlsm-seed-inventory-data-form" class="mb-3">
				<?php
				$seed_nonce_action = 'seed-inventory-data';
				$seed_nonce        = wp_create_nonce( $seed_nonce_action );
				?>
				<input type="hidden" name="<?php echo esc_attr( $seed_nonce_action ); ?>" value="<?php echo esc_attr( $seed_nonce ); ?>">
				<input type="hidden" name="action" value="wlsm-seed-inventory-data">
				<div class="form-check mb-2">
					<input class="form-check-input" type="checkbox" name="force_reseed" id="wlsm_force_reseed" value="1">
					<label class="form-check-label text-danger" for="wlsm_force_reseed">
						<?php esc_html_e( 'Force re-seed (deletes existing inventory data for this school first)', 'school-management' ); ?>
					</label>
				</div>
				<button type="submit" class="btn btn-secondary" id="wlsm-seed-inventory-data-btn">
					<i class="fas fa-database"></i>&nbsp;
					<?php esc_html_e( 'Seed Inventory Sample Data', 'school-management' ); ?>
				</button>
			</form>
		</div>
	</div>
</div>
