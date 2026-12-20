<?php
/**
 * Ajax class.
 *
 * Handles all AJAX and REST API requests.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax
 */
class Ajax {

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
		add_action( 'wp_ajax_kolkatafish_verify_pincode', array( $this, 'ajax_verify_pincode' ) );
		add_action( 'wp_ajax_nopriv_kolkatafish_verify_pincode', array( $this, 'ajax_verify_pincode' ) );

		add_action( 'wp_ajax_kolkatafish_get_pincode_details', array( $this, 'ajax_get_pincode_details' ) );
		add_action( 'wp_ajax_nopriv_kolkatafish_get_pincode_details', array( $this, 'ajax_get_pincode_details' ) );
	}

	/**
	 * AJAX handler for verifying a pincode.
	 *
	 * @return void
	 */
	public function ajax_verify_pincode() {
		$this->verify_nonce();

		$pincode = isset( $_POST['pincode'] ) ? $this->helper->sanitize_pincode( wp_unslash( $_POST['pincode'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( empty( $pincode ) || ! $this->helper->validate_pincode( $pincode ) ) {
			wp_send_json_error( array(
				'message' => __( 'Please enter a valid pincode.', 'kolkatafish-shop-customizer' ),
			) );
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule ) {
			wp_send_json_error( array(
				'message' => $this->helper->get_settings( 'invalid_pincode_message' ),
			) );
		}

		if ( empty( $rule->is_serviceable ) ) {
			wp_send_json_error( array(
				'message' => $this->helper->get_settings( 'invalid_pincode_message' ),
			) );
		}

		$this->helper->set_session( 'pincode', $pincode );
		$this->helper->set_session( 'verified', 'yes' );
		$this->helper->set_session( 'serviceable', '1' );
		$this->helper->set_session( 'minimum_order', (float) $rule->minimum_order );

		wp_send_json_success( array(
			'pincode'       => $pincode,
			'serviceable'   => true,
			'minimum_order' => (float) $rule->minimum_order,
			'message'       => __( 'Delivery available for this pincode.', 'kolkatafish-shop-customizer' ),
		) );
	}

	/**
	 * AJAX handler for fetching pincode details.
	 *
	 * @return void
	 */
	public function ajax_get_pincode_details() {
		$this->verify_nonce();

		$pincode = isset( $_POST['pincode'] ) ? $this->helper->sanitize_pincode( wp_unslash( $_POST['pincode'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( empty( $pincode ) || ! $this->helper->validate_pincode( $pincode ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid pincode.', 'kolkatafish-shop-customizer' ),
			) );
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule ) {
			wp_send_json_error( array(
				'message' => __( 'Pincode not found.', 'kolkatafish-shop-customizer' ),
			) );
		}

		wp_send_json_success( array(
			'pincode'        => $rule->pincode,
			'is_serviceable' => (bool) $rule->is_serviceable,
			'minimum_order'  => (float) $rule->minimum_order,
			'status'         => $rule->status,
		) );
	}

	/**
	 * REST endpoint: Get pincode details.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function rest_get_pincode( $request ) {
		$pincode = $this->helper->sanitize_pincode( $request->get_param( 'pincode' ) );

		if ( ! $this->helper->validate_pincode( $pincode ) ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => __( 'Invalid pincode.', 'kolkatafish-shop-customizer' ),
			), 400 );
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => __( 'Pincode not found.', 'kolkatafish-shop-customizer' ),
			), 404 );
		}

		return new \WP_REST_Response( array(
			'success'        => true,
			'pincode'        => $rule->pincode,
			'is_serviceable' => (bool) $rule->is_serviceable,
			'minimum_order'  => (float) $rule->minimum_order,
		), 200 );
	}

	/**
	 * REST endpoint: Verify pincode.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function rest_verify_pincode( $request ) {
		$pincode = $this->helper->sanitize_pincode( $request->get_param( 'pincode' ) );

		if ( ! $this->helper->validate_pincode( $pincode ) ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => __( 'Please enter a valid pincode.', 'kolkatafish-shop-customizer' ),
			), 400 );
		}

		$rule = $this->database->get_by_pincode( $pincode );

		if ( ! $rule || empty( $rule->is_serviceable ) ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => $this->helper->get_settings( 'invalid_pincode_message' ),
			), 200 );
		}

		$this->helper->set_session( 'pincode', $pincode );
		$this->helper->set_session( 'verified', 'yes' );
		$this->helper->set_session( 'serviceable', '1' );
		$this->helper->set_session( 'minimum_order', (float) $rule->minimum_order );

		return new \WP_REST_Response( array(
			'success'       => true,
			'serviceable'   => true,
			'minimum_order' => (float) $rule->minimum_order,
			'message'       => __( 'Delivery available for this pincode.', 'kolkatafish-shop-customizer' ),
		), 200 );
	}

	/**
	 * Verify AJAX nonce.
	 *
	 * @return void
	 */
	private function verify_nonce() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'kolkatafish_sc_public_nonce' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Security check failed.', 'kolkatafish-shop-customizer' ),
			), 403 );
		}
	}
}
