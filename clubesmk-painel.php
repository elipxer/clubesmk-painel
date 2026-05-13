<?php
/**
 * Plugin Name:       Clube SMK — Painel
 * Plugin URI:        https://clubesmk.com.br
 * Description:       Painel de gestão do ecommerce em /painel — UI moderna estilo Shopify, renderizada no front, autenticada via WP, sem mexer em wp-admin.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Clube SMK
 * Text Domain:       clubesmk-painel
 * License:           GPL v2 or later
 * Requires Plugins:  woocommerce
 *
 * @package ClubesmkPainel
 */

defined( 'ABSPATH' ) || exit;

define( 'CLUBESMK_PAINEL_VERSION', '2.1.0' );
define( 'CLUBESMK_PAINEL_FILE', __FILE__ );
define( 'CLUBESMK_PAINEL_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLUBESMK_PAINEL_URL', plugin_dir_url( __FILE__ ) );
define( 'CLUBESMK_PAINEL_BASE_SLUG', 'painel' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				CLUBESMK_PAINEL_FILE,
				true
			);
		}
	}
);

require_once CLUBESMK_PAINEL_DIR . 'includes/class-auth.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-flash.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-router.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-login.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-formatters.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-data.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-actions.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-assets.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-controller.php';
require_once CLUBESMK_PAINEL_DIR . 'includes/class-plugin.php';

register_activation_hook(
	CLUBESMK_PAINEL_FILE,
	static function () {
		\ClubesmkPainel\Router::register_rewrite_rules();
		\ClubesmkPainel\Login::register_rewrite();
		flush_rewrite_rules();
	}
);

// Auto-flush quando a versão muda — protege contra esquecer de reativar o plugin
// depois de adicionar rewrite rules novas.
add_action( 'init', static function () {
	$installed = get_option( 'clubesmk_painel_installed_version' );
	if ( $installed !== CLUBESMK_PAINEL_VERSION ) {
		\ClubesmkPainel\Router::register_rewrite_rules();
		\ClubesmkPainel\Login::register_rewrite();
		flush_rewrite_rules();
		update_option( 'clubesmk_painel_installed_version', CLUBESMK_PAINEL_VERSION );
	}
}, 99 );

register_deactivation_hook(
	CLUBESMK_PAINEL_FILE,
	static function () {
		flush_rewrite_rules();
	}
);

add_action(
	'plugins_loaded',
	static function () {
		\ClubesmkPainel\Plugin::instance();
	},
	20
);
