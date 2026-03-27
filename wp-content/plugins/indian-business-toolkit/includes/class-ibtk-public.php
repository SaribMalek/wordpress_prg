<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBTK_Public {

	public static function init() {
		add_shortcode( 'ibtk_gst_calculator', array( __CLASS__, 'render_gst_calculator' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_public_invoice' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function enqueue() {
		wp_enqueue_style( 'ibtk-public', IBTK_URL . 'assets/css/public.css', array(), IBTK_VERSION );
	}

	public static function render_public_invoice() {
		$invoice_id = absint( $_GET['ibtk_invoice'] ?? 0 );
		$token      = sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) );
		if ( ! $invoice_id || ! $token ) {
			return;
		}
		$saved = get_post_meta( $invoice_id, '_ibtk_public_token', true );
		if ( ! hash_equals( (string) $saved, (string) $token ) ) {
			wp_die( esc_html__( 'Invalid invoice link.', 'indian-business-toolkit' ) );
		}
		$invoice = IBTK_Admin::get_invoice_data( $invoice_id );
		if ( ! $invoice ) {
			wp_die( esc_html__( 'Invoice not found.', 'indian-business-toolkit' ) );
		}
		include IBTK_DIR . 'templates/invoice.php';
		exit;
	}

	public static function render_gst_calculator() {
		ob_start();
		?>
		<div class="ibtk-calculator">
			<h3><?php esc_html_e( 'GST Calculator', 'indian-business-toolkit' ); ?></h3>
			<div class="ibtk-calc-grid">
				<input type="number" id="ibtk-calc-amount" placeholder="Amount" min="0" step="0.01">
				<select id="ibtk-calc-rate">
					<option value="5">5%</option>
					<option value="12">12%</option>
					<option value="18" selected>18%</option>
					<option value="28">28%</option>
				</select>
			</div>
			<div class="ibtk-calc-output" id="ibtk-calc-output">GST: 0.00 | Total: 0.00</div>
		</div>
		<script>
		document.addEventListener('input', function(e){
			if(e.target.id !== 'ibtk-calc-amount' && e.target.id !== 'ibtk-calc-rate'){ return; }
			var amount = parseFloat(document.getElementById('ibtk-calc-amount').value || 0);
			var rate = parseFloat(document.getElementById('ibtk-calc-rate').value || 0);
			var gst = amount * (rate / 100);
			var total = amount + gst;
			document.getElementById('ibtk-calc-output').textContent = 'GST: ' + gst.toFixed(2) + ' | Total: ' + total.toFixed(2);
		});
		</script>
		<?php
		return ob_get_clean();
	}
}

