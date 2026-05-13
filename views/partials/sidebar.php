<?php
/**
 * Sidebar fixa esquerda. Ícones inline SVG (Lucide-style).
 *
 * @package ClubesmkPainel
 *
 * @var string $active
 */

use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$nav = [
	'inicio'   => [
		'label' => __( 'Início', 'clubesmk-painel' ),
		'url'   => Router::url( '' ),
		'icon'  => '<path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-7h-6v7H4a1 1 0 0 1-1-1V9.5Z"/>',
	],
	'pedidos'  => [
		'label' => __( 'Pedidos', 'clubesmk-painel' ),
		'url'   => Router::url( 'pedidos' ),
		'icon'  => '<path d="M5 4h11l3 4v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z"/><path d="M4 9h15"/><path d="M9 13h6"/>',
	],
	'produtos' => [
		'label' => __( 'Produtos', 'clubesmk-painel' ),
		'url'   => Router::url( 'produtos' ),
		'icon'  => '<path d="M3 7l9-4 9 4-9 4-9-4Z"/><path d="M3 12l9 4 9-4"/><path d="M3 17l9 4 9-4"/>',
	],
	'clientes' => [
		'label' => __( 'Clientes', 'clubesmk-painel' ),
		'url'   => Router::url( 'clientes' ),
		'icon'  => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-3.5 3-6 7-6s7 2.5 7 6"/><path d="M16 3.5a4 4 0 0 1 0 8"/><path d="M22 21c0-3-2.2-5.4-5-5.9"/>',
	],
	'estoque' => [
		'label' => __( 'Estoque', 'clubesmk-painel' ),
		'url'   => Router::url( 'estoque' ),
		'icon'  => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M3 11h18"/><path d="M8 7V4h8v3"/>',
	],
	'cupons' => [
		'label' => __( 'Cupons', 'clubesmk-painel' ),
		'url'   => Router::url( 'cupons' ),
		'icon'  => '<path d="M3 9V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4Z"/><path d="M9 7v10"/>',
	],
	'categorias' => [
		'label' => __( 'Categorias', 'clubesmk-painel' ),
		'url'   => Router::url( 'categorias' ),
		'icon'  => '<path d="M20 13V7a2 2 0 0 0-2-2h-6l-2-2H4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h7"/><path d="M16 19h6"/><path d="M19 16v6"/>',
	],
	'avaliacoes' => [
		'label' => __( 'Avaliações', 'clubesmk-painel' ),
		'url'   => Router::url( 'avaliacoes' ),
		'icon'  => '<polygon points="12 2 15.1 8.6 22 9.3 17 14 18.2 21 12 17.7 5.8 21 7 14 2 9.3 8.9 8.6 12 2"/>',
	],
];
?>
<aside class="csk-sidebar" :class="{ 'is-open': menu }">
	<div class="csk-sidebar__brand">
		<div class="csk-sidebar__logo">SMK</div>
		<div class="csk-sidebar__brand-text">
			<span class="csk-sidebar__brand-name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
			<span class="csk-sidebar__brand-sub"><?php esc_html_e( 'Painel da loja', 'clubesmk-painel' ); ?></span>
		</div>
	</div>

	<nav class="csk-nav" aria-label="<?php esc_attr_e( 'Navegação principal', 'clubesmk-painel' ); ?>">
		<?php foreach ( $nav as $key => $item ) :
			$is_active = ( $active === $key );
			?>
			<a href="<?php echo esc_url( $item['url'] ); ?>" class="csk-nav__item <?php echo $is_active ? 'is-active' : ''; ?>">
				<svg class="csk-nav__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</svg>
				<span><?php echo esc_html( $item['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="csk-sidebar__foot">
		<a class="csk-nav__item csk-nav__item--ghost" href="<?php echo esc_url( wp_logout_url( Router::url( '' ) ) ); ?>">
			<svg class="csk-nav__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
				<path d="M10 17l-5-5 5-5"/>
				<path d="M15 12H3"/>
			</svg>
			<span><?php esc_html_e( 'Sair', 'clubesmk-painel' ); ?></span>
		</a>
	</div>
</aside>
