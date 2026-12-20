<?php
/**
 * Rules List Table class.
 *
 * Extends WP_List_Table for displaying pincode rules.
 *
 * @package KolkataFish\ShopCustomizer
 */

defined( 'ABSPATH' ) || exit;

use KolkataFish\ShopCustomizer\Database;

/**
 * Class Rules_List_Table
 */
class Rules_List_Table extends WP_List_Table {

	/**
	 * Database instance.
	 *
	 * @var Database
	 */
	private $database;

	/**
	 * Constructor.
	 *
	 * @param Database $database Database instance.
	 */
	public function __construct( Database $database ) {
		$this->database = $database;

		parent::__construct( array(
			'singular' => 'rule',
			'plural'   => 'rules',
			'ajax'     => false,
		) );
	}

	/**
	 * Prepare items for display.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$this->_column_headers = $this->get_column_info();

		$per_page     = $this->get_items_per_page( 'rules_per_page', 20 );
		$current_page = $this->get_pagenum();
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$orderby      = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : 'id'; // phpcs:ignore WordPress.Security.NonceVerification
		$order        = isset( $_REQUEST['order'] ) ? strtoupper( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification

		$this->items = $this->database->get_all( array(
			'per_page'    => $per_page,
			'page_number' => $current_page,
			'search'      => $search,
			'orderby'     => $orderby,
			'order'       => $order,
		) );

		$total_items = $this->database->get_count( $search );

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
		) );
	}

	/**
	 * Get columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'             => '<input type="checkbox" />',
			'pincode'        => __( 'Pincode', 'kolkatafish-shop-customizer' ),
			'is_serviceable' => __( 'Serviceable', 'kolkatafish-shop-customizer' ),
			'minimum_order'  => __( 'Minimum Order', 'kolkatafish-shop-customizer' ),
			'status'         => __( 'Status', 'kolkatafish-shop-customizer' ),
			'actions'        => __( 'Actions', 'kolkatafish-shop-customizer' ),
		);
	}

	/**
	 * Get sortable columns.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'pincode'        => array( 'pincode', false ),
			'is_serviceable' => array( 'is_serviceable', false ),
			'minimum_order'  => array( 'minimum_order', false ),
			'status'         => array( 'status', false ),
		);
	}

	/**
	 * Get bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		return array(
			'delete'  => __( 'Delete', 'kolkatafish-shop-customizer' ),
			'enable'  => __( 'Enable', 'kolkatafish-shop-customizer' ),
			'disable' => __( 'Disable', 'kolkatafish-shop-customizer' ),
		);
	}

	/**
	 * Render checkbox column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="rule_ids[]" value="%s" />',
			esc_attr( $item->id )
		);
	}

	/**
	 * Render default column.
	 *
	 * @param object $item        Row item.
	 * @param string $column_name Column name.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'pincode':
				return esc_html( $item->pincode );
			case 'is_serviceable':
				return $item->is_serviceable ? __( 'Yes', 'kolkatafish-shop-customizer' ) : __( 'No', 'kolkatafish-shop-customizer' );
			case 'minimum_order':
				return wc_price( $item->minimum_order );
			case 'status':
				$class = 'enabled' === $item->status ? 'status-enabled' : 'status-disabled';
				return sprintf( '<span class="%s">%s</span>', esc_attr( $class ), esc_html( ucfirst( $item->status ) ) );
			default:
				return '';
		}
	}

	/**
	 * Render the actions column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_actions( $item ) {
		$edit_url = admin_url( 'admin.php?page=kolkatafish-shop-customizer&action=edit&id=' . $item->id );
		$delete_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_delete_rule&id=' . $item->id ),
			'kolkatafish_sc_delete_rule'
		);
		$toggle_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=kolkatafish_sc_toggle_status&id=' . $item->id ),
			'kolkatafish_sc_toggle_status'
		);

		$toggle_label = 'enabled' === $item->status ? __( 'Disable', 'kolkatafish-shop-customizer' ) : __( 'Enable', 'kolkatafish-shop-customizer' );

		return sprintf(
			'<div class="row-actions">
				<a href="%s" class="button button-small">%s</a>
				<a href="%s" class="button button-small" onclick="return confirm(\'%s\');">%s</a>
				<a href="%s" class="button button-small">%s</a>
			</div>',
			esc_url( $edit_url ),
			esc_html__( 'Edit', 'kolkatafish-shop-customizer' ),
			esc_url( $delete_url ),
			esc_js( __( 'Are you sure?', 'kolkatafish-shop-customizer' ) ),
			esc_html__( 'Delete', 'kolkatafish-shop-customizer' ),
			esc_url( $toggle_url ),
			esc_html( $toggle_label )
		);
	}

	/**
	 * Render the pincode column (primary).
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_pincode( $item ) {
		$edit_url = admin_url( 'admin.php?page=kolkatafish-shop-customizer&action=edit&id=' . $item->id );
		return sprintf(
			'<strong><a href="%s">%s</a></strong>',
			esc_url( $edit_url ),
			esc_html( $item->pincode )
		);
	}

	/**
	 * Message displayed when no items exist.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No pincode rules found.', 'kolkatafish-shop-customizer' );
	}
}
