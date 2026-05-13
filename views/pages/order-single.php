<?php
/**
 * Detalhe + edição completa de um pedido (HPOS).
 *
 * Cada seção tem seu próprio form POST → handler em Actions → redirect 303 + flash.
 * Endereços e "adicionar item" usam Alpine x-show pra colapsar/expandir.
 *
 * @package ClubesmkPainel
 *
 * @var array{order: ?\WC_Order, all_products: array} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$order = $ctx['order'] ?? null;

if ( ! $order ) {
	?>
	<div class="csk-empty">
		<div class="csk-empty__icon">🤔</div>
		<h2><?php esc_html_e( 'Pedido não encontrado', 'clubesmk-painel' ); ?></h2>
		<a href="<?php echo esc_url( Router::url( 'pedidos' ) ); ?>" class="csk-btn csk-btn--primary">← <?php esc_html_e( 'Voltar para pedidos', 'clubesmk-painel' ); ?></a>
	</div>
	<?php
	return;
}

$all_products   = $ctx['all_products'] ?? [];
$badge          = Formatters::order_status_badge( $order->get_status() );
$items          = $order->get_items();
$customer_id    = $order->get_customer_id();
$tracking       = (string) $order->get_meta( '_melhor_envio_tracking' );
$current_status = $order->get_status();
$status_options = wc_get_order_statuses();
$notes          = wc_get_order_notes( [ 'order_id' => $order->get_id() ] );
$used_coupons   = $order->get_coupon_codes();

$shipping_items = $order->get_items( 'shipping' );
$ship_first     = $shipping_items ? reset( $shipping_items ) : null;
$ship_total     = $ship_first ? (float) $ship_first->get_total() : (float) $order->get_shipping_total();
$ship_method    = $ship_first ? $ship_first->get_method_title() : (string) $order->get_shipping_method();

$billing_fields = [
	'first_name' => __( 'Nome', 'clubesmk-painel' ),
	'last_name'  => __( 'Sobrenome', 'clubesmk-painel' ),
	'email'      => __( 'E-mail', 'clubesmk-painel' ),
	'phone'      => __( 'Telefone', 'clubesmk-painel' ),
	'address_1'  => __( 'Endereço', 'clubesmk-painel' ),
	'address_2'  => __( 'Complemento', 'clubesmk-painel' ),
	'city'       => __( 'Cidade', 'clubesmk-painel' ),
	'state'      => __( 'UF', 'clubesmk-painel' ),
	'postcode'   => __( 'CEP', 'clubesmk-painel' ),
];
$shipping_fields = [
	'first_name' => __( 'Nome', 'clubesmk-painel' ),
	'last_name'  => __( 'Sobrenome', 'clubesmk-painel' ),
	'address_1'  => __( 'Endereço', 'clubesmk-painel' ),
	'address_2'  => __( 'Complemento', 'clubesmk-painel' ),
	'city'       => __( 'Cidade', 'clubesmk-painel' ),
	'state'      => __( 'UF', 'clubesmk-painel' ),
	'postcode'   => __( 'CEP', 'clubesmk-painel' ),
];
?>
<header class="csk-page-head">
	<div>
		<a href="<?php echo esc_url( Router::url( 'pedidos' ) ); ?>" class="csk-back">← <?php esc_html_e( 'Pedidos', 'clubesmk-painel' ); ?></a>
		<h2 class="csk-page-title">
			<?php
			printf(
				/* translators: %s: order number */
				esc_html__( 'Pedido #%s', 'clubesmk-painel' ),
				esc_html( (string) $order->get_order_number() )
			);
			?>
			<span class="csk-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
		</h2>
		<p class="csk-page-sub">
			<?php echo esc_html( Formatters::date_time( $order->get_date_created() ) ); ?>
			· <?php echo esc_html( $order->get_payment_method_title() ?: '—' ); ?>
		</p>
	</div>
	<div class="csk-page-actions">
		<form method="post" action="" style="display:inline;">
			<?php echo Actions::form_fields( 'order_recalculate' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
			<button type="submit" class="csk-btn csk-btn--ghost">🧮 <?php esc_html_e( 'Recalcular totais', 'clubesmk-painel' ); ?></button>
		</form>
		<form method="post" action="" style="display:inline;" onsubmit="return confirm('<?php esc_attr_e( 'Mover este pedido para a lixeira?', 'clubesmk-painel' ); ?>');">
			<?php echo Actions::form_fields( 'order_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
			<button type="submit" class="csk-btn csk-btn--ghost csk-btn--danger">🗑 <?php esc_html_e( 'Excluir', 'clubesmk-painel' ); ?></button>
		</form>
	</div>
</header>

<div class="csk-grid csk-grid--2-aside">
	<div class="csk-stack">
		<!-- =========================================================
		     ITENS (editáveis)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Itens', 'clubesmk-painel' ); ?></h3>
			</header>
			<div class="csk-table-wrap">
				<table class="csk-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Produto', 'clubesmk-painel' ); ?></th>
							<th class="csk-num" style="width:120px;"><?php esc_html_e( 'Qtd', 'clubesmk-painel' ); ?></th>
							<th class="csk-num"><?php esc_html_e( 'Subtotal', 'clubesmk-painel' ); ?></th>
							<th style="width:48px;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $items as $item_id => $item ) :
							/** @var \WC_Order_Item_Product $item */
							$product = $item->get_product();
							?>
							<tr>
								<td>
									<strong><?php echo esc_html( $item->get_name() ); ?></strong>
									<?php if ( $product && $product->get_sku() ) : ?>
										<br><span class="csk-muted">SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
									<?php endif; ?>
								</td>
								<td class="csk-num">
									<form method="post" action="" class="csk-inline-form">
										<?php echo Actions::form_fields( 'order_item_update_qty' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
										<input type="hidden" name="item_id" value="<?php echo esc_attr( (string) $item_id ); ?>">
										<input type="number" name="qty" min="1" step="1" value="<?php echo esc_attr( (string) $item->get_quantity() ); ?>" class="csk-input csk-input--inline" style="width:62px; text-align:right;">
										<button type="submit" class="csk-icon-btn" title="<?php esc_attr_e( 'Atualizar quantidade', 'clubesmk-painel' ); ?>">↻</button>
									</form>
								</td>
								<td class="csk-num"><?php echo esc_html( Formatters::money( (float) $item->get_total() ) ); ?></td>
								<td>
									<form method="post" action="" onsubmit="return confirm('<?php esc_attr_e( 'Remover este item?', 'clubesmk-painel' ); ?>');">
										<?php echo Actions::form_fields( 'order_item_remove' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
										<input type="hidden" name="item_id" value="<?php echo esc_attr( (string) $item_id ); ?>">
										<button type="submit" class="csk-icon-btn csk-icon-btn--danger" title="<?php esc_attr_e( 'Remover', 'clubesmk-painel' ); ?>">×</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<td colspan="2"><?php esc_html_e( 'Subtotal', 'clubesmk-painel' ); ?></td>
							<td class="csk-num" colspan="2"><?php echo esc_html( Formatters::money( (float) $order->get_subtotal() ) ); ?></td>
						</tr>
						<?php if ( ! empty( $used_coupons ) ) : ?>
							<tr>
								<td colspan="2">
									<?php esc_html_e( 'Cupons:', 'clubesmk-painel' ); ?>
									<?php foreach ( $used_coupons as $code ) : ?>
										<span class="csk-coupon-pill">
											<code><?php echo esc_html( strtoupper( $code ) ); ?></code>
											<form method="post" action="" style="display:inline;">
												<?php echo Actions::form_fields( 'order_remove_coupon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
												<input type="hidden" name="code" value="<?php echo esc_attr( $code ); ?>">
												<button type="submit" class="csk-coupon-pill__remove" title="<?php esc_attr_e( 'Remover cupom', 'clubesmk-painel' ); ?>">×</button>
											</form>
										</span>
									<?php endforeach; ?>
								</td>
								<td class="csk-num" colspan="2">− <?php echo esc_html( Formatters::money( (float) $order->get_total_discount() ) ); ?></td>
							</tr>
						<?php endif; ?>
						<tr>
							<td colspan="2">
								<?php esc_html_e( 'Frete', 'clubesmk-painel' ); ?>
								<?php if ( $ship_method ) : ?> · <span class="csk-muted"><?php echo esc_html( $ship_method ); ?></span><?php endif; ?>
							</td>
							<td class="csk-num" colspan="2"><?php echo esc_html( Formatters::money( $ship_total ) ); ?></td>
						</tr>
						<tr class="csk-table__total">
							<td colspan="2"><strong><?php esc_html_e( 'Total', 'clubesmk-painel' ); ?></strong></td>
							<td class="csk-num" colspan="2"><strong><?php echo esc_html( Formatters::money( (float) $order->get_total() ) ); ?></strong></td>
						</tr>
					</tfoot>
				</table>
			</div>

			<!-- Adicionar item -->
			<div class="csk-card__body" x-data="{ open: false }" style="border-top: 1px solid var(--csk-border-soft);">
				<button type="button" class="csk-btn csk-btn--ghost" @click="open = !open">
					<span x-text="open ? '−' : '+'"></span>
					<span><?php esc_html_e( 'Adicionar produto ao pedido', 'clubesmk-painel' ); ?></span>
				</button>
				<form method="post" action="" x-show="open" x-transition style="margin-top:12px;" class="csk-form-row">
					<?php echo Actions::form_fields( 'order_item_add' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<input type="text" list="csk-product-list-<?php echo esc_attr( (string) $order->get_id() ); ?>" name="_product_search" class="csk-input" placeholder="<?php esc_attr_e( 'Comece a digitar o nome…', 'clubesmk-painel' ); ?>" style="flex:1;" @change="
						const opts = document.querySelectorAll('#csk-product-list-<?php echo esc_attr( (string) $order->get_id() ); ?> option');
						const val = $event.target.value;
						let id = 0;
						opts.forEach(o => { if (o.value === val) id = parseInt(o.dataset.id); });
						$el.form.querySelector('input[name=product_id]').value = id;
					">
					<datalist id="csk-product-list-<?php echo esc_attr( (string) $order->get_id() ); ?>">
						<?php foreach ( $all_products as $p ) :
							$label = $p['name'] . ( $p['sku'] !== '' ? ' (' . $p['sku'] . ')' : '' );
							?>
							<option data-id="<?php echo esc_attr( (string) $p['id'] ); ?>" value="<?php echo esc_attr( $label ); ?>">R$ <?php echo esc_html( number_format_i18n( $p['price'], 2 ) ); ?></option>
						<?php endforeach; ?>
					</datalist>
					<input type="hidden" name="product_id" value="0">
					<input type="number" min="1" step="1" name="qty" value="1" class="csk-input" style="width:80px;">
					<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Adicionar', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     CUPOM (aplicar)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Aplicar cupom', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form-row">
					<?php echo Actions::form_fields( 'order_apply_coupon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<input type="text" name="code" class="csk-input" placeholder="<?php esc_attr_e( 'Código do cupom', 'clubesmk-painel' ); ?>" style="flex:1; text-transform:uppercase;">
					<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Aplicar', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     FRETE (editar valor + método)
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Editar frete', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form-row">
					<?php echo Actions::form_fields( 'order_update_shipping_total' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<input type="text" name="shipping_method" value="<?php echo esc_attr( $ship_method ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'Método (ex.: PAC, SEDEX)', 'clubesmk-painel' ); ?>" style="flex:2;">
					<input type="text" inputmode="decimal" name="shipping_total" value="<?php echo esc_attr( number_format( $ship_total, 2, ',', '' ) ); ?>" class="csk-input" placeholder="0,00" style="flex:1;">
					<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Salvar', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     ENDEREÇOS (collapse Alpine)
		     ========================================================= -->
		<section class="csk-card" x-data="{ tab: '' }">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Endereços', 'clubesmk-painel' ); ?></h3>
				<div style="display:flex; gap:6px;">
					<button type="button" class="csk-card__link" @click="tab = tab === 'billing' ? '' : 'billing'" :class="{ 'is-active': tab === 'billing' }">
						<?php esc_html_e( 'Editar cobrança', 'clubesmk-painel' ); ?>
					</button>
					<button type="button" class="csk-card__link" @click="tab = tab === 'shipping' ? '' : 'shipping'" :class="{ 'is-active': tab === 'shipping' }">
						<?php esc_html_e( 'Editar entrega', 'clubesmk-painel' ); ?>
					</button>
				</div>
			</header>
			<div class="csk-card__body">
				<div class="csk-grid csk-grid--2 csk-grid--tight" x-show="tab === ''">
					<div>
						<p class="csk-eyebrow"><?php esc_html_e( 'Cobrança', 'clubesmk-painel' ); ?></p>
						<address><?php echo wp_kses_post( $order->get_formatted_billing_address() ?: '—' ); ?></address>
						<?php if ( $order->get_billing_email() ) : ?>
							<p class="csk-muted" style="margin:6px 0 0;"><?php echo esc_html( $order->get_billing_email() ); ?></p>
						<?php endif; ?>
						<?php if ( $order->get_billing_phone() ) : ?>
							<p class="csk-muted" style="margin:2px 0 0;"><?php echo esc_html( $order->get_billing_phone() ); ?></p>
						<?php endif; ?>
					</div>
					<div>
						<p class="csk-eyebrow"><?php esc_html_e( 'Entrega', 'clubesmk-painel' ); ?></p>
						<address><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: '—' ); ?></address>
					</div>
				</div>

				<!-- Form Cobrança -->
				<form method="post" action="" x-show="tab === 'billing'" x-transition class="csk-form">
					<?php echo Actions::form_fields( 'order_update_billing' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<div class="csk-grid csk-grid--2 csk-grid--tight">
						<?php foreach ( $billing_fields as $key => $label ) :
							$getter = 'get_billing_' . $key;
							$value  = method_exists( $order, $getter ) ? $order->$getter() : '';
							?>
							<label class="csk-field">
								<span><?php echo esc_html( $label ); ?></span>
								<input type="text" name="billing_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" class="csk-input">
							</label>
						<?php endforeach; ?>
					</div>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:12px;">
						<?php esc_html_e( 'Salvar cobrança', 'clubesmk-painel' ); ?>
					</button>
				</form>

				<!-- Form Entrega -->
				<form method="post" action="" x-show="tab === 'shipping'" x-transition class="csk-form">
					<?php echo Actions::form_fields( 'order_update_shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<div class="csk-grid csk-grid--2 csk-grid--tight">
						<?php foreach ( $shipping_fields as $key => $label ) :
							$getter = 'get_shipping_' . $key;
							$value  = method_exists( $order, $getter ) ? $order->$getter() : '';
							?>
							<label class="csk-field">
								<span><?php echo esc_html( $label ); ?></span>
								<input type="text" name="shipping_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" class="csk-input">
							</label>
						<?php endforeach; ?>
					</div>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:12px;">
						<?php esc_html_e( 'Salvar entrega', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>

		<!-- =========================================================
		     NOTAS
		     ========================================================= -->
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Notas e histórico', 'clubesmk-painel' ); ?></h3>
			</header>
			<div class="csk-card__body">
				<form method="post" action="">
					<?php echo Actions::form_fields( 'order_add_note' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<textarea name="note" class="csk-textarea" rows="3" placeholder="<?php esc_attr_e( 'Adicionar uma nota…', 'clubesmk-painel' ); ?>" required></textarea>
					<div class="csk-form-row csk-form-row--split">
						<label class="csk-checkbox">
							<input type="checkbox" name="note_to_customer" value="1">
							<span><?php esc_html_e( 'Enviar como nota ao cliente (e-mail)', 'clubesmk-painel' ); ?></span>
						</label>
						<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Adicionar nota', 'clubesmk-painel' ); ?></button>
					</div>
				</form>

				<?php if ( ! empty( $notes ) ) : ?>
					<ul class="csk-notes">
						<?php foreach ( $notes as $note ) :
							$is_customer = ! empty( $note->customer_note );
							?>
							<li class="csk-notes__item <?php echo $is_customer ? 'is-customer' : 'is-internal'; ?>">
								<div class="csk-notes__meta">
									<span class="csk-notes__type">
										<?php echo $is_customer ? esc_html__( '✉️ Para o cliente', 'clubesmk-painel' ) : esc_html__( '🔒 Interna', 'clubesmk-painel' ); ?>
									</span>
									<span class="csk-notes__date"><?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( $note->date_created ) ) ); ?></span>
								</div>
								<div class="csk-notes__body"><?php echo wpautop( wp_kses_post( $note->content ) ); ?></div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="csk-muted" style="margin-top:14px;"><?php esc_html_e( 'Nenhuma nota ainda.', 'clubesmk-painel' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<aside class="csk-stack">
		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Status do pedido', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form">
					<?php echo Actions::form_fields( 'order_update_status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<select name="new_status" class="csk-select" style="width:100%;">
						<?php foreach ( $status_options as $key => $label ) :
							$key_clean = preg_replace( '/^wc-/', '', $key );
							?>
							<option value="<?php echo esc_attr( $key_clean ); ?>" <?php selected( $key_clean, $current_status ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="csk-btn csk-btn--primary" style="width:100%; margin-top:10px;">
						<?php esc_html_e( 'Salvar status', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>

		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Rastreio (Melhor Envio)', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<form method="post" action="" class="csk-form">
					<?php echo Actions::form_fields( 'order_update_tracking' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
					<input type="text" name="tracking" value="<?php echo esc_attr( $tracking ); ?>" class="csk-input" placeholder="<?php esc_attr_e( 'Ex.: BR123456789BR', 'clubesmk-painel' ); ?>">
					<button type="submit" class="csk-btn csk-btn--ghost" style="width:100%; margin-top:8px;">
						<?php esc_html_e( 'Salvar rastreio', 'clubesmk-painel' ); ?>
					</button>
				</form>
			</div>
		</section>

		<section class="csk-card">
			<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Cliente', 'clubesmk-painel' ); ?></h3></header>
			<div class="csk-card__body">
				<p><strong><?php echo esc_html( trim( $order->get_formatted_billing_full_name() ) ?: __( 'Sem nome', 'clubesmk-painel' ) ); ?></strong></p>
				<?php if ( $order->get_billing_email() ) : ?>
					<p><a class="csk-link" href="mailto:<?php echo esc_attr( $order->get_billing_email() ); ?>"><?php echo esc_html( $order->get_billing_email() ); ?></a></p>
				<?php endif; ?>
				<?php if ( $order->get_billing_phone() ) : ?>
					<p class="csk-muted"><?php echo esc_html( $order->get_billing_phone() ); ?></p>
				<?php endif; ?>
				<?php if ( $customer_id > 0 ) : ?>
					<p style="margin-top:10px;">
						<a class="csk-link" href="<?php echo esc_url( Router::url( 'clientes/' . $customer_id ) ); ?>">
							<?php esc_html_e( 'Ver ficha completa', 'clubesmk-painel' ); ?> →
						</a>
					</p>
				<?php endif; ?>
			</div>
		</section>
	</aside>
</div>
