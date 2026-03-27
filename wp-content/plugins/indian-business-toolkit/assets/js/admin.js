jQuery(function ($) {
	function recalc() {
		var taxable = 0;
		var businessState = (window.ibtkAdmin && window.ibtkAdmin.businessStateCode) ? window.ibtkAdmin.businessStateCode : '';
		var customerState = $('input[name="ibtk_customer_state"]').val() || '';
		var intra = businessState && customerState && businessState === customerState;
		var cgst = 0, sgst = 0, igst = 0;

		$('#ibtk-items-table .ibtk-item-row').each(function () {
			var qty = parseFloat($(this).find('.ibtk-qty').val() || 0);
			var price = parseFloat($(this).find('.ibtk-price').val() || 0);
			var rate = parseFloat($(this).find('.ibtk-rate').val() || 0);
			var total = qty * price;
			var tax = total * (rate / 100);
			taxable += total;
			if (intra) {
				cgst += tax / 2;
				sgst += tax / 2;
			} else {
				igst += tax;
			}
			$(this).find('.ibtk-line-total').text(total.toFixed(2));
		});

		$('#ibtk-taxable-total').text(taxable.toFixed(2));
		$('#ibtk-cgst-total').text(cgst.toFixed(2));
		$('#ibtk-sgst-total').text(sgst.toFixed(2));
		$('#ibtk-igst-total').text(igst.toFixed(2));
		$('#ibtk-grand-total').text((taxable + cgst + sgst + igst).toFixed(2));
	}

	$(document).on('input change', '.ibtk-qty, .ibtk-price, .ibtk-rate, input[name="ibtk_customer_state"]', recalc);
	$('#ibtk-add-row').on('click', function () {
		var index = $('#ibtk-items-table .ibtk-item-row').length;
		$('#ibtk-items-table tbody').append(wp.template('ibtk-item-row')({ index: index }));
		recalc();
	});
	$(document).on('click', '.ibtk-remove-row', function () {
		$(this).closest('.ibtk-item-row').remove();
		recalc();
	});
	recalc();
});

