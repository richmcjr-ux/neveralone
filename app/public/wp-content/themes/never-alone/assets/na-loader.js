(function () {
	'use strict';

	const loader = document.getElementById('na-page-loader');
	const root = document.documentElement;
	const body = document.body;

	if (!loader || !body) {
		return;
	}

	const copyNode = loader.querySelector('.na-page-loader__copy');
	const heavyPages = {
		'/dashboard/': 'Loading your command center...',
		'/lobbies/': 'Scanning active lobbies...',
		'/cross-platform-lobby-hub/': 'Building the cross-platform hub...',
		'/vr-lobby-hub/': 'Loading the VR lobby hub...',
		'/gear/': 'Loading the gear drop...',
		'/games/': 'Loading game intel...',
		'/match-profile/': 'Loading your match profile...',
		'/find-players/': 'Syncing player matches...',
		'/recommended-lobbies/': 'Finding recommended lobbies...',
		'/friends/': 'Syncing your squad network...'
	};
	let hideTimer = null;
	let maxTimer = null;

	function normalizePath(pathname) {
		let path = String(pathname || '/').split('?')[0].split('#')[0];

		if (!path.startsWith('/')) {
			path = '/' + path;
		}

		if (path.length > 1 && !path.endsWith('/')) {
			path += '/';
		}

		return path;
	}

	function heavyCopyForUrl(url) {
		const path = normalizePath(url.pathname);

		return heavyPages[path] || '';
	}

	function setCopy(copy) {
		if (copyNode && copy) {
			copyNode.textContent = copy;
		}
	}

	function showLoader(copy) {
		window.clearTimeout(hideTimer);
		window.clearTimeout(maxTimer);
		setCopy(copy || 'Preparing your squad hub...');
		loader.setAttribute('aria-hidden', 'false');
		body.setAttribute('aria-busy', 'true');
		body.classList.add('na-loader-enabled', 'na-is-loading');
		root.classList.add('na-is-loading');

		maxTimer = window.setTimeout(hideLoader, 8000);
	}

	function hideLoader() {
		window.clearTimeout(maxTimer);
		hideTimer = window.setTimeout(function () {
			body.classList.remove('na-is-loading');
			root.classList.remove('na-is-loading');
			body.removeAttribute('aria-busy');
			loader.setAttribute('aria-hidden', 'true');
		}, 80);
	}

	function shouldIgnoreLink(link, event) {
		if (!link || event.defaultPrevented) {
			return true;
		}

		const href = link.getAttribute('href');

		if (!href || href.charAt(0) === '#') {
			return true;
		}

		if (link.closest('#wpadminbar') || link.closest('.ab-top-menu') || link.closest('.na-page-loader')) {
			return true;
		}

		if (link.hasAttribute('download') || link.hasAttribute('data-no-loader')) {
			return true;
		}

		if (link.target && link.target !== '_self') {
			return true;
		}

		if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
			return true;
		}

		return /^(mailto:|tel:|sms:|javascript:)/i.test(href);
	}

	function isSamePageHash(url) {
		return url.origin === window.location.origin
			&& normalizePath(url.pathname) === normalizePath(window.location.pathname)
			&& url.hash;
	}

	function bindLinkTransitions() {
		document.addEventListener('click', function (event) {
			const link = event.target.closest('a');

			if (shouldIgnoreLink(link, event)) {
				return;
			}

			let url;

			try {
				url = new URL(link.href, window.location.href);
			} catch (error) {
				return;
			}

			if (url.origin !== window.location.origin || isSamePageHash(url)) {
				return;
			}

			const copy = heavyCopyForUrl(url);

			if (copy) {
				showLoader(copy);
			}
		}, true);
	}

	function isHeavyForm(form) {
		if (!form || form.hasAttribute('data-no-loader') || form.closest('#wpadminbar')) {
			return false;
		}

		return Boolean(
			form.matches('.vr-create-lobby-form, .na-create-lobby-form, .na-match-profile-form, .na-support-form, .na-lobby-invite-form')
			|| form.querySelector('[name="vr_join_lobby_action"]')
			|| form.querySelector('[name="na_match_profile_nonce"]')
			|| form.querySelector('[name="na_support_nonce"]')
			|| form.querySelector('[name="na_friend_action"]')
			|| form.querySelector('[name="na_squad_action"]')
			|| form.querySelector('[name="na_lobby_action"]')
			|| form.querySelector('[name="vr_lobby_id"]')
		);
	}

	function bindFormTransitions() {
		document.addEventListener('submit', function (event) {
			const form = event.target;

			if (!isHeavyForm(form)) {
				return;
			}

			showLoader('Sending your request...');

			if (event.submitter && event.submitter.tagName === 'BUTTON') {
				event.submitter.disabled = true;
			}
		}, true);
	}

	function boot() {
		bindLinkTransitions();
		bindFormTransitions();

		if (body.classList.contains('na-loader-enabled') && body.classList.contains('na-is-loading')) {
			showLoader(heavyCopyForUrl(window.location) || 'Preparing your squad hub...');
		}

		window.addEventListener('load', hideLoader);
		window.addEventListener('pageshow', hideLoader);
		window.setTimeout(hideLoader, 8000);

		if (document.readyState === 'complete') {
			hideLoader();
		}
	}

	boot();
}());
