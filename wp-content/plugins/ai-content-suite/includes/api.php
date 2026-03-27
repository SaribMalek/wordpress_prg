<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function aics_get_active_provider_config() {
	$settings = aics_get_settings();
	$provider = $settings['provider'];

	if ( 'gemini' === $provider ) {
		return array(
			'provider' => 'gemini',
			'api_key'  => (string) $settings['gemini_api_key'],
			'model'    => (string) $settings['gemini_model'],
		);
	}

	return array(
		'provider' => 'openai',
		'api_key'  => (string) $settings['openai_api_key'],
		'model'    => (string) $settings['openai_model'],
	);
}

function aics_generate_ai_text( $messages, $args = array() ) {
	$config = aics_get_active_provider_config();
	$args   = wp_parse_args(
		$args,
		array(
			'temperature' => 0.7,
			'max_tokens'  => 1800,
		)
	);

	if ( empty( $config['api_key'] ) ) {
		return new WP_Error( 'aics_missing_api_key', __( 'Please add an API key in AI Content Suite settings.', 'ai-content-suite' ) );
	}

	if ( 'gemini' === $config['provider'] ) {
		return aics_generate_gemini_text( $config, $messages, $args );
	}

	return aics_generate_openai_text( $config, $messages, $args );
}

function aics_generate_openai_text( $config, $messages, $args ) {
	$response = wp_remote_post(
		'https://api.openai.com/v1/chat/completions',
		array(
			'timeout' => 60,
			'headers' => array(
				'Authorization' => 'Bearer ' . $config['api_key'],
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'model'       => $config['model'],
					'messages'    => array_values( $messages ),
					'temperature' => (float) $args['temperature'],
					'max_tokens'  => (int) $args['max_tokens'],
				)
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code >= 400 ) {
		$message = isset( $body['error']['message'] ) ? $body['error']['message'] : __( 'OpenAI request failed.', 'ai-content-suite' );
		return new WP_Error( 'aics_openai_error', $message );
	}

	$text = isset( $body['choices'][0]['message']['content'] ) ? trim( (string) $body['choices'][0]['message']['content'] ) : '';

	if ( '' === $text ) {
		return new WP_Error( 'aics_empty_response', __( 'The AI provider returned an empty response.', 'ai-content-suite' ) );
	}

	return $text;
}

function aics_generate_gemini_text( $config, $messages, $args ) {
	$contents = array();

	foreach ( $messages as $message ) {
		$role = ( isset( $message['role'] ) && 'assistant' === $message['role'] ) ? 'model' : 'user';
		if ( isset( $message['role'] ) && 'system' === $message['role'] ) {
			$role = 'user';
		}

		$contents[] = array(
			'role'  => $role,
			'parts' => array(
				array(
					'text' => (string) $message['content'],
				),
			),
		);
	}

	$url = sprintf(
		'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
		rawurlencode( $config['model'] ),
		rawurlencode( $config['api_key'] )
	);

	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 60,
			'headers' => array(
				'Content-Type' => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'contents'         => $contents,
					'generationConfig' => array(
						'temperature'     => (float) $args['temperature'],
						'maxOutputTokens' => (int) $args['max_tokens'],
					),
				)
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code >= 400 ) {
		$message = isset( $body['error']['message'] ) ? $body['error']['message'] : __( 'Gemini request failed.', 'ai-content-suite' );
		return new WP_Error( 'aics_gemini_error', $message );
	}

	$text = '';
	if ( ! empty( $body['candidates'][0]['content']['parts'] ) ) {
		foreach ( $body['candidates'][0]['content']['parts'] as $part ) {
			if ( isset( $part['text'] ) ) {
				$text .= $part['text'];
			}
		}
	}

	$text = trim( $text );

	if ( '' === $text ) {
		return new WP_Error( 'aics_empty_response', __( 'The AI provider returned an empty response.', 'ai-content-suite' ) );
	}

	return $text;
}

function aics_generate_blog_package( $keyword ) {
	$keyword = sanitize_text_field( (string) $keyword );

	$messages = array(
		array(
			'role'    => 'system',
			'content' => 'You are an expert blog editor. Return valid JSON only with keys: title, excerpt, content, meta_title, meta_description, focus_keyword, tags. Content must contain HTML paragraphs and H2/H3 headings and be SEO friendly.',
		),
		array(
			'role'    => 'user',
			'content' => sprintf(
				'Write a complete blog post for the keyword "%s". Include an engaging title, excerpt, detailed article content, a meta title under 60 characters, a meta description under 160 characters, and 3-5 SEO tags.',
				$keyword
			),
		),
	);

	$result = aics_generate_ai_text(
		$messages,
		array(
			'temperature' => 0.8,
			'max_tokens'  => 2200,
		)
	);

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$data = json_decode( trim( $result ), true );

	if ( ! is_array( $data ) ) {
		return new WP_Error( 'aics_invalid_blog_json', __( 'The AI response could not be parsed into a blog package.', 'ai-content-suite' ) );
	}

	return array(
		'title'            => sanitize_text_field( $data['title'] ?? $keyword ),
		'excerpt'          => sanitize_textarea_field( $data['excerpt'] ?? '' ),
		'content'          => wp_kses_post( $data['content'] ?? '' ),
		'meta_title'       => sanitize_text_field( $data['meta_title'] ?? '' ),
		'meta_description' => sanitize_textarea_field( $data['meta_description'] ?? '' ),
		'focus_keyword'    => sanitize_text_field( $data['focus_keyword'] ?? $keyword ),
		'tags'             => isset( $data['tags'] ) && is_array( $data['tags'] ) ? array_map( 'sanitize_text_field', $data['tags'] ) : array(),
	);
}

function aics_generate_chat_reply( $question, $history = array(), $lead = array() ) {
	$question = sanitize_text_field( (string) $question );
	$context  = aics_get_ai_context_snippets( $question, 4 );
	$settings = aics_get_settings();
	$messages = array(
		array(
			'role'    => 'system',
			'content' => 'You are a helpful website assistant. Answer based on the provided site context when possible. If the answer is not in the site context, say so politely and offer a helpful next step. Keep answers concise and friendly.',
		),
	);

	if ( ! empty( $lead['email'] ) ) {
		$messages[] = array(
			'role'    => 'system',
			'content' => 'Known lead email: ' . sanitize_email( $lead['email'] ),
		);
	}

	if ( ! empty( $context ) ) {
		$messages[] = array(
			'role'    => 'system',
			'content' => "Site context:\n" . implode( "\n\n", $context ),
		);
	}

	$history_limit = max( 2, min( 12, absint( $settings['chatbot_history_limit'] ) ) );
	$history       = array_slice( (array) $history, -1 * $history_limit );

	foreach ( $history as $message ) {
		if ( empty( $message['role'] ) || empty( $message['content'] ) ) {
			continue;
		}

		$messages[] = array(
			'role'    => in_array( $message['role'], array( 'user', 'assistant' ), true ) ? $message['role'] : 'user',
			'content' => sanitize_textarea_field( $message['content'] ),
		);
	}

	$messages[] = array(
		'role'    => 'user',
		'content' => $question,
	);

	return aics_generate_ai_text(
		$messages,
		array(
			'temperature' => 0.5,
			'max_tokens'  => 500,
		)
	);
}

function aics_generate_seo_metadata( $post_title, $post_content, $keyword ) {
	$messages = array(
		array(
			'role'    => 'system',
			'content' => 'You are an SEO strategist. Return valid JSON only with keys: meta_title, meta_description, keyword_suggestions, schema_type, internal_link_suggestion, seo_notes.',
		),
		array(
			'role'    => 'user',
			'content' => sprintf(
				"Title: %s\nKeyword: %s\nContent: %s\nGenerate SEO metadata and short recommendations.",
				$post_title,
				$keyword,
				wp_trim_words( wp_strip_all_tags( $post_content ), 250, '...' )
			),
		),
	);

	$result = aics_generate_ai_text(
		$messages,
		array(
			'temperature' => 0.4,
			'max_tokens'  => 800,
		)
	);

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$data = json_decode( trim( $result ), true );

	if ( ! is_array( $data ) ) {
		return new WP_Error( 'aics_invalid_seo_json', __( 'The AI response could not be parsed into SEO metadata.', 'ai-content-suite' ) );
	}

	return array(
		'meta_title'             => sanitize_text_field( $data['meta_title'] ?? '' ),
		'meta_description'       => sanitize_textarea_field( $data['meta_description'] ?? '' ),
		'keyword_suggestions'    => ! empty( $data['keyword_suggestions'] ) ? wp_json_encode( $data['keyword_suggestions'] ) : '[]',
		'schema_type'            => sanitize_text_field( $data['schema_type'] ?? 'Article' ),
		'internal_link_suggestion' => sanitize_text_field( $data['internal_link_suggestion'] ?? '' ),
		'seo_notes'              => sanitize_textarea_field( $data['seo_notes'] ?? '' ),
	);
}
