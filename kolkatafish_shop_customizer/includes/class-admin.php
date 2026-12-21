<?php
/**
 * Admin class.
 *
 * Manages admin menu, tabs, list table, forms, and settings.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin
 */
class Admin {

	/**
	 * Database instance.
	 *
	 * @var Database
	 */
	private $database;

	/**
	 * Helper instance.
	 *
	 * @var Helper
	 */
	private $helper;

	/**
	 * Constructor.
	 *
	 * @param Database $database Database instance.
	 * @param Helper   $helper   Helper instance.
	 */
	public function __construct( Database $database, Helper $helper ) {
		$this->database = $database;
		$this->helper   = $helper;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_filter( 'plugin_action_links_' . KOLKATAFISH_SC_BASENAME, array( $this, 'add_action_links' ) );
		add_action( 'admin_post_kolkatafish_sc_save_rule', array( $this, 'handle_save_rule' ) );
		add_action( 'admin_post_kolkatafish_sc_delete_rule', array( $this, 'handle_delete_rule' ) );
		add_action( 'admin_post_kolkatafish_sc_toggle_status', array( $this, 'handle_toggle_status' ) );
		add_action( 'admin_post_kolkatafish_sc_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_kolkatafish_sc_export_orders', array( $this, 'handle_export_orders' ) );
		add_action( 'admin_post_kolkatafish_sc_save_delivery_slots_settings', array( $this, 'handle_save_delivery_slots_settings' ) );
		add_action( 'admin_post_kolkatafish_sc_save_push_settings', array( $this, 'handle_save_push_settings' ) );
		add_action( 'admin_post_kolkatafish_sc_send_push', array( $this, 'handle_send_push' ) );
		add_action( 'admin_post_kolkatafish_sc_clear_push_log', array( $this, 'handle_clear_push_log' ) );

		// Customer Note column in WooCommerce Orders list table (supports both legacy CPT and HPOS).
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_customer_note_order_column' ), 25 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_legacy_customer_note_column' ), 25, 2 );
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_customer_note_order_column' ), 25 );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos_customer_note_column' ), 25, 2 );
	}

	/**
	 * Add admin menu page under WooCommerce.
	 *
	 * @return void
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'KolkataFish Shop Customizer', 'kolkatafish-shop-customizer' ),
			__( 'KolkataFish Shop', 'kolkatafish-shop-customizer' ),
			'manage_woocommerce',
			'kolkatafish-shop-customizer',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links Existing plugin links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$tab = Staff_Role::is_staff() ? 'order_history' : 'settings';
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=' . $tab ),
			Staff_Role::is_staff() ? __( 'Order History', 'kolkatafish-shop-customizer' ) : __( 'Settings', 'kolkatafish-shop-customizer' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render the admin page with tabs.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'view_woocommerce_reports' ) && ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions.', 'kolkatafish-shop-customizer' ) );
		}

		$is_staff    = Staff_Role::is_staff();
		$default_tab = $is_staff ? 'order_history' : 'pincode_rules';
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default_tab; // phpcs:ignore WordPress.Security.NonceVerification

		if ( $is_staff ) {
			$current_tab = 'order_history';
		}

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'KolkataFish Shop Customizer', 'kolkatafish-shop-customizer' ); ?></h1>
			<nav class="nav-tab-wrapper">
				<?php if ( ! $is_staff ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=pincode_rules' ) ); ?>" class="nav-tab <?php echo 'pincode_rules' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Pincode Rules', 'kolkatafish-shop-customizer' ); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=order_history' ) ); ?>" class="nav-tab <?php echo 'order_history' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Order History', 'kolkatafish-shop-customizer' ); ?>
				</a>
				<?php if ( ! $is_staff ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=settings' ) ); ?>" class="nav-tab <?php echo 'settings' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Settings', 'kolkatafish-shop-customizer' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=delivery_slots' ) ); ?>" class="nav-tab <?php echo 'delivery_slots' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Delivery Slots', 'kolkatafish-shop-customizer' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications' ) ); ?>" class="nav-tab <?php echo 'push_notifications' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Push Notifications', 'kolkatafish-shop-customizer' ); ?>
					</a>
				<?php endif; ?>
			</nav>

			<?php
			if ( 'order_history' === $current_tab || $is_staff ) {
				$this->render_order_history_page();
			} elseif ( 'settings' === $current_tab ) {
				$this->render_settings_page();
			} elseif ( 'delivery_slots' === $current_tab ) {
				$this->render_delivery_slots_page();
			} elseif ( 'push_notifications' === $current_tab ) {
				$this->render_push_notifications_page();
			} else {
				$this->render_pincode_rules_page();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render the pincode rules page with list table or form.
	 *
	 * @return void
	 */
	private function render_pincode_rules_page() {
		$form_action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$rule_id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

		if ( 'add' === $form_action || 'edit' === $form_action ) {
			$rule = $rule_id > 0 ? $this->database->get( $rule_id ) : null;
			include KOLKATAFISH_SC_PATH . 'admin/views/rule-form.php';
			return;
		}

		$this->process_bulk_action();

		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		include KOLKATAFISH_SC_PATH . 'admin/views/class-rules-list-table.php';

		$list_table = new \Rules_List_Table( $this->database );
		$list_table->prepare_items();
		include KOLKATAFISH_SC_PATH . 'admin/views/rules-list.php';
	}

	/**
	 * Process bulk actions from the list table.
	 *
	 * @return void
	 */
	private function process_bulk_action() {
		if ( empty( $_POST['_wpnonce'] ) || empty( $_POST['_wp_http_referer'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bulk-rules' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$baction  = isset( $_POST['action'] ) && '-1' !== $_POST['action'] ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		$baction2 = isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ? sanitize_key( wp_unslash( $_POST['action2'] ) ) : '';
		$baction  = $baction ? $baction : $baction2;

		if ( empty( $baction ) ) {
			return;
		}

		$rule_ids = isset( $_POST['rule_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['rule_ids'] ) ) : array();

		if ( empty( $rule_ids ) ) {
			return;
		}

		switch ( $baction ) {
			case 'delete':
				$this->database->bulk_delete( $rule_ids );
				break;
			case 'enable':
				$this->database->bulk_update_status( $rule_ids, 'enabled' );
				break;
			case 'disable':
				$this->database->bulk_update_status( $rule_ids, 'disabled' );
				break;
		}

		$redirect = add_query_arg( 'message', 'bulk_updated', wp_unslash( $_POST['_wp_http_referer'] ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	private function render_settings_page() {
		include KOLKATAFISH_SC_PATH . 'admin/views/settings.php';
	}

	/**
	 * Handle saving a pincode rule.
	 *
	 * @return void
	 */
	public function handle_save_rule() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_save_rule', '_wpnonce' );

		$rule_id      = isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0;
		$pincode      = isset( $_POST['pincode'] ) ? $this->helper->sanitize_pincode( wp_unslash( $_POST['pincode'] ) ) : '';
		$serviceable  = isset( $_POST['is_serviceable'] ) ? absint( $_POST['is_serviceable'] ) : 1;
		$minimum_order = isset( $_POST['minimum_order'] ) ? floatval( $_POST['minimum_order'] ) : 0;
		$status       = isset( $_POST['status'] ) && 'disabled' === $_POST['status'] ? 'disabled' : 'enabled';

		$errors = array();

		if ( empty( $pincode ) || ! $this->helper->validate_pincode( $pincode ) ) {
			$errors[] = __( 'Pincode must contain only digits (3-10 characters).', 'kolkatafish-shop-customizer' );
		}

		if ( $this->database->pincode_exists( $pincode, $rule_id ) ) {
			$errors[] = __( 'This pincode already exists.', 'kolkatafish-shop-customizer' );
		}

		if ( $minimum_order < 0 ) {
			$errors[] = __( 'Minimum order must be 0 or greater.', 'kolkatafish-shop-customizer' );
		}

		if ( ! empty( $errors ) ) {
			set_transient( 'kolkatafish_sc_form_errors', $errors, 30 );
			$redirect_url = admin_url( 'admin.php?page=kolkatafish-shop-customizer' );
			if ( $rule_id > 0 ) {
				$redirect_url = add_query_arg( array( 'action' => 'edit', 'id' => $rule_id ), $redirect_url );
			} else {
				$redirect_url = add_query_arg( array( 'action' => 'add' ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}

		$data = array(
			'pincode'        => $pincode,
			'is_serviceable' => $serviceable,
			'minimum_order'  => $minimum_order,
			'status'         => $status,
		);

		if ( $rule_id > 0 ) {
			$this->database->update( $rule_id, $data );
		} else {
			$this->database->insert( $data );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&message=saved' ) );
		exit;
	}

	/**
	 * Handle deleting a pincode rule.
	 *
	 * @return void
	 */
	public function handle_delete_rule() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_delete_rule' );

		$rule_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( $rule_id > 0 ) {
			$this->database->delete( $rule_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&message=deleted' ) );
		exit;
	}



	/**
	 * Handle toggling rule status.
	 *
	 * @return void
	 */
	public function handle_toggle_status() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_toggle_status' );

		$rule_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$rule    = $this->database->get( $rule_id );

		if ( $rule ) {
			$new_status = 'enabled' === $rule->status ? 'disabled' : 'enabled';
			$this->database->update( $rule_id, array( 'status' => $new_status ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&message=status_updated' ) );
		exit;
	}

	/**
	 * Render the order history page.
	 *
	 * @return void
	 */
	private function render_order_history_page() {
		$from_date  = isset( $_GET['from_date'] ) ? sanitize_text_field( wp_unslash( $_GET['from_date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$to_date    = isset( $_GET['to_date'] ) ? sanitize_text_field( wp_unslash( $_GET['to_date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$page_num   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$per_page   = 20;
		$offset     = ( $page_num - 1 ) * $per_page;

		$orders      = $this->get_orders_flat( $from_date, $to_date, $search, $per_page, $offset );
		$total       = $this->get_orders_count( $from_date, $to_date, $search );
		$total_pages = ceil( $total / $per_page );

		$display_from = ! empty( $from_date ) ? $from_date : '';
		$display_to   = ! empty( $to_date ) ? $to_date : '';

		include KOLKATAFISH_SC_PATH . 'admin/views/order-history.php';
	}

	/**
	 * Get flat list of orders with customer info, date, amount, and delivery details.
	 *
	 * @param string $from_date Start date (Y-m-d) or empty.
	 * @param string $to_date   End date (Y-m-d) or empty.
	 * @param string $search    Search term.
	 * @param int    $limit     Results per page (0 = all).
	 * @param int    $offset    Query offset.
	 * @return array
	 */
	private function get_orders_flat( $from_date, $to_date, $search = '', $limit = 20, $offset = 0 ) {
		global $wpdb;

		$statuses      = array( 'wc-completed', 'wc-processing', 'wc-on-hold', 'wc-pending' );
		$status_places = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		$sql  = "SELECT p.ID FROM {$wpdb->posts} p";
		$sql .= " INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_billing_email'";

		if ( ! empty( $from_date ) || ! empty( $to_date ) ) {
			$sql .= " INNER JOIN {$wpdb->postmeta} pm_del_date ON p.ID = pm_del_date.post_id AND pm_del_date.meta_key = '_delivery_date'";
		}

		$sql .= " WHERE p.post_type = %s";
		$sql .= " AND p.post_status IN ({$status_places})";

		$query_args = array( 'shop_order' );
		$query_args = array_merge( $query_args, $statuses );

		if ( ! empty( $from_date ) && ! empty( $to_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') >= %s AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') <= %s";
			$query_args[]  = $from_date;
			$query_args[]  = $to_date;
		} elseif ( ! empty( $from_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') >= %s";
			$query_args[]  = $from_date;
		} elseif ( ! empty( $to_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') <= %s";
			$query_args[]  = $to_date;
		}

		if ( ! empty( $search ) ) {
			$sql .= " AND (pm.meta_value LIKE %s OR (SELECT GROUP_CONCAT(meta_value) FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key IN ('_billing_first_name','_billing_last_name','_billing_phone')) LIKE %s)";
			$like         = '%' . $wpdb->esc_like( $search ) . '%';
			$query_args[] = $like;
			$query_args[] = $like;
		}

		$sql .= ' GROUP BY p.ID ORDER BY p.post_date DESC';

		if ( $limit > 0 ) {
			$sql          .= ' LIMIT %d OFFSET %d';
			$query_args[]  = $limit;
			$query_args[]  = $offset;
		}

		$prepared   = $wpdb->prepare( $sql, $query_args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$order_ids  = $wpdb->get_col( $prepared ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows       = array();

		if ( empty( $order_ids ) ) {
			return $rows;
		}

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			$email = $order->get_billing_email();
			$name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
			$phone = $order->get_billing_phone();

			$shipping_address = array(
				$order->get_shipping_first_name(),
				$order->get_shipping_last_name(),
				$order->get_shipping_address_1(),
				$order->get_shipping_address_2(),
				$order->get_shipping_city(),
				$order->get_shipping_state(),
				$order->get_shipping_postcode(),
			);
			$shipping_address = array_filter( $shipping_address );
			$shipping_address = implode( ', ', $shipping_address );
			if ( empty( $shipping_address ) ) {
				$billing_address = array(
					$order->get_billing_first_name(),
					$order->get_billing_last_name(),
					$order->get_billing_address_1(),
					$order->get_billing_address_2(),
					$order->get_billing_city(),
					$order->get_billing_state(),
					$order->get_billing_postcode(),
				);
				$shipping_address = implode( ', ', array_filter( $billing_address ) );
			}

			$order_date    = $order->get_date_created();
			$delivery_date = get_post_meta( $order->get_id(), '_delivery_date', true );
			$delivery_time = get_post_meta( $order->get_id(), '_delivery_time', true );

			$items = array();
			foreach ( $order->get_items() as $item ) {
				$product  = $item->get_product();
				$items[]  = array(
					'name'     => $item->get_name(),
					'qty'      => $item->get_quantity(),
					'total'    => (float) $item->get_total(),
					'sku'      => $product ? $product->get_sku() : '',
				);
			}

			$payment_title = $order->get_payment_method_title();
			if ( empty( $payment_title ) ) {
				$payment_title = $order->get_payment_method();
			}

			$rows[] = array(
				'order_id'          => $order->get_id(),
				'customer'          => $name,
				'email'             => $email,
				'phone'             => $phone,
				'shipping_address'  => $shipping_address,
				'order_date'        => $order_date ? $order_date->date( 'Y-m-d H:i' ) : '',
				'delivery_date'     => $delivery_date,
				'delivery_time'     => $delivery_time,
				'amount'            => (float) $order->get_total(),
				'payment_method'    => $payment_title ? $payment_title : '&mdash;',
				'status'            => wc_get_order_status_name( $order->get_status() ),
				'items'             => $items,
			);
		}

		return $rows;
	}

	/**
	 * Get total order count for pagination.
	 *
	 * @param string $from_date Start date.
	 * @param string $to_date   End date.
	 * @param string $search    Search term.
	 * @return int
	 */
	private function get_orders_count( $from_date, $to_date, $search = '' ) {
		global $wpdb;

		$statuses      = array( 'wc-completed', 'wc-processing', 'wc-on-hold', 'wc-pending' );
		$status_places = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		$sql  = "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p";
		$sql .= " INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_billing_email'";

		if ( ! empty( $from_date ) || ! empty( $to_date ) ) {
			$sql .= " INNER JOIN {$wpdb->postmeta} pm_del_date ON p.ID = pm_del_date.post_id AND pm_del_date.meta_key = '_delivery_date'";
		}

		$sql .= " WHERE p.post_type = %s";
		$sql .= " AND p.post_status IN ({$status_places})";

		$query_args = array( 'shop_order' );
		$query_args = array_merge( $query_args, $statuses );

		if ( ! empty( $from_date ) && ! empty( $to_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') >= %s AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') <= %s";
			$query_args[]  = $from_date;
			$query_args[]  = $to_date;
		} elseif ( ! empty( $from_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') >= %s";
			$query_args[]  = $from_date;
		} elseif ( ! empty( $to_date ) ) {
			$sql          .= " AND STR_TO_DATE(pm_del_date.meta_value, '%%d/%%m/%%Y') <= %s";
			$query_args[]  = $to_date;
		}

		if ( ! empty( $search ) ) {
			$sql .= " AND (pm.meta_value LIKE %s OR (SELECT GROUP_CONCAT(meta_value) FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key IN ('_billing_first_name','_billing_last_name','_billing_phone')) LIKE %s)";
			$like         = '%' . $wpdb->esc_like( $search ) . '%';
			$query_args[] = $like;
			$query_args[] = $like;
		}

		$prepared = $wpdb->prepare( $sql, $query_args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $prepared ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Handle CSV export of order history.
	 *
	 * @return void
	 */
	public function handle_export_orders() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_export_orders' );

		$from_date = isset( $_GET['from_date'] ) ? sanitize_text_field( wp_unslash( $_GET['from_date'] ) ) : '';
		$to_date   = isset( $_GET['to_date'] ) ? sanitize_text_field( wp_unslash( $_GET['to_date'] ) ) : '';
		$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$orders = $this->get_orders_flat( $from_date, $to_date, $search, 0, 0 );

		$filename = 'order-history';
		if ( ! empty( $from_date ) ) {
			$filename .= '-' . $from_date;
		}
		if ( ! empty( $to_date ) ) {
			$filename .= '-to-' . $to_date;
		}
		$filename .= '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array(
			__( 'Order ID', 'kolkatafish-shop-customizer' ),
			__( 'Customer Name', 'kolkatafish-shop-customizer' ),
			__( 'Email', 'kolkatafish-shop-customizer' ),
			__( 'Phone', 'kolkatafish-shop-customizer' ),
			__( 'Shipping Address', 'kolkatafish-shop-customizer' ),
			__( 'Order Date', 'kolkatafish-shop-customizer' ),
			__( 'Delivery Date', 'kolkatafish-shop-customizer' ),
			__( 'Delivery Time', 'kolkatafish-shop-customizer' ),
			__( 'Status', 'kolkatafish-shop-customizer' ),
			__( 'Amount', 'kolkatafish-shop-customizer' ),
			__( 'Payment Type', 'kolkatafish-shop-customizer' ),
		) );

		foreach ( $orders as $row ) {
			fputcsv( $output, array(
				$row['order_id'],
				$row['customer'],
				$row['email'],
				$row['phone'],
				$row['shipping_address'],
				$row['order_date'],
				$row['delivery_date'],
				$row['delivery_time'],
				$row['status'],
				number_format( $row['amount'], 2 ),
				wp_strip_all_tags( $row['payment_method'] ),
			) );
		}

		fclose( $output );
		exit;
	}

	/**
	 * Render the delivery slots settings page.
	 *
	 * @return void
	 */
	private function render_delivery_slots_page() {
		include KOLKATAFISH_SC_PATH . 'admin/views/delivery-slots-settings.php';
	}

	/**
	 * Handle saving delivery slots settings.
	 *
	 * @return void
	 */
	public function handle_save_delivery_slots_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_save_delivery_slots_settings', '_wpnonce' );

		$settings = get_option( 'kolkatafish_sc_settings', array() );

		$settings['enable_delivery_slots']       = isset( $_POST['enable_delivery_slots'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_delivery_slots'] ) ) : 'no';
		$settings['show_slots_on_product_cards'] = isset( $_POST['show_slots_on_product_cards'] ) ? 'yes' : 'no';
		$settings['enable_slot_9_12']            = isset( $_POST['enable_slot_9_12'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_slot_9_12'] ) ) : 'no';
		$settings['disable_cod_9_12']       = isset( $_POST['disable_cod_9_12'] ) ? sanitize_text_field( wp_unslash( $_POST['disable_cod_9_12'] ) ) : 'no';
		$settings['enable_slot_12_4']      = isset( $_POST['enable_slot_12_4'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_slot_12_4'] ) ) : 'no';
		$settings['disable_cod_12_4']       = isset( $_POST['disable_cod_12_4'] ) ? sanitize_text_field( wp_unslash( $_POST['disable_cod_12_4'] ) ) : 'no';
		$settings['enable_slot_5_8']       = isset( $_POST['enable_slot_5_8'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_slot_5_8'] ) ) : 'no';
		$settings['disable_cod_5_8']        = isset( $_POST['disable_cod_5_8'] ) ? sanitize_text_field( wp_unslash( $_POST['disable_cod_5_8'] ) ) : 'no';
		$settings['slot_5_8_pincodes']     = isset( $_POST['slot_5_8_pincodes'] ) ? sanitize_text_field( wp_unslash( $_POST['slot_5_8_pincodes'] ) ) : '';

		update_option( 'kolkatafish_sc_settings', $settings );

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=delivery_slots&message=saved' ) );
		exit;
	}

	/**
	 * Handle saving settings.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_save_settings', '_wpnonce' );

		$settings = get_option( 'kolkatafish_sc_settings', array() );

		$settings['enable_popup']             = isset( $_POST['enable_popup'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_popup'] ) ) : 'no';
		$settings['enable_minimum_order']     = isset( $_POST['enable_minimum_order'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_minimum_order'] ) ) : 'no';
		$settings['block_shopping']           = isset( $_POST['block_shopping'] ) ? sanitize_text_field( wp_unslash( $_POST['block_shopping'] ) ) : 'no';
		$settings['storage_expiry']           = isset( $_POST['storage_expiry'] ) ? absint( $_POST['storage_expiry'] ) : 30;
		$settings['popup_title']              = isset( $_POST['popup_title'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_title'] ) ) : '';
		$settings['popup_description']        = isset( $_POST['popup_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['popup_description'] ) ) : '';
		$settings['invalid_pincode_message']  = isset( $_POST['invalid_pincode_message'] ) ? sanitize_text_field( wp_unslash( $_POST['invalid_pincode_message'] ) ) : '';
		$settings['popup_button_text']        = isset( $_POST['popup_button_text'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_button_text'] ) ) : '';
		$settings['allow_guest_checkout']          = isset( $_POST['allow_guest_checkout'] ) ? sanitize_text_field( wp_unslash( $_POST['allow_guest_checkout'] ) ) : 'no';
		$settings['enable_mobile_validation']     = isset( $_POST['enable_mobile_validation'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_mobile_validation'] ) ) : 'no';
		$settings['mobile_validation_message']    = isset( $_POST['mobile_validation_message'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile_validation_message'] ) ) : '';
		$settings['enable_alternative_phone']     = isset( $_POST['enable_alternative_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_alternative_phone'] ) ) : 'no';
		$settings['enable_weight_pricing']        = isset( $_POST['enable_weight_pricing'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_weight_pricing'] ) ) : 'no';
		$settings['stripe_gateway_title']         = isset( $_POST['stripe_gateway_title'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_gateway_title'] ) ) : '';
		$settings['show_customer_note_order_list'] = isset( $_POST['show_customer_note_order_list'] ) ? sanitize_text_field( wp_unslash( $_POST['show_customer_note_order_list'] ) ) : 'no';

		// Thermal printing settings.
		$settings['enable_thermal_print_orders'] = isset( $_POST['enable_thermal_print_orders'] ) ? sanitize_text_field( wp_unslash( $_POST['enable_thermal_print_orders'] ) ) : 'no';
		$settings['thermal_paper_width']         = isset( $_POST['thermal_paper_width'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_paper_width'] ) ) : '80mm';
		$settings['thermal_height_mode']         = isset( $_POST['thermal_height_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_height_mode'] ) ) : 'auto';
		$settings['thermal_custom_height']       = isset( $_POST['thermal_custom_height'] ) ? absint( $_POST['thermal_custom_height'] ) : 150;
		$settings['thermal_bottom_buffer']       = isset( $_POST['thermal_bottom_buffer'] ) ? absint( $_POST['thermal_bottom_buffer'] ) : 4;
		$settings['thermal_logo_url']            = isset( $_POST['thermal_logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['thermal_logo_url'] ) ) : '';
		$settings['thermal_company_name']        = isset( $_POST['thermal_company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_company_name'] ) ) : 'Freshbox Fresh Food LLP';
		$settings['thermal_tax_info']            = isset( $_POST['thermal_tax_info'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_tax_info'] ) ) : 'GSTIN: 19AAGFF4619Q1ZS | kolkatafish.com';
		$settings['thermal_contact_info']        = isset( $_POST['thermal_contact_info'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_contact_info'] ) ) : '+91 7044476224 | +91 8348043021';
		$settings['thermal_order_prefix']        = isset( $_POST['thermal_order_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_order_prefix'] ) ) : 'FBKF';
		$settings['thermal_currency_symbol']     = isset( $_POST['thermal_currency_symbol'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_currency_symbol'] ) ) : '₹';
		$settings['thermal_footer_line_1']       = isset( $_POST['thermal_footer_line_1'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_footer_line_1'] ) ) : 'Thank you for ordering!';
		$settings['thermal_footer_line_2']       = isset( $_POST['thermal_footer_line_2'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_footer_line_2'] ) ) : 'Team KolkataFish';
		$settings['thermal_enable_qr']           = isset( $_POST['thermal_enable_qr'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_enable_qr'] ) ) : 'no';
		$settings['thermal_qr_url']              = isset( $_POST['thermal_qr_url'] ) ? esc_url_raw( wp_unslash( $_POST['thermal_qr_url'] ) ) : '';
		$settings['thermal_autoprint']           = isset( $_POST['thermal_autoprint'] ) ? sanitize_text_field( wp_unslash( $_POST['thermal_autoprint'] ) ) : 'no';

		update_option( 'kolkatafish_sc_settings', $settings );

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=settings&message=saved' ) );
		exit;
	}

	/**
	 * Render Push Notifications tab view.
	 *
	 * @return void
	 */
	private function render_push_notifications_page() {
		include KOLKATAFISH_SC_PATH . 'admin/views/push-notifications.php';
	}

	/**
	 * Handle saving Push Notification settings.
	 *
	 * @return void
	 */
	public function handle_save_push_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_save_push_settings', '_wpnonce' );

		$settings = array(
			'enable_order_status_push'    => isset( $_POST['enable_order_status_push'] ) ? 'yes' : 'no',
			'enable_stock_push'           => isset( $_POST['enable_stock_push'] ) ? 'yes' : 'no',
			'stock_push_title'            => isset( $_POST['stock_push_title'] ) ? sanitize_text_field( wp_unslash( $_POST['stock_push_title'] ) ) : 'Back in Stock: {product_name}',
			'stock_push_body'             => isset( $_POST['stock_push_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['stock_push_body'] ) ) : '{product_name} is fresh and available now on KolkataFish! Order before it sells out.',
			'stock_push_cooldown_minutes' => isset( $_POST['stock_push_cooldown_minutes'] ) ? max( 1, absint( $_POST['stock_push_cooldown_minutes'] ) ) : 60,
			'service_account_json'        => isset( $_POST['service_account_json'] ) ? trim( wp_unslash( $_POST['service_account_json'] ) ) : '',
		);

		update_option( Push_Notifications::OPTION_SETTINGS, $settings, false );

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications&message=saved' ) );
		exit;
	}

	/**
	 * Handle sending a broadcast push notification from WP Admin.
	 *
	 * @return void
	 */
	public function handle_send_push() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_send_push', '_wpnonce' );

		$title = isset( $_POST['push_title'] ) ? sanitize_text_field( wp_unslash( $_POST['push_title'] ) ) : '';
		$body  = isset( $_POST['push_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['push_body'] ) ) : '';

		if ( empty( $title ) || empty( $body ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications&message=error&error_msg=' . rawurlencode( 'Title and message are required.' ) ) );
			exit;
		}

		$result = Plugin::get_instance()->push_notifications->send_broadcast( $title, $body, 'all' );
		if ( ! empty( $result['success'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications&message=sent' ) );
		} else {
			wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications&message=error&error_msg=' . rawurlencode( $result['message'] ) ) );
		}
		exit;
	}

	/**
	 * Handle clearing the recent push notification log.
	 *
	 * @return void
	 */
	public function handle_clear_push_log() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		check_admin_referer( 'kolkatafish_sc_clear_push_log', '_wpnonce' );

		update_option( Push_Notifications::OPTION_LOG, array(), false );

		wp_safe_redirect( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=push_notifications&message=log_cleared' ) );
		exit;
	}

	/**
	 * Add the Customer Note column to the WooCommerce Orders list table when enabled.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_customer_note_order_column( $columns ) {
		$settings = $this->helper->get_settings();
		if ( 'yes' !== ( $settings['show_customer_note_order_list'] ?? 'no' ) ) {
			return $columns;
		}

		$new_columns = array();
		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			// Place right after delivery_slot if present.
			if ( 'delivery_slot' === $key && ! isset( $new_columns['customer_note'] ) ) {
				$new_columns['customer_note'] = __( 'Customer Note', 'kolkatafish-shop-customizer' );
			}
		}

		if ( ! isset( $new_columns['customer_note'] ) ) {
			$new_columns['customer_note'] = __( 'Customer Note', 'kolkatafish-shop-customizer' );
		}

		return $new_columns;
	}

	/**
	 * Render Customer Note column content in legacy CPT order list table.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Order post ID.
	 * @return void
	 */
	public function render_legacy_customer_note_column( $column, $post_id ) {
		if ( 'customer_note' !== $column ) {
			return;
		}

		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $post_id ) : null;
		$this->output_customer_note( $order );
	}

	/**
	 * Render Customer Note column content in HPOS order list table.
	 *
	 * @param string    $column Column name.
	 * @param \WC_Order $order  Order object.
	 * @return void
	 */
	public function render_hpos_customer_note_column( $column, $order ) {
		if ( 'customer_note' !== $column ) {
			return;
		}

		$this->output_customer_note( $order );
	}

	/**
	 * Safely output an order's customer note.
	 *
	 * @param \WC_Order|false|null $order Order object.
	 * @return void
	 */
	private function output_customer_note( $order ) {
		if ( ! $order || ! is_callable( array( $order, 'get_customer_note' ) ) ) {
			echo '&mdash;';
			return;
		}

		$note = trim( (string) $order->get_customer_note() );
		if ( '' === $note ) {
			echo '&mdash;';
			return;
		}

		// Strip legacy delivery slot lines that older app versions wrote into customer_note.
		$lines    = preg_split( '/\r\n|\r|\n/', $note );
		$filtered = array();
		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed ) {
				continue;
			}
			if ( preg_match( '/^(?:Delivery Date|Delivery Slot|add_delivery_date|add_delivery_time)\s*:/i', $trimmed ) ) {
				continue;
			}
			$filtered[] = $trimmed;
		}

		if ( empty( $filtered ) ) {
			echo '&mdash;';
			return;
		}

		echo '<span style="display:block; max-width:220px; white-space:normal; word-break:break-word; font-size:12px; line-height:1.4;">' . nl2br( esc_html( implode( "\n", $filtered ) ) ) . '</span>';
	}
}
