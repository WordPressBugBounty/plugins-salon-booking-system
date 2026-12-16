<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Salon availability rules, admin UI v2 (behaviour: js/admin/rule-editor.js).
 * Posts the same fields as settings/_tab_booking_rules.php, which the classic
 * design keeps using; screens opt in there with 'rule_editor' => true.
 *
 * @var SLN_Plugin $plugin
 * @var array      $availabilities
 * @var string     $base field name prefix
 * @var bool       $show_specific_dates rules of services and assistants can list single dates (PRO)
 * @var bool       $day_service rules with single dates can be for one service (assistants)
 * @var string     $empty_note what happens with no rules, when it is not "always open"
 */

global $wp_locale;

if (!is_array($availabilities)) {
	$availabilities = array();
}
SLN_Action_InitScripts::enqueueRuleEditor();

$weekStart = (int) $plugin->getSettings()->get('week_start');
$weekDays = array();
for ($i = 0; $i < 7; $i++) {
	$d = ($weekStart + $i) % 7;
	$name = $wp_locale->get_weekday($d);
	$weekDays[] = array('key' => $d + 1, 'name' => $name, 'short' => $wp_locale->get_weekday_abbrev($name));
}
$specific = !empty($show_specific_dates) && defined('SLN_VERSION_PAY');
$locked = !empty($show_specific_dates) && !$specific;
$dayService = !empty($day_service);
$withResources = $dayService && $plugin->getSettings()->isResourcesEnabled();
$services = array();
$resources = array();
if ($dayService && $specific) {
	foreach ($plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE)->getAll() as $service) {
		$ids = array();
		if ($withResources) {
			foreach ($service->getResources() as $resource) {
				$ids[] = (string) $resource->getId();
			}
		}
		$services[] = array('id' => (string) $service->getId(), 'name' => $service->getName(), 'resources' => $ids);
	}
	if ($withResources) {
		foreach ($plugin->getRepository(SLN_Plugin::POST_TYPE_RESOURCE)->getAll() as $resource) {
			$resources[] = array('id' => (string) $resource->getId(), 'name' => $resource->getTitle());
		}
	}
}
$months = array();
$closedDays = array();
if ($specific) {
	foreach (range(1, 12) as $m) {
		$name = $wp_locale->get_month($m);
		$months[] = array($name, $wp_locale->get_month_abbrev($name));
	}
	// As in the classic calendar: dates on a weekday the salon never opens
	// cannot be picked.
	foreach ((array) $plugin->getSettings()->getAvailabilityItems()->getWeekDayRules() as $d => $hours) {
		if (!$hours) {
			$closedDays[] = $d;
		}
	}
}
$config = array(
	'months' => $months,
	'closedDays' => $closedDays,
	'services' => $services,
	'resources' => $resources,
	'today' => current_time('Y-m-d'),
	'days' => $weekDays,
	'ampm' => $plugin->getSettings()->get('time_format') === SLN_Enum_TimeFormat::_SHORT,
	'i18n' => array(
		/* translators: 1: first day, 2: last day, for example "Mon–Sat" */
		'dayRange' => __('%1$s–%2$s', 'salon-booking-system'),
		'everyDay' => __('Every day', 'salon-booking-system'),
		'noDays' => __('No open days', 'salon-booking-system'),
		/* translators: 1: opening time, 2: closing time */
		'shift' => __('%1$s–%2$s', 'salon-booking-system'),
		/* translators: 1: first shift, 2: second shift, for example "9:00–13:00 and 14:00–18:00" */
		'shifts' => __('%1$s and %2$s', 'salon-booking-system'),
		'allYear' => __('All year', 'salon-booking-system'),
		/* translators: 1: start date, 2: end date */
		'dates' => __('From %1$s to %2$s', 'salon-booking-system'),
		/* translators: %d: hours */
		'hours' => __('%d h', 'salon-booking-system'),
		/* translators: %d: minutes */
		'minutes' => __('%d min', 'salon-booking-system'),
		'fiveMinutes' => __('Show every 5 minutes', 'salon-booking-system'),
		'midnight' => __('midnight', 'salon-booking-system'),
		'overlap' => __('The second shift starts before the first one ends.', 'salon-booking-system'),
		'reversed' => __('This shift ends before it starts.', 'salon-booking-system'),
		'datesReversed' => __('The end date is before the start date.', 'salon-booking-system'),
		'datesMissing' => __('Choose both dates.', 'salon-booking-system'),
		/* translators: %d: position of the rule in the list */
		'number' => __('Rule %d', 'salon-booking-system'),
		/* translators: 1: position of the rule in the list, 2: summary of the rule */
		'removed' => __('Rule %1$d removed: %2$s', 'salon-booking-system'),
		'undo' => __('Undo', 'salon-booking-system'),
		'noRules' => !empty($empty_note) ? $empty_note : __('No rules yet: customers can book at any time.', 'salon-booking-system'),
		'onDates' => __('Only on these dates', 'salon-booking-system'),
		'noDates' => __('No dates chosen', 'salon-booking-system'),
		/* translators: 1: list of dates, 2: number of other dates */
		'moreDates' => __('%1$s and %2$d more', 'salon-booking-system'),
		/* translators: %s: date */
		'removeDate' => __('Remove %s', 'salon-booking-system'),
		'anyService' => __('Any service', 'salon-booking-system'),
		'anyResource' => __('Any resource', 'salon-booking-system'),
		'goneItem' => __('No longer available', 'salon-booking-system'),
		'manyRules' => __('Customers can book when any of your all-year rules is open.', 'salon-booking-system'),
		'onlyDates' => __('Customers can’t book outside the dates of these rules. Add an all-year rule for your usual hours.', 'salon-booking-system'),
	),
);
$rowData = array('base' => $base, 'weekDays' => $weekDays, 'specific' => $specific, 'locked' => $locked, 'dayService' => $dayService, 'withResources' => $withResources);
?>
<?php if (!empty($embedded)): // inside a section of its own page ?>
<div id="sln-online_booking_available_days" class="sbs-sub">
	<h3 class="sbs-sub__title"><?php esc_html_e('On-line booking available days', 'salon-booking-system'); ?></h3>
	<p class="sbs-sub__help"><?php esc_html_e('Each rule sets the days and times when customers can book.', 'salon-booking-system'); ?>
		<a href="<?php echo esc_url(admin_url('admin.php?page=' . SLN_Admin_AISetup::PAGE)); ?>"><?php esc_html_e('Prefer to describe hours in chat? Open AI Setup', 'salon-booking-system'); ?></a>
	</p>
	<div>
<?php else: ?>
<div id="sln-online_booking_available_days" class="sln-box sln-box--main sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('On-line booking available days', 'salon-booking-system'); ?>
		<span class="block"><?php esc_html_e('Each rule sets the days and times when customers can book.', 'salon-booking-system'); ?></span>
		<span class="block">
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . SLN_Admin_AISetup::PAGE)); ?>"><?php esc_html_e('Prefer to describe hours in chat? Open AI Setup', 'salon-booking-system'); ?></a>
		</span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
<?php endif; ?>
		<div class="sbs-rules" data-config="<?php echo esc_attr(wp_json_encode($config)); ?>">
			<div class="sbs-rules__list sln-booking-rules-wrapper">
				<?php
				$n = 0;
				foreach ($availabilities as $row) {
					$n++;
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
					echo $plugin->loadView('settings/_rule_editor_row', array_merge($rowData, array('row' => $row, 'n' => $n)));
				}
				?>
			</div>
			<p class="sbs-rules__note" role="status" hidden></p>
			<button type="button" class="sln-btn sln-btn--main--tonal sbs-rules__add">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
				<?php esc_html_e('Add rule', 'salon-booking-system'); ?>
			</button>
			<template class="sbs-rules__template" data-count="<?php echo (int) $n; ?>">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
				echo $plugin->loadView('settings/_rule_editor_row', array_merge($rowData, array('row' => array(), 'n' => '__new__')));
				?>
			</template>
		</div>
	</div>
</div>
