<?php
/**
 * Assets class.
 *
 * Enqueues styles and scripts for admin and frontend.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Assets
 */
class Assets {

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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id = $screen ? $screen->id : '';

		$is_plugin_page = ( false !== strpos( $hook, 'kolkatafish-shop-customizer' ) );
		$is_orders_page = (
			'woocommerce_page_wc-orders' === $hook ||
			'woocommerce_page_wc-orders' === $screen_id ||
			'shop_order' === $screen_id ||
			'edit-shop_order' === $screen_id ||
			( 'edit.php' === $hook && isset( $_GET['post_type'] ) && 'shop_order' === $_GET['post_type'] ) ||
			( isset( $_GET['page'] ) && 'wc-orders' === $_GET['page'] ) ||
			( 'post.php' === $hook && isset( $_GET['post'] ) && 'shop_order' === get_post_type( absint( $_GET['post'] ) ) )
		);

		if ( ! $is_plugin_page && ! $is_orders_page ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );

		if ( $is_plugin_page ) {
			wp_enqueue_media();
		}

		wp_enqueue_style(
			'kolkatafish-sc-admin',
			KOLKATAFISH_SC_URL . 'admin/css/admin.css',
			array( 'dashicons' ),
			KOLKATAFISH_SC_VERSION . '.1'
		);

		wp_enqueue_script(
			'kolkatafish-sc-admin',
			KOLKATAFISH_SC_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			KOLKATAFISH_SC_VERSION . '.1',
			true
		);

		wp_localize_script(
			'kolkatafish-sc-admin',
			'kolkatafishSCAdmin',
			array(
				'ajax_url'  => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'kolkatafish_sc_admin_nonce' ),
				'print_url' => wp_nonce_url( admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal' ), 'kolkatafish_sc_print_thermal' ),
			)
		);
	}

	/**
	 * Enqueue public assets.
	 *
	 * @return void
	 */
	public function enqueue_public_assets() {
		if ( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() && ! is_front_page() && ! is_home() ) {
			return;
		}

		if ( is_checkout() ) {
			wp_enqueue_script( 'jquery-ui-datepicker' );
			wp_enqueue_style( 'jquery-ui', 'https://code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css', array(), '1.13.2' );
		}

		wp_enqueue_style(
			'kolkatafish-sc-public',
			KOLKATAFISH_SC_URL . 'public/css/public.css',
			array(),
			KOLKATAFISH_SC_VERSION
		);

		wp_enqueue_script(
			'kolkatafish-sc-public',
			KOLKATAFISH_SC_URL . 'public/js/public.js',
			array(),
			KOLKATAFISH_SC_VERSION,
			true
		);

		$settings = $this->helper->get_settings();

		wp_localize_script(
			'kolkatafish-sc-public',
			'kolkatafishSC',
			array(
				'ajax_url'            => admin_url( 'admin-ajax.php' ),
				'rest_url'            => get_rest_url( null, 'kolkatafish-sc/v1' ),
				'nonce'               => wp_create_nonce( 'kolkatafish_sc_public_nonce' ),
				'storage_expiry'      => absint( $settings['storage_expiry'] ?? 30 ),
				'enable_popup'        => $this->helper->is_enabled( 'enable_popup' ) ? 'yes' : 'no',
				'popup_title'         => esc_js( $settings['popup_title'] ?? '' ),
				'popup_description'   => esc_js( $settings['popup_description'] ?? '' ),
				'popup_button_text'   => esc_js( $settings['popup_button_text'] ?? '' ),
				'invalid_message'     => esc_js( $settings['invalid_pincode_message'] ?? '' ),
				'block_shopping'      => $this->helper->is_enabled( 'block_shopping' ) ? 'yes' : 'no',
				'is_cart'              => is_cart() ? 'yes' : 'no',
				'is_checkout'          => is_checkout() ? 'yes' : 'no',
				'cart_url'             => wc_get_cart_url(),
				'allow_guest_checkout' => $settings['allow_guest_checkout'] ?? 'yes',
				'stripe_title'         => $this->helper->get_settings( 'stripe_gateway_title', __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' ) ),
			)
		);
	}
}
