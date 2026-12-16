<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $plugin SLN_Plugin
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
$hoursBeforeCancellation = $plugin->getSettings()->get('hours_before_cancellation');
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	$sln_times = array(
		'0.1667' => __('10 minutes', 'salon-booking-system'),
		'0.25'   => __('15 minutes', 'salon-booking-system'),
		'0.3333' => __('20 minutes', 'salon-booking-system'),
		'0.5'    => __('30 minutes', 'salon-booking-system'),
		'0.6667' => __('40 minutes', 'salon-booking-system'),
	);
	foreach (array(1, 2, 3, 5, 12, 24, 48, 72) as $sln_hour) {
		$sln_times[(string) $sln_hour] = SLN_Admin_SettingsSection::hoursLabel($sln_hour);
	}
	SLN_Admin_SettingsSection::open('sln-user_booking_cancellation', __('User booking cancellation', 'salon-booking-system'), __('Let customers cancel on their own, and choose until when.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_SettingsSection::set('cancellation_enabled', $helper->getOpt('cancellation_enabled'), array(
			'label' => __('Customers can cancel their bookings', 'salon-booking-system'),
			'help' => __('From their account page, after they log in. You and the customer get an email.', 'salon-booking-system'),
			'was' => __('Booking cancellation', 'salon-booking-system'),
		));
		?>
	</div>
	<div class="sbs-rules-set__more" data-when="cancellation_enabled">
		<?php
		if (!$plugin->getSettings()->getBookingmyaccountPageId()) {
			include $plugin->getViewFile('settings/_booking_no_account_page');
		}
		SLN_Admin_SettingsSection::select('hours_before_cancellation', SLN_Admin_SettingsSection::withHours($sln_times, $hoursBeforeCancellation), $hoursBeforeCancellation, array(
			'label' => __('Until how long before the appointment', 'salon-booking-system'),
			'help' => __('After that, customers have to contact you. Was “Time in advance”.', 'salon-booking-system'),
		));
		?>
	</div>
	<div class="sbs-sms__part">
		<div class="sbs-sms__sets is-first">
			<?php
			SLN_Admin_SettingsSection::set('auto_trash_cancelled', $helper->getOpt('auto_trash_cancelled'), array(
				'label' => __('Move cancelled bookings to the trash', 'salon-booking-system'),
				'help' => __('Also the ones you cancel. They leave the calendar; you can restore them from the trash.', 'salon-booking-system'),
				'was' => __('Auto-trash cancelled bookings', 'salon-booking-system'),
			));
			?>
		</div>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-user_booking_cancellation" class="sln-box sln-box--main sln-box--haspanel">
<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('User booking cancellation', 'salon-booking-system');?></h2>
<div class="collapse sln-box__panelcollapse">
<div class="row">
    <div class="col-xs-12 col-sm-8 col-md-4 form-group sln-checkbox">
        <?php $helper->row_input_checkbox(
	'cancellation_enabled',
	__('Booking cancellation', 'salon-booking-system'),
	array('help' => __('Select this option if you want your users able to cancel a booking from the front-end.', 'salon-booking-system'))
);?>
    </div>
    <div class="col-xs-12 col-sm-8 col-md-4 form-group sln-checkbox">
        <?php $helper->row_input_checkbox(
	'auto_trash_cancelled',
	__('Auto-trash cancelled bookings', 'salon-booking-system'),
	array('help' => __('Automatically move cancelled bookings to trash. They will no longer appear in the calendar but can still be restored from the trash.', 'salon-booking-system'))
);?>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-4 form-group sln-select ">
        <label><?php esc_html_e('Time in advance', 'salon-booking-system');?></label>
        <?php $field = "salon_settings[hours_before_cancellation]";?>
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo SLN_Form::fieldSelect(
	$field,
	array(
		'0.1667' => __('10 minutes', 'salon-booking-system'),
		'0.25' => __('15 minutes', 'salon-booking-system'),
		'0.3333' => __('20 minutes', 'salon-booking-system'),
		'0.5' => __('30 minutes', 'salon-booking-system'),
		'0.6667' => __('40 minutes', 'salon-booking-system'),
		'1' => '1h',
		'2' => '2h',
		'3' => '3h',
		'5' => '5h',
		'12' => '12h',
		'24' => '24h',
		'48' => '48h',
		'72' => '72h',
	),
    esc_attr($hoursBeforeCancellation),
	array(),
	true
) ?>
        <p class="help-block"><?php esc_html_e('How much time before the appointment the cancellation is still allowed', 'salon-booking-system')?></p>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-4 sln-box-maininfo  align-top">
        <p class="sln-box-info"><?php esc_html_e('Users once logged in inside the MY ACCOUNT BOOKING page will be able to see the list of their upcoming reservations and eventually Cancel them. An email notification will be sent to you and to the customers.', 'salon-booking-system');?></p>
    </div>
</div>
</div>
</div>