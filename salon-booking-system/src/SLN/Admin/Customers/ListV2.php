<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.DB.PreparedSQL.NotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery
// phpcs:ignoreFile WordPress.Security.NonceVerification.Recommended

/**
 * Admin UI v2: the Customers list. One column for who the customer is, then
 * last visit, next booking and amount spent, with search, sort and filters
 * that work on all customers, not only the page shown.
 *
 * Counts and amounts use the same booking statuses as
 * SLN_Wrapper_Customer::getCompletedBookings().
 */
class SLN_Admin_Customers_ListV2 extends SLN_Admin_Customers_List {

	const NEW_DAYS = 30;
	const INACTIVE_DAYS = 90;

	/** @var array<int, object> Booking figures of the customers on this page. */
	private static $figures = array();

	/** @var array<string, int>|null Customers per filter. */
	private $counts;

	public function get_columns() {
		$columns = array(
			'cb'           => '<input type="checkbox" />',
			'customer'     => __('Customer', 'salon-booking-system'),
			'last_visit'   => __('Last visit', 'salon-booking-system'),
			'next_booking' => __('Next booking', 'salon-booking-system'),
			'total_amount' => __('Spent', 'salon-booking-system'),
			'ID'           => __('Customer ID', 'salon-booking-system'),
		);
		if (!$this->get_bulk_actions()) {
			unset($columns['cb']);
		}

		return apply_filters('sln.admin_customers_list.columns', $columns);
	}

	protected function get_sortable_columns() {
		return array(
			'customer'     => array('name', false),
			'last_visit'   => array('last_visit', true),
			'next_booking' => array('next_booking', false),
			'total_amount' => array('spent', true),
		);
	}

	protected function get_default_primary_column_name() {
		return 'customer';
	}

	protected function get_bulk_actions() {
		return array_intersect_key(parent::get_bulk_actions(), array('delete' => 1));
	}

	protected function needs_neutral_login() {
		return true;
	}

	/** @return string[] Filter key => label. */
	private function get_segments() {
		return array(
			''         => __('All', 'salon-booking-system'),
			'new'      => __('New', 'salon-booking-system'),
			'inactive' => __('Not seen for a while', 'salon-booking-system'),
			'noshow'   => __('With no-shows', 'salon-booking-system'),
		);
	}

	private function get_segment() {
		$segment = isset($_GET['show']) && is_string($_GET['show']) ? sanitize_key($_GET['show']) : '';

		return array_key_exists($segment, $this->get_segments()) ? $segment : '';
	}

	/** @return string What the filter in use shows. */
	public function get_segment_help() {
		switch ($this->get_segment()) {
			case 'new':
				/* translators: %d: number of days */
				return sprintf(__('Added in the last %d days, with no older bookings.', 'salon-booking-system'), self::NEW_DAYS);
			case 'inactive':
				/* translators: %d: number of days */
				return sprintf(__('Last visit more than %d days ago and nothing booked.', 'salon-booking-system'), self::inactive_days());
			case 'noshow':
				return __('Missed at least one booking without canceling it.', 'salon-booking-system');
		}

		return '';
	}

	private static function inactive_days() {
		return max(1, (int) apply_filters('sln.admin_customers.inactive_days', self::INACTIVE_DAYS));
	}

	protected function get_views() {
		$views   = array();
		$current = $this->get_segment();
		$base    = remove_query_arg(array('show', 'paged', 'deleted', 'kept', 'action', 'action2', 'users', '_wpnonce', '_wp_http_referer', 'wp_http_referer'));
		foreach ($this->get_segments() as $key => $label) {
			$views[$key === '' ? 'all' : $key] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">%4$s</span></a>',
				esc_url($key === '' ? $base : add_query_arg('show', $key, $base)),
				$key === $current ? ' class="current" aria-current="page"' : '',
				esc_html($label),
				esc_html(number_format_i18n(isset($this->counts[$key]) ? $this->counts[$key] : 0))
			);
		}

		return $views;
	}

	/** @return string[] "field-direction" => label, for the Sort by menu. */
	private function get_sort_choices() {
		return array(
			'last_visit-desc'  => __('Last visit, newest first', 'salon-booking-system'),
			'last_visit-asc'   => __('Last visit, oldest first', 'salon-booking-system'),
			'next_booking-asc' => __('Next booking', 'salon-booking-system'),
			'name-asc'         => __('Name, A to Z', 'salon-booking-system'),
			'name-desc'        => __('Name, Z to A', 'salon-booking-system'),
			'spent-desc'       => __('Most spent', 'salon-booking-system'),
			'bookings-desc'    => __('Most bookings', 'salon-booking-system'),
		);
	}

	/** @return string[] array(field, asc|desc) */
	private function get_sort() {
		$sort    = isset($_GET['sort']) && is_string($_GET['sort']) ? explode('-', sanitize_key($_GET['sort'])) : array();
		$orderby = isset($_GET['orderby']) && is_string($_GET['orderby']) ? sanitize_key($_GET['orderby']) : '';
		$order   = isset($_GET['order']) && is_string($_GET['order']) ? strtolower(sanitize_key($_GET['order'])) : '';
		if ($orderby === '' && count($sort) === 2) {
			list($orderby, $order) = $sort;
		}
		if (!in_array($orderby, array('name', 'last_visit', 'next_booking', 'bookings', 'spent'), true)) {
			return array('last_visit', 'desc');
		}

		return array($orderby, $order === 'desc' ? 'desc' : 'asc');
	}

	private function get_search() {
		return isset($_REQUEST['s']) && is_string($_REQUEST['s']) ? trim(sanitize_text_field(wp_unslash($_REQUEST['s']))) : '';
	}

	/** Search and sort, printed above the filters. */
	public function toolbar() {
		$search = $this->get_search();
		$sort   = implode('-', $this->get_sort());
		if ($this->hide_email && $this->hide_phone) {
			$hint = __('Search by name', 'salon-booking-system');
		} elseif ($this->hide_email) {
			$hint = __('Search by name or phone', 'salon-booking-system');
		} elseif ($this->hide_phone) {
			$hint = __('Search by name or email', 'salon-booking-system');
		} else {
			$hint = __('Search by name, email or phone', 'salon-booking-system');
		}
		?>
		<div class="sbs-list-tools">
			<?php if ($this->get_segment() !== '') : ?>
				<input type="hidden" name="show" value="<?php echo esc_attr($this->get_segment()); ?>">
			<?php endif; ?>
			<div class="sbs-list-tools__search" role="search">
				<label class="screen-reader-text" for="customer-search-input"><?php echo esc_html($hint); ?></label>
				<input type="search" id="customer-search-input" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($hint); ?>" autocomplete="off">
				<button type="submit" class="button" id="search-submit"><?php esc_html_e('Search', 'salon-booking-system'); ?></button>
			</div>
			<div class="sbs-list-tools__sort">
				<label for="customer-sort"><?php esc_html_e('Sort by', 'salon-booking-system'); ?></label>
				<select id="customer-sort" name="sort" data-submit-on-change>
					<?php foreach ($this->get_sort_choices() as $value => $label) : ?>
						<option value="<?php echo esc_attr($value); ?>"<?php selected($value, $sort); ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	protected function extra_tablenav($which) {
		// Search and sort are in toolbar().
	}

	public function no_items() {
		if ($this->get_search() !== '') {
			printf(
				/* translators: %s: what was searched */
				esc_html__('No customers match “%s”. Check the spelling or try part of the name.', 'salon-booking-system'),
				esc_html($this->get_search())
			);
		} elseif ($this->get_segment() !== '') {
			esc_html_e('No customers here right now.', 'salon-booking-system');
		} else {
			esc_html_e('No customers yet. They are added by themselves with their first booking, or you can add one now.', 'salon-booking-system');
		}
	}

	protected function row_actions($actions, $always_visible = false) {
		// The name opens the customer, and customers write no posts to view.
		unset($actions['edit'], $actions['view']);

		return parent::row_actions($actions, $always_visible);
	}

	public function manage_users_custom_column($empty, $column_name, $user_id) {
		$user = get_userdata((int) $user_id);
		if (!$user) {
			return $empty;
		}
		$row    = isset(self::$figures[$user->ID]) ? self::$figures[$user->ID] : null;
		$format = SLN_Plugin::getInstance()->format();
		switch ($column_name) {
			case 'customer':
				return $this->render_customer($user);
			case 'last_visit':
				$count = $row ? (int) $row->bookings : 0;
				$first = $row && $row->last_visit
					? esc_html($format->date(substr($row->last_visit, 0, 10)))
					: '<span class="sbs-muted">' . esc_html__('No visits yet', 'salon-booking-system') . '</span>';

				return '<span class="sbs-cell-main">' . $first . '</span><span class="sbs-cell-sub">'
					/* translators: %s: number of bookings */
					. esc_html(sprintf(_n('%s booking', '%s bookings', $count, 'salon-booking-system'), number_format_i18n($count))) . '</span>';
			case 'next_booking':
				if (!$row || !$row->next_booking) {
					return '<span class="sbs-muted">' . esc_html__('None', 'salon-booking-system') . '</span>';
				}

				return '<span class="sbs-cell-main">' . esc_html($format->date(substr($row->next_booking, 0, 10))) . '</span><span class="sbs-cell-sub">'
					. esc_html($format->time(substr($row->next_booking, 11, 5))) . '</span>';
			case 'total_amount':
				$missed = $row ? (int) $row->no_shows : 0;

				return '<span class="sbs-cell-main">' . wp_kses_post($format->money($row ? (float) $row->spent : 0, false)) . '</span>'
					. ($missed ? '<span class="sbs-badge sbs-badge--error">' . esc_html(sprintf(
						/* translators: %s: number of missed bookings */
						_n('%s no-show', '%s no-shows', $missed, 'salon-booking-system'),
						number_format_i18n($missed)
					)) . '</span>' : '');
			case 'ID':
				return (string) $user->ID;
		}

		return parent::manage_users_custom_column($empty, $column_name, $user_id);
	}

	private function render_customer($user) {
		$name  = trim($user->first_name . ' ' . $user->last_name);
		$label = $name !== '' ? $name : __('No name', 'salon-booking-system');
		$html  = '<div class="sbs-person">' . SLN_Admin_BookingsOverview::avatar($name) . '<div class="sbs-person__text">'
			. '<a class="sbs-person__name" href="' . esc_url(SLN_Admin_Customers::get_edit_customer_link($user->ID)) . '">' . esc_html($label) . '</a>';
		$html .= '<span class="sbs-person__contacts">';
		if (!$this->hide_email && $user->user_email) {
			$html .= '<span class="sbs-person__meta">' . esc_html($user->user_email) . '</span>';
		}
		$phone = $this->hide_phone ? '' : trim((string) get_user_meta($user->ID, '_sln_phone', true));
		if ($phone !== '') {
			$prefix = trim((string) get_user_meta($user->ID, '_sln_sms_prefix', true));
			$full   = strpos($phone, '+') === 0 ? $phone : trim($prefix . ' ' . $phone);
			$html  .= '<a class="sbs-person__meta" href="' . esc_url('tel:' . preg_replace('/[^\d+]+/', '', $full), array('tel')) . '">' . esc_html($full) . '</a>';
		}

		return $html . '</span></div></div>';
	}

	public function prepare_items() {
		global $wpdb;

		list($orderby, $order) = $this->get_sort();
		// WordPress marks the sorted column from these.
		$_GET['orderby'] = $orderby;
		$_GET['order']   = $order;
		$per_page = $this->get_items_per_page('users_per_page');
		$offset   = ($this->get_pagenum() - 1) * $per_page;
		$segment  = $this->get_segment();

		$customers = $wpdb->get_results(
			"SELECT u.ID, u.user_registered, LOWER(TRIM(CONCAT(COALESCE(MAX(fn.meta_value), ''), ' ', COALESCE(MAX(ln.meta_value), '')))) AS name "
			. $this->from_sql() . ' GROUP BY u.ID ORDER BY name, u.ID'
		);
		// A search that finds few customers only needs their bookings.
		$few     = count($customers) <= 200 ? wp_list_pluck($customers, 'ID') : array();
		$figures = $customers ? self::get_figures($few) : array();

		$this->counts = array_fill_keys(array_keys($this->get_segments()), 0);
		$tests        = $this->segment_tests();
		$keys         = array();
		foreach ($customers as $position => $customer) {
			$figure = isset($figures[$customer->ID]) ? $figures[$customer->ID] : null;
			$shown  = $segment === '';
			$this->counts['']++;
			foreach ($tests as $name => $test) {
				if ($test($customer, $figure)) {
					$this->counts[$name]++;
					$shown = $shown || $name === $segment;
				}
			}
			if (!$shown) {
				continue;
			}
			// $position is the place by name, which also settles ties.
			if ($orderby === 'name') {
				$value = $customer->name === '' ? null : $position;
			} elseif ($orderby === 'bookings' || $orderby === 'spent') {
				$value = $figure ? (float) $figure->$orderby : 0.0;
			} else {
				$value = $figure ? $figure->$orderby : null;
			}
			$keys[(int) $customer->ID] = array($value, $position);
		}
		uasort($keys, function ($a, $b) use ($order) {
			// Without a name, a visit or a booking: always last.
			if ($a[0] === null || $b[0] === null) {
				return ($a[0] === null) <=> ($b[0] === null) ?: $a[1] <=> $b[1];
			}

			return ($order === 'desc' ? $b[0] <=> $a[0] : $a[0] <=> $b[0]) ?: $a[1] <=> $b[1];
		});
		$ids = array_slice(array_keys($keys), $offset, $per_page);

		$this->items = array();
		if ($ids) {
			cache_users($ids);
			foreach ($ids as $id) {
				$this->items[$id] = get_userdata($id);
			}
			self::$figures = array_intersect_key($figures, array_flip($ids)) + self::$figures;
		}

		$this->set_pagination_args(array(
			'total_items' => $this->counts[$segment],
			'per_page'    => $per_page,
		));
	}

	/** Customers that match the search and that the current user may see. */
	private function from_sql() {
		global $wpdb;

		$sql = "FROM {$wpdb->users} u"
			. $wpdb->prepare(
				" INNER JOIN {$wpdb->usermeta} cap ON cap.user_id = u.ID AND cap.meta_key = %s AND cap.meta_value LIKE %s",
				$wpdb->get_blog_prefix() . 'capabilities',
				'%' . $wpdb->esc_like('"' . SLN_Plugin::USER_ROLE_CUSTOMER . '"') . '%'
			)
			. " LEFT JOIN {$wpdb->usermeta} fn ON fn.user_id = u.ID AND fn.meta_key = 'first_name'"
			. " LEFT JOIN {$wpdb->usermeta} ln ON ln.user_id = u.ID AND ln.meta_key = 'last_name'";
		$where  = array('1=1');
		$search = $this->get_search();

		if ($search !== '') {
			$phone = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(CONCAT(COALESCE(sp.meta_value, ''), COALESCE(ph.meta_value, '')), ' ', ''), '-', ''), '.', ''), '/', ''), '(', ''), ')', '')";
			if (!$this->hide_phone) {
				$sql .= " LEFT JOIN {$wpdb->usermeta} ph ON ph.user_id = u.ID AND ph.meta_key = '_sln_phone'"
					. " LEFT JOIN {$wpdb->usermeta} sp ON sp.user_id = u.ID AND sp.meta_key = '_sln_sms_prefix'";
			}
			// Every word has to be found, in any order: "Wilson Emma" works too.
			$words = array();
			foreach (array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
				$like = '%' . $wpdb->esc_like($word) . '%';
				$any  = array(
					$wpdb->prepare('fn.meta_value LIKE %s', $like),
					$wpdb->prepare('ln.meta_value LIKE %s', $like),
				);
				if (!$this->hide_email) {
					$any[] = $wpdb->prepare('u.user_email LIKE %s', $like);
				}
				$words[] = '(' . implode(' OR ', $any) . ')';
			}
			$match = '(' . implode(' AND ', $words) . ')';
			// A number, however it is spaced, with or without the country code.
			$digits = preg_replace('/\D+/', '', $search);
			if (!$this->hide_phone && strlen($digits) >= 3 && preg_match('/^[\d\s()+.\/-]+$/', $search)) {
				$digits = strpos($search, '00') === 0 ? substr($digits, 2) : $digits;
				$match  = '(' . $match . ' OR ' . $wpdb->prepare("$phone LIKE %s", '%' . $wpdb->esc_like($digits) . '%') . ')';
			}
			$where[] = $match;
		}

		// Managers limited to some shops see the customers who booked there or
		// have one of them as "Assigned shop" (saved as a list of texts).
		$shops = SLN_Admin_Customers::get_limited_shops();
		if ($shops) {
			$assigned = array();
			foreach ($shops as $shop) {
				$assigned[] = $wpdb->prepare('a.meta_value LIKE %s', '%' . $wpdb->esc_like('"' . $shop . '"') . '%');
			}
			$where[] = "(u.ID IN (SELECT a.user_id FROM {$wpdb->usermeta} a WHERE a.meta_key = '_sln_assignedshop' AND ("
				. implode(' OR ', $assigned) . ')) OR ' . $wpdb->prepare(
				"u.ID IN (SELECT p.post_author FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_sln_booking_shop'"
				. " WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft') AND s.meta_value IN (" . implode(',', $shops) . '))',
				SLN_Plugin::POST_TYPE_BOOKING
			) . ')';
		}

		return $sql . ' WHERE ' . implode(' AND ', $where);
	}

	/** @return callable[] Filter => test on a customer and their figures (or null). */
	private function segment_tests() {
		$now   = strtotime(current_time('mysql') . ' UTC');
		$new   = gmdate('Y-m-d H:i:s', time() - self::NEW_DAYS * DAY_IN_SECONDS);
		$local = gmdate('Y-m-d H:i', $now - self::NEW_DAYS * DAY_IN_SECONDS);
		$seen  = gmdate('Y-m-d H:i', $now - self::inactive_days() * DAY_IN_SECONDS);

		return array(
			'new'      => function ($customer, $figure) use ($new, $local) {
				return $customer->user_registered >= $new && (!$figure || !$figure->first_booking || $figure->first_booking >= $local);
			},
			'inactive' => function ($customer, $figure) use ($seen) {
				return $figure && $figure->last_visit && $figure->last_visit < $seen && !$figure->next_booking;
			},
			'noshow'   => function ($customer, $figure) {
				return $figure && $figure->no_shows > 0;
			},
		);
	}

	/**
	 * Per customer: bookings, spent, last_visit, next_booking, first_booking,
	 * no_shows.
	 *
	 * The bookings and their details are read with two simple queries and put
	 * together here: joining the details to each booking in SQL took 17 seconds
	 * with 10,000 customers and 60,000 bookings.
	 *
	 * Shop managers get the figures of their own shops, as on the customer page.
	 *
	 * @param int[] $ids Only these customers; empty for all.
	 * @return array<int, object>
	 */
	private static function get_figures($ids = array()) {
		global $wpdb;

		$done = array(
			SLN_Enum_BookingStatus::PAY_LATER => 1,
			SLN_Enum_BookingStatus::PAID      => 1,
			SLN_Enum_BookingStatus::CONFIRMED => 1,
		);
		$active = $done + array(
			SLN_Enum_BookingStatus::PENDING         => 1,
			SLN_Enum_BookingStatus::PENDING_PAYMENT => 1,
		);
		$shops    = SLN_Admin_Customers::get_limited_shops();
		$only     = $ids ? ' AND post_author IN (' . implode(',', array_map('intval', $ids)) . ')' : ' AND post_author > 0';
		if ($shops) {
			$only .= " AND ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sln_booking_shop' AND meta_value IN (" . implode(',', $shops) . '))';
		}
		$bookings = $wpdb->get_results($wpdb->prepare(
			"SELECT ID, post_author, post_status FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash', 'auto-draft')$only",
			SLN_Plugin::POST_TYPE_BOOKING
		), OBJECT_K);
		if (!$bookings) {
			return array();
		}

		$in      = $ids ? ' AND post_id IN (' . implode(',', array_map('intval', array_keys($bookings))) . ')' : '';
		$details = array();
		foreach (array('_sln_booking_date', '_sln_booking_time', '_sln_booking_amount', 'no_show') as $key) {
			$details[$key] = array();
			foreach ($wpdb->get_results($wpdb->prepare(
				"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s$in",
				$key
			), ARRAY_N) as $row) {
				$details[$key][$row[0]] = $row[1];
			}
		}

		$now     = current_time('Y-m-d H:i');
		$figures = array();
		foreach ($bookings as $id => $booking) {
			$customer = (int) $booking->post_author;
			if (!isset($figures[$customer])) {
				$figures[$customer] = (object) array(
					'bookings' => 0, 'spent' => 0.0, 'last_visit' => null, 'next_booking' => null, 'first_booking' => null, 'no_shows' => 0,
				);
			}
			$figure = $figures[$customer];
			$missed = isset($details['no_show'][$id]) && $details['no_show'][$id] === '1';
			if ($missed) {
				$figure->no_shows++;
			}
			if (isset($done[$booking->post_status])) {
				$figure->bookings++;
				$figure->spent += isset($details['_sln_booking_amount'][$id]) ? (float) $details['_sln_booking_amount'][$id] : 0;
			}
			if (empty($details['_sln_booking_date'][$id])) {
				continue;
			}
			$start = $details['_sln_booking_date'][$id] . ' ' . (empty($details['_sln_booking_time'][$id]) ? '00:00' : $details['_sln_booking_time'][$id]);
			if ($figure->first_booking === null || $start < $figure->first_booking) {
				$figure->first_booking = $start;
			}
			if ($missed) {
				continue;
			}
			if ($start <= $now && isset($done[$booking->post_status]) && $start > (string) $figure->last_visit) {
				$figure->last_visit = $start;
			}
			if ($start > $now && isset($active[$booking->post_status]) && ($figure->next_booking === null || $start < $figure->next_booking)) {
				$figure->next_booking = $start;
			}
		}

		return $figures;
	}
}
