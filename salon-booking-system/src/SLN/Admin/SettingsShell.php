<?php
// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped

/**
 * Admin UI v2 settings shell: grouped side menu, settings search and the
 * save bar. Used by SLN_Admin_Settings only when
 * SLN_Action_InitScripts::isAdminUiV2() is true; tab slugs, URLs and the
 * save request are unchanged.
 */
class SLN_Admin_SettingsShell
{
	const SEARCH_ACTION = 'sln_settings_search_index';
	const SEARCH_NONCE = 'sln_settings_search';

	/** @var SLN_Plugin */
	private $plugin;

	/** @var array slug => label */
	private $tabs;

	public function __construct(SLN_Plugin $plugin, array $tabs)
	{
		$this->plugin = $plugin;
		$this->tabs = $tabs;
	}

	/**
	 * Menu groups, in order. Add-on tabs that no group lists go under
	 * "More". Filter: sln.settings.tab_groups.
	 *
	 * @return array group key => array('label' => string, 'tabs' => string[])
	 */
	public function getGroups()
	{
		$groups = apply_filters('sln.settings.tab_groups', array(
			'business' => array(
				'label' => __('Business', 'salon-booking-system'),
				'tabs' => array('general', 'booking'),
			),
			'messages' => array(
				'label' => __('Messages', 'salon-booking-system'),
				'tabs' => array('general:messages', 'general:followups'),
			),
			'money' => array(
				'label' => __('Checkout & payments', 'salon-booking-system'),
				'tabs' => array('checkout', 'payments'),
			),
			'website' => array(
				'label' => __('Website', 'salon-booking-system'),
				'tabs' => array('style', 'general:pages'),
			),
			'connections' => array(
				'label' => __('Connections', 'salon-booking-system'),
				'tabs' => array('gcalendar', 'general:integrations', 'general:security'),
			),
			'help' => array(
				'label' => __('Help', 'salon-booking-system'),
				'tabs' => array('documentation'),
			),
		), $this->tabs);

		$placed = array();
		foreach ($groups as $key => $group) {
			$groups[$key]['tabs'] = array_values(array_filter(
				isset($group['tabs']) ? (array) $group['tabs'] : array(),
				function ($entry) {
					list($slug, $part) = self::splitEntry($entry);
					if (!isset($this->tabs[$slug])) {
						return false;
					}

					return $part === '' || isset(self::getParts($slug)[$part]);
				}
			));
			foreach ($groups[$key]['tabs'] as $entry) {
				list($slug) = self::splitEntry($entry);
				$placed[] = $slug;
			}
		}

		$unplaced = array_values(array_diff(array_keys($this->tabs), $placed));
		if ($unplaced) {
			$groups['more'] = array(
				'label' => __('More', 'salon-booking-system'),
				'tabs' => $unplaced,
			);
		}

		return array_filter($groups, function ($group) {
			return !empty($group['tabs']);
		});
	}

	/**
	 * Parts of a tab: groups of its sections that the v2 menu lists as
	 * pages of their own (settings.php?tab=general&part=messages). The
	 * whole tab is still one form, so every field is posted on save and
	 * old links to the tab keep working; a part only shows its sections.
	 * Sections no part lists, add-on ones included, stay on the tab's main
	 * page. Filter: sln.settings.tab_parts.
	 *
	 * @param string $tab
	 * @return array part key => array('label' => string, 'sections' => string[] box ids)
	 */
	public static function getParts($tab)
	{
		$parts = apply_filters('sln.settings.tab_parts', array(
			'general' => array(
				'messages' => array(
					'label' => __('Email & SMS', 'salon-booking-system'),
					'sections' => array('sln-sms_services', 'sln-email_new_booking', 'sln-email_services'),
				),
				'followups' => array(
					'label' => __('Follow-ups & reviews', 'salon-booking-system'),
					'sections' => array('sln-automatic_follow-up', 'sln-automatic_feedback_reminder'),
				),
				'pages' => array(
					'label' => __('Pages', 'salon-booking-system'),
					'sections' => array('sln-salon_booking_system_required_pages'),
				),
				'integrations' => array(
					'label' => __('Integrations', 'salon-booking-system'),
					'sections' => array('sln-api_services', 'sln-address_autofill', 'sln-zapier'),
				),
				'security' => array(
					'label' => __('Security', 'salon-booking-system'),
					'sections' => array('sln-bot_protection', 'sln-rate_limiting'),
				),
			),
		));

		return isset($parts[$tab]) && is_array($parts[$tab]) ? $parts[$tab] : array();
	}

	/** The requested part of $tab, or '' for its main page. */
	public static function currentPart($tab)
	{
		$part = isset($_GET['part']) ? sanitize_key(wp_unslash($_GET['part'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only

		return $part !== '' && isset(self::getParts($tab)[$part]) ? $part : '';
	}

	/** @return array{0:string,1:string} tab slug, part key ('' for the main page) */
	public static function splitEntry($entry)
	{
		$bits = explode(':', (string) $entry, 2);

		return array($bits[0], isset($bits[1]) ? $bits[1] : '');
	}

	/** Menu / page title for a tab or one of its parts. */
	public function getTitle($tab, $part)
	{
		$parts = self::getParts($tab);

		return $part !== '' && isset($parts[$part])
			? $parts[$part]['label']
			: wp_strip_all_tags($this->tabs[$tab]);
	}

	/**
	 * CSS that shows only the current part's sections (and their links in
	 * the in-page section bar). Printed with the page, so nothing flashes.
	 *
	 * @return string
	 */
	public function partCss($tab, $part)
	{
		$parts = self::getParts($tab);
		if (!$parts) {
			return '';
		}
		$clean = function ($id) {
			return preg_replace('/[^A-Za-z0-9_-]/', '', $id);
		};
		// Three IDs: outranks the v2 bridge rules (two) without !important.
		$scope = 'body.sbs-ui-v2 #sln-salon--admin#sln-salon--admin#sln-salon--admin.sbs-settings-v2';
		$root = $scope . ' #sln-tab-' . $clean($tab);
		$nav = $scope . ' .sln-inpage_navbaritem';

		if ($part === '') {
			$ids = array();
			foreach ($parts as $p) {
				$ids = array_merge($ids, array_map($clean, (array) $p['sections']));
			}
			if (!$ids) {
				return '';
			}
			$boxes = array();
			$links = array();
			foreach ($ids as $id) {
				$boxes[] = $root . ' > #' . $id;
				$links[] = $nav . ':has(> a[href="#' . $id . '"])';
			}

			return implode(',', array_merge($boxes, $links)) . '{display:none}';
		}

		$ids = array_map($clean, (array) $parts[$part]['sections']);
		$notBox = '';
		$notLink = '';
		foreach ($ids as $id) {
			$notBox .= ':not(#' . $id . ')';
			$notLink .= ':not(:has(> a[href="#' . $id . '"]))';
		}

		return $root . ' > .sln-box' . $notBox . ',' . $nav . $notLink . '{display:none}';
	}

	public function renderNav($current, $part = '')
	{
		echo $this->plugin->loadView('admin/settings/_nav', array(
			'groups' => $this->getGroups(),
			'tabs' => $this->tabs,
			'shell' => $this,
			'current' => $part !== '' ? $current . ':' . $part : $current,
			'page' => SLN_Admin_Settings::PAGE,
			'icons' => $this->getIcons(),
		));
	}

	public function renderSaveBar()
	{
		echo $this->plugin->loadView('admin/settings/_save_bar', array());
	}

	/**
	 * Data for js/admin/settings-shell.js.
	 */
	public function getScriptData($current)
	{
		return array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'action' => self::SEARCH_ACTION,
			'nonce' => wp_create_nonce(self::SEARCH_NONCE),
			'currentTab' => $current,
			'currentPart' => self::currentPart($current),
			'parts' => self::getPartsForScript(),
			'baseUrl' => admin_url('admin.php?page=' . SLN_Admin_Settings::PAGE),
			'i18n' => array(
				/* translators: %d: number of changed settings */
				'changesOne' => __('%d unsaved change', 'salon-booking-system'),
				/* translators: %d: number of changed settings */
				'changesMany' => __('%d unsaved changes', 'salon-booking-system'),
				'noResults' => __('No settings match', 'salon-booking-system'),
				'loading' => __('Loading…', 'salon-booking-system'),
				'leave' => __('You have unsaved changes. Leave this page?', 'salon-booking-system'),
				'noSlots' => __('No start time fits this service on this day.', 'salon-booking-system'),
				'previewError' => __('The preview could not be loaded.', 'salon-booking-system'),
				/* translators: 1: earliest bookable date and time, 2: last bookable date */
				'windowText' => __('Today customers can book from %1$s to %2$s.', 'salon-booking-system'),
			),
		);
	}

	/**
	 * Optional preview for a tab, in a widget that starts closed. Core fills
	 * General and Booking rules; add-ons can return a view name for their own
	 * tabs with the sln.settings.rail filter.
	 *
	 * @return string|null rendered HTML
	 */
	public function renderRail($current, $part = '')
	{
		if ($part !== '') {
			return null;
		}
		$views = array(
			'general' => 'admin/settings/_rail_general',
			'booking' => 'admin/settings/_rail_booking',
		);
		$view = apply_filters('sln.settings.rail', isset($views[$current]) ? $views[$current] : null, $current);
		if (!$view) {
			return null;
		}

		if ($current === 'general') {
			$data = $this->getGeneralRailData();
		} elseif ($current === 'booking') {
			$data = $this->getBookingRailData();
		} else {
			$data = array('current' => $current);
		}

		return $this->plugin->loadView('admin/settings/_preview', array('panelView' => $view, 'panelData' => $data));
	}

	/** Booking rules rail: services for the picker and the preview request. */
	private function getBookingRailData()
	{
		$preview = new SLN_Admin_SlotPreview($this->plugin);

		return array(
			'services' => $preview->getServiceOptions(),
			'request' => array(
				'url' => admin_url('admin-ajax.php?shop=0'),
				'action' => SLN_Admin_SlotPreview::ACTION,
				'nonce' => wp_create_nonce(SLN_Admin_SlotPreview::NONCE),
			),
			'staffUrl' => $this->plugin->getSettings()->isAttendantsEnabled()
				? admin_url('edit.php?post_type=' . SLN_Plugin::POST_TYPE_ATTENDANT)
				: '',
		);
	}

	/** Values the General rail starts from; settings-shell.js keeps them in step with the form. */
	private function getGeneralRailData()
	{
		$settings = $this->plugin->getSettings();
		$sample = strtotime('next tuesday 14:30', current_time('timestamp'));

		$dates = array();
		foreach (array_keys(SLN_Enum_DateFormat::toArray()) as $key) {
			$dates[$key] = date_i18n(SLN_Enum_DateFormat::getPhpFormat($key), $sample);
		}
		$times = array();
		foreach (array_keys(SLN_Enum_TimeFormat::toArray()) as $key) {
			$times[$key] = date_i18n(SLN_Enum_TimeFormat::getPhpFormat($key), $sample);
		}

		$staff = get_posts(array(
			'post_type' => SLN_Plugin::POST_TYPE_ATTENDANT,
			'post_status' => 'publish',
			'numberposts' => 3,
			'orderby' => 'menu_order title',
			'order' => 'ASC',
			'fields' => 'ids',
		));
		$logo = $settings->get('gen_logo');

		return array(
			'siteName' => get_bloginfo('name'),
			'staff' => array_map('get_the_title', $staff),
			'logoUrl' => $logo ? wp_get_attachment_image_url($logo, 'thumbnail') : '',
			'dates' => $dates,
			'times' => $times,
		);
	}

	/**
	 * For search: tab => array(sections => box id => part, labels => part => label).
	 *
	 * @return array
	 */
	private static function getPartsForScript()
	{
		$ret = array();
		foreach (array_keys(SLN_Admin_Settings::getRegisteredTabs(SLN_Plugin::getInstance())) as $tab) {
			$parts = self::getParts($tab);
			if (!$parts) {
				continue;
			}
			$ret[$tab] = array('sections' => array(), 'labels' => array());
			foreach ($parts as $key => $p) {
				$ret[$tab]['labels'][$key] = $p['label'];
				foreach ((array) $p['sections'] as $id) {
					$ret[$tab]['sections'][$id] = $key;
				}
			}
		}

		return $ret;
	}

	public static function registerAjax()
	{
		add_action('wp_ajax_' . self::SEARCH_ACTION, array(__CLASS__, 'ajaxSearchIndex'));
		SLN_Admin_SlotPreview::registerAjax();
		SLN_Admin_WeekPreview::registerAjax();
	}

	/**
	 * Returns every section title and field label of every tab, so search
	 * can find settings on tabs that are not open. Built by rendering each
	 * tab once (GET only: tab constructors process POST data) and cached
	 * for 12 hours per plugin version, locale and tab list.
	 */
	public static function ajaxSearchIndex()
	{
		check_ajax_referer(self::SEARCH_NONCE, 'nonce');
		if (!SLN_Action_InitScripts::isAdminUiV2()) {
			wp_send_json_error(null, 404);
		}
		if (!current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'))) {
			wp_send_json_error(null, 403);
		}

		$plugin = SLN_Plugin::getInstance();
		$tabs = SLN_Admin_Settings::getRegisteredTabs($plugin);
		if (!apply_filters('sln.show_branding', true)) {
			unset($tabs['documentation']);
		}
		$cacheKey = 'sln_settings_search_' . md5(SLN_VERSION . '|' . get_user_locale() . '|' . implode(',', array_keys($tabs)));

		$index = get_transient($cacheKey);
		if (!is_array($index)) {
			$index = array();
			foreach ($tabs as $slug => $label) {
				$index = array_merge($index, self::indexTab($plugin, $slug, $label));
			}
			set_transient($cacheKey, $index, 12 * HOUR_IN_SECONDS);
		}

		wp_send_json_success($index);
	}

	private static function indexTab(SLN_Plugin $plugin, $slug, $label)
	{
		$class = 'SLN_Admin_SettingTabs_' . ucfirst($slug) . 'Tab';
		$entries = array(array(
			'tab' => $slug,
			'tabLabel' => wp_strip_all_tags($label),
			'section' => '',
			'anchor' => '',
			'label' => wp_strip_all_tags($label),
			'field' => '',
		));
		if (!class_exists($class) || !is_subclass_of($class, 'SLN_Admin_SettingTabs_AbstractTab') || !class_exists('DOMDocument')) {
			return $entries;
		}

		$level = ob_get_level();
		try {
			ob_start();
			$tab = new $class($slug, $label, $plugin);
			$tab->show();
			$html = ob_get_clean();
		} catch (Throwable $e) {
			while (ob_get_level() > $level) {
				ob_end_clean();
			}
			SLN_Plugin::addLog('Settings search index: ' . $slug . ': ' . $e->getMessage());
			return $entries;
		}

		$dom = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$xpath = new DOMXPath($dom);

		$boxes = $xpath->query("//div[@id and contains(concat(' ', normalize-space(@class), ' '), ' sln-box--main ')]");
		foreach ($boxes as $box) {
			$titleNode = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' sln-box-title ')]", $box)->item(0);
			$section = $titleNode ? self::ownText($titleNode) : '';
			$anchor = $box->getAttribute('id');
			if ($section === '') {
				continue;
			}
			$entries[] = array(
				'tab' => $slug,
				'tabLabel' => wp_strip_all_tags($label),
				'section' => $section,
				'anchor' => $anchor,
				'label' => $section,
				'field' => '',
			);

			$seen = array(strtolower($section) => true);
			$labels = $xpath->query(".//label | .//h6[contains(@class, 'sln-fake-label') or contains(@class, 'sln-gst-label')]", $box);
			foreach ($labels as $node) {
				$text = self::clean($node->textContent);
				if ($text === '' || isset($seen[strtolower($text)]) || strlen($text) > 120) {
					continue;
				}
				$seen[strtolower($text)] = true;
				$field = $node->getAttribute('for');
				if ($field === '' && $node->nodeName === 'h6') {
					$input = $xpath->query("following-sibling::input[@type='checkbox'][1]", $node)->item(0);
					$field = $input ? $input->getAttribute('id') : '';
				}
				$entries[] = array(
					'tab' => $slug,
					'tabLabel' => wp_strip_all_tags($label),
					'section' => $section,
					'anchor' => $anchor,
					'label' => $text,
					'field' => $field,
				);
			}
		}

		return $entries;
	}

	/** Text of a node without its child elements (titles carry a <span> subtitle). */
	private static function ownText(DOMNode $node)
	{
		$text = '';
		foreach ($node->childNodes as $child) {
			if ($child->nodeType === XML_TEXT_NODE) {
				$text .= $child->textContent;
			}
		}
		$text = self::clean($text);

		return $text !== '' ? $text : self::clean($node->textContent);
	}

	private static function clean($text)
	{
		return trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)));
	}

	/**
	 * Line icons per tab slug or "slug:part" (inner SVG markup, 24px grid,
	 * round stroke). Each one shows what the page is about and no two share
	 * the same shape, so keep that when adding one.
	 */
	private function getIcons()
	{
		return apply_filters('sln.settings.tab_icons', array(
			// Storefront: the salon itself.
			'general' => '<path d="M3 10l2-6h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 13v7h14v-7"/><path d="M10 20v-4h4v4"/>',
			// Clock: opening hours, slots and notice times. The calendar is Google's.
			'booking' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
			// Form on a clipboard: the details customers fill in.
			'checkout' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>',
			// Bank card.
			'payments' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
			// Paint palette.
			'style' => '<path d="M12 3a9 9 0 1 0 0 18c1.4 0 2-.9 2-1.8 0-1.3-1-1.7-1-2.9 0-1 .8-1.8 1.9-1.8H17a4 4 0 0 0 4-4C21 6.4 17 3 12 3z"/><path d="M7.5 12h.01M9.5 7.8h.01M14.5 7.8h.01"/>',
			// Calendar.
			'gcalendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			// Life ring.
			'documentation' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M5.6 5.6l3.6 3.6M14.8 14.8l3.6 3.6M18.4 5.6l-3.6 3.6M9.2 14.8l-3.6 3.6"/>',
			// Envelope.
			'general:messages' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7.5L12 13l8.5-5.5"/>',
			// Review star.
			'general:followups' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
			// Sheet with a folded corner.
			'general:pages' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
			// Plug.
			'general:integrations' => '<path d="M9 3v5M15 3v5"/><path d="M6 8h12v3a6 6 0 0 1-12 0z"/><path d="M12 17v4"/>',
			// Shield with a check.
			'general:security' => '<path d="M12 3L5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6z"/><path d="M9 11.5l2 2 4-4"/>',
		));
	}

	/**
	 * Inner SVG of a menu icon, to print through wp_kses() with iconTags().
	 * Tabs without an icon (add-ons) get a puzzle piece.
	 *
	 * @param array  $icons From getIcons()
	 * @param string $slug
	 * @param string $part
	 * @return string
	 */
	public static function iconMarkup($icons, $slug, $part = '')
	{
		$entry = $part !== '' ? $slug . ':' . $part : $slug;
		$icon = isset($icons[$entry])
			? $icons[$entry]
			: '<path d="M10 5a2 2 0 1 1 4 0v1h4a1 1 0 0 1 1 1v4h-1a2 2 0 1 0 0 4h1v4a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h4z"/>';

		// wp_kses() drops the slash of "<path ... />", which nests every next
		// shape inside the first one and hides it: close the tags explicitly.
		return preg_replace('#<([a-z]+)\b([^>]*?)\s*/>#i', '<$1$2></$1>', $icon);
	}

	/** SVG tags and attributes allowed in menu icons, for wp_kses(). */
	public static function iconTags()
	{
		return array(
			'path' => array('d' => true, 'fill' => true),
			'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true),
			'circle' => array('cx' => true, 'cy' => true, 'r' => true, 'fill' => true),
		);
	}
}
