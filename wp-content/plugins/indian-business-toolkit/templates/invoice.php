<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$settings = IBTK_Admin::get_settings();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $invoice['invoice_number'] ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( IBTK_URL . 'assets/css/public.css' ); ?>">
</head>
<body class="ibtk-page">
	<div class="ibtk-invoice-card">
		<div class="ibtk-head">
			<div>
				<h1><?php echo esc_html( $settings['business_name'] ); ?></h1>
				<p>GSTIN: <?php echo esc_html( $settings['business_gstin'] ); ?></p>
			</div>
			<div>
				<strong><?php echo esc_html( $invoice['invoice_number'] ); ?></strong>
				<p><?php echo esc_html( ucfirst( $invoice['status'] ) ); ?></p>
			</div>
		</div>
		<div class="ibtk-grid-public">
			<div>
				<h3>Customer</h3>
				<p><?php echo esc_html( $invoice['customer_name'] ); ?></p>
				<p><?php echo esc_html( $invoice['customer_email'] ); ?></p>
				<p><?php echo esc_html( $invoice['customer_phone'] ); ?></p>
				<p>GSTIN: <?php echo esc_html( $invoice['customer_gstin'] ); ?></p>
			</div>
			<div>
				<p><strong>Issue Date:</strong> <?php echo esc_html( $invoice['issue_date'] ); ?></p>
				<p><strong>Due Date:</strong> <?php echo esc_html( $invoice['due_date'] ); ?></p>
			</div>
		</div>
		<table class="ibtk-table">
			<thead><tr><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Price</th><th>GST %</th><th>Total</th></tr></thead>
			<tbody><?php foreach ( $invoice['items'] as $item ) : ?><tr><td><?php echo esc_html( $item['description'] ); ?></td><td><?php echo esc_html( $item['hsn'] ); ?></td><td><?php echo esc_html( $item['qty'] ); ?></td><td><?php echo esc_html( IBTK_Admin::format_money( $item['price'] ) ); ?></td><td><?php echo esc_html( $item['gst_rate'] ); ?>%</td><td><?php echo esc_html( IBTK_Admin::format_money( $item['line_total'] ) ); ?></td></tr><?php endforeach; ?></tbody>
		</table>
		<div class="ibtk-summary">
			<p><strong>Taxable:</strong> <?php echo esc_html( IBTK_Admin::format_money( $invoice['taxable_total'] ) ); ?></p>
			<p><strong>CGST:</strong> <?php echo esc_html( IBTK_Admin::format_money( $invoice['cgst_total'] ) ); ?></p>
			<p><strong>SGST:</strong> <?php echo esc_html( IBTK_Admin::format_money( $invoice['sgst_total'] ) ); ?></p>
			<p><strong>IGST:</strong> <?php echo esc_html( IBTK_Admin::format_money( $invoice['igst_total'] ) ); ?></p>
			<p><strong>Grand Total:</strong> <?php echo esc_html( IBTK_Admin::format_money( $invoice['grand_total'] ) ); ?></p>
		</div>
		<div class="ibtk-actions">
			<?php if ( $invoice['upi_link'] ) : ?><a class="ibtk-btn" href="<?php echo esc_url( $invoice['upi_link'] ); ?>">Pay via UPI</a><?php endif; ?>
			<?php if ( $invoice['whatsapp_link'] ) : ?><a class="ibtk-btn ibtk-btn-secondary" href="<?php echo esc_url( $invoice['whatsapp_link'] ); ?>" target="_blank">Share on WhatsApp</a><?php endif; ?>
		</div>
	</div>
</body>
</html>

