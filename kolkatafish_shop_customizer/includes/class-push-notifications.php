<?php
/**
 * Push Notifications class (Firebase Cloud Messaging HTTP v1).
 *
 * Handles FCM token registration, WP Admin broadcast notifications,
 * and automatic WooCommerce order status push alerts.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Push_Notifications
 */
class Push_Notifications {

	const OPTION_SETTINGS        = 'kolkatafish_sc_push_settings';
	const OPTION_LOG             = 'kolkatafish_sc_push_log';
	const OPTION_TOKENS          = 'kf_all_fcm_tokens';
	const META_LAST_STOCK_STATUS = '_kf_last_stock_status';

	/**
	 * Captured previous DB stock status per product ID during a save lifecycle.
	 *
	 * @var array<int, string>
	 */
	private $pending_prev_stock_status = array();

	/**
	 * Register WordPress & WooCommerce hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 10, 4 );
		add_action( 'woocommerce_before_product_object_save', array( $this, 'capture_previous_stock_status' ), 10, 1 );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'on_stock_status_changed' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'on_stock_status_changed' ), 10, 3 );
		add_action( 'woocommerce_product_set_stock', array( $this, 'on_stock_quantity_changed' ), 10, 1 );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'on_stock_quantity_changed' ), 10, 1 );
	}

	/**
	 * Register REST route to save device FCM tokens from the Flutter app.
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		register_rest_route( 'kolkatafish/v1', '/save-fcm-token', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_save_fcm_token' ),
			'permission_callback' => '__return_true',
		), false );
	}

	/**
	 * REST handler for /kolkatafish/v1/save-fcm-token.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function rest_save_fcm_token( \WP_REST_Request $request ) {
		$token   = sanitize_text_field( (string) $request->get_param( 'token' ) );
		$email   = sanitize_email( (string) $request->get_param( 'email' ) );
		$user_id = absint( $request->get_param( 'user_id' ) );

		if ( empty( $token ) ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => 'Token is required.',
			), 400 );
		}

		$all_tokens = get_option( self::OPTION_TOKENS, array() );
		if ( ! is_array( $all_tokens ) ) {
			$all_tokens = array();
		}
		if ( ! in_array( $token, $all_tokens, true ) ) {
			$all_tokens[] = $token;
			update_option( self::OPTION_TOKENS, array_slice( $all_tokens, -2000 ), false );
		}

		$user = $user_id > 0 ? get_user_by( 'id', $user_id ) : ( ! empty( $email ) ? get_user_by( 'email', $email ) : null );
		if ( $user ) {
			$user_tokens = get_user_meta( $user->ID, 'kf_fcm_tokens', true );
			if ( ! is_array( $user_tokens ) ) {
				$user_tokens = array();
			}
			if ( ! in_array( $token, $user_tokens, true ) ) {
				$user_tokens[] = $token;
				update_user_meta( $user->ID, 'kf_fcm_tokens', array_slice( $user_tokens, -10 ) );
			}
		}

		return new \WP_REST_Response( array(
			'success' => true,
			'message' => 'FCM token saved.',
		), 200 );
	}

	/**
	 * Get saved push notification settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$defaults = array(
			'service_account_json'        => '',
			'enable_order_status_push'    => 'yes',
			'enable_stock_push'           => 'yes',
			'stock_push_title'            => 'Back in Stock: {product_name}',
			'stock_push_body'             => '{product_name} is fresh and available now on KolkataFish! Order before it sells out.',
			'stock_push_cooldown_minutes' => 60,
		);
		$saved = get_option( self::OPTION_SETTINGS, array() );
		return is_array( $saved ) ? array_merge( $defaults, $saved ) : $defaults;
	}

	/**
	 * Parse and validate the stored Firebase Service Account JSON.
	 *
	 * @return array|null
	 */
	public function get_service_account() {
		$settings = $this->get_settings();
		$raw      = trim( (string) $settings['service_account_json'] );
		if ( empty( $raw ) ) {
			return null;
		}
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || empty( $decoded['project_id'] ) || empty( $decoded['client_email'] ) || empty( $decoded['private_key'] ) ) {
			return null;
		}
		return $decoded;
	}

	/**
	 * Send a broadcast push notification to a Firebase topic (e.g. "all").
	 *
	 * @param string $title Notification title.
	 * @param string $body  Notification body.
	 * @param string $topic Topic name.
	 * @param array  $data  Optional custom key/value data payload (strings).
	 * @return array{success:bool, message:string}
	 */
	public function send_broadcast( $title, $body, $topic = 'all', array $data = array() ) {
		$sa = $this->get_service_account();
		if ( ! $sa ) {
			return array(
				'success' => false,
				'message' => __( 'Firebase Service Account JSON is missing or invalid.', 'kolkatafish-shop-customizer' ),
			);
		}

		$access_token = $this->get_access_token( $sa );
		if ( is_wp_error( $access_token ) ) {
			return array(
				'success' => false,
				'message' => $access_token->get_error_message(),
			);
		}

		$endpoint = sprintf(
			'https://fcm.googleapis.com/v1/projects/%s/messages:send',
			rawurlencode( $sa['project_id'] )
		);

		$message = array(
			'topic'        => $topic,
			'notification' => array(
				'title' => $title,
				'body'  => $body,
			),
			'android'      => array(
				'priority'     => 'high',
				'notification' => array(
					'channel_id' => 'kolkatafish_notifications',
				),
			),
		);

		if ( ! empty( $data ) ) {
			$string_data = array();
			foreach ( $data as $key => $val ) {
				$string_data[ (string) $key ] = (string) $val;
			}
			$message['data'] = $string_data;
		}

		$payload = array(
			'message' => $message,
		);

		$response = wp_remote_post( $endpoint, array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $access_token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $payload ),
		) );

		if ( is_wp_error( $response ) ) {
			$this->append_log( $title, $body, 'Topic: ' . $topic, 'Failed: ' . $response->get_error_message() );
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			$this->append_log( $title, $body, 'Topic: ' . $topic, 'Sent' );
			return array(
				'success' => true,
				'message' => __( 'Push notification sent to all app users.', 'kolkatafish-shop-customizer' ),
			);
		}

		$err_body = wp_remote_retrieve_body( $response );
		$this->append_log( $title, $body, 'Topic: ' . $topic, 'Error (' . $code . ')' );
		return array(
			'success' => false,
			'message' => sprintf( 'FCM error (%d): %s', $code, $err_body ),
		);
	}

	/**
	 * Automatically notify a customer when their WooCommerce order status changes.
	 *
	 * @param int       $order_id   Order ID.
	 * @param string    $old_status Previous status.
	 * @param string    $new_status New status.
	 * @param \WC_Order $order      Order object.
	 * @return void
	 */
	public function on_order_status_changed( $order_id, $old_status, $new_status, $order ) {
		if ( $old_status === $new_status ) {
			return;
		}
		$settings = $this->get_settings();
		if ( 'yes' !== $settings['enable_order_status_push'] ) {
			return;
		}

		$sa = $this->get_service_account();
		if ( ! $sa || ! $order instanceof \WC_Order ) {
			return;
		}

		$user_id = $order->get_user_id();
		if ( ! $user_id && $order->get_billing_email() ) {
			$user = get_user_by( 'email', $order->get_billing_email() );
			if ( $user ) {
				$user_id = $user->ID;
			}
		}

		if ( ! $user_id ) {
			return;
		}

		$tokens = get_user_meta( $user_id, 'kf_fcm_tokens', true );
		if ( ! is_array( $tokens ) || empty( $tokens ) ) {
			return;
		}

		$access_token = $this->get_access_token( $sa );
		if ( is_wp_error( $access_token ) ) {
			return;
		}

		$status_label = function_exists( 'wc_get_order_status_name' )
			? wc_get_order_status_name( $new_status )
			: ucfirst( $new_status );

		$title = sprintf( 'Order #%s Update', $order->get_order_number() );
		$body  = sprintf( 'Your KolkataFish order #%s is now %s.', $order->get_order_number(), $status_label );

		$endpoint = sprintf(
			'https://fcm.googleapis.com/v1/projects/%s/messages:send',
			rawurlencode( $sa['project_id'] )
		);

		$sent_count = 0;
		foreach ( array_unique( $tokens ) as $token ) {
			$payload = array(
				'message' => array(
					'token'        => $token,
					'notification' => array(
						'title' => $title,
						'body'  => $body,
					),
					'android'      => array(
						'priority'     => 'high',
						'notification' => array(
							'channel_id' => 'kolkatafish_notifications',
						),
					),
				),
			);

			$res = wp_remote_post( $endpoint, array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			) );

			if ( ! is_wp_error( $res ) && wp_remote_retrieve_response_code( $res ) < 300 ) {
				$sent_count++;
			}
		}

		if ( $sent_count > 0 ) {
			$this->append_log( $title, $body, 'Order #' . $order->get_order_number(), 'Sent (' . $sent_count . ')' );
		}
	}

	/**
	 * Capture the persisted `_stock_status` before WooCommerce writes the save.
	 *
	 * This ensures existing products that were already `outofstock` before
	 * `_kf_last_stock_status` was introduced still trigger a notification on
	 * their first transition back to `instock`.
	 *
	 * @param \WC_Product $product Product or variation object.
	 * @return void
	 */
	public function capture_previous_stock_status( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$product_id = absint( $product->get_id() );
		if ( ! $product_id || isset( $this->pending_prev_stock_status[ $product_id ] ) ) {
			return;
		}
		$db_status = strtolower( sanitize_key( (string) get_post_meta( $product_id, '_stock_status', true ) ) );
		if ( '' !== $db_status ) {
			$this->pending_prev_stock_status[ $product_id ] = $db_status;
		}
	}

	/**
	 * Handle WooCommerce stock quantity updates (e.g. 0 -> positive).
	 *
	 * @param \WC_Product $product Product or variation object.
	 * @return void
	 */
	public function on_stock_quantity_changed( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$this->on_stock_status_changed( $product->get_id(), $product->get_stock_status(), $product );
	}

	/**
	 * Automatically broadcast a push alert when a product returns to stock.
	 *
	 * Fires only on an actual `outofstock` -> `instock` transition for published
	 * products, guarded by a configurable cooldown transient to avoid duplicates.
	 *
	 * @param int              $product_id   Product or variation ID.
	 * @param string           $stock_status New stock status.
	 * @param \WC_Product|null $product      Optional product object.
	 * @return void
	 */
	public function on_stock_status_changed( $product_id, $stock_status, $product = null ) {
		$product_id   = absint( $product_id );
		$stock_status = strtolower( sanitize_key( (string) $stock_status ) );
		if ( ! $product_id || empty( $stock_status ) ) {
			return;
		}

		$tracked_prev = strtolower( sanitize_key( (string) get_post_meta( $product_id, self::META_LAST_STOCK_STATUS, true ) ) );
		if ( isset( $this->pending_prev_stock_status[ $product_id ] ) ) {
			$prev_status = $this->pending_prev_stock_status[ $product_id ];
			unset( $this->pending_prev_stock_status[ $product_id ] );
		} else {
			$prev_status = $tracked_prev;
		}

		if ( $tracked_prev !== $stock_status ) {
			update_post_meta( $product_id, self::META_LAST_STOCK_STATUS, $stock_status );
		}

		// Only trigger on a real outofstock -> instock transition.
		if ( 'outofstock' !== $prev_status || 'instock' !== $stock_status ) {
			return;
		}

		$settings = $this->get_settings();
		if ( 'yes' !== $settings['enable_stock_push'] ) {
			return;
		}

		if ( ! $this->get_service_account() ) {
			return;
		}

		if ( ! $product instanceof \WC_Product && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
		}
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$notify_product    = $product;
		$target_product_id = $product->get_id();
		if ( $product->is_type( 'variation' ) && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent instanceof \WC_Product ) {
				$notify_product    = $parent;
				$target_product_id = $parent->get_id();
			}
		}

		if ( 'publish' !== get_post_status( $target_product_id ) ) {
			return;
		}

		$lock_key = 'kf_stock_push_lock_' . $target_product_id;
		if ( get_transient( $lock_key ) ) {
			return;
		}

		$cooldown_minutes = max( 1, absint( $settings['stock_push_cooldown_minutes'] ) );
		set_transient( $lock_key, 1, $cooldown_minutes * MINUTE_IN_SECONDS );

		$product_name = wp_strip_all_tags( $notify_product->get_name() );
		$title_tpl    = ! empty( $settings['stock_push_title'] ) ? $settings['stock_push_title'] : 'Back in Stock: {product_name}';
		$body_tpl     = ! empty( $settings['stock_push_body'] ) ? $settings['stock_push_body'] : '{product_name} is fresh and available now on KolkataFish! Order before it sells out.';

		$title = str_replace( '{product_name}', $product_name, $title_tpl );
		$body  = str_replace( '{product_name}', $product_name, $body_tpl );

		$this->send_broadcast(
			$title,
			$body,
			'all',
			array(
				'type'       => 'stock_available',
				'product_id' => (string) $target_product_id,
			)
		);
	}

	/**
	 * Exchange Firebase Service Account JWT for a short-lived Google OAuth2 access token.
	 *
	 * @param array $sa Service account JSON array.
	 * @return string|\WP_Error
	 */
	private function get_access_token( array $sa ) {
		$cache_key = 'kf_fcm_oauth_' . md5( $sa['client_email'] );
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		if ( ! function_exists( 'openssl_sign' ) ) {
			return new \WP_Error( 'no_openssl', __( 'PHP OpenSSL extension is required for FCM v1.', 'kolkatafish-shop-customizer' ) );
		}

		$now     = time();
		$header  = $this->base64url_encode( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$claims  = $this->base64url_encode( wp_json_encode( array(
			'iss'   => $sa['client_email'],
			'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
			'aud'   => 'https://oauth2.googleapis.com/token',
			'iat'   => $now,
			'exp'   => $now + 3600,
		) ) );

		$signing_input = $header . '.' . $claims;
		$signature     = '';
		$ok            = openssl_sign( $signing_input, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256 );
		if ( ! $ok ) {
			return new \WP_Error( 'sign_failed', __( 'Failed to sign JWT with Firebase private key.', 'kolkatafish-shop-customizer' ) );
		}

		$jwt = $signing_input . '.' . $this->base64url_encode( $signature );

		$res = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
			'timeout' => 15,
			'body'    => array(
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion'  => $jwt,
			),
		) );

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $data['access_token'] ) ) {
			return new \WP_Error( 'oauth_failed', __( 'Could not obtain Google OAuth2 token.', 'kolkatafish-shop-customizer' ) );
		}

		set_transient( $cache_key, $data['access_token'], 50 * MINUTE_IN_SECONDS );
		return $data['access_token'];
	}

	/**
	 * URL-safe Base64 encoding.
	 *
	 * @param string $data Input string.
	 * @return string
	 */
	private function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Append an entry to the recent push log (keeps last 25).
	 *
	 * @param string $title  Title.
	 * @param string $body   Message body.
	 * @param string $target Target label.
	 * @param string $status Status label.
	 * @return void
	 */
	private function append_log( $title, $body, $target, $status ) {
		$log = get_option( self::OPTION_LOG, array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}
		array_unshift( $log, array(
			'time'   => current_time( 'mysql' ),
			'title'  => $title,
			'body'   => $body,
			'target' => $target,
			'status' => $status,
		) );
		update_option( self::OPTION_LOG, array_slice( $log, 0, 25 ), false );
	}
}
