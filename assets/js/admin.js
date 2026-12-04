(function () {
	'use strict';

	var POLL_MS = 1500;
	var MAX_WAIT_MS = 15 * 60 * 1000;
	var POPUP_WIDTH = 460;
	var POPUP_HEIGHT = 720;

	document.querySelectorAll('[data-sonia-confirm]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			if (!window.confirm(form.getAttribute('data-sonia-confirm'))) {
				event.preventDefault();
			}
		});
	});

	var root = document.querySelector('[data-sonia-connect]');
	if (!root) {
		return;
	}

	var form = root.querySelector('.sonia-wc__connect-form');
	var button = root.querySelector('[data-sonia-connect-button]');
	var live = root.querySelector('[data-sonia-connect-status]');
	var data = root.dataset;
	var popup = null;
	var timer = null;
	var deadline = 0;
	var inFlight = false;
	var finished = false;

	function popupFeatures() {
		var left = Math.round(window.screenX + Math.max(0, (window.outerWidth - POPUP_WIDTH) / 2));
		var top = Math.round(window.screenY + Math.max(0, (window.outerHeight - POPUP_HEIGHT) / 2));

		return 'width=' + POPUP_WIDTH + ',height=' + POPUP_HEIGHT + ',left=' + left + ',top=' + top + ',resizable=yes,scrollbars=yes';
	}

	function setWaiting(waiting) {
		root.classList.toggle('is-waiting', waiting);
		live.textContent = waiting ? data.waitingText : '';
	}

	function stopPolling() {
		if (timer) {
			window.clearInterval(timer);
			timer = null;
		}
	}

	function finish() {
		if (finished) {
			return;
		}
		finished = true;
		stopPolling();
		window.removeEventListener('message', onMessage);
		root.classList.remove('is-waiting');
		root.classList.add('is-connected');
		button.disabled = true;
		live.textContent = data.connectedText;
		window.setTimeout(function () {
			window.location.reload();
		}, 900);
	}

	function giveUp() {
		stopPolling();
		setWaiting(false);
	}

	function checkStatus(isLastCheck) {
		if (inFlight || finished) {
			return;
		}
		inFlight = true;

		var body = new URLSearchParams();
		body.append('action', data.statusAction);
		body.append('nonce', data.statusNonce);

		window.fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (response) {
				return response.ok ? response.json() : null;
			})
			.then(function (result) {
				inFlight = false;
				if (result && result.success && result.data && result.data.connected) {
					finish();
				} else if (isLastCheck) {
					giveUp();
				}
			})
			.catch(function () {
				inFlight = false;
				if (isLastCheck) {
					giveUp();
				}
			});
	}

	function tick() {
		if (Date.now() > deadline) {
			giveUp();
			return;
		}
		if (popup && popup.closed) {
			stopPolling();
			checkStatus(true);
			return;
		}
		checkStatus(false);
	}

	function onMessage(event) {
		if (!data.appOrigin || event.origin !== data.appOrigin) {
			return;
		}
		var message = event.data;
		if (message && message.source === 'sonia' && message.type === 'woocommerce.connected') {
			checkStatus(false);
		}
	}

	form.addEventListener('submit', function (event) {
		if (popup && !popup.closed) {
			event.preventDefault();
			popup.focus();
			return;
		}

		popup = window.open(data.popupUrl, 'sonia-connect', popupFeatures());
		if (!popup) {
			event.preventDefault();
			window.location.href = data.popupUrl;
			return;
		}

		event.preventDefault();
		setWaiting(true);
		deadline = Date.now() + MAX_WAIT_MS;
		stopPolling();
		timer = window.setInterval(tick, POLL_MS);
		window.addEventListener('message', onMessage);
	});
})();
