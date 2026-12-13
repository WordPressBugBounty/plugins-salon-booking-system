<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Assistant view: period an assistant is held by a multi-assistant booking
 * while a colleague works (see SLN_Helper_Availability_MultiAttendantHold).
 *
 * @var SLN_Wrapper_Booking $booking
 * @var string              $others   names of the assistants working meanwhile
 * @var DateTime            $holdFrom
 * @var DateTime            $holdTo
 */
$format = SLN_Plugin::getInstance()->format();
?>
<div class="day-event-item__calendar-day__header" style="display: flex;">
	<span class="day-event-item__booking_id" style="margin-right: 0.5rem;"><?php echo (int) $booking->getId(); ?></span>
	<span class="day-event-item__customer"><div class="day-event-item__customer-name"><?php echo esc_html($booking->getDisplayName()); ?></div></span>
</div>
<ul class="service_wrapper">
	<li>
		<span class="day-event-item__service"><?php
		if ($others !== '') {
			/* translators: %s: names of the assistants working on the booking meanwhile */
			echo esc_html(sprintf(__('Held: customer with %s', 'salon-booking-system'), $others));
		} else {
			esc_html_e('Held by this booking', 'salon-booking-system');
		}
		?></span>
		<span class="day-event-item__attendant"><span class="day-event-item__attendant_timing"><?php echo esc_html($format->time($holdFrom) . ' → ' . $format->time($holdTo)); ?></span></span>
	</li>
</ul>
