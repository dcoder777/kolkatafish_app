<?php
/**
 * Checkout class.
 *
 * Validates pincode during checkout and displays cart notices.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Checkout
 */
class Checkout {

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
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_checkout' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_mobile_number' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout_pincode' ), 10, 2 );
		add_action( 'woocommerce_cart_totals_before_shipping', array( $this, 'display_cart_notice' ) );
		add_action( 'woocommerce_before_cart', array( $this, 'display_cart_banner' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_pincode_to_order' ), 10, 2 );

		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 3 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'add_alternative_phone_field' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_alternative_phone' ), 10, 2 );
		add_filter( 'woocommerce_gateway_title', array( $this, 'customize_gateway_title' ), 999, 2 );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'customize_available_gateways' ), 999, 1 );
		add_filter( 'option_woocommerce_stripe_settings', array( $this, 'override_stripe_option_settings' ), 999, 1 );
		add_filter( 'gettext', array( $this, 'filter_gettext_payment_options' ), 999, 3 );
	}

	/**
	 * Validate pincode during checkout process.
	 *
	 * @return void
	 */
	public function validate_checkout() {
		if ( ! $this->helper->is_enabled( 'enable_minimum_order' ) ) {
			return;
		}

		$pincode = $this->helper->get_checkout_pincode();

		if ( empty( $pincode ) ) {
			wc_add_notice( __( 'Please enter a delivery pincode.', 'kolkatafish-shop-customizer' ), 'error' );
			return;
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule ) {
			wc_add_notice( $this->helper->get_settings( 'invalid_pincode_message' ), 'error' );
			return;
		}

		if ( empty( $rule->is_serviceable ) ) {
			wc_add_notice( $this->helper->get_settings( 'invalid_pincode_message' ), 'error' );
			return;
		}

		$minimum_order = (float) $rule->minimum_order;
		$cart_total    = (float) WC()->cart->get_subtotal();

		if ( $minimum_order > 0 && $cart_total < $minimum_order ) {
			$message = sprintf(
			/* translators: %s: Minimum order amount */
				__( 'Minimum order for your delivery location is %s.', 'kolkatafish-shop-customizer' ),
				wc_price( $minimum_order )
			);
			wc_add_notice( $message, 'error' );
		}
	}

	/**
	 * Additional checkout validation.
	 *
	 * @param array    $data    Posted data.
	 * @param \WP_Error $errors Validation errors.
	 * @return void
	 */
	public function validate_checkout_pincode( $data, $errors ) {
		if ( ! $this->helper->is_enabled( 'enable_minimum_order' ) ) {
			return;
		}

		$pincode = $this->helper->get_checkout_pincode();

		if ( empty( $pincode ) ) {
			$errors->add( 'pincode_required', __( 'Delivery pincode is required.', 'kolkatafish-shop-customizer' ) );
			return;
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule || empty( $rule->is_serviceable ) ) {
			$errors->add( 'pincode_unserviceable', $this->helper->get_settings( 'invalid_pincode_message' ) );
		}
	}

	/**
	 * Display notice on cart page about minimum order.
	 *
	 * @return void
	 */
	public function display_cart_notice() {
		if ( ! $this->helper->is_enabled( 'enable_minimum_order' ) ) {
			return;
		}

		$pincode = $this->helper->get_verified_pincode();

		if ( empty( $pincode ) ) {
			return;
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule || empty( $rule->is_serviceable ) ) {
			return;
		}

		$minimum_order = (float) $rule->minimum_order;
		if ( $minimum_order <= 0 ) {
			return;
		}

		$cart_total = (float) WC()->cart->get_subtotal();
		$shortfall  = $minimum_order - $cart_total;

		if ( $shortfall > 0 ) {
			$message = sprintf(
			/* translators: 1: Amount to add, 2: Minimum order amount */
				__( 'Add %1$s more to place an order for your location. Minimum order: %2$s.', 'kolkatafish-shop-customizer' ),
				wc_price( $shortfall ),
				wc_price( $minimum_order )
			);
			echo '<div class="kolkatafish-minimum-order-notice woocommerce-info">' . wp_kses_post( $message ) . '</div>';
		}
	}

	/**
	 * Display cart banner if pincode is not verified.
	 *
	 * @return void
	 */
	public function display_cart_banner() {
		$pincode = $this->helper->get_verified_pincode();

		if ( ! empty( $pincode ) ) {
			return;
		}

		if ( $this->helper->is_enabled( 'block_shopping' ) ) {
			$message = __( 'Please verify your delivery pincode to continue shopping.', 'kolkatafish-shop-customizer' );
			echo '<div class="kolkatafish-pincode-verify-banner woocommerce-info">' . esc_html( $message ) . '</div>';
		}
	}

	/**
	 * Save verified pincode to order meta.
	 *
	 * @param int   $order_id Order ID.
	 * @param array $data     Posted data.
	 * @return void
	 */
	public function save_pincode_to_order( $order_id, $data ) {
		$pincode = $this->helper->get_verified_pincode();
		if ( $pincode ) {
			update_post_meta( $order_id, '_kolkatafish_delivery_pincode', sanitize_text_field( $pincode ) );
		}
	}

	/**
	 * Validate add to cart - block if pincode not verified.
	 *
	 * @param bool $passed     Validation status.
	 * @param int  $product_id Product ID.
	 * @param int  $quantity   Quantity.
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity ) {
		if ( ! $this->helper->is_enabled( 'block_shopping' ) ) {
			return $passed;
		}

		$pincode = $this->helper->get_verified_pincode();
		if ( empty( $pincode ) ) {
			wc_add_notice( __( 'Please verify your delivery pincode before adding items to the cart.', 'kolkatafish-shop-customizer' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Validate billing phone(s) are 10-digit Indian mobile numbers.
	 *
	 * Strips +91, 91, or 0 prefix and non-digit characters before validating.
	 * Checks both billing_phone and billing_alternative_phone when enabled.
	 *
	 * @return void
	 */
	public function validate_mobile_number() {
		if ( ! $this->helper->is_enabled( 'enable_mobile_validation' ) ) {
			return;
		}

		$this->validate_single_phone( 'billing_phone' );

		if ( $this->helper->is_enabled( 'enable_alternative_phone' ) ) {
			$this->validate_single_phone( 'billing_alternative_phone' );
		}
	}

	/**
	 * Validate a single phone field.
	 *
	 * @param string $field_name The POST field name.
	 * @return void
	 */
	private function validate_single_phone( $field_name ) {
		$phone = isset( $_POST[ $field_name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) ) : '';

		if ( empty( $phone ) ) {
			return;
		}

		$cleaned = preg_replace( '/^(\+?91|0)/', '', $phone );
		$cleaned = preg_replace( '/[^0-9]/', '', $cleaned );

		if ( ! preg_match( '/^[6-9]\d{9}$/', $cleaned ) ) {
			$message = $this->helper->get_settings( 'mobile_validation_message' );
			if ( empty( $message ) ) {
				$message = __( 'Please enter a valid 10-digit Indian mobile number.', 'kolkatafish-shop-customizer' );
			}
			wc_add_notice( $message, 'error' );
		}
	}

	/**
	 * Add alternative phone field to checkout billing section.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function add_alternative_phone_field( $fields ) {
		if ( ! $this->helper->is_enabled( 'enable_alternative_phone' ) ) {
			return $fields;
		}

		$fields['billing']['billing_alternative_phone'] = array(
			'type'        => 'tel',
			'label'       => __( 'Alternative Phone', 'kolkatafish-shop-customizer' ),
			'placeholder' => __( 'Alternative 10-digit mobile number', 'kolkatafish-shop-customizer' ),
			'required'    => false,
			'class'       => array( 'form-row-wide' ),
			'clear'       => true,
			'priority'    => 115,
		);

		return $fields;
	}

	/**
	 * Save alternative phone to order meta.
	 *
	 * @param int   $order_id Order ID.
	 * @param array $data     Posted data.
	 * @return void
	 */
	public function save_alternative_phone( $order_id, $data ) {
		if ( ! $this->helper->is_enabled( 'enable_alternative_phone' ) ) {
			return;
		}

		$phone = isset( $_POST['billing_alternative_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_alternative_phone'] ) ) : '';

		if ( ! empty( $phone ) ) {
			update_post_meta( $order_id, '_billing_alternative_phone', $phone );
		}
	}

	/**
	 * Customize payment gateway title on checkout.
	 *
	 * @param string $title Gateway title.
	 * @param string $id    Gateway ID.
	 * @return string
	 */
	public function customize_gateway_title( $title, $id ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $title;
		}

		$custom_title = $this->helper->get_settings( 'stripe_gateway_title', __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' ) );

		$is_stripe_gateway = in_array( (string) $id, array( 'stripe', 'stripe_cc', 'stripe_upe', 'woocommerce_payments' ), true )
			|| false !== stripos( (string) $id, 'stripe' );

		$is_generic_title = ( 'Payment options' === trim( (string) $title ) || 'payment options' === strtolower( trim( (string) $title ) ) );

		if ( $is_stripe_gateway || $is_generic_title ) {
			return ! empty( $custom_title ) ? $custom_title : __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' );
		}

		return $title;
	}

	/**
	 * Override gateway title directly in available gateways list.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function customize_available_gateways( $gateways ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}

		if ( ! is_array( $gateways ) ) {
			return $gateways;
		}

		$custom_title = $this->helper->get_settings( 'stripe_gateway_title', __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' ) );
		if ( empty( $custom_title ) ) {
			$custom_title = __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' );
		}

		foreach ( $gateways as $id => $gateway ) {
			$is_stripe = in_array( (string) $id, array( 'stripe', 'stripe_cc', 'stripe_upe', 'woocommerce_payments' ), true )
				|| false !== stripos( (string) $id, 'stripe' );

			$is_generic = isset( $gateway->title ) && ( 'Payment options' === trim( $gateway->title ) || 'payment options' === strtolower( trim( $gateway->title ) ) );

			if ( $is_stripe || $is_generic ) {
				$gateway->title = $custom_title;
			}
		}

		return $gateways;
	}

	/**
	 * Override Stripe settings option directly.
	 *
	 * @param mixed $settings Option value.
	 * @return mixed
	 */
	public function override_stripe_option_settings( $settings ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $settings;
		}

		if ( is_array( $settings ) ) {
			$custom_title = $this->helper->get_settings( 'stripe_gateway_title', __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' ) );
			if ( ! empty( $custom_title ) ) {
				$settings['title'] = $custom_title;
			}
		}

		return $settings;
	}

	/**
	 * Filter gettext translation for 'Payment options' or Stripe strings.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public function filter_gettext_payment_options( $translation, $text, $domain ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $translation;
		}

		if ( 'Payment options' === trim( $text ) || 'Payment options' === trim( $translation ) ) {
			$custom_title = $this->helper->get_settings( 'stripe_gateway_title', __( 'Credit / Debit Card (Stripe)', 'kolkatafish-shop-customizer' ) );
			if ( ! empty( $custom_title ) ) {
				return $custom_title;
			}
		}

		return $translation;
	}
}
