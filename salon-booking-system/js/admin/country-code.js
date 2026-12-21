/**
 * Country code menu with flags on the SMS settings (#salon_settings_sms_prefix).
 * Used by customSettings.js and sms-settings.js, also on pages that have their own
 * copy of the SMS settings (a Multi-Shops shop).
 */
function sln_initCountryCodeSelector($, $providerSection) {
    var $input = $providerSection.find("#salon_settings_sms_prefix");
    
    if ($input.length === 0) {
        return; // Field not found in this section
    }
    
    var input = $input[0];
    
    // Destroy existing intlTelInput instance if any.
    // We enqueue the VANILLA build (intlTelInput.min.js), not the jQuery plugin,
    // so the previous $(input).intlTelInput("destroy") call always threw and was
    // swallowed - leaving a stale instance bound to a detached node. Use the
    // instance's own destroy() (stored on the element below as input.intlTelInput).
    if (input.intlTelInput && typeof input.intlTelInput.destroy === "function") {
        try {
            input.intlTelInput.destroy();
        } catch(e) {
            // Ignore if destroy fails
        }
    }
    
    function getCountryCodeByDialCode(dialCode) {
        if (!window.intlTelInputGlobals || !window.intlTelInputGlobals.getCountryData) {
            return '';
        }
        var countryData = window.intlTelInputGlobals.getCountryData();
        var countryCode = '';
        countryData.forEach(function(data) {
           if (data.dialCode == dialCode) {
               countryCode = data.iso2;
           }
        });
        return countryCode;
    }
    
    // Initialize intlTelInput on the visible field
    var iti = window.intlTelInput(input, {
        initialCountry: getCountryCodeByDialCode(($(input).val() || '').replace('+', '')),
    });
    
    // Store reference to the instance
    input.intlTelInput = iti;
    
    // Update the field value when country changes
    input.addEventListener("countrychange", function() {
        if (iti.getSelectedCountryData().dialCode) {
            $(input).val('+' + iti.getSelectedCountryData().dialCode);
        }
    });

    // Block manual typing/paste so the dial code only changes via the flag
    // selector (preserves SBP-2419's intent now that we can't use readonly).
    // Tab is allowed so keyboard navigation still works.
    $input
        .off("keydown.slnCountryCode paste.slnCountryCode drop.slnCountryCode")
        .on("keydown.slnCountryCode", function(e) {
            if (e.key === "Tab" || e.keyCode === 9) {
                return;
            }
            e.preventDefault();
        })
        .on("paste.slnCountryCode drop.slnCountryCode", function(e) {
            e.preventDefault();
        });
}
