<?php
defined( 'ABSPATH' ) || die();

class WLSM_M_Staff_Inventory {

	public static function get_dashboard_page_url() {
		return admin_url( 'admin.php?page=' . WLSM_MENU_STAFF_INVENTORY );
	}

	public static function get_page_url( $slug ) {
		return admin_url( 'admin.php?page=' . $slug );
	}

	public static function get_settings( $school_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT setting_value FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = %s',
			$school_id,
			'inventory'
		) );
		$defaults = array(
			'default_store_id'       => 0,
			'po_approval_required'   => 1,
			'allow_negative_stock'   => 0,
			'auto_create_expense'    => 1,
			'low_stock_notify'       => 0,
			'menus'                  => self::default_menu_modules(),
		);
		if ( ! $row || empty( $row->setting_value ) ) {
			return $defaults;
		}
		$settings = maybe_unserialize( $row->setting_value );
		if ( ! is_array( $settings ) ) {
			return $defaults;
		}
		$settings = array_merge( $defaults, $settings );
		$settings['menus'] = array_merge( self::default_menu_modules(), isset( $settings['menus'] ) && is_array( $settings['menus'] ) ? $settings['menus'] : array() );
		return $settings;
	}

	/**
	 * Default enabled inventory submenus (1 = visible).
	 */
	public static function default_menu_modules() {
		return array(
			'categories'         => 1,
			'suppliers'          => 1,
			'stores'             => 1,
			'items'              => 1,
			'assets'             => 1,
			'purchase_orders'    => 1,
			'goods_receipts'     => 1,
			'transfers'          => 1,
			'adjustments'        => 1,
			'issues'             => 1,
			'store_sales'        => 1,
			'asset_assignments'  => 1,
			'maintenance'        => 1,
			'reports'            => 1,
		);
	}

	public static function menu_module_labels() {
		return array(
			'categories'         => esc_html__( 'Categories', 'school-management' ),
			'suppliers'          => esc_html__( 'Suppliers', 'school-management' ),
			'stores'             => esc_html__( 'Stores', 'school-management' ),
			'items'              => esc_html__( 'Items', 'school-management' ),
			'assets'             => esc_html__( 'Asset Register', 'school-management' ),
			'purchase_orders'    => esc_html__( 'Purchase Orders', 'school-management' ),
			'goods_receipts'     => esc_html__( 'Goods Receipt', 'school-management' ),
			'transfers'          => esc_html__( 'Stock Transfers', 'school-management' ),
			'adjustments'        => esc_html__( 'Stock Adjustments', 'school-management' ),
			'issues'             => esc_html__( 'Issue / Return', 'school-management' ),
			'store_sales'        => esc_html__( 'Store Sales', 'school-management' ),
			'asset_assignments'  => esc_html__( 'Asset Assignments', 'school-management' ),
			'maintenance'        => esc_html__( 'Maintenance', 'school-management' ),
			'reports'            => esc_html__( 'Reports', 'school-management' ),
		);
	}

	public static function menu_slug_map() {
		return array(
			WLSM_MENU_STAFF_INV_CATEGORIES  => 'categories',
			WLSM_MENU_STAFF_INV_SUPPLIERS   => 'suppliers',
			WLSM_MENU_STAFF_INV_STORES      => 'stores',
			WLSM_MENU_STAFF_INV_ITEMS       => 'items',
			WLSM_MENU_STAFF_INV_ASSETS      => 'assets',
			WLSM_MENU_STAFF_INV_PO          => 'purchase_orders',
			WLSM_MENU_STAFF_INV_GR          => 'goods_receipts',
			WLSM_MENU_STAFF_INV_TRANSFERS   => 'transfers',
			WLSM_MENU_STAFF_INV_ADJUSTMENTS => 'adjustments',
			WLSM_MENU_STAFF_INV_ISSUES      => 'issues',
			WLSM_MENU_STAFF_INV_SALES       => 'store_sales',
			WLSM_MENU_STAFF_INV_ASSIGNMENTS => 'asset_assignments',
			WLSM_MENU_STAFF_INV_MAINTENANCE => 'maintenance',
			WLSM_MENU_STAFF_INV_REPORTS     => 'reports',
		);
	}

	public static function is_menu_enabled( $school_id, $menu_key ) {
		$settings = self::get_settings( $school_id );
		$menus    = isset( $settings['menus'] ) && is_array( $settings['menus'] ) ? $settings['menus'] : self::default_menu_modules();
		return ! empty( $menus[ $menu_key ] );
	}

	public static function save_settings( $school_id, $data ) {
		global $wpdb;
		$settings = self::get_settings( $school_id );
		if ( isset( $data['menus'] ) && is_array( $data['menus'] ) ) {
			$normalized = self::default_menu_modules();
			foreach ( $normalized as $key => $default ) {
				$normalized[ $key ] = ! empty( $data['menus'][ $key ] ) ? 1 : 0;
			}
			$data['menus'] = $normalized;
		}
		$settings = array_merge( $settings, $data );
		$existing = $wpdb->get_row( $wpdb->prepare(
			'SELECT ID FROM ' . WLSM_SETTINGS . ' WHERE school_id = %d AND setting_key = %s',
			$school_id,
			'inventory'
		) );
		if ( $existing ) {
			$wpdb->update(
				WLSM_SETTINGS,
				array( 'setting_value' => serialize( $settings ) ),
				array( 'ID' => $existing->ID )
			);
		} else {
			$wpdb->insert(
				WLSM_SETTINGS,
				array(
					'school_id'     => $school_id,
					'setting_key'   => 'inventory',
					'setting_value' => serialize( $settings ),
				)
			);
		}
		return $settings;
	}

	public static function generate_number( $school_id, $prefix ) {
		return $prefix . '-' . $school_id . '-' . strtoupper( wp_generate_password( 8, false, false ) );
	}

	/**
	 * Post a stock movement and update cached balance.
	 *
	 * @return true|WP_Error
	 */
	public static function post_movement( $args ) {
		global $wpdb;

		$school_id      = absint( $args['school_id'] );
		$item_id        = absint( $args['item_id'] );
		$store_id       = absint( $args['store_id'] );
		$qty_delta      = floatval( $args['qty_delta'] );
		$movement_type  = sanitize_text_field( $args['movement_type'] );
		$unit_cost      = isset( $args['unit_cost'] ) ? floatval( $args['unit_cost'] ) : 0;
		$reference_type = isset( $args['reference_type'] ) ? sanitize_text_field( $args['reference_type'] ) : '';
		$reference_id   = isset( $args['reference_id'] ) ? absint( $args['reference_id'] ) : 0;
		$created_by     = isset( $args['created_by'] ) ? absint( $args['created_by'] ) : get_current_user_id();
		$manage_tx      = empty( $args['skip_transaction'] );

		if ( ! $school_id || ! $item_id || ! $store_id || 0.0 === $qty_delta ) {
			return new WP_Error( 'inv_invalid', esc_html__( 'Invalid stock movement.', 'school-management' ) );
		}

		$settings = self::get_settings( $school_id );
		$balance  = self::get_balance( $school_id, $item_id, $store_id );
		$new_qty  = floatval( $balance ) + $qty_delta;

		if ( $new_qty < 0 && empty( $settings['allow_negative_stock'] ) ) {
			return new WP_Error( 'inv_negative', esc_html__( 'Insufficient stock for this operation.', 'school-management' ) );
		}

		if ( $manage_tx ) {
			$wpdb->query( 'START TRANSACTION' );
		}

		$inserted = $wpdb->insert(
			WLSM_INV_MOVEMENTS,
			array(
				'movement_type'  => $movement_type,
				'item_id'        => $item_id,
				'store_id'       => $store_id,
				'qty_delta'      => $qty_delta,
				'unit_cost'      => $unit_cost,
				'reference_type' => $reference_type,
				'reference_id'   => $reference_id,
				'created_by'     => $created_by,
				'school_id'      => $school_id,
			)
		);

		if ( false === $inserted ) {
			if ( $manage_tx ) {
				$wpdb->query( 'ROLLBACK' );
			}
			return new WP_Error( 'inv_ledger', esc_html__( 'Failed to write stock ledger.', 'school-management' ) );
		}

		$existing = $wpdb->get_row( $wpdb->prepare(
			'SELECT ID FROM ' . WLSM_INV_STOCK_BALANCES . ' WHERE school_id = %d AND item_id = %d AND store_id = %d',
			$school_id,
			$item_id,
			$store_id
		) );

		if ( $existing ) {
			$ok = $wpdb->update(
				WLSM_INV_STOCK_BALANCES,
				array(
					'quantity_on_hand' => $new_qty,
					'updated_at'       => current_time( 'mysql' ),
				),
				array( 'ID' => $existing->ID )
			);
		} else {
			$ok = $wpdb->insert(
				WLSM_INV_STOCK_BALANCES,
				array(
					'item_id'          => $item_id,
					'store_id'         => $store_id,
					'quantity_on_hand' => $new_qty,
					'school_id'        => $school_id,
					'updated_at'       => current_time( 'mysql' ),
				)
			);
		}

		if ( false === $ok ) {
			if ( $manage_tx ) {
				$wpdb->query( 'ROLLBACK' );
			}
			return new WP_Error( 'inv_balance', esc_html__( 'Failed to update stock balance.', 'school-management' ) );
		}

		if ( $manage_tx ) {
			$wpdb->query( 'COMMIT' );
		}

		return true;
	}

	public static function get_balance( $school_id, $item_id, $store_id ) {
		global $wpdb;
		$qty = $wpdb->get_var( $wpdb->prepare(
			'SELECT quantity_on_hand FROM ' . WLSM_INV_STOCK_BALANCES . ' WHERE school_id = %d AND item_id = %d AND store_id = %d',
			$school_id,
			$item_id,
			$store_id
		) );
		return $qty ? floatval( $qty ) : 0;
	}

	public static function get_categories( $school_id, $type = '' ) {
		global $wpdb;
		$sql    = 'SELECT * FROM ' . WLSM_INV_CATEGORIES . ' WHERE school_id = %d';
		$params = array( $school_id );
		if ( $type ) {
			$sql     .= ' AND (type = %s OR type = %s)';
			$params[] = $type;
			$params[] = 'both';
		}
		$sql .= ' ORDER BY name ASC';
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	public static function get_suppliers( $school_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_SUPPLIERS . ' WHERE school_id = %d ORDER BY name ASC',
			$school_id
		) );
	}

	public static function get_stores( $school_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_STORES . ' WHERE school_id = %d ORDER BY is_default DESC, name ASC',
			$school_id
		) );
	}

	public static function get_items( $school_id, $active_only = true ) {
		global $wpdb;
		$sql = 'SELECT i.*, c.name AS category_name FROM ' . WLSM_INV_ITEMS . ' as i
			LEFT JOIN ' . WLSM_INV_CATEGORIES . ' as c ON c.ID = i.category_id
			WHERE i.school_id = %d';
		if ( $active_only ) {
			$sql .= ' AND i.is_active = 1';
		}
		$sql .= ' ORDER BY i.name ASC';
		return $wpdb->get_results( $wpdb->prepare( $sql, $school_id ) );
	}

	public static function fetch_category( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_CATEGORIES . ' WHERE school_id = %d AND ID = %d',
			$school_id,
			$id
		) );
	}

	public static function fetch_supplier( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_SUPPLIERS . ' WHERE school_id = %d AND ID = %d',
			$school_id,
			$id
		) );
	}

	public static function fetch_store( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_STORES . ' WHERE school_id = %d AND ID = %d',
			$school_id,
			$id
		) );
	}

	public static function fetch_item( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . WLSM_INV_ITEMS . ' WHERE school_id = %d AND ID = %d',
			$school_id,
			$id
		) );
	}

	public static function fetch_asset( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT a.*, c.name AS category_name, s.name AS store_name FROM ' . WLSM_INV_ASSETS . ' as a
			LEFT JOIN ' . WLSM_INV_CATEGORIES . ' as c ON c.ID = a.category_id
			LEFT JOIN ' . WLSM_INV_STORES . ' as s ON s.ID = a.store_id
			WHERE a.school_id = %d AND a.ID = %d',
			$school_id,
			$id
		) );
	}

	public static function fetch_po( $school_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT po.*, su.name AS supplier_name, st.name AS store_name FROM ' . WLSM_INV_PURCHASE_ORDERS . ' as po
			LEFT JOIN ' . WLSM_INV_SUPPLIERS . ' as su ON su.ID = po.supplier_id
			LEFT JOIN ' . WLSM_INV_STORES . ' as st ON st.ID = po.store_id
			WHERE po.school_id = %d AND po.ID = %d',
			$school_id,
			$id
		) );
	}

	public static function get_po_items( $po_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT pi.*, i.name AS item_name, i.sku FROM ' . WLSM_INV_PO_ITEMS . ' as pi
			LEFT JOIN ' . WLSM_INV_ITEMS . ' as i ON i.ID = pi.item_id
			WHERE pi.po_id = %d',
			$po_id
		) );
	}

	public static function dashboard_counts( $school_id ) {
		global $wpdb;
		$low_stock = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_ITEMS . ' as i
			INNER JOIN (
				SELECT item_id, SUM(quantity_on_hand) AS qty FROM ' . WLSM_INV_STOCK_BALANCES . '
				WHERE school_id = %d GROUP BY item_id
			) b ON b.item_id = i.ID
			WHERE i.school_id = %d AND i.is_active = 1 AND b.qty <= i.reorder_level',
			$school_id,
			$school_id
		) );
		$open_pos = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_PURCHASE_ORDERS . ' WHERE school_id = %d AND status IN ("draft","approved","partial")',
			$school_id
		) );
		$due_maint = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_ASSET_MAINTENANCE . ' WHERE school_id = %d AND next_due_date IS NOT NULL AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)',
			$school_id
		) );
		$items = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_ITEMS . ' WHERE school_id = %d AND is_active = 1',
			$school_id
		) );
		$assets = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_ASSETS . ' WHERE school_id = %d AND status != "disposed"',
			$school_id
		) );
		return array(
			'low_stock'           => absint( $low_stock ),
			'open_pos'            => absint( $open_pos ),
			'maintenance_due'     => absint( $due_maint ),
			'active_items'        => absint( $items ),
			'active_assets'       => absint( $assets ),
		);
	}

	public static function po_statuses() {
		return array(
			'draft'     => esc_html__( 'Draft', 'school-management' ),
			'approved'  => esc_html__( 'Approved', 'school-management' ),
			'partial'   => esc_html__( 'Partially Received', 'school-management' ),
			'closed'    => esc_html__( 'Closed', 'school-management' ),
			'cancelled' => esc_html__( 'Cancelled', 'school-management' ),
		);
	}

	public static function asset_statuses() {
		return array(
			'available'   => esc_html__( 'Available', 'school-management' ),
			'assigned'    => esc_html__( 'Assigned', 'school-management' ),
			'maintenance' => esc_html__( 'Maintenance', 'school-management' ),
			'disposed'    => esc_html__( 'Disposed', 'school-management' ),
		);
	}

	/**
	 * Seed sample inventory data for a school.
	 *
	 * @param int  $school_id School ID.
	 * @param bool $force     Re-seed even if data already exists.
	 * @return array|WP_Error Stats or error.
	 */
	public static function seed_sample_data( $school_id, $force = false ) {
		global $wpdb;
		$school_id = absint( $school_id );
		if ( ! $school_id ) {
			return new WP_Error( 'inv_seed', esc_html__( 'Invalid school.', 'school-management' ) );
		}

		$existing_stores = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . WLSM_INV_STORES . ' WHERE school_id = %d',
			$school_id
		) );
		if ( $existing_stores > 0 && ! $force ) {
			return new WP_Error( 'inv_seed_exists', esc_html__( 'Inventory data already exists for this school. Enable Force re-seed to replace sample rows.', 'school-management' ) );
		}

		if ( $force && $existing_stores > 0 ) {
			self::clear_seed_data( $school_id );
		}

		$now  = current_time( 'mysql' );
		$today = current_time( 'Y-m-d' );
		$user = get_current_user_id() ? get_current_user_id() : 1;
		$stats = array(
			'categories' => 0,
			'suppliers'  => 0,
			'stores'     => 0,
			'items'      => 0,
			'assets'     => 0,
			'stock'      => 0,
			'pos'        => 0,
		);

		$categories = array(
			array( 'name' => 'Stationery', 'type' => 'consumable' ),
			array( 'name' => 'Laboratory Supplies', 'type' => 'consumable' ),
			array( 'name' => 'Cleaning Materials', 'type' => 'consumable' ),
			array( 'name' => 'ICT Equipment', 'type' => 'asset' ),
			array( 'name' => 'Furniture', 'type' => 'asset' ),
			array( 'name' => 'General', 'type' => 'both' ),
		);
		$cat_ids = array();
		foreach ( $categories as $cat ) {
			$wpdb->insert( WLSM_INV_CATEGORIES, array(
				'name' => $cat['name'], 'type' => $cat['type'], 'school_id' => $school_id, 'created_at' => $now,
			) );
			$cat_ids[ $cat['name'] ] = (int) $wpdb->insert_id;
			$stats['categories']++;
		}

		$suppliers = array(
			array( 'name' => 'OfficeMart Supplies Ltd', 'contact_person' => 'Ada Okoro', 'phone' => '08031234567', 'email' => 'sales@officemart.example', 'address' => 'Wuse Zone 4, Abuja' ),
			array( 'name' => 'EduLab Scientific', 'contact_person' => 'Chinedu Bello', 'phone' => '08029876543', 'email' => 'orders@edulab.example', 'address' => 'Garki, Abuja' ),
			array( 'name' => 'TechGear Nigeria', 'contact_person' => 'Fatima Yusuf', 'phone' => '08015551234', 'email' => 'info@techgear.example', 'address' => 'Ikeja, Lagos' ),
		);
		$sup_ids = array();
		foreach ( $suppliers as $sup ) {
			$wpdb->insert( WLSM_INV_SUPPLIERS, array_merge( $sup, array( 'school_id' => $school_id, 'created_at' => $now ) ) );
			$sup_ids[] = (int) $wpdb->insert_id;
			$stats['suppliers']++;
		}

		$stores = array(
			array( 'name' => 'Main Store', 'location' => 'Admin Block', 'is_default' => 1 ),
			array( 'name' => 'Science Lab Store', 'location' => 'Science Block', 'is_default' => 0 ),
			array( 'name' => 'ICT Store', 'location' => 'Computer Lab', 'is_default' => 0 ),
		);
		$store_ids = array();
		foreach ( $stores as $st ) {
			$wpdb->insert( WLSM_INV_STORES, array_merge( $st, array( 'school_id' => $school_id, 'created_at' => $now ) ) );
			$store_ids[ $st['name'] ] = (int) $wpdb->insert_id;
			$stats['stores']++;
		}
		$main_store = $store_ids['Main Store'];
		$lab_store  = $store_ids['Science Lab Store'];
		$ict_store  = $store_ids['ICT Store'];

		self::save_settings( $school_id, array( 'default_store_id' => $main_store ) );

		$items = array(
			array( 'sku' => 'STA-NOTE-A4', 'name' => 'A4 Exercise Book', 'category' => 'Stationery', 'unit' => 'pcs', 'reorder_level' => 50, 'unit_cost' => 120, 'sell_price' => 200, 'qty_main' => 200 ),
			array( 'sku' => 'STA-PEN-BLU', 'name' => 'Blue Ballpoint Pen', 'category' => 'Stationery', 'unit' => 'pcs', 'reorder_level' => 100, 'unit_cost' => 40, 'sell_price' => 80, 'qty_main' => 500 ),
			array( 'sku' => 'STA-CHALK', 'name' => 'Box of Chalk (White)', 'category' => 'Stationery', 'unit' => 'box', 'reorder_level' => 20, 'unit_cost' => 350, 'sell_price' => 500, 'qty_main' => 40 ),
			array( 'sku' => 'LAB-GLOVE', 'name' => 'Lab Safety Gloves', 'category' => 'Laboratory Supplies', 'unit' => 'pair', 'reorder_level' => 30, 'unit_cost' => 250, 'sell_price' => 400, 'qty_main' => 10, 'qty_lab' => 60 ),
			array( 'sku' => 'LAB-BEAKER', 'name' => 'Glass Beaker 250ml', 'category' => 'Laboratory Supplies', 'unit' => 'pcs', 'reorder_level' => 15, 'unit_cost' => 800, 'sell_price' => 1200, 'qty_lab' => 25 ),
			array( 'sku' => 'CLN-SOAP', 'name' => 'Liquid Soap (5L)', 'category' => 'Cleaning Materials', 'unit' => 'can', 'reorder_level' => 10, 'unit_cost' => 2500, 'sell_price' => 3500, 'qty_main' => 18 ),
			array( 'sku' => 'CLN-DISINF', 'name' => 'Disinfectant Spray', 'category' => 'Cleaning Materials', 'unit' => 'pcs', 'reorder_level' => 12, 'unit_cost' => 1800, 'sell_price' => 2500, 'qty_main' => 8 ),
			array( 'sku' => 'GEN-UNIFORM', 'name' => 'School Uniform Badge', 'category' => 'General', 'unit' => 'pcs', 'reorder_level' => 40, 'unit_cost' => 150, 'sell_price' => 300, 'qty_main' => 120 ),
		);
		$item_ids = array();
		foreach ( $items as $it ) {
			$wpdb->insert( WLSM_INV_ITEMS, array(
				'sku' => $it['sku'], 'name' => $it['name'],
				'category_id' => isset( $cat_ids[ $it['category'] ] ) ? $cat_ids[ $it['category'] ] : null,
				'unit' => $it['unit'], 'reorder_level' => $it['reorder_level'],
				'unit_cost' => $it['unit_cost'], 'sell_price' => $it['sell_price'],
				'is_active' => 1, 'school_id' => $school_id, 'created_at' => $now,
			) );
			$item_id = (int) $wpdb->insert_id;
			$item_ids[ $it['sku'] ] = $item_id;
			$stats['items']++;

			$placements = array();
			if ( ! empty( $it['qty_main'] ) ) {
				$placements[ $main_store ] = floatval( $it['qty_main'] );
			}
			if ( ! empty( $it['qty_lab'] ) ) {
				$placements[ $lab_store ] = floatval( $it['qty_lab'] );
			}
			foreach ( $placements as $store_id => $qty ) {
				$result = self::post_movement( array(
					'school_id'      => $school_id,
					'item_id'        => $item_id,
					'store_id'       => $store_id,
					'qty_delta'      => $qty,
					'unit_cost'      => $it['unit_cost'],
					'movement_type'  => 'adjustment',
					'reference_type' => 'seed',
					'reference_id'   => 0,
					'created_by'     => $user,
				) );
				if ( ! is_wp_error( $result ) ) {
					$stats['stock']++;
				}
			}
		}

		$assets = array(
			array( 'tag' => 'AST-PRJ-001', 'name' => 'Epson Classroom Projector', 'serial' => 'EP-2024-001', 'category' => 'ICT Equipment', 'store' => $ict_store, 'cost' => 185000 ),
			array( 'tag' => 'AST-LAP-001', 'name' => 'Staff Laptop Dell Latitude', 'serial' => 'DL-LAT-8841', 'category' => 'ICT Equipment', 'store' => $ict_store, 'cost' => 420000 ),
			array( 'tag' => 'AST-PRT-001', 'name' => 'HP LaserJet Printer', 'serial' => 'HP-LJ-5520', 'category' => 'ICT Equipment', 'store' => $main_store, 'cost' => 95000 ),
			array( 'tag' => 'AST-DSK-001', 'name' => 'Teacher Desk (Oak)', 'serial' => 'FD-DSK-12', 'category' => 'Furniture', 'store' => $main_store, 'cost' => 45000 ),
			array( 'tag' => 'AST-CHAIR-01', 'name' => 'Executive Office Chair', 'serial' => 'FD-CHR-07', 'category' => 'Furniture', 'store' => $main_store, 'cost' => 32000 ),
		);
		foreach ( $assets as $a ) {
			$wpdb->insert( WLSM_INV_ASSETS, array(
				'name' => $a['name'], 'asset_tag' => $a['tag'], 'serial_no' => $a['serial'],
				'category_id' => isset( $cat_ids[ $a['category'] ] ) ? $cat_ids[ $a['category'] ] : null,
				'store_id' => $a['store'], 'asset_condition' => 'good', 'status' => 'available',
				'purchase_date' => $today, 'purchase_cost' => $a['cost'],
				'warranty_expiry' => gmdate( 'Y-m-d', strtotime( '+12 months' ) ),
				'school_id' => $school_id, 'created_at' => $now,
			) );
			$stats['assets']++;
		}

		// Sample approved PO (open for receiving demo).
		if ( ! empty( $sup_ids ) && isset( $item_ids['STA-NOTE-A4'] ) ) {
			$po_number = self::generate_number( $school_id, 'PO' );
			$wpdb->insert( WLSM_INV_PURCHASE_ORDERS, array(
				'po_number' => $po_number, 'supplier_id' => $sup_ids[0], 'store_id' => $main_store,
				'status' => 'approved', 'order_date' => $today,
				'expected_date' => gmdate( 'Y-m-d', strtotime( '+7 days' ) ),
				'total' => 12000, 'notes' => 'Seed sample purchase order',
				'created_by' => $user, 'school_id' => $school_id, 'created_at' => $now,
			) );
			$po_id = (int) $wpdb->insert_id;
			$wpdb->insert( WLSM_INV_PO_ITEMS, array(
				'po_id' => $po_id, 'item_id' => $item_ids['STA-NOTE-A4'],
				'qty_ordered' => 100, 'qty_received' => 0, 'unit_cost' => 120,
			) );
			if ( isset( $item_ids['STA-PEN-BLU'] ) ) {
				$wpdb->insert( WLSM_INV_PO_ITEMS, array(
					'po_id' => $po_id, 'item_id' => $item_ids['STA-PEN-BLU'],
					'qty_ordered' => 200, 'qty_received' => 0, 'unit_cost' => 40,
				) );
			}
			$stats['pos']++;
		}

		update_option( 'wlsm_inv_seeded_' . $school_id, current_time( 'mysql' ) );

		return $stats;
	}

	/**
	 * Remove inventory data for a school (used before force re-seed).
	 */
	public static function clear_seed_data( $school_id ) {
		global $wpdb;
		$school_id = absint( $school_id );

		$po_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_INV_PURCHASE_ORDERS . ' WHERE school_id = %d', $school_id ) );
		if ( $po_ids ) {
			$in = implode( ',', array_map( 'absint', $po_ids ) );
			$gr_ids = $wpdb->get_col( "SELECT ID FROM " . WLSM_INV_GOODS_RECEIPTS . " WHERE po_id IN ({$in})" );
			if ( $gr_ids ) {
				$gin = implode( ',', array_map( 'absint', $gr_ids ) );
				$wpdb->query( "DELETE FROM " . WLSM_INV_GR_ITEMS . " WHERE gr_id IN ({$gin})" );
			}
			$wpdb->query( "DELETE FROM " . WLSM_INV_GOODS_RECEIPTS . " WHERE po_id IN ({$in})" );
			$wpdb->query( "DELETE FROM " . WLSM_INV_PO_ITEMS . " WHERE po_id IN ({$in})" );
		}

		$sale_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_INV_STORE_SALES . ' WHERE school_id = %d', $school_id ) );
		if ( $sale_ids ) {
			$sin = implode( ',', array_map( 'absint', $sale_ids ) );
			$wpdb->query( "DELETE FROM " . WLSM_INV_STORE_SALE_ITEMS . " WHERE sale_id IN ({$sin})" );
		}
		$issue_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_INV_ISSUES . ' WHERE school_id = %d', $school_id ) );
		if ( $issue_ids ) {
			$iin = implode( ',', array_map( 'absint', $issue_ids ) );
			$wpdb->query( "DELETE FROM " . WLSM_INV_ISSUE_ITEMS . " WHERE issue_id IN ({$iin})" );
		}
		$tr_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_INV_TRANSFERS . ' WHERE school_id = %d', $school_id ) );
		if ( $tr_ids ) {
			$tin = implode( ',', array_map( 'absint', $tr_ids ) );
			$wpdb->query( "DELETE FROM " . WLSM_INV_TRANSFER_ITEMS . " WHERE transfer_id IN ({$tin})" );
		}
		$adj_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM ' . WLSM_INV_ADJUSTMENTS . ' WHERE school_id = %d', $school_id ) );
		if ( $adj_ids ) {
			$ain = implode( ',', array_map( 'absint', $adj_ids ) );
			$wpdb->query( "DELETE FROM " . WLSM_INV_ADJUSTMENT_ITEMS . " WHERE adjustment_id IN ({$ain})" );
		}

		$wpdb->delete( WLSM_INV_PURCHASE_ORDERS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_STORE_SALES, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ISSUES, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_TRANSFERS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ADJUSTMENTS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ASSET_MAINTENANCE, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ASSET_ASSIGNMENTS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_MOVEMENTS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_STOCK_BALANCES, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ASSETS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_ITEMS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_STORES, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_SUPPLIERS, array( 'school_id' => $school_id ) );
		$wpdb->delete( WLSM_INV_CATEGORIES, array( 'school_id' => $school_id ) );
		delete_option( 'wlsm_inv_seeded_' . $school_id );
	}
}
