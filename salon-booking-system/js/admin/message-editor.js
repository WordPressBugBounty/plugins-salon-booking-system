/**
 * Text people read, with buttons that add a detail and a live preview (admin UI v2).
 * Markup: SLN_Admin_SettingsSection::message(); also used by followups-settings.js.
 */
(function () {
	"use strict";

	// What the preview shows of a text with HTML; everything else is shown as text only.
	var ALLOWED = ["STRONG", "B", "EM", "I", "U", "BR", "P", "UL", "OL", "LI", "A", "SPAN", "DIV"];

	function one(selector, from) {
		return from.querySelector(selector);
	}

	function copy(from, to) {
		Array.prototype.forEach.call(from.childNodes, function (node) {
			if (node.nodeType === 3) {
				to.appendChild(document.createTextNode(node.nodeValue));
			} else if (node.nodeType === 1 && node.tagName !== "SCRIPT" && node.tagName !== "STYLE") {
				// Without attributes: links can't be followed and nothing runs.
				var into = ALLOWED.indexOf(node.tagName) < 0 ? to : to.appendChild(document.createElement(node.tagName));
				copy(node, into);
			}
		});
	}

	/**
	 * @param {Element} box   holds [data-text], [data-preview] and the buttons; its data-example
	 *                        has the value of each detail
	 * @param {string}  count text of the counter, when there is one
	 */
	window.slnMessageEditor = function (box, count) {
		var input = one("[data-text]", box);
		var subject = one("[data-subject]", box);
		var counter = one("[data-count]", box);
		var example = JSON.parse(box.getAttribute("data-example"));

		function raw(from) {
			if (from.value.trim()) {
				return from.value;
			}
			return from.getAttribute(from.hasAttribute("data-empty") ? "data-empty" : "data-standard");
		}
		function fill(from) {
			var text = raw(from);
			Object.keys(example).forEach(function (tag) {
				text = text.split(tag).join(example[tag]);
			});
			return text.trim();
		}
		function preview() {
			var place = one("[data-preview]", box);
			place.textContent = "";
			if (box.hasAttribute("data-html")) {
				var text = fill(input);
				// Same rule as SLN_Func::textWithBreaks().
				place.style.whiteSpace = /<(br|p|div|ul|ol|li|table)\b/i.test(text) ? "normal" : "";
				copy(new DOMParser().parseFromString(text, "text/html").body, place);
			} else {
				place.textContent = fill(input);
			}
			place.classList.toggle("is-empty", input.hasAttribute("data-empty") && !input.value.trim());
			if (subject) {
				one("[data-preview-subject]", box).textContent = fill(subject);
			}
			if (counter) {
				counter.textContent = (counter.getAttribute("data-count") || count).replace("%1$d", input.value.length).replace("%2$d", input.maxLength);
			}
			box.querySelectorAll("[data-needs]").forEach(function (note) {
				note.hidden = raw(input).indexOf(note.getAttribute("data-needs")) < 0;
			});
		}
		function changed(which) {
			which.dispatchEvent(new Event("input", { bubbles: true }));
		}

		[input, subject].filter(Boolean).forEach(function (which) {
			which.addEventListener("input", preview);
		});
		box.querySelectorAll("[data-reset]").forEach(function (button) {
			button.addEventListener("click", function () {
				var which = button.getAttribute("data-reset") === "subject" ? subject : input;
				which.value = which.getAttribute("data-standard");
				changed(which);
			});
		});
		box.querySelectorAll("[data-tag]").forEach(function (button) {
			button.addEventListener("click", function () {
				var tag = button.getAttribute("data-tag");
				var which = button.getAttribute("data-into") === "subject" ? subject : input;
				var length = which.value.length - (which.selectionEnd - which.selectionStart) + tag.length;
				// The browser's limit only counts what is typed.
				if (which.maxLength < 0 || length <= which.maxLength) {
					which.setRangeText(tag, which.selectionStart, which.selectionEnd, "end");
					changed(which);
				}
				which.focus();
			});
		});
		preview();
	};

	document.querySelectorAll("[data-message]").forEach(function (box) {
		window.slnMessageEditor(box);
	});
})();
