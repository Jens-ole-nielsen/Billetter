<?php
/**
 * Read-only event on the phone sales page.
 *
 * @package ForsamlingshusBilletter
 *
 * @var string $back_url
 * @var bool   $missing
 * @var string $admin_url
 * @var string $title
 * @var string $when
 * @var string $sold
 * @var string $remaining
 * @var string $amount
 * @var string $reserved
 * @var list<array{id:int,number:string,buyer:string,quantity:string,amount:string,status:string,when:string}> $orders
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="fhb-board-back" href="<?php echo esc_url( $back_url ); ?>"><?php esc_html_e( 'Tilbage til salget', 'forsamlingshus-billetter' ); ?></a>
<?php if ( $missing ) : ?>
	<p class="fhb-board-event"><?php esc_html_e( 'Arrangementet blev ikke fundet.', 'forsamlingshus-billetter' ); ?></p>
<?php else : ?>
	<?php if ( '' !== $admin_url ) : ?>
		<a class="fhb-board-admin" href="<?php echo esc_url( $admin_url ); ?>"><?php esc_html_e( 'Åbn i administration', 'forsamlingshus-billetter' ); ?></a>
	<?php endif; ?>
	<article class="fhb-board-event">
		<h2><?php echo esc_html( $title ); ?></h2>
		<?php if ( '' !== $when ) : ?>
			<p class="fhb-board-when"><?php echo esc_html( $when ); ?></p>
		<?php endif; ?>
		<dl>
			<div><dt><?php esc_html_e( 'Solgt', 'forsamlingshus-billetter' ); ?></dt><dd><?php echo esc_html( $sold ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Ledige', 'forsamlingshus-billetter' ); ?></dt><dd><?php echo esc_html( $remaining ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Beløb', 'forsamlingshus-billetter' ); ?></dt><dd><?php echo esc_html( $amount ); ?></dd></div>
		</dl>
		<?php if ( '' !== $reserved ) : ?>
			<p class="fhb-board-hold"><?php echo esc_html( sprintf( /* translators: %s: reserved tickets */ __( 'Reserveret: %s', 'forsamlingshus-billetter' ), $reserved ) ); ?></p>
		<?php endif; ?>
	</article>
	<section class="fhb-board-orders" aria-label="<?php esc_attr_e( 'Ordrer', 'forsamlingshus-billetter' ); ?>">
		<h2><?php esc_html_e( 'Ordrer', 'forsamlingshus-billetter' ); ?></h2>
		<?php if ( array() === $orders ) : ?>
			<p class="fhb-board-empty"><?php esc_html_e( 'Ingen ordrer endnu.', 'forsamlingshus-billetter' ); ?></p>
		<?php else : ?>
			<?php foreach ( $orders as $order ) : ?>
				<a class="fhb-board-order" href="<?php echo esc_url( home_url( '/' . \Forsamlingshus\Billetter\SalesBoard::PUBLIC_SLUG . '/?ordre=' . (int) $order['id'] ) ); ?>">
					<p class="fhb-board-order-line"><strong><?php echo esc_html( $order['number'] ); ?></strong> <span><?php echo esc_html( $order['status'] ); ?></span></p>
					<p><?php echo esc_html( $order['buyer'] ); ?> · <?php echo esc_html( $order['quantity'] ); ?> · <?php echo esc_html( $order['amount'] ); ?></p>
					<?php if ( '' !== $order['when'] ) : ?>
						<p class="fhb-board-when"><?php echo esc_html( $order['when'] ); ?></p>
					<?php endif; ?>
					<p class="fhb-board-open"><?php esc_html_e( 'Se ordre', 'forsamlingshus-billetter' ); ?></p>
				</a>
			<?php endforeach; ?>
		<?php endif; ?>
	</section>
<?php endif; ?>
