<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Links with an auto-login token that go out in customer messages.
 */
class SLN_Helper_CustomerLoginLink
{
	/**
	 * Feedback link: with a login token only for the booking's own customer
	 * account, otherwise the plain My Account page (the visitor logs in).
	 *
	 * @param SLN_Wrapper_Customer|null $customer
	 * @param SLN_Wrapper_Booking       $booking
	 * @return string
	 */
	public static function feedbackUrl($customer, $booking)
	{
		$url = $customer ? $customer->getLoginUrl($booking, array('feedback_id' => $booking->getId())) : '';
		if ($url !== '') {
			return $url;
		}
		$pageId = SLN_Plugin::getInstance()->getSettings()->getBookingmyaccountPageId();

		return $pageId ? get_permalink($pageId) : home_url('/');
	}
}
