<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * One week of the opening hours preview, replaced as a whole on changes.
 *
 * @var array  $week SLN_Admin_WeekPreview::compute()
 * @var string $uid  prefix for ids, one per preview on the page
 */

$scale = $week['scale'];
$at = function ($minute) use ($scale) {
	return round(($minute - $scale['from']) / ($scale['to'] - $scale['from']) * 100, 3);
};
$bars = function ($ranges, $class) use ($at) {
	foreach ($ranges as $range) {
		printf(
			'<span class="%s" style="left:%s%%;width:%s%%"></span>',
			esc_attr($class),
			esc_attr($at($range[0])),
			esc_attr($at($range[1]) - $at($range[0]))
		);
	}
};
?>
<div class="sbs-week__nav">
	<button type="button" class="sbs-week__arrow" data-week="<?php echo esc_attr($week['prev']); ?>" data-nav="prev" aria-label="<?php esc_attr_e('Previous week', 'salon-booking-system'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
	<strong class="sbs-week__label"><?php echo esc_html($week['label']); ?></strong>
	<button type="button" class="sbs-week__arrow" data-week="<?php echo esc_attr($week['next']); ?>" data-nav="next" aria-label="<?php esc_attr_e('Next week', 'salon-booking-system'); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
	<?php if ($week['isCurrent']): ?>
		<span class="sbs-week__now"><?php esc_html_e('This week', 'salon-booking-system'); ?></span>
	<?php else: ?>
		<button type="button" class="sbs-week__link" data-week="" data-nav="today"><?php esc_html_e('Back to this week', 'salon-booking-system'); ?></button>
	<?php endif; ?>
	<?php if ($week['change']): ?>
		<button type="button" class="sbs-week__link sbs-week__change" data-week="<?php echo esc_attr($week['change']['date']); ?>" data-nav="change"><?php echo esc_html($week['change']['label']); ?></button>
	<?php endif; ?>
</div>
<?php foreach ($week['notes'] as $note): ?>
	<p class="sbs-week__note"><?php echo esc_html($note); ?></p>
<?php endforeach; ?>
<div class="sbs-week__table">
	<div class="sbs-week__scale" aria-hidden="true">
		<div class="sbs-week__ticks" dir="ltr">
			<?php foreach ($scale['ticks'] as $tick): ?><span style="left:<?php echo esc_attr($at($tick['at'])); ?>%"><?php echo esc_html($tick['label']); ?></span><?php endforeach; ?>
		</div>
	</div>
	<?php foreach ($week['days'] as $day): ?>
		<?php $id = $uid . '-' . $day['date']; ?>
		<div class="sbs-week__day<?php echo $day['open'] ? '' : ' is-closed'; ?><?php echo $day['isToday'] ? ' is-today' : ''; ?>">
			<button type="button" class="sbs-week__row" data-day="<?php echo esc_attr($day['date']); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr($id); ?>">
				<span class="sbs-week__name"><strong><?php echo esc_html($day['name']); ?></strong> <span><?php echo esc_html($day['dateText']); ?><?php if ($day['isToday']): ?> · <?php esc_html_e('Today', 'salon-booking-system'); ?><?php endif; ?></span></span>
				<span class="sbs-week__hours"><?php echo esc_html($day['hours']); ?></span>
				<span class="sbs-week__bar" dir="ltr" aria-hidden="true">
					<?php foreach ($scale['ticks'] as $tick): ?><i style="left:<?php echo esc_attr($at($tick['at'])); ?>%"></i><?php endforeach; ?>
					<?php $bars($day['cut'], 'sbs-week__cut'); ?>
					<?php $bars($day['closed'], 'sbs-week__off'); ?>
					<?php $bars($day['open'], 'sbs-week__open'); ?>
				</span>
				<span class="sbs-week__tag<?php echo $day['off'] ? ' is-off' : ''; ?>"><?php echo esc_html($day['tag']); ?></span>
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
			</button>
			<div class="sbs-week__detail" id="<?php echo esc_attr($id); ?>" hidden>
				<?php foreach ($day['reasons'] as $reason): ?>
					<p><?php echo esc_html($reason); ?></p>
				<?php endforeach; ?>
				<?php if ($day['groups']): ?>
					<p>
						<?php
						echo esc_html(sprintf(
							/* translators: 1: first time, 2: last time, 3: number of times, 4: minutes */
							_n(
								'Bookings can start from %1$s to %2$s: %3$d start time, every %4$d minutes.',
								'Bookings can start from %1$s to %2$s: %3$d start times, every %4$d minutes.',
								$day['starts'],
								'salon-booking-system'
							),
							$day['first'],
							$day['last'],
							$day['starts'],
							$week['interval']
						));
						?>
					</p>
					<dl class="sbs-week__times">
						<?php foreach ($day['groups'] as $group): ?>
							<dt><?php echo esc_html($group['label']); ?></dt>
							<dd><?php foreach ($group['times'] as $time): ?><span><?php echo esc_html($time); ?></span> <?php endforeach; ?></dd>
						<?php endforeach; ?>
					</dl>
				<?php elseif ($day['open']): ?>
					<p>
						<?php
						$week['duration']
							? esc_html_e('These hours are too short for this service.', 'salon-booking-system')
							: esc_html_e('Open, but too short for a start time with your booking interval.', 'salon-booking-system');
						?>
					</p>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
