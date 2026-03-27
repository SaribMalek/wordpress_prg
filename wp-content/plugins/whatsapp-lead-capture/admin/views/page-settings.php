<?php
/**
 * Settings page.
 *
 * @package WhatsAppLeadCapture
 * @var array $settings
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$s    = $settings;
$tz   = WLC_Settings::timezone_list();
$days = array(
	'mon' => 'Monday',
	'tue' => 'Tuesday',
	'wed' => 'Wednesday',
	'thu' => 'Thursday',
	'fri' => 'Friday',
	'sat' => 'Saturday',
	'sun' => 'Sunday',
);

function wlc_toggle( string $name, string $current, string $extra_class = '' ): void {
	$id = 'wlc-tog-' . esc_attr( str_replace( '_', '-', $name ) );
	echo '<label class="wlc-toggle-switch ' . esc_attr( $extra_class ) . '" for="' . esc_attr( $id ) . '">';
	echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $current, '1', false ) . '>';
	echo '<span class="wlc-slider"></span>';
	echo '</label>';
}
?>
<div class="wlc-admin-wrap">

	<!-- Header -->
	<div class="wlc-header">
		<div class="wlc-header-inner">
			<div class="wlc-header-brand">
				<svg viewBox="0 0 24 24" fill="white" width="28" height="28" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.11.547 4.1 1.508 5.832L.057 23.25a.75.75 0 00.916.915l5.415-1.45A11.934 11.934 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75a9.73 9.73 0 01-4.97-1.365l-.356-.213-3.668.982.993-3.617-.232-.373A9.692 9.692 0 012.25 12C2.25 6.615 6.615 2.25 12 2.25S21.75 6.615 21.75 12 17.385 21.75 12 21.75z"/></svg>
				<h1>Settings</h1>
			</div>
			<nav class="wlc-header-nav">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-dashboard' ) ); ?>">Dashboard</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-leads' ) ); ?>">All Leads</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wlc-settings' ) ); ?>" class="active">Settings</a>
			</nav>
		</div>
	</div>

	<div class="wlc-settings-card">

		<!-- Tab navigation -->
		<div class="wlc-tabs-nav" role="tablist">
			<button class="wlc-tab active" data-tab="button"    role="tab" aria-selected="true">Button</button>
			<button class="wlc-tab"        data-tab="popup"     role="tab">Popup &amp; Form</button>
			<button class="wlc-tab"        data-tab="hours"     role="tab">Business Hours</button>
			<button class="wlc-tab"        data-tab="display"   role="tab">Display Rules</button>
			<button class="wlc-tab"        data-tab="notify"    role="tab">Notifications</button>
			<button class="wlc-tab"        data-tab="autoreply" role="tab">Auto-Reply</button>
			<button class="wlc-tab"        data-tab="tracking"  role="tab">Tracking &amp; GDPR</button>
			<button class="wlc-tab"        data-tab="advanced"  role="tab">Advanced</button>
		</div>

		<!-- ══ TAB: BUTTON ══════════════════════════════════════════════════════ -->
		<div class="wlc-tab-pane active" id="wlc-tab-button" role="tabpanel">
			<h2 class="wlc-section-title">Button Appearance</h2>

			<div class="wlc-field-row">
				<label>WhatsApp Number <span class="wlc-required">*</span></label>
				<div>
					<input type="tel" name="wa_number" value="<?php echo esc_attr( $s['wa_number'] ); ?>" class="wlc-input" placeholder="e.g. 919876543210">
					<span class="wlc-hint">Country code + number, digits only. Example: <code>919876543210</code></span>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Button Text</label>
				<input type="text" name="button_text" value="<?php echo esc_attr( $s['button_text'] ); ?>" class="wlc-input" placeholder="Chat with us">
			</div>

			<div class="wlc-field-row">
				<label>Button Color</label>
				<div class="wlc-color-row">
					<input type="color" name="button_color" id="s-button-color" value="<?php echo esc_attr( $s['button_color'] ); ?>">
					<span class="wlc-color-val" id="s-color-preview"><?php echo esc_html( $s['button_color'] ); ?></span>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Button Position</label>
				<div class="wlc-radio-group">
					<?php foreach ( array( 'right' => 'Bottom Right', 'left' => 'Bottom Left' ) as $val => $lbl ) : ?>
					<label class="wlc-radio <?php echo $s['button_position'] === $val ? 'is-checked' : ''; ?>">
						<input type="radio" name="button_position" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['button_position'], $val ); ?>>
						<?php echo esc_html( $lbl ); ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Button Size</label>
				<div class="wlc-radio-group">
					<?php foreach ( array( 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large' ) as $val => $lbl ) : ?>
					<label class="wlc-radio <?php echo $s['button_size'] === $val ? 'is-checked' : ''; ?>">
						<input type="radio" name="button_size" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['button_size'], $val ); ?>>
						<?php echo esc_html( $lbl ); ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Button Animation</label>
				<select name="button_animation" class="wlc-select">
					<option value="pulse"  <?php selected( $s['button_animation'], 'pulse' ); ?>>Pulse (default)</option>
					<option value="bounce" <?php selected( $s['button_animation'], 'bounce' ); ?>>Bounce</option>
					<option value="none"   <?php selected( $s['button_animation'], 'none' ); ?>>None</option>
				</select>
			</div>

			<div class="wlc-field-row">
				<label>Icon Only <span class="wlc-hint-inline">(hide text label)</span></label>
				<?php wlc_toggle( 'button_icon_only', $s['button_icon_only'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Hover Tooltip</label>
				<input type="text" name="button_tooltip" value="<?php echo esc_attr( $s['button_tooltip'] ); ?>" class="wlc-input" placeholder="Chat on WhatsApp">
			</div>

			<div class="wlc-field-row">
				<label>Distance from Bottom <span class="wlc-hint-inline">px</span></label>
				<input type="number" name="button_pos_bottom" value="<?php echo esc_attr( $s['button_pos_bottom'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="500">
			</div>

			<div class="wlc-field-row">
				<label>Distance from Side <span class="wlc-hint-inline">px</span></label>
				<input type="number" name="button_pos_side" value="<?php echo esc_attr( $s['button_pos_side'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="500">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">Notification Badge</h2>

			<div class="wlc-field-row">
				<label>Show Badge</label>
				<?php wlc_toggle( 'show_badge', $s['show_badge'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Badge Text / Number</label>
				<input type="text" name="badge_text" value="<?php echo esc_attr( $s['badge_text'] ); ?>" class="wlc-input wlc-input--sm" placeholder="1">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">Device Visibility</h2>

			<div class="wlc-field-row">
				<label>Hide on Mobile</label>
				<?php wlc_toggle( 'button_hide_mobile', $s['button_hide_mobile'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Hide on Desktop</label>
				<?php wlc_toggle( 'button_hide_desktop', $s['button_hide_desktop'] ); ?>
			</div>
		</div>

		<!-- ══ TAB: POPUP & FORM ════════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-popup" role="tabpanel">
			<h2 class="wlc-section-title">Popup Widget</h2>

			<div class="wlc-field-row">
				<label>Enable Popup Form</label>
				<?php wlc_toggle( 'show_popup', $s['show_popup'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Agent / Business Name</label>
				<input type="text" name="agent_name" value="<?php echo esc_attr( $s['agent_name'] ); ?>" class="wlc-input" placeholder="Support Team">
			</div>

			<div class="wlc-field-row">
				<label>Header Color <span class="wlc-hint-inline">Leave empty to use button color</span></label>
				<div class="wlc-color-row">
					<input type="color" name="chat_header_color" id="s-header-color" value="<?php echo esc_attr( $s['chat_header_color'] ?: $s['button_color'] ); ?>">
					<span class="wlc-color-val" id="s-header-preview"><?php echo esc_html( $s['chat_header_color'] ?: '(same as button)' ); ?></span>
					<label class="wlc-check-inline"><input type="checkbox" id="s-header-same" <?php checked( empty( $s['chat_header_color'] ) ); ?>> Same as button</label>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Popup Title</label>
				<input type="text" name="popup_title" value="<?php echo esc_attr( $s['popup_title'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Popup Subtitle / Greeting</label>
				<input type="text" name="popup_subtitle" value="<?php echo esc_attr( $s['popup_subtitle'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Show Online Status</label>
				<?php wlc_toggle( 'show_online_status', $s['show_online_status'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Online Status Text</label>
				<input type="text" name="online_status_text" value="<?php echo esc_attr( $s['online_status_text'] ); ?>" class="wlc-input" placeholder="Typically replies within minutes">
			</div>

			<div class="wlc-field-row">
				<label>Show Typing Indicator</label>
				<?php wlc_toggle( 'show_typing_indicator', $s['show_typing_indicator'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Typing Indicator Delay <span class="wlc-hint-inline">seconds (0–10)</span></label>
				<input type="number" name="typing_delay" value="<?php echo esc_attr( $s['typing_delay'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="10">
			</div>

			<div class="wlc-field-row">
				<label>Popup Corner Radius <span class="wlc-hint-inline">px (0–40)</span></label>
				<input type="number" name="popup_border_radius" value="<?php echo esc_attr( $s['popup_border_radius'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="40">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">Lead Capture Form Fields</h2>

			<div class="wlc-field-row">
				<label>Show Name Field</label>
				<?php wlc_toggle( 'ask_name', $s['ask_name'] ); ?>
			</div>
			<div class="wlc-field-row">
				<label>Name Field Label</label>
				<input type="text" name="field_name_label" value="<?php echo esc_attr( $s['field_name_label'] ); ?>" class="wlc-input">
			</div>
			<div class="wlc-field-row">
				<label>Name Placeholder</label>
				<input type="text" name="field_name_placeholder" value="<?php echo esc_attr( $s['field_name_placeholder'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Phone Field Label</label>
				<input type="text" name="field_phone_label" value="<?php echo esc_attr( $s['field_phone_label'] ); ?>" class="wlc-input">
			</div>
			<div class="wlc-field-row">
				<label>Phone Placeholder</label>
				<input type="text" name="field_phone_placeholder" value="<?php echo esc_attr( $s['field_phone_placeholder'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Show Email Field</label>
				<?php wlc_toggle( 'ask_email', $s['ask_email'] ); ?>
			</div>
			<div class="wlc-field-row">
				<label>Email Field Label</label>
				<input type="text" name="field_email_label" value="<?php echo esc_attr( $s['field_email_label'] ); ?>" class="wlc-input">
			</div>
			<div class="wlc-field-row">
				<label>Email Placeholder</label>
				<input type="text" name="field_email_placeholder" value="<?php echo esc_attr( $s['field_email_placeholder'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Show Message Field</label>
				<?php wlc_toggle( 'ask_message', $s['ask_message'] ); ?>
			</div>
			<div class="wlc-field-row">
				<label>Message Field Label</label>
				<input type="text" name="field_message_label" value="<?php echo esc_attr( $s['field_message_label'] ); ?>" class="wlc-input">
			</div>
			<div class="wlc-field-row">
				<label>Message Placeholder</label>
				<input type="text" name="field_message_placeholder" value="<?php echo esc_attr( $s['field_message_placeholder'] ); ?>" class="wlc-input">
			</div>
			<div class="wlc-field-row">
				<label>Default Message <span class="wlc-hint-inline">(pre-filled)</span></label>
				<textarea name="default_message" class="wlc-textarea" rows="3" placeholder="Hi! I have a question…"><?php echo esc_textarea( $s['default_message'] ); ?></textarea>
			</div>

			<div class="wlc-field-row">
				<label>Submit Button Text</label>
				<input type="text" name="submit_button_text" value="<?php echo esc_attr( $s['submit_button_text'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Success Message <span class="wlc-hint-inline">(shown briefly after submit)</span></label>
				<input type="text" name="success_message" value="<?php echo esc_attr( $s['success_message'] ); ?>" class="wlc-input">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">WhatsApp Message Builder</h2>

			<div class="wlc-field-row">
				<label>Redirect Message Template</label>
				<div>
					<textarea name="whatsapp_message_template" class="wlc-textarea" rows="5"><?php echo esc_textarea( $s['whatsapp_message_template'] ); ?></textarea>
					<span class="wlc-hint">Tokens: <code>{name}</code> <code>{phone}</code> <code>{email}</code> <code>{message}</code> <code>{page_url}</code></span>
				</div>
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">Chatbot Flow</h2>

			<div class="wlc-field-row">
				<label>Enable Step-by-Step Chat Flow</label>
				<?php wlc_toggle( 'chatbot_mode', $s['chatbot_mode'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Chatbot Intro Text</label>
				<input type="text" name="chatbot_intro" value="<?php echo esc_attr( $s['chatbot_intro'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Name Question</label>
				<input type="text" name="chatbot_name_question" value="<?php echo esc_attr( $s['chatbot_name_question'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Phone Question</label>
				<input type="text" name="chatbot_phone_question" value="<?php echo esc_attr( $s['chatbot_phone_question'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Email Question</label>
				<input type="text" name="chatbot_email_question" value="<?php echo esc_attr( $s['chatbot_email_question'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Requirement Question</label>
				<input type="text" name="chatbot_message_question" value="<?php echo esc_attr( $s['chatbot_message_question'] ); ?>" class="wlc-input">
			</div>

			<div class="wlc-field-row">
				<label>Next Button Text</label>
				<input type="text" name="chatbot_next_text" value="<?php echo esc_attr( $s['chatbot_next_text'] ); ?>" class="wlc-input wlc-input--sm">
			</div>

			<div class="wlc-field-row">
				<label>Back Button Text</label>
				<input type="text" name="chatbot_back_text" value="<?php echo esc_attr( $s['chatbot_back_text'] ); ?>" class="wlc-input wlc-input--sm">
			</div>
		</div>

		<!-- ══ TAB: BUSINESS HOURS ══════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-hours" role="tabpanel">
			<h2 class="wlc-section-title">Business Hours</h2>
			<p class="wlc-desc">When outside business hours, the popup title/subtitle changes to your offline message and the button shows offline text. The WhatsApp link still works.</p>

			<div class="wlc-field-row">
				<label>Enable Business Hours</label>
				<?php wlc_toggle( 'business_hours_enabled', $s['business_hours_enabled'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Timezone</label>
				<select name="business_timezone" class="wlc-select">
					<?php foreach ( $tz as $region => $zones ) : ?>
					<optgroup label="<?php echo esc_attr( $region ); ?>">
						<?php foreach ( $zones as $zone ) : ?>
						<option value="<?php echo esc_attr( $zone ); ?>" <?php selected( $s['business_timezone'], $zone ); ?>><?php echo esc_html( $zone ); ?></option>
						<?php endforeach; ?>
					</optgroup>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="wlc-hours-table">
				<div class="wlc-hours-header">
					<span>Day</span><span>Open</span><span>Opens at</span><span>Closes at</span>
				</div>
				<?php foreach ( $days as $key => $label ) :
					$enabled = $s[ "bh_{$key}_enabled" ] === '1';
				?>
				<div class="wlc-hours-row" id="wlc-bh-row-<?php echo esc_attr( $key ); ?>">
					<span class="wlc-hours-day"><?php echo esc_html( $label ); ?></span>
					<span><?php wlc_toggle( "bh_{$key}_enabled", $s["bh_{$key}_enabled"], 'wlc-bh-toggle' ); ?></span>
					<span><input type="time" name="bh_<?php echo esc_attr( $key ); ?>_open"  value="<?php echo esc_attr( $s["bh_{$key}_open"] ); ?>"  class="wlc-time-input" <?php echo ! $enabled ? 'disabled' : ''; ?>></span>
					<span><input type="time" name="bh_<?php echo esc_attr( $key ); ?>_close" value="<?php echo esc_attr( $s["bh_{$key}_close"] ); ?>" class="wlc-time-input" <?php echo ! $enabled ? 'disabled' : ''; ?>></span>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="wlc-field-row" style="margin-top:24px;">
				<label>Offline Button Text</label>
				<input type="text" name="offline_button_text" value="<?php echo esc_attr( $s['offline_button_text'] ); ?>" class="wlc-input" placeholder="Leave a Message">
			</div>

			<div class="wlc-field-row">
				<label>Offline Message <span class="wlc-hint-inline">(shown in popup when offline)</span></label>
				<textarea name="offline_message" class="wlc-textarea" rows="3"><?php echo esc_textarea( $s['offline_message'] ); ?></textarea>
			</div>
		</div>

		<!-- ══ TAB: DISPLAY RULES ═══════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-display" role="tabpanel">
			<h2 class="wlc-section-title">Display Rules</h2>
			<p class="wlc-desc">Control when and where the WhatsApp button appears on your site.</p>

			<div class="wlc-field-row">
				<label>Appearance Delay <span class="wlc-hint-inline">seconds — 0 = show immediately</span></label>
				<input type="number" name="display_delay" value="<?php echo esc_attr( $s['display_delay'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="300">
			</div>

			<div class="wlc-field-row">
				<label>Show After Scroll <span class="wlc-hint-inline">% of page — 0 = disabled</span></label>
				<input type="number" name="display_scroll" value="<?php echo esc_attr( $s['display_scroll'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="100">
			</div>

			<div class="wlc-field-row">
				<label>Show on Pages</label>
				<div class="wlc-radio-group wlc-radio-group--col">
					<?php foreach ( array( 'all' => 'All pages', 'specific' => 'Specific pages only', 'except' => 'All pages except specified' ) as $val => $lbl ) : ?>
					<label class="wlc-radio <?php echo $s['display_pages'] === $val ? 'is-checked' : ''; ?>">
						<input type="radio" name="display_pages" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['display_pages'], $val ); ?> class="wlc-pages-radio">
						<?php echo esc_html( $lbl ); ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="wlc-field-row" id="wlc-page-ids-row" <?php echo 'all' === $s['display_pages'] ? 'style="display:none;"' : ''; ?>>
				<label>Page / Post IDs <span class="wlc-hint-inline">comma-separated</span></label>
				<div>
					<input type="text" name="display_page_ids" value="<?php echo esc_attr( $s['display_page_ids'] ); ?>" class="wlc-input" placeholder="23, 45, 67">
					<span class="wlc-hint">Find IDs in Pages → hover a page → URL shows <code>post=ID</code></span>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Devices</label>
				<div class="wlc-radio-group">
					<?php foreach ( array( 'all' => 'All devices', 'mobile' => 'Mobile only', 'desktop' => 'Desktop only' ) as $val => $lbl ) : ?>
					<label class="wlc-radio <?php echo $s['display_devices'] === $val ? 'is-checked' : ''; ?>">
						<input type="radio" name="display_devices" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['display_devices'], $val ); ?>>
						<?php echo esc_html( $lbl ); ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="wlc-field-row">
				<label>Visitor Type</label>
				<div class="wlc-radio-group">
					<?php foreach ( array( 'all' => 'Everyone', 'logged_out' => 'Guests only', 'logged_in' => 'Logged-in only' ) as $val => $lbl ) : ?>
					<label class="wlc-radio <?php echo $s['display_users'] === $val ? 'is-checked' : ''; ?>">
						<input type="radio" name="display_users" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['display_users'], $val ); ?>>
						<?php echo esc_html( $lbl ); ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- ══ TAB: NOTIFICATIONS ═══════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-notify" role="tabpanel">
			<h2 class="wlc-section-title">Email Notifications</h2>
			<p class="wlc-desc">Receive an email every time a new lead submits the popup form.</p>

			<div class="wlc-field-row">
				<label>Enable Notifications</label>
				<?php wlc_toggle( 'email_notify', $s['email_notify'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Recipient Email <span class="wlc-hint-inline">empty = site admin email</span></label>
				<input type="email" name="notify_email" value="<?php echo esc_attr( $s['notify_email'] ); ?>" class="wlc-input" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
			</div>

			<div class="wlc-field-row">
				<label>CC Email</label>
				<input type="email" name="notify_cc" value="<?php echo esc_attr( $s['notify_cc'] ); ?>" class="wlc-input" placeholder="cc@yourdomain.com">
			</div>

			<div class="wlc-field-row">
				<label>Subject Line</label>
				<div>
					<input type="text" name="notify_subject" value="<?php echo esc_attr( $s['notify_subject'] ); ?>" class="wlc-input">
					<span class="wlc-hint">Tokens: <code>{name}</code> <code>{phone}</code> <code>{email}</code></span>
				</div>
			</div>
		</div>

		<!-- ══ TAB: AUTO-REPLY ══════════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-autoreply" role="tabpanel">
			<h2 class="wlc-section-title">WhatsApp Auto-Reply</h2>
			<p class="wlc-desc">Automatically send a WhatsApp message to the lead after they submit the form. Requires Meta WhatsApp Cloud API access.</p>

			<div class="wlc-field-row">
				<label>Enable Auto-Reply</label>
				<?php wlc_toggle( 'enable_auto_reply', $s['enable_auto_reply'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Message <span class="wlc-hint-inline">Tokens: <code>{name}</code> <code>{phone}</code></span></label>
				<textarea name="auto_reply_message" class="wlc-textarea" rows="4"><?php echo esc_textarea( $s['auto_reply_message'] ); ?></textarea>
			</div>

			<div class="wlc-field-row">
				<label>Send Delay <span class="wlc-hint-inline">minutes after form submit</span></label>
				<input type="number" name="auto_reply_delay" value="<?php echo esc_attr( $s['auto_reply_delay'] ); ?>" class="wlc-input wlc-input--sm" min="0" max="1440">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">WhatsApp Cloud API</h2>

			<div class="wlc-field-row">
				<label>Phone Number ID</label>
				<input type="text" name="api_phone_id" id="s-api-phone-id" value="<?php echo esc_attr( $s['api_phone_id'] ); ?>" class="wlc-input" placeholder="From Meta Business Manager">
			</div>

			<div class="wlc-field-row">
				<label>Access Token</label>
				<input type="password" name="api_token" id="s-api-token" value="<?php echo esc_attr( $s['api_token'] ); ?>" class="wlc-input" placeholder="Permanent or temporary Bearer token">
			</div>

			<div class="wlc-field-row">
				<label></label>
				<div>
					<button type="button" id="wlc-test-api" class="wlc-btn wlc-btn--outline">🔌 Test Connection</button>
					<span id="wlc-test-result" style="margin-left:10px;font-size:.85rem;"></span>
				</div>
			</div>
		</div>

		<!-- ══ TAB: TRACKING & GDPR ════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-tracking" role="tabpanel">
			<h2 class="wlc-section-title">Analytics Tracking</h2>
			<p class="wlc-desc">Fire analytics events when users click the WhatsApp button or submit the form.</p>

			<div class="wlc-field-row">
				<label>Google Analytics <span class="wlc-hint-inline">fires gtag() event</span></label>
				<?php wlc_toggle( 'ga_tracking', $s['ga_tracking'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>GA Event Name</label>
				<input type="text" name="ga_event_name" value="<?php echo esc_attr( $s['ga_event_name'] ); ?>" class="wlc-input" placeholder="whatsapp_click">
			</div>

			<div class="wlc-field-row">
				<label>Facebook Pixel <span class="wlc-hint-inline">fires fbq() event</span></label>
				<?php wlc_toggle( 'fb_pixel', $s['fb_pixel'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Facebook Event Name</label>
				<input type="text" name="fb_event_name" value="<?php echo esc_attr( $s['fb_event_name'] ); ?>" class="wlc-input" placeholder="Contact">
			</div>

			<h2 class="wlc-section-title" style="margin-top:28px;">GDPR / Privacy Consent</h2>
			<p class="wlc-desc">Show a required consent checkbox in the popup form before users can submit.</p>

			<div class="wlc-field-row">
				<label>Enable GDPR Consent</label>
				<?php wlc_toggle( 'gdpr_enabled', $s['gdpr_enabled'] ); ?>
			</div>

			<div class="wlc-field-row">
				<label>Consent Text <span class="wlc-hint-inline">HTML allowed — use <code>{url}</code> for privacy link</span></label>
				<textarea name="gdpr_text" class="wlc-textarea" rows="3"><?php echo esc_textarea( $s['gdpr_text'] ); ?></textarea>
			</div>

			<div class="wlc-field-row">
				<label>Privacy Policy URL</label>
				<input type="url" name="gdpr_url" value="<?php echo esc_attr( $s['gdpr_url'] ); ?>" class="wlc-input" placeholder="https://yoursite.com/privacy-policy">
			</div>
		</div>

		<!-- ══ TAB: ADVANCED ════════════════════════════════════════════════════ -->
		<div class="wlc-tab-pane" id="wlc-tab-advanced" role="tabpanel">
			<h2 class="wlc-section-title">Custom CSS</h2>
			<p class="wlc-desc">Override any plugin styles. This CSS is output in <code>&lt;head&gt;</code> on the frontend only.</p>

			<div class="wlc-field-row wlc-field-row--full">
				<label>Custom CSS</label>
				<textarea name="custom_css" class="wlc-textarea wlc-code" rows="16" spellcheck="false" placeholder="/* Example: increase z-index */
#wlc-wrap { z-index: 99999; }

/* Round popup more */
.wlc-popup { border-radius: 24px; }

/* Change font */
.wlc-popup-body { font-family: 'Poppins', sans-serif; }"><?php echo esc_textarea( $s['custom_css'] ); ?></textarea>
			</div>
		</div>

		<!-- Save bar -->
		<div class="wlc-save-bar">
			<button type="button" id="wlc-save-settings" class="wlc-btn wlc-btn--primary">💾 Save Settings</button>
			<span id="wlc-save-msg" class="wlc-save-msg"></span>
		</div>

	</div><!-- /.wlc-settings-card -->
</div>
