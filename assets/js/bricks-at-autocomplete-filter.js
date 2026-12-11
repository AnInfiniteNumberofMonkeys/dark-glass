/**
 * Advanced Themer: CSS variable suggestions only for non-numeric input.
 *
 * AT's "Suggestions Dropdown for CSS Variables" (ADMINBRXC.autocomplete with
 * type "style") opens on every keyup that has a value. Typing a plain value
 * like 0, 10px or 1.5rem still matches variables such as --accent-d-10.
 *
 * This wraps ADMINBRXC.autocomplete and adds a second keyup listener after
 * AT's own. If the input value contains any digit, the list AT just built is
 * removed before the browser paints, so it never shows. AT's own files are
 * not touched.
 */
(function () {
	'use strict';

	var HAS_DIGIT = /\d/;

	function suppress(e) {
		var inp = e.currentTarget;
		if (!inp || !HAS_DIGIT.test(inp.value || '')) {
			return;
		}
		var parent = inp.parentNode;
		if (!parent) {
			return;
		}
		var lists = parent.querySelectorAll(':scope > .autocomplete-items');
		for (var i = 0; i < lists.length; i++) {
			lists[i].parentNode.removeChild(lists[i]);
		}
	}

	function patch(at) {
		if (at.__imdgAutocompleteFilter) {
			return;
		}
		var original = at.autocomplete;

		at.autocomplete = function (inp, arr, type) {
			var result = original.apply(this, arguments);
			if (type === 'style' && inp && inp.addEventListener) {
				// Remove then re-add so this listener always runs after AT's
				// keyup handler, even when AT re-binds after a selection.
				inp.removeEventListener('keyup', suppress);
				inp.addEventListener('keyup', suppress);
			}
			return result;
		};

		at.__imdgAutocompleteFilter = true;
	}

	var tries = 0;
	(function wait() {
		var at = window.ADMINBRXC;
		if (at && typeof at.autocomplete === 'function') {
			patch(at);
			return;
		}
		if (++tries < 100) {
			setTimeout(wait, 200);
		}
	})();
})();
