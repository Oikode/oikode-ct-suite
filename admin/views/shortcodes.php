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
	'listen'     => __( 'Listen-Ansichten', 'oikode-ct-suite' ),
	'raster'     => __( 'Raster-Ansichten', 'oikode-ct-suite' ),
	'kalender'   => __( 'Kalender-Ansichten', 'oikode-ct-suite' ),
	'einzel'     => __( 'Einzeltermin-Ansichten', 'oikode-ct-suite' ),
	'ablauf'     => __( 'Ablauf-Ansichten', 'oikode-ct-suite' ),
	'gruppen'    => __( 'Gruppen-Ansichten', 'oikode-ct-suite' ),
];

$ok_shortcodes = [
	'okcts_events' => [
		'label'       => 'okcts_events',
		'group'       => 'listen',
		'nav_label'   => __( 'Termin-Liste', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Liste kommender oder vergangener Termine aus den synchronisierten ChurchTools-Daten. Auch als Gutenberg-Block „ChurchTools: Liste" in der Kategorie „Oikode ChurchTools" verfügbar. Raster-Variante: okcts_grid / Block „ChurchTools: Raster".', 'oikode-ct-suite' ),
		'example'     => '[okcts_events limit="5" layout="list" date_mode="day" archive="0" calendar="" sort="asc" show_location="1" show_time="1" show_calendar="1" show_services="0" show_image="0" time_range="0" month_separator="1" tags="" style="modern"]',
		'attributes'  => [
			[ 'limit', '5', __( 'Maximale Anzahl Einträge (1–100).', 'oikode-ct-suite' ) ],
			[ 'layout', '"list"', __( '„list" = Liste, „carousel" = Karussell (Pfeile, Punkte, optionaler Autoplay). „grid" ist veraltet → eigener Shortcode okcts_grid.', 'oikode-ct-suite' ) ],
			[ 'carousel_variant', '"cards"', __( 'Karussell-Variante: „cards" = N Karten (columns), „full" = 1 große Slide, „peek" = nächste Karte blinzelt rein, „minimal" = kompakt ohne Bild (nur layout="carousel").', 'oikode-ct-suite' ) ],
			[ 'carousel_autoplay', '"0"', __( 'Autoplay-Intervall in Sekunden (0–60, 0 = aus) – nur bei layout="carousel"; pausiert bei Hover/Fokus.', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Veraltet → okcts_grid (Grid-Spalten 1–4).', 'oikode-ct-suite' ) ],
			[ 'grid_style', '"modern"', __( 'Veraltet → okcts_grid; „modern" = große Bilder, „compact" = kleinere Bilder, „minimal" = ohne Bilder.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '„1" = nur vergangene Termine (Archiv, bis heute), „0" = kommende Termine (ab heute).', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '„now" = ab/bis jetzt (Uhrzeitgenau), „day" = ab/bis heute 0:00 Uhr.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs; leer = alle synchronisierten Kalender.', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '„asc" = aufsteigend (nächste zuerst), „desc" = absteigend.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '„1" = Ortsangabe anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '„1" = Uhrzeit anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '„1" = Kalendername anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '„1" = zugeordnete Dienste + Personen in der rechten Spalte anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"0"', __( '„1" = Termin-/Kalender-Bild als Thumbnail links anzeigen (nur wenn vorhanden).', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '„1" = Endzeit anzeigen („10:30 Uhr – 12:00 Uhr"), „0" = nur Startzeit.', 'oikode-ct-suite' ) ],
			[ 'month_separator', '"1"', __( '„1" = Monatstrenner („November 2026") zwischen den Gruppen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Kommagetrennte Tags als ODER-Filter; leer = alle Tags.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '„1" = Beschreibung/Zusatzinfos anzeigen, „0" = nur Titel + Meta.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. Zeichen der Beschreibung (z. B. „120"); 0 = Standard (20 Wörter).', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Akzentfarbe als Hex (z. B. „#2563eb") für Datumsbox, Punkte und Hover.', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Textfarbe als Hex; leer = Standard.', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Hintergrundfarbe der Karten als Hex; leer = Weiß.', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Eckenradius in px (0–40); leer/0 = Standard.', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Abstand zwischen den Terminen in px (0–80); leer/0 = Standard 16px.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Eigenes CSS – wird automatisch auf diesen Block begrenzt.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"direct"', __( 'Info-Art pro Termin – genau eine: „direct" = Infos direkt inline, „icon" = ℹ-Icon (öffnet Modal), „tooltip" = Mouseover-Tooltip, „click" = Klick öffnet Detail-Modal, „none" = keine Info. Leer = automatisch.', 'oikode-ct-suite' ) ],
			[ 'event_action', '""', __( 'Veraltet → event_info; „modal" entspricht event_info="click".', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Farbmodus: „calendar" = Kalenderfarben aus CT, „theme" = Standard-Design, „custom" = eigene Farben (color_*).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( 'Veraltet → color_mode; „1" = Kalenderfarben, „0" = Theme-Farbe.', 'oikode-ct-suite' ) ],
			[ 'style', '"modern"', __( '„modern" = große Karten, „compact" = platzsparend, „minimal" = schlichte Liste ohne Karten (nur layout="list").', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_events limit="3" date_mode="day" show_services="1" show_image="1"]',
	],
	'okcts_grid' => [
		'label'       => 'okcts_grid',
		'group'       => 'raster',
		'nav_label'   => __( 'Raster', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Raster-Ansicht kommender oder vergangener Termine als Karten (Bild oben, Datum-Badge). Unterstützt dieselben Filter und Design-Optionen wie okcts_events, plus eigene Grid-Stile und Spaltenzahl. Auch als Gutenberg-Block „ChurchTools: Raster" verfügbar.', 'oikode-ct-suite' ),
		'example'     => '[okcts_grid limit="6" columns="3" grid_style="modern" date_mode="day" archive="0" calendar="" sort="asc" show_location="1" show_time="1" show_calendar="1" show_services="0" time_range="0" month_separator="1" tags=""]',
		'attributes'  => [
			[ 'limit', '5', __( 'Maximale Anzahl Einträge (1–100).', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Anzahl Spalten (1–4); wird auf mobilen Geräten automatisch reduziert.', 'oikode-ct-suite' ) ],
			[ 'grid_style', '"modern"', __( '„modern" = große Bilder, „compact" = kleinere Bilder/Abstände, „minimal" = ohne Bilder, schlichte Karten ohne Rahmen.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '„1" = nur vergangene Termine (Archiv, bis heute), „0" = kommende Termine (ab heute).', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '„now" = ab/bis jetzt (Uhrzeitgenau), „day" = ab/bis heute 0:00 Uhr.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs; leer = alle synchronisierten Kalender.', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '„asc" = aufsteigend (nächste zuerst), „desc" = absteigend.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '„1" = Ortsangabe anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '„1" = Uhrzeit anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '„1" = Kalendername anzeigen, „0" = ausblenden.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '„1" = zugeordnete Dienste + Personen anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '„1" = Termin-/Kalender-Bild anzeigen (Standard im Raster); „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '„1" = Endzeit anzeigen („10:30 Uhr – 12:00 Uhr"), „0" = nur Startzeit.', 'oikode-ct-suite' ) ],
			[ 'month_separator', '"1"', __( '„1" = Monatstrenner zwischen den Gruppen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Kommagetrennte Tags als ODER-Filter; leer = alle Tags.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '„1" = Beschreibung anzeigen, „0" = nur Titel + Meta.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. Zeichen der Beschreibung (0 = Standard 20 Wörter).', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Akzentfarbe als Hex (z. B. „#2563eb").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Textfarbe als Hex; leer = Standard.', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Hintergrundfarbe der Karten als Hex; leer = Weiß.', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Eckenradius in px (0–40); leer/0 = Standard.', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Abstand zwischen den Karten in px (0–80); leer/0 = Standard.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Eigenes CSS – wird automatisch auf diesen Block begrenzt.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"direct"', __( 'Info-Art pro Termin: „direct" = Infos direkt, „icon" = ℹ-Icon (öffnet Modal), „tooltip" = Mouseover-Tooltip, „click" = Klick öffnet Detail-Modal, „none" = keine Info.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Farbmodus: „calendar" = Kalenderfarben aus CT, „theme" = Standard-Design, „custom" = eigene Farben.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_grid limit="3" columns="3" date_mode="day"]',
	],
	'okcts_calendar' => [
		'label'       => 'okcts_calendar',
		'group'       => 'kalender',
		'nav_label'   => __( 'Monatskalender', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Kalender mit Monats-, Wochen- und Tagesansicht (umschaltbar), Navigation ohne Reload, Tooltip- + Klick-Details (Modal). Auch als Gutenberg-Block „ChurchTools: Kalender" verfügbar. Portiert aus cts_calendar.', 'oikode-ct-suite' ),
		'example'     => '[okcts_calendar calendar="" view="month" show_location="1" show_time="1"]',
		'attributes'  => [
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs; leer = alle synchronisierten Kalender.', 'oikode-ct-suite' ) ],
			[ 'view', '"month"', __( 'Startansicht: „month" = Monat, „week" = Woche, „day" = Tag. Im Frontend per Klick umschaltbar.', 'oikode-ct-suite' ) ],
			[ 'date', '""', __( 'Anker-Datum (Y-m-d) für die Ansicht; leer = heute.', 'oikode-ct-suite' ) ],
			[ 'event_info', '"icon"', __( 'Info-Art pro Termin – genau eine: „direct" = Ort direkt im Badge, „tooltip" = Mouseover-Tooltip, „click" = Klick öffnet Detail-Modal, „icon" = ℹ-Icon (öffnet Modal), „none" = keine Info. Leer = automatisch.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Kommagetrennte Tags (ODER-Filter) – nur Termine mit diesen Tags werden angezeigt.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '„1" = Kalendername in Tagesansicht und Tooltip anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '„1" = Endzeit in Badge/Tooltip anzeigen („von – bis"), „0" = nur Startzeit.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"1"', __( '„1" = zugewiesene Dienste im Detail-Modal anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '„1" = Ort im Tooltip/Details anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '„1" = Uhrzeit im Badge/Tooltip anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'info_icon', '"1"', __( 'Veraltet → event_info; nur noch für Rückwärtskompatibilität.', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Farbmodus: „calendar" = Kalenderfarben aus CT, „theme" = Standard, „custom" = eigene Farben.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Akzentfarbe für Badges + Heute-Hervorhebung (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Textfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Hintergrundfarbe des Kalenders (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '"0"', __( 'Eckenradius in px (0–40, 0 = Standard 12px).', 'oikode-ct-suite' ) ],
			[ 'gap', '"0"', __( 'Abstand zwischen Tageszellen in px (0–20, 0 = Standard).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( 'Veraltet → color_mode; „1" = Kalenderfarben, „0" = Theme-Farbe.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Eigenes CSS – wird automatisch auf diesen Block begrenzt.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_calendar calendar="" view="month" show_location="1" show_time="1"]',
	],
	'okcts_event' => [
		'label'       => 'okcts_event',
		'group'       => 'einzel',
		'nav_label'   => __( 'Einzeltermin', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Einzelner Termin als Karte: Standard ist der nächste kommende Termin (bzw. erster Treffer der Filter); mit id="…" ein bestimmter Termin per Datenbank-ID. Varianten: card | split | minimal. Auch als Gutenberg-Block „ChurchTools: Termin" verfügbar. Portiert aus cts_event.', 'oikode-ct-suite' ),
		'example'     => '[okcts_event id="" calendar="" style="card"]',
		'attributes'  => [
			[ 'id', '0', __( 'Datenbank-ID des Termins; 0 = automatisch (nächster kommender bzw. erster Treffer der Filter).', 'oikode-ct-suite' ) ],
			[ 'style', '"card"', __( 'Variante: „card" = Karte mit Bild oben, „split" = Bild links/Text rechts, „minimal" = kompakte Zeile ohne Bild.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs; leer = alle synchronisierten Kalender.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Kommagetrennte Tags (ODER-Filter).', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '„asc" = chronologisch aufsteigend, „desc" = absteigend.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '„1" = auch vergangene Termine berücksichtigen.', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '„now" = ab aktueller Uhrzeit, „day" = ab heute 00:00 Uhr.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '„1" = Termin-/Kalenderbild anzeigen, „0" = nur Datumsplatzhalter.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '„1" = Ort anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '„1" = Uhrzeit anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '„1" = Zeitraum („von – bis") anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '„1" = Kalendername anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '„1" = zugewiesene Dienste anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '„1" = Beschreibung anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. Zeichen der Beschreibung (0 = automatisch).', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Farbmodus: „calendar" = Kalenderfarben, „theme" = Standard, „custom" = eigene Farben.', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Akzentfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Textfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Hintergrundfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Eckenradius in px (0–40, leer = Standard).', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Abstand in px (0–80, leer = Standard).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( '„1" = Kalenderfarben verwenden (wenn color_mode leer).', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Eigenes CSS – wird automatisch auf diesen Block begrenzt.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_event style="card" show_image="1"]',
	],
	'okcts_countdown' => [
		'label'       => 'okcts_countdown',
		'group'       => 'einzel',
		'nav_label'   => __( 'Countdown', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Einzelner Termin mit Countdown-Timer (Tage/Std/Min/Sek). Sechs Varianten: hero, card, ring, split, banner, minimal. Auch als Gutenberg-Block „ChurchTools: Countdown".', 'oikode-ct-suite' ),
		'example'     => '[okcts_countdown id="" style="hero"]',
		'attributes'  => [
			[ 'id', '0', __( 'Datenbank-ID des Termins; 0 = automatisch (nächster kommender bzw. erster Treffer der Filter).', 'oikode-ct-suite' ) ],
			[ 'style', '"hero"', __( 'Variante: „hero" = Vollbild (Timer links), „card" = Karte, „ring" = zentrierte Kreise, „split" = Bild links + Timer rechts, „banner" = schmale Leiste, „minimal" = kompakt.', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs; leer = alle synchronisierten Kalender.', 'oikode-ct-suite' ) ],
			[ 'tags', '""', __( 'Kommagetrennte Tags (ODER-Filter).', 'oikode-ct-suite' ) ],
			[ 'sort', '"asc"', __( '„asc" = chronologisch aufsteigend, „desc" = absteigend.', 'oikode-ct-suite' ) ],
			[ 'archive', '"0"', __( '„1" = auch vergangene Termine berücksichtigen.', 'oikode-ct-suite' ) ],
			[ 'date_mode', '"now"', __( '„now" = ab aktueller Uhrzeit, „day" = ab heute 00:00 Uhr.', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '„1" = Termin-/Kalenderbild anzeigen, „0" = nur Datumsplatzhalter.', 'oikode-ct-suite' ) ],
			[ 'show_location', '"1"', __( '„1" = Ort anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_time', '"1"', __( '„1" = Uhrzeit anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'time_range', '"0"', __( '„1" = Zeitraum („von – bis") anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_calendar', '"1"', __( '„1" = Kalendername anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_services', '"0"', __( '„1" = zugewiesene Dienste anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_info', '"1"', __( '„1" = Beschreibung anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'info_chars', '"0"', __( 'Max. Zeichen der Beschreibung (0 = automatisch).', 'oikode-ct-suite' ) ],
			[ 'color_primary', '""', __( 'Akzentfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_text', '""', __( 'Textfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'color_bg', '""', __( 'Hintergrundfarbe (nur color_mode="custom").', 'oikode-ct-suite' ) ],
			[ 'radius', '""', __( 'Eckenradius in px (0–40, leer = Standard).', 'oikode-ct-suite' ) ],
			[ 'gap', '""', __( 'Abstand in px (0–80, leer = Standard).', 'oikode-ct-suite' ) ],
			[ 'use_calendar_colors', '"1"', __( '„1" = Kalenderfarben verwenden (wenn color_mode leer).', 'oikode-ct-suite' ) ],
			[ 'color_mode', '""', __( 'Farbmodus: „calendar" = Kalenderfarben, „theme" = Standard, „custom" = eigene Farben.', 'oikode-ct-suite' ) ],
			[ 'custom_css', '""', __( 'Eigenes CSS – wird automatisch auf diesen Block begrenzt.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_countdown style="card"]',
	],
	'okcts_agenda' => [
		'label'       => 'okcts_agenda',
		'group'       => 'ablauf',
		'nav_label'   => __( 'Ablauf', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Ablaufprogramm eines Termins (Programmpunkte, Lieder, Zeiten) aus den synchronisierten Daten. Auch als Gutenberg-Block „ChurchTools: Ablauf" verfügbar.', 'oikode-ct-suite' ),
		'example'     => '[okcts_agenda event="" show_times="1" show_songs="1" show_headers="1" only="" exclude="" types=""]',
		'attributes'  => [
			[ 'event', '""', __( 'Termin-Auswahl; leer = automatisch (nächster Termin).', 'oikode-ct-suite' ) ],
			[ 'calendar', '""', __( 'Kommagetrennte ChurchTools-Kalender-IDs zur Eingrenzung der automatischen Terminwahl.', 'oikode-ct-suite' ) ],
			[ 'title', '""', __( 'Eigener Titel über dem Ablauf (leer = Titel des Termins).', 'oikode-ct-suite' ) ],
			[ 'show_title', '"1"', __( '„1" = Titel anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_times', '"1"', __( '„1" = Uhrzeiten der Programmpunkte anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_songs', '"1"', __( '„1" = Lieder anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_song_details', '"0"', __( '„1" = Lied-Details (z. B. Strophen) anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_duration', '"0"', __( '„1" = Dauer der Programmpunkte anzeigen.', 'oikode-ct-suite' ) ],
			[ 'show_before', '"0"', __( '„1" = auch Punkte vor dem eigentlichen Beginn anzeigen (z. B. Vorabend).', 'oikode-ct-suite' ) ],
			[ 'show_headers', '"1"', __( '„1" = Abschnitts-Überschriften anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_note', '"1"', __( '„1" = Hinweis-Texte anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'only', '""', __( 'Nur Programmpunkte anzeigen, deren Name dem Muster entspricht (kommagetrennt, *-Platzhalter).', 'oikode-ct-suite' ) ],
			[ 'exclude', '""', __( 'Programmpunkte ausblenden (kommagetrennt, *-Platzhalter).', 'oikode-ct-suite' ) ],
			[ 'types', '""', __( 'Nur bestimmte Punkt-Typen anzeigen (kommagetrennt).', 'oikode-ct-suite' ) ],
			[ 'global_filter', '"1"', __( '„1" = globale Ablauf-Filter der Suite-Einstellungen anwenden, „0" = ignorieren.', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_agenda show_songs="1" show_duration="1"]',
	],
	'okcts_groups' => [
		'label'       => 'okcts_groups',
		'group'       => 'gruppen',
		'nav_label'   => __( 'Gruppen', 'oikode-ct-suite' ),
		'status'      => 'verfuegbar',
		'description' => __( 'Gruppenverzeichnis aus den synchronisierten ChurchTools-Gruppen – mit Bild, Treffzeit und optionaler Leitung. Auch als Gutenberg-Block „ChurchTools: Gruppen" verfügbar.', 'oikode-ct-suite' ),
		'example'     => '[okcts_groups ids="" layout="grid" columns="3" show_image="1" show_note="1" show_meeting="1" show_leaders="0"]',
		'attributes'  => [
			[ 'ids', '""', __( 'Kommagetrennte Gruppen-IDs; leer = alle ausgewählten Gruppen.', 'oikode-ct-suite' ) ],
			[ 'layout', '"grid"', __( '„grid" = Karten-Raster, „list" = Liste.', 'oikode-ct-suite' ) ],
			[ 'columns', '3', __( 'Anzahl Spalten bei layout="grid" (1–4).', 'oikode-ct-suite' ) ],
			[ 'show_image', '"1"', __( '„1" = Gruppenbild anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_note', '"1"', __( '„1" = Beschreibung/Hinweis anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'note_chars', '160', __( 'Max. Zeichen der Beschreibung.', 'oikode-ct-suite' ) ],
			[ 'show_meeting', '"1"', __( '„1" = Treffzeit/-ort anzeigen, „0" = aus.', 'oikode-ct-suite' ) ],
			[ 'show_leaders', '"0"', __( '„1" = Leitung anzeigen (setzt aktivierten Personen-Sync voraus).', 'oikode-ct-suite' ) ],
			[ 'class', '""', __( 'Zusätzliche CSS-Klasse für den Wrapper.', 'oikode-ct-suite' ) ],
		],
		'preview'     => '[okcts_groups layout="grid" columns="3" show_meeting="1"]',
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
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Shortcodes', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Ansichten für die Einbindung synchronisierter ChurchTools-Daten in Seiten und Beiträge.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-notice ok-notice-info"><p>
	<?php esc_html_e( 'Hinweis: Die alten Shortcodes (churchtools_events, cts_*) werden nicht übernommen – die neuen nutzen das Präfix okcts_.', 'oikode-ct-suite' ); ?>
</p></div>

<div class="ok-card ok-card-wide" style="margin-bottom:16px;">
	<div class="ok-card-header">
		<h3><?php esc_html_e( 'Gutenberg-Blöcke', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description" style="margin-bottom:8px;">
			<?php esc_html_e( 'Alle Blöcke finden sich in der Editor-Kategorie „Oikode ChurchTools" und bieten eine visuelle Konfiguration in zwei Tabs (Einstellungen, Design) mit Live-Vorschau.', 'oikode-ct-suite' ); ?>
		</p>
		<table class="ok-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Block', 'oikode-ct-suite' ); ?></th>
					<th><?php esc_html_e( 'Shortcode', 'oikode-ct-suite' ); ?></th>
					<th><?php esc_html_e( 'Beschreibung', 'oikode-ct-suite' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Liste', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_events</code> (layout="list")</td>
					<td><?php esc_html_e( 'Terminliste mit 3 Stilen (Modern, Kompakt, Minimal), Monatstrennern, Tag-Filter.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Raster', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_grid</code></td>
					<td><?php esc_html_e( 'Karten-Raster mit 1–4 Spalten und eigenen Grid-Stilen (Modern, Kompakt, Minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Kalender', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_calendar</code></td>
					<td><?php esc_html_e( 'Monats-, Wochen- und Tagesansicht mit AJAX-Navigation, Info-Modi (Icon, Tooltip, Klick, Direkt) und Detail-Modal.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Termin', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_event</code></td>
					<td><?php esc_html_e( 'Einzelner Termin als Karte (Karte, Geteilt, Minimal) – automatisch der nächste Treffer oder per Termin-Auswahl.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Karussell', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_events</code> (layout="carousel")</td>
					<td><?php esc_html_e( 'Karten-Slider mit Pfeilen/Punkten, 1–4 Slides pro Ansicht, optionaler Autoplay, Varianten (cards, full, peek, minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Countdown', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_countdown</code></td>
					<td><?php esc_html_e( 'Countdown-Timer bis zum Termin – sechs Varianten (Hero, Karte, Ring, Geteilt, Banner, Minimal).', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Ablauf', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_agenda</code></td>
					<td><?php esc_html_e( 'Ablaufprogramm zum Termin – Programmpunkte, Lieder und Zeiten, filterbar per only/exclude/types.', 'oikode-ct-suite' ); ?></td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'ChurchTools: Gruppen', 'oikode-ct-suite' ); ?></strong></td>
					<td><code>okcts_groups</code></td>
					<td><?php esc_html_e( 'Gruppenverzeichnis mit Bild, Treffzeit und optionaler Leitung – Raster oder Liste.', 'oikode-ct-suite' ); ?></td>
				</tr>
			</tbody>
		</table>
	</div>
</div>

<div class="ok-settings-layout">

	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Verfügbare Shortcodes', 'oikode-ct-suite' ); ?>">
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
		<div class="ok-card ok-card-wide">
			<div class="ok-card-header">
				<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></span>
				<h3><?php echo esc_html( $ok_sc['nav_label'] ); ?> <code><?php echo esc_html( '[' . $ok_sc['label'] . ']' ); ?></code></h3>
				<?php if ( 'verfuegbar' === $ok_sc['status'] ) : ?>
					<span class="ok-badge ok-badge-success"><?php esc_html_e( 'Verfügbar', 'oikode-ct-suite' ); ?></span>
				<?php else : ?>
					<span class="ok-badge ok-badge-secondary"><?php esc_html_e( 'Geplant', 'oikode-ct-suite' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="ok-card-body">
				<p><?php echo esc_html( $ok_sc['description'] ); ?></p>

				<p class="ok-form-description">
					<?php esc_html_e( 'Verwendung:', 'oikode-ct-suite' ); ?>
					<code><?php echo esc_html( $ok_sc['example'] ); ?></code>
				</p>

				<?php if ( ! empty( $ok_sc['attributes'] ) ) : ?>
					<table class="ok-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Attribut', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Standard', 'oikode-ct-suite' ); ?></th>
								<th><?php esc_html_e( 'Beschreibung', 'oikode-ct-suite' ); ?></th>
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
						<summary><?php esc_html_e( 'Vorschau', 'oikode-ct-suite' ); ?> (<code><?php echo esc_html( $ok_sc['preview'] ); ?></code>)</summary>
						<div class="ok-preview-frame">
							<?php echo do_shortcode( $ok_sc['preview'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</details>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
