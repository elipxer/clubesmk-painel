<?php
/**
 * Aside reutilizável das telas de auth (login, lost, reset).
 *
 * @package ClubesmkPainel
 */

defined( 'ABSPATH' ) || exit;

$site_name = get_bloginfo( 'name' );
?>
<aside class="csk-login__aside">
	<div class="csk-login__brand">
		<div class="csk-login__logo">SMK</div>
		<div>
			<p class="csk-login__brand-name"><?php echo esc_html( $site_name ); ?></p>
			<p class="csk-login__brand-sub"><?php esc_html_e( 'Painel de gestão', 'clubesmk-painel' ); ?></p>
		</div>
	</div>

	<div class="csk-login__pitch">
		<h1><?php esc_html_e( 'Tudo que você precisa pra cuidar da loja, num lugar só.', 'clubesmk-painel' ); ?></h1>
		<ul>
			<li>📦 <span><?php esc_html_e( 'Pedidos com status, notas e rastreio em uma tela', 'clubesmk-painel' ); ?></span></li>
			<li>🛒 <span><?php esc_html_e( 'Produtos, estoque e variações sem dor de cabeça', 'clubesmk-painel' ); ?></span></li>
			<li>🏷️ <span><?php esc_html_e( 'Cupons, categorias e clientes na palma da mão', 'clubesmk-painel' ); ?></span></li>
			<li>📈 <span><?php esc_html_e( 'KPIs e gráfico de vendas atualizados o dia inteiro', 'clubesmk-painel' ); ?></span></li>
		</ul>
	</div>

	<p class="csk-login__foot">© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $site_name ); ?></p>
</aside>
