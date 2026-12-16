/**
 * Availability rule editor for admin UI v2 (views/settings/_rule_editor.php).
 *
 * The posted fields live in .sbs-rule__data and are the only state: every
 * control reads them and writes back only what the user changes, so opening
 * or saving the page never alters a rule.
 */
(function () {
	"use strict";

	var DAY = 1440;
	var STEP = 5;

	function $$(sel, root) {
		return Array.prototype.slice.call(root.querySelectorAll(sel));
	}

	function sprintf(text) {
		var args = arguments;
		var next = 1;
		return text.replace(/%(?:(\d)\$)?[sd]/g, function (m, pos) {
			return args[pos ? +pos : next++];
		});
	}

	function toMin(value) {
		var m = /^(\d{1,2}):(\d{2})/.exec(value || "");
		return m ? +m[1] * 60 + +m[2] : 0;
	}

	// The format the classic slider writes: 9:05, 14:00, 24:00.
	function toValue(min) {
		return Math.floor(min / 60) + ":" + ("0" + (min % 60)).slice(-2);
	}

	// jQuery listeners (previews, save bar) also hear native events.
	function changed(field) {
		field.dispatchEvent(new Event("change", { bubbles: true }));
	}

	function init(root) {
		var config = JSON.parse(root.getAttribute("data-config"));
		var t = config.i18n;
		var list = root.querySelector(".sbs-rules__list");
		var note = root.querySelector(".sbs-rules__note");
		var template = root.querySelector(".sbs-rules__template");
		var count = +template.getAttribute("data-count");

		function label(min) {
			if (!config.ampm) {
				return toValue(min);
			}
			if (min === DAY) {
				return t.midnight;
			}
			var h = Math.floor(min / 60);
			return (h % 12 || 12) + ":" + ("0" + (min % 60)).slice(-2) + (h < 12 ? "am" : "pm");
		}

		/* ---- reading and writing the posted fields ---- */

		function fields(rule) {
			if (!rule.sbsFields) {
				rule.sbsFields = {
					days: $$("[data-day]", rule),
					time: $$(".slider-time-input-from", rule).map(function (from, i) {
						return [from, $$(".slider-time-input-to", rule)[i]];
					}),
					secondOff: rule.querySelector("[data-second-off]"),
					always: rule.querySelector("[data-always]"),
					specific: rule.querySelector("[data-specific]"),
					chosen: rule.querySelector("[data-dates]"),
					// Only assistants: what a rule with single dates is for.
					service: rule.querySelector('[data-for="service"]'),
					resource: rule.querySelector('[data-for="resource"]'),
					dates: $$(".sbs-rule__date input", rule),
				};
			}
			return rule.sbsFields;
		}

		function read(rule) {
			var f = fields(rule);
			var shifts = f.time.map(function (pair) {
				return [toMin(pair[0].value), toMin(pair[1].value)];
			});
			var second = f.time[1][0];
			// 00:00–00:00 is how some rules store "no second shift".
			var hasSecond = !f.secondOff.checked && !second.disabled && (shifts[1][0] > 0 || shifts[1][1] > 0);
			return {
				days: f.days.filter(function (d) { return d.checked; }).map(function (d) { return +d.getAttribute("data-day"); }),
				shifts: hasSecond ? shifts : shifts.slice(0, 1),
				always: f.always.checked,
				// Only services and assistants can list single dates.
				specific: !!f.specific && f.specific.checked,
				chosen: f.chosen ? f.chosen.value.split(",").filter(Boolean) : [],
			};
		}

		function setTime(rule, shift, edge, min) {
			var field = fields(rule).time[shift][edge];
			if (toMin(field.value) !== min) {
				field.value = toValue(min);
				changed(field);
			}
		}

		function setSecond(rule, on) {
			var f = fields(rule);
			f.secondOff.checked = !on;
			f.time[1].forEach(function (field) { field.disabled = !on; });
			changed(f.secondOff);
		}

		function setDays(rule, keys) {
			var days = fields(rule).days;
			days.forEach(function (d) {
				d.checked = keys.indexOf(+d.getAttribute("data-day")) > -1;
			});
			changed(days[0]);
		}

		function setChosen(rule, dates) {
			var field = fields(rule).chosen;
			field.value = dates.join(",");
			changed(field);
		}

		/* ---- words ---- */

		function dateText(ymd) {
			var p = ymd.split("-");
			return config.months[p[1] - 1] ? +p[2] + " " + config.months[p[1] - 1][1] + " " + p[0] : ymd;
		}

		function chosenText(dates) {
			var sorted = dates.slice().sort();
			if (!sorted.length) {
				return t.noDates;
			}
			var text = sorted.slice(0, 3).map(dateText).join(", ");
			return sorted.length > 3 ? sprintf(t.moreDates, text, sorted.length - 3) : text;
		}

		function daysText(keys) {
			if (!keys.length) {
				return t.noDays;
			}
			if (keys.length === 7) {
				return t.everyDay;
			}
			var out = [];
			var i = 0;
			while (i < 7) {
				if (keys.indexOf(config.days[i].key) < 0) {
					i++;
					continue;
				}
				var j = i;
				while (j < 6 && keys.indexOf(config.days[j + 1].key) > -1) {
					j++;
				}
				if (j - i > 1) {
					out.push(sprintf(t.dayRange, config.days[i].short, config.days[j].short));
				} else {
					out.push(config.days[i].short);
					if (j > i) {
						out.push(config.days[j].short);
					}
				}
				i = j + 1;
			}
			return out.join(", ");
		}

		function summary(state) {
			var shifts = state.shifts.map(function (s) {
				return sprintf(t.shift, label(s[0]), label(s[1]));
			});
			return ((state.specific ? chosenText(state.chosen) : daysText(state.days)) + "\u00a0· " + (shifts.length > 1 ? sprintf(t.shifts, shifts[0], shifts[1]) : shifts[0]))
				// Word joiner: a range wraps as a whole, not after its dash.
				.replace(/–/g, "–\u2060");
		}

		function lengthText(s) {
			var min = s[1] - s[0];
			if (min <= 0) {
				return "";
			}
			var out = [];
			if (min >= 60) {
				out.push(sprintf(t.hours, Math.floor(min / 60)));
			}
			if (min % 60) {
				out.push(sprintf(t.minutes, min % 60));
			}
			return out.join(" ");
		}

		function parseDate(input) {
			var plugin = window.jQuery && window.jQuery.fn.datetimepicker;
			var dp = plugin && plugin.DPGlobal;
			if (!dp || !input.value) {
				return null;
			}
			try {
				var locale = input.getAttribute("data-locale") || "en";
				var language = [locale, locale.split(/[-_]/)[0], "en"].filter(function (l) { return l in plugin.dates; })[0];
				var format = dp.parseFormat(input.getAttribute("data-format"), "standard");
				var date = dp.parseDate(input.value, format, language, "standard");
				// Month names the picker does not know: no check beats a wrong one.
				return dp.formatDate(date, format, language, "standard") === input.value ? date.getTime() : null;
			} catch (e) {
				return null;
			}
		}

		/* ---- drawing ---- */

		function fillSelect(select, value, min, step) {
			var key = [value, min, step].join();
			if (select.sbsKey === key) {
				return;
			}
			select.sbsKey = key;
			select.textContent = "";
			function add(v, text) {
				var o = document.createElement("option");
				o.value = v;
				o.textContent = text;
				o.selected = v === value;
				select.appendChild(o);
			}
			if (step > STEP) {
				add("more", t.fiveMinutes);
			}
			var end = /-1$/.test(select.getAttribute("data-time"));
			var shown = false;
			for (var m = 0; m <= DAY; m += step) {
				if (!shown && value <= m) {
					// Saved values off the grid (9:05, 23:59) stay selectable.
					shown = true;
					add(value, label(value));
					if (value === m) {
						continue;
					}
				}
				if (end ? m > min : m < DAY) {
					add(m, label(m));
				}
			}
		}

		function showNote(rule, name, text) {
			var el = rule.querySelector('[data-note="' + name + '"]');
			el.hidden = !text;
			if (typeof text === "string" && el.textContent !== text) {
				el.textContent = text;
			}
		}

		function draw(rule) {
			var state = read(rule);
			var f = fields(rule);
			var two = state.shifts.length > 1;

			rule.querySelector(".sbs-rule__summary").textContent = summary(state);
			var only = state.specific && f.service && f.service.value !== "0" ? "\u00a0· " + nameOf(config.services, f.service.value) : "";
			rule.querySelector(".sbs-rule__period").textContent = (state.specific && state.always
				? t.onDates
				: state.always
				? t.allYear
				: sprintf(t.dates, f.dates[0].value || "…", f.dates[1].value || "…")) + only;

			$$("[data-toggle-day]", rule).forEach(function (b) {
				b.setAttribute("aria-pressed", state.days.indexOf(+b.getAttribute("data-toggle-day")) > -1);
			});
			showNote(rule, "days", !state.specific && !state.days.length);
			if (f.specific) {
				drawCalendar(rule, state);
			}
			if (rule.querySelector("[data-for-row]")) {
				drawService(rule, state);
			}
			// Dates need no period; one already saved still limits them, so show it.
			rule.querySelector(".sbs-rule__row--valid").hidden = state.specific && state.always;

			var step = rule.hasAttribute("data-fine") ? STEP : 15;
			$$(".sbs-rule__shift", rule).forEach(function (row, i) {
				var s = state.shifts[i];
				row.hidden = !s;
				if (s) {
					fillSelect(row.querySelector('[data-time$="-0"]'), s[0], 0, step);
					fillSelect(row.querySelector('[data-time$="-1"]'), s[1], s[0], step);
					row.querySelector(".sbs-rule__length").textContent = lengthText(s);
				}
			});
			rule.querySelector("[data-shift-links]").hidden = two;
			rule.querySelector('[data-rule-action="add-break"]').hidden = state.shifts[0][1] - state.shifts[0][0] < 90;
			rule.querySelector('[data-rule-action="add-shift"]').hidden = state.shifts[0][1] > DAY - 60;

			$$(".sbs-rule__block", rule).forEach(function (block, i) {
				var s = state.shifts[i];
				block.hidden = !s || s[1] <= s[0];
				if (block.hidden) {
					return;
				}
				block.style.left = (s[0] / DAY) * 100 + "%";
				block.style.width = ((s[1] - s[0]) / DAY) * 100 + "%";
				$$(".sbs-rule__handle", block).forEach(function (h, e) {
					var lim = limits(state, i, e);
					h.setAttribute("aria-valuemin", lim[0]);
					h.setAttribute("aria-valuemax", lim[1]);
					h.setAttribute("aria-valuenow", s[e]);
					h.setAttribute("aria-valuetext", label(s[e]));
				});
			});

			var error = "";
			if (state.shifts.some(function (s) { return s[1] <= s[0]; })) {
				error = t.reversed;
			} else if (two && state.shifts[1][0] < state.shifts[0][1]) {
				error = t.overlap;
			}
			showNote(rule, "hours", error);

			$$("[data-valid]", rule).forEach(function (b) {
				radioState(b, (b.getAttribute("data-valid") === "1") === state.always);
			});
			rule.querySelector(".sbs-rule__dates").hidden = state.always;
			// A hidden required field would block saving with no message.
			f.dates.forEach(function (d) { d.required = !state.always; });
			var dateError = "";
			if (!state.always) {
				var a = parseDate(f.dates[0]);
				var b = parseDate(f.dates[1]);
				if (!f.dates[0].value || !f.dates[1].value) {
					dateError = t.datesMissing;
				} else if (a !== null && b !== null && b < a) {
					dateError = t.datesReversed;
				}
			}
			showNote(rule, "dates", dateError);
			showNote(rule, "paused", !state.always && !dateError);
			rule.classList.toggle("has-error", !!(error || dateError));
		}

		function drawCalendar(rule, state) {
			$$("[data-mode]", rule).forEach(function (b) {
				radioState(b, (b.getAttribute("data-mode") === "dates") === state.specific);
			});
			rule.querySelector(".sbs-rule__days").hidden = state.specific;
			rule.querySelector("[data-week-links]").hidden = state.specific;
			rule.querySelector(".sbs-rule__calendar").hidden = !state.specific;
			var list = rule.querySelector(".sbs-rule__chosen");
			list.hidden = !state.specific || !state.chosen.length;
			showNote(rule, "chosen", state.specific && !state.chosen.length);
			if (!state.specific) {
				return;
			}
			if (!rule.sbsMonth) {
				var next = state.chosen.slice().sort().filter(function (d) { return d >= config.today; })[0] || config.today;
				rule.sbsMonth = [+next.slice(0, 4), +next.slice(5, 7) - 1];
			}
			var year = rule.sbsMonth[0];
			var month = rule.sbsMonth[1];
			rule.querySelector(".sbs-rule__month strong").textContent = config.months[month][0] + " " + year;

			var grid = rule.querySelector(".sbs-rule__grid");
			var focused = grid.contains(document.activeElement) ? document.activeElement.getAttribute("data-date") : "";
			var total = new Date(year, month + 1, 0).getDate();
			grid.textContent = "";
			for (var d = 1; d <= total; d++) {
				var weekday = new Date(year, month, d).getDay();
				var ymd = year + "-" + ("0" + (month + 1)).slice(-2) + "-" + ("0" + d).slice(-2);
				var on = state.chosen.indexOf(ymd) > -1;
				var b = document.createElement("button");
				b.type = "button";
				b.className = "sbs-rule__date-button";
				b.textContent = d;
				b.setAttribute("data-date", ymd);
				b.setAttribute("aria-pressed", on);
				b.setAttribute("aria-label", dateText(ymd));
				b.disabled = !on && config.closedDays.indexOf(weekday) > -1;
				if (d === 1) {
					b.style.gridColumnStart = ((weekday - (config.days[0].key - 1) + 7) % 7) + 1;
				}
				if (ymd === config.today) {
					b.classList.add("is-today");
				}
				grid.appendChild(b);
				if (ymd === focused) {
					b.focus();
				}
			}

			list.textContent = "";
			state.chosen.slice().sort().forEach(function (ymd) {
				var chip = document.createElement("button");
				chip.type = "button";
				chip.className = "sbs-rule__chip";
				chip.textContent = dateText(ymd) + " ×";
				chip.setAttribute("data-remove-date", ymd);
				chip.setAttribute("aria-label", sprintf(t.removeDate, dateText(ymd)));
				list.appendChild(chip);
			});
		}

		function nameOf(items, id) {
			return (items.filter(function (item) { return item.id === id; })[0] || { name: t.goneItem }).name;
		}

		function fillPick(select, items, value, any) {
			select.textContent = "";
			[{ id: "0", name: any }].concat(items).forEach(function (item) {
				var o = document.createElement("option");
				o.value = item.id;
				o.textContent = item.name;
				select.appendChild(o);
			});
			select.value = value;
		}

		// The services this assistant does (none chosen means all of them).
		function ownServices() {
			var field = document.getElementById("_sln_attendant_services");
			return field ? $$("option", field).filter(function (o) { return o.selected; }).map(function (o) { return o.value.split("_").pop(); }) : [];
		}

		function drawService(rule, state) {
			var f = fields(rule);
			var service = f.service.value;
			var resource = f.resource ? f.resource.value : "0";
			rule.querySelector("[data-for-row]").hidden = !state.specific;
			if (!state.specific) {
				return;
			}
			if (f.resource) {
				var resources = config.resources.slice();
				if (resource !== "0" && !resources.some(function (r) { return r.id === resource; })) {
					resources.push({ id: resource, name: t.goneItem });
				}
				fillPick(rule.querySelector('[data-pick="resource"]'), resources, resource, t.anyResource);
				showNote(rule, "resource", resource !== "0" && service === "0");
			}
			var own = ownServices();
			var services = config.services.filter(function (s) {
				return s.id === service
					|| ((!own.length || own.indexOf(s.id) > -1) && (resource === "0" || s.resources.indexOf(resource) > -1));
			});
			if (service !== "0" && !services.some(function (s) { return s.id === service; })) {
				services.push({ id: service, name: t.goneItem });
			}
			fillPick(rule.querySelector('[data-pick="service"]'), services, service, t.anyService);
		}

		function pickFor(rule, select) {
			var f = fields(rule);
			var kind = select.getAttribute("data-pick");
			f[kind].value = select.value;
			if (kind === "resource" && select.value !== "0" && f.service.value !== "0") {
				var now = config.services.filter(function (s) { return s.id === f.service.value; })[0];
				if (!now || now.resources.indexOf(select.value) < 0) {
					f.service.value = "0";
				}
			}
			changed(f[kind]);
		}

		function radioState(b, on) {
			b.setAttribute("aria-checked", on);
			b.tabIndex = on ? 0 : -1;
		}

		// Numbers follow the order on screen, so there are never gaps.
		function drawList() {
			rules().forEach(function (rule, i) {
				rule.querySelector(".sbs-rule__number").textContent = sprintf(t.number, i + 1);
			});
			var states = rules().map(read);
			var yearly = states.filter(function (s) { return s.always; }).length;
			var usual = states.some(function (s) { return s.always && !s.specific; });
			var text = "";
			if (!states.length) {
				text = t.noRules;
			} else if (!usual) {
				text = t.onlyDates;
			} else if (yearly > 1) {
				text = t.manyRules;
			}
			note.hidden = !text;
			note.textContent = text;
		}

		function rules() {
			return $$(".sbs-rule", list);
		}

		function open(rule, on) {
			rules().forEach(function (r) {
				var show = on && r === rule;
				r.classList.toggle("is-open", show);
				r.querySelector(".sbs-rule__body").hidden = !show;
				r.querySelector(".sbs-rule__toggle").setAttribute("aria-expanded", show);
			});
		}

		/* ---- adding, copying, removing ---- */

		function create(after) {
			count++;
			var holder = document.createElement("div");
			holder.innerHTML = template.innerHTML.replace(/__new__/g, count);
			var rule = holder.querySelector(".sbs-rule");
			list.insertBefore(rule, after ? after.nextSibling : null);
			setup(rule);
			setupLock(rule);
			if (window.sln_initDatepickers && window.jQuery) {
				window.sln_initDatepickers(window.jQuery);
			}
			return rule;
		}

		// Free edition: js/calendar.js wires the PRO dialogs on page load only,
		// so rules added later need it done here.
		function setupLock(rule) {
			var dialog = rule.querySelector(".sbs-rule__locked dialog");
			if (!dialog) {
				return;
			}
			rule.querySelector(".sbs-rule__locked").addEventListener("click", function (e) {
				if (e.target.closest(".sln-profeature__open-button")) {
					e.preventDefault();
					dialog.showModal();
					dialog.classList.add("open");
				} else if (e.target === dialog || e.target.closest(".sln-profeature__close-button")) {
					e.preventDefault();
					dialog.close();
					dialog.classList.remove("open");
				}
			});
		}

		function finish(rule) {
			draw(rule);
			open(rule, true);
			changed(fields(rule).days[0]);
			rule.querySelector(".sbs-rule__toggle").focus();
		}

		function extras(rule) {
			return $$(".sbs-rule__body [name]", rule).filter(function (field) { return !field.closest(".sbs-rule__date"); });
		}

		function duplicate(rule) {
			var copy = create(rule);
			var a = fields(rule);
			var b = fields(copy);
			a.days.forEach(function (d, i) { b.days[i].checked = d.checked; });
			a.time.forEach(function (pair, i) {
				pair.forEach(function (field, e) {
					b.time[i][e].value = field.value;
					b.time[i][e].disabled = field.disabled;
				});
			});
			b.secondOff.checked = a.secondOff.checked;
			b.always.checked = a.always.checked;
			if (a.specific) {
				b.specific.checked = a.specific.checked;
				b.chosen.value = a.chosen.value;
			}
			a.dates.forEach(function (d, i) { b.dates[i].value = d.value; });
			["service", "resource"].forEach(function (kind) {
				if (a[kind]) {
					b[kind].value = a[kind].value;
				}
			});
			// Fields add-ons put in a shift or below the shifts, such as prices.
			var from = extras(rule);
			extras(copy).forEach(function (field, i) {
				if (from[i]) {
					field.value = from[i].value;
					field.checked = from[i].checked;
				}
			});
			if (rule.hasAttribute("data-fine")) {
				copy.setAttribute("data-fine", "");
			}
			finish(copy);
		}

		function remove(rule) {
			var bar = document.createElement("div");
			var text = document.createElement("span");
			var undo = document.createElement("button");
			bar.className = "sbs-rule-removed";
			text.textContent = sprintf(t.removed, rules().indexOf(rule) + 1, summary(read(rule)));
			text.setAttribute("role", "status");
			undo.type = "button";
			undo.className = "sbs-rule__link";
			undo.textContent = t.undo;
			bar.appendChild(text);
			bar.appendChild(undo);
			undo.addEventListener("click", function () {
				var wasOpen = rule.classList.contains("is-open");
				list.replaceChild(rule, bar);
				open(rule, wasOpen);
				changed(fields(rule).days[0]);
				rule.querySelector(".sbs-rule__toggle").focus();
			});
			// Announced while the field is still in the form; listeners wait
			// before they read it.
			changed(fields(rule).days[0]);
			list.replaceChild(bar, rule);
			drawList();
			undo.focus();
		}

		/* ---- hours ---- */

		// How far a handle can go without crossing the other end or shift.
		function limits(state, shift, edge) {
			var s = state.shifts[shift];
			var other = state.shifts[1 - shift];
			var lo = edge ? s[0] + STEP : 0;
			var hi = edge ? DAY : s[1] - STEP;
			if (other && !edge && shift === 1 && other[1] <= s[0]) {
				lo = other[1];
			}
			if (other && edge && shift === 0 && other[0] >= s[1]) {
				hi = other[0];
			}
			return [lo, hi];
		}

		function pickTime(rule, select) {
			var at = select.getAttribute("data-time").split("-");
			var shift = +at[0];
			var edge = +at[1];
			if (select.value === "more") {
				rule.setAttribute("data-fine", "");
				draw(rule);
				return;
			}
			var s = read(rule).shifts[shift];
			var min = +select.value;
			// Starting after the end moves the whole shift, as in a calendar.
			if (!edge && min >= s[1]) {
				var length = Math.max(s[1] - s[0], 15);
				setTime(rule, shift, 1, Math.min(min + length, DAY));
			}
			setTime(rule, shift, edge, min);
		}

		function moveHandle(rule, handle, min) {
			var at = handle.getAttribute("data-handle").split("-");
			var lim = limits(read(rule), +at[0], +at[1]);
			setTime(rule, +at[0], +at[1], Math.max(lim[0], Math.min(lim[1], min)));
		}

		function addBreak(rule) {
			var s = read(rule).shifts[0];
			var from = s[0] <= 720 && s[1] >= 900 ? 780 : Math.round((s[0] + s[1]) / 2 / 15) * 15 - 15;
			var to = from === 780 ? 840 : from + 30;
			setTime(rule, 1, 0, to);
			setTime(rule, 1, 1, s[1]);
			setTime(rule, 0, 1, from);
			setSecond(rule, true);
			rule.sbsBreak = true;
		}

		function addShift(rule) {
			var end = read(rule).shifts[0][1];
			var from = Math.min(end + 60, DAY - 60);
			setTime(rule, 1, 0, from);
			setTime(rule, 1, 1, Math.min(from + 240, DAY));
			setSecond(rule, true);
		}

		/* ---- one rule ---- */

		function setup(rule) {
			var ticks = rule.querySelector(".sbs-rule__ticks");
			[0, 360, 720, 1080, DAY].forEach(function (m) {
				var s = document.createElement("span");
				s.textContent = label(m);
				ticks.appendChild(s);
			});

			rule.addEventListener("click", function (e) {
				var b = e.target.closest("button");
				if (!b) {
					return;
				}
				var action = b.getAttribute("data-rule-action");
				if (b.classList.contains("sbs-rule__toggle")) {
					open(rule, !rule.classList.contains("is-open"));
				} else if (b.hasAttribute("data-toggle-day")) {
					var key = +b.getAttribute("data-toggle-day");
					var days = read(rule).days;
					setDays(rule, days.indexOf(key) > -1 ? days.filter(function (d) { return d !== key; }) : days.concat(key));
				} else if (b.hasAttribute("data-set-days")) {
					setDays(rule, b.getAttribute("data-set-days").split(",").map(Number));
				} else if (b.hasAttribute("data-valid") || b.hasAttribute("data-mode")) {
					choose(b);
				} else if (b.hasAttribute("data-month")) {
					var month = new Date(rule.sbsMonth[0], rule.sbsMonth[1] + +b.getAttribute("data-month"), 1);
					rule.sbsMonth = [month.getFullYear(), month.getMonth()];
					draw(rule);
				} else if (b.hasAttribute("data-date") || b.hasAttribute("data-remove-date")) {
					var date = b.getAttribute("data-date") || b.getAttribute("data-remove-date");
					var chosen = read(rule).chosen;
					var kept = chosen.filter(function (c) { return c !== date; });
					setChosen(rule, kept.length < chosen.length ? kept : chosen.concat(date));
					if (b.hasAttribute("data-remove-date")) {
						(rule.querySelector(".sbs-rule__chip") || rule.querySelector('[data-mode="dates"]')).focus();
					}
				} else if (action === "duplicate") {
					duplicate(rule);
				} else if (action === "remove") {
					remove(rule);
				} else if (action === "remove-shift") {
					// Taking back a break added just now gives the whole shift back.
					var end = read(rule).shifts[1][1];
					setSecond(rule, false);
					if (rule.sbsBreak) {
						setTime(rule, 0, 1, end);
						rule.sbsBreak = false;
					}
					rule.querySelector('[data-rule-action="add-shift"]').focus();
				} else if (action === "add-break" || action === "add-shift") {
					(action === "add-break" ? addBreak : addShift)(rule);
					rule.querySelector('[data-time="1-0"]').focus();
				}
			});

			function choose(b) {
				var f = fields(rule);
				var mode = b.getAttribute("data-mode");
				var box = mode ? f.specific : f.always;
				var on = mode ? mode === "dates" : b.getAttribute("data-valid") === "1";
				if (box.checked !== on) {
					if (mode && on) {
						// A period would silently cut the dates picked next.
						f.always.checked = true;
					}
					box.checked = on;
					changed(box);
				}
				b.focus();
			}

			$$("[data-time]", rule).forEach(function (select) {
				select.addEventListener("change", function (e) {
					// Only the posted fields announce changes.
					e.stopPropagation();
					pickTime(rule, select);
				});
			});
			$$("[data-pick]", rule).forEach(function (select) {
				select.addEventListener("change", function (e) {
					e.stopPropagation();
					pickFor(rule, select);
				});
				// The assistant's services can change after the list was drawn.
				select.addEventListener("focus", function () { drawService(rule, read(rule)); });
			});

			rule.addEventListener("keydown", function (e) {
				var radio = e.target.closest("[data-valid], [data-mode]");
				if (radio && /^Arrow/.test(e.key)) {
					e.preventDefault();
					choose(radio.nextElementSibling || radio.previousElementSibling);
					return;
				}
				var handle = e.target.closest(".sbs-rule__handle");
				if (!handle) {
					return;
				}
				var now = +handle.getAttribute("aria-valuenow");
				var to = {
					ArrowLeft: now - STEP, ArrowDown: now - STEP,
					ArrowRight: now + STEP, ArrowUp: now + STEP,
					PageDown: now - 60, PageUp: now + 60,
					Home: +handle.getAttribute("aria-valuemin"), End: +handle.getAttribute("aria-valuemax"),
				}[e.key];
				if (to !== undefined) {
					e.preventDefault();
					moveHandle(rule, handle, to);
				}
			});

			var track = rule.querySelector(".sbs-rule__track");
			$$(".sbs-rule__handle", rule).forEach(function (handle) {
				var offset = null;
				function at(e) {
					var box = track.getBoundingClientRect();
					return ((e.clientX - box.left) / box.width) * DAY;
				}
				handle.addEventListener("pointerdown", function (e) {
					e.preventDefault();
					handle.focus();
					handle.setPointerCapture(e.pointerId);
					offset = at(e) - +handle.getAttribute("aria-valuenow");
				});
				handle.addEventListener("pointermove", function (e) {
					if (offset !== null) {
						moveHandle(rule, handle, Math.round((at(e) - offset) / STEP) * STEP);
					}
				});
				["pointerup", "pointercancel"].forEach(function (type) {
					handle.addEventListener(type, function () { offset = null; });
				});
			});

			draw(rule);
		}

		rules().forEach(setup);
		drawList();

		function onChange(e) {
			var rule = e.target.closest && e.target.closest(".sbs-rule");
			if (rule && list.contains(rule)) {
				draw(rule);
			}
			drawList();
		}
		if (window.jQuery) {
			// The date picker only fires jQuery events.
			window.jQuery(list).on("change changeDate", onChange);
		} else {
			list.addEventListener("change", onChange);
		}

		// A cleared date blocks saving: show it even if its rule is closed.
		list.addEventListener("invalid", function (e) {
			var rule = e.target.closest(".sbs-rule");
			// Shops nest this section in a section of their own.
			for (var box = root.closest(".sln-box--haspanel, .sbs-part"); box; box = box.parentElement.closest(".sln-box--haspanel, .sbs-part")) {
				if (!box.classList.contains("sln-box--haspanel--open")) {
					box.querySelector(".sln-box__paneltitle, .sbs-part__toggle").click();
				}
			}
			if (rule) {
				open(rule, true);
			}
		}, true);

		root.querySelector(".sbs-rules__add").addEventListener("click", function () {
			var rule = create(null);
			setDays(rule, [1, 2, 3, 4, 5, 6, 7]);
			finish(rule);
		});
	}

	function start() {
		$$(".sbs-rules", document).forEach(init);
	}
	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", start);
	} else {
		start();
	}
})();
