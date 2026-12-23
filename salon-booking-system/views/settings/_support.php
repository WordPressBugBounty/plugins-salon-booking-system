<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Support page of the new admin design. Links and options are the ones of the
 * classic design in tab_documentation.php.
 *
 * @var SLN_Admin_SettingTabs_DocumentationTab $this
 */
$guides = array(
	array('https://salonbookingsystem.helpscoutdocs.com/', __('Documentation', 'salon-booking-system'), __('Every feature, step by step.', 'salon-booking-system'), 'docs'),
	array('https://salonbookingsystem.com/category/video-tutorials/', __('Video tutorials', 'salon-booking-system'), __('See how it is done.', 'salon-booking-system'), 'play'),
	array('https://salonbookingsystem.helpscoutdocs.com/article/94-how-to-debug-issues', __('Tips and suggestions', 'salon-booking-system'), __('Answers to common problems.', 'salon-booking-system'), 'lightbulb'),
	array('https://www.salonbookingsystem.com/how-to-debug-salon-booking-plugin/', __('Troubleshoot', 'salon-booking-system'), __('Start here when something does not work.', 'salon-booking-system'), 'medkit'),
);
?>
<div id="sln-support_guides" class="sln-box sln-box--main sbs-support">
	<h2 class="sln-box-title"><?php esc_html_e('Guides', 'salon-booking-system'); ?> <span class="block"><?php esc_html_e('They open in a new tab.', 'salon-booking-system'); ?></span></h2>
	<ul class="sbs-links">
		<?php foreach ($guides as $guide) : ?>
		<li>
			<a class="sbs-links__item" href="<?php echo esc_url($guide[0]); ?>" target="_blank" rel="noopener">
				<span class="sbs-links__icon sln-btn--icon sln-icon--<?php echo esc_attr($guide[3]); ?>" aria-hidden="true"></span>
				<span><span class="sbs-links__name"><?php echo esc_html($guide[1]); ?></span>
				<span class="sbs-links__text"><?php echo esc_html($guide[2]); ?></span></span>
			</a>
		</li>
		<?php endforeach; ?>
	</ul>
</div>

<div id="sln-support_contact" class="sln-box sln-box--main sbs-support">
	<h2 class="sln-box-title"><?php esc_html_e('Get help or report a bug', 'salon-booking-system'); ?></h2>
	<dl class="sbs-support__ways">
		<div>
			<dt><?php esc_html_e('PRO edition', 'salon-booking-system'); ?></dt>
			<dd><?php esc_html_e('Write to', 'salon-booking-system'); ?> <a href="mailto:support@salonbookingsystem.com">support@salonbookingsystem.com</a></dd>
		</div>
		<div>
			<dt><?php esc_html_e('Free edition', 'salon-booking-system'); ?></dt>
			<dd><?php esc_html_e('Post it on the', 'salon-booking-system'); ?> <a href="https://wordpress.org/support/plugin/salon-booking-system" target="_blank" rel="noopener"><?php esc_html_e('wordpress.org forum', 'salon-booking-system'); ?></a></dd>
		</div>
	</dl>
</div>

<?php if (current_user_can('administrator') || defined('SLN_VERSION_PAY')) : ?>
<div id="sln-support_options" class="sln-box sln-box--main sbs-support">
	<h2 class="sln-box-title"><?php esc_html_e('Support options', 'salon-booking-system'); ?> <span class="block"><?php esc_html_e('Turn these on only if our support team asks you to.', 'salon-booking-system'); ?></span></h2>
	<?php
	if (current_user_can('administrator')) {
		SLN_Admin_SettingsSection::toggle('debug', $this->getOpt('debug'), array(
			'label' => __('Show details on the booking form', 'salon-booking-system'),
			'help'  => __('Explains why a date or time is not available. Only administrators see it.', 'salon-booking-system'),
			'was'   => __('Show detailed information during checkout', 'salon-booking-system'),
		));
		SLN_Admin_SettingsSection::toggle('enable_debug_logs', $this->getOpt('enable_debug_logs'), array(
			'label' => __('Keep a detailed log', 'salon-booking-system'),
			'help'  => __('Saved in wp-content/uploads/salon-booking-system/logs/log-….php (readable over FTP/SFTP only).', 'salon-booking-system'),
			'was'   => __('Enable debug logs', 'salon-booking-system'),
		));
	}
	if (defined('SLN_VERSION_PAY')) {
		SLN_Admin_SettingsSection::toggle('enable_sln_worker_role', $this->getOpt('enable_sln_worker_role'), array(
			'label' => __('Enable SLN Worker role', 'salon-booking-system'),
			'help'  => __('Adds a WordPress user role for people who work at the salon.', 'salon-booking-system'),
		));
	}
	?>
</div>
<?php endif; ?>

<div id="sln-support_more" class="sln-box sln-box--main sbs-support">
	<h2 class="sln-box-title"><?php esc_html_e('More', 'salon-booking-system'); ?></h2>
	<div class="sbs-support__row">
		<p><strong><?php esc_html_e('Setup wizard', 'salon-booking-system'); ?></strong><span><?php esc_html_e('Go through the first steps again.', 'salon-booking-system'); ?></span></p>
		<a class="sbs-support__btn" href="<?php echo esc_url(admin_url('admin.php?page=salon-onboarding')); ?>"><?php esc_html_e('Restart Setup Wizard', 'salon-booking-system'); ?></a>
	</div>
	<div class="sbs-support__row">
		<p><strong><?php esc_html_e('Rate us!', 'salon-booking-system'); ?></strong><span><?php esc_html_e('Happy with Salon Booking System? A review on wordpress.org helps other salons find it.', 'salon-booking-system'); ?></span></p>
		<a class="sbs-support__btn" href="https://wordpress.org/support/view/plugin-reviews/salon-booking-system?filter=5" target="_blank" rel="noopener"><?php esc_html_e('Leave a review', 'salon-booking-system'); ?></a>
	</div>
</div>
