<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Admin UI v2: building blocks of the service and assistant edit pages.
 *
 * Sections stay in the form when closed, and so does every field: a field the
 * form does not send is erased on save (SLN_Metabox_Helper::updateMetas()).
 * Behaviour: js/admin/entity-form.js. Look: scss/admin-v2/components/_entity-form.scss.
 */
class SLN_Admin_EntityForm
{
	/**
	 * @param string $id    section id, also used by js for the summary line
	 * @param string $title
	 * @param bool   $open  open on the first visit
	 * @param bool   $locked the user can read it but not change it: 'inert' fields
	 *                       can't be used but are still sent, disabled ones are not
	 * @param array  $switch on/off switch next to the title, usable while closed:
	 *                       name, id, value, on, label; class for the section
	 */
	public static function open($id, $title, $open = false, $locked = false, array $switch = array())
	{
		$class = ($open ? ' sln-box--haspanel--open' : '') . ($switch ? ' sbs-part--switch ' . (isset($switch['class']) ? $switch['class'] : '') : '');
		?>
<section class="sbs-part<?php echo esc_attr($class); ?>" id="sbs-part-<?php echo esc_attr($id); ?>" data-part="<?php echo esc_attr($id); ?>">
	<h2 class="sbs-part__head">
		<button type="button" class="sbs-part__toggle" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="sbs-part-<?php echo esc_attr($id); ?>-body">
			<span class="sbs-part__title"><?php echo esc_html($title); ?></span>
			<span class="sbs-part__summary" data-summary="<?php echo esc_attr($id); ?>"></span>
			<svg class="sbs-part__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
		</button>
	</h2>
		<?php if ($switch): ?>
	<div class="sln-switch sbs-part__switch">
		<input type="checkbox" name="<?php echo esc_attr($switch['name']); ?>" id="<?php echo esc_attr($switch['id']); ?>" value="<?php echo esc_attr($switch['value']); ?>" data-part-on<?php checked($switch['on']); ?>>
		<label for="<?php echo esc_attr($switch['id']); ?>"><span class="screen-reader-text"><?php echo esc_html($switch['label']); ?></span></label>
	</div>
		<?php endif; ?>
	<div class="sbs-part__body" id="sbs-part-<?php echo esc_attr($id); ?>-body"<?php echo $open ? '' : ' hidden'; ?>>
		<?php
		if ($locked) {
			echo '<p class="sbs-set__note">' . esc_html__('Only the salon’s managers can change this section.', 'salon-booking-system') . '</p>';
		}
		echo '<div class="sbs-part__fields"' . ($locked ? ' inert' : '') . '>';
	}

	public static function close()
	{
		echo "\n\t</div></div>\n</section>\n";
	}

	/**
	 * On/off setting: switch, label, help, and the name it had before.
	 *
	 * @param array $args name    field name
	 *                    on      saved value
	 *                    label, help, was
	 *                    reverse true when the saved field means the opposite of the
	 *                            label: the switch shows the positive, a hidden field
	 *                            keeps the value as it has always been stored
	 *                    pro     show the lock in the free edition
	 *                    attrs   attributes for the input
	 *                    note    id of the note that explains a side effect
	 */
	public static function toggle(array $args)
	{
		$args += array('reverse' => false, 'pro' => false, 'attrs' => array(), 'was' => '', 'help' => '', 'note' => '');
		$id = SLN_Form::makeID($args['name']);
		$locked = $args['pro'] && !defined('SLN_VERSION_PAY');
		$input = $args['reverse'] ? $id . '_on' : $id;
		$checked = $args['reverse'] ? !$args['on'] : (bool) $args['on'];
		?>
<div class="sbs-set<?php echo $args['pro'] ? ' sln-profeature' : ''; ?><?php echo $locked ? ' sln-profeature--disabled sln-profeature__tooltip-wrapper' : ''; ?>">
		<?php
		if ($args['pro']) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
			echo SLN_Plugin::getInstance()->loadView('metabox/_pro_feature_tooltip', array('additional_classes' => 'sln-profeature__cta--smallwrapper', 'trigger' => $id));
		}
		if ($args['reverse']) {
			printf('<input type="hidden" name="%s" id="%s" value="%s">', esc_attr($args['name']), esc_attr($id), $args['on'] ? '1' : '0');
		}
		?>
	<div class="sln-switch sln-profeature__input">
		<input type="checkbox" id="<?php echo esc_attr($input); ?>" value="1"<?php
			echo $args['reverse'] ? ' data-reverse="' . esc_attr($id) . '"' : ' name="' . esc_attr($args['name']) . '"';
			checked($checked);
			foreach ($args['attrs'] as $key => $value) {
				printf(' %s="%s"', esc_attr($key), esc_attr($value));
			}
			if ($args['help']) {
				echo ' aria-describedby="' . esc_attr($input) . '_help"';
			}
		?>>
		<label for="<?php echo esc_attr($input); ?>"><?php echo esc_html($args['label']); ?></label>
	</div>
		<?php self::help($args['help'], $args['was'], $input . '_help'); ?>
		<?php self::note($args['note']); ?>
</div>
		<?php
	}

	/** Texts both pages use. */
	private static function commonTexts()
	{
		return array(
			'online' => __('Bookable online', 'salon-booking-system'),
			'hidden' => __('Hidden from online booking', 'salon-booking-system'),
			'oneService' => __('1 service', 'salon-booking-system'),
			/* translators: %d: number of services */
			'services' => __('%d services', 'salon-booking-system'),
			'showOnly' => __('Show selected only', 'salon-booking-system'),
			'showAll' => __('Show all services', 'salon-booking-system'),
			'oneHoliday' => __('1 holiday', 'salon-booking-system'),
			/* translators: %d: number of holidays */
			'holidays' => __('%d holidays', 'salon-booking-system'),
			// Sections of the Multi-Shops add-on
			'shopOff' => __('Not available in this shop', 'salon-booking-system'),
			'noRules' => __('Whenever the salon is open', 'salon-booking-system'),
			'oneRule' => __('1 rule', 'salon-booking-system'),
			/* translators: %d: number of rules */
			'rules' => __('%d rules', 'salon-booking-system'),
			'copied' => __('Copied', 'salon-booking-system'),
			'searchCategory' => __('Search categories', 'salon-booking-system'),
			'noCategory' => __('No category found', 'salon-booking-system'),
			/* translators: %d: number of changes */
			'changesOne' => __('%d unsaved change', 'salon-booking-system'),
			/* translators: %d: number of changes */
			'changesMany' => __('%d unsaved changes', 'salon-booking-system'),
			'leave' => __('You have unsaved changes. Leave this page?', 'salon-booking-system'),
		);
	}

	/** Texts js/admin/entity-form.js puts together on the assistant page. */
	public static function attendantTexts()
	{
		return self::commonTexts() + array(
			'shopRules' => __('Main availability', 'salon-booking-system'),
			'everyService' => __('Every service', 'salon-booking-system'),
			'noneIsAll' => __('None selected: this assistant can do every service.', 'salon-booking-system'),
			'several' => __('Several customers at once', 'salon-booking-system'),
			'phoneShown' => __('Phone in booking e-mails', 'salon-booking-system'),
			'linked' => __('User account linked', 'salon-booking-system'),
			'notLinked' => __('No user account', 'salon-booking-system'),
			'accountYes' => __('Linked to a user account: this assistant can log in.', 'salon-booking-system'),
			'accountNo' => __('No user account has this e-mail: this assistant can’t log in.', 'salon-booking-system'),
			'accountNone' => __('Choose the e-mail of a user account if this assistant should log in.', 'salon-booking-system'),
			'noteAccount' => __('The e-mail changed, so the limits under “Access” were switched off. Set them again if you need them.', 'salon-booking-system'),
			'ownBookings' => __('Only their own bookings', 'salon-booking-system'),
			'calendarOnly' => __('Only the calendar', 'salon-booking-system'),
			'noLimits' => __('No limits', 'salon-booking-system'),
		);
	}

	/** Texts js/admin/entity-form.js puts together on the service page. */
	public static function serviceTexts()
	{
		return self::commonTexts() + array(
			'shopRules' => __('Whenever the shop is open', 'salon-booking-system'),
			/* translators: %d: hours */
			'h' => __('%d h', 'salon-booking-system'),
			/* translators: %d: minutes */
			'min' => __('%d min', 'salon-booking-system'),
			'noTime' => __('No duration', 'salon-booking-system'),
			'free' => _x('Free', 'price', 'salon-booking-system'),
			'defaults' => __('Default', 'salon-booking-system'),
			'oneBooking' => __('1 booking at a time', 'salon-booking-system'),
			/* translators: %d: number of bookings */
			'bookings' => __('Up to %d bookings at a time', 'salon-booking-system'),
			'noAssistant' => __('No assistant needed', 'salon-booking-system'),
			'nobody' => __('Nobody can do it yet', 'salon-booking-system'),
			'oneCan' => __('1 assistant can do it', 'salon-booking-system'),
			/* translators: %d: number of assistants */
			'can' => __('%d assistants can do it', 'salon-booking-system'),
			/* translators: %d: number of assistants */
			'needs' => __('Needs %d at once', 'salon-booking-system'),
			'ownPrices' => __('Different prices', 'salon-booking-system'),
			/* translators: %s: length of the longest session */
			'longer' => __('Up to %s', 'salon-booking-system'),
			/* translators: %d: quantity */
			'quantity' => __('Up to %d per booking', 'salon-booking-system'),
			'extra' => __('Extra service', 'salon-booking-system'),
			'alone' => __('Booked alone', 'salon-booking-system'),
			/* translators: %s: length */
			'pause' => __('%s pause', 'salon-booking-system'),
			/* translators: %s: length */
			'after' => __('%s free after', 'salon-booking-system'),
			/* translators: %s: length */
			'blocked' => __('Blocked %s before and after', 'salon-booking-system'),
			'parallel' => __('Runs with other services', 'salon-booking-system'),
			/* translators: %d: position */
			'order' => __('Order %d', 'salon-booking-system'),
			/* translators: 1: number of times, 2: total length */
			'longest' => __('%1$d × the duration: up to %2$s.', 'salon-booking-system'),
			/* translators: 1: time a booking ends, 2: earliest start of the next one */
			'example' => __('Example: after a booking that ends at %1$s, the next one can start at %2$s.', 'salon-booking-system'),
			'noteZero' => __('With no duration it can only be an extra service, so “Extra service” is now on.', 'salon-booking-system'),
			'noteLonger' => __('“Customers can book more than one” was switched off: only one of the two can be on.', 'salon-booking-system'),
			'noteQuantityOff' => __('“Customers can book a longer session” was switched off: only one of the two can be on.', 'salon-booking-system'),
			/* translators: %d: quantity */
			'noteQuantity' => __('Up to %d, the number set in “Bookings at the same time”.', 'salon-booking-system'),
			'notePrices' => __('Not available while the service needs more than one assistant: everyone has the main price.', 'salon-booking-system'),
			'noteOffset' => __('No effect while “Block this service before and after each booking” is on.', 'salon-booking-system'),
		);
	}

	/** Texts js/admin/entity-form.js puts together on the discount page. */
	public static function discountTexts()
	{
		return self::commonTexts() + array(
			/* translators: %s: coupon code */
			'coupon' => __('Coupon %s', 'salon-booking-system'),
			'auto' => __('Automatic', 'salon-booking-system'),
			/* translators: 1: first day, 2: last day */
			'range' => __('Valid %1$s – %2$s', 'salon-booking-system'),
			/* translators: %s: day */
			'from' => __('Valid from %s', 'salon-booking-system'),
			/* translators: %s: day */
			'until' => __('Valid until %s', 'salon-booking-system'),
			'always' => __('Always valid', 'salon-booking-system'),
			'noLimit' => __('No limit', 'salon-booking-system'),
			'oneUse' => __('1 use', 'salon-booking-system'),
			/* translators: %d: number of uses */
			'uses' => __('%d uses', 'salon-booking-system'),
			/* translators: %d: number of uses */
			'perCustomer' => __('%d per customer', 'salon-booking-system'),
			'everyService' => __('Every service', 'salon-booking-system'),
			'oneAssistant' => __('1 assistant', 'salon-booking-system'),
			/* translators: %d: number of assistants */
			'assistants' => __('%d assistants', 'salon-booking-system'),
			'oneShop' => __('1 shop', 'salon-booking-system'),
			/* translators: %d: number of shops */
			'shops' => __('%d shops', 'salon-booking-system'),
			'noExclusions' => __('No exclusions', 'salon-booking-system'),
			'pro' => __('PRO feature', 'salon-booking-system'),
			'inAccount' => __('In My Account', 'salon-booking-system'),
			'notInAccount' => __('Hidden from My Account', 'salon-booking-system'),
			'inEmails' => __('In booking e-mails', 'salon-booking-system'),
			'notUsed' => __('Not used yet', 'salon-booking-system'),
			'usedOnce' => __('Used once', 'salon-booking-system'),
			/* translators: %d: number of times */
			'usedTimes' => __('Used %d times', 'salon-booking-system'),
			/* translators: 1: times used, 2: total uses allowed */
			'usedOf' => __('used %1$d of %2$d', 'salon-booking-system'),
		);
	}

	/**
	 * Services to choose from: search, checkboxes by category, count. They only
	 * drive the multiple select named in $field, which is what the form sends.
	 *
	 * @param string   $field    id of the select
	 * @param string   $label    id of the title
	 * @param array    $services SLN_Wrapper_ServiceInterface[]
	 * @param callable $value    service => value of its option
	 * @param callable $selected service => bool
	 * @param array    $options  remark  service => text after the name
	 *                           none    text when nothing is selected
	 *                           clear   false without the button that empties the list
	 */
	public static function pickServices($field, $label, array $services, $value, $selected, array $options = array())
	{
		$options += array('remark' => null, 'none' => '', 'clear' => true);
		if (!$services) {
			echo '<p class="sbs-set__help">' . esc_html__('There are no services yet.', 'salon-booking-system') . '</p>';
			return;
		}
		$groups = array();
		$without = array();
		foreach ($services as $service) {
			$category = $service->getServiceCategory();
			if ($category) {
				$groups[$category->getName()][] = $service;
			} else {
				$without[] = $service;
			}
		}
		uksort($groups, 'strnatcasecmp');
		if ($without) {
			$none = __('No category', 'salon-booking-system');
			$groups[$groups ? $none : ''] = $without;
		}
		$format = SLN_Plugin::getInstance()->format();
		?>
<div class="sbs-pick" role="group" aria-labelledby="<?php echo esc_attr($label); ?>" data-pick-for="<?php echo esc_attr($field); ?>" data-none="<?php echo esc_attr($options['none']); ?>">
	<div class="sbs-pick__bar">
		<input type="search" data-pick-search placeholder="<?php esc_attr_e('Search services', 'salon-booking-system'); ?>" aria-label="<?php esc_attr_e('Search services', 'salon-booking-system'); ?>">
		<span class="sbs-pick__count" data-pick-count role="status"></span>
		<button type="button" class="sbs-pick__clear sbs-pick__only" data-pick-only aria-pressed="false" hidden><?php esc_html_e('Show selected only', 'salon-booking-system'); ?></button>
		<?php if ($options['clear']): ?>
			<button type="button" class="sbs-pick__clear" data-pick-clear hidden><?php esc_html_e('Clear selection', 'salon-booking-system'); ?></button>
		<?php endif; ?>
	</div>
	<div class="sbs-pick__list" tabindex="-1">
		<?php foreach ($groups as $title => $items): ?>
			<div class="sbs-pick__group" data-pick-group>
				<?php if ($title !== ''): ?>
					<h4 class="sbs-pick__title"><?php echo esc_html($title); ?></h4>
				<?php endif; ?>
				<?php foreach ($items as $service): $remark = $options['remark'] ? $options['remark']($service) : ''; ?>
					<label class="sbs-pick__row" data-pick-row>
						<input type="checkbox" data-pick value="<?php echo esc_attr($value($service)); ?>"<?php checked($selected($service)); ?>>
						<span class="sbs-pick__name"><?php echo esc_html($service->getName()); ?><?php if ($remark): ?> <span class="sbs-who__tag"><?php echo esc_html($remark); ?></span><?php endif; ?></span>
						<span class="sbs-pick__price"><?php echo esc_html(html_entity_decode(wp_strip_all_tags($format->money($service->getPrice())))); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		<p class="sbs-set__help" role="status" data-pick-none hidden><?php esc_html_e('No service found', 'salon-booking-system'); ?></p>
	</div>
</div>
		<?php
	}

	/** Help line, with the name the option had before for who searches for it. */
	public static function help($help, $was = '', $id = '')
	{
		if (!$help && !$was) {
			return;
		}
		echo '<p class="sbs-set__help"' . ($id ? ' id="' . esc_attr($id) . '"' : '') . '>' . esc_html($help);
		if ($was) {
			/* translators: %s: name the option had in older versions */
			echo ' <span class="sbs-set__was">' . esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), $was)) . '</span>';
		}
		echo '</p>';
	}

	/** Place for a message about a side effect; js/admin/entity-form.js fills it. */
	public static function note($id)
	{
		if ($id) {
			echo '<p class="sbs-set__note" role="status" data-note="' . esc_attr($id) . '" hidden></p>';
		}
	}

	/**
	 * Start of the fields that only apply while a switch is on.
	 *
	 * @param string $switch id of the switch
	 * @param bool   $on     its saved state
	 * @param string $class  classes other scripts look for
	 * @param string $id
	 */
	public static function openDependent($switch, $on, $class = '', $id = '')
	{
		printf(
			'<div class="sbs-dep %s"%s data-when="%s"%s>',
			esc_attr($class),
			$id ? ' id="' . esc_attr($id) . '"' : '',
			esc_attr($switch),
			$on ? '' : ' hidden'
		);
	}
}
