<?php
/**
 * Frontend: floating button + lead-capture popup.
 *
 * @package WhatsAppLeadCapture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WLC_Frontend {

	private array $s;
	private bool  $is_online;

	public function __construct( array $settings ) {
		$this->s         = $settings;
		$this->is_online = WLC_Settings::is_business_hours();

		if ( empty( $settings['wa_number'] ) ) {
			return;
		}

		if ( ! WLC_Settings::should_display() ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer',          array( $this, 'render' ) );
		add_action( 'wp_head',            array( $this, 'inject_custom_css' ) );
	}

	// ── Assets ────────────────────────────────────────────────────

	public function enqueue(): void {
		$s = $this->s;

		wp_enqueue_style(
			'wlc-frontend',
			WLC_URL . 'assets/css/frontend.css',
			array(),
			WLC_VERSION
		);

		wp_enqueue_script(
			'wlc-frontend',
			WLC_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			WLC_VERSION,
			true
		);

		$header_color = ! empty( $s['chat_header_color'] ) ? $s['chat_header_color'] : $s['button_color'];

		wp_localize_script( 'wlc-frontend', 'wlcData', array(
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'wlc_nonce' ),
			'waNumber'       => preg_replace( '/[^\d]/', '', $s['wa_number'] ),
			'showPopup'      => $s['show_popup'],
			'isOnline'       => $this->is_online ? '1' : '0',
			'displayDelay'   => (int) $s['display_delay'],
			'displayScroll'  => (int) $s['display_scroll'],
			'showTyping'     => $s['show_typing_indicator'],
			'typingDelay'    => (int) $s['typing_delay'],
			'gaTracking'     => $s['ga_tracking'],
			'gaEventName'    => $s['ga_event_name'],
			'fbPixel'        => $s['fb_pixel'],
			'fbEventName'    => $s['fb_event_name'],
			'successMessage' => $s['success_message'],
			'gdprEnabled'    => $s['gdpr_enabled'],
			'headerColor'    => esc_attr( $header_color ),
			'chatbotMode'    => $s['chatbot_mode'],
			'chatbotNext'    => $s['chatbot_next_text'],
			'chatbotBack'    => $s['chatbot_back_text'],
			'messageTemplate'=> $s['whatsapp_message_template'],
		) );
	}

	public function inject_custom_css(): void {
		$css = trim( (string) $this->s['custom_css'] );
		if ( '' === $css ) {
			return;
		}
		echo '<style id="wlc-custom-css">' . wp_strip_all_tags( $css ) . '</style>' . "\n";
	}

	// ── Render ────────────────────────────────────────────────────

	public function render(): void {
		$s          = $this->s;
		$is_online  = $this->is_online;
		$color      = esc_attr( $s['button_color'] );
		$hdr_color  = esc_attr( ! empty( $s['chat_header_color'] ) ? $s['chat_header_color'] : $s['button_color'] );
		$number     = preg_replace( '/[^\d]/', '', $s['wa_number'] );
		$msg        = rawurlencode( $s['default_message'] );
		$position   = 'left' === $s['button_position'] ? 'wlc-pos--left' : 'wlc-pos--right';
		$size_cls   = 'wlc-size--' . esc_attr( $s['button_size'] );
		$anim_cls   = 'none' !== $s['button_animation'] ? 'wlc-anim--' . esc_attr( $s['button_animation'] ) : '';
		$btn_text   = $is_online ? esc_html( $s['button_text'] ) : esc_html( $s['offline_button_text'] );
		$radius     = (int) $s['popup_border_radius'];
		$bottom     = (int) $s['button_pos_bottom'];
		$side       = (int) $s['button_pos_side'];
		$side_prop  = 'left' === $s['button_position'] ? 'left' : 'right';
		$pos_style  = "bottom:{$bottom}px;{$side_prop}:{$side}px;";
		$gdpr_text  = str_replace( '{url}', esc_url( $s['gdpr_url'] ), $s['gdpr_text'] );
		?>

		<!-- WhatsApp Lead Capture -->
		<div id="wlc-wrap" class="wlc-wrap <?php echo esc_attr( $position ); ?>" style="<?php echo esc_attr( $pos_style ); ?>" aria-label="WhatsApp Chat Widget">

			<?php if ( $s['show_popup'] ) : ?>
			<!-- Popup chat widget -->
			<div id="wlc-popup" class="wlc-popup" style="display:none;border-radius:<?php echo $radius; ?>px;" aria-hidden="true" role="dialog" aria-modal="true">

				<!-- Header -->
				<div class="wlc-popup-header" style="background:<?php echo $hdr_color; ?>;">
					<div class="wlc-popup-agent">
						<div class="wlc-agent-avatar">
							<svg viewBox="0 0 24 24" fill="currentColor" width="28" height="28" aria-hidden="true">
								<path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
							</svg>
						</div>
						<div class="wlc-agent-info">
							<strong><?php echo esc_html( $s['agent_name'] ); ?></strong>
							<?php if ( $s['show_online_status'] ) : ?>
								<?php if ( $is_online ) : ?>
								<span>
									<span class="wlc-online-dot"></span>
									<?php echo esc_html( $s['online_status_text'] ); ?>
								</span>
								<?php else : ?>
								<span class="wlc-offline-text">
									<span class="wlc-offline-dot"></span>
									<?php esc_html_e( 'Currently offline', 'whatsapp-lead-capture' ); ?>
								</span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
					<button class="wlc-popup-close" id="wlc-popup-close" aria-label="<?php esc_attr_e( 'Close', 'whatsapp-lead-capture' ); ?>">&times;</button>
				</div>

				<!-- Body -->
				<div class="wlc-popup-body">

					<?php if ( $s['show_typing_indicator'] ) : ?>
					<div id="wlc-typing" class="wlc-typing-indicator" style="display:none;" aria-hidden="true">
						<span></span><span></span><span></span>
					</div>
					<?php endif; ?>

					<div id="wlc-bubble" class="wlc-chat-bubble" <?php echo $s['show_typing_indicator'] ? 'style="display:none;"' : ''; ?>>
						<p><?php echo esc_html( $is_online ? $s['popup_title'] : __( "We're currently offline", 'whatsapp-lead-capture' ) ); ?></p>
						<small><?php echo esc_html( $is_online ? $s['popup_subtitle'] : $s['offline_message'] ); ?></small>
					</div>

					<form id="wlc-form" class="wlc-form" novalidate>
						<input type="hidden" id="wlc-page-url" name="page_url" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
						<?php if ( '1' === $s['chatbot_mode'] ) : ?>
						<div class="wlc-chatbot-intro"><?php echo esc_html( $s['chatbot_intro'] ); ?></div>
						<?php endif; ?>

						<?php if ( $s['ask_name'] ) : ?>
						<div class="wlc-field <?php echo '1' === $s['chatbot_mode'] ? 'wlc-chat-step' : ''; ?>" data-step-field="name">
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-question"><?php echo esc_html( $s['chatbot_name_question'] ); ?></div>
							<?php endif; ?>
							<label class="wlc-field-label" for="wlc-name"><?php echo esc_html( $s['field_name_label'] ); ?></label>
							<input type="text" name="name" id="wlc-name"
								placeholder="<?php echo esc_attr( $s['field_name_placeholder'] ); ?>"
								autocomplete="name">
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-actions">
								<button type="button" class="wlc-step-next"><?php echo esc_html( $s['chatbot_next_text'] ); ?></button>
							</div>
							<?php endif; ?>
						</div>
						<?php endif; ?>

						<div class="wlc-field <?php echo '1' === $s['chatbot_mode'] ? 'wlc-chat-step' : ''; ?>" data-step-field="phone">
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-question"><?php echo esc_html( $s['chatbot_phone_question'] ); ?></div>
							<?php endif; ?>
							<label class="wlc-field-label" for="wlc-phone"><?php echo esc_html( $s['field_phone_label'] ); ?></label>
							<input type="tel" name="phone" id="wlc-phone"
								placeholder="<?php echo esc_attr( $s['field_phone_placeholder'] ); ?>"
								required autocomplete="tel">
							<span class="wlc-field-error" id="wlc-phone-error" role="alert"></span>
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-actions">
								<button type="button" class="wlc-step-back"><?php echo esc_html( $s['chatbot_back_text'] ); ?></button>
								<button type="button" class="wlc-step-next"><?php echo esc_html( $s['chatbot_next_text'] ); ?></button>
							</div>
							<?php endif; ?>
						</div>

						<?php if ( $s['ask_email'] ) : ?>
						<div class="wlc-field <?php echo '1' === $s['chatbot_mode'] ? 'wlc-chat-step' : ''; ?>" data-step-field="email">
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-question"><?php echo esc_html( $s['chatbot_email_question'] ); ?></div>
							<?php endif; ?>
							<label class="wlc-field-label" for="wlc-email"><?php echo esc_html( $s['field_email_label'] ); ?></label>
							<input type="email" name="email" id="wlc-email"
								placeholder="<?php echo esc_attr( $s['field_email_placeholder'] ); ?>"
								autocomplete="email">
							<span class="wlc-field-error" id="wlc-email-error" role="alert"></span>
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-actions">
								<button type="button" class="wlc-step-back"><?php echo esc_html( $s['chatbot_back_text'] ); ?></button>
								<button type="button" class="wlc-step-next"><?php echo esc_html( $s['chatbot_next_text'] ); ?></button>
							</div>
							<?php endif; ?>
						</div>
						<?php endif; ?>

						<?php if ( $s['ask_message'] ) : ?>
						<div class="wlc-field <?php echo '1' === $s['chatbot_mode'] ? 'wlc-chat-step' : ''; ?>" data-step-field="message">
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-question"><?php echo esc_html( $s['chatbot_message_question'] ); ?></div>
							<?php endif; ?>
							<label class="wlc-field-label" for="wlc-message"><?php echo esc_html( $s['field_message_label'] ); ?></label>
							<textarea name="message" id="wlc-message" rows="2"
								placeholder="<?php echo esc_attr( $s['field_message_placeholder'] ); ?>"><?php echo esc_textarea( $s['default_message'] ); ?></textarea>
							<?php if ( '1' === $s['chatbot_mode'] ) : ?>
							<div class="wlc-step-actions">
								<button type="button" class="wlc-step-back"><?php echo esc_html( $s['chatbot_back_text'] ); ?></button>
							</div>
							<?php endif; ?>
						</div>
						<?php endif; ?>

						<?php if ( $s['gdpr_enabled'] ) : ?>
						<div class="wlc-field wlc-gdpr-field">
							<label class="wlc-gdpr-label">
								<input type="checkbox" name="gdpr" id="wlc-gdpr">
								<span><?php echo wp_kses_post( $gdpr_text ); ?></span>
							</label>
							<span class="wlc-field-error" id="wlc-gdpr-error" role="alert"></span>
						</div>
						<?php endif; ?>

						<button type="submit" class="wlc-submit <?php echo '1' === $s['chatbot_mode'] ? 'wlc-submit--chatbot' : ''; ?>"
							style="background:<?php echo $hdr_color; ?>;"
							data-orig="<?php echo esc_attr( $s['submit_button_text'] ); ?>">
							<?php echo esc_html( $s['submit_button_text'] ); ?>
						</button>

					</form>
				</div>

			</div><!-- /.wlc-popup -->
			<?php endif; ?>

			<!-- Floating button -->
			<button class="wlc-float-btn <?php echo esc_attr( $size_cls . ' ' . $anim_cls ); ?>"
				id="wlc-float-btn"
				aria-label="<?php echo esc_attr( $s['button_tooltip'] ); ?>"
				title="<?php echo esc_attr( $s['button_tooltip'] ); ?>"
				style="background:<?php echo $color; ?>;"
				<?php if ( ! $s['show_popup'] ) : ?>
					data-wa-message="<?php echo esc_attr( rawurldecode( $msg ) ); ?>"
				<?php endif; ?>>

				<?php if ( $s['show_badge'] ) : ?>
				<span class="wlc-badge" aria-hidden="true"><?php echo esc_html( $s['badge_text'] ); ?></span>
				<?php endif; ?>

				<svg class="wlc-wa-icon" viewBox="0 0 24 24" fill="white" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
					<path d="M12 0C5.373 0 0 5.373 0 12c0 2.11.547 4.1 1.508 5.832L.057 23.25a.75.75 0 00.916.915l5.415-1.45A11.934 11.934 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75a9.73 9.73 0 01-4.97-1.365l-.356-.213-3.668.982.993-3.617-.232-.373A9.692 9.692 0 012.25 12C2.25 6.615 6.615 2.25 12 2.25S21.75 6.615 21.75 12 17.385 21.75 12 21.75z"/>
				</svg>

				<?php if ( ! $s['button_icon_only'] ) : ?>
				<span class="wlc-btn-label"><?php echo $btn_text; ?></span>
				<?php endif; ?>

			</button>

		</div><!-- /.wlc-wrap -->
		<!-- /WhatsApp Lead Capture -->
		<?php
	}
}
