<?php
/**
 * Activator class.
 *
 * Runs on plugin activation.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 */
class Activator {

	/**
	 * Activation tasks.
	 *
	 * @return void
	 */
	public function activate() {
		$this->create_tables();
		$this->set_default_options();
		Staff_Role::create_role();
	}

	/**
	 * Create custom database tables.
	 *
	 * @return void
	 */
	private function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . 'delivery_pincode_rules';

		$sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			pincode VARCHAR(10) NOT NULL,
			is_serviceable TINYINT(1) NOT NULL DEFAULT 1,
			minimum_order DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			status VARCHAR(20) NOT NULL DEFAULT 'enabled',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_pincode (pincode),
			KEY idx_status (status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'kolkatafish_sc_db_version', KOLKATAFISH_SC_VERSION );
	}

	/**
	 * Set default plugin options.
	 *
	 * @return void
	 */
	private function set_default_options() {
		$defaults = array(
			'enable_popup'                 => 'yes',
			'enable_minimum_order'         => 'yes',
			'block_shopping'               => 'yes',
			'storage_expiry'               => 30,
			'popup_title'                  => __( 'Check Delivery Availability', 'kolkatafish-shop-customizer' ),
			'popup_description'            => __( 'Enter your delivery pincode to check if we deliver to your area.', 'kolkatafish-shop-customizer' ),
			'invalid_pincode_message'      => __( 'Sorry, delivery is unavailable for this pincode.', 'kolkatafish-shop-customizer' ),
			'popup_button_text'            => __( 'Verify', 'kolkatafish-shop-customizer' ),
			'allow_guest_checkout'          => 'yes',
			'enable_delivery_slots'          => 'yes',
			'enable_slot_9_12'               => 'yes',
			'disable_cod_9_12'               => 'no',
			'enable_slot_12_4'               => 'yes',
			'disable_cod_12_4'               => 'no',
			'enable_slot_5_8'                => 'yes',
			'disable_cod_5_8'                => 'no',
			'enable_mobile_validation'       => 'no',
			'mobile_validation_message'      => __( 'Please enter a valid 10-digit Indian mobile number.', 'kolkatafish-shop-customizer' ),
			'enable_weight_pricing'          => 'no',
			'enable_alternative_phone'       => 'no',
			'show_customer_note_order_list'  => 'no',
		);

		if ( false === get_option( 'kolkatafish_sc_settings' ) ) {
			add_option( 'kolkatafish_sc_settings', $defaults );
		}
	}
}
