<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $plugin SLN_Plugin
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
$hoursBeforeRescheduling = $plugin->getSettings()->get('days_before_rescheduling');
// Migrate legacy day-based stored values to hours on display
$sln_legacy_to_hours = array('1' => '24', '2' => '48', '3' => '72', '7' => '168', '14' => '336');
if (isset($sln_legacy_to_hours[$hoursBeforeRescheduling])) {
	$hoursBeforeRescheduling = $sln_legacy_to_hours[$hoursBeforeRescheduling];
}
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	$sln_times = array();
	foreach (array(6, 12, 24, 48, 72, 168, 336) as $sln_hour) {
		$sln_times[(string) $sln_hour] = SLN_Admin_SettingsSection::hoursLabel($sln_hour);
	}
	SLN_Admin_SettingsSection::open('sln-booking_rescheduling', __('Booking rescheduling', 'salon-booking-system'), __('Let customers move a booking to another time, and choose until when.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_EntityForm::toggle(array(
			'name' => 'salon_settings[rescheduling_disabled]',
			'on' => $helper->getOpt('rescheduling_disabled'),
			'reverse' => true,
			'label' => __('Customers can move their bookings', 'salon-booking-system'),
			'help' => __('From their account page, for confirmed or paid bookings. You and the customer get an email.', 'salon-booking-system'),
			'was' => __('Disable reschedule', 'salon-booking-system'),
		));
		?>
	</div>
	<div class="sbs-rules-set__more" data-when="rescheduling_disabled_on">
		<?php
		if (!$plugin->getSettings()->getBookingmyaccountPageId()) {
			include $plugin->getViewFile('settings/_booking_no_account_page');
		}
		SLN_Admin_SettingsSection::select('days_before_rescheduling', SLN_Admin_SettingsSection::withHours($sln_times, $hoursBeforeRescheduling), $hoursBeforeRescheduling, array(
			'label' => __('Until how long before the appointment', 'salon-booking-system'),
			'help' => __('After that, customers have to contact you. Was “Time in advance”.', 'salon-booking-system'),
		));
		?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-booking_rescheduling" class="sln-box sln-box--main sln-box--haspanel">
<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Booking rescheduling', 'salon-booking-system');?></h2>
<div class="collapse sln-box__panelcollapse">
	<div class="row">
    <div class="col-xs-12 col-sm-8 col-md-4 form-group sln-checkbox">
        <?php $helper->row_input_checkbox(
	'rescheduling_disabled',
	__('Disable reschedule', 'salon-booking-system'),
	array('help' => __('Select this option if you want disable the RESCHEDULE feature.', 'salon-booking-system'))
);?>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-4 form-group sln-select ">
        <label><?php esc_html_e('Time in advance', 'salon-booking-system');?></label>
        <?php $field = "salon_settings[days_before_rescheduling]";?>
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo SLN_Form::fieldSelect(
	$field,
	array(
		'6'   => '6 '  . esc_html__('hours', 'salon-booking-system'),
		'12'  => '12 ' . esc_html__('hours', 'salon-booking-system'),
		'24'  => '1 '  . esc_html__('day', 'salon-booking-system'),
		'48'  => '2 '  . esc_html__('days', 'salon-booking-system'),
		'72'  => '3 '  . esc_html__('days', 'salon-booking-system'),
		'168' => '1 '  . esc_html__('week', 'salon-booking-system'),
		'336' => '2 '  . esc_html__('weeks', 'salon-booking-system'),
	),
	esc_attr($hoursBeforeRescheduling),
	array(),
	true
) ?>
        <p class="help-block"><?php esc_html_e('How many hours before the appointment the rescheduling is still allowed', 'salon-booking-system')?></p>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-4 sln-box-maininfo  align-top">
        <p class="sln-box-info"><?php esc_html_e('Users once logged in inside the MY ACCOUNT BOOKING page will be able to see the list of their upcoming confirmed or paid reservations and eventually RESCHEDULE them. An email notification will be sent to you and to the customers.', 'salon-booking-system');?></p>
    </div>
</div>
</div>
</div>