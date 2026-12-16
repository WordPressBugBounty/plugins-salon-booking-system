/**
 * Admin UI v2: customer page (views/admin/_customer_v2.php): the save bar.
 * The bookings and their filters are plain links.
 */
jQuery(function () {
	"use strict";

	var form = document.getElementById("sln-customer-form");
	if (!form || !window.slnSaveBar) {
		return;
	}
	window.slnSaveBar({
		form: form,
		bar: document.querySelector(".sbs-save-bar"),
		submit: "[name=save]",
		unsaved: form.hasAttribute("data-unsaved"),
		// The country code and the number are one change.
		group: function (name) {
			return name.replace("_sln_sms_prefix", "_sln_phone");
		},
		i18n: JSON.parse(form.getAttribute("data-i18n")),
	});
});
