<?php
/**
 * Plugin Name: AI Content Suite
 * Plugin URI: https://example.com/
 * Description: Generate AI blog posts, run a site chatbot, and optimize SEO metadata from one WordPress plugin.
 * Version: 1.0.0
 * Author: Sarib Malek
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-content-suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AICS_VERSION', '1.0.0' );
define( 'AICS_PLUGIN_FILE', __FILE__ );
define( 'AICS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AICS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AICS_OPTION_SETTINGS', 'aics_settings' );
define( 'AICS_OPTION_QUEUE_POINTER', 'aics_auto_blog_pointer' );
define( 'AICS_CRON_HOOK', 'aics_auto_blog_cron' );
define( 'AICS_NOTICE_KEY', 'aics_admin_notice' );

require_once AICS_PLUGIN_DIR . 'includes/helpers.php';
require_once AICS_PLUGIN_DIR . 'includes/api.php';
require_once AICS_PLUGIN_DIR . 'includes/cron.php';
require_once AICS_PLUGIN_DIR . 'includes/chatbot.php';
require_once AICS_PLUGIN_DIR . 'includes/seo.php';
require_once AICS_PLUGIN_DIR . 'includes/admin.php';

register_activation_hook( AICS_PLUGIN_FILE, 'aics_activate_plugin' );
register_deactivation_hook( AICS_PLUGIN_FILE, 'aics_deactivate_plugin' );

function aics_activate_plugin() {
	aics_schedule_auto_blog_event();
}

function aics_deactivate_plugin() {
	wp_clear_scheduled_hook( AICS_CRON_HOOK );
}
