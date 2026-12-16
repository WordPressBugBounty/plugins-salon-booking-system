<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * @var $plugin SLN_Plugin
 */
$mode = $plugin->getSettings()->get('availability_mode');
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	$sln_mode = $plugin->getSettings()->getAvailabilityMode();
	$sln_modes = array(
		'basic'    => array(__('Basic', 'salon-booking-system'), __('A booking takes only its start time. Its length is not counted, so two bookings can overlap.', 'salon-booking-system')),
		'advanced' => array(__('Advanced', 'salon-booking-system'), __('A booking takes its whole length, from start to end.', 'salon-booking-system')),
		'highend'  => array(__('High end', 'salon-booking-system'), __('Looks at each service of a booking on its own, with its length, its order and its break.', 'salon-booking-system')),
	);
	// Saving another mode sets every break to zero (SLN_Admin_SettingTabs_BookingTab::postProcess()).
	$sln_breaks = 0;
	if ($sln_mode === 'highend') {
		foreach ($plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE)->getAll() as $sln_service) {
			$sln_breaks += SLN_Func::getMinutesFromDuration($sln_service->getBreakDuration()) > 0 ? 1 : 0;
		}
	}
	SLN_Admin_SettingsSection::open('sln-availability_mode', __('Availability mode', 'salon-booking-system'), __('How the plugin decides if a time is still free.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set" data-mode="<?php echo esc_attr($sln_mode); ?>">
	<fieldset class="sbs-choice">
		<legend><?php esc_html_e('When is a time taken?', 'salon-booking-system'); ?></legend>
		<?php foreach (SLN_Enum_AvailabilityModeProvider::toArray() as $sln_key => $sln_label) :
			$sln_id = SLN_Form::makeID("salon_settings[availability_mode][$sln_key]");
			$sln_text = isset($sln_modes[$sln_key]) ? $sln_modes[$sln_key] : array($sln_label, '');
			?>
		<div class="sbs-choice__item">
			<input type="radio" name="salon_settings[availability_mode]" id="<?php echo esc_attr($sln_id); ?>" value="<?php echo esc_attr($sln_key); ?>"<?php checked($sln_mode, $sln_key); ?> aria-describedby="<?php echo esc_attr($sln_id); ?>_help">
			<label for="<?php echo esc_attr($sln_id); ?>">
				<strong><?php echo esc_html($sln_text[0]); ?></strong>
				<span id="<?php echo esc_attr($sln_id); ?>_help"><?php echo esc_html($sln_text[1]); ?></span>
			</label>
		</div>
		<?php endforeach; ?>
	</fieldset>
	<div aria-live="polite">
		<p class="sbs-sms__note" data-mode-note="highend" hidden><?php esc_html_e('Save to see the High end options: they appear in a new section below, “Nesting logic options”.', 'salon-booking-system'); ?></p>
		<?php if ($sln_breaks) : ?>
		<p class="sbs-sms__note is-warning" data-mode-note="leave" hidden><?php
			/* translators: %d: number of services */
			echo esc_html(sprintf(_n('%d service has a break. If you save this mode, the break is deleted and you can’t get it back.', '%d services have a break. If you save this mode, the breaks are deleted and you can’t get them back.', $sln_breaks, 'salon-booking-system'), $sln_breaks));
		?></p>
		<?php endif; ?>
	</div>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-availability_mode" class="sln-box sln-box--main sln-box--haspanel">
<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Availability mode', 'salon-booking-system');?> <span><?php esc_html_e('Select your favourite booking system mode.', 'salon-booking-system')?></span></h2>
<div class="collapse sln-box__panelcollapse">
<div class="row">
    <div class="col-xs-12 col-sm-8">
        <div class="sln-radiobox">
            <?php $field = "salon_settings[availability_mode]";?>
            <?php echo SLN_Form::fieldRadioboxGroup(
	$field,
	SLN_Enum_AvailabilityModeProvider::toArray(),
	$mode,
	array(),
	true
)

?>
        </div>
    </div>
    <div class="col-xs-12 col-sm-4 form-group sln-box-maininfo">
        <p class="sln-box-info"><?php esc_html_e('Choose which kind of booking algorithm want to use for your salon according to your specific booking needs.', 'salon-booking-system');?></p>
    </div>
</div>
</div>
</div>
