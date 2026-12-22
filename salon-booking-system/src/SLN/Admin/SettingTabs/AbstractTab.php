<?php
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
abstract class SLN_Admin_SettingTabs_AbstractTab {
	const PAGE = 'salon-settings';

	protected $plugin;
	protected $settings;
	protected $fields;
	protected $slug;
	protected $label;
	protected $submitted;

	function __construct($slug, $label, $plugin) {

		$this->plugin = $plugin;
		$this->settings = $plugin->getSettings();
		$this->slug = $slug;
		$this->label = $label;
		$this->fields = apply_filters('sln.settings.' . $slug . '.fields', $this->fields, $this);
		if ($_POST) {
            if (isset($_POST['reset']) && !empty($_POST[self::PAGE . $this->slug]) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::PAGE . $this->slug])), self::PAGE . $this->slug)) {
                $this->processReset();
            } elseif (!empty($_POST[self::PAGE . $this->slug]) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::PAGE . $this->slug])), self::PAGE . $this->slug)) {
				$this->process();
			} else {
				$this->showAlert(
					'error',
					__('try again', 'salon-booking-system'),
					__('Page verification failed', 'salon-booking-system')
				);
			}
		}
	}

	public function getFields() {
		return $this->fields;
	}

	public function getSlug() {
		return $this->slug;
	}

	public function getLabel() {
		return $this->label;
	}

	public function show() {
		include $this->plugin->getViewFile('admin/utilities/settings-sidebar');
		echo '<div class="sln-tab" id="sln-tab-' . $this->slug . '">';
		include $this->plugin->getViewFile('settings/tab_' . $this->slug);
		do_action('sln.view.settings.' . $this->slug . '.additional_fields', $this);
		echo '<div class="sln-tab__curtain"></div></div>
        <div class="clearfix"></div>';
	}

	public function process() {

		$this->getSubmittedFields();
		$this->validate();
		apply_filters('sln.settings.' . $this->slug . '.validate', $this->submitted, $this);
		$this->saveSettings();
		try {
			$this->postProcess();
			apply_filters('sln.settings.' . $this->slug . '.post_process', $this->submitted, $this);
		} catch ( Exception $e ) {
			SLN_Plugin::addLog( 'Settings postProcess error: ' . $e->getMessage() );
		}
		$this->showAlert(
			'success',
			__('' . $this->label . ' settings are updated', 'salon-booking-system'),
			__('Update completed with success', 'salon-booking-system')
		);
	}

    public function processReset() {
        $this->resetSettings();
        try {
            $this->postProcess();
            apply_filters('sln.settings.' . $this->slug . '.post_process', $this->submitted, $this);
        } catch ( Exception $e ) {
            SLN_Plugin::addLog( 'Settings postProcess error: ' . $e->getMessage() );
        }
        $this->showAlert(
            'success',
            __('' . $this->label . ' settings are reset', 'salon-booking-system'),
            __('Update reset with success', 'salon-booking-system')
        );
    }

	protected function validate() {}

	protected function postProcess() {}

	protected function getSubmittedFields() {

		$posted = wp_unslash($_POST['salon_settings']);
		$submitted = array();
		// PRO zip with its licence not active: PRO settings must survive a save, so they are all
		// back once the licence is active again. Their fields are hidden, disabled or shown as
		// off while PRO is locked, so what is posted for them is not the admin's choice.
		// Only these fields: a missing Free field can be a list the admin emptied (holidays).
		$locked = SLN_Func::isProLocked();
		foreach ($this->fields as $k) {
			if ($locked && $this->isProField($k)) {
				$submitted[$k] = $this->settings->getStored($k);
				continue;
			}
			$submitted[$k] = isset($posted[$k]) ? $posted[$k] : null;
		}
		$this->submitted = $submitted;
	}

	/**
	 * Settings field that only PRO shows or uses: kept as stored while PRO is locked.
	 */
	protected function isProField($k) {
		static $pro = array(
			'display_slots_customer_timezone',
			'onesignal_app_id',
			'onesignal_rest_api_key',
			'onesignal_new',
			'onesignal_notification_message',
			'google_calendar_lock_slots',
			'nested_bookings_enabled',
		);
		// Payments tab: everything but the prices display options is PRO (gateway add-ons
		// add their own fields through sln.settings.payments.fields).
		static $freePayments = array('hide_prices', 'pay_currency', 'pay_currency_pos', 'pay_decimal_separator', 'pay_thousand_separator');
		if ('payments' === $this->slug) {
			return !in_array($k, $freePayments, true);
		}

		return in_array($k, $pro, true);
	}

	private function saveSettings() {
		$submitted = $this->submitted;
		foreach ($submitted as $k => $data) {

			if (is_string($data)) {
				$data = stripcslashes($data);
			}

			$this->settings->set($k, $data);
		}
		$this->settings->save();

		// When SalonMultishop is active, also write submitted values to the current
		// shop's per-shop meta so that the sln.settings.get shop-override is updated.
		// Without this, the shop's stored meta would keep "winning" over the newly
		// saved global value, making the change appear to have no effect.
		if ( class_exists( '\SalonMultishop\Addon' ) ) {
			try {
				$addon = \SalonMultishop\Addon::getInstance();
				if ( $addon && method_exists( $addon, 'getCurrentShop' ) ) {
					$shop = $addon->getCurrentShop();
					if ( $shop && method_exists( $shop, 'setMeta' ) ) {
						foreach ( $submitted as $k => $data ) {
							if ( ! is_null( $data ) ) {
								$shop->setMeta( $k, $data );
							}
						}
					}
				}
			} catch ( \Exception $e ) {
				SLN_Plugin::addLog( 'Settings: shop-specific save failed: ' . $e->getMessage() );
			}
		}

		do_action('sln.settings.save.after');
	}

    private function resetSettings() {
        $data = require SLN_PLUGIN_DIR . '/_install_data.php';

        $this->settings->clear();

        foreach ($data['settings'] as $k => $value) {

            if (is_string($value)) {
                $value = stripcslashes($value);
            }

            $this->settings->set($k, $value);
        }
        $this->settings->save();

        do_action('sln.settings.reset.after');
    }

	protected function showAlert($type, $txt, $title = null) {
		?>
        <div id="sln-setting-<?php echo $type ?>" class="updated settings-<?php echo $type ?>">
            <?php if (!empty($title)) {?>
                <p><strong><?php echo $title ?></strong></p>
            <?php }?>
            <p><?php echo $txt ?></p>
        </div>
        <?php
}

	function getOpt($key, $default = null) {
		$value = $this->settings->get($key);

		return !is_null($value) ? $value : $default;
	}

	function row_input_checkbox($key, $label, $settings = array()) {
		?>
		<h6 class="sln-gst-label"><?php echo $label ?></h6>
         <input type='hidden' value='0' name='salon_settings[<?php echo $key; ?>]'>
        <?php SLN_Form::fieldCheckbox(
			"salon_settings[$key]",
			$this->getOpt($key, isset($settings['default']) ? $settings['default'] : null),
			$settings
		)
		?>
        <label for="salon_settings_<?php echo $key ?>"><span><?php echo $label ?></span></label>
        <?php if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }
	}

	function row_input_checkbox_switch($key, $label, $settings = array()) {
		?>
        <h6 class="sln-fake-label"><?php echo $label ?></h6>
        <input type='hidden' value='0' name='salon_settings[<?php echo $key; ?>]'>
        <?php SLN_Form::fieldCheckbox(
			"salon_settings[$key]",
			$this->getOpt($key),
			$settings
		)
		?>
        <label for="salon_settings_<?php echo $key ?>" class="sln-switch-btn" data-on="On" data-off="Off">
        	<span data-on="<?php echo $settings['bigLabelOn'] ?>" data-off="<?php echo $settings['bigLabelOff'] ?>"></span></label>
        <?php
if (isset($settings['help'])) {?>
            <label class="sln-switch-text" for="salon_settings_<?php echo $key ?>"
                   data-on="<?php echo $settings['bigLabelOn'] ?>"
                   data-off="<?php echo $settings['bigLabelOff'] ?>"></label>
        <?php }
		if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }
	}

	function row_input_text($key, $label, $settings = array()) {
		?>
        <label for="salon_settings_<?php echo $key ?>"><?php echo $label ?></label>
        <?php SLN_Form::fieldText("salon_settings[$key]", $this->getOpt($key, isset($settings['default']) ? $settings['default'] : null), $settings)?>
        <?php if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }
	}

	function row_input_email($key, $label, $settings = array()) {
		?>
        <label for="salon_settings_<?php echo $key ?>"><?php echo $label ?></label>
        <?php echo SLN_Form::fieldEmail("salon_settings[$key]", $this->getOpt($key)) ?>
        <?php if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }
	}

	function row_checkbox_text($key, $label, $settings = array()) {
		?>
        <label for="salon_settings_<?php echo $key ?>"><?php echo $label ?></label>
        <?php echo SLN_Form::fieldCheckbox("salon_settings[$key]", $this->getOpt($key)) ?>
        <?php if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }
	}

	function row_input_textarea($key, $label, $settings = array()) {
		if (!isset($settings['textarea'])) {
			$settings['textarea'] = array();
		}
		?>
        <label for="salon_settings_<?php echo $key ?>"><?php echo $label ?></label>
        <?php SLN_Form::fieldTextarea("salon_settings[$key]", $this->getOpt($key), $settings['textarea']);?>
        <?php if (isset($settings['help'])) {?><p class="help-block"><?php echo $settings['help'] ?></p><?php }?>
        <?php
}

	function row_input_page($key, $label, $settings = array()) {
		?>
        <label for="<?php echo $key ?>"><?php echo $label ?></label>
        <?php
wp_dropdown_pages(
			array(
				'name' => 'salon_settings[' . $key . ']',
				'selected' => $this->getOpt($key) ? $this->settings->{'get' . ucfirst($key) . 'PageId'}() : null,
				'show_option_none' => 'Nessuna',
			)
		);
	}

	/**
	 * select_text
	 * @param type $list
	 * @param type $value
	 * @param type $settings
	 */
	function select_text($key, $label, $list, $settings = array()) {
		?>
        <label for="salon_settings_<?php echo $key ?>"><?php echo $label ?></label></th>
        <select name="salon_settings[<?php echo $key ?>]">
            <?php
foreach ($list as $k => $value) {
			$lbl = $value['label'];
			$sel = ($value['id'] == $this->getOpt($key)) ? "selected" : "";
			echo "<option value='$k' $sel>$lbl</option>";
		}
		?>
        </select>
        <?php
}

	function hidePriceSettings() {
		$ret = $this->getOpt('hide_prices') ? array(
			'attrs' => array(
				'disabled' => 'disabled',
				'title' => 'Please disable hide prices from general settings to enable online payment.',
			),
		) : array();

		return $ret;
	}

}

?>