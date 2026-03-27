<?php
/**
 * AJAX handlers.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_eccm_send_email_batch', 'eccm_ajax_send_email_batch' );
add_action( 'wp_ajax_eccm_send_selected_emails', 'eccm_ajax_send_selected_emails' );
add_action( 'wp_ajax_eccm_upload_attachments', 'eccm_ajax_upload_attachments' );
add_action( 'wp_ajax_eccm_send_single_email', 'eccm_ajax_send_single_email' );
add_action( 'wp_ajax_eccm_verify_campaign_record', 'eccm_ajax_verify_campaign_record' );
add_action( 'wp_ajax_eccm_verify_campaign_records', 'eccm_ajax_verify_campaign_records' );
add_action( 'wp_ajax_eccm_save_campaign_record', 'eccm_ajax_save_campaign_record' );
add_action( 'wp_ajax_eccm_delete_campaign_record', 'eccm_ajax_delete_campaign_record' );
add_action( 'wp_ajax_eccm_bulk_delete_campaign_records', 'eccm_ajax_bulk_delete_campaign_records' );
add_action( 'wp_ajax_eccm_get_campaign_records', 'eccm_ajax_get_campaign_records' );
add_action( 'wp_ajax_eccm_get_log_records', 'eccm_ajax_get_log_records' );
add_action( 'wp_ajax_eccm_start_csv_import', 'eccm_ajax_start_csv_import' );
add_action( 'wp_ajax_eccm_process_csv_import_chunk', 'eccm_ajax_process_csv_import_chunk' );

function eccm_get_send_batch_guard_key( $user_id ) {
	return 'eccm_send_batch_guard_' . absint( $user_id );
}

function eccm_is_send_batch_guard_active( $user_id ) {
	$last_batch_time = (int) get_transient( eccm_get_send_batch_guard_key( $user_id ) );

	if ( $last_batch_time <= 0 ) {
		return false;
	}

	return ( time() - $last_batch_time ) < 3;
}

function eccm_set_send_batch_guard( $user_id ) {
	set_transient( eccm_get_send_batch_guard_key( $user_id ), time(), 10 );
}

function eccm_ajax_send_email_batch() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to send campaign emails.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$user_id = get_current_user_id();
	if ( $user_id > 0 && eccm_is_send_batch_guard_active( $user_id ) ) {
		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: %d: batch limit */
					__( 'One click sends only %d emails at a time. Please wait a moment, then click Send Emails again for the next batch.', 'email-campaign-csv-manager' ),
					eccm_get_batch_limit()
				),
			),
			429
		);
	}

	$template_id      = isset( $_POST['template_id'] ) ? sanitize_key( wp_unslash( $_POST['template_id'] ) ) : '';
	$attachment_token = isset( $_POST['attachment_token'] ) ? sanitize_key( wp_unslash( $_POST['attachment_token'] ) ) : '';
	$result           = eccm_send_email_batch( eccm_get_batch_limit(), $template_id, $attachment_token );

	if ( $user_id > 0 ) {
		eccm_set_send_batch_guard( $user_id );
	}

	wp_send_json_success(
		array(
			'message'   => __( 'Batch processed successfully.', 'email-campaign-csv-manager' ),
			'processed' => $result['processed'],
			'sent'      => $result['sent'],
			'failed'    => $result['failed'],
			'remaining' => $result['remaining'],
			'attachmentToken' => $attachment_token,
			'updates'   => $result['updates'],
			'stats'     => $result['stats'],
		)
	);
}

function eccm_ajax_send_selected_emails() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to send campaign emails.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_ids       = isset( $_POST['record_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['record_ids'] ) ) : array();
	$template_id      = isset( $_POST['template_id'] ) ? sanitize_key( wp_unslash( $_POST['template_id'] ) ) : '';
	$attachment_token = isset( $_POST['attachment_token'] ) ? sanitize_key( wp_unslash( $_POST['attachment_token'] ) ) : '';
	$result           = eccm_send_selected_emails_batch( $record_ids, $template_id, $attachment_token );

	wp_send_json_success(
		array(
			'message'   => __( 'Selected processed successfully.', 'email-campaign-csv-manager' ),
			'processed' => $result['processed'],
			'sent'      => $result['sent'],
			'failed'    => $result['failed'],
			'errors'    => isset( $result['errors'] ) ? $result['errors'] : array(),
			'attachmentToken' => $attachment_token,
			'updates'   => $result['updates'],
			'stats'     => $result['stats'],
		)
	);
}

function eccm_ajax_upload_attachments() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to upload attachments.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	if ( empty( $_FILES['attachments'] ) ) {
		$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
		if ( $content_length > 0 ) {
			wp_send_json_error(
				array(
					'message' => __( 'The selected attachment is too large for the current server upload limit.', 'email-campaign-csv-manager' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'token' => '',
				'files' => array(),
			)
		);
	}

	$result = eccm_store_batch_attachments( $_FILES['attachments'] );

	if ( empty( $result['token'] ) && ! empty( $_FILES['attachments']['name'] ) ) {
		wp_send_json_error(
			array(
				'message' => ! empty( $result['errors'] ) ? implode( ' ', $result['errors'] ) : __( 'No valid attachment files were uploaded.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'token' => $result['token'],
			'files' => wp_list_pluck( $result['files'], 'name' ),
			'errors' => $result['errors'],
		)
	);
}

function eccm_ajax_send_single_email() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to send campaign emails.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_id        = isset( $_POST['record_id'] ) ? absint( wp_unslash( $_POST['record_id'] ) ) : 0;
	$template_id      = isset( $_POST['template_id'] ) ? sanitize_key( wp_unslash( $_POST['template_id'] ) ) : '';
	$attachment_token = isset( $_POST['attachment_token'] ) ? sanitize_key( wp_unslash( $_POST['attachment_token'] ) ) : '';
	$result           = eccm_send_single_email( $record_id, $template_id, $attachment_token );

	if ( empty( $result['sent'] ) ) {
		wp_send_json_error(
			array(
				'message' => $result['message'],
				'stats'   => $result['stats'],
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'message' => $result['message'],
			'update'  => $result['update'],
			'stats'   => $result['stats'],
		)
	);
}

function eccm_ajax_verify_campaign_record() {
	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_id = isset( $_POST['record_id'] ) ? absint( wp_unslash( $_POST['record_id'] ) ) : 0;
	$record    = eccm_get_campaign_record( $record_id );

	if ( empty( $record ) || empty( $record->email ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Record not found for email verification.', 'email-campaign-csv-manager' ),
			),
			404
		);
	}

	$validation      = eccm_validate_record_email( $record );
	$refreshed_record = eccm_get_campaign_record( $record_id );
	$selected_id     = eccm_get_selected_template_id();
	$cells           = eccm_get_campaign_record_row_cells( $refreshed_record, false, true, $selected_id );

	wp_send_json_success(
		array(
			'message'    => ! empty( $validation['is_valid'] )
				? sprintf(
					__( 'Email verified: %1$s is valid. %2$s', 'email-campaign-csv-manager' ),
					$record->email,
					isset( $validation['reason'] ) ? $validation['reason'] : ''
				)
				: sprintf(
					__( 'Email verified: %1$s is invalid. %2$s', 'email-campaign-csv-manager' ),
					$record->email,
					isset( $validation['reason'] ) ? $validation['reason'] : ''
				),
			'is_valid'   => ! empty( $validation['is_valid'] ),
			'status'     => isset( $validation['status'] ) ? $validation['status'] : '',
			'reason'     => isset( $validation['reason'] ) ? $validation['reason'] : '',
			'update'     => array(
				'id'          => (int) $refreshed_record->id,
				'sent_status' => $cells['sent_status'],
				'sent_time'   => $cells['sent_time'],
				'actions'     => $cells['actions'],
			),
			'stats'      => eccm_get_campaign_stats(),
		)
	);
}

function eccm_ajax_verify_campaign_records() {
	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_ids   = isset( $_POST['record_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['record_ids'] ) ) : array();
	$selected_id  = eccm_get_selected_template_id();
	$processed    = 0;
	$valid_count  = 0;
	$invalid_count = 0;
	$updates      = array();

	foreach ( $record_ids as $record_id ) {
		if ( $record_id <= 0 ) {
			continue;
		}

		$record = eccm_get_campaign_record( $record_id );
		if ( empty( $record ) || empty( $record->email ) ) {
			continue;
		}

		$validation = eccm_validate_record_email( $record );
		$processed++;

		if ( ! empty( $validation['is_valid'] ) ) {
			$valid_count++;
		} else {
			$invalid_count++;
		}

		$refreshed_record = eccm_get_campaign_record( $record_id );
		$cells            = eccm_get_campaign_record_row_cells( $refreshed_record, false, true, $selected_id );
		$updates[]        = array(
			'id'          => (int) $refreshed_record->id,
			'sent_status' => $cells['sent_status'],
			'sent_time'   => $cells['sent_time'],
			'actions'     => $cells['actions'],
		);
	}

	if ( 0 === $processed ) {
		wp_send_json_error(
			array(
				'message' => __( 'No valid records were selected for verification.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'message'       => sprintf(
				__( 'Verification completed. Checked %1$d emails: %2$d valid, %3$d invalid.', 'email-campaign-csv-manager' ),
				$processed,
				$valid_count,
				$invalid_count
			),
			'processed'     => $processed,
			'valid'         => $valid_count,
			'invalid'       => $invalid_count,
			'updates'       => $updates,
			'stats'         => eccm_get_campaign_stats(),
		)
	);
}

function eccm_ajax_save_campaign_record() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to manage campaign records.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_id = isset( $_POST['record_id'] ) ? absint( wp_unslash( $_POST['record_id'] ) ) : 0;
	$result    = eccm_save_campaign_record(
		array(
			'name'    => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '',
			'email'   => isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '',
			'company' => isset( $_POST['company'] ) ? wp_unslash( $_POST['company'] ) : '',
		),
		$record_id
	);

	if ( is_wp_error( $result ) ) {
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'message' => $record_id > 0 ? __( 'Record updated successfully.', 'email-campaign-csv-manager' ) : __( 'Record added successfully.', 'email-campaign-csv-manager' ),
			'id'      => (int) $result,
		)
	);
}

function eccm_ajax_delete_campaign_record() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to manage campaign records.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_id = isset( $_POST['record_id'] ) ? absint( wp_unslash( $_POST['record_id'] ) ) : 0;

	if ( $record_id <= 0 || ! eccm_delete_campaign_record( $record_id ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Unable to delete this record right now.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'message' => __( 'Record deleted successfully.', 'email-campaign-csv-manager' ),
			'id'      => $record_id,
		)
	);
}

function eccm_ajax_bulk_delete_campaign_records() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to manage campaign records.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$record_ids = isset( $_POST['record_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['record_ids'] ) ) : array();
	$deleted    = eccm_delete_campaign_records( $record_ids );

	if ( $deleted <= 0 ) {
		wp_send_json_error(
			array(
				'message' => __( 'Unable to delete the selected records right now.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: %d: deleted record count */
				__( '%d records deleted successfully.', 'email-campaign-csv-manager' ),
				$deleted
			),
			'deleted' => $deleted,
		)
	);
}

function eccm_ajax_get_campaign_records() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json(
			array(
				'draw'            => 0,
				'recordsTotal'    => 0,
				'recordsFiltered' => 0,
				'data'            => array(),
				'error'           => __( 'You do not have permission to view campaign records.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$draw          = isset( $_POST['draw'] ) ? absint( wp_unslash( $_POST['draw'] ) ) : 0;
	$start         = isset( $_POST['start'] ) ? absint( wp_unslash( $_POST['start'] ) ) : 0;
	$length        = isset( $_POST['length'] ) ? absint( wp_unslash( $_POST['length'] ) ) : 10;
	$search_value  = isset( $_POST['search']['value'] ) ? sanitize_text_field( wp_unslash( $_POST['search']['value'] ) ) : '';
	$order_column  = isset( $_POST['order'][0]['column'] ) ? absint( wp_unslash( $_POST['order'][0]['column'] ) ) : 1;
	$order_dir     = isset( $_POST['order'][0]['dir'] ) ? sanitize_key( wp_unslash( $_POST['order'][0]['dir'] ) ) : 'desc';
	$column_map    = array(
		1 => 'id',
		2 => 'name',
		3 => 'email',
		4 => 'company',
		5 => 'email_sent_flag',
		6 => 'email_opened_flag',
		7 => 'sent_time',
		8 => 'open_time',
		9 => 'created_at',
	);
	$order_by      = isset( $column_map[ $order_column ] ) ? $column_map[ $order_column ] : 'created_at';
	$result        = eccm_get_campaign_records_page(
		array(
			'start'    => $start,
			'length'   => $length,
			'search'   => $search_value,
			'order_by' => $order_by,
			'order'    => $order_dir,
		)
	);
	$selected_id   = eccm_get_selected_template_id();
	$data          = array();

	foreach ( $result['records'] as $record ) {
		$cells   = eccm_get_campaign_record_row_cells( $record, false, true, $selected_id );
		$data[] = array(
			'DT_RowId'       => 'eccm-record-' . (int) $record->id,
			'select'         => $cells['select'],
			'id'             => $cells['id'],
			'name'           => $cells['name'],
			'email'          => $cells['email'],
			'company'        => $cells['company'],
			'sent_status'    => $cells['sent_status'],
			'opened_status'  => $cells['opened_status'],
			'sent_time'      => $cells['sent_time'],
			'open_time'      => $cells['open_time'],
			'created_at'     => $cells['created_at'],
			'actions'        => $cells['actions'],
		);
	}

	wp_send_json(
		array(
			'draw'            => $draw,
			'recordsTotal'    => (int) $result['total'],
			'recordsFiltered' => (int) $result['filtered'],
			'data'            => $data,
		)
	);
}

function eccm_ajax_get_log_records() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json(
			array(
				'draw'            => 0,
				'recordsTotal'    => 0,
				'recordsFiltered' => 0,
				'data'            => array(),
				'error'           => __( 'You do not have permission to view campaign records.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_send_emails', 'nonce' );

	$draw          = isset( $_POST['draw'] ) ? absint( wp_unslash( $_POST['draw'] ) ) : 0;
	$start         = isset( $_POST['start'] ) ? absint( wp_unslash( $_POST['start'] ) ) : 0;
	$length        = isset( $_POST['length'] ) ? absint( wp_unslash( $_POST['length'] ) ) : 10;
	$search_value  = isset( $_POST['search']['value'] ) ? sanitize_text_field( wp_unslash( $_POST['search']['value'] ) ) : '';
	$order_column  = isset( $_POST['order'][0]['column'] ) ? absint( wp_unslash( $_POST['order'][0]['column'] ) ) : 0;
	$order_dir     = isset( $_POST['order'][0]['dir'] ) ? sanitize_key( wp_unslash( $_POST['order'][0]['dir'] ) ) : 'desc';
	// Logs table column map: id, name, email, company, sent_status, opened_status, sent_time, open_time, opened_ip, created_at
	$column_map    = array(
		0 => 'id',
		1 => 'name',
		2 => 'email',
		3 => 'company',
		4 => 'email_sent_flag',
		5 => 'email_opened_flag',
		6 => 'sent_time',
		7 => 'open_time',
		8 => 'created_at',
	);
	$order_by  = isset( $column_map[ $order_column ] ) ? $column_map[ $order_column ] : 'id';
	$result    = eccm_get_campaign_records_page(
		array(
			'start'    => $start,
			'length'   => $length,
			'search'   => $search_value,
			'order_by' => $order_by,
			'order'    => $order_dir,
		)
	);
	$data = array();

	foreach ( $result['records'] as $record ) {
		$cells   = eccm_get_campaign_record_row_cells( $record, true, false, '' );
		$data[] = array(
			'DT_RowId'       => 'eccm-log-' . (int) $record->id,
			'id'             => $cells['id'],
			'name'           => $cells['name'],
			'email'          => $cells['email'],
			'company'        => $cells['company'],
			'sent_status'    => $cells['sent_status'],
			'opened_status'  => $cells['opened_status'],
			'sent_time'      => $cells['sent_time'],
			'open_time'      => $cells['open_time'],
			'ip'             => $cells['ip'],
			'created_at'     => $cells['created_at'],
		);
	}

	wp_send_json(
		array(
			'draw'            => $draw,
			'recordsTotal'    => (int) $result['total'],
			'recordsFiltered' => (int) $result['filtered'],
			'data'            => $data,
		)
	);
}

function eccm_ajax_start_csv_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to import campaign data.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_import_csv_action', 'nonce' );

	if ( empty( $_FILES['eccm_csv_file'] ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please choose a CSV file to import.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	$session = eccm_create_csv_import_session( $_FILES['eccm_csv_file'] );

	if ( is_wp_error( $session ) ) {
		wp_send_json_error(
			array(
				'message' => $session->get_error_message(),
			),
			400
		);
	}

	wp_send_json_success(
		array(
			'token'      => $session['token'],
			'fileName'   => $session['file_name'],
			'chunkSize'  => $session['chunk_size'],
			'message'    => sprintf(
				/* translators: %s: file name */
				__( 'CSV uploaded successfully. Starting import for %s...', 'email-campaign-csv-manager' ),
				$session['file_name']
			),
		)
	);
}

function eccm_ajax_process_csv_import_chunk() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'You do not have permission to import campaign data.', 'email-campaign-csv-manager' ),
			),
			403
		);
	}

	check_ajax_referer( 'eccm_import_csv_action', 'nonce' );

	$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';

	if ( '' === $token ) {
		wp_send_json_error(
			array(
				'message' => __( 'The import session is missing. Please upload the CSV again.', 'email-campaign-csv-manager' ),
			),
			400
		);
	}

	$result = eccm_process_csv_import_chunk( $token );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
			),
			400
		);
	}

	$results = isset( $result['results'] ) ? $result['results'] : array();

	wp_send_json_success(
		array(
			'complete'       => ! empty( $result['complete'] ),
			'progress'       => isset( $result['progress'] ) ? (int) $result['progress'] : 0,
			'processedChunk' => isset( $result['processedChunk'] ) ? (int) $result['processedChunk'] : 0,
			'imported'       => isset( $results['imported'] ) ? (int) $results['imported'] : 0,
			'duplicates'     => isset( $results['duplicates'] ) ? (int) $results['duplicates'] : 0,
			'invalid'        => isset( $results['invalid'] ) ? (int) $results['invalid'] : 0,
			'processed'      => isset( $results['processed'] ) ? (int) $results['processed'] : 0,
			'stats'          => isset( $result['stats'] ) ? $result['stats'] : eccm_get_campaign_stats(),
		)
	);
}
