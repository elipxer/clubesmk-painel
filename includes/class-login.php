<?php
/**
 * Tela de login + recuperação + redefinição de senha — todas custom.
 *
 * Rotas:
 * - /painel/entrar    (csk_login=1) — form de login, processa wp_signon
 * - /painel/recuperar (csk_login=2) — pede email/usuário, dispara retrieve_password
 * - /painel/redefinir (csk_login=3) — valida key do email e troca senha
 *
 * Filtros:
 * - login_redirect: usuário com manage_woocommerce vai pro /painel após login
 *   (independente de onde logou — wp-login nativo OU nossa tela)
 * - retrieve_password_message: reescreve o link de reset no email pra apontar
 *   pra /painel/redefinir em vez de wp-login.php?action=rp
 *
 * @package ClubesmkPainel
 */

namespace ClubesmkPainel;

defined( 'ABSPATH' ) || exit;

final class Login {

	public const QUERY_VAR        = 'csk_login';
	public const SLUG_LOGIN       = 'painel/entrar';
	public const SLUG_LOST        = 'painel/recuperar';
	public const SLUG_RESET       = 'painel/redefinir';
	public const ACTION_LOGIN     = 1;
	public const ACTION_LOST      = 2;
	public const ACTION_RESET     = 3;

	public static function register(): void {
		add_action( 'init', [ self::class, 'register_rewrite' ] );
		add_filter( 'query_vars', [ self::class, 'register_query_var' ] );
		add_action( 'template_redirect', [ self::class, 'maybe_handle' ], 0 );
		add_filter( 'login_redirect', [ self::class, 'filter_login_redirect' ], 10, 3 );
		add_filter( 'retrieve_password_message', [ self::class, 'filter_password_email' ], 10, 4 );
	}

	public static function register_rewrite(): void {
		add_rewrite_rule( '^' . self::SLUG_LOGIN . '/?$', 'index.php?' . self::QUERY_VAR . '=' . self::ACTION_LOGIN, 'top' );
		add_rewrite_rule( '^' . self::SLUG_LOST  . '/?$', 'index.php?' . self::QUERY_VAR . '=' . self::ACTION_LOST,  'top' );
		add_rewrite_rule( '^' . self::SLUG_RESET . '/?$', 'index.php?' . self::QUERY_VAR . '=' . self::ACTION_RESET, 'top' );
	}

	public static function register_query_var( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	public static function url( string $redirect_to = '' ): string {
		$url = home_url( '/' . self::SLUG_LOGIN . '/' );
		if ( $redirect_to !== '' ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $redirect_to ), $url );
		}
		return $url;
	}

	public static function lost_url(): string {
		return home_url( '/' . self::SLUG_LOST . '/' );
	}

	public static function reset_url( string $key = '', string $login = '' ): string {
		$url = home_url( '/' . self::SLUG_RESET . '/' );
		if ( $key !== '' && $login !== '' ) {
			$url = add_query_arg(
				[ 'key' => $key, 'login' => rawurlencode( $login ) ],
				$url
			);
		}
		return $url;
	}

	public static function filter_login_redirect( string $redirect_to, string $requested, $user ): string {
		if ( ! $user instanceof \WP_User ) {
			return $redirect_to;
		}
		if ( $requested !== '' && str_contains( $requested, '/wp-admin' ) ) {
			return $redirect_to;
		}
		if ( user_can( $user, Auth::REQUIRED_CAP ) ) {
			return Router::url( '' );
		}
		return $redirect_to;
	}

	/**
	 * Reescreve o link de reset no email (vinha apontando pra wp-login.php?action=rp).
	 *
	 * @param string  $message    Conteúdo do email.
	 * @param string  $key        Reset key.
	 * @param string  $user_login Login do user.
	 * @param mixed   $user_data  WP_User object.
	 */
	public static function filter_password_email( string $message, string $key, string $user_login, $user_data = null ): string {
		$new_url = self::reset_url( $key, $user_login );
		// Substitui qualquer URL contendo wp-login.php pelos novos parâmetros.
		$message = preg_replace(
			'#https?://[^\s<]+wp-login\.php\?action=rp[^\s<]*#',
			$new_url,
			$message
		);
		return $message;
	}

	public static function maybe_handle(): void {
		$action = (int) get_query_var( self::QUERY_VAR );
		if ( $action < 1 || $action > 3 ) {
			return;
		}

		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );

		switch ( $action ) {
			case self::ACTION_LOGIN:
				self::handle_login();
				break;
			case self::ACTION_LOST:
				self::handle_lost();
				break;
			case self::ACTION_RESET:
				self::handle_reset();
				break;
		}
		exit;
	}

	// =========================================================
	// /painel/entrar
	// =========================================================
	private static function handle_login(): void {
		if ( is_user_logged_in() && current_user_can( Auth::REQUIRED_CAP ) ) {
			$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : Router::url( '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( $redirect );
			exit;
		}

		$error   = '';
		$prefill = '';
		if ( ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'POST' ) {
			$result = self::process_login();
			if ( is_string( $result ) ) {
				$error   = $result;
				$prefill = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}

		$ctx = [
			'error'       => $error,
			'prefill'     => $prefill,
			'redirect_to' => isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		];

		require CLUBESMK_PAINEL_DIR . 'views/login.php';
	}

	private static function process_login() {
		$nonce = isset( $_POST['csk_login_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['csk_login_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'csk_login' ) ) {
			return __( 'Sessão expirada. Recarregue a página.', 'clubesmk-painel' );
		}

		$identifier = trim( sanitize_text_field( wp_unslash( $_POST['username'] ?? '' ) ) );
		$password   = (string) ( $_POST['password'] ?? '' );
		$remember   = ! empty( $_POST['remember'] );

		if ( $identifier === '' || $password === '' ) {
			return __( 'Informe usuário/e-mail e senha.', 'clubesmk-painel' );
		}

		$user_login = $identifier;
		if ( is_email( $identifier ) ) {
			$by_email = get_user_by( 'email', $identifier );
			if ( $by_email instanceof \WP_User ) {
				$user_login = $by_email->user_login;
			}
		}

		$user = wp_signon(
			[
				'user_login'    => $user_login,
				'user_password' => $password,
				'remember'      => $remember,
			],
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			return __( 'Usuário ou senha incorretos.', 'clubesmk-painel' );
		}

		wp_set_current_user( $user->ID );

		$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
		if ( $redirect === '' ) {
			$redirect = current_user_can( Auth::REQUIRED_CAP ) ? Router::url( '' ) : home_url( '/' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	// =========================================================
	// /painel/recuperar
	// =========================================================
	private static function handle_lost(): void {
		$error   = '';
		$success = false;
		$prefill = '';

		if ( ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'POST' ) {
			$result = self::process_lost();
			if ( $result === true ) {
				$success = true;
			} else {
				$error   = (string) $result;
				$prefill = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}

		$ctx = [
			'error'   => $error,
			'success' => $success,
			'prefill' => $prefill,
		];
		require CLUBESMK_PAINEL_DIR . 'views/lost-password.php';
	}

	private static function process_lost() {
		$nonce = isset( $_POST['csk_lost_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['csk_lost_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'csk_lost' ) ) {
			return __( 'Sessão expirada. Recarregue a página.', 'clubesmk-painel' );
		}

		$identifier = trim( sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ) );
		if ( $identifier === '' ) {
			return __( 'Informe usuário ou e-mail.', 'clubesmk-painel' );
		}

		// Resolve pra user_login (retrieve_password trabalha com login).
		$user_login = $identifier;
		if ( is_email( $identifier ) ) {
			$u = get_user_by( 'email', $identifier );
			if ( $u instanceof \WP_User ) {
				$user_login = $u->user_login;
			}
		}

		// retrieve_password() valida user, gera key e dispara o email.
		// Por segurança, retornamos sucesso mesmo se o user não existir
		// (não revela quais contas existem) — mas só se o erro for "user not found".
		$result = retrieve_password( $user_login );
		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			if ( in_array( $code, [ 'invalid_email', 'invalidcombo', 'invalid_username' ], true ) ) {
				return true; // Finge que enviou.
			}
			return $result->get_error_message();
		}

		return true;
	}

	// =========================================================
	// /painel/redefinir
	// =========================================================
	private static function handle_reset(): void {
		$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$login = isset( $_REQUEST['login'] ) ? sanitize_user( wp_unslash( $_REQUEST['login'] ), false ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$user_or_error = ( $key !== '' && $login !== '' )
			? check_password_reset_key( $key, $login )
			: new \WP_Error( 'missing', __( 'Link incompleto.', 'clubesmk-painel' ) );

		$invalid_link = is_wp_error( $user_or_error );
		$error        = '';
		$success      = false;

		if ( ! $invalid_link && ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'POST' ) {
			$result = self::process_reset( $user_or_error );
			if ( $result === true ) {
				$success = true;
			} else {
				$error = (string) $result;
			}
		}

		$ctx = [
			'invalid_link' => $invalid_link,
			'error_msg'    => $invalid_link ? $user_or_error->get_error_message() : '',
			'error'        => $error,
			'success'      => $success,
			'key'          => $key,
			'login'        => $login,
		];
		require CLUBESMK_PAINEL_DIR . 'views/reset-password.php';
	}

	private static function process_reset( \WP_User $user ) {
		$nonce = isset( $_POST['csk_reset_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['csk_reset_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'csk_reset' ) ) {
			return __( 'Sessão expirada. Recarregue a página.', 'clubesmk-painel' );
		}

		$pass1 = (string) ( $_POST['pass1'] ?? '' );
		$pass2 = (string) ( $_POST['pass2'] ?? '' );

		if ( $pass1 === '' || $pass2 === '' ) {
			return __( 'Preencha a nova senha nos dois campos.', 'clubesmk-painel' );
		}
		if ( $pass1 !== $pass2 ) {
			return __( 'As senhas não conferem.', 'clubesmk-painel' );
		}
		if ( strlen( $pass1 ) < 8 ) {
			return __( 'A senha precisa ter ao menos 8 caracteres.', 'clubesmk-painel' );
		}

		reset_password( $user, $pass1 );
		return true;
	}
}
