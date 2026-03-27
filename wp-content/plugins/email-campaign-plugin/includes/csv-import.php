<?php
/**
 * CSV import handlers.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'eccm_handle_csv_import' );

function eccm_prepare_csv_import_runtime() {
	wp_raise_memory_limit( 'admin' );

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
}

function eccm_get_csv_import_chunk_size() {
	$chunk_size = (int) apply_filters( 'eccm_csv_import_chunk_size', 50 );

	return $chunk_size > 0 ? $chunk_size : 50;
}

function eccm_get_csv_import_transient_key( $token ) {
	return 'eccm_csv_import_' . sanitize_key( $token );
}

function eccm_cleanup_csv_import_session( $token ) {
	$key   = eccm_get_csv_import_transient_key( $token );
	$state = get_transient( $key );

	if ( ! empty( $state['path'] ) && is_string( $state['path'] ) && file_exists( $state['path'] ) ) {
		@unlink( $state['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	delete_transient( $key );
}

function eccm_validate_csv_import_header( $header ) {
	if ( empty( $header ) || ! is_array( $header ) ) {
		return new WP_Error( 'invalid_header', __( 'The CSV file is empty or invalid.', 'email-campaign-csv-manager' ) );
	}

	$mapped_header = array_map(
		static function ( $column ) {
			return strtolower( trim( (string) $column ) );
		},
		$header
	);

	foreach ( array( 'name', 'email', 'company', 'status' ) as $required_column ) {
		if ( ! in_array( $required_column, $mapped_header, true ) ) {
			return new WP_Error(
				'missing_column',
				sprintf(
					/* translators: %s: column name */
					__( 'Missing required column: %s', 'email-campaign-csv-manager' ),
					$required_column
				)
			);
		}
	}

	return array_flip( $mapped_header );
}

function eccm_process_csv_import_row( $row, $indexes, &$results, &$domain_cache = array() ) {
	if ( empty( array_filter( $row ) ) ) {
		return false;
	}

	$name    = sanitize_text_field( $row[ $indexes['name'] ] ?? '' );
	$email   = (string) ( $row[ $indexes['email'] ] ?? '' );
	$company = sanitize_text_field( $row[ $indexes['company'] ] ?? '' );
	$status  = sanitize_text_field( $row[ $indexes['status'] ] ?? '' );

	$validation = eccm_validate_import_email_address( $email );
	if ( empty( $validation['is_valid'] ) ) {
		++$results['invalid'];
		++$results['processed'];
		return true;
	}

	$email             = $validation['normalized_email'];
	$normalized_status = strtolower( trim( $status ) );
	$sent_flag         = in_array( $normalized_status, array( 'sent', 'opened', 'open', 'read', 'delivered', '1', 'yes' ), true ) ? 1 : 0;
	$opened_flag       = in_array( $normalized_status, array( 'opened', 'open', 'read' ), true ) ? 1 : 0;
	$timestamp         = current_time( 'mysql' );
	$inserted          = eccm_insert_campaign_record(
		array(
			'name'                        => $name,
			'email'                       => $email,
			'company'                     => $company,
			'email_sent_flag'             => $sent_flag,
			'email_opened_flag'           => $opened_flag,
			'email_valid_flag'            => 1,
			'email_validation_status'     => $validation['status'],
			'email_validation_checked_at' => $timestamp,
			'sent_time'                   => $sent_flag ? $timestamp : null,
			'open_time'                   => $opened_flag ? $timestamp : null,
			'created_at'                  => $timestamp,
		)
	);

	if ( $inserted ) {
		++$results['imported'];
	} else {
		++$results['duplicates'];
	}

	++$results['processed'];

	return true;
}

function eccm_validate_import_email_address( $email ) {
	$normalized = eccm_normalize_email( $email );

	if ( ! eccm_is_valid_email_format( $normalized ) ) {
		return array(
			'is_valid'         => false,
			'status'           => 'invalid_format',
			'reason'           => 'Invalid email format',
			'normalized_email' => $normalized,
		);
	}

	// Import uses format-only validation so large CSV uploads do not stall on
	// repeated DNS/MX lookups. Full verification can still be run afterwards.
	return array(
		'is_valid'         => true,
		'status'           => 'valid_format',
		'reason'           => 'Format OK',
		'normalized_email' => $normalized,
	);
}

function eccm_create_csv_import_session( $file ) {
	eccm_prepare_csv_import_runtime();

	$upload_error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
	if ( UPLOAD_ERR_OK !== $upload_error ) {
		return new WP_Error( 'missing_file', __( 'Please choose a CSV file to import.', 'email-campaign-csv-manager' ) );
	}

	$tmp_name  = isset( $file['tmp_name'] ) ? $file['tmp_name'] : '';
	$file_name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';
	$extension = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

	if ( empty( $tmp_name ) || ! is_uploaded_file( $tmp_name ) ) {
		return new WP_Error( 'missing_file', __( 'Please choose a CSV file to import.', 'email-campaign-csv-manager' ) );
	}

	if ( 'csv' !== $extension ) {
		return new WP_Error( 'invalid_type', __( 'Only CSV files are allowed.', 'email-campaign-csv-manager' ) );
	}

	$safe_tmp = wp_tempnam( 'eccm_csv_' );
	if ( ! $safe_tmp || ! move_uploaded_file( $tmp_name, $safe_tmp ) ) {
		return new WP_Error( 'move_failed', __( 'Unable to read the uploaded CSV file.', 'email-campaign-csv-manager' ) );
	}

	$handle = fopen( $safe_tmp, 'r' );
	if ( false === $handle ) {
		@unlink( $safe_tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return new WP_Error( 'open_failed', __( 'Unable to read the uploaded CSV file.', 'email-campaign-csv-manager' ) );
	}

	$header  = fgetcsv( $handle );
	$indexes = eccm_validate_csv_import_header( $header );

	if ( is_wp_error( $indexes ) ) {
		fclose( $handle );
		@unlink( $safe_tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return $indexes;
	}

	$next_position = ftell( $handle );
	fclose( $handle );

	$total_bytes = filesize( $safe_tmp );
	if ( false === $total_bytes ) {
		$total_bytes = 0;
	}

	$token = wp_generate_password( 20, false, false );
	set_transient(
		eccm_get_csv_import_transient_key( $token ),
		array(
			'path'          => $safe_tmp,
			'file_name'     => $file_name,
			'indexes'       => $indexes,
			'next_position' => false !== $next_position ? (int) $next_position : 0,
			'total_bytes'   => (int) $total_bytes,
			'results'       => array(
				'imported'   => 0,
				'duplicates' => 0,
				'invalid'    => 0,
				'processed'  => 0,
			),
			'created_at'    => time(),
		),
		HOUR_IN_SECONDS
	);

	return array(
		'token'      => $token,
		'file_name'  => $file_name,
		'chunk_size' => eccm_get_csv_import_chunk_size(),
	);
}

function eccm_process_csv_import_chunk( $token ) {
	$key   = eccm_get_csv_import_transient_key( $token );
	$state = get_transient( $key );

	if ( empty( $state ) || ! is_array( $state ) || empty( $state['path'] ) || ! file_exists( $state['path'] ) ) {
		return new WP_Error( 'missing_session', __( 'The import session could not be found. Please upload the CSV again.', 'email-campaign-csv-manager' ) );
	}

	eccm_prepare_csv_import_runtime();

	$handle = fopen( $state['path'], 'r' );
	if ( false === $handle ) {
		eccm_cleanup_csv_import_session( $token );
		return new WP_Error( 'open_failed', __( 'Unable to continue reading the uploaded CSV file.', 'email-campaign-csv-manager' ) );
	}

	if ( ! empty( $state['next_position'] ) ) {
		fseek( $handle, (int) $state['next_position'] );
	}

	$results         = isset( $state['results'] ) && is_array( $state['results'] ) ? $state['results'] : array(
		'imported'   => 0,
		'duplicates' => 0,
		'invalid'    => 0,
		'processed'  => 0,
	);
	$indexes         = isset( $state['indexes'] ) && is_array( $state['indexes'] ) ? $state['indexes'] : array();
	$domain_cache    = array();
	$processed_chunk = 0;
	$chunk_size      = eccm_get_csv_import_chunk_size();

	while ( $processed_chunk < $chunk_size && ( $row = fgetcsv( $handle ) ) !== false ) {
		if ( ! eccm_process_csv_import_row( $row, $indexes, $results, $domain_cache ) ) {
			continue;
		}

		++$processed_chunk;
	}

	$next_position = ftell( $handle );
	$is_complete   = feof( $handle );
	fclose( $handle );

	$total_bytes = isset( $state['total_bytes'] ) ? (int) $state['total_bytes'] : 0;
	$progress    = $is_complete
		? 100
		: ( $total_bytes > 0 ? (int) min( 99, round( ( max( 0, (int) $next_position ) / $total_bytes ) * 100 ) ) : 0 );

	if ( $is_complete ) {
		eccm_cleanup_csv_import_session( $token );
	} else {
		$state['results']       = $results;
		$state['next_position'] = false !== $next_position ? (int) $next_position : (int) $state['next_position'];
		set_transient( $key, $state, HOUR_IN_SECONDS );
	}

	return array(
		'complete'       => $is_complete,
		'progress'       => $progress,
		'processedChunk' => $processed_chunk,
		'results'        => $results,
		'stats'          => eccm_get_campaign_stats(),
	);
}

function eccm_handle_csv_import() {
	if ( ! isset( $_POST['eccm_import_csv'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to import campaign data.', 'email-campaign-csv-manager' ) );
	}

	check_admin_referer( 'eccm_import_csv_action', 'eccm_import_csv_nonce' );
	$results = array(
		'imported'   => 0,
		'duplicates' => 0,
		'invalid'    => 0,
		'processed'  => 0,
	);
	$domain_cache = array();
	$session      = eccm_create_csv_import_session( $_FILES['eccm_csv_file'] ?? array() );

	if ( is_wp_error( $session ) ) {
		eccm_set_admin_notice( 'danger', $session->get_error_message() );
		eccm_redirect_to_dashboard();
	}

	$key   = eccm_get_csv_import_transient_key( $session['token'] );
	$state = get_transient( $key );

	if ( empty( $state['path'] ) || ! file_exists( $state['path'] ) ) {
		eccm_set_admin_notice( 'danger', __( 'The uploaded CSV file could not be prepared for import.', 'email-campaign-csv-manager' ) );
		eccm_redirect_to_dashboard();
	}

	$handle = fopen( $state['path'], 'r' );
	if ( false === $handle ) {
		eccm_cleanup_csv_import_session( $session['token'] );
		eccm_set_admin_notice( 'danger', __( 'Unable to read the uploaded CSV file.', 'email-campaign-csv-manager' ) );
		eccm_redirect_to_dashboard();
	}

	if ( ! empty( $state['next_position'] ) ) {
		fseek( $handle, (int) $state['next_position'] );
	}

	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		eccm_process_csv_import_row( $row, $state['indexes'], $results, $domain_cache );
	}

	fclose( $handle );
	eccm_cleanup_csv_import_session( $session['token'] );

	eccm_set_admin_notice(
		'success',
		sprintf(
			/* translators: 1: imported count, 2: duplicate count, 3: invalid count */
			__( 'Import completed. Added %1$d records, skipped %2$d duplicates, and rejected %3$d invalid emails.', 'email-campaign-csv-manager' ),
			(int) $results['imported'],
			(int) $results['duplicates'],
			(int) $results['invalid']
		)
	);

	eccm_redirect_to_dashboard();
}

function eccm_insert_campaign_record( $record ) {
	global $wpdb;

	$table_name = eccm_get_table_name();

	// Use INSERT IGNORE so duplicate emails are silently skipped in a single query.
	$sent_time_sql = null !== $record['sent_time'] ? $wpdb->prepare( '%s', $record['sent_time'] ) : 'NULL';
	$open_time_sql = null !== $record['open_time'] ? $wpdb->prepare( '%s', $record['open_time'] ) : 'NULL';

	$sql = $wpdb->prepare(
		"INSERT IGNORE INTO {$table_name} (name, email, company, email_sent_flag, email_opened_flag, email_valid_flag, email_validation_status, email_validation_checked_at, sent_time, open_time, ip_address, created_at) VALUES (%s, %s, %s, %d, %d, %d, %s, %s, {$sent_time_sql}, {$open_time_sql}, '', %s)", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$record['name'],
		$record['email'],
		$record['company'],
		(int) $record['email_sent_flag'],
		(int) $record['email_opened_flag'],
		(int) $record['email_valid_flag'],
		$record['email_validation_status'],
		$record['email_validation_checked_at'],
		$record['created_at']
	);

	$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	return $wpdb->rows_affected > 0;
}

function eccm_save_campaign_record( $record, $record_id = 0 ) {
	global $wpdb;

	$table_name = eccm_get_table_name();
	$record_id  = (int) $record_id;
	$validation = eccm_validate_email_address( isset( $record['email'] ) ? $record['email'] : '' );
	$email      = $validation['normalized_email'];

	if ( empty( $validation['is_valid'] ) ) {
		$message = __( 'Please enter a valid email address.', 'email-campaign-csv-manager' );
		if ( ! empty( $validation['reason'] ) ) {
			$message .= ' ' . $validation['reason'];
		}

		return new WP_Error( 'invalid_email', $message );
	}

	$existing_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$table_name} WHERE email = %s LIMIT 1",
			$email
		)
	);

	if ( $existing_id && (int) $existing_id !== $record_id ) {
		return new WP_Error( 'duplicate_email', __( 'This email already exists in campaign records.', 'email-campaign-csv-manager' ) );
	}

	$data = array(
		'name'                        => sanitize_text_field( $record['name'] ),
		'email'                       => $email,
		'company'                     => sanitize_text_field( $record['company'] ),
		'email_valid_flag'            => 1,
		'email_validation_status'     => $validation['status'],
		'email_validation_checked_at' => current_time( 'mysql' ),
	);

	if ( $record_id > 0 ) {
		$result = $wpdb->update(
			$table_name,
			$data,
			array( 'id' => $record_id ),
			array( '%s', '%s', '%s', '%d', '%s', '%s' ),
			array( '%d' )
		);

		if ( false === $result ) {
			return new WP_Error( 'update_failed', __( 'Unable to update this record right now.', 'email-campaign-csv-manager' ) );
		}

		return $record_id;
	}

	$data['email_sent_flag']   = 0;
	$data['email_opened_flag'] = 0;
	$data['sent_time']         = null;
	$data['open_time']         = null;
	$data['ip_address']        = '';
	$data['created_at']        = current_time( 'mysql' );

	$result = $wpdb->insert(
		$table_name,
		$data,
		array(
			'%s',
			'%s',
			'%s',
			'%d',
			'%s',
			'%s',
			'%d',
			'%d',
			'%s',
			'%s',
			'%s',
			'%s',
		)
	);

	if ( false === $result ) {
		return new WP_Error( 'insert_failed', __( 'Unable to add this record right now.', 'email-campaign-csv-manager' ) );
	}

	return (int) $wpdb->insert_id;
}

function eccm_delete_campaign_record( $record_id ) {
	global $wpdb;

	$table_name = eccm_get_table_name();
	$result     = $wpdb->delete(
		$table_name,
		array( 'id' => (int) $record_id ),
		array( '%d' )
	);

	return false !== $result;
}

function eccm_delete_campaign_records( $record_ids ) {
	global $wpdb;

	$record_ids = array_values( array_filter( array_map( 'absint', (array) $record_ids ) ) );

	if ( empty( $record_ids ) ) {
		return 0;
	}

	$table_name   = eccm_get_table_name();
	$placeholders = implode( ',', array_fill( 0, count( $record_ids ), '%d' ) );
	$query        = $wpdb->prepare(
		"DELETE FROM {$table_name} WHERE id IN ({$placeholders})",
		$record_ids
	);
	$result       = $wpdb->query( $query );

	return false === $result ? 0 : (int) $result;
}

function eccm_redirect_to_dashboard() {
	wp_safe_redirect( admin_url( 'admin.php?page=eccm-dashboard' ) );
	exit;
}
