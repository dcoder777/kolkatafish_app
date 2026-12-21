<?php
/**
 * Main plugin class.
 *
 * Initializes all components and serves as the central hub.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Database instance.
	 *
	 * @var Database
	 */
	public $database;

	/**
	 * Admin instance.
	 *
	 * @var Admin
	 */
	public $admin;

	/**
	 * Ajax instance.
	 *
	 * @var Ajax
	 */
	public $ajax;

	/**
	 * Popup instance.
	 *
	 * @var Popup
	 */
	public $popup;

	/**
	 * Delivery_Slots instance.
	 *
	 * @var Delivery_Slots
	 */
	public $delivery_slots;

	/**
	 * Checkout instance.
	 *
	 * @var Checkout
	 */
	public $checkout;

	/**
	 * Assets instance.
	 *
	 * @var Assets
	 */
	public $assets;

	/**
	 * Variation_Pricing instance.
	 *
	 * @var Variation_Pricing
	 */
	public $variation_pricing;

	/**
	 * Thermal_Print instance.
	 *
	 * @var Thermal_Print
	 */
	public $thermal_print;

	/**
	 * Staff_Role instance.
	 *
	 * @var Staff_Role
	 */
	public $staff_role;

	/**
	 * Helper instance.
	 *
	 * @var Helper
	 */
	public $helper;

	/**
	 * Push_Notifications instance.
	 *
	 * @var Push_Notifications
	 */
	public $push_notifications;

	/**
	 * Freezer_Date instance.
	 *
	 * @var Freezer_Date
	 */
	public $freezer_date;

	/**
	 * Get singleton instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the plugin.
	 *
	 * @return void
	 */
	public function init() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Load dependent classes.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		$this->helper        = new Helper();
		$this->database      = new Database();
		$this->admin         = new Admin( $this->database, $this->helper );
		$this->ajax          = new Ajax( $this->database, $this->helper );
		$this->popup         = new Popup( $this->helper );
		$this->checkout      = new Checkout( $this->database, $this->helper );
		$this->delivery_slots    = new Delivery_Slots( $this->helper );
		$this->variation_pricing = new Variation_Pricing( $this->helper );
		$this->thermal_print     = new Thermal_Print( $this->helper );
		$this->staff_role        = new Staff_Role( $this->helper );
		$this->assets           = new Assets( $this->helper );
		$this->push_notifications = new Push_Notifications();
		$this->freezer_date       = new Freezer_Date();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		$this->admin->register_hooks();
		$this->ajax->register_hooks();
		$this->popup->register_hooks();
		$this->delivery_slots->register_hooks();
		$this->variation_pricing->register_hooks();
		$this->thermal_print->register_hooks();
		$this->staff_role->register_hooks();
		$this->checkout->register_hooks();
		$this->assets->register_hooks();
		$this->push_notifications->register_hooks();
		$this->freezer_date->register_hooks();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_shortcode( 'delivery_pincode_checker', array( $this, 'render_pincode_checker_shortcode' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	/**
	 * Load plugin text domain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'kolkatafish-shop-customizer',
			false,
			dirname( KOLKATAFISH_SC_BASENAME ) . '/languages'
		);
	}

	/**
	 * Render the delivery pincode checker shortcode.
	 *
	 * @return string
	 */
	public function render_pincode_checker_shortcode() {
		ob_start();
		?>
		<div class="kolkatafish-pincode-checker">
			<input type="text" class="kolkatafish-pincode-input" maxlength="6" pattern="[0-9]*" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter pincode', 'kolkatafish-shop-customizer' ); ?>" />
			<button type="button" class="kolkatafish-pincode-verify-btn"><?php esc_html_e( 'Verify', 'kolkatafish-shop-customizer' ); ?></button>
			<div class="kolkatafish-pincode-result" style="margin-top:10px;"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		register_rest_route( 'kolkatafish-sc/v1', '/pincode/(?P<pincode>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this->ajax, 'rest_get_pincode' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'pincode' => array(
					'required'          => true,
					'validate_callback' => function ( $param ) {
						return preg_match( '/^\d{1,10}$/', $param );
					},
				),
			),
		) );

		register_rest_route( 'kolkatafish-sc/v1', '/verify-pincode', array(
			'methods'             => 'POST',
			'callback'            => array( $this->ajax, 'rest_verify_pincode' ),
			'permission_callback' => '__return_true',
		) );
	}
}
