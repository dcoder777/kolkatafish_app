<?php
/**
 * Order History page.
 *
 * Shows date-wise order list per customer with CSV export.
 *
 * @package KolkataFish\ShopCustomizer
 *
 * @var string  $from_date    Raw from date (may be empty).
 * @var string  $to_date      Raw to date (may be empty).
 * @var string  $display_from Display value for from date input.
 * @var string  $display_to   Display value for to date input.
 * @var string  $search      Search term.
 * @var array   $orders      Flat order rows.
 * @var int     $total       Total matching orders.
 * @var int     $total_pages Total pagination pages.
 * @var int     $page_num    Current page number.
 */

defined( 'ABSPATH' ) || exit;

$export_url = wp_nonce_url(
	add_query_arg( array_filter( array(
		'action'    => 'kolkatafish_sc_export_orders',
		'from_date' => $display_from,
		'to_date'   => $display_to,
		's'         => $search,
	) ), admin_url( 'admin-post.php' ) ),
	'kolkatafish_sc_export_orders'
);
?>
<div class="wrap">
	<h2><?php esc_html_e( 'Order History', 'kolkatafish-shop-customizer' ); ?></h2>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="kolkatafish-shop-customizer" />
		<input type="hidden" name="tab" value="order_history" />

		<div class="tablenav top" style="margin-bottom:12px;">
			<div class="alignleft actions">
				<label for="from_date" class="screen-reader-text"><?php esc_html_e( 'From', 'kolkatafish-shop-customizer' ); ?></label>
				<input type="date" id="from_date" name="from_date" value="<?php echo esc_attr( $display_from ); ?>" placeholder="<?php esc_attr_e( 'From', 'kolkatafish-shop-customizer' ); ?>" />

				<label for="to_date" class="screen-reader-text"><?php esc_html_e( 'To', 'kolkatafish-shop-customizer' ); ?></label>
				<input type="date" id="to_date" name="to_date" value="<?php echo esc_attr( $display_to ); ?>" placeholder="<?php esc_attr_e( 'To', 'kolkatafish-shop-customizer' ); ?>" />

				<label for="search-customer" class="screen-reader-text"><?php esc_html_e( 'Search customer', 'kolkatafish-shop-customizer' ); ?></label>
				<input type="text" id="search-customer" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, email or phone', 'kolkatafish-shop-customizer' ); ?>" />

				<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'kolkatafish-shop-customizer' ); ?>" />

				<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&tab=order_history' ) ); ?>" class="button">
					<?php esc_html_e( 'Reset', 'kolkatafish-shop-customizer' ); ?>
				</a>

				<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary">
					<?php esc_html_e( 'Export CSV', 'kolkatafish-shop-customizer' ); ?>
				</a>
			</div>
		</div>
	</form>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Order', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Customer', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Email', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Phone', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shipping Address', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Order Date', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Delivery Date & Time', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Amount', 'kolkatafish-shop-customizer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Payment Type', 'kolkatafish-shop-customizer' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $orders ) ) : ?>
				<tr>
					<td colspan="10"><?php esc_html_e( 'No orders found for the selected date range.', 'kolkatafish-shop-customizer' ); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ( $orders as $row ) : ?>
					<tr class="kolkatafish-order-row" data-order-id="<?php echo esc_attr( $row['order_id'] ); ?>">
						<td>
							<button type="button" class="kolkatafish-order-toggle" data-order-id="<?php echo esc_attr( $row['order_id'] ); ?>" aria-label="<?php esc_attr_e( 'Toggle items', 'kolkatafish-shop-customizer' ); ?>">+</button>
							<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $row['order_id'] . '&action=edit' ) ); ?>">
								#<?php echo esc_html( $row['order_id'] ); ?>
							</a>
						</td>
						<td><?php echo esc_html( $row['customer'] ); ?></td>
						<td><?php echo esc_html( $row['email'] ); ?></td>
						<td><?php echo esc_html( $row['phone'] ); ?></td>
						<td><?php echo esc_html( $row['shipping_address'] ); ?></td>
						<td><?php echo esc_html( $row['order_date'] ); ?></td>
						<td>
							<?php if ( ! empty( $row['delivery_date'] ) ) : ?>
								<strong><?php echo esc_html( $row['delivery_date'] ); ?></strong>
								<?php if ( ! empty( $row['delivery_time'] ) ) : ?>
									<br><small style="color:#666;"><?php echo esc_html( $row['delivery_time'] ); ?></small>
								<?php endif; ?>
							<?php else : ?>
								<span style="color:#999;">&mdash;</span>
							<?php endif; ?>
						</td>
						<td><span class="kolkatafish-order-status status-<?php echo esc_attr( sanitize_title( $row['status'] ) ); ?>"><?php echo esc_html( $row['status'] ); ?></span></td>
						<td><?php echo esc_html( wp_strip_all_tags( wc_price( $row['amount'] ) ) ); ?></td>
						<td><strong><?php echo esc_html( $row['payment_method'] ); ?></strong></td>
					</tr>
					<tr class="kolkatafish-order-items-row kolkatafish-items-hidden" data-order-id="<?php echo esc_attr( $row['order_id'] ); ?>">
						<td colspan="10" style="padding:0;">
							<table class="kolkatafish-items-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Item', 'kolkatafish-shop-customizer' ); ?></th>
										<th><?php esc_html_e( 'SKU', 'kolkatafish-shop-customizer' ); ?></th>
										<th><?php esc_html_e( 'Qty', 'kolkatafish-shop-customizer' ); ?></th>
										<th><?php esc_html_e( 'Amount', 'kolkatafish-shop-customizer' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $row['items'] as $item ) : ?>
										<tr>
											<td><?php echo esc_html( $item['name'] ); ?></td>
											<td><?php echo esc_html( $item['sku'] ); ?></td>
											<td><?php echo esc_html( $item['qty'] ); ?></td>
											<td><?php echo esc_html( wp_strip_all_tags( wc_price( $item['total'] ) ) ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="tablenav bottom">
			<div class="tablenav-pages">
				<span class="displaying-num">
					<?php
					printf(
						/* translators: %d: total orders */
						esc_html( _n( '%d order', '%d orders', $total, 'kolkatafish-shop-customizer' ) ),
						esc_html( $total )
					);
					?>
				</span>
				<?php
				echo wp_kses_post( paginate_links( array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'current'   => $page_num,
					'total'     => $total_pages,
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				) ) );
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
<script>
jQuery(function($) {
	$(document).on('click', '.kolkatafish-order-toggle', function () {
		var $btn = $(this);
		var $detail = $btn.closest('tr').next('.kolkatafish-order-items-row');
		var isHidden = $detail.hasClass('kolkatafish-items-hidden');
		$detail.toggleClass('kolkatafish-items-hidden', !isHidden);
		$btn.toggleClass('open', isHidden);
		$btn.text(isHidden ? '\u2212' : '+');
	});
});
</script>
