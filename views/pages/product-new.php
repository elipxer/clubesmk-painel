<?php
/**
 * Criar novo produto.
 *
 * @package ClubesmkPainel
 *
 * @var array{categories: \WP_Term[]} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$categories = $ctx['categories'] ?? [];
?>
<header class="csk-page-head">
	<div>
		<a href="<?php echo esc_url( Router::url( 'produtos' ) ); ?>" class="csk-back">← <?php esc_html_e( 'Produtos', 'clubesmk-painel' ); ?></a>
		<h2 class="csk-page-title"><?php esc_html_e( 'Novo produto', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub"><?php esc_html_e( 'Preencha o essencial. Você pode editar o resto depois.', 'clubesmk-painel' ); ?></p>
	</div>
</header>

<form method="post" action="" enctype="multipart/form-data" class="csk-form" x-data="{ type: 'simple' }">
	<?php echo Actions::form_fields( 'product_create' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<div class="csk-grid csk-grid--2-aside">
		<div class="csk-stack">
			<section class="csk-card">
				<div class="csk-card__body">
					<label class="csk-field">
						<span><?php esc_html_e( 'Tipo', 'clubesmk-painel' ); ?></span>
						<select name="type" class="csk-select" x-model="type">
							<option value="simple"><?php esc_html_e( 'Simples — um único preço/estoque', 'clubesmk-painel' ); ?></option>
							<option value="variable"><?php esc_html_e( 'Variável — com tamanhos, cores, sabores etc.', 'clubesmk-painel' ); ?></option>
						</select>
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Título do produto', 'clubesmk-painel' ); ?> *</span>
						<input type="text" name="title" class="csk-input" required placeholder="<?php esc_attr_e( 'Ex.: Carvão Coco Zomo 1Kg', 'clubesmk-painel' ); ?>">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'SKU', 'clubesmk-painel' ); ?></span>
						<input type="text" name="sku" class="csk-input" placeholder="<?php esc_attr_e( 'opcional', 'clubesmk-painel' ); ?>">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Descrição curta', 'clubesmk-painel' ); ?></span>
						<textarea name="short_description" rows="3" class="csk-textarea" placeholder="<?php esc_attr_e( 'Resumo que aparece no topo da página do produto.', 'clubesmk-painel' ); ?>"></textarea>
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Descrição completa', 'clubesmk-painel' ); ?></span>
						<textarea name="description" rows="6" class="csk-textarea"></textarea>
					</label>
				</div>
			</section>

			<section class="csk-card">
				<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Imagem destacada', 'clubesmk-painel' ); ?></h3></header>
				<div class="csk-card__body">
					<input type="file" name="featured_image" accept="image/*" class="csk-input">
					<p class="csk-muted" style="margin-top:8px; font-size:12px;">
						<?php esc_html_e( 'Recomendado: 1000×1000px, fundo branco, JPG/PNG.', 'clubesmk-painel' ); ?>
					</p>
				</div>
			</section>
		</div>

		<aside class="csk-stack">
			<section class="csk-card" x-show="type === 'simple'">
				<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Preço & estoque', 'clubesmk-painel' ); ?></h3></header>
				<div class="csk-card__body">
					<label class="csk-field">
						<span><?php esc_html_e( 'Preço regular (R$)', 'clubesmk-painel' ); ?></span>
						<input type="text" inputmode="decimal" name="regular_price" class="csk-input" placeholder="0,00">
					</label>
					<label class="csk-field">
						<span><?php esc_html_e( 'Preço promocional (R$)', 'clubesmk-painel' ); ?></span>
						<input type="text" inputmode="decimal" name="sale_price" class="csk-input" placeholder="<?php esc_attr_e( 'opcional', 'clubesmk-painel' ); ?>">
					</label>
					<label class="csk-field">
						<span><?php esc_html_e( 'Estoque (qty)', 'clubesmk-painel' ); ?></span>
						<input type="number" step="1" name="stock_qty" class="csk-input" placeholder="<?php esc_attr_e( 'vazio = não controlar', 'clubesmk-painel' ); ?>">
					</label>
				</div>
			</section>

			<section class="csk-card" x-show="type === 'variable'">
				<div class="csk-card__body">
					<p class="csk-muted" style="margin:0; font-size:13px;">
						🧩 <?php esc_html_e( 'Variável: depois de criar o produto, defina os atributos (ex.: Tamanho: P, M, G) e gere as variações no detalhe. Cada variação tem seu próprio preço e estoque.', 'clubesmk-painel' ); ?>
					</p>
				</div>
			</section>

			<?php if ( ! empty( $categories ) ) : ?>
			<section class="csk-card">
				<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Categorias', 'clubesmk-painel' ); ?></h3></header>
				<div class="csk-card__body">
					<ul class="csk-checklist">
						<?php foreach ( $categories as $term ) : ?>
							<li>
								<label class="csk-checkbox">
									<input type="checkbox" name="categories[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>">
									<span><?php echo esc_html( $term->name ); ?></span>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
			<?php endif; ?>

			<button type="submit" class="csk-btn csk-btn--primary" style="width:100%;">
				<?php esc_html_e( 'Criar produto', 'clubesmk-painel' ); ?>
			</button>
		</aside>
	</div>
</form>
