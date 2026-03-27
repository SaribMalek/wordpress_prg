<?php
/**
 * Plugin Name: Indian Business Toolkit
 * Plugin URI:  https://example.com/
 * Description: All-in-one Indian business toolkit with GST invoices, UPI payment links, WhatsApp invoice sharing, GST calculator, and reporting dashboard.
 * Version:     1.0.0
 * Author:      Sarib Malek
 * License:     GPL-2.0-or-later
 * Text Domain: indian-business-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IBTK_VERSION', '1.0.0' );
define( 'IBTK_FILE', __FILE__ );
define( 'IBTK_DIR', plugin_dir_path( __FILE__ ) );
define( 'IBTK_URL', plugin_dir_url( __FILE__ ) );

require_once IBTK_DIR . 'includes/class-ibtk-post-types.php';
require_once IBTK_DIR . 'includes/class-ibtk-admin.php';
require_once IBTK_DIR . 'includes/class-ibtk-public.php';

register_activation_hook(
	IBTK_FILE,
	function () {
		IBTK_Post_Types::register();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	IBTK_FILE,
	function () {
		flush_rewrite_rules();
	}
);

add_action(
	'plugins_loaded',
	function () {
		IBTK_Post_Types::init();
		IBTK_Admin::init();
		IBTK_Public::init();
	}
);

