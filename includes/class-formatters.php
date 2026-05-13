<?php
/**
 * Helpers puros de formatação (moeda, datas, status, iniciais).
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Formatters {

	public static function money( float $value ): string {
		if ( function_exists( 'wc_price' ) ) {
			return wp_strip_all_tags( wc_price( $value ) );
		}
		return 'R$ ' . number_format_i18n( $value, 2 );
	}

	public static function date_short( ?\WC_DateTime $dt ): string {
		if ( ! $dt ) {
			return '—';
		}
		return wp_date( 'd/m/Y', $dt->getTimestamp() );
	}

	public static function date_time( ?\WC_DateTime $dt ): string {
		if ( ! $dt ) {
			return '—';
		}
		return wp_date( 'd/m/Y H:i', $dt->getTimestamp() );
	}

	public static function relative_time( ?\WC_DateTime $dt ): string {
		if ( ! $dt ) {
			return '—';
		}
		$diff = time() - $dt->getTimestamp();
		if ( $diff < 60 ) {
			return __( 'agora há pouco', 'clubesmk-painel' );
		}
		return sprintf(
			/* translators: %s: human time diff */
			__( 'há %s', 'clubesmk-painel' ),
			human_time_diff( $dt->getTimestamp(), time() )
		);
	}

	/**
	 * Retorna [class, label] para um status de pedido WC.
	 */
	public static function order_status_badge( string $status ): array {
		$map = [
			'pending'    => [ 'pending',    __( 'Aguardando', 'clubesmk-painel' ) ],
			'processing' => [ 'processing', __( 'Em andamento', 'clubesmk-painel' ) ],
			'on-hold'    => [ 'hold',       __( 'Em espera', 'clubesmk-painel' ) ],
			'completed'  => [ 'completed',  __( 'Concluído', 'clubesmk-painel' ) ],
			'cancelled'  => [ 'cancelled',  __( 'Cancelado', 'clubesmk-painel' ) ],
			'refunded'   => [ 'refunded',   __( 'Reembolsado', 'clubesmk-painel' ) ],
			'failed'     => [ 'failed',     __( 'Falhou', 'clubesmk-painel' ) ],
		];

		if ( isset( $map[ $status ] ) ) {
			return [ 'class' => 'csk-badge--' . $map[ $status ][0], 'label' => $map[ $status ][1] ];
		}

		return [ 'class' => 'csk-badge--neutral', 'label' => function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : $status ];
	}

	public static function initials( string $name ): string {
		$name = trim( $name );
		if ( $name === '' ) {
			return '??';
		}
		$parts = preg_split( '/\s+/', $name ) ?: [ $name ];
		$first = mb_substr( $parts[0], 0, 1 );
		$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
		return mb_strtoupper( $first . $last );
	}
}
