const NA_CACHE_NAME = 'never-alone-static-v1';
const NA_STATIC_EXTENSIONS = ['.css', '.js', '.png', '.jpg', '.jpeg', '.webp', '.svg', '.woff', '.woff2', '.ttf', '.otf'];
const NA_STATIC_DESTINATIONS = ['style', 'script', 'image', 'font'];

self.addEventListener('install', (event) => {
	self.skipWaiting();
});

self.addEventListener('activate', (event) => {
	event.waitUntil(
		caches.keys().then((keys) => Promise.all(
			keys.filter((key) => key !== NA_CACHE_NAME).map((key) => caches.delete(key))
		)).then(() => self.clients.claim())
	);
});

self.addEventListener('fetch', (event) => {
	const request = event.request;

	if (request.method !== 'GET') {
		event.respondWith(fetch(request));
		return;
	}

	const url = new URL(request.url);

	if (
		url.origin !== self.location.origin ||
		request.mode === 'navigate' ||
		url.search ||
		url.pathname.includes('/wp-admin/') ||
		url.pathname.includes('/wp-login.php') ||
		url.pathname.includes('/wp-json/')
	) {
		event.respondWith(fetch(request));
		return;
	}

	const shouldCache = NA_STATIC_DESTINATIONS.includes(request.destination) && NA_STATIC_EXTENSIONS.some((extension) => url.pathname.endsWith(extension));

	if (!shouldCache) {
		event.respondWith(fetch(request));
		return;
	}

	event.respondWith(
		caches.open(NA_CACHE_NAME).then((cache) => (
			cache.match(request).then((cachedResponse) => {
				const fetchPromise = fetch(request).then((networkResponse) => {
					if (networkResponse && networkResponse.ok) {
						cache.put(request, networkResponse.clone());
					}

					return networkResponse;
				});

				return cachedResponse || fetchPromise;
			})
		))
	);
});
