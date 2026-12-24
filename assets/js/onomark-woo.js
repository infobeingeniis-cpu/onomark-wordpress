/**
 * ONOMARK Trademark Check — WooCommerce product tab behaviour.
 */
(function ($) {
	'use strict';

	$(function () {
		var $button = $('#onomark-tc-woo-run');
		if (!$button.length) {
			return;
		}

		$button.on('click', function () {
			var $container = $('#onomark-tc-woo-result');
			var name = $('#_onomark_brand_name').val().trim();
			var countries = $('#onomark-tc-woo-market').val();
			var productId = $button.data('product-id');

			$button.prop('disabled', true);
			$container
				.empty()
				.append($('<p/>', { text: window.onomarkTcWoo.i18n.working }))
				.prop('hidden', false);

			$.post(window.onomarkTcWoo.ajaxUrl, {
				action: 'onomark_tc_woo_check',
				nonce: window.onomarkTcWoo.nonce,
				product_id: productId,
				name: name,
				countries: countries,
			})
				.done(function (payload) {
					if (payload && payload.success) {
						var data = payload.data;
						$container.empty();
						$container.append(
							$('<div/>', {
								'class': 'onomark-tc-verdict onomark-tc-verdict--' + data.verdict_class,
								text: data.verdict_label,
							})
						);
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
									text: 'Credits used: ' + data.credits_charged + (typeof data.balance_after === 'number' ? ' · Balance: ' + data.balance_after : ''),
								})
							);
						}
					} else {
						$container
							.empty()
							.append(
								$('<div/>', {
									'class': 'onomark-tc-verdict onomark-tc-verdict--error',
									text: (payload && payload.data && payload.data.message) || window.onomarkTcWoo.i18n.failed,
								})
							);
					}
				})
				.fail(function () {
					$container
						.empty()
						.append($('<div/>', { 'class': 'onomark-tc-verdict onomark-tc-verdict--error', text: window.onomarkTcWoo.i18n.failed }));
				})
				.always(function () {
					$button.prop('disabled', false);
				});
		});
	});
})(window.jQuery);
