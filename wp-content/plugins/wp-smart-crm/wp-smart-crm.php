<?php
/**
 * Plugin Name: WP Smart CRM
 * Plugin URI:  https://example.com/
 * Description: Lead capture, CRM, WhatsApp sync, sales pipeline, and client management for WordPress.
 * Version:     1.0.0
 * Author:      Sarib Malek
 * License:     GPL-2.0-or-later
 * Text Domain: wp-smart-crm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSCRM_VERSION', '1.0.0' );
define( 'WPSCRM_FILE', __FILE__ );
define( 'WPSCRM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSCRM_URL', plugin_dir_url( __FILE__ ) );

require_once WPSCRM_DIR . 'includes/class-wpscrm-database.php';
require_once WPSCRM_DIR . 'admin/class-wpscrm-admin.php';
require_once WPSCRM_DIR . 'public/class-wpscrm-public.php';

register_activation_hook( WPSCRM_FILE, array( 'WPSCRM_Database', 'create_tables' ) );

add_action(
	'plugins_loaded',
	function () {
		WPSCRM_Admin::init();
		WPSCRM_Public::init();
	}
);

