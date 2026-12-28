<?php
/**
 * IMDG - Make WordPress 7.2's editor ThemeProvider use the Dark Glass primary.
 *
 * WP 7.2 wraps the post, site and widgets editors in @wordpress/theme's
 * ThemeProvider. Its seed colour comes from a hard-coded map of core scheme
 * names keyed by the body's admin-color-* class. "default" is not in that
 * map, so it falls back to Modern blue (#3858e9). The provider then writes
 * --wp-admin-theme-color* AND the --wpds-color-* design tokens derived from
 * that seed as inline styles: on <html>, and on a display:contents wrapper
 * div (marked data-wpds-corner-radius) around every provider in the tree.
 * Inline styles beat the admin.css override, which is why parts of the
 * editor stay blue.
 *
 * Fix: render one hidden ThemeProvider seeded with --color-primary, copy the
 * custom properties it generates (so every derived token is exact, not
 * hand-computed), and re-apply them with !important to <html> and every
 * provider wrapper. !important stylesheet rules beat non-important inline
 * styles. Scoped to body.wp-admin, so the editor canvas iframe (where synced
 * patterns deliberately recolour the theme colour) is left alone.
 *
 * Load from the main plugin file:
 *   require_once IMDG_PLUGIN_DIR . 'includes/editor-theme-provider-color.php';
 */

defined( 'ABSPATH' ) || exit;

add_action( 'enqueue_block_editor_assets', 'imdg_editor_theme_provider_color' );

function imdg_editor_theme_provider_color() {
	if ( ! is_admin() || ! wp_script_is( 'wp-theme', 'registered' ) ) {
		return;
	}

	wp_enqueue_script( 'wp-theme' );

	$js = <<<'JS'
(function () {
	var wpg = window.wp || {};
	if (!wpg.theme || !wpg.theme.ThemeProvider || !wpg.element || !wpg.element.createRoot) {
		return;
	}

	function primary() {
		var v = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();
		return v || '#8c00ff';
	}

	function build() {
		var el = wpg.element;
		var host = document.createElement('div');
		host.setAttribute('aria-hidden', 'true');
		host.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;pointer-events:none;';
		document.body.appendChild(host);

		var root = el.createRoot(host);
		// Primary only, the same way edit-post seeds its root provider, so
		// background-derived tokens match what the editor already uses.
		root.render(el.createElement(wpg.theme.ThemeProvider, { color: { primary: primary() } }, el.createElement('span')));

		var tries = 0;
		(function poll() {
			var w = host.querySelector('[data-wpds-corner-radius]');
			if (!w || !w.style.length) {
				if (++tries < 120) {
					window.requestAnimationFrame(poll);
				} else {
					root.unmount();
					host.remove();
				}
				return;
			}

			// Dark Glass overrides applied on top of the generated tokens.
			// --wpds-color-foreground-content-neutral is a near-black text
			// colour, invisible on the dark admin background.
			var overrides = {
				'--wpds-color-foreground-content-neutral': 'var(--color-foreground)'
			};

			var decl = [];
			for (var i = 0; i < w.style.length; i++) {
				var p = w.style[i];
				if (p.indexOf('--') === 0 && !overrides.hasOwnProperty(p)) {
					decl.push(p + ':' + w.style.getPropertyValue(p).trim() + ' !important');
				}
			}
			root.unmount();
			host.remove();
			for (var k in overrides) {
				if (overrides.hasOwnProperty(k)) {
					decl.push(k + ':' + overrides[k] + ' !important');
				}
			}

			var s = document.getElementById('imdg-editor-theme-provider-color');
			if (!s) {
				s = document.createElement('style');
				s.id = 'imdg-editor-theme-provider-color';
				document.head.appendChild(s);
			}
			s.textContent =
				'html[data-wpds-root-provider],' +
				'body.wp-admin [data-wpds-corner-radius]{' + decl.join(';') + '}';
		})();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', build);
	} else {
		build();
	}
})();
JS;

	wp_add_inline_script( 'wp-theme', $js, 'after' );
}
