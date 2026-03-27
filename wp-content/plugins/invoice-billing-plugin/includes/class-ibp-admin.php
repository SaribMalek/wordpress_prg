<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBP_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post_ibp_client', array( __CLASS__, 'save_client_meta' ) );
		add_action( 'save_post_ibp_invoice', array( __CLASS__, 'save_invoice_meta' ) );
		add_filter( 'manage_ibp_invoice_posts_columns', array( __CLASS__, 'invoice_columns' ) );
		add_action( 'manage_ibp_invoice_posts_custom_column', array( __CLASS__, 'render_invoice_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'invoice_row_actions' ), 10, 2 );
		add_action( 'admin_post_ibp_send_invoice', array( __CLASS__, 'send_invoice_email' ) );
		add_action( 'admin_post_ibp_download_invoice_pdf', array( __CLASS__, 'download_invoice_pdf' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function register_menu() {
		add_menu_page( __( 'Invoices', 'invoice-billing-plugin' ), __( 'Invoices', 'invoice-billing-plugin' ), 'manage_options', 'ibp-dashboard', array( __CLASS__, 'render_dashboard' ), 'dashicons-money-alt', 26 );
		add_submenu_page( 'ibp-dashboard', __( 'Dashboard', 'invoice-billing-plugin' ), __( 'Dashboard', 'invoice-billing-plugin' ), 'manage_options', 'ibp-dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'ibp-dashboard', __( 'Invoices', 'invoice-billing-plugin' ), __( 'Invoices', 'invoice-billing-plugin' ), 'manage_options', 'edit.php?post_type=ibp_invoice' );
		add_submenu_page( 'ibp-dashboard', __( 'Clients', 'invoice-billing-plugin' ), __( 'Clients', 'invoice-billing-plugin' ), 'manage_options', 'edit.php?post_type=ibp_client' );
		add_submenu_page( 'ibp-dashboard', __( 'Settings', 'invoice-billing-plugin' ), __( 'Settings', 'invoice-billing-plugin' ), 'manage_options', 'ibp-settings', array( __CLASS__, 'render_settings' ) );
	}

	public static function enqueue( $hook ) {
		$allowed = array( 'ibp_page_ibp-settings', 'toplevel_page_ibp-dashboard', 'post.php', 'post-new.php' );
		if ( ! in_array( $hook, $allowed, true ) ) {
			return;
		}

		wp_enqueue_style( 'ibp-admin', IBP_URL . 'assets/css/admin.css', array(), IBP_VERSION );
		wp_enqueue_script( 'ibp-admin', IBP_URL . 'assets/js/admin.js', array( 'jquery', 'wp-util' ), IBP_VERSION, true );
		wp_localize_script( 'ibp-admin', 'ibpAdmin', array( 'currency' => self::get_settings()['currency'] ) );
	}

	public static function register_meta_boxes() {
		add_meta_box( 'ibp-client-details', __( 'Client Details', 'invoice-billing-plugin' ), array( __CLASS__, 'render_client_meta_box' ), 'ibp_client', 'normal', 'high' );
		add_meta_box( 'ibp-invoice-details', __( 'Invoice Details', 'invoice-billing-plugin' ), array( __CLASS__, 'render_invoice_meta_box' ), 'ibp_invoice', 'normal', 'high' );
		add_meta_box( 'ibp-invoice-actions', __( 'Invoice Actions', 'invoice-billing-plugin' ), array( __CLASS__, 'render_invoice_actions_box' ), 'ibp_invoice', 'side', 'high' );
	}

	public static function render_client_meta_box( $post ) {
		wp_nonce_field( 'ibp_save_client', 'ibp_client_nonce' );
		$email   = get_post_meta( $post->ID, '_ibp_client_email', true );
		$phone   = get_post_meta( $post->ID, '_ibp_client_phone', true );
		$company = get_post_meta( $post->ID, '_ibp_client_company', true );
		$address = get_post_meta( $post->ID, '_ibp_client_address', true );
		?>
		<div class="ibp-grid">
			<label><span><?php esc_html_e( 'Email', 'invoice-billing-plugin' ); ?></span><input type="email" name="ibp_client_email" value="<?php echo esc_attr( $email ); ?>"></label>
			<label><span><?php esc_html_e( 'Phone', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_client_phone" value="<?php echo esc_attr( $phone ); ?>"></label>
			<label><span><?php esc_html_e( 'Company', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_client_company" value="<?php echo esc_attr( $company ); ?>"></label>
			<label class="ibp-grid-full"><span><?php esc_html_e( 'Address', 'invoice-billing-plugin' ); ?></span><textarea name="ibp_client_address" rows="4"><?php echo esc_textarea( $address ); ?></textarea></label>
		</div>
		<?php
	}

	public static function render_invoice_meta_box( $post ) {
		wp_nonce_field( 'ibp_save_invoice', 'ibp_invoice_nonce' );
		$clients         = get_posts( array( 'post_type' => 'ibp_client', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$client_id       = get_post_meta( $post->ID, '_ibp_client_id', true );
		$invoice_number  = get_post_meta( $post->ID, '_ibp_invoice_number', true );
		$status          = get_post_meta( $post->ID, '_ibp_status', true ) ?: 'unpaid';
		$issue_date      = get_post_meta( $post->ID, '_ibp_issue_date', true ) ?: current_time( 'Y-m-d' );
		$due_date        = get_post_meta( $post->ID, '_ibp_due_date', true );
		$currency        = get_post_meta( $post->ID, '_ibp_currency', true ) ?: self::get_settings()['currency'];
		$tax_rate        = get_post_meta( $post->ID, '_ibp_tax_rate', true ) ?: '0';
		$items           = get_post_meta( $post->ID, '_ibp_items', true );
		$items           = is_array( $items ) && ! empty( $items ) ? $items : array( array( 'description' => '', 'qty' => 1, 'price' => 0 ) );
		$notes           = get_post_meta( $post->ID, '_ibp_notes', true );
		$payment_gateway = get_post_meta( $post->ID, '_ibp_payment_gateway', true ) ?: self::get_settings()['default_gateway'];
		?>
		<div class="ibp-grid">
			<label><span><?php esc_html_e( 'Client', 'invoice-billing-plugin' ); ?></span><select name="ibp_client_id"><option value=""><?php esc_html_e( 'Select client', 'invoice-billing-plugin' ); ?></option><?php foreach ( $clients as $client ) : ?><option value="<?php echo esc_attr( $client->ID ); ?>" <?php selected( (int) $client_id, (int) $client->ID ); ?>><?php echo esc_html( $client->post_title ); ?></option><?php endforeach; ?></select></label>
			<label><span><?php esc_html_e( 'Invoice Number', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_invoice_number" value="<?php echo esc_attr( $invoice_number ); ?>" placeholder="INV-0001"></label>
			<label><span><?php esc_html_e( 'Status', 'invoice-billing-plugin' ); ?></span><select name="ibp_status"><option value="draft" <?php selected( $status, 'draft' ); ?>><?php esc_html_e( 'Draft', 'invoice-billing-plugin' ); ?></option><option value="unpaid" <?php selected( $status, 'unpaid' ); ?>><?php esc_html_e( 'Unpaid', 'invoice-billing-plugin' ); ?></option><option value="paid" <?php selected( $status, 'paid' ); ?>><?php esc_html_e( 'Paid', 'invoice-billing-plugin' ); ?></option><option value="overdue" <?php selected( $status, 'overdue' ); ?>><?php esc_html_e( 'Overdue', 'invoice-billing-plugin' ); ?></option></select></label>
			<label><span><?php esc_html_e( 'Issue Date', 'invoice-billing-plugin' ); ?></span><input type="date" name="ibp_issue_date" value="<?php echo esc_attr( $issue_date ); ?>"></label>
			<label><span><?php esc_html_e( 'Due Date', 'invoice-billing-plugin' ); ?></span><input type="date" name="ibp_due_date" value="<?php echo esc_attr( $due_date ); ?>"></label>
			<label><span><?php esc_html_e( 'Currency', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_currency" value="<?php echo esc_attr( $currency ); ?>"></label>
			<label><span><?php esc_html_e( 'Tax Rate %', 'invoice-billing-plugin' ); ?></span><input type="number" step="0.01" min="0" name="ibp_tax_rate" value="<?php echo esc_attr( $tax_rate ); ?>"></label>
			<label><span><?php esc_html_e( 'Gateway', 'invoice-billing-plugin' ); ?></span><select name="ibp_payment_gateway"><option value="paypal" <?php selected( $payment_gateway, 'paypal' ); ?>>PayPal</option><option value="stripe" <?php selected( $payment_gateway, 'stripe' ); ?>>Stripe</option><option value="razorpay" <?php selected( $payment_gateway, 'razorpay' ); ?>>Razorpay</option></select></label>
		</div>
		<h3><?php esc_html_e( 'Invoice Items', 'invoice-billing-plugin' ); ?></h3>
		<table class="widefat ibp-items-table" id="ibp-items-table"><thead><tr><th><?php esc_html_e( 'Description', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Qty', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Price', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Line Total', 'invoice-billing-plugin' ); ?></th><th></th></tr></thead><tbody><?php foreach ( $items as $index => $item ) : ?><tr class="ibp-item-row"><td><input type="text" name="ibp_items[<?php echo esc_attr( $index ); ?>][description]" value="<?php echo esc_attr( $item['description'] ?? '' ); ?>"></td><td><input type="number" class="ibp-item-qty" step="1" min="1" name="ibp_items[<?php echo esc_attr( $index ); ?>][qty]" value="<?php echo esc_attr( $item['qty'] ?? 1 ); ?>"></td><td><input type="number" class="ibp-item-price" step="0.01" min="0" name="ibp_items[<?php echo esc_attr( $index ); ?>][price]" value="<?php echo esc_attr( $item['price'] ?? 0 ); ?>"></td><td><strong class="ibp-line-total">0.00</strong></td><td><button type="button" class="button ibp-remove-row"><?php esc_html_e( 'Remove', 'invoice-billing-plugin' ); ?></button></td></tr><?php endforeach; ?></tbody></table>
		<p><button type="button" class="button button-secondary" id="ibp-add-row"><?php esc_html_e( 'Add Item', 'invoice-billing-plugin' ); ?></button></p>
		<div class="ibp-totals"><p><strong><?php esc_html_e( 'Subtotal:', 'invoice-billing-plugin' ); ?></strong> <span id="ibp-subtotal">0.00</span></p><p><strong><?php esc_html_e( 'Tax:', 'invoice-billing-plugin' ); ?></strong> <span id="ibp-tax-total">0.00</span></p><p><strong><?php esc_html_e( 'Grand Total:', 'invoice-billing-plugin' ); ?></strong> <span id="ibp-grand-total">0.00</span></p></div>
		<label class="ibp-grid-full"><span><?php esc_html_e( 'Notes', 'invoice-billing-plugin' ); ?></span><textarea name="ibp_notes" rows="5"><?php echo esc_textarea( $notes ); ?></textarea></label>
		<script type="text/html" id="tmpl-ibp-item-row"><tr class="ibp-item-row"><td><input type="text" name="ibp_items[{{data.index}}][description]" value=""></td><td><input type="number" class="ibp-item-qty" step="1" min="1" name="ibp_items[{{data.index}}][qty]" value="1"></td><td><input type="number" class="ibp-item-price" step="0.01" min="0" name="ibp_items[{{data.index}}][price]" value="0"></td><td><strong class="ibp-line-total">0.00</strong></td><td><button type="button" class="button ibp-remove-row"><?php esc_html_e( 'Remove', 'invoice-billing-plugin' ); ?></button></td></tr></script>
		<?php
	}

	public static function render_invoice_actions_box( $post ) {
		$invoice_number = get_post_meta( $post->ID, '_ibp_invoice_number', true );
		$public_url     = self::get_invoice_public_url( $post->ID );
		?>
		<p><strong><?php esc_html_e( 'Public Invoice URL', 'invoice-billing-plugin' ); ?></strong></p>
		<p><a href="<?php echo esc_url( $public_url ); ?>" target="_blank"><?php echo esc_html( $public_url ); ?></a></p>
		<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibp_send_invoice&invoice_id=' . $post->ID ), 'ibp_send_invoice_' . $post->ID ) ); ?>"><?php esc_html_e( 'Send Invoice Email', 'invoice-billing-plugin' ); ?></a></p>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibp_download_invoice_pdf&invoice_id=' . $post->ID ), 'ibp_download_invoice_' . $post->ID ) ); ?>"><?php esc_html_e( 'Download PDF', 'invoice-billing-plugin' ); ?></a></p>
		<p><strong><?php esc_html_e( 'Invoice Number:', 'invoice-billing-plugin' ); ?></strong> <?php echo esc_html( $invoice_number ?: __( 'Will be generated on save', 'invoice-billing-plugin' ) ); ?></p>
		<?php
	}

	public static function save_client_meta( $post_id ) {
		if ( ! isset( $_POST['ibp_client_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibp_client_nonce'] ) ), 'ibp_save_client' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		update_post_meta( $post_id, '_ibp_client_email', sanitize_email( wp_unslash( $_POST['ibp_client_email'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibp_client_phone', sanitize_text_field( wp_unslash( $_POST['ibp_client_phone'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibp_client_company', sanitize_text_field( wp_unslash( $_POST['ibp_client_company'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibp_client_address', sanitize_textarea_field( wp_unslash( $_POST['ibp_client_address'] ?? '' ) ) );
	}

	public static function save_invoice_meta( $post_id ) {
		if ( ! isset( $_POST['ibp_invoice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibp_invoice_nonce'] ) ), 'ibp_save_invoice' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$invoice_number = sanitize_text_field( wp_unslash( $_POST['ibp_invoice_number'] ?? '' ) );
		if ( '' === $invoice_number ) {
			$invoice_number = self::generate_invoice_number();
		}

		$items    = isset( $_POST['ibp_items'] ) ? (array) wp_unslash( $_POST['ibp_items'] ) : array();
		$clean    = array();
		$subtotal = 0;

		foreach ( $items as $item ) {
			$description = sanitize_text_field( $item['description'] ?? '' );
			$qty         = max( 1, (int) ( $item['qty'] ?? 1 ) );
			$price       = round( (float) ( $item['price'] ?? 0 ), 2 );
			if ( '' === $description && 0 === $price ) {
				continue;
			}
			$line_total = round( $qty * $price, 2 );
			$subtotal  += $line_total;
			$clean[]    = array( 'description' => $description, 'qty' => $qty, 'price' => $price, 'line_total' => $line_total );
		}

		$tax_rate    = round( (float) ( $_POST['ibp_tax_rate'] ?? 0 ), 2 );
		$tax_total   = round( $subtotal * ( $tax_rate / 100 ), 2 );
		$grand_total = round( $subtotal + $tax_total, 2 );
		$status      = sanitize_key( wp_unslash( $_POST['ibp_status'] ?? 'unpaid' ) );
		$due_date    = sanitize_text_field( wp_unslash( $_POST['ibp_due_date'] ?? '' ) );

		if ( 'paid' !== $status && $due_date && strtotime( $due_date ) < strtotime( current_time( 'Y-m-d' ) ) ) {
			$status = 'overdue';
		}

		update_post_meta( $post_id, '_ibp_client_id', absint( $_POST['ibp_client_id'] ?? 0 ) );
		update_post_meta( $post_id, '_ibp_invoice_number', $invoice_number );
		update_post_meta( $post_id, '_ibp_status', $status );
		update_post_meta( $post_id, '_ibp_issue_date', sanitize_text_field( wp_unslash( $_POST['ibp_issue_date'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibp_due_date', $due_date );
		update_post_meta( $post_id, '_ibp_currency', sanitize_text_field( wp_unslash( $_POST['ibp_currency'] ?? 'INR' ) ) );
		update_post_meta( $post_id, '_ibp_tax_rate', $tax_rate );
		update_post_meta( $post_id, '_ibp_items', $clean );
		update_post_meta( $post_id, '_ibp_subtotal', $subtotal );
		update_post_meta( $post_id, '_ibp_tax_total', $tax_total );
		update_post_meta( $post_id, '_ibp_total', $grand_total );
		update_post_meta( $post_id, '_ibp_notes', sanitize_textarea_field( wp_unslash( $_POST['ibp_notes'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibp_payment_gateway', sanitize_key( wp_unslash( $_POST['ibp_payment_gateway'] ?? 'paypal' ) ) );
		if ( ! get_post_meta( $post_id, '_ibp_public_token', true ) ) {
			update_post_meta( $post_id, '_ibp_public_token', wp_generate_password( 20, false, false ) );
		}
	}

	public static function invoice_columns( $columns ) {
		$columns['ibp_number'] = __( 'Invoice #', 'invoice-billing-plugin' );
		$columns['ibp_client'] = __( 'Client', 'invoice-billing-plugin' );
		$columns['ibp_status'] = __( 'Status', 'invoice-billing-plugin' );
		$columns['ibp_total']  = __( 'Total', 'invoice-billing-plugin' );
		return $columns;
	}

	public static function render_invoice_column( $column, $post_id ) {
		if ( 'ibp_number' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ibp_invoice_number', true ) );
		} elseif ( 'ibp_client' === $column ) {
			$client_id = (int) get_post_meta( $post_id, '_ibp_client_id', true );
			echo esc_html( $client_id ? get_the_title( $client_id ) : '—' );
		} elseif ( 'ibp_status' === $column ) {
			echo esc_html( ucfirst( get_post_meta( $post_id, '_ibp_status', true ) ?: 'draft' ) );
		} elseif ( 'ibp_total' === $column ) {
			echo esc_html( self::format_money( (float) get_post_meta( $post_id, '_ibp_total', true ), get_post_meta( $post_id, '_ibp_currency', true ) ?: self::get_settings()['currency'] ) );
		}
	}

	public static function invoice_row_actions( $actions, $post ) {
		if ( 'ibp_invoice' === $post->post_type ) {
			$actions['ibp_view'] = '<a href="' . esc_url( self::get_invoice_public_url( $post->ID ) ) . '" target="_blank">' . esc_html__( 'View Invoice', 'invoice-billing-plugin' ) . '</a>';
		}
		return $actions;
	}

	public static function send_invoice_email() {
		$invoice_id = absint( $_GET['invoice_id'] ?? 0 );
		check_admin_referer( 'ibp_send_invoice_' . $invoice_id );
		$client_id    = (int) get_post_meta( $invoice_id, '_ibp_client_id', true );
		$client_email = get_post_meta( $client_id, '_ibp_client_email', true );
		if ( ! $client_email ) {
			wp_safe_redirect( wp_get_referer() ?: admin_url() );
			exit;
		}
		$invoice_no = get_post_meta( $invoice_id, '_ibp_invoice_number', true );
		$public_url = self::get_invoice_public_url( $invoice_id );
		wp_mail( $client_email, sprintf( __( 'Invoice %s from %s', 'invoice-billing-plugin' ), $invoice_no, get_bloginfo( 'name' ) ), sprintf( __( "Hello,\n\nYour invoice is ready.\n\nView invoice: %s\n\nThank you.", 'invoice-billing-plugin' ), $public_url ) );
		update_post_meta( $invoice_id, '_ibp_last_sent', current_time( 'mysql' ) );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	public static function download_invoice_pdf() {
		$invoice_id = absint( $_GET['invoice_id'] ?? 0 );
		check_admin_referer( 'ibp_download_invoice_' . $invoice_id );
		$invoice = self::get_invoice_data( $invoice_id );
		if ( ! $invoice ) {
			wp_die( esc_html__( 'Invoice not found.', 'invoice-billing-plugin' ) );
		}
		$lines = array( 'Invoice ' . $invoice['invoice_number'], 'Client: ' . $invoice['client_name'], 'Status: ' . ucfirst( $invoice['status'] ), 'Issue Date: ' . $invoice['issue_date'], 'Due Date: ' . $invoice['due_date'], 'Total: ' . self::format_money( $invoice['total'], $invoice['currency'] ), '' );
		foreach ( $invoice['items'] as $item ) {
			$lines[] = $item['description'] . ' | Qty: ' . $item['qty'] . ' | Price: ' . $item['price'] . ' | Total: ' . $item['line_total'];
		}
		$y = 760;
		$stream = "BT\n/F1 12 Tf\n";
		foreach ( $lines as $line ) {
			$safe    = str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), $line );
			$stream .= sprintf( "72 %d Td (%s) Tj\n", $y, $safe );
			$y      -= 20;
		}
		$stream .= "ET";
		$pdf = "%PDF-1.3\n";
		$objects = array(
			"1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
			"2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
			"3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n",
			"4 0 obj << /Length " . strlen( $stream ) . " >> stream\n" . $stream . "\nendstream endobj\n",
			"5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
		);
		$offsets = array( 0 );
		foreach ( $objects as $object ) {
			$offsets[] = strlen( $pdf );
			$pdf      .= $object;
		}
		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . count( $offsets ) . "\n0000000000 65535 f \n";
		for ( $i = 1; $i < count( $offsets ); $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
		}
		$pdf .= "trailer << /Size " . count( $offsets ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $invoice['invoice_number'] ) . '.pdf"' );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function register_settings() {
		register_setting( 'ibp_settings_group', 'ibp_settings', array( __CLASS__, 'sanitize_settings' ) );
	}

	public static function sanitize_settings( $settings ) {
		return array(
			'company_name'      => sanitize_text_field( $settings['company_name'] ?? get_bloginfo( 'name' ) ),
			'company_email'     => sanitize_email( $settings['company_email'] ?? get_option( 'admin_email' ) ),
			'invoice_prefix'    => sanitize_text_field( $settings['invoice_prefix'] ?? 'INV-' ),
			'currency'          => sanitize_text_field( $settings['currency'] ?? 'INR' ),
			'default_gateway'   => sanitize_key( $settings['default_gateway'] ?? 'paypal' ),
			'paypal_url'        => esc_url_raw( $settings['paypal_url'] ?? '' ),
			'stripe_url'        => esc_url_raw( $settings['stripe_url'] ?? '' ),
			'razorpay_url'      => esc_url_raw( $settings['razorpay_url'] ?? '' ),
			'payment_button'    => sanitize_text_field( $settings['payment_button'] ?? 'Pay Now' ),
			'portal_page_title' => sanitize_text_field( $settings['portal_page_title'] ?? 'Client Portal' ),
		);
	}

	public static function get_settings() {
		return wp_parse_args(
			(array) get_option( 'ibp_settings', array() ),
			array(
				'company_name'      => get_bloginfo( 'name' ),
				'company_email'     => get_option( 'admin_email' ),
				'invoice_prefix'    => 'INV-',
				'currency'          => 'INR',
				'default_gateway'   => 'paypal',
				'paypal_url'        => '',
				'stripe_url'        => '',
				'razorpay_url'      => '',
				'payment_button'    => 'Pay Now',
				'portal_page_title' => 'Client Portal',
			)
		);
	}

	public static function render_dashboard() {
		$stats = self::get_dashboard_stats();
		?>
		<div class="wrap ibp-wrap">
			<h1><?php esc_html_e( 'Invoice Dashboard', 'invoice-billing-plugin' ); ?></h1>
			<div class="ibp-cards">
				<div class="ibp-card"><strong><?php echo esc_html( $stats['total_invoices'] ); ?></strong><span><?php esc_html_e( 'Invoices', 'invoice-billing-plugin' ); ?></span></div>
				<div class="ibp-card"><strong><?php echo esc_html( $stats['paid_count'] ); ?></strong><span><?php esc_html_e( 'Paid', 'invoice-billing-plugin' ); ?></span></div>
				<div class="ibp-card"><strong><?php echo esc_html( $stats['unpaid_count'] ); ?></strong><span><?php esc_html_e( 'Unpaid', 'invoice-billing-plugin' ); ?></span></div>
				<div class="ibp-card"><strong><?php echo esc_html( $stats['overdue_count'] ); ?></strong><span><?php esc_html_e( 'Overdue', 'invoice-billing-plugin' ); ?></span></div>
				<div class="ibp-card"><strong><?php echo esc_html( self::format_money( $stats['paid_revenue'], $stats['currency'] ) ); ?></strong><span><?php esc_html_e( 'Collected', 'invoice-billing-plugin' ); ?></span></div>
				<div class="ibp-card"><strong><?php echo esc_html( self::format_money( $stats['unpaid_revenue'], $stats['currency'] ) ); ?></strong><span><?php esc_html_e( 'Outstanding', 'invoice-billing-plugin' ); ?></span></div>
			</div>
			<p><?php esc_html_e( 'Use the Invoices and Clients menus to add billing records. Add the shortcode [ibp_client_portal] to any page for a simple client portal.', 'invoice-billing-plugin' ); ?></p>
			<div class="ibp-monetization">
				<div class="ibp-plan-card">
					<h2><?php esc_html_e( 'Free Version', 'invoice-billing-plugin' ); ?></h2>
					<ul>
						<li><?php esc_html_e( 'Basic invoices', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'PDF download', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'Manual payments', 'invoice-billing-plugin' ); ?></li>
					</ul>
				</div>
				<div class="ibp-plan-card ibp-plan-card--pro">
					<h2><?php esc_html_e( 'Pro Version', 'invoice-billing-plugin' ); ?></h2>
					<ul>
						<li><?php esc_html_e( 'Recurring billing', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'Payment gateways', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'Client portal', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'Reports', 'invoice-billing-plugin' ); ?></li>
						<li><?php esc_html_e( 'WooCommerce integration', 'invoice-billing-plugin' ); ?></li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	public static function render_settings() {
		$settings = self::get_settings();
		?>
		<div class="wrap ibp-wrap">
			<h1><?php esc_html_e( 'Invoice Settings', 'invoice-billing-plugin' ); ?></h1>
			<form method="post" action="options.php" class="ibp-settings-form">
				<?php settings_fields( 'ibp_settings_group' ); ?>
				<div class="ibp-grid">
					<label><span><?php esc_html_e( 'Company Name', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_settings[company_name]" value="<?php echo esc_attr( $settings['company_name'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Company Email', 'invoice-billing-plugin' ); ?></span><input type="email" name="ibp_settings[company_email]" value="<?php echo esc_attr( $settings['company_email'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Invoice Prefix', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_settings[invoice_prefix]" value="<?php echo esc_attr( $settings['invoice_prefix'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Currency', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_settings[currency]" value="<?php echo esc_attr( $settings['currency'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Default Gateway', 'invoice-billing-plugin' ); ?></span><select name="ibp_settings[default_gateway]"><option value="paypal" <?php selected( $settings['default_gateway'], 'paypal' ); ?>>PayPal</option><option value="stripe" <?php selected( $settings['default_gateway'], 'stripe' ); ?>>Stripe</option><option value="razorpay" <?php selected( $settings['default_gateway'], 'razorpay' ); ?>>Razorpay</option></select></label>
					<label><span><?php esc_html_e( 'PayPal Base URL', 'invoice-billing-plugin' ); ?></span><input type="url" name="ibp_settings[paypal_url]" value="<?php echo esc_attr( $settings['paypal_url'] ); ?>" placeholder="https://paypal.me/yourname"></label>
					<label><span><?php esc_html_e( 'Stripe Payment URL', 'invoice-billing-plugin' ); ?></span><input type="url" name="ibp_settings[stripe_url]" value="<?php echo esc_attr( $settings['stripe_url'] ); ?>" placeholder="https://buy.stripe.com/..."></label>
					<label><span><?php esc_html_e( 'Razorpay Payment URL', 'invoice-billing-plugin' ); ?></span><input type="url" name="ibp_settings[razorpay_url]" value="<?php echo esc_attr( $settings['razorpay_url'] ); ?>" placeholder="https://rzp.io/..."></label>
					<label><span><?php esc_html_e( 'Payment Button Text', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_settings[payment_button]" value="<?php echo esc_attr( $settings['payment_button'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Portal Title', 'invoice-billing-plugin' ); ?></span><input type="text" name="ibp_settings[portal_page_title]" value="<?php echo esc_attr( $settings['portal_page_title'] ); ?>"></label>
				</div>
				<?php submit_button( __( 'Save Settings', 'invoice-billing-plugin' ) ); ?>
			</form>
		</div>
		<?php
	}

	public static function get_dashboard_stats() {
		$settings = self::get_settings();
		$invoices = get_posts( array( 'post_type' => 'ibp_invoice', 'numberposts' => -1, 'post_status' => array( 'publish', 'draft' ) ) );
		$stats    = array( 'total_invoices' => count( $invoices ), 'paid_count' => 0, 'unpaid_count' => 0, 'overdue_count' => 0, 'paid_revenue' => 0, 'unpaid_revenue' => 0, 'currency' => $settings['currency'] );
		foreach ( $invoices as $invoice ) {
			$status = get_post_meta( $invoice->ID, '_ibp_status', true ) ?: 'draft';
			$total  = (float) get_post_meta( $invoice->ID, '_ibp_total', true );
			if ( 'paid' === $status ) {
				$stats['paid_count']++;
				$stats['paid_revenue'] += $total;
			} elseif ( 'overdue' === $status ) {
				$stats['overdue_count']++;
				$stats['unpaid_revenue'] += $total;
			} elseif ( 'unpaid' === $status ) {
				$stats['unpaid_count']++;
				$stats['unpaid_revenue'] += $total;
			}
		}
		return $stats;
	}

	public static function generate_invoice_number() {
		$settings = self::get_settings();
		$next     = (int) get_option( 'ibp_invoice_sequence', 0 ) + 1;
		update_option( 'ibp_invoice_sequence', $next );
		return ( $settings['invoice_prefix'] ?: 'INV-' ) . str_pad( (string) $next, 4, '0', STR_PAD_LEFT );
	}

	public static function get_invoice_public_url( $invoice_id ) {
		$token = get_post_meta( $invoice_id, '_ibp_public_token', true );
		if ( ! $token ) {
			$token = wp_generate_password( 20, false, false );
			update_post_meta( $invoice_id, '_ibp_public_token', $token );
		}
		return add_query_arg( array( 'ibp_invoice' => $invoice_id, 'token' => $token ), home_url( '/' ) );
	}

	public static function get_payment_url( $invoice_id ) {
		$settings = self::get_settings();
		$gateway  = get_post_meta( $invoice_id, '_ibp_payment_gateway', true ) ?: $settings['default_gateway'];
		$base_map = array( 'paypal' => $settings['paypal_url'], 'stripe' => $settings['stripe_url'], 'razorpay' => $settings['razorpay_url'] );
		$base     = $base_map[ $gateway ] ?? '';
		if ( ! $base ) {
			return '';
		}
		return add_query_arg( array( 'amount' => (float) get_post_meta( $invoice_id, '_ibp_total', true ), 'currency' => get_post_meta( $invoice_id, '_ibp_currency', true ) ?: $settings['currency'], 'invoice' => get_post_meta( $invoice_id, '_ibp_invoice_number', true ) ), $base );
	}

	public static function get_invoice_data( $invoice_id ) {
		$post = get_post( $invoice_id );
		if ( ! $post || 'ibp_invoice' !== $post->post_type ) {
			return false;
		}
		$client_id = (int) get_post_meta( $invoice_id, '_ibp_client_id', true );
		$items     = get_post_meta( $invoice_id, '_ibp_items', true );
		return array(
			'id'             => $invoice_id,
			'title'          => $post->post_title,
			'invoice_number' => get_post_meta( $invoice_id, '_ibp_invoice_number', true ),
			'status'         => get_post_meta( $invoice_id, '_ibp_status', true ) ?: 'draft',
			'issue_date'     => get_post_meta( $invoice_id, '_ibp_issue_date', true ),
			'due_date'       => get_post_meta( $invoice_id, '_ibp_due_date', true ),
			'currency'       => get_post_meta( $invoice_id, '_ibp_currency', true ) ?: self::get_settings()['currency'],
			'subtotal'       => (float) get_post_meta( $invoice_id, '_ibp_subtotal', true ),
			'tax_total'      => (float) get_post_meta( $invoice_id, '_ibp_tax_total', true ),
			'total'          => (float) get_post_meta( $invoice_id, '_ibp_total', true ),
			'notes'          => get_post_meta( $invoice_id, '_ibp_notes', true ),
			'items'          => is_array( $items ) ? $items : array(),
			'client_id'      => $client_id,
			'client_name'    => $client_id ? get_the_title( $client_id ) : '',
			'client_email'   => $client_id ? get_post_meta( $client_id, '_ibp_client_email', true ) : '',
			'client_phone'   => $client_id ? get_post_meta( $client_id, '_ibp_client_phone', true ) : '',
			'client_company' => $client_id ? get_post_meta( $client_id, '_ibp_client_company', true ) : '',
			'client_address' => $client_id ? get_post_meta( $client_id, '_ibp_client_address', true ) : '',
			'public_url'     => self::get_invoice_public_url( $invoice_id ),
			'payment_url'    => self::get_payment_url( $invoice_id ),
		);
	}

	public static function format_money( $amount, $currency ) {
		return strtoupper( $currency ) . ' ' . number_format_i18n( (float) $amount, 2 );
	}
}
