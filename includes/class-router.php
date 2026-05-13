<?php
/**
 * Router do /painel.
 *
 * Estratégia: uma rewrite rule única captura `painel` ou `painel/qualquer/coisa` e
 * coloca o "resto da URL" na query var `painel_route`. O dispatcher quebra em
 * segmentos (ex.: ['pedidos', '123']) e chama o Controller correspondente.
 *
 * Ao detectar a rota, encerramos o pipeline normal do WP (template_redirect)
 * e renderizamos o shell do painel — não dependemos de um post existente.
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Router {

	public const QUERY_VAR = 'painel_route';

	public static function register(): void {
		add_action( 'init', [ self::class, 'register_rewrite_rules' ] );
		add_filter( 'query_vars', [ self::class, 'register_query_var' ] );
		add_action( 'template_redirect', [ self::class, 'dispatch' ], 1 );
	}

	public static function register_rewrite_rules(): void {
		$slug = CLUBESMK_PAINEL_BASE_SLUG;

		add_rewrite_rule(
			'^' . $slug . '/?$',
			'index.php?' . self::QUERY_VAR . '=',
			'top'
		);

		add_rewrite_rule(
			'^' . $slug . '/(.+?)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	public static function register_query_var( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	public static function is_painel_request(): bool {
		global $wp;
		if ( ! $wp instanceof \WP ) {
			return false;
		}
		$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
		return $path === CLUBESMK_PAINEL_BASE_SLUG
			|| str_starts_with( $path, CLUBESMK_PAINEL_BASE_SLUG . '/' );
	}

	public static function dispatch(): void {
		if ( ! self::is_painel_request() ) {
			return;
		}

		Auth::enforce_or_redirect();
		Actions::maybe_handle();

		$raw      = (string) get_query_var( self::QUERY_VAR );
		$segments = $raw === '' ? [] : array_values( array_filter( explode( '/', $raw ), static fn( $s ) => $s !== '' ) );

		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );

		Controller::handle( $segments );
		exit;
	}

	/**
	 * URL absoluta para uma sub-rota do painel.
	 *
	 * @param string $path Ex.: "pedidos/123" ou "" pra home.
	 */
	public static function url( string $path = '' ): string {
		$path = trim( $path, '/' );
		$base = home_url( '/' . CLUBESMK_PAINEL_BASE_SLUG );
		return $path === '' ? $base . '/' : $base . '/' . $path . '/';
	}
}
