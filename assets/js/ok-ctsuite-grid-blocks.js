/**
 * oikode-ct-suite – Gutenberg-Block „Raster" (Server-Side-Render).
 * Rendert [okcts_grid]. Gemeinsame UI-Bausteine: ok-ctsuite-block-ui.js.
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

	// Eigenes Icon: 2×2-Raster (Grid-Layout).
	var blockIcon = el('svg', {
		viewBox: '0 0 24 24',
		xmlns: 'http://www.w3.org/2000/svg',
		width: 24,
		height: 24
	},
		el('rect', { x: 3.5, y: 3.5, width: 7.5, height: 7.5, rx: 1.5, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }),
		el('rect', { x: 13, y: 3.5, width: 7.5, height: 7.5, rx: 1.5, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }),
		el('rect', { x: 3.5, y: 13, width: 7.5, height: 7.5, rx: 1.5, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }),
		el('rect', { x: 13, y: 13, width: 7.5, height: 7.5, rx: 1.5, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 })
	);

	registerBlockType('oikode-ct-suite/grid', {
		title: __('ChurchTools: Grid', 'oikode-ct-suite'),
		description: __('Upcoming events from ChurchTools as a card grid', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct',
		keywords: ['raster', 'grid', 'karten', 'termine', 'churchtools'],

		attributes: {
			limit: { type: 'number', default: 5 },
			columns: { type: 'number', default: 3 },
			archive: { type: 'boolean', default: false },
			date_mode: { type: 'string', default: 'now' },
			grid_style: { type: 'string', default: 'modern' },
			calendar: { type: 'string', default: '' },
			sort: { type: 'string', default: 'asc' },
			show_location: { type: 'boolean', default: true },
			show_time: { type: 'boolean', default: true },
			show_calendar: { type: 'boolean', default: true },
			show_services: { type: 'boolean', default: false },
			show_agenda: { type: 'boolean', default: false },
			show_image: { type: 'boolean', default: false },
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
			class: { type: 'string', default: '' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var state = UI.useInspectorState( 'layout_stil' );

			var einstellungenPanels = [
				UI.panel( __( 'Grid & style', 'oikode-ct-suite' ), 'layout_stil', state, [
					segControl( __( 'Columns', 'oikode-ct-suite' ), String( attributes.columns || 3 ), [
						{ label: '1', value: '1' },
						{ label: '2', value: '2' },
						{ label: '3', value: '3' },
						{ label: '4', value: '4' }
					], function ( v ) { setAttributes( { columns: parseInt( v, 10 ) } ); } ),
					segControl( __( 'Grid style', 'oikode-ct-suite' ), attributes.grid_style || 'modern', [
						{ label: __( 'Modern', 'oikode-ct-suite' ), value: 'modern' },
						{ label: __( 'Compact', 'oikode-ct-suite' ), value: 'compact' },
						{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
					], function ( v ) { setAttributes( { grid_style: v } ); } )
				], true ),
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
					attributes.grid_style !== 'minimal' && el( ToggleControl, {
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
					el( ToggleControl, {
						label: __( 'Calendar', 'oikode-ct-suite' ),
						checked: attributes.show_calendar,
						onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
					} ),
					attributes.grid_style !== 'minimal' && el( ToggleControl, {
						label: __( 'Services', 'oikode-ct-suite' ),
						checked: attributes.show_services,
						onChange: function ( v ) { setAttributes( { show_services: v } ); }
					} ),
					attributes.grid_style !== 'minimal' && el( ToggleControl, {
						label: __( 'Agenda', 'oikode-ct-suite' ),
						checked: attributes.show_agenda,
						onChange: function ( v ) { setAttributes( { show_agenda: v } ); },
						help: __( 'In the detail modal', 'oikode-ct-suite' )
					} ),
					attributes.grid_style !== 'minimal' && el( ToggleControl, {
						label: __( 'Description', 'oikode-ct-suite' ),
						checked: attributes.show_info,
						onChange: function ( v ) { setAttributes( { show_info: v } ); }
					} ),
					attributes.grid_style !== 'minimal' && attributes.show_info && el( TextControl, {
						label: __( 'Text length', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.info_chars,
						onChange: function ( v ) { setAttributes( { info_chars: parseInt( v, 10 ) || 0 } ); },
						min: 0,
						max: 2000,
						help: __( 'Max. characters incl. “…” at the end.', 'oikode-ct-suite' )
					} ),
					attributes.grid_style !== 'minimal' && attributes.show_info && el( SelectControl, {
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
					el( ToggleControl, {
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
					block: 'oikode-ct-suite/grid',
					attributes: attributes
				})
			);
		},

		save: function () {
			return null; // Dynamischer Block – Ausgabe serverseitig.
		}
	});
})();
