<?php

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

class Delivery_Slots {

	private $helper;

	public function __construct( Helper $helper ) {
		$this->helper = $helper;
	}

	public function register_hooks() {
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_slot_restriction_notice' ) );
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'display_delivery_fields' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_delivery_fields' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_delivery_meta' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_admin_order_meta' ), 10, 1 );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'add_to_emails' ), 10, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_on_thank_you' ), 10, 1 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_script' ) );

		add_action( 'wp_ajax_kolkatafish_get_delivery_slots', array( $this, 'ajax_get_available_slots' ) );
		add_action( 'wp_ajax_nopriv_kolkatafish_get_delivery_slots', array( $this, 'ajax_get_available_slots' ) );

		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_field' ) );

		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways_for_delivery_slot' ), 20, 1 );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'update_session_delivery_slot' ) );

		// Add Delivery Slot column to WooCommerce Orders list table (supports both legacy CPT and HPOS).
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_order_column_content' ), 20, 2 );
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos_order_column_content' ), 20, 2 );

		// Display available slots on product details page right after product title.
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_available_slots' ), 6 );

		// Display available slots on product loop cards right under the product image.
		add_action( 'woocommerce_shop_loop_item_title', array( $this, 'display_loop_product_available_slots' ), 5 );

		// Also display available slots on Avada / Fusion Builder Post Cards (e.g. Home page).
		add_filter( 'do_shortcode_tag', array( $this, 'inject_slots_into_avada_post_card' ), 10, 4 );
		add_action( 'wp_footer', array( $this, 'render_avada_post_card_slots_script' ), 99 );

		// REST endpoint returning per-product availability slots for the mobile app.
		add_action( 'rest_api_init', array( $this, 'register_product_slots_rest_route' ) );
	}

	public function enqueue_frontend_script() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		$timezone     = new \DateTimeZone( 'Asia/Kolkata' );
		$now          = new \DateTime( 'now', $timezone );
		$current_hour = (int) $now->format( 'H' );
		$min_date     = $current_hour < 17 ? 0 : 1;
		$today_str    = $now->format( 'd/m/Y' );
		$tomorrow_str = ( clone $now )->modify( '+1 day' )->format( 'd/m/Y' );

		wp_enqueue_script(
			'kolkatafish-sc-delivery-slots',
			KOLKATAFISH_SC_URL . 'public/js/delivery-slots.js',
			array( 'jquery', 'jquery-ui-datepicker' ),
			KOLKATAFISH_SC_VERSION,
			true
		);

		wp_localize_script(
			'kolkatafish-sc-delivery-slots',
			'kolkatafishSCSlots',
			array(
				'ajax_url'     => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'kolkatafish_sc_public_nonce' ),
				'min_date'     => $min_date,
				'default_date' => $min_date === 0 ? $today_str : $tomorrow_str,
			)
		);

		wp_enqueue_style(
			'jquery-ui',
			'https://code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css',
			array(),
			'1.13.2'
		);
	}

	public function display_slot_restriction_notice() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$slot_labels = array(
			'morning_only' => '9:00am - 12:00pm',
			'evening_only' => '12:00pm - 4:00pm',
			'night_only'   => '5:00pm - 8:00pm',
		);

		$restricted = array();

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id   = $cart_item['product_id'];
			$product_name = get_the_title( $product_id );

			$availability = get_post_meta( $product_id, '_availability_slot', true );
			$restriction  = get_post_meta( $product_id, '_same_day_restriction', true );

			$slot = '';
			if ( ! empty( $availability ) ) {
				$avail_arr = is_array( $availability ) ? $availability : array( $availability );
				$labels = array();
				foreach ( $avail_arr as $val ) {
					if ( isset( $slot_labels[ $val ] ) ) {
						$labels[] = $slot_labels[ $val ];
					}
				}
				if ( ! empty( $labels ) ) {
					$slot = implode( ', ', $labels );
				}
			} elseif ( 'morning_only' === $restriction ) {
				$slot = $slot_labels['morning_only'];
			}

			if ( ! empty( $slot ) ) {
				$restricted[ $product_name ] = $slot;
			}
		}

		if ( ! empty( $restricted ) ) {
			echo '<div style="background:#fff8e1;border-left:4px solid #f9a825;padding:12px 16px;margin-bottom:20px;border-radius:4px;">';
			echo '<p style="margin:0 0 6px;font-size:14px;"><strong style="color:#e65100;">&#9888; ' . esc_html__( 'Delivery Slot Restriction', 'kolkatafish-shop-customizer' ) . '</strong></p>';
			echo '<p style="margin:0 0 4px;font-size:13px;color:#333;">' . esc_html__( 'The following products in your cart are available only in a specific delivery slot:', 'kolkatafish-shop-customizer' ) . '</p>';
			echo '<ul style="margin:8px 0 0;padding-left:20px;font-size:13px;color:#333;">';
			foreach ( $restricted as $name => $slot ) {
				echo '<li><strong>' . esc_html( $name ) . '</strong> &mdash; ' . esc_html( $slot ) . '</li>';
			}
			echo '</ul>';
			echo '</div>';
		}
	}

	public function display_delivery_fields() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$saved_date = '';
		$saved_slot = '';

		if ( function_exists( 'WC' ) && WC()->session ) {
			$saved_date = (string) WC()->session->get( 'chosen_delivery_date' );
			$saved_slot = (string) WC()->session->get( 'chosen_delivery_slot' );
		}

		if ( empty( $saved_date ) && isset( $_POST['add_delivery_date'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$saved_date = sanitize_text_field( wp_unslash( $_POST['add_delivery_date'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		if ( empty( $saved_slot ) && isset( $_POST['add_delivery_time'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$saved_slot = sanitize_text_field( wp_unslash( $_POST['add_delivery_time'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		?>
		<p class="form-row del-box">
			<label><?php esc_html_e( 'Delivery Date', 'kolkatafish-shop-customizer' ); ?> <abbr class="required">*</abbr></label>
			<input type="text" name="add_delivery_date" class="add_delivery_date" value="<?php echo esc_attr( $saved_date ); ?>" placeholder="<?php esc_attr_e( 'Select Date', 'kolkatafish-shop-customizer' ); ?>" required readonly>
		</p>

		<p class="form-row del-box">
			<label><?php esc_html_e( 'Delivery Slot', 'kolkatafish-shop-customizer' ); ?> <abbr class="required">*</abbr></label>
			<select name="add_delivery_time" id="add_delivery_time_custom" data-selected="<?php echo esc_attr( $saved_slot ); ?>" style="width:100%;">
				<option value=""><?php esc_html_e( '--SELECT--', 'kolkatafish-shop-customizer' ); ?></option>
				<?php if ( ! empty( $saved_slot ) ) : ?>
					<option value="<?php echo esc_attr( $saved_slot ); ?>" selected="selected"><?php echo esc_html( $saved_slot ); ?></option>
				<?php endif; ?>
			</select>
		</p>
		<?php
	}

	public function ajax_get_available_slots() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Delivery slots are disabled.', 'kolkatafish-shop-customizer' ) ) );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'kolkatafish_sc_public_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'kolkatafish-shop-customizer' ) ) );
		}

		$date    = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$pincode = isset( $_POST['pincode'] ) ? sanitize_text_field( wp_unslash( $_POST['pincode'] ) ) : '';
		if ( empty( $date ) ) {
			wp_send_json_error( array( 'message' => __( 'No date provided.', 'kolkatafish-shop-customizer' ) ) );
		}

		$slots = $this->calculate_available_slots( $date, $pincode );

		wp_send_json_success( array( 'slots' => $slots ) );
	}

	private function get_allowed_pincodes_for_slot_5_8() {
		$raw = $this->helper->get_settings( 'slot_5_8_pincodes' );
		if ( empty( $raw ) ) {
			return array();
		}
		$pins = array_map( 'trim', explode( ',', $raw ) );
		return array_values( array_filter( $pins ) );
	}

	private function is_pincode_allowed_for_slot_5_8( $pincode = '' ) {
		$allowed = $this->get_allowed_pincodes_for_slot_5_8();
		if ( empty( $allowed ) ) {
			return true;
		}

		$clean_pincode = preg_replace( '/[^0-9]/', '', (string) $pincode );
		if ( empty( $clean_pincode ) ) {
			return false;
		}

		$clean_allowed = array_map( function( $pin ) {
			return preg_replace( '/[^0-9]/', '', (string) $pin );
		}, $allowed );

		return in_array( $clean_pincode, $clean_allowed, true );
	}

	private function calculate_available_slots( $date, $pincode = '' ) {
		$timezone     = new \DateTimeZone( 'Asia/Kolkata' );
		$now          = new \DateTime( 'now', $timezone );
		$today        = $now->format( 'd/m/Y' );
		$current_hour = (int) $now->format( 'H' );

		$allow_9_12 = true;
		$allow_12_4 = true;
		$allow_5_8  = true;

		if ( ! empty( WC()->cart->get_cart() ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$product_id  = $cart_item['product_id'];
				$restriction = get_post_meta( $product_id, '_same_day_restriction', true );
				if ( 'morning_only' === $restriction ) {
					$allow_12_4 = false;
					$allow_5_8  = false;
				}

				$availability = get_post_meta( $product_id, '_availability_slot', true );
				if ( ! empty( $availability ) ) {
					$avail_arr = is_array( $availability ) ? $availability : array( $availability );
					if ( ! in_array( 'morning_only', $avail_arr, true ) ) {
						$allow_9_12 = false;
					}
					if ( ! in_array( 'evening_only', $avail_arr, true ) ) {
						$allow_12_4 = false;
					}
					if ( ! in_array( 'night_only', $avail_arr, true ) ) {
						$allow_5_8 = false;
					}
				}
			}
		}

		if ( ! empty( $pincode ) && ! $this->is_pincode_allowed_for_slot_5_8( $pincode ) ) {
			$allow_5_8 = false;
		}

		$slots = array();

		if ( $date === $today ) {
			if ( $current_hour < 9 ) {
				if ( $allow_9_12 && $this->is_slot_enabled( 'enable_slot_9_12' ) ) {
					$slots[] = array(
						'value'    => '9:00am - 12:00pm',
						'label'    => '9:00am - 12:00pm',
						'disabled' => false,
					);
				}
				if ( $allow_12_4 && $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
					$slots[] = array(
						'value'    => '12:00pm - 4:00pm',
						'label'    => '12:00pm - 4:00pm',
						'disabled' => false,
					);
				}
			} elseif ( $current_hour >= 9 && $current_hour < 12 ) {
				if ( $allow_12_4 && $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
					$slots[] = array(
						'value'    => '12:00pm - 4:00pm',
						'label'    => '12:00pm - 4:00pm',
						'disabled' => false,
					);
				}
			}

			if ( $current_hour < 17 && $allow_5_8 && $this->is_slot_enabled( 'enable_slot_5_8' ) ) {
				$slots[] = array(
					'value'    => '5:00pm - 8:00pm',
					'label'    => '5:00pm - 8:00pm',
					'disabled' => false,
				);
			}

			if ( empty( $slots ) ) {
				$slots[] = array(
					'value'    => '',
					'label'    => __( 'No slot available for today', 'kolkatafish-shop-customizer' ),
					'disabled' => true,
				);
			}
		} else {
			if ( $allow_9_12 && $this->is_slot_enabled( 'enable_slot_9_12' ) ) {
				$slots[] = array(
					'value'    => '9:00am - 12:00pm',
					'label'    => '9:00am - 12:00pm',
					'disabled' => false,
				);
			}
			if ( $allow_12_4 && $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
				$slots[] = array(
					'value'    => '12:00pm - 4:00pm',
					'label'    => '12:00pm - 4:00pm',
					'disabled' => false,
				);
			}
			if ( $allow_5_8 && $this->is_slot_enabled( 'enable_slot_5_8' ) ) {
				$slots[] = array(
					'value'    => '5:00pm - 8:00pm',
					'label'    => '5:00pm - 8:00pm',
					'disabled' => false,
				);
			}
		}

		return $slots;
	}

	public static function get_reserved_quantity( $delivery_date, $delivery_slot, $product_id = 0 ) {
		global $wpdb;

		if ( empty( $delivery_date ) || empty( $delivery_slot ) ) {
			return 0;
		}

		$statuses         = array( 'wc-processing', 'wc-on-hold', 'wc-completed' );
		$status_placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		$sql = "
			SELECT SUM( item_meta.meta_value + 0 ) AS total_qty
			FROM {$wpdb->posts} AS p
			INNER JOIN {$wpdb->prefix}woocommerce_order_items AS oi ON p.ID = oi.order_id AND oi.order_item_type = 'line_item'
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS item_meta ON oi.order_item_id = item_meta.order_item_id AND item_meta.meta_key = '_qty'
			WHERE p.post_type = 'shop_order'
			AND p.post_status IN ({$status_placeholders})
			AND EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm
				WHERE pm.post_id = p.ID
				AND pm.meta_key = '_delivery_date'
				AND pm.meta_value = %s
			)
			AND EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2
				WHERE pm2.post_id = p.ID
				AND pm2.meta_key = '_delivery_time'
				AND pm2.meta_value = %s
			)
		";

		$query_args = array_merge( $statuses, array( $delivery_date, $delivery_slot ) );

		if ( $product_id > 0 ) {
			$sql .= " AND EXISTS (
				SELECT 1 FROM {$wpdb->prefix}woocommerce_order_itemmeta pid_meta
				WHERE pid_meta.order_item_id = oi.order_item_id
				AND pid_meta.meta_key = '_product_id'
				AND pid_meta.meta_value = %d
			)";
			$query_args[] = $product_id;
		}

		$prepared = $wpdb->prepare( $sql, $query_args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$result   = $wpdb->get_var( $prepared ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return (int) $result;
	}

	public function validate_delivery_fields() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$delivery_date = isset( $_POST['add_delivery_date'] ) ? sanitize_text_field( wp_unslash( $_POST['add_delivery_date'] ) ) : '';
		$delivery_slot = isset( $_POST['add_delivery_time'] ) ? sanitize_text_field( wp_unslash( $_POST['add_delivery_time'] ) ) : '';

		if ( empty( $delivery_date ) && function_exists( 'WC' ) && WC()->session ) {
			$delivery_date = (string) WC()->session->get( 'chosen_delivery_date' );
			if ( ! empty( $delivery_date ) ) {
				$_POST['add_delivery_date'] = $delivery_date;
			}
		}

		if ( empty( $delivery_slot ) && function_exists( 'WC' ) && WC()->session ) {
			$delivery_slot = (string) WC()->session->get( 'chosen_delivery_slot' );
			if ( ! empty( $delivery_slot ) ) {
				$_POST['add_delivery_time'] = $delivery_slot;
			}
		}

		if ( empty( $delivery_date ) ) {
			wc_add_notice( __( 'Delivery Date is a required field.', 'kolkatafish-shop-customizer' ), 'error' );
			return;
		}

		if ( empty( $delivery_slot ) ) {
			wc_add_notice( __( 'Please select a delivery slot.', 'kolkatafish-shop-customizer' ), 'error' );
			return;
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'chosen_delivery_date', $delivery_date );
			WC()->session->set( 'chosen_delivery_slot', $delivery_slot );
		}

		$timezone     = new \DateTimeZone( 'Asia/Kolkata' );
		$now          = new \DateTime( 'now', $timezone );
		$today        = $now->format( 'd/m/Y' );
		$current_hour = (int) $now->format( 'H' );

		$input_date = \DateTime::createFromFormat( 'd/m/Y', $delivery_date, $timezone );
		if ( ! $input_date ) {
			wc_add_notice( __( 'Invalid Delivery Date format.', 'kolkatafish-shop-customizer' ), 'error' );
			return;
		}

		$now_date = clone $now;
		$now_date->setTime( 0, 0, 0 );
		$input_date->setTime( 0, 0, 0 );

		if ( $input_date < $now_date ) {
			wc_add_notice( __( 'Delivery Date cannot be in the past.', 'kolkatafish-shop-customizer' ), 'error' );
			return;
		}

		$slot_keys = array(
			'9:00am - 12:00pm'  => 'enable_slot_9_12',
			'12:00pm - 4:00pm'  => 'enable_slot_12_4',
			'5:00pm - 8:00pm'   => 'enable_slot_5_8',
		);

		if ( isset( $slot_keys[ $delivery_slot ] ) && ! $this->is_slot_enabled( $slot_keys[ $delivery_slot ] ) ) {
			wc_add_notice(
				sprintf(
				/* translators: %s: delivery slot name */
					__( 'The %s delivery slot is currently disabled.', 'kolkatafish-shop-customizer' ),
					$delivery_slot
				),
				'error'
			);
			return;
		}

		$payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : '';
		if ( 'cod' === $payment_method && $this->is_cod_disabled_for_slot( $delivery_slot ) ) {
			wc_add_notice(
				sprintf(
				/* translators: %s: delivery slot name */
					__( 'Cash on Delivery (COD) is not available for the %s delivery slot. Please choose an online payment method.', 'kolkatafish-shop-customizer' ),
					$delivery_slot
				),
				'error'
			);
			return;
		}

		if ( '5:00pm - 8:00pm' === $delivery_slot ) {
			$checkout_pincode = '';
			if ( ! empty( $_POST['shipping_postcode'] ) ) {
				$checkout_pincode = sanitize_text_field( wp_unslash( $_POST['shipping_postcode'] ) );
			} elseif ( ! empty( $_POST['billing_postcode'] ) ) {
				$checkout_pincode = sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) );
			} else {
				$checkout_pincode = (string) $this->helper->get_checkout_pincode();
			}

			if ( ! $this->is_pincode_allowed_for_slot_5_8( $checkout_pincode ) ) {
				$allowed_pins = $this->get_allowed_pincodes_for_slot_5_8();
				wc_add_notice(
					sprintf(
						/* translators: %s: comma-separated pincodes */
						__( '5:00pm - 8:00pm delivery slot is available only for pincode(s): %s.', 'kolkatafish-shop-customizer' ),
						implode( ', ', $allowed_pins )
					),
					'error'
				);
				return;
			}
		}

		$morning_restricted_products = array();
		$evening_restricted_products = array();
		$night_restricted_products   = array();

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id  = $cart_item['product_id'];
			$product_name = get_the_title( $product_id );
			$restriction = get_post_meta( $product_id, '_same_day_restriction', true );

			if ( 'morning_only' === $restriction ) {
				$morning_restricted_products[] = $product_name;
			}

			$availability = get_post_meta( $product_id, '_availability_slot', true );
			if ( ! empty( $availability ) ) {
				$avail_arr = is_array( $availability ) ? $availability : array( $availability );
				if ( ! in_array( 'morning_only', $avail_arr, true ) && '9:00am - 12:00pm' === $delivery_slot ) {
					$morning_restricted_products[] = $product_name;
				}
				if ( ! in_array( 'evening_only', $avail_arr, true ) && '12:00pm - 4:00pm' === $delivery_slot ) {
					$evening_restricted_products[] = $product_name;
				}
				if ( ! in_array( 'night_only', $avail_arr, true ) && '5:00pm - 8:00pm' === $delivery_slot ) {
					$night_restricted_products[] = $product_name;
				}
			}
		}

		if ( ! empty( $morning_restricted_products ) ) {
			wc_add_notice(
				implode( ', ', array_unique( $morning_restricted_products ) ) . ' ' . __( 'are not available for morning (9:00am - 12:00pm) slot delivery.', 'kolkatafish-shop-customizer' ),
				'error'
			);
			return;
		}

		if ( ! empty( $evening_restricted_products ) ) {
			wc_add_notice(
				implode( ', ', array_unique( $evening_restricted_products ) ) . ' ' . __( 'are not available for 12:00pm - 4:00pm slot delivery.', 'kolkatafish-shop-customizer' ),
				'error'
			);
			return;
		}

		if ( ! empty( $night_restricted_products ) ) {
			wc_add_notice(
				implode( ', ', array_unique( $night_restricted_products ) ) . ' ' . __( 'are not available for 5:00pm - 8:00pm slot delivery.', 'kolkatafish-shop-customizer' ),
				'error'
			);
			return;
		}

		if ( $delivery_date === $today ) {
			if ( $current_hour >= 9 && '9:00am - 12:00pm' === $delivery_slot ) {
				wc_add_notice(
					__( 'Morning delivery slot is already closed for today.', 'kolkatafish-shop-customizer' ),
					'error'
				);
				return;
			}

			if ( $current_hour >= 12 && '12:00pm - 4:00pm' === $delivery_slot ) {
				wc_add_notice(
					__( 'Afternoon delivery slot is already closed for today.', 'kolkatafish-shop-customizer' ),
					'error'
				);
				return;
			}

			if ( $current_hour >= 17 && '5:00pm - 8:00pm' === $delivery_slot ) {
				wc_add_notice(
					__( 'Evening (5:00pm - 8:00pm) delivery slot is already closed for today.', 'kolkatafish-shop-customizer' ),
					'error'
				);
				return;
			}

			if ( '5:00pm - 8:00pm' === $delivery_slot ) {
				$limit_exceeded = false;

				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$product_id = $cart_item['product_id'];
					$limit      = (int) get_post_meta( $product_id, '_same_day_5pm_8pm_limit', true );

					if ( $limit <= 0 ) {
						continue;
					}

					$reserved  = self::get_reserved_quantity( $delivery_date, $delivery_slot, $product_id );
					$cart_qty  = (int) $cart_item['quantity'];
					$total     = $reserved + $cart_qty;

					if ( $total > $limit ) {
						$remaining       = $limit - $reserved;
						$product_title   = get_the_title( $product_id );
						wc_add_notice(
							sprintf(
							/* translators: 1: product title, 2: remaining item count */
								__( 'Only %2$d item(s) of %1$s are available for today\'s 5:00pm - 8:00pm delivery slot.', 'kolkatafish-shop-customizer' ),
								$product_title,
								max( 0, $remaining )
							),
							'error'
						);
						$limit_exceeded = true;
					}
				}

				if ( $limit_exceeded ) {
					return;
				}
			}
		}
	}

	public function save_delivery_meta( $order_id, $data ) {
		$delivery_date = isset( $_POST['add_delivery_date'] ) ? sanitize_text_field( wp_unslash( $_POST['add_delivery_date'] ) ) : '';
		$delivery_time = isset( $_POST['add_delivery_time'] ) ? sanitize_text_field( wp_unslash( $_POST['add_delivery_time'] ) ) : '';

		if ( empty( $delivery_date ) && function_exists( 'WC' ) && WC()->session ) {
			$delivery_date = (string) WC()->session->get( 'chosen_delivery_date' );
		}

		if ( empty( $delivery_time ) && function_exists( 'WC' ) && WC()->session ) {
			$delivery_time = (string) WC()->session->get( 'chosen_delivery_slot' );
		}

		if ( ! empty( $delivery_date ) ) {
			update_post_meta( $order_id, '_delivery_date', $delivery_date );
		}

		if ( ! empty( $delivery_time ) ) {
			update_post_meta( $order_id, '_delivery_time', $delivery_time );
		}
	}

	public function display_admin_order_meta( $order ) {
		$delivery_date = get_post_meta( $order->get_id(), '_delivery_date', true );
		$delivery_time = get_post_meta( $order->get_id(), '_delivery_time', true );

		if ( ! empty( $delivery_date ) ) {
			echo '<p><strong>' . esc_html__( 'Delivery Date:', 'kolkatafish-shop-customizer' ) . '</strong> ' . esc_html( $delivery_date ) . '</p>';
		}

		if ( ! empty( $delivery_time ) ) {
			echo '<p><strong>' . esc_html__( 'Delivery Slot:', 'kolkatafish-shop-customizer' ) . '</strong> ' . esc_html( $delivery_time ) . '</p>';
		}
	}

	public function add_to_emails( $fields, $sent_to_admin, $order ) {
		$order_id      = $order->get_id();
		$delivery_date = get_post_meta( $order_id, '_delivery_date', true );

		if ( ! empty( $delivery_date ) ) {
			$delivery_time = get_post_meta( $order_id, '_delivery_time', true );

			$fields['Delivery Date'] = array(
				'label' => __( 'Delivery Date', 'kolkatafish-shop-customizer' ),
				'value' => $delivery_date,
			);

			$fields['Delivery Slot'] = array(
				'label' => __( 'Delivery Slot', 'kolkatafish-shop-customizer' ),
				'value' => $delivery_time,
			);
		}

		return $fields;
	}

	public function display_on_thank_you( $order ) {
		$order_id      = $order->get_id();
		$delivery_date = get_post_meta( $order_id, '_delivery_date', true );
		$delivery_time = get_post_meta( $order_id, '_delivery_time', true );

		if ( ! empty( $delivery_date ) ) {
			echo '<p><strong>' . esc_html__( 'Delivery Date:', 'kolkatafish-shop-customizer' ) . '</strong> ' . esc_html( $delivery_date ) . '</p>';
		}

		if ( ! empty( $delivery_time ) ) {
			echo '<p><strong>' . esc_html__( 'Delivery Slot:', 'kolkatafish-shop-customizer' ) . '</strong> ' . esc_html( $delivery_time ) . '</p>';
		}
	}

	/**
	 * Display available delivery slots on the frontend single product page.
	 */
	/**
	 * Compute allowed delivery slot labels for a given product ID.
	 *
	 * @param int  $product_id Product ID.
	 * @param bool $compact    Whether to use compact labels for product cards.
	 * @return array<int, string>
	 */
	private function get_product_allowed_slots( $product_id, $compact = false ) {
		$availability = get_post_meta( $product_id, '_availability_slot', true );
		$restriction  = get_post_meta( $product_id, '_same_day_restriction', true );

		$all_slot_options = array(
			'morning_only' => array(
				'label'   => $compact ? '9–12' : __( '9:00 AM - 12:00 PM', 'kolkatafish-shop-customizer' ),
				'enabled' => $this->is_slot_enabled( 'enable_slot_9_12' ),
			),
			'evening_only' => array(
				'label'   => $compact ? '12–4' : __( '12:00 PM - 4:00 PM', 'kolkatafish-shop-customizer' ),
				'enabled' => $this->is_slot_enabled( 'enable_slot_12_4' ),
			),
			'night_only'   => array(
				'label'   => $compact ? '5–8' : __( '5:00 PM - 8:00 PM', 'kolkatafish-shop-customizer' ),
				'enabled' => $this->is_slot_enabled( 'enable_slot_5_8' ),
			),
		);

		$allowed_slots = array();

		if ( ! empty( $availability ) ) {
			$avail_arr = is_array( $availability ) ? $availability : array( $availability );
			foreach ( $avail_arr as $slot_key ) {
				if ( isset( $all_slot_options[ $slot_key ] ) && $all_slot_options[ $slot_key ]['enabled'] ) {
					$allowed_slots[] = $all_slot_options[ $slot_key ]['label'];
				}
			}
		} elseif ( 'morning_only' === $restriction ) {
			if ( $all_slot_options['morning_only']['enabled'] ) {
				$allowed_slots[] = $all_slot_options['morning_only']['label'];
			}
		} else {
			foreach ( $all_slot_options as $slot_info ) {
				if ( $slot_info['enabled'] ) {
					$allowed_slots[] = $slot_info['label'];
				}
			}
		}

		return $allowed_slots;
	}

	/**
	 * Build the compact delivery slots HTML for a product card.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private function get_loop_slots_html( $product_id ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}

		$settings = $this->helper->get_settings();
		if ( 'yes' !== ( $settings['show_slots_on_product_cards'] ?? 'yes' ) ) {
			return '';
		}

		$allowed_slots = $this->get_product_allowed_slots( $product_id, true );
		if ( empty( $allowed_slots ) ) {
			return '';
		}

		$slots_text = implode( ', ', $allowed_slots );

		$html  = '<div class="kolkatafish-loop-slots" style="display:flex;align-items:center;gap:5px;width:100%;box-sizing:border-box;padding:5px 8px;margin:4px 0 6px;background:rgba(245,93,44,0.08);border-radius:4px;color:#F55D2C;font-size:11px;font-weight:600;line-height:1.25;">';
		$html .= '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>';
		$html .= '<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' . esc_html( sprintf( __( 'Slots: %s', 'kolkatafish-shop-customizer' ), $slots_text ) ) . '</span>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Display available delivery slots on shop/category product cards under the image.
	 *
	 * @return void
	 */
	public function display_loop_product_available_slots() {
		global $product;
		if ( ! $product ) {
			return;
		}
		echo $this->get_loop_slots_html( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Inject delivery slots into Avada Post Cards (used on the Home page) right above the title.
	 *
	 * @param string $output Shortcode output.
	 * @param string $tag    Shortcode tag.
	 * @param array  $attr   Shortcode attributes.
	 * @param array  $m      Regex match array.
	 * @return string
	 */
	public function inject_slots_into_avada_post_card( $output, $tag, $attr, $m ) {
		if ( 'fusion_title' !== $tag || is_admin() ) {
			return $output;
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			return $output;
		}
		if ( 'product' !== get_post_type() ) {
			return $output;
		}
		if ( false !== stripos( wp_strip_all_tags( $output ), 'ON SALE' ) ) {
			return $output;
		}

		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return $output;
		}

		static $rendered_ids = array();
		if ( isset( $rendered_ids[ $product_id ] ) ) {
			return $output;
		}

		$slots_html = $this->get_loop_slots_html( $product_id );
		if ( empty( $slots_html ) ) {
			return $output;
		}

		$rendered_ids[ $product_id ] = true;
		return $slots_html . $output;
	}

	/**
	 * Client-side fallback for Avada Post Cards (Home page) so slots appear right
	 * above the product title even when Avada skips inner shortcode filters.
	 *
	 * @return void
	 */
	public function render_avada_post_card_slots_script() {
		if ( is_admin() || ! $this->is_enabled() ) {
			return;
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			return;
		}

		$settings = $this->helper->get_settings();
		if ( 'yes' !== ( $settings['show_slots_on_product_cards'] ?? 'yes' ) ) {
			return;
		}

		$default_slots = array();
		if ( $this->is_slot_enabled( 'enable_slot_9_12' ) ) {
			$default_slots[] = '9–12';
		}
		if ( $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
			$default_slots[] = '12–4';
		}
		if ( $this->is_slot_enabled( 'enable_slot_5_8' ) ) {
			$default_slots[] = '5–8';
		}
		if ( empty( $default_slots ) ) {
			return;
		}

		$default_label  = sprintf( __( 'Slots: %s', 'kolkatafish-shop-customizer' ), implode( ', ', $default_slots ) );
		$restricted_map = $this->get_restricted_products_slot_map();
		$slug_slots     = array();
		foreach ( $restricted_map as $pid => $slots ) {
			$slug = get_post_field( 'post_name', $pid );
			if ( ! empty( $slug ) && ! empty( $slots ) ) {
				$slug_slots[ $slug ] = sprintf( __( 'Slots: %s', 'kolkatafish-shop-customizer' ), implode( ', ', $slots ) );
			}
		}
		?>
		<script>
		(function(){
			var cards = document.querySelectorAll('.fusion-post-cards-grid-column.type-product, li.post-card.type-product');
			if (!cards.length) return;
			var defaultText = <?php echo wp_json_encode( $default_label ); ?>;
			var slugMap = <?php echo wp_json_encode( $slug_slots ); ?>;
			cards.forEach(function(card){
				if (card.querySelector('.kolkatafish-loop-slots')) return;
				var titles = card.querySelectorAll('.fusion-title');
				var titleEl = titles.length ? titles[titles.length - 1] : null;
				if (!titleEl || !titleEl.parentNode) return;
				var text = defaultText;
				var link = card.querySelector('a[href]');
				if (link) {
					var parts = link.getAttribute('href').replace(/\/+$/, '').split('/');
					var slug = parts[parts.length - 1] || '';
					if (slug && Object.prototype.hasOwnProperty.call(slugMap, slug)) {
						text = slugMap[slug];
					}
				}
				var bar = document.createElement('div');
				bar.className = 'kolkatafish-loop-slots';
				bar.style.cssText = 'display:flex;align-items:center;gap:5px;width:100%;box-sizing:border-box;padding:5px 8px;margin:4px 0 6px;background:rgba(245,93,44,0.08);border-radius:4px;color:#F55D2C;font-size:11px;font-weight:600;line-height:1.25;';
				bar.innerHTML = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></span>';
				bar.querySelector('span').textContent = text;
				titleEl.parentNode.insertBefore(bar, titleEl);
			});
		})();
		</script>
		<?php
	}

	/**
	 * Query all products that have custom _availability_slot or _same_day_restriction meta
	 * and return [ product_id => [ '9–12', ... ] ].
	 *
	 * @return array<int, array<int, string>>
	 */
	private function get_restricted_products_slot_map() {
		$ids = get_posts( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_availability_slot',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_same_day_restriction',
					'compare' => 'EXISTS',
				),
			),
		) );

		$map = array();
		if ( ! empty( $ids ) ) {
			foreach ( $ids as $pid ) {
				$slots = $this->get_product_allowed_slots( (int) $pid, true );
				if ( ! empty( $slots ) ) {
					$map[ (int) $pid ] = $slots;
				}
			}
		}
		return $map;
	}

	/**
	 * Register GET /wp-json/kolkatafish-sc/v1/product-slots for the mobile app.
	 *
	 * @return void
	 */
	public function register_product_slots_rest_route() {
		register_rest_route( 'kolkatafish-sc/v1', '/product-slots', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'rest_get_product_slots' ),
			'permission_callback' => '__return_true',
		) );
	}

	/**
	 * REST response returning default store slots and per-product restricted slots.
	 *
	 * @return \WP_REST_Response
	 */
	public function rest_get_product_slots() {
		$default_slots = array();
		if ( $this->is_slot_enabled( 'enable_slot_9_12' ) ) {
			$default_slots[] = '9–12';
		}
		if ( $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
			$default_slots[] = '12–4';
		}
		if ( $this->is_slot_enabled( 'enable_slot_5_8' ) ) {
			$default_slots[] = '5–8';
		}

		$restricted = $this->get_restricted_products_slot_map();
		$products   = array();
		foreach ( $restricted as $pid => $slots ) {
			$products[ (string) $pid ] = $slots;
		}

		return new \WP_REST_Response( array(
			'success'       => true,
			'default_slots' => $default_slots,
			'products'      => $products,
		), 200 );
	}

	public function display_product_available_slots() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		global $product;
		if ( ! $product ) {
			return;
		}

		$allowed_slots = $this->get_product_allowed_slots( $product->get_id(), false );

		if ( empty( $allowed_slots ) ) {
			return;
		}

		echo '<div class="kolkatafish-product-availability-slots" style="clear:both;display:block;margin:12px 0 16px;padding:12px 14px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;box-sizing:border-box;">';
		echo '<div class="kolkatafish-slots-header" style="display:flex;align-items:center;gap:6px;margin:0 0 8px;color:#0369a1;font-size:13px;font-weight:600;line-height:1.2;">';
		echo '<span class="kolkatafish-slots-icon-wrap" style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;color:#0284c7;"><svg class="kolkatafish-slots-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></span>';
		echo '<span class="kolkatafish-slots-title" style="letter-spacing:0.01em;">' . esc_html__( 'Available Delivery Slots:', 'kolkatafish-shop-customizer' ) . '</span>';
		echo '</div>';
		echo '<div class="kolkatafish-slots-badges" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">';
		foreach ( $allowed_slots as $slot_label ) {
			echo '<span class="kolkatafish-slot-badge" style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;background:#ffffff;border:1px solid #7dd3fc;border-radius:16px;font-size:12px;font-weight:600;color:#0369a1;box-shadow:0 1px 2px rgba(0,0,0,0.05);line-height:1.2;">';
			echo '<span class="kolkatafish-slot-dot" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#10b981;flex-shrink:0;"></span>';
			echo '<span class="kolkatafish-slot-text">' . esc_html( $slot_label ) . '</span>';
			echo '</span>';
		}
		echo '</div>';
		echo '</div>';
	}

	public function add_product_field() {
		global $post;

		$restriction = get_post_meta( $post->ID, '_same_day_restriction', true );

		$qty_limit = (int) get_post_meta( $post->ID, '_same_day_5pm_8pm_limit', true );

		echo '<div class="options_group show_if_simple show_if_variable">';

		woocommerce_wp_select(
			array(
				'id'          => '_same_day_restriction',
				'label'       => __( 'Same Day Restriction', 'kolkatafish-shop-customizer' ),
				'description' => __( 'Restrict this product to specific same-day delivery slots.', 'kolkatafish-shop-customizer' ),
				'options'     => array(
					''             => __( 'None', 'kolkatafish-shop-customizer' ),
					'morning_only' => __( 'Morning Only (9:00am - 12:00pm)', 'kolkatafish-shop-customizer' ),
				),
				'value'       => $restriction,
			)
		);

		$availability = get_post_meta( $post->ID, '_availability_slot', true );
		if ( ! is_array( $availability ) ) {
			$availability = empty( $availability ) ? array() : array( $availability );
		}

		$availability_options = array();

		if ( $this->is_slot_enabled( 'enable_slot_9_12' ) ) {
			$availability_options['morning_only'] = __( '9:00am - 12:00pm', 'kolkatafish-shop-customizer' );
		}

		if ( $this->is_slot_enabled( 'enable_slot_12_4' ) ) {
			$availability_options['evening_only'] = __( '12:00pm - 4:00pm', 'kolkatafish-shop-customizer' );
		}

		if ( $this->is_slot_enabled( 'enable_slot_5_8' ) ) {
			$availability_options['night_only'] = __( '5:00pm - 8:00pm', 'kolkatafish-shop-customizer' );
		}

		echo '<p class="form-field _availability_slot_field">';
		echo '<label for="_availability_slot">' . esc_html__( 'Availability Slot', 'kolkatafish-shop-customizer' ) . '</label>';
		echo '<select id="_availability_slot" name="_availability_slot[]" class="wc-enhanced-select" multiple="multiple" style="width:50%;">';
		foreach ( $availability_options as $key => $label ) {
			$selected = in_array( $key, $availability, true ) ? 'selected="selected"' : '';
			echo '<option value="' . esc_attr( $key ) . '" ' . $selected . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<span class="description" style="display:block;margin-top:5px;color:#666;">' . esc_html__( 'Select one or more allowed slots for this product. Leave blank to allow all slots.', 'kolkatafish-shop-customizer' ) . '</span>';
		echo '</p>';

		woocommerce_wp_text_input(
			array(
				'id'                => '_same_day_5pm_8pm_limit',
				'label'             => __( '5PM-8PM Quantity Limit', 'kolkatafish-shop-customizer' ),
				'description'       => __( 'Maximum product quantity that can be delivered in today\'s 5:00pm - 8:00pm slot. Set to 0 for unlimited.', 'kolkatafish-shop-customizer' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
				'value'             => $qty_limit,
			)
		);

		echo '</div>';
	}

	public function save_product_field( $product_id ) {
		$restriction = isset( $_POST['_same_day_restriction'] ) ? sanitize_text_field( wp_unslash( $_POST['_same_day_restriction'] ) ) : '';

		if ( in_array( $restriction, array( '', 'morning_only' ), true ) ) {
			update_post_meta( $product_id, '_same_day_restriction', $restriction );
		}

		if ( isset( $_POST['_availability_slot'] ) && is_array( $_POST['_availability_slot'] ) ) {
			$allowed_slots = array( 'morning_only', 'evening_only', 'night_only' );
			$availability  = array_filter(
				array_map( 'sanitize_text_field', wp_unslash( $_POST['_availability_slot'] ) ),
				function( $slot ) use ( $allowed_slots ) {
					return in_array( $slot, $allowed_slots, true );
				}
			);
			$availability = array_values( array_unique( $availability ) );
			update_post_meta( $product_id, '_availability_slot', $availability );
		} else {
			update_post_meta( $product_id, '_availability_slot', array() );
		}

		$qty_limit = isset( $_POST['_same_day_5pm_8pm_limit'] ) ? absint( $_POST['_same_day_5pm_8pm_limit'] ) : 0;
		update_post_meta( $product_id, '_same_day_5pm_8pm_limit', $qty_limit );
	}

	/**
	 * Check if COD should be disabled for a given delivery slot.
	 *
	 * @param string $slot Delivery slot text.
	 * @return bool
	 */
	public function is_cod_disabled_for_slot( $slot ) {
		if ( ! $this->is_enabled() || empty( $slot ) ) {
			return false;
		}

		$map = array(
			'9:00am - 12:00pm' => 'disable_cod_9_12',
			'12:00pm - 4:00pm' => 'disable_cod_12_4',
			'5:00pm - 8:00pm'  => 'disable_cod_5_8',
		);

		if ( isset( $map[ $slot ] ) ) {
			return 'yes' === $this->helper->get_settings( $map[ $slot ] );
		}

		return false;
	}

	/**
	 * Store chosen delivery slot and date into WC session during checkout order review updates.
	 *
	 * @param string $post_data Serialized checkout form data.
	 */
	public function update_session_delivery_slot( $post_data ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		$parsed = array();
		if ( ! empty( $post_data ) ) {
			parse_str( $post_data, $parsed );
		}

		if ( ! empty( $parsed['add_delivery_time'] ) ) {
			WC()->session->set( 'chosen_delivery_slot', sanitize_text_field( $parsed['add_delivery_time'] ) );
		} elseif ( ! empty( $_POST['add_delivery_time'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			WC()->session->set( 'chosen_delivery_slot', sanitize_text_field( wp_unslash( $_POST['add_delivery_time'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		if ( ! empty( $parsed['add_delivery_date'] ) ) {
			WC()->session->set( 'chosen_delivery_date', sanitize_text_field( $parsed['add_delivery_date'] ) );
		} elseif ( ! empty( $_POST['add_delivery_date'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			WC()->session->set( 'chosen_delivery_date', sanitize_text_field( wp_unslash( $_POST['add_delivery_date'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}

	/**
	 * Remove COD from available payment gateways if the chosen slot disables it.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function filter_gateways_for_delivery_slot( $gateways ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}

		if ( ! is_array( $gateways ) || ! isset( $gateways['cod'] ) ) {
			return $gateways;
		}

		$selected_slot = '';
		if ( ! empty( $_POST['add_delivery_time'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$selected_slot = sanitize_text_field( wp_unslash( $_POST['add_delivery_time'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} elseif ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			parse_str( wp_unslash( $_POST['post_data'] ), $post_data ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! empty( $post_data['add_delivery_time'] ) ) {
				$selected_slot = sanitize_text_field( $post_data['add_delivery_time'] );
			}
		}

		if ( empty( $selected_slot ) && function_exists( 'WC' ) && WC()->session ) {
			$selected_slot = (string) WC()->session->get( 'chosen_delivery_slot' );
		}

		if ( ! empty( $selected_slot ) && $this->is_cod_disabled_for_slot( $selected_slot ) ) {
			unset( $gateways['cod'] );
		}

		return $gateways;
	}

	private function is_enabled() {
		$value = $this->helper->get_settings( 'enable_delivery_slots' );
		return null === $value || 'yes' === $value;
	}

	private function is_slot_enabled( $key ) {
		if ( ! $this->is_enabled() ) {
			return false;
		}
		$value = $this->helper->get_settings( $key );
		return null === $value || 'yes' === $value;
	}

	/**
	 * Add Delivery Slot column to WooCommerce orders list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_order_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $column ) {
			$new_columns[ $key ] = $column;

			// Place the Delivery Slot column right after order_date (or date).
			if ( 'order_date' === $key || 'order_status' === $key ) {
				if ( ! isset( $new_columns['delivery_slot'] ) ) {
					$new_columns['delivery_slot'] = __( 'Delivery Slot', 'kolkatafish-shop-customizer' );
				}
			}
		}

		if ( ! isset( $new_columns['delivery_slot'] ) ) {
			$new_columns['delivery_slot'] = __( 'Delivery Slot', 'kolkatafish-shop-customizer' );
		}

		return $new_columns;
	}

	/**
	 * Render Delivery Slot column content in legacy CPT order list table.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID / Order ID.
	 * @return void
	 */
	public function render_order_column_content( $column, $post_id ) {
		if ( 'delivery_slot' !== $column ) {
			return;
		}

		$delivery_date = get_post_meta( $post_id, '_delivery_date', true );
		$delivery_time = get_post_meta( $post_id, '_delivery_time', true );

		$this->output_delivery_slot_badge( $delivery_date, $delivery_time );
	}

	/**
	 * Render Delivery Slot column content in HPOS order list table.
	 *
	 * @param string    $column Column name.
	 * @param \WC_Order $order  Order object.
	 * @return void
	 */
	public function render_hpos_order_column_content( $column, $order ) {
		if ( 'delivery_slot' !== $column ) {
			return;
		}

		$order_id      = is_callable( array( $order, 'get_id' ) ) ? $order->get_id() : 0;
		$delivery_date = $order_id ? get_post_meta( $order_id, '_delivery_date', true ) : '';
		$delivery_time = $order_id ? get_post_meta( $order_id, '_delivery_time', true ) : '';

		$this->output_delivery_slot_badge( $delivery_date, $delivery_time );
	}

	/**
	 * Format and output delivery slot and date badge.
	 *
	 * @param string $delivery_date Delivery date.
	 * @param string $delivery_time Delivery time / slot.
	 * @return void
	 */
	private function output_delivery_slot_badge( $delivery_date, $delivery_time ) {
		if ( empty( $delivery_date ) && empty( $delivery_time ) ) {
			echo '<span style="color:#999;">&mdash;</span>';
			return;
		}

		if ( ! empty( $delivery_time ) ) {
			echo '<strong style="display:block;font-size:12px;color:#1d2327;">' . esc_html( $delivery_time ) . '</strong>';
		}

		if ( ! empty( $delivery_date ) ) {
			echo '<span style="color:#646970;font-size:11px;">' . esc_html( $delivery_date ) . '</span>';
		}
	}
}

