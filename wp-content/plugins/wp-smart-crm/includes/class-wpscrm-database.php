<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSCRM_Database {

	public static function leads_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpscrm_leads';
	}

	public static function notes_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpscrm_notes';
	}

	public static function clients_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpscrm_clients';
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();

		$sql_leads = "CREATE TABLE " . self::leads_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL DEFAULT '',
			phone VARCHAR(50) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			message TEXT NOT NULL,
			status VARCHAR(50) NOT NULL DEFAULT 'new',
			source VARCHAR(100) NOT NULL DEFAULT '',
			page_url TEXT NOT NULL,
			utm_source VARCHAR(190) NOT NULL DEFAULT '',
			utm_medium VARCHAR(190) NOT NULL DEFAULT '',
			utm_campaign VARCHAR(190) NOT NULL DEFAULT '',
			lead_score VARCHAR(20) NOT NULL DEFAULT 'warm',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_status (status),
			KEY idx_email (email)
		) $collate;";

		$sql_notes = "CREATE TABLE " . self::notes_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			lead_id BIGINT UNSIGNED NOT NULL,
			note TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_lead_id (lead_id)
		) $collate;";

		$sql_clients = "CREATE TABLE " . self::clients_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			lead_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			name VARCHAR(190) NOT NULL DEFAULT '',
			phone VARCHAR(50) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			company VARCHAR(190) NOT NULL DEFAULT '',
			payment_status VARCHAR(50) NOT NULL DEFAULT 'pending',
			history LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_email (email)
		) $collate;";

		dbDelta( $sql_leads );
		dbDelta( $sql_notes );
		dbDelta( $sql_clients );
	}

	public static function insert_lead( $data ) {
		global $wpdb;
		$wpdb->insert(
			self::leads_table(),
			array(
				'name'         => (string) ( $data['name'] ?? '' ),
				'phone'        => (string) ( $data['phone'] ?? '' ),
				'email'        => (string) ( $data['email'] ?? '' ),
				'message'      => (string) ( $data['message'] ?? '' ),
				'status'       => (string) ( $data['status'] ?? 'new' ),
				'source'       => (string) ( $data['source'] ?? 'website' ),
				'page_url'     => (string) ( $data['page_url'] ?? '' ),
				'utm_source'   => (string) ( $data['utm_source'] ?? '' ),
				'utm_medium'   => (string) ( $data['utm_medium'] ?? '' ),
				'utm_campaign' => (string) ( $data['utm_campaign'] ?? '' ),
				'lead_score'   => (string) ( $data['lead_score'] ?? 'warm' ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	public static function get_leads() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::leads_table() . ' ORDER BY created_at DESC' ); // phpcs:ignore WordPress.DB
	}

	public static function get_lead( $lead_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::leads_table() . ' WHERE id = %d', (int) $lead_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function update_lead_status( $lead_id, $status ) {
		global $wpdb;
		return $wpdb->update( self::leads_table(), array( 'status' => sanitize_key( $status ) ), array( 'id' => (int) $lead_id ), array( '%s' ), array( '%d' ) );
	}

	public static function update_lead( $lead_id, $data ) {
		global $wpdb;

		return $wpdb->update(
			self::leads_table(),
			array(
				'name'       => (string) ( $data['name'] ?? '' ),
				'phone'      => (string) ( $data['phone'] ?? '' ),
				'email'      => (string) ( $data['email'] ?? '' ),
				'message'    => (string) ( $data['message'] ?? '' ),
				'status'     => (string) ( $data['status'] ?? 'new' ),
				'source'     => (string) ( $data['source'] ?? 'manual' ),
				'lead_score' => (string) ( $data['lead_score'] ?? 'warm' ),
			),
			array( 'id' => (int) $lead_id ),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	public static function delete_lead( $lead_id ) {
		global $wpdb;

		$wpdb->delete( self::notes_table(), array( 'lead_id' => (int) $lead_id ), array( '%d' ) );

		return $wpdb->delete( self::leads_table(), array( 'id' => (int) $lead_id ), array( '%d' ) );
	}

	public static function add_note( $lead_id, $note ) {
		global $wpdb;
		return $wpdb->insert(
			self::notes_table(),
			array(
				'lead_id'    => (int) $lead_id,
				'note'       => sanitize_textarea_field( $note ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s' )
		);
	}

	public static function get_notes( $lead_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::notes_table() . ' WHERE lead_id = %d ORDER BY created_at DESC', (int) $lead_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function convert_to_client( $lead_id ) {
		global $wpdb;
		$lead = self::get_lead( $lead_id );
		if ( ! $lead ) {
			return false;
		}

		$wpdb->insert(
			self::clients_table(),
			array(
				'lead_id'         => (int) $lead_id,
				'name'            => (string) $lead->name,
				'phone'           => (string) $lead->phone,
				'email'           => (string) $lead->email,
				'company'         => '',
				'payment_status'  => 'pending',
				'history'         => wp_json_encode( array( array( 'event' => 'converted', 'date' => current_time( 'mysql' ) ) ) ),
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		self::update_lead_status( $lead_id, 'converted' );

		return (int) $wpdb->insert_id;
	}

	public static function get_clients() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::clients_table() . ' ORDER BY created_at DESC' ); // phpcs:ignore WordPress.DB
	}

	public static function get_stats() {
		global $wpdb;
		$table = self::leads_table();
		$row   = $wpdb->get_row( "SELECT COUNT(*) total, SUM(status='new') new_count, SUM(status='converted') converted_count, SUM(status='lost') lost_count FROM {$table}" ); // phpcs:ignore WordPress.DB

		return array(
			'total'     => isset( $row->total ) ? (int) $row->total : 0,
			'new'       => isset( $row->new_count ) ? (int) $row->new_count : 0,
			'converted' => isset( $row->converted_count ) ? (int) $row->converted_count : 0,
			'lost'      => isset( $row->lost_count ) ? (int) $row->lost_count : 0,
			'clients'   => count( self::get_clients() ),
		);
	}
}
