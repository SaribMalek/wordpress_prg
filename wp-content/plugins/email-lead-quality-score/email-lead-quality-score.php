<?php
/**
 * Plugin Name: Email Lead Quality Score
 * Plugin URI: https://example.com/email-lead-quality-score
 * Description: Validate emails in real time, score leads, flag suspicious users, and sync validation requests with your SaaS API.
 * Version: 1.0.0
 * Author: Vivan Web Solution
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: email-lead-quality-score
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ELQS_VERSION', '1.0.0' );
define( 'ELQS_PLUGIN_FILE', __FILE__ );
define( 'ELQS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELQS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ELQS_OPTION_SETTINGS', 'elqs_settings' );
define( 'ELQS_OPTION_DB_VERSION', 'elqs_db_version' );
define( 'ELQS_DB_VERSION', '1.0.0' );
define( 'ELQS_TABLE_SLUG', 'elqs_checks' );

register_activation_hook( ELQS_PLUGIN_FILE, 'elqs_activate_plugin' );

function elqs_activate_plugin() {
	elqs_create_tables();
	update_option( ELQS_OPTION_DB_VERSION, ELQS_DB_VERSION );
	add_option( ELQS_OPTION_SETTINGS, elqs_get_default_settings() );
}

add_action( 'plugins_loaded', 'elqs_maybe_upgrade_plugin' );

function elqs_maybe_upgrade_plugin() {
	if ( version_compare( (string) get_option( ELQS_OPTION_DB_VERSION, '0.0.0' ), ELQS_DB_VERSION, '<' ) ) {
		elqs_create_tables();
		update_option( ELQS_OPTION_DB_VERSION, ELQS_DB_VERSION );
	}
}

function elqs_get_table_name() {
	global $wpdb;

	return $wpdb->prefix . ELQS_TABLE_SLUG;
}

function elqs_create_tables() {
	global $wpdb;

	$table_name      = elqs_get_table_name();
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE {$table_name} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		email VARCHAR(190) NOT NULL,
		domain VARCHAR(190) NOT NULL DEFAULT '',
		status VARCHAR(30) NOT NULL DEFAULT 'unknown',
		risk VARCHAR(30) NOT NULL DEFAULT 'unknown',
		lead_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		quality_label VARCHAR(30) NOT NULL DEFAULT '',
		recommendation VARCHAR(120) NOT NULL DEFAULT '',
		is_valid TINYINT(1) NOT NULL DEFAULT 0,
		is_disposable TINYINT(1) NOT NULL DEFAULT 0,
		is_role_based TINYINT(1) NOT NULL DEFAULT 0,
		has_mx TINYINT(1) NOT NULL DEFAULT 0,
		is_catch_all TINYINT(1) NOT NULL DEFAULT 0,
		is_bot_suspected TINYINT(1) NOT NULL DEFAULT 0,
		source VARCHAR(40) NOT NULL DEFAULT 'manual',
		form_provider VARCHAR(40) NOT NULL DEFAULT '',
		ip_address VARCHAR(100) NOT NULL DEFAULT '',
		raw_response LONGTEXT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		KEY idx_email (email),
		KEY idx_domain (domain),
		KEY idx_status (status),
		KEY idx_score (lead_score),
		KEY idx_created_at (created_at)
	) {$charset_collate};";

	dbDelta( $sql );
}

function elqs_get_default_settings() {
	return array(
		'api_base_url'               => '',
		'api_key'                    => '',
		'request_timeout'            => 15,
		'frontend_validation'        => 1,
		'block_disposable'           => 1,
		'block_low_quality'          => 0,
		'low_quality_threshold'      => 45,
		'enable_smtp_verification'   => 0,
		'enable_catch_all_detection' => 1,
		'enable_gravatar_check'      => 0,
		'cf7_enabled'                => 1,
		'wpforms_enabled'            => 1,
		'elementor_enabled'          => 1,
		'gravity_forms_enabled'      => 1,
		'allowed_post_types'         => array( 'page', 'post' ),
	);
}

function elqs_get_settings() {
	$saved = get_option( ELQS_OPTION_SETTINGS, array() );

	return wp_parse_args( is_array( $saved ) ? $saved : array(), elqs_get_default_settings() );
}

function elqs_get_client_ip() {
	$keys = array( 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

	foreach ( $keys as $key ) {
		if ( empty( $_SERVER[ $key ] ) ) {
			continue;
		}

		$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
		$parts = array_map( 'trim', explode( ',', $value ) );

		if ( ! empty( $parts[0] ) ) {
			return substr( $parts[0], 0, 100 );
		}
	}

	return '';
}

function elqs_get_disposable_domains() {
	return array(
		'10minutemail.com',
		'guerrillamail.com',
		'mailinator.com',
		'temp-mail.org',
		'tempmail.com',
		'yopmail.com',
		'trashmail.com',
		'fakeinbox.com',
		'sharklasers.com',
		'dispostable.com',
	);
}

function elqs_get_role_prefixes() {
	return array(
		'admin',
		'administrator',
		'contact',
		'hello',
		'help',
		'hr',
		'info',
		'marketing',
		'no-reply',
		'noreply',
		'office',
		'sales',
		'support',
		'team',
		'webmaster',
	);
}

function elqs_validate_email_address( $email ) {
	$email = sanitize_email( $email );

	if ( empty( $email ) ) {
		return new WP_Error( 'invalid_email', __( 'Please enter a valid email address.', 'email-lead-quality-score' ) );
	}

	return $email;
}

function elqs_compute_quality_label( $score ) {
	if ( $score >= 80 ) {
		return __( 'High', 'email-lead-quality-score' );
	}

	if ( $score >= 55 ) {
		return __( 'Medium', 'email-lead-quality-score' );
	}

	return __( 'Low', 'email-lead-quality-score' );
}

function elqs_compute_recommendation( $score ) {
	if ( $score >= 80 ) {
		return __( 'Good lead', 'email-lead-quality-score' );
	}

	if ( $score >= 55 ) {
		return __( 'Review before outreach', 'email-lead-quality-score' );
	}

	return __( 'Flag as low quality', 'email-lead-quality-score' );
}

function elqs_compute_risk_label( $score, $is_valid, $is_disposable, $is_bot_suspected ) {
	if ( ! $is_valid || $is_disposable || $is_bot_suspected || $score < 45 ) {
		return 'high';
	}

	if ( $score < 75 ) {
		return 'medium';
	}

	return 'low';
}

function elqs_get_cached_result( $email ) {
	$cache_key = 'elqs_' . md5( strtolower( $email ) );
	$cached    = get_transient( $cache_key );

	return is_array( $cached ) ? $cached : null;
}

function elqs_set_cached_result( $email, $payload ) {
	$cache_key = 'elqs_' . md5( strtolower( $email ) );
	set_transient( $cache_key, $payload, HOUR_IN_SECONDS );
}

function elqs_check_mx_record( $domain ) {
	if ( empty( $domain ) ) {
		return false;
	}

	if ( function_exists( 'checkdnsrr' ) ) {
		return checkdnsrr( $domain, 'MX' );
	}

	return false;
}

function elqs_has_gravatar( $email ) {
	$hash = md5( strtolower( trim( $email ) ) );
	$url  = 'https://www.gravatar.com/avatar/' . $hash . '?d=404';

	$response = wp_remote_head(
		$url,
		array(
			'timeout' => 5,
		)
	);

	if ( is_wp_error( $response ) ) {
		return false;
	}

	return 200 === (int) wp_remote_retrieve_response_code( $response );
}

function elqs_should_flag_bot( $email, $ip_address ) {
	global $wpdb;

	$table_name     = elqs_get_table_name();
	$email_hits     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE email = %s", $email ) );
	$ip_hits        = 0;
	$suspicious_tld = preg_match( '/\.(xyz|top|click|monster|work)$/i', $email );

	if ( ! empty( $ip_address ) ) {
		$ip_hits = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE ip_address = %s AND created_at >= %s", $ip_address, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	}

	return ( $email_hits >= 3 ) || ( $ip_hits >= 10 ) || ! empty( $suspicious_tld );
}

function elqs_build_local_result( $email, $args = array() ) {
	$settings      = elqs_get_settings();
	$email         = strtolower( $email );
	$email_bits    = explode( '@', $email );
	$local_part    = isset( $email_bits[0] ) ? $email_bits[0] : '';
	$domain        = isset( $email_bits[1] ) ? $email_bits[1] : '';
	$ip_address    = elqs_get_client_ip();
	$is_valid      = (bool) is_email( $email );
	$has_mx        = $is_valid ? elqs_check_mx_record( $domain ) : false;
	$is_role       = in_array( $local_part, elqs_get_role_prefixes(), true );
	$is_disposable = in_array( $domain, elqs_get_disposable_domains(), true );
	$is_bot        = elqs_should_flag_bot( $email, $ip_address );
	$has_gravatar  = ! empty( $settings['enable_gravatar_check'] ) ? elqs_has_gravatar( $email ) : false;
	$is_catch_all  = ! empty( $settings['enable_catch_all_detection'] ) && $has_mx && ! $is_disposable && ! $is_bot ? (bool) apply_filters( 'elqs_catch_all_detection', false, $email, $domain, $args ) : false;
	$score         = 0;

	if ( $is_valid ) {
		$score += 40;
	}

	if ( $has_mx ) {
		$score += 20;
	}

	if ( ! $is_disposable ) {
		$score += 10;
	} else {
		$score -= 30;
	}

	if ( ! $is_role ) {
		$score += 10;
	} else {
		$score -= 10;
	}

	if ( preg_match( '/\.(com|org|net|in|co)$/i', $domain ) ) {
		$score += 10;
	}

	if ( $has_gravatar ) {
		$score += 10;
	}

	if ( $is_bot ) {
		$score -= 25;
	}

	if ( $is_catch_all ) {
		$score -= 5;
	}

	$score = max( 0, min( 100, $score ) );
	$risk  = elqs_compute_risk_label( $score, $is_valid, $is_disposable, $is_bot );
	$type  = $is_disposable ? 'disposable' : ( preg_match( '/(gmail|yahoo|hotmail|outlook)\./i', $domain ) ? 'personal' : 'business' );

	return array(
		'email'            => $email,
		'valid'            => $is_valid,
		'status'           => $is_valid ? 'valid' : 'invalid',
		'type'             => $type,
		'risk'             => $risk,
		'score'            => $score,
		'quality'          => elqs_compute_quality_label( $score ),
		'recommendation'   => elqs_compute_recommendation( $score ),
		'domain'           => $domain,
		'has_mx'           => $has_mx,
		'is_disposable'    => $is_disposable,
		'is_role_based'    => $is_role,
		'is_catch_all'     => $is_catch_all,
		'is_bot_suspected' => $is_bot,
		'provider'         => 'local',
	);
}

function elqs_request_remote_validation( $email, $args = array() ) {
	$settings = elqs_get_settings();
	$base_url = untrailingslashit( trim( (string) $settings['api_base_url'] ) );
	$api_key  = trim( (string) $settings['api_key'] );

	if ( '' === $base_url || '' === $api_key ) {
		return new WP_Error( 'missing_api', __( 'API credentials are not configured.', 'email-lead-quality-score' ) );
	}

	$request_args = array(
		'timeout' => max( 5, (int) $settings['request_timeout'] ),
		'headers' => array(
			'Accept'        => 'application/json',
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $api_key,
			'X-API-Key'     => $api_key,
		),
		'body'    => wp_json_encode(
			array(
				'email'                    => $email,
				'source'                   => isset( $args['source'] ) ? sanitize_key( $args['source'] ) : 'manual',
				'form_provider'            => isset( $args['form_provider'] ) ? sanitize_key( $args['form_provider'] ) : '',
				'enable_smtp_verification' => ! empty( $settings['enable_smtp_verification'] ),
				'enable_catch_all'         => ! empty( $settings['enable_catch_all_detection'] ),
			)
		),
	);

	$validate_response = wp_remote_post( $base_url . '/validate-email', $request_args );

	if ( is_wp_error( $validate_response ) ) {
		return $validate_response;
	}

	$validate_code = (int) wp_remote_retrieve_response_code( $validate_response );
	$validate_body = json_decode( wp_remote_retrieve_body( $validate_response ), true );

	if ( $validate_code >= 400 || ! is_array( $validate_body ) ) {
		return new WP_Error( 'invalid_validate_response', __( 'The validation API returned an unexpected response.', 'email-lead-quality-score' ) );
	}

	$score_response = wp_remote_post( $base_url . '/get-lead-score', $request_args );
	$score_body     = array();

	if ( ! is_wp_error( $score_response ) && (int) wp_remote_retrieve_response_code( $score_response ) < 400 ) {
		$decoded = json_decode( wp_remote_retrieve_body( $score_response ), true );
		if ( is_array( $decoded ) ) {
			$score_body = $decoded;
		}
	}

	$merged = array_merge( $validate_body, $score_body );

	return array(
		'email'            => $email,
		'valid'            => ! empty( $merged['valid'] ),
		'status'           => ! empty( $merged['valid'] ) ? 'valid' : ( ! empty( $merged['status'] ) ? sanitize_key( $merged['status'] ) : 'invalid' ),
		'type'             => ! empty( $merged['type'] ) ? sanitize_key( $merged['type'] ) : 'business',
		'risk'             => ! empty( $merged['risk'] ) ? sanitize_key( $merged['risk'] ) : 'medium',
		'score'            => isset( $merged['score'] ) ? max( 0, min( 100, (int) $merged['score'] ) ) : 0,
		'quality'          => isset( $merged['score'] ) ? elqs_compute_quality_label( (int) $merged['score'] ) : __( 'Low', 'email-lead-quality-score' ),
		'recommendation'   => isset( $merged['score'] ) ? elqs_compute_recommendation( (int) $merged['score'] ) : __( 'Flag as low quality', 'email-lead-quality-score' ),
		'domain'           => ! empty( $merged['domain'] ) ? sanitize_text_field( $merged['domain'] ) : substr( strrchr( $email, '@' ), 1 ),
		'has_mx'           => ! empty( $merged['has_mx'] ),
		'is_disposable'    => ! empty( $merged['is_disposable'] ),
		'is_role_based'    => ! empty( $merged['is_role_based'] ),
		'is_catch_all'     => ! empty( $merged['is_catch_all'] ),
		'is_bot_suspected' => ! empty( $merged['is_bot_suspected'] ),
		'provider'         => 'api',
		'credits'          => isset( $merged['credits'] ) ? (int) $merged['credits'] : null,
		'raw'              => $merged,
	);
}

function elqs_log_validation( $result, $args = array() ) {
	global $wpdb;

	$table_name = elqs_get_table_name();

	$wpdb->insert(
		$table_name,
		array(
			'email'            => sanitize_email( $result['email'] ),
			'domain'           => sanitize_text_field( $result['domain'] ),
			'status'           => sanitize_key( $result['status'] ),
			'risk'             => sanitize_key( $result['risk'] ),
			'lead_score'       => (int) $result['score'],
			'quality_label'    => sanitize_text_field( $result['quality'] ),
			'recommendation'   => sanitize_text_field( $result['recommendation'] ),
			'is_valid'         => ! empty( $result['valid'] ) ? 1 : 0,
			'is_disposable'    => ! empty( $result['is_disposable'] ) ? 1 : 0,
			'is_role_based'    => ! empty( $result['is_role_based'] ) ? 1 : 0,
			'has_mx'           => ! empty( $result['has_mx'] ) ? 1 : 0,
			'is_catch_all'     => ! empty( $result['is_catch_all'] ) ? 1 : 0,
			'is_bot_suspected' => ! empty( $result['is_bot_suspected'] ) ? 1 : 0,
			'source'           => isset( $args['source'] ) ? sanitize_key( $args['source'] ) : 'manual',
			'form_provider'    => isset( $args['form_provider'] ) ? sanitize_key( $args['form_provider'] ) : '',
			'ip_address'       => elqs_get_client_ip(),
			'raw_response'     => wp_json_encode( $result ),
			'created_at'       => current_time( 'mysql' ),
		),
		array(
			'%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s',
		)
	);
}

function elqs_validate_and_score_email( $email, $args = array() ) {
	$email = elqs_validate_email_address( $email );

	if ( is_wp_error( $email ) ) {
		return $email;
	}

	$cached = elqs_get_cached_result( $email );
	if ( $cached ) {
		return $cached;
	}

	$result = elqs_request_remote_validation( $email, $args );

	if ( is_wp_error( $result ) ) {
		$result = elqs_build_local_result( $email, $args );
	}

	$result = apply_filters( 'elqs_validation_result', $result, $email, $args );

	elqs_log_validation( $result, $args );
	elqs_set_cached_result( $email, $result );

	return $result;
}

function elqs_get_dashboard_stats() {
	global $wpdb;

	$table_name = elqs_get_table_name();
	$row        = $wpdb->get_row( "SELECT COUNT(*) AS total_checks, SUM(is_valid) AS valid_checks, SUM(CASE WHEN is_valid = 0 THEN 1 ELSE 0 END) AS invalid_checks, AVG(lead_score) AS average_score FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	return array(
		'total_checks'   => isset( $row->total_checks ) ? (int) $row->total_checks : 0,
		'valid_checks'   => isset( $row->valid_checks ) ? (int) $row->valid_checks : 0,
		'invalid_checks' => isset( $row->invalid_checks ) ? (int) $row->invalid_checks : 0,
		'average_score'  => isset( $row->average_score ) ? round( (float) $row->average_score, 1 ) : 0,
	);
}

function elqs_get_recent_checks( $limit = 20 ) {
	global $wpdb;

	$table_name = elqs_get_table_name();
	$limit      = max( 1, (int) $limit );

	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} ORDER BY created_at DESC, id DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function elqs_fetch_credit_balance() {
	$settings = elqs_get_settings();
	$base_url = untrailingslashit( trim( (string) $settings['api_base_url'] ) );
	$api_key  = trim( (string) $settings['api_key'] );

	if ( '' === $base_url || '' === $api_key ) {
		return null;
	}

	$response = wp_remote_get(
		$base_url . '/credits',
		array(
			'timeout' => max( 5, (int) $settings['request_timeout'] ),
			'headers' => array(
				'Accept'        => 'application/json',
				'Authorization' => 'Bearer ' . $api_key,
				'X-API-Key'     => $api_key,
			),
		)
	);

	if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) >= 400 ) {
		return null;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $body ) ) {
		return null;
	}

	return isset( $body['credits'] ) ? (int) $body['credits'] : null;
}

add_action( 'admin_menu', 'elqs_register_admin_pages' );

function elqs_register_admin_pages() {
	add_menu_page(
		__( 'Email Lead Score', 'email-lead-quality-score' ),
		__( 'Email Lead Score', 'email-lead-quality-score' ),
		'manage_options',
		'elqs-dashboard',
		'elqs_render_dashboard_page',
		'dashicons-email-alt',
		58
	);

	add_submenu_page(
		'elqs-dashboard',
		__( 'Dashboard', 'email-lead-quality-score' ),
		__( 'Dashboard', 'email-lead-quality-score' ),
		'manage_options',
		'elqs-dashboard',
		'elqs_render_dashboard_page'
	);

	add_submenu_page(
		'elqs-dashboard',
		__( 'Settings', 'email-lead-quality-score' ),
		__( 'Settings', 'email-lead-quality-score' ),
		'manage_options',
		'elqs-settings',
		'elqs_render_settings_page'
	);
}

add_action( 'admin_init', 'elqs_register_settings' );

function elqs_register_settings() {
	register_setting(
		'elqs_settings_group',
		ELQS_OPTION_SETTINGS,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'elqs_sanitize_settings',
			'default'           => elqs_get_default_settings(),
		)
	);
}

function elqs_sanitize_settings( $input ) {
	$defaults = elqs_get_default_settings();
	$input    = is_array( $input ) ? $input : array();

	return array(
		'api_base_url'               => esc_url_raw( trim( (string) ( $input['api_base_url'] ?? $defaults['api_base_url'] ) ) ),
		'api_key'                    => sanitize_text_field( $input['api_key'] ?? $defaults['api_key'] ),
		'request_timeout'            => max( 5, (int) ( $input['request_timeout'] ?? $defaults['request_timeout'] ) ),
		'frontend_validation'        => ! empty( $input['frontend_validation'] ) ? 1 : 0,
		'block_disposable'           => ! empty( $input['block_disposable'] ) ? 1 : 0,
		'block_low_quality'          => ! empty( $input['block_low_quality'] ) ? 1 : 0,
		'low_quality_threshold'      => max( 1, min( 100, (int) ( $input['low_quality_threshold'] ?? $defaults['low_quality_threshold'] ) ) ),
		'enable_smtp_verification'   => ! empty( $input['enable_smtp_verification'] ) ? 1 : 0,
		'enable_catch_all_detection' => ! empty( $input['enable_catch_all_detection'] ) ? 1 : 0,
		'enable_gravatar_check'      => ! empty( $input['enable_gravatar_check'] ) ? 1 : 0,
		'cf7_enabled'                => ! empty( $input['cf7_enabled'] ) ? 1 : 0,
		'wpforms_enabled'            => ! empty( $input['wpforms_enabled'] ) ? 1 : 0,
		'elementor_enabled'          => ! empty( $input['elementor_enabled'] ) ? 1 : 0,
		'gravity_forms_enabled'      => ! empty( $input['gravity_forms_enabled'] ) ? 1 : 0,
		'allowed_post_types'         => array_values(
			array_filter(
				array_map( 'sanitize_key', (array) ( $input['allowed_post_types'] ?? $defaults['allowed_post_types'] ) )
			)
		),
	);
}

add_action( 'admin_enqueue_scripts', 'elqs_enqueue_admin_assets' );

function elqs_enqueue_admin_assets( $hook ) {
	if ( false === strpos( $hook, 'elqs' ) ) {
		return;
	}

	wp_enqueue_style(
		'elqs-admin',
		ELQS_PLUGIN_URL . 'assets/css/admin.css',
		array(),
		ELQS_VERSION
	);
}

function elqs_render_dashboard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-lead-quality-score' ) );
	}

	$stats         = elqs_get_dashboard_stats();
	$recent_checks = elqs_get_recent_checks();
	$credits       = elqs_fetch_credit_balance();
	?>
	<div class="wrap elqs-wrap">
		<h1><?php esc_html_e( 'Email Validation + Lead Quality Score', 'email-lead-quality-score' ); ?></h1>
		<p class="elqs-intro"><?php esc_html_e( 'Validate emails, score leads from 0 to 100, detect suspicious signups, and monitor SaaS credit usage from one dashboard.', 'email-lead-quality-score' ); ?></p>

		<div class="elqs-grid">
			<div class="elqs-card">
				<span class="elqs-label"><?php esc_html_e( 'Total Emails Checked', 'email-lead-quality-score' ); ?></span>
				<strong><?php echo esc_html( $stats['total_checks'] ); ?></strong>
			</div>
			<div class="elqs-card">
				<span class="elqs-label"><?php esc_html_e( 'Valid Emails', 'email-lead-quality-score' ); ?></span>
				<strong><?php echo esc_html( $stats['valid_checks'] ); ?></strong>
			</div>
			<div class="elqs-card">
				<span class="elqs-label"><?php esc_html_e( 'Invalid Emails', 'email-lead-quality-score' ); ?></span>
				<strong><?php echo esc_html( $stats['invalid_checks'] ); ?></strong>
			</div>
			<div class="elqs-card">
				<span class="elqs-label"><?php esc_html_e( 'Average Lead Score', 'email-lead-quality-score' ); ?></span>
				<strong><?php echo esc_html( $stats['average_score'] ); ?>/100</strong>
			</div>
			<div class="elqs-card">
				<span class="elqs-label"><?php esc_html_e( 'API Credits', 'email-lead-quality-score' ); ?></span>
				<strong><?php echo null !== $credits ? esc_html( $credits ) : esc_html__( 'Not available', 'email-lead-quality-score' ); ?></strong>
			</div>
		</div>

		<div class="elqs-panel">
			<div class="elqs-panel-header">
				<div>
					<h2><?php esc_html_e( 'Manual Validation Test', 'email-lead-quality-score' ); ?></h2>
					<p><?php esc_html_e( 'Use this for quick checks while testing your SaaS connection and scoring rules.', 'email-lead-quality-score' ); ?></p>
				</div>
			</div>
			<form class="elqs-manual-check" id="elqs-manual-check">
				<input type="email" id="elqs-manual-email" placeholder="name@company.com" required />
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Validate Email', 'email-lead-quality-score' ); ?></button>
				<span class="spinner" style="float:none;"></span>
			</form>
			<div id="elqs-manual-result" class="elqs-manual-result"></div>
		</div>

		<div class="elqs-panel">
			<div class="elqs-panel-header">
				<div>
					<h2><?php esc_html_e( 'Recent Checks', 'email-lead-quality-score' ); ?></h2>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="elqs_export_csv" />
					<?php wp_nonce_field( 'elqs_export_csv', 'elqs_export_csv_nonce' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Export CSV', 'email-lead-quality-score' ); ?></button>
				</form>
			</div>

			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Email', 'email-lead-quality-score' ); ?></th>
						<th><?php esc_html_e( 'Status', 'email-lead-quality-score' ); ?></th>
						<th><?php esc_html_e( 'Risk', 'email-lead-quality-score' ); ?></th>
						<th><?php esc_html_e( 'Score', 'email-lead-quality-score' ); ?></th>
						<th><?php esc_html_e( 'Source', 'email-lead-quality-score' ); ?></th>
						<th><?php esc_html_e( 'Date', 'email-lead-quality-score' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $recent_checks ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'No email checks yet.', 'email-lead-quality-score' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $recent_checks as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row->email ); ?></td>
								<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
								<td><?php echo esc_html( ucfirst( $row->risk ) ); ?></td>
								<td><?php echo esc_html( $row->lead_score ); ?>/100</td>
								<td><?php echo esc_html( $row->source ); ?></td>
								<td><?php echo esc_html( $row->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}

function elqs_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'email-lead-quality-score' ) );
	}

	$settings   = elqs_get_settings();
	$post_types = get_post_types( array( 'public' => true ), 'objects' );
	?>
	<div class="wrap elqs-wrap">
		<h1><?php esc_html_e( 'Email Lead Score Settings', 'email-lead-quality-score' ); ?></h1>
		<form method="post" action="options.php" class="elqs-settings-form">
			<?php settings_fields( 'elqs_settings_group' ); ?>
			<div class="elqs-panel">
				<h2><?php esc_html_e( 'SaaS API', 'email-lead-quality-score' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="elqs_api_base_url"><?php esc_html_e( 'API Base URL', 'email-lead-quality-score' ); ?></label></th>
						<td><input name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[api_base_url]" id="elqs_api_base_url" type="url" class="regular-text" value="<?php echo esc_attr( $settings['api_base_url'] ); ?>" placeholder="https://api.yourdomain.com" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elqs_api_key"><?php esc_html_e( 'API Key', 'email-lead-quality-score' ); ?></label></th>
						<td><input name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[api_key]" id="elqs_api_key" type="text" class="regular-text" value="<?php echo esc_attr( $settings['api_key'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elqs_request_timeout"><?php esc_html_e( 'Request Timeout', 'email-lead-quality-score' ); ?></label></th>
						<td><input name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[request_timeout]" id="elqs_request_timeout" type="number" min="5" max="60" value="<?php echo esc_attr( $settings['request_timeout'] ); ?>" /> <?php esc_html_e( 'seconds', 'email-lead-quality-score' ); ?></td>
					</tr>
				</table>
			</div>

			<div class="elqs-panel">
				<h2><?php esc_html_e( 'Validation Rules', 'email-lead-quality-score' ); ?></h2>
				<fieldset>
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[frontend_validation]" value="1" <?php checked( $settings['frontend_validation'], 1 ); ?> /> <?php esc_html_e( 'Enable AJAX real-time validation on frontend email fields', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[block_disposable]" value="1" <?php checked( $settings['block_disposable'], 1 ); ?> /> <?php esc_html_e( 'Block disposable email addresses', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[block_low_quality]" value="1" <?php checked( $settings['block_low_quality'], 1 ); ?> /> <?php esc_html_e( 'Block low-quality leads below the threshold', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[enable_smtp_verification]" value="1" <?php checked( $settings['enable_smtp_verification'], 1 ); ?> /> <?php esc_html_e( 'Request SMTP verification from SaaS API', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[enable_catch_all_detection]" value="1" <?php checked( $settings['enable_catch_all_detection'], 1 ); ?> /> <?php esc_html_e( 'Enable catch-all detection flag', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[enable_gravatar_check]" value="1" <?php checked( $settings['enable_gravatar_check'], 1 ); ?> /> <?php esc_html_e( 'Use Gravatar presence as a scoring signal', 'email-lead-quality-score' ); ?></label>
				</fieldset>
				<p>
					<label for="elqs_low_quality_threshold"><?php esc_html_e( 'Low-quality threshold', 'email-lead-quality-score' ); ?></label>
					<input name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[low_quality_threshold]" id="elqs_low_quality_threshold" type="number" min="1" max="100" value="<?php echo esc_attr( $settings['low_quality_threshold'] ); ?>" />
				</p>
			</div>

			<div class="elqs-panel">
				<h2><?php esc_html_e( 'Form Integrations', 'email-lead-quality-score' ); ?></h2>
				<fieldset>
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[cf7_enabled]" value="1" <?php checked( $settings['cf7_enabled'], 1 ); ?> /> <?php esc_html_e( 'Contact Form 7', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[wpforms_enabled]" value="1" <?php checked( $settings['wpforms_enabled'], 1 ); ?> /> <?php esc_html_e( 'WPForms', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[elementor_enabled]" value="1" <?php checked( $settings['elementor_enabled'], 1 ); ?> /> <?php esc_html_e( 'Elementor Forms', 'email-lead-quality-score' ); ?></label><br />
					<label><input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[gravity_forms_enabled]" value="1" <?php checked( $settings['gravity_forms_enabled'], 1 ); ?> /> <?php esc_html_e( 'Gravity Forms', 'email-lead-quality-score' ); ?></label>
				</fieldset>
			</div>

			<div class="elqs-panel">
				<h2><?php esc_html_e( 'Frontend Targeting', 'email-lead-quality-score' ); ?></h2>
				<p><?php esc_html_e( 'Load validation on these public post types.', 'email-lead-quality-score' ); ?></p>
				<?php foreach ( $post_types as $post_type ) : ?>
					<label class="elqs-checkbox-inline">
						<input type="checkbox" name="<?php echo esc_attr( ELQS_OPTION_SETTINGS ); ?>[allowed_post_types][]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( $post_type->name, $settings['allowed_post_types'], true ) ); ?> />
						<?php echo esc_html( $post_type->labels->singular_name ); ?>
					</label>
				<?php endforeach; ?>
			</div>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_elqs_export_csv', 'elqs_export_csv' );

function elqs_export_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to export leads.', 'email-lead-quality-score' ) );
	}

	check_admin_referer( 'elqs_export_csv', 'elqs_export_csv_nonce' );

	$rows = elqs_get_recent_checks( 5000 );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=email-lead-score-export-' . gmdate( 'Y-m-d-H-i-s' ) . '.csv' );

	$output = fopen( 'php://output', 'w' );
	fputcsv( $output, array( 'Email', 'Domain', 'Status', 'Risk', 'Score', 'Quality', 'Recommendation', 'Source', 'Provider', 'Valid', 'Disposable', 'Role Based', 'Catch All', 'Bot Suspected', 'Date' ) );

	foreach ( $rows as $row ) {
		$raw = json_decode( (string) $row->raw_response, true );

		fputcsv(
			$output,
			array(
				$row->email,
				$row->domain,
				$row->status,
				$row->risk,
				$row->lead_score,
				$row->quality_label,
				$row->recommendation,
				$row->source,
				is_array( $raw ) && ! empty( $raw['provider'] ) ? $raw['provider'] : '',
				$row->is_valid,
				$row->is_disposable,
				$row->is_role_based,
				$row->is_catch_all,
				$row->is_bot_suspected,
				$row->created_at,
			)
		);
	}

	fclose( $output );
	exit;
}

add_action( 'wp_enqueue_scripts', 'elqs_enqueue_frontend_assets' );

function elqs_enqueue_frontend_assets() {
	if ( is_admin() ) {
		return;
	}

	$settings = elqs_get_settings();

	if ( empty( $settings['frontend_validation'] ) ) {
		return;
	}

	if ( is_singular() ) {
		$post_type = get_post_type();
		if ( $post_type && ! in_array( $post_type, (array) $settings['allowed_post_types'], true ) ) {
			return;
		}
	}

	wp_enqueue_style(
		'elqs-frontend',
		ELQS_PLUGIN_URL . 'assets/css/frontend.css',
		array(),
		ELQS_VERSION
	);

	wp_enqueue_script(
		'elqs-frontend',
		ELQS_PLUGIN_URL . 'assets/js/frontend.js',
		array( 'jquery' ),
		ELQS_VERSION,
		true
	);

	wp_localize_script(
		'elqs-frontend',
		'elqsFrontend',
		array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'elqs_validate_email' ),
			'messages' => array(
				'checking' => __( 'Checking email quality...', 'email-lead-quality-score' ),
				'valid'    => __( 'Valid email', 'email-lead-quality-score' ),
				'risky'    => __( 'Risky email', 'email-lead-quality-score' ),
				'invalid'  => __( 'Invalid email', 'email-lead-quality-score' ),
			),
		)
	);
}

add_action( 'admin_footer', 'elqs_render_admin_manual_script' );

function elqs_render_admin_manual_script() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || 'toplevel_page_elqs-dashboard' !== $screen->id ) {
		return;
	}
	?>
	<script>
	jQuery(function($){
		$('#elqs-manual-check').on('submit', function(e){
			e.preventDefault();
			var $form = $(this);
			var $spinner = $form.find('.spinner');
			var $result = $('#elqs-manual-result');
			$spinner.addClass('is-active');
			$result.html('');
			$.post(ajaxurl, {
				action: 'elqs_validate_email',
				nonce: '<?php echo esc_js( wp_create_nonce( 'elqs_validate_email' ) ); ?>',
				email: $('#elqs-manual-email').val(),
				source: 'admin_test'
			}).done(function(response){
				if (!response.success) {
					$result.html('<div class="notice notice-error inline"><p>' + (response.data && response.data.message ? response.data.message : 'Validation failed.') + '</p></div>');
					return;
				}
				var data = response.data;
				$result.html(
					'<div class="elqs-result-card">' +
					'<p><strong>Email:</strong> ' + data.email + '</p>' +
					'<p><strong>Status:</strong> ' + data.status + '</p>' +
					'<p><strong>Type:</strong> ' + data.type + '</p>' +
					'<p><strong>Risk:</strong> ' + data.risk + '</p>' +
					'<p><strong>Score:</strong> ' + data.score + '/100</p>' +
					'<p><strong>Quality:</strong> ' + data.quality + '</p>' +
					'<p><strong>Recommendation:</strong> ' + data.recommendation + '</p>' +
					'</div>'
				);
			}).always(function(){
				$spinner.removeClass('is-active');
			});
		});
	});
	</script>
	<?php
}

add_action( 'wp_ajax_elqs_validate_email', 'elqs_ajax_validate_email' );
add_action( 'wp_ajax_nopriv_elqs_validate_email', 'elqs_ajax_validate_email' );

function elqs_ajax_validate_email() {
	check_ajax_referer( 'elqs_validate_email', 'nonce' );

	$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'frontend_ajax';

	$result = elqs_validate_and_score_email(
		$email,
		array(
			'source'        => $source,
			'form_provider' => isset( $_POST['form_provider'] ) ? sanitize_key( wp_unslash( $_POST['form_provider'] ) ) : '',
		)
	);

	if ( is_wp_error( $result ) ) {
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
			),
			400
		);
	}

	wp_send_json_success( $result );
}

function elqs_should_block_result( $result ) {
	$settings = elqs_get_settings();

	if ( ! empty( $settings['block_disposable'] ) && ! empty( $result['is_disposable'] ) ) {
		return true;
	}

	if ( ! empty( $settings['block_low_quality'] ) && (int) $result['score'] < (int) $settings['low_quality_threshold'] ) {
		return true;
	}

	return false;
}

function elqs_get_block_message( $result ) {
	if ( ! empty( $result['is_disposable'] ) ) {
		return __( 'Disposable email addresses are not allowed.', 'email-lead-quality-score' );
	}

	return __( 'This email address has been flagged as a low-quality lead.', 'email-lead-quality-score' );
}

add_filter( 'wpcf7_validate_email*', 'elqs_validate_cf7_email', 10, 2 );
add_filter( 'wpcf7_validate_email', 'elqs_validate_cf7_email', 10, 2 );

function elqs_validate_cf7_email( $result, $tag ) {
	$settings = elqs_get_settings();

	if ( empty( $settings['cf7_enabled'] ) || ! isset( $tag->name ) ) {
		return $result;
	}

	$submission = class_exists( 'WPCF7_Submission' ) ? WPCF7_Submission::get_instance() : null;
	$data       = $submission ? $submission->get_posted_data() : $_POST;
	$email      = isset( $data[ $tag->name ] ) ? sanitize_email( wp_unslash( $data[ $tag->name ] ) ) : '';

	if ( empty( $email ) ) {
		return $result;
	}

	$validated = elqs_validate_and_score_email(
		$email,
		array(
			'source'        => 'form_submit',
			'form_provider' => 'contact_form_7',
		)
	);

	if ( ! is_wp_error( $validated ) && elqs_should_block_result( $validated ) ) {
		$result->invalidate( $tag, elqs_get_block_message( $validated ) );
	}

	return $result;
}

add_filter( 'wpforms_process_validate_email', 'elqs_validate_wpforms_email', 10, 4 );

function elqs_validate_wpforms_email( $field_id, $field_submit, $form_data, $fields ) {
	$settings = elqs_get_settings();

	if ( empty( $settings['wpforms_enabled'] ) || empty( $field_submit ) ) {
		return;
	}

	$result = elqs_validate_and_score_email(
		$field_submit,
		array(
			'source'        => 'form_submit',
			'form_provider' => 'wpforms',
		)
	);

	if ( ! is_wp_error( $result ) && elqs_should_block_result( $result ) && class_exists( 'WPForms_Processes' ) && function_exists( 'wpforms' ) ) {
		wpforms()->get( 'process' )->errors[ $form_data['id'] ][ $field_id ] = elqs_get_block_message( $result );
	}
}

add_action( 'elementor_pro/forms/validation/email', 'elqs_validate_elementor_email', 10, 3 );

function elqs_validate_elementor_email( $field, $record, $ajax_handler ) {
	$settings = elqs_get_settings();

	if ( empty( $settings['elementor_enabled'] ) ) {
		return;
	}

	$email = isset( $field['value'] ) ? sanitize_email( $field['value'] ) : '';

	if ( empty( $email ) ) {
		return;
	}

	$result = elqs_validate_and_score_email(
		$email,
		array(
			'source'        => 'form_submit',
			'form_provider' => 'elementor',
		)
	);

	if ( ! is_wp_error( $result ) && elqs_should_block_result( $result ) ) {
		$ajax_handler->add_error( $field['id'], elqs_get_block_message( $result ) );
	}
}

add_filter( 'gform_field_validation', 'elqs_validate_gravity_forms_email', 10, 4 );

function elqs_validate_gravity_forms_email( $validation_result, $value, $form, $field ) {
	$settings = elqs_get_settings();

	if ( empty( $settings['gravity_forms_enabled'] ) || 'email' !== $field->type || empty( $value ) ) {
		return $validation_result;
	}

	$result = elqs_validate_and_score_email(
		$value,
		array(
			'source'        => 'form_submit',
			'form_provider' => 'gravity_forms',
		)
	);

	if ( ! is_wp_error( $result ) && elqs_should_block_result( $result ) ) {
		$validation_result['is_valid'] = false;
		$validation_result['message']  = elqs_get_block_message( $result );
	}

	return $validation_result;
}

add_shortcode( 'elqs_email_checker', 'elqs_render_checker_shortcode' );

function elqs_render_checker_shortcode() {
	ob_start();
	?>
	<div class="elqs-checker-widget">
		<label for="elqs-widget-email"><?php esc_html_e( 'Check email quality', 'email-lead-quality-score' ); ?></label>
		<div class="elqs-inline-form">
			<input type="email" id="elqs-widget-email" class="elqs-email-input" placeholder="name@company.com" />
			<button type="button" class="elqs-check-button"><?php esc_html_e( 'Check', 'email-lead-quality-score' ); ?></button>
		</div>
		<div class="elqs-live-feedback" aria-live="polite"></div>
	</div>
	<?php
	return ob_get_clean();
}
