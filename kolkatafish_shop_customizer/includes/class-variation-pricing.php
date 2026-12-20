<?php

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

class Variation_Pricing {

	private $helper;

	private static $cart_prices = array();

	public function __construct( Helper $helper ) {
		$this->helper = $helper;
	}

	public function register_hooks() {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_product_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_fields' ) );

		add_action( 'woocommerce_before_calculate_totals', array( $this, 'recalculate_cart_prices' ), 9999, 1 );
		add_filter( 'woocommerce_product_get_price', array( $this, 'filter_product_price' ), 9999, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'display_weight_pricing' ), 9999, 2 );

		add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'output_live_price' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_script' ) );
	}

	private function is_globally_enabled() {
		return $this->helper->is_enabled( 'enable_weight_pricing' );
	}

	private function get_product_meta_id( $product ) {
		return $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	}

	public function add_product_fields() {
		global $post;

		$enabled   = get_post_meta( $post->ID, '_kolkatafish_enable_weight_pricing', true );
		$rate_500g = get_post_meta( $post->ID, '_kolkatafish_500g_rate', true );
		$rate_1kg  = get_post_meta( $post->ID, '_kolkatafish_1kg_rate', true );

		echo '<div class="options_group show_if_simple show_if_variable">';
		echo '<h4 style="padding-left: 12px;">' . esc_html__( 'Weight-Based Pricing', 'kolkatafish-shop-customizer' ) . '</h4>';

		woocommerce_wp_checkbox(
			array(
				'id'          => '_kolkatafish_enable_weight_pricing',
				'label'       => __( 'Enable Weight Pricing', 'kolkatafish-shop-customizer' ),
				'description' => __( 'Use 500g rate for qty 1, per-kg rate for qty 2+.', 'kolkatafish-shop-customizer' ),
				'value'       => $enabled,
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'                => '_kolkatafish_500g_rate',
				'label'             => __( '500g Rate', 'kolkatafish-shop-customizer' ),
				'description'       => __( 'Price when customer orders 1 quantity (500g).', 'kolkatafish-shop-customizer' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '0.01',
				),
				'value'             => $rate_500g,
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'                => '_kolkatafish_1kg_rate',
				'label'             => __( '1kg Rate', 'kolkatafish-shop-customizer' ),
				'description'       => __( 'Price per unit when customer orders 2+ quantity (per kg).', 'kolkatafish-shop-customizer' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '0.01',
				),
				'value'             => $rate_1kg,
			)
		);

		echo '</div>';
	}

	public function save_product_fields( $product_id ) {
		$enabled = isset( $_POST['_kolkatafish_enable_weight_pricing'] ) ? 'yes' : 'no';
		update_post_meta( $product_id, '_kolkatafish_enable_weight_pricing', $enabled );

		$rate_500g = isset( $_POST['_kolkatafish_500g_rate'] ) ? floatval( $_POST['_kolkatafish_500g_rate'] ) : 0;
		update_post_meta( $product_id, '_kolkatafish_500g_rate', $rate_500g );

		$rate_1kg = isset( $_POST['_kolkatafish_1kg_rate'] ) ? floatval( $_POST['_kolkatafish_1kg_rate'] ) : 0;
		update_post_meta( $product_id, '_kolkatafish_1kg_rate', $rate_1kg );
	}

	public function recalculate_cart_prices( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! $this->is_globally_enabled() ) {
			return;
		}

		self::$cart_prices = array();

		foreach ( $cart->get_cart() as $cart_item ) {
			$product_id = $cart_item['product_id'];

			if ( 'yes' !== get_post_meta( $product_id, '_kolkatafish_enable_weight_pricing', true ) ) {
				continue;
			}

			$qty       = $cart_item['quantity'];
			$rate_500g = (float) get_post_meta( $product_id, '_kolkatafish_500g_rate', true );
			$rate_1kg  = (float) get_post_meta( $product_id, '_kolkatafish_1kg_rate', true );

			if ( $rate_500g <= 0 && $rate_1kg <= 0 ) {
				continue;
			}

			$final_price = null;

			if ( 1 === $qty && $rate_500g > 0 ) {
				$final_price = $rate_500g;
			} elseif ( $qty >= 2 && $rate_1kg > 0 ) {
				$final_price = $rate_1kg;
			}

			if ( null !== $final_price ) {
				$cart_item['data']->set_price( $final_price );
				self::$cart_prices[ $product_id ] = $final_price;
			}
		}
	}

	public function filter_product_price( $price, $product ) {
		if ( ! $this->is_globally_enabled() ) {
			return $price;
		}

		if ( empty( self::$cart_prices ) ) {
			return $price;
		}

		$product_id = $this->get_product_meta_id( $product );

		if ( isset( self::$cart_prices[ $product_id ] ) ) {
			return self::$cart_prices[ $product_id ];
		}

		return $price;
	}

	public function display_weight_pricing( $price_html, $product ) {
		if ( ! $this->is_globally_enabled() ) {
			return $price_html;
		}

		$check_id = $this->get_product_meta_id( $product );

		if ( 'yes' !== get_post_meta( $check_id, '_kolkatafish_enable_weight_pricing', true ) ) {
			return $price_html;
		}

		$rate_500g = (float) get_post_meta( $check_id, '_kolkatafish_500g_rate', true );
		$rate_1kg  = (float) get_post_meta( $check_id, '_kolkatafish_1kg_rate', true );

		if ( $rate_500g <= 0 && $rate_1kg <= 0 ) {
			return $price_html;
		}

		$html = '<span class="kolkatafish-weight-price"';
		$html .= ' data-rate-500g="' . esc_attr( (string) $rate_500g ) . '"';
		$html .= ' data-rate-1kg="' . esc_attr( (string) $rate_1kg ) . '"';
		$html .= '>';

		if ( $rate_500g > 0 ) {
			$html .= wc_price( $rate_500g ) . ' <small>' . esc_html__( '/500g', 'kolkatafish-shop-customizer' ) . '</small>';
		}

		if ( $rate_1kg > 0 ) {
			if ( $rate_500g > 0 ) {
				$html .= ' | ';
			}
			$html .= wc_price( $rate_1kg ) . ' <small>' . esc_html__( '/kg', 'kolkatafish-shop-customizer' ) . '</small>';
		}

		$html .= '</span>';

		return $html;
	}

	public function output_live_price() {
		if ( ! $this->is_globally_enabled() ) {
			return;
		}

		global $product;
		if ( ! $product ) {
			return;
		}

		$check_id = $this->get_product_meta_id( $product );
		if ( 'yes' !== get_post_meta( $check_id, '_kolkatafish_enable_weight_pricing', true ) ) {
			return;
		}

		$rate_500g = (float) get_post_meta( $check_id, '_kolkatafish_500g_rate', true );
		$rate_1kg  = (float) get_post_meta( $check_id, '_kolkatafish_1kg_rate', true );

		if ( $rate_500g <= 0 && $rate_1kg <= 0 ) {
			return;
		}

		$price_500g = wc_price( $rate_500g );
		$price_1kg  = wc_price( $rate_1kg );
		$symbol     = get_woocommerce_currency_symbol();

		echo '<style>.woocommerce div.product p.price,.woocommerce div.product .price,.single-product .summary .price,.entry-summary .price{display:none!important}</style>';

		echo '<div class="kolkatafish-live-price" style="margin:0 0 15px 0;padding:12px 16px;background:#f8f9fa;border:1px solid #e0e0e0;border-radius:6px;display:inline-block;min-width:200px;">';
		echo '<div class="kolkatafish-live-price-rates" style="font-size:14px;color:#666;margin-bottom:6px;">';
		if ( $rate_500g > 0 ) {
			echo wp_kses_post( $price_500g ) . ' <small>/500g</small>';
		}
		if ( $rate_1kg > 0 ) {
			if ( $rate_500g > 0 ) {
				echo ' | ';
			}
			echo wp_kses_post( $price_1kg ) . ' <small>/kg</small>';
		}
		echo '</div>';
		echo '<div class="kolkatafish-live-price-total" style="font-size:22px;font-weight:700;color:#d32f2f;" ';
		echo 'data-rate-500g="' . esc_attr( (string) $rate_500g ) . '" ';
		echo 'data-rate-1kg="' . esc_attr( (string) $rate_1kg ) . '" ';
		echo 'data-symbol="' . esc_attr( $symbol ) . '" ';
		echo 'data-price-500g="' . esc_attr( wp_strip_all_tags( $price_500g ) ) . '" ';
		echo 'data-price-1kg="' . esc_attr( wp_strip_all_tags( $price_1kg ) ) . '">';
		echo wp_kses_post( $price_500g );
		echo ' <small style="font-size:14px;font-weight:400;color:#888;">/500g</small>';
		echo '</div>';
		echo '</div>';

		echo '<script>
(function() {
	var totalEl = document.querySelector(".kolkatafish-live-price-total");
	if (!totalEl) return;
	var rate500g = parseFloat(totalEl.getAttribute("data-rate-500g")) || 0;
	var rate1kg  = parseFloat(totalEl.getAttribute("data-rate-1kg")) || 0;
	if (rate500g <= 0 && rate1kg <= 0) return;
	var symbol = totalEl.getAttribute("data-symbol") || "\u20B9";
	var price500g = totalEl.getAttribute("data-price-500g") || "";
	var price1kg  = totalEl.getAttribute("data-price-1kg") || "";
	var lastQty = 0;

	function getQty() {
		var inp = document.querySelector(".quantity .qty, .cart .qty, input[name=\'quantity\'], .input-text.qty, form.cart input[type=\'number\']");
		return inp ? parseInt(inp.value, 10) || 1 : 1;
	}

	function formatPrice(amount) {
		var parts = amount.toFixed(2).split(".");
		var intPart = parts[0];
		var lastThree = intPart.substring(intPart.length - 3);
		var otherNumbers = intPart.substring(0, intPart.length - 3);
		if (otherNumbers !== "") lastThree = "," + lastThree;
		var formattedInt = otherNumbers.replace(/\\B(?=(\\d{2})+(?!\\d))/g, ",") + lastThree;
		return symbol + formattedInt + "." + parts[1];
	}

	function update() {
		var qty = getQty();
		lastQty = qty;
		if (qty === 1 && rate500g > 0) {
			totalEl.innerHTML = price500g + " <small style=\"font-size:14px;font-weight:400;color:#888;\">/500g</small>";
		} else if (qty >= 2 && rate1kg > 0) {
			var total = qty * rate1kg;
			totalEl.innerHTML = formatPrice(total) + " <small style=\"font-size:14px;font-weight:400;color:#888;\">(" + qty + " \u00d7 " + price1kg + "/kg)</small>";
		}
	}

	update();

	var qtyInput = document.querySelector(".quantity .qty, .cart .qty, input[name=\'quantity\'], .input-text.qty, form.cart input[type=\'number\']");
	if (qtyInput) {
		qtyInput.addEventListener("change", update);
		qtyInput.addEventListener("input", update);
	}

	lastQty = getQty();
	setInterval(function() {
		var currentQty = getQty();
		if (currentQty !== lastQty) {
			update();
		}
	}, 200);
})();
</script>';
	}

	public function enqueue_frontend_script() {
		if ( ! $this->is_globally_enabled() ) {
			return;
		}

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$rates = array(
			'rate500g'  => 0,
			'rate1kg'   => 0,
			'price500g' => '',
			'price1kg'  => '',
		);

		$product_id = 0;
		$queried_id = get_queried_object_id();
		if ( $queried_id ) {
			$product = wc_get_product( $queried_id );
			if ( $product ) {
				$product_id = $this->get_product_meta_id( $product );
				if ( 'yes' === get_post_meta( $product_id, '_kolkatafish_enable_weight_pricing', true ) ) {
					$rate_500g = (float) get_post_meta( $product_id, '_kolkatafish_500g_rate', true );
					$rate_1kg  = (float) get_post_meta( $product_id, '_kolkatafish_1kg_rate', true );
					$rates     = array(
						'rate500g'   => $rate_500g,
						'rate1kg'    => $rate_1kg,
						'price500g'  => wp_strip_all_tags( wc_price( $rate_500g ) ),
						'price1kg'   => wp_strip_all_tags( wc_price( $rate_1kg ) ),
						'productId'  => $product_id,
					);
				}
			}
		}

		if ( empty( $rates['rate500g'] ) && empty( $rates['rate1kg'] ) ) {
			return;
		}

		wp_enqueue_script(
			'kolkatafish-sc-weight-pricing',
			KOLKATAFISH_SC_URL . 'public/js/weight-pricing.js',
			array(),
			KOLKATAFISH_SC_VERSION,
			true
		);

		wp_localize_script(
			'kolkatafish-sc-weight-pricing',
			'kolkatafishWeightPricing',
			$rates
		);
	}
}
