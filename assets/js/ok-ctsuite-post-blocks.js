/**
 * oikode-ct-suite – Gutenberg-Blöcke für CT-Beiträge:
 * beitraege-list | beitraege-grid | beitraege-carousel | beitrag
 * (Server-Side-Render → [okcts_beitraege] / [okcts_beitrag]).
 * Gemeinsame UI-Bausteine: ok-ctsuite-block-ui.js.
 */
(function () {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var el = wp.element.createElement;
	var ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;

	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var __ = wp.i18n.__;

	var UI = window.OkCtSuiteBlockUI;
	var useServerSideRender = ServerSideRender && ServerSideRender.useServerSideRender;

	var blocks = window.okCtSuiteBlocks || {};
	var postGroups = blocks.post_groups || [];
	var posts = blocks.posts || [];

	// SSR-Vorschau ohne Höhenkollaps (siehe grid-blocks).
	function SsrPreview( props ) {
		var ssr = useServerSideRender( { block: props.block, attributes: props.attributes } );
		var lastHtml = wp.element.useRef( '' );
		if ( 'success' === ssr.status && ssr.content ) {
			lastHtml.current = ssr.content;
		}
		var html = ( 'success' === ssr.status && ssr.content ) ? ssr.content : lastHtml.current;
		if ( html ) {
			return el( wp.element.RawHTML, {
				style: 'loading' === ssr.status
					? { opacity: 0.6, transition: 'opacity .15s' }
					: { transition: 'opacity .15s' }
			}, html );
		}
		if ( 'loading' === ssr.status || 'idle' === ssr.status ) {
			return el( 'div', { className: 'components-placeholder', style: { padding: '24px', textAlign: 'center' } },
				el( wp.components.Spinner, {} )
			);
		}
		return el( 'p', { className: 'ok-form-description', style: { color: '#cc1818' } },
			ssr.error || __( 'Preview could not be loaded.', 'oikode-ct-suite' )
		);
	}

	function SSR( props ) {
		return useServerSideRender ? el( SsrPreview, props ) : el( ServerSideRender, props );
	}

	var segControl = UI.segControl;

	var STYLE_OPTIONS = [
		{ value: 'card', label: __( 'Card', 'oikode-ct-suite' ) },
		{ value: 'overlay', label: __( 'Overlay', 'oikode-ct-suite' ) },
		{ value: 'minimal', label: __( 'Minimal', 'oikode-ct-suite' ) }
	];
	var RATIO_OPTIONS = [
		{ value: '16x9', label: '16:9' },
		{ value: '4x3', label: '4:3' },
		{ value: '1x1', label: '1:1' },
		{ value: 'original', label: __( 'Original', 'oikode-ct-suite' ) }
	];
	var TAG_OPTIONS = [
		{ value: 'h2', label: 'H2' },
		{ value: 'h3', label: 'H3' },
		{ value: 'h4', label: 'H4' }
	];

	/** Gruppen-Auswahl als Checkbox-Liste (Slug-Liste in attributes.group). */
	function groupControls( attributes, setAttributes ) {
		if ( ! postGroups.length ) {
			return el( 'p', { className: 'ok-form-description' }, __( 'No groups synced yet.', 'oikode-ct-suite' ) );
		}
		var selected = UI.listAttr( attributes.group );
		return el( 'div', {},
			postGroups.map( function ( g ) {
				return el( CheckboxControl, {
					key: g.value,
					label: g.label,
					checked: selected.indexOf( g.value ) !== -1,
					onChange: function ( checked ) {
						UI.toggleListAttr( attributes, setAttributes, 'group', g.value, checked );
					}
				} );
			} )
		);
	}

	/** Gemeinsame Panels für Liste/Raster/Karussell. */
	function listPanels( attributes, setAttributes, state, withColumns, withAutoplay ) {
		var panels = [];

		panels.push( UI.panel( __( 'Content', 'oikode-ct-suite' ), 'inhalt', state, [
			el( TextControl, {
				label: __( 'Heading (optional)', 'oikode-ct-suite' ),
				value: attributes.heading,
				onChange: function ( v ) { setAttributes( { heading: v } ); }
			} ),
			segControl( __( 'Sorting', 'oikode-ct-suite' ), attributes.order, [
				{ value: 'newest', label: __( 'Newest', 'oikode-ct-suite' ) },
				{ value: 'oldest', label: __( 'Oldest', 'oikode-ct-suite' ) }
			], function ( v ) { setAttributes( { order: v } ); } ),
			el( RangeControl, {
				label: __( 'Number of posts', 'oikode-ct-suite' ),
				value: attributes.limit, min: 1, max: 24,
				onChange: function ( v ) { setAttributes( { limit: v } ); }
			} ),
			el( RangeControl, {
				label: __( 'Offset (skip first N)', 'oikode-ct-suite' ),
				value: attributes.offset, min: 0, max: 20,
				onChange: function ( v ) { setAttributes( { offset: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Numbered pagination', 'oikode-ct-suite' ),
				checked: attributes.pagination,
				onChange: function ( v ) { setAttributes( { pagination: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Show archive link', 'oikode-ct-suite' ),
				checked: attributes.show_archive_link,
				onChange: function ( v ) { setAttributes( { show_archive_link: v } ); }
			} )
		] ) );

		panels.push( UI.panel( __( 'Groups', 'oikode-ct-suite' ), 'gruppen', state, [
			groupControls( attributes, setAttributes )
		] ) );

		panels.push( UI.panel( __( 'Filter bar', 'oikode-ct-suite' ), 'filterbar', state, [
			el( ToggleControl, {
				label: __( 'Group dropdown', 'oikode-ct-suite' ),
				checked: attributes.filter_group,
				onChange: function ( v ) { setAttributes( { filter_group: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Search field', 'oikode-ct-suite' ),
				checked: attributes.filter_search,
				onChange: function ( v ) { setAttributes( { filter_search: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Sort dropdown', 'oikode-ct-suite' ),
				checked: attributes.filter_sort,
				onChange: function ( v ) { setAttributes( { filter_sort: v } ); }
			} )
		] ) );

		var display = [
			segControl( __( 'Card style', 'oikode-ct-suite' ), attributes.style, STYLE_OPTIONS,
				function ( v ) { setAttributes( { style: v } ); } ),
			withColumns ? el( RangeControl, {
				label: __( 'Columns', 'oikode-ct-suite' ),
				value: attributes.columns, min: 1, max: 4,
				onChange: function ( v ) { setAttributes( { columns: v } ); }
			} ) : null,
			el( ToggleControl, {
				label: __( 'Image', 'oikode-ct-suite' ),
				checked: attributes.show_image,
				onChange: function ( v ) { setAttributes( { show_image: v } ); }
			} ),
			attributes.show_image ? segControl( __( 'Image ratio', 'oikode-ct-suite' ), attributes.image_ratio, RATIO_OPTIONS,
				function ( v ) { setAttributes( { image_ratio: v } ); } ) : null,
			el( ToggleControl, {
				label: __( 'Date', 'oikode-ct-suite' ),
				checked: attributes.show_date,
				onChange: function ( v ) { setAttributes( { show_date: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Group', 'oikode-ct-suite' ),
				checked: attributes.show_group,
				onChange: function ( v ) { setAttributes( { show_group: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Excerpt', 'oikode-ct-suite' ),
				checked: attributes.show_excerpt,
				onChange: function ( v ) { setAttributes( { show_excerpt: v } ); }
			} ),
			attributes.show_excerpt ? el( RangeControl, {
				label: __( 'Excerpt words', 'oikode-ct-suite' ),
				value: attributes.excerpt_words, min: 5, max: 80,
				onChange: function ( v ) { setAttributes( { excerpt_words: v } ); }
			} ) : null,
			el( SelectControl, {
				label: __( 'Title tag', 'oikode-ct-suite' ),
				value: attributes.title_tag, options: TAG_OPTIONS,
				onChange: function ( v ) { setAttributes( { title_tag: v } ); }
			} ),
			el( TextControl, {
				label: __( 'Read more (0 = off, 1 = default, text = label)', 'oikode-ct-suite' ),
				value: attributes.read_more,
				onChange: function ( v ) { setAttributes( { read_more: v } ); }
			} ),
			withAutoplay ? el( RangeControl, {
				label: __( 'Autoplay (s, 0 = off)', 'oikode-ct-suite' ),
				value: attributes.carousel_autoplay, min: 0, max: 30,
				onChange: function ( v ) { setAttributes( { carousel_autoplay: v } ); }
			} ) : null
		];
		panels.push( UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, display.filter( Boolean ) ) );

		return panels;
	}

	/** Akzentfarbe (eigenes Panel – Beiträge kennen nur eine Farbe). */
	function postColorsPanel( attributes, setAttributes, opened, onToggle ) {
		if ( 'custom' !== ( attributes.color_mode || 'theme' ) ) {
			return null;
		}
		return el( wp.blockEditor.PanelColorSettings, {
			title: __( 'Custom colors', 'oikode-ct-suite' ),
			initialOpen: true,
			opened: opened,
			onToggle: onToggle,
			colorSettings: [ {
				value: attributes.color_primary,
				onChange: function ( v ) { setAttributes( { color_primary: v } ); },
				label: __( 'Accent color', 'oikode-ct-suite' )
			} ]
		} );
	}

	/** Design-Panels (Farbmodus, Radius, Abstand, Klasse). */
	function designPanels( attributes, setAttributes, state ) {
		return [
			UI.designPanel( __( 'Color mode', 'oikode-ct-suite' ), 'farbmodus', state, [
				segControl( __( 'Color', 'oikode-ct-suite' ), attributes.color_mode || 'theme', [
					{ label: __( 'Theme', 'oikode-ct-suite' ), value: 'theme' },
					{ label: __( 'Group', 'oikode-ct-suite' ), value: 'group' },
					{ label: __( 'Custom', 'oikode-ct-suite' ), value: 'custom' }
				], function ( v ) { setAttributes( { color_mode: v } ); } )
			] ),
			postColorsPanel(
				attributes,
				setAttributes,
				state.openDesignPanel === 'farben',
				function ( isOpen ) { state.setOpenDesignPanel( isOpen ? 'farben' : '' ); }
			),
			UI.designPanel( __( 'Spacing', 'oikode-ct-suite' ), 'abstaende', state, [
				el( RangeControl, {
					label: __( 'Corner radius (px)', 'oikode-ct-suite' ),
					value: attributes.radius, min: 0, max: 40,
					onChange: function ( v ) { setAttributes( { radius: v } ); }
				} ),
				el( RangeControl, {
					label: __( 'Gap (px)', 'oikode-ct-suite' ),
					value: attributes.gap, min: 0, max: 80,
					onChange: function ( v ) { setAttributes( { gap: v } ); }
				} )
			] ),
			UI.designPanel( __( 'Advanced', 'oikode-ct-suite' ), 'erweitert', state, [
				el( TextControl, {
					label: __( 'CSS class', 'oikode-ct-suite' ),
					value: attributes.class,
					onChange: function ( v ) { setAttributes( { class: v } ); }
				} )
			] )
		];
	}

	/** Editor-Komponente für die drei Listen-Blöcke. */
	function makeListEdit( opts ) {
		return function ( props ) {
			var attributes = props.attributes, setAttributes = props.setAttributes;
			var state = UI.useInspectorState( 'inhalt' );
			return el( 'div', useBlockProps(),
				el( InspectorControls, {},
					UI.inspector( state,
						listPanels( attributes, setAttributes, state, opts.columns, opts.autoplay ),
						designPanels( attributes, setAttributes, state )
					)
				),
				el( SSR, { block: opts.block, attributes: attributes } )
			);
		};
	}

	registerBlockType( 'oikode-ct-suite/beitraege-list', {
		edit: makeListEdit( { block: 'oikode-ct-suite/beitraege-list', columns: false, autoplay: false } ),
		save: function () { return null; },
		supports: { inserter: ! blocks.modules || blocks.modules.posts !== false }
	} );

	registerBlockType( 'oikode-ct-suite/beitraege-grid', {
		edit: makeListEdit( { block: 'oikode-ct-suite/beitraege-grid', columns: true, autoplay: false } ),
		save: function () { return null; },
		supports: { inserter: ! blocks.modules || blocks.modules.posts !== false }
	} );

	registerBlockType( 'oikode-ct-suite/beitraege-carousel', {
		edit: makeListEdit( { block: 'oikode-ct-suite/beitraege-carousel', columns: true, autoplay: true } ),
		save: function () { return null; },
		supports: { inserter: ! blocks.modules || blocks.modules.posts !== false }
	} );

	/* ---- Einzel-Teaser: Beitrag -------------------------------------------- */

	registerBlockType( 'oikode-ct-suite/beitrag', {
		edit: function ( props ) {
			var attributes = props.attributes, setAttributes = props.setAttributes;
			var state = UI.useInspectorState( 'inhalt' );

			var postOptions = [ { value: 0, label: __( 'Newest post', 'oikode-ct-suite' ) } ]
				.concat( posts.map( function ( p ) { return { value: p.id, label: p.label }; } ) );

			return el( 'div', useBlockProps(),
				el( InspectorControls, {},
					UI.inspector( state,
						[
							UI.panel( __( 'Content', 'oikode-ct-suite' ), 'inhalt', state, [
								el( SelectControl, {
									label: __( 'Post', 'oikode-ct-suite' ),
									value: attributes.id, options: postOptions,
									onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
								} ),
								el( 'p', { className: 'ok-form-description' },
									__( 'Groups only apply when “Newest post” is selected.', 'oikode-ct-suite' ) ),
								groupControls( attributes, setAttributes )
							] ),
							UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, [
								segControl( __( 'Card style', 'oikode-ct-suite' ), attributes.style, [
									{ value: 'card', label: __( 'Card', 'oikode-ct-suite' ) },
									{ value: 'overlay', label: __( 'Overlay', 'oikode-ct-suite' ) }
								], function ( v ) { setAttributes( { style: v } ); } ),
								segControl( __( 'Image ratio', 'oikode-ct-suite' ), attributes.image_ratio, RATIO_OPTIONS,
									function ( v ) { setAttributes( { image_ratio: v } ); } ),
								el( ToggleControl, {
									label: __( 'Date', 'oikode-ct-suite' ),
									checked: attributes.show_date,
									onChange: function ( v ) { setAttributes( { show_date: v } ); }
								} ),
								el( ToggleControl, {
									label: __( 'Group', 'oikode-ct-suite' ),
									checked: attributes.show_group,
									onChange: function ( v ) { setAttributes( { show_group: v } ); }
								} ),
								el( ToggleControl, {
									label: __( 'Excerpt', 'oikode-ct-suite' ),
									checked: attributes.show_excerpt,
									onChange: function ( v ) { setAttributes( { show_excerpt: v } ); }
								} ),
								attributes.show_excerpt ? el( RangeControl, {
									label: __( 'Excerpt words', 'oikode-ct-suite' ),
									value: attributes.excerpt_words, min: 10, max: 120,
									onChange: function ( v ) { setAttributes( { excerpt_words: v } ); }
								} ) : null,
								el( SelectControl, {
									label: __( 'Title tag', 'oikode-ct-suite' ),
									value: attributes.title_tag, options: TAG_OPTIONS,
									onChange: function ( v ) { setAttributes( { title_tag: v } ); }
								} ),
								el( TextControl, {
									label: __( 'Read more (0 = off, 1 = default, text = label)', 'oikode-ct-suite' ),
									value: attributes.read_more,
									onChange: function ( v ) { setAttributes( { read_more: v } ); }
								} )
							] )
						],
						designPanels( attributes, setAttributes, state )
					)
				),
				el( SSR, { block: 'oikode-ct-suite/beitrag', attributes: attributes } )
			);
		},
		save: function () { return null; },
		supports: { inserter: ! blocks.modules || blocks.modules.posts !== false }
	} );

})();
