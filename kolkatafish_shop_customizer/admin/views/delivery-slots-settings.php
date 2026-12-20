<?php

defined( 'ABSPATH' ) || exit;

$settings = $this->helper->get_settings();
$message  = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>

<div class="wrap">
	<h2><?php esc_html_e( 'Delivery Slots Settings', 'kolkatafish-shop-customizer' ); ?></h2>

	<?php if ( 'saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'kolkatafish-shop-customizer' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'kolkatafish_sc_save_delivery_slots_settings', '_wpnonce' ); ?>
		<input type="hidden" name="action" value="kolkatafish_sc_save_delivery_slots_settings" />

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Delivery Slots', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_delivery_slots" value="yes" <?php checked( $settings['enable_delivery_slots'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Enable delivery date and slot selection on the checkout page.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Show Slots on Product Cards', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="show_slots_on_product_cards" value="yes" <?php checked( $settings['show_slots_on_product_cards'] ?? 'yes', 'yes' ); ?> />
							<?php esc_html_e( 'Display available delivery slots under each product image on shop & category cards.', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Slots', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<fieldset>
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="enable_slot_9_12" value="yes" <?php checked( $settings['enable_slot_9_12'] ?? 'yes', 'yes' ); ?> />
								<?php esc_html_e( '9:00am - 12:00pm', 'kolkatafish-shop-customizer' ); ?>
							</label>
							<label style="display:block;margin-bottom:6px;margin-left:24px;">
								<input type="checkbox" name="disable_cod_9_12" value="yes" <?php checked( $settings['disable_cod_9_12'] ?? 'no', 'yes' ); ?> />
								<?php esc_html_e( 'Disable Cash on Delivery (COD)', 'kolkatafish-shop-customizer' ); ?>
							</label>
							
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="enable_slot_12_4" value="yes" <?php checked( $settings['enable_slot_12_4'] ?? 'yes', 'yes' ); ?> />
								<?php esc_html_e( '12:00pm - 4:00pm', 'kolkatafish-shop-customizer' ); ?>
							</label>
							<label style="display:block;margin-bottom:6px;margin-left:24px;">
								<input type="checkbox" name="disable_cod_12_4" value="yes" <?php checked( $settings['disable_cod_12_4'] ?? 'no', 'yes' ); ?> />
								<?php esc_html_e( 'Disable Cash on Delivery (COD)', 'kolkatafish-shop-customizer' ); ?>
							</label>
							
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" id="enable_slot_5_8" name="enable_slot_5_8" value="yes" <?php checked( $settings['enable_slot_5_8'] ?? 'yes', 'yes' ); ?> />
								<?php esc_html_e( '5:00pm - 8:00pm', 'kolkatafish-shop-customizer' ); ?>
							</label>
							<label style="display:block;margin-bottom:6px;margin-left:24px;">
								<input type="checkbox" name="disable_cod_5_8" value="yes" <?php checked( $settings['disable_cod_5_8'] ?? 'no', 'yes' ); ?> />
								<?php esc_html_e( 'Disable Cash on Delivery (COD)', 'kolkatafish-shop-customizer' ); ?>
							</label>
							<div id="slot_5_8_pincode_wrap" style="margin-left:24px;margin-bottom:10px;<?php echo ( ( $settings['enable_slot_5_8'] ?? 'yes' ) !== 'yes' ) ? 'display:none;' : ''; ?>">
								<label for="slot_5_8_pincodes" style="font-weight:600;display:block;margin-bottom:4px;">
									<?php esc_html_e( 'Allowed Pincodes for 5:00pm - 8:00pm:', 'kolkatafish-shop-customizer' ); ?>
								</label>
								<input type="text" id="slot_5_8_pincodes" name="slot_5_8_pincodes" class="regular-text" value="<?php echo esc_attr( $settings['slot_5_8_pincodes'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. 700001, 700002 or leave blank for all', 'kolkatafish-shop-customizer' ); ?>" />
								<p class="description" style="margin-top:4px;">
									<?php esc_html_e( 'Enter comma-separated pincodes allowed for 5:00pm - 8:00pm delivery slot. If specified, only customers in these pincodes can select this slot. Leave blank to allow all pincodes.', 'kolkatafish-shop-customizer' ); ?>
								</p>
							</div>
						</fieldset>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'kolkatafish-shop-customizer' ); ?></button>
		</p>
	</form>

	<hr style="margin:30px 0">

	<h3><?php esc_html_e( 'How Delivery Slots Work', 'kolkatafish-shop-customizer' ); ?></h3>

	<table class="form-table">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Available Slots', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<ul style="list-style:disc;padding-left:20px;">
						<li><?php esc_html_e( '9:00am - 12:00pm', 'kolkatafish-shop-customizer' ); ?></li>
						<li><?php esc_html_e( '12:00pm - 4:00pm', 'kolkatafish-shop-customizer' ); ?></li>
						<li><?php esc_html_e( '5:00pm - 8:00pm', 'kolkatafish-shop-customizer' ); ?></li>
					</ul>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Morning-Only Restriction', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<?php esc_html_e( 'Set a product to "Morning Only" to restrict it to the 9:00am - 12:00pm slot for same-day delivery.', 'kolkatafish-shop-customizer' ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( '5PM-8PM Quantity Limit', 'kolkatafish-shop-customizer' ); ?></th>
				<td>
					<?php esc_html_e( 'Set a per-product quantity limit for the 5:00pm - 8:00pm slot. The limit is checked against existing orders with status Processing, On Hold, or Completed. Set to 0 for unlimited.', 'kolkatafish-shop-customizer' ); ?>
				</td>
			</tr>
		</tbody>
	</table>
</div>
<script>
jQuery(function($) {
	$('#enable_slot_5_8').on('change', function() {
		$('#slot_5_8_pincode_wrap').toggle(this.checked);
	});
});
</script>
<?php
