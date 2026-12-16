<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.WP.I18n.NonSingularStringLiteralText
/**
 * Admin UI v2: one checkout field on the customer page.
 *
 * @var string               $key
 * @var SLN_CheckoutField    $field
 * @var mixed                $value
 * @var SLN_Wrapper_Customer $customer
 * @var bool                 $hidden kept from this user: not even in the page source
 */
$sln_name  = 'sln_customer_meta[_sln_' . $key . ']';
$sln_input = SLN_Form::makeID($sln_name);
$sln_label = __($field['label'], 'salon-booking-system');
$sln_set   = array('required' => $field->isRequired());
$sln_box   = $field['type'] === 'checkbox' && !$hidden;
?>
<div class="sbs-field<?php echo (int) $field['width'] === 12 ? ' is-full' : ''; ?><?php echo $sln_box ? ' is-check' : ''; ?>">
	<?php if ($hidden) : ?>
		<span class="sbs-customer__label"><?php echo esc_html($sln_label); ?></span>
		<p class="sbs-set__help"><?php esc_html_e('Hidden by the salon’s settings. Saving keeps it as it is.', 'salon-booking-system'); ?></p>
	<?php elseif ($field['type'] === 'file') : ?>
		<span class="sbs-customer__label"><?php echo esc_html($sln_label); ?></span>
		<?php
		$sln_dirs  = wp_get_upload_dir();
		$sln_files = $customer->getMeta($field['key']);
		$sln_found = 0;
		foreach (is_array($sln_files) ? $sln_files : array($sln_files) as $sln_file) {
			if (!is_array($sln_file) || empty($sln_file['file'])) {
				continue;
			}
			$sln_file_name = preg_replace('/^[0-9]+_/i', '', $sln_file['file']);
			foreach (array(
				trim(isset($sln_file['subdir']) ? $sln_file['subdir'] : '', '/'),
				'salonbookingsystem/user/' . $customer->getId(),
				'salonbookingsystem/user/0',
			) as $sln_dir) {
				$sln_path = implode('/', array_filter(array($sln_dir, $sln_file['file'])));
				if (file_exists($sln_dirs['basedir'] . '/' . $sln_path)) {
					$sln_found++;
					printf('<a class="sbs-customer__file" href="%1$s" download="%2$s">%3$s</a>', esc_url($sln_dirs['baseurl'] . '/' . $sln_path), esc_attr($sln_file_name), esc_html($sln_file_name));
					break;
				}
			}
		}
		if (!$sln_found) {
			echo '<p class="sbs-set__help">' . esc_html__('No file uploaded.', 'salon-booking-system') . '</p>';
		}
		?>
	<?php elseif ($sln_box) : ?>
		<input type="hidden" value="0" name="<?php echo esc_attr($sln_name); ?>">
		<input type="checkbox" value="1" name="<?php echo esc_attr($sln_name); ?>" id="<?php echo esc_attr($sln_input); ?>"<?php checked((bool) $value); ?><?php echo $sln_set['required'] ? ' required' : ''; ?>>
		<label for="<?php echo esc_attr($sln_input); ?>"><?php echo esc_html($sln_label); ?></label>
	<?php else : ?>
		<label for="<?php echo esc_attr($sln_input); ?>"><?php echo esc_html($sln_label); ?><?php if ($sln_set['required']) : ?> <span class="sbs-customer__req"><?php esc_html_e('(required)', 'salon-booking-system'); ?></span><?php endif; ?></label>
		<?php
		if ($key === 'phone') {
			$sln_set['type'] = 'tel';
		}
		if ($field['type'] === 'select') {
			SLN_Form::fieldSelect($sln_name, $field->getSelectOptions(), $value, $sln_set, true);
		} else {
			call_user_func(array('SLN_Form', 'field' . ucfirst($field['type'])), $sln_name, $value, $sln_set);
		}
		?>
	<?php endif; ?>
</div>
