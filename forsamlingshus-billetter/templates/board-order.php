<?php
/**
 * Read-only order on the phone sales page.
 *
 * @package ForsamlingshusBilletter
 *
 * @var string $back_url
 * @var bool   $missing
 * @var string $admin_url
 * @var string $number
 * @var string $event_title
 * @var string $event_url
 * @var string $buyer_name
 * @var string $buyer_email
 * @var string $buyer_phone
 * @var string $phone_url
 * @var string $quantity
 * @var string $amount
 * @var string $discount
 * @var string $coupon_code
 * @var string $payment
 * @var string $status
 * @var string $paid
 * @var string $refunded
 * @var string $remark
 * @var string $sent
 * @var string $failure
 * @var list<array{sequence:string,status:string,checkin:string,when:string}> $tickets
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="fhb-board-back" href="<?php echo esc_url( $back_url ); ?>"><?php esc_html_e( 'Tilbage til salget', 'forsamlingshus-billetter' ); ?></a>
<?php if ( $missing ) : ?>
	<p class="fhb-board-event"><?php esc_html_e( 'Ordren blev ikke fundet.', 'forsamlingshus-billetter' ); ?></p>
<?php else : ?>
	<?php if ( '' !== $admin_url ) : ?>
		<a class="fhb-board-admin" href="<?php echo esc_url( $admin_url ); ?>"><?php esc_html_e( 'Åbn i administration', 'forsamlingshus-billetter' ); ?></a>
	<?php endif; ?>
	<header class="fhb-board-event">
		<p class="fhb-board-kicker"><?php echo esc_html( $number ); ?></p>
		<?php if ( '' !== $event_title && '' !== $event_url ) : ?>
			<p class="fhb-board-when"><a href="<?php echo esc_url( $event_url ); ?>"><?php echo esc_html( $event_title ); ?></a></p>
		<?php elseif ( '' !== $event_title ) : ?>
			<p class="fhb-board-when"><?php echo esc_html( $event_title ); ?></p>
		<?php endif; ?>
	</header>
	<dl class="fhb-board-facts">
		<div>
			<dt><?php esc_html_e( 'Navn', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $buyer_name ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'E-mail', 'forsamlingshus-billetter' ); ?></dt>
			<dd>
				<?php if ( '' === $buyer_email ) : ?>
					<?php esc_html_e( 'Ingen', 'forsamlingshus-billetter' ); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( 'mailto:' . $buyer_email ); ?>"><?php echo esc_html( $buyer_email ); ?></a>
				<?php endif; ?>
			</dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Telefon', 'forsamlingshus-billetter' ); ?></dt>
			<dd>
				<?php if ( '' === $phone_url ) : ?>
					<?php echo esc_html( '' === $buyer_phone ? __( 'Ingen', 'forsamlingshus-billetter' ) : $buyer_phone ); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( $phone_url ); ?>"><?php echo esc_html( $buyer_phone ); ?></a>
				<?php endif; ?>
			</dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Antal', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $quantity ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Beløb', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $amount ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Rabat', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $discount ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Rabatkode', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $coupon_code ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Betaling', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $payment ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Status', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $status ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Betalt', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $paid ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Refunderet', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $refunded ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Bemærkning', 'forsamlingshus-billetter' ); ?></dt>
			<dd class="fhb-board-remark"><?php echo esc_html( $remark ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Billetter sendt', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $sent ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Fejl', 'forsamlingshus-billetter' ); ?></dt>
			<dd><?php echo esc_html( $failure ); ?></dd>
		</div>
	</dl>
	<h2 class="fhb-board-section-title"><?php esc_html_e( 'Billetter', 'forsamlingshus-billetter' ); ?></h2>
	<?php if ( array() === $tickets ) : ?>
		<p class="fhb-board-event"><?php esc_html_e( 'Ingen billetter.', 'forsamlingshus-billetter' ); ?></p>
	<?php else : ?>
		<?php foreach ( $tickets as $ticket ) : ?>
			<article class="fhb-board-ticket">
				<p class="fhb-board-order-line"><strong><?php echo esc_html( sprintf( /* translators: %s: ticket number */ __( 'Billet %s', 'forsamlingshus-billetter' ), $ticket['sequence'] ) ); ?></strong></p>
				<p><?php echo esc_html( sprintf( /* translators: %s: ticket status */ __( 'Status: %s', 'forsamlingshus-billetter' ), $ticket['status'] ) ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: %s: check-in state */ __( 'Indtjekning: %s', 'forsamlingshus-billetter' ), $ticket['checkin'] ) ); ?></p>
				<?php if ( '' !== $ticket['when'] ) : ?>
					<p class="fhb-board-when"><?php echo esc_html( $ticket['when'] ); ?></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	<?php endif; ?>
	<p class="fhb-board-hint"><?php esc_html_e( 'Ændringer af betalingen sker i administrationen.', 'forsamlingshus-billetter' ); ?></p>
<?php endif; ?>
