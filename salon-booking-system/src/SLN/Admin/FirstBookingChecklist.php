<?php

/**
 * "3 steps to your first booking" on the Calendar.
 *
 * Shown to salon managers while the site has no successful booking yet, so an
 * owner who skipped (or rushed through) the setup wizard sees what is still
 * sample data and how to take a first booking. Hidden once a booking exists,
 * unless the sample service is still the only one customers can book, or for
 * good when the owner closes it.
 *
 * @since 10.31.22
 */
class SLN_Admin_FirstBookingChecklist
{
    /** Post meta on the sample service created by the wizard Skip (value: its original title). */
    const META_SAMPLE = '_sln_onboarding_sample';
    /** Fingerprint of the sample opening hours created by the wizard Skip. */
    const OPTION_SAMPLE_HOURS = 'sln_onboarding_sample_hours';
    const OPTION_HOURS_CONFIRMED = 'sln_first_booking_hours_ok';
    const OPTION_DISMISSED = 'sln_first_booking_checklist_dismissed';
    const NONCE = 'sln_first_booking_checklist';

    /** @var SLN_Plugin */
    private $plugin;

    public function __construct(SLN_Plugin $plugin)
    {
        $this->plugin = $plugin;
        add_action('admin_enqueue_scripts', array($this, 'enqueueAssets'));
    }

    public static function canManage()
    {
        return current_user_can('manage_salon_settings') || current_user_can('manage_options');
    }

    public static function hoursFingerprint()
    {
        $availabilities = SLN_Plugin::getInstance()->getSettings()->get('availabilities');
        return md5(wp_json_encode(is_array($availabilities) ? $availabilities : array()));
    }

    public function enqueueAssets($hook = '')
    {
        // The Calendar is the plugin's top-level page.
        if (!self::canManage() || 'toplevel_page_salon' !== $hook) {
            return;
        }
        $css = SLN_PLUGIN_DIR . '/css/admin-first-booking-checklist.css';
        wp_enqueue_style(
            'sln-first-booking-checklist',
            SLN_PLUGIN_URL . '/css/admin-first-booking-checklist.css',
            array(),
            file_exists($css) ? (string) filemtime($css) : SLN_Action_InitScripts::ASSETS_VERSION
        );
    }

    /**
     * Dev-only preview, for sites that already have bookings:
     * add_filter('sln_first_booking_checklist_preview', '__return_true');
     * Production builds never honor this (SLN_VERSION_DEV is stripped).
     */
    private function isPreview()
    {
        return defined('SLN_VERSION_DEV') && apply_filters('sln_first_booking_checklist_preview', false);
    }

    public function shouldShow()
    {
        if ($this->isPreview() && self::canManage()) {
            return true;
        }
        if (!self::canManage() || get_option(self::OPTION_DISMISSED)) {
            return false;
        }
        return !$this->hasBooking() || $this->onlySampleServiceIsBookable();
    }

    private function hasBooking()
    {
        return get_option(SLN_Helper_Tracker::OPTION_FIRST_BOOKING)
            || SLN_Helper_Tracker::getSuccessfulBookingsCount() > 0;
    }

    /**
     * A test booking must not hide the fact that customers can still book the free placeholder.
     */
    private function onlySampleServiceIsBookable()
    {
        list($sample, $real) = $this->findServices();
        return $sample && !$real;
    }

    /**
     * @return array{0: WP_Post|null, 1: bool} the untouched sample service, and whether a real one exists
     */
    private function findServices()
    {
        $services = get_posts(array(
            'post_type'      => SLN_Plugin::POST_TYPE_SERVICE,
            'post_status'    => 'publish',
            'posts_per_page' => 50,
        ));
        $sample = null;
        $real   = false;
        foreach ($services as $service) {
            $sampleTitle = get_post_meta($service->ID, self::META_SAMPLE, true);
            if ('' !== (string) $sampleTitle && $service->post_title === $sampleTitle) {
                $sample = $service;
            } else {
                $real = true;
            }
        }
        return array($sample, $real);
    }

    /**
     * @return bool whether the checklist was shown
     */
    public function showCalendarBanner()
    {
        if (!$this->shouldShow()) {
            return false;
        }
        $steps  = $this->getSteps();
        $booked = $this->hasBooking();
        $done  = count(array_filter(wp_list_pluck($steps, 'done')));
        $nonce = wp_create_nonce(self::NONCE);
        include SLN_PLUGIN_DIR . '/views/admin/_first_booking_checklist.php';
        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSteps()
    {
        $settings = $this->plugin->getSettings();

        // 1. Services: done when a published service exists that is not the untouched sample.
        list($sample, $real) = $this->findServices();
        if ($real) {
            $servicesStep = array(
                'title' => __('Add your services', 'salon-booking-system'),
                'text'  => __('Your services are ready for customers to book.', 'salon-booking-system'),
            );
        } elseif ($sample) {
            $servicesStep = array(
                'title' => __('Replace the sample service', 'salon-booking-system'),
                'text'  => __('Customers currently see a sample service at price 0. Rename it and set its real price and duration, or add your own services.', 'salon-booking-system'),
                'url'   => get_edit_post_link($sample->ID, 'raw'),
                'cta'   => __('Edit the sample service', 'salon-booking-system'),
            );
        } else {
            $servicesStep = array(
                'title' => __('Add your services', 'salon-booking-system'),
                'text'  => __('Add at least one service so customers have something to book.', 'salon-booking-system'),
                'url'   => admin_url('post-new.php?post_type=' . SLN_Plugin::POST_TYPE_SERVICE),
                'cta'   => __('Add a service', 'salon-booking-system'),
            );
        }
        $servicesStep['done'] = $real;

        // 2. Opening hours: done when set and not the untouched sample, or confirmed.
        $hoursSet    = $this->hasOpeningHours($settings->get('availabilities'));
        $sampleHours = (string) get_option(self::OPTION_SAMPLE_HOURS, '');
        $isSample    = $hoursSet && '' !== $sampleHours && $sampleHours === self::hoursFingerprint();
        $hoursDone   = $hoursSet && (!$isSample || get_option(self::OPTION_HOURS_CONFIRMED));
        $hoursStep   = array(
            'done'  => $hoursDone,
            'title' => __('Check your opening hours', 'salon-booking-system'),
            'text'  => $isSample && !$hoursDone
                ? __('We set sample hours: Monday to Friday, 9:00–13:00 and 14:00–18:00. Change them or keep them.', 'salon-booking-system')
                : ($hoursDone
                    ? __('Customers can book within your opening hours.', 'salon-booking-system')
                    : __('Set the days and hours when customers can book.', 'salon-booking-system')),
            'url'   => admin_url('admin.php?page=salon-settings&tab=booking'),
            'cta'   => __('Set opening hours', 'salon-booking-system'),
        );
        if ($isSample && !$hoursDone) {
            $hoursStep['confirm'] = __('Keep these hours', 'salon-booking-system');
        }

        // 3. Test booking on the booking page.
        $pageId  = (int) $settings->getPayPageId();
        $pageUrl = ($pageId && 'publish' === get_post_status($pageId)) ? get_permalink($pageId) : '';
        $bookingStep = array(
            'done'  => (bool) $this->hasBooking(),
            'title' => __('Make a test booking', 'salon-booking-system'),
            'text'  => $this->hasBooking() ? __('Your first booking is in the calendar.', 'salon-booking-system') : __('Book an appointment on your booking page, like a customer would. It will appear here in the calendar.', 'salon-booking-system'),
            'url'   => $pageUrl ? $pageUrl : admin_url('admin.php?page=salon-settings&tab=general'),
            'cta'   => $pageUrl ? __('Open your booking page', 'salon-booking-system') : __('Choose your booking page', 'salon-booking-system'),
            'blank' => (bool) $pageUrl,
        );

        return array($servicesStep, $hoursStep, $bookingStep);
    }

    private function hasOpeningHours($availabilities)
    {
        if (!is_array($availabilities)) {
            return false;
        }
        foreach ($availabilities as $availability) {
            if (!empty($availability['days']) && is_array($availability['days']) && in_array(1, array_map('intval', $availability['days']), true)) {
                return true;
            }
        }
        return false;
    }

    public function handleAjax()
    {
        check_ajax_referer(self::NONCE, 'security');
        if (!self::canManage()) {
            wp_send_json_error(null, 403);
        }
        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : '';
        if ('dismiss' === $mode) {
            update_option(self::OPTION_DISMISSED, time(), false);
        } elseif ('keep_hours' === $mode) {
            update_option(self::OPTION_HOURS_CONFIRMED, 1, false);
        } else {
            wp_send_json_error(null, 400);
        }
        wp_send_json_success();
    }
}
