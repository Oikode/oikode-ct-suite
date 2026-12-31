/**
 * oikode-ct-suite – Gutenberg-Block „Termine" (Server-Side-Render).
 * Rendert [okcts_events]. Gemeinsame UI-Bausteine: ok-ctsuite-block-ui.js.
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
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var __ = wp.i18n.__;

	var UI = window.OkCtSuiteBlockUI;
	var useServerSideRender = ServerSideRender && ServerSideRender.useServerSideRender;

	// SSR-Vorschau ohne Höhenkollaps: ServerSideRender schrumpft beim
	// Refetch auf einen Platzhalter -> Editor springt zum Blockanfang.
	// Der Hook behält die letzte Response (abgedimmt bis neue da ist).
		function SsrPreview( props ) {
		var ssr = useServerSideRender( { block: props.block, attributes: props.attributes } );
		var lastHtml = wp.element.useRef( "" );
		if ( "success" === ssr.status && ssr.content ) {
			lastHtml.current = ssr.content;
		}
		var html = ( "success" === ssr.status && ssr.content ) ? ssr.content : lastHtml.current;
		if ( html ) {
			return el( wp.element.RawHTML, {
				style: "loading" === ssr.status
					? { opacity: 0.6, transition: "opacity .15s" }
					: { transition: "opacity .15s" }
			}, html );
		}
		if ( "loading" === ssr.status || "idle" === ssr.status ) {
			return el( "div", { className: "components-placeholder", style: { padding: "24px", textAlign: "center" } },
				el( wp.components.Spinner, {} )
			);
		}
		return el( "p", { className: "ok-form-description", style: { color: "#cc1818" } },
			ssr.error || __( "Preview could not be loaded.", "oikode-ct-suite" )
		);
	}

	function SSR( props ) {
		return useServerSideRender ? el( SsrPreview, props ) : el( ServerSideRender, props );
	}
	var segControl = UI.segControl;
	var presets = ( window.okCtSuiteBlocks && window.okCtSuiteBlocks.presets ) || [];

	//Preset-Attributwerte (Strings) auf die deklarierten Attribut-Typen abbilden.
	function applyPreset( preset, attributes, setAttributes ) {
		var next = {};
		Object.keys( preset.atts || {} ).forEach( function ( key ) {
			if ( ! Object.prototype.hasOwnProperty.call( attributes, key ) ) {
				return;
			}
			var raw = preset.atts[ key ];
			if ( typeof attributes[ key ] === 'boolean' ) {
				next[ key ] = raw === '1' || raw === 'true' || raw === true || raw === 1;
			} else if ( typeof attributes[ key ] === 'number' ) {
				next[ key ] = parseInt( raw, 10 ) || 0;
			} else {
				next[ key ] = String( raw );
			}
		} );
		setAttributes( next );
	}

	// Eigenes Icon: Kalender mit Uhr (Termine).
	var blockIcon = el('svg', {
		viewBox: '0 0 24 24',
		xmlns: 'http://www.w3.org/2000/svg',
		width: 24,
		height: 24
	},
		el('rect', { x: 3, y: 4.5, width: 18, height: 16, rx: 2, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }),
		el('path', { d: 'M3 9.5h18M8 2.5v4M16 2.5v4', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round' }),
		el('circle', { cx: 12, cy: 15, r: 3.2, fill: 'none', stroke: 'currentColor', strokeWidth: 1.5 }),
		el('path', { d: 'M12 13.2V15l1.4 1', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round' })
	);

	// Geteilte Attribute für Liste + Karussell (layout-Default je Block).
	var eventsAttributes = function ( layoutDefault ) {
		return {
			limit: { type: 'number', default: 5 },
			layout: { type: 'string', default: layoutDefault }, // list | carousel
			carousel_autoplay: { type: 'number', default: 0 }, // Sekunden, 0 = aus
			carousel_variant: { type: 'string', default: 'cards' }, // cards | full | peek | minimal
			columns: { type: 'number', default: 3 },
			archive: { type: 'boolean', default: false },
			date_mode: { type: 'string', default: 'now' },
			grid_style: { type: 'string', default: 'modern' },
			calendar: { type: 'string', default: '' },
			sort: { type: 'string', default: 'asc' },
			show_location: { type: 'boolean', default: true },
			show_map: { type: 'boolean', default: true },
			show_time: { type: 'boolean', default: true },
			show_calendar: { type: 'boolean', default: true },
			show_services: { type: 'boolean', default: false },
			show_agenda: { type: 'boolean', default: false },
			show_image: { type: 'boolean', default: layoutDefault === 'carousel' },
			time_range: { type: 'boolean', default: false },
			month_separator: { type: 'boolean', default: true },
			tags: { type: 'string', default: '' },
			show_info: { type: 'boolean', default: true },
			info_chars: { type: 'number', default: 0 },
			info_source: { type: 'string', default: '' }, // '' = Standard (both) | appointment | event | both | auto
			color_primary: { type: 'string', default: '' },
			color_text: { type: 'string', default: '' },
			color_bg: { type: 'string', default: '' },
			radius: { type: 'number', default: 0 },
			gap: { type: 'number', default: 0 },
			custom_css: { type: 'string', default: '' },
			event_info: { type: 'string', default: '' }, // direct | icon | tooltip | click | none
			event_action: { type: 'string', default: '' }, // veraltet → event_info
			use_calendar_colors: { type: 'boolean', default: true },
			color_mode: { type: 'string', default: '' },
			style: { type: 'string', default: 'modern' },
			class: { type: 'string', default: '' }
		};
	};

	// Edit-Komponente für beide Blöcke; forceCarousel = eigener Karussell-Block.
	function eventsEdit( forceCarousel, blockName ) {
		return function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var state = UI.useInspectorState( 'layout_stil' );
			var isCarousel = forceCarousel || 'carousel' === ( attributes.layout || 'list' );

			var einstellungenPanels = [
				! forceCarousel && presets.length > 0 && UI.panel( __( 'Preset', 'oikode-ct-suite' ), 'preset', state, [
					el( SelectControl, {
						label: __( 'Apply preset', 'oikode-ct-suite' ),
						value: '',
						options: [ { label: __( '— Choose preset —', 'oikode-ct-suite' ), value: '' } ].concat(
							presets.map( function ( p ) { return { label: p.name, value: p.id }; } )
						),
						onChange: function ( v ) {
							var preset = presets.find( function ( p ) { return p.id === v; } );
							if ( preset ) {
								applyPreset( preset, attributes, setAttributes );
							}
						},
						help: __( 'Overwrites the attributes with the saved combination.', 'oikode-ct-suite' )
					} )
				], true ),
				UI.panel( __( 'Style', 'oikode-ct-suite' ), 'layout_stil', state, [
					! forceCarousel && el( 'p', { className: 'okcts-block-hint', style: { margin: '0 0 8px', opacity: 0.75, fontSize: '12px' } },
						__( 'Tip: for a slider view there is the dedicated block “ChurchTools: Carousel”.', 'oikode-ct-suite' )
					),
					segControl( __( 'Style', 'oikode-ct-suite' ), forceCarousel ? ( attributes.grid_style || 'modern' ) : attributes.style, [
						{ label: __( 'Modern', 'oikode-ct-suite' ), value: 'modern' },
						{ label: __( 'Compact', 'oikode-ct-suite' ), value: 'compact' },
						{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
					], function ( v ) { setAttributes( forceCarousel ? { grid_style: v } : { style: v } ); } )
				], true ),
				isCarousel && UI.panel( __( 'Carousel', 'oikode-ct-suite' ), 'karussell', state, [
					segControl( __( 'Variant', 'oikode-ct-suite' ), attributes.carousel_variant || 'cards', [
						{ label: __( 'Cards', 'oikode-ct-suite' ), value: 'cards' },
						{ label: __( 'Large (1)', 'oikode-ct-suite' ), value: 'full' },
						{ label: __( 'Peek', 'oikode-ct-suite' ), value: 'peek' },
						{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
					], function ( v ) { setAttributes( { carousel_variant: v } ); } ),
					'minimal' !== ( attributes.carousel_variant || 'cards' ) && 'full' !== ( attributes.carousel_variant || 'cards' ) && segControl( __( 'Slides per view', 'oikode-ct-suite' ), attributes.columns || 3, [
						{ label: '1', value: 1 },
						{ label: '2', value: 2 },
						{ label: '3', value: 3 },
						{ label: '4', value: 4 }
					], function ( v ) { setAttributes( { columns: parseInt( v, 10 ) || 3 } ); } ),
					el( TextControl, {
						label: __( 'Autoplay (seconds)', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.carousel_autoplay,
						onChange: function ( v ) { setAttributes( { carousel_autoplay: Math.max( 0, Math.min( 60, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 60,
						help: __( '0 = autoplay off. Pauses on hover/focus.', 'oikode-ct-suite' )
					} )
				] ),
				UI.panel( __( 'Content', 'oikode-ct-suite' ), 'inhalt', state, [
					el( TextControl, {
						label: __( 'Count', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.limit,
						onChange: function ( v ) { setAttributes( { limit: Math.max( 1, Math.min( 50, parseInt( v, 10 ) || 1 ) ) } ); },
						min: 1,
						max: 50
					} ),
					el( ToggleControl, {
						label: __( 'Archive', 'oikode-ct-suite' ),
						checked: attributes.archive,
						onChange: function ( v ) { setAttributes( { archive: v } ); }
					} ),
					segControl( __( 'Time range', 'oikode-ct-suite' ), attributes.date_mode || 'now', [
						{ label: __( 'Now', 'oikode-ct-suite' ), value: 'now' },
						{ label: __( 'Today 0:00', 'oikode-ct-suite' ), value: 'day' }
					], function ( v ) { setAttributes( { date_mode: v } ); } ),
					segControl( __( 'Sorting', 'oikode-ct-suite' ), attributes.sort, [
						{ label: __( 'Ascending', 'oikode-ct-suite' ), value: 'asc' },
						{ label: __( 'Descending', 'oikode-ct-suite' ), value: 'desc' }
					], function ( v ) { setAttributes( { sort: v } ); } )
				] ),
				UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, [
					attributes.style !== 'minimal' && el( ToggleControl, {
						label: __( 'Image', 'oikode-ct-suite' ),
						checked: attributes.show_image,
						onChange: function ( v ) { setAttributes( { show_image: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Time', 'oikode-ct-suite' ),
						checked: attributes.show_time,
						onChange: function ( v ) { setAttributes( { show_time: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'End time', 'oikode-ct-suite' ),
						checked: attributes.time_range,
						onChange: function ( v ) { setAttributes( { time_range: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Location', 'oikode-ct-suite' ),
						checked: attributes.show_location,
						onChange: function ( v ) { setAttributes( { show_location: v } ); }
					} ),
					// Karte wirkt nur im Detail-Modal — also nur bei Klick/Icon anbieten.
					[ 'click', 'icon' ].indexOf( attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ) ) !== -1 && el( ToggleControl, {
						label: __( 'Map (OpenStreetMap)', 'oikode-ct-suite' ),
						checked: attributes.show_map,
						onChange: function ( v ) { setAttributes( { show_map: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Calendar', 'oikode-ct-suite' ),
						checked: attributes.show_calendar,
						onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
					} ),
					attributes.style !== 'minimal' && el( ToggleControl, {
						label: __( 'Services', 'oikode-ct-suite' ),
						checked: attributes.show_services,
						onChange: function ( v ) { setAttributes( { show_services: v } ); }
					} ),
					attributes.style !== 'minimal' && el( ToggleControl, {
						label: __( 'Agenda', 'oikode-ct-suite' ),
						checked: attributes.show_agenda,
						onChange: function ( v ) { setAttributes( { show_agenda: v } ); },
						help: __( 'In the detail modal', 'oikode-ct-suite' )
					} ),
					attributes.style !== 'minimal' && ( attributes.event_info || 'direct' ) !== 'none' && el( ToggleControl, {
						label: __( 'Description', 'oikode-ct-suite' ),
						checked: attributes.show_info,
						onChange: function ( v ) { setAttributes( { show_info: v } ); }
					} ),
					attributes.style !== 'minimal' && attributes.show_info && el( TextControl, {
						label: __( 'Text length', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.info_chars,
						onChange: function ( v ) { setAttributes( { info_chars: parseInt( v, 10 ) || 0 } ); },
						min: 0,
						max: 2000,
						help: __( 'Max. characters incl. “…” at the end.', 'oikode-ct-suite' )
					} ),
					attributes.style !== 'minimal' && attributes.show_info && el( SelectControl, {
						label: __( 'Description source', 'oikode-ct-suite' ),
						value: attributes.info_source || '',
						options: [
							{ label: __( 'Both (default)', 'oikode-ct-suite' ), value: '' },
							{ label: __( 'Appointment only', 'oikode-ct-suite' ), value: 'appointment' },
							{ label: __( 'Event only', 'oikode-ct-suite' ), value: 'event' },
							{ label: __( 'Automatic (event, else appointment)', 'oikode-ct-suite' ), value: 'auto' }
						],
						onChange: function ( v ) { setAttributes( { info_source: v } ); },
						help: __( 'Which text to show: the calendar appointment note or the linked ChurchTools event description.', 'oikode-ct-suite' )
					} ),
					segControl( __( 'Event info', 'oikode-ct-suite' ), attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ), [
						{ label: __( 'Direct', 'oikode-ct-suite' ), value: 'direct' },
						{ label: __( 'Icon', 'oikode-ct-suite' ), value: 'icon' },
						{ label: __( 'Tooltip', 'oikode-ct-suite' ), value: 'tooltip' },
						{ label: __( 'Click', 'oikode-ct-suite' ), value: 'click' },
						{ label: __( 'None', 'oikode-ct-suite' ), value: 'none' }
					], function ( v ) { setAttributes( { event_info: v } ); } ),
					// Monatstrenner wirken nur in der Listenansicht sinnvoll.
					! isCarousel && 'grid' !== ( attributes.layout || 'list' ) && el( ToggleControl, {
						label: __( 'Month separator', 'oikode-ct-suite' ),
						checked: attributes.month_separator,
						onChange: function ( v ) { setAttributes( { month_separator: v } ); }
					} )
				] ),
				UI.filterPanel(
					attributes,
					setAttributes,
					state.openPanel === 'filter',
					function ( isOpen ) { state.setOpenPanel( isOpen ? 'filter' : '' ); },
					null,
					__( 'No selection = all synced calendars. Tags: OR filter.', 'oikode-ct-suite' )
				)
			];

			var designPanels = [
				UI.farbmodusPanel(
					attributes,
					setAttributes,
					state.openDesignPanel === 'farbmodus',
					function ( isOpen ) { state.setOpenDesignPanel( isOpen ? 'farbmodus' : '' ); }
				),
				UI.customColorsPanel(
					attributes,
					setAttributes,
					state.openDesignPanel === 'individuelle_farben',
					function ( isOpen ) { state.setOpenDesignPanel( isOpen ? 'individuelle_farben' : '' ); }
				),
				UI.designPanel( __( 'Design details', 'oikode-ct-suite' ), 'design_details', state, [
					el( TextControl, {
						label: __( 'Gap', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.gap,
						onChange: function ( v ) { setAttributes( { gap: Math.max( 0, Math.min( 80, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 80
					} ),
					el( TextControl, {
						label: __( 'Radius', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.radius,
						onChange: function ( v ) { setAttributes( { radius: Math.max( 0, Math.min( 40, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 40
					} ),
					el( TextareaControl, {
						label: __( 'Custom CSS', 'oikode-ct-suite' ),
						value: attributes.custom_css,
						onChange: function ( v ) { setAttributes( { custom_css: v } ); },
						rows: 6,
						placeholder: '.okcts-event-title { color: #cc0000; }',
						help: __( 'Only for this block.', 'oikode-ct-suite' )
					} )
				] )
			];

			return el('div', blockProps,
				el(InspectorControls, {},
					UI.inspector( state, einstellungenPanels, designPanels )
				),
				el( SSR, {
					block: blockName,
					attributes: attributes
				})
			);
		};
	}

	var eventsSave = function () {
		return null; // Dynamischer Block – Ausgabe serverseitig.
	};

	registerBlockType('oikode-ct-suite/events', {
		title: __('ChurchTools: List', 'oikode-ct-suite'),
		description: __('Show upcoming events from ChurchTools as a list', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct',
		keywords: ['termine', 'events', 'kalender', 'churchtools'],
		attributes: eventsAttributes( 'list' ),
		edit: eventsEdit( false, 'oikode-ct-suite/events' ),
		save: eventsSave
	});

	// Eigenes Icon: Karussell (Pfeile).
	var carouselIcon = el('svg', {
		viewBox: '0 0 24 24',
		xmlns: 'http://www.w3.org/2000/svg',
		width: 24,
		height: 24
	},
		el('rect', { x: 3, y: 5, width: 18, height: 14, rx: 2, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }),
		el('path', { d: 'M8 12h8M8 9l-3 3 3 3M16 9l3 3-3 3', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round' })
	);

	registerBlockType('oikode-ct-suite/carousel', {
		title: __('ChurchTools: Carousel', 'oikode-ct-suite'),
		description: __('Show upcoming events from ChurchTools as a carousel', 'oikode-ct-suite'),
		icon: carouselIcon,
		category: 'oikode-ct',
		keywords: ['termine', 'events', 'karussell', 'slider', 'churchtools'],
		attributes: eventsAttributes( 'carousel' ),
		edit: eventsEdit( true, 'oikode-ct-suite/carousel' ),
		save: eventsSave
	});
})();
