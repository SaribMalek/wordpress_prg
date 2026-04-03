<?php
/**
 * Admin dashboard rendering.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eccm_get_template_editor_state() {
	$templates            = eccm_get_email_templates();
	$selected_template_id = eccm_get_selected_template_id();
	$editor_template_id   = isset( $_GET['template_id'] ) ? sanitize_key( wp_unslash( $_GET['template_id'] ) ) : $selected_template_id;
	$template             = 'new' === $editor_template_id ? array(
		'id'      => '',
		'name'    => '',
		'subject' => '',
		'message' => '',
	) : eccm_get_email_template( $editor_template_id );

	return array(
		'templates'            => $templates,
		'selected_template_id' => $selected_template_id,
		'editor_template_id'   => $editor_template_id,
		'template'             => $template,
	);
}

function eccm_get_preview_document( $content ) {
	$body = eccm_sanitize_email_html( $content );

	return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>html,body{margin:0;padding:0;background:#ffffff;}body{overflow:auto;}img{max-width:100%;height:auto;}table{border-spacing:0;mso-table-lspace:0pt;mso-table-rspace:0pt;}</style></head><body>' . $body . '</body></html>';
}

function eccm_render_send_panel( $templates, $selected_id, $show_manage_link = false, $template = array(), $show_preview = false ) {
	$template = wp_parse_args(
		$template,
		array(
			'id'      => '',
			'name'    => '',
			'subject' => '',
			'message' => '',
		)
	);
	$has_templates = ! empty( $templates );
	?>
	<div class="eccm-hero-actions eccm-send-panel<?php echo $show_preview ? ' eccm-send-panel-preview' : ''; ?>">
		<label for="eccm-send-template" class="form-label fw-semibold mb-1"><?php esc_html_e( 'Send With Template', 'email-campaign-csv-manager' ); ?></label>
		<select class="form-select eccm-template-select" id="eccm-send-template" <?php disabled( $has_templates, false ); ?>>
			<?php if ( $has_templates ) : ?>
				<?php foreach ( $templates as $send_template ) : ?>
					<option value="<?php echo esc_attr( $send_template['id'] ); ?>" <?php selected( $selected_id, $send_template['id'] ); ?>><?php echo esc_html( $send_template['name'] ); ?></option>
				<?php endforeach; ?>
			<?php else : ?>
				<option value=""><?php esc_html_e( 'No templates available', 'email-campaign-csv-manager' ); ?></option>
			<?php endif; ?>
		</select>
		<div class="eccm-attachment-uploader">
			<label for="eccm_email_attachments" class="form-label fw-semibold mb-1"><?php esc_html_e( 'Add Attachments', 'email-campaign-csv-manager' ); ?></label>
			<div class="eccm-file-input-wrap eccm-attachment-input-wrap">
				<input class="eccm-file-input" id="eccm_email_attachments" type="file" name="eccm_email_attachments[]" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.gif,.zip" multiple <?php disabled( $has_templates, false ); ?> />
				<label class="eccm-file-trigger" for="eccm_email_attachments"><?php esc_html_e( 'Choose Files', 'email-campaign-csv-manager' ); ?></label>
				<span class="eccm-file-name" id="eccm_email_attachments_name"><?php esc_html_e( 'No files selected', 'email-campaign-csv-manager' ); ?></span>
			</div>
			<div class="eccm-import-note"><?php esc_html_e( 'You can attach multiple files such as PDF, DOC, XLS, PPT, TXT, CSV, JPG, PNG, GIF, or ZIP. They are uploaded once and reused for the full batch.', 'email-campaign-csv-manager' ); ?></div>
		</div>
		<?php if ( $show_preview ) : ?>
				<div class="eccm-inline-preview-card">
					<div class="eccm-inline-preview-head">
						<div>
							<span class="eccm-section-kicker"><?php esc_html_e( 'Preview', 'email-campaign-csv-manager' ); ?></span>
							<h3 class="eccm-preview-title" id="eccm-preview-name"><?php echo esc_html( $template['name'] ); ?></h3>
						</div>
						<div class="eccm-preview-head-actions">
							<div class="d-flex flex-wrap gap-2">
								<a class="btn btn-outline-primary" id="eccm-preview-edit-link" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $selected_id ) ) ); ?>"><?php esc_html_e( 'Edit Selected Template', 'email-campaign-csv-manager' ); ?></a>
								<a class="btn btn-outline-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=new' ) ); ?>"><?php esc_html_e( 'Create New Template', 'email-campaign-csv-manager' ); ?></a>
							</div>
						</div>
					</div>
				<div class="eccm-preview-meta">
					<span class="eccm-preview-label"><?php esc_html_e( 'Subject', 'email-campaign-csv-manager' ); ?></span>
					<div class="eccm-preview-subject" id="eccm-preview-subject"><?php echo esc_html( $template['subject'] ); ?></div>
				</div>
				<div class="eccm-preview-meta">
					<span class="eccm-preview-label"><?php esc_html_e( 'Template Content', 'email-campaign-csv-manager' ); ?></span>
					<div class="eccm-preview-toolbar" aria-label="<?php esc_attr_e( 'Preview display mode', 'email-campaign-csv-manager' ); ?>">
						<button type="button" class="btn btn-outline-secondary eccm-preview-mode is-active" data-preview-mode="desktop" aria-label="<?php esc_attr_e( 'Desktop preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Desktop preview', 'email-campaign-csv-manager' ); ?>">
							<span class="dashicons dashicons-desktop" aria-hidden="true"></span>
						</button>
						<button type="button" class="btn btn-outline-secondary eccm-preview-mode" data-preview-mode="tablet" aria-label="<?php esc_attr_e( 'Tablet preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Tablet preview', 'email-campaign-csv-manager' ); ?>">
							<span class="dashicons dashicons-tablet" aria-hidden="true"></span>
						</button>
						<button type="button" class="btn btn-outline-secondary eccm-preview-mode" data-preview-mode="mobile" aria-label="<?php esc_attr_e( 'Mobile preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Mobile preview', 'email-campaign-csv-manager' ); ?>">
							<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
						</button>
					</div>
					<div class="eccm-preview-frame" id="eccm-preview-frame" data-preview-mode="desktop">
						<iframe class="eccm-preview-body eccm-preview-iframe" id="eccm-preview-body" title="<?php esc_attr_e( 'Email template preview', 'email-campaign-csv-manager' ); ?>" loading="lazy" srcdoc="<?php echo esc_attr( eccm_get_preview_document( $template['message'] ) ); ?>"></iframe>
					</div>
				</div>
			</div>
		<?php endif; ?>
		<button type="button" class="btn btn-primary btn-lg w-100" id="eccm-send-emails" <?php disabled( $has_templates, false ); ?>><?php esc_html_e( 'Send Emails', 'email-campaign-csv-manager' ); ?></button>
		<div id="eccm-send-progress-container" class="mt-3 d-none">
			<div class="progress" style="height: 20px;">
				<div id="eccm-send-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
			</div>
			<div id="eccm-send-progress-text" class="text-center mt-1 small fw-bold text-muted">0 / 0 Emails Sent</div>
		</div>
		<div id="eccm-send-status" class="eccm-send-status <?php echo $has_templates ? 'eccm-send-status-info' : 'eccm-send-status-error'; ?>" role="status"><?php echo esc_html( $has_templates ? sprintf( __( 'Batches send %d pending emails at a time using AJAX. Records already marked as sent are skipped.', 'email-campaign-csv-manager' ), eccm_get_batch_limit() ) : __( 'No email templates are available. Please create a template first, then you can send emails.', 'email-campaign-csv-manager' ) ); ?></div>
		<?php if ( $show_manage_link ) : ?>
			<div class="d-flex flex-wrap gap-2 mt-2">
				<a class="btn btn-outline-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-templates' ) ); ?>"><?php esc_html_e( 'Manage Templates', 'email-campaign-csv-manager' ); ?></a>
				<a class="btn btn-outline-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-logs' ) ); ?>"><?php esc_html_e( 'View Logs', 'email-campaign-csv-manager' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

function eccm_render_dashboard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$stats       = eccm_get_campaign_stats();
	$notice      = eccm_get_admin_notice();
	$template_ui = eccm_get_template_editor_state();
	$templates   = $template_ui['templates'];
	$selected_id = $template_ui['selected_template_id'];
	?>
	<div class="wrap eccm-admin-wrap">
		<div class="eccm-hero">
			<div>
				<h1><?php esc_html_e( 'Email Campaign Manager', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'Import contacts, send tracked email batches, and export campaign insights from one dashboard.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<?php eccm_render_send_panel( $templates, $selected_id ); ?>
		</div>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="alert alert-<?php echo esc_attr( $notice['type'] ); ?> mt-4" role="alert">
				<?php echo wp_kses_post( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<div class="row g-4 mt-1">
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Total Emails', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-total"><?php echo esc_html( $stats['total'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Sent', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-sent"><?php echo esc_html( $stats['sent'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Opened', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-opened"><?php echo esc_html( $stats['opened'] ); ?></strong>
				</div>
			</div>
		</div>

		<div class="row g-4 mt-1">
			<div class="col-12 col-xl-6">
				<div class="card shadow-sm border-0 h-100 eccm-import-card">
					<div class="card-body">
						<h2 class="h4 mb-3"><?php esc_html_e( 'Import CSV', 'email-campaign-csv-manager' ); ?></h2>
						<p class="text-muted"><?php esc_html_e( 'Upload a CSV with columns: name, email, company, status.', 'email-campaign-csv-manager' ); ?></p>
						<form method="post" enctype="multipart/form-data" id="eccm-import-form">
							<?php wp_nonce_field( 'eccm_import_csv_action', 'eccm_import_csv_nonce' ); ?>
							<input type="hidden" name="eccm_import_csv" value="1" />
							<div class="eccm-import-uploader mb-3">
								<label class="eccm-import-label" for="eccm_csv_file"><?php esc_html_e( 'Select CSV File', 'email-campaign-csv-manager' ); ?></label>
								<div class="eccm-file-input-wrap">
									<input class="eccm-file-input" id="eccm_csv_file" type="file" name="eccm_csv_file" accept=".csv" required />
									<label class="eccm-file-trigger" for="eccm_csv_file"><?php esc_html_e( 'Choose File', 'email-campaign-csv-manager' ); ?></label>
									<span class="eccm-file-name" id="eccm_csv_file_name"><?php esc_html_e( 'No file chosen', 'email-campaign-csv-manager' ); ?></span>
								</div>
								<div class="eccm-import-note"><?php esc_html_e( 'Accepted format: .csv only', 'email-campaign-csv-manager' ); ?></div>
							</div>
							<button type="submit" class="btn btn-primary eccm-import-button" id="eccm-import-button"><?php esc_html_e( 'Import CSV', 'email-campaign-csv-manager' ); ?></button>
							<div id="eccm-import-progress-container" class="mt-3 d-none">
								<div class="progress" style="height: 20px;">
									<div id="eccm-import-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
								</div>
								<div id="eccm-import-progress-text" class="text-center mt-1 small fw-bold text-muted"><?php esc_html_e( 'Preparing import...', 'email-campaign-csv-manager' ); ?></div>
							</div>
							<div id="eccm-import-status" class="alert alert-info d-none mt-3 mb-0" role="status"></div>
						</form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-3">
							<input type="hidden" name="action" value="eccm_download_sample_csv" />
							<?php wp_nonce_field( 'eccm_download_sample_csv_action', 'eccm_download_sample_csv_nonce' ); ?>
							<button type="submit" class="btn btn-outline-secondary eccm-import-button"><?php esc_html_e( 'Download Demo CSV', 'email-campaign-csv-manager' ); ?></button>
						</form>
					</div>
				</div>
			</div>

			<div class="col-12 col-xl-6">
				<div class="card shadow-sm border-0 h-100">
					<div class="card-body">
						<h2 class="h4 mb-3"><?php esc_html_e( 'Export Data', 'email-campaign-csv-manager' ); ?></h2>
						<p class="text-muted"><?php esc_html_e( 'Download the full table or an open-report CSV for campaign analysis.', 'email-campaign-csv-manager' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mb-3">
							<input type="hidden" name="action" value="eccm_export_all" />
							<?php wp_nonce_field( 'eccm_export_all_action', 'eccm_export_all_nonce' ); ?>
							<button type="submit" class="btn btn-outline-dark w-100"><?php esc_html_e( 'Export All Records', 'email-campaign-csv-manager' ); ?></button>
						</form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="eccm_export_report" />
							<?php wp_nonce_field( 'eccm_export_report_action', 'eccm_export_report_nonce' ); ?>
							<button type="submit" class="btn btn-outline-success w-100"><?php esc_html_e( 'Export Open Report', 'email-campaign-csv-manager' ); ?></button>
						</form>
					</div>
				</div>
			</div>
		</div>

		<div class="row g-4 mt-1">
			<div class="col-12">
				<div class="card shadow-sm border-0 eccm-records-card">
					<div class="card-body">
						<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
							<div>
								<h2 class="h4 mb-1"><?php esc_html_e( 'Campaign Records', 'email-campaign-csv-manager' ); ?></h2>
								<p class="text-muted mb-0"><?php esc_html_e( 'Search, sort, and paginate imported contacts in real time. The list loads only the current page through AJAX so large datasets stay fast.', 'email-campaign-csv-manager' ); ?></p>
							</div>
							<div class="d-flex flex-wrap gap-2">
								<button type="button" class="btn btn-primary eccm-record-add-trigger"><?php esc_html_e( 'Add Record', 'email-campaign-csv-manager' ); ?></button>
								<button type="button" class="btn btn-outline-danger eccm-record-bulk-delete" disabled><?php esc_html_e( 'Delete Selected', 'email-campaign-csv-manager' ); ?></button>
								<button type="button" class="btn btn-outline-success eccm-record-bulk-verify" disabled><?php esc_html_e( 'Verify Selected', 'email-campaign-csv-manager' ); ?></button>
								<button type="button" class="btn btn-outline-primary eccm-record-bulk-send" disabled><?php esc_html_e( 'Send Selected', 'email-campaign-csv-manager' ); ?></button>
								<a class="btn btn-outline-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-logs' ) ); ?>"><?php esc_html_e( 'Open Logs', 'email-campaign-csv-manager' ); ?></a>
								<a class="btn btn-outline-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-templates' ) ); ?>"><?php esc_html_e( 'Manage Templates', 'email-campaign-csv-manager' ); ?></a>
							</div>
						</div>
						<div class="alert d-none" id="eccm-verify-status" role="status"></div>

						<?php 
						$page_data = eccm_get_campaign_records_page( array( 'start' => 0, 'length' => 10, 'order_by' => 'id', 'order' => 'asc' ) );
						eccm_render_logs_table( $page_data, 'eccm-records-table', false, true, $templates, $selected_id ); 
						?>
					</div>
				</div>
			</div>
		</div>
		<?php eccm_render_record_modal(); ?>
		<?php eccm_render_single_send_modal( $templates, $selected_id ); ?>
		<?php eccm_render_bulk_send_modal( $templates, $selected_id ); ?>
	</div>
	<?php
}

function eccm_render_send_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$stats       = eccm_get_campaign_stats();
	$template_ui = eccm_get_template_editor_state();
	$templates   = $template_ui['templates'];
	$selected_id = $template_ui['selected_template_id'];
	$template    = eccm_get_email_template( $selected_id );
	$notice      = eccm_get_admin_notice();
	?>
	<div class="wrap eccm-admin-wrap eccm-send-page">
		<div class="eccm-hero eccm-editor-hero">
			<div>
				<h1><?php esc_html_e( 'Send Emails', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'Use a dedicated sending page to choose a template, start batch delivery, and monitor progress without leaving the campaign manager.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<div class="eccm-hero-actions">
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-dashboard' ) ); ?>"><?php esc_html_e( 'Back To Dashboard', 'email-campaign-csv-manager' ); ?></a>
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-templates' ) ); ?>"><?php esc_html_e( 'Manage Templates', 'email-campaign-csv-manager' ); ?></a>
			</div>
		</div>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="alert alert-<?php echo esc_attr( $notice['type'] ); ?> mt-4" role="alert">
				<?php echo wp_kses_post( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<div class="row g-4 mt-1">
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Total Emails', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-total"><?php echo esc_html( $stats['total'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Sent', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-sent"><?php echo esc_html( $stats['sent'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Opened', 'email-campaign-csv-manager' ); ?></span>
					<strong id="eccm-stat-opened"><?php echo esc_html( $stats['opened'] ); ?></strong>
				</div>
			</div>
		</div>

		<div class="card shadow-sm border-0 mt-4 eccm-send-page-card">
			<div class="card-body">
				<div class="eccm-form-header">
					<div>
						<span class="eccm-section-kicker"><?php esc_html_e( 'Delivery', 'email-campaign-csv-manager' ); ?></span>
						<h2 class="eccm-form-title"><?php esc_html_e( 'Start A Batch Send', 'email-campaign-csv-manager' ); ?></h2>
						<p class="eccm-form-intro"><?php esc_html_e( 'Pick the template you want to use, start the email batch, and watch the status update live on this page.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>
				<div class="eccm-send-page-shell">
					<?php eccm_render_send_panel( $templates, $selected_id, true, $template, true ); ?>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function eccm_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$settings     = eccm_get_settings();
	$templates    = eccm_get_email_templates();
	$selected_id  = eccm_get_selected_template_id();
	$notice       = eccm_get_admin_notice();
	?>
	<div class="wrap eccm-admin-wrap">
		<div class="eccm-hero eccm-editor-hero">
			<div>
				<h1><?php esc_html_e( 'Plugin Settings', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'Control batch sending, preview defaults, selected template, and the shared links used across built-in email templates.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<div class="eccm-hero-actions">
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-dashboard' ) ); ?>"><?php esc_html_e( 'Back To Dashboard', 'email-campaign-csv-manager' ); ?></a>
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-send' ) ); ?>"><?php esc_html_e( 'Open Send Page', 'email-campaign-csv-manager' ); ?></a>
			</div>
		</div>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="alert alert-<?php echo esc_attr( $notice['type'] ); ?> mt-4" role="alert">
				<?php echo wp_kses_post( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="card shadow-sm border-0 mt-4 eccm-template-fullpage">
			<div class="card-body">
				<input type="hidden" name="action" value="eccm_save_general_settings" />
				<?php wp_nonce_field( 'eccm_save_general_settings_action', 'eccm_save_general_settings_nonce' ); ?>

				<div class="eccm-form-header">
					<div>
						<span class="eccm-section-kicker"><?php esc_html_e( 'General', 'email-campaign-csv-manager' ); ?></span>
						<h2 class="eccm-form-title"><?php esc_html_e( 'Send And Template Settings', 'email-campaign-csv-manager' ); ?></h2>
						<p class="eccm-form-intro"><?php esc_html_e( 'These settings are used by the plugin send flow and the built-in Vivan email templates.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>

				<div class="eccm-template-toolbar">
					<div class="eccm-toolbar-card">
						<label for="eccm_batch_limit" class="form-label"><?php esc_html_e( 'Batch Limit', 'email-campaign-csv-manager' ); ?></label>
						<input type="number" min="1" max="500" class="form-control" id="eccm_batch_limit" name="eccm_settings[batch_limit]" value="<?php echo esc_attr( $settings['batch_limit'] ); ?>" />
						<div class="eccm-import-note"><?php esc_html_e( 'Default is 50 emails per AJAX batch.', 'email-campaign-csv-manager' ); ?></div>
					</div>

					<div class="eccm-toolbar-card">
						<label for="eccm_batch_pause_ms" class="form-label"><?php esc_html_e( 'Batch Pause (ms)', 'email-campaign-csv-manager' ); ?></label>
						<input type="number" min="0" max="10000" step="50" class="form-control" id="eccm_batch_pause_ms" name="eccm_settings[batch_pause_ms]" value="<?php echo esc_attr( $settings['batch_pause_ms'] ); ?>" />
						<div class="eccm-import-note"><?php esc_html_e( 'Delay between AJAX batches. Lower is faster, higher is gentler on the server.', 'email-campaign-csv-manager' ); ?></div>
					</div>

					<div class="eccm-toolbar-card">
						<label for="eccm_selected_template_id" class="form-label"><?php esc_html_e( 'Default Send Template', 'email-campaign-csv-manager' ); ?></label>
						<select class="form-select" id="eccm_selected_template_id" name="eccm_selected_template_id">
							<?php foreach ( $templates as $template ) : ?>
								<option value="<?php echo esc_attr( $template['id'] ); ?>" <?php selected( $selected_id, $template['id'] ); ?>><?php echo esc_html( $template['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="eccm-toolbar-card">
						<label for="eccm_default_preview" class="form-label"><?php esc_html_e( 'Default Preview Mode', 'email-campaign-csv-manager' ); ?></label>
						<select class="form-select" id="eccm_default_preview" name="eccm_settings[default_preview]">
							<option value="desktop" <?php selected( $settings['default_preview'], 'desktop' ); ?>><?php esc_html_e( 'Desktop', 'email-campaign-csv-manager' ); ?></option>
							<option value="tablet" <?php selected( $settings['default_preview'], 'tablet' ); ?>><?php esc_html_e( 'Tablet', 'email-campaign-csv-manager' ); ?></option>
							<option value="mobile" <?php selected( $settings['default_preview'], 'mobile' ); ?>><?php esc_html_e( 'Mobile', 'email-campaign-csv-manager' ); ?></option>
						</select>
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_standard_subject" class="form-label"><?php esc_html_e( 'Standard Subject', 'email-campaign-csv-manager' ); ?></label>
						<input type="text" class="form-control" id="eccm_standard_subject" name="eccm_settings[standard_subject]" value="<?php echo esc_attr( $settings['standard_subject'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_meeting_url" class="form-label"><?php esc_html_e( 'Meeting Button URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_meeting_url" name="eccm_settings[meeting_url]" value="<?php echo esc_attr( $settings['meeting_url'] ); ?>" />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_goodfirms_url" class="form-label"><?php esc_html_e( 'GoodFirms URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_goodfirms_url" name="eccm_settings[goodfirms_url]" value="<?php echo esc_attr( $settings['goodfirms_url'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_upwork_url" class="form-label"><?php esc_html_e( 'Upwork URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_upwork_url" name="eccm_settings[upwork_url]" value="<?php echo esc_attr( $settings['upwork_url'] ); ?>" />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_clutch_url" class="form-label"><?php esc_html_e( 'Clutch URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_clutch_url" name="eccm_settings[clutch_url]" value="<?php echo esc_attr( $settings['clutch_url'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_facebook_url" class="form-label"><?php esc_html_e( 'Facebook URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_facebook_url" name="eccm_settings[facebook_url]" value="<?php echo esc_attr( $settings['facebook_url'] ); ?>" />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_instagram_url" class="form-label"><?php esc_html_e( 'Instagram URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_instagram_url" name="eccm_settings[instagram_url]" value="<?php echo esc_attr( $settings['instagram_url'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_linkedin_url" class="form-label"><?php esc_html_e( 'LinkedIn URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_linkedin_url" name="eccm_settings[linkedin_url]" value="<?php echo esc_attr( $settings['linkedin_url'] ); ?>" />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_whatsapp_url" class="form-label"><?php esc_html_e( 'WhatsApp URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_whatsapp_url" name="eccm_settings[whatsapp_url]" value="<?php echo esc_attr( $settings['whatsapp_url'] ); ?>" />
					</div>
					<div class="eccm-template-help"></div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_portfolio_url" class="form-label"><?php esc_html_e( 'Portfolio URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_portfolio_url" name="eccm_settings[portfolio_url]" value="<?php echo esc_attr( $settings['portfolio_url'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_brochure_url" class="form-label"><?php esc_html_e( 'Brochure URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_brochure_url" name="eccm_settings[brochure_url]" value="<?php echo esc_attr( $settings['brochure_url'] ); ?>" />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<label for="eccm_website_url" class="form-label"><?php esc_html_e( 'Website URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_website_url" name="eccm_settings[website_url]" value="<?php echo esc_attr( $settings['website_url'] ); ?>" />
					</div>
					<div class="eccm-template-help">
						<label for="eccm_unsubscribe_url" class="form-label"><?php esc_html_e( 'Unsubscribe URL', 'email-campaign-csv-manager' ); ?></label>
						<input type="url" class="form-control" id="eccm_unsubscribe_url" name="eccm_settings[unsubscribe_url]" value="<?php echo esc_attr( $settings['unsubscribe_url'] ); ?>" />
						<div class="eccm-import-note"><?php esc_html_e( 'Use {id} in the URL to insert the campaign record ID.', 'email-campaign-csv-manager' ); ?></div>
					</div>
				</div>

				<div class="card shadow-sm border-0 mt-4">
					<div class="card-body">
						<div class="eccm-form-header">
							<div>
								<span class="eccm-section-kicker"><?php esc_html_e( 'SMTP', 'email-campaign-csv-manager' ); ?></span>
								<h3 class="eccm-form-title"><?php esc_html_e( 'Mail Configuration', 'email-campaign-csv-manager' ); ?></h3>
								<p class="eccm-form-intro"><?php esc_html_e( 'Update SMTP values here to change how outgoing emails are sent. If matching SMTP constants exist in wp-config.php, those values will still override these saved settings.', 'email-campaign-csv-manager' ); ?></p>
							</div>
						</div>
						<div class="eccm-template-meta">
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_host"><?php esc_html_e( 'SMTP Host', 'email-campaign-csv-manager' ); ?></label>
								<input type="text" class="form-control" id="eccm_smtp_host" name="eccm_settings[smtp_host]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'host', '' ) ); ?>" />
							</div>
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_port"><?php esc_html_e( 'SMTP Port', 'email-campaign-csv-manager' ); ?></label>
								<input type="number" class="form-control" id="eccm_smtp_port" name="eccm_settings[smtp_port]" min="1" max="65535" value="<?php echo esc_attr( (string) eccm_get_smtp_setting( 'port', '' ) ); ?>" />
							</div>
						</div>
						<div class="eccm-template-meta">
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_user"><?php esc_html_e( 'SMTP Username', 'email-campaign-csv-manager' ); ?></label>
								<input type="text" class="form-control" id="eccm_smtp_user" name="eccm_settings[smtp_user]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'user', '' ) ); ?>" autocomplete="off" />
							</div>
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_pass"><?php esc_html_e( 'SMTP Password', 'email-campaign-csv-manager' ); ?></label>
								<input type="password" class="form-control" id="eccm_smtp_pass" name="eccm_settings[smtp_pass]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'pass', '' ) ); ?>" autocomplete="new-password" />
							</div>
						</div>
						<div class="eccm-template-meta">
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_from"><?php esc_html_e( 'SMTP From Email', 'email-campaign-csv-manager' ); ?></label>
								<input type="email" class="form-control" id="eccm_smtp_from" name="eccm_settings[smtp_from]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'from', '' ) ); ?>" />
							</div>
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_from_name"><?php esc_html_e( 'SMTP From Name', 'email-campaign-csv-manager' ); ?></label>
								<input type="text" class="form-control" id="eccm_smtp_from_name" name="eccm_settings[smtp_from_name]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'from_name', '' ) ); ?>" />
							</div>
						</div>
						<div class="eccm-template-meta">
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_reply_to"><?php esc_html_e( 'Reply-To Email', 'email-campaign-csv-manager' ); ?></label>
								<input type="email" class="form-control" id="eccm_smtp_reply_to" name="eccm_settings[smtp_reply_to]" value="<?php echo esc_attr( eccm_get_smtp_setting( 'reply_to', '' ) ); ?>" />
							</div>
							<div class="eccm-template-help">
								<label class="form-label" for="eccm_smtp_encryption"><?php esc_html_e( 'Encryption', 'email-campaign-csv-manager' ); ?></label>
								<select class="form-select" id="eccm_smtp_encryption" name="eccm_settings[smtp_encryption]">
									<option value="tls" <?php selected( eccm_get_smtp_setting( 'use_ssl', false ) ? 'ssl' : ( eccm_get_smtp_setting( 'use_tls', true ) ? 'tls' : 'none' ), 'tls' ); ?>><?php esc_html_e( 'TLS', 'email-campaign-csv-manager' ); ?></option>
									<option value="ssl" <?php selected( eccm_get_smtp_setting( 'use_ssl', false ) ? 'ssl' : ( eccm_get_smtp_setting( 'use_tls', true ) ? 'tls' : 'none' ), 'ssl' ); ?>><?php esc_html_e( 'SSL', 'email-campaign-csv-manager' ); ?></option>
									<option value="none" <?php selected( eccm_get_smtp_setting( 'use_ssl', false ) ? 'ssl' : ( eccm_get_smtp_setting( 'use_tls', true ) ? 'tls' : 'none' ), 'none' ); ?>><?php esc_html_e( 'None', 'email-campaign-csv-manager' ); ?></option>
								</select>
							</div>
						</div>
					</div>
				</div>

				<div class="d-flex flex-wrap gap-2 mt-4">
					<button type="submit" class="btn btn-primary"><?php esc_html_e( 'Save Settings', 'email-campaign-csv-manager' ); ?></button>
				</div>
			</div>
		</form>
	</div>
	<?php
}

function eccm_render_single_send_modal( $templates, $selected_id ) {
	?>
	<div class="modal fade" id="eccm-single-send-modal" tabindex="-1" aria-labelledby="eccm-single-send-modal-label" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-centered">
			<div class="modal-content eccm-single-send-modal-content">
				<div class="modal-header">
					<h2 class="modal-title fs-4" id="eccm-single-send-modal-label"><?php esc_html_e( 'Send Single Email', 'email-campaign-csv-manager' ); ?></h2>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'email-campaign-csv-manager' ); ?>"></button>
				</div>
				<div class="modal-body">
					<div class="alert alert-info d-none" id="eccm-single-send-status" role="alert"></div>
					<div class="eccm-single-send-recipient">
						<div class="eccm-single-send-field">
							<span class="eccm-preview-label"><?php esc_html_e( 'Recipient Name', 'email-campaign-csv-manager' ); ?></span>
							<div class="eccm-preview-subject" id="eccm-single-send-name">-</div>
						</div>
						<div class="eccm-single-send-field">
							<span class="eccm-preview-label"><?php esc_html_e( 'Recipient Email', 'email-campaign-csv-manager' ); ?></span>
							<div class="eccm-preview-subject" id="eccm-single-send-email">-</div>
						</div>
					</div>
					<div class="eccm-single-send-field">
						<label for="eccm-single-send-template" class="form-label fw-semibold"><?php esc_html_e( 'Choose Template', 'email-campaign-csv-manager' ); ?></label>
						<select class="form-select eccm-template-select" id="eccm-single-send-template">
							<?php foreach ( $templates as $send_template ) : ?>
								<option value="<?php echo esc_attr( $send_template['id'] ); ?>" <?php selected( $selected_id, $send_template['id'] ); ?>><?php echo esc_html( $send_template['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="eccm-single-send-field">
						<label for="eccm_single_email_attachments" class="form-label fw-semibold"><?php esc_html_e( 'Add Attachments', 'email-campaign-csv-manager' ); ?></label>
						<div class="eccm-file-input-wrap eccm-attachment-input-wrap">
							<input class="eccm-file-input" id="eccm_single_email_attachments" type="file" name="eccm_single_email_attachments[]" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.gif,.zip" multiple />
							<label class="eccm-file-trigger" for="eccm_single_email_attachments"><?php esc_html_e( 'Choose Files', 'email-campaign-csv-manager' ); ?></label>
							<span class="eccm-file-name" id="eccm_single_email_attachments_name"><?php esc_html_e( 'No files selected', 'email-campaign-csv-manager' ); ?></span>
						</div>
						<div class="eccm-import-note"><?php esc_html_e( 'Select multiple attachment files if needed before sending this single email.', 'email-campaign-csv-manager' ); ?></div>
					</div>
					<input type="hidden" id="eccm-single-send-record-id" value="" />
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'email-campaign-csv-manager' ); ?></button>
					<button type="button" class="btn btn-primary" id="eccm-single-send-confirm"><?php esc_html_e( 'Send Email', 'email-campaign-csv-manager' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function eccm_render_bulk_send_modal( $templates, $selected_id ) {
	?>
	<div class="modal fade" id="eccm-bulk-send-modal" tabindex="-1" aria-labelledby="eccm-bulk-send-modal-label" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-centered">
			<div class="modal-content eccm-single-send-modal-content">
				<div class="modal-header">
					<h2 class="modal-title fs-4" id="eccm-bulk-send-modal-label"><?php esc_html_e( 'Send Selected Emails', 'email-campaign-csv-manager' ); ?></h2>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'email-campaign-csv-manager' ); ?>"></button>
				</div>
				<div class="modal-body">
					<div class="alert alert-info d-none" id="eccm-bulk-send-status" role="alert"></div>
					<div id="eccm-bulk-send-progress-container" class="mb-3 d-none">
						<div class="progress" style="height: 20px;">
							<div id="eccm-bulk-send-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
						</div>
						<div id="eccm-bulk-send-progress-text" class="text-center mt-1 small fw-bold text-muted">0 / 0 Emails Sent</div>
					</div>
					
					<div class="alert alert-secondary d-flex align-items-center mb-4">
						<span class="dashicons dashicons-email-alt me-2 mt-1"></span>
						<div>
							<strong><?php esc_html_e( 'You are about to send to ', 'email-campaign-csv-manager' ); ?> <span id="eccm-bulk-send-count" class="badge bg-primary fs-6">0</span> <?php esc_html_e( ' selected records.', 'email-campaign-csv-manager' ); ?></strong>
						</div>
					</div>

					<div class="eccm-single-send-field mb-4">
						<label for="eccm-bulk-send-template" class="form-label fw-semibold"><?php esc_html_e( 'Choose Template', 'email-campaign-csv-manager' ); ?></label>
						<select class="form-select eccm-template-select" id="eccm-bulk-send-template">
							<?php foreach ( $templates as $send_template ) : ?>
								<option value="<?php echo esc_attr( $send_template['id'] ); ?>" <?php selected( $selected_id, $send_template['id'] ); ?>><?php echo esc_html( $send_template['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="eccm-single-send-field mb-4">
						<label for="eccm_bulk_email_attachments" class="form-label fw-semibold"><?php esc_html_e( 'Add Attachments', 'email-campaign-csv-manager' ); ?></label>
						<div class="eccm-file-input-wrap eccm-attachment-input-wrap">
							<input class="eccm-file-input" id="eccm_bulk_email_attachments" type="file" name="eccm_bulk_email_attachments[]" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.gif,.zip" multiple />
							<label class="eccm-file-trigger" for="eccm_bulk_email_attachments"><?php esc_html_e( 'Choose Files', 'email-campaign-csv-manager' ); ?></label>
							<span class="eccm-file-name" id="eccm_bulk_email_attachments_name"><?php esc_html_e( 'No files selected', 'email-campaign-csv-manager' ); ?></span>
						</div>
					</div>
					
					<div class="eccm-bulk-preview border rounded p-3 bg-light mt-2">
						<div class="eccm-preview-meta mb-3">
							<span class="eccm-preview-label"><?php esc_html_e( 'Subject', 'email-campaign-csv-manager' ); ?></span>
							<div class="eccm-preview-subject bg-white" id="eccm-bulk-preview-subject"></div>
						</div>
						<div class="eccm-preview-meta">
							<div class="d-flex justify-content-between align-items-center mb-2">
								<span class="eccm-preview-label mb-0"><?php esc_html_e( 'Template Preview', 'email-campaign-csv-manager' ); ?></span>
								<div class="eccm-preview-toolbar mb-0" aria-label="<?php esc_attr_e( 'Preview display mode', 'email-campaign-csv-manager' ); ?>">
									<button type="button" class="btn btn-outline-secondary eccm-bulk-preview-mode is-active" data-preview-mode="desktop" aria-label="<?php esc_attr_e( 'Desktop preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Desktop preview', 'email-campaign-csv-manager' ); ?>">
										<span class="dashicons dashicons-desktop" aria-hidden="true"></span>
									</button>
									<button type="button" class="btn btn-outline-secondary eccm-bulk-preview-mode" data-preview-mode="tablet" aria-label="<?php esc_attr_e( 'Tablet preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Tablet preview', 'email-campaign-csv-manager' ); ?>">
										<span class="dashicons dashicons-tablet" aria-hidden="true"></span>
									</button>
									<button type="button" class="btn btn-outline-secondary eccm-bulk-preview-mode" data-preview-mode="mobile" aria-label="<?php esc_attr_e( 'Mobile preview', 'email-campaign-csv-manager' ); ?>" title="<?php esc_attr_e( 'Mobile preview', 'email-campaign-csv-manager' ); ?>">
										<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
									</button>
								</div>
							</div>
							<div class="eccm-preview-frame bg-white" id="eccm-bulk-preview-frame" data-preview-mode="desktop" style="max-height: 400px; overflow-y: auto;">
								<iframe class="eccm-preview-body eccm-preview-iframe" id="eccm-bulk-preview-body" title="<?php esc_attr_e( 'Bulk email template preview', 'email-campaign-csv-manager' ); ?>" loading="lazy" srcdoc="<?php echo esc_attr( eccm_get_preview_document( '' ) ); ?>"></iframe>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'email-campaign-csv-manager' ); ?></button>
					<button type="button" class="btn btn-primary" id="eccm-bulk-send-confirm"><?php esc_html_e( 'Send Emails', 'email-campaign-csv-manager' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function eccm_render_record_modal() {
	?>
	<div class="modal fade" id="eccm-record-modal" tabindex="-1" aria-labelledby="eccm-record-modal-label" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content eccm-single-send-modal-content">
				<div class="modal-header">
					<h2 class="modal-title fs-4" id="eccm-record-modal-label"><?php esc_html_e( 'Add Record', 'email-campaign-csv-manager' ); ?></h2>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'email-campaign-csv-manager' ); ?>"></button>
				</div>
				<div class="modal-body">
					<div class="alert alert-info d-none" id="eccm-record-form-status" role="alert"></div>
					<div class="eccm-single-send-field">
						<label for="eccm-record-name" class="form-label fw-semibold"><?php esc_html_e( 'Name', 'email-campaign-csv-manager' ); ?></label>
						<input type="text" class="form-control" id="eccm-record-name" />
					</div>
					<div class="eccm-single-send-field">
						<label for="eccm-record-email" class="form-label fw-semibold"><?php esc_html_e( 'Email', 'email-campaign-csv-manager' ); ?></label>
						<input type="email" class="form-control" id="eccm-record-email" />
					</div>
					<div class="eccm-single-send-field">
						<label for="eccm-record-company" class="form-label fw-semibold"><?php esc_html_e( 'Company', 'email-campaign-csv-manager' ); ?></label>
						<input type="text" class="form-control" id="eccm-record-company" />
					</div>
					<input type="hidden" id="eccm-record-id" value="" />
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'email-campaign-csv-manager' ); ?></button>
					<button type="button" class="btn btn-primary" id="eccm-record-save"><?php esc_html_e( 'Save Record', 'email-campaign-csv-manager' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function eccm_get_campaign_record_row_cells( $record, $include_ip = true, $include_actions = false, $selected_id = '' ) {
	$cells = array();

	if ( $include_actions ) {
		$cells['select'] = sprintf(
			'<input type="checkbox" class="form-check-input eccm-record-select" value="%1$s" data-record-id="%1$s" data-record-name="%2$s" aria-label="%3$s" />',
			esc_attr( $record->id ),
			esc_attr( $record->name ),
			esc_attr( sprintf( __( 'Select %s', 'email-campaign-csv-manager' ), $record->name ) )
		);
	}

	$cells['id']            = esc_html( $record->id );
	$cells['name']          = esc_html( $record->name );
	$cells['email']         = esc_html( $record->email );
	$cells['company']       = esc_html( $record->company );

	if ( isset( $record->email_valid_flag ) && 0 === (int) $record->email_valid_flag ) {
		$invalid_label = __( 'Invalid Email', 'email-campaign-csv-manager' );
		if ( ! empty( $record->email_validation_status ) ) {
			$invalid_label .= ': ' . ucwords( str_replace( '_', ' ', (string) $record->email_validation_status ) );
		}

		$cells['sent_status'] = sprintf(
			'<span class="badge text-bg-danger" title="%1$s">%2$s</span>',
			esc_attr( $invalid_label ),
			esc_html__( 'Invalid Email', 'email-campaign-csv-manager' )
		);
	} else {
		$cells['sent_status'] = sprintf(
			'<span class="badge %1$s">%2$s</span>',
			esc_attr( $record->email_sent_flag ? 'text-bg-success' : 'text-bg-secondary' ),
			esc_html( $record->email_sent_flag ? __( 'Sent', 'email-campaign-csv-manager' ) : __( 'Pending', 'email-campaign-csv-manager' ) )
		);
	}

	$cells['opened_status'] = sprintf(
		'<span class="badge %1$s">%2$s</span>',
		esc_attr( $record->email_opened_flag ? 'text-bg-primary' : 'text-bg-light border' ),
		esc_html( $record->email_opened_flag ? __( 'Opened', 'email-campaign-csv-manager' ) : __( 'Not Opened', 'email-campaign-csv-manager' ) )
	);
	$cells['sent_time']     = esc_html( $record->sent_time ? $record->sent_time : '-' );
	$cells['open_time']     = esc_html( $record->open_time ? $record->open_time : '-' );

	if ( $include_ip ) {
		$cells['ip'] = esc_html( ! empty( $record->ip_address ) ? $record->ip_address : '-' );
	}

	$cells['created_at'] = esc_html( $record->created_at );

	if ( $include_actions ) {
		$cells['actions'] = sprintf(
			'<div class="eccm-row-actions">
				<button type="button" class="btn btn-sm btn-outline-success eccm-verify-email-trigger" data-record-id="%1$s" data-record-name="%2$s" aria-label="%9$s" title="%9$s"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span></button>
				<button type="button" class="btn btn-sm btn-outline-primary eccm-send-single-trigger" data-record-id="%1$s" data-record-name="%2$s" data-record-email="%3$s" data-template-id="%4$s" aria-label="%5$s" title="%5$s"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span></button>
				<button type="button" class="btn btn-sm btn-outline-secondary eccm-record-edit-trigger" data-record-id="%1$s" data-record-name="%2$s" data-record-email="%3$s" data-record-company="%6$s" aria-label="%7$s" title="%7$s"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button>
				<button type="button" class="btn btn-sm btn-outline-danger eccm-record-delete-trigger" data-record-id="%1$s" data-record-name="%2$s" aria-label="%8$s" title="%8$s"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>
			</div>',
			esc_attr( $record->id ),
			esc_attr( $record->name ),
			esc_attr( $record->email ),
			esc_attr( $selected_id ),
			esc_attr__( 'Send Single Email', 'email-campaign-csv-manager' ),
			esc_attr( $record->company ),
			esc_attr__( 'Edit Record', 'email-campaign-csv-manager' ),
			esc_attr__( 'Delete Record', 'email-campaign-csv-manager' ),
			esc_attr__( 'Verify Email', 'email-campaign-csv-manager' )
		);
	}

	return $cells;
}

function eccm_render_logs_table( $records, $table_id = 'eccm-logs-table', $include_ip = true, $include_actions = false, $templates = array(), $selected_id = '' ) {
	$has_data = isset( $records['records'] ) && is_array( $records['records'] );
	$total    = $has_data && isset( $records['total'] ) ? (int) $records['total'] : 0;
	$filtered = $has_data && isset( $records['filtered'] ) ? (int) $records['filtered'] : 0;
	$rows     = $has_data ? $records['records'] : ( is_array( $records ) && ! isset( $records['records'] ) ? $records : array() );
	?>
	<div class="table-responsive">
		<table class="table table-striped align-middle eccm-data-table" id="<?php echo esc_attr( $table_id ); ?>" data-total="<?php echo esc_attr( $total ); ?>" data-filtered="<?php echo esc_attr( $filtered ); ?>">
			<thead>
				<tr>
					<?php if ( $include_actions ) : ?>
						<th class="eccm-record-select-col">
							<input type="checkbox" class="form-check-input eccm-record-select-all" aria-label="<?php esc_attr_e( 'Select all records', 'email-campaign-csv-manager' ); ?>" />
						</th>
					<?php endif; ?>
					<th><?php esc_html_e( 'ID', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Name', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Email', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Company', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Sent Status', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Opened Status', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Sent Time', 'email-campaign-csv-manager' ); ?></th>
					<th><?php esc_html_e( 'Open Time', 'email-campaign-csv-manager' ); ?></th>
					<?php if ( $include_ip ) : ?>
						<th><?php esc_html_e( 'Opened IP', 'email-campaign-csv-manager' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Created At', 'email-campaign-csv-manager' ); ?></th>
					<?php if ( $include_actions ) : ?>
						<th><?php esc_html_e( 'Actions', 'email-campaign-csv-manager' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $rows ) ) : ?>
					<?php foreach ( $rows as $record ) : ?>
						<?php $cells = eccm_get_campaign_record_row_cells( $record, $include_ip, $include_actions, $selected_id ); ?>
						<tr id="<?php echo esc_attr( ( $include_ip ? 'eccm-log-' : 'eccm-record-' ) . $record->id ); ?>">
							<?php if ( $include_actions ) : ?>
								<td class="eccm-record-select-col"><?php echo $cells['select']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<?php endif; ?>
							<td><?php echo $cells['id']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td><?php echo $cells['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td><?php echo $cells['email']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td><?php echo $cells['company']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td class="eccm-col-sent-status"><?php echo $cells['sent_status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td class="eccm-col-open-status"><?php echo $cells['opened_status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td class="eccm-col-sent-time"><?php echo $cells['sent_time']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td class="eccm-col-open-time"><?php echo $cells['open_time']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<?php if ( $include_ip ) : ?>
								<td><?php echo $cells['ip']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<?php endif; ?>
							<td><?php echo $cells['created_at']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<?php if ( $include_actions ) : ?>
								<td><?php echo $cells['actions']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

function eccm_render_logs_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$stats = eccm_get_campaign_stats();
	?>
	<div class="wrap eccm-admin-wrap eccm-logs-page">
		<div class="eccm-hero eccm-editor-hero">
			<div>
				<h1><?php esc_html_e( 'Email Logs', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'View sent emails, open tracking status, timestamps, and opened IP addresses from one dedicated page.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<div class="eccm-hero-actions">
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-dashboard' ) ); ?>"><?php esc_html_e( 'Back To Dashboard', 'email-campaign-csv-manager' ); ?></a>
			</div>
		</div>

		<div class="row g-4 mt-1">
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Total Emails', 'email-campaign-csv-manager' ); ?></span>
					<strong><?php echo esc_html( $stats['total'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Sent', 'email-campaign-csv-manager' ); ?></span>
					<strong><?php echo esc_html( $stats['sent'] ); ?></strong>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="eccm-stat-card">
					<span class="eccm-stat-label"><?php esc_html_e( 'Emails Opened', 'email-campaign-csv-manager' ); ?></span>
					<strong><?php echo esc_html( $stats['opened'] ); ?></strong>
				</div>
			</div>
		</div>

		<div class="card shadow-sm border-0 mt-4 eccm-records-card">
			<div class="card-body">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
					<div>
						<h2 class="h4 mb-1"><?php esc_html_e( 'Delivery And Open Logs', 'email-campaign-csv-manager' ); ?></h2>
						<p class="text-muted mb-0"><?php esc_html_e( 'Check which emails were sent successfully and which ones were opened by recipients.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>

				<?php 
				$page_data = eccm_get_campaign_records_page( array( 'start' => 0, 'length' => 10, 'order_by' => 'id', 'order' => 'asc' ) );
				eccm_render_logs_table( $page_data, 'eccm-logs-table', true ); 
				?>
			</div>
		</div>
	</div>
	<?php
}

function eccm_render_templates_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$templates   = eccm_get_email_templates();
	$selected_id = eccm_get_selected_template_id();
	$notice      = eccm_get_admin_notice();
	?>
	<div class="wrap eccm-admin-wrap">
		<div class="eccm-hero eccm-editor-hero">
			<div>
				<h1><?php esc_html_e( 'Email Templates', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'Review your templates, choose which one is used for sending, and open any template in a dedicated editor page.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<div class="eccm-hero-actions">
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-dashboard' ) ); ?>"><?php esc_html_e( 'Back To Dashboard', 'email-campaign-csv-manager' ); ?></a>
				<a class="btn btn-primary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=new' ) ); ?>"><?php esc_html_e( 'Add New Template', 'email-campaign-csv-manager' ); ?></a>
			</div>
		</div>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="alert alert-<?php echo esc_attr( $notice['type'] ); ?> mt-4" role="alert">
				<?php echo wp_kses_post( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<div class="card shadow-sm border-0 mt-4 eccm-records-card">
			<div class="card-body">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
					<div>
						<h2 class="h4 mb-1"><?php esc_html_e( 'Template List', 'email-campaign-csv-manager' ); ?></h2>
						<p class="text-muted mb-0"><?php esc_html_e( 'Check, edit, delete, or select any template from this list.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>

				<div class="table-responsive">
					<table class="table table-striped align-middle eccm-template-list-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Template Name', 'email-campaign-csv-manager' ); ?></th>
								<th><?php esc_html_e( 'Subject', 'email-campaign-csv-manager' ); ?></th>
								<th><?php esc_html_e( 'Status', 'email-campaign-csv-manager' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'email-campaign-csv-manager' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $templates as $template ) : ?>
								<tr>
									<td>
										<strong><?php echo esc_html( $template['name'] ); ?></strong>
										<div class="small text-muted"><?php echo esc_html( $template['id'] ); ?></div>
									</td>
									<td><?php echo esc_html( $template['subject'] ); ?></td>
									<td>
										<?php if ( $selected_id === $template['id'] ) : ?>
											<span class="badge text-bg-success"><?php esc_html_e( 'Selected', 'email-campaign-csv-manager' ); ?></span>
										<?php else : ?>
											<span class="badge text-bg-light border"><?php esc_html_e( 'Available', 'email-campaign-csv-manager' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<div class="d-flex flex-wrap gap-2">
											<a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $template['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'email-campaign-csv-manager' ); ?></a>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<input type="hidden" name="action" value="eccm_select_template" />
												<input type="hidden" name="eccm_template_id" value="<?php echo esc_attr( $template['id'] ); ?>" />
												<?php wp_nonce_field( 'eccm_select_template_action', 'eccm_select_template_nonce' ); ?>
												<button type="submit" class="btn btn-sm btn-outline-success" <?php disabled( $selected_id, $template['id'] ); ?>><?php esc_html_e( 'Use For Sending', 'email-campaign-csv-manager' ); ?></button>
											</form>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('Delete this template?');">
												<input type="hidden" name="action" value="eccm_delete_template" />
												<input type="hidden" name="eccm_template_id" value="<?php echo esc_attr( $template['id'] ); ?>" />
												<?php wp_nonce_field( 'eccm_delete_template_action', 'eccm_delete_template_nonce' ); ?>
												<button type="submit" class="btn btn-sm btn-outline-danger"><?php esc_html_e( 'Delete', 'email-campaign-csv-manager' ); ?></button>
											</form>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function eccm_render_template_editor_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-campaign-csv-manager' ) );
	}

	$template_ui = eccm_get_template_editor_state();
	$templates   = $template_ui['templates'];
	$selected_id = $template_ui['selected_template_id'];
	$editor_id   = $template_ui['editor_template_id'];
	$template    = $template_ui['template'];
	$notice      = eccm_get_admin_notice();
	?>
	<div class="wrap eccm-admin-wrap">
		<div class="eccm-hero eccm-editor-hero">
			<div>
				<h1><?php echo 'new' === $editor_id ? esc_html__( 'Add New Template', 'email-campaign-csv-manager' ) : esc_html__( 'Edit Template', 'email-campaign-csv-manager' ); ?></h1>
				<p><?php esc_html_e( 'Build and update email templates in a dedicated editor page.', 'email-campaign-csv-manager' ); ?></p>
			</div>
			<div class="eccm-hero-actions">
				<a class="btn btn-outline-secondary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-templates' ) ); ?>"><?php esc_html_e( 'Back To Templates', 'email-campaign-csv-manager' ); ?></a>
				<a class="btn btn-primary w-100" href="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=new' ) ); ?>"><?php esc_html_e( 'Create New Template', 'email-campaign-csv-manager' ); ?></a>
			</div>
		</div>

		<?php if ( ! empty( $notice['message'] ) ) : ?>
			<div class="alert alert-<?php echo esc_attr( $notice['type'] ); ?> mt-4" role="alert">
				<?php echo wp_kses_post( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="card shadow-sm border-0 mt-4 eccm-template-fullpage">
			<div class="card-body">
				<input type="hidden" name="action" value="eccm_save_settings" />
				<input type="hidden" name="eccm_template_id" value="<?php echo esc_attr( $template['id'] ); ?>" />
				<input type="hidden" name="eccm_selected_template_id" value="<?php echo esc_attr( $selected_id ); ?>" />
				<?php wp_nonce_field( 'eccm_save_settings_action', 'eccm_save_settings_nonce' ); ?>

				<div class="eccm-form-header">
					<div>
						<span class="eccm-section-kicker"><?php esc_html_e( 'Editor', 'email-campaign-csv-manager' ); ?></span>
						<h2 class="eccm-form-title"><?php esc_html_e( 'Build Your Email Template', 'email-campaign-csv-manager' ); ?></h2>
						<p class="eccm-form-intro"><?php esc_html_e( 'Use the full page to manage templates, set the subject line, and build the email content in the WordPress editor.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>

				<div class="eccm-template-toolbar">
					<div class="eccm-toolbar-card">
						<label for="eccm-template-picker" class="form-label"><?php esc_html_e( 'Open Template', 'email-campaign-csv-manager' ); ?></label>
						<select class="form-select" id="eccm-template-picker" onchange="window.location.href=this.value;">
							<?php foreach ( $templates as $library_template ) : ?>
								<option value="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $library_template['id'] ) ) ); ?>" <?php selected( $editor_id, $library_template['id'] ); ?>><?php echo esc_html( $library_template['name'] ); ?></option>
							<?php endforeach; ?>
							<option value="<?php echo esc_url( admin_url( 'admin.php?page=eccm-template-editor&template_id=new' ) ); ?>" <?php selected( $editor_id, 'new' ); ?>><?php esc_html_e( 'Create New Template', 'email-campaign-csv-manager' ); ?></option>
						</select>
					</div>

					<div class="eccm-toolbar-card">
						<label for="eccm_template_name" class="form-label"><?php esc_html_e( 'Template Name', 'email-campaign-csv-manager' ); ?></label>
						<input type="text" class="form-control" id="eccm_template_name" name="eccm_template_name" value="<?php echo esc_attr( $template['name'] ); ?>" required />
					</div>

					<div class="eccm-toolbar-card eccm-toolbar-card-wide">
						<label for="eccm_email_subject" class="form-label"><?php esc_html_e( 'Email Subject', 'email-campaign-csv-manager' ); ?></label>
						<input type="text" class="form-control" id="eccm_email_subject" name="eccm_email_subject" value="<?php echo esc_attr( $template['subject'] ); ?>" required />
					</div>
				</div>

				<div class="eccm-template-meta">
					<div class="eccm-template-help">
						<h3 class="h6"><?php esc_html_e( 'Placeholders', 'email-campaign-csv-manager' ); ?></h3>
						<p class="small text-muted mb-2"><?php esc_html_e( 'Use these anywhere in the subject or editor body:', 'email-campaign-csv-manager' ); ?></p>
						<div class="d-flex flex-wrap gap-2">
							<span class="badge text-bg-light border">{name}</span>
							<span class="badge text-bg-light border">{email}</span>
							<span class="badge text-bg-light border">{company}</span>
						</div>
					</div>

					<div class="eccm-template-help">
						<p class="small text-muted mt-0 mb-2"><?php esc_html_e( 'Selected for batch sending', 'email-campaign-csv-manager' ); ?></p>
						<div class="fw-semibold"><?php echo isset( $templates[ $selected_id ] ) ? esc_html( $templates[ $selected_id ]['name'] ) : esc_html__( 'None selected', 'email-campaign-csv-manager' ); ?></div>
						<p class="small text-muted mt-3 mb-0"><?php esc_html_e( 'Tracking pixel is appended automatically when sending.', 'email-campaign-csv-manager' ); ?></p>
					</div>
				</div>

				<div class="mt-4">
					<label class="form-label eccm-editor-label"><?php esc_html_e( 'Email Content', 'email-campaign-csv-manager' ); ?></label>
					<div class="eccm-editor-shell">
						<?php
						wp_editor(
							$template['message'],
							'eccm_email_message',
							array(
								'textarea_name' => 'eccm_email_message',
								'media_buttons' => true,
								'textarea_rows' => 24,
								'teeny'         => false,
								'quicktags'     => true,
								'editor_css'    => '<style>body#tinymce.wp-editor{font-family:Arial,Helvetica,sans-serif;padding:24px;background:#f7f9fc;}</style>',
							)
						);
						?>
					</div>
				</div>

				<div class="d-flex flex-wrap gap-2 mt-4">
					<button type="submit" class="btn btn-primary"><?php esc_html_e( 'Save Template', 'email-campaign-csv-manager' ); ?></button>
				</div>
			</div>
		</form>
	</div>
	<?php
}
