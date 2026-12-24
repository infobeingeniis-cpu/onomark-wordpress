/**
 * ONOMARK Trademark Check — settings page behaviour.
 * Connection test and the admin "Try a check" tool.
 */
(function ($) {
	'use strict';

	function renderInto($container, data) {
		$container.empty();

		var $banner = $('<div/>', {
			'class': 'onomark-tc-verdict onomark-tc-verdict--' + data.verdict_class,
			text: data.verdict_label,
		});
		$container.append($banner);

		if (data.explanation) {
			$container.append($('<p/>', { 'class': 'onomark-tc-explanation', text: data.explanation }));
		}

		if (data.matches && data.matches.length) {
			var $list = $('<ul/>', { 'class': 'onomark-tc-matches' });
			$.each(data.matches, function (index, match) {
				var bits = [];
				if (match.owner) { bits.push(match.owner); }
				if (match.country) { bits.push(match.country); }
				if (match.classes) { bits.push('Class ' + match.classes); }
				if (match.status) { bits.push(match.status); }
				if (match.similarity !== null && typeof match.similarity !== 'undefined') {
					bits.push(match.similarity + '% similar');
				}
				var $item = $('<li/>', { 'class': 'onomark-tc-match' });
				$item.append($('<strong/>', { text: match.name || '' }));
				if (bits.length) {
					$item.append($('<span/>', { 'class': 'onomark-tc-match-meta', text: ' — ' + bits.join(' · ') }));
				}
				$list.append($item);
			});
			$container.append($list);
		}

		if (typeof data.credits_charged === 'number') {
			$container.append(
				$('<p/>', {
					'class': 'onomark-tc-credits',
					text:
						'Credits used: ' +
						data.credits_charged +
						(typeof data.balance_after === 'number' ? ' · Balance: ' + data.balance_after : ''),
				})
			);
		}

		$container.prop('hidden', false);
	}

	function renderError($container, message) {
		$container.empty().append($('<div/>', { 'class': 'onomark-tc-verdict onomark-tc-verdict--error', text: message })).prop('hidden', false);
	}

	$(function () {
		$('#onomark-tc-test').on('click', function () {
			var $button = $(this);
			var $result = $('#onomark-tc-test-result');
			$button.prop('disabled', true);
			$result.text(window.onomarkTcAdmin.i18n.working);

			$.post(window.onomarkTcAdmin.ajaxUrl, {
				action: 'onomark_tc_test_connection',
				nonce: window.onomarkTcAdmin.nonce,
			})
				.done(function (payload) {
					if (payload && payload.success) {
						$result.text(payload.data.message);
					} else {
						$result.text((payload && payload.data && payload.data.message) || 'Error');
					}
				})
				.fail(function () {
					$result.text('Error');
				})
				.always(function () {
					$button.prop('disabled', false);
				});
		});

		$('#onomark-tc-admin-run').on('click', function () {
			var $button = $(this);
			var $container = $('#onomark-tc-admin-result');
			var name = $('#onomark-tc-admin-name').val().trim();
			var countries = $('#onomark-tc-admin-market').val();

			if (name.length < 2) {
				renderError($container, 'Enter a name of at least 2 characters.');
				return;
			}

			$button.prop('disabled', true);
			$container.empty().append($('<p/>', { text: window.onomarkTcAdmin.i18n.working })).prop('hidden', false);

			$.post(window.onomarkTcAdmin.ajaxUrl, {
				action: 'onomark_tc_admin_check',
				nonce: window.onomarkTcAdmin.nonce,
				name: name,
				countries: countries,
			})
				.done(function (payload) {
					if (payload && payload.success) {
						renderInto($container, payload.data);
					} else {
						renderError($container, (payload && payload.data && payload.data.message) || 'Error');
					}
				})
				.fail(function () {
					renderError($container, 'Error');
				})
				.always(function () {
					$button.prop('disabled', false);
				});
		});
	});
})(window.jQuery);
