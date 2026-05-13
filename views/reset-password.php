<?php
/**
 * Tela "Redefinir senha" — recebe key+login do email, valida, troca senha.
 *
 * @package ClubesmkPainel
 *
 * @var array{invalid_link: bool, error_msg: string, error: string, success: bool, key: string, login: string} $ctx
 */

use ClubesmkPainel\Assets;
use ClubesmkPainel\Login;

defined( 'ABSPATH' ) || exit;

$invalid_link = ! empty( $ctx['invalid_link'] );
$error_msg    = $ctx['error_msg'] ?? '';
$error        = $ctx['error'] ?? '';
$success      = ! empty( $ctx['success'] );
$key          = $ctx['key'] ?? '';
$login        = $ctx['login'] ?? '';
$site_name    = get_bloginfo( 'name' );
?><!doctype html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( __( 'Redefinir senha', 'clubesmk-painel' ) . ' · ' . $site_name ); ?></title>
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
				<?php if ( $invalid_link ) : ?>
					<header class="csk-login__head">
						<h2>⛔ <?php esc_html_e( 'Link inválido', 'clubesmk-painel' ); ?></h2>
						<p><?php echo esc_html( $error_msg !== '' ? $error_msg : __( 'Esse link de recuperação expirou ou já foi usado.', 'clubesmk-painel' ) ); ?></p>
					</header>
					<a href="<?php echo esc_url( Login::lost_url() ); ?>" class="csk-btn csk-btn--primary csk-btn--lg" style="margin-top:18px;">
						<?php esc_html_e( 'Pedir um link novo', 'clubesmk-painel' ); ?>
						<span aria-hidden="true">→</span>
					</a>

				<?php elseif ( $success ) : ?>
					<header class="csk-login__head">
						<h2>✅ <?php esc_html_e( 'Senha alterada!', 'clubesmk-painel' ); ?></h2>
						<p><?php esc_html_e( 'Tudo certo. Agora é só entrar com sua nova senha.', 'clubesmk-painel' ); ?></p>
					</header>
					<a href="<?php echo esc_url( Login::url() ); ?>" class="csk-btn csk-btn--primary csk-btn--lg" style="margin-top:18px;">
						<?php esc_html_e( 'Ir para o login', 'clubesmk-painel' ); ?>
						<span aria-hidden="true">→</span>
					</a>

				<?php else : ?>
					<header class="csk-login__head">
						<h2>🔐 <?php esc_html_e( 'Crie uma senha nova', 'clubesmk-painel' ); ?></h2>
						<p>
							<?php
							printf(
								/* translators: %s: user login */
								esc_html__( 'Você está redefinindo a senha de %s.', 'clubesmk-painel' ),
								'<strong>' . esc_html( $login ) . '</strong>'
							);
							?>
						</p>
					</header>

					<?php if ( $error !== '' ) : ?>
						<div class="csk-login__error">
							<span>⚠️</span>
							<span><?php echo esc_html( $error ); ?></span>
						</div>
					<?php endif; ?>

					<form method="post" action="" class="csk-login__form">
						<input type="hidden" name="csk_reset_nonce" value="<?php echo esc_attr( wp_create_nonce( 'csk_reset' ) ); ?>">
						<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
						<input type="hidden" name="login" value="<?php echo esc_attr( $login ); ?>">

						<label class="csk-field">
							<span><?php esc_html_e( 'Nova senha', 'clubesmk-painel' ); ?></span>
							<input type="password" name="pass1" autocomplete="new-password" required minlength="8" class="csk-input csk-input--lg">
						</label>

						<label class="csk-field">
							<span><?php esc_html_e( 'Confirmar senha', 'clubesmk-painel' ); ?></span>
							<input type="password" name="pass2" autocomplete="new-password" required minlength="8" class="csk-input csk-input--lg">
						</label>

						<p class="csk-muted" style="font-size:12px; margin:0;">
							<?php esc_html_e( 'Mínimo 8 caracteres. Use uma combinação de letras, números e símbolos.', 'clubesmk-painel' ); ?>
						</p>

						<button type="submit" class="csk-btn csk-btn--primary csk-btn--lg">
							<?php esc_html_e( 'Salvar nova senha', 'clubesmk-painel' ); ?>
							<span aria-hidden="true">→</span>
						</button>
					</form>
				<?php endif; ?>
			</div>
		</section>
	</main>
</body>
</html>
