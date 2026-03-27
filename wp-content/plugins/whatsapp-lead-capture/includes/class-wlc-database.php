<?php
/**
 * Database table creation and query helpers.
 *
 * @package WhatsAppLeadCapture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WLC_Database {

	const TABLE_SLUG = 'wlc_leads';
	const ANALYTICS_OPTION = 'wlc_analytics';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SLUG;
	}

	public static function create_table() {
		global $wpdb;

		$table   = self::table_name();
		$collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table} (
			id          INT AUTO_INCREMENT PRIMARY KEY,
			name        VARCHAR(100)  NOT NULL DEFAULT '',
			phone       VARCHAR(30)   NOT NULL,
			email       VARCHAR(254)  NOT NULL DEFAULT '',
			message     TEXT          NOT NULL,
			page_url    VARCHAR(500)  NOT NULL DEFAULT '',
			referrer    VARCHAR(500)  NOT NULL DEFAULT '',
			device      VARCHAR(20)   NOT NULL DEFAULT '',
			ip_address  VARCHAR(100)  NOT NULL DEFAULT '',
			status      VARCHAR(20)   NOT NULL DEFAULT 'new',
			note        TEXT          NOT NULL,
			replied_at  DATETIME      NULL,
			created_at  DATETIME      NOT NULL,
			KEY idx_status     (status),
			KEY idx_created_at (created_at),
			KEY idx_phone      (phone(20))
		) {$collate};";

		dbDelta( $sql );
	}

	// ── Write ────────────────────────────────────────────────────

	public static function insert_lead( $data ) {
		global $wpdb;

		$result = $wpdb->insert(
			self::table_name(),
			array(
				'name'       => (string) ( $data['name']      ?? '' ),
				'phone'      => (string) ( $data['phone']     ?? '' ),
				'email'      => (string) ( $data['email']     ?? '' ),
				'message'    => (string) ( $data['message']   ?? '' ),
				'page_url'   => (string) ( $data['page_url']  ?? '' ),
				'referrer'   => (string) ( $data['referrer']  ?? '' ),
				'device'     => (string) ( $data['device']    ?? '' ),
				'ip_address' => (string) ( $data['ip_address'] ?? '' ),
				'status'     => (string) ( $data['status']    ?? 'new' ),
				'note'       => '',
				'replied_at' => null,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $result ? (int) $wpdb->insert_id : false;
	}

	public static function update_status( $id, $status ) {
		global $wpdb;
		return $wpdb->update(
			self::table_name(),
			array( 'status' => sanitize_text_field( $status ) ),
			array( 'id'     => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function update_note( $id, $note ) {
		global $wpdb;
		return $wpdb->update(
			self::table_name(),
			array( 'note' => sanitize_textarea_field( $note ) ),
			array( 'id'   => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function mark_replied( $id ) {
		global $wpdb;
		return $wpdb->update(
			self::table_name(),
			array( 'status' => 'replied', 'replied_at' => current_time( 'mysql' ) ),
			array( 'id'     => (int) $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	public static function delete_lead( $id ) {
		global $wpdb;
		return $wpdb->delete(
			self::table_name(),
			array( 'id' => (int) $id ),
			array( '%d' )
		);
	}

	public static function delete_leads( $ids ) {
		global $wpdb;
		$ids  = array_map( 'absint', (array) $ids );
		$ids  = array_filter( $ids );
		if ( empty( $ids ) ) {
			return 0;
		}
		$in   = implode( ',', $ids );
		return $wpdb->query( "DELETE FROM " . self::table_name() . " WHERE id IN ({$in})" ); // phpcs:ignore WordPress.DB
	}

	// ── Read ─────────────────────────────────────────────────────

	public static function get_lead( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . self::table_name() . ' WHERE id = %d',
			(int) $id
		) );
	}

	public static function get_leads( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'   => '',
			'search'   => '',
			'per_page' => 20,
			'paged'    => 1,
			'order'    => 'DESC',
		);
		$a = wp_parse_args( $args, $defaults );

		$table  = self::table_name();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $a['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = $a['status'];
		}

		if ( ! empty( $a['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $a['search'] ) . '%';
			$where[]  = '(name LIKE %s OR phone LIKE %s OR email LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$order    = 'ASC' === strtoupper( $a['order'] ) ? 'ASC' : 'DESC';
		$per_page = max( 1, (int) $a['per_page'] );
		$offset   = ( max( 1, (int) $a['paged'] ) - 1 ) * $per_page;

		$where_sql = implode( ' AND ', $where );
		$base_sql  = "FROM {$table} WHERE {$where_sql}";

		$count_sql = "SELECT COUNT(*) {$base_sql}";
		$rows_sql  = "SELECT * {$base_sql} ORDER BY created_at {$order} LIMIT %d OFFSET %d";

		$params_count = $params;
		$params_rows  = array_merge( $params, array( $per_page, $offset ) );

		if ( ! empty( $params_count ) ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params_count ) ); // phpcs:ignore WordPress.DB
		} else {
			$total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB
		}

		if ( ! empty( $params_rows ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( $rows_sql, $params_rows ) ); // phpcs:ignore WordPress.DB
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( $rows_sql, $per_page, $offset ) ); // phpcs:ignore WordPress.DB
		}

		return array(
			'rows'       => $rows ?: array(),
			'total'      => $total,
			'per_page'   => $per_page,
			'paged'      => (int) $a['paged'],
			'total_pages'=> (int) ceil( $total / $per_page ),
		);
	}

	public static function get_all_leads() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table_name() . ' ORDER BY created_at DESC' ); // phpcs:ignore WordPress.DB
	}

	// ── Stats ────────────────────────────────────────────────────

	public static function get_stats() {
		global $wpdb;
		$table = self::table_name();

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB
			"SELECT
				COUNT(*) AS total,
				SUM(status='new')      AS new_count,
				SUM(status='replied')  AS replied,
				SUM(DATE(created_at)=CURDATE()) AS today
			FROM {$table}"
		);

		return array(
			'total'   => isset( $row->total )     ? (int) $row->total     : 0,
			'new'     => isset( $row->new_count ) ? (int) $row->new_count : 0,
			'replied' => isset( $row->replied )   ? (int) $row->replied   : 0,
			'today'   => isset( $row->today )     ? (int) $row->today     : 0,
		);
	}

	/** Last 7 days lead counts for the mini chart. */
	public static function get_weekly_counts() {
		global $wpdb;
		$table = self::table_name();

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			"SELECT DATE(created_at) AS day, COUNT(*) AS cnt
			 FROM {$table}
			 WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
			 GROUP BY DATE(created_at)
			 ORDER BY day ASC"
		);

		$map = array();
		foreach ( (array) $rows as $r ) {
			$map[ $r->day ] = (int) $r->cnt;
		}

		$result = array();
		for ( $i = 6; $i >= 0; $i-- ) {
			$date            = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$result[ $date ] = isset( $map[ $date ] ) ? $map[ $date ] : 0;
		}

		return $result;
	}

	// ── Helpers ──────────────────────────────────────────────────

	public static function get_client_ip() {
		$headers = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_REAL_IP',
			'REMOTE_ADDR',
		);
		foreach ( $headers as $h ) {
			if ( empty( $_SERVER[ $h ] ) ) {
				continue;
			}
			$ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) )[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return '';
	}

	public static function get_analytics() {
		$defaults = array(
			'button_clicks'      => 0,
			'popup_opens'        => 0,
			'lead_submissions'   => 0,
			'whatsapp_redirects' => 0,
			'daily'              => array(),
		);

		return wp_parse_args( (array) get_option( self::ANALYTICS_OPTION, array() ), $defaults );
	}

	public static function increment_analytics( $event ) {
		$allowed = array( 'button_clicks', 'popup_opens', 'lead_submissions', 'whatsapp_redirects' );
		if ( ! in_array( $event, $allowed, true ) ) {
			return false;
		}

		$data = self::get_analytics();
		$data[ $event ] = isset( $data[ $event ] ) ? (int) $data[ $event ] + 1 : 1;

		$day = current_time( 'Y-m-d' );
		if ( empty( $data['daily'][ $day ] ) || ! is_array( $data['daily'][ $day ] ) ) {
			$data['daily'][ $day ] = array(
				'button_clicks'      => 0,
				'popup_opens'        => 0,
				'lead_submissions'   => 0,
				'whatsapp_redirects' => 0,
			);
		}

		$data['daily'][ $day ][ $event ] = isset( $data['daily'][ $day ][ $event ] ) ? (int) $data['daily'][ $day ][ $event ] + 1 : 1;

		update_option( self::ANALYTICS_OPTION, $data );

		return true;
	}

	public static function get_dashboard_metrics() {
		$analytics   = self::get_analytics();
		$button      = (int) $analytics['button_clicks'];
		$leads       = (int) $analytics['lead_submissions'];
		$redirects   = (int) $analytics['whatsapp_redirects'];
		$conversion  = $button > 0 ? round( ( $leads / $button ) * 100, 1 ) : 0;

		return array(
			'button_clicks'      => $button,
			'popup_opens'        => (int) $analytics['popup_opens'],
			'lead_submissions'   => $leads,
			'whatsapp_redirects' => $redirects,
			'conversion_rate'    => $conversion,
		);
	}
}
