<?php
/**
 * Avaliações de produto: moderar (aprovar/reprovar/spam/excluir).
 *
 * @package ClubesmkPainel
 *
 * @var array $ctx
 */

use ClubesmkPainel\Actions;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$comments = $ctx['comments'];
$total    = (int) $ctx['total'];
$page     = (int) $ctx['page'];
$per_page = (int) $ctx['per_page'];
$status   = (string) $ctx['status'];
$pages    = (int) max( 1, ceil( $total / $per_page ) );

$tabs = [
	'all'      => __( 'Todas', 'clubesmk-painel' ),
	'pending'  => __( 'Aguardando', 'clubesmk-painel' ),
	'approved' => __( 'Aprovadas', 'clubesmk-painel' ),
	'spam'     => __( 'Spam', 'clubesmk-painel' ),
];
?>
<header class="csk-page-head">
	<div>
		<h2 class="csk-page-title"><?php esc_html_e( 'Avaliações', 'clubesmk-painel' ); ?></h2>
		<p class="csk-page-sub">
			<?php
			printf(
				/* translators: %d: total */
				esc_html( _n( '%d avaliação nesta visão', '%d avaliações nesta visão', $total, 'clubesmk-painel' ) ),
				$total
			);
			?>
		</p>
	</div>
</header>

<nav class="csk-tabs">
	<?php foreach ( $tabs as $key => $label ) : ?>
		<a href="<?php echo esc_url( Router::url( 'avaliacoes' ) . '?status=' . $key ); ?>" class="csk-tab <?php echo $status === $key ? 'is-active' : ''; ?>">
			<?php echo esc_html( $label ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<?php if ( empty( $comments ) ) : ?>
	<section class="csk-card">
		<div class="csk-empty">
			<div class="csk-empty__icon">⭐</div>
			<h3><?php esc_html_e( 'Nenhuma avaliação aqui', 'clubesmk-painel' ); ?></h3>
		</div>
	</section>
<?php else : ?>
	<section class="csk-stack">
		<?php foreach ( $comments as $c ) :
			/** @var \WP_Comment $c */
			$rating  = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			$product = wc_get_product( $c->comment_post_ID );
			$is_pending = $c->comment_approved !== '1';
			?>
			<article class="csk-review <?php echo $is_pending ? 'is-pending' : ''; ?>">
				<header class="csk-review__head">
					<div>
						<div class="csk-review__author">
							<strong><?php echo esc_html( $c->comment_author ); ?></strong>
							<?php if ( $c->comment_author_email ) : ?>
								<span class="csk-muted">· <?php echo esc_html( $c->comment_author_email ); ?></span>
							<?php endif; ?>
						</div>
						<div class="csk-review__meta">
							<?php if ( $rating > 0 ) : ?>
								<span class="csk-stars" aria-label="<?php echo esc_attr( $rating . ' de 5' ); ?>">
									<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
										<?php echo $i <= $rating ? '★' : '☆'; ?>
									<?php endfor; ?>
								</span>
							<?php endif; ?>
							<?php if ( $product ) : ?>
								·
								<a href="<?php echo esc_url( Router::url( 'produtos/' . $product->get_id() ) ); ?>" class="csk-link">
									<?php echo esc_html( $product->get_name() ); ?>
								</a>
							<?php endif; ?>
							·
							<span class="csk-muted"><?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( $c->comment_date ) ) ); ?></span>
						</div>
					</div>
					<?php if ( $is_pending ) : ?>
						<span class="csk-badge csk-badge--pending"><?php esc_html_e( 'Aguardando', 'clubesmk-painel' ); ?></span>
					<?php endif; ?>
				</header>
				<div class="csk-review__body">
					<?php echo wp_kses_post( wpautop( $c->comment_content ) ); ?>
				</div>
				<footer class="csk-review__actions">
					<?php $form = function( string $op, string $label, string $extra_class = '' ) use ( $c ) { ?>
						<form method="post" action="" style="display:inline;">
							<?php echo Actions::form_fields( 'review_moderate' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="comment_id" value="<?php echo esc_attr( (string) $c->comment_ID ); ?>">
							<input type="hidden" name="op" value="<?php echo esc_attr( $op ); ?>">
							<button type="submit" class="csk-btn csk-btn--ghost <?php echo esc_attr( $extra_class ); ?>"><?php echo esc_html( $label ); ?></button>
						</form>
					<?php };
					if ( $is_pending ) {
						$form( 'approve', __( 'Aprovar', 'clubesmk-painel' ), 'csk-btn--success' );
					} else {
						$form( 'unapprove', __( 'Reter', 'clubesmk-painel' ), '' );
					}
					$form( 'spam', __( 'Spam', 'clubesmk-painel' ), '' );
					$form( 'trash', __( 'Excluir', 'clubesmk-painel' ), 'csk-btn--danger' );
					?>
				</footer>
			</article>
		<?php endforeach; ?>
	</section>

	<?php if ( $pages > 1 ) : ?>
		<nav class="csk-pagination">
			<?php
			$build = function ( int $p ) use ( $status ): string {
				$args = [ 'status' => $status ];
				if ( $p > 1 ) { $args['p'] = $p; }
				return Router::url( 'avaliacoes' ) . '?' . http_build_query( $args );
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
