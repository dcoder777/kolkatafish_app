<?php
/**
 * Deactivator class.
 *
 * Runs on plugin deactivation.
 *
 * @package KolkataFish\ShopCustomizer
 */

namespace KolkataFish\ShopCustomizer;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 */
class Deactivator {

	/**
	 * Deactivation tasks.
	 *
	 * @return void
	 */
	public function deactivate() {
		wp_clear_scheduled_hook( 'kolkatafish_sc_daily_cleanup' );
	}
}
