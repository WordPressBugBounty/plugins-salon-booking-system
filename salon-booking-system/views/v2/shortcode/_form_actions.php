<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
// New booking form design: one bottom bar for every size (the views use the medium
// markup). Same hidden fields, IDs, classes and data-salon-* attributes as
// views/shortcode/_form_actions.php: keep the two files in step.
/**
 * @var SLN_Shortcode_Salon_Step $step
 * @var $submitName
 * @var $nextLabel
 * @var $backUrl
 */

if (!isset($nextLabel)) {
    $nextLabel = __('Next step', 'salon-booking-system');
}
$i       = 0;
$salon  = $step->getShortcode();
$steps   = $salon->getSteps();
$count   = count($steps);
$current = $salon->getCurrentStep();
$count   = count($steps);
$style = $salon->getStyleShortcode();
$size = SLN_Enum_ShortcodeStyle::getSize($style);
$ajaxSecurity = wp_create_nonce('ajax_post_validation');
$builder = $plugin->getBookingBuilder();
$clientIdFieldValue = $builder->getClientId();
$lastBookingObject = $builder->getLastBooking();
// SECURITY: expose the per-booking secure token ("{id}-{hash}") instead of the bare
// numeric ID so the booking cannot be tampered with / enumerated by third parties.
// Server-side consumers resolve it via SLN_Helper_BookingAccess.
$lastBookingToken = $lastBookingObject ? $lastBookingObject->getUniqueId() : null;
if (!empty($clientIdFieldValue)) {
    echo '<input type="hidden" name="sln_client_id" value="' . esc_attr($clientIdFieldValue) . '">';
}
echo '<input type="hidden" name="action" value="salon">';
echo '<input type="hidden" name="method" value="salonStep">';
echo '<input type="hidden" name="security" value="' . esc_attr($ajaxSecurity) . '">';
if (!empty($lastBookingToken)) {
    echo '<input type="hidden" name="sln_booking_id" value="' . esc_attr($lastBookingToken) . '">';
}
if (isset($_GET['lang'])) {
    echo '<input type="hidden" name="lang" value="' . esc_attr(sanitize_text_field(wp_unslash($_GET['lang']))) . '">';
}

foreach ($steps as $step_iter) {
    $i++;
    if ($current == $step_iter) {
        $currentNum = $i;
    }
}
$ajaxEnabled = $plugin->getSettings()->isAjaxEnabled(); ?>
<div id="sln-box__bottombar" class="row sln-box__bottombar sln-v2-bar sln-box__bottombar--<?php echo esc_attr($current); ?>">
    <div class="col-xs-12">
        <div class="sln-v2-bar__inner">
        <?php ob_start();
        if(!empty($paymentMethod) && $paymentMethod){
            echo $paymentMethod->renderPayButton(array('booking' => $bb, 'paymentMethod' => $paymentMethod, 'ajaxData' => $ajaxData, 'payUrl' => $payUrl, 'payRemainingAmount' => $payRemainingAmount));
        }else{
        ?>
        <button
            <?php if($ajaxEnabled): ?>
                data-salon-data="<?php echo esc_attr("sln_step_page=$current&$submitName=next") ?>" data-salon-toggle="next"
            <?php endif?>
            id="sln-step-submit" type="submit" name="<?php echo esc_attr($submitName) ?>" value="next">
            <?php echo esc_html($nextLabel) ?>
        </button>
        <button
                id="sln-step-submit-complete" value="next" class="hidden">
            <?php esc_html_e('Complete', 'salon-booking-system') ?>
        </button>
        <?php
        }
        $nextBtn = ob_get_clean();

        ob_start();
        if(!empty($paymentMethod) && $paymentMethod && !empty($payLater) && $payLater):
        ?>
            <a href="<?php echo esc_url($laterUrl); ?>" class="sln-btn sln-btn--fullwidth sln-btn--borderonly sln-btn--medium"
            <?php if($ajaxEnabled): ?>
                data-salon-data="<?php echo esc_attr($ajaxData. '&mode=later'); ?>" data-salon-toggle="direct"
            <?php endif ?>>
                <?php esc_html_e('Pay later', 'salon-booking-system'); ?>
            </a>
        <?php elseif(($backUrl && $currentNum > 1)): ?>
            <a class="sln-btn sln-btn--fullwidth sln-btn--borderonly sln-btn--medium"
                <?php if($ajaxEnabled): ?>
                    data-salon-data="<?php echo esc_attr("sln_step_page=".$salon->getPrevStep()) ?>" data-salon-toggle="direct"
                <?php endif?>
                href="<?php echo esc_url($backUrl) ?> ">
                <svg class="sln-v2-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6"/></svg>
                <span class="sln-v2-sr"><?php esc_html_e('Back', 'salon-booking-system') ?></span>
                <span id="start-over" class="hidden"><?php echo esc_html__('Start over', 'salon-booking-system'); ?></span>
            </a> 
        <?php
        endif;
        $backBtn = ob_get_clean();

        // Deposit caption shown directly UNDER the pay button. It must live OUTSIDE the .sln-btn
        // wrapper: that wrapper absolutely-positions its inner button/anchor to fill it, so any
        // caption placed inside would be overlaid on top of the button label. The percentage is
        // derived from the raw amounts so it is correct whether the deposit is configured as a
        // percentage or a fixed amount. Skipped for the remaining-balance top-up.
        // Paystack renders its own deposit caption from within the add-on (so it works on sites
        // running an older main plugin), so skip it here to avoid a duplicate note.
        $captionMethodKey = (!empty($paymentMethod) && $paymentMethod && method_exists($paymentMethod, 'getMethodKey'))
            ? $paymentMethod->getMethodKey()
            : '';
        $depositCaption = '';
        if (!empty($paymentMethod) && $paymentMethod && empty($payRemainingAmount) && $captionMethodKey !== 'paystack') {
            $rawTotal   = (float) $bb->getAmount();
            $rawDeposit = (float) $bb->getDeposit();
            if ($rawDeposit > 0 && $rawTotal > 0) {
                $depositPercent = (int) round(($rawDeposit / $rawTotal) * 100);
                $depositCaption = $depositPercent > 0
                    ? sprintf(__('As %d%% upfront deposit', 'salon-booking-system'), $depositPercent)
                    : __('Upfront deposit', 'salon-booking-system');
            }
        }
        ob_start();
        if (!empty($depositCaption)) : ?>
            <div class="sln-deposit-note"><?php echo esc_html($depositCaption); ?></div>
        <?php endif;
        $depositCaptionHtml = ob_get_clean();
        ?>
            <?php if (!empty($backBtn) && trim($backBtn) !== ''): ?>
                <div class="sln-btn--prevstep"><?php echo $backBtn ?></div>
            <?php endif ?>
            <?php if ($step->isNeedTotal()) { ?>
                <div class="sln-total">
                    <span class="sln-total-label"><?php esc_html_e('Subtotal', 'salon-booking-system') ?></span>
                    <span class="sln-total-price" id="services-total"
                        data-symbol-left="<?php echo esc_attr($symbolLeft) ?>"
                        data-symbol-right="<?php echo esc_attr($symbolRight) ?>"
                        data-symbol-decimal="<?php echo esc_attr($decimalSeparator) ?>"
                        data-symbol-thousand="<?php echo esc_attr($thousandSeparator) ?>">
                        <?php echo esc_html($plugin->format()->money(0, false)) ?>
                    </span>
                </div>
            <?php } else { ?>
                <div class="sln-v2-bar__spacer"></div>
            <?php } ?>
            <div class="sln-box--formactions sln-box--formactions--<?php echo esc_attr($current); ?> form-actions">
                <div class="sln-btn sln-btn--emphasis sln-btn--medium sln-btn--fullwidth sln-btn--nextstep">
                    <?php echo $nextBtn ?>
                </div>
                <?php echo $depositCaptionHtml ?>
            </div>
        </div>
    </div>
</div>
