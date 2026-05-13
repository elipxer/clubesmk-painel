<?php
/**
 * Shell HTML do painel — renderiza um documento completo, sem header/footer do tema.
 *
 * Vars disponíveis: $shell_ctx (array com view, segments, data, active).
 *
 * @package ClubesmkPainel
 *
 * @var array $shell_ctx
 */

use ClubesmkPainel\Assets;
use ClubesmkPainel\Auth;
use ClubesmkPainel\Flash;
use ClubesmkPainel\Router;

defined( 'ABSPATH' ) || exit;

$ctx     = $shell_ctx['data'] ?? [];
$view    = $shell_ctx['view'] ?? 'pages/not-found.php';
$active  = $shell_ctx['active'] ?? 'inicio';
$titles  = [
	'inicio'   => __( 'Início', 'clubesmk-painel' ),
	'pedidos'  => __( 'Pedidos', 'clubesmk-painel' ),
	'produtos' => __( 'Produtos', 'clubesmk-painel' ),
	'clientes' => __( 'Clientes', 'clubesmk-painel' ),
];
$page_title = $titles[ $active ] ?? __( 'Painel', 'clubesmk-painel' );
?><!doctype html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( $page_title . ' · ' . get_bloginfo( 'name' ) ); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
	<link rel="stylesheet" href="<?php echo esc_url( Assets::css_url() ); ?>">
	<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="csk-body" x-data="{ menu: false }">

	<?php require CLUBESMK_PAINEL_DIR . 'views/partials/sidebar.php'; ?>

	<main class="csk-main">
		<?php require CLUBESMK_PAINEL_DIR . 'views/partials/topbar.php'; ?>

		<div class="csk-content">
			<?php $flash = Flash::consume(); ?>
			<?php if ( $flash ) : ?>
				<div class="csk-toast csk-toast--<?php echo esc_attr( $flash['type'] ); ?>" x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 4500)" x-transition.opacity>
					<span class="csk-toast__icon">
						<?php echo $flash['type'] === 'success' ? '✅' : ( $flash['type'] === 'error' ? '⚠️' : 'ℹ️' ); ?>
					</span>
					<span><?php echo esc_html( $flash['message'] ); ?></span>
					<button type="button" class="csk-toast__close" @click="open = false" aria-label="Fechar">×</button>
				</div>
			<?php endif; ?>
			<?php
			$view_path = CLUBESMK_PAINEL_DIR . 'views/' . $view;
			if ( file_exists( $view_path ) ) {
				require $view_path;
			} else {
				require CLUBESMK_PAINEL_DIR . 'views/pages/not-found.php';
			}
			?>
		</div>
	</main>

	<script src="<?php echo esc_url( Assets::js_url() ); ?>" defer></script>
</body>
</html>
