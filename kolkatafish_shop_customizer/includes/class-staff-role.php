<?php
/**
 * Staff Role class.
 *
 * Registers the 'staff' user role and restricts admin access exclusively
 * to WooCommerce (Orders, Customers, Settings), Products, and KolkataFish Order History.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Staff_Role
 */
class Staff_Role {

	/**
	 * Helper instance.
	 *
	 * @var Helper
	 */
	private $helper;

	/**
	 * Constructor.
	 *
	 * @param Helper $helper Helper instance.
	 */
	public function __construct( Helper $helper ) {
		$this->helper = $helper;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Ensure role exists and has required capabilities.
		add_action( 'init', array( $this, 'ensure_role_exists' ) );

		// Restrict admin menus for staff.
		add_action( 'admin_menu', array( $this, 'restrict_admin_menus' ), 9999 );

		// Block direct URL access to disallowed admin pages.
		add_action( 'admin_init', array( $this, 'prevent_disallowed_page_access' ) );

		// Redirect staff on login directly to WooCommerce Orders.
		add_filter( 'login_redirect', array( $this, 'handle_login_redirect' ), 10, 3 );

		// Clean up the WordPress admin bar for staff.
		add_action( 'wp_before_admin_bar_render', array( $this, 'clean_admin_bar' ), 999 );

		// Clean up dashboard widgets if staff lands on dashboard.
		add_action( 'wp_dashboard_setup', array( $this, 'clean_dashboard_widgets' ), 999 );
	}

	/**
	 * Check if a given user (or currently logged in user) is a Staff member.
	 *
	 * @param int|\WP_User|null $user Optional user ID or WP_User instance.
	 * @return bool
	 */
	public static function is_staff( $user = null ) {
		if ( ! is_user_logged_in() && null === $user ) {
			return false;
		}

		if ( null === $user ) {
			$user = wp_get_current_user();
		} elseif ( is_numeric( $user ) ) {
			$user = get_user_by( 'id', $user );
		}

		if ( ! ( $user instanceof \WP_User ) ) {
			return false;
		}

		// Administrators are never restricted.
		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return false;
		}

		return in_array( 'staff', (array) $user->roles, true );
	}

	/**
	 * Create or update the 'staff' role with necessary capabilities.
	 *
	 * @return void
	 */
	public static function create_role() {
		$capabilities = array(
			// WordPress Core basics.
			'read'                      => true,
			'upload_files'              => true,

			// WooCommerce Core.
			'manage_woocommerce'        => true,
			'view_woocommerce_reports'  => true,

			// Products (read, add, edit, publish, delete, stock, terms).
			'read_product'              => true,
			'read_private_products'     => true,
			'edit_product'              => true,
			'edit_products'             => true,
			'edit_others_products'      => true,
			'edit_published_products'   => true,
			'publish_products'          => true,
			'delete_product'            => true,
			'delete_products'           => true,
			'delete_others_products'    => true,
			'delete_published_products' => true,
			'manage_product_terms'      => true,
			'edit_product_terms'        => true,
			'delete_product_terms'      => true,
			'assign_product_terms'      => true,

			// Orders (read, edit, status changes, notes, delete).
			'read_shop_order'              => true,
			'read_private_shop_orders'     => true,
			'edit_shop_order'              => true,
			'edit_shop_orders'             => true,
			'edit_others_shop_orders'      => true,
			'edit_published_shop_orders'   => true,
			'publish_shop_orders'          => true,
			'delete_shop_order'            => true,
			'delete_shop_orders'           => true,
			'delete_others_shop_orders'    => true,
			'delete_published_shop_orders' => true,

			// Coupons.
			'read_shop_coupon'             => true,
			'edit_shop_coupon'             => true,
			'edit_shop_coupons'            => true,
		);

		$role = get_role( 'staff' );
		if ( null === $role ) {
			add_role( 'staff', __( 'Staff', 'kolkatafish-shop-customizer' ), $capabilities );
		} else {
			// Ensure all capabilities are granted.
			foreach ( $capabilities as $cap => $grant ) {
				if ( ! $role->has_cap( $cap ) ) {
					$role->add_cap( $cap, $grant );
				}
			}
		}
	}

	/**
	 * Ensure the staff role exists on init.
	 *
	 * @return void
	 */
	public function ensure_role_exists() {
		if ( null === get_role( 'staff' ) ) {
			self::create_role();
		}
	}

	/**
	 * Restrict admin menu items for staff.
	 *
	 * @return void
	 */
	public function restrict_admin_menus() {
		if ( ! self::is_staff() ) {
			return;
		}

		global $menu, $submenu;

		// Allowed top-level menus for staff.
		$allowed_menus = array(
			'woocommerce',                  // WooCommerce orders, customers, settings, reports.
			'edit.php?post_type=product',    // Products catalog, categories, stock.
			'kolkatafish-shop-customizer',   // KolkataFish plugin (order history).
			'upload.php',                    // Media library for product pictures.
			'profile.php',                   // User's own profile and password.
		);

		if ( is_array( $menu ) ) {
			foreach ( $menu as $index => $item ) {
				$slug = isset( $item[2] ) ? $item[2] : '';
				if ( ! in_array( $slug, $allowed_menus, true ) ) {
					unset( $menu[ $index ] );
				}
			}
		}

		// Explicitly remove standard WP administrative and blogging menus.
		remove_menu_page( 'index.php' );                  // Dashboard
		remove_menu_page( 'edit.php' );                   // Posts
		remove_menu_page( 'edit.php?post_type=page' );    // Pages
		remove_menu_page( 'edit-comments.php' );          // Comments
		remove_menu_page( 'themes.php' );                 // Appearance
		remove_menu_page( 'plugins.php' );                // Plugins
		remove_menu_page( 'users.php' );                  // Users
		remove_menu_page( 'tools.php' );                  // Tools
		remove_menu_page( 'options-general.php' );        // Settings
	}

	/**
	 * Prevent staff from accessing disallowed admin screens directly by typing the URL.
	 *
	 * @return void
	 */
	public function prevent_disallowed_page_access() {
		if ( ! self::is_staff() ) {
			return;
		}

		// Don't intercept AJAX or admin-post requests (e.g. thermal print).
		if ( wp_doing_ajax() ) {
			return;
		}

		global $pagenow;

		// Disallowed root admin script files.
		$disallowed_scripts = array(
			'options-general.php',
			'options-writing.php',
			'options-reading.php',
			'options-discussion.php',
			'options-media.php',
			'options-permalink.php',
			'options-privacy.php',
			'plugins.php',
			'plugin-install.php',
			'plugin-editor.php',
			'themes.php',
			'theme-install.php',
			'theme-editor.php',
			'users.php',
			'user-new.php',
			'user-edit.php',
			'tools.php',
			'import.php',
			'export.php',
			'site-health.php',
			'export-personal-data.php',
			'erase-personal-data.php',
			'update-core.php',
			'edit-comments.php',
			'comment.php',
		);

		$orders_url = admin_url( 'admin.php?page=wc-orders' );

		// If visiting a disallowed admin file, redirect to Orders.
		if ( in_array( $pagenow, $disallowed_scripts, true ) ) {
			wp_safe_redirect( $orders_url );
			exit;
		}

		// If visiting standard WordPress Dashboard, redirect directly to WooCommerce Orders.
		if ( 'index.php' === $pagenow && empty( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( $orders_url );
			exit;
		}

		// If visiting post lists, ensure post type is product, shop_order, or shop_coupon.
		if ( in_array( $pagenow, array( 'edit.php', 'post-new.php' ), true ) ) {
			$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification
			$allowed_post_types = array( 'product', 'shop_order', 'shop_coupon' );
			if ( ! in_array( $post_type, $allowed_post_types, true ) ) {
				wp_safe_redirect( $orders_url );
				exit;
			}
		}

		// If editing a post, verify it is an allowed type.
		if ( 'post.php' === $pagenow && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$post_id   = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification
			$post_type = get_post_type( $post_id );
			$allowed_post_types = array( 'product', 'shop_order', 'shop_coupon', 'attachment' );
			if ( $post_type && ! in_array( $post_type, $allowed_post_types, true ) ) {
				wp_safe_redirect( $orders_url );
				exit;
			}
		}
	}

	/**
	 * Redirect staff to WooCommerce Orders immediately upon logging in.
	 *
	 * @param string   $redirect_to URL to redirect to.
	 * @param string   $requested   URL requested.
	 * @param \WP_User $user        User object.
	 * @return string
	 */
	public function handle_login_redirect( $redirect_to, $requested, $user ) {
		if ( $user instanceof \WP_User && self::is_staff( $user ) ) {
			return admin_url( 'admin.php?page=wc-orders' );
		}
		return $redirect_to;
	}

	/**
	 * Remove distracting and non-relevant items from the top Admin Bar for staff.
	 *
	 * @return void
	 */
	public function clean_admin_bar() {
		if ( ! self::is_staff() ) {
			return;
		}

		global $wp_admin_bar;

		if ( ! is_object( $wp_admin_bar ) ) {
			return;
		}

		$wp_admin_bar->remove_node( 'wp-logo' );
		$wp_admin_bar->remove_node( 'comments' );
		$wp_admin_bar->remove_node( 'new-content' );
		$wp_admin_bar->remove_node( 'updates' );
		$wp_admin_bar->remove_node( 'customize' );
	}

	/**
	 * Remove all default WordPress dashboard widgets for staff.
	 *
	 * @return void
	 */
	public function clean_dashboard_widgets() {
		if ( ! self::is_staff() ) {
			return;
		}

		remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
	}
}
