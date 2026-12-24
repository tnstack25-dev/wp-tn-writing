(() => {
	const form = document.querySelector('#tnw-settings-form');
	const navigation = form.querySelector('.tnw-settings-nav');
	const links = [...navigation.querySelectorAll('a')];
	const providers = form.querySelector('.tnw-settings-providers');
	const buttons = [...providers.querySelectorAll('button')];
	const panels = buttons.map((button) => document.getElementById(button.getAttribute('aria-controls')));
	const defaultProvider = form.elements.namedItem('tnw_settings[provider]');
	const reset = document.getElementById('tnw-settings-defaults');
	const resetStatus = document.getElementById('tnw-settings-reset-status');
	const feedback = document.getElementById('tnw-api-feedback');
	const apiForms = document.querySelectorAll('#tnw-test-form, form[id^="tnw-key-form-"]');
	let pending = false;

	function showMessage(message, error = false) {
		feedback.hidden = false;
		feedback.className = error ? 'notice notice-error inline' : 'notice notice-success inline';
		feedback.textContent = message;
	}

	function updateKeyState(panel, saved) {
		const status = panel.querySelector('.tnw-status');
		const input = panel.querySelector('input[name="api_key"]');
		status.textContent = saved ? 'Đã lưu khóa' : 'Chưa lưu khóa';
		status.classList.toggle('tnw-status--done', saved);
		status.classList.toggle('tnw-status--queued', !saved);
		input.value = '';
		input.placeholder = saved ? '••••••••••••••••' : '';
		panel.querySelector('[value="remove"]').hidden = !saved;
		panel.querySelector('[value="save"]').firstChild.textContent = saved ? 'Thay khóa' : 'Lưu khóa';
		panel.querySelector('[form="tnw-test-form"]').disabled = !saved;
	}

	async function handleApi(event) {
		event.preventDefault();
		const button = event.submitter;
		if (pending || !button) return;
		const panel = button.closest('.tnw-provider');
		const input = panel.querySelector('input[name="api_key"]');
		const model = panel.querySelector('input.code');
		if (button.name === 'provider' && (input.value || model.value !== model.defaultValue)) {
			showMessage('Hãy lưu khóa và model vừa sửa trước khi kiểm tra kết nối.', true);
			return;
		}
		const body = new FormData(event.currentTarget);
		body.set(button.name, button.value);
		if (button.value === 'remove') body.delete('api_key');
		pending = true;
		input.readOnly = true;
		defaultProvider.disabled = true;
		reset.disabled = true;
		form.querySelector('.tnw-settings-footer .button-primary').disabled = true;
		providers.querySelectorAll('button').forEach((item) => { item.disabled = true; });
		panel.querySelector('.tnw-provider-actions').inert = true;
		feedback.hidden = false;
		feedback.className = 'description';
		feedback.textContent = 'Đang xử lý…';
		try {
			const response = await fetch(window.ajaxurl, { method: 'POST', body });
			const result = await response.json();
			if (!result.data?.message) throw new Error();
			if (result.success && button.name === 'key_mode') {
				updateKeyState(panel, button.value === 'save');
			}
			showMessage(result.data.message, !result.success);
		} catch {
			showMessage('Chưa xác nhận được kết quả. Kiểm tra kết nối và phiên đăng nhập.', true);
		} finally {
			pending = false;
			input.readOnly = false;
			defaultProvider.disabled = false;
			reset.disabled = false;
			form.querySelector('.tnw-settings-footer .button-primary').disabled = false;
			providers.querySelectorAll('button').forEach((item) => { item.disabled = false; });
			panel.querySelector('.tnw-provider-actions').inert = false;
		}
	}

	apiForms.forEach((apiForm) => apiForm.addEventListener('submit', handleApi));
	form.addEventListener('submit', (event) => {
		const unsaved = panels.find((panel) => panel.querySelector('input[name="api_key"]').value);
		if (pending || unsaved) event.preventDefault();
		if (unsaved && !pending) {
			selectProvider(unsaved.id);
			showMessage('Hãy lưu khóa API vừa nhập trước khi lưu cấu hình.', true);
			unsaved.querySelector('input[name="api_key"]').focus();
		}
	});

	function selectProvider(panelId) {
		buttons.forEach((button, index) => {
			const active = panels[index].id === panelId;
			button.setAttribute('aria-pressed', String(active));
			panels[index].hidden = !active;
		});
	}

	function updateNavigation() {
		const active = links.find((link) => link.hash === window.location.hash) || links[0];
		links.forEach((link) => link.removeAttribute('aria-current'));
		active.setAttribute('aria-current', 'location');
	}

	buttons.forEach((button) => {
		button.addEventListener('click', () => selectProvider(button.getAttribute('aria-controls')));
	});
	defaultProvider.addEventListener('change', () => selectProvider('tnw-provider-' + defaultProvider.value));
	selectProvider('tnw-provider-' + providers.dataset.active);
	providers.hidden = false;

	// Reveal the first invalid model before the browser tries to focus it.
	let firstInvalid = false;
	form.addEventListener('invalid', (event) => {
		if (firstInvalid) {
			return;
		}
		firstInvalid = true;
		window.setTimeout(() => { firstInvalid = false; }, 0);
		const panel = event.target.closest('.tnw-provider');
		if (panel) {
			selectProvider(panel.id);
		}
	}, true);

	reset.addEventListener('click', () => {
		const { models, ...defaults } = JSON.parse(reset.dataset.defaults);
		Object.entries(defaults).forEach(([name, value]) => {
			const field = form.elements.namedItem(`tnw_settings[${name}]`);
			if (field.type === 'checkbox') {
				field.checked = Boolean(value);
			} else {
				field.value = value;
			}
		});
		Object.entries(models).forEach(([id, model]) => {
			form.elements.namedItem(`tnw_settings[models][${id}]`).value = model;
		});
		selectProvider('tnw-provider-' + defaults.provider);
		resetStatus.textContent = resetStatus.dataset.message;
	});
	reset.hidden = false;
	window.addEventListener('hashchange', updateNavigation);
	updateNavigation();
})();
