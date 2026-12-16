<?php

/**
 * AI assistant access options (AI Setup → Access settings card).
 *
 * "Assistant users" are WordPress users with the sln_staff (Salon staff) role.
 */
class SLN_AI_Access
{
	const OPT_DISABLED               = 'ai_assistant_disabled';
	const OPT_DISABLED_ASSISTANTS       = 'ai_assistant_disabled_assistants';
	const OPT_RESTRICT_CUSTOMER_DATA = 'ai_assistant_restrict_customer_data';

	const SAVE_ACTION = 'sln_ai_setup_access';

	/** Tools that expose customer profiles. */
	private static $customerTools = array('find_customer');

	/** Write tools on bookings: the calendar's own access (manage_salon). */
	private static $bookingTools = array('create_booking', 'create_bookings', 'update_booking', 'assign_bookings_assistant');

	/** Write tools on posts: tool => post type key (see postTypeFor()). */
	private static $postTypeTools = array(
		'upsert_service'               => 'service',
		'set_service_pricing'          => 'service',
		'set_service_availabilities'   => 'service',
		'set_service_assistants'       => 'service',
		'upsert_assistant'             => 'attendant',
		'set_assistant_availabilities' => 'attendant',
		'set_assistant_holidays'       => 'attendant',
		'upsert_resource'              => 'resource',
		'upsert_discount'              => 'discount',
	);

	/**
	 * @return array option key => current bool value
	 */
	public static function options()
	{
		$settings = SLN_Plugin::getInstance()->getSettings();
		$out      = array();
		foreach (array(self::OPT_DISABLED, self::OPT_DISABLED_ASSISTANTS, self::OPT_RESTRICT_CUSTOMER_DATA) as $key) {
			$out[ $key ] = (bool) $settings->get($key);
		}

		return $out;
	}

	/**
	 * @return bool
	 */
	public static function isGloballyDisabled()
	{
		return (bool) SLN_Plugin::getInstance()->getSettings()->get(self::OPT_DISABLED);
	}

	/**
	 * @param WP_User|null $user
	 * @return bool
	 */
	public static function isAssistantUser($user = null)
	{
		$user = $user ? $user : wp_get_current_user();

		return $user && in_array(SLN_Plugin::USER_ROLE_STAFF, (array) $user->roles, true);
	}

	/**
	 * Whether the current user may manage the access options.
	 * Assistant users never can, even with settings rights, so they cannot lift their own restrictions.
	 *
	 * @return bool
	 */
	public static function canManage()
	{
		return ! self::isAssistantUser()
			&& current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'));
	}

	/**
	 * Whether the chat (page, calendar widget, REST) is usable by the current user.
	 *
	 * @return bool
	 */
	public static function isEnabledForCurrentUser()
	{
		if (self::isGloballyDisabled()) {
			return false;
		}
		$settings = SLN_Plugin::getInstance()->getSettings();
		if (self::isAssistantUser() && $settings->get(self::OPT_DISABLED_ASSISTANTS)) {
			return false;
		}

		return true;
	}

	/**
	 * The AI Setup page stays reachable for managers even when the assistant is off,
	 * so the options can be switched back on.
	 *
	 * @return bool
	 */
	public static function canAccessPage()
	{
		return self::canManage() || self::isEnabledForCurrentUser();
	}

	/**
	 * @return bool
	 */
	public static function restrictsCustomerData()
	{
		return self::isAssistantUser()
			&& (bool) SLN_Plugin::getInstance()->getSettings()->get(self::OPT_RESTRICT_CUSTOMER_DATA);
	}

	/**
	 * Drop tools the current user is not allowed to call.
	 *
	 * @param array[] $catalog
	 * @return array[]
	 */
	public static function filterCatalog(array $catalog)
	{
		$restrict = self::restrictsCustomerData();

		return array_values(
			array_filter(
				$catalog,
				function ($tool) use ($restrict) {
					if ($restrict && in_array($tool['name'], self::$customerTools, true)) {
						return false;
					}

					return self::canUseTool($tool);
				}
			)
		);
	}

	/**
	 * Write tools need the right to make the same change in the admin: the
	 * salon settings capability for settings, the post type's edit rights for
	 * services, assistants, resources and discounts. Lookups and booking tools
	 * keep the assistant's own access check (manage_salon).
	 *
	 * Filtering the catalog is enough: the agent, confirm and undo only run
	 * tools that are in it.
	 *
	 * @param array $tool name, tier
	 * @return bool
	 */
	public static function canUseTool(array $tool)
	{
		$name = isset($tool['name']) ? (string) $tool['name'] : '';
		$tier = isset($tool['tier']) ? (string) $tool['tier'] : 'apply';
		if ($tier === 'guidance' || in_array($name, self::$bookingTools, true)) {
			return true;
		}
		// Checked against the open page by SLN_AI_PageContext.
		if (in_array($name, array('propose_page_changes', 'get_page_fields'), true)) {
			return (bool) SLN_AI_PageContext::current();
		}
		if (isset(self::$postTypeTools[ $name ])) {
			$type = self::postTypeFor(self::$postTypeTools[ $name ]);
			$obj  = $type ? get_post_type_object($type) : null;

			return $obj && current_user_can($obj->cap->edit_others_posts);
		}

		return current_user_can(apply_filters('salonviews/settings/capability', 'manage_salon_settings'));
	}

	/**
	 * @param string $key
	 * @return string
	 */
	private static function postTypeFor($key)
	{
		switch ($key) {
			case 'service':
				return SLN_Plugin::POST_TYPE_SERVICE;
			case 'attendant':
				return SLN_Plugin::POST_TYPE_ATTENDANT;
			case 'resource':
				return SLN_Plugin::POST_TYPE_RESOURCE;
			case 'discount':
				return class_exists('SLB_Discount_Plugin') ? SLB_Discount_Plugin::POST_TYPE_DISCOUNT : 'sln_discount';
		}

		return '';
	}

	/**
	 * admin-post handler for the access settings form.
	 */
	public static function handleSave()
	{
		if (! self::canManage()) {
			wp_die(esc_html__('You are not allowed to change these settings.', 'salon-booking-system'), 403);
		}
		check_admin_referer(self::SAVE_ACTION);

		$settings = SLN_Plugin::getInstance()->getSettings();
		foreach (array_keys(self::options()) as $key) {
			$settings->set($key, ! empty($_POST[ $key ]));
		}
		$settings->save();

		wp_safe_redirect(admin_url('admin.php?page=' . SLN_Admin_AISetup::PAGE . '&ai_access_saved=1'));
		exit;
	}
}
