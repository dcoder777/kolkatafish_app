<?php
/**
 * Thermal Print class.
 *
 * Handles 80mm thermal receipt printing for WooCommerce orders,
 * including single order and bulk printing from the order list,
 * order edit screen meta box, and customizable receipt layout.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Thermal_Print
 */
class Thermal_Print {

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
	 * Check if thermal printing in order list is enabled.
	 *
	 * @return bool
	 */
	public function is_order_list_enabled() {
		return 'yes' === $this->helper->get_settings( 'enable_thermal_print_orders', 'yes' );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Single order action in WooCommerce Orders list.
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_order_action_buttons' ), 20, 2 );

		// Bulk actions in Orders list (Legacy CPT & HPOS).
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'add_bulk_actions' ), 20 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'add_bulk_actions' ), 20 );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_actions' ), 20, 3 );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_actions' ), 20, 3 );

		// Single order edit page order actions dropdown.
		add_filter( 'woocommerce_order_actions', array( $this, 'add_single_order_actions' ), 20 );
		add_action( 'woocommerce_order_action_kolkatafish_order_print_thermal', array( $this, 'handle_single_order_action' ) );

		// Meta box on Single Order edit page.
		add_action( 'add_meta_boxes', array( $this, 'add_order_meta_box' ), 20 );

		// Admin head CSS for order action icon.
		add_action( 'admin_head', array( $this, 'output_admin_head_css' ) );

		// Early intercept for bulk printing.
		add_action( 'admin_init', array( $this, 'intercept_bulk_actions' ) );

		// Admin print endpoint.
		add_action( 'admin_post_kolkatafish_sc_print_thermal', array( $this, 'handle_print_endpoint' ) );
		add_action( 'admin_action_kolkatafish_sc_print_thermal', array( $this, 'handle_print_endpoint' ) );
	}

	/**
	 * Output inline CSS in admin head to ensure the printer icon displays reliably.
	 *
	 * @return void
	 */
	public function output_admin_head_css() {
		if ( ! $this->is_order_list_enabled() ) {
			return;
		}
		?>
		<style id="kolkatafish-thermal-order-action-style">
			.wc-action-button-kolkatafish_thermal_print,
			.wc-action-button-kolkatafish-thermal-print,
			.kolkatafish_thermal_print,
			.kolkatafish-thermal-print {
				display: inline-block !important;
				position: relative !important;
			}
			.wc-action-button-kolkatafish_thermal_print::after,
			.wc-action-button-kolkatafish-thermal-print::after,
			.kolkatafish_thermal_print::after,
			.kolkatafish-thermal-print::after {
				font-family: dashicons !important;
				content: "\f510" !important;
				speak: never !important;
				font-weight: normal !important;
				font-style: normal !important;
				font-variant: normal !important;
				text-transform: none !important;
				line-height: 1.85 !important;
				font-size: 16px !important;
				-webkit-font-smoothing: antialiased;
				margin: 0 !important;
				text-indent: 0 !important;
				position: absolute !important;
				top: 0 !important;
				left: 0 !important;
				width: 100% !important;
				height: 100% !important;
				text-align: center !important;
			}
		</style>
		<?php
	}

	/**
	 * Early intercept for bulk printing action before list table runs.
	 *
	 * @return void
	 */
	public function intercept_bulk_actions() {
		if ( ! is_admin() ) {
			return;
		}

		$action = isset( $_REQUEST['action'] ) && '-1' !== $_REQUEST['action'] ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( empty( $action ) && isset( $_REQUEST['action2'] ) && '-1' !== $_REQUEST['action2'] ) {
			$action = sanitize_key( wp_unslash( $_REQUEST['action2'] ) );
		}

		if ( 'kolkatafish_bulk_thermal_print' !== $action ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$raw_ids = array();
		if ( ! empty( $_REQUEST['id'] ) ) {
			$raw_ids = (array) $_REQUEST['id'];
		} elseif ( ! empty( $_REQUEST['post'] ) ) {
			$raw_ids = (array) $_REQUEST['post'];
		} elseif ( ! empty( $_REQUEST['order_ids'] ) ) {
			$raw_ids = explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['order_ids'] ) ) );
		}

		$clean_ids = array_filter( array_map( 'absint', $raw_ids ) );
		if ( empty( $clean_ids ) ) {
			return;
		}

		$print_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal&order_ids=' . implode( ',', $clean_ids ) ),
			'kolkatafish_sc_print_thermal'
		);

		wp_safe_redirect( $print_url );
		exit;
	}

	/**
	 * Add thermal print action icon to WooCommerce orders list.
	 *
	 * @param array     $actions Order actions.
	 * @param \WC_Order $order   Order instance.
	 * @return array
	 */
	public function add_order_action_buttons( $actions, $order ) {
		if ( ! $this->is_order_list_enabled() ) {
			return $actions;
		}

		$order_id = $order->get_id();
		$print_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal&order_ids=' . $order_id ),
			'kolkatafish_sc_print_thermal'
		);

		$actions['kolkatafish_thermal_print'] = array(
			'url'    => $print_url,
			'name'   => __( 'Print Thermal Invoice (80mm)', 'kolkatafish-shop-customizer' ),
			'action' => 'kolkatafish_thermal_print',
		);

		return $actions;
	}

	/**
	 * Add bulk action option to Orders list.
	 *
	 * @param array $actions Existing bulk actions.
	 * @return array
	 */
	public function add_bulk_actions( $actions ) {
		if ( ! $this->is_order_list_enabled() ) {
			return $actions;
		}

		$actions['kolkatafish_bulk_thermal_print'] = __( 'Print Thermal Invoices (80mm)', 'kolkatafish-shop-customizer' );
		return $actions;
	}

	/**
	 * Handle bulk action execution from Orders list.
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $action      Action name.
	 * @param array  $order_ids   Selected order/post IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect_to, $action, $order_ids ) {
		if ( 'kolkatafish_bulk_thermal_print' !== $action ) {
			return $redirect_to;
		}

		if ( empty( $order_ids ) ) {
			return $redirect_to;
		}

		$clean_ids = array_filter( array_map( 'absint', (array) $order_ids ) );
		if ( empty( $clean_ids ) ) {
			return $redirect_to;
		}

		$print_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal&order_ids=' . implode( ',', $clean_ids ) ),
			'kolkatafish_sc_print_thermal'
		);

		wp_safe_redirect( $print_url );
		exit;
	}

	/**
	 * Add option to Order Actions select on Order edit screen.
	 *
	 * @param array $actions Order actions.
	 * @return array
	 */
	public function add_single_order_actions( $actions ) {
		$actions['kolkatafish_order_print_thermal'] = __( 'Print Thermal Invoice (80mm)', 'kolkatafish-shop-customizer' );
		return $actions;
	}

	/**
	 * Handle order action triggered from Order Actions select box.
	 *
	 * @param \WC_Order $order Order instance.
	 * @return void
	 */
	public function handle_single_order_action( $order ) {
		$order_id  = $order->get_id();
		$print_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal&order_ids=' . $order_id ),
			'kolkatafish_sc_print_thermal'
		);
		wp_safe_redirect( $print_url );
		exit;
	}

	/**
	 * Register meta box on single order edit screen.
	 *
	 * @return void
	 */
	public function add_order_meta_box() {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		$screens[] = 'woocommerce_page_wc-orders';
		$screens   = array_unique( array_filter( $screens ) );

		foreach ( $screens as $screen ) {
			add_meta_box(
				'kolkatafish_sc_thermal_box',
				__( 'Thermal Invoice', 'kolkatafish-shop-customizer' ),
				array( $this, 'render_order_meta_box' ),
				$screen,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the order meta box.
	 *
	 * @param mixed $post_or_order Post or Order object.
	 * @return void
	 */
	public function render_order_meta_box( $post_or_order ) {
		$order = ( $post_or_order instanceof \WC_Order ) ? $post_or_order : wc_get_order( $post_or_order );
		if ( ! $order ) {
			return;
		}

		$order_id  = $order->get_id();
		$print_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_print_thermal&order_ids=' . $order_id ),
			'kolkatafish_sc_print_thermal'
		);
		?>
		<p style="margin: 0 0 10px; font-size: 13px; color: #50575e;">
			<?php esc_html_e( 'Print 80mm thermal receipt invoice for this order.', 'kolkatafish-shop-customizer' ); ?>
		</p>
		<a href="<?php echo esc_url( $print_url ); ?>" class="button button-primary kolkatafish-thermal-print-popup" target="_blank" style="display:block; text-align:center; padding:6px 12px; font-size:13px; font-weight:600; text-decoration:none;">
			<span class="dashicons dashicons-printer" style="margin-top:2px; vertical-align:top; margin-right:4px;"></span>
			<?php esc_html_e( 'Print Thermal Invoice (80mm)', 'kolkatafish-shop-customizer' ); ?>
		</a>
		<?php
	}

	/**
	 * Handle admin post thermal print endpoint.
	 *
	 * @return void
	 */
	public function handle_print_endpoint() {
		if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to print invoices.', 'kolkatafish-shop-customizer' ), 403 );
		}

		$raw_ids = isset( $_GET['order_ids'] ) ? sanitize_text_field( wp_unslash( $_GET['order_ids'] ) ) : '';
		if ( empty( $raw_ids ) && isset( $_GET['order_id'] ) ) {
			$raw_ids = sanitize_text_field( wp_unslash( $_GET['order_id'] ) );
		}

		$ids = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
		if ( empty( $ids ) ) {
			wp_die( esc_html__( 'No orders specified to print.', 'kolkatafish-shop-customizer' ) );
		}

		$orders = array();
		foreach ( $ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$orders[] = $order;
			}
		}

		if ( empty( $orders ) ) {
			wp_die( esc_html__( 'No valid orders found to print.', 'kolkatafish-shop-customizer' ) );
		}

		$this->render_print_page( $orders );
		exit;
	}

	/**
	 * Format currency amount cleanly.
	 *
	 * @param float  $amount          Amount to format.
	 * @param string $currency_symbol Currency symbol prefix.
	 * @return string
	 */
	public function format_price( $amount, $currency_symbol = '₹' ) {
		$amount      = (float) $amount;
		$is_negative = $amount < 0;
		$abs_amount  = abs( $amount );

		if ( floor( $abs_amount ) == $abs_amount ) {
			$formatted = number_format( $abs_amount, 0 );
		} else {
			$formatted = number_format( $abs_amount, 2 );
		}

		return ( $is_negative ? '-' : '' ) . $currency_symbol . $formatted;
	}

	/**
	 * Render the standalone HTML thermal invoice page.
	 *
	 * @param array $orders Array of WC_Order instances.
	 * @return void
	 */
	public function render_print_page( array $orders ) {
		$paper_width     = $this->helper->get_settings( 'thermal_paper_width', '80mm' );
		$height_mode     = $this->helper->get_settings( 'thermal_height_mode', 'auto' );
		$custom_height   = (int) $this->helper->get_settings( 'thermal_custom_height', 150 );
		$bottom_buffer   = (int) $this->helper->get_settings( 'thermal_bottom_buffer', 4 );
		$logo_url        = $this->helper->get_settings( 'thermal_logo_url', '' );
		$company_name    = $this->helper->get_settings( 'thermal_company_name', 'Freshbox Fresh Food LLP' );
		$tax_info        = $this->helper->get_settings( 'thermal_tax_info', 'GSTIN: 19AAGFF4619Q1ZS | kolkatafish.com' );
		$contact_info    = $this->helper->get_settings( 'thermal_contact_info', '+91 7044476224 | +91 8348043021' );
		$order_prefix    = $this->helper->get_settings( 'thermal_order_prefix', 'FBKF' );
		$currency_symbol = $this->helper->get_settings( 'thermal_currency_symbol', '₹' );
		$footer_line_1   = $this->helper->get_settings( 'thermal_footer_line_1', 'Thank you for ordering!' );
		$footer_line_2   = $this->helper->get_settings( 'thermal_footer_line_2', 'Team KolkataFish' );
		$enable_qr       = $this->helper->get_settings( 'thermal_enable_qr', 'yes' );
		$default_qr_url  = KOLKATAFISH_SC_URL . 'assets/images/default-qr.jpg';
		$qr_url          = $this->helper->get_settings( 'thermal_qr_url', $default_qr_url );
		if ( empty( $qr_url ) ) {
			$qr_url = $default_qr_url;
		}
		$version_tag = defined( 'KOLKATAFISH_SC_VERSION' ) ? KOLKATAFISH_SC_VERSION : '1.3.4';
		$qr_url      = add_query_arg( array( 'v' => $version_tag . '.1' ), $qr_url );
		$autoprint   = $this->helper->get_settings( 'thermal_autoprint', 'yes' );

		$is_58mm         = ( '58mm' === $paper_width );
		$default_pwidth  = $is_58mm ? 46 : 68;
		$custom_pwidth   = (int) $this->helper->get_settings( 'thermal_printable_width', $default_pwidth );
		if ( $custom_pwidth <= 0 ) {
			$custom_pwidth = $default_pwidth;
		}
		$print_width     = $custom_pwidth . 'mm';
		$preview_width   = ( $custom_pwidth + 6 ) . 'mm';
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title><?php esc_html_e( 'Thermal Invoice Print', 'kolkatafish-shop-customizer' ); ?></title>
			<style>
				* {
					box-sizing: border-box;
					-webkit-print-color-adjust: exact;
					print-color-adjust: exact;
				}

				@page {
					margin: 0;
					<?php if ( 'custom' === $height_mode && $custom_height > 0 ) : ?>
					size: <?php echo esc_attr( ( $is_58mm ? '58mm ' : '80mm ' ) . $custom_height . 'mm' ); ?>;
					<?php endif; ?>
				}

				body {
					margin: 0;
					padding: 0;
					font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, Helvetica, sans-serif;
					color: #000;
					background: #f1f5f9;
					-webkit-font-smoothing: antialiased;
				}

				/* Screen preview & sticky toolbar */
				@media screen {
					.print-toolbar {
						position: sticky;
						top: 0;
						background: #0f172a;
						color: #ffffff;
						padding: 8px 16px;
						display: flex;
						justify-content: space-between;
						align-items: center;
						gap: 12px;
						box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
						z-index: 1000;
					}
					.toolbar-left {
						display: flex;
						align-items: center;
						gap: 10px;
					}
					.toolbar-btn {
						background: #2563eb;
						color: #ffffff;
						border: none;
						border-radius: 4px;
						padding: 8px 16px;
						font-size: 13px;
						font-weight: 600;
						cursor: pointer;
						display: inline-flex;
						align-items: center;
						gap: 6px;
						text-decoration: none;
					}
					.toolbar-btn:hover {
						background: #1d4ed8;
					}
					.toolbar-btn-close {
						background: #475569;
					}
					.toolbar-btn-close:hover {
						background: #334155;
					}
					.toolbar-info {
						font-size: 13px;
						color: #94a3b8;
					}
					.toolbar-tip {
						font-size: 11.5px;
						color: #94a3b8;
						text-align: center;
						line-height: 1.35;
					}
					.toolbar-tip strong {
						color: #f8fafc;
					}
					.thermal-invoice-container {
						display: flex;
						flex-direction: column;
						align-items: center;
						padding: 30px 15px;
						gap: 25px;
					}
					.thermal-invoice {
						background: #ffffff;
						width: <?php echo esc_attr( $preview_width ); ?>;
						padding: 6mm 4mm;
						box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
						border: 1px solid #cbd5e1;
						border-radius: 3px;
					}
				}

				/* Thermal receipt print layout */
				@media print {
					html, body {
						width: <?php echo esc_attr( $is_58mm ? '58mm' : '80mm' ); ?> !important;
						height: auto !important;
						min-height: 0 !important;
						margin: 0 !important;
						padding: 0 !important;
						background: #ffffff !important;
						color: #000000 !important;
						overflow: visible !important;
					}
					.no-print {
						display: none !important;
					}
					.thermal-invoice-container {
						display: block !important;
						width: 100% !important;
						height: auto !important;
						min-height: 0 !important;
						padding: 0 !important;
						margin: 0 !important;
					}
					.thermal-invoice {
						width: <?php echo esc_attr( $print_width ); ?> !important;
						max-width: <?php echo esc_attr( $print_width ); ?> !important;
						height: auto !important;
						min-height: 0 !important;
						margin: 0 !important;
						padding: 1mm 4mm 1mm 1mm !important;
						box-shadow: none !important;
						border: none !important;
						border-radius: 0 !important;
						page-break-after: always;
						break-after: page;
						page-break-inside: avoid;
						break-inside: avoid;
					}
					.thermal-invoice:last-child {
						page-break-after: auto !important;
						break-after: auto !important;
						margin-bottom: 0 !important;
						padding-bottom: 0 !important;
					}
				}

				/* Invoice contents typography */
				.thermal-invoice {
					font-size: 11.5px;
					line-height: 1.3;
					color: #000000;
				}

				.header-area {
					text-align: center;
					margin-bottom: 4px;
				}
				.header-logo img {
					max-width: 140px;
					max-height: 55px;
					height: auto;
					display: block;
					margin: 0 auto 4px;
				}
				.header-logo-text {
					display: inline-block;
					border: 2px solid #000;
					border-radius: 999px;
					padding: 3px 14px;
					font-weight: 800;
					font-size: 13px;
					letter-spacing: 0.5px;
					margin-bottom: 4px;
				}
				.company-name {
					font-size: 13px;
					font-weight: 700;
					margin-bottom: 1px;
				}
				.company-sub {
					font-size: 11px;
					line-height: 1.25;
				}

				.divider-solid {
					border-top: 1.5px solid #000000;
					margin: 5px 0;
				}

				.invoice-title-row {
					display: flex;
					justify-content: space-between;
					align-items: center;
					font-size: 13px;
					font-weight: 700;
					margin: 4px 0 5px;
					padding-right: 3px;
				}

				.customer-section {
					font-size: 11px;
					padding-right: 2px;
				}
				.customer-heading, .order-details-heading {
					font-size: 12px;
					font-weight: 700;
					text-transform: uppercase;
					margin-bottom: 2px;
				}
				.customer-name-phone {
					font-weight: 600;
					margin-bottom: 2px;
				}
				.customer-addr-line {
					line-height: 1.25;
				}
				.customer-meta-row {
					margin-top: 2px;
					font-size: 10.5px;
				}

				/* Items table */
				.items-table, .totals-table {
					width: 100%;
					border-collapse: collapse;
				}
				.items-table td {
					padding: 3px 0;
					vertical-align: top;
					font-size: 11px;
					line-height: 1.25;
				}
				.col-item-name {
					width: 63%;
					padding-right: 4px;
				}
				.item-title {
					font-weight: 600;
				}
				.item-meta-desc {
					font-size: 10px;
					color: #222;
					margin-top: 1px;
				}
				.col-item-qty {
					width: 10%;
					text-align: center;
					font-weight: 600;
				}
				.col-item-price {
					width: 27%;
					text-align: right;
					font-weight: 600;
					white-space: nowrap;
					padding-right: 3px;
				}

				/* Totals table */
				.totals-table td {
					padding: 2px 0;
					font-size: 11.5px;
					line-height: 1.3;
				}
				.total-label {
					text-align: left;
				}
				.total-val {
					text-align: right;
					font-weight: 600;
					white-space: nowrap;
					padding-right: 3px;
				}
				.grand-total-row td {
					padding: 4px 0 2px;
					font-size: 14.5px;
					font-weight: 800;
				}

				.payment-info {
					font-size: 11px;
					margin: 4px 0;
					padding-right: 2px;
				}

				.footer-area {
					text-align: center;
					margin: 6px 0 4px;
				}
				.footer-line-1 {
					font-size: 12px;
					font-weight: 700;
				}
				.footer-line-2 {
					font-size: 11px;
					margin-top: 1px;
				}

				.qr-area {
					text-align: center;
					margin-top: 6px;
					margin-bottom: 2px;
				}
				.qr-area img {
					width: 42mm;
					max-width: 100%;
					height: auto;
					display: block;
					margin: 0 auto;
				}
			</style>
		</head>
		<body>

			<!-- Screen Toolbar (hidden in print) -->
			<div class="print-toolbar no-print">
				<div class="toolbar-left">
					<button type="button" class="toolbar-btn" onclick="window.print();">
						<span>🖨️</span> <?php esc_html_e( 'Print Now', 'kolkatafish-shop-customizer' ); ?>
					</button>
					<span class="toolbar-info">
						<?php
						/* translators: 1: number of orders, 2: paper width */
						printf( esc_html__( '%1$d Order(s) (%2$s)', 'kolkatafish-shop-customizer' ), count( $orders ), esc_html( $paper_width ) );
						?>
						<span id="kolkatafish-calc-size-info"></span>
					</span>
				</div>
				<div class="toolbar-tip">
					💡 <strong>Print Tip:</strong> In print preview, set <strong>Margins: None</strong> & uncheck <strong>Headers and Footers</strong> to avoid extra blank paper roll feed.
				</div>
				<div class="toolbar-right">
					<button type="button" class="toolbar-btn toolbar-btn-close" onclick="window.close();">
						<?php esc_html_e( 'Close', 'kolkatafish-shop-customizer' ); ?>
					</button>
				</div>
			</div>

			<div class="thermal-invoice-container">
				<?php foreach ( $orders as $order ) : ?>
					<?php
					$order_id   = $order->get_id();
					$order_num  = $order->get_order_number();
					$invoice_num = ( ! empty( $order_prefix ) && strpos( $order_num, $order_prefix ) !== 0 ) ? ( $order_prefix . $order_num ) : $order_num;

					// Customer Information.
					$first_name = $order->get_shipping_first_name() ?: $order->get_billing_first_name();
					$last_name  = $order->get_shipping_last_name() ?: $order->get_billing_last_name();
					$cust_name  = trim( $first_name . ' ' . $last_name );
					if ( empty( $cust_name ) ) {
						$cust_name = __( 'Customer', 'kolkatafish-shop-customizer' );
					}

					$phone      = $order->get_billing_phone();
					$name_phone = $cust_name . ( ! empty( $phone ) ? ' | ' . $phone : '' );

					$addr_1   = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
					$addr_2   = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
					$city     = $order->get_shipping_city() ?: $order->get_billing_city();
					$state    = $order->get_shipping_state() ?: $order->get_billing_state();
					$postcode = $order->get_shipping_postcode() ?: $order->get_billing_postcode();

					$city_parts = array();
					if ( ! empty( $city ) ) {
						$city_parts[] = $city;
					}
					if ( ! empty( $state ) ) {
						$city_parts[] = $state;
					}
					$city_line = implode( ', ', $city_parts );
					if ( ! empty( $postcode ) ) {
						$city_line = ( ! empty( $city_line ) ? $city_line . ' - ' : '' ) . $postcode;
					}

					// Delivery Slot & Notes.
					$delivery_date = $order->get_meta( '_delivery_date' );
					$delivery_time = $order->get_meta( '_delivery_time' );
					$customer_note = $order->get_customer_note();

					// Order Line Items & Fees.
					$items = $order->get_items();
					$fees  = $order->get_fees();

					// Calculate subtotal before discounts to match receipt layout.
					$calc_subtotal = (float) $order->get_subtotal();
					foreach ( $fees as $fee ) {
						$calc_subtotal += (float) $fee->get_total();
					}

					$discount_total = (float) $order->get_discount_total();
					$shipping_total = (float) $order->get_shipping_total();
					$grand_total    = (float) $order->get_total();
					$payment_method = $order->get_payment_method_title();
					if ( empty( $payment_method ) ) {
						$payment_method = __( 'N/A', 'kolkatafish-shop-customizer' );
					}
					?>

					<div class="thermal-invoice">
						<!-- Header / Logo -->
						<div class="header-area">
							<?php if ( ! empty( $logo_url ) ) : ?>
								<div class="header-logo">
									<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>" />
								</div>
							<?php else : ?>
								<div class="header-logo-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></div>
							<?php endif; ?>

							<?php if ( ! empty( $company_name ) ) : ?>
								<div class="company-name"><?php echo esc_html( $company_name ); ?></div>
							<?php endif; ?>

							<?php if ( ! empty( $tax_info ) ) : ?>
								<div class="company-sub"><?php echo esc_html( $tax_info ); ?></div>
							<?php endif; ?>

							<?php if ( ! empty( $contact_info ) ) : ?>
								<div class="company-sub"><?php echo esc_html( $contact_info ); ?></div>
							<?php endif; ?>
						</div>

						<div class="divider-solid"></div>

						<!-- Invoice & Order Number -->
						<div class="invoice-title-row">
							<span><?php esc_html_e( 'INVOICE', 'kolkatafish-shop-customizer' ); ?></span>
							<span><?php echo esc_html( $invoice_num ); ?></span>
						</div>

						<!-- Customer Section -->
						<div class="customer-section">
							<div class="customer-heading"><?php esc_html_e( 'CUSTOMER', 'kolkatafish-shop-customizer' ); ?></div>
							<div class="customer-name-phone"><?php echo esc_html( $name_phone ); ?></div>
							<?php if ( ! empty( $addr_1 ) ) : ?>
								<div class="customer-addr-line"><?php echo esc_html( $addr_1 ); ?></div>
							<?php endif; ?>
							<?php if ( ! empty( $addr_2 ) ) : ?>
								<div class="customer-addr-line"><?php echo esc_html( $addr_2 ); ?></div>
							<?php endif; ?>
							<?php if ( ! empty( $city_line ) ) : ?>
								<div class="customer-addr-line"><?php echo esc_html( $city_line ); ?></div>
							<?php endif; ?>

							<?php if ( ! empty( $delivery_date ) ) : ?>
								<div class="customer-meta-row">
									<strong><?php esc_html_e( 'Delivery:', 'kolkatafish-shop-customizer' ); ?></strong>
									<?php echo esc_html( $delivery_date . ( $delivery_time ? ' (' . $delivery_time . ')' : '' ) ); ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $customer_note ) ) : ?>
								<div class="customer-meta-row">
									<strong><?php esc_html_e( 'Note:', 'kolkatafish-shop-customizer' ); ?></strong>
									<?php echo esc_html( $customer_note ); ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="divider-solid"></div>

						<!-- Order Details -->
						<div class="order-details-heading"><?php esc_html_e( 'ORDER DETAILS', 'kolkatafish-shop-customizer' ); ?></div>

						<table class="items-table">
							<tbody>
								<?php foreach ( $items as $item_id => $item ) : ?>
									<?php
									$item_name  = $item->get_name();
									$item_qty   = $item->get_quantity();
									$item_total = $item->get_subtotal();

									$formatted_meta = $item->get_formatted_meta_data( '_' );
									$meta_lines     = array();
									foreach ( $formatted_meta as $meta ) {
										$val = wp_strip_all_tags( $meta->display_value );
										if ( ! empty( $val ) ) {
											$meta_lines[] = $val;
										}
									}
									?>
									<tr>
										<td class="col-item-name">
											<span class="item-title"><?php echo esc_html( $item_name ); ?></span>
											<?php if ( ! empty( $meta_lines ) ) : ?>
												<div class="item-meta-desc"><?php echo esc_html( implode( ', ', $meta_lines ) ); ?></div>
											<?php endif; ?>
										</td>
										<td class="col-item-qty"><?php echo esc_html( $item_qty ); ?></td>
										<td class="col-item-price"><?php echo esc_html( $this->format_price( $item_total, $currency_symbol ) ); ?></td>
									</tr>
								<?php endforeach; ?>

								<?php foreach ( $fees as $fee_id => $fee ) : ?>
									<tr>
										<td class="col-item-name">
											<span class="item-title"><?php echo esc_html( $fee->get_name() ); ?></span>
										</td>
										<td class="col-item-qty">1</td>
										<td class="col-item-price"><?php echo esc_html( $this->format_price( $fee->get_total(), $currency_symbol ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>

						<div class="divider-solid"></div>

						<!-- Subtotal, Discount, Shipping -->
						<table class="totals-table">
							<tbody>
								<tr>
									<td class="total-label"><?php esc_html_e( 'Subtotal', 'kolkatafish-shop-customizer' ); ?></td>
									<td class="total-val"><?php echo esc_html( $this->format_price( $calc_subtotal, $currency_symbol ) ); ?></td>
								</tr>

								<?php if ( $discount_total > 0 ) : ?>
									<tr>
										<td class="total-label"><?php esc_html_e( 'Discount', 'kolkatafish-shop-customizer' ); ?></td>
										<td class="total-val"><?php echo esc_html( $this->format_price( -$discount_total, $currency_symbol ) ); ?></td>
									</tr>
								<?php endif; ?>

								<tr>
									<td class="total-label"><?php esc_html_e( 'Shipping', 'kolkatafish-shop-customizer' ); ?></td>
									<td class="total-val">
										<?php
										if ( $shipping_total <= 0 ) {
											esc_html_e( 'FREE', 'kolkatafish-shop-customizer' );
										} else {
											echo esc_html( $this->format_price( $shipping_total, $currency_symbol ) );
										}
										?>
									</td>
								</tr>
							</tbody>
						</table>

						<div class="divider-solid"></div>

						<!-- Grand Total & Payment Method -->
						<table class="totals-table grand-total-table">
							<tbody>
								<tr class="grand-total-row">
									<td class="total-label"><?php esc_html_e( 'TOTAL', 'kolkatafish-shop-customizer' ); ?></td>
									<td class="total-val"><?php echo esc_html( $this->format_price( $grand_total, $currency_symbol ) ); ?></td>
								</tr>
							</tbody>
						</table>

						<div class="payment-info">
							<?php
							/* translators: %s: payment method */
							printf( esc_html__( 'Payment: %s', 'kolkatafish-shop-customizer' ), esc_html( $payment_method ) );
							?>
						</div>

						<div class="divider-solid"></div>

						<!-- Footer Text -->
						<div class="footer-area">
							<?php if ( ! empty( $footer_line_1 ) ) : ?>
								<div class="footer-line-1"><?php echo esc_html( $footer_line_1 ); ?></div>
							<?php endif; ?>
							<?php if ( ! empty( $footer_line_2 ) ) : ?>
								<div class="footer-line-2"><?php echo esc_html( $footer_line_2 ); ?></div>
							<?php endif; ?>
						</div>

						<!-- QR Code at Bottom -->
						<?php if ( 'yes' === $enable_qr && ! empty( $qr_url ) ) : ?>
							<div class="qr-area">
								<img src="<?php echo esc_url( $qr_url ); ?>" alt="<?php esc_attr_e( 'UPI QR Code', 'kolkatafish-shop-customizer' ); ?>" />
							</div>
						<?php endif; ?>
					</div>

				<?php endforeach; ?>
			</div>

			<script>
				(function() {
					var heightMode   = '<?php echo esc_js( $height_mode ); ?>';
					var paperWidth   = '<?php echo esc_js( $is_58mm ? '58mm' : '80mm' ); ?>';
					var bottomBuffer = <?php echo (int) $bottom_buffer; ?>;
					var customHeight = <?php echo (int) $custom_height; ?>;

					function applyPageDimensions() {
						if (heightMode === 'driver') {
							return;
						}

						var targetHeightMm = customHeight;

						if (heightMode === 'auto') {
							var invoices = document.querySelectorAll('.thermal-invoice');
							if (!invoices.length) {
								return;
							}

							var maxHeightMm = 0;
							invoices.forEach(function(inv) {
								var rect = inv.getBoundingClientRect();
								// Convert CSS pixels to millimeters (1 CSS in = 96px = 25.4mm)
								var calculatedMm = Math.ceil((rect.height * 25.4) / 96);
								if (calculatedMm > maxHeightMm) {
									maxHeightMm = calculatedMm;
								}
							});

							if (maxHeightMm > 0) {
								targetHeightMm = maxHeightMm + bottomBuffer;
							}
						}

						if (targetHeightMm > 0) {
							var styleEl = document.getElementById('kolkatafish-dynamic-page-size');
							if (!styleEl) {
								styleEl = document.createElement('style');
								styleEl.id = 'kolkatafish-dynamic-page-size';
								document.head.appendChild(styleEl);
							}
							styleEl.textContent = '@page { size: ' + paperWidth + ' ' + targetHeightMm + 'mm !important; margin: 0 !important; }';

							var noticeEl = document.getElementById('kolkatafish-calc-size-info');
							if (noticeEl) {
								noticeEl.textContent = ' [Cut: ~' + targetHeightMm + 'mm]';
							}
						}
					}

					document.addEventListener('DOMContentLoaded', applyPageDimensions);

					window.addEventListener('load', function() {
						applyPageDimensions();
						<?php if ( 'yes' === $autoprint ) : ?>
						setTimeout(function() {
							applyPageDimensions();
							window.print();
						}, 350);
						<?php endif; ?>
					});

					window.addEventListener('beforeprint', applyPageDimensions);

					var images = document.querySelectorAll('.thermal-invoice img');
					images.forEach(function(img) {
						if (!img.complete) {
							img.addEventListener('load', applyPageDimensions);
						}
					});
				})();
			</script>
		</body>
		</html>
		<?php
	}
}

