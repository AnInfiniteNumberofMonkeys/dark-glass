<?php
/**
 * Plugin Name: Infinite Monkeys Front-end Plugin Filter
 * Description: Stops back-office-only plugins from loading on anonymous front-end requests. Nothing is deactivated: the active-plugin list is only trimmed in memory for that one request. Installed, updated and removed by Infinite Monkeys Dark Glass.
 * Version:     1.1.0
 * Author:      An Infinite Number of Monkeys
 * Author URI:  https://infinitemonkeys.ca
 *
 * Do not edit this copy in wp-content/mu-plugins/: Dark Glass replaces it when
 * its bundled version changes. The master copy is in the Dark Glass plugin, in
 * includes/mu-plugin/. Keep the "0-" prefix: this has to load before other
 * must-use plugins (for example WP Umbrella's InitUmbrella.php), which read the
 * active-plugin list themselves.
 *
 * This has to be a must-use plugin. By the time Dark Glass itself loads,
 * WordPress has already started loading the regular plugins.
 *
 * Optional per-site settings in wp-config.php (WPCodeBox snippets load too late
 * to affect this):
 *
 *   // Skip more plugins on this site, by folder name.
 *   define( 'IMFPF_EXTRA', array( 'happyfiles-pro' ) );
 *
 *   // Never skip these, even if they are on the default list.
 *   define( 'IMFPF_KEEP', array( 'wp-health' ) );
 *
 *   // Replace the default list completely.
 *   define( 'IMFPF_PLUGINS', array( 'desktop-mode', 'novamira', 'novamira-pro' ) );
 *
 *   // Turn the filter off.
 *   define( 'IMFPF_DISABLE', true );
 *
 *   // Send an "X-IMFPF" response header on filtered requests (for testing).
 *   define( 'IMFPF_DEBUG', true );
 *
 * Plugins always load normally for: wp-admin, admin-ajax, admin-post, cron,
 * WP-CLI, XML-RPC, wp-login.php, anyone logged in (including the Bricks
 * builder and previews), every REST route except Bricks' public query routes,
 * the front-end URLs the skipped plugins answer themselves, and any request on
 * which WordPress has to rebuild its permalink rules.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'IMFPF_VERSION' ) ) {
	define( 'IMFPF_VERSION', '1.1.0' );
}

if ( ! class_exists( 'IMFPF_Filter', false ) ) {

	final class IMFPF_Filter {

		/** @var bool|null Decision for this request, once made. */
		private static $should_filter = null;

		/** @var string[] Plugin files left out of this request. */
		private static $removed = array();

		public static function boot() {
			add_filter( 'option_active_plugins', array( __CLASS__, 'filter_active_plugins' ), 1 );
			add_filter( 'pre_update_option_active_plugins', array( __CLASS__, 'protect_active_plugins' ), 999 );
			add_filter( 'pre_update_option_rewrite_rules', array( __CLASS__, 'protect_rewrite_rules' ), 999 );
		}

		/**
		 * Plugin folder names to skip on anonymous front-end requests.
		 *
		 * Only plugins that do nothing for visitors on any site belong here.
		 * Left out on purpose, because they can affect what visitors see:
		 *   happyfiles-pro - provides gallery blocks, shortcodes and Bricks elements.
		 *   alttext-ai     - fills in missing alt text while the page is built.
		 * Add them per site with IMFPF_EXTRA where that does not matter.
		 *
		 * @return string[]
		 */
		public static function default_folders() {
			return array(
				'desktop-mode', // OpenStation.
				'novamira',
				'novamira-pro',
				'wp-health',    // WP Umbrella.
				'admin-columns-pro',
				'brickslabs-bricks-navigator',
				'tiny-compress-images', // TinyPNG.
			);
		}

		/**
		 * The list for this site and request, after wp-config.php settings and safety checks.
		 *
		 * @return string[]
		 */
		public static function excluded_folders() {
			$folders = defined( 'IMFPF_PLUGINS' ) && is_array( IMFPF_PLUGINS ) ? IMFPF_PLUGINS : self::default_folders();

			if ( defined( 'IMFPF_EXTRA' ) && is_array( IMFPF_EXTRA ) ) {
				$folders = array_merge( $folders, IMFPF_EXTRA );
			}

			// Dark Glass has front-end features of its own, so it is never skipped.
			$keep = array( 'infinite-monkeys-dark-glass' );

			if ( defined( 'IMFPF_KEEP' ) && is_array( IMFPF_KEEP ) ) {
				$keep = array_merge( $keep, IMFPF_KEEP );
			}

			// WP Umbrella's hardening options (user-enumeration blocking, security
			// headers, IP blocklists) act on front-end requests.
			if ( in_array( 'wp-health', $folders, true ) ) {
				$hardening = get_option( 'wp_umbrella_hardening_settings', array() );
				if ( is_array( $hardening ) && array_filter( $hardening ) ) {
					$keep[] = 'wp-health';
				}
			}

			// TinyPNG compresses images when they are uploaded, which a front-end
			// form can do, and swaps in WebP/AVIF images if conversion is set up.
			if ( in_array( 'tiny-compress-images', $folders, true ) ) {
				$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
				if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || get_option( 'tinypng_convert_format' ) ) {
					$keep[] = 'tiny-compress-images';
				}
			}

			return array_values( array_diff( array_unique( $folders ), $keep ) );
		}

		/**
		 * Decides whether a request is an anonymous front-end request that can
		 * skip the excluded plugins.
		 *
		 * @param string $path    Request path relative to the site's home path, starting with "/".
		 * @param array  $query   Query-string parameters ($_GET).
		 * @param array  $cookies Cookies ($_COOKIE).
		 * @param array  $server  Server variables ($_SERVER).
		 * @return bool
		 */
		public static function is_filterable_request( $path, array $query, array $cookies, array $server ) {
			// Back-end, background and command-line requests. With ALTERNATE_WP_CRON,
			// scheduled tasks run inside page views and need every plugin.
			foreach ( array( 'WP_ADMIN', 'DOING_AJAX', 'DOING_CRON', 'WP_CLI', 'XMLRPC_REQUEST', 'WP_INSTALLING', 'ALTERNATE_WP_CRON' ) as $constant ) {
				if ( defined( $constant ) && constant( $constant ) ) {
					return false;
				}
			}

			// Anyone logged in: keeps admin-bar items, previews and the Bricks builder working.
			foreach ( array_keys( $cookies ) as $name ) {
				if ( 0 === strpos( (string) $name, 'wordpress_logged_in_' ) ) {
					return false;
				}
			}

			// Remote-management calls from WP Umbrella.
			foreach ( array_keys( $server ) as $key ) {
				if ( 0 === strpos( (string) $key, 'HTTP_X_UMBRELLA' ) ) {
					return false;
				}
			}

			// REST API. Only Bricks' public query routes (shop filters, AJAX
			// pagination, infinite scroll) skip the plugins; every other route,
			// including the MCP connection and the plugins' own APIs, loads normally.
			$rest_prefix = '/' . trim( function_exists( 'rest_get_url_prefix' ) ? rest_get_url_prefix() : 'wp-json', '/' );
			$route       = null;
			if ( isset( $query['rest_route'] ) ) {
				$route = is_string( $query['rest_route'] ) ? '/' . ltrim( $query['rest_route'], '/' ) : '';
			} elseif ( $path === $rest_prefix || 0 === strpos( $path, $rest_prefix . '/' ) ) {
				$route = (string) substr( $path, strlen( $rest_prefix ) );
			}
			if ( null !== $route ) {
				return (bool) preg_match( '#^/bricks/v1/(query_result|load_query_page)/?$#', $route );
			}

			// Front-end URLs the excluded plugins answer themselves.
			$reserved_prefixes = array(
				'/wp-admin/',         // Paths such as /wp-admin/novamira-visual-workspace are routed through the front end.
				'/wp-login.php',
				'/openstation',       // OpenStation portal, web-app manifest and service worker.
				'/.well-known/',      // OAuth discovery.
				'/oauth/',            // OAuth endpoints.
				'/umbrella-backup',   // WP Umbrella backups.
				'/umbrella-restore',  // WP Umbrella restores.
			);
			foreach ( $reserved_prefixes as $prefix ) {
				if ( 0 === strpos( $path, $prefix ) ) {
					return false;
				}
			}

			// Novamira's OAuth fallback endpoints.
			if ( in_array( rtrim( $path, '/' ), array( '/authorize', '/register', '/token' ), true ) ) {
				return false;
			}

			foreach ( array( 'openstation_sw', 'openstation_chromeless', 'umbrella-backup', 'umbrella-restore' ) as $param ) {
				if ( isset( $query[ $param ] ) ) {
					return false;
				}
			}

			return true;
		}

		/**
		 * Whether WordPress will rebuild its permalink rules on this request.
		 * Without the skipped plugins, their URLs would be missing from the rules.
		 *
		 * @return bool
		 */
		private static function needs_rewrite_rebuild() {
			return '' !== (string) get_option( 'permalink_structure' ) && ! get_option( 'rewrite_rules' );
		}

		/**
		 * Request path relative to the site's home path.
		 *
		 * @return string
		 */
		private static function current_path() {
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
			$path = (string) parse_url( $uri, PHP_URL_PATH );
			$path = '' === $path ? '/' : $path;

			$home = rtrim( (string) parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), '/' );
			if ( '' !== $home && ( $path === $home || 0 === strpos( $path, $home . '/' ) ) ) {
				$path = (string) substr( $path, strlen( $home ) );
				$path = '' === $path ? '/' : $path;
			}

			return $path;
		}

		/**
		 * Whether the current request should skip the excluded plugins. Decided once per request.
		 *
		 * @return bool
		 */
		public static function should_filter() {
			if ( null === self::$should_filter ) {
				self::$should_filter = self::is_filterable_request( self::current_path(), (array) $_GET, (array) $_COOKIE, (array) $_SERVER )
					&& ! self::needs_rewrite_rebuild();
			}

			return self::$should_filter;
		}

		/**
		 * Trims the active-plugin list for anonymous front-end requests.
		 *
		 * @param mixed $plugins Active plugin files.
		 * @return mixed
		 */
		public static function filter_active_plugins( $plugins ) {
			if ( ! is_array( $plugins ) || ! self::should_filter() ) {
				return $plugins;
			}

			// Do nothing if Dark Glass is no longer active but this file was left behind.
			if ( ! preg_grep( '#(^|/)infinite-monkeys-dark-glass\.php$#', $plugins ) ) {
				return $plugins;
			}

			static $skip = null;
			if ( null === $skip ) {
				$skip = self::excluded_folders();
			}

			$kept = array();
			foreach ( $plugins as $file ) {
				if ( in_array( explode( '/', (string) $file )[0], $skip, true ) ) {
					self::$removed[ $file ] = $file;
				} else {
					$kept[] = $file;
				}
			}

			if ( self::$removed && defined( 'IMFPF_DEBUG' ) && IMFPF_DEBUG && ! headers_sent() ) {
				header( 'X-IMFPF: filtered; version=' . IMFPF_VERSION . '; skipped=' . count( self::$removed ) );
			}

			return $kept;
		}

		/**
		 * Safety net: if anything saves the active-plugin list during a filtered
		 * request, put the skipped plugins back so they are never deactivated.
		 *
		 * @param mixed $value New value being saved.
		 * @return mixed
		 */
		public static function protect_active_plugins( $value ) {
			if ( ! self::$removed || ! is_array( $value ) ) {
				return $value;
			}

			return array_values( array_unique( array_merge( $value, array_values( self::$removed ) ) ) );
		}

		/**
		 * Safety net: if a plugin rebuilds the permalink rules during a filtered
		 * request, do not save the incomplete set. Leaving the option empty makes
		 * WordPress rebuild it on the next request, which loads every plugin.
		 *
		 * @param mixed $value New value being saved.
		 * @return mixed
		 */
		public static function protect_rewrite_rules( $value ) {
			return self::$removed ? '' : $value;
		}
	}

	if ( ! ( defined( 'IMFPF_DISABLE' ) && IMFPF_DISABLE ) ) {
		IMFPF_Filter::boot();
	}
}
