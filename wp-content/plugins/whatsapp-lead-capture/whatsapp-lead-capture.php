<?php
/**
 * Plugin Name:       WhatsApp Lead Capture
 * Plugin URI:        https://example.com/
 * Description:       Floating WhatsApp button with lead capture popup, CRM dashboard, business hours, display rules, email notifications, CSV export, and auto-reply via WhatsApp Cloud API.
 * Version:           2.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sarib Malek
 * License:           GPL-2.0-or-later
 * Text Domain:       whatsapp-lead-capture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WLC_VERSION', '2.0.0' );
define( 'WLC_FILE',    __FILE__ );
define( 'WLC_DIR',     plugin_dir_path( __FILE__ ) );
define( 'WLC_URL',     plugin_dir_url( __FILE__ ) );

require_once WLC_DIR . 'includes/class-wlc-database.php';
require_once WLC_DIR . 'includes/class-wlc-settings.php';
require_once WLC_DIR . 'includes/class-wlc-api.php';
require_once WLC_DIR . 'includes/class-wlc-frontend.php';

if ( is_admin() ) {
	require_once WLC_DIR . 'admin/class-wlc-admin.php';
	new WLC_Admin();
}

register_activation_hook( WLC_FILE,   'wlc_activate' );
register_deactivation_hook( WLC_FILE, 'wlc_deactivate' );

function wlc_activate(): void {
	WLC_Database::create_table();
	WLC_Settings::init_defaults();
}

function wlc_deactivate(): void {
	wp_clear_scheduled_hook( 'wlc_send_auto_reply' );
}

// Boot frontend on init so query is available for page-filter rule.
add_action( 'wp', function () {
	if ( ! is_admin() ) {
		new WLC_Frontend( WLC_Settings::get_all() );
	}
} );

// ── AJAX: Capture lead ────────────────────────────────────────────────────────

add_action( 'wp_ajax_wlc_capture_lead',        'wlc_ajax_capture_lead' );
add_action( 'wp_ajax_nopriv_wlc_capture_lead', 'wlc_ajax_capture_lead' );
add_action( 'wp_ajax_wlc_track_event',         'wlc_ajax_track_event' );
add_action( 'wp_ajax_nopriv_wlc_track_event',  'wlc_ajax_track_event' );

function wlc_build_whatsapp_message( array $lead, array $settings ): string {
	$template = ! empty( $settings['whatsapp_message_template'] ) ? (string) $settings['whatsapp_message_template'] : '';
	if ( '' === trim( $template ) ) {
		$template = "Hi, my name is {name}.\nPhone: {phone}\nEmail: {email}\nMessage: {message}\nPage: {page_url}";
	}

	$replacements = array(
		'{name}'     => isset( $lead['name'] ) ? (string) $lead['name'] : '',
		'{phone}'    => isset( $lead['phone'] ) ? (string) $lead['phone'] : '',
		'{email}'    => isset( $lead['email'] ) ? (string) $lead['email'] : '',
		'{message}'  => isset( $lead['message'] ) ? (string) $lead['message'] : '',
		'{page_url}' => isset( $lead['page_url'] ) ? (string) $lead['page_url'] : '',
	);

	$message = strtr( $template, $replacements );
	$message = preg_replace( "/\n{3,}/", "\n\n", (string) $message );

	return trim( (string) $message );
}

function wlc_ajax_capture_lead(): void {
	check_ajax_referer( 'wlc_nonce', 'nonce' );

	$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

	if ( empty( $phone ) ) {
		wp_send_json_error( array( 'message' => __( 'Phone number is required.', 'whatsapp-lead-capture' ) ) );
	}

	$id = WLC_Database::insert_lead( array(
		'name'       => isset( $_POST['name'] )    ? sanitize_text_field( wp_unslash( $_POST['name'] ) )        : '',
		'phone'      => $phone,
		'email'      => isset( $_POST['email'] )   ? sanitize_email( wp_unslash( $_POST['email'] ) )            : '',
		'message'    => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'page_url'   => isset( $_POST['page_url'] ) ? esc_url_raw( wp_unslash( $_POST['page_url'] ) )           : '',
		'referrer'   => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
		'device'     => wp_is_mobile() ? 'mobile' : 'desktop',
		'ip_address' => WLC_Database::get_client_ip(),
		'status'     => 'new',
	) );

	if ( ! $id ) {
		wp_send_json_error( array( 'message' => __( 'Could not save lead.', 'whatsapp-lead-capture' ) ) );
	}

	$s = WLC_Settings::get_all();
	WLC_Database::increment_analytics( 'lead_submissions' );

	$lead_payload = array(
		'name'     => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'phone'    => $phone,
		'email'    => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'message'  => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'page_url' => isset( $_POST['page_url'] ) ? esc_url_raw( wp_unslash( $_POST['page_url'] ) ) : '',
	);

	$redirect_message = wlc_build_whatsapp_message( $lead_payload, $s );
	$wa_number        = preg_replace( '/[^\d]/', '', (string) $s['wa_number'] );
	$redirect_url     = 'https://wa.me/' . $wa_number . ( $redirect_message ? '?text=' . rawurlencode( $redirect_message ) : '' );

	// ── Email notification ────────────────────────────────────────────────────
	if ( $s['email_notify'] ) {
		wlc_send_lead_notification( $id, $s );
	}

	// ── Schedule auto-reply ───────────────────────────────────────────────────
	if ( $s['enable_auto_reply'] && ! empty( $s['api_token'] ) && ! empty( $s['api_phone_id'] ) ) {
		$delay = max( 0, (int) $s['auto_reply_delay'] ) * 60;
		wp_schedule_single_event( time() + $delay, 'wlc_send_auto_reply', array( $id ) );
	}

	wp_send_json_success(
		array(
			'id'           => $id,
			'redirect_url' => esc_url_raw( $redirect_url ),
		)
	);
}

function wlc_ajax_track_event(): void {
	check_ajax_referer( 'wlc_nonce', 'nonce' );

	$event = isset( $_POST['event'] ) ? sanitize_key( wp_unslash( $_POST['event'] ) ) : '';

	if ( ! WLC_Database::increment_analytics( $event ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid event.', 'whatsapp-lead-capture' ) ) );
	}

	wp_send_json_success();
}

// ── Email notification helper ─────────────────────────────────────────────────

function wlc_send_lead_notification( int $lead_id, array $s ): void {
	$lead = WLC_Database::get_lead( $lead_id );
	if ( ! $lead ) {
		return;
	}

	$to      = ! empty( $s['notify_email'] ) ? $s['notify_email'] : get_option( 'admin_email' );
	$subject = str_replace(
		array( '{name}', '{phone}', '{email}' ),
		array( $lead->name ?: 'Unknown', $lead->phone, $lead->email ?: '—' ),
		$s['notify_subject'] ?: 'New WhatsApp Lead'
	);

	$wa_url  = 'https://wa.me/' . preg_replace( '/[^\d]/', '', $lead->phone );
	$message = sprintf(
		"New WhatsApp lead received!\n\nName: %s\nPhone: %s\nEmail: %s\nMessage: %s\nPage: %s\nDevice: %s\nDate: %s\n\nOpen WhatsApp: %s",
		$lead->name    ?: '—',
		$lead->phone,
		$lead->email   ?: '—',
		$lead->message ?: '—',
		$lead->page_url ?: '—',
		$lead->device   ?: '—',
		$lead->created_at,
		$wa_url
	);

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( ! empty( $s['notify_cc'] ) ) {
		$headers[] = 'Cc: ' . sanitize_email( $s['notify_cc'] );
	}

	wp_mail( $to, $subject, $message, $headers );
}

// ── Cron: send auto-reply ─────────────────────────────────────────────────────

add_action( 'wlc_send_auto_reply', function ( int $lead_id ): void {
	WLC_API::send_auto_reply( $lead_id );
} );
