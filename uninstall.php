<?php
/**
 * Uninstall Advanced Cron Scheduler.
 *
 * Removes the options this plugin stores. The scheduled events themselves were
 * already moved back to WP Cron when the plugin was deactivated.
 *
 * @since      1.1.5
 * @package    Advanced Cron Scheduler
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

// If uninstall is not called from WordPress, exit.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$acswp_options = [
	'acswp_settings',
	'acswp_plugin_installed_time',
	'acswp_plugin_dismiss_rating_notice',
	'acswp_plugin_no_thanks_rating_notice',
	'acswp_plugin_dismissed_time',
	'acswp_plugin_dismiss_donate_notice',
	'acswp_plugin_no_thanks_donate_notice',
	'acswp_plugin_dismissed_time_donate',
];

foreach ( $acswp_options as $acswp_option ) {
	delete_option( $acswp_option );
}

delete_transient( 'acswp-show-notice-on-activation' );
