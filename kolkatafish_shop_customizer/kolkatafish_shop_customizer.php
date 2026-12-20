<?php
/**
 * Plugin Name:       KolkataFish Shop Customizer
 * Plugin URI:        https://kolkatafish.com/
 * Description:       Manage delivery pincodes, validate checkout, and extend WooCommerce for KolkataFish.
 * Version:           1.3.5
 * Author:            KolkataFish Team
 * Author URI:        https://kolkatafish.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       kolkatafish-shop-customizer
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 * Requires PHP:      8.0
 * WC requires at least: 6.0
 * WC tested up to:   9.0
 */

defined( 'ABSPATH' ) || exit;

define( 'KOLKATAFISH_SC_VERSION', '1.3.5' );
define( 'KOLKATAFISH_SC_FILE', __FILE__ );
define( 'KOLKATAFISH_SC_PATH', plugin_dir_path( __FILE__ ) );
define( 'KOLKATAFISH_SC_URL', plugin_dir_url( __FILE__ ) );
define( 'KOLKATAFISH_SC_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader for plugin classes.
 */
spl_autoload_register( function ( $class ) {
	$prefix   = 'KolkataFish\\ShopCustomizer\\';
	$base_dir = KOLKATAFISH_SC_PATH . 'includes/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$relative_class = strtolower( $relative_class );
	$relative_class = str_replace( '_', '-', $relative_class );

	$file = $base_dir . 'class-' . $relative_class . '.php';

	if ( file_exists( $file ) ) {
		require $file;
	}
} );

/**
 * Check if WooCommerce is active.
 */
function kolkatafish_sc_check_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			$message = __( 'KolkataFish Shop Customizer requires WooCommerce to be installed and activated.', 'kolkatafish-shop-customizer' );
			printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', esc_html( $message ) );
		} );
		return false;
	}
	return true;
}

/**
 * Initialize the plugin.
 */
function kolkatafish_sc_init() {
	if ( ! kolkatafish_sc_check_woocommerce() ) {
		return;
	}

	$plugin = \KolkataFish\ShopCustomizer\Plugin::get_instance();
	$plugin->init();
}
add_action( 'plugins_loaded', 'kolkatafish_sc_init' );

/**
 * Activation hook.
 */
register_activation_hook( __FILE__, function () {
	if ( ! kolkatafish_sc_check_woocommerce() ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'KolkataFish Shop Customizer requires WooCommerce.', 'kolkatafish-shop-customizer' ) );
	}

	$activator = new \KolkataFish\ShopCustomizer\Activator();
	$activator->activate();
} );

/**
 * Deactivation hook.
 */
register_deactivation_hook( __FILE__, function () {
	$deactivator = new \KolkataFish\ShopCustomizer\Deactivator();
	$deactivator->deactivate();
} );
