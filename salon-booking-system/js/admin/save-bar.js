/**
 * Admin UI v2 save bar: counts unsaved changes, saves with the page's own
 * button and warns before leaving. Markup: views/admin/settings/_save_bar.php.
 *
 * slnSaveBar({ form, bar, submit: selector of the save button,
 *              unsaved: true when the page opens with changes not saved yet
 *                       (the last save was refused),
 *              ignore: RegExp of field names to skip,
 *              group: function (name) => what counts as one change, i18n })
 */
(function () {
	"use strict";

	window.slnSaveBar = function (options) {
		var form = options.form;
		var bar = options.bar;
		var i18n = options.i18n || {};
		if (!form || !bar || typeof FormData === "undefined") {
			return;
		}
		var text = bar.querySelector(".sbs-save-bar__text");
		var leaving = false;
		var dirty = 0;
		var snapshot = null;

		function read() {
			var map = {};
			new FormData(form).forEach(function (value, key) {
				if (key === "_wpnonce" || key === "_wp_http_referer" || (options.ignore && options.ignore.test(key))) {
					return;
				}
				var v = typeof value === "string" ? value : value && value.name ? value.name : "";
				map[key] = key in map ? map[key] + "\u0000" + v : v;
			});
			return map;
		}

		function count() {
			if (!snapshot) {
				return 0;
			}
			var now = read();
			var changed = {};
			var key;
			for (key in now) {
				if (now[key] !== snapshot[key]) {
					changed[options.group ? options.group(key) : key] = 1;
				}
			}
			for (key in snapshot) {
				if (!(key in now)) {
					changed[options.group ? options.group(key) : key] = 1;
				}
			}
			return Object.keys(changed).length;
		}

		function update() {
			dirty = count();
			bar.hidden = dirty === 0;
			document.body.classList.toggle("sbs-has-changes", dirty > 0);
			if (dirty) {
				text.textContent = (dirty === 1 ? i18n.changesOne : i18n.changesMany).replace("%d", dirty);
			}
		}

		var pending = null;
		function schedule() {
			if (pending) {
				return;
			}
			pending = window.setTimeout(function () {
				pending = null;
				update();
			}, 60);
		}

		function save() {
			var submit = form.querySelector(options.submit);
			// A section can stop the save to show what is missing.
			if (!form.dispatchEvent(new CustomEvent("sbs:before-save", { cancelable: true }))) {
				return;
			}
			leaving = true;
			bar.classList.add("is-saving");
			if (submit) {
				submit.click();
			} else {
				form.submit();
			}
		}

		// Plugins set values with JS on load (select2, colour pickers):
		// take the reference copy once they have run.
		window.setTimeout(function () {
			snapshot = read();
			if (options.unsaved) {
				snapshot["\u0000unsaved"] = "1";
				update();
			}
			form.addEventListener("input", schedule);
			form.addEventListener("change", schedule);
			form.addEventListener("click", schedule, true);
			if (window.jQuery) {
				// select2 and other widgets fire jQuery-only change events.
				window.jQuery(form).on("change", schedule);
			}
		}, 300);

		form.addEventListener("submit", function () {
			leaving = true;
		});

		bar.querySelector(".sbs-save-bar__save").addEventListener("click", save);
		bar.querySelector(".sbs-save-bar__discard").addEventListener("click", function () {
			leaving = true;
			// Navigate rather than reload so a page reached by POST is not posted again.
			window.location.href = window.location.href.split("#")[0];
		});

		document.addEventListener("keydown", function (e) {
			if ((e.metaKey || e.ctrlKey) && !e.altKey && (e.key === "s" || e.key === "S")) {
				e.preventDefault();
				if (dirty) {
					save();
				}
			}
		});

		window.addEventListener("beforeunload", function (e) {
			if (leaving || !dirty) {
				return undefined;
			}
			e.preventDefault();
			e.returnValue = i18n.leave || "";
			return e.returnValue;
		});
	};
})();
