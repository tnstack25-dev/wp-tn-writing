(function () {
	'use strict';

	const workspace = document.querySelector('[data-tnw-workspace]');
	if (!workspace) {
		return;
	}

	const preview = workspace.querySelector('[data-tnw-preview]');
	const queue = workspace.querySelector('[data-tnw-queue]');
	const feedback = workspace.querySelector('[data-tnw-feedback]');
	const defaultError = workspace.dataset.error;
	const workers = new Map();
	let readRequest;
	let timer;
	let busy = false;
	let pollFailures = 0;
	let selection = {
		id: Number(preview.dataset.id),
		version: preview.dataset.version,
		poll: preview.dataset.poll === '1',
		start: preview.dataset.start === '1',
		delay: Number(preview.dataset.delay),
		workerTimeout: Number(preview.dataset.workerTimeout)
	};

	function showFeedback(message, error = false) {
		feedback.textContent = message;
		feedback.hidden = !message;
		feedback.classList.toggle('tnw-feedback--error', error);
	}

	async function request(body, signal, timeout = 12000) {
		const controller = new AbortController();
		const abort = () => controller.abort();
		const deadline = window.setTimeout(abort, timeout);
		if (signal?.aborted) {
			abort();
		}
		signal?.addEventListener('abort', abort, { once: true });

		try {
			const response = await fetch(workspace.dataset.ajaxUrl, {
				method: 'POST',
				body,
				signal: controller.signal,
				credentials: 'same-origin'
			});
			const result = await response.json().catch(() => null);
			if (!response.ok || !result?.success) {
				const error = new Error(result?.data?.message || defaultError);
				error.status = response.status;
				throw error;
			}
			return result.data;
		} catch (error) {
			if (controller.signal.aborted && !signal?.aborted) {
				const timeoutError = new Error(workspace.dataset.timeoutError);
				timeoutError.timedOut = true;
				throw timeoutError;
			}
			throw error;
		} finally {
			window.clearTimeout(deadline);
			signal?.removeEventListener('abort', abort);
		}
	}

	function statusRequest(action, id, version = '') {
		return new URLSearchParams({
			action,
			job_id: String(id),
			_ajax_nonce: workspace.dataset.nonce,
			paged: workspace.dataset.page,
			version
		});
	}

	function render(data) {
		selection = {
			id: data.id,
			version: data.version,
			poll: data.poll,
			start: data.start,
			delay: data.delay,
			workerTimeout: data.workerTimeout
		};
		if (typeof data.outline === 'string') {
			preview.innerHTML = data.outline;
			const status = preview.querySelector('.tnw-status');
			showFeedback(data.message || status?.textContent.trim() || '');
		}
		if (typeof data.queue === 'string') {
			const table = queue.querySelector('.tnw-table-wrap');
			const previousScroll = table?.scrollLeft || 0;
			const checked = new Set(Array.from(queue.querySelectorAll('[name="jobs[]"]:checked'), item => item.value));
			const scheduledTime = queue.querySelector('[name="new_time"]')?.value;
			queue.innerHTML = data.queue;
			for (const item of queue.querySelectorAll('[name="jobs[]"]')) {
				item.checked = checked.has(item.value);
			}
			const dateField = queue.querySelector('[name="new_time"]');
			if (dateField && scheduledTime) dateField.value = scheduledTime;
			const updatedTable = queue.querySelector('.tnw-table-wrap');
			if (updatedTable) {
				updatedTable.scrollLeft = previousScroll;
			}
		}
	}

	function rememberSelection() {
		const url = new URL(window.location.href);
		url.searchParams.set('tnw_job', selection.id);
		url.searchParams.delete('tnw_notice');
		window.history.replaceState(null, '', url);
	}

	function revealOutline() {
		const heading = preview.querySelector('h2');
		if (heading) {
			heading.tabIndex = -1;
			heading.focus({ preventScroll: true });
		}
		if (preview.getBoundingClientRect().top > window.innerHeight - 120) {
			preview.scrollIntoView({ block: 'start' });
		}
	}

	function startRequestedJob() {
		if (!selection.start) {
			return;
		}
		const { id, version } = selection;
		let worker = workers.get(id);
		if (worker?.pending) {
			return;
		}
		if (!worker || worker.version !== version) {
			worker = { version, pending: false, fallbackAt: 0, dispatched: false };
			workers.set(id, worker);
		}
		if (worker.fallbackAt > Date.now()) {
			return;
		}

		const dispatch = !worker.dispatched;
		worker.pending = true;
		worker.dispatched = true;
		const body = statusRequest('tnw_run_requested', id);
		body.set('mode', dispatch ? 'dispatch' : 'work');
		request(body, undefined, dispatch ? 8000 : selection.workerTimeout)
			.then((response) => {
				worker.fallbackAt = Date.now() + (dispatch && !response?.dispatched ? 0 : 12000);
			})
			.catch(() => {
				worker.fallbackAt = Date.now() + (dispatch ? 0 : 12000);
			})
			.finally(() => {
				worker.pending = false;
				if (selection.id === id && selection.poll && !busy && !readRequest) {
					schedulePoll(800);
				}
			});
	}

	function schedulePoll(delay = selection.delay || 2000) {
		window.clearTimeout(timer);
		if (selection.poll && !document.hidden && !busy) {
			timer = window.setTimeout(refresh, delay);
		}
	}

	async function refresh() {
		if (busy || readRequest || document.hidden || !selection.poll) {
			return;
		}
		const controller = new AbortController();
		readRequest = controller;
		try {
			const data = await request(statusRequest('tnw_workspace_status', selection.id, selection.version), controller.signal);
			if (!controller.signal.aborted) {
				if (pollFailures && !data.outline) {
					showFeedback('');
				}
				pollFailures = 0;
				render(data);
				startRequestedJob();
			}
		} catch (error) {
			if (!controller.signal.aborted) {
				pollFailures++;
				if ([400, 401, 403, 404].includes(error.status)) {
					selection.poll = false;
				}
				if (!selection.poll || pollFailures >= 2) {
					showFeedback(error.message, true);
				}
			}
		} finally {
			if (readRequest === controller) {
				readRequest = null;
				schedulePoll(pollFailures ? 10000 : selection.delay);
			}
		}
	}

	async function runAction(body, onSuccess) {
		if (busy) {
			return;
		}
		busy = true;
		window.clearTimeout(timer);
		if (readRequest) {
			readRequest.abort();
			readRequest = null;
		}
		showFeedback(workspace.dataset.loading);
		try {
			render(await request(body));
			pollFailures = 0;
			rememberSelection();
			onSuccess();
			startRequestedJob();
		} catch (error) {
			const uncertainSubmission = error.timedOut && body.get('action') !== 'tnw_workspace_status';
			showFeedback(uncertainSubmission ? workspace.dataset.submissionTimeout : error.message, true);
		} finally {
			busy = false;
			schedulePoll();
		}
	}

	workspace.addEventListener('submit', (event) => {
		const form = event.target;
		if (!form.matches('[data-tnw-form]')) {
			return;
		}
		event.preventDefault();
		if (busy) {
			return;
		}
		const button = event.submitter || form.querySelector('button[type="submit"]');
		const body = new FormData(form);
		if (button?.name) {
			body.set(button.name, button.value);
		}
		body.set('paged', workspace.dataset.page);
		if (button) {
			button.disabled = true;
		}
		runAction(body, () => {
			if (body.get('action') === 'tnw_enqueue') {
				form.reset();
			}
			revealOutline();
		}).finally(() => {
			if (button) {
				button.disabled = false;
			}
		});
	});

	workspace.addEventListener('click', (event) => {
		const link = event.target.closest('a[data-tnw-job]');
		if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}
		event.preventDefault();
		runAction(statusRequest('tnw_workspace_status', link.dataset.tnwJob), revealOutline);
	});

	document.addEventListener('visibilitychange', () => {
		if (!document.hidden) {
			schedulePoll(0);
		}
	});

	startRequestedJob();
	schedulePoll();
})();

(() => {
	const keywords = document.querySelector('#tnw-keywords');
	if (!keywords) return;
	const form = keywords.form;
	const preview = form.querySelector('#tnw-calendar-preview');
	const confirm = form.querySelector('#tnw-confirm-calendar');
	const date = form.elements.start_date;
	const time = form.elements.write_time;
	const modes = form.parentElement.querySelector('.tnw-mode-switch');
	const nonce = form.elements._wpnonce;
	const outlineNonce = nonce.value;
	let scheduled = false;
	modes.hidden = false;
	function setMode(schedule) {
		scheduled = schedule;
		form.toggleAttribute('data-tnw-form', !schedule);
		form.elements.namedItem('action').value = schedule ? 'tnw_batch' : 'tnw_enqueue';
		nonce.value = schedule ? form.dataset.batchNonce : outlineNonce;
		keywords.name = schedule ? 'keywords' : 'keyword';
		keywords.rows = schedule ? 4 : 1;
		if (schedule) keywords.removeAttribute('maxlength');
		else keywords.maxLength = 200;
		form.querySelector('#tnw-keyword-label').textContent = schedule ? 'Từ khóa · mỗi dòng một bài' : 'Từ khóa chính';
		form.querySelector('[data-schedule-fields]').hidden = !schedule;
		form.querySelectorAll('[data-outline-only]').forEach(el => {
			el.hidden = schedule;
			(el.matches('button') ? el : el.querySelector('button')).disabled = schedule;
		});
		for (const field of [date, time]) {
			field.disabled = !schedule;
			field.required = schedule;
		}
		confirm.hidden = !schedule;
		modes.querySelectorAll('button').forEach(button => {
			button.setAttribute('aria-pressed', String((button.dataset.compose === 'schedule') === schedule));
		});
		render();
	}
	modes.addEventListener('click', event => {
		const button = event.target.closest('[data-compose]');
		if (button) setMode(button.dataset.compose === 'schedule');
	});
	const labels = ['Lên', 'Xuống', 'Bỏ dòng'];
	const lines = () => keywords.value.split(/\r?\n/).map(line => line.trim()).filter(Boolean);

	function render() {
		const rows = lines();
		keywords.setCustomValidity(!scheduled && (rows.length > 1 || keywords.value.length > 200)
			? 'Nhập một từ khóa tối đa 200 ký tự, hoặc chọn Hẹn lịch viết cho danh sách.' : '');
		const day = new Date(date.value + 'T00:00:00Z');
		const ready = scheduled && rows.length > 0 && Number.isFinite(day.getTime()) && time.value !== '';
		confirm.disabled = !ready;
		preview.hidden = !ready;
		const body = preview.querySelector('tbody');
		body.replaceChildren();
		if (!ready) return;
		rows.forEach((keyword, index) => {
			const row = body.insertRow();
			row.insertCell().textContent = day.toLocaleDateString('vi-VN', { timeZone: 'UTC' }) + ' ' + time.value;
			row.insertCell().textContent = keyword;
			const actions = row.insertCell();
			labels.forEach((label, action) => {
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'button button-small';
				button.textContent = label;
				button.setAttribute('aria-label', label + ' · ' + keyword);
				button.disabled = (action === 0 && index === 0) || (action === 1 && index === rows.length - 1);
				button.onclick = () => {
					if (action === 2) rows.splice(index, 1);
					else {
						const target = index + (action === 0 ? -1 : 1);
						[rows[index], rows[target]] = [rows[target], rows[index]];
					}
					keywords.value = rows.join('\n');
					render();
				};
				actions.append(button, ' ');
			});
			day.setUTCDate(day.getUTCDate() + 1);
		});
	}
	form.addEventListener('input', render);
	form.addEventListener('submit', event => {
		if (!scheduled) return;
		if (confirm.disabled) event.preventDefault();
		else confirm.disabled = true;
	});
	form.addEventListener('reset', () => window.setTimeout(() => setMode(scheduled), 0));
	window.addEventListener('pageshow', render);
	render();
})();

document.querySelectorAll('[data-tnw-hint]').forEach(button => {
	button.addEventListener('click', () => {
		const brief = document.getElementById('tnw-brief');
		if (!brief.value.includes(button.dataset.tnwHint)) {
			brief.value = [brief.value.trim(), button.dataset.tnwHint].filter(Boolean).join('\n');
		}
		brief.focus();
	});
});
