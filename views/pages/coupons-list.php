<?php
/**
 * Lista de cupons.
 *
 * @package ClubesmkPainel
 *
 * @var array $ctx
 */

use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$coupons = $ctx['coupons'];
$total   = (int) $ctx['total'];
$page    = (int) $ctx['page'];
$per_page = (int) $ctx['per_page'];
$search  = (string) $ctx['search'];
$pages   = (int) max( 1, ceil( $total / $per_page ) );
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Cupons', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: total */
				esc_html( _n( '%d cupom cadastrado', '%d cupons cadastrados', $total, 'clubesmk-painel' ) ),
				$total
			);
			?>
		</p>
	</div>
	<div class="csk-page-actions">
		<a href="<?php echo esc_url( Router::url( 'cupons/novo' ) ); ?>" class="csk-btn csk-btn--primary">+ <?php esc_html_e( 'Novo cupom', 'clubesmk-painel' ); ?></a>
	</div>
</header>

<form class="csk-filters" method="get" action="<?php echo esc_url( Router::url( 'cupons' ) ); ?>">
	<div class="csk-search">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
			<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
		</svg>
		<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Buscar por código…', 'clubesmk-painel' ); ?>">
	</div>
	<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Buscar', 'clubesmk-painel' ); ?></button>
</form>

<section class="csk-card csk-card--flush">
	<?php if ( empty( $coupons ) ) : ?>
		<div class="csk-empty">
			<div class="csk-empty__icon">🎟️</div>
			<h3><?php esc_html_e( 'Nenhum cupom ainda', 'clubesmk-painel' ); ?></h3>
			<p><?php esc_html_e( 'Crie cupons de desconto pra suas campanhas.', 'clubesmk-painel' ); ?></p>
			<a href="<?php echo esc_url( Router::url( 'cupons/novo' ) ); ?>" class="csk-btn csk-btn--primary">+ <?php esc_html_e( 'Criar cupom', 'clubesmk-painel' ); ?></a>
		</div>
	<?php else : ?>
		<div class="csk-table-wrap">
			<table class="csk-table csk-table--clickable">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Código', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Tipo', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Valor', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Usos', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Validade', 'clubesmk-painel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $coupons as $coupon ) :
						$href  = Router::url( 'cupons/' . $coupon->get_id() );
						$type  = $coupon->get_discount_type();
						$type_label = wc_get_coupon_type( $type ) ?: $type;
						$amount = (float) $coupon->get_amount();
						$amount_str = $type === 'percent' ? number_format_i18n( $amount, 2 ) . '%' : Formatters::money( $amount );
						$used  = (int) $coupon->get_usage_count();
						$limit = $coupon->get_usage_limit();
						$expiry = $coupon->get_date_expires();
						?>
						<tr onclick="window.location='<?php echo esc_js( $href ); ?>'">
							<td><a class="csk-link" href="<?php echo esc_url( $href ); ?>"><code><?php echo esc_html( $coupon->get_code() ); ?></code></a></td>
							<td><?php echo esc_html( $type_label ); ?></td>
							<td class="csk-num"><strong><?php echo esc_html( $amount_str ); ?></strong></td>
							<td class="csk-num"><?php echo esc_html( $used . ( $limit ? ' / ' . $limit : '' ) ); ?></td>
							<td class="csk-muted">
								<?php
								if ( $expiry ) {
									$expired = $expiry->getTimestamp() < time();
									echo '<span style="color:' . ( $expired ? '#dc2626' : 'inherit' ) . '">';
									echo esc_html( wp_date( 'd/m/Y', $expiry->getTimestamp() ) );
									echo '</span>';
								} else {
									echo '—';
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $pages > 1 ) : ?>
			<nav class="csk-pagination">
				<?php
				$build = function ( int $p ) use ( $search ): string {
					$args = [];
					if ( $search !== '' ) { $args['q'] = $search; }
					if ( $p > 1 ) { $args['p'] = $p; }
					return Router::url( 'cupons' ) . ( ! empty( $args ) ? '?' . http_build_query( $args ) : '' );
				};
				?>
				<?php if ( $page > 1 ) : ?>
					<a href="<?php echo esc_url( $build( $page - 1 ) ); ?>" class="csk-btn csk-btn--ghost">← <?php esc_html_e( 'Anterior', 'clubesmk-painel' ); ?></a>
				<?php endif; ?>
				<span class="csk-pagination__info"><?php printf( esc_html__( 'Página %1$d de %2$d', 'clubesmk-painel' ), $page, $pages ); ?></span>
				<?php if ( $page < $pages ) : ?>
					<a href="<?php echo esc_url( $build( $page + 1 ) ); ?>" class="csk-btn csk-btn--ghost"><?php esc_html_e( 'Próxima', 'clubesmk-painel' ); ?> →</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</section>
