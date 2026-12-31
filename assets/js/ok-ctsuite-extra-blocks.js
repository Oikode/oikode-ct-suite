/**
 * oikode-ct-suite – Editor-UI für den Detail-Block:
 * oikode-ct-suite/event (Einzeltermin).
 * Serverseitige Vorschau via ServerSideRender.
 * Aufbau + Bausteine: ok-ctsuite-block-ui.js (wie die anderen Blöcke).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;
	var __ = wp.i18n.__;
	var blocks = okCtSuiteBlocks || {};

	var UI = window.OkCtSuiteBlockUI;
	var segControl = UI.segControl;
	var listAttr = UI.listAttr;

	var useServerSideRender = ServerSideRender && ServerSideRender.useServerSideRender;

	// SSR-Vorschau ohne Höhenkollaps: die ServerSideRender-Komponente zeigt
	// während des Refetches einen Platzhalter -> Block schrumpft -> Editor
	// springt zum Blockanfang. Der Hook behält die letzte Response, wir
	// zeigen sie (leicht abgedimmt) bis die neue da ist.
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

	/** Passt der Termin zu den gewählten Kalendern (ODER) und Tags (ODER)? */
	function eventMatches( e, attributes ) {
		var cals = listAttr( attributes.calendar );
		var tagSel = listAttr( attributes.tags );
		if ( cals.length && cals.indexOf( String( e.calendar ) ) === -1 ) {
			return false;
		}
		if ( tagSel.length ) {
			var et = ( e.tags || [] ).map( function ( t ) { return String( t ).toLowerCase(); } );
			var hit = tagSel.some( function ( t ) { return et.indexOf( String( t ).toLowerCase() ) !== -1; } );
			if ( ! hit ) {
				return false;
			}
		}
		return true;
	}

	/** Termin-Optionen, gefiltert nach Kalender-/Tag-Auswahl. */
	function eventOptions( attributes ) {
		attributes = attributes || {};
		var opts = [ { label: __( 'Automatic (next event)', 'oikode-ct-suite' ), value: '0' } ];
		( blocks.events || [] ).forEach( function ( e ) {
			if ( eventMatches( e, attributes ) ) {
				opts.push( { label: e.label, value: String( e.id ) } );
			}
		} );
		return opts;
	}

	/** Setzt id zurück, falls der gewählte Termin den neuen Filter nicht mehr erfüllt. */
	function resetIdIfFilteredOut( attributes, setAttributes, patch ) {
		var na = Object.assign( {}, attributes, patch );
		if ( attributes.id > 0 ) {
			var stillThere = ( blocks.events || [] ).some( function ( e ) {
				return String( e.id ) === String( attributes.id ) && eventMatches( e, na );
			} );
			if ( ! stillThere ) {
				patch.id = 0;
			}
		}
		setAttributes( patch );
	}

	var SORT_OPTS = [
		{ label: __( 'Ascending', 'oikode-ct-suite' ), value: 'asc' },
		{ label: __( 'Descending', 'oikode-ct-suite' ), value: 'desc' }
	];
	var DATE_OPTS = [
		{ label: __( 'Now', 'oikode-ct-suite' ), value: 'now' },
		{ label: __( 'Today 0:00', 'oikode-ct-suite' ), value: 'day' }
	];
	var EVENT_INFO_OPTS = [
		{ label: __( 'Direct', 'oikode-ct-suite' ), value: 'direct' },
		{ label: __( 'Icon', 'oikode-ct-suite' ), value: 'icon' },
		{ label: __( 'Tooltip', 'oikode-ct-suite' ), value: 'tooltip' },
		{ label: __( 'Click', 'oikode-ct-suite' ), value: 'click' },
		{ label: __( 'None', 'oikode-ct-suite' ), value: 'none' }
	];

	/** Anzeige-Panel: dieselben Toggles wie im Liste-Block. */
	function displayPanel( attributes, setAttributes, opts, state ) {
		opts = opts || {};
		var noExtras = attributes.style === 'minimal' || attributes.style === 'banner';
		var isMinimal = noExtras;
		var children = [];
		if ( ! isMinimal ) {
			children.push( el( ToggleControl, {
				label: __( 'Image', 'oikode-ct-suite' ),
				checked: attributes.show_image !== false,
				onChange: function ( v ) { setAttributes( { show_image: v } ); }
			} ) );
		}
		children.push(
			el( ToggleControl, {
				label: __( 'Time', 'oikode-ct-suite' ),
				checked: attributes.show_time !== false,
				onChange: function ( v ) { setAttributes( { show_time: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'End time', 'oikode-ct-suite' ),
				checked: !! attributes.time_range,
				onChange: function ( v ) { setAttributes( { time_range: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Location', 'oikode-ct-suite' ),
				checked: attributes.show_location !== false,
				onChange: function ( v ) { setAttributes( { show_location: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Calendar', 'oikode-ct-suite' ),
				checked: attributes.show_calendar !== false,
				onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
			} )
		);
		if ( ! isMinimal ) {
			children.push(
				el( ToggleControl, {
					label: __( 'Services', 'oikode-ct-suite' ),
					checked: !! attributes.show_services,
					onChange: function ( v ) { setAttributes( { show_services: v } ); }
				} ),
				el( ToggleControl, {
					label: __( 'Agenda', 'oikode-ct-suite' ),
					checked: !! attributes.show_agenda,
					onChange: function ( v ) { setAttributes( { show_agenda: v } ); }
				} ),
				el( ToggleControl, {
					label: __( 'Description', 'oikode-ct-suite' ),
					checked: attributes.show_info !== false,
					onChange: function ( v ) { setAttributes( { show_info: v } ); }
				} )
			);
			if ( attributes.show_info !== false ) {
				children.push( el( TextControl, {
					label: __( 'Text length', 'oikode-ct-suite' ),
					type: 'number',
					value: attributes.info_chars,
					onChange: function ( v ) { setAttributes( { info_chars: parseInt( v, 10 ) || 0 } ); },
					min: 0,
					max: 2000,
					help: __( 'Max. characters incl. “…” at the end.', 'oikode-ct-suite' )
				} ) );
				children.push( el( SelectControl, {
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
				} ) );
			}
		}
		if ( opts.eventInfo ) {
			children.push( segControl( __( 'Event info', 'oikode-ct-suite' ),
				attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ),
				EVENT_INFO_OPTS,
				function ( v ) { setAttributes( { event_info: v } ); } ) );
		}
		return UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, children );
	}

	/** Inhalt-Panel: Termin-Auswahl (event). */
	function contentPanel( attributes, setAttributes, cfg, state ) {
		var children = [];
		if ( cfg.withIdPicker ) {
			children.push( el( SelectControl, {
				label: __( 'Event', 'oikode-ct-suite' ),
				help: __( 'Optional: “Automatic” = first match of the filters. Calendars/tags below as pre-filter.', 'oikode-ct-suite' ),
				value: String( attributes.id || 0 ),
				options: eventOptions( attributes ),
				onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
			} ) );
		}
		children.push(
			el( ToggleControl, {
				label: __( 'Archive', 'oikode-ct-suite' ),
				checked: !! attributes.archive,
				onChange: function ( v ) { setAttributes( { archive: v } ); }
			} ),
			segControl( __( 'Time range', 'oikode-ct-suite' ), attributes.date_mode || 'now', DATE_OPTS,
				function ( v ) { setAttributes( { date_mode: v } ); } ),
			segControl( __( 'Sorting', 'oikode-ct-suite' ), attributes.sort || 'asc', SORT_OPTS,
				function ( v ) { setAttributes( { sort: v } ); } )
		);
		return UI.panel( __( 'Content', 'oikode-ct-suite' ), 'inhalt', state, children );
	}

	/** Gemeinsame edit()-Funktion für den Detail-Block. */
	function makeEdit( cfg ) {
		return function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var state = UI.useInspectorState( 'stil' );

			// Filter-Checkboxen setzen id zurück, falls der Termin nicht mehr passt.
			var filterSetAttributes = function ( patch ) {
				resetIdIfFilteredOut( attributes, setAttributes, patch );
			};

			var einstellungenPanels = [
				UI.panel( __( 'Style', 'oikode-ct-suite' ), 'stil', state, [
					segControl( __( 'Style', 'oikode-ct-suite' ), attributes.style, cfg.styleOptions,
						function ( v ) { setAttributes( { style: v } ); } )
				], true ),
				contentPanel( attributes, setAttributes, cfg, state ),
				displayPanel( attributes, setAttributes, { eventInfo: cfg.eventInfo }, state ),
				UI.filterPanel(
					attributes,
					filterSetAttributes,
					state.openPanel === 'filter',
					function ( isOpen ) { state.setOpenPanel( isOpen ? 'filter' : '' ); },
					null,
					__( 'No selection = all synced calendars. Tags: OR filter. Used as pre-filter for the event selection.', 'oikode-ct-suite' )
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

			return el( 'div', blockProps,
				el( InspectorControls, {},
					UI.inspector( state, einstellungenPanels, designPanels )
				),
				el( SSR, {
					block: cfg.name,
					attributes: attributes
				} )
			);
		};
	}

	function detailBlock( name, title, icon, attributes, cfg ) {
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: title,
			icon: icon,
			category: 'oikode-ct',
			attributes: attributes,
			edit: makeEdit( Object.assign( { name: name }, cfg ) ),
			save: function () { return null; }
		} );
	}

	var commonAttrs = {
		calendar: { type: 'string', default: '' },
		tags: { type: 'string', default: '' },
		sort: { type: 'string', default: 'asc' },
		archive: { type: 'boolean', default: false },
		date_mode: { type: 'string', default: 'now' },
		show_location: { type: 'boolean', default: true },
		show_time: { type: 'boolean', default: true },
		show_calendar: { type: 'boolean', default: true },
		show_services: { type: 'boolean', default: false },
		show_agenda: { type: 'boolean', default: false },
		show_image: { type: 'boolean', default: true },
		show_info: { type: 'boolean', default: true },
		info_chars: { type: 'number', default: 0 },
		info_source: { type: 'string', default: '' }, // '' = Standard (both) | appointment | event | both | auto
		time_range: { type: 'boolean', default: false },
		color_primary: { type: 'string', default: '' },
		color_text: { type: 'string', default: '' },
		color_bg: { type: 'string', default: '' },
		radius: { type: 'number', default: 0 },
		custom_css: { type: 'string', default: '' },
		class: { type: 'string', default: '' },
		use_calendar_colors: { type: 'boolean', default: true },
		color_mode: { type: 'string', default: '' }
	};

	// Einzeltermin.
	detailBlock( 'oikode-ct-suite/event', __( 'ChurchTools: Event', 'oikode-ct-suite' ), 'calendar-alt',
		Object.assign( {}, commonAttrs, {
			id: { type: 'number', default: 0 },
			style: { type: 'string', default: 'card' }
		} ),
		{
			withIdPicker: true,
			withLimit: false,
			eventInfo: false,
			carousel: false,
			styleOptions: [
				{ label: __( 'Card', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Split (image left)', 'oikode-ct-suite' ), value: 'split' },
				{ label: __( 'Minimal (row)', 'oikode-ct-suite' ), value: 'minimal' }
			]
		} );

	// Countdown-Block.
	detailBlock( 'oikode-ct-suite/countdown', __( 'ChurchTools: Countdown', 'oikode-ct-suite' ), 'clock',
		Object.assign( {}, commonAttrs, {
			id: { type: 'number', default: 0 },
			style: { type: 'string', default: 'hero' }
		} ),
		{
			withIdPicker: true,
			withLimit: false,
			eventInfo: false,
			carousel: false,
			styleOptions: [
				{ label: __( 'Hero (full screen)', 'oikode-ct-suite' ), value: 'hero' },
				{ label: __( 'Card', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Rings (centered)', 'oikode-ct-suite' ), value: 'ring' },
				{ label: __( 'Split (image left)', 'oikode-ct-suite' ), value: 'split' },
				{ label: __( 'Banner (bar)', 'oikode-ct-suite' ), value: 'banner' },
				{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
			]
		} );

	// Ablauf/Agenda-Block: eigene, schlanke Inspector-UI (andere Attribut-Welt).
	( function () {
		var PanelBody = wp.components.PanelBody;
		var ColorPicker = wp.components.ColorPicker;

		wp.blocks.registerBlockType( 'oikode-ct-suite/agenda', {
			apiVersion: 3,
			title: __( 'ChurchTools: Agenda', 'oikode-ct-suite' ),
			icon: 'list-view',
			category: 'oikode-ct',
			supports: { inserter: ! blocks.modules || blocks.modules.agenda !== false },
			attributes: {
				event: { type: 'number', default: 0 },
				calendar: { type: 'string', default: '' },
				title: { type: 'string', default: '' },
				show_title: { type: 'boolean', default: true },
				show_times: { type: 'boolean', default: true },
				show_songs: { type: 'boolean', default: true },
				show_headers: { type: 'boolean', default: true },
				show_before: { type: 'boolean', default: false },
				show_note: { type: 'boolean', default: true },
				types: { type: 'string', default: '' },
				only: { type: 'string', default: '' },
				exclude: { type: 'string', default: '' },
				global_filter: { type: 'boolean', default: true },
				show_song_details: { type: 'boolean', default: false },
				show_duration: { type: 'boolean', default: false },
				color_primary: { type: 'string', default: '' },
				class: { type: 'string', default: '' }
			},
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();

				var eventOpts = [ { label: __( 'Automatic (next event with agenda)', 'oikode-ct-suite' ), value: 0 } ];
				( blocks.events || [] ).forEach( function ( e ) {
					eventOpts.push( { label: e.label, value: e.id } );
				} );

				var calOpts = [ { label: __( 'All calendars', 'oikode-ct-suite' ), value: '' } ];
				( blocks.calendars || [] ).forEach( function ( c ) {
					calOpts.push( { label: c.label, value: String( c.value !== undefined ? c.value : c.id ) } );
				} );

				return el( 'div', blockProps,
					el( InspectorControls, {},
						el( PanelBody, { title: __( 'Event', 'oikode-ct-suite' ), initialOpen: true },
							el( SelectControl, {
								label: __( 'Event', 'oikode-ct-suite' ),
								value: attributes.event || 0,
								options: eventOpts,
								onChange: function ( v ) { setAttributes( { event: parseInt( v, 10 ) || 0 } ); },
								help: __( 'Only events with a synced agenda show content.', 'oikode-ct-suite' )
							} ),
							attributes.event === 0 ? el( SelectControl, {
								label: __( 'Calendar (for automatic selection)', 'oikode-ct-suite' ),
								value: attributes.calendar || '',
								options: calOpts,
								onChange: function ( v ) { setAttributes( { calendar: v } ); }
							} ) : null
						),
						el( PanelBody, { title: __( 'Display', 'oikode-ct-suite' ), initialOpen: true },
							el( ToggleControl, {
								label: __( 'Title row', 'oikode-ct-suite' ),
								checked: attributes.show_title !== false,
								onChange: function ( v ) { setAttributes( { show_title: v } ); }
							} ),
							attributes.show_title !== false ? el( TextControl, {
								label: __( 'Custom title (empty = event title)', 'oikode-ct-suite' ),
								value: attributes.title || '',
								onChange: function ( v ) { setAttributes( { title: v } ); }
							} ) : null,
							el( ToggleControl, {
								label: __( 'Times', 'oikode-ct-suite' ),
								checked: attributes.show_times !== false,
								onChange: function ( v ) { setAttributes( { show_times: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Highlight songs', 'oikode-ct-suite' ),
								checked: attributes.show_songs !== false,
								onChange: function ( v ) { setAttributes( { show_songs: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Subheadings', 'oikode-ct-suite' ),
								checked: attributes.show_headers !== false,
								onChange: function ( v ) { setAttributes( { show_headers: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Before the service (rehearsal etc.)', 'oikode-ct-suite' ),
								checked: !! attributes.show_before,
								onChange: function ( v ) { setAttributes( { show_before: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Notes', 'oikode-ct-suite' ),
								checked: attributes.show_note !== false,
								onChange: function ( v ) { setAttributes( { show_note: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Song details (author · copyright · CCLI)', 'oikode-ct-suite' ),
								checked: !! attributes.show_song_details,
								onChange: function ( v ) { setAttributes( { show_song_details: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Duration of items', 'oikode-ct-suite' ),
								help: __( 'Only visible when durations are maintained in ChurchTools.', 'oikode-ct-suite' ),
								checked: !! attributes.show_duration,
								onChange: function ( v ) { setAttributes( { show_duration: v } ); }
							} )
						),
						el( PanelBody, { title: __( 'Excerpt (filter)', 'oikode-ct-suite' ), initialOpen: false },
							( function () {
								var typeList = ( attributes.types || '' ).split( ',' ).map( function ( t ) { return t.trim(); } ).filter( Boolean );
								var typeToggle = function ( slug, label ) {
									return el( ToggleControl, {
										label: label,
										checked: typeList.length === 0 || typeList.indexOf( slug ) !== -1,
										onChange: function ( v ) {
											var cur = typeList.length === 0 ? [ 'header', 'text', 'song' ] : typeList.slice();
											if ( v && cur.indexOf( slug ) === -1 ) { cur.push( slug ); }
											if ( ! v ) { cur = cur.filter( function ( t ) { return t !== slug; } ); }
											setAttributes( { types: cur.length === 3 ? '' : cur.join( ',' ) } );
										}
									} );
								};
								return el( 'div', {},
									el( 'p', { className: 'components-base-control__label', style: { marginBottom: '4px' } }, __( 'Item types', 'oikode-ct-suite' ) ),
									typeToggle( 'header', __( 'Headings', 'oikode-ct-suite' ) ),
									typeToggle( 'text', __( 'Texts', 'oikode-ct-suite' ) ),
									typeToggle( 'song', __( 'Songs', 'oikode-ct-suite' ) ),
									el( TextControl, {
										label: __( 'Only titles containing … (comma-separated)', 'oikode-ct-suite' ),
										value: attributes.only || '',
										placeholder: __( 'e.g. sermon, reading', 'oikode-ct-suite' ),
										help: __( 'Substring search; “*” can be used as wildcard.', 'oikode-ct-suite' ),
										onChange: function ( v ) { setAttributes( { only: v } ); }
									} ),
									el( TextControl, {
										label: __( 'Exclude titles containing …', 'oikode-ct-suite' ),
										value: attributes.exclude || '',
										placeholder: __( 'e.g. band rehearsal, time:', 'oikode-ct-suite' ),
										onChange: function ( v ) { setAttributes( { exclude: v } ); }
									} ),
									el( ToggleControl, {
										label: __( 'Apply global allowlist', 'oikode-ct-suite' ),
										help: __( 'Off = show all synced items (only for internal pages).', 'oikode-ct-suite' ),
										checked: attributes.global_filter !== false,
										onChange: function ( v ) { setAttributes( { global_filter: v } ); }
									} )
								);
							} )()
						),
						el( PanelBody, { title: __( 'Design', 'oikode-ct-suite' ), initialOpen: false },
							el( 'p', { className: 'components-base-control__label' }, __( 'Accent color (empty = default)', 'oikode-ct-suite' ) ),
							el( ColorPicker, {
								color: attributes.color_primary || '#1e3a5f',
								onChange: function ( v ) { setAttributes( { color_primary: v } ); },
								enableAlpha: false
							} ),
							el( TextControl, {
								label: __( 'CSS class', 'oikode-ct-suite' ),
								value: attributes.class || '',
								onChange: function ( v ) { setAttributes( { class: v } ); }
							} )
						)
					),
					el( SSR, {
						block: 'oikode-ct-suite/agenda',
						attributes: attributes
					} )
				);
			},
			save: function () { return null; }
		} );
	} )();

	// Gruppen-Block: Verzeichnis der freigegebenen Gruppen.
	( function () {
		var PanelBody = wp.components.PanelBody;
		var RangeControl = wp.components.RangeControl;

		wp.blocks.registerBlockType( 'oikode-ct-suite/groups', {
			apiVersion: 3,
			title: __( 'ChurchTools: Groups', 'oikode-ct-suite' ),
			icon: 'groups',
			category: 'oikode-ct',
			supports: { inserter: ! blocks.modules || blocks.modules.groups !== false },
			attributes: {
				ids: { type: 'string', default: '' },
				layout: { type: 'string', default: 'grid' },
				columns: { type: 'number', default: 3 },
				show_image: { type: 'boolean', default: true },
				show_note: { type: 'boolean', default: true },
				note_chars: { type: 'number', default: 160 },
				show_meeting: { type: 'boolean', default: true },
				show_leaders: { type: 'boolean', default: false },
				class: { type: 'string', default: '' }
			},
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();

				return el( 'div', blockProps,
					el( InspectorControls, {},
						el( PanelBody, { title: __( 'Selection', 'oikode-ct-suite' ), initialOpen: true },
							el( TextControl, {
								label: __( 'Only these group IDs (comma-separated, empty = all approved)', 'oikode-ct-suite' ),
								value: attributes.ids || '',
								onChange: function ( v ) { setAttributes( { ids: v } ); }
							} ),
							el( SelectControl, {
								label: __( 'Layout', 'oikode-ct-suite' ),
								value: attributes.layout || 'grid',
								options: [
									{ label: __( 'Grid', 'oikode-ct-suite' ), value: 'grid' },
									{ label: __( 'List', 'oikode-ct-suite' ), value: 'list' }
								],
								onChange: function ( v ) { setAttributes( { layout: v } ); }
							} ),
							( attributes.layout !== 'list' ) ? el( RangeControl, {
								label: __( 'Columns', 'oikode-ct-suite' ),
								value: attributes.columns || 3,
								min: 1,
								max: 4,
								onChange: function ( v ) { setAttributes( { columns: v } ); }
							} ) : null
						),
						el( PanelBody, { title: __( 'Display', 'oikode-ct-suite' ), initialOpen: true },
							el( ToggleControl, {
								label: __( 'Image', 'oikode-ct-suite' ),
								checked: attributes.show_image !== false,
								onChange: function ( v ) { setAttributes( { show_image: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Meeting time', 'oikode-ct-suite' ),
								checked: attributes.show_meeting !== false,
								onChange: function ( v ) { setAttributes( { show_meeting: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Description', 'oikode-ct-suite' ),
								checked: attributes.show_note !== false,
								onChange: function ( v ) { setAttributes( { show_note: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Leaders/contact persons', 'oikode-ct-suite' ),
								checked: attributes.show_leaders === true,
								onChange: function ( v ) { setAttributes( { show_leaders: v } ); }
							} ),
							attributes.show_note !== false ? el( TextControl, {
								label: __( 'Trim description to (chars, 0 = full)', 'oikode-ct-suite' ),
								type: 'number',
								value: attributes.note_chars,
								onChange: function ( v ) { setAttributes( { note_chars: Math.max( 0, parseInt( v, 10 ) || 0 ) } ); }
							} ) : null
						)
					),
					el( SSR, {
						block: 'oikode-ct-suite/groups',
						attributes: attributes
					} )
				);
			},
			save: function () { return null; }
		} );
	} )();

	// Preset-Block: rendert ein im Preset-Manager gespeichertes Attribut-Set.
	( function () {
		var PanelBody = wp.components.PanelBody;
		var presets = ( blocks && blocks.presets ) || [];

		wp.blocks.registerBlockType( 'oikode-ct-suite/preset', {
			apiVersion: 3,
			title: __( 'ChurchTools: Preset', 'oikode-ct-suite' ),
			icon: 'star-filled',
			category: 'oikode-ct',
			attributes: {
				preset: { type: 'string', default: '' },
				class: { type: 'string', default: '' }
			},
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();

				return el( 'div', blockProps,
					el( InspectorControls, {},
						el( PanelBody, { title: __( 'Preset', 'oikode-ct-suite' ), initialOpen: true },
							el( SelectControl, {
								label: __( 'Preset', 'oikode-ct-suite' ),
								value: attributes.preset || '',
								options: [ { label: __( '— Choose preset —', 'oikode-ct-suite' ), value: '' } ].concat(
									presets.map( function ( p ) { return { label: p.name, value: p.id }; } )
								),
								onChange: function ( v ) { setAttributes( { preset: v } ); }
							} ),
							presets.length === 0 ? el( 'p', { className: 'ok-form-description' },
								__( 'No presets yet – create them under ChurchTools → Shortcodes → Presets.', 'oikode-ct-suite' )
							) : null,
							el( TextControl, {
								label: __( 'Additional CSS class', 'oikode-ct-suite' ),
								value: attributes.class || '',
								onChange: function ( v ) { setAttributes( { class: v } ); }
							} )
						)
					),
					attributes.preset ? el( SSR, {
						block: 'oikode-ct-suite/preset',
						attributes: attributes
					} ) : el( 'p', { className: 'ok-form-description' },
						__( 'Choose a preset in the block settings.', 'oikode-ct-suite' )
					)
				);
			},
			save: function () { return null; }
		} );
	} )();

	// Beiträge-Blöcke: drei Views analog den Terminen – Liste (beitraege),
	// Grid (beitraege-grid) und Karussell (beitraege-carousel) – plus
	// Einzel-Teaser (beitrag). Gemeinsamer Inspector: Tabs „Einstellungen | Design".
	( function () {
		var RangeControl = wp.components.RangeControl;
		var CheckboxControl = wp.components.CheckboxControl;
		var PanelColorSettings = wp.blockEditor.PanelColorSettings;

		var RATIO_OPTS = [
			{ label: __( 'Original', 'oikode-ct-suite' ), value: '' },
			{ label: '16:9', value: '16x9' },
			{ label: '4:3', value: '4x3' },
			{ label: '1:1', value: '1x1' }
		];

		var sharedAttrs = {
			limit: { type: 'number', default: 6 },
			layout: { type: 'string', default: 'list' },
			columns: { type: 'number', default: 3 },
			group: { type: 'string', default: '' },
			offset: { type: 'number', default: 0 },
			order: { type: 'string', default: 'newest' },
			show_image: { type: 'boolean', default: true },
			image_ratio: { type: 'string', default: '' },
			show_date: { type: 'boolean', default: true },
			show_group: { type: 'boolean', default: false },
			show_excerpt: { type: 'boolean', default: true },
			excerpt_words: { type: 'number', default: 25 },
			read_more: { type: 'string', default: '' },
			pagination: { type: 'boolean', default: false },
			show_archive_link: { type: 'boolean', default: false },
			show_empty: { type: 'boolean', default: true },
			empty_text: { type: 'string', default: '' },
			color_primary: { type: 'string', default: '' },
			badge_source: { type: 'string', default: 'theme' },
			radius: { type: 'number', default: 0 },
			gap: { type: 'number', default: 0 },
			class: { type: 'string', default: '' }
		};

		function beitraegeAttrs( view ) {
			var attrs = Object.assign( {}, sharedAttrs );
			if ( 'grid' === view ) {
				attrs.layout = { type: 'string', default: 'grid' };
			}
			if ( 'carousel' === view ) {
				attrs.layout = { type: 'string', default: 'carousel' };
				attrs.carousel_autoplay = { type: 'number', default: 0 };
			}
			return attrs;
		}

		function beitraegeEdit( blockName, view ) {
			return function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();
				var state = UI.useInspectorState( 'auswahl' );
				var postGroups = ( blocks && blocks.post_groups ) || [];
				var selectedGroups = UI.listAttr( attributes.group );
				var isList = 'list' === ( 'base' === view ? ( attributes.layout || 'list' ) : view );

				var auswahl = [
					el( RangeControl, {
						label: __( 'Number of posts (0 = all)', 'oikode-ct-suite' ),
						value: attributes.limit,
						min: 0,
						max: 24,
						onChange: function ( v ) { setAttributes( { limit: v } ); }
					} ),
					UI.segControl( __( 'Sort', 'oikode-ct-suite' ), attributes.order || 'newest', [
						{ label: __( 'Newest', 'oikode-ct-suite' ), value: 'newest' },
						{ label: __( 'Oldest', 'oikode-ct-suite' ), value: 'oldest' }
					], function ( v ) { setAttributes( { order: v } ); } )
				];
				if ( 'base' === view ) {
					auswahl.push( UI.segControl( __( 'Layout', 'oikode-ct-suite' ), attributes.layout || 'list', [
						{ label: __( 'List', 'oikode-ct-suite' ), value: 'list' },
						{ label: __( 'Grid', 'oikode-ct-suite' ), value: 'grid' }
					], function ( v ) { setAttributes( { layout: v } ); } ) );
				}
				if ( 'grid' === view || 'carousel' === view || ( 'base' === view && 'grid' === ( attributes.layout || 'list' ) ) ) {
					auswahl.push( el( RangeControl, {
						label: 'carousel' === view ? __( 'Posts per view', 'oikode-ct-suite' ) : __( 'Columns', 'oikode-ct-suite' ),
						value: attributes.columns || 3,
						min: 1,
						max: 4,
						onChange: function ( v ) { setAttributes( { columns: v } ); }
					} ) );
				}
				if ( 'carousel' === view ) {
					auswahl.push( el( RangeControl, {
						label: __( 'Autoplay interval (seconds, 0 = off)', 'oikode-ct-suite' ),
						value: attributes.carousel_autoplay || 0,
						min: 0,
						max: 60,
						onChange: function ( v ) { setAttributes( { carousel_autoplay: Math.max( 0, Math.min( 60, parseInt( v, 10 ) || 0 ) ) } ); }
					} ) );
				}
				auswahl.push( el( TextControl, {
					label: __( 'Skip first posts (offset)', 'oikode-ct-suite' ),
					type: 'number',
					value: attributes.offset || 0,
					onChange: function ( v ) { setAttributes( { offset: Math.max( 0, parseInt( v, 10 ) || 0 ) } ); }
				} ) );

				var einstellungen = [
					UI.panel( __( 'Selection', 'oikode-ct-suite' ), 'auswahl', state, auswahl ),
					UI.panel( __( 'Filter', 'oikode-ct-suite' ), 'filter', state, [
						el( 'p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
							__( 'No selection = all groups.', 'oikode-ct-suite' )
						),
						postGroups.length ? postGroups.map( function ( g ) {
							return el( CheckboxControl, {
								key: g.value,
								label: g.label,
								checked: selectedGroups.indexOf( g.value ) !== -1,
								onChange: function ( checked ) {
									UI.toggleListAttr( attributes, setAttributes, 'group', g.value, checked );
								}
							} );
						} ) : el( 'p', { style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
							__( 'No CT groups synced.', 'oikode-ct-suite' )
						)
					] ),
					UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, [
						el( ToggleControl, {
							label: __( 'Image', 'oikode-ct-suite' ),
							checked: attributes.show_image !== false,
							onChange: function ( v ) { setAttributes( { show_image: v } ); }
						} ),
						attributes.show_image !== false ? el( SelectControl, {
							label: __( 'Image ratio', 'oikode-ct-suite' ),
							value: attributes.image_ratio || '',
							options: RATIO_OPTS,
							onChange: function ( v ) { setAttributes( { image_ratio: v } ); }
						} ) : null,
						el( ToggleControl, {
							label: __( 'Date', 'oikode-ct-suite' ),
							checked: attributes.show_date !== false,
							onChange: function ( v ) { setAttributes( { show_date: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Group', 'oikode-ct-suite' ),
							checked: attributes.show_group === true,
							onChange: function ( v ) { setAttributes( { show_group: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Excerpt', 'oikode-ct-suite' ),
							checked: attributes.show_excerpt !== false,
							onChange: function ( v ) { setAttributes( { show_excerpt: v } ); }
						} ),
						attributes.show_excerpt !== false ? el( TextControl, {
							label: __( 'Trim excerpt to (words, 0 = full)', 'oikode-ct-suite' ),
							type: 'number',
							value: attributes.excerpt_words,
							onChange: function ( v ) { setAttributes( { excerpt_words: Math.max( 0, parseInt( v, 10 ) || 0 ) } ); }
						} ) : null,
						el( TextControl, {
							label: __( 'Read-more link text (empty = default)', 'oikode-ct-suite' ),
							value: attributes.read_more || '',
							onChange: function ( v ) { setAttributes( { read_more: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Link to archive below the list', 'oikode-ct-suite' ),
							checked: attributes.show_archive_link === true,
							onChange: function ( v ) { setAttributes( { show_archive_link: v } ); }
						} )
					] ),
					'carousel' !== view ? UI.panel( __( 'Pagination', 'oikode-ct-suite' ), 'pagination', state, [
						el( ToggleControl, {
							label: __( 'Numbered pages', 'oikode-ct-suite' ),
							checked: attributes.pagination === true,
							onChange: function ( v ) { setAttributes( { pagination: v } ); }
						} ),
						attributes.pagination ? el( 'p', { style: { fontSize: '11px', color: '#666' } },
							__( 'Shows a numbered page navigation below the list (requires a post limit).', 'oikode-ct-suite' )
						) : null
					] ) : null,
					UI.panel( __( 'Empty list', 'oikode-ct-suite' ), 'empty', state, [
						el( ToggleControl, {
							label: __( 'Show notice when no posts', 'oikode-ct-suite' ),
							checked: attributes.show_empty !== false,
							onChange: function ( v ) { setAttributes( { show_empty: v } ); }
						} ),
						attributes.show_empty !== false ? el( TextControl, {
							label: __( 'Notice text (empty = default)', 'oikode-ct-suite' ),
							value: attributes.empty_text || '',
							onChange: function ( v ) { setAttributes( { empty_text: v } ); }
						} ) : null
					] )
				];

				var design = [
					el( PanelColorSettings, {
						title: __( 'Custom colors', 'oikode-ct-suite' ),
						initialOpen: true,
						colorSettings: [
							{
								value: attributes.color_primary,
								onChange: function ( v ) { setAttributes( { color_primary: v } ); },
								label: __( 'Accent color', 'oikode-ct-suite' )
							}
						]
					} ),
					UI.designPanel( __( 'Corners & spacing', 'oikode-ct-suite' ), 'radius', state,
						el( RangeControl, {
							label: __( 'Corner radius (px)', 'oikode-ct-suite' ),
							value: attributes.radius || 0,
							min: 0,
							max: 40,
							onChange: function ( v ) { setAttributes( { radius: v } ); }
						} ),
						el( RangeControl, {
							label: __( 'Card gap (px)', 'oikode-ct-suite' ),
							value: attributes.gap || 0,
							min: 0,
							max: 80,
							onChange: function ( v ) { setAttributes( { gap: v } ); }
						} )
					)
				];
				// Datums-Badge gibt's nur im Listen-Layout.
				if ( isList ) {
					design.push( UI.designPanel( __( 'Date badge', 'oikode-ct-suite' ), 'badge', state,
						el( SelectControl, {
							label: __( 'Badge color', 'oikode-ct-suite' ),
							value: attributes.badge_source || 'theme',
							options: [
								{ label: __( 'Theme color', 'oikode-ct-suite' ), value: 'theme' },
								{ label: __( 'CT group color', 'oikode-ct-suite' ), value: 'group' }
							],
							onChange: function ( v ) { setAttributes( { badge_source: v } ); }
						} )
					) );
				}

				return el( 'div', blockProps,
					el( InspectorControls, {}, UI.inspector( state, einstellungen, design ) ),
					el( SSR, {
						block: blockName,
						attributes: attributes
					} )
				);
			};
		}

		function registerBeitraege( name, title, icon, view ) {
			wp.blocks.registerBlockType( name, {
				apiVersion: 3,
				title: title,
				icon: icon,
				category: 'oikode-ct-beitraege',
				supports: { inserter: ! blocks.modules || blocks.modules.posts !== false },
				attributes: beitraegeAttrs( view ),
				edit: beitraegeEdit( name, view ),
				save: function () { return null; }
			} );
		}

		registerBeitraege( 'oikode-ct-suite/beitraege', __( 'ChurchTools: Posts List', 'oikode-ct-suite' ), 'list-view', 'base' );
		registerBeitraege( 'oikode-ct-suite/beitraege-grid', __( 'ChurchTools: Posts Grid', 'oikode-ct-suite' ), 'grid-view', 'grid' );
		registerBeitraege( 'oikode-ct-suite/beitraege-carousel', __( 'ChurchTools: Posts Carousel', 'oikode-ct-suite' ), 'slides', 'carousel' );

		// Einzel-Teaser: ein ausgewählter Beitrag (oder neuester) als große Karte.
		wp.blocks.registerBlockType( 'oikode-ct-suite/beitrag', {
			apiVersion: 3,
			title: __( 'ChurchTools: Post', 'oikode-ct-suite' ),
			icon: 'media-text',
			category: 'oikode-ct-beitraege',
			supports: { inserter: ! blocks.modules || blocks.modules.posts !== false },
			attributes: {
				id: { type: 'number', default: 0 },
				group: { type: 'string', default: '' },
				show_image: { type: 'boolean', default: true },
				image_ratio: { type: 'string', default: '16x9' },
				show_date: { type: 'boolean', default: true },
				show_group: { type: 'boolean', default: true },
				show_excerpt: { type: 'boolean', default: true },
				excerpt_words: { type: 'number', default: 55 },
				read_more: { type: 'string', default: '' },
				color_primary: { type: 'string', default: '' },
				radius: { type: 'number', default: 0 },
				class: { type: 'string', default: '' }
			},
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();
				var state = UI.useInspectorState( 'auswahl' );
				var postOpts = [ { label: __( 'Automatic (newest post)', 'oikode-ct-suite' ), value: '0' } ]
					.concat( ( blocks && blocks.posts ) || [] );
				var postGroups = ( blocks && blocks.post_groups ) || [];

				var einstellungen = [
					UI.panel( __( 'Selection', 'oikode-ct-suite' ), 'auswahl', state, [
						el( SelectControl, {
							label: __( 'Post', 'oikode-ct-suite' ),
							value: String( attributes.id || 0 ),
							options: postOpts,
							onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
						} ),
						( attributes.id || 0 ) === 0 ? el( SelectControl, {
							label: __( 'Only from group (optional)', 'oikode-ct-suite' ),
							value: attributes.group || '',
							options: [ { label: __( 'All groups', 'oikode-ct-suite' ), value: '' } ].concat( postGroups ),
							onChange: function ( v ) { setAttributes( { group: v } ); }
						} ) : null
					] ),
					UI.panel( __( 'Display', 'oikode-ct-suite' ), 'anzeige', state, [
						el( ToggleControl, {
							label: __( 'Image', 'oikode-ct-suite' ),
							checked: attributes.show_image !== false,
							onChange: function ( v ) { setAttributes( { show_image: v } ); }
						} ),
						attributes.show_image !== false ? el( SelectControl, {
							label: __( 'Image ratio', 'oikode-ct-suite' ),
							value: attributes.image_ratio || '16x9',
							options: RATIO_OPTS,
							onChange: function ( v ) { setAttributes( { image_ratio: v } ); }
						} ) : null,
						el( ToggleControl, {
							label: __( 'Date', 'oikode-ct-suite' ),
							checked: attributes.show_date !== false,
							onChange: function ( v ) { setAttributes( { show_date: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Group', 'oikode-ct-suite' ),
							checked: attributes.show_group !== false,
							onChange: function ( v ) { setAttributes( { show_group: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Excerpt', 'oikode-ct-suite' ),
							checked: attributes.show_excerpt !== false,
							onChange: function ( v ) { setAttributes( { show_excerpt: v } ); }
						} ),
						attributes.show_excerpt !== false ? el( TextControl, {
							label: __( 'Trim excerpt to (words, 0 = full)', 'oikode-ct-suite' ),
							type: 'number',
							value: attributes.excerpt_words,
							onChange: function ( v ) { setAttributes( { excerpt_words: Math.max( 0, parseInt( v, 10 ) || 0 ) } ); }
						} ) : null,
						el( TextControl, {
							label: __( 'Read-more link text (empty = default)', 'oikode-ct-suite' ),
							value: attributes.read_more || '',
							onChange: function ( v ) { setAttributes( { read_more: v } ); }
						} )
					] )
				];

				var design = [
					el( PanelColorSettings, {
						title: __( 'Custom colors', 'oikode-ct-suite' ),
						initialOpen: true,
						colorSettings: [
							{
								value: attributes.color_primary,
								onChange: function ( v ) { setAttributes( { color_primary: v } ); },
								label: __( 'Accent color', 'oikode-ct-suite' )
							}
						]
					} ),
					UI.designPanel( __( 'Corners', 'oikode-ct-suite' ), 'radius', state,
						el( RangeControl, {
							label: __( 'Corner radius (px)', 'oikode-ct-suite' ),
							value: attributes.radius || 0,
							min: 0,
							max: 40,
							onChange: function ( v ) { setAttributes( { radius: v } ); }
						} )
					)
				];

				return el( 'div', blockProps,
					el( InspectorControls, {}, UI.inspector( state, einstellungen, design ) ),
					el( SSR, {
						block: 'oikode-ct-suite/beitrag',
						attributes: attributes
					} )
				);
			},
			save: function () { return null; }
		} );
	} )();


} )( window.wp );
