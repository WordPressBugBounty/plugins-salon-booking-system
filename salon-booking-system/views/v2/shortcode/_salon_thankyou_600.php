<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * New booking form design: the confirmation as a receipt.
 * Same status box, alerts, countdown link and account link as
 * views/shortcode/_salon_thankyou_600.php (included from there when
 * SLN_Helper_BookingFormV2 is on): keep the two in step.
 *
 * @var SLN_Plugin          $plugin
 * @var SLN_Wrapper_Booking $booking
 */
$slnV2ShowPrices = $plugin->getSettings()->get('hide_prices') != '1';
$slnV2StartsAt   = $booking->getStartsAt();
?>
<?php
$slnV2EndsAt    = $booking->getEndsAt();
$slnV2Amount    = (float) $booking->getAmount();
$slnV2Deposit   = (float) $booking->getDeposit();
$slnV2Paid      = $booking->getStatus() === SLN_Enum_BookingStatus::PAID;
// paid in full online: the customer was charged the transaction fee too
$slnV2Fee       = $slnV2Paid && $slnV2Deposit <= 0 ? (float) SLN_Helper_TransactionFee::getFee($slnV2Amount) : 0;
$slnV2Amount   += $slnV2Fee;
// a booking still waiting for approval or for the payment is not "to pay at the salon"
$slnV2PayAtSalon = in_array($booking->getStatus(), array(SLN_Enum_BookingStatus::PAY_LATER, SLN_Enum_BookingStatus::CONFIRMED), true)
    || !$plugin->getSettings()->isPayEnabled();
$slnV2Address   = trim((string) $plugin->getSettings()->get('gen_address'));
$slnV2Email     = trim((string) $booking->getEmail());
$slnV2AllNames  = array();
$slnV2Lines     = array();
foreach ($booking->getBookingServices()->getItems() as $slnV2Item) {
    // one assistant object, or an array of them (multi-assistant services);
    // never cast the object itself to an array
    $slnV2Atts = $slnV2Item->getAttendant();
    $slnV2Atts = is_array($slnV2Atts) ? $slnV2Atts : array($slnV2Atts);
    foreach ($slnV2Atts as $slnV2Att) {
        if ($slnV2Att instanceof SLN_Wrapper_AttendantInterface) {
            $slnV2AllNames[$slnV2Att->getId()] = $slnV2Att->getName();
        }
    }
    $slnV2Lines[] = $slnV2Item;
}
?>
<div class="row sln-box--main sln-box--fixed_height">
    <div class="col-xs-12">
        <div class="sln-thankyou__content sln-list sln-v2-thankyou">
            <div class="<?php echo empty($pendingPayment) ? 'sln-v2-done' : 'sln-v2-receipt sln-v2-receipt--thankyou'; ?>">
                <?php include SLN_PLUGIN_DIR . '/views/shortcode/_salon_thankyou_okbox.php' ?>

                <?php if (empty($pendingPayment)): ?>
                <?php if ($slnV2Email !== ''): ?>
                <?php
                // a long address breaks before the "@", not in the middle of a word
                $slnV2At = strrpos($slnV2Email, '@');
                $slnV2EmailHtml = $slnV2At === false ? esc_html($slnV2Email)
                    : esc_html(substr($slnV2Email, 0, $slnV2At)) . '<wbr>@' . esc_html(substr($slnV2Email, $slnV2At + 1));
                ?>
                <p class="sln-v2-done__sent"><?php
                    /* translators: %s: customer e-mail address */
                    echo wp_kses(sprintf(esc_html__('We have sent the details to %s', 'salon-booking-system'), '<strong>' . $slnV2EmailHtml . '</strong>'), array('strong' => array(), 'wbr' => array()));
                ?></p>
                <?php endif; ?>

                <div class="sln-v2-ticket">
                    <div class="sln-v2-ticket__head">
                        <span class="sln-v2-ticket__label"><?php esc_html_e('Booking receipt', 'salon-booking-system') ?></span>
                        <span class="sln-v2-ticket__salon"><?php echo esc_html($plugin->getSettings()->getSalonName($booking)) ?></span>
                        <span class="sln-v2-ticket__meta"><?php
                            echo $slnV2Address !== '' ? esc_html($slnV2Address) . ' &middot; ' : '';
                            /* translators: %s: booking number */
                            echo esc_html(sprintf(__('No. %s', 'salon-booking-system'), $booking->getId()));
                        ?></span>
                    </div>
                    <div class="sln-v2-ticket__perf" aria-hidden="true"></div>
                    <div class="sln-v2-ticket__body">
                        <div class="sln-v2-ticket__when">
                            <strong><?php echo esc_html(ucfirst(date_i18n('l', $slnV2StartsAt->getTimestamp() + $slnV2StartsAt->getOffset())) . ' ' . $plugin->format()->date($slnV2StartsAt)) ?></strong>
                            <span><?php
                                echo esc_html($plugin->format()->time($slnV2StartsAt) . ' – ' . $plugin->format()->time($slnV2EndsAt));
                                if (!empty($slnV2AllNames)) {
                                    /* translators: %s: assistant name(s) */
                                    echo ' &middot; ' . esc_html(sprintf(__('with %s', 'salon-booking-system'), implode(', ', $slnV2AllNames)));
                                }
                            ?></span>
                        </div>

                        <ul class="sln-v2-ticket__lines">
                            <?php foreach ($slnV2Lines as $slnV2Item):
                                $slnV2Count = $slnV2Item->getCountServices(); ?>
                            <li>
                                <span class="sln-v2-ticket__name"><?php
                                    echo esc_html($slnV2Item->getService()->getName());
                                    echo $slnV2Count > 1 ? ' &times; ' . esc_html($slnV2Count) : '';
                                ?></span>
                                <?php if ($slnV2ShowPrices && $slnV2Item->hasPrice()): ?>
                                <span class="sln-v2-ticket__dots" aria-hidden="true"></span>
                                <span class="sln-v2-ticket__price"><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Item->getPrice() * max(1, (int) $slnV2Count))) ?></span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach ?>
                        </ul>

                        <?php if ($slnV2ShowPrices): ?>
                        <div class="sln-v2-ticket__totals">
                            <?php if ($slnV2Fee > 0): ?>
                            <div class="sln-v2-ticket__row">
                                <span><?php esc_html_e('Transaction fee', 'salon-booking-system') ?></span>
                                <span><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Fee)) ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="sln-v2-ticket__row sln-v2-ticket__row--total">
                                <span><?php esc_html_e('Total', 'salon-booking-system') ?></span>
                                <span><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Amount)) ?></span>
                            </div>
                            <?php if ($slnV2Paid && $slnV2Deposit > 0 && $slnV2Deposit < $slnV2Amount): ?>
                            <div class="sln-v2-ticket__row">
                                <span><?php esc_html_e('Deposit paid online', 'salon-booking-system') ?></span>
                                <span>&minus; <?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Deposit)) ?></span>
                            </div>
                            <div class="sln-v2-ticket__due">
                                <span><?php esc_html_e('To pay at the salon', 'salon-booking-system') ?></span>
                                <strong><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Amount - $slnV2Deposit)) ?></strong>
                            </div>
                            <?php elseif ($slnV2Paid && $slnV2Amount > 0): ?>
                            <div class="sln-v2-ticket__due sln-v2-ticket__due--paid">
                                <span><?php esc_html_e('Paid online', 'salon-booking-system') ?></span>
                                <strong><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Amount)) ?></strong>
                            </div>
                            <?php elseif ($slnV2PayAtSalon && $slnV2Amount > 0): ?>
                            <div class="sln-v2-ticket__due">
                                <span><?php esc_html_e('To pay at the salon', 'salon-booking-system') ?></span>
                                <strong><?php echo wp_kses_post($plugin->format()->moneyFormatted($slnV2Amount)) ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="sln-v2-ticket__edge" aria-hidden="true"></div>
                </div>
                <?php endif; ?>
            </div>

            <?php
            $bookingMyAccountPageId = $plugin->getSettings()->getBookingmyaccountPageId();
            $slnV2ShowAccount = $bookingMyAccountPageId && !$plugin->getSettings()->get('enabled_force_guest_checkout') && is_user_logged_in();
            $slnV2BookPage    = (int) $plugin->getSettings()->getPayPageId();
            $slnV2BookAgain   = $slnV2BookPage ? get_permalink($slnV2BookPage) : home_url('/');
            ?>
            <div class="sln-v2-done__actions">
                <?php if ($slnV2ShowAccount): ?>
                <a class="sln-btn sln-btn--emphasis sln-btn--medium sln-btn--fullwidth" href="<?php echo esc_url(get_permalink($bookingMyAccountPageId)) ?>"><?php esc_html_e('My bookings', 'salon-booking-system') ?></a>
                <?php endif; ?>
                <a class="sln-btn sln-btn--borderonly sln-btn--medium sln-btn--fullwidth" href="<?php echo esc_url($slnV2BookAgain) ?>"><?php esc_html_e('Book another appointment', 'salon-booking-system') ?></a>
            </div>

            <?php include SLN_PLUGIN_DIR . '/views/shortcode/_salon_thankyou_alert.php' ?>
            <?php if (in_array($booking->getStatus(), array(SLN_Enum_BookingStatus::PAID))): ?>
                <?php include SLN_PLUGIN_DIR . '/views/shortcode/_salon_thankyou_alert_paid.php' ?>
            <?php endif; ?>
            <?php if (empty($disableCountdown)): ?>
            <div class="sln-input--action sln-v2-thankyou__redirect">
                <p<?php echo (isset($redirectDelay) && 0 === $redirectDelay) ? ' class="hide"' : ''; ?>><?php echo sprintf(
                        // translators: %s will be replaced by the number of seconds
                        esc_html__('You\'ll be redirected in %s seconds', 'salon-booking-system'), '<span class="sln-go-to-thankyou-number"></span>') ?></p>
                <a id="sln-go-to-thankyou" data-delay="<?php echo isset($redirectDelay) ? (int) $redirectDelay : 15; ?>" href="<?php echo esc_url($goToThankyou) ?>" class="sln-btn sln-btn--emphasis sln-btn--medium sln-btn--fullwidth hide"></a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
