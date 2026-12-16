<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Push notifications, address auto-fill and Zapier in admin UI v2.
 * Script: js/admin/connection-settings.js.
 *
 * Field names and stored values are the ones of the classic design
 * (tab_general.php, _tab_general_onesignal.php). The first section keeps the id
 * of the old one, so links to "API services" still work.
 *
 * @var $this SLN_Admin_SettingTabs_GeneralTab
 */
$sln_s = $this->settings;
$sln_pay = defined('SLN_VERSION_PAY') && SLN_VERSION_PAY;

if ($sln_pay):
	$sln_app = (string) $sln_s->get('onesignal_app_id');
	SLN_Admin_SettingsSection::open(
		'sln-api_services',
		__('Push notifications', 'salon-booking-system'),
		__('Tell your team about new bookings on their phones. Was “Onesignal Notifications service”.', 'salon-booking-system')
	);
?>
<div class="sbs-sms sbs-conn" data-push>
	<?php SLN_Admin_SettingsSection::status(false, '', ''); ?>
	<div class="sbs-sms__sets">
		<?php
		SLN_Admin_SettingsSection::set('onesignal_new', $sln_s->get('onesignal_new'), array(
			'label' => __('Notify the team of new bookings', 'salon-booking-system'),
			'help' => __('Goes to every team member who allowed notifications in the mobile web app.', 'salon-booking-system'),
			'was' => 'Send Onesignal notification on new bookings',
		));
		?>
	</div>

	<section class="sbs-sms__part" aria-labelledby="sbs-push-account">
		<h3 class="sbs-sub__title" id="sbs-push-account"><?php esc_html_e('OneSignal app', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('OneSignal is the service that delivers the notifications. Create an app for this site here, or paste the details of one you already have.', 'salon-booking-system'); ?></p>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::text('onesignal_app_id', $sln_app, array(
				'label' => __('App ID', 'salon-booking-system'),
				'help' => __('In OneSignal: Settings, then “Keys & IDs”.', 'salon-booking-system'),
				'attrs' => array('autocomplete' => 'off', 'spellcheck' => 'false', 'aria-describedby' => 'salon_settings_onesignal_app_id_help'),
			));
			SLN_Admin_SettingsSection::secret('onesignal_rest_api_key', $sln_s->get('onesignal_rest_api_key'), array(
				'label' => __('API key', 'salon-booking-system'),
				'help' => __('On the same page, “App API Key”. Was “REST API Key”.', 'salon-booking-system'),
			));
			?>
		</div>
		<div class="sbs-conn__after">
			<button type="button" class="sbs-sms__button" data-create data-nonce="<?php echo esc_attr(wp_create_nonce('ajax_post_validation')); ?>"><?php esc_html_e('Create the app for me', 'salon-booking-system'); ?></button>
			<button type="button" class="sbs-sms__button" data-ask="sbs-push-new" aria-expanded="false" aria-controls="sbs-push-new"><?php esc_html_e('Create a new app…', 'salon-booking-system'); ?></button>
		</div>
		<div class="sbs-sms__note is-warning" id="sbs-push-new" hidden>
			<p><?php esc_html_e('The new app replaces the App ID and the API key right away. Your team must allow notifications again on their phones.', 'salon-booking-system'); ?></p>
			<div class="sbs-sms__actions">
				<button type="button" class="sbs-sms__button" data-create data-nonce="<?php echo esc_attr(wp_create_nonce('ajax_post_validation')); ?>"><?php esc_html_e('Replace the app', 'salon-booking-system'); ?></button>
				<button type="button" class="sbs-sms__button" data-cancel><?php esc_html_e('Cancel', 'salon-booking-system'); ?></button>
			</div>
		</div>
		<div role="status" data-result></div>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-push-text">
		<h3 class="sbs-sub__title" id="sbs-push-text"><?php esc_html_e('Text', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('What your team reads on the phone.', 'salon-booking-system'); ?></p>
		<?php
		$sln_day = new SLN_DateTime('tomorrow 10:30');
		// Saved with HTML entities (SLN_Admin_SettingTabs_GeneralTab::validate()).
		SLN_Admin_SettingsSection::message('onesignal_notification_message', SLN_Service_Sms::plainText($sln_s->get('onesignal_notification_message')), array(
			'label' => __('Notification', 'salon-booking-system'),
			'standard' => SLN_Admin_SettingTabs_GeneralTab::getDefaultOnesignalNotificationMessage(),
			'tags' => array(
				'[NAME]' => __('Customer name', 'salon-booking-system'),
				'[SALON NAME]' => __('Salon name', 'salon-booking-system'),
				'[DATE]' => __('Date', 'salon-booking-system'),
				'[TIME]' => __('Time', 'salon-booking-system'),
				'[PRICE]' => __('Price', 'salon-booking-system'),
				'[BOOKING ID]' => __('Booking number', 'salon-booking-system'),
			),
			'example' => array(
				'[NAME]' => 'Emma Wilson',
				'[SALON NAME]' => SLN_Service_Sms::plainText($sln_s->getSalonName()),
				'[DATE]' => SLN_Service_Sms::plainText($this->plugin->format()->date($sln_day)),
				'[TIME]' => SLN_Service_Sms::plainText($this->plugin->format()->time($sln_day)),
				'[PRICE]' => '45',
				'[BOOKING ID]' => '1234',
			),
			'intro' => __('With example details', 'salon-booking-system'),
		));
		?>
	</section>
</div>
<?php
	SLN_Admin_SettingsSection::close();
endif;

$sln_valid = $this->getOpt('google_maps_api_key_valid');
SLN_Admin_SettingsSection::open(
	$sln_pay ? 'sln-address_autofill' : 'sln-api_services',
	__('Address auto-fill', 'salon-booking-system'),
	__('Google suggests addresses while customers type theirs.', 'salon-booking-system')
);
?>
<div class="sbs-sms sbs-conn" data-address>
	<?php SLN_Admin_SettingsSection::status(false, '', ''); ?>
	<input type="hidden" id="salon_settings_google_maps_api_key_valid" name="salon_settings[google_maps_api_key_valid]" value="<?php echo esc_attr((string) $sln_valid); ?>">
	<div class="sbs-sms__grid">
		<?php
		SLN_Admin_SettingsSection::secret('google_maps_api_key', $sln_s->get('google_maps_api_key'), array(
			'label' => __('Google Places API key', 'salon-booking-system'),
			'help' => __('Leave it empty to switch suggestions off.', 'salon-booking-system'),
		));
		?>
	</div>
	<p class="sbs-sms__note"><?php
		printf(
			/* translators: %s: link to the Google Cloud console */
			esc_html__('Create the key in the %s: enable “Maps JavaScript API” and “Places API”, then limit the key to your website. Google may charge for many searches.', 'salon-booking-system'),
			'<a href="https://console.cloud.google.com/" target="_blank" rel="noopener">' . esc_html__('Google Cloud console', 'salon-booking-system') . '</a>'
		);
	?></p>
</div>
<?php
SLN_Admin_SettingsSection::close();

SLN_Admin_SettingsSection::open(
	'sln-zapier',
	'Zapier',
	__('Send new bookings to other apps, such as Google Sheets or Mailchimp.', 'salon-booking-system')
);
?>
<div class="sbs-sms sbs-conn">
	<p class="sbs-sub__help"><?php esc_html_e('Zapier asks for these two details when you connect your salon.', 'salon-booking-system'); ?></p>
	<div class="sbs-sms__grid">
		<?php
		SLN_Admin_SettingsSection::copy('zapier_site_url', \SLB_Zapier\Webhook::get_url(), array(
			'label' => __('Site address', 'salon-booking-system'),
			'help' => __('Was “Site Url”.', 'salon-booking-system'),
		));
		SLN_Admin_SettingsSection::secret('zapier_api_key', $this->getOpt('zapier_api_key', \SLB_Zapier\Webhook::get_api_key()), array(
			'label' => __('API key', 'salon-booking-system'),
			'help' => __('Keep it private. If you change it, update it in Zapier too.', 'salon-booking-system'),
		));
		?>
	</div>
</div>
<?php
SLN_Admin_SettingsSection::close();
