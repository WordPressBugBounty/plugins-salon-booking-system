<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * @var $plugin SLN_Plugin
 * @var bool $embedded inside a section of its own page (admin UI v2)
 */

$row = null;
$key = 'holiday';
$label = __('Holidays days', 'salon-booking-system');
$block = __(
	'Set one or more rules for your holidays.<br /> Users will not be able to make reservation during these periods',
	'salon-booking-system'
);
if (!is_array($holidays)) {
	$holidays = array();
}
$aiSetupUrl = admin_url('admin.php?page=' . SLN_Admin_AISetup::PAGE);
if (!empty($embedded)): ?>
<div id="sln-holidays_days" class="sbs-sub sbs-holidays sln-booking-holiday-rules">
	<h3 class="sbs-sub__title"><?php echo esc_html($embedded['title']); ?></h3>
	<p class="sbs-sub__help"><?php echo esc_html($embedded['help']); ?>
		<a href="<?php echo esc_url($aiSetupUrl); ?>"><?php esc_html_e('Prefer to describe holidays in chat? Open AI Setup', 'salon-booking-system'); ?></a>
	</p>
	<div>
<?php elseif (SLN_Action_InitScripts::isAdminUiV2()):
	SLN_Admin_SettingsSection::open('sln-holidays_days', $label, __('Days and hours when nobody can book.', 'salon-booking-system'), array('class' => 'sln-booking-holiday-rules sbs-holidays'));
	?>
	<p class="sbs-sub__help"><?php esc_html_e('Add your closing days, or only some hours of a day.', 'salon-booking-system'); ?>
		<a href="<?php echo esc_url($aiSetupUrl); ?>"><?php esc_html_e('Prefer to describe holidays in chat? Open AI Setup', 'salon-booking-system'); ?></a>
	</p>
<?php else: ?>
<div id="sln-holidays_days" class="sln-box sln-box--main sln-booking-holiday-rules sln-box--haspanel">
	<h2 class="sln-box-title sln-box__paneltitle"><?php echo esc_attr($label); ?>
		<span class="block"><?php echo $block ?></span>
		<span class="block" style="margin-top:0.5em;">
			<a href="<?php echo esc_url($aiSetupUrl); ?>">
				<?php esc_html_e('Prefer to describe holidays in chat? Open AI Setup', 'salon-booking-system'); ?>
			</a>
		</span>
	</h2>
	<div class="collapse sln-box__panelcollapse">
<?php endif; ?>
		<div class="row">
			<div class="sln-booking-holiday-rules-wrapper">
			<?php $n = 0;
				foreach ($holidays as $k => $row):
					$n++;
					echo $plugin->loadView(
										'settings/_holiday_row',
										array(
											'prefix' => esc_attr($base) . "[$k]",
											'row' => $row,
											'rulenumber' => esc_attr($n),
										)
					);
				endforeach;
			?>
			</div>
			<div class="col-xs-12 sln-box__actions">
				<button data-collection="addnewholiday"
						class="sln-btn sln-btn--main--tonal sln-btn--big sln-btn--icon sln-icon--file"><?php empty($embedded) && !SLN_Action_InitScripts::isAdminUiV2() ? esc_html_e('Add new','salon-booking-system') : esc_html_e('Add holiday', 'salon-booking-system'); ?>
				</button>
			</div>
			<div data-collection="prototype" data-count="<?php echo count($holidays) ?>">
				<?php echo $plugin->loadView(
											'settings/_holiday_row',
											array(
												'prefix' => $base . "[__new__]",
												'row' => array(),
												'rulenumber' => 'New',
											)
				); ?>
			</div>
		</div>
	</div>
</div>

