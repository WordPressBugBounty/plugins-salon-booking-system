<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.WP.I18n.NonSingularStringLiteralText
/**
 * Admin UI v2: customer page. The form sends the same fields as _customer.php.
 *
 * @var SLN_Plugin           $plugin
 * @var SLN_Wrapper_Customer $customer
 * @var string               $new_link
 * @var WP_Error|null        $error
 * @var array                $posted what was typed, after an error
 * @var string[]             $hidden fields kept from this user
 */
$sln_is_new = $customer->isEmpty();
$sln_id     = (int) $customer->getId();
$sln_failed = is_wp_error($error);
$sln_typed  = function ($key, $saved) use ($posted) {
	return isset($posted[$key]) ? $posted[$key] : $saved;
};
$sln_name    = $sln_is_new ? '' : trim((string) $customer->getName());
$sln_title   = $sln_is_new ? __('New customer', 'salon-booking-system') : ($sln_name !== '' ? $sln_name : __('No name', 'salon-booking-system'));
$sln_email   = $sln_is_new || in_array('_sln_email', $hidden, true) ? '' : (string) get_userdata($sln_id)->user_email;
$sln_phone   = $sln_is_new || in_array('_sln_phone', $hidden, true) ? '' : trim((string) get_user_meta($sln_id, '_sln_phone', true));
if ($sln_phone !== '' && strpos($sln_phone, '+') !== 0) {
	$sln_phone = trim(get_user_meta($sln_id, '_sln_sms_prefix', true) . ' ' . $sln_phone);
}
$sln_format  = $plugin->format();
$sln_profile = $sln_is_new ? null : new SLN_Admin_Customers_Profile($plugin, $customer);
$sln_type    = get_post_type_object(SLN_Plugin::POST_TYPE_BOOKING);

// Back to the list as it was left: same search, filter and page.
$sln_list    = admin_url('admin.php?page=' . SLN_Admin_Customers::PAGE);
$sln_referer = wp_get_referer();
if ($sln_referer && strpos($sln_referer, 'page=' . SLN_Admin_Customers::PAGE) !== false && !preg_match('/[?&]id=/', $sln_referer)) {
	$sln_list = $sln_referer;
}
?>
<div class="wrap sln-bootstrap sbs-customer" id="sln-salon--admin">
	<a class="sbs-customer__back" href="<?php echo esc_url($sln_list); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg><?php esc_html_e('All customers', 'salon-booking-system'); ?></a>
	<hr class="wp-header-end">

	<?php if ($sln_failed) : ?>
		<div class="notice notice-error" role="alert"><?php foreach ($error->get_error_messages() as $sln_message) : ?>
			<p><?php echo wp_kses_post($sln_message); ?></p>
		<?php endforeach; ?><p><?php esc_html_e('Nothing was saved. What you typed is still here.', 'salon-booking-system'); ?></p></div>
	<?php elseif (!empty($_GET['updated'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e('Customer saved.', 'salon-booking-system'); ?></p></div>
	<?php endif; ?>

	<header class="sbs-customer__head">
		<div class="sbs-customer__who">
			<?php
			if (!$sln_is_new) {
				echo SLN_Admin_BookingsOverview::avatar($sln_name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in avatar()
			}
			?>
			<div class="sbs-customer__id">
				<h1><?php echo esc_html($sln_title); ?></h1>
				<?php if ($sln_profile) : $sln_habit = $sln_profile->habit(); ?>
					<p><?php
						/* translators: %s: month and year */
						echo esc_html(sprintf(__('Customer since %s', 'salon-booking-system'), $sln_profile->since()));
						if ($sln_habit !== '') {
							/* translators: %s: week day and time */
							echo ' · ' . esc_html(sprintf(__('Usually %s', 'salon-booking-system'), $sln_habit));
						}
					?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php if (!$sln_is_new) : ?>
			<div class="sbs-customer__actions">
				<?php if ($sln_phone !== '') : ?>
					<a class="sbs-customer__btn" href="<?php echo esc_url('tel:' . preg_replace('/[^\d+]+/', '', $sln_phone), array('tel')); ?>" title="<?php echo esc_attr($sln_phone); ?>"><?php esc_html_e('Call', 'salon-booking-system'); ?></a>
				<?php endif; ?>
				<?php if ($sln_email !== '') : ?>
					<a class="sbs-customer__btn" href="<?php echo esc_url('mailto:' . $sln_email); ?>" title="<?php echo esc_attr($sln_email); ?>"><?php esc_html_e('Email', 'salon-booking-system'); ?></a>
				<?php endif; ?>
				<?php if ($sln_type && current_user_can($sln_type->cap->create_posts)) : ?>
					<a class="sbs-customer__btn is-main" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . SLN_Plugin::POST_TYPE_BOOKING . '&customer=' . $sln_id)); ?>"><?php esc_html_e('New booking', 'salon-booking-system'); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</header>

	<?php if ($sln_profile) :
		$sln_next  = $sln_profile->next();
		$sln_count = $sln_profile->count();
		list($sln_missed, $sln_due) = $sln_profile->noShows();
		?>
		<dl class="sbs-customer__figures">
			<div>
				<dt><?php esc_html_e('Next booking', 'salon-booking-system'); ?></dt>
				<?php if ($sln_next) : ?>
					<dd><a href="<?php echo esc_url((string) get_edit_post_link($sln_next['post']->ID, 'raw')); ?>"><?php echo esc_html($sln_format->date(substr($sln_next['start'], 0, 10))); ?></a></dd>
					<dd class="sbs-customer__sub"><?php echo esc_html($sln_format->time(substr($sln_next['start'], 11, 5))); ?></dd>
				<?php else : ?>
					<dd class="is-empty"><?php esc_html_e('None', 'salon-booking-system'); ?></dd>
				<?php endif; ?>
			</div>
			<div>
				<dt><?php esc_html_e('Bookings', 'salon-booking-system'); ?></dt>
				<dd><?php echo esc_html(number_format_i18n($sln_count)); ?></dd>
				<?php if ($sln_count) : ?>
					<dd class="sbs-customer__sub"><?php
						/* translators: %s: average number, or "less than 1" */
						echo esc_html(sprintf(__('%s a month', 'salon-booking-system'), SLN_Admin_Customers_Profile::average($customer->getCountOfReservations(MONTH_IN_SECONDS))));
					?></dd>
				<?php endif; ?>
			</div>
			<div>
				<dt><?php esc_html_e('Spent', 'salon-booking-system'); ?></dt>
				<dd><?php echo wp_kses_post($sln_format->money($sln_profile->spent(), false)); ?></dd>
				<?php if ($sln_count) : ?>
					<dd class="sbs-customer__sub"><?php
						/* translators: %s: amount of money */
						echo wp_kses_post(sprintf(__('%s per booking', 'salon-booking-system'), $sln_format->money($sln_profile->spent() / $sln_count, false)));
					?></dd>
				<?php endif; ?>
			</div>
			<div<?php echo $sln_missed ? ' class="is-bad"' : ''; ?>>
				<dt><?php esc_html_e('No-shows', 'salon-booking-system'); ?></dt>
				<dd><?php echo esc_html(number_format_i18n($sln_missed)); ?></dd>
				<?php if ($sln_due) : ?>
					<dd class="sbs-customer__sub"><?php
						/* translators: %s: number of past bookings */
						echo esc_html(sprintf(_n('out of %s past booking', 'out of %s past bookings', $sln_due, 'salon-booking-system'), number_format_i18n($sln_due)));
					?></dd>
				<?php endif; ?>
			</div>
			<?php if ($plugin->getSettings()->get('enable_customer_fidelity_score')) : ?>
				<div>
					<dt><?php esc_html_e('Fidelity score', 'salon-booking-system'); ?></dt>
					<dd><?php echo esc_html(number_format_i18n((float) $customer->getFidelityScore())); ?></dd>
				</div>
			<?php endif; ?>
		</dl>
	<?php endif; ?>

	<form method="post" id="sln-customer-form" class="sbs-customer__grid<?php echo $sln_is_new ? ' is-new' : ''; ?>"<?php echo $sln_failed ? ' data-unsaved' : ''; ?> data-i18n="<?php echo esc_attr(wp_json_encode(array(
		/* translators: %d: number of changes */
		'changesOne' => __('%d unsaved change', 'salon-booking-system'),
		/* translators: %d: number of changes */
		'changesMany' => __('%d unsaved changes', 'salon-booking-system'),
		'leave' => __('You have unsaved changes. Leave this page?', 'salon-booking-system'),
	))); ?>">
		<input type="hidden" name="id" id="id" value="<?php echo esc_attr($sln_id); ?>">
		<?php wp_nonce_field('sln_update_user_' . $sln_id); ?>

		<section class="sbs-customer__card sbs-customer__notes" aria-labelledby="customer-notes">
			<h2 id="customer-notes"><?php esc_html_e('Notes', 'salon-booking-system'); ?></h2>
			<?php foreach (array(
				'_sln_personal_note' => array(
					__('Personal note', 'salon-booking-system'),
					__('Preferences, allergies, habits. Your team sees it in each booking and can change it in the app. Customers don’t see it.', 'salon-booking-system'),
				),
				'_sln_administration_note' => array(
					__('Administration note', 'salon-booking-system'),
					__('Your team sees it in each booking, but can change it only here. It isn’t in the app. Customers don’t see it.', 'salon-booking-system'),
				),
			) as $sln_key => $sln_note) : ?>
				<div class="sbs-field">
					<label for="_sln_customer<?php echo esc_attr($sln_key); ?>"><?php echo esc_html($sln_note[0]); ?></label>
					<textarea name="sln_customer_meta[<?php echo esc_attr($sln_key); ?>]" id="_sln_customer<?php echo esc_attr($sln_key); ?>" rows="4" aria-describedby="_sln_customer<?php echo esc_attr($sln_key); ?>_help"><?php echo esc_textarea($sln_typed($sln_key, $customer->get($sln_key))); ?></textarea>
					<p class="sbs-set__help" id="_sln_customer<?php echo esc_attr($sln_key); ?>_help"><?php echo esc_html($sln_note[1]); ?></p>
				</div>
			<?php endforeach; ?>
		</section>

		<?php if ($sln_profile) : $sln_page = $sln_profile->page(); ?>
			<section class="sbs-customer__card sbs-customer__bookings" id="customer-bookings" aria-labelledby="customer-bookings-title">
				<h2 id="customer-bookings-title"><?php esc_html_e('Bookings', 'salon-booking-system'); ?></h2>
				<nav class="sbs-customer__filters" aria-label="<?php esc_attr_e('Filter bookings', 'salon-booking-system'); ?>">
					<?php foreach ($sln_profile->filters() as $sln_filter) : ?>
						<a href="<?php echo esc_url($sln_filter['url']); ?>"<?php echo $sln_filter['key'] === $sln_profile->filter() ? ' class="is-current" aria-current="page"' : ''; ?>><?php echo esc_html($sln_filter['label']); ?> <span><?php echo esc_html(number_format_i18n($sln_filter['count'])); ?></span></a>
					<?php endforeach; ?>
				</nav>
				<?php if (!$sln_page['rows']) : ?>
					<p class="sbs-customer__none"><?php
						if ($sln_profile->filter() === 'noshow') {
							esc_html_e('No missed bookings.', 'salon-booking-system');
						} elseif ($sln_profile->filter() === 'upcoming') {
							esc_html_e('Nothing booked from now on.', 'salon-booking-system');
						} else {
							esc_html_e('No bookings yet.', 'salon-booking-system');
						}
					?></p>
				<?php else : ?>
					<table class="sbs-customer__table">
						<thead class="screen-reader-text"><tr>
							<th scope="col"><?php esc_html_e('Booking', 'salon-booking-system'); ?></th>
							<th scope="col"><?php esc_html_e('Status', 'salon-booking-system'); ?></th>
							<th scope="col"><?php esc_html_e('Price', 'salon-booking-system'); ?></th>
						</tr></thead>
						<?php // The SOAP Notes popup looks for #the-list, .row-actions and the date by this data-colname. ?>
						<tbody id="the-list">
							<?php foreach ($sln_page['rows'] as $sln_row) : ?>
								<tr>
									<td>
										<?php if ($sln_row['url']) : ?>
											<a class="sbs-customer__date" data-colname="Booking Date" href="<?php echo esc_url($sln_row['url']); ?>"><?php echo esc_html($sln_row['date']); ?></a>
										<?php else : ?>
											<span class="sbs-customer__date" data-colname="Booking Date"><?php echo esc_html($sln_row['date']); ?></span>
										<?php endif; ?>
										<span class="sbs-customer__what"><?php echo esc_html(implode(' · ', array_filter(array_merge(array($sln_row['services'], $sln_row['assistant']), $sln_row['details'])))); ?></span>
										<?php if ($sln_row['missed']) : ?>
											<span class="sbs-customer__missed"><?php echo esc_html($sln_row['missed']); ?></span>
										<?php endif; ?>
										<?php if ($sln_row['rating'] || $sln_row['review']) : ?>
											<span class="sbs-customer__review">
												<?php if ($sln_row['rating']) : ?>
													<span role="img" aria-label="<?php
														/* translators: %d: stars from 1 to 5 */
														echo esc_attr(sprintf(__('%d out of 5 stars', 'salon-booking-system'), $sln_row['rating']));
													?>"><?php echo esc_html(str_repeat('★', $sln_row['rating']) . str_repeat('☆', 5 - $sln_row['rating'])); ?></span>
												<?php endif; ?>
												<?php if ($sln_row['review']) : ?>
													<a href="<?php echo esc_url(admin_url('edit-comments.php?p=' . $sln_row['id'] . '#salon-review')); ?>"><?php echo esc_html(wp_html_excerpt($sln_row['review'], 140, '…')); ?></a>
												<?php endif; ?>
											</span>
										<?php endif; ?>
										<span class="row-actions"><?php foreach ($sln_row['actions'] as $sln_key => $sln_action) : ?>
											<span class="<?php echo esc_attr($sln_key); ?>"><?php echo wp_kses_post($sln_action); ?></span>
										<?php endforeach; ?></span>
									</td>
									<td><?php echo $sln_row['missed'] ? '<span class="sbs-badge sbs-badge--error">' . esc_html__('No-show', 'salon-booking-system') . '</span>' : $sln_row['badge']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge() ?></td>
									<td class="sbs-customer__price"><?php echo wp_kses_post($sln_row['price']); ?><?php if ($sln_row['deposit']) : ?><span><?php
										/* translators: %s: amount of money */
										echo wp_kses_post(sprintf(__('%s deposit', 'salon-booking-system'), $sln_row['deposit']));
									?></span><?php endif; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ($sln_page['pages'] > 1) : ?>
						<nav class="sbs-customer__pages" aria-label="<?php esc_attr_e('Pages of bookings', 'salon-booking-system'); ?>">
							<?php if ($sln_page['page'] > 1) : ?>
								<a href="<?php echo esc_url($sln_page['url']($sln_page['page'] - 1)); ?>"><?php esc_html_e('Previous', 'salon-booking-system'); ?></a>
							<?php endif; ?>
							<span><?php
								/* translators: 1: page shown, 2: number of pages */
								echo esc_html(sprintf(__('Page %1$s of %2$s', 'salon-booking-system'), number_format_i18n($sln_page['page']), number_format_i18n($sln_page['pages'])));
							?></span>
							<?php if ($sln_page['page'] < $sln_page['pages']) : ?>
								<a href="<?php echo esc_url($sln_page['url']($sln_page['page'] + 1)); ?>"><?php esc_html_e('Next', 'salon-booking-system'); ?></a>
							<?php endif; ?>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ($sln_count) :
					$sln_days  = (array) ($customer->getFavouriteWeekDays() ?: array());
					$sln_times = (array) ($customer->getFavouriteTimes() ?: array());
					$sln_money = function ($period) use ($customer, $sln_format) {
						return $sln_format->money($customer->getAmountOfReservations($period), false);
					};
					?>
					<details class="sbs-customer__more">
						<summary><?php esc_html_e('More figures', 'salon-booking-system'); ?></summary>
						<dl>
							<div><dt><?php esc_html_e('Each month', 'salon-booking-system'); ?></dt><dd><?php echo esc_html(SLN_Admin_Customers_Profile::average($customer->getCountOfReservations(MONTH_IN_SECONDS))); ?> · <?php echo wp_kses_post($sln_money(MONTH_IN_SECONDS)); ?></dd></div>
							<div><dt><?php esc_html_e('Each week', 'salon-booking-system'); ?></dt><dd><?php echo esc_html(SLN_Admin_Customers_Profile::average($customer->getCountOfReservations(WEEK_IN_SECONDS))); ?> · <?php echo wp_kses_post($sln_money(WEEK_IN_SECONDS)); ?></dd></div>
							<div><dt><?php esc_html_e('Services per booking', 'salon-booking-system'); ?></dt><dd><?php echo esc_html($customer->getAverageCountOfServices()); ?></dd></div>
							<div><dt><?php esc_html_e('Favourite week days', 'salon-booking-system'); ?></dt><dd><?php echo esc_html(implode(', ', array_map(array('SLN_Enum_DaysOfWeek', 'getLabel'), $sln_days))); ?></dd></div>
							<div><dt><?php esc_html_e('Favourite time', 'salon-booking-system'); ?></dt><dd><?php echo esc_html(implode(', ', $sln_times)); ?></dd></div>
						</dl>
					</details>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<section class="sbs-customer__card sbs-customer__details" aria-labelledby="customer-details">
			<h2 id="customer-details"><?php esc_html_e('Contact details', 'salon-booking-system'); ?></h2>
			<div class="sbs-customer__fields">
				<?php
				$sln_fields = SLN_Enum_CheckoutFields::forCustomer()->appendSmsPrefix();
				foreach ($sln_fields as $sln_key => $sln_field) {
					if ($sln_key === 'sms_prefix' || $sln_field['type'] === 'html') {
						continue;
					}
					echo $plugin->loadView('admin/_customer_field_v2', array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
						'key'      => $sln_key,
						'field'    => $sln_field,
						'value'    => $sln_typed('_sln_' . $sln_key, $sln_field->getValue($sln_id)),
						'customer' => $customer,
						'hidden'   => in_array('_sln_' . $sln_key, $hidden, true),
					));
				}
				if ($sln_fields->getField('sms_prefix') && !in_array('_sln_sms_prefix', $hidden, true)) {
					$sln_prefix = $sln_typed('_sln_sms_prefix', $sln_fields->getField('sms_prefix')->getValue($sln_id));
					SLN_Form::fieldText('sln_customer_meta[_sln_sms_prefix]', $sln_prefix ?: $plugin->getSettings()->get('sms_prefix'), array('type' => 'hidden'));
				}
				?>
			</div>
			<?php do_action('sln.template.customer.metabox', $customer, $posted); ?>
			<button type="submit" name="save" value="1" class="sbs-customer__btn is-main sbs-customer__save"><?php echo $sln_is_new ? esc_html__('Add customer', 'salon-booking-system') : esc_html__('Save changes', 'salon-booking-system'); ?></button>
		</section>
	</form>

	<?php
	echo $plugin->loadView('admin/settings/_save_bar'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
	echo $plugin->loadView('admin/_customer_soap_modal'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the view
	?>
</div>
