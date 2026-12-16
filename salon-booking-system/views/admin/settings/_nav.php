<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Admin UI v2: settings side menu with search.
 *
 * @var array  $groups  key => array('label', 'tabs')
 * @var array  $tabs    slug => label
 * @var string $current current tab slug
 * @var string $page    settings page slug
 * @var array  $icons   slug or slug:part => inner SVG markup (plugin-defined)
 * @var SLN_Admin_SettingsShell $shell
 */
?>
<aside class="sbs-settings__nav">
	<div class="sbs-settings-search" role="search">
		<label class="screen-reader-text" for="sbs-settings-search-input"><?php esc_html_e('Search settings', 'salon-booking-system'); ?></label>
		<svg class="sbs-settings-search__icon" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
		<input type="search" id="sbs-settings-search-input" class="sbs-settings-search__input"
			placeholder="<?php esc_attr_e('Search settings', 'salon-booking-system'); ?>"
			autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"
			aria-controls="sbs-settings-search-results">
		<kbd class="sbs-settings-search__key" aria-hidden="true">/</kbd>
		<ul id="sbs-settings-search-results" class="sbs-settings-search__results" role="listbox" hidden></ul>
	</div>

	<nav class="sbs-settings-menu" aria-label="<?php esc_attr_e('Settings sections', 'salon-booking-system'); ?>">
		<?php foreach ($groups as $group_key => $group) : ?>
			<div class="sbs-settings-menu__group sbs-settings-menu__group--<?php echo esc_attr($group_key); ?>">
				<p class="sbs-settings-menu__label"><?php echo esc_html($group['label']); ?></p>
				<ul class="sbs-settings-menu__list">
					<?php foreach ($group['tabs'] as $entry) :
						list($slug, $part) = SLN_Admin_SettingsShell::splitEntry($entry);
						$is_current = ($entry === $current);
						$url = admin_url('admin.php?page=' . $page . '&tab=' . $slug . ($part !== '' ? '&part=' . $part : ''));
						?>
						<li>
							<a class="sbs-settings-menu__link<?php echo $is_current ? ' is-current' : ''; ?> nav-tab-<?php echo esc_attr($part !== '' ? $slug . '-' . $part : $slug); ?>"
								href="<?php echo esc_url($url); ?>"
								<?php echo $is_current ? 'aria-current="page"' : ''; ?>>
								<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><?php echo wp_kses(SLN_Admin_SettingsShell::iconMarkup($icons, $slug, $part), SLN_Admin_SettingsShell::iconTags()); ?></svg>
								<span><?php echo esc_html($shell->getTitle($slug, $part)); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</nav>

	<?php if (!in_array(SLN_Plugin::USER_ROLE_WORKER, wp_get_current_user()->roles, true)) : ?>
		<div class="sbs-settings-help">
			<p class="sbs-settings-help__title"><?php esc_html_e('Need a hand?', 'salon-booking-system'); ?></p>
			<button type="button" class="sln-help-button sbs-settings-help__button"><?php esc_html_e('Chat with support', 'salon-booking-system'); ?></button>
		</div>
	<?php endif; ?>
</aside>
