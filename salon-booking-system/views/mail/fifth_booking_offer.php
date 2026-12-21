<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * 5th front-end booking offer e-mail (Free edition, sent once to the site administrator).
 *
 * @var string $site      site name
 * @var string $deadline  offer deadline, formatted
 * @var string $offer_url signed offer link
 * @var string $off_url   plugin admin page
 * @var int    $count     front-end bookings so far
 */
$sln_cta  = add_query_arg( 'src', 'email', $offer_url );
$sln_feat = array(
	__( 'Take payments and deposits online with Stripe and PayPal', 'salon-booking-system' ),
	__( 'The staff mobile app to manage the agenda from the phone', 'salon-booking-system' ),
	__( 'All add-ons included: SMS and WhatsApp reminders, Google Calendar, Communicator, Dynamic Pricing and more', 'salon-booking-system' ),
	__( 'Multi-location, white label and the AI Setup Assistant, on 2 sites', 'salon-booking-system' ),
	__( 'Priority human support', 'salon-booking-system' ),
);
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f3f5f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2327">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f8;padding:24px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden">
	<tr><td style="background:#2171B1;padding:28px 32px;color:#ffffff">
		<div style="font-size:13px;letter-spacing:.06em;text-transform:uppercase;opacity:.85">Salon Booking System</div>
		<div style="font-size:24px;font-weight:700;line-height:1.3;margin-top:8px">
			<?php
			/* translators: 1: site name, 2: number of bookings */
			echo esc_html( sprintf( _n( '%1$s has received %2$d online booking', '%1$s has received %2$d online bookings', $count, 'salon-booking-system' ), $site, $count ) );
			?>
		</div>
	</td></tr>
	<tr><td style="padding:28px 32px 8px;font-size:16px;line-height:1.6">
		<p style="margin:0 0 16px"><?php esc_html_e( 'Your customers are already booking by themselves. It is the right moment to get even more from your booking system.', 'salon-booking-system' ); ?></p>
		<p style="margin:0 0 8px"><strong><?php esc_html_e( 'For you, only for the next 72 hours: 40% off the Business Plan.', 'salon-booking-system' ); ?></strong></p>
		<p style="margin:0 0 20px;font-size:28px;font-weight:700;color:#2171B1"><?php echo esc_html( '€' . number_format_i18n( 101.40, 2 ) ); ?> <span style="font-size:16px;font-weight:400;color:#8c8f94;text-decoration:line-through">€169</span> <span style="font-size:14px;font-weight:400;color:#50575e"><?php esc_html_e( 'first year', 'salon-booking-system' ); ?></span></p>
		<ul style="margin:0 0 24px;padding-left:20px">
			<?php foreach ( $sln_feat as $sln_f ) : ?>
				<li style="margin:0 0 6px"><?php echo esc_html( $sln_f ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p style="margin:0 0 12px;text-align:center">
			<a href="<?php echo esc_url( $sln_cta ); ?>" style="display:inline-block;background:#2171B1;color:#ffffff;text-decoration:none;font-weight:700;font-size:16px;padding:14px 28px;border-radius:8px"><?php esc_html_e( 'Get Business at 40% off', 'salon-booking-system' ); ?></a>
		</p>
		<p style="margin:0 0 24px;text-align:center;font-size:13px;color:#50575e">
			<?php
			/* translators: %s: date and time */
			echo esc_html( sprintf( __( 'The discount is applied automatically. Offer valid until %s.', 'salon-booking-system' ), $deadline ) );
			?>
		</p>
		<p style="margin:0 0 24px;font-size:14px;color:#50575e"><?php esc_html_e( 'The discount applies to the first year; from the second year the Business Plan renews at the regular price, and you can cancel at any time. Your bookings, services and settings stay as they are: the PRO version is installed over the free one.', 'salon-booking-system' ); ?></p>
	</td></tr>
	<tr><td style="padding:16px 32px 24px;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.5;color:#8c8f94">
		<?php
		/* translators: %s: site name */
		echo esc_html( sprintf( __( 'You receive this one-time message because Salon Booking System is installed on %s and this address is the site administrator e-mail. We will not send it again.', 'salon-booking-system' ), $site ) );
		?>
		<a href="<?php echo esc_url( $off_url ); ?>" style="color:#8c8f94"><?php esc_html_e( 'Open Salon Booking System', 'salon-booking-system' ); ?></a>
	</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
