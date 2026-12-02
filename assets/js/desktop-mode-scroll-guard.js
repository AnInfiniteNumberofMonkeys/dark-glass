/**
 * OpenStation scroll guard.
 *
 * OpenStation's structural containers (.os-shell, the desktop area that
 * hosts windows, and each .os-window) are overflow: hidden and must never
 * be scrolled. But overflow: hidden only blocks USER scrolling: code can
 * still move them, and Element.scrollIntoView() inside a same-origin
 * window iframe scrolls every scrollable ancestor up through the parent
 * document. When that happens the desktop area shifts and a maximized
 * window ends up under the admin bar with an empty strip at the bottom.
 *
 * This listens for scroll events in the capture phase (scroll does not
 * bubble) and snaps any guarded container straight back to 0. Menus,
 * the dock, panels and window content scroll normally: only hidden-
 * overflow elements that are, or directly host, OpenStation windows are
 * touched. Parent shell only; self-guards on body.os-active.
 */
(function () {
	'use strict';

	if (window.top !== window.self) {
		return;
	}

	function hidesOverflow(el) {
		var cs = window.getComputedStyle(el);
		return /hidden|clip/.test(cs.overflowY) || /hidden|clip/.test(cs.overflowX);
	}

	function isGuarded(el) {
		if (!(el instanceof Element) || !document.body || !document.body.classList.contains('os-active')) {
			return false;
		}
		if (el.classList.contains('os-shell') || el.classList.contains('os-window')) {
			return hidesOverflow(el);
		}
		if (!el.closest('.os-shell') || el.closest('.os-window')) {
			return false;
		}
		return !!el.querySelector('.os-window') && hidesOverflow(el);
	}

	function reset(el) {
		if (el.scrollTop !== 0) {
			el.scrollTop = 0;
		}
		if (el.scrollLeft !== 0) {
			el.scrollLeft = 0;
		}
	}

	document.addEventListener('scroll', function (event) {
		var el = event.target;
		if (el && el !== document && isGuarded(el)) {
			reset(el);
		}
	}, true);
})();
