<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * High-end only: combined nesting-related settings (see tab_booking.php).
 *
 * @var $plugin SLN_Plugin
 */
$nested_enabled    = $plugin->getSettings()->get('nested_bookings_enabled');
$sequential_strict = $plugin->getSettings()->get('do_not_nest_same_booking_services');
$hold_assistants   = SLN_Helper_Availability_MultiAttendantHold::isEnabled();
?>
<?php if (SLN_Action_InitScripts::isAdminUiV2()) :
	SLN_Admin_SettingsSection::open('sln-nesting_logic_options', __('Nesting logic options', 'salon-booking-system'), __('What happens during a break, and in bookings with more than one service.', 'salon-booking-system'));
	?>
<div class="sbs-sms sbs-rules-set">
	<section class="sbs-sms__part is-first" aria-labelledby="sbs-nest-others">
		<h3 class="sbs-sub__title" id="sbs-nest-others"><?php esc_html_e('Other customers', 'salon-booking-system'); ?></h3>
		<div class="sbs-sms__sets">
			<?php
			SLN_Admin_SettingsSection::set('nested_bookings_enabled', $nested_enabled, array(
				'label' => __('Take other bookings during a break', 'salon-booking-system'),
				'help' => __('For every service that has a break. Example: a service from 16:00 to 18:00 has a break at 17:00. At 17:00 another customer can start.', 'salon-booking-system'),
				'was' => __('Nested bookings using service break', 'salon-booking-system'),
				'pro' => true,
			));
			?>
		</div>
	</section>
	<section class="sbs-sms__part" aria-labelledby="sbs-nest-same">
		<h3 class="sbs-sub__title" id="sbs-nest-same"><?php esc_html_e('Several services in one booking', 'salon-booking-system'); ?></h3>
		<div class="sbs-sms__sets">
			<?php
			SLN_Admin_SettingsSection::set('do_not_nest_same_booking_services', $sequential_strict, array(
				'label' => __('Wait for the break to end', 'salon-booking-system'),
				'help' => __('The next service starts only after the one before it and its break are over. If two services must start together, use parallel execution on the service page.', 'salon-booking-system'),
				'was' => __('Do not nest same booking services', 'salon-booking-system'),
			));
			SLN_Admin_SettingsSection::set('multi_attendant_hold', $hold_assistants, array(
				'label' => __('Keep all assistants busy for the whole booking', 'salon-booking-system'),
				'help' => __('When off, each assistant is busy only during their own services. Example: a haircut with Mario from 16:00 to 17:30, then a toner with Emanuela until 17:50. On: Emanuela is busy from 16:00. Off: Emanuela is free until 17:30.', 'salon-booking-system'),
				'was' => __('Hold all assistants for the whole booking', 'salon-booking-system'),
			));
			?>
		</div>
	</section>
</div>
	<?php
	SLN_Admin_SettingsSection::close();
	return;
endif; ?>
<div id="sln-nesting_logic_options" class="sln-box sln-box--main sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php esc_html_e('Nesting logic options', 'salon-booking-system'); ?>
		<span><?php esc_html_e('High-end mode: control how breaks interact with other bookings and with multiple services in one booking.', 'salon-booking-system'); ?></span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
		<div class="row sln-moremargin--bottom">
			<div class="col-xs-12">
				<h3 class="sln-fake-label sln-moremargin--bottom"><?php esc_html_e('Other customers (nested bookings)', 'salon-booking-system'); ?></h3>
			</div>
			<div class="col-xs-12 col-sm-6 sln-profeature <?php echo ! defined('SLN_VERSION_PAY') ? 'sln-profeature--disabled sln-profeature__tooltip-wrapper' : ''; ?>">
				<?php
				echo $plugin->loadView(
					'metabox/_pro_feature_tooltip',
					array(
						'trigger'              => 'sln-nested_bookings',
						'additional_classes'   => 'sln-profeature--box',
					)
				);
				?>
				<div class="sln-switch sln-moremargin--bottom <?php echo ! defined('SLN_VERSION_PAY') ? 'sln-disabled' : ''; ?>">
					<h6 class="sln-fake-label"><?php esc_html_e('Nested bookings using service break', 'salon-booking-system'); ?></h6>
					<?php
					SLN_Form::fieldCheckboxSwitch(
						'salon_settings[nested_bookings_enabled]',
						defined('SLN_VERSION_PAY') ? $nested_enabled : 0,
						__('Nested bookings ON', 'salon-booking-system'),
						__('Nested bookings OFF', 'salon-booking-system')
					);
					?>
				</div>
			</div>
			<div class="col-xs-12 col-sm-6 form-group sln-box-maininfo">
				<p class="sln-box-info">
					<?php esc_html_e('When enabled, customers can book services that start during another service\'s break period. This applies to all services that have a break time configured.', 'salon-booking-system'); ?>
				</p>
				<p class="sln-box-info">
					<strong><?php esc_html_e('Example:', 'salon-booking-system'); ?></strong><br>
					<?php esc_html_e('Service A: 16:00-18:00 with break at 17:00-17:30. With nested bookings enabled, Service B can start at 17:00 or 17:10, etc.', 'salon-booking-system'); ?>
				</p>
			</div>
		</div>

		<div class="row">
			<div class="col-xs-12">
				<hr class="sln-moremargin--bottom">
				<h3 class="sln-fake-label sln-moremargin--bottom"><?php esc_html_e('Same booking (multiple services)', 'salon-booking-system'); ?></h3>
			</div>
			<div class="col-xs-12 col-sm-6 sln-switch sln-moremargin--bottom">
				<h6 class="sln-fake-label"><?php esc_html_e('Do not nest same booking services', 'salon-booking-system'); ?></h6>
				<?php
				SLN_Form::fieldCheckboxSwitch(
					'salon_settings[do_not_nest_same_booking_services]',
					$sequential_strict,
					__('Do not nest same booking services ON', 'salon-booking-system'),
					__('Do not nest same booking services OFF', 'salon-booking-system')
				);
				?>
			</div>
			<div class="col-xs-12 col-sm-6 form-group sln-box-maininfo">
				<p class="sln-box-info">
					<?php esc_html_e('When ON, each service in the same booking starts only after the previous service’s full duration and break. A custom break position will no longer move the next service to start during the previous service’s break.', 'salon-booking-system'); ?>
				</p>
				<p class="sln-box-info">
					<?php esc_html_e('Use parallel execution on a service if two lines must share the same start time.', 'salon-booking-system'); ?>
				</p>
			</div>
		</div>

		<div class="row">
			<div class="col-xs-12 col-sm-6 sln-switch sln-moremargin--bottom">
				<h6 class="sln-fake-label"><?php esc_html_e('Hold all assistants for the whole booking', 'salon-booking-system'); ?></h6>
				<?php
				SLN_Form::fieldCheckboxSwitch(
					'salon_settings[multi_attendant_hold]',
					$hold_assistants,
					__('Hold all assistants ON', 'salon-booking-system'),
					__('Hold all assistants OFF', 'salon-booking-system')
				);
				?>
			</div>
			<div class="col-xs-12 col-sm-6 form-group sln-box-maininfo">
				<p class="sln-box-info">
					<?php esc_html_e('When a booking has services with different assistants, ON keeps every one of them busy from the start to the end of the booking. OFF keeps each assistant busy only during their own services, so they can take other customers in between.', 'salon-booking-system'); ?>
				</p>
				<p class="sln-box-info">
					<strong><?php esc_html_e('Example:', 'salon-booking-system'); ?></strong><br>
					<?php esc_html_e('Haircut with Mario 16:00-17:30, then toner with Emanuela 17:30-17:50. ON: Emanuela is busy from 16:00 to 17:50. OFF: Emanuela is free until 17:30.', 'salon-booking-system'); ?>
				</p>
			</div>
		</div>
	</div>
</div>
