<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'aics_register_admin_menu' );
add_action( 'admin_enqueue_scripts', 'aics_enqueue_admin_assets' );
add_action( 'admin_post_aics_save_settings', 'aics_handle_save_settings' );
add_action( 'admin_post_aics_generate_blog', 'aics_handle_generate_blog' );

function aics_register_admin_menu() {
	add_menu_page(
		__( 'AI Content Suite', 'ai-content-suite' ),
		__( 'AI Content Suite', 'ai-content-suite' ),
		'manage_options',
		'aics-dashboard',
		'aics_render_admin_page',
		'dashicons-superhero-alt',
		58
	);

	add_submenu_page(
		'aics-dashboard',
		__( 'Dashboard', 'ai-content-suite' ),
		__( 'Dashboard', 'ai-content-suite' ),
		'manage_options',
		'aics-dashboard',
		'aics_render_admin_page'
	);

	add_submenu_page(
		'aics-dashboard',
		__( 'Blog Writer', 'ai-content-suite' ),
		__( 'Blog Writer', 'ai-content-suite' ),
		'manage_options',
		'aics-blog-writer',
		'aics_render_admin_page'
	);

	add_submenu_page(
		'aics-dashboard',
		__( 'Settings', 'ai-content-suite' ),
		__( 'Settings', 'ai-content-suite' ),
		'manage_options',
		'aics-settings',
		'aics_render_admin_page'
	);
}

function aics_enqueue_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'aics' ) && 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}

	wp_enqueue_style( 'aics-admin', AICS_PLUGIN_URL . 'assets/css/admin.css', array(), AICS_VERSION );
	wp_enqueue_script( 'aics-admin', AICS_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), AICS_VERSION, true );
	wp_localize_script(
		'aics-admin',
		'aicsAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'aics_admin_nonce' ),
		)
	);
}

function aics_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'ai-content-suite' ) );
	}

	$page     = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'aics-dashboard';
	$settings = aics_get_settings();
	$notice   = aics_get_admin_notice();
	$tabs     = array(
		'aics-dashboard'   => __( 'Dashboard', 'ai-content-suite' ),
		'aics-blog-writer' => __( 'Blog Writer', 'ai-content-suite' ),
		'aics-settings'    => __( 'Settings', 'ai-content-suite' ),
	);
	?>
	<div class="wrap aics-admin-wrap">
		<div class="aics-admin-hero">
			<div class="aics-admin-hero__content">
				<span class="aics-admin-eyebrow"><?php esc_html_e( 'AI publishing workspace', 'ai-content-suite' ); ?></span>
				<h1><?php esc_html_e( 'AI Content Suite', 'ai-content-suite' ); ?></h1>
				<p><?php esc_html_e( 'Plan content, generate articles, configure automation, and shape the chatbot experience from one polished control room.', 'ai-content-suite' ); ?></p>
			</div>
			<div class="aics-admin-hero__badge">
				<span><?php echo esc_html( strtoupper( aics_get_provider_label( $settings['provider'] ) ) ); ?></span>
				<strong><?php esc_html_e( 'Active Provider', 'ai-content-suite' ); ?></strong>
			</div>
		</div>

		<nav class="aics-admin-tabs" aria-label="<?php esc_attr_e( 'AI Content Suite navigation', 'ai-content-suite' ); ?>">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a class="aics-admin-tab <?php echo $page === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible aics-admin-notice"><p><?php echo wp_kses_post( $notice['message'] ); ?></p></div>
		<?php endif; ?>

		<?php if ( 'aics-blog-writer' === $page ) : ?>
			<?php aics_render_blog_writer_page( $settings ); ?>
		<?php elseif ( 'aics-settings' === $page ) : ?>
			<?php aics_render_settings_page( $settings ); ?>
		<?php else : ?>
			<?php aics_render_dashboard_page( $settings ); ?>
		<?php endif; ?>
	</div>
	<?php
}

function aics_render_dashboard_page( $settings ) {
	$posts_count   = wp_count_posts( 'post' );
	$keyword_queue = aics_get_keyword_queue();
	$generation_cap = max( 1, (int) $settings['free_monthly_limit'] );
	$generated_this_month = isset( $settings['generated_this_month'] ) ? (int) $settings['generated_this_month'] : 0;
	?>
	<div class="aics-grid aics-grid-3 aics-stat-grid">
		<div class="aics-card aics-stat-card aics-stat-card--violet">
			<span class="aics-card-kicker"><?php esc_html_e( 'Writing engine', 'ai-content-suite' ); ?></span>
			<h2><?php esc_html_e( 'Auto Blog Writer', 'ai-content-suite' ); ?></h2>
			<p><?php esc_html_e( 'Generate full blog posts from keywords, then save as draft or publish instantly.', 'ai-content-suite' ); ?></p>
			<p class="aics-stat-line"><strong><?php echo esc_html( count( $keyword_queue ) ); ?></strong> <?php esc_html_e( 'queued keywords', 'ai-content-suite' ); ?></p>
		</div>
		<div class="aics-card aics-stat-card aics-stat-card--teal">
			<span class="aics-card-kicker"><?php esc_html_e( 'Lead assistant', 'ai-content-suite' ); ?></span>
			<h2><?php esc_html_e( 'Website Chatbot', 'ai-content-suite' ); ?></h2>
			<p><?php esc_html_e( 'Show a floating AI chatbot, answer questions from site content, and capture leads.', 'ai-content-suite' ); ?></p>
			<p class="aics-stat-line"><strong><?php echo esc_html( $settings['chatbot_enabled'] ? __( 'Enabled', 'ai-content-suite' ) : __( 'Disabled', 'ai-content-suite' ) ); ?></strong></p>
		</div>
		<div class="aics-card aics-stat-card aics-stat-card--amber">
			<span class="aics-card-kicker"><?php esc_html_e( 'Search performance', 'ai-content-suite' ); ?></span>
			<h2><?php esc_html_e( 'AI SEO Optimizer', 'ai-content-suite' ); ?></h2>
			<p><?php esc_html_e( 'Generate meta titles, meta descriptions, schema suggestions, and keyword guidance.', 'ai-content-suite' ); ?></p>
			<p class="aics-stat-line"><strong><?php echo esc_html( (string) $posts_count->publish ); ?></strong> <?php esc_html_e( 'published posts ready for SEO tuning', 'ai-content-suite' ); ?></p>
		</div>
	</div>

	<div class="aics-grid aics-grid-2">
		<div class="aics-card aics-feature-card">
			<div class="aics-card-heading">
				<div>
					<span class="aics-card-kicker"><?php esc_html_e( 'System overview', 'ai-content-suite' ); ?></span>
					<h2><?php esc_html_e( 'Quick Start', 'ai-content-suite' ); ?></h2>
				</div>
				<div class="aics-mini-metrics">
					<div>
						<span><?php esc_html_e( 'Monthly usage', 'ai-content-suite' ); ?></span>
						<strong><?php echo esc_html( $generated_this_month . '/' . $generation_cap ); ?></strong>
					</div>
					<div>
						<span><?php esc_html_e( 'Provider', 'ai-content-suite' ); ?></span>
						<strong><?php echo esc_html( aics_get_provider_label( $settings['provider'] ) ); ?></strong>
					</div>
				</div>
			</div>
			<ol class="aics-checklist">
				<li><?php esc_html_e( 'Add your OpenAI or Gemini API key in Settings.', 'ai-content-suite' ); ?></li>
				<li><?php esc_html_e( 'Generate a blog post from a keyword.', 'ai-content-suite' ); ?></li>
				<li><?php esc_html_e( 'Enable the chatbot to show it on the website frontend.', 'ai-content-suite' ); ?></li>
				<li><?php esc_html_e( 'Use the SEO meta box inside posts to optimize content.', 'ai-content-suite' ); ?></li>
			</ol>
		</div>
		<div class="aics-card aics-feature-card aics-feature-card--accent">
			<span class="aics-card-kicker"><?php esc_html_e( 'Growth blueprint', 'ai-content-suite' ); ?></span>
			<h2><?php esc_html_e( 'Monetization Idea', 'ai-content-suite' ); ?></h2>
			<ul class="aics-bullet-list">
				<li><?php esc_html_e( 'Free: limited generations, one chatbot profile, basic SEO.', 'ai-content-suite' ); ?></li>
				<li><?php esc_html_e( 'Pro: unlimited generations, bulk writing, richer training, advanced SEO automations.', 'ai-content-suite' ); ?></li>
			</ul>
			<div class="aics-callout-strip">
				<div>
					<span><?php esc_html_e( 'Chatbot leads', 'ai-content-suite' ); ?></span>
					<strong><?php echo esc_html( $settings['chatbot_collect_lead'] ? __( 'Enabled', 'ai-content-suite' ) : __( 'Off', 'ai-content-suite' ) ); ?></strong>
				</div>
				<div>
					<span><?php esc_html_e( 'Automation', 'ai-content-suite' ); ?></span>
					<strong><?php echo esc_html( $settings['auto_blog_enabled'] ? ucfirst( $settings['auto_blog_frequency'] ) : __( 'Manual', 'ai-content-suite' ) ); ?></strong>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function aics_render_blog_writer_page( $settings ) {
	$categories = get_categories( array( 'hide_empty' => false ) );
	$authors    = get_users( array( 'who' => 'authors' ) );
	?>
	<div class="aics-card aics-panel-card">
		<div class="aics-card-heading">
			<div>
				<span class="aics-card-kicker"><?php esc_html_e( 'Manual generation', 'ai-content-suite' ); ?></span>
				<h2><?php esc_html_e( 'Generate Blog Post', 'ai-content-suite' ); ?></h2>
				<p><?php esc_html_e( 'Turn a single keyword into a draft-ready article with title, excerpt, body content, tags, and SEO metadata.', 'ai-content-suite' ); ?></p>
			</div>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aics-form-grid">
			<input type="hidden" name="action" value="aics_generate_blog">
			<?php wp_nonce_field( 'aics_generate_blog_action', 'aics_generate_blog_nonce' ); ?>

			<div>
				<label for="aics_keyword"><?php esc_html_e( 'Keyword', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_keyword" name="keyword" required placeholder="<?php esc_attr_e( 'e.g. Best AI tools for ecommerce', 'ai-content-suite' ); ?>">
			</div>
			<div>
				<label for="aics_post_status"><?php esc_html_e( 'Post Status', 'ai-content-suite' ); ?></label>
				<select id="aics_post_status" name="post_status">
					<?php foreach ( aics_get_available_post_statuses() as $status => $label ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $settings['auto_blog_post_status'], $status ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="aics_category"><?php esc_html_e( 'Category', 'ai-content-suite' ); ?></label>
				<select id="aics_category" name="category">
					<option value="0"><?php esc_html_e( 'None', 'ai-content-suite' ); ?></option>
					<?php foreach ( $categories as $category ) : ?>
						<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( (int) $settings['auto_blog_category'], (int) $category->term_id ); ?>><?php echo esc_html( $category->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="aics_author"><?php esc_html_e( 'Author', 'ai-content-suite' ); ?></label>
				<select id="aics_author" name="author">
					<?php foreach ( $authors as $author ) : ?>
						<option value="<?php echo esc_attr( $author->ID ); ?>" <?php selected( (int) $settings['auto_blog_author'], (int) $author->ID ); ?>><?php echo esc_html( $author->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="aics-form-actions">
				<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Generate Blog Post', 'ai-content-suite' ); ?></button>
			</div>
		</form>
	</div>
	<?php
}

function aics_render_settings_page( $settings ) {
	$selected_encryption = isset( $settings['smtp_encryption'] ) ? (string) $settings['smtp_encryption'] : '';

	if ( ! in_array( $selected_encryption, array( 'tls', 'ssl', 'none' ), true ) ) {
		$selected_encryption = ! empty( $settings['smtp_use_ssl'] ) ? 'ssl' : ( ! empty( $settings['smtp_use_tls'] ) ? 'tls' : 'none' );
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aics-card aics-settings-shell">
		<input type="hidden" name="action" value="aics_save_settings">
		<?php wp_nonce_field( 'aics_save_settings_action', 'aics_save_settings_nonce' ); ?>

		<div class="aics-settings-intro">
			<div>
				<span class="aics-card-kicker"><?php esc_html_e( 'Configuration', 'ai-content-suite' ); ?></span>
				<h2><?php esc_html_e( 'Settings', 'ai-content-suite' ); ?></h2>
				<p><?php esc_html_e( 'Tune models, automation, chatbot behavior, and SMTP details from one clean workspace.', 'ai-content-suite' ); ?></p>
			</div>
			<div class="aics-settings-pills">
				<span><?php echo esc_html( aics_get_provider_label( $settings['provider'] ) ); ?></span>
				<span><?php echo esc_html( $settings['chatbot_enabled'] ? __( 'Chatbot On', 'ai-content-suite' ) : __( 'Chatbot Off', 'ai-content-suite' ) ); ?></span>
				<span><?php echo esc_html( $settings['auto_blog_enabled'] ? __( 'Automation On', 'ai-content-suite' ) : __( 'Automation Off', 'ai-content-suite' ) ); ?></span>
			</div>
		</div>

		<div class="aics-settings-section">
		<h2><?php esc_html_e( 'API Settings', 'ai-content-suite' ); ?></h2>
		<div class="aics-form-grid">
			<div>
				<label for="aics_provider"><?php esc_html_e( 'Provider', 'ai-content-suite' ); ?></label>
				<select id="aics_provider" name="settings[provider]">
					<option value="openai" <?php selected( $settings['provider'], 'openai' ); ?>>OpenAI</option>
					<option value="gemini" <?php selected( $settings['provider'], 'gemini' ); ?>>Gemini</option>
				</select>
			</div>
			<div>
				<label for="aics_openai_model"><?php esc_html_e( 'OpenAI Model', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_openai_model" name="settings[openai_model]" value="<?php echo esc_attr( $settings['openai_model'] ); ?>">
			</div>
			<div>
				<label for="aics_openai_api_key"><?php esc_html_e( 'OpenAI API Key', 'ai-content-suite' ); ?></label>
				<input type="password" id="aics_openai_api_key" name="settings[openai_api_key]" value="<?php echo esc_attr( $settings['openai_api_key'] ); ?>">
			</div>
			<div>
				<label for="aics_gemini_model"><?php esc_html_e( 'Gemini Model', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_gemini_model" name="settings[gemini_model]" value="<?php echo esc_attr( $settings['gemini_model'] ); ?>">
			</div>
			<div>
				<label for="aics_gemini_api_key"><?php esc_html_e( 'Gemini API Key', 'ai-content-suite' ); ?></label>
				<input type="password" id="aics_gemini_api_key" name="settings[gemini_api_key]" value="<?php echo esc_attr( $settings['gemini_api_key'] ); ?>">
			</div>
			<div>
				<label for="aics_free_limit"><?php esc_html_e( 'Free Monthly Generation Limit', 'ai-content-suite' ); ?></label>
				<input type="number" id="aics_free_limit" name="settings[free_monthly_limit]" min="1" value="<?php echo esc_attr( (string) $settings['free_monthly_limit'] ); ?>">
			</div>
		</div>
		</div>

		<div class="aics-settings-section">
		<h2><?php esc_html_e( 'Auto Blog Settings', 'ai-content-suite' ); ?></h2>
		<div class="aics-form-grid">
			<div>
				<label><input type="checkbox" name="settings[auto_blog_enabled]" value="1" <?php checked( $settings['auto_blog_enabled'], 1 ); ?>> <?php esc_html_e( 'Enable scheduled blog generation', 'ai-content-suite' ); ?></label>
			</div>
			<div>
				<label for="aics_auto_blog_frequency"><?php esc_html_e( 'Frequency', 'ai-content-suite' ); ?></label>
				<select id="aics_auto_blog_frequency" name="settings[auto_blog_frequency]">
					<?php foreach ( aics_get_available_frequencies() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['auto_blog_frequency'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="aics_auto_blog_post_status"><?php esc_html_e( 'Default Post Status', 'ai-content-suite' ); ?></label>
				<select id="aics_auto_blog_post_status" name="settings[auto_blog_post_status]">
					<?php foreach ( aics_get_available_post_statuses() as $status => $label ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $settings['auto_blog_post_status'], $status ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="aics-full">
				<label for="aics_auto_blog_keywords"><?php esc_html_e( 'Keyword Queue', 'ai-content-suite' ); ?></label>
				<textarea id="aics_auto_blog_keywords" name="settings[auto_blog_keywords]" rows="6" placeholder="<?php esc_attr_e( "One keyword per line", 'ai-content-suite' ); ?>"><?php echo esc_textarea( $settings['auto_blog_keywords'] ); ?></textarea>
			</div>
		</div>
		</div>

		<div class="aics-settings-section">
		<h2><?php esc_html_e( 'Chatbot Settings', 'ai-content-suite' ); ?></h2>
		<div class="aics-form-grid">
			<div>
				<label><input type="checkbox" name="settings[chatbot_enabled]" value="1" <?php checked( $settings['chatbot_enabled'], 1 ); ?>> <?php esc_html_e( 'Enable chatbot popup', 'ai-content-suite' ); ?></label>
			</div>
			<div>
				<label><input type="checkbox" name="settings[chatbot_collect_lead]" value="1" <?php checked( $settings['chatbot_collect_lead'], 1 ); ?>> <?php esc_html_e( 'Capture lead email', 'ai-content-suite' ); ?></label>
			</div>
			<div>
				<label for="aics_chatbot_title"><?php esc_html_e( 'Chatbot Title', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_chatbot_title" name="settings[chatbot_title]" value="<?php echo esc_attr( $settings['chatbot_title'] ); ?>">
			</div>
			<div>
				<label for="aics_chatbot_history_limit"><?php esc_html_e( 'History Memory Limit', 'ai-content-suite' ); ?></label>
				<input type="number" id="aics_chatbot_history_limit" name="settings[chatbot_history_limit]" min="2" max="12" value="<?php echo esc_attr( (string) $settings['chatbot_history_limit'] ); ?>">
			</div>
			<div class="aics-full">
				<label for="aics_chatbot_welcome"><?php esc_html_e( 'Welcome Message', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_chatbot_welcome" name="settings[chatbot_welcome]" value="<?php echo esc_attr( $settings['chatbot_welcome'] ); ?>">
			</div>
			<div class="aics-full">
				<label for="aics_chatbot_lead_prompt"><?php esc_html_e( 'Lead Prompt', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_chatbot_lead_prompt" name="settings[chatbot_lead_prompt]" value="<?php echo esc_attr( $settings['chatbot_lead_prompt'] ); ?>">
			</div>
		</div>
		</div>

		<div class="aics-settings-section">
		<h2><?php esc_html_e( 'SMTP Settings', 'ai-content-suite' ); ?></h2>
		<div class="aics-form-grid">
			<div>
				<label for="aics_smtp_host"><?php esc_html_e( 'SMTP Host', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_smtp_host" name="settings[smtp_host]" value="<?php echo esc_attr( $settings['smtp_host'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_port"><?php esc_html_e( 'SMTP Port', 'ai-content-suite' ); ?></label>
				<input type="number" id="aics_smtp_port" name="settings[smtp_port]" min="1" max="65535" value="<?php echo esc_attr( (string) $settings['smtp_port'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_user"><?php esc_html_e( 'SMTP Username', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_smtp_user" name="settings[smtp_user]" value="<?php echo esc_attr( $settings['smtp_user'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_pass"><?php esc_html_e( 'SMTP Password', 'ai-content-suite' ); ?></label>
				<input type="password" id="aics_smtp_pass" name="settings[smtp_pass]" value="<?php echo esc_attr( $settings['smtp_pass'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_from"><?php esc_html_e( 'From Email', 'ai-content-suite' ); ?></label>
				<input type="email" id="aics_smtp_from" name="settings[smtp_from]" value="<?php echo esc_attr( $settings['smtp_from'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_from_name"><?php esc_html_e( 'From Name', 'ai-content-suite' ); ?></label>
				<input type="text" id="aics_smtp_from_name" name="settings[smtp_from_name]" value="<?php echo esc_attr( $settings['smtp_from_name'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_reply_to"><?php esc_html_e( 'Reply-To Email', 'ai-content-suite' ); ?></label>
				<input type="email" id="aics_smtp_reply_to" name="settings[smtp_reply_to]" value="<?php echo esc_attr( $settings['smtp_reply_to'] ); ?>">
			</div>
			<div>
				<label for="aics_smtp_encryption"><?php esc_html_e( 'Encryption', 'ai-content-suite' ); ?></label>
				<select id="aics_smtp_encryption" name="settings[smtp_encryption]">
					<option value="tls" <?php selected( $selected_encryption, 'tls' ); ?>>TLS</option>
					<option value="ssl" <?php selected( $selected_encryption, 'ssl' ); ?>>SSL</option>
					<option value="none" <?php selected( $selected_encryption, 'none' ); ?>><?php esc_html_e( 'None', 'ai-content-suite' ); ?></option>
				</select>
			</div>
		</div>
		</div>

		<p class="aics-settings-submit"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Settings', 'ai-content-suite' ); ?></button></p>
	</form>
	<?php
}

function aics_handle_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'ai-content-suite' ) );
	}

	check_admin_referer( 'aics_save_settings_action', 'aics_save_settings_nonce' );

	$submitted = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
	$settings  = aics_sanitize_settings_input( $submitted );
	update_option( AICS_OPTION_SETTINGS, $settings );
	aics_schedule_auto_blog_event();
	aics_set_admin_notice( 'success', __( 'Settings saved successfully.', 'ai-content-suite' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=aics-settings' ) );
	exit;
}

function aics_handle_generate_blog() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'ai-content-suite' ) );
	}

	check_admin_referer( 'aics_generate_blog_action', 'aics_generate_blog_nonce' );

	$keyword     = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
	$post_status = isset( $_POST['post_status'] ) ? sanitize_key( wp_unslash( $_POST['post_status'] ) ) : 'draft';
	$category    = isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0;
	$author      = isset( $_POST['author'] ) ? absint( $_POST['author'] ) : get_current_user_id();

	$result = aics_create_blog_post_from_keyword(
		$keyword,
		array(
			'post_status' => $post_status,
			'category'    => $category,
			'author'      => $author,
		)
	);

	if ( is_wp_error( $result ) ) {
		aics_set_admin_notice( 'error', $result->get_error_message() );
	} else {
		aics_set_admin_notice(
			'success',
			sprintf(
				/* translators: %s: post edit link */
				__( 'Blog post created successfully. <a href="%s">Edit post</a>.', 'ai-content-suite' ),
				esc_url( get_edit_post_link( $result ) )
			)
		);
	}

	wp_safe_redirect( admin_url( 'admin.php?page=aics-blog-writer' ) );
	exit;
}

function aics_create_blog_post_from_keyword( $keyword, $args = array() ) {
	$keyword = sanitize_text_field( (string) $keyword );

	if ( '' === $keyword ) {
		return new WP_Error( 'aics_missing_keyword', __( 'Please provide a keyword.', 'ai-content-suite' ) );
	}

	if ( ! aics_can_generate_content() ) {
		return new WP_Error( 'aics_limit_reached', __( 'Monthly generation limit reached for the free tier.', 'ai-content-suite' ) );
	}

	$blog_package = aics_generate_blog_package( $keyword );

	if ( is_wp_error( $blog_package ) ) {
		return $blog_package;
	}

	$postarr = array(
		'post_title'   => $blog_package['title'],
		'post_excerpt' => $blog_package['excerpt'],
		'post_content' => $blog_package['content'],
		'post_status'  => ! empty( $args['post_status'] ) ? $args['post_status'] : 'draft',
		'post_type'    => 'post',
		'post_author'  => ! empty( $args['author'] ) ? absint( $args['author'] ) : get_current_user_id(),
	);

	if ( ! empty( $args['category'] ) ) {
		$postarr['post_category'] = array( absint( $args['category'] ) );
	}

	$post_id = wp_insert_post( $postarr, true );

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	if ( ! empty( $blog_package['tags'] ) ) {
		wp_set_post_terms( $post_id, $blog_package['tags'], 'post_tag', false );
	}

	update_post_meta( $post_id, '_aics_meta_title', $blog_package['meta_title'] );
	update_post_meta( $post_id, '_aics_meta_description', $blog_package['meta_description'] );
	update_post_meta( $post_id, '_aics_focus_keyword', $blog_package['focus_keyword'] );
	update_post_meta( $post_id, '_aics_generated_by_ai', 1 );

	aics_increment_generation_counter();

	return $post_id;
}
