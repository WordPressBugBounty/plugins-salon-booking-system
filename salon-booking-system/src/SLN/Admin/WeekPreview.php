<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch

use Salon\Util\Date;

/**
 * Admin UI v2: "Opening hours preview", one real week of the hours under the
 * rules in the form, including changes that are not saved yet. It shows the
 * salon, or a service or an assistant within the salon's hours; add-ons add
 * their own screens with the sln.admin.week_preview filter (see context()).
 *
 * The booking engine (SLN_Helper_AvailabilityItems, SLN_Helper_HolidayItems)
 * is asked about every moment of the week instead of reading the rules here,
 * so the preview cannot disagree with it. Bookings, staff, service length and
 * the booking window are left out on purpose: the slot preview covers those.
 * A service's start times do leave room for its length.
 */
class SLN_Admin_WeekPreview
{
	const ACTION = 'sln_settings_week_preview';
	const NONCE = 'sln_settings_week_preview';
	/** Rules are set in steps of 5 minutes. */
	const STEP = 5;
	const DAY = 1440;

	/** @var SLN_Plugin */
	private $plugin;
	/** @var SLN_Settings */
	private $settings;
	/** @var array see context() */
	private $ctx;
	private $interval;
	/** @var SLN_Helper_AvailabilityItems */
	private $avItems;
	/** @var array holiday rules and locks, each with its texts */
	private $closures;

	public function __construct(SLN_Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->settings = $plugin->getSettings();
	}

	/**
	 * What the preview shows, or null when there is no such screen.
	 *
	 * rules     array  the rules on the screen, numbered as in its list
	 * follows   string whose rules they are when the screen has none: '' | 'salon' | 'main'
	 * holidays  array  lists of holiday rules: rules, of ('' | 'salon' | 'shop')
	 * locks     array  locks set by hand in the day calendar
	 * outer     array  null, or the hours these must fit in: items, name ('salon' | 'shop')
	 * interval  int    minutes
	 * duration  int    minutes the service takes, null = not a service
	 *
	 * @param array $request type, id, shop
	 * @param array $rules   submitted form values: availabilities, holidays, duration, main_*
	 * @return array|null
	 */
	public function context(array $request, array $rules)
	{
		$salonHolidays = array(
			array('rules' => $this->settings->get('holidays') ?: array(), 'of' => 'salon'),
		);
		$ctx = null;
		if ($request['type'] === 'salon') {
			$salonHolidays[0]['of'] = '';
			$ctx = array(
				'rules' => $this->settings->get('availabilities') ?: array(),
				'holidays' => $salonHolidays,
				'locks' => $this->settings->getDailyHolidayItems(),
				'outer' => null,
			);
		} elseif (!$request['shop'] && in_array($request['type'], array('service', 'attendant'), true)) {
			$ctx = array(
				'rules' => $rules['availabilities'],
				'holidays' => array_merge(array(array('rules' => $rules['holidays'], 'of' => '')), $salonHolidays),
				'locks' => $this->settings->getDailyHolidayItems(),
				'outer' => array(
					'items' => new SLN_Helper_AvailabilityItems($this->settings->get('availabilities')),
					'name' => 'salon',
				),
				'duration' => $request['type'] === 'service' ? $rules['duration'] : null,
			);
			if ($request['type'] === 'attendant') {
				$ctx['locks'] = array_merge($ctx['locks'], get_post_meta($request['id'], '_sln_attendant_holidays_daily', true) ?: array());
			}
		}
		$ctx = apply_filters('sln.admin.week_preview', $ctx, $request, $rules);

		return $ctx ? $ctx + array('type' => $request['type'], 'follows' => '', 'duration' => null, 'interval' => (int) $this->settings->getInterval()) : null;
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
		$request = array(
			'type' => isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : '',
			'id' => isset($_POST['id']) ? absint($_POST['id']) : 0,
			'shop' => isset($_POST['shop_id']) ? absint($_POST['shop_id']) : 0,
		);
		$allowed = $request['type'] === 'salon'
			? current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'))
			: $request['id'] && get_post_type($request['id']) === 'sln_' . $request['type'] && current_user_can('edit_post', $request['id']);
		if (!$allowed) {
			wp_send_json_error(null, 403);
		}
		$posted = isset($_POST['rules']) && is_array($_POST['rules'])
			? map_deep(wp_unslash($_POST['rules']), 'sanitize_text_field')
			: array();
		$date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';

		$plugin = SLN_Plugin::getInstance();
		$preview = new self($plugin);
		$slots = new SLN_Admin_SlotPreview($plugin);
		$overrides = $request['type'] === 'salon' ? $posted : array();
		wp_send_json_success($slots->withOverrides($overrides, function () use ($preview, $plugin, $slots, $request, $posted, $date) {
			$ctx = $preview->context($request, self::parse($posted));
			if (!$ctx) {
				wp_send_json_error(null, 404);
			}
			// The steps of 'align slots' and of a service's length read the setting.
			$week = $slots->withOverrides(array('interval' => $ctx['interval']), function () use ($preview, $ctx, $date) {
				return $preview->compute($date, $ctx);
			});

			return array(
				'summary' => $week['summary'],
				'html' => $plugin->loadView('settings/_week_preview_week', array(
					'week' => $week,
					'uid' => 'sbs-week-' . implode('-', $request),
				)),
			);
		}));
	}

	/** The form's rules as the save handlers would store them. */
	private static function parse(array $posted)
	{
		$list = function ($key) use ($posted) {
			return isset($posted[$key]) && is_array($posted[$key]) ? $posted[$key] : array();
		};
		$duration = '';
		foreach (array('duration', 'main_duration') as $key) {
			if ($duration === '' && isset($posted[$key]) && is_string($posted[$key])) {
				$duration = $posted[$key];
			}
		}

		return array(
			'availabilities' => SLN_Helper_AvailabilityItems::processSubmission($list('availabilities')),
			'main_availabilities' => SLN_Helper_AvailabilityItems::processSubmission($list('main_availabilities')),
			'holidays' => SLN_Helper_HolidayItems::processSubmission($list('holidays')),
			'main_holidays' => SLN_Helper_HolidayItems::processSubmission($list('main_holidays')),
			'duration' => (int) SLN_Func::getMinutesFromDuration($duration),
			'interval' => isset($posted['interval']) ? absint($posted['interval']) : 0,
		);
	}

	/**
	 * @param string     $date any day of the week to show, Y-m-d; '' = this week
	 * @param array|null $ctx  context(), the salon's when left out
	 * @return array
	 */
	public function compute($date = '', $ctx = null)
	{
		$this->ctx = $ctx ?: $this->context(array('type' => 'salon', 'id' => 0, 'shop' => 0), array());
		$this->interval = max(1, (int) $this->ctx['interval']);
		$this->avItems = new SLN_Helper_AvailabilityItems($this->ctx['rules']);
		$this->closures = $this->closures();

		$today = new SLN_DateTime(current_time('Y-m-d') . ' 00:00');
		$start = $this->weekStart(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? new SLN_DateTime($date . ' 00:00') : $today);
		$days = array();
		for ($i = 0; $i < 7; $i++) {
			$days[] = $this->day((clone $start)->modify("+$i days"), $today);
		}
		$end = (clone $start)->modify('+6 days');

		return array(
			/* translators: 1: first day of the week, 2: last day of the week */
			'label' => sprintf(__('%1$s – %2$s', 'salon-booking-system'), $this->dateText($start, $start->format('Y') !== $end->format('Y')), $this->dateText($end, true)),
			'prev' => (clone $start)->modify('-7 days')->format('Y-m-d'),
			'next' => (clone $start)->modify('+7 days')->format('Y-m-d'),
			'isCurrent' => $start == $this->weekStart($today),
			'days' => $days,
			'scale' => $this->scale($days),
			'summary' => $this->summary($days),
			'notes' => $this->notes($days),
			'change' => $this->nextChange($end),
			'interval' => $this->startsAligned() ? SLN_Func::getAutoAlignInterval($this->ctx['duration']) : $this->interval,
			'duration' => $this->ctx['duration'],
		);
	}

	/** Holiday rules and locks, in the order their reasons are given. */
	private function closures()
	{
		$texts = array(
			'' => array(
				__('Closed by a holiday rule.', 'salon-booking-system'),
				__('A holiday rule closes part of this day.', 'salon-booking-system'),
			),
			'salon' => array(
				__('Closed by a holiday rule of the salon.', 'salon-booking-system'),
				__('A holiday rule of the salon closes part of this day.', 'salon-booking-system'),
			),
			'shop' => array(
				__('Closed by a holiday rule of the shop.', 'salon-booking-system'),
				__('A holiday rule of the shop closes part of this day.', 'salon-booking-system'),
			),
			'main' => array(
				__('Closed by a holiday rule in the main settings of this assistant.', 'salon-booking-system'),
				__('A holiday rule in the main settings of this assistant closes part of this day.', 'salon-booking-system'),
			),
		);
		$ret = array();
		foreach ($this->ctx['holidays'] as $list) {
			$ret[] = array(
				'items' => new SLN_Helper_HolidayItems($list['rules'] ?: array()),
				'tag' => __('Holiday', 'salon-booking-system'),
				'texts' => $texts[$list['of']],
			);
		}
		$ret[] = array(
			'items' => new SLN_Helper_HolidayItems($this->ctx['locks'] ?: array()),
			'tag' => __('Locked', 'salon-booking-system'),
			'texts' => array(
				__('This day is locked in the calendar.', 'salon-booking-system'),
				__('Part of this day is locked in the calendar.', 'salon-booking-system'),
			),
		);

		return $ret;
	}

	private function startsAligned()
	{
		return $this->ctx['duration'] >= 30 && $this->settings->get('auto_align_slots');
	}

	private function weekStart(DateTime $day)
	{
		$first = (int) $this->settings->get('week_start');

		return (clone $day)->modify('-' . (((int) $day->format('w') - $first + 7) % 7) . ' days');
	}

	private function day(DateTime $day, DateTime $today)
	{
		$ymd = $day->format('Y-m-d');
		$rules = $this->rulesFor(new Date($ymd));
		$outer = $this->ctx['outer'] ? $this->ctx['outer']['items'] : null;
		$open = array();
		$closed = array();
		$cut = array();
		$own = array();
		$outerOpen = array();
		$closure = null;
		for ($m = 0; $m < self::DAY; $m += self::STEP) {
			$at = $this->moment($ymd, $m);
			$inOuter = !$outer || $outer->isValidDatetime($at);
			if ($outer && $inOuter) {
				$this->extend($outerOpen, $m);
			}
			if (!$this->avItems->isValidDatetime($at)) {
				continue;
			}
			$this->extend($own, $m);
			if (!$inOuter) {
				$this->extend($cut, $m);
				continue;
			}
			$by = $this->closedBy($at);
			if ($by) {
				$closure = $closure ?: $by;
				$this->extend($closed, $m);
			} else {
				$this->extend($open, $m);
			}
		}
		// Without rules of its own the screen follows the outer hours: nothing is cut.
		if (!$this->hasRules()) {
			$cut = array();
		}
		$starts = $this->starts($ymd);

		$tag = '';
		$reasons = array();
		if ($closure) {
			$tag = $closure['tag'];
			$reasons[] = $closure['texts'][$open ? 1 : 0];
		} elseif ($open || $cut) {
			$tag = $this->tag($rules['applied']);
		}
		if ($cut) {
			$reasons[] = $this->cutText($own, $outerOpen);
		} elseif (!$open && !$closure) {
			if (!$this->hasRules()) {
				$reasons[] = $this->outerText(
					__('The salon is closed on this day.', 'salon-booking-system'),
					__('The shop is closed on this day.', 'salon-booking-system')
				);
			} elseif ($rules['period']) {
				$reasons[] = $this->ruleText($rules['period'], __('Rule %s applies on this date and has no hours for this day.', 'salon-booking-system'), __('Rules %s apply on this date and have no hours for this day.', 'salon-booking-system'));
			} else {
				$reasons[] = __('No rule opens this day.', 'salon-booking-system');
			}
		}

		return array(
			'date' => $ymd,
			'name' => date_i18n('l', $this->stamp($day)),
			'short' => date_i18n('D', $this->stamp($day)),
			'dateText' => $this->dateText($day),
			'isToday' => $day == $today,
			'open' => $open,
			'closed' => $closed,
			'cut' => $cut,
			'off' => (bool) $closure,
			'hours' => $this->hoursText($open),
			'tag' => $tag,
			'reasons' => $reasons,
			'period' => $rules['period'],
			'applied' => $rules['applied'],
			'starts' => count($starts),
			'first' => $starts ? $this->timeText($starts[0]) : '',
			'last' => $starts ? $this->timeText(end($starts)) : '',
			'groups' => $this->groups($starts),
		);
	}

	private function closedBy(DateTime $at)
	{
		foreach ($this->closures as $closure) {
			if (!$closure['items']->isValidDatetime($at)) {
				return $closure;
			}
		}

		return null;
	}

	/**
	 * Start times in minutes: the engine's steps from midnight
	 * (SLN_Helper_Availability::getTimes) and, for a service, only those
	 * that leave room for its length (SLN_Admin_SlotPreview::daySlots).
	 */
	private function starts($ymd)
	{
		$outer = $this->ctx['outer'] ? $this->ctx['outer']['items'] : null;
		$times = array();
		for ($m = 0; $m < self::DAY; $m += $this->interval) {
			$at = $this->moment($ymd, $m);
			if ($this->avItems->isValidDatetime($at) && (!$outer || $outer->isValidDatetime($at)) && !$this->closedBy($at)) {
				$times[$at->format('H:i')] = $at;
			}
		}
		$duration = $this->ctx['duration'];
		if ($duration !== null && $times) {
			$length = new DateTime('@' . ($duration * 60));
			$layers = array_merge(array($this->avItems), $outer ? array($outer) : array(), array_column($this->closures, 'items'));
			// As Time::filterTimesArrayByDuration(), which keeps the first
			// interval it meets in a request: a shop can have its own.
			$open = $times;
			foreach ($open as $hm => $at) {
				$from = $this->minutes($hm);
				for ($m = $from; $m < $from + $duration; $m += $this->interval) {
					if (!isset($open[sprintf('%02d:%02d', floor($m % self::DAY / 60), $m % 60)])) {
						unset($times[$hm]);
					}
				}
				foreach ($layers as $layer) {
					if (!$layer->isValidDatetimeDuration(clone $at, $length)) {
						unset($times[$hm]);
					}
				}
			}
			if ($this->startsAligned()) {
				$times = SLN_Func::filterTimesAlignedToServiceDurationSlots($times, SLN_Func::convertToHoursMins($duration));
			}
		}

		return array_map(array($this, 'minutes'), array_keys($times));
	}

	private function minutes($hm)
	{
		return (int) substr($hm, 0, 2) * 60 + (int) substr($hm, 3);
	}

	private function tag(array $numbers)
	{
		if ($this->ctx['follows'] === 'main') {
			return __('Main rules', 'salon-booking-system');
		}
		if ($this->ctx['follows'] === 'salon') {
			return __('Salon hours', 'salon-booking-system');
		}
		if (!$this->hasRules()) {
			return $this->outerText(__('Salon hours', 'salon-booking-system'), __('Shop hours', 'salon-booking-system'));
		}

		return $this->ruleText($numbers, __('Rule %s', 'salon-booking-system'), __('Rules %s', 'salon-booking-system'));
	}

	/** One of two sentences, by whose hours these must fit in. */
	private function outerText($salon, $shop)
	{
		return !$this->ctx['outer'] ? '' : ($this->ctx['outer']['name'] === 'shop' ? $shop : $salon);
	}

	private function cutText(array $own, array $outerOpen)
	{
		if (!$outerOpen) {
			return $this->outerText(
				__('The rule has hours for this day, but the salon is closed.', 'salon-booking-system'),
				__('The rule has hours for this day, but the shop is closed.', 'salon-booking-system')
			);
		}

		return sprintf(
			$this->outerText(
				/* translators: 1: hours in the rule, 2: the salon's opening hours */
				__('The rule says %1$s, but the salon is only open %2$s.', 'salon-booking-system'),
				/* translators: 1: hours in the rule, 2: the shop's opening hours */
				__('The rule says %1$s, but the shop is only open %2$s.', 'salon-booking-system')
			),
			$own === array(array(0, self::DAY)) ? __('all day', 'salon-booking-system') : $this->hoursText($own),
			$this->hoursText($outerOpen)
		);
	}

	/**
	 * Numbers (as in the rule list) of the rules that open this day, and of
	 * the period rules in force, which put the all-year ones on hold.
	 */
	private function rulesFor(Date $date)
	{
		$applied = array();
		$period = array();
		if ($this->hasRules()) {
			$subset = $this->avItems->getDateSubset($date);
			foreach (array_values($this->avItems->toArray()) as $i => $item) {
				if (!in_array($item, $subset, true)) {
					continue;
				}
				if (!$item->isAlwaysOn()) {
					$period[] = $i + 1;
				}
				if ($item->isValidDate($date)) {
					$applied[] = $i + 1;
				}
			}
		}

		return array('applied' => $applied, 'period' => $period);
	}

	private function hasRules()
	{
		$items = $this->avItems->toArray();

		return !(reset($items) instanceof SLN_Helper_AvailabilityItemNull);
	}

	/** Adds one step to the last range, or starts a new one. */
	private function extend(array &$ranges, $m)
	{
		$last = count($ranges) - 1;
		if ($last >= 0 && $ranges[$last][1] === $m) {
			$ranges[$last][1] = $m + self::STEP;
		} else {
			$ranges[] = array($m, $m + self::STEP);
		}
	}

	private function moment($ymd, $m)
	{
		return new SLN_DateTime(sprintf('%s %02d:%02d', $ymd, floor($m / 60), $m % 60));
	}

	/** date_i18n() wants the local time as a timestamp. */
	private function stamp(DateTime $day)
	{
		return strtotime($day->format('Y-m-d') . ' 00:00:00 UTC');
	}

	private function dateText(DateTime $day, $year = false)
	{
		return date_i18n($year ? 'j M Y' : 'j M', $this->stamp($day));
	}

	private function timeText($m)
	{
		return $m >= self::DAY
			? __('midnight', 'salon-booking-system')
			: $this->plugin->format()->time($this->moment('2026-01-01', $m));
	}

	/** A salon or shop is open; a service or an assistant is available. */
	private function word($key)
	{
		$words = in_array($this->ctx['type'], array('service', 'attendant'), true)
			? array(
				'closed' => __('Not available', 'salon-booking-system'),
				'allDay' => __('Available all day', 'salon-booking-system'),
				'closedWeek' => __('Not available this week.', 'salon-booking-system'),
				'always' => __('Available every day, at any time.', 'salon-booking-system'),
				/* translators: %s: days */
				'mixed' => __('Available %s, with different hours.', 'salon-booking-system'),
				/* translators: %s: days and hours */
				'open' => __('Available %s.', 'salon-booking-system'),
				/* translators: %s: days */
				'closedOn' => __('Not available on %s.', 'salon-booking-system'),
			)
			: array(
				'closed' => __('Closed', 'salon-booking-system'),
				'allDay' => __('Open all day', 'salon-booking-system'),
				'closedWeek' => __('Closed all week.', 'salon-booking-system'),
				'always' => __('Open every day, at any time.', 'salon-booking-system'),
				/* translators: %s: days */
				'mixed' => __('Open %s, with different hours.', 'salon-booking-system'),
				/* translators: %s: days and opening hours */
				'open' => __('Open %s.', 'salon-booking-system'),
				/* translators: %s: days */
				'closedOn' => __('Closed on %s.', 'salon-booking-system'),
			);

		return $words[$key];
	}

	private function hoursText(array $ranges)
	{
		if (!$ranges) {
			return $this->word('closed');
		}
		if ($ranges === array(array(0, self::DAY))) {
			return $this->word('allDay');
		}

		return $this->listText(array_map(function ($r) {
			/* translators: 1: opening time, 2: closing time */
			$text = sprintf(__('%1$s–%2$s', 'salon-booking-system'), $this->timeText($r[0]), $this->timeText($r[1]));

			// Word joiners: a line may not break inside a range.
			return str_replace('–', "\xE2\x81\xA0–\xE2\x81\xA0", $text);
		}, $ranges));
	}

	private function listText(array $items)
	{
		$last = array_pop($items);

		/* translators: 1: items separated by commas, 2: last item */
		return $items ? sprintf(__('%1$s and %2$s', 'salon-booking-system'), implode(', ', $items), $last) : (string) $last;
	}

	private function ruleText(array $numbers, $one, $many)
	{
		return sprintf(count($numbers) > 1 ? $many : $one, $this->listText($numbers));
	}

	private function groups(array $starts)
	{
		$groups = array(
			array('label' => __('Morning', 'salon-booking-system'), 'to' => 720, 'times' => array()),
			array('label' => __('Afternoon', 'salon-booking-system'), 'to' => 1020, 'times' => array()),
			array('label' => __('Evening', 'salon-booking-system'), 'to' => self::DAY, 'times' => array()),
		);
		foreach ($starts as $m) {
			foreach ($groups as &$group) {
				if ($m < $group['to']) {
					$group['times'][] = $this->timeText($m);
					break;
				}
			}
			unset($group);
		}

		return array_values(array_filter($groups, function ($g) {
			return (bool) $g['times'];
		}));
	}

	/** The part of the day worth drawing, with an hour of margin. */
	private function scale(array $days)
	{
		$from = self::DAY;
		$to = 0;
		foreach ($days as $day) {
			foreach (array_merge($day['open'], $day['closed'], $day['cut']) as $range) {
				$from = min($from, $range[0]);
				$to = max($to, $range[1]);
			}
		}
		if ($to === 0) {
			list($from, $to) = array(540, 1080);
		}
		$from = max(0, (int) floor($from / 60) - 1);
		$to = min(24, (int) ceil($to / 60) + 1);
		$span = $to - $from;
		$every = $span > 16 ? 4 : ($span > 8 ? 2 : 1);
		$ticks = array();
		$short = $this->settings->get('time_format') === SLN_Enum_TimeFormat::_SHORT;
		for ($h = (int) ceil($from / $every) * $every; $h <= $to; $h += $every) {
			$ticks[] = array(
				'at' => $h * 60,
				'label' => $h === 24 && !$short ? '24:00' : $this->plugin->format()->time($this->moment('2026-01-01', ($h % 24) * 60), $short ? 'ga' : 'G:i'),
			);
		}

		return array('from' => $from * 60, 'to' => $to * 60, 'ticks' => $ticks);
	}

	/** The week in a sentence: "Open Mon–Sat, 9:00–18:00. Closed on Sunday." */
	private function summary(array $days)
	{
		$groups = array();
		foreach ($days as $i => $day) {
			$groups[$day['hours']][] = $i;
		}
		$closed = $this->word('closed');
		$off = isset($groups[$closed]) ? $groups[$closed] : array();
		unset($groups[$closed]);
		if (!$groups) {
			return $this->word('closedWeek');
		}
		$allDay = $this->word('allDay');
		if (!$off && array_keys($groups) === array($allDay)) {
			return $this->hasRules() || $this->ctx['type'] !== 'salon'
				? $this->word('always')
				: __('No rules yet: customers can book at any time.', 'salon-booking-system');
		}

		$parts = array();
		foreach ($groups as $hours => $list) {
			$parts[] = sprintf(
				/* translators: 1: days, 2: opening hours, for example "Mon–Sat, 9:00–18:00" */
				__('%1$s, %2$s', 'salon-booking-system'),
				$this->daysText($days, $list),
				$hours === $allDay ? __('all day', 'salon-booking-system') : $hours
			);
		}
		$text = count($parts) > 2
			? sprintf($this->word('mixed'), $this->daysText($days, array_merge(...array_values($groups))))
			: sprintf($this->word('open'), implode('; ', $parts));
		if ($off) {
			$text .= ' ' . sprintf(
				$this->word('closedOn'),
				count($off) === 1 ? $days[$off[0]]['name'] : $this->daysText($days, $off)
			);
		}

		return $text;
	}

	/** Days next to each other become a range: "Mon–Fri, Sun". */
	private function daysText(array $days, array $list)
	{
		sort($list);
		if (count($list) === 7) {
			return __('every day', 'salon-booking-system');
		}
		$out = array();
		for ($i = 0; $i < count($list); $i = $j + 1) {
			$j = $i;
			while ($j + 1 < count($list) && $list[$j + 1] === $list[$j] + 1) {
				$j++;
			}
			if ($j - $i > 1) {
				/* translators: 1: first day, 2: last day, for example "Mon–Sat" */
				$out[] = sprintf(__('%1$s–%2$s', 'salon-booking-system'), $days[$list[$i]]['short'], $days[$list[$j]]['short']);
			} else {
				for ($k = $i; $k <= $j; $k++) {
					$out[] = $days[$list[$k]]['short'];
				}
			}
		}

		return $this->listText($out);
	}

	/** What makes this week different, said once instead of on every row. */
	private function notes(array $days)
	{
		$yearly = false;
		$dated = false;
		foreach ($this->hasRules() ? $this->avItems->toArray() : array() as $item) {
			$yearly = $yearly || $item->isAlwaysOn();
			$dated = $dated || !$item->isAlwaysOn();
		}
		$notes = array();
		if ($this->ctx['follows'] === 'salon') {
			$notes[] = __('This shop has no rules of its own, so it follows the opening hours of the salon.', 'salon-booking-system');
		} elseif ($this->ctx['follows'] === 'main') {
			$notes[] = __('This shop has no rules for this assistant, so the main rules apply.', 'salon-booking-system');
		} elseif (!$this->hasRules() && $this->ctx['outer']) {
			$notes[] = $this->outerText(
				__('There are no rules here, so these are the opening hours of the salon.', 'salon-booking-system'),
				__('There are no rules here, so these are the opening hours of the shop.', 'salon-booking-system')
			);
		}
		$uncovered = array();
		$periods = array();
		foreach ($days as $i => $day) {
			foreach ($day['period'] as $n) {
				$periods[$n][] = $i;
			}
			if ($dated && !$yearly && !$day['period']) {
				$uncovered[] = $i;
			}
		}
		if ($yearly) {
			foreach ($periods as $n => $list) {
				$notes[] = count($list) === 7
					/* translators: %d: rule number */
					? sprintf(__('Rule %d replaces your all-year rules this week.', 'salon-booking-system'), $n)
					/* translators: 1: rule number, 2: days */
					: sprintf(__('Rule %1$d replaces your all-year rules on %2$s.', 'salon-booking-system'), $n, $this->daysText($days, $list));
			}
		}
		if ($uncovered) {
			$notes[] = sprintf(
				/* translators: %s: days */
				__('No rule covers %s: all your rules have dates, so other days are closed.', 'salon-booking-system'),
				count($uncovered) === 7 ? __('this week', 'salon-booking-system') : $this->daysText($days, $uncovered)
			);
		}

		return array_merge($notes, $this->serviceNotes($days));
	}

	/** Assistants can have rules for single dates and one service only. */
	private function serviceNotes(array $days)
	{
		$notes = array();
		if ($this->ctx['type'] !== 'attendant' || !$this->hasRules() || !empty($this->ctx['anyService'])) {
			return $notes;
		}
		$applied = array_merge(...array_column($days, 'applied'));
		foreach (array_values($this->avItems->toArray()) as $i => $item) {
			$data = $item->getData();
			if (!$item->isSelectSpecificDates() || empty($data['day_specific_service']) || !in_array($i + 1, $applied, true)) {
				continue;
			}
			$notes[] = sprintf(
				/* translators: 1: rule number, 2: service name */
				__('Rule %1$d is for one service only: %2$s.', 'salon-booking-system'),
				$i + 1,
				get_the_title((int) $data['day_specific_service'])
			);
		}

		return $notes;
	}

	/** First period rule, single date or holiday after the week shown. */
	private function nextChange(DateTime $end)
	{
		$after = $end->format('Y-m-d');
		$found = null;
		$consider = function ($from, $what) use (&$found, $after) {
			if ($from > $after && (!$found || $from < $found['date'])) {
				$found = array('date' => $from, 'what' => $what);
			}
		};
		$scan = function ($items, $name) use ($consider) {
			foreach (array_values($items->toArray()) as $i => $item) {
				$data = $item->getData() ?: array();
				$what = $name ?: $this->ruleText(array($i + 1), __('Rule %s', 'salon-booking-system'), '');
				if (!$item->isAlwaysOn() && !empty($data['from_date'])) {
					$consider($data['from_date'], $what);
				}
				if (!empty($data['select_specific_dates']) && !empty($data['specific_dates'])) {
					foreach (explode(',', $data['specific_dates']) as $date) {
						$consider($date, $what);
					}
				}
			}
		};
		if ($this->hasRules()) {
			$scan($this->avItems, $this->ctx['follows'] ? $this->tag(array()) : '');
		}
		if ($this->ctx['outer']) {
			$scan($this->ctx['outer']['items'], $this->outerText(__('Salon hours', 'salon-booking-system'), __('Shop hours', 'salon-booking-system')));
		}
		foreach ($this->ctx['holidays'] as $list) {
			foreach ($list['rules'] ?: array() as $holiday) {
				$consider($holiday['from_date'], __('Holiday', 'salon-booking-system'));
			}
		}
		if ($found) {
			$found['label'] = sprintf(
				/* translators: 1: date, 2: "Rule 3" or "Holiday" */
				__('Next change: %1$s (%2$s)', 'salon-booking-system'),
				$this->dateText(new SLN_DateTime($found['date'] . ' 00:00'), substr($found['date'], 0, 4) !== $end->format('Y')),
				$found['what']
			);
		}

		return $found;
	}
}
