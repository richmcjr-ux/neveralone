(function () {
	'use strict';

	const storageKey = 'na_dashboard_active_tab';

	function normalizeKey(key) {
		return String(key || '').toLowerCase().replace(/[^a-z0-9_-]/g, '');
	}

	function getStoredTab() {
		try {
			return window.localStorage ? normalizeKey(window.localStorage.getItem(storageKey) || '') : '';
		} catch (error) {
			return '';
		}
	}

	function setStoredTab(key) {
		key = normalizeKey(key);

		try {
			if (window.localStorage) {
				window.localStorage.setItem(storageKey, key);
			}
		} catch (error) {
			// Tabs still work when localStorage is disabled.
		}
	}

	function getQueryTab() {
		try {
			return normalizeKey(new URL(window.location.href).searchParams.get('na_dash_tab') || '');
		} catch (error) {
			return '';
		}
	}

	function updateUrlTab(key) {
		key = normalizeKey(key);

		if (!window.history || !window.history.replaceState) {
			return;
		}

		try {
			const url = new URL(window.location.href);
			url.searchParams.set('na_dash_tab', key);
			window.history.replaceState({}, '', url.toString());
		} catch (error) {
			// Query updates are progressive enhancement only.
		}
	}

	function getTabs(root) {
		return Array.prototype.slice.call(root.querySelectorAll('[data-na-dashboard-tab]'));
	}

	function getPanels(root) {
		return Array.prototype.slice.call(root.querySelectorAll('[data-na-dashboard-panel]'));
	}

	function hasTab(root, key) {
		key = normalizeKey(key);

		return !!root.querySelector('[data-na-dashboard-tab="' + key + '"]');
	}

	function setActiveTab(root, key, options) {
		key = normalizeKey(key);

		const shouldUpdateUrl = !options || options.updateUrl !== false;
		const tabs = getTabs(root);
		const panels = getPanels(root);

		if (!hasTab(root, key)) {
			key = root.getAttribute('data-default-tab') || (tabs[0] ? tabs[0].getAttribute('data-na-dashboard-tab') : '');
		}

		tabs.forEach(function (tab) {
			const isActive = tab.getAttribute('data-na-dashboard-tab') === key;
			tab.classList.toggle('is-active', isActive);
			tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
			tab.setAttribute('tabindex', isActive ? '0' : '-1');
		});

		panels.forEach(function (panel) {
			const isActive = panel.getAttribute('data-na-dashboard-panel') === key;
			panel.classList.toggle('is-active', isActive);
			panel.hidden = !isActive;
		});

		if (key) {
			setStoredTab(key);
			if (shouldUpdateUrl) {
				updateUrlTab(key);
			}
		}
	}

	function moveFocus(root, currentTab, direction) {
		const tabs = getTabs(root);
		const index = tabs.indexOf(currentTab);
		if (index < 0) {
			return;
		}

		let nextIndex = index + direction;
		if (nextIndex < 0) {
			nextIndex = tabs.length - 1;
		} else if (nextIndex >= tabs.length) {
			nextIndex = 0;
		}

		tabs[nextIndex].focus();
		setActiveTab(root, tabs[nextIndex].getAttribute('data-na-dashboard-tab'));
	}

	function initDashboardTabs(root) {
		const queryTab = getQueryTab();
		const storedTab = getStoredTab();
		const defaultTab = root.getAttribute('data-default-tab') || '';
		const initialTab = queryTab && hasTab(root, queryTab) ? queryTab : (storedTab && hasTab(root, storedTab) ? storedTab : defaultTab);

		setActiveTab(root, initialTab, { updateUrl: !!queryTab });

		getTabs(root).forEach(function (tab) {
			tab.addEventListener('click', function () {
				setActiveTab(root, tab.getAttribute('data-na-dashboard-tab'));
			});

			tab.addEventListener('keydown', function (event) {
				if (event.key === 'ArrowRight') {
					event.preventDefault();
					moveFocus(root, tab, 1);
				} else if (event.key === 'ArrowLeft') {
					event.preventDefault();
					moveFocus(root, tab, -1);
				} else if (event.key === 'Home') {
					event.preventDefault();
					const tabs = getTabs(root);
					if (tabs[0]) {
						tabs[0].focus();
						setActiveTab(root, tabs[0].getAttribute('data-na-dashboard-tab'));
					}
				} else if (event.key === 'End') {
					event.preventDefault();
					const tabs = getTabs(root);
					const last = tabs[tabs.length - 1];
					if (last) {
						last.focus();
						setActiveTab(root, last.getAttribute('data-na-dashboard-tab'));
					}
				} else if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					setActiveTab(root, tab.getAttribute('data-na-dashboard-tab'));
				}
			});
		});
	}

	function init() {
		document.querySelectorAll('[data-na-dashboard-tabs]').forEach(initDashboardTabs);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
