(function () {
	'use strict';

	function getChipText(chip) {
		return (chip.textContent || '').toLowerCase();
	}

	function filterGameSelector(input) {
		var panel = input.closest('.na-match-field-card, .na-game-selector');
		var query = (input.value || '').trim().toLowerCase();

		if (!panel) {
			return;
		}

		panel.querySelectorAll('.na-game-selector-chip').forEach(function (chip) {
			var checkbox = chip.querySelector('input[type="checkbox"]');
			var isSelected = checkbox && checkbox.checked;
			var matches = !query || getChipText(chip).indexOf(query) !== -1;

			chip.hidden = !(matches || isSelected);
		});
	}

	document.addEventListener('input', function (event) {
		if (!event.target || !event.target.matches('.na-game-selector-search')) {
			return;
		}

		filterGameSelector(event.target);
	});

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.na-game-selector-search').forEach(filterGameSelector);
	});
}());
