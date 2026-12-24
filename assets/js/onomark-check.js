/**
 * ONOMARK Trademark Check — front-end form behaviour.
 *
 * Submits the [onomark_check] form to admin-ajax and renders the verdict
 * summary returned by the ONOMARK API. All API-supplied strings are inserted
 * with textContent, never as HTML.
 */
(function () {
	'use strict';

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (typeof text === 'string') {
			node.textContent = text;
		}
		return node;
	}

	function renderResult(container, data) {
		container.textContent = '';

		var banner = el('div', 'onomark-tc-verdict onomark-tc-verdict--' + data.verdict_class, data.verdict_label);
		container.appendChild(banner);

		if (data.explanation) {
			container.appendChild(el('p', 'onomark-tc-explanation', data.explanation));
		}

		if (data.matches && data.matches.length) {
			var list = el('ul', 'onomark-tc-matches');
			data.matches.forEach(function (match) {
				var item = el('li', 'onomark-tc-match');
				var title = el('strong', '', match.name || '');
				item.appendChild(title);

				var bits = [];
				if (match.owner) {
					bits.push(match.owner);
				}
				if (match.country) {
					bits.push(match.country);
				}
				if (match.classes) {
					bits.push('Class ' + match.classes);
				}
				if (match.status) {
					bits.push(match.status);
				}
				if (match.similarity !== null && typeof match.similarity !== 'undefined') {
					bits.push(match.similarity + '% similar');
				}
				if (bits.length) {
					item.appendChild(el('span', 'onomark-tc-match-meta', ' — ' + bits.join(' · ')));
				}
				list.appendChild(item);
			});
			container.appendChild(list);

			if (data.total_matches > data.matches.length) {
				container.appendChild(
					el('p', 'onomark-tc-more', 'Showing ' + data.matches.length + ' of ' + data.total_matches + ' matches. A full written report is available at onomark.com.')
				);
			}
		}

		if (typeof data.credits_charged === 'number') {
			container.appendChild(
				el('p', 'onomark-tc-credits', 'Credits used: ' + data.credits_charged + (typeof data.balance_after === 'number' ? ' · Balance: ' + data.balance_after : ''))
			);
		}

		container.hidden = false;
	}

	function renderError(container, message) {
		container.textContent = '';
		container.appendChild(el('div', 'onomark-tc-verdict onomark-tc-verdict--error', message));
		container.hidden = false;
	}

	function initForm(form) {
		var nameInput = form.querySelector('.onomark-tc-name');
		var marketSelect = form.querySelector('.onomark-tc-market');
		var button = form.querySelector('.onomark-tc-submit');
		var result = form.querySelector('.onomark-tc-result');
		if (!nameInput || !button || !result) {
			return;
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();

			var name = nameInput.value.trim();
			if (name.length < 2) {
				renderError(result, window.onomarkTc.i18n.tooShort);
				return;
			}

			button.disabled = true;
			result.textContent = '';
			result.appendChild(el('p', 'onomark-tc-working', window.onomarkTc.i18n.working));
			result.hidden = false;

			var body = new window.FormData();
			body.append('action', 'onomark_tc_check');
			body.append('nonce', window.onomarkTc.nonce);
			body.append('name', name);
			body.append('countries', marketSelect ? marketSelect.value : 'US,CA');

			window
				.fetch(window.onomarkTc.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (response) {
					return response.json();
				})
				.then(function (payload) {
					if (payload && payload.success) {
						renderResult(result, payload.data);
					} else {
						var message = (payload && payload.data && payload.data.message) || window.onomarkTc.i18n.failed;
						renderError(result, message);
					}
				})
				.catch(function () {
					renderError(result, window.onomarkTc.i18n.failed);
				})
				.then(function () {
					button.disabled = false;
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.onomark-tc-form').forEach(initForm);
	});
})();
