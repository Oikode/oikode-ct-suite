=== Oikode ChurchTools Suite ===
Contributors: oikode
Tags: churchtools, kirche, kalender, termine, events, api
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.3.0.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Kirchentermine, Gottesdienste und Dienste aus ChurchTools in WordPress anzeigen – als Liste, Raster, Kalender, Einzeltermin, Karussell, Countdown, Ablauf oder Gruppenverzeichnis, per Shortcode oder Gutenberg-Block.

== Description ==

Oikode ChurchTools Suite verbindet WordPress mit Eurer ChurchTools-Instanz. Termine, Gottesdienste und Dienste werden synchronisiert und lassen sich flexibel auf der Website einbinden.

**Highlights**

* Sieben Shortcodes: `[okcts_events]` (Liste), `[okcts_grid]` (Raster), `[okcts_calendar]` (Kalender mit Monats-, Wochen- und Tagesansicht), `[okcts_event]` (Einzeltermin), `[okcts_countdown]` (Countdown-Timer, 6 Varianten), `[okcts_agenda]` (Ablauf), `[okcts_groups]` (Gruppen)
* Acht Gutenberg-Blöcke mit Live-Vorschau: Liste, Raster, Kalender, Termin, Karussell, Countdown, Ablauf, Gruppen
* Detail-Modal, Info-Tooltips und direkte Verlinkung – je nach Einstellung
* Termine mit Zeit, Ort, Kalender-Zugehörigkeit, Beschreibung und zugeteilten Diensten (Personen)
* Kalender-Bilder als Fallback für Terminbilder (Event-Bild → Kalender-Bild → Standard)
* Automatische Synchronisation per Cron oder manuell im Admin
* Kein ChurchTools-Account nötig: API-Token oder Login-Verfahren

== External services ==

This plugin connects to the following external services:

* **ChurchTools API** (your own instance, e.g. https://your-church.church.tools): required. The plugin authenticates with the API token or username/password you enter, and retrieves calendars, events, services, groups and posts. Your credentials never leave your site (stored encrypted in your own database); they are sent only to your own ChurchTools instance.
* **GitHub Releases / GitHub API** (api.github.com, github.com/Oikode): optional. The built-in update checker queries the latest release metadata and downloads the plugin ZIP from GitHub Releases when an update is available. It can be disabled via the `OKCTS_UPDATE_CHECK` constant or the `okcts_update_check_enabled` filter. It is automatically disabled in builds distributed via wordpress.org (no Update URI header).
* **oikode.de usage ping** (oikode.de/api/ct-suite/ping.php): optional and OFF by default. If you explicitly enable "Share anonymous usage info" under Integration Suite → Settings → Logging, the plugin transmits site URL, WordPress/PHP/plugin versions, locale and a multisite flag. No content, user or ChurchTools data is transmitted.

== Installation ==

1. Plugin über „Plugins → Installieren → Plugin hochladen" als ZIP installieren oder aus dem wordpress.org-Verzeichnis installieren.
2. Nach der Aktivierung unter **Integration Suite → Einstellungen** die ChurchTools-Verbindung eintragen (URL, API-Token oder Benutzername/Passwort).
3. Unter **Integration Suite → Kalender** die gewünschten Kalender auswählen.
4. Über **Integration Suite → Synchronisation** die ersten Daten abrufen (oder auf den Cron-Job warten).
5. Shortcode oder Block auf einer Seite einfügen, z. B.:

`[okcts_events limit="5" show_time="1" show_location="1"]`

`[okcts_calendar view="month"]`

`[okcts_grid columns="3"]`

`[okcts_countdown style="hero"]`

Ausführliche Anleitung mit allen Attributen: [Dokumentation](https://oikode.de).

== Screenshots ==

1. Kalender mit Monats-, Wochen- und Tagesansicht (Shortcode `okcts_calendar`)
2. Karten-Raster der Termine mit Bildern und Datum-Badges (`okcts_grid`)
3. Gruppenverzeichnis aus ChurchTools mit Bildern und Leitung (`okcts_groups`)
4. Karussell-Ansicht der Termine (`okcts_events` mit layout="carousel")

== Frequently Asked Questions ==

= Welche ChurchTools-Version wird unterstützt? =

Die Suite nutzt die öffentlichen ChurchTools-APIs (JSON). Getestet mit den aktuellen ChurchTools-APIs; eine bestimmte CT-Version ist nicht erforderlich.

= Wie werden die Daten synchronisiert? =

Über einen internen Sync-Lauf, der Kalender, Dienste und Termine in eigene Datenbanktabellen importiert. Der Sync kann manuell im Admin ausgelöst oder per WordPress-Cron automatisiert werden.

= Werden meine ChurchTools-Zugangsdaten sicher gespeichert? =

Zugangsdaten werden in den WordPress-Optionen gespeichert (wie bei anderen API-Plugins üblich). Es wird empfohlen, für die API einen eigenen, eingeschränkten ChurchTools-Account zu verwenden.

= Kann ich mehrere Kalender gleichzeitig anzeigen? =

Ja. In den Shortcode-/Block-Einstellungen lassen sich einzelne Kalender auswählen oder alle synchronisierten Kalender gemeinsam anzeigen.

= Wo werden die Bilder der Termine hergeholt? =

Priorität: Terminbild aus ChurchTools → Kalender-Bild (im Admin zuweisbar) → mitgeliefertes Standardbild. Ohne Bild wird ein Platzhalter angezeigt.

= Werden Daten an den Plugin-Entwickler übertragen? =

Beim Aktivieren und nach einem Plugin-Update sendet die Suite **einmalig eine anonyme Installations-Meldung** an oikode.de (Site-URL, WordPress-/PHP-/Plugin-Version, Locale, Multisite-Flag – keine Inhalte, keine Nutzerdaten, keine ChurchTools-Zugangsdaten). Die Meldung dient ausschließlich der Statistik. Die Übertragung kann mit `define( 'OKCTS_NO_PING', true );` in wp-config.php deaktiviert werden; der lokale Eintrag bleibt unter „Debug & Logs → Installations-Info" einsehbar.

== Changelog ==

= 1.3.0.4 =

* Fix: [okcts_beitraege]/[okcts_beitrag] – das group-Attribut akzeptiert jetzt auch die CT-Gruppen-ID ("1111", "CT #1111") und den Gruppennamen, nicht nur den ct-group-<id>-Slug

= 1.3.0.3 =

* Fix: Daten → Termine blendet die Agenda-Spalte aus, wenn das Agenda-Modul deaktiviert ist

= 1.3.0.2 =

* Fix: Beitrags-Sync legt Posts nicht mehr neu an, wenn die Mapping-Tabelle fehlt/leer ist – Fallback auf _okcts_post_guid-Postmeta verhindert Duplikate

= 1.3.0.1 =

* Migrations-Seite: Direktaufruf per URL (Bookmarks, Verlauf) leitet jetzt aufs Dashboard um, wenn keine Alt-Installation erkannt wird

= 1.3.0.0 =

* Neu: Beitrags-Ansichten komplett neu gebaut – Karten-Stile card/overlay/minimal, Hover-Zoom, Bildverhältnisse (16:9/4:3/1:1), Filter-Leiste (Gruppe, Suche, Sortierung), nummerierte Pagination, Empty-State, Archiv-Link, Offset
* Neu: [okcts_beitrag] – einzelner Beitrag als große Teaser-Karte
* Neu: 4 Gutenberg-Blöcke (Beitrags-Liste, -Raster, -Karussell, Beitrag) mit Live-Vorschau
* Neue Public-API: okcts_get_post_groups(), okcts_get_posts()
* Single-Beitrags-Template: „Weitere Beiträge dieser Gruppe" + Meta-Zeile mit Gruppenfarbe

= 1.2.0.1 =

* Dienste ohne zugewiesene Person werden nicht mehr angezeigt (in Liste, Raster, Einzeltermin und Detail-Modal)

= 1.2.0.0 =

* Beschreibungs-Quelle (info_source): waehlt, ob die Bemerkung des Kalender-Termins und/oder die Beschreibung des verknuepften ChurchTools-Events angezeigt wird — neuer Default „both" zeigt beide; Select in allen Bloecken und Elementor-Widgets

= 1.1.1.0 =

* Agenda-Eintraege in den Termin-Views (show_agenda-Attribut, Modal + Einzeltermin), Agenda-Freigabeliste gibt ganze Abschnitte frei (z. B. „Predigt" zeigt auch „Thema: …")

= 1.1.0.0 =

* Beitraege-Sync ohne Gruppen-Modul, Event-Bilder aus eventFiles, kein Editor-Scroll-Sprung, Compact-Liste mobil einzeilig

= 1.0.1.1 =
* Gruppen-Notizen: **fett** wird als Bold gerendert, Backslash-Umbrüche als Zeilenwechsel.

= 1.0.1 =
* Fix: Ablauf-Sync zeigt „Modul deaktiviert“ statt Sync-Button, wenn Agenda aus ist.

= 1.0.0 =
* Erster stabiler Release: Migrations-Assistent (Settings, Inhalte, Elementor-Widgets, Posts) aus churchtools-suite
* Smoke-getestet: Migrationspfad + Repository-/Sync-Pfade
* Addons erzwingen Hauptplugin via Requires-Plugins-Header

= 0.16.0 =
* Einheitlicher Seitenkopf: Plugin-Titel + Seitentitel im Hero, doppelte Header entfernt
* Addons und „Oikode Plugins" (Familie mit Integrations-Uebersicht) als getrennte Menueseiten
* Massenaktionen: Orte (loeschen), Shortcode-Presets (Auswahl loeschen)
* Menue-Reihenfolge vereinheitlicht (… → Migration → Einstellungen → Addons → Oikode Plugins → Debug)

= 0.15.4 =
* Admin CSS: rundere Inputs (radius 8px/12px) inkl. ge-scope-ter WP-Controls
* i18n: POT aktualisiert, de_DE/_formal vervollständigt, en_US neu


Das vollständige Changelog steht in [CHANGELOG.md](CHANGELOG.md) bzw. in den [GitHub-Releases](https://github.com/Oikode/oikode-ct-suite/releases).

= 0.15.0 =
* Zentrale Modul-Schalter (Einstellungen → Module): Gruppen, Personen, Agenda, Beiträge – steuern Ausgabe, Admin-Menü und Sync, inkl. Lösch-Rückfrage bei Bestandsdaten
* Neuer „ChurchTools: Preset"-Block + [okcts_preset]-Shortcode – gespeicherte Presets an jeder Stelle einfügbar und zentral pflegbar; Preset-Element in allen Builder-Addons
* Globales Standard-Fallback-Bild (Event → Kalender → Standard → Dummy)
* Mehrtägige Termine mit Datumsbereich in allen Ansichten; laufende Termine erscheinen in kommenden Listen
* Sync entfernt CT-seitig gelöschte Daten (Termine, Kalender, Dienste, Lieder)
* Admin-Menü neu sortiert (Einstellungen an 2. Stelle); Addons-Liste zeigt vorerst nur Elementor
* Deaktivierte Module verstecken ihre Blöcke im Inserter und liefern keine Frontend-Ausgabe
* i18n-Vervollständigung de_DE + de_DE_formal

= 0.14.1 =
* Hotfix: Fatal Error beim Upgrade-Migrations-Lauf (falscher Logger-Namespace in Migrations + PostSync) behoben
* Hotfix: Editor-Übersetzungen (Block-Sidebar) wurden nie geladen - JSON-Dateinamen nutzten falschen Pfad-Hash (md5 von wp-content/... statt assets/js/...)

= 0.14.0 =
* Orte-Modul: kuratierte Adress-Entitaeten (eigene Tabelle), Termine automatisch verknuepft, Parent-Erbe fuer Raeume, Geocoding via OpenStreetMap, Maps-Links nur bei echter Adresse
* Kalender: Besucher-Filterleiste nach Kalender (show_filter)
* Addons-Seite: WPBakery, Divi 5, Beaver Builder, Bricks registriert; lesbare Plugin-Namen + installierte Versionen
* Fix: WP-Link-Buttons im Admin wurden von der Linkfarben-Regel eingefaerbt (unlesbar)

= 0.13.2 =
* Opt-in-Notice im Brand-Look

= 0.13.1 =
* Fix: Fatal Error durch %-Platzhalter-Artefakte in migrierten Admin-Strings; Telemetry-Klassenreferenz korrigiert
* Neu: Opt-in-Notice, de_DE_formal, Update-Check standardmäßig aktiv, External-Services-Abschnitt

= 0.12.33 =
* Hotfix: Fatal Error beim Tag-Filter im Kalender/Listen (CT-Tags als Objekte) behoben

= 0.12.32 =
* Hotfix: Fatal Error durch unquotierte Literale in den Settings (0.12.30/31) behoben; Smoke-Tests pruefen jetzt Klassen-Laden + Konstanten

= 0.12.31 =
* Session-Keepalive-Cron (stündlich, hält Passwort-Session aktiv / validiert Token); Fix: PHP-Warning bei CT-Tags als Objekten

= 0.12.30 =
* Fix: Verbindungstest speichert zuerst; Migration überschreibt keine Zugangsdaten mehr; CT-Fehlermeldungen werden durchgereicht; Sync-Status „Teilerfolg" bei Fehlern

= 0.12.29 =
* „+N"-Tages-Popover im Kalender: max. 2 Termine pro Zelle, Klick zeigt alle Termine des Tages

= 0.12.28 =
* Orts-Block im Termin-Detail: volle Adresse, OpenStreetMap-Embed (kein API-Key) + „Route planen"-Links; neues Attribut/Toggle `show_map`

= 0.12.27 =
* Personendetails bei Diensten (opt-in): Hover-Karte mit Foto + Name + Dienst an den Personen-Chips

= 0.12.26 =
* i18n-Basis (Textdomain + .pot), Smoke-Tests, PHP-Lint-CI, Carousel-Routing-Fix in der Migration, Mitternachts-Grenze mehrtägiger Termine

= 0.12.25 =
* Mehrtägige Termine in allen Kalender-Ansichten und „heute"-Listen, Konfigurations-Export/Import (JSON, ohne Zugangsdaten), WP-Kategorien für synchronisierte Beiträge

= 0.12.24 =
* Fix: Tagesgrenzen in Site-Zeitzone statt UTC – Termine kurz nach Mitternacht lokal erschienen am falschen Tag bzw. fehlten

= 0.12.23 =
* Migrations-Assistent feature-complete: Gutenberg-Blöcke `churchtools-suite/events` werden migriert, Posts Sync aus dem Alt-Addon (Schritt „Beiträge")

= 0.3.32 =
* Karussell-Varianten: cards, full (1 große Slide), peek (nächste Karte blinzelt rein), minimal (ohne Bild)

= 0.3.31 =
* Neue Einstellung „Daten & Deinstallation“: konfigurierbar, ob beim Löschen des Plugins alle Daten entfernt werden (Standard: an)

= 0.3.30 =
* uninstall.php implementiert (Tabellen, Optionen, Transients, Cron, Log-Datei, importierte Medien werden beim Löschen entfernt)
* Cleanup: ungenutzte Methode entfernt, Countdown-Timer-Markup zentralisiert, Dokumentation aktualisiert

= 0.3.29 =
* Countdown: drei neue Varianten - ring (zentrierte Kreise), split (Bild links/Timer rechts), banner (schmale Leiste); jetzt 6 Varianten insgesamt

= 0.3.28 =
* Kalender-Template-Bilder neutralisiert (kein FEG-Copyright/AI-Hinweis mehr in den SVGs)

= 0.3.27 =
* Countdown-Hero neu gestaltet: kein dunkles Overlay mehr, Timer links als helle Glas-Kärtchen, Titel/Zeit/Ort in hellem Glas-Panel, Akzent-Verlauf ohne Bild

= 0.3.26 =
* Fix: ok-ctsuite-countdown.js-Registrierung fehlte (Editor-Dependency)
* Countdown-Timer tickt jetzt auch in der Editor-Vorschau
* Karussell-Block: Bilder standardmäßig an (show_image-Default true)

= 0.3.25 =
* Inserter-Vorschau für alle 6 Blöcke (example)
* Karussell neu gebaut als klassischer Slider: Bild-Karten, mehrere Slides pro Ansicht (1-4, responsive), seitenweises Blättern, Punkte, Loop, Autoplay
* Liste-Block ohne Karussell-Umschalter; Karussell-Stil steuert grid_style

= 0.3.24 =
* Karussell-CSS komplett überarbeitet – klassisches Slider-Layout (85%/70% Slide-Breite, Pfeile/Dots vergrößert, separates CSS-File)

= 0.3.23 =
* Countdown/Carousel/Event-Blöcke: PHP-Registrierung jetzt mit title/icon
  (ChurchTools: Countdown → Icon „clock", ChurchTools: Karussell → Icon „slides",
  ChurchTools: Termin → Icon „calendar-alt")

= 0.3.22 =
* Countdown-Block: Icon vereinfacht (WordPress-Standard „clock" statt fehlerhaftem SVG)

= 0.3.21 =
* Neu: Eigener Block „ChurchTools: Karussell" – aus der Liste ausgegliedert, eigener Block mit scroll-basiertem JS
* Neu: Eigener Block „ChurchTools: Countdown" – einzelner Termin mit Countdown-Timer (Hero/Card/Minimal), auch als Shortcode okcts_countdown
* Changelog: Karussell-Variante layout="carousel" für [okcts_events] (Liste → Karussell umgestellt auf eigene Blöcke)


= 0.3.20 =
* Neu: Karussell-Variante `layout="carousel"` für [okcts_events] (Pfeile, Punkte, optionaler Autoplay) – auch im Block „ChurchTools: Liste" unter Darstellung wählbar
* Neu: Shortcode-Presets (Einstellungen → Allgemein → Shortcode-Presets) – speicherbare Attribut-Kombinationen, im Block-Editor unter „Preset“ anwendbar
* Neu: Sync-Verlauf im Admin (Daten → Synchronisation) mit Zeitpunkt, Auslöser und Status
* Neu: Rate-Limit-Handling (HTTP 429/Retry-After) und Sync-Lock gegen parallele Syncs
* Neu: Opt-out für Installations-Ping via `define( 'OKCTS_NO_PING', true );`


= 0.3.19 =
* Fix: Ping-URL auf oikode.de um .php-Endung ergänzt (Endpoint ist live)


= 0.3.18 =
* Neu: Anonyme Installations-Info (Site-URL, WP-/PHP-/Plugin-Version) wird bei Aktivierung und Updates an oikode.de gesendet – sichtbar unter Integration Suite → Debug & Logs → Installations-Info. Empfangs-Skript: server/ct-suite-ping.php


= 0.3.17 =
* Entfernt: Shortcodes `okcts_countdown` und `okcts_carousel` sowie die Blöcke „ChurchTools: Countdown" und „ChurchTools: Karussell" (funktionierten nicht zuverlässig)
* Code-Bereinigung: gemeinsames Block-UI-Modul, vereinheitlichte Termin-Abfrage, entfernte ungenutzte Dateien


= 0.3.16 =
* Interne Umstellung: gemeinsames Editor-Modul für alle Blöcke, gemeinsame Filter-/Farblogik in den Shortcodes, entfernte ungenutzte Dateien und Methoden – keine Funktionsänderung


= 0.3.15 =
* Geaendert: Termin-, Countdown- und Karussell-Bloecke nutzen jetzt denselben Sidebar-Aufbau wie der Listen-Block (Tabs, Segment-Auswahl, Filter-Checkboxen)
* Fix: Countdown-Timer und Karussell in der Editor-Vorschau (Frontend-Skripte werden jetzt auch im Editor geladen)


= 0.3.14 =
* Fix: Weiße Schrift auf weißen Hintergründen bei hellen Kalenderfarben – Kontrastfarbe wird jetzt automatisch berechnet
* Fix: Terminbilder werden auf HTTPS-Seiten korrekt geladen (URL-Schema-Normalisierung)


= 0.3.13 =
* Fix: JS-Fehler im Editor – ok-ctsuite-calendar.js beobachtete document.body bevor es existierte (MutationObserver TypeError). Observer startet jetzt nach DOMContentLoaded bzw. auf documentElement.


= 0.3.12 =
* Geaendert: Termin- & Countdown-Bloecke – Filter-Panel jetzt vor der Terminauswahl; Kalender-/Tag-Auswahl filtert die Termin-Liste live, Termin-Auswahl ersetzt Filter.


= 0.3.11 =
* Fix: Karussell-Block im Editor: REST-Fehler, weil das JS-Attribut uid=197610(nauma) gid=197610 groups=197610 nicht in der PHP-Block-Definition stand (rest_additional_properties_forbidden)
* Fix: PHP-Warnings bei fehlenden Block-Attributen (??-Fallbacks in render_callbacks)


= 0.3.10 =
* Fix: Countdown-Hero zeigte kein Hintergrundbild (doppeltes style-Attribut) und der Timer blieb in der Editor-Vorschau auf 0 – Countdown-/Carousel-JS werden jetzt auch als Block-Dependencies geladen, Carousel initialisiert per MutationObserver dynamische Inhalte.


= 0.3.9 =
* Neu: Termin- & Countdown-Blöcke bieten jetzt eine Termin-Auswahl (Dropdown mit kommenden Terminen) statt nur der Filter – Auswahl ersetzt die Filter.


= 0.3.8 =
* Fix: Block-Titel vereinheitlicht zu „ChurchTools: Termin/Countdown/Karussell“ (statt „Kirchenuhr …“).


= 0.3.7 =
* Neu: Shortcodes `okcts_event` (Einzeltermin: card/split/minimal), `okcts_countdown` (hero/card/minimal mit Live-Timer) und `okcts_carousel` (Slider mit Pfeilen/Punkten/Autoplay) – portiert aus cts_event/cts_countdown/cts_carousel
* Neu: 3 passende Gutenberg-Blöcke (Kirchenuhr Termin, Countdown, Karussell)


= 0.3.6 =
* Plugin umbenannt in „Oikode ChurchTools Suite"
* readme.txt für das wordpress.org-Verzeichnis ergänzt

= 0.3.5 =
* Fix: Datumsbox in Liste und Raster zeigte bei abweichendem WordPress-Datumsformat den Monatsnamen statt der Tageszahl

= 0.3.4 =
* Einstellungen: neue Sektion „Demo" unter Verbindung – nur auf Demo-Subsites sichtbar

= 0.3.3 =
* Fix: Plugin-Update über GitHub-Releases korrigiert

= 0.3.2 =
* Update-Checker: aktualisiert das Plugin automatisch aus den GitHub-Releases (nur auf dev-oikode.test aktiv)

= 0.3.1 =
* Fix: Release-Workflow korrigiert

= 0.3.0 =
* Neuer Shortcode `[okcts_grid]` – Raster als eigener Shortcode
* Neuer Shortcode `[okcts_calendar]` mit Monats-, Wochen- und Tagesansicht (umschaltbar), AJAX-Navigation ohne Reload und Detail-Modal
* Neuer Gutenberg-Block `oikode-ct-suite/grid`
* Alle Blöcke umbenannt mit „ChurchTools"-Präfix
* Einheitliche `event_info`-Einstellung (direct, icon, tooltip, click, none)

= 0.2.0 =
* Shortcode `[okcts_events]` mit vielen Optionen
* Gutenberg-Block mit Server-Side-Render und Live-Vorschau
* Drei Darstellungsstile: modern, compact, minimal
* Dienste-Anzeige, Kalender-/Tag-Filter, Terminbilder mit Fallback, Monatstrenner

= 0.1.0 =
* Grundstruktur angelegt

== Upgrade Notice ==

= 0.3.6 =
Plugin-Name geändert – keine Funktionsänderungen.
