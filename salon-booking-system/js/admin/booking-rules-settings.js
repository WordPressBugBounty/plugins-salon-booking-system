/**
 * Booking rules in admin UI v2. Markup: views/settings/_tab_booking_*.php.
 */
(function () {
	"use strict";

	function all(selector) {
		return Array.prototype.slice.call(document.querySelectorAll(selector));
	}
	function field(key) {
		return document.getElementById("salon_settings_" + key);
	}

	// A switch that says the opposite of the saved field.
	all(".sbs-rules-set [data-reverse]").forEach(function (box) {
		box.addEventListener("change", function () {
			document.getElementById(box.getAttribute("data-reverse")).value = box.checked ? "0" : "1";
		});
	});

	// Fields that matter only while a switch is on. They are saved either way.
	all(".sbs-rules-set [data-when]").forEach(function (more) {
		var box = field(more.getAttribute("data-when"));
		function show() {
			more.hidden = !box.checked;
		}
		box.addEventListener("change", show);
		show();
	});

	var mode = document.querySelector("[data-mode]");
	if (mode) {
		var saved = mode.getAttribute("data-mode");
		var showMode = function () {
			var chosen = mode.querySelector("input:checked");
			chosen = chosen ? chosen.value : saved;
			all("[data-mode-note]").forEach(function (note) {
				note.hidden = chosen === saved || (note.getAttribute("data-mode-note") === "highend") !== (chosen === "highend");
			});
		};
		mode.addEventListener("change", showMode);
		showMode();
	}

	var range = document.querySelector("[data-range]");
	if (range) {
		// Both menus have the same options, from the shortest to the longest.
		var showRange = function () {
			range.querySelector("[data-range-note]").hidden = field("hours_before_to").selectedIndex > field("hours_before_from").selectedIndex;
		};
		// The menus are select2: their changes only reach jQuery listeners.
		window.jQuery(range).on("change", showRange);
		showRange();
	}
})();
