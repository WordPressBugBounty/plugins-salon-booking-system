<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped
/**
 * Length and position of the pause inside a service, for both admin designs.
 * Driven by js/admin/serviceBreakSliderRange.js.
 *
 * @var SLN_Wrapper_Service $service
 */
?>
<div
    class="col-xs-12 col-sm-8- form-group sln-select-- sln-slider-break-duration-wrapper <?php echo SLN_Func::getMinutesFromDuration($service->getBreakDuration()) ? '' : 'hide' ?>">
    <div class="row sln-slider sln-slider--break">
        <div class="col col-time">
            <input type="text"
                   name="<?php echo esc_attr($helper->getFieldName($postType, 'break_duration_data')) ?>[from]"
                   id=""
                   value="<?php echo esc_attr($service->getBreakDurationData()['from']) ?>"
                   class="sln-slider--break-time-input-from hidden">
            <input type="text"
                   name="<?php echo esc_attr($helper->getFieldName($postType, 'break_duration_data')) ?>[to]"
                   id=""
                   value="<?php echo esc_attr($service->getBreakDurationData()['to']) ?>"
                   class="sln-slider--break-time-input-to hidden">
        </div>
        <div class="col-xs-12 col-sm-4">
            <div class="sln-slider--break-length">
                <label><?php esc_html_e('Break length', 'salon-booking-system'); ?></label>
                <div class="sln-slider--break-length__actions">
                    <div class="sln-slider--break-length--minus"></div>
                    <?php $break_duration = SLN_Func::getMinutesFromDuration($service->getBreakDuration()); ?>
                    <input class="sln-slider--break-length--input"
                           type="text"
                           id="<?php echo esc_attr($helper->getFieldName($postType, 'break_duration')) ?>"
                           name="<?php echo esc_attr($helper->getFieldName($postType, 'break_duration')) ?>"
                           value="<?php echo $break_duration ? esc_attr($break_duration) : $settings->getInterval() ?>"
                           step="<?php echo esc_attr($settings->getInterval()) ?>" min="0" readonly="">
                    <div class="sln-slider--break-length--plus"></div>
                </div>
                <p class="sln-input-help"><?php echo esc_html_x('The time minimum breke is', 'part of:The time minimum breke is 30\' with increase of 30\' each', 'salon-booking-system');
                    echo ' ', $settings->getInterval(), '\' ';
                    echo esc_html_x('with increase of', 'part of: The time minimum breke is 30\' with increase of 30\' each', 'salon-booking-system');
                    echo ' ' . $settings->getInterval() . '\' ' . esc_html_x('each', 'part of: The time minimum breke is 30\' with increase of 30\' each', 'salon-booking-system');
                    ?></p>
            </div>
        </div>
        <div class="col-xs-12 col-sm-8">
            <div class="sln-slider--break-time">
                <label><?php esc_html_e('Break position', 'salon-booking-system'); ?></label>
                <div class="sln-slider--break__wrapper">
                    <div class="sliders_step1 col col-slider">
                        <div
                            class="service-break-slider-range ui-slider ui-corner-all ui-slider-horizontal ui-widget ui-widget-content">
                            <div class="ui-slider-range ui-corner-all ui-widget-header"
                                 style="width: 0%; left: 0%;">
                                <div class="sln-slider--break-time-break"></div>
                            </div>
                            <span tabindex="0">
                                <div
                                    class="sln-slider--break-time-range-min sln-slider--break-time-range-value">
                                    <div class="sln-slider--break-time-from">
                                        <div
                                            class="sln-slider--break-time-from-value"><?php echo esc_attr($service->getBreakDurationData()['from']) ?></div>'
                                    </div>
                                </div>
                            </span>
                            <span tabindex="0">
                                <div
                                    class="sln-slider--break-time-range-max sln-slider--break-time-range-value">
                                    <div class="sln-slider--break-time-to">
                                        <div
                                            class="sln-slider--break-time-to-value"><?php echo esc_attr($service->getBreakDurationData()['to']) ?></div>'
                                    </div>
                                </div>
                            </span>
                        </div>
                    </div>
                    <div class="sln-slider--break-time-limits">
                        <span class="sln-slider--break-time-min"><span
                                class="sln-slider--break-time-min-value">0</span>'</span>
                        <span class="sln-slider--break-time-max"><span
                                class="sln-slider--break-time-max-value"><?php echo SLN_Func::getMinutesFromDuration($service->getTotalDuration()) ?></span>'</span>
                    </div>
                </div>

                <p class="sln-input-help"><?php esc_html_e('Drag the slider to set the break position', 'salon-booking-system') ?></p>
            </div>
        </div>
        <div class="clearfix"></div>
    </div>

</div>
