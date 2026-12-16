<?php
/**
 * Booking form size and colors in admin UI v2.
 * Behaviour: js/admin/booking-form-style.js. Look: scss/admin-v2/components/_booking-form-style.scss.
 *
 * Same option names and values as the classic sections (tab_style.php). Only
 * the three main colors are sent: SLN_Helper_CustomColorsCss::getPalette()
 * works out the lighter shades on save.
 *
 * @var SLN_Admin_SettingTabs_StyleTab $this
 * @var SLN_Enum_ShortcodeStyle        $enum
 * @var string                         $curr
 * @var array                          $colors
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$sln_sizes = array(
	'small' => __('One column. For sidebars and narrow columns.', 'salon-booking-system'),
	'medium' => __('One column, with contact details side by side. Fits most pages.', 'salon-booking-system'),
	'large' => __('On computers, the buttons sit beside the form. For full-width pages.', 'salon-booking-system'),
);
$sln_colors = array(
	'main' => array(
		__('Main color', 'salon-booking-system'),
		__('Titles, buttons, icons and the selected date.', 'salon-booking-system'),
		__('Pick the main color', 'salon-booking-system'),
	),
	'text' => array(
		__('Text color', 'salon-booking-system'),
		__('Descriptions, details and the other texts.', 'salon-booking-system'),
		__('Pick the text color', 'salon-booking-system'),
	),
	'background' => array(
		__('Background color', 'salon-booking-system'),
		__('Behind the form. Also the text on buttons.', 'salon-booking-system'),
		__('Pick the background color', 'salon-booking-system'),
	),
);
$sln_own = (bool) $this->settings->get('style_colors_enabled');
$sln_palette = SLN_Helper_CustomColorsCss::getPalette($colors);
$sln_standard = SLN_Helper_CustomColorsCss::getDefaults();
$sln_hex = function ($color) {
	$c = SLN_Helper_CustomColorsCss::parse($color);

	return sprintf('#%02X%02X%02X', $c[0], $c[1], $c[2]);
};
?>
<div id="sln-booking_form_layout" class="sln-box sln-box--main sln-box--haspanel sln-box--haspanel--open">
	<h2 class="sln-box-title sln-box__paneltitle sln-box__paneltitle--open"><?php esc_html_e('Booking form size', 'salon-booking-system'); ?>
		<span class="block"><?php esc_html_e('Choose the size that fits the space on your page. On phones every size uses one column.', 'salon-booking-system'); ?></span>
	</h2>
	<div class="collapse in sln-box__panelcollapse">
		<div class="sbs-fstyle">
			<div class="sbs-fstyle__sizes" role="radiogroup" aria-label="<?php esc_attr_e('Booking form size', 'salon-booking-system'); ?>">
				<?php foreach ($enum->toArray() as $key => $label): $sln_id = 'style_shortcode_' . $key; ?>
				<div class="sbs-fsize sbs-fsize--<?php echo esc_attr($key); ?>">
					<span class="sbs-fsize__pic" aria-hidden="true"><span class="sbs-fsize__form"><i class="is-title"></i><i></i><i></i><i></i><i class="is-button"></i></span></span>
					<div class="sbs-fsize__name">
						<input type="radio" name="salon_settings[style_shortcode]" value="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($sln_id); ?>" aria-describedby="<?php echo esc_attr($sln_id); ?>_help"<?php checked($curr, $key); ?>>
						<label for="<?php echo esc_attr($sln_id); ?>"><?php echo esc_html($label); ?></label>
						<?php /* translators: %d: width in pixels */ ?>
						<span class="sbs-fsize__width"><?php echo esc_html(sprintf(__('up to %dpx', 'salon-booking-system'), $enum->getSize($key))); ?></span>
					</div>
					<p class="sbs-set__help" id="<?php echo esc_attr($sln_id); ?>_help"><?php echo esc_html(isset($sln_sizes[$key]) ? $sln_sizes[$key] : $enum->getDescription($key)); ?></p>
				</div>
				<?php endforeach; ?>
			</div>
			<p class="sbs-set__help sbs-fstyle__tip"><?php esc_html_e('A single page can use another size: add it to the shortcode, for example', 'salon-booking-system'); ?> <code>[salon style="large"]</code></p>
		</div>
	</div>
</div>

<div id="sln-custom_colors" class="sln-box sln-box--main sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Booking form colors', 'salon-booking-system'); ?>
		<span class="block"><?php esc_html_e('Match the booking form to your website.', 'salon-booking-system'); ?></span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
		<div class="sbs-fstyle" data-colors>
			<input type="hidden" name="salon_settings[style_colors_enabled]" value="0">
			<?php
			SLN_Admin_EntityForm::toggle(array(
				'name' => 'salon_settings[style_colors_enabled]',
				'on' => $sln_own,
				'label' => __('Use my own colors', 'salon-booking-system'),
				'help' => __('Used on the booking form, the My Account page and the weekly schedule.', 'salon-booking-system'),
				'was' => __('Custom colors', 'salon-booking-system'),
				'attrs' => array('data-own' => '1'),
			));
			?>
			<div class="sbs-fstyle__cols">
				<div class="sbs-fstyle__main">
					<?php // Hidden while the switch is off, but still sent: the colors are kept. ?>
					<div data-fields<?php echo $sln_own ? '' : ' hidden'; ?>>
						<?php foreach ($sln_colors as $key => $texts):
							$sln_value = $sln_palette[$key . '-a'];
							$sln_rgb = SLN_Helper_CustomColorsCss::parse($sln_value);
							$sln_id = 'style_color_' . $key;
						?>
						<div class="sbs-fcolor" data-color="<?php echo esc_attr($key); ?>" data-standard="<?php echo esc_attr($sln_hex($sln_standard[$key])); ?>">
							<label for="<?php echo esc_attr($sln_id); ?>"><?php echo esc_html($texts[0]); ?></label>
							<p class="sbs-set__help" id="<?php echo esc_attr($sln_id); ?>_help"><?php echo esc_html($texts[1]); ?></p>
							<div class="sbs-fcolor__field">
								<input type="color" value="<?php echo esc_attr(strtolower($sln_hex($sln_value))); ?>" aria-label="<?php echo esc_attr($texts[2]); ?>" data-pick>
								<input type="text" name="salon_settings[style_colors][<?php echo esc_attr($key); ?>-a]" id="<?php echo esc_attr($sln_id); ?>" value="<?php echo esc_attr($sln_rgb[3] < 1 ? $sln_value : $sln_hex($sln_value)); ?>" spellcheck="false" autocomplete="off" aria-describedby="<?php echo esc_attr($sln_id); ?>_help <?php echo esc_attr($sln_id); ?>_error" data-code>
							</div>
							<p class="sbs-fcolor__error" id="<?php echo esc_attr($sln_id); ?>_error" role="alert" data-error hidden><?php esc_html_e('Enter a color like #0277BD.', 'salon-booking-system'); ?></p>
							<p class="sbs-set__note is-change" role="status" data-warning hidden></p>
						</div>
						<?php endforeach; ?>
						<p class="sbs-set__help sbs-fstyle__tip"><?php esc_html_e('For a see-through color, type its code with the opacity at the end, for example', 'salon-booking-system'); ?> <code>rgba(255,255,255,0.5)</code></p>
						<button type="button" class="sbs-rule__link sbs-fstyle__reset" data-reset><?php esc_html_e('Use the standard colors', 'salon-booking-system'); ?></button>
					</div>
					<p class="sbs-set__note" data-off<?php echo $sln_own ? ' hidden' : ''; ?>><?php esc_html_e('The form uses the standard colors. Your own colors are kept for when you switch this on again.', 'salon-booking-system'); ?></p>
				</div>
				<aside class="sbs-fstyle__preview" aria-labelledby="sbs-fstyle-preview-title">
					<h3 class="sbs-sub__title" id="sbs-fstyle-preview-title"><?php esc_html_e('Preview', 'salon-booking-system'); ?></h3>
					<p class="sbs-set__help" data-preview-help></p>
					<div class="sbs-fprev" data-preview>
						<div class="sbs-fprev__title"><?php esc_html_e('Book an appointment', 'salon-booking-system'); ?></div>
						<div class="sbs-fprev__text"><?php esc_html_e('What do you need?', 'salon-booking-system'); ?></div>
						<div class="sbs-fprev__service">
							<span><b><?php esc_html_e('Haircut', 'salon-booking-system'); ?></b><?php esc_html_e('45 min', 'salon-booking-system'); ?></span>
							<span class="sbs-fprev__box"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>
						</div>
						<div class="sbs-fprev__service">
							<span><b><?php esc_html_e('Blow dry', 'salon-booking-system'); ?></b><?php esc_html_e('30 min', 'salon-booking-system'); ?></span>
							<span class="sbs-fprev__box"></span>
						</div>
						<div class="sbs-fprev__days"><span>12</span><span>13</span><span class="is-selected">14</span><span>15</span><span>16</span></div>
						<div class="sbs-fprev__button"><?php esc_html_e('Next step', 'salon-booking-system'); ?></div>
					</div>
				</aside>
			</div>
		</div>
	</div>
</div>
