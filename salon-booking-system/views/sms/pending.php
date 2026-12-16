<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * @var SLN_Plugin          $plugin
 * @var SLN_Wrapper_Booking $booking
 */

$message = __('Hi', 'salon-booking-system'). " [NAME],\n" . __('you reservation well be reviewd soon', 'salon-booking-system'). ",\n" .__('you\'ll recevi an email when approved.', 'salon-booking-system'). "\n [SALON NAME]";

$message = str_replace(
    array(
	'[NAME]',
	'[SALON NAME]',
	// '[DATE]',
	// '[TIME]',
	// '[PRICE]',
	// '[BOOKING ID]',
    ),
    array(
	$booking->getDisplayName(),
	$plugin->getSettings()->getSalonName($booking),
    ),
    $message
);


echo SLN_Service_Sms::prepareText($message);