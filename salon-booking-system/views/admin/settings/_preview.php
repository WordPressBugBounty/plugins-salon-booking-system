<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Admin UI v2: the preview of a settings page as a widget that starts
 * closed, so the form has the whole width. js/admin/settings-shell.js
 * (initPreview) opens and closes it.
 *
 * @var string $panelView panel view name (_rail_general, _rail_booking or an add-on's)
 * @var array  $panelData variables for that view
 * @var SLN_Plugin $plugin
 */
?>
<div class="sbs-preview">
	<button type="button" class="sbs-preview__toggle" aria-expanded="false" aria-controls="sbs-preview-panel">
		<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
		<span class="sbs-preview__show"><?php esc_html_e('Preview', 'salon-booking-system'); ?></span>
		<span class="sbs-preview__hide"><?php esc_html_e('Hide preview', 'salon-booking-system'); ?></span>
	</button>
	<div class="sbs-preview__panel" id="sbs-preview-panel" hidden>
		<?php echo $plugin->loadView($panelView, $panelData); ?>
	</div>
</div>
