(() => {
	'use strict';

	const widget = document.getElementById('qcw_widget');
	if (!widget) {
		return;
	}

	const launcher = widget.querySelector('.qcw_launcher');
	const menu = widget.querySelector('.qcw_menu');
	const badge = widget.querySelector('.qcw_badge');
	const dialog = document.getElementById('qcw_dialog');
	const mobile = window.matchMedia('(max-width: 767px)');
	const { device, schedule, start, end, timezone } = widget.dataset;
	const offset = /^([+-])(\d{2}):(\d{2})$/.exec(timezone);
	let formatter;
	let clockTimer;

	if (schedule !== 'off' && !offset) {
		try {
			formatter = new Intl.DateTimeFormat('en-GB', {
				timeZone: timezone,
				hour: '2-digit',
				minute: '2-digit',
				hourCycle: 'h23',
				numberingSystem: 'latn',
			});
		} catch {
			// If the browser cannot resolve a zone, use the offline state.
		}
	}

	function qcw_set_menu(open) {
		launcher.setAttribute('aria-expanded', String(open));
		launcher.setAttribute('aria-label', open ? launcher.dataset.closeLabel : launcher.dataset.openLabel);
		menu.setAttribute('aria-hidden', String(!open));
		menu.toggleAttribute('inert', !open);
		widget.classList.toggle('qcw_expanded', open);
		if (open) {
			widget.classList.remove('qcw_animate');
		}
	}

	function qcw_is_open() {
		const now = new Date();
		let time;
		if (start === end) {
			return true;
		}

		if (offset) {
			const minutes = (Number(offset[2]) * 60 + Number(offset[3])) * (offset[1] === '-' ? -1 : 1);
			time = new Date(now.getTime() + minutes * 60000).toISOString().slice(11, 16);
		} else if (formatter) {
			time = formatter.format(now);
		} else {
			return false;
		}

		return start < end ? time >= start && time < end : time >= start || time < end;
	}

	function qcw_update_visibility() {
		const correctDevice = device === 'both' || (device === 'mobile' ? mobile.matches : !mobile.matches);
		const online = schedule === 'off' || qcw_is_open();
		widget.hidden = !correctDevice || (schedule === 'hide' && !online);

		if (widget.hidden) {
			qcw_set_menu(false);
		}
		if (badge) {
			badge.hidden = false;
			badge.classList.toggle('qcw_online', online);
			badge.textContent = online ? badge.dataset.online : badge.dataset.offline;
		}
	}

	function qcw_sync_clock() {
		window.clearTimeout(clockTimer);
		qcw_update_visibility();
		if (!document.hidden && schedule !== 'off') {
			clockTimer = window.setTimeout(qcw_sync_clock, 60000 - Date.now() % 60000 + 50);
		}
	}

	launcher.addEventListener('click', () => {
		qcw_set_menu(launcher.getAttribute('aria-expanded') !== 'true');
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && !event.defaultPrevented && !dialog?.open && launcher.getAttribute('aria-expanded') === 'true') {
			event.preventDefault();
			qcw_set_menu(false);
			launcher.focus();
		}
	});

	document.addEventListener('click', (event) => {
		if (!widget.contains(event.target) && !dialog?.open && launcher.getAttribute('aria-expanded') === 'true') {
			if (menu.contains(document.activeElement)) {
				launcher.focus();
			}
			qcw_set_menu(false);
		}
	});

	mobile.addEventListener('change', qcw_update_visibility);
	document.addEventListener('visibilitychange', qcw_sync_clock);
	window.addEventListener('pageshow', qcw_sync_clock);
	qcw_sync_clock();

	if (!dialog) {
		return;
	}

	const form = dialog.querySelector('.qcw_form');
	const trigger = widget.querySelector('.qcw_form_trigger');
	const status = dialog.querySelector('.qcw_status');
	const sendButton = dialog.querySelector('.qcw_submit');
	let sending = false;

	trigger.addEventListener('click', () => {
		if (!dialog.open) {
			dialog.showModal();
		}
	});

	dialog.querySelector('.qcw_dismiss').addEventListener('click', () => dialog.close());

	dialog.addEventListener('close', () => {
		if (!widget.hidden) {
			const focusTarget = launcher.getAttribute('aria-expanded') === 'true' ? trigger : launcher;
			focusTarget.focus();
		}
	});

	async function qcw_request(body) {
		const response = await fetch(form.action, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			body,
		});
		const result = await response.json();
		if (!response.ok || !result?.success) {
			throw new Error(result?.data?.message || form.dataset.error);
		}

		return result.data;
	}

	form.addEventListener('submit', async (event) => {
		event.preventDefault();
		if (sending) {
			return;
		}

		sending = true;
		sendButton.setAttribute('aria-disabled', 'true');
		status.textContent = form.dataset.sending;
		status.classList.remove('qcw_error');

		try {
			const body = new URLSearchParams(new FormData(form));
			const token = await qcw_request(new URLSearchParams({ action: 'qcw_nonce' }));
			if (!token?.nonce) {
				throw new Error(form.dataset.error);
			}

			body.set('action', 'qcw_send');
			body.set('qcw_nonce', token.nonce);
			const result = await qcw_request(body);

			form.reset();
			status.textContent = result.message;
		} catch (error) {
			status.textContent = error.constructor === Error ? error.message : form.dataset.error;
			status.classList.add('qcw_error');
		} finally {
			sending = false;
			sendButton.removeAttribute('aria-disabled');
		}
	});
})();
