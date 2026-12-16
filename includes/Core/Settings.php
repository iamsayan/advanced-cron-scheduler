<?php
/**
 * Settings fields.
 *
 * @since      1.0.8
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Core
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Core;

use ACSWP\Plugin\Helpers\Hooker;
use ACSWP\Plugin\Helpers\HelperFunctions;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class Settings
{
	use Hooker;
    use HelperFunctions;

	/**
	 * Register functions.
	 */
	public function register() {
		$this->action( 'admin_init', 'register_fields' );
		$this->action( 'admin_menu', 'add_settings_page' );
	}

	public function style() {
		?>
		<style>
			.acswp-settings {
				display: flex;
				flex-direction: column;
				gap: 6px;
			}
			.acswp-settings small {
				font-size: 12px;
				color: #666;
			}
			.acswp-help {
				margin-top: 20px;
				color: #646970;
			}
		</style>
		<?php
	}

	/**
	 * Add settings page to menu
	 */
	public function add_settings_page() {
		$page = add_options_page(
			__( 'Advanced Cron Scheduler', 'migrate-wp-cron-to-action-scheduler' ),
			__( 'Advanced Scheduler', 'migrate-wp-cron-to-action-scheduler' ),
			'manage_options',
			'advanced-cron-scheduler',
			[ $this, 'render_settings_page' ]
		);

		$this->action( 'admin_print_styles-' . $page, 'style' );
	}

	/**
	 * Render the settings page
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<a href="<?php echo esc_url( $this->docs_url() ); ?>" class="page-title-action" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'migrate-wp-cron-to-action-scheduler' ); ?></a>
			<hr class="wp-header-end">
			<form action="options.php" method="post">
				<?php
				settings_fields( 'acswp_settings' );
				do_settings_sections( 'advanced-cron-scheduler' );
				submit_button();
				?>
			</form>
			<p class="acswp-help">
				<?php
				printf(
					/* translators: 1: Link to the documentation, 2: Link to the FAQ, 3: Link to the troubleshooting guide. */
					esc_html__( 'Need help? Read the %1$s, the %2$s or the %3$s.', 'migrate-wp-cron-to-action-scheduler' ),
					'<a href="' . esc_url( $this->docs_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'documentation', 'migrate-wp-cron-to-action-scheduler' ) . '</a>',
					'<a href="' . esc_url( $this->docs_url( 'help/faq.md' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'FAQ', 'migrate-wp-cron-to-action-scheduler' ) . '</a>',
					'<a href="' . esc_url( $this->docs_url( 'help/troubleshooting.md' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'troubleshooting guide', 'migrate-wp-cron-to-action-scheduler' ) . '</a>'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Register custom settings.
	 */
	public function register_fields() {
		$fields = [
			'admin_bar'                 => __( 'Show Admin Bar', 'migrate-wp-cron-to-action-scheduler' ),
			'unique_action'             => __( 'Enable Unique Actions', 'migrate-wp-cron-to-action-scheduler' ),
			'disable_past_due_checking' => __( 'Disable Past-Due Checking', 'migrate-wp-cron-to-action-scheduler' ),
			'data_retention_period'     => __( 'Data Retention Period', 'migrate-wp-cron-to-action-scheduler' ),
			'data_retention_unit'       => '',
			'queue_batch_size'          => __( 'Queue Batch Size', 'migrate-wp-cron-to-action-scheduler' ),
			'concurrent_batches'        => __( 'Concurrent Batches', 'migrate-wp-cron-to-action-scheduler' ),
			'timeout'                   => __( 'Timeout', 'migrate-wp-cron-to-action-scheduler' ),
			'time_limit'                => __( 'Time Limit', 'migrate-wp-cron-to-action-scheduler' ),
		];

		add_settings_section(
			'acswp_section',
			__( 'Settings', 'migrate-wp-cron-to-action-scheduler' ),
			[ $this, 'description' ],
			'advanced-cron-scheduler'
		);

		register_setting(
			'acswp_settings',
			'acswp_settings',
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => [],
			]
		);

		foreach ( $fields as $field => $name ) {
			if ( ! empty( $name ) ) {
				add_settings_field(
					$field,
					$name,
					[ $this, $field . '_field' ],
					'advanced-cron-scheduler',
					'acswp_section'
				);
			}
		}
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

	/* 
	 * Description field
	 */
	public function description() { ?>
		<div id="acswp-settings"><?php esc_html_e( 'Customize Advanced Cron Scheduler Plugin settings here. Leave a field empty to keep the Action Scheduler default.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/overview.md' ); ?></div>
		<?php
	}

	/* 
	 * Admin bar field
	 */
	public function admin_bar_field() { ?>
		<div class="acswp-settings">
			<label><input type="checkbox" name="acswp_settings[admin_bar]" value="1" <?php checked( $this->get_settings( 'admin_bar' ), 1 ); ?> /> <?php esc_html_e( 'Show Action Scheduler Link in Admin Bar', 'migrate-wp-cron-to-action-scheduler' ); ?></label>
			<small><?php esc_html_e( 'Adds a "Tasks" link to the admin bar for administrators.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/overview.md', 'show-admin-bar' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Unique actions field
	 */
	public function unique_action_field() { ?>
		<div class="acswp-settings">
			<label><input type="checkbox" name="acswp_settings[unique_action]" value="1" <?php checked( $this->get_settings( 'unique_action' ), 1 ); ?> /> <?php esc_html_e( 'Enabling Unique Actions will prevent actions from being duplicated', 'migrate-wp-cron-to-action-scheduler' ); ?></label>
			<small><?php esc_html_e( 'Only one pending action per hook is allowed, whatever its arguments. Leave this off unless every hook on your site needs only one pending task at a time.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/overview.md', 'enable-unique-actions' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Disable past-due actions checking field
	 */
	public function disable_past_due_checking_field() { ?>
		<div class="acswp-settings">
			<label><input type="checkbox" name="acswp_settings[disable_past_due_checking]" value="1" <?php checked( $this->get_settings( 'disable_past_due_checking' ), 1 ); ?> /> <?php esc_html_e( 'Disable Past-Due Actions Checking', 'migrate-wp-cron-to-action-scheduler' ); ?></label>
			<small><?php esc_html_e( 'Hides the Action Scheduler notice about actions that should have run long ago.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/overview.md', 'disable-past-due-checking' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Data retention period field
	 */
	public function data_retention_period_field() { ?>
		<div class="acswp-settings">
			<div style="display: flex;">
				<input type="number" min="1" name="acswp_settings[data_retention_period]" placeholder="30" value="<?php echo esc_attr( $this->get_settings( 'data_retention_period' ) ); ?>" style="width: 100px;" />
				<select name="acswp_settings[data_retention_unit]">
					<?php
					$units = [
						'minutes' => __( 'Minutes', 'migrate-wp-cron-to-action-scheduler' ),
						'hours'   => __( 'Hours', 'migrate-wp-cron-to-action-scheduler' ),
						'days'    => __( 'Days', 'migrate-wp-cron-to-action-scheduler' ),
						'weeks'   => __( 'Weeks', 'migrate-wp-cron-to-action-scheduler' ),
						'months'  => __( 'Months', 'migrate-wp-cron-to-action-scheduler' ),
						'years'   => __( 'Years', 'migrate-wp-cron-to-action-scheduler' ),
					];
					$selected_unit = $this->get_settings( 'data_retention_unit', 'days' );
					
					foreach ( $units as $value => $label ) {
						printf(
							'<option value="%s" %s>%s</option>',
							esc_attr( $value ),
							selected( $selected_unit, $value, false ),
							esc_html( $label )
						);
					}
					?>
				</select>
			</div>
			<small><?= esc_html__( 'By default, Action Scheduler deletes completed and canceled actions after 30 days. Use this field to keep them for a shorter or longer time.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/overview.md', 'data-retention-period' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Queue batch size field
	 */
	public function queue_batch_size_field() { ?>
		<div class="acswp-settings">
			<input type="number" min="1" name="acswp_settings[queue_batch_size]" placeholder="25" value="<?php echo esc_attr( $this->get_settings( 'queue_batch_size' ) ); ?>" style="width: 100px;" />
			<small><?= esc_html__( 'By default, Action Scheduler claims a batch of 25 actions. This small batch size is because the default time limit is only 30 seconds. However, if your actions are processing very quickly use this field to increase the batch size.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/performance-tuning.md', 'queue-batch-size' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Concurrent batches field
	 */
	public function concurrent_batches_field() { ?>
		<div class="acswp-settings">
			<input type="number" min="1" name="acswp_settings[concurrent_batches]" placeholder="1" value="<?php echo esc_attr( $this->get_settings( 'concurrent_batches' ) ); ?>" style="width: 100px;" />
			<small><?= esc_html__( 'By default, Action Scheduler will run only one concurrent batches of actions. This is to prevent consuming a lot of available connections or processes on your webserver.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/performance-tuning.md', 'concurrent-batches' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Timeout field
	 */
	public function timeout_field() {
		?>
		<div class="acswp-settings">
			<span><input type="number" min="60" name="acswp_settings[timeout]" placeholder="300" value="<?php echo esc_attr( $this->get_settings( 'timeout' ) ); ?>" style="width: 100px;" /> <?php esc_html_e( 'seconds', 'migrate-wp-cron-to-action-scheduler' ); ?></span>
			<small><?= esc_html__( 'Value in seconds (minimum 60). By default Action Scheduler resets actions claimed for more than 5 minutes (300 seconds). If you increase the batch size or time limit, also increase this value so running actions are not reset before they finish.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/performance-tuning.md', 'timeout' ); ?></small>
		</div>
		<?php
	}

	/* 
	 * Time limit field
	 */
	public function time_limit_field() {
		?>
		<div class="acswp-settings">
			<span><input type="number" min="10" name="acswp_settings[time_limit]" placeholder="30" value="<?php echo esc_attr( $this->get_settings( 'time_limit' ) ); ?>" style="width: 100px;" /> <?php esc_html_e( 'seconds', 'migrate-wp-cron-to-action-scheduler' ); ?></span>
			<small><?= esc_html__( 'By default, Action Scheduler will only process actions for a maximum of 30 seconds in each request. This time limit minimises the risk of a script timeout on unknown hosting environments, some of which enforce 30 second timeouts. If your host supports time limits longer than this for web requests, use this field to increase this time limit. This allows more actions to be processed in each request and reduces the lag between processing each queue, greatly speeding up the processing rate of scheduled actions.', 'migrate-wp-cron-to-action-scheduler' ); ?> <?php $this->docs_link( 'settings/performance-tuning.md', 'time-limit' ); ?></small>
		</div>
		<?php
	}
}