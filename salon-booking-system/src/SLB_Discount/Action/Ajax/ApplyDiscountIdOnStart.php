<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch

/**
 * Applies the discount of a My Account "Book now" link (?discount_id=…).
 *
 * SECURITY: the ID alone is public (it is just a post ID), so it never unlocks a
 * discount by itself. Only published discounts that My Account shows qualify, and
 * a "Coupon code" discount also needs its code (?discount_code=…), checked here and
 * again when the booking is created (SLB_Discount_Plugin::hook_booking_builder_create).
 */
class SLB_Discount_Action_Ajax_ApplyDiscountIdOnStart extends SLN_Action_Ajax_Abstract{

    protected $date;
    protected $time;
    protected $errors = array();

    public function execute(){
        if (!isset($_POST['security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'ajax_post_validation')) {
            return array('error' => __('Invalid security token. Please refresh the page and try again.', 'salon-booking-system'));
        }

        $invalid    = array('error' => __('Discount id is not valid', 'salon-booking-system'));
        $discountId = isset($_POST['discount_id']) ? absint(wp_unslash($_POST['discount_id'])) : 0;
        $code       = isset($_POST['discount_code']) ? sanitize_text_field(wp_unslash($_POST['discount_code'])) : '';
        if (!$discountId) {
            return $invalid;
        }

        $discount = $this->plugin->getRepository(SLB_Discount_Plugin::POST_TYPE_DISCOUNT)->create($discountId);
        if (empty($discount->getId()) || $discount->isHideFromAccount() || !$discount->canApplyOnFrontend($code)) {
            return $invalid;
        }

        $errors = $discount->validateDiscount((new SLN_DateTime())->getTimestamp());
        if (!empty($errors)) {
            return array('error' => $errors[0]);
        }

        $bb = $this->plugin->getBookingBuilder();
        $bb->set('discount', array('id' => $discount->getId(), 'amount' => 0, 'code' => $code));
        $bb->save();

        return array('success' => 1);
    }
}
