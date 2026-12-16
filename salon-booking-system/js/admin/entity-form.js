/**
 * Admin UI v2: service, assistant and discount edit pages (SLN_Admin_EntityForm).
 * Sections, summary lines, fields that depend on a switch, notes about side
 * effects and the save bar. The fields are the ones the classic page sends.
 */
// On ready, after customMetaService.js has added its own handlers.
jQuery(function ($) {
	"use strict";

	var root = document.querySelector("[data-entity]");
	if (!root) {
		return;
	}
	var config = JSON.parse(root.getAttribute("data-entity"));
	var t = config.i18n;
	var form = root.closest("form");
	var STORE = "sbsParts" + config.kind + (config.isNew ? "new" : config.id);

	function each(selector, fn, from) {
		Array.prototype.forEach.call((from || root).querySelectorAll(selector), fn);
	}
	function el(id) {
		return document.getElementById(id);
	}
	function fill(text) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return text.replace(/%(?:(\d)\$)?[sd]/g, function (m, n) {
			return args[n ? n - 1 : i++];
		});
	}

	/* ---------------------------------------------------------------- */
	/* Sections                                                          */
	/* ---------------------------------------------------------------- */

	function setOpen(part, open) {
		part.classList.toggle("sln-box--haspanel--open", open);
		part.querySelector(".sbs-part__toggle").setAttribute("aria-expanded", open);
		part.querySelector(".sbs-part__body").hidden = !open;
	}

	function remember() {
		var state = {};
		each(".sbs-part", function (part) {
			state[part.getAttribute("data-part")] = part.classList.contains("sln-box--haspanel--open");
		}, form);
		try {
			window.sessionStorage.setItem(STORE, JSON.stringify(state));
		} catch (e) {
			return;
		}
	}

	function initParts() {
		var state = null;
		try {
			state = JSON.parse(window.sessionStorage.getItem(STORE));
		} catch (e) {
			state = null;
		}
		each(".sbs-part", function (part) {
			var key = part.getAttribute("data-part");
			if (state && key in state) {
				setOpen(part, state[key]);
			}
			part.querySelector(".sbs-part__toggle").addEventListener("click", function () {
				setOpen(part, !part.classList.contains("sln-box--haspanel--open"));
				remember();
			});
		}, form);
	}

	/* ---------------------------------------------------------------- */
	/* Values                                                            */
	/* ---------------------------------------------------------------- */

	function value(key) {
		var field = el("_sln_" + config.kind + "_" + key);
		return field ? field.value : "";
	}
	function isOn(key) {
		var field = el("_sln_" + config.kind + "_" + key);
		if (!field) {
			return false;
		}
		return field.type === "checkbox" ? field.checked : field.value === "1";
	}
	function minutes(time) {
		var p = String(time).split(":");
		return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0);
	}
	function length(total) {
		var out = [];
		if (total >= 60) {
			out.push(fill(t.h, Math.floor(total / 60)));
		}
		if (total % 60) {
			out.push(fill(t.min, total % 60));
		}
		return out.join(" ") || t.noTime;
	}
	function money(text) {
		var m = config.money;
		var number = parseFloat(String(text).replace(",", ".")) || 0;
		if (number <= 0) {
			return t.free;
		}
		var parts = number.toFixed(number % 1 ? 2 : 0).split(".");
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, m.thousand);
		number = parts.join(m.decimal);
		return m.left ? m.symbol + " " + number : number + " " + m.symbol;
	}
	function clock(total) {
		return new Date(2000, 0, 1, Math.floor(total / 60), total % 60).toLocaleTimeString(document.documentElement.lang || undefined, { hour: "numeric", minute: "2-digit" });
	}

	// changed: the page just changed a field by itself, not a plain remark.
	function note(id, text, changed) {
		each('[data-note="' + id + '"]', function (p) {
			p.classList.toggle("is-change", !!changed);
			p.hidden = !text;
			if (p.textContent !== text) {
				p.textContent = text;
			}
		});
	}

	/* ---------------------------------------------------------------- */
	/* Service page                                                      */
	/* ---------------------------------------------------------------- */

	var service = {
		start: function () {
			$("#_sln_service_duration").on("change", function () {
				// customMetaService.js just ticked it without telling anyone.
				var extra = $("#_sln_service_secondary");
				var zero = this.value === "00:00";
				if (zero) {
					extra.trigger("change");
				}
				note("zero", zero ? t.noteZero : "", true);
			});
			// The two use the same counter in the booking form, so
			// customMetaService.js keeps only one of them on. Say it.
			$("#_sln_service_variable_duration").on("click", function () {
				service.swapped = this.checked && service.before.quantity ? "longer" : "";
			});
			$("#_sln_service_enable_quantity").on("click", function () {
				service.swapped = this.checked && service.before.longer ? "quantity" : "";
			});
		},
		swapped: "",
		before: {},
		draw: function () {
			var duration = minutes(value("duration"));
			var units = parseInt(value("unit"), 10) || 1;
			var needs = isOn("multiple_attendants_for_service") ? parseInt(value("multiple_count_attendants"), 10) || 1 : 1;
			var assistant = !isOn("attendants");
			var who = !assistant ? t.noAssistant : config.can === 0 ? t.nobody : config.can === 1 ? t.oneCan : fill(t.can, config.can);
			var capacity = units === 1 ? t.oneBooking : fill(t.bookings, units);
			var hidden = isOn("hide_on_frontend");
			var pause = isOn("break_duration_enabled") ? parseInt(value("break_duration"), 10) || 0 : config.pause;
			var lock = isOn("lock_for_service");
			var offset = isOn("offset_for_service") ? parseInt(value("offset_for_service_interval"), 10) || 0 : 0;
			var longest = parseInt(value("max_variable_duration"), 10) || 1;
			var order = parseInt(value("exec_order"), 10) || 1;
			var rules = root.querySelectorAll(".sbs-rules__list > .sbs-rule").length;
			var multiple = isOn("multiple_attendants_for_service");
			var prices = isOn("variable_price_enabled") && !multiple;
			var basics = [length(duration + pause), money(value("price"))];

			summary("basics", basics);
			summary("customers", [
				hidden ? t.hidden : t.online,
				isOn("variable_duration") && fill(t.longer, length((duration + pause) * longest)),
				isOn("enable_quantity") && fill(t.quantity, units),
				isOn("secondary") && t.extra,
				!isOn("secondary") && isOn("exclusive") && t.alone,
			]);
			summary("team", [who, assistant && needs > 1 && fill(t.needs, needs), prices && t.ownPrices]);
			summary("time", [
				capacity,
				pause && fill(t.pause, length(pause)),
				lock ? fill(t.blocked, fill(t.h, value("lock_for_service_interval"))) : offset && fill(t.after, length(offset)),
				order > 1 && fill(t.order, order),
				isOn("parallel_exec") && t.parallel,
			]);
			summary("availability", [rules === 0 ? t.noRules : rules === 1 ? t.oneRule : fill(t.rules, rules)]);
			facts(basics.concat([capacity, who, hidden ? t.hidden : t.online, isOn("secondary") && t.extra]));

			each("[data-longest]", function (n) {
				n.textContent = fill(t.longest, longest, length((duration + pause) * longest));
			});
			each("[data-offset-example]", function (n) {
				n.textContent = offset && offset <= 360 ? fill(t.example, clock(660), clock(660 + offset)) : "";
			});
			each("[data-assistant-price], [data-price-help]", function (n) {
				n.hidden = !prices;
			});
			each("[data-assistant-price] input", function (n) {
				n.placeholder = value("price");
			});

			if (service.swapped === "longer" && !isOn("variable_duration") || service.swapped === "quantity" && !isOn("enable_quantity")) {
				service.swapped = "";
			}
			note("longer", service.swapped === "longer" ? t.noteLonger : "", true);
			note("quantity", isOn("enable_quantity") ? (service.swapped === "quantity" ? t.noteQuantityOff + " " : "") + fill(t.noteQuantity, units) : "", service.swapped === "quantity");
			note("prices", multiple ? t.notePrices : "");
			note("offset", isOn("offset_for_service") && lock ? t.noteOffset : "");
			service.before = { quantity: isOn("enable_quantity"), longer: isOn("variable_duration") };
		},
	};

	/* ---------------------------------------------------------------- */
	/* Lists of services (SLN_Admin_EntityForm::pickServices)            */
	/* ---------------------------------------------------------------- */

	function countPicked(id) {
		var field = el(id);
		return field ? field.selectedOptions.length : 0;
	}
	function servicesText(n) {
		return n === 0 ? "" : n === 1 ? t.oneService : fill(t.services, n);
	}
	function holidaysText(n) {
		return n === 1 ? t.oneHoliday : n > 1 && fill(t.holidays, n);
	}

	function initPick(list) {
		var field = el(list.getAttribute("data-pick-for"));
		var boxes = Array.prototype.slice.call(list.querySelectorAll("[data-pick]"));
		var search = list.querySelector("[data-pick-search]");
		var only = list.querySelector("[data-pick-only]");
		var clear = list.querySelector("[data-pick-clear]");
		var none = list.getAttribute("data-none") || t.noneIsAll;
		var options = {};

		Array.prototype.forEach.call(field.options, function (option) {
			options[option.value] = option;
		});

		function filter() {
			var text = search.value.trim().toLowerCase();
			var selected = only.getAttribute("aria-pressed") === "true";
			var any = false;
			each("[data-pick-group]", function (group) {
				var left = 0;
				each("[data-pick-row]", function (row) {
					row.hidden = text !== "" && row.textContent.toLowerCase().indexOf(text) < 0
						|| selected && !row.querySelector("input").checked;
					left += row.hidden ? 0 : 1;
				}, group);
				group.hidden = left === 0;
				any = any || left > 0;
			}, list);
			list.querySelector("[data-pick-none]").hidden = any;
		}
		function showOnly(on) {
			only.setAttribute("aria-pressed", on);
			only.textContent = on ? t.showAll : t.showOnly;
			filter();
		}
		// The list follows the field the form sends, also when an add-on changes it.
		function sync() {
			boxes.forEach(function (box) {
				box.checked = options[box.value].selected;
			});
			var picked = countPicked(field.id);
			list.querySelector("[data-pick-count]").textContent = servicesText(picked) || none;
			if (clear) {
				clear.hidden = picked === 0;
			}
			only.hidden = picked === 0 && only.getAttribute("aria-pressed") !== "true";
		}

		boxes.forEach(function (box) {
			box.addEventListener("change", function () {
				options[box.value].selected = box.checked;
				$(field).trigger("change");
			});
		});
		$(field).on("change", sync);
		if (clear) {
			clear.addEventListener("click", function () {
				$(field).val([]).trigger("change");
				showOnly(false);
				sync();
				search.focus();
			});
		}
		only.addEventListener("click", function () {
			showOnly(only.getAttribute("aria-pressed") !== "true");
			sync();
		});
		search.addEventListener("input", filter);
		search.addEventListener("keydown", function (e) {
			if (e.key === "Enter") {
				e.preventDefault();
			}
		});
		sync();
	}

	/* ---------------------------------------------------------------- */
	/* Shops (Multi-Shops add-on)                                        */
	/* ---------------------------------------------------------------- */

	function drawShops() {
		each("[data-shop]", function (box) {
			var part = box.closest(".sbs-part");
			var base = box.getAttribute("data-shop");
			var field = function (key) {
				return box.querySelector('[name="' + base + "[" + key + ']"]');
			};
			var list = box.querySelectorAll(".sbs-rules__list > .sbs-rule");
			var first = list.length === 1 && list[0].querySelector(".sbs-rule__summary").textContent;
			var text = [first || (list.length ? fill(t.rules, list.length) : t.shopRules)];
			if (config.kind === "service") {
				text.unshift(length(minutes(field("duration").value)), money(field("price").value));
			} else {
				var picks = box.querySelector("[data-pick-for]");
				text.unshift(picks && servicesText(countPicked(picks.getAttribute("data-pick-for"))));
				text.push(holidaysText(box.querySelectorAll(".sln-booking-holiday-rules-wrapper > .sln-booking-rule").length));
			}
			part.querySelector("[data-summary]").textContent = part.querySelector("[data-part-on]").checked ? join(text) : t.shopOff;
		}, form);
	}

	/* ---------------------------------------------------------------- */
	/* Assistant page                                                    */
	/* ---------------------------------------------------------------- */

	var attendant = {
		start: function () {
			// admin.js turns both access limits off when the account changes.
			var limits = function () {
				return isOn("limit_staff_member_to_assigned_bookings_only") || isOn("limit_staff_member_to_backend_calendar_only");
			};
			$(form).on("change", "#_sln_attendant_email", function () {
				attendant.limited = attendant.limited || attendant.had;
			});
			$(form).on("change", "[data-access] input", function () {
				attendant.limited = false;
				attendant.had = limits();
			});
			attendant.had = limits();
		},
		draw: function () {
			var services = servicesText(countPicked("_sln_attendant_services")) || t.everyService;
			var hidden = isOn("hide_on_frontend");
			var ruleList = root.querySelectorAll(".sbs-rules__list > .sbs-rule");
			var first = ruleList.length === 1 && ruleList[0].querySelector(".sbs-rule__summary").textContent;
			var rules = ruleList.length === 0 ? t.noRules : first || fill(t.rules, ruleList.length);
			var off = root.querySelectorAll(".sln-booking-holiday-rules-wrapper > .sln-booking-rule").length;
			var holidays = holidaysText(off);
			var user = parseInt((form.querySelector('[name="_sln_attendant_staff_member_id"]') || {}).value, 10) > 0;
			var own = isOn("limit_staff_member_to_assigned_bookings_only");
			var calendar = isOn("limit_staff_member_to_backend_calendar_only");
			var account = user ? t.linked : t.notLinked;

			summary("profile", [value("email"), account]);
			summary("services", [services]);
			summary("availability", [rules, holidays]);
			summary("bookings", [hidden ? t.hidden : t.online, isOn("multiple_customers") && t.several, isOn("display_phone_inside_booking_notification") && t.phoneShown]);
			summary("access", user ? [own && t.ownBookings, calendar && t.calendarOnly, !own && !calendar && t.noLimits] : [t.notLinked]);
			facts([services, rules, holidays, hidden ? t.hidden : t.online]);

			each("[data-account]", function (n) {
				n.textContent = user ? t.accountYes : value("email") ? t.accountNo : t.accountNone;
			});
			each("[data-access]", function (n) {
				n.hidden = !user;
			});
			each("[data-no-access]", function (n) {
				n.hidden = user;
			});
			note("account", attendant.limited ? t.noteAccount : "", true);
		},
	};

	/* ---------------------------------------------------------------- */
	/* Discount page                                                     */
	/* ---------------------------------------------------------------- */

	var discount = {
		start: function () {
			// "Show in My Account" off stores "1" as the classic checkbox did; on, the
			// classic page sent nothing, so the field is left out of the form.
			var hidden = el("_sln_discount_hide_from_account");
			if (hidden) {
				var sync = function () {
					hidden.disabled = hidden.value !== "1";
				};
				$(hidden).on("change", sync);
				sync();
			}
			discount.exclusions();
		},
		// Exclusion rules use the availability rule editor (rule-editor.js), which
		// knows neither their mode nor "All day": both are kept here.
		exclusions: function () {
			var box = el("sln-discount-exclusion-rules");
			if (!box) {
				return;
			}
			var allDay = box.getAttribute("data-all-day");
			var sep = "\u00a0· ";
			function sync(rule) {
				var range = rule.querySelector("[data-ex-range]").checked;
				rule.querySelector("[data-ex-mode]").value = rule.querySelector("[data-specific]").checked ? "specific_dates" : "weekdays";
				rule.querySelector("[data-ex-hours]").hidden = !range;
				each("[data-ex-range-option]", function (b) {
					b.setAttribute("aria-checked", (b.getAttribute("data-ex-range-option") === "1") === range);
				}, rule);
				var text = rule.querySelector(".sbs-rule__summary");
				var parts = text.textContent.split(sep);
				if (!range && parts.length > 1 && parts[1] !== allDay) {
					text.textContent = parts[0] + sep + allDay;
				}
			}
			function syncAll() {
				each(".sbs-rules__list > .sbs-rule", sync, box);
			}
			box.addEventListener("click", function (e) {
				var option = e.target.closest("[data-ex-range-option]");
				var copy = e.target.closest('[data-rule-action="duplicate"]');
				if (option) {
					var field = option.closest(".sbs-rule").querySelector("[data-ex-range]");
					var on = option.getAttribute("data-ex-range-option") === "1";
					if (field.checked !== on) {
						field.checked = on;
						field.dispatchEvent(new Event("change", { bubbles: true }));
					}
				} else if (copy) {
					// The rule editor copies its own fields only.
					var from = copy.closest(".sbs-rule");
					var to = from.nextElementSibling;
					if (to && to.classList.contains("sbs-rule")) {
						to.querySelector("[data-ex-range]").checked = from.querySelector("[data-ex-range]").checked;
						to.querySelector("[data-ex-range]").dispatchEvent(new Event("change", { bubbles: true }));
					}
				}
				syncAll();
			});
			$(box).on("change changeDate", syncAll);
			form.addEventListener("submit", syncAll, true);
			syncAll();
			// After rule-editor.js has drawn the rules.
			window.setTimeout(syncAll, 0);
		},
		checked: function (key) {
			var box = form.querySelector('[name="_sln_discount_' + key + '"]:checked');
			return box ? box.value : "";
		},
		draw: function () {
			var auto = discount.checked("type") === "sln-d-auto";
			var amount = parseFloat(String(value("amount")).replace(",", ".")) || 0;
			var price = discount.checked("amount_type") === "percentage" ? amount + "%" : config.currency + " " + amount;
			var from = value("from");
			var to = value("to");
			var dates = from && to ? fill(t.range, from, to) : from ? fill(t.from, from) : to ? fill(t.until, to) : t.always;
			var total = parseInt(value("usages_limit_total"), 10) || 0;
			var each_ = parseInt(value("usages_limit"), 10) || 0;
			var rules = form.querySelectorAll("#sln_discount_rules .sln_discount_rule").length;
			var exclusions = form.querySelectorAll("#sln-discount-exclusion-rules .sbs-rules__list > .sbs-rule:not([hidden])").length;
			var count = function (id, one, many) {
				var n = countPicked(id);
				return n === 1 ? one : n > 1 && fill(many, n);
			};
			var shown = !el("_sln_discount_hide_from_account") || value("hide_from_account") !== "1";
			var used = config.used === 0 ? t.notUsed : config.used === 1 ? t.usedOnce : fill(t.usedTimes, config.used);

			summary("discount", [auto ? t.auto : fill(t.coupon, value("code")), price]);
			summary("when", [dates, auto && (rules === 1 ? t.oneRule : rules > 1 && fill(t.rules, rules))]);
			summary("limits", [
				total ? (total === 1 ? t.oneUse : fill(t.uses, total)) : t.noLimit,
				each_ && fill(t.perCustomer, each_),
				servicesText(countPicked("_sln_discount_services")) || t.everyService,
				count("_sln_discount_attendants_", t.oneAssistant, t.assistants),
				count("_sln_discount_shops_", t.oneShop, t.shops),
			]);
			summary("exclusions", [!config.pay ? t.pro : exclusions === 1 ? t.oneRule : exclusions > 1 ? fill(t.rules, exclusions) : t.noExclusions]);
			summary("visibility", [shown ? t.inAccount : t.notInAccount, isOn("email_notify") && t.inEmails]);
			summary("history", [used]);
			facts([
				auto ? t.auto : fill(t.coupon, value("code")),
				price,
				dates,
				total ? fill(t.usedOf, config.used, total) : used.toLowerCase(),
			]);
		},
	};

	function join(list) {
		return list.filter(Boolean).join(" · ");
	}
	function summary(id, list) {
		each('[data-summary="' + id + '"]', function (n) {
			n.textContent = join(list);
		});
	}
	function facts(list) {
		each("[data-facts]", function (n) {
			var text = join(list);
			if (n.textContent !== text) {
				n.textContent = text;
			}
		});
	}

	/* ---------------------------------------------------------------- */
	/* Everything that follows the fields                                */
	/* ---------------------------------------------------------------- */

	var page = config.kind === "service" ? service : config.kind === "discount" ? discount : attendant;

	function draw() {
		each("[data-when]", function (box) {
			var on = el(box.getAttribute("data-when"));
			box.hidden = !(on && on.checked);
		});
		page.draw();
		drawShops();
	}

	var queued = false;
	function schedule() {
		if (!queued) {
			queued = true;
			window.setTimeout(function () {
				queued = false;
				draw();
			}, 30);
		}
	}

	function initReverse() {
		// A switch that says the opposite of the saved field.
		each("[data-reverse]", function (box) {
			box.addEventListener("change", function () {
				var field = el(box.getAttribute("data-reverse"));
				field.value = box.checked ? "0" : "1";
				$(field).trigger("change");
			});
		});
	}

	function initCopy() {
		each("[data-copy]", function (button) {
			var label = button.textContent;
			button.addEventListener("click", function () {
				var field = el(button.getAttribute("data-copy"));
				field.select();
				if (navigator.clipboard) {
					navigator.clipboard.writeText(field.value);
				} else {
					document.execCommand("copy");
				}
				button.textContent = t.copied;
				window.setTimeout(function () {
					button.textContent = label;
				}, 2000);
			});
		}, form);
	}

	// The category box is WordPress' side column: same radio buttons, with a
	// search field and the chosen one on top.
	function initCategories() {
		var list = el("sln_service_categorychecklist");
		if (!list || list.children.length < 8) {
			return;
		}
		var items = Array.prototype.slice.call(list.children);
		var chosen = list.querySelector("input:checked");
		if (chosen) {
			list.insertBefore(chosen.closest("li"), list.firstChild);
		}
		var search = document.createElement("input");
		search.type = "search";
		search.className = "sbs-category-search";
		search.placeholder = t.searchCategory;
		search.setAttribute("aria-label", t.searchCategory);
		var none = document.createElement("p");
		none.className = "sbs-set__help";
		none.setAttribute("role", "status");
		none.hidden = true;
		none.textContent = t.noCategory;
		list.parentNode.insertBefore(search, list);
		list.parentNode.insertBefore(none, list.nextSibling);
		search.addEventListener("input", function (e) {
			var text = search.value.trim().toLowerCase();
			var left = 0;
			e.stopPropagation();
			items.forEach(function (li) {
				li.hidden = text !== "" && li.textContent.toLowerCase().indexOf(text) < 0;
				left += li.hidden ? 0 : 1;
			});
			none.hidden = left > 0;
		});
		search.addEventListener("keydown", function (e) {
			if (e.key === "Enter") {
				e.preventDefault();
			}
		});
	}

	function initSaveBar() {
		var bar = document.querySelector(".sbs-save-bar");
		var publish = el("publish");
		if (!bar || !publish || !window.slnSaveBar) {
			return;
		}
		// A draft is published by this button: say so.
		var status = el("original_post_status");
		if (!status || ["publish", "private", "future"].indexOf(status.value) < 0) {
			bar.querySelector(".sbs-save-bar__save").textContent = publish.value;
		}
		// Outside the sections, so a hidden one can't take it along.
		window.slnSaveBar({
			form: form,
			bar: bar,
			submit: "#publish",
			// Written by WordPress itself while the page is open.
			ignore: /nonce|^active_post_lock$|^(hidden|cur|original)_|^(_wp_original_http_referer|autosave|samplepermalink|post_password|save|publish|auto_draft|post_status|wp-preview|sbs-.*)$|__new__/,
			// A rule has many fields but is one thing to the user.
			group: function (name) {
				return name
					.replace(/^(_sln_\w+_(?:(?:byshop\[\d+\]\[)?(?:availabilities|holidays)\]?)\[[^\]]+\]).*$/, "$1")
					.replace(/^(_sln_discount_(?:exclusion_)?rules\[[^\]]+\]).*$/, "$1");
			},
			i18n: t,
		});
	}

	initParts();
	initReverse();
	each("[data-pick-for]", initPick, form);
	page.start();
	initCopy();
	initCategories();
	draw();
	initSaveBar();

	["input", "change", "click"].forEach(function (type) {
		// Capture: "Remove" of a holiday stops the click on its way up.
		form.addEventListener(type, schedule, true);
	});
	// select2 and the date picker fire jQuery events only.
	$(form).on("change changeDate", schedule);
});
