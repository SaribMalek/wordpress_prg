jQuery(function ($) {
	const $tables = $('.eccm-data-table');
	const $sendButton = $('#eccm-send-emails');
	const $sendStatus = $('#eccm-send-status');
	const $sendProgressContainer = $('#eccm-send-progress-container');
	const $sendProgressBar = $('#eccm-send-progress-bar');
	const $sendProgressText = $('#eccm-send-progress-text');
	const $sendTemplate = $('#eccm-send-template');
	const $editorShell = $('.eccm-editor-shell');
	const $csvInput = $('#eccm_csv_file');
	const $importForm = $('#eccm-import-form');
	const $importButton = $('#eccm-import-button');
	const $importStatus = $('#eccm-import-status');
	const $importProgressContainer = $('#eccm-import-progress-container');
	const $importProgressBar = $('#eccm-import-progress-bar');
	const $importProgressText = $('#eccm-import-progress-text');
	const $attachmentInput = $('#eccm_email_attachments');
	const $singleSendAttachmentInput = $('#eccm_single_email_attachments');
	const $previewName = $('#eccm-preview-name');
	const $previewSubject = $('#eccm-preview-subject');
	const $previewBody = $('#eccm-preview-body');
	const $previewEditLink = $('#eccm-preview-edit-link');
	const $previewFrame = $('#eccm-preview-frame');
	const $previewModes = $('.eccm-preview-mode');
	const $editorTemplateName = $('#eccm_template_name');
	const $editorTemplateSubject = $('#eccm_email_subject');
	const $editorPreviewSubject = $('#eccm-editor-preview-subject');
	const $editorPreviewBody = $('#eccm-editor-preview-body');
	const $editorPreviewFrame = $('#eccm-editor-preview-frame');
	const $editorPreviewModes = $('.eccm-editor-preview-mode');
	
	const $bulkPreviewSubject = $('#eccm-bulk-preview-subject');
	const $bulkPreviewBody = $('#eccm-bulk-preview-body');
	const $bulkPreviewFrame = $('#eccm-bulk-preview-frame');
	const $bulkPreviewModes = $('.eccm-bulk-preview-mode');

	const $singleSendModal = $('#eccm-single-send-modal');
	const $singleSendTrigger = $('.eccm-send-single-trigger');
	const $singleSendName = $('#eccm-single-send-name');
	const $singleSendEmail = $('#eccm-single-send-email');
	const $singleSendTemplate = $('#eccm-single-send-template');
	const $singleSendRecordId = $('#eccm-single-send-record-id');
	const $singleSendStatus = $('#eccm-single-send-status');
	const $singleSendConfirm = $('#eccm-single-send-confirm');
	const $recordModal = $('#eccm-record-modal');
	const $recordAddTrigger = $('.eccm-record-add-trigger');
	const $recordEditTrigger = $('.eccm-record-edit-trigger');
	const $recordDeleteTrigger = $('.eccm-record-delete-trigger');
	const $recordBulkDeleteTrigger = $('.eccm-record-bulk-delete');
	const $recordBulkVerifyTrigger = $('.eccm-record-bulk-verify');
	const $recordBulkSendTrigger = $('.eccm-record-bulk-send');
	const $verifyStatus = $('#eccm-verify-status');
	const $bulkSendModal = $('#eccm-bulk-send-modal');
	const $bulkSendCount = $('#eccm-bulk-send-count');
	const $bulkSendTemplate = $('#eccm-bulk-send-template');
	const $bulkSendAttachmentInput = $('#eccm_bulk_email_attachments');
	const $bulkSendStatus = $('#eccm-bulk-send-status');
	const $bulkSendConfirm = $('#eccm-bulk-send-confirm');
	const $bulkSendProgressContainer = $('#eccm-bulk-send-progress-container');
	const $bulkSendProgressBar = $('#eccm-bulk-send-progress-bar');
	const $bulkSendProgressText = $('#eccm-bulk-send-progress-text');
	
	const $recordFormStatus = $('#eccm-record-form-status');
	const $recordId = $('#eccm-record-id');
	const $recordName = $('#eccm-record-name');
	const $recordEmail = $('#eccm-record-email');
	const $recordCompany = $('#eccm-record-company');
	const $recordSave = $('#eccm-record-save');
	const selectedRecordIds = new Set();
	let totalSent = 0;
	let totalFailed = 0;
	let currentAttachmentToken = '';
	let pendingBulkSendIds = [];
	let bulkSendTotal = 0;
	let bulkSendSent = 0;
	let bulkSendFailed = 0;
	let currentBulkAttachmentToken = '';
	let currentImportToken = '';
	let importRetryCount = 0;
	let recordsDataTable = null; // DataTables instance for the main records table

	function updateBulkActionState() {
		const selectedCount = selectedRecordIds.size;
		if ($recordBulkDeleteTrigger.length) {
			$recordBulkDeleteTrigger
				.prop('disabled', selectedCount === 0)
				.text(selectedCount > 0 ? 'Delete Selected (' + selectedCount + ')' : 'Delete Selected');
		}

		if ($recordBulkVerifyTrigger.length) {
			$recordBulkVerifyTrigger
				.prop('disabled', selectedCount === 0)
				.text(selectedCount > 0 ? 'Verify Selected (' + selectedCount + ')' : 'Verify Selected');
		}

		if ($recordBulkSendTrigger.length) {
			$recordBulkSendTrigger
				.prop('disabled', selectedCount === 0)
				.text(selectedCount > 0 ? 'Send Selected (' + selectedCount + ')' : 'Send Selected');
		}
	}

	function syncVisibleRecordSelections() {
		const $recordsTable = $('#eccm-records-table');
		if (!$recordsTable.length) {
			return;
		}

		const $visibleCheckboxes = $recordsTable.find('tbody .eccm-record-select');
		let allChecked = $visibleCheckboxes.length > 0;

		$visibleCheckboxes.each(function () {
			const $checkbox = $(this);
			const recordId = String($checkbox.data('record-id') || $checkbox.val() || '');
			const isChecked = recordId && selectedRecordIds.has(recordId);

			$checkbox.prop('checked', isChecked);
			if (!isChecked) {
				allChecked = false;
			}
		});

		$recordsTable.find('.eccm-record-select-all').prop('checked', allChecked && $visibleCheckboxes.length > 0);
		updateBulkActionState();
	}

	if ($tables.length) {
		$tables.each(function () {
			const $table = $(this);
			const isRecordsTable = $table.attr('id') === 'eccm-records-table';
			const headerCount = $table.find('thead th').length;
			const lastHeaderText = $.trim($table.find('thead th').last().text()).toLowerCase();
			const columnDefs = [];
			const firstHeaderHasCheckbox = $table.find('thead th').first().find('.eccm-record-select-all').length > 0;
			const defaultOrderColumn = firstHeaderHasCheckbox ? 1 : 0;

			const deferTotal = $table.data('total');
			const deferFiltered = $table.data('filtered');
			const hasDeferData = typeof deferTotal !== 'undefined' && typeof deferFiltered !== 'undefined';

			if (isRecordsTable) {
				const recordsConfig = {
					processing: true,
					serverSide: true,
					pageLength: 10,
					lengthMenu: [
						[10, 25, 50, 100, 250, 500, -1],
						['10', '25', '50', '100', '250', '500', 'All'],
					],
					order: [[1, 'asc']],
					searchDelay: 300,
					ajax: {
						url: eccmAdmin.ajaxUrl,
						type: 'POST',
						data: function (request) {
							request.action = 'eccm_get_campaign_records';
							request.nonce = eccmAdmin.nonce;
						},
					},
					columns: [
						{ data: 'select', orderable: false, searchable: false, className: 'eccm-record-select-col' },
						{ data: 'id' },
						{ data: 'name' },
						{ data: 'email' },
						{ data: 'company' },
						{ data: 'sent_status', className: 'eccm-col-sent-status' },
						{ data: 'opened_status', className: 'eccm-col-open-status' },
						{ data: 'sent_time', className: 'eccm-col-sent-time' },
						{ data: 'open_time', className: 'eccm-col-open-time' },
						{ data: 'created_at' },
						{ data: 'actions', orderable: false, searchable: false },
					],
					language: {
						search: 'Search records:',
						lengthMenu: 'Show _MENU_ records',
						info: 'Showing _START_ to _END_ of _TOTAL_ records',
						processing: 'Loading records...',
					},
				};
				if (hasDeferData) {
					recordsConfig.deferLoading = [parseInt(deferFiltered, 10), parseInt(deferTotal, 10)];
				}
				recordsDataTable = $table.DataTable(recordsConfig);

				$table.on('draw.dt', function () {
					syncVisibleRecordSelections();
				});

				recordsDataTable.on('search.dt page.dt order.dt length.dt', function () {
					window.setTimeout(syncVisibleRecordSelections, 0);
				});

				return;
			}

			const isLogsTable = $table.attr('id') === 'eccm-logs-table';
			if (isLogsTable) {
				const logsConfig = {
					processing: true,
					serverSide: true,
					pageLength: 10,
					lengthMenu: [[10, 25, 50, 100, 250, 500, -1], ['10', '25', '50', '100', '250', '500', 'All']],
					order: [[0, 'asc']],
					searchDelay: 300,
					ajax: {
						url: eccmAdmin.ajaxUrl,
						type: 'POST',
						data: function (request) {
							request.action = 'eccm_get_log_records';
							request.nonce = eccmAdmin.nonce;
						},
					},
					columns: [
						{ data: 'id' },
						{ data: 'name' },
						{ data: 'email' },
						{ data: 'company' },
						{ data: 'sent_status', className: 'eccm-col-sent-status' },
						{ data: 'opened_status', className: 'eccm-col-open-status' },
						{ data: 'sent_time', className: 'eccm-col-sent-time' },
						{ data: 'open_time', className: 'eccm-col-open-time' },
						{ data: 'ip' },
						{ data: 'created_at' },
					],
					language: {
						search: 'Search records:',
						lengthMenu: 'Show _MENU_ records',
						info: 'Showing _START_ to _END_ of _TOTAL_ records',
						processing: 'Loading records...',
					},
				};
				if (hasDeferData) {
					logsConfig.deferLoading = [parseInt(deferFiltered, 10), parseInt(deferTotal, 10)];
				}
				$table.DataTable(logsConfig);
				return;
			}

			if (firstHeaderHasCheckbox) {
				columnDefs.push({
					targets: 0,
					searchable: false,
					orderable: false,
				});
			}

			if (headerCount && lastHeaderText === 'actions') {
				columnDefs.push({
					targets: headerCount - 1,
					searchable: false,
					orderable: false,
				});
			}

			const dataTable = $table.DataTable({
				pageLength: 10,
				order: [[defaultOrderColumn, 'asc']],
				searchDelay: 200,
				columnDefs: columnDefs,
				language: {
					search: 'Search records:',
					lengthMenu: 'Show _MENU_ records',
					info: 'Showing _START_ to _END_ of _TOTAL_ records',
				},
			});
		});
	}

	function updateStats(stats) {
		if (!stats) {
			return;
		}

		$('#eccm-stat-total').text(stats.total);
		$('#eccm-stat-sent').text(stats.sent);
		$('#eccm-stat-opened').text(stats.opened);
	}

	function updateRows(updates) {
		if (!Array.isArray(updates) || !updates.length) {
			return;
		}

		if (recordsDataTable) {
			// Update each visible row via DataTables API, then silently redraw.
			updates.forEach(function (item) {
				const rowNode = recordsDataTable.row('#eccm-record-' + item.id);
				if (rowNode.length) {
					const rowData = rowNode.data();
					if (rowData) {
						rowData.sent_status = item.sent_status || '<span class="badge text-bg-success">Sent</span>';
						rowData.sent_time = item.sent_time || '-';
						if (item.actions) {
							rowData.actions = item.actions;
						}
						rowNode.data(rowData).invalidate();
					}
				}
			});
			recordsDataTable.draw(false);
		} else {
			// Fallback for non-DataTables tables (logs page etc).
			updates.forEach(function (item) {
				const $row = $('#eccm-record-' + item.id);
				if (!$row.length) { return; }
				$row.find('.eccm-col-sent-status').html(item.sent_status || '<span class="badge text-bg-success">Sent</span>');
				$row.find('.eccm-col-sent-time').text(item.sent_time || '-');
				if (item.actions) {
					$row.find('td').last().html(item.actions);
				}
			});
		}
	}

	function setVerifyStatus(message, type) {
		if (!$verifyStatus.length) {
			return;
		}

		const alertType = type || 'info';
		$verifyStatus
			.removeClass('d-none alert-success alert-danger alert-info alert-warning')
			.addClass('alert-' + alertType)
			.text(message || '');
	}

	function clearVerifyStatus() {
		if (!$verifyStatus.length) {
			return;
		}

		$verifyStatus
			.addClass('d-none')
			.removeClass('alert-success alert-danger alert-info alert-warning')
			.text('');
	}

	function verifyRecord(recordId, onSuccess) {
		return $.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_verify_campaign_record',
			nonce: eccmAdmin.nonce,
			record_id: recordId,
		})
			.done(function (response) {
				if (!response || !response.success) {
					setVerifyStatus((response && response.data && response.data.message) || eccmAdmin.strings.verifyError, 'danger');
					return;
				}

				const data = response.data || {};
				if (data.update) {
					updateRows([data.update]);
				}
				updateStats(data.stats);

				if (typeof onSuccess === 'function') {
					onSuccess(data);
					return;
				}

				setVerifyStatus(data.message || eccmAdmin.strings.verifySuccessSingle, data.is_valid ? 'success' : 'warning');
			})
			.fail(function (xhr) {
				const message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.verifyError;
				setVerifyStatus(message, 'danger');
			});
	}

	function getSkippedInvalidCount(errors) {
		if (!Array.isArray(errors) || !errors.length) {
			return 0;
		}

		return errors.filter(function (error) {
			return typeof error === 'string' && error.indexOf('Skipped invalid email:') !== -1;
		}).length;
	}

	function resetUi() {
		$sendButton.prop('disabled', !hasTemplates()).text(eccmAdmin.strings.start || 'Start Batch');
		setTimeout(function() {
			if ($sendButton.prop('disabled') === false) {
				$sendProgressBar.removeClass('progress-bar-animated');
			}
		}, 1000);
	}

	function openRecordModal(config) {
		const settings = config || {};
		$('#eccm-record-modal-label').text(settings.mode === 'edit' ? eccmAdmin.strings.editRecord : eccmAdmin.strings.addRecord);
		$recordSave.text(settings.mode === 'edit' ? eccmAdmin.strings.updateRecord : eccmAdmin.strings.saveRecord).prop('disabled', false);
		$recordId.val(settings.id || '');
		$recordName.val(settings.name || '');
		$recordEmail.val(settings.email || '');
		$recordCompany.val(settings.company || '');
		$recordFormStatus.addClass('d-none').removeClass('alert-danger alert-success alert-info').text('');

		if (window.bootstrap && $recordModal.length) {
			window.bootstrap.Modal.getOrCreateInstance($recordModal.get(0)).show();
		}
	}

	function resizeTemplateEditor() {
		if (!$editorShell.length) {
			return;
		}

		const shellWidth = $editorShell.width();
		if (!shellWidth) {
			return;
		}

		$editorShell.find('.wp-editor-wrap, .wp-editor-container, .mce-tinymce, .mce-container, .mce-container-body, iframe, textarea.wp-editor-area').css({
			width: '100%',
			maxWidth: '100%',
		});

		if (window.tinymce && tinymce.get('eccm_email_message')) {
			const editor = tinymce.get('eccm_email_message');
			if (editor.theme && editor.theme.resizeTo) {
				editor.theme.resizeTo(shellWidth, Math.max(640, $editorShell.find('iframe').height() || 640));
			}
			editor.fire('ResizeEditor');
		}
	}

	function updateCsvFileName() {
		if (!$csvInput.length) {
			return;
		}

		const input = $csvInput.get(0);
		const $fileWrap = $csvInput.closest('.eccm-file-input-wrap');
		const $fileName = $('#eccm_csv_file_name');
		const fallbackText = 'No file chosen';
		let name = fallbackText;

		if (input && input.files && input.files.length) {
			name = input.files[0].name;
			$fileWrap.addClass('is-selected');
		} else {
			$fileWrap.removeClass('is-selected');
		}

		$fileName.text(name);
	}

	function updateAttachmentFileNames() {
		updateAttachmentFileNamesForInput($attachmentInput, '#eccm_email_attachments_name', 'No files selected');
		updateAttachmentFileNamesForInput($singleSendAttachmentInput, '#eccm_single_email_attachments_name', 'No files selected');
		updateAttachmentFileNamesForInput($bulkSendAttachmentInput, '#eccm_bulk_email_attachments_name', 'No files selected');
	}

	function updateAttachmentFileNamesForInput($input, nameSelector, fallbackText) {
		if (!$input.length) {
			return;
		}

		const input = $input.get(0);
		const $fileWrap = $input.closest('.eccm-file-input-wrap');
		const $fileName = $(nameSelector);

		if (!input || !input.files || !input.files.length) {
			$fileWrap.removeClass('is-selected');
			$fileName.text(fallbackText);
			return;
		}

		const names = Array.from(input.files).map(function (file) {
			return file.name;
		});

		$fileWrap.addClass('is-selected');
		$fileName.text(names.join(', '));
	}

	function buildPreviewDocument(content) {
		const body = content || '<p>' + eccmAdmin.strings.noContent + '</p>';
		return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>html,body{margin:0;padding:0;background:#ffffff;}body{overflow:auto;}img{max-width:100%;height:auto;}table{border-spacing:0;mso-table-lspace:0pt;mso-table-rspace:0pt;}</style></head><body>' + body + '</body></html>';
	}

	function resizePreviewIframe($iframe) {
		if (!$iframe.length) {
			return;
		}

		const iframe = $iframe.get(0);
		if (!iframe) {
			return;
		}

		window.setTimeout(function () {
			try {
				const doc = iframe.contentDocument || iframe.contentWindow.document;
				if (!doc || !doc.body || !doc.documentElement) {
					return;
				}

				const height = Math.max(doc.body.scrollHeight || 0, doc.documentElement.scrollHeight || 0, 720);
				$iframe.css('height', height + 'px');
			} catch (e) {
				// Ignore iframe sizing errors.
			}
		}, 40);
	}

	function hasTemplates() {
		return !!(eccmAdmin.templates && Object.keys(eccmAdmin.templates).length);
	}

	function updateSendAvailability() {
		if (!$sendButton.length || !$sendStatus.length || !$sendTemplate.length) {
			return;
		}

		const available = hasTemplates();
		const statusText = available
			? 'Batches send ' + (eccmAdmin.batchLimit || 50) + ' pending emails at a time using AJAX. Records already marked as sent are skipped.'
			: (eccmAdmin.strings.noTemplates || 'No email templates are available. Please create a template first, then you can send emails.');

		$sendTemplate.prop('disabled', !available);
		$attachmentInput.prop('disabled', !available);
		$sendButton.prop('disabled', !available).text(eccmAdmin.strings.start || 'Send Emails');
		$sendStatus
			.removeClass('eccm-send-status-info eccm-send-status-working eccm-send-status-success eccm-send-status-error')
			.addClass('eccm-send-status-' + (available ? 'info' : 'error'))
			.text(statusText);
	}

	function updateTemplatePreview() {
		if (!$sendTemplate.length || !$previewBody.length || !eccmAdmin.templates) {
			return;
		}

		if (!hasTemplates()) {
			$previewName.text('');
			$previewSubject.text(eccmAdmin.strings.noSubject);
			$previewBody.attr('srcdoc', buildPreviewDocument('<p>' + (eccmAdmin.strings.noTemplates || eccmAdmin.strings.noContent) + '</p>'));
			resizePreviewIframe($previewBody);

			if ($previewEditLink.length) {
				$previewEditLink.attr('href', 'admin.php?page=eccm-template-editor&template_id=new');
			}
			return;
		}

		const templateId = $sendTemplate.val();
		const template = eccmAdmin.templates[templateId];

		if (!template) {
			return;
		}

		$previewName.text(template.name || '');
		$previewSubject.text(template.subject || eccmAdmin.strings.noSubject);
		$previewBody.attr('srcdoc', buildPreviewDocument(template.message || '<p>' + eccmAdmin.strings.noContent + '</p>'));
		resizePreviewIframe($previewBody);

		if ($previewEditLink.length && template.editUrl) {
			$previewEditLink.attr('href', template.editUrl);
		}
	}

	function updateBulkTemplatePreview() {
		if (!$bulkSendTemplate.length || !$bulkPreviewBody.length || !eccmAdmin.templates) {
			return;
		}

		const templateId = $bulkSendTemplate.val();
		const template = eccmAdmin.templates[templateId];

		if (!template) {
			return;
		}

		$bulkPreviewSubject.text(template.subject || eccmAdmin.strings.noSubject);
		$bulkPreviewBody.attr('srcdoc', buildPreviewDocument(template.message || '<p>' + eccmAdmin.strings.noContent + '</p>'));
		resizePreviewIframe($bulkPreviewBody);
	}

	function getEditorContent() {
		if (window.tinymce && tinymce.get('eccm_email_message')) {
			return tinymce.get('eccm_email_message').getContent();
		}

		const $textarea = $('#eccm_email_message');
		return $textarea.length ? $textarea.val() : '';
	}

	function updateEditorTemplatePreview() {
		if (!$editorPreviewBody.length) {
			return;
		}

		const subject = $editorTemplateSubject.length ? $editorTemplateSubject.val() : '';
		const content = getEditorContent();

		if ($editorPreviewSubject.length) {
			$editorPreviewSubject.text(subject || eccmAdmin.strings.noSubject);
		}

		$editorPreviewBody.attr('srcdoc', buildPreviewDocument(content || '<p>' + eccmAdmin.strings.noContent + '</p>'));
		resizePreviewIframe($editorPreviewBody);
	}

	function setPreviewMode(mode) {
		if (!$previewFrame.length || !$previewModes.length) {
			return;
		}

		$previewFrame.attr('data-preview-mode', mode);
		$previewModes.removeClass('is-active');
		$previewModes.filter('[data-preview-mode="' + mode + '"]').addClass('is-active');
	}

	function setBulkPreviewMode(mode) {
		if (!$bulkPreviewFrame.length || !$bulkPreviewModes.length) {
			return;
		}

		$bulkPreviewFrame.attr('data-preview-mode', mode);
		$bulkPreviewModes.removeClass('is-active');
		$bulkPreviewModes.filter('[data-preview-mode="' + mode + '"]').addClass('is-active');
	}

	function setEditorPreviewMode(mode) {
		if (!$editorPreviewFrame.length || !$editorPreviewModes.length) {
			return;
		}

		$editorPreviewFrame.attr('data-preview-mode', mode);
		$editorPreviewModes.removeClass('is-active');
		$editorPreviewModes.filter('[data-preview-mode="' + mode + '"]').addClass('is-active');
	}

	function uploadAttachments($input) {
		return new Promise(function (resolve, reject) {
			if (!$input.length) {
				resolve('');
				return;
			}

			const input = $input.get(0);
			if (!input || !input.files || !input.files.length) {
				resolve('');
				return;
			}

			const formData = new window.FormData();
			formData.append('action', 'eccm_upload_attachments');
			formData.append('nonce', eccmAdmin.nonce);

			Array.from(input.files).forEach(function (file) {
				formData.append('attachments[]', file);
			});

			$.ajax({
				url: eccmAdmin.ajaxUrl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
			})
				.done(function (response) {
					if (!response || !response.success) {
						reject((response && response.data && response.data.message) || eccmAdmin.strings.attachmentError);
						return;
					}

					resolve((response.data && response.data.token) || '');
				})
				.fail(function (xhr) {
					reject((xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.attachmentError);
				});
		});
	}

	function setImportStatus(message, type) {
		if (!$importStatus.length) {
			return;
		}

		const alertType = type || 'info';
		$importStatus
			.removeClass('d-none alert-info alert-success alert-danger alert-warning')
			.addClass('alert-' + alertType)
			.text(message || '');
	}

	function resetImportUi() {
		currentImportToken = '';
		importRetryCount = 0;
		if ($importButton.length) {
			$importButton.prop('disabled', false).text('Import CSV');
		}
		window.setTimeout(function () {
			$importProgressBar.removeClass('progress-bar-animated');
		}, 1000);
	}

	function updateImportProgress(progress, processed, imported, duplicates, invalid) {
		const safeProgress = Math.max(0, Math.min(100, Number(progress || 0)));
		$importProgressContainer.removeClass('d-none');
		$importProgressBar
			.addClass('progress-bar-animated')
			.css('width', safeProgress + '%')
			.attr('aria-valuenow', safeProgress)
			.text(safeProgress + '%');
		$importProgressText.text(
			'Processed: ' + Number(processed || 0) +
			' | Imported: ' + Number(imported || 0) +
			' | Duplicates: ' + Number(duplicates || 0) +
			' | Invalid: ' + Number(invalid || 0)
		);
	}

	function processImportChunk() {
		if (!currentImportToken) {
			setImportStatus(eccmAdmin.strings.importError, 'danger');
			resetImportUi();
			return;
		}

		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_process_csv_import_chunk',
			nonce: eccmAdmin.importNonce,
			token: currentImportToken,
		})
			.done(function (response) {
				if (!response || !response.success) {
					setImportStatus((response && response.data && response.data.message) || eccmAdmin.strings.importError, 'danger');
					resetImportUi();
					return;
				}

				const data = response.data || {};
				updateImportProgress(data.progress, data.processed, data.imported, data.duplicates, data.invalid);
				updateStats(data.stats);

				if (data.complete) {
					setImportStatus(
						(eccmAdmin.strings.importComplete || 'CSV import completed successfully.') +
						' Imported: ' + Number(data.imported || 0) +
						', Duplicates: ' + Number(data.duplicates || 0) +
						', Invalid: ' + Number(data.invalid || 0) + '.',
						'success'
					);
					resetImportUi();
					if (recordsDataTable) {
						recordsDataTable.ajax.reload(null, false);
					}
					return;
				}

				importRetryCount = 0;
				setImportStatus(eccmAdmin.strings.importProcessing, 'info');
				window.setTimeout(processImportChunk, 75);
			})
			.fail(function (xhr) {
				const message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.importError;
				if (importRetryCount < 3) {
					importRetryCount += 1;
					setImportStatus(message + ' Retrying chunk ' + importRetryCount + ' of 3...', 'warning');
					window.setTimeout(processImportChunk, 400);
					return;
				}

				setImportStatus(message, 'danger');
				resetImportUi();
			});
	}

	function hasSelectedFiles($input) {
		if (!$input.length) {
			return false;
		}

		const input = $input.get(0);
		return !!(input && input.files && input.files.length);
	}

	function setSendStatus(message, type) {
		if (!$sendStatus.length) {
			return;
		}

		$sendStatus
			.removeClass('eccm-send-status-info eccm-send-status-working eccm-send-status-success eccm-send-status-error')
			.addClass('eccm-send-status-' + (type || 'info'))
			.text(message || '');
	}

	function sendBatch() {
		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_send_email_batch',
			nonce: eccmAdmin.nonce,
			template_id: $sendTemplate.val(),
			attachment_token: currentAttachmentToken,
		})
			.done(function (response) {
				if (!response || !response.success) {
					setSendStatus((response && response.data && response.data.message) || eccmAdmin.strings.error, 'error');
					resetUi();
					return;
				}

				const data = response.data || {};
				totalSent += Number(data.sent || 0);
				totalFailed += Number(data.failed || 0);
				updateRows(data.updates);
				updateStats(data.stats);

				const processedThisClick = Number(data.processed || 0);
				const batchLimit = Number(eccmAdmin.batchLimit || 1);
				const percentage = batchLimit > 0 ? Math.min(100, Math.round((processedThisClick / batchLimit) * 100)) : 100;

				$sendProgressBar.css('width', percentage + '%').attr('aria-valuenow', percentage).text(percentage + '%');
				$sendProgressText.text(
					'Processed ' + processedThisClick +
					' of ' + batchLimit +
					' for this click. Remaining pending: ' + Number(data.remaining || 0)
				);

				let successMessage = 'This click processed ' + processedThisClick + ' record';
				successMessage += processedThisClick === 1 ? '' : 's';
				successMessage += '. Sent: ' + totalSent + ', Failed: ' + totalFailed + '.';

				if (Number(data.remaining || 0) > 0) {
					successMessage += ' ' + Number(data.remaining || 0) + ' pending emails are still remaining.';
				}

				setSendStatus(successMessage, 'success');
				resetUi();
				if (recordsDataTable) {
					// Silently refresh the table rows without resetting current page.
					recordsDataTable.ajax.reload(null, false);
				}
			})
			.fail(function (xhr) {
				const message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.error;
				setSendStatus(message, 'error');
				resetUi();
			});
	}

	$sendButton.on('click', function () {
		if (!hasTemplates()) {
			setSendStatus(eccmAdmin.strings.noTemplates || 'No email templates are available. Please create a template first, then you can send emails.', 'error');
			return;
		}

		if (!$sendTemplate.val()) {
			setSendStatus(eccmAdmin.strings.pickTemplate || 'Please choose a template.', 'error');
			return;
		}

		totalSent = 0;
		totalFailed = 0;
		$sendButton.prop('disabled', true).text(eccmAdmin.strings.processing || 'Processing...');
		setSendStatus(hasSelectedFiles($attachmentInput) ? (eccmAdmin.strings.uploading || 'Uploading...') : (eccmAdmin.strings.startingBatch || 'Starting batch...'), 'working');
		
		$sendProgressContainer.removeClass('d-none');
		$sendProgressBar.addClass('progress-bar-animated').css('width', '0%').attr('aria-valuenow', 0).text('0%');
		$sendProgressText.text('Preparing to send...');

		uploadAttachments($attachmentInput)
			.then(function (token) {
				currentAttachmentToken = token || '';
				setSendStatus(eccmAdmin.strings.startingBatch, 'working');
				sendBatch();
			})
			.catch(function (message) {
				setSendStatus(message || eccmAdmin.strings.attachmentError, 'error');
				resetUi();
			});
	});

	$(document).on('click', '.eccm-send-single-trigger', function () {
		const $button = $(this);
		$singleSendRecordId.val($button.data('record-id') || '');
		$singleSendName.text($button.data('record-name') || '-');
		$singleSendEmail.text($button.data('record-email') || '-');
		$singleSendTemplate.val($button.data('template-id') || $sendTemplate.val() || '');
		$singleSendAttachmentInput.val('');
		updateAttachmentFileNamesForInput($singleSendAttachmentInput, '#eccm_single_email_attachments_name', 'No files selected');
		$singleSendStatus.addClass('d-none').removeClass('alert-danger alert-success alert-info').text('');

		if (window.bootstrap && $singleSendModal.length) {
			window.bootstrap.Modal.getOrCreateInstance($singleSendModal.get(0)).show();
		}
	});

	$recordAddTrigger.on('click', function () {
		openRecordModal({ mode: 'add' });
	});

	$(document).on('click', '.eccm-record-edit-trigger', function () {
		const $button = $(this);
		openRecordModal({
			mode: 'edit',
			id: $button.data('record-id') || '',
			name: $button.data('record-name') || '',
			email: $button.data('record-email') || '',
			company: $button.data('record-company') || '',
		});
	});

	$(document).on('click', '.eccm-record-delete-trigger', function () {
		const $button = $(this);
		const recordId = $button.data('record-id');
		const recordName = $button.data('record-name') || 'this record';

		if (!window.confirm('Delete ' + recordName + '?')) {
			return;
		}

		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_delete_campaign_record',
			nonce: eccmAdmin.nonce,
			record_id: recordId,
		})
			.done(function (response) {
				if (!response || !response.success) {
					window.alert((response && response.data && response.data.message) || eccmAdmin.strings.recordDeleteError);
					return;
				}

				window.location.reload();
			})
			.fail(function () {
				window.alert(eccmAdmin.strings.recordDeleteError);
			});
	});

	$importForm.on('submit', function (event) {
		const input = $csvInput.get(0);
		const file = input && input.files && input.files.length ? input.files[0] : null;

		if (!file) {
			return;
		}

		event.preventDefault();
		$importButton.prop('disabled', true).text('Importing...');
		setImportStatus(eccmAdmin.strings.importStarting, 'info');
		updateImportProgress(0, 0, 0, 0, 0);

		const formData = new window.FormData();
		formData.append('action', 'eccm_start_csv_import');
		formData.append('nonce', eccmAdmin.importNonce);
		formData.append('eccm_csv_file', file);

		$.ajax({
			url: eccmAdmin.ajaxUrl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
		})
			.done(function (response) {
				if (!response || !response.success) {
					setImportStatus((response && response.data && response.data.message) || eccmAdmin.strings.importError, 'danger');
					resetImportUi();
					return;
				}

				currentImportToken = (response.data && response.data.token) || '';
				importRetryCount = 0;
				setImportStatus((response.data && response.data.message) || eccmAdmin.strings.importProcessing, 'info');
				processImportChunk();
			})
			.fail(function (xhr) {
				setImportStatus((xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.importError, 'danger');
				resetImportUi();
			});
	});

	$(document).on('click', '.eccm-verify-email-trigger', function () {
		const $button = $(this);
		const recordId = $button.data('record-id');
		const originalHtml = $button.html();

		if (!recordId) {
			return;
		}

		setVerifyStatus(eccmAdmin.strings.verifying, 'info');
		$button.prop('disabled', true).text(eccmAdmin.strings.verifying);
		verifyRecord(recordId, function (data) {
			$button.prop('disabled', false).html(originalHtml);
			setVerifyStatus(data.message || eccmAdmin.strings.verifySuccessSingle, data.is_valid ? 'success' : 'warning');
		}).fail(function () {
			$button.prop('disabled', false).html(originalHtml);
		});
	});

	$(document).on('change', '.eccm-record-select', function () {
		const recordId = String($(this).data('record-id') || $(this).val() || '');
		if (!recordId) {
			return;
		}

		if ($(this).is(':checked')) {
			selectedRecordIds.add(recordId);
		} else {
			selectedRecordIds.delete(recordId);
		}

		syncVisibleRecordSelections();
	});

	$(document).on('change', '.eccm-record-select-all', function () {
		const shouldSelect = $(this).is(':checked');
		$('#eccm-records-table').find('tbody .eccm-record-select').each(function () {
			const recordId = String($(this).data('record-id') || $(this).val() || '');
			if (!recordId) {
				return;
			}

			if (shouldSelect) {
				selectedRecordIds.add(recordId);
			} else {
				selectedRecordIds.delete(recordId);
			}
		});

		syncVisibleRecordSelections();
	});

	$recordBulkDeleteTrigger.on('click', function () {
		const selectedIds = Array.from(selectedRecordIds);
		if (!selectedIds.length) {
			return;
		}

		if (!window.confirm('Delete ' + selectedIds.length + ' selected records?')) {
			return;
		}

		$recordBulkDeleteTrigger.prop('disabled', true).text('Deleting...');

		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_bulk_delete_campaign_records',
			nonce: eccmAdmin.nonce,
			record_ids: selectedIds,
		})
			.done(function (response) {
				if (!response || !response.success) {
					window.alert((response && response.data && response.data.message) || 'Unable to delete the selected records right now.');
					updateBulkActionState();
					return;
				}

				selectedRecordIds.clear();
				window.location.reload();
			})
			.fail(function () {
				window.alert('Unable to delete the selected records right now.');
				updateBulkActionState();
			});
	});

	$recordBulkVerifyTrigger.on('click', function () {
		const selectedIds = Array.from(selectedRecordIds);
		if (!selectedIds.length) {
			return;
		}

		setVerifyStatus(eccmAdmin.strings.verifying, 'info');
		$recordBulkVerifyTrigger.prop('disabled', true).text(eccmAdmin.strings.verifying);

		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_verify_campaign_records',
			nonce: eccmAdmin.nonce,
			record_ids: selectedIds,
		})
			.done(function (response) {
				if (!response || !response.success) {
					setVerifyStatus((response && response.data && response.data.message) || eccmAdmin.strings.verifyError, 'danger');
					updateBulkActionState();
					return;
				}

				const data = response.data || {};
				updateRows(data.updates || []);
				updateStats(data.stats);
				setVerifyStatus(
					data.message || eccmAdmin.strings.verifySuccessBulk,
					Number(data.invalid || 0) > 0 ? 'warning' : 'success'
				);
				updateBulkActionState();
			})
			.fail(function (xhr) {
				const message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.verifyError;
				setVerifyStatus(message, 'danger');
				updateBulkActionState();
			});
	});

	$recordBulkSendTrigger.on('click', function () {
		const selectedIds = Array.from(selectedRecordIds);
		if (!selectedIds.length) {
			return;
		}

		$bulkSendCount.text(selectedIds.length);
		$bulkSendTemplate.val($sendTemplate.val() || '');
		updateBulkTemplatePreview();
		$bulkSendAttachmentInput.val('');
		updateAttachmentFileNamesForInput($bulkSendAttachmentInput, '#eccm_bulk_email_attachments_name', 'No files selected');
		$bulkSendStatus.addClass('d-none').removeClass('alert-danger alert-success alert-info').text('');
		$bulkSendProgressContainer.addClass('d-none');
		$bulkSendProgressBar.css('width', '0%').attr('aria-valuenow', 0).text('0%').removeClass('progress-bar-animated');
		$bulkSendProgressText.text('');
		$bulkSendConfirm.prop('disabled', false).text(eccmAdmin.strings.sendEmails || 'Send Emails');

		if (window.bootstrap && $bulkSendModal.length) {
			window.bootstrap.Modal.getOrCreateInstance($bulkSendModal.get(0)).show();
		}
	});

	function processBulkSendBatch() {
		const batchLimit = Number(eccmAdmin.batchLimit || 50);
		const currentBatchIds = pendingBulkSendIds.slice(0, batchLimit);
		const templateId = $bulkSendTemplate.val();

		if (currentBatchIds.length === 0) {
			$bulkSendStatus.removeClass('alert-info alert-success alert-danger').addClass(bulkSendFailed > 0 ? 'alert-danger' : 'alert-success').text((eccmAdmin.strings.complete || 'Complete!') + ' Sent: ' + bulkSendSent + ', Failed: ' + bulkSendFailed + '.');
			$bulkSendConfirm.prop('disabled', false).text('Done');
			setTimeout(function() {
				$bulkSendProgressBar.removeClass('progress-bar-animated');
			}, 1000);
			selectedRecordIds.clear();
			syncVisibleRecordSelections();
			return;
		}

		$.post(eccmAdmin.ajaxUrl, {
			action: 'eccm_send_selected_emails',
			nonce: eccmAdmin.nonce,
			record_ids: currentBatchIds,
			template_id: templateId,
			attachment_token: currentBulkAttachmentToken,
		})
		.done(function (response) {
			if (!response || !response.success) {
				$bulkSendStatus.removeClass('alert-info alert-success').addClass('alert-danger').text((response && response.data && response.data.message) || eccmAdmin.strings.error);
				$bulkSendConfirm.prop('disabled', false).text('Retry');
				$bulkSendProgressBar.removeClass('progress-bar-animated');
				return;
			}

			const data = response.data || {};
			bulkSendSent += Number(data.sent || 0);
			bulkSendFailed += Number(data.failed || 0);
			updateRows(data.updates);
			updateStats(data.stats);

			pendingBulkSendIds = pendingBulkSendIds.slice(batchLimit);
			const processedSoFar = bulkSendTotal - pendingBulkSendIds.length;
			let percentage = 0;
			if (bulkSendTotal > 0) {
				percentage = Math.round((processedSoFar / bulkSendTotal) * 100);
			}
			
			$bulkSendProgressBar.css('width', percentage + '%').attr('aria-valuenow', percentage).text(percentage + '%');
			$bulkSendProgressText.text(processedSoFar + ' / ' + bulkSendTotal + ' Processed');

			if (pendingBulkSendIds.length > 0) {
				let bulkWorkingMessage = 'Processed ' + processedSoFar + ' of ' + bulkSendTotal + ' records. ' + pendingBulkSendIds.length + ' remaining...';
				const skippedInvalidCount = getSkippedInvalidCount(data.errors);

				if (skippedInvalidCount > 0) {
					bulkWorkingMessage += ' Skipped invalid email' + (skippedInvalidCount > 1 ? 's' : '') + ', continuing batch...';
				}

				$bulkSendStatus.text(bulkWorkingMessage);
				window.setTimeout(processBulkSendBatch, Number(eccmAdmin.batchPauseMs || 250));
			} else {
				let msg = (eccmAdmin.strings.complete || 'Complete!') + ' Sent: ' + bulkSendSent + ', Failed: ' + bulkSendFailed + '.';
				if (bulkSendFailed > 0 && data.errors && data.errors.length) {
					msg += ' Errors: ' + data.errors.join(' | ');
				}
				$bulkSendStatus.removeClass('alert-info alert-success alert-danger').addClass(bulkSendFailed > 0 ? 'alert-danger' : 'alert-success').text(msg);
				$bulkSendConfirm.prop('disabled', false).text('Done');
				setTimeout(function() {
					$bulkSendProgressBar.removeClass('progress-bar-animated');
				}, 1000);
				selectedRecordIds.clear();
				syncVisibleRecordSelections();
				if (recordsDataTable) {
					recordsDataTable.ajax.reload(null, false);
				}
			}
		})
		.fail(function (xhr) {
			const message = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || eccmAdmin.strings.error;
			$bulkSendStatus.removeClass('alert-info alert-success').addClass('alert-danger').text(message);
			$bulkSendConfirm.prop('disabled', false).text('Retry');
			$bulkSendProgressBar.removeClass('progress-bar-animated');
		});
	}

	$bulkSendConfirm.on('click', function () {
		if ($bulkSendConfirm.text() === 'Done') {
			if (window.bootstrap && $bulkSendModal.length) {
				window.bootstrap.Modal.getOrCreateInstance($bulkSendModal.get(0)).hide();
			}
			return;
		}

		pendingBulkSendIds = Array.from(selectedRecordIds);
		if (!pendingBulkSendIds.length) {
			return;
		}

		const templateId = $bulkSendTemplate.val();
		if (!templateId) {
			$bulkSendStatus.removeClass('d-none alert-success alert-info').addClass('alert-danger').text(eccmAdmin.strings.pickTemplate || 'Please choose a template.');
			return;
		}

		bulkSendTotal = pendingBulkSendIds.length;
		bulkSendSent = 0;
		bulkSendFailed = 0;
		$bulkSendConfirm.prop('disabled', true).text(eccmAdmin.strings.processing || 'Processing...');
		$bulkSendStatus.removeClass('d-none alert-danger alert-success').addClass('alert-info').text(hasSelectedFiles($bulkSendAttachmentInput) ? (eccmAdmin.strings.uploading || 'Uploading...') : (eccmAdmin.strings.startingBulkBatch || 'Starting batch send for %d emails...').replace('%d', bulkSendTotal));
		
		$bulkSendProgressContainer.removeClass('d-none');
		$bulkSendProgressBar.addClass('progress-bar-animated').css('width', '0%').attr('aria-valuenow', 0).text('0%');
		$bulkSendProgressText.text('Preparing to send...');

		uploadAttachments($bulkSendAttachmentInput)
			.then(function (token) {
				currentBulkAttachmentToken = token || '';
				$bulkSendStatus.text((eccmAdmin.strings.startingBulkBatch || 'Starting batch send for %d emails...').replace('%d', bulkSendTotal));
				processBulkSendBatch();
			})
			.catch(function (message) {
				$bulkSendStatus.removeClass('alert-info alert-success').addClass('alert-danger').text(message || eccmAdmin.strings.attachmentError);
				$bulkSendConfirm.prop('disabled', false).text('Send Emails');
			});
	});

	$recordSave.on('click', function () {
		const payload = {
			action: 'eccm_save_campaign_record',
			nonce: eccmAdmin.nonce,
			record_id: $recordId.val(),
			name: $recordName.val(),
			email: $recordEmail.val(),
			company: $recordCompany.val(),
		};

		if (!payload.name || !payload.email) {
			$recordFormStatus.removeClass('d-none alert-success alert-info').addClass('alert-danger').text(eccmAdmin.strings.recordMissing);
			return;
		}

		$recordSave.prop('disabled', true).text(eccmAdmin.strings.recordSaving);
		$recordFormStatus.removeClass('d-none alert-danger alert-success').addClass('alert-info').text(eccmAdmin.strings.recordSaving);

		$.post(eccmAdmin.ajaxUrl, payload)
			.done(function (response) {
				if (!response || !response.success) {
					$recordFormStatus.removeClass('alert-success alert-info').addClass('alert-danger').text((response && response.data && response.data.message) || eccmAdmin.strings.recordSaveError);
					$recordSave.prop('disabled', false).text(payload.record_id ? eccmAdmin.strings.updateRecord : eccmAdmin.strings.saveRecord);
					return;
				}

				$recordFormStatus.removeClass('alert-danger alert-info').addClass('alert-success').text((response.data && response.data.message) || eccmAdmin.strings.recordSaved);
				window.setTimeout(function () {
					window.location.reload();
				}, 500);
			})
			.fail(function () {
				$recordFormStatus.removeClass('alert-success alert-info').addClass('alert-danger').text(eccmAdmin.strings.recordSaveError);
				$recordSave.prop('disabled', false).text(payload.record_id ? eccmAdmin.strings.updateRecord : eccmAdmin.strings.saveRecord);
			});
	});

	$singleSendConfirm.on('click', function () {
		const recordId = $singleSendRecordId.val();
		const templateId = $singleSendTemplate.val();

		if (!recordId || !templateId) {
			$singleSendStatus.removeClass('d-none alert-success alert-info').addClass('alert-danger').text(eccmAdmin.strings.singleMissing);
			return;
		}

		$singleSendConfirm.prop('disabled', true).text(eccmAdmin.strings.singleSending);
		$singleSendStatus
			.removeClass('d-none alert-danger alert-success')
			.addClass('alert-info')
			.text(hasSelectedFiles($singleSendAttachmentInput) ? eccmAdmin.strings.uploading : eccmAdmin.strings.singleSending);

		uploadAttachments($singleSendAttachmentInput)
			.then(function (token) {
				return $.post(eccmAdmin.ajaxUrl, {
					action: 'eccm_send_single_email',
					nonce: eccmAdmin.nonce,
					record_id: recordId,
					template_id: templateId,
					attachment_token: token || '',
				});
			})
			.then(function (response) {
				if (!response || !response.success) {
					const message = (response && response.data && response.data.message) || eccmAdmin.strings.singleError;
					throw new Error(message);
				}

				const data = response.data || {};
				if (data.update) {
					updateRows([data.update]);
				}
				updateStats(data.stats);
				$singleSendStatus.removeClass('alert-danger alert-info').addClass('alert-success').text(data.message || eccmAdmin.strings.singleSuccess);
				$singleSendConfirm.prop('disabled', false).text(eccmAdmin.strings.singleSendButton);

				window.setTimeout(function () {
					if (window.bootstrap && $singleSendModal.length) {
						window.bootstrap.Modal.getOrCreateInstance($singleSendModal.get(0)).hide();
					}
				}, 200);
			})
			.catch(function (error) {
				const message =
					(error && error.responseJSON && error.responseJSON.data && error.responseJSON.data.message) ||
					(error && error.message) ||
					(error && error.responseText) ||
					eccmAdmin.strings.singleError;
				$singleSendStatus.removeClass('alert-success alert-info').addClass('alert-danger').text(message);
				$singleSendConfirm.prop('disabled', false).text(eccmAdmin.strings.singleSendButton);
			});
	});

	$sendTemplate.on('change', updateTemplatePreview);
	$bulkSendTemplate.on('change', updateBulkTemplatePreview);
	$editorTemplateSubject.on('input change', updateEditorTemplatePreview);
	$editorTemplateName.on('input change', updateEditorTemplatePreview);
	$(document).on('input change', '#eccm_email_message', updateEditorTemplatePreview);
	$previewBody.on('load', function () {
		resizePreviewIframe($previewBody);
	});
	$bulkPreviewBody.on('load', function () {
		resizePreviewIframe($bulkPreviewBody);
	});
	$editorPreviewBody.on('load', function () {
		resizePreviewIframe($editorPreviewBody);
	});
	$previewModes.on('click', function () {
		setPreviewMode($(this).data('preview-mode'));
		resizePreviewIframe($previewBody);
	});
	$bulkPreviewModes.on('click', function () {
		setBulkPreviewMode($(this).data('preview-mode'));
		resizePreviewIframe($bulkPreviewBody);
	});
	$editorPreviewModes.on('click', function () {
		setEditorPreviewMode($(this).data('preview-mode'));
		resizePreviewIframe($editorPreviewBody);
	});
	$csvInput.on('change', updateCsvFileName);
	$singleSendAttachmentInput.on('change', updateAttachmentFileNames);
	$bulkSendAttachmentInput.on('change', updateAttachmentFileNames);
	$attachmentInput.on('change', updateAttachmentFileNames);
	updateSendAvailability();
	updateTemplatePreview();
	updateBulkTemplatePreview();
	updateEditorTemplatePreview();
	setPreviewMode(eccmAdmin.defaultPreviewMode || 'desktop');
	setBulkPreviewMode(eccmAdmin.defaultPreviewMode || 'desktop');
	setEditorPreviewMode(eccmAdmin.defaultPreviewMode || 'desktop');
	updateCsvFileName();
	updateAttachmentFileNames();
	syncVisibleRecordSelections();

	window.setTimeout(resizeTemplateEditor, 150);
	window.setTimeout(resizeTemplateEditor, 600);
	window.setTimeout(updateEditorTemplatePreview, 300);
	$(window).on('resize', resizeTemplateEditor);

	if (window.tinymce) {
		$(document).on('tinymce-editor-init', function (event, editor) {
			if (!editor || editor.id !== 'eccm_email_message') {
				return;
			}

			editor.on('input change keyup SetContent NodeChange Undo Redo', function () {
				updateEditorTemplatePreview();
			});

			window.setTimeout(updateEditorTemplatePreview, 150);
		});
	}
});
