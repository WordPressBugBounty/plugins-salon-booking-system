<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * New booking form design: one line under the service name with duration and
 * price, and a small tag that explains services that work differently:
 * - price set per assistant ("from" price);
 * - variable duration (the counter books 1, 2, 3… units back to back);
 * - quantity (the counter books the service for several people in a row).
 * Included from the classic service item views only when the new design is on.
 * The classic price and duration headings stay in the markup (hidden by CSS),
 * because salon.js and add-ons read them.
 *
 * @var SLN_Plugin                  $plugin
 * @var SLN_Wrapper_Booking_Builder $bb
 * @var SLN_Wrapper_Service         $service
 * @var bool                        $showPrices
 */

if (!function_exists('sln_v2_human_duration')) {
    /**
     * 90 → "1 h 30 min", 60 → "1 h", 20 → "20 min".
     */
    function sln_v2_human_duration($minutes)
    {
        $minutes = (int) $minutes;
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        $parts = array();
        if ($h) {
            /* translators: %d: number of hours */
            $parts[] = sprintf(__('%d h', 'salon-booking-system'), $h);
        }
        if ($m || !$h) {
            /* translators: %d: number of minutes */
            $parts[] = sprintf(__('%d min', 'salon-booking-system'), $m);
        }
        return implode(' ', $parts);
    }
}

$slnV2ShowDur  = !$plugin->getSettings()->get('hide_service_duration');
$slnV2UnitMin  = SLN_Func::getMinutesFromDuration($service->getDuration()->format('H:i'));
$slnV2TotalMin = SLN_Func::getMinutesFromDuration($service->getTotalDuration()->format('H:i'));
$slnV2Price    = (float) $service->getPrice();
$slnV2Money    = function ($v) use ($plugin) { return wp_strip_all_tags($plugin->format()->moneyFormatted($v)); };
$slnV2VarPrice = $service->getVariablePriceEnabled();
$slnV2VarDur   = $service->isVariableDuration();
$slnV2Qty      = !$slnV2VarDur && $service->isQuantityEnabled();
$slnV2Count    = $bb->hasService($service) ? max(1, (int) $bb->getCountService($service->getId())) : 0;

// one text per counter value, so the line follows the counter without formatting in JS
$slnV2Texts = array();
if ($slnV2VarDur) {
    $slnV2Max = max(1, (int) $service->getMaxVariableDuration());
    for ($n = 1; $n <= min($slnV2Max, 60); $n++) {
        $parts = array();
        if ($slnV2ShowDur && $slnV2UnitMin) {
            $parts[] = $n > 1
                ? $n . ' × ' . sln_v2_human_duration($slnV2UnitMin) . ' = ' . sln_v2_human_duration($slnV2UnitMin * $n)
                : sln_v2_human_duration($slnV2UnitMin);
        }
        if ($showPrices) {
            $parts[] = $slnV2Money($slnV2Price * $n);
        }
        $slnV2Texts[$n] = implode(' · ', $parts);
    }
}

$slnV2Line = array();
if ($slnV2VarDur) {
    $slnV2Line = array($slnV2Texts[max(1, $slnV2Count)] ?? '');
} else {
    if ($slnV2ShowDur && $slnV2UnitMin) {
        $slnV2Line[] = $slnV2Qty
            /* translators: %s: duration such as "20 min" */
            ? sprintf(__('%s per person', 'salon-booking-system'), sln_v2_human_duration($slnV2UnitMin))
            : sln_v2_human_duration($slnV2TotalMin);
    }
    if ($showPrices) {
        $slnV2Line[] = $slnV2VarPrice
            /* translators: %s: lowest price */
            ? sprintf(__('from %s', 'salon-booking-system'), $slnV2Money($slnV2Price))
            : $slnV2Money($slnV2Price);
    }
}
$slnV2Line = implode(' · ', array_filter($slnV2Line, 'strlen'));
?>
<?php if ($slnV2Line !== ''): ?>
<p class="sln-v2-svc__meta"<?php echo $slnV2Texts ? " data-sln-v2-texts='" . esc_attr(wp_json_encode($slnV2Texts)) . "'" : ''; ?>><?php echo esc_html($slnV2Line) ?></p>
<?php endif; ?>
<?php if ($slnV2VarPrice && $showPrices): ?>
<span class="sln-v2-svc__tag"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 19c0-3 2.7-5 6-5M15 13h6M15 17h6"/></svg><?php esc_html_e('Price depends on the assistant', 'salon-booking-system') ?></span>
<?php elseif ($slnV2VarDur): ?>
<span class="sln-v2-svc__tag"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg><?php esc_html_e('Choose the duration', 'salon-booking-system') ?></span>
<?php elseif ($slnV2Qty): ?>
<span class="sln-v2-svc__tag"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg><?php esc_html_e('Several people in a row', 'salon-booking-system') ?></span>
<?php endif; ?>
