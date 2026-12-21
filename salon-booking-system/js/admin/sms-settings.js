/**
 * SMS services in admin UI v2. Markup: views/settings/_sms_settings.php.
 * Texts come from wp_localize_script as window.slnSmsSettings.
 *
 * The preview follows SLN_Service_Sms::prepareText().
 */
(function () {
	"use strict";

	var root = document.querySelector("[data-sms]");
	var t = window.slnSmsSettings;
	if (!root || !t) {
		return;
	}
	var LIMIT = 160;
	var texts = JSON.parse(root.getAttribute("data-texts"));
	// A page with its own copy of these settings (a Multi-Shops shop): an empty
	// provider means the one of the general settings.
	var general = root.getAttribute("data-general");
	var example = JSON.parse(root.getAttribute("data-example"));

	function one(selector, from) {
		return (from || root).querySelector(selector);
	}
	function all(selector, from) {
		return Array.prototype.slice.call((from || root).querySelectorAll(selector));
	}
	function field(key) {
		return document.getElementById("salon_settings_" + key);
	}
	function fill(text, value) {
		return text.replace(/%[sd]/, function () {
			return value;
		});
	}
	// Lets the save bar see a value set by this script.
	function changed(input) {
		input.dispatchEvent(new Event("input", { bubbles: true }));
	}

	var provider = field("sms_provider");
	var shared = one("[data-shared]");
	var account = field("sms_account");
	var secret = field("sms_password");
	var apiKey = field("ip1sms_api_key");
	var sender = field("sms_from");
	var prefix = field("sms_prefix");
	var result = one("[data-test-result]");

	/* ---------------------------------------------------------------- */
	/* Provider                                                         */
	/* ---------------------------------------------------------------- */

	function customBlock() {
		return all("[data-custom]").filter(function (block) {
			return block.getAttribute("data-custom") === provider.value;
		})[0];
	}
	function usesAccount(key) {
		return key !== "fake" && key !== "ip1smsv2";
	}
	function inherits() {
		return general !== null && provider.value === "";
	}
	// The provider that really sends the messages.
	function current() {
		return inherits() ? general : provider.value;
	}
	function providerName() {
		if (inherits()) {
			return root.getAttribute("data-general-name") || "";
		}
		var name = provider.options[provider.selectedIndex].text;
		return provider.value === "fake" ? "" : name;
	}
	function hide(selector, hidden) {
		var place = one(selector);
		if (place) {
			place.hidden = hidden;
		}
	}

	// Each provider has its own account: changing provider empties the fields,
	// going back brings them again.
	var owner = usesAccount(provider.value) ? provider.value : null;
	var kept = {};
	function swapAccount() {
		var now = provider.value;
		if (!usesAccount(now) || now === owner) {
			return;
		}
		if (owner !== null) {
			kept[owner] = [account.value, secret.value];
			var mine = kept[now] || ["", ""];
			account.value = mine[0];
			secret.value = mine[1];
		}
		owner = now;
	}

	function inputs(box) {
		return all("input, select, textarea", box);
	}

	function showProvider() {
		var now = provider.value;
		var custom = customBlock();
		var words = texts[now] || texts.other;

		all("[data-only]").forEach(function (note) {
			note.hidden = note.getAttribute("data-only").split(" ").indexOf(now) < 0;
		});
		// A provider of an add-on can print fields with the same names: only one
		// set of them may be sent.
		all("[data-custom]").forEach(function (block) {
			block.hidden = block !== custom;
			inputs(block).forEach(function (input) {
				input.disabled = block !== custom;
			});
		});
		inputs(shared).forEach(function (input) {
			input.disabled = !!custom && inputs(custom).some(function (other) {
				return other.name === input.name;
			});
		});
		shared.hidden = now === "fake" || !!custom || inherits();

		account.closest(".sbs-field").hidden = !usesAccount(now);
		hide('[data-secret="sms_password"]', !usesAccount(now));
		hide('[data-secret="ip1sms_api_key"]', now !== "ip1smsv2");
		hide("[data-whatsapp]", now !== "twilio");
		if (usesAccount(now)) {
			label(account, words.account, words.accountHelp);
			label(secret, words.secret, words.secretHelp);
		}
		label(sender, null, words.fromHelp);

		if (!custom && now !== "fake" && !inherits() && typeof window.sln_initCountryCodeSelector === "function" && !prefix.intlTelInput) {
			window.sln_initCountryCodeSelector(window.jQuery, window.jQuery(shared));
		}
		one("[data-test-help]").textContent = current() === "fake" ? t.testMail : t.testReal;
	}

	function label(input, name, help) {
		if (name) {
			document.querySelector('label[for="' + input.id + '"]').textContent = name;
		}
		var line = document.getElementById(input.id + "_help");
		if (line) {
			line.textContent = help;
			line.hidden = !help;
		}
	}

	function complete() {
		if (provider.value === "fake" || customBlock() || inherits()) {
			return true;
		}
		var needed = provider.value === "ip1smsv2" ? [apiKey, sender] : [account, secret, sender];
		return needed.every(function (input) {
			return input.value.trim() !== "";
		});
	}

	function showStatus() {
		var now = current();
		var old = now === "ip1smswebservice" || now === "ip1smshttp";
		var fake = now === "fake";
		var boxes = all("[data-on] input[type=checkbox]");
		var on = boxes.filter(function (box) {
			return box.checked;
		}).length;
		var full = complete();
		var title = fake ? t.fakeTitle : old ? t.oldTitle : inherits() ? fill(t.generalTitle, providerName()) : fill(full ? t.readyTitle : t.missingTitle, providerName());
		var text = fake ? t.fakeText : old ? t.oldText : !full ? t.missingText : on ? fill(t.readyText, on).replace("%total", boxes.length) : t.noneText;
		var box = one("[data-status]");
		box.classList.toggle("is-ready", !fake && !old && full);
		// Only when they change, so screen readers do not repeat them at every key.
		[["[data-status-title]", title], ["[data-status-text]", text]].forEach(function (pair) {
			var place = one(pair[0]);
			if (place.textContent !== pair[1]) {
				place.textContent = pair[1];
			}
		});
		var check = field("sms_enabled");
		hide("[data-check-warning]", !(fake && check && check.checked));

		var code = prefix.value.trim();
		var help = document.getElementById("salon_settings_sms_trunk_prefix_help");
		help.firstChild.nodeValue = (field("sms_trunk_prefix").checked ? t.zeroOn : t.zeroOff).split(code ? "%s" : "%s ").join(code) + " ";
	}

	// The menu is a select2: its changes only reach jQuery listeners.
	window.jQuery(provider).on("change", function () {
		swapAccount();
		clearResult();
		showProvider();
		showStatus();
	});

	all("[data-show]").forEach(function (button) {
		var input = document.getElementById(button.getAttribute("aria-controls"));
		button.addEventListener("click", function () {
			var show = input.type === "password";
			input.type = show ? "text" : "password";
			button.textContent = show ? t.hide : t.show;
			button.setAttribute("aria-pressed", String(show));
		});
	});

	/* ---------------------------------------------------------------- */
	/* Test                                                             */
	/* ---------------------------------------------------------------- */

	var number = one("[data-test-number]");
	var message = one("[data-test-message]");
	var send = one("[data-test]");

	function clearResult() {
		result.textContent = "";
	}
	function showResult(good, text) {
		var note = document.createElement("p");
		note.className = "sbs-sms__note " + (good ? "is-good" : "is-bad");
		if (!good) {
			var strong = document.createElement("strong");
			strong.textContent = t.notSent;
			note.appendChild(strong);
			note.appendChild(document.createTextNode(" "));
		}
		note.appendChild(document.createTextNode(text));
		clearResult();
		result.appendChild(note);
	}

	function sendTest() {
		if (send.getAttribute("aria-disabled") === "true") {
			return;
		}
		if (!number.value.trim() || !message.value.trim()) {
			showResult(false, t.needNumber);
			(number.value.trim() ? message : number).focus();
			return;
		}
		if (!complete()) {
			showResult(false, fill(t.needDetails, providerName()));
			return;
		}
		var fake = current() === "fake";
		var name = providerName();
		var data = new FormData();
		data.append("action", "salon");
		data.append("method", "sendTestSms");
		data.append("security", t.nonce);
		data.append("number", number.value);
		data.append("message", message.value);
		// Without a provider of its own, the test uses the saved general settings.
		if (inherits()) {
			data.append("saved", "1");
		}
		(inherits() ? [] : inputs(one('[aria-labelledby="sbs-sms-provider"]'))).forEach(function (input) {
			var key = /^salon_settings\[([^\]]+)\]$/.exec(input.name);
			if (key && !input.disabled && (input.type !== "checkbox" || input.checked)) {
				// A checkbox comes after its hidden "0" and replaces it.
				data.set("details[" + key[1] + "]", input.value);
			}
		});

		send.setAttribute("aria-disabled", "true");
		send.textContent = t.sending;
		clearResult();
		fetch(t.url, { method: "POST", body: data, credentials: "same-origin" })
			.then(function (response) {
				return response.json();
			})
			.then(function (answer) {
				if (answer && answer.success) {
					showResult(true, fake ? t.sentMail : fill(t.sent, name));
				} else {
					showResult(false, (answer && answer.error) || t.failed);
				}
			})
			.catch(function () {
				showResult(false, t.failed);
			})
			.then(function () {
				send.removeAttribute("aria-disabled");
				send.textContent = t.send;
			});
	}

	send.addEventListener("click", sendTest);
	[number, message].forEach(function (input) {
		input.addEventListener("keydown", function (e) {
			if (e.key === "Enter") {
				// Enter would save the whole page.
				e.preventDefault();
				sendTest();
			}
		});
		input.addEventListener("input", clearResult);
	});

	/* ---------------------------------------------------------------- */
	/* Texts                                                            */
	/* ---------------------------------------------------------------- */

	var events = all("[data-event]");

	function plain(text) {
		return text
			.normalize("NFD")
			.replace(/[̀-ͯ]/g, "")
			.replace(/ß/g, "s")
			.replace(/[øØłŁæÆœŒđĐ]/g, function (c) {
				return { "ø": "o", "Ø": "O", "ł": "l", "Ł": "L", "æ": "ae", "Æ": "AE", "œ": "oe", "Œ": "OE", "đ": "d", "Đ": "D" }[c];
			});
	}

	var asciiMode = field("sms_ascii_mode");

	function showText(event) {
		var input = one("[data-text]", event);
		if (!input) {
			return;
		}
		var text = input.value.trim() ? input.value : input.getAttribute("data-standard");
		var ascii = !!asciiMode && asciiMode.checked;
		Object.keys(example).forEach(function (tag) {
			text = text.split(tag).join(example[tag]);
		});
		text = text.trim();
		var more = t.more;
		if (ascii) {
			text = plain(text);
			more = plain(more);
		}
		var letters = Array.from(text);
		var over = letters.length - LIMIT;
		one("[data-preview]", event).textContent =
			over > 0 ? letters.slice(0, LIMIT - 1 - Array.from(more).length).join("") + more : text;
		var count = one("[data-count]", event);
		count.textContent = t.count.replace("%1$d", letters.length).replace("%2$d", LIMIT);
		count.classList.toggle("is-over", over > 0);
		var long = one("[data-long]", event);
		long.hidden = over <= 0;
		var warning = over > 0 ? fill(t.tooLong, over) : "";
		if (long.textContent !== warning) {
			long.textContent = warning;
		}
	}

	events.forEach(function (event) {
		var input = one("[data-text]", event);
		var edit = one("[data-edit]", event);
		var editor = one("[data-editor]", event);
		if (!edit) {
			// Its text is the one of the general settings.
			return;
		}

		edit.addEventListener("click", function () {
			editor.hidden = !editor.hidden;
			edit.setAttribute("aria-expanded", String(!editor.hidden));
			one("[data-edit-label]", edit).textContent = editor.hidden ? t.edit : t.close;
		});
		input.addEventListener("input", function () {
			showText(event);
		});
		one("[data-reset]", event).addEventListener("click", function () {
			input.value = input.getAttribute("data-standard");
			changed(input);
		});
		all("[data-tag]", event).forEach(function (button) {
			button.addEventListener("click", function () {
				var tag = button.getAttribute("data-tag");
				var at = input.selectionStart;
				input.setRangeText(tag, at, input.selectionEnd, "end");
				changed(input);
				input.focus();
			});
		});
		// Settings search can lead to a text that is closed.
		input.addEventListener("focus", function () {
			if (editor.hidden) {
				edit.click();
			}
		});
	});

	root.addEventListener("input", showStatus);
	root.addEventListener("change", showStatus);
	prefix.addEventListener("countrychange", function () {
		window.setTimeout(showStatus, 0);
	});
	if (asciiMode) {
		asciiMode.addEventListener("change", function () {
			events.forEach(showText);
		});
	}

	showProvider();
	showStatus();
	events.forEach(showText);
})();
