<?php
/**
 * Lista de pedidos.
 *
 * @package ClubesmkPainel
 *
 * @var array $ctx
 */

use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$orders   = $ctx['orders'];
$total    = (int) $ctx['total'];
$page     = (int) $ctx['page'];
$per_page = (int) $ctx['per_page'];
$status   = (string) $ctx['status'];
$search   = (string) $ctx['search'];
$pages    = (int) max( 1, ceil( $total / $per_page ) );

$status_tabs = [
	'any'        => __( 'Todos', 'clubesmk-painel' ),
	'pending'    => __( 'Aguardando', 'clubesmk-painel' ),
	'processing' => __( 'Em andamento', 'clubesmk-painel' ),
	'on-hold'    => __( 'Em espera', 'clubesmk-painel' ),
	'completed'  => __( 'Concluídos', 'clubesmk-painel' ),
	'cancelled'  => __( 'Cancelados', 'clubesmk-painel' ),
];
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Pedidos', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: total */
				esc_html( _n( '%d pedido encontrado', '%d pedidos encontrados', $total, 'clubesmk-painel' ) ),
				$total
			);
			?>
		</p>
	</div>
</header>

<form class="csk-filters" method="get" action="<?php echo esc_url( Router::url( 'pedidos' ) ); ?>">
	<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
	<div class="csk-search">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
			<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
		</svg>
		<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Buscar por nº, e-mail, nome…', 'clubesmk-painel' ); ?>">
	</div>
	<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Buscar', 'clubesmk-painel' ); ?></button>
</form>

<nav class="csk-tabs" aria-label="<?php esc_attr_e( 'Filtrar por status', 'clubesmk-painel' ); ?>">
	<?php foreach ( $status_tabs as $key => $label ) :
		$is_active = $key === $status;
		$args      = [ 'status' => $key ];
		if ( $search !== '' ) {
			$args['q'] = $search;
		}
		$href = Router::url( 'pedidos' ) . ( ! empty( $args ) ? '?' . http_build_query( $args ) : '' );
		?>
		<a href="<?php echo esc_url( $href ); ?>" class="csk-tab <?php echo $is_active ? 'is-active' : ''; ?>">
			<?php echo esc_html( $label ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<section class="csk-card csk-card--flush">
	<?php if ( empty( $orders ) ) : ?>
		<div class="csk-empty">
			<div class="csk-empty__icon">📭</div>
			<h3><?php esc_html_e( 'Nenhum pedido bate com esse filtro', 'clubesmk-painel' ); ?></h3>
			<p><?php esc_html_e( 'Ajuste os filtros ou tente outro termo de busca.', 'clubesmk-painel' ); ?></p>
		</div>
	<?php else : ?>
		<div class="csk-table-wrap">
			<table class="csk-table csk-table--clickable">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Pedido', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Cliente', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Pagamento', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Status', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Total', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Quando', 'clubesmk-painel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $orders as $order ) :
						$badge = Formatters::order_status_badge( $order->get_status() );
						$name  = trim( $order->get_formatted_billing_full_name() );
						$href  = Router::url( 'pedidos/' . $order->get_id() );
						?>
						<tr onclick="window.location='<?php echo esc_js( $href ); ?>'">
							<td><a class="csk-link" href="<?php echo esc_url( $href ); ?>">#<?php echo esc_html( (string) $order->get_order_number() ); ?></a></td>
							<td><?php echo esc_html( $name !== '' ? $name : __( 'Sem nome', 'clubesmk-painel' ) ); ?></td>
							<td class="csk-muted"><?php echo esc_html( $order->get_payment_method_title() ?: '—' ); ?></td>
							<td><span class="csk-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span></td>
							<td class="csk-num"><?php echo esc_html( Formatters::money( (float) $order->get_total() ) ); ?></td>
							<td class="csk-muted"><?php echo esc_html( Formatters::relative_time( $order->get_date_created() ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $pages > 1 ) : ?>
			<nav class="csk-pagination">
				<?php
				$build = function ( int $p ) use ( $status, $search ): string {
					$args = [];
					if ( $status !== 'any' ) {
						$args['status'] = $status;
					}
					if ( $search !== '' ) {
						$args['q'] = $search;
					}
					if ( $p > 1 ) {
						$args['p'] = $p;
					}
					return Router::url( 'pedidos' ) . ( ! empty( $args ) ? '?' . http_build_query( $args ) : '' );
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
</section>
