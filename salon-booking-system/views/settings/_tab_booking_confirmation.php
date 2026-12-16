<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	SLN_Admin_SettingsSection::open('sln-booking_manual_confirmation', __('Booking manual confirmation', 'salon-booking-system'), __('Decide if you want to approve each booking yourself.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_SettingsSection::set('confirmation', $helper->getOpt('confirmation'), array(
			'label' => __('Confirm each booking yourself', 'salon-booking-system'),
			'help' => __('New online bookings wait until you confirm them.', 'salon-booking-system'),
			'was' => __('Booking confirmation', 'salon-booking-system'),
		));
		?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-booking_manual_confirmation" class="sln-box sln-box--main sln-box--haspanel">
    <h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Booking manual confirmation', 'salon-booking-system');?></h2>
    <div class="collapse sln-box__panelcollapse">
    <div class="row">
	<div class="col-xs-12 col-sm-6 col-md-4 form-group sln-checkbox">
	    <?php $helper->row_input_checkbox(
	'confirmation',
	__('Booking confirmation', 'salon-booking-system'),
	array('help' => '')
);?>
	</div>
	<div class="col-xs-12 col-sm-6 col-md-4 sln-box-maininfo  align-top">
	    <p class="sln-box-info"><?php esc_html_e('Select this option to manually confirm each booking.', 'salon-booking-system');?></p>
	</div>
    </div>
</div>
</div>
