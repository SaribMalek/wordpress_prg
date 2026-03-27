<?php
/**
 * Simple file-based page cache.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Page_Cache {

	private $settings;

	public function __construct( $settings ) {
		$this->settings = $settings;

		add_action( 'template_redirect', array( $this, 'maybe_serve' ), -1 );
		add_action( 'template_redirect', array( $this, 'start_buffer' ), 1 );

		// Purge on content changes.
		add_action( 'save_post',         array( $this, 'purge_post' ) );
		add_action( 'comment_post',      array( $this, 'purge_post' ) );
		add_action( 'switch_theme',      array( 'WSO_Page_Cache', 'clear_all' ) );
		add_action( 'upgrader_process_complete', array( 'WSO_Page_Cache', 'clear_all' ) );
	}

	// -------------------------------------------------------------------------
	// Serving / building cache
	// -------------------------------------------------------------------------

	public function maybe_serve() {
		if ( $this->should_skip() ) {
			return;
		}

		$file   = $this->cache_file();
		$expiry = max( 60, (int) $this->settings['cache_expiry'] );

		if ( file_exists( $file ) && ( time() - filemtime( $file ) ) < $expiry ) {
			header( 'X-WSO-Cache: HIT' );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			echo file_get_contents( $file );
			exit;
		}
	}

	public function start_buffer() {
		if ( $this->should_skip() ) {
			return;
		}

		ob_start( array( $this, 'save' ) );
	}

	public function save( $html ) {
		if ( empty( $html ) || is_404() || is_search() ) {
			return $html;
		}

		$file = $this->cache_file();
		wp_mkdir_p( dirname( $file ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $file, $html );

		return $html;
	}

	private function should_skip() {
		if ( is_user_logged_in() ) {
			return true;
		}
		if ( 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
			return true;
		}
		if ( ! empty( $_GET ) ) {
			return true;
		}
		if ( isset( $_COOKIE['woocommerce_cart_hash'] ) || isset( $_COOKIE['woocommerce_items_in_cart'] ) ) {
			return true;
		}
		return false;
	}

	private function cache_file() {
		$key = md5( home_url( $_SERVER['REQUEST_URI'] ) );
		return WSO_CACHE_DIR . 'pages/' . $key . '.html';
	}

	// -------------------------------------------------------------------------
	// Cache management (static helpers used by admin)
	// -------------------------------------------------------------------------

	public function purge_post( $post_id ) {
		$url  = get_permalink( $post_id );
		$key  = md5( $url );
		$file = WSO_CACHE_DIR . 'pages/' . $key . '.html';
		if ( file_exists( $file ) ) {
			wp_delete_file( $file );
		}
		// Also clear the front page.
		$home = md5( home_url( '/' ) );
		$fp   = WSO_CACHE_DIR . 'pages/' . $home . '.html';
		if ( file_exists( $fp ) ) {
			wp_delete_file( $fp );
		}
	}

	public static function clear_all() {
		$dir = WSO_CACHE_DIR . 'pages/';
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( glob( $dir . '*.html' ) as $file ) {
			wp_delete_file( $file );
		}

		// Also purge minified CSS cache.
		$css = WSO_CACHE_DIR . 'css/';
		if ( is_dir( $css ) ) {
			foreach ( glob( $css . '*.min.css' ) as $f ) {
				wp_delete_file( $f );
			}
		}
	}

	public static function create_cache_dirs() {
		wp_mkdir_p( WSO_CACHE_DIR . 'pages/' );
		wp_mkdir_p( WSO_CACHE_DIR . 'css/' );
	}

	public static function get_size() {
		$size = 0;
		$dirs = array( WSO_CACHE_DIR . 'pages/', WSO_CACHE_DIR . 'css/' );
		foreach ( $dirs as $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}
			foreach ( glob( $dir . '*' ) as $f ) {
				$size += filesize( $f );
			}
		}
		return $size;
	}

	public static function get_count() {
		$dir = WSO_CACHE_DIR . 'pages/';
		if ( ! is_dir( $dir ) ) {
			return 0;
		}
		$files = glob( $dir . '*.html' );
		return $files ? count( $files ) : 0;
	}

	/**
	 * Human-readable file size.
	 */
	public static function format_size( $bytes ) {
		if ( $bytes < 1024 ) {
			return $bytes . ' B';
		}
		if ( $bytes < 1048576 ) {
			return round( $bytes / 1024, 1 ) . ' KB';
		}
		return round( $bytes / 1048576, 2 ) . ' MB';
	}
}
