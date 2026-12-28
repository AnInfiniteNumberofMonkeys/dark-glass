<?php
/**
 * Plugin Name:       Infinite Monkeys Dark Glass Admin Theme
 * Plugin URI:        https://infinitemonkeys.ca/wp-admin-theme
 * Description:       A clean, minimalist dark admin theme for WordPress with frosted glass effects, built for fellow night owls. Fully integrated with OpenStation, with a tidier admin bar, a smoother Bricks editor and quieter block editor screens.
 * Version:           1.8.8.1
 * Author:            An Infinite Number of Monkeys
 * Author URI:        https://infinitemonkeys.ca
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Text Domain:       infinite-monkeys-dark-glass
 */

defined( 'ABSPATH' ) || exit;

// ── Plugin constants ────────────────────────────────────────────────────────
define( 'IMDG_VERSION',    '1.8.8.1' );
define( 'IMDG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'IMDG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ── Load modules ────────────────────────────────────────────────────────────
require_once IMDG_PLUGIN_DIR . 'includes/enqueue.php';
require_once IMDG_PLUGIN_DIR . 'includes/editor-styles.php';
require_once IMDG_PLUGIN_DIR . 'includes/codemirror.php';
require_once IMDG_PLUGIN_DIR . 'includes/admin-tweaks.php';
require_once IMDG_PLUGIN_DIR . 'includes/frontend-assets.php';
require_once IMDG_PLUGIN_DIR . 'includes/frontend-scripts.php';
require_once IMDG_PLUGIN_DIR . 'includes/bricks-compat.php';
require_once IMDG_PLUGIN_DIR . 'includes/bricks-element-manager.php';
require_once IMDG_PLUGIN_DIR . 'includes/frontend-plugin-filter.php';
require_once IMDG_PLUGIN_DIR . 'includes/editor-asset-trim.php';
require_once IMDG_PLUGIN_DIR . 'includes/profile-sections.php';
require_once IMDG_PLUGIN_DIR . 'includes/updater.php';
require_once IMDG_PLUGIN_DIR . 'includes/desktop-mode-plugins-editor-tab.php';
require_once IMDG_PLUGIN_DIR . 'includes/desktop-mode-os-settings-seed.php';
require_once IMDG_PLUGIN_DIR . 'includes/block-list-shortcut.php';
require_once IMDG_PLUGIN_DIR . 'includes/desktop-mode-accent-swatch.php';
require_once IMDG_PLUGIN_DIR . 'includes/cdn-purge.php';
require_once IMDG_PLUGIN_DIR . 'includes/bricks-builder-tools.php';
require_once IMDG_PLUGIN_DIR . 'includes/desktop-mode-dock-icons.php';
require_once IMDG_PLUGIN_DIR . 'includes/editor-theme-provider-color.php';
