<?php

namespace SLB_API_Mobile\Helper;

use SLB_API_Mobile\Plugin;
use SLN_Helper_HiddenContacts;
use SLN_Plugin;
use WP_REST_Request;

/**
 * "Hide customer email address / telephone number to assistants" for the mobile app:
 * responses carry a placeholder, and the real value is put back in what the app saves.
 * Works on every route of the mobile API, add-ons' included.
 */
class HiddenContacts
{
    /** The same placeholders the app shows, so installed versions send them back as they are. */
    const EMAIL = '***@***';
    const PHONE = '*******';

    /** Request attribute: the user didn't type the phone, don't copy it to the customer's account. */
    const KEEP_PHONE = 'sln_keep_customer_phone';

    private static $fields = array(
        'customer_email'              => 'email',
        'customer_phone'              => 'phone',
        'customer_phone_country_code' => 'sms_prefix',
    );

    /** Routes whose items are customers: their contacts have no "customer_" prefix. */
    private static $customer_fields = array(
        'email'              => 'email',
        'phone'              => 'phone',
        'phone_country_code' => 'sms_prefix',
    );

    public function __construct()
    {
        // After Plugin::handle_rest_user(), which sets the current user, and before
        // the parameters are validated (the placeholder is not a valid address).
        add_filter('rest_pre_dispatch', array($this, 'restore'), 20, 3);
        add_filter('rest_post_dispatch', array($this, 'hide'), 10, 3);
    }

    /** @return string Route inside the mobile API ("/bookings/12"), empty for other routes. */
    private static function route($request)
    {
        $base  = '/' . Plugin::BASE_API . '/';
        $route = $request->get_route();

        return stripos($route, $base) === 0 ? strtolower(substr($route, strlen($base) - 1)) : '';
    }

    public function hide($response, $server, $request)
    {
        $route = self::route($request);
        $fields = self::$fields;
        if (preg_match('#^/(customers|waitlist)(/|$)#', $route)) {
            $fields += self::$customer_fields;
        }
        $fields = $route === '' ? array() : array_filter($fields, array('SLN_Helper_HiddenContacts', 'isHidden'));
        if ($fields) {
            $response->set_data($this->hide_in($response->get_data(), $fields));
        }

        return $response;
    }

    private function hide_in($data, array $fields)
    {
        if (!is_array($data) && !$data instanceof \stdClass) {
            return $data;
        }
        foreach ($data as $key => $value) {
            if (is_scalar($value) && isset($fields[$key])) {
                $placeholders = array('email' => self::EMAIL, 'phone' => self::PHONE, 'sms_prefix' => '');
                $value        = (string) $value === '' ? '' : $placeholders[$fields[$key]];
            } elseif ($key === 'name' && isset($fields['email']) && is_string($value) && is_email($value)) {
                $value = self::EMAIL; // The waiting list shows the address of who has no name.
            } else {
                $value = $this->hide_in($value, $fields);
            }
            if (is_array($data)) {
                $data[$key] = $value;
            } else {
                $data->$key = $value;
            }
        }

        return $data;
    }

    public function restore($result, $server, $request)
    {
        if ($result !== null) {
            return $result;
        }
        $route = self::route($request);
        $write = in_array($request->get_method(), array('POST', 'PUT', 'PATCH'), true);

        if ($write && preg_match('#^/bookings(?:/(\d+))?$#', $route, $match)) {
            $this->restore_booking($request, isset($match[1]) ? (int) $match[1] : 0);
        } elseif ($write && preg_match('#^/customers/(\d+)$#', $route, $match)) {
            $this->restore_fields($request, self::$customer_fields, 0, (int) $match[1]);
        } elseif ($route === '/discounts' && SLN_Helper_HiddenContacts::isMask($request->get_param('customer_email'))) {
            $request->set_param('customer_email', ''); // Nobody has the placeholder as address.
        }

        return $result;
    }

    private function restore_booking(WP_REST_Request $request, $booking_id)
    {
        $customer_id = absint($request->get_param('customer_id'));
        if ($booking_id && get_post_type($booking_id) === SLN_Plugin::POST_TYPE_BOOKING) {
            $owner       = (int) get_post_field('post_author', $booking_id);
            $customer_id = $customer_id ? $customer_id : $owner;
            // Another customer chosen: that customer's contacts, not the booking's.
            $booking_id  = $customer_id === $owner ? $booking_id : 0;
        } else {
            $booking_id = 0;
        }

        $request->set_param(self::KEEP_PHONE, SLN_Helper_HiddenContacts::isMask($request->get_param('customer_phone')));
        $this->restore_fields($request, self::$fields, $booking_id, $customer_id);
    }

    /**
     * @param WP_REST_Request $request
     * @param array           $fields      request parameter => email, phone or sms_prefix
     * @param int             $booking_id  booking the placeholders stand for
     * @param int             $customer_id otherwise, customer they stand for
     */
    private function restore_fields(WP_REST_Request $request, array $fields, $booking_id, $customer_id)
    {
        $params = array_flip($fields);
        foreach (array('email', 'phone') as $field) {
            if (!isset($params[$field]) || !SLN_Helper_HiddenContacts::isMask($request->get_param($params[$field]))) {
                continue;
            }
            $value = SLN_Helper_HiddenContacts::stored($field, $booking_id, $customer_id);
            $request->set_param($params[$field], $value);
        }

        // The app has no field for the country code: who can't see the phone gets
        // an empty one and sends it back, also with a number typed by hand.
        if (
            isset($params['sms_prefix'])
            && SLN_Helper_HiddenContacts::isHidden('sms_prefix')
            && (string) $request->get_param($params['sms_prefix']) === ''
        ) {
            $value = SLN_Helper_HiddenContacts::stored('sms_prefix', $booking_id, $customer_id);
            if ($value !== '') {
                $request->set_param($params['sms_prefix'], $value);
            }
        }
    }
}
