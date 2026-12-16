<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * Service edit page, admin UI v2. The classic page is service.php: both send the
 * same fields with the same values.
 *
 * @var SLN_Plugin             $plugin
 * @var SLN_Settings           $settings
 * @var SLN_Wrapper_Service    $service
 * @var SLN_Metabox_Helper     $helper
 * @var string                 $postType
 */
global $pagenow, $post;

$helper->showNonce($postType);

$form = 'SLN_Admin_EntityForm';
$name = function ($key) use ($helper, $postType) {
	return $helper->getFieldName($postType, $key);
};
$pay = defined('SLN_VERSION_PAY') && SLN_VERSION_PAY;
$mode = $settings->getAvailabilityMode();
$modeLink = admin_url('admin.php?page=salon-settings&tab=booking#sln-availability_mode');
$isNew = $pagenow === 'post-new.php';
$allServices = $plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE)->getAll();
$others = array();
$primary = array();
foreach ($allServices as $other) {
	if ($service->getId() == $other->getId()) {
		continue;
	}
	$others[$other->getId()] = $other->getName();
	if (!$other->isSecondary()) {
		$primary[$other->getId()] = $other->getName();
	}
}
// Everyone who can do it, also while the service needs no assistant.
$assistants = $plugin->getRepository(SLN_Plugin::POST_TYPE_ATTENDANT)->findByService($service);
$pickMany = array(
	'multiple' => true,
	'placeholder' => __('select one or more services', 'salon-booking-system'),
	'data-containerCssClass' => 'sln-select-wrapper-no-search',
);
$oldMax = $service->getMaxVariableDuration();
$maxUnits = empty($oldMax) ? ($service->getUnitPerHour() ?: 10) : $oldMax;

if ($mode === 'highend') {
	$blocks = __('Other assistants and services are not affected, and the assistant can take another service meanwhile.', 'salon-booking-system');
} elseif ($mode === 'advanced') {
	$blocks = __('The assistant who did it is not available either.', 'salon-booking-system');
} else {
	$blocks = __('Not used while your availability method is “Basic”.', 'salon-booking-system');
}

$config = array(
	'id' => $service->getId(),
	'kind' => 'service',
	'isNew' => $isNew,
	'money' => array(
		'symbol' => html_entity_decode($settings->getCurrencySymbol()),
		'left' => $settings->get('pay_currency_pos') === 'left',
		'decimal' => $settings->getDecimalSeparator(),
		'thousand' => $settings->getThousandSeparator(),
	),
	'can' => count($assistants),
	// Counted even when the mode does not let you change it here.
	'pause' => $mode === 'highend' || $mode === 'basic' ? 0 : SLN_Func::getMinutesFromDuration($service->getBreakDuration()),
	'i18n' => SLN_Admin_EntityForm::serviceTexts(),
);
?>
<div class="sbs-entity" data-entity="<?php echo esc_attr(wp_json_encode($config)); ?>">
	<p class="sbs-entity__facts" data-facts aria-live="polite"></p>

	<?php $form::open('basics', __('Basics', 'salon-booking-system'), true); ?>
		<?php if ($mode === 'basic'): ?>
			<p class="sbs-set__note">
				<?php esc_html_e('Your availability method is “Basic”: durations are kept but not used.', 'salon-booking-system'); ?>
				<a href="<?php echo esc_url($modeLink); ?>"><?php esc_html_e('Change now', 'salon-booking-system'); ?></a>
			</p>
		<?php endif; ?>
		<div class="sbs-fields">
			<div class="sbs-field sln-input--simple">
				<label for="_sln_service_price"><?php echo esc_html(__('Price', 'salon-booking-system') . ' (' . html_entity_decode($settings->getCurrencySymbol()) . ')'); ?></label>
				<?php SLN_Form::fieldText($name('price'), $service->getPrice(), array('attrs' => array('inputmode' => 'decimal', 'class' => 'sln-input sln-input--text'))); ?>
			</div>
			<div class="sbs-field sln-select">
				<label for="_sln_service_duration"><?php esc_html_e('Duration', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldTime($name('duration'), $isNew ? current(array_slice(SLN_Func::getMinutesIntervals(), 1)) : SLN_Metabox_Service::getSavedDuration($service)); ?>
				<?php $form::help(__('Hours and minutes.', 'salon-booking-system')); ?>
			</div>
		</div>
		<?php $form::note('zero'); ?>
		<div class="sbs-field sbs-field--wide">
			<label for="excerpt"><?php esc_html_e('Short description', 'salon-booking-system'); ?></label>
			<textarea rows="3" name="excerpt" id="excerpt"><?php echo esc_textarea(get_post_field('post_excerpt', $post->ID, 'raw')); // $post comes already escaped for the form ?></textarea>
			<?php $form::help(__('Optional. Customers see it when they choose the service.', 'salon-booking-system'), __('Service description', 'salon-booking-system')); ?>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('customers', __('How customers book it', 'salon-booking-system')); ?>
		<?php
		$form::toggle(array(
			'name' => $name('hide_on_frontend'),
			'on' => $service->isHideOnFrontend(),
			'reverse' => true,
			'label' => __('Show in online booking', 'salon-booking-system'),
			'help' => __('When off, only you and your staff can book it, from the back-end.', 'salon-booking-system'),
			'was' => __('Hide on front-end', 'salon-booking-system'),
		));
		$form::toggle(array(
			'name' => $name('variable_duration'),
			'on' => $service->isVariableDuration(),
			'pro' => true,
			'label' => __('Customers can book a longer session', 'salon-booking-system'),
			'help' => __('They choose 1, 2, 3… times the duration. The price grows with it.', 'salon-booking-system'),
			'was' => __('Variable duration', 'salon-booking-system'),
			'note' => 'longer',
		));
		$form::openDependent('_sln_service_variable_duration', $service->isVariableDuration());
		?>
			<div class="sbs-field sln-select">
				<label for="_sln_service_max_variable_duration"><?php esc_html_e('Longest session', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldNumeric($name('max_variable_duration'), $maxUnits, array('min' => 1, 'max' => 100)); ?>
				<p class="sbs-set__help"><span data-longest></span> <span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), __('Max duration units', 'salon-booking-system'))); ?></span></p>
			</div>
		</div>
		<?php
		$form::toggle(array(
			'name' => $name('enable_quantity'),
			'on' => $service->isQuantityEnabled(),
			'pro' => true,
			'label' => __('Customers can book more than one', 'salon-booking-system'),
			'help' => __('For example a haircut for a parent and a child. Time and price are multiplied.', 'salon-booking-system'),
			'was' => __('Enable quantity', 'salon-booking-system'),
			'note' => 'quantity',
		));
		$form::toggle(array(
			'name' => $name('secondary'),
			'on' => $service->isSecondary(),
			'label' => __('Extra service', 'salon-booking-system'),
			'help' => __('Offered after the customer has chosen a main service, for example a nail design after a manicure.', 'salon-booking-system'),
			'was' => __('Secondary', 'salon-booking-system'),
			'attrs' => array('data-action' => 'change-service-type', 'data-target' => '#secondary_details'),
		));
		?>
		<div id="secondary_details" class="sbs-dep <?php echo $service->isSecondary() ? '' : 'hide'; ?>">
			<div class="sbs-field sln-select">
				<label for="_sln_service_secondary_display_mode"><?php esc_html_e('When to offer it', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldSelect(
					$name('secondary_display_mode'),
					array(
						'always' => __('With every main service', 'salon-booking-system'),
						'category' => __('With main services of the same category', 'salon-booking-system'),
						'service' => __('With the main services I choose', 'salon-booking-system'),
					),
					$service->getMeta('secondary_display_mode'),
					array('attrs' => array('data-action' => 'change-secondary-service-mode', 'data-target' => '#secondary_parent_services')),
					true
				); ?>
			</div>
			<div id="secondary_parent_services" class="sbs-field sbs-field--wide sln-select <?php echo $service->getMeta('secondary_display_mode') === 'service' ? '' : 'hide'; ?>">
				<label for="<?php echo esc_attr(SLN_Form::makeID($name('secondary_parent_services[]'))); ?>"><?php esc_html_e('Main services', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldSelect($name('secondary_parent_services[]'), $primary, (array) $service->getMeta('secondary_parent_services'), array('attrs' => $pickMany), true); ?>
			</div>
		</div>
		<div id="exclusive_service" class="<?php echo $service->isSecondary() ? 'hide' : ''; ?>">
			<?php $form::toggle(array(
				'name' => $name('exclusive'),
				'on' => $service->isExclusive(),
				'label' => __('Must be booked alone', 'salon-booking-system'),
				'help' => __('Customers can’t add another service to the same booking.', 'salon-booking-system'),
				'was' => __('Exclusive service', 'salon-booking-system'),
			)); ?>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('team', __('Team', 'salon-booking-system')); ?>
		<?php
		$form::toggle(array(
			'name' => $name('attendants'),
			'on' => !$service->isAttendantsEnabled(),
			'reverse' => true,
			'label' => __('Needs an assistant', 'salon-booking-system'),
			'help' => __('When off, it can be booked even if nobody is free.', 'salon-booking-system'),
			'was' => __('No assistant required', 'salon-booking-system'),
		));
		$form::toggle(array(
			'name' => $name('multiple_attendants_for_service'),
			'on' => $service->isMultipleAttendantsForServiceEnabled(),
			'pro' => true,
			'label' => __('Needs more than one assistant at once', 'salon-booking-system'),
			'help' => __('For example a four-hands massage.', 'salon-booking-system'),
			'was' => __('Multiple attendants', 'salon-booking-system'),
		));
		if ($pay):
			$form::openDependent('_sln_service_multiple_attendants_for_service', $service->isMultipleAttendantsForServiceEnabled());
			$saved = (int) $service->getMeta('multiple_count_attendants');
			?>
			<div class="sbs-field sln-select">
				<label for="_sln_service_multiple_count_attendants"><?php esc_html_e('How many assistants', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldNumeric($name('multiple_count_attendants'), $service->getCountMultipleAttendants(), array('max' => max(count($assistants), $saved))); ?>
				<?php $form::help(__('Exactly this many are booked each time.', 'salon-booking-system'), __('Minimum amount', 'salon-booking-system')); ?>
			</div>
			</div>
		<?php endif;
		$form::toggle(array(
			'name' => $name('variable_price_enabled'),
			'on' => $service->getVariablePriceEnabled(),
			'pro' => true,
			'label' => __('Different price per assistant', 'salon-booking-system'),
			'help' => __('Set the prices in the list below.', 'salon-booking-system'),
			'was' => __('Variable price', 'salon-booking-system'),
			'note' => 'prices',
		));
		?>
		<div class="sbs-who">
			<h3 class="sbs-sub__title"><?php esc_html_e('Who can do this service', 'salon-booking-system'); ?></h3>
			<p class="sbs-set__help"><?php esc_html_e('You choose it on the page of each assistant.', 'salon-booking-system'); ?> <span data-price-help hidden><?php esc_html_e('Leave a price empty to use the main price.', 'salon-booking-system'); ?></span></p>
			<?php if ($assistants): ?>
				<ul class="sbs-who__list">
					<?php foreach ($assistants as $assistant): $aid = $assistant->getId(); ?>
						<li class="sbs-who__row">
							<span class="sbs-who__name">
								<?php if (get_edit_post_link($aid)): ?>
									<a href="<?php echo esc_url(get_edit_post_link($aid, 'raw')); ?>"><?php echo esc_html($assistant->getName()); ?></a>
								<?php else: ?>
									<?php echo esc_html($assistant->getName()); ?>
								<?php endif; ?>
								<?php if ($assistant->hasAllServices()): ?>
									<span class="sbs-who__tag"><?php esc_html_e('does every service', 'salon-booking-system'); ?></span>
								<?php endif; ?>
							</span>
							<span class="sbs-who__price" data-assistant-price hidden>
								<label class="screen-reader-text" for="<?php echo esc_attr(SLN_Form::makeID($name('variable_price[' . $aid . ']'))); ?>"><?php echo esc_html(sprintf(
									/* translators: 1: assistant, 2: currency */
									__('Price with %1$s (%2$s)', 'salon-booking-system'), $assistant->getName(), html_entity_decode($settings->getCurrencySymbol())
								)); ?></label>
								<?php SLN_Form::fieldText($name('variable_price[' . $aid . ']'), SLN_Metabox_Service::getOwnAssistantPrice($service, $aid), array('attrs' => array('class' => 'sln-input sln-input--text', 'inputmode' => 'decimal', 'placeholder' => esc_attr($service->getPrice())))); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else: ?>
				<p class="sbs-who__none"><?php esc_html_e('Nobody yet.', 'salon-booking-system'); ?>
					<a href="<?php echo esc_url(admin_url('edit.php?post_type=' . SLN_Plugin::POST_TYPE_ATTENDANT)); ?>"><?php esc_html_e('Open assistants', 'salon-booking-system'); ?></a></p>
			<?php endif; ?>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('time', __('Time and capacity', 'salon-booking-system')); ?>
		<div class="sbs-field sln-select">
			<label for="_sln_service_unit"><?php esc_html_e('Bookings at the same time', 'salon-booking-system'); ?></label>
			<?php SLN_Form::fieldNumeric($name('unit'), $service->getUnitPerHour(), array('max' => 100)); ?>
			<?php $form::help(__('How many bookings of this service can overlap. It needs enough free assistants.', 'salon-booking-system'), __('Units per session', 'salon-booking-system')); ?>
		</div>

		<?php if ($mode === 'highend'): SLN_Action_InitScripts::enqueueServiceBreakSliderRange(); ?>
			<div class="sbs-break row">
				<?php $form::toggle(array(
					'name' => $name('break_duration_enabled'),
					'on' => SLN_Func::getMinutesFromDuration($service->getBreakDuration()),
					'label' => __('Pause during the service', 'salon-booking-system'),
					'help' => __('For example while a colour sets. The pause makes the booking longer.', 'salon-booking-system'),
					'was' => __('Enable service break', 'salon-booking-system'),
				)); ?>
				<?php echo $plugin->loadView('metabox/_service_break', compact('service', 'settings', 'helper', 'postType')); ?>
			</div>
		<?php else: ?>
			<div class="sbs-set sbs-set--off">
				<p class="sbs-set__name"><?php esc_html_e('Pause during the service', 'salon-booking-system'); ?></p>
				<?php $pause = SLN_Func::getMinutesFromDuration($service->getBreakDuration()); ?>
				<p class="sbs-set__help"><?php
					if ($pause) {
						/* translators: %d: minutes */
						echo esc_html(sprintf(__('A pause of %d minutes is saved and makes the booking longer. To change it, use the “High end” availability method.', 'salon-booking-system'), $pause));
					} else {
						esc_html_e('Available with the “High end” availability method.', 'salon-booking-system');
					}
				?>
					<a href="<?php echo esc_url($modeLink); ?>"><?php esc_html_e('See availability methods', 'salon-booking-system'); ?></a></p>
			</div>
		<?php endif; ?>

		<?php
		$form::toggle(array(
			'name' => $name('offset_for_service'),
			'on' => $service->isOffsetEnabled(),
			'pro' => true,
			'label' => __('Free time after the service', 'salon-booking-system'),
			'help' => __('The service can’t be booked again during this time.', 'salon-booking-system') . ' ' . $blocks,
			'was' => __('Service Offset', 'salon-booking-system'),
			'note' => 'offset',
		));
		if ($pay):
			$form::openDependent('_sln_service_offset_for_service', $service->isOffsetEnabled());
			$minutes = __('minutes', 'salon-booking-system');
			$hours = __('hours', 'salon-booking-system');
			$offsets = array();
			foreach (array(5, 15, 30, 45) as $value) {
				$offsets[$value] = $value . ' ' . $minutes;
			}
			$offsets[60] = '1 ' . __('hour', 'salon-booking-system');
			foreach (array(2, 3, 4, 5, 6, 12, 24, 48) as $value) {
				$offsets[$value * 60] = $value . ' ' . $hours;
			}
			?>
			<div class="sbs-field sln-select">
				<label for="_sln_service_offset_for_service_interval"><?php esc_html_e('How long', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldSelect($name('offset_for_service_interval'), $offsets, $service->getMeta('offset_for_service_interval'), array(), true); ?>
				<p class="sbs-set__help" data-offset-example></p>
			</div>
			</div>
		<?php endif;
		$form::toggle(array(
			'name' => $name('lock_for_service'),
			'on' => $service->isLockEnabled(),
			'pro' => true,
			'label' => __('Block this service before and after each booking', 'salon-booking-system'),
			'help' => __('For long gaps: nobody can book it for the hours before and after a booking.', 'salon-booking-system') . ' ' . $blocks,
			'was' => __('Service lock', 'salon-booking-system'),
		));
		if ($pay):
			$form::openDependent('_sln_service_lock_for_service', $service->isLockEnabled());
			$locks = array();
			foreach (array(5, 10, 12, 20, 24, 48, 72) as $value) {
				$locks[$value] = $value . ' ' . $hours;
			}
			?>
			<div class="sbs-field sln-select">
				<label for="_sln_service_lock_for_service_interval"><?php esc_html_e('How long on each side', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldSelect($name('lock_for_service_interval'), $locks, $service->getMeta('lock_for_service_interval'), array(), true); ?>
			</div>
			</div>
		<?php endif; ?>

		<div class="sbs-sub">
			<h3 class="sbs-sub__title"><?php esc_html_e('When booked together with other services', 'salon-booking-system'); ?></h3>
			<div class="sbs-field sln-select">
				<label for="_sln_service_exec_order"><?php esc_html_e('Order', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldNumeric($name('exec_order'), $service->getExecOrder(), array('min' => 1, 'max' => 10, 'attrs' => array())); ?>
				<?php $form::help(__('1 is done first. The order decides when each assistant is needed.', 'salon-booking-system'), __('Execution Order', 'salon-booking-system')); ?>
			</div>
			<?php
			$form::toggle(array(
				'name' => $name('parallel_exec'),
				'on' => $service->isExecutionParalleled(),
				'label' => __('Can run at the same time as other services', 'salon-booking-system'),
				'help' => __('Both start together, so the visit is shorter. Each needs its own assistant.', 'salon-booking-system'),
				'was' => __('Parallel execution', 'salon-booking-system'),
			));
			$form::openDependent('_sln_service_parallel_exec', $service->isExecutionParalleled());
			?>
				<div class="sbs-field sbs-field--wide sln-select">
					<label for="<?php echo esc_attr(SLN_Form::makeID($name('parallel_services[]'))); ?>"><?php esc_html_e('Only with these services', 'salon-booking-system'); ?></label>
					<?php SLN_Form::fieldSelect($name('parallel_services[]'), $others, $service->getParallelServiceIds(), array('attrs' => $pickMany), true); ?>
					<?php $form::help(__('Leave empty for every service. Set the same pair on the other service too.', 'salon-booking-system'), __('Run in parallel only with', 'salon-booking-system')); ?>
				</div>
			</div>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('availability', __('Availability', 'salon-booking-system')); ?>
		<?php echo $plugin->loadView('settings/_tab_booking_rules', array(
			'availabilities' => $service->getMeta('availabilities'),
			'base' => '_sln_service_availabilities',
			'show_specific_dates' => true,
			'rule_editor' => true,
			'embedded' => true,
			'empty_note' => __('No rules yet: this service can be booked whenever the salon is open.', 'salon-booking-system'),
		)); ?>
		<?php echo $plugin->loadView('settings/_availability_preview', array(
			'availabilities' => $service->getMeta('availabilities'),
			'base' => '_sln_service_availabilities',
			'embedded' => true,
			'week_preview' => array(
				'type' => 'service',
				'id' => $service->getId(),
				'fields' => array('availabilities' => '_sln_service_availabilities', 'duration' => '_sln_service_duration'),
			),
		)); ?>
	<?php $form::close(); ?>

	<?php if ($settings->isFormStepsAltOrder()): ?>
		<?php
		$page = $settings->get('pay') ? get_permalink($settings->get('pay')) : '';
		$form::open('link', __('Direct booking link', 'salon-booking-system'));
		if ($page):
			$link = add_query_arg(array(
				'sln_step_page' => 'services',
				'submit_services' => 'next',
				'sln' => array('services' => array($service->getId() => $service->getId())),
			), $page);
			?>
			<div class="sbs-link">
				<label class="screen-reader-text" for="sbs-direct-link"><?php esc_html_e('Direct booking link', 'salon-booking-system'); ?></label>
				<input type="text" id="sbs-direct-link" readonly value="<?php echo esc_url($link); ?>">
				<button type="button" class="sln-btn sln-btn--main--tonal" data-copy="sbs-direct-link"><?php esc_html_e('Copy link', 'salon-booking-system'); ?></button>
			</div>
			<?php $form::help(__('Opens the booking page with this service already selected.', 'salon-booking-system')); ?>
		<?php else: ?>
			<p class="sbs-set__help"><?php echo wp_kses_post(sprintf(
				// translators: %s will be replaced by link salon-settings required_pages
				__('Please set the Booking page <a href="%s" target="_blank">Settings > General > Salon Booking System required pages</a>', 'salon-booking-system'),
				esc_url(admin_url('admin.php?page=salon-settings#sln-salon_booking_system_required_pages'))
			)); ?></p>
		<?php endif;
		$form::close(); ?>
	<?php endif; ?>
</div>

<?php do_action('sln.template.service.metabox', $service); ?>
<?php echo $plugin->loadView('admin/settings/_save_bar', array()); ?>
