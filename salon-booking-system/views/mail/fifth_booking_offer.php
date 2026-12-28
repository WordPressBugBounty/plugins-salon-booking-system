<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * 5th front-end booking offer e-mail (Free edition): the offer, then one reminder the day before it ends.
 *
 * @var string $site      site name
 * @var string $deadline  offer deadline, formatted
 * @var string $offer_url signed offer link
 * @var string $off_url   plugin admin page
 * @var int    $count     front-end bookings so far
 * @var int    $hours     hours left
 * @var bool   $is_reminder
 * @var bool   $will_remind a reminder will follow this e-mail
 */
$sln_cta  = add_query_arg( 'src', $is_reminder ? 'reminder' : 'email', $offer_url );
$sln_feat = array(
	__( 'Get paid before the visit: a deposit or the full price at booking, with Stripe or PayPal (their fees apply)', 'salon-booking-system' ),
	__( 'See the day from anywhere: the agenda on your phone, with the staff app', 'salon-booking-system' ),
	__( 'Add locations or sell packages: the add-ons included in Business', 'salon-booking-system' ),
	__( 'Use it on 2 sites, with priority support', 'salon-booking-system' ),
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
		<p style="margin:0 0 16px"><?php esc_html_e( 'A booking is not money yet. If the client cancels late or does not come, that time can stay empty and unpaid. With Business, you can ask for a deposit or full payment when they book.', 'salon-booking-system' ); ?></p>
		<p style="margin:0 0 8px"><strong><?php
			if ( $is_reminder ) {
				/* translators: %d: hours left */
				echo esc_html( sprintf( _n( 'Your 40%% discount on the Business Plan ends in %d hour.', 'Your 40%% discount on the Business Plan ends in %d hours.', $hours, 'salon-booking-system' ), $hours ) );
			} else {
				esc_html_e( 'For you, only for the next 72 hours: 40% off the Business Plan.', 'salon-booking-system' );
			}
			?></strong></p>
		<p style="margin:0 0 20px;font-size:28px;font-weight:700;color:#2171B1"><?php echo esc_html( '€' . number_format_i18n( 101.40, 2 ) ); ?> <span style="font-size:16px;font-weight:400;color:#8c8f94;text-decoration:line-through">€169</span> <span style="font-size:14px;font-weight:400;color:#50575e"><?php esc_html_e( 'first year', 'salon-booking-system' ); ?></span></p>
		<p style="margin:0 0 20px"><?php esc_html_e( 'Try it free for 15 days: you pay only when the trial ends, and you can cancel before then.', 'salon-booking-system' ); ?></p>
		<p style="margin:0 0 20px"><?php esc_html_e( '€101.40 the first year is €8.45 a month plus VAT where due, then €14.08 a month. It pays for itself when deposits save you more than that, after Stripe or PayPal fees.', 'salon-booking-system' ); ?></p>
		<ul style="margin:0 0 24px;padding-left:20px">
			<?php foreach ( $sln_feat as $sln_f ) : ?>
				<li style="margin:0 0 6px"><?php echo esc_html( $sln_f ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p style="margin:0 0 24px;font-size:14px;color:#50575e"><?php esc_html_e( 'If you only need online payments and the staff app on one site, Basic costs €89 a year plus VAT where due. If paying at the salon suits you, stay on Free: reminders and Google Calendar are already there.', 'salon-booking-system' ); ?></p>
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
		if ( $is_reminder ) {
			esc_html_e( 'This is the last message about this offer. If you have already bought the plan, you can ignore it.', 'salon-booking-system' );
		} else {
			/* translators: %s: site name */
			echo esc_html( sprintf( __( 'You receive this message because Salon Booking System is installed on %s and this address is the site administrator e-mail.', 'salon-booking-system' ), $site ) );
			if ( $will_remind ) {
				echo ' ' . esc_html__( 'We will remind you once, the day before the offer ends; to avoid it, choose "No thanks" in the plugin.', 'salon-booking-system' );
			}
		}
		?>
		<a href="<?php echo esc_url( $off_url ); ?>" style="color:#8c8f94"><?php esc_html_e( 'Open Salon Booking System', 'salon-booking-system' ); ?></a>
	</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
