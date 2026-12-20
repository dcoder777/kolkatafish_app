<?php
/**
 * Helper class.
 *
 * Utility functions used across the plugin.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Helper
 */
class Helper {

	/**
	 * Get plugin settings.
	 *
	 * @param string $key     Optional setting key.
	 * @param mixed  $default Optional default value.
	 * @return mixed
	 */
	public function get_settings( $key = '', $default = null ) {
		$settings = get_option( 'kolkatafish_sc_settings', array() );

		if ( ! empty( $key ) ) {
			if ( isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) {
				return $settings[ $key ];
			}
			return $default;
		}

		return $settings;
	}

	/**
	 * Check if a setting is enabled.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public function is_enabled( $key ) {
		return 'yes' === $this->get_settings( $key );
	}

	/**
	 * Sanitize pincode input.
	 *
	 * @param string $pincode Raw pincode.
	 * @return string
	 */
	public function sanitize_pincode( $pincode ) {
		return preg_replace( '/[^0-9]/', '', sanitize_text_field( $pincode ) );
	}

	/**
	 * Validate pincode format.
	 *
	 * @param string $pincode Pincode to validate.
	 * @return bool
	 */
	public function validate_pincode( $pincode ) {
		return (bool) preg_match( '/^\d{3,10}$/', $pincode );
	}

	/**
	 * Set WooCommerce session data.
	 *
	 * @param string $key   Session key.
	 * @param mixed  $value Session value.
	 * @return void
	 */
	public function set_session( $key, $value ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		WC()->session->set( 'kolkatafish_' . $key, $value );
	}

	/**
	 * Get WooCommerce session data.
	 *
	 * @param string $key Session key.
	 * @return mixed
	 */
	public function get_session( $key ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return null;
		}

		return WC()->session->get( 'kolkatafish_' . $key );
	}

	/**
	 * Get the verified pincode from session (server-side).
	 *
	 * @return string|null
	 */
	public function get_verified_pincode() {
		return $this->get_session( 'pincode' );
	}

	/**
	 * Get the minimum order from session.
	 *
	 * @return float
	 */
	public function get_session_minimum_order() {
		return (float) $this->get_session( 'minimum_order' );
	}

	/**
	 * Check if session has a serviceable pincode.
	 *
	 * @return bool
	 */
	public function is_session_serviceable() {
		return (bool) $this->get_session( 'serviceable' );
	}

	/**
	 * Determine shipping or billing pincode for an order.
	 *
	 * @param int $order_id Optional order ID.
	 * @return string|null
	 */
	public function get_checkout_pincode( $order_id = 0 ) {
		if ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return null;
			}

			$pincode = $order->get_shipping_postcode();
			if ( empty( $pincode ) ) {
				$pincode = $order->get_billing_postcode();
			}

			return $pincode;
		}

		if ( function_exists( 'WC' ) && WC()->customer ) {
			$pincode = WC()->customer->get_shipping_postcode();
			if ( empty( $pincode ) ) {
				$pincode = WC()->customer->get_billing_postcode();
			}
			return $pincode;
		}

		$pincode = $this->get_verified_pincode();

		return $pincode;
	}
}
