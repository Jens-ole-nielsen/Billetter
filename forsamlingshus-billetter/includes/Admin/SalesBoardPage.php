<?php
/**
 * Phone page for following ticket sales.
 *
 * @package ForsamlingshusBilletter
 */

declare(strict_types=1);

namespace Forsamlingshus\Billetter\Admin;

use Forsamlingshus\Billetter\Capabilities;
use Forsamlingshus\Billetter\Format;
use Forsamlingshus\Billetter\Money;
use Forsamlingshus\Billetter\OrderNumber;
use Forsamlingshus\Billetter\OrderRepository;
use Forsamlingshus\Billetter\OrderStatus;
use Forsamlingshus\Billetter\SalesBoard;
use Forsamlingshus\Billetter\Stock;
use Forsamlingshus\Billetter\TicketRepository;
use Forsamlingshus\Billetter\View;

defined( 'ABSPATH' ) || exit;

/**
 * Same WordPress login as wp-admin. No separate password.
 * Rendered before the admin menu so a phone can read it.
 */
final class SalesBoardPage {

	public function __construct(
		private OrderRepository $orders,
		private Stock $stock,
		private TicketRepository $tickets
	) {
	}

	public function hooks(): void {
		if ( $this->path_is_public() ) {
			$this->block_cache();
		}
		add_action( 'init', array( $this, 'register_route' ), 0 );
		add_action( 'init', array( $this, 'flush_route_once' ), 999 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_public' ), 0 );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'maybe_render' ) );
	}

	public function register_route(): void {
		SalesBoard::register_rewrite();
	}

	/**
	 * Plugin updates do not run the activation hook, so the /salg rule is stored once.
	 */
	public function flush_route_once(): void {
		if ( get_option( SalesBoard::ROUTE_OPTION ) === SalesBoard::PUBLIC_SLUG ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( SalesBoard::ROUTE_OPTION, SalesBoard::PUBLIC_SLUG, false );
	}

	/**
	 * @param list<string> $vars
	 * @return list<string>
	 */
	public function query_vars( array $vars ): array {
		$vars[] = SalesBoard::QUERY_VAR;
		return $vars;
	}

	public function menu(): void {
		add_submenu_page(
			'fhb-tickets',
			__( 'Salg', 'forsamlingshus-billetter' ),
			__( 'Salg', 'forsamlingshus-billetter' ),
			Capabilities::ORDERS,
			SalesBoard::PAGE,
			'__return_null'
		);
	}

	/**
	 * WordPress has already sent a logged-out visitor to wp-login.php.
	 * This still checks, and it refuses anyone who cannot open Ordrer.
	 */
	public function maybe_render(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( SalesBoard::PAGE !== $page ) {
			return;
		}
		$this->authorize();
		nocache_headers();
		$this->send( admin_url( 'admin.php?page=' . SalesBoard::PAGE ) );
		exit;
	}

	/**
	 * /salg uses the same login and the same board as the wp-admin address.
	 */
	public function maybe_render_public(): void {
		if ( ! $this->path_is_public() ) {
			return;
		}
		$this->block_cache();
		$this->authorize();
		status_header( 200 );
		$this->send( home_url( '/' . SalesBoard::PUBLIC_SLUG . '/' ) );
		exit;
	}

	private function authorize(): void {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! Capabilities::can( Capabilities::ORDERS ) ) {
			wp_die( esc_html__( 'Du har ikke adgang til billetsalget.', 'forsamlingshus-billetter' ), '', array( 'response' => 403 ) );
		}
	}

	private function block_cache(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}

	private function path_is_public(): bool {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$home = '/';
		if ( function_exists( 'home_url' ) ) {
			$parsed = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
			if ( is_string( $parsed ) && '' !== $parsed ) {
				$home = $parsed;
			}
		}

		return SalesBoard::is_public_path( $uri, $home );
	}

	/**
	 * @return array{type:string,id:int}
	 */
	private function requested_screen(): array {
		$query = array();
		if ( isset( $_GET[ SalesBoard::ORDER_PARAM ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- SalesBoard::id accepts only a positive integer.
			$query[ SalesBoard::ORDER_PARAM ] = wp_unslash( $_GET[ SalesBoard::ORDER_PARAM ] );
		}
		if ( isset( $_GET[ SalesBoard::EVENT_PARAM ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- SalesBoard::id accepts only a positive integer.
			$query[ SalesBoard::EVENT_PARAM ] = wp_unslash( $_GET[ SalesBoard::EVENT_PARAM ] );
		}

		return SalesBoard::screen( $query );
	}

	private function send( string $refresh ): void {
		$screen = $this->requested_screen();
		if ( 'order' === $screen['type'] ) {
			$this->document( __( 'Ordre', 'forsamlingshus-billetter' ), $this->order_markup( $screen['id'] ), false );
			return;
		}
		if ( 'event' === $screen['type'] ) {
			$this->document( __( 'Arrangement', 'forsamlingshus-billetter' ), $this->event_markup( $screen['id'] ), false );
			return;
		}
		$this->document( __( 'Billetsalg', 'forsamlingshus-billetter' ), $this->board_markup( $refresh ), true );
	}

	private function document( string $title, string $body, bool $refresh ): void {
		$css = '';
		$css_file = FHB_PATH . 'assets/css/board.css';
		if ( is_file( $css_file ) ) {
			$css = str_replace( '</', '<\/', (string) file_get_contents( $css_file ) );
		}
		echo '<!DOCTYPE html><html lang="da"><head><meta charset="utf-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- head tags are fixed plugin markup.
		echo $refresh ? SalesBoard::head_tags( true ) : SalesBoard::head_tags( false );
		echo '<title>' . esc_html( $title ) . '</title>';
		echo '<style>' . $css . '</style></head><body class="fhb-board">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes its own values.
		echo $body;
		echo '</body></html>';
	}

	private function board_markup( string $refresh ): string {
		$today = wp_date( 'Y-m-d' );
		$events = $this->events( $today );
		$totals = SalesBoard::totals( $events );

		return View::render(
			'board',
			array(
				'refreshed' => wp_date( 'H:i' ),
				'refresh_url' => $refresh,
				'sold' => (string) $totals['sold'],
				'remaining' => (string) $totals['remaining'],
				'amount' => Money::format_ore( $totals['amount_ore'] ),
				'events' => $this->event_rows( $events ),
				'orders' => $this->order_rows(),
			)
		);
	}

	private function order_markup( int $id ): string {
		$back = $this->board_url();
		$empty = array(
			'back_url' => $back,
			'missing' => true,
			'admin_url' => '',
			'number' => '',
			'event_title' => '',
			'event_url' => '',
			'buyer_name' => '',
			'buyer_email' => '',
			'buyer_phone' => '',
			'phone_url' => '',
			'quantity' => '',
			'amount' => '',
			'discount' => '',
			'coupon_code' => '',
			'payment' => '',
			'status' => '',
			'paid' => '',
			'refunded' => '',
			'remark' => '',
			'sent' => '',
			'failure' => '',
			'tickets' => array(),
		);
		if ( $id < 1 ) {
			return View::render( 'board-order', $empty );
		}
		$row = $this->orders->find_for_board( $id );
		if ( ! $row instanceof \stdClass ) {
			return View::render( 'board-order', $empty );
		}
		$detail = SalesBoard::order_detail( get_object_vars( $row ), $this->ticket_arrays( $id ) );
		$event_title = '';
		$event_url = '';
		if ( $detail['event_id'] > 0 ) {
			$event_title = (string) get_the_title( $detail['event_id'] );
			$event_url = $this->event_url( $detail['event_id'] );
		}
		$phone_text = trim( $detail['buyer_phone'] );
		$phone = preg_replace( '/[^0-9+]/', '', $phone_text );
		$tickets = array();
		foreach ( $detail['tickets'] as $ticket ) {
			$checkin = SalesBoard::checkin_state( $ticket['status'], $ticket['checked_in_at'] );
			$tickets[] = array(
				'sequence' => (string) $ticket['sequence'],
				'status' => SalesBoard::ticket_status_label( $ticket['status'] ),
				'checkin' => $checkin,
				'when' => 'Tjekket ind' === $checkin ? Format::when( $ticket['checked_in_at'] ) : '',
			);
		}

		return View::render(
			'board-order',
			array(
				'back_url' => $back,
				'missing' => false,
				'admin_url' => $this->admin_url_from_path( SalesBoard::admin_order_path( $detail['id'] ) ),
				'number' => OrderNumber::format( $detail['id'] ),
				'event_title' => $event_title,
				'event_url' => $event_url,
				'buyer_name' => $this->or_none( $detail['buyer_name'] ),
				'buyer_email' => trim( $detail['buyer_email'] ),
				'buyer_phone' => $phone_text,
				'phone_url' => is_string( $phone ) && '' !== $phone ? 'tel:' . $phone : '',
				'quantity' => $this->quantity_label( $detail['quantity'] ),
				'amount' => Money::format_ore( $detail['amount_ore'] ),
				'discount' => Money::format_ore( $detail['discount_ore'] ),
				'coupon_code' => $this->or_none( $detail['coupon_code'] ),
				'payment' => $this->or_none( OrderStatus::payment_label( $detail['payment_method'] ) ),
				'status' => OrderStatus::label( $detail['status'] ),
				'paid' => $this->when_or_none( $detail['paid_at'], __( 'Ikke betalt', 'forsamlingshus-billetter' ) ),
				'refunded' => Money::format_ore( $detail['refunded_ore'] ),
				'remark' => $this->or_none( $detail['remark'] ),
				'sent' => $this->when_or_none( $detail['tickets_sent_at'], __( 'Ikke sendt', 'forsamlingshus-billetter' ) ),
				'failure' => $this->or_none( $detail['failure_reason'] ),
				'tickets' => $tickets,
			)
		);
	}

	private function event_markup( int $id ): string {
		$back = $this->board_url();
		$post = $this->published_event( $id );
		if ( ! $post instanceof \WP_Post ) {
			return View::render(
				'board-event',
				array(
					'back_url' => $back,
					'missing' => true,
					'admin_url' => '',
					'title' => '',
					'when' => '',
					'sold' => '',
					'remaining' => '',
					'amount' => '',
					'reserved' => '',
					'orders' => array(),
				)
			);
		}
		$event = $this->present_event( $this->event_summary( $post ) );
		$orders = array();
		foreach ( $this->orders->for_event( (int) $post->ID ) as $row ) {
			if ( ! $row instanceof \stdClass ) {
				continue;
			}
			$card = SalesBoard::order_card( get_object_vars( $row ) );
			if ( $card['id'] < 1 ) {
				continue;
			}
			$orders[] = array(
				'id' => $card['id'],
				'number' => OrderNumber::format( $card['id'] ),
				'buyer' => $card['buyer_name'],
				'quantity' => $this->quantity_label( $card['quantity'] ),
				'amount' => Money::format_ore( $card['amount_ore'] ),
				'status' => OrderStatus::label( $card['status'] ),
				'when' => Format::when( $card['created_at'] ),
			);
		}

		return View::render(
			'board-event',
			array(
				'back_url' => $back,
				'missing' => false,
				'admin_url' => $this->admin_url_from_path( SalesBoard::admin_event_orders_path( (int) $post->ID ) ),
				'title' => $event['title'],
				'when' => $event['when'],
				'sold' => $event['sold'],
				'remaining' => $event['remaining'],
				'amount' => $event['amount'],
				'reserved' => $event['reserved'],
				'orders' => $orders,
			)
		);
	}

	private function board_url(): string {
		return home_url( '/' . SalesBoard::PUBLIC_SLUG . '/' );
	}

	private function event_url( int $id ): string {
		$query = SalesBoard::event_query( $id );
		if ( '' === $query ) {
			return '';
		}

		return home_url( '/' . SalesBoard::PUBLIC_SLUG . '/?' . $query );
	}

	private function admin_url_from_path( string $path ): string {
		$prefix = 'wp-admin/';
		if ( ! str_starts_with( $path, $prefix ) ) {
			return '';
		}

		return admin_url( substr( $path, strlen( $prefix ) ) );
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function ticket_arrays( int $order_id ): array {
		$rows = array();
		foreach ( $this->tickets->summary_for_order( $order_id ) as $ticket ) {
			if ( $ticket instanceof \stdClass ) {
				$rows[] = get_object_vars( $ticket );
			}
		}

		return $rows;
	}

	private function published_event( int $id ): ?\WP_Post {
		if ( $id < 1 ) {
			return null;
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || 'fhb_event' !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		return $post;
	}

	private function or_none( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return __( 'Ingen', 'forsamlingshus-billetter' );
		}

		return $value;
	}

	private function when_or_none( string $mysql, string $fallback ): string {
		$text = Format::when( $mysql );

		return '' === $text ? $fallback : $text;
	}

	private function quantity_label( int $qty ): string {
		$qty = max( 0, $qty );

		return sprintf(
			/* translators: %d: ticket count */
			_n( '%d billet', '%d billetter', $qty, 'forsamlingshus-billetter' ),
			$qty
		);
	}

	/**
	 * @return list<array{id:int,title:string,sold:int,remaining:int,amount_ore:int,date:string,time:string,reserved:int}>
	 */
	private function events( string $today ): array {
		$posts = get_posts(
			array(
				'post_type' => 'fhb_event',
				'post_status' => 'publish',
				'posts_per_page' => 50,
				'orderby' => 'meta_value',
				'meta_key' => '_fhb_date',
				'order' => 'ASC',
			)
		);
		if ( ! is_array( $posts ) ) {
			return array();
		}

		$rows = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$summary = $this->event_summary( $post );
			if ( ! SalesBoard::visible( $summary['date'], $today ) ) {
				continue;
			}
			$rows[] = $summary;
		}

		return $rows;
	}

	/**
	 * @return array{id:int,title:string,sold:int,remaining:int,amount_ore:int,date:string,time:string,reserved:int}
	 */
	private function event_summary( \WP_Post $post ): array {
		$date = (string) get_post_meta( $post->ID, '_fhb_date', true );
		$time = (string) get_post_meta( $post->ID, '_fhb_time', true );
		if ( 1 === preg_match( '/^\d{2}:\d{2}:\d{2}$/', $time ) ) {
			$time = substr( $time, 0, 5 );
		}
		$stock = $this->stock->get( (int) $post->ID );
		$reserved = $stock ? max( 0, (int) $stock->reserved ) : 0;

		return array(
			'id' => (int) $post->ID,
			'title' => (string) get_the_title( $post ),
			'date' => $date,
			'time' => $time,
			'sold' => $this->stock->sold( (int) $post->ID ),
			'remaining' => $this->stock->remaining( (int) $post->ID ),
			'reserved' => $reserved,
			'amount_ore' => $this->orders->paid_net_ore( (int) $post->ID ),
		);
	}

	/**
	 * @param array{id:int,title:string,sold:int,remaining:int,amount_ore:int,date:string,time:string,reserved:int} $event
	 * @return array{id:int,title:string,when:string,sold:string,remaining:string,amount:string,reserved:string}
	 */
	private function present_event( array $event ): array {
		return array(
			'id' => $event['id'],
			'title' => $event['title'],
			'when' => $this->when_line( $event['date'], $event['time'] ),
			'sold' => (string) $event['sold'],
			'remaining' => (string) $event['remaining'],
			'amount' => Money::format_ore( $event['amount_ore'] ),
			'reserved' => $event['reserved'] > 0 ? (string) $event['reserved'] : '',
		);
	}

	private function when_line( string $date, string $time ): string {
		$when = Format::date( $date );
		$clock = Format::time( $time );
		if ( '' !== $clock ) {
			$clock = sprintf( /* translators: %s: time */ __( 'Kl. %s', 'forsamlingshus-billetter' ), $clock );
			$when = '' === $when ? $clock : $when . ' · ' . $clock;
		}

		return $when;
	}

	/**
	 * @param list<array{id:int,title:string,sold:int,remaining:int,amount_ore:int,date:string,time:string,reserved:int}> $events
	 * @return list<array{id:int,title:string,when:string,sold:string,remaining:string,amount:string,reserved:string}>
	 */
	private function event_rows( array $events ): array {
		$rows = array();
		foreach ( $events as $event ) {
			$rows[] = $this->present_event( $event );
		}

		return $rows;
	}

	/**
	 * @return list<array{id:int,number:string,buyer:string,event:string,quantity:string,amount:string,status:string,when:string}>
	 */
	private function order_rows(): array {
		$rows = array();
		foreach ( $this->orders->latest_for_board( SalesBoard::RECENT ) as $order ) {
			$card = SalesBoard::order_card( get_object_vars( $order ) );
			if ( $card['id'] < 1 ) {
				continue;
			}
			$rows[] = array(
				'id' => $card['id'],
				'number' => OrderNumber::format( $card['id'] ),
				'buyer' => $card['buyer_name'],
				'event' => (string) get_the_title( (int) $order->event_id ),
				'quantity' => $this->quantity_label( $card['quantity'] ),
				'amount' => Money::format_ore( $card['amount_ore'] ),
				'status' => OrderStatus::label( $card['status'] ),
				'when' => Format::when( $card['created_at'] ),
			);
		}

		return $rows;
	}
}
