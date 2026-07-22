(function () {
	'use strict';

	var settings = window.naVoiceIntro || {};
	var maxDuration = parseInt(settings.maxDuration || 30, 10);
	var maxBytes = parseInt(settings.maxBytes || 5242880, 10);
	var messages = settings.messages || {};

	function getMessage(key, fallback) {
		return messages[key] || fallback;
	}

	function chooseMimeType() {
		var candidates = [
			'audio/webm;codecs=opus',
			'audio/webm',
			'audio/ogg;codecs=opus',
			'audio/ogg',
			'audio/mp4'
		];

		if (!window.MediaRecorder || !MediaRecorder.isTypeSupported) {
			return '';
		}

		for (var i = 0; i < candidates.length; i += 1) {
			if (MediaRecorder.isTypeSupported(candidates[i])) {
				return candidates[i];
			}
		}

		return '';
	}

	function getFileExtension(mimeType) {
		if (mimeType.indexOf('ogg') !== -1) {
			return 'ogg';
		}

		if (mimeType.indexOf('mp4') !== -1) {
			return 'm4a';
		}

		return 'webm';
	}

	function setNotice(root, message, state) {
		var notice = root.querySelector('[data-na-voice-notice]');

		if (!notice) {
			return;
		}

		notice.textContent = message;
		notice.dataset.state = state || '';
	}

	function formatTime(seconds) {
		var safeSeconds = Math.max(0, parseInt(seconds, 10) || 0);
		var minutes = Math.floor(safeSeconds / 60);
		var remaining = safeSeconds % 60;
		var paddedRemaining = remaining < 10 ? '0' + remaining : String(remaining);

		return minutes + ':' + paddedRemaining;
	}

	function renderCurrentPlayer(root, url) {
		var current = root.querySelector('[data-na-voice-current]');

		if (!current) {
			return;
		}

		current.innerHTML = '';
		current.hidden = !url;

		if (!url) {
			return;
		}

		var player = document.createElement('div');
		player.className = 'na-voice-intro-player na-voice-intro-player--match-profile';

		var label = document.createElement('span');
		label.textContent = 'Voice Intro';

		var audio = document.createElement('audio');
		audio.controls = true;
		audio.preload = 'none';
		audio.src = url;

		player.appendChild(label);
		player.appendChild(audio);
		current.appendChild(player);
	}

	function stopStream(stream) {
		if (!stream) {
			return;
		}

		stream.getTracks().forEach(function (track) {
			track.stop();
		});
	}

	function initRecorder(root) {
		var startButton = root.querySelector('[data-na-voice-start]');
		var stopButton = root.querySelector('[data-na-voice-stop]');
		var saveButton = root.querySelector('[data-na-voice-save]');
		var deleteButton = root.querySelector('[data-na-voice-delete]');
		var timer = root.querySelector('[data-na-voice-timer]');
		var preview = root.querySelector('[data-na-voice-preview]');
		var previewAudio = root.querySelector('[data-na-voice-preview-audio]');
		var urlInput = root.querySelector('[data-na-voice-url]');
		var recorder = null;
		var stream = null;
		var chunks = [];
		var startedAt = 0;
		var timerId = null;
		var autoStopId = null;
		var recordingBlob = null;
		var recordingUrl = '';
		var mimeType = chooseMimeType();

		if (!startButton || !stopButton || !saveButton || !settings.ajaxUrl || !settings.nonce) {
			return;
		}

		if (!window.MediaRecorder || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !mimeType) {
			startButton.disabled = true;
			stopButton.disabled = true;
			saveButton.disabled = true;
			setNotice(root, getMessage('unsupported', 'Recording is not supported in this browser. You can paste a voice intro URL instead.'), 'warning');
			return;
		}

		setNotice(root, getMessage('ready', 'Ready to record up to 30 seconds.'), 'ready');

		function resetPreview() {
			if (recordingUrl) {
				URL.revokeObjectURL(recordingUrl);
			}

			recordingBlob = null;
			recordingUrl = '';
			saveButton.disabled = true;

			if (previewAudio) {
				previewAudio.removeAttribute('src');
			}

			if (preview) {
				preview.hidden = true;
			}
		}

		function updateTimer() {
			var elapsed = Math.min(maxDuration, Math.floor((Date.now() - startedAt) / 1000));

			if (timer) {
				timer.textContent = formatTime(elapsed);
			}
		}

		function finishRecording() {
			window.clearInterval(timerId);
			window.clearTimeout(autoStopId);
			stopButton.disabled = true;
			startButton.disabled = false;
			stopStream(stream);
			stream = null;
			updateTimer();
		}

		startButton.addEventListener('click', function () {
			resetPreview();
			chunks = [];
			startButton.disabled = true;
			stopButton.disabled = false;
			setNotice(root, getMessage('recording', 'Recording...'), 'recording');

			navigator.mediaDevices.getUserMedia({ audio: true }).then(function (mediaStream) {
				stream = mediaStream;
				recorder = new MediaRecorder(stream, { mimeType: mimeType });

				recorder.addEventListener('dataavailable', function (event) {
					if (event.data && event.data.size) {
						chunks.push(event.data);
					}
				});

				recorder.addEventListener('stop', function () {
					finishRecording();
					recordingBlob = new Blob(chunks, { type: mimeType });

					if (recordingBlob.size > maxBytes) {
						recordingBlob = null;
						setNotice(root, 'Voice intro must be 5MB or smaller.', 'error');
						return;
					}

					recordingUrl = URL.createObjectURL(recordingBlob);

					if (previewAudio) {
						previewAudio.src = recordingUrl;
					}

					if (preview) {
						preview.hidden = false;
					}

					saveButton.disabled = false;
					setNotice(root, getMessage('stopped', 'Preview your recording, then save it.'), 'ready');
				});

				startedAt = Date.now();
				if (timer) {
					timer.textContent = '0:00';
				}

				recorder.start();
				timerId = window.setInterval(updateTimer, 250);
				autoStopId = window.setTimeout(function () {
					if (recorder && recorder.state === 'recording') {
						recorder.stop();
					}
				}, maxDuration * 1000);
			}).catch(function () {
				startButton.disabled = false;
				stopButton.disabled = true;
				setNotice(root, 'Microphone permission was not granted. You can paste a voice intro URL instead.', 'error');
			});
		});

		stopButton.addEventListener('click', function () {
			if (recorder && recorder.state === 'recording') {
				recorder.stop();
			}
		});

		saveButton.addEventListener('click', function () {
			if (!recordingBlob) {
				return;
			}

			var formData = new FormData();
			var extension = getFileExtension(mimeType);

			formData.append('action', 'na_save_voice_intro');
			formData.append('nonce', settings.nonce);
			formData.append('voice_intro', recordingBlob, 'voice-intro.' + extension);

			saveButton.disabled = true;
			setNotice(root, getMessage('saving', 'Saving voice intro...'), 'saving');

			window.fetch(settings.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			}).then(function (response) {
				return response.json();
			}).then(function (payload) {
				if (!payload || !payload.success || !payload.data || !payload.data.voice_intro_url) {
					throw new Error(payload && payload.data && payload.data.message ? payload.data.message : getMessage('error', 'Voice intro could not be saved. Please try again.'));
				}

				if (urlInput) {
					urlInput.value = payload.data.voice_intro_url;
				}

				renderCurrentPlayer(root, payload.data.voice_intro_url);
				if (deleteButton) {
					deleteButton.disabled = false;
					deleteButton.hidden = false;
				}

				resetPreview();
				setNotice(root, payload.data.message || getMessage('saved', 'Voice intro saved.'), 'success');
			}).catch(function (error) {
				saveButton.disabled = false;
				setNotice(root, error.message || getMessage('error', 'Voice intro could not be saved. Please try again.'), 'error');
			});
		});

		if (deleteButton) {
			deleteButton.addEventListener('click', function () {
				var formData = new FormData();

				formData.append('action', 'na_delete_voice_intro');
				formData.append('nonce', settings.nonce);
				deleteButton.disabled = true;

				window.fetch(settings.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData
				}).then(function (response) {
					return response.json();
				}).then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error(payload && payload.data && payload.data.message ? payload.data.message : 'Voice intro could not be removed.');
					}

					if (urlInput) {
						urlInput.value = '';
					}

					renderCurrentPlayer(root, '');
					resetPreview();
					deleteButton.disabled = false;
					deleteButton.hidden = true;
					setNotice(root, payload.data && payload.data.message ? payload.data.message : getMessage('deleted', 'Voice intro removed.'), 'success');
				}).catch(function (error) {
					setNotice(root, error.message || 'Voice intro could not be removed.', 'error');
					deleteButton.disabled = false;
				});
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-na-voice-recorder]').forEach(initRecorder);
	});
}());
