<?php
/**
 * Home do painel: KPIs + pedidos recentes.
 *
 * @package ClubesmkPainel
 *
 * @var array{kpis: array, recent_orders: \WC_Order[]} $ctx
 */

use ClubesmkPainel\Auth;
use ClubesmkPainel\Formatters;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$kpis    = $ctx['kpis'];
$recent  = $ctx['recent_orders'];
$daily   = $ctx['daily_sales'] ?? [];
$user    = Auth::current_display_name();
$hour    = (int) wp_date( 'H' );
$greeting = $hour < 12 ? __( 'Bom dia', 'clubesmk-painel' ) : ( $hour < 18 ? __( 'Boa tarde', 'clubesmk-painel' ) : __( 'Boa noite', 'clubesmk-painel' ) );

$kpi_cards = [
	[
		'label' => __( 'Vendas hoje', 'clubesmk-painel' ),
		'value' => Formatters::money( (float) $kpis['sales_today'] ),
		'hint'  => __( 'Pedidos pagos ou em andamento', 'clubesmk-painel' ),
		'tone'  => 'primary',
	],
	[
		'label' => __( 'Vendas 7 dias', 'clubesmk-painel' ),
		'value' => Formatters::money( (float) $kpis['sales_7d'] ),
		'hint'  => __( 'Soma da última semana', 'clubesmk-painel' ),
		'tone'  => 'neutral',
	],
	[
		'label' => __( 'Vendas 30 dias', 'clubesmk-painel' ),
		'value' => Formatters::money( (float) $kpis['sales_30d'] ),
		'hint'  => __( 'Soma do último mês', 'clubesmk-painel' ),
		'tone'  => 'neutral',
	],
	[
		'label' => __( 'Ticket médio', 'clubesmk-painel' ),
		'value' => Formatters::money( (float) $kpis['avg_ticket_30d'] ),
		'hint'  => __( 'Média dos últimos 30 dias', 'clubesmk-painel' ),
		'tone'  => 'neutral',
	],
];
?>
<header class="csk-page-head">
	<div>
		<p class="csk-eyebrow"><?php echo esc_html( wp_date( 'l, d \\d\\e F' ) ); ?></p>
		<h2 class="csk-page-title"><?php echo esc_html( $greeting . ', ' . $user ); ?> 👋</h2>
		<p class="csk-page-sub"><?php esc_html_e( 'Esse é o resumo da loja. Toque num card pra ver mais.', 'clubesmk-painel' ); ?></p>
	</div>
	<div class="csk-page-actions">
		<a href="<?php echo esc_url( Router::url( 'pedidos?status=processing' ) ); ?>" class="csk-btn csk-btn--ghost">
			<?php
			printf(
				/* translators: %d: count */
				esc_html( _n( '%d pedido em andamento', '%d pedidos em andamento', (int) $kpis['pending_count'], 'clubesmk-painel' ) ),
				(int) $kpis['pending_count']
			);
			?>
		</a>
		<a href="<?php echo esc_url( Router::url( 'produtos' ) ); ?>" class="csk-btn csk-btn--primary">
			<?php esc_html_e( 'Ver produtos', 'clubesmk-painel' ); ?>
		</a>
	</div>
</header>

<section class="csk-grid csk-grid--kpi">
	<?php foreach ( $kpi_cards as $card ) : ?>
		<article class="csk-kpi csk-kpi--<?php echo esc_attr( $card['tone'] ); ?>">
			<p class="csk-kpi__label"><?php echo esc_html( $card['label'] ); ?></p>
			<p class="csk-kpi__value"><?php echo esc_html( $card['value'] ); ?></p>
			<p class="csk-kpi__hint"><?php echo esc_html( $card['hint'] ); ?></p>
		</article>
	<?php endforeach; ?>
</section>

<?php
// =========================================================
// Gráfico SVG de vendas dos últimos 30 dias
// =========================================================
if ( ! empty( $daily ) ) :
	$values = array_values( $daily );
	$labels = array_keys( $daily );
	$max    = max( $values );
	$max    = $max > 0 ? $max : 1;
	$w      = 800;
	$h      = 160;
	$pad    = 8;
	$count  = count( $values );
	$step   = $count > 1 ? ( $w - $pad * 2 ) / ( $count - 1 ) : 0;

	$points = [];
	foreach ( $values as $i => $v ) {
		$x = $pad + $i * $step;
		$y = $h - $pad - ( $v / $max ) * ( $h - $pad * 2 );
		$points[] = [ $x, $y ];
	}

	$path = 'M ' . $points[0][0] . ' ' . $points[0][1];
	foreach ( array_slice( $points, 1 ) as $p ) {
		$path .= ' L ' . $p[0] . ' ' . $p[1];
	}
	$area = $path . ' L ' . $points[ $count - 1 ][0] . ' ' . ( $h - $pad ) . ' L ' . $points[0][0] . ' ' . ( $h - $pad ) . ' Z';

	$total_30d = array_sum( $values );
	$avg_daily = $total_30d / max( 1, $count );
?>
<section class="csk-card">
	<header class="csk-card__head">
		<h3 class="csk-card__title"><?php esc_html_e( 'Vendas dos últimos 30 dias', 'clubesmk-painel' ); ?></h3>
		<span class="csk-card__link" style="cursor:default;">
			<?php
			printf(
				/* translators: %s: avg daily sales */
				esc_html__( 'média/dia: %s', 'clubesmk-painel' ),
				esc_html( Formatters::money( $avg_daily ) )
			);
			?>
		</span>
	</header>
	<div class="csk-card__body" style="padding:8px 12px 12px;">
		<svg viewBox="0 0 <?php echo (int) $w; ?> <?php echo (int) $h; ?>" preserveAspectRatio="none" class="csk-sparkline" role="img" aria-label="<?php esc_attr_e( 'Gráfico de vendas dos últimos 30 dias', 'clubesmk-painel' ); ?>">
			<defs>
				<linearGradient id="csk-spark-grad" x1="0" x2="0" y1="0" y2="1">
					<stop offset="0%" stop-color="var(--csk-primary)" stop-opacity="0.28"/>
					<stop offset="100%" stop-color="var(--csk-primary)" stop-opacity="0"/>
				</linearGradient>
			</defs>
			<path d="<?php echo esc_attr( $area ); ?>" fill="url(#csk-spark-grad)"/>
			<path d="<?php echo esc_attr( $path ); ?>" fill="none" stroke="var(--csk-primary)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
			<?php foreach ( $points as $i => $p ) :
				if ( $values[ $i ] === 0.0 ) continue;
				?>
				<circle cx="<?php echo esc_attr( (string) $p[0] ); ?>" cy="<?php echo esc_attr( (string) $p[1] ); ?>" r="2.5" fill="var(--csk-primary)">
					<title><?php echo esc_html( wp_date( 'd/m', strtotime( $labels[ $i ] ) ) . ' — ' . Formatters::money( $values[ $i ] ) ); ?></title>
				</circle>
			<?php endforeach; ?>
		</svg>
	</div>
</section>
<?php endif; ?>

<?php if ( (int) $kpis['low_stock_count'] > 0 ) : ?>
	<section class="csk-alert">
		<span class="csk-alert__icon">⚠️</span>
		<div class="csk-alert__body">
			<strong>
				<?php
				printf(
					/* translators: %d: count */
					esc_html( _n( '%d produto com estoque baixo', '%d produtos com estoque baixo', (int) $kpis['low_stock_count'], 'clubesmk-painel' ) ),
					(int) $kpis['low_stock_count']
				);
				?>
			</strong>
			<p><?php esc_html_e( 'Reabasteça antes que esgote.', 'clubesmk-painel' ); ?></p>
		</div>
		<a href="<?php echo esc_url( Router::url( 'produtos' ) ); ?>" class="csk-alert__link">
			<?php esc_html_e( 'Ver produtos', 'clubesmk-painel' ); ?> →
		</a>
	</section>
<?php endif; ?>

<section class="csk-card">
	<header class="csk-card__head">
		<h3 class="csk-card__title"><?php esc_html_e( 'Pedidos recentes', 'clubesmk-painel' ); ?></h3>
		<a href="<?php echo esc_url( Router::url( 'pedidos' ) ); ?>" class="csk-card__link">
			<?php esc_html_e( 'Ver todos', 'clubesmk-painel' ); ?> →
		</a>
	</header>

	<?php if ( empty( $recent ) ) : ?>
		<div class="csk-empty csk-empty--inline">
			<div class="csk-empty__icon">📭</div>
			<p><?php esc_html_e( 'Nenhum pedido por enquanto.', 'clubesmk-painel' ); ?></p>
		</div>
	<?php else : ?>
		<div class="csk-table-wrap">
			<table class="csk-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Pedido', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Cliente', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Status', 'clubesmk-painel' ); ?></th>
						<th class="csk-num"><?php esc_html_e( 'Total', 'clubesmk-painel' ); ?></th>
						<th><?php esc_html_e( 'Quando', 'clubesmk-painel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent as $order ) :
						$badge = Formatters::order_status_badge( $order->get_status() );
						$name  = trim( $order->get_formatted_billing_full_name() );
						?>
						<tr>
							<td>
								<a class="csk-link" href="<?php echo esc_url( Router::url( 'pedidos/' . $order->get_id() ) ); ?>">
									#<?php echo esc_html( (string) $order->get_order_number() ); ?>
								</a>
							</td>
							<td><?php echo esc_html( $name !== '' ? $name : __( 'Sem nome', 'clubesmk-painel' ) ); ?></td>
							<td><span class="csk-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span></td>
							<td class="csk-num"><?php echo esc_html( Formatters::money( (float) $order->get_total() ) ); ?></td>
							<td class="csk-muted"><?php echo esc_html( Formatters::relative_time( $order->get_date_created() ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
