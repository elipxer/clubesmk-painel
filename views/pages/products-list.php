<?php
/**
 * Lista de produtos em grid (cards com imagem).
 *
 * @package ClubesmkPainel
 *
 * @var array $ctx
 */

use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$products   = $ctx['products'];
$total      = (int) $ctx['total'];
$page       = (int) $ctx['page'];
$per_page   = (int) $ctx['per_page'];
$category   = (string) $ctx['category'];
$search     = (string) $ctx['search'];
$categories = $ctx['categories'];
$pages      = (int) max( 1, ceil( $total / $per_page ) );
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Produtos', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: total */
				esc_html( _n( '%d produto', '%d produtos', $total, 'clubesmk-painel' ) ),
				$total
			);
			?>
		</p>
	</div>
	<div class="csk-page-actions">
		<a href="<?php echo esc_url( Router::url( 'produtos/novo' ) ); ?>" class="csk-btn csk-btn--primary">
			+ <?php esc_html_e( 'Novo produto', 'clubesmk-painel' ); ?>
		</a>
	</div>
</header>

<form class="csk-filters" method="get" action="<?php echo esc_url( Router::url( 'produtos' ) ); ?>">
	<div class="csk-search">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
			<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
		</svg>
		<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Buscar produto…', 'clubesmk-painel' ); ?>">
	</div>
	<select name="cat" class="csk-select">
		<option value=""><?php esc_html_e( 'Todas as categorias', 'clubesmk-painel' ); ?></option>
		<?php foreach ( $categories as $term ) : ?>
			<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $term->slug, $category ); ?>>
				<?php echo esc_html( $term->name ); ?> (<?php echo (int) $term->count; ?>)
			</option>
		<?php endforeach; ?>
	</select>
	<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Filtrar', 'clubesmk-painel' ); ?></button>
</form>

<?php if ( empty( $products ) ) : ?>
	<section class="csk-card">
		<div class="csk-empty">
			<div class="csk-empty__icon">📦</div>
			<h3><?php esc_html_e( 'Nenhum produto encontrado', 'clubesmk-painel' ); ?></h3>
			<p><?php esc_html_e( 'Ajuste o filtro ou cadastre um produto novo.', 'clubesmk-painel' ); ?></p>
		</div>
	</section>
<?php else : ?>
	<section class="csk-grid csk-grid--products">
		<?php foreach ( $products as $product ) :
			$href      = Router::url( 'produtos/' . $product->get_id() );
			$img       = $product->get_image( 'woocommerce_thumbnail', [ 'class' => 'csk-product-card__img' ] );
			$stock     = $product->get_stock_quantity();
			$in_stock  = $product->is_in_stock();
			$low       = $product->managing_stock() && $stock !== null && $stock <= 5 && $stock > 0;
			$out       = ! $in_stock;
			?>
			<a href="<?php echo esc_url( $href ); ?>" class="csk-product-card">
				<div class="csk-product-card__media">
					<?php
					if ( $img ) {
						echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						echo '<div class="csk-product-card__noimg">📦</div>';
					}
					?>
					<?php if ( $out ) : ?>
						<span class="csk-stock-pill csk-stock-pill--out"><?php esc_html_e( 'Esgotado', 'clubesmk-painel' ); ?></span>
					<?php elseif ( $low ) : ?>
						<span class="csk-stock-pill csk-stock-pill--low"><?php
							/* translators: %d: stock count */
							printf( esc_html__( '%d em estoque', 'clubesmk-painel' ), (int) $stock );
						?></span>
					<?php endif; ?>
				</div>
				<div class="csk-product-card__body">
					<h4 class="csk-product-card__title"><?php echo esc_html( $product->get_name() ); ?></h4>
					<p class="csk-product-card__price">
						<?php echo wp_kses_post( $product->get_price_html() ); ?>
					</p>
				</div>
			</a>
		<?php endforeach; ?>
	</section>

	<?php if ( $pages > 1 ) : ?>
		<nav class="csk-pagination">
			<?php
			$build = function ( int $p ) use ( $category, $search ): string {
				$args = [];
				if ( $category !== '' ) {
					$args['cat'] = $category;
				}
				if ( $search !== '' ) {
					$args['q'] = $search;
				}
				if ( $p > 1 ) {
					$args['p'] = $p;
				}
				return Router::url( 'produtos' ) . ( ! empty( $args ) ? '?' . http_build_query( $args ) : '' );
			};
			?>
			<?php if ( $page > 1 ) : ?>
				<a href="<?php echo esc_url( $build( $page - 1 ) ); ?>" class="csk-btn csk-btn--ghost">← <?php esc_html_e( 'Anterior', 'clubesmk-painel' ); ?></a>
			<?php endif; ?>
			<span class="csk-pagination__info">
				<?php
				printf(
					/* translators: 1: current page, 2: total pages */
					esc_html__( 'Página %1$d de %2$d', 'clubesmk-painel' ),
					$page,
					$pages
				);
				?>
			</span>
			<?php if ( $page < $pages ) : ?>
				<a href="<?php echo esc_url( $build( $page + 1 ) ); ?>" class="csk-btn csk-btn--ghost"><?php esc_html_e( 'Próxima', 'clubesmk-painel' ); ?> →</a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
