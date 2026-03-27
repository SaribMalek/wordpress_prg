<?php
/**
 * Admin: menu page, asset enqueue, AJAX handlers.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Admin {

	public function __construct() {
		add_action( 'admin_menu',            array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_wso_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wso_clear_cache',   array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_wso_bulk_optimize',  array( $this, 'ajax_bulk_optimize' ) );
	}

	public function register_menu() {
		add_menu_page(
			__( 'Speed Optimizer', 'website-speed-optimizer' ),
			__( 'Speed Optimizer', 'website-speed-optimizer' ),
			'manage_options',
			'wso-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-performance',
			80
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_wso-dashboard' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'wso-admin',
			WSO_URL . 'assets/css/admin.css',
			array(),
			WSO_VERSION
		);

		wp_enqueue_script(
			'wso-admin',
			WSO_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			WSO_VERSION,
			true
		);

		wp_localize_script( 'wso-admin', 'wsoData', array(
			'nonce'      => wp_create_nonce( 'wso_nonce' ),
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'imgTotal'   => WSO_Image_Optimizer::count_images(),
			'cacheSize'  => WSO_Page_Cache::format_size( WSO_Page_Cache::get_size() ),
			'cacheCount' => WSO_Page_Cache::get_count(),
			'score'      => WSO_Settings::performance_score(),
		) );
	}

	public function render_dashboard() {
		$settings = WSO_Settings::get_all();
		$score    = WSO_Settings::performance_score();
		include WSO_DIR . 'admin/views/dashboard.php';
	}

	// -------------------------------------------------------------------------
	// AJAX handlers
	// -------------------------------------------------------------------------

	public function ajax_save_settings() {
		check_ajax_referer( 'wso_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ) );
		}

		$raw      = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$settings = WSO_Settings::save( $raw );

		WSO_Htaccess::write_rules();

		wp_send_json_success( array(
			'settings' => $settings,
			'score'    => WSO_Settings::performance_score(),
			'message'  => __( 'Settings saved.', 'website-speed-optimizer' ),
		) );
	}

	public function ajax_clear_cache() {
		check_ajax_referer( 'wso_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ) );
		}

		WSO_Page_Cache::clear_all();

		wp_send_json_success( array(
			'message'    => __( 'Cache cleared successfully.', 'website-speed-optimizer' ),
			'cacheSize'  => WSO_Page_Cache::format_size( 0 ),
			'cacheCount' => 0,
		) );
	}

	public function ajax_bulk_optimize() {
		check_ajax_referer( 'wso_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ) );
		}

		$offset    = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$per_batch = 5;

		$query = new WP_Query( array(
			'post_type'      => 'attachment',
			'post_mime_type' => array( 'image/jpeg', 'image/png' ),
			'post_status'    => 'inherit',
			'posts_per_page' => $per_batch,
			'offset'         => $offset,
			'fields'         => 'ids',
		) );

		$optimized = 0;
		foreach ( $query->posts as $id ) {
			if ( WSO_Image_Optimizer::optimize_attachment( $id ) ) {
				$optimized++;
			}
		}

		$total = (int) $query->found_posts;
		$done  = ( $offset + $per_batch ) >= $total;

		wp_send_json_success( array(
			'optimized' => $optimized,
			'offset'    => $offset + $per_batch,
			'total'     => $total,
			'done'      => $done,
		) );
	}
}
