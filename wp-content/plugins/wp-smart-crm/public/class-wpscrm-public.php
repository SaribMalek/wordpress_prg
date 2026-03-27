<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSCRM_Public {

	public static function init() {
		add_shortcode( 'wpscrm_lead_form', array( __CLASS__, 'render_form' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_wpscrm_capture_lead', array( __CLASS__, 'ajax_capture_lead' ) );
		add_action( 'wp_ajax_nopriv_wpscrm_capture_lead', array( __CLASS__, 'ajax_capture_lead' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_whatsapp_button' ) );
	}

	public static function enqueue() {
		$settings = WPSCRM_Admin::get_settings();
		wp_enqueue_style( 'wpscrm-public', WPSCRM_URL . 'assets/css/public.css', array(), WPSCRM_VERSION );
		wp_enqueue_script( 'wpscrm-public', WPSCRM_URL . 'assets/js/public.js', array( 'jquery' ), WPSCRM_VERSION, true );
		wp_localize_script(
			'wpscrm-public',
			'wpscrmPublic',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 'wpscrm_public_nonce' ),
				'whatsappNumber'     => $settings['whatsapp_number'],
				'autoReply'          => $settings['auto_reply'],
				'whatsappLeadLabel'  => __( 'WhatsApp Lead', 'wp-smart-crm' ),
				'pageTitle'          => wp_get_document_title(),
			)
		);
	}

	public static function render_form() {
		ob_start();
		?>
		<form class="wpscrm-form" id="wpscrm-lead-form">
			<input type="text" name="name" placeholder="Name" required>
			<input type="text" name="phone" placeholder="Phone" required>
			<input type="email" name="email" placeholder="Email">
			<textarea name="message" placeholder="Message"></textarea>
			<input type="hidden" name="source" value="website_form">
			<button type="submit">Submit Lead</button>
			<div class="wpscrm-form-status" id="wpscrm-form-status"></div>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function render_whatsapp_button() {
		$number = WPSCRM_Admin::get_settings()['whatsapp_number'];
		if ( ! $number ) {
			return;
		}
		?>
		<button id="wpscrm-wa-button" class="wpscrm-wa-button" type="button">WhatsApp Us</button>
		<?php
	}

	public static function ajax_capture_lead() {
		check_ajax_referer( 'wpscrm_public_nonce', 'nonce' );

		$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
		$source  = sanitize_text_field( wp_unslash( $_POST['source'] ?? 'website' ) );
		$is_whatsapp_source = in_array( $source, array( 'whatsapp_button', 'whatsapp_popup' ), true );

		if ( ! $is_whatsapp_source && ( '' === $name || '' === $phone ) ) {
			wp_send_json_error( array( 'message' => 'Name and phone are required.' ) );
		}

		if ( $is_whatsapp_source && '' === $name ) {
			$name = __( 'WhatsApp Lead', 'wp-smart-crm' );
		}

		if ( '' === $name && '' === $phone && '' === $email && '' === $message ) {
			wp_send_json_error( array( 'message' => 'At least one lead detail is required.' ) );
		}

		$lead_id = WPSCRM_Database::insert_lead(
			array(
				'name'         => $name,
				'phone'        => $phone,
				'email'        => $email,
				'message'      => $message,
				'status'       => 'new',
				'source'       => $source,
				'page_url'     => esc_url_raw( wp_unslash( $_POST['page_url'] ?? '' ) ),
				'utm_source'   => sanitize_text_field( wp_unslash( $_POST['utm_source'] ?? '' ) ),
				'utm_medium'   => sanitize_text_field( wp_unslash( $_POST['utm_medium'] ?? '' ) ),
				'utm_campaign' => sanitize_text_field( wp_unslash( $_POST['utm_campaign'] ?? '' ) ),
				'lead_score'   => self::score_lead( $email, $message ),
			)
		);

		if ( ! $lead_id ) {
			wp_send_json_error( array( 'message' => 'Unable to save lead right now.' ) );
		}

		wp_send_json_success(
			array(
				'lead_id' => $lead_id,
				'message' => 'Lead captured successfully.',
			)
		);
	}

	private static function score_lead( $email, $message ) {
		if ( $email && strlen( $message ) > 80 ) {
			return 'hot';
		}
		if ( $email || strlen( $message ) > 20 ) {
			return 'warm';
		}
		return 'cold';
	}
}
