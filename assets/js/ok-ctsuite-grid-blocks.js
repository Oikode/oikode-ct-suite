/**
 * oikode-ct-suite – Gutenberg-Block „Termine" (Server-Side-Render).
 * Rendert [okcts_events]; weitere Blöcke folgen mit den Shortcodes.
 */
(function () {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;

	var Button = wp.components.Button;
	var ButtonGroup = wp.components.ButtonGroup;
	var ToggleControl = wp.components.ToggleControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var PanelBody = wp.components.PanelBody;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var __ = wp.i18n.__;

	var calendars = (window.okCtSuiteBlocks && window.okCtSuiteBlocks.calendars) || [];
	var tags = (window.okCtSuiteBlocks && window.okCtSuiteBlocks.tags) || [];

	// Kompakte Segment-Auswahl statt Dropdown (Label in eigener Zeile).
	function segControl(label, value, options, onChange) {
		return el('div', { className: 'okcts-seg' },
			el('span', { className: 'okcts-seg-label' }, label),
			el(ButtonGroup, {},
				options.map(function (o) {
					var active = value === o.value;
					return el(Button, {
						key: String(o.value),
						size: 'small',
						isPrimary: active,
						isDefault: !active,
						onClick: function () { if (!active) { onChange(o.value); } }
					}, o.label);
				})
			)
		);
	}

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
		title: __('ChurchTools: Raster', 'oikode-ct-suite'),
		description: __('Kommende Termine aus ChurchTools als Karten-Raster', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct-suite',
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
			show_image: { type: 'boolean', default: false },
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
			class: { type: 'string', default: '' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var tabState = useState( 'einstellungen' );
			var activeTab = tabState[0];
			var setActiveTab = tabState[1];
			var openPanelState = useState( 'layout_stil' );
			var openPanel = openPanelState[0];
			var setOpenPanel = openPanelState[1];
			var openDesignPanelState = useState( 'farbmodus' );
			var openDesignPanel = openDesignPanelState[0];
			var setOpenDesignPanel = openDesignPanelState[1];

			var selected = attributes.calendar ? attributes.calendar.split(',').filter(Boolean) : [];

			function toggleCalendar(id, checked) {
				var next = selected.slice();
				var idx = next.indexOf(id);
				if (checked && idx === -1) {
					next.push(id);
				} else if (!checked && idx !== -1) {
					next.splice(idx, 1);
				}
				setAttributes({ calendar: next.join(',') });
			}

			var selectedTags = attributes.tags ? attributes.tags.split(',').filter(Boolean) : [];

			function toggleTag(tag, checked) {
				var next = selectedTags.slice();
				var idx = next.indexOf(tag);
				if (checked && idx === -1) {
					next.push(tag);
				} else if (!checked && idx !== -1) {
					next.splice(idx, 1);
				}
				setAttributes({ tags: next.join(',') });
			}

			var calendarControls = calendars.length
				? calendars.map(function (cal) {
						return el(CheckboxControl, {
							key: cal.value,
							label: cal.label,
							checked: selected.indexOf(cal.value) !== -1,
							onChange: function (checked) { toggleCalendar(cal.value, checked); }
						});
					})
				: [el('p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
						__('Keine Kalender synchronisiert.', 'oikode-ct-suite')
					)];

			var tagControls = tags.length
				? tags.map(function (tag) {
						return el(CheckboxControl, {
							key: tag.value,
							label: tag.label,
							checked: selectedTags.indexOf(tag.value) !== -1,
							onChange: function (checked) { toggleTag(tag.value, checked); }
						});
					})
				: [el('p', { key: 'none', style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
						__('Keine Tags in den synchronisierten Terminen.', 'oikode-ct-suite')
					)];

			var tabs = [
				{ id: 'einstellungen', label: __( 'Einstellungen', 'oikode-ct-suite' ) },
				{ id: 'design', label: __( 'Design', 'oikode-ct-suite' ) }
			];

			// Farbfmodus: calendar | theme | custom (Rückwärtskompatibilität: use_calendar_colors).
			var colorMode = attributes.color_mode
				|| ( attributes.use_calendar_colors ? 'calendar' : 'theme' );

			return el('div', blockProps,
				el(InspectorControls, {},
					el('div', { className: 'okcts-block-inspector' },
					el('div', {
						className: 'okcts-block-tabs',
						style: {
							display: 'flex',
							borderBottom: '1px solid #c3c4c7',
							marginBottom: '16px'
						}
					},
						tabs.map(function (t) {
							var isActive = activeTab === t.id;
							return el('button', {
								key: t.id,
								type: 'button',
								onClick: function () { setActiveTab(t.id); },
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
							}, t.label);
						})
					),
					'einstellungen' === activeTab && el(PanelBody, { title: __('Raster & Stil', 'oikode-ct-suite'), initialOpen: true, opened: openPanel === 'layout_stil', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'layout_stil' : ''); } },
						segControl(__('Spalten', 'oikode-ct-suite'), String(attributes.columns || 3), [
							{ label: '1', value: '1' },
							{ label: '2', value: '2' },
							{ label: '3', value: '3' },
							{ label: '4', value: '4' }
						], function (v) { setAttributes({ columns: parseInt(v, 10) }); }),
						segControl(__('Grid-Stil', 'oikode-ct-suite'), attributes.grid_style || 'modern', [
							{ label: __('Modern', 'oikode-ct-suite'), value: 'modern' },
							{ label: __('Kompakt', 'oikode-ct-suite'), value: 'compact' },
							{ label: __('Minimal', 'oikode-ct-suite'), value: 'minimal' }
						], function (v) { setAttributes({ grid_style: v }); })
					),
					'einstellungen' === activeTab && el(PanelBody, { title: __('Inhalt', 'oikode-ct-suite'), initialOpen: false, opened: openPanel === 'inhalt', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'inhalt' : ''); } },
						el(TextControl, {
							label: __('Anzahl', 'oikode-ct-suite'),
							type: 'number',
							value: attributes.limit,
							onChange: function (v) { setAttributes({ limit: Math.max(1, Math.min(50, parseInt(v, 10) || 1)) }); },
							min: 1,
							max: 50
						}),
						el(ToggleControl, {
							label: __('Archiv', 'oikode-ct-suite'),
							checked: attributes.archive,
							onChange: function (v) { setAttributes({ archive: v }); }
						}),
						segControl(__('Zeitbereich', 'oikode-ct-suite'), attributes.date_mode || 'now', [
							{ label: __('Jetzt', 'oikode-ct-suite'), value: 'now' },
							{ label: __('Heute 0:00', 'oikode-ct-suite'), value: 'day' }
						], function (v) { setAttributes({ date_mode: v }); }),
						segControl(__('Sortierung', 'oikode-ct-suite'), attributes.sort, [
							{ label: __('Aufsteigend', 'oikode-ct-suite'), value: 'asc' },
							{ label: __('Absteigend', 'oikode-ct-suite'), value: 'desc' }
						], function (v) { setAttributes({ sort: v }); })
					),
					'einstellungen' === activeTab && el(PanelBody, { title: __('Anzeige', 'oikode-ct-suite'), initialOpen: false, opened: openPanel === 'anzeige', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'anzeige' : ''); } },
						attributes.grid_style !== 'minimal' && el(ToggleControl, {
							label: __('Bild', 'oikode-ct-suite'),
							checked: attributes.show_image,
							onChange: function (v) { setAttributes({ show_image: v }); }
						}),
						el(ToggleControl, {
							label: __('Uhrzeit', 'oikode-ct-suite'),
							checked: attributes.show_time,
							onChange: function (v) { setAttributes({ show_time: v }); }
						}),
						el(ToggleControl, {
							label: __('Endzeit', 'oikode-ct-suite'),
							checked: attributes.time_range,
							onChange: function (v) { setAttributes({ time_range: v }); }
						}),
						el(ToggleControl, {
							label: __('Ort', 'oikode-ct-suite'),
							checked: attributes.show_location,
							onChange: function (v) { setAttributes({ show_location: v }); }
						}),
						el(ToggleControl, {
							label: __('Kalender', 'oikode-ct-suite'),
							checked: attributes.show_calendar,
							onChange: function (v) { setAttributes({ show_calendar: v }); }
						}),
						attributes.grid_style !== 'minimal' && el(ToggleControl, {
							label: __('Dienste', 'oikode-ct-suite'),
							checked: attributes.show_services,
							onChange: function (v) { setAttributes({ show_services: v }); }
						}),
						attributes.grid_style !== 'minimal' && el(ToggleControl, {
							label: __('Beschreibung', 'oikode-ct-suite'),
							checked: attributes.show_info,
							onChange: function (v) { setAttributes({ show_info: v }); }
						}),
						attributes.grid_style !== 'minimal' && attributes.show_info && el(TextControl, {
							label: __('Textlänge', 'oikode-ct-suite'),
							type: 'number',
							value: attributes.info_chars,
							onChange: function (v) { setAttributes({ info_chars: parseInt(v, 10) || 0 }); },
							min: 0,
							max: 2000,
							help: __('Max. Zeichen inkl. „…" am Ende.', 'oikode-ct-suite')
						}),
						segControl(__('Event-Info', 'oikode-ct-suite'), attributes.event_info || ( attributes.event_action === 'modal' ? 'click' : 'direct' ), [
							{ label: __('Direkt', 'oikode-ct-suite'), value: 'direct' },
							{ label: __('Icon', 'oikode-ct-suite'), value: 'icon' },
							{ label: __('Tooltip', 'oikode-ct-suite'), value: 'tooltip' },
							{ label: __('Klick', 'oikode-ct-suite'), value: 'click' },
							{ label: __('Keine', 'oikode-ct-suite'), value: 'none' }
						], function (v) { setAttributes({ event_info: v }); }),
						el(ToggleControl, {
							label: __('Monatstrenner', 'oikode-ct-suite'),
							checked: attributes.month_separator,
							onChange: function (v) { setAttributes({ month_separator: v }); }
						})
					),
					'design' === activeTab && el('div', null,
						el(PanelBody, { title: __('Farbmodus', 'oikode-ct-suite'), initialOpen: true, opened: openDesignPanel === 'farbmodus', onToggle: function(isOpen) { setOpenDesignPanel(isOpen ? 'farbmodus' : ''); } },
							segControl(__('Farbe', 'oikode-ct-suite'), colorMode, [
								{ label: __('Kalender', 'oikode-ct-suite'), value: 'calendar' },
								{ label: __('Theme', 'oikode-ct-suite'), value: 'theme' },
								{ label: __('Individuell', 'oikode-ct-suite'), value: 'custom' }
							], function (v) { setAttributes({ color_mode: v }); })
						),
						'custom' === colorMode && el(PanelColorSettings, {
							title: __('Individuelle Farben', 'oikode-ct-suite'),
							initialOpen: true,
							opened: openDesignPanel === 'individuelle_farben',
							onToggle: function(isOpen) { setOpenDesignPanel(isOpen ? 'individuelle_farben' : ''); },
							colorSettings: [
								{
									value: attributes.color_primary,
									onChange: function (v) { setAttributes({ color_primary: v }); },
									label: __('Akzentfarbe', 'oikode-ct-suite')
								},
								{
									value: attributes.color_text,
									onChange: function (v) { setAttributes({ color_text: v }); },
									label: __('Textfarbe', 'oikode-ct-suite')
								},
								{
									value: attributes.color_bg,
									onChange: function (v) { setAttributes({ color_bg: v }); },
									label: __('Hintergrund', 'oikode-ct-suite')
								}
							]
						}),
						el(PanelBody, { title: __('Design-Details', 'oikode-ct-suite'), initialOpen: false, opened: openDesignPanel === 'design_details', onToggle: function(isOpen) { setOpenDesignPanel(isOpen ? 'design_details' : ''); } },
							el(TextControl, {
								label: __('Abstand', 'oikode-ct-suite'),
								type: 'number',
								value: attributes.gap,
								onChange: function (v) { setAttributes({ gap: Math.max(0, Math.min(80, parseInt(v, 10) || 0)) }); },
								min: 0,
								max: 80
							}),
							el(TextControl, {
								label: __('Radius', 'oikode-ct-suite'),
								type: 'number',
								value: attributes.radius,
								onChange: function (v) { setAttributes({ radius: Math.max(0, Math.min(40, parseInt(v, 10) || 0)) }); },
								min: 0,
								max: 40
							}),
							el(TextareaControl, {
								label: __('Eigenes CSS', 'oikode-ct-suite'),
								value: attributes.custom_css,
								onChange: function (v) { setAttributes({ custom_css: v }); },
								rows: 6,
								placeholder: '.okcts-event-title { color: #cc0000; }',
								help: __('Nur für diesen Block.', 'oikode-ct-suite')
							})
						)
					),
					'einstellungen' === activeTab && el(PanelBody, { title: __('Filter', 'oikode-ct-suite'), initialOpen: false, opened: openPanel === 'filter', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'filter' : ''); } },
						el('p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
							__('Keine Auswahl = alle synchronisierten Kalender. Tags: ODER-Filter.', 'oikode-ct-suite')
						),
						calendarControls,
						el('p', { style: { fontSize: '11px', color: '#666', marginTop: '16px', marginBottom: '4px', fontWeight: 600 } },
							__('Tags', 'oikode-ct-suite')
						),
						tagControls
					)
					)
				),
				el(ServerSideRender, {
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
