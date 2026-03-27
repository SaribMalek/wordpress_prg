jQuery(function ($) {
	var timer = null;

	function renderFeedback($target, response) {
		var cssClass = 'is-invalid';
		var text = elqsFrontend.messages.invalid;

		if (response.status === 'valid' && response.risk === 'low') {
			cssClass = 'is-valid';
			text = elqsFrontend.messages.valid + ' | Score: ' + response.score + '/100';
		} else if (response.status === 'valid') {
			cssClass = 'is-risky';
			text = elqsFrontend.messages.risky + ' | Score: ' + response.score + '/100';
		}

		$target.removeClass('is-valid is-risky is-invalid').addClass(cssClass).text(text);
	}

	function validateEmail($input, source) {
		var email = $.trim($input.val());
		var $feedback = $input.data('elqs-feedback');

		if (!$feedback || email.length < 6 || email.indexOf('@') === -1) {
			return;
		}

		$feedback.removeClass('is-valid is-risky is-invalid').text(elqsFrontend.messages.checking);

		$.post(elqsFrontend.ajaxUrl, {
			action: 'elqs_validate_email',
			nonce: elqsFrontend.nonce,
			email: email,
			source: source || 'frontend_live'
		}).done(function (response) {
			if (!response.success) {
				$feedback.removeClass('is-valid is-risky').addClass('is-invalid').text(elqsFrontend.messages.invalid);
				return;
			}

			renderFeedback($feedback, response.data);
		}).fail(function () {
			$feedback.removeClass('is-valid is-risky').addClass('is-invalid').text(elqsFrontend.messages.invalid);
		});
	}

	function attachFeedback($input) {
		if ($input.data('elqs-ready')) {
			return;
		}

		var $feedback = $('<div class="elqs-live-feedback" aria-live="polite"></div>');
		$input.after($feedback);
		$input.data('elqs-feedback', $feedback);
		$input.data('elqs-ready', true);

		$input.on('input blur', function (event) {
			clearTimeout(timer);
			timer = setTimeout(function () {
				validateEmail($input, event.type === 'blur' ? 'frontend_blur' : 'frontend_live');
			}, event.type === 'blur' ? 100 : 400);
		});
	}

	$('input[type="email"]').each(function () {
		attachFeedback($(this));
	});

	$(document).on('click', '.elqs-check-button', function () {
		var $wrapper = $(this).closest('.elqs-checker-widget');
		var $input = $wrapper.find('.elqs-email-input');
		var $feedback = $wrapper.find('.elqs-live-feedback');
		$input.data('elqs-feedback', $feedback);
		validateEmail($input, 'shortcode_widget');
	});
});
