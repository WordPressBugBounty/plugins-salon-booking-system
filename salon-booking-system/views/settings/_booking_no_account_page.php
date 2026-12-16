<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Customers cancel and move bookings on their account page: say when it is missing (admin UI v2).
 */
?>
<p class="sbs-sms__note is-warning"><?php
	printf(
		/* translators: %s: link to the Pages settings */
		esc_html__('You haven’t chosen the account page of your customers yet. Do it in %s.', 'salon-booking-system'),
		'<a href="' . esc_url(admin_url('admin.php?page=salon-settings&tab=general#sln-salon_booking_system_required_pages')) . '">' . esc_html__('Pages', 'salon-booking-system') . '</a>'
	);
?></p>
