<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSCRM_Admin {

	private static function render_page_shell_start( $title, $description = '', $eyebrow = '' ) {
		?>
		<div class="wrap wpscrm-wrap">
			<div class="wpscrm-hero">
				<div class="wpscrm-hero__content">
					<?php if ( '' !== $eyebrow ) : ?>
						<span class="wpscrm-eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
					<?php endif; ?>
					<h1><?php echo esc_html( $title ); ?></h1>
					<?php if ( '' !== $description ) : ?>
						<p><?php echo esc_html( $description ); ?></p>
					<?php endif; ?>
				</div>
				<div class="wpscrm-hero__orb" aria-hidden="true"></div>
			</div>
		<?php
	}

	private static function render_page_shell_end() {
		?>
		</div>
		<?php
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'wp_ajax_wpscrm_update_status', array( __CLASS__, 'ajax_update_status' ) );
		add_action( 'wp_ajax_wpscrm_convert_client', array( __CLASS__, 'ajax_convert_client' ) );
		add_action( 'wp_ajax_wpscrm_add_note', array( __CLASS__, 'ajax_add_note' ) );
		add_action( 'wp_ajax_wpscrm_save_lead', array( __CLASS__, 'ajax_save_lead' ) );
		add_action( 'wp_ajax_wpscrm_delete_lead', array( __CLASS__, 'ajax_delete_lead' ) );
	}

	public static function register_menu() {
		add_menu_page( __( 'Smart CRM', 'wp-smart-crm' ), __( 'Smart CRM', 'wp-smart-crm' ), 'manage_options', 'wpscrm-dashboard', array( __CLASS__, 'render_dashboard' ), 'dashicons-id-alt', 28 );
		add_submenu_page( 'wpscrm-dashboard', __( 'Dashboard', 'wp-smart-crm' ), __( 'Dashboard', 'wp-smart-crm' ), 'manage_options', 'wpscrm-dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'wpscrm-dashboard', __( 'Leads', 'wp-smart-crm' ), __( 'Leads', 'wp-smart-crm' ), 'manage_options', 'wpscrm-leads', array( __CLASS__, 'render_leads' ) );
		add_submenu_page( 'wpscrm-dashboard', __( 'Pipeline', 'wp-smart-crm' ), __( 'Pipeline', 'wp-smart-crm' ), 'manage_options', 'wpscrm-pipeline', array( __CLASS__, 'render_pipeline' ) );
		add_submenu_page( 'wpscrm-dashboard', __( 'Clients', 'wp-smart-crm' ), __( 'Clients', 'wp-smart-crm' ), 'manage_options', 'wpscrm-clients', array( __CLASS__, 'render_clients' ) );
		add_submenu_page( 'wpscrm-dashboard', __( 'Settings', 'wp-smart-crm' ), __( 'Settings', 'wp-smart-crm' ), 'manage_options', 'wpscrm-settings', array( __CLASS__, 'render_settings' ) );
	}

	public static function enqueue( $hook ) {
		if ( false === strpos( $hook, 'wpscrm' ) ) {
			return;
		}
		wp_enqueue_style( 'wpscrm-admin', WPSCRM_URL . 'assets/css/admin.css', array(), WPSCRM_VERSION );
		wp_enqueue_script( 'wpscrm-admin', WPSCRM_URL . 'assets/js/admin.js', array( 'jquery' ), WPSCRM_VERSION, true );
		wp_localize_script(
			'wpscrm-admin',
			'wpscrmAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpscrm_admin_nonce' ),
			)
		);
	}

	public static function register_settings() {
		register_setting( 'wpscrm_settings_group', 'wpscrm_settings', array( __CLASS__, 'sanitize_settings' ) );
	}

	public static function sanitize_settings( $settings ) {
		return array(
			'whatsapp_number' => preg_replace( '/[^\d]/', '', sanitize_text_field( $settings['whatsapp_number'] ?? '' ) ),
			'auto_reply'      => sanitize_text_field( $settings['auto_reply'] ?? 'Hi {name}, thanks for contacting us!' ),
			'lead_limit'      => max( 10, (int) ( $settings['lead_limit'] ?? 100 ) ),
		);
	}

	public static function get_settings() {
		return wp_parse_args(
			(array) get_option( 'wpscrm_settings', array() ),
			array(
				'whatsapp_number' => '',
				'auto_reply'      => 'Hi {name}, thanks for contacting us!',
				'lead_limit'      => 100,
			)
		);
	}

	private static function verify_nonce() {
		check_ajax_referer( 'wpscrm_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ) );
		}
	}

	public static function ajax_update_status() {
		self::verify_nonce();
		$lead_id = absint( $_POST['lead_id'] ?? 0 );
		$status  = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
		WPSCRM_Database::update_lead_status( $lead_id, $status );
		wp_send_json_success();
	}

	public static function ajax_convert_client() {
		self::verify_nonce();
		$lead_id    = absint( $_POST['lead_id'] ?? 0 );
		$client_id  = WPSCRM_Database::convert_to_client( $lead_id );
		wp_send_json_success( array( 'client_id' => $client_id ) );
	}

	public static function ajax_add_note() {
		self::verify_nonce();
		$lead_id = absint( $_POST['lead_id'] ?? 0 );
		$note    = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
		WPSCRM_Database::add_note( $lead_id, $note );
		wp_send_json_success();
	}

	public static function ajax_save_lead() {
		self::verify_nonce();

		$lead_id  = absint( $_POST['lead_id'] ?? 0 );
		$name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$phone    = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$message  = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
		$status   = sanitize_key( wp_unslash( $_POST['status'] ?? 'new' ) );
		$source   = sanitize_text_field( wp_unslash( $_POST['source'] ?? 'manual' ) );
		$score    = sanitize_key( wp_unslash( $_POST['lead_score'] ?? 'warm' ) );

		if ( '' === $name || '' === $phone ) {
			wp_send_json_error( array( 'message' => __( 'Name and phone are required.', 'wp-smart-crm' ) ) );
		}

		$data = array(
			'name'       => $name,
			'phone'      => $phone,
			'email'      => $email,
			'message'    => $message,
			'status'     => $status,
			'source'     => '' !== $source ? $source : 'manual',
			'lead_score' => in_array( $score, array( 'cold', 'warm', 'hot' ), true ) ? $score : 'warm',
		);

		if ( $lead_id > 0 ) {
			WPSCRM_Database::update_lead( $lead_id, $data );
			wp_send_json_success( array( 'message' => __( 'Lead updated successfully.', 'wp-smart-crm' ) ) );
		}

		$new_id = WPSCRM_Database::insert_lead( $data );

		if ( ! $new_id ) {
			wp_send_json_error( array( 'message' => __( 'Unable to save the lead right now.', 'wp-smart-crm' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Lead added successfully.', 'wp-smart-crm' ) ) );
	}

	public static function ajax_delete_lead() {
		self::verify_nonce();

		$lead_id = absint( $_POST['lead_id'] ?? 0 );
		if ( $lead_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid lead selected.', 'wp-smart-crm' ) ) );
		}

		WPSCRM_Database::delete_lead( $lead_id );
		wp_send_json_success( array( 'message' => __( 'Lead deleted successfully.', 'wp-smart-crm' ) ) );
	}

	public static function render_dashboard() {
		$stats = WPSCRM_Database::get_stats();
		self::render_page_shell_start(
			__( 'WP Smart CRM', 'wp-smart-crm' ),
			__( 'Track leads, move deals through your pipeline, and manage client conversations from a cleaner command center.', 'wp-smart-crm' ),
			__( 'Revenue workspace', 'wp-smart-crm' )
		);
		?>
		<div class="wpscrm-cards">
			<div class="wpscrm-card wpscrm-card--primary"><strong><?php echo esc_html( $stats['total'] ); ?></strong><span><?php esc_html_e( 'Total Leads', 'wp-smart-crm' ); ?></span></div>
			<div class="wpscrm-card"><strong><?php echo esc_html( $stats['new'] ); ?></strong><span><?php esc_html_e( 'New Leads', 'wp-smart-crm' ); ?></span></div>
			<div class="wpscrm-card"><strong><?php echo esc_html( $stats['converted'] ); ?></strong><span><?php esc_html_e( 'Converted', 'wp-smart-crm' ); ?></span></div>
			<div class="wpscrm-card"><strong><?php echo esc_html( $stats['clients'] ); ?></strong><span><?php esc_html_e( 'Clients', 'wp-smart-crm' ); ?></span></div>
		</div>
		<div class="wpscrm-plan-grid">
			<div class="wpscrm-panel">
				<span class="wpscrm-panel-kicker"><?php esc_html_e( 'Current toolkit', 'wp-smart-crm' ); ?></span>
				<h2><?php esc_html_e( 'Core CRM Features', 'wp-smart-crm' ); ?></h2>
				<ul>
					<li><?php esc_html_e( 'Lead capture and status tracking', 'wp-smart-crm' ); ?></li>
					<li><?php esc_html_e( 'Simple pipeline management', 'wp-smart-crm' ); ?></li>
					<li><?php esc_html_e( 'Client conversion workflow', 'wp-smart-crm' ); ?></li>
				</ul>
			</div>
			<div class="wpscrm-panel wpscrm-panel--pro">
				<span class="wpscrm-panel-kicker"><?php esc_html_e( 'Growth ideas', 'wp-smart-crm' ); ?></span>
				<h2><?php esc_html_e( 'Premium Expansion Path', 'wp-smart-crm' ); ?></h2>
				<ul>
					<li><?php esc_html_e( 'WhatsApp automation', 'wp-smart-crm' ); ?></li>
					<li><?php esc_html_e( 'Advanced pipeline reports', 'wp-smart-crm' ); ?></li>
					<li><?php esc_html_e( 'Team access and richer follow-up tools', 'wp-smart-crm' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
		self::render_page_shell_end();
	}

	public static function render_leads() {
		$leads = WPSCRM_Database::get_leads();
		self::render_page_shell_start(
			__( 'Leads', 'wp-smart-crm' ),
			__( 'Review incoming opportunities, see where they came from, and understand quality at a glance.', 'wp-smart-crm' ),
			__( 'Lead directory', 'wp-smart-crm' )
		);
		?>
		<div class="wpscrm-manage-shell">
			<div class="wpscrm-manage-head">
				<div>
					<h2><?php esc_html_e( 'Add Lead', 'wp-smart-crm' ); ?></h2>
					<p><?php esc_html_e( 'Create a lead manually and start managing it from the CRM right away.', 'wp-smart-crm' ); ?></p>
				</div>
				<div class="wpscrm-inline-status" id="wpscrm-lead-form-status" aria-live="polite"></div>
			</div>
			<form class="wpscrm-lead-form" id="wpscrm-admin-lead-form">
				<input type="hidden" name="lead_id" value="">
				<label><span><?php esc_html_e( 'Name', 'wp-smart-crm' ); ?></span><input type="text" name="name" required></label>
				<label><span><?php esc_html_e( 'Phone', 'wp-smart-crm' ); ?></span><input type="text" name="phone" required></label>
				<label><span><?php esc_html_e( 'Email', 'wp-smart-crm' ); ?></span><input type="email" name="email"></label>
				<label><span><?php esc_html_e( 'Status', 'wp-smart-crm' ); ?></span>
					<select name="status">
						<option value="new"><?php esc_html_e( 'New Lead', 'wp-smart-crm' ); ?></option>
						<option value="contacted"><?php esc_html_e( 'Contacted', 'wp-smart-crm' ); ?></option>
						<option value="qualified"><?php esc_html_e( 'Qualified', 'wp-smart-crm' ); ?></option>
						<option value="proposal"><?php esc_html_e( 'Proposal Sent', 'wp-smart-crm' ); ?></option>
						<option value="converted"><?php esc_html_e( 'Closed', 'wp-smart-crm' ); ?></option>
					</select>
				</label>
				<label><span><?php esc_html_e( 'Source', 'wp-smart-crm' ); ?></span><input type="text" name="source" value="manual"></label>
				<label><span><?php esc_html_e( 'Lead Score', 'wp-smart-crm' ); ?></span>
					<select name="lead_score">
						<option value="cold"><?php esc_html_e( 'Cold', 'wp-smart-crm' ); ?></option>
						<option value="warm" selected><?php esc_html_e( 'Warm', 'wp-smart-crm' ); ?></option>
						<option value="hot"><?php esc_html_e( 'Hot', 'wp-smart-crm' ); ?></option>
					</select>
				</label>
				<label class="wpscrm-lead-form__full"><span><?php esc_html_e( 'Message / Notes', 'wp-smart-crm' ); ?></span><textarea name="message" rows="4"></textarea></label>
				<div class="wpscrm-lead-form__actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Lead', 'wp-smart-crm' ); ?></button>
					<button type="button" class="button" id="wpscrm-lead-form-reset"><?php esc_html_e( 'Clear', 'wp-smart-crm' ); ?></button>
				</div>
			</form>
		</div>
		<div class="wpscrm-table-shell">
			<table class="widefat striped wpscrm-table">
				<thead><tr><th><?php esc_html_e( 'ID', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Name', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Phone', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Email', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Status', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Source', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Score', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Created', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Actions', 'wp-smart-crm' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $leads as $lead ) : ?>
					<tr
						data-lead-id="<?php echo esc_attr( $lead->id ); ?>"
						data-name="<?php echo esc_attr( $lead->name ); ?>"
						data-phone="<?php echo esc_attr( $lead->phone ); ?>"
						data-email="<?php echo esc_attr( $lead->email ); ?>"
						data-status="<?php echo esc_attr( $lead->status ); ?>"
						data-source="<?php echo esc_attr( $lead->source ); ?>"
						data-lead-score="<?php echo esc_attr( $lead->lead_score ); ?>"
						data-message="<?php echo esc_attr( $lead->message ); ?>"
					>
						<td><?php echo esc_html( $lead->id ); ?></td>
						<td><strong><?php echo esc_html( $lead->name ); ?></strong></td>
						<td><?php echo esc_html( $lead->phone ); ?></td>
						<td><?php echo esc_html( $lead->email ); ?></td>
						<td><span class="wpscrm-badge wpscrm-badge--status"><?php echo esc_html( ucfirst( $lead->status ) ); ?></span></td>
						<td><?php echo esc_html( $lead->source ); ?></td>
						<td><span class="wpscrm-badge"><?php echo esc_html( ucfirst( $lead->lead_score ) ); ?></span></td>
						<td><?php echo esc_html( $lead->created_at ); ?></td>
						<td class="wpscrm-table-actions">
							<button type="button" class="button button-small wpscrm-edit-lead"><?php esc_html_e( 'Edit', 'wp-smart-crm' ); ?></button>
							<button type="button" class="button button-small wpscrm-delete-lead"><?php esc_html_e( 'Delete', 'wp-smart-crm' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::render_page_shell_end();
	}

	public static function render_pipeline() {
		$leads   = WPSCRM_Database::get_leads();
		$stages  = array(
			'new'        => 'New Lead',
			'contacted'  => 'Contacted',
			'qualified'  => 'Qualified',
			'proposal'   => 'Proposal Sent',
			'converted'  => 'Closed',
		);
		$grouped = array_fill_keys( array_keys( $stages ), array() );

		foreach ( $leads as $lead ) {
			$key = isset( $grouped[ $lead->status ] ) ? $lead->status : 'new';
			$grouped[ $key ][] = $lead;
		}
		self::render_page_shell_start(
			__( 'Sales Pipeline', 'wp-smart-crm' ),
			__( 'Move leads through each deal stage with a clearer, more visual pipeline board.', 'wp-smart-crm' ),
			__( 'Pipeline board', 'wp-smart-crm' )
		);
		?>
		<div class="wpscrm-kanban">
			<?php foreach ( $stages as $stage_key => $label ) : ?>
				<div class="wpscrm-column">
					<div class="wpscrm-column__head">
						<h2><?php echo esc_html( $label ); ?></h2>
						<span class="wpscrm-column__count"><?php echo esc_html( count( $grouped[ $stage_key ] ) ); ?></span>
					</div>
					<?php if ( empty( $grouped[ $stage_key ] ) ) : ?>
						<div class="wpscrm-ticket wpscrm-ticket--empty">
							<span><?php esc_html_e( 'No leads in this stage yet.', 'wp-smart-crm' ); ?></span>
						</div>
					<?php endif; ?>
					<?php foreach ( $grouped[ $stage_key ] as $lead ) : ?>
						<div class="wpscrm-ticket" data-lead-id="<?php echo esc_attr( $lead->id ); ?>">
							<div class="wpscrm-ticket__meta">
								<strong><?php echo esc_html( $lead->name ?: 'Unnamed Lead' ); ?></strong>
								<span><?php echo esc_html( $lead->phone ); ?></span>
								<?php if ( ! empty( $lead->email ) ) : ?>
									<small><?php echo esc_html( $lead->email ); ?></small>
								<?php endif; ?>
							</div>
							<select class="wpscrm-stage-select" data-lead-id="<?php echo esc_attr( $lead->id ); ?>">
								<?php foreach ( $stages as $option_key => $option_label ) : ?>
									<option value="<?php echo esc_attr( $option_key ); ?>" <?php selected( $lead->status, $option_key ); ?>><?php echo esc_html( $option_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<button class="button button-small wpscrm-convert" data-lead-id="<?php echo esc_attr( $lead->id ); ?>"><?php esc_html_e( 'Convert to Client', 'wp-smart-crm' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		self::render_page_shell_end();
	}

	public static function render_clients() {
		$clients = WPSCRM_Database::get_clients();
		self::render_page_shell_start(
			__( 'Clients', 'wp-smart-crm' ),
			__( 'Keep your converted customers visible with a cleaner account list and payment context.', 'wp-smart-crm' ),
			__( 'Client book', 'wp-smart-crm' )
		);
		?>
		<div class="wpscrm-table-shell">
			<table class="widefat striped wpscrm-table">
				<thead><tr><th><?php esc_html_e( 'ID', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Name', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Phone', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Email', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Payment', 'wp-smart-crm' ); ?></th><th><?php esc_html_e( 'Created', 'wp-smart-crm' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $clients as $client ) : ?>
					<tr>
						<td><?php echo esc_html( $client->id ); ?></td>
						<td><strong><?php echo esc_html( $client->name ); ?></strong></td>
						<td><?php echo esc_html( $client->phone ); ?></td>
						<td><?php echo esc_html( $client->email ); ?></td>
						<td><span class="wpscrm-badge"><?php echo esc_html( ucfirst( $client->payment_status ) ); ?></span></td>
						<td><?php echo esc_html( $client->created_at ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::render_page_shell_end();
	}

	public static function render_settings() {
		$s = self::get_settings();
		self::render_page_shell_start(
			__( 'CRM Settings', 'wp-smart-crm' ),
			__( 'Configure communication defaults, lead caps, and response behavior for your CRM workflow.', 'wp-smart-crm' ),
			__( 'Workspace setup', 'wp-smart-crm' )
		);
		?>
		<form method="post" action="options.php" class="wpscrm-settings-form">
			<?php settings_fields( 'wpscrm_settings_group' ); ?>
			<div class="wpscrm-grid">
				<label><span><?php esc_html_e( 'WhatsApp Number', 'wp-smart-crm' ); ?></span><input type="text" name="wpscrm_settings[whatsapp_number]" value="<?php echo esc_attr( $s['whatsapp_number'] ); ?>" placeholder="919876543210"></label>
				<label><span><?php esc_html_e( 'Auto Reply Template', 'wp-smart-crm' ); ?></span><input type="text" name="wpscrm_settings[auto_reply]" value="<?php echo esc_attr( $s['auto_reply'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Free Lead Limit', 'wp-smart-crm' ); ?></span><input type="number" name="wpscrm_settings[lead_limit]" value="<?php echo esc_attr( $s['lead_limit'] ); ?>" min="10"></label>
			</div>
			<?php submit_button( __( 'Save Settings', 'wp-smart-crm' ) ); ?>
		</form>
		<?php
		self::render_page_shell_end();
	}
}
