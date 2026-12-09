<?php // algolplus
class SLN_Action_Ajax_MyAccountDetails extends SLN_Action_Ajax_Abstract
{
	/**
	 * Account sections this endpoint may render on its own. Anything else in
	 * args[part] is refused: the value used to be pasted into shortcode text,
	 * so "history][other_shortcode]" ran any shortcode on the site.
	 */
	const ALLOWED_PARTS = array('history');

	public function execute()
	{
		if (!is_user_logged_in()) {
			return array( 'redirect' => wp_login_url());
		}

		$nonce = isset($_REQUEST['security']) ? sanitize_text_field(wp_unslash($_REQUEST['security'])) : '';
		if ($nonce === '' || !wp_verify_nonce($nonce, 'ajax_post_validation')) {
			return array(
				'content' => '',
				'errors'  => array(__('Invalid security token. Please refresh the page and try again.', 'salon-booking-system')),
			);
		}

		$args = array();

		if (isset($_POST['args']) && is_array($_POST['args'])) {
			if (!empty($_POST['args']['page'])) {
				$args['page'] = max(1, absint($_POST['args']['page']));
			}

			if (!empty($_POST['args']['part'])) {
				$part = sanitize_key(wp_unslash($_POST['args']['part']));
				if (!in_array($part, self::ALLOWED_PARTS, true)) {
					return array(
						'content' => '',
						'errors'  => array(__('Invalid request.', 'salon-booking-system')),
					);
				}
				$args['part'] = $part;
				if (!isset($args['page'])) {
					$args['page'] = 1;
				}
			}
		}

		// Render the account details directly with validated attributes; never
		// build shortcode text from request data and pass it to do_shortcode().
		return array('content' => (string) SLN_Shortcode_SalonMyAccount_Details::create($args));
	}
}
