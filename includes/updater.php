<?php
/**
 * Plugin update checker.
 *
 * Wires up Plugin Update Checker (vendored in vendor/plugin-update-checker,
 * https://github.com/YahnisElsts/plugin-update-checker) so every site
 * running this plugin sees a normal wp-admin update notification whenever
 * a new tagged release goes up on GitHub.
 *
 * The repo (https://github.com/AnInfiniteNumberofMonkeys/dark-glass) is
 * public, so no authentication token is required. A token can optionally be
 * supplied per site via the IMDG_GITHUB_TOKEN constant in wp-config.php to
 * raise the GitHub API rate limit (see below). Never commit a token to the
 * repo - GitHub secret scanning will revoke it.
 *
 * To release an update:
 *   1. Bump the version in the main plugin file (the "Version:" header
 *      AND the IMDG_VERSION constant - both need to match and both need
 *      to go up) and in readme.txt's "Stable tag:".
 *   2. Push the change to the main branch on GitHub.
 *   3. On GitHub, go to the repo's "Releases" page and draft a new
 *      release, creating a new tag named vX.Y.Z to match the version
 *      from step 1 exactly, and publish it.
 *
 * When GitHub is contacted:
 *   Each update check makes several GitHub API calls (latest release, the
 *   main plugin file, readme.txt, latest commit), each taking roughly
 *   400-500 ms. By default PUC also runs the check on admin_init, which
 *   means any admin-context request - including remote management/monitoring
 *   calls such as WP Umbrella's - can end up waiting on GitHub.
 *
 *   To keep that cost off live requests, checks are only allowed:
 *     - in WP-Cron (PUC's own twice-daily scheduled check),
 *     - on Dashboard -> Updates (including "Check Again"),
 *     - on the Plugins screen and update.php,
 *     - right after an upgrade completes.
 *   Update notices still appear everywhere else, because PUC injects its
 *   cached result into WordPress's update_plugins transient.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', function () {
	$loader = IMDG_PLUGIN_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
	if ( ! file_exists( $loader ) ) {
		return;
	}
	require_once $loader;

	$update_checker = \YahnisElsts\PluginUpdateChecker\v5p7\PucFactory::buildUpdateChecker(
		'https://github.com/AnInfiniteNumberofMonkeys/dark-glass/',
		IMDG_PLUGIN_DIR . 'infinite-monkeys-dark-glass.php',
		'infinite-monkeys-dark-glass'
	);

	// Use GitHub releases (not just tags) as the update source, so a
	// changelog can be attached to each release.
	$update_checker->getVcsApi()->enableReleaseAssets();

	// Optional: a fine-grained, read-only token defined in wp-config.php.
	// Unauthenticated GitHub API calls are limited to 60 per hour per IP,
	// and shared hosting servers share outbound IPs with other sites.
	if ( defined( 'IMDG_GITHUB_TOKEN' ) && IMDG_GITHUB_TOKEN ) {
		$update_checker->setAuthentication( IMDG_GITHUB_TOKEN );
	}

	// Only contact GitHub from cron or from the screens where someone is
	// actually looking at updates. Filter name: puc_check_now-infinite-monkeys-dark-glass
	add_filter( $update_checker->getUniqueName( 'check_now' ), 'imdg_allow_update_check' );
} );

/**
 * Decide whether PUC may run a live update check in the current request.
 *
 * @param bool $should_check PUC's own decision (based on time since last check).
 * @return bool
 */
function imdg_allow_update_check( $should_check ) {
	if ( ! $should_check ) {
		return false;
	}

	if ( wp_doing_cron() ) {
		return true;
	}

	// doing_action() looks at the whole hook stack, so this works even
	// though we are inside PUC's own check_now filter.
	$allowed_hooks = array(
		'load-update-core.php',
		'load-plugins.php',
		'load-update.php',
		'upgrader_process_complete',
	);
	foreach ( $allowed_hooks as $hook ) {
		if ( doing_action( $hook ) ) {
			return true;
		}
	}

	// Everything else (admin_init on other screens, AJAX, REST, remote
	// management requests) uses the cached result.
	return false;
}

/**
 * Cap the timeout on GitHub metadata lookups so a slow or rate-limited API
 * can't hold a PHP worker for long. Release downloads (zipball and
 * release assets) are left alone, since they legitimately take longer.
 */
add_filter( 'http_request_args', function ( $args, $url ) {
	$prefix = 'https://api.github.com/repos/AnInfiniteNumberofMonkeys/dark-glass/';
	if ( 0 !== strpos( $url, $prefix ) ) {
		return $args;
	}

	$path = substr( $url, strlen( $prefix ) );
	if ( 0 === strpos( $path, 'zipball' ) || false !== strpos( $path, 'releases/assets/' ) ) {
		return $args;
	}

	$current         = isset( $args['timeout'] ) ? (float) $args['timeout'] : 5;
	$args['timeout'] = min( $current, 4 );

	return $args;
}, 10, 2 );
