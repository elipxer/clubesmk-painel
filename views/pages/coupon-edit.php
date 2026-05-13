<?php
/**
 * Editar/criar cupom.
 *
 * @package ClubesmkPainel
 *
 * @var array{coupon: ?\WC_Coupon} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$coupon = $ctx['coupon'] ?? null;

if ( ! $coupon ) {
	?>
	<div class="csk-empty">
		<div class="csk-empty__icon">🤔</div>
		<h2><?php esc_html_e( 'Cupom não encontrado', 'clubesmk-painel' ); ?></h2>
		<a href="<?php echo esc_url( Router::url( 'cupons' ) ); ?>" class="csk-btn csk-btn--primary">← <?php esc_html_e( 'Voltar', 'clubesmk-painel' ); ?></a>
	</div>
	<?php
	return;
}

$is_new       = $coupon->get_id() === 0;
$expires      = $coupon->get_date_expires();
$expires_iso  = $expires ? wp_date( 'Y-m-d', $expires->getTimestamp() ) : '';
$discount_types = wc_get_coupon_types();
?>
<header class="csk-page-head">
	<div>
		<a href="<?php echo esc_url( Router::url( 'cupons' ) ); ?>" class="csk-back">← <?php esc_html_e( 'Cupons', 'clubesmk-painel' ); ?></a>
		<h2 class="csk-page-title">
			<?php echo $is_new ? esc_html__( 'Novo cupom', 'clubesmk-painel' ) : esc_html( strtoupper( $coupon->get_code() ) ); ?>
		</h2>
	</div>
	<?php if ( ! $is_new ) : ?>
		<div class="csk-page-actions">
			<form method="post" action="" onsubmit="return confirm('<?php esc_attr_e( 'Excluir este cupom?', 'clubesmk-painel' ); ?>');" style="display:inline;">
				<?php echo Actions::form_fields( 'coupon_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="coupon_id" value="<?php echo esc_attr( (string) $coupon->get_id() ); ?>">
				<button type="submit" class="csk-btn csk-btn--ghost csk-btn--danger">🗑 <?php esc_html_e( 'Excluir', 'clubesmk-painel' ); ?></button>
			</form>
		</div>
	<?php endif; ?>
</header>

<form method="post" action="" class="csk-form">
	<?php echo Actions::form_fields( 'coupon_save' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<input type="hidden" name="coupon_id" value="<?php echo esc_attr( (string) $coupon->get_id() ); ?>">

	<div class="csk-grid csk-grid--2-aside">
		<section class="csk-card">
			<div class="csk-card__body">
				<label class="csk-field">
					<span><?php esc_html_e( 'Código do cupom', 'clubesmk-painel' ); ?> *</span>
					<input type="text" name="code" required value="<?php echo esc_attr( $coupon->get_code() ); ?>" class="csk-input" placeholder="ex.: PROMO10" style="text-transform:uppercase;">
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'Tipo de desconto', 'clubesmk-painel' ); ?></span>
					<select name="discount_type" class="csk-select">
						<?php foreach ( $discount_types as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $coupon->get_discount_type() ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'Valor (R$ ou %)', 'clubesmk-painel' ); ?></span>
					<input type="text" inputmode="decimal" name="amount" value="<?php echo esc_attr( $coupon->get_amount() ); ?>" class="csk-input" placeholder="0,00">
				</label>

				<label class="csk-field">
					<span><?php esc_html_e( 'Descrição (interna)', 'clubesmk-painel' ); ?></span>
					<textarea name="description" rows="3" class="csk-textarea"><?php echo esc_textarea( $coupon->get_description() ); ?></textarea>
				</label>
			</div>
		</section>

		<aside class="csk-stack">
			<section class="csk-card">
				<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Restrições', 'clubesmk-painel' ); ?></h3></header>
				<div class="csk-card__body">
					<label class="csk-field">
						<span><?php esc_html_e( 'Validade', 'clubesmk-painel' ); ?></span>
						<input type="date" name="expiry_date" value="<?php echo esc_attr( $expires_iso ); ?>" class="csk-input">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Limite de usos', 'clubesmk-painel' ); ?></span>
						<input type="number" step="1" min="0" name="usage_limit" value="<?php echo esc_attr( (string) ( $coupon->get_usage_limit() ?: '' ) ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'sem limite', 'clubesmk-painel' ); ?>">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Valor mínimo do pedido (R$)', 'clubesmk-painel' ); ?></span>
						<input type="text" inputmode="decimal" name="minimum_amount" value="<?php echo esc_attr( $coupon->get_minimum_amount() ); ?>" class="csk-input" placeholder="0,00">
					</label>

					<label class="csk-checkbox" style="margin-top:8px;">
						<input type="checkbox" name="individual_use" value="1" <?php checked( $coupon->get_individual_use() ); ?>>
						<span><?php esc_html_e( 'Uso individual (não combina com outros cupons)', 'clubesmk-painel' ); ?></span>
					</label>

					<label class="csk-checkbox">
						<input type="checkbox" name="free_shipping" value="1" <?php checked( $coupon->get_free_shipping() ); ?>>
						<span><?php esc_html_e( 'Liberar frete grátis', 'clubesmk-painel' ); ?></span>
					</label>
				</div>
			</section>

			<button type="submit" class="csk-btn csk-btn--primary" style="width:100%;">
				<?php echo $is_new ? esc_html__( 'Criar cupom', 'clubesmk-painel' ) : esc_html__( 'Salvar', 'clubesmk-painel' ); ?>
			</button>
		</aside>
	</div>
</form>
