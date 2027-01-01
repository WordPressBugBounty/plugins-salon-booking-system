<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<!-- algolplus -->
<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
$cce = !$plugin->getSettings()->isCustomColorsEnabled();
// new booking form design: same look for the account (css/booking-form-v2.css, "My Account" section)
$slnV2 = SLN_Helper_BookingFormV2::isEnabled();?>
<div id="sln-salon" class="sln-bootstrap sln-salon--m sln-salon--account <?php if (!$cce) {
	echo ' sln-customcolors';
}
if ($slnV2) {
	echo ' sln-v2';
}?>"<?php if ($slnV2) {
	echo ' style="' . esc_attr(SLN_Helper_BookingFormV2::cssVariables()) . '"';
}?>>
	<div id="sln-salon__content" class="sln-bootstrap container-fluid">
		<div id="sln-salon-my-account" class="sln-account">
			<div id="sln-salon-my-account-content">
			</div>
		</div>
	</div>
</div>
<?php if(defined('SLN_SPECIAL_EDITION') && SLN_SPECIAL_EDITION): ?>
<div id="sln-plugin-credits" class="sln-credits"><?php esc_html_e('Proudly powered by', 'salon-booking-system') ?> <a target="_blanck" href="https://www.salonbookingsystem.com/?utm_source=plugin-credits&amp;utm_medium=booking-my-account&amp;utm_campaign=booking-my-account&amp;utm_id=plugin-credits"><?php esc_html_e('Salon Booking System', 'salon-booking-system'); ?></a></div>
<?php endif; ?>
