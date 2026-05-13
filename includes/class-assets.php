<?php
/**
 * Assets do painel.
 *
 * Não usamos wp_head/wp_footer global — o shell é renderizado fora do template
 * normal do tema. Em vez disso, expomos URLs absolutas e deixamos o shell
 * incluir as tags `<link>` / `<script>` diretamente no HTML.
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Assets {

	public static function register(): void {
		// Reservado para futuro: caso queiramos enqueue de outros bundles.
	}

	public static function css_url(): string {
		$file = CLUBESMK_PAINEL_DIR . 'assets/css/painel.css';
		$ver  = file_exists( $file ) ? (string) filemtime( $file ) : CLUBESMK_PAINEL_VERSION;
		return CLUBESMK_PAINEL_URL . 'assets/css/painel.css?v=' . $ver;
	}

	public static function js_url(): string {
		$file = CLUBESMK_PAINEL_DIR . 'assets/js/painel.js';
		$ver  = file_exists( $file ) ? (string) filemtime( $file ) : CLUBESMK_PAINEL_VERSION;
		return CLUBESMK_PAINEL_URL . 'assets/js/painel.js?v=' . $ver;
	}
}
