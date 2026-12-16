<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Bot protection and limit on booking attempts in admin UI v2.
 * Script: js/admin/connection-settings.js.
 *
 * Field names and stored values are the ones of the classic design
 * (_tab_general_bot_protection.php).
 *
 * @var $this SLN_Admin_SettingTabs_GeneralTab
 */
$sln_s = $this->settings;

SLN_Admin_SettingsSection::open(
	'sln-bot_protection',
	__('Bot Protection', 'salon-booking-system'),
	__('Google reCAPTCHA checks in the background if a booking comes from a person.', 'salon-booking-system')
);
?>
<div class="sbs-sms sbs-conn" data-captcha>
	<?php SLN_Admin_SettingsSection::status(false, '', ''); ?>
	<div class="sbs-sms__sets">
		<?php
		SLN_Admin_SettingsSection::set('recaptcha_enabled', $this->getOpt('recaptcha_enabled', '0'), array(
			'label' => __('Check bookings with reCAPTCHA', 'salon-booking-system'),
			'help' => __('Customers don’t have to solve puzzles.', 'salon-booking-system'),
			'was' => 'Enable reCAPTCHA Protection',
		));
		?>
	</div>
	<?php // SLN_Action_Ajax_SalonStep only logs a failed check; the REST API refuses the booking. ?>
	<p class="sbs-sms__note"><?php esc_html_e('Suspicious bookings sent through the API are refused. On your booking form they are only noted in the log, and the booking goes through.', 'salon-booking-system'); ?></p>

	<section class="sbs-sms__part" aria-labelledby="sbs-captcha-keys">
		<h3 class="sbs-sub__title" id="sbs-captcha-keys"><?php esc_html_e('Your keys', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php
			printf(
				/* translators: %s: link to the reCAPTCHA website */
				esc_html__('%s and choose “Score based (v3)”. They are free.', 'salon-booking-system'),
				'<a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">' . esc_html__('Get your keys from Google', 'salon-booking-system') . '</a>'
			);
		?></p>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::text('recaptcha_site_key', $sln_s->get('recaptcha_site_key'), array(
				'label' => __('Site key', 'salon-booking-system'),
				'attrs' => array('autocomplete' => 'off', 'spellcheck' => 'false'),
			));
			SLN_Admin_SettingsSection::secret('recaptcha_secret_key', $sln_s->get('recaptcha_secret_key'), array(
				'label' => __('Secret key', 'salon-booking-system'),
			));
			?>
		</div>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-captcha-strict">
		<h3 class="sbs-sub__title" id="sbs-captcha-strict"><?php esc_html_e('How strict it is', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('Google gives each booking a score from 0 (a bot) to 1 (a person).', 'salon-booking-system'); ?></p>
		<?php
		SLN_Admin_SettingsSection::text('recaptcha_score_threshold', $this->getOpt('recaptcha_score_threshold', '0.5'), array(
			'label' => __('Lowest accepted score', 'salon-booking-system'),
			'help' => __('0.5 suits most salons. A higher score is stricter. Was “Score Threshold”.', 'salon-booking-system'),
			'class' => 'sbs-sms__field sbs-conn__short',
			'type' => 'number',
			'attrs' => array('step' => '0.1', 'min' => '0', 'max' => '1', 'aria-describedby' => 'salon_settings_recaptcha_score_threshold_help'),
		));
		?>
		<div class="sbs-sms__sets">
			<?php
			SLN_Admin_SettingsSection::set('recaptcha_fail_open', $sln_s->get('recaptcha_fail_open'), array(
				'label' => __('Accept bookings that can’t be checked', 'salon-booking-system'),
				'help' => __('For example when Google doesn’t answer. Some bots skip the check on purpose, so it is safer to leave this off.', 'salon-booking-system'),
				'was' => 'Allow bookings if reCAPTCHA service is unavailable',
			));
			?>
		</div>
	</section>
</div>
<?php
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open(
	'sln-rate_limiting',
	__('Booking attempts limit', 'salon-booking-system'),
	__('Stops someone from sending many bookings in a row. Was “Rate Limiting”.', 'salon-booking-system')
);
?>
<div class="sbs-sms sbs-conn">
	<div class="sbs-sms__sets is-first">
		<?php
		SLN_Admin_SettingsSection::set('rate_limit_enabled', $this->getOpt('rate_limit_enabled', '1'), array(
			'label' => __('Limit booking attempts', 'salon-booking-system'),
			/* translators: 1: number of attempts, 2: number of minutes */
			'help' => sprintf(__('After %1$d attempts from the same internet connection, the next one has to wait %2$d minutes. You and your team are never limited. Recommended.', 'salon-booking-system'), SLN_Helper_RateLimiter::MAX_ATTEMPTS, SLN_Helper_RateLimiter::TIME_WINDOW / 60),
			'was' => 'Enable rate limiting',
		));
		?>
	</div>
</div>
<?php
SLN_Admin_SettingsSection::close();
