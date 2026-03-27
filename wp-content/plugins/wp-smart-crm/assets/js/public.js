jQuery(function ($) {
	function getUtm(name) {
		return new URLSearchParams(window.location.search).get(name) || '';
	}

	function renderTemplate(template, data) {
		return (template || '').replace(/\{(\w+)\}/g, function (match, key) {
			return typeof data[key] !== 'undefined' && data[key] !== null ? data[key] : '';
		});
	}

	$('#wpscrm-lead-form').on('submit', function (e) {
		e.preventDefault();
		var $form = $(this);
		var payload = {
			action: 'wpscrm_capture_lead',
			nonce: wpscrmPublic.nonce,
			name: $form.find('[name="name"]').val(),
			phone: $form.find('[name="phone"]').val(),
			email: $form.find('[name="email"]').val(),
			message: $form.find('[name="message"]').val(),
			source: $form.find('[name="source"]').val(),
			page_url: window.location.href,
			utm_source: getUtm('utm_source'),
			utm_medium: getUtm('utm_medium'),
			utm_campaign: getUtm('utm_campaign')
		};

		$.post(wpscrmPublic.ajaxUrl, payload).done(function (response) {
			var message = response && response.success && response.data ? response.data.message : 'Unable to save lead.';
			if (response && !response.success && response.data && response.data.message) {
				message = response.data.message;
			}
			$('#wpscrm-form-status').text(message);
			if (response && response.success) {
				$form[0].reset();
			}
		});
	});

	$('#wpscrm-wa-button').on('click', function () {
		var templateData = {
			name: wpscrmPublic.whatsappLeadLabel || 'WhatsApp Lead',
			phone: '',
			email: '',
			message: 'I am interested in your service.',
			page_title: wpscrmPublic.pageTitle || document.title || '',
			page_url: window.location.href
		};
		var replyText = renderTemplate(wpscrmPublic.autoReply || 'Hi, I am interested.', templateData);
		var url = 'https://wa.me/' + (wpscrmPublic.whatsappNumber || '') + '?text=' + encodeURIComponent(replyText);
		$.post(wpscrmPublic.ajaxUrl, {
			action: 'wpscrm_capture_lead',
			nonce: wpscrmPublic.nonce,
			name: wpscrmPublic.whatsappLeadLabel || 'WhatsApp Lead',
			phone: '',
			email: '',
			message: 'Lead captured from WhatsApp button on ' + (wpscrmPublic.pageTitle || document.title || 'website') + '.',
			source: 'whatsapp_button',
			page_url: window.location.href,
			utm_source: getUtm('utm_source'),
			utm_medium: getUtm('utm_medium'),
			utm_campaign: getUtm('utm_campaign')
		}).always(function () {
			window.open(url, '_blank');
		});
	});
});
