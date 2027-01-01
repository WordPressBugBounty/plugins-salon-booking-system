<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * New booking form design: the assistant step when nobody can be chosen.
 * Included from views/shortcode/_attendants.php in place of the yellow alert.
 * Two cases:
 * - no assistant does all the chosen services ($hasAttendants false);
 * - some do, but none is free at the chosen time (hidden by "hide invalid assistants").
 * A text set with the sln.template.shortcode.attendant.emptyAttendantsList
 * filter still wins, as in the classic view.
 *
 * @var SLN_Plugin                  $plugin
 * @var SLN_Wrapper_Service[]       $services
 * @var bool                        $hasAttendants
 */
$slnV2Default = __('No assistants available for the selected time/slot - please choose another one', 'salon-booking-system');
$slnV2Custom  = apply_filters('sln.template.shortcode.attendant.emptyAttendantsList', $slnV2Default);
$slnV2Names   = array();
foreach ($services as $slnV2Service) {
    $slnV2Names[] = '<strong>' . esc_html($slnV2Service->getName()) . '</strong>';
}

if ($slnV2Custom !== $slnV2Default) {
    $slnV2Title = __('No assistant available', 'salon-booking-system');
    $slnV2Text  = wp_kses_post($slnV2Custom);
} elseif (!$hasAttendants && count($slnV2Names) > 1) {
    $slnV2Title = __('Nobody can do these services together', 'salon-booking-system');
    $slnV2Last  = array_pop($slnV2Names);
    $slnV2Text  = sprintf(
        /* translators: 1: list of service names, 2: last service name */
        esc_html__('%1$s and %2$s have no assistant in common. Remove a service or book them separately.', 'salon-booking-system'),
        implode(', ', $slnV2Names),
        $slnV2Last
    );
} elseif (!$hasAttendants) {
    $slnV2Title = __('No assistant offers this service', 'salon-booking-system');
    $slnV2Text  = sprintf(
        /* translators: %s: service name */
        esc_html__('Nobody can book %s online at the moment. Choose another service.', 'salon-booking-system'),
        implode('', $slnV2Names)
    );
} else {
    $slnV2Title = __('No assistant is free at that time', 'salon-booking-system');
    $slnV2Text  = esc_html__('Everyone who offers these services is busy. Change the services, or go back and choose another day or time.', 'salon-booking-system');
}

$slnV2BookPage = (int) $plugin->getSettings()->getPayPageId();
$slnV2Back     = add_query_arg(array('sln_step_page' => 'services'), $slnV2BookPage ? get_permalink($slnV2BookPage) : home_url('/'));
?>
<div class="sln-v2-empty" role="status">
    <span class="sln-v2-empty__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6M4 4l16 16"/></svg></span>
    <p class="sln-v2-empty__title"><?php echo esc_html($slnV2Title) ?></p>
    <p class="sln-v2-empty__text"><?php echo wp_kses_post($slnV2Text) ?></p>
    <a class="sln-btn sln-btn--borderonly sln-v2-empty__action"
        <?php if ($plugin->getSettings()->isAjaxEnabled()): ?>data-salon-data="sln_step_page=services" data-salon-toggle="direct"<?php endif; ?>
        href="<?php echo esc_url($slnV2Back) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        <?php esc_html_e('Change the services', 'salon-booking-system') ?>
    </a>
</div>
