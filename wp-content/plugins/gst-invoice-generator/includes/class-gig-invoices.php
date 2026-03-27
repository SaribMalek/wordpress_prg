<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GIG_Invoices {
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'generate_gst_invoice' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'render_my_account_button' ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'add_my_account_order_action' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'render_admin_order_button' ) );
		add_filter( 'woocommerce_email_attachments', array( __CLASS__, 'attach_invoice_to_email' ), 10, 3 );
		add_action( 'admin_post_gig_download_invoice', array( __CLASS__, 'handle_invoice_download' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'render_product_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_fields' ) );
	}

	public static function generate_gst_invoice( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$invoice_number = get_post_meta( $order_id, '_invoice_number', true );
		if ( empty( $invoice_number ) ) {
			$invoice_number = self::generate_invoice_number();
			update_post_meta( $order_id, '_invoice_number', $invoice_number );
		}

		$invoice_data = self::build_invoice_data( $order, $invoice_number );
		update_post_meta( $order_id, '_gst_data', $invoice_data['gst'] );

		$file_path = self::get_invoice_file_path( $order_id, $invoice_number );
		GIG_PDF::generate( $invoice_data, $file_path );
		update_post_meta( $order_id, '_gst_invoice_path', $file_path );
		update_post_meta( $order_id, '_gst_invoice_generated_at', current_time( 'mysql' ) );
	}

	protected static function generate_invoice_number() {
		$counter = (int) get_option( 'gig_invoice_counter', 0 );
		$counter++;
		update_option( 'gig_invoice_counter', $counter, false );

		$prefix = trim( (string) GIG_Settings::get_setting( 'invoice_prefix', 'GST' ) );
		return sprintf( '%1$s-%2$s-%3$05d', $prefix ?: 'GST', gmdate( 'Y' ), $counter );
	}

	protected static function build_invoice_data( $order, $invoice_number ) {
		$settings    = GIG_Settings::get_settings();
		$store_state = strtoupper( trim( (string) $settings['company_state'] ) );
		$order_state = strtoupper( trim( (string) ( $order->get_shipping_state() ?: $order->get_billing_state() ) ) );
		$is_intrastate = ( '' !== $store_state && '' !== $order_state && $store_state === $order_state );
		$items       = array();
		$gst_totals  = array(
			'taxable_total' => 0,
			'gst_total'     => 0,
			'cgst'          => 0,
			'sgst'          => 0,
			'igst'          => 0,
			'is_intrastate' => $is_intrastate,
		);

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product      = $item->get_product();
			$quantity     = max( 1, (float) $item->get_quantity() );
			$line_total   = (float) $item->get_total();
			$line_tax     = (float) $item->get_total_tax();
			$line_subtotal = (float) $item->get_subtotal();
			$taxable      = $line_total > 0 ? $line_total : $line_subtotal;
			$gst_rate     = $product ? (float) get_post_meta( $product->get_id(), '_gig_gst_rate', true ) : 0;
			$hsn_code     = $product ? (string) get_post_meta( $product->get_id(), '_hsn_code', true ) : '';

			if ( $gst_rate <= 0 ) {
				$gst_rate = (float) $settings['default_tax_rate'];
			}

			$gst_amount = $line_tax;
			if ( $gst_amount <= 0 && $gst_rate > 0 ) {
				$gst_amount = $taxable * ( $gst_rate / 100 );
			}

			$items[] = array(
				'item_id'         => $item_id,
				'name'            => $item->get_name(),
				'quantity'        => $quantity,
				'line_subtotal'   => $line_subtotal,
				'taxable_amount'  => $taxable,
				'gst_rate'        => $gst_rate,
				'gst_amount'      => $gst_amount,
				'line_total'      => $taxable + $gst_amount,
				'hsn_code'        => $hsn_code ?: '-',
			);

			$gst_totals['taxable_total'] += $taxable;
			$gst_totals['gst_total']     += $gst_amount;
		}

		if ( $is_intrastate ) {
			$gst_totals['cgst'] = $gst_totals['gst_total'] / 2;
			$gst_totals['sgst'] = $gst_totals['gst_total'] / 2;
		} else {
			$gst_totals['igst'] = $gst_totals['gst_total'];
		}

		return array(
			'invoice_number' => $invoice_number,
			'generated_at'   => current_time( 'mysql' ),
			'company'        => array(
				'name'       => (string) $settings['company_name'],
				'gst_number' => (string) $settings['gst_number'],
				'address'    => (string) $settings['company_address'],
				'state'      => (string) $settings['company_state'],
				'logo_url'   => (string) $settings['logo_url'],
			),
			'order'          => array(
				'id'            => $order->get_id(),
				'number'        => $order->get_order_number(),
				'currency'      => $order->get_currency(),
				'total'         => (float) $order->get_total(),
				'customer_name' => trim( $order->get_formatted_billing_full_name() ) ?: trim( $order->get_formatted_shipping_full_name() ),
			),
			'items'          => $items,
			'gst'            => $gst_totals,
		);
	}

	protected static function get_invoice_file_path( $order_id, $invoice_number ) {
		$upload_dir = wp_upload_dir();
		$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'gst-invoices/';

		if ( ! file_exists( $base_dir ) ) {
			wp_mkdir_p( $base_dir );
		}

		$file_name = sanitize_file_name( strtolower( $invoice_number ) . '-order-' . $order_id . '.pdf' );
		return $base_dir . $file_name;
	}

	protected static function maybe_generate_invoice( $order_id ) {
		$file_path = get_post_meta( $order_id, '_gst_invoice_path', true );
		if ( ! empty( $file_path ) && file_exists( $file_path ) ) {
			return $file_path;
		}

		self::generate_gst_invoice( $order_id );
		return get_post_meta( $order_id, '_gst_invoice_path', true );
	}

	public static function get_download_url( $order_id ) {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=gig_download_invoice&order_id=' . absint( $order_id ) ),
			'gig_download_invoice_' . absint( $order_id )
		);
	}

	public static function render_my_account_button( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		echo '<p><a class="button" href="' . esc_url( self::get_download_url( $order->get_id() ) ) . '">' . esc_html__( 'Download GST Invoice', 'gst-invoice-generator' ) . '</a></p>';
	}

	public static function add_my_account_order_action( $actions, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $actions;
		}

		$actions['gig_invoice'] = array(
			'url'  => self::get_download_url( $order->get_id() ),
			'name' => __( 'GST Invoice', 'gst-invoice-generator' ),
		);

		return $actions;
	}

	public static function render_admin_order_button( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		echo '<p><a class="button button-secondary" href="' . esc_url( self::get_download_url( $order->get_id() ) ) . '">' . esc_html__( 'Download GST Invoice', 'gst-invoice-generator' ) . '</a></p>';
	}

	public static function handle_invoice_download() {
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		if ( $order_id <= 0 || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'gig_download_invoice_' . $order_id ) ) {
			wp_die( esc_html__( 'Invalid invoice download request.', 'gst-invoice-generator' ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			wp_die( esc_html__( 'Order not found.', 'gst-invoice-generator' ) );
		}

		$current_user_id = get_current_user_id();
		$is_admin        = current_user_can( 'manage_woocommerce' );
		$is_owner        = $current_user_id && (int) $order->get_user_id() === (int) $current_user_id;

		if ( ! $is_admin && ! $is_owner ) {
			wp_die( esc_html__( 'You are not allowed to access this invoice.', 'gst-invoice-generator' ) );
		}

		$file_path = self::maybe_generate_invoice( $order_id );
		if ( empty( $file_path ) || ! file_exists( $file_path ) ) {
			wp_die( esc_html__( 'Invoice PDF could not be generated.', 'gst-invoice-generator' ) );
		}

		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . basename( $file_path ) . '"' );
		header( 'Content-Length: ' . filesize( $file_path ) );
		readfile( $file_path );
		exit;
	}

	public static function attach_invoice_to_email( $attachments, $email_id, $order ) {
		if ( 'yes' !== GIG_Settings::get_setting( 'email_enabled', 'yes' ) ) {
			return $attachments;
		}

		if ( ! $order instanceof WC_Order ) {
			return $attachments;
		}

		if ( ! in_array( $email_id, array( 'customer_completed_order', 'customer_processing_order' ), true ) ) {
			return $attachments;
		}

		$file_path = self::maybe_generate_invoice( $order->get_id() );
		if ( ! empty( $file_path ) && file_exists( $file_path ) ) {
			$attachments[] = $file_path;
		}

		return $attachments;
	}

	public static function render_product_fields() {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_hsn_code',
				'label'       => __( 'HSN/SAC Code', 'gst-invoice-generator' ),
				'description' => __( 'Used on the GST invoice PDF.', 'gst-invoice-generator' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => '_gig_gst_rate',
				'label'             => __( 'GST Rate (%)', 'gst-invoice-generator' ),
				'description'       => __( 'Leave empty to use the default GST rate from plugin settings.', 'gst-invoice-generator' ),
				'desc_tip'          => true,
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
			)
		);
		echo '</div>';
	}

	public static function save_product_fields( $product_id ) {
		if ( isset( $_POST['_hsn_code'] ) ) {
			update_post_meta( $product_id, '_hsn_code', sanitize_text_field( wp_unslash( $_POST['_hsn_code'] ) ) );
		}

		if ( isset( $_POST['_gig_gst_rate'] ) ) {
			update_post_meta( $product_id, '_gig_gst_rate', wc_format_decimal( wp_unslash( $_POST['_gig_gst_rate'] ) ) );
		}
	}
}
