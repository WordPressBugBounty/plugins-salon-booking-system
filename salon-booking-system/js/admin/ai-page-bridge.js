/**
 * AI panel ↔ admin page (settings, service, assistant edit pages).
 *
 * window.slnAiPage:
 *   collect()        page descriptor + the fields the merchant can see, for the model
 *                    (secret fields go without their value)
 *   key()            the page key the server uses (settings:tab:part, service:ID…)
 *   apply(changes)   fill the fields of an approved change and highlight them;
 *                    returns the labels of fields that were not found
 *   save()           press the page's own Save button
 *
 * Nothing here talks to the server: js/admin/ai-setup.js does.
 */
(function () {
	"use strict";

	var cfg = window.slnAiSetup || {};
	var page = cfg.page || null;
	if (!page) {
		return;
	}

	// Written by WordPress or by the page itself: never shown to the model.
	var IGNORE = /nonce|^_wp_|^_wpnonce|^action$|^originalaction$|^post_(author|type|status)$|^(hidden|cur|original|auto)_|^(active_post_lock|referredby|samplepermalink|post_password|visibility|save|publish|wp-preview|meta-box-order-nonce|closedpostboxesnonce|screen_options|post_ID|user_ID|comment_status|ping_status|mm|jj|aa|hh|mn|ss|sticky)$|__new__|^sbs-|^salon-settings/;
	// Rule editors (weekly hours, holidays) have their own AI tools.
	var RULE_EDITOR = /(availabilities|holidays)\]?\[/;
	var SECRET = /(secret|token|passw|pwd|api_?key|apikey|_key\b|_key_|key_id|private|signature|client_?id|account_?sid|account_?id|_account\b|account id|account sid|auth_?id|\bsid\b|_sid\b|sid_|merchant_?id|publishable|licen[cs]e|webhook|hash|salt|credential|app_?id|recaptcha_site|access_?code)/i;

	function form() {
		if (page.type === "settings") {
			return document.querySelector(".sbs-settings__form");
		}
		return document.getElementById("post");
	}

	function text(node) {
		return node ? (node.textContent || "").replace(/\s+/g, " ").trim() : "";
	}

	/** Title text without the subtitle <span>. */
	function ownText(node) {
		if (!node) {
			return "";
		}
		var out = "";
		node.childNodes.forEach(function (child) {
			if (child.nodeType === 3) {
				out += child.textContent;
			}
		});
		out = out.replace(/\s+/g, " ").trim();
		return out || text(node);
	}

	function isHiddenBox(box) {
		return box && window.getComputedStyle(box).display === "none";
	}

	function sectionOf(el) {
		var box = el.closest(".sbs-part");
		if (box) {
			return { box: box, name: text(box.querySelector(".sbs-part__title")) };
		}
		box = el.closest(".sln-box");
		if (box) {
			// Settings parts hide the boxes of the other parts.
			var top = box;
			while (top.parentElement && top.parentElement.closest(".sln-box")) {
				top = top.parentElement.closest(".sln-box");
			}
			return { box: top, name: ownText(top.querySelector(".sln-box-title")) };
		}
		box = el.closest(".postbox");
		if (box) {
			return { box: box, name: text(box.querySelector(".hndle, h2")) };
		}
		if (el.id === "title" || el.name === "post_title") {
			return { box: null, name: "" };
		}
		return { box: null, name: "" };
	}

	function labelOf(el) {
		if (el.name === "post_title") {
			return (cfg.i18n && cfg.i18n.nameLabel) || "Name";
		}
		var label = "";
		if (el.id) {
			var forLabel = document.querySelector('label[for="' + CSS.escape(el.id) + '"]');
			label = text(forLabel);
		}
		if (!label) {
			var wrap = el.closest(".sbs-set, .sln-checkbox, .sln-radiobox, .form-group, .sln-input, .sln-select, .sbs-field, .row");
			if (wrap) {
				label = text(wrap.querySelector("h6, label, .sbs-set__label, .sln-fake-label"));
			}
		}
		return label || el.getAttribute("aria-label") || el.getAttribute("placeholder") || "";
	}

	/** A choice of options: its question, not the first option's text. */
	function groupLabel(el, fallback) {
		var set = el.closest("fieldset");
		var legend = set ? set.querySelector("legend") : null;
		if (legend && text(legend)) {
			return text(legend);
		}
		var choice = el.closest(".sbs-choice, .sln-radiobox, .form-group");
		var head = choice ? choice.querySelector("h6, .sln-fake-label, .sbs-set__label") : null;
		return text(head) || fallback || el.name;
	}

	function helpOf(el) {
		var ids = (el.getAttribute("aria-describedby") || "").split(/\s+/);
		var out = [];
		ids.forEach(function (id) {
			var node = id ? document.getElementById(id) : null;
			if (node) {
				out.push(text(node));
			}
		});
		if (!out.length) {
			var wrap = el.closest(".sbs-set, .sln-checkbox, .form-group, .row");
			var help = wrap ? wrap.querySelector(".help-block, .sln-help, .sbs-set__help, p.description") : null;
			if (help) {
				out.push(text(help));
			}
		}
		return out.join(" ").slice(0, 160);
	}

	function lockOf(el) {
		if (el.closest("[inert]")) {
			return "manager";
		}
		if (el.closest(".sln-profeature--disabled")) {
			return "PRO";
		}
		if (el.disabled) {
			return "disabled";
		}
		if (el.readOnly) {
			return "read-only";
		}
		return "";
	}

	/** The element the merchant changes for a field name (reverse switches show the opposite). */
	function controls(name) {
		var f = form();
		if (!f) {
			return [];
		}
		var els = Array.prototype.slice.call(f.querySelectorAll('[name="' + CSS.escape(name) + '"]'));
		return els;
	}

	function reverseSwitchFor(hidden) {
		return hidden.id ? document.querySelector('[data-reverse="' + CSS.escape(hidden.id) + '"]') : null;
	}

	function describe(el, all) {
		var tag = el.tagName.toLowerCase();
		var type = tag === "select" ? "select" : tag === "textarea" ? "textarea" : (el.type || "text").toLowerCase();
		var field = { name: el.name };
		var ui = el;

		if (type === "hidden") {
			var sw = reverseSwitchFor(el);
			if (!sw) {
				return null;
			}
			ui = sw;
			field.type = "checkbox";
			field.value = sw.checked ? "1" : "0";
		} else if (type === "checkbox") {
			// Classic settings: a hidden 0 then the checkbox under the same name.
			var boxes = all.filter(function (x) {
				return x.type === "checkbox";
			});
			if (boxes.length > 1) {
				return null; // a list of choices: not supported here
			}
			field.type = "checkbox";
			field.value = el.checked ? "1" : "0";
		} else if (type === "radio") {
			var radios = all.filter(function (x) {
				return x.type === "radio";
			});
			field.type = "radio";
			field.options = radios.map(function (r) {
				var l = r.id ? document.querySelector('label[for="' + CSS.escape(r.id) + '"]') : null;
				var strong = l ? l.querySelector("strong") : null;
				return { value: r.value, label: text(strong) || labelOf(r) || r.value };
			});
			field.radioGroup = true;
			var on = radios.filter(function (r) {
				return r.checked;
			})[0];
			field.value = on ? on.value : "";
			ui = radios[0];
		} else if (type === "select") {
			if (el.multiple) {
				return null;
			}
			field.type = "select";
			field.options = Array.prototype.map.call(el.options, function (o) {
				return { value: o.value, label: text(o) || o.value };
			});
			field.value = el.value;
		} else if (["submit", "button", "reset", "image", "file", "password"].indexOf(type) >= 0) {
			return null;
		} else {
			field.type = type === "search" ? "text" : type;
			field.value = el.value;
			["min", "max", "step"].forEach(function (a) {
				if (el.getAttribute(a) !== null && el.getAttribute(a) !== "") {
					field[a] = el.getAttribute(a);
				}
			});
		}

		var section = sectionOf(ui);
		if (section.box && isHiddenBox(section.box)) {
			return null;
		}
		field.label = field.radioGroup ? groupLabel(ui, section.name) : labelOf(ui);
		field.help = field.radioGroup ? "" : helpOf(ui);
		delete field.radioGroup;
		field.section = section.name;
		field.locked = lockOf(ui);
		if (field.options && field.options.some(function (o) {
			return (o.value + o.label).indexOf("@") >= 0;
		})) {
			// A list of people (user accounts): the model never sees it.
			delete field.options;
			field.type = "text";
			field.value = field.value ? "set" : "";
			field.locked = "people list";
		}
		if (SECRET.test(field.name) || SECRET.test(field.label)) {
			field.secret = true;
			field.value = field.value ? "set" : "";
			delete field.options;
		}
		return field;
	}

	function collectFields() {
		var f = form();
		if (!f) {
			return [];
		}
		var groups = {};
		var order = [];
		Array.prototype.forEach.call(f.elements, function (el) {
			if (!el.name || IGNORE.test(el.name) || RULE_EDITOR.test(el.name) || /\[\]$/.test(el.name)) {
				return;
			}
			if (!groups[el.name]) {
				groups[el.name] = [];
				order.push(el.name);
			}
			groups[el.name].push(el);
		});
		var out = [];
		order.forEach(function (name) {
			var els = groups[name];
			var main =
				els.filter(function (x) {
					return x.type === "checkbox" || x.type === "radio";
				})[0] ||
				els.filter(function (x) {
					return x.type !== "hidden";
				})[0] ||
				els[0];
			var field = describe(main, els);
			if (field) {
				out.push(field);
			}
		});
		return out;
	}

	function openSection() {
		var open = document.querySelector(".sbs-part.sln-box--haspanel--open .sbs-part__title, .sln-box--haspanel--open > .sln-box-title");
		return open ? ownText(open) : "";
	}

	function postId() {
		var input = document.getElementById("post_ID");
		return input ? parseInt(input.value, 10) || 0 : page.post_id || 0;
	}

	function title() {
		if (page.type === "settings") {
			return text(document.querySelector(".sln-salon--admin__breadcrumbs span:last-child"));
		}
		var t = document.getElementById("title");
		return t ? t.value : "";
	}

	function key() {
		if (page.type === "settings") {
			return "settings:" + page.tab + ":" + (page.part || "");
		}
		return page.type + ":" + postId();
	}

	function collect() {
		return {
			type: page.type,
			tab: page.tab || "",
			part: page.part || "",
			post_id: postId(),
			shop: page.shop || "",
			title: title(),
			section: openSection(),
			dirty: document.body.classList.contains("sbs-has-changes"),
			fields: collectFields(),
		};
	}

	function fire(el) {
		el.dispatchEvent(new Event("input", { bubbles: true }));
		el.dispatchEvent(new Event("change", { bubbles: true }));
		if (window.jQuery) {
			window.jQuery(el).trigger("change");
		}
	}

	function reveal(el) {
		// Open the collapsed section so the merchant sees the filled field.
		var part = el.closest(".sbs-part");
		if (part && !part.classList.contains("sln-box--haspanel--open")) {
			var toggle = part.querySelector(".sbs-part__toggle");
			if (toggle) {
				toggle.click();
			}
		}
		var box = el.closest(".sln-box--haspanel");
		if (box && !box.classList.contains("sln-box--haspanel--open")) {
			var head = box.querySelector(".sln-box__paneltitle");
			if (head) {
				head.click();
			}
		}
		var wrap = el.closest(".sbs-set, .sln-checkbox, .form-group, .sln-switch, .row") || el;
		wrap.classList.add("sln-ai-filled");
		window.setTimeout(function () {
			wrap.classList.remove("sln-ai-filled");
		}, 6000);
		return wrap;
	}

	function setOne(change) {
		var els = controls(change.field);
		if (!els.length) {
			return false;
		}
		var value = String(change.after);
		var first = null;
		var radios = els.filter(function (x) {
			return x.type === "radio";
		});
		var box = els.filter(function (x) {
			return x.type === "checkbox";
		})[0];
		var hidden = els.filter(function (x) {
			return x.type === "hidden";
		})[0];
		var sw = hidden ? reverseSwitchFor(hidden) : null;

		if (radios.length) {
			radios.forEach(function (r) {
				r.checked = r.value === value;
				if (r.checked) {
					first = r;
				}
			});
		} else if (box) {
			box.checked = value === "1";
			first = box;
		} else if (sw) {
			sw.checked = value === "1";
			first = sw;
		} else {
			first = els.filter(function (x) {
				return x.type !== "hidden";
			})[0];
			if (!first) {
				return false;
			}
			if (first.tagName === "SELECT") {
				var ok = Array.prototype.some.call(first.options, function (o) {
					return o.value === value;
				});
				if (!ok) {
					return false;
				}
			}
			first.value = value;
		}
		if (!first) {
			return false;
		}
		fire(first);
		return reveal(first);
	}

	function apply(changes) {
		var missing = [];
		var firstWrap = null;
		(changes || []).forEach(function (change) {
			var wrap = setOne(change);
			if (!wrap) {
				missing.push(change.label || change.field);
			} else if (!firstWrap) {
				firstWrap = wrap;
			}
		});
		if (firstWrap && firstWrap.scrollIntoView) {
			firstWrap.scrollIntoView({ behavior: "smooth", block: "center" });
		}
		return missing;
	}

	function save() {
		var bar = document.querySelector(".sbs-save-bar__save");
		if (bar) {
			bar.click();
			return true;
		}
		var f = form();
		var submit = f ? f.querySelector(page.type === "settings" ? "#submit, [type=submit]" : "#publish") : null;
		if (submit) {
			submit.click();
			return true;
		}
		return false;
	}

	window.slnAiPage = {
		collect: collect,
		key: key,
		apply: apply,
		save: save,
	};
})();
