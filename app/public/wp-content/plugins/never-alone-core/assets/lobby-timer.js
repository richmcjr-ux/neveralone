(function () {
	'use strict';

	function pad(value) {
		return String(value).padStart(2, '0');
	}

	function formatRemaining(seconds) {
		var safeSeconds = Math.max(0, parseInt(seconds, 10) || 0);
		var minutes = Math.floor(safeSeconds / 60);
		var remainingSeconds = safeSeconds % 60;

		return pad(minutes) + ':' + pad(remainingSeconds) + ' remaining';
	}

	function expireTimer(timer) {
		var timeNode = timer.querySelector('.na-raid-timer__time');
		var labelNode = timer.querySelector('.na-raid-timer__label');
		var container = timer.closest('.na-lobby-card, .vr-single-lobby, .na-single-lobby-page, .na-mobile-app-card');
		var joinButtons;

		timer.classList.remove('na-raid-timer--active', 'na-raid-timer--low');
		timer.classList.add('na-raid-timer--expired');
		timer.removeAttribute('data-raid-ends-at');

		if (labelNode) {
			labelNode.textContent = 'Raid';
		}

		if (timeNode) {
			timeNode.textContent = 'Raid expired';
		}

		if (container) {
			container.classList.add('na-lobby-card--raid-expired');
			joinButtons = container.querySelectorAll('[data-join-lobby], .vr-single-lobby__join-form button[type="submit"]');
			joinButtons.forEach(function (button) {
				button.disabled = true;
				button.setAttribute('aria-disabled', 'true');
				button.textContent = 'Raid ended';
			});
		}
	}

	function tick() {
		var now = Math.floor(Date.now() / 1000);

		document.querySelectorAll('.na-raid-timer[data-raid-ends-at]').forEach(function (timer) {
			var endsAt = parseInt(timer.getAttribute('data-raid-ends-at'), 10) || 0;
			var remaining = endsAt - now;
			var timeNode = timer.querySelector('.na-raid-timer__time');

			if (!endsAt || remaining <= 0) {
				expireTimer(timer);
				return;
			}

			timer.classList.toggle('na-raid-timer--low', remaining <= 300);

			if (timeNode) {
				timeNode.textContent = formatRemaining(remaining);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', tick);
	} else {
		tick();
	}

	window.setInterval(tick, 1000);
}());
