/**
 * Google Calendar, integrations and security in admin UI v2. Markup:
 * views/settings/_gcalendar_settings.php, _integrations_settings.php and
 * _security_settings.php. Texts come from wp_localize_script as window.slnConnections.
 */
(function () {
	"use strict";

	var t = window.slnConnections;
	var roots = all(".sbs-conn", document);
	if (!t || !roots.length) {
		return;
	}

	function one(selector, from) {
		return (from || document).querySelector(selector);
	}
	function all(selector, from) {
		return Array.prototype.slice.call(from.querySelectorAll(selector));
	}
	function each(selector, run) {
		roots.forEach(function (root) {
			all(selector, root).forEach(function (item) {
				run(item, root);
			});
		});
	}
	function field(key) {
		return document.getElementById("salon_settings_" + key);
	}
	// Lets the save bar see a value set by this script.
	function changed(input) {
		input.dispatchEvent(new Event("input", { bubbles: true }));
	}

	/* ---------------------------------------------------------------- */
	/* Show, copy, ask first                                            */
	/* ---------------------------------------------------------------- */

	each("[data-show]", function (button) {
		var input = document.getElementById(button.getAttribute("aria-controls"));
		button.addEventListener("click", function () {
			var show = input.type === "password";
			input.type = show ? "text" : "password";
			button.textContent = show ? t.hide : t.show;
			button.setAttribute("aria-pressed", String(show));
		});
	});

	each("[data-copy]", function (button) {
		var label = button.textContent;
		button.addEventListener("click", function () {
			var input = document.getElementById(button.getAttribute("data-copy"));
			input.select();
			if (navigator.clipboard) {
				navigator.clipboard.writeText(input.value).catch(function () {});
			} else {
				document.execCommand("copy");
			}
			button.textContent = t.copied;
			window.setTimeout(function () {
				button.textContent = label;
			}, 2000);
		});
	});

	function ask(button, open) {
		document.getElementById(button.getAttribute("data-ask")).hidden = !open;
		button.setAttribute("aria-expanded", String(open));
	}
	each("[data-ask]", function (button) {
		var panel = document.getElementById(button.getAttribute("data-ask"));
		button.addEventListener("click", function () {
			ask(button, panel.hidden);
			if (!panel.hidden) {
				one("[data-cancel]", panel).focus();
			}
		});
		one("[data-cancel]", panel).addEventListener("click", function () {
			ask(button, false);
			button.focus();
		});
	});

	/* ---------------------------------------------------------------- */
	/* Buttons that do something right away                             */
	/* ---------------------------------------------------------------- */

	function tell(root, good, text) {
		var place = one("[data-result]", root);
		place.textContent = "";
		if (text) {
			var note = document.createElement("p");
			note.className = "sbs-sms__note " + (good ? "is-good" : "is-bad");
			note.textContent = text;
			place.appendChild(note);
		}
	}

	/**
	 * Sends data and returns the answer as text. One request at a time per section.
	 */
	function run(button, root, data, busy) {
		if (root.getAttribute("aria-busy") === "true") {
			return null;
		}
		var label = button.textContent;
		var body = new FormData();
		Object.keys(data).forEach(function (key) {
			body.append(key, data[key]);
		});
		root.setAttribute("aria-busy", "true");
		button.setAttribute("aria-disabled", "true");
		button.textContent = busy;
		tell(root, true, "");
		return fetch(t.url, { method: "POST", body: body, credentials: "same-origin" })
			.then(function (response) {
				return response.text();
			})
			.catch(function () {
				return "";
			})
			.then(function (text) {
				root.removeAttribute("aria-busy");
				button.removeAttribute("aria-disabled");
				button.textContent = label;
				return text.trim();
			});
	}

	function closePanel(button, root) {
		all("[data-ask]", root).forEach(function (opener) {
			if (document.getElementById(opener.getAttribute("data-ask")).contains(button)) {
				ask(opener, false);
				opener.focus();
			}
		});
	}

	each("[data-gcal-run]", function (button, root) {
		button.addEventListener("click", function () {
			var words = t[button.getAttribute("data-gcal-run")];
			var request = run(button, root, JSON.parse(button.getAttribute("data-post")), words.busy);
			if (!request) {
				return;
			}
			request.then(function (answer) {
				closePanel(button, root);
				// "OK", or "KO|what went wrong".
				var bits = answer.split("|");
				tell(root, answer === "OK", answer === "OK" ? words.done : (bits[0] === "KO" && bits[1]) || t.failed);
			});
		});
	});

	each("[data-create]", function (button, root) {
		button.addEventListener("click", function () {
			var request = run(
				button,
				root,
				{ action: "salon", method: "GenerateOnesignalApp", security: button.getAttribute("data-nonce") },
				t.create.busy
			);
			if (!request) {
				return;
			}
			request.then(function (text) {
				var answer = null;
				try {
					answer = JSON.parse(text);
				} catch (e) {
					// Not an answer of ours.
				}
				closePanel(button, root);
				if (!answer || !answer.app_id) {
					tell(root, false, text ? t.create.failed : t.failed);
					return;
				}
				// Already saved by the server; the fields show it.
				[["onesignal_app_id", answer.app_id], ["onesignal_rest_api_key", answer.rest_api_key]].forEach(function (pair) {
					if (pair[1]) {
						field(pair[0]).value = pair[1];
						changed(field(pair[0]));
					}
				});
				tell(root, true, t.create.done);
			});
		});
	});

	/* ---------------------------------------------------------------- */
	/* Google Calendar                                                  */
	/* ---------------------------------------------------------------- */

	var gcal = one("[data-gcal]");
	if (gcal) {
		var watched = ["google_calendar_enabled", "google_outh2_client_id", "google_outh2_client_secret"].map(field);
		var calendar = one('[name="salon_settings[google_client_calendar]"]', gcal);
		var savedCalendar = calendar.value;
		var checkSaved = function () {
			var edited = watched.some(function (input) {
				return input.type === "checkbox" ? input.checked !== input.defaultChecked : input.value !== input.defaultValue;
			});
			var on = watched[0].checked;
			var connect = one("[data-connect]", gcal);
			// Switching it off is explained by its own help text.
			one("[data-save-first]", gcal).hidden = !(edited && on);
			if (connect) {
				connect.hidden = edited;
			}
			// The buttons act on the saved calendar.
			var actions = one("[data-calendar-actions]", gcal);
			if (actions) {
				var other = calendar.value !== savedCalendar;
				actions.hidden = other;
				one("[data-save-calendar]", gcal).hidden = !other;
				if (other) {
					ask(one("[data-ask]", gcal), false);
				}
			}
		};
		// The menu is a select2: its changes only reach jQuery listeners.
		window.jQuery(gcal).on("input change", checkSaved);
		checkSaved();
	}

	/* ---------------------------------------------------------------- */
	/* Status lines                                                     */
	/* ---------------------------------------------------------------- */

	function status(root, words, state) {
		one("[data-status]", root).classList.toggle("is-ready", state === "ready");
		// Only when they change, so screen readers do not repeat them at every key.
		[["[data-status-title]", words[state]], ["[data-status-text]", words[state + "Text"]]].forEach(function (pair) {
			var place = one(pair[0], root);
			if (place.textContent !== pair[1]) {
				place.textContent = pair[1];
			}
		});
	}
	function filled(key) {
		return field(key).value.trim() !== "";
	}
	function follow(root, show) {
		root.addEventListener("input", show);
		root.addEventListener("change", show);
		show();
	}

	var push = one("[data-push]");
	if (push) {
		follow(push, function () {
			var full = filled("onesignal_app_id") && filled("onesignal_rest_api_key");
			status(push, t.push, !field("onesignal_new").checked ? "off" : full ? "ready" : "missing");
			// Replacing an app that works needs a yes first.
			var has = filled("onesignal_app_id");
			one(".sbs-conn__after [data-create]", push).hidden = has;
			one("[data-ask]", push).hidden = !has;
			if (!has) {
				ask(one("[data-ask]", push), false);
			}
		});
	}

	var captcha = one("[data-captcha]");
	if (captcha) {
		follow(captcha, function () {
			var full = filled("recaptcha_site_key") && filled("recaptcha_secret_key");
			status(captcha, t.captcha, !field("recaptcha_enabled").checked ? "off" : full ? "ready" : "missing");
		});
	}

	var address = one("[data-address]");
	if (address) {
		var key = field("google_maps_api_key");
		var valid = field("google_maps_api_key_valid");
		var waiting = 0;
		var showAddress = function () {
			status(address, t.address, !filled("google_maps_api_key") ? "off" : waiting ? "checking" : valid.value === "1" ? "ready" : "bad");
		};
		// customSettings.js asks Google and writes the answer, 1 or 0, in the hidden field.
		window.jQuery(key).on("change", function () {
			window.clearInterval(waiting);
			waiting = 0;
			valid.value = "";
			if (filled("google_maps_api_key")) {
				var left = 50;
				waiting = window.setInterval(function () {
					left -= 1;
					if (valid.value !== "" || !left) {
						window.clearInterval(waiting);
						waiting = 0;
						showAddress();
					}
				}, 200);
			}
			showAddress();
		});
		showAddress();
	}
})();
