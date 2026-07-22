(function () {
	'use strict';

	function escapeHtml(value) {
		return String(value || '').replace(/[&<>"']/g, function (character) {
			return {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;'
			}[character];
		});
	}

	function isNearBottom(element) {
		return element.scrollHeight - element.scrollTop - element.clientHeight < 80;
	}

	function setError(chat, message) {
		var error = chat.querySelector('.na-chat-error');

		if (!error) {
			return;
		}

		if (!message) {
			error.hidden = true;
			error.textContent = '';
			return;
		}

		error.hidden = false;
		error.textContent = message;
	}

	function renderAvatar(message) {
		var name = message.sender_name || 'Player';
		var avatarUrl = message.sender_avatar_url || '';
		var initials = message.sender_initials || name.slice(0, 2).toUpperCase();

		if (avatarUrl) {
			return '<img class="na-chat-message-avatar-img" src="' + escapeHtml(avatarUrl) + '" alt="' + escapeHtml(name) + '" loading="lazy">';
		}

		if (message.sender_avatar_html) {
			return message.sender_avatar_html;
		}

		return '<span class="na-chat-message-avatar-initials">' + escapeHtml(initials) + '</span>';
	}

	function renderMessage(chat, message) {
		var currentUserId = parseInt(chat.getAttribute('data-current-user-id') || '0', 10);
		var item = document.createElement('div');
		var ownClass = currentUserId && parseInt(message.sender_id || 0, 10) === currentUserId ? ' is-own' : '';
		var deleteButton = message.can_delete ? '<button class="na-chat-delete" type="button" data-message-id="' + escapeHtml(message.id) + '">Delete</button>' : '';

		item.className = 'na-chat-message' + ownClass;
		item.setAttribute('data-message-id', message.id);
		item.innerHTML = [
			'<div class="na-chat-message-avatar">' + renderAvatar(message) + '</div>',
			'<div class="na-chat-message-content">',
				'<div class="na-chat-message-meta">',
					'<span class="na-chat-message-name">' + escapeHtml(message.sender_name) + '</span>',
					'<span class="na-chat-message-time">' + escapeHtml(message.created_at_display) + '</span>',
					deleteButton,
				'</div>',
				'<div class="na-chat-message-body">' + escapeHtml(message.message) + '</div>',
			'</div>'
		].join('');

		return item;
	}

	function initChat(chat) {
		var lobbyId = chat.getAttribute('data-lobby-id');
		var restUrl = (chat.getAttribute('data-rest-url') || '').replace(/\/?$/, '/');
		var nonce = chat.getAttribute('data-rest-nonce') || '';
		var messages = chat.querySelector('.na-chat-messages');
		var form = chat.querySelector('.na-chat-form');
		var input = chat.querySelector('.na-chat-input');
		var sendButton = chat.querySelector('.na-chat-send');
		var latestId = 0;
		var sending = false;

		if (!lobbyId || !restUrl || !messages || !form || !input) {
			return;
		}

		function endpoint(path) {
			return restUrl + 'never-alone/v1/' + path;
		}

		function request(path, options) {
			options = options || {};
			options.headers = options.headers || {};
			options.headers['X-WP-Nonce'] = nonce;
			return fetch(endpoint(path), options).then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok) {
						throw new Error(data && data.message ? data.message : 'Chat request failed.');
					}
					return data;
				});
			});
		}

		function appendMessages(items) {
			var shouldScroll = isNearBottom(messages);
			var empty = messages.querySelector('.na-chat-empty');

			if (items.length && empty) {
				empty.remove();
			}

			items.forEach(function (message) {
				if (messages.querySelector('[data-message-id="' + message.id + '"]')) {
					return;
				}

				messages.appendChild(renderMessage(chat, message));
				latestId = Math.max(latestId, parseInt(message.id || 0, 10));
			});

			if (shouldScroll || items.length === 1) {
				messages.scrollTop = messages.scrollHeight;
			}
		}

		function fetchMessages() {
			var path = 'lobbies/' + encodeURIComponent(lobbyId) + '/chat?limit=30';

			if (latestId) {
				path += '&after_id=' + encodeURIComponent(latestId);
			}

			return request(path).then(function (data) {
				appendMessages(Array.isArray(data) ? data : []);
				setError(chat, '');
			}).catch(function (error) {
				setError(chat, error.message);
			});
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();

			var text = input.value.trim();

			if (!text || sending) {
				return;
			}

			sending = true;
			if (sendButton) {
				sendButton.disabled = true;
			}

			request('lobbies/' + encodeURIComponent(lobbyId) + '/chat', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({ message: text })
			}).then(function (message) {
				input.value = '';
				appendMessages([message]);
				setError(chat, '');
			}).catch(function (error) {
				setError(chat, error.message);
			}).finally(function () {
				sending = false;
				if (sendButton) {
					sendButton.disabled = false;
				}
			});
		});

		messages.addEventListener('click', function (event) {
			var button = event.target.closest('.na-chat-delete');

			if (!button) {
				return;
			}

			request('chat/' + encodeURIComponent(button.getAttribute('data-message-id')) + '/delete', {
				method: 'POST'
			}).then(function () {
				var message = button.closest('.na-chat-message');
				if (message) {
					message.remove();
				}
			}).catch(function (error) {
				setError(chat, error.message);
			});
		});

		fetchMessages();
		window.setInterval(fetchMessages, 5000);
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.na-chat').forEach(initChat);
	});
}());
