(function () {
	'use strict';

	function formatBytes(bytes) {
		if (!bytes) {
			return '0 MB';
		}

		return Math.round((bytes / (1024 * 1024)) * 10) / 10 + ' MB';
	}

	function updateForm(form) {
		var typeSelect = form.querySelector('[data-na-clip-submission-type]');
		var urlField = form.querySelector('[data-na-clip-url-field]');
		var uploadField = form.querySelector('[data-na-clip-upload-field]');
		var selectedType = typeSelect ? typeSelect.value : 'url';

		if (urlField) {
			urlField.hidden = selectedType !== 'url';
		}

		if (uploadField) {
			uploadField.hidden = selectedType !== 'upload';
		}
	}

	function bindForm(form) {
		var typeSelect = form.querySelector('[data-na-clip-submission-type]');
		var fileInput = form.querySelector('[data-na-clip-file]');
		var fileName = form.querySelector('[data-na-clip-file-name]');

		if (typeSelect) {
			typeSelect.addEventListener('change', function () {
				updateForm(form);
			});
		}

		if (fileInput && fileName) {
			fileInput.addEventListener('change', function () {
				var file = fileInput.files && fileInput.files[0];
				var maxBytes = Number(fileInput.getAttribute('data-na-clip-max-bytes') || 0);

				if (!file) {
					return;
				}

				if (maxBytes && file.size > maxBytes) {
					fileName.textContent = 'File is too large. Max ' + formatBytes(maxBytes) + '.';
					fileInput.value = '';
					return;
				}

				fileName.textContent = file.name + ' · ' + formatBytes(file.size);
			});
		}

		updateForm(form);
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.na-submit-clip-form').forEach(bindForm);
	});
})();
