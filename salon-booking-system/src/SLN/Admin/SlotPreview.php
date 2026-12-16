<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch

use Salon\Util\Time;

/**
 * Admin UI v2: the "Slot preview" rail on Settings > Booking rules.
 *
 * Shows the start times one service gets on one day under the rules in
 * the form, including changes that are not saved yet. It runs the same
 * building blocks as the booking engine (SLN_Helper_Availability::getTimes
 * and SLN_Helper_Intervals::setDatetime): booking-interval steps, salon
 * opening hours, holidays, the booking window, the service's own hours,
 * the service-length check and "align slots to service length".
 *
 * Left out on purpose, and said so in the rail: existing bookings,
 * capacity, assistants' hours and nested-break allowances. They depend on
 * the day's bookings, not on these rules.
 *
 * Unsaved values are applied to the settings object in memory for this
 * request only and restored before the response; save() is never called.
 */
class SLN_Admin_SlotPreview
{
	const ACTION = 'sln_settings_slot_preview';
	const NONCE = 'sln_settings_slot_preview';
	const MAX_DAYS_SCAN = 62;

	/** Settings this preview reads; the only ones taken from the form. */
	private static $keys = array(
		'interval',
		'hours_before_from',
		'hours_before_to',
		'auto_align_slots',
		'availability_mode',
		'availabilities',
		'holidays',
	);

	/** @var SLN_Plugin */
	private $plugin;
	/** @var SLN_Settings */
	private $settings;
	private $interval;
	/** @var SLN_Helper_AvailabilityItems */
	private $avItems;
	/** @var SLN_Helper_HolidayItems */
	private $hItems;
	/** @var SLN_Helper_HoursBefore */
	private $window;

	public function __construct(SLN_Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->settings = $plugin->getSettings();
	}

	public static function registerAjax()
	{
		add_action('wp_ajax_' . self::ACTION, array(__CLASS__, 'ajax'));
	}

	public static function ajax()
	{
		check_ajax_referer(self::NONCE, 'nonce');
		if (!SLN_Action_InitScripts::isAdminUiV2()) {
			wp_send_json_error(null, 404);
		}
		if (!current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'))) {
			wp_send_json_error(null, 403);
		}

		$posted = isset($_POST['salon_settings']) && is_array($_POST['salon_settings'])
			? map_deep(wp_unslash($_POST['salon_settings']), 'sanitize_text_field')
			: array();
		$serviceId = isset($_POST['service']) ? absint($_POST['service']) : 0;
		$date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';

		$preview = new self(SLN_Plugin::getInstance());
		wp_send_json_success($preview->withOverrides($posted, function () use ($preview, $serviceId, $date) {
			return $preview->compute($serviceId, $date);
		}));
	}

	/**
	 * Primary services for the picker: id => "Name · 45 min".
	 *
	 * @return array
	 */
	public function getServiceOptions()
	{
		$repo = $this->plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE);
		$ret = array();
		foreach ($repo->sortByPosOrder($repo->getAllPrimary()) as $service) {
			$minutes = SLN_Func::getMinutesFromDuration($service->getDuration());
			$ret[$service->getId()] = $minutes
				/* translators: 1: service name, 2: duration in minutes */
				? sprintf(__('%1$s · %2$d min', 'salon-booking-system'), $service->getName(), $minutes)
				: $service->getName();
		}

		return $ret;
	}

	/**
	 * Runs $fn with the form's values applied in memory, then restores the
	 * saved ones whatever happens.
	 */
	public function withOverrides(array $posted, $fn)
	{
		$saved = array();
		foreach (self::$keys as $key) {
			$saved[$key] = $this->settings->get($key);
		}
		try {
			foreach (self::$keys as $key) {
				if (!array_key_exists($key, $posted)) {
					continue;
				}
				$value = $posted[$key];
				if ($key === 'availabilities') {
					$value = SLN_Helper_AvailabilityItems::processSubmission(is_array($value) ? $value : array());
				} elseif ($key === 'holidays') {
					$value = SLN_Helper_HolidayItems::processSubmission(is_array($value) ? $value : array());
				} elseif (is_array($value)) {
					continue;
				} else {
					$value = sanitize_text_field($value);
				}
				$this->settings->set($key, $value);
			}

			return call_user_func($fn);
		} finally {
			foreach ($saved as $key => $value) {
				$this->settings->set($key, $value);
			}
		}
	}

	/**
	 * @param int    $serviceId 0 = first service
	 * @param string $date      Y-m-d to start from; '' = first bookable day
	 * @return array
	 */
	public function compute($serviceId, $date)
	{
		$this->interval = max(1, (int) $this->settings->getInterval());
		$this->avItems = new SLN_Helper_AvailabilityItems($this->settings->get('availabilities'));
		$holidays = $this->settings->get('holidays') ?: array();
		$this->hItems = new SLN_Helper_HolidayItems(array_merge($holidays, $this->settings->getDailyHolidayItems()));
		$this->window = new SLN_Helper_HoursBefore($this->settings);

		$service = $this->findService($serviceId);
		$duration = $service ? SLN_Func::getMinutesFromDuration($service->getDuration()) : 0;
		$format = $this->plugin->format();

		$from = $this->window->getFromDate();
		$to = $this->window->getToDate();
		$ret = array(
			'service' => $service ? (int) $service->getId() : 0,
			'window' => array(
				'from' => $format->date($from) . ', ' . $format->time($from),
				'to' => $format->date($to),
			),
		);

		$start = $this->parseDate($date);
		if (!$start || $start < $this->dayOf($from)) {
			$start = $this->dayOf($from);
		}

		$day = $this->findDay($start, 1, $service, $duration);
		if (!$day) {
			$ret['day'] = null;
			$ret['message'] = __('This service has no start time in the booking window. Check the opening hours, holidays and the service length.', 'salon-booking-system');

			return $ret;
		}

		$slots = $this->daySlots($day, $service, $duration);
		$prev = (clone $day)->modify('-1 day');
		$next = (clone $day)->modify('+1 day');
		$prevDay = $prev >= $this->dayOf($from) ? $this->findDay($prev, -1, $service, $duration) : null;
		$nextDay = $this->findDay($next, 1, $service, $duration);

		$ret['day'] = array(
			'date' => $day->format('Y-m-d'),
			'label' => date_i18n('l j F', $day->getTimestamp()),
			'prev' => $prevDay ? $prevDay->format('Y-m-d') : null,
			'next' => $nextDay ? $nextDay->format('Y-m-d') : null,
		);
		$ret['times'] = $slots['times'];
		$ret['notes'] = $this->notes($slots, $duration);

		return $ret;
	}

	/**
	 * @return array times (labels), and the labels each rule removed
	 */
	private function daySlots(DateTime $day, $service, $duration)
	{
		$from = $this->window->getFromDate();
		$to = $this->window->getToDate();
		$svcItems = $this->serviceItems($service);

		$open = array();
		$hidden = array('notice' => array(), 'service' => array(), 'length' => array(), 'align' => array());
		foreach (SLN_Func::getMinutesIntervals($this->interval) as $hm) {
			$d = new SLN_DateTime($day->format('Y-m-d') . ' ' . $hm);
			if (!$this->avItems->isValidDatetime($d) || !$this->hItems->isValidDatetime($d)) {
				continue;
			}
			if ($d < $from || $d > $to) {
				$hidden['notice'][] = $hm;
				continue;
			}
			if ($svcItems && !$svcItems->isValidDatetime($d)) {
				$hidden['service'][] = $hm;
				continue;
			}
			$open[$hm] = $d;
		}

		$times = $open;
		if ($duration > 0) {
			$times = Time::filterTimesArrayByDuration($times, Time::create(SLN_Func::convertToHoursMins($duration)));
			$dtDuration = new DateTime('@' . ($duration * 60));
			foreach ($times as $hm => $d) {
				$check = clone $d;
				if (
					!$this->avItems->isValidDatetimeDuration($check, $dtDuration)
					|| !$this->hItems->isValidDatetimeDuration(clone $d, $dtDuration)
					|| ($svcItems && !$svcItems->isValidDatetimeDuration(clone $d, $dtDuration))
				) {
					unset($times[$hm]);
				}
			}
			$hidden['length'] = array_keys(array_diff_key($open, $times));

			if ($this->settings->get('auto_align_slots') && $duration >= 30) {
				$aligned = SLN_Func::filterTimesAlignedToServiceDurationSlots($times, SLN_Func::convertToHoursMins($duration));
				$hidden['align'] = array_keys(array_diff_key($times, $aligned));
				$times = $aligned;
			}
		}

		$format = $this->plugin->format();
		$label = function ($hm) use ($day, $format) {
			return $format->time(new SLN_DateTime($day->format('Y-m-d') . ' ' . $hm));
		};

		return array(
			'times' => array_values(array_map($label, array_keys($times))),
			'hidden' => array_map(function ($list) use ($label) {
				return array_map($label, $list);
			}, $hidden),
		);
	}

	/** Plain-language reasons for the times that are not shown. */
	private function notes(array $slots, $duration)
	{
		$notes = array();
		$h = $slots['hidden'];
		$list = function ($times) {
			$shown = array_slice($times, 0, 3);
			$more = count($times) - count($shown);

			return implode(', ', $shown) . ($more > 0 ? ' ' . sprintf(
				/* translators: %d: number of further times */
				_n('and %d more', 'and %d more', $more, 'salon-booking-system'),
				$more
			) : '');
		};

		if ($h['length']) {
			$notes[] = sprintf(
				/* translators: 1: list of times, 2: service length in minutes */
				_n(
					'%1$s is hidden: a %2$d-minute service would run into a break or closing time.',
					'%1$s are hidden: a %2$d-minute service would run into a break or closing time.',
					count($h['length']),
					'salon-booking-system'
				),
				$list($h['length']),
				$duration
			);
		}
		if ($h['align']) {
			$notes[] = sprintf(
				/* translators: %d: service length in minutes */
				__('Start times follow the service length (%d min), because “Auto-align time slots” is on.', 'salon-booking-system'),
				$duration
			);
		}
		if ($h['notice']) {
			$notes[] = sprintf(
				/* translators: %s: list of times */
				_n(
					'%s is outside the booking window (minimum notice or how far ahead).',
					'%s are outside the booking window (minimum notice or how far ahead).',
					count($h['notice']),
					'salon-booking-system'
				),
				$list($h['notice'])
			);
		}
		if ($h['service']) {
			$notes[] = sprintf(
				/* translators: %s: list of times */
				_n(
					'%s is outside this service\'s own hours.',
					'%s are outside this service\'s own hours.',
					count($h['service']),
					'salon-booking-system'
				),
				$list($h['service'])
			);
		}

		return $notes;
	}

	/**
	 * First day from $day (stepping by $step) where the service has at
	 * least one start time, or null.
	 */
	private function findDay(DateTime $day, $step, $service, $duration)
	{
		$from = $this->dayOf($this->window->getFromDate());
		$to = $this->window->getToDate();
		$d = clone $day;
		for ($i = 0; $i < self::MAX_DAYS_SCAN; $i++) {
			if ($d < $from || $d > $to) {
				return null;
			}
			$slots = $this->daySlots($d, $service, $duration);
			if ($slots['times']) {
				return $d;
			}
			$d = (clone $d)->modify(($step > 0 ? '+' : '-') . '1 day');
		}

		return null;
	}

	/** The service's own hours, or null when it follows the salon's. */
	private function serviceItems($service)
	{
		if (!$service || !$service->getMeta('availabilities')) {
			return null;
		}

		return $service->getAvailabilityItems();
	}

	private function findService($serviceId)
	{
		$repo = $this->plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE);
		if ($serviceId) {
			try {
				$service = $repo->create($serviceId);
				if ($service && $service->getId() && !$service->isSecondary()) {
					return $service;
				}
			} catch (Exception $e) {
				// fall through to the first service
			}
		}
		$all = $repo->sortByPosOrder($repo->getAllPrimary());

		return $all ? reset($all) : null;
	}

	private function parseDate($date)
	{
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
			return null;
		}

		return new SLN_DateTime($date . ' 00:00');
	}

	private function dayOf(DateTime $dt)
	{
		return new SLN_DateTime($dt->format('Y-m-d') . ' 00:00');
	}
}
