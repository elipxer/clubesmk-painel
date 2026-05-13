<?php
/**
 * Categorias de produto: lista + formulário inline pra criar/editar.
 *
 * @package ClubesmkPainel
 *
 * @var array{categories: \WP_Term[]} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$categories = $ctx['categories'] ?? [];
$edit_id    = isset( $_GET['edit'] ) ? (int) $_GET['edit'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$editing    = $edit_id > 0 ? get_term( $edit_id, 'product_cat' ) : null;
if ( $editing instanceof \WP_Error ) {
	$editing = null;
}
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Categorias de produto', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: count */
				esc_html( _n( '%d categoria', '%d categorias', count( $categories ), 'clubesmk-painel' ) ),
				count( $categories )
			);
			?>
		</p>
	</div>
</header>

<div class="csk-grid csk-grid--2-aside">
	<section class="csk-card csk-card--flush">
		<?php if ( empty( $categories ) ) : ?>
			<div class="csk-empty">
				<div class="csk-empty__icon">🏷️</div>
				<h3><?php esc_html_e( 'Nenhuma categoria criada ainda', 'clubesmk-painel' ); ?></h3>
				<p><?php esc_html_e( 'Use o formulário ao lado pra começar.', 'clubesmk-painel' ); ?></p>
			</div>
		<?php else : ?>
			<div class="csk-table-wrap">
				<table class="csk-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Nome', 'clubesmk-painel' ); ?></th>
							<th><?php esc_html_e( 'Slug', 'clubesmk-painel' ); ?></th>
							<th class="csk-num"><?php esc_html_e( 'Produtos', 'clubesmk-painel' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $categories as $term ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $term->name ); ?></strong></td>
								<td><code><?php echo esc_html( $term->slug ); ?></code></td>
								<td class="csk-num"><?php echo (int) $term->count; ?></td>
								<td class="csk-row-actions">
									<a href="<?php echo esc_url( Router::url( 'categorias' ) . '?edit=' . $term->term_id ); ?>" class="csk-link"><?php esc_html_e( 'Editar', 'clubesmk-painel' ); ?></a>
									<form method="post" action="" style="display:inline;" onsubmit="return confirm('<?php esc_attr_e( 'Excluir esta categoria?', 'clubesmk-painel' ); ?>');">
										<?php echo Actions::form_fields( 'category_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $term->term_id ); ?>">
										<button type="submit" class="csk-link-btn"><?php esc_html_e( 'Excluir', 'clubesmk-painel' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<aside class="csk-stack">
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title">
					<?php echo $editing ? esc_html__( 'Editar categoria', 'clubesmk-painel' ) : esc_html__( 'Nova categoria', 'clubesmk-painel' ); ?>
				</h3>
				<?php if ( $editing ) : ?>
					<a href="<?php echo esc_url( Router::url( 'categorias' ) ); ?>" class="csk-card__link"><?php esc_html_e( 'Cancelar', 'clubesmk-painel' ); ?></a>
				<?php endif; ?>
			</header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form">
					<?php echo Actions::form_fields( 'category_save' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( $editing ) : ?>
						<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $editing->term_id ); ?>">
					<?php endif; ?>

					<label class="csk-field">
						<span><?php esc_html_e( 'Nome', 'clubesmk-painel' ); ?> *</span>
						<input type="text" name="name" required value="<?php echo esc_attr( $editing ? $editing->name : '' ); ?>" class="csk-input">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Slug (URL)', 'clubesmk-painel' ); ?></span>
						<input type="text" name="slug" value="<?php echo esc_attr( $editing ? $editing->slug : '' ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'gerado automaticamente se vazio', 'clubesmk-painel' ); ?>">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Categoria pai', 'clubesmk-painel' ); ?></span>
						<select name="parent" class="csk-select">
							<option value="0"><?php esc_html_e( '— nenhuma —', 'clubesmk-painel' ); ?></option>
							<?php foreach ( $categories as $term ) :
								if ( $editing && $term->term_id === $editing->term_id ) {
									continue;
								}
								?>
								<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( $term->term_id, $editing ? $editing->parent : 0 ); ?>>
									<?php echo esc_html( $term->name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Descrição', 'clubesmk-painel' ); ?></span>
						<textarea name="description" rows="3" class="csk-textarea"><?php echo esc_textarea( $editing ? $editing->description : '' ); ?></textarea>
					</label>

					<button type="submit" class="csk-btn csk-btn--primary" style="width:100%;">
						<?php echo $editing ? esc_html__( 'Salvar', 'clubesmk-painel' ) : esc_html__( 'Criar', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>
	</aside>
</div>
