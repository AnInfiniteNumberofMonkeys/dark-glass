<?php
/**
 * Bricks Element Manager enforcement.
 *
 * Bricks' Element Manager (Bricks > Elements) only skips its general elements
 * when they are set to "Disabled". WooCommerce elements and elements added by
 * plugins (Advanced Themer, HappyFiles, BricksExtras, ...) keep being
 * registered and prepared on every front-end page, which costs time on each
 * uncached request (Bricks builds the full control set of every registered
 * element on the 'wp' hook).
 *
 * This removes every element set to "Disabled" from Bricks' element registry
 * just before Bricks prepares them, so the Element Manager does what its
 * screen says on every site. What is disabled is managed per site in
 * Bricks > Elements; there is no list to maintain here. Elements Bricks marks
 * as mandatory are never removed.
 *
 * Scope: front-end page loads only. The 'wp' hook does not fire in wp-admin,
 * AJAX, REST or cron, and the Bricks builder is skipped explicitly, so the
 * builder, Bricks > Elements and Bricks' REST routes (query filters, AJAX
 * pagination) keep the full set.
 *
 * Safe on sites without Bricks, and on Bricks versions without the Element
 * Manager: it does nothing when the methods it relies on are missing. The
 * feature can be turned off per site with the imdg_enforce_bricks_element_manager
 * filter.
 *
 * Before relying on it on a site, check that nothing set to "Disabled" is used
 * in a page, template or component: a disabled element that is in use stops
 * rendering, exactly as it would for Bricks' own general elements.
 *
 * Install: save as includes/bricks-element-manager.php and add this line to
 * infinite-monkeys-dark-glass.php, after the bricks-compat.php line:
 *
 *   require_once IMDG_PLUGIN_DIR . 'includes/bricks-element-manager.php';
 *
 * To turn it off on one site (for example in WPCodeBox):
 *
 *   add_filter( 'imdg_enforce_bricks_element_manager', '__return_false' );
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes elements set to "Disabled" in the Element Manager from the registry.
 *
 * Runs on 'wp' at priority 1, ahead of Bricks\Elements::load_elements (priority 10)
 * and after every element has been registered on 'init'.
 */
function imdg_enforce_bricks_element_manager() {
    if ( ! class_exists( '\Bricks\Elements' ) || ! method_exists( '\Bricks\Elements', 'manager' ) ) {
        return;
    }

    if ( ! apply_filters( 'imdg_enforce_bricks_element_manager', true ) ) {
        return;
    }

    // Leave the Bricks builder, its preview iframe and its calls untouched.
    foreach ( array( 'bricks_is_builder', 'bricks_is_builder_main', 'bricks_is_builder_iframe', 'bricks_is_builder_call' ) as $fn ) {
        if ( function_exists( $fn ) && $fn() ) {
            return;
        }
    }

    $manager = \Bricks\Elements::manager();
    if ( empty( $manager ) || ! is_array( $manager ) ) {
        return;
    }

    $mandatory = method_exists( '\Bricks\Elements', 'mandatory_elements' )
        ? (array) \Bricks\Elements::mandatory_elements()
        : array();

    foreach ( $manager as $name => $settings ) {
        if ( ! is_array( $settings ) || ( isset( $settings['status'] ) ? $settings['status'] : '' ) !== 'disabled' ) {
            continue;
        }
        if ( in_array( $name, $mandatory, true ) ) {
            continue;
        }
        unset( \Bricks\Elements::$elements[ $name ] );
    }
}
add_action( 'wp', 'imdg_enforce_bricks_element_manager', 1 );
