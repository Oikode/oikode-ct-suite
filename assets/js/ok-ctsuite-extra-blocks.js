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
		var opts = [ { label: __( 'Automatisch (nächster Termin)', 'oikode-ct-suite' ), value: '0' } ];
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
		{ label: __( 'Aufsteigend', 'oikode-ct-suite' ), value: 'asc' },
		{ label: __( 'Absteigend', 'oikode-ct-suite' ), value: 'desc' }
	];
	var DATE_OPTS = [
		{ label: __( 'Jetzt', 'oikode-ct-suite' ), value: 'now' },
		{ label: __( 'Heute 0:00', 'oikode-ct-suite' ), value: 'day' }
	];
	var EVENT_INFO_OPTS = [
		{ label: __( 'Direkt', 'oikode-ct-suite' ), value: 'direct' },
		{ label: __( 'Icon', 'oikode-ct-suite' ), value: 'icon' },
		{ label: __( 'Tooltip', 'oikode-ct-suite' ), value: 'tooltip' },
		{ label: __( 'Klick', 'oikode-ct-suite' ), value: 'click' },
		{ label: __( 'Keine', 'oikode-ct-suite' ), value: 'none' }
	];

	/** Anzeige-Panel: dieselben Toggles wie im Liste-Block. */
	function displayPanel( attributes, setAttributes, opts, state ) {
		opts = opts || {};
		var noExtras = attributes.style === 'minimal' || attributes.style === 'banner';
		var isMinimal = noExtras;
		var children = [];
		if ( ! isMinimal ) {
			children.push( el( ToggleControl, {
				label: __( 'Bild', 'oikode-ct-suite' ),
				checked: attributes.show_image !== false,
				onChange: function ( v ) { setAttributes( { show_image: v } ); }
			} ) );
		}
		children.push(
			el( ToggleControl, {
				label: __( 'Uhrzeit', 'oikode-ct-suite' ),
				checked: attributes.show_time !== false,
				onChange: function ( v ) { setAttributes( { show_time: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Endzeit', 'oikode-ct-suite' ),
				checked: !! attributes.time_range,
				onChange: function ( v ) { setAttributes( { time_range: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Ort', 'oikode-ct-suite' ),
				checked: attributes.show_location !== false,
				onChange: function ( v ) { setAttributes( { show_location: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Kalender', 'oikode-ct-suite' ),
				checked: attributes.show_calendar !== false,
				onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
			} )
		);
		if ( ! isMinimal ) {
			children.push(
				el( ToggleControl, {
					label: __( 'Dienste', 'oikode-ct-suite' ),
					checked: !! attributes.show_services,
					onChange: function ( v ) { setAttributes( { show_services: v } ); }
				} ),
				el( ToggleControl, {
					label: __( 'Beschreibung', 'oikode-ct-suite' ),
					checked: attributes.show_info !== false,
					onChange: function ( v ) { setAttributes( { show_info: v } ); }
				} )
			);
			if ( attributes.show_info !== false ) {
				children.push( el( TextControl, {
					label: __( 'Textlänge', 'oikode-ct-suite' ),
					type: 'number',
					value: attributes.info_chars,
					onChange: function ( v ) { setAttributes( { info_chars: parseInt( v, 10 ) || 0 } ); },
					min: 0,
					max: 2000,
					help: __( 'Max. Zeichen inkl. „…" am Ende.', 'oikode-ct-suite' )
				} ) );
			}
		}
		if ( opts.eventInfo ) {
			children.push( segControl( __( 'Event-Info', 'oikode-ct-suite' ),
				attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ),
				EVENT_INFO_OPTS,
				function ( v ) { setAttributes( { event_info: v } ); } ) );
		}
		return UI.panel( __( 'Anzeige', 'oikode-ct-suite' ), 'anzeige', state, children );
	}

	/** Inhalt-Panel: Termin-Auswahl (event). */
	function contentPanel( attributes, setAttributes, cfg, state ) {
		var children = [];
		if ( cfg.withIdPicker ) {
			children.push( el( SelectControl, {
				label: __( 'Termin', 'oikode-ct-suite' ),
				help: __( 'Optional: „Automatisch" = erster Treffer der Filter. Kalender/Tags unten als Vorfilter.', 'oikode-ct-suite' ),
				value: String( attributes.id || 0 ),
				options: eventOptions( attributes ),
				onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
			} ) );
		}
		children.push(
			el( ToggleControl, {
				label: __( 'Archiv', 'oikode-ct-suite' ),
				checked: !! attributes.archive,
				onChange: function ( v ) { setAttributes( { archive: v } ); }
			} ),
			segControl( __( 'Zeitbereich', 'oikode-ct-suite' ), attributes.date_mode || 'now', DATE_OPTS,
				function ( v ) { setAttributes( { date_mode: v } ); } ),
			segControl( __( 'Sortierung', 'oikode-ct-suite' ), attributes.sort || 'asc', SORT_OPTS,
				function ( v ) { setAttributes( { sort: v } ); } )
		);
		return UI.panel( __( 'Inhalt', 'oikode-ct-suite' ), 'inhalt', state, children );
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
				UI.panel( __( 'Stil', 'oikode-ct-suite' ), 'stil', state, [
					segControl( __( 'Stil', 'oikode-ct-suite' ), attributes.style, cfg.styleOptions,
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
					__( 'Keine Auswahl = alle synchronisierten Kalender. Tags: ODER-Filter. Als Vorfilter für die Termin-Auswahl.', 'oikode-ct-suite' )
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

			return el( 'div', blockProps,
				el( InspectorControls, {},
					UI.inspector( state, einstellungenPanels, designPanels )
				),
				el( ServerSideRender, {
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
			category: 'oikode-ct-suite',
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
		show_image: { type: 'boolean', default: true },
		show_info: { type: 'boolean', default: true },
		info_chars: { type: 'number', default: 0 },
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
	detailBlock( 'oikode-ct-suite/event', __( 'ChurchTools: Termin', 'oikode-ct-suite' ), 'calendar-alt',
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
				{ label: __( 'Karte', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Geteilt (Bild links)', 'oikode-ct-suite' ), value: 'split' },
				{ label: __( 'Minimal (Zeile)', 'oikode-ct-suite' ), value: 'minimal' }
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
				{ label: __( 'Hero (Vollbild)', 'oikode-ct-suite' ), value: 'hero' },
				{ label: __( 'Karte', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Ringe (zentriert)', 'oikode-ct-suite' ), value: 'ring' },
				{ label: __( 'Geteilt (Bild links)', 'oikode-ct-suite' ), value: 'split' },
				{ label: __( 'Banner (Leiste)', 'oikode-ct-suite' ), value: 'banner' },
				{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
			]
		} );

	// Ablauf/Agenda-Block: eigene, schlanke Inspector-UI (andere Attribut-Welt).
	( function () {
		var PanelBody = wp.components.PanelBody;
		var ColorPicker = wp.components.ColorPicker;

		wp.blocks.registerBlockType( 'oikode-ct-suite/agenda', {
			apiVersion: 3,
			title: __( 'ChurchTools: Ablauf', 'oikode-ct-suite' ),
			icon: 'list-view',
			category: 'oikode-ct-suite',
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

				var eventOpts = [ { label: __( 'Automatisch (nächster Termin mit Ablauf)', 'oikode-ct-suite' ), value: 0 } ];
				( blocks.events || [] ).forEach( function ( e ) {
					eventOpts.push( { label: e.label, value: e.id } );
				} );

				var calOpts = [ { label: __( 'Alle Kalender', 'oikode-ct-suite' ), value: '' } ];
				( blocks.calendars || [] ).forEach( function ( c ) {
					calOpts.push( { label: c.label, value: String( c.value !== undefined ? c.value : c.id ) } );
				} );

				return el( 'div', blockProps,
					el( InspectorControls, {},
						el( PanelBody, { title: __( 'Termin', 'oikode-ct-suite' ), initialOpen: true },
							el( SelectControl, {
								label: __( 'Termin', 'oikode-ct-suite' ),
								value: attributes.event || 0,
								options: eventOpts,
								onChange: function ( v ) { setAttributes( { event: parseInt( v, 10 ) || 0 } ); },
								help: __( 'Nur Termine mit synchronisierter Agenda zeigen Inhalt.', 'oikode-ct-suite' )
							} ),
							attributes.event === 0 ? el( SelectControl, {
								label: __( 'Kalender (bei automatischer Wahl)', 'oikode-ct-suite' ),
								value: attributes.calendar || '',
								options: calOpts,
								onChange: function ( v ) { setAttributes( { calendar: v } ); }
							} ) : null
						),
						el( PanelBody, { title: __( 'Anzeige', 'oikode-ct-suite' ), initialOpen: true },
							el( ToggleControl, {
								label: __( 'Titel-Zeile', 'oikode-ct-suite' ),
								checked: attributes.show_title !== false,
								onChange: function ( v ) { setAttributes( { show_title: v } ); }
							} ),
							attributes.show_title !== false ? el( TextControl, {
								label: __( 'Eigener Titel (leer = Termin-Titel)', 'oikode-ct-suite' ),
								value: attributes.title || '',
								onChange: function ( v ) { setAttributes( { title: v } ); }
							} ) : null,
							el( ToggleControl, {
								label: __( 'Uhrzeiten', 'oikode-ct-suite' ),
								checked: attributes.show_times !== false,
								onChange: function ( v ) { setAttributes( { show_times: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Lieder hervorheben', 'oikode-ct-suite' ),
								checked: attributes.show_songs !== false,
								onChange: function ( v ) { setAttributes( { show_songs: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Zwischenüberschriften', 'oikode-ct-suite' ),
								checked: attributes.show_headers !== false,
								onChange: function ( v ) { setAttributes( { show_headers: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Vor dem Gottesdienst (Probe etc.)', 'oikode-ct-suite' ),
								checked: !! attributes.show_before,
								onChange: function ( v ) { setAttributes( { show_before: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Notizen', 'oikode-ct-suite' ),
								checked: attributes.show_note !== false,
								onChange: function ( v ) { setAttributes( { show_note: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Lied-Details (Autor · Copyright · CCLI)', 'oikode-ct-suite' ),
								checked: !! attributes.show_song_details,
								onChange: function ( v ) { setAttributes( { show_song_details: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Dauer der Einträge', 'oikode-ct-suite' ),
								help: __( 'Nur sichtbar, wenn Dauern in ChurchTools gepflegt sind.', 'oikode-ct-suite' ),
								checked: !! attributes.show_duration,
								onChange: function ( v ) { setAttributes( { show_duration: v } ); }
							} )
						),
						el( PanelBody, { title: __( 'Ausschnitt (Filter)', 'oikode-ct-suite' ), initialOpen: false },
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
									el( 'p', { className: 'components-base-control__label', style: { marginBottom: '4px' } }, __( 'Eintrags-Typen', 'oikode-ct-suite' ) ),
									typeToggle( 'header', __( 'Überschriften', 'oikode-ct-suite' ) ),
									typeToggle( 'text', __( 'Texte', 'oikode-ct-suite' ) ),
									typeToggle( 'song', __( 'Lieder', 'oikode-ct-suite' ) ),
									el( TextControl, {
										label: __( 'Nur Titel mit … (kommasepariert)', 'oikode-ct-suite' ),
										value: attributes.only || '',
										placeholder: __( 'z. B. Predigt, Lesung', 'oikode-ct-suite' ),
										help: __( 'Teilstring-Suche; „*" als Platzhalter möglich.', 'oikode-ct-suite' ),
										onChange: function ( v ) { setAttributes( { only: v } ); }
									} ),
									el( TextControl, {
										label: __( 'Titel ausschließen …', 'oikode-ct-suite' ),
										value: attributes.exclude || '',
										placeholder: __( 'z. B. Musikprobe, Zeit:', 'oikode-ct-suite' ),
										onChange: function ( v ) { setAttributes( { exclude: v } ); }
									} ),
									el( ToggleControl, {
										label: __( 'Globale Freigabeliste anwenden', 'oikode-ct-suite' ),
										help: __( 'Aus = alle synchronisierten Einträge zeigen (nur für interne Seiten).', 'oikode-ct-suite' ),
										checked: attributes.global_filter !== false,
										onChange: function ( v ) { setAttributes( { global_filter: v } ); }
									} )
								);
							} )()
						),
						el( PanelBody, { title: __( 'Design', 'oikode-ct-suite' ), initialOpen: false },
							el( 'p', { className: 'components-base-control__label' }, __( 'Akzentfarbe (leer = Standard)', 'oikode-ct-suite' ) ),
							el( ColorPicker, {
								color: attributes.color_primary || '#1e3a5f',
								onChange: function ( v ) { setAttributes( { color_primary: v } ); },
								enableAlpha: false
							} ),
							el( TextControl, {
								label: __( 'CSS-Klasse', 'oikode-ct-suite' ),
								value: attributes.class || '',
								onChange: function ( v ) { setAttributes( { class: v } ); }
							} )
						)
					),
					el( ServerSideRender, {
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
			title: __( 'ChurchTools: Gruppen', 'oikode-ct-suite' ),
			icon: 'groups',
			category: 'oikode-ct-suite',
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
						el( PanelBody, { title: __( 'Auswahl', 'oikode-ct-suite' ), initialOpen: true },
							el( TextControl, {
								label: __( 'Nur diese Gruppen-IDs (kommasepariert, leer = alle freigegebenen)', 'oikode-ct-suite' ),
								value: attributes.ids || '',
								onChange: function ( v ) { setAttributes( { ids: v } ); }
							} ),
							el( SelectControl, {
								label: __( 'Layout', 'oikode-ct-suite' ),
								value: attributes.layout || 'grid',
								options: [
									{ label: __( 'Raster', 'oikode-ct-suite' ), value: 'grid' },
									{ label: __( 'Liste', 'oikode-ct-suite' ), value: 'list' }
								],
								onChange: function ( v ) { setAttributes( { layout: v } ); }
							} ),
							( attributes.layout !== 'list' ) ? el( RangeControl, {
								label: __( 'Spalten', 'oikode-ct-suite' ),
								value: attributes.columns || 3,
								min: 1,
								max: 4,
								onChange: function ( v ) { setAttributes( { columns: v } ); }
							} ) : null
						),
						el( PanelBody, { title: __( 'Anzeige', 'oikode-ct-suite' ), initialOpen: true },
							el( ToggleControl, {
								label: __( 'Bild', 'oikode-ct-suite' ),
								checked: attributes.show_image !== false,
								onChange: function ( v ) { setAttributes( { show_image: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Treffzeit', 'oikode-ct-suite' ),
								checked: attributes.show_meeting !== false,
								onChange: function ( v ) { setAttributes( { show_meeting: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Beschreibung', 'oikode-ct-suite' ),
								checked: attributes.show_note !== false,
								onChange: function ( v ) { setAttributes( { show_note: v } ); }
							} ),
							el( ToggleControl, {
								label: __( 'Leiter/Kontaktpersonen', 'oikode-ct-suite' ),
								checked: attributes.show_leaders === true,
								onChange: function ( v ) { setAttributes( { show_leaders: v } ); }
							} ),
							attributes.show_note !== false ? el( TextControl, {
								label: __( 'Beschreibung kürzen auf (Zeichen, 0 = voll)', 'oikode-ct-suite' ),
								type: 'number',
								value: attributes.note_chars,
								onChange: function ( v ) { setAttributes( { note_chars: Math.max( 0, parseInt( v, 10 ) || 0 ) } ); }
							} ) : null
						)
					),
					el( ServerSideRender, {
						block: 'oikode-ct-suite/groups',
						attributes: attributes
					} )
				);
			},
			save: function () { return null; }
		} );
	} )();
} )( window.wp );
