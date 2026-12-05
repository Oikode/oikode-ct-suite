/**
 * oikode-ct-suite – Gemeinsame Editor-UI-Bausteine für alle
 * ChurchTools-Blöcke (Liste, Raster, Kalender, Termin, Countdown, Karussell).
 * Zentral: Tabs, Segment-Controls, Filter-Checkboxen, Farbümodus-Panels.
 * Wird als Dependency der Block-Editor-Skripte geladen.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var PanelBody = wp.components.PanelBody;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var Button = wp.components.Button;
	var ButtonGroup = wp.components.ButtonGroup;
	var CheckboxControl = wp.components.CheckboxControl;
	var __ = wp.i18n.__;

	var data = window.okCtSuiteBlocks || {};
	var calendars = data.calendars || [];
	var tags = data.tags || [];

	/** Kompakte Segment-Auswahl statt Dropdown (Label in eigener Zeile). */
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

	/** Tab-Leiste „Einstellungen | Design" für den Inspector. */
	function tabBar( activeTab, setActiveTab ) {
		var tabs = [
			{ id: 'einstellungen', label: __( 'Einstellungen', 'oikode-ct-suite' ) },
			{ id: 'design', label: __( 'Design', 'oikode-ct-suite' ) }
		];
		return el( 'div', {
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
		);
	}

	function listAttr( v ) {
		return String( v || '' ).split( ',' ).map( function ( s ) { return s.trim(); } ).filter( Boolean );
	}

	/**
	 * Setzt ein Komma-Attribut (calendar/tags) per Checkbox um.
	 * onPatch(patch) wird optional aufgerufen (z. B. zum Reset einer id).
	 */
	function toggleListAttr( attributes, setAttributes, attr, value, checked, onPatch ) {
		var next = listAttr( attributes[ attr ] );
		var idx = next.indexOf( value );
		if ( checked && idx === -1 ) {
			next.push( value );
		} else if ( ! checked && idx !== -1 ) {
			next.splice( idx, 1 );
		}
		var patch = {};
		patch[ attr ] = next.join( ',' );
		if ( onPatch ) {
			onPatch( patch );
		}
		setAttributes( patch );
	}

	/** Kalender-Checkboxen (Mehrfachauswahl, ODER). */
	function calendarControls( attributes, setAttributes, onPatch ) {
		var selected = listAttr( attributes.calendar );
		return calendars.length
			? calendars.map( function ( cal ) {
				return el( CheckboxControl, {
					key: cal.value,
					label: cal.label,
					checked: selected.indexOf( cal.value ) !== -1,
					onChange: function ( checked ) { toggleListAttr( attributes, setAttributes, 'calendar', cal.value, checked, onPatch ); }
				} );
			} )
			: [ el( 'p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
				__( 'Keine Kalender synchronisiert.', 'oikode-ct-suite' ) ) ];
	}

	/** Tag-Checkboxen (Mehrfachauswahl, ODER). */
	function tagControls( attributes, setAttributes, onPatch ) {
		var selected = listAttr( attributes.tags );
		return tags.length
			? tags.map( function ( tag ) {
				return el( CheckboxControl, {
					key: tag.value,
					label: tag.label,
					checked: selected.indexOf( tag.value ) !== -1,
					onChange: function ( checked ) { toggleListAttr( attributes, setAttributes, 'tags', tag.value, checked, onPatch ); }
				} );
			} )
			: [ el( 'p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
				__( 'Keine Tags in den synchronisierten Terminen.', 'oikode-ct-suite' ) ) ];
	}

	/** Filter-PanelBody: Hinweis + Kalender + Tags. */
	function filterPanel( attributes, setAttributes, opened, onToggle, onPatch, hint ) {
		return el( PanelBody, {
			title: __( 'Filter', 'oikode-ct-suite' ),
			initialOpen: false,
			opened: opened,
			onToggle: onToggle
		},
			el( 'p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
				hint || __( 'Keine Auswahl = alle synchronisierten Kalender. Tags: ODER-Filter.', 'oikode-ct-suite' )
			),
			calendarControls( attributes, setAttributes, onPatch ),
			el( 'p', { style: { fontSize: '11px', color: '#666', marginTop: '16px', marginBottom: '4px', fontWeight: 600 } },
				__( 'Tags', 'oikode-ct-suite' )
			),
			tagControls( attributes, setAttributes, onPatch )
		);
	}

	/** PanelBody „Farbmodus" mit Segment-Auswahl Kalender/Theme/Individuell. */
	function farbmodusPanel( attributes, setAttributes, opened, onToggle ) {
		var colorMode = attributes.color_mode
			|| ( attributes.use_calendar_colors ? 'calendar' : 'theme' );
		return el( PanelBody, {
			title: __( 'Farbmodus', 'oikode-ct-suite' ),
			initialOpen: true,
			opened: opened,
			onToggle: onToggle
		}, segControl( __( 'Farbe', 'oikode-ct-suite' ), colorMode, [
			{ label: __( 'Kalender', 'oikode-ct-suite' ), value: 'calendar' },
			{ label: __( 'Theme', 'oikode-ct-suite' ), value: 'theme' },
			{ label: __( 'Individuell', 'oikode-ct-suite' ), value: 'custom' }
		], function ( v ) { setAttributes( { color_mode: v } ); } ) );
	}

	/** Individuelle Farben (PanelColorSettings) – nur sichtbar bei color_mode=custom. */
	function customColorsPanel( attributes, setAttributes, opened, onToggle ) {
		var colorMode = attributes.color_mode
			|| ( attributes.use_calendar_colors ? 'calendar' : 'theme' );
		if ( 'custom' !== colorMode ) {
			return null;
		}
		return el( PanelColorSettings, {
			title: __( 'Individuelle Farben', 'oikode-ct-suite' ),
			initialOpen: true,
			opened: opened,
			onToggle: onToggle,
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
		} );
	}

	/** Gemeinsame Panel-State-Hooks für edit(). initialPanel = initial offener Akkordeon-Key. */
	function useInspectorState( initialPanel ) {
		var tabState = useState( 'einstellungen' );
		var openPanelState = useState( initialPanel || '' );
		var openDesignPanelState = useState( 'farbmodus' );
		return {
			activeTab: tabState[0],
			setActiveTab: tabState[1],
			openPanel: openPanelState[0],
			setOpenPanel: openPanelState[1],
			openDesignPanel: openDesignPanelState[0],
			setOpenDesignPanel: openDesignPanelState[1]
		};
	}

	/** PanelBody-Helfer: Panel mit Accordion-State. */
	function panel( title, openKey, state, children, initialOpen ) {
		return el( PanelBody, {
			title: title,
			initialOpen: !! initialOpen,
			opened: state.openPanel === openKey,
			onToggle: function ( isOpen ) { state.setOpenPanel( isOpen ? openKey : '' ); }
		}, children );
	}

	function designPanel( title, openKey, state, children, initialOpen ) {
		return el( PanelBody, {
			title: title,
			initialOpen: !! initialOpen,
			opened: state.openDesignPanel === openKey,
			onToggle: function ( isOpen ) { state.setOpenDesignPanel( isOpen ? openKey : '' ); }
		}, children );
	}

	/** Komplette Inspector-Hülle: Tabs + Panel-Sets. */
	function inspector( state, einstellungenPanels, designPanels ) {
		return el( 'div', { className: 'okcts-block-inspector' },
			tabBar( state.activeTab, state.setActiveTab ),
			'einstellungen' === state.activeTab ? einstellungenPanels : designPanels
		);
	}

	window.OkCtSuiteBlockUI = {
		segControl: segControl,
		tabBar: tabBar,
		listAttr: listAttr,
		toggleListAttr: toggleListAttr,
		calendarControls: calendarControls,
		tagControls: tagControls,
		filterPanel: filterPanel,
		farbmodusPanel: farbmodusPanel,
		customColorsPanel: customColorsPanel,
		useInspectorState: useInspectorState,
		panel: panel,
		designPanel: designPanel,
		inspector: inspector
	};
} )( window.wp );
