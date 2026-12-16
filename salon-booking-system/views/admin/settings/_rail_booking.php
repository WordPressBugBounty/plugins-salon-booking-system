<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Admin UI v2: Booking rules rail, the start times one service gets on one
 * day under the rules in the form (SLN_Admin_SlotPreview). Filled and kept
 * in step with unsaved changes by js/admin/settings-shell.js.
 *
 * @var array  $services id => label
 * @var array  $request  url, action, nonce
 * @var string $staffUrl Assistants list, or '' when assistants are off
 */
?>
<aside class="sbs-rail sbs-slots" aria-label="<?php esc_attr_e('Slot preview', 'salon-booking-system'); ?>"
	data-slot-preview="<?php echo esc_attr(wp_json_encode($request)); ?>">
	<div class="sbs-rail__panel">
		<p class="sbs-rail__eyebrow"><?php esc_html_e('Slot preview', 'salon-booking-system'); ?></p>
		<?php if (!$services) : ?>
			<p class="sbs-rail__note"><?php esc_html_e('Add a service to preview its start times.', 'salon-booking-system'); ?></p>
		<?php else : ?>
			<label class="sbs-slots__field">
				<span><?php esc_html_e('Service', 'salon-booking-system'); ?></span>
				<select class="sbs-slots__service" data-slots="service">
					<?php foreach ($services as $id => $label) : ?>
						<option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<div class="sbs-rail__card sbs-slots__card" aria-live="polite" aria-busy="true">
				<div class="sbs-slots__day">
					<button type="button" class="sbs-slots__nav" data-slots="prev" aria-label="<?php esc_attr_e('Previous open day', 'salon-booking-system'); ?>" disabled>&lsaquo;</button>
					<p class="sbs-slots__label" data-slots="label"><?php esc_html_e('Loading…', 'salon-booking-system'); ?></p>
					<button type="button" class="sbs-slots__nav" data-slots="next" aria-label="<?php esc_attr_e('Next open day', 'salon-booking-system'); ?>" disabled>&rsaquo;</button>
				</div>
				<ul class="sbs-slots__grid" data-slots="times"></ul>
				<p class="sbs-slots__empty" data-slots="empty" hidden></p>
				<ul class="sbs-slots__notes" data-slots="notes"></ul>
			</div>
			<p class="sbs-slots__window" data-slots="window"></p>
		<?php endif; ?>
		<p class="sbs-rail__note"><?php esc_html_e('Updates as you edit. Changes go live when you save.', 'salon-booking-system'); ?></p>
	</div>
	<div class="sbs-slots__aside">
		<p class="sbs-slots__aside-title"><?php esc_html_e('Bookings and staff hours come on top', 'salon-booking-system'); ?></p>
		<p class="sbs-slots__aside-text">
			<?php esc_html_e('Times already booked, full capacity and assistants\' own hours can hide more slots on the booking form.', 'salon-booking-system'); ?>
			<?php if ($staffUrl) : ?>
				<a href="<?php echo esc_url($staffUrl); ?>"><?php esc_html_e('Check staff hours', 'salon-booking-system'); ?></a>
			<?php endif; ?>
		</p>
	</div>
</aside>
