<?php
/**
 * WhatsApp Cloud API integration.
 *
 * Sends messages via the Meta WhatsApp Business Cloud API.
 * Docs: https://developers.facebook.com/docs/whatsapp/cloud-api/messages
 *
 * @package WhatsAppLeadCapture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WLC_API {

	private const API_BASE = 'https://graph.facebook.com/v19.0/';

	/**
	 * Send the auto-reply to a lead after the configured delay.
	 */
	public static function send_auto_reply( $lead_id ) {
		$lead = WLC_Database::get_lead( $lead_id );

		if ( ! $lead ) {
			return false;
		}

		$s = WLC_Settings::get_all();

		if ( empty( $s['api_token'] ) || empty( $s['api_phone_id'] ) || empty( $s['auto_reply_message'] ) ) {
			return false;
		}

		// Normalise phone: strip non-digits except leading +
		$to = preg_replace( '/[^\d]/', '', $lead->phone );

		// Replace {name} and {phone} tokens in the message.
		$message = str_replace(
			array( '{name}', '{phone}' ),
			array( $lead->name ?: '', $lead->phone ),
			$s['auto_reply_message']
		);

		$result = self::send_text_message( $to, $message, $s['api_phone_id'], $s['api_token'] );

		if ( $result ) {
			WLC_Database::mark_replied( $lead_id );
		}

		return $result;
	}

	/**
	 * Send any text message via Cloud API.
	 *
	 * @param  string $to       Recipient phone (digits only, with country code).
	 * @param  string $text     Message body.
	 * @param  string $phone_id WhatsApp Business Phone Number ID.
	 * @param  string $token    Bearer token.
	 * @return bool
	 */
	public static function send_text_message( $to, $text, $phone_id, $token ) {
		$url  = self::API_BASE . rawurlencode( $phone_id ) . '/messages';
		$body = array(
			'messaging_product' => 'whatsapp',
			'recipient_type'    => 'individual',
			'to'                => $to,
			'type'              => 'text',
			'text'              => array( 'preview_url' => false, 'body' => $text ),
		);

		$response = wp_remote_post( $url, array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
			'timeout' => 15,
		) );

		if ( is_wp_error( $response ) ) {
			error_log( '[WLC] API error: ' . $response->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		return 200 === (int) $code;
	}

	/**
	 * Test the API credentials — called from admin AJAX.
	 */
	public static function test_credentials( $phone_id, $token ) {
		$url      = self::API_BASE . rawurlencode( $phone_id );
		$response = wp_remote_get( $url, array(
			'headers' => array( 'Authorization' => 'Bearer ' . $token ),
			'timeout' => 10,
		) );

		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'error' => $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === (int) $code ) {
			return array(
				'ok'          => true,
				'phone'       => isset( $body['display_phone_number'] ) ? $body['display_phone_number'] : '',
				'verified'    => isset( $body['verified_name'] ) ? $body['verified_name'] : '',
			);
		}

		$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'Unknown error';
		return array( 'ok' => false, 'error' => $msg );
	}
}
