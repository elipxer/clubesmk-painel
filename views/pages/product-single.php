<?php
/**
 * Detalhe + edição completa de um produto.
 *
 * Forms POST inline pra cada seção (conteúdo, imagem, terms, quick-edit).
 *
 * @package ClubesmkPainel
 *
 * @var array{product: ?\WC_Product, categories: \WP_Term[]} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$product = $ctx['product'] ?? null;

if ( ! $product ) {
	?>
	<div class="csk-empty">
		<div class="csk-empty__icon">🤔</div>
		<h2><?php esc_html_e( 'Produto não encontrado', 'clubesmk-painel' ); ?></h2>
		<a href="<?php echo esc_url( Router::url( 'produtos' ) ); ?>" class="csk-btn csk-btn--primary">← <?php esc_html_e( 'Voltar', 'clubesmk-painel' ); ?></a>
	</div>
	<?php
	return;
}

$all_categories = $ctx['categories'] ?? [];
$selected_cats  = $product->get_category_ids();
$current_tags   = wp_get_post_terms( $product->get_id(), 'product_tag', [ 'fields' => 'names' ] );
$current_tags   = is_wp_error( $current_tags ) ? [] : $current_tags;
$tags_csv       = implode( ', ', $current_tags );

$thumb_id   = $product->get_image_id();
$stock_qty  = $product->get_stock_quantity();
$status     = $product->get_status();
$is_variable = $product->is_type( 'variable' );

$variations = [];
if ( $is_variable ) {
	foreach ( $product->get_children() as $vid ) {
		$v = wc_get_product( $vid );
		if ( $v instanceof \WC_Product_Variation ) {
			$variations[] = $v;
		}
	}
}

$status_labels = [
	'publish' => __( 'Publicado', 'clubesmk-painel' ),
	'draft'   => __( 'Rascunho', 'clubesmk-painel' ),
	'pending' => __( 'Pendente', 'clubesmk-painel' ),
];
?>
<header class="csk-page-head">
	<div>
		<a href="<?php echo esc_url( Router::url( 'produtos' ) ); ?>" class="csk-back">← <?php esc_html_e( 'Produtos', 'clubesmk-painel' ); ?></a>
		<h2 class="csk-page-title">
			<?php echo esc_html( $product->get_name() ); ?>
			<?php if ( $is_variable ) : ?>
				<span class="csk-badge csk-badge--processing"><?php esc_html_e( 'Variável', 'clubesmk-painel' ); ?></span>
			<?php endif; ?>
			<?php if ( $status !== 'publish' ) : ?>
				<span class="csk-badge csk-badge--neutral"><?php echo esc_html( $status_labels[ $status ] ?? $status ); ?></span>
			<?php endif; ?>
		</h2>
		<p class="csk-page-sub">
			<?php echo esc_html( $product->get_sku() ?: __( 'Sem SKU', 'clubesmk-painel' ) ); ?>
			· <?php echo wp_kses_post( $product->get_price_html() ?: '—' ); ?>
		</p>
	</div>
	<div class="csk-page-actions">
		<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" target="_blank" rel="noopener" class="csk-btn csk-btn--ghost">
			<?php esc_html_e( 'Ver na loja', 'clubesmk-painel' ); ?>
		</a>
		<form method="post" action="" style="display:inline;">
			<?php echo Actions::form_fields( 'product_duplicate' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
			<button type="submit" class="csk-btn csk-btn--ghost">📋 <?php esc_html_e( 'Duplicar', 'clubesmk-painel' ); ?></button>
		</form>
		<form method="post" action="" style="display:inline;" onsubmit="return confirm('<?php esc_attr_e( 'Mover este produto para a lixeira?', 'clubesmk-painel' ); ?>');">
			<?php echo Actions::form_fields( 'product_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
			<button type="submit" class="csk-btn csk-btn--ghost csk-btn--danger">🗑 <?php esc_html_e( 'Excluir', 'clubesmk-painel' ); ?></button>
		</form>
	</div>
</header>

<div class="csk-grid csk-grid--2-aside">
	<div class="csk-stack">
		<!-- =========================================================
		     CONTEÚDO (título, SKU, descrições)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Conteúdo', 'clubesmk-painel' ); ?></h3></header>
			<form method="post" action="" class="csk-card__body csk-form">
				<?php echo Actions::form_fields( 'product_update_content' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">

				<label class="csk-field">
					<span><?php esc_html_e( 'Título', 'clubesmk-painel' ); ?> *</span>
					<input type="text" name="title" required value="<?php echo esc_attr( $product->get_name() ); ?>" class="csk-input">
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'SKU', 'clubesmk-painel' ); ?></span>
					<input type="text" name="sku" value="<?php echo esc_attr( $product->get_sku() ); ?>" class="csk-input">
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'Descrição curta', 'clubesmk-painel' ); ?></span>
					<textarea name="short_description" rows="3" class="csk-textarea"><?php echo esc_textarea( $product->get_short_description() ); ?></textarea>
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'Descrição completa', 'clubesmk-painel' ); ?></span>
					<textarea name="description" rows="8" class="csk-textarea"><?php echo esc_textarea( $product->get_description() ); ?></textarea>
				</label>

				<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:8px;">
					<?php esc_html_e( 'Salvar conteúdo', 'clubesmk-painel' ); ?>
				</button>
			</form>
		</section>

<?php if ( $is_variable ) : ?>
		<!-- =========================================================
		     ATRIBUTOS (só pra variáveis)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title">🧩 <?php esc_html_e( 'Atributos', 'clubesmk-painel' ); ?></h3>
			</header>
			<div class="csk-card__body">
				<?php
				$attrs = $product->get_attributes();
				if ( empty( $attrs ) ) :
					?>
					<p class="csk-muted" style="margin:0 0 14px;"><?php esc_html_e( 'Nenhum atributo definido. Adicione abaixo (ex.: Tamanho com valores P, M, G).', 'clubesmk-painel' ); ?></p>
				<?php else : ?>
					<ul class="csk-attr-list">
						<?php foreach ( $attrs as $key => $attr ) :
							/** @var \WC_Product_Attribute $attr */
							?>
							<li class="csk-attr-item">
								<div>
									<strong><?php echo esc_html( $attr->get_name() ); ?></strong>
									<?php if ( $attr->get_variation() ) : ?>
										<span class="csk-badge csk-badge--processing" style="margin-left:6px; font-size:10px;"><?php esc_html_e( 'usado em variações', 'clubesmk-painel' ); ?></span>
									<?php endif; ?>
									<div class="csk-attr-options">
										<?php foreach ( $attr->get_options() as $opt ) : ?>
											<span class="csk-attr-pill"><?php echo esc_html( $opt ); ?></span>
										<?php endforeach; ?>
									</div>
								</div>
								<form method="post" action="" onsubmit="return confirm('<?php esc_attr_e( 'Remover este atributo?', 'clubesmk-painel' ); ?>');">
									<?php echo Actions::form_fields( 'product_attribute_remove' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
									<input type="hidden" name="attr_key" value="<?php echo esc_attr( (string) $key ); ?>">
									<button type="submit" class="csk-icon-btn csk-icon-btn--danger" title="<?php esc_attr_e( 'Remover', 'clubesmk-painel' ); ?>">×</button>
								</form>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<form method="post" action="" class="csk-form" style="margin-top:14px; padding-top:14px; border-top:1px solid var(--csk-border-soft);">
					<?php echo Actions::form_fields( 'product_attribute_save' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">

					<div class="csk-grid csk-grid--2 csk-grid--tight">
						<label class="csk-field">
							<span><?php esc_html_e( 'Nome', 'clubesmk-painel' ); ?> *</span>
							<input type="text" name="attr_name" required class="csk-input" placeholder="<?php esc_attr_e( 'Ex.: Tamanho', 'clubesmk-painel' ); ?>">
						</label>
						<label class="csk-field">
							<span><?php esc_html_e( 'Valores (vírgula)', 'clubesmk-painel' ); ?> *</span>
							<input type="text" name="attr_values" required class="csk-input" placeholder="<?php esc_attr_e( 'Ex.: P, M, G', 'clubesmk-painel' ); ?>">
						</label>
					</div>
					<div class="csk-form-row csk-form-row--split" style="margin-top:10px;">
						<div style="display:flex; gap:14px; flex-wrap:wrap;">
							<label class="csk-checkbox">
								<input type="checkbox" name="attr_visible" value="1" checked>
								<span><?php esc_html_e( 'Mostrar na loja', 'clubesmk-painel' ); ?></span>
							</label>
							<label class="csk-checkbox">
								<input type="checkbox" name="for_variation" value="1" checked>
								<span><?php esc_html_e( 'Usar pra criar variações', 'clubesmk-painel' ); ?></span>
							</label>
						</div>
						<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Adicionar atributo', 'clubesmk-painel' ); ?></button>
					</div>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     VARIAÇÕES
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title">🎚️ <?php esc_html_e( 'Variações', 'clubesmk-painel' ); ?></h3>
				<form method="post" action="" style="display:inline;">
					<?php echo Actions::form_fields( 'product_variations_generate' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
					<button type="submit" class="csk-card__link">⚙️ <?php esc_html_e( 'Gerar variações faltantes', 'clubesmk-painel' ); ?></button>
				</form>
			</header>

			<?php if ( empty( $variations ) ) : ?>
				<div class="csk-empty csk-empty--inline">
					<div class="csk-empty__icon">🎚️</div>
					<p><?php esc_html_e( 'Nenhuma variação criada. Defina atributos acima e clique em "Gerar variações faltantes".', 'clubesmk-painel' ); ?></p>
				</div>
			<?php else : ?>
				<div class="csk-table-wrap">
					<table class="csk-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Combinação', 'clubesmk-painel' ); ?></th>
								<th><?php esc_html_e( 'SKU', 'clubesmk-painel' ); ?></th>
								<th class="csk-num"><?php esc_html_e( 'Preço', 'clubesmk-painel' ); ?></th>
								<th class="csk-num"><?php esc_html_e( 'Promo', 'clubesmk-painel' ); ?></th>
								<th class="csk-num"><?php esc_html_e( 'Estoque', 'clubesmk-painel' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $variations as $v ) :
								$v_attrs = $v->get_attributes();
								$combo = [];
								foreach ( $v_attrs as $k => $val ) {
									$combo[] = ucfirst( $k ) . ': ' . $val;
								}
								$v_qty = $v->get_stock_quantity();
								?>
								<tr>
									<td colspan="6" style="padding:0;">
										<form method="post" action="" class="csk-variation-row">
											<?php echo Actions::form_fields( 'product_variation_update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<input type="hidden" name="variation_id" value="<?php echo esc_attr( (string) $v->get_id() ); ?>">
											<div class="csk-variation-row__cells">
												<div class="csk-variation-row__combo">
													<?php foreach ( $combo as $c ) : ?>
														<span class="csk-attr-pill"><?php echo esc_html( $c ); ?></span>
													<?php endforeach; ?>
												</div>
												<input type="text" name="sku" value="<?php echo esc_attr( $v->get_sku() ); ?>" class="csk-input csk-input--inline" placeholder="<?php esc_attr_e( 'SKU', 'clubesmk-painel' ); ?>" style="width:120px;">
												<input type="text" inputmode="decimal" name="regular_price" value="<?php echo esc_attr( $v->get_regular_price() ); ?>" class="csk-input csk-input--inline" placeholder="0,00" style="width:88px; text-align:right;">
												<input type="text" inputmode="decimal" name="sale_price" value="<?php echo esc_attr( $v->get_sale_price() ); ?>" class="csk-input csk-input--inline" placeholder="—" style="width:88px; text-align:right;">
												<input type="number" step="1" name="stock_qty" value="<?php echo esc_attr( $v->managing_stock() && $v_qty !== null ? (string) $v_qty : '' ); ?>" class="csk-input csk-input--inline" placeholder="—" style="width:72px; text-align:right;">
												<button type="submit" class="csk-icon-btn" title="<?php esc_attr_e( 'Salvar', 'clubesmk-painel' ); ?>">↻</button>
											</div>
										</form>
										<form method="post" action="" class="csk-variation-row__remove" onsubmit="return confirm('<?php esc_attr_e( 'Remover esta variação?', 'clubesmk-painel' ); ?>');">
											<?php echo Actions::form_fields( 'product_variation_remove' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<input type="hidden" name="variation_id" value="<?php echo esc_attr( (string) $v->get_id() ); ?>">
											<button type="submit" class="csk-icon-btn csk-icon-btn--danger" title="<?php esc_attr_e( 'Remover variação', 'clubesmk-painel' ); ?>">×</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
<?php endif; ?>

		<!-- =========================================================
		     IMAGEM DESTACADA
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Imagem destacada', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<?php if ( $thumb_id ) : ?>
					<div class="csk-product-thumb-edit">
						<?php echo wp_get_attachment_image( $thumb_id, 'medium', false, [ 'class' => 'csk-product-hero' ] ); ?>
						<form method="post" action="" onsubmit="return confirm('<?php esc_attr_e( 'Remover a imagem atual?', 'clubesmk-painel' ); ?>');" style="margin-top:10px;">
							<?php echo Actions::form_fields( 'product_remove_image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
							<button type="submit" class="csk-btn csk-btn--ghost csk-btn--danger">🗑 <?php esc_html_e( 'Remover imagem', 'clubesmk-painel' ); ?></button>
						</form>
					</div>
				<?php else : ?>
					<div class="csk-product-card__noimg csk-product-card__noimg--large">📦</div>
				<?php endif; ?>

				<form method="post" action="" enctype="multipart/form-data" style="margin-top:14px;">
					<?php echo Actions::form_fields( 'product_update_image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
					<label class="csk-field">
						<span><?php echo $thumb_id ? esc_html__( 'Trocar imagem', 'clubesmk-painel' ) : esc_html__( 'Enviar imagem', 'clubesmk-painel' ); ?></span>
						<input type="file" name="featured_image" accept="image/*" class="csk-input" required>
					</label>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:10px;">
						<?php esc_html_e( 'Enviar', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>
	</div>

	<aside class="csk-stack">
		<!-- =========================================================
		     QUICK EDIT (preço/estoque/status)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Edição rápida', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form">
					<?php echo Actions::form_fields( 'product_quick_edit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">

					<?php if ( ! $is_variable ) : ?>
						<label class="csk-field">
							<span><?php esc_html_e( 'Preço regular (R$)', 'clubesmk-painel' ); ?></span>
							<input type="text" inputmode="decimal" name="regular_price" value="<?php echo esc_attr( $product->get_regular_price() ); ?>" class="csk-input">
						</label>

						<label class="csk-field">
							<span><?php esc_html_e( 'Preço promocional (R$)', 'clubesmk-painel' ); ?></span>
							<input type="text" inputmode="decimal" name="sale_price" value="<?php echo esc_attr( $product->get_sale_price() ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'opcional', 'clubesmk-painel' ); ?>">
						</label>

						<label class="csk-field">
							<span><?php esc_html_e( 'Estoque (qty)', 'clubesmk-painel' ); ?></span>
							<input type="number" step="1" name="stock_qty" value="<?php echo esc_attr( $product->managing_stock() && $stock_qty !== null ? (string) $stock_qty : '' ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'vazio = não controlar', 'clubesmk-painel' ); ?>">
						</label>
					<?php else : ?>
						<p class="csk-muted" style="font-size:12.5px; margin:0 0 8px;">
							ℹ️ <?php esc_html_e( 'Preço e estoque ficam por variação (veja a tabela acima).', 'clubesmk-painel' ); ?>
						</p>
					<?php endif; ?>

					<label class="csk-field">
						<span><?php esc_html_e( 'Status', 'clubesmk-painel' ); ?></span>
						<select name="status" class="csk-select">
							<?php foreach ( $status_labels as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $status ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>

					<button type="submit" class="csk-btn csk-btn--primary" style="width:100%; margin-top:6px;">
						<?php esc_html_e( 'Salvar', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     CATEGORIAS + TAGS
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Organização', 'clubesmk-painel' ); ?></h3></header>
			<form method="post" action="" class="csk-card__body csk-form">
				<?php echo Actions::form_fields( 'product_update_terms' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">

				<div class="csk-field">
					<span><?php esc_html_e( 'Categorias', 'clubesmk-painel' ); ?></span>
					<?php if ( empty( $all_categories ) ) : ?>
						<p class="csk-muted" style="margin:6px 0;">
							<?php esc_html_e( 'Nenhuma categoria criada.', 'clubesmk-painel' ); ?>
							<a href="<?php echo esc_url( Router::url( 'categorias' ) ); ?>" class="csk-link"><?php esc_html_e( 'Criar', 'clubesmk-painel' ); ?> →</a>
						</p>
					<?php else : ?>
						<ul class="csk-checklist">
							<?php foreach ( $all_categories as $term ) : ?>
								<li>
									<label class="csk-checkbox">
										<input type="checkbox" name="categories[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php checked( in_array( $term->term_id, $selected_cats, true ) ); ?>>
										<span><?php echo esc_html( $term->name ); ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<label class="csk-field">
					<span><?php esc_html_e( 'Tags (separe por vírgula)', 'clubesmk-painel' ); ?></span>
					<input type="text" name="tags" value="<?php echo esc_attr( $tags_csv ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'ex.: promo, top, lançamento', 'clubesmk-painel' ); ?>">
				</label>

				<button type="submit" class="csk-btn csk-btn--primary" style="width:100%; margin-top:6px;">
					<?php esc_html_e( 'Salvar organização', 'clubesmk-painel' ); ?>
				</button>
			</form>
		</section>
	</aside>
</div>
