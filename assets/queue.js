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
			queue.innerHTML = data.queue;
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
