/**
 * Checkout form fields in admin UI v2. Markup: views/settings/_checkout_fields.php.
 * Texts come from wp_localize_script as window.slnCheckoutFields.
 *
 * Every named input of a row is hidden except the name and the type; the
 * visible controls write to them, so what is sent is what the classic table sends.
 */
(function () {
	"use strict";

	var root = document.querySelector(".sbs-cfields");
	var t = window.slnCheckoutFields;
	if (!root || !t) {
		return;
	}
	var form = root.closest("form");
	var list = root.querySelector(".sbs-cfields__list");
	var preview = root.querySelector("[data-preview]");
	var hiddenList = root.querySelector("[data-hidden-list]");
	var removedBar = root.querySelector(".sbs-cfields__removed");
	var order = root.querySelector("[data-order]");
	var live = root.querySelector("[data-live]");
	var removed = null;
	var added = 0;

	function sprintf(text) {
		var args = Array.prototype.slice.call(arguments, 1);
		var next = 0;
		return text.replace(/%(?:(\d)\$)?[sd]/g, function (m, n) {
			return String(args[n ? n - 1 : next++]);
		});
	}

	function all(node, selector) {
		return Array.prototype.slice.call(node.querySelectorAll(selector));
	}

	function rows() {
		return all(list, ".sbs-cfield");
	}

	function value(row, name) {
		return row.querySelector('[data-value="' + name + '"]');
	}

	function on(row, flag) {
		return value(row, flag).value === "1";
	}

	function type(row) {
		return row.querySelector("[data-type]").value;
	}

	function isTrue(text) {
		return text === "1" || text === "true";
	}

	// Tells the save bar; setting a value from js fires no event.
	function changed() {
		form.dispatchEvent(new Event("change"));
	}

	/* ---------------------------------------------------------------- */
	/* Names and keys                                                    */
	/* ---------------------------------------------------------------- */

	function label(row) {
		return row.querySelector("[data-label]").value.trim();
	}

	// Names and texts can hold HTML (links in a consent): show the words only.
	function plain(html) {
		return new DOMParser().parseFromString(html, "text/html").body.textContent.trim();
	}

	function title(row) {
		return plain(label(row)) || t.newField;
	}

	// Same rule as the classic editor, so a field gets the key it always got.
	function newKey(name) {
		var key = name
			.normalize("NFD")
			.replace(/[̀-ͯ]/g, "")
			.toLowerCase()
			.trim()
			.replace(/[^a-z0-9 ]/g, "")
			.replace(/\s+/g, "_");
		if (!key.replace(/_/g, "")) {
			// No Latin letter or number in the name: the field still needs a key of its own.
			key = "field_" + Date.now().toString(36);
		} else if (t.reserved.indexOf(key) !== -1) {
			key += "_field";
		}
		var keys = rows().map(function (row) {
			return row.getAttribute("data-key");
		});
		var unique = key;
		for (var i = 2; keys.indexOf(unique) !== -1; i++) {
			unique = key + "_" + i;
		}
		return unique;
	}

	// A new field gets its key from its name, when the form is sent.
	function setKey(row, key) {
		var old = row.getAttribute("data-key");
		[row].concat(all(row, "*")).forEach(function (node) {
			["name", "id", "for", "data-key", "aria-controls", "aria-labelledby", "aria-describedby"].forEach(function (attr) {
				var text = node.getAttribute(attr);
				if (text && text.indexOf(old) !== -1) {
					node.setAttribute(attr, text.split(old).join(key));
				}
			});
		});
	}

	/* ---------------------------------------------------------------- */
	/* Choices of a list                                                 */
	/* ---------------------------------------------------------------- */

	// "value:label" or just "label", one per line. A value that is a plain
	// number is replaced by its position (SLN_CheckoutField::getSelectOptions()).
	function readChoices(row) {
		var numbers = 0;
		return value(row, "options")
			.value.split("\n")
			.map(function (line) {
				return line.replace(/\r$/, "");
			})
			.filter(function (line) {
				return line.trim() !== "";
			})
			.map(function (line) {
				var at = line.indexOf(":");
				var raw = at < 0 ? line : line.slice(0, at);
				return {
					line: line,
					raw: raw,
					value: isNumber(raw) ? String(numbers++) : raw.trim(),
					label: at < 0 ? line : line.slice(at + 1),
				};
			});
	}

	function isNumber(text) {
		return /^(0|-?[1-9]\d*)$/.test(text);
	}

	function writeChoices(row) {
		var used = {};
		var lines = [];
		all(row, "[data-choice]").forEach(function (item) {
			var text = item.querySelector("input").value.trim();
			if (!text) {
				return;
			}
			// Bookings keep the value: renaming a choice must not change it.
			var key = item.getAttribute("data-choice");
			var line = item.getAttribute("data-line");
			if (line === null) {
				key = text.replace(/:/g, " ").replace(/\s+/g, " ").trim() || "-";
				for (var i = 2, base = key; used[key]; i++) {
					key = base + " " + i;
				}
				// The space keeps the number; it is trimmed when the list is shown.
				line = isNumber(key) ? key + " :" + text : key === text ? text : key + ":" + text;
			} else if (text !== item.getAttribute("data-was")) {
				line = key + ":" + text;
			}
			used[key.trim()] = 1;
			lines.push(line);
		});
		value(row, "options").value = lines.join("\n");
		drawDefault(row);
		changed();
	}

	function addChoice(row, choice) {
		var item = document.createElement("div");
		var input = document.createElement("input");
		var button = document.createElement("button");
		item.className = "sbs-cfield__choice";
		item.setAttribute("data-choice", choice ? choice.raw : "");
		if (choice) {
			item.setAttribute("data-line", choice.line);
			item.setAttribute("data-was", choice.label.trim());
		}
		input.type = "text";
		input.value = choice ? choice.label : "";
		input.setAttribute("aria-label", t.choice);
		button.type = "button";
		button.className = "sbs-rule__icon sbs-rule__icon--remove";
		button.setAttribute("data-remove-choice", "");
		button.setAttribute("aria-label", t.removeChoice);
		button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
		item.appendChild(input);
		item.appendChild(button);
		row.querySelector("[data-choices]").appendChild(item);
		return input;
	}

	/* ---------------------------------------------------------------- */
	/* Default value: one stored text, a control that suits the type      */
	/* ---------------------------------------------------------------- */

	function drawDefault(row) {
		var control = row.querySelector('[data-default="' + type(row) + '"]');
		var stored = value(row, "default_value").value;
		if (!control) {
			return;
		}
		if (control.type === "checkbox") {
			control.checked = isTrue(stored);
			return;
		}
		if (control.tagName === "SELECT") {
			control.textContent = "";
			control.appendChild(new Option(t.noChoice, ""));
			readChoices(row).forEach(function (choice) {
				control.appendChild(new Option(choice.label, choice.value));
			});
			control.value = stored;
			if (control.value !== stored) {
				// Saved before the choices changed: shown as none, kept until edited.
				control.value = "";
			}
			return;
		}
		control.value = stored;
	}

	/* ---------------------------------------------------------------- */
	/* Row                                                               */
	/* ---------------------------------------------------------------- */

	function note(row, flag, text, warning) {
		var node = row.querySelector('[data-note="' + flag + '"]');
		node.hidden = !text;
		node.classList.toggle("is-change", !!warning);
		if (node.textContent !== text) {
			node.textContent = text;
		}
	}

	function draw(row) {
		var kind = type(row);
		var std = row.hasAttribute("data-std");
		var html = kind === "html";
		var shown = !on(row, "hidden");
		var key = row.getAttribute("data-key");
		var width = key === "address" ? "12" : value(row, "width").value;
		var open = !row.querySelector(".sbs-cfield__body").hidden;
		var summary = [t.types[kind]];

		row.classList.toggle("is-open", open);
		row.querySelector("[data-name]").textContent = title(row);
		summary.push(t.widths[width]);
		if (!html && !std && on(row, "customer_profile")) {
			summary.push(t.inProfile);
		}
		if (!html && on(row, "booking_hidden")) {
			summary.push(t.notInBookings);
		}
		row.querySelector("[data-summary]").textContent = summary.filter(Boolean).join(" · ");
		row.querySelector('[data-tag="hidden"]').hidden = shown;
		row.querySelector('[data-tag="new"]').hidden = !row.hasAttribute("data-new");
		row.querySelector("[data-quick]").hidden = html || open;
		row.querySelector("[data-quick-label]").textContent = sprintf(t.requiredFor, title(row));

		all(row, "[data-flag]").forEach(function (input) {
			var stored = on(row, input.getAttribute("data-flag"));
			input.checked = input.hasAttribute("data-reverse") ? !stored : stored;
		});
		all(row, "[data-for-type]").forEach(function (block) {
			block.hidden = block.getAttribute("data-for-type") !== kind;
		});
		all(row, "[data-width]").forEach(function (button) {
			button.setAttribute("aria-pressed", button.getAttribute("data-width") === width ? "true" : "false");
		});
		// Customers fill in nothing here, so there is no answer to ask for or use.
		row.querySelector("[data-answer]").hidden = html;
		row.querySelector('[data-set="required"]').hidden = html;

		note(row, "hidden", key === "phone" && !shown ? t.noSms : "", true);
		note(row, "required", !shown && on(row, "required") && key !== "email" ? t.requiredHidden : "");
		note(row, "customer_profile", t.guestOnly && !std && shown && on(row, "customer_profile") ? t.guestHidden : "", true);

		var i = rows().indexOf(row);
		row.querySelector('[data-move="-1"]').disabled = i === 0;
		row.querySelector('[data-move="1"]').disabled = i === rows().length - 1;
	}

	function fill(row) {
		if (row.querySelector("[data-choices]")) {
			readChoices(row).forEach(function (choice) {
				addChoice(row, choice);
			});
		}
		drawDefault(row);
	}

	function toggle(row, show) {
		rows().forEach(function (other) {
			var open = other === row && show;
			other.querySelector(".sbs-cfield__body").hidden = !open;
			other.querySelector("[data-toggle]").setAttribute("aria-expanded", open ? "true" : "false");
			draw(other);
		});
	}

	/* ---------------------------------------------------------------- */
	/* Preview                                                           */
	/* ---------------------------------------------------------------- */

	function el(className, text) {
		var node = document.createElement("div");
		node.className = className;
		if (text !== undefined) {
			node.textContent = text;
		}
		return node;
	}

	function drawPreview() {
		var hidden = [];
		preview.textContent = "";
		rows().forEach(function (row) {
			var kind = type(row);
			var name = title(row);
			if (on(row, "hidden")) {
				hidden.push(name);
				return;
			}
			var width = row.getAttribute("data-key") === "address" ? "12" : value(row, "width").value;
			var stored = value(row, "default_value").value;
			var item = el("sbs-cfields__item sbs-cfields__item--" + kind);
			item.style.gridColumn = "span " + (parseInt(width, 10) || 6);
			if (kind === "html") {
				item.textContent = plain(stored) || t.yourText;
			} else {
				var head = el("sbs-cfields__name", name + (on(row, "required") ? " *" : ""));
				var box = el("sbs-cfields__box");
				if (kind === "checkbox") {
					box.classList.toggle("is-on", isTrue(stored));
					item.appendChild(box);
					item.appendChild(head);
				} else {
					if (kind === "select") {
						var chosen = readChoices(row).filter(function (c) {
							return c.value === stored;
						})[0];
						box.textContent = chosen ? chosen.label : t.selectOption;
					} else {
						box.textContent = kind === "file" ? t.chooseFile : stored;
					}
					item.appendChild(head);
					item.appendChild(box);
				}
			}
			preview.appendChild(item);
		});
		hiddenList.hidden = !hidden.length;
		hiddenList.textContent = hidden.length ? sprintf(t.notShown, hidden.join(", ")) : "";
	}

	/* ---------------------------------------------------------------- */
	/* Order                                                             */
	/* ---------------------------------------------------------------- */

	var first = rows().map(function (row) {
		return row.getAttribute("data-key");
	});

	// Empty while the saved fields that are left keep their order, so adding or
	// deleting a field does not count as a second change.
	function writeOrder() {
		var now = rows()
			.filter(function (row) {
				return !row.hasAttribute("data-new");
			})
			.map(function (row) {
				return row.getAttribute("data-key");
			});
		var before = first.filter(function (key) {
			return now.indexOf(key) !== -1;
		});
		order.value = now.join() === before.join() ? "" : now.join();
	}

	function refresh() {
		rows().forEach(draw);
		writeOrder();
		drawPreview();
		changed();
	}

	function moved(row) {
		refresh();
		live.textContent = sprintf(t.moved, title(row), rows().indexOf(row) + 1, rows().length);
	}

	/* ---------------------------------------------------------------- */
	/* Events                                                            */
	/* ---------------------------------------------------------------- */

	function checkName(row) {
		var missing = !label(row);
		row.querySelector("[data-label-error]").hidden = !missing;
		row.querySelector("[data-label]").setAttribute("aria-invalid", missing ? "true" : "false");
		return !missing;
	}

	root.addEventListener("click", function (e) {
		var button = e.target.closest("button");
		var row = e.target.closest(".sbs-cfield");
		if (!button) {
			return;
		}
		if (button.hasAttribute("data-add")) {
			var holder = document.createElement("div");
			holder.innerHTML = root.querySelector("[data-new-field]").innerHTML;
			row = holder.querySelector(".sbs-cfield");
			list.appendChild(row);
			setKey(row, "sbsnew" + ++added);
			row.setAttribute("data-new", "");
			fill(row);
			toggle(row, true);
			refresh();
			row.querySelector("[data-label]").focus();
		} else if (button.hasAttribute("data-undo")) {
			list.insertBefore(removed.row, removed.next && removed.next.parentNode === list ? removed.next : null);
			removedBar.hidden = true;
			refresh();
			removed.row.querySelector("[data-toggle]").focus();
			removed = null;
		} else if (button.hasAttribute("data-toggle")) {
			toggle(row, button.getAttribute("aria-expanded") !== "true");
		} else if (button.hasAttribute("data-width")) {
			value(row, "width").value = button.getAttribute("data-width");
			refresh();
		} else if (button.hasAttribute("data-add-choice")) {
			addChoice(row).focus();
		} else if (button.hasAttribute("data-remove-choice")) {
			button.closest("[data-choice]").remove();
			writeChoices(row);
			drawPreview();
			row.querySelector("[data-add-choice]").focus();
		} else if (button.hasAttribute("data-move")) {
			if (button.getAttribute("data-move") === "1") {
				list.insertBefore(row.nextElementSibling, row);
			} else {
				list.insertBefore(row, row.previousElementSibling);
			}
			moved(row);
			row.scrollIntoView({ block: "nearest" });
			(button.disabled ? row.querySelector("[data-move]:not(:disabled)") : button).focus();
		} else if (button.hasAttribute("data-delete")) {
			toggle(row, false);
			removed = { row: row, next: row.nextElementSibling };
			row.remove();
			removedBar.querySelector("[data-removed-text]").textContent = sprintf(
				row.hasAttribute("data-new") ? t.removedNew : t.removed,
				title(row)
			);
			removedBar.hidden = false;
			refresh();
			removedBar.querySelector("[data-undo]").focus();
		}
	});

	function edited(e) {
		var row = e.target.closest(".sbs-cfield");
		var input = e.target;
		if (!row) {
			return;
		}
		if (input.hasAttribute("data-flag")) {
			var yes = input.hasAttribute("data-reverse") ? !input.checked : input.checked;
			value(row, input.getAttribute("data-flag")).value = yes ? "1" : "0";
		} else if (input.hasAttribute("data-default")) {
			value(row, "default_value").value = input.type === "checkbox" ? (input.checked ? "true" : "false") : input.value;
		} else if (input.hasAttribute("data-file")) {
			value(row, "file_type").value = all(row, "[data-file]:checked")
				.map(function (box) {
					return box.value;
				})
				.join(",");
		} else if (input.closest("[data-choice]")) {
			writeChoices(row);
		} else if (input.hasAttribute("data-type") && e.type === "change") {
			// Text meant for another type would make no sense here.
			value(row, "default_value").value = "";
			drawDefault(row);
			if (input.value === "select" && !row.querySelector("[data-choice]")) {
				addChoice(row);
			}
		} else if (input.hasAttribute("data-label") && label(row)) {
			checkName(row);
		}
		draw(row);
		drawPreview();
	}
	root.addEventListener("input", edited);
	root.addEventListener("change", edited);

	// Enter in a text field would save the whole page.
	root.addEventListener("keydown", function (e) {
		if (e.key === "Enter" && e.target.tagName === "INPUT") {
			e.preventDefault();
			if (e.target.closest("[data-choice]")) {
				addChoice(e.target.closest(".sbs-cfield")).focus();
			}
		}
	});

	// Settings search found an option of a field that is closed.
	root.closest(".sln-box--haspanel").addEventListener("sbs:reveal", function (e) {
		var input = document.getElementById(e.detail);
		var row = input && root.contains(input) ? input.closest(".sbs-cfield") : null;
		if (row) {
			toggle(row, true);
		}
	});

	// Before the form is sent: no field without a name, and real keys for new ones.
	function ready(e) {
		var missing = rows().filter(function (row) {
			return !checkName(row);
		})[0];
		if (missing) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var box = root.closest(".sln-box--haspanel");
			if (!box.classList.contains("sln-box--haspanel--open")) {
				box.querySelector(".sln-box__paneltitle").click();
			}
			toggle(missing, true);
			missing.querySelector("[data-label]").focus();
			return;
		}
		rows().forEach(function (row) {
			if (/^sbsnew\d+$/.test(row.getAttribute("data-key"))) {
				setKey(row, newKey(label(row)));
			}
		});
	}
	form.addEventListener("sbs:before-save", ready);
	form.addEventListener("submit", ready, true);

	if (window.Sortable) {
		window.Sortable.create(list, {
			handle: "[data-grip]",
			animation: 150,
			onEnd: function (e) {
				moved(e.item);
			},
		});
	}

	rows().forEach(fill);
	rows().forEach(draw);
	drawPreview();
})();
