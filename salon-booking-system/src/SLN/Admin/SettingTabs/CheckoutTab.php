<?php
class SLN_Admin_SettingTabs_CheckoutTab extends SLN_Admin_SettingTabs_AbstractTab {
	protected $fields = array(
		'enabled_guest_checkout',
		'enabled_force_guest_checkout',
		'skip_checkout_if_logged_in',
		'enabled_fb_login',
		'fb_app_id',
		'fb_app_secret',
		'primary_services_count',
		'secondary_services_count',
		'is_secondary_services_selection_required',
		'enable_discount_system',
		'checkout_fields',
		'gen_timetable',
		'last_step_note',
		'disable_summary_skip_countdown',
		'thankyou_redirect_delay',
		//'enable_skip_summary_step',
	);

    protected function validate()
    {
        if (is_array($this->submitted['checkout_fields'])) {
            $this->submitted['checkout_fields'] = SLN_Enum_CheckoutFields::renameReservedKeys(
                $this->submitted['checkout_fields'],
                $this->settings->get('checkout_fields')
            );
        }

        // The v2 form sends thankyou_redirect_delay (0/3/5/10/15 or "never"); keep the
        // old flag in step so the classic form and the AI tool read the same choice.
        // The classic form sends only the flag, and the delay falls back to 15.
        $delay = $this->submitted['thankyou_redirect_delay'];
        if ($delay === null || $delay === '') {
            return;
        }
        if ($delay !== 'never' && !in_array((int) $delay, SLN_Settings::THANKYOU_REDIRECT_DELAYS, true)) {
            $delay = '15';
        }
        $this->submitted['thankyou_redirect_delay'] = $delay === 'never' ? 'never' : (string) (int) $delay;
        $this->submitted['disable_summary_skip_countdown'] = $delay === 'never' ? 1 : 0;
    }

    function postProcess()
    {
        SLN_Enum_CheckoutFields::refresh();
        if(SLN_Helper_Multilingual::isMultiLingual()){
            $labels = SLN_Enum_CheckoutFields::all()->labels();
            foreach ($labels as $key => $label){
                SLN_Helper_Multilingual::registerString($label);
            }
        }
    }
}
?>