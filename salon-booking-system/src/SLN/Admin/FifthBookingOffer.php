<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery

/**
 * Free edition only: when the site reaches 5 bookings made from the front-end booking form,
 * ask the store for a personal, signed offer link (40% off the Business Plan, valid 72 hours
 * from that moment), e-mail it to the site administrator, remind them once the day before it
 * ends, and show it on the plugin pages and the Dashboard until it expires or is dismissed. The discount code never appears in the link: the store
 * checks the signature and the deadline, then opens the checkout with the code applied.
 */
class SLN_Admin_FifthBookingOffer
{
    const THRESHOLD     = 5;
    const STATE_OPTION  = 'sln_fifth_booking_offer';
    const CRON_HOOK     = 'sln_fifth_booking_offer_fetch';
    const REMINDER_HOOK = 'sln_fifth_booking_offer_reminder';
    const DISMISS_PARAM = 'sln_offer5_dismiss';
    const ENDPOINT      = 'https://www.salonbookingsystem.com/wp-json/sbs-dodo/v1/offer-link';

    /** @var SLN_Plugin */
    private $plugin;

    public function __construct(SLN_Plugin $plugin)
    {
        $this->plugin = $plugin;
        add_action('admin_init', array($this, 'handleDismiss'));
        add_action('admin_notices', array($this, 'showNotice'));
    }

    /** Hooks that must exist on every request (front-end bookings and wp-cron). */
    public static function registerHooks()
    {
        add_action(self::CRON_HOOK, array(__CLASS__, 'fetchOffer'));
        add_action(self::REMINDER_HOOK, array(__CLASS__, 'sendReminder'));
    }

    public static function isEligible()
    {
        $free = !defined('SLN_PRO_BUILD') && !defined('SLN_VERSION_CODECANYON');

        /** Return false to turn the 5th-booking offer off (true is meant for tests only). */
        return (bool) apply_filters('sln_fifth_booking_offer_enabled', $free);
    }

    public static function getState()
    {
        $state = get_option(self::STATE_OPTION, array());

        return is_array($state) ? $state : array();
    }

    /** Called after a booking made from the front-end form gets its origin. */
    public static function onFrontendBooking()
    {
        if (!self::isEligible()) {
            return;
        }
        $state = self::getState();
        if (!empty($state['requested'])) {
            return;
        }
        $count = self::countFrontendBookings();
        if ($count < self::THRESHOLD) {
            return;
        }
        update_option(self::STATE_OPTION, array('requested' => time(), 'count' => $count), false);
        // Ask the store from wp-cron, so the customer's booking is never slowed down.
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_single_event(time() + 30, self::CRON_HOOK);
        }
    }

    public static function countFrontendBookings()
    {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT pm.post_id) FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = %s AND pm.meta_value = %s AND p.post_type = %s
             AND p.post_status NOT IN ('trash', 'auto-draft')",
            '_' . SLN_Plugin::POST_TYPE_BOOKING . '_origin_source',
            SLN_Enum_BookingOrigin::ORIGIN_DIRECT,
            SLN_Plugin::POST_TYPE_BOOKING
        ));
    }

    public static function siteHost()
    {
        $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));

        /** Filter the site name sent to the store (used by tests on local sites). */
        return (string) apply_filters('sln_fifth_booking_offer_site', preg_replace('/^www\./', '', $host));
    }

    /** wp-cron: get the signed link from the store, then send the e-mail once. */
    public static function fetchOffer()
    {
        $state = self::getState();
        if (!self::isEligible() || empty($state['requested']) || !empty($state['url'])) {
            return;
        }

        $response = wp_remote_post(self::ENDPOINT, array(
            'timeout' => 15,
            'body'    => array('site' => self::siteHost()),
        ));
        $data = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
        $url  = isset($data['url']) ? esc_url_raw((string) $data['url']) : '';

        if (empty($data['ok']) || !$url || strpos($url, 'https://www.salonbookingsystem.com/') !== 0) {
            $state['attempts'] = isset($state['attempts']) ? (int) $state['attempts'] + 1 : 1;
            update_option(self::STATE_OPTION, $state, false);
            if ($state['attempts'] < 3) {
                wp_schedule_single_event(time() + HOUR_IN_SECONDS, self::CRON_HOOK);
            }

            return;
        }

        $state['url']     = $url;
        $state['expires'] = (int) $data['expires'];
        update_option(self::STATE_OPTION, $state, false);

        if (empty($state['mailed']) && $state['expires'] > time()) {
            // Decided before sending: the e-mail announces the reminder only when there will be one.
            $remind_at   = $state['expires'] - DAY_IN_SECONDS;
            $will_remind = $remind_at > time() + HOUR_IN_SECONDS;
            $sent        = self::sendMail($state, false, $will_remind);

            // Read again from the database, not from this process's cache: the offer may have been
            // seen or dismissed in another request while the e-mail was going out.
            wp_cache_delete(self::STATE_OPTION, 'options');
            $state           = self::getState();
            $state['mailed'] = $sent ? time() : 0;
            $state['remind'] = $sent && $will_remind ? 1 : 0;
            update_option(self::STATE_OPTION, $state, false);

            if ($state['remind'] && !wp_next_scheduled(self::REMINDER_HOOK)) {
                wp_schedule_single_event($remind_at, self::REMINDER_HOOK);
            }
        }
    }

    /** wp-cron: one last e-mail the day before the offer ends, unless it was dismissed. */
    public static function sendReminder()
    {
        $state = self::activeOffer();
        if (!$state || empty($state['remind']) || !empty($state['reminded'])) {
            return;
        }
        // wp-cron can run late on quiet sites: with less than 2 hours left it is no longer useful.
        if ($state['expires'] - time() < 2 * HOUR_IN_SECONDS) {
            return;
        }
        // Saved before sending: two overlapping cron runs must not send it twice.
        $state['reminded'] = time();
        update_option(self::STATE_OPTION, $state, false);
        if (self::sendMail($state, true)) {
            SLN_Helper_Tracker::sendOffer('reminded');
        }
    }

    private static function hoursLeft(array $state)
    {
        return max(1, (int) ceil(($state['expires'] - time()) / HOUR_IN_SECONDS));
    }

    private static function bookingsCount(array $state)
    {
        return max(self::THRESHOLD, isset($state['count']) ? (int) $state['count'] : 0, self::countFrontendBookings());
    }

    private static function sendMail(array $state, $is_reminder = false, $will_remind = false)
    {
        $to = get_option('admin_email');
        if (!is_email($to)) {
            return false;
        }

        $site      = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $deadline  = wp_date(get_option('date_format') . ' ' . get_option('time_format'), $state['expires']);
        $offer_url = $state['url'];
        $off_url   = admin_url('admin.php?page=salon');
        $count     = self::bookingsCount($state);
        $hours     = self::hoursLeft($state);
        $subject   = $is_reminder ? sprintf(
            /* translators: %d: hours left */
            _n('Last %d hour: 40%% off the Business Plan', 'Last %d hours: 40%% off the Business Plan', $hours, 'salon-booking-system'),
            $hours
        ) : sprintf(
            /* translators: %d: number of bookings */
            _n('%d online booking already: 40%% off the Business Plan for 72 hours', '%d online bookings already: 40%% off the Business Plan for 72 hours', $count, 'salon-booking-system'),
            $count
        );

        ob_start();
        include SLN_PLUGIN_DIR . '/views/mail/fifth_booking_offer.php';
        $body = ob_get_clean();

        return wp_mail($to, $subject, $body, array('Content-Type: text/html; charset=UTF-8'));
    }

    public static function canSee()
    {
        return current_user_can('manage_options');
    }

    /** The offer to show now, or null. */
    public static function activeOffer()
    {
        if (!self::isEligible()) {
            return null;
        }
        $state = self::getState();
        if (empty($state['url']) || !empty($state['dismissed']) || (int) $state['expires'] <= time()) {
            return null;
        }

        return $state;
    }

    public function handleDismiss()
    {
        if (!filter_input(INPUT_GET, self::DISMISS_PARAM, FILTER_VALIDATE_INT) || !self::canSee()) {
            return;
        }
        check_admin_referer(self::DISMISS_PARAM);
        $state              = self::getState();
        $first              = empty($state['dismissed']);
        $state['dismissed'] = time();
        update_option(self::STATE_OPTION, $state, false);
        if ($first) {
            SLN_Helper_Tracker::sendOffer('dismissed');
        }
        wp_safe_redirect(remove_query_arg(array(self::DISMISS_PARAM, '_wpnonce')));
        exit;
    }

    private function isNoticePage()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        // The Calendar has its own banner slot (showCalendarBanner); Extensions discards all notices.
        if (!$screen || in_array($screen->id, array('toplevel_page_salon', 'salon_page_salon-extensions'), true)) {
            return false;
        }
        if ($screen->id === 'dashboard' || strpos($screen->id, 'salon_page_salon-') === 0) {
            return true;
        }

        return in_array($screen->base, array('edit', 'post'), true) && strpos((string) $screen->post_type, 'sln_') === 0;
    }

    public function showNotice()
    {
        if ($this->isNoticePage()) {
            $this->render('notice');
        }
    }

    /**
     * Calendar banner, one at a time with the first-booking checklist and the review request.
     *
     * @return bool true when the offer was shown
     */
    public function showCalendarBanner()
    {
        return $this->render('calendar');
    }

    /** @param string $variant 'notice' or 'calendar', also the source of the click */
    private function render($variant)
    {
        $state = self::canSee() ? self::activeOffer() : null;
        if (!$state) {
            return false;
        }
        if (empty($state['seen'])) {
            $state['seen'] = time();
            update_option(self::STATE_OPTION, $state, false);
            SLN_Helper_Tracker::sendOffer('shown');
        }

        $hours       = self::hoursLeft($state);
        $count       = self::bookingsCount($state);
        $offer_url   = add_query_arg('src', $variant, $state['url']);
        $dismiss_url = wp_nonce_url(add_query_arg(self::DISMISS_PARAM, 1), self::DISMISS_PARAM);
        include SLN_PLUGIN_DIR . '/views/admin/_fifth_booking_offer.php';

        return true;
    }
}
