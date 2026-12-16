<?php
// phpcs:ignoreFile WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
// phpcs:ignoreFile WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

/**
 * Builds the runtime custom-colors stylesheet (uploads/sln-colors.css) by
 * substituting the {color-*} tokens in the compiled css/sln-colors--custom.css
 * with the salon's chosen palette.
 *
 * The generated file is a build artifact: historically it was only (re)written
 * when the Style settings tab was saved, so any plugin update that shipped new
 * token rules (e.g. the forecast/login step colors) would not take effect until
 * an admin manually re-saved Style settings on every site. maybeRegenerate()
 * removes that friction by rebuilding the file whenever it is missing or older
 * than its source template.
 */
class SLN_Helper_CustomColorsCss
{
	const SOURCE_RELATIVE = '/css/sln-colors--custom.css';
	const GENERATED_NAME  = 'sln-colors.css';

	/** Standard colors, used when a chosen one is missing. */
	private static $defaults = array(
		'background' => 'rgb(255,255,255)',
		'main'       => 'rgb(2,119,189)',
		'text'       => 'rgb(68,68,68)',
	);

	/** Opacity of the lighter shades made from each color. */
	private static $shades = array(
		'background' => array('b' => 0.5, 'c' => 0.25, 'd' => 0.1),
		'main'       => array('b' => 0.75, 'c' => 0.5, 'd' => 0.25),
		'text'       => array('b' => 0.75, 'c' => 0.5, 'd' => 0.25, 'e' => 0.1),
	);

	/** @return array background|main|text => standard color */
	public static function getDefaults()
	{
		return self::$defaults;
	}

	/**
	 * Read a CSS color.
	 *
	 * @param mixed $value #abc, #aabbcc, rgb(), rgba() or "transparent"
	 * @return array|null array(red, green, blue, opacity), null when it is not a color
	 */
	public static function parse($value)
	{
		$value = is_string($value) ? strtolower(trim($value)) : '';
		if ($value === 'transparent') {
			return array(0, 0, 0, 0.0);
		}
		if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/', $value, $m)) {
			$hex = strlen($m[1]) === 3 ? preg_replace('/(.)/', '$1$1', $m[1]) : $m[1];

			return array(hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), 1.0);
		}
		if (!preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(\d*\.?\d+)\s*)?\)$/', $value, $m)) {
			return null;
		}

		return array(
			min(255, (int) $m[1]),
			min(255, (int) $m[2]),
			min(255, (int) $m[3]),
			isset($m[4]) ? min(1.0, (float) $m[4]) : 1.0,
		);
	}

	/**
	 * The full set of 13 colors (background-a..d, main-a..d, text-a..e) from
	 * the three chosen ones. The shades are always worked out again, so they
	 * can not be missing, broken or left over from another color.
	 *
	 * @param mixed $colors   chosen colors, keyed like the style_colors setting
	 * @param mixed $fallback colors to use where a chosen one can not be read
	 * @return array
	 */
	public static function getPalette($colors, $fallback = array())
	{
		$ret = array();
		foreach (self::$shades as $name => $shades) {
			$key = $name . '-a';
			$base = isset($colors[$key]) && is_string($colors[$key]) ? trim($colors[$key]) : '';
			if (!self::parse($base)) {
				$base = $base !== '' && isset($fallback[$key]) && self::parse($fallback[$key])
					? $fallback[$key]
					: self::$defaults[$name];
			}
			$rgb = self::parse($base);
			$ret[$key] = strpos($base, 'rgb') === 0 ? $base : self::format($rgb, $rgb[3]);
			foreach ($shades as $shade => $opacity) {
				$ret[$name . '-' . $shade] = self::format($rgb, $opacity);
			}
		}

		return $ret;
	}

	private static function format(array $rgb, $opacity)
	{
		$channels = $rgb[0] . ',' . $rgb[1] . ',' . $rgb[2];

		return $opacity < 1
			? 'rgba(' . $channels . ',' . rtrim(rtrim(number_format($opacity, 2, '.', ''), '0'), '.') . ')'
			: 'rgb(' . $channels . ')';
	}

	public static function getSourcePath()
	{
		return SLN_PLUGIN_DIR . self::SOURCE_RELATIVE;
	}

	public static function getGeneratedPath()
	{
		$dir = wp_upload_dir();

		return rtrim($dir['basedir'], '/\\') . '/' . self::GENERATED_NAME;
	}

	/**
	 * Regenerate uploads/sln-colors.css from the token template + chosen colors.
	 *
	 * @return bool true on success, false when the source template is unreadable
	 *              or the file could not be written.
	 */
	public static function regenerate(SLN_Settings $settings)
	{
		$source = self::getSourcePath();
		if (!is_readable($source)) {
			return false;
		}

		$css    = file_get_contents($source);
		foreach (self::getPalette($settings->get('style_colors')) as $k => $v) {
			$css = str_replace("{color-$k}", $v, $css);
		}

		return false !== file_put_contents(self::getGeneratedPath(), $css);
	}

	/**
	 * The generated file is stale when it is missing or older than the compiled
	 * source template (e.g. right after a plugin update). filemtime is enough: a
	 * zip-based update extracts the new source with a fresh mtime while the
	 * previously generated file keeps its older save time.
	 */
	public static function isStale()
	{
		$generated = self::getGeneratedPath();
		if (!file_exists($generated)) {
			return true;
		}

		$source = self::getSourcePath();
		if (!file_exists($source)) {
			return false; // Nothing to rebuild from.
		}

		return filemtime($source) > filemtime($generated);
	}

	/**
	 * Rebuild the generated stylesheet only when custom colors are enabled and
	 * the file is stale. Safe to call on every front-end request: the work runs
	 * at most once after each update (afterwards the generated file is newer
	 * than its source, so isStale() short-circuits).
	 */
	public static function maybeRegenerate(SLN_Settings $settings)
	{
		if (!$settings->get('style_colors_enabled')) {
			return;
		}
		if (!self::isStale()) {
			return;
		}
		self::regenerate($settings);
	}
}
