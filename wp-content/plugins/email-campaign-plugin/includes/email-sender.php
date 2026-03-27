<?php
/**
 * Email sending functions.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eccm_get_email_logo_assets() {
	return array(
		'eccm-logo-vivan' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/vivan.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/vivan.png',
			'name' => 'vivan.png',
			'mime' => 'image/png',
		),
		'eccm-logo-goodfirms' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/goodfirms.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/goodfirms.png',
			'name' => 'goodfirms.png',
			'mime' => 'image/png',
		),
		'eccm-logo-upwork' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/upwork.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/upwork.png',
			'name' => 'upwork.png',
			'mime' => 'image/png',
		),
		'eccm-logo-clutch' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/clutch.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/clutch.png',
			'name' => 'clutch.png',
			'mime' => 'image/png',
		),
		'eccm-logo-facebook' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/facebook.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/facebook.png',
			'name' => 'facebook.png',
			'mime' => 'image/png',
		),
		'eccm-logo-instagram' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/instagram.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/instagram.png',
			'name' => 'instagram.png',
			'mime' => 'image/png',
		),
		'eccm-logo-linkedin' => array(
			'url'  => ECCM_PLUGIN_URL . 'assets/images/linkedin.png',
			'path' => ECCM_PLUGIN_DIR . 'assets/images/linkedin.png',
			'name' => 'linkedin.png',
			'mime' => 'image/png',
		),
	);
}

function eccm_normalize_logo_urls( $content ) {
	if ( ! is_string( $content ) || '' === $content ) {
		return $content;
	}

	$assets = eccm_get_email_logo_assets();

	foreach ( $assets as $asset ) {
		if ( empty( $asset['url'] ) || empty( $asset['name'] ) ) {
			continue;
		}

		$filename = preg_quote( $asset['name'], '/' );
		$content  = preg_replace_callback(
			'/(<img[^>]+src=["\'])([^"\']*' . $filename . ')(["\'][^>]*>)/i',
			static function ( $matches ) use ( $asset ) {
				return $matches[1] . $asset['url'] . $matches[3];
			},
			$content
		);
	}

	return is_string( $content ) ? $content : '';
}

function eccm_prepare_inline_logo_images( $body ) {
	$assets         = eccm_get_email_logo_assets();
	$embedded_images = array();

	foreach ( $assets as $cid => $asset ) {
		if ( empty( $asset['path'] ) || ! file_exists( $asset['path'] ) ) {
			continue;
		}

		$filename = isset( $asset['name'] ) ? preg_quote( $asset['name'], '/' ) : '';
		$did_replace = false;

		if ( ! empty( $filename ) ) {
			$updated_body = preg_replace_callback(
				'/(<img[^>]+src=["\'])([^"\']*' . $filename . ')(["\'][^>]*>)/i',
				static function ( $matches ) use ( $cid, &$did_replace ) {
					$did_replace = true;
					return $matches[1] . 'cid:' . $cid . $matches[3];
				},
				$body
			);

			if ( is_string( $updated_body ) ) {
				$body = $updated_body;
			}
		}

		if ( ! $did_replace ) {
			continue;
		}

		$embedded_images[ $cid ] = $asset;
	}

	return array(
		'body'   => $body,
		'images' => $embedded_images,
	);
}

function eccm_set_current_inline_images( $images ) {
	$GLOBALS['eccm_inline_images'] = is_array( $images ) ? $images : array();
}

function eccm_get_current_inline_images() {
	return isset( $GLOBALS['eccm_inline_images'] ) && is_array( $GLOBALS['eccm_inline_images'] ) ? $GLOBALS['eccm_inline_images'] : array();
}

function eccm_set_current_mail_context( $context ) {
	$GLOBALS['eccm_mail_context'] = is_array( $context ) ? $context : array();
}

function eccm_get_current_mail_context() {
	return isset( $GLOBALS['eccm_mail_context'] ) && is_array( $GLOBALS['eccm_mail_context'] ) ? $GLOBALS['eccm_mail_context'] : array();
}

function eccm_clear_current_mail_context() {
	$GLOBALS['eccm_mail_context'] = array();
}

function eccm_prepare_mail_headers( $headers, $from, $from_name, $reply_to ) {
	$headers = is_array( $headers ) ? $headers : (array) $headers;
	$cleaned = array();

	foreach ( $headers as $header ) {
		$header = is_string( $header ) ? trim( $header ) : '';
		if ( '' === $header ) {
			continue;
		}

		if ( 0 === stripos( $header, 'From:' ) || 0 === stripos( $header, 'Reply-To:' ) ) {
			continue;
		}

		$cleaned[] = $header;
	}

	array_unshift( $cleaned, sprintf( 'Reply-To: %s <%s>', wp_specialchars_decode( $from_name, ENT_QUOTES ), $reply_to ) );
	array_unshift( $cleaned, sprintf( 'From: %s <%s>', wp_specialchars_decode( $from_name, ENT_QUOTES ), $from ) );

	return $cleaned;
}

function eccm_set_last_mail_error( $message ) {
	$GLOBALS['eccm_last_mail_error'] = is_string( $message ) ? $message : '';
}

function eccm_get_last_mail_error() {
	return isset( $GLOBALS['eccm_last_mail_error'] ) && is_string( $GLOBALS['eccm_last_mail_error'] ) ? $GLOBALS['eccm_last_mail_error'] : '';
}

function eccm_capture_wp_mail_failure( $error ) {
	if ( is_wp_error( $error ) ) {
		$message = $error->get_error_message();
		eccm_set_last_mail_error( $message );
		error_log( '[ECCM] wp_mail failed: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}

function eccm_validate_mail_attachments( $attachments ) {
	$validated  = array();
	$total_size = 0;
	$max_size   = 20 * 1024 * 1024;

	foreach ( (array) $attachments as $name => $path ) {
		$path = is_string( $path ) ? $path : '';
		$name = is_string( $name ) && '' !== $name ? $name : wp_basename( $path );

		if ( '' === $path || ! file_exists( $path ) || ! is_readable( $path ) ) {
			return new WP_Error( 'invalid_attachment', __( 'One of the selected attachment files could not be read.', 'email-campaign-csv-manager' ) );
		}

		$size = filesize( $path );
		if ( false === $size ) {
			return new WP_Error( 'invalid_attachment', __( 'Unable to read the selected attachment size.', 'email-campaign-csv-manager' ) );
		}

		$total_size += (int) $size;
		$validated[ $name ] = $path;
	}

	if ( $total_size > $max_size ) {
		return new WP_Error( 'attachment_too_large', __( 'The selected attachment files are too large to send by email. Please keep the total size under 20 MB.', 'email-campaign-csv-manager' ) );
	}

	return $validated;
}

function eccm_normalize_email( $email ) {
	return strtolower( trim( (string) $email ) );
}

function eccm_string_ends_with( $haystack, $needle ) {
	$haystack = (string) $haystack;
	$needle   = (string) $needle;

	if ( '' === $needle ) {
		return true;
	}

	return substr( $haystack, -strlen( $needle ) ) === $needle;
}

function eccm_is_valid_email_format( $email ) {
	$email = eccm_normalize_email( $email );

	if ( '' === $email ) {
		return false;
	}

	if ( ! preg_match( '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/i', $email ) ) {
		return false;
	}

	$blocked_suffixes = array( '.png', '.jpg', '.jpeg', '.gif', '.svg', '.webp', '.js', '.css' );
	foreach ( $blocked_suffixes as $suffix ) {
		if ( eccm_string_ends_with( $email, $suffix ) ) {
			return false;
		}
	}

	return true;
}

function eccm_extract_email_domain( $email ) {
	$email = eccm_normalize_email( $email );
	$parts = explode( '@', $email );

	if ( 2 !== count( $parts ) ) {
		return '';
	}

	return trim( $parts[1] );
}

function eccm_map_validation_reason_to_status( $reason ) {
	$reason = trim( (string) $reason );

	switch ( $reason ) {
		case 'Missing email domain':
			return 'missing_domain';
		case 'Domain has no MX records':
			return 'invalid_domain';
		case 'Invalid email format':
			return 'invalid_format';
		default:
			if ( 0 === stripos( $reason, 'MX lookup failed:' ) ) {
				return 'mx_lookup_failed';
			}

			if ( 0 === stripos( $reason, 'Format OK + domain has MX records' ) ) {
				return 'valid_mx_domain';
			}

			return sanitize_key( strtolower( str_replace( array( '+', ':' ), ' ', $reason ) ) );
	}
}

function eccm_has_mx_record( $email, &$domain_cache = array() ) {
	$domain = eccm_extract_email_domain( $email );

	if ( '' === $domain ) {
		return array( false, 'Missing email domain' );
	}

	if ( array_key_exists( $domain, $domain_cache ) ) {
		return $domain_cache[ $domain ];
	}

	try {
		if ( function_exists( 'getmxrr' ) ) {
			$mx_hosts = array();
			if ( @getmxrr( $domain, $mx_hosts ) && count( $mx_hosts ) > 0 ) {
				$result = array( true, 'Format OK + domain has MX records' );
				$domain_cache[ $domain ] = $result;
				return $result;
			}
		}

		if ( function_exists( 'dns_get_record' ) ) {
			$records = @dns_get_record( $domain, DNS_MX );
			if ( is_array( $records ) && count( $records ) > 0 ) {
				$result = array( true, 'Format OK + domain has MX records' );
				$domain_cache[ $domain ] = $result;
				return $result;
			}
		}

		if ( function_exists( 'checkdnsrr' ) && @checkdnsrr( $domain, 'MX' ) ) {
			$result = array( true, 'Format OK + domain has MX records' );
			$domain_cache[ $domain ] = $result;
			return $result;
		}

		$result = array( false, 'Domain has no MX records' );
		$domain_cache[ $domain ] = $result;
		return $result;
	} catch ( Throwable $e ) {
		$result = array( false, 'MX lookup failed: ' . get_class( $e ) );
		$domain_cache[ $domain ] = $result;
		return $result;
	}
}

function eccm_validate_email_address( $email, &$domain_cache = array() ) {
	$normalized = eccm_normalize_email( $email );

	if ( ! eccm_is_valid_email_format( $normalized ) ) {
		return array(
			'is_valid'         => false,
			'status'           => 'invalid_format',
			'reason'           => 'Invalid email format',
			'normalized_email' => $normalized,
		);
	}

	list( $has_mx, $reason ) = eccm_has_mx_record( $normalized, $domain_cache );

	if ( ! $has_mx ) {
		return array(
			'is_valid'         => false,
			'status'           => eccm_map_validation_reason_to_status( $reason ),
			'reason'           => $reason,
			'normalized_email' => $normalized,
		);
	}

	return array(
		'is_valid'         => true,
		'status'           => eccm_map_validation_reason_to_status( $reason ),
		'reason'           => $reason,
		'normalized_email' => $normalized,
	);
}

function eccm_mark_record_email_validation( $record_id, $is_valid, $status ) {
	global $wpdb;

	$table_name = eccm_get_table_name();

	$wpdb->update(
		$table_name,
		array(
			'email_valid_flag'           => $is_valid ? 1 : 0,
			'email_validation_status'    => sanitize_key( (string) $status ),
			'email_validation_checked_at'=> current_time( 'mysql' ),
		),
		array( 'id' => (int) $record_id ),
		array( '%d', '%s', '%s' ),
		array( '%d' )
	);
}

function eccm_validate_record_email( $record ) {
	static $domain_cache = array();

	$validation = eccm_validate_email_address( isset( $record->email ) ? $record->email : '', $domain_cache );

	if ( ! empty( $record->id ) ) {
		eccm_mark_record_email_validation( $record->id, ! empty( $validation['is_valid'] ), $validation['status'] );
	}

	return $validation;
}

function eccm_extract_emails( $raw ) {
	if ( '' === trim( (string) $raw ) ) {
		return array();
	}

	$matches = array();
	preg_match_all( '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/i', (string) $raw, $matches );

	$clean = array();
	$seen  = array();

	foreach ( $matches[0] ?? array() as $item ) {
		$email = eccm_normalize_email( $item );
		if ( ! eccm_is_valid_email_format( $email ) || isset( $seen[ $email ] ) ) {
			continue;
		}

		$seen[ $email ] = true;
		$clean[]        = $email;
	}

	return $clean;
}

function eccm_get_attachment_transient_key( $token ) {
	return 'eccm_attach_' . sanitize_key( $token );
}

function eccm_get_allowed_attachment_mimes() {
	return array(
		'pdf'           => 'application/pdf',
		'doc'           => 'application/msword',
		'docx'          => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xls'           => 'application/vnd.ms-excel',
		'xlsx'          => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'ppt'           => 'application/vnd.ms-powerpoint',
		'pptx'          => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'txt'           => 'text/plain',
		'csv'           => 'text/csv',
		'jpg|jpeg|jpe'  => 'image/jpeg',
		'png'           => 'image/png',
		'gif'           => 'image/gif',
		'zip'           => 'application/zip',
	);
}

function eccm_get_upload_error_message( $file_name, $error_code ) {
	$file_name = sanitize_file_name( (string) $file_name );

	switch ( (int) $error_code ) {
		case UPLOAD_ERR_INI_SIZE:
		case UPLOAD_ERR_FORM_SIZE:
			return sprintf(
				/* translators: %s: attachment filename */
				__( '%s is too large to upload on this server.', 'email-campaign-csv-manager' ),
				$file_name
			);
		case UPLOAD_ERR_PARTIAL:
			return sprintf(
				/* translators: %s: attachment filename */
				__( '%s was only partially uploaded. Please try again.', 'email-campaign-csv-manager' ),
				$file_name
			);
		case UPLOAD_ERR_NO_FILE:
			return sprintf(
				/* translators: %s: attachment filename */
				__( 'No file data was received for %s.', 'email-campaign-csv-manager' ),
				$file_name
			);
		case UPLOAD_ERR_NO_TMP_DIR:
		case UPLOAD_ERR_CANT_WRITE:
		case UPLOAD_ERR_EXTENSION:
			return sprintf(
				/* translators: %s: attachment filename */
				__( 'The server could not store %s. Please contact the administrator.', 'email-campaign-csv-manager' ),
				$file_name
			);
		default:
			return sprintf(
				/* translators: %s: attachment filename */
				__( 'Could not upload %s.', 'email-campaign-csv-manager' ),
				$file_name
			);
	}
}

function eccm_store_batch_attachments( $files ) {
	if ( empty( $files['name'] ) || ! is_array( $files['name'] ) ) {
		return array(
			'token' => '',
			'files' => array(),
			'errors' => array(),
		);
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	$uploaded_files = array();
	$file_count     = count( $files['name'] );
	$errors         = array();

	for ( $i = 0; $i < $file_count; $i++ ) {
		if ( empty( $files['name'][ $i ] ) || ! isset( $files['tmp_name'][ $i ] ) ) {
			continue;
		}

		$file = array(
			'name'     => $files['name'][ $i ],
			'type'     => $files['type'][ $i ],
			'tmp_name' => $files['tmp_name'][ $i ],
			'error'    => $files['error'][ $i ],
			'size'     => $files['size'][ $i ],
		);

		if ( ! empty( $file['error'] ) ) {
			$errors[] = eccm_get_upload_error_message( $file['name'], $file['error'] );
			continue;
		}

		if ( ! empty( $file['size'] ) && (int) $file['size'] > 20 * 1024 * 1024 ) {
			$errors[] = sprintf(
				/* translators: %s: attachment filename */
				__( '%s is too large. Please keep each attachment under 20 MB.', 'email-campaign-csv-manager' ),
				sanitize_file_name( $file['name'] )
			);
			continue;
		}

		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => eccm_get_allowed_attachment_mimes(),
			)
		);

		if ( ! empty( $uploaded['file'] ) ) {
			$original_name = sanitize_file_name( $file['name'] );
			$uploaded_files[] = array(
				'path' => $uploaded['file'],
				'name' => '' !== $original_name ? $original_name : wp_basename( $uploaded['file'] ),
			);
		} elseif ( ! empty( $uploaded['error'] ) ) {
			$errors[] = (string) $uploaded['error'];
		}
	}

	if ( empty( $uploaded_files ) ) {
		return array(
			'token' => '',
			'files' => array(),
			'errors' => $errors,
		);
	}

	$token = wp_generate_password( 20, false, false );
	set_transient( eccm_get_attachment_transient_key( $token ), $uploaded_files, HOUR_IN_SECONDS );

	return array(
		'token' => $token,
		'files' => $uploaded_files,
		'errors' => $errors,
	);
}

function eccm_get_batch_attachment_paths( $token ) {
	if ( empty( $token ) ) {
		return array();
	}

	$stored = get_transient( eccm_get_attachment_transient_key( $token ) );
	if ( empty( $stored ) || ! is_array( $stored ) ) {
		return array();
	}

	$paths = array();

	foreach ( $stored as $file ) {
		if ( empty( $file['path'] ) || ! file_exists( $file['path'] ) ) {
			continue;
		}

		$name = ! empty( $file['name'] ) ? sanitize_file_name( $file['name'] ) : wp_basename( $file['path'] );
		$paths[ $name ] = $file['path'];
	}

	return $paths;
}

function eccm_cleanup_batch_attachments( $token ) {
	if ( empty( $token ) ) {
		return;
	}

	$key    = eccm_get_attachment_transient_key( $token );
	$stored = get_transient( $key );

	if ( ! empty( $stored ) && is_array( $stored ) ) {
		foreach ( $stored as $file ) {
			if ( empty( $file['path'] ) || ! file_exists( $file['path'] ) ) {
				continue;
			}

			wp_delete_file( $file['path'] );
		}
	}

	delete_transient( $key );
}

function eccm_get_email_templates() {
	$templates = get_option( ECCM_OPTION_TEMPLATES, array() );
	if ( ! is_array( $templates ) ) {
		return array();
	}

	foreach ( $templates as $template_id => $template ) {
		if ( isset( $template['message'] ) && is_string( $template['message'] ) ) {
			$templates[ $template_id ]['message'] = eccm_normalize_logo_urls( $template['message'] );
		}
	}

	return $templates;
}


function eccm_get_selected_template_id() {
	$selected  = get_option( ECCM_OPTION_SELECTED_TEMPLATE, '' );
	$templates = eccm_get_email_templates();

	if ( isset( $templates[ $selected ] ) ) {
		return $selected;
	}

	$keys = array_keys( $templates );

	return ! empty( $keys ) ? $keys[0] : '';
}

function eccm_get_email_template( $template_id = '' ) {
	$templates   = eccm_get_email_templates();
	$template_id = $template_id ? sanitize_key( $template_id ) : eccm_get_selected_template_id();

	if ( isset( $templates[ $template_id ] ) ) {
		return $templates[ $template_id ];
	}

	return array(
		'id'      => '',
		'name'    => '',
		'subject' => '',
		'message' => '',
	);
}

function eccm_generate_template_id( $template_name, $templates = array(), $existing_id = '' ) {
	$template_name = sanitize_text_field( (string) $template_name );
	$existing_id   = sanitize_key( (string) $existing_id );
	$templates     = is_array( $templates ) ? $templates : array();
	$template_id   = sanitize_title( $template_name );

	if ( '' === $template_id ) {
		$template_id = 'template-' . wp_generate_password( 6, false, false );
	}

	if ( '' !== $existing_id ) {
		return $existing_id;
	}

	$base_id = $template_id;
	$index   = 2;

	while ( isset( $templates[ $template_id ] ) ) {
		$template_id = $base_id . '-' . $index;
		++$index;
	}

	return $template_id;
}

function eccm_save_email_template( $template_data ) {
	$templates = eccm_get_email_templates();
	$template  = wp_parse_args(
		is_array( $template_data ) ? $template_data : array(),
		array(
			'id'      => '',
			'name'    => '',
			'subject' => '',
			'message' => '',
		)
	);

	$template['id']      = sanitize_key( (string) $template['id'] );
	$template['name']    = sanitize_text_field( (string) $template['name'] );
	$template['subject'] = sanitize_text_field( (string) $template['subject'] );
	$template['message'] = eccm_upgrade_legacy_cta_markup( (string) $template['message'] );
	$template['message'] = eccm_upgrade_legacy_logo_markup( $template['message'] );
	$template['message'] = eccm_repair_corrupted_logo_section_markup( $template['message'] );
	$template['message'] = eccm_upgrade_dynamic_background_markup( $template['message'] );
	$template['message'] = eccm_normalize_logo_urls( $template['message'] );

	if ( '' === $template['name'] || '' === $template['subject'] || '' === $template['message'] ) {
		return new WP_Error( 'eccm_invalid_template', __( 'Template name, subject, and message are required.', 'email-campaign-csv-manager' ) );
	}

	$template['id'] = eccm_generate_template_id( $template['name'], $templates, $template['id'] );
	$templates[ $template['id'] ] = $template;

	update_option( ECCM_OPTION_TEMPLATES, $templates );

	return $template;
}

function eccm_delete_email_template( $template_id ) {
	$template_id = sanitize_key( (string) $template_id );
	$templates   = eccm_get_email_templates();

	if ( '' === $template_id || ! isset( $templates[ $template_id ] ) ) {
		return false;
	}

	unset( $templates[ $template_id ] );
	update_option( ECCM_OPTION_TEMPLATES, $templates );

	if ( get_option( ECCM_OPTION_SELECTED_TEMPLATE, '' ) === $template_id ) {
		$keys = array_keys( $templates );
		update_option( ECCM_OPTION_SELECTED_TEMPLATE, ! empty( $keys ) ? $keys[0] : '' );
	}

	return true;
}

function eccm_set_selected_template_id( $template_id ) {
	$template_id = sanitize_key( (string) $template_id );
	$templates   = eccm_get_email_templates();

	if ( '' !== $template_id && ! isset( $templates[ $template_id ] ) ) {
		return false;
	}

	update_option( ECCM_OPTION_SELECTED_TEMPLATE, $template_id );

	return true;
}

function eccm_send_email_to_record( $record, $template, $prepared_body = null, $validated_attachments = array() ) {
	$validation = eccm_validate_record_email( $record );

	if ( empty( $validation['is_valid'] ) ) {
		eccm_set_last_mail_error( __( 'Skipped invalid or unverified email address before sending.', 'email-campaign-csv-manager' ) );
		return false;
	}

	$subject = eccm_replace_email_tokens( $template['subject'], $record );
	$from    = (string) eccm_get_smtp_setting( 'from', get_bloginfo( 'admin_email' ) );
	$from_name = (string) eccm_get_smtp_setting( 'from_name', get_bloginfo( 'name' ) );
	$reply_to  = (string) eccm_get_smtp_setting( 'reply_to', '' );

	if ( ! is_email( $from ) ) {
		$from = get_bloginfo( 'admin_email' );
	}

	if ( ! is_email( $reply_to ) ) {
		$reply_to = $from;
	}

	// Build the unsubscribe URL with the real record ID for the List-Unsubscribe header.
	// This tells email clients (Gmail, Apple Mail, etc.) where to send unsubscribe requests,
	// which improves deliverability. It must NOT point to the tracking pixel.
	$unsubscribe_url = str_replace( '{id}', (int) $record->id, (string) eccm_get_setting( 'unsubscribe_url', '' ) );

	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
	);

	if ( ! empty( $unsubscribe_url ) ) {
		$headers[] = 'List-Unsubscribe: <' . esc_url_raw( $unsubscribe_url ) . '>';
	}

	$headers = eccm_prepare_mail_headers( $headers, $from, $from_name, $reply_to );

	// Fallback if not pre-prepared (for older usages if any).
	if ( $prepared_body === null ) {
		$raw_body      = eccm_build_email_body( $record, $template['message'] );
		$prepared_body = eccm_prepare_inline_logo_images( $raw_body );
	}

	$body = eccm_replace_email_tokens( $prepared_body['body'], $record );

	// Inject the tracking pixel via the WordPress REST API URL.
	// rest_url() always uses the correct live domain — no hardcoding needed.
	$pixel = sprintf(
		'<img src="%1$s" width="1" height="1" alt="" style="display:block;border:0;outline:none;" />',
		esc_url( eccm_get_tracking_url( (int) $record->id ) )
	);
	$body = str_replace( '<!-- ECCM_PIXEL_PLACEHOLDER -->', $pixel, $body );

	eccm_set_last_mail_error( '' );
	add_action( 'wp_mail_failed', 'eccm_capture_wp_mail_failure' );
	eccm_set_current_inline_images( $prepared_body['images'] );
	eccm_set_current_mail_context(
		array(
			'from'      => $from,
			'from_name' => $from_name,
			'reply_to'  => $reply_to,
		)
	);
	$sent = wp_mail( $record->email, $subject, $body, $headers, array_values( $validated_attachments ) );
	eccm_clear_current_mail_context();
	eccm_set_current_inline_images( array() );
	remove_action( 'wp_mail_failed', 'eccm_capture_wp_mail_failure' );

	return $sent;
}

function eccm_mark_record_as_sent( $record_id ) {
	global $wpdb;

	$table_name = eccm_get_table_name();
	$sent_time  = current_time( 'mysql' );

	$wpdb->update(
		$table_name,
		array(
			'email_sent_flag' => 1,
			'sent_time'       => $sent_time,
		),
		array( 'id' => (int) $record_id ),
		array( '%d', '%s' ),
		array( '%d' )
	);

	return $sent_time;
}

function eccm_get_campaign_record( $record_id ) {
	global $wpdb;

	$table_name = eccm_get_table_name();

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE id = %d LIMIT 1",
			$record_id
		)
	);
}

function eccm_send_single_email( $record_id, $template_id = '', $attachment_token = '' ) {
	$record = eccm_get_campaign_record( $record_id );

	if ( empty( $record ) || empty( $record->email ) ) {
		return array(
			'sent'    => false,
			'message' => __( 'Record not found for single email send.', 'email-campaign-csv-manager' ),
			'stats'   => eccm_get_campaign_stats(),
			'update'  => null,
		);
	}

	$template = eccm_get_email_template( $template_id );
	if ( empty( $template['id'] ) ) {
		return array(
			'sent'    => false,
			'message' => __( 'Please choose a valid template.', 'email-campaign-csv-manager' ),
			'stats'   => eccm_get_campaign_stats(),
			'update'  => null,
		);
	}

	$raw_attachments = eccm_get_batch_attachment_paths( $attachment_token );
	$attachments     = eccm_validate_mail_attachments( $raw_attachments );
	if ( is_wp_error( $attachments ) ) {
		return array(
			'sent'    => false,
			'message' => $attachments->get_error_message(),
			'stats'   => eccm_get_campaign_stats(),
			'update'  => null,
		);
	}

	$validation = eccm_validate_record_email( $record );
	if ( empty( $validation['is_valid'] ) ) {
		eccm_cleanup_batch_attachments( $attachment_token );

		return array(
			'sent'    => false,
			'message' => __( 'This email address is invalid or the domain does not exist, so it was skipped.', 'email-campaign-csv-manager' ),
			'stats'   => eccm_get_campaign_stats(),
			'update'  => array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-danger">Invalid Email</span>',
				'sent_time'   => '-',
			),
		);
	}

	$sent = eccm_send_email_to_record( $record, $template, null, $attachments );

	if ( $sent ) {
		$sent_time = eccm_mark_record_as_sent( $record->id );
		eccm_cleanup_batch_attachments( $attachment_token );

		return array(
			'sent'    => true,
			'message' => __( 'Single email sent successfully.', 'email-campaign-csv-manager' ),
			'stats'   => eccm_get_campaign_stats(),
			'update'  => array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-success">Sent</span>',
				'sent_time'   => $sent_time,
			),
		);
	}

	eccm_cleanup_batch_attachments( $attachment_token );

	return array(
		'sent'    => false,
		'message' => eccm_get_last_mail_error() ? eccm_get_last_mail_error() : __( 'Unable to send the single email right now.', 'email-campaign-csv-manager' ),
		'stats'   => eccm_get_campaign_stats(),
		'update'  => null,
	);
}

function eccm_send_email_batch( $limit = 50, $template_id = '', $attachment_token = '' ) {
	global $wpdb;

	$template = eccm_get_email_template( $template_id );
	if ( empty( $template['id'] ) ) {
		return array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'remaining' => 0,
			'updates'   => array(),
			'stats'     => eccm_get_campaign_stats(),
		);
	}

	update_option( ECCM_OPTION_SELECTED_TEMPLATE, $template['id'] );

	$table_name = eccm_get_table_name();
	$batch      = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE email_sent_flag = 0 AND (email_valid_flag IS NULL OR email_valid_flag = 1) ORDER BY id ASC LIMIT %d",
			$limit
		)
	);

	$updates   = array();
	$sent_count = 0;
	$failed   = 0;
	$raw_attachments = eccm_get_batch_attachment_paths( $attachment_token );
	$attachments     = eccm_validate_mail_attachments( $raw_attachments );
	if ( is_wp_error( $attachments ) ) {
		eccm_set_last_mail_error( $attachments->get_error_message() );
		return array(
			'processed' => count( $batch ),
			'sent'      => 0,
			'failed'    => count( $batch ),
			'remaining' => max( 0, eccm_get_campaign_stats()['total'] - eccm_get_campaign_stats()['sent'] ),
			'updates'   => array(),
			'stats'     => eccm_get_campaign_stats(),
		);
	}

	foreach ( $batch as $record ) {
		$validation = eccm_validate_record_email( $record );
		if ( empty( $validation['is_valid'] ) ) {
			++$failed;
			$updates[] = array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-danger">Invalid Email</span>',
				'sent_time'   => '-',
			);
			continue;
		}

		$sent = eccm_send_email_to_record( $record, $template, null, $attachments );

		if ( $sent ) {
			$sent_time = eccm_mark_record_as_sent( $record->id );
			++$sent_count;
			$updates[] = array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-success">Sent</span>',
				'sent_time'   => $sent_time,
			);
			
			// Pause between emails to prevent rate limiting / blocking
			if ( count( $batch ) > 1 ) {
				usleep( 1500000 ); // 1.5 seconds
			}
		} else {
			++$failed;
		}
	}

	$stats     = eccm_get_campaign_stats();
	$remaining = max( 0, $stats['total'] - $stats['sent'] );

	if ( 0 === $remaining || 0 === count( $batch ) ) {
		eccm_cleanup_batch_attachments( $attachment_token );
	}

	return array(
		'processed' => count( $batch ),
		'sent'      => $sent_count,
		'failed'    => $failed,
		'remaining' => $remaining,
		'updates'   => $updates,
		'stats'     => $stats,
	);
}

function eccm_send_selected_emails_batch( $record_ids, $template_id = '', $attachment_token = '' ) {
	global $wpdb;

	$template = eccm_get_email_template( $template_id );
	if ( empty( $template['id'] ) || empty( $record_ids ) ) {
		return array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'updates'   => array(),
			'stats'     => eccm_get_campaign_stats(),
		);
	}

	$table_name = eccm_get_table_name();
	$placeholders = implode( ',', array_fill( 0, count( $record_ids ), '%d' ) );
	$query = $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id IN ($placeholders)", ...$record_ids );
	$batch = $wpdb->get_results( $query );

	$updates    = array();
	$sent_count = 0;
	$failed     = 0;
	$errors     = array();
	$raw_attachments = eccm_get_batch_attachment_paths( $attachment_token );
	$attachments     = eccm_validate_mail_attachments( $raw_attachments );

	if ( is_wp_error( $attachments ) ) {
		$err_msg = $attachments->get_error_message();
		foreach ( $batch as $record ) {
			$errors[] = array( 'email' => $record->email, 'error' => $err_msg );
		}
		return array(
			'processed' => count( $batch ),
			'sent'      => 0,
			'failed'    => count( $batch ),
			'errors'    => $errors,
			'updates'   => array(),
			'stats'     => eccm_get_campaign_stats(),
		);
	}

	foreach ( $batch as $record ) {
		$validation = eccm_validate_record_email( $record );
		if ( empty( $validation['is_valid'] ) ) {
			++$failed;
			$errors[]   = sprintf( __( 'Skipped invalid email: %s', 'email-campaign-csv-manager' ), $record->email );
			$updates[] = array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-danger">Invalid Email</span>',
				'sent_time'   => '-',
			);
			continue;
		}

		$sent = eccm_send_email_to_record( $record, $template, null, $attachments );

		if ( $sent ) {
			$sent_time = eccm_mark_record_as_sent( $record->id );
			++$sent_count;
			$updates[] = array(
				'id'          => (int) $record->id,
				'sent_status' => '<span class="badge text-bg-success">Sent</span>',
				'sent_time'   => $sent_time,
			);
			
			// Pause between emails to prevent rate limiting / blocking
			if ( count( $batch ) > 1 ) {
				usleep( 1500000 ); // 1.5 seconds
			}
		} else {
			++$failed;
			$last_err = eccm_get_last_mail_error();
			if ( $last_err ) {
				$errors[] = $last_err;
			}
		}
	}

	return array(
		'processed' => count( $batch ),
		'sent'      => $sent_count,
		'failed'    => $failed,
		'errors'    => array_unique( $errors ),
		'updates'   => $updates,
		'stats'     => eccm_get_campaign_stats(),
	);
}

function eccm_replace_email_tokens( $content, $record ) {
	return strtr(
		$content,
		array(
			'{name}'    => (string) $record->name,
			'{email}'   => (string) $record->email,
			'{company}' => (string) $record->company,
			'{id}'      => (string) $record->id,
		)
	);
}

function eccm_build_email_body( $record, $message ) {
	// Pixel is injected per-record in eccm_send_email_to_record so the correct ID is always used.
	$pixel = '<!-- ECCM_PIXEL_PLACEHOLDER -->';

	/**
	 * 15 pre-designed professional palettes. Every key maps to a specific placeholder
	 * colour already present in the default template HTML:
	 *
	 *   accent   → #2563eb  Used throughout the layout: header border, Hello heading, underline,
	 *                        meeting/reviews/social labels, all buttons, footer links AND the
	 *                        inline company brand text. One replacement re-skins the whole email.
	 *   stats    → #0d9488  Inline "10+ years / 20+ countries" text highlights.
	 *   team     → #e11d48  Inline "25+ skilled developers" text highlight.
	 *   tech     → #4f46e5  Inline tech-stack text highlight.
	 *   light_bg            Applied to the outer email background wrapper and the footer section.
	 *   panel_bg            Applied to the main card/table and inner content panels.
	 */
	$palettes = array(
		// Blue — calm, trust
		array( 'accent' => '#2563eb', 'stats' => '#0284c7', 'team' => '#7c3aed', 'tech' => '#0891b2', 'light_bg' => '#dbeafe', 'panel_bg' => '#bfdbfe' ),
		// Teal — fresh, modern
		array( 'accent' => '#0d9488', 'stats' => '#059669', 'team' => '#0284c7', 'tech' => '#7c3aed', 'light_bg' => '#ccfbf1', 'panel_bg' => '#99f6e4' ),
		// Indigo — bold, innovative
		array( 'accent' => '#4f46e5', 'stats' => '#7c3aed', 'team' => '#2563eb', 'tech' => '#0891b2', 'light_bg' => '#e0e7ff', 'panel_bg' => '#c7d2fe' ),
		// Rose — energetic, creative
		array( 'accent' => '#e11d48', 'stats' => '#be123c', 'team' => '#9f1239', 'tech' => '#4f46e5', 'light_bg' => '#ffe4e6', 'panel_bg' => '#fecdd3' ),
		// Orange — warm, approachable
		array( 'accent' => '#ea580c', 'stats' => '#d97706', 'team' => '#b45309', 'tech' => '#2563eb', 'light_bg' => '#ffedd5', 'panel_bg' => '#fed7aa' ),
		// Purple — premium, imaginative
		array( 'accent' => '#7c3aed', 'stats' => '#9333ea', 'team' => '#c026d3', 'tech' => '#0d9488', 'light_bg' => '#ede9fe', 'panel_bg' => '#ddd6fe' ),
		// Emerald — growth, success
		array( 'accent' => '#059669', 'stats' => '#0d9488', 'team' => '#0891b2', 'tech' => '#4f46e5', 'light_bg' => '#d1fae5', 'panel_bg' => '#a7f3d0' ),
		// Fuchsia — vibrant, standout
		array( 'accent' => '#c026d3', 'stats' => '#9333ea', 'team' => '#e11d48', 'tech' => '#0891b2', 'light_bg' => '#fae8ff', 'panel_bg' => '#f5d0fe' ),
		// Sky — open, clear
		array( 'accent' => '#0284c7', 'stats' => '#0891b2', 'team' => '#0d9488', 'tech' => '#7c3aed', 'light_bg' => '#dbeafe', 'panel_bg' => '#bae6fd' ),
		// Amber — confident, warm
		array( 'accent' => '#b45309', 'stats' => '#ea580c', 'team' => '#059669', 'tech' => '#2563eb', 'light_bg' => '#fef3c7', 'panel_bg' => '#fde68a' ),
		// Deep Indigo — serious, enterprise
		array( 'accent' => '#3730a3', 'stats' => '#4f46e5', 'team' => '#0d9488', 'tech' => '#c026d3', 'light_bg' => '#c7d2fe', 'panel_bg' => '#a5b4fc' ),
		// Crimson — striking, urgent
		array( 'accent' => '#dc2626', 'stats' => '#e11d48', 'team' => '#ea580c', 'tech' => '#4f46e5', 'light_bg' => '#fee2e2', 'panel_bg' => '#fecaca' ),
		// Cyan — tech-forward, crisp
		array( 'accent' => '#0891b2', 'stats' => '#0284c7', 'team' => '#059669', 'tech' => '#7c3aed', 'light_bg' => '#cffafe', 'panel_bg' => '#a5f3fc' ),
		// Violet — elegant, sophisticated
		array( 'accent' => '#9333ea', 'stats' => '#7c3aed', 'team' => '#c026d3', 'tech' => '#2563eb', 'light_bg' => '#f3e8ff', 'panel_bg' => '#e9d5ff' ),
		// Green — reliable, grounded
		array( 'accent' => '#16a34a', 'stats' => '#059669', 'team' => '#2563eb', 'tech' => '#ea580c', 'light_bg' => '#dcfce7', 'panel_bg' => '#bbf7d0' ),
	);

	/**
	 * 8 professional, email-client-safe font stacks.
	 * No CSS single quotes — these work reliably across Gmail, Outlook, Apple Mail, and Yahoo.
	 * Applied uniformly to all font-family declarations in the email for visual consistency.
	 */
	$font_stacks = array(
		'Georgia, Times New Roman, serif',
		'Trebuchet MS, Segoe UI, Arial, sans-serif',
		'Palatino Linotype, Book Antiqua, Palatino, serif',
		'Arial, Helvetica, sans-serif',
		'Garamond, Georgia, Times New Roman, serif',
		'Century Gothic, Apple Gothic, sans-serif',
		'Franklin Gothic Medium, Arial Narrow, Arial, sans-serif',
		'Tahoma, Geneva, sans-serif',
	);

	if ( is_object( $record ) && isset( $record->id ) ) {
		$record_seed = max( 0, absint( $record->id ) );
		$palette     = $palettes[ $record_seed % count( $palettes ) ];
		$font_stack  = $font_stacks[ $record_seed % count( $font_stacks ) ];
	} else {
		$palette    = $palettes[ array_rand( $palettes ) ];
		$font_stack = $font_stacks[ array_rand( $font_stacks ) ];
	}

	// Token replacement is safe only when a record object is available.
	// Batch pre-builds call this with null and rely on eccm_send_email_to_record
	// to do per-record token replacement afterwards.
	$body = is_object( $record ) ? eccm_replace_email_tokens( $message, $record ) : $message;

	// -------------------------------------------------------------------------
	// Colour replacements
	// -------------------------------------------------------------------------
	// #2563eb is the primary accent colour used throughout the layout (header border,
	// Hello heading, underline, label badges, all buttons, footer links) AND in the
	// inline company brand text. Replacing it once re-skins the entire email.
	$body = str_replace( '#2563eb', $palette['accent'], $body );
	$body = str_replace( '#0d9488', $palette['stats'],  $body );
	$body = str_replace( '#e11d48', $palette['team'],   $body );
	$body = str_replace( '#4f46e5', $palette['tech'],   $body );

	// -------------------------------------------------------------------------
	// Background replacements
	// -------------------------------------------------------------------------
	// Outer email wrapper — always WHITE. The page background around the card stays clean.
	$body = preg_replace(
		'/(style="[^"]*margin:\s*0;\s*padding:\s*0;\s*background:\s*)([^;"]+)(;)/i',
		'${1}#ffffff${3}',
		$body,
		1
	);

	// Main 640px card table — set to palette panel_bg (this is the coloured card).
	$body = preg_replace(
		'/(<table[^>]*style="[^"]*max-width:\s*640px;[^"]*background:\s*)([^;"]+)(;[^"]*"[^>]*width="640"[^>]*>)/i',
		'${1}' . $palette['panel_bg'] . '${3}',
		$body,
		1
	);

	// Logo/header <td> — match the card color (panel_bg).
	$body = preg_replace(
		'/(<td[^>]*style="[^"]*padding:\s*18px\s*24px;[^"]*border-bottom:\s*2px\s*solid\s*)([^;"]+)(;[^"]*background:\s*)([^;"]+)(;[^"]*">)/i',
		'${1}' . $palette['accent'] . '${3}' . $palette['panel_bg'] . '${5}',
		$body,
		1
	);

	// Main content area <td> (padding:24px;background:...) — match the card color (panel_bg).
	$body = preg_replace(
		'/(<td[^>]*style="padding:24px;background:)([^;"]+)(;")/i',
		'${1}' . $palette['panel_bg'] . '${3}',
		$body,
		1
	);

	// Inner text content boxes (border-radius:12px) — always WHITE so text is readable on coloured card.
	$body = preg_replace(
		'/(style="[^"]*border-radius:\s*12px;[^"]*background:\s*)([^;"]+)(;)/i',
		'${1}#ffffff${3}',
		$body
	);

	// Logo strip tables (GoodFirms/Upwork/Clutch, Facebook/Instagram/LinkedIn) — WHITE background.
	$body = preg_replace(
		'/(<table[^>]*style="[^"]*border:1px solid #d8deea;[^"]*background:)([^;"]+)(;)/i',
		'${1}#ffffff${3}',
		$body
	);

	// Footer section (margin:0 -24px) — match the card color (panel_bg).
	$body = preg_replace(
		'/(style="[^"]*margin:\s*0\s*-24px;[^"]*background:\s*)([^;"]+)(;)/i',
		'${1}' . $palette['panel_bg'] . '${3}',
		$body
	);

	$body = preg_replace(
		'/(font-size:\s*26px;[^"]*color:)([^;"]+)(;)/i',
		'${1}' . $palette['accent'] . '${3}',
		$body,
		1
	);

	$body = preg_replace(
		'/(background-color:)([^;"]+)(;border-radius:\s*2px)/i',
		'${1}' . $palette['accent'] . '${3}',
		$body,
		1
	);

	$body = preg_replace(
		'/(display:inline-block;padding:10px 24px;border-radius:999px;background:)([^;"]+)(;color:#ffffff;font-size:16px;font-weight:700;font-family:[^;"]+;)/i',
		'${1}' . $palette['accent'] . '${3}',
		$body
	);

	$body = preg_replace(
		'/(display:inline-block;padding:12px 26px;border-radius:999px;background:)([^;"]+)(;color:#ffffff;font-size:16px;font-weight:700;line-height:1.5;font-family:[^;"]+;)/i',
		'${1}' . $palette['accent'] . '${3}',
		$body
	);

	$body = preg_replace(
		'/(border:2px solid )([^;"]+)(;background:)([^;"]+)(;color:)([^;"]+)(;text-decoration:none;font-weight:700;)/i',
		'${1}' . $palette['accent'] . '${3}#ffffff${5}' . $palette['accent'] . '${7}',
		$body
	);

	$body = preg_replace(
		'/(border:1px solid )([^;"]+)(;border-radius:999px;background:)([^;"]+)(;color:)([^;"]+)(;text-decoration:none;font-size:12px;font-weight:700;)/i',
		'${1}' . $palette['accent'] . '${3}#ffffff${5}' . $palette['accent'] . '${7}',
		$body
	);

	$body = preg_replace(
		'/(<td[^>]*border:2px solid )([^;"]+)(;border-radius:10px;background:)([^;"]+)(;")/i',
		'${1}' . $palette['accent'] . '${3}#ffffff${5}',
		$body
	);

	$body = preg_replace(
		'/(<a[^>]*display:block;text-align:center;padding:14px 20px;color:)([^;"]+)(;text-decoration:none;font-size:14px;font-weight:700;)/i',
		'${1}' . $palette['accent'] . '${3}',
		$body
	);

	// -------------------------------------------------------------------------
	// Font replacement
	// -------------------------------------------------------------------------
	// Replace ALL inline font-family declarations with the chosen professional stack.
	// A single consistent typeface throughout is standard for professional outreach emails.
	$body = preg_replace( '/font-family:[^;"<]+/', 'font-family:' . $font_stack, $body );

	return $body . $pixel;
}
