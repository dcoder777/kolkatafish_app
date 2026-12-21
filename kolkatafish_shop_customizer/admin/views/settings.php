<?php
/**
 * Settings page.
 *
 * @package KolkataFish\ShopCustomizer
 */

defined( 'ABSPATH' ) || exit;

$settings = $this->helper->get_settings();
$message  = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>

<div class="wrap">
	<h2><?php esc_html_e( 'Settings', 'kolkatafish-shop-customizer' ); ?></h2>

	<?php if ( 'saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'kolkatafish-shop-customizer' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'kolkatafish_sc_save_settings', '_wpnonce' ); ?>
		<input type="hidden" name="action" value="kolkatafish_sc_save_settings" />

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Pincode Popup', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_popup" value="yes" <?php checked( $settings['enable_popup'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Show pincode verification popup for new visitors.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Minimum Order Validation', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_minimum_order" value="yes" <?php checked( $settings['enable_minimum_order'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Enforce minimum order value during checkout.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Block Shopping Until Verification', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="block_shopping" value="yes" <?php checked( $settings['block_shopping'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Prevent add-to-cart until pincode is verified.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="storage_expiry"><?php esc_html_e( 'Storage Expiry (days)', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<input type="number" id="storage_expiry" name="storage_expiry" value="<?php echo esc_attr( $settings['storage_expiry'] ?? 30 ); ?>" min="1" max="365" class="small-text" />
						<p class="description"><?php esc_html_e( 'How many days before the pincode verification expires in the browser.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="popup_title"><?php esc_html_e( 'Popup Title', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<input type="text" id="popup_title" name="popup_title" value="<?php echo esc_attr( $settings['popup_title'] ?? '' ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="popup_description"><?php esc_html_e( 'Popup Description', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<textarea id="popup_description" name="popup_description" rows="3" class="large-text"><?php echo esc_textarea( $settings['popup_description'] ?? '' ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="invalid_pincode_message"><?php esc_html_e( 'Invalid Pincode Message', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<input type="text" id="invalid_pincode_message" name="invalid_pincode_message" value="<?php echo esc_attr( $settings['invalid_pincode_message'] ?? '' ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="popup_button_text"><?php esc_html_e( 'Popup Button Text', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<input type="text" id="popup_button_text" name="popup_button_text" value="<?php echo esc_attr( $settings['popup_button_text'] ?? '' ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Allow Guest Checkout', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="allow_guest_checkout" value="yes" <?php checked( $settings['allow_guest_checkout'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Allow guest users to checkout without verifying pincode.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Mobile Number Validation', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_mobile_validation" value="yes" <?php checked( $settings['enable_mobile_validation'] ?? 'no', 'yes' ); ?> />
							<?php esc_html_e( 'Validate billing phone is a 10-digit Indian mobile number during checkout.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="mobile_validation_message"><?php esc_html_e( 'Mobile Validation Error Message', 'kolkatafish-shop-customizer' ); ?></label>
					</th>
					<td>
						<input type="text" id="mobile_validation_message" name="mobile_validation_message" value="<?php echo esc_attr( $settings['mobile_validation_message'] ?? '' ); ?>" class="regular-text" />
					</td>
				</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Alternative Phone Field', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="enable_alternative_phone" value="yes" <?php checked( $settings['enable_alternative_phone'] ?? 'no', 'yes' ); ?> />
						<?php esc_html_e( 'Show an alternative phone number field on the checkout page.', 'kolkatafish-shop-customizer' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Weight-Based Pricing', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="enable_weight_pricing" value="yes" <?php checked( $settings['enable_weight_pricing'] ?? 'no', 'yes' ); ?> />
						<?php esc_html_e( 'Allow per-product 500g/1kg rate switching. Qty 1 = 500g rate, Qty 2+ = per-kg rate.', 'kolkatafish-shop-customizer' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="stripe_gateway_title"><?php esc_html_e( 'Stripe Gateway Display Title', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="stripe_gateway_title" name="stripe_gateway_title" value="<?php echo esc_attr( $settings['stripe_gateway_title'] ?? 'Credit / Debit Card (Stripe)' ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Replaces generic "Payment options" label on checkout with a clear gateway title.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Show Customer Note in Order List', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="show_customer_note_order_list" value="yes" <?php checked( $settings['show_customer_note_order_list'] ?? 'no', 'yes' ); ?> />
						<?php esc_html_e( 'Display a Customer Note column in the main WooCommerce orders list table.', 'kolkatafish-shop-customizer' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Supports both WooCommerce High-Performance Order Storage (HPOS) and legacy orders list.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<td colspan="2">
					<hr style="margin: 30px 0 20px; border: 0; border-top: 1px solid #c3c4c7;" />
					<h3 style="margin: 0 0 8px; font-size: 1.3em;"><?php esc_html_e( 'Thermal Invoice Printing (80mm)', 'kolkatafish-shop-customizer' ); ?></h3>
					<p class="description" style="margin-bottom: 15px;">
						<?php esc_html_e( 'Configure receipt layout, store credentials, and bottom QR code for 80mm thermal printers.', 'kolkatafish-shop-customizer' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Thermal Printing in Order List', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="enable_thermal_print_orders" value="yes" <?php checked( $settings['enable_thermal_print_orders'] ?? 'yes', 'yes' ); ?> />
						<?php esc_html_e( 'Enable print action icon and bulk print action in WooCommerce orders list.', 'kolkatafish-shop-customizer' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'When enabled, you can print thermal invoices for single orders or multiple selected orders directly from the orders list.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_paper_width"><?php esc_html_e( 'Paper Roll Size', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<select id="thermal_paper_width" name="thermal_paper_width">
						<option value="80mm" <?php selected( $settings['thermal_paper_width'] ?? '80mm', '80mm' ); ?>><?php esc_html_e( '80mm (Standard POS Thermal Roll)', 'kolkatafish-shop-customizer' ); ?></option>
						<option value="58mm" <?php selected( $settings['thermal_paper_width'] ?? '80mm', '58mm' ); ?>><?php esc_html_e( '58mm (Small POS Thermal Roll)', 'kolkatafish-shop-customizer' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Standard receipt roll size is 80mm.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_printable_width"><?php esc_html_e( 'Printable Width (mm)', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="number" id="thermal_printable_width" name="thermal_printable_width" value="<?php echo esc_attr( $settings['thermal_printable_width'] ?? 68 ); ?>" min="40" max="78" step="1" class="small-text" /> mm
					<p class="description"><?php esc_html_e( 'Safe printable width to prevent right-edge clipping. Default is 68mm for 80mm paper roll (leaves safe margin so prices and totals are never cut off).', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_height_mode"><?php esc_html_e( 'Paper Length / Cut Mode', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<select id="thermal_height_mode" name="thermal_height_mode" onchange="document.getElementById('thermal_custom_height_row').style.display = (this.value === 'custom') ? 'table-row' : 'none';">
						<option value="auto" <?php selected( $settings['thermal_height_mode'] ?? 'auto', 'auto' ); ?>><?php esc_html_e( 'Auto-fit Content (Recommended: cuts right after invoice, eliminates blank paper waste)', 'kolkatafish-shop-customizer' ); ?></option>
						<option value="custom" <?php selected( $settings['thermal_height_mode'] ?? 'auto', 'custom' ); ?>><?php esc_html_e( 'Fixed Length (Specify exact height in mm)', 'kolkatafish-shop-customizer' ); ?></option>
						<option value="driver" <?php selected( $settings['thermal_height_mode'] ?? 'auto', 'driver' ); ?>><?php esc_html_e( 'Continuous Roll / Printer Driver Default', 'kolkatafish-shop-customizer' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Auto-fit dynamically measures the printed receipt and stops the printer from feeding unnecessary blank paper.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr id="thermal_custom_height_row" style="<?php echo ( ( $settings['thermal_height_mode'] ?? 'auto' ) === 'custom' ) ? '' : 'display:none;'; ?>">
				<th scope="row">
					<label for="thermal_custom_height"><?php esc_html_e( 'Fixed Paper Length (mm)', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="number" id="thermal_custom_height" name="thermal_custom_height" value="<?php echo esc_attr( $settings['thermal_custom_height'] ?? 150 ); ?>" min="50" max="500" step="1" class="small-text" /> mm
					<p class="description"><?php esc_html_e( 'Fixed page length in millimeters (e.g., 150mm). Used only when Fixed Length is selected.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_bottom_buffer"><?php esc_html_e( 'Bottom Cut Padding (mm)', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="number" id="thermal_bottom_buffer" name="thermal_bottom_buffer" value="<?php echo esc_attr( $settings['thermal_bottom_buffer'] ?? 4 ); ?>" min="0" max="50" step="1" class="small-text" /> mm
					<p class="description"><?php esc_html_e( 'Extra spacing between the QR code/footer and the paper cut line (default is 4mm).', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_logo_url"><?php esc_html_e( 'Shop Logo', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_logo_url" name="thermal_logo_url" value="<?php echo esc_attr( $settings['thermal_logo_url'] ?? '' ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'https://...', 'kolkatafish-shop-customizer' ); ?>" />
					<button type="button" class="button kolkatafish-upload-image-btn" data-target="#thermal_logo_url" data-preview="#thermal_logo_preview" data-title="<?php esc_attr_e( 'Select Shop Logo', 'kolkatafish-shop-customizer' ); ?>"><?php esc_html_e( 'Upload / Select Logo', 'kolkatafish-shop-customizer' ); ?></button>
					<div style="margin-top: 8px;">
						<img id="thermal_logo_preview" src="<?php echo esc_url( $settings['thermal_logo_url'] ?? '' ); ?>" style="max-height: 50px; <?php echo empty( $settings['thermal_logo_url'] ) ? 'display:none;' : 'display:block;'; ?>" alt="<?php esc_attr_e( 'Logo Preview', 'kolkatafish-shop-customizer' ); ?>" />
					</div>
					<p class="description"><?php esc_html_e( 'Store logo displayed at the top of the invoice. If not set, shop title will be displayed.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_company_name"><?php esc_html_e( 'Company Name', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_company_name" name="thermal_company_name" value="<?php echo esc_attr( $settings['thermal_company_name'] ?? 'Freshbox Fresh Food LLP' ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_tax_info"><?php esc_html_e( 'GSTIN & Website Details', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_tax_info" name="thermal_tax_info" value="<?php echo esc_attr( $settings['thermal_tax_info'] ?? 'GSTIN: 19AAGFF4619Q1ZS | kolkatafish.com' ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_contact_info"><?php esc_html_e( 'Contact Phone Numbers', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_contact_info" name="thermal_contact_info" value="<?php echo esc_attr( $settings['thermal_contact_info'] ?? '+91 7044476224 | +91 8348043021' ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_order_prefix"><?php esc_html_e( 'Invoice Number Prefix', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_order_prefix" name="thermal_order_prefix" value="<?php echo esc_attr( $settings['thermal_order_prefix'] ?? 'FBKF' ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'Prepended to the order number on invoices (e.g. FBKF44270).', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_currency_symbol"><?php esc_html_e( 'Currency Symbol', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_currency_symbol" name="thermal_currency_symbol" value="<?php echo esc_attr( $settings['thermal_currency_symbol'] ?? '₹' ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'Default is ₹. If your printer has trouble printing the rupee symbol, you can enter Rs. here.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_footer_line_1"><?php esc_html_e( 'Footer Line 1', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_footer_line_1" name="thermal_footer_line_1" value="<?php echo esc_attr( $settings['thermal_footer_line_1'] ?? 'Thank you for ordering!' ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_footer_line_2"><?php esc_html_e( 'Footer Line 2', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<input type="text" id="thermal_footer_line_2" name="thermal_footer_line_2" value="<?php echo esc_attr( $settings['thermal_footer_line_2'] ?? 'Team KolkataFish' ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable QR Code at Bottom', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="thermal_enable_qr" value="yes" <?php checked( $settings['thermal_enable_qr'] ?? 'yes', 'yes' ); ?> />
						<?php esc_html_e( 'Print payment QR code at the bottom of each invoice.', 'kolkatafish-shop-customizer' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="thermal_qr_url"><?php esc_html_e( 'QR Code Image', 'kolkatafish-shop-customizer' ); ?></label>
				</th>
				<td>
					<?php $default_qr = KOLKATAFISH_SC_URL . 'assets/images/default-qr.jpg'; ?>
					<input type="text" id="thermal_qr_url" name="thermal_qr_url" value="<?php echo esc_attr( $settings['thermal_qr_url'] ?? $default_qr ); ?>" class="large-text" />
					<div style="margin-top: 6px;">
						<button type="button" class="button kolkatafish-upload-image-btn" data-target="#thermal_qr_url" data-preview="#thermal_qr_preview" data-title="<?php esc_attr_e( 'Select QR Code Image', 'kolkatafish-shop-customizer' ); ?>"><?php esc_html_e( 'Upload / Select Custom QR', 'kolkatafish-shop-customizer' ); ?></button>
						<button type="button" class="button" onclick="document.getElementById('thermal_qr_url').value='<?php echo esc_js( $default_qr ); ?>'; document.getElementById('thermal_qr_preview').src='<?php echo esc_js( $default_qr ); ?>';"><?php esc_html_e( 'Reset to PhonePe QR', 'kolkatafish-shop-customizer' ); ?></button>
					</div>
					<div style="margin-top: 8px;">
						<img id="thermal_qr_preview" src="<?php echo esc_url( $settings['thermal_qr_url'] ?? $default_qr ); ?>" style="max-height: 120px; display: block; border: 1px solid #ddd; padding: 4px; background: #fff;" alt="<?php esc_attr_e( 'QR Code Preview', 'kolkatafish-shop-customizer' ); ?>" />
					</div>
					<p class="description"><?php esc_html_e( 'The UPI payment QR code printed at the bottom of the invoice.', 'kolkatafish-shop-customizer' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Auto-Open Print Dialog', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="thermal_autoprint" value="yes" <?php checked( $settings['thermal_autoprint'] ?? 'yes', 'yes' ); ?> />
						<?php esc_html_e( 'Automatically open browser print dialog when thermal invoice loads.', 'kolkatafish-shop-customizer' ); ?>
					</label>
				</td>
			</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'kolkatafish-shop-customizer' ); ?></button>
		</p>
	</form>
</div>