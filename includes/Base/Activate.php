<?php
/**
 * Activation.
 *
 * @since      1.1.0
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Base
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Activation class.
 */
class Activate
{
	/**
	 * Run plugin activation process.
	 *
	 * @param bool $network_wide Whether the plugin is network activated.
	 */
	public static function activate( $network_wide = false ) {
		// WordPress has already checked permissions before firing the activation
		// hook. A capability check here would break activation via WP-CLI, where
		// there is no logged-in user, and the WP Cron events would never be migrated.
		set_transient( 'acswp-show-notice-on-activation', true, 15 );

		// action
		do_action( 'acswp/plugin_activate', (bool) $network_wide );
	}
}