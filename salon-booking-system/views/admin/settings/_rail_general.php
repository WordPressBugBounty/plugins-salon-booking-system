<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Admin UI v2: General tab rail, a live sketch of what customers see.
 * js/admin/settings-shell.js fills it from the form as fields change.
 *
 * @var string $siteName WordPress site name (used when the salon name is empty)
 * @var array  $staff    up to three published assistant names
 * @var string $logoUrl  current logo, or ''
 * @var array  $dates    date format key => sample date
 * @var array  $times    time format key => sample time
 */
$sln_rail_data = array(
	'siteName' => $siteName,
	'dates' => $dates,
	'times' => $times,
);
?>
<aside class="sbs-rail" aria-label="<?php esc_attr_e('Preview', 'salon-booking-system'); ?>"
	data-rail-data="<?php echo esc_attr(wp_json_encode($sln_rail_data)); ?>">
	<div class="sbs-rail__panel">
		<p class="sbs-rail__eyebrow"><?php esc_html_e('What customers see', 'salon-booking-system'); ?></p>
		<div class="sbs-rail__card">
			<div class="sbs-rail__salon">
				<span class="sbs-rail__logo" data-rail="logo">
					<?php if ($logoUrl) : ?>
						<img src="<?php echo esc_url($logoUrl); ?>" alt="">
					<?php endif; ?>
				</span>
				<span class="sbs-rail__salon-text">
					<span class="sbs-rail__name" data-rail="name"></span>
					<span class="sbs-rail__address" data-rail="address"></span>
				</span>
			</div>
			<div class="sbs-rail__step" data-rail="staff">
				<p class="sbs-rail__step-title"><?php esc_html_e('Choose an assistant', 'salon-booking-system'); ?></p>
				<ul class="sbs-rail__options">
					<li data-rail="any"><?php esc_html_e('Choose an assistant for me', 'salon-booking-system'); ?></li>
					<?php foreach ($staff as $name) : ?>
						<li><?php echo esc_html($name); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<p class="sbs-rail__when" data-rail="when"></p>
		</div>
		<p class="sbs-rail__note"><?php esc_html_e('Updates as you edit. Changes go live when you save.', 'salon-booking-system'); ?></p>
	</div>
</aside>
