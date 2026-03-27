<?php
/**
 * Lazy loading via output buffering — adds loading="lazy" to img and iframe tags.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Lazy_Load {

	private $settings;
	private $img_count = 0;

	public function __construct( $settings ) {
		$this->settings = $settings;
		add_action( 'template_redirect', array( $this, 'start_buffer' ), 0 );
	}

	public function start_buffer() {
		ob_start( array( $this, 'process' ) );
	}

	public function process( $html ) {
		if ( empty( $html ) || ! is_string( $html ) ) {
			return $html;
		}

		$this->img_count = 0;
		$skip            = max( 0, (int) $this->settings['lazy_load_skip_first'] );

		if ( $this->settings['lazy_load_images'] ) {
			$html = preg_replace_callback(
				'/<img(\s[^>]*)?\/?>/i',
				function ( $m ) use ( $skip ) {
					$this->img_count++;
					$tag = $m[0];

					// Never lazy-load above-the-fold or already-lazy images.
					if ( $this->img_count <= $skip || false !== strpos( $tag, 'loading=' ) ) {
						return $tag;
					}

					return str_replace( '<img', '<img loading="lazy"', $tag );
				},
				$html
			);
		}

		if ( $this->settings['lazy_load_iframes'] ) {
			$html = preg_replace_callback(
				'/<iframe(\s[^>]*)?\/?>/i',
				function ( $m ) {
					$tag = $m[0];
					if ( false !== strpos( $tag, 'loading=' ) ) {
						return $tag;
					}
					return str_replace( '<iframe', '<iframe loading="lazy"', $tag );
				},
				$html
			);
		}

		return $html;
	}
}
