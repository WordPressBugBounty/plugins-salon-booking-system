<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
// SOAP Notes add-on: the popup js/popup.js opens from a booking of the customer page.
?>
    <?php if (class_exists('\SalonSOAP\Addon')) { ?>
        <div id="sln-booking-editor-modal" class="modal fade soap-notes-modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-body">
                        <div class="sln-booking-editor--wrapper">
                            <div class="sln-booking-editor--wrapper--sub">
                                <iframe src="" name="booking_editor" class="booking-editor" width="100%"
                                        height="600px"></iframe>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div class="modal-footer-meta pull-left-">
                            <span>
                                <span><?php esc_html_e('Booking ID', 'sln-soap') ?></span>
                                <span data-type="modal-footer-meta-booking-id"></span>
                                <span>|</span>
                            </span>
                            <span>
                                <span data-type="modal-footer-meta-booking-date"></span>
                                <span>|</span>
                            </span>
                            <span class="modal-footer-meta-last-author">
                                <span><?php esc_html_e('Updated by', 'sln-soap') ?></span>
                                <span data-type="modal-footer-meta-last-author"></span>
                            </span>
                        </div>
                        <div class="pull-right- modal-footer__actions">
                            <button type="button" class="sln-btn sln-btn--nu sln-btn--nu--highemph sln-btn--big"
                                    aria-hidden="true" data-action="save-edited-booking">
                                <?php esc_html_e('Save', 'salon-booking-system') ?></button>
                            <button type="button" class="sln-btn sln-btn--nu sln-btn--nu--medhemph sln-btn--big"
                                    data-dismiss="modal"
                                    aria-hidden="true"><?php esc_html_e('Close', 'sln-soap') ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
