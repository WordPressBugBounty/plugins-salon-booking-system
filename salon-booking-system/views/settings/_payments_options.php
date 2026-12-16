<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Payment options of the new admin design, one section each.
 * The classic design keeps its blocks in tab_payments_pro.php: field names and
 * stored values are the same.
 *
 * @var SLN_Admin_SettingTabs_PaymentsTab $this
 */
$is_pro = defined('SLN_VERSION_PAY');
$pro_section = array('pro' => true);

SLN_Admin_SettingsSection::open('sln-pay_later', __('Pay later', 'salon-booking-system'), __('Let customers pay at the salon instead of online.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::toggle('pay_cash', $this->getOpt('pay_cash'), array(
	'label' => __('Offer “Pay later”', 'salon-booking-system'),
	'help'  => __('Customers can book now and pay once they are at your salon.', 'salon-booking-system'),
	'was'   => __('Pay later Status', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-pay_a_deposit', __('Pay a deposit', 'salon-booking-system'), __('Ask for part of the price online, the rest at the salon.', 'salon-booking-system'), $pro_section);
?>
<div class="sbs-fields">
	<?php
	SLN_Admin_SettingsSection::select('pay_deposit', SLN_Enum_PaymentDepositType::toArray(), $this->settings->get('pay_deposit'), array(
		'label' => __('Deposit', 'salon-booking-system'),
		'help'  => __('Share of the booking total, or a fixed amount.', 'salon-booking-system'),
	));
	SLN_Admin_SettingsSection::text('pay_deposit_fixed_amount', $this->getOpt('pay_deposit_fixed_amount'), array(
		/* translators: %s: currency symbol */
		'label' => sprintf(__('Fixed amount (%s)', 'salon-booking-system'), html_entity_decode($this->settings->getCurrencySymbol(), ENT_QUOTES)),
		'help'  => __('Used when the deposit is set to “fixed”.', 'salon-booking-system'),
		'attrs' => array('data-relate-to' => SLN_Enum_PaymentDepositType::FIXED, 'inputmode' => 'decimal'),
	));
	?>
</div>
<?php
SLN_Admin_SettingsSection::toggle('enable_pay_deposit_advanced_rules', $is_pro ? $this->getOpt('enable_pay_deposit_advanced_rules') : 0, array(
	'label'  => __('Use advanced rules', 'salon-booking-system'),
	'help'   => __('Change the deposit by booking total or by date. Set the rules in the “Advanced rules” section, shown right below when this is on.', 'salon-booking-system'),
	'hidden' => false,
));
SLN_Admin_SettingsSection::close();
?>
<div class="sln-profeature<?php echo $is_pro ? '' : ' sln-profeature--disabled'; ?>">
	<?php include $this->plugin->getViewFile('settings/_tab_payments_pro_pay_deposit_advanced_rules'); ?>
</div>
<?php
SLN_Admin_SettingsSection::open('sln-tip_request', __('Tip request', 'salon-booking-system'), __('Let customers add a tip to their booking.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::toggle('pay_tip_request', $this->getOpt('pay_tip_request'), array(
	'label' => __('Ask for a tip', 'salon-booking-system'),
	'help'  => __('Adds a tip field to the summary, before the customer confirms.', 'salon-booking-system'),
	'was'   => __('Enable tip field', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-apply_transaction_fee', __('Apply a transaction fee', 'salon-booking-system'), __('Add an extra cost to every booking with a price.', 'salon-booking-system'), $pro_section);
?>
<div class="sbs-fields">
	<?php
	SLN_Admin_SettingsSection::text('pay_transaction_fee_amount', $this->getOpt('pay_transaction_fee_amount'), array(
		'label' => __('Fee amount', 'salon-booking-system'),
		'help'  => __('Only the number, no symbol. Leave it empty for no fee.', 'salon-booking-system'),
		'attrs' => array('inputmode' => 'decimal'),
	));
	SLN_Admin_SettingsSection::select('pay_transaction_fee_type', array(
		'percent' => __('Percentage', 'salon-booking-system'),
		'fixed'   => __('Fixed', 'salon-booking-system'),
	), $this->settings->get('pay_transaction_fee_type'), array(
		'label' => __('Fee type', 'salon-booking-system'),
		'help'  => __('A share of the total, or the same amount each time.', 'salon-booking-system'),
	));
	?>
</div>
<?php
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-prices_visibility', __('Prices visibility', 'salon-booking-system'), __('Show or hide prices on the booking form.', 'salon-booking-system'));
SLN_Admin_SettingsSection::toggle('hide_prices', $this->getOpt('hide_prices'), array(
	'label' => __('Hide prices', 'salon-booking-system'),
	'help'  => __('Customers do not see any price. If you hide prices, turn off online payment as well.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-pending_payment_email', __('Pending payment email', 'salon-booking-system'), __('The email sent while a booking still has to be paid.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::toggle('disable_first_pending_payment_email_to_customer', $this->getOpt('disable_first_pending_payment_email_to_customer'), array(
	'label' => __('Do not send the first email', 'salon-booking-system'),
	'help'  => __('The customer gets no “pending payment” email right after booking.', 'salon-booking-system'),
	'was'   => __('Disable the first email sent to the customer', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-minimum_order_amount', __('Minimum order amount', 'salon-booking-system'), __('Refuse online bookings below a certain total.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::text('pay_minimum_order_amount', $this->getOpt('pay_minimum_order_amount'), array(
	/* translators: %s: currency symbol */
	'label' => sprintf(__('Minimum amount (%s)', 'salon-booking-system'), html_entity_decode($this->settings->getCurrencySymbol(), ENT_QUOTES)),
	'help'  => __('Only the number, no symbol. Leave it empty for no minimum.', 'salon-booking-system'),
	'attrs' => array('inputmode' => 'decimal'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-unpaid_reservations', __('Unpaid reservations', 'salon-booking-system'), __('Free the slot when a booking is not paid in time.', 'salon-booking-system'), $pro_section);
SLN_Admin_SettingsSection::toggle('pay_offset_enabled', $this->getOpt('pay_offset_enabled'), array(
	'label' => __('Cancel unpaid bookings automatically', 'salon-booking-system'),
	'help'  => __('Also cancels bookings still waiting for your confirmation.', 'salon-booking-system'),
	'was'   => __('Enable cancellation', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::select('pay_offset', array(
	'3'    => '3m',
	'15'   => '15m',
	'30'   => '30m',
	'60'   => '1h',
	'120'  => '2h',
	'360'  => '6h',
	'720'  => '12h',
	'1440' => '24h',
	'2880' => '48h',
), $this->settings->get('pay_offset'), array(
	'label' => __('Cancel after', 'salon-booking-system'),
	'help'  => __('Pending bookings are cancelled after this time, counted from when they were made.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();

$tax_on = $is_pro && $this->getOpt('enable_booking_tax_calculation');
$tax_mode = $this->getOpt('enter_tax_price') ?: 'inclusive';
SLN_Admin_SettingsSection::open('sln-enable_booking_tax_calculation', __('Tax', 'salon-booking-system'), __('Show the tax on your bookings.', 'salon-booking-system'), $pro_section);
// js/admin.js shows and hides the row that follows the one with the switch.
SLN_Admin_SettingsSection::toggle('enable_booking_tax_calculation', $tax_on, array(
	'label'  => __('Calculate the tax', 'salon-booking-system'),
	'help'   => __('Used for every service.', 'salon-booking-system'),
	'was'    => __('Enable TAX calculation', 'salon-booking-system'),
	'hidden' => false,
));
?>
<div class="row<?php echo $tax_on ? '' : ' hide'; ?>">
	<div class="col-xs-12">
		<fieldset class="sbs-choice">
			<legend><?php esc_html_e('Your prices', 'salon-booking-system'); ?></legend>
			<?php
			foreach (array(
				'inclusive' => __('Already include the tax', 'salon-booking-system'),
				'exclusive' => __('Do not include the tax: it is added to the total', 'salon-booking-system'),
			) as $mode => $label) :
				$radio_id = SLN_Form::makeID("salon_settings_availability_mode--[$mode]");
				?>
			<div class="sbs-choice__item">
				<input type="radio" name="salon_settings[enter_tax_price]" id="<?php echo esc_attr($radio_id); ?>" value="<?php echo esc_attr($mode); ?>"<?php checked($tax_mode, $mode); ?>>
				<label for="<?php echo esc_attr($radio_id); ?>"><?php echo esc_html($label); ?></label>
			</div>
			<?php endforeach; ?>
		</fieldset>
		<?php
		SLN_Admin_SettingsSection::text('tax_value', $this->getOpt('tax_value'), array(
			'label' => __('Tax rate (%)', 'salon-booking-system'),
			'type'  => 'number',
			'attrs' => array('placeholder' => '0.00', 'step' => '0.001'),
		));
		?>
	</div>
</div>
<?php
SLN_Admin_SettingsSection::close();
