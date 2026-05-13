<?php
/**
 * Autorização para acessar o /painel.
 *
 * Não logado → redirect pra wp-login com redirect_to apontando de volta.
 * Logado mas sem capability → 403.
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Auth {

	public const REQUIRED_CAP = 'manage_woocommerce';

	public static function user_can_access(): bool {
		return is_user_logged_in() && current_user_can( self::REQUIRED_CAP );
	}

	public static function enforce_or_redirect(): void {
		if ( ! is_user_logged_in() ) {
			$current_url = ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '/' );
			wp_safe_redirect( Login::url( $current_url ) );
			exit;
		}

		if ( ! current_user_can( self::REQUIRED_CAP ) ) {
			status_header( 403 );
			nocache_headers();
			wp_die(
				esc_html__( 'Você não tem acesso ao painel da loja.', 'clubesmk-painel' ),
				esc_html__( 'Acesso negado', 'clubesmk-painel' ),
				[ 'response' => 403 ]
			);
		}
	}

	public static function current_display_name(): string {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return '';
		}
		return $user->display_name !== '' ? $user->display_name : $user->user_login;
	}

	public static function current_avatar_url( int $size = 64 ): string {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return '';
		}
		return get_avatar_url( $user->ID, [ 'size' => $size ] );
	}
}
