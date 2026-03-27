(function ($) {
	'use strict';

	$(document).on('click', '#aics-generate-seo', function () {
		var $button = $(this);
		var postId = $button.data('post-id');
		var keyword = $('#aics_focus_keyword').val() || '';
		var $status = $('#aics-seo-status');

		$button.prop('disabled', true);
		$status.removeClass().addClass('notice notice-info inline').html('<p>Generating SEO...</p>');

		$.post(aicsAdmin.ajaxUrl, {
			action: 'aics_generate_seo',
			nonce: aicsAdmin.nonce,
			post_id: postId,
			keyword: keyword
		}).done(function (response) {
			if (!response.success) {
				$status.removeClass().addClass('notice notice-error inline').html('<p>' + (response.data && response.data.message ? response.data.message : 'Unable to generate SEO data.') + '</p>');
				return;
			}

			$('#aics_meta_title').val(response.data.metaTitle || '');
			$('#aics_meta_description').val(response.data.metaDescription || '');
			$status.removeClass().addClass('notice notice-success inline').html('<p>' + response.data.message + ' SEO score: ' + response.data.score + '/100</p>');
		}).fail(function () {
			$status.removeClass().addClass('notice notice-error inline').html('<p>Unable to generate SEO data.</p>');
		}).always(function () {
			$button.prop('disabled', false);
		});
	});
}(jQuery));
