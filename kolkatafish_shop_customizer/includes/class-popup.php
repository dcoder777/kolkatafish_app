<?php
/**
 * Popup class.
 *
 * Renders the pincode verification popup on the frontend.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Popup
 */
class Popup {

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
		add_action( 'wp_footer', array( $this, 'render_popup_html' ) );
		add_action( 'wp_loaded', array( $this, 'handle_popup_dismiss' ) );
	}

	/**
	 * Render the popup HTML in the footer.
	 *
	 * @return void
	 */
	public function render_popup_html() {
		if ( ! $this->should_render_popup() ) {
			return;
		}

		$settings = $this->helper->get_settings();
		?>
		<div id="kolkatafish-popup-overlay" class="kolkatafish-popup-overlay" style="display:none;">
			<div class="kolkatafish-popup-modal" role="dialog" aria-modal="true" aria-labelledby="kolkatafish-popup-title">
				<div class="kolkatafish-popup-header">
					<h2 id="kolkatafish-popup-title" class="kolkatafish-popup-title">
						<?php echo esc_html( $settings['popup_title'] ?? __( 'Check Delivery Availability', 'kolkatafish-shop-customizer' ) ); ?>
					</h2>
					<button type="button" class="kolkatafish-popup-close" aria-label="<?php esc_attr_e( 'Close', 'kolkatafish-shop-customizer' ); ?>" data-dismiss="popup">&times;</button>
				</div>
				<div class="kolkatafish-popup-body">
					<p class="kolkatafish-popup-description">
						<?php echo esc_html( $settings['popup_description'] ?? __( 'Enter your delivery pincode to check availability.', 'kolkatafish-shop-customizer' ) ); ?>
					</p>
					<div class="kolkatafish-popup-form">
						<input type="text" id="kolkatafish-popup-pincode" class="kolkatafish-popup-input" maxlength="6" pattern="[0-9]*" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter pincode', 'kolkatafish-shop-customizer' ); ?>" autocomplete="postal-code" />
						<button type="button" id="kolkatafish-popup-verify" class="kolkatafish-popup-btn">
							<?php echo esc_html( $settings['popup_button_text'] ?? __( 'Verify', 'kolkatafish-shop-customizer' ) ); ?>
						</button>
						<span class="kolkatafish-popup-loader" style="display:none;"></span>
					</div>
					<div id="kolkatafish-popup-message" class="kolkatafish-popup-message" style="display:none;"></div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Determine if the popup should render.
	 *
	 * @return bool
	 */
	private function should_render_popup() {
		if ( ! $this->helper->is_enabled( 'enable_popup' ) ) {
			return false;
		}

		if ( is_admin() ) {
			return false;
		}

		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}

		$block_shopping = $this->helper->is_enabled( 'block_shopping' );
		$allow_guest    = $this->helper->get_settings( 'allow_guest_checkout' );

		return true;
	}

	/**
	 * Handle popup dismiss via AJAX.
	 *
	 * @return void
	 */
	public function handle_popup_dismiss() {
		if ( isset( $_POST['kolkatafish_dismiss_popup'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'kolkatafish_dismiss_popup' ) ) {
			$this->helper->set_session( 'popup_dismissed', '1' );
		}
	}
}
