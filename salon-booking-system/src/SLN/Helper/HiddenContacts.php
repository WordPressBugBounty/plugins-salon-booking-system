<?php

use SLB_API_Mobile\Helper\UserRoleHelper;

/**
 * "Hide customer email address / telephone number to assistants": the booking
 * editor gets a placeholder instead of the real value, and the real value is
 * put back here when the booking is saved.
 */
class SLN_Helper_HiddenContacts
{
    const MASK = '********';

    /** Form field: "booking id:customer id" the placeholders stand for. */
    const SOURCE_FIELD = '_sln_booking_contacts_source';

    /**
     * @param string $field email, phone or sms_prefix; others are never hidden
     * @return bool
     */
    public static function isHidden($field)
    {
        $helper = new UserRoleHelper();
        if ($field === 'email') {
            return (bool) $helper->is_hide_customer_email();
        }

        return in_array($field, array('phone', 'sms_prefix'), true) && (bool) $helper->is_hide_customer_phone();
    }

    /**
     * @param string $field
     * @param string $value
     * @return string The value, or the placeholder when the user may not see it.
     */
    public static function show($field, $value)
    {
        return $value && self::isHidden($field) ? self::MASK : $value;
    }

    /** Also true for a placeholder edited by mistake: no real value has three stars. */
    public static function isMask($value)
    {
        return is_string($value) && strpos($value, '***') !== false;
    }

    /**
     * The real value behind a placeholder: the booking's one, or the customer's.
     *
     * @param string $field email, phone or sms_prefix
     * @param int    $bookingId
     * @param int    $customerId
     * @return string
     */
    public static function stored($field, $bookingId, $customerId)
    {
        $value = $bookingId ? get_post_meta($bookingId, '_sln_booking_' . $field, true) : '';
        $user  = !$value && $customerId ? get_userdata($customerId) : false;
        if ($user) {
            $value = $field === 'email' ? $user->user_email : get_user_meta($user->ID, '_sln_' . $field, true);
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Put the real contacts in the submitted booking form.
     *
     * @param array $post $_POST of the booking editor
     * @param int   $customerId customer chosen in the form
     * @return array
     */
    public static function restore(array $post, $customerId)
    {
        $source  = isset($post[self::SOURCE_FIELD]) && is_string($post[self::SOURCE_FIELD]) ? $post[self::SOURCE_FIELD] : '';
        $source  = array_map('intval', explode(':', $source . ':'));
        // A copied booking arrives without its customer (0): the original must still be theirs.
        $sameCustomer = $source[1] === (int) $customerId
            || (!$customerId && $source[0] && (int) get_post_field('post_author', $source[0]) === $source[1]);
        $booking = $source[0] && $sameCustomer
            && get_post_type($source[0]) === SLN_Plugin::POST_TYPE_BOOKING
            && current_user_can('edit_post', $source[0]) ? $source[0] : 0;

        $fields = array();
        if (isset($post['_sln_booking_email']) && self::isMask($post['_sln_booking_email'])) {
            $fields[] = 'email';
        }
        if (isset($post['_sln_booking_phone']) && self::isMask($post['_sln_booking_phone'])) {
            $fields[] = 'phone';
            $fields[] = 'sms_prefix';
        }
        foreach ($fields as $field) {
            // Same customer as when the form was opened: what the booking has.
            $value = self::stored($field, $booking, (int) $customerId);
            if ($field === 'sms_prefix' && !$value) {
                continue; // The form has the default one.
            }
            $post['_sln_booking_' . $field] = wp_slash($value);
        }

        return $post;
    }
}
