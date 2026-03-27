<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GIG_PDF {
	public static function generate( $invoice_data, $file_path ) {
		$directory = dirname( $file_path );
		if ( ! file_exists( $directory ) ) {
			wp_mkdir_p( $directory );
		}

		if ( class_exists( '\Dompdf\Dompdf' ) ) {
			self::generate_with_dompdf( $invoice_data, $file_path );
			return;
		}

		file_put_contents( $file_path, self::build_simple_pdf( $invoice_data ) );
	}

	protected static function generate_with_dompdf( $invoice_data, $file_path ) {
		$dompdf = new \Dompdf\Dompdf();
		$dompdf->loadHtml( self::build_html( $invoice_data ) );
		$dompdf->setPaper( 'A4', 'portrait' );
		$dompdf->render();
		file_put_contents( $file_path, $dompdf->output() );
	}

	protected static function build_html( $invoice_data ) {
		$company = $invoice_data['company'];
		$order   = $invoice_data['order'];
		$items   = $invoice_data['items'];
		$gst     = $invoice_data['gst'];
		ob_start();
		?>
		<html>
		<body style="font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111;">
			<h1 style="margin-bottom: 8px;">GST Invoice</h1>
			<p><strong><?php echo esc_html( $company['name'] ); ?></strong><br><?php echo nl2br( esc_html( $company['address'] ) ); ?><br>GSTIN: <?php echo esc_html( $company['gst_number'] ); ?></p>
			<p><strong>Invoice No:</strong> <?php echo esc_html( $invoice_data['invoice_number'] ); ?><br><strong>Order:</strong> #<?php echo esc_html( $order['number'] ); ?><br><strong>Date:</strong> <?php echo esc_html( $invoice_data['generated_at'] ); ?></p>
			<table width="100%" cellpadding="6" cellspacing="0" border="1">
				<thead>
					<tr>
						<th align="left">Item</th>
						<th align="left">HSN/SAC</th>
						<th align="right">Qty</th>
						<th align="right">Rate</th>
						<th align="right">Taxable</th>
						<th align="right">GST</th>
						<th align="right">Total</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $item ) : ?>
						<tr>
							<td><?php echo esc_html( $item['name'] ); ?></td>
							<td><?php echo esc_html( $item['hsn_code'] ); ?></td>
							<td align="right"><?php echo esc_html( $item['quantity'] ); ?></td>
							<td align="right"><?php echo esc_html( wc_price( $item['line_subtotal'], array( 'currency' => $order['currency'] ) ) ); ?></td>
							<td align="right"><?php echo esc_html( wc_price( $item['taxable_amount'], array( 'currency' => $order['currency'] ) ) ); ?></td>
							<td align="right"><?php echo esc_html( wc_price( $item['gst_amount'], array( 'currency' => $order['currency'] ) ) ); ?></td>
							<td align="right"><?php echo esc_html( wc_price( $item['line_total'], array( 'currency' => $order['currency'] ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><strong>Taxable Total:</strong> <?php echo esc_html( wc_price( $gst['taxable_total'], array( 'currency' => $order['currency'] ) ) ); ?></p>
			<p><strong>CGST:</strong> <?php echo esc_html( wc_price( $gst['cgst'], array( 'currency' => $order['currency'] ) ) ); ?> | <strong>SGST:</strong> <?php echo esc_html( wc_price( $gst['sgst'], array( 'currency' => $order['currency'] ) ) ); ?> | <strong>IGST:</strong> <?php echo esc_html( wc_price( $gst['igst'], array( 'currency' => $order['currency'] ) ) ); ?></p>
			<p><strong>Grand Total:</strong> <?php echo esc_html( wc_price( $order['total'], array( 'currency' => $order['currency'] ) ) ); ?></p>
		</body>
		</html>
		<?php
		return (string) ob_get_clean();
	}

	protected static function build_simple_pdf( $invoice_data ) {
		$lines = self::build_text_lines( $invoice_data );
		$y     = 800;
		$body  = "BT\n/F1 12 Tf\n";

		foreach ( $lines as $index => $line ) {
			$font_size = 12;
			if ( 0 === $index ) {
				$font_size = 18;
			}

			$body .= sprintf( "/F1 %d Tf\n50 %d Td\n(%s) Tj\n", $font_size, $y, self::escape_pdf_text( $line ) );
			$y    -= 18;
			if ( $y < 60 ) {
				break;
			}
		}

		$body .= "ET";
		$length = strlen( $body );

		$objects   = array();
		$objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";
		$objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj";
		$objects[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 5 0 R /Resources << /Font << /F1 4 0 R >> >> >> endobj";
		$objects[] = "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj";
		$objects[] = "5 0 obj << /Length {$length} >> stream\n{$body}\nendstream endobj";

		$pdf     = "%PDF-1.4\n";
		$offsets = array( 0 );

		foreach ( $objects as $object ) {
			$offsets[] = strlen( $pdf );
			$pdf      .= $object . "\n";
		}

		$xref_offset = strlen( $pdf );
		$pdf        .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n";
		$pdf        .= "0000000000 65535 f \n";

		for ( $i = 1; $i <= count( $objects ); $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
		}

		$pdf .= "trailer << /Size " . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n{$xref_offset}\n%%EOF";

		return $pdf;
	}

	protected static function build_text_lines( $invoice_data ) {
		$company = $invoice_data['company'];
		$order   = $invoice_data['order'];
		$gst     = $invoice_data['gst'];
		$lines   = array(
			'GST Invoice',
			'',
			'Invoice No: ' . $invoice_data['invoice_number'],
			'Generated: ' . $invoice_data['generated_at'],
			'Order No: #' . $order['number'],
			'Customer: ' . $order['customer_name'],
			'',
			'Company: ' . $company['name'],
			'GSTIN: ' . $company['gst_number'],
			'Address: ' . preg_replace( '/\s+/', ' ', $company['address'] ),
			'',
			'Items:',
		);

		foreach ( $invoice_data['items'] as $item ) {
			$lines[] = sprintf(
				'%1$s | HSN: %2$s | Qty: %3$s | Taxable: %4$s | GST: %5$s | Total: %6$s',
				$item['name'],
				$item['hsn_code'],
				$item['quantity'],
				wc_format_decimal( $item['taxable_amount'], 2 ),
				wc_format_decimal( $item['gst_amount'], 2 ),
				wc_format_decimal( $item['line_total'], 2 )
			);
		}

		$lines[] = '';
		$lines[] = 'Taxable Total: ' . wc_format_decimal( $gst['taxable_total'], 2 );
		$lines[] = 'CGST: ' . wc_format_decimal( $gst['cgst'], 2 );
		$lines[] = 'SGST: ' . wc_format_decimal( $gst['sgst'], 2 );
		$lines[] = 'IGST: ' . wc_format_decimal( $gst['igst'], 2 );
		$lines[] = 'Grand Total: ' . wc_format_decimal( $order['total'], 2 );

		return $lines;
	}

	protected static function escape_pdf_text( $text ) {
		$text = str_replace( '\\', '\\\\', (string) $text );
		$text = str_replace( '(', '\(', $text );
		$text = str_replace( ')', '\)', $text );

		return preg_replace( '/[^\x20-\x7E]/', '', $text );
	}
}
