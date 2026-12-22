<?php
class SLN_Admin_SettingTabs_BookingTab extends SLN_Admin_SettingTabs_AbstractTab {
	protected $fields = array(
		'confirmation',
		'reservation_interval_enabled', // algolplus
		'minutes_between_reservation', // algolplus
		'availabilities',
		'holidays', // algolplus
		'availability_mode',
		'do_not_nest_same_booking_services', // sequential multi-service bookings: no start-during-break chaining
		'nested_bookings_enabled', // nested bookings feature
		'multi_attendant_hold', // hold all assistants of a booking for its whole duration (default on)
		'cancellation_enabled', // algolplus
		'hours_before_cancellation', // algolplus
		'auto_trash_cancelled', // auto-trash cancelled bookings
		'attendance_tracking', // Revenue Guard attendance / no-show tracking (default on)
		'disabled',
		'disabled_message',
		'confirmation',
		'parallels_day',
		'parallels_hour',
		'hours_before_from',
		'hours_before_to',
		'interval',
		'auto_align_slots', // auto-align time slots to service duration
		'form_steps_alt_order',
		'multiple_customers_for_assistant',
		'rescheduling_disabled',
		'days_before_rescheduling',
		'enabled_one_click_booking', // never saved means on
		'one_click_min_bookings',
	);

	protected function validate() {
		if (!isset($this->submitted['disabled'])) {
			$this->submitted['disabled'] = 0;
		}

		$availability_mode = isset($this->submitted['availability_mode']) && $this->submitted['availability_mode'] !== ''
			? $this->submitted['availability_mode']
			: $this->settings->getAvailabilityMode();

		// Nesting logic options panel: High-end only (matches settings UI).
		if ($availability_mode !== 'highend') {
			$this->submitted['do_not_nest_same_booking_services'] = 0;
		} elseif (!isset($this->submitted['do_not_nest_same_booking_services'])) {
			$this->submitted['do_not_nest_same_booking_services'] = 0;
		}

		// Unset means ON (see SLN_Helper_Availability_MultiAttendantHold::isEnabled()):
		// only a High-end save with the switch off stores 0. The switch is on the page
		// once High-end is saved, so a save that turns the mode on can't have it.
		if ($availability_mode !== 'highend'
			|| ($this->settings->getAvailabilityMode() !== 'highend' && !isset($this->submitted['multi_attendant_hold']))) {
			$this->submitted['multi_attendant_hold'] = $this->settings->get('multi_attendant_hold');
		} elseif (!isset($this->submitted['multi_attendant_hold'])) {
			$this->submitted['multi_attendant_hold'] = 0;
		}

		if (SLN_Func::isProLocked()) {
			// licence not active: keep the PRO value (see AbstractTab::getSubmittedFields)
		} elseif (!defined('SLN_VERSION_PAY') || $availability_mode !== 'highend') {
			$this->submitted['nested_bookings_enabled'] = 0;
		} elseif (!isset($this->submitted['nested_bookings_enabled'])) {
			$this->submitted['nested_bookings_enabled'] = 0;
		}

		if (isset($this->submitted['availabilities'])) {
			$this->submitted['availabilities'] = SLN_Helper_AvailabilityItems::processSubmission(
				$this->submitted['availabilities']
			);
		}

		if (isset($this->submitted['holidays'])) {
			$this->submitted['holidays'] = SLN_Helper_HolidayItems::processSubmission($this->submitted['holidays']);
		}
	}

	protected function postProcess() {
		$this->plugin->getBookingCache()->refreshAll();
		if ($this->settings->getAvailabilityMode() != 'highend') {
			$repo = $this->plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE);
			foreach ($repo->getAll() as $service) {
				$service->setMeta('break_duration', SLN_Func::convertToHoursMins(0));
			}
		}
	}
}
?>
