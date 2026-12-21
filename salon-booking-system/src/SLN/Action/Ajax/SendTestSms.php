<?php

/**
 * "Send test" of the SMS settings in admin UI v2. It sends one message with the
 * details on the screen and saves nothing.
 */
class SLN_Action_Ajax_SendTestSms extends SLN_Action_Ajax_Abstract
{
	public function execute()
	{
		if (!$this->authorizeSalonAjax(apply_filters('salonviews/settings/capability', 'manage_salon_settings'))) {
			return $this->error(__('Your session has expired. Reload the page and try again.', 'salon-booking-system'));
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked by authorizeSalonAjax() above.
		$number = isset($_POST['number']) ? sanitize_text_field(wp_unslash($_POST['number'])) : '';
		$message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys and tokens must reach the provider unchanged; sendTest() keeps only the known keys.
		$details = isset($_POST['details']) && is_array($_POST['details']) ? wp_unslash($_POST['details']) : array();
		// phpcs:enable
		// A Multi-Shops shop that uses the provider of the general settings: test with the saved ones.
		$saved = (bool) filter_input(INPUT_POST, 'saved', FILTER_VALIDATE_BOOLEAN);
		if ($saved) {
			$details = array();
		}

		if ($number === '' || $message === '') {
			return $this->error(__('Add a phone number and a message.', 'salon-booking-system'));
		}

		$provider = $saved ? (string) $this->plugin->getSettings()->get('sms_provider') : (isset($details['sms_provider']) && is_string($details['sms_provider']) ? $details['sms_provider'] : '');
		$labels = SLN_Enum_SmsProvider::toArray();
		if (!isset($labels[$provider])) {
			return $this->error(__('Choose a provider first.', 'salon-booking-system'));
		}

		$sms = $this->plugin->sms();
		if (!$sms->sendTest($number, $message, $details)) {
			// Twilio only answers "Authenticate" when the account or the token is wrong.
			return $this->error($provider === 'twilio' && $sms->getError() === 'Twilio: Authenticate'
				? __('Twilio did not recognize your details. Copy the Account SID and the Auth Token again.', 'salon-booking-system')
				: $sms->getError());
		}

		return array('success' => 1);
	}

	private function error($text)
	{
		return array('success' => 0, 'error' => wp_strip_all_tags($text));
	}
}
