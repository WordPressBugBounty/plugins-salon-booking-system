<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * New booking form design (v2).
 *
 * On by default, also on sites that update from a version without it; the salon can
 * go back to the classic design in Settings > Style ("booking_form_v2"). When it is on:
 * - core views that have a copy in views/v2/ are served from there
 *   (theme overrides and add-on views are left alone);
 * - css/booking-form-v2.css is loaded after salon.css;
 * - the wrappers get the "sln-v2" class, so the CSS only touches this design.
 *
 * The v2 views keep every ID, field name, data-salon-* attribute and hook of
 * the classic views: salon.js and the add-ons work the same way.
 */
class SLN_Helper_BookingFormV2
{
	const SETTING = 'booking_form_v2';

	/** Default accent when the site has no custom colors. */
	const DEFAULT_ACCENT = '#3D5F9B';

	private static $enabled = null;

	public static function init()
	{
		add_filter('sln.templating.getViewFile', array(__CLASS__, 'filterViewFile'), 1, 2);
	}

	public static function isEnabled()
	{
		if (self::$enabled === null) {
			$stored = SLN_Plugin::getInstance()->getSettings()->get(self::SETTING);
			// never saved = the salon has not chosen: on. Unticked in Settings > Style = '0': off
			$on = $stored === null ? true : (bool) $stored;
			self::$enabled = (bool) apply_filters('sln.booking_form_v2.enabled', $on);
		}

		return self::$enabled;
	}

	/** For tests and for the settings page right after a save. */
	public static function reset()
	{
		self::$enabled = null;
	}

	/**
	 * Serve views/v2/<view>.php in place of the core views/<view>.php.
	 */
	public static function filterViewFile($file, $view)
	{
		if (!$file || !self::isEnabled() || is_admin() && !wp_doing_ajax()) {
			return $file;
		}
		$core = SLN_PLUGIN_DIR . '/views/' . $view . '.php';
		if (wp_normalize_path($file) !== wp_normalize_path($core)) {
			return $file; // theme override or add-on view: keep it
		}
		$v2 = SLN_PLUGIN_DIR . '/views/v2/' . $view . '.php';

		return file_exists($v2) ? $v2 : $file;
	}

	/**
	 * Path of a shortcode partial for an include inside a v2 view:
	 * the v2 copy when there is one, else the classic file.
	 */
	public static function partial($name)
	{
		$v2 = SLN_PLUGIN_DIR . '/views/v2/shortcode/' . $name . '.php';

		return file_exists($v2) ? $v2 : SLN_PLUGIN_DIR . '/views/shortcode/' . $name . '.php';
	}

	/**
	 * Steps shown in "Step n of N": no fbphone (it is an extra screen),
	 * no thank-you page, and the forecast screen only while it is on screen.
	 *
	 * Takes any shortcode with getSteps()/getCurrentStep(): the Packages add-on
	 * renders the same progress bar for its own wizard.
	 *
	 * @param SLN_Shortcode_Salon|object $salon
	 * @return array{0:int,1:int} current number, total
	 */
	public static function stepPosition($salon)
	{
		if (!is_object($salon) || !method_exists($salon, 'getSteps') || !method_exists($salon, 'getCurrentStep')) {
			return array(1, 1);
		}
		$current = $salon->getCurrentStep();
		$all = array_values((array) $salon->getSteps());
		$detailsAt = array_search('details', $all, true);
		$currentAt = array_search($current, $all, true);
		$detailsBehind = $detailsAt !== false && $currentAt !== false && $currentAt >= $detailsAt;
		$steps = array();
		foreach ($salon->getSteps() as $s) {
			// "Welcome back" is an entry screen, not a step: counting it made "1 of 7" then "1 of 6"
			if (in_array($s, array('fbphone', 'thankyou', 'forecast'), true)) {
				continue;
			}
			// a logged-in customer with a complete profile never sees the details step. Once it is
			// behind, count it unless it was really skipped: a guest who just got an account there
			// would otherwise look like a customer who skipped it
			if ($s === 'details' && $detailsBehind) {
				if (!empty($_SESSION['sln_details_auto_skipped'])) {
					continue;
				}
			} elseif ($s === 'details' && method_exists($salon, 'getStepObject')) {
				$detailsStep = $salon->getStepObject('details');
				if (is_object($detailsStep) && method_exists($detailsStep, 'isAutoSkipped') && $detailsStep->isAutoSkipped()) {
					continue;
				}
			}
			$steps[] = $s;
		}
		$index = array_search($current, $steps, true);

		return array($index === false ? count($steps) : $index + 1, count($steps));
	}

	/**
	 * CSS variables for the v2 design, from the Style colors when they are on.
	 *
	 * Same roles as the texts and the preview in Settings > Style: main = titles, buttons,
	 * dates; text = descriptions and details; background = behind the form and text on buttons.
	 * Cards, lines and switches are the background with some of the text color.
	 * Without own colors only accent and text are printed: the stylesheet has the rest.
	 */
	public static function cssVariables()
	{
		$settings = SLN_Plugin::getInstance()->getSettings();
		if (!$settings->isCustomColorsEnabled()) {
			return self::printVariables(array(
				'accent'    => self::DEFAULT_ACCENT,
				'on-accent' => self::readableOn(self::DEFAULT_ACCENT),
				'text'      => '#0E223E',
			));
		}

		$palette = SLN_Helper_CustomColorsCss::getPalette((array) $settings->get('style_colors'));
		$accent = self::hex($palette['main-a'], self::DEFAULT_ACCENT);
		$muted = self::hex($palette['text-a'], '#4E5C68');
		$ground = SLN_Helper_CustomColorsCss::parse($palette['background-a']);

		// See-through background: what is behind it is unknown. Light texts mean a dark page.
		// Cards, sticky bar and dialogs stay solid, or the page would show through them.
		$behind = self::contrast($muted, '#FFFFFF') >= self::contrast($muted, '#1B1B1B') ? '#FFFFFF' : '#1B1B1B';
		$base = self::mix(sprintf('#%02X%02X%02X', $ground[0], $ground[1], $ground[2]), $behind, $ground[3]);

		// The background color is also the text on buttons, unless it can not be read there.
		$onAccent = $ground[3] >= 1 && self::contrast($accent, $base) >= 3 ? $base : self::readableOn($accent);

		return self::printVariables(array(
			'accent'      => $accent,
			'on-accent'   => $onAccent,
			'text'        => $accent,
			'muted'       => $muted,
			'ground'      => $ground[3] >= 1 ? $base : $palette['background-a'],
			'card'        => self::mix($muted, $base, 0.1),
			'segment'     => self::mix($muted, $base, 0.22),
			'line'        => self::mix($muted, $base, 0.25),
			'line-strong' => self::mix($muted, $base, 0.4),
			'ring'        => self::mix($muted, $base, 0.55),
			'faint'       => self::mix($muted, $base, 0.55),
			'danger'      => self::contrast('#B42318', $base) >= 3 ? '#B42318' : '#FF9C92',
		));
	}

	private static function printVariables(array $variables)
	{
		$css = '';
		foreach ($variables as $name => $value) {
			$css .= '--sln-v2-' . $name . ':' . esc_attr($value) . ';';
		}

		return $css;
	}

	/** White or near-black, whichever has more contrast with the color. */
	private static function readableOn($color)
	{
		return self::contrast($color, '#FFFFFF') >= self::contrast($color, '#1B1B1B') ? '#FFFFFF' : '#1B1B1B';
	}

	/** $front over $back with the given opacity, as a solid color. */
	private static function mix($front, $back, $opacity)
	{
		$f = SLN_Helper_CustomColorsCss::parse($front);
		$b = SLN_Helper_CustomColorsCss::parse($back);
		$c = array();
		foreach (array(0, 1, 2) as $i) {
			$c[] = (int) round($f[$i] * $opacity + $b[$i] * (1 - $opacity));
		}

		return sprintf('#%02X%02X%02X', $c[0], $c[1], $c[2]);
	}

	private static function hex($color, $fallback)
	{
		$c = SLN_Helper_CustomColorsCss::parse($color);
		if (!$c || $c[3] < 0.5) {
			return $fallback;
		}

		return sprintf('#%02X%02X%02X', $c[0], $c[1], $c[2]);
	}

	private static function luminance($hex)
	{
		$c = SLN_Helper_CustomColorsCss::parse($hex);
		$l = array();
		foreach (array(0, 1, 2) as $i) {
			$v = $c[$i] / 255;
			$l[] = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
		}

		return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	}

	public static function contrast($a, $b)
	{
		$la = self::luminance($a);
		$lb = self::luminance($b);

		return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
	}

	/**
	 * Input options for a checkout field in the new design: phone keypad (type=tel)
	 * and autocomplete hints. Unchanged when the new design is off.
	 *
	 * @param string $key      checkout field key (firstname, email, phone...)
	 * @param array  $settings SLN_Form::fieldText() settings
	 * @return array
	 */
	public static function fieldOptions($key, array $settings)
	{
		if (!self::isEnabled()) {
			return $settings;
		}
		$map = array(
			'firstname'        => 'given-name',
			'lastname'         => 'family-name',
			'email'            => 'email',
			'phone'            => 'tel-national',
			'address'          => 'street-address',
			'password'         => 'new-password',
			'password_confirm' => 'new-password',
		);
		if ($key === 'phone') {
			$settings['type'] = 'tel';
		}
		if (isset($map[$key]) && !isset($settings['attrs']['autocomplete'])) {
			$settings['attrs']['autocomplete'] = $map[$key];
		}
		return $settings;
	}

	/**
	 * Tags allowed when printing shortcode/_editable_snippet: the post tags
	 * plus the text input that the view adds for administrators.
	 *
	 * @return array for wp_kses()
	 */
	public static function snippetAllowedHtml()
	{
		$allowed          = wp_kses_allowed_html('post');
		$allowed['input'] = array('class' => true, 'id' => true, 'value' => true, 'type' => true);
		return $allowed;
	}
}
