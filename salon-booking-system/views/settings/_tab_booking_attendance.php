<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	SLN_Admin_SettingsSection::open('sln-attendance_tracking', __('Attendance tracking', 'salon-booking-system'), __('Keep note of who came and who didn’t.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_SettingsSection::set('attendance_tracking', $helper->getOpt('attendance_tracking', 1), array(
			'label' => __('Ask if the customer came', 'salon-booking-system'),
			'help' => __('After an appointment you can mark it as attended or no-show. You also get a reminder in the calendar and the reports on lost income.', 'salon-booking-system'),
			'was' => __('Track attendance (no-shows)', 'salon-booking-system'),
		));
		?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-attendance_tracking" class="sln-box sln-box--main sln-box--haspanel">
    <h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Attendance tracking', 'salon-booking-system');?></h2>
    <div class="collapse sln-box__panelcollapse">
    <div class="row">
	<div class="col-xs-12 col-sm-6 col-md-4 form-group sln-checkbox">
	    <?php $helper->row_input_checkbox(
	'attendance_tracking',
	__('Track attendance (no-shows)', 'salon-booking-system'),
	array('default' => 1)
);?>
	</div>
	<div class="col-xs-12 col-sm-6 col-md-8 sln-box-maininfo  align-top">
	    <p class="sln-box-info"><?php esc_html_e('When enabled, past appointments ask you to confirm whether the customer showed up: you will see a reminder in the calendar, an attended / no-show control on each booking and the lost-revenue reports. Disable it if you do not track no-shows.', 'salon-booking-system');?></p>
	</div>
    </div>
</div>
</div>
