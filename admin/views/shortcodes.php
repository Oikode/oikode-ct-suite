<?php
/**
 * View: Shortcodes – Side-Nav mit Ansichts-Gruppen (analog zur
 * Ansichten-Demo-Struktur: Liste, Kalender, Einzeltermin),
 * je Sektion Beschreibung, Attribute, Beispiel und Vorschau.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;

defined( 'ABSPATH' ) || exit;

// Ansichts-Gruppen (Reihenfolge = Anzeige-Reihenfolge).
$ok_groups = [
	'listen'     => __( 'List views', 'oikode-ct-suite' ),
	'raster'     => __( 'Grid views', 'oikode-ct-suite' ),
	'kalender'   => __( 'Calendar views', 'oikode-ct-suite' ),
	'einzel'     => __( 'Single event views', 'oikode-ct-suite' ),
	'ablauf'     => __( 'Agenda views', 'oikode-ct-suite' ),
	'gruppen'    => __( 'Group views', 'oikode-ct-suite' ),
	'beitraege'  => __( 'Post views', 'oikode-ct-suite' ),
	'bloecke'    => __( 'Gutenberg blocks', 'oikode-ct-suite' ),
	'presets'    => __( 'Presets', 'oikode-ct-suite' ),
];

$ok_shortcodes = [
	'okcts_events' => [
		'label'       => 'okcts_events',
		'group'       => 'listen',
		'nav_label'   => __( 'Event list', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'List of upcoming or past events from the synced ChurchTools data. Also available as the Gutenberg block “ChurchTools: List” in the “Oikode ChurchTools” category. Grid variant: okcts_grid / block “ChurchTools: Grid”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_events limit="5" layout="list" date_mode="day" archive="0" calendar="" sort="asc" show_location="1" show_time="1" show_calendar="1" show_services="0" show_image="0" time_range="0" month_separator="1" tags="" style="modern"]',
		'attributes'  => [
			[ 'limit', '5', __( 'Maximum number of items (1–100).', 'oikode-ct-suite' ) ],
			[ 'layout', '"list"', __( '“list” = list, “carousel” = carousel (arrows, dots, optional autoplay). “grid” is deprecated → dedicated shortcode okcts_grid.', 'oikode-ct-suite' ) ],
			[ 'carousel_variant', '"cards"', __( 'Carousel variant: “cards” = N cards (columns), “full” = 1 large slide, “peek” = next card peeks in, “minimal” = compact without image (only layout="carousel").', 'oikode-ct-suite' ) ],
			[ 'carousel_autoplay', '"0"', __( 'Autoplay interval in seconds (0–60, 0 = off) – only with layout="carousel"; pauses on hover/focus.', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Deprecated → okcts_grid (grid columns 1–4).', 'oikode-ct-suite' ) ],
			[ 'grid_style', '"modern"', __( 'Deprecated → okcts_grid; “modern” = large images, “compact” = smaller images, “minimal” = no images.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '“1” = past events only (archive, until today), “0” = upcoming events (from today).', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '“now” = from/until now (exact time), “day” = from/until today 0:00.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs; empty = all synced calendars.', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '“asc” = ascending (next first), “desc” = descending.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '“1” = show location, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '“1” = show time, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '“1” = show calendar name, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '“1” = show assigned services + people in the right column.', 'oikode-ct-suite' ) ],
			[ 'show_agenda', '"0"', __( '“1” = show agenda items (order of service) in the detail modal.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"0"', __( '“1” = show event/calendar image as thumbnail on the left (only when available).', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '“1” = show end time (“10:30 – 12:00”), “0” = start time only.', 'oikode-ct-suite' ) ],
			[ 'month_separator', '"1"', __( '“1” = month separators (“November 2026”) between groups, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Comma-separated tags as OR filter; empty = all tags.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '“1” = show description/extra info, “0” = title + meta only.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. characters of the description (e.g. “120”); 0 = default (20 words).', 'oikode-ct-suite' ) ],
			[ 'info_source', '"both"', __( 'Text source: “appointment” = calendar appointment note only, “event” = linked CT event description only, “both” (default) = both texts, “auto” = event if set, else appointment.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color as hex (e.g. “#2563eb”) for date box, dots and hover.', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Text color as hex; empty = default.', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Card background color as hex; empty = white.', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Corner radius in px (0–40); empty/0 = default.', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Gap between events in px (0–80); empty/0 = default 16px.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Custom CSS – automatically scoped to this block.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"direct"', __( 'Info type per event – exactly one: “direct” = info inline, “icon” = ℹ icon (opens modal), “tooltip” = mouseover tooltip, “click” = click opens detail modal, “none” = no info. Empty = automatic.', 'oikode-ct-suite' ) ],
			[ 'event_action', '""', __( 'Deprecated → event_info; “modal” equals event_info="click".', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Color mode: “calendar” = calendar colors from CT, “theme” = default design, “custom” = own colors (color_*).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( 'Deprecated → color_mode; “1” = calendar colors, “0” = theme color.', 'oikode-ct-suite' ) ],
			[ 'style', '"modern"', __( '“modern” = large cards, “compact” = space-saving, “minimal” = plain list without cards (only layout="list").', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_events limit="3" date_mode="day" show_services="1" show_image="1"]',
	],
	'okcts_grid' => [
		'label'       => 'okcts_grid',
		'group'       => 'raster',
		'nav_label'   => __( 'Grid', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Grid view of upcoming or past events as cards (image on top, date badge). Supports the same filters and design options as okcts_events, plus dedicated grid styles and column count. Also available as the Gutenberg block “ChurchTools: Grid”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_grid limit="6" columns="3" grid_style="modern" date_mode="day" archive="0" calendar="" sort="asc" show_location="1" show_time="1" show_calendar="1" show_services="0" time_range="0" month_separator="1" tags=""]',
		'attributes'  => [
			[ 'limit', '5', __( 'Maximum number of items (1–100).', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Number of columns (1–4); automatically reduced on mobile devices.', 'oikode-ct-suite' ) ],
			[ 'grid_style', '"modern"', __( '“modern” = large images, “compact” = smaller images/spacing, “minimal” = no images, plain cards without border.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '“1” = past events only (archive, until today), “0” = upcoming events (from today).', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '“now” = from/until now (exact time), “day” = from/until today 0:00.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs; empty = all synced calendars.', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '“asc” = ascending (next first), “desc” = descending.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '“1” = show location, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '“1” = show time, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '“1” = show calendar name, “0” = hide.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '“1” = show assigned services + people.', 'oikode-ct-suite' ) ],
			[ 'show_agenda', '"0"', __( '“1” = show agenda items (order of service) in the detail modal.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '“1” = show event/calendar image (default in grid); “0” = off.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '“1” = show end time (“10:30 – 12:00”), “0” = start time only.', 'oikode-ct-suite' ) ],
			[ 'month_separator', '"1"', __( '“1” = month separators between groups, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Comma-separated tags as OR filter; empty = all tags.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '“1” = show description, “0” = title + meta only.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. characters of the description (0 = default 20 words).', 'oikode-ct-suite' ) ],
			[ 'info_source', '"both"', __( 'Text source: “appointment” = calendar appointment note only, “event” = linked CT event description only, “both” (default) = both texts, “auto” = event if set, else appointment.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color as hex (e.g. “#2563eb”).', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Text color as hex; empty = default.', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Card background color as hex; empty = white.', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Corner radius in px (0–40); empty/0 = default.', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Gap between cards in px (0–80); empty/0 = default.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Custom CSS – automatically scoped to this block.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"direct"', __( 'Info type per event: “direct” = info inline, “icon” = ℹ icon (opens modal), “tooltip” = mouseover tooltip, “click” = click opens detail modal, “none” = no info.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Color mode: “calendar” = calendar colors from CT, “theme” = default design, “custom” = own colors.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_grid limit="3" columns="3" date_mode="day"]',
	],
	'okcts_calendar' => [
		'label'       => 'okcts_calendar',
		'group'       => 'kalender',
		'nav_label'   => __( 'Month calendar', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Calendar with month, week and day views (switchable), navigation without reload, tooltip + click details (modal). Also available as the Gutenberg block “ChurchTools: Calendar”. Ported from cts_calendar.', 'oikode-ct-suite' ),
		'example'     => '[okcts_calendar calendar="" view="month" show_location="1" show_time="1"]',
		'attributes'  => [
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs; empty = all synced calendars.', 'oikode-ct-suite' ) ],
			[ 'view', '"month"', __( 'Initial view: “month” = month, “week” = week, “day” = day. Switchable in the frontend by clicking.', 'oikode-ct-suite' ) ],
			[ 'date', '""', __( 'Anchor date (Y-m-d) for the view; empty = today.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"icon"', __( 'Info type per event – exactly one: “direct” = location directly in the badge, “tooltip” = mouseover tooltip, “click” = click opens detail modal, “icon” = ℹ icon (opens modal), “none” = no info. Empty = automatic.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Comma-separated tags (OR filter) – only events with these tags are shown.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '“1” = show calendar name in day view and tooltip, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '“1” = show end time in badge/tooltip (“from – to”), “0” = start time only.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"1"', __( '“1” = show assigned services in the detail modal, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_agenda', '"0"', __( '“1” = show agenda items (order of service) in the detail modal.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '“1” = show location in tooltip/details, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '“1” = show time in badge/tooltip, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'info_icon', '"1"', __( 'Deprecated → event_info; kept for backward compatibility only.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Color mode: “calendar” = calendar colors from CT, “theme” = default, “custom” = own colors.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color for badges + today highlight (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Text color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Calendar background color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '"0"', __( 'Corner radius in px (0–40, 0 = default 12px).', 'oikode-ct-suite' ) ],
			[ 'gap', '"0"', __( 'Gap between day cells in px (0–20, 0 = default).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( 'Deprecated → color_mode; “1” = calendar colors, “0” = theme color.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Custom CSS – automatically scoped to this block.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_calendar calendar="" view="month" show_location="1" show_time="1"]',
	],
	'okcts_event' => [
		'label'       => 'okcts_event',
		'group'       => 'einzel',
		'nav_label'   => __( 'Single event', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Single event as a card: default is the next upcoming event (or first match of the filters); with id="…" a specific event by database ID. Variants: card | split | minimal. Also available as the Gutenberg block “ChurchTools: Event”. Ported from cts_event.', 'oikode-ct-suite' ),
		'example'     => '[okcts_event id="" calendar="" style="card"]',
		'attributes'  => [
			[ 'id', '0', __( 'Database ID of the event; 0 = automatic (next upcoming or first match of the filters).', 'oikode-ct-suite' ) ],
			[ 'style', '"card"', __( 'Variant: “card” = card with image on top, “split” = image left/text right, “minimal” = compact row without image.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs; empty = all synced calendars.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Comma-separated tags (OR filter).', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '“asc” = chronological ascending, “desc” = descending.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '“1” = also include past events.', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '“now” = from current time, “day” = from today 00:00.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '“1” = show event/calendar image, “0” = date placeholder only.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '“1” = show location, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '“1” = show time, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '“1” = show time range (“from – to”).', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '“1” = show calendar name, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '“1” = show assigned services.', 'oikode-ct-suite' ) ],
			[ 'show_agenda', '"0"', __( '“1” = show agenda items (order of service) in the card.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '“1” = show description, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. characters of the description (0 = automatic).', 'oikode-ct-suite' ) ],
			[ 'info_source', '"both"', __( 'Text source: “appointment” = calendar appointment note only, “event” = linked CT event description only, “both” (default) = both texts, “auto” = event if set, else appointment.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Color mode: “calendar” = calendar colors, “theme” = default, “custom” = own colors.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Text color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Background color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Corner radius in px (0–40, empty = default).', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Gap in px (0–80, empty = default).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( '“1” = use calendar colors (when color_mode is empty).', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Custom CSS – automatically scoped to this block.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_event style="card" show_image="1"]',
	],
	'okcts_countdown' => [
		'label'       => 'okcts_countdown',
		'group'       => 'einzel',
		'nav_label'   => __( 'Countdown', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Single event with countdown timer (days/hrs/min/sec). Six variants: hero, card, ring, split, banner, minimal. Also available as the Gutenberg block “ChurchTools: Countdown”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_countdown id="" style="hero"]',
		'attributes'  => [
			[ 'id', '0', __( 'Database ID of the event; 0 = automatic (next upcoming or first match of the filters).', 'oikode-ct-suite' ) ],
			[ 'style', '"hero"', __( 'Variant: “hero” = full screen (timer left), “card” = card, “ring” = centered rings, “split” = image left + timer right, “banner” = slim bar, “minimal” = compact.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs; empty = all synced calendars.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Comma-separated tags (OR filter).', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '“asc” = chronological ascending, “desc” = descending.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '“1” = also include past events.', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '“now” = from current time, “day” = from today 00:00.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '“1” = show event/calendar image, “0” = date placeholder only.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '“1” = show location, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '“1” = show time, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '“1” = show time range (“from – to”).', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '“1” = show calendar name, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '“1” = show assigned services.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '“1” = show description, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. characters of the description (0 = automatic).', 'oikode-ct-suite' ) ],
			[ 'info_source', '"both"', __( 'Text source: “appointment” = calendar appointment note only, “event” = linked CT event description only, “both” (default) = both texts, “auto” = event if set, else appointment.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Text color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Background color (only color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Corner radius in px (0–40, empty = default).', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Gap in px (0–80, empty = default).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( '“1” = use calendar colors (when color_mode is empty).', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Color mode: “calendar” = calendar colors, “theme” = default, “custom” = own colors.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Custom CSS – automatically scoped to this block.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_countdown style="card"]',
	],
	'okcts_agenda' => [
		'label'       => 'okcts_agenda',
		'group'       => 'ablauf',
		'nav_label'   => __( 'Agenda', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Agenda of an event (program items, songs, times) from the synced data. Also available as the Gutenberg block “ChurchTools: Agenda”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_agenda event="" show_times="1" show_songs="1" show_headers="1" only="" exclude="" types=""]',
		'attributes'  => [
			[ 'event', '""', __( 'Event selection; empty = automatic (next event).', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Comma-separated ChurchTools calendar IDs to narrow the automatic event selection.', 'oikode-ct-suite' ) ],
			[ 'title', '""', __( 'Custom title above the agenda (empty = event title).', 'oikode-ct-suite' ) ],
			[ 'show_title', '"1"', __( '“1” = show title, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_times', '"1"', __( '“1” = show times of program items, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_songs', '"1"', __( '“1” = show songs, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_song_details', '"0"', __( '“1” = show song details (e.g. verses).', 'oikode-ct-suite' ) ],
			[ 'show_duration', '"0"', __( '“1” = show duration of program items.', 'oikode-ct-suite' ) ],
			[ 'show_before', '"0"', __( '“1” = also show items before the actual start (e.g. eve).', 'oikode-ct-suite' ) ],
			[ 'show_headers', '"1"', __( '“1” = show section headings, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_note', '"1"', __( '“1” = show note texts, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'only', '""', __( 'Only show program items whose name matches the pattern (comma-separated, * wildcard).', 'oikode-ct-suite' ) ],
			[ 'exclude', '""', __( 'Hide program items (comma-separated, * wildcard).', 'oikode-ct-suite' ) ],
			[ 'types', '""', __( 'Only show specific item types (comma-separated).', 'oikode-ct-suite' ) ],
			[ 'global_filter', '"1"', __( '“1” = apply global agenda filters from suite settings, “0” = ignore.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_agenda show_songs="1" show_duration="1"]',
	],
	'okcts_groups' => [
		'label'       => 'okcts_groups',
		'group'       => 'gruppen',
		'nav_label'   => __( 'Groups', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Group directory from the synced ChurchTools groups – with image, meeting time and optional leadership. Also available as the Gutenberg block “ChurchTools: Groups”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_groups ids="" layout="grid" columns="3" show_image="1" show_note="1" show_meeting="1" show_leaders="0"]',
		'attributes'  => [
			[ 'ids', '""', __( 'Comma-separated group IDs; empty = all selected groups.', 'oikode-ct-suite' ) ],
			[ 'layout', '"grid"', __( '“grid” = card grid, “list” = list.', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Number of columns for layout="grid" (1–4).', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '“1” = show group image, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_note', '"1"', __( '“1” = show description/note, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'note_chars', '160', __( 'Max. characters of the description.', 'oikode-ct-suite' ) ],
			[ 'show_meeting', '"1"', __( '“1” = show meeting time/place, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_leaders', '"0"', __( '“1” = show leadership (requires enabled person sync).', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_groups layout="grid" columns="3" show_meeting="1"]',
	],
	'okcts_beitraege' => [
		'label'       => 'okcts_beitraege',
		'group'       => 'beitraege',
		'nav_label'   => __( 'Posts', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Synced ChurchTools posts as cards – in a grid, as a list or in a carousel, with optional filter bar and numbered pagination. Also available as the Gutenberg blocks “ChurchTools: Posts list/grid/carousel”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_beitraege layout="grid" style="card" limit="6" columns="3" group="" filter="group,search" pagination="1"]',
		'attributes'  => [
			[ 'layout', '"grid"', __( '“grid” = card grid, “list” = row list, “carousel” = slider.', 'oikode-ct-suite' ) ],
			[ 'style', '"card"', __( 'Card style: “card” = image on top, “overlay” = text on image, “minimal” = text only.', 'oikode-ct-suite' ) ],
			[ 'limit', '6', __( 'Posts per page.', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Columns for grid/carousel (1–4).', 'oikode-ct-suite' ) ],
			[ 'group', '""', __( 'ChurchTools group: ID, ct-group-<id> slug or name, comma-separated; empty = all groups.', 'oikode-ct-suite' ) ],
			[ 'order', '"newest"', __( '“newest” or “oldest” first.', 'oikode-ct-suite' ) ],
			[ 'offset', '0', __( 'Skip the first N posts.', 'oikode-ct-suite' ) ],
			[ 'filter', '""', __( 'Filter bar fields: “group”, “search”, “sort” (comma-separated).', 'oikode-ct-suite' ) ],
			[ 'pagination', '"0"', __( '“1” = numbered pages below the list.', 'oikode-ct-suite' ) ],
			[ 'heading', '""', __( 'Optional heading above the list.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '“1” = featured image, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'image_ratio', '"16x9"', __( 'Image ratio: “16x9”, “4x3”, “1x1” or “original”.', 'oikode-ct-suite' ) ],
			[ 'show_date', '"1"', __( '“1” = show date, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_group', '"1"', __( '“1” = show group chip, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_excerpt', '"1"', __( '“1” = show excerpt, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'excerpt_words', '25', __( 'Max. words of the excerpt.', 'oikode-ct-suite' ) ],
			[ 'read_more', '"1"', __( '“0” = off, “1” = default label, text = custom label.', 'oikode-ct-suite' ) ],
			[ 'title_tag', '"h3"', __( 'HTML tag for the card title (h2–h4).', 'oikode-ct-suite' ) ],
			[ 'show_archive_link', '"0"', __( '“1” = “All posts →” link below the list.', 'oikode-ct-suite' ) ],
			[ 'empty_text', '""', __( 'Text when no posts are found (empty = default).', 'oikode-ct-suite' ) ],
			[ 'carousel_autoplay', '0', __( 'Carousel only: seconds between slides, 0 = off.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '"theme"', __( '“theme”, “group” (group colors) or “custom”.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color (hex) for color_mode="custom".', 'oikode-ct-suite' ) ],
			[ 'radius', '0', __( 'Corner radius in px.', 'oikode-ct-suite' ) ],
			[ 'gap', '0', __( 'Gap between cards in px.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_beitraege layout="grid" style="card" limit="3" columns="3"]',
	],
	'okcts_beitrag' => [
		'label'       => 'okcts_beitrag',
		'group'       => 'beitraege',
		'nav_label'   => __( 'Single post', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'One post as a large teaser card (image left, text right; or overlay). Also available as the Gutenberg block “ChurchTools: Post”.', 'oikode-ct-suite' ),
		'example'     => '[okcts_beitrag id="0" style="card" show_date="1" show_group="1" show_excerpt="1"]',
		'attributes'  => [
			[ 'id', '0', __( 'Post ID; 0 = newest post.', 'oikode-ct-suite' ) ],
			[ 'group', '""', __( 'Limit to groups when id="0" (ID, slug or name).', 'oikode-ct-suite' ) ],
			[ 'style', '"card"', __( '“card” = side-by-side, “overlay” = text on image.', 'oikode-ct-suite' ) ],
			[ 'image_ratio', '"original"', __( 'Image ratio: “16x9”, “4x3”, “1x1” or “original”.', 'oikode-ct-suite' ) ],
			[ 'show_date', '"1"', __( '“1” = show date, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_group', '"1"', __( '“1” = show group chip, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'show_excerpt', '"1"', __( '“1” = show excerpt, “0” = off.', 'oikode-ct-suite' ) ],
			[ 'excerpt_words', '40', __( 'Max. words of the excerpt.', 'oikode-ct-suite' ) ],
			[ 'read_more', '"1"', __( '“0” = off, “1” = default label, text = custom label.', 'oikode-ct-suite' ) ],
			[ 'title_tag', '"h2"', __( 'HTML tag for the card title (h2–h4).', 'oikode-ct-suite' ) ],
			[ 'color_mode', '"theme"', __( '“theme”, “group” (group colors) or “custom”.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Accent color (hex) for color_mode="custom".', 'oikode-ct-suite' ) ],
			[ 'radius', '0', __( 'Corner radius in px.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Additional CSS class for the wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_beitrag style="card"]',
	],
	// Pseudo-Einträge: eigene Inhalte statt Shortcode-Doku.
	'blocks'  => [
		'group'     => 'bloecke',
		'nav_label' => __( 'Overview', 'oikode-ct-suite' ),
	],
	'presets' => [
		'group'     => 'presets',
		'nav_label' => __( 'Shortcode presets', 'oikode-ct-suite' ),
	],
];

$ok_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'okcts_events'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! isset( $ok_shortcodes[ $ok_section ] ) ) {
	$ok_section = 'okcts_events';
}
$ok_sc = $ok_shortcodes[ $ok_section ];

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg(
		[ 'page' => Menu::SLUG_SHORTCODES, 'section' => $sec ],
		admin_url( 'admin.php' )
	);
};
?>
<?php
$ok_page_title = __( 'Shortcodes', 'oikode-ct-suite' );
$ok_page_desc  = __( 'Views for embedding synced ChurchTools data in pages and posts.', 'oikode-ct-suite' );
?>

<div class="ok-notice ok-notice-info"><p>
	<?php esc_html_e( 'Note: the old shortcodes (churchtools_events, cts_*) are not carried over – the new ones use the okcts_ prefix.', 'oikode-ct-suite' ); ?>
</p></div>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Available shortcodes', 'oikode-ct-suite' ); ?>">
		<?php foreach ( $ok_groups as $ok_gkey => $ok_glabel ) : ?>
			<div class="ok-nav-group"><?php echo esc_html( $ok_glabel ); ?></div>
			<?php foreach ( $ok_shortcodes as $ok_key => $ok_item ) : ?>
				<?php if ( $ok_gkey !== $ok_item['group'] ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<?php
				$ok_active = $ok_section === $ok_key ? 'is-active' : '';
				printf(
					'<a class="ok-nav-sub %s"%s href="%s">%s</a>',
					esc_attr( $ok_active ),
					$ok_active ? ' aria-current="location"' : '',
					esc_url( $ok_sec_url( $ok_key ) ),
					esc_html( $ok_item['nav_label'] )
				);
				?>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php if ( 'presets' === $ok_section ) :
			$ok_pnotice = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ok_presets = \Oikode\CtSuite\Presets::all();
			?>
			<?php if ( 'preset_saved' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Preset saved.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'preset_deleted' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Preset deleted.', 'oikode-ct-suite' ); ?></p></div>
			<?php elseif ( 'preset_error' === $ok_pnotice ) : ?>
				<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Preset could not be saved (name missing or limit reached).', 'oikode-ct-suite' ); ?></p></div>
			<?php endif; ?>

			<div class="ok-card ok-card-wide">
				<div class="ok-card-header">
					<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg></span>
					<h3><?php esc_html_e( 'Saved presets', 'oikode-ct-suite' ); ?></h3>
				</div>
				<div class="ok-card-body">
					<p class="ok-form-description" style="margin-bottom:12px;">
						<?php esc_html_e( 'Presets store frequently used attribute combinations for the [okcts_events] shortcode or the “ChurchTools: List” block. Selectable in the block editor under “Preset”; copyable here as a shortcode.', 'oikode-ct-suite' ); ?>
					</p>
					<?php if ( empty( $ok_presets ) ) : ?>
						<p class="ok-form-description"><?php esc_html_e( 'No presets created yet.', 'oikode-ct-suite' ); ?></p>
					<?php else : ?>
						<form id="okcts-bulk-presets" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete preset?', 'oikode-ct-suite' ) ); ?>');">
							<input type="hidden" name="action" value="okcts_settings" />
							<input type="hidden" name="okcts_section" value="presets" />
							<?php wp_nonce_field( 'okcts_settings' ); ?>
							<button type="submit" class="ok-button ok-button-secondary ok-button-small"><?php esc_html_e( 'Delete selected', 'oikode-ct-suite' ); ?></button>
						</form>
						<table class="ok-table">
							<thead>
								<tr>
									<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
									<th><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></th>
									<th><?php esc_html_e( 'Shortcode', 'oikode-ct-suite' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $ok_presets as $ok_pid => $ok_p ) : ?>
									<tr>
										<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="preset_delete_ids[]" value="<?php echo esc_attr( $ok_pid ); ?>" form="okcts-bulk-presets"></td>
										<td><strong><?php echo esc_html( $ok_p['name'] ); ?></strong></td>
										<td><code style="word-break:break-all;"><?php echo esc_html( \Oikode\CtSuite\Presets::to_shortcode( (array) $ok_p['atts'] ) ); ?></code></td>
										<td style="white-space:nowrap;">
											<button type="button" class="ok-button ok-button-secondary ok-button-small" onclick="navigator.clipboard && navigator.clipboard.writeText(this.closest('tr').querySelector('code').textContent)"><?php esc_html_e( 'Copy', 'oikode-ct-suite' ); ?></button>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Really delete preset?', 'oikode-ct-suite' ) ); ?>');">
												<input type="hidden" name="action" value="okcts_settings" />
												<input type="hidden" name="okcts_section" value="presets" />
												<input type="hidden" name="preset_delete" value="<?php echo esc_attr( $ok_pid ); ?>" />
												<?php wp_nonce_field( 'okcts_settings' ); ?>
												<button type="submit" class="ok-button ok-button-secondary ok-button-small"><?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_settings" />
				<input type="hidden" name="okcts_section" value="presets" />
				<?php wp_nonce_field( 'okcts_settings' ); ?>

				<div class="ok-card ok-card-wide">
					<div class="ok-card-header">
						<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>
						<h3><?php esc_html_e( 'Create preset', 'oikode-ct-suite' ); ?></h3>
					</div>
					<div class="ok-card-body">
						<table class="ok-form-table">
							<tr>
								<th scope="row"><label for="preset_name"><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="text" id="preset_name" name="preset_name" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. services (4 weeks)', 'oikode-ct-suite' ); ?>" required>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="preset_atts"><?php esc_html_e( 'Attributes', 'oikode-ct-suite' ); ?></label></th>
								<td>
									<input type="text" id="preset_atts" name="preset_atts" class="large-text" placeholder='limit="4" calendar="1,2" sort="asc" show_image="1"'>
									<span class="ok-form-description">
										<?php esc_html_e( 'Attribute string without brackets (key="value" …). The okcts_events attributes are allowed; a full [okcts_events …] notation is also accepted.', 'oikode-ct-suite' ); ?>
									</span>
								</td>
							</tr>
						</table>
					</div>
					<div class="ok-submit">
						<button type="submit" class="ok-button ok-button-primary">
							<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
							<?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?>
						</button>
					</div>
				</div>
			</form>
		<?php elseif ( 'blocks' === $ok_section ) : ?>
<div class="ok-card ok-card-wide" style="margin-bottom:16px;">
	<div class="ok-card-header">
		<h3><?php esc_html_e( 'Gutenberg blocks', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description" style="margin-bottom:8px;">
			<?php esc_html_e( 'All blocks live in the “Oikode ChurchTools” editor category and offer visual configuration in two tabs (Settings, Design) with live preview.', 'oikode-ct-suite' ); ?>
		</p>
		<table class="ok-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Block', 'oikode-ct-suite' ); ?></th>
					<th><?php esc_html_e( 'Shortcode', 'oikode-ct-suite' ); ?></th>
					<th><?php esc_html_e( 'Description', 'oikode-ct-suite' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: List', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_events</code> (layout="list")</td>
					<td><?php esc_html_e( 'Event list with 3 styles (modern, compact, minimal), month separators, tag filter.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Grid', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_grid</code></td>
					<td><?php esc_html_e( 'Card grid with 1–4 columns and dedicated grid styles (modern, compact, minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Calendar', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_calendar</code></td>
					<td><?php esc_html_e( 'Month, week and day views with AJAX navigation, info modes (icon, tooltip, click, direct) and detail modal.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Event', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_event</code></td>
					<td><?php esc_html_e( 'Single event as a card (card, split, minimal) – automatically the next match or via event selection.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Carousel', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_events</code> (layout="carousel")</td>
					<td><?php esc_html_e( 'Card slider with arrows/dots, 1–4 slides per view, optional autoplay, variants (cards, full, peek, minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Countdown', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_countdown</code></td>
					<td><?php esc_html_e( 'Countdown timer until the event – six variants (hero, card, ring, split, banner, minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Agenda', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_agenda</code></td>
					<td><?php esc_html_e( 'Agenda for the event – program items, songs and times, filterable via only/exclude/types.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Groups', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_groups</code></td>
					<td><?php esc_html_e( 'Group directory with image, meeting time and optional leadership – grid or list.', 'oikode-ct-suite' ); ?></td>
				</tr>
			</tbody>
		</table>
	</div>
</div>

		<?php else : ?>
		<div class="ok-card ok-card-wide">
			<div class="ok-card-header">
				<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></span>
				<h3><?php echo esc_html( $ok_sc['nav_label'] ); ?> <code><?php echo esc_html( '[' . $ok_sc['label'] . ']' ); ?></code></h3>
				<?php if ( 'verfuegbar' === $ok_sc['status'] ) : ?>
					<span class="ok-badge ok-badge-success"><?php esc_html_e( 'Available', 'oikode-ct-suite' ); ?></span>
				<?php else : ?>
					<span class="ok-badge ok-badge-secondary"><?php esc_html_e( 'Scheduled', 'oikode-ct-suite' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="ok-card-body">
				<p><?php echo esc_html( $ok_sc['description'] ); ?></p>

				<p class="ok-form-description">
					<?php esc_html_e( 'Usage:', 'oikode-ct-suite' ); ?>
					<code><?php echo esc_html( $ok_sc['example'] ); ?></code>
				</p>

				<?php if ( ! empty( $ok_sc['attributes'] ) ) : ?>
					<table class="ok-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Attribute', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Default', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Description', 'oikode-ct-suite' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ok_sc['attributes'] as $ok_attr ) : ?>
								<tr>
									<td><code><?php echo esc_html( $ok_attr[0] ); ?></code></td>
									<td><code><?php echo esc_html( $ok_attr[1] ); ?></code></td>
									<td><?php echo esc_html( $ok_attr[2] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<?php if ( 'verfuegbar' === $ok_sc['status'] && '' !== $ok_sc['preview'] ) : ?>
					<details class="ok-preview">
						<summary><?php esc_html_e( 'Preview', 'oikode-ct-suite' ); ?> (<code><?php echo esc_html( $ok_sc['preview'] ); ?></code>)</summary>
						<div class="ok-preview-frame">
							<?php echo do_shortcode( $ok_sc['preview'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</details>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
	</div>
</div>
