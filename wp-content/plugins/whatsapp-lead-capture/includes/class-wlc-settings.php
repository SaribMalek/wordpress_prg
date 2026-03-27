<?php
/**
 * Plugin settings manager.
 *
 * @package WhatsAppLeadCapture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WLC_Settings {

	public const OPTION_KEY = 'wlc_settings';

	public static function defaults(): array {
		return array(
			// ── Button ────────────────────────────────────────────────────────
			'wa_number'           => '',
			'button_text'         => 'Chat with us',
			'button_position'     => 'right',    // right | left
			'button_color'        => '#25D366',
			'button_size'         => 'medium',   // small | medium | large
			'button_animation'    => 'pulse',    // pulse | bounce | none
			'button_icon_only'    => '0',
			'button_tooltip'      => 'Chat on WhatsApp',
			'button_hide_mobile'  => '0',
			'button_hide_desktop' => '0',
			'button_pos_bottom'   => '24',       // px
			'button_pos_side'     => '24',       // px
			'show_badge'          => '1',
			'badge_text'          => '1',

			// ── Popup ──────────────────────────────────────────────────────────
			'show_popup'            => '1',
			'popup_title'           => 'Chat with us on WhatsApp',
			'popup_subtitle'        => 'Fill in your details and we\'ll connect you instantly.',
			'agent_name'            => 'Support Team',
			'chat_header_color'     => '',       // empty = use button_color
			'show_online_status'    => '1',
			'online_status_text'    => 'Typically replies within minutes',
			'show_typing_indicator' => '1',
			'typing_delay'          => '1',      // seconds 0–10
			'popup_border_radius'   => '16',     // px 0–40

			// ── Form Fields ────────────────────────────────────────────────────
			'default_message'           => '',
			'ask_name'                  => '1',
			'ask_email'                 => '0',
			'ask_message'               => '1',
			'field_phone_label'         => 'Phone Number *',
			'field_phone_placeholder'   => 'e.g. +91 98765 43210',
			'field_name_label'          => 'Your Name',
			'field_name_placeholder'    => 'John Doe',
			'field_email_label'         => 'Email Address',
			'field_email_placeholder'   => 'you@example.com',
			'field_message_label'       => 'Message',
			'field_message_placeholder' => 'How can we help you?',
			'submit_button_text'        => '💬 Start WhatsApp Chat',
			'success_message'           => 'Thanks! Opening WhatsApp now…',
			'whatsapp_message_template' => "Hi, my name is {name}.\nPhone: {phone}\nEmail: {email}\nMessage: {message}\nPage: {page_url}",
			'chatbot_mode'              => '0',
			'chatbot_intro'             => 'Let us know a few details so we can continue on WhatsApp.',
			'chatbot_next_text'         => 'Next',
			'chatbot_back_text'         => 'Back',
			'chatbot_name_question'     => 'What is your name?',
			'chatbot_phone_question'    => 'What is your WhatsApp number?',
			'chatbot_email_question'    => 'What is your email address?',
			'chatbot_message_question'  => 'How can we help you today?',

			// ── GDPR ──────────────────────────────────────────────────────────
			'gdpr_enabled' => '0',
			'gdpr_text'    => 'I agree to the <a href="{url}" target="_blank">Privacy Policy</a>.',
			'gdpr_url'     => '',

			// ── Business Hours ─────────────────────────────────────────────────
			'business_hours_enabled' => '0',
			'business_timezone'      => 'Asia/Kolkata',
			'bh_mon_enabled'         => '1',
			'bh_mon_open'            => '09:00',
			'bh_mon_close'           => '18:00',
			'bh_tue_enabled'         => '1',
			'bh_tue_open'            => '09:00',
			'bh_tue_close'           => '18:00',
			'bh_wed_enabled'         => '1',
			'bh_wed_open'            => '09:00',
			'bh_wed_close'           => '18:00',
			'bh_thu_enabled'         => '1',
			'bh_thu_open'            => '09:00',
			'bh_thu_close'           => '18:00',
			'bh_fri_enabled'         => '1',
			'bh_fri_open'            => '09:00',
			'bh_fri_close'           => '18:00',
			'bh_sat_enabled'         => '0',
			'bh_sat_open'            => '10:00',
			'bh_sat_close'           => '14:00',
			'bh_sun_enabled'         => '0',
			'bh_sun_open'            => '10:00',
			'bh_sun_close'           => '14:00',
			'offline_message'        => "We're offline right now. Leave a message and we'll reply on WhatsApp soon!",
			'offline_button_text'    => 'Leave a Message',

			// ── Display Rules ──────────────────────────────────────────────────
			'display_delay'    => '0',    // seconds (0 = immediately)
			'display_scroll'   => '0',    // % page scrolled (0 = disabled)
			'display_pages'    => 'all',  // all | specific | except
			'display_page_ids' => '',     // comma-separated post/page IDs
			'display_devices'  => 'all',  // all | mobile | desktop
			'display_users'    => 'all',  // all | logged_out | logged_in

			// ── Email Notifications ────────────────────────────────────────────
			'email_notify'   => '0',
			'notify_email'   => '',
			'notify_subject' => 'New WhatsApp Lead: {name} ({phone})',
			'notify_cc'      => '',

			// ── Auto-Reply (WhatsApp Cloud API) ────────────────────────────────
			'enable_auto_reply'  => '0',
			'auto_reply_message' => "Hi {name}! Thanks for reaching out. We've received your message and will reply shortly on WhatsApp.",
			'auto_reply_delay'   => '1',  // minutes
			'api_token'          => '',
			'api_phone_id'       => '',

			// ── Tracking ──────────────────────────────────────────────────────
			'ga_tracking'   => '0',
			'ga_event_name' => 'whatsapp_click',
			'fb_pixel'      => '0',
			'fb_event_name' => 'Contact',

			// ── Advanced ──────────────────────────────────────────────────────
			'custom_css' => '',
		);
	}

	public static function init_defaults(): void {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
	}

	public static function get_all(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( (array) $saved, self::defaults() );
	}

	public static function get( string $key ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function save( array $raw ): array {
		$out = array();

		// ── Button ──────────────────────────────────────────────────────────
		$out['wa_number']           = preg_replace( '/[^0-9+]/', '', sanitize_text_field( $raw['wa_number'] ?? '' ) );
		$out['button_text']         = sanitize_text_field( $raw['button_text'] ?? 'Chat with us' );
		$out['button_position']     = in_array( $raw['button_position'] ?? '', array( 'left', 'right' ), true ) ? $raw['button_position'] : 'right';
		$out['button_color']        = sanitize_hex_color( $raw['button_color'] ?? '' ) ?: '#25D366';
		$out['button_size']         = in_array( $raw['button_size'] ?? '', array( 'small', 'medium', 'large' ), true ) ? $raw['button_size'] : 'medium';
		$out['button_animation']    = in_array( $raw['button_animation'] ?? '', array( 'pulse', 'bounce', 'none' ), true ) ? $raw['button_animation'] : 'pulse';
		$out['button_icon_only']    = ! empty( $raw['button_icon_only'] ) ? '1' : '0';
		$out['button_tooltip']      = sanitize_text_field( $raw['button_tooltip'] ?? '' );
		$out['button_hide_mobile']  = ! empty( $raw['button_hide_mobile'] ) ? '1' : '0';
		$out['button_hide_desktop'] = ! empty( $raw['button_hide_desktop'] ) ? '1' : '0';
		$out['button_pos_bottom']   = max( 0, min( 500, (int) ( $raw['button_pos_bottom'] ?? 24 ) ) );
		$out['button_pos_side']     = max( 0, min( 500, (int) ( $raw['button_pos_side'] ?? 24 ) ) );
		$out['show_badge']          = ! empty( $raw['show_badge'] ) ? '1' : '0';
		$out['badge_text']          = sanitize_text_field( $raw['badge_text'] ?? '1' );

		// ── Popup ────────────────────────────────────────────────────────────
		$out['show_popup']            = ! empty( $raw['show_popup'] ) ? '1' : '0';
		$out['popup_title']           = sanitize_text_field( $raw['popup_title'] ?? '' );
		$out['popup_subtitle']        = sanitize_text_field( $raw['popup_subtitle'] ?? '' );
		$out['agent_name']            = sanitize_text_field( $raw['agent_name'] ?? '' );
		$out['chat_header_color']     = sanitize_hex_color( $raw['chat_header_color'] ?? '' ) ?: '';
		$out['show_online_status']    = ! empty( $raw['show_online_status'] ) ? '1' : '0';
		$out['online_status_text']    = sanitize_text_field( $raw['online_status_text'] ?? '' );
		$out['show_typing_indicator'] = ! empty( $raw['show_typing_indicator'] ) ? '1' : '0';
		$out['typing_delay']          = max( 0, min( 10, (int) ( $raw['typing_delay'] ?? 1 ) ) );
		$out['popup_border_radius']   = max( 0, min( 40, (int) ( $raw['popup_border_radius'] ?? 16 ) ) );

		// ── Form Fields ──────────────────────────────────────────────────────
		$out['default_message']           = sanitize_textarea_field( $raw['default_message'] ?? '' );
		$out['ask_name']                  = ! empty( $raw['ask_name'] ) ? '1' : '0';
		$out['ask_email']                 = ! empty( $raw['ask_email'] ) ? '1' : '0';
		$out['ask_message']               = ! empty( $raw['ask_message'] ) ? '1' : '0';
		$out['field_phone_label']         = sanitize_text_field( $raw['field_phone_label'] ?? '' );
		$out['field_phone_placeholder']   = sanitize_text_field( $raw['field_phone_placeholder'] ?? '' );
		$out['field_name_label']          = sanitize_text_field( $raw['field_name_label'] ?? '' );
		$out['field_name_placeholder']    = sanitize_text_field( $raw['field_name_placeholder'] ?? '' );
		$out['field_email_label']         = sanitize_text_field( $raw['field_email_label'] ?? '' );
		$out['field_email_placeholder']   = sanitize_text_field( $raw['field_email_placeholder'] ?? '' );
		$out['field_message_label']       = sanitize_text_field( $raw['field_message_label'] ?? '' );
		$out['field_message_placeholder'] = sanitize_text_field( $raw['field_message_placeholder'] ?? '' );
		$out['submit_button_text']        = sanitize_text_field( $raw['submit_button_text'] ?? '' );
		$out['success_message']           = sanitize_text_field( $raw['success_message'] ?? '' );
		$out['whatsapp_message_template'] = sanitize_textarea_field( $raw['whatsapp_message_template'] ?? '' );
		$out['chatbot_mode']              = ! empty( $raw['chatbot_mode'] ) ? '1' : '0';
		$out['chatbot_intro']             = sanitize_text_field( $raw['chatbot_intro'] ?? '' );
		$out['chatbot_next_text']         = sanitize_text_field( $raw['chatbot_next_text'] ?? '' );
		$out['chatbot_back_text']         = sanitize_text_field( $raw['chatbot_back_text'] ?? '' );
		$out['chatbot_name_question']     = sanitize_text_field( $raw['chatbot_name_question'] ?? '' );
		$out['chatbot_phone_question']    = sanitize_text_field( $raw['chatbot_phone_question'] ?? '' );
		$out['chatbot_email_question']    = sanitize_text_field( $raw['chatbot_email_question'] ?? '' );
		$out['chatbot_message_question']  = sanitize_text_field( $raw['chatbot_message_question'] ?? '' );

		// ── GDPR ─────────────────────────────────────────────────────────────
		$out['gdpr_enabled'] = ! empty( $raw['gdpr_enabled'] ) ? '1' : '0';
		$out['gdpr_text']    = wp_kses_post( $raw['gdpr_text'] ?? '' );
		$out['gdpr_url']     = esc_url_raw( $raw['gdpr_url'] ?? '' );

		// ── Business Hours ───────────────────────────────────────────────────
		$out['business_hours_enabled'] = ! empty( $raw['business_hours_enabled'] ) ? '1' : '0';
		$tz_list = timezone_identifiers_list();
		$tz      = sanitize_text_field( $raw['business_timezone'] ?? 'Asia/Kolkata' );
		$out['business_timezone'] = in_array( $tz, $tz_list, true ) ? $tz : 'Asia/Kolkata';
		foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $d ) {
			$out["bh_{$d}_enabled"] = ! empty( $raw["bh_{$d}_enabled"] ) ? '1' : '0';
			$open  = sanitize_text_field( $raw["bh_{$d}_open"]  ?? '09:00' );
			$close = sanitize_text_field( $raw["bh_{$d}_close"] ?? '18:00' );
			$out["bh_{$d}_open"]  = preg_match( '/^\d{2}:\d{2}$/', $open )  ? $open  : '09:00';
			$out["bh_{$d}_close"] = preg_match( '/^\d{2}:\d{2}$/', $close ) ? $close : '18:00';
		}
		$out['offline_message']     = sanitize_textarea_field( $raw['offline_message'] ?? '' );
		$out['offline_button_text'] = sanitize_text_field( $raw['offline_button_text'] ?? '' );

		// ── Display Rules ────────────────────────────────────────────────────
		$out['display_delay']    = max( 0, min( 300, (int) ( $raw['display_delay'] ?? 0 ) ) );
		$out['display_scroll']   = max( 0, min( 100, (int) ( $raw['display_scroll'] ?? 0 ) ) );
		$out['display_pages']    = in_array( $raw['display_pages'] ?? '', array( 'all', 'specific', 'except' ), true ) ? $raw['display_pages'] : 'all';
		$out['display_page_ids'] = sanitize_text_field( $raw['display_page_ids'] ?? '' );
		$out['display_devices']  = in_array( $raw['display_devices'] ?? '', array( 'all', 'mobile', 'desktop' ), true ) ? $raw['display_devices'] : 'all';
		$out['display_users']    = in_array( $raw['display_users'] ?? '', array( 'all', 'logged_out', 'logged_in' ), true ) ? $raw['display_users'] : 'all';

		// ── Email Notifications ──────────────────────────────────────────────
		$out['email_notify']   = ! empty( $raw['email_notify'] ) ? '1' : '0';
		$out['notify_email']   = sanitize_email( $raw['notify_email'] ?? '' );
		$out['notify_subject'] = sanitize_text_field( $raw['notify_subject'] ?? '' );
		$out['notify_cc']      = sanitize_email( $raw['notify_cc'] ?? '' );

		// ── Auto-Reply ───────────────────────────────────────────────────────
		$out['enable_auto_reply']  = ! empty( $raw['enable_auto_reply'] ) ? '1' : '0';
		$out['auto_reply_message'] = sanitize_textarea_field( $raw['auto_reply_message'] ?? '' );
		$out['auto_reply_delay']   = max( 0, min( 1440, (int) ( $raw['auto_reply_delay'] ?? 1 ) ) );
		$out['api_token']          = sanitize_text_field( $raw['api_token'] ?? '' );
		$out['api_phone_id']       = sanitize_text_field( $raw['api_phone_id'] ?? '' );

		// ── Tracking ─────────────────────────────────────────────────────────
		$out['ga_tracking']   = ! empty( $raw['ga_tracking'] ) ? '1' : '0';
		$out['ga_event_name'] = sanitize_text_field( $raw['ga_event_name'] ?? 'whatsapp_click' );
		$out['fb_pixel']      = ! empty( $raw['fb_pixel'] ) ? '1' : '0';
		$out['fb_event_name'] = sanitize_text_field( $raw['fb_event_name'] ?? 'Contact' );

		// ── Advanced ─────────────────────────────────────────────────────────
		$out['custom_css'] = wp_strip_all_tags( $raw['custom_css'] ?? '' );

		update_option( self::OPTION_KEY, $out );
		return $out;
	}

	/**
	 * Returns true if current time falls within business hours.
	 * Always returns true when business hours are disabled.
	 */
	public static function is_business_hours(): bool {
		if ( ! self::get( 'business_hours_enabled' ) ) {
			return true;
		}

		$tz = self::get( 'business_timezone' ) ?: 'Asia/Kolkata';
		try {
			$now = new DateTime( 'now', new DateTimeZone( $tz ) );
		} catch ( Exception $e ) {
			return true;
		}

		$day_map = array( 0 => 'sun', 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat' );
		$day     = $day_map[ (int) $now->format( 'w' ) ];

		if ( ! self::get( "bh_{$day}_enabled" ) ) {
			return false;
		}

		$open_t  = (int) str_replace( ':', '', self::get( "bh_{$day}_open" )  ?: '09:00' );
		$close_t = (int) str_replace( ':', '', self::get( "bh_{$day}_close" ) ?: '18:00' );
		$now_t   = (int) $now->format( 'Hi' );

		return $now_t >= $open_t && $now_t < $close_t;
	}

	/**
	 * Server-side display rule checks (device + user state + page filter).
	 */
	public static function should_display(): bool {
		$s = self::get_all();

		if ( '1' === $s['button_hide_mobile']  && wp_is_mobile() )    return false;
		if ( '1' === $s['button_hide_desktop'] && ! wp_is_mobile() )  return false;
		if ( 'logged_out' === $s['display_users'] && is_user_logged_in() )   return false;
		if ( 'logged_in'  === $s['display_users'] && ! is_user_logged_in() ) return false;

		if ( 'specific' === $s['display_pages'] || 'except' === $s['display_pages'] ) {
			$ids = array_filter( array_map( 'absint', explode( ',', (string) $s['display_page_ids'] ) ) );
			if ( ! empty( $ids ) ) {
				$current = (int) get_queried_object_id();
				$match   = in_array( $current, $ids, true );
				if ( 'specific' === $s['display_pages'] && ! $match ) return false;
				if ( 'except'   === $s['display_pages'] &&   $match ) return false;
			}
		}

		return true;
	}

	/**
	 * Returns a list of common timezones grouped for the <select>.
	 */
	public static function timezone_list(): array {
		$regions = array(
			'Africa'     => DateTimeZone::AFRICA,
			'America'    => DateTimeZone::AMERICA,
			'Antarctica' => DateTimeZone::ANTARCTICA,
			'Asia'       => DateTimeZone::ASIA,
			'Atlantic'   => DateTimeZone::ATLANTIC,
			'Australia'  => DateTimeZone::AUSTRALIA,
			'Europe'     => DateTimeZone::EUROPE,
			'Indian'     => DateTimeZone::INDIAN,
			'Pacific'    => DateTimeZone::PACIFIC,
			'UTC'        => DateTimeZone::UTC,
		);

		$zones = array();
		foreach ( $regions as $name => $mask ) {
			$zones[ $name ] = DateTimeZone::listIdentifiers( $mask );
		}
		return $zones;
	}
}
