<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
/**
 * @var $plugin SLN_Plugin
 * @var $helper SLN_Admin_Settings
 *
 * Settings panel for the one-click booking / forecasting feature.
 */
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	SLN_Admin_SettingsSection::open('sln-one_click_booking', __('One-click booking', 'salon-booking-system'), __('Offer returning customers a booking like their usual one.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<?php if ($plugin->getSettings()->isForecastScreenDisabled()) : ?>
	<p class="sbs-sms__note is-warning"><?php
		printf(
			/* translators: %s: link to the Style settings */
			esc_html__('Customers don’t see this now, because the bookings forecast screen is off in %s.', 'salon-booking-system'),
			'<a href="' . esc_url(admin_url('admin.php?page=salon-settings&tab=style')) . '">' . esc_html__('Style', 'salon-booking-system') . '</a>'
		);
	?></p>
	<?php endif; ?>
	<div class="sbs-sms__sets is-first">
		<?php
		// Never saved means on (SLN_Settings::isOneClickBookingEnabled()).
		SLN_Admin_SettingsSection::set('enabled_one_click_booking', $helper->getOpt('enabled_one_click_booking', 1), array(
			'label' => __('Suggest a booking to returning customers', 'salon-booking-system'),
			'help' => __('The booking form opens with a suggested service and time, and customers confirm it in one click. They can also ask for a reminder email when it is time to book again.', 'salon-booking-system'),
			'was' => __('Enable one-click booking', 'salon-booking-system'),
		));
		?>
	</div>
	<div class="sbs-rules-set__more sbs-conn" data-when="enabled_one_click_booking">
		<?php
		SLN_Admin_SettingsSection::text('one_click_min_bookings', $plugin->getSettings()->getOneClickMinBookings(), array(
			'label' => __('Past bookings needed', 'salon-booking-system'),
			'help' => __('How many completed bookings a customer needs before they see a suggestion. Was “Minimum past bookings required”.', 'salon-booking-system'),
			'class' => 'sbs-conn__short',
			'type' => 'number',
			'attrs' => array('min' => '1', 'max' => '20', 'step' => '1', 'aria-describedby' => 'salon_settings_one_click_min_bookings_help'),
		));
		?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-one_click_booking" class="sln-box sln-box--main sln-box--haspanel">
    <h2 class="sln-box-title sln-box__paneltitle">
        <?php esc_html_e( 'One-click booking', 'salon-booking-system' ) ?>
    </h2>
    <div class="collapse sln-box__panelcollapse">
        <div class="row">

            <div class="col-xs-12 col-sm-8 col-md-4 form-group sln-checkbox">
                <?php $helper->row_input_checkbox(
                    'enabled_one_click_booking',
                    __( 'Enable one-click booking', 'salon-booking-system' ),
                    array(
                        'default' => 1, // never saved means on
                        'help' => __( 'When active, returning customers see a personalised booking proposal as the first step of the booking form, letting them confirm in one click. Guests see a login prompt.', 'salon-booking-system' ),
                    )
                ); ?>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-4 form-group">
                <label for="sln_one_click_min_bookings">
                    <?php esc_html_e( 'Minimum past bookings required', 'salon-booking-system' ) ?>
                </label>
                <input type="number"
                       id="sln_one_click_min_bookings"
                       name="salon_settings[one_click_min_bookings]"
                       value="<?php echo (int) $plugin->getSettings()->get( 'one_click_min_bookings' ) ?: 1 ?>"
                       min="1"
                       max="20"
                       class="sln-input form-control" />
                <p class="help-block">
                    <?php esc_html_e( 'Number of completed bookings a customer must have before the forecast step is shown. Default: 1.', 'salon-booking-system' ) ?>
                </p>
            </div>

        </div>
    </div>
</div>
