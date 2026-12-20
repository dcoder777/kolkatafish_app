<?php
/**
 * Display the pincode rules list table.
 *
 * @package KolkataFish\ShopCustomizer
 * @var Rules_List_Table $list_table The list table instance.
 */

defined( 'ABSPATH' ) || exit;

$message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

$messages = array(
	'saved'         => __( 'Rule saved successfully.', 'kolkatafish-shop-customizer' ),
	'deleted'       => __( 'Rule deleted.', 'kolkatafish-shop-customizer' ),
	'bulk_updated'  => __( 'Bulk action applied.', 'kolkatafish-shop-customizer' ),
	'status_updated' => __( 'Status updated.', 'kolkatafish-shop-customizer' ),
);
?>

<div class="wrap">
	<h2 class="wp-heading-inline"><?php esc_html_e( 'Pincode Rules', 'kolkatafish-shop-customizer' ); ?></h2>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolkatafish-shop-customizer&action=add' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'kolkatafish-shop-customizer' ); ?>
	</a>

	<?php if ( ! empty( $message ) && isset( $messages[ $message ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $message ] ); ?></p></div>
	<?php endif; ?>

	<form method="post">
		<?php
		$list_table->search_box( __( 'Search Pincode', 'kolkatafish-shop-customizer' ), 'pincode' );
		$list_table->display();
		?>
	</form>
</div>
