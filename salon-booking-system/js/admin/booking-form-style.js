/**
 * Booking form colors in admin UI v2. Markup: views/settings/_booking_form_style.php.
 * Texts come from wp_localize_script as window.slnBookingFormStyle.
 *
 * The text field is the value that is sent; the picker writes to it. The
 * lighter shades are worked out in PHP (SLN_Helper_CustomColorsCss).
 */
(function () {
	"use strict";

	var root = document.querySelector("[data-colors]");
	var t = window.slnBookingFormStyle;
	if (!root || !t) {
		return;
	}
	var form = root.closest("form");
	var own = root.querySelector("[data-own]");
	var preview = root.querySelector("[data-preview]");
	var rows = Array.prototype.slice.call(root.querySelectorAll("[data-color]"));

	function part(row, name) {
		return row.querySelector("[data-" + name + "]");
	}

	// Same rules as SLN_Helper_CustomColorsCss::parse().
	function parse(text) {
		var value = text.trim().toLowerCase();
		if (value === "transparent") {
			return [0, 0, 0, 0];
		}
		var m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/.exec(value);
		if (m) {
			var hex = m[1].length === 3 ? m[1].replace(/(.)/g, "$1$1") : m[1];
			return [0, 2, 4].map(function (i) {
				return parseInt(hex.substr(i, 2), 16);
			}).concat(1);
		}
		m = /^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(\d*\.?\d+)\s*)?\)$/.exec(value);
		return m
			? [1, 2, 3].map(function (i) {
					return Math.min(255, Number(m[i]));
				}).concat(m[4] === undefined ? 1 : Math.min(1, Number(m[4])))
			: null;
	}

	function css(color, opacity) {
		return "rgba(" + color.slice(0, 3).join(",") + "," + (opacity === undefined ? color[3] : opacity) + ")";
	}

	function hex(color) {
		return "#" + color.slice(0, 3).map(function (n) {
			return (n < 16 ? "0" : "") + n.toString(16);
		}).join("");
	}

	function over(front, back) {
		return [0, 1, 2].map(function (i) {
			return front[i] * front[3] + back[i] * (1 - front[3]);
		});
	}

	function luminance(color) {
		var c = color.map(function (v) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}

	function hard(front, back) {
		var a = luminance(over(front, back));
		var b = luminance(back);
		return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05) < 4.5;
	}

	function message(row, text) {
		var node = part(row, "warning");
		if (node.textContent !== text) {
			node.textContent = text;
		}
		node.hidden = !text;
	}

	// Last readable color of each row: the preview keeps it while typing.
	var colors = {};

	function update() {
		var byName = {};
		rows.forEach(function (row) {
			var name = row.getAttribute("data-color");
			var color = parse(part(row, "code").value);
			byName[name] = row;
			if (color) {
				colors[name] = color;
				part(row, "pick").value = hex(color);
				showError(row, false);
			}
			colors[name] = colors[name] || parse(row.getAttribute("data-standard"));
		});

		var bg = colors.background;
		// What is behind a see-through form is unknown, so nothing to compare with.
		message(byName.main, bg[3] === 1 && hard(colors.main, bg) ? t.mainHard : "");
		message(byName.text, bg[3] === 1 && hard(colors.text, bg) ? t.textHard : "");
		message(byName.background, bg[3] < 1 ? t.buttonText : "");

		var on = own.checked;
		root.querySelector("[data-fields]").hidden = !on;
		root.querySelector("[data-off]").hidden = on;
		root.querySelector("[data-preview-help]").textContent = on ? t.own : t.standard;
		rows.forEach(function (row) {
			var name = row.getAttribute("data-color");
			var color = on ? colors[name] : parse(row.getAttribute("data-standard"));
			preview.style.setProperty("--f-" + name, css(color));
			if (name === "text") {
				preview.style.setProperty("--f-panel", css(color, 0.1));
				preview.style.setProperty("--f-small", css(color, 0.75));
			}
		});
	}

	function showError(row, show) {
		part(row, "error").hidden = !show;
		part(row, "code").setAttribute("aria-invalid", show ? "true" : "false");
	}

	function write(row, value) {
		part(row, "code").value = value;
		part(row, "code").dispatchEvent(new Event("input", { bubbles: true }));
	}

	rows.forEach(function (row) {
		part(row, "code").addEventListener("input", update);
		part(row, "code").addEventListener("change", function () {
			showError(row, !parse(this.value));
		});
		part(row, "pick").addEventListener("input", function () {
			// The picker has no opacity: keep the one already chosen.
			var color = parse(this.value);
			var old = colors[row.getAttribute("data-color")];
			color[3] = old && old[3] > 0 ? old[3] : 1;
			write(row, color[3] < 1 ? css(color) : this.value.toUpperCase());
		});
	});
	own.addEventListener("change", update);
	root.querySelector("[data-reset]").addEventListener("click", function () {
		rows.forEach(function (row) {
			write(row, row.getAttribute("data-standard"));
		});
	});

	function ready(e) {
		var wrong = rows.filter(function (row) {
			return !parse(part(row, "code").value);
		});
		if (!wrong.length) {
			return;
		}
		if (!own.checked) {
			// Out of sight and not used: go back to the last readable color.
			wrong.forEach(function (row) {
				write(row, css(colors[row.getAttribute("data-color")]));
			});
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		wrong.forEach(function (row) {
			showError(row, true);
		});
		var box = root.closest(".sln-box--haspanel");
		if (!box.classList.contains("sln-box--haspanel--open")) {
			box.querySelector(".sln-box__paneltitle").click();
		}
		window.setTimeout(function () {
			part(wrong[0], "code").focus();
		}, 350);
	}
	form.addEventListener("sbs:before-save", ready);
	form.addEventListener("submit", ready, true);

	update();
})();
