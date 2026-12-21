/**
 * Admin UI v2 settings shell: save bar and settings search.
 * Data comes from wp_localize_script as window.slnSettingsShell.
 */
(function () {
	"use strict";

	var data = window.slnSettingsShell;
	if (!data) {
		return;
	}
	var i18n = data.i18n || {};
	var FIELD_KEY = "sbsSettingsField";

	function ready(fn) {
		if (document.readyState === "complete") {
			fn();
		} else {
			window.addEventListener("load", fn);
		}
	}

	/* ---------------------------------------------------------------- */
	/* Save bar                                                          */
	/* ---------------------------------------------------------------- */

	function initSaveBar() {
		// js/admin/save-bar.js, shared with the service and assistant pages.
		if (window.slnSaveBar) {
			window.slnSaveBar({
				form: document.querySelector(".sbs-settings__form"),
				bar: document.querySelector(".sbs-save-bar"),
				submit: "#submit, [type=submit]",
				// A checkout field has a dozen inputs: count it once. The same
				// goes for the booking form colors.
				group: function (name) {
					if (name.indexOf("salon_settings[style_colors][") === 0) {
						return "style_colors";
					}
					var field = /^salon_settings\[checkout_fields\]\[([^\]]+)\]/.exec(name);
					return field ? "checkout_fields:" + field[1] : name;
				},
				i18n: i18n,
			});
		}
	}

	/* ---------------------------------------------------------------- */
	/* Jump to a setting                                                 */
	/* ---------------------------------------------------------------- */

	function fieldTarget(id) {
		var el = id ? document.getElementById(id) : null;
		if (!el) {
			return null;
		}
		return (
			el.closest(".form-group, .sln-checkbox, .sln-switch, .sln-input, .sln-select, .sln-radiobox") ||
			el.parentElement
		);
	}

	function visible(node) {
		return !!(node && node.getClientRects().length);
	}

	// A section can be hidden until a switch in an earlier section turns it
	// on (deposit advanced rules, tax rules): show that section instead.
	function visibleBefore(box) {
		var node = box;
		while (node && !visible(node)) {
			node = node.previousElementSibling || node.parentElement;
		}
		return node && node !== document.body ? node : null;
	}

	function flash(node) {
		node.classList.remove("sbs-flash");
		// Restart the animation when the same field is picked twice.
		void node.offsetWidth;
		node.classList.add("sbs-flash");
		window.setTimeout(function () {
			node.classList.remove("sbs-flash");
		}, 2600);
	}

	function reveal(anchor, field) {
		var box = anchor ? document.getElementById(anchor) : null;
		if (box && box.classList.contains("sln-box--haspanel") && !box.classList.contains("sln-box--haspanel--open")) {
			var title = box.querySelector(".sln-box__paneltitle");
			if (title) {
				title.click();
			}
		}
		// Wait for the panel's collapse animation, then stop the legacy
		// hash scroll so it does not fight ours.
		window.setTimeout(function () {
			if (window.jQuery) {
				window.jQuery("html, body").stop(true);
			}
			if (box && field) {
				// Lets a section open the part that holds the field.
				box.dispatchEvent(new CustomEvent("sbs:reveal", { detail: field }));
			}
			var target = fieldTarget(field) || box;
			if (target && !visible(target)) {
				target = visibleBefore(box || target);
			}
			if (!target) {
				return;
			}
			target.scrollIntoView({ behavior: "smooth", block: "center" });
			flash(target);
		}, 400);
	}

	function revealStored() {
		var field = null;
		try {
			field = window.sessionStorage.getItem(FIELD_KEY);
			window.sessionStorage.removeItem(FIELD_KEY);
		} catch (e) {
			return;
		}
		if (field === null) {
			settleHash();
			return;
		}
		reveal(window.location.hash.replace("#", ""), field);
	}

	// A direct link: admin.js opens the section and scrolls to it, but the section
	// that was open above closes meanwhile and the page ends up too far down.
	function settleHash() {
		var box = document.getElementById(window.location.hash.replace("#", ""));
		if (!box || !box.classList.contains("sln-box--haspanel")) {
			return;
		}
		var moved = false;
		function stop() {
			moved = true;
		}
		["wheel", "touchstart", "keydown", "mousedown"].forEach(function (type) {
			window.addEventListener(type, stop, { once: true, passive: true });
		});
		window.setTimeout(function () {
			if (moved) {
				return;
			}
			if (window.jQuery) {
				window.jQuery("html, body").stop(true);
			}
			// Room for the admin bar and the page menu, which stay on top.
			window.scrollTo({ top: Math.max(0, box.getBoundingClientRect().top + window.pageYOffset - 110), behavior: "smooth" });
		}, 1200);
	}

	// General is split into parts (?part=messages, …) that each show some
	// of its sections; send search hits to the part holding the section.
	function partOf(entry) {
		var map = (data.parts || {})[entry.tab];
		return (map && entry.anchor && map.sections[entry.anchor]) || "";
	}

	function whereLabel(entry) {
		var map = (data.parts || {})[entry.tab];
		var part = partOf(entry);
		return part && map.labels[part] ? map.labels[part] : entry.tabLabel;
	}

	function go(entry) {
		var part = partOf(entry);
		if (entry.tab === data.currentTab && part === (data.currentPart || "")) {
			if (entry.anchor) {
				window.history.replaceState(null, "", "#" + entry.anchor);
			}
			reveal(entry.anchor, entry.field);
			return;
		}
		try {
			window.sessionStorage.setItem(FIELD_KEY, entry.field || "");
		} catch (e) {
			// Private mode: the page still opens at the right section.
		}
		window.location.href =
			data.baseUrl +
			"&tab=" +
			encodeURIComponent(entry.tab) +
			(part ? "&part=" + encodeURIComponent(part) : "") +
			(entry.anchor ? "#" + entry.anchor : "");
	}

	/* ---------------------------------------------------------------- */
	/* Search                                                            */
	/* ---------------------------------------------------------------- */

	function initSearch() {
		var input = document.getElementById("sbs-settings-search-input");
		var list = document.getElementById("sbs-settings-search-results");
		if (!input || !list) {
			return;
		}
		var index = null;
		var request = null;
		var results = [];
		var active = -1;

		function load() {
			if (index || request) {
				return request;
			}
			var url =
				data.ajaxUrl +
				"?action=" + encodeURIComponent(data.action) +
				"&nonce=" + encodeURIComponent(data.nonce);
			request = window
				.fetch(url, { credentials: "same-origin" })
				.then(function (r) {
					return r.json();
				})
				.then(function (json) {
					index = json && json.success && Array.isArray(json.data) ? json.data : [];
					request = null;
					return index;
				})
				.catch(function () {
					index = [];
					request = null;
					return index;
				});
			return request;
		}

		function norm(s) {
			return String(s || "")
				.toLowerCase()
				.normalize("NFD")
				.replace(/[̀-ͯ]/g, "");
		}

		function score(entry, words) {
			var label = norm(entry.label);
			var hay = label + " " + norm(entry.section) + " " + norm(entry.tabLabel) + " " + norm(whereLabel(entry));
			for (var i = 0; i < words.length; i++) {
				if (hay.indexOf(words[i]) === -1) {
					return 0;
				}
			}
			var first = words[0];
			if (label.indexOf(first) === 0) {
				return 4;
			}
			if (label.indexOf(" " + first) !== -1) {
				return 3;
			}
			if (label.indexOf(first) !== -1) {
				return 2;
			}
			return 1;
		}

		function search(q) {
			var words = norm(q).split(/\s+/).filter(Boolean);
			if (!words.length || !index) {
				return [];
			}
			return index
				.map(function (entry, i) {
					return { entry: entry, s: score(entry, words), i: i };
				})
				.filter(function (r) {
					return r.s > 0;
				})
				.sort(function (a, b) {
					return b.s - a.s || a.i - b.i;
				})
				.slice(0, 8)
				.map(function (r) {
					return r.entry;
				});
		}

		function setOpen(open) {
			list.hidden = !open;
			input.setAttribute("aria-expanded", open ? "true" : "false");
			if (!open) {
				active = -1;
				input.removeAttribute("aria-activedescendant");
			}
		}

		function item(cls, textContent) {
			var span = document.createElement("span");
			span.className = cls;
			span.textContent = textContent;
			return span;
		}

		function render(message) {
			list.textContent = "";
			if (message) {
				var li = document.createElement("li");
				li.className = "sbs-settings-search__empty";
				li.textContent = message;
				list.appendChild(li);
				setOpen(true);
				return;
			}
			results.forEach(function (entry, i) {
				var li = document.createElement("li");
				li.id = "sbs-settings-search-option-" + i;
				li.className = "sbs-settings-search__option";
				li.setAttribute("role", "option");
				li.setAttribute("aria-selected", "false");
				li.appendChild(item("sbs-settings-search__label", entry.label));
				var where = whereLabel(entry) + (entry.section && entry.section !== entry.label ? " › " + entry.section : "");
				li.appendChild(item("sbs-settings-search__where", where));
				li.addEventListener("mousedown", function (e) {
					// mousedown keeps focus in the input until we navigate.
					e.preventDefault();
					pick(i);
				});
				list.appendChild(li);
			});
			setOpen(results.length > 0);
		}

		function highlight(i) {
			var options = list.querySelectorAll(".sbs-settings-search__option");
			if (!options.length) {
				return;
			}
			active = (i + options.length) % options.length;
			options.forEach(function (o, n) {
				o.setAttribute("aria-selected", n === active ? "true" : "false");
				o.classList.toggle("is-active", n === active);
			});
			input.setAttribute("aria-activedescendant", options[active].id);
			options[active].scrollIntoView({ block: "nearest" });
		}

		function pick(i) {
			var entry = results[i];
			if (!entry) {
				return;
			}
			setOpen(false);
			input.blur();
			go(entry);
		}

		function refresh() {
			var q = input.value.trim();
			if (!q) {
				results = [];
				setOpen(false);
				return;
			}
			if (!index) {
				render(i18n.loading);
				load().then(refresh);
				return;
			}
			results = search(q);
			if (results.length) {
				render();
				highlight(0);
			} else {
				render(i18n.noResults);
			}
		}

		input.addEventListener("focus", load);
		input.addEventListener("input", refresh);
		input.addEventListener("blur", function () {
			window.setTimeout(function () {
				setOpen(false);
			}, 120);
		});
		input.addEventListener("keydown", function (e) {
			if (e.key === "ArrowDown" || e.key === "ArrowUp") {
				e.preventDefault();
				if (list.hidden) {
					refresh();
				} else {
					highlight(active + (e.key === "ArrowDown" ? 1 : -1));
				}
			} else if (e.key === "Enter") {
				// Never submit the settings form from the search box.
				e.preventDefault();
				if (active >= 0) {
					pick(active);
				}
			} else if (e.key === "Escape") {
				if (!list.hidden) {
					e.preventDefault();
					setOpen(false);
				} else {
					input.value = "";
					input.blur();
				}
			}
		});

		document.addEventListener("keydown", function (e) {
			if (e.key !== "/" || e.metaKey || e.ctrlKey || e.altKey) {
				return;
			}
			var t = e.target;
			var tag = t && t.tagName;
			if (tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || (t && t.isContentEditable)) {
				return;
			}
			e.preventDefault();
			input.focus();
			input.select();
		});
	}

	/* ---------------------------------------------------------------- */
	/* Controls: segmented, stepper, chips                               */
	/* The original field stays in the form and keeps the value; these   */
	/* only draw a nicer control over it.                                */
	/* ---------------------------------------------------------------- */

	function changed(field) {
		field.dispatchEvent(new Event("input", { bubbles: true }));
		field.dispatchEvent(new Event("change", { bubbles: true }));
		if (window.jQuery) {
			// The native event reaches jQuery handlers; this only refreshes select2's own display.
			window.jQuery(field).trigger("change.select2");
		}
	}

	function el(tag, cls, text) {
		var node = document.createElement(tag);
		if (cls) {
			node.className = cls;
		}
		if (text !== undefined) {
			node.textContent = text;
		}
		return node;
	}

	function labelFor(field) {
		return field.id ? document.querySelector('label[for="' + field.id + '"]') : null;
	}

	function hideOriginal(field) {
		field.classList.add("sbs-enhanced");
		var wrap = field.closest(".sln-select, .sln-input, .form-group");
		if (wrap) {
			wrap.classList.add("sbs-has-control");
		}
	}

	function segmented(select) {
		var group = el("div", "sbs-segmented");
		group.setAttribute("role", "radiogroup");
		var label = labelFor(select);
		if (label) {
			label.id = label.id || select.id + "-label";
			group.setAttribute("aria-labelledby", label.id);
		}
		var buttons = [];

		function sync() {
			buttons.forEach(function (b) {
				var on = b.dataset.value === select.value;
				b.setAttribute("aria-checked", on ? "true" : "false");
				b.tabIndex = on ? 0 : -1;
			});
		}

		function choose(i, focus) {
			var b = buttons[(i + buttons.length) % buttons.length];
			if (select.value !== b.dataset.value) {
				select.value = b.dataset.value;
				changed(select);
			}
			sync();
			if (focus) {
				b.focus();
			}
		}

		Array.prototype.forEach.call(select.options, function (option, i) {
			var b = el("button", "sbs-segmented__option", option.textContent.trim());
			b.type = "button";
			b.dataset.value = option.value;
			b.setAttribute("role", "radio");
			b.addEventListener("click", function () {
				choose(i, false);
			});
			b.addEventListener("keydown", function (e) {
				var step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
				if (step) {
					e.preventDefault();
					choose(i + (document.dir === "rtl" && e.key.indexOf("Arrow") === 0 && (e.key === "ArrowRight" || e.key === "ArrowLeft") ? -step : step), true);
				}
			});
			buttons.push(b);
			group.appendChild(b);
		});

		select.addEventListener("change", sync);
		hideOriginal(select);
		select.parentNode.insertBefore(group, select);
		sync();
	}

	function stepper(field) {
		var isSelect = field.tagName === "SELECT";
		var box = el("div", "sbs-stepper");
		var down = el("button", "sbs-stepper__btn", "−");
		var up = el("button", "sbs-stepper__btn", "+");
		var out = el("output", "sbs-stepper__value");
		var label = labelFor(field);
		down.type = up.type = "button";
		down.setAttribute("aria-label", "− " + (label ? label.textContent.trim() : ""));
		up.setAttribute("aria-label", "+ " + (label ? label.textContent.trim() : ""));
		out.setAttribute("aria-live", "polite");

		function render() {
			out.textContent = isSelect && field.selectedIndex >= 0 ? field.options[field.selectedIndex].textContent.trim() : field.value;
			if (isSelect) {
				down.disabled = field.selectedIndex <= 0;
				up.disabled = field.selectedIndex >= field.options.length - 1;
			}
		}

		function step(dir) {
			if (isSelect) {
				var i = field.selectedIndex + dir;
				if (i < 0 || i >= field.options.length) {
					return;
				}
				field.selectedIndex = i;
			} else if (dir > 0) {
				field.stepUp();
			} else {
				field.stepDown();
			}
			changed(field);
			render();
		}

		down.addEventListener("click", function () {
			step(-1);
		});
		up.addEventListener("click", function () {
			step(1);
		});
		field.addEventListener("change", render);
		box.appendChild(down);
		box.appendChild(out);
		box.appendChild(up);
		hideOriginal(field);
		field.parentNode.insertBefore(box, field);
		render();
	}

	function chips(input) {
		var box = el("div", "sbs-chips");
		var entry = el("input", "sbs-chips__input");
		entry.type = "text";
		entry.id = input.id + "-chips";
		entry.setAttribute("autocomplete", "off");
		var label = labelFor(input);
		if (label) {
			label.setAttribute("for", entry.id);
		}

		function values() {
			return input.value
				.split(/[,;\s]+/)
				.map(function (v) {
					return v.trim();
				})
				.filter(Boolean);
		}

		function write(list) {
			input.value = list.join(", ");
			changed(input);
			render();
		}

		function render() {
			Array.prototype.slice.call(box.querySelectorAll(".sbs-chip")).forEach(function (c) {
				c.remove();
			});
			values().forEach(function (value, i) {
				var chip = el("span", "sbs-chip" + (/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(value) ? "" : " is-invalid"));
				chip.appendChild(el("span", "sbs-chip__text", value));
				var remove = el("button", "sbs-chip__remove", "×");
				remove.type = "button";
				remove.setAttribute("aria-label", "× " + value);
				remove.addEventListener("click", function () {
					var list = values();
					list.splice(i, 1);
					write(list);
					entry.focus();
				});
				chip.appendChild(remove);
				box.insertBefore(chip, entry);
			});
		}

		function commit() {
			var add = entry.value
				.split(/[,;\s]+/)
				.map(function (v) {
					return v.trim();
				})
				.filter(Boolean);
			entry.value = "";
			if (add.length) {
				var list = values();
				add.forEach(function (v) {
					if (list.indexOf(v) === -1) {
						list.push(v);
					}
				});
				write(list);
			}
		}

		entry.addEventListener("keydown", function (e) {
			if (e.key === "Enter" || e.key === "," || e.key === ";") {
				e.preventDefault();
				commit();
			} else if (e.key === "Backspace" && entry.value === "") {
				var list = values();
				if (list.length) {
					list.pop();
					write(list);
				}
			}
		});
		entry.addEventListener("blur", commit);
		entry.addEventListener("paste", function () {
			window.setTimeout(commit, 0);
		});
		box.addEventListener("click", function (e) {
			if (e.target === box) {
				entry.focus();
			}
		});

		box.appendChild(entry);
		hideOriginal(input);
		input.parentNode.insertBefore(box, input);
		render();
	}

	function initControls() {
		var make = { segmented: segmented, stepper: stepper, chips: chips };
		document.querySelectorAll(".sbs-settings__form [data-sbs-control]").forEach(function (field) {
			var fn = make[field.getAttribute("data-sbs-control")];
			if (fn && !field.classList.contains("sbs-enhanced")) {
				fn(field);
			}
		});
	}

	/* ---------------------------------------------------------------- */
	/* Preview widget                                                    */
	/* ---------------------------------------------------------------- */

	// Starts closed. Once opened it stays open while this browser tab moves
	// between settings pages or reloads after a save.
	function initPreview() {
		var button = document.querySelector(".sbs-preview__toggle");
		var panel = document.getElementById("sbs-preview-panel");
		if (!button || !panel) {
			return;
		}
		var key = "sbsSettingsPreview";
		var main = button.closest(".sbs-settings__main");

		function toggle(open) {
			panel.hidden = !open;
			button.setAttribute("aria-expanded", open ? "true" : "false");
			main.classList.toggle("is-preview-open", open);
			if (open) {
				panel.dispatchEvent(new CustomEvent("sbs:preview-open"));
			}
		}
		button.addEventListener("click", function () {
			var open = panel.hidden;
			toggle(open);
			try {
				window.sessionStorage.setItem(key, open ? "1" : "");
			} catch (e) {}
		});
		panel.parentNode.addEventListener("keydown", function (e) {
			if (e.key === "Escape" && !panel.hidden) {
				button.click();
				button.focus();
			}
		});
		try {
			if (window.sessionStorage.getItem(key)) {
				toggle(true);
			}
		} catch (e) {}
	}

	/* ---------------------------------------------------------------- */
	/* General rail: what customers see                                  */
	/* ---------------------------------------------------------------- */

	function initRail() {
		var rail = document.querySelector(".sbs-rail[data-rail-data]");
		var form = document.querySelector(".sbs-settings__form");
		if (!rail || !form) {
			return;
		}
		var info = {};
		try {
			info = JSON.parse(rail.getAttribute("data-rail-data")) || {};
		} catch (e) {
			return;
		}
		function part(name) {
			return rail.querySelector('[data-rail="' + name + '"]');
		}
		function val(id) {
			var f = document.getElementById(id);
			return f ? f.value.trim() : "";
		}
		function on(id) {
			var f = document.getElementById(id);
			return !!(f && f.checked);
		}

		function update() {
			var name = val("salon_settings_gen_name") || info.siteName || "";
			part("name").textContent = name;
			part("address").textContent = val("salon_settings_gen_address").replace(/\s*\n\s*/g, ", ");

			var logo = part("logo");
			var preview = document.querySelector("#logo_preview:not(.hide) img[src]");
			var src = preview && preview.getAttribute("src");
			logo.textContent = "";
			if (src) {
				var img = document.createElement("img");
				img.src = src;
				img.alt = "";
				logo.appendChild(img);
			} else {
				logo.textContent = name.charAt(0).toUpperCase();
			}

			var staffShown = on("salon_settings_attendant_enabled") && !on("salon_settings_only_from_backend_attendant_enabled");
			part("staff").hidden = !staffShown;
			part("any").hidden = on("salon_settings_choose_attendant_for_me_disabled");

			var dates = info.dates || {};
			var times = info.times || {};
			var d = dates[val("salon_settings_date_format")] || "";
			var t = times[val("salon_settings_time_format")] || "";
			part("when").textContent = [d, t].filter(Boolean).join(" · ");
		}

		var pending = null;
		function schedule() {
			if (!pending) {
				pending = window.setTimeout(function () {
					pending = null;
					update();
				}, 50);
			}
		}
		form.addEventListener("input", schedule);
		form.addEventListener("change", schedule);
		if (window.jQuery) {
			window.jQuery(form).on("change", schedule);
		}
		var logoPreview = document.getElementById("logo_preview");
		if (logoPreview && window.MutationObserver) {
			new MutationObserver(schedule).observe(logoPreview, { attributes: true, subtree: true });
		}
		update();
	}

	/**
	 * Booking rules rail: start times for one service on one day, computed
	 * server-side (SLN_Admin_SlotPreview) from the rules in the form,
	 * unsaved changes included. Only the salon_settings[...] fields are
	 * sent; the server reads the few it needs and saves nothing.
	 */
	function initSlotPreview() {
		var rail = document.querySelector(".sbs-slots[data-slot-preview]");
		var form = document.querySelector(".sbs-settings__form");
		if (!rail || !form) {
			return;
		}
		var req = {};
		try {
			req = JSON.parse(rail.getAttribute("data-slot-preview")) || {};
		} catch (e) {
			return;
		}
		function part(name) {
			return rail.querySelector('[data-slots="' + name + '"]');
		}
		var service = part("service");
		if (!service || !req.url) {
			return;
		}
		var card = rail.querySelector(".sbs-slots__card");
		var panel = document.getElementById("sbs-preview-panel");
		var date = "";
		var lastBody = "";
		var seq = 0;

		function body() {
			var fd = new FormData(form);
			var params = new URLSearchParams();
			fd.forEach(function (value, key) {
				if (key.indexOf("salon_settings[") === 0 && typeof value === "string") {
					params.append(key, value);
				}
			});
			// Without fields the server would fall back to the saved rules.
			["availabilities", "holidays"].forEach(function (key) {
				if (params.toString().indexOf(encodeURIComponent("salon_settings[" + key + "]")) < 0) {
					params.append("salon_settings[" + key + "]", "");
				}
			});
			params.append("action", req.action);
			params.append("nonce", req.nonce);
			params.append("service", service.value);
			params.append("date", date);
			return params.toString();
		}

		function render(data) {
			var day = data.day;
			part("label").textContent = day ? day.label : "";
			part("prev").disabled = !(day && day.prev);
			part("next").disabled = !(day && day.next);
			part("prev").setAttribute("data-date", (day && day.prev) || "");
			part("next").setAttribute("data-date", (day && day.next) || "");

			var grid = part("times");
			grid.textContent = "";
			(data.times || []).forEach(function (t) {
				var li = document.createElement("li");
				li.textContent = t;
				grid.appendChild(li);
			});

			var empty = part("empty");
			var message = data.message || (day && !(data.times || []).length ? (i18n.noSlots || "") : "");
			empty.textContent = message;
			empty.hidden = !message;

			var notes = part("notes");
			notes.textContent = "";
			(data.notes || []).forEach(function (n) {
				var li = document.createElement("li");
				li.textContent = n;
				notes.appendChild(li);
			});

			var w = data.window;
			part("window").textContent = w ? (i18n.windowText || "").replace("%1$s", w.from).replace("%2$s", w.to) : "";
		}

		function load(force) {
			// Closed preview: no requests. Opening it loads the current state.
			if (panel && panel.hidden) {
				return;
			}
			var b = body();
			if (!force && b === lastBody) {
				return;
			}
			lastBody = b;
			var mine = ++seq;
			card.setAttribute("aria-busy", "true");
			fetch(req.url, {
				method: "POST",
				credentials: "same-origin",
				headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
				body: b,
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (res) {
					if (mine !== seq) {
						return;
					}
					card.setAttribute("aria-busy", "false");
					if (res && res.success && res.data) {
						render(res.data);
					} else {
						render({ message: i18n.previewError || "" });
					}
				})
				.catch(function () {
					if (mine === seq) {
						card.setAttribute("aria-busy", "false");
						lastBody = "";
						render({ message: i18n.previewError || "" });
					}
				});
		}

		var pending = null;
		function schedule() {
			window.clearTimeout(pending);
			pending = window.setTimeout(function () {
				load(false);
			}, 400);
		}
		["input", "change", "click", "mouseup", "keyup"].forEach(function (type) {
			form.addEventListener(type, schedule);
		});
		if (window.jQuery) {
			window.jQuery(form).on("change", schedule);
		}
		service.addEventListener("change", function () {
			load(true);
		});
		["prev", "next"].forEach(function (name) {
			part(name).addEventListener("click", function () {
				date = this.getAttribute("data-date") || "";
				load(true);
			});
		});
		if (panel) {
			panel.addEventListener("sbs:preview-open", function () {
				load(false);
			});
		}
		load(true);
	}

	// A part page (General › Email & SMS, …) opens on its first section
	// unless the URL points at one.
	function openPartSection() {
		var form = document.querySelector(".sbs-settings__form[data-part]");
		if (!form || window.location.hash) {
			return;
		}
		var boxes = form.querySelectorAll(".sln-tab > .sln-box--haspanel");
		for (var i = 0; i < boxes.length; i++) {
			if (visible(boxes[i])) {
				if (!boxes[i].classList.contains("sln-box--haspanel--open")) {
					var title = boxes[i].querySelector(".sln-box__paneltitle");
					if (title) {
						title.click();
					}
				}
				return;
			}
		}
	}

	// A link to a section that lives on another part of the tab (old links
	// such as "?page=salon-settings#sln-salon_booking_system_required_pages"
	// land on General, where that section is hidden): open its part.
	function followPartHash() {
		var anchor = window.location.hash.replace("#", "");
		var box = anchor ? document.getElementById(anchor) : null;
		if (!box || !box.classList.contains("sln-box") || visible(box) || !(data.parts || {})[data.currentTab]) {
			return false;
		}
		var part = partOf({ tab: data.currentTab, anchor: anchor });
		if (part === (data.currentPart || "")) {
			return false;
		}
		window.location.replace(
			data.baseUrl +
			"&tab=" + encodeURIComponent(data.currentTab) +
			(part ? "&part=" + encodeURIComponent(part) : "") +
			"#" + anchor
		);
		return true;
	}
	window.addEventListener("hashchange", followPartHash);

	initSearch();
	ready(function () {
		if (followPartHash()) {
			return;
		}
		initControls();
		initRail();
		initSlotPreview();
		initPreview();
		openPartSection();
		initSaveBar();
		revealStored();
	});
})();
