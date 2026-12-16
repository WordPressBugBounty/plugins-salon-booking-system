/**
 * Admin UI v2 welcome card and guided tour (SLN_Admin_V2Welcome).
 *
 * The card comes as a <template> in the footer and is moved under the page
 * title. The tour runs on Settings (steps 1-3) and on the Bookings list (the
 * last step); ?sln_tour=N in the URL says where to start.
 */
(function () {
	"use strict";

	var cfg = window.slnV2Welcome;
	if (!cfg || !document.body.classList.contains("sbs-ui-v2")) {
		return;
	}
	var t = cfg.i18n;
	var KEY_TOTAL = "sbsTourTotal";

	function send(op) {
		var body = new FormData();
		body.append("action", "sln_v2_welcome");
		body.append("nonce", cfg.nonce);
		body.append("op", op);
		return fetch(cfg.ajax, { method: "POST", credentials: "same-origin", body: body }).catch(function () {});
	}

	function el(tag, cls, text) {
		var node = document.createElement(tag);
		if (cls) {
			node.className = cls;
		}
		if (text) {
			node.textContent = text;
		}
		return node;
	}

	/* ---------- Card ---------- */

	function placeCard() {
		var tpl = document.getElementById("sbs-welcome-template");
		if (!tpl || !tpl.content) {
			return;
		}
		var card = tpl.content.firstElementChild.cloneNode(true);
		var title = document.querySelector("#wpbody-content .sln-salon--admin__breadcrumbs");
		var headerEnd = document.querySelector("#wpbody-content .wp-header-end");
		if (title) {
			title.parentNode.insertBefore(card, title.nextSibling);
		} else if (headerEnd) {
			headerEnd.parentNode.insertBefore(card, headerEnd.nextSibling);
		} else {
			var body = document.getElementById("wpbody-content");
			if (!body) {
				return;
			}
			var after = null;
			Array.prototype.forEach.call(body.children, function (child) {
				if (child.id === "screen-meta" || child.id === "screen-meta-links") {
					after = child;
				}
			});
			card.classList.add("sbs-welcome--top");
			body.insertBefore(card, after ? after.nextSibling : body.firstChild);
		}

		card.addEventListener("click", function (e) {
			var close = e.target.closest("[data-welcome-close]");
			var tour = e.target.closest("[data-welcome-tour]");
			if (close) {
				send("close");
				card.remove();
			} else if (tour) {
				tour.disabled = true;
				sessionStorage.removeItem(KEY_TOTAL);
				send("tour_start").then(function () {
					window.location.href = cfg.tourUrl;
				});
			}
		});
	}

	/* ---------- Tour ---------- */

	var tour = null;

	function stepsFor(start) {
		var body = document.body.classList;
		if (start === 4 && body.contains("post-type-sln_booking")) {
			return [{
				n: 4,
				target: function () {
					var input = document.getElementById("post-search-input");
					return input ? input.closest(".search-box") || input : null;
				},
				title: t.searchTitle,
				text: t.searchText,
				last: true,
			}];
		}
		if (start < 4 && body.contains("salon_page_salon-settings")) {
			var fab = document.getElementById("sln-ai-calendar-fab");
			var hasAi = !!(fab && fab.offsetParent);
			sessionStorage.setItem(KEY_TOTAL, hasAi ? "4" : "3");
			var steps = [{
				n: 1,
				target: function () {
					// A closed section: it shows its summary line and fits on screen.
					var boxes = document.querySelectorAll("#sln-salon--admin .sln-box--haspanel, #sln-salon--admin .sbs-part");
					var first = null;
					for (var i = 0; i < boxes.length; i++) {
						if (!boxes[i].offsetParent) {
							continue;
						}
						first = first || boxes[i];
						if (!boxes[i].classList.contains("sln-box--haspanel--open") && !boxes[i].classList.contains("sbs-part--open")) {
							return boxes[i];
						}
					}
					return first ? first.querySelector(".sln-box__paneltitle, .sbs-part__head") || first : null;
				},
				title: t.sectionsTitle,
				text: t.sectionsText,
			}, {
				n: 2,
				bar: true,
				title: t.saveTitle,
				text: t.saveText,
			}];
			if (hasAi) {
				steps.push({
					n: 3,
					target: function () { return document.getElementById("sln-ai-calendar-fab"); },
					round: true,
					title: t.aiTitle,
					text: t.aiText,
				});
			}
			return steps.filter(function (s) { return s.n >= start; });
		}
		return [];
	}

	function startTour(start) {
		var steps = stepsFor(start);
		if (!steps.length) {
			return;
		}
		var total = parseInt(sessionStorage.getItem(KEY_TOTAL) || "4", 10);
		tour = { steps: steps, index: 0, total: total };
		tour.spot = el("div", "sbs-tour-spot");
		tour.spot.setAttribute("aria-hidden", "true");
		tour.box = el("div", "sbs-tour");
		tour.box.setAttribute("role", "dialog");
		tour.box.setAttribute("aria-labelledby", "sbs-tour-title");
		tour.box.setAttribute("aria-describedby", "sbs-tour-text");
		document.body.appendChild(tour.spot);
		document.body.appendChild(tour.box);
		window.addEventListener("resize", position);
		window.addEventListener("scroll", position, true);
		document.addEventListener("keydown", onKey);
		show();
	}

	function onKey(e) {
		if (e.key === "Escape") {
			finish();
		}
	}

	function show() {
		var step = tour.steps[tour.index];
		var box = tour.box;
		box.innerHTML = "";
		tour.target = step.target ? step.target() : null;

		box.appendChild(el("span", "sbs-tour__arrow"));
		box.appendChild(el("p", "sbs-tour__step", t.step.replace("%1$d", step.n > tour.total ? tour.total : step.n).replace("%2$d", tour.total)));
		var title = el("h3", "sbs-tour__title", step.title);
		title.id = "sbs-tour-title";
		box.appendChild(title);
		var text = el("p", "sbs-tour__text", step.text);
		text.id = "sbs-tour-text";
		box.appendChild(text);

		var foot = el("div", "sbs-tour__foot");
		var current = Math.min(step.n, tour.total);
		for (var i = 1; i <= tour.total; i++) {
			foot.appendChild(el("span", "sbs-tour__dot" + (i === current ? " is-current" : "")));
		}
		var last = step.last;
		if (!last) {
			var skip = el("button", "sbs-tour__skip", t.skip);
			skip.type = "button";
			skip.addEventListener("click", finish);
			foot.appendChild(skip);
		}
		var next = el("button", "sbs-tour__next", last ? t.done : t.next);
		next.type = "button";
		if (last) {
			next.style.marginLeft = "auto";
		}
		next.addEventListener("click", advance);
		foot.appendChild(next);
		box.appendChild(foot);

		if (tour.bar) {
			tour.bar.remove();
			tour.bar = null;
		}
		if (step.bar) {
			tour.bar = el("div", "sbs-tour-bar");
			tour.bar.setAttribute("aria-hidden", "true");
			tour.bar.appendChild(el("span", "sbs-tour-bar__dot"));
			tour.bar.appendChild(el("span", "sbs-tour-bar__text", t.saveBar));
			tour.bar.appendChild(el("span", "sbs-tour-bar__btn", t.saveDiscard));
			tour.bar.appendChild(el("span", "sbs-tour-bar__btn sbs-tour-bar__btn--save", t.saveSave));
			document.body.appendChild(tour.bar);
		}

		if (tour.target && !step.round) {
			tour.target.scrollIntoView({ block: "center" });
		}
		position();
		next.focus({ preventScroll: true });
	}

	function position() {
		if (!tour) {
			return;
		}
		var step = tour.steps[tour.index];
		var box = tour.box;
		var arrow = box.querySelector(".sbs-tour__arrow");
		var vw = document.documentElement.clientWidth;
		var vh = window.innerHeight;
		var bw = box.offsetWidth;
		var bh = box.offsetHeight;
		var gap = 18;
		var anchor;

		if (tour.target) {
			var r = tour.target.getBoundingClientRect();
			tour.spot.className = "sbs-tour-spot";
			tour.spot.style.top = r.top + "px";
			tour.spot.style.left = r.left + "px";
			tour.spot.style.width = r.width + "px";
			tour.spot.style.height = r.height + "px";
			tour.spot.style.borderRadius = step.round ? "999px" : "";
			anchor = r;
		} else {
			tour.spot.className = "sbs-tour-spot sbs-tour-spot--none";
			tour.spot.removeAttribute("style");
			anchor = tour.bar ? tour.bar.getBoundingClientRect() : { top: vh / 2, bottom: vh / 2, left: vw / 2, right: vw / 2, width: 0 };
		}

		var below = anchor.bottom + gap + bh <= vh - 8;
		var above = anchor.top - gap - bh >= 8;
		var top;
		var arrowTop = null;
		var arrowBottom = null;
		if (below && !tour.bar) {
			top = anchor.bottom + gap;
			arrowTop = -8;
		} else if (above) {
			top = anchor.top - gap - bh;
			arrowBottom = -8;
		} else {
			top = Math.max(8, Math.min(vh - bh - 8, anchor.top));
		}
		var centre = anchor.left + anchor.width / 2;
		var left = Math.max(12, Math.min(vw - bw - 12, step.round ? anchor.right - bw : anchor.left));
		box.style.top = top + "px";
		box.style.left = left + "px";

		arrow.style.display = arrowTop === null && arrowBottom === null ? "none" : "";
		arrow.style.top = arrowTop === null ? "" : arrowTop + "px";
		arrow.style.bottom = arrowBottom === null ? "" : arrowBottom + "px";
		arrow.style.left = Math.max(16, Math.min(bw - 32, centre - left - 8)) + "px";
	}

	function advance() {
		var step = tour.steps[tour.index];
		if (step.last) {
			finish();
			return;
		}
		if (tour.index + 1 < tour.steps.length) {
			tour.index++;
			show();
			return;
		}
		// Settings steps done: the last one is on the Bookings list.
		window.location.href = cfg.bookingsUrl;
	}

	function finish() {
		send("tour_done");
		sessionStorage.removeItem(KEY_TOTAL);
		window.removeEventListener("resize", position);
		window.removeEventListener("scroll", position, true);
		document.removeEventListener("keydown", onKey);
		[tour.spot, tour.box, tour.bar].forEach(function (node) {
			if (node) {
				node.remove();
			}
		});
		tour = null;
		document.querySelectorAll("#adminmenu .sbs-menu-new, #adminmenu .sbs-menu-dot").forEach(function (node) {
			node.remove();
		});
		var url = new URL(window.location.href);
		if (url.searchParams.has("sln_tour")) {
			url.searchParams.delete("sln_tour");
			window.history.replaceState(null, "", url.toString());
		}
	}

	function init() {
		placeCard();
		var start = parseInt(new URL(window.location.href).searchParams.get("sln_tour") || "0", 10);
		if (start) {
			// Let the page finish its own layout (sections, AI button) first.
			window.setTimeout(function () { startTour(start); }, 300);
		}
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", init);
	} else {
		init();
	}
})();
