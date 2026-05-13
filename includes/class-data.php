<?php
/**
 * Acesso a dados (WooCommerce).
 *
 * Tudo passa pela API pública do WC (wc_get_orders / wc_get_products / get_users) —
 * compatível com HPOS e com filtros de outros plugins.
 *
 * Cache curto (60s) por chamada agregada via transients pra aliviar a home.
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Data {

	private const CACHE_TTL = 60;

	/**
	 * KPIs da home: vendas hoje/7d/30d, ticket médio 30d, pedidos pendentes, low stock.
	 *
	 * @return array{
	 *   sales_today: float,
	 *   sales_7d: float,
	 *   sales_30d: float,
	 *   avg_ticket_30d: float,
	 *   pending_count: int,
	 *   low_stock_count: int,
	 * }
	 */
	public static function home_kpis(): array {
		$cache_key = 'csk_painel_kpis_v1';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$tz   = wp_timezone();
		$now  = new \DateTimeImmutable( 'now', $tz );
		$today_start = $now->setTime( 0, 0, 0 );
		$d7_start    = $today_start->modify( '-6 days' );
		$d30_start   = $today_start->modify( '-29 days' );

		[ $sales_today, $count_today ] = self::sum_sales_since( $today_start );
		[ $sales_7d, $count_7d ]       = self::sum_sales_since( $d7_start );
		[ $sales_30d, $count_30d ]     = self::sum_sales_since( $d30_start );

		$avg_ticket = $count_30d > 0 ? $sales_30d / $count_30d : 0.0;

		$pending = wc_get_orders(
			[
				'status' => [ 'pending', 'on-hold', 'processing' ],
				'limit'  => -1,
				'return' => 'ids',
			]
		);

		$low_stock = self::count_low_stock();

		$result = [
			'sales_today'     => $sales_today,
			'sales_7d'        => $sales_7d,
			'sales_30d'       => $sales_30d,
			'avg_ticket_30d'  => $avg_ticket,
			'pending_count'   => is_array( $pending ) ? count( $pending ) : 0,
			'low_stock_count' => $low_stock,
		];

		set_transient( $cache_key, $result, self::CACHE_TTL );
		return $result;
	}

	/**
	 * @return array{0: float, 1: int} [total, count]
	 */
	private static function sum_sales_since( \DateTimeImmutable $since ): array {
		$orders = wc_get_orders(
			[
				'status'       => [ 'completed', 'processing' ],
				'date_created' => '>=' . $since->getTimestamp(),
				'limit'        => -1,
			]
		);

		$sum   = 0.0;
		$count = 0;
		foreach ( $orders as $order ) {
			if ( $order instanceof \WC_Order ) {
				$sum += (float) $order->get_total();
				$count++;
			}
		}
		return [ $sum, $count ];
	}

	private static function count_low_stock(): int {
		$products = wc_get_products(
			[
				'limit'        => -1,
				'return'       => 'ids',
				'stock_status' => 'instock',
				'meta_query'   => [
					[
						'key'     => '_manage_stock',
						'value'   => 'yes',
						'compare' => '=',
					],
					[
						'key'     => '_stock',
						'value'   => 5,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					],
				],
			]
		);
		return is_array( $products ) ? count( $products ) : 0;
	}

	/**
	 * @return \WC_Order[]
	 */
	public static function recent_orders( int $limit = 8 ): array {
		$orders = wc_get_orders(
			[
				'limit'   => $limit,
				'orderby' => 'date',
				'order'   => 'DESC',
				'status'  => 'any',
			]
		);
		return is_array( $orders ) ? $orders : [];
	}

	/**
	 * @return array{orders: \WC_Order[], total: int}
	 */
	public static function orders_paged( array $args = [] ): array {
		$args = wp_parse_args(
			$args,
			[
				'status'   => 'any',
				'page'     => 1,
				'per_page' => 20,
				'search'   => '',
			]
		);

		$query = [
			'limit'    => (int) $args['per_page'],
			'page'     => max( 1, (int) $args['page'] ),
			'orderby'  => 'date',
			'order'    => 'DESC',
			'status'   => $args['status'],
			'paginate' => true,
		];

		if ( $args['search'] !== '' ) {
			$query['s'] = $args['search'];
		}

		$result = wc_get_orders( $query );
		return [
			'orders' => $result->orders ?? [],
			'total'  => (int) ( $result->total ?? 0 ),
		];
	}

	public static function get_order( int $id ): ?\WC_Order {
		$order = wc_get_order( $id );
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * @return array{products: \WC_Product[], total: int}
	 */
	public static function products_paged( array $args = [] ): array {
		$args = wp_parse_args(
			$args,
			[
				'page'     => 1,
				'per_page' => 24,
				'search'   => '',
				'category' => '',
			]
		);

		$query = [
			'limit'    => (int) $args['per_page'],
			'page'     => max( 1, (int) $args['page'] ),
			'orderby'  => 'date',
			'order'    => 'DESC',
			'paginate' => true,
		];

		if ( $args['search'] !== '' ) {
			$query['s'] = $args['search'];
		}
		if ( $args['category'] !== '' ) {
			$query['category'] = [ $args['category'] ];
		}

		$result = wc_get_products( $query );
		return [
			'products' => $result->products ?? [],
			'total'    => (int) ( $result->total ?? 0 ),
		];
	}

	public static function get_product( int $id ): ?\WC_Product {
		$product = wc_get_product( $id );
		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * Lista compacta de produtos publicados pra usar em datalists.
	 *
	 * @return array<int, array{id: int, name: string, price: float, sku: string}>
	 */
	public static function all_products_lite( int $limit = 300 ): array {
		$products = wc_get_products(
			[
				'limit'   => $limit,
				'status'  => 'publish',
				'orderby' => 'title',
				'order'   => 'ASC',
			]
		);
		$out = [];
		foreach ( $products as $p ) {
			if ( ! $p instanceof \WC_Product ) {
				continue;
			}
			$out[] = [
				'id'    => $p->get_id(),
				'name'  => $p->get_name(),
				'price' => (float) $p->get_price(),
				'sku'   => (string) $p->get_sku(),
			];
		}
		return $out;
	}

	public static function product_categories(): array {
		$terms = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'orderby'    => 'name',
			]
		);
		return is_wp_error( $terms ) ? [] : $terms;
	}

	/**
	 * @return array{customers: array<int, array{user: \WP_User, orders_count: int, ltv: float, last_order: ?\WC_DateTime}>, total: int}
	 */
	public static function customers_paged( array $args = [] ): array {
		$args = wp_parse_args(
			$args,
			[
				'page'     => 1,
				'per_page' => 20,
				'search'   => '',
			]
		);

		$query = [
			'role'    => 'customer',
			'orderby' => 'registered',
			'order'   => 'DESC',
			'number'  => (int) $args['per_page'],
			'paged'   => max( 1, (int) $args['page'] ),
		];

		if ( $args['search'] !== '' ) {
			$query['search']         = '*' . $args['search'] . '*';
			$query['search_columns'] = [ 'user_login', 'user_email', 'display_name' ];
		}

		$user_query = new \WP_User_Query( $query );
		$users      = $user_query->get_results();
		$total      = (int) $user_query->get_total();

		$out = [];
		foreach ( $users as $user ) {
			$count = wc_get_customer_order_count( $user->ID );
			$ltv   = wc_get_customer_total_spent( $user->ID );

			$last_orders = wc_get_orders(
				[
					'customer_id' => $user->ID,
					'limit'       => 1,
					'orderby'     => 'date',
					'order'       => 'DESC',
				]
			);
			$last_order_date = null;
			if ( is_array( $last_orders ) && ! empty( $last_orders ) ) {
				$last = $last_orders[0];
				if ( $last instanceof \WC_Order ) {
					$last_order_date = $last->get_date_created();
				}
			}

			$out[] = [
				'user'         => $user,
				'orders_count' => (int) $count,
				'ltv'          => (float) $ltv,
				'last_order'   => $last_order_date,
			];
		}

		return [ 'customers' => $out, 'total' => $total ];
	}

	/**
	 * Detalhe de um cliente: dados do user + agregados WC + últimos pedidos.
	 *
	 * @return array{user: \WP_User, orders: \WC_Order[], orders_count: int, ltv: float, billing: array, shipping: array}|null
	 */
	public static function get_customer( int $user_id ): ?array {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return null;
		}

		$orders = wc_get_orders(
			[
				'customer_id' => $user_id,
				'limit'       => 20,
				'orderby'     => 'date',
				'order'       => 'DESC',
			]
		);

		return [
			'user'         => $user,
			'orders'       => is_array( $orders ) ? $orders : [],
			'orders_count' => (int) wc_get_customer_order_count( $user_id ),
			'ltv'          => (float) wc_get_customer_total_spent( $user_id ),
			'billing'      => [
				'first_name' => get_user_meta( $user_id, 'billing_first_name', true ),
				'last_name'  => get_user_meta( $user_id, 'billing_last_name', true ),
				'address_1'  => get_user_meta( $user_id, 'billing_address_1', true ),
				'address_2'  => get_user_meta( $user_id, 'billing_address_2', true ),
				'city'       => get_user_meta( $user_id, 'billing_city', true ),
				'state'      => get_user_meta( $user_id, 'billing_state', true ),
				'postcode'   => get_user_meta( $user_id, 'billing_postcode', true ),
				'phone'      => get_user_meta( $user_id, 'billing_phone', true ),
				'email'      => get_user_meta( $user_id, 'billing_email', true ) ?: $user->user_email,
			],
			'shipping'     => [
				'first_name' => get_user_meta( $user_id, 'shipping_first_name', true ),
				'last_name'  => get_user_meta( $user_id, 'shipping_last_name', true ),
				'address_1'  => get_user_meta( $user_id, 'shipping_address_1', true ),
				'address_2'  => get_user_meta( $user_id, 'shipping_address_2', true ),
				'city'       => get_user_meta( $user_id, 'shipping_city', true ),
				'state'      => get_user_meta( $user_id, 'shipping_state', true ),
				'postcode'   => get_user_meta( $user_id, 'shipping_postcode', true ),
			],
		];
	}

	/**
	 * Lista de cupons (shop_coupon).
	 *
	 * @return array{coupons: \WC_Coupon[], total: int}
	 */
	public static function coupons_paged( array $args = [] ): array {
		$args = wp_parse_args( $args, [ 'page' => 1, 'per_page' => 30, 'search' => '' ] );

		$query_args = [
			'post_type'      => 'shop_coupon',
			'post_status'    => [ 'publish' ],
			'posts_per_page' => (int) $args['per_page'],
			'paged'          => max( 1, (int) $args['page'] ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		];
		if ( $args['search'] !== '' ) {
			$query_args['s'] = $args['search'];
		}
		$q = new \WP_Query( $query_args );

		$coupons = [];
		foreach ( $q->posts as $p ) {
			$coupons[] = new \WC_Coupon( $p->ID );
		}
		return [ 'coupons' => $coupons, 'total' => (int) $q->found_posts ];
	}

	public static function get_coupon( int $id ): ?\WC_Coupon {
		if ( $id === 0 ) {
			return new \WC_Coupon();
		}
		$post = get_post( $id );
		if ( ! $post || $post->post_type !== 'shop_coupon' ) {
			return null;
		}
		return new \WC_Coupon( $id );
	}

	/**
	 * Categorias com hierarquia leve (depth via parent).
	 *
	 * @return \WP_Term[]
	 */
	public static function all_product_categories(): array {
		$terms = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			]
		);
		return is_wp_error( $terms ) ? [] : $terms;
	}

	public static function get_category( int $term_id ): ?\WP_Term {
		$term = get_term( $term_id, 'product_cat' );
		return ( $term && ! is_wp_error( $term ) ) ? $term : null;
	}

	/**
	 * Produtos pra visão de estoque.
	 *
	 * @param string $filter 'all' | 'low' | 'out'
	 * @return \WC_Product[]
	 */
	public static function stock_products( string $filter = 'all', int $limit = 100 ): array {
		$args = [
			'limit'   => $limit,
			'orderby' => 'title',
			'order'   => 'ASC',
		];

		if ( $filter === 'out' ) {
			$args['stock_status'] = 'outofstock';
		} elseif ( $filter === 'low' ) {
			$args['stock_status'] = 'instock';
			$args['meta_query']   = [
				[ 'key' => '_manage_stock', 'value' => 'yes', 'compare' => '=' ],
				[ 'key' => '_stock', 'value' => 5, 'compare' => '<=', 'type' => 'NUMERIC' ],
				[ 'key' => '_stock', 'value' => 0, 'compare' => '>',  'type' => 'NUMERIC' ],
			];
		} else {
			$args['meta_query'] = [
				[ 'key' => '_manage_stock', 'value' => 'yes', 'compare' => '=' ],
			];
		}

		$products = wc_get_products( $args );
		return is_array( $products ) ? $products : [];
	}

	/**
	 * Vendas por dia dos últimos N dias (pra sparkline).
	 *
	 * @return array<string, float> ['Y-m-d' => total]
	 */
	public static function daily_sales( int $days = 30 ): array {
		$cache_key = 'csk_painel_daily_sales_' . $days;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$tz    = wp_timezone();
		$now   = new \DateTimeImmutable( 'now', $tz );
		$start = $now->setTime( 0, 0, 0 )->modify( '-' . ( $days - 1 ) . ' days' );

		$series = [];
		for ( $i = 0; $i < $days; $i++ ) {
			$series[ $start->modify( '+' . $i . ' days' )->format( 'Y-m-d' ) ] = 0.0;
		}

		$orders = wc_get_orders(
			[
				'status'       => [ 'completed', 'processing' ],
				'date_created' => '>=' . $start->getTimestamp(),
				'limit'        => -1,
			]
		);

		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			$dt = $order->get_date_created();
			if ( ! $dt ) {
				continue;
			}
			$key = wp_date( 'Y-m-d', $dt->getTimestamp() );
			if ( isset( $series[ $key ] ) ) {
				$series[ $key ] += (float) $order->get_total();
			}
		}

		set_transient( $cache_key, $series, self::CACHE_TTL );
		return $series;
	}

	/**
	 * Avaliações de produto (comments com tipo review).
	 *
	 * @return array{comments: \WP_Comment[], total: int}
	 */
	public static function reviews_paged( array $args = [] ): array {
		$args = wp_parse_args( $args, [ 'page' => 1, 'per_page' => 25, 'status' => 'all' ] );

		$status_map = [
			'all'       => 'all',
			'approved'  => 'approve',
			'pending'   => 'hold',
			'spam'      => 'spam',
		];
		$wp_status = $status_map[ $args['status'] ] ?? 'all';

		$q = new \WP_Comment_Query();
		$results = $q->query(
			[
				'type'    => 'review',
				'status'  => $wp_status,
				'number'  => (int) $args['per_page'],
				'offset'  => ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'],
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			]
		);

		$total_q = new \WP_Comment_Query();
		$total = (int) $total_q->query(
			[
				'type'   => 'review',
				'status' => $wp_status,
				'count'  => true,
			]
		);

		return [ 'comments' => $results, 'total' => $total ];
	}
}
