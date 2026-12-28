<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * @var string $variant     'notice' (WordPress notice) or 'calendar' (banner in the page)
 * @var int    $hours       hours left
 * @var int    $count       online bookings so far
 * @var string $offer_url
 * @var string $dismiss_url
 */
?>
<div class="<?php echo 'notice' === $variant ? 'notice ' : ''; ?>sln-offer5 sln-offer5--<?php echo esc_attr( $variant ); ?>" role="status">
	<div class="sln-offer5__body">
		<strong class="sln-offer5__title">
			<?php
			echo esc_html( sprintf(
				/* translators: %s: number of online bookings */
				_n( '%s online booking so far. With Business you can ask for a deposit', '%s online bookings so far. With Business you can ask for a deposit', $count, 'salon-booking-system' ),
				number_format_i18n( $count )
			) );
			?>
		</strong>
		<span class="sln-offer5__text">
			<?php
			echo esc_html( sprintf(
				/* translators: %d: hours left */
				_n( 'A late cancellation can leave time unpaid. Take a deposit or full payment online: free for 15 days, then €101.40 instead of €169 the first year, plus VAT where due. Offer ends in %d hour.', 'A late cancellation can leave time unpaid. Take a deposit or full payment online: free for 15 days, then €101.40 instead of €169 the first year, plus VAT where due. Offer ends in %d hours.', $hours, 'salon-booking-system' ),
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
.sln-offer5,.sln-offer5.notice{box-sizing:border-box;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 20px;background:#fff;border:1px solid #c7dff3;border-inline-start:4px solid #2171B1;border-radius:8px;box-shadow:none}
.sln-offer5--calendar{width:100%;margin:0 0 20px}
.sln-offer5__body{display:flex;flex-direction:column;gap:4px;flex:1 1 300px}
.sln-offer5__title{font-size:15px;line-height:1.4;color:#1d2327}
.sln-offer5__text{font-size:13px;line-height:1.5;color:#50575e}
.sln-offer5__actions{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.sln-offer5 a.sln-offer5__btn{display:inline-block;background:#2171B1;color:#fff!important;border-radius:4px;padding:10px 18px;font-size:14px;line-height:1.4;font-weight:600;text-decoration:none!important}
.sln-offer5 a.sln-offer5__btn:hover,.sln-offer5 a.sln-offer5__btn:focus{background:#1a5b8f;color:#fff!important}
.sln-offer5 a.sln-offer5__later{color:#50575e;font-size:13px;text-decoration:underline}
</style>
