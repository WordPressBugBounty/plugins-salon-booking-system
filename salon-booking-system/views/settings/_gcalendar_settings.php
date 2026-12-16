<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Google Calendar in admin UI v2. Script: js/admin/connection-settings.js.
 *
 * Field names and stored values are the ones of the classic design
 * (tab_gcalendar.php). The status describes the saved settings: Google can only
 * be connected, and the calendars listed, once the details are saved.
 *
 * @var $this SLN_Admin_SettingTabs_GcalendarTab
 */
$sln_s = $this->settings;
$sln_on = (bool) $sln_s->get('google_calendar_enabled');
$sln_filled = $sln_s->get('google_outh2_client_id') && $sln_s->get('google_outh2_client_secret') && $sln_s->get('google_outh2_redirect_uri');
$sln_calendar = (string) $sln_s->get('google_client_calendar');
$sln_connect_url = wp_nonce_url(admin_url('admin.php?page=salon-settings&tab=gcalendar&force_revoke_token=1'), 'google_calendar');

$sln_list = array();
$sln_error = '';
$sln_had_token = $sln_s->getGoogleAccessToken() || $sln_s->getGoogleRefreshToken();
if ($sln_on && $sln_filled && $sln_had_token) {
	try {
		foreach ($GLOBALS['sln_googlescope']->get_calendar_list() as $sln_key => $sln_item) {
			// The first entry, "Choose among your Calendars", has an empty key.
			$sln_list[$sln_key] = $sln_item['label'];
		}
	} catch (Throwable $e) {
		$sln_list = array();
		$sln_error = $e->getMessage();
	}
}
$sln_connected = (bool) $sln_list;
$sln_chosen = $sln_calendar !== '' && isset($sln_list[$sln_calendar]);

if (!$sln_on) {
	$sln_title = __('Google Calendar is off', 'salon-booking-system');
	$sln_text = __('Switch it on to see your bookings in Google Calendar.', 'salon-booking-system');
} elseif (!$sln_filled) {
	$sln_title = __('Finish setting up Google Calendar', 'salon-booking-system');
	$sln_text = __('Add the Client ID and the Client Secret you got from Google, then save.', 'salon-booking-system');
} elseif (!$sln_connected && $sln_had_token) {
	$sln_title = __('Google Calendar can’t be reached', 'salon-booking-system');
	$sln_text = __('New bookings may not be added. Reload this page, and connect again if the problem stays.', 'salon-booking-system');
} elseif (!$sln_connected) {
	$sln_title = __('Connect your Google account', 'salon-booking-system');
	$sln_text = __('The details are saved. Now let Google know that this site may use your calendar.', 'salon-booking-system');
} elseif (!$sln_chosen) {
	$sln_title = __('Choose a calendar', 'salon-booking-system');
	$sln_text = __('Google is connected, but bookings are not added until you choose where they go.', 'salon-booking-system');
} else {
	$sln_title = __('Google Calendar is connected', 'salon-booking-system');
	/* translators: %s: name of the calendar */
	$sln_text = sprintf(__('Bookings are added to “%s”.', 'salon-booking-system'), $sln_list[$sln_calendar]);
}

include $this->plugin->getViewFile('admin/utilities/settings_inpage_navbar');
sum(array('#sln-google_calendar_settings', __('Google Calendar settings', 'salon-booking-system')));

SLN_Admin_SettingsSection::open(
	'sln-google_calendar_settings',
	__('Google Calendar settings', 'salon-booking-system'),
	__('See your bookings in Google Calendar, on your phone or computer.', 'salon-booking-system'),
	array('open' => true)
);
?>
<div class="sbs-sms sbs-conn" data-gcal>
	<?php SLN_Admin_SettingsSection::status($sln_on && $sln_chosen, $sln_title, $sln_text); ?>
	<?php if ($sln_error): ?>
	<details class="sbs-conn__more">
		<summary><?php esc_html_e('Technical details', 'salon-booking-system'); ?></summary>
		<pre><?php echo esc_html($sln_error); ?></pre>
	</details>
	<?php endif; ?>

	<div class="sbs-sms__sets">
		<?php
		SLN_Admin_SettingsSection::set('google_calendar_enabled', $sln_on, array(
			'label' => __('Use Google Calendar', 'salon-booking-system'),
			'help' => __('Switching it off disconnects your Google account. Events already in the calendar stay there.', 'salon-booking-system'),
			'was' => 'Google Calendar status',
		));
		?>
	</div>

	<section class="sbs-sms__part" aria-labelledby="sbs-gcal-account">
		<h3 class="sbs-sub__title" id="sbs-gcal-account"><?php esc_html_e('Your Google account', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('You create these details once, on Google’s website. It is free and takes about 10 minutes.', 'salon-booking-system'); ?></p>
		<details class="sbs-conn__more"<?php echo $sln_filled ? '' : ' open'; ?>>
			<summary><?php esc_html_e('How to get them, step by step', 'salon-booking-system'); ?></summary>
			<ol>
				<li><?php
					printf(
						/* translators: %s: link to the Google Cloud console */
						esc_html__('Open the %s and create a project.', 'salon-booking-system'),
						'<a href="https://console.cloud.google.com/" target="_blank" rel="noopener">' . esc_html__('Google Cloud console', 'salon-booking-system') . '</a>'
					);
				?></li>
				<li><?php esc_html_e('In the library of APIs, look for “Google Calendar API” and enable it.', 'salon-booking-system'); ?></li>
				<li><?php esc_html_e('Set up the consent screen with your salon name and email. Then publish the app: while it is in testing, Google disconnects it after 7 days.', 'salon-booking-system'); ?></li>
				<li><?php esc_html_e('Under “Credentials”, create an “OAuth client ID” for a “Web application”. Paste the redirect address from this page under “Authorized redirect URIs”.', 'salon-booking-system'); ?></li>
				<li><?php esc_html_e('Copy the Client ID and the Client Secret into the fields below, switch on “Use Google Calendar” and save.', 'salon-booking-system'); ?></li>
				<li><?php esc_html_e('Press “Connect Google” on this page and allow access. Then choose your calendar and save again.', 'salon-booking-system'); ?></li>
			</ol>
		</details>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::copy('google_outh2_redirect_uri', admin_url('admin-ajax.php?action=googleoauth-callback'), array(
				'label' => __('Redirect address', 'salon-booking-system'),
				'help' => __('Google asks for it in step 4. It was called “Redirect URI”.', 'salon-booking-system'),
				'class' => 'sbs-conn__full',
			));
			SLN_Admin_SettingsSection::text('google_outh2_client_id', $sln_s->get('google_outh2_client_id'), array(
				'label' => __('Client ID', 'salon-booking-system'),
				'help' => __('Ends with “.apps.googleusercontent.com”.', 'salon-booking-system'),
				'attrs' => array('autocomplete' => 'off', 'spellcheck' => 'false', 'aria-describedby' => 'salon_settings_google_outh2_client_id_help'),
			));
			SLN_Admin_SettingsSection::secret('google_outh2_client_secret', $sln_s->get('google_outh2_client_secret'), array(
				'label' => __('Client Secret', 'salon-booking-system'),
				'help' => __('Shown next to the Client ID.', 'salon-booking-system'),
			));
			?>
		</div>
		<?php if ($sln_on && $sln_filled): ?>
		<div class="sbs-conn__after">
			<a class="sbs-sms__button<?php echo $sln_connected ? '' : ' is-primary'; ?>" href="<?php echo esc_url($sln_connect_url); ?>" data-connect><?php echo esc_html($sln_had_token ? __('Connect again', 'salon-booking-system') : __('Connect Google', 'salon-booking-system')); ?></a>
		</div>
		<?php endif; ?>
		<p class="sbs-sms__note is-warning" role="status" data-save-first hidden><?php echo esc_html($sln_connected
			? __('Saving this change disconnects Google. Press “Connect Google” again after you save.', 'salon-booking-system')
			: __('Save your changes first. Then you can connect Google.', 'salon-booking-system')); ?></p>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-gcal-calendar">
		<h3 class="sbs-sub__title" id="sbs-gcal-calendar"><?php esc_html_e('Calendar', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('Where bookings go, and which ones.', 'salon-booking-system'); ?></p>
		<?php if ($sln_connected): ?>
			<?php
			SLN_Admin_SettingsSection::select('google_client_calendar', array_map('esc_html', $sln_list), $sln_chosen ? $sln_calendar : '', array(
				'label' => __('Add bookings to', 'salon-booking-system'),
				'class' => 'sbs-sms__field',
			));
			?>
		<?php else: ?>
		<?php // Sent along, so saving this page while Google is not connected does not forget the calendar. ?>
		<input type="hidden" name="salon_settings[google_client_calendar]" value="<?php echo esc_attr($sln_calendar); ?>">
		<p class="sbs-sms__note"><?php esc_html_e('You can choose the calendar once Google is connected.', 'salon-booking-system'); ?></p>
		<?php endif; ?>
		<div class="sbs-sms__sets">
			<?php
			SLN_Admin_SettingsSection::set('google_calendar_publish_pending_payment', $sln_s->get('google_calendar_publish_pending_payment'), array(
				'label' => __('Add bookings that wait for payment', 'salon-booking-system'),
				'help' => __('When off, a booking appears in the calendar once it is paid or confirmed.', 'salon-booking-system'),
				'was' => 'Publish "Payment pending" reservations',
			));
			SLN_Admin_SettingsSection::set('google_calendar_lock_slots', $sln_s->get('google_calendar_lock_slots'), array(
				'label' => __('Block times that are busy in Google', 'salon-booking-system'),
				'help' => __('Customers can’t book while you have another event in this calendar, for example a private appointment.', 'salon-booking-system'),
				'was' => 'Lock slots for Google Calendar events',
				'pro' => true,
			));
			?>
		</div>
	</section>

	<?php if ($sln_chosen): ?>
	<section class="sbs-sms__part" aria-labelledby="sbs-gcal-events">
		<h3 class="sbs-sub__title" id="sbs-gcal-events"><?php esc_html_e('Bookings already in your salon', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('New bookings are added on their own. Use these buttons after you connect or change the calendar.', 'salon-booking-system'); ?></p>
		<p class="sbs-sms__note is-warning" role="status" data-save-calendar hidden><?php esc_html_e('You chose another calendar. Save to use it, then add your bookings. Events already added stay in the old calendar: to remove them, do it before you save the new one.', 'salon-booking-system'); ?></p>
		<div class="sbs-sms__actions" data-calendar-actions>
			<button type="button" class="sbs-sms__button" data-gcal-run="sync" data-post="<?php echo esc_attr(wp_json_encode(apply_filters('sln.google-scope.ajax-events.synch.data', array('action' => 'startsynch', 'nonce' => wp_create_nonce('google_calendar'))))); ?>"><?php esc_html_e('Add upcoming bookings', 'salon-booking-system'); ?></button>
			<button type="button" class="sbs-sms__button" data-ask="sbs-gcal-delete" aria-expanded="false" aria-controls="sbs-gcal-delete"><?php esc_html_e('Remove them from Google…', 'salon-booking-system'); ?></button>
		</div>
		<div class="sbs-sms__note is-warning" id="sbs-gcal-delete" hidden>
			<p><?php esc_html_e('This removes the events of today’s and future bookings from the calendar above. The bookings stay in your salon, and your own events are not touched.', 'salon-booking-system'); ?></p>
			<div class="sbs-sms__actions">
				<button type="button" class="sbs-sms__button" data-gcal-run="remove" data-post="<?php echo esc_attr(wp_json_encode(apply_filters('sln.google-scope.ajax-events.delete.data', array('action' => 'deleteallevents', 'nonce' => wp_create_nonce('google_calendar'))))); ?>"><?php esc_html_e('Remove the events', 'salon-booking-system'); ?></button>
				<button type="button" class="sbs-sms__button" data-cancel><?php esc_html_e('Cancel', 'salon-booking-system'); ?></button>
			</div>
		</div>
		<div role="status" data-result></div>
	</section>
	<?php endif; ?>
</div>
<?php
SLN_Admin_SettingsSection::close();
