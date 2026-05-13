<?php
/**
 * Flash messages — mensagens de feedback de um request POST pra o próximo GET.
 * Armazena em transient por user (TTL 60s, mas é apagado ao consumir).
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Flash {

	private static function key(): string {
		return 'csk_painel_flash_' . get_current_user_id();
	}

	public static function set( string $type, string $message ): void {
		if ( ! in_array( $type, [ 'success', 'error', 'info' ], true ) ) {
			$type = 'info';
		}
		set_transient( self::key(), [ 'type' => $type, 'message' => $message ], 60 );
	}

	/**
	 * @return array{type: string, message: string}|null
	 */
	public static function consume(): ?array {
		$key  = self::key();
		$data = get_transient( $key );
		if ( ! $data ) {
			return null;
		}
		delete_transient( $key );
		return is_array( $data ) ? $data : null;
	}
}
