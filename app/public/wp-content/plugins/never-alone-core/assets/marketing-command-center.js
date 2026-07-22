(function () {
	'use strict';

	function replaceAudienceOptions(projectSelect, audienceSelect) {
		var config = window.NeverAloneMarketingCommandCenter || {};
		var audiences = config.audiences || {};
		var project = projectSelect.value;
		var options = audiences[project] || {};
		var previousValue = audienceSelect.value;
		var hasPrevious = false;

		audienceSelect.innerHTML = '';

		Object.keys(options).forEach(function (value) {
			var option = document.createElement('option');
			option.value = value;
			option.textContent = options[value];

			if (value === previousValue) {
				option.selected = true;
				hasPrevious = true;
			}

			audienceSelect.appendChild(option);
		});

		if (!hasPrevious && audienceSelect.options.length) {
			audienceSelect.selectedIndex = 0;
		}
	}

	function setupMarketingCenter(root) {
		var projectSelect = root.querySelector('.na-marketing-project-select');
		var audienceSelect = root.querySelector('.na-marketing-audience-select');

		if (projectSelect && audienceSelect) {
			projectSelect.addEventListener('change', function () {
				replaceAudienceOptions(projectSelect, audienceSelect);
			});
		}

		root.querySelectorAll('[data-na-copy-target]').forEach(function (button) {
			button.addEventListener('click', function () {
				var target = root.querySelector(button.getAttribute('data-na-copy-target'));

				if (!target) {
					return;
				}

				var text = target.textContent || '';
				var finish = function () {
					var original = button.textContent;
					button.textContent = 'Copied';
					window.setTimeout(function () {
						button.textContent = original;
					}, 1400);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(finish).catch(function () {});
				} else {
					var textarea = document.createElement('textarea');
					textarea.value = text;
					textarea.setAttribute('readonly', 'readonly');
					textarea.style.position = 'fixed';
					textarea.style.opacity = '0';
					document.body.appendChild(textarea);
					textarea.select();
					try {
						document.execCommand('copy');
						finish();
					} catch (error) {}
					document.body.removeChild(textarea);
				}
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.na-marketing-command-center').forEach(setupMarketingCenter);
	});
})();
