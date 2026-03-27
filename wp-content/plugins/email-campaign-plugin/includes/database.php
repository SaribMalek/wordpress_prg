<?php
/**
 * Database functions.
 *
 * @package EmailCampaignCsvManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eccm_create_database_table() {
	global $wpdb;

	$table_name      = eccm_get_table_name();
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE {$table_name} (
		id INT AUTO_INCREMENT PRIMARY KEY,
		name VARCHAR(200) NOT NULL,
		email VARCHAR(254) NOT NULL,
		company VARCHAR(200) NOT NULL,
		email_sent_flag TINYINT(1) DEFAULT 0,
		email_opened_flag TINYINT(1) DEFAULT 0,
		email_valid_flag TINYINT(1) NULL DEFAULT NULL,
		email_validation_status VARCHAR(50) NOT NULL DEFAULT '',
		email_validation_checked_at DATETIME NULL,
		sent_time DATETIME NULL,
		open_time DATETIME NULL,
		ip_address VARCHAR(100) NULL,
		created_at DATETIME NOT NULL,
		UNIQUE KEY email (email),
		KEY idx_sent_flag (email_sent_flag),
		KEY idx_valid_flag (email_valid_flag),
		KEY idx_opened_flag (email_opened_flag),
		KEY idx_created_at (created_at)
	) {$charset_collate};";

	dbDelta( $sql );
}
