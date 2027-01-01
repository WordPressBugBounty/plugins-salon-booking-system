<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// New booking form design: one segment per step, filled up to the current one.
// The "Step n of N" text is in the header (views/v2/shortcode/salon.php).
/** @var SLN_Shortcode_Salon|object $salon (Packages passes its own shortcode) */
list($slnNum, $slnTotal) = SLN_Helper_BookingFormV2::stepPosition($salon);
?>
<div class="sln-progbar__wrapper sln-v2-progress" aria-hidden="true" style="--sln-v2-steps: <?php echo (int) max(1, $slnTotal) ?>">
    <?php for ($i = 1; $i <= $slnTotal; $i++): ?>
        <span class="sln-v2-progress__seg<?php echo $i <= $slnNum ? ' is-done' : '' ?><?php echo $i === $slnNum ? ' is-current' : '' ?>"></span>
    <?php endfor; ?>
</div>
