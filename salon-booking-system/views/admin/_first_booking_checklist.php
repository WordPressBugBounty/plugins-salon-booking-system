<?php
/**
 * @var array<int, array<string, mixed>> $steps
 * @var int                              $done
 * @var string                           $nonce
 * @var bool                             $booked
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="sln-fbc" id="sln-first-booking-checklist" role="region" aria-labelledby="sln-fbc-title">
    <button type="button" class="sln-fbc__close" data-sln-fbc="dismiss" aria-label="<?php esc_attr_e('Hide this checklist', 'salon-booking-system'); ?>">&times;</button>
    <div class="sln-fbc__head">
        <h2 class="sln-fbc__title" id="sln-fbc-title"><?php
            echo $booked
                ? esc_html__('Your booking form works. Now finish your setup', 'salon-booking-system')
                : esc_html__('3 steps to your first booking', 'salon-booking-system');
        ?></h2>
        <span class="sln-fbc__count">
            <?php
            /* translators: 1: steps completed, 2: total steps */
            echo esc_html(sprintf(__('%1$d of %2$d done', 'salon-booking-system'), $done, count($steps)));
            ?>
        </span>
    </div>
    <ol class="sln-fbc__steps">
        <?php foreach ($steps as $i => $step) : ?>
            <li class="sln-fbc__step<?php echo !empty($step['done']) ? ' is-done' : ''; ?>">
                <span class="sln-fbc__mark" aria-hidden="true"><?php echo !empty($step['done']) ? '&#10003;' : esc_html((string) ($i + 1)); ?></span>
                <div class="sln-fbc__body">
                    <strong class="sln-fbc__step-title">
                        <?php echo esc_html($step['title']); ?>
                        <?php if (!empty($step['done'])) : ?><span class="screen-reader-text"><?php esc_html_e('(done)', 'salon-booking-system'); ?></span><?php endif; ?>
                    </strong>
                    <p class="sln-fbc__text"><?php echo esc_html($step['text']); ?></p>
                    <?php if (empty($step['done']) && !empty($step['url'])) : ?>
                        <p class="sln-fbc__actions">
                            <a class="sln-fbc__btn" href="<?php echo esc_url($step['url']); ?>"<?php echo !empty($step['blank']) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html($step['cta']); ?></a>
                            <?php if (!empty($step['confirm'])) : ?>
                                <button type="button" class="sln-fbc__link" data-sln-fbc="keep_hours"><?php echo esc_html($step['confirm']); ?></button>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<script>
(function () {
    var box = document.getElementById('sln-first-booking-checklist');
    if (!box) { return; }
    box.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-sln-fbc]');
        if (!btn) { return; }
        var mode = btn.getAttribute('data-sln-fbc');
        btn.disabled = true;
        var body = new URLSearchParams({ action: 'sln_first_booking_checklist', mode: mode, security: <?php echo wp_json_encode($nonce); ?> });
        fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function () {
                if (mode === 'dismiss') { box.parentNode.removeChild(box); } else { window.location.reload(); }
            })
            .catch(function () { btn.disabled = false; });
    });
})();
</script>
