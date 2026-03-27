<?php
/**
 * Plugin Name: Invoice Billing Plugin
 * Plugin URI:  https://example.com/
 * Description: Create invoices, manage clients, send invoice links, accept payment links, track billing, and offer a simple client portal inside WordPress.
 * Version:     1.0.0
 * Author:      Sarib Malek
 * License:     GPL-2.0-or-later
 * Text Domain: invoice-billing-plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IBP_VERSION', '1.0.0' );
define( 'IBP_FILE', __FILE__ );
define( 'IBP_DIR', plugin_dir_path( __FILE__ ) );
define( 'IBP_URL', plugin_dir_url( __FILE__ ) );

require_once IBP_DIR . 'includes/class-ibp-post-types.php';
require_once IBP_DIR . 'includes/class-ibp-admin.php';
require_once IBP_DIR . 'includes/class-ibp-public.php';

register_activation_hook(
	IBP_FILE,
	function () {
		IBP_Post_Types::register();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	IBP_FILE,
	function () {
		flush_rewrite_rules();
	}
);

add_action(
	'plugins_loaded',
	function () {
		IBP_Post_Types::init();
		IBP_Admin::init();
		IBP_Public::init();
	}
);
