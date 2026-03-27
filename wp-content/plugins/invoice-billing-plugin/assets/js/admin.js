jQuery(function ($) {
	function recalcInvoiceTotals() {
		var subtotal = 0;
		$('#ibp-items-table .ibp-item-row').each(function () {
			var qty = parseFloat($(this).find('.ibp-item-qty').val() || 0);
			var price = parseFloat($(this).find('.ibp-item-price').val() || 0);
			var total = qty * price;
			if (!isNaN(total)) {
				subtotal += total;
			}
			$(this).find('.ibp-line-total').text(total.toFixed(2));
		});
		var taxRate = parseFloat($('input[name="ibp_tax_rate"]').val() || 0);
		var tax = subtotal * (taxRate / 100);
		var grand = subtotal + tax;
		$('#ibp-subtotal').text(subtotal.toFixed(2));
		$('#ibp-tax-total').text(tax.toFixed(2));
		$('#ibp-grand-total').text(grand.toFixed(2));
	}

	$(document).on('input', '.ibp-item-qty, .ibp-item-price, input[name="ibp_tax_rate"]', recalcInvoiceTotals);
	$('#ibp-add-row').on('click', function () {
		var index = $('#ibp-items-table .ibp-item-row').length;
		var template = wp.template('ibp-item-row');
		$('#ibp-items-table tbody').append(template({ index: index }));
		recalcInvoiceTotals();
	});
	$(document).on('click', '.ibp-remove-row', function () {
		$(this).closest('.ibp-item-row').remove();
		recalcInvoiceTotals();
	});
	recalcInvoiceTotals();
});

