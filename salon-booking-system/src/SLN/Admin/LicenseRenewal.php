<?php
/**
 * Licence renewal reminders (PRO / SE only).
 *
 * - A strip on the plugin pages when the licence is expired, or ends within
 *   30 days without automatic renewal (subscription cancelled).
 * - The data behind the Calendar popup (see views/admin/calendar.php).
 *
 * The renew link carries the site's host name, so the pricing page on the store
 * can recognise the licence and offer a one-click renewal at the customer's own
 * price. Nothing else is sent: no licence key, no e-mail.
 */
class SLN_Admin_LicenseRenewal
{
    const STRIP_DAYS   = 30;
    const POPUP_DAYS   = 10;
    const SNOOZE_DAYS  = 7;
    const SNOOZE_PARAM = 'sln_license_notice_snooze';

    /** @var SLN_Plugin */
    private $plugin;

    public function __construct(SLN_Plugin $plugin)
    {
        $this->plugin = $plugin;
        add_action('admin_init', array($this, 'handleSnooze'));
        add_action('admin_notices', array($this, 'showStrip'));
    }

    /**
     * Licence state, from the data the plugin already stored (no remote call).
     *
     * @return array|null array('kind' => 'expired'|'expiring'|'payment_failed', 'days' => int, 'expires' => int|null), or null when nothing is due. payment_failed also has 'expired' (bool) and 'pay_url'.
     */
    public static function getState()
    {
        global $sln_license;
        if (!defined('SLN_PRO_BUILD') || !$sln_license || !$sln_license->get('license_key')) {
            return null;
        }

        $data    = $sln_license->getSubscriptionStatus();
        $status  = isset($data['status']) ? $data['status'] : null;
        $expires = isset($data['expiration']) ? $data['expiration'] : null;

        // Failed payment (subscription on hold on the store): own message and a
        // button that opens the payment page, whether the licence has lapsed or not.
        $failure = self::paymentFailure();
        if ($failure) {
            if (!$expires || in_array($expires, array('lifetime', 'never'), true)) {
                $expires = $failure['expiration'];
            }
            $ts   = ($expires && !in_array($expires, array('lifetime', 'never'), true)) ? strtotime((string) $expires) : false;
            $days = $ts ? (int) ceil(($ts - time()) / DAY_IN_SECONDS) : 0;

            return array(
                'kind'    => 'payment_failed',
                'days'    => $days,
                'expires' => $ts ?: null,
                // Without a date, only the status can say that the licence has lapsed.
                'expired' => $status === 'expired' || ($ts && $days <= 0),
                'pay_url' => $failure['pay_url'],
            );
        }

        if (in_array($expires, array('lifetime', 'never'), true)) {
            return null;
        }
        $ts   = $expires ? strtotime((string) $expires) : false;
        $days = $ts ? (int) ceil(($ts - time()) / DAY_IN_SECONDS) : null;

        if ($status === 'expired' || ($status === 'cancelled' && $days !== null && $days <= 0)) {
            return array('kind' => 'expired', 'days' => $days !== null ? min(0, $days) : 0, 'expires' => $ts ?: null);
        }
        // Cancelled = the subscription will not renew by itself.
        if ($status === 'cancelled' && $days !== null && $days <= self::STRIP_DAYS) {
            return array('kind' => 'expiring', 'days' => $days, 'expires' => $ts);
        }

        return null;
    }

    /**
     * Failed payment reported by the store, or null.
     *
     * @return array|null array('pay_url' => string, 'expiration' => string|null)
     */
    public static function paymentFailure()
    {
        global $sln_license;
        if (!defined('SLN_PRO_BUILD') || !$sln_license || !method_exists($sln_license, 'getPaymentFailure')) {
            return null;
        }

        return $sln_license->getPaymentFailure();
    }

    /**
     * Link of the "Complete payment" button: the store's signed payment link,
     * or the pricing page when the store sent none.
     */
    public static function payUrl($medium)
    {
        $failure = self::paymentFailure();

        return ($failure && $failure['pay_url']) ? $failure['pay_url'] : self::renewUrl($medium);
    }

    /**
     * Pricing page link with the site's host name and campaign tags.
     */
    public static function renewUrl($medium)
    {
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);

        return add_query_arg('sbs_site', rawurlencode(strtolower($host)), SLN_Func::storeUrl($medium, 'license_renewal'));
    }

    public static function canSee()
    {
        if (!current_user_can('manage_options') && !current_user_can('manage_salon_settings')) {
            return false;
        }
        $user = wp_get_current_user();

        return !in_array(SLN_Plugin::USER_ROLE_WORKER, (array) $user->roles, true);
    }

    public function handleSnooze()
    {
        if (!filter_input(INPUT_GET, self::SNOOZE_PARAM, FILTER_VALIDATE_INT) || !self::canSee()) {
            return;
        }
        check_admin_referer(self::SNOOZE_PARAM);
        update_user_meta(get_current_user_id(), 'sln_license_notice_snooze', time() + self::SNOOZE_DAYS * DAY_IN_SECONDS);
        wp_safe_redirect(remove_query_arg(array(self::SNOOZE_PARAM, '_wpnonce')));
        exit;
    }

    private function isSnoozed()
    {
        return (int) get_user_meta(get_current_user_id(), 'sln_license_notice_snooze', true) > time();
    }

    private function isPluginPage()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) {
            return false;
        }
        if ($screen->id === 'toplevel_page_salon') {
            return true;
        }
        if (strpos($screen->id, 'salon_page_salon-') === 0) {
            return $screen->id !== 'salon_page_' . SLN_Admin_Onboarding::PAGE;
        }

        return in_array($screen->base, array('edit', 'post'), true) && strpos((string) $screen->post_type, 'sln_') === 0;
    }

    public function showStrip()
    {
        if (!$this->isPluginPage() || !self::canSee() || $this->isSnoozed()) {
            return;
        }
        if (SLN_Func::isProLocked()) {
            return; // the licence notice (SLN_Update_Page) already asks to renew or pay
        }
        $state = self::getState();
        if (!$state) {
            return;
        }

        $date         = $state['expires'] ? date_i18n(get_option('date_format'), $state['expires']) : '';
        $button_label = __('Renew my licence', 'salon-booking-system');
        $renew_url    = self::renewUrl('license_strip');
        if ($state['kind'] === 'payment_failed') {
            if ($state['expired']) {
                $title = __('Your licence has expired because the last payment did not go through', 'salon-booking-system');
            } else {
                $title = $date
                    /* translators: %s: expiry date */
                    ? sprintf(__('Your last payment did not go through: your licence ends on %s', 'salon-booking-system'), $date)
                    : __('Your last payment did not go through', 'salon-booking-system');
            }
            $text         = __('Update your card and complete the payment: your licence turns back on by itself, with plugin updates, security fixes and support. Your bookings and settings are safe.', 'salon-booking-system');
            $button_label = __('Complete payment', 'salon-booking-system');
            $renew_url    = $state['pay_url'] ? $state['pay_url'] : $renew_url;
        } elseif ($state['kind'] === 'expired') {
            $title = $date
                /* translators: %s: expiry date */
                ? sprintf(__('Your Salon Booking System licence expired on %s', 'salon-booking-system'), $date)
                : __('Your Salon Booking System licence has expired', 'salon-booking-system');
            $text = __('Plugin updates, security fixes and support are paused. Your bookings and settings are safe: renew to turn updates back on.', 'salon-booking-system');
        } else {
            $title = sprintf(
                /* translators: 1: number of days, 2: expiry date */
                _n('Your licence ends in %1$d day (%2$s)', 'Your licence ends in %1$d days (%2$s)', max(1, $state['days']), 'salon-booking-system'),
                max(1, $state['days']),
                $date
            );
            $text = __('Automatic renewal is off. Renew now to keep plugin updates, security fixes and support without interruption.', 'salon-booking-system');
        }

        // The view escapes every value it prints.
        $kind       = $state['kind'];
        $snooze_url = wp_nonce_url(add_query_arg(self::SNOOZE_PARAM, 1), self::SNOOZE_PARAM);
        include SLN_PLUGIN_DIR . '/views/admin/_license_renewal_strip.php';
    }
}
