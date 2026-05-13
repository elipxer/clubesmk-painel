<?php
/**
 * Estoque: lista de produtos com input pra atualizar quantidade em massa.
 *
 * @package ClubesmkPainel
 *
 * @var array{products: \WC_Product[], filter: string} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$products = $ctx['products'];
$filter   = $ctx['filter'];

$tabs = [
	'low' => __( 'Estoque baixo', 'clubesmk-painel' ),
	'out' => __( 'Esgotados', 'clubesmk-painel' ),
	'all' => __( 'Todos com controle', 'clubesmk-painel' ),
];
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Estoque', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: count */
				esc_html( _n( '%d produto nesta visão', '%d produtos nesta visão', count( $products ), 'clubesmk-painel' ) ),
				count( $products )
			);
			?>
		</p>
	</div>
</header>

<nav class="csk-tabs">
	<?php foreach ( $tabs as $key => $label ) : ?>
		<a href="<?php echo esc_url( Router::url( 'estoque' ) . '?filter=' . $key ); ?>" class="csk-tab <?php echo $filter === $key ? 'is-active' : ''; ?>">
			<?php echo esc_html( $label ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<form method="post" action="">
	<?php echo Actions::form_fields( 'stock_bulk_update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<input type="hidden" name="_filter" value="<?php echo esc_attr( $filter ); ?>">

	<section class="csk-card csk-card--flush">
		<?php if ( empty( $products ) ) : ?>
			<div class="csk-empty">
				<div class="csk-empty__icon">📦</div>
				<h3><?php esc_html_e( 'Nada nesta visão', 'clubesmk-painel' ); ?></h3>
				<p><?php esc_html_e( 'Mude o filtro acima ou ative o controle de estoque nos produtos.', 'clubesmk-painel' ); ?></p>
			</div>
		<?php else : ?>
			<div class="csk-table-wrap">
				<table class="csk-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Produto', 'clubesmk-painel' ); ?></th>
							<th><?php esc_html_e( 'SKU', 'clubesmk-painel' ); ?></th>
							<th class="csk-num"><?php esc_html_e( 'Atual', 'clubesmk-painel' ); ?></th>
							<th class="csk-num"><?php esc_html_e( 'Novo valor', 'clubesmk-painel' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $products as $product ) :
							$qty = $product->get_stock_quantity();
							?>
							<tr>
								<td>
									<a class="csk-link" href="<?php echo esc_url( Router::url( 'produtos/' . $product->get_id() ) ); ?>">
										<?php echo esc_html( $product->get_name() ); ?>
									</a>
								</td>
								<td class="csk-muted"><?php echo esc_html( $product->get_sku() ?: '—' ); ?></td>
								<td class="csk-num"><?php echo esc_html( $qty !== null ? (string) (int) $qty : '—' ); ?></td>
								<td class="csk-num">
									<input type="number" step="1" name="stock[<?php echo esc_attr( (string) $product->get_id() ); ?>]"
										class="csk-input csk-input--inline"
										placeholder="<?php echo esc_attr( $qty !== null ? (string) (int) $qty : '' ); ?>"
										style="width:90px; text-align:right;">
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div style="padding: 16px 20px; border-top: 1px solid var(--csk-border-soft); display:flex; justify-content:flex-end; gap:8px;">
				<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Salvar todos', 'clubesmk-painel' ); ?></button>
			</div>
		<?php endif; ?>
	</section>
</form>
