<?php
/**
 * Settings screen markup, included by Settings::render_settings_page().
 *
 * @package Advanced Cron Scheduler
 *
 * @var ACSWP\Plugin\Core\Settings $this
 * @var array                      $tabs Tabs, their sections and fields.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="acswp-admin">
	<header class="acswp-header">
		<div class="acswp-header__bar">
			<div class="acswp-brand">
				<span class="acswp-brand__icon dashicons dashicons-clock" aria-hidden="true"></span>
				<span class="acswp-brand__name">Advanced Cron Scheduler</span>
				<span class="acswp-brand__version"><?php echo esc_html( ACSWP_VERSION ); ?></span>
			</div>
			<div class="acswp-header__links">
				<a href="<?php echo esc_url( $this->tasks_url() ); ?>"><span class="dashicons dashicons-list-view" aria-hidden="true"></span><span class="acswp-header__text"><?php esc_html_e( 'Scheduled tasks', 'migrate-wp-cron-to-action-scheduler' ); ?></span></a>
				<a href="<?php echo esc_url( $this->docs_url() ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-book" aria-hidden="true"></span><span class="acswp-header__text"><?php esc_html_e( 'Documentation', 'migrate-wp-cron-to-action-scheduler' ); ?></span></a>
				<a href="https://wordpress.org/support/plugin/migrate-wp-cron-to-action-scheduler/" target="_blank" rel="noopener"><span class="dashicons dashicons-sos" aria-hidden="true"></span><span class="acswp-header__text"><?php esc_html_e( 'Support', 'migrate-wp-cron-to-action-scheduler' ); ?></span></a>
			</div>
		</div>
		<div class="acswp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'migrate-wp-cron-to-action-scheduler' ); ?>">
			<?php foreach ( $tabs as $acswp_key => $acswp_tab ) : ?>
				<a href="#<?php echo esc_attr( $acswp_key ); ?>" class="acswp-tab" role="tab" id="acswp-tab-<?php echo esc_attr( $acswp_key ); ?>" aria-controls="acswp-panel-<?php echo esc_attr( $acswp_key ); ?>" data-tab="<?php echo esc_attr( $acswp_key ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $acswp_tab['icon'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $acswp_tab['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</header>

	<div class="wrap acswp-wrap">
		<h1 class="screen-reader-text"><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<hr class="wp-header-end" />

		<div class="acswp-layout">
			<form id="acswp-form" method="post" action="options.php" novalidate>
				<?php settings_fields( 'acswp_settings' ); ?>

				<?php foreach ( $tabs as $acswp_key => $acswp_tab ) : ?>
					<div id="acswp-panel-<?php echo esc_attr( $acswp_key ); ?>" role="tabpanel" aria-labelledby="acswp-tab-<?php echo esc_attr( $acswp_key ); ?>">
						<?php foreach ( $acswp_tab['sections'] as $acswp_section ) : ?>
							<section class="acswp-section">
								<div class="acswp-section__header">
									<h2><?php echo esc_html( $acswp_section['title'] ); ?></h2>
									<p><?php echo esc_html( $acswp_section['help'] ); ?></p>
								</div>
								<div class="acswp-section__body">
									<?php
									foreach ( $acswp_section['fields'] as $acswp_field => $acswp_args ) {
										$this->render_field( $acswp_field, $acswp_args );
									}
									?>
								</div>
							</section>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<div class="acswp-savebar">
					<p class="acswp-savebar__status" role="status"></p>
					<span class="acswp-savebar__hint" hidden>
						<?php
						/* translators: %s: keyboard shortcut, Ctrl+S or ⌘S. */
						echo esc_html( sprintf( __( 'Press %s to save', 'migrate-wp-cron-to-action-scheduler' ), 'Ctrl+S' ) );
						?>
					</span>
					<?php submit_button( __( 'Save Changes', 'migrate-wp-cron-to-action-scheduler' ), 'primary', 'acswp-save', false ); ?>
				</div>
			</form>

			<aside class="acswp-sidebar" aria-label="<?php esc_attr_e( 'Help and support', 'migrate-wp-cron-to-action-scheduler' ); ?>">
				<div class="acswp-card">
					<h2><?php esc_html_e( 'Documentation', 'migrate-wp-cron-to-action-scheduler' ); ?></h2>
					<p><?php esc_html_e( 'Every feature and setting, explained step by step.', 'migrate-wp-cron-to-action-scheduler' ); ?></p>
					<ul>
						<li><a href="<?php echo esc_url( $this->docs_url( 'getting-started/quick-start.md' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Quick start', 'migrate-wp-cron-to-action-scheduler' ); ?></a></li>
						<li><a href="<?php echo esc_url( $this->docs_url( 'settings/overview.md' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Settings reference', 'migrate-wp-cron-to-action-scheduler' ); ?></a></li>
						<li><a href="<?php echo esc_url( $this->docs_url( 'help/faq.md' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'FAQ', 'migrate-wp-cron-to-action-scheduler' ); ?></a></li>
						<li><a href="<?php echo esc_url( $this->docs_url( 'help/troubleshooting.md' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Troubleshooting', 'migrate-wp-cron-to-action-scheduler' ); ?></a></li>
					</ul>
				</div>
				<div class="acswp-card">
					<h2><?php esc_html_e( 'Buy me a coffee!', 'migrate-wp-cron-to-action-scheduler' ); ?></h2>
					<p><?php esc_html_e( 'This plugin is free. If it is useful to you, a donation supports its development. You can donate via PayPal.', 'migrate-wp-cron-to-action-scheduler' ); ?></p>
					<div class="acswp-coffee">
						<label for="acswp-coffee-amount" class="screen-reader-text"><?php esc_html_e( 'Amount', 'migrate-wp-cron-to-action-scheduler' ); ?></label>
						<select id="acswp-coffee-amount">
							<?php foreach ( range( 5, 15 ) as $acswp_amount ) : ?>
								<option value="<?php echo esc_attr( $acswp_amount . 'usd' ); ?>" <?php selected( 10, $acswp_amount ); ?>>$<?php echo esc_html( (string) $acswp_amount ); ?></option>
							<?php endforeach; ?>
							<option value=""><?php esc_html_e( 'Custom', 'migrate-wp-cron-to-action-scheduler' ); ?></option>
						</select>
						<a class="button button-primary acswp-coffee__button" href="https://www.paypal.me/iamsayan/10usd" data-link="https://www.paypal.me/iamsayan/" target="_blank" rel="noopener"><?php esc_html_e( 'Buy me a coffee!', 'migrate-wp-cron-to-action-scheduler' ); ?></a>
					</div>
				</div>
				<div class="acswp-card">
					<h2><?php esc_html_e( 'Spread the word', 'migrate-wp-cron-to-action-scheduler' ); ?></h2>
					<p><?php esc_html_e( 'A review or a share helps others find the plugin.', 'migrate-wp-cron-to-action-scheduler' ); ?></p>
					<div class="acswp-share">
						<a class="button" href="https://wordpress.org/support/plugin/migrate-wp-cron-to-action-scheduler/reviews/?filter=5#new-post" target="_blank" rel="noopener"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span><?php esc_html_e( 'Rate 5 stars', 'migrate-wp-cron-to-action-scheduler' ); ?></a>
						<a class="button acswp-share__icon" href="https://twitter.com/intent/tweet?text=Check%20out%20Advanced%20Cron%20Scheduler%2C%20a%20%23WordPress%20plugin%20that%20replaces%20WP%20Cron%20with%20Action%20Scheduler.&amp;url=https%3A%2F%2Fwordpress.org%2Fplugins%2Fmigrate-wp-cron-to-action-scheduler%2F&amp;via=im_sayaan" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Share on X', 'migrate-wp-cron-to-action-scheduler' ); ?>"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg><span class="screen-reader-text"><?php esc_html_e( 'Share on X', 'migrate-wp-cron-to-action-scheduler' ); ?></span></a>
						<a class="button acswp-share__icon" href="https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwordpress.org%2Fplugins%2Fmigrate-wp-cron-to-action-scheduler%2F" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Share on Facebook', 'migrate-wp-cron-to-action-scheduler' ); ?>"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false"><path fill="currentColor" d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.413c0-3.026 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.971H15.83c-1.49 0-1.955.93-1.955 1.886v2.264h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg><span class="screen-reader-text"><?php esc_html_e( 'Share on Facebook', 'migrate-wp-cron-to-action-scheduler' ); ?></span></a>
					</div>
				</div>
				<div class="acswp-card">
					<h2><?php esc_html_e( 'More plugins by the author', 'migrate-wp-cron-to-action-scheduler' ); ?></h2>
					<ul>
						<li><a href="https://wordpress.org/plugins/wp-last-modified-info/" target="_blank" rel="noopener">WP Last Modified Info</a></li>
						<li><a href="https://wordpress.org/plugins/wp-auto-republish/" target="_blank" rel="noopener">RevivePress</a></li>
						<li><a href="https://wordpress.org/plugins/remove-wp-meta-tags/" target="_blank" rel="noopener">Easy Header Footer</a></li>
						<li><a href="https://wordpress.org/plugins/simple-posts-ticker/" target="_blank" rel="noopener">Simple Posts Ticker</a></li>
						<li><a href="https://wordpress.org/plugins/change-wp-page-permalinks/" target="_blank" rel="noopener">WP Page Permalink Extension</a></li>
					</ul>
				</div>
				<p class="acswp-credits">Developed with <span class="acswp-credits__heart">♥</span> by <a href="https://www.sayandatta.co.in" target="_blank" rel="noopener">Sayan Datta</a> · <a href="https://www.sayandatta.co.in/contact/" target="_blank" rel="noopener">Hire Me</a> · <a href="https://github.com/iamsayan/advanced-cron-scheduler" target="_blank" rel="noopener">GitHub</a> · <a href="https://translate.wordpress.org/projects/wp-plugins/migrate-wp-cron-to-action-scheduler" target="_blank" rel="noopener">Translate</a></p>
			</aside>
		</div>
	</div>
</div>
