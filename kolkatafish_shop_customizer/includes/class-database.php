<?php
/**
 * Database class.
 *
 * Handles all custom table CRUD operations.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Database
 */
class Database {

	/**
	 * Table name with prefix.
	 *
	 * @var string
	 */
	private $table;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 'delivery_pincode_rules';
	}

	/**
	 * Get the table name.
	 *
	 * @return string
	 */
	public function get_table_name() {
		return $this->table;
	}

	/**
	 * Insert a new pincode rule.
	 *
	 * @param array $data {
	 *     @type string $pincode        Required.
	 *     @type int    $is_serviceable 1 or 0.
	 *     @type float  $minimum_order  Minimum order amount.
	 *     @type string $status         'enabled' or 'disabled'.
	 * }
	 * @return int|false Inserted ID or false.
	 */
	public function insert( array $data ) {
		global $wpdb;

		$defaults = array(
			'pincode'        => '',
			'is_serviceable' => 1,
			'minimum_order'  => 0.00,
			'status'         => 'enabled',
		);

		$data = wp_parse_args( $data, $defaults );

		$result = $wpdb->insert(
			$this->table,
			array(
				'pincode'        => sanitize_text_field( $data['pincode'] ),
				'is_serviceable' => absint( $data['is_serviceable'] ),
				'minimum_order'  => floatval( $data['minimum_order'] ),
				'status'         => in_array( $data['status'], array( 'enabled', 'disabled' ), true ) ? $data['status'] : 'enabled',
			),
			array( '%s', '%d', '%f', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update a pincode rule.
	 *
	 * @param int   $id   Rule ID.
	 * @param array $data Data to update.
	 * @return bool
	 */
	public function update( $id, array $data ) {
		global $wpdb;

		$fields = array();
		$format = array();

		if ( isset( $data['pincode'] ) ) {
			$fields['pincode'] = sanitize_text_field( $data['pincode'] );
			$format[]          = '%s';
		}
		if ( isset( $data['is_serviceable'] ) ) {
			$fields['is_serviceable'] = absint( $data['is_serviceable'] );
			$format[]                 = '%d';
		}
		if ( isset( $data['minimum_order'] ) ) {
			$fields['minimum_order'] = floatval( $data['minimum_order'] );
			$format[]                = '%f';
		}
		if ( isset( $data['status'] ) && in_array( $data['status'], array( 'enabled', 'disabled' ), true ) ) {
			$fields['status'] = $data['status'];
			$format[]         = '%s';
		}

		if ( empty( $fields ) ) {
			return false;
		}

		$result = $wpdb->update(
			$this->table,
			$fields,
			array( 'id' => absint( $id ) ),
			$format,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a pincode rule.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		$result = $wpdb->delete(
			$this->table,
			array( 'id' => absint( $id ) ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Bulk delete rules.
	 *
	 * @param array $ids Array of rule IDs.
	 * @return int|false Number of rows deleted or false.
	 */
	public function bulk_delete( array $ids ) {
		global $wpdb;

		$ids = array_map( 'absint', $ids );
		if ( empty( $ids ) ) {
			return false;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = $wpdb->prepare(
			"DELETE FROM {$this->table} WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$ids
		);

		return $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Bulk update status.
	 *
	 * @param array  $ids    Array of rule IDs.
	 * @param string $status 'enabled' or 'disabled'.
	 * @return int|false
	 */
	public function bulk_update_status( array $ids, $status ) {
		global $wpdb;

		if ( ! in_array( $status, array( 'enabled', 'disabled' ), true ) ) {
			return false;
		}

		$ids = array_map( 'absint', $ids );
		if ( empty( $ids ) ) {
			return false;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = $wpdb->prepare(
			"UPDATE {$this->table} SET status = %s WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			array_merge( array( $status ), $ids )
		);

		return $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get a single rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return object|null
	 */
	public function get( $id ) {
		global $wpdb;

		$sql = $wpdb->prepare(
			"SELECT * FROM {$this->table} WHERE id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			absint( $id )
		);

		return $wpdb->get_row( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Find a rule by pincode.
	 *
	 * @param string $pincode Pincode to look up.
	 * @return object|null
	 */
	public function get_by_pincode( $pincode ) {
		global $wpdb;

		$cache_key = 'kolkatafish_pincode_' . $pincode;
		$cached    = wp_cache_get( $cache_key, 'kolkatafish_sc' );
		if ( false !== $cached ) {
			return $cached;
		}

		$sql = $wpdb->prepare(
			"SELECT * FROM {$this->table} WHERE pincode = %s AND status = 'enabled' LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			sanitize_text_field( $pincode )
		);

		$result = $wpdb->get_row( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		wp_cache_set( $cache_key, $result, 'kolkatafish_sc', HOUR_IN_SECONDS );

		return $result;
	}

	/**
	 * Get all rules with pagination, search, and sorting.
	 *
	 * @param array $args {
	 *     @type int    $per_page    Items per page.
	 *     @type int    $page_number Current page.
	 *     @type string $search      Search term.
	 *     @type string $orderby     Column to order by.
	 *     @type string $order       ASC or DESC.
	 * }
	 * @return array
	 */
	public function get_all( array $args = array() ) {
		global $wpdb;

		$defaults = array(
			'per_page'    => 20,
			'page_number' => 1,
			'search'      => '',
			'orderby'     => 'id',
			'order'       => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$sql = "SELECT * FROM {$this->table} WHERE 1=1";

		if ( ! empty( $args['search'] ) ) {
			$search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$sql   .= $wpdb->prepare( ' AND pincode LIKE %s', $search );
		}

		$allowed_orderby = array( 'id', 'pincode', 'is_serviceable', 'minimum_order', 'status', 'created_at' );
		$orderby         = in_array( strtolower( $args['orderby'] ), $allowed_orderby, true ) ? $args['orderby'] : 'id';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
		$sql            .= " ORDER BY {$orderby} {$order}";

		$offset = ( max( 1, $args['page_number'] ) - 1 ) * $args['per_page'];
		$sql   .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['per_page'], $offset );

		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get total count of rules matching search.
	 *
	 * @param string $search Optional search term.
	 * @return int
	 */
	public function get_count( $search = '' ) {
		global $wpdb;

		$sql = "SELECT COUNT(*) FROM {$this->table} WHERE 1=1";

		if ( ! empty( $search ) ) {
			$search = '%' . $wpdb->esc_like( $search ) . '%';
			$sql   .= $wpdb->prepare( ' AND pincode LIKE %s', $search );
		}

		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Check if a pincode exists.
	 *
	 * @param string $pincode Pincode to check.
	 * @param int    $exclude_id Optional ID to exclude.
	 * @return bool
	 */
	public function pincode_exists( $pincode, $exclude_id = 0 ) {
		global $wpdb;

		$sql = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$this->table} WHERE pincode = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			sanitize_text_field( $pincode )
		);

		if ( $exclude_id > 0 ) {
			$sql .= $wpdb->prepare( ' AND id != %d', $exclude_id );
		}

		return (int) $wpdb->get_var( $sql ) > 0; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
