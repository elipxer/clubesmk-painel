<?php
/**
 * Lista de clientes (role customer).
 *
 * @package ClubesmkPainel
 *
 * @var array $ctx
 */

use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$customers = $ctx['customers'];
$total     = (int) $ctx['total'];
$page      = (int) $ctx['page'];
$per_page  = (int) $ctx['per_page'];
$search    = (string) $ctx['search'];
$pages     = (int) max( 1, ceil( $total / $per_page ) );
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Clientes', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: total */
				esc_html( _n( '%d cliente cadastrado', '%d clientes cadastrados', $total, 'clubesmk-painel' ) ),
				$total
			);
			?>
		</p>
	</div>
</header>

<form class="csk-filters" method="get" action="<?php echo esc_url( Router::url( 'clientes' ) ); ?>">
	<div class="csk-search">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
			<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
		</svg>
		<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Buscar por nome ou e-mail…', 'clubesmk-painel' ); ?>">
	</div>
	<button type="submit" class="csk-btn csk-btn--primary"><?php esc_html_e( 'Buscar', 'clubesmk-painel' ); ?></button>
</form>

<section class="csk-card csk-card--flush">
	<?php if ( empty( $customers ) ) : ?>
		<div class="csk-empty">
			<div class="csk-empty__icon">👤</div>
			<h3><?php esc_html_e( 'Nenhum cliente encontrado', 'clubesmk-painel' ); ?></h3>
		</div>
	<?php else : ?>
		<div class="csk-table-wrap">
			<table class="csk-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Cliente', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'E-mail', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Pedidos', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Total gasto', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Último pedido', 'clubesmk-painel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $customers as $row ) :
						$user     = $row['user'];
						$initials = Formatters::initials( $user->display_name );
						?>
						<tr>
							<td>
								<div class="csk-customer-cell">
									<div class="csk-avatar csk-avatar--initials csk-avatar--sm"><?php echo esc_html( $initials ); ?></div>
									<div>
										<strong><?php echo esc_html( $user->display_name ?: $user->user_login ); ?></strong>
										<?php if ( $user->user_login !== $user->display_name ) : ?>
											<br><span class="csk-muted">@<?php echo esc_html( $user->user_login ); ?></span>
										<?php endif; ?>
									</div>
								</div>
							</td>
							<td>
								<a class="csk-link" href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a>
							</td>
							<td class="csk-num"><?php echo (int) $row['orders_count']; ?></td>
							<td class="csk-num"><?php echo esc_html( Formatters::money( (float) $row['ltv'] ) ); ?></td>
							<td class="csk-muted"><?php echo esc_html( Formatters::date_short( $row['last_order'] ) ); ?></td>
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
					if ( $search !== '' ) {
						$args['q'] = $search;
					}
					if ( $p > 1 ) {
						$args['p'] = $p;
					}
					return Router::url( 'clientes' ) . ( ! empty( $args ) ? '?' . http_build_query( $args ) : '' );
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
