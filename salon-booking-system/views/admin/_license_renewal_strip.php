<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * @var string $kind       expired|expiring|payment_failed
 * @var string $title
 * @var string $text
 * @var string $renew_url
 * @var string $button_label
 * @var string $snooze_url
 */
?>
<div class="notice sln-license-strip sln-license-strip--<?php echo esc_attr($kind); ?>" role="status">
    <div class="sln-license-strip__body">
        <strong class="sln-license-strip__title"><?php echo esc_html($title); ?></strong>
        <span class="sln-license-strip__text"><?php echo esc_html($text); ?></span>
    </div>
    <div class="sln-license-strip__actions">
        <a class="sln-license-strip__btn" href="<?php echo esc_url($renew_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($button_label); ?></a>
        <a class="sln-license-strip__later" href="<?php echo esc_url($snooze_url); ?>"><?php esc_html_e('Remind me in 7 days', 'salon-booking-system'); ?></a>
    </div>
</div>
<style>
.sln-license-strip{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:12px 16px;border-left-width:4px;border-left-color:#2171B1;background:#fff}
.sln-license-strip--expired,.sln-license-strip--payment_failed{border-left-color:#C42F30}
.sln-license-strip__body{display:flex;flex-direction:column;gap:2px;flex:1 1 360px}
.sln-license-strip__title{font-size:14px;color:#1d2327}
.sln-license-strip__text{color:#50575e}
.sln-license-strip__actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.sln-license-strip a.sln-license-strip__btn{display:inline-block;background:#2171B1;color:#fff!important;border-radius:4px;padding:8px 16px;font-weight:600;text-decoration:none!important}
.sln-license-strip a.sln-license-strip__btn:hover,.sln-license-strip a.sln-license-strip__btn:focus{background:#1a5b8f;color:#fff!important}
.sln-license-strip a.sln-license-strip__later{color:#50575e;font-size:12px}
</style>
