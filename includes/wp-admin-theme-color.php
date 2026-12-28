<?php
/**
 * IMDG - Map WordPress core admin theme colour variables to Dark Glass --color-primary.
 *
 * Overrides the --wp-admin-theme-color* set that admin-schemes.min.css defines per
 * colour scheme (body.admin-color-modern, -fresh, -light, etc.), so every core
 * component (buttons, focus rings, toggles, notices, block editor UI) uses the
 * Dark Glass primary instead of the scheme's blue.
 *
 * - Solid colours are done in CSS (no flash on load).
 * - The --rgb triplet variants can't be derived in pure CSS, so a small script
 *   resolves them from the computed colours and writes them onto <body>.
 *   It re-runs if the accent changes (OS Settings swatch override).
 *
 * Require from the main plugin file:
 *   require_once __DIR__ . '/includes/wp-admin-theme-color.php';
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_head', 'imdg_wp_admin_theme_color_override', 99 );

function imdg_wp_admin_theme_color_override() {
	?>
<style id="imdg-wp-admin-theme-color">
/* Specificity 0,2,2 beats admin-schemes' body.admin-color-* (0,1,1). */
html body.wp-admin,
html body.wp-admin[class*="admin-color-"] {
	--wp-admin-theme-color: var(--color-primary, #3858e9);
	/* Same maths as core's Sass darken(5%) / darken(10%). */
	--wp-admin-theme-color-darker-10: hsl(from var(--color-primary, #3858e9) h s calc(l - 5));
	--wp-admin-theme-color-darker-20: hsl(from var(--color-primary, #3858e9) h s calc(l - 10));
}

/* Fallback for browsers without relative colour syntax. */
@supports not (color: hsl(from red h s l)) {
	html body.wp-admin,
	html body.wp-admin[class*="admin-color-"] {
		--wp-admin-theme-color-darker-10: color-mix(in srgb, var(--color-primary, #3858e9) 90%, black);
		--wp-admin-theme-color-darker-20: color-mix(in srgb, var(--color-primary, #3858e9) 80%, black);
	}
}
</style>
<script id="imdg-wp-admin-theme-color-rgb">
(function () {
	var pairs = [
		['--wp-admin-theme-color', '--wp-admin-theme-color--rgb'],
		['--wp-admin-theme-color-darker-10', '--wp-admin-theme-color-darker-10--rgb'],
		['--wp-admin-theme-color-darker-20', '--wp-admin-theme-color-darker-20--rgb']
	];
	var canvas, ctx, last = '';

	// Turn any CSS colour (hex, hsl, oklch, color(srgb ...)) into "r,g,b".
	function toTriplet(colour) {
		if (!ctx) {
			canvas = document.createElement('canvas');
			canvas.width = canvas.height = 1;
			ctx = canvas.getContext('2d', { willReadFrequently: true });
		}
		ctx.clearRect(0, 0, 1, 1);
		ctx.fillStyle = '#000';
		ctx.fillStyle = colour;
		ctx.fillRect(0, 0, 1, 1);
		var d = ctx.getImageData(0, 0, 1, 1).data;
		return d[0] + ',' + d[1] + ',' + d[2];
	}

	function apply() {
		var body = document.body;
		if (!body) return;
		var probe = document.createElement('span');
		probe.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;pointer-events:none;';
		body.appendChild(probe);
		var out = [];
		pairs.forEach(function (p) {
			probe.style.color = 'var(' + p[0] + ')';
			out.push(toTriplet(getComputedStyle(probe).color));
		});
		body.removeChild(probe);

		var key = out.join('|');
		if (key === last) return;
		last = key;
		pairs.forEach(function (p, i) {
			body.style.setProperty(p[1], out[i]);
		});
	}

	function init() {
		apply();
		// Re-resolve when the accent changes (style/class swaps on html or body).
		var mo = new MutationObserver(function () {
			window.requestAnimationFrame(apply);
		});
		var opts = { attributes: true, attributeFilter: ['style', 'class', 'data-theme'] };
		mo.observe(document.documentElement, opts);
		mo.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-theme'] });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
</script>
	<?php
}
