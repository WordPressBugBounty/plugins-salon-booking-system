<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * New booking form design: the summary as a receipt.
 * Same data, hooks, field names and tab IDs as views/shortcode/_salon_summary_600.php
 * (included from there when SLN_Helper_BookingFormV2 is on): keep the two in step.
 */
$slnSnippet = function ($key, $label) use ($plugin) {
    return $plugin->loadView('shortcode/_editable_snippet', array(
        'key'          => $key,
        'label'        => $label,
        'tag'          => 'span',
        'textClasses'  => 'text-min label',
        'inputClasses' => 'input-min',
        'tagClasses'   => 'label',
    ));
};
?>
<div class="row sln-summary sln-v2-summary">
    <div class="col-xs-12">
        <div class="sln-summary__recap sln-v2-receipt">
            <div class="sln-summary-row sln-v2-receipt__when">
                <div class="sln-data-desc"><?php echo wp_kses($slnSnippet('Date and time booked', __('Date and time booked', 'salon-booking-system')), SLN_Helper_BookingFormV2::snippetAllowedHtml()); ?></div>
                <div class="sln-data-val">
                    <strong><?php echo esc_html($plugin->format()->date($datetime)); ?></strong>
                    <span class="sln-v2-receipt__time"><?php echo esc_html($plugin->format()->time($datetime)) ?></span>
                </div>
            </div>

            <div class="sln-summary-row sln-v2-receipt__services">
                <div class="sln-data-desc"><?php echo wp_kses($slnSnippet('Services & assistants', __('Services & assistants', 'salon-booking-system')), SLN_Helper_BookingFormV2::snippetAllowedHtml()); ?></div>
                <ul class="sln-summary__list sln-v2-receipt__lines">
                    <?php foreach ($bb->getBookingServices()->getItems() as $bookingService): ?>
                        <?php
                        $service = $bookingService->getService();
                        $attendantIdOrIds = isset($bb->getAttendantsIds()[$service->getId()]) ? $bb->getAttendantsIds()[$service->getId()] : null;
                        $attendantNames = array();
                        foreach ((array) $attendantIdOrIds as $attId) {
                            if ($attId) {
                                $attendantNames[] = $plugin->createAttendant($attId)->getName();
                            }
                        }
                        $count = isset($bb->getCountServices()[$service->getId()]) ? (int) $bb->getCountServices()[$service->getId()] : 1;
                        ?>
                        <li class="sln-summary__list__item">
                            <div class="sln-summary__list__info">
                                <span class="sln-summary__list__name"><?php echo esc_html($service->getName()) ?></span>
                                <?php if ($count > 1): ?>
                                    <span class="sln-summary__list__secondary">&times; <?php echo esc_html($count) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($attendantNames)): ?>
                                    <span class="sln-summary__list__attendant"><?php
                                        /* translators: %s: assistant name(s) */
                                        echo esc_html(sprintf(__('with %s', 'salon-booking-system'), implode(', ', $attendantNames)));
                                    ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($showPrices): ?>
                                <div class="sln-summary__list__price">
                                    <?php // Line total (unit price × quantity), same figure the services step shows. ?>
                                    <?php echo wp_kses_post($plugin->format()->moneyFormatted($bb->getBookingServiceLineAmount($bookingService))) ?>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>

            <?php
            if (class_exists('SalonPackages\Addon') && slnpackages_is_pro_version_salon() && slnpackages_is_license_active()) {
                echo $plugin->templating()->loadView('shortcode/_salon_summary_credit', compact('plugin', 'bb', 'packages_credits'));
            }
            ?>

            <div class="sln-v2-receipt__extras">
                <?php do_action('sln.template.summary.before_total_amount', $bb, $size); ?>
                <?php if ($settings->get('pay_transaction_fee_amount')): ?>
                    <div class="sln-summary-row sln-summary-row--transaction-fee sln-list__item sln-list__item--db">
                        <div class="sln-data-desc"><?php echo wp_kses($slnSnippet('Transaction fee', __('Transaction fee', 'salon-booking-system')), SLN_Helper_BookingFormV2::snippetAllowedHtml()); ?></div>
                        <div class="sln-data-val">
                            <span id="sln_transaction_fee_value"><?php echo esc_html($plugin->format()->money(SLN_Helper_TransactionFee::getFee($bb->getAmount()), false, false, true)); ?></span>
                        </div>
                    </div>
                <?php endif ?>
                <?php if ($isTipRequestEnabled): ?>
                    <?php include SLN_PLUGIN_DIR . '/views/shortcode/_salon_summary_show_tips.php'; ?>
                <?php endif; ?>
                <?php if ($settings->get('enable_booking_tax_calculation')) {
                    include SLN_PLUGIN_DIR . '/views/shortcode/_salon_summary_show_tax.php';
                } ?>
            </div>

            <?php if ($showPrices): ?>
                <div class="sln-summary-row sln-v2-receipt__total">
                    <div class="sln-data-desc">
                        <?php esc_html_e('Total amount', 'salon-booking-system') ?>
                        <?php if (!empty($packages_credits)): ?>
                            &middot; <?php esc_html_e('Package credit used', 'salon-booking-system') ?>
                        <?php endif; ?>
                    </div>
                    <div class="sln-data-val sln-total-price">
                        <?php echo wp_kses_post($plugin->format()->moneyFormatted($bb->getAmount(true))) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php
        $enableDiscountSystem = $this->plugin->getSettings()->get('enable_discount_system');
        $slnV2Note = (string) $bb->getMeta('note');
        ?>
        <div class="sln-v2-more">
            <details class="sln-v2-more__item"<?php echo $slnV2Note !== '' ? ' open' : ''; ?>>
                <summary class="sln-v2-more__toggle">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l4-1 11-11-3-3L5 16z"/></svg>
                    <span class="sln-v2-more__label"><?php esc_html_e('Add a note', 'salon-booking-system'); ?></span>
                    <span class="sln-v2-more__plus" aria-hidden="true"></span>
                </summary>
                <div class="sln-v2-more__panel sln-summary__message" id="message">
                    <?php
                    echo wp_kses($plugin->loadView('shortcode/_editable_snippet', array(
                        'key'          => 'Leave a message.',
                        'label'        => __('Leave a message.', 'salon-booking-system'),
                        'tag'          => 'label',
                        'textClasses'  => '',
                        'inputClasses' => '',
                        'tagClasses'   => '',
                    )), SLN_Helper_BookingFormV2::snippetAllowedHtml());
                    ?>
                    <?php SLN_Form::fieldTextarea(
                        'sln[note]',
                        $slnV2Note,
                        array('attrs' => array('placeholder' => __('Leave a message', 'salon-booking-system')))
                    ); ?>
                </div>
            </details>
            <?php if ($enableDiscountSystem && $showPrices): ?>
            <details class="sln-v2-more__item">
                <summary class="sln-v2-more__toggle">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12V5h7l10 10-7 7z"/><circle cx="7.5" cy="8.5" r="1.2"/></svg>
                    <span class="sln-v2-more__label"><?php esc_html_e('Have a discount code?', 'salon-booking-system'); ?></span>
                    <span class="sln-v2-more__plus" aria-hidden="true"></span>
                </summary>
                <div class="sln-v2-more__panel" id="coupon">
                    <?php do_action('sln.template.summary.after_total_amount', $bb, $size); ?>
                </div>
            </details>
            <?php endif; ?>
            <?php if ($isTipRequestEnabled): ?>
            <details class="sln-v2-more__item">
                <summary class="sln-v2-more__toggle">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.6-7 10-7 10z"/></svg>
                    <span class="sln-v2-more__label"><?php esc_html_e('Leave a tip', 'salon-booking-system'); ?></span>
                    <span class="sln-v2-more__plus" aria-hidden="true"></span>
                </summary>
                <div class="sln-v2-more__panel" id="tip">
                    <?php include SLN_PLUGIN_DIR . '/views/shortcode/_salon_summary_add_tips.php'; ?>
                </div>
            </details>
            <?php endif; ?>
        </div>
    </div>

    <?php do_action('sln.template.summary.before_termssln.template.summary.before_terms', $bb, $size); ?>
    <?php if (!empty($paymentMethod)): ?>
        <div class="sln-summary__reminder sln-summary__reminder--m">
            <h3><?php esc_html_e('Complete the payment to confirm your reservation', 'salon-booking-system'); ?></h3>
            <h5><?php esc_html_e('Choose your favourite payment method', 'salon-booking-system'); ?></h5>
        </div>
    <?php endif; ?>
    <?php $slnTerms = trim((string) $plugin->getSettings()->get('gen_timetable')); ?>
    <?php if ($slnTerms !== ''): ?>
        <div class="sln-summary__terms">
            <h5><?php esc_html_e('Terms & Conditions', 'salon-booking-system') ?></h5>
            <p><?php echo wp_kses_post(SLN_Func::textWithBreaks($slnTerms)) ?></p>
        </div>
    <?php endif; ?>
    <?php do_action('sln.template.summary.after_terms', $bb, $size); ?>
</div>
