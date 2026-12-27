=== Infinite Monkeys Dark Glass Admin Theme ===
Contributors: infinitemonkeys
Tags: admin theme, dark mode, wordpress admin, admin panel, backend theme, custom admin theme, dark theme, modern admin, white label, night mode
Requires at least: 5.9
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.8.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, minimalist dark admin theme for WordPress with frosted glass effects, built for fellow night owls. Fully integrated with OpenStation, with a tidier admin bar, a smoother Bricks editor and quieter block editor screens.

== Description ==

A clean, minimalist dark admin theme for WordPress with frosted glass effects and a modern look for fellow night owls. Fully integrated with OpenStation: it styles its windows, dock and settings, and lets you save your setup as the default for every site you manage. It also tidies the admin bar, polishes the Bricks and block editors, adds keyboard shortcuts for lists, simplifies the profile screen and works properly on mobile.
What started as a stylesheet has grown into a full admin toolkit: deep OpenStation integration, Bricks builder tools, editor shortcuts and a handful of performance tweaks, all with no settings page to manage.

**Design**

* Deep dark theme with purple/magenta accent colours
* Frosted glass effect on admin bar and sidebar submenus (using CSS backdrop-filter)
* Animated glowing page background via radial gradients
* Restyled sidebar, admin bar, content area, forms, buttons, tables, and notices
* Dark-themed TinyMCE (classic editor) and Gutenberg block editor canvas
* Dracula theme for the WordPress code/theme file editors (CodeMirror)
* Styles for popular 3rd-party plugins including ACF, WooCommerce, Bricks Builder, WPCodeBox, Rank Math, and more

**OpenStation integration**

Full support for OpenStation (formerly Desktop Mode, https://wordpress.org/plugins/desktop-mode/). All integration lives in this plugin; OpenStation's own files are never modified.

* Dark Glass styling for OpenStation windows, dock, panels and its custom elements (including inside their shadow DOM)
* Less visual clutter: minimize buttons, tab underlines, the notch, window tab plates and selected dock icons are hidden
* Click the empty desktop to open Overview
* Trimmed desktop right-click menu with a "Close all windows" item
* OS Settings "Save as Default" button, so your OpenStation setup carries across every site you manage
* The first accent swatch in OS Settings uses the Dark Glass accent colour
* Pages and Users windows open in the Details table view
* The Plugin File Editor is back, as a tab in the Plugins window
* "Edit with Bricks" leaves the desktop and opens the builder full-screen in the same browser tab
* Fixes for windows shifting under the admin bar, page title buttons and notices stacking, and window focus styling
* Mobile fixes for the dock, window sizing and the admin bar

**Bricks Builder tools**

* Quick Add Bar: a vertical bar of element icons (Section, Container, Block, Heading, Text, Link, Button, Code, Image, Icon, SVG). Click one to insert it, just like clicking its tile in the Elements panel.
* Variable Picker: right-click a text input in the Bricks panel to pick a variable for it. The picker detects the input type and shows the matching colours, typography, spacing, border radius or grid variables.
* Quick Access works with pinned style groups: clicking a Quick Access icon swaps the pinned group instead of switching to the Style tab, and an "All" icon pins every style group of the selected element.
* Fix for Advanced Themer's "Double-click to edit component", which made fields lose focus while typing.
* SVG stroke/fill controls get their !important option back, and media attachments no longer clutter the link picker.
* Bricks editor styling fixes for the media modal, rich text dropdowns and the controls panel.

The Quick Add Bar and Variable Picker are adapted from Bricks Boost by James Lively, with his permission. Both stand down automatically while Bricks Boost is active, so you never get two bars or two pickers.

**Editors**

* Keyboard shortcuts to turn a selection into a bullet list (Shift+Cmd/Ctrl+B) or numbered list (Shift+Cmd/Ctrl+1), in the block editor and in TinyMCE fields such as ACF rich text
* Unneeded third-party plugin assets are kept out of the block editor, so it loads faster
* Link search in the block editor only suggests useful post types

**Admin bar and profile**

* The WordPress logo in the admin bar is replaced with the site's own Site Icon
* Rocket.net "Purge Everything" works from the admin bar, including inside OpenStation, with a confirmation notice
* Personal Options, Username/Nickname and Website fields are hidden on the user profile screen

**Admin behaviour**

* Suppressed noise emails (new user, password change and auto-update notifications)
* Extended login sessions, with "Remember Me" checked by default
* Admin notices hidden for non-administrators
* Front-end admin bar hidden for non-administrators
* Only the image sizes a site actually uses are generated on upload

**Front-end performance**

* Unneeded stylesheets are removed, and non-critical ones move to the footer
* jQuery and its dependent scripts are deferred so they stop blocking the first render
* WPCodeBox stylesheets load ahead of Bricks stylesheets
* Plugins that only matter in the back office (OpenStation, Novamira, WP Umbrella and others) no longer load for logged-out visitors. Nothing is deactivated, and wp-admin is unaffected.

Each of these can be adjusted or turned off per site with filters (see FAQ).

**Styling Coverage:**

The plugin ships these main stylesheets:

1. **Core WordPress admin** — login page, admin bar, sidebar, content area, forms, buttons, tables, post editor, classic editor, block editor chrome, dashboard, plugins page, media library, and more.
2. **3rd-party plugins** — ACF, Advanced Themer, WS Form, Admin Columns Pro, WooCommerce, TablePress, WPGridBuilder, CheckoutWC, Perfmatters, Members, LearnDash, WPCodeBox, MainWP, Rank Math, WP Offload Media, MotionPage, Bricks Boost, and more.
3. **Bricks Builder editor** — loaded only inside the Bricks builder interface, along with the Quick Add Bar, Variable Picker and Quick Access styles.

**Note:** This plugin is opinionated — it is not a settings-based theme builder. It reflects the design preferences of An Infinite Number of Monkeys and is intended as a starting point for developers who want a polished dark admin out of the box and are comfortable customising the CSS files directly. Design inspired by the Fleekdash plugin.

== Installation ==

1. Upload the `infinite-monkeys-dark-glass` folder to `/wp-content/plugins/`, or install via the WordPress Plugins screen.
2. Activate the plugin via the **Plugins** screen.
3. No configuration is required. The theme activates immediately.

== Frequently Asked Questions ==

= Does this work with my page builder? =

The plugin includes styles and tools for the Bricks Builder editor. Elementor, Divi, and other builders are not currently included, however you can still benefit from the styling of the admin area.

= Do I still need Bricks Boost? =

Not for the Quick Add Bar or Variable Picker, which are now built in. If Bricks Boost is still active, Dark Glass leaves those two features to it.

= Do I need OpenStation? =

No. Dark Glass works on its own. The OpenStation features only take effect when OpenStation is active.

= Will this change my front end? =

The admin theme itself does not: all admin styles are scoped to WordPress admin pages or the Bricks Builder editor. The plugin does make some front-end performance changes (stylesheet cleanup, deferred scripts) and hides the admin bar for non-administrators. You can turn these off with filters:

* `imdg_optimize_frontend_styles` — return false to leave front-end stylesheets alone (fine-tune with `imdg_dequeue_styles` and `imdg_footer_styles`)
* `imdg_defer_scripts_enabled` — return false to stop deferring scripts (fine-tune with `imdg_defer_scripts`, `imdg_defer_scripts_exclude` and `imdg_keep_jquery_blocking_on_products`)
* `imdg_frontend_plugin_filter` — return false to load every plugin for visitors again (this also removes the must-use file)
* `imdg_cdn_purge_enabled` — return false to restore the default Rocket.net purge link

= Which plugins are skipped for visitors, and can I change that? =

OpenStation, Novamira, Novamira Pro, WP Umbrella, Admin Columns Pro, Bricks Navigator and TinyPNG. WP Umbrella keeps loading if its hardening options are on, and TinyPNG keeps loading if WebP/AVIF conversion is set up. Dark Glass does this with a small file it installs in `wp-content/mu-plugins/`, and removes when you deactivate Dark Glass.

Change the list per site in wp-config.php, using plugin folder names:

* `define( 'IMFPF_EXTRA', array( 'happyfiles-pro' ) );` skips more plugins
* `define( 'IMFPF_KEEP', array( 'wp-health' ) );` keeps a plugin loading
* `define( 'IMFPF_DISABLE', true );` turns the filter off

Only add plugins that do nothing for visitors. HappyFiles provides galleries and AltText.ai fills in missing alt text, so check those first.

= Can I customise the colours? =

Yes. All colours are defined as CSS custom properties in `assets/css/admin.css` under the `:root` block (Section 1). Change the values there and they will cascade through the rest of the stylesheet.

= The frosted glass effect isn't showing. =

`backdrop-filter` requires the elements behind the overlay to be visible (not fully opaque). If you have a solid background this effect may not be apparent. It also requires a modern browser — Firefox requires the `layout.css.backdrop-filter.enabled` flag on older versions.

= Is this compatible with the WordPress Customizer? =

The Customizer has partial coverage. Most core controls are styled; edge cases may need additional overrides.

== Screenshots ==

1. WordPress admin dashboard with the Dark Glass theme applied.
2. Admin sidebar and submenu with frosted glass overlay effect.
3. Post editor with dark Gutenberg block editor canvas.
4. Plugins page styled with status indicators.

== Changelog ==

= 1.8.7 =
* New: the CSS variable buttons inside Bricks builder inputs are hidden. The Variable Manager stays on, and right-clicking an input still opens the Variable Picker.

= 1.8.6 =
* New: back-office-only plugins no longer load for logged-out visitors. This replaces the standalone Front-end Plugin Filter must-use plugin, which is upgraded in place.
* New since 1.0.0 of the filter: all plugins load whenever WordPress has to rebuild its permalink rules, so no plugin's URLs can go missing.
* Fixed: a blank line at the start of one file was sent ahead of every page, which makes RSS feeds and other XML invalid.

= 1.7.9.2 =
* New: Quick Add Bar for the Bricks builder, adapted from Bricks Boost with permission.
* New: Variable Picker for the Bricks builder (right-click a panel input), adapted from Bricks Boost with permission.
* Both stand down while Bricks Boost is active, so Bricks Boost can now be removed from sites running Dark Glass.
* Updated plugin description.

= 1.4.1 =
Compatibility with OpenStation (formerly Desktop Mode)

= 1.2.5 =
Switched the update mechanism from a self-hosted JSON manifest
(infinitemonkeys.ca/wp-content/uploads/dark-glass/infinite-monkeys-dark-glass.json)
to GitHub releases via Plugin Update Checker, pointed at the public
https://github.com/AnInfiniteNumberofMonkeys/dark-glass repo. No
per-site configuration needed - the repo is public, so no
authentication token is required anywhere.

Migration note: sites running a version older than 1.2.5 are still on
the old JSON-manifest checker and have no way to discover this change
on their own - they need one final update distributed the old way
(uploading this version's zip and pointing the JSON manifest's version
and download_url at it) to get onto a version that contains the new
GitHub-based checker. Every update after that flows through GitHub
automatically: bump the version in the main plugin file, push to
GitHub, and publish a release tagged to match.
