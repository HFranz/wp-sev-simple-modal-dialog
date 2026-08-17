( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;

	blocks.registerBlockType( 'sev-simple-modal-dialog/modal-dialog', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var anchor = attributes.anchor || '';
			var showTriggerButton = attributes.showTriggerButton !== false;

			var hintText = anchor
				? __( 'Modal link for your own buttons: #', 'sev-simple-modal-dialog' ) + anchor
				: __( 'No HTML anchor set — for a reliable external link, set an ID under "Advanced" → "HTML anchor".', 'sev-simple-modal-dialog' );

			var blockProps = useBlockProps( {
				className: 'modal-dialog-block-edit',
			} );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Modal settings', 'sev-simple-modal-dialog' ) },
						el( ToggleControl, {
							label: __( 'Show default button', 'sev-simple-modal-dialog' ),
							checked: showTriggerButton,
							onChange: function ( value ) {
								setAttributes( { showTriggerButton: value } );
							},
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( 'p', { className: 'modal-dialog-block-hint' }, hintText ),
					el( InnerBlocks, null )
				)
			);
		},

		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
