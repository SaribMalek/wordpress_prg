<?php
/**
 * Settings manager.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Settings {

	const OPTION_KEY = 'wso_settings';

	public static function defaults() {
		return array(
			// Image
			'image_compression'    => true,
			'image_quality'        => 82,
			'webp_conversion'      => false,
			// Lazy Load
			'lazy_load_images'     => true,
			'lazy_load_iframes'    => true,
			'lazy_load_skip_first' => 1,
			// CSS / JS
			'minify_css'           => false,
			'defer_js'             => true,
			'move_js_to_footer'    => false,
			'remove_query_strings' => true,
			// Cache
			'page_cache'           => false,
			'cache_expiry'         => 3600,
			// Server
			'enable_gzip'          => false,
			'browser_cache'        => false,
		);
	}

	public static function init_defaults() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
	}

	public static function get_all() {
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( (array) $saved, self::defaults() );
	}

	public static function get( $key ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function save( $raw ) {
		$defaults  = self::defaults();
		$settings  = array();

		foreach ( $defaults as $key => $default ) {
			if ( is_bool( $default ) ) {
				$settings[ $key ] = ! empty( $raw[ $key ] );
			} elseif ( is_int( $default ) ) {
				$settings[ $key ] = isset( $raw[ $key ] ) ? absint( $raw[ $key ] ) : $default;
			} else {
				$settings[ $key ] = isset( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : $default;
			}
		}

		update_option( self::OPTION_KEY, $settings );
		return $settings;
	}

	/**
	 * Returns a 0-100 score based on how many features are enabled.
	 */
	public static function performance_score() {
		$s      = self::get_all();
		$points = array(
			'image_compression'    => 12,
			'webp_conversion'      => 10,
			'lazy_load_images'     => 10,
			'lazy_load_iframes'    => 5,
			'minify_css'           => 10,
			'defer_js'             => 10,
			'move_js_to_footer'    => 8,
			'remove_query_strings' => 5,
			'page_cache'           => 15,
			'enable_gzip'          => 10,
			'browser_cache'        => 5,
		);

		$total = array_sum( $points );
		$score = 0;

		foreach ( $points as $key => $pts ) {
			if ( ! empty( $s[ $key ] ) ) {
				$score += $pts;
			}
		}

		return (int) round( ( $score / $total ) * 100 );
	}
}
