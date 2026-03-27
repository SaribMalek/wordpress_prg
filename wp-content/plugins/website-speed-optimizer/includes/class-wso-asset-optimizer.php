<?php
/**
 * CSS / JS optimizations: minify, defer, move to footer, remove query strings.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Asset_Optimizer {

	private $settings;

	/** Handles that should never be deferred or moved. */
	private $js_skip = array( 'jquery', 'jquery-core', 'jquery-migrate' );

	public function __construct( $settings ) {
		$this->settings = $settings;

		if ( $settings['remove_query_strings'] ) {
			add_filter( 'style_loader_src',  array( $this, 'remove_query_string' ), 15 );
			add_filter( 'script_loader_src', array( $this, 'remove_query_string' ), 15 );
		}

		if ( $settings['defer_js'] ) {
			add_filter( 'script_loader_tag', array( $this, 'add_defer' ), 10, 3 );
		}

		if ( $settings['move_js_to_footer'] ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'move_to_footer' ), 999 );
		}

		if ( $settings['minify_css'] ) {
			add_filter( 'style_loader_src', array( $this, 'maybe_minify_css' ), 20, 2 );
		}
	}

	/**
	 * Strip ?ver= query strings from static asset URLs.
	 */
	public function remove_query_string( $src ) {
		$site = site_url();

		// Only touch local assets.
		if ( false === strpos( $src, $site ) ) {
			return $src;
		}

		return strtok( $src, '?' );
	}

	/**
	 * Add defer attribute to <script> tags (skip jQuery and already-deferred ones).
	 */
	public function add_defer( $tag, $handle, $src ) {
		$skip = apply_filters( 'wso_defer_skip', $this->js_skip );

		if ( in_array( $handle, $skip, true ) ) {
			return $tag;
		}

		if ( false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}

		return str_replace( '<script ', '<script defer ', $tag );
	}

	/**
	 * Move all non-critical scripts to the footer.
	 */
	public function move_to_footer() {
		global $wp_scripts;

		if ( empty( $wp_scripts->registered ) ) {
			return;
		}

		$skip = apply_filters( 'wso_footer_skip', $this->js_skip );

		foreach ( array_keys( $wp_scripts->registered ) as $handle ) {
			if ( ! in_array( $handle, $skip, true ) ) {
				wp_script_add_data( $handle, 'group', 1 );
			}
		}
	}

	/**
	 * Minify a local stylesheet on-the-fly and serve from cache.
	 */
	public function maybe_minify_css( $src, $handle ) {
		$site = site_url();

		if ( false === strpos( $src, $site ) ) {
			return $src; // skip external
		}

		$rel  = str_replace( $site, '', strtok( $src, '?' ) );
		$file = untrailingslashit( ABSPATH ) . $rel;

		if ( ! file_exists( $file ) ) {
			return $src;
		}

		$cache_dir = WSO_CACHE_DIR . 'css/';
		wp_mkdir_p( $cache_dir );

		$hash      = md5_file( $file );
		$cache_key = $cache_dir . sanitize_file_name( $handle ) . '-' . $hash . '.min.css';

		if ( ! file_exists( $cache_key ) ) {
			$css = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			file_put_contents( $cache_key, self::minify_css( $css ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return content_url( 'cache/wso/css/' . basename( $cache_key ) );
	}

	/**
	 * Simple regex-based CSS minifier.
	 */
	public static function minify_css( $css ) {
		// Strip comments.
		$css = preg_replace( '!/\*.*?\*/!s', '', $css );
		// Collapse whitespace.
		$css = preg_replace( '/\s+/', ' ', $css );
		// Remove spaces around : ; { }
		$css = preg_replace( '/\s*([:;{},])\s*/', '$1', $css );
		// Remove trailing semicolons before }.
		$css = str_replace( ';}', '}', $css );
		return trim( $css );
	}
}
