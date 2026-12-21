<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * @var int    $hours       hours left
 * @var string $offer_url
 * @var string $dismiss_url
 */
?>
<div class="notice sln-offer5" role="status">
	<div class="sln-offer5__body">
		<strong class="sln-offer5__title"><?php esc_html_e( 'Your customers book online: 40% off the Business Plan', 'salon-booking-system' ); ?></strong>
		<span class="sln-offer5__text">
			<?php
			echo esc_html( sprintf(
				/* translators: %d: hours left */
				_n( 'Online payments, staff app and all add-ons for €101.40 instead of €169 the first year. Ends in %d hour.', 'Online payments, staff app and all add-ons for €101.40 instead of €169 the first year. Ends in %d hours.', $hours, 'salon-booking-system' ),
				$hours
			) );
			?>
		</span>
	</div>
	<div class="sln-offer5__actions">
		<a class="sln-offer5__btn" href="<?php echo esc_url( $offer_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get 40% off', 'salon-booking-system' ); ?></a>
		<a class="sln-offer5__later" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'No thanks', 'salon-booking-system' ); ?></a>
	</div>
</div>
<style>
.sln-offer5{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:12px 16px;border-left-width:4px;border-left-color:#2171B1;background:#fff}
.sln-offer5__body{display:flex;flex-direction:column;gap:2px;flex:1 1 360px}
.sln-offer5__title{font-size:14px;color:#1d2327}
.sln-offer5__text{color:#50575e}
.sln-offer5__actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.sln-offer5 a.sln-offer5__btn{display:inline-block;background:#2171B1;color:#fff!important;border-radius:4px;padding:8px 16px;font-weight:600;text-decoration:none!important}
.sln-offer5 a.sln-offer5__btn:hover,.sln-offer5 a.sln-offer5__btn:focus{background:#1a5b8f;color:#fff!important}
.sln-offer5 a.sln-offer5__later{color:#50575e;font-size:12px}
</style>
