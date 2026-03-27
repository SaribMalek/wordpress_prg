<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBP_Public {

	public static function init() {
		add_shortcode( 'ibp_client_portal', array( __CLASS__, 'render_client_portal' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_public_invoice' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function enqueue() {
		wp_enqueue_style( 'ibp-public', IBP_URL . 'assets/css/public.css', array(), IBP_VERSION );
	}

	public static function render_public_invoice() {
		$invoice_id = absint( $_GET['ibp_invoice'] ?? 0 );
		$token      = sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) );
		if ( ! $invoice_id || ! $token ) {
			return;
		}
		$saved_token = get_post_meta( $invoice_id, '_ibp_public_token', true );
		if ( ! hash_equals( (string) $saved_token, (string) $token ) ) {
			wp_die( esc_html__( 'Invalid invoice link.', 'invoice-billing-plugin' ) );
		}
		$invoice = IBP_Admin::get_invoice_data( $invoice_id );
		if ( ! $invoice ) {
			wp_die( esc_html__( 'Invoice not found.', 'invoice-billing-plugin' ) );
		}
		include IBP_DIR . 'templates/invoice.php';
		exit;
	}

	public static function render_client_portal() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to view your invoices.', 'invoice-billing-plugin' ) . '</p>';
		}

		$user_email = wp_get_current_user()->user_email;
		$clients    = get_posts(
			array(
				'post_type'   => 'ibp_client',
				'numberposts' => -1,
				'meta_key'    => '_ibp_client_email',
				'meta_value'  => $user_email,
			)
		);

		if ( empty( $clients ) ) {
			return '<p>' . esc_html__( 'No client profile found for your account.', 'invoice-billing-plugin' ) . '</p>';
		}

		$client_ids = wp_list_pluck( $clients, 'ID' );
		$invoices   = get_posts(
			array(
				'post_type'   => 'ibp_invoice',
				'numberposts' => -1,
				'meta_query'  => array(
					array(
						'key'     => '_ibp_client_id',
						'value'   => $client_ids,
						'compare' => 'IN',
					),
				),
			)
		);

		ob_start();
		?>
		<div class="ibp-portal">
			<h2><?php echo esc_html( IBP_Admin::get_settings()['portal_page_title'] ); ?></h2>
			<?php if ( empty( $invoices ) ) : ?>
				<p><?php esc_html_e( 'No invoices found.', 'invoice-billing-plugin' ); ?></p>
			<?php else : ?>
				<table class="ibp-portal-table">
					<thead><tr><th><?php esc_html_e( 'Invoice', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Status', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Due Date', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Total', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Actions', 'invoice-billing-plugin' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $invoices as $invoice_post ) : $invoice = IBP_Admin::get_invoice_data( $invoice_post->ID ); ?>
							<tr>
								<td><?php echo esc_html( $invoice['invoice_number'] ); ?></td>
								<td><?php echo esc_html( ucfirst( $invoice['status'] ) ); ?></td>
								<td><?php echo esc_html( $invoice['due_date'] ); ?></td>
								<td><?php echo esc_html( IBP_Admin::format_money( $invoice['total'], $invoice['currency'] ) ); ?></td>
								<td><a href="<?php echo esc_url( $invoice['public_url'] ); ?>" target="_blank"><?php esc_html_e( 'View', 'invoice-billing-plugin' ); ?></a><?php if ( $invoice['payment_url'] ) : ?> | <a href="<?php echo esc_url( $invoice['payment_url'] ); ?>" target="_blank"><?php esc_html_e( 'Pay', 'invoice-billing-plugin' ); ?></a><?php endif; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}

