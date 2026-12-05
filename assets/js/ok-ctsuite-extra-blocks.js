/**
 * oikode-ct-suite – Editor-UI für die Detail-Blöcke:
 * oikode-ct-suite/event, /countdown, /carousel.
 * Serverseitige Vorschau via ServerSideRender.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var RangeControl = wp.components.RangeControl;
	var ServerSideRender = wp.serverSideRender;
	var __ = wp.i18n.__;
	var blocks = okCtSuiteBlocks || {};

	function calendarsOptions() {
		var opts = [ { label: __( 'Alle Kalender', 'oikode-ct-suite' ), value: '' } ];
		( blocks.calendars || [] ).forEach( function ( c ) {
			opts.push( { label: c.name, value: String( c.id ) } );
		} );
		return opts;
	}

	function tagsOptions() {
		var opts = [ { label: __( 'Alle Tags', 'oikode-ct-suite' ), value: '' } ];
		( blocks.tags || [] ).forEach( function ( t ) {
			opts.push( { label: t, value: t } );
		} );
		return opts;
	}

	/** Passt der Termin zum gewählten Kalender-/Tag-Filter? */
	function eventMatches( e, attributes ) {
		var cal = attributes.calendar || '';
		var tag = attributes.tags || '';
		if ( cal && String( e.calendar ) !== String( cal ) ) {
			return false;
		}
		if ( tag && ( e.tags || [] ).map( function ( t ) { return String( t ).toLowerCase(); } ).indexOf( String( tag ).toLowerCase() ) === -1 ) {
			return false;
		}
		return true;
	}

	/** Termin-Optionen, gefiltert nach Kalender/Tag-Auswahl. */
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
		{ label: __( 'Aufsteigend (nächste zuerst)', 'oikode-ct-suite' ), value: 'asc' },
		{ label: __( 'Absteigend', 'oikode-ct-suite' ), value: 'desc' }
	];
	var DATE_OPTS = [
		{ label: __( 'Ab jetzt', 'oikode-ct-suite' ), value: 'now' },
		{ label: __( 'Ab heute (ganzer Tag)', 'oikode-ct-suite' ), value: 'day' }
	];
	var COLOR_OPTS = [
		{ label: __( 'Automatisch (Kalenderfarben)', 'oikode-ct-suite' ), value: '' },
		{ label: __( 'Kalenderfarben', 'oikode-ct-suite' ), value: 'calendar' },
		{ label: __( 'Theme-Farben', 'oikode-ct-suite' ), value: 'theme' },
		{ label: __( 'Benutzerdefiniert', 'oikode-ct-suite' ), value: 'custom' }
	];

	/** Gemeinsame Filter-Controls (Kalender, Tags, Sortierung, Zeitraum). */
	function filterControls( attributes, setAttributes ) {
		return el( PanelBody, { title: __( 'Filter', 'oikode-ct-suite' ), initialOpen: true },
			el( SelectControl, {
				label: __( 'Kalender', 'oikode-ct-suite' ),
				value: attributes.calendar || '',
				options: calendarsOptions(),
				onChange: function ( v ) { resetIdIfFilteredOut( attributes, setAttributes, { calendar: v } ); }
			} ),
			el( SelectControl, {
				label: __( 'Tags', 'oikode-ct-suite' ),
				value: attributes.tags || '',
				options: tagsOptions(),
				onChange: function ( v ) { resetIdIfFilteredOut( attributes, setAttributes, { tags: v } ); }
			} ),
			el( SelectControl, {
				label: __( 'Sortierung', 'oikode-ct-suite' ),
				value: attributes.sort || 'asc',
				options: SORT_OPTS,
				onChange: function ( v ) { setAttributes( { sort: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Archiv (vergangene Termine)', 'oikode-ct-suite' ),
				checked: !! attributes.archive,
				onChange: function ( v ) { setAttributes( { archive: v } ); }
			} ),
			el( SelectControl, {
				label: __( 'Zeitraum', 'oikode-ct-suite' ),
				value: attributes.date_mode || 'now',
				options: DATE_OPTS,
				onChange: function ( v ) { setAttributes( { date_mode: v } ); }
			} )
		);
	}

	/** Gemeinsame Anzeige-Controls (Zeigen-Flags, Farben, CSS). */
	function displayControls( attributes, setAttributes, opts ) {
		opts = opts || {};
		var children = [
			el( ToggleControl, {
				label: __( 'Bild anzeigen', 'oikode-ct-suite' ),
				checked: attributes.show_image !== false,
				onChange: function ( v ) { setAttributes( { show_image: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Uhrzeit', 'oikode-ct-suite' ),
				checked: attributes.show_time !== false,
				onChange: function ( v ) { setAttributes( { show_time: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Zeitraum (von–bis)', 'oikode-ct-suite' ),
				checked: !! attributes.time_range,
				onChange: function ( v ) { setAttributes( { time_range: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Ort', 'oikode-ct-suite' ),
				checked: attributes.show_location !== false,
				onChange: function ( v ) { setAttributes( { show_location: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Kalendername', 'oikode-ct-suite' ),
				checked: attributes.show_calendar !== false,
				onChange: function ( v ) { setAttributes( { show_calendar: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Beschreibung', 'oikode-ct-suite' ),
				checked: attributes.show_info !== false,
				onChange: function ( v ) { setAttributes( { show_info: v } ); }
			} ),
			el( RangeControl, {
				label: __( 'Beschreibung max. Zeichen (0 = automatisch)', 'oikode-ct-suite' ),
				value: attributes.info_chars || 0,
				min: 0, max: 500, step: 10,
				onChange: function ( v ) { setAttributes( { info_chars: v } ); }
			} ),
			el( ToggleControl, {
				label: __( 'Dienste anzeigen', 'oikode-ct-suite' ),
				checked: !! attributes.show_services,
				onChange: function ( v ) { setAttributes( { show_services: v } ); }
			} ),
			el( SelectControl, {
				label: __( 'Farben', 'oikode-ct-suite' ),
				value: attributes.color_mode || '',
				options: COLOR_OPTS,
				onChange: function ( v ) { setAttributes( { color_mode: v } ); }
			} )
		];
		if ( attributes.color_mode === 'custom' ) {
			children.push(
				el( TextControl, {
					label: __( 'Akzentfarbe (Hex)', 'oikode-ct-suite' ),
					value: attributes.color_primary || '',
					onChange: function ( v ) { setAttributes( { color_primary: v } ); }
				} ),
				el( TextControl, {
					label: __( 'Textfarbe (Hex)', 'oikode-ct-suite' ),
					value: attributes.color_text || '',
					onChange: function ( v ) { setAttributes( { color_text: v } ); }
				} ),
				el( TextControl, {
					label: __( 'Hintergrundfarbe (Hex)', 'oikode-ct-suite' ),
					value: attributes.color_bg || '',
					onChange: function ( v ) { setAttributes( { color_bg: v } ); }
				} )
			);
		}
		children.push(
			el( RangeControl, {
				label: __( 'Eckenradius (px, 0 = Standard)', 'oikode-ct-suite' ),
				value: attributes.radius || 0,
				min: 0, max: 40, step: 2,
				onChange: function ( v ) { setAttributes( { radius: v } ); }
			} ),
			el( TextareaControl, {
				label: __( 'Eigenes CSS (optional)', 'oikode-ct-suite' ),
				value: attributes.custom_css || '',
				onChange: function ( v ) { setAttributes( { custom_css: v } ); }
			} )
		);
		return el( PanelBody, { title: __( 'Anzeige', 'oikode-ct-suite' ), initialOpen: false }, children );
	}

	function detailBlock( name, title, icon, defaults, buildPanels ) {
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: title,
			icon: icon,
			category: 'oikode-ct-suite',
			attributes: defaults,
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps();
				var panels = buildPanels( attributes, setAttributes );
				return el( 'div', blockProps,
					el( InspectorControls, null, panels ),
					el( ServerSideRender, {
						block: name,
						attributes: attributes
					} )
				);
			},
			save: function () { return null; }
		} );
	}

	var commonAttrs = {
		id: { type: 'number', default: 0 },
		calendar: { type: 'string', default: '' },
		tags: { type: 'string', default: '' },
		sort: { type: 'string', default: 'asc' },
		archive: { type: 'boolean', default: false },
		date_mode: { type: 'string', default: 'now' },
		style: { type: 'string', default: 'card' },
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

	function detailPanels( attributes, setAttributes, styleOptions, extra, withIdPicker ) {
		var terminChildren = [];
		if ( withIdPicker ) {
			terminChildren.push( el( SelectControl, {
				label: __( 'Termin', 'oikode-ct-suite' ),
				help: __( 'Optional: Kalender/Tag oben als Vorfilter – die Liste zeigt nur passende Termine. Bei Auswahl ersetzt der Termin die Filter.', 'oikode-ct-suite' ),
				value: String( attributes.id || 0 ),
				options: eventOptions( attributes ),
				onChange: function ( v ) { setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
			} ) );
		}
		terminChildren.push( el( SelectControl, {
			label: __( 'Variante', 'oikode-ct-suite' ),
			value: attributes.style || styleOptions[0].value,
			options: styleOptions,
			onChange: function ( v ) { setAttributes( { style: v } ); }
		} ) );
		return [
			filterControls( attributes, setAttributes ),
			el( PanelBody, { title: withIdPicker ? __( 'Termin', 'oikode-ct-suite' ) : __( 'Variante', 'oikode-ct-suite' ), initialOpen: true }, terminChildren ),
			displayControls( attributes, setAttributes ),
			extra ? extra( attributes, setAttributes ) : null
		];
	}

	// Einzeltermin.
	detailBlock( 'oikode-ct-suite/event', __( 'ChurchTools: Termin', 'oikode-ct-suite' ), 'calendar-alt', Object.assign( {}, commonAttrs, { style: { type: 'string', default: 'card' } } ),
		function ( a, s ) {
			return detailPanels( a, s, [
				{ label: __( 'Karte', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Geteilt (Bild links)', 'oikode-ct-suite' ), value: 'split' },
				{ label: __( 'Minimal (Zeile)', 'oikode-ct-suite' ), value: 'minimal' }
			], null, true );
		} );

	// Countdown.
	detailBlock( 'oikode-ct-suite/countdown', __( 'ChurchTools: Countdown', 'oikode-ct-suite' ), 'clock', Object.assign( {}, commonAttrs, { style: { type: 'string', default: 'hero' } } ),
		function ( a, s ) {
			return detailPanels( a, s, [
				{ label: __( 'Hero (groß, Bild-Hintergrund)', 'oikode-ct-suite' ), value: 'hero' },
				{ label: __( 'Karte', 'oikode-ct-suite' ), value: 'card' },
				{ label: __( 'Minimal (Zeile)', 'oikode-ct-suite' ), value: 'minimal' }
			], null, true );
		} );

	// Carousel.
	// Carousel: kein id-Attribut (Keyword-Auswahl nicht sinnvoll – REST lehnt
	// unbekannte Attribute sonst mit rest_additional_properties_forbidden ab).
	var carouselAttrs = Object.assign( {}, commonAttrs, {
		limit: { type: 'number', default: 6 },
		slides: { type: 'number', default: 3 },
		gap: { type: 'number', default: 0 },
		event_info: { type: 'string', default: '' },
		event_action: { type: 'string', default: '' },
		autoplay: { type: 'boolean', default: false },
		autoplay_delay: { type: 'number', default: 5000 },
		loop: { type: 'boolean', default: true },
		arrows: { type: 'boolean', default: true },
		dots: { type: 'boolean', default: true }
	} );
	delete carouselAttrs.id;
	detailBlock( 'oikode-ct-suite/carousel', __( 'ChurchTools: Karussell', 'oikode-ct-suite' ), 'slides', carouselAttrs,
		function ( a, s ) {
			var panels = detailPanels( a, s, [
				{ label: __( 'Modern', 'oikode-ct-suite' ), value: 'modern' },
				{ label: __( 'Kompakt', 'oikode-ct-suite' ), value: 'compact' },
				{ label: __( 'Minimal', 'oikode-ct-suite' ), value: 'minimal' }
			], function ( attributes, setAttributes ) {
				return el( PanelBody, { title: __( 'Karussell', 'oikode-ct-suite' ), initialOpen: true },
					el( RangeControl, {
						label: __( 'Anzahl Termine', 'oikode-ct-suite' ),
						value: attributes.limit || 6, min: 1, max: 24,
						onChange: function ( v ) { setAttributes( { limit: v } ); }
					} ),
					el( RangeControl, {
						label: __( 'Sichtbare Slides', 'oikode-ct-suite' ),
						value: attributes.slides || 3, min: 1, max: 4,
						onChange: function ( v ) { setAttributes( { slides: v } ); }
					} ),
					el( RangeControl, {
						label: __( 'Abstand (px, 0 = Standard)', 'oikode-ct-suite' ),
						value: attributes.gap || 0, min: 0, max: 80, step: 4,
						onChange: function ( v ) { setAttributes( { gap: v } ); }
					} ),
					el( ToggleControl, {
						label: __( 'Autoplay', 'oikode-ct-suite' ),
						checked: !! attributes.autoplay,
						onChange: function ( v ) { setAttributes( { autoplay: v } ); }
					} ),
					attributes.autoplay ? el( RangeControl, {
						label: __( 'Autoplay-Intervall (ms)', 'oikode-ct-suite' ),
						value: attributes.autoplay_delay || 5000, min: 1000, max: 10000, step: 500,
						onChange: function ( v ) { setAttributes( { autoplay_delay: v } ); }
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
			}, false );
			return panels;
		} );
} )( window.wp );
