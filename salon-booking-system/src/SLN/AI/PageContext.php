<?php

/**
 * The admin page the AI panel is open on: settings tab/part, or a service or
 * assistant edit page, with the fields the merchant can see there.
 *
 * The browser lists the fields because only the page knows what it shows
 * (unsaved edits, add-on sections, fields drawn by scripts). Nothing here
 * writes anything: a proposed change is applied by filling the page's own
 * form and pressing its own Save button, so the save goes through the same
 * code, nonce and capability checks as when the merchant types it.
 *
 * What the server enforces:
 * - the user may open that page (settings capability, or edit_post);
 * - secret fields (keys, tokens, passwords…) never reach the model, whatever
 *   the browser sends;
 * - sizes are capped;
 * - a proposed change only names fields of the page, with a value that fits
 *   the field (option of the list, number, on/off…), never a locked field.
 */
class SLN_AI_PageContext
{
	const TYPE_SETTINGS  = 'settings';
	const TYPE_SERVICE   = 'service';
	const TYPE_ASSISTANT = 'assistant';

	const MAX_FIELDS      = 220;
	const MAX_LABEL       = 90;
	const MAX_HELP        = 160;
	const MAX_VALUE       = 200;
	const MAX_OPTIONS     = 40;
	const MAX_CHANGES     = 12;
	/** Characters of the field list put in the prompt; get_page_fields reads the rest. */
	const PROMPT_FIELDS_BUDGET = 9000;

	/** Field types a change may write. */
	private static $types = array('text', 'textarea', 'number', 'email', 'url', 'tel', 'select', 'checkbox', 'radio', 'time', 'date', 'color', 'hidden-switch');

	/** @var self|null */
	private static $current = null;

	/** @var array */
	private $data;

	/**
	 * @param array $data normalized
	 */
	private function __construct(array $data)
	{
		$this->data = $data;
	}

	/**
	 * @return self|null
	 */
	public static function current()
	{
		return self::$current;
	}

	/**
	 * @param self|null $context
	 */
	public static function setCurrent($context)
	{
		self::$current = $context instanceof self ? $context : null;
	}

	/**
	 * Build from the page descriptor the panel sends; null when it is missing,
	 * malformed or names a page the user may not edit.
	 *
	 * @param mixed $raw
	 * @return self|null
	 */
	public static function fromRequest($raw)
	{
		if (! is_array($raw) || empty($raw['type'])) {
			return null;
		}
		$type = (string) $raw['type'];
		$data = array(
			'type'     => $type,
			'tab'      => '',
			'part'     => '',
			'post_id'  => 0,
			'title'    => self::text(isset($raw['title']) ? $raw['title'] : '', 120),
			'section'  => self::text(isset($raw['section']) ? $raw['section'] : '', self::MAX_LABEL),
			'shop'     => self::text(isset($raw['shop']) ? $raw['shop'] : '', 80),
			'dirty'    => ! empty($raw['dirty']),
			'fields'   => array(),
		);

		if ($type === self::TYPE_SETTINGS) {
			$cap = apply_filters('salonviews/settings/capability', 'manage_salon_settings');
			if (! current_user_can($cap)) {
				return null;
			}
			$data['tab']  = sanitize_key(isset($raw['tab']) ? (string) $raw['tab'] : '');
			$data['part'] = sanitize_key(isset($raw['part']) ? (string) $raw['part'] : '');
			if ($data['tab'] === '') {
				return null;
			}
		} elseif ($type === self::TYPE_SERVICE || $type === self::TYPE_ASSISTANT) {
			$postId = isset($raw['post_id']) ? absint($raw['post_id']) : 0;
			$post   = $postId ? get_post($postId) : null;
			$expect = $type === self::TYPE_SERVICE ? SLN_Plugin::POST_TYPE_SERVICE : SLN_Plugin::POST_TYPE_ATTENDANT;
			if (! $post || $post->post_type !== $expect || ! current_user_can('edit_post', $postId)) {
				return null;
			}
			$data['post_id'] = $postId;
		} else {
			return null;
		}

		$fields = isset($raw['fields']) && is_array($raw['fields']) ? $raw['fields'] : array();
		$seen   = array();
		foreach ($fields as $field) {
			if (count($data['fields']) >= self::MAX_FIELDS) {
				break;
			}
			$clean = self::cleanField($field);
			if (! $clean || isset($seen[ $clean['name'] ])) {
				continue;
			}
			$seen[ $clean['name'] ] = true;
			$data['fields'][]       = $clean;
		}

		return new self($data);
	}

	/**
	 * @param mixed $field
	 * @return array|null
	 */
	private static function cleanField($field)
	{
		if (! is_array($field) || empty($field['name']) || ! is_string($field['name'])) {
			return null;
		}
		$name = substr(trim($field['name']), 0, 160);
		if ($name === '' || ! preg_match('/^[A-Za-z0-9_\-\[\]]+$/', $name)) {
			return null;
		}
		$type = isset($field['type']) ? strtolower((string) $field['type']) : 'text';
		if ($type === 'password' || $type === 'file') {
			return null;
		}
		if (! in_array($type, self::$types, true)) {
			$type = 'text';
		}

		$out = array(
			'name'    => $name,
			'label'   => self::text(isset($field['label']) ? $field['label'] : '', self::MAX_LABEL),
			'type'    => $type,
			'section' => self::text(isset($field['section']) ? $field['section'] : '', self::MAX_LABEL),
			'help'    => self::text(isset($field['help']) ? $field['help'] : '', self::MAX_HELP),
			'locked'  => ! empty($field['locked']) ? self::text((string) $field['locked'], 20) : '',
		);
		if ($out['label'] === '') {
			$out['label'] = $name;
		}

		if (! empty($field['secret']) || self::isSecret($name, $out['label'])) {
			// Shown to the model as set / empty only, never changeable.
			$out['type']   = 'secret';
			$out['value']  = isset($field['value']) && (string) $field['value'] !== '' ? 'set' : 'empty';
			$out['locked'] = 'secret';
			$out['help']   = '';

			return $out;
		}

		$out['value'] = self::text(isset($field['value']) ? $field['value'] : '', self::MAX_VALUE, $type === 'textarea');
		foreach (array('min', 'max', 'step') as $attr) {
			if (isset($field[ $attr ]) && is_numeric($field[ $attr ])) {
				$out[ $attr ] = $field[ $attr ] + 0;
			}
		}
		if (in_array($type, array('select', 'radio'), true)) {
			$out['options'] = array();
			$options        = isset($field['options']) && is_array($field['options']) ? $field['options'] : array();
			foreach (array_slice($options, 0, self::MAX_OPTIONS) as $opt) {
				if (! is_array($opt) || ! isset($opt['value'])) {
					continue;
				}
				$out['options'][] = array(
					'value' => self::text($opt['value'], 80),
					'label' => self::text(isset($opt['label']) ? $opt['label'] : $opt['value'], 60),
				);
			}
			if (! $out['options']) {
				return null;
			}
			foreach ($out['options'] as $opt) {
				if (strpos($opt['value'] . $opt['label'], '@') !== false) {
					// A list of people (user accounts): never sent to the model, chosen by hand.
					$out['options'] = array();
					$out['type']    = 'text';
					$out['value']   = $out['value'] !== '' ? 'set' : 'empty';
					$out['locked']  = 'people list';
					break;
				}
			}
		}

		return $out;
	}

	/**
	 * Keys, tokens, passwords and the like: the model never sees nor writes them.
	 *
	 * @param string $name
	 * @param string $label
	 * @return bool
	 */
	public static function isSecret($name, $label = '')
	{
		$key = strtolower(preg_replace('/^.*\[([^\]]+)\]$/', '$1', str_replace('[]', '', (string) $name)));
		// Whole name too: nested settings like salon_settings[gateway][secret].
		$haystack = strtolower((string) $name) . ' ' . $key;
		$pattern  = '/(secret|token|passw|pwd|api_?key|apikey|_key\b|_key_|key_id|private|signature|client_id|clientid|account_?sid|account_?id|_account\b|auth_?id|\bsid\b|_sid\b|sid_|merchant_?id|publishable|licen[cs]e|webhook|hash|salt|credential|app_?id|recaptcha_site|access_?code|pin\b)/';
		if (preg_match($pattern, $haystack)) {
			return true;
		}
		$label = strtolower((string) $label);

		return (bool) preg_match('/(secret|token|password|api key|apikey|chiave api|private key|licen[cs]e key|account id|account sid|auth)/', $label);
	}

	/**
	 * @param mixed $value
	 * @param int   $max
	 * @param bool  $multiline
	 * @return string
	 */
	private static function text($value, $max, $multiline = false)
	{
		if (is_array($value) || is_object($value)) {
			return '';
		}
		$value = (string) $value;
		$value = $multiline ? sanitize_textarea_field($value) : sanitize_text_field($value);

		return SLN_AI_MessageFormat::truncate($value, $max);
	}

	/**
	 * @return array
	 */
	public function toArray()
	{
		return $this->data;
	}

	/**
	 * @return string
	 */
	public function type()
	{
		return $this->data['type'];
	}

	/**
	 * Stable key of the page (undo is offered on the same page only).
	 *
	 * @return string
	 */
	public function key()
	{
		if ($this->data['type'] === self::TYPE_SETTINGS) {
			return 'settings:' . $this->data['tab'] . ':' . $this->data['part'];
		}

		return $this->data['type'] . ':' . $this->data['post_id'];
	}

	/**
	 * @param string $name
	 * @return array|null
	 */
	public function field($name)
	{
		foreach ($this->data['fields'] as $field) {
			if ($field['name'] === $name) {
				return $field;
			}
		}

		return null;
	}

	/**
	 * Section names, in page order.
	 *
	 * @return string[]
	 */
	public function sections()
	{
		$out = array();
		foreach ($this->data['fields'] as $field) {
			if ($field['section'] !== '' && ! in_array($field['section'], $out, true)) {
				$out[] = $field['section'];
			}
		}

		return $out;
	}

	/**
	 * @param string $section '' for all
	 * @return array[]
	 */
	public function fieldsOf($section = '')
	{
		if ($section === '') {
			return $this->data['fields'];
		}
		$needle = strtolower(trim($section));
		$out    = array();
		foreach ($this->data['fields'] as $field) {
			if (strtolower($field['section']) === $needle || ( $needle !== '' && strpos(strtolower($field['section']), $needle) !== false )) {
				$out[] = $field;
			}
		}

		return $out;
	}

	/**
	 * One line per field for the prompt.
	 *
	 * @param array $field
	 * @return string
	 */
	public static function fieldLine(array $field)
	{
		$line = $field['name'] . ' | ' . $field['label'] . ' | ' . $field['type'];
		if (! empty($field['options'])) {
			$opts = array();
			foreach ($field['options'] as $opt) {
				$opts[] = $opt['value'] === $opt['label'] ? $opt['value'] : $opt['value'] . '=' . $opt['label'];
			}
			$line .= ' [' . implode('; ', $opts) . ']';
		}
		foreach (array('min', 'max') as $attr) {
			if (isset($field[ $attr ])) {
				$line .= ' ' . $attr . '=' . $field[ $attr ];
			}
		}
		$value = $field['type'] === 'checkbox' || $field['type'] === 'hidden-switch'
			? ( self::isOn($field['value']) ? 'on' : 'off' )
			: ( $field['value'] === '' ? '(empty)' : '"' . str_replace(array("\r", "\n"), array('', ' ⏎ '), $field['value']) . '"' );
		$line .= ' | now: ' . $value;
		if ($field['locked'] !== '') {
			$line .= ' | LOCKED(' . $field['locked'] . ')';
		}
		if ($field['help'] !== '') {
			$line .= ' | ' . $field['help'];
		}

		return $line;
	}

	/**
	 * The PAGE block of the system prompt.
	 *
	 * @return string
	 */
	public function promptBlock()
	{
		$d     = $this->data;
		$lines = array('PAGE (the admin page the merchant has open now):');
		if ($d['type'] === self::TYPE_SETTINGS) {
			$lines[] = 'Settings page, tab "' . $d['tab'] . '"' . ( $d['part'] !== '' ? ', part "' . $d['part'] . '"' : '' ) . ( $d['title'] !== '' ? ' — ' . $d['title'] : '' ) . '.';
		} else {
			$lines[] = ( $d['type'] === self::TYPE_SERVICE ? 'Service' : 'Assistant (staff member)' ) . ' edit page, id ' . $d['post_id'] . ( $d['title'] !== '' ? ', "' . $d['title'] . '"' : ' (new, not saved yet)' ) . '.';
		}
		if ($d['section'] !== '') {
			$lines[] = 'Section in view: ' . $d['section'] . '.';
		}
		if ($d['shop'] !== '') {
			$lines[] = 'Multi-Shops: this page edits the shop "' . $d['shop'] . '". Changes made here apply to that shop.';
		}
		if ($d['dirty']) {
			$lines[] = 'The form has unsaved changes made by the merchant.';
		}
		$lines[] = 'Fields (name | label | type [options] | now: current value | LOCKED | help):';

		$used    = 0;
		$skipped = array();
		foreach ($d['fields'] as $field) {
			$line = self::fieldLine($field);
			if ($used + strlen($line) > self::PROMPT_FIELDS_BUDGET) {
				$skipped[ $field['section'] !== '' ? $field['section'] : '-' ] = true;
				continue;
			}
			$used += strlen($line) + 1;
			$section = $field['section'] !== '' ? '[' . $field['section'] . '] ' : '';
			$lines[] = $section . $line;
		}
		if (! $d['fields']) {
			$lines[] = '(none)';
		}
		if ($skipped) {
			$lines[] = 'More fields not listed, read them with get_page_fields: ' . implode(', ', array_keys($skipped)) . '.';
		}

		return implode("\n", $lines);
	}

	/**
	 * @param mixed $value
	 * @return bool
	 */
	public static function isOn($value)
	{
		if (is_bool($value)) {
			return $value;
		}

		return in_array(strtolower(trim((string) $value)), array('1', 'on', 'yes', 'true'), true);
	}

	/**
	 * Check a list of proposed changes against the page.
	 *
	 * @param mixed $changes list of {field, value}
	 * @return array|WP_Error list of {field, label, section, type, before, after, before_label, after_label}
	 */
	public function validateChanges($changes)
	{
		if (! is_array($changes) || ! $changes) {
			return new WP_Error('sln_ai_page_no_changes', 'No changes given. Pass changes: [{field, value}] with field names from PAGE.');
		}
		if (count($changes) > self::MAX_CHANGES) {
			return new WP_Error('sln_ai_page_too_many', sprintf('Too many changes at once (max %d). Propose the most important ones first.', self::MAX_CHANGES));
		}

		$out    = array();
		$errors = array();
		foreach ($changes as $change) {
			if (! is_array($change) || ! isset($change['field'])) {
				$errors[] = 'Each change needs field and value.';
				continue;
			}
			$name  = (string) $change['field'];
			$field = $this->field($name);
			if (! $field) {
				$errors[] = sprintf('"%s" is not a field of this page. Use the exact name from PAGE or get_page_fields.', $name);
				continue;
			}
			if ($field['type'] === 'secret') {
				$errors[] = sprintf('"%s" holds a secret: never write it. Tell the merchant to paste it in the field themselves.', $field['label']);
				continue;
			}
			if ($field['locked'] !== '') {
				$errors[] = sprintf('"%s" is locked (%s): the merchant cannot change it here.', $field['label'], $field['locked']);
				continue;
			}
			$value = isset($change['value']) ? $change['value'] : '';
			$after = $this->normalizeValue($field, $value);
			if (is_wp_error($after)) {
				$errors[] = $after->get_error_message();
				continue;
			}
			if ((string) $after === (string) $this->normalizeCurrent($field)) {
				continue;
			}
			$out[ $name ] = array(
				'field'        => $name,
				'label'        => $field['label'],
				'section'      => $field['section'],
				'type'         => $field['type'],
				'before'       => (string) $this->normalizeCurrent($field),
				'after'        => (string) $after,
				'before_label' => $this->displayValue($field, $this->normalizeCurrent($field)),
				'after_label'  => $this->displayValue($field, $after),
			);
		}

		if ($errors) {
			return new WP_Error('sln_ai_page_invalid', implode(' ', $errors));
		}
		if (! $out) {
			return new WP_Error('sln_ai_page_same', 'These fields already have those values: nothing to change. Tell the merchant.');
		}

		return array_values($out);
	}

	/**
	 * @param array $field
	 * @return string
	 */
	private function normalizeCurrent(array $field)
	{
		if ($field['type'] === 'checkbox' || $field['type'] === 'hidden-switch') {
			return self::isOn($field['value']) ? '1' : '0';
		}

		return (string) $field['value'];
	}

	/**
	 * @param array $field
	 * @param mixed $value
	 * @return string|WP_Error
	 */
	private function normalizeValue(array $field, $value)
	{
		if (is_array($value) || is_object($value)) {
			return new WP_Error('sln_ai_page_value', sprintf('"%s" takes a single value.', $field['label']));
		}
		$label = $field['label'];
		switch ($field['type']) {
			case 'checkbox':
			case 'hidden-switch':
				if (is_bool($value)) {
					return $value ? '1' : '0';
				}
				$v = strtolower(trim((string) $value));
				if (in_array($v, array('1', 'on', 'yes', 'true'), true)) {
					return '1';
				}
				if (in_array($v, array('0', 'off', 'no', 'false', ''), true)) {
					return '0';
				}

				return new WP_Error('sln_ai_page_value', sprintf('"%s" is on/off: use true or false.', $label));
			case 'select':
			case 'radio':
				$v = trim((string) $value);
				foreach ($field['options'] as $opt) {
					if ((string) $opt['value'] === $v) {
						return $opt['value'];
					}
				}
				foreach ($field['options'] as $opt) {
					if (strtolower($opt['label']) === strtolower($v)) {
						return $opt['value'];
					}
				}

				return new WP_Error('sln_ai_page_value', sprintf('"%s" must be one of its options (value before =).', $label));
			case 'number':
				$v = str_replace(',', '.', trim((string) $value));
				if ($v === '' || ! is_numeric($v)) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" needs a number.', $label));
				}
				if (isset($field['min']) && $v + 0 < $field['min']) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" must be at least %s.', $label, $field['min']));
				}
				if (isset($field['max']) && $v + 0 > $field['max']) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" must be at most %s.', $label, $field['max']));
				}

				return $v;
			case 'email':
				$v = sanitize_email((string) $value);
				if ((string) $value !== '' && ! is_email($v)) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" needs a valid email address.', $label));
				}

				return $v;
			case 'url':
				return esc_url_raw(trim((string) $value));
			case 'time':
				$v = trim((string) $value);
				if ($v !== '' && ! preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $v)) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" needs a time as HH:MM.', $label));
				}

				return $v === '' ? '' : sprintf('%02d:%s', (int) strtok($v, ':'), substr($v, -2));
			case 'date':
				$v = trim((string) $value);
				if ($v !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" needs a date as YYYY-MM-DD.', $label));
				}

				return $v;
			case 'color':
				$v = trim((string) $value);
				if (! preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $v)) {
					return new WP_Error('sln_ai_page_value', sprintf('"%s" needs a colour like #1a2b3c.', $label));
				}

				return $v;
			case 'textarea':
				return sanitize_textarea_field((string) $value);
			default:
				return sanitize_text_field((string) $value);
		}
	}

	/**
	 * @param array  $field
	 * @param string $value
	 * @return string
	 */
	private function displayValue(array $field, $value)
	{
		if ($field['type'] === 'checkbox' || $field['type'] === 'hidden-switch') {
			return $value === '1' ? __('On', 'salon-booking-system') : __('Off', 'salon-booking-system');
		}
		if (! empty($field['options'])) {
			foreach ($field['options'] as $opt) {
				if ((string) $opt['value'] === (string) $value) {
					return $opt['label'];
				}
			}
		}
		if ($value === '') {
			return __('(empty)', 'salon-booking-system');
		}

		return SLN_AI_MessageFormat::truncate($value, 80);
	}
}
