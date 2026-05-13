<?php
/**
 * Detalhe + edição completa de cliente.
 *
 * @package ClubesmkPainel
 *
 * @var array{customer: ?array} $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$customer = $ctx['customer'] ?? null;

if ( ! $customer ) {
	?>
	<div class="csk-empty">
		<div class="csk-empty__icon">🤔</div>
		<h2><?php esc_html_e( 'Cliente não encontrado', 'clubesmk-painel' ); ?></h2>
		<a href="<?php echo esc_url( Router::url( 'clientes' ) ); ?>" class="csk-btn csk-btn--primary">← <?php esc_html_e( 'Voltar', 'clubesmk-painel' ); ?></a>
	</div>
	<?php
	return;
}

$user     = $customer['user'];
$billing  = $customer['billing'];
$shipping = $customer['shipping'];
$orders   = $customer['orders'];
$initials = Formatters::initials( $user->display_name );

$billing_addr_lines = array_filter( [
	trim( ( $billing['first_name'] ?? '' ) . ' ' . ( $billing['last_name'] ?? '' ) ),
	$billing['address_1'] ?? '',
	$billing['address_2'] ?? '',
	trim( ( $billing['city'] ?? '' ) . ' / ' . ( $billing['state'] ?? '' ), '/ ' ),
	$billing['postcode'] ?? '',
] );

$shipping_addr_lines = array_filter( [
	trim( ( $shipping['first_name'] ?? '' ) . ' ' . ( $shipping['last_name'] ?? '' ) ),
	$shipping['address_1'] ?? '',
	$shipping['address_2'] ?? '',
	trim( ( $shipping['city'] ?? '' ) . ' / ' . ( $shipping['state'] ?? '' ), '/ ' ),
	$shipping['postcode'] ?? '',
] );
?>
<header class="csk-page-head">
	<div>
		<a href="<?php echo esc_url( Router::url( 'clientes' ) ); ?>" class="csk-back">← <?php esc_html_e( 'Clientes', 'clubesmk-painel' ); ?></a>
		<h2 class="csk-page-title">
			<div class="csk-avatar csk-avatar--initials" style="width:38px;height:38px;font-size:14px;"><?php echo esc_html( $initials ); ?></div>
			<?php echo esc_html( $user->display_name ?: $user->user_login ); ?>
		</h2>
		<p class="csk-page-sub">
			<a href="mailto:<?php echo esc_attr( $user->user_email ); ?>" class="csk-link"><?php echo esc_html( $user->user_email ); ?></a>
			<?php if ( ! empty( $billing['phone'] ) ) : ?> · <?php echo esc_html( $billing['phone'] ); ?><?php endif; ?>
		</p>
	</div>
</header>

<section class="csk-grid csk-grid--kpi">
	<div class="csk-kpi csk-kpi--primary">
		<p class="csk-kpi__label"><?php esc_html_e( 'Total gasto', 'clubesmk-painel' ); ?></p>
		<p class="csk-kpi__value"><?php echo esc_html( Formatters::money( (float) $customer['ltv'] ) ); ?></p>
		<p class="csk-kpi__hint"><?php esc_html_e( 'Soma de todos os pedidos', 'clubesmk-painel' ); ?></p>
	</div>
	<div class="csk-kpi">
		<p class="csk-kpi__label"><?php esc_html_e( 'Pedidos', 'clubesmk-painel' ); ?></p>
		<p class="csk-kpi__value"><?php echo (int) $customer['orders_count']; ?></p>
		<p class="csk-kpi__hint"><?php esc_html_e( 'Pedidos pagos ou em andamento', 'clubesmk-painel' ); ?></p>
	</div>
	<div class="csk-kpi">
		<p class="csk-kpi__label"><?php esc_html_e( 'Cliente desde', 'clubesmk-painel' ); ?></p>
		<p class="csk-kpi__value"><?php echo esc_html( wp_date( 'd/m/Y', strtotime( $user->user_registered ) ) ); ?></p>
		<p class="csk-kpi__hint"><?php echo esc_html( Formatters::relative_time( new \WC_DateTime( $user->user_registered ) ) ); ?></p>
	</div>
</section>

<div class="csk-grid csk-grid--2-aside">
	<section class="csk-card">
		<header class="csk-card__head"><h3 class="csk-card__title"><?php esc_html_e( 'Pedidos recentes', 'clubesmk-painel' ); ?></h3></header>
		<?php if ( empty( $orders ) ) : ?>
			<div class="csk-empty csk-empty--inline">
				<div class="csk-empty__icon">📭</div>
				<p><?php esc_html_e( 'Nenhum pedido feito ainda.', 'clubesmk-painel' ); ?></p>
			</div>
		<?php else : ?>
			<div class="csk-table-wrap">
				<table class="csk-table csk-table--clickable">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Pedido', 'clubesmk-painel' ); ?></th>
							<th><?php esc_html_e( 'Status', 'clubesmk-painel' ); ?></th>
							<th class="csk-num"><?php esc_html_e( 'Total', 'clubesmk-painel' ); ?></th>
							<th><?php esc_html_e( 'Quando', 'clubesmk-painel' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $orders as $o ) :
							$badge = Formatters::order_status_badge( $o->get_status() );
							$href  = Router::url( 'pedidos/' . $o->get_id() );
							?>
							<tr onclick="window.location='<?php echo esc_js( $href ); ?>'">
								<td><a class="csk-link" href="<?php echo esc_url( $href ); ?>">#<?php echo esc_html( (string) $o->get_order_number() ); ?></a></td>
								<td><span class="csk-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span></td>
								<td class="csk-num"><?php echo esc_html( Formatters::money( (float) $o->get_total() ) ); ?></td>
								<td class="csk-muted"><?php echo esc_html( Formatters::relative_time( $o->get_date_created() ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<aside class="csk-stack" x-data="{ tab: '' }">
		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Perfil', 'clubesmk-painel' ); ?></h3>
				<button type="button" class="csk-card__link" @click="tab = tab === 'profile' ? '' : 'profile'" :class="{ 'is-active': tab === 'profile' }">
					<?php esc_html_e( 'Editar', 'clubesmk-painel' ); ?>
				</button>
			</header>
			<div class="csk-card__body">
				<div x-show="tab !== 'profile'">
					<p><strong><?php echo esc_html( $user->display_name ?: $user->user_login ); ?></strong></p>
					<p class="csk-muted" style="margin:2px 0 0; font-size:13px;">@<?php echo esc_html( $user->user_login ); ?></p>
					<p style="margin:6px 0 0;"><a class="csk-link" href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a></p>
				</div>
				<form method="post" action="" x-show="tab === 'profile'" x-transition class="csk-form">
					<?php echo Actions::form_fields( 'customer_update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
					<label class="csk-field">
						<span><?php esc_html_e( 'Nome', 'clubesmk-painel' ); ?></span>
						<input type="text" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>" class="csk-input">
					</label>
					<label class="csk-field">
						<span><?php esc_html_e( 'Sobrenome', 'clubesmk-painel' ); ?></span>
						<input type="text" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>" class="csk-input">
					</label>
					<label class="csk-field">
						<span><?php esc_html_e( 'E-mail', 'clubesmk-painel' ); ?></span>
						<input type="email" name="user_email" value="<?php echo esc_attr( $user->user_email ); ?>" class="csk-input">
					</label>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:6px;"><?php esc_html_e( 'Salvar perfil', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>

		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Cobrança', 'clubesmk-painel' ); ?></h3>
				<button type="button" class="csk-card__link" @click="tab = tab === 'billing' ? '' : 'billing'" :class="{ 'is-active': tab === 'billing' }">
					<?php esc_html_e( 'Editar', 'clubesmk-painel' ); ?>
				</button>
			</header>
			<div class="csk-card__body">
				<div x-show="tab !== 'billing'">
					<?php if ( $billing_addr_lines ) : ?>
						<address>
							<?php foreach ( $billing_addr_lines as $line ) : ?>
								<?php echo esc_html( $line ); ?><br>
							<?php endforeach; ?>
						</address>
					<?php else : ?>
						<p class="csk-muted"><?php esc_html_e( 'Sem endereço de cobrança.', 'clubesmk-painel' ); ?></p>
					<?php endif; ?>
				</div>
				<form method="post" action="" x-show="tab === 'billing'" x-transition class="csk-form">
					<?php echo Actions::form_fields( 'customer_update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
					<?php
					$bill_fields = [
						'billing_first_name' => __( 'Nome', 'clubesmk-painel' ),
						'billing_last_name'  => __( 'Sobrenome', 'clubesmk-painel' ),
						'billing_phone'      => __( 'Telefone', 'clubesmk-painel' ),
						'billing_address_1'  => __( 'Endereço', 'clubesmk-painel' ),
						'billing_address_2'  => __( 'Complemento', 'clubesmk-painel' ),
						'billing_city'       => __( 'Cidade', 'clubesmk-painel' ),
						'billing_state'      => __( 'UF', 'clubesmk-painel' ),
						'billing_postcode'   => __( 'CEP', 'clubesmk-painel' ),
					];
					foreach ( $bill_fields as $k => $label ) :
						$meta_key = preg_replace( '/^billing_/', '', $k );
						?>
						<label class="csk-field">
							<span><?php echo esc_html( $label ); ?></span>
							<input type="text" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( (string) ( $billing[ $meta_key ] ?? '' ) ); ?>" class="csk-input">
						</label>
					<?php endforeach; ?>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:6px;"><?php esc_html_e( 'Salvar cobrança', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>

		<section class="csk-card">
			<header class="csk-card__head">
				<h3 class="csk-card__title"><?php esc_html_e( 'Entrega', 'clubesmk-painel' ); ?></h3>
				<button type="button" class="csk-card__link" @click="tab = tab === 'shipping' ? '' : 'shipping'" :class="{ 'is-active': tab === 'shipping' }">
					<?php esc_html_e( 'Editar', 'clubesmk-painel' ); ?>
				</button>
			</header>
			<div class="csk-card__body">
				<div x-show="tab !== 'shipping'">
					<?php if ( $shipping_addr_lines ) : ?>
						<address>
							<?php foreach ( $shipping_addr_lines as $line ) : ?>
								<?php echo esc_html( $line ); ?><br>
							<?php endforeach; ?>
						</address>
					<?php else : ?>
						<p class="csk-muted"><?php esc_html_e( 'Sem endereço de entrega.', 'clubesmk-painel' ); ?></p>
					<?php endif; ?>
				</div>
				<form method="post" action="" x-show="tab === 'shipping'" x-transition class="csk-form">
					<?php echo Actions::form_fields( 'customer_update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
					<?php
					$ship_fields = [
						'shipping_first_name' => __( 'Nome', 'clubesmk-painel' ),
						'shipping_last_name'  => __( 'Sobrenome', 'clubesmk-painel' ),
						'shipping_address_1'  => __( 'Endereço', 'clubesmk-painel' ),
						'shipping_address_2'  => __( 'Complemento', 'clubesmk-painel' ),
						'shipping_city'       => __( 'Cidade', 'clubesmk-painel' ),
						'shipping_state'      => __( 'UF', 'clubesmk-painel' ),
						'shipping_postcode'   => __( 'CEP', 'clubesmk-painel' ),
					];
					foreach ( $ship_fields as $k => $label ) :
						$meta_key = preg_replace( '/^shipping_/', '', $k );
						?>
						<label class="csk-field">
							<span><?php echo esc_html( $label ); ?></span>
							<input type="text" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( (string) ( $shipping[ $meta_key ] ?? '' ) ); ?>" class="csk-input">
						</label>
					<?php endforeach; ?>
					<button type="submit" class="csk-btn csk-btn--primary" style="margin-top:6px;"><?php esc_html_e( 'Salvar entrega', 'clubesmk-painel' ); ?></button>
				</form>
			</div>
		</section>
	</aside>
</div>
