
<?php
/**
 * IMDG - Use WordPress 7.2's new admin SVG icons in the OpenStation dock.
 *
 * WP 7.2 keeps Dashicons classes in the $menu global and only swaps them
 * for core-admin SVGs when menu-header.php renders the sidebar, via
 * WP_Icons_Registry::get_admin_icon_name_for_dashicon(). OpenStation's
 * payload reads $menu[ $i ][6] directly and never asks for that mapping,
 * so the dock still gets the old Dashicons.
 *
 * This maps each dock item's Dashicon to its core-admin replacement and
 * runs it through OpenStation's own resolver, which turns a registry
 * name into the SVG data URI the dock already knows how to paint.
 * Dashicons with no replacement (and anything on WP < 7.2) pass through
 * untouched.
 */
 
defined( 'ABSPATH' ) || exit;
 
add_filter( 'openstation_dock_item', 'imdg_dock_item_wp72_icon', 5 );
 
function imdg_dock_item_wp72_icon( $item ) {
	if (
		empty( $item['icon'] )
		|| ! is_string( $item['icon'] )
		|| ! str_starts_with( $item['icon'], 'dashicons-' )
		|| ! class_exists( 'WP_Icons_Registry' )
		|| ! method_exists( 'WP_Icons_Registry', 'get_admin_icon_name_for_dashicon' )
		|| ! function_exists( 'openstation_resolve_menu_icon_name' )
		|| ! function_exists( 'openstation_sanitize_dock_icon' )
	) {
		return $item;
	}
 
	$name = WP_Icons_Registry::get_instance()->get_admin_icon_name_for_dashicon( $item['icon'] );
	if ( ! $name ) {
		return $item;
	}
 
	$uri = openstation_resolve_menu_icon_name( $name );
	if ( is_string( $uri ) && str_starts_with( $uri, 'data:image/svg+xml' ) ) {
		$item['icon'] = openstation_sanitize_dock_icon( $uri );
	}
 
	return $item;
}
