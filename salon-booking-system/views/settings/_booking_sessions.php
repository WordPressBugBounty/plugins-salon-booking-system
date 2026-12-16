<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Customers per session and session length in the new admin design.
 *
 * @var SLN_Admin_SettingTabs_BookingTab $this
 */
SLN_Admin_SettingsSection::open('sln-customers_per_session', __('Customers per session', 'salon-booking-system'), __('How many people you can attend during a single time/session?', 'salon-booking-system'));
SLN_Admin_SettingsSection::select('parallels_hour', array_combine(range(1, 1000), range(1, 1000)), $this->getOpt('parallels_hour'), array(
	'label' => __('Customers at the same time', 'salon-booking-system'),
	'help'  => __('The most customers who can book the same time.', 'salon-booking-system'),
	'attrs' => array('data-sbs-control' => 'stepper'),
));
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open('sln-session_average_duration', __('Session average duration', 'salon-booking-system'), __('The time between one start time and the next on the booking form.', 'salon-booking-system'));
$intervals = SLN_Enum_Interval::toArray();
SLN_Admin_SettingsSection::select('interval', array_combine($intervals, $intervals), $this->getOpt('interval') ? $this->getOpt('interval') : 15, array(
	'label' => __('Minutes per session', 'salon-booking-system'),
	'help'  => __('Choose the length of your shortest service.', 'salon-booking-system'),
));
SLN_Admin_SettingsSection::close();
