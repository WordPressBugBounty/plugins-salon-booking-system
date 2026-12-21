<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * SMS services in admin UI v2. Script: js/admin/sms-settings.js.
 *
 * Field names and stored values are the ones of the classic design
 * (_tab_general_sms.php). The account fields are printed once and shared by the
 * providers; the ones a provider does not use are hidden but still sent, so
 * nothing is lost when another provider is selected.
 *
 * A page with its own copy of these settings (a Multi-Shops shop) sets $sln_scope
 * first: see SLN_Admin_SettingsSection::scope().
 *
 * @var $plugin SLN_Plugin
 * @var $helper SLN_Admin_SettingTabs_AbstractTab
 */
$sln_scope = SLN_Admin_SettingsSection::scope(isset($sln_scope) ? $sln_scope : null, $plugin);
$sln_s = $sln_scope['settings'];
$sln_has = $sln_scope['has'];
$sln_general = $sln_scope['general'];
$sln_old = array('ip1smswebservice', 'ip1smshttp');
$sln_all = SLN_Enum_SmsProvider::toArray();
$sln_current = isset($sln_all[$sln_s->get('sms_provider')]) ? $sln_s->get('sms_provider') : ($sln_general !== null ? '' : 'fake');

$sln_labels = array(
	'fake' => __('Test mode (messages go to your email)', 'salon-booking-system'),
	'ip1smsv2' => 'IP1SMS',
	'ip1smswebservice' => __('IP1SMS (old connection, SOAP)', 'salon-booking-system'),
	'ip1smshttp' => __('IP1SMS (old connection, HTTP)', 'salon-booking-system'),
) + $sln_all;

$sln_options = array();
foreach (array('fake', 'twilio', 'plivo', 'ip1smsv2') as $sln_key) {
	if (isset($sln_all[$sln_key])) {
		$sln_options[$sln_key] = $sln_labels[$sln_key];
	}
}
foreach ($sln_all as $sln_key => $sln_label) {
	// The connections IP1SMS switched off are only listed for who still has one.
	if (!isset($sln_options[$sln_key]) && (!in_array($sln_key, $sln_old, true) || $sln_key === $sln_current)) {
		$sln_options[$sln_key] = $sln_labels[$sln_key];
	}
}

// What each provider calls its account fields.
$sln_texts = array(
	'twilio' => array(
		'account' => 'Account SID',
		'accountHelp' => __('In the Twilio Console, under Account Info.', 'salon-booking-system'),
		'secret' => 'Auth Token',
		'secretHelp' => __('Next to the Account SID.', 'salon-booking-system'),
		'fromHelp' => __('Your Twilio phone number, with its country code.', 'salon-booking-system'),
	),
	'plivo' => array(
		'account' => 'Auth ID',
		'accountHelp' => __('On the first page of the Plivo console.', 'salon-booking-system'),
		'secret' => 'Auth Token',
		'secretHelp' => __('Next to the Auth ID.', 'salon-booking-system'),
		'fromHelp' => __('Your Plivo phone number, with its country code.', 'salon-booking-system'),
	),
	'ip1smsv2' => array(
		'fromHelp' => __('Must be registered in the IP1SMS portal. Country code first, without +.', 'salon-booking-system'),
	),
	'other' => array(
		'account' => __('Account ID', 'salon-booking-system'),
		'accountHelp' => '',
		'secret' => __('Password or token', 'salon-booking-system'),
		'secretHelp' => '',
		'fromHelp' => __('The number or name your provider gave you.', 'salon-booking-system'),
	),
);

// Providers of add-ons can print their own fields.
$sln_custom = array();
foreach ($sln_all as $sln_key => $sln_label) {
	if ($sln_key === 'ip1smsv2') {
		continue;
	}
	ob_start();
	SLN_Enum_SmsProvider::getService($sln_key, $plugin)->renderSettingsFields(array('helper' => $helper));
	$sln_html = ob_get_clean();
	if (trim($sln_html) !== '') {
		$sln_custom[$sln_key] = $sln_html;
	}
}
// A page that saves only some settings offers only the providers it can set up.
foreach ($sln_options as $sln_key => $sln_label) {
	$sln_fields = $sln_key === 'ip1smsv2' ? array('ip1sms_api_key') : SLN_Enum_SmsProvider::getService($sln_key, $plugin)->getFields();
	if ($sln_key !== $sln_current && (isset($sln_custom[$sln_key]) || $sln_key === 'ip1smsv2') && count(array_filter($sln_fields, $sln_has)) < count($sln_fields)) {
		unset($sln_options[$sln_key]);
	}
}
foreach (array_keys($sln_custom) as $sln_key) {
	if (!isset($sln_options[$sln_key])) {
		unset($sln_custom[$sln_key]);
	}
}
$sln_general_provider = '';
if ($sln_general !== null) {
	$sln_general_provider = isset($sln_general['sms_provider'], $sln_all[$sln_general['sms_provider']]) ? $sln_general['sms_provider'] : 'fake';
	$sln_options = array(
		/* translators: %s: value of the general settings, for example "24 hours before" */
		'' => esc_html(sprintf(__('Same as the general settings (%s)', 'salon-booking-system'), $sln_general_provider === 'fake' ? __('Test mode', 'salon-booking-system') : $sln_labels[$sln_general_provider])),
	) + $sln_options;
}

$sln_events = array(
	array(
		'key' => 'sms_new',
		'assistant' => 'sms_new_attendant',
		'message' => 'sms_notification_message',
		'standard' => SLN_Admin_SettingTabs_GeneralTab::getDefaultSmsNotificationMessage(),
		'name' => __('New booking', 'salon-booking-system'),
		'help' => __('As soon as it is made', 'salon-booking-system'),
	),
	array(
		'key' => 'sms_modified',
		'assistant' => 'sms_modified_attendant',
		'message' => 'sms_notification_message_modified',
		'standard' => SLN_Admin_SettingTabs_GeneralTab::getDefaultSmsNotificationMessageModified(),
		'name' => __('Changed booking', 'salon-booking-system'),
		'help' => __('When its details change', 'salon-booking-system'),
	),
	array(
		'key' => 'sms_canceled',
		'assistant' => 'sms_canceled_attendant',
		'message' => 'sms_notification_message_canceled',
		'standard' => SLN_Admin_SettingTabs_GeneralTab::getDefaultSmsNotificationMessageCanceled(),
		'name' => __('Canceled booking', 'salon-booking-system'),
		'help' => __('When it is canceled', 'salon-booking-system'),
	),
	array(
		'key' => 'sms_remind',
		'assistant' => '',
		'message' => 'sms_remind_message',
		'standard' => SLN_Admin_SettingTabs_GeneralTab::getDefaultSmsNotificationMessage(),
		'name' => __('Reminder', 'salon-booking-system'),
		'help' => __('Before the appointment', 'salon-booking-system'),
	),
);

$sln_events = array_values(array_filter($sln_events, function ($sln_event) use ($sln_has) {
	return $sln_has($sln_event['key']);
}));

$sln_tags = array(
	'[NAME]' => __('Customer name', 'salon-booking-system'),
	'[SALON NAME]' => __('Salon name', 'salon-booking-system'),
	'[DATE]' => __('Date', 'salon-booking-system'),
	'[TIME]' => __('Time', 'salon-booking-system'),
	'[PRICE]' => __('Price', 'salon-booking-system'),
	'[BOOKING ID]' => __('Booking number', 'salon-booking-system'),
);
$sln_day = new SLN_DateTime('tomorrow 10:30');
$sln_example = array(
	'[NAME]' => 'Emma Wilson',
	'[SALON NAME]' => SLN_Service_Sms::plainText($sln_s->getSalonName()),
	'[DATE]' => SLN_Service_Sms::plainText($plugin->format()->date($sln_day)),
	'[TIME]' => SLN_Service_Sms::plainText($plugin->format()->time($sln_day)),
	'[PRICE]' => '45',
	'[BOOKING ID]' => '1204',
);

$sln_before = array();
foreach (SLN_Func::getIntervalItemsShort() as $sln_key => $sln_label) {
	/* translators: %s: length of time, for example "24 hours" */
	$sln_before[$sln_key] = sprintf(__('%s before', 'salon-booking-system'), $sln_label);
}

$sln_switch = function ($key, $label, $hidden_label = false) use ($sln_s) {
	$id = SLN_Form::makeID("salon_settings[$key]");
	?>
	<div class="sln-switch">
		<input type="hidden" value="0" name="salon_settings[<?php echo esc_attr($key); ?>]">
		<input type="checkbox" name="salon_settings[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($id); ?>" value="1"<?php checked((bool) $sln_s->get($key)); ?><?php echo $hidden_label ? '' : ' aria-describedby="' . esc_attr($id) . '_help"'; ?>>
		<label for="<?php echo esc_attr($id); ?>"><span<?php echo $hidden_label ? ' class="screen-reader-text"' : ''; ?>><?php echo esc_html($label); ?></span></label>
	</div>
	<?php
};
$sln_set = function ($key, $label, $help, $was = '', $attr = '') use ($sln_switch, $sln_has) {
	if (!$sln_has($key)) {
		return;
	}
	echo '<div class="sbs-set"' . ($attr ? ' ' . esc_attr($attr) : '') . '>';
	$sln_switch($key, $label);
	SLN_Admin_EntityForm::help($help, $was, SLN_Form::makeID("salon_settings[$key]") . '_help');
	echo '</div>';
};

SLN_Admin_SettingsSection::open(
	'sln-sms_services',
	__('SMS services', 'salon-booking-system'),
	__('Text messages to your customers and your team.', 'salon-booking-system')
);
?>
<div class="sbs-sms" data-sms<?php echo $sln_general !== null ? ' data-general="' . esc_attr($sln_general_provider) . '" data-general-name="' . esc_attr($sln_general_provider === 'fake' ? '' : $sln_labels[$sln_general_provider]) . '"' : ''; ?> data-texts="<?php echo esc_attr(wp_json_encode($sln_texts)); ?>" data-example="<?php echo esc_attr(wp_json_encode($sln_example)); ?>">
	<div class="sbs-sms__status" data-status role="status">
		<span class="sbs-sms__status-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path data-icon="ok" d="M5 12l5 5 9-10"/><path data-icon="wait" d="M12 7v6M12 16.5v.01"/></svg></span>
		<p><strong data-status-title></strong><span data-status-text></span></p>
	</div>

	<section class="sbs-sms__part" aria-labelledby="sbs-sms-provider">
		<h3 class="sbs-sub__title" id="sbs-sms-provider"><?php esc_html_e('SMS provider', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('The company that delivers your messages. You need an account with them, and they may charge for each message.', 'salon-booking-system'); ?></p>
		<?php
		SLN_Admin_SettingsSection::select('sms_provider', array_map('esc_html', $sln_options), $sln_current, array(
			'label' => __('Provider', 'salon-booking-system'),
			'class' => 'sbs-sms__field',
			'attrs' => array('data-sms-provider' => '1'),
		));
		?>
		<?php if ($sln_general !== null): ?>
		<p class="sbs-sms__note" data-only="" hidden><?php esc_html_e('This shop sends its messages with the provider and account of the general settings.', 'salon-booking-system'); ?></p>
		<?php endif; ?>
		<p class="sbs-sms__note" data-only="fake" hidden><?php esc_html_e('Nobody receives an SMS in test mode. Every message is sent to your salon email instead, so you can check the texts first.', 'salon-booking-system'); ?></p>
		<p class="sbs-sms__note is-bad" data-only="<?php echo esc_attr(implode(' ', $sln_old)); ?>" hidden><strong><?php esc_html_e('This IP1SMS connection is out of date.', 'salon-booking-system'); ?></strong> <?php esc_html_e('Choose “IP1SMS” in the list and add your new API key. Your sender and country code are kept.', 'salon-booking-system'); ?></p>
		<p class="sbs-sms__note" data-only="ip1smsv2" hidden><?php
			printf(
				/* translators: 1: link to the IP1SMS portal, 2, 3 and 4: names of the menus and of the button in the portal, in Swedish */
				esc_html__('In the %1$s, open %2$s, then %3$s, and choose %4$s. Paste the new key here.', 'salon-booking-system'),
				'<a href="https://portal.ip1.net" target="_blank" rel="noopener">' . esc_html__('IP1SMS portal', 'salon-booking-system') . '</a>',
				'Konton',
				'API-nycklar',
				'Lägg till nyckel'
			);
		?></p>

		<?php foreach ($sln_custom as $sln_key => $sln_html): ?>
		<div class="sbs-sms__custom" data-custom="<?php echo esc_attr($sln_key); ?>" hidden>
			<?php echo $sln_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fields printed by the provider's own class, as in the classic design ?>
		</div>
		<?php endforeach; ?>

		<div data-shared hidden>
			<div class="sbs-sms__grid">
				<?php
				SLN_Admin_SettingsSection::text('sms_account', $sln_s->get('sms_account'), array(
					'label' => __('Account ID', 'salon-booking-system'),
					'help' => ' ',
					'class' => 'sbs-sms__field',
					'attrs' => array('data-account' => '1', 'autocomplete' => 'off', 'spellcheck' => 'false', 'aria-describedby' => 'salon_settings_sms_account_help'),
				));
				foreach (array_filter(array('sms_password' => __('Auth Token', 'salon-booking-system'), 'ip1sms_api_key' => __('API key', 'salon-booking-system')), $sln_has, ARRAY_FILTER_USE_KEY) as $sln_key => $sln_label):
					$sln_id = 'salon_settings_' . $sln_key;
				?>
				<div class="sbs-field sln-input--simple sbs-sms__field" data-secret="<?php echo esc_attr($sln_key); ?>">
					<label for="<?php echo esc_attr($sln_id); ?>"><?php echo esc_html($sln_label); ?></label>
					<div class="sbs-sms__secret">
						<input type="password" class="sln-input sln-input--text" name="salon_settings[<?php echo esc_attr($sln_key); ?>]" id="<?php echo esc_attr($sln_id); ?>" value="<?php echo esc_attr($sln_s->get($sln_key)); ?>" autocomplete="new-password" spellcheck="false" aria-describedby="<?php echo esc_attr($sln_id); ?>_help">
						<button type="button" class="sbs-sms__link" aria-pressed="false" aria-controls="<?php echo esc_attr($sln_id); ?>" data-show><?php esc_html_e('Show', 'salon-booking-system'); ?></button>
					</div>
					<?php SLN_Admin_EntityForm::help($sln_key === 'ip1sms_api_key' ? __('Created in the IP1SMS portal.', 'salon-booking-system') : ' ', '', $sln_id . '_help'); ?>
				</div>
				<?php
				endforeach;
				SLN_Admin_SettingsSection::text('sms_from', $sln_s->get('sms_from'), array(
					'label' => __('Sender', 'salon-booking-system'),
					'help' => ' ',
					'class' => 'sbs-sms__field',
					'attrs' => array('aria-describedby' => 'salon_settings_sms_from_help'),
				));
				SLN_Admin_SettingsSection::text('sms_prefix', $sln_s->get('sms_prefix'), array(
					'label' => __('Country code', 'salon-booking-system'),
					'help' => __('Added to phone numbers saved without one.', 'salon-booking-system'),
					'class' => 'sbs-sms__field sbs-sms__prefix',
					'attrs' => array('aria-describedby' => 'salon_settings_sms_prefix_help'),
				));
				?>
			</div>
			<div class="sbs-sms__sets">
				<?php
				$sln_set('sms_trunk_prefix', __('Remove the first 0 from phone numbers', 'salon-booking-system'), ' ', 'Trunk trailing 0 prefix');
				$sln_set('whatsapp_enabled', __('Send on WhatsApp instead of SMS', 'salon-booking-system'), __('All messages go through WhatsApp. Your sender must be approved for WhatsApp in Twilio first.', 'salon-booking-system'), '', 'data-whatsapp');
				?>
			</div>
		</div>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-sms-test">
		<h3 class="sbs-sub__title" id="sbs-sms-test"><?php esc_html_e('Send a test', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('Uses the details above, even before you save them.', 'salon-booking-system'); ?> <span data-test-help></span></p>
		<?php // No field names: the test is sent by its own button, not when the settings are saved. ?>
		<div class="sbs-sms__test">
			<div class="sbs-field sln-input--simple">
				<label for="salon_settings_sms_test_number"><?php esc_html_e('Phone number', 'salon-booking-system'); ?></label>
				<input type="tel" class="sln-input sln-input--text" id="salon_settings_sms_test_number" autocomplete="off" data-test-number>
			</div>
			<div class="sbs-field sln-input--simple">
				<label for="salon_settings_sms_test_message"><?php esc_html_e('Message', 'salon-booking-system'); ?></label>
				<input type="text" class="sln-input sln-input--text" id="salon_settings_sms_test_message" value="<?php
					/* translators: %s: name of the salon */
					echo esc_attr(sprintf(__('Hello from %s', 'salon-booking-system'), $sln_example['[SALON NAME]']));
				?>" autocomplete="off" data-test-message>
			</div>
			<button type="button" class="sbs-sms__button" data-test><?php esc_html_e('Send test', 'salon-booking-system'); ?></button>
		</div>
		<div role="status" data-test-result></div>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-sms-who">
		<h3 class="sbs-sub__title" id="sbs-sms-who"><?php esc_html_e('Who gets a message', 'salon-booking-system'); ?></h3>
		<?php $sln_texts_here = (bool) array_filter(wp_list_pluck($sln_events, 'message'), $sln_has); ?>
		<p class="sbs-sub__help"><?php $sln_texts_here
			? esc_html_e('Choose who is told about each event. Open a row to change its text.', 'salon-booking-system')
			: esc_html_e('Choose who is told about each event. The texts are the ones of the general settings.', 'salon-booking-system');
		?></p>
		<div class="sbs-sms__head" aria-hidden="true">
			<span></span>
			<span><?php esc_html_e('Customer and salon number', 'salon-booking-system'); ?></span>
			<span><?php esc_html_e('Assistant', 'salon-booking-system'); ?></span>
			<span></span>
		</div>
		<?php foreach ($sln_events as $sln_event):
			$sln_remind = $sln_event['key'] === 'sms_remind';
			$sln_id = 'salon_settings_' . $sln_event['message'];
			$sln_value = $sln_s->get($sln_event['message']);
		?>
		<div class="sbs-sms__event" data-event>
			<div class="sbs-sms__row">
				<div>
					<h4><?php echo esc_html($sln_event['name']); ?></h4>
					<p class="sbs-set__help"><?php echo esc_html($sln_event['help']); ?></p>
				</div>
				<div class="sbs-sms__cell" data-on>
					<span class="sbs-sms__who" aria-hidden="true"><?php echo esc_html($sln_remind ? __('Customer', 'salon-booking-system') : __('Customer and salon number', 'salon-booking-system')); ?></span>
					<?php
					$sln_switch($sln_event['key'], sprintf(
						$sln_remind
							/* translators: %s: event, for example "Reminder" */
							? __('%s: message the customer', 'salon-booking-system')
							/* translators: %s: event, for example "New booking" */
							: __('%s: message the customer and the salon number', 'salon-booking-system'),
						$sln_event['name']
					), true);
					?>
				</div>
				<div class="sbs-sms__cell" data-on>
					<?php if ($sln_event['assistant'] && $sln_has($sln_event['assistant'])): ?>
					<span class="sbs-sms__who" aria-hidden="true"><?php esc_html_e('Assistant', 'salon-booking-system'); ?></span>
					<?php
						/* translators: %s: event, for example "New booking" */
						$sln_switch($sln_event['assistant'], sprintf(__('%s: message the assistant', 'salon-booking-system'), $sln_event['name']), true);
					else: ?>
					<span class="sbs-sms__none"><?php esc_html_e('Not sent to assistants', 'salon-booking-system'); ?></span>
					<?php endif; ?>
				</div>
				<div>
					<?php if ($sln_has($sln_event['message'])): ?>
					<button type="button" class="sbs-sms__link" aria-expanded="false" aria-controls="<?php echo esc_attr($sln_id); ?>_editor" data-edit><span data-edit-label><?php esc_html_e('Edit text', 'salon-booking-system'); ?></span><span class="screen-reader-text">: <?php echo esc_html($sln_event['name']); ?></span></button>
					<?php endif; ?>
				</div>
			</div>
			<?php if ($sln_has($sln_event['message'])): ?>
			<?php // Hidden while closed, but still sent with the form. ?>
			<div class="sbs-sms__editor" id="<?php echo esc_attr($sln_id); ?>_editor" data-editor hidden>
				<div>
					<label for="<?php echo esc_attr($sln_id); ?>"><?php
						/* translators: %s: event, for example "New booking" */
						echo esc_html(sprintf(__('Text: %s', 'salon-booking-system'), $sln_event['name']));
					?></label>
					<textarea name="salon_settings[<?php echo esc_attr($sln_event['message']); ?>]" id="<?php echo esc_attr($sln_id); ?>" class="sln-input sln-input--textarea" rows="5" placeholder="<?php echo esc_attr(str_replace("\r\n", ' ', $sln_event['standard'])); ?>" data-standard="<?php echo esc_attr(str_replace("\r\n", "\n", $sln_event['standard'])); ?>" aria-describedby="<?php echo esc_attr($sln_id); ?>_count" data-text><?php echo esc_textarea(SLN_Service_Sms::plainText($sln_value)); ?></textarea>
					<div class="sbs-sms__tools">
						<span class="sbs-set__help"><?php esc_html_e('Add a detail:', 'salon-booking-system'); ?></span>
						<button type="button" class="sbs-sms__link" data-reset><?php esc_html_e('Use the standard text', 'salon-booking-system'); ?></button>
					</div>
					<div class="sbs-sms__tags">
						<?php foreach ($sln_tags as $sln_tag => $sln_label): ?>
						<button type="button" data-tag="<?php echo esc_attr($sln_tag); ?>"><?php echo esc_html($sln_label); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
				<div>
					<h5><?php esc_html_e('Preview', 'salon-booking-system'); ?></h5>
					<p class="sbs-set__help"><?php esc_html_e('With example details', 'salon-booking-system'); ?></p>
					<div class="sbs-sms__bubble" data-preview></div>
					<p class="sbs-sms__count" id="<?php echo esc_attr($sln_id); ?>_count" data-count></p>
					<p class="sbs-sms__note is-warning" role="status" data-long hidden></p>
					<?php if ($sln_event['key'] === 'sms_new'): ?>
					<p class="sbs-set__help"><?php esc_html_e('Customers whose booking waits for your confirmation get a fixed text instead.', 'salon-booking-system'); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
		</div>
		<?php endforeach; ?>

		<div class="sbs-sms__grid">
			<?php
			if ($sln_has('sms_new_number')) {
				SLN_Admin_SettingsSection::text('sms_new_number', $sln_s->get('sms_new_number'), array(
					'label' => __('Salon number', 'salon-booking-system'),
					'help' => $sln_general !== null
						? __('Gets a copy of new, changed and canceled bookings. Leave empty to use the number of the general settings.', 'salon-booking-system')
						: __('Gets a copy of new, changed and canceled bookings. Leave empty to message customers only.', 'salon-booking-system'),
					'class' => 'sbs-sms__field',
					'attrs' => array('aria-describedby' => 'salon_settings_sms_new_number_help'),
				));
			}
			if ($sln_has('sms_remind_interval')) {
				$sln_before = array_map('esc_html', $sln_before);
				SLN_Admin_SettingsSection::select('sms_remind_interval', $sln_general !== null ? SLN_Admin_SettingsSection::withGeneral($sln_before, isset($sln_general['sms_remind_interval']) ? $sln_general['sms_remind_interval'] : '') : $sln_before, $sln_s->get('sms_remind_interval'), array(
					'label' => __('Send the reminder', 'salon-booking-system'),
					'help' => __('If a customer has no phone number or asked for no messages, the salon number gets the reminder.', 'salon-booking-system'),
					'class' => 'sbs-sms__field',
				));
			}
			?>
		</div>
		<p class="sbs-set__help sbs-sms__tip"><?php esc_html_e('Assistants are messaged on the mobile number saved on their own page.', 'salon-booking-system'); ?></p>
		<div class="sbs-sms__sets">
			<?php $sln_set('sms_ascii_mode', __('Replace accented letters', 'salon-booking-system'), __('“è” becomes “e”. Accented letters can make a message cost more.', 'salon-booking-system'), 'ASCII mode'); ?>
		</div>
	</section>

	<section class="sbs-sms__part" aria-labelledby="sbs-sms-check">
		<h3 class="sbs-sub__title" id="sbs-sms-check"><?php esc_html_e('Phone check for new customers', 'salon-booking-system'); ?></h3>
		<div class="sbs-sms__sets">
			<?php $sln_set('sms_enabled', __('Ask new customers for a code', 'salon-booking-system'), __('The first time they register, customers type a code they receive by message. It keeps out fake bookings.', 'salon-booking-system'), 'Enable SMS verification'); ?>
		</div>
		<p class="sbs-sms__note is-warning" role="status" data-check-warning hidden><?php esc_html_e('In test mode customers do not receive the code, so new customers cannot finish booking.', 'salon-booking-system'); ?></p>
	</section>
</div>
<?php SLN_Admin_SettingsSection::close(); ?>
