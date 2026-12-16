/**
 * Admin UI v2: opening hours preview (views/settings/_week_preview.php).
 * The server works the week out from the rules in the form, unsaved changes
 * included (SLN_Admin_WeekPreview); this file sends the form, swaps the week
 * in place and keeps the open day and the focus.
 */
(function () {
	"use strict";

	function init(root) {
		var form = root.closest("form");
		var req;
		try {
			req = JSON.parse(root.getAttribute("data-week-preview"));
		} catch (e) {
			return;
		}
		if (!form) {
			return;
		}
		var box = root.closest(".sln-box--haspanel, .sbs-part");
		var body = root.querySelector(".sbs-week__body");
		var summary = root.querySelector(".sbs-week__summary");
		var error = root.querySelector(".sbs-week__error");
		var date = "";
		var openDay = "";
		var sent = null;
		var seq = 0;
		var timer = null;

		// Only what the preview needs, under the same names on every screen.
		// A list without fields means "none": leaving it out would make the
		// server use the saved rules.
		function payload() {
			var params = new URLSearchParams();
			var entries = [];
			new FormData(form).forEach(function (value, name) {
				if (typeof value === "string" && name.indexOf("[__new__]") < 0) {
					entries.push([name, value]);
				}
			});
			Object.keys(req.fields).forEach(function (key) {
				var base = req.fields[key];
				var found = false;
				entries.forEach(function (e) {
					if (e[0] === base || e[0].indexOf(base + "[") === 0) {
						found = true;
						params.append("rules[" + key + "]" + e[0].slice(base.length), e[1]);
					}
				});
				if (!found) {
					params.append("rules[" + key + "]", "");
				}
			});
			params.append("action", req.action);
			params.append("nonce", req.nonce);
			params.append("type", req.type);
			params.append("id", req.id);
			params.append("shop_id", req.shop);
			params.append("date", date);
			return params.toString();
		}

		function showDay(day) {
			openDay = day;
			body.querySelectorAll(".sbs-week__row").forEach(function (row) {
				var on = row.getAttribute("data-day") === day;
				row.setAttribute("aria-expanded", on);
				document.getElementById(row.getAttribute("aria-controls")).hidden = !on;
			});
		}

		function fail() {
			error.textContent = req.error;
			error.hidden = false;
			sent = null;
		}

		function swap(data) {
			var active = body.contains(document.activeElement) ? document.activeElement : null;
			var day = active && active.getAttribute("data-day");
			var nav = active && active.getAttribute("data-nav");
			error.hidden = true;
			body.innerHTML = data.html;
			body.classList.remove("is-empty");
			showDay(openDay);
			if (summary.textContent !== data.summary) {
				summary.textContent = data.summary;
			}
			if (active) {
				var to = (day && body.querySelector('[data-day="' + day + '"]'))
					|| (nav && body.querySelector('[data-nav="' + nav + '"]'))
					|| body.querySelector('[data-nav="next"]');
				to.focus({ preventScroll: true });
			}
		}

		function load() {
			if (box && !box.classList.contains("sln-box--haspanel--open")) {
				return;
			}
			var data = payload();
			if (data === sent) {
				return;
			}
			sent = data;
			var mine = ++seq;
			fetch(req.url, {
				method: "POST",
				credentials: "same-origin",
				headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
				body: data,
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (mine === seq) {
						(res && res.success ? swap : fail)(res.data);
					}
				})
				.catch(function () {
					if (mine === seq) {
						fail();
					}
				});
		}

		function schedule() {
			window.clearTimeout(timer);
			timer = window.setTimeout(load, 300);
		}

		body.addEventListener("click", function (e) {
			var b = e.target.closest("button");
			if (!b) {
				return;
			}
			if (b.hasAttribute("data-day")) {
				showDay(openDay === b.getAttribute("data-day") ? "" : b.getAttribute("data-day"));
			} else if (b.hasAttribute("data-week")) {
				date = b.getAttribute("data-week");
				openDay = "";
				load();
			}
		});

		// Clicks too: opening this section, and the holiday rules' own
		// buttons, announce nothing else. Equal requests are skipped.
		["change", "input", "click"].forEach(function (type) {
			form.addEventListener(type, schedule, true);
		});
		if (window.jQuery) {
			window.jQuery(form).on("change changeDate", schedule);
		}

		var slots = document.querySelector(".sbs-preview__toggle");
		var link = root.querySelector("[data-open-slots]");
		if (slots && link) {
			link.hidden = false;
			link.addEventListener("click", function () {
				if (slots.getAttribute("aria-expanded") !== "true") {
					slots.click();
				}
				slots.focus();
			});
		}

		// The section may be open already, as it was before a save.
		schedule();
	}

	function start() {
		document.querySelectorAll("[data-week-preview]").forEach(init);
	}
	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", start);
	} else {
		start();
	}
})();
