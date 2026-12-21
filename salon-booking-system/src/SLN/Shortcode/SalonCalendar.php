<?php // algolplus
// phpcs:ignoreFile WordPress.DB.SlowDBQuery.slow_db_query_meta_query
class SLN_Shortcode_SalonCalendar {

	const NAME = 'salon_booking_calendar';

        const VISIBILITY_PUBLIC  = 'public';
        const DEFAULT_SHOW_DAYS  = 7;
        const NAV_PAGES          = 4; // how many pages of dates to pre-render
        const MAX_SHOW_DAYS      = 366; // days per page, as set by the site owner
        const MAX_TOTAL_DAYS     = 732; // all pages together: keeps the bookings query bounded

	private $plugin;
	private $attrs;

	function __construct(SLN_Plugin $plugin, $attrs)
	{
		$this->plugin = $plugin;
		$this->attrs = self::normalizeAttrs($attrs);
	}

	/**
	 * Keeps the attributes this shortcode understands, with safe types. Used for
	 * the shortcode itself and for attributes that come back from the browser.
	 */
	public static function normalizeAttrs($attrs)
	{
		$ret = array();
		if (!is_array($attrs)) {
			return $ret;
		}
		foreach ($attrs as $key => $value) {
			if (!is_string($key) || !is_scalar($value)) {
				continue;
			}
			$key = sanitize_key($key);
			switch ($key) {
				case 'visibility':
					if ($value === self::VISIBILITY_PUBLIC) {
						$ret[$key] = self::VISIBILITY_PUBLIC;
					}
					break;
				case 'days':
					$ret[$key] = min(self::MAX_SHOW_DAYS, max(1, (int) $value));
					break;
				case 'assistants':
					$ret[$key] = implode(',', array_filter(array_map('absint', explode(',', (string) $value))));
					break;
				case 'shop_id':
					$ret[$key] = absint($value);
					break;
				default:
					$ret[$key] = sanitize_text_field((string) $value);
			}
		}
		return $ret;
	}

	/**
	 * Signed copy of the attributes chosen by the site owner, sent to the browser
	 * so the auto-refresh can prove that "visibility=public" came from the page
	 * and not from the request.
	 */
	public static function signAttrs($attrs)
	{
		$payload = bin2hex((string) wp_json_encode(self::normalizeAttrs($attrs)));
		return $payload . '.' . hash_hmac('sha256', $payload, wp_salt('nonce') . self::NAME);
	}

	/**
	 * @return array|null the signed attributes, or null when the token is missing or forged
	 */
	public static function verifySignedAttrs($token)
	{
		if (!is_string($token) || strpos($token, '.') === false) {
			return null;
		}
		list($payload, $sig) = explode('.', $token, 2);
		if (!hash_equals(hash_hmac('sha256', $payload, wp_salt('nonce') . self::NAME), $sig)) {
			return null;
		}
		$json  = ctype_xdigit($payload) && strlen($payload) % 2 === 0 ? hex2bin($payload) : false;
		$attrs = $json === false ? null : json_decode($json, true);
		return is_array($attrs) ? self::normalizeAttrs($attrs) : null;
	}

	/**
	 * Who may see the calendar: it lists other customers' names. Public only when
	 * the site owner placed it with visibility="public"; otherwise salon staff.
	 */
	public static function canView($attrs)
	{
		$public = isset($attrs['visibility']) && $attrs['visibility'] === self::VISIBILITY_PUBLIC;
		$can    = $public || current_user_can('manage_salon');
		return (bool) apply_filters('sln_salon_calendar_shortcode_can_view', $can, $attrs);
	}

	public static function init(SLN_Plugin $plugin)
	{
		add_shortcode(self::NAME, array(__CLASS__, 'create'));
	}

	public static function create($attrs)
	{
		SLN_TimeFunc::startRealTimezone();

		$obj = new self(SLN_Plugin::getInstance(), $attrs);

		$ret = $obj->execute();
		SLN_TimeFunc::endRealTimezone(	);
		return $ret;
	}

	public function execute()
	{
            if (!self::canView($this->attrs)) {
                if (!is_user_logged_in()) {
                    return wp_login_form(array('echo' => false));
                }
                return '<p class="sln-alert sln-alert--problem">' . esc_html__('You are not allowed to view this calendar.', 'salon-booking-system') . '</p>';
            }

            return $this->getContentFull();
	}

	public function getContentFull() {
        $data = $this->prepareContentData();

        return $this->renderContentFull($data);
    }

	public function getContent() {
        $data = $this->prepareContentData();

        return $this->renderContent($data);
    }

    private function prepareContentData() {

	do_action('sln_salon_calendar_shortcode_before', $this->attrs);

        $plugin    = $this->plugin;
        $formatter = $plugin->format();

        $ret = array();

        $showDays = self::DEFAULT_SHOW_DAYS;

        if (isset($this->attrs['days'])) {
            $showDays = min(self::MAX_SHOW_DAYS, max(1, (int)$this->attrs['days']));
        }

        $totalDays = min($showDays * self::NAV_PAGES, self::MAX_TOTAL_DAYS);

        $datetime = SLN_TimeFunc::currentDateTime();
        for ($i = 1; $i <= $totalDays; $i++) {
            $ret['dates'][] = clone $datetime;
            $datetime= $datetime->modify('+1 day');
        }
        unset($datetime);

        $ret['page_size'] = $showDays;

	$assistantsIDs = array();

        $criteria = array();
	/** @var SLN_Wrapper_Attendant[] $assistants */
	if(!empty($this->attrs['assistants'])){
	    $assistantsIDs	    = explode(",", $this->attrs['assistants']);
	    $criteria ['@wp_query'] = array( 'post__in' =>  $assistantsIDs);
	}

	$criteria = apply_filters('sln_salon_calendar_shortcode_assistants_query_args', $criteria, $this->attrs);

        $repo       = $plugin->getRepository(SLN_Plugin::POST_TYPE_ATTENDANT);
        $assistants = $repo->sortByPos($repo->get($criteria));
        $attData    = array();
        foreach($assistants as $k => $assistant) {
            $attData[$assistant->getId()] = array(
                'name'   => $assistant->getTitle(),
		'img'    => get_the_post_thumbnail_url($assistant->getId()),
                'events' => array(),
            );
        }

        $bookings = $this->buildBookings($totalDays);
        /** @var SLN_Wrapper_Booking $b */
        foreach($bookings as $b) {
            if ($plugin->getSettings()->isMultipleAttendantsEnabled() && $plugin->getSettings()->getAvailabilityMode() === 'highend') {
                foreach($b->getBookingServices()->getItems() as $bookingService) {
                    if ($bookingService->getAttendant() && ( !$assistantsIDs || in_array($bookingService->getAttendant()->getId(), $assistantsIDs) )) {
                        $date = $bookingService->getStartsAt()->format('Y-m-d');
                        $attData[$bookingService->getAttendant()->getId()]['events'][$date][] = array(
                            'time'        => $plugin->format()->time($bookingService->getStartsAt()),
                            'time_end'    => $plugin->format()->time($b->getEndsAt()),
                            'title'       => $b->getDisplayName(),
                            'services'    => array($bookingService->getService()->getName()),
                            'status'      => SLN_Enum_BookingStatus::getLabel($b->getStatus()),
                            'status_type' => SLN_Enum_BookingStatus::getColor($b->getStatus()),
                        );
                    }
                }
            }
            else {
                $rows = array();
                foreach($b->getBookingServices()->getItems() as $bookingService) {
                    if ($bookingService->getAttendant()) {
                    	if(is_array($bookingService->getAttendant())){
                    		foreach($bookingService->getAttendant() as $att){
                    			if(!$assistantsIDs || in_array($att->getId(), $assistantsIDs)){
                    				$rows[$att->getId()][] = $bookingService->getService()->getName();
                    			}
                    		}
                    	}else{
                    		if(!$assistantsIDs || in_array($bookingService->getAttendant()->getId(), $assistantsIDs)){
                    			$rows[$bookingService->getAttendant()->getId()][] = $bookingService->getService()->getName();
                    		}
                    	}
                    }
                }

                foreach($rows as $attId => $services) {
                    $date = $b->getStartsAt()->format('Y-m-d');
                    $attData[$attId]['events'][$date][] = array(
                        'time'        => $plugin->format()->time($b->getStartsAt()),
                        'time_end'    => $plugin->format()->time($b->getEndsAt()),
                        'title'       => $b->getDisplayName(),
                        'services'    => $services,
                        'status'      => SLN_Enum_BookingStatus::getLabel($b->getStatus()),
                        'status_type' => SLN_Enum_BookingStatus::getColor($b->getStatus()),
                    );
                }
            }
        }

        $ret['attendants'] = $attData;

	$ret['attrs'] = $this->attrs;
	$ret['attrs_token'] = self::signAttrs($this->attrs);

        return $ret;
    }

	private function buildBookings($showDays)
	{
		$statuses = SLN_Enum_BookingStatus::toArray();
		unset($statuses[SLN_Enum_BookingStatus::CANCELED], $statuses[SLN_Enum_BookingStatus::ERROR]);
		$statuses = array_keys($statuses);

		/** @var SLN_Repository_BookingRepository $repo */
		$repo = $this->plugin->getRepository(SLN_Plugin::POST_TYPE_BOOKING);

		$args = apply_filters('sln_salon_calendar_shortcode_bookings_query_args', array(
			'@wp_query'   => array(
				'post_status' => $statuses,
				'meta_query'  => array(
					'relation' => 'AND',
					array(
						'key'     => '_sln_booking_date',
						'value'   => current_time('Y-m-d'),
						'type'    => 'DATE',
						'compare' => '>=',
					),
					array(
						'key'     => '_sln_booking_date',
						'value'   => SLN_TimeFunc::currentDateTime()->modify(sprintf('+%s days', $showDays))->format('Y-m-d'),
						'type'    => 'DATE',
						'compare' => '<',
					)
				),
			),
			'@query' => array(),
		), $this->attrs);

		$ret  = $repo->get($args);

		usort($ret, array($this, 'orderBy'));

		return $ret;
	}

	/**
	 * @param SLN_Wrapper_Booking $a
	 * @param SLN_Wrapper_Booking $b
	 */
	private function orderBy($a, $b) {
		if ($a->getStartsAt() <= $b->getStartsAt()) {
			return -1;
		}
		else {
			return 1;
		}
	}

	protected function renderContentFull($data)
	{
		return $this->plugin->loadView('shortcode/salon_booking_calendar/calendar_full', compact('data'));
	}

    protected function renderContent($data)
    {
        return $this->plugin->loadView('shortcode/salon_booking_calendar/calendar_content', compact('data'));
    }
}