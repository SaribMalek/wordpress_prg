<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$img_total   = WSO_Image_Optimizer::count_images();
$cache_count = WSO_Page_Cache::get_count();
$cache_size  = WSO_Page_Cache::format_size( WSO_Page_Cache::get_size() );
$webp_ok     = function_exists( 'imagewebp' );
?>
<div class="wso-wrap">

	<!-- ── Header ── -->
	<header class="wso-header">
		<div class="wso-header-brand">
			<div class="wso-header-icon">
				<span class="dashicons dashicons-performance"></span>
			</div>
			<div>
				<h1><?php esc_html_e( 'Website Speed Optimizer', 'website-speed-optimizer' ); ?></h1>
				<p><?php esc_html_e( 'Image compression · Lazy loading · CSS/JS · Page cache', 'website-speed-optimizer' ); ?></p>
			</div>
		</div>
		<div class="wso-header-actions">
			<button id="wso-save-btn" class="wso-btn wso-btn-primary">
				<span class="dashicons dashicons-saved"></span>
				<?php esc_html_e( 'Save Settings', 'website-speed-optimizer' ); ?>
			</button>
			<span id="wso-save-msg" class="wso-save-msg"></span>
		</div>
	</header>

	<!-- ── Score + Stats ── -->
	<div class="wso-overview">
		<div class="wso-score-card">
			<div class="wso-score-ring" style="--score:<?php echo esc_attr( $score ); ?>">
				<div class="wso-score-inner">
					<span id="wso-score-value" class="wso-score-num"><?php echo esc_html( $score ); ?></span>
					<span class="wso-score-label"><?php esc_html_e( '/ 100', 'website-speed-optimizer' ); ?></span>
				</div>
			</div>
			<div class="wso-score-meta">
				<strong><?php esc_html_e( 'Performance Score', 'website-speed-optimizer' ); ?></strong>
				<p><?php esc_html_e( 'Enable more features to raise your score.', 'website-speed-optimizer' ); ?></p>
			</div>
		</div>

		<div class="wso-stats-grid">
			<div class="wso-stat">
				<span class="wso-stat-icon wso-stat-icon--images dashicons dashicons-images-alt2"></span>
				<div>
					<strong><?php echo esc_html( number_format_i18n( $img_total ) ); ?></strong>
					<span><?php esc_html_e( 'Images in Library', 'website-speed-optimizer' ); ?></span>
				</div>
			</div>
			<div class="wso-stat">
				<span class="wso-stat-icon wso-stat-icon--cache dashicons dashicons-database"></span>
				<div>
					<strong id="wso-stat-count"><?php echo esc_html( number_format_i18n( $cache_count ) ); ?></strong>
					<span><?php esc_html_e( 'Cached Pages', 'website-speed-optimizer' ); ?></span>
				</div>
			</div>
			<div class="wso-stat">
				<span class="wso-stat-icon wso-stat-icon--size dashicons dashicons-media-archive"></span>
				<div>
					<strong id="wso-stat-size"><?php echo esc_html( $cache_size ); ?></strong>
					<span><?php esc_html_e( 'Cache Size', 'website-speed-optimizer' ); ?></span>
				</div>
			</div>
			<div class="wso-stat">
				<span class="wso-stat-icon wso-stat-icon--webp dashicons dashicons-image-rotate"></span>
				<div>
					<strong><?php echo $webp_ok ? esc_html__( 'Supported', 'website-speed-optimizer' ) : esc_html__( 'Not Available', 'website-speed-optimizer' ); ?></strong>
					<span><?php esc_html_e( 'WebP Support', 'website-speed-optimizer' ); ?></span>
				</div>
			</div>
		</div>
	</div>

	<!-- ── Tabs ── -->
	<nav class="wso-tabs-nav">
		<button class="wso-tab-btn is-active" data-tab="images">
			<span class="dashicons dashicons-images-alt2"></span><?php esc_html_e( 'Images', 'website-speed-optimizer' ); ?>
		</button>
		<button class="wso-tab-btn" data-tab="lazyload">
			<span class="dashicons dashicons-visibility"></span><?php esc_html_e( 'Lazy Load', 'website-speed-optimizer' ); ?>
		</button>
		<button class="wso-tab-btn" data-tab="assets">
			<span class="dashicons dashicons-editor-code"></span><?php esc_html_e( 'CSS / JS', 'website-speed-optimizer' ); ?>
		</button>
		<button class="wso-tab-btn" data-tab="cache">
			<span class="dashicons dashicons-database"></span><?php esc_html_e( 'Cache', 'website-speed-optimizer' ); ?>
		</button>
		<button class="wso-tab-btn" data-tab="server">
			<span class="dashicons dashicons-admin-network"></span><?php esc_html_e( 'Server', 'website-speed-optimizer' ); ?>
		</button>
	</nav>

	<!-- ── Tab: Images ── -->
	<div class="wso-tab-panel is-active" id="wso-tab-images">
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Image Optimization', 'website-speed-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'Compress JPEG/PNG images on upload and optionally convert to WebP.', 'website-speed-optimizer' ); ?></p>
			</div>
			<div class="wso-card-body">

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Image Compression', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Reduce JPEG/PNG file size on upload using WordPress image editor.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="image_compression" value="1" <?php checked( $settings['image_compression'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row wso-sub-row" id="row-image-quality">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'JPEG Quality', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Lower = smaller file size. Recommended: 75–85.', 'website-speed-optimizer' ); ?></span>
					</div>
					<div class="wso-range-wrap">
						<input type="range" name="image_quality" min="50" max="100" step="1"
							value="<?php echo esc_attr( $settings['image_quality'] ); ?>"
							class="wso-range" id="wso-quality-range">
						<output class="wso-range-output" id="wso-quality-output"><?php echo esc_html( $settings['image_quality'] ); ?></output>
					</div>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong>
							<?php esc_html_e( 'WebP Conversion', 'website-speed-optimizer' ); ?>
							<?php if ( ! $webp_ok ) : ?>
								<span class="wso-badge wso-badge-warn"><?php esc_html_e( 'GD WebP not available', 'website-speed-optimizer' ); ?></span>
							<?php endif; ?>
						</strong>
						<span><?php esc_html_e( 'Automatically create a .webp copy of every uploaded image.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="webp_conversion" value="1"
							<?php checked( $settings['webp_conversion'] ); ?>
							<?php disabled( ! $webp_ok ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

			</div>
		</div>

		<!-- Bulk Optimize -->
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Bulk Optimize Existing Images', 'website-speed-optimizer' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: number of images */
						esc_html__( 'Re-compress the %s images already in your media library.', 'website-speed-optimizer' ),
						'<strong>' . esc_html( number_format_i18n( $img_total ) ) . '</strong>'
					);
					?>
				</p>
			</div>
			<div class="wso-card-body">
				<div class="wso-bulk-bar-wrap" id="wso-bulk-bar-wrap" style="display:none;">
					<div class="wso-bulk-bar">
						<div class="wso-bulk-bar-fill" id="wso-bulk-bar-fill"></div>
					</div>
					<p id="wso-bulk-status" class="wso-bulk-status"></p>
				</div>
				<button id="wso-bulk-start" class="wso-btn wso-btn-secondary" <?php echo 0 === $img_total ? 'disabled' : ''; ?>>
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e( 'Start Bulk Optimization', 'website-speed-optimizer' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- ── Tab: Lazy Load ── -->
	<div class="wso-tab-panel" id="wso-tab-lazyload">
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Lazy Loading', 'website-speed-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'Defer off-screen images and iframes until the visitor scrolls near them.', 'website-speed-optimizer' ); ?></p>
			</div>
			<div class="wso-card-body">

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Lazy Load Images', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Adds loading="lazy" to all &lt;img&gt; tags in page output.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="lazy_load_images" value="1" <?php checked( $settings['lazy_load_images'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Lazy Load Iframes', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Adds loading="lazy" to all &lt;iframe&gt; tags (YouTube embeds, maps, etc.).', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="lazy_load_iframes" value="1" <?php checked( $settings['lazy_load_iframes'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Skip First N Images', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Above-the-fold images should load immediately. Typically 1–3.', 'website-speed-optimizer' ); ?></span>
					</div>
					<input type="number" name="lazy_load_skip_first" min="0" max="10" class="wso-number-input"
						value="<?php echo esc_attr( $settings['lazy_load_skip_first'] ); ?>">
				</div>

			</div>
		</div>
	</div>

	<!-- ── Tab: CSS / JS ── -->
	<div class="wso-tab-panel" id="wso-tab-assets">
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'CSS Optimization', 'website-speed-optimizer' ); ?></h2>
			</div>
			<div class="wso-card-body">
				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Minify CSS', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Strip whitespace and comments from local stylesheets and serve cached minified versions.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="minify_css" value="1" <?php checked( $settings['minify_css'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>
			</div>
		</div>

		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'JavaScript Optimization', 'website-speed-optimizer' ); ?></h2>
			</div>
			<div class="wso-card-body">

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Defer JavaScript', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Add defer attribute so scripts do not block page rendering. jQuery is excluded.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="defer_js" value="1" <?php checked( $settings['defer_js'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Move JS to Footer', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Force non-essential scripts to load after page content. jQuery is excluded.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="move_js_to_footer" value="1" <?php checked( $settings['move_js_to_footer'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Remove Query Strings', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Remove ?ver= from CSS/JS URLs to improve proxy and CDN caching.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="remove_query_strings" value="1" <?php checked( $settings['remove_query_strings'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

			</div>
		</div>
	</div>

	<!-- ── Tab: Cache ── -->
	<div class="wso-tab-panel" id="wso-tab-cache">
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Page Cache', 'website-speed-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'Serve static HTML snapshots of pages to anonymous visitors — dramatically reduces server load.', 'website-speed-optimizer' ); ?></p>
			</div>
			<div class="wso-card-body">

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Enable Page Cache', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Logged-in users, POST requests, and WooCommerce cart pages are never cached.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="page_cache" value="1" <?php checked( $settings['page_cache'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Cache Expiry', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'How many seconds before a cached page is regenerated.', 'website-speed-optimizer' ); ?></span>
					</div>
					<div class="wso-select-wrap">
						<select name="cache_expiry" class="wso-select">
							<?php
							$options = array(
								1800  => __( '30 minutes', 'website-speed-optimizer' ),
								3600  => __( '1 hour', 'website-speed-optimizer' ),
								7200  => __( '2 hours', 'website-speed-optimizer' ),
								21600 => __( '6 hours', 'website-speed-optimizer' ),
								43200 => __( '12 hours', 'website-speed-optimizer' ),
								86400 => __( '24 hours', 'website-speed-optimizer' ),
							);
							foreach ( $options as $val => $label ) {
								printf(
									'<option value="%s"%s>%s</option>',
									esc_attr( $val ),
									selected( (int) $settings['cache_expiry'], $val, false ),
									esc_html( $label )
								);
							}
							?>
						</select>
					</div>
				</div>

			</div>
		</div>

		<!-- Cache status / clear -->
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Cache Status', 'website-speed-optimizer' ); ?></h2>
			</div>
			<div class="wso-card-body">
				<div class="wso-cache-stats">
					<div class="wso-cache-stat">
						<span id="wso-cache-count"><?php echo esc_html( number_format_i18n( $cache_count ) ); ?></span>
						<label><?php esc_html_e( 'Cached pages', 'website-speed-optimizer' ); ?></label>
					</div>
					<div class="wso-cache-stat">
						<span id="wso-cache-size"><?php echo esc_html( $cache_size ); ?></span>
						<label><?php esc_html_e( 'Cache size', 'website-speed-optimizer' ); ?></label>
					</div>
				</div>
				<button id="wso-clear-cache" class="wso-btn wso-btn-danger">
					<span class="dashicons dashicons-trash"></span>
					<?php esc_html_e( 'Clear All Cache', 'website-speed-optimizer' ); ?>
				</button>
				<span id="wso-clear-msg" class="wso-inline-msg"></span>
			</div>
		</div>
	</div>

	<!-- ── Tab: Server ── -->
	<div class="wso-tab-panel" id="wso-tab-server">
		<div class="wso-card">
			<div class="wso-card-header">
				<h2><?php esc_html_e( 'Server-Level Optimizations', 'website-speed-optimizer' ); ?></h2>
				<p><?php esc_html_e( 'These rules are written to your .htaccess file and require Apache with mod_deflate / mod_expires.', 'website-speed-optimizer' ); ?></p>
			</div>
			<div class="wso-card-body">

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'GZIP Compression', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Compress HTML, CSS, JS, and SVG responses with mod_deflate. Reduces transfer size by 60–70%.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="enable_gzip" value="1" <?php checked( $settings['enable_gzip'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

				<div class="wso-feature-row">
					<div class="wso-feature-info">
						<strong><?php esc_html_e( 'Browser Cache Headers', 'website-speed-optimizer' ); ?></strong>
						<span><?php esc_html_e( 'Tell browsers to cache images for 1 year, CSS/JS for 1 month. Eliminates repeat downloads for returning visitors.', 'website-speed-optimizer' ); ?></span>
					</div>
					<label class="wso-toggle">
						<input type="checkbox" name="browser_cache" value="1" <?php checked( $settings['browser_cache'] ); ?>>
						<span class="wso-slider"></span>
					</label>
				</div>

			</div>
		</div>

		<div class="wso-card wso-info-card">
			<div class="wso-card-body">
				<span class="dashicons dashicons-info-outline"></span>
				<div>
					<strong><?php esc_html_e( 'Apache Only', 'website-speed-optimizer' ); ?></strong>
					<p><?php esc_html_e( 'These features modify your .htaccess file and have no effect on Nginx or other servers. For Nginx, add the equivalent rules manually in your server config.', 'website-speed-optimizer' ); ?></p>
				</div>
			</div>
		</div>
	</div>

</div><!-- .wso-wrap -->
