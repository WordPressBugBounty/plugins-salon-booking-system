<?php
if (!defined('ABSPATH')) {
	exit;
}
/**
 * Welcome card for the new admin design. Printed in the footer inside a
 * template; js/admin/v2-welcome.js moves it under the page title.
 *
 * @var bool   $canSettings
 * @var string $styleUrl
 */
$points = array(
	array(
		'icon' => '<rect x="3" y="4" width="18" height="6" rx="2"></rect><rect x="3" y="14" width="18" height="6" rx="2"></rect><path d="M15 7l1.5 1.5L18 7"></path>',
		'title' => __('Clearer pages', 'salon-booking-system'),
		'text' => __('Services, assistants, customers and settings are split into sections you open and close, each with a short summary.', 'salon-booking-system'),
	),
	array(
		'icon' => '<circle cx="11" cy="11" r="6"></circle><path d="M20 20l-4.5-4.5"></path>',
		'title' => __('Search on every list', 'salon-booking-system'),
		'text' => __('Results update as you type. Booking filters apply as soon as you pick them.', 'salon-booking-system'),
	),
	array(
		'icon' => '<rect x="4" y="15" width="16" height="5" rx="2.5"></rect><path d="M12 4v7M9 8l3 3 3-3"></path>',
		'title' => __('Save without scrolling', 'salon-booking-system'),
		'text' => __('When you change something, the Save button stays at the bottom of the screen.', 'salon-booking-system'),
	),
	array(
		'icon' => '<path d="M4 12a8 8 0 1 0 2.3-5.6"></path><path d="M4 4v4h4"></path><path d="M12 8v4l3 2"></path>',
		'title' => __('Old names are still shown', 'salon-booking-system'),
		/* translators: %s: example of how an old field name is shown */
		'text' => sprintf(__('A renamed field shows its old label, like %s', 'salon-booking-system'), '<span class="sbs-welcome__was">' . esc_html__('Was “Hide prices”.', 'salon-booking-system') . '</span>'),
	),
);
$allowed = array('span' => array('class' => true));
$svg = array(
	'path' => array('d' => true),
	'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true),
	'circle' => array('cx' => true, 'cy' => true, 'r' => true),
);
?>
<template id="sbs-welcome-template">
<section class="sbs-welcome" aria-labelledby="sbs-welcome-title">
	<button type="button" class="sbs-welcome__x" data-welcome-close aria-label="<?php esc_attr_e('Close', 'salon-booking-system'); ?>">
		<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
	</button>
	<p class="sbs-welcome__eyebrow"><?php esc_html_e('What’s new', 'salon-booking-system'); ?></p>
	<h2 class="sbs-welcome__title" id="sbs-welcome-title"><?php esc_html_e('Salon Booking has a new look', 'salon-booking-system'); ?></h2>
	<p class="sbs-welcome__lead"><?php esc_html_e('Same features, easier to find. Here’s what changed:', 'salon-booking-system'); ?></p>

	<ul class="sbs-welcome__points">
		<?php foreach ($points as $point) : ?>
		<li class="sbs-welcome__point">
			<span class="sbs-welcome__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?php echo wp_kses($point['icon'], $svg); ?></svg></span>
			<span>
				<strong class="sbs-welcome__point-title"><?php echo esc_html($point['title']); ?></strong>
				<span class="sbs-welcome__point-text"><?php echo wp_kses($point['text'], $allowed); ?></span>
			</span>
		</li>
		<?php endforeach; ?>
	</ul>

	<?php if ($canSettings) : ?>
	<p class="sbs-welcome__ai">
		<span class="sbs-welcome__ai-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 16l.7 1.8 1.8.7-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7z"/></svg></span>
		<span><strong><?php esc_html_e('Can’t find a setting?', 'salon-booking-system'); ?></strong> <?php esc_html_e('Ask the AI assistant in the corner of any settings page. It shows you where the setting is, or changes it for you.', 'salon-booking-system'); ?></span>
	</p>
	<?php endif; ?>

	<div class="sbs-welcome__actions">
		<?php if ($canSettings) : ?>
		<button type="button" class="sbs-welcome__btn sbs-welcome__btn--main" data-welcome-tour><?php esc_html_e('Take a 1-minute tour', 'salon-booking-system'); ?></button>
		<button type="button" class="sbs-welcome__btn sbs-welcome__btn--tonal" data-welcome-close><?php esc_html_e('Got it', 'salon-booking-system'); ?></button>
		<p class="sbs-welcome__old">
			<?php esc_html_e('Prefer the old layout for now?', 'salon-booking-system'); ?>
			<a href="<?php echo esc_url($styleUrl); ?>"><?php esc_html_e('Switch back in Settings → Style', 'salon-booking-system'); ?></a>.
		</p>
		<?php else : ?>
		<button type="button" class="sbs-welcome__btn sbs-welcome__btn--main" data-welcome-close><?php esc_html_e('Got it', 'salon-booking-system'); ?></button>
		<?php endif; ?>
	</div>
</section>
</template>
