// Popup block in the editor: first-use sample picker, the open button, the dialog content as normal
// blocks, a Preview that behaves like the page (Escape closes, focus returns) and a phone-width view.
( function ( wp, cfg ) {
	const el = wp.element.createElement;
	const { useState, useRef, useEffect } = wp.element;
	const be = wp.blockEditor;
	const c = wp.components;
	const { useSelect, useDispatch } = wp.data;
	const S = cfg.strings || {};
	const samples = cfg.samples || {};

	function sampleBlocks( kind ) {
		const s = samples[ kind ];
		if ( ! s ) {
			return [];
		}
		const blocks = [
			wp.blocks.createBlock( 'core/heading', { level: 2, content: s.heading } ),
			wp.blocks.createBlock( 'core/paragraph', { content: s.text } ),
		];
		if ( s.cta ) {
			blocks.push( wp.blocks.createBlock( 'core/buttons', {}, [ wp.blocks.createBlock( 'core/button', { text: s.cta, url: s.url } ) ] ) );
		}
		return blocks;
	}

	function usePopupIds( clientId ) {
		return useSelect(
			( select ) => {
				const store = select( be.store );
				const ids = store.getBlocksByName ? store.getBlocksByName( 'brightdesk/popup' ) : [];
				return ids.filter( ( id ) => id !== clientId ).map( ( id ) => ( store.getBlockAttributes( id ) || {} ).popupId );
			},
			[ clientId ]
		);
	}

	function freeId( base, taken ) {
		let id = base;
		let n = 2;
		while ( taken.includes( id ) ) {
			id = base + '-' + n;
			n++;
		}
		return id;
	}

	function Edit( { attributes, setAttributes, clientId } ) {
		const [ preview, setPreview ] = useState( false );
		const [ phone, setPhone ] = useState( false );
		const previewButton = useRef();
		const closeButton = useRef();
		const hasInner = useSelect( ( select ) => select( be.store ).getBlockCount( clientId ) > 0, [ clientId ] );
		const { replaceInnerBlocks } = useDispatch( be.store );
		const others = usePopupIds( clientId );
		const size = attributes.size || 'medium';

		useEffect( () => {
			if ( preview && closeButton.current ) {
				closeButton.current.focus();
			}
		}, [ preview ] );

		const blockProps = be.useBlockProps( { className: 'bdpb-editor' } );
		const innerProps = be.useInnerBlocksProps( { className: 'bdpb__body' }, { placeholder: el( 'p', { className: 'bdpb-editor__hint' }, S.emptyContent ) } );

		function choose( kind ) {
			const s = samples[ kind ];
			if ( s ) {
				setAttributes( { kind, buttonText: s.button, label: s.label, popupId: freeId( s.id, others ) } );
				replaceInnerBlocks( clientId, sampleBlocks( kind ), false );
			} else {
				setAttributes( { kind: 'empty', popupId: freeId( 'popup', others ) } );
			}
		}

		if ( ! attributes.kind && ! hasInner ) {
			return el(
				'div',
				blockProps,
				el(
					c.Placeholder,
					{ icon: 'external', label: cfg.title, instructions: S.askHelp, className: 'bdpb-editor__ask' },
					el( 'p', { className: 'bdpb-editor__question' }, S.ask ),
					el(
						'div',
						{ className: 'bdpb-editor__choices' },
						el( c.Button, { variant: 'primary', onClick: () => choose( 'offer' ) }, S.offer ),
						el( c.Button, { variant: 'secondary', onClick: () => choose( 'notice' ) }, S.notice ),
						el( c.Button, { variant: 'secondary', onClick: () => choose( 'signup' ) }, S.signup ),
						el( c.Button, { variant: 'tertiary', onClick: () => choose( 'empty' ) }, S.empty )
					)
				)
			);
		}

		function closePreview() {
			setPreview( false );
			window.setTimeout( () => previewButton.current && previewButton.current.focus(), 0 );
		}

		const linkExample = '#' + ( attributes.popupId || 'popup' );
		const duplicate = attributes.popupId && others.includes( attributes.popupId );

		const inspector = el(
			be.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: S.settings },
				el( c.TextControl, { label: S.buttonText, value: attributes.buttonText, onChange: ( v ) => setAttributes( { buttonText: v } ), __nextHasNoMarginBottom: true } ),
				el( c.TextControl, { label: S.label, help: S.labelHelp, value: attributes.label, onChange: ( v ) => setAttributes( { label: v } ), __nextHasNoMarginBottom: true } ),
				el( c.SelectControl, {
					label: S.size,
					value: size,
					options: [
						{ label: S.small, value: 'small' },
						{ label: S.medium, value: 'medium' },
						{ label: S.large, value: 'large' },
					],
					onChange: ( v ) => setAttributes( { size: v } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( c.TextControl, {
					label: S.linkName,
					help: ( S.linkHelp || '' ).replace( '%s', linkExample ),
					value: attributes.popupId,
					onChange: ( v ) => setAttributes( { popupId: v.toLowerCase().replace( /[^a-z0-9-]+/g, '-' ).replace( /^-+/, '' ).slice( 0, 40 ) } ),
					__nextHasNoMarginBottom: true,
				} ),
				duplicate ? el( c.Notice, { status: 'warning', isDismissible: false }, S.duplicate ) : null
			)
		);

		return el(
			'div',
			blockProps,
			inspector,
			el( be.RichText, {
				tagName: 'span',
				className: 'wp-element-button bdpb__open',
				value: attributes.buttonText,
				placeholder: S.buttonPh,
				allowedFormats: [ 'core/bold', 'core/italic' ],
				onChange: ( v ) => setAttributes( { buttonText: v } ),
			} ),
			el(
				'div',
				{
					className: 'bdpb-editor__frame' + ( phone ? ' is-phone' : '' ) + ( preview ? ' is-previewing' : '' ),
					onKeyDownCapture: ( event ) => {
						if ( preview && event.key === 'Escape' ) {
							event.stopPropagation();
							event.preventDefault();
							closePreview();
						}
					},
				},
				el(
					'div',
					{ className: 'bdpb-editor__head' },
					el( 'span', { className: 'bdpb-editor__title' }, S.dialog, ' ', el( 'code', null, linkExample ) ),
					el(
						'span',
						{ className: 'bdpb-editor__tools' },
						el( c.Button, { variant: 'secondary', size: 'compact', ref: previewButton, onClick: () => setPreview( true ) }, S.preview ),
						el( c.Button, { variant: 'tertiary', size: 'compact', isPressed: phone, onClick: () => setPhone( ! phone ) }, S.phone )
					)
				),
				el( 'p', { className: 'bdpb-editor__note' }, preview ? S.previewHelp : S.opensFrom ),
				el(
					'div',
					{ className: 'bdpb-editor__stage' },
					el(
						'div',
						{
							className: 'bdpb-editor__dialog bdpb__dialog--' + size,
							role: preview ? 'dialog' : undefined,
							'aria-modal': preview ? 'true' : undefined,
							'aria-label': preview ? attributes.label || attributes.buttonText : undefined,
						},
						preview
							? el( 'button', { type: 'button', className: 'bdpb__close', 'aria-label': S.close, ref: closeButton, onClick: closePreview }, el( 'span', { 'aria-hidden': 'true' }, '\u00d7' ) )
							: null,
						el( 'div', innerProps )
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'brightdesk/popup', {
		title: cfg.title,
		edit: Edit,
		save: function () {
			return el( be.InnerBlocks.Content );
		},
	} );
} )( window.wp, window.bdpbEditor || {} );
