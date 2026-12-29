<?php
defined( 'ABSPATH' ) || die();

require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/staff/WLSM_M_Staff_Inventory.php';
require_once WLSM_PLUGIN_DIR_PATH . 'includes/helpers/WLSM_M_Invoice.php';

class WLSM_Staff_Inventory {

	private static function require_perm( $cap ) {
		$current_user = WLSM_M_Role::can( $cap );
		if ( ! $current_user ) {
			die();
		}
		return $current_user;
	}

	private static function datatable_query( $base_query, $count_query, $search_cols, $order_cols, $default_order ) {
		global $wpdb;
		$query_filter = $base_query;
		$condition    = '';

		if ( isset( $_POST['search']['value'] ) ) {
			$search_value = sanitize_text_field( $_POST['search']['value'] );
			if ( '' !== $search_value ) {
				$parts = array();
				foreach ( $search_cols as $col ) {
					$parts[] = '(' . $col . ' LIKE "%' . esc_sql( $search_value ) . '%")';
				}
				$condition     = implode( ' OR ', $parts );
				$query_filter .= ' AND (' . $condition . ')';
			}
		}

		if ( isset( $_POST['order'] ) && isset( $order_cols[ $_POST['order']['0']['column'] ] ) ) {
			$order_by     = sanitize_text_field( $order_cols[ $_POST['order']['0']['column'] ] );
			$order_dir    = sanitize_text_field( $_POST['order']['0']['dir'] );
			$query_filter .= ' ORDER BY ' . $order_by . ' ' . $order_dir;
		} else {
			$query_filter .= ' ' . $default_order;
		}

		$limit = '';
		if ( isset( $_POST['length'] ) && -1 != $_POST['length'] ) {
			$start  = absint( $_POST['start'] );
			$length = absint( $_POST['length'] );
			$limit  = ' LIMIT ' . $start . ', ' . $length;
		}

		$total_rows_count = $wpdb->get_var( $count_query );
		if ( $condition ) {
			$filter_rows_count = $wpdb->get_var( $count_query . ' AND (' . $condition . ')' );
		} else {
			$filter_rows_count = $total_rows_count;
		}

		$rows = $wpdb->get_results( $query_filter . $limit );

		return array( $rows, $total_rows_count, $filter_rows_count );
	}

	private static function action_links( $page_url, $id, $edit_cap, $delete_cap, $delete_class, $delete_attr, $nonce_prefix, $delete_msg ) {
		$edit = WLSM_M_Role::can( $edit_cap )
			? '<a class="text-primary" href="' . esc_url( $page_url . '&action=save&id=' . $id ) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;&nbsp;'
			: '';
		$del  = WLSM_M_Role::can( $delete_cap )
			? '<a class="text-danger ' . esc_attr( $delete_class ) . '" data-nonce="' . esc_attr( wp_create_nonce( $nonce_prefix . $id ) ) . '" data-' . esc_attr( $delete_attr ) . '="' . esc_attr( $id ) . '" href="#" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr( $delete_msg ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Confirm', 'school-management' ) . '"><span class="dashicons dashicons-trash"></span></a>'
			: '';
		return $edit . $del;
	}

	/* ---------- Categories ---------- */
	public static function fetch_categories() {
		$current_user = self::require_perm( 'view_inventory' );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_CATEGORIES );

		$base  = 'SELECT * FROM ' . WLSM_INV_CATEGORIES . ' WHERE school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_CATEGORIES . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'name', 'type' ), array( 'name', 'type' ), 'ORDER BY ID DESC' );

		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->name ),
				esc_html( ucfirst( $row->type ) ),
				self::action_links( $page_url, $row->ID, 'edit_inventory', 'delete_inventory', 'wlsm-delete-inv-category', 'category', 'delete-inv-category-', __( 'This will delete the category.', 'school-management' ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_category() {
		$current_user = self::require_perm( array( 'add_inventory', 'edit_inventory' ) );
		$school_id    = $current_user['school']['id'];
		global $wpdb;

		try {
			ob_start();
			$id   = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
			$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
			$type = isset( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : 'both';

			if ( $id ) {
				if ( ! wp_verify_nonce( $_POST[ 'edit-inv-category-' . $id ], 'edit-inv-category-' . $id ) ) {
					die();
				}
				if ( ! WLSM_M_Role::can( 'edit_inventory' ) ) {
					die();
				}
			} else {
				if ( ! wp_verify_nonce( $_POST['add-inv-category'], 'add-inv-category' ) ) {
					die();
				}
				if ( ! WLSM_M_Role::can( 'add_inventory' ) ) {
					die();
				}
			}

			$errors = array();
			if ( empty( $name ) ) {
				$errors['name'] = esc_html__( 'Please enter a name.', 'school-management' );
			}
			if ( ! in_array( $type, array( 'asset', 'consumable', 'both' ), true ) ) {
				$errors['type'] = esc_html__( 'Invalid type.', 'school-management' );
			}
			if ( count( $errors ) ) {
				wp_send_json_error( $errors );
			}

			$data = array(
				'name'      => $name,
				'type'      => $type,
				'school_id' => $school_id,
			);

			if ( $id ) {
				$data['updated_at'] = current_time( 'mysql' );
				$wpdb->update( WLSM_INV_CATEGORIES, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
				$message = esc_html__( 'Category updated successfully.', 'school-management' );
				$reset   = false;
			} else {
				$wpdb->insert( WLSM_INV_CATEGORIES, $data );
				$message = esc_html__( 'Category added successfully.', 'school-management' );
				$reset   = true;
			}
			wp_send_json_success( array( 'message' => $message, 'reset' => $reset ) );
		} catch ( Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}

	public static function delete_category() {
		$current_user = self::require_perm( 'delete_inventory' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-category-' . $id ], 'delete-inv-category-' . $id ) ) {
			die();
		}
		$wpdb->delete( WLSM_INV_CATEGORIES, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Category deleted successfully.', 'school-management' ) ) );
	}

	/* ---------- Suppliers ---------- */
	public static function fetch_suppliers() {
		$current_user = self::require_perm( array( 'view_inventory', 'manage_suppliers' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_SUPPLIERS );
		$base  = 'SELECT * FROM ' . WLSM_INV_SUPPLIERS . ' WHERE school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_SUPPLIERS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'name', 'contact_person', 'phone', 'email' ), array( 'name', 'contact_person', 'phone', 'email' ), 'ORDER BY ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->name ),
				esc_html( $row->contact_person ),
				esc_html( $row->phone ),
				esc_html( $row->email ),
				self::action_links( $page_url, $row->ID, 'manage_suppliers', 'manage_suppliers', 'wlsm-delete-inv-supplier', 'supplier', 'delete-inv-supplier-', __( 'This will delete the supplier.', 'school-management' ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_supplier() {
		$current_user = self::require_perm( 'manage_suppliers' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['supplier_id'] ) ? absint( $_POST['supplier_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-supplier-' . $id ], 'edit-inv-supplier-' . $id ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-supplier'], 'add-inv-supplier' ) ) { die(); }
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		if ( empty( $name ) ) {
			wp_send_json_error( array( 'name' => esc_html__( 'Please enter a name.', 'school-management' ) ) );
		}
		$data = array(
			'name'           => $name,
			'contact_person' => isset( $_POST['contact_person'] ) ? sanitize_text_field( $_POST['contact_person'] ) : '',
			'phone'          => isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '',
			'email'          => isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '',
			'address'        => isset( $_POST['address'] ) ? sanitize_textarea_field( $_POST['address'] ) : '',
			'school_id'      => $school_id,
		);
		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update( WLSM_INV_SUPPLIERS, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
			wp_send_json_success( array( 'message' => esc_html__( 'Supplier updated successfully.', 'school-management' ), 'reset' => false ) );
		}
		$wpdb->insert( WLSM_INV_SUPPLIERS, $data );
		wp_send_json_success( array( 'message' => esc_html__( 'Supplier added successfully.', 'school-management' ), 'reset' => true ) );
	}

	public static function delete_supplier() {
		$current_user = self::require_perm( 'manage_suppliers' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['supplier_id'] ) ? absint( $_POST['supplier_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-supplier-' . $id ], 'delete-inv-supplier-' . $id ) ) { die(); }
		$wpdb->delete( WLSM_INV_SUPPLIERS, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Supplier deleted successfully.', 'school-management' ) ) );
	}

	/* ---------- Stores ---------- */
	public static function fetch_stores() {
		$current_user = self::require_perm( array( 'view_inventory', 'manage_stores' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_STORES );
		$base  = 'SELECT * FROM ' . WLSM_INV_STORES . ' WHERE school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_STORES . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'name', 'location' ), array( 'name', 'location', 'is_default' ), 'ORDER BY is_default DESC, ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->name ),
				esc_html( $row->location ),
				$row->is_default ? esc_html__( 'Yes', 'school-management' ) : esc_html__( 'No', 'school-management' ),
				self::action_links( $page_url, $row->ID, 'manage_stores', 'manage_stores', 'wlsm-delete-inv-store', 'store', 'delete-inv-store-', __( 'This will delete the store.', 'school-management' ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_store() {
		$current_user = self::require_perm( 'manage_stores' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-store-' . $id ], 'edit-inv-store-' . $id ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-store'], 'add-inv-store' ) ) { die(); }
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		if ( empty( $name ) ) {
			wp_send_json_error( array( 'name' => esc_html__( 'Please enter a name.', 'school-management' ) ) );
		}
		$is_default = isset( $_POST['is_default'] ) ? 1 : 0;
		if ( $is_default ) {
			$wpdb->update( WLSM_INV_STORES, array( 'is_default' => 0 ), array( 'school_id' => $school_id ) );
		}
		$data = array(
			'name'       => $name,
			'location'   => isset( $_POST['location'] ) ? sanitize_text_field( $_POST['location'] ) : '',
			'is_default' => $is_default,
			'school_id'  => $school_id,
		);
		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update( WLSM_INV_STORES, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
			wp_send_json_success( array( 'message' => esc_html__( 'Store updated successfully.', 'school-management' ), 'reset' => false ) );
		}
		$wpdb->insert( WLSM_INV_STORES, $data );
		wp_send_json_success( array( 'message' => esc_html__( 'Store added successfully.', 'school-management' ), 'reset' => true ) );
	}

	public static function delete_store() {
		$current_user = self::require_perm( 'manage_stores' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-store-' . $id ], 'delete-inv-store-' . $id ) ) { die(); }
		$wpdb->delete( WLSM_INV_STORES, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Store deleted successfully.', 'school-management' ) ) );
	}

	/* ---------- Items ---------- */
	public static function fetch_items() {
		$current_user = self::require_perm( 'view_inventory' );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ITEMS );
		$base = 'SELECT i.*, c.name AS category_name,
			COALESCE((SELECT SUM(quantity_on_hand) FROM ' . WLSM_INV_STOCK_BALANCES . ' b WHERE b.item_id = i.ID), 0) AS stock_qty
			FROM ' . WLSM_INV_ITEMS . ' i
			LEFT JOIN ' . WLSM_INV_CATEGORIES . ' c ON c.ID = i.category_id
			WHERE i.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ITEMS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query(
			$base,
			$count,
			array( 'i.sku', 'i.name', 'c.name' ),
			array( 'i.sku', 'i.name', 'c.name', 'i.unit', 'i.reorder_level', 'i.unit_cost', 'i.sell_price', 'stock_qty' ),
			'ORDER BY i.ID DESC'
		);
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->sku ),
				esc_html( $row->name ),
				esc_html( $row->category_name ),
				esc_html( $row->unit ),
				esc_html( $row->reorder_level ),
				esc_html( WLSM_Config::get_money_text( $row->unit_cost, $school_id ) ),
				esc_html( WLSM_Config::get_money_text( $row->sell_price, $school_id ) ),
				esc_html( $row->stock_qty ),
				self::action_links( $page_url, $row->ID, 'edit_inventory', 'delete_inventory', 'wlsm-delete-inv-item', 'item', 'delete-inv-item-', __( 'This will delete the item.', 'school-management' ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_item() {
		$current_user = self::require_perm( array( 'add_inventory', 'edit_inventory' ) );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-item-' . $id ], 'edit-inv-item-' . $id ) ) { die(); }
			if ( ! WLSM_M_Role::can( 'edit_inventory' ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-item'], 'add-inv-item' ) ) { die(); }
			if ( ! WLSM_M_Role::can( 'add_inventory' ) ) { die(); }
		}
		$sku  = isset( $_POST['sku'] ) ? sanitize_text_field( $_POST['sku'] ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		$errors = array();
		if ( empty( $sku ) ) { $errors['sku'] = esc_html__( 'Please enter SKU.', 'school-management' ); }
		if ( empty( $name ) ) { $errors['name'] = esc_html__( 'Please enter a name.', 'school-management' ); }
		if ( $errors ) { wp_send_json_error( $errors ); }

		$data = array(
			'sku'           => $sku,
			'name'          => $name,
			'category_id'   => isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : null,
			'unit'          => isset( $_POST['unit'] ) ? sanitize_text_field( $_POST['unit'] ) : 'pcs',
			'reorder_level' => isset( $_POST['reorder_level'] ) ? floatval( $_POST['reorder_level'] ) : 0,
			'unit_cost'     => isset( $_POST['unit_cost'] ) ? floatval( $_POST['unit_cost'] ) : 0,
			'sell_price'    => isset( $_POST['sell_price'] ) ? floatval( $_POST['sell_price'] ) : 0,
			'is_active'     => isset( $_POST['is_active'] ) ? 1 : 0,
			'description'   => isset( $_POST['description'] ) ? sanitize_textarea_field( $_POST['description'] ) : '',
			'school_id'     => $school_id,
		);
		if ( ! $data['category_id'] ) { $data['category_id'] = null; }
		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update( WLSM_INV_ITEMS, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
			wp_send_json_success( array( 'message' => esc_html__( 'Item updated successfully.', 'school-management' ), 'reset' => false ) );
		}
		// New items default to active if checkbox missing on first add with checked default.
		if ( ! isset( $_POST['is_active'] ) && ! $id ) {
			$data['is_active'] = 1;
		}
		$wpdb->insert( WLSM_INV_ITEMS, $data );
		wp_send_json_success( array( 'message' => esc_html__( 'Item added successfully.', 'school-management' ), 'reset' => true ) );
	}

	public static function delete_item() {
		$current_user = self::require_perm( 'delete_inventory' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-item-' . $id ], 'delete-inv-item-' . $id ) ) { die(); }
		$wpdb->delete( WLSM_INV_ITEMS, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Item deleted successfully.', 'school-management' ) ) );
	}

	/* ---------- Assets ---------- */
	public static function fetch_assets() {
		$current_user = self::require_perm( array( 'view_inventory', 'manage_assets' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ASSETS );
		$base = 'SELECT a.*, s.name AS store_name FROM ' . WLSM_INV_ASSETS . ' a
			LEFT JOIN ' . WLSM_INV_STORES . ' s ON s.ID = a.store_id
			WHERE a.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ASSETS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query(
			$base, $count,
			array( 'a.asset_tag', 'a.name', 'a.serial_no', 'a.status' ),
			array( 'a.asset_tag', 'a.name', 'a.serial_no', 's.name', 'a.asset_condition', 'a.status', 'a.purchase_cost' ),
			'ORDER BY a.ID DESC'
		);
		$statuses = WLSM_M_Staff_Inventory::asset_statuses();
		$data = array();
		foreach ( $rows as $row ) {
			$actions = self::action_links( $page_url, $row->ID, 'manage_assets', 'manage_assets', 'wlsm-delete-inv-asset', 'asset', 'delete-inv-asset-', __( 'This will delete the asset.', 'school-management' ) );
			if ( 'disposed' !== $row->status && WLSM_M_Role::can( 'manage_assets' ) ) {
				$actions .= '&nbsp;<a class="text-warning wlsm-dispose-inv-asset" href="#" data-asset="' . esc_attr( $row->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'dispose-asset-' . $row->ID ) ) . '" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Mark this asset as disposed?', 'school-management' ) . '" data-cancel="' . esc_attr__( 'Cancel', 'school-management' ) . '" data-submit="' . esc_attr__( 'Dispose', 'school-management' ) . '"><span class="dashicons dashicons-dismiss"></span></a>';
			}
			$data[] = array(
				esc_html( $row->asset_tag ),
				esc_html( $row->name ),
				esc_html( $row->serial_no ),
				esc_html( $row->store_name ),
				esc_html( $row->asset_condition ),
				esc_html( isset( $statuses[ $row->status ] ) ? $statuses[ $row->status ] : $row->status ),
				esc_html( WLSM_Config::get_money_text( $row->purchase_cost, $school_id ) ),
				$actions,
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_asset() {
		$current_user = self::require_perm( 'manage_assets' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['asset_id'] ) ? absint( $_POST['asset_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-asset-' . $id ], 'edit-inv-asset-' . $id ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-asset'], 'add-inv-asset' ) ) { die(); }
		}
		$tag  = isset( $_POST['asset_tag'] ) ? sanitize_text_field( $_POST['asset_tag'] ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		$errors = array();
		if ( empty( $tag ) ) { $errors['asset_tag'] = esc_html__( 'Please enter asset tag.', 'school-management' ); }
		if ( empty( $name ) ) { $errors['name'] = esc_html__( 'Please enter a name.', 'school-management' ); }
		if ( $errors ) { wp_send_json_error( $errors ); }

		$dup = $wpdb->get_var( $wpdb->prepare(
			'SELECT ID FROM ' . WLSM_INV_ASSETS . ' WHERE school_id = %d AND asset_tag = %s AND ID != %d',
			$school_id, $tag, $id
		) );
		if ( $dup ) {
			wp_send_json_error( array( 'asset_tag' => esc_html__( 'Asset tag already exists.', 'school-management' ) ) );
		}

		$purchase_date = isset( $_POST['purchase_date'] ) ? sanitize_text_field( $_POST['purchase_date'] ) : '';
		$warranty      = isset( $_POST['warranty_expiry'] ) ? sanitize_text_field( $_POST['warranty_expiry'] ) : '';
		if ( $purchase_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $purchase_date );
			$purchase_date = $dt ? $dt->format( 'Y-m-d' ) : null;
		} else { $purchase_date = null; }
		if ( $warranty ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $warranty );
			$warranty = $dt ? $dt->format( 'Y-m-d' ) : null;
		} else { $warranty = null; }

		$data = array(
			'asset_tag'        => $tag,
			'name'             => $name,
			'serial_no'        => isset( $_POST['serial_no'] ) ? sanitize_text_field( $_POST['serial_no'] ) : '',
			'category_id'      => isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : null,
			'store_id'         => isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : null,
			'asset_condition'  => isset( $_POST['asset_condition'] ) ? sanitize_text_field( $_POST['asset_condition'] ) : 'good',
			'purchase_date'    => $purchase_date,
			'purchase_cost'    => isset( $_POST['purchase_cost'] ) ? floatval( $_POST['purchase_cost'] ) : 0,
			'warranty_expiry'  => $warranty,
			'status'           => isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'available',
			'notes'            => isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '',
			'school_id'        => $school_id,
		);
		if ( ! $data['category_id'] ) { $data['category_id'] = null; }
		if ( ! $data['store_id'] ) { $data['store_id'] = null; }

		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update( WLSM_INV_ASSETS, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
			wp_send_json_success( array( 'message' => esc_html__( 'Asset updated successfully.', 'school-management' ), 'reset' => false ) );
		}
		$wpdb->insert( WLSM_INV_ASSETS, $data );
		wp_send_json_success( array( 'message' => esc_html__( 'Asset added successfully.', 'school-management' ), 'reset' => true ) );
	}

	public static function delete_asset() {
		$current_user = self::require_perm( 'manage_assets' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['asset_id'] ) ? absint( $_POST['asset_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-asset-' . $id ], 'delete-inv-asset-' . $id ) ) { die(); }
		$wpdb->delete( WLSM_INV_ASSETS, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Asset deleted successfully.', 'school-management' ) ) );
	}

	/* ---------- Purchase Orders ---------- */
	public static function fetch_purchase_orders() {
		$current_user = self::require_perm( array( 'view_inventory', 'create_purchase_order' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_PO );
		$base = 'SELECT po.*, su.name AS supplier_name, st.name AS store_name FROM ' . WLSM_INV_PURCHASE_ORDERS . ' po
			LEFT JOIN ' . WLSM_INV_SUPPLIERS . ' su ON su.ID = po.supplier_id
			LEFT JOIN ' . WLSM_INV_STORES . ' st ON st.ID = po.store_id
			WHERE po.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_PURCHASE_ORDERS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'po.po_number', 'su.name', 'po.status' ), array( 'po.po_number', 'su.name', 'st.name', 'po.status', 'po.order_date', 'po.total' ), 'ORDER BY po.ID DESC' );
		$statuses = WLSM_M_Staff_Inventory::po_statuses();
		$data = array();
		foreach ( $rows as $row ) {
			$actions = '';
			if ( WLSM_M_Role::can( 'create_purchase_order' ) && in_array( $row->status, array( 'draft' ), true ) ) {
				$actions .= '<a class="text-primary" href="' . esc_url( $page_url . '&action=save&id=' . $row->ID ) . '"><span class="dashicons dashicons-edit"></span></a>&nbsp;';
			}
			if ( WLSM_M_Role::can( 'approve_purchase_order' ) && 'draft' === $row->status ) {
				$actions .= '<a class="btn btn-sm btn-success wlsm-approve-po" href="#" data-po="' . esc_attr( $row->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'approve-po-' . $row->ID ) ) . '">' . esc_html__( 'Approve', 'school-management' ) . '</a>&nbsp;';
			}
			if ( WLSM_M_Role::can( 'create_purchase_order' ) && in_array( $row->status, array( 'draft', 'approved' ), true ) ) {
				$actions .= '<a class="text-danger wlsm-cancel-po" href="#" data-po="' . esc_attr( $row->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'cancel-po-' . $row->ID ) ) . '" data-message-title="' . esc_attr__( 'Please Confirm!', 'school-management' ) . '" data-message-content="' . esc_attr__( 'Cancel this purchase order?', 'school-management' ) . '" data-cancel="' . esc_attr__( 'No', 'school-management' ) . '" data-submit="' . esc_attr__( 'Yes', 'school-management' ) . '">' . esc_html__( 'Cancel', 'school-management' ) . '</a>';
			}
			$actions .= '&nbsp;<a class="text-info" href="' . esc_url( $page_url . '&action=view&id=' . $row->ID ) . '"><span class="dashicons dashicons-visibility"></span></a>';
			$data[] = array(
				esc_html( $row->po_number ),
				esc_html( $row->supplier_name ),
				esc_html( $row->store_name ),
				esc_html( isset( $statuses[ $row->status ] ) ? $statuses[ $row->status ] : $row->status ),
				esc_html( $row->order_date ? WLSM_Config::get_date_text( $row->order_date ) : '' ),
				esc_html( WLSM_Config::get_money_text( $row->total, $school_id ) ),
				$actions,
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_purchase_order() {
		$current_user = self::require_perm( 'create_purchase_order' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['po_id'] ) ? absint( $_POST['po_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-po-' . $id ], 'edit-inv-po-' . $id ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-po'], 'add-inv-po' ) ) { die(); }
		}

		$supplier_id = isset( $_POST['supplier_id'] ) ? absint( $_POST['supplier_id'] ) : 0;
		$store_id    = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		$order_date  = isset( $_POST['order_date'] ) ? sanitize_text_field( $_POST['order_date'] ) : '';
		$expected    = isset( $_POST['expected_date'] ) ? sanitize_text_field( $_POST['expected_date'] ) : '';
		$notes       = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';
		$item_ids    = isset( $_POST['item_id'] ) && is_array( $_POST['item_id'] ) ? array_map( 'absint', $_POST['item_id'] ) : array();
		$qtys        = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? $_POST['qty'] : array();
		$costs       = isset( $_POST['unit_cost'] ) && is_array( $_POST['unit_cost'] ) ? $_POST['unit_cost'] : array();

		$errors = array();
		if ( ! $supplier_id ) { $errors['supplier_id'] = esc_html__( 'Select a supplier.', 'school-management' ); }
		if ( ! $store_id ) { $errors['store_id'] = esc_html__( 'Select a store.', 'school-management' ); }
		if ( empty( $item_ids ) ) { $errors['item_id'] = esc_html__( 'Add at least one item.', 'school-management' ); }
		if ( $order_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $order_date );
			$order_date = $dt ? $dt->format( 'Y-m-d' ) : current_time( 'Y-m-d' );
		} else {
			$order_date = current_time( 'Y-m-d' );
		}
		if ( $expected ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $expected );
			$expected = $dt ? $dt->format( 'Y-m-d' ) : null;
		} else { $expected = null; }

		$lines = array();
		$total = 0;
		foreach ( $item_ids as $i => $item_id ) {
			if ( ! $item_id ) { continue; }
			$qty  = isset( $qtys[ $i ] ) ? floatval( $qtys[ $i ] ) : 0;
			$cost = isset( $costs[ $i ] ) ? floatval( $costs[ $i ] ) : 0;
			if ( $qty <= 0 ) { continue; }
			$lines[] = array( 'item_id' => $item_id, 'qty_ordered' => $qty, 'unit_cost' => $cost );
			$total  += $qty * $cost;
		}
		if ( empty( $lines ) ) { $errors['item_id'] = esc_html__( 'Add at least one valid line.', 'school-management' ); }
		if ( $errors ) { wp_send_json_error( $errors ); }

		if ( $id ) {
			$po = WLSM_M_Staff_Inventory::fetch_po( $school_id, $id );
			if ( ! $po || 'draft' !== $po->status ) {
				wp_send_json_error( esc_html__( 'Only draft POs can be edited.', 'school-management' ) );
			}
		}

		try {
			$wpdb->query( 'START TRANSACTION' );
			$data = array(
				'supplier_id'   => $supplier_id,
				'store_id'      => $store_id,
				'order_date'    => $order_date,
				'expected_date' => $expected,
				'notes'         => $notes,
				'total'         => $total,
				'school_id'     => $school_id,
			);
			if ( $id ) {
				$data['updated_at'] = current_time( 'mysql' );
				$wpdb->update( WLSM_INV_PURCHASE_ORDERS, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
				$wpdb->delete( WLSM_INV_PO_ITEMS, array( 'po_id' => $id ) );
				$po_id = $id;
				$msg   = esc_html__( 'Purchase order updated.', 'school-management' );
				$reset = false;
			} else {
				$data['po_number']  = WLSM_M_Staff_Inventory::generate_number( $school_id, 'PO' );
				$data['status']     = 'draft';
				$data['created_by'] = get_current_user_id();
				$wpdb->insert( WLSM_INV_PURCHASE_ORDERS, $data );
				$po_id = $wpdb->insert_id;
				$msg   = esc_html__( 'Purchase order created.', 'school-management' );
				$reset = true;
			}
			foreach ( $lines as $line ) {
				$line['po_id'] = $po_id;
				$line['qty_received'] = 0;
				$wpdb->insert( WLSM_INV_PO_ITEMS, $line );
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => $msg, 'reset' => $reset ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	public static function approve_purchase_order() {
		$current_user = self::require_perm( 'approve_purchase_order' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['po_id'] ) ? absint( $_POST['po_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'approve-po-' . $id ], 'approve-po-' . $id ) ) { die(); }
		$po = WLSM_M_Staff_Inventory::fetch_po( $school_id, $id );
		if ( ! $po || 'draft' !== $po->status ) {
			wp_send_json_error( esc_html__( 'PO cannot be approved.', 'school-management' ) );
		}
		$settings = WLSM_M_Staff_Inventory::get_settings( $school_id );
		$wpdb->update( WLSM_INV_PURCHASE_ORDERS, array( 'status' => 'approved', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Purchase order approved.', 'school-management' ) ) );
	}

	public static function cancel_purchase_order() {
		$current_user = self::require_perm( 'create_purchase_order' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['po_id'] ) ? absint( $_POST['po_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'cancel-po-' . $id ], 'cancel-po-' . $id ) ) { die(); }
		$po = WLSM_M_Staff_Inventory::fetch_po( $school_id, $id );
		if ( ! $po || ! in_array( $po->status, array( 'draft', 'approved' ), true ) ) {
			wp_send_json_error( esc_html__( 'PO cannot be cancelled.', 'school-management' ) );
		}
		$wpdb->update( WLSM_INV_PURCHASE_ORDERS, array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Purchase order cancelled.', 'school-management' ) ) );
	}

	/* ---------- Goods Receipt ---------- */
	public static function fetch_goods_receipts() {
		$current_user = self::require_perm( array( 'view_inventory', 'receive_goods' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_GR );
		$base = 'SELECT gr.*, po.po_number, su.name AS supplier_name, st.name AS store_name FROM ' . WLSM_INV_GOODS_RECEIPTS . ' gr
			LEFT JOIN ' . WLSM_INV_PURCHASE_ORDERS . ' po ON po.ID = gr.po_id
			LEFT JOIN ' . WLSM_INV_SUPPLIERS . ' su ON su.ID = gr.supplier_id
			LEFT JOIN ' . WLSM_INV_STORES . ' st ON st.ID = gr.store_id
			WHERE gr.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_GOODS_RECEIPTS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'gr.gr_number', 'po.po_number', 'su.name' ), array( 'gr.gr_number', 'po.po_number', 'su.name', 'st.name', 'gr.receipt_date', 'gr.total' ), 'ORDER BY gr.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->gr_number ),
				esc_html( $row->po_number ),
				esc_html( $row->supplier_name ),
				esc_html( $row->store_name ),
				esc_html( $row->receipt_date ? WLSM_Config::get_date_text( $row->receipt_date ) : '' ),
				esc_html( WLSM_Config::get_money_text( $row->total, $school_id ) ),
				'<a class="text-info" href="' . esc_url( $page_url . '&action=view&id=' . $row->ID ) . '"><span class="dashicons dashicons-visibility"></span></a>',
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function receive_goods() {
		$current_user = self::require_perm( 'receive_goods' );
		$school_id    = $current_user['school']['id'];
		$session_id   = $current_user['session']['ID'];
		global $wpdb;

		if ( ! wp_verify_nonce( $_POST['add-inv-gr'], 'add-inv-gr' ) ) { die(); }

		$po_id = isset( $_POST['po_id'] ) ? absint( $_POST['po_id'] ) : 0;
		$po    = WLSM_M_Staff_Inventory::fetch_po( $school_id, $po_id );
		if ( ! $po || ! in_array( $po->status, array( 'approved', 'partial' ), true ) ) {
			wp_send_json_error( esc_html__( 'Invalid purchase order for receiving.', 'school-management' ) );
		}

		$qty_map = isset( $_POST['qty_received'] ) && is_array( $_POST['qty_received'] ) ? $_POST['qty_received'] : array();
		$po_items = WLSM_M_Staff_Inventory::get_po_items( $po_id );
		$receipt_lines = array();
		$total = 0;
		foreach ( $po_items as $pi ) {
			$recv = isset( $qty_map[ $pi->ID ] ) ? floatval( $qty_map[ $pi->ID ] ) : 0;
			if ( $recv <= 0 ) { continue; }
			$remaining = floatval( $pi->qty_ordered ) - floatval( $pi->qty_received );
			if ( $recv > $remaining + 0.0001 ) {
				wp_send_json_error( sprintf( esc_html__( 'Cannot receive more than remaining for %s.', 'school-management' ), $pi->item_name ) );
			}
			$receipt_lines[] = array(
				'po_item_id'   => $pi->ID,
				'item_id'      => $pi->item_id,
				'qty_received' => $recv,
				'unit_cost'    => floatval( $pi->unit_cost ),
			);
			$total += $recv * floatval( $pi->unit_cost );
		}
		if ( empty( $receipt_lines ) ) {
			wp_send_json_error( esc_html__( 'Enter quantities to receive.', 'school-management' ) );
		}

		$receipt_date = isset( $_POST['receipt_date'] ) ? sanitize_text_field( $_POST['receipt_date'] ) : '';
		if ( $receipt_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $receipt_date );
			$receipt_date = $dt ? $dt->format( 'Y-m-d' ) : current_time( 'Y-m-d' );
		} else {
			$receipt_date = current_time( 'Y-m-d' );
		}
		$notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';

		try {
			$wpdb->query( 'START TRANSACTION' );
			$gr_number = WLSM_M_Staff_Inventory::generate_number( $school_id, 'GR' );
			$wpdb->insert( WLSM_INV_GOODS_RECEIPTS, array(
				'gr_number'    => $gr_number,
				'po_id'        => $po_id,
				'supplier_id'  => $po->supplier_id,
				'store_id'     => $po->store_id,
				'receipt_date' => $receipt_date,
				'notes'        => $notes,
				'total'        => $total,
				'created_by'   => get_current_user_id(),
				'school_id'    => $school_id,
			) );
			$gr_id = $wpdb->insert_id;

			foreach ( $receipt_lines as $line ) {
				$wpdb->insert( WLSM_INV_GR_ITEMS, array(
					'gr_id'        => $gr_id,
					'item_id'      => $line['item_id'],
					'qty_received' => $line['qty_received'],
					'unit_cost'    => $line['unit_cost'],
				) );
				$wpdb->query( $wpdb->prepare(
					'UPDATE ' . WLSM_INV_PO_ITEMS . ' SET qty_received = qty_received + %f WHERE ID = %d',
					$line['qty_received'],
					$line['po_item_id']
				) );
				$result = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id'        => $school_id,
					'item_id'          => $line['item_id'],
					'store_id'         => $po->store_id,
					'qty_delta'        => $line['qty_received'],
					'movement_type'    => 'purchase',
					'unit_cost'        => $line['unit_cost'],
					'reference_type'   => 'goods_receipt',
					'reference_id'     => $gr_id,
					'skip_transaction' => true,
				) );
				if ( is_wp_error( $result ) ) {
					throw new Exception( $result->get_error_message() );
				}
			}

			// Update PO status.
			$remaining = $wpdb->get_var( $wpdb->prepare(
				'SELECT COUNT(*) FROM ' . WLSM_INV_PO_ITEMS . ' WHERE po_id = %d AND qty_received < qty_ordered',
				$po_id
			) );
			$new_status = $remaining ? 'partial' : 'closed';
			$wpdb->update( WLSM_INV_PURCHASE_ORDERS, array( 'status' => $new_status, 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $po_id ) );

			$expense_id = null;
			$settings   = WLSM_M_Staff_Inventory::get_settings( $school_id );
			if ( ! empty( $settings['auto_create_expense'] ) && $total > 0 ) {
				$supplier = WLSM_M_Staff_Inventory::fetch_supplier( $school_id, $po->supplier_id );
				$wpdb->insert( WLSM_EXPENSES, array(
					'label'          => sprintf( esc_html__( 'Inventory Purchase %s', 'school-management' ), $gr_number ),
					'amount'         => $total,
					'invoice_number' => $gr_number,
					'expense_date'   => $receipt_date,
					'note'           => sprintf( esc_html__( 'Auto-created from goods receipt %s / PO %s', 'school-management' ), $gr_number, $po->po_number ),
					'supplier_name'  => $supplier ? $supplier->name : '',
					'school_id'      => $school_id,
					'session_id'     => $session_id,
				) );
				$expense_id = $wpdb->insert_id;
				$wpdb->update( WLSM_INV_GOODS_RECEIPTS, array( 'expense_id' => $expense_id ), array( 'ID' => $gr_id ) );
			}

			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => esc_html__( 'Goods received successfully.', 'school-management' ), 'reset' => true ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	/* ---------- Transfers ---------- */
	public static function fetch_transfers() {
		$current_user = self::require_perm( array( 'view_inventory', 'transfer_stock' ) );
		$school_id    = $current_user['school']['id'];
		$base = 'SELECT t.*, fs.name AS from_store, ts.name AS to_store FROM ' . WLSM_INV_TRANSFERS . ' t
			LEFT JOIN ' . WLSM_INV_STORES . ' fs ON fs.ID = t.from_store_id
			LEFT JOIN ' . WLSM_INV_STORES . ' ts ON ts.ID = t.to_store_id
			WHERE t.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_TRANSFERS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'fs.name', 'ts.name' ), array( 'fs.name', 'ts.name', 't.transfer_date', 't.status' ), 'ORDER BY t.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->from_store ),
				esc_html( $row->to_store ),
				esc_html( $row->transfer_date ? WLSM_Config::get_date_text( $row->transfer_date ) : '' ),
				esc_html( $row->status ),
				esc_html( $row->notes ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_transfer() {
		$current_user = self::require_perm( 'transfer_stock' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		if ( ! wp_verify_nonce( $_POST['add-inv-transfer'], 'add-inv-transfer' ) ) { die(); }

		$from = isset( $_POST['from_store_id'] ) ? absint( $_POST['from_store_id'] ) : 0;
		$to   = isset( $_POST['to_store_id'] ) ? absint( $_POST['to_store_id'] ) : 0;
		if ( ! $from || ! $to || $from === $to ) {
			wp_send_json_error( esc_html__( 'Select different from/to stores.', 'school-management' ) );
		}
		$item_ids = isset( $_POST['item_id'] ) && is_array( $_POST['item_id'] ) ? array_map( 'absint', $_POST['item_id'] ) : array();
		$qtys     = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? $_POST['qty'] : array();
		$lines    = array();
		foreach ( $item_ids as $i => $item_id ) {
			$qty = isset( $qtys[ $i ] ) ? floatval( $qtys[ $i ] ) : 0;
			if ( $item_id && $qty > 0 ) {
				$lines[] = array( 'item_id' => $item_id, 'qty' => $qty );
			}
		}
		if ( empty( $lines ) ) {
			wp_send_json_error( esc_html__( 'Add transfer lines.', 'school-management' ) );
		}
		$transfer_date = isset( $_POST['transfer_date'] ) ? sanitize_text_field( $_POST['transfer_date'] ) : '';
		if ( $transfer_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $transfer_date );
			$transfer_date = $dt ? $dt->format( 'Y-m-d' ) : current_time( 'Y-m-d' );
		} else {
			$transfer_date = current_time( 'Y-m-d' );
		}
		$notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';

		try {
			$wpdb->query( 'START TRANSACTION' );
			$wpdb->insert( WLSM_INV_TRANSFERS, array(
				'from_store_id'  => $from,
				'to_store_id'    => $to,
				'status'         => 'completed',
				'transfer_date'  => $transfer_date,
				'notes'          => $notes,
				'created_by'     => get_current_user_id(),
				'school_id'      => $school_id,
			) );
			$transfer_id = $wpdb->insert_id;
			foreach ( $lines as $line ) {
				$wpdb->insert( WLSM_INV_TRANSFER_ITEMS, array(
					'transfer_id' => $transfer_id,
					'item_id'     => $line['item_id'],
					'qty'         => $line['qty'],
				) );
				$out = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $line['item_id'], 'store_id' => $from,
					'qty_delta' => -1 * $line['qty'], 'movement_type' => 'transfer_out',
					'reference_type' => 'transfer', 'reference_id' => $transfer_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $out ) ) { throw new Exception( $out->get_error_message() ); }
				$in = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $line['item_id'], 'store_id' => $to,
					'qty_delta' => $line['qty'], 'movement_type' => 'transfer_in',
					'reference_type' => 'transfer', 'reference_id' => $transfer_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $in ) ) { throw new Exception( $in->get_error_message() ); }
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => esc_html__( 'Stock transferred successfully.', 'school-management' ), 'reset' => true ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	/* ---------- Adjustments ---------- */
	public static function fetch_adjustments() {
		$current_user = self::require_perm( array( 'view_inventory', 'adjust_stock' ) );
		$school_id    = $current_user['school']['id'];
		$base = 'SELECT a.*, s.name AS store_name FROM ' . WLSM_INV_ADJUSTMENTS . ' a
			LEFT JOIN ' . WLSM_INV_STORES . ' s ON s.ID = a.store_id
			WHERE a.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ADJUSTMENTS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'a.reason', 's.name' ), array( 's.name', 'a.reason', 'a.adjustment_date' ), 'ORDER BY a.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->store_name ),
				esc_html( $row->reason ),
				esc_html( $row->adjustment_date ? WLSM_Config::get_date_text( $row->adjustment_date ) : '' ),
				esc_html( $row->notes ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_adjustment() {
		$current_user = self::require_perm( 'adjust_stock' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		if ( ! wp_verify_nonce( $_POST['add-inv-adjustment'], 'add-inv-adjustment' ) ) { die(); }
		$store_id = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		$reason   = isset( $_POST['reason'] ) ? sanitize_text_field( $_POST['reason'] ) : '';
		if ( ! $store_id || empty( $reason ) ) {
			wp_send_json_error( esc_html__( 'Store and reason are required.', 'school-management' ) );
		}
		$item_ids = isset( $_POST['item_id'] ) && is_array( $_POST['item_id'] ) ? array_map( 'absint', $_POST['item_id'] ) : array();
		$deltas   = isset( $_POST['qty_delta'] ) && is_array( $_POST['qty_delta'] ) ? $_POST['qty_delta'] : array();
		$lines = array();
		foreach ( $item_ids as $i => $item_id ) {
			$delta = isset( $deltas[ $i ] ) ? floatval( $deltas[ $i ] ) : 0;
			if ( $item_id && 0.0 !== $delta ) {
				$lines[] = array( 'item_id' => $item_id, 'qty_delta' => $delta );
			}
		}
		if ( empty( $lines ) ) {
			wp_send_json_error( esc_html__( 'Add adjustment lines with non-zero quantities.', 'school-management' ) );
		}
		$adj_date = isset( $_POST['adjustment_date'] ) ? sanitize_text_field( $_POST['adjustment_date'] ) : '';
		if ( $adj_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $adj_date );
			$adj_date = $dt ? $dt->format( 'Y-m-d' ) : current_time( 'Y-m-d' );
		} else {
			$adj_date = current_time( 'Y-m-d' );
		}
		$notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';

		try {
			$wpdb->query( 'START TRANSACTION' );
			$wpdb->insert( WLSM_INV_ADJUSTMENTS, array(
				'store_id'         => $store_id,
				'reason'           => $reason,
				'adjustment_date'  => $adj_date,
				'notes'            => $notes,
				'created_by'       => get_current_user_id(),
				'school_id'        => $school_id,
			) );
			$adj_id = $wpdb->insert_id;
			foreach ( $lines as $line ) {
				$wpdb->insert( WLSM_INV_ADJUSTMENT_ITEMS, array(
					'adjustment_id' => $adj_id,
					'item_id'       => $line['item_id'],
					'qty_delta'     => $line['qty_delta'],
				) );
				$res = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $line['item_id'], 'store_id' => $store_id,
					'qty_delta' => $line['qty_delta'], 'movement_type' => 'adjustment',
					'reference_type' => 'adjustment', 'reference_id' => $adj_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $res ) ) { throw new Exception( $res->get_error_message() ); }
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => esc_html__( 'Stock adjusted successfully.', 'school-management' ), 'reset' => true ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	/* ---------- Issues / Returns ---------- */
	public static function fetch_issues() {
		$current_user = self::require_perm( array( 'view_inventory', 'issue_stock' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ISSUES );
		$base = 'SELECT iss.*, s.name AS store_name, sr.name AS student_name, a.name AS staff_name FROM ' . WLSM_INV_ISSUES . ' iss
			LEFT JOIN ' . WLSM_INV_STORES . ' s ON s.ID = iss.store_id
			LEFT JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = iss.student_record_id
			LEFT JOIN ' . WLSM_ADMINS . ' a ON a.ID = iss.staff_id
			WHERE iss.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ISSUES . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'iss.issue_to_type', 'sr.name', 'a.name', 's.name' ), array( 'iss.issue_to_type', 's.name', 'iss.issue_date', 'iss.status' ), 'ORDER BY iss.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$who = 'staff' === $row->issue_to_type ? $row->staff_name : $row->student_name;
			$actions = '';
			if ( 'open' === $row->status && WLSM_M_Role::can( 'return_stock' ) ) {
				$actions = '<a class="btn btn-sm btn-primary" href="' . esc_url( $page_url . '&action=return&id=' . $row->ID ) . '">' . esc_html__( 'Return', 'school-management' ) . '</a>';
			}
			$data[] = array(
				esc_html( ucfirst( $row->issue_to_type ) ),
				esc_html( $who ),
				esc_html( $row->store_name ),
				esc_html( $row->issue_date ? WLSM_Config::get_date_text( $row->issue_date ) : '' ),
				esc_html( $row->status ),
				$actions,
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_issue() {
		$current_user = self::require_perm( 'issue_stock' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		if ( ! wp_verify_nonce( $_POST['add-inv-issue'], 'add-inv-issue' ) ) { die(); }

		$issue_to_type = isset( $_POST['issue_to_type'] ) ? sanitize_text_field( $_POST['issue_to_type'] ) : 'staff';
		$store_id      = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		$staff_id      = isset( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : null;
		$student_id    = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : null;
		if ( ! $store_id ) {
			wp_send_json_error( esc_html__( 'Select a store.', 'school-management' ) );
		}
		if ( 'staff' === $issue_to_type && ! $staff_id ) {
			wp_send_json_error( esc_html__( 'Select a staff member.', 'school-management' ) );
		}
		if ( 'student' === $issue_to_type && ! $student_id ) {
			wp_send_json_error( esc_html__( 'Select a student.', 'school-management' ) );
		}
		$item_ids = isset( $_POST['item_id'] ) && is_array( $_POST['item_id'] ) ? array_map( 'absint', $_POST['item_id'] ) : array();
		$qtys     = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? $_POST['qty'] : array();
		$lines = array();
		foreach ( $item_ids as $i => $item_id ) {
			$qty = isset( $qtys[ $i ] ) ? floatval( $qtys[ $i ] ) : 0;
			if ( $item_id && $qty > 0 ) {
				$lines[] = array( 'item_id' => $item_id, 'qty_issued' => $qty, 'qty_returned' => 0 );
			}
		}
		if ( empty( $lines ) ) {
			wp_send_json_error( esc_html__( 'Add issue lines.', 'school-management' ) );
		}
		$issue_date = current_time( 'Y-m-d' );
		if ( ! empty( $_POST['issue_date'] ) ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['issue_date'] ) );
			if ( $dt ) { $issue_date = $dt->format( 'Y-m-d' ); }
		}
		$due = null;
		if ( ! empty( $_POST['return_due_date'] ) ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['return_due_date'] ) );
			if ( $dt ) { $due = $dt->format( 'Y-m-d' ); }
		}

		try {
			$wpdb->query( 'START TRANSACTION' );
			$wpdb->insert( WLSM_INV_ISSUES, array(
				'issue_to_type'      => $issue_to_type,
				'staff_id'           => 'staff' === $issue_to_type ? $staff_id : null,
				'student_record_id'  => 'student' === $issue_to_type ? $student_id : null,
				'store_id'           => $store_id,
				'issue_date'         => $issue_date,
				'return_due_date'    => $due,
				'status'             => 'open',
				'notes'              => isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '',
				'created_by'         => get_current_user_id(),
				'school_id'          => $school_id,
			) );
			$issue_id = $wpdb->insert_id;
			foreach ( $lines as $line ) {
				$wpdb->insert( WLSM_INV_ISSUE_ITEMS, array_merge( $line, array( 'issue_id' => $issue_id ) ) );
				$res = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $line['item_id'], 'store_id' => $store_id,
					'qty_delta' => -1 * $line['qty_issued'], 'movement_type' => 'issue',
					'reference_type' => 'issue', 'reference_id' => $issue_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $res ) ) { throw new Exception( $res->get_error_message() ); }
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => esc_html__( 'Stock issued successfully.', 'school-management' ), 'reset' => true ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	public static function return_issue() {
		$current_user = self::require_perm( 'return_stock' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$issue_id = isset( $_POST['issue_id'] ) ? absint( $_POST['issue_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'return-inv-issue-' . $issue_id ], 'return-inv-issue-' . $issue_id ) ) { die(); }
		$issue = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_INV_ISSUES . ' WHERE school_id = %d AND ID = %d', $school_id, $issue_id ) );
		if ( ! $issue || 'open' !== $issue->status ) {
			wp_send_json_error( esc_html__( 'Issue not found or already closed.', 'school-management' ) );
		}
		$return_qtys = isset( $_POST['qty_returned'] ) && is_array( $_POST['qty_returned'] ) ? $_POST['qty_returned'] : array();
		$items = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WLSM_INV_ISSUE_ITEMS . ' WHERE issue_id = %d', $issue_id ) );

		try {
			$wpdb->query( 'START TRANSACTION' );
			$all_returned = true;
			foreach ( $items as $item ) {
				$additional = isset( $return_qtys[ $item->ID ] ) ? floatval( $return_qtys[ $item->ID ] ) : 0;
				if ( $additional <= 0 ) {
					if ( floatval( $item->qty_returned ) < floatval( $item->qty_issued ) ) {
						$all_returned = false;
					}
					continue;
				}
				$remaining = floatval( $item->qty_issued ) - floatval( $item->qty_returned );
				if ( $additional > $remaining + 0.0001 ) {
					throw new Exception( esc_html__( 'Cannot return more than issued quantity.', 'school-management' ) );
				}
				$wpdb->query( $wpdb->prepare(
					'UPDATE ' . WLSM_INV_ISSUE_ITEMS . ' SET qty_returned = qty_returned + %f WHERE ID = %d',
					$additional,
					$item->ID
				) );
				$res = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $item->item_id, 'store_id' => $issue->store_id,
					'qty_delta' => $additional, 'movement_type' => 'return',
					'reference_type' => 'issue', 'reference_id' => $issue_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $res ) ) { throw new Exception( $res->get_error_message() ); }
				if ( ( floatval( $item->qty_returned ) + $additional ) < floatval( $item->qty_issued ) ) {
					$all_returned = false;
				}
			}
			if ( $all_returned ) {
				$wpdb->update( WLSM_INV_ISSUES, array( 'status' => 'closed', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $issue_id ) );
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array( 'message' => esc_html__( 'Return recorded successfully.', 'school-management' ) ) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	/* ---------- Store Sales ---------- */
	public static function fetch_store_sales() {
		$current_user = self::require_perm( array( 'view_inventory', 'create_store_sale' ) );
		$school_id    = $current_user['school']['id'];
		$base = 'SELECT ss.*, sr.name AS student_name, st.name AS store_name FROM ' . WLSM_INV_STORE_SALES . ' ss
			LEFT JOIN ' . WLSM_STUDENT_RECORDS . ' sr ON sr.ID = ss.student_record_id
			LEFT JOIN ' . WLSM_INV_STORES . ' st ON st.ID = ss.store_id
			WHERE ss.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_STORE_SALES . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'sr.name', 'st.name' ), array( 'sr.name', 'st.name', 'ss.sale_date', 'ss.total', 'ss.invoice_id' ), 'ORDER BY ss.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->student_name ),
				esc_html( $row->store_name ),
				esc_html( $row->sale_date ? WLSM_Config::get_date_text( $row->sale_date ) : '' ),
				esc_html( WLSM_Config::get_money_text( $row->total, $school_id ) ),
				$row->invoice_id ? esc_html( $row->invoice_id ) : '-',
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_store_sale() {
		$current_user = self::require_perm( 'create_store_sale' );
		$school_id    = $current_user['school']['id'];
		$session_id   = $current_user['session']['ID'];
		global $wpdb;
		if ( ! wp_verify_nonce( $_POST['add-inv-sale'], 'add-inv-sale' ) ) { die(); }

		$student_id = isset( $_POST['student_record_id'] ) ? absint( $_POST['student_record_id'] ) : 0;
		$store_id   = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;
		if ( ! $student_id || ! $store_id ) {
			wp_send_json_error( esc_html__( 'Select student and store.', 'school-management' ) );
		}
		$item_ids = isset( $_POST['item_id'] ) && is_array( $_POST['item_id'] ) ? array_map( 'absint', $_POST['item_id'] ) : array();
		$qtys     = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? $_POST['qty'] : array();
		$prices   = isset( $_POST['unit_price'] ) && is_array( $_POST['unit_price'] ) ? $_POST['unit_price'] : array();
		$lines = array();
		$total = 0;
		$fee_list = array();
		foreach ( $item_ids as $i => $item_id ) {
			$qty   = isset( $qtys[ $i ] ) ? floatval( $qtys[ $i ] ) : 0;
			$price = isset( $prices[ $i ] ) ? floatval( $prices[ $i ] ) : 0;
			if ( ! $item_id || $qty <= 0 ) { continue; }
			$item = WLSM_M_Staff_Inventory::fetch_item( $school_id, $item_id );
			if ( ! $item ) { continue; }
			if ( $price <= 0 ) { $price = floatval( $item->sell_price ); }
			$line_total = $qty * $price;
			$lines[] = array( 'item_id' => $item_id, 'qty' => $qty, 'unit_price' => $price, 'line_total' => $line_total, 'name' => $item->name );
			$total += $line_total;
			$fee_list[] = array( 'label' => $item->name . ' x ' . $qty, 'amount' => $line_total );
		}
		if ( empty( $lines ) || $total <= 0 ) {
			wp_send_json_error( esc_html__( 'Add sale lines.', 'school-management' ) );
		}
		$sale_date = current_time( 'Y-m-d' );
		if ( ! empty( $_POST['sale_date'] ) ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), sanitize_text_field( $_POST['sale_date'] ) );
			if ( $dt ) { $sale_date = $dt->format( 'Y-m-d' ); }
		}

		try {
			$wpdb->query( 'START TRANSACTION' );
			$invoice_number = WLSM_M_Invoice::get_invoice_number( $school_id );
			$invoice_data = array(
				'label'               => esc_html__( 'Store Sale', 'school-management' ),
				'invoice_number'      => $invoice_number,
				'date_issued'         => $sale_date,
				'due_date'            => $sale_date,
				'amount'              => $total,
				'invoice_amount_total'=> $total,
				'discount'            => 0,
				'status'              => WLSM_M_Invoice::get_unpaid_key(),
				'student_record_id'   => $student_id,
				'fee_list'            => serialize( $fee_list ),
				'partial_payment'     => 1,
				'added_by'            => get_current_user_id(),
				'created_at'          => current_time( 'mysql' ),
			);
			$wpdb->insert( WLSM_INVOICES, $invoice_data );
			$invoice_id = $wpdb->insert_id;

			$wpdb->insert( WLSM_INV_STORE_SALES, array(
				'student_record_id' => $student_id,
				'store_id'          => $store_id,
				'invoice_id'        => $invoice_id,
				'sale_date'         => $sale_date,
				'total'             => $total,
				'notes'             => isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '',
				'created_by'        => get_current_user_id(),
				'school_id'         => $school_id,
				'session_id'        => $session_id,
			) );
			$sale_id = $wpdb->insert_id;
			foreach ( $lines as $line ) {
				$wpdb->insert( WLSM_INV_STORE_SALE_ITEMS, array(
					'sale_id'    => $sale_id,
					'item_id'    => $line['item_id'],
					'qty'        => $line['qty'],
					'unit_price' => $line['unit_price'],
					'line_total' => $line['line_total'],
				) );
				$res = WLSM_M_Staff_Inventory::post_movement( array(
					'school_id' => $school_id, 'item_id' => $line['item_id'], 'store_id' => $store_id,
					'qty_delta' => -1 * $line['qty'], 'movement_type' => 'sale',
					'unit_cost' => $line['unit_price'],
					'reference_type' => 'store_sale', 'reference_id' => $sale_id, 'skip_transaction' => true,
				) );
				if ( is_wp_error( $res ) ) { throw new Exception( $res->get_error_message() ); }
			}
			$wpdb->query( 'COMMIT' );
			wp_send_json_success( array(
				'message' => esc_html__( 'Store sale created and invoice generated.', 'school-management' ),
				'reset'   => true,
				'invoice_id' => $invoice_id,
			) );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_send_json_error( $e->getMessage() );
		}
	}

	/* ---------- Asset Assignments ---------- */
	public static function fetch_asset_assignments() {
		$current_user = self::require_perm( array( 'view_inventory', 'assign_assets' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_ASSIGNMENTS );
		$base = 'SELECT aa.*, a.asset_tag, a.name AS asset_name, ad.name AS staff_name FROM ' . WLSM_INV_ASSET_ASSIGNMENTS . ' aa
			LEFT JOIN ' . WLSM_INV_ASSETS . ' a ON a.ID = aa.asset_id
			LEFT JOIN ' . WLSM_ADMINS . ' ad ON ad.ID = aa.staff_id
			WHERE aa.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ASSET_ASSIGNMENTS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'a.asset_tag', 'a.name', 'ad.name', 'aa.location_label' ), array( 'a.asset_tag', 'a.name', 'aa.assignee_type', 'aa.assigned_at', 'aa.returned_at' ), 'ORDER BY aa.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$who = 'staff' === $row->assignee_type ? $row->staff_name : $row->location_label;
			$actions = '';
			if ( empty( $row->returned_at ) && WLSM_M_Role::can( 'assign_assets' ) ) {
				$actions = '<a class="btn btn-sm btn-secondary wlsm-return-asset" href="#" data-assignment="' . esc_attr( $row->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'return-asset-' . $row->ID ) ) . '">' . esc_html__( 'Return', 'school-management' ) . '</a>';
			}
			$data[] = array(
				esc_html( $row->asset_tag . ' - ' . $row->asset_name ),
				esc_html( ucfirst( $row->assignee_type ) ),
				esc_html( $who ),
				esc_html( $row->assigned_at ),
				esc_html( $row->returned_at ? $row->returned_at : '-' ),
				$actions,
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_asset_assignment() {
		$current_user = self::require_perm( 'assign_assets' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		if ( ! wp_verify_nonce( $_POST['add-inv-assignment'], 'add-inv-assignment' ) ) { die(); }
		$asset_id = isset( $_POST['asset_id'] ) ? absint( $_POST['asset_id'] ) : 0;
		$asset    = WLSM_M_Staff_Inventory::fetch_asset( $school_id, $asset_id );
		if ( ! $asset || 'available' !== $asset->status ) {
			wp_send_json_error( esc_html__( 'Asset is not available for assignment.', 'school-management' ) );
		}
		$type = isset( $_POST['assignee_type'] ) ? sanitize_text_field( $_POST['assignee_type'] ) : 'staff';
		$staff_id = isset( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : null;
		$location = isset( $_POST['location_label'] ) ? sanitize_text_field( $_POST['location_label'] ) : '';
		if ( 'staff' === $type && ! $staff_id ) {
			wp_send_json_error( esc_html__( 'Select staff.', 'school-management' ) );
		}
		if ( 'location' === $type && empty( $location ) ) {
			wp_send_json_error( esc_html__( 'Enter location.', 'school-management' ) );
		}
		$wpdb->query( 'START TRANSACTION' );
		$wpdb->insert( WLSM_INV_ASSET_ASSIGNMENTS, array(
			'asset_id'       => $asset_id,
			'assignee_type'  => $type,
			'staff_id'       => 'staff' === $type ? $staff_id : null,
			'location_label' => 'location' === $type ? $location : '',
			'assigned_at'    => current_time( 'mysql' ),
			'notes'          => isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '',
			'school_id'      => $school_id,
		) );
		$wpdb->update( WLSM_INV_ASSETS, array( 'status' => 'assigned', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $asset_id ) );
		$wpdb->query( 'COMMIT' );
		wp_send_json_success( array( 'message' => esc_html__( 'Asset assigned successfully.', 'school-management' ), 'reset' => true ) );
	}

	public static function return_asset_assignment() {
		$current_user = self::require_perm( 'assign_assets' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['assignment_id'] ) ? absint( $_POST['assignment_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'return-asset-' . $id ], 'return-asset-' . $id ) ) { die(); }
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WLSM_INV_ASSET_ASSIGNMENTS . ' WHERE school_id = %d AND ID = %d', $school_id, $id ) );
		if ( ! $row || $row->returned_at ) {
			wp_send_json_error( esc_html__( 'Assignment not found or already returned.', 'school-management' ) );
		}
		$wpdb->query( 'START TRANSACTION' );
		$wpdb->update( WLSM_INV_ASSET_ASSIGNMENTS, array( 'returned_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $id ) );
		$wpdb->update( WLSM_INV_ASSETS, array( 'status' => 'available', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $row->asset_id ) );
		$wpdb->query( 'COMMIT' );
		wp_send_json_success( array( 'message' => esc_html__( 'Asset returned successfully.', 'school-management' ) ) );
	}

	public static function dispose_asset() {
		$current_user = self::require_perm( 'manage_assets' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['asset_id'] ) ? absint( $_POST['asset_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'dispose-asset-' . $id ], 'dispose-asset-' . $id ) ) { die(); }
		$asset = WLSM_M_Staff_Inventory::fetch_asset( $school_id, $id );
		if ( ! $asset || 'disposed' === $asset->status ) {
			wp_send_json_error( esc_html__( 'Asset cannot be disposed.', 'school-management' ) );
		}
		$wpdb->update( WLSM_INV_ASSETS, array( 'status' => 'disposed', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Asset marked as disposed.', 'school-management' ) ) );
	}

	/* ---------- Maintenance ---------- */
	public static function fetch_maintenance() {
		$current_user = self::require_perm( array( 'view_inventory', 'manage_asset_maintenance' ) );
		$school_id    = $current_user['school']['id'];
		$page_url     = WLSM_M_Staff_Inventory::get_page_url( WLSM_MENU_STAFF_INV_MAINTENANCE );
		$base = 'SELECT m.*, a.asset_tag, a.name AS asset_name FROM ' . WLSM_INV_ASSET_MAINTENANCE . ' m
			LEFT JOIN ' . WLSM_INV_ASSETS . ' a ON a.ID = m.asset_id
			WHERE m.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_ASSET_MAINTENANCE . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'a.asset_tag', 'a.name', 'm.vendor' ), array( 'a.asset_tag', 'm.service_date', 'm.vendor', 'm.cost', 'm.next_due_date' ), 'ORDER BY m.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->asset_tag . ' - ' . $row->asset_name ),
				esc_html( $row->service_date ? WLSM_Config::get_date_text( $row->service_date ) : '' ),
				esc_html( $row->vendor ),
				esc_html( WLSM_Config::get_money_text( $row->cost, $school_id ) ),
				esc_html( $row->next_due_date ? WLSM_Config::get_date_text( $row->next_due_date ) : '-' ),
				self::action_links( $page_url, $row->ID, 'manage_asset_maintenance', 'manage_asset_maintenance', 'wlsm-delete-inv-maintenance', 'maintenance', 'delete-inv-maintenance-', __( 'Delete this maintenance record?', 'school-management' ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function save_maintenance() {
		$current_user = self::require_perm( 'manage_asset_maintenance' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['maintenance_id'] ) ? absint( $_POST['maintenance_id'] ) : 0;
		if ( $id ) {
			if ( ! wp_verify_nonce( $_POST[ 'edit-inv-maintenance-' . $id ], 'edit-inv-maintenance-' . $id ) ) { die(); }
		} else {
			if ( ! wp_verify_nonce( $_POST['add-inv-maintenance'], 'add-inv-maintenance' ) ) { die(); }
		}
		$asset_id = isset( $_POST['asset_id'] ) ? absint( $_POST['asset_id'] ) : 0;
		if ( ! $asset_id ) {
			wp_send_json_error( array( 'asset_id' => esc_html__( 'Select an asset.', 'school-management' ) ) );
		}
		$service_date = isset( $_POST['service_date'] ) ? sanitize_text_field( $_POST['service_date'] ) : '';
		$next_due     = isset( $_POST['next_due_date'] ) ? sanitize_text_field( $_POST['next_due_date'] ) : '';
		if ( $service_date ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $service_date );
			$service_date = $dt ? $dt->format( 'Y-m-d' ) : current_time( 'Y-m-d' );
		} else { $service_date = current_time( 'Y-m-d' ); }
		if ( $next_due ) {
			$dt = DateTime::createFromFormat( WLSM_Config::date_format(), $next_due );
			$next_due = $dt ? $dt->format( 'Y-m-d' ) : null;
		} else { $next_due = null; }

		$data = array(
			'asset_id'      => $asset_id,
			'service_date'  => $service_date,
			'vendor'        => isset( $_POST['vendor'] ) ? sanitize_text_field( $_POST['vendor'] ) : '',
			'cost'          => isset( $_POST['cost'] ) ? floatval( $_POST['cost'] ) : 0,
			'description'   => isset( $_POST['description'] ) ? sanitize_textarea_field( $_POST['description'] ) : '',
			'next_due_date' => $next_due,
			'school_id'     => $school_id,
		);
		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update( WLSM_INV_ASSET_MAINTENANCE, $data, array( 'ID' => $id, 'school_id' => $school_id ) );
			wp_send_json_success( array( 'message' => esc_html__( 'Maintenance record updated.', 'school-management' ), 'reset' => false ) );
		}
		$wpdb->insert( WLSM_INV_ASSET_MAINTENANCE, $data );
		$wpdb->update( WLSM_INV_ASSETS, array( 'status' => 'maintenance', 'updated_at' => current_time( 'mysql' ) ), array( 'ID' => $asset_id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Maintenance record added.', 'school-management' ), 'reset' => true ) );
	}

	public static function delete_maintenance() {
		$current_user = self::require_perm( 'manage_asset_maintenance' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$id = isset( $_POST['maintenance_id'] ) ? absint( $_POST['maintenance_id'] ) : 0;
		if ( ! wp_verify_nonce( $_POST[ 'delete-inv-maintenance-' . $id ], 'delete-inv-maintenance-' . $id ) ) { die(); }
		$wpdb->delete( WLSM_INV_ASSET_MAINTENANCE, array( 'ID' => $id, 'school_id' => $school_id ) );
		wp_send_json_success( array( 'message' => esc_html__( 'Maintenance record deleted.', 'school-management' ) ) );
	}

	/* ---------- Settings ---------- */
	public static function save_inventory_settings() {
		$current_user = self::require_perm( 'manage_settings' );
		$school_id    = $current_user['school']['id'];
		if ( ! wp_verify_nonce( $_POST['save-school-inventory-settings'], 'save-school-inventory-settings' ) ) { die(); }
		$menus_posted = isset( $_POST['menus'] ) && is_array( $_POST['menus'] ) ? $_POST['menus'] : array();
		$menus        = array();
		foreach ( array_keys( WLSM_M_Staff_Inventory::default_menu_modules() ) as $key ) {
			$menus[ $key ] = ! empty( $menus_posted[ $key ] ) ? 1 : 0;
		}
		$data = array(
			'default_store_id'     => isset( $_POST['default_store_id'] ) ? absint( $_POST['default_store_id'] ) : 0,
			'po_approval_required' => ! empty( $_POST['po_approval_required'] ) ? 1 : 0,
			'allow_negative_stock' => ! empty( $_POST['allow_negative_stock'] ) ? 1 : 0,
			'auto_create_expense'  => ! empty( $_POST['auto_create_expense'] ) ? 1 : 0,
			'low_stock_notify'     => ! empty( $_POST['low_stock_notify'] ) ? 1 : 0,
			'menus'                => $menus,
		);
		WLSM_M_Staff_Inventory::save_settings( $school_id, $data );
		wp_send_json_success( array( 'message' => esc_html__( 'Inventory settings saved.', 'school-management' ) ) );
	}

	public static function seed_inventory_data() {
		$current_user = self::require_perm( array( 'manage_settings', 'add_inventory' ) );
		$school_id    = $current_user['school']['id'];
		if ( ! wp_verify_nonce( $_POST['seed-inventory-data'], 'seed-inventory-data' ) ) { die(); }
		$force  = ! empty( $_POST['force_reseed'] );
		$result = WLSM_M_Staff_Inventory::seed_sample_data( $school_id, $force );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}
		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: 1: categories, 2: suppliers, 3: stores, 4: items, 5: assets, 6: POs */
				esc_html__( 'Inventory seeded: %1$d categories, %2$d suppliers, %3$d stores, %4$d items, %5$d assets, %6$d purchase orders.', 'school-management' ),
				$result['categories'],
				$result['suppliers'],
				$result['stores'],
				$result['items'],
				$result['assets'],
				$result['pos']
			),
			'reload' => true,
		) );
	}

	/* ---------- Reports (JSON for tables) ---------- */
	public static function fetch_report_stock() {
		$current_user = self::require_perm( 'view_inventory_reports' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT i.sku, i.name, i.unit, i.reorder_level, i.unit_cost, s.name AS store_name, b.quantity_on_hand
			FROM ' . WLSM_INV_STOCK_BALANCES . ' b
			INNER JOIN ' . WLSM_INV_ITEMS . ' i ON i.ID = b.item_id
			INNER JOIN ' . WLSM_INV_STORES . ' s ON s.ID = b.store_id
			WHERE b.school_id = %d ORDER BY i.name, s.name',
			$school_id
		) );
		$data = array();
		foreach ( $rows as $row ) {
			$val = floatval( $row->quantity_on_hand ) * floatval( $row->unit_cost );
			$data[] = array(
				esc_html( $row->sku ),
				esc_html( $row->name ),
				esc_html( $row->store_name ),
				esc_html( $row->quantity_on_hand . ' ' . $row->unit ),
				esc_html( $row->reorder_level ),
				esc_html( WLSM_Config::get_money_text( $val, $school_id ) ),
			);
		}
		wp_send_json( array( 'draw' => intval( isset( $_POST['draw'] ) ? $_POST['draw'] : 1 ), 'recordsTotal' => count( $data ), 'recordsFiltered' => count( $data ), 'data' => $data ) );
	}

	public static function fetch_report_movements() {
		$current_user = self::require_perm( 'view_inventory_reports' );
		$school_id    = $current_user['school']['id'];
		$base = 'SELECT m.*, i.name AS item_name, i.sku, s.name AS store_name FROM ' . WLSM_INV_MOVEMENTS . ' m
			LEFT JOIN ' . WLSM_INV_ITEMS . ' i ON i.ID = m.item_id
			LEFT JOIN ' . WLSM_INV_STORES . ' s ON s.ID = m.store_id
			WHERE m.school_id = ' . absint( $school_id );
		$count = 'SELECT COUNT(ID) FROM ' . WLSM_INV_MOVEMENTS . ' WHERE school_id = ' . absint( $school_id );
		list( $rows, $total, $filtered ) = self::datatable_query( $base, $count, array( 'm.movement_type', 'i.name', 'i.sku', 's.name' ), array( 'm.created_at', 'm.movement_type', 'i.name', 's.name', 'm.qty_delta' ), 'ORDER BY m.ID DESC' );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->created_at ),
				esc_html( $row->movement_type ),
				esc_html( $row->sku . ' - ' . $row->item_name ),
				esc_html( $row->store_name ),
				esc_html( $row->qty_delta ),
				esc_html( $row->reference_type . ' #' . $row->reference_id ),
			);
		}
		wp_send_json( array( 'draw' => intval( $_POST['draw'] ), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data ) );
	}

	public static function fetch_report_low_stock() {
		$current_user = self::require_perm( 'view_inventory_reports' );
		$school_id    = $current_user['school']['id'];
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT i.sku, i.name, i.reorder_level, i.unit,
				COALESCE(SUM(b.quantity_on_hand), 0) AS qty
			FROM ' . WLSM_INV_ITEMS . ' i
			LEFT JOIN ' . WLSM_INV_STOCK_BALANCES . ' b ON b.item_id = i.ID
			WHERE i.school_id = %d AND i.is_active = 1
			GROUP BY i.ID
			HAVING qty <= i.reorder_level
			ORDER BY i.name',
			$school_id
		) );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				esc_html( $row->sku ),
				esc_html( $row->name ),
				esc_html( $row->qty . ' ' . $row->unit ),
				esc_html( $row->reorder_level ),
			);
		}
		wp_send_json( array( 'draw' => intval( isset( $_POST['draw'] ) ? $_POST['draw'] : 1 ), 'recordsTotal' => count( $data ), 'recordsFiltered' => count( $data ), 'data' => $data ) );
	}
}
