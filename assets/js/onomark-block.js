/**
 * ONOMARK Trademark Check — Gutenberg block (editor side).
 *
 * The block is rendered on the server by PHP with the same markup as the
 * [onomark_check] shortcode; the editor shows a live server-side preview
 * plus a register selector in the inspector.
 */
(function (blocks, element, blockEditor, serverSideRender, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;

	blocks.registerBlockType('onomark/trademark-check', {
		edit: function (props) {
			var countries = props.attributes.countries || 'US,CA';

			function onChangeCountries(value) {
				props.setAttributes({ countries: value });
			}

			return el(
				element.Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __('ONOMARK Check', 'onomark-trademark-check'), initialOpen: true },
						el(SelectControl, {
							label: __('Registers to search', 'onomark-trademark-check'),
							value: countries,
							options: [
								{ label: __('United States + Canada', 'onomark-trademark-check'), value: 'US,CA' },
								{ label: __('United States', 'onomark-trademark-check'), value: 'US' },
								{ label: __('Canada', 'onomark-trademark-check'), value: 'CA' },
							],
							onChange: onChangeCountries,
						})
					)
				),
				el(serverSideRender, {
					block: 'onomark/trademark-check',
					attributes: props.attributes,
				})
			);
		},
		save: function () {
			return null; // Dynamic block: rendered by PHP.
		},
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.serverSideRender, window.wp.i18n);
