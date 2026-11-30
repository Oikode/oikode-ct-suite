/**
 * oikode-ct-suite – Kalender-Block Editor-Script.
 * Registriert den Block oikode-ct-suite/calendar.
 *
 * @package Oikode\CtSuite
 */

(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var ServerSideRender = wp.serverSideRender;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var Button = wp.components.Button;
	var ButtonGroup = wp.components.ButtonGroup;
	var __ = wp.i18n.__;

	var blocksData = window.okCtSuiteBlocks || {};
	var calendarData = blocksData.calendars || [];
	var tagData = blocksData.tags || [];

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

	var blockIcon = el('svg', { viewBox: '0 0 24 24', xmlns: 'http://www.w3.org/2000/svg', width: '24', height: '24' },
		el('rect', { x: '3', y: '4', width: '18', height: '18', rx: '2', fill: 'none', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '16', y1: '2', x2: '16', y2: '6', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '8', y1: '2', x2: '8', y2: '6', stroke: 'currentColor', strokeWidth: '2' }),
		el('line', { x1: '3', y1: '10', x2: '21', y2: '10', stroke: 'currentColor', strokeWidth: '2' })
	);

	registerBlockType('oikode-ct-suite/calendar', {
		apiVersion: 3,
		title: __('ChurchTools: Kalender', 'oikode-ct-suite'),
		description: __('Monatskalender mit Termin-Badges.', 'oikode-ct-suite'),
		icon: blockIcon,
		category: 'oikode-ct-suite',
		keywords: ['kalender', 'calendar', 'termine', 'churchtools'],

		attributes: {
			calendar: { type: 'string', default: '' },
			view: { type: 'string', default: 'month' },
			show_location: { type: 'boolean', default: true },
			show_time: { type: 'boolean', default: true },
			info_icon: { type: 'boolean', default: true }, // veraltet → event_info
			event_info: { type: 'string', default: '' }, // tooltip | click | icon | none
			tags: { type: 'string', default: '' },
			show_calendar: { type: 'boolean', default: true },
			time_range: { type: 'boolean', default: false },
			show_services: { type: 'boolean', default: true },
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
			var tabState = wp.element.useState('einstellungen');
			var activeTab = tabState[0];
			var setActiveTab = tabState[1];
			var openPanelState = wp.element.useState('filter');
			var openPanel = openPanelState[0];
			var setOpenPanel = openPanelState[1];
			var openDesignPanelState = wp.element.useState('farbmodus');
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

			var calendarControls = calendarData.length
				? calendarData.map(function (cal) {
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

			var tagControls = tagData.length
				? tagData.map(function (tag) {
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
				{ id: 'einstellungen', label: __('Einstellungen', 'oikode-ct-suite') },
				{ id: 'design', label: __('Design', 'oikode-ct-suite') }
			];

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
								marginBottom: '8px'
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
										padding: '6px 4px',
										marginBottom: '-1px',
										background: 'none',
										border: 'none',
										borderBottom: '2px solid ' + ( isActive ? '#007cba' : 'transparent' ),
										color: isActive ? '#007cba' : '#50575e',
										fontSize: '12px',
										fontWeight: isActive ? 600 : 400,
										cursor: 'pointer'
									}
								}, t.label);
							})
						),
						'einstellungen' === activeTab && el(PanelBody, { title: __('Filter', 'oikode-ct-suite'), initialOpen: true, opened: openPanel === 'filter', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'filter' : ''); } },
							el('p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
								__('Keine Auswahl = alle synchronisierten Kalender.', 'oikode-ct-suite')
							),
							calendarControls,
							el('p', { style: { fontSize: '11px', color: '#666', margin: '6px 0 2px' } },
								__('Tags', 'oikode-ct-suite')
							),
							tagControls
						),
						'einstellungen' === activeTab && el(PanelBody, { title: __('Anzeige', 'oikode-ct-suite'), initialOpen: false, opened: openPanel === 'anzeige', onToggle: function(isOpen) { setOpenPanel(isOpen ? 'anzeige' : ''); } },
							segControl(__('Ansicht', 'oikode-ct-suite'), attributes.view || 'month', [
								{ label: __('Monat', 'oikode-ct-suite'), value: 'month' },
								{ label: __('Woche', 'oikode-ct-suite'), value: 'week' },
								{ label: __('Tag', 'oikode-ct-suite'), value: 'day' }
							], function (v) { setAttributes({ view: v }); }),
							el(ToggleControl, {
								label: __('Uhrzeit', 'oikode-ct-suite'),
								checked: attributes.show_time,
								onChange: function (v) { setAttributes({ show_time: v }); }
							}),
							el(ToggleControl, {
								label: __('Endzeit', 'oikode-ct-suite'),
								checked: !!attributes.time_range,
								onChange: function (v) { setAttributes({ time_range: v }); },
								help: __('„von – bis" in Badge/Tooltip', 'oikode-ct-suite')
							}),
							el(ToggleControl, {
								label: __('Ort', 'oikode-ct-suite'),
								checked: attributes.show_location,
								onChange: function (v) { setAttributes({ show_location: v }); }
							}),
							el(ToggleControl, {
								label: __('Kalender', 'oikode-ct-suite'),
								checked: attributes.show_calendar !== false,
								onChange: function (v) { setAttributes({ show_calendar: v }); }
							}),
							el(ToggleControl, {
								label: __('Dienste', 'oikode-ct-suite'),
								checked: attributes.show_services !== false,
								onChange: function (v) { setAttributes({ show_services: v }); },
								help: __('Im Detail-Modal', 'oikode-ct-suite')
							}),
							segControl(__('Event-Info', 'oikode-ct-suite'), attributes.event_info || 'icon', [
								{ label: __('Direkt', 'oikode-ct-suite'), value: 'direct' },
								{ label: __('Icon', 'oikode-ct-suite'), value: 'icon' },
								{ label: __('Tooltip', 'oikode-ct-suite'), value: 'tooltip' },
								{ label: __('Klick', 'oikode-ct-suite'), value: 'click' },
								{ label: __('Keine', 'oikode-ct-suite'), value: 'none' }
							], function (v) { setAttributes({ event_info: v }); }),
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
									onChange: function (v) { setAttributes({ gap: Math.max(0, Math.min(20, parseInt(v, 10) || 0)) }); },
									min: 0,
									max: 20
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
									placeholder: '.okcts-calendar-event { border-radius: 8px; }',
									help: __('Nur für diesen Block.', 'oikode-ct-suite')
								})
							)
						)
					)
				),
				el(ServerSideRender, {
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
