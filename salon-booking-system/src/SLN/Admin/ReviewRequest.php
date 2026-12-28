<?php

/**
 * WordPress.org review request (free and PRO; not CodeCanyon).
 *
 * One prompt, two placements, same dismiss/snooze state:
 * - Dashboard / Settings: WordPress admin notice
 * - Calendar: in-page sln-notice banner (WP notices are hidden there)
 *
 * Two-step: ask if the plugin is helping first. Only people who say yes
 * are sent to WP.org, so unhappy users are not pushed into a public review.
 * Step 1 uses the real booking count; “already reviewed” lives on step 2.
 *
 * @since 10.31.0
 */
class SLN_Admin_ReviewRequest
{
    /**
     * WordPress.org only accepts reviews from logged-in users, and most salon
     * owners have no account: logged-out visitors land on "You must be logged
     * in to submit a review". Start from the login page, which sends people
     * back to the review form after logging in or signing up.
     */
    const REVIEW_URL = 'https://login.wordpress.org/?redirect_to=https%3A%2F%2Fwordpress.org%2Fsupport%2Fplugin%2Fsalon-booking-system%2Freviews%2F%23new-post';

    /**
     * Minimum successful bookings made by customers online (booking form or
     * AI phone) before asking. Bookings typed in by staff do not count: the
     * moment to ask is when the plugin has brought in appointments by itself.
     *
     * @since 10.31.22
     */
    const MIN_BOOKINGS = 5;

    /** Booking origins that count as "the customer booked online" (old and new labels) */
    const ONLINE_ORIGINS = array('Front-end', 'Direct', 'AI phone');

    const TRANSIENT_ONLINE_COUNT = 'sln_review_request_online_bookings';

    /** Snooze duration when the user picks "Maybe later" or closes the notice */
    const SNOOZE_DAYS = 30;

    const OPTION_STATE = 'sln_review_request_state';
    const OPTION_FIRST_SEEN = 'sln_review_request_first_seen';

    /** User said the plugin is helping; show the WP.org step */
    const STATE_POSITIVE = 'positive';

    /** @var SLN_Plugin */
    private $plugin;

    public function __construct(SLN_Plugin $plugin)
    {
        // Hooks are registered externally in SLN_Action_Init: admin_notices from
        // initAdmin(), the wp_ajax dismiss handler from initAjax() (initAdmin()
        // does not run during admin-ajax.php requests).
        $this->plugin = $plugin;
        add_action('admin_enqueue_scripts', array($this, 'enqueueAssets'));
    }

    public function enqueueAssets()
    {
        if (!current_user_can('manage_salon_settings') && !current_user_can('manage_options')) {
            return;
        }

        $css = SLN_PLUGIN_DIR . '/css/admin-review-request.css';
        wp_enqueue_style(
            'sln-review-request',
            SLN_PLUGIN_URL . '/css/admin-review-request.css',
            array(),
            file_exists($css) ? (string) filemtime($css) : SLN_Action_InitScripts::ASSETS_VERSION
        );
    }

    public function showNotice()
    {
        if (!$this->shouldShowNotice()) {
            return;
        }

        $this->render('notice');
    }

    /**
     * Calendar banner. Same prompt and state as the Dashboard notice.
     */
    public function showCalendarBanner()
    {
        if (!$this->shouldShowCalendarBanner()) {
            return;
        }

        $this->render('banner');
    }

    public function handleDismiss()
    {
        check_ajax_referer('sln_review_request_dismiss', 'security');

        if (!current_user_can('manage_salon_settings') && !current_user_can('manage_options')) {
            wp_die();
        }

        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'later';

        if ('reviewed' === $mode) {
            SLN_Helper_Tracker::sendReviewPromptClicked();
            update_option(self::OPTION_STATE, 'done');
        } elseif (self::STATE_POSITIVE === $mode) {
            SLN_Helper_Tracker::sendReviewPromptPositive();
            update_option(self::OPTION_STATE, self::STATE_POSITIVE);
        } elseif ('done' === $mode) {
            update_option(self::OPTION_STATE, 'done');
        } else {
            update_option(self::OPTION_STATE, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS);
        }

        wp_send_json_success();
    }

    /**
     * Dev-only preview: add ?sln_preview_review_request=1 on Calendar, Settings, or Dashboard.
     * Production builds never honor this (SLN_VERSION_DEV is stripped).
     */
    private function isPreview()
    {
        return defined('SLN_VERSION_DEV')
            && !empty($_GET['sln_preview_review_request']);
    }

    /**
     * Shared eligibility (edition, capability, state, bookings).
     * No screen check — callers decide placement.
     */
    private function isEligible()
    {
        $preview = $this->isPreview();

        // CodeCanyon stays out: those reviews belong on Envato, not WP.org.
        if (!$preview && defined('SLN_VERSION_CODECANYON')) {
            return false;
        }

        if (!current_user_can('manage_salon_settings') && !current_user_can('manage_options')) {
            return false;
        }

        if ($preview) {
            return true;
        }

        // Both start at 5 online bookings: the 72-hour offer goes first, the review request waits.
        if (SLN_Admin_FifthBookingOffer::canSee() && SLN_Admin_FifthBookingOffer::activeOffer()) {
            return false;
        }

        $state = get_option(self::OPTION_STATE, 0);
        if ('done' === $state) {
            return false;
        }
        if (is_numeric($state) && (int) $state > time()) {
            return false; // snoozed
        }
        // 'positive' stays eligible so step 2 is shown after "Yes".

        if (!(int) get_option(self::OPTION_FIRST_SEEN, 0)) {
            update_option(self::OPTION_FIRST_SEEN, time());
        }

        return self::getOnlineBookingsCount() >= self::MIN_BOOKINGS;
    }

    /**
     * Successful bookings made by customers online. Cached for 12 hours: the
     * check runs on every Salon admin screen and only needs to cross a threshold.
     *
     * @return int
     */
    public static function getOnlineBookingsCount()
    {
        $cached = get_transient(self::TRANSIENT_ONLINE_COUNT);
        if (false !== $cached) {
            return (int) $cached;
        }

        global $wpdb;

        $statuses = array(
            SLN_Enum_BookingStatus::CONFIRMED,
            SLN_Enum_BookingStatus::PAID,
            SLN_Enum_BookingStatus::PAY_LATER,
        );
        $origins = self::ONLINE_ORIGINS;

        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_sln_booking_origin_source'
                WHERE p.post_type = %s AND p.post_status IN (%s, %s, %s) AND m.meta_value IN (%s, %s, %s)",
                SLN_Plugin::POST_TYPE_BOOKING,
                $statuses[0], $statuses[1], $statuses[2],
                $origins[0], $origins[1], $origins[2]
            )
        );

        set_transient(self::TRANSIENT_ONLINE_COUNT, $count, 12 * HOUR_IN_SECONDS);

        return $count;
    }

    private function isCalendarScreen()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        return $screen && 'toplevel_page_salon' === $screen->id;
    }

    private function isNoticeScreen()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) {
            return false;
        }

        return false !== strpos($screen->id, 'sln')
            || false !== strpos($screen->id, 'salon')
            || 'dashboard' === $screen->id;
    }

    private function shouldShowNotice()
    {
        // Calendar hides WP .notice; the banner is the placement there.
        if ($this->isCalendarScreen()) {
            return false;
        }

        return $this->isEligible() && $this->isNoticeScreen();
    }

    private function shouldShowCalendarBanner()
    {
        return $this->isEligible();
    }

    private function getStep()
    {
        if ($this->isPreview()) {
            return 1;
        }

        return self::STATE_POSITIVE === get_option(self::OPTION_STATE, 0) ? 2 : 1;
    }

    /**
     * @param string $variant 'notice' or 'banner'
     */
    private function render($variant)
    {
        if (!$this->isPreview()) {
            SLN_Helper_Tracker::sendReviewPromptShown();
        }

        $bookings_count = self::getOnlineBookingsCount();
        if ($this->isPreview() && $bookings_count < self::MIN_BOOKINGS) {
            $bookings_count = self::MIN_BOOKINGS;
        }

        echo $this->plugin->loadView('admin/_review_request', array(
            'variant'         => $variant,
            'step'            => $this->getStep(),
            'review_url'      => self::REVIEW_URL,
            'nonce'           => wp_create_nonce('sln_review_request_dismiss'),
            'bookings_count'  => $bookings_count,
        ));
    }
}
