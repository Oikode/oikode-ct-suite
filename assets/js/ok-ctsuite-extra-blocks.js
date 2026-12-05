/**
 * oikode-ct-suite – Editor-UI für die Detail-Blöcke:
 * oikode-ct-suite/event, /countdown, /carousel.
 * Serverseitige Vorschau via ServerSideRender.
 * Aufbau spiegelt den „ChurchTools: Liste"-Block (Tabs, Panels, Segment-Controls).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var Button = wp.components.Button;
	var ButtonGroup = wp.components.ButtonGroup;
	var ToggleControl = wp.components.ToggleControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var blocks = okCtSuiteBlocks || {};

	var calendars = blocks.calendars || [];
	var tags = blocks.tags || [];

	// Kompakte Segment-Auswahl (wie im Liste-Block).
	function segControl( label, value, options, onChange ) {
		return el( 'div', { className: 'okcts-seg' },
			el( 'span', { className: 'okcts-seg-label' }, label ),
			el( ButtonGroup, {},
				options.map( function ( o ) {
					var active = value === o.value;
					return el( Button, {
						key: String( o.value ),
						size: 'small',
						isPrimary: active,
						isDefault: !active,
						onClick: function () { if ( ! active ) { onChange( o.value ); } }
					}, o.label );
				} )
			)
		);
	}

	function listAttr( v ) {
		return String( v || '' ).split( ',' ).map( function ( s ) { return s.trim(); } ).filter( Boolean );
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

	/** Filter-Panel: Kalender- + Tag-Checkboxen (Multi, wie im Liste-Block). */
	function filterPanel( attributes, setAttributes ) {
		var selected = listAttr( attributes.calendar );
		var selectedTags = listAttr( attributes.tags );

		function toggleIn( attr, value, checked ) {
			var next = listAttr( attributes[ attr ] );
			var idx = next.indexOf( value );
			if ( checked && idx === -1 ) {
				next.push( value );
			} else if ( ! checked && idx !== -1 ) {
				next.splice( idx, 1 );
			}
			var patch = {};
			patch[ attr ] = next.join( ',' );
			resetIdIfFilteredOut( attributes, setAttributes, patch );
		}

		var calendarControls = calendars.length
			? calendars.map( function ( cal ) {
				return el( CheckboxControl, {
					key: cal.value,
					label: cal.label,
					checked: selected.indexOf( cal.value ) !== -1,
					onChange: function ( checked ) { toggleIn( 'calendar', cal.value, checked ); }
				} );
			} )
			: [ el( 'p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
				__( 'Keine Kalender synchronisiert.', 'oikode-ct-suite' ) ) ];

		var tagControls = tags.length
			? tags.map( function ( tag ) {
				return el( CheckboxControl, {
					key: tag.value,
					label: tag.label,
					checked: selectedTags.indexOf( tag.value ) !== -1,
					onChange: function ( checked ) { toggleIn( 'tags', tag.value, checked ); }
				} );
			} )
			: [ el( 'p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
				__( 'Keine Tags in den synchronisierten Terminen.', 'oikode-ct-suite' ) ) ];

		return el( PanelBody, { title: __( 'Filter', 'oikode-ct-suite' ), initialOpen: false },
			el( 'p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
				__( 'Keine Auswahl = alle synchronisierten Kalender. Tags: ODER-Filter.', 'oikode-ct-suite' )
			),
			calendarControls,
			el( 'p', { style: { fontSize: '11px', color: '#666', marginTop: '16px', marginBottom: '4px', fontWeight: 600 } },
				__( 'Tags', 'oikode-ct-suite' )
			),
			tagControls
		);
	}

	/** Anzeige-Panel: dieselben Toggles wie im Liste-Block. */
	function displayPanel( attributes, setAttributes, opts ) {
		opts = opts || {};
		var isMinimal = attributes.style === 'minimal';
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
		return el( PanelBody, { title: __( 'Anzeige', 'oikode-ct-suite' ), initialOpen: false }, children );
	}

	/** Inhalt-Panel: Termin-Auswahl (event/countdown) bzw. Anzahl (carousel). */
	function contentPanel( attributes, setAttributes, cfg ) {
		var children = [];
		if ( cfg.withIdPicker ) {
			children.push( el( SelectControl, {
				label: __( 'Termin', 'oikode-ct-suite' ),
				help: __( 'Optional: „Automatisch" = erster Treffer der Filter. Kalender/Tags oben als Vorfilter.', 'oikode-ct-suite' ),
				value: String( attributes.id || 0 ),
				options: eventOptions( attributes ),
				onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
			} ) );
		}
		if ( cfg.withLimit ) {
			children.push( el( TextControl, {
				label: __( 'Anzahl', 'oikode-ct-suite' ),
				type: 'number',
				value: attributes.limit,
				onChange: function ( v ) { setAttributes( { limit: Math.max( 1, Math.min( 50, parseInt( v, 10 ) || 1 ) ) } ); },
				min: 1,
				max: 50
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
		return el( PanelBody, { title: __( 'Inhalt', 'oikode-ct-suite' ), initialOpen: false }, children );
	}

	/** Karussell-Panel (nur Carousel-Block). */
	function carouselPanel( attributes, setAttributes ) {
		return el( PanelBody, { title: __( 'Karussell', 'oikode-ct-suite' ), initialOpen: false },
			el( TextControl, {
				label: __( 'Sichtbare Slides', 'oikode-ct-suite' ),
				type: 'number',
				value: attributes.slides,
				onChange: function ( v ) { setAttributes( { slides: Math.max( 1, Math.min( 4, parseInt( v, 10 ) || 1 ) ) } ); },
				min: 1,
				max: 4
			} ),
			el( ToggleControl, {
				label: __( 'Autoplay', 'oikode-ct-suite' ),
				checked: !! attributes.autoplay,
				onChange: function ( v ) { setAttributes( { autoplay: v } ); }
			} ),
			attributes.autoplay ? el( TextControl, {
				label: __( 'Autoplay-Intervall (ms)', 'oikode-ct-suite' ),
				type: 'number',
				value: attributes.autoplay_delay,
				onChange: function ( v ) { setAttributes( { autoplay_delay: Math.max( 1000, Math.min( 10000, parseInt( v, 10 ) || 5000 ) ) } ); },
				min: 1000,
				max: 10000
			} ) : null,
			el( ToggleControl, {
				label: __( 'Endlos (Loop)', 'oikode-ct-suite' ),
				checked: attributes.loop !== false,
				onChange: function ( v ) { setAttributes( { loop: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Pfeile', 'oikode-ct-suite' ),
				checked: attributes.arrows !== false,
				onChange: function ( v ) { setAttributes( { arrows: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Punkte', 'oikode-ct-suite' ),
				checked: attributes.dots !== false,
				onChange: function ( v ) { setAttributes( { dots: v } ); }
			} )
		);
	}

	/** Gemeinsame edit()-Funktion für alle drei Detail-Blöcke. */
	function makeEdit( cfg ) {
		return function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var tabState = useState( 'einstellungen' );
			var activeTab = tabState[0];
			var setActiveTab = tabState[1];
			var openPanelState = useState( 'stil' );
			var openPanel = openPanelState[0];
			var setOpenPanel = openPanelState[1];
			var openDesignPanelState = useState( 'farbmodus' );
			var openDesignPanel = openDesignPanelState[0];
			var setOpenDesignPanel = openDesignPanelState[1];

			var colorMode = attributes.color_mode
				|| ( attributes.use_calendar_colors ? 'calendar' : 'theme' );

			var tabs = [
				{ id: 'einstellungen', label: __( 'Einstellungen', 'oikode-ct-suite' ) },
				{ id: 'design', label: __( 'Design', 'oikode-ct-suite' ) }
			];

			var einstellungenPanels = [
				el( PanelBody, {
					title: __( 'Stil', 'oikode-ct-suite' ),
					initialOpen: true,
					opened: openPanel === 'stil',
					onToggle: function ( isOpen ) { setOpenPanel( isOpen ? 'stil' : '' ); }
				}, segControl( __( 'Stil', 'oikode-ct-suite' ), attributes.style, cfg.styleOptions,
					function ( v ) { setAttributes( { style: v } ); } ) ),
				contentPanel( attributes, setAttributes, cfg ),
				cfg.carousel ? carouselPanel( attributes, setAttributes ) : null,
				displayPanel( attributes, setAttributes, { eventInfo: cfg.eventInfo } ),
				filterPanel( attributes, setAttributes )
			];

			var designPanels = [
				el( PanelBody, {
					title: __( 'Farbmodus', 'oikode-ct-suite' ),
					initialOpen: true,
					opened: openDesignPanel === 'farbmodus',
					onToggle: function ( isOpen ) { setOpenDesignPanel( isOpen ? 'farbmodus' : '' ); }
				}, segControl( __( 'Farbe', 'oikode-ct-suite' ), colorMode, [
					{ label: __( 'Kalender', 'oikode-ct-suite' ), value: 'calendar' },
					{ label: __( 'Theme', 'oikode-ct-suite' ), value: 'theme' },
					{ label: __( 'Individuell', 'oikode-ct-suite' ), value: 'custom' }
				], function ( v ) { setAttributes( { color_mode: v } ); } ) ),
				'custom' === colorMode && el( PanelColorSettings, {
					title: __( 'Individuelle Farben', 'oikode-ct-suite' ),
					initialOpen: true,
					opened: openDesignPanel === 'individuelle_farben',
					onToggle: function ( isOpen ) { setOpenDesignPanel( isOpen ? 'individuelle_farben' : '' ); },
					colorSettings: [
						{
							value: attributes.color_primary,
							onChange: function ( v ) { setAttributes( { color_primary: v } ); },
							label: __( 'Akzentfarbe', 'oikode-ct-suite' )
						},
						{
							value: attributes.color_text,
							onChange: function ( v ) { setAttributes( { color_text: v } ); },
							label: __( 'Textfarbe', 'oikode-ct-suite' )
						},
						{
							value: attributes.color_bg,
							onChange: function ( v ) { setAttributes( { color_bg: v } ); },
							label: __( 'Hintergrund', 'oikode-ct-suite' )
						}
					]
				} ),
				el( PanelBody, {
					title: __( 'Design-Details', 'oikode-ct-suite' ),
					initialOpen: false,
					opened: openDesignPanel === 'design_details',
					onToggle: function ( isOpen ) { setOpenDesignPanel( isOpen ? 'design_details' : '' ); }
				},
					cfg.carousel ? el( TextControl, {
						label: __( 'Abstand', 'oikode-ct-suite' ),
						type: 'number',
						value: attributes.gap,
						onChange: function ( v ) { setAttributes( { gap: Math.max( 0, Math.min( 80, parseInt( v, 10 ) || 0 ) ) } ); },
						min: 0,
						max: 80
					} ) : null,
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
				)
			];

			return el( 'div', blockProps,
				el( InspectorControls, {},
					el( 'div', { className: 'okcts-block-inspector' },
						el( 'div', {
							className: 'okcts-block-tabs',
							style: {
								display: 'flex',
								borderBottom: '1px solid #c3c4c7',
								marginBottom: '16px'
							}
						},
							tabs.map( function ( t ) {
								var isActive = activeTab === t.id;
								return el( 'button', {
									key: t.id,
									type: 'button',
									onClick: function () { setActiveTab( t.id ); },
									style: {
										flex: '1',
										padding: '8px 4px',
										marginBottom: '-1px',
										background: 'none',
										border: 'none',
										borderBottom: '2px solid ' + ( isActive ? '#007cba' : 'transparent' ),
										color: isActive ? '#007cba' : '#50575e',
										fontSize: '13px',
										fontWeight: isActive ? 600 : 400,
										cursor: 'pointer'
									}
								}, t.label );
							} )
						),
						'einstellungen' === activeTab ? einstellungenPanels : designPanels
					)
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

	// Countdown.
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
				{ label: __( 'Hero (groß, Bild-Hintergrund)', 'oikode-ct-suite' ), value: 'hero' },
				{ label: __( 'Karte', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Minimal (Zeile)', 'oikode-ct-suite' ), value: 'minimal' }
			]
		} );

	// Karussell.
	// Kein id-Attribut (REST lehnt unbekannte Attribute sonst ab).
	detailBlock( 'oikode-ct-suite/carousel', __( 'ChurchTools: Karussell', 'oikode-ct-suite' ), 'slides',
		Object.assign( {}, commonAttrs, {
			limit: { type: 'number', default: 6 },
			slides: { type: 'number', default: 3 },
			style: { type: 'string', default: 'modern' },
			gap: { type: 'number', default: 0 },
			event_info: { type: 'string', default: '' },
			event_action: { type: 'string', default: '' },
			autoplay: { type: 'boolean', default: false },
			autoplay_delay: { type: 'number', default: 5000 },
			loop: { type: 'boolean', default: true },
			arrows: { type: 'boolean', default: true },
			dots: { type: 'boolean', default: true }
		} ),
		{
			withIdPicker: false,
			withLimit: true,
			eventInfo: true,
			carousel: true,
			styleOptions: [
				{ label: __( 'Modern', 'oikode-ct-suite' ), value: 'modern' },
				{ label: __( 'Kompakt', 'oikode-ct-suite' ), value: 'compact' },
				{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
			]
		} );
} )( window.wp );
