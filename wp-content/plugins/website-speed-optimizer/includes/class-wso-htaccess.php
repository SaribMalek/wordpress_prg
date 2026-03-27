<?php
/**
 * Manages GZIP and browser-cache rules in .htaccess.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Htaccess {

	const MARKER = 'Website Speed Optimizer';

	public static function write_rules() {
		$settings = WSO_Settings::get_all();
		$rules    = array();

		if ( $settings['enable_gzip'] ) {
			$rules[] = self::gzip_rules();
		}

		if ( $settings['browser_cache'] ) {
			$rules[] = self::browser_cache_rules();
		}

		$htaccess = get_home_path() . '.htaccess';

		if ( file_exists( $htaccess ) || is_writable( dirname( $htaccess ) ) ) {
			insert_with_markers( $htaccess, self::MARKER, $rules );
		}
	}

	public static function remove_rules() {
		$htaccess = get_home_path() . '.htaccess';
		if ( file_exists( $htaccess ) ) {
			insert_with_markers( $htaccess, self::MARKER, array() );
		}
	}

	private static function gzip_rules() {
		return '<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css
  AddOutputFilterByType DEFLATE application/javascript application/json
  AddOutputFilterByType DEFLATE application/x-font-ttf application/x-font-woff
  AddOutputFilterByType DEFLATE image/svg+xml
</IfModule>';
	}

	private static function browser_cache_rules() {
		return '<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/jpeg              "access plus 1 year"
  ExpiresByType image/png               "access plus 1 year"
  ExpiresByType image/gif               "access plus 1 year"
  ExpiresByType image/webp              "access plus 1 year"
  ExpiresByType image/svg+xml           "access plus 1 year"
  ExpiresByType image/x-icon            "access plus 1 year"
  ExpiresByType text/css                "access plus 1 month"
  ExpiresByType application/javascript  "access plus 1 month"
  ExpiresByType application/x-font-woff "access plus 1 year"
  ExpiresByType font/woff2              "access plus 1 year"
</IfModule>';
	}
}
