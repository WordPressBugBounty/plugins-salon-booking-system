<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Opening hours preview, admin UI v2: one real week of the hours set on the
 * screen (SLN_Admin_WeekPreview). js/admin/week-preview.js fills it when the
 * section opens and keeps it in step with unsaved changes. Screens opt in
 * through _availability_preview.php, which the classic design keeps.
 *
 * @var SLN_Plugin $plugin
 * @var array      $week_preview type   salon | service | attendant | an add-on's own
 *                               id     post id, 0 for the salon
 *                               shop   shop id, 0 without one
 *                               fields what the form calls: availabilities, holidays,
 *                                      duration, interval, main_* (used when empty)
 */

SLN_Action_InitScripts::enqueueWeekPreview();
$preview = $week_preview + array('id' => 0, 'shop' => 0, 'fields' => array());
$type = $preview['type'];
$request = array(
	// shop=0: an add-on must not swap in the settings of the shop used last.
	'url' => admin_url('admin-ajax.php?shop=0'),
	'action' => SLN_Admin_WeekPreview::ACTION,
	'nonce' => wp_create_nonce(SLN_Admin_WeekPreview::NONCE),
	'type' => $type,
	'id' => (int) $preview['id'],
	'shop' => (int) $preview['shop'],
	'fields' => $preview['fields'],
	'error' => __('The preview could not be updated. It may not show your latest changes.', 'salon-booking-system'),
);
$person = in_array($type, array('service', 'attendant'), true);
?>
<?php if (!empty($embedded)): // inside a section of its own page ?>
<div class="sbs-sub">
	<h3 class="sbs-sub__title"><?php esc_html_e('Availability preview', 'salon-booking-system'); ?></h3>
	<p class="sbs-sub__help"><?php esc_html_e('Week by week, with your unsaved changes.', 'salon-booking-system'); ?></p>
	<div>
<?php else: ?>
<div class="sln-box sln-box--main sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php $person ? esc_html_e('Availability preview', 'salon-booking-system') : esc_html_e('Opening hours preview', 'salon-booking-system'); ?>
		<span class="block"><?php esc_html_e('Week by week, with your unsaved changes.', 'salon-booking-system'); ?></span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
<?php endif; ?>
		<div class="sbs-week" data-week-preview="<?php echo esc_attr(wp_json_encode($request)); ?>">
			<p class="sbs-week__summary" role="status"><?php esc_html_e('Loading…', 'salon-booking-system'); ?></p>
			<p class="sbs-week__error" role="alert" hidden></p>
			<div class="sbs-week__body is-empty"></div>
			<p class="sbs-week__foot">
				<?php
				if ($type === 'service') {
					esc_html_e('Start times leave room for the length of the service. Bookings and staff can leave fewer times.', 'salon-booking-system');
				} elseif ($type === 'attendant') {
					esc_html_e('Bookings and the length of a service can leave fewer times.', 'salon-booking-system');
				} else {
					esc_html_e('These are opening hours. Bookings, staff and the length of a service can leave fewer times.', 'salon-booking-system');
				}
				?>
				<button type="button" class="sbs-week__link" data-open-slots hidden><?php esc_html_e('See the times for a service', 'salon-booking-system'); ?></button>
			</p>
		</div>
	</div>
</div>
