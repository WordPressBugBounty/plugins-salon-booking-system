/**
 * Booking emails, follow-ups and review requests in admin UI v2.
 * Markup: views/settings/_email_settings.php, views/settings/_followups_settings.php.
 * Texts come from wp_localize_script as window.slnFollowups.
 */
(function () {
	"use strict";

	var t = window.slnFollowups;
	var followup = document.querySelector("[data-followup]");
	var reviews = document.querySelector("[data-reviews]");
	if (!t) {
		return;
	}
	// One SMS holds 160 characters; the link added at the end needs room too.
	var ONE_SMS = 110;

	function one(selector, from) {
		return from.querySelector(selector);
	}
	function field(key) {
		return document.getElementById("salon_settings_" + key);
	}
	function write(place, text) {
		// Only when it changes, so screen readers do not repeat it at every key.
		if (place.textContent !== text) {
			place.textContent = text;
		}
	}

	/* ---------------------------------------------------------------- */
	/* Status, channels and text: the same in both sections             */
	/* ---------------------------------------------------------------- */

	function channel(box, name) {
		return one('[data-channel="' + name + '"]', box).checked;
	}

	function show(box, titles, details) {
		var email = channel(box, "email");
		var sms = channel(box, "sms");
		var on = email || sms;
		one("[data-status]", box).classList.toggle("is-ready", on);
		write(one("[data-status-title]", box), !on ? titles.off : email && sms ? titles.both : email ? titles.email : titles.sms);
		write(one("[data-status-text]", box), on ? details() : titles.offText);
		var smsOff = one("[data-sms-off]", box);
		if (smsOff) {
			smsOff.hidden = !sms;
		}
		var input = one("[data-text]", box);
		one("[data-long]", box).hidden = !(sms && (input.value || input.getAttribute("data-empty") || input.getAttribute("data-standard")).length > ONE_SMS);
	}

	function editor(box) {
		window.slnMessageEditor(box, t.count);
	}

	/* ---------------------------------------------------------------- */
	/* Booking emails                                                   */
	/* ---------------------------------------------------------------- */

	document.querySelectorAll("[data-email]").forEach(editor);

	// The switch says "send", the saved setting says "do not send".
	var welcome = field("disable_new_user_welcome_email_on");
	if (welcome) {
		welcome.addEventListener("change", function () {
			field("disable_new_user_welcome_email").value = welcome.checked ? "0" : "1";
		});
	}

	var reminder = one('[data-email="reminder"]', document);
	if (reminder) {
		var remind = field("email_remind");
		var before = field("email_remind_interval");
		var showReminder = function () {
			one("[data-status]", reminder).classList.toggle("is-ready", remind.checked);
			write(one("[data-status-title]", reminder), remind.checked ? t.reminder.on : t.reminder.off);
			write(one("[data-status-text]", reminder), remind.checked ? before.options[before.selectedIndex].text + "." : t.reminder.offText);
		};
		remind.addEventListener("change", showReminder);
		window.jQuery(before).on("change", showReminder);
		showReminder();
	}

	/* ---------------------------------------------------------------- */
	/* Follow-ups and review requests                                   */
	/* ---------------------------------------------------------------- */

	// A Multi-Shops shop has the follow-up, and only a switch for review requests.
	if (!followup) {
		return;
	}

	var interval = field("follow_up_interval");
	var url = field("custom_feedback_url");

	function showFollowup() {
		one("[data-habit]", followup).hidden = interval.value !== "custom";
		show(followup, t.followup, function () {
			return interval.options[interval.selectedIndex].text + ".";
		});
	}
	function showReviews() {
		one("[data-no-link]", reviews).hidden = url.value.trim() !== "";
		show(reviews, t.reviews, function () {
			return url.value.trim() ? t.linkOwn : t.linkSite;
		});
	}

	[[followup, showFollowup], [reviews, showReviews]].filter(function (pair) {
		return pair[0];
	}).forEach(function (pair) {
		editor(pair[0]);
		pair[0].addEventListener("input", pair[1]);
		pair[0].addEventListener("change", pair[1]);
		pair[1]();
	});
	// The menu is a select2: its changes only reach jQuery listeners.
	window.jQuery(interval).on("change", showFollowup);

	if (!reviews) {
		return;
	}

	/* ---------------------------------------------------------------- */
	/* Ask recent customers now                                         */
	/* ---------------------------------------------------------------- */

	var check = one("[data-check]", reviews);
	var send = one("[data-send]", reviews);
	var result = one("[data-result]", reviews);
	var busy = false;

	// The server uses the saved settings, not what is on the screen.
	function state() {
		return JSON.stringify(["email", "sms"].map(function (name) {
			return channel(reviews, name);
		}).concat(url.value, field("feedback_email_subject").value, field("feedback_message").value));
	}
	var saved = state();

	function say(kind, text, list) {
		result.textContent = "";
		var note = document.createElement("div");
		note.className = "sbs-sms__note" + (kind ? " " + kind : "");
		note.appendChild(document.createTextNode(text));
		if (list && list.length) {
			var ul = document.createElement("ul");
			list.forEach(function (item) {
				var li = document.createElement("li");
				li.textContent = item;
				ul.appendChild(li);
			});
			note.appendChild(ul);
		}
		result.appendChild(note);
	}

	function ready() {
		if (state() !== saved) {
			say("is-warning", t.saveFirst);
			return false;
		}
		if (!channel(reviews, "email") && !channel(reviews, "sms")) {
			say("is-warning", t.needChannel);
			return false;
		}
		return true;
	}

	function ask(action, button, label) {
		var text = button.textContent;
		var data = new FormData();
		data.append("action", action);
		data.append("nonce", reviews.getAttribute("data-nonce"));
		busy = true;
		button.textContent = label;
		button.setAttribute("aria-disabled", "true");
		return fetch(t.url, { method: "POST", body: data, credentials: "same-origin" })
			.then(function (response) {
				return response.json();
			})
			.then(function (answer) {
				if (!answer || !answer.success) {
					var why = answer && answer.data;
					throw new Error((why && (why.message || (typeof why === "string" && why))) || t.failed);
				}
				return answer.data;
			})
			.catch(function (error) {
				say("is-bad", error instanceof SyntaxError || error instanceof TypeError ? t.failed : error.message);
				return null;
			})
			.then(function (answer) {
				busy = false;
				button.textContent = text;
				button.removeAttribute("aria-disabled");
				return answer;
			});
	}

	check.addEventListener("click", function () {
		send.hidden = true;
		if (busy || !ready()) {
			return;
		}
		ask("sln_preview_bulk_feedback", check, t.checking).then(function (answer) {
			if (!answer) {
				return;
			}
			if (!answer.count) {
				say("", t.nobody);
				return;
			}
			say("", answer.count === 1 ? t.foundOne : t.foundMany.replace("%d", answer.count));
			send.textContent = answer.count === 1 ? t.sendOne : t.sendMany.replace("%d", answer.count);
			send.hidden = false;
		});
	});

	send.addEventListener("click", function () {
		if (busy || !ready()) {
			return;
		}
		ask("sln_send_bulk_feedback", send, t.sending).then(function (answer) {
			if (answer) {
				say(answer.errors ? "is-warning" : "is-good", answer.message, answer.error_details);
			}
			// Counted again before the next time.
			send.hidden = true;
			check.focus();
		});
	});

	// The number is no longer sure once a setting changes.
	["input", "change"].forEach(function (type) {
		reviews.addEventListener(type, function () {
			if (!busy) {
				send.hidden = true;
				result.textContent = "";
			}
		});
	});
})();
