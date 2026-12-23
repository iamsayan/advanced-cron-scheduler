#!/usr/bin/env bash
# Run the integration tests against a WordPress install that has this plugin
# in wp-content/plugins/<folder>. Needs WP-CLI.
#
# Usage: .github/scripts/run-integration-tests.sh <wordpress-path> [plugin-folder]
set -euo pipefail

WP_PATH="$1"
PLUGIN="${2:-advanced-cron-scheduler}"
TESTS_DIR="$(cd "$(dirname "$0")/../../tests/integration" && pwd)"

wp() { command wp --path="$WP_PATH" "$@"; }

check() {
	local name="$1" code="$2"
	if wp eval "$code"; then
		echo "PASS $name"
	else
		echo "FAIL $name"
		exit 1
	fi
}

# A plugin that sorts before this one and schedules its event while it loads,
# as ACF does.
EARLY="aaa-acswp-early"
EARLY_DIR="$(wp plugin path)/$EARLY"
cleanup() {
	command wp --path="$WP_PATH" plugin deactivate "$EARLY" --quiet 2>/dev/null || true
	rm -f "$EARLY_DIR/$EARLY.php"
	rmdir "$EARLY_DIR" 2>/dev/null || true
}

echo "== Activation and deactivation with WP-CLI"
wp plugin deactivate "$PLUGIN" --quiet 2>/dev/null || true
wp eval 'wp_schedule_event( time() + 3600, "hourly", "acswp_ci_event", array( "ci" ) );'
check 'event starts in WP Cron' 'foreach ( _get_cron_array() as $h ) { if ( isset( $h["acswp_ci_event"] ) ) { exit( 0 ); } } exit( 1 );'

wp plugin activate "$PLUGIN" --quiet
check 'activation moves the event to Action Scheduler' 'exit( 1 === count( as_get_scheduled_actions( array( "hook" => "acswp_ci_event", "group" => "mwpcac", "status" => "pending" ), "ids" ) ) ? 0 : 1 );'
check '...and removes it from WP Cron' 'foreach ( _get_cron_array() as $h ) { if ( isset( $h["acswp_ci_event"] ) ) { exit( 1 ); } } exit( 0 );'
check 'wp_next_scheduled() finds it' 'exit( wp_next_scheduled( "acswp_ci_event", array( "ci" ) ) ? 0 : 1 );'

wp plugin deactivate "$PLUGIN" --quiet
check 'deactivation moves the event back to WP Cron' '$e = wp_get_scheduled_event( "acswp_ci_event", array( "ci" ) ); exit( $e && "hourly" === $e->schedule ? 0 : 1 );'
check '...and removes action_scheduler_run_queue' 'exit( wp_next_scheduled( "action_scheduler_run_queue", array( "WP Cron" ) ) ? 1 : 0 );'

wp plugin activate "$PLUGIN" --quiet
wp eval 'wp_clear_scheduled_hook( "acswp_ci_event", array( "ci" ) );'
echo

echo "== A plugin that schedules its event while it loads"
trap cleanup EXIT
mkdir -p "$EARLY_DIR"
cat > "$EARLY_DIR/$EARLY.php" <<'PHP'
<?php
// Plugin Name: ACSWP test: early event
if ( ! wp_next_scheduled( 'acswp_ci_early' ) ) {
	wp_schedule_event( time(), 'daily', 'acswp_ci_early' );
}
PHP
wp plugin activate "$EARLY" --quiet
check 'this plugin stays first after another one is activated' 'exit( ACSWP_BASENAME === get_option( "active_plugins" )[0] ? 0 : 1 );'
wp eval '1;'
wp eval '1;'
check 'the event is in Action Scheduler once' 'exit( 1 === count( as_get_scheduled_actions( array( "hook" => "acswp_ci_early", "group" => "mwpcac", "status" => "pending" ), "ids" ) ) ? 0 : 1 );'
check '...and not in WP Cron' 'foreach ( _get_cron_array() as $h ) { if ( isset( $h["acswp_ci_early"] ) ) { exit( 1 ); } } exit( 0 );'
wp plugin deactivate "$EARLY" --quiet
wp eval 'wp_unschedule_hook( "acswp_ci_early" );'
echo

for test in "$TESTS_DIR"/*-test.php; do
	wp eval-file "$test"
done

echo "All integration tests passed."
