<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @var $helper SLN_Admin_Settings
 */
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
?>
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
