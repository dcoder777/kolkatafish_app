<?php
/**
 * Admin view: Push Notifications (FCM).
 *
 * @package KolkataFish\ShopCustomizer
 */

defined( 'ABSPATH' ) || exit;

$push_service = \KolkataFish\ShopCustomizer\Plugin::get_instance()->push_notifications;
$settings     = $push_service->get_settings();
$sa           = $push_service->get_service_account();
$all_tokens   = get_option( \KolkataFish\ShopCustomizer\Push_Notifications::OPTION_TOKENS, array() );
$device_count = is_array( $all_tokens ) ? count( $all_tokens ) : 0;
$push_log     = get_option( \KolkataFish\ShopCustomizer\Push_Notifications::OPTION_LOG, array() );
$msg          = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$err          = isset( $_GET['error_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['error_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>

<?php if ( 'saved' === $msg ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Push notification settings saved.', 'kolkatafish-shop-customizer' ); ?></p></div>
<?php elseif ( 'sent' === $msg ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Push notification sent to all app users!', 'kolkatafish-shop-customizer' ); ?></p></div>
<?php elseif ( 'log_cleared' === $msg ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Push notification log cleared.', 'kolkatafish-shop-customizer' ); ?></p></div>
<?php elseif ( 'error' === $msg && ! empty( $err ) ) : ?>
	<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $err ); ?></p></div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 16px; max-width: 1100px;">

	<div class="card" style="padding: 16px; margin: 0; max-width: none;">
		<h2 style="margin-top:0;"><?php esc_html_e( 'Send Broadcast Push Notification', 'kolkatafish-shop-customizer' ); ?></h2>
		<p class="description">
			<?php
			printf(
				/* translators: %d: number of registered devices */
				esc_html__( 'Sends immediately to all KolkataFish app users (topic: all). Registered devices: %d', 'kolkatafish-shop-customizer' ),
				(int) $device_count
			);
			?>
		</p>
		<?php if ( ! $sa ) : ?>
			<div class="notice notice-warning inline" style="margin: 10px 0;">
				<p><?php esc_html_e( 'Please paste your Firebase Service Account JSON on the right before sending notifications.', 'kolkatafish-shop-customizer' ); ?></p>
			</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'kolkatafish_sc_send_push', '_wpnonce' ); ?>
			<input type="hidden" name="action" value="kolkatafish_sc_send_push" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="kf_push_title"><?php esc_html_e( 'Title', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td><input type="text" id="kf_push_title" name="push_title" class="regular-text" required placeholder="Fresh Hilsa Catch Today!" style="width:100%;" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="kf_push_body"><?php esc_html_e( 'Message', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td><textarea id="kf_push_body" name="push_body" rows="4" class="large-text" required placeholder="Order before 5 PM for same-day delivery in Kolkata & Howrah."></textarea></td>
				</tr>
			</table>
			<?php submit_button( __( 'Send Notification Now', 'kolkatafish-shop-customizer' ), 'primary', 'submit', true, $sa ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>
	</div>

	<div class="card" style="padding: 16px; margin: 0; max-width: none;">
		<h2 style="margin-top:0;"><?php esc_html_e( 'Firebase & Order Alert Settings', 'kolkatafish-shop-customizer' ); ?></h2>
		<?php if ( $sa ) : ?>
			<p style="color:#007017; font-weight:600;">
				&#10004; <?php printf( esc_html__( 'Connected Project: %s', 'kolkatafish-shop-customizer' ), esc_html( $sa['project_id'] ) ); ?>
			</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'kolkatafish_sc_save_push_settings', '_wpnonce' ); ?>
			<input type="hidden" name="action" value="kolkatafish_sc_save_push_settings" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Order Status Alerts', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_order_status_push" value="yes" <?php checked( $settings['enable_order_status_push'], 'yes' ); ?> />
							<?php esc_html_e( 'Automatically notify customer when WooCommerce order status changes', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Back-in-Stock Alerts', 'kolkatafish-shop-customizer' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_stock_push" value="yes" <?php checked( $settings['enable_stock_push'], 'yes' ); ?> />
							<?php esc_html_e( 'Automatically broadcast to all app users when an out-of-stock product becomes available', 'kolkatafish-shop-customizer' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kf_stock_push_title"><?php esc_html_e( 'Stock Alert Title', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td>
						<input type="text" id="kf_stock_push_title" name="stock_push_title" class="regular-text" style="width:100%;" value="<?php echo esc_attr( $settings['stock_push_title'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Use {product_name} as a placeholder.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kf_stock_push_body"><?php esc_html_e( 'Stock Alert Message', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td>
						<textarea id="kf_stock_push_body" name="stock_push_body" rows="2" class="large-text"><?php echo esc_textarea( $settings['stock_push_body'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Use {product_name} as a placeholder.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kf_stock_push_cooldown"><?php esc_html_e( 'Cooldown (minutes)', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td>
						<input type="number" id="kf_stock_push_cooldown" name="stock_push_cooldown_minutes" min="1" step="1" class="small-text" value="<?php echo esc_attr( (int) $settings['stock_push_cooldown_minutes'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Minimum time between alerts for the same product to prevent duplicate pushes.', 'kolkatafish-shop-customizer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kf_sa_json"><?php esc_html_e( 'Firebase Service Account JSON', 'kolkatafish-shop-customizer' ); ?></label></th>
					<td>
						<textarea id="kf_sa_json" name="service_account_json" rows="6" class="large-text code" placeholder='{"type": "service_account", "project_id": "...", ...}'><?php echo esc_textarea( $settings['service_account_json'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Firebase Console → Project Settings → Service accounts → Generate new private key.', 'kolkatafish-shop-customizer' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save Push Settings', 'kolkatafish-shop-customizer' ) ); ?>
		</form>
	</div>

</div>

<div class="card" style="padding: 16px; margin-top: 20px; max-width: 1100px;">
	<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
		<h2 style="margin:0;"><?php esc_html_e( 'Recent Push Notification Log', 'kolkatafish-shop-customizer' ); ?></h2>
		<?php if ( ! empty( $push_log ) && is_array( $push_log ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;" onsubmit="return confirm('<?php echo esc_js( __( 'Clear all recent push notification logs?', 'kolkatafish-shop-customizer' ) ); ?>');">
				<?php wp_nonce_field( 'kolkatafish_sc_clear_push_log', '_wpnonce' ); ?>
				<input type="hidden" name="action" value="kolkatafish_sc_clear_push_log" />
				<button type="submit" class="button button-secondary"><?php esc_html_e( 'Clear Log', 'kolkatafish-shop-customizer' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php if ( empty( $push_log ) || ! is_array( $push_log ) ) : ?>
		<p class="description"><?php esc_html_e( 'No push notifications sent yet.', 'kolkatafish-shop-customizer' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Time', 'kolkatafish-shop-customizer' ); ?></th>
					<th><?php esc_html_e( 'Title', 'kolkatafish-shop-customizer' ); ?></th>
					<th><?php esc_html_e( 'Message', 'kolkatafish-shop-customizer' ); ?></th>
					<th><?php esc_html_e( 'Target', 'kolkatafish-shop-customizer' ); ?></th>
					<th><?php esc_html_e( 'Status', 'kolkatafish-shop-customizer' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $push_log as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( $entry['time'] ?? '' ); ?></td>
						<td><strong><?php echo esc_html( $entry['title'] ?? '' ); ?></strong></td>
						<td><?php echo esc_html( $entry['body'] ?? '' ); ?></td>
						<td><?php echo esc_html( $entry['target'] ?? '' ); ?></td>
						<td><?php echo esc_html( $entry['status'] ?? '' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
