<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Assistant edit page, admin UI v2. The classic page is attendant.php: both send
 * the same fields with the same values.
 *
 * @var SLN_Plugin             $plugin
 * @var SLN_Settings           $settings
 * @var SLN_Wrapper_Attendant  $attendant
 * @var SLN_Metabox_Helper     $helper
 * @var string                 $postType
 */
global $pagenow, $post;

$helper->showNonce($postType);

$form = 'SLN_Admin_EntityForm';
$pay = defined('SLN_VERSION_PAY') && SLN_VERSION_PAY;
$userId = $attendant->getMeta('staff_member_id');
// An assistant with the "worker" role sees their own page but only changes their hours.
$locked = in_array(SLN_Plugin::USER_ROLE_WORKER, wp_get_current_user()->roles);

// Same services, in the same order, as the classic field.
$services = $plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE)->getAll();
usort($services, function ($a, $b) {
	return strtolower($a->getName()) <=> strtolower($b->getName());
});
$services = array_filter($services, function ($service) {
	return $service->isAttendantsEnabled();
});

$config = array(
	'id' => $attendant->getId(),
	'kind' => 'attendant',
	'isNew' => $pagenow === 'post-new.php',
	'i18n' => SLN_Admin_EntityForm::attendantTexts(),
);
?>
<div class="sbs-entity" data-entity="<?php echo esc_attr(wp_json_encode($config)); ?>">
	<p class="sbs-entity__facts" data-facts aria-live="polite"></p>

	<?php $form::open('profile', __('Profile', 'salon-booking-system'), true, $locked); ?>
		<div class="sbs-fields sbs-fields--stack">
			<div class="sbs-field sbs-field--mid sln-attendant-email-block">
				<label for="_sln_attendant_email"><?php esc_html_e('E-mail and user account', 'salon-booking-system'); ?></label>
				<select name="_sln_attendant_email" id="_sln_attendant_email" data-nomatches="<?php esc_attr_e('no users found', 'salon-booking-system'); ?>" data-placeholder="<?php esc_attr_e('Start typing the email', 'salon-booking-system'); ?>" class="form-control">
					<option selected="selected" value="<?php echo esc_attr($attendant->getEmail()); ?>" data-staff-member-id="<?php echo esc_attr($userId); ?>"><?php echo esc_html($attendant->getEmail()); ?></option>
				</select>
				<input type="hidden" name="_sln_attendant_staff_member_id" value="<?php echo esc_attr($userId); ?>">
				<p class="sbs-set__help" data-account></p>
			</div>
			<div class="sbs-field">
				<label for="_sln_attendant_phone"><?php esc_html_e('Phone', 'salon-booking-system'); ?></label>
				<input type="tel" name="_sln_attendant_phone" id="_sln_attendant_phone" value="<?php echo esc_attr($attendant->getPhone()); ?>" class="form-control">
				<input type="hidden" name="_sln_attendant_sms_prefix" id="_sln_attendant_sms_prefix" value="<?php echo esc_attr($attendant->getSmsPrefix()); ?>">
			</div>
		</div>
		<?php $form::note('account'); ?>
		<div class="sbs-field sbs-field--wide">
			<label for="excerpt"><?php esc_html_e('Short description', 'salon-booking-system'); ?></label>
			<textarea rows="3" name="excerpt" id="excerpt"><?php echo esc_textarea(get_post_field('post_excerpt', $post->ID, 'raw')); // $post comes already escaped for the form ?></textarea>
			<?php $form::help(__('Optional. Customers see it when they choose the assistant.', 'salon-booking-system'), __('Assistant description', 'salon-booking-system')); ?>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('services', __('Services', 'salon-booking-system'), false, $locked); ?>
		<h3 class="sbs-sub__title" id="sbs-pick-title"><?php esc_html_e('Services this assistant can do', 'salon-booking-system'); ?></h3>
		<?php $form::help(__('Select none if they can do every service, also the ones you add later.', 'salon-booking-system'), __('Limit reservations to the following services', 'salon-booking-system')); ?>
		<?php // The field the form sends, also read by the rule editor and by add-ons. The list below changes it. ?>
		<select multiple name="_sln_attendant_services[]" id="_sln_attendant_services" hidden tabindex="-1" aria-hidden="true">
			<?php foreach ($services as $service): ?>
				<option value="sln_attendant_services_<?php echo esc_attr($service->getId()); ?>" data-price="<?php echo esc_attr($service->getPrice()); ?>"<?php selected($attendant->hasService($service)); ?>><?php echo esc_html($service->getName()); ?> (<?php echo esc_html(html_entity_decode(wp_strip_all_tags($plugin->format()->money($service->getPrice())))); ?>)</option>
			<?php endforeach; ?>
		</select>
		<?php $form::pickServices('_sln_attendant_services', 'sbs-pick-title', $services, function ($service) {
			return 'sln_attendant_services_' . $service->getId();
		}, array($attendant, 'hasService')); ?>
	<?php $form::close(); ?>

	<?php $form::open('availability', __('Availability', 'salon-booking-system')); ?>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the views
		echo $plugin->loadView('metabox/_tab_attendant_rules', array(
			'availabilities' => $attendant->getMeta('availabilities'),
			'base' => '_sln_attendant_availabilities',
			'show_specific_dates' => true,
			'attendant' => $attendant,
			'embedded' => true,
		));
		echo $plugin->loadView('settings/_tab_booking_holiday_rules', array(
			'holidays' => $attendant->getMeta('holidays'),
			'base' => '_sln_attendant_holidays',
			'embedded' => array(
				'title' => __('Holidays', 'salon-booking-system'),
				'help' => __('Days off and longer absences. Customers can’t book this assistant in these periods.', 'salon-booking-system'),
			),
		));
		echo $plugin->loadView('settings/_availability_preview', array(
			'availabilities' => $attendant->getMeta('availabilities'),
			'base' => '_sln_attendant_availabilities',
			'embedded' => true,
			'week_preview' => array(
				'type' => 'attendant',
				'id' => $attendant->getId(),
				'fields' => array('availabilities' => '_sln_attendant_availabilities', 'holidays' => '_sln_attendant_holidays'),
			),
		));
		// phpcs:enable
		?>
	<?php $form::close(); ?>

	<?php $form::open('bookings', __('Bookings', 'salon-booking-system'), false, $locked); ?>
		<?php
		$form::toggle(array(
			'name' => '_sln_attendant_hide_on_frontend',
			'on' => $attendant->isHideOnFrontend(),
			'reverse' => true,
			'label' => __('Show in online booking', 'salon-booking-system'),
			'help' => __('When off, customers don’t see this assistant and never get them automatically. You can still choose them from the back-end.', 'salon-booking-system'),
			'was' => __('Hide on front-end', 'salon-booking-system'),
		));
		$form::toggle(array(
			'name' => '_sln_attendant_multiple_customers',
			'on' => $attendant->canMultipleCustomers(),
			'label' => __('Can serve several customers at once', 'salon-booking-system'),
			'help' => __('Their bookings can overlap, up to the number in “Bookings at the same time” of each service.', 'salon-booking-system'),
			'was' => __('Multiple Customers per Session', 'salon-booking-system'),
		));
		$form::toggle(array(
			'name' => '_sln_attendant_display_phone_inside_booking_notification',
			'on' => $attendant->isDisplayPhoneInsideBookingNotification(),
			'label' => __('Show phone in booking e-mails', 'salon-booking-system'),
			'help' => __('The customer sees the phone next to the assistant’s name.', 'salon-booking-system'),
			'was' => __('Display phone inside booking notification', 'salon-booking-system'),
		));
		?>
	<?php $form::close(); ?>

	<?php $form::open('access', __('Access', 'salon-booking-system'), false, $locked); ?>
		<p class="sbs-set__help" data-no-access<?php echo $userId ? ' hidden' : ''; ?>><?php esc_html_e('To limit what this assistant sees after logging in, first choose the e-mail of their user account under “Profile”.', 'salon-booking-system'); ?></p>
		<div data-access<?php echo $userId ? '' : ' hidden'; ?>>
			<?php
			$form::toggle(array(
				'name' => '_sln_attendant_limit_staff_member_to_assigned_bookings_only',
				'on' => $attendant->getIsStaffMemberAssignedToBookingsOnly(),
				'pro' => true,
				'label' => __('Sees only their own bookings', 'salon-booking-system'),
				'help' => __('In the calendar, the bookings list and the mobile app.', 'salon-booking-system'),
				'was' => __('Limit access to assigned bookings only', 'salon-booking-system'),
			));
			$form::toggle(array(
				'name' => '_sln_attendant_limit_staff_member_to_backend_calendar_only',
				'on' => $attendant->getIsStaffMemberToBackendCalendarOnly(),
				'label' => __('Sees only the calendar', 'salon-booking-system'),
				'help' => __('The other pages are removed from their menu. For users with the “Salon staff” role.', 'salon-booking-system'),
				'was' => __('Limit access to back-end calendar only', 'salon-booking-system'),
			));
			?>
		</div>
	<?php $form::close(); ?>
</div>

<?php do_action('sln.template.attendant.metabox', $attendant); ?>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
echo $plugin->loadView('admin/settings/_save_bar', array());
?>
