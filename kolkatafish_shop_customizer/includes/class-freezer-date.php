<?php
/**
 * Freezer Date class.
 *
 * Adds a Freezer Date column and quick-edit popup modal to the WooCommerce
 * Products list table, plus a 1.5" x 1.5" thermal label print endpoint.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Freezer_Date
 */
class Freezer_Date {

	const META_KEY    = '_kf_freezer_date';
	const AJAX_ACTION = 'kolkatafish_sc_save_freezer_date';
	const PRINT_ACT   = 'kolkatafish_sc_print_freezer_label';
	const NONCE_SAVE  = 'kolkatafish_sc_freezer_date_nonce';
	const NONCE_PRINT = 'kolkatafish_sc_print_freezer_label_nonce';

	/**
	 * Register WordPress & WooCommerce hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'manage_edit-product_columns', array( $this, 'add_product_column' ), 25 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_product_column' ), 25, 2 );
		add_action( 'admin_head-edit.php', array( $this, 'output_admin_styles' ) );
		add_action( 'admin_footer-edit.php', array( $this, 'output_modal_and_script' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_save_freezer_date' ) );
		add_action( 'admin_post_' . self::PRINT_ACT, array( $this, 'handle_print_label' ) );
	}

	/**
	 * Check whether the current screen is the WooCommerce Products list table.
	 *
	 * @return bool
	 */
	private function is_products_list_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		return $screen && 'edit-product' === $screen->id;
	}

	/**
	 * Add the Freezer Date column to the WooCommerce Products list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_product_column( $columns ) {
		$new_columns = array();
		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'is_in_stock' === $key && ! isset( $new_columns['kf_freezer_date'] ) ) {
				$new_columns['kf_freezer_date'] = __( 'Freezer Date', 'kolkatafish-shop-customizer' );
			}
		}

		if ( ! isset( $new_columns['kf_freezer_date'] ) ) {
			$new_columns['kf_freezer_date'] = __( 'Freezer Date', 'kolkatafish-shop-customizer' );
		}

		return $new_columns;
	}

	/**
	 * Render the Freezer Date cell inside each product row.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product post ID.
	 * @return void
	 */
	public function render_product_column( $column, $post_id ) {
		if ( 'kf_freezer_date' !== $column ) {
			return;
		}

		$post_id      = absint( $post_id );
		$raw_date     = (string) get_post_meta( $post_id, self::META_KEY, true );
		$display_date = $this->format_display_date( $raw_date );
		$product_name = wp_strip_all_tags( get_the_title( $post_id ) );
		$print_url    = $this->get_print_url( $post_id );
		?>
		<div class="kf-freezer-cell" data-product-id="<?php echo esc_attr( $post_id ); ?>">
			<span class="kf-freezer-date-text <?php echo '' === $raw_date ? 'is-empty' : ''; ?>">
				<?php echo '' !== $display_date ? esc_html( $display_date ) : '&mdash;'; ?>
			</span>
			<div class="kf-freezer-actions">
				<button
					type="button"
					class="button button-small kf-freezer-edit-btn"
					title="<?php echo '' !== $raw_date ? esc_attr__( 'Update Freezer Date', 'kolkatafish-shop-customizer' ) : esc_attr__( 'Add Freezer Date', 'kolkatafish-shop-customizer' ); ?>"
					data-product-id="<?php echo esc_attr( $post_id ); ?>"
					data-product-name="<?php echo esc_attr( $product_name ); ?>"
					data-date="<?php echo esc_attr( $raw_date ); ?>"
					data-print-url="<?php echo esc_url( $print_url ); ?>"
				>
					<span class="dashicons dashicons-calendar-alt"></span>
				</button>
				<a
					href="<?php echo esc_url( $print_url ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					class="button button-small kf-freezer-print-btn <?php echo '' === $raw_date ? 'is-hidden' : ''; ?>"
					title="<?php esc_attr_e( 'Print 1.5" x 1.5" Freezer Date Label', 'kolkatafish-shop-customizer' ); ?>"
				>
					<span class="dashicons dashicons-printer"></span>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Output inline CSS for the column and popup modal on the Products list screen.
	 *
	 * @return void
	 */
	public function output_admin_styles() {
		if ( ! $this->is_products_list_screen() ) {
			return;
		}
		?>
		<style id="kf-freezer-date-styles">
			.column-kf_freezer_date {
				width: 135px;
			}
			.kf-freezer-cell {
				display: flex;
				flex-direction: column;
				gap: 4px;
			}
			.kf-freezer-date-text {
				font-weight: 600;
				font-size: 12px;
				color: #1d2327;
			}
			.kf-freezer-date-text.is-empty {
				font-weight: 400;
				color: #8c8f94;
			}
			.kf-freezer-actions {
				display: flex;
				align-items: center;
				gap: 4px;
			}
			.kf-freezer-actions .button-small {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				padding: 0 6px;
				min-height: 26px;
				line-height: 1;
			}
			.kf-freezer-actions .dashicons {
				font-size: 15px;
				width: 15px;
				height: 15px;
				line-height: 15px;
			}
			.kf-freezer-print-btn.is-hidden {
				display: none !important;
			}

			/* Modal overlay */
			#kf-freezer-modal-backdrop {
				display: none;
				position: fixed;
				inset: 0;
				background: rgba(0, 0, 0, 0.45);
				z-index: 100100;
				align-items: center;
				justify-content: center;
				padding: 16px;
			}
			#kf-freezer-modal-backdrop.is-open {
				display: flex;
			}
			#kf-freezer-modal {
				background: #fff;
				border-radius: 6px;
				box-shadow: 0 8px 30px rgba(0, 0, 0, 0.22);
				width: 100%;
				max-width: 400px;
				overflow: hidden;
			}
			.kf-freezer-modal-header {
				display: flex;
				align-items: center;
				justify-content: space-between;
				padding: 14px 18px;
				border-bottom: 1px solid #dcdcde;
			}
			.kf-freezer-modal-header h2 {
				margin: 0;
				font-size: 16px;
				line-height: 1.3;
			}
			.kf-freezer-modal-close {
				background: none;
				border: 0;
				font-size: 20px;
				line-height: 1;
				color: #646970;
				cursor: pointer;
				padding: 2px 6px;
			}
			.kf-freezer-modal-close:hover {
				color: #1d2327;
			}
			.kf-freezer-modal-body {
				padding: 18px;
			}
			.kf-freezer-product-label {
				font-weight: 600;
				margin: 0 0 12px;
				color: #1d2327;
				font-size: 13px;
			}
			.kf-freezer-modal-body label {
				display: block;
				font-size: 12px;
				font-weight: 600;
				margin-bottom: 6px;
				color: #2c3338;
			}
			#kf-freezer-date-input {
				width: 100%;
				padding: 6px 10px;
				font-size: 14px;
			}
			.kf-freezer-hint {
				margin: 8px 0 0;
				font-size: 11px;
				color: #646970;
			}
			#kf-freezer-modal-status {
				margin-top: 10px;
				font-size: 12px;
				min-height: 16px;
			}
			#kf-freezer-modal-status.is-error {
				color: #b32d2e;
			}
			#kf-freezer-modal-status.is-success {
				color: #007017;
			}
			.kf-freezer-modal-footer {
				display: flex;
				align-items: center;
				justify-content: space-between;
				gap: 8px;
				padding: 12px 18px;
				background: #f6f7f7;
				border-top: 1px solid #dcdcde;
			}
			.kf-freezer-modal-footer-right {
				display: flex;
				align-items: center;
				gap: 8px;
			}
			#kf-freezer-clear-btn {
				color: #b32d2e;
				text-decoration: none;
				font-size: 12px;
				cursor: pointer;
				background: none;
				border: 0;
				padding: 0;
			}
			#kf-freezer-clear-btn.is-hidden {
				visibility: hidden;
			}
		</style>
		<?php
	}

	/**
	 * Output the Freezer Date modal markup and JS controller on the Products list screen.
	 *
	 * @return void
	 */
	public function output_modal_and_script() {
		if ( ! $this->is_products_list_screen() ) {
			return;
		}

		$nonce      = wp_create_nonce( self::NONCE_SAVE );
		$ajax_url   = admin_url( 'admin-ajax.php' );
		$today_date = wp_date( 'Y-m-d', null, new \DateTimeZone( 'Asia/Kolkata' ) );
		?>
		<div id="kf-freezer-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="kf-freezer-modal-title">
			<div id="kf-freezer-modal">
				<div class="kf-freezer-modal-header">
					<h2 id="kf-freezer-modal-title"><?php esc_html_e( 'Freezer Date', 'kolkatafish-shop-customizer' ); ?></h2>
					<button type="button" class="kf-freezer-modal-close" aria-label="<?php esc_attr_e( 'Close', 'kolkatafish-shop-customizer' ); ?>">&times;</button>
				</div>
				<div class="kf-freezer-modal-body">
					<p class="kf-freezer-product-label" id="kf-freezer-product-name"></p>
					<label for="kf-freezer-date-input"><?php esc_html_e( 'Select Freezer Date', 'kolkatafish-shop-customizer' ); ?></label>
					<input type="date" id="kf-freezer-date-input" value="<?php echo esc_attr( $today_date ); ?>" />
					<p class="kf-freezer-hint"><?php esc_html_e( 'Prints on 1.5" × 1.5" thermal label printer.', 'kolkatafish-shop-customizer' ); ?></p>
					<div id="kf-freezer-modal-status"></div>
				</div>
				<div class="kf-freezer-modal-footer">
					<button type="button" id="kf-freezer-clear-btn" class="is-hidden"><?php esc_html_e( 'Clear date', 'kolkatafish-shop-customizer' ); ?></button>
					<div class="kf-freezer-modal-footer-right">
						<button type="button" class="button" id="kf-freezer-save-btn"><?php esc_html_e( 'Save', 'kolkatafish-shop-customizer' ); ?></button>
						<button type="button" class="button button-primary" id="kf-freezer-save-print-btn"><?php esc_html_e( 'Save & Print', 'kolkatafish-shop-customizer' ); ?></button>
					</div>
				</div>
			</div>
		</div>

		<script id="kf-freezer-date-script">
		(function () {
			const ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
			const nonce = <?php echo wp_json_encode( $nonce ); ?>;
			const action = <?php echo wp_json_encode( self::AJAX_ACTION ); ?>;
			const today = <?php echo wp_json_encode( $today_date ); ?>;

			const backdrop = document.getElementById('kf-freezer-modal-backdrop');
			const closeBtn = backdrop.querySelector('.kf-freezer-modal-close');
			const productNameEl = document.getElementById('kf-freezer-product-name');
			const dateInput = document.getElementById('kf-freezer-date-input');
			const statusEl = document.getElementById('kf-freezer-modal-status');
			const clearBtn = document.getElementById('kf-freezer-clear-btn');
			const saveBtn = document.getElementById('kf-freezer-save-btn');
			const savePrintBtn = document.getElementById('kf-freezer-save-print-btn');

			let activeProductId = null;

			function setStatus(msg, type) {
				statusEl.textContent = msg || '';
				statusEl.className = type ? 'is-' + type : '';
			}

			function setBusy(busy) {
				saveBtn.disabled = busy;
				savePrintBtn.disabled = busy;
				clearBtn.disabled = busy;
			}

			function openModal(btn) {
				activeProductId = btn.dataset.productId;
				const currentDate = btn.dataset.date || '';
				productNameEl.textContent = btn.dataset.productName || ('Product #' + activeProductId);
				dateInput.value = currentDate || today;
				clearBtn.classList.toggle('is-hidden', !currentDate);
				setStatus('', '');
				backdrop.classList.add('is-open');
				setTimeout(function () {
					dateInput.focus();
				}, 20);
			}

			function closeModal() {
				backdrop.classList.remove('is-open');
				activeProductId = null;
				setStatus('', '');
			}

			function updateRowUI(productId, rawDate, displayDate, printUrl) {
				const cell = document.querySelector('.kf-freezer-cell[data-product-id="' + productId + '"]');
				if (!cell) return;

				const textEl = cell.querySelector('.kf-freezer-date-text');
				const editBtn = cell.querySelector('.kf-freezer-edit-btn');
				const printBtn = cell.querySelector('.kf-freezer-print-btn');

				if (rawDate) {
					textEl.textContent = displayDate;
					textEl.classList.remove('is-empty');
					editBtn.dataset.date = rawDate;
					editBtn.title = 'Update Freezer Date';
					printBtn.href = printUrl;
					printBtn.classList.remove('is-hidden');
				} else {
					textEl.innerHTML = '&mdash;';
					textEl.classList.add('is-empty');
					editBtn.dataset.date = '';
					editBtn.title = 'Add Freezer Date';
					printBtn.classList.add('is-hidden');
				}
			}

			async function saveDate(freezerDate, openPrint) {
				if (!activeProductId) return;
				if (openPrint && !freezerDate) {
					setStatus('Please select a freezer date first.', 'error');
					return;
				}

				setBusy(true);
				setStatus('Saving...', '');

				const formData = new FormData();
				formData.append('action', action);
				formData.append('_wpnonce', nonce);
				formData.append('product_id', activeProductId);
				formData.append('freezer_date', freezerDate);

				try {
					const response = await fetch(ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						body: formData,
					});
					const json = await response.json();

					if (!json || !json.success) {
						setStatus((json && json.data && json.data.message) ? json.data.message : 'Failed to save freezer date.', 'error');
						setBusy(false);
						return;
					}

					const data = json.data;
					updateRowUI(activeProductId, data.raw_date, data.display_date, data.print_url);
					setBusy(false);

					if (openPrint && data.print_url) {
						window.open(data.print_url, '_blank', 'noopener,noreferrer');
						closeModal();
					} else {
						setStatus(data.raw_date ? 'Freezer date saved.' : 'Freezer date cleared.', 'success');
						clearBtn.classList.toggle('is-hidden', !data.raw_date);
						setTimeout(closeModal, 450);
					}
				} catch (err) {
					setStatus('Network error while saving freezer date.', 'error');
					setBusy(false);
				}
			}

			document.addEventListener('click', function (e) {
				const editBtn = e.target.closest('.kf-freezer-edit-btn');
				if (editBtn) {
					e.preventDefault();
					openModal(editBtn);
				}
			});

			closeBtn.addEventListener('click', closeModal);
			backdrop.addEventListener('click', function (e) {
				if (e.target === backdrop) {
					closeModal();
				}
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
					closeModal();
				}
			});

			saveBtn.addEventListener('click', function () {
				saveDate(dateInput.value.trim(), false);
			});
			savePrintBtn.addEventListener('click', function () {
				saveDate(dateInput.value.trim(), true);
			});
			clearBtn.addEventListener('click', function () {
				saveDate('', false);
			});
		})();
		</script>
		<?php
	}

	/**
	 * AJAX handler to save or clear a product's freezer date.
	 *
	 * @return void
	 */
	public function ajax_save_freezer_date() {
		if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'kolkatafish-shop-customizer' ) ), 403 );
		}

		check_ajax_referer( self::NONCE_SAVE, '_wpnonce' );

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$freezer_date = isset( $_POST['freezer_date'] ) ? sanitize_text_field( wp_unslash( $_POST['freezer_date'] ) ) : '';

		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'kolkatafish-shop-customizer' ) ), 400 );
		}

		if ( '' === $freezer_date ) {
			delete_post_meta( $product_id, self::META_KEY );
			wp_send_json_success( array(
				'raw_date'     => '',
				'display_date' => '',
				'print_url'    => $this->get_print_url( $product_id ),
			) );
		}

		if ( ! $this->is_valid_iso_date( $freezer_date ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid date.', 'kolkatafish-shop-customizer' ) ), 400 );
		}

		update_post_meta( $product_id, self::META_KEY, $freezer_date );

		wp_send_json_success( array(
			'raw_date'     => $freezer_date,
			'display_date' => $this->format_display_date( $freezer_date ),
			'print_url'    => $this->get_print_url( $product_id ),
		) );
	}

	/**
	 * Render a standalone 1.5" x 1.5" thermal label print page for a product's freezer date.
	 *
	 * @return void
	 */
	public function handle_print_label() {
		if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'kolkatafish-shop-customizer' ) );
		}

		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
		$nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_PRINT ) ) {
			wp_die( esc_html__( 'Invalid print link. Please refresh the Products page and try again.', 'kolkatafish-shop-customizer' ) );
		}

		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			wp_die( esc_html__( 'Invalid product.', 'kolkatafish-shop-customizer' ) );
		}

		$raw_date = (string) get_post_meta( $product_id, self::META_KEY, true );
		if ( '' === $raw_date ) {
			wp_die( esc_html__( 'No freezer date is set for this product yet.', 'kolkatafish-shop-customizer' ) );
		}

		$product_name = wp_strip_all_tags( get_the_title( $product_id ) );
		$display_date = $this->format_display_date( $raw_date );
		$sku          = '';
		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
			if ( $product instanceof \WC_Product ) {
				$sku = trim( (string) $product->get_sku() );
			}
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
			<meta charset="UTF-8" />
			<meta name="viewport" content="width=device-width, initial-scale=1.0" />
			<title><?php echo esc_html( sprintf( 'Freezer Label - %s', $product_name ) ); ?></title>
			<style>
				@page {
					size: 1.5in 1.5in;
					margin: 0;
				}
				* {
					box-sizing: border-box;
				}
				html, body {
					margin: 0;
					padding: 0;
					background: #f0f0f1;
					font-family: Arial, Helvetica, sans-serif;
					color: #000;
				}
				.kf-toolbar {
					display: flex;
					align-items: center;
					justify-content: center;
					gap: 10px;
					padding: 12px;
					background: #fff;
					border-bottom: 1px solid #dcdcde;
				}
				.kf-toolbar button {
					padding: 7px 14px;
					font-size: 13px;
					font-weight: 600;
					border-radius: 4px;
					border: 1px solid #2271b1;
					background: #2271b1;
					color: #fff;
					cursor: pointer;
				}
				.kf-toolbar button.secondary {
					background: #fff;
					color: #2271b1;
				}
				.kf-preview-wrap {
					display: flex;
					justify-content: center;
					padding: 24px 12px;
				}
				.kf-label {
					width: 1.5in;
					height: 1.5in;
					background: #fff;
					border: 1px dashed #999;
					padding: 0.08in;
					display: flex;
					flex-direction: column;
					align-items: center;
					justify-content: space-between;
					text-align: center;
					overflow: hidden;
				}
				.kf-brand {
					font-size: 7.5pt;
					font-weight: 700;
					letter-spacing: 0.5px;
					text-transform: uppercase;
					border-bottom: 1.5px solid #000;
					width: 100%;
					padding-bottom: 2px;
				}
				.kf-product-name {
					font-size: 9pt;
					font-weight: 700;
					line-height: 1.15;
					display: -webkit-box;
					-webkit-line-clamp: 3;
					-webkit-box-orient: vertical;
					overflow: hidden;
					word-break: break-word;
					margin: 3px 0;
				}
				.kf-date-box {
					width: 100%;
					border: 1.5px solid #000;
					border-radius: 3px;
					padding: 3px 4px;
				}
				.kf-date-heading {
					font-size: 6pt;
					font-weight: 700;
					letter-spacing: 0.5px;
					text-transform: uppercase;
					line-height: 1.15;
					margin-bottom: 1px;
				}
				.kf-date-value {
					font-size: 10pt;
					font-weight: 800;
					line-height: 1.15;
				}
				.kf-sku {
					font-size: 6.5pt;
					font-weight: 600;
					line-height: 1;
				}
				@media print {
					html, body {
						width: 1.5in;
						height: 1.5in;
						background: #fff;
					}
					.kf-toolbar {
						display: none !important;
					}
					.kf-preview-wrap {
						padding: 0;
						display: block;
					}
					.kf-label {
						border: none;
					}
				}
			</style>
		</head>
		<body>
			<div class="kf-toolbar">
				<button type="button" onclick="window.print();"><?php esc_html_e( 'Print Label (1.5" × 1.5")', 'kolkatafish-shop-customizer' ); ?></button>
				<button type="button" class="secondary" onclick="window.close();"><?php esc_html_e( 'Close', 'kolkatafish-shop-customizer' ); ?></button>
			</div>
			<div class="kf-preview-wrap">
				<div class="kf-label">
					<div class="kf-brand">KolkataFish</div>
					<div class="kf-product-name"><?php echo esc_html( $product_name ); ?></div>
					<div class="kf-date-box">
						<div class="kf-date-heading"><?php esc_html_e( 'Freezer Date', 'kolkatafish-shop-customizer' ); ?></div>
						<div class="kf-date-value"><?php echo esc_html( $display_date ); ?></div>
					</div>
					<?php if ( '' !== $sku ) : ?>
						<div class="kf-sku"><?php echo esc_html( 'SKU: ' . $sku ); ?></div>
					<?php endif; ?>
				</div>
			</div>
			<script>
				window.addEventListener('load', function () {
					setTimeout(function () {
						window.print();
					}, 250);
				});
			</script>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Build the admin print endpoint URL for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private function get_print_url( $product_id ) {
		return add_query_arg(
			array(
				'action'     => self::PRINT_ACT,
				'product_id' => absint( $product_id ),
				'_wpnonce'   => wp_create_nonce( self::NONCE_PRINT ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Validate strict YYYY-MM-DD date string.
	 *
	 * @param string $date Date string.
	 * @return bool
	 */
	private function is_valid_iso_date( $date ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Format an ISO Y-m-d date for display (e.g. "20 Dec 2026").
	 *
	 * @param string $raw_date ISO date string.
	 * @return string
	 */
	private function format_display_date( $raw_date ) {
		if ( '' === $raw_date || ! $this->is_valid_iso_date( $raw_date ) ) {
			return '';
		}
		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d', $raw_date, new \DateTimeZone( 'Asia/Kolkata' ) );
		if ( ! $dt ) {
			return $raw_date;
		}
		return $dt->format( 'd M Y' );
	}
}
