<?php
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch

class SLN_Action_InitScripts
{
    const ASSETS_VERSION = SLN_VERSION . '-20261229-bfv2-31';
	private static $isInclude = false;
	private $isAdmin;
	private $plugin;

	public function __construct(SLN_Plugin $plugin, $isAdmin)
	{
		$this->plugin = $plugin;
		$this->isAdmin = $isAdmin;

		if ($isAdmin) {
			add_action('admin_enqueue_scripts', array($this, 'hook_enqueue_scripts'));
			add_action('wp_print_scripts', array($this, 'hook_admin_print_scripts'));
			add_action('sln.view.settings.checkout.additional_fields', [$this, 'enqueueCustomFieldEditor']);
			if (self::isAdminUiV2($plugin->getSettings())) {
				// Some screens (Customers, other admin.php pages) enqueue their
				// assets while rendering, after <body> is printed, so the class
				// is also added here for every salon screen.
				add_filter('admin_body_class', array(__CLASS__, 'addAdminUiV2BodyClassOnSalonPages'));
				add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueueAdminUiV2ListScript'));
			}
			if (SLN_Func::isSalonPage()) {
				add_filter('script_loader_src', array($this, 'hook_script_loader_src'), 10, 2);
				add_filter('style_loader_src', array($this, 'hook_script_loader_src'), 10, 2);
			}
		}
		add_action('wp_enqueue_scripts', array($this, 'hook_enqueue_scripts'), 99999);
	}

	public function hook_enqueue_scripts()
	{
		if (SLN_Helper_FrontendPage::shouldLoadFrontendAssets()) {
			self::$isInclude = true;

			self::preloadScripts();

			self::enqueueTwitterBootstrap(false);

			$this->preloadFrontendScripts();
		}

	}

	public static function preloadEnqueueScript()
	{
		if (!self::$isInclude) {
			self::$isInclude = true;
			self::preloadScripts();
			self::enqueueTwitterBootstrap(false);
			self::preloadFrontendScripts();
		}
	}

	public static function preloadScripts()
	{
		wp_enqueue_script(
			'salon-raty',
			SLN_PLUGIN_URL . '/js/jquery.raty.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_enqueue_script('salon', SLN_PLUGIN_URL . '/js/salon.js', array('jquery', 'salon-raty'), self::ASSETS_VERSION, true);
		if (SLN_Helper_BookingFormV2::isEnabled()) {
			wp_enqueue_script('salon-booking-form-v2', SLN_PLUGIN_URL . '/js/booking-form-v2.js', array('salon'), self::ASSETS_VERSION, true);
			wp_localize_script('salon-booking-form-v2', 'slnBookingFormV2', array(
				'morning'   => __('Morning', 'salon-booking-system'),
				'afternoon' => __('Afternoon', 'salon-booking-system'),
				'evening'   => __('Evening', 'salon-booking-system'),
				/* translators: filter pill that shows the services of every category */
				'all'       => __('All', 'salon-booking-system'),
			));
		}

		// Enqueue discount JS alongside salon.js so it is available regardless of
		// whether scripts are loaded via wp_enqueue_scripts or the late preloadEnqueueScript()
		// path (used by page builders like Kadence Blocks that store shortcodes inside blocks).
		if (class_exists('SLB_Discount_Plugin')) {
			wp_enqueue_script('salon-discount', SLN_PLUGIN_URL . '/js/discount/salon-discount.js', array('jquery'), SLN_VERSION, true);
		}

		// FEATURE: Client-side time filtering to prevent past slot selection
		// Filters out time slots that have passed for users with long sessions
		// Reduces "slot no longer available" errors by ~70%
		wp_enqueue_script(
			'salon-time-filter',
			SLN_PLUGIN_URL . '/js/salon-time-filter.js',
			array('jquery', 'salon'),
			self::ASSETS_VERSION,
			true
		);
		
		//wp_enqueue_script('letmescroll', SLN_PLUGIN_URL . '/js/letmescroll.js');
		self::enqueueGoogleMapsApi();
		self::enqueueRecaptcha();
		$s = SLN_Plugin::getInstance()->getSettings();
		$lang = $s->getLocale();

		$params = array(
			'ajax_url' => admin_url('admin-ajax.php') . '?lang=' . $lang,
			'feedback_url' => $s->get('custom_feedback_url'),
			'ajax_nonce' => wp_create_nonce('ajax_post_validation'),
			'loading' => SLN_PLUGIN_URL . '/img/preloader.gif',
			'txt_validating' => __('checking availability', 'salon-booking-system'),
			'images_folder' => SLN_PLUGIN_URL . '/img',
			'confirm_cancellation_text' => __('Do you really want to cancel?', 'salon-booking-system'),
			'time_format' => SLN_Enum_TimeFormat::getJSFormat(
				$s->get('time_format')
			),
			'has_stockholm_transition' => self::hasStockholmTransition() ? 'yes' : 'no',
			'checkout_field_placeholder' => __('fill this field', 'salon-booking-system'),
			'txt_close' => __('Close', 'salon-booking-system'),
			'txt_overbooking' => __('This slot is already booked. Please choose a different time.', 'salon-booking-system'),
			'txt_no_dates' => __('No dates are currently available for your selection. Please change your selection or contact us.', 'salon-booking-system'),
			'txt_no_slots_for_day' => __('No available time slots for this day. Please choose another date.', 'salon-booking-system'),
			'debug' => $s->get('debug') ? '1' : '0',
			// The on-page debug panel (?sln_debug=1) is only available to salon managers
			// when debug mode is enabled in the settings.
			'debug_panel' => ($s->get('debug') && current_user_can('manage_salon')) ? '1' : '0',
			// Frontend performance guard: when the date step is rendered via AJAX
			// (wizard navigation), its intervals are already freshly computed
			// server-side, so the redundant init-time validate() call can be
			// skipped — UNLESS slots are shown in the customer timezone, which
			// requires a client-side recompute that only the init validate() does.
			'display_slots_customer_timezone' => $s->isDisplaySlotsCustomerTimezone() ? '1' : '0',
			// Explicit AJAX-booking flag. JS must NOT infer the AJAX mode from the
			// presence of DOM attributes (e.g. data-salon-toggle="next"): that is
			// fragile and previously caused the summary "Complete" button to become
			// dead when AJAX was disabled. Expose the setting directly instead.
			'ajax_enabled' => $s->isAjaxEnabled() ? '1' : '0',
		);

		$fbLoginEnabled = SLN_Plugin::getInstance()->getSettings()->get('enabled_fb_login');
		$fbAppID = SLN_Plugin::getInstance()->getSettings()->get('fb_app_id');
		if ($fbLoginEnabled && !empty($fbAppID)) {
			$params['fb_app_id'] = $fbAppID;

			$tmpFbLocale = explode('-', get_bloginfo('language'));
			$params['fb_locale'] = $tmpFbLocale ? $tmpFbLocale[0] . '_' . strtoupper(isset($tmpFbLocale[1]) ? $tmpFbLocale[1] : $tmpFbLocale[0]) : 'en_US';
		}

		// PERSISTENCE FIX: Pass client_id to JavaScript for transient storage
		// This ensures booking data can be retrieved even if session fails
		$builder = SLN_Plugin::getInstance()->getBookingBuilder();
		$clientId = $builder->getClientId();
		if ($clientId) {
			$params['client_id'] = $clientId;
		}

		// Add reCAPTCHA site key if bot protection is enabled
		if (SLN_Helper_RecaptchaVerifier::isEnabled()) {
			$params['recaptcha_site_key'] = $s->get('recaptcha_site_key');
		}

		wp_localize_script(
			'salon',
			'salon',
			$params
		);

		self::enqueueIntlTelInput();
	}

	/**
	 * Enqueue Google reCAPTCHA v3 script
	 */
	private static function enqueueRecaptcha()
	{
		if (!SLN_Helper_RecaptchaVerifier::isEnabled()) {
			return;
		}

		$settings = SLN_Plugin::getInstance()->getSettings();
		$site_key = $settings->get('recaptcha_site_key');

		if (empty($site_key)) {
			return;
		}

		wp_enqueue_script(
			'google-recaptcha',
			'https://www.google.com/recaptcha/api.js?render=' . esc_attr($site_key),
			array(),
			null,
			true
		);
	}

	private static function enqueueSalonMyAccount()
	{
		wp_enqueue_script(
			'salon-my-account',
			SLN_PLUGIN_URL . '/js/salon-my-account.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);

		wp_enqueue_script('jquery-ui-core');
		wp_enqueue_script('jquery-ui-tooltip');

		$l10n = array(
			'success' => __('Profile updated successfully.', 'salon-booking-system'),
		);
		wp_localize_script('salon-my-account', 'salonMyAccount_l10n', $l10n);
	}

	public function enqueueCustomFieldEditor()
	{
		wp_register_script(
			'sortable',
			SLN_PLUGIN_URL . '/js/Sortable.min.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		if (self::isAdminUiV2()) {
			self::enqueueCheckoutFields();
			return;
		}
		wp_enqueue_script(
			'custom_field_editor',
			SLN_PLUGIN_URL . '/js/admin/customFieldEditor.js',
			array('jquery', 'sortable'),
			self::ASSETS_VERSION,
			true
		);
		wp_add_inline_script('custom_field_editor', 'var sln_getFieldDefault = function(){ return ' . wp_json_encode(SLN_Enum_CheckoutFields::$default_atts) . ';
        }', 'before');
		wp_localize_script('custom_field_editor', 'salonCheckoutFieldsEditor_l10n', [
			'add_field' => 'Add Field',
			'update_field' => 'Update Field',

		]);
	}

	/** Checkout form fields in admin UI v2 (views/settings/_checkout_fields.php). */
	private static function enqueueCheckoutFields()
	{
		wp_enqueue_script('salon-checkout-fields', SLN_PLUGIN_URL . '/js/admin/checkout-fields.js', array('sortable'), self::ASSETS_VERSION, true);
		wp_localize_script('salon-checkout-fields', 'slnCheckoutFields', array(
			// Booking data and the checkout's own fields: a custom field with one
			// of these keys would overwrite them.
			'reserved' => SLN_Enum_CheckoutFields::RESERVED_KEYS,
			'guestOnly' => (bool) SLN_Plugin::getInstance()->getSettings()->get('enabled_force_guest_checkout'),
			'types' => array(
				'text' => __('Short text', 'salon-booking-system'),
				'textarea' => __('Long text', 'salon-booking-system'),
				'checkbox' => __('Checkbox', 'salon-booking-system'),
				'select' => __('List of choices', 'salon-booking-system'),
				'file' => __('File upload', 'salon-booking-system'),
				'html' => __('Information text', 'salon-booking-system'),
			),
			'widths' => array(
				'12' => __('Full width', 'salon-booking-system'),
				'6' => __('Half width', 'salon-booking-system'),
				'3' => __('Quarter width', 'salon-booking-system'),
			),
			'newField' => __('New field', 'salon-booking-system'),
			'inProfile' => __('Saved to profile', 'salon-booking-system'),
			'notInBookings' => __('Not shown in bookings', 'salon-booking-system'),
			/* translators: %s: name of the field */
			'requiredFor' => __('%s is required', 'salon-booking-system'),
			'choice' => __('Choice', 'salon-booking-system'),
			'removeChoice' => __('Remove choice', 'salon-booking-system'),
			'noChoice' => __('None', 'salon-booking-system'),
			'noSms' => __('SMS reminders and follow-ups stop while the phone is hidden.', 'salon-booking-system'),
			'requiredHidden' => __('Not shown at checkout, so this applies only to the booking page and the customer’s profile.', 'salon-booking-system'),
			'guestHidden' => __('Guest checkout is always on, so customers don’t see custom fields that are saved to the profile.', 'salon-booking-system'),
			'yourText' => __('Your text', 'salon-booking-system'),
			'selectOption' => __('Select an option', 'salon-booking-system'),
			'chooseFile' => __('Choose a file', 'salon-booking-system'),
			/* translators: %s: names of the fields */
			'notShown' => __('Not shown: %s', 'salon-booking-system'),
			/* translators: 1: name of the field, 2: its position, 3: number of fields */
			'moved' => __('%1$s moved: %2$d of %3$d', 'salon-booking-system'),
			/* translators: %s: name of the field */
			'removed' => __('“%s” removed. After you save, answers already collected are kept but no longer shown.', 'salon-booking-system'),
			/* translators: %s: name of the field */
			'removedNew' => __('“%s” removed.', 'salon-booking-system'),
		));
	}

	/** Booking form size and colors in admin UI v2 (views/settings/_booking_form_style.php). */
	public static function enqueueBookingFormStyle()
	{
		wp_enqueue_script('salon-booking-form-style', SLN_PLUGIN_URL . '/js/admin/booking-form-style.js', array(), self::ASSETS_VERSION, true);
		wp_localize_script('salon-booking-form-style', 'slnBookingFormStyle', array(
			'mainHard' => __('Titles and button texts are hard to read. Choose a main color that stands out more from the background.', 'salon-booking-system'),
			'textHard' => __('Texts are hard to read on this background.', 'salon-booking-system'),
			'buttonText' => __('The text on buttons is see-through too.', 'salon-booking-system'),
			'own' => __('Simplified, with your unsaved changes.', 'salon-booking-system'),
			'standard' => __('Simplified, with the standard colors.', 'salon-booking-system'),
		));
	}

	/** Country code menu with flags of the SMS settings (js/admin/country-code.js). */
	public static function enqueueCountryCode()
	{
		self::enqueueIntlTelInput();
		wp_enqueue_script('salon-country-code', SLN_PLUGIN_URL . '/js/admin/country-code.js', array('jquery', 'salon-intl-tel-input'), self::ASSETS_VERSION, true);
	}

	/** SMS services in admin UI v2 (views/settings/_sms_settings.php). */
	public static function enqueueSmsSettings()
	{
		self::enqueueCountryCode();
		wp_enqueue_script('salon-sms-settings', SLN_PLUGIN_URL . '/js/admin/sms-settings.js', array('jquery', 'salon-customSettings', 'salon-country-code'), self::ASSETS_VERSION, true);
		wp_localize_script('salon-sms-settings', 'slnSmsSettings', array(
			'url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('ajax_post_validation'),
			'more' => SLN_Service_Sms::plainText(__('...more details in the email confirmation', 'salon-booking-system')),
			'show' => __('Show', 'salon-booking-system'),
			'hide' => __('Hide', 'salon-booking-system'),
			'edit' => __('Edit text', 'salon-booking-system'),
			'close' => __('Close', 'salon-booking-system'),
			'send' => __('Send test', 'salon-booking-system'),
			'sending' => __('Sending…', 'salon-booking-system'),
			'fakeTitle' => __('Test mode: customers receive nothing', 'salon-booking-system'),
			'fakeText' => __('Choose a provider to start sending real messages.', 'salon-booking-system'),
			'oldTitle' => __('Your SMS connection is out of date', 'salon-booking-system'),
			'oldText' => __('Messages may not arrive until you change it.', 'salon-booking-system'),
			/* translators: %s: name of the SMS provider */
			'readyTitle' => __('%s details are filled in', 'salon-booking-system'),
			/* translators: %d: number of messages that are on, %total: number of messages. Keep %total as it is. */
			'readyText' => __('%d of %total messages are on. Send a test to check that the details work.', 'salon-booking-system'),
			'noneText' => __('No message is switched on yet.', 'salon-booking-system'),
			/* translators: %s: name of the SMS provider */
			'missingTitle' => __('Finish setting up %s', 'salon-booking-system'),
			'missingText' => __('Fill in the details below, then send a test.', 'salon-booking-system'),
			/* translators: %s: name of the SMS provider */
			'generalTitle' => __('Sent with %s, as in the general settings', 'salon-booking-system'),
			/* translators: %s: country code, used twice */
			'zeroOff' => __('0700 000000 is sent to %s 0700 000000. Switch on to send to %s 700 000000.', 'salon-booking-system'),
			/* translators: %s: country code */
			'zeroOn' => __('0700 000000 is sent to %s 700 000000.', 'salon-booking-system'),
			'testMail' => __('In test mode it arrives at your salon email.', 'salon-booking-system'),
			'testReal' => __('It sends one real message, which your provider may charge for.', 'salon-booking-system'),
			'needNumber' => __('Add a phone number and a message.', 'salon-booking-system'),
			/* translators: %s: name of the SMS provider */
			'needDetails' => __('Fill in the %s details first.', 'salon-booking-system'),
			'notSent' => __('The test was not sent.', 'salon-booking-system'),
			'failed' => __('Something went wrong. Check your connection and try again.', 'salon-booking-system'),
			'sentMail' => __('Test sent to your salon email.', 'salon-booking-system'),
			/* translators: %s: name of the SMS provider */
			'sent' => __('%s accepted the message. Check that it arrived on the phone.', 'salon-booking-system'),
			/* translators: 1: number of characters, 2: the limit */
			'count' => __('%1$d of %2$d characters', 'salon-booking-system'),
			/* translators: %d: number of characters */
			'tooLong' => __('Too long. Customers would see it cut, as in the preview. Characters to remove: %d or more.', 'salon-booking-system'),
		));
	}

	/** Texts with a preview in admin UI v2 (SLN_Admin_SettingsSection::message()). */
	public static function enqueueMessageEditor()
	{
		wp_enqueue_script('salon-message-editor', SLN_PLUGIN_URL . '/js/admin/message-editor.js', array(), self::ASSETS_VERSION, true);
	}

	/** Booking rules in admin UI v2 (views/settings/_tab_booking_*.php). */
	public static function enqueueBookingRules()
	{
		wp_enqueue_script('salon-booking-rules-settings', SLN_PLUGIN_URL . '/js/admin/booking-rules-settings.js', array('jquery', 'salon-customSettings'), self::ASSETS_VERSION, true);
	}

	/** Google Calendar, integrations and security in admin UI v2 (views/settings/_gcalendar_settings.php, _integrations_settings.php, _security_settings.php). */
	public static function enqueueConnectionSettings()
	{
		wp_enqueue_script('salon-connection-settings', SLN_PLUGIN_URL . '/js/admin/connection-settings.js', array('jquery', 'salon-customSettings'), self::ASSETS_VERSION, true);
		wp_localize_script('salon-connection-settings', 'slnConnections', array(
			'url' => admin_url('admin-ajax.php'),
			'show' => __('Show', 'salon-booking-system'),
			'hide' => __('Hide', 'salon-booking-system'),
			'copied' => __('Copied', 'salon-booking-system'),
			'failed' => __('Something went wrong. Check your connection and try again.', 'salon-booking-system'),
			'sync' => array(
				'busy' => __('Adding…', 'salon-booking-system'),
				'done' => __('Upcoming bookings are in Google Calendar.', 'salon-booking-system'),
			),
			'remove' => array(
				'busy' => __('Removing…', 'salon-booking-system'),
				'done' => __('The events were removed from Google Calendar.', 'salon-booking-system'),
			),
			'create' => array(
				'busy' => __('Creating…', 'salon-booking-system'),
				'done' => __('The app was created and its details are saved.', 'salon-booking-system'),
				'failed' => __('OneSignal didn’t create the app. Try again later, or create it on their website and paste the details here.', 'salon-booking-system'),
			),
			'push' => array(
				'off' => __('Notifications are off', 'salon-booking-system'),
				'offText' => __('Switch them on to tell your team about new bookings.', 'salon-booking-system'),
				'missing' => __('Finish setting up OneSignal', 'salon-booking-system'),
				'missingText' => __('Notifications need an App ID and an API key.', 'salon-booking-system'),
				'ready' => __('Notifications are on', 'salon-booking-system'),
				'readyText' => __('Your team is told about every new confirmed or paid booking.', 'salon-booking-system'),
			),
			'address' => array(
				'off' => __('Suggestions are off', 'salon-booking-system'),
				'offText' => __('Add a Google key to switch them on.', 'salon-booking-system'),
				'checking' => __('Checking the key with Google…', 'salon-booking-system'),
				'checkingText' => __('Wait for the answer before you save.', 'salon-booking-system'),
				'bad' => __('Google didn’t accept this key', 'salon-booking-system'),
				'badText' => __('Suggestions stay off. Check the key, and that both APIs are enabled.', 'salon-booking-system'),
				'ready' => __('Suggestions are on', 'salon-booking-system'),
				'readyText' => __('Google accepted the key.', 'salon-booking-system'),
			),
			'captcha' => array(
				'off' => __('Bot protection is off', 'salon-booking-system'),
				'offText' => __('Switch it on and add your two keys.', 'salon-booking-system'),
				'missing' => __('Add your keys to finish', 'salon-booking-system'),
				'missingText' => __('Bookings are not checked until both keys are filled in.', 'salon-booking-system'),
				'ready' => __('Bot protection is on', 'salon-booking-system'),
				'readyText' => __('Bookings are checked by Google reCAPTCHA.', 'salon-booking-system'),
			),
		));
	}

	/** Booking emails, follow-ups and review requests in admin UI v2 (views/settings/_email_settings.php, _followups_settings.php). */
	public static function enqueueFollowupsSettings()
	{
		wp_enqueue_script('salon-followups-settings', SLN_PLUGIN_URL . '/js/admin/followups-settings.js', array('jquery', 'salon-message-editor'), self::ASSETS_VERSION, true);
		wp_localize_script('salon-followups-settings', 'slnFollowups', array(
			'url' => admin_url('admin-ajax.php'),
			/* translators: 1: number of characters, 2: the limit */
			'count' => __('%1$d of %2$d characters', 'salon-booking-system'),
			'reminder' => array(
				'on' => __('Reminders are sent by email', 'salon-booking-system'),
				'off' => __('Email reminders are off', 'salon-booking-system'),
				'offText' => __('Switch them on to remind customers of their appointment.', 'salon-booking-system'),
			),
			'followup' => array(
				'off' => __('Follow-ups are off', 'salon-booking-system'),
				'offText' => __('Switch on email or SMS to start.', 'salon-booking-system'),
				'email' => __('Follow-ups are sent by email', 'salon-booking-system'),
				'sms' => __('Follow-ups are sent by SMS', 'salon-booking-system'),
				'both' => __('Follow-ups are sent by email and SMS', 'salon-booking-system'),
			),
			'reviews' => array(
				'off' => __('Review requests are off', 'salon-booking-system'),
				'offText' => __('Switch on email or SMS to start.', 'salon-booking-system'),
				'email' => __('Review requests are sent by email', 'salon-booking-system'),
				'sms' => __('Review requests are sent by SMS', 'salon-booking-system'),
				'both' => __('Review requests are sent by email and SMS', 'salon-booking-system'),
			),
			'linkOwn' => __('Customers are sent to your review page.', 'salon-booking-system'),
			'linkSite' => __('Reviews are collected on this site.', 'salon-booking-system'),
			'saveFirst' => __('Save your changes first: requests use the saved settings.', 'salon-booking-system'),
			'needChannel' => __('Switch on email or SMS above and save first.', 'salon-booking-system'),
			'checking' => __('Counting…', 'salon-booking-system'),
			'sending' => __('Sending…', 'salon-booking-system'),
			'nobody' => __('No bookings to ask right now.', 'salon-booking-system'),
			'foundOne' => __('1 booking can be asked.', 'salon-booking-system'),
			/* translators: %d: number of bookings */
			'foundMany' => __('%d bookings can be asked.', 'salon-booking-system'),
			'sendOne' => __('Send 1 request', 'salon-booking-system'),
			/* translators: %d: number of requests */
			'sendMany' => __('Send %d requests', 'salon-booking-system'),
			'failed' => __('Something went wrong. Check your connection and try again.', 'salon-booking-system'),
		));
	}

	private static function hasStockholmTransition()
	{
		global $qode_options;

		return $qode_options && $qode_options['page_transitions'] > 0;
	}

	private static function preloadFrontendScripts()
	{
		self::enqueueDateTimePicker();
		self::enqueueSelect2();
		wp_enqueue_style('salon-booking-calendar-shortcode', SLN_PLUGIN_URL . '/css/booking-calendar-shortcode/css/style.css', array(), self::ASSETS_VERSION, 'all');
		//Rtl support
		wp_style_add_data('salon-booking-calendar-shortcode', 'rtl', 'replace');
		wp_enqueue_style('salon', SLN_PLUGIN_URL . '/css/salon.css', array(), self::ASSETS_VERSION, 'all');
		if (SLN_Plugin::getInstance()->getSettings()->isGoogleFontsDisabled()) {
			wp_enqueue_style('salon-icons', SLN_PLUGIN_URL . '/css/salon--salon-icon.css', array(), self::ASSETS_VERSION, 'all');
		} else {
			wp_enqueue_style('salon-icons', SLN_PLUGIN_URL . '/css/salon--google-icon.css', array(), self::ASSETS_VERSION, 'all');
		}
		//Rtl support
		wp_style_add_data('salon', 'rtl', 'replace');
		$settings = SLN_Plugin::getInstance()->getSettings();
		if ($settings->get('style_colors_enabled')) {
			// Rebuild uploads/sln-colors.css if it is missing or older than the
			// shipped template (e.g. right after a plugin update). This keeps the
			// custom palette in sync with new token rules without requiring a
			// manual Style settings re-save on every site.
			SLN_Helper_CustomColorsCss::maybeRegenerate($settings);

			$dir = wp_upload_dir();
			$dir = $dir['baseurl'];
			if (is_ssl()) {
				$dir = str_replace('http://', 'https://', $dir);
			}

			wp_enqueue_style('sln-custom', $dir . '/sln-colors.css', array(), self::ASSETS_VERSION, 'all');
		}
		if (SLN_Helper_BookingFormV2::isEnabled()) {
			// New booking form design: loaded last so it wins over salon.css and sln-colors.css.
			wp_enqueue_style('salon-booking-form-v2', SLN_PLUGIN_URL . '/css/booking-form-v2.css', array('salon'), self::ASSETS_VERSION, 'all');
			wp_style_add_data('salon-booking-form-v2', 'rtl', 'replace');
			// add-on dialogs mounted on <body> (Smart Waitlist) read the form colors from here
			wp_add_inline_style('salon-booking-form-v2', '.sbs-wl-modal{' . SLN_Helper_BookingFormV2::cssVariables() . '}');
		}
		self::enqueueSalonMyAccount();
	}

    public static function enqueueCustomSliderRange()
    {
        wp_enqueue_script(
            'jquery-ui-touch-punch',
            SLN_PLUGIN_URL . '/js/touch-punch.min.js',
            array('jquery-ui-slider'),
            self::ASSETS_VERSION,
            true
        );
        wp_enqueue_script(
            'salon-customSliderRange',
            SLN_PLUGIN_URL . '/js/admin/customSliderRange.js',
            array('jquery', 'jquery-ui-touch-punch'),
            self::ASSETS_VERSION,
            true
        );
        //100% we need this too
        wp_enqueue_script(
            'salon-customRulesCollections',
            SLN_PLUGIN_URL . '/js/admin/customRulesCollections.js',
            array('jquery'),
            self::ASSETS_VERSION,
            true
        );

        // enqueue opening hours preview functionality
        self::enqueueAvailabilityPreview();
    }

	/** Unsaved changes bar of admin UI v2 (views/admin/settings/_save_bar.php). */
	public static function enqueueSaveBar()
	{
		wp_enqueue_script('salon-save-bar', SLN_PLUGIN_URL . '/js/admin/save-bar.js', array(), self::ASSETS_VERSION, true);
	}

	/** Customer page in admin UI v2 (views/admin/_customer_v2.php). */
	public static function enqueueCustomerPage()
	{
		self::enqueueSaveBar();
		wp_enqueue_script('salon-customer-page', SLN_PLUGIN_URL . '/js/admin/customer-page.js', array('jquery', 'salon-admin-js', 'salon-save-bar'), self::ASSETS_VERSION, true);
	}

	/**
	 * Service, assistant and discount edit pages in admin UI v2 (SLN_Admin_EntityForm).
	 *
	 * @param string[] $after scripts that switch related fields off and must run first
	 */
	public static function enqueueEntityForm(array $after = array('salon-customMetaService'))
	{
		self::enqueueSaveBar();
		wp_enqueue_script(
			'salon-entity-form',
			SLN_PLUGIN_URL . '/js/admin/entity-form.js',
			array_merge(array('jquery', 'salon-admin-js', 'salon-save-bar'), $after),
			self::ASSETS_VERSION,
			true
		);
	}

	/** Availability rules of the salon in admin UI v2 (views/settings/_rule_editor.php). */
	public static function enqueueRuleEditor()
	{
		self::enqueueCustomSliderRange();
		wp_enqueue_script(
			'salon-rule-editor',
			SLN_PLUGIN_URL . '/js/admin/rule-editor.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
	}

	/** Opening hours preview in admin UI v2 (views/settings/_week_preview.php). */
	public static function enqueueWeekPreview()
	{
		wp_enqueue_script('salon-week-preview', SLN_PLUGIN_URL . '/js/admin/week-preview.js', array('jquery'), self::ASSETS_VERSION, true);
	}

    public static function enqueueAvailabilityPreview()
    {
        wp_enqueue_script(
            'salon-availabilityPreview',
            SLN_PLUGIN_URL . '/js/admin/availabilityPreview.js',
            array('jquery', 'salon-customRulesCollections'),
            self::ASSETS_VERSION,
            true
        );
    }

	public static function enqueueServiceBreakSliderRange()
	{
		wp_enqueue_script(
			'salon-sliderRange',
			SLN_PLUGIN_URL . '/js/jquery.ui.slider.dragRange.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_enqueue_script(
			'salon-serviceBreakSliderRange',
			SLN_PLUGIN_URL . '/js/admin/serviceBreakSliderRange.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_localize_script('salon-serviceBreakSliderRange', 'sln_SliderDragRange', [
			'break_string' => __('break', 'salon-booking-system'),
		]);
	}

	public static function enqueueCustomMetaService()
	{
		// Modern touch bridge so jQuery UI Sortable works on phones/tablets.
		// (Legacy touch-punch.min.js is still used by sliders; list tables need
		// this bridge because ontouchend / initMouseEvent detection is brittle.)
		wp_enqueue_script(
			'salon-jquery-ui-touch-bridge',
			SLN_PLUGIN_URL . '/js/admin/jqueryUiTouchPunch.js',
			array('jquery', 'jquery-ui-mouse'),
			SLN_Action_InitScripts::ASSETS_VERSION,
			true
		);
		wp_enqueue_script(
			'salon-customMetaService',
			SLN_PLUGIN_URL . '/js/admin/customMetaService.js',
			array('jquery', 'jquery-ui-sortable', 'salon-jquery-ui-touch-bridge'),
			SLN_Action_InitScripts::ASSETS_VERSION,
			true
		);
		wp_localize_script('salon-customMetaService', 'slnListReorder', array(
			'nonce' => wp_create_nonce('sln_list_reorder'),
		));
	}

	public static function enqueueCustomBookingUser()
	{
		wp_enqueue_script(
			'salon-customBookingUser',
			SLN_PLUGIN_URL . '/js/admin/customBookingUser.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_localize_script('salon-customBookingUser', 'sln_customBookingUser', array(
			'not_available_string' => __('Could be not available', 'salon-booking-system'),
		));
	}

	public static function enqueueTwitterBootstrap($force = true)
	{
		$s = SLN_Plugin::getInstance()->getSettings();
		if ($force || !$s->get('no_bootstrap')) {
			wp_enqueue_style(
				'salon-bootstrap',
				SLN_PLUGIN_URL . '/css/sln-bootstrap.css',
				array(),
				self::ASSETS_VERSION,
				'all'
			);
			//Rtl support
			wp_style_add_data('salon-bootstrap', 'rtl', 'replace');
		}
		if ($force || !$s->get('no_bootstrap_js')) {
			wp_enqueue_script(
				'salon-bootstrap',
				SLN_PLUGIN_URL . '/js/bootstrap.min.js',
				array('jquery'),
				self::ASSETS_VERSION,
				true
			);
		}
	}

	public static function enqueueGoogleMapsApi()
	{
		$settings = SLN_Plugin::getInstance()->getSettings();
		if ($settings->get('google_maps_api_key') && $settings->get('google_maps_api_key_valid')) {
			do_action('sln_before_enqueue_googlemapsapi');
			wp_enqueue_script(
				'salon-google-maps',
				'//maps.googleapis.com/maps/api/js?key=' . $settings->get('google_maps_api_key') . '&libraries=places,drawing' . '&callback=sln_google_maps_places_api_callback',
				array('salon'),
				null,
				'in_footer'
			); //drawing library enabled for compatibility with shop georef addon
		}
	}

	public static function enqueueDateTimePicker()
	{
		$date_lang = SLN_Plugin::getInstance()->getSettings()->getDateLocale();

		wp_enqueue_script(
			'smalot-datepicker',
			SLN_PLUGIN_URL . '/js/bootstrap-datetimepicker.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_register_script(
			'smalot-datepicker-lang',
			SLN_PLUGIN_URL . '/js/datepicker_language/template.js',
			array('jquery', 'smalot-datepicker'),
			self::ASSETS_VERSION,
			true
		);
		if (substr($date_lang, 0, 2) != 'en') {
			// require_once SLN_PLUGIN_DIR.'/views/js/calendar_language/datepicker.php';
			wp_localize_script(
				'smalot-datepicker-lang',
				'sln_calendar_languages',
				SLN_TimeFunc::wpLocale2DatepickerLocale(SLN_TimeFunc::getWpLocale())
			);

			wp_enqueue_script(
				'smalot-datepicker-lang',
				SLN_PLUGIN_URL . '/views/js/calendar_language/datepicker.js',
				array('jquery', 'smalot-datepicker'),
				self::ASSETS_VERSION,
				true
			);
		}
	}

	public static function enqueueColorPicker()
	{
		// COLOR PICKER
		wp_enqueue_script(
			'salon-colorpicker-js',
			SLN_PLUGIN_URL . '/js/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
		wp_enqueue_style(
			'salon-colorpicker-css',
			SLN_PLUGIN_URL . '/js/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css',
			array(),
			self::ASSETS_VERSION,
			'all'
		);
	}
	public static function enqueueSettingsNavigation()
	{
		wp_enqueue_script(
			'salon-adminSettingsNavigation-js',
			SLN_PLUGIN_URL . '/js/admin/adminSettingsNavigation.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
	}

	public static function enqueueSelect2()
	{

		if (is_admin()) {
			wp_enqueue_script('jquery-ui-core');
			wp_enqueue_script('jquery-ui-widget');
			wp_enqueue_script('jquery-ui-button');
			wp_enqueue_script('jquery-ui-sortable');
			wp_enqueue_script('jquery-ui-slider');
			wp_enqueue_script('jquery-ui-tooltip');
			wp_enqueue_script('jquery-ui-datepicker');
		}

		wp_enqueue_script('salon-admin-select2', SLN_PLUGIN_URL . '/js/select2.min.js?scope=sln', array('jquery'), SLN_VERSION, true);
		wp_enqueue_style('salon-admin-select2-css', SLN_PLUGIN_URL . '/css/select2.min.css?scope=sln', array(), SLN_VERSION, 'all');
		//Rtl support
		wp_style_add_data('salon-admin-select2-css', 'rtl', 'replace');
		wp_enqueue_script(
			'salon-customSelect2',
			SLN_PLUGIN_URL . '/js/admin/customSelect2.js?scope=sln',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);
	}

	/**
	 * Whether the redesigned admin UI (v2) is on. It is the default; for one
	 * release the classic design stays available through the "Use the
	 * classic admin design" setting (Style tab), define('SLN_ADMIN_UI_V2',
	 * false) or the sln.admin.ui_v2 filter. The constant wins over the
	 * setting, the filter wins over both.
	 *
	 * Code that runs while SLN_Plugin is being constructed must pass the
	 * settings: SLN_Plugin::getInstance() would build a second plugin there.
	 *
	 * @param SLN_Settings|null $settings
	 * @return bool
	 */
	public static function isAdminUiV2($settings = null)
	{
		if (defined('SLN_ADMIN_UI_V2')) {
			$enabled = (bool) SLN_ADMIN_UI_V2;
		} else {
			if (!$settings) {
				$settings = SLN_Plugin::getInstance()->getSettings();
			}
			$enabled = !$settings->get('admin_ui_classic');
		}

		return (bool) apply_filters('sln.admin.ui_v2', $enabled);
	}

	/**
	 * Loads admin-v2.css after admin.css and adds the sbs-ui-v2 body class
	 * that every v2 rule is scoped to. Runs once per request.
	 */
	public static function enqueueAdminUiV2()
	{
		if (!self::isAdminUiV2() || wp_style_is('salon-admin-v2', 'enqueued')) {
			return;
		}

		$deps = array('salon-admin-css');
		if (!SLN_Plugin::getInstance()->getSettings()->isGoogleFontsDisabled()) {
			wp_enqueue_style(
				'salon-admin-v2-fonts',
				'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap',
				array(),
				null
			);
			$deps[] = 'salon-admin-v2-fonts';
		}

		wp_enqueue_style('salon-admin-v2', SLN_PLUGIN_URL . '/css/admin-v2.css', $deps, self::ASSETS_VERSION, 'all');
		wp_style_add_data('salon-admin-v2', 'rtl', 'replace');

		add_filter('admin_body_class', array(__CLASS__, 'addAdminUiV2BodyClass'));
	}

	/**
	 * @param string $classes
	 * @return string
	 */
	public static function addAdminUiV2BodyClass($classes)
	{
		if (strpos(' ' . $classes . ' ', ' sbs-ui-v2 ') !== false) {
			return $classes;
		}

		return trim($classes) . ' sbs-ui-v2 ';
	}

	/**
	 * Admin UI v2 list screens (plugin post types, Customers): the bar shown
	 * when rows are selected. It drives the screen's own bulk-action select.
	 */
	public static function enqueueAdminUiV2ListScript()
	{
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen) {
			return;
		}
		$isList = ($screen->base === 'edit' && strpos((string) $screen->post_type, 'sln_') === 0)
			|| $screen->id === 'salon_page_salon-customers';
		if (!$isList) {
			return;
		}
		wp_enqueue_script('salon-admin-v2-list', SLN_PLUGIN_URL . '/js/admin/list-v2.js', array(), SLN_VERSION, true);
		wp_localize_script('salon-admin-v2-list', 'slnListV2', array(
			'quick' => apply_filters('sln.admin.list_bulk_quick_actions', array(
				'sln_set_status_' . SLN_Enum_BookingStatus::CONFIRMED,
				'sln_set_status_' . SLN_Enum_BookingStatus::CANCELED,
				'trash',
				'delete',
			), $screen),
			'danger' => array('sln_set_status_' . SLN_Enum_BookingStatus::CANCELED, 'trash', 'delete'),
			'i18n' => array(
				/* translators: %d: number of selected rows */
				'selectedOne' => __('%d selected', 'salon-booking-system'),
				/* translators: %d: number of selected rows */
				'selectedMany' => __('%d selected', 'salon-booking-system'),
				'clear' => __('Clear selection', 'salon-booking-system'),
				'more' => __('More actions', 'salon-booking-system'),
				/* translators: %s: booking status label */
				'statusPrefix' => trim(sprintf(__('Set status: %s', 'salon-booking-system'), '')),
				'declineConfirm' => __('Decline this booking? It will be canceled.', 'salon-booking-system'),
				'quickError' => __('Error updating booking status. Please try again.', 'salon-booking-system'),
			),
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('ajax_post_validation'),
			// Add-on lists (Multi-Shops shops) can filter while typing too: same keys as instantSearchConfig().
			'instantSearch' => apply_filters('sln.admin.list_instant_search', self::instantSearchConfig((string) $screen->post_type), (string) $screen->post_type),
			'liveSearch' => self::liveSearchConfig((string) $screen->post_type),
		));
	}

	/**
	 * Paged lists that search on the server while typing (list-v2.js): the
	 * rows and the pagination are reloaded in place. Null on the other lists.
	 *
	 * @param string $postType
	 * @return array|null
	 */
	private static function liveSearchConfig($postType)
	{
		$placeholders = array(
			SLN_Plugin::POST_TYPE_BOOKING => __('Search by customer, phone, e-mail or booking number', 'salon-booking-system'),
			// SLB_Discount_PostType_Discount::search_where() adds the coupon code to the title search.
			SLB_Discount_Plugin::POST_TYPE_DISCOUNT => __('Search by name or coupon code', 'salon-booking-system'),
		);
		if (!isset($placeholders[$postType])) {
			return null;
		}

		return array(
			'minChars' => 2,
			'delay' => 350,
			'i18n' => array('placeholder' => $placeholders[$postType]),
		);
	}

	/**
	 * Services and assistants lists filter while typing (list-v2.js): the
	 * columns searched and the texts. Null on the other lists.
	 *
	 * @param string $postType
	 * @return array|null
	 */
	private static function instantSearchConfig($postType)
	{
		$base = array('.column-ID', '.column-title .row-title', '.column-title strong');
		if ($postType === SLN_Plugin::POST_TYPE_SERVICE) {
			return array(
				'columns' => array_merge($base, array('.column-taxonomy-sln_service_category')),
				'i18n' => array(
					'placeholder' => __('Search by name, category or ID', 'salon-booking-system'),
					/* translators: %s: what the merchant typed */
					'none' => __('No services match “%s”.', 'salon-booking-system'),
					/* translators: 1: services shown, 2: services on the page */
					'count' => __('%1$d of %2$d services', 'salon-booking-system'),
					'pageOnly' => __('Only this page is searched: press Enter to search all.', 'salon-booking-system'),
					'clear' => __('Clear search', 'salon-booking-system'),
				),
			);
		}
		if ($postType === SLN_Plugin::POST_TYPE_ATTENDANT) {
			return array(
				'columns' => array_merge($base, array('.column-sln_services', '.column-sln_email', '.column-sln_phone')),
				'i18n' => array(
					'placeholder' => __('Search by name, service, e-mail or phone', 'salon-booking-system'),
					/* translators: %s: what the merchant typed */
					'none' => __('No assistants match “%s”.', 'salon-booking-system'),
					/* translators: 1: assistants shown, 2: assistants on the page */
					'count' => __('%1$d of %2$d assistants', 'salon-booking-system'),
					'pageOnly' => __('Only this page is searched: press Enter to search all.', 'salon-booking-system'),
					'clear' => __('Clear search', 'salon-booking-system'),
				),
			);
		}

		return null;
	}

	/**
	 * @param string $classes
	 * @return string
	 */
	public static function addAdminUiV2BodyClassOnSalonPages($classes)
	{
		return SLN_Func::isSalonPage() ? self::addAdminUiV2BodyClass($classes) : $classes;
	}

	public static function enqueueAdmin()
	{
		self::preloadScripts();
		self::enqueueDateTimePicker();
		wp_enqueue_script(
			'salon-customDateTime',
			SLN_PLUGIN_URL . '/js/admin/customDateTime.js',
			array('jquery'),
			self::ASSETS_VERSION,
			true
		);

		wp_enqueue_style('salon-admin-css', SLN_PLUGIN_URL . '/css/admin.css', array(), self::ASSETS_VERSION, 'all');

		if (SLN_Plugin::getInstance()->getSettings()->isGoogleFontsDisabled()) {
			wp_enqueue_style('admin-icons', SLN_PLUGIN_URL . '/css/admin--salon-icon.css', array(), self::ASSETS_VERSION, 'all');
		} else {
			wp_enqueue_style('admin-icons', SLN_PLUGIN_URL . '/css/admin--google-icon.css', array(), self::ASSETS_VERSION, 'all');
		}

		//Rtl support
		wp_style_add_data('salon-admin-css', 'rtl', 'replace');

		if (self::isAdminUiV2()) {
			self::enqueueAdminUiV2();
		} elseif (!SLN_Plugin::getInstance()->getSettings()->isGoogleFontsDisabled()) {
			// admin.css no longer imports Open Sans itself, so the "Disable
			// Google fonts" setting is respected on admin pages too.
			wp_enqueue_style('salon-admin-fonts', 'https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700', array(), null);
		}

		// No-show toggle handler (shared between calendar and metabox)
		wp_enqueue_script('salon-noshow-toggle', SLN_PLUGIN_URL . '/js/noshow-toggle.js', array('jquery'), self::ASSETS_VERSION, true);

		wp_enqueue_script('salon-admin-js', SLN_PLUGIN_URL . '/js/admin.js', array('jquery'), self::ASSETS_VERSION, true);
		wp_localize_script('salon-admin-js', 'salon_admin', array(
			'i18n_mon_decimal_error' => sprintf(
				// translators: %s will be replaced by decimal separator
				esc_html__('Please enter in monetary decimal (%s) format without thousand separators and currency symbols.', 'salon-booking-system'),
				SLN_Plugin::getInstance()->getSettings()->get('pay_decimal_separator')
			),
			'mon_decimal_point' => SLN_Plugin::getInstance()->getSettings()->get('pay_decimal_separator'),

		));
	}
	public function hook_admin_print_scripts()
	{

		if (
			(is_plugin_active('wordpress-seo/wp-seo.php') || is_plugin_active('wordpress-seo-premium/wp-seo-premium.php'))
			&& SLN_Func::isSalonPage()
		) {
			self::dequeueYoast();
		}
	}

	public function hook_script_loader_src($src, $handle)
	{
		if (!preg_match('/\/woocommerce\//', $src) && !preg_match('/\/select2\./', $src) || preg_match('/scope=sln/', $src)) {
			return $src;
		}
	}

	public static function dequeueYoast()
	{
		$scripts = array(
			'yoast-social-preview',
			'wp-seo-premium-redirect-notifications',
			'wp-seo-premium-custom-fields-plugin',
			'yoast-seo-premium-metabox',
			'yoast-seo-admin-script',
			'yoast-seo-admin-media',
			'yoast-seo-bulk-editor',
			'yoast-seo-dismissible',
			'yoast-seo-admin-global-script',
			'yoast-seo-metabox',
			'yoast-seo-featured-image',
			'yoast-seo-admin-gsc',
			'yoast-seo-post-scraper',
			'yoast-seo-term-scraper',
			'yoast-seo-replacevar-plugin',
			'yoast-seo-shortcode-plugin',
			'yoast-seo-recalculate',
			'yoast-seo-primary-category',
			'yoast-seo-select2',
			'yoast-seo-select2-translations',
			'yoast-seo-configuration-wizard'
		);
		foreach ($scripts as $s) {
			wp_dequeue_script($s);
		}
	}

	public static function enqueueIntlTelInput()
	{
		wp_enqueue_script('salon-intl-tel-input', SLN_PLUGIN_URL . '/js/intl-tel-input/build/js/intlTelInput.min.js', array('jquery'), self::ASSETS_VERSION, true);
		wp_enqueue_style('salon-intl-tel-input', SLN_PLUGIN_URL . '/js/intl-tel-input/build/css/intlTelInput.min.css', array(), self::ASSETS_VERSION, 'all');
	}

	/**
	 * Get or generate a unique user ID for analytics
	 * @return string
	 */
	private static function getUniqueUserId()
	{
		$settings = SLN_Plugin::getInstance()->getSettings();
		$user_id = $settings->get('_sln_unique_user_id');
		
		if (!$user_id) {
			$user_id = (new DateTime())->getTimestamp();
			$settings->set('_sln_unique_user_id', $user_id);
			$settings->save();
		}
		
		return $user_id;
	}
}
