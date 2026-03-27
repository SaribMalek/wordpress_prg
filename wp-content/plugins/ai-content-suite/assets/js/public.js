(function () {
	'use strict';

	if (!window.aicsPublic || !aicsPublic.enabled) {
		return;
	}

	var toggle = document.getElementById('aics-chatbot-toggle');
	var panel = document.getElementById('aics-chatbot-panel');
	var form = document.getElementById('aics-chatbot-form');
	var input = document.getElementById('aics-chatbot-input');
	var messages = document.getElementById('aics-chatbot-messages');
	var leadForm = document.getElementById('aics-chatbot-lead');
	var lead = {};
	var history = [];

	function appendMessage(role, text) {
		var item = document.createElement('div');
		item.className = 'aics-chatbot-message ' + (role === 'user' ? 'aics-chatbot-message-user' : 'aics-chatbot-message-bot');
		item.innerHTML = text;
		messages.appendChild(item);
		messages.scrollTop = messages.scrollHeight;
	}

	if (toggle && panel) {
		toggle.addEventListener('click', function () {
			panel.hidden = !panel.hidden;
		});
	}

	if (leadForm) {
		leadForm.addEventListener('submit', function (event) {
			event.preventDefault();
			var emailInput = document.getElementById('aics-chatbot-email');
			if (!emailInput || !emailInput.value) {
				return;
			}

			var formData = new FormData();
			formData.append('action', 'aics_capture_lead');
			formData.append('nonce', aicsPublic.leadNonce);
			formData.append('email', emailInput.value);
			formData.append('page', window.location.href);

			fetch(aicsPublic.ajaxUrl, {
				method: 'POST',
				body: formData
			}).then(function () {
				lead.email = emailInput.value;
				emailInput.value = '';
				appendMessage('bot', 'Thanks, we saved your email.');
			});
		});
	}

	if (form && input) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var question = input.value.trim();
			if (!question) {
				return;
			}

			appendMessage('user', question);
			history.push({ role: 'user', content: question });
			input.value = '';

			var loading = document.createElement('div');
			loading.className = 'aics-chatbot-message aics-chatbot-message-bot';
			loading.textContent = aicsPublic.sendingLabel;
			messages.appendChild(loading);
			messages.scrollTop = messages.scrollHeight;

			var formData = new FormData();
			formData.append('action', 'aics_chat');
			formData.append('nonce', aicsPublic.chatNonce);
			formData.append('message', question);
			formData.append('history', JSON.stringify(history));
			formData.append('lead', JSON.stringify(lead));

			fetch(aicsPublic.ajaxUrl, {
				method: 'POST',
				body: formData
			}).then(function (response) {
				return response.json();
			}).then(function (response) {
				loading.remove();

				if (!response.success) {
					appendMessage('bot', aicsPublic.errorLabel);
					return;
				}

				history.push({ role: 'assistant', content: response.data.message });
				appendMessage('bot', response.data.message);
			}).catch(function () {
				loading.remove();
				appendMessage('bot', aicsPublic.errorLabel);
			});
		});
	}
}());
