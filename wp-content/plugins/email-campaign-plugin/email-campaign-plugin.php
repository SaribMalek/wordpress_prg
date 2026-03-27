<?php
/**
 * Plugin Name: Email Campaign CSV Manager
 * Plugin URI: https://example.com/
 * Description: Import campaign contacts from CSV, send tracked email batches, and export campaign reports from WordPress admin.
 * Version: 1.0.0
 * Author: Vivan Web Solution
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: email-campaign-csv-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ECCM_VERSION', '1.0.0' );
define( 'ECCM_TEMPLATE_LAYOUT_VERSION', '1.7' );
define( 'ECCM_PLUGIN_FILE', __FILE__ );
define( 'ECCM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ECCM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ECCM_TABLE_SLUG', 'email_campaign' );
define( 'ECCM_OPTION_TEMPLATE', 'eccm_email_template' );
define( 'ECCM_OPTION_TEMPLATES', 'eccm_email_templates' );
define( 'ECCM_OPTION_SELECTED_TEMPLATE', 'eccm_selected_template_id' );
define( 'ECCM_OPTION_SETTINGS', 'eccm_plugin_settings' );
define( 'ECCM_NOTICE_KEY', 'eccm_admin_notice' );
define( 'ECCM_STANDARD_SUBJECT', 'Regarding Web Development Services' );

require_once ECCM_PLUGIN_DIR . 'includes/database.php';
require_once ECCM_PLUGIN_DIR . 'includes/csv-import.php';
require_once ECCM_PLUGIN_DIR . 'includes/csv-export.php';
require_once ECCM_PLUGIN_DIR . 'includes/email-sender.php';
require_once ECCM_PLUGIN_DIR . 'admin/dashboard.php';
require_once ECCM_PLUGIN_DIR . 'admin/ajax-handler.php';

register_activation_hook( ECCM_PLUGIN_FILE, 'eccm_activate_plugin' );

function eccm_activate_plugin() {
	eccm_create_database_table();
	update_option( 'eccm_db_version', '1.2' );
	eccm_maybe_upgrade_templates();
}

/**
 * Runs dbDelta on admin_init when the stored DB version is behind the current one.
 * This adds any missing indexes or column changes to existing installs without
 * requiring the user to deactivate and reactivate the plugin.
 */
function eccm_maybe_upgrade_database() {
	if ( version_compare( (string) get_option( 'eccm_db_version', '1.0' ), '1.2', '<' ) ) {
		eccm_create_database_table();
		update_option( 'eccm_db_version', '1.2' );
	}
}
add_action( 'admin_init', 'eccm_maybe_upgrade_database', 4 );

function eccm_get_table_name() {
	global $wpdb;

	return $wpdb->prefix . ECCM_TABLE_SLUG;
}

function eccm_set_admin_notice( $type, $message ) {
	set_transient(
		ECCM_NOTICE_KEY,
		array(
			'type'    => sanitize_key( $type ),
			'message' => wp_kses_post( $message ),
		),
		60
	);
}

function eccm_get_admin_notice() {
	$notice = get_transient( ECCM_NOTICE_KEY );

	if ( false !== $notice ) {
		delete_transient( ECCM_NOTICE_KEY );
	}

	return $notice;
}

function eccm_get_campaign_stats() {
	global $wpdb;

	$table = eccm_get_table_name();

	$row = $wpdb->get_row( "SELECT COUNT(*) AS total, SUM(email_sent_flag) AS sent, SUM(email_opened_flag) AS opened FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	return array(
		'total'  => isset( $row->total ) ? (int) $row->total : 0,
		'sent'   => isset( $row->sent ) ? (int) $row->sent : 0,
		'opened' => isset( $row->opened ) ? (int) $row->opened : 0,
	);
}

function eccm_get_all_campaign_records() {
	global $wpdb;

	$table = eccm_get_table_name();

	return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC, id DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eccm_prepare_query( $sql, $params = array() ) {
	global $wpdb;

	if ( empty( $params ) ) {
		return $sql;
	}

	return call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $sql ), $params ) );
}

function eccm_get_campaign_records_page( $args = array() ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'start'    => 0,
			'length'   => 10,
			'search'   => '',
			'order_by' => 'created_at',
			'order'    => 'ASC',
		)
	);

	$table            = eccm_get_table_name();
	$start      = max( 0, (int) $args['start'] );
	$show_all   = ( -1 === (int) $args['length'] ); // DataTables sends -1 for "All"
	$length     = $show_all ? PHP_INT_MAX : max( 1, (int) $args['length'] );
	$search           = trim( (string) $args['search'] );
	$allowed_order_by = array(
		'id'                => 'id',
		'name'              => 'name',
		'email'             => 'email',
		'company'           => 'company',
		'email_sent_flag'   => 'email_sent_flag',
		'email_valid_flag'  => 'email_valid_flag',
		'email_opened_flag' => 'email_opened_flag',
		'sent_time'         => 'sent_time',
		'open_time'         => 'open_time',
		'created_at'        => 'created_at',
	);
	$order_by          = isset( $allowed_order_by[ $args['order_by'] ] ) ? $allowed_order_by[ $args['order_by'] ] : 'created_at';
	$order             = 'DESC' === strtoupper( (string) $args['order'] ) ? 'DESC' : 'ASC';
	$where_sql         = '';
	$where_params      = array();

	if ( '' !== $search ) {
		$like         = '%' . $wpdb->esc_like( $search ) . '%';
		$where_sql    = " WHERE (CAST(id AS CHAR) LIKE %s OR name LIKE %s OR email LIKE %s OR company LIKE %s OR CASE WHEN email_valid_flag = 0 THEN CONCAT('invalid ', COALESCE(email_validation_status, '')) WHEN email_sent_flag = 1 THEN 'sent delivered success yes' ELSE 'pending not sent no' END LIKE %s OR CASE WHEN email_opened_flag = 1 THEN 'opened open yes' ELSE 'not opened unopened no' END LIKE %s OR COALESCE(sent_time, '') LIKE %s OR COALESCE(open_time, '') LIKE %s OR COALESCE(created_at, '') LIKE %s)";
		$where_params = array_fill( 0, 9, $like );
	}

	$total_count_sql    = "SELECT COUNT(*) FROM {$table}";
	$filtered_count_sql = "SELECT COUNT(*) FROM {$table}{$where_sql}";

	$total_count    = (int) $wpdb->get_var( $total_count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$filtered_count = (int) $wpdb->get_var( eccm_prepare_query( $filtered_count_sql, $where_params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	if ( $show_all ) {
		// No LIMIT/OFFSET — return every matching record.
		$records_sql = "SELECT * FROM {$table}{$where_sql} ORDER BY {$order_by} {$order}, id ASC"; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$records     = $wpdb->get_results( eccm_prepare_query( $records_sql, $where_params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	} else {
		$records_sql = "SELECT * FROM {$table}{$where_sql} ORDER BY {$order_by} {$order}, id ASC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$records     = $wpdb->get_results( eccm_prepare_query( $records_sql, array_merge( $where_params, array( $length, $start ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	return array(
		'total'    => $total_count,
		'filtered' => $filtered_count,
		'records'  => $records,
	);
}

function eccm_get_default_settings() {
	return array(
		'batch_limit'        => 20,
		'batch_pause_ms'     => 250,
		'default_preview'    => 'desktop',
		'standard_subject'   => ECCM_STANDARD_SUBJECT,
		'smtp_host'          => '',
		'smtp_port'          => 587,
		'smtp_user'          => '',
		'smtp_pass'          => '',
		'smtp_from'          => get_bloginfo( 'admin_email' ),
		'smtp_from_name'     => get_bloginfo( 'name' ),
		'smtp_reply_to'      => '',
		'smtp_use_tls'       => true,
		'smtp_use_ssl'       => false,
		'meeting_url'        => 'https://calendly.com/nirav-patel-vivanwebsolution/30min',
		'goodfirms_url'      => 'https://www.goodfirms.co/company/vivan-web-solution-pvt-ltd',
		'upwork_url'         => 'https://www.upwork.com/ag/vivan/',
		'clutch_url'         => 'https://clutch.co/profile/vivan-web-solution#highlights',
		'facebook_url'       => 'https://www.facebook.com/VivanWebSolution/',
		'instagram_url'      => 'https://www.instagram.com/vivanweb/?hl=en',
		'linkedin_url'       => 'https://www.linkedin.com/company/vivan-websolution-pvt-ltd/',
		'portfolio_url'      => 'https://vivanwebsolution.com/portfolio/',
		'brochure_url'       => 'https://vivanwebsolution.com/vivanwebsolution.pdf',
		'website_url'        => 'https://vivanwebsolution.com/',
		'unsubscribe_url'    => 'https://vivanwebsolution.com/unsubscribe/?id={id}',
	);
}

function eccm_get_settings() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}

	$saved   = get_option( ECCM_OPTION_SETTINGS, array() );
	$cache   = wp_parse_args( is_array( $saved ) ? $saved : array(), eccm_get_default_settings() );

	return $cache;
}

function eccm_get_setting( $key, $default = null ) {
	$settings = eccm_get_settings();

	if ( array_key_exists( $key, $settings ) ) {
		return $settings[ $key ];
	}

	return $default;
}

function eccm_get_batch_limit() {
	$limit = (int) eccm_get_setting( 'batch_limit', 50 );

	return max( 1, min( 500, $limit ) );
}

function eccm_get_batch_pause_ms() {
	$pause = (int) eccm_get_setting( 'batch_pause_ms', 250 );

	return max( 0, min( 10000, $pause ) );
}

function eccm_sanitize_email_html( $html ) {
	if ( current_user_can( 'unfiltered_html' ) ) {
		return $html;
	}

	$allowed = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
			'style'  => true,
		),
		'br'     => array(),
		'h1'     => array(
			'style' => true,
			'class' => true,
			'align' => true,
		),
		'h2'     => array(
			'style' => true,
			'class' => true,
			'align' => true,
		),
		'h3'     => array(
			'style' => true,
			'class' => true,
			'align' => true,
		),
		'h4'     => array(
			'style' => true,
			'class' => true,
			'align' => true,
		),
		'hr'     => array(
			'style' => true,
		),
		'div'    => array(
			'style' => true,
			'align' => true,
			'class' => true,
		),
		'em'     => array(),
		'img'    => array(
			'src'    => true,
			'alt'    => true,
			'width'  => true,
			'height' => true,
			'style'  => true,
		),
		'p'      => array(
			'style' => true,
			'align' => true,
			'class' => true,
		),
		'span'   => array(
			'style' => true,
			'class' => true,
		),
		'ul'     => array(
			'style' => true,
			'class' => true,
		),
		'ol'     => array(
			'style' => true,
			'class' => true,
		),
		'li'     => array(
			'style' => true,
			'class' => true,
		),
		'strong' => array(
			'style' => true,
		),
		'table'  => array(
			'role'        => true,
			'cellpadding' => true,
			'cellspacing' => true,
			'width'       => true,
			'style'       => true,
			'align'       => true,
		),
		'tbody'  => array(),
		'td'     => array(
			'style'       => true,
			'align'       => true,
			'valign'      => true,
			'width'       => true,
			'colspan'     => true,
			'rowspan'     => true,
			'cellpadding' => true,
			'cellspacing' => true,
		),
		'tr'     => array(
			'style' => true,
		),
	);

	return wp_kses( $html, $allowed );
}

function eccm_get_vivan_email_template_html( $config ) {
	$settings = eccm_get_settings();

	$config = wp_parse_args(
		$config,
		array(
			'accent'             => '#2563eb',
			'light_bg'           => '#ffffff',
			'panel_bg'           => '#ffffff',
			'headline_color'     => '#333333',
			'body_color'         => '#334155',
			'muted_color'        => '#7a8699',
			'headline_font'      => 'Tahoma, Geneva, sans-serif',
			'body_font'          => 'Verdana, Geneva, sans-serif',
			'meeting_label'      => '📅 YOU CAN SCHEDULE A MEETING WITH ME ON :',
			'intro_box'          => 'I hope this email finds you well.',
			'company_box'        => 'We represent <strong style="color:#ecc3ac;">Vivan Web Solution Pvt. Ltd.</strong>, an innovative IT and Web Development company based in India, specializing in building high-quality and scalable web applications. With <strong style="color:#ecc3ac;">10+ years of experience</strong>, we have successfully delivered projects for clients across <strong style="color:#ecc3ac;">20+ countries</strong>.',
			'services_box'       => 'Our team of <strong style="color:#ecc3ac;">25+ skilled developers</strong> focuses on delivering reliable, high-performance solutions while connecting some of India&#39;s top tech talent with global businesses. We work with modern technologies including <strong style="color:#ecc3ac;">PHP, Laravel, Symfony, Node.js, React, Vue, and AI-driven solutions</strong>.',
			'closing_box'        => 'We would be excited to collaborate with you and help build a powerful, scalable web application that meets your business goals and exceeds expectations.',
			'closing_box_2'      => 'We would be happy to discuss your requirements and explore how we can support your project.',
			'meeting_button'     => 'Schedule a Meeting',
			'meeting_url'        => (string) $settings['meeting_url'],
			'reviews_label'      => '⭐ Discover What Our Clients Say',
			'social_label'       => '🔗 Connect With Us On Social Media',
			'footer_note'        => 'If our services intrigue you, please don\'t hesitate to <a href="mailto:sales@vivanwebsolution.com" style="color:%1$s;text-decoration:none;font-weight:700;">contact us</a> for further discussion.<br />We are excited to hear from you.',
			'portfolio_button'   => 'Discover Our Portfolio',
			'brochure_button'    => 'Company Brochure',
			'website_button'     => 'Visit Our Website',
			'unsubscribe_button' => 'Unsubscribe',
			'goodfirms_url'      => (string) $settings['goodfirms_url'],
			'upwork_url'         => (string) $settings['upwork_url'],
			'clutch_url'         => (string) $settings['clutch_url'],
			'facebook_url'       => (string) $settings['facebook_url'],
			'instagram_url'      => (string) $settings['instagram_url'],
			'linkedin_url'       => (string) $settings['linkedin_url'],
			'portfolio_url'      => (string) $settings['portfolio_url'],
			'brochure_url'       => (string) $settings['brochure_url'],
			'website_url'        => (string) $settings['website_url'],
			'unsubscribe_url'    => (string) $settings['unsubscribe_url'],
		)
	);

	$vivan_logo     = esc_url( ECCM_PLUGIN_URL . 'assets/images/vivan.png' );
	$goodfirms_logo = esc_url( ECCM_PLUGIN_URL . 'assets/images/goodfirms.png' );
	$upwork_logo    = esc_url( ECCM_PLUGIN_URL . 'assets/images/upwork.png' );
	$clutch_logo    = esc_url( ECCM_PLUGIN_URL . 'assets/images/clutch.png' );
	$facebook_logo  = esc_url( ECCM_PLUGIN_URL . 'assets/images/facebook.png' );
	$instagram_logo = esc_url( ECCM_PLUGIN_URL . 'assets/images/instagram.png' );
	$linkedin_logo  = esc_url( ECCM_PLUGIN_URL . 'assets/images/linkedin.png' );
	$accent         = esc_attr( $config['accent'] );
	$light_bg       = esc_attr( $config['light_bg'] );
	$panel_bg       = esc_attr( $config['panel_bg'] );
	$headline_color = esc_attr( $config['headline_color'] );
	$body_color     = esc_attr( $config['body_color'] );
	$muted_color    = esc_attr( $config['muted_color'] );
	$headline_font  = esc_attr( $config['headline_font'] );
	$body_font      = esc_attr( $config['body_font'] );
	$footer_note    = sprintf( $config['footer_note'], $accent );
	$meeting_url    = esc_url( $config['meeting_url'] );
	$goodfirms_url  = esc_url( $config['goodfirms_url'] );
	$upwork_url     = esc_url( $config['upwork_url'] );
	$clutch_url     = esc_url( $config['clutch_url'] );
	$facebook_url   = esc_url( $config['facebook_url'] );
	$instagram_url  = esc_url( $config['instagram_url'] );
	$linkedin_url   = esc_url( $config['linkedin_url'] );
	$portfolio_url  = esc_url( $config['portfolio_url'] );
	$brochure_url   = esc_url( $config['brochure_url'] );
	$website_url    = esc_url( $config['website_url'] );
	$unsubscribe_url = str_replace( '__ECCM_RECORD_ID__', '{id}', esc_url( str_replace( '{id}', '__ECCM_RECORD_ID__', $config['unsubscribe_url'] ) ) );

return '
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0;padding:0;background:' . $light_bg . ';font-family:' . $body_font . ';">
	<tr>
		<td align="center" style="padding:24px 12px;">
			<table role="presentation" cellpadding="0" cellspacing="0" width="640" style="max-width:640px;width:100%;background:' . $panel_bg . ';border:1px solid #d9e0ea;border-radius:18px;overflow:hidden;">
				<tr>
					<td style="padding:18px 24px;border-bottom:2px solid ' . $accent . ';text-align:center;background:' . $panel_bg . ';">
						<img src="' . $vivan_logo . '" alt="Vivan Web Solution" style="display:block;max-width:220px;width:100%;height:auto;margin:0 auto;" />
					</td>
				</tr>
				<tr>
					<td style="padding:24px;background:' . $light_bg . ';">
						<div style="margin:0 0 24px;">
							<p style="margin:0 0 8px;font-size:26px;line-height:1.25;font-weight:700;font-family:' . $headline_font . ';letter-spacing:-0.02em;color:' . $accent . ';">Hello {name},</p>
							<div style="height:3px;width:100%;background-color:' . $accent . ';border-radius:2px;"></div>
						</div>
						<p style="margin:0 0 14px;padding:14px 16px;border:1px solid #d8deea;border-radius:12px;background:' . $panel_bg . ';color:' . $body_color . ';font-size:15px;line-height:1.7;font-family:' . $body_font . ';">' . $config['intro_box'] . '</p>
						<p style="margin:0 0 14px;padding:18px;border:1px solid #d8deea;border-radius:12px;background:' . $panel_bg . ';color:' . $body_color . ';font-size:15px;line-height:1.8;font-family:' . $body_font . ';">' . $config['company_box'] . '</p>
						<p style="margin:0 0 14px;padding:18px;border:1px solid #d8deea;border-radius:12px;background:' . $panel_bg . ';color:' . $body_color . ';font-size:15px;line-height:1.8;font-family:' . $body_font . ';">' . $config['services_box'] . '</p>
						<p style="margin:0 0 14px;padding:18px;border:1px solid #d8deea;border-radius:12px;background:' . $panel_bg . ';color:' . $body_color . ';font-size:15px;line-height:1.8;font-family:' . $body_font . ';">' . $config['closing_box'] . '</p>
						<p style="margin:0 0 22px;padding:18px;border:1px solid #d8deea;border-radius:12px;background:' . $panel_bg . ';color:' . $body_color . ';font-size:15px;line-height:1.8;font-family:' . $body_font . ';">' . ( isset( $config['closing_box_2'] ) ? $config['closing_box_2'] : '' ) . '</p>
						<div style="text-align:center;margin:34px 0 26px;">
							<div style="display:inline-block;padding:12px 26px;border-radius:999px;background:' . $accent . ';color:#ffffff;font-size:16px;font-weight:700;line-height:1.5;font-family:' . $headline_font . ';">' . $config['meeting_label'] . '</div>
						</div>
						<div style="text-align:center;margin:0 0 40px;">
							<a href="' . $meeting_url . '" style="display:inline-block;padding:14px 28px;border-radius:10px;border:2px solid ' . $accent . ';background:#ffffff;color:' . $accent . ';text-decoration:none;font-weight:700;font-size:18px;line-height:1.4;font-family:' . $headline_font . ';">' . $config['meeting_button'] . '</a>
						</div>
						<div style="text-align:center;margin:24px 0 20px;">
							<div style="display:inline-block;padding:10px 24px;border-radius:999px;background:' . $accent . ';color:#ffffff;font-size:16px;font-weight:700;font-family:' . $headline_font . ';">' . $config['reviews_label'] . '</div>
						</div>
						<table role="presentation" cellpadding="0" cellspacing="0" width="92%" align="center" style="margin:0 auto 30px;border:1px solid #d8deea;border-radius:16px;background:' . $panel_bg . ';table-layout:fixed;">
							<tr>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . $goodfirms_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:110px;margin:0 auto;"><img src="' . $goodfirms_logo . '" alt="GoodFirms" style="display:block;max-width:110px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;border-left:1px solid #e5ebf2;border-right:1px solid #e5ebf2;height:64px;"><a href="' . $upwork_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:82px;margin:0 auto;"><img src="' . $upwork_logo . '" alt="Upwork" style="display:block;max-width:82px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . $clutch_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:68px;margin:0 auto;"><img src="' . $clutch_logo . '" alt="Clutch" style="display:block;max-width:68px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
							</tr>
						</table>
						<div style="text-align:center;margin:22px 0 18px;">
							<div style="display:inline-block;padding:10px 24px;border-radius:999px;background:' . $accent . ';color:#ffffff;font-size:16px;font-weight:700;font-family:' . $headline_font . ';">' . $config['social_label'] . '</div>
						</div>
						<table role="presentation" cellpadding="0" cellspacing="0" width="92%" align="center" style="margin:0 auto 34px;border:1px solid #d8deea;border-radius:16px;background:' . $panel_bg . ';table-layout:fixed;">
							<tr>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . $facebook_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:72px;margin:0 auto;"><img src="' . $facebook_logo . '" alt="Facebook" style="display:block;max-width:72px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;border-left:1px solid #e5ebf2;border-right:1px solid #e5ebf2;height:64px;"><a href="' . $instagram_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:92px;margin:0 auto;"><img src="' . $instagram_logo . '" alt="Instagram" style="display:block;max-width:92px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . $linkedin_url . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:84px;margin:0 auto;"><img src="' . $linkedin_logo . '" alt="LinkedIn" style="display:block;max-width:84px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
							</tr>
						</table>
						<div style="margin:0 -24px;padding:26px 24px;background:' . $light_bg . ';border-top:1px solid #d8deea;text-align:center;">
							<p style="margin:0 0 12px;color:' . $muted_color . ';font-size:12px;line-height:1.8;font-family:' . $body_font . ';">' . $footer_note . '</p>
							<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" width="100%" style="margin:0 auto 18px;width:100%;max-width:360px;">
								<tr>
									<td align="center" style="padding-bottom:12px;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . $accent . ';border-radius:10px;background:#ffffff;">
													<a href="' . $portfolio_url . '" style="display:block;text-align:center;padding:14px 20px;color:' . $accent . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . $headline_font . ';line-height:1.4;">' . $config['portfolio_button'] . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
								<tr>
									<td align="center" style="padding-bottom:12px;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . $accent . ';border-radius:10px;background:#ffffff;">
													<a href="' . $brochure_url . '" style="display:block;text-align:center;padding:14px 20px;color:' . $accent . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . $headline_font . ';line-height:1.4;">' . $config['brochure_button'] . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
								<tr>
									<td align="center" style="padding-bottom:0;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . $accent . ';border-radius:10px;background:#ffffff;">
													<a href="' . $website_url . '" style="display:block;text-align:center;padding:14px 20px;color:' . $accent . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . $headline_font . ';line-height:1.4;">' . $config['website_button'] . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
							</table>
							<p style="margin:0 0 14px;color:#8a94a6;font-size:11px;line-height:1.7;font-family:' . $body_font . ';">You received this email because you are registered with Vivan Web Solution.</p>
							<a href="' . $unsubscribe_url . '" style="display:inline-block;padding:10px 20px;border:1px solid ' . $accent . ';border-radius:999px;background:#ffffff;color:' . $accent . ';text-decoration:none;font-size:12px;font-weight:700;font-family:' . $headline_font . ';">' . $config['unsubscribe_button'] . '</a>
						</div>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>';
}

function eccm_get_default_templates( $settings = null ) {
	$settings             = is_array( $settings ) ? $settings : eccm_get_settings();
	$shared_intro_box     = 'I hope this email finds you well.';
	$shared_company_box   = 'We represent <strong style="color:#2563eb;">Vivan Web Solution Pvt. Ltd.</strong>, an innovative IT and Web Development company based in India, specializing in building high-quality and scalable web applications. With <strong style="color:#0d9488;">10+ years of experience</strong>, we have successfully delivered projects for clients across <strong style="color:#0d9488;">20+ countries</strong>.';
	$shared_services_box  = 'Our team of <strong style="color:#e11d48;">25+ skilled developers</strong> focuses on delivering reliable, high-performance solutions while connecting some of India&#39;s top tech talent with global businesses. We work with modern technologies including <strong style="color:#4f46e5;">PHP, Laravel, Symfony, Node.js, React, Vue, and AI-driven solutions</strong>.';
	$shared_closing_box   = 'We would be excited to collaborate with you and help build a powerful, scalable web application that meets your business goals and exceeds expectations.';
	$shared_closing_box_2 = 'We would be happy to discuss your requirements and explore how we can support your project.';

	return array(
		'default-template' => array(
			'id'      => 'default-template',
			'name'    => 'Default Outreach',
			'subject' => (string) $settings['standard_subject'],
			'message' => '<p>Hi {name},</p><p>We would love to share a quick update with {company}.</p><p>Best regards,<br>Your Team</p>',
		),
		'vivan-intro'      => array(
			'id'      => 'vivan-intro',
			'name'    => 'Vivan Company Intro',
			'subject' => (string) $settings['standard_subject'],
			'message' => eccm_get_vivan_email_template_html(
				array(
					'accent'         => '#2563eb',
					'light_bg'       => '#ffffff',
					'panel_bg'       => '#ffffff',
					'headline_color' => '#333333',
					'body_color'     => '#334155',
					'muted_color'    => '#7a8699',
					'headline_font'  => 'Tahoma, Geneva, sans-serif',
					'body_font'      => 'Verdana, Geneva, sans-serif',
					'intro_box'      => $shared_intro_box,
					'company_box'    => $shared_company_box,
					'services_box'   => $shared_services_box,
					'closing_box'    => $shared_closing_box,
					'closing_box_2'  => $shared_closing_box_2,
				)
			),
		),
		'vivan-growth'     => array(
			'id'      => 'vivan-growth',
			'name'    => 'Vivan Growth Focus',
			'subject' => (string) $settings['standard_subject'],
			'message' => eccm_get_vivan_email_template_html(
				array(
					'accent'         => '#0f766e',
					'light_bg'       => '#eef8f4',
					'panel_bg'       => '#f4fbf9',
					'headline_color' => '#0f4c47',
					'body_color'     => '#28515a',
					'muted_color'    => '#5f7c77',
					'headline_font'  => 'Verdana, Geneva, sans-serif',
					'body_font'      => 'Trebuchet MS, Segoe UI, Arial, sans-serif',
					'meeting_label'  => 'Let us plan your next growth sprint:',
					'intro_box'      => $shared_intro_box,
					'company_box'    => $shared_company_box,
					'services_box'   => $shared_services_box,
					'closing_box'    => $shared_closing_box,
					'closing_box_2'  => $shared_closing_box_2,
					'reviews_label'  => 'What Clients Say About Our Delivery',
					'social_label'   => 'Stay Connected With Our Team',
				)
			),
		),
		'vivan-creative'   => array(
			'id'      => 'vivan-creative',
			'name'    => 'Vivan Creative Pitch',
			'subject' => (string) $settings['standard_subject'],
			'message' => eccm_get_vivan_email_template_html(
				array(
					'accent'           => '#c2410c',
					'light_bg'         => '#fff4ec',
					'panel_bg'         => '#fff8f2',
					'headline_color'   => '#8a2f09',
					'body_color'       => '#5f402f',
					'muted_color'      => '#8a6b59',
					'headline_font'    => 'Palatino Linotype, Book Antiqua, Georgia, serif',
					'body_font'        => 'Gill Sans, Gill Sans MT, Calibri, Trebuchet MS, sans-serif',
					'meeting_label'    => 'Interested in a quick creative discussion?',
					'intro_box'        => $shared_intro_box,
					'company_box'      => $shared_company_box,
					'services_box'     => $shared_services_box,
					'closing_box'      => $shared_closing_box,
					'closing_box_2'    => $shared_closing_box_2,
					'reviews_label'    => 'Recognition From Our Partners',
					'social_label'     => 'Follow Our Latest Work',
					'portfolio_button' => 'See Design Portfolio',
					'brochure_button'  => 'Download Agency Deck',
					'website_button'   => 'Explore Our Website',
				)
			),
		),
		'vivan-enterprise' => array(
			'id'      => 'vivan-enterprise',
			'name'    => 'Vivan Enterprise Outreach',
			'subject' => (string) $settings['standard_subject'],
			'message' => eccm_get_vivan_email_template_html(
				array(
					'accent'         => '#4338ca',
					'light_bg'       => '#f2f3ff',
					'panel_bg'       => '#f7f7ff',
					'headline_color' => '#2f2a7a',
					'body_color'     => '#3d4468',
					'muted_color'    => '#666d96',
					'headline_font'  => 'Tahoma, Verdana, Segoe UI, sans-serif',
					'body_font'      => 'Arial Narrow, Arial, Helvetica, sans-serif',
					'meeting_label'  => 'Schedule a strategic technology call:',
					'intro_box'      => $shared_intro_box,
					'company_box'    => $shared_company_box,
					'services_box'   => $shared_services_box,
					'closing_box'    => $shared_closing_box,
					'closing_box_2'  => $shared_closing_box_2,
					'reviews_label'  => 'Trusted Across Leading Platforms',
					'social_label'   => 'Connect With Our Company',
				)
			),
		),
	);
}

function eccm_sync_default_templates_with_settings( $previous_settings, $current_settings ) {
	$templates = get_option( ECCM_OPTION_TEMPLATES, array() );

	if ( ! is_array( $templates ) || empty( $templates ) ) {
		return;
	}

	$previous_defaults = eccm_get_default_templates( $previous_settings );
	$current_defaults  = eccm_get_default_templates( $current_settings );
	$did_update        = false;

	foreach ( $current_defaults as $template_id => $current_template ) {
		if ( ! isset( $templates[ $template_id ], $previous_defaults[ $template_id ] ) ) {
			continue;
		}

		if ( isset( $templates[ $template_id ]['subject'], $previous_defaults[ $template_id ]['subject'] ) && (string) $templates[ $template_id ]['subject'] === (string) $previous_defaults[ $template_id ]['subject'] ) {
			$templates[ $template_id ]['subject'] = (string) $current_template['subject'];
			$did_update                           = true;
		}

		if ( isset( $templates[ $template_id ]['message'], $previous_defaults[ $template_id ]['message'] ) && (string) $templates[ $template_id ]['message'] === (string) $previous_defaults[ $template_id ]['message'] ) {
			$templates[ $template_id ]['message'] = (string) $current_template['message'];
			$did_update                           = true;
		}
	}

	if ( $did_update ) {
		update_option( ECCM_OPTION_TEMPLATES, $templates );
	}
}

function eccm_upgrade_legacy_cta_markup( $message ) {
	if ( ! is_string( $message ) || false === stripos( $message, 'width="240"' ) ) {
		return $message;
	}

	return preg_replace_callback(
		'#<table\b[^>]*\bwidth=(["\'])240\1[^>]*>.*?</table>#is',
		function ( $table_match ) {
			$block = $table_match[0];

			if ( false === stripos( $block, 'Company Brochure' ) && false === stripos( $block, 'Visit Our Website' ) ) {
				return $block;
			}

			if ( ! preg_match_all( '#<a\b[^>]*style=(["\'])(.*?)\1[^>]*href=(["\'])(.*?)\3[^>]*>(.*?)</a>#is', $block, $anchor_matches, PREG_SET_ORDER ) || count( $anchor_matches ) !== 3 ) {
				return $block;
			}

			$accent = '#2563eb';
			$font   = 'Tahoma, Geneva, sans-serif';

			if ( preg_match( '/border:\s*2px\s+solid\s*([^;]+)/i', $anchor_matches[0][2], $style_match ) ) {
				$accent = trim( $style_match[1] );
			} elseif ( preg_match( '/color:\s*([^;]+)/i', $anchor_matches[0][2], $style_match ) ) {
				$accent = trim( $style_match[1] );
			}

			if ( preg_match( '/font-family:\s*([^;]+)/i', $anchor_matches[0][2], $style_match ) ) {
				$font = trim( $style_match[1] );
			}

			$buttons = array();

			foreach ( $anchor_matches as $anchor_match ) {
				$buttons[] = array(
					'href'  => esc_url( $anchor_match[4] ),
					'label' => trim( wp_strip_all_tags( html_entity_decode( $anchor_match[5], ENT_QUOTES, 'UTF-8' ) ) ),
				);
			}

			return '
							<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" width="100%" style="margin:0 auto 18px;width:100%;max-width:360px;">
								<tr>
									<td align="center" style="padding-bottom:12px;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . esc_attr( $accent ) . ';border-radius:10px;background:#ffffff;">
													<a href="' . $buttons[0]['href'] . '" style="display:block;text-align:center;padding:14px 20px;color:' . esc_attr( $accent ) . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . esc_attr( $font ) . ';line-height:1.4;">' . esc_html( $buttons[0]['label'] ) . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
								<tr>
									<td align="center" style="padding-bottom:12px;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . esc_attr( $accent ) . ';border-radius:10px;background:#ffffff;">
													<a href="' . $buttons[1]['href'] . '" style="display:block;text-align:center;padding:14px 20px;color:' . esc_attr( $accent ) . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . esc_attr( $font ) . ';line-height:1.4;">' . esc_html( $buttons[1]['label'] ) . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
								<tr>
									<td align="center" style="padding-bottom:0;">
										<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;">
											<tr>
												<td align="center" style="border:2px solid ' . esc_attr( $accent ) . ';border-radius:10px;background:#ffffff;">
													<a href="' . $buttons[2]['href'] . '" style="display:block;text-align:center;padding:14px 20px;color:' . esc_attr( $accent ) . ';text-decoration:none;font-size:14px;font-weight:700;font-family:' . esc_attr( $font ) . ';line-height:1.4;">' . esc_html( $buttons[2]['label'] ) . '</a>
												</td>
											</tr>
										</table>
									</td>
								</tr>
							</table>';
		},
		$message,
		1
	);
}

function eccm_upgrade_legacy_logo_markup( $message ) {
	if ( ! is_string( $message ) || ( false === stripos( $message, 'width: auto' ) && false === stripos( $message, 'width:auto' ) ) ) {
		return $message;
	}

	$message = preg_replace_callback(
		'#<a\b([^>]*)style=(["\'])(.*?)\2([^>]*)>\s*<img\b([^>]*)style=(["\'])(.*?)\6([^>]*)/?>\s*</a>#is',
		function ( $matches ) {
			$anchor_style = $matches[3];
			$image_style  = $matches[7];
			$img_markup   = $matches[5] . ' ' . $matches[7] . ' ' . $matches[8];

			if (
				false === stripos( $img_markup, 'goodfirms.png' ) &&
				false === stripos( $img_markup, 'upwork.png' ) &&
				false === stripos( $img_markup, 'clutch.png' ) &&
				false === stripos( $img_markup, 'facebook.png' ) &&
				false === stripos( $img_markup, 'instagram.png' ) &&
				false === stripos( $img_markup, 'linkedin.png' )
			) {
				return $matches[0];
			}

			if ( false === stripos( $image_style, 'width: auto' ) && false === stripos( $image_style, 'width:auto' ) ) {
				return $matches[0];
			}

			if ( ! preg_match( '/max-width\s*:\s*(\d+)px/i', $image_style, $width_match ) ) {
				return $matches[0];
			}

			$max_width = $width_match[1];

			$anchor_style = 'display:block;line-height:0;vertical-align:middle;width:100%;max-width:' . $max_width . 'px;margin:0 auto;';
			$image_style  = preg_replace( '/width\s*:\s*auto\s*;?/i', 'width:100%;', $image_style );

			if ( false === stripos( $image_style, 'width:100%' ) ) {
				$image_style .= ';width:100%;';
			}

			return '<a' . $matches[1] . 'style="' . esc_attr( $anchor_style ) . '"' . $matches[4] . '><img' . $matches[5] . 'style="' . esc_attr( $image_style ) . '"' . $matches[8] . '/></a>';
		},
		$message
	);

	return $message;
}

function eccm_repair_corrupted_logo_section_markup( $message ) {
	if ( ! is_string( $message ) || false === stripos( $message, 'YOU CAN SCHEDULE A MEETING' ) || false === stripos( $message, 'goodfirms.png' ) ) {
		return $message;
	}

	$broken_pattern = '#<div style="text-align:\s*center;\s*margin:\s*0\s*0\s*40px;">.*?goodfirms\.png.*?clutch\.png.*?</table>#is';

	if ( ! preg_match( $broken_pattern, $message ) ) {
		return $message;
	}

	$settings = eccm_get_settings();
	$accent   = '#2563eb';
	$headline_font = 'Tahoma, Geneva, sans-serif';

	if ( preg_match( '/background:\s*(#[0-9a-fA-F]{3,6}|rgba?\([^)]+\)|[a-zA-Z]+);[^"]*font-size:\s*16px[^"]*font-family:\s*([^;"]+)/i', $message, $style_match ) ) {
		$accent        = trim( $style_match[1] );
		$headline_font = trim( $style_match[2] );
	} else {
		if ( preg_match( '/color:\s*(#[0-9a-fA-F]{3,6}|rgba?\([^)]+\)|[a-zA-Z]+);/i', $message, $color_match ) ) {
			$accent = trim( $color_match[1] );
		}

		if ( preg_match( '/font-family:\s*([^;"]+)/i', $message, $font_match ) ) {
			$headline_font = trim( $font_match[1] );
		}
	}

	$replacement = '
						<div style="text-align:center;margin:0 0 40px;">
							<a href="' . esc_url( (string) $settings['meeting_url'] ) . '" style="display:inline-block;padding:14px 28px;border-radius:10px;border:2px solid ' . esc_attr( $accent ) . ';background:#ffffff;color:' . esc_attr( $accent ) . ';text-decoration:none;font-weight:700;font-size:18px;line-height:1.4;font-family:' . esc_attr( $headline_font ) . ';">Schedule a Meeting</a>
						</div>
						<div style="text-align:center;margin:24px 0 20px;">
							<div style="display:inline-block;padding:10px 24px;border-radius:999px;background:' . esc_attr( $accent ) . ';color:#ffffff;font-size:16px;font-weight:700;font-family:' . esc_attr( $headline_font ) . ';">Discover What Our Clients Say</div>
						</div>
						<table role="presentation" cellpadding="0" cellspacing="0" width="92%" align="center" style="margin:0 auto 30px;border:1px solid #d8deea;border-radius:16px;background:#ffffff;table-layout:fixed;">
							<tr>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . esc_url( (string) $settings['goodfirms_url'] ) . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:110px;margin:0 auto;"><img src="' . esc_url( ECCM_PLUGIN_URL . 'assets/images/goodfirms.png' ) . '" alt="GoodFirms" style="display:block;max-width:110px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;border-left:1px solid #e5ebf2;border-right:1px solid #e5ebf2;height:64px;"><a href="' . esc_url( (string) $settings['upwork_url'] ) . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:82px;margin:0 auto;"><img src="' . esc_url( ECCM_PLUGIN_URL . 'assets/images/upwork.png' ) . '" alt="Upwork" style="display:block;max-width:82px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
								<td width="33.33%" height="64" valign="middle" style="padding:12px 14px;text-align:center;vertical-align:middle;height:64px;"><a href="' . esc_url( (string) $settings['clutch_url'] ) . '" style="display:block;line-height:0;vertical-align:middle;width:100%;max-width:68px;margin:0 auto;"><img src="' . esc_url( ECCM_PLUGIN_URL . 'assets/images/clutch.png' ) . '" alt="Clutch" style="display:block;max-width:68px;width:100%;height:auto;margin:0 auto;border:0;" /></a></td>
							</tr>
						</table>';

	return preg_replace( $broken_pattern, $replacement, $message, 1 );
}

function eccm_upgrade_dynamic_background_markup( $message ) {
	if ( ! is_string( $message ) || false === stripos( $message, 'Vivan Web Solution' ) ) {
		return $message;
	}

	$panel_bg = '';

	if ( preg_match( '/<p[^>]*style="[^"]*background:\s*([^;"]+);[^"]*font-size:\s*15px/i', $message, $panel_match ) ) {
		$panel_bg = trim( $panel_match[1] );
	}

	if ( '' === $panel_bg || '#ffffff' === strtolower( $panel_bg ) || 'white' === strtolower( $panel_bg ) ) {
		return $message;
	}

	$updated = $message;

	$updated = preg_replace(
		'/(<table[^>]*width="640"[^>]*style="[^"]*background:)\s*#ffffff([^"]*")/i',
		'$1' . $panel_bg . '$2',
		$updated,
		1
	);

	$updated = preg_replace(
		'/(<td[^>]*padding:\s*18px\s*24px;[^"]*background:)\s*#ffffff([^"]*")/i',
		'$1' . $panel_bg . '$2',
		$updated,
		1
	);

	$updated = preg_replace(
		'/(<td[^>]*padding:\s*24px;[^"]*background:)\s*#ffffff([^"]*")/i',
		'$1' . $panel_bg . '$2',
		$updated,
		1
	);

	$updated = preg_replace(
		'/(<table[^>]*border-radius:\s*16px;[^"]*background:)\s*#ffffff([^"]*table-layout:\s*fixed;[^"]*")/i',
		'$1' . $panel_bg . '$2',
		$updated
	);

	$updated = preg_replace(
		'/(<div[^>]*margin:\s*0\s*-24px;[^"]*background:)\s*#ffffff([^"]*border-top:[^"]*")/i',
		'$1' . $panel_bg . '$2',
		$updated,
		1
	);

	return $updated;
}

function eccm_maybe_upgrade_templates() {
	$templates = get_option( ECCM_OPTION_TEMPLATES, false );

	if ( false === $templates ) {
		$legacy_template = get_option( ECCM_OPTION_TEMPLATE, array() );
		$default_set     = eccm_get_default_templates();

		if ( ! empty( $legacy_template['subject'] ) || ! empty( $legacy_template['message'] ) ) {
			$default_set['default-template']['subject'] = isset( $legacy_template['subject'] ) ? (string) $legacy_template['subject'] : $default_set['default-template']['subject'];
			$default_set['default-template']['message'] = isset( $legacy_template['message'] ) ? (string) $legacy_template['message'] : $default_set['default-template']['message'];
		}

		update_option( ECCM_OPTION_TEMPLATES, $default_set );
		$templates = $default_set;
	} elseif ( ! is_array( $templates ) ) {
		$templates = array();
		update_option( ECCM_OPTION_TEMPLATES, $templates );
	}

	if ( is_array( $templates ) && ! empty( $templates ) ) {
		$did_update = false;

		foreach ( $templates as $template_id => $template_data ) {
			if ( ! is_array( $template_data ) ) {
				continue;
			}

			if ( ! isset( $template_data['subject'] ) ) {
				$templates[ $template_id ]['subject'] = (string) eccm_get_setting( 'standard_subject', ECCM_STANDARD_SUBJECT );
				$did_update                           = true;
			}

			if ( ! isset( $template_data['message'] ) ) {
				$templates[ $template_id ]['message'] = '';
				$did_update                           = true;
			}
		}

		if ( $did_update ) {
			update_option( ECCM_OPTION_TEMPLATES, $templates );
		}
	}

	// Regenerate built-in Vivan template HTML when the layout version is outdated.
	// This ensures mobile-responsive button layout changes propagate to existing installs.
	$stored_layout_version = (string) get_option( 'eccm_template_layout_version', '1.0' );
	if ( version_compare( $stored_layout_version, ECCM_TEMPLATE_LAYOUT_VERSION, '<' ) ) {
		$current_templates = get_option( ECCM_OPTION_TEMPLATES, array() );
		if ( is_array( $current_templates ) && ! empty( $current_templates ) ) {
			$fresh_defaults    = eccm_get_default_templates();
			$builtin_ids       = array( 'vivan-intro', 'vivan-growth', 'vivan-creative', 'vivan-enterprise' );
			$layout_did_update = false;

			foreach ( $builtin_ids as $builtin_id ) {
				if ( isset( $current_templates[ $builtin_id ] ) && isset( $fresh_defaults[ $builtin_id ] ) ) {
					$current_templates[ $builtin_id ]['message'] = $fresh_defaults[ $builtin_id ]['message'];
					$layout_did_update                           = true;
				}
			}

			foreach ( $current_templates as $template_id => $template_data ) {
				if ( empty( $template_data['message'] ) || ! is_string( $template_data['message'] ) ) {
					continue;
				}

				$upgraded_message = eccm_upgrade_legacy_cta_markup( $template_data['message'] );
				$upgraded_message = eccm_upgrade_dynamic_background_markup( $upgraded_message );
				$upgraded_message = eccm_normalize_logo_urls( $upgraded_message );

				if ( $upgraded_message !== $template_data['message'] ) {
					$current_templates[ $template_id ]['message'] = $upgraded_message;
					$layout_did_update                             = true;
				}
			}

			if ( $layout_did_update ) {
				update_option( ECCM_OPTION_TEMPLATES, $current_templates );
				$templates = $current_templates;
			}
		}
		update_option( 'eccm_template_layout_version', ECCM_TEMPLATE_LAYOUT_VERSION );
	}

	if ( is_array( $templates ) && ! empty( $templates ) ) {
		$legacy_cta_did_update = false;

		foreach ( $templates as $template_id => $template_data ) {
			if ( empty( $template_data['message'] ) || ! is_string( $template_data['message'] ) ) {
				continue;
			}

			$upgraded_message = eccm_upgrade_legacy_cta_markup( $template_data['message'] );
			$upgraded_message = eccm_upgrade_legacy_logo_markup( $upgraded_message );
			$upgraded_message = eccm_repair_corrupted_logo_section_markup( $upgraded_message );
			$upgraded_message = eccm_upgrade_dynamic_background_markup( $upgraded_message );
			$upgraded_message = eccm_normalize_logo_urls( $upgraded_message );

			if ( $upgraded_message !== $template_data['message'] ) {
				$templates[ $template_id ]['message'] = $upgraded_message;
				$legacy_cta_did_update                = true;
			}
		}

		if ( $legacy_cta_did_update ) {
			update_option( ECCM_OPTION_TEMPLATES, $templates );
		}
	}

	$selected_template = get_option( ECCM_OPTION_SELECTED_TEMPLATE, '' );
	if ( empty( $selected_template ) || ( ! empty( $selected_template ) && ! empty( $templates ) && ! isset( $templates[ $selected_template ] ) ) ) {
		$keys = is_array( $templates ) ? array_keys( $templates ) : array();
		update_option( ECCM_OPTION_SELECTED_TEMPLATE, ! empty( $keys ) ? $keys[0] : '' );
	}
}
add_action( 'admin_init', 'eccm_maybe_upgrade_templates', 5 );

function eccm_register_admin_menu() {
	add_menu_page(
		__( 'Email Campaign Manager', 'email-campaign-csv-manager' ),
		__( 'Email Campaign Manager', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-dashboard',
		'eccm_render_dashboard_page',
		'dashicons-email-alt2',
		26
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Dashboard', 'email-campaign-csv-manager' ),
		__( 'Dashboard', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-dashboard',
		'eccm_render_dashboard_page'
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Send Emails', 'email-campaign-csv-manager' ),
		__( 'Send Emails', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-send',
		'eccm_render_send_page'
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Settings', 'email-campaign-csv-manager' ),
		__( 'Settings', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-settings',
		'eccm_render_settings_page'
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Email Templates', 'email-campaign-csv-manager' ),
		__( 'Email Templates', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-templates',
		'eccm_render_templates_page'
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Email Logs', 'email-campaign-csv-manager' ),
		__( 'Email Logs', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-logs',
		'eccm_render_logs_page'
	);

	add_submenu_page(
		'eccm-dashboard',
		__( 'Add New Template', 'email-campaign-csv-manager' ),
		__( 'Add New Template', 'email-campaign-csv-manager' ),
		'manage_options',
		'eccm-template-editor',
		'eccm_render_template_editor_page'
	);
}
add_action( 'admin_menu', 'eccm_register_admin_menu' );

function eccm_get_smtp_setting( $name, $default = '' ) {
	$settings_key_map = array(
		'host'      => 'smtp_host',
		'port'      => 'smtp_port',
		'user'      => 'smtp_user',
		'pass'      => 'smtp_pass',
		'from'      => 'smtp_from',
		'from_name' => 'smtp_from_name',
		'reply_to'  => 'smtp_reply_to',
		'use_tls'   => 'smtp_use_tls',
		'use_ssl'   => 'smtp_use_ssl',
	);

	if ( isset( $settings_key_map[ $name ] ) ) {
		$settings_key = $settings_key_map[ $name ];
		$saved        = get_option( ECCM_OPTION_SETTINGS, array() );

		if ( is_array( $saved ) && array_key_exists( $settings_key, $saved ) ) {
			$value = $saved[ $settings_key ];

			if ( is_bool( $value ) || is_int( $value ) ) {
				return $value;
			}

			if ( '' !== trim( (string) $value ) ) {
				return $value;
			}
		}
	}

	$constant = 'VWS_SMTP_' . strtoupper( $name );

	if ( defined( $constant ) ) {
		return constant( $constant );
	}

	if ( isset( $settings_key_map[ $name ] ) ) {
		return eccm_get_setting( $settings_key_map[ $name ], $default );
	}

	return $default;
}

function eccm_has_smtp_configuration() {
	return (bool) eccm_get_smtp_setting( 'host' ) && (bool) eccm_get_smtp_setting( 'user' ) && (bool) eccm_get_smtp_setting( 'pass' );
}

/**
 * Returns the real visitor IP, checking common proxy/CDN headers first.
 * On live servers behind Cloudflare, nginx reverse proxies, or load balancers
 * REMOTE_ADDR gives the proxy IP — this function returns the actual visitor IP.
 */
function eccm_get_client_ip() {
	$headers = array(
		'HTTP_CF_CONNECTING_IP',  // Cloudflare
		'HTTP_X_FORWARDED_FOR',   // Most proxies / load balancers (may be comma-list)
		'HTTP_X_REAL_IP',         // Nginx reverse proxy
		'HTTP_CLIENT_IP',         // Some shared-hosting proxies
		'REMOTE_ADDR',            // Direct connection (always available)
	);

	foreach ( $headers as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}

		// X-Forwarded-For may be "client, proxy1, proxy2" — take the first entry.
		$ip = trim( explode( ',', wp_unslash( $_SERVER[ $header ] ) )[0] );

		// Prefer a public IP; fall through to the next header if this one is private.
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return sanitize_text_field( $ip );
		}
	}

	// Fallback: accept private IPs too (local dev or intranet).
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	return '';
}

/**
 * Returns the tracking pixel URL for a given record.
 * Uses the WordPress REST API route so the URL is always correct on any host/domain.
 * Automatically uses https:// on live and http:// on local — no config needed.
 */
function eccm_get_tracking_url( $record_id ) {
	return add_query_arg( 'id', (int) $record_id, rest_url( 'eccm/v1/track' ) );
}

/**
 * Registers the REST API route that serves the tracking pixel.
 * URL: /wp-json/eccm/v1/track?id=X  (or /?rest_route=/eccm/v1/track&id=X without pretty permalinks)
 * Public — no authentication required.
 */
function eccm_register_tracking_endpoint() {
	register_rest_route(
		'eccm/v1',
		'/track',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'eccm_rest_tracking_handler',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'eccm_register_tracking_endpoint' );

/**
 * REST API callback: records the email open and returns a 1×1 transparent GIF.
 * Only marks an email as opened once (first open wins; re-fetches do not overwrite open_time).
 *
 * @param WP_REST_Request $request
 */
function eccm_rest_tracking_handler( WP_REST_Request $request ) {
	$record_id = absint( $request->get_param( 'id' ) );

	if ( $record_id > 0 ) {
		global $wpdb;

		$table_name = eccm_get_table_name();
		$ip_address = eccm_get_client_ip();

		// WHERE email_opened_flag = 0 ensures open_time is only set on the very first open.
		// Subsequent pixel loads (e.g. email client re-fetching) are silently ignored.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$table_name} SET email_opened_flag = 1, open_time = %s, ip_address = %s WHERE id = %d AND email_opened_flag = 0", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				current_time( 'mysql' ),
				$ip_address,
				$record_id
			)
		);
	}

	// Bypass the REST JSON envelope and serve a binary image directly.
	header( 'Content-Type: image/gif' );
	header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	echo base64_decode( 'R0lGODlhAQABAPAAAAAAAAAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==' );
	exit;
}

function eccm_configure_phpmailer( $phpmailer ) {
	$mail_context = function_exists( 'eccm_get_current_mail_context' ) ? eccm_get_current_mail_context() : array();

	if ( ! empty( $mail_context ) ) {
		$from      = ! empty( $mail_context['from'] ) ? (string) $mail_context['from'] : get_bloginfo( 'admin_email' );
		$from_name = ! empty( $mail_context['from_name'] ) ? (string) $mail_context['from_name'] : get_bloginfo( 'name' );
		$reply_to  = ! empty( $mail_context['reply_to'] ) ? (string) $mail_context['reply_to'] : $from;

		if ( ! is_email( $from ) ) {
			$from = get_bloginfo( 'admin_email' );
		}

		if ( ! is_email( $reply_to ) ) {
			$reply_to = $from;
		}

		$phpmailer->setFrom( $from, $from_name, false );
		$phpmailer->From     = $from;
		$phpmailer->FromName = $from_name;
		$phpmailer->Sender   = $from;
		$phpmailer->clearReplyTos();
		$phpmailer->addReplyTo( $reply_to, $from_name );
	}

	if ( function_exists( 'eccm_get_current_inline_images' ) ) {
		$inline_images = eccm_get_current_inline_images();

		foreach ( $inline_images as $cid => $image ) {
			if ( empty( $image['path'] ) || ! file_exists( $image['path'] ) ) {
				continue;
			}

			try {
				$phpmailer->addEmbeddedImage(
					$image['path'],
					$cid,
					isset( $image['name'] ) ? $image['name'] : wp_basename( $image['path'] ),
					'base64',
					isset( $image['mime'] ) ? $image['mime'] : 'image/png'
				);
			} catch ( Exception $exception ) {
				continue;
			}
		}
	}
}
add_action( 'phpmailer_init', 'eccm_configure_phpmailer', 9999 );

function eccm_wp_mail_from( $from_email ) {
	if ( function_exists( 'eccm_get_current_mail_context' ) && ! empty( eccm_get_current_mail_context() ) ) {
		return (string) eccm_get_smtp_setting( 'from', $from_email );
	}

	return $from_email;
}
add_filter( 'wp_mail_from', 'eccm_wp_mail_from', 9999 );

function eccm_wp_mail_from_name( $from_name ) {
	if ( function_exists( 'eccm_get_current_mail_context' ) && ! empty( eccm_get_current_mail_context() ) ) {
		return (string) eccm_get_smtp_setting( 'from_name', $from_name );
	}

	return $from_name;
}
add_filter( 'wp_mail_from_name', 'eccm_wp_mail_from_name', 9999 );

function eccm_enqueue_admin_assets( $hook_suffix ) {
	if ( false === strpos( $hook_suffix, 'eccm-dashboard' ) && false === strpos( $hook_suffix, 'eccm-send' ) && false === strpos( $hook_suffix, 'eccm-settings' ) && false === strpos( $hook_suffix, 'eccm-templates' ) && false === strpos( $hook_suffix, 'eccm-template-editor' ) && false === strpos( $hook_suffix, 'eccm-logs' ) ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_editor();

	$admin_css_file = ECCM_PLUGIN_DIR . 'assets/css/admin.css';
	$admin_js_file  = ECCM_PLUGIN_DIR . 'assets/js/admin.js';
	$admin_css_ver  = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : ECCM_VERSION;
	$admin_js_ver   = file_exists( $admin_js_file ) ? (string) filemtime( $admin_js_file ) : ECCM_VERSION;
	$templates      = eccm_get_email_templates();
	$template_data  = array();

	foreach ( $templates as $template ) {
		if ( empty( $template['id'] ) ) {
			continue;
		}

		$template_data[ $template['id'] ] = array(
			'id'       => (string) $template['id'],
			'name'     => isset( $template['name'] ) ? (string) $template['name'] : '',
			'subject'  => isset( $template['subject'] ) ? (string) $template['subject'] : '',
			'message'  => isset( $template['message'] ) ? eccm_sanitize_email_html( $template['message'] ) : '',
			'editUrl'  => admin_url( 'admin.php?page=eccm-template-editor&template_id=' . rawurlencode( $template['id'] ) ),
		);
	}

	wp_enqueue_style( 'eccm-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', array(), '5.3.3' );
	wp_enqueue_style( 'eccm-datatables', 'https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css', array( 'eccm-bootstrap' ), '1.13.11' );
	wp_enqueue_style( 'eccm-admin', ECCM_PLUGIN_URL . 'assets/css/admin.css', array( 'eccm-datatables' ), $admin_css_ver );

	wp_enqueue_script( 'jquery' );
	wp_enqueue_script( 'eccm-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', array(), '5.3.3', true );
	wp_enqueue_script( 'eccm-datatables', 'https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js', array( 'jquery' ), '1.13.11', true );
	wp_enqueue_script( 'eccm-datatables-bootstrap', 'https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js', array( 'eccm-datatables' ), '1.13.11', true );
	wp_enqueue_script( 'eccm-admin', ECCM_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'eccm-datatables-bootstrap' ), $admin_js_ver, true );

	wp_localize_script(
		'eccm-admin',
		'eccmAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'eccm_send_emails' ),
			'importNonce' => wp_create_nonce( 'eccm_import_csv_action' ),
			'batchLimit' => eccm_get_batch_limit(),
			'batchPauseMs' => eccm_get_batch_pause_ms(),
			'defaultPreviewMode' => (string) eccm_get_setting( 'default_preview', 'desktop' ),
			'templates' => $template_data,
			'strings' => array(
				'start'        => __( 'Send Emails', 'email-campaign-csv-manager' ),
				'processing'   => __( 'Sending emails...', 'email-campaign-csv-manager' ),
				'complete'     => __( 'Email batch completed.', 'email-campaign-csv-manager' ),
				'error'        => __( 'Unable to process the batch right now.', 'email-campaign-csv-manager' ),
				'pickTemplate' => __( 'Please choose an email template first.', 'email-campaign-csv-manager' ),
				'noTemplates'  => __( 'No email templates are available. Please create a template first, then you can send emails.', 'email-campaign-csv-manager' ),
				'uploading'    => __( 'Uploading attachments...', 'email-campaign-csv-manager' ),
				'attachmentError' => __( 'Unable to upload the selected attachments right now.', 'email-campaign-csv-manager' ),
				'startingBatch' => sprintf( __( 'Starting batch send with %d emails per batch...', 'email-campaign-csv-manager' ), eccm_get_batch_limit() ),
				'startingBulkBatch' => __( 'Starting batch send for %d emails...', 'email-campaign-csv-manager' ),
				'singleSendButton' => __( 'Send Email', 'email-campaign-csv-manager' ),
				'singleSending' => __( 'Sending...', 'email-campaign-csv-manager' ),
				'singleSuccess' => __( 'Single email sent successfully.', 'email-campaign-csv-manager' ),
				'singleError' => __( 'Unable to send the single email right now.', 'email-campaign-csv-manager' ),
				'singleMissing' => __( 'Please choose a template before sending the single email.', 'email-campaign-csv-manager' ),
				'addRecord' => __( 'Add Record', 'email-campaign-csv-manager' ),
				'editRecord' => __( 'Edit Record', 'email-campaign-csv-manager' ),
				'saveRecord' => __( 'Save Record', 'email-campaign-csv-manager' ),
				'updateRecord' => __( 'Update Record', 'email-campaign-csv-manager' ),
				'recordSaving' => __( 'Saving record...', 'email-campaign-csv-manager' ),
				'recordSaved' => __( 'Record saved successfully.', 'email-campaign-csv-manager' ),
				'recordSaveError' => __( 'Unable to save this record right now.', 'email-campaign-csv-manager' ),
				'recordDeleteError' => __( 'Unable to delete this record right now.', 'email-campaign-csv-manager' ),
				'recordMissing' => __( 'Please enter at least name and email.', 'email-campaign-csv-manager' ),
				'verifying'    => __( 'Verifying...', 'email-campaign-csv-manager' ),
				'verifyError'  => __( 'Unable to verify the selected email right now.', 'email-campaign-csv-manager' ),
				'verifySuccessSingle' => __( 'Email verification completed.', 'email-campaign-csv-manager' ),
				'verifySuccessBulk' => __( 'Selected email verification completed.', 'email-campaign-csv-manager' ),
				'noSubject'    => __( 'No subject set for this template yet.', 'email-campaign-csv-manager' ),
				'noContent'    => __( 'No template content available yet.', 'email-campaign-csv-manager' ),
				'importStarting' => __( 'Uploading CSV and preparing import...', 'email-campaign-csv-manager' ),
				'importProcessing' => __( 'Importing records...', 'email-campaign-csv-manager' ),
				'importError'  => __( 'Unable to import the CSV right now.', 'email-campaign-csv-manager' ),
				'importMissing' => __( 'Please choose a CSV file before importing.', 'email-campaign-csv-manager' ),
				'importComplete' => __( 'CSV import completed successfully.', 'email-campaign-csv-manager' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'eccm_enqueue_admin_assets' );
