<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery

/**
 * Admin UI v2: KPI cards above the Bookings list and status badges.
 * Only active when SLN_Action_InitScripts::isAdminUiV2() is true.
 */
class SLN_Admin_BookingsOverview
{
	const CACHE_TTL = 300;

	/** Status => badge tone (ok, wait, error, off). */
	private static $tones = array(
		SLN_Enum_BookingStatus::CONFIRMED => 'ok',
		SLN_Enum_BookingStatus::PAID => 'ok',
		SLN_Enum_BookingStatus::PAY_LATER => 'wait',
		SLN_Enum_BookingStatus::PENDING => 'wait',
		SLN_Enum_BookingStatus::PENDING_PAYMENT => 'wait',
		SLN_Enum_BookingStatus::CANCELED => 'error',
		SLN_Enum_BookingStatus::ERROR => 'error',
	);

	/** @var SLN_Plugin */
	private $plugin;

	public function __construct(SLN_Plugin $plugin)
	{
		$this->plugin = $plugin;
		add_action('admin_notices', array($this, 'renderKpis'));
	}

	/** Badge markup for a booking status; used by the Bookings list column. */
	public static function badge($status)
	{
		$label = $status === SLN_Enum_BookingStatus::TRASH
			? __('Trash', 'salon-booking-system')
			: SLN_Enum_BookingStatus::getLabel($status);
		$tone = isset(self::$tones[$status]) ? self::$tones[$status] : 'off';

		return sprintf(
			'<span class="sbs-badge sbs-badge--%1$s"><span class="sbs-badge__dot" aria-hidden="true"></span>%2$s</span>',
			esc_attr($tone),
			esc_html($label)
		);
	}

	/**
	 * Round avatar: the given image markup (an assistant photo) or the
	 * initials of $name. No Gravatar, so no request leaves the site.
	 *
	 * @param string $name
	 * @param string $imageHtml Already escaped <img>, or ''.
	 * @return string
	 */
	public static function avatar($name, $imageHtml = '')
	{
		if ($imageHtml !== '') {
			return '<span class="sbs-avatar sbs-avatar--image" aria-hidden="true">' . $imageHtml . '</span>';
		}

		return '<span class="sbs-avatar" aria-hidden="true">' . esc_html(self::initials($name)) . '</span>';
	}

	/**
	 * @param string $name
	 * @return string Up to two letters, or "?" for an empty name.
	 */
	public static function initials($name)
	{
		$words = preg_split('/\s+/u', trim(wp_strip_all_tags((string) $name)), -1, PREG_SPLIT_NO_EMPTY);
		if (!$words) {
			return '?';
		}
		$first = array_shift($words);
		$last = $words ? array_pop($words) : '';
		$letter = function ($word) {
			return function_exists('mb_substr') ? mb_strtoupper(mb_substr($word, 0, 1)) : strtoupper(substr($word, 0, 1));
		};

		return $letter($first) . ($last !== '' ? $letter($last) : '');
	}

	/**
	 * Confirm / Decline buttons for a booking waiting for approval. Shown
	 * when "booking confirmation" is on, like the classic Quick approval
	 * icons; in the free version Confirm links to the PRO page.
	 *
	 * @param SLN_Wrapper_Booking $booking
	 * @return string
	 */
	public static function quickConfirm($booking)
	{
		if (
			$booking->getStatus() !== SLN_Enum_BookingStatus::PENDING
			|| !SLN_Plugin::getInstance()->getSettings()->get('confirmation')
		) {
			return '';
		}

		if (!defined('SLN_VERSION_PAY')) {
			return sprintf(
				'<div class="sbs-quick"><a class="sbs-quick__btn sbs-quick__btn--confirm is-locked" href="%1$s" target="_blank" rel="noopener" title="%2$s">%3$s <span class="sbs-quick__pro">PRO</span></a></div>',
				esc_url(defined('SLN_PRICING_URL') ? SLN_PRICING_URL : 'https://www.salonbookingsystem.com/plugin-pricing-2/'),
				esc_attr__('Switch to PRO to unlock the "Quick approval"', 'salon-booking-system'),
				esc_html__('Confirm', 'salon-booking-system')
			);
		}

		$id = (int) $booking->getId();

		return sprintf(
			'<div class="sbs-quick" data-booking-id="%1$d">'
			. '<button type="button" class="sbs-quick__btn sbs-quick__btn--confirm" data-status="%2$s" aria-label="%3$s">%4$s</button>'
			. '<button type="button" class="sbs-quick__btn sbs-quick__btn--decline" data-status="%5$s" aria-label="%6$s">%7$s</button>'
			. '</div>',
			$id,
			esc_attr(SLN_Enum_BookingStatus::CONFIRMED),
			/* translators: %d: booking ID */
			esc_attr(sprintf(__('Confirm booking %d', 'salon-booking-system'), $id)),
			esc_html__('Confirm', 'salon-booking-system'),
			esc_attr(SLN_Enum_BookingStatus::CANCELED),
			/* translators: %d: booking ID */
			esc_attr(sprintf(__('Decline booking %d', 'salon-booking-system'), $id)),
			esc_html__('Decline', 'salon-booking-system')
		);
	}

	/** Drops today's cached KPI numbers, e.g. after a quick status change. */
	public static function flushKpis()
	{
		delete_transient(self::kpiCacheKey());
	}

	private static function kpiCacheKey()
	{
		return 'sln_bookings_kpis_' . md5(current_time('Y-m-d') . '|' . get_current_blog_id());
	}

	public function renderKpis()
	{
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen || $screen->id !== 'edit-' . SLN_Plugin::POST_TYPE_BOOKING) {
			return;
		}
		$kpis = $this->getKpis();
		$listUrl = admin_url('edit.php?post_type=' . SLN_Plugin::POST_TYPE_BOOKING);
		$format = $this->plugin->format();
		?>
		<div class="notice sbs-kpis" role="region" aria-label="<?php esc_attr_e('Bookings at a glance', 'salon-booking-system'); ?>">
			<div class="sbs-kpi">
				<p class="sbs-kpi__label"><?php esc_html_e('Today', 'salon-booking-system'); ?></p>
				<p class="sbs-kpi__value"><?php echo esc_html(number_format_i18n($kpis['today'])); ?>
					<span class="sbs-kpi__unit"><?php echo esc_html(_n('booking', 'bookings', $kpis['today'], 'salon-booking-system')); ?></span></p>
			</div>
			<div class="sbs-kpi<?php echo $kpis['pending'] ? ' sbs-kpi--wait' : ''; ?>">
				<p class="sbs-kpi__label"><?php esc_html_e('To confirm', 'salon-booking-system'); ?></p>
				<p class="sbs-kpi__value"><?php echo esc_html(number_format_i18n($kpis['pending'])); ?>
					<?php if ($kpis['pending']) : ?>
						<a class="sbs-kpi__link" href="<?php echo esc_url(add_query_arg('post_status', SLN_Enum_BookingStatus::PENDING, $listUrl)); ?>"><?php esc_html_e('Review', 'salon-booking-system'); ?></a>
					<?php endif; ?></p>
			</div>
			<div class="sbs-kpi">
				<p class="sbs-kpi__label"><?php esc_html_e('This week', 'salon-booking-system'); ?></p>
				<p class="sbs-kpi__value"><?php echo wp_kses_post($format->money($kpis['week'], false)); ?></p>
			</div>
			<div class="sbs-kpi">
				<p class="sbs-kpi__label"><?php esc_html_e('No-shows (30 days)', 'salon-booking-system'); ?></p>
				<p class="sbs-kpi__value"><?php echo esc_html(number_format_i18n($kpis['noShows'])); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * today: active bookings starting today; pending: waiting for the salon
	 * to confirm; week: confirmed/paid/pay-later amounts this week (week
	 * start from settings); noShows: marked no-show in the last 30 days.
	 */
	private function getKpis()
	{
		$today = current_time('Y-m-d');
		$cacheKey = self::kpiCacheKey();
		$cached = get_transient($cacheKey);
		if (is_array($cached)) {
			return $cached;
		}

		global $wpdb;
		$type = SLN_Plugin::POST_TYPE_BOOKING;
		$active = array(
			SLN_Enum_BookingStatus::CONFIRMED,
			SLN_Enum_BookingStatus::PAID,
			SLN_Enum_BookingStatus::PAY_LATER,
			SLN_Enum_BookingStatus::PENDING,
			SLN_Enum_BookingStatus::PENDING_PAYMENT,
		);
		$earning = array(
			SLN_Enum_BookingStatus::CONFIRMED,
			SLN_Enum_BookingStatus::PAID,
			SLN_Enum_BookingStatus::PAY_LATER,
		);
		$weekStart = (int) $this->plugin->getSettings()->get('week_start');
		$dow = (int) current_time('w');
		$from = gmdate('Y-m-d', strtotime($today . ' -' . (($dow - $weekStart + 7) % 7) . ' days'));
		$to = gmdate('Y-m-d', strtotime($from . ' +6 days'));
		$monthAgo = gmdate('Y-m-d', strtotime($today . ' -30 days'));

		$kpis = array(
			'today' => (int) $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_sln_booking_date'
				WHERE p.post_type = %s AND p.post_status IN (" . implode(',', array_fill(0, count($active), '%s')) . ") AND d.meta_value = %s",
				array_merge(array($type), $active, array($today))
			)),
			'pending' => (int) $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s",
				$type,
				SLN_Enum_BookingStatus::PENDING
			)),
			'week' => (float) $wpdb->get_var($wpdb->prepare(
				"SELECT COALESCE(SUM(CAST(a.meta_value AS DECIMAL(12,2))), 0) FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_sln_booking_date'
				JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_sln_booking_amount'
				WHERE p.post_type = %s AND p.post_status IN (" . implode(',', array_fill(0, count($earning), '%s')) . ") AND d.meta_value BETWEEN %s AND %s",
				array_merge(array($type), $earning, array($from, $to))
			)),
			'noShows' => (int) $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_sln_booking_date'
				JOIN {$wpdb->postmeta} n ON n.post_id = p.ID AND n.meta_key = 'no_show' AND n.meta_value = '1'
				WHERE p.post_type = %s AND p.post_status <> 'trash' AND d.meta_value BETWEEN %s AND %s",
				$type,
				$monthAgo,
				$today
			)),
		);

		set_transient($cacheKey, $kpis, self::CACHE_TTL);

		return $kpis;
	}
}
