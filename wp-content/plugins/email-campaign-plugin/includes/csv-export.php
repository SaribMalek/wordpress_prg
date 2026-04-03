<?php
/**
 * CSV export handlers.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_eccm_export_all', 'eccm_handle_export_all' );
add_action( 'admin_post_eccm_export_report', 'eccm_handle_export_report' );
add_action( 'admin_post_eccm_download_sample_csv', 'eccm_handle_download_sample_csv' );
add_action( 'admin_post_eccm_save_settings', 'eccm_handle_save_settings' );
add_action( 'admin_post_eccm_save_general_settings', 'eccm_handle_save_general_settings' );
add_action( 'admin_post_eccm_delete_template', 'eccm_handle_delete_template' );
add_action( 'admin_post_eccm_select_template', 'eccm_handle_select_template' );

function eccm_handle_export_all() {
	eccm_validate_admin_post_request( 'eccm_export_all_action', 'eccm_export_all_nonce' );

	$headers = array( 'id', 'name', 'email', 'company', 'email_sent_flag', 'email_opened_flag', 'created_at' );
	$rows    = eccm_get_export_rows();

	eccm_stream_csv( 'email-campaign-export.csv', $headers, $rows );
}

function eccm_handle_export_report() {
	eccm_validate_admin_post_request( 'eccm_export_report_action', 'eccm_export_report_nonce' );

	$headers = array( 'email', 'sent_status', 'open_status', 'sent_time', 'open_time' );
	$rows    = eccm_get_export_rows(
		array(
			'email',
			'email_sent_flag',
			'email_opened_flag',
			'sent_time',
			'open_time',
		)
	);

	$formatted_rows = array();
	foreach ( $rows as $row ) {
		$formatted_rows[] = array(
			$row['email'],
			$row['email_sent_flag'] ? 'Sent' : 'Pending',
			$row['email_opened_flag'] ? 'Opened' : 'Not Opened',
			$row['sent_time'],
			$row['open_time'],
		);
	}

	eccm_stream_csv( 'email-campaign-open-report.csv', $headers, $formatted_rows );
}

function eccm_handle_download_sample_csv() {
	eccm_validate_admin_post_request( 'eccm_download_sample_csv_action', 'eccm_download_sample_csv_nonce' );

	$headers = array( 'name', 'email', 'company', 'status' );
	$rows    = array(
		array( 'John Doe', 'john@example.com', 'Acme Inc', 'pending' ),
		array( 'Jane Smith', 'jane@example.com', 'Beta Solutions', 'sent' ),
		array( 'Alex Brown', 'alex@example.com', 'Creative Labs', 'opened' ),
	);

	eccm_stream_csv( 'email-campaign-sample.csv', $headers, $rows );
}

function eccm_handle_save_settings() {
	eccm_validate_admin_post_request( 'eccm_save_settings_action', 'eccm_save_settings_nonce' );

	$template_name = isset( $_POST['eccm_template_name'] ) ? sanitize_text_field( wp_unslash( $_POST['eccm_template_name'] ) ) : '';
	$subject       = isset( $_POST['eccm_email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['eccm_email_subject'] ) ) : '';
	$message       = isset( $_POST['eccm_email_message'] ) ? eccm_sanitize_email_html( wp_unslash( $_POST['eccm_email_message'] ) ) : '';
	$template_id   = isset( $_POST['eccm_template_id'] ) ? sanitize_key( wp_unslash( $_POST['eccm_template_id'] ) ) : '';
	$selected_id   = isset( $_POST['eccm_selected_template_id'] ) ? sanitize_key( wp_unslash( $_POST['eccm_selected_template_id'] ) ) : '';
	$message       = eccm_upgrade_legacy_cta_markup( $message );

	if ( '' === $template_name || '' === $subject || '' === $message ) {
		eccm_set_admin_notice( 'danger', __( 'Template name, subject, and message are required.', 'email-campaign-csv-manager' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $template_id ? $template_id : 'new' ) ) );
		exit;
	}

	$result = eccm_save_email_template(
		array(
			'id'      => $template_id,
			'name'    => $template_name,
			'subject' => $subject,
			'message' => $message,
		)
	);

	if ( is_wp_error( $result ) ) {
		eccm_set_admin_notice( 'danger', $result->get_error_message() );
		wp_safe_redirect( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $template_id ? $template_id : 'new' ) ) );
		exit;
	}

	$template_id = $result['id'];
	$templates   = eccm_get_email_templates();

	if ( '' === $selected_id || ! isset( $templates[ $selected_id ] ) ) {
		$selected_id = $template_id;
	}
	eccm_set_selected_template_id( $selected_id );

	eccm_set_admin_notice( 'success', __( 'Email template saved successfully.', 'email-campaign-csv-manager' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $template_id ) ) );
	exit;
}

function eccm_handle_save_general_settings() {
	eccm_validate_admin_post_request( 'eccm_save_general_settings_action', 'eccm_save_general_settings_nonce' );

	$previous_settings  = eccm_get_settings();
	$defaults          = eccm_get_default_settings();
	$submitted         = isset( $_POST['eccm_settings'] ) && is_array( $_POST['eccm_settings'] ) ? wp_unslash( $_POST['eccm_settings'] ) : array();
	$selected_id       = isset( $_POST['eccm_selected_template_id'] ) ? sanitize_key( wp_unslash( $_POST['eccm_selected_template_id'] ) ) : '';
	$templates         = eccm_get_email_templates();
	$allowed_preview   = array( 'desktop', 'tablet', 'mobile' );
	$sanitized         = $defaults;

	$sanitized['batch_limit']      = isset( $submitted['batch_limit'] ) ? max( 1, min( 500, absint( $submitted['batch_limit'] ) ) ) : (int) $defaults['batch_limit'];
	$sanitized['batch_pause_ms']   = isset( $submitted['batch_pause_ms'] ) ? max( 0, min( 10000, absint( $submitted['batch_pause_ms'] ) ) ) : (int) $defaults['batch_pause_ms'];
	$sanitized['default_preview']  = ( isset( $submitted['default_preview'] ) && in_array( $submitted['default_preview'], $allowed_preview, true ) ) ? $submitted['default_preview'] : $defaults['default_preview'];
	$sanitized['standard_subject'] = isset( $submitted['standard_subject'] ) ? sanitize_text_field( $submitted['standard_subject'] ) : $defaults['standard_subject'];
	$sanitized['smtp_host']        = isset( $submitted['smtp_host'] ) ? sanitize_text_field( $submitted['smtp_host'] ) : $defaults['smtp_host'];
	$sanitized['smtp_port']        = isset( $submitted['smtp_port'] ) ? max( 1, min( 65535, absint( $submitted['smtp_port'] ) ) ) : (int) $defaults['smtp_port'];
	$sanitized['smtp_user']        = isset( $submitted['smtp_user'] ) ? sanitize_text_field( $submitted['smtp_user'] ) : $defaults['smtp_user'];
	$sanitized['smtp_pass']        = isset( $submitted['smtp_pass'] ) ? sanitize_text_field( $submitted['smtp_pass'] ) : $defaults['smtp_pass'];
	$sanitized['smtp_from']        = isset( $submitted['smtp_from'] ) ? sanitize_email( $submitted['smtp_from'] ) : $defaults['smtp_from'];
	$sanitized['smtp_from_name']   = isset( $submitted['smtp_from_name'] ) ? sanitize_text_field( $submitted['smtp_from_name'] ) : $defaults['smtp_from_name'];
	$sanitized['smtp_reply_to']    = isset( $submitted['smtp_reply_to'] ) ? sanitize_email( $submitted['smtp_reply_to'] ) : $defaults['smtp_reply_to'];

	$submitted_encryption = isset( $submitted['smtp_encryption'] ) ? sanitize_key( $submitted['smtp_encryption'] ) : '';
	$sanitized['smtp_use_ssl'] = ( 'ssl' === $submitted_encryption );
	$sanitized['smtp_use_tls'] = ( 'tls' === $submitted_encryption );

	$url_fields = array(
		'meeting_url',
		'goodfirms_url',
		'upwork_url',
		'clutch_url',
		'facebook_url',
		'instagram_url',
		'linkedin_url',
		'whatsapp_url',
		'portfolio_url',
		'brochure_url',
		'website_url',
		'unsubscribe_url',
	);

	foreach ( $url_fields as $field ) {
		$value = isset( $submitted[ $field ] ) ? (string) $submitted[ $field ] : (string) $defaults[ $field ];

		if ( 'unsubscribe_url' === $field ) {
			$placeholder_token = '__ECCM_RECORD_ID__';
			$value             = str_replace( '{id}', $placeholder_token, $value );
			$value             = esc_url_raw( $value );
			$value             = str_replace( $placeholder_token, '{id}', $value );
		} else {
			$value = esc_url_raw( $value );
		}

		$sanitized[ $field ] = $value;
	}

	update_option( ECCM_OPTION_SETTINGS, $sanitized );
	eccm_sync_default_templates_with_settings( $previous_settings, $sanitized );

	if ( ! empty( $selected_id ) && isset( $templates[ $selected_id ] ) ) {
		eccm_set_selected_template_id( $selected_id );
	}

	eccm_maybe_upgrade_templates();
	eccm_set_admin_notice( 'success', __( 'Settings saved successfully.', 'email-campaign-csv-manager' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=eccm-settings' ) );
	exit;
}

function eccm_handle_delete_template() {
	eccm_validate_admin_post_request( 'eccm_delete_template_action', 'eccm_delete_template_nonce' );

	$template_id = isset( $_POST['eccm_template_id'] ) ? sanitize_key( wp_unslash( $_POST['eccm_template_id'] ) ) : '';

	if ( ! eccm_delete_email_template( $template_id ) ) {
		eccm_set_admin_notice( 'danger', __( 'Template not found.', 'email-campaign-csv-manager' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=eccm-templates' ) );
		exit;
	}

	eccm_set_admin_notice( 'success', __( 'Template deleted successfully.', 'email-campaign-csv-manager' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=eccm-templates' ) );
	exit;
}

function eccm_handle_select_template() {
	eccm_validate_admin_post_request( 'eccm_select_template_action', 'eccm_select_template_nonce' );

	$template_id = isset( $_POST['eccm_template_id'] ) ? sanitize_key( wp_unslash( $_POST['eccm_template_id'] ) ) : '';

	if ( ! eccm_set_selected_template_id( $template_id ) ) {
		eccm_set_admin_notice( 'danger', __( 'Template not found.', 'email-campaign-csv-manager' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=eccm-templates' ) );
		exit;
	}

	eccm_set_admin_notice( 'success', __( 'Template selected for sending.', 'email-campaign-csv-manager' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=eccm-templates' ) );
	exit;
}

function eccm_validate_admin_post_request( $action, $field ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to export campaign data.', 'email-campaign-csv-manager' ) );
	}

	check_admin_referer( $action, $field );
}

function eccm_get_export_rows( $columns = array( 'id', 'name', 'email', 'company', 'email_sent_flag', 'email_opened_flag', 'created_at' ) ) {
	global $wpdb;

	$table_name   = eccm_get_table_name();
	$allowed_cols = array( 'id', 'name', 'email', 'company', 'email_sent_flag', 'email_opened_flag', 'sent_time', 'open_time', 'created_at' );
	$columns      = array_values( array_intersect( $columns, $allowed_cols ) );

	if ( empty( $columns ) ) {
		return array();
	}

	$select_sql = implode( ', ', $columns );

	return $wpdb->get_results( "SELECT {$select_sql} FROM {$table_name} ORDER BY id DESC", ARRAY_A );
}

function eccm_stream_csv( $filename, $headers, $rows ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $filename ) . '"' );

	$output = fopen( 'php://output', 'w' );
	if ( false === $output ) {
		exit;
	}

	fputcsv( $output, $headers );

	foreach ( $rows as $row ) {
		fputcsv( $output, $row );
	}

	fclose( $output );
	exit;
}
