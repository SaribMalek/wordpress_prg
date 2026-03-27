<?php
/**
 * Plugin Name:       Website Speed Optimizer
 * Plugin URI:        https://example.com/
 * Description:       Supercharge WordPress performance: image compression, WebP conversion, lazy loading, CSS/JS optimization, and page caching.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sarib Malek
 * License:           GPL-2.0-or-later
 * Text Domain:       website-speed-optimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WSO_VERSION',   '1.0.0' );
define( 'WSO_FILE',      __FILE__ );
define( 'WSO_DIR',       plugin_dir_path( __FILE__ ) );
define( 'WSO_URL',       plugin_dir_url( __FILE__ ) );
define( 'WSO_CACHE_DIR', WP_CONTENT_DIR . '/cache/wso/' );

require_once WSO_DIR . 'includes/class-wso-settings.php';
require_once WSO_DIR . 'includes/class-wso-image-optimizer.php';
require_once WSO_DIR . 'includes/class-wso-lazy-load.php';
require_once WSO_DIR . 'includes/class-wso-asset-optimizer.php';
require_once WSO_DIR . 'includes/class-wso-page-cache.php';
require_once WSO_DIR . 'includes/class-wso-htaccess.php';

if ( is_admin() ) {
	require_once WSO_DIR . 'admin/class-wso-admin.php';
	new WSO_Admin();
}

register_activation_hook( WSO_FILE, 'wso_activate' );
register_deactivation_hook( WSO_FILE, 'wso_deactivate' );

function wso_activate() {
	WSO_Settings::init_defaults();
	WSO_Page_Cache::create_cache_dirs();
	WSO_Htaccess::write_rules();
}

function wso_deactivate() {
	WSO_Page_Cache::clear_all();
	WSO_Htaccess::remove_rules();
}

add_action( 'init', 'wso_boot', 5 );

function wso_boot() {
	if ( is_admin() ) {
		return;
	}

	$s = WSO_Settings::get_all();

	if ( $s['lazy_load_images'] || $s['lazy_load_iframes'] ) {
		new WSO_Lazy_Load( $s );
	}

	if ( $s['defer_js'] || $s['minify_css'] || $s['remove_query_strings'] || $s['move_js_to_footer'] ) {
		new WSO_Asset_Optimizer( $s );
	}

	if ( $s['image_compression'] || $s['webp_conversion'] ) {
		new WSO_Image_Optimizer( $s );
	}

	if ( $s['page_cache'] ) {
		new WSO_Page_Cache( $s );
	}
}
