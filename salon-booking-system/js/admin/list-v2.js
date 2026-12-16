/**
 * Admin UI v2 list screens: a bar that appears when rows are selected,
 * with the most used bulk actions as buttons. Each button sets the
 * screen's own bulk-action select and presses its Apply button, so the
 * request is exactly the one WordPress would send.
 * Data: window.slnListV2 (InitScripts::enqueueAdminUiV2ListScript()).
 */
(function () {
	"use strict";

	var data = window.slnListV2 || {};
	var i18n = data.i18n || {};

	function init() {
		var table = document.querySelector(".wp-list-table");
		var select = document.getElementById("bulk-action-selector-top");
		var apply = document.getElementById("doaction");
		var nav = document.querySelector(".tablenav.top");
		if (!table || !select || !apply || !nav) {
			return;
		}

		var options = Array.prototype.filter.call(select.options, function (o) {
			return o.value !== "-1" && o.value !== "edit";
		});
		var quick = (data.quick || [])
			.map(function (value) {
				return options.filter(function (o) {
					return o.value === value;
				})[0];
			})
			.filter(Boolean);
		if (!quick.length) {
			quick = options.slice(0, 3);
		}

		var bar = document.createElement("div");
		bar.className = "sbs-bulk-bar";
		bar.setAttribute("role", "region");
		bar.setAttribute("aria-label", i18n.more || "");
		bar.hidden = true;

		var count = document.createElement("strong");
		count.className = "sbs-bulk-bar__count";
		count.setAttribute("aria-live", "polite");
		bar.appendChild(count);

		var prefix = (i18n.statusPrefix || "").trim();
		quick.forEach(function (option) {
			var b = document.createElement("button");
			b.type = "button";
			b.className = "sbs-bulk-bar__action";
			if ((data.danger || []).indexOf(option.value) !== -1) {
				b.className += " is-danger";
			}
			var label = option.textContent.trim();
			if (prefix && label.indexOf(prefix) === 0) {
				label = label.slice(prefix.length).trim();
			}
			b.textContent = label;
			b.title = option.textContent.trim();
			b.addEventListener("click", function () {
				select.value = option.value;
				select.dispatchEvent(new Event("change", { bubbles: true }));
				apply.click();
			});
			bar.appendChild(b);
		});

		if (options.length > quick.length) {
			var more = document.createElement("button");
			more.type = "button";
			more.className = "sbs-bulk-bar__link";
			more.textContent = i18n.more || "";
			more.addEventListener("click", function () {
				select.focus();
				if (typeof select.showPicker === "function") {
					try {
						select.showPicker();
					} catch (e) {
						// Not allowed in some browsers; the focus is enough.
					}
				}
			});
			bar.appendChild(more);
		}

		var clear = document.createElement("button");
		clear.type = "button";
		clear.className = "sbs-bulk-bar__link sbs-bulk-bar__clear";
		clear.textContent = i18n.clear || "";
		clear.addEventListener("click", function () {
			table.querySelectorAll(".check-column input[type=checkbox]").forEach(function (cb) {
				cb.checked = false;
			});
			select.value = "-1";
			update();
		});
		bar.appendChild(clear);

		nav.parentNode.insertBefore(bar, nav.nextSibling);

		function update() {
			var n = table.querySelectorAll("tbody .check-column input[type=checkbox]:checked").length;
			bar.hidden = n === 0;
			if (n) {
				count.textContent = (n === 1 ? i18n.selectedOne : i18n.selectedMany).replace("%d", n);
			}
		}

		// Row clicks, select-all and shift-click all end in change events;
		// WordPress's select-all sets .checked without one, hence click too.
		table.addEventListener("change", update);
		table.addEventListener("click", function () {
			window.setTimeout(update, 0);
		});
		update();
	}

	/**
	 * Bookings: Confirm / Decline next to a pending status badge
	 * (SLN_Admin_BookingsOverview::quickConfirm()). Uses the same
	 * setBookingStatus request as the classic Quick approval icons.
	 */
	function initQuickConfirm() {
		var table = document.querySelector(".wp-list-table");
		if (!table) {
			return;
		}

		table.addEventListener("click", function (e) {
			var btn = e.target.closest(".sbs-quick__btn[data-status]");
			if (!btn) {
				return;
			}
			e.preventDefault();
			var box = btn.closest(".sbs-quick");
			var isDecline = btn.classList.contains("sbs-quick__btn--decline");
			if (isDecline && !window.confirm(i18n.declineConfirm)) {
				return;
			}

			var buttons = box.querySelectorAll("button");
			Array.prototype.forEach.call(buttons, function (b) {
				b.disabled = true;
			});
			box.setAttribute("aria-busy", "true");
			btn.classList.add("is-busy");

			var body = new URLSearchParams();
			body.append("action", "salon");
			body.append("method", "setBookingStatus");
			body.append("status", btn.getAttribute("data-status"));
			body.append("booking_id", box.getAttribute("data-booking-id"));
			body.append("security", data.nonce || "");

			function fail(message) {
				Array.prototype.forEach.call(buttons, function (b) {
					b.disabled = false;
				});
				box.removeAttribute("aria-busy");
				btn.classList.remove("is-busy");
				window.alert(message || i18n.quickError);
			}

			fetch(data.ajaxUrl || window.ajaxurl, {
				method: "POST",
				credentials: "same-origin",
				body: body,
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (res) {
					if (res && res.errors && res.errors.length) {
						fail(res.errors.join("\n"));
						return;
					}
					if (!res || !res.success) {
						fail();
						return;
					}
					var cell = box.closest("td");
					// The response badge is built server-side by badge().
					cell.innerHTML = res.status;
					var row = cell.closest("tr");
					if (row) {
						row.classList.add("sbs-row-updated");
					}
					updatePendingKpi();
				})
				.catch(function () {
					fail();
				});
		});
	}

	function updatePendingKpi() {
		var kpi = document.querySelector(".sbs-kpi--wait .sbs-kpi__value");
		if (!kpi || !kpi.firstChild || kpi.firstChild.nodeType !== 3) {
			return;
		}
		var n = parseInt(kpi.firstChild.nodeValue.replace(/\D+/g, ""), 10);
		if (!isNaN(n) && n > 0) {
			kpi.firstChild.nodeValue = String(n - 1) + " ";
		}
	}

	/**
	 * Services and assistants: the list filters while you type. Every row
	 * is already on the page (they are ordered by dragging), so this needs
	 * no request. When the screen is paged, Enter still runs WordPress's
	 * own search across all pages.
	 * Data: slnListV2.instantSearch (InitScripts::enqueueAdminUiV2ListScript()).
	 */
	function initInstantSearch() {
		var cfg = data.instantSearch;
		var input = document.getElementById("post-search-input");
		var tbody = document.getElementById("the-list");
		var table = tbody && tbody.closest(".wp-list-table");
		if (!cfg || !input || !tbody || !table) {
			return;
		}
		var t = cfg.i18n || {};
		var rows = Array.prototype.filter.call(tbody.rows, function (tr) {
			return tr.id && tr.id.indexOf("post-") === 0;
		});
		if (!rows.length) {
			return;
		}
		// "186 items" above the table: more than the rows here means the list is paged.
		var num = document.querySelector(".tablenav.top .displaying-num");
		var total = num ? parseInt(num.textContent.replace(/\D+/g, ""), 10) || rows.length : rows.length;
		var wholeList = rows.length >= total;

		function norm(text) {
			return String(text || "")
				.normalize("NFD")
				.replace(/[\u0300-\u036f]/g, "")
				.toLowerCase()
				.replace(/\s+/g, " ")
				.trim();
		}

		// Only what the merchant reads in the row: not the hidden quick-edit data or the row actions.
		var haystack = rows.map(function (tr) {
			var parts = [];
			(cfg.columns || []).forEach(function (sel) {
				tr.querySelectorAll(sel).forEach(function (el) {
					parts.push(el.textContent);
				});
			});
			return norm(parts.join(" "));
		});

		var form = input.form;
		var box = input.closest(".search-box");
		input.setAttribute("placeholder", t.placeholder || "");
		input.setAttribute("autocomplete", "off");
		input.setAttribute("aria-controls", "the-list");
		input.setAttribute("aria-keyshortcuts", "/");

		// The count replaces "186 items" while filtering; screen readers hear it through the status.
		var status = document.createElement("span");
		status.className = "screen-reader-text";
		status.setAttribute("role", "status");
		status.setAttribute("aria-live", "polite");
		if (box) {
			box.classList.add("sbs-instant-search");
			box.appendChild(status);
		}
		var nums = Array.prototype.map.call(document.querySelectorAll(".tablenav .displaying-num"), function (el) {
			return { el: el, text: el.textContent };
		});
		function showCount(msg) {
			nums.forEach(function (n) {
				n.el.textContent = msg || n.text;
				n.el.classList.toggle("is-filtered", !!msg);
			});
		}

		var cols = table.querySelectorAll("thead tr > *").length || 1;
		var empty = document.createElement("tr");
		empty.className = "sbs-instant-search__empty no-items";
		empty.hidden = true;
		var emptyCell = document.createElement("td");
		emptyCell.colSpan = cols;
		var emptyText = document.createElement("span");
		var emptyClear = document.createElement("button");
		emptyClear.type = "button";
		emptyClear.className = "button-link sbs-instant-search__clear";
		emptyClear.textContent = t.clear || "";
		emptyCell.appendChild(emptyText);
		emptyCell.appendChild(document.createTextNode(" "));
		emptyCell.appendChild(emptyClear);
		empty.appendChild(emptyCell);
		tbody.appendChild(empty);

		var $ = window.jQuery;
		function setSortable(on) {
			table.classList.toggle("is-filtered", !on);
			if ($ && $(tbody).hasClass("ui-sortable")) {
				try {
					$(tbody).sortable(on ? "enable" : "disable");
				} catch (e) {
					// Not bound on this screen.
				}
			}
		}

		// Bulk actions must never reach a row the merchant cannot see.
		function uncheckHidden() {
			var changed = false;
			rows.forEach(function (tr) {
				var cb = tr.querySelector(".check-column input[type=checkbox]");
				if (tr.hidden && cb && cb.checked) {
					cb.checked = false;
					changed = true;
				}
			});
			if (changed) {
				table.dispatchEvent(new Event("change", { bubbles: true }));
			}
		}

		function apply() {
			var q = norm(input.value);
			var words = q ? q.split(" ") : [];
			var shown = 0;
			rows.forEach(function (tr, i) {
				var hit = words.every(function (w) {
					return haystack[i].indexOf(w) !== -1;
				});
				tr.hidden = !hit;
				if (hit) {
					shown++;
				}
			});
			var filtering = words.length > 0;
			// Rows hidden during a resize were measured at 0.
			balancePrimary();
			setSortable(!filtering);
			uncheckHidden();
			empty.hidden = !(filtering && shown === 0);
			if (filtering && shown === 0) {
				emptyText.textContent = (t.none || "").replace("%s", input.value.trim());
			}
			if (!filtering) {
				status.textContent = "";
				showCount("");
			} else {
				var msg = (t.count || "").replace("%1$d", shown).replace("%2$d", rows.length);
				if (!wholeList) {
					msg += " · " + (t.pageOnly || "");
				}
				showCount(msg);
				status.textContent = msg;
			}
		}

		var timer = null;
		input.addEventListener("input", function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(apply, 60);
		});
		// The clear (x) of a search field sends "search" without "input" in some browsers.
		input.addEventListener("search", apply);

		function clear() {
			input.value = "";
			apply();
			input.focus();
		}
		emptyClear.addEventListener("click", clear);

		input.addEventListener("keydown", function (e) {
			if (e.key === "Escape" && input.value) {
				e.preventDefault();
				clear();
			}
			// All rows are here: Enter keeps the filter instead of reloading the page.
			if (e.key === "Enter" && wholeList) {
				e.preventDefault();
				window.clearTimeout(timer);
				apply();
			}
		});
		if (form && wholeList) {
			form.addEventListener("submit", function (e) {
				if (e.submitter && e.submitter.id === "search-submit") {
					e.preventDefault();
					apply();
				}
			});
		}

		// "/" jumps to the search field, unless the merchant is typing somewhere.
		document.addEventListener("keydown", function (e) {
			if (e.key !== "/" || e.ctrlKey || e.metaKey || e.altKey) {
				return;
			}
			var el = document.activeElement;
			if (el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName))) {
				return;
			}
			e.preventDefault();
			input.focus();
			input.select();
		});

		// WordPress's "select all" ticks hidden rows too.
		table.addEventListener("click", function (e) {
			if (e.target && e.target.closest("thead .check-column, tfoot .check-column")) {
				window.setTimeout(uncheckHidden, 0);
			}
		});

		if (input.value) {
			apply();
		}
	}

	/**
	 * Bookings: too many rows for the page, so the server searches. The list
	 * reloads by itself a moment after typing stops, or when a filter
	 * changes, with the same query the Search and Filter buttons send; the
	 * address follows, so Back and shared links keep working.
	 * Data: slnListV2.liveSearch (InitScripts::enqueueAdminUiV2ListScript()).
	 */
	function initLiveSearch() {
		var cfg = data.liveSearch;
		var form = document.getElementById("posts-filter");
		var input = document.getElementById("post-search-input");
		var table = form && form.querySelector(".wp-list-table");
		if (!cfg || !form || !input || !table || !window.fetch || !window.DOMParser) {
			return;
		}
		var t = cfg.i18n || {};
		var minChars = parseInt(cfg.minChars, 10) || 2;
		var box = input.closest(".search-box");
		input.setAttribute("placeholder", t.placeholder || "");
		input.setAttribute("autocomplete", "off");
		input.setAttribute("aria-controls", "the-list");
		input.setAttribute("aria-keyshortcuts", "/");
		if (box) {
			box.classList.add("sbs-instant-search");
		}
		var status = document.createElement("span");
		status.className = "screen-reader-text";
		status.setAttribute("role", "status");
		status.setAttribute("aria-live", "polite");
		(box || form).appendChild(status);

		// Bulk-action fields and the page number never belong in a search.
		var skip = ["action", "action2", "bulk_action", "post[]", "_wpnonce", "_wp_http_referer", "paged", "filter_action"];

		function queryUrl() {
			var params = new URLSearchParams(new FormData(form));
			skip.forEach(function (k) {
				params.delete(k);
			});
			var current = new URLSearchParams(window.location.search);
			["orderby", "order"].forEach(function (k) {
				if (current.get(k)) {
					params.set(k, current.get(k));
				}
			});
			// Two post_status fields (the views and the filter): the last one wins, as on submit.
			var statuses = params.getAll("post_status");
			if (statuses.length > 1) {
				params.set("post_status", statuses[statuses.length - 1]);
			}
			Array.from(params.keys()).forEach(function (k) {
				if (params.get(k) === "" || params.get(k) === "0" && k === "m") {
					params.delete(k);
				}
			});
			return window.location.pathname + "?" + params.toString();
		}

		var controller = null;
		var lastUrl = queryUrl();

		function swap(doc, selector) {
			var fresh = doc.querySelectorAll(selector);
			var old = document.querySelectorAll(selector);
			Array.prototype.forEach.call(old, function (el, i) {
				if (fresh[i]) {
					el.replaceWith(document.importNode(fresh[i], true));
				}
			});
		}

		function load(force) {
			var url = queryUrl();
			if (!force && url === lastUrl) {
				return;
			}
			lastUrl = url;
			if (controller) {
				controller.abort();
			}
			controller = window.AbortController ? new AbortController() : null;
			table.setAttribute("aria-busy", "true");
			table.classList.add("is-loading");
			fetch(url, { credentials: "same-origin", signal: controller ? controller.signal : undefined })
				.then(function (r) {
					if (!r.ok) {
						throw new Error(String(r.status));
					}
					return r.text();
				})
				.then(function (html) {
					var doc = new DOMParser().parseFromString(html, "text/html");
					if (!doc.getElementById("the-list")) {
						throw new Error("list");
					}
					swap(doc, "#the-list");
					swap(doc, ".tablenav .tablenav-pages");
					balancePrimary();
					table.removeAttribute("aria-busy");
					table.classList.remove("is-loading");
					window.history.replaceState(null, "", url);
					var num = document.querySelector(".tablenav.top .displaying-num");
					status.textContent = num ? num.textContent : "";
					// The bulk bar and the "select all" box follow the new rows.
					table.querySelectorAll("thead .check-column input, tfoot .check-column input").forEach(function (cb) {
						cb.checked = false;
					});
					table.dispatchEvent(new Event("change", { bubbles: true }));
				})
				.catch(function (e) {
					if (e && e.name === "AbortError") {
						return;
					}
					// Anything unexpected: the plain page load always works.
					window.location.href = url;
				});
		}

		var timer = null;
		function schedule() {
			window.clearTimeout(timer);
			var q = input.value.trim();
			if (q.length > 0 && q.length < minChars) {
				return;
			}
			timer = window.setTimeout(function () {
				load(false);
			}, parseInt(cfg.delay, 10) || 350);
		}
		input.addEventListener("input", schedule);
		input.addEventListener("search", schedule);
		input.addEventListener("keydown", function (e) {
			if (e.key === "Escape" && input.value) {
				e.preventDefault();
				input.value = "";
				window.clearTimeout(timer);
				load(false);
			}
		});

		// Search and Filter buttons and Enter: same request, without leaving the page.
		form.addEventListener("submit", function (e) {
			var by = e.submitter;
			if (by && (by.id === "doaction" || by.id === "doaction2" || by.name === "bulk_action")) {
				return;
			}
			if (by && by.id !== "search-submit" && by.id !== "post-query-submit") {
				return;
			}
			if (!by && document.activeElement !== input) {
				return;
			}
			e.preventDefault();
			window.clearTimeout(timer);
			load(true);
		});

		// Filters apply as soon as they change (jQuery-driven selects included).
		var filters = form.querySelector(".tablenav.top .actions:not(.bulkactions)");
		function onFilter(e) {
			if (e.target && /^(SELECT|INPUT)$/.test(e.target.tagName) && e.target.name && skip.indexOf(e.target.name) === -1) {
				load(false);
			}
		}
		if (filters) {
			filters.addEventListener("change", onFilter);
			if (window.jQuery) {
				window.jQuery(filters).on("change", "select", function (e) {
					if (!e.originalEvent) {
						onFilter(e);
					}
				});
			}
		}

		document.addEventListener("keydown", function (e) {
			if (e.key !== "/" || e.ctrlKey || e.metaKey || e.altKey) {
				return;
			}
			var el = document.activeElement;
			if (el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName))) {
				return;
			}
			e.preventDefault();
			input.focus();
			input.select();
		});
	}

	// Bookings: a box around the table so only the table scrolls sideways on narrow screens.
	function wrapTable() {
		if (!document.body.classList.contains("post-type-sln_booking")) {
			return;
		}
		var table = document.querySelector("#posts-filter > .wp-list-table");
		if (!table) {
			return;
		}
		var wrap = document.createElement("div");
		wrap.className = "sbs-table-scroll";
		table.parentNode.insertBefore(wrap, table);
		wrap.appendChild(table);
	}

	/**
	 * The hidden "Edit | Trash | View" line under a title takes room, so the
	 * title sat above the checkbox. Each row gets the same room above the
	 * title (--sbs-actions-h, used by the CSS from WordPress's desktop width
	 * up), which centres the title on the row. Actions laid out on top of the
	 * cell (bookings, customers) are left alone.
	 */
	function balancePrimary() {
		var cells = document.querySelectorAll(".wp-list-table tbody .column-primary.has-row-actions");
		Array.prototype.forEach.call(cells, function (cell) {
			var actions = cell.querySelector(".row-actions");
			var h = 0;
			if (cell.offsetParent === null) {
				return;
			}
			if (actions && window.getComputedStyle(actions).position !== "absolute") {
				h = actions.offsetHeight;
			}
			cell.style.setProperty("--sbs-actions-h", h + "px");
		});
	}
	function start() {
		wrapTable();
		balancePrimary();
		var resizeTimer = null;
		window.addEventListener("resize", function () {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(balancePrimary, 150);
		});
		init();
		initQuickConfirm();
		initInstantSearch();
		initLiveSearch();
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", start);
	} else {
		start();
	}
})();
