<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * New booking email and email reminder in admin UI v2.
 * Script: js/admin/followups-settings.js. Styles: the ones of the SMS services.
 *
 * Field names and stored values are the ones of the classic design (tab_general.php).
 *
 * A page with its own copy of these settings (a Multi-Shops shop) sets $sln_scope
 * first: see SLN_Admin_SettingsSection::scope().
 *
 * @var $plugin SLN_Plugin
 */
$sln_scope = SLN_Admin_SettingsSection::scope(isset($sln_scope) ? $sln_scope : null, $plugin);
$sln_s = $sln_scope['settings'];
$sln_has = $sln_scope['has'];
$sln_general = $sln_scope['general'];
$sln_day = new SLN_DateTime('tomorrow 10:30');
$sln_example = array(
	'[NAME]' => 'Emma Wilson',
	'[SALON NAME]' => SLN_Service_Sms::plainText($sln_s->getSalonName()),
	'[DATE]' => SLN_Service_Sms::plainText($plugin->format()->date($sln_day)),
	'[TIME]' => SLN_Service_Sms::plainText($plugin->format()->time($sln_day)),
);
$sln_tags = array(
	'[NAME]' => __('Customer name', 'salon-booking-system'),
	'[SALON NAME]' => __('Salon name', 'salon-booking-system'),
	'[DATE]' => __('Date', 'salon-booking-system'),
	'[TIME]' => __('Time', 'salon-booking-system'),
);

// Older versions stored the standard text with "\r\n" spelled out.
$sln_lines = function ($text) {
	return str_replace(array('\r\n', '\n', "\r\n"), "\n", SLN_Service_Sms::plainText($text));
};

$sln_tag_buttons = function ($tags, $into) {
	?>
	<div class="sbs-sms__tags">
		<?php foreach ($tags as $sln_tag => $sln_label): ?>
		<button type="button" data-tag="<?php echo esc_attr($sln_tag); ?>" data-into="<?php echo esc_attr($into); ?>"><?php echo esc_html($sln_label); ?></button>
		<?php endforeach; ?>
	</div>
	<?php
};

$sln_editor = function ($subject_key, $key, $standard_subject, $standard) use ($sln_s, $sln_tags, $sln_lines, $sln_tag_buttons, $sln_general) {
	$subject_id = "salon_settings_$subject_key";
	$id = "salon_settings_$key";
	$standard = $sln_lines($standard);
	// With a general text to fall back on, an empty field means that text.
	$subject_empty = $text_empty = null;
	if ($sln_general !== null) {
		$subject_empty = isset($sln_general[$subject_key]) && trim($sln_general[$subject_key]) !== '' ? SLN_Service_Sms::plainText($sln_general[$subject_key]) : $standard_subject;
		$text_empty = isset($sln_general[$key]) && trim($sln_general[$key]) !== '' ? $sln_lines($sln_general[$key]) : $standard;
		$standard_subject = $standard = '';
	}
	?>
	<div class="sbs-sms__editor" data-editor>
		<div>
			<label for="<?php echo esc_attr($subject_id); ?>"><?php esc_html_e('Email subject', 'salon-booking-system'); ?></label>
			<input type="text" name="salon_settings[<?php echo esc_attr($subject_key); ?>]" id="<?php echo esc_attr($subject_id); ?>" class="sln-input sln-input--text" value="<?php echo esc_attr(SLN_Service_Sms::plainText($sln_s->get($subject_key))); ?>" placeholder="<?php echo esc_attr($subject_empty === null ? $standard_subject : $subject_empty); ?>" data-standard="<?php echo esc_attr($standard_subject); ?>"<?php if ($subject_empty !== null): ?> data-empty="<?php echo esc_attr($subject_empty); ?>"<?php endif; ?> data-subject>
			<div class="sbs-sms__tools">
				<span class="sbs-set__help"><?php esc_html_e('Add a detail:', 'salon-booking-system'); ?></span>
				<button type="button" class="sbs-sms__link" data-reset="subject"><?php $subject_empty === null ? esc_html_e('Use the standard subject', 'salon-booking-system') : esc_html_e('Use the general subject', 'salon-booking-system'); ?></button>
			</div>
			<?php $sln_tag_buttons(array_diff_key($sln_tags, array('[NAME]' => 1)), 'subject'); ?>
			<label class="sbs-sms__next" for="<?php echo esc_attr($id); ?>"><?php esc_html_e('Email text', 'salon-booking-system'); ?></label>
			<textarea name="salon_settings[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($id); ?>" class="sln-input sln-input--textarea" rows="10" placeholder="<?php echo esc_attr(str_replace("\n", ' ', $text_empty === null ? $standard : $text_empty)); ?>" data-standard="<?php echo esc_attr($standard); ?>"<?php if ($text_empty !== null): ?> data-empty="<?php echo esc_attr($text_empty); ?>"<?php endif; ?> data-text><?php echo esc_textarea($sln_lines($sln_s->get($key))); ?></textarea>
			<div class="sbs-sms__tools">
				<span class="sbs-set__help"><?php esc_html_e('Add a detail:', 'salon-booking-system'); ?></span>
				<button type="button" class="sbs-sms__link" data-reset="text"><?php $text_empty === null ? esc_html_e('Use the standard text', 'salon-booking-system') : esc_html_e('Use the general text', 'salon-booking-system'); ?></button>
			</div>
			<?php $sln_tag_buttons($sln_tags, 'text'); ?>
		</div>
		<div>
			<h5><?php esc_html_e('Preview', 'salon-booking-system'); ?></h5>
			<p class="sbs-set__help"><?php esc_html_e('With example details', 'salon-booking-system'); ?></p>
			<div class="sbs-sms__mail">
				<strong data-preview-subject></strong>
				<div data-preview></div>
			</div>
			<p class="sbs-set__help"><?php esc_html_e('Your logo, the booking details and the buttons to manage the booking are added around the text.', 'salon-booking-system'); ?></p>
		</div>
	</div>
	<?php
};

SLN_Admin_SettingsSection::open(
	'sln-email_new_booking',
	__('New booking email', 'salon-booking-system'),
	__('The email customers get as soon as they book.', 'salon-booking-system')
);
?>
<div class="sbs-sms" data-email="new" data-example="<?php echo esc_attr(wp_json_encode($sln_example)); ?>">
	<section class="sbs-sms__part is-first" aria-labelledby="sbs-newmail-text">
		<h3 class="sbs-sub__title" id="sbs-newmail-text"><?php esc_html_e('Message', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('If a booking waits for your confirmation, the email says so under your text.', 'salon-booking-system'); ?> <span class="sbs-set__was"><?php
			/* translators: %s: name the option had in older versions */
			echo esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), __('New booking email notification to customer', 'salon-booking-system')));
		?></span></p>
		<?php
		$sln_editor(
			'email_nb_subject',
			'new_booking_message',
			SLN_Admin_SettingTabs_GeneralTab::DEFAULT_NEW_BOOKING_SUBJECT,
			SLN_Admin_SettingTabs_GeneralTab::DEFAULT_BOOKING_EMAIL
		);
		?>
	</section>
	<?php if ($sln_has('disable_new_user_welcome_email')): ?>
	<section class="sbs-sms__part" aria-labelledby="sbs-newmail-account">
		<h3 class="sbs-sub__title" id="sbs-newmail-account"><?php esc_html_e('New accounts', 'salon-booking-system'); ?></h3>
		<div class="sbs-sms__sets">
			<?php
			SLN_Admin_EntityForm::toggle(array(
				'name' => 'salon_settings[disable_new_user_welcome_email]',
				'on' => $sln_s->get('disable_new_user_welcome_email'),
				'reverse' => true,
				'label' => __('Send a welcome email to new customers', 'salon-booking-system'),
				'help' => __('When an account is created, the customer gets a link to choose a password and the site administrator gets a notice.', 'salon-booking-system'),
				'was' => __('Disable new user welcome email', 'salon-booking-system'),
			));
			?>
		</div>
	</section>
	<?php endif; ?>
</div>
<?php
SLN_Admin_SettingsSection::close();

$sln_before = array();
foreach (SLN_Func::getIntervalItemsShort() as $sln_key => $sln_label) {
	/* translators: %s: length of time, for example "24 hours" */
	$sln_before[$sln_key] = esc_html(sprintf(__('%s before', 'salon-booking-system'), $sln_label));
}
$sln_interval = $sln_s->get('email_remind_interval');
if ($sln_interval && !isset($sln_before[$sln_interval])) {
	// A value set by the AI assistant or an add-on: keep it selected.
	$sln_before = array($sln_interval => esc_html($sln_interval)) + $sln_before;
}
if ($sln_general !== null) {
	$sln_before = SLN_Admin_SettingsSection::withGeneral($sln_before, isset($sln_general['email_remind_interval']) ? $sln_general['email_remind_interval'] : '');
}

SLN_Admin_SettingsSection::open(
	'sln-email_services',
	__('Email reminder', 'salon-booking-system'),
	__('Remind customers of their appointment by email.', 'salon-booking-system')
);
?>
<div class="sbs-sms" data-email="reminder" data-example="<?php echo esc_attr(wp_json_encode($sln_example)); ?>">
	<div class="sbs-sms__status" data-status role="status">
		<span class="sbs-sms__status-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path data-icon="ok" d="M5 12l5 5 9-10"/><path data-icon="wait" d="M12 7v6M12 16.5v.01"/></svg></span>
		<p><strong data-status-title></strong><span data-status-text></span></p>
	</div>
	<section class="sbs-sms__part" aria-labelledby="sbs-remindmail-when">
		<h3 class="sbs-sub__title" id="sbs-remindmail-when"><?php esc_html_e('When to send it', 'salon-booking-system'); ?></h3>
		<div class="sbs-sms__sets">
			<input type="hidden" name="salon_settings[email_remind]" value="0">
			<?php
			SLN_Admin_EntityForm::toggle(array(
				'name' => 'salon_settings[email_remind]',
				'on' => $sln_s->get('email_remind'),
				'label' => __('Send a reminder by email', 'salon-booking-system'),
				'help' => __('For confirmed, paid and pay-later bookings.', 'salon-booking-system'),
				'was' => __('Remind the appointment to the client with an Email', 'salon-booking-system'),
			));
			?>
		</div>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::select('email_remind_interval', $sln_before, $sln_interval, array(
				'label' => __('Send the reminder', 'salon-booking-system'),
				'help' => __('Whoever books later than this gets the reminder soon after booking.', 'salon-booking-system'),
				'class' => 'sbs-sms__field',
			));
			?>
		</div>
	</section>
	<section class="sbs-sms__part" aria-labelledby="sbs-remindmail-text">
		<h3 class="sbs-sub__title" id="sbs-remindmail-text"><?php esc_html_e('Message', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('The same text is also used in the email customers get when their booking is changed, even with reminders off.', 'salon-booking-system'); ?></p>
		<?php
		$sln_editor(
			'email_subject',
			'booking_update_message',
			SLN_Admin_SettingTabs_GeneralTab::DEFAULT_REMINDER_SUBJECT,
			SLN_Admin_SettingTabs_GeneralTab::DEFAULT_BOOKING_EMAIL
		);
		?>
	</section>
</div>
<?php SLN_Admin_SettingsSection::close(); ?>
