<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBTK_Post_Types {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type(
			'ibtk_invoice',
			array(
				'labels' => array(
					'name'          => __( 'GST Invoices', 'indian-business-toolkit' ),
					'singular_name' => __( 'GST Invoice', 'indian-business-toolkit' ),
					'add_new_item'  => __( 'Add New GST Invoice', 'indian-business-toolkit' ),
					'edit_item'     => __( 'Edit GST Invoice', 'indian-business-toolkit' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'supports'     => array( 'title' ),
				'menu_icon'    => 'dashicons-media-spreadsheet',
			)
		);
	}
}
