<?php
/**
 * Deactivation.
 *
 * @since      1.0.0
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Base
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Deactivation class.
 */
class Deactivate
{
	/**
	 * Run plugin deactivation process.
	 *
	 * @param bool $network_wide Whether the plugin is network deactivated.
	 */
	public static function deactivate( $network_wide = false ) {
		// No capability check: WordPress has already checked permissions, and a
		// check here would skip moving the events back to WP Cron when the plugin
		// is deactivated via WP-CLI (no logged-in user), losing every event.
		delete_option( 'acswp_plugin_dismiss_rating_notice' );
		delete_option( 'acswp_plugin_no_thanks_rating_notice' );
		delete_option( 'acswp_plugin_dismissed_time' );
		delete_option( 'acswp_plugin_dismiss_donate_notice' );
		delete_option( 'acswp_plugin_no_thanks_donate_notice' );
		delete_option( 'acswp_plugin_dismissed_time_donate' );
		delete_option( 'acswp_plugin_installed_time' );

		// action
		do_action( 'acswp/plugin_deactivate', (bool) $network_wide );
	}
}