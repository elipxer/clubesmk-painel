<?php
/**
 * Tela "Esqueci minha senha" — pede e-mail/usuário, dispara email de reset.
 *
 * @package ClubesmkPainel
 *
 * @var array{error: string, success: bool, prefill: string} $ctx
 */

use ClubesmkPainel\Assets;
use ClubesmkPainel\Login;

defined( 'ABSPATH' ) || exit;

$error     = $ctx['error'] ?? '';
$success   = ! empty( $ctx['success'] );
$prefill   = $ctx['prefill'] ?? '';
$site_name = get_bloginfo( 'name' );
?><!doctype html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( __( 'Recuperar senha', 'clubesmk-painel' ) . ' · ' . $site_name ); ?></title>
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
				<?php if ( $success ) : ?>
					<header class="csk-login__head">
						<h2>📬 <?php esc_html_e( 'Olha seu e-mail', 'clubesmk-painel' ); ?></h2>
						<p><?php esc_html_e( 'Se a conta existir, enviamos um link pra você criar uma senha nova. O link expira em algumas horas.', 'clubesmk-painel' ); ?></p>
					</header>
					<a href="<?php echo esc_url( Login::url() ); ?>" class="csk-btn csk-btn--ghost csk-btn--lg" style="margin-top:18px;">
						← <?php esc_html_e( 'Voltar ao login', 'clubesmk-painel' ); ?>
					</a>
				<?php else : ?>
					<header class="csk-login__head">
						<h2>🔑 <?php esc_html_e( 'Esqueceu a senha?', 'clubesmk-painel' ); ?></h2>
						<p><?php esc_html_e( 'Tudo bem. Digite seu usuário ou e-mail e enviamos um link pra você criar uma nova.', 'clubesmk-painel' ); ?></p>
					</header>

					<?php if ( $error !== '' ) : ?>
						<div class="csk-login__error">
							<span>⚠️</span>
							<span><?php echo esc_html( $error ); ?></span>
						</div>
					<?php endif; ?>

					<form method="post" action="" class="csk-login__form">
						<input type="hidden" name="csk_lost_nonce" value="<?php echo esc_attr( wp_create_nonce( 'csk_lost' ) ); ?>">

						<label class="csk-field">
							<span><?php esc_html_e( 'Usuário ou e-mail', 'clubesmk-painel' ); ?></span>
							<input type="text" name="user_login" value="<?php echo esc_attr( $prefill ); ?>" autocomplete="username" autofocus required class="csk-input csk-input--lg">
						</label>

						<button type="submit" class="csk-btn csk-btn--primary csk-btn--lg">
							<?php esc_html_e( 'Enviar link de recuperação', 'clubesmk-painel' ); ?>
							<span aria-hidden="true">→</span>
						</button>

						<div class="csk-login__row" style="justify-content:center; margin-top:8px;">
							<a href="<?php echo esc_url( Login::url() ); ?>" class="csk-login__link">
								← <?php esc_html_e( 'Voltar ao login', 'clubesmk-painel' ); ?>
							</a>
						</div>
					</form>
				<?php endif; ?>
			</div>
		</section>
	</main>
</body>
</html>
