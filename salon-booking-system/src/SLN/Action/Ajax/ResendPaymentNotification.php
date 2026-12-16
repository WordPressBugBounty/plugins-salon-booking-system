<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch

class SLN_Action_Ajax_ResendPaymentNotification extends SLN_Action_Ajax_Abstract
{
    public function execute()
    {
       if(!$this->authorizeSalonAjax()) throw new Exception('not allowed');
        $booking = new SLN_Wrapper_Booking(intval($_POST['post_id']));
        $mail = isset($_POST['emailto']) ? sanitize_text_field(wp_unslash($_POST['emailto'])) : '';
        // The placeholder of a hidden address: the booking has the real one.
        $mail = sanitize_email(SLN_Helper_HiddenContacts::isMask($mail) ? $booking->getEmail() : $mail);
        if(isset($mail)){
            $p = $this->plugin;

            $args       = compact('booking');
            $args['to'] = $mail;
            $p->sendMail('mail/status_pending_payment', $args);

            return array('success' => __('E-mail sent', 'salon-booking-system'));
        }else{
            return array('error' => __('Please specify an email', 'salon-booking-system'));
        }
 
       return $ret;
    }
}
