<?php
/**
 * Tela de login customizada.
 *
 * @package ClubesmkPainel
 *
 * @var array{error: string, prefill: string, redirect_to: string} $ctx
 */

use ClubesmkPainel\Assets;
use ClubesmkPainel\Login;

defined( 'ABSPATH' ) || exit;

$error       = $ctx['error'] ?? '';
$prefill     = $ctx['prefill'] ?? '';
$redirect_to = $ctx['redirect_to'] ?? '';
$site_name   = get_bloginfo( 'name' );
?><!doctype html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( __( 'Entrar no painel', 'clubesmk-painel' ) . ' · ' . $site_name ); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
	<link rel="stylesheet" href="<?php echo esc_url( Assets::css_url() ); ?>">
</head>
<body class="csk-login-body">
	<main class="csk-login">
		<?php require CLUBESMK_PAINEL_DIR . 'views/partials/auth-aside.php'; ?>

		<section class="csk-login__panel">
			<div class="csk-login__card">
				<header class="csk-login__head">
					<h2><?php esc_html_e( 'Bem-vindo de volta', 'clubesmk-painel' ); ?></h2>
					<p><?php esc_html_e( 'Entre com seu usuário ou e-mail pra acessar o painel.', 'clubesmk-painel' ); ?></p>
				</header>

				<?php if ( $error !== '' ) : ?>
					<div class="csk-login__error">
						<span>⚠️</span>
						<span><?php echo esc_html( $error ); ?></span>
					</div>
				<?php endif; ?>

				<form method="post" action="" class="csk-login__form">
					<input type="hidden" name="csk_login_nonce" value="<?php echo esc_attr( wp_create_nonce( 'csk_login' ) ); ?>">
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">

					<label class="csk-field">
						<span><?php esc_html_e( 'Usuário ou e-mail', 'clubesmk-painel' ); ?></span>
						<input type="text" name="username" value="<?php echo esc_attr( $prefill ); ?>" autocomplete="username" autofocus required class="csk-input csk-input--lg">
					</label>

					<label class="csk-field">
						<span><?php esc_html_e( 'Senha', 'clubesmk-painel' ); ?></span>
						<input type="password" name="password" autocomplete="current-password" required class="csk-input csk-input--lg">
					</label>

					<div class="csk-login__row">
						<label class="csk-checkbox">
							<input type="checkbox" name="remember" value="1" checked>
							<span><?php esc_html_e( 'Manter conectado', 'clubesmk-painel' ); ?></span>
						</label>
						<a href="<?php echo esc_url( Login::lost_url() ); ?>" class="csk-login__link">
							<?php esc_html_e( 'Esqueci minha senha', 'clubesmk-painel' ); ?>
						</a>
					</div>

					<button type="submit" class="csk-btn csk-btn--primary csk-btn--lg">
						<?php esc_html_e( 'Entrar no painel', 'clubesmk-painel' ); ?>
						<span aria-hidden="true">→</span>
					</button>
				</form>
			</div>
		</section>
	</main>
</body>
</html>
