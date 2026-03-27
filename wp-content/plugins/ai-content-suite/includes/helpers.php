<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function aics_get_default_settings() {
	return array(
		'provider'                 => 'openai',
		'openai_api_key'           => '',
		'openai_model'             => 'gpt-4o-mini',
		'gemini_api_key'           => '',
		'gemini_model'             => 'gemini-1.5-flash',
		'auto_blog_enabled'        => 0,
		'auto_blog_frequency'      => 'daily',
		'auto_blog_keywords'       => '',
		'auto_blog_post_status'    => 'draft',
		'auto_blog_category'       => 0,
		'auto_blog_author'         => 0,
		'chatbot_enabled'          => 1,
		'chatbot_title'            => 'Ask AI',
		'chatbot_welcome'          => 'Hi! Ask me anything about this website.',
		'chatbot_placeholder'      => 'Type your question...',
		'chatbot_collect_lead'     => 1,
		'chatbot_lead_prompt'      => 'Share your email and we will follow up with you.',
		'seo_default_keyword'      => '',
		'smtp_host'                => '',
		'smtp_port'                => 587,
		'smtp_user'                => '',
		'smtp_pass'                => '',
		'smtp_from'                => '',
		'smtp_from_name'           => '',
		'smtp_reply_to'            => '',
		'smtp_encryption'          => 'tls',
		'smtp_use_ssl'             => 0,
		'smtp_use_tls'             => 1,
		'free_monthly_limit'       => 5,
		'generated_this_month'     => 0,
		'generated_month_marker'   => gmdate( 'Y-m' ),
		'chatbot_history_limit'    => 6,
	);
}

function aics_get_settings() {
	$saved    = get_option( AICS_OPTION_SETTINGS, array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), aics_get_default_settings() );

	if ( empty( $settings['auto_blog_author'] ) ) {
		$settings['auto_blog_author'] = get_current_user_id() ? get_current_user_id() : 1;
	}

	return $settings;
}

function aics_update_settings( $settings ) {
	update_option( AICS_OPTION_SETTINGS, $settings );
}

function aics_get_setting( $key, $default = null ) {
	$settings = aics_get_settings();
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

function aics_set_admin_notice( $type, $message ) {
	set_transient(
		AICS_NOTICE_KEY,
		array(
			'type'    => sanitize_key( $type ),
			'message' => wp_kses_post( $message ),
		),
		60
	);
}

function aics_get_admin_notice() {
	$notice = get_transient( AICS_NOTICE_KEY );
	if ( false !== $notice ) {
		delete_transient( AICS_NOTICE_KEY );
	}
	return $notice;
}

function aics_refresh_generation_counter() {
	$settings      = aics_get_settings();
	$current_month = gmdate( 'Y-m' );

	if ( $settings['generated_month_marker'] !== $current_month ) {
		$settings['generated_month_marker'] = $current_month;
		$settings['generated_this_month']   = 0;
		update_option( AICS_OPTION_SETTINGS, $settings );
	}

	return $settings;
}

function aics_can_generate_content() {
	$settings = aics_refresh_generation_counter();

	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	return (int) $settings['generated_this_month'] < (int) $settings['free_monthly_limit'];
}

function aics_increment_generation_counter() {
	$settings = aics_refresh_generation_counter();
	$settings['generated_this_month'] = (int) $settings['generated_this_month'] + 1;
	update_option( AICS_OPTION_SETTINGS, $settings );
}

function aics_get_available_post_statuses() {
	return array(
		'draft'   => __( 'Draft', 'ai-content-suite' ),
		'publish' => __( 'Publish', 'ai-content-suite' ),
	);
}

function aics_get_available_frequencies() {
	return array(
		'daily'  => __( 'Daily', 'ai-content-suite' ),
		'weekly' => __( 'Weekly', 'ai-content-suite' ),
	);
}

function aics_get_provider_label( $provider ) {
	return 'gemini' === $provider ? 'Gemini' : 'OpenAI';
}

function aics_sanitize_settings_input( $submitted ) {
	$defaults = aics_get_default_settings();
	$settings = aics_get_settings();
	$input    = wp_parse_args( is_array( $submitted ) ? $submitted : array(), $settings );

	$sanitized = $defaults;

	$sanitized['provider']              = in_array( $input['provider'], array( 'openai', 'gemini' ), true ) ? $input['provider'] : 'openai';
	$sanitized['openai_api_key']        = sanitize_text_field( $input['openai_api_key'] );
	$sanitized['openai_model']          = sanitize_text_field( $input['openai_model'] );
	$sanitized['gemini_api_key']        = sanitize_text_field( $input['gemini_api_key'] );
	$sanitized['gemini_model']          = sanitize_text_field( $input['gemini_model'] );
	$sanitized['auto_blog_enabled']     = empty( $input['auto_blog_enabled'] ) ? 0 : 1;
	$sanitized['auto_blog_frequency']   = in_array( $input['auto_blog_frequency'], array( 'daily', 'weekly' ), true ) ? $input['auto_blog_frequency'] : 'daily';
	$sanitized['auto_blog_keywords']    = sanitize_textarea_field( $input['auto_blog_keywords'] );
	$sanitized['auto_blog_post_status'] = in_array( $input['auto_blog_post_status'], array( 'draft', 'publish' ), true ) ? $input['auto_blog_post_status'] : 'draft';
	$sanitized['auto_blog_category']    = absint( $input['auto_blog_category'] );
	$sanitized['auto_blog_author']      = absint( $input['auto_blog_author'] );
	$sanitized['chatbot_enabled']       = empty( $input['chatbot_enabled'] ) ? 0 : 1;
	$sanitized['chatbot_title']         = sanitize_text_field( $input['chatbot_title'] );
	$sanitized['chatbot_welcome']       = sanitize_text_field( $input['chatbot_welcome'] );
	$sanitized['chatbot_placeholder']   = sanitize_text_field( $input['chatbot_placeholder'] );
	$sanitized['chatbot_collect_lead']  = empty( $input['chatbot_collect_lead'] ) ? 0 : 1;
	$sanitized['chatbot_lead_prompt']   = sanitize_text_field( $input['chatbot_lead_prompt'] );
	$sanitized['seo_default_keyword']   = sanitize_text_field( $input['seo_default_keyword'] );
	$sanitized['smtp_host']             = sanitize_text_field( $input['smtp_host'] );
	$sanitized['smtp_port']             = max( 1, min( 65535, absint( $input['smtp_port'] ) ) );
	$sanitized['smtp_user']             = sanitize_text_field( $input['smtp_user'] );
	$sanitized['smtp_pass']             = sanitize_text_field( $input['smtp_pass'] );
	$sanitized['smtp_from']             = sanitize_email( $input['smtp_from'] );
	$sanitized['smtp_from_name']        = sanitize_text_field( $input['smtp_from_name'] );
	$sanitized['smtp_reply_to']         = sanitize_email( $input['smtp_reply_to'] );
	$sanitized['smtp_encryption']       = in_array( $input['smtp_encryption'], array( 'tls', 'ssl', 'none' ), true ) ? $input['smtp_encryption'] : 'tls';
	$sanitized['smtp_use_ssl']          = 'ssl' === $sanitized['smtp_encryption'] ? 1 : 0;
	$sanitized['smtp_use_tls']          = 'tls' === $sanitized['smtp_encryption'] ? 1 : 0;
	$sanitized['free_monthly_limit']    = max( 1, absint( $input['free_monthly_limit'] ) );
	$sanitized['generated_this_month']  = isset( $settings['generated_this_month'] ) ? (int) $settings['generated_this_month'] : 0;
	$sanitized['generated_month_marker']= isset( $settings['generated_month_marker'] ) ? sanitize_text_field( $settings['generated_month_marker'] ) : gmdate( 'Y-m' );
	$sanitized['chatbot_history_limit'] = max( 2, min( 12, absint( $input['chatbot_history_limit'] ) ) );

	return $sanitized;
}

function aics_get_keyword_queue() {
	$keywords = preg_split( '/\r\n|\r|\n/', (string) aics_get_setting( 'auto_blog_keywords', '' ) );
	$keywords = array_values( array_filter( array_map( 'trim', $keywords ) ) );
	return $keywords;
}

function aics_get_next_keyword_from_queue() {
	$keywords = aics_get_keyword_queue();

	if ( empty( $keywords ) ) {
		return '';
	}

	$pointer = max( 0, absint( get_option( AICS_OPTION_QUEUE_POINTER, 0 ) ) );
	$keyword = $keywords[ $pointer % count( $keywords ) ];

	update_option( AICS_OPTION_QUEUE_POINTER, ( $pointer + 1 ) % count( $keywords ) );

	return $keyword;
}

function aics_get_ai_context_snippets( $query, $limit = 4 ) {
	$query = sanitize_text_field( (string) $query );

	$posts = get_posts(
		array(
			's'              => $query,
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
		)
	);

	$snippets = array();

	foreach ( $posts as $post ) {
		$content    = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$snippets[] = sprintf(
			"%s\n%s",
			get_the_title( $post ),
			wp_trim_words( $content, 90, '...' )
		);
	}

	return $snippets;
}

function aics_calculate_seo_score( $content, $keyword, $title = '', $meta_description = '' ) {
	$content          = strtolower( wp_strip_all_tags( (string) $content ) );
	$title            = strtolower( (string) $title );
	$meta_description = strtolower( (string) $meta_description );
	$keyword          = strtolower( trim( (string) $keyword ) );
	$score            = 0;
	$notes            = array();

	if ( '' === $keyword ) {
		return array(
			'score' => 0,
			'notes' => array( __( 'Add a focus keyword to calculate the score.', 'ai-content-suite' ) ),
		);
	}

	if ( false !== strpos( $title, $keyword ) ) {
		$score += 25;
	} else {
		$notes[] = __( 'Use the keyword in the post title.', 'ai-content-suite' );
	}

	if ( false !== strpos( $meta_description, $keyword ) ) {
		$score += 20;
	} else {
		$notes[] = __( 'Use the keyword in the meta description.', 'ai-content-suite' );
	}

	if ( false !== strpos( $content, $keyword ) ) {
		$score += 25;
	} else {
		$notes[] = __( 'Use the keyword in the post content.', 'ai-content-suite' );
	}

	$word_count = str_word_count( $content );
	if ( $word_count >= 600 ) {
		$score += 20;
	} else {
		$notes[] = __( 'Aim for at least 600 words for stronger SEO depth.', 'ai-content-suite' );
	}

	if ( preg_match( '/<h2|<h3/i', (string) $content ) ) {
		$score += 10;
	} else {
		$notes[] = __( 'Add headings to improve structure.', 'ai-content-suite' );
	}

	return array(
		'score' => min( 100, $score ),
		'notes' => $notes,
	);
}
