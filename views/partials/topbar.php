<?php
/**
 * Topbar: toggle do menu mobile, título da seção, busca, avatar.
 *
 * @package ClubesmkPainel
 *
 * @var string $page_title
 */

use ClubesmkPainel\Auth;
use ClubesmkPainel\Formatters;

defined( 'ABSPATH' ) || exit;

$user_name   = Auth::current_display_name();
$avatar_url  = Auth::current_avatar_url( 64 );
$initials    = Formatters::initials( $user_name );
?>
<header class="csk-topbar">
	<button type="button" class="csk-topbar__menu-toggle" @click="menu = !menu" aria-label="<?php esc_attr_e( 'Abrir menu', 'clubesmk-painel' ); ?>">
		<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
			<path d="M3 6h18"/><path d="M3 12h18"/><path d="M3 18h18"/>
		</svg>
	</button>

	<h1 class="csk-topbar__title"><?php echo esc_html( $page_title ); ?></h1>

	<div class="csk-topbar__user">
		<?php if ( $avatar_url ) : ?>
			<img src="<?php echo esc_url( $avatar_url ); ?>" alt="" class="csk-avatar" width="32" height="32">
		<?php else : ?>
			<div class="csk-avatar csk-avatar--initials"><?php echo esc_html( $initials ); ?></div>
		<?php endif; ?>
		<span class="csk-topbar__user-name"><?php echo esc_html( $user_name ); ?></span>
	</div>
</header>
