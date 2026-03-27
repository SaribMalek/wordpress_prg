<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBTK_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post_ibtk_invoice', array( __CLASS__, 'save_invoice_meta' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_ibtk_send_invoice_whatsapp', array( __CLASS__, 'redirect_invoice_whatsapp' ) );
		add_action( 'admin_post_ibtk_download_invoice_pdf', array( __CLASS__, 'download_invoice_pdf' ) );
		add_filter( 'manage_ibtk_invoice_posts_columns', array( __CLASS__, 'invoice_columns' ) );
		add_action( 'manage_ibtk_invoice_posts_custom_column', array( __CLASS__, 'render_invoice_column' ), 10, 2 );
	}

	public static function register_menu() {
		add_menu_page( __( 'India Toolkit', 'indian-business-toolkit' ), __( 'India Toolkit', 'indian-business-toolkit' ), 'manage_options', 'ibtk-dashboard', array( __CLASS__, 'render_dashboard' ), 'dashicons-chart-area', 27 );
		add_submenu_page( 'ibtk-dashboard', __( 'Dashboard', 'indian-business-toolkit' ), __( 'Dashboard', 'indian-business-toolkit' ), 'manage_options', 'ibtk-dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'ibtk-dashboard', __( 'GST Invoices', 'indian-business-toolkit' ), __( 'GST Invoices', 'indian-business-toolkit' ), 'manage_options', 'edit.php?post_type=ibtk_invoice' );
		add_submenu_page( 'ibtk-dashboard', __( 'Settings', 'indian-business-toolkit' ), __( 'Settings', 'indian-business-toolkit' ), 'manage_options', 'ibtk-settings', array( __CLASS__, 'render_settings' ) );
	}

	public static function enqueue( $hook ) {
		$allowed = array( 'toplevel_page_ibtk-dashboard', 'ibtk-dashboard_page_ibtk-settings', 'post.php', 'post-new.php' );
		if ( ! in_array( $hook, $allowed, true ) ) {
			return;
		}

		wp_enqueue_style( 'ibtk-admin', IBTK_URL . 'assets/css/admin.css', array(), IBTK_VERSION );
		wp_enqueue_script( 'ibtk-admin', IBTK_URL . 'assets/js/admin.js', array( 'jquery', 'wp-util' ), IBTK_VERSION, true );
		wp_localize_script( 'ibtk-admin', 'ibtkAdmin', array( 'businessStateCode' => self::get_settings()['business_state_code'] ) );
	}

	public static function register_meta_boxes() {
		add_meta_box( 'ibtk-gst-invoice', __( 'GST Invoice Details', 'indian-business-toolkit' ), array( __CLASS__, 'render_invoice_meta_box' ), 'ibtk_invoice', 'normal', 'high' );
		add_meta_box( 'ibtk-invoice-actions', __( 'Toolkit Actions', 'indian-business-toolkit' ), array( __CLASS__, 'render_invoice_actions' ), 'ibtk_invoice', 'side', 'high' );
	}

	public static function render_invoice_meta_box( $post ) {
		wp_nonce_field( 'ibtk_save_invoice', 'ibtk_invoice_nonce' );
		$s      = self::get_settings();
		$number = get_post_meta( $post->ID, '_ibtk_invoice_number', true );
		$status = get_post_meta( $post->ID, '_ibtk_status', true ) ?: 'unpaid';
		$issue  = get_post_meta( $post->ID, '_ibtk_issue_date', true ) ?: current_time( 'Y-m-d' );
		$due    = get_post_meta( $post->ID, '_ibtk_due_date', true );
		$name   = get_post_meta( $post->ID, '_ibtk_customer_name', true );
		$email  = get_post_meta( $post->ID, '_ibtk_customer_email', true );
		$phone  = get_post_meta( $post->ID, '_ibtk_customer_phone', true );
		$gstin  = get_post_meta( $post->ID, '_ibtk_customer_gstin', true );
		$state  = get_post_meta( $post->ID, '_ibtk_customer_state', true );
		$items  = get_post_meta( $post->ID, '_ibtk_items', true );
		$items  = is_array( $items ) && ! empty( $items ) ? $items : array( array( 'description' => '', 'hsn' => '', 'qty' => 1, 'price' => 0, 'gst_rate' => 18 ) );
		?>
		<div class="ibtk-grid">
			<label><span><?php esc_html_e( 'Invoice Number', 'indian-business-toolkit' ); ?></span><input type="text" name="ibtk_invoice_number" value="<?php echo esc_attr( $number ); ?>" placeholder="GST-0001"></label>
			<label><span><?php esc_html_e( 'Status', 'indian-business-toolkit' ); ?></span><select name="ibtk_status"><option value="draft" <?php selected( $status, 'draft' ); ?>>Draft</option><option value="unpaid" <?php selected( $status, 'unpaid' ); ?>>Unpaid</option><option value="paid" <?php selected( $status, 'paid' ); ?>>Paid</option><option value="overdue" <?php selected( $status, 'overdue' ); ?>>Overdue</option></select></label>
			<label><span><?php esc_html_e( 'Issue Date', 'indian-business-toolkit' ); ?></span><input type="date" name="ibtk_issue_date" value="<?php echo esc_attr( $issue ); ?>"></label>
			<label><span><?php esc_html_e( 'Due Date', 'indian-business-toolkit' ); ?></span><input type="date" name="ibtk_due_date" value="<?php echo esc_attr( $due ); ?>"></label>
			<label><span><?php esc_html_e( 'Customer Name', 'indian-business-toolkit' ); ?></span><input type="text" name="ibtk_customer_name" value="<?php echo esc_attr( $name ); ?>"></label>
			<label><span><?php esc_html_e( 'Customer Email', 'indian-business-toolkit' ); ?></span><input type="email" name="ibtk_customer_email" value="<?php echo esc_attr( $email ); ?>"></label>
			<label><span><?php esc_html_e( 'Customer Phone', 'indian-business-toolkit' ); ?></span><input type="text" name="ibtk_customer_phone" value="<?php echo esc_attr( $phone ); ?>"></label>
			<label><span><?php esc_html_e( 'Customer GSTIN', 'indian-business-toolkit' ); ?></span><input type="text" name="ibtk_customer_gstin" value="<?php echo esc_attr( $gstin ); ?>"></label>
			<label><span><?php esc_html_e( 'Customer State Code', 'indian-business-toolkit' ); ?></span><input type="text" name="ibtk_customer_state" value="<?php echo esc_attr( $state ); ?>" placeholder="24"></label>
			<label><span><?php esc_html_e( 'Business State Code', 'indian-business-toolkit' ); ?></span><input type="text" value="<?php echo esc_attr( $s['business_state_code'] ); ?>" readonly></label>
		</div>
		<h3><?php esc_html_e( 'Invoice Items', 'indian-business-toolkit' ); ?></h3>
		<table class="widefat ibtk-items-table" id="ibtk-items-table">
			<thead><tr><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Price</th><th>GST %</th><th>Line Total</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $items as $index => $item ) : ?>
				<tr class="ibtk-item-row">
					<td><input type="text" name="ibtk_items[<?php echo esc_attr( $index ); ?>][description]" value="<?php echo esc_attr( $item['description'] ?? '' ); ?>"></td>
					<td><input type="text" name="ibtk_items[<?php echo esc_attr( $index ); ?>][hsn]" value="<?php echo esc_attr( $item['hsn'] ?? '' ); ?>"></td>
					<td><input type="number" class="ibtk-qty" name="ibtk_items[<?php echo esc_attr( $index ); ?>][qty]" value="<?php echo esc_attr( $item['qty'] ?? 1 ); ?>" min="1" step="1"></td>
					<td><input type="number" class="ibtk-price" name="ibtk_items[<?php echo esc_attr( $index ); ?>][price]" value="<?php echo esc_attr( $item['price'] ?? 0 ); ?>" min="0" step="0.01"></td>
					<td><select class="ibtk-rate" name="ibtk_items[<?php echo esc_attr( $index ); ?>][gst_rate]"><option value="5" <?php selected( (string) ( $item['gst_rate'] ?? '' ), '5' ); ?>>5</option><option value="12" <?php selected( (string) ( $item['gst_rate'] ?? '' ), '12' ); ?>>12</option><option value="18" <?php selected( (string) ( $item['gst_rate'] ?? '' ), '18' ); ?>>18</option><option value="28" <?php selected( (string) ( $item['gst_rate'] ?? '' ), '28' ); ?>>28</option></select></td>
					<td><strong class="ibtk-line-total">0.00</strong></td>
					<td><button type="button" class="button ibtk-remove-row">Remove</button></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button button-secondary" id="ibtk-add-row"><?php esc_html_e( 'Add Item', 'indian-business-toolkit' ); ?></button></p>
		<div class="ibtk-totals">
			<p><strong><?php esc_html_e( 'Taxable Amount:', 'indian-business-toolkit' ); ?></strong> <span id="ibtk-taxable-total">0.00</span></p>
			<p><strong><?php esc_html_e( 'CGST:', 'indian-business-toolkit' ); ?></strong> <span id="ibtk-cgst-total">0.00</span></p>
			<p><strong><?php esc_html_e( 'SGST:', 'indian-business-toolkit' ); ?></strong> <span id="ibtk-sgst-total">0.00</span></p>
			<p><strong><?php esc_html_e( 'IGST:', 'indian-business-toolkit' ); ?></strong> <span id="ibtk-igst-total">0.00</span></p>
			<p><strong><?php esc_html_e( 'Grand Total:', 'indian-business-toolkit' ); ?></strong> <span id="ibtk-grand-total">0.00</span></p>
		</div>
		<script type="text/html" id="tmpl-ibtk-item-row">
			<tr class="ibtk-item-row">
				<td><input type="text" name="ibtk_items[{{data.index}}][description]" value=""></td>
				<td><input type="text" name="ibtk_items[{{data.index}}][hsn]" value=""></td>
				<td><input type="number" class="ibtk-qty" name="ibtk_items[{{data.index}}][qty]" value="1" min="1" step="1"></td>
				<td><input type="number" class="ibtk-price" name="ibtk_items[{{data.index}}][price]" value="0" min="0" step="0.01"></td>
				<td><select class="ibtk-rate" name="ibtk_items[{{data.index}}][gst_rate]"><option value="5">5</option><option value="12">12</option><option value="18" selected>18</option><option value="28">28</option></select></td>
				<td><strong class="ibtk-line-total">0.00</strong></td>
				<td><button type="button" class="button ibtk-remove-row">Remove</button></td>
			</tr>
		</script>
		<?php
	}

	public static function render_invoice_actions( $post ) {
		$public_url = self::get_invoice_public_url( $post->ID );
		?>
		<p><a class="button button-primary" href="<?php echo esc_url( $public_url ); ?>" target="_blank"><?php esc_html_e( 'View Public Invoice', 'indian-business-toolkit' ); ?></a></p>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibtk_send_invoice_whatsapp&invoice_id=' . $post->ID ), 'ibtk_send_invoice_whatsapp_' . $post->ID ) ); ?>"><?php esc_html_e( 'Send via WhatsApp', 'indian-business-toolkit' ); ?></a></p>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibtk_download_invoice_pdf&invoice_id=' . $post->ID ), 'ibtk_download_invoice_pdf_' . $post->ID ) ); ?>"><?php esc_html_e( 'Download PDF', 'indian-business-toolkit' ); ?></a></p>
		<?php
	}

	public static function save_invoice_meta( $post_id ) {
		if ( ! isset( $_POST['ibtk_invoice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibtk_invoice_nonce'] ) ), 'ibtk_save_invoice' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$s      = self::get_settings();
		$number = sanitize_text_field( wp_unslash( $_POST['ibtk_invoice_number'] ?? '' ) );
		if ( '' === $number ) {
			$number = self::generate_invoice_number();
		}

		$state         = sanitize_text_field( wp_unslash( $_POST['ibtk_customer_state'] ?? '' ) );
		$items         = isset( $_POST['ibtk_items'] ) ? (array) wp_unslash( $_POST['ibtk_items'] ) : array();
		$clean_items   = array();
		$taxable_total = 0;
		$cgst_total    = 0;
		$sgst_total    = 0;
		$igst_total    = 0;
		$intrastate    = '' !== $state && $state === $s['business_state_code'];

		foreach ( $items as $item ) {
			$description = sanitize_text_field( $item['description'] ?? '' );
			$hsn         = sanitize_text_field( $item['hsn'] ?? '' );
			$qty         = max( 1, (int) ( $item['qty'] ?? 1 ) );
			$price       = round( (float) ( $item['price'] ?? 0 ), 2 );
			$gst_rate    = round( (float) ( $item['gst_rate'] ?? 18 ), 2 );
			if ( '' === $description && 0 === $price ) {
				continue;
			}
			$line_total   = round( $qty * $price, 2 );
			$tax_amount   = round( $line_total * ( $gst_rate / 100 ), 2 );
			$taxable_total += $line_total;
			if ( $intrastate ) {
				$cgst_total += round( $tax_amount / 2, 2 );
				$sgst_total += round( $tax_amount / 2, 2 );
			} else {
				$igst_total += $tax_amount;
			}
			$clean_items[] = array( 'description' => $description, 'hsn' => $hsn, 'qty' => $qty, 'price' => $price, 'gst_rate' => $gst_rate, 'line_total' => $line_total );
		}

		$grand_total = round( $taxable_total + $cgst_total + $sgst_total + $igst_total, 2 );
		$status      = sanitize_key( wp_unslash( $_POST['ibtk_status'] ?? 'unpaid' ) );
		$due_date    = sanitize_text_field( wp_unslash( $_POST['ibtk_due_date'] ?? '' ) );
		if ( 'paid' !== $status && $due_date && strtotime( $due_date ) < strtotime( current_time( 'Y-m-d' ) ) ) {
			$status = 'overdue';
		}

		update_post_meta( $post_id, '_ibtk_invoice_number', $number );
		update_post_meta( $post_id, '_ibtk_status', $status );
		update_post_meta( $post_id, '_ibtk_issue_date', sanitize_text_field( wp_unslash( $_POST['ibtk_issue_date'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibtk_due_date', $due_date );
		update_post_meta( $post_id, '_ibtk_customer_name', sanitize_text_field( wp_unslash( $_POST['ibtk_customer_name'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibtk_customer_email', sanitize_email( wp_unslash( $_POST['ibtk_customer_email'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibtk_customer_phone', sanitize_text_field( wp_unslash( $_POST['ibtk_customer_phone'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibtk_customer_gstin', sanitize_text_field( wp_unslash( $_POST['ibtk_customer_gstin'] ?? '' ) ) );
		update_post_meta( $post_id, '_ibtk_customer_state', $state );
		update_post_meta( $post_id, '_ibtk_items', $clean_items );
		update_post_meta( $post_id, '_ibtk_taxable_total', $taxable_total );
		update_post_meta( $post_id, '_ibtk_cgst_total', $cgst_total );
		update_post_meta( $post_id, '_ibtk_sgst_total', $sgst_total );
		update_post_meta( $post_id, '_ibtk_igst_total', $igst_total );
		update_post_meta( $post_id, '_ibtk_grand_total', $grand_total );
		if ( ! get_post_meta( $post_id, '_ibtk_public_token', true ) ) {
			update_post_meta( $post_id, '_ibtk_public_token', wp_generate_password( 20, false, false ) );
		}
	}

	public static function register_settings() {
		register_setting( 'ibtk_settings_group', 'ibtk_settings', array( __CLASS__, 'sanitize_settings' ) );
	}

	public static function sanitize_settings( $settings ) {
		return array(
			'business_name'       => sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) ),
			'business_email'      => sanitize_email( $settings['business_email'] ?? get_option( 'admin_email' ) ),
			'business_gstin'      => sanitize_text_field( $settings['business_gstin'] ?? '' ),
			'business_state_code' => sanitize_text_field( $settings['business_state_code'] ?? '24' ),
			'invoice_prefix'      => sanitize_text_field( $settings['invoice_prefix'] ?? 'GST-' ),
			'currency'            => sanitize_text_field( $settings['currency'] ?? 'INR' ),
			'upi_id'              => sanitize_text_field( $settings['upi_id'] ?? '' ),
			'upi_name'            => sanitize_text_field( $settings['upi_name'] ?? '' ),
			'whatsapp_number'     => preg_replace( '/[^\d]/', '', sanitize_text_field( $settings['whatsapp_number'] ?? '' ) ),
		);
	}

	public static function get_settings() {
		return wp_parse_args( (array) get_option( 'ibtk_settings', array() ), array( 'business_name' => get_bloginfo( 'name' ), 'business_email' => get_option( 'admin_email' ), 'business_gstin' => '', 'business_state_code' => '24', 'invoice_prefix' => 'GST-', 'currency' => 'INR', 'upi_id' => '', 'upi_name' => '', 'whatsapp_number' => '' ) );
	}

	public static function render_dashboard() {
		$stats = self::get_dashboard_stats();
		?>
		<div class="wrap ibtk-wrap">
			<h1><?php esc_html_e( 'Indian Business Toolkit', 'indian-business-toolkit' ); ?></h1>
			<div class="ibtk-cards">
				<div class="ibtk-card"><strong><?php echo esc_html( $stats['invoice_count'] ); ?></strong><span>GST Invoices</span></div>
				<div class="ibtk-card"><strong><?php echo esc_html( self::format_money( $stats['sales_total'] ) ); ?></strong><span>Sales</span></div>
				<div class="ibtk-card"><strong><?php echo esc_html( self::format_money( $stats['tax_total'] ) ); ?></strong><span>GST Collected</span></div>
				<div class="ibtk-card"><strong><?php echo esc_html( $stats['overdue_count'] ); ?></strong><span>Overdue</span></div>
			</div>
			<div class="ibtk-panel-grid">
				<div class="ibtk-panel"><h2>Free Version</h2><ul><li>GST basic</li><li>WhatsApp button</li><li>UPI basic</li></ul></div>
				<div class="ibtk-panel ibtk-panel--pro"><h2>Pro Version</h2><ul><li>Automation</li><li>Reports</li><li>CRM integration</li><li>WhatsApp API automation</li></ul></div>
			</div>
			<p><?php esc_html_e( 'Use shortcode [ibtk_gst_calculator] for a public GST calculator widget.', 'indian-business-toolkit' ); ?></p>
		</div>
		<?php
	}

	public static function render_settings() {
		$s = self::get_settings();
		?>
		<div class="wrap ibtk-wrap">
			<h1><?php esc_html_e( 'Toolkit Settings', 'indian-business-toolkit' ); ?></h1>
			<form method="post" action="options.php" class="ibtk-settings-form">
				<?php settings_fields( 'ibtk_settings_group' ); ?>
				<div class="ibtk-grid">
					<label><span>Business Name</span><input type="text" name="ibtk_settings[business_name]" value="<?php echo esc_attr( $s['business_name'] ); ?>"></label>
					<label><span>Business Email</span><input type="email" name="ibtk_settings[business_email]" value="<?php echo esc_attr( $s['business_email'] ); ?>"></label>
					<label><span>Business GSTIN</span><input type="text" name="ibtk_settings[business_gstin]" value="<?php echo esc_attr( $s['business_gstin'] ); ?>"></label>
					<label><span>Business State Code</span><input type="text" name="ibtk_settings[business_state_code]" value="<?php echo esc_attr( $s['business_state_code'] ); ?>"></label>
					<label><span>Invoice Prefix</span><input type="text" name="ibtk_settings[invoice_prefix]" value="<?php echo esc_attr( $s['invoice_prefix'] ); ?>"></label>
					<label><span>Currency</span><input type="text" name="ibtk_settings[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>"></label>
					<label><span>UPI ID</span><input type="text" name="ibtk_settings[upi_id]" value="<?php echo esc_attr( $s['upi_id'] ); ?>" placeholder="yourupi@bank"></label>
					<label><span>UPI Payee Name</span><input type="text" name="ibtk_settings[upi_name]" value="<?php echo esc_attr( $s['upi_name'] ); ?>"></label>
					<label><span>WhatsApp Number</span><input type="text" name="ibtk_settings[whatsapp_number]" value="<?php echo esc_attr( $s['whatsapp_number'] ); ?>" placeholder="919876543210"></label>
				</div>
				<?php submit_button( __( 'Save Settings', 'indian-business-toolkit' ) ); ?>
			</form>
		</div>
		<?php
	}

	public static function get_dashboard_stats() {
		$invoices = get_posts( array( 'post_type' => 'ibtk_invoice', 'numberposts' => -1, 'post_status' => array( 'publish', 'draft' ) ) );
		$stats    = array( 'invoice_count' => count( $invoices ), 'sales_total' => 0, 'tax_total' => 0, 'overdue_count' => 0 );
		foreach ( $invoices as $invoice ) {
			$stats['sales_total'] += (float) get_post_meta( $invoice->ID, '_ibtk_grand_total', true );
			$stats['tax_total'] += (float) get_post_meta( $invoice->ID, '_ibtk_cgst_total', true );
			$stats['tax_total'] += (float) get_post_meta( $invoice->ID, '_ibtk_sgst_total', true );
			$stats['tax_total'] += (float) get_post_meta( $invoice->ID, '_ibtk_igst_total', true );
			if ( 'overdue' === get_post_meta( $invoice->ID, '_ibtk_status', true ) ) {
				$stats['overdue_count']++;
			}
		}
		return $stats;
	}

	public static function generate_invoice_number() {
		$s    = self::get_settings();
		$next = (int) get_option( 'ibtk_invoice_sequence', 0 ) + 1;
		update_option( 'ibtk_invoice_sequence', $next );
		return ( $s['invoice_prefix'] ?: 'GST-' ) . str_pad( (string) $next, 4, '0', STR_PAD_LEFT );
	}

	public static function get_invoice_public_url( $invoice_id ) {
		$token = get_post_meta( $invoice_id, '_ibtk_public_token', true );
		if ( ! $token ) {
			$token = wp_generate_password( 20, false, false );
			update_post_meta( $invoice_id, '_ibtk_public_token', $token );
		}
		return add_query_arg( array( 'ibtk_invoice' => $invoice_id, 'token' => $token ), home_url( '/' ) );
	}

	public static function get_upi_link( $invoice_id ) {
		$s      = self::get_settings();
		if ( ! $s['upi_id'] ) {
			return '';
		}
		$amount = (float) get_post_meta( $invoice_id, '_ibtk_grand_total', true );
		$number = get_post_meta( $invoice_id, '_ibtk_invoice_number', true );
		$name   = $s['upi_name'] ?: $s['business_name'];
		return 'upi://pay?pa=' . rawurlencode( $s['upi_id'] ) . '&pn=' . rawurlencode( $name ) . '&am=' . rawurlencode( number_format( $amount, 2, '.', '' ) ) . '&cu=INR&tn=' . rawurlencode( 'Invoice ' . $number );
	}

	public static function get_invoice_whatsapp_link( $invoice_id ) {
		$phone = self::get_settings()['whatsapp_number'];
		if ( ! $phone ) {
			return '';
		}
		return 'https://wa.me/' . $phone . '?text=' . rawurlencode( 'Invoice ' . get_post_meta( $invoice_id, '_ibtk_invoice_number', true ) . ' is ready. View here: ' . self::get_invoice_public_url( $invoice_id ) );
	}

	public static function redirect_invoice_whatsapp() {
		$invoice_id = absint( $_GET['invoice_id'] ?? 0 );
		check_admin_referer( 'ibtk_send_invoice_whatsapp_' . $invoice_id );
		wp_safe_redirect( self::get_invoice_whatsapp_link( $invoice_id ) ?: admin_url() );
		exit;
	}

	public static function download_invoice_pdf() {
		$invoice_id = absint( $_GET['invoice_id'] ?? 0 );
		check_admin_referer( 'ibtk_download_invoice_pdf_' . $invoice_id );
		$invoice = self::get_invoice_data( $invoice_id );
		if ( ! $invoice ) {
			wp_die( 'Invoice not found.' );
		}
		$lines = array( 'GST Invoice ' . $invoice['invoice_number'], 'Customer: ' . $invoice['customer_name'], 'GSTIN: ' . $invoice['customer_gstin'], 'Taxable: ' . $invoice['taxable_total'], 'CGST: ' . $invoice['cgst_total'], 'SGST: ' . $invoice['sgst_total'], 'IGST: ' . $invoice['igst_total'], 'Grand Total: ' . $invoice['grand_total'] );
		$y = 760;
		$stream = "BT\n/F1 12 Tf\n";
		foreach ( $lines as $line ) {
			$safe    = str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), $line );
			$stream .= sprintf( "72 %d Td (%s) Tj\n", $y, $safe );
			$y      -= 20;
		}
		$stream .= "ET";
		$pdf = "%PDF-1.3\n";
		$objects = array( "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n", "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n", "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n", "4 0 obj << /Length " . strlen( $stream ) . " >> stream\n" . $stream . "\nendstream endobj\n", "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n" );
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

	public static function invoice_columns( $columns ) {
		$columns['ibtk_number'] = 'Invoice #';
		$columns['ibtk_status'] = 'Status';
		$columns['ibtk_total']  = 'Total';
		return $columns;
	}

	public static function render_invoice_column( $column, $post_id ) {
		if ( 'ibtk_number' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ibtk_invoice_number', true ) );
		} elseif ( 'ibtk_status' === $column ) {
			echo esc_html( ucfirst( get_post_meta( $post_id, '_ibtk_status', true ) ?: 'draft' ) );
		} elseif ( 'ibtk_total' === $column ) {
			echo esc_html( self::format_money( (float) get_post_meta( $post_id, '_ibtk_grand_total', true ) ) );
		}
	}

	public static function get_invoice_data( $invoice_id ) {
		$post = get_post( $invoice_id );
		if ( ! $post || 'ibtk_invoice' !== $post->post_type ) {
			return false;
		}
		return array(
			'id'             => $invoice_id,
			'title'          => $post->post_title,
			'invoice_number' => get_post_meta( $invoice_id, '_ibtk_invoice_number', true ),
			'status'         => get_post_meta( $invoice_id, '_ibtk_status', true ) ?: 'draft',
			'issue_date'     => get_post_meta( $invoice_id, '_ibtk_issue_date', true ),
			'due_date'       => get_post_meta( $invoice_id, '_ibtk_due_date', true ),
			'customer_name'  => get_post_meta( $invoice_id, '_ibtk_customer_name', true ),
			'customer_email' => get_post_meta( $invoice_id, '_ibtk_customer_email', true ),
			'customer_phone' => get_post_meta( $invoice_id, '_ibtk_customer_phone', true ),
			'customer_gstin' => get_post_meta( $invoice_id, '_ibtk_customer_gstin', true ),
			'customer_state' => get_post_meta( $invoice_id, '_ibtk_customer_state', true ),
			'items'          => get_post_meta( $invoice_id, '_ibtk_items', true ) ?: array(),
			'taxable_total'  => (float) get_post_meta( $invoice_id, '_ibtk_taxable_total', true ),
			'cgst_total'     => (float) get_post_meta( $invoice_id, '_ibtk_cgst_total', true ),
			'sgst_total'     => (float) get_post_meta( $invoice_id, '_ibtk_sgst_total', true ),
			'igst_total'     => (float) get_post_meta( $invoice_id, '_ibtk_igst_total', true ),
			'grand_total'    => (float) get_post_meta( $invoice_id, '_ibtk_grand_total', true ),
			'public_url'     => self::get_invoice_public_url( $invoice_id ),
			'upi_link'       => self::get_upi_link( $invoice_id ),
			'whatsapp_link'  => self::get_invoice_whatsapp_link( $invoice_id ),
		);
	}

	public static function format_money( $amount ) {
		return 'INR ' . number_format_i18n( (float) $amount, 2 );
	}
}
