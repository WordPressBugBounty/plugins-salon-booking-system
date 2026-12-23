<?php // algolplus

class SLN_Action_Ajax_SalonCalendar extends SLN_Action_Ajax_Abstract
{
	private $errors = array();

	public function execute()
	{
            $nonce = isset($_REQUEST['security']) ? sanitize_text_field(wp_unslash($_REQUEST['security'])) : '';
            if ($nonce === '' || !wp_verify_nonce($nonce, 'ajax_post_validation')) {
                return array('errors' => array(__('Invalid security token. Please refresh the page and try again.', 'salon-booking-system')));
            }

            // Attributes come from the signed token the shortcode printed. Without a
            // valid token, the request's own attributes are used but can never make
            // the calendar public: visibility is the site owner's choice, not the visitor's.
            // The token is tied to its page: once that page is unpublished, deleted or no
            // longer has a public calendar written by a salon manager, it stops working.
            $token  = isset($_REQUEST['attrs_token']) ? sanitize_text_field(wp_unslash($_REQUEST['attrs_token'])) : '';
            $signed  = SLN_Shortcode_SalonCalendar::verifySignedAttrs($token);
            $postId  = 0;
            $expires = null;
            if ($signed !== null) {
                $atts    = $signed['attrs'];
                $postId  = $signed['post_id'];
                $expires = $signed['expires'];
            } else {
                $atts = SLN_Shortcode_SalonCalendar::normalizeAttrs(isset($_REQUEST['attrs']) && is_array($_REQUEST['attrs']) ? map_deep(wp_unslash($_REQUEST['attrs']), 'sanitize_text_field') : array());
                unset($atts['visibility']);
            }

            if (!SLN_Shortcode_SalonCalendar::canView($atts)) {
                return is_user_logged_in() ? array('errors' => array(__('You are not allowed to view this calendar.', 'salon-booking-system'))) : array( 'redirect' => wp_login_url());
            }

            SLN_TimeFunc::startRealTimezone();

            $plugin = SLN_Plugin::getInstance();

            $obj    = new SLN_Shortcode_SalonCalendar($plugin, $atts, $postId, $expires);

            $ret    = array();
            $ret['content'] = $obj->getContent();

            if ($errors = $this->getErrors()) {
		$ret = compact('errors');
            } else {
                $ret['success'] = 1;
            }

            SLN_TimeFunc::endRealTimezone();

            return $ret;
	}

	protected function addError($err)
	{
		$this->errors[] = $err;
	}

	public function getErrors()
	{
		return $this->errors;
	}
}
