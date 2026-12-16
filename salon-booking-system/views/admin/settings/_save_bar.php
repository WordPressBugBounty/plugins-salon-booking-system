<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Admin UI v2: save bar. Hidden until a field changes
 * (js/admin/settings-shell.js); Save clicks the tab's own submit button,
 * so the request is the same as with the legacy layout.
 */
?>
<div class="sbs-save-bar" role="region" aria-label="<?php esc_attr_e('Unsaved changes', 'salon-booking-system'); ?>" hidden>
	<span class="sbs-save-bar__dot" aria-hidden="true"></span>
	<span class="sbs-save-bar__text" aria-live="polite"></span>
	<button type="button" class="sbs-save-bar__discard"><?php esc_html_e('Discard', 'salon-booking-system'); ?></button>
	<button type="button" class="sbs-save-bar__save"><?php esc_html_e('Save changes', 'salon-booking-system'); ?></button>
</div>
