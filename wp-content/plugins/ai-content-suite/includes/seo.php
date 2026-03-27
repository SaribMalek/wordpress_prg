<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', 'aics_register_seo_meta_box' );
add_action( 'save_post', 'aics_save_seo_meta_box' );
add_action( 'wp_head', 'aics_output_frontend_meta_tags', 1 );
add_action( 'wp_ajax_aics_generate_seo', 'aics_ajax_generate_seo' );

function aics_register_seo_meta_box() {
	add_meta_box(
		'aics-seo-meta',
		__( 'AI SEO Optimizer', 'ai-content-suite' ),
		'aics_render_seo_meta_box',
		'post',
		'side',
		'high'
	);
}

function aics_render_seo_meta_box( $post ) {
	wp_nonce_field( 'aics_save_seo_meta', 'aics_seo_meta_nonce' );

	$focus_keyword      = get_post_meta( $post->ID, '_aics_focus_keyword', true );
	$meta_title         = get_post_meta( $post->ID, '_aics_meta_title', true );
	$meta_description   = get_post_meta( $post->ID, '_aics_meta_description', true );
	$internal_link_note = get_post_meta( $post->ID, '_aics_internal_link_suggestion', true );
	$seo_notes          = get_post_meta( $post->ID, '_aics_seo_notes', true );
	$score              = aics_calculate_seo_score( $post->post_content, $focus_keyword, $post->post_title, $meta_description );
	?>
	<p>
		<label for="aics_focus_keyword"><?php esc_html_e( 'Focus Keyword', 'ai-content-suite' ); ?></label>
		<input type="text" class="widefat" id="aics_focus_keyword" name="aics_focus_keyword" value="<?php echo esc_attr( $focus_keyword ); ?>" />
	</p>
	<p>
		<label for="aics_meta_title"><?php esc_html_e( 'Meta Title', 'ai-content-suite' ); ?></label>
		<input type="text" class="widefat" id="aics_meta_title" name="aics_meta_title" value="<?php echo esc_attr( $meta_title ); ?>" />
	</p>
	<p>
		<label for="aics_meta_description"><?php esc_html_e( 'Meta Description', 'ai-content-suite' ); ?></label>
		<textarea class="widefat" id="aics_meta_description" name="aics_meta_description" rows="4"><?php echo esc_textarea( $meta_description ); ?></textarea>
	</p>
	<p><strong><?php echo esc_html( sprintf( __( 'SEO Score: %d/100', 'ai-content-suite' ), (int) $score['score'] ) ); ?></strong></p>
	<?php if ( ! empty( $score['notes'] ) ) : ?>
		<ul style="padding-left:18px;">
			<?php foreach ( $score['notes'] as $note ) : ?>
				<li><?php echo esc_html( $note ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( ! empty( $internal_link_note ) ) : ?>
		<p><strong><?php esc_html_e( 'Internal Link Idea:', 'ai-content-suite' ); ?></strong><br><?php echo esc_html( $internal_link_note ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $seo_notes ) ) : ?>
		<p><strong><?php esc_html_e( 'AI Notes:', 'ai-content-suite' ); ?></strong><br><?php echo esc_html( $seo_notes ); ?></p>
	<?php endif; ?>
	<p>
		<button type="button" class="button button-primary" id="aics-generate-seo" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<?php esc_html_e( 'Generate AI SEO', 'ai-content-suite' ); ?>
		</button>
	</p>
	<div id="aics-seo-status" class="notice-inline"></div>
	<?php
}

function aics_save_seo_meta_box( $post_id ) {
	if ( ! isset( $_POST['aics_seo_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aics_seo_meta_nonce'] ) ), 'aics_save_seo_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, '_aics_focus_keyword', sanitize_text_field( wp_unslash( $_POST['aics_focus_keyword'] ?? '' ) ) );
	update_post_meta( $post_id, '_aics_meta_title', sanitize_text_field( wp_unslash( $_POST['aics_meta_title'] ?? '' ) ) );
	update_post_meta( $post_id, '_aics_meta_description', sanitize_textarea_field( wp_unslash( $_POST['aics_meta_description'] ?? '' ) ) );
}

function aics_ajax_generate_seo() {
	check_ajax_referer( 'aics_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'ai-content-suite' ) ), 403 );
	}

	$post_id = absint( $_POST['post_id'] ?? 0 );
	$post    = get_post( $post_id );

	if ( ! $post || 'post' !== $post->post_type ) {
		wp_send_json_error( array( 'message' => __( 'Post not found.', 'ai-content-suite' ) ), 404 );
	}

	$keyword = sanitize_text_field( wp_unslash( $_POST['keyword'] ?? get_post_meta( $post_id, '_aics_focus_keyword', true ) ) );
	$result  = aics_generate_seo_metadata( $post->post_title, $post->post_content, $keyword );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	update_post_meta( $post_id, '_aics_meta_title', $result['meta_title'] );
	update_post_meta( $post_id, '_aics_meta_description', $result['meta_description'] );
	update_post_meta( $post_id, '_aics_focus_keyword', $keyword );
	update_post_meta( $post_id, '_aics_keyword_suggestions', $result['keyword_suggestions'] );
	update_post_meta( $post_id, '_aics_schema_type', $result['schema_type'] );
	update_post_meta( $post_id, '_aics_internal_link_suggestion', $result['internal_link_suggestion'] );
	update_post_meta( $post_id, '_aics_seo_notes', $result['seo_notes'] );

	$score = aics_calculate_seo_score( $post->post_content, $keyword, $post->post_title, $result['meta_description'] );

	wp_send_json_success(
		array(
			'metaTitle'       => $result['meta_title'],
			'metaDescription' => $result['meta_description'],
			'score'           => $score['score'],
			'notes'           => $score['notes'],
			'message'         => __( 'SEO metadata generated.', 'ai-content-suite' ),
		)
	);
}

function aics_output_frontend_meta_tags() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$post_id          = get_queried_object_id();
	$meta_title       = get_post_meta( $post_id, '_aics_meta_title', true );
	$meta_description = get_post_meta( $post_id, '_aics_meta_description', true );
	$schema_type      = get_post_meta( $post_id, '_aics_schema_type', true );

	if ( $meta_title ) {
		echo '<meta name="title" content="' . esc_attr( $meta_title ) . '">' . "\n";
	}

	if ( $meta_description ) {
		echo '<meta name="description" content="' . esc_attr( $meta_description ) . '">' . "\n";
	}

	if ( $schema_type ) {
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => $schema_type,
			'headline'      => get_the_title( $post_id ),
			'datePublished' => get_the_date( 'c', $post_id ),
			'dateModified'  => get_the_modified_date( 'c', $post_id ),
			'mainEntityOfPage' => get_permalink( $post_id ),
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
	}
}
