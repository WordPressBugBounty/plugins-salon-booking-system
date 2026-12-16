<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Discount edit page, admin UI v2. The classic page is _discount_details.php,
 * _discount_advanced.php, _discount_exclusion_rules.php and _discount_history.php:
 * both send the same fields with the same values. The classes and data
 * attributes of the rules are the ones js/discount/admin-discount.js looks for.
 *
 * @var SLN_Plugin                    $plugin
 * @var SLN_Settings                  $settings
 * @var SLB_Discount_Wrapper_Discount $discount
 * @var SLN_Metabox_Helper            $helper
 * @var string                        $postType
 */
global $pagenow;

$helper->showNonce($postType);

$form = 'SLN_Admin_EntityForm';
$isShopEnabled = apply_filters('sln_is_shops_enabled', false);
$withAssistants = $settings->get('attendant_enabled') === '1';
$isEdit = $pagenow === 'post.php'; // the classic page shows the history when editing too
$name = function ($key) use ($helper, $postType) {
	return $helper->getFieldName($postType, $key);
};
$type = $discount->getDiscountType();
$coupon = SLB_Discount_Enum_DiscountType::DISCOUNT_CODE;
$auto = SLB_Discount_Enum_DiscountType::DISCOUNT_AUTO;
$amountType = $discount->getAmountType();
if (!in_array($amountType, array('fixed', 'percentage'), true)) {
	$amountType = 'fixed'; // what the classic select shows
}

$config = array(
	'id' => $discount->getId(),
	'kind' => 'discount',
	'isNew' => $pagenow === 'post-new.php',
	'used' => (int) $discount->getTotalUsagesNumber(),
	'pay' => defined('SLN_VERSION_PAY'),
	'currency' => html_entity_decode($settings->getCurrencySymbol()),
	'i18n' => SLN_Admin_EntityForm::discountTexts(),
);
?>
<div class="sbs-entity sbs-discount" data-entity="<?php echo esc_attr(wp_json_encode($config)); ?>">
	<p class="sbs-entity__facts" data-facts aria-live="polite"></p>

	<?php $form::open('discount', __('Discount', 'salon-booking-system'), true); ?>
		<div class="sbs-set">
			<span class="sbs-discount__label" id="sbs-discount-kind"><?php esc_html_e('Kind of discount', 'salon-booking-system'); ?></span>
			<div class="sbs-segmented sbs-discount__choice" role="radiogroup" aria-labelledby="sbs-discount-kind">
				<?php foreach (SLB_Discount_Enum_DiscountType::toArray() as $k => $title): ?>
					<label class="sbs-segmented__option">
						<input type="radio" class="screen-reader-text" name="<?php echo esc_attr($name('type')); ?>" id="<?php echo esc_attr(SLN_Form::makeID($name('type') . '[' . $k . ']')); ?>" value="<?php echo esc_attr($k); ?>" data-type="discount-type"<?php checked($k === $type); ?>>
						<?php echo esc_html($k === $auto ? __('Automatic', 'salon-booking-system') : $title); ?>
					</label>
				<?php endforeach; ?>
			</div>
			<p class="sbs-set__help">
				<span class="sln_discount_type sln_discount_type--<?php echo esc_attr($coupon); ?><?php echo $type === $coupon ? '' : ' hide'; ?>"><?php esc_html_e('Customers get it by typing a code.', 'salon-booking-system'); ?></span>
				<span class="sln_discount_type sln_discount_type--<?php echo esc_attr($auto); ?><?php echo $type === $auto ? '' : ' hide'; ?>"><?php esc_html_e('Given without a code when the booking meets the rules under “When it applies”.', 'salon-booking-system'); ?></span>
				<?php /* translators: %s: name the option had in older versions */ ?>
				<span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%s”.', 'salon-booking-system'), __('This is a', 'salon-booking-system'))); ?></span>
			</p>
		</div>

		<div class="sbs-fields">
			<?php
			$code = $discount->getCouponCode();
			$code = !empty($code) ? $code : $discount::generateCouponCode();
			?>
			<div class="sbs-field sbs-field--mid sln_discount_type sln_discount_type--<?php echo esc_attr($coupon); ?><?php echo $type === $coupon ? '' : ' hide'; ?>">
				<label for="<?php echo esc_attr($name('code')); ?>"><?php esc_html_e('Coupon code', 'salon-booking-system'); ?></label>
				<div class="sbs-discount__code">
					<input type="text" name="<?php echo esc_attr($name('code')); ?>" id="<?php echo esc_attr($name('code')); ?>" value="<?php echo esc_attr($code); ?>" class="sln-input sln-input--text" aria-describedby="sbs-discount-code-help">
					<button type="button" class="sbs-discount__copy" data-copy="<?php echo esc_attr($name('code')); ?>"><?php esc_html_e('Copy', 'salon-booking-system'); ?></button>
				</div>
				<?php $form::help(__('Customers type it at checkout.', 'salon-booking-system'), __('Code to be used', 'salon-booking-system'), 'sbs-discount-code-help'); ?>
			</div>
			<div class="sbs-field sbs-field--mid">
				<label for="<?php echo esc_attr($name('amount')); ?>"><?php esc_html_e('Discount', 'salon-booking-system'); ?></label>
				<div class="sbs-discount__amount">
					<input type="text" inputmode="decimal" name="<?php echo esc_attr($name('amount')); ?>" id="<?php echo esc_attr($name('amount')); ?>" value="<?php echo esc_attr($discount->getAmount()); ?>" class="sln-input sln-input--text" aria-describedby="sbs-discount-amount-help">
					<div class="sbs-segmented" role="radiogroup" aria-label="<?php esc_attr_e('Unit', 'salon-booking-system'); ?>">
						<?php
						$units = array(
							'fixed' => $settings->getCurrency() . ' (' . $settings->getCurrencySymbol() . ')',
							'percentage' => __('%', 'salon-booking-system'),
						);
						foreach ($units as $k => $title): ?>
							<label class="sbs-segmented__option">
								<input type="radio" class="screen-reader-text" name="<?php echo esc_attr($name('amount_type')); ?>" id="<?php echo esc_attr($name('amount_type') . '_' . $k); ?>" value="<?php echo esc_attr($k); ?>"<?php checked($k === $amountType); ?>>
								<?php echo esc_html(html_entity_decode($title)); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
				<p class="sbs-set__help" id="sbs-discount-amount-help"><?php esc_html_e('Taken off the booking total.', 'salon-booking-system'); ?>
					<?php /* translators: 1, 2: names the options had in older versions */ ?>
					<span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%1$s” and “%2$s”.', 'salon-booking-system'), __('Amount', 'salon-booking-system'), __('Type', 'salon-booking-system'))); ?></span></p>
			</div>
		</div>
	<?php $form::close(); ?>

	<?php $form::open('when', __('When it applies', 'salon-booking-system')); ?>
		<div class="sbs-fields">
			<div class="sbs-field">
				<label for="<?php echo esc_attr(SLN_Form::makeID($name('from'))); ?>"><?php esc_html_e('Valid from', 'salon-booking-system'); ?></label>
				<div class="sln_datepicker"><?php SLN_Form::fieldJSDate($name('from'), $discount->getStartsAt()); ?></div>
			</div>
			<div class="sbs-field">
				<label for="<?php echo esc_attr(SLN_Form::makeID($name('to'))); ?>"><?php esc_html_e('Until', 'salon-booking-system'); ?></label>
				<div class="sln_datepicker"><?php SLN_Form::fieldJSDate($name('to'), $discount->getEndsAt()); ?></div>
			</div>
		</div>
		<?php $form::help(__('Both days included.', 'salon-booking-system'), __('To', 'salon-booking-system')); ?>

		<div class="sbs-sub sln_discount_type sln_discount_type--<?php echo esc_attr($auto); ?><?php echo $type === $auto ? '' : ' hide'; ?>">
			<h3 class="sbs-sub__title"><?php esc_html_e('Applies automatically when', 'salon-booking-system'); ?></h3>
			<?php $form::help(__('Every rule must be true.', 'salon-booking-system'), __('Automatic discount settings', 'salon-booking-system')); ?>
			<div id="sln_discount_rules" class="sbs-drules">
				<?php
				$rules = $discount->getDiscountRules();
				$rules['__new_discount_rule__'] = array(
					'mode' => 'bookings',
					'bookings_number' => '',
					'amount_number' => '',
					'score_number' => '',
					'daterange_from' => '',
					'daterange_to' => '',
					'weekdays' => array(),
				);
				$modes = array(
					'bookings' => __('Bookings by the customer', 'salon-booking-system'),
					'amount' => __('Total spent by the customer', 'salon-booking-system'),
					'score' => __('Customer score points', 'salon-booking-system'),
					'daterange' => __('Date period', 'salon-booking-system'),
					'weekdays' => __('Days of the week', 'salon-booking-system'),
				);
				foreach ($rules as $i => $rule):
					$rule += array('mode' => 'bookings', 'bookings_number' => '', 'amount_number' => '', 'score_number' => '', 'daterange_from' => '', 'daterange_to' => '', 'weekdays' => array());
					$field = function ($key) use ($name, $i) {
						return $name("rules[$i][$key]");
					};
					$id = function ($key) use ($field) {
						return SLN_Form::makeID($field($key));
					};
					// "hide" first: admin-discount.js shows a new rule by removing the first one.
					?>
					<div class="sln_discount_rule <?php echo $i === '__new_discount_rule__' ? 'hide ' : ''; ?>sbs-drule" data-rule-id="<?php echo esc_attr($i); ?>">
						<div class="sbs-field sbs-drule__mode">
							<label for="<?php echo esc_attr($id('mode')); ?>"><?php esc_html_e('Rule', 'salon-booking-system'); ?></label>
							<?php SLN_Form::fieldSelect($field('mode'), $modes, $rule['mode'], array('attrs' => array('data-type' => 'discount-rule-mode')), true); ?>
						</div>
						<div class="sln_discount_rule_mode_details sln_discount_rule_mode_details--bookings sbs-field <?php echo $rule['mode'] === 'bookings' ? '' : 'hide'; ?>">
							<label for="<?php echo esc_attr($id('bookings_number')); ?>"><?php esc_html_e('At least this many bookings', 'salon-booking-system'); ?></label>
							<?php SLN_Form::fieldText($field('bookings_number'), $rule['bookings_number']); ?>
						</div>
						<div class="sln_discount_rule_mode_details sln_discount_rule_mode_details--amount sbs-field <?php echo $rule['mode'] === 'amount' ? '' : 'hide'; ?>">
							<label for="<?php echo esc_attr($id('amount_number')); ?>"><?php
								/* translators: %s: currency symbol */
								echo esc_html(sprintf(__('At least this much spent (%s)', 'salon-booking-system'), html_entity_decode($settings->getCurrencySymbol())));
							?></label>
							<?php SLN_Form::fieldText($field('amount_number'), $rule['amount_number']); ?>
						</div>
						<div class="sln_discount_rule_mode_details sln_discount_rule_mode_details--score sbs-field <?php echo $rule['mode'] === 'score' ? '' : 'hide'; ?>">
							<label for="<?php echo esc_attr($id('score_number')); ?>"><?php esc_html_e('At least this many points', 'salon-booking-system'); ?></label>
							<?php SLN_Form::fieldText($field('score_number'), $rule['score_number']); ?>
						</div>
						<div class="sln_discount_rule_mode_details sln_discount_rule_mode_details--daterange sbs-drule__dates <?php echo $rule['mode'] === 'daterange' ? '' : 'hide'; ?>">
							<div class="sbs-field">
								<label for="<?php echo esc_attr($id('daterange_from')); ?>"><?php esc_html_e('From', 'salon-booking-system'); ?></label>
								<div class="sln_datepicker"><?php SLN_Form::fieldJSDate($field('daterange_from'), new SLN_DateTime($rule['daterange_from'])); ?></div>
							</div>
							<div class="sbs-field">
								<label for="<?php echo esc_attr($id('daterange_to')); ?>"><?php esc_html_e('Until', 'salon-booking-system'); ?></label>
								<div class="sln_datepicker"><?php SLN_Form::fieldJSDate($field('daterange_to'), new SLN_DateTime($rule['daterange_to'])); ?></div>
							</div>
						</div>
						<div class="sln_discount_rule_mode_details sln_discount_rule_mode_details--weekdays sbs-field sbs-field--mid sln-select <?php echo $rule['mode'] === 'weekdays' ? '' : 'hide'; ?>">
							<label for="<?php echo esc_attr(SLN_Form::makeID($name("rules[$i][weekdays][]"))); ?>"><?php esc_html_e('Days', 'salon-booking-system'); ?></label>
							<?php SLN_Form::fieldSelect($name("rules[$i][weekdays][]"), SLN_Enum_DaysOfWeek::toArray(), $rule['weekdays'], array('attrs' => array('multiple' => true, 'data-containerCssClass' => 'sln-select-wrapper-no-search')), true); ?>
						</div>
						<button type="button" class="sbs-drule__remove" data-action="remove-discount-rule" aria-label="<?php esc_attr_e('Remove rule', 'salon-booking-system'); ?>" title="<?php esc_attr_e('Remove rule', 'salon-booking-system'); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
						</button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="sbs-drules__add" data-action="add-discount-rule"><?php esc_html_e('Add rule', 'salon-booking-system'); ?></button>
		</div>
		<?php do_action('sln.template.discount_advanced.metabox', $discount); ?>
	<?php $form::close(); ?>

	<?php $form::open('limits', __('Limits', 'salon-booking-system')); ?>
		<div class="sbs-fields">
			<div class="sbs-field">
				<label for="<?php echo esc_attr($name('usages_limit_total')); ?>"><?php esc_html_e('Total uses', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldText($name('usages_limit_total'), $discount->getTotalUsagesLimit()); ?>
			</div>
			<div class="sbs-field">
				<label for="<?php echo esc_attr($name('usages_limit')); ?>"><?php esc_html_e('Uses per customer', 'salon-booking-system'); ?></label>
				<?php SLN_Form::fieldText($name('usages_limit'), $discount->getUsagesLimit()); ?>
			</div>
		</div>
		<p class="sbs-set__help"><?php esc_html_e('Empty means no limit.', 'salon-booking-system'); ?>
			<?php /* translators: 1, 2: names the options had in older versions */ ?>
			<span class="sbs-set__was"><?php echo esc_html(sprintf(__('Was “%1$s” and “%2$s”.', 'salon-booking-system'), __('Maximum uses limit', 'salon-booking-system'), __('Per single user limit', 'salon-booking-system'))); ?></span></p>

		<div class="sbs-sub">
			<h3 class="sbs-sub__title" id="sbs-discount-services-title"><?php esc_html_e('Services', 'salon-booking-system'); ?></h3>
			<?php $form::help(__('Select none to use it on every service, also the ones you add later.', 'salon-booking-system'), __('Limit this discount to the following services', 'salon-booking-system')); ?>
			<?php
			/** @var SLN_Wrapper_Service[] $services */
			$services = $plugin->getRepository(SLN_Plugin::POST_TYPE_SERVICE)->getAll();
			$chosen = array_map('strval', (array) $discount->getMeta('services'));
			$isChosen = function ($service) use ($chosen) {
				return in_array((string) $service->getId(), $chosen, true);
			};
			// The field the form sends; the list below changes it.
			?>
			<select multiple name="<?php echo esc_attr($name('services[]')); ?>" id="<?php echo esc_attr($name('services')); ?>" hidden tabindex="-1" aria-hidden="true">
				<?php foreach ($services as $service): ?>
					<option value="<?php echo esc_attr($service->getId()); ?>"<?php selected($isChosen($service)); ?>><?php echo esc_html($service->getName()); ?></option>
				<?php endforeach; ?>
			</select>
			<?php $form::pickServices($name('services'), 'sbs-discount-services-title', $services, function ($service) {
				return $service->getId();
			}, $isChosen, array('none' => __('None selected: it applies to every service.', 'salon-booking-system'))); ?>
		</div>

		<?php if ($withAssistants): ?>
			<div class="sbs-field sbs-field--wide sln-select">
				<label for="<?php echo esc_attr(SLN_Form::makeID($name('attendants[]'))); ?>"><?php esc_html_e('Assistants', 'salon-booking-system'); ?></label>
				<?php
				$items = array();
				foreach ($plugin->getRepository(SLN_Plugin::POST_TYPE_ATTENDANT)->getAll() as $attendant) {
					$items[$attendant->getId()] = $attendant->getName();
				}
				SLN_Form::fieldSelect($name('attendants[]'), $items, (array) $discount->getMeta('attendants'), array('attrs' => array('multiple' => true, 'data-containerCssClass' => 'sln-select-wrapper-no-search')), true);
				$form::help(__('Select none to use it with every assistant.', 'salon-booking-system'), __('Limit this discount to the assistants', 'salon-booking-system'));
				?>
			</div>
		<?php endif; ?>

		<?php if ($isShopEnabled): ?>
			<div class="sbs-field sbs-field--wide sln-select">
				<label for="<?php echo esc_attr(SLN_Form::makeID($name('shops[]'))); ?>"><?php esc_html_e('Shops', 'salon-booking-system'); ?></label>
				<?php
				$items = array();
				foreach ($plugin->getRepository(SLN_Plugin::POST_TYPE_SHOP)->getAll() as $shop) {
					$items[$shop->getId()] = $shop->getTitle();
				}
				SLN_Form::fieldSelect($name('shops[]'), $items, (array) $discount->getMeta('shops'), array('attrs' => array('multiple' => true, 'data-containerCssClass' => 'sln-select-wrapper-no-search')), true);
				$form::help(__('Select none to use it in every shop.', 'salon-booking-system'), __('Limit this discount to the following shops', 'salon-booking-system'));
				?>
			</div>
		<?php endif; ?>
	<?php $form::close(); ?>

	<?php $form::open('exclusions', __('Exclusions', 'salon-booking-system')); ?>
		<?php
		$form::help(__('The discount is not given for bookings on these days or hours.', 'salon-booking-system'), __('Exclusion rules', 'salon-booking-system'));
		// Same fields as the classic rules, drawn by the availability rule editor.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
		echo $plugin->loadView('metabox/_discount_exclusion_rules_v2', compact('discount', 'postType', 'helper'));
		?>
	<?php $form::close(); ?>

	<?php $form::open('visibility', __('Visibility and e-mails', 'salon-booking-system')); ?>
		<?php
		$form::toggle(array(
			'name' => $name('hide_from_account'),
			'on' => $discount->getMeta('hide_from_account'),
			'reverse' => true,
			'label' => __('Show in Booking My Account', 'salon-booking-system'),
			'help' => __('Customers see this offer on their account page.', 'salon-booking-system'),
			'was' => __('Hide from Booking My Account', 'salon-booking-system'),
		));
		$form::toggle(array(
			'name' => $name('email_notify'),
			'on' => $discount->getMeta('email_notify'),
			'label' => __('Add to booking e-mails as a special offer', 'salon-booking-system'),
			'help' => __('Shown in the booking e-mails customers receive.', 'salon-booking-system'),
			'was' => __('Notify this discout by email', 'salon-booking-system'),
		));
		do_action('sln.template.discount_details.metabox', $discount);
		?>
	<?php $form::close(); ?>

	<?php if ($isEdit): ?>
		<?php $form::open('history', __('Usage history', 'salon-booking-system')); ?>
			<div class="sbs-discount__history">
				<?php
				global $post;
				$_post = $post;
				$table = new SLB_Discount_Admin_DiscountsHistoryList();
				$table->prepare_items();
				$table->display();
				$post = $_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back after the list, as the classic box does
				?>
			</div>
			<?php
			$form::help(__('Bookings that used this discount.', 'salon-booking-system'), __('Discount usage history', 'salon-booking-system'));
			do_action('sln.template.discount_history.metabox', $discount);
			?>
		<?php $form::close(); ?>
	<?php endif; ?>
</div>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
echo $plugin->loadView('admin/settings/_save_bar', array());
?>
