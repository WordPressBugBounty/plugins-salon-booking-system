<?php

/**
 * One-time welcome card for the new admin design (v2), with a "New" badge on
 * the Salon menu, a "What's new" submenu link and a short guided tour.
 *
 * Who sees it: users who could open the plugin before the update. New
 * installs are marked by SLN_Action_Install (they get the setup wizard
 * instead), and users created after the site first ran this code never knew
 * the old layout, so they see nothing either.
 *
 * Per-user state lives in the user meta self::META:
 *   first  time the card was first shown (starts the badge's 14 days)
 *   closed time the card was closed (Got it, ×, or the tour started)
 *   tour   time the tour was finished or skipped (removes the badge)
 */
class SLN_Admin_V2Welcome
{
	/** Site option: array('show' => 0|1, 'since' => timestamp). */
	const OPTION = 'sln_admin_v2_welcome';
	const META = '_sln_v2_welcome';
	const NONCE = 'sln_v2_welcome';
	const BADGE_DAYS = 14;

	/** @var SLN_Plugin */
	private $plugin;

	/** @var bool */
	private $printCard = false;

	public function __construct(SLN_Plugin $plugin)
	{
		$this->plugin = $plugin;
		add_action('admin_menu', array($this, 'decorateMenu'), 999);
		add_action('admin_head', array($this, 'printBadgeCss'));
		add_action('admin_enqueue_scripts', array($this, 'enqueueAssets'), 9999);
		add_action('admin_footer', array($this, 'printCard'));
	}

	public static function registerAjax()
	{
		add_action('wp_ajax_sln_v2_welcome', array(__CLASS__, 'handleAjax'));
	}

	/** Called by the installer on a fresh install: never show the card on this site. */
	public static function markNewInstall()
	{
		add_option(self::OPTION, array('show' => 0, 'since' => time()), '', false);
	}

	/** @return array{show:int,since:int} */
	private static function siteState()
	{
		$state = get_option(self::OPTION);
		if (!is_array($state)) {
			// No mark from the installer: the plugin was here before this version.
			$state = array('show' => 1, 'since' => time());
			add_option(self::OPTION, $state, '', false);
		}

		return array(
			'show' => empty($state['show']) ? 0 : 1,
			'since' => isset($state['since']) ? (int) $state['since'] : 0,
		);
	}

	/** Whether the current user is one who knew the old layout. */
	public static function isEligible()
	{
		if (!is_user_logged_in() || !current_user_can('manage_salon') || !SLN_Action_InitScripts::isAdminUiV2()) {
			return false;
		}
		$site = self::siteState();
		if (!$site['show']) {
			return false;
		}
		$user = wp_get_current_user();
		$registered = $user && $user->user_registered ? strtotime($user->user_registered . ' UTC') : 0;

		return !$registered || !$site['since'] || $registered <= $site['since'];
	}

	/** @return array{first:int,closed:int,tour:int} */
	private static function userState($userId = 0)
	{
		$state = get_user_meta($userId ? $userId : get_current_user_id(), self::META, true);
		$state = is_array($state) ? $state : array();

		return array(
			'first' => isset($state['first']) ? (int) $state['first'] : 0,
			'closed' => isset($state['closed']) ? (int) $state['closed'] : 0,
			'tour' => isset($state['tour']) ? (int) $state['tour'] : 0,
		);
	}

	private static function saveUserState(array $state)
	{
		update_user_meta(get_current_user_id(), '_sln_v2_welcome', $state);
	}

	public static function showBadge()
	{
		if (!self::isEligible()) {
			return false;
		}
		$state = self::userState();

		return !$state['tour'] && (!$state['first'] || time() - $state['first'] < self::BADGE_DAYS * DAY_IN_SECONDS);
	}

	/** Users who cannot open the settings get the card without the tour and the settings links. */
	public static function canSettings()
	{
		return current_user_can('manage_salon_settings') || current_user_can('manage_options');
	}

	public function decorateMenu()
	{
		if (!self::isEligible()) {
			return;
		}
		global $menu, $submenu;
		$badge = self::showBadge();

		if ($badge && is_array($menu)) {
			foreach ($menu as $i => $item) {
				if (isset($item[2]) && $item[2] === 'salon') {
					$menu[$i][0] .= ' <span class="sbs-menu-new">' . esc_html__('New', 'salon-booking-system') . '</span>';
					break;
				}
			}
		}

		if (!isset($submenu['salon']) || !is_array($submenu['salon'])) {
			return;
		}
		$title = esc_html__('What’s new', 'salon-booking-system');
		if ($badge) {
			$title .= ' <span class="sbs-menu-dot" aria-hidden="true"></span>';
		}
		$entry = array($title, 'manage_salon', 'admin.php?page=salon&sln_whats_new=1');
		$items = array();
		$added = false;
		foreach ($submenu['salon'] as $item) {
			$items[] = $item;
			if (!$added && isset($item[2]) && $item[2] === SLN_Admin_Settings::PAGE) {
				$items[] = $entry;
				$added = true;
			}
		}
		if (!$added) {
			$items[] = $entry;
		}
		$submenu['salon'] = $items;
	}

	public function printBadgeCss()
	{
		if (!self::showBadge()) {
			return;
		}
		echo '<style id="sln-v2-welcome-badge">'
			. '#adminmenu .sbs-menu-new{display:inline-block;margin-left:4px;padding:0 7px;border-radius:999px;background:#D97A1E;color:#fff;font-size:9px;line-height:17px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;vertical-align:1px}'
			. '#adminmenu .sbs-menu-dot{display:inline-block;width:6px;height:6px;margin-left:6px;border-radius:50%;background:#D97A1E;vertical-align:1px}'
			. '</style>';
	}

	/**
	 * Plugin pages, except the setup wizard. Some pages load the v2 design
	 * after this runs, so the script checks the v2 body class itself.
	 */
	private function isPluginPage()
	{
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen) {
			return false;
		}
		if ($screen->id === 'toplevel_page_salon') {
			return true;
		}
		if (strpos($screen->id, 'salon_page_salon-') === 0) {
			return $screen->id !== 'salon_page_' . SLN_Admin_Onboarding::PAGE;
		}

		return in_array($screen->base, array('edit', 'post'), true) && strpos((string) $screen->post_type, 'sln_') === 0;
	}

	private function forced()
	{
		// Navigation only: nothing is saved from these values.
		return (bool) filter_input(INPUT_GET, 'sln_whats_new', FILTER_VALIDATE_INT) && filter_input(INPUT_GET, 'page') === 'salon';
	}

	private function tourParam()
	{
		return absint(filter_input(INPUT_GET, 'sln_tour', FILTER_VALIDATE_INT));
	}

	public function enqueueAssets()
	{
		if (!self::isEligible() || !$this->isPluginPage()) {
			return;
		}
		$state = self::userState();
		$this->printCard = !$state['closed'] || $this->forced();
		$tour = $this->tourParam() && self::canSettings();
		if (!$this->printCard && !$tour) {
			return;
		}
		if ($this->printCard && !$state['first']) {
			$state['first'] = time();
			self::saveUserState($state);
		}

		$css = SLN_PLUGIN_DIR . '/css/admin-v2-welcome.css';
		$js = SLN_PLUGIN_DIR . '/js/admin/v2-welcome.js';
		wp_enqueue_style('sln-v2-welcome', SLN_PLUGIN_URL . '/css/admin-v2-welcome.css', array(), file_exists($css) ? (string) filemtime($css) : SLN_VERSION);
		wp_enqueue_script('sln-v2-welcome', SLN_PLUGIN_URL . '/js/admin/v2-welcome.js', array(), file_exists($js) ? (string) filemtime($js) : SLN_VERSION, true);
		wp_localize_script('sln-v2-welcome', 'slnV2Welcome', array(
			'ajax' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce(self::NONCE),
			'tourUrl' => admin_url('admin.php?page=' . SLN_Admin_Settings::PAGE . '&sln_tour=1'),
			'bookingsUrl' => admin_url('edit.php?post_type=' . SLN_Plugin::POST_TYPE_BOOKING . '&sln_tour=4'),
			'i18n' => array(
				/* translators: 1: step number, 2: number of steps */
				'step' => __('Step %1$d of %2$d', 'salon-booking-system'),
				'next' => __('Next', 'salon-booking-system'),
				'skip' => __('Skip tour', 'salon-booking-system'),
				'done' => __('Done', 'salon-booking-system'),
				'close' => __('Close the tour', 'salon-booking-system'),
				'sectionsTitle' => __('Pages are now in sections', 'salon-booking-system'),
				'sectionsText' => __('Click a title to open or close it. On services, assistants and customers, a closed section shows a short summary of what’s inside.', 'salon-booking-system'),
				'saveTitle' => __('Save without scrolling', 'salon-booking-system'),
				'saveText' => __('As soon as you change something, this bar appears at the bottom of the screen. It stays there until you save or discard.', 'salon-booking-system'),
				'saveBar' => __('You have unsaved changes', 'salon-booking-system'),
				'saveDiscard' => __('Discard', 'salon-booking-system'),
				'saveSave' => __('Save', 'salon-booking-system'),
				'aiTitle' => __('Can’t find a setting?', 'salon-booking-system'),
				'aiText' => __('Ask the AI assistant here. It shows you where the setting is, or changes it for you.', 'salon-booking-system'),
				'searchTitle' => __('Search on every list', 'salon-booking-system'),
				'searchText' => __('Results update as you type. Booking filters apply as soon as you pick them.', 'salon-booking-system'),
			),
		));
	}

	public function printCard()
	{
		if (!$this->printCard) {
			return;
		}
		$html = $this->plugin->loadView('admin/_v2_welcome', array(
			'canSettings' => self::canSettings(),
			'styleUrl' => admin_url('admin.php?page=' . SLN_Admin_Settings::PAGE . '&tab=style#sln-admin_design'),
		));
		$attrs = array('class' => true, 'id' => true, 'type' => true, 'href' => true, 'aria-label' => true, 'aria-hidden' => true, 'aria-labelledby' => true, 'data-welcome-close' => true, 'data-welcome-tour' => true);
		$svg = array('viewbox' => true, 'aria-hidden' => true, 'd' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'cx' => true, 'cy' => true, 'r' => true);
		$allowed = array_fill_keys(array('template', 'section', 'div', 'button', 'p', 'h2', 'ul', 'li', 'span', 'strong', 'a'), $attrs)
			+ array_fill_keys(array('svg', 'path', 'rect', 'circle'), $svg);
		echo wp_kses($html, $allowed);
	}

	public static function handleAjax()
	{
		check_ajax_referer(self::NONCE, 'nonce');
		if (!current_user_can('manage_salon')) {
			wp_send_json_error(null, 403);
		}
		$op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';
		$state = self::userState();
		$now = time();
		if ($op === 'close' || $op === 'tour_start') {
			$state['closed'] = $state['closed'] ? $state['closed'] : $now;
			$state['first'] = $state['first'] ? $state['first'] : $now;
		} elseif ($op === 'tour_done') {
			$state['closed'] = $state['closed'] ? $state['closed'] : $now;
			$state['tour'] = $now;
		} else {
			wp_send_json_error(null, 400);
		}
		self::saveUserState($state);
		wp_send_json_success();
	}
}
