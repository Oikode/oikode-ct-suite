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
			show_image: { type: 'boolean', default: layoutDefault === 'carousel' },
			time_range: { type: 'boolean', default: false },
			month_separator: { type: 'boolean', default: true },
			tags: { type: 'string', default: '' },
			show_info: { type: 'boolean', default: true },
			info_chars: { type: 'number', default: 0 },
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
						label: __( 'Preset anwenden', 'oikode-ct-suite' ),
						value: '',
						options: [ { label: __( '— Preset wählen —', 'oikode-ct-suite' ), value: '' } ].concat(
							presets.map( function ( p ) { return { label: p.name, value: p.id }; } )
						),
						onChange: function ( v ) {
							var preset = presets.find( function ( p ) { return p.id === v; } );
							if ( preset ) {
								applyPreset( preset, attributes, setAttributes );
							}
						},
						help: __( 'Überschreibt die Attribute mit der gespeicherten Kombination.', 'oikode-ct-suite' )
					} )
				], true ),
				UI.panel( __( 'Stil', 'oikode-ct-suite' ), 'layout_stil', state, [
					! forceCarousel && el( 'p', { className: 'okcts-block-hint', style: { margin: '0 0 8px', opacity: 0.75, fontSize: '12px' } },
						__( 'Tipp: Für eine Slider-Ansicht gibt es den eigenen Block „ChurchTools: Karussell“.', 'oikode-ct-suite' )
					),
					segControl( __( 'Stil', 'oikode-ct-suite' ), forceCarousel ? ( attributes.grid_style || 'modern' ) : attributes.style, [
						{ label: __( 'Modern', 'oikode-ct-suite' ), value: 'modern' },
						{ label: __( 'Kompakt', 'oikode-ct-suite' ), value: 'compact' },
						{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
					], function ( v ) { setAttributes( forceCarousel ? { grid_style: v } : { style: v } ); } )
				], true ),
				isCarousel && UI.panel( __( 'Karussell', 'oikode-ct-suite' ), 'karussell', state, [
					segControl( __( 'Variante', 'oikode-ct-suite' ), attributes.carousel_variant || 'cards', [
						{ label: __( 'Karten', 'oikode-ct-suite' ), value: 'cards' },
						{ label: __( 'Groß (1)', 'oikode-ct-suite' ), value: 'full' },
						{ label: __( 'Peek', 'oikode-ct-suite' ), value: 'peek' },
						{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
					], function ( v ) { setAttributes( { carousel_variant: v } ); } ),
					'minimal' !== ( attributes.carousel_variant || 'cards' ) && 'full' !== ( attributes.carousel_variant || 'cards' ) && segControl( __( 'Slides pro Ansicht', 'oikode-ct-suite' ), attributes.columns || 3, [
						{ label: '1', value: 1 },
						{ label: '2', value: 2 },
						{ label: '3', value: 3 },
						{ label: '4', value: 4 }
					], function ( v ) { setAttributes( { columns: parseInt( v, 10 ) || 3 } ); } ),
					el( TextControl, {
						label: __( 'Autoplay (Sekunden)', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.carousel_autoplay,
						onChange: function ( v ) { setAttributes( { carousel_autoplay: Math.max( 0, Math.min( 60, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 60,
						help: __( '0 = Autoplay aus. Pausiert bei Hover/Fokus.', 'oikode-ct-suite' )
					} )
				] ),
				UI.panel( __( 'Inhalt', 'oikode-ct-suite' ), 'inhalt', state, [
					el( TextControl, {
						label: __( 'Anzahl', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.limit,
						onChange: function ( v ) { setAttributes( { limit: Math.max( 1, Math.min( 50, parseInt( v, 10 ) || 1 ) ) } ); },
						min: 1,
						max: 50
					} ),
					el( ToggleControl, {
						label: __( 'Archiv', 'oikode-ct-suite' ),
						checked: attributes.archive,
						onChange: function ( v ) { setAttributes( { archive: v } ); }
					} ),
					segControl( __( 'Zeitbereich', 'oikode-ct-suite' ), attributes.date_mode || 'now', [
						{ label: __( 'Jetzt', 'oikode-ct-suite' ), value: 'now' },
						{ label: __( 'Heute 0:00', 'oikode-ct-suite' ), value: 'day' }
					], function ( v ) { setAttributes( { date_mode: v } ); } ),
					segControl( __( 'Sortierung', 'oikode-ct-suite' ), attributes.sort, [
						{ label: __( 'Aufsteigend', 'oikode-ct-suite' ), value: 'asc' },
						{ label: __( 'Absteigend', 'oikode-ct-suite' ), value: 'desc' }
					], function ( v ) { setAttributes( { sort: v } ); } )
				] ),
				UI.panel( __( 'Anzeige', 'oikode-ct-suite' ), 'anzeige', state, [
					attributes.style !== 'minimal' && el( ToggleControl, {
						label: __( 'Bild', 'oikode-ct-suite' ),
						checked: attributes.show_image,
						onChange: function ( v ) { setAttributes( { show_image: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Uhrzeit', 'oikode-ct-suite' ),
						checked: attributes.show_time,
						onChange: function ( v ) { setAttributes( { show_time: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Endzeit', 'oikode-ct-suite' ),
						checked: attributes.time_range,
						onChange: function ( v ) { setAttributes( { time_range: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Ort', 'oikode-ct-suite' ),
						checked: attributes.show_location,
						onChange: function ( v ) { setAttributes( { show_location: v } ); }
					} ),
					// Karte wirkt nur im Detail-Modal — also nur bei Klick/Icon anbieten.
					[ 'click', 'icon' ].indexOf( attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ) ) !== -1 && el( ToggleControl, {
						label: __( 'Karte (OpenStreetMap)', 'oikode-ct-suite' ),
						checked: attributes.show_map,
						onChange: function ( v ) { setAttributes( { show_map: v } ); },
						help: __( 'Im Detail-Modal, wenn Koordinaten vorhanden.', 'oikode-ct-suite' )
					} ),
					el( ToggleControl, {
						label: __( 'Kalender', 'oikode-ct-suite' ),
						checked: attributes.show_calendar,
						onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
					} ),
					attributes.style !== 'minimal' && el( ToggleControl, {
						label: __( 'Dienste', 'oikode-ct-suite' ),
						checked: attributes.show_services,
						onChange: function ( v ) { setAttributes( { show_services: v } ); }
					} ),
					attributes.style !== 'minimal' && ( attributes.event_info || 'direct' ) !== 'none' && el( ToggleControl, {
						label: __( 'Beschreibung', 'oikode-ct-suite' ),
						checked: attributes.show_info,
						onChange: function ( v ) { setAttributes( { show_info: v } ); }
					} ),
					attributes.style !== 'minimal' && attributes.show_info && el( TextControl, {
						label: __( 'Textlänge', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.info_chars,
						onChange: function ( v ) { setAttributes( { info_chars: parseInt( v, 10 ) || 0 } ); },
						min: 0,
						max: 2000,
						help: __( 'Max. Zeichen inkl. „…" am Ende.', 'oikode-ct-suite' )
					} ),
					segControl( __( 'Event-Info', 'oikode-ct-suite' ), attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ), [
						{ label: __( 'Direkt', 'oikode-ct-suite' ), value: 'direct' },
						{ label: __( 'Icon', 'oikode-ct-suite' ), value: 'icon' },
						{ label: __( 'Tooltip', 'oikode-ct-suite' ), value: 'tooltip' },
						{ label: __( 'Klick', 'oikode-ct-suite' ), value: 'click' },
						{ label: __( 'Keine', 'oikode-ct-suite' ), value: 'none' }
					], function ( v ) { setAttributes( { event_info: v } ); } ),
					// Monatstrenner wirken nur in der Listenansicht sinnvoll.
					! isCarousel && 'grid' !== ( attributes.layout || 'list' ) && el( ToggleControl, {
						label: __( 'Monatstrenner', 'oikode-ct-suite' ),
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
					__( 'Keine Auswahl = alle synchronisierten Kalender. Tags: ODER-Filter.', 'oikode-ct-suite' )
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
				UI.designPanel( __( 'Design-Details', 'oikode-ct-suite' ), 'design_details', state, [
					el( TextControl, {
						label: __( 'Abstand', 'oikode-ct-suite' ),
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
						label: __( 'Eigenes CSS', 'oikode-ct-suite' ),
						value: attributes.custom_css,
						onChange: function ( v ) { setAttributes( { custom_css: v } ); },
						rows: 6,
						placeholder: '.okcts-event-title { color: #cc0000; }',
						help: __( 'Nur für diesen Block.', 'oikode-ct-suite' )
					} )
				] )
			];

			return el('div', blockProps,
				el(InspectorControls, {},
					UI.inspector( state, einstellungenPanels, designPanels )
				),
				el(ServerSideRender, {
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
		title: __('ChurchTools: Liste', 'oikode-ct-suite'),
		description: __('Kommende Termine aus ChurchTools als Liste anzeigen', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct-suite',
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
		title: __('ChurchTools: Karussell', 'oikode-ct-suite'),
		description: __('Kommende Termine aus ChurchTools als Karussell anzeigen', 'oikode-ct-suite'),
		icon: carouselIcon,
		category: 'oikode-ct-suite',
		keywords: ['termine', 'events', 'karussell', 'slider', 'churchtools'],
		attributes: eventsAttributes( 'carousel' ),
		edit: eventsEdit( true, 'oikode-ct-suite/carousel' ),
		save: eventsSave
	});
})();
