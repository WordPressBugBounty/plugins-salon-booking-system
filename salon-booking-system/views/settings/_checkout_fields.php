<?php
/**
 * Checkout form fields in admin UI v2: one line per field, the options in an
 * editor under the line, and a preview of the form.
 * Behaviour: js/admin/checkout-fields.js. Look: scss/admin-v2/components/_checkout-fields.scss.
 *
 * The inputs keep the names and values of the classic table (tab_checkout.php):
 * the order of the rows in the form is the order that is saved.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$sln_fields = SLN_Enum_CheckoutFields::all();
?>
<div id="sln-checkout_form_fields" class="sln-box sln-box--main sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Checkout form fields', 'salon-booking-system'); ?>
		<span class="block"><?php esc_html_e('What your customers fill in to book. Open a field to change it, or drag it to change the order.', 'salon-booking-system'); ?></span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
		<div class="sbs-cfields">
			<div class="sbs-cfields__cols">
				<div class="sbs-cfields__main">
					<div class="sbs-cfields__list">
						<?php
						foreach ($sln_fields as $key => $field) {
							include __DIR__ . '/_checkout_field_row.php';
						}
						?>
					</div>
					<div class="sbs-cfields__removed" role="status" hidden>
						<span data-removed-text></span>
						<button type="button" class="sbs-rule__link" data-undo><?php esc_html_e('Undo', 'salon-booking-system'); ?></button>
					</div>
					<button type="button" class="sln-btn sln-btn--main--tonal sbs-cfields__add" data-add>
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
						<?php esc_html_e('Add field', 'salon-booking-system'); ?>
					</button>
					<?php // Not a setting: lets the save bar see that the order changed. ?>
					<input type="hidden" name="sbs_checkout_fields_order" value="" data-order>
					<p class="screen-reader-text" role="status" data-live></p>
				</div>
				<aside class="sbs-cfields__preview" aria-labelledby="sbs-cfields-preview-title">
					<h3 class="sbs-sub__title" id="sbs-cfields-preview-title"><?php esc_html_e('Preview', 'salon-booking-system'); ?></h3>
					<p class="sbs-set__help"><?php esc_html_e('Simplified, with your unsaved changes. On phones every field is full width.', 'salon-booking-system'); ?></p>
					<div class="sbs-cfields__form" data-preview></div>
					<p class="sbs-set__help" data-hidden-list hidden></p>
				</aside>
			</div>
			<template data-new-field>
				<?php
				$key = 'sbsnew';
				$field = new SLN_CheckoutField(array_merge(SLN_Enum_CheckoutFields::$default_atts, array('key' => $key)));
				include __DIR__ . '/_checkout_field_row.php';
				?>
			</template>
		</div>
	</div>
</div>
