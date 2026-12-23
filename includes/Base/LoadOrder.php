<?php
/**
 * Loads this plugin before the other plugins.
 *
 * @since      1.1.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Base
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Base;

use ACSWP\Plugin\Helpers\Hooker;

defined( 'ABSPATH' ) || exit;

/**
 * Load order class.
 *
 * Some plugins (ACF for example) schedule their events while their main file
 * loads. When that happens before the cron filters of this plugin exist, they
 * do not see that the event is in Action Scheduler and add it to WP Cron again
 * on every page load.
 *
 * WordPress loads plugins in the order of the `active_plugins` option, so this
 * plugin stays at its top. Network activated plugins are always loaded in
 * alphabetical order; Connection::handle_extra_copy() leaves the events they
 * keep adding in WP Cron.
 */
class LoadOrder extends BaseController
{
	use Hooker;

	/**
	 * Register functions.
	 */
	public function register() {
		// WordPress sorts the list each time a plugin is activated.
		$this->filter( 'pre_update_option_active_plugins', 'move_first', 999 );
		// Sites that updated the plugin: nothing has saved the list yet.
		$this->action( 'admin_init', 'fix_saved_order' );
	}

	/**
	 * Move this plugin to the top of a list of active plugins.
	 *
	 * @param mixed $plugins Plugin files, relative to the plugins folder.
	 * @return mixed
	 */
	public function move_first( $plugins ) {
		if ( ! is_array( $plugins ) || ! in_array( $this->plugin, $plugins, true ) || reset( $plugins ) === $this->plugin ) {
			return $plugins;
		}

		return array_merge( [ $this->plugin ], array_values( array_diff( $plugins, [ $this->plugin ] ) ) );
	}

	/**
	 * Save the list again if this plugin is not at its top.
	 */
	public function fix_saved_order() {
		if ( wp_doing_ajax() ) {
			return;
		}

		// Read the stored value, not get_option(): plugins that turn off other
		// plugins on some pages filter it, and saving their shorter list would
		// deactivate those plugins.
		$options = wp_load_alloptions();
		$plugins = isset( $options['active_plugins'] ) ? maybe_unserialize( $options['active_plugins'] ) : [];
		$ordered = $this->move_first( $plugins );

		if ( $ordered !== $plugins ) {
			update_option( 'active_plugins', $ordered );

			// Events that were left in WP Cron because of the old order can go
			// back to Action Scheduler.
			delete_option( 'acswp_early_events' );
		}
	}
}
