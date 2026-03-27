<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'cron_schedules', 'aics_register_cron_schedules' );
add_action( AICS_CRON_HOOK, 'aics_run_auto_blog_job' );

function aics_register_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['aics_weekly'] ) ) {
		$schedules['aics_weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Once Weekly (AI Content Suite)', 'ai-content-suite' ),
		);
	}

	return $schedules;
}

function aics_get_cron_recurrence() {
	return 'weekly' === aics_get_setting( 'auto_blog_frequency', 'daily' ) ? 'aics_weekly' : 'daily';
}

function aics_schedule_auto_blog_event() {
	wp_clear_scheduled_hook( AICS_CRON_HOOK );

	if ( ! aics_get_setting( 'auto_blog_enabled', 0 ) ) {
		return;
	}

	if ( ! wp_next_scheduled( AICS_CRON_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, aics_get_cron_recurrence(), AICS_CRON_HOOK );
	}
}

function aics_run_auto_blog_job() {
	if ( ! aics_get_setting( 'auto_blog_enabled', 0 ) ) {
		return;
	}

	$keyword = aics_get_next_keyword_from_queue();

	if ( '' === $keyword ) {
		return;
	}

	$result = aics_create_blog_post_from_keyword(
		$keyword,
		array(
			'post_status' => aics_get_setting( 'auto_blog_post_status', 'draft' ),
			'category'    => absint( aics_get_setting( 'auto_blog_category', 0 ) ),
			'author'      => absint( aics_get_setting( 'auto_blog_author', 1 ) ),
		)
	);

	if ( is_wp_error( $result ) ) {
		error_log( '[AICS] Auto blog generation failed: ' . $result->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
