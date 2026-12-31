/**
 * oikode-ct-suite – Kalender-Block Editor-Script.
 * Registriert den Block oikode-ct-suite/calendar.
 * Gemeinsame UI-Bausteine: ok-ctsuite-block-ui.js.
 */

(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var ServerSideRender = wp.serverSideRender;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var TextareaControl = wp.components.TextareaControl;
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

	var blockIcon = el('svg', { viewBox: '0 0 24 24', xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24' },
		el('rect', { x: '3', y: '4', width: '18', height: '18', rx: '2', fill: 'none', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '16', y1: '2', x2: '16', y2: '6', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '8', y1: '2', x2: '8', y2: '6', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '3', y1: '10', x2: '21', y2: '10', stroke: 'currentColor', strokeWidth: '2' })
	);

	registerBlockType('oikode-ct-suite/calendar', {
		apiVersion: 3,
		title: __('ChurchTools: Calendar', 'oikode-ct-suite'),
		description: __('Month calendar with event badges.', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct',
		keywords: ['kalender', 'calendar', 'termine', 'churchtools'],

		attributes: {
			calendar: { type: 'string', default: '' },
			view: { type: 'string', default: 'month' },
			show_location: { type: 'boolean', default: true },
			show_map: { type: 'boolean', default: true },
			show_time: { type: 'boolean', default: true },
			info_icon: { type: 'boolean', default: true }, // veraltet → event_info
			event_info: { type: 'string', default: '' }, // tooltip | click | icon | none
			tags: { type: 'string', default: '' },
			show_filter: { type: 'boolean', default: false },
			show_calendar: { type: 'boolean', default: true },
			time_range: { type: 'boolean', default: false },
			show_services: { type: 'boolean', default: true },
			show_agenda: { type: 'boolean', default: false },
			info_source: { type: 'string', default: '' }, // '' = Standard (both) | appointment | event | both | auto
			color_mode: { type: 'string', default: '' },
			use_calendar_colors: { type: 'boolean', default: true },
			color_primary: { type: 'string', default: '' },
			color_text: { type: 'string', default: '' },
			color_bg: { type: 'string', default: '' },
			radius: { type: 'number', default: 0 },
			gap: { type: 'number', default: 0 },
			custom_css: { type: 'string', default: '' },
			class: { type: 'string', default: '' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = wp.blockEditor.useBlockProps();
			var state = UI.useInspectorState( 'filter' );

			var einstellungenPanels = [
				UI.filterPanel(
					attributes,
					setAttributes,
					state.openPanel === 'filter',
					function ( isOpen ) { state.setOpenPanel( isOpen ? 'filter' : '' ); },
					null,
					__( 'No selection = all synced calendars.', 'oikode-ct-suite' )
				),
				UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, [
					segControl( __( 'View', 'oikode-ct-suite' ), attributes.view || 'month', [
						{ label: __( 'Month', 'oikode-ct-suite' ), value: 'month' },
						{ label: __( 'Week', 'oikode-ct-suite' ), value: 'week' },
						{ label: __( 'Day', 'oikode-ct-suite' ), value: 'day' }
					], function ( v ) { setAttributes( { view: v } ); } ),
					el( ToggleControl, {
						label: __( 'Time', 'oikode-ct-suite' ),
						checked: attributes.show_time,
						onChange: function ( v ) { setAttributes( { show_time: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'End time', 'oikode-ct-suite' ),
						checked: !! attributes.time_range,
						onChange: function ( v ) { setAttributes( { time_range: v } ); },
						help: __( '“from – to” in badge/tooltip', 'oikode-ct-suite' )
					} ),
					el( ToggleControl, {
						label: __( 'Location', 'oikode-ct-suite' ),
						checked: attributes.show_location,
						onChange: function ( v ) { setAttributes( { show_location: v } ); }
					} ),
					// Karte wirkt nur im Detail-Modal — nur bei Klick/Icon sinnvoll.
					[ 'click', 'icon' ].indexOf( attributes.event_info || 'icon' ) !== -1 && el( ToggleControl, {
						label: __( 'Map (OpenStreetMap)', 'oikode-ct-suite' ),
						checked: attributes.show_map,
						onChange: function ( v ) { setAttributes( { show_map: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Calendar', 'oikode-ct-suite' ),
						checked: attributes.show_calendar !== false,
						onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Category filter', 'oikode-ct-suite' ),
						checked: !! attributes.show_filter,
						onChange: function ( v ) { setAttributes( { show_filter: v } ); },
						help: __( 'Collapsible bar so visitors can filter by calendar', 'oikode-ct-suite' )
					} ),
					el( ToggleControl, {
						label: __( 'Services', 'oikode-ct-suite' ),
						checked: attributes.show_services !== false,
						onChange: function ( v ) { setAttributes( { show_services: v } ); },
						help: __( 'In the detail modal', 'oikode-ct-suite' )
					} ),
					el( ToggleControl, {
						label: __( 'Agenda', 'oikode-ct-suite' ),
						checked: attributes.show_agenda === true,
						onChange: function ( v ) { setAttributes( { show_agenda: v } ); },
						help: __( 'In the detail modal', 'oikode-ct-suite' )
					} ),
					el( SelectControl, {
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
					segControl( __( 'Event info', 'oikode-ct-suite' ), attributes.event_info || 'icon', [
						{ label: __( 'Direct', 'oikode-ct-suite' ), value: 'direct' },
						{ label: __( 'Icon', 'oikode-ct-suite' ), value: 'icon' },
						{ label: __( 'Tooltip', 'oikode-ct-suite' ), value: 'tooltip' },
						{ label: __( 'Click', 'oikode-ct-suite' ), value: 'click' },
						{ label: __( 'None', 'oikode-ct-suite' ), value: 'none' }
					], function ( v ) { setAttributes( { event_info: v } ); } )
				] )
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
						onChange: function ( v ) { setAttributes( { gap: Math.max( 0, Math.min( 20, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 20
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
						placeholder: '.okcts-calendar-event { border-radius: 8px; }',
						help: __( 'Only for this block.', 'oikode-ct-suite' )
					} )
				] )
			];

			return el('div', blockProps,
				el(InspectorControls, {},
					UI.inspector( state, einstellungenPanels, designPanels )
				),
				el( SSR, {
					block: 'oikode-ct-suite/calendar',
					attributes: attributes
				})
			);
		},

		save: function () {
			return null;
		}
	});
})(window.wp);
