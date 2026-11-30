=== Oikode ChurchTools Integration Suite ===
Contributors: oikode
Tags: churchtools, api, calendar, events, suite
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 0.3.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Suite zur Anbindung an ChurchTools APIs – Kalender, Termine, Dienste und mehr.

== Changelog ==

= 0.3.0 =
* Neuer Shortcode `[okcts_grid]` – Raster als eigener Shortcode (1:1 zum Block „ChurchTools: Raster"); `layout="grid"` in `okcts_events` bleibt als Legacy
* Neuer Shortcode `[okcts_calendar]` mit Monats-, Wochen- und Tagesansicht (umschaltbar), AJAX-Navigation ohne Reload und Detail-Modal
* Neuer Gutenberg-Block `oikode-ct-suite/grid` – Raster wurde vom „ChurchTools: Liste"-Block getrennt
* Alle Blöcke umbenannt mit „ChurchTools"-Präfix: „ChurchTools: Liste", „ChurchTools: Raster", „ChurchTools: Kalender"
* Einheitliche `event_info`-Einstellung (direct, icon, tooltip, click, none) für Termine und Kalender
* Kompakte Block-Sidebar: Segment-Auswahl statt Dropdowns, PanelAccordion korrigiert

= 0.2.0 =
* Shortcode `[okcts_events]` mit vielen Optionen (limit, calendar, sort, show_*, time_range, month_separator, tags, style, class)
* Gutenberg-Block „ChurchTools Termine" mit Server-Side-Render und Live-Vorschau
* Drei Darstellungsstile: modern, compact, minimal
* Dienste/Services-Anzeige (gruppiert: Dienst: Personen)
* Kalender- und Tag-Filter
* Terminbilder mit Fallback (Event → Kalender)
* Monatstrenner in der Terminliste

= 0.1.0 =
* Grundstruktur angelegt (Platzhalter)
