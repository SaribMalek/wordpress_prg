<?php
/**
 * Admin: menus, assets, AJAX, export.
 *
 * @package WhatsAppLeadCapture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WLC_Admin {

	public function __construct() {
		add_action( 'admin_menu',            array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		// AJAX
		add_action( 'wp_ajax_wlc_save_settings',   array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wlc_delete_lead',      array( $this, 'ajax_delete_lead' ) );
		add_action( 'wp_ajax_wlc_bulk_delete',      array( $this, 'ajax_bulk_delete' ) );
		add_action( 'wp_ajax_wlc_update_status',    array( $this, 'ajax_update_status' ) );
		add_action( 'wp_ajax_wlc_save_note',        array( $this, 'ajax_save_note' ) );
		add_action( 'wp_ajax_wlc_get_lead',         array( $this, 'ajax_get_lead' ) );
		add_action( 'wp_ajax_wlc_test_api',         array( $this, 'ajax_test_api' ) );

		// CSV export
		add_action( 'admin_post_wlc_export_csv', array( $this, 'handle_export_csv' ) );
	}

	// ── Menus ────────────────────────────────────────────────────

	public function register_menus() {
		add_menu_page(
			__( 'WA Leads', 'whatsapp-lead-capture' ),
			__( 'WA Leads', 'whatsapp-lead-capture' ),
			'manage_options',
			'wlc-dashboard',
			array( $this, 'page_dashboard' ),
			'data:image/svg+xml;base64,' . base64_encode( '<svg viewBox="0 0 24 24" fill="#a7f3d0" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.11.547 4.1 1.508 5.832L.057 23.25a.75.75 0 00.916.915l5.415-1.45A11.934 11.934 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75a9.73 9.73 0 01-4.97-1.365l-.356-.213-3.668.982.993-3.617-.232-.373A9.692 9.692 0 012.25 12C2.25 6.615 6.615 2.25 12 2.25S21.75 6.615 21.75 12 17.385 21.75 12 21.75z"/></svg>' ),
			25
		);

		add_submenu_page( 'wlc-dashboard', __( 'Dashboard', 'whatsapp-lead-capture' ),    __( 'Dashboard', 'whatsapp-lead-capture' ),    'manage_options', 'wlc-dashboard', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'wlc-dashboard', __( 'All Leads', 'whatsapp-lead-capture' ),     __( 'All Leads', 'whatsapp-lead-capture' ),     'manage_options', 'wlc-leads',     array( $this, 'page_leads' ) );
		add_submenu_page( 'wlc-dashboard', __( 'Settings', 'whatsapp-lead-capture' ),      __( 'Settings', 'whatsapp-lead-capture' ),      'manage_options', 'wlc-settings',  array( $this, 'page_settings' ) );
	}

	// ── Assets ───────────────────────────────────────────────────

	public function enqueue( $hook ) {
		$pages = array( 'toplevel_page_wlc-dashboard', 'wa-leads_page_wlc-leads', 'wa-leads_page_wlc-settings' );
		if ( ! in_array( $hook, $pages, true ) ) {
			return;
		}

		wp_enqueue_style( 'wlc-admin',  WLC_URL . 'assets/css/admin.css',  array(), WLC_VERSION );
		wp_enqueue_script( 'wlc-admin', WLC_URL . 'assets/js/admin.js', array( 'jquery' ), WLC_VERSION, true );

		$stats = WLC_Database::get_stats();
		wp_localize_script( 'wlc-admin', 'wlcAdmin', array(
			'nonce'   => wp_create_nonce( 'wlc_admin_nonce' ),
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'stats'   => $stats,
			'i18n'    => array(
				'confirmDelete' => __( 'Delete this lead? This cannot be undone.', 'whatsapp-lead-capture' ),
				'confirmBulk'   => __( 'Delete selected leads? This cannot be undone.', 'whatsapp-lead-capture' ),
				'saved'         => __( 'Settings saved!', 'whatsapp-lead-capture' ),
				'error'         => __( 'An error occurred. Please try again.', 'whatsapp-lead-capture' ),
			),
		) );
	}

	// ── Page renderers ───────────────────────────────────────────

	public function page_dashboard() {
		$this->cap_check();
		$stats     = WLC_Database::get_stats();
		$weekly    = WLC_Database::get_weekly_counts();
		$recent    = WLC_Database::get_leads( array( 'per_page' => 8, 'paged' => 1 ) );
		$analytics = WLC_Database::get_dashboard_metrics();
		include WLC_DIR . 'admin/views/page-dashboard.php';
	}

	public function page_leads() {
		$this->cap_check();
		$status  = isset( $_GET['status'] )  ? sanitize_key( $_GET['status'] )         : '';
		$search  = isset( $_GET['s'] )        ? sanitize_text_field( $_GET['s'] )       : '';
		$paged   = isset( $_GET['paged'] )    ? max( 1, absint( $_GET['paged'] ) )      : 1;
		$result  = WLC_Database::get_leads( array(
			'status'   => $status,
			'search'   => $search,
			'per_page' => 20,
			'paged'    => $paged,
		) );
		include WLC_DIR . 'admin/views/page-leads.php';
	}

	public function page_settings() {
		$this->cap_check();
		$settings = WLC_Settings::get_all();
		include WLC_DIR . 'admin/views/page-settings.php';
	}

	// ── AJAX handlers ────────────────────────────────────────────

	private function verify_admin_nonce() {
		check_ajax_referer( 'wlc_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ) );
		}
	}

	public function ajax_save_settings() {
		$this->verify_admin_nonce();
		$raw      = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$settings = WLC_Settings::save( $raw );
		wp_send_json_success( array( 'settings' => $settings, 'message' => __( 'Settings saved!', 'whatsapp-lead-capture' ) ) );
	}

	public function ajax_delete_lead() {
		$this->verify_admin_nonce();
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id ) {
			wp_send_json_error();
		}
		WLC_Database::delete_lead( $id );
		wp_send_json_success();
	}

	public function ajax_bulk_delete() {
		$this->verify_admin_nonce();
		$ids = isset( $_POST['ids'] ) ? (array) $_POST['ids'] : array();
		$deleted = WLC_Database::delete_leads( $ids );
		wp_send_json_success( array( 'deleted' => $deleted ) );
	}

	public function ajax_update_status() {
		$this->verify_admin_nonce();
		$id     = isset( $_POST['id'] )     ? absint( $_POST['id'] )                    : 0;
		$status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] )          : '';
		if ( ! $id || ! $status ) {
			wp_send_json_error();
		}
		WLC_Database::update_status( $id, $status );
		wp_send_json_success();
	}

	public function ajax_save_note() {
		$this->verify_admin_nonce();
		$id   = isset( $_POST['id'] )   ? absint( $_POST['id'] )                                        : 0;
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) )       : '';
		if ( ! $id ) {
			wp_send_json_error();
		}
		WLC_Database::update_note( $id, $note );
		wp_send_json_success();
	}

	public function ajax_get_lead() {
		$this->verify_admin_nonce();
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$lead = WLC_Database::get_lead( $id );
		if ( ! $lead ) {
			wp_send_json_error();
		}
		wp_send_json_success( array( 'lead' => $lead ) );
	}

	public function ajax_test_api() {
		$this->verify_admin_nonce();
		$phone_id = isset( $_POST['phone_id'] ) ? sanitize_text_field( wp_unslash( $_POST['phone_id'] ) ) : '';
		$token    = isset( $_POST['token'] )    ? sanitize_text_field( wp_unslash( $_POST['token'] ) )    : '';
		$result   = WLC_API::test_credentials( $phone_id, $token );
		if ( $result['ok'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	// ── CSV Export ───────────────────────────────────────────────

	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'wlc_export_csv' );

		$leads = WLC_Database::get_all_leads();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="whatsapp-leads-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'ID', 'Name', 'Phone', 'Email', 'Message', 'Page', 'Device', 'IP', 'Status', 'Date' ) );

		foreach ( $leads as $l ) {
			fputcsv( $out, array(
				$l->id, $l->name, $l->phone, $l->email,
				$l->message, $l->page_url, $l->device,
				$l->ip_address, $l->status, $l->created_at,
			) );
		}

		fclose( $out );
		exit;
	}

	private function cap_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'whatsapp-lead-capture' ) );
		}
	}
}
