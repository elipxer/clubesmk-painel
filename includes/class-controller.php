<?php
/**
 * Dispatcher das views. Recebe os segmentos da URL e renderiza a view correta
 * dentro do shell. Cada view recebe `$ctx` com os dados que precisa.
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Controller {

	/**
	 * @param string[] $segments Ex.: [], ['pedidos'], ['pedidos', '123'].
	 */
	public static function handle( array $segments ): void {
		[ $view, $ctx ] = self::resolve( $segments );

		$shell_ctx = [
			'view'     => $view,
			'segments' => $segments,
			'data'     => $ctx,
			'active'   => self::active_section( $segments ),
		];

		require CLUBESMK_PAINEL_DIR . 'views/shell.php';
	}

	/**
	 * @return array{0: string, 1: array<string,mixed>} [view_file_relative, context]
	 */
	private static function resolve( array $segments ): array {
		$root = $segments[0] ?? '';

		switch ( $root ) {
			case '':
			case 'inicio':
				return [
					'pages/home.php',
					[
						'kpis'          => Data::home_kpis(),
						'recent_orders' => Data::recent_orders( 8 ),
						'daily_sales'   => Data::daily_sales( 30 ),
					],
				];

			case 'pedidos':
				if ( isset( $segments[1] ) && ctype_digit( $segments[1] ) ) {
					$order = Data::get_order( (int) $segments[1] );
					return [
						'pages/order-single.php',
						[
							'order'         => $order,
							'all_products'  => Data::all_products_lite( 300 ),
						],
					];
				}
				$page   = isset( $_GET['p'] ) ? max( 1, (int) $_GET['p'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'any'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Data::orders_paged(
					[
						'page'     => $page,
						'per_page' => 20,
						'status'   => $status === 'any' ? 'any' : $status,
						'search'   => $search,
					]
				);
				return [
					'pages/orders-list.php',
					[
						'orders'   => $result['orders'],
						'total'    => $result['total'],
						'page'     => $page,
						'per_page' => 20,
						'status'   => $status,
						'search'   => $search,
					],
				];

			case 'produtos':
				if ( isset( $segments[1] ) && $segments[1] === 'novo' ) {
					return [
						'pages/product-new.php',
						[ 'categories' => Data::product_categories() ],
					];
				}
				if ( isset( $segments[1] ) && ctype_digit( $segments[1] ) ) {
					$product = Data::get_product( (int) $segments[1] );
					return [
						'pages/product-single.php',
						[
							'product'    => $product,
							'categories' => Data::all_product_categories(),
						],
					];
				}
				$page   = isset( $_GET['p'] ) ? max( 1, (int) $_GET['p'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$cat    = isset( $_GET['cat'] ) ? sanitize_key( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Data::products_paged(
					[
						'page'     => $page,
						'per_page' => 24,
						'category' => $cat,
						'search'   => $search,
					]
				);
				return [
					'pages/products-list.php',
					[
						'products'   => $result['products'],
						'total'      => $result['total'],
						'page'       => $page,
						'per_page'   => 24,
						'category'   => $cat,
						'search'     => $search,
						'categories' => Data::product_categories(),
					],
				];

			case 'clientes':
				if ( isset( $segments[1] ) && ctype_digit( $segments[1] ) ) {
					return [
						'pages/customer-single.php',
						[ 'customer' => Data::get_customer( (int) $segments[1] ) ],
					];
				}
				$page   = isset( $_GET['p'] ) ? max( 1, (int) $_GET['p'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Data::customers_paged(
					[
						'page'     => $page,
						'per_page' => 20,
						'search'   => $search,
					]
				);
				return [
					'pages/customers-list.php',
					[
						'customers' => $result['customers'],
						'total'     => $result['total'],
						'page'      => $page,
						'per_page'  => 20,
						'search'    => $search,
					],
				];

			case 'cupons':
				if ( isset( $segments[1] ) ) {
					if ( $segments[1] === 'novo' ) {
						return [ 'pages/coupon-edit.php', [ 'coupon' => Data::get_coupon( 0 ) ] ];
					}
					if ( ctype_digit( $segments[1] ) ) {
						return [ 'pages/coupon-edit.php', [ 'coupon' => Data::get_coupon( (int) $segments[1] ) ] ];
					}
				}
				$page   = isset( $_GET['p'] ) ? max( 1, (int) $_GET['p'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Data::coupons_paged( [ 'page' => $page, 'per_page' => 30, 'search' => $search ] );
				return [
					'pages/coupons-list.php',
					[ 'coupons' => $result['coupons'], 'total' => $result['total'], 'page' => $page, 'per_page' => 30, 'search' => $search ],
				];

			case 'categorias':
				return [
					'pages/categories.php',
					[ 'categories' => Data::all_product_categories() ],
				];

			case 'estoque':
				$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'low'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( ! in_array( $filter, [ 'all', 'low', 'out' ], true ) ) {
					$filter = 'low';
				}
				return [
					'pages/stock.php',
					[ 'products' => Data::stock_products( $filter, 200 ), 'filter' => $filter ],
				];

			case 'avaliacoes':
				$page   = isset( $_GET['p'] ) ? max( 1, (int) $_GET['p'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Data::reviews_paged( [ 'page' => $page, 'per_page' => 25, 'status' => $status ] );
				return [
					'pages/reviews.php',
					[ 'comments' => $result['comments'], 'total' => $result['total'], 'page' => $page, 'per_page' => 25, 'status' => $status ],
				];
		}

		return [ 'pages/not-found.php', [] ];
	}

	private static function active_section( array $segments ): string {
		$root = $segments[0] ?? '';
		if ( in_array( $root, [ '', 'inicio' ], true ) ) {
			return 'inicio';
		}
		// "novo" produto continua mostrando produtos como ativo
		return $root;
	}
}
