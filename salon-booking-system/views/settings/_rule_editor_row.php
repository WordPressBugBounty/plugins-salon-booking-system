<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * One availability rule, admin UI v2. The fields in .sbs-rule__data are the
 * only source of truth: they keep the names, values and day order of
 * settings/_availability_row.php, and js/admin/rule-editor.js draws the
 * controls from them, so a rule nobody touches is posted back as it was.
 *
 * @var array      $row
 * @var int|string $n
 * @var string     $base
 * @var array      $weekDays days in the order of the week set in the settings
 * @var bool       $specific whether the rule can list single dates
 * @var bool       $locked show single dates as a PRO feature
 * @var bool       $dayService whether a rule with single dates can be for one service
 * @var bool       $withResources whether resources are in use
 */

if (empty($row) || !isset($row['from'])) {
	$row = array_merge(array('from' => array('9:00', '14:00'), 'to' => array('13:00', '19:00')), (array) $row);
}
$prefix = $base . '[' . $n . ']';
$id = SLN_Form::makeID($prefix);
$always = !isset($row['always']) || $row['always'];
$secondOff = !empty($row['disable_second_shift']);
$secondSaved = !empty($row['from'][1]) && !empty($row['to'][1]);
$times = array(
	array(
		!empty($row['from'][0]) ? $row['from'][0] : '9:00',
		!empty($row['to'][0]) ? $row['to'][0] : '13:00',
	),
	array(
		$secondSaved ? $row['from'][1] : '14:00',
		$secondSaved ? $row['to'][1] : '19:00',
	),
);
$dates = array(
	'from_date' => new SLN_DateTime(isset($row['from_date']) ? $row['from_date'] : null),
	'to_date' => new SLN_DateTime(isset($row['to_date']) ? $row['to_date'] : null),
);
?>
<div class="sbs-rule sln-booking-rule" data-n="<?php echo esc_attr($n); ?>">
	<div class="sbs-rule__data" hidden>
		<?php for ($d = 1; $d <= 7; $d++): ?>
			<span class="sln-checkbutton"><input type="checkbox" data-day="<?php echo (int) $d; ?>" name="<?php echo esc_attr($prefix . '[days][' . $d . ']'); ?>" value="1" <?php checked(isset($row['days'][$d])); ?>></span>
		<?php endfor; ?>
		<?php foreach ($times as $s => $time): ?>
			<?php $off = $s === 1 && ($secondOff || !$secondSaved); ?>
			<input type="hidden" class="slider-time-input-from" name="<?php echo esc_attr($prefix . '[from][' . $s . ']'); ?>" value="<?php echo esc_attr($time[0]); ?>" <?php disabled($off); ?>>
			<input type="hidden" class="slider-time-input-to" name="<?php echo esc_attr($prefix . '[to][' . $s . ']'); ?>" value="<?php echo esc_attr($time[1]); ?>" <?php disabled($off); ?>>
		<?php endforeach; ?>
		<input type="checkbox" data-second-off name="<?php echo esc_attr($prefix . '[disable_second_shift]'); ?>" value="1" <?php checked($secondOff); ?>>
		<input type="checkbox" data-always name="<?php echo esc_attr($prefix . '[always]'); ?>" value="1" <?php checked((bool) $always); ?>>
		<?php if ($specific): ?>
			<input type="checkbox" data-specific name="<?php echo esc_attr($prefix . '[select_specific_dates]'); ?>" value="1" <?php checked(!empty($row['select_specific_dates'])); ?>>
			<input type="hidden" data-dates name="<?php echo esc_attr($prefix . '[specific_dates]'); ?>" value="<?php echo esc_attr(isset($row['specific_dates']) ? $row['specific_dates'] : ''); ?>">
		<?php elseif (!empty($row['select_specific_dates'])): ?>
			<?php // PRO off (no active licence): keep the saved dates, a save must not turn the rule into a weekly one. ?>
			<input type="hidden" name="<?php echo esc_attr($prefix . '[select_specific_dates]'); ?>" value="1">
			<input type="hidden" name="<?php echo esc_attr($prefix . '[specific_dates]'); ?>" value="<?php echo esc_attr(isset($row['specific_dates']) ? $row['specific_dates'] : ''); ?>">
		<?php endif; ?>
		<?php if ($dayService): ?>
			<?php if ($withResources): ?>
				<input type="hidden" data-for="resource" name="<?php echo esc_attr($prefix . '[day_specific_resource]'); ?>" value="<?php echo esc_attr(!empty($row['day_specific_resource']) ? $row['day_specific_resource'] : '0'); ?>">
			<?php endif; ?>
			<input type="hidden" data-for="service" name="<?php echo esc_attr($prefix . '[day_specific_service]'); ?>" value="<?php echo esc_attr(!empty($row['day_specific_service']) ? $row['day_specific_service'] : '0'); ?>">
		<?php endif; ?>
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
				<?php if ($specific): ?>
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
				<?php endif; ?>
				<?php if ($locked): ?>
					<div class="sbs-segmented sbs-rule__mode">
						<span class="sbs-segmented__option" aria-checked="true"><?php esc_html_e('Every week', 'salon-booking-system'); ?></span>
						<span class="sbs-rule__locked sln-profeature sln-profeature--disabled sln-profeature__tooltip-wrapper">
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
							echo $plugin->loadView('metabox/_pro_feature_tooltip', array('additional_classes' => 'sln-profeature--switch--bare', 'trigger' => 'sln-select-specific-dates'));
							?>
							<span class="sbs-segmented__option"><?php esc_html_e('Specific dates', 'salon-booking-system'); ?></span>
						</span>
					</div>
				<?php endif; ?>
				<div class="sbs-rule__days">
					<?php foreach ($weekDays as $day): ?>
						<button type="button" class="sbs-rule__day" data-toggle-day="<?php echo (int) $day['key']; ?>" aria-pressed="false" aria-label="<?php echo esc_attr($day['name']); ?>"><?php echo esc_html($day['short']); ?></button>
					<?php endforeach; ?>
				</div>
				<div class="sbs-rule__links" data-week-links>
					<button type="button" class="sbs-rule__link" data-set-days="2,3,4,5,6"><?php esc_html_e('Mon to Fri', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-rule__link" data-set-days="1,2,3,4,5,6,7"><?php esc_html_e('Every day', 'salon-booking-system'); ?></button>
				</div>
				<p class="sbs-rule__hint" data-note="days" hidden><?php esc_html_e('This rule has no open days.', 'salon-booking-system'); ?></p>
			</div>
		</div>

		<div class="sbs-rule__row" role="group" aria-label="<?php echo esc_attr_x('Hours', 'opening hours', 'salon-booking-system'); ?>">
			<div class="sbs-rule__label"><?php echo esc_html_x('Hours', 'opening hours', 'salon-booking-system'); ?></div>
			<div class="sbs-rule__field">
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
						<?php do_action('sln.settings.availability_row.after_shift_content', $row, $prefix, $s); ?>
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

		<?php if ($dayService && $specific): ?>
			<div class="sbs-rule__row" data-for-row role="group" aria-label="<?php esc_attr_e('Service', 'salon-booking-system'); ?>" hidden>
				<div class="sbs-rule__label"><?php esc_html_e('Service', 'salon-booking-system'); ?></div>
				<div class="sbs-rule__field">
					<div class="sbs-rule__for">
						<?php if ($withResources): ?>
							<select data-pick="resource" aria-label="<?php esc_attr_e('Select resource', 'salon-booking-system'); ?>"></select>
						<?php endif; ?>
						<select data-pick="service" aria-label="<?php esc_attr_e('Select service', 'salon-booking-system'); ?>"></select>
					</div>
					<p class="sbs-rule__hint" data-note="resource" hidden><?php esc_html_e('Choose a service too: the resource only shortens the list of services, it does not limit this rule.', 'salon-booking-system'); ?></p>
				</div>
			</div>
		<?php endif; ?>

		<?php do_action('sln.settings.availability_row.after_shifts', $row, $prefix); ?>

		<div class="sbs-rule__row sbs-rule__row--valid" role="group" aria-label="<?php esc_attr_e('Valid', 'salon-booking-system'); ?>">
			<div class="sbs-rule__label"><?php esc_html_e('Valid', 'salon-booking-system'); ?></div>
			<div class="sbs-rule__field">
				<div class="sbs-segmented" role="radiogroup" aria-label="<?php esc_attr_e('Valid', 'salon-booking-system'); ?>">
					<button type="button" class="sbs-segmented__option" role="radio" data-valid="1" aria-checked="false"><?php esc_html_e('All year', 'salon-booking-system'); ?></button>
					<button type="button" class="sbs-segmented__option" role="radio" data-valid="0" aria-checked="false"><?php esc_html_e('Between dates', 'salon-booking-system'); ?></button>
				</div>
				<div class="sbs-rule__dates" hidden>
					<div class="sbs-rule__date" role="group" aria-label="<?php esc_attr_e('Apply from', 'salon-booking-system'); ?>"><?php SLN_Form::fieldJSDate($prefix . '[from_date]', $dates['from_date']); ?></div>
					<span><?php esc_html_e('to', 'salon-booking-system'); ?></span>
					<div class="sbs-rule__date" role="group" aria-label="<?php esc_attr_e('Until', 'salon-booking-system'); ?>"><?php SLN_Form::fieldJSDate($prefix . '[to_date]', $dates['to_date']); ?></div>
				</div>
				<p class="sbs-rule__error" data-note="dates" role="alert" hidden></p>
				<p class="sbs-rule__hint" data-note="paused" hidden><?php esc_html_e('During this period your all-year rules are paused: only rules with dates apply.', 'salon-booking-system'); ?></p>
			</div>
		</div>
	</div>
</div>
