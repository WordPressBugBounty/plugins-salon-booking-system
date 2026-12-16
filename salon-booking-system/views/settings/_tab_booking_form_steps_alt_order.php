<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $plugin SLN_Plugin
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
?>

<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	SLN_Admin_SettingsSection::open('sln-booking_steps_order', __('Booking steps order', 'salon-booking-system'), __('What customers choose first on the booking form.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_SettingsSection::set('form_steps_alt_order', $helper->getOpt('form_steps_alt_order'), array(
			'label' => __('Choose the date and time last', 'salon-booking-system'),
			'help' => __('On: services, assistant, date and time. Off: date and time, services, assistant.', 'salon-booking-system'),
			'was' => __('Change order', 'salon-booking-system'),
		));
		?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
    <div id="sln-booking_steps_order" class="sln-box sln-box--main sln-box--haspanel">
        <h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Booking steps order', 'salon-booking-system');?></h2>
        <div class="collapse sln-box__panelcollapse">
        <div class="row">
            <div class="col-xs-12 col-sm-4 form-group sln-checkbox">
                <?php $helper->row_input_checkbox(
	'form_steps_alt_order',
	__('Change order', 'salon-booking-system'),
	array('help' => '')
);?>
            </div>
            <div class="col-xs-12 col-sm-4 form-group sln-box-maininfo align-top">
                <p class="sln-box-info"><?php esc_html_e('Selecting this option the booking process will follow this order: A - Services B - Assistants C - Date/Time',
	'salon-booking-system', 'salon-booking-system')?></p>
            </div>
        </div>
    </div>
    </div>