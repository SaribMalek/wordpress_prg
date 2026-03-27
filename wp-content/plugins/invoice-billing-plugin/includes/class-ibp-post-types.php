<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBP_Post_Types {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type(
			'ibp_client',
			array(
				'labels' => array(
					'name'          => __( 'Clients', 'invoice-billing-plugin' ),
					'singular_name' => __( 'Client', 'invoice-billing-plugin' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'supports'     => array( 'title' ),
				'menu_icon'    => 'dashicons-groups',
			)
		);

		register_post_type(
			'ibp_invoice',
			array(
				'labels' => array(
					'name'          => __( 'Invoices', 'invoice-billing-plugin' ),
					'singular_name' => __( 'Invoice', 'invoice-billing-plugin' ),
					'add_new_item'  => __( 'Add New Invoice', 'invoice-billing-plugin' ),
					'edit_item'     => __( 'Edit Invoice', 'invoice-billing-plugin' ),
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
