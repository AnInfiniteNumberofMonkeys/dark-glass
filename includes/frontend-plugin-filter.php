<?php
/**
 * Front-end plugin filter.
 *
 * Keeps plugins that only matter in the back office (OpenStation, Novamira,
 * WP Umbrella, ...) from loading when an anonymous visitor views the site.
 *
 * WordPress loads every active plugin on every uncached page. The only place to
 * change that is a must-use plugin, which runs before the regular plugins, so
 * Dark Glass ships one in includes/mu-plugin/ and this module keeps the copy in
 * wp-content/mu-plugins/ in step with it:
 *
 *   - installs it, or replaces an older version, on the next wp-admin page load
 *   - removes it when Dark Glass is deactivated
 *   - takes over from the standalone Front-end Plugin Filter 1.0.0, which has
 *     the same file name
 *
 * The list of plugins and the per-site wp-config.php settings are documented at
 * the top of includes/mu-plugin/0-im-frontend-plugin-filter.php.
 *
 * To change the must-use plugin: edit the bundled copy, then raise its version
 * in three places: its "Version:" header, its IMFPF_VERSION constant and
 * IMDG_FPF_VERSION below.
 *
 * To turn the feature off on one site (this also removes the file):
 *
 *   add_filter( 'imdg_frontend_plugin_filter', '__return_false' );
 *
 * Not available on multisite, where plugins can also be active network-wide.
 */

defined( 'ABSPATH' ) || exit;

define( 'IMDG_FPF_VERSION', '1.1.0' );
define( 'IMDG_FPF_FILE', '0-im-frontend-plugin-filter.php' );

/**
 * Where the must-use copy lives.
 *
 * @return string
 */
function imdg_fpf_target() {
    return WPMU_PLUGIN_DIR . '/' . IMDG_FPF_FILE;
}

/**
 * Whether the file at the target is ours, so nothing else is ever overwritten or deleted.
 *
 * @return bool
 */
function imdg_fpf_target_is_ours() {
    $head = @file_get_contents( imdg_fpf_target(), false, null, 0, 1024 );

    return is_string( $head ) && false !== strpos( $head, 'Infinite Monkeys Front-end Plugin Filter' );
}

/**
 * Copies the bundled file into wp-content/mu-plugins/.
 *
 * Written to a temporary file first and then renamed, so a visitor can never
 * load a half-written must-use plugin.
 *
 * @return bool
 */
function imdg_fpf_install() {
    $target = imdg_fpf_target();

    if ( file_exists( $target ) && ! imdg_fpf_target_is_ours() ) {
        return false;
    }

    $code = @file_get_contents( IMDG_PLUGIN_DIR . 'includes/mu-plugin/' . IMDG_FPF_FILE );
    if ( ! is_string( $code ) || '' === $code || ! wp_mkdir_p( WPMU_PLUGIN_DIR ) ) {
        return false;
    }

    $temp = $target . '.' . wp_generate_password( 8, false ) . '.tmp';
    if ( strlen( $code ) !== @file_put_contents( $temp, $code ) ) {
        @unlink( $temp );
        return false;
    }

    @chmod( $temp, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
    if ( ! @rename( $temp, $target ) ) {
        @unlink( $temp );
        return false;
    }

    imdg_fpf_forget_compiled();

    return true;
}

/**
 * Deletes the must-use copy, if it is ours.
 */
function imdg_fpf_remove() {
    if ( file_exists( imdg_fpf_target() ) && imdg_fpf_target_is_ours() ) {
        @unlink( imdg_fpf_target() );
        imdg_fpf_forget_compiled();
    }
}

/**
 * Makes PHP pick up the changed file straight away.
 */
function imdg_fpf_forget_compiled() {
    clearstatcache( true, imdg_fpf_target() );
    if ( function_exists( 'opcache_invalidate' ) ) {
        @opcache_invalidate( imdg_fpf_target(), true );
    }
}

/**
 * Installs, updates or removes the must-use copy as needed.
 *
 * Costs one comparison when everything is in place: the running copy reports
 * its version in IMFPF_VERSION. Version 1.0.0 did not, so it gets replaced.
 */
function imdg_fpf_sync() {
    if ( is_multisite() ) {
        return;
    }

    if ( ! apply_filters( 'imdg_frontend_plugin_filter', true ) ) {
        imdg_fpf_remove();
        return;
    }

    if ( defined( 'IMFPF_VERSION' ) && IMDG_FPF_VERSION === IMFPF_VERSION ) {
        return;
    }

    // After a failure, wait an hour before trying again.
    if ( get_transient( 'imdg_fpf_failed' ) || ! wp_is_file_mod_allowed( 'imdg_frontend_plugin_filter' ) ) {
        return;
    }

    if ( ! imdg_fpf_install() ) {
        set_transient( 'imdg_fpf_failed', 1, HOUR_IN_SECONDS );
    }
}
add_action( 'admin_init', 'imdg_fpf_sync' );

/**
 * Says so on the Plugins screen if the file could not be written.
 */
function imdg_fpf_failure_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) || ! get_transient( 'imdg_fpf_failed' ) ) {
        return;
    }

    printf(
        '<div class="notice notice-warning"><p>%s</p></div>',
        esc_html( 'Dark Glass could not install its front-end plugin filter in ' . WPMU_PLUGIN_DIR . '. Check that the folder is writable. It will try again within an hour. Everything else works normally.' )
    );
}
add_action( 'admin_notices', 'imdg_fpf_failure_notice' );

register_deactivation_hook( IMDG_PLUGIN_DIR . 'infinite-monkeys-dark-glass.php', 'imdg_fpf_remove' );
