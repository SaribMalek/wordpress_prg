jQuery(function ($) {
	function setLeadFormStatus(message, type) {
		var $status = $('#wpscrm-lead-form-status');
		if (!$status.length) {
			return;
		}

		$status
			.removeClass('is-success is-error is-info')
			.addClass(type ? 'is-' + type : '')
			.text(message || '');
	}

	function resetLeadForm() {
		var $form = $('#wpscrm-admin-lead-form');
		if (!$form.length) {
			return;
		}

		$form.get(0).reset();
		$form.find('[name="lead_id"]').val('');
		$form.find('[name="source"]').val('manual');
		$form.find('[name="lead_score"]').val('warm');
		$form.find('[name="status"]').val('new');
		$form.find('button[type="submit"]').text('Save Lead');
		setLeadFormStatus('', '');
	}

	$(document).on('change', '.wpscrm-stage-select', function () {
		var $select = $(this);

		$.post(wpscrmAdmin.ajaxUrl, {
			action: 'wpscrm_update_status',
			nonce: wpscrmAdmin.nonce,
			lead_id: $select.data('lead-id'),
			status: $select.val()
		}).done(function () {
			setLeadFormStatus('Lead stage updated.', 'success');
		}).fail(function () {
			setLeadFormStatus('Unable to update the lead stage right now.', 'error');
		});
	});

	$(document).on('click', '.wpscrm-convert', function () {
		var $button = $(this);
		$.post(wpscrmAdmin.ajaxUrl, {
			action: 'wpscrm_convert_client',
			nonce: wpscrmAdmin.nonce,
			lead_id: $button.data('lead-id')
		}).done(function () {
			$button.text('Converted').prop('disabled', true);
			setLeadFormStatus('Lead converted to client.', 'success');
		}).fail(function () {
			setLeadFormStatus('Unable to convert this lead right now.', 'error');
		});
	});

	$(document).on('submit', '#wpscrm-admin-lead-form', function (event) {
		event.preventDefault();

		var $form = $(this);
		var payload = {
			action: 'wpscrm_save_lead',
			nonce: wpscrmAdmin.nonce,
			lead_id: $form.find('[name="lead_id"]').val(),
			name: $form.find('[name="name"]').val(),
			phone: $form.find('[name="phone"]').val(),
			email: $form.find('[name="email"]').val(),
			message: $form.find('[name="message"]').val(),
			status: $form.find('[name="status"]').val(),
			source: $form.find('[name="source"]').val(),
			lead_score: $form.find('[name="lead_score"]').val()
		};

		$form.find('button[type="submit"]').prop('disabled', true).text('Saving...');
		setLeadFormStatus('Saving lead...', 'info');

		$.post(wpscrmAdmin.ajaxUrl, payload)
			.done(function (response) {
				if (!response || !response.success) {
					setLeadFormStatus((response && response.data && response.data.message) || 'Unable to save the lead.', 'error');
					return;
				}

				setLeadFormStatus((response.data && response.data.message) || 'Lead saved successfully.', 'success');
				window.location.reload();
			})
			.fail(function (xhr) {
				var message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Unable to save the lead.';
				setLeadFormStatus(message, 'error');
			})
			.always(function () {
				$form.find('button[type="submit"]').prop('disabled', false).text($form.find('[name="lead_id"]').val() ? 'Update Lead' : 'Save Lead');
			});
	});

	$(document).on('click', '#wpscrm-lead-form-reset', function () {
		resetLeadForm();
	});

	$(document).on('click', '.wpscrm-edit-lead', function () {
		var $row = $(this).closest('tr');
		var $form = $('#wpscrm-admin-lead-form');

		if (!$row.length || !$form.length) {
			return;
		}

		$form.find('[name="lead_id"]').val($row.data('lead-id'));
		$form.find('[name="name"]').val($row.data('name') || '');
		$form.find('[name="phone"]').val($row.data('phone') || '');
		$form.find('[name="email"]').val($row.data('email') || '');
		$form.find('[name="status"]').val($row.data('status') || 'new');
		$form.find('[name="source"]').val($row.data('source') || 'manual');
		$form.find('[name="lead_score"]').val($row.data('lead-score') || 'warm');
		$form.find('[name="message"]').val($row.data('message') || '');
		$form.find('button[type="submit"]').text('Update Lead');

		setLeadFormStatus('Editing lead #' + ($row.data('lead-id') || '') + '.', 'info');
		$('html, body').animate({ scrollTop: $form.offset().top - 120 }, 250);
	});

	$(document).on('click', '.wpscrm-delete-lead', function () {
		var $row = $(this).closest('tr');
		var leadId = $row.data('lead-id');

		if (!leadId || !window.confirm('Delete this lead?')) {
			return;
		}

		$.post(wpscrmAdmin.ajaxUrl, {
			action: 'wpscrm_delete_lead',
			nonce: wpscrmAdmin.nonce,
			lead_id: leadId
		}).done(function (response) {
			if (!response || !response.success) {
				setLeadFormStatus((response && response.data && response.data.message) || 'Unable to delete the lead.', 'error');
				return;
			}

			setLeadFormStatus((response.data && response.data.message) || 'Lead deleted successfully.', 'success');
			$row.fadeOut(180, function () {
				$row.remove();
			});
		}).fail(function () {
			setLeadFormStatus('Unable to delete the lead.', 'error');
		});
	});
});
