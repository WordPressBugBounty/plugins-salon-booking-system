<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Checkout options of the new admin design, one section each.
 * The classic design keeps its blocks in tab_checkout.php: field names and stored
 * values are the same.
 *
 * @var SLN_Admin_SettingTabs_CheckoutTab $this
 */
$limits = array('' => __('No limits', 'salon-booking-system')) + array_combine(range(1, 10), range(1, 10));
$pro_section = array('pro' => true, 'tooltip' => true);

SLN_Admin_SettingsSection::open('sln-advanced_discount_system', __('Advanced Discount System', 'salon-booking-system'), __('Create discounts and coupon codes for your customers.', 'salon-booking-system'));
SLN_Admin_SettingsSection::toggle('enable_discount_system', $this->getOpt('enable_discount_system'), array(
	'label' => __('Use discounts', 'salon-booking-system'),
	'help'  => __('Adds the Discounts page to the Salon menu.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

do_action('sln.views.settings.checkout.after_discount', $this);

$secondary = $this->settings->get('secondary_services_count');
SLN_Admin_SettingsSection::open('sln-services_selection_limit', __('Services selection limit', 'salon-booking-system'), __('How many services a customer can choose in one booking.', 'salon-booking-system'));
?>
<div class="sbs-fields">
	<?php
	SLN_Admin_SettingsSection::select('primary_services_count', $limits, $this->settings->get('primary_services_count'), array(
		'label' => __('Main services', 'salon-booking-system'),
	));
	SLN_Admin_SettingsSection::select('secondary_services_count', $limits, $secondary, array(
		'label' => __('Extra services', 'salon-booking-system'),
		'help'  => __('Offered after the main ones. They were called secondary services.', 'salon-booking-system'),
	));
	?>
</div>
<?php
// js/admin/settings.js shows and hides the row of this switch.
SLN_Admin_SettingsSection::toggle('is_secondary_services_selection_required', $this->getOpt('is_secondary_services_selection_required'), array(
	'label' => __('Extra services are required', 'salon-booking-system'),
	'help'  => __('The customer must choose exactly the number of extra services set above.', 'salon-booking-system'),
	'was'   => __('Make service selection required', 'salon-booking-system'),
	'class' => $secondary ? '' : 'hide',
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-booking_notes', __('Booking notes', 'salon-booking-system'), __('Terms and conditions, shown before the customer confirms.', 'salon-booking-system'));
?>
<div class="sbs-sms">
	<?php
	SLN_Admin_SettingsSection::message('gen_timetable', $this->getOpt('gen_timetable'), array(
		'label'    => __('Text on the summary step', 'salon-booking-system'),
		'standard' => __('If you are late, we keep your place for 15 minutes. After that, we may give it to someone else.', 'salon-booking-system'),
		'reset'    => __('Use an example text', 'salon-booking-system'),
		'empty'    => __('No text: customers see only the title “Terms & Conditions”.', 'salon-booking-system'),
		'html'     => true,
		'intro'    => __('Under the title “Terms & Conditions”', 'salon-booking-system'),
		'notes'    => array(__('It is also added to booking emails, as “Important notes”.', 'salon-booking-system')),
	));
	?>
</div>
<?php
SLN_Admin_SettingsSection::close();

$sln_phone = trim((string) $this->settings->get('gen_phone'));
SLN_Admin_SettingsSection::open('sln-last_step_note', __('Last step note', 'salon-booking-system'), __('What the customer reads after booking.', 'salon-booking-system'));
?>
<div class="sbs-sms">
	<?php if ($this->settings->get('confirmation')) : // views/shortcode/_salon_thankyou_alert.php ?>
	<p class="sbs-sms__note is-warning sbs-sms__above"><?php
		printf(
			/* translators: %s: link to the setting */
			esc_html__('Customers don’t see this text now. While you confirm each booking yourself, they read a standard message instead. You can change it in %s.', 'salon-booking-system'),
			'<a href="' . esc_url(admin_url('admin.php?page=salon-settings&tab=booking#sln-booking_manual_confirmation')) . '">' . esc_html__('Booking manual confirmation', 'salon-booking-system') . '</a>'
		);
	?></p>
	<?php endif; ?>
	<?php
	SLN_Admin_SettingsSection::message('last_step_note', $this->getOpt('last_step_note'), array(
		'label'    => __('Text on the “Thank you” page', 'salon-booking-system'),
		'standard' => __("You will receive a booking confirmation by email. If you do not receive it in 5 minutes, check your spam folder.\n\nTo change your reservation, please call [SALON PHONE] or write to [SALON EMAIL].", 'salon-booking-system'),
		'tags'     => array(
			'[SALON PHONE]' => __('Salon phone', 'salon-booking-system'),
			'[SALON EMAIL]' => __('Salon email', 'salon-booking-system'),
		),
		'example'  => array(
			'[SALON PHONE]' => $sln_phone,
			'[SALON EMAIL]' => (string) $this->settings->getSalonEmail(),
		),
		'needs'    => $sln_phone === '' ? array('[SALON PHONE]' => __('Your salon has no phone number yet, so the text has a gap. Add it in General.', 'salon-booking-system')) : array(),
		'html'     => true,
		'intro'    => __('With your contacts', 'salon-booking-system'),
	));
	?>
</div>
<?php
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-customer-fidelity-score', __('Customer fidelity score', 'salon-booking-system'), __('A score that grows with each booking.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::toggle('enable_customer_fidelity_score', $this->getOpt('enable_customer_fidelity_score'), array(
	'label' => __('Give customers a score', 'salon-booking-system'),
	'help'  => __('Based on how much they spend, how often they come and for how long they have been customers.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

$sln_redirect_delay = $this->settings->getThankyouRedirectDelay();
SLN_Admin_SettingsSection::open('sln-disable_summary_skip_countdown', __('Redirect to the “Thank you” page', 'salon-booking-system'), __('What happens after the booking confirmation.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::select('thankyou_redirect_delay', array(
	'0'     => __('Immediately', 'salon-booking-system'),
	'3'     => sprintf(__('After %d seconds', 'salon-booking-system'), 3),
	'5'     => sprintf(__('After %d seconds', 'salon-booking-system'), 5),
	'10'    => sprintf(__('After %d seconds', 'salon-booking-system'), 10),
	'15'    => sprintf(__('After %d seconds', 'salon-booking-system'), 15),
	'never' => __('Never: stay on the confirmation', 'salon-booking-system'),
), $sln_redirect_delay === null ? 'never' : (string) $sln_redirect_delay, array(
	'label' => __('Send customers to the “Thank you” page', 'salon-booking-system'),
	'help'  => __('The confirmation step shows the booking number and a countdown before the redirect.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();
