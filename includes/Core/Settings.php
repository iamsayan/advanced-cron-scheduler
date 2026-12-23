<?php
/**
 * Settings screen.
 *
 * @since      1.0.8
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Core
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Core;

use ACSWP\Plugin\Base\BaseController;
use ACSWP\Plugin\Helpers\Hooker;
use ACSWP\Plugin\Helpers\HelperFunctions;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class Settings extends BaseController
{
	use Hooker;
	use HelperFunctions;

	/**
	 * Register functions.
	 */
	public function register() {
		$this->action( 'admin_init', 'register_fields' );
		$this->action( 'admin_menu', 'add_settings_page' );
		$this->action( 'admin_enqueue_scripts', 'enqueue' );
	}

	/**
	 * Add settings page to menu
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Advanced Cron Scheduler', 'migrate-wp-cron-to-action-scheduler' ),
			__( 'Advanced Scheduler', 'migrate-wp-cron-to-action-scheduler' ),
			'manage_options',
			'advanced-cron-scheduler',
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Load the files of the settings screen.
	 *
	 * @param string $hook Current screen.
	 */
	public function enqueue( $hook ) {
		if ( 'settings_page_advanced-cron-scheduler' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'acswp-admin', $this->plugin_url . 'assets/css/admin.css', [ 'dashicons' ], ACSWP_VERSION );
		wp_enqueue_script( 'acswp-admin', $this->plugin_url . 'assets/js/admin.js', [], ACSWP_VERSION, true );
		wp_localize_script(
			'acswp-admin',
			'acswpAdmin',
			[
				'unsaved' => __( 'Unsaved changes', 'migrate-wp-cron-to-action-scheduler' ),
				'saving'  => __( 'Saving…', 'migrate-wp-cron-to-action-scheduler' ),
				'saved'   => __( 'Settings saved', 'migrate-wp-cron-to-action-scheduler' ),
				'fixed'   => __( 'Settings saved. Values that are not valid were replaced.', 'migrate-wp-cron-to-action-scheduler' ),
				'failed'  => __( 'Not saved. Reload the page and try again.', 'migrate-wp-cron-to-action-scheduler' ),
			]
		);
	}

	/**
	 * Render the settings page
	 */
	public function render_settings_page() {
		$tabs = $this->get_tabs();

		require $this->plugin_path . 'templates/settings.php';
	}

	/**
	 * Register the option, so options.php saves it (with nonce and permission checks).
	 */
	public function register_fields() {
		register_setting(
			'acswp_settings',
			'acswp_settings',
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => [],
			]
		);
	}

	/**
	 * Tabs of the screen, their sections and fields.
	 *
	 * The tab key is also its address (#performance). Field keys: label, help,
	 * docs (page and anchor) and, for numbers, min, default (the Action
	 * Scheduler default, shown as placeholder) and unit or units.
	 *
	 * @return array
	 */
	private function get_tabs() {
		return [
			'general'     => [
				'label'    => __( 'General', 'migrate-wp-cron-to-action-scheduler' ),
				'icon'     => 'admin-generic',
				'sections' => [
					[
						'title'  => __( 'Tasks', 'migrate-wp-cron-to-action-scheduler' ),
						'help'   => __( 'How scheduled tasks are stored and how long their history is kept.', 'migrate-wp-cron-to-action-scheduler' ),
						'fields' => [
							'unique_action'         => [
								'label' => __( 'Enable Unique Actions', 'migrate-wp-cron-to-action-scheduler' ),
								'help'  => __( 'Only one pending action with the same hook and arguments is allowed at a time.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'  => [ 'settings/overview.md', 'enable-unique-actions' ],
							],
							'data_retention_period' => [
								'label'   => __( 'Data Retention Period', 'migrate-wp-cron-to-action-scheduler' ),
								'help'    => __( 'How long completed and canceled actions are kept before Action Scheduler deletes them. Default: 30 days.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'    => [ 'settings/overview.md', 'data-retention-period' ],
								'min'     => 1,
								'default' => 30,
								'units'   => [
									'minutes' => __( 'Minutes', 'migrate-wp-cron-to-action-scheduler' ),
									'hours'   => __( 'Hours', 'migrate-wp-cron-to-action-scheduler' ),
									'days'    => __( 'Days', 'migrate-wp-cron-to-action-scheduler' ),
									'weeks'   => __( 'Weeks', 'migrate-wp-cron-to-action-scheduler' ),
									'months'  => __( 'Months', 'migrate-wp-cron-to-action-scheduler' ),
									'years'   => __( 'Years', 'migrate-wp-cron-to-action-scheduler' ),
								],
							],
						],
					],
					[
						'title'  => __( 'Admin area', 'migrate-wp-cron-to-action-scheduler' ),
						'help'   => __( 'What administrators see in the WordPress admin.', 'migrate-wp-cron-to-action-scheduler' ),
						'fields' => [
							'admin_bar'                 => [
								'label' => __( 'Show Admin Bar', 'migrate-wp-cron-to-action-scheduler' ),
								'help'  => __( 'Adds a "Tasks" link to the admin bar for administrators.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'  => [ 'settings/overview.md', 'show-admin-bar' ],
							],
							'disable_past_due_checking' => [
								'label' => __( 'Disable Past-Due Checking', 'migrate-wp-cron-to-action-scheduler' ),
								'help'  => __( 'Hides the Action Scheduler notice about actions that should have run long ago.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'  => [ 'settings/overview.md', 'disable-past-due-checking' ],
							],
						],
					],
				],
			],
			'performance' => [
				'label'    => __( 'Performance', 'migrate-wp-cron-to-action-scheduler' ),
				'icon'     => 'performance',
				'sections' => [
					[
						'title'  => __( 'Queue', 'migrate-wp-cron-to-action-scheduler' ),
						'help'   => __( 'How many actions run at once. Leave a field empty to keep the Action Scheduler default.', 'migrate-wp-cron-to-action-scheduler' ),
						'fields' => [
							'queue_batch_size'   => [
								'label'   => __( 'Queue Batch Size', 'migrate-wp-cron-to-action-scheduler' ),
								'help'    => __( 'How many actions are taken in one batch. Raise it if your actions finish very quickly. Default: 25.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'    => [ 'settings/performance-tuning.md', 'queue-batch-size' ],
								'min'     => 1,
								'default' => 25,
								'unit'    => __( 'actions', 'migrate-wp-cron-to-action-scheduler' ),
							],
							'concurrent_batches' => [
								'label'   => __( 'Concurrent Batches', 'migrate-wp-cron-to-action-scheduler' ),
								'help'    => __( 'How many batches may run at the same time. More batches use more connections and processes on your server. Default: 1.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'    => [ 'settings/performance-tuning.md', 'concurrent-batches' ],
								'min'     => 1,
								'default' => 1,
								'unit'    => __( 'batches', 'migrate-wp-cron-to-action-scheduler' ),
							],
						],
					],
					[
						'title'  => __( 'Time', 'migrate-wp-cron-to-action-scheduler' ),
						'help'   => __( 'Keep the timeout well above the time limit, so running actions are not reset before they finish.', 'migrate-wp-cron-to-action-scheduler' ),
						'fields' => [
							'time_limit' => [
								'label'   => __( 'Time Limit', 'migrate-wp-cron-to-action-scheduler' ),
								'help'    => __( 'How long one queue run may process actions. Raise it only if your host allows longer requests. Minimum 10, default 30.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'    => [ 'settings/performance-tuning.md', 'time-limit' ],
								'min'     => 10,
								'default' => 30,
								'unit'    => __( 'seconds', 'migrate-wp-cron-to-action-scheduler' ),
							],
							'timeout'    => [
								'label'   => __( 'Timeout', 'migrate-wp-cron-to-action-scheduler' ),
								'help'    => __( 'Actions that take longer than this are reset or marked as failed. Raise it together with the batch size or time limit. Minimum 60, default 300.', 'migrate-wp-cron-to-action-scheduler' ),
								'docs'    => [ 'settings/performance-tuning.md', 'timeout' ],
								'min'     => 60,
								'default' => 300,
								'unit'    => __( 'seconds', 'migrate-wp-cron-to-action-scheduler' ),
							],
						],
					],
				],
			],
		];
	}

	/**
	 * Print one settings row: label, control and help text.
	 *
	 * @param string $key   Setting key.
	 * @param array  $field Field from get_tabs().
	 */
	private function render_field( $key, $field ) {
		$id        = 'acswp-' . str_replace( '_', '-', $key );
		$is_number = isset( $field['min'] );
		?>
		<div class="acswp-field acswp-field--<?php echo $is_number ? 'number' : 'switch'; ?>">
			<div class="acswp-field__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			</div>
			<div class="acswp-field__control">
				<?php if ( $is_number ) : ?>
					<input type="number" class="acswp-input" id="<?php echo esc_attr( $id ); ?>" name="acswp_settings[<?php echo esc_attr( $key ); ?>]" min="<?php echo esc_attr( $field['min'] ); ?>" placeholder="<?php echo esc_attr( $field['default'] ); ?>" value="<?php echo esc_attr( $this->get_settings( $key ) ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-help" />
					<?php if ( isset( $field['units'] ) ) : ?>
						<select class="acswp-input" id="acswp-data-retention-unit" name="acswp_settings[data_retention_unit]" aria-label="<?php esc_attr_e( 'Unit of time', 'migrate-wp-cron-to-action-scheduler' ); ?>">
							<?php foreach ( $field['units'] as $unit => $label ) : ?>
								<option value="<?php echo esc_attr( $unit ); ?>" <?php selected( $this->get_settings( 'data_retention_unit', 'days' ), $unit ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<span class="acswp-field__unit"><?php echo esc_html( $field['unit'] ); ?></span>
					<?php endif; ?>
				<?php else : ?>
					<span class="acswp-toggle"><input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="acswp_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $this->get_settings( $key ), 1 ); ?> aria-describedby="<?php echo esc_attr( $id ); ?>-help" /><span class="acswp-toggle__track" aria-hidden="true"></span></span>
				<?php endif; ?>
				<p class="acswp-field__help" id="<?php echo esc_attr( $id ); ?>-help"><?php echo esc_html( $field['help'] ); ?> <?php $this->docs_link( $field['docs'][0], $field['docs'][1] ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Sanitize the settings before they are saved.
	 *
	 * Only known keys are kept, checkboxes become 1, numbers become positive
	 * integers (empty means "use the Action Scheduler default") and the
	 * retention unit must be one of the allowed units.
	 *
	 * @param mixed $input Raw settings from the form.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input     = is_array( $input ) ? $input : [];
		$sanitized = [];

		foreach ( [ 'admin_bar', 'unique_action', 'disable_past_due_checking' ] as $key ) {
			if ( ! empty( $input[ $key ] ) ) {
				$sanitized[ $key ] = 1;
			}
		}

		// Minimum values. The timeout is in seconds: a very small value makes
		// Action Scheduler reset actions that are still running, so they run twice.
		$numbers = [
			'data_retention_period' => 1,
			'queue_batch_size'      => 1,
			'concurrent_batches'    => 1,
			'timeout'               => 60,
			'time_limit'            => 10,
		];

		foreach ( $numbers as $key => $min ) {
			if ( isset( $input[ $key ] ) && '' !== $input[ $key ] ) {
				// Not absint(): it would turn -30 into 30. Text, 0 and negative numbers are dropped.
				$value = is_numeric( $input[ $key ] ) ? (int) $input[ $key ] : 0;
				if ( $value > 0 ) {
					$sanitized[ $key ] = max( $min, $value );
				}
			}
		}

		$units = [ 'minutes', 'hours', 'days', 'weeks', 'months', 'years' ];
		if ( isset( $input['data_retention_unit'] ) && in_array( $input['data_retention_unit'], $units, true ) ) {
			$sanitized['data_retention_unit'] = $input['data_retention_unit'];
		}

		return $sanitized;
	}

	/**
	 * Print a "Learn more" link to a docs page.
	 *
	 * @param string $page   Docs page, relative to the docs/ folder.
	 * @param string $anchor Section of the page, without the # sign.
	 */
	private function docs_link( $page, $anchor = '' ) {
		printf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( $this->docs_url( $page, $anchor ) ),
			esc_html__( 'Learn more', 'migrate-wp-cron-to-action-scheduler' )
		);
	}
}
