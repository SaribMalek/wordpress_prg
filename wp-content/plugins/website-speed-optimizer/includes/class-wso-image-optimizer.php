<?php
/**
 * Image optimization: compression on upload and optional WebP conversion.
 *
 * @package WebsiteSpeedOptimizer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSO_Image_Optimizer {

	private $settings;

	public function __construct( $settings ) {
		$this->settings = $settings;

		if ( $settings['image_compression'] ) {
			add_filter( 'jpeg_quality',            array( $this, 'set_quality' ) );
			add_filter( 'wp_editor_set_quality',   array( $this, 'set_quality' ) );
		}

		if ( $settings['webp_conversion'] ) {
			add_filter( 'wp_handle_upload', array( $this, 'convert_to_webp' ) );
		}
	}

	/**
	 * Return configured JPEG quality.
	 */
	public function set_quality() {
		return (int) $this->settings['image_quality'];
	}

	/**
	 * Create a .webp copy of every uploaded JPEG or PNG.
	 */
	public function convert_to_webp( $upload ) {
		$mime = isset( $upload['type'] ) ? $upload['type'] : '';

		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			return $upload;
		}

		if ( ! function_exists( 'imagewebp' ) ) {
			return $upload;
		}

		$file = $upload['file'];
		$webp = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $file );
		$src  = null;

		if ( 'image/jpeg' === $mime ) {
			$src = @imagecreatefromjpeg( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} elseif ( 'image/png' === $mime ) {
			$src = @imagecreatefrompng( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( $src ) {
				imagepalettetotruecolor( $src );
				imagealphablending( $src, true );
				imagesavealpha( $src, true );
			}
		}

		if ( $src ) {
			imagewebp( $src, $webp, (int) $this->settings['image_quality'] );
			imagedestroy( $src );
		}

		return $upload;
	}

	/**
	 * Re-compress a single attachment. Used by bulk-optimize AJAX.
	 */
	public static function optimize_attachment( $attachment_id ) {
		$file = get_attached_file( $attachment_id );

		if ( ! $file || ! file_exists( $file ) ) {
			return false;
		}

		$quality = (int) WSO_Settings::get( 'image_quality' );
		$editor  = wp_get_image_editor( $file );

		if ( is_wp_error( $editor ) ) {
			return false;
		}

		$editor->set_quality( $quality );
		$result = $editor->save( $file );

		if ( is_wp_error( $result ) ) {
			return false;
		}

		// Regenerate thumbnails metadata.
		$metadata = wp_generate_attachment_metadata( $attachment_id, $file );
		wp_update_attachment_metadata( $attachment_id, $metadata );

		return true;
	}

	/**
	 * Count total images available for bulk optimization.
	 */
	public static function count_images() {
		$query = new WP_Query( array(
			'post_type'      => 'attachment',
			'post_mime_type' => array( 'image/jpeg', 'image/png' ),
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
		return (int) $query->found_posts;
	}
}
