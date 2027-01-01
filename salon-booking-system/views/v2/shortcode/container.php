<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// New booking form design (SLN_Helper_BookingFormV2): same markup as views/shortcode/container.php
// plus the sln-v2 class and the color variables. Keep the two files in step.

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * @var string $content
 * @var SLN_Shortcode_Container $salon
 * @var SLN_Plugin $plugin
 */
$style = $salon->getStyleShortcode();
$cce = !$plugin->getSettings()->isCustomColorsEnabled();
$class = SLN_Enum_ShortcodeStyle::getClass($style);
$class_salon = $class;
$class_salon .= !$cce ? ' sln-customcolors' : '';
$class_salon_content = $class . '__content';
$currentTab = $_SESSION['currentTab'] ?? 'services';
?>
    <div id="sln-salon" class="sln-bootstrap container-fluid sln-v2 <?php echo esc_attr($class_salon) ?>" style="<?php echo esc_attr(SLN_Helper_BookingFormV2::cssVariables()) ?>">
        <div id="sln-salon__content" class="sln-bootstrap container-fluid <?php echo esc_attr($class_salon_content) ?>">
            <?php if (class_exists('SalonPackages\Addon') && slnpackages_is_pro_version_salon() && slnpackages_is_license_active()): ?>
                <?php
                $tabs = [
                    [
                        'name' => 'services',
                        'label' => __('Services', 'salon-booking-system'),
                        'shortcode' => $salon->getShortcodeStringWithAttrs('salon_booking')
                    ],
                    [
                        'name' => 'packages',
                        'label' => __('Packages', 'sln-package'),
                        'shortcode' => $salon->getShortcodeStringWithAttrs('salon_packages')
                    ],
                ];
                ?>
                <ul class="nav nav-tabs sln-content__tabs__nav">
                    <?php foreach ($tabs as $tab): ?>
                        <li class="sln-content__tabs__nav__item <?php echo $tab['name'] === $currentTab ? ' current' : '' ?>">
                            <a href="#sln-salon__content--<?php echo esc_attr($tab['name']) ?>" data-target="#sln-salon__content--<?php echo esc_attr($tab['name']) ?>"
                               aria-controls="sln-salon__content--<?php echo esc_attr($tab['name']) ?>"
                               data-tab="<?php echo esc_attr($tab['name']) ?>"
                               role="tab"
                               data-toggle="tab"
                               class="<?php echo $tab['name'] === $currentTab ? ' active' : '' ?>"
                            >
                                <?php echo esc_html($tab['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="tab-content sln-salon__tab-content">
                    <?php foreach ($tabs as $tab): ?>
                        <div id="sln-salon__content--<?php echo esc_attr($tab['name']) ?>" 

                             class="tab-pane sln-content__tab sln-content__tab--<?php echo esc_attr($tab['name']) ?> sln-salon__content--<?php echo esc_attr($tab['name']) ?><?php echo $tab['name'] === $currentTab ? ' active' : '' ?>">
                            <?php echo do_shortcode($tab['shortcode']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <?php echo do_shortcode($salon->getShortcodeStringWithAttrs('salon_booking')) ?>
            <?php endif; ?>
        </div>
    </div>

<?php if (defined('SLN_SPECIAL_EDITION') && SLN_SPECIAL_EDITION && !isset($_POST['sln'])): ?>
    <div id="sln-plugin-credits" class="sln-credits <?php echo esc_attr($class . '-credits'); ?>">
        <?php esc_html_e('Proudly powered by', 'salon-booking-system') ?>
        <a target="_blanck"
           href="https://www.salonbookingsystem.com/?utm_source=plugin-credits&amp;utm_medium=booking-form&amp;utm_campaign=booking-form&amp;utm_id=plugin-credits"><?php esc_html_e('Salon Booking System', 'salon-booking-system'); ?></a>
    </div>
<?php endif; ?>