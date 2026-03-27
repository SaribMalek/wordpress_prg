<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'aics_enqueue_public_assets' );
add_action( 'wp_footer', 'aics_render_chatbot_widget' );
add_action( 'wp_ajax_aics_chat', 'aics_handle_chat_request' );
add_action( 'wp_ajax_nopriv_aics_chat', 'aics_handle_chat_request' );
add_action( 'wp_ajax_aics_capture_lead', 'aics_handle_capture_lead' );
add_action( 'wp_ajax_nopriv_aics_capture_lead', 'aics_handle_capture_lead' );

function aics_enqueue_public_assets() {
	wp_enqueue_style( 'aics-public', AICS_PLUGIN_URL . 'assets/css/public.css', array(), AICS_VERSION );
	wp_enqueue_script( 'aics-public', AICS_PLUGIN_URL . 'assets/js/public.js', array(), AICS_VERSION, true );
	wp_localize_script(
		'aics-public',
		'aicsPublic',
		array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'chatNonce'        => wp_create_nonce( 'aics_chat_nonce' ),
			'leadNonce'        => wp_create_nonce( 'aics_lead_nonce' ),
			'enabled'          => (bool) aics_get_setting( 'chatbot_enabled', 1 ),
			'title'            => aics_get_setting( 'chatbot_title', 'Ask AI' ),
			'welcome'          => aics_get_setting( 'chatbot_welcome', 'Hi! Ask me anything about this website.' ),
			'placeholder'      => aics_get_setting( 'chatbot_placeholder', 'Type your question...' ),
			'collectLead'      => (bool) aics_get_setting( 'chatbot_collect_lead', 1 ),
			'leadPrompt'       => aics_get_setting( 'chatbot_lead_prompt', 'Share your email and we will follow up with you.' ),
			'sendingLabel'     => __( 'Thinking...', 'ai-content-suite' ),
			'errorLabel'       => __( 'Sorry, something went wrong. Please try again.', 'ai-content-suite' ),
		)
	);
}

function aics_render_chatbot_widget() {
	if ( is_admin() || ! aics_get_setting( 'chatbot_enabled', 1 ) ) {
		return;
	}
	?>
	<div class="aics-chatbot" id="aics-chatbot">
		<button type="button" class="aics-chatbot-toggle" id="aics-chatbot-toggle"><?php echo esc_html( aics_get_setting( 'chatbot_title', 'Ask AI' ) ); ?></button>
		<div class="aics-chatbot-panel" id="aics-chatbot-panel" hidden>
			<div class="aics-chatbot-header">
				<strong><?php echo esc_html( aics_get_setting( 'chatbot_title', 'Ask AI' ) ); ?></strong>
			</div>
			<div class="aics-chatbot-messages" id="aics-chatbot-messages">
				<div class="aics-chatbot-message aics-chatbot-message-bot"><?php echo esc_html( aics_get_setting( 'chatbot_welcome', 'Hi! Ask me anything about this website.' ) ); ?></div>
			</div>
			<?php if ( aics_get_setting( 'chatbot_collect_lead', 1 ) ) : ?>
				<form class="aics-chatbot-lead" id="aics-chatbot-lead">
					<label for="aics-chatbot-email"><?php echo esc_html( aics_get_setting( 'chatbot_lead_prompt', 'Share your email and we will follow up with you.' ) ); ?></label>
					<input type="email" id="aics-chatbot-email" placeholder="<?php esc_attr_e( 'you@example.com', 'ai-content-suite' ); ?>" />
					<button type="submit"><?php esc_html_e( 'Save', 'ai-content-suite' ); ?></button>
				</form>
			<?php endif; ?>
			<form class="aics-chatbot-form" id="aics-chatbot-form">
				<input type="text" id="aics-chatbot-input" placeholder="<?php echo esc_attr( aics_get_setting( 'chatbot_placeholder', 'Type your question...' ) ); ?>" />
				<button type="submit"><?php esc_html_e( 'Send', 'ai-content-suite' ); ?></button>
			</form>
		</div>
	</div>
	<?php
}

function aics_handle_capture_lead() {
	check_ajax_referer( 'aics_lead_nonce', 'nonce' );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

	if ( '' === $email ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'ai-content-suite' ) ), 400 );
	}

	$leads   = get_option( 'aics_chatbot_leads', array() );
	$leads[] = array(
		'email'      => $email,
		'created_at' => current_time( 'mysql' ),
		'page'       => isset( $_POST['page'] ) ? esc_url_raw( wp_unslash( $_POST['page'] ) ) : '',
	);

	update_option( 'aics_chatbot_leads', array_slice( $leads, -200 ) );

	wp_send_json_success( array( 'message' => __( 'Lead captured successfully.', 'ai-content-suite' ) ) );
}

function aics_handle_chat_request() {
	check_ajax_referer( 'aics_chat_nonce', 'nonce' );

	$question = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
	$history  = isset( $_POST['history'] ) ? json_decode( wp_unslash( $_POST['history'] ), true ) : array();
	$lead     = isset( $_POST['lead'] ) ? json_decode( wp_unslash( $_POST['lead'] ), true ) : array();

	if ( '' === $question ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a question.', 'ai-content-suite' ) ), 400 );
	}

	$response = aics_generate_chat_reply( $question, is_array( $history ) ? $history : array(), is_array( $lead ) ? $lead : array() );

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( array( 'message' => $response->get_error_message() ), 400 );
	}

	wp_send_json_success( array( 'message' => wp_kses_post( nl2br( esc_html( $response ) ) ) ) );
}
