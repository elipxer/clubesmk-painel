<?php
/**
 * 404 dentro do painel.
 *
 * @package ClubesmkPainel
 */

use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;
?>
<div class="csk-empty">
	<div class="csk-empty__icon">🔍</div>
	<h2><?php esc_html_e( 'Página não encontrada', 'clubesmk-painel' ); ?></h2>
	<p><?php esc_html_e( 'O endereço que você abriu não existe no painel.', 'clubesmk-painel' ); ?></p>
	<a href="<?php echo esc_url( Router::url( '' ) ); ?>" class="csk-btn csk-btn--primary">
		<?php esc_html_e( 'Voltar ao início', 'clubesmk-painel' ); ?>
	</a>
</div>
