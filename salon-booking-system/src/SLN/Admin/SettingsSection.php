<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Sections and rows of the settings pages in the new admin design.
 *
 * A section is the same collapsible box the other settings use, so the page menu,
 * the search and the save bar find it by its id and title. Field names and stored
 * values are the ones of the classic design.
 */
class SLN_Admin_SettingsSection
{
	/**
	 * Start of a section.
	 *
	 * @param string $id
	 * @param string $title
	 * @param string $subtitle one line about what the section is for
	 * @param array  $args     open    true when the section starts open
	 *                         pro     locked in the free edition
	 *                         tooltip show the "switch to PRO" button instead of the badge
	 *                         class   other classes of the box
	 */
	public static function open($id, $title, $subtitle = '', array $args = array())
	{
		$args += array('open' => false, 'pro' => false, 'tooltip' => false, 'class' => '');
		$locked = $args['pro'] && !defined('SLN_VERSION_PAY');
		$class = 'sln-box sln-box--main sln-box--haspanel';
		$class .= $args['open'] ? ' sln-box--haspanel--open' : '';
		$class .= $args['pro'] ? ' sln-profeature' : '';
		$class .= $locked ? ' sln-profeature--disabled' : '';
		$class .= $locked && $args['tooltip'] ? ' sln-profeature__tooltip-wrapper' : '';
		$class .= $args['class'] ? ' ' . $args['class'] : '';
		?>
<div id="<?php echo esc_attr($id); ?>" class="<?php echo esc_attr($class); ?>">
		<?php
		if ($args['pro'] && $args['tooltip']) {
			$trigger = $id;
			$additional_classes = 'sln-profeature--box';
			include SLN_Plugin::getInstance()->getViewFile('metabox/_pro_feature_tooltip');
		}
		?>
	<h2 class="sln-box-title sln-box__paneltitle<?php echo $args['open'] ? ' sln-box__paneltitle--open' : ''; ?>">
		<?php echo esc_html($title); ?>
		<?php if ($locked && !$args['tooltip']) : ?>
		<span class="sln-pro-badge">(<?php echo SLN_Func::isProLocked() ? esc_html__('activate your licence to use this PRO feature', 'salon-booking-system') : esc_html__('available on PRO edition', 'salon-booking-system'); ?>)<span class="sln-pro-badge__crown" aria-hidden="true"></span></span>
		<?php endif; ?>
		<?php if ($subtitle) : ?>
		<span class="block"><?php echo esc_html($subtitle); ?></span>
		<?php endif; ?>
	</h2>
	<div class="collapse<?php echo $args['open'] ? ' in' : ''; ?> sln-box__panelcollapse">
		<?php
	}

	public static function close()
	{
		echo '</div></div>';
	}

	/**
	 * On/off setting on a row of its own.
	 *
	 * @param string $key  key in salon_settings
	 * @param bool   $on   saved value
	 * @param array  $args label, help, was (name the option had before)
	 *                     class  classes of the row
	 *                     hidden false when the classic form sends nothing while it is off
	 */
	public static function toggle($key, $on, array $args)
	{
		$args += array('help' => '', 'was' => '', 'class' => '', 'hidden' => true);
		$name = "salon_settings[$key]";
		$id = SLN_Form::makeID($name);
		?>
<div class="row<?php echo $args['class'] ? ' ' . esc_attr($args['class']) : ''; ?>"><div class="col-xs-12"><div class="sln-checkbox">
	<h6 class="sln-gst-label"><?php echo esc_html($args['label']); ?></h6>
	<?php if ($args['hidden']) : ?>
	<input type="hidden" value="0" name="<?php echo esc_attr($name); ?>">
	<?php endif; ?>
	<input type="checkbox" name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" value="1"<?php checked((bool) $on); ?> aria-describedby="<?php echo esc_attr($id); ?>_help">
	<label for="<?php echo esc_attr($id); ?>"><span><?php echo esc_html($args['label']); ?></span></label>
	<?php SLN_Admin_EntityForm::help($args['help'], $args['was'], $id . '_help'); ?>
</div></div></div>
		<?php
	}

	/**
	 * Drop-down with its label above and help beneath.
	 *
	 * @param string $key
	 * @param array  $options value => label
	 * @param mixed  $value   saved value
	 * @param array  $args    label, help, class, attrs
	 */
	public static function select($key, array $options, $value, array $args)
	{
		$args += array('help' => '', 'class' => '', 'attrs' => array());
		self::field($key, 'sln-select', $args, function ($name) use ($options, $value, $args) {
			SLN_Form::fieldSelect($name, $options, $value, array('attrs' => array_map('esc_attr', $args['attrs'])), true);
		});
	}

	/**
	 * Text field with its label above and help beneath.
	 *
	 * @param string $key
	 * @param mixed  $value saved value
	 * @param array  $args  label, help, class, attrs, type
	 */
	public static function text($key, $value, array $args)
	{
		$args += array('help' => '', 'class' => '', 'attrs' => array(), 'type' => 'text');
		self::field($key, 'sln-input--simple', $args, function ($name) use ($value, $args) {
			SLN_Form::fieldText($name, $value, array('type' => $args['type'], 'attrs' => array_map('esc_attr', $args['attrs']) + array('class' => 'sln-input sln-input--text')));
		});
	}

	/**
	 * Large text field.
	 *
	 * @param string $key
	 * @param mixed  $value saved value
	 * @param array  $args  label, help, class, attrs
	 */
	public static function textarea($key, $value, array $args)
	{
		$args += array('help' => '', 'class' => '', 'attrs' => array());
		$args['class'] .= ' sbs-field--wide';
		self::field($key, 'sln-input--simple', $args, function ($name) use ($value, $args) {
			SLN_Form::fieldTextarea($name, $value, array('attrs' => array_map('esc_attr', $args['attrs']) + array('rows' => 5)));
		});
	}

	/**
	 * Text people read, with its preview: the editor of the emails and SMS
	 * (js/admin/message-editor.js).
	 *
	 * @param string $key
	 * @param mixed  $value saved value
	 * @param array  $args  label
	 *                      standard  text of the "Use the standard text" button
	 *                      reset     label of that button
	 *                      empty     what people read when the field is empty (the standard text if not set)
	 *                      tags      detail => label of its button
	 *                      example   detail => value in the preview
	 *                      html      true when the text can hold HTML, like bold
	 *                      intro     line under "Preview"
	 *                      notes     lines under the preview
	 *                      maxlength most characters allowed, with a counter
	 *                      subject   subject of an email: key, value, standard, reset, empty (as above)
	 *                      needs     detail => line shown when the text uses a detail that has no value
	 */
	public static function message($key, $value, array $args)
	{
		$args += array('standard' => '', 'reset' => __('Use the standard text', 'salon-booking-system'), 'empty' => null, 'tags' => array(), 'example' => array(), 'html' => false, 'intro' => '', 'notes' => array(), 'needs' => array(), 'maxlength' => 0, 'subject' => array());
		$name = "salon_settings[$key]";
		$id = SLN_Form::makeID($name);
		$standard = str_replace("\r\n", "\n", $args['standard']);
		?>
<div class="sbs-sms__editor" data-message<?php echo $args['html'] ? ' data-html' : ''; ?> data-example="<?php echo esc_attr(wp_json_encode((object) $args['example'])); ?>">
	<div>
		<?php if ($args['subject']) :
			$subject = $args['subject'] + array('value' => '', 'standard' => '', 'reset' => __('Use the standard subject', 'salon-booking-system'), 'empty' => null);
			$subject_id = SLN_Form::makeID("salon_settings[{$subject['key']}]");
			?>
		<label for="<?php echo esc_attr($subject_id); ?>"><?php esc_html_e('Email subject', 'salon-booking-system'); ?></label>
		<input type="text" name="salon_settings[<?php echo esc_attr($subject['key']); ?>]" id="<?php echo esc_attr($subject_id); ?>" class="sln-input sln-input--text" value="<?php echo esc_attr((string) $subject['value']); ?>" placeholder="<?php echo esc_attr($subject['empty'] === null ? $subject['standard'] : $subject['empty']); ?>" data-standard="<?php echo esc_attr($subject['standard']); ?>"<?php echo $subject['empty'] === null ? '' : ' data-empty="' . esc_attr($subject['empty']) . '"'; ?> data-subject>
		<div class="sbs-sms__tools">
			<span class="sbs-set__help"><?php esc_html_e('Add a detail:', 'salon-booking-system'); ?></span>
			<button type="button" class="sbs-sms__link" data-reset="subject"><?php echo esc_html($subject['reset']); ?></button>
		</div>
		<div class="sbs-sms__tags">
			<?php foreach (array_diff_key($args['tags'], array('[NAME]' => 1)) as $tag => $label) : // The subject has no customer name (views/mail/summary.php). ?>
			<button type="button" data-tag="<?php echo esc_attr($tag); ?>" data-into="subject"><?php echo esc_html($label); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<label<?php echo $args['subject'] ? ' class="sbs-sms__next"' : ''; ?> for="<?php echo esc_attr($id); ?>"><?php echo esc_html($args['label']); ?></label>
		<textarea name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" class="sln-input sln-input--textarea" rows="7"<?php echo $args['maxlength'] ? ' maxlength="' . (int) $args['maxlength'] . '" aria-describedby="' . esc_attr($id) . '_count"' : ''; ?> placeholder="<?php echo esc_attr(str_replace("\n", ' ', $args['empty'] === null ? $standard : $args['empty'])); ?>" data-standard="<?php echo esc_attr($standard); ?>"<?php echo $args['empty'] === null ? '' : ' data-empty="' . esc_attr($args['empty']) . '"'; ?> data-text><?php echo "\n" . esc_textarea((string) $value); ?></textarea>
		<div class="sbs-sms__tools">
			<span class="sbs-set__help"><?php echo $args['tags'] ? esc_html__('Add a detail:', 'salon-booking-system') : ''; ?></span>
			<button type="button" class="sbs-sms__link" data-reset="text"><?php echo esc_html($args['reset']); ?></button>
		</div>
		<?php if ($args['tags']) : ?>
		<div class="sbs-sms__tags">
			<?php foreach ($args['tags'] as $tag => $label) : ?>
			<button type="button" data-tag="<?php echo esc_attr($tag); ?>"><?php echo esc_html($label); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
	<div>
		<h5><?php esc_html_e('Preview', 'salon-booking-system'); ?></h5>
		<?php if ($args['intro']) : ?>
		<p class="sbs-set__help"><?php echo esc_html($args['intro']); ?></p>
		<?php endif; ?>
		<?php if ($args['subject']) : ?>
		<div class="sbs-sms__mail">
			<strong data-preview-subject></strong>
			<div data-preview></div>
		</div>
		<?php else : ?>
		<div class="sbs-sms__bubble" data-preview></div>
		<?php endif; ?>
		<?php if ($args['maxlength']) : ?>
		<p class="sbs-sms__count" id="<?php echo esc_attr($id); ?>_count" data-count="<?php
			/* translators: 1: number of characters, 2: the limit */
			esc_attr_e('%1$d of %2$d characters', 'salon-booking-system');
		?>"></p>
		<?php endif; ?>
		<?php foreach ($args['needs'] as $tag => $line) : ?>
		<p class="sbs-sms__note is-warning" data-needs="<?php echo esc_attr($tag); ?>" role="status" hidden><?php echo esc_html($line); ?></p>
		<?php endforeach; ?>
		<?php foreach ($args['notes'] as $line) : ?>
		<p class="sbs-set__help"><?php echo esc_html($line); ?></p>
		<?php endforeach; ?>
	</div>
</div>
		<?php
	}

	/**
	 * Key or password, covered until "Show" is pressed (js/admin/connection-settings.js).
	 *
	 * @param string $key
	 * @param mixed  $value saved value
	 * @param array  $args  label, help, class
	 */
	public static function secret($key, $value, array $args)
	{
		$args += array('help' => '', 'class' => '');
		self::field($key, 'sln-input--simple', $args, function ($name) use ($value, $args) {
			$id = SLN_Form::makeID($name);
			?>
	<div class="sbs-sms__secret">
		<input type="password" class="sln-input sln-input--text" name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($value); ?>" autocomplete="new-password" spellcheck="false"<?php echo $args['help'] ? ' aria-describedby="' . esc_attr($id) . '_help"' : ''; ?>>
		<button type="button" class="sbs-sms__link" aria-pressed="false" aria-controls="<?php echo esc_attr($id); ?>" data-show><?php esc_html_e('Show', 'salon-booking-system'); ?></button>
	</div>
			<?php
		});
	}

	/**
	 * Address the user copies to another website; it can't be edited.
	 *
	 * @param string $key
	 * @param string $value
	 * @param array  $args  label, help, class
	 */
	public static function copy($key, $value, array $args)
	{
		$args += array('help' => '', 'class' => '');
		self::field($key, 'sln-input--simple', $args, function ($name) use ($value, $args) {
			$id = SLN_Form::makeID($name);
			?>
	<div class="sbs-sms__secret">
		<input type="text" class="sln-input sln-input--text" name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($value); ?>" readonly<?php echo $args['help'] ? ' aria-describedby="' . esc_attr($id) . '_help"' : ''; ?>>
		<button type="button" class="sbs-sms__link" data-copy="<?php echo esc_attr($id); ?>"><?php esc_html_e('Copy', 'salon-booking-system'); ?></button>
	</div>
			<?php
		});
	}

	/**
	 * Line on top of a section: does it work, and if not, what is missing.
	 *
	 * @param bool   $ready
	 * @param string $title
	 * @param string $text
	 */
	public static function status($ready, $title, $text)
	{
		?>
<div class="sbs-sms__status<?php echo $ready ? ' is-ready' : ''; ?>" data-status role="status">
	<span class="sbs-sms__status-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path data-icon="ok" d="M5 12l5 5 9-10"/><path data-icon="wait" d="M12 7v6M12 16.5v.01"/></svg></span>
	<p><strong data-status-title><?php echo esc_html($title); ?></strong><span data-status-text><?php echo esc_html($text); ?></span></p>
</div>
		<?php
	}

	/**
	 * On/off setting in a list of them (.sbs-sms__sets).
	 *
	 * @param string $key
	 * @param bool   $on   saved value
	 * @param array  $args label, help, was
	 *                     pro true when the free edition can't use it
	 */
	public static function set($key, $on, array $args)
	{
		$args += array('help' => '', 'was' => '', 'pro' => false);
		$name = "salon_settings[$key]";
		$id = SLN_Form::makeID($name);
		$locked = $args['pro'] && !defined('SLN_VERSION_PAY');
		$class = 'sbs-set' . ($args['pro'] ? ' sln-profeature' : '') . ($locked ? ' sln-profeature--disabled sln-profeature__tooltip-wrapper' : '');
		echo '<div class="' . esc_attr($class) . '">';
		if ($args['pro']) {
			$trigger = $id;
			$additional_classes = 'sln-profeature__cta--smallwrapper';
			include SLN_Plugin::getInstance()->getViewFile('metabox/_pro_feature_tooltip');
		}
		?>
	<div class="sln-switch<?php echo $args['pro'] ? ' sln-profeature__input' : ''; ?>">
		<input type="hidden" value="0" name="<?php echo esc_attr($name); ?>">
		<input type="checkbox" name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" value="1"<?php checked($on && !$locked); ?> aria-describedby="<?php echo esc_attr($id); ?>_help">
		<label for="<?php echo esc_attr($id); ?>"><span><?php echo esc_html($args['label']); ?></span></label>
	</div>
		<?php
		SLN_Admin_EntityForm::help($args['help'], $args['was'], $id . '_help');
		echo '</div>';
	}

	/** "45 minutes", "1 hour", "1 hour 15 minutes". */
	public static function minutesLabel($minutes)
	{
		$hours = intdiv($minutes, 60);
		$minutes %= 60;
		$ret = array();
		if ($hours) {
			/* translators: %d: number of hours */
			$ret[] = sprintf(_n('%d hour', '%d hours', $hours, 'salon-booking-system'), $hours);
		}
		if ($minutes || !$hours) {
			/* translators: %d: number of minutes */
			$ret[] = sprintf(_n('%d minute', '%d minutes', $minutes, 'salon-booking-system'), $minutes);
		}

		return implode(' ', $ret);
	}

	/** "12 hours", "1 day", "2 weeks". */
	public static function hoursLabel($hours)
	{
		if ($hours != (int) $hours) {
			return self::minutesLabel((int) round($hours * 60));
		}
		$hours = (int) $hours;
		if ($hours && $hours % 168 === 0) {
			/* translators: %d: number of weeks */
			return sprintf(_n('%d week', '%d weeks', $hours / 168, 'salon-booking-system'), $hours / 168);
		}
		if ($hours && $hours % 24 === 0) {
			/* translators: %d: number of days */
			return sprintf(_n('%d day', '%d days', $hours / 24, 'salon-booking-system'), $hours / 24);
		}

		return sprintf(_n('%d hour', '%d hours', $hours, 'salon-booking-system'), $hours);
	}

	/**
	 * Options in hours, with the saved value when it is not one of them (the AI
	 * assistant can store any number). Without it the first option would be saved.
	 *
	 * @param array $options hours => label
	 * @param mixed $value   saved value
	 */
	public static function withHours(array $options, $value)
	{
		if (!is_numeric($value)) {
			return $options;
		}
		foreach (array_keys($options) as $hours) {
			if ((float) $hours === (float) $value) {
				return $options;
			}
		}
		$options[(string) $value] = self::hoursLabel((float) $value);
		ksort($options, SORT_NUMERIC);

		return $options;
	}

	private static function field($key, $class, array $args, $print)
	{
		$name = "salon_settings[$key]";
		$id = SLN_Form::makeID($name);
		echo '<div class="' . esc_attr(trim("sbs-field $class {$args['class']}")) . '">';
		echo '<label for="' . esc_attr($id) . '">' . esc_html($args['label']) . '</label>';
		$print($name);
		SLN_Admin_EntityForm::help($args['help'], '', $id . '_help');
		echo '</div>';
	}

	/**
	 * Where a section reads its values. The general settings, unless the page that
	 * includes the section sets $sln_scope first, for example a Multi-Shops shop:
	 * - settings SLN_Settings with the values to show;
	 * - general  the general settings, when an empty value means "the general one";
	 * - keys     the only settings that page saves: rows of other settings are left out.
	 *
	 * @param array|null $scope
	 * @param SLN_Plugin $plugin
	 * @return array the same keys, plus "has": callable that tells if a setting is shown
	 */
	public static function scope($scope, $plugin)
	{
		$scope = (is_array($scope) ? $scope : array()) + array('settings' => null, 'general' => null, 'keys' => null);
		if (!$scope['settings'] instanceof SLN_Settings) {
			$scope['settings'] = $plugin->getSettings();
		}
		$keys = is_array($scope['keys']) ? $scope['keys'] : null;
		$scope['has'] = function ($key) use ($keys) {
			return $keys === null || in_array($key, $keys, true);
		};
		return $scope;
	}

	/**
	 * Choices of a menu where an empty value means "the general one" (see scope()).
	 *
	 * @param array  $options value => label, already escaped
	 * @param string $general value of the general settings
	 * @return array
	 */
	public static function withGeneral(array $options, $general)
	{
		$label = isset($options[$general]) && $general !== ''
			/* translators: %s: value of the general settings, for example "24 hours before" */
			? sprintf(esc_html__('Same as the general settings (%s)', 'salon-booking-system'), $options[$general])
			: esc_html__('Same as the general settings', 'salon-booking-system');
		unset($options['']);
		return array('' => $label) + $options;
	}
}
