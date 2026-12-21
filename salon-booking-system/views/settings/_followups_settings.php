<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Automatic follow-up and review requests in admin UI v2.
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
$sln_salon = SLN_Service_Sms::plainText($sln_s->getSalonName());
$sln_example = array('[NAME]' => 'Emma Wilson', '[SALON NAME]' => $sln_salon);
$sln_tags = array(
	'[NAME]' => __('Customer name', 'salon-booking-system'),
	'[SALON NAME]' => __('Salon name', 'salon-booking-system'),
);
$sln_sms_page = $sln_general !== null ? '#sln-sms_services' : admin_url('admin.php?page=salon-settings&tab=general&part=messages#sln-sms_services');
// The provider that really sends: an empty one of a shop means the general one.
$sln_provider = $sln_s->get('sms_provider');
if (!$sln_provider && $sln_general !== null && !empty($sln_general['sms_provider'])) {
	$sln_provider = $sln_general['sms_provider'];
}

$sln_after = array();
foreach (array('days' => array(1, 2, 3, 4, 5), 'weeks' => array(1, 2, 3), 'months' => array(1, 2, 3, 10, 23, 24)) as $sln_unit => $sln_numbers) {
	foreach ($sln_numbers as $sln_n) {
		if ($sln_unit === 'days') {
			/* translators: %d: number of days */
			$sln_label = _n('%d day after the last visit', '%d days after the last visit', $sln_n, 'salon-booking-system');
		} elseif ($sln_unit === 'weeks') {
			/* translators: %d: number of weeks */
			$sln_label = _n('%d week after the last visit', '%d weeks after the last visit', $sln_n, 'salon-booking-system');
		} else {
			/* translators: %d: number of months */
			$sln_label = _n('%d month after the last visit', '%d months after the last visit', $sln_n, 'salon-booking-system');
		}
		$sln_after["+$sln_n $sln_unit"] = esc_html(sprintf($sln_label, $sln_n));
	}
}
$sln_after['custom'] = esc_html__('2 days before the next expected visit', 'salon-booking-system');
$sln_interval = $sln_s->get('follow_up_interval');
if ($sln_interval && !isset($sln_after[$sln_interval])) {
	// A value set by the AI assistant or an add-on: keep it selected.
	$sln_after = array($sln_interval => esc_html($sln_interval)) + $sln_after;
}
if ($sln_general !== null) {
	$sln_after = SLN_Admin_SettingsSection::withGeneral($sln_after, isset($sln_general['follow_up_interval']) ? $sln_general['follow_up_interval'] : '');
}

$sln_channels = function ($prefix, $email_help, $sms_help) use ($sln_s, $sln_sms_page, $sln_provider) {
	echo '<div class="sbs-sms__sets">';
	// Sent while a switch is off, as in the classic design.
	printf('<input type="hidden" name="salon_settings[%1$s_email]" value="0"><input type="hidden" name="salon_settings[%1$s_sms]" value="0">', esc_attr($prefix));
	SLN_Admin_EntityForm::toggle(array('name' => "salon_settings[{$prefix}_email]", 'on' => $sln_s->get($prefix . '_email'), 'label' => __('Send by email', 'salon-booking-system'), 'help' => $email_help, 'attrs' => array('data-channel' => 'email')));
	SLN_Admin_EntityForm::toggle(array('name' => "salon_settings[{$prefix}_sms]", 'on' => $sln_s->get($prefix . '_sms'), 'label' => __('Send by SMS', 'salon-booking-system'), 'help' => $sms_help, 'attrs' => array('data-channel' => 'sms')));
	echo '</div>';
	if (!$sln_provider || $sln_provider === 'fake') {
		?>
		<p class="sbs-sms__note is-warning" role="status" data-sms-off hidden><?php esc_html_e('SMS is in test mode: customers do not receive these messages.', 'salon-booking-system'); ?> <a href="<?php echo esc_url($sln_sms_page); ?>"><?php esc_html_e('Set up SMS', 'salon-booking-system'); ?></a></p>
		<?php
	}
};

$sln_editor = function ($key, $title, $standard, $link_help) use ($sln_s, $sln_tags, $sln_general) {
	$id = "salon_settings_$key";
	$standard = str_replace("\r\n", "\n", $standard);
	// With a general text to fall back on, an empty field means that text.
	$empty = null;
	if ($sln_general !== null) {
		$empty = isset($sln_general[$key]) && trim($sln_general[$key]) !== '' ? str_replace("\r\n", "\n", SLN_Service_Sms::plainText($sln_general[$key])) : $standard;
		$standard = '';
	}
	?>
	<div class="sbs-sms__editor" data-editor>
		<div>
			<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></label>
			<textarea name="salon_settings[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($id); ?>" class="sln-input sln-input--textarea" rows="7" maxlength="500" placeholder="<?php echo esc_attr(str_replace("\n", ' ', $empty === null ? $standard : $empty)); ?>" data-standard="<?php echo esc_attr($standard); ?>"<?php echo $empty === null ? '' : ' data-empty="' . esc_attr($empty) . '"'; ?> aria-describedby="<?php echo esc_attr($id); ?>_count" data-text><?php echo esc_textarea(SLN_Service_Sms::plainText($sln_s->get($key))); ?></textarea>
			<div class="sbs-sms__tools">
				<span class="sbs-set__help"><?php esc_html_e('Add a detail:', 'salon-booking-system'); ?></span>
				<button type="button" class="sbs-sms__link" data-reset><?php $empty === null ? esc_html_e('Use the standard text', 'salon-booking-system') : esc_html_e('Use the general text', 'salon-booking-system'); ?></button>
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
			<p class="sbs-sms__count" id="<?php echo esc_attr($id); ?>_count" data-count></p>
			<p class="sbs-set__help"><?php echo esc_html($link_help); ?></p>
			<p class="sbs-set__help" data-long hidden><?php esc_html_e('A text this long is sent as more than one SMS, which can cost more.', 'salon-booking-system'); ?></p>
		</div>
	</div>
	<?php
};

SLN_Admin_SettingsSection::open(
	'sln-automatic_follow-up',
	__('Automatic follow-up', 'salon-booking-system'),
	__('Invite customers to book again some time after their last visit.', 'salon-booking-system')
);
?>
<div class="sbs-sms" data-followup data-example="<?php echo esc_attr(wp_json_encode($sln_example)); ?>">
	<div class="sbs-sms__status" data-status role="status">
		<span class="sbs-sms__status-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path data-icon="ok" d="M5 12l5 5 9-10"/><path data-icon="wait" d="M12 7v6M12 16.5v.01"/></svg></span>
		<p><strong data-status-title></strong><span data-status-text></span></p>
	</div>
	<section class="sbs-sms__part" aria-labelledby="sbs-followup-how">
		<h3 class="sbs-sub__title" id="sbs-followup-how"><?php esc_html_e('How and when', 'salon-booking-system'); ?></h3>
		<?php
		$sln_channels(
			'follow_up',
			__('Your salon name is the subject of the email.', 'salon-booking-system'),
			__('Only to customers with a phone number.', 'salon-booking-system')
		);
		?>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::select('follow_up_interval', $sln_after, $sln_interval, array(
				'label' => __('When to send it', 'salon-booking-system'),
				'help' => __('Messages go out once a day.', 'salon-booking-system'),
				'class' => 'sbs-sms__field',
			));
			?>
		</div>
		<p class="sbs-sms__note" role="status" data-habit hidden><?php esc_html_e('The next visit is worked out for each customer from how often they usually come.', 'salon-booking-system'); ?> <span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), __('Customer habit', 'salon-booking-system'))); ?></span></p>
	</section>
	<section class="sbs-sms__part" aria-labelledby="sbs-followup-text">
		<h3 class="sbs-sub__title" id="sbs-followup-text"><?php esc_html_e('Message', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('The same text is used for email and SMS.', 'salon-booking-system'); ?></p>
		<?php $sln_editor('follow_up_message', __('Follow-up text', 'salon-booking-system'), SLN_Admin_SettingTabs_GeneralTab::getDefaultFollowUpMessage(), __('An SMS ends with a link to your site.', 'salon-booking-system')); ?>
	</section>
</div>
<?php
SLN_Admin_SettingsSection::close();

if (!$sln_has('feedback_email')) {
	// A page that keeps only the on/off switch: the rest is the one of the general settings.
	if ($sln_has('feedback_reminder')) {
		SLN_Admin_SettingsSection::open(
			'sln-automatic_feedback_reminder',
			__('Review requests', 'salon-booking-system'),
			__('Ask customers for a review the day after their visit.', 'salon-booking-system')
		);
		echo '<div class="sbs-sms"><section class="sbs-sms__part is-first"><div class="sbs-sms__sets">';
		echo '<input type="hidden" name="salon_settings[feedback_reminder]" value="0">';
		SLN_Admin_EntityForm::toggle(array(
			'name' => 'salon_settings[feedback_reminder]',
			'on' => $sln_s->get('feedback_reminder'),
			'label' => __('Ask for reviews', 'salon-booking-system'),
			'help' => __('With the channels, review page link and text of the general settings.', 'salon-booking-system'),
			'was' => __('Automatic feedback reminder', 'salon-booking-system'),
		));
		echo '</div></section></div>';
		SLN_Admin_SettingsSection::close();
	}
	return;
}

SLN_Admin_SettingsSection::open(
	'sln-automatic_feedback_reminder',
	__('Review requests', 'salon-booking-system'),
	__('Ask customers for a review the day after their visit.', 'salon-booking-system')
);
?>
<div class="sbs-sms" data-reviews data-example="<?php echo esc_attr(wp_json_encode($sln_example)); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('sln_send_bulk_feedback')); ?>">
	<div class="sbs-sms__status" data-status role="status">
		<span class="sbs-sms__status-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path data-icon="ok" d="M5 12l5 5 9-10"/><path data-icon="wait" d="M12 7v6M12 16.5v.01"/></svg></span>
		<p><strong data-status-title></strong><span data-status-text></span></p>
	</div>
	<section class="sbs-sms__part" aria-labelledby="sbs-reviews-how">
		<h3 class="sbs-sub__title" id="sbs-reviews-how"><?php esc_html_e('How to ask', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('Each booking gets one request. Only confirmed, paid and pay-later bookings are asked.', 'salon-booking-system'); ?> <span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), __('Automatic feedback reminder', 'salon-booking-system'))); ?></span></p>
		<?php
		$sln_channels(
			'feedback',
			__('With a button that opens the review page.', 'salon-booking-system'),
			__('With a link to the review page. Only to customers with a phone number.', 'salon-booking-system')
		);
		?>
		<div class="sbs-sms__grid">
			<?php
			SLN_Admin_SettingsSection::text('custom_feedback_url', $sln_s->get('custom_feedback_url'), array(
				'label' => __('Review page link', 'salon-booking-system'),
				'help' => __('For example your Google reviews page. Leave empty to collect reviews on this site.', 'salon-booking-system'),
				'class' => 'sbs-sms__field',
				'attrs' => array('placeholder' => 'https://', 'inputmode' => 'url', 'spellcheck' => 'false', 'aria-describedby' => 'salon_settings_custom_feedback_url_help'),
			));
			SLN_Admin_SettingsSection::text('feedback_email_subject', SLN_Service_Sms::plainText($sln_s->get('feedback_email_subject')), array(
				'label' => __('Email subject', 'salon-booking-system'),
				'help' => __('Leave empty to use your salon name.', 'salon-booking-system'),
				'class' => 'sbs-sms__field',
				'attrs' => array('placeholder' => $sln_salon, 'aria-describedby' => 'salon_settings_feedback_email_subject_help'),
			));
			?>
		</div>
		<p class="sbs-sms__note" role="status" data-no-link hidden><?php esc_html_e('Without a link, customers who booked as guests are not asked: only registered customers can leave a review on this site.', 'salon-booking-system'); ?></p>
	</section>
	<section class="sbs-sms__part" aria-labelledby="sbs-reviews-text">
		<h3 class="sbs-sub__title" id="sbs-reviews-text"><?php esc_html_e('Message', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('The same text is used for email and SMS.', 'salon-booking-system'); ?></p>
		<?php $sln_editor('feedback_message', __('Review request text', 'salon-booking-system'), SLN_Admin_SettingTabs_GeneralTab::getDefaultFeedbackMessage(), __('The link to the review page is added after the text.', 'salon-booking-system')); ?>
	</section>
	<section class="sbs-sms__part" aria-labelledby="sbs-reviews-now">
		<h3 class="sbs-sub__title" id="sbs-reviews-now"><?php esc_html_e('Ask recent customers now', 'salon-booking-system'); ?></h3>
		<p class="sbs-sub__help"><?php esc_html_e('For bookings of the last 30 days that have not been asked yet. Nothing is sent until you confirm.', 'salon-booking-system'); ?></p>
		<div class="sbs-sms__actions">
			<button type="button" class="sbs-sms__button" data-check><?php esc_html_e('See how many', 'salon-booking-system'); ?></button>
			<button type="button" class="sbs-sms__button is-primary" data-send hidden></button>
		</div>
		<div role="status" data-result></div>
	</section>
</div>
<?php SLN_Admin_SettingsSection::close(); ?>
