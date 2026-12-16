<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Exclusion rules of a discount, admin UI v2: the availability rule editor
 * (js/admin/rule-editor.js) with the fields of _discount_exclusion_rules.php.
 * PRO only, locked in the free edition as on the classic page.
 *
 * @var SLN_Plugin                    $plugin
 * @var SLB_Discount_Wrapper_Discount $discount
 * @var string                        $postType
 * @var SLN_Metabox_Helper            $helper
 */

global $wp_locale;

SLN_Action_InitScripts::enqueueRuleEditor();

$rules = $discount->getExclusionRulesRaw();
$base = $helper->getFieldName($postType, 'exclusion_rules');
$isPro = defined('SLN_VERSION_PAY');

$weekStart = (int) $plugin->getSettings()->get('week_start');
$weekDays = array();
for ($i = 0; $i < 7; $i++) {
	$d = ($weekStart + $i) % 7;
	$name = $wp_locale->get_weekday($d);
	$weekDays[] = array('key' => $d + 1, 'name' => $name, 'short' => $wp_locale->get_weekday_abbrev($name));
}
$months = array();
foreach (range(1, 12) as $m) {
	$name = $wp_locale->get_month($m);
	$months[] = array($name, $wp_locale->get_month_abbrev($name));
}
// As in the classic calendar: dates on a weekday the salon never opens cannot be picked.
$closedDays = array();
foreach ((array) $plugin->getSettings()->getAvailabilityItems()->getWeekDayRules() as $d => $hours) {
	if (!$hours) {
		$closedDays[] = $d;
	}
}
$config = array(
	'months' => $months,
	'closedDays' => $closedDays,
	'services' => array(),
	'resources' => array(),
	'today' => current_time('Y-m-d'),
	'days' => $weekDays,
	'ampm' => $plugin->getSettings()->get('time_format') === SLN_Enum_TimeFormat::_SHORT,
	'i18n' => array(
		/* translators: 1: first day, 2: last day, for example "Mon–Sat" */
		'dayRange' => __('%1$s–%2$s', 'salon-booking-system'),
		'everyDay' => __('Every day', 'salon-booking-system'),
		'noDays' => __('No days', 'salon-booking-system'),
		/* translators: 1: opening time, 2: closing time */
		'shift' => __('%1$s–%2$s', 'salon-booking-system'),
		/* translators: 1: first shift, 2: second shift, for example "9:00–13:00 and 14:00–18:00" */
		'shifts' => __('%1$s and %2$s', 'salon-booking-system'),
		'allYear' => __('Always', 'salon-booking-system'),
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
		'number' => __('Exclusion %d', 'salon-booking-system'),
		/* translators: 1: position of the rule in the list, 2: summary of the rule */
		'removed' => __('Exclusion %1$d removed: %2$s', 'salon-booking-system'),
		'undo' => __('Undo', 'salon-booking-system'),
		'noRules' => __('No exclusions: the discount can be used on any day, at any time.', 'salon-booking-system'),
		'onDates' => __('Only on these dates', 'salon-booking-system'),
		'noDates' => __('No dates chosen', 'salon-booking-system'),
		/* translators: 1: list of dates, 2: number of other dates */
		'moreDates' => __('%1$s and %2$d more', 'salon-booking-system'),
		/* translators: %s: date */
		'removeDate' => __('Remove %s', 'salon-booking-system'),
		'anyService' => '',
		'anyResource' => '',
		'goneItem' => '',
		// Notes about the salon's opening hours: they don't apply here.
		'manyRules' => '',
		'onlyDates' => '',
	),
);
$rowData = array('base' => $base, 'weekDays' => $weekDays);
?>
<div class="sln-profeature <?php echo $isPro ? '' : 'sln-profeature--disabled sln-profeature__tooltip-wrapper'; ?>">
	<?php
	if (!$isPro) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
		echo $plugin->loadView('metabox/_pro_feature_tooltip', array('additional_classes' => 'sln-profeature--section'));
	}
	?>
	<div class="sln-profeature__input">
		<div class="sbs-rules sbs-exclusions" id="sln-discount-exclusion-rules" data-config="<?php echo esc_attr(wp_json_encode($config)); ?>" data-all-day="<?php esc_attr_e('All day', 'salon-booking-system'); ?>">
			<div class="sbs-rules__list">
				<?php
				$n = 0;
				foreach ($rules as $row) {
					$n++;
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
					echo $plugin->loadView('metabox/_discount_exclusion_rule_row_v2', array_merge($rowData, array('row' => $row, 'n' => $n)));
				}
				?>
			</div>
			<p class="sbs-rules__note" role="status" hidden></p>
			<button type="button" class="sln-btn sln-btn--main--tonal sbs-rules__add">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
				<?php esc_html_e('Add exclusion', 'salon-booking-system'); ?>
			</button>
			<template class="sbs-rules__template" data-count="<?php echo (int) $n; ?>">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
				echo $plugin->loadView('metabox/_discount_exclusion_rule_row_v2', array_merge($rowData, array('row' => array(), 'n' => '__new__')));
				?>
			</template>
		</div>
	</div>
</div>
