<?php

/**
 * The AI assistant panel on the settings pages and on the service and
 * assistant edit pages (new admin design only).
 *
 * Same chat as the calendar widget (js/admin/ai-setup.js); here it also knows
 * the page (js/admin/ai-page-bridge.js): it reads the fields the merchant
 * sees, and applies an approved change by filling the form and pressing the
 * page's own Save button.
 */
class SLN_Admin_AIPagePanel
{
	/** @var SLN_Plugin */
	private $plugin;

	/** @var array|null page descriptor of this request */
	private $page = null;

	public function __construct(SLN_Plugin $plugin)
	{
		$this->plugin = $plugin;
		add_action('admin_enqueue_scripts', array($this, 'enqueue'), 30);
		add_action('admin_footer', array($this, 'render'));
	}

	/**
	 * Page descriptor when the panel belongs on this screen, else null.
	 *
	 * @return array|null
	 */
	private function detect()
	{
		if (! is_admin() || ! SLN_Action_InitScripts::isAdminUiV2()) {
			return null;
		}
		if (! class_exists('SLN_AI_Access') || ! SLN_AI_Access::isEnabledForCurrentUser()) {
			return null;
		}
		if (! current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon'))) {
			return null;
		}
		if (! (bool) apply_filters('sln_ai_page_panel_enabled', true)) {
			return null;
		}

		global $pagenow;
		// Page detection only: these values choose where the panel shows, they change nothing.
		$get = array(
			'page' => (string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW),
			'tab'  => (string) filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW),
			'post' => (string) filter_input(INPUT_GET, 'post', FILTER_UNSAFE_RAW),
		);
		if ($pagenow === 'admin.php' && $get['page'] === SLN_Admin_Settings::PAGE) {
			if (! current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'))) {
				return null;
			}
			$tab = $get['tab'] !== '' ? sanitize_key($get['tab']) : 'general';
			if ($tab === 'documentation') {
				return null;
			}

			return array(
				'type' => SLN_AI_PageContext::TYPE_SETTINGS,
				'tab'  => $tab,
				'part' => SLN_Admin_SettingsShell::currentPart($tab),
				'shop' => self::currentShopName(),
			);
		}
		if ($pagenow === 'post.php' || $pagenow === 'post-new.php') {
			$screen = function_exists('get_current_screen') ? get_current_screen() : null;
			$type   = $screen ? $screen->post_type : '';
			$map    = array(
				SLN_Plugin::POST_TYPE_SERVICE   => SLN_AI_PageContext::TYPE_SERVICE,
				SLN_Plugin::POST_TYPE_ATTENDANT => SLN_AI_PageContext::TYPE_ASSISTANT,
			);
			if (! isset($map[ $type ])) {
				return null;
			}

			return array(
				'type' => $map[ $type ],
				// The form's post_ID field gives the id of a new (auto-draft) post too.
				'post_id' => absint($get['post']),
			);
		}

		return null;
	}

	/**
	 * Multi-Shops: the shop whose settings this page shows and saves.
	 *
	 * @return string
	 */
	private static function currentShopName()
	{
		if (! class_exists('\SalonMultishop\Addon')) {
			return '';
		}
		try {
			$shop = \SalonMultishop\Addon::getInstance()->getCurrentShop();
			if ($shop && method_exists($shop, 'getName')) {
				return wp_strip_all_tags((string) $shop->getName());
			}
		} catch (\Exception $e) {
			return '';
		}

		return '';
	}

	public function enqueue()
	{
		$this->page = $this->detect();
		if (! $this->page) {
			return;
		}
		SLN_Admin_AISetup::enqueueAiAssets('widget');
		$version = SLN_Action_InitScripts::ASSETS_VERSION . '-ai-page-1';
		wp_enqueue_script(
			'salon-ai-page-bridge',
			SLN_PLUGIN_URL . '/js/admin/ai-page-bridge.js',
			array('salon-ai-setup'),
			$version,
			true
		);
		// Runs before ai-setup.js reads its config.
		wp_add_inline_script(
			'salon-ai-setup',
			'(function (c, x) { c.i18n = Object.assign({}, c.i18n || {}, x.i18n); delete x.i18n; window.slnAiSetup = Object.assign(c, x); })(window.slnAiSetup || {}, ' . wp_json_encode($this->config()) . ');',
			'before'
		);
	}

	/**
	 * @return array
	 */
	private function config()
	{
		$page  = $this->page;
		$type  = $page['type'];
		$texts = array(
			SLN_AI_PageContext::TYPE_SETTINGS  => __('Not sure about a setting? Ask me, and I’ll do it for you.', 'salon-booking-system'),
			SLN_AI_PageContext::TYPE_SERVICE   => __('Not sure how to set up this service? Ask me, and I’ll do it for you.', 'salon-booking-system'),
			SLN_AI_PageContext::TYPE_ASSISTANT => __('Not sure how to set up this assistant? Ask me, and I’ll do it for you.', 'salon-booking-system'),
		);

		return array(
			'page'        => $page,
			'welcome'     => $texts[ $type ],
			'suggestions' => $this->suggestions($page),
			'i18n'        => array(
				'placeholder'   => __('Ask about this page…', 'salon-booking-system'),
				'nameLabel'     => __('Name', 'salon-booking-system'),
				'applySave'     => __('Apply and save', 'salon-booking-system'),
				'pageChange'    => __('Change on this page', 'salon-booking-system'),
				'dirtyNote'     => __('This page has other unsaved changes: they will be saved too.', 'salon-booking-system'),
				'shopNote'      => __('Shop: %s', 'salon-booking-system'),
				'saving'        => __('Saving the page…', 'salon-booking-system'),
				'undoChange'    => __('Undo change', 'salon-booking-system'),
				'fieldMissing'  => __('I could not find these fields on the page: %s. Nothing was saved.', 'salon-booking-system'),
				'otherPage'     => __('This change belongs to another page.', 'salon-booking-system'),
			),
		);
	}

	/**
	 * @param array $page
	 * @return string[]
	 */
	private function suggestions(array $page)
	{
		if ($page['type'] === SLN_AI_PageContext::TYPE_SERVICE) {
			return array(
				__('Explain the options of this service', 'salon-booking-system'),
				__('Make this service 45 minutes long', 'salon-booking-system'),
				__('Hide this service from online booking', 'salon-booking-system'),
			);
		}
		if ($page['type'] === SLN_AI_PageContext::TYPE_ASSISTANT) {
			return array(
				__('Explain the options of this page', 'salon-booking-system'),
				__('Which services does this assistant do?', 'salon-booking-system'),
				__('Hide this assistant from online booking', 'salon-booking-system'),
			);
		}
		$byTab = array(
			'general'   => __('Which settings here should I check first?', 'salon-booking-system'),
			'booking'   => __('Let customers cancel up to 24 hours before', 'salon-booking-system'),
			'checkout'  => __('Make the phone number required', 'salon-booking-system'),
			'payments'  => __('How do I take a deposit online?', 'salon-booking-system'),
			'style'     => __('Make the booking form match my brand colour', 'salon-booking-system'),
			'gcalendar' => __('How do I connect Google Calendar?', 'salon-booking-system'),
		);
		$out = array(__('Explain this page in simple words', 'salon-booking-system'));
		if (isset($byTab[ $page['tab'] ])) {
			$out[] = $byTab[ $page['tab'] ];
		}

		return $out;
	}

	public function render()
	{
		if (! $this->page) {
			return;
		}
		$ai_page_panel = true;
		include $this->plugin->getViewFile('admin/_ai_calendar_assistant');
	}
}
