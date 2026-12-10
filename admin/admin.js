(() => {
	'use strict';

	const root = document.querySelector('.qcw_admin');
	const form = root?.querySelector('.qcw_admin_form');
	if (!form) {
		return;
	}

	const field = (name) => form.elements[`qcw_settings[${name}]`];
	const value = (name) => {
		const input = field(name);
		if (!input) {
			return '';
		}
		// Radio groups and hidden+checkbox pairs come back as a list.
		if (input instanceof RadioNodeList) {
			const items = Array.from(input);
			const box = items.find((item) => item.type === 'checkbox');
			return box ? (box.checked ? '1' : '0') : input.value;
		}
		return input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value;
	};

	/* Tabs ---------------------------------------------------------------- */
	const tabs = Array.from(root.querySelectorAll('.qcw_tabs [role="tab"]'));
	const storageKey = 'qcw_settings_tab';

	function selectTab(name, focus) {
		// The live preview is irrelevant on the Clicks report, so give it the full width.
		root.classList.toggle('qcw_on_stats', name === 'stats');
		tabs.forEach((tab) => {
			const active = tab.dataset.tab === name;
			tab.setAttribute('aria-selected', String(active));
			tab.tabIndex = active ? 0 : -1;
			document.getElementById(tab.getAttribute('aria-controls'))?.classList.toggle('qcw_active', active);
			if (active && focus) {
				tab.focus();
			}
		});
		try {
			window.sessionStorage.setItem(storageKey, name);
		} catch {
			// Storage can be unavailable; the first tab is a fine default.
		}
	}

	if (tabs.length) {
		root.classList.add('qcw_js');
		root.querySelector('.qcw_tabs').hidden = false;

		let initial = tabs[0].dataset.tab;
		try {
			const saved = window.sessionStorage.getItem(storageKey);
			initial = tabs.some((tab) => tab.dataset.tab === saved) ? saved : initial;
		} catch {
			// Ignore.
		}
		// Links such as the dashboard's "Full report" open a tab by hash.
		const hashTab = window.location.hash.slice(1);
		if (tabs.some((tab) => tab.dataset.tab === hashTab)) {
			initial = hashTab;
		}
		// Settings errors point at channels, so show that tab after a failed save.
		if (document.querySelector('[id^="setting-error-qcw_invalid_"]')) {
			initial = 'channels';
		}
		selectTab(initial, false);

		tabs.forEach((tab, index) => {
			tab.addEventListener('click', () => selectTab(tab.dataset.tab, false));
			tab.addEventListener('keydown', (event) => {
				const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
				if (step) {
					event.preventDefault();
					selectTab(tabs[(index + step + tabs.length) % tabs.length].dataset.tab, true);
				}
			});
		});
	}

	/* Conditional fields ------------------------------------------------- */
	const conditional = Array.from(root.querySelectorAll('[data-qcw-show]'));

	function updateConditional() {
		conditional.forEach((element) => {
			const [name, allowed] = element.dataset.qcwShow.split(':');
			element.hidden = !allowed.split(',').includes(value(name));
		});
	}

	/* Channel cards ------------------------------------------------------ */
	const cards = Array.from(root.querySelectorAll('.qcw_channel_card'));

	function readChannels() {
		return cards.map((card, index) => {
			const toggle = card.querySelector('.qcw_switch input[type="checkbox"]');
			const label = card.querySelector('.qcw_label');
			const order = parseInt(card.querySelector('.qcw_order')?.value, 10);
			card.classList.toggle('qcw_is_on', toggle.checked);
			return {
				key: card.dataset.channel,
				enabled: toggle.checked,
				label: label.value.trim() || card.dataset.name,
				order: order >= 1 && order <= 99 ? order : index + 1,
				index,
			};
		});
	}

	/* Live preview ------------------------------------------------------- */
	const preview = root.querySelector('[data-preview]');

	function contrastColor(hex) {
		const [r, g, b] = [1, 3, 5].map((start) => {
			const channel = parseInt(hex.slice(start, start + 2), 16) / 255;
			return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
		});
		return r * 0.2126 + g * 0.7152 + b * 0.0722 > 0.179 ? '#000000' : '#ffffff';
	}

	function setVariant(prefix, active, options) {
		options.forEach((option) => preview.classList.toggle(prefix + option, option === active));
	}

	function clampPx(raw, max, fallback) {
		const number = parseInt(raw, 10);
		return Number.isFinite(number) ? Math.min(Math.max(number, 0), max) : fallback;
	}

	let lastAnimation = value('animation');

	function updatePreview() {
		const channels = readChannels();
		if (!preview) {
			return;
		}

		const brand = value('color') || '#134e61';
		const iconColor = value('icon_color_mode') === 'custom' ? value('icon_color') : contrastColor(brand);
		preview.style.setProperty('--qcw_brand', brand);
		preview.style.setProperty('--qcw_contrast', iconColor);
		preview.style.setProperty('--qcw_offset_x', `${clampPx(value('offset_x'), 200, 20)}px`);
		preview.style.setProperty('--qcw_offset_y', `${clampPx(value('offset_y'), 300, 20)}px`);
		root.querySelector('.qcw_color_value').textContent = brand;

		setVariant('qcw_', value('position'), ['left', 'right']);
		setVariant('qcw_', value('size'), ['small', 'medium', 'large']);
		setVariant('qcw_shape_', value('shape'), ['circle', 'rounded', 'square']);
		setVariant('qcw_channels_', value('channel_style'), ['light', 'brand', 'real']);
		preview.classList.toggle('qcw_flat', value('shadow') !== '1');

		const animation = value('animation');
		setVariant('qcw_anim_', animation, ['none', 'pulse', 'bounce']);
		if (animation !== lastAnimation) {
			// Replay the effect so the admin can see it.
			preview.classList.remove('qcw_animate');
			void preview.offsetWidth;
			preview.classList.toggle('qcw_animate', animation !== 'none');
			lastAnimation = animation;
		}

		const icon = value('launcher_icon');
		preview.querySelectorAll('.qcw_preview_icon').forEach((element) => {
			element.hidden = element.dataset.icon !== icon;
		});

		const text = value('launcher_label').trim();
		const textElement = preview.querySelector('.qcw_launcher_text');
		textElement.textContent = text;
		textElement.hidden = text === '';
		preview.classList.toggle('qcw_has_label', text !== '');

		const greeting = value('greeting').trim();
		const greetingElement = preview.querySelector('.qcw_greeting');
		greetingElement.textContent = greeting;
		greetingElement.hidden = greeting === '';
		preview.querySelector('.qcw_badge').hidden = value('schedule') !== 'badge';

		const menu = preview.querySelector('.qcw_menu');
		channels
			.sort((a, b) => a.order - b.order || a.index - b.index)
			.forEach((channel) => {
				const item = menu.querySelector(`[data-channel="${channel.key}"]`);
				item.hidden = !channel.enabled;
				item.querySelector('.qcw_tooltip').textContent = channel.label;
				menu.appendChild(item);
			});
		root.querySelector('.qcw_preview_empty').hidden = channels.some((channel) => channel.enabled);
	}

	preview?.querySelector('.qcw_launcher').addEventListener('click', () => {
		preview.classList.toggle('qcw_expanded');
		preview.classList.remove('qcw_animate');
	});

	/* Unsaved changes ---------------------------------------------------- */
	const dirtyNote = root.querySelector('.qcw_dirty');
	const initialState = new URLSearchParams(new FormData(form)).toString();
	let dirty = false;

	function updateDirty() {
		dirty = new URLSearchParams(new FormData(form)).toString() !== initialState;
		dirtyNote.hidden = !dirty;
	}

	window.addEventListener('beforeunload', (event) => {
		if (dirty) {
			event.preventDefault();
		}
	});
	form.addEventListener('submit', () => {
		dirty = false;
	});

	function refresh() {
		updateConditional();
		updatePreview();
		updateDirty();
	}

	form.addEventListener('input', refresh);
	form.addEventListener('change', refresh);
	updateConditional();
	updatePreview();
})();
