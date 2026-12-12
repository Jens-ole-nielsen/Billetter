<?php
/**
 * Which events belong on the phone sales screen.
 *
 * @package ForsamlingshusBilletter
 */

declare(strict_types=1);

namespace Forsamlingshus\Billetter;

defined( 'ABSPATH' ) || exit;

/**
 * The phone page uses the WordPress login.
 * /salg and the wp-admin address show the same board.
 */
final class SalesBoard {

	public const PAGE = 'fhb-salg';

	public const PUBLIC_SLUG = 'salg';

	public const QUERY_VAR = 'fhb_salg';

	public const ROUTE_OPTION = 'fhb_public_board';

	public const RECENT = 15;

	public const ORDER_PARAM = 'ordre';

	public const EVENT_PARAM = 'arr';

	public static function url_path(): string {
		return 'wp-admin/admin.php?page=' . self::PAGE;
	}

	/**
	 * Pretty permalink for the phone page, for example /salg.
	 */
	public static function register_rewrite(): void {
		add_rewrite_rule( '^' . self::PUBLIC_SLUG . '/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * True when the request is exactly /salg, with or without a trailing slash.
	 * A site installed in a subdirectory matches that directory plus /salg.
	 */
	public static function is_public_path( string $request_uri, string $home_path = '/' ): bool {
		return self::PUBLIC_SLUG === self::relative_path( $request_uri, $home_path );
	}

	public static function relative_path( string $request_uri, string $home_path = '/' ): string {
		$request_uri = rawurldecode( $request_uri );
		foreach ( array( '?', '#' ) as $mark ) {
			$cut = strpos( $request_uri, $mark );
			if ( false !== $cut ) {
				$request_uri = substr( $request_uri, 0, $cut );
			}
		}
		$home = trim( rawurldecode( $home_path ), '/' );
		$path = trim( $request_uri, '/' );
		if ( '' !== $home ) {
			if ( $path === $home ) {
				return '';
			}
			$prefix = $home . '/';
			if ( str_starts_with( $path, $prefix ) ) {
				$path = substr( $path, strlen( $prefix ) );
			}
		}

		return strtolower( $path );
	}

	/**
	 * Keep upcoming events and the one that ended yesterday. Older dates drop off the phone.
	 */
	public static function visible( string $event_date, string $today ): bool {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $event_date ) || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $today ) ) {
			return true;
		}
		$start = \DateTimeImmutable::createFromFormat( '!Y-m-d', $today );
		if ( ! $start ) {
			return true;
		}

		return $event_date >= $start->modify( '-1 day' )->format( 'Y-m-d' );
	}

	/**
	 * @param list<array{sold?:int,remaining?:int,amount_ore?:int}> $events
	 * @return array{sold:int,remaining:int,amount_ore:int}
	 */
	public static function totals( array $events ): array {
		$sold = 0;
		$remaining = 0;
		$amount = 0;
		foreach ( $events as $event ) {
			if ( ! is_array( $event ) ) {
				continue;
			}
			$sold += max( 0, (int) ( $event['sold'] ?? 0 ) );
			$remaining += max( 0, (int) ( $event['remaining'] ?? 0 ) );
			$amount += (int) ( $event['amount_ore'] ?? 0 );
		}

		return array(
			'sold' => $sold,
			'remaining' => $remaining,
			'amount_ore' => $amount,
		);
	}

	/**
	 * Board, one order, or one event. An order id wins when both are present.
	 * Anything that is not a positive integer is an empty detail, never a token lookup.
	 *
	 * @param array<string, mixed> $query
	 * @return array{type:string,id:int}
	 */
	public static function screen( array $query ): array {
		if ( array_key_exists( self::ORDER_PARAM, $query ) ) {
			return array(
				'type' => 'order',
				'id' => self::id( $query[ self::ORDER_PARAM ] ),
			);
		}
		if ( array_key_exists( self::EVENT_PARAM, $query ) ) {
			return array(
				'type' => 'event',
				'id' => self::id( $query[ self::EVENT_PARAM ] ),
			);
		}

		return array(
			'type' => 'board',
			'id' => 0,
		);
	}

	/**
	 * Positive integer only. Tokens, decimals and arrays are rejected.
	 */
	public static function id( mixed $value ): int {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( ! is_string( $value ) || 1 !== preg_match( '/^[1-9][0-9]{0,17}$/', $value ) ) {
			return 0;
		}

		return (int) $value;
	}

	public static function order_query( int $id ): string {
		$id = self::id( $id );
		if ( $id < 1 ) {
			return '';
		}

		return self::ORDER_PARAM . '=' . $id;
	}

	public static function event_query( int $id ): string {
		$id = self::id( $id );
		if ( $id < 1 ) {
			return '';
		}

		return self::EVENT_PARAM . '=' . $id;
	}

	public static function admin_order_path( int $id ): string {
		$id = self::id( $id );
		if ( $id < 1 ) {
			return '';
		}

		return 'wp-admin/admin.php?page=fhb-orders&order_id=' . $id;
	}

	public static function admin_event_orders_path( int $id ): string {
		$id = self::id( $id );
		if ( $id < 1 ) {
			return '';
		}

		return 'wp-admin/admin.php?page=fhb-orders&event_id=' . $id;
	}

	/**
	 * Shared head tags. The board refreshes. A detail view does not.
	 */
	public static function head_tags( bool $refresh ): string {
		$tags = '<meta name="robots" content="noindex, nofollow">';
		if ( $refresh ) {
			$tags .= '<meta http-equiv="refresh" content="60">';
		}

		return $tags;
	}

	/**
	 * Fields the phone may show. Stripe ids, the purchase link and ticket secrets are dropped.
	 *
	 * @param array<string, mixed>        $order
	 * @param list<array<string, mixed>>  $tickets
	 * @return array{id:int,event_id:int,buyer_name:string,buyer_email:string,buyer_phone:string,quantity:int,amount_ore:int,discount_ore:int,coupon_code:string,payment_method:string,status:string,paid_at:string,refunded_ore:int,remark:string,tickets_sent_at:string,failure_reason:string,tickets:list<array{sequence:int,status:string,checked_in_at:string}>}
	 */
	public static function order_detail( array $order, array $tickets ): array {
		$rows = array();
		foreach ( $tickets as $ticket ) {
			if ( ! is_array( $ticket ) ) {
				continue;
			}
			$checked = $ticket['checked_in_at'] ?? '';
			$rows[] = array(
				'sequence' => max( 0, (int) ( $ticket['sequence_no'] ?? 0 ) ),
				'status' => self::text( $ticket['status'] ?? '' ),
				'checked_in_at' => is_string( $checked ) ? $checked : '',
			);
		}

		return array(
			'id' => self::id( $order['id'] ?? 0 ),
			'event_id' => self::id( $order['event_id'] ?? 0 ),
			'buyer_name' => self::text( $order['buyer_name'] ?? '' ),
			'buyer_email' => self::text( $order['buyer_email'] ?? '' ),
			'buyer_phone' => self::text( $order['buyer_phone'] ?? '' ),
			'quantity' => max( 0, (int) ( $order['quantity'] ?? 0 ) ),
			'amount_ore' => (int) ( $order['amount_ore'] ?? 0 ),
			'discount_ore' => max( 0, (int) ( $order['discount_ore'] ?? 0 ) ),
			'coupon_code' => self::text( $order['coupon_code'] ?? '' ),
			'payment_method' => self::text( $order['payment_method'] ?? '' ),
			'status' => self::text( $order['status'] ?? '' ),
			'paid_at' => self::text( $order['paid_at'] ?? '' ),
			'refunded_ore' => max( 0, (int) ( $order['refunded_ore'] ?? 0 ) ),
			'remark' => self::text( $order['remark'] ?? '' ),
			'tickets_sent_at' => self::text( $order['tickets_sent_at'] ?? '' ),
			'failure_reason' => self::text( $order['failure_reason'] ?? '' ),
			'tickets' => $rows,
		);
	}

	/**
	 * One row on an event. Secrets on the order are not copied.
	 *
	 * @param array<string, mixed> $order
	 * @return array{id:int,buyer_name:string,quantity:int,amount_ore:int,status:string,created_at:string}
	 */
	public static function order_card( array $order ): array {
		return array(
			'id' => self::id( $order['id'] ?? 0 ),
			'buyer_name' => self::text( $order['buyer_name'] ?? '' ),
			'quantity' => max( 0, (int) ( $order['quantity'] ?? 0 ) ),
			'amount_ore' => (int) ( $order['amount_ore'] ?? 0 ),
			'status' => self::text( $order['status'] ?? '' ),
			'created_at' => self::text( $order['created_at'] ?? '' ),
		);
	}

	public static function checkin_state( string $status, ?string $checked_in_at ): string {
		if ( 'checked_in' === $status ) {
			return 'Tjekket ind';
		}
		if ( ! is_string( $checked_in_at ) || '' === $checked_in_at || str_starts_with( $checked_in_at, '0000-00-00' ) ) {
			return 'Ikke tjekket ind';
		}

		return 'Tjekket ind';
	}

	public static function ticket_status_label( string $status ): string {
		return match ( $status ) {
			'checked_in' => 'Fremmødt',
			'cancelled' => 'Annulleret',
			'valid' => 'Ikke brugt',
			default => $status,
		};
	}

	private static function text( mixed $value ): string {
		return is_string( $value ) ? $value : '';
	}
}
