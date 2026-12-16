<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:ignoreFile WordPress.WP.I18n.TextDomainMismatch
?>
<div class="wrap sln-bootstrap" id="sln-salon--admin">
	<h1><?php esc_html_e('Customers', 'salon-booking-system') ?>
		<?php /** @var string $new_link */ ?>
	<a href="<?php echo esc_html($new_link); ?>" class="page-title-action"><?php esc_html_e('Add Customer', 'salon-booking-system'); ?></a>
	</h1>

<?php
$sln_deleted = isset($_GET['deleted']) ? absint($_GET['deleted']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$sln_kept = isset($_GET['kept']) ? absint($_GET['kept']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$sln_v2 = $table instanceof SLN_Admin_Customers_ListV2;
?>
<?php if ($sln_deleted) : ?>
	<div class="notice notice-success is-dismissible"><p><?php
		/* translators: %d: number of customers */
		echo esc_html(sprintf(_n('%d customer deleted.', '%d customers deleted.', $sln_deleted, 'salon-booking-system'), $sln_deleted));
	?></p></div>
<?php endif; ?>
<?php if ($sln_kept) : ?>
	<div class="notice notice-warning is-dismissible"><p><?php
		/* translators: %d: number of customers */
		echo esc_html(sprintf(_n('%d customer was not deleted: you can\'t delete accounts that also have another role.', '%d customers were not deleted: you can\'t delete accounts that also have another role.', $sln_kept, 'salon-booking-system'), $sln_kept));
	?></p></div>
<?php endif; ?>
<form method="get" id="sln-customers-form" data-delete-question="<?php echo esc_attr(SLN_Admin_Customers::get_delete_question()); ?>">
	<input type="hidden" name="page" class="post_type_page" value="salon-customers">
	<?php
	/** @var SLN_Admin_Customers_List $table */
	if ($sln_v2) {
		$table->toolbar();
		$table->views();
		if ($table->get_segment_help() !== '') {
			echo '<p class="sbs-list-help">' . esc_html($table->get_segment_help()) . '</p>';
		}
	}
	$table->display();
	?>
</form>
<script>
(function () {
	var form = document.getElementById("sln-customers-form");
	var submitter = null;
	form.addEventListener("click", function (e) {
		submitter = e.target.closest("input[type=submit],button[type=submit]");
	});
	form.addEventListener("submit", function (e) {
		// Only the Apply buttons run a bulk action; a search must not delete.
		var bulk = submitter && (submitter.id === "doaction" || submitter.id === "doaction2");
		submitter = null;
		if (!bulk) {
			form.querySelectorAll("select[name=action],select[name=action2]").forEach(function (s) {
				s.value = "-1";
			});
			return;
		}
		var n = form.querySelectorAll(".check-column input[name='users[]']:checked").length;
		var wantsDelete = Array.prototype.some.call(form.querySelectorAll("select[name=action],select[name=action2]"), function (s) {
			return s.value === "delete";
		});
		if (n && wantsDelete && !window.confirm(form.dataset.deleteQuestion.replace("%d", n))) {
			e.preventDefault();
		}
	});
	var sort = form.querySelector("[data-submit-on-change]");
	if (sort) {
		sort.addEventListener("change", function () {
			form.submit();
		});
	}
})();
</script>
<br class="clear" />

</div>