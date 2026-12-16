<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.NonceVerification.Recommended

/**
 * Admin UI v2: what the customer page shows above the form: the figures and
 * the list of bookings, with no-shows in the same list.
 * Markup: views/admin/_customer_v2.php.
 */
class SLN_Admin_Customers_Profile {

	const PER_PAGE = 10;

	/** @var SLN_Plugin */
	private $plugin;
	/** @var SLN_Wrapper_Customer */
	private $customer;
	/** @var array[] Bookings the current user may see, newest first. */
	private $bookings;

	public function __construct(SLN_Plugin $plugin, SLN_Wrapper_Customer $customer) {
		$this->plugin   = $plugin;
		$this->customer = $customer;
		$this->bookings = $this->load();
	}

	private function load() {
		// Managers of some shops (Multi-Shops) see the bookings made there, and
		// every figure of the page is about those.
		$shops = SLN_Admin_Customers::get_limited_shops();
		$limit = $shops === null ? array() : array('meta_query' => array(
			array('key' => '_sln_booking_shop', 'value' => $shops, 'compare' => 'IN'),
		));
		$this->customer->getBookings($limit); // Kept by the customer for its averages.
		$query = new WP_Query($limit + array(
			'post_type'              => SLN_Plugin::POST_TYPE_BOOKING,
			'author'                 => $this->customer->getId(),
			'post_status'            => array_diff(get_post_stati(), array('trash', 'auto-draft', 'inherit')),
			'posts_per_page'         => -1,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		));

		$now      = current_time('Y-m-d H:i');
		$done     = array(SLN_Enum_BookingStatus::PAY_LATER, SLN_Enum_BookingStatus::PAID, SLN_Enum_BookingStatus::CONFIRMED);
		$active   = array_merge($done, array(SLN_Enum_BookingStatus::PENDING, SLN_Enum_BookingStatus::PENDING_PAYMENT));
		$bookings = array();
		foreach ($query->posts as $post) {
			$start      = trim(get_post_meta($post->ID, '_sln_booking_date', true) . ' ' . (get_post_meta($post->ID, '_sln_booking_time', true) ?: '00:00'));
			$missed     = (string) get_post_meta($post->ID, 'no_show', true) === '1';
			$counts     = in_array($post->post_status, $done, true);
			$bookings[] = array(
				'post'     => $post,
				'start'    => $start,
				'missed'   => $missed,
				'counts'   => $counts,
				'past'     => $start <= $now,
				'upcoming' => !$missed && $start > $now && in_array($post->post_status, $active, true),
				'amount'   => $counts ? (float) get_post_meta($post->ID, '_sln_booking_amount', true) : 0.0,
			);
		}
		usort($bookings, function ($a, $b) {
			return strcmp($b['start'], $a['start']) ?: $b['post']->ID <=> $a['post']->ID;
		});

		return $bookings;
	}

	private function only($key) {
		return array_values(array_filter($this->bookings, function ($booking) use ($key) {
			return $booking[$key];
		}));
	}

	/** @return array|null The first booking still to come. */
	public function next() {
		$upcoming = $this->only('upcoming');

		return $upcoming ? end($upcoming) : null;
	}

	/** @return int Confirmed and paid bookings, as in the customers list. */
	public function count() {
		return count($this->only('counts'));
	}

	/** @return float */
	public function spent() {
		return (float) array_sum(wp_list_pluck($this->bookings, 'amount'));
	}

	/** @return int[] array(missed, bookings whose time has come) */
	public function noShows() {
		$missed = count($this->only('missed'));
		$came   = count(array_filter($this->only('counts'), function ($booking) {
			return $booking['past'] && !$booking['missed'];
		}));

		return array($missed, $missed + $came);
	}

	/** @return string "March 2024": first booking or registration, the older one. */
	public function since() {
		$since = strtotime(get_date_from_gmt(get_userdata($this->customer->getId())->user_registered) . ' UTC');
		$first = end($this->bookings);
		if ($first && strtotime($first['start'] . ' UTC')) {
			$since = min($since, strtotime($first['start'] . ' UTC'));
		}

		return date_i18n(_x('F Y', 'customer since, PHP date format', 'salon-booking-system'), $since, true);
	}

	/** @return string "Tuesday, 10:30": empty while there is no clear habit. */
	public function habit() {
		if ($this->count() < 3) {
			return '';
		}
		$parts = array();
		$days  = (array) ($this->customer->getFavouriteWeekDays() ?: array());
		$times = (array) ($this->customer->getFavouriteTimes() ?: array());
		if ($days && count($days) <= 2) {
			$parts[] = implode(' / ', array_map(array('SLN_Enum_DaysOfWeek', 'getLabel'), $days));
		}
		if ($times && count($times) <= 2) {
			$parts[] = implode(' / ', $times);
		}

		return implode(', ', $parts);
	}

	/** @return string "2.3", or "less than 1" so a small average never reads as none. */
	public static function average($number) {
		if ($number > 0 && $number < 1) {
			return __('less than 1', 'salon-booking-system');
		}

		return number_format_i18n($number, floor($number) === (float) $number ? 0 : 1);
	}

	/** @return string all, upcoming or noshow */
	public function filter() {
		$filter = isset($_GET['bookings']) && is_string($_GET['bookings']) ? sanitize_key($_GET['bookings']) : '';

		return in_array($filter, array('upcoming', 'noshow'), true) ? $filter : 'all';
	}

	/** @return array[] key, label, count, url */
	public function filters() {
		$base = SLN_Admin_Customers::get_edit_customer_link($this->customer->getId());
		$ret  = array();
		foreach (array(
			'all'      => array(__('All', 'salon-booking-system'), count($this->bookings)),
			'upcoming' => array(__('Upcoming', 'salon-booking-system'), count($this->only('upcoming'))),
			'noshow'   => array(__('No-shows', 'salon-booking-system'), count($this->only('missed'))),
		) as $key => $item) {
			$ret[] = array(
				'key'   => $key,
				'label' => $item[0],
				'count' => $item[1],
				'url'   => ($key === 'all' ? $base : add_query_arg('bookings', $key, $base)) . '#customer-bookings',
			);
		}

		return $ret;
	}

	/** @return array rows of the page shown, page, pages, url of a page as callable */
	public function page() {
		$filter = $this->filter();
		$rows   = $this->bookings;
		if ($filter === 'noshow') {
			$rows = $this->only('missed');
		} elseif ($filter === 'upcoming') {
			$rows = array_reverse($this->only('upcoming')); // The next one first.
		}
		$pages = max(1, (int) ceil(count($rows) / self::PER_PAGE));
		$page  = isset($_GET['bookings_page']) ? min($pages, max(1, absint($_GET['bookings_page']))) : 1;
		$base  = SLN_Admin_Customers::get_edit_customer_link($this->customer->getId());

		return array(
			'rows'  => array_map(array($this, 'row'), array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE)),
			'page'  => $page,
			'pages' => $pages,
			'url'   => function ($number) use ($base, $filter) {
				return add_query_arg(array_filter(array(
					'bookings'      => $filter === 'all' ? null : $filter,
					'bookings_page' => $number > 1 ? $number : null,
				)), $base) . '#customer-bookings';
			},
		);
	}

	/** Everything one line of the list shows. Plain text, except badge and price. */
	private function row(array $item) {
		$post     = $item['post'];
		$booking  = $this->plugin->createBooking($post);
		$format   = $this->plugin->format();
		$counts   = $booking->getCountServices();
		$services = array();
		foreach ($booking->getServices() as $service) {
			$id         = $service->getId();
			$services[] = $service->getName() . (isset($counts[$id]) && $counts[$id] > 1 ? ' (' . $counts[$id] . ')' : '');
		}

		$missed = '';
		if ($item['missed']) {
			$at     = get_post_meta($post->ID, 'no_show_marked_at', true);
			$user   = get_userdata((int) get_post_meta($post->ID, 'no_show_marked_by', true));
			$missed = __('Didn’t show up', 'salon-booking-system');
			if ($at && $user) {
				/* translators: 1: date and time, 2: name of the staff member */
				$missed = sprintf(__('Didn’t show up. Marked on %1$s by %2$s.', 'salon-booking-system'), $format->datetime($at), $user->display_name);
			} elseif ($at) {
				/* translators: %s: date and time */
				$missed = sprintf(__('Didn’t show up. Marked on %s.', 'salon-booking-system'), $format->datetime($at));
			}
		}

		/**
		 * Short texts of add-ons next to the services, e.g. the shop.
		 *
		 * @param string[]            $details
		 * @param SLN_Wrapper_Booking $booking
		 */
		$details = (array) apply_filters('sln.admin_customers.booking_details', array(), $booking);
		$reviews = get_comments(array('post_id' => $post->ID, 'type' => 'sln_review', 'number' => 1));
		$deposit = $post->post_status === SLN_Enum_BookingStatus::PAID ? (float) get_post_meta($post->ID, '_sln_booking_deposit', true) : 0;
		$actions = array();
		if (current_user_can('edit_post', $post->ID)) {
			$actions['edit'] = '<a href="' . esc_url(get_edit_post_link($post->ID, 'raw')) . '">' . esc_html__('Open', 'salon-booking-system') . '</a>';
		}
		// "Duplicate" and the SOAP notes of the add-on come from here.
		$actions = apply_filters('post_row_actions', $actions, $post);
		if (current_user_can('delete_post', $post->ID)) {
			$actions['trash'] = '<a class="is-danger" href="' . esc_url(get_delete_post_link($post->ID)) . '">' . esc_html__('Move to trash', 'salon-booking-system') . '</a>';
		}

		return array(
			'id'        => $post->ID,
			'url'       => isset($actions['edit']) ? get_edit_post_link($post->ID, 'raw') : '',
			'date'      => $format->datetime($booking->getStartsAt()),
			'services'  => implode(', ', $services),
			'assistant' => (string) $booking->getAttendantsString(),
			'details'   => array_filter(array_map('strval', $details)),
			'badge'     => SLN_Admin_BookingsOverview::badge($post->post_status),
			'price'     => $format->money($booking->getAmount(), false),
			'deposit'   => $deposit ? $format->money($deposit, false) : '',
			'missed'    => $missed,
			'rating'    => max(0, min(5, (int) $booking->getRating())),
			'review'    => $reviews ? $reviews[0]->comment_content : '',
			'actions'   => $actions,
		);
	}
}
