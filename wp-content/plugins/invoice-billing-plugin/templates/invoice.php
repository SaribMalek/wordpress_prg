<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $invoice['invoice_number'] ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( IBP_URL . 'assets/css/public.css' ); ?>">
</head>
<body class="ibp-invoice-page">
	<div class="ibp-invoice-card">
		<div class="ibp-invoice-head">
			<div>
				<h1><?php echo esc_html( IBP_Admin::get_settings()['company_name'] ); ?></h1>
				<p><?php echo esc_html( IBP_Admin::get_settings()['company_email'] ); ?></p>
			</div>
			<div class="ibp-invoice-meta">
				<strong><?php echo esc_html( $invoice['invoice_number'] ); ?></strong>
				<span><?php echo esc_html( ucfirst( $invoice['status'] ) ); ?></span>
			</div>
		</div>
		<div class="ibp-invoice-grid">
			<div>
				<h3><?php esc_html_e( 'Bill To', 'invoice-billing-plugin' ); ?></h3>
				<p><?php echo esc_html( $invoice['client_name'] ); ?></p>
				<p><?php echo esc_html( $invoice['client_company'] ); ?></p>
				<p><?php echo nl2br( esc_html( $invoice['client_address'] ) ); ?></p>
				<p><?php echo esc_html( $invoice['client_email'] ); ?></p>
			</div>
			<div>
				<p><strong><?php esc_html_e( 'Issue Date:', 'invoice-billing-plugin' ); ?></strong> <?php echo esc_html( $invoice['issue_date'] ); ?></p>
				<p><strong><?php esc_html_e( 'Due Date:', 'invoice-billing-plugin' ); ?></strong> <?php echo esc_html( $invoice['due_date'] ); ?></p>
			</div>
		</div>
		<table class="ibp-public-table">
			<thead><tr><th><?php esc_html_e( 'Item', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Qty', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Price', 'invoice-billing-plugin' ); ?></th><th><?php esc_html_e( 'Total', 'invoice-billing-plugin' ); ?></th></tr></thead>
			<tbody><?php foreach ( $invoice['items'] as $item ) : ?><tr><td><?php echo esc_html( $item['description'] ); ?></td><td><?php echo esc_html( $item['qty'] ); ?></td><td><?php echo esc_html( IBP_Admin::format_money( $item['price'], $invoice['currency'] ) ); ?></td><td><?php echo esc_html( IBP_Admin::format_money( $item['line_total'], $invoice['currency'] ) ); ?></td></tr><?php endforeach; ?></tbody>
		</table>
		<div class="ibp-public-totals">
			<p><strong><?php esc_html_e( 'Subtotal', 'invoice-billing-plugin' ); ?>:</strong> <?php echo esc_html( IBP_Admin::format_money( $invoice['subtotal'], $invoice['currency'] ) ); ?></p>
			<p><strong><?php esc_html_e( 'Tax', 'invoice-billing-plugin' ); ?>:</strong> <?php echo esc_html( IBP_Admin::format_money( $invoice['tax_total'], $invoice['currency'] ) ); ?></p>
			<p><strong><?php esc_html_e( 'Total', 'invoice-billing-plugin' ); ?>:</strong> <?php echo esc_html( IBP_Admin::format_money( $invoice['total'], $invoice['currency'] ) ); ?></p>
		</div>
		<?php if ( $invoice['notes'] ) : ?><div class="ibp-public-notes"><h3><?php esc_html_e( 'Notes', 'invoice-billing-plugin' ); ?></h3><p><?php echo nl2br( esc_html( $invoice['notes'] ) ); ?></p></div><?php endif; ?>
		<div class="ibp-public-actions">
			<?php if ( $invoice['payment_url'] && 'paid' !== $invoice['status'] ) : ?><a class="ibp-pay-button" href="<?php echo esc_url( $invoice['payment_url'] ); ?>" target="_blank"><?php echo esc_html( IBP_Admin::get_settings()['payment_button'] ); ?></a><?php endif; ?>
			<a class="ibp-secondary-button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibp_download_invoice_pdf&invoice_id=' . $invoice['id'] ), 'ibp_download_invoice_' . $invoice['id'] ) ); ?>"><?php esc_html_e( 'Download PDF', 'invoice-billing-plugin' ); ?></a>
		</div>
	</div>
</body>
</html>

