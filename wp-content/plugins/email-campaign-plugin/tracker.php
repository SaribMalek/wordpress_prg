<?php
/**
 * Email open tracking pixel endpoint — legacy direct-file fallback.
 *
 * New emails use the WordPress REST API route (eccm/v1/track) which is more reliable
 * on live hosts. This file is kept so that any previously sent emails that contain the
 * old tracker.php URL still record opens correctly.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	$path = __DIR__;

	for ( $i = 0; $i < 8; $i++ ) {
		if ( file_exists( $path . '/wp-load.php' ) ) {
			require_once $path . '/wp-load.php';
			break;
		}

		$parent = dirname( $path );
		if ( $parent === $path ) {
			break;
		}

		$path = $parent;
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.1 404 Not Found' );
	exit;
}

$record_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

if ( $record_id > 0 ) {
	global $wpdb;

	$table_name = $wpdb->prefix . 'email_campaign';

	// Detect the real visitor IP, checking common proxy/CDN headers first.
	// On live servers behind Cloudflare or nginx, REMOTE_ADDR is the proxy IP.
	$ip_headers = array(
		'HTTP_CF_CONNECTING_IP', // Cloudflare
		'HTTP_X_FORWARDED_FOR',  // Most proxies / load balancers (may be comma-list)
		'HTTP_X_REAL_IP',        // Nginx reverse proxy
		'HTTP_CLIENT_IP',        // Some shared-hosting proxies
		'REMOTE_ADDR',           // Direct connection
	);

	$ip_address = '';
	foreach ( $ip_headers as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		// X-Forwarded-For can be "client, proxy1, proxy2" — take the first entry.
		$candidate = trim( explode( ',', wp_unslash( $_SERVER[ $header ] ) )[0] );
		if ( filter_var( $candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			$ip_address = sanitize_text_field( $candidate );
			break;
		}
	}

	// Fallback: accept private IPs too (local dev / intranet).
	if ( '' === $ip_address && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip_address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	// WHERE email_opened_flag = 0 ensures open_time is only recorded on the very first open.
	// Subsequent pixel loads (email client re-fetching, preview panes) are silently ignored.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"UPDATE {$wpdb->prefix}email_campaign SET email_opened_flag = 1, open_time = %s, ip_address = %s WHERE id = %d AND email_opened_flag = 0", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			current_time( 'mysql' ),
			$ip_address,
			$record_id
		)
	);
}

header( 'Content-Type: image/gif' );
header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
header( 'Pragma: no-cache' );
header( 'Expires: 0' );

// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
echo base64_decode( 'R0lGODlhAQABAPAAAAAAAAAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==' );
exit;
