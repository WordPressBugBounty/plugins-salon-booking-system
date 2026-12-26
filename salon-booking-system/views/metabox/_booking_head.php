<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
 // phpcs:ignoreFile WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<style type="text/css">
    #post-preview, #view-post-btn,
    #misc-publishing-actions #visibility,
    #major-publishing-actions,
    #post-body-content {
        display: none;
    }
</style>

<script type="text/javascript">
    jQuery(function () {
        jQuery('#_sln_booking_status, #post_status').on('change', function () {
            jQuery('#_sln_booking_status, #post_status').val(jQuery(this).val());
        });
        <?php if(isset($_GET['action']) && 'duplicate' == $_GET['action']): ?>
            <?php
            // Read-only: prefills the author of a duplicated booking.
            $sln_duplicate_id   = absint(filter_input(INPUT_GET, 'post', FILTER_SANITIZE_NUMBER_INT));
            $sln_duplicate_post = $sln_duplicate_id && current_user_can('edit_post', $sln_duplicate_id) ? get_post($sln_duplicate_id) : null;
            ?>
            jQuery(document).ready(function(){
                jQuery('#post_author').val(<?php echo $sln_duplicate_post ? (int) $sln_duplicate_post->post_author : 0 ?>);
            })
        <?php endif; ?>
    });
</script>