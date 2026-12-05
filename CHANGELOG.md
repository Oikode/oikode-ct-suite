# Changelog

## 0.3.13

### Fixed
- `ok-ctsuite-calendar.js`: `MutationObserver.observe(document.body)` schlug fehl, wenn das Skript vor `</body>` lief (Editor-Kontext) – Observer startet jetzt sicher nach DOMContentLoaded bzw. auf `document.documentElement`; `initCalendar` wartet auf vorhandenes `document.body`

## 0.3.12

### Changed
- Termin- / Countdown-Blöcke: Filter-Panel (Kalender, Tags, Sortierung, Zeitraum) steht jetzt VOR der Terminauswahl; Kalender- und Tag-Auswahl filtern die Termin-Liste live – Auswahl eines Terms ersetzt die Filter; nicht mehr passende Auswahl wird automatisch zurückgesetzt

## 0.3.11

### Fixed
- Karussell-Block: „Fehler beim Laden des Blocks“ im Editor – JS-Attribut `id` fehlte in der PHP-Definition (REST `rest_additional_properties_forbidden`); `id` aus den Carousel-Block-Attributen entfernt
- PHP-Warnings `Undefined array key` in den Render-Callbacks bei fehlenden Attributen (`??`-Fallbacks)

## 0.3.10

### Fixed
- Countdown-Variante „hero“: Hintergrundbild fehlte (zwei `style`-Attribute – das zweite wurde vom Browser ignoriert); jetzt ein zusammengeführtes Attribut
- Countdown-Timer + Carousel in der Gutenberg-Vorschau: Frontend-JS werden als Dependencies der Extra-Blocks geladen; Carousel initialisiert per MutationObserver auch nach SSR-Nachladen

## 0.3.9

### Added
- Termin- / Countdown-Blöcke: Dropdown zur Auswahl eines einzelnen Termins (kommende Termine, DB-ID) – ersetzt die Filter, wenn gesetzt

## 0.3.8

### Fixed
- Block-Titel vereinheitlicht: „ChurchTools: Termin/Countdown/Karussell“ statt „Kirchenuhr …“

## 0.3.7

### Added
- `okcts_event` – Einzeltermin (per `id` oder erster Filter-Treffer), Varianten `card | split | minimal` – portiert aus `cts_event`
- `okcts_countdown` – Live-Countdown (Tage/Std/Min/Sek via JS) zum nächsten Termin, Varianten `hero | card | minimal` – portiert aus `cts_countdown`
- `okcts_carousel` – Slider-Variante des Rasters (Scroll-Snap, Pfeile, Punkte, Autoplay/Loop), Stile `modern | compact | minimal` – portiert aus `cts_carousel`
- 3 neue Gutenberg-Blöcke: `oikode-ct-suite/event`, `/countdown`, `/carousel` mit Inspector-Controls und SSR-Vorschau
- `EventsRepository::get_by_id()` für ID-basierte Termin-Auflösung
- Admin-Doku (`shortcodes.php`): alle neuen Shortcodes mit vollständigen Attributen, neuen Gruppen „Karussell" u. ä.

### Changed
- Grid-Karten-Markup in `grid_card_html()` extrahiert – wird von `okcts_grid` und `okcts_carousel` geteilt

## 0.3.6

### Changed
- Plugin umbenannt in „Oikode ChurchTools Suite"
- readme.txt für wordpress.org-Verzeichnis

## 0.3.5

### Fixed
- Datumsbox (Liste + Raster) zeigte bei abweichendem WP-`date_format` (z. B. `F j, Y`) den Monatsnamen statt der Tageszahl – neuer `Time::day_num()`

## 0.3.4

### Added
- Einstellungen: neue Sektion „Demo" unter Verbindung – nur auf Demo-Subsites (Marker `ok_demo_site`), Inhalt via `okcts_settings_demo`-Hook (z. B. vom oikode-demo Plugin)

## 0.3.3

### Fixed
- Update-Checker: `response`-Einträge als Objekt übergeben (Plugin_Upgrader erwartet `->package`)

## 0.3.2

### Added
- Update-Checker: fragt GitHub-Releases ab und bietet Updates im WordPress-Update-System an
- Aktiv nur auf dev-oikode.test (Hostname-Check, per `OKCTS_UPDATE_CHECK` oder Filter `okcts_update_check_enabled` steuerbar)

## 0.3.1

### Fixed
- Release-Workflow: ZIP-Build korrigiert

## 0.3.0

### Added
- Neuer Shortcode `[okcts_grid]` – Raster als eigener Shortcode (1:1 zum Block „ChurchTools: Raster")
- Neuer Shortcode `[okcts_calendar]` mit Monats-, Wochen- und Tagesansicht (umschaltbar), AJAX-Navigation ohne Reload und Detail-Modal
- Neuer Gutenberg-Block `oikode-ct-suite/grid` – Raster wurde vom „ChurchTools: Liste"-Block getrennt
- Alle Blöcke umbenannt mit „ChurchTools"-Präfix: „ChurchTools: Liste", „ChurchTools: Raster", „ChurchTools: Kalender"
- Einheitliche `event_info`-Einstellung (direct, icon, tooltip, click, none) für Termine und Kalender
- Kompakte Block-Sidebar: Segment-Auswahl statt Dropdowns, PanelAccordion korrigiert

## 0.2.0

### Added
- Shortcode `[okcts_events]` mit vielen Optionen (limit, calendar, sort, show_*, time_range, month_separator, tags, style, class)
- Gutenberg-Block „ChurchTools Termine" mit Server-Side-Render und Live-Vorschau
- Drei Darstellungsstile: modern, compact, minimal
- Dienste/Services-Anzeige (gruppiert: Dienst: Personen)
- Kalender- und Tag-Filter
- Terminbilder mit Fallback (Event → Kalender)
- Monatstrenner in der Terminliste

## 0.1.0

### Added
- Grundstruktur angelegt (Platzhalter)
