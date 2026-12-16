<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * One exclusion rule of a discount, admin UI v2: the look and behaviour of the
 * availability rules (js/admin/rule-editor.js). The fields in .sbs-rule__data
 * have the names and values of _discount_exclusion_rule_row.php, so a rule
 * nobody touches is posted back as it was. Two fields the availability rules
 * don't have, the mode and "All day", are kept by js/admin/entity-form.js.
 *
 * @var array      $row
 * @var int|string $n
 * @var string     $base
 * @var array      $weekDays days in the order of the week set in the settings
 */

if (empty($row)) {
	$row = array(
		'mode' => 'weekdays',
		'days' => array(),
		'specific_dates' => '',
		'always' => true,
		'apply_time_range' => false,
		'from' => array('9:00', '14:00'),
		'to' => array('13:00', '19:00'),
		'disable_second_shift' => false,
	);
}
$prefix = $base . '[' . $n . ']';
$id = SLN_Form::makeID($prefix);
$mode = isset($row['mode']) ? $row['mode'] : 'weekdays';
$always = isset($row['always']) ? (bool) $row['always'] : true;
$timeRange = !empty($row['apply_time_range']);
$secondOff = !empty($row['disable_second_shift']);
$from = isset($row['from']) && is_array($row['from']) ? $row['from'] : array('9:00', '14:00');
$to = isset($row['to']) && is_array($row['to']) ? $row['to'] : array('13:00', '19:00');
$times = array(
	array(isset($from[0]) ? $from[0] : '9:00', isset($to[0]) ? $to[0] : '13:00'),
	array(isset($from[1]) ? $from[1] : '14:00', isset($to[1]) ? $to[1] : '19:00'),
);
$dates = array(
	'from_date' => new SLN_DateTime(isset($row['from_date']) ? $row['from_date'] : null),
	'to_date' => new SLN_DateTime(isset($row['to_date']) ? $row['to_date'] : null),
);
?>
<div class="sbs-rule sln-booking-rule sbs-exclusion" data-n="<?php echo esc_attr($n); ?>">
	<div class="sbs-rule__data" hidden>
		<input type="hidden" data-ex-mode name="<?php echo esc_attr($prefix . '[mode]'); ?>" value="<?php echo esc_attr($mode); ?>">
		<?php // The rule editor's switch for single dates; the mode above is what is posted. ?>
		<input type="checkbox" data-specific value="1" <?php checked($mode === 'specific_dates'); ?>>
		<input type="hidden" data-dates name="<?php echo esc_attr($prefix . '[specific_dates]'); ?>" value="<?php echo esc_attr(isset($row['specific_dates']) ? $row['specific_dates'] : ''); ?>">
		<?php foreach (SLN_Func::getDays() as $d => $day): ?>
			<span class="sln-checkbutton"><input type="checkbox" data-day="<?php echo (int) $d; ?>" name="<?php echo esc_attr($prefix . '[days][' . $d . ']'); ?>" value="1" <?php checked(isset($row['days'][$d])); ?>></span>
		<?php endforeach; ?>
		<input type="checkbox" data-ex-range name="<?php echo esc_attr($prefix . '[apply_time_range]'); ?>" value="1" <?php checked($timeRange); ?>>
		<?php foreach ($times as $s => $time): ?>
			<?php $off = $s === 1 && $secondOff; ?>
			<input type="hidden" class="slider-time-input-from" name="<?php echo esc_attr($prefix . '[from][' . $s . ']'); ?>" value="<?php echo esc_attr($time[0]); ?>" <?php disabled($off); ?>>
			<input type="hidden" class="slider-time-input-to" name="<?php echo esc_attr($prefix . '[to][' . $s . ']'); ?>" value="<?php echo esc_attr($time[1]); ?>" <?php disabled($off); ?>>
		<?php endforeach; ?>
		<input type="checkbox" data-second-off name="<?php echo esc_attr($prefix . '[disable_second_shift]'); ?>" value="1" <?php checked($secondOff); ?>>
		<input type="checkbox" data-always name="<?php echo esc_attr($prefix . '[always]'); ?>" value="1" <?php checked($always); ?>>
	</div>

	<div class="sbs-rule__head">
		<button type="button" class="sbs-rule__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr($id . '_body'); ?>">
			<span class="sbs-rule__number"></span>
			<span class="sbs-rule__summary"></span>
			<span class="sbs-rule__period"></span>
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
		</button>
		<button type="button" class="sbs-rule__icon" data-rule-action="duplicate" title="<?php esc_attr_e('Duplicate rule', 'salon-booking-system'); ?>" aria-label="<?php esc_attr_e('Duplicate rule', 'salon-booking-system'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/></svg>
		</button>
		<button type="button" class="sbs-rule__icon sbs-rule__icon--remove" data-rule-action="remove" title="<?php esc_attr_e('Remove rule', 'salon-booking-system'); ?>" aria-label="<?php esc_attr_e('Remove rule', 'salon-booking-system'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3"/></svg>
		</button>
	</div>

	<div class="sbs-rule__body" id="<?php echo esc_attr($id . '_body'); ?>" hidden>
		<div class="sbs-rule__row" role="group" aria-label="<?php esc_attr_e('Days', 'salon-booking-system'); ?>">
			<div class="sbs-rule__label"><?php esc_html_e('Days', 'salon-booking-system'); ?></div>
			<div class="sbs-rule__field">
				<div class="sbs-segmented sbs-rule__mode" role="radiogroup" aria-label="<?php esc_attr_e('Days', 'salon-booking-system'); ?>">
					<button type="button" class="sbs-segmented__option" role="radio" data-mode="week" aria-checked="false"><?php esc_html_e('Every week', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-segmented__option" role="radio" data-mode="dates" aria-checked="false"><?php esc_html_e('Specific dates', 'salon-booking-system'); ?></button>
				</div>
				<div class="sbs-rule__calendar" hidden>
					<div class="sbs-rule__month">
						<button type="button" class="sbs-rule__icon" data-month="-1" aria-label="<?php esc_attr_e('Previous month', 'salon-booking-system'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
						<strong aria-live="polite"></strong>
						<button type="button" class="sbs-rule__icon" data-month="1" aria-label="<?php esc_attr_e('Next month', 'salon-booking-system'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
					</div>
					<div class="sbs-rule__weekdays" aria-hidden="true">
						<?php foreach ($weekDays as $day): ?><span><?php echo esc_html($day['short']); ?></span><?php endforeach; ?>
					</div>
					<div class="sbs-rule__grid"></div>
				</div>
				<div class="sbs-rule__chosen" hidden></div>
				<p class="sbs-rule__error" data-note="chosen" hidden><?php esc_html_e('Choose at least one date.', 'salon-booking-system'); ?></p>
				<div class="sbs-rule__days">
					<?php foreach ($weekDays as $day): ?>
						<button type="button" class="sbs-rule__day" data-toggle-day="<?php echo (int) $day['key']; ?>" aria-pressed="false" aria-label="<?php echo esc_attr($day['name']); ?>"><?php echo esc_html($day['short']); ?></button>
					<?php endforeach; ?>
				</div>
				<div class="sbs-rule__links" data-week-links>
					<button type="button" class="sbs-rule__link" data-set-days="1,7"><?php esc_html_e('Weekend', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-rule__link" data-set-days="2,3,4,5,6"><?php esc_html_e('Mon to Fri', 'salon-booking-system'); ?></button>
				</div>
				<p class="sbs-rule__hint" data-note="days" hidden><?php esc_html_e('No days chosen: this rule excludes nothing.', 'salon-booking-system'); ?></p>
			</div>
		</div>

		<div class="sbs-rule__row" role="group" aria-label="<?php echo esc_attr_x('Hours', 'opening hours', 'salon-booking-system'); ?>">
			<div class="sbs-rule__label"><?php echo esc_html_x('Hours', 'opening hours', 'salon-booking-system'); ?></div>
			<div class="sbs-rule__field">
				<div class="sbs-segmented" role="radiogroup" aria-label="<?php echo esc_attr_x('Hours', 'opening hours', 'salon-booking-system'); ?>">
					<button type="button" class="sbs-segmented__option" role="radio" data-ex-range-option="0" aria-checked="<?php echo $timeRange ? 'false' : 'true'; ?>"><?php esc_html_e('All day', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-segmented__option" role="radio" data-ex-range-option="1" aria-checked="<?php echo $timeRange ? 'true' : 'false'; ?>"><?php esc_html_e('Only some hours', 'salon-booking-system'); ?></button>
				</div>
				<div class="sbs-exclusion__hours" data-ex-hours<?php echo $timeRange ? '' : ' hidden'; ?>>
					<?php
					$labels = array(
						array(__('First shift starts', 'salon-booking-system'), __('First shift ends', 'salon-booking-system')),
						array(__('Second shift starts', 'salon-booking-system'), __('Second shift ends', 'salon-booking-system')),
					);
					foreach ($labels as $s => $label):
					?>
						<div class="sbs-rule__shift" data-shift="<?php echo (int) $s; ?>">
							<div class="sbs-rule__times">
								<select data-time="<?php echo (int) $s; ?>-0" aria-label="<?php echo esc_attr($label[0]); ?>"></select>
								<span><?php esc_html_e('to', 'salon-booking-system'); ?></span>
								<select data-time="<?php echo (int) $s; ?>-1" aria-label="<?php echo esc_attr($label[1]); ?>"></select>
								<span class="sbs-rule__length"></span>
								<?php if ($s === 1): ?>
									<button type="button" class="sbs-rule__icon" data-rule-action="remove-shift" title="<?php esc_attr_e('Remove second shift', 'salon-booking-system'); ?>" aria-label="<?php esc_attr_e('Remove second shift', 'salon-booking-system'); ?>">
										<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
									</button>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
					<div class="sbs-rule__links" data-shift-links>
						<button type="button" class="sbs-rule__link" data-rule-action="add-break"><?php esc_html_e('Add a break', 'salon-booking-system'); ?></button>
						<button type="button" class="sbs-rule__link" data-rule-action="add-shift"><?php esc_html_e('Add a second shift', 'salon-booking-system'); ?></button>
					</div>
					<div class="sbs-rule__timeline" dir="ltr">
						<div class="sbs-rule__track">
							<?php foreach ($labels as $s => $label): ?>
								<div class="sbs-rule__block" data-block="<?php echo (int) $s; ?>">
									<?php foreach ($label as $e => $text): ?>
										<span class="sbs-rule__handle" data-handle="<?php echo (int) $s . '-' . (int) $e; ?>" role="slider" tabindex="0" aria-label="<?php echo esc_attr($text); ?>"></span>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="sbs-rule__ticks" aria-hidden="true"></div>
					</div>
					<p class="sbs-rule__error" data-note="hours" role="alert" hidden></p>
				</div>
			</div>
		</div>

		<div class="sbs-rule__row sbs-rule__row--valid" role="group" aria-label="<?php esc_attr_e('Valid', 'salon-booking-system'); ?>">
			<div class="sbs-rule__label"><?php esc_html_e('Valid', 'salon-booking-system'); ?></div>
			<div class="sbs-rule__field">
				<div class="sbs-segmented" role="radiogroup" aria-label="<?php esc_attr_e('Valid', 'salon-booking-system'); ?>">
					<button type="button" class="sbs-segmented__option" role="radio" data-valid="1" aria-checked="false"><?php esc_html_e('Always', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-segmented__option" role="radio" data-valid="0" aria-checked="false"><?php esc_html_e('Between dates', 'salon-booking-system'); ?></button>
				</div>
				<div class="sbs-rule__dates" hidden>
					<div class="sbs-rule__date" role="group" aria-label="<?php esc_attr_e('Apply from', 'salon-booking-system'); ?>"><?php SLN_Form::fieldJSDate($prefix . '[from_date]', $dates['from_date']); ?></div>
					<span><?php esc_html_e('to', 'salon-booking-system'); ?></span>
					<div class="sbs-rule__date" role="group" aria-label="<?php esc_attr_e('Until', 'salon-booking-system'); ?>"><?php SLN_Form::fieldJSDate($prefix . '[to_date]', $dates['to_date']); ?></div>
				</div>
				<p class="sbs-rule__error" data-note="dates" role="alert" hidden></p>
				<p class="sbs-rule__hint" data-note="paused" hidden><?php esc_html_e('Outside these dates the rule excludes nothing.', 'salon-booking-system'); ?></p>
			</div>
		</div>
	</div>
</div>
