(function () {
	'use strict';

	function fallbackCopy(text) {
		var textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', 'readonly');
		textarea.style.position = 'fixed';
		textarea.style.left = '-9999px';
		document.body.appendChild(textarea);
		textarea.select();

		try {
			document.execCommand('copy');
		} finally {
			document.body.removeChild(textarea);
		}
	}

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text);
		}

		fallbackCopy(text);
		return Promise.resolve();
	}

	function setFeedback(button, message) {
		var wrapper = button.closest('.na-social-share');
		var feedback = wrapper ? wrapper.querySelector('.na-social-share-feedback') : null;
		var original = button.getAttribute('data-original-text') || button.textContent;

		button.setAttribute('data-original-text', original);
		button.textContent = message;

		if (feedback) {
			feedback.hidden = false;
			feedback.textContent = message;
		}

		window.setTimeout(function () {
			button.textContent = original;
			if (feedback) {
				feedback.hidden = true;
				feedback.textContent = '';
			}
		}, 1800);
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('.na-copy-lobby-link, .na-copy-discord-message');

		if (!button) {
			return;
		}

		var text = button.getAttribute('data-copy-text') || '';

		if (!text) {
			return;
		}

		copyText(text).then(function () {
			setFeedback(button, 'Copied!');
		}).catch(function () {
			setFeedback(button, 'Copy failed');
		});
	});
}());
