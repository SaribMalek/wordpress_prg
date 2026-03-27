<?php
/**
 * Plugin Name: GST Invoice Generator
 * Description: Generate GST-compliant PDF invoices for WooCommerce orders with invoice numbering, GST breakdown, downloads, and email attachments.
 * Version: 1.0.0
 * Author: Codex
 * Text Domain: gst-invoice-generator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GIG_VERSION', '1.0.0' );
define( 'GIG_PLUGIN_FILE', __FILE__ );
define( 'GIG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GIG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once GIG_PLUGIN_DIR . 'includes/class-gig-settings.php';
require_once GIG_PLUGIN_DIR . 'includes/class-gig-pdf.php';
require_once GIG_PLUGIN_DIR . 'includes/class-gig-invoices.php';

function gig_bootstrap_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function () {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'GST Invoice Generator requires WooCommerce to be installed and active.', 'gst-invoice-generator' ) . '</p></div>';
			}
		);
		return;
	}

	GIG_Settings::init();
	GIG_Invoices::init();
}
add_action( 'plugins_loaded', 'gig_bootstrap_plugin' );

function gig_activate_plugin() {
	if ( ! get_option( 'gig_invoice_counter', false ) ) {
		add_option( 'gig_invoice_counter', 0 );
	}

	if ( ! get_option( 'gig_settings', false ) ) {
		add_option( 'gig_settings', GIG_Settings::get_defaults() );
	}
}
register_activation_hook( GIG_PLUGIN_FILE, 'gig_activate_plugin' );
