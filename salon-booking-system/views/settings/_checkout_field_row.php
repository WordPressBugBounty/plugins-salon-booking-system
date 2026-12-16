<?php
/**
 * One field of _checkout_fields.php.
 *
 * @var string            $key
 * @var SLN_CheckoutField $field
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$sln_std = $field->isDefault();
$sln_locked = $field->isRequiredByDefault();
$sln_name = 'salon_settings[checkout_fields][' . $key . ']';
$sln_id = SLN_Form::makeID($sln_name);
$sln_label = $sln_std ? $field['label'] : stripcslashes((string) $field['label']);
$sln_files = array_filter((array) $field['file_type']);

// The stored text, as the classic table prints it.
$sln_text = function ($value) {
	return is_array($value) ? implode(',', $value) : (string) $value;
};

$sln_types = array(
	'text' => __('Short text', 'salon-booking-system'),
	'textarea' => __('Long text', 'salon-booking-system'),
	'checkbox' => __('Checkbox', 'salon-booking-system'),
	'select' => __('List of choices', 'salon-booking-system'),
	'file' => __('File upload', 'salon-booking-system'),
	'html' => __('Information text (HTML)', 'salon-booking-system'),
);

/**
 * Switch for a yes/no option. A hidden input keeps the value as it has always
 * been stored: 'reverse' is for options that mean the opposite of their label.
 */
$sln_toggle = function ($flag, $label, $help, $was, $reverse, $why = '') use ($field, $sln_id) {
	$id = $sln_id . '_' . $flag . '_on';
	$on = (bool) $field[$flag];
	?>
	<div class="sbs-set" data-set="<?php echo esc_attr($flag); ?>">
		<div class="sln-switch">
			<input type="checkbox" id="<?php echo esc_attr($id); ?>" value="1" data-flag="<?php echo esc_attr($flag); ?>"<?php echo $reverse ? ' data-reverse' : ''; ?> aria-describedby="<?php echo esc_attr($id); ?>_help"<?php checked($reverse ? !$on : $on); ?><?php disabled($why !== ''); ?>>
			<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
		</div>
		<?php SLN_Admin_EntityForm::help($help, $was, $id . '_help'); ?>
		<?php if ($why !== ''): ?>
			<p class="sbs-set__note sbs-cfield__why"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span><?php echo esc_html($why); ?></span></p>
		<?php endif; ?>
		<p class="sbs-set__note" role="status" data-note="<?php echo esc_attr($flag); ?>" hidden></p>
	</div>
	<?php
};
$sln_is_mail = $key === 'email';
?>
<div class="sbs-cfield" data-key="<?php echo esc_attr($key); ?>"<?php echo $sln_std ? ' data-std' : ''; ?>>
	<?php foreach (array('required', 'hidden', 'customer_profile', 'booking_hidden', 'export_csv') as $sln_flag): ?>
		<input type="hidden" name="<?php echo esc_attr($sln_name . '[' . $sln_flag . ']'); ?>" value="<?php echo $field[$sln_flag] ? '1' : '0'; ?>" data-value="<?php echo esc_attr($sln_flag); ?>">
	<?php endforeach; ?>
	<input type="hidden" name="<?php echo esc_attr($sln_name); ?>[width]" value="<?php echo esc_attr($field['width']); ?>" data-value="width">
	<input type="hidden" name="<?php echo esc_attr($sln_name); ?>[additional]" value="<?php echo esc_attr($sln_text($field['additional'])); ?>">
	<input type="hidden" name="<?php echo esc_attr($sln_name); ?>[file_type]" value="<?php echo esc_attr($sln_text($field['file_type'])); ?>" data-value="file_type">
	<textarea name="<?php echo esc_attr($sln_name); ?>[options]" data-value="options" hidden><?php echo esc_textarea("\n" . $sln_text($field['options'])); ?></textarea>
	<textarea name="<?php echo esc_attr($sln_name); ?>[default_value]" data-value="default_value" hidden><?php echo esc_textarea("\n" . $sln_text($field['default_value'])); ?></textarea>
	<?php if ($sln_std): ?>
		<input type="hidden" name="<?php echo esc_attr($sln_name); ?>[type]" value="<?php echo esc_attr($field['type']); ?>">
	<?php endif; ?>

	<div class="sbs-cfield__head">
		<span class="sbs-cfield__grip" data-grip aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 6v.01M15 6v.01M9 12v.01M15 12v.01M9 18v.01M15 18v.01"/></svg></span>
		<button type="button" class="sbs-cfield__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr($sln_id); ?>_body" data-toggle>
			<span class="sbs-cfield__text">
				<span class="sbs-cfield__name" data-name><?php echo esc_html($sln_label); ?></span>
				<span class="sbs-cfield__summary" data-summary></span>
				<span class="sbs-cfield__tags">
					<span class="sbs-cfield__tag sbs-cfield__tag--new" data-tag="new" hidden><?php esc_html_e('Not saved yet', 'salon-booking-system'); ?></span>
					<span class="sbs-cfield__tag" data-tag="hidden" hidden><?php esc_html_e('Not shown at checkout', 'salon-booking-system'); ?></span>
				</span>
			</span>
			<svg class="sbs-cfield__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
		</button>
		<div class="sln-switch sbs-cfield__required" data-quick>
			<input type="checkbox" id="<?php echo esc_attr($sln_id); ?>_required_quick" value="1" data-flag="required"<?php checked((bool) $field['required']); ?><?php disabled($sln_locked); ?>>
			<label for="<?php echo esc_attr($sln_id); ?>_required_quick"><span aria-hidden="true"><?php esc_html_e('Required', 'salon-booking-system'); ?></span><span class="screen-reader-text" data-quick-label></span></label>
		</div>
	</div>

	<div class="sbs-cfield__body" id="<?php echo esc_attr($sln_id); ?>_body" hidden>
		<div class="sbs-cfield__part">
			<h4 class="sbs-sub__title"><?php esc_html_e('The field', 'salon-booking-system'); ?></h4>
			<div class="sbs-cfield__two">
				<div class="sbs-field">
					<label for="<?php echo esc_attr($sln_id); ?>_label"><?php esc_html_e('Name', 'salon-booking-system'); ?></label>
					<input type="text" id="<?php echo esc_attr($sln_id); ?>_label" name="<?php echo esc_attr($sln_name); ?>[label]" value="<?php echo esc_attr($sln_label); ?>" aria-describedby="<?php echo esc_attr($sln_id); ?>_label_error" data-label>
					<p class="sbs-cfield__error" id="<?php echo esc_attr($sln_id); ?>_label_error" data-label-error hidden><?php esc_html_e('Give the field a name.', 'salon-booking-system'); ?></p>
				</div>
				<div class="sbs-field">
					<label for="<?php echo esc_attr($sln_id); ?>_type"><?php esc_html_e('Type', 'salon-booking-system'); ?></label>
					<select id="<?php echo esc_attr($sln_id); ?>_type"<?php echo $sln_std ? ' disabled' : ' name="' . esc_attr($sln_name) . '[type]"'; ?> data-type>
						<?php foreach ($sln_types as $sln_type => $sln_type_label): ?>
							<option value="<?php echo esc_attr($sln_type); ?>"<?php selected($field['type'], $sln_type); ?>><?php echo esc_html($sln_type_label); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ($sln_std): ?>
						<p class="sbs-set__help"><?php esc_html_e('Standard field: the type can’t change.', 'salon-booking-system'); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<?php if (!$sln_std): ?>
				<div class="sbs-cfield__block" role="group" aria-labelledby="<?php echo esc_attr($sln_id); ?>_choices" data-for-type="select">
					<p class="sbs-cfield__label" id="<?php echo esc_attr($sln_id); ?>_choices"><?php esc_html_e('Choices', 'salon-booking-system'); ?></p>
					<div data-choices></div>
					<button type="button" class="sbs-rule__link sbs-cfield__link" data-add-choice>
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
						<?php esc_html_e('Add a choice', 'salon-booking-system'); ?>
					</button>
				</div>
				<fieldset class="sbs-cfield__block" data-for-type="file">
					<legend class="sbs-cfield__label"><?php esc_html_e('Files customers can upload', 'salon-booking-system'); ?></legend>
					<div class="sbs-cfield__files">
						<?php foreach (array_keys(SLN_Enum_CheckoutFields::$file_type) as $sln_file): ?>
							<span class="sln-checkbox">
								<input type="checkbox" id="<?php echo esc_attr($sln_id . '_file_' . $sln_file); ?>" value="<?php echo esc_attr($sln_file); ?>" data-file<?php checked(in_array($sln_file, $sln_files, true)); ?>>
								<label for="<?php echo esc_attr($sln_id . '_file_' . $sln_file); ?>"><?php echo esc_html(strtoupper($sln_file)); ?></label>
							</span>
						<?php endforeach; ?>
					</div>
					<p class="sbs-set__help"><?php esc_html_e('Select none to accept all common file types.', 'salon-booking-system'); ?></p>
				</fieldset>
				<div class="sbs-field sbs-field--wide sbs-cfield__block" data-for-type="textarea">
					<label for="<?php echo esc_attr($sln_id); ?>_default_textarea"><?php esc_html_e('Already filled in with', 'salon-booking-system'); ?></label>
					<textarea id="<?php echo esc_attr($sln_id); ?>_default_textarea" rows="3" data-default="textarea"></textarea>
					<p class="sbs-set__help"><?php esc_html_e('Optional. Customers can change it.', 'salon-booking-system'); ?></p>
				</div>
				<div class="sbs-field sbs-field--wide sbs-cfield__block" data-for-type="select">
					<label for="<?php echo esc_attr($sln_id); ?>_default_select"><?php esc_html_e('Already chosen', 'salon-booking-system'); ?></label>
					<select id="<?php echo esc_attr($sln_id); ?>_default_select" data-default="select"></select>
				</div>
				<div class="sbs-field sbs-field--wide sbs-cfield__block" data-for-type="html">
					<label for="<?php echo esc_attr($sln_id); ?>_default_html"><?php esc_html_e('Text to show', 'salon-booking-system'); ?></label>
					<textarea id="<?php echo esc_attr($sln_id); ?>_default_html" rows="4" data-default="html"></textarea>
					<p class="sbs-set__help"><?php esc_html_e('Customers read it on the form. They don’t fill in anything. You can use HTML.', 'salon-booking-system'); ?></p>
				</div>
				<div class="sbs-cfield__block" data-for-type="checkbox">
					<div class="sln-switch">
						<input type="checkbox" id="<?php echo esc_attr($sln_id); ?>_default_checkbox" value="1" data-default="checkbox">
						<label for="<?php echo esc_attr($sln_id); ?>_default_checkbox"><?php esc_html_e('Already ticked', 'salon-booking-system'); ?></label>
					</div>
				</div>
			<?php endif; ?>
			<div class="sbs-field sbs-field--wide sbs-cfield__block" data-for-type="text">
				<label for="<?php echo esc_attr($sln_id); ?>_default_text"><?php esc_html_e('Already filled in with', 'salon-booking-system'); ?></label>
				<input type="text" id="<?php echo esc_attr($sln_id); ?>_default_text" data-default="text">
				<p class="sbs-set__help"><?php esc_html_e('Optional. Customers can change it.', 'salon-booking-system'); ?></p>
			</div>

			<div class="sbs-cfield__block" role="group" aria-labelledby="<?php echo esc_attr($sln_id); ?>_width_label">
				<p class="sbs-cfield__label" id="<?php echo esc_attr($sln_id); ?>_width_label"><?php esc_html_e('Width on the form', 'salon-booking-system'); ?></p>
				<div class="sbs-cfield__widths">
					<?php foreach (SLN_Enum_CheckoutFields::$field_widths as $sln_width => $sln_width_label): ?>
						<button type="button" class="sbs-cfield__width" data-width="<?php echo esc_attr($sln_width); ?>" aria-pressed="false"<?php disabled($key === 'address'); ?>><i aria-hidden="true"></i><?php echo esc_html($sln_width_label); ?></button>
					<?php endforeach; ?>
				</div>
				<p class="sbs-set__help"><?php
					echo $key === 'address'
						? esc_html__('The address always takes the full width.', 'salon-booking-system')
						: esc_html__('Used on computers and tablets.', 'salon-booking-system');
				?></p>
			</div>
		</div>

		<div class="sbs-cfield__part">
			<h4 class="sbs-sub__title"><?php esc_html_e('At checkout', 'salon-booking-system'); ?></h4>
			<?php
			$sln_toggle(
				'hidden',
				__('Show at checkout', 'salon-booking-system'),
				$sln_std
					? __('Customers see this field when they book.', 'salon-booking-system')
					: __('Customers see this field when they book. When off, the answer is left out of the booking e-mails too.', 'salon-booking-system'),
				__('Hide on checkout', 'salon-booking-system'),
				true,
				$sln_is_mail ? __('Always shown: the booking is confirmed by e-mail.', 'salon-booking-system') : ($sln_locked ? __('This option can’t change for this field.', 'salon-booking-system') : '')
			);
			$sln_toggle(
				'required',
				__('Required', 'salon-booking-system'),
				$sln_is_mail
					? __('Customers can’t book without it.', 'salon-booking-system')
					: __('Customers can’t book without filling it in. It’s also required on the booking page and in the customer’s profile.', 'salon-booking-system'),
				'',
				false,
				$sln_is_mail ? __('Always required: the booking is confirmed by e-mail.', 'salon-booking-system') : ($sln_locked ? __('This option can’t change for this field.', 'salon-booking-system') : '')
			);
			?>
		</div>

		<div class="sbs-cfield__part" data-answer>
			<h4 class="sbs-sub__title"><?php esc_html_e('Where the answer is used', 'salon-booking-system'); ?></h4>
			<?php
			$sln_toggle(
				'booking_hidden',
				__('Show in bookings', 'salon-booking-system'),
				$sln_std
					? __('You and your staff see it on the booking page.', 'salon-booking-system')
					: __('You and your staff see the answer on the booking page and in the mobile app. It’s also in the booking e-mails.', 'salon-booking-system'),
				__('Hide on booking', 'salon-booking-system'),
				true,
				$sln_locked ? __('Always shown in bookings.', 'salon-booking-system') : ''
			);
			$sln_toggle(
				'customer_profile',
				__('Save to the customer’s profile', 'salon-booking-system'),
				__('Kept for the next bookings. You can change it on the customer’s page, and customers can in My Account.', 'salon-booking-system'),
				__('User profile', 'salon-booking-system'),
				false,
				$sln_std ? __('This option can’t change for standard fields.', 'salon-booking-system') : ''
			);
			$sln_toggle(
				'export_csv',
				__('Include in the bookings export', 'salon-booking-system'),
				__('Adds a column to the CSV file.', 'salon-booking-system'),
				__('Export to CSV', 'salon-booking-system'),
				false
			);
			?>
		</div>

		<div class="sbs-cfield__foot">
			<button type="button" class="sbs-rule__link sbs-cfield__link" data-move="-1"><?php esc_html_e('Move up', 'salon-booking-system'); ?></button>
			<button type="button" class="sbs-rule__link sbs-cfield__link" data-move="1"><?php esc_html_e('Move down', 'salon-booking-system'); ?></button>
			<?php if ($sln_std): ?>
				<p class="sbs-set__help"><?php esc_html_e('Standard fields can’t be deleted.', 'salon-booking-system'); ?></p>
			<?php else: ?>
				<button type="button" class="sbs-rule__link sbs-cfield__link sbs-cfield__delete" data-delete><?php esc_html_e('Delete field', 'salon-booking-system'); ?></button>
			<?php endif; ?>
		</div>
	</div>
</div>
