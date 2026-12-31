# Changelog



## 1.3.0.0

- Beitraege-Anzeige komplett: neue Shortcode-Features (Offset, nummerierte Pagination via ?okcts_page, Empty-State, Archiv-Link, Bild-Seitenverhaeltnis, Weiterlesen-Text, Kartenabstand), vier Gutenberg-Bloecke (Liste/Raster/Karussell/Einzel-Teaser), zwei Elementor-Widgets (Beitraege/Beitrag), Single-Template mit „Weitere Beitraege der Gruppe"
- Neuer Shortcode [okcts_beitrag] (Einzel-Teaser); neue Public-API okcts_get_post_groups() + okcts_get_posts()


## 1.2.0.1
- Unbesetzte Dienste (keine zugewiesene Person) werden nicht mehr gerendert — gilt fuer Liste, Raster, Einzeltermin-Karte und Detail-Modal, also alle Bloecke und Widgets

## 1.2.0.0
- `info_source`-Attribut (`appointment`|`event`|`both`|`auto`): steuert, ob die Bemerkung des Kalender-Termins und/oder die Beschreibung des verknuepften ChurchTools-Events angezeigt wird — die CT-„Bemerkung" (z. B. Jahreslosung) landet in der Event-Beschreibung und ist jetzt sichtbar
- Neuer Default `both` (vorher `appointment`): beide Texte werden gezeigt (Dubletten entfernt)
- Select „Beschreibungs-Quelle" in allen Gutenberg-Bloecken (Termine, Karussell, Raster, Kalender, Termin, Countdown) und den Elementor-Widgets; Admin-Doku ergaenzt

## 1.1.1.0
- `show_agenda`-Attribut: Agenda-Eintraege (z. B. „Predigt") in den Detail-Modals von `[okcts_events]`, `[okcts_grid]`, `[okcts_calendar]` sowie in der `[okcts_event]`-Einzelkarte; Toggle in allen Gutenberg-Bloecken und Elementor-Widgets
- Agenda-Freigabeliste (`agenda_include`) abschnittsweise: matcht ein Muster eine Ueberschrift, wird der ganze Abschnitt bis zur naechsten Ueberschrift freigegeben — „Predigt" zeigt damit auch „Thema: …"
- Beitrags-Bloecke nach Review wieder entfernt (CPT, Templates und `[okcts_beitraege]`-Shortcode bleiben)

## 1.1.0.0
- Beitraege-Sync ohne Gruppen-Modul (direkter `/groups`-Fallback inkl. Namen + CT-Farben), Bild-Fallback aus dem Inhalt, Archiv-/Single-Templates, `[okcts_beitraege]`-Shortcode
- Editor: kein Scroll-Sprung mehr bei ServerSideRender (`useServerSideRender`-Hook), einheitliche Inspector-Tabs, korrekte Kategorie-Gruppierung
- Termine: Compact-Style bleibt mobil einzeilig; Event-Bilder aus `eventFiles[].imageUrl` importiert (Fallback-Kette Event → Kalender → Standard)
- 4-stelliges Versionsschema

## 1.0.0
- Erster stabiler Release: Migrations-Assistent (Settings, Inhalte, Elementor-Widgets, Posts) fuehrt von churchtools-suite um, EOL-Uebergabe v9.9.9.11 verteilt
- Smoke-getestet: Migrationspfad (Legacy-Erkennung, Content-Rewrite, Deaktivierung), Repository-/Sync-Pfade mit sauberem Fehlerverhalten
- Addon-Abhaengigkeiten: Requires-Plugins-Header erzwingen Hauptplugin

## 0.16.0
- Einheitlicher Seitenkopf (Plugin › Seite im Hero), Addons + „Oikode Plugins" getrennt (Karten + Integrations-Liste)
- Massenaktionen: Orte + Shortcode-Presets (Löschen), Menüreihenfolge kanonisch

## 0.15.4
- Admin CSS: rundere Inputs (radius 8px/12px) inkl. ge-scope-ter WP-Controls
- Addons-Tabelle: oikode-youtube ausgeblendet (unlisted während privat)
- i18n: POT aktualisiert, de_DE/_formal vervollständigt, en_US neu

## 0.15.3
- Gemeinsame Gutenberg-Kategorie „oikode" für alle Oikode-Plugins (Blöcke aus „oikode-ct-suite" umgezogen, dedupe-sicher)
- Addons-Seite: neue Tabelle „More Oikode plugins" (oikode-youtube, oikode-forms, oikode-forms-elementor) mit Ein-Klick-Installation aus GitHub-Releases
## 0.15.2
- Public API: `okcts_module_enabled($module)` — Addons können prüfen, ob ein Modul aktiv ist (Elementor versteckt deaktivierte Widgets damit aus dem Panel)

## 0.15.1
- Admin-Menüeintrag umbenannt: „Integration Suite" → „Oikode ChurchTools"

## 0.15.0

### Added
- **Zentrale Modul-Schalter** unter *Einstellungen → Module* (eigene Nav-Gruppe): Gruppen, Personen (eigener Schalter), Agenda, Beiträge — steuern Ausgabe (deaktivierte Module liefern leere Shortcode-/Block-Ausgabe), Admin-Menü-Einträge und Sync; beim Deaktivieren mit Bestandsdaten erscheint eine Löschen-oder-Behalten-Rückfrage
- **Gutenberg-Block „ChurchTools: Preset"** + Shortcode `[okcts_preset id="…" class="…"]`: rendert ein gespeichertes Preset aus dem Manager — nur die Preset-ID wird gespeichert, zentrale Änderungen wirken überall; in allen 5 Builder-Addons als eigenes „CT Preset"-Element verfügbar
- Public API: `okcts_get_presets()`, `okcts_render_preset()`
- **Globales Standard-Fallback-Bild** unter *Kalender & Termine → Kalender*: neue Fallback-Stufe Event-Bild → Kalender-Bild → Standard-Bild → gebündeltes Dummy
- **Mehrtägige Termine** zeigen jetzt überall den Datumsbereich: Datumskästen („12–14 Dez", „30.–2. Dez–Jan", „30.12.–2.1."), Zeit-Texte („12.12. – 14.12. · 9:00 – 18:00 Uhr"), Detail-Modal und Einzeltermin-Karte; laufende mehrtägige Termine erscheinen in kommenden Listen (overlap jetzt generell)
- **Sync entfernt CT-seitig gelöschte Daten**: Termine im Sync-Fenster (nur für erfolgreich geladene Kalender), Kalender-Liste, Dienste, Dienst-Gruppen und verwaiste Lieder

### Changed
- Admin-Menü neu sortiert: Übersicht, Einstellungen, Kalender & Termine, Orte, Gruppen*, Beiträge*, Shortcodes, Addons, Migration*, Debug
- Einstellungen-Navigation in Gruppen: Verbindung → Module → Synchronisieren → Allgemein
- Preset-Manager von den Einstellungen auf die Shortcodes-Seite verschoben (eigene Sektion „Presets")
- Shortcodes-Seite: Gutenberg-Blöcke-Tabelle in eigene Nav-Sektion verschoben
- Deaktivierte Module: Agenda-/Gruppen-Blöcke verschwinden aus dem Block-Inserter (bleiben registriert — keine „ungültiger Block"-Fehler für bestehende Inhalte)
- Unveröffentlichte Builder-Addons (WPBakery, Divi, Beaver, Bricks) erscheinen in der Addons-Liste nur noch, wenn bereits installiert — angezeigt wird vorerst nur Elementor

### Fixed
- i18n-Vollständigkeit: fehlende msgids (Telemetry-Opt-in, Orte-Felder, Plugin-Header) in de_DE + de_DE_formal ergänzt
- Hilfetext am Karten-Toggle in der Block-Sidebar entfernt

## 0.14.0

### Added
- **Orte-Modul** (`okct_locations`): kuratierte Adress-Entitäten – Termine werden beim Sync automatisch per CT-Resource oder Name(+Aliasen) verknüpft; die gepflegte Adresse wird in alle verknüpften Termine propagiert
- Neuer Admin-Bereich **„Locations"**: Liste, Edit-Formular (Name, Namensvarianten/Aliase, Parent-Ort für Räume→Gebäude, Adresse, Koordinaten, „manuell gepflegt"-Schutz), Geocoding-Button (OpenStreetMap Nominatim), „Events neu verknüpfen"
- **Kalender-Filterleiste** `show_filter="1"` auf `[okcts_calendar]` + Block: aufklappbare Kategorie-Chips pro Kalender (Farbpunkte), Live-Nachladen via REST, Zähler bei aktivem Filter
- **Addons-Seite**: WPBakery, Divi 5, Beaver Builder und Bricks als Addons registriert (inkl. Theme-Erkennung)
- Migrations-Step `0.14.0`: Backfill – bestehende Termine werden mit den neuen Orten verknüpft

### Fixed
- Orts-Block las Geo-Felder unter falschem Namen (`latitude` statt `address_latitude`) – OSM-Embed-Karte und Koordinaten-Links liefen bisher nie
- Maps-/Route-Links werden nur noch bei echter Adresse (Straße+Ort oder Koordinaten) gerendert; reine Raumnamen zeigen nur Text

## 0.13.5

### Added
- **Multi-Plugin-Updater**: der GitHub-Update-Check deckt jetzt auch `oikode-ct-elementor` ab (eigener Release-Check + Cache, nur wenn installiert) — Addon-Updates erscheinen als normale WP-Updates
- **Upgrade-Migrations-Framework** (`Migration\Migrations`): versionierte Steps für Daten-Migrationen bei Releases (Optionen, Backfills, Cache-Aufräumen, Block-/Content-Fixes) — idempotent, geloggt, einmalig pro Version

## 0.13.4

### Added
- `date_from`/`date_to` für `okcts_events` (Shortcode + Block-Attribute): expliziter Zeitraum übersteuert date_mode/archive, Site-Tage → UTC (Bis inkl. Tagesende), mehrtägige Termine ins Fenster ragend werden mitgezogen
- Migration: Alt-Attribute `date_from`/`date_to`/`from`/`to` werden jetzt übernommen (normalisiert auf Y-m-d) statt verworfen
- Migration: `show_tags` wird jetzt auch in Elementor-Widget-Settings durchgereicht (Addon ≥ 0.3.8 hat das Control)

## 0.13.3

### Added
- `show_tags` jetzt mit Pendant: Shortcode-Attribut + Block-Attribut + Elementor-Control (Addon) — Event-Tags als Badges in Grid- und Karussell-Karten
- Elementor-Migration: Alt-Widgets werden zu echten `okcts_events`-Widgets (statt Core-Shortcode-Widgets), wenn oikode-ct-elementor aktiv ist — komplettes Settings-Mapping

### Fixed
- Migration-Fertig-Flag zu frueh gesetzt: teilmigrierte Posts wurden als erledigt markiert, Elementor-Reste blieben liegen
- Bilder als WP-Groessen passend zum Zweck (medium/medium_large/large) statt Original


## 0.13.2

### Changed
- Opt-in-Notice im Oikode-Brand-Look (Indigo-Verlauf, Brand-Buttons) statt WP-Standard-Notice

## 0.13.1

### Fixed
- **Fatal Error in Admin-Views**: migrierte Strings enthielten `%1\$d`-Backslash-Artefakte in single-quoted PHP-Strings → `ValueError: Unknown format specifier` bei `printf` (68 Stellen, 10 Dateien)
- `Telemetry::enabled()` referenzierte nicht existierende Klasse `Oikode\CtSuite\ApiConnection` → korrigiert auf `Api\Connection` (Fatal beim Update-Ping)

### Added
- **Opt-in-Notice**: einmalige Admin-Abfrage zur Übermittlung anonymer Nutzungsinfos (Plugin-Seiten, Dashboard, Plugins-Seite); „Erlauben" aktiviert Telemetry + sendet ersten Ping, „Nein danke" blendet dauerhaft aus
- `de_DE_formal`-Übersetzung (po/mo + JED-JSONs) — Sites mit „Deutsch (Sie)" bleiben deutsch
- readme.txt: Abschnitt „External services" (ChurchTools-API, GitHub-API, oikode.de-Ping) + Screenshots-Sektion
- wporg-assets: Icon, Banner, 4 Screenshots als Ablage für das wp.org-Listing

### Changed
- GitHub-Release-Update-Check **standardmäßig aktiv** (vorher nur Dev) — Gate über `Update URI`-Header: zeigt er nicht auf github.com/Oikode, bleibt der Updater aus (wp.org-sicher)
- Telemetry ist jetzt echtes Opt-in (Schalter *Einstellungen → Logging*, aus per Default; `OKCTS_NO_PING` blockiert weiterhin komplett)
- Menüpunkt „Migration" nur noch sichtbar, wenn ein `churchtools-suite*`-Alt-Plugin oder Rest-Optionen gefunden werden
- Release-ZIP verschlankt: explizite Dateiliste, kein composer.json/public/ mehr; leere Deactivator-Platzhalterdatei entfernt

## 0.13.0

### Changed
- **i18n: Quellstrings auf Englisch umgestellt** — alle ~890 sichtbaren Texte (Admin, Frontend, Block-Editor, Migrations-Assistent, Addons) liegen jetzt als englische msgids im Source vor; Deutsch wird als echte Übersetzung über `languages/oikode-ct-suite-de_DE` (po/mo) ausgeliefert
- Hardkodierte Frontend-Strings gewrapped: Modal-/Kalender-aria-labels, Wochentage, Monatsansicht-Umschalter, Debug-Log-Text, Migrations-Report, Addon-Beschreibung (neu `Addons::description()`)
- Block-Editor: `wp_set_script_translations` für alle 5 Editor-Handles + generierte JED-JSONs — Editor-Labels sind jetzt übersetzbar
- `.pot`-Template aus dem neuen EN-Source regeneriert

### Notes
- Deutsche Sites unverändert deutsch, solange `WPLANG=de_DE` (bzw. Site-Sprache Deutsch) gesetzt ist

## 0.12.35

### Changed
- Schalter-Matrix auch im Kalender-Block: „Karte (OpenStreetMap)" nur bei Event-Info Klick/Icon sichtbar (Elementor-Widgets v0.3.6 mit eigener Condition-Logik)

## 0.12.34

### Changed
- Block-Editor zeigt nur noch sinnvolle Schalter: „Karte (OpenStreetMap)" erscheint nur bei Event-Info Klick/Icon (sonst gibt es kein Modal), „Beschreibung" entfällt bei „Keine"

## 0.12.33

### Fixed
- **Fatal Error beim Tag-Filter** (`trim(): Argument #1 must be of type string, array given`): CT liefert Tags teils als Objekte {id, name} — `filter_events_by_tags` ist daran gecrasht. Neue zentrale `EventsRepository::normalize_tags()`, die in Filter, `distinct_tags()` und Block-Editor-Auswahl einheitlich Strings garantiert

## 0.12.32

### Fixed
- **Hotfix: Fatal Error** — in v0.12.30 waren im Export-Skip-Array von `class-okctsuite-settings.php` versehentlich unquotierte Literale gelandet (`ct_person_id` statt `'ct_person_id'`), was beim Laden der Klasse einen Fatal Error auslöste und die ganze Installation lahmlegte
- Smoke-Tests laden jetzt alle 46 Klassen-Dateien und evaluieren die Klassenkonstanten per Reflection — diese Fehlerklasse (gültige Syntax, Laufzeitfehler) wird ab jetzt vor jedem Release abgefangen

## 0.12.31

### Added
- **Session-Keepalive-Cron** (wie im Alt-Plugin): stündlicher Hook `okcts_cron_keepalive` hält die Verbindung aktiv — im Passwort-Modus proaktiver Re-Login, wenn Cookies ablaufen/abgelaufen sind (Puffer 90 min), danach whoami-Ping; im Token-Modus Validierungs-Ping. Läuft unabhängig vom Auto-Sync, sobald die Verbindung konfiguriert ist. Fehler landen im Sync-Verlauf als Bereich „Verbindung", Zugangsseite zeigt „Letzte Verbindungsprüfung"

### Fixed
- PHP-Warning in `distinct_tags()`: CT-Tags als Objekte {id, name} verursachten „Array to string conversion"

## 0.12.30

### Fixed
- **Zugang/Auth:** „Verbindung testen" speichert jetzt zuerst die Formularwerte — bisher testete der Button gegen die alten, noch nicht gespeicherten Zugangsdaten (Falle bei Methode-Wechsel)
- **Migration:** Overwrite-Schutz — der Assistent überschreibt keine bereits konfigurierten Werte mehr (v. a. Zugangsdaten); ein erneuter Durchlauf kann eine funktionierende Verbindung nicht mehr zerstören
- **API-Fehlermeldungen:** Bearer-Fallback überschreibt die informative CT-Fehlermeldung nicht mehr; CTs eigentliche Meldung (z. B. „No valid token") wird jetzt im Sync-Verlauf angezeigt statt nur „HTTP 401"
- **Token-Modus:** kein irreführender „Letzte Anmeldung"-Zeitstempel mehr ohne echte Prüfung — wird erst nach erfolgreichem whoami gesetzt
- **Sync-Verlauf:** Status zeigt „Teilerfolg" statt „OK", wenn Fehler auftraten

## 0.12.29

### Added
- **„+N"-Tages-Popover im Kalender:** In der Monatsansicht werden pro Zelle maximal 2 Termine angezeigt; das „+N"-Badge öffnet jetzt per Klick/Enter ein Popover mit allen Terminen des Tages (Schließen per ×/Escape/Außen-Klick). Termine im Popover sind wie gewohnt klickbar (Detail-Modal) und haben Tooltips — Tastatur-bedienbar

## 0.12.28

### Added
- **Orts-Block in der Detail-Ansicht:** Volle Adresse (Ort, Straße, PLZ/Ort — die Felder wurden bereits synchronisiert, aber nicht angezeigt), OpenStreetMap-Embed bei vorhandenen Geo-Koordinaten (kostenlos, kein API-Key) sowie Links „Karte (OpenStreetMap)" und „Route planen". Neues Attribut `show_map` (Standard an) steuert das eingebettete Karten-Iframe separat; Links erscheinen auch ohne Geo (OSM-Suche bzw. Google-Maps-Route). In Blöcken als Toggle „Karte (OpenStreetMap)" im Inspektor; AJAX-Kalendernavigation übernimmt die Einstellung

## 0.12.27

### Added
- **Personendetails bei Diensten (opt-in):** Neuer Schalter „Personendetails bei Diensten anzeigen" unter *Dienste → Auswahl* — speichert die ChurchTools-Personen-ID und importiert das Foto der zugewiesenen Person (Dedup über `ctperson-{id}`, geteilt mit den Gruppen-Leitern). Im Frontend wird der Personenname zur Hover-Karte mit Foto, Name und Dienst (Tastatur-fokussierbar). Deaktiviert (Standard) bleibt es beim bisherigen Namen — Datenminimierung nach KONZEPT §2a

## 0.12.26

### Added
- **i18n-Basis:** `load_plugin_textdomain()` wird jetzt beim Plugin-Start geladen; `languages/oikode-ct-suite.pot` mit allen 659 Textstrings als Übersetzungsvorlage
- **Smoke-Tests:** `tests/smoke.php` (34 Assertions, standalone ohne WordPress) deckt Migrator-Mapping (Shortcodes, Blöcke, Elementor) und Kalender-Zeitlogik ab — lokal via `php tests/smoke.php`
- **PHP-Lint-CI:** `.github/workflows/php-lint.yml` lintet alle PHP-Dateien bei Push/PR
- **Migration:** `churchtools_events view="carousel-*"` routet jetzt korrekt auf `okcts_events layout="carousel"`

### Fixed
- **`event_covers_date`:** Mitternachts-Erkennung (Ende exakt 00:00 Uhr) prüfte den UTC-String statt der lokalen Zeit — Termine, die lokal um Mitternacht enden, wurden einen Tag zu lang angezeigt

## 0.12.25

### Added
- **Mehrtägige Termine:** Termine, die sich über mehrere Tage erstrecken, erscheinen jetzt an jedem überdeckten Tag – in den Kalender-Ansichten (Monat/Woche/Tag) als Tageszelle und in Listen mit `date_mode="day"` über einen Overlap-Filter (Start ≤ Fensterende UND Ende ≥ Fensterstart). Countdown bleibt bewusst unverändert
- **Konfiguration exportieren/importieren:** Neuer Bereich in Einstellungen → „Daten & Deinstallation" — alle Einstellungen als JSON-Export bzw. -Import (z. B. Test → Produktiv). Zugangsdaten (Token/Passwort) sind Site-verschlüsselt und werden nicht exportiert; am Ziel unter „Verbindung" neu eintragen
- **Beiträge-Kategorien:** In den Beiträgen-Einstellungen kann der Ziel-Post-Typ `post` jetzt WP-Kategorien zugeordnet bekommen – synchronisierte Beiträge werden beim Import auf die gewählten Kategorien gesetzt (`posts_category_ids`)

## 0.12.24

### Fixed
- **Zeitzonen:** Tagesgrenzen werden jetzt in der Site-Zeitzone gerechnet statt in UTC — `date_mode="day"` (Listen „ab heute"), die Kalender-Ansichten (Monat/Woche/Tag, inkl. REST-Navigation) und der Agenda-Block (`next_event_with_agenda`) verschoben Termine in den ersten Stunden nach Mitternacht in die falsche Tageszelle bzw. ließen sie verschwinden. Tag-/Zellen-Matching läuft jetzt über das lokale Datum des Termins

## 0.12.23

### Added
- **Gutenberg-Block-Migration:** `wp:churchtools-suite/events`-Blöcke des Alt-Plugins werden im Inhalts-Schritt erkannt und auf den passenden neuen Block umgeschrieben (viewType → events/grid/calendar/countdown/carousel, `view` → `style`/`grid_style`/`view`/`carousel_variant`, `autoplay_delay` ms → `carousel_autoplay` s, Farben/Radius/Gap/Custom-CSS 1:1). Original wird wie bei Shortcodes in Post-Meta gesichert
- **Posts Sync im Assistenten (neuer Schritt 7 „Beiträge"):** Beiträge des alten posts-sync-Addons (`_cts_ct_post_guid`) werden ins neue Beiträge-Modul übernommen — `okct_ctposts`-Zuordnung + `_okcts_post_guid`-Meta, CPT-Beiträge bekommen die CT-Gruppen-Taxonomie. Der nächste Sync aktualisiert die Beiträge statt Duplikate anzulegen; Alt-Meta bleibt unangetastet

### Fixed
- **Wizard-Rücksprung:** nach der Inhalts-Migration landete der Assistent auf dem falschen Schritt (Off-by-one)

## 0.12.22

### Added
- **Assistent erkennt Fortschritt:** jeder ausgeführte Bereich (Verbindung & Sync, Kalender-/Dienste-Auswahl, Blöcke, Elementor, Plugins) wird mit Zeitstempel gemerkt (`okcts_migration_ran` als Map) und beim erneuten Öffnen mit „✓ migriert am …" an der Scope-Checkbox und im Pane-Titel markiert

### Changed
- Migrations-Banner gilt als erledigt, sobald die Migration einmal lief — erkannt zusätzlich über migrierte Beiträge (`_okcts_migrated_from_cts`), übernommene Auswahl oder einen Besuch der Migrations-Seite (deckt Läufe vor 0.12.20 ab)

## 0.12.21

### Fixed
- **Elementor-Migration:** `carousel_autoplay` und `carousel_variant` aus Alt-Widget-Settings werden jetzt übernommen statt verworfen — boolsche Alt-Werte werden auf 5s normalisiert. „Attribut ohne Entsprechung" erscheint dafür nicht mehr

## 0.12.20

### Changed
- **Migrations-Banner** verschwindet jetzt, sobald der Assistent einmal ausgeführt wurde (Einstellungen, Inhalte oder Plugin-Deaktivierung) — das Alt-Plugin bleibt erkannt, aber der Hinweis nervt nicht mehr. Erkennung über neue Option `okcts_migration_ran` bzw. einen vorhandenen Migrations-Report (ältere Läufe zählen mit)

## 0.12.19

### Changed
- **Texte verständlicher:** Entwickler-Bezeichnungen aus Admin-Texten entfernt — „okcts_*-Shortcodes" → „neue Suite-Shortcodes" (Addons-Seite, Migrations-Assistent, Addon-Beschreibung), „is_selected"/„view_all" → „Auswahl"/„Alle anzeigen-Flag". Konkrete Shortcode-Namen bleiben, wo sie dokumentarisch nötig sind (Shortcodes-Seite, Migrations-Tabellen)

## 0.12.18

### Changed
- **Addons-Seite als Listenansicht** (Markup wie die WP-Plugin-Tabelle): Zeilenaktionen je nach Status — „Installieren &amp; aktivieren" (fehlt), „Aktivieren" + „Löschen" (inaktiv, mit Bestätigung), „Deaktivieren" (aktiv), dazu GitHub-Link und Beschreibung mit Voraussetzungs-/Status-Zeile

### Added
- Addons-Handler kann jetzt auch **deaktivieren** und **löschen** (`delete_plugins`; aktives Plugin wird vorher deaktiviert); je Aktion passende WP-Capability (`install_plugins` / `activate_plugins` / `delete_plugins`)

## 0.12.17

### Added
- **Ersteinrichtung:** Admin-Hinweis „Die ChurchTools-Verbindung ist noch nicht eingerichtet" auf allen Admin-Seiten, solange `is_configured()` false ist — mit Link direkt zu den Einstellungen (ChurchTools-URL + Zugang eintragen). Abweisbar pro Benutzer, unterdrückt auf der Einstellungen-Seite selbst; Speichern des Tenant setzt den Dismiss zurück

## 0.12.16

### Added
- **Menüpunkt „Addons"** (zwischen Einstellungen und Migration): Übersicht aller bekannten Erweiterungen mit Status-Karte (Aktiv / Installiert, inaktiv / Nicht installiert), Voraussetzungs-Erkennung (z. B. „Elementor: erkannt"), Ein-Klick-Installation/-Aktivierung und GitHub-Link

## 0.12.15

### Added
- **Addon-Hinweis im Admin** (analog zum Alt-Plugin): wird ein unterstützter Pagebuilder erkannt (aktuell Elementor) und das passende Addon fehlt oder ist inaktiv, erscheint ein abweisbarer Admin-Hinweis mit Beschreibung und Ein-Klick-Installation – das Release-ZIP wird via `Plugin_Upgrader` direkt vom GitHub-Release installiert und aktiviert; bereits installierte Addons werden nur aktiviert. Pro Benutzer abweisbar

## 0.12.14

### Fixed
- **Wizard startet immer bei Schritt 1:** beim erneuten Öffnen über „Assistent starten" wurde der zuletzt besuchte Schritt beibehalten. Der Rücksprung nach POST (wizard=1&step=N) bleibt unverändert

## 0.12.13

### Added
- **`okcts_get_groups()`** in der öffentlichen API (KONZEPT §5): alle synchronisierten CT-Gruppen mit id/name/selected – für das Gruppen-Widget des Elementor-Addons (oikode-ct-elementor v0.3.0) und andere Addons

## 0.12.12

### Changed
- `cron_enabled`-Default wieder auf `true` – der WP-Cron läuft nach der ersten Verbindung automatisch (Standard: 30 Minuten). Die deaktivierten Module (Agenda, Gruppen, Beiträge) respektiert der Cron weiterhin; ohne konfigurierte Verbindung läuft er ins Leere

## 0.12.11

### Changed
- **Bei Erstinstallation sind alle Module deaktiviert (opt-in):** `agenda_enabled` jetzt ebenfalls `false` – damit sind sämtliche Feature-Schalter auf Neuinstallationen aus (Beiträge, Gruppen, Gruppen-Personen, Agenda, Cron, Debug). `is_selected` in allen Tabellen war schon immer `DEFAULT 0` und wird vom Sync nicht automatisch gesetzt – nichts erscheint ohne explizite Auswahl

## 0.12.10

### Changed
- **Gruppen-Sync ist jetzt opt-in:** `groups_enabled`-Standard von `true` auf `false` – der Gruppen-Sync läuft auf Neuinstallationen nicht mehr ungefragt. Bestandsinstallationen ohne gespeicherte Einstellung bekommen den Schalter ebenfalls als deaktiviert angezeigt (einmalig unter Gruppen → Konfiguration aktivieren). `posts_enabled` war bereits `false`

## 0.12.9

### Added
- **Neuer Wizard-Schritt 7 „Alt-Plugins deaktivieren"** (vor Abschluss): listet alle installierten `churchtools-suite*`-Plugins inkl. Addons (z. B. churchtools-suite-elementor) mit Aktiv-Status; per Checkbox auswählbar und deaktivierbar – oder per „Weiter" überspringen. Nichts wird gelöscht, Deaktivier-Hooks laufen normal. Schritt wird nur eingeblendet, wenn Alt-Plugins installiert sind
- `Migrator::legacy_plugins()` (alle installierten Alt-Plugins inkl. Status) und `Migrator::deactivate_legacy( $files )` (mit Präfix-Whitelist – nur `churchtools-suite*` kann deaktiviert werden)

### Changed
- `legacy_plugin_active()` erkennt jetzt alle `churchtools-suite*`-Plugins (bisher nur die zwei Hauptdateien)

## 0.12.8

### Changed
- **Auswahl-Schritt im Wizard aufgeteilt:** „Kalender-/Dienste-Auswahl" ist jetzt zwei getrennte Bereiche und Panes – Schritt 3 „Kalender-Auswahl" (is_selected, Public-Flag, Übersetzungen, Kalenderbilder, Sortierung) und Schritt 4 „Dienste-Auswahl" (Dienste + Dienstgruppen). Wizard hat damit 7 Schritte: Bereiche → Sync → Kalender → Dienste → Blöcke → Elementor → Abschluss
- Beide Bereiche lassen sich in Schritt 1 einzeln an/abwählen und nur mit Alt-Treffern eingeblendet; Staging/Pending erfolgt pro Bereich (Kalender können schon übernommen sein, während Dienste noch vorgemerkt sind)
- `Migrator::stage_selection( array $parts )` akzeptiert Teilbereiche; `selection_pending( $part )` prüft gezielt pro Bereich

## 0.12.7

### Changed
- **Inhalte-Schritt im Wizard aufgeteilt:** „Blöcke & Shortcodes" (post_content) und „Elementor" (Builder-/Meta-Daten) sind jetzt zwei getrennte Panes (Schritt 4 und 5) mit eigener Tabelle und eigenem Ausführen-Button; der Wizard hat damit 6 Schritte
- Bereichs-Checkboxen in Schritt 1 werden nur eingeblendet, wenn der jeweilige Scan auch Treffer liefert – plus Hinweistext, wenn gar nichts gefunden wurde
- Scan-Totals zählen `content_items` und `elementor_items` getrennt

### Fixed
- **Migrierte Beiträge bleiben im Assistenten sichtbar:** nach dem Umschreiben verschwand ein Beitrag komplett aus der Trefferliste (keine Rest-Treffer mehr) – „Zurücksetzen" war dadurch unerreichbar. Scan listet jetzt auch Beiträge ohne Rest-Treffer, solange ein Migrations-Backup existiert
- Verschachtelte `<form>` für den „Zurücksetzen"-Button ersetzt durch valides HTML5 (`form=`-Attribut + verstecktes Formular)
- **`OKCTS_VERSION`-Konstante war seit 0.12.0 auf 0.11.1 stehen geblieben** (Updater/Telemetrie meldeten falsche Version, Update-Schleife möglich) – wird jetzt wieder mitgebumpt

## 0.12.6

### Changed
- Wizard-Phasen umbenannt nach Inhalt: „Einstellungen" → „Verbindung & Sync" (Schritt 2 „Sync"), Inhalte-Schritt → „Inhalte umwandeln (Blöcke, Shortcodes, Elementor)" (Schritt 4 „Inhalte")

## 0.12.5

### Changed
- Reihenfolge des Assistenten: Konfiguration vor Inhalten – ① Bereiche → ② Einstellungen → ③ Auswahl → ④ Inhalte → ⑤ Abschluss. Scope-Checkboxen in Schritt 1 entsprechend umsortiert (Einstellungen / Auswahl / Beitragsinhalte / Elementor)

## 0.12.4

### Changed
- Scope-Checkboxen in Schritt 1 untereinander in Ausführungsreihenfolge
- Schritt 3 aufgeteilt: „Einstellungen" und „Kalender-/Dienste-Auswahl" sind getrennte Panes (5-Schritt-Wizard), die je nach Schritt-1-Wahl übersprungen werden; eigener Submit-Button + `mig_from`-Rücksprung pro Pane

## 0.12.3

### Fixed
- Wizard Schritt 1: Bereichs-Checkboxen werden nicht mehr gesperrt, wenn der Scan keine Treffer findet – Inhalte/Builder-Daten bleiben immer auswählbar (Trefferzahlen werden angezeigt)
- Letzter Schritt zeigt jetzt einen „Schließen"-Button

### Added
- Scan + Umschreibung decken jetzt **beliebige Post-Meta-Felder** ab (nicht nur `_elementor_data`): Alt-Shortcodes in ACF-/Builder-/Theme-Feldern werden gefunden und ersetzt; serialisierte Meta-Werte werden aus Sicherheitsgründen nur gemeldet, nicht umgeschrieben. Alt-Widget-Reste in unbekannten Formaten werden als Hinweis gelistet

## 0.12.1

### Changed
- **Migrations-Assistent jetzt als Wizard-Overlay (Popup):** Launch-Karte auf der Migration-Seite öffnet einen geführten Vollbild-Dialog mit Schritt-Indikator (Auswahl → Inhalte → Einstellungen → Abschluss), Weiter/Zurück-Navigation und Esc/Backdrop-Schließen
- Neuer Schritt 1 „Was soll migriert werden?": echte Bereichs-Checkboxen für Beitragsinhalte, Elementor-Daten, Einstellungen und Kalender-/Dienste-Auswahl; `apply_content()` akzeptiert Scopes (`content`/`elementor`) – es wird nur umgeschrieben, was gewählt wurde. Nicht gewählte Schritte werden in der Navigation übersprungen

## 0.12.0

### Added
- **Elementor-Migration im Migrations-Assistenten:** `_elementor_data` wird mitgescannt und -umgeschrieben. Das Alt-Widget `churchtools_suite_events` (vom Plugin churchtools-suite-elementor) wird zum Elementor-Shortcode-Widget mit dem gemappten `okcts_*`-Shortcode – funktioniert auch ohne das neue Elementor-Addon. Alt-Shortcodes in beliebigen Widget-Settings (shortcode/text-editor/html u. a.) werden ebenfalls ersetzt. Widget-Settings werden über dieselbe Mapping-Logik übersetzt (view_type + view_*-Templates, calendars/tags-Arrays → kommagetrennt, event_id, slides_per_view, autoplay, show_*-Switcher)
- **Öffentliche Addon-API** (`includes/ok-ctsuite-api.php`, KONZEPT §5): `okcts_get_calendars()`, `okcts_get_event_tags()`, `okcts_get_upcoming_events()` – stabile Schnittstelle für Addons wie oikode-ct-elementor ohne Zugriff auf Internals

### Fixed
- Elementor-Backup/Rewrite speichert `_elementor_data` slash-sicher (`wp_slash`) – JSON mit escaped Quotes blieb sonst korrupt

## 0.11.1

### Fixed
- **Kalenderbilder im Migrator:** `calendar_image_id` (lokale WP-Attachments aus dem Alt-Plugin) wird bei der Auswahl-Übernahme jetzt mit übertragen; NULL-Werte werden korrekt als NULL geschrieben

## 0.11.0

### Added
- **Auswahl-Übernahme im Migrations-Assistenten (Schritt 2):** die konfigurierte Auswahl aus den Alt-Tabellen (Kalender is_selected/is_public/Übersetzung/Sortierung, Dienste, Dienstgruppen inkl. view_all) kann per Häkchen mit übernommen werden. Bei bereits synchronisierten Tabellen sofort, sonst vorgemerkt und beim ersten Sync automatisch angewendet (lazy flush auf admin_init, idempotent)

## 0.10.1

### Added
- **Migrations-Banner:** wird churchtools-suite auf der Installation erkannt, zeigt ein abweisbarer Admin-Hinweis pro Benutzer direkt auf den Assistenten (KONZEPT §6: „Banner + Assistent anbieten")

## 0.10.0

### Added
- **Migrations-Assistent churchtools-suite → oikode-ct-suite** (KONZEPT §6/P3c) auf der Migration-Seite, Abschnitt „Assistent":
  - **Erkennung:** findet Alt-Plugin-Installation und/oder vorhandene `churchtools_suite_*`-Optionen, zeigt Status direkt im Assistenten
  - **Inhalts-Scan (Dry-Run):** durchsucht Beiträge/Seiten nach `cts_list`, `cts_grid`, `cts_calendar`, `cts_countdown`, `cts_carousel`, `cts_event`, `churchtools_events` und zeigt pro Vorkommen die geplante `okcts_*`-Umschreibung inkl. Warnungen für Attribute ohne Entsprechung
  - **Attribut-Mapping:** view→style/grid_style/view (inkl. Routing von `churchtools_events` über view-Präfixe), show_event/appointment_description→show_info, show_calendar_name→show_calendar, show_past_events→archive, event_action/enable_modal→event_info, style_mode→color_mode, custom_*→color_*; Alt-View-Namen (list-*, grid-*, calendar-*) werden auf die drei neuen Stile gemappt
  - **Sichere Ausführung:** per Checkbox ausgewählte Beiträge werden umgeschrieben; Original-Content landet in Post-Meta (`_okcts_mig_original_content`), pro Beitrag jederzeit per „Zurücksetzen" reversibel
  - **Einstellungen-Übernahme:** CT-URL, Auth-Methode, Benutzername, Passwort/Token (Alt-`ctsenc:` wird entschlüsselt und mit aktuellen Salts als `okenc:` neu verschlüsselt), Sync-Fenster, Auto-Sync/Cron – zur Bestätigung mit Häkchen vorgelegt, nichts wird blind kopiert
  - **Report:** nach der Inhalts-Migration herunterladbar (Text)
  - Bewusst nicht migriert: Termine/Kalender/Dienste (frischer Sync aus ChurchTools), Alt-Tabellen bleiben unangetastet

## 0.9.4

### Fixed
- **Bildqualität:** CT liefert über images-URLs nur 150x150-Thumbnails. Jetzt werden Glide-Parameter (crop=original&w=2048&h=auto) angehängt – volle Auflösung in Mediathek und Galerien. Gilt auch für Leiter-Fotos und Gruppenbilder
- **Kaputte Dateinamen:** extensionlose CT-Hash-Dateien erzeugten trailing-dot-Namen, die Windows bei Subsize-Generierung ablehnte – jetzt sprechende Dateinamen (ctpost-{guid}-{n}.jpg) + ext-Cast-Fix im Importer
- **Doppel-Import:** das erste Bild wurde zweimal importiert (featured + content) – jetzt URL-Dedupe
- **Orphan-Cleanup:** veraltete Attachments desselben Beitrags (z. B. alte 150px-Versionen) werden beim Re-Import entfernt

## 0.9.3

### Fixed
- **Leere Beitrags-Inhalte:** CT-Posts mit nur einem Bild und ohne Text erzeugten komplett leere WP-Beiträge (das Bild wurde nur Beitragsbild). Jetzt stehen ALLE Bilder im Inhalt: ein Bild = core/image-Block, mehrere = core/gallery – Bilder führen den Beitrag an (wie in ChurchTools)
- **Doppelanzeige vermieden:** das Beitragsbild bleibt für Archive/Teaser gesetzt, wird aber auf der Einzelansicht von ct_beitrag per post_thumbnail_html-Filter unterdrückt
- Format-Versionierung im Änderungs-Hash: Transformations-Updates lösen automatisch Re-Import aus

## 0.9.2

### Added
- **Daten-Cleanup beim Deaktivieren (Beiträge + Gruppen):** Wird ein Modul mit Bestandsdaten ausgeschaltet, erscheint eine Rückfrage „löschen oder behalten?" direkt in der Konfiguration
  - Beiträge: die importierten WordPress-Beiträge werden bei Wahl „löschen" endgültig entfernt (Bilder bleiben in der Mediathek); Mapping-Tabelle wird geleert – ein erneuter Sync stellt alles wieder her
  - Gruppen: Gruppen- und Personentabellen werden geleert (inkl. Website-Auswahl); Fotos bleiben in der Mediathek
  - „Behalten" lässt alles unverändert – die Daten überleben die Deaktivierung

## 0.9.1

### Fixed
- **404 auf /aktuelles/ und Beitrags-Permalinks:** Rewrite-Rules wurden nach CPT-Registrierung nie geflusht. Neuer Self-Healing-Mechanismus: Activator setzt einmalig ein Flush-Flag, der Loader flusht auf init nach der CPT-Registrierung (greift auch auf Bestandsinstallationen per DB-Upgrade 1.5.1)
- **CT-Beiträge-Menü** im WordPress-Admin erscheint jetzt nur noch bei aktivierter Beitrags-Synchronisation (show_ui/show_in_menu an posts_enabled gekoppelt); Frontend, Archiv und REST bleiben immer erreichbar

## 0.9.0

### Added
- **Gruppen: eigener Admin-Menüpunkt** (Konzept-Regel „jedes Modul eigener Bereich") – Konfiguration und Verzeichnis umgezogen aus „Kalender & Termine"; bestehende Auswahl/Einstellungen bleiben erhalten
- **Leiter/Kontaktpersonen-Synchronisation** (neuer globaler Schalter „Leiter/Personen", Default aus):
  - Nur Personen mit Leiter-Rolle (type=leader/isLeader), nur aktive Mitglieder, nur aus zur Website-Anzeige ausgewählten Gruppen (Datenminimierung); einfache Mitglieder grundsätzlich nicht
  - Fotos werden lokal in die Medienbibliothek importiert (kein Hotlinking)
  - **Privacy-Garantie: Beim Ausschalten werden gespeicherte Personendaten vollständig entfernt**; Abwählen einer Gruppe entfernt deren Leiterdaten
  - Ausgabe per Shortcode-Attribut `show_leaders="1"` bzw. Block-Toggle (restriktiver Default: aus) – „Leitung: Name" mit rundem Foto in der Gruppenkarte
- Gruppen-Liste im Admin: Treffzeit, Leiter, Flags (versteckt/öffentlich/Bild), Auswahl-Status

### Changed
- Gruppen-Verwaltung aus „Kalender & Termine" entfernt (jetzt eigener Bereich); Sync-Buttons und Cron unverändert

## 0.8.0

### Added
- **Modul posts (KONZEPT §2a, Schritt 4):** ChurchTools-Gruppenbeiträge als native WordPress-Beiträge
  - **Eigener Admin-Menüpunkt „Beiträge"** mit Konfiguration (Sync ein/aus, Zieltyp, Quell-Gruppen) und Liste der importierten Beiträge (Status, Ablaufdatum, Bearbeiten/Ansehen-Links)
  - **Zieltyp wählbar:** eigener Inhaltstyp `ct_beitrag` (Default, Archiv /aktuelles/, eigenes CPT mit Taxonomie) | nativer Beitrag | Seite
  - **Transformation zu echten Gutenberg-Blöcken:** CT-Plaintext wird zu Absatz-Blöcken (Zeilenumbrüche, Emojis, URLs verlinkt); erstes Bild = Beitragsbild, weitere Bilder = Galerie-Block mit Bildunterschriften – auch reine Foto-Posts werden Galerie-Beiträge
  - **Bilder lokal** in der Medienbibliothek (ImageImporter) – kein Hotlinking zu ChurchTools
  - **Redaktioneller Workflow respektiert:** nur veröffentlichte Beiträge, expirationDate zieht auf Entwurf zurück (reversibel), in CT gelöschte Beiträge wandern in den Papierkorb; idempotent per guid+Hash (keine Rewrite-Schleifen)
  - Sichtbarkeitskonzept: der Autor (actor) wird nicht übernommen
  - Integration: manueller Sync (im Beiträge-Menü + zentrale Synchronisation), Cron, Sync-Statistik
  - Ausgabe: da native WP-Posts, funktionieren Archiv, Einzelansicht und Core-Blöcke (Query Loop/Neueste Beiträge) out-of-the-box

## 0.6.0

### Added
- **Modul groups (KONZEPT §2a, Schritt 3):** Gruppenverzeichnis aus ChurchTools auf der Website
  - Neue Tabelle okct_groups + GroupSync (GET /groups, paginiert): Name, Beschreibung, Treffzeit/Wochentag, Bild, Anmelde-Flags. Sichtbarkeitskonzept: nur öffentliche Stammdaten, keine Mitglieder
  - Governance wie bei Kalendern: Admin wählt unter Kalender & Termine ▸ Gruppen ▸ Auswahl per Checkbox, welche Gruppen erscheinen dürfen (is_selected bleibt beim Sync erhalten); Sync ein-/ausschaltbar
  - Neuer Shortcode [okcts_groups]: Karten- oder Listen-Layout, Spaltenzahl, Bild/Treffzeit/Beschreibung schaltbar, ids-Filter, Beschreibung kürzbar; bei in CT öffentlichen Gruppen Anmelde-Link (homepage_url)
  - Neuer Gutenberg-Block „ChurchTools: Gruppen" mit Layout-/Spalten-/Anzeige-Optionen und ServerSideRender-Vorschau
  - Integration in manuellen Sync (Button „Gruppenverzeichnis synchronisieren"), Cron und Sync-Statistik; in CT gelöschte Gruppen werden aufgeräumt

### Fixed
- Doppelter agendas-Case in der Sync-Verarbeitung entfernt (Copy-Paste-Rest)

## 0.5.8

### Added
- **Alle synchronisierten Datenpunkte jetzt ausgebbar** (Inventur-Lücken geschlossen):
  - Song-Details: Neues Attribut show_song_details (Shortcode) bzw. Toggle im Ablauf-Block – Autor, Copyright und CCLI-Nummer erscheinen klein unter dem Liedtitel
  - Eintrags-Dauer: Neues Attribut show_duration – CT liefert die Dauer in Sekunden, Anzeige als Minuten. Hinweis: Nur sichtbar, wenn Dauern in ChurchTools gepflegt sind
  - Event-Beschreibung: Neues Attribut info_source="appointment|event|both|auto" für okcts_events/grid/countdown/event – steuert, ob die Kalender-Termin- und/oder die CT-Event-Beschreibung gezeigt wird (default appointment = unverändert; auto = Event falls vorhanden, sonst Termin)

## 0.5.7

### Changed
- **Agenda-Filter umgedreht: Whitelist statt Blacklist.** Das Feld „Immer ausblenden" (agenda_exclude) wurde ersetzt durch **„Nur einblenden"** (agenda_include): Ist die Freigabeliste gesetzt, erscheinen grundsätzlich nur Einträge, deren Titel auf die Muster passen – alles andere bleibt verborgen. Fail-closed für die öffentliche Website: neue oder umbenannte Einträge in ChurchTools sind automatisch unsichtbar, bis sie freigegeben werden. Leer = keine Einschränkung (unverändertes Verhalten). Ein evtl. gepflegter alter Ausschluss-Wert bleibt ohne Wirkung – bitte als Freigabeliste neu aufsetzen.

### Added
- **Titel-Vorschläge aus echten Sync-Daten:** In der Ablauf-Konfiguration listet ein aufklappbarer Bereich die tatsächlich synchronisierten Eintrags-Titel (mit Typ und Häufigkeit) – per Klick in die Freigabeliste übernehmbar.
- Neues Attribut global_filter="0" (Shortcode) bzw. Toggle „Globale Freigabeliste anwenden" (Block): umgeht die Whitelist, z. B. für interne Seiten mit vollem Ablauf.

## 0.5.6

### Fixed
- **Block-Editor zeigte „Keine Kalender synchronisiert"** trotz synchronisierter Kalender: ok-ctsuite-block-ui.js liest die Block-Daten beim Laden, wurde aber als Dependency VOR den Block-Skripten ausgeführt – zu dem Zeitpunkt existierten die per wp_localize_script an die Hauptskripte gehängten Daten noch nicht. Die Daten (Kalender/Tags/Termine/Presets) hängen jetzt am frühesten Script der Kette (block-ui selbst); die redundanten Einzel-Lokalisierungen entfallen. Betraf alle Blöcke mit Kalender-/Tag-Filtern.

## 0.5.5

### Added
- **Globale Agenda-Sperrliste** (Kalender & Termine ▸ Ablauf ▸ Konfiguration, Feld „Immer ausblenden"): Einträge, deren Titel auf die Muster passt, erscheinen grundsätzlich nicht in der Ausgabe – unabhängig von Shortcode-/Block-Attributen. Für interne Abläufe (Proben, Besetzungszeiten). Kaskadiert mit dem Shortcode-exclude: global gilt immer, die Platzierungs-Filterung kommt obendrauf.

## 0.5.4

### Changed
- Ablauf-Konfiguration umgezogen: von Einstellungen ▸ Allgemein nach **Kalender & Termine ▸ Ablauf (Agenda) ▸ Konfiguration** – sie gehört fachlich zur Events-Domäne, nicht zu den globalen Einstellungen. Gespeicherte Werte bleiben unverändert erhalten.

## 0.5.3

### Added
- **Einstellungsbereich „Ablauf (Agenda)"** (Einstellungen ▸ Allgemein): Agenda-Synchronisation ein-/ausschaltbar, optional auf bestimmte Kalender beschränkbar, mit Sync-Statistik (Agenden/Einträge/Lieder). Die Ausgabe-Ausschnitte bleiben Shortcode-/Block-Attribute (types/only/exclude) und sind dort dokumentiert.

## 0.5.2

### Added
- **Agenda-Ausschnitte:** Der Ablauf lässt sich filtern – im Shortcode [okcts_agenda] über die neuen Attribute types (header,text,song), only (nur Titel mit …) und exclude (Titel ausschließen), im Block „ChurchTools: Ablauf" über das neue Panel „Ausschnitt (Filter)". Muster sind kommasepariert, Teilstring-Suche („predigt" trifft auch „Predigttext: …"), „*" als Platzhalter möglich. Beispiel nur Predigttext: [okcts_agenda only="predigt"]. Gefiltert wird bewusst bei der Ausgabe, nicht beim Sync – dieselbe Agenda kann so an verschiedenen Stellen unterschiedlich beschnitten werden.

## 0.5.1

### Fixed
- **Event-Beschreibung wurde nie synchronisiert:** okct_events.event_description war hardcodiert null – die Beschreibung des CT-Events (/events-Payload) ging verloren. Sie wird jetzt im selben Lauf wie die Event-Verknüpfung geschrieben (keine Extra-Requests). Der interne Vermerk „note" bleibt bewusst außen vor (Sichtbarkeitskonzept).
- **/events-Lauf lief nur bei ausgewählten Diensten:** Ohne Dienstauswahl wurden weder CT-Event-Verknüpfung (Grundlage des Agenda-Sync!) noch Event-Beschreibung geschrieben. Der Lauf läuft jetzt immer; nur der Dienste-Import bleibt von der Auswahl abhängig.

## 0.5.0

### Added
- **Events-Tiefe: Agenda + Lieder** (KONZEPT §2a, erstes Modul der Datenplattform-Erweiterung)
  - Neue Tabellen okct_agendas, okct_agenda_items, okct_songs inkl. DB-Upgrade-Pfad (Versionierung über okctsuite_db_version - Upgrades laufen künftig automatisch, nicht nur bei Aktivierung)
  - AgendaSync: zieht Ablaufpläne + Lieder für Termine mit ChurchTools-Event-Verknüpfung; Statistik in der Sync-Uebersicht, Integration in manuellen Sync und Cron
  - Termine bekommen beim Sync ihre CT-Event-ID zugeordnet (Grundlage für alle Agenda-Endpunkte)
  - Neuer Shortcode [okcts_agenda]: Gottesdienst-Ablauf mit Liedern, Uhrzeiten, Zwischenüberschriften; Attribute event/calendar/title/show_title/show_times/show_songs/show_headers/show_before/show_note/class; automatische Wahl des nächsten Termins mit Agenda
  - Neuer Gutenberg-Block "ChurchTools: Ablauf" mit Termin-Auswahl, Anzeige-Optionen und Akzentfarbe
  - Admin: Terminliste zeigt Ablauf-Indikator, Agenda pro Termin direkt in der Terminvorschau einsehbar
  - Sichtbarkeitskonzept umgesetzt: nur öffentliche Daten (Ablauf, Liedtitel), keine Personendaten

## 0.4.1

### Changed
- Zeiten-Einstellungen (Zeitzone, Zeitformat, „Uhr"-Zusatz) umgezogen: von „Kalender & Termine ▸ Konfiguration" nach **Einstellungen ▸ Allgemein ▸ Zeiten**. Die Sektion „Konfiguration" unter Kalender & Termine entfällt, gespeicherte Werte bleiben unverändert erhalten.

## 0.4.0

### Changed
- **Generischer API-Client** (Architektur-Meilenstein, KONZEPT §2a): CtClient ist jetzt die zentrale HTTP-Schnittstelle für alle künftigen Daten-Domänen.
  - High-Level-Methoden `get/post/put/patch/delete()` liefern direkt den data-Teil
  - `get_all_pages()` mit Auto-Paginierung für beide CT-Stile (meta.pagination.lastPage und count-only), inkl. Duplikat-Schutz für nicht-paginierende Endpunkte
  - `raw()` als Low-Level inkl. meta; `api_request()` bleibt als BC-Alias
- Proaktives Rate-Limit: Mindestabstand 150 ms zwischen Requests (Konstante `OKCTS_API_MIN_INTERVAL_MS` / Filter `okcts_api_min_interval_ms`)
- Retry-Politik: HTTP 429 mit Retry-After bis zu 3 Versuche, Netzwerkfehler bei GET einmalig wiederholt

### Fixed
- **Event-Dienste gingen verloren:** /events paginiert mit Default-Limit 10 – bisher bekamen nur die ersten 10 Events des Sync-Zeitraums ihre Dienste importiert. Der Event-Dienste-Lauf blättert jetzt vollständig.
- Sync-Services auf High-Level-API umgestellt (einheitliche Fehlerbehandlung).

## 0.3.33

### Fixed
- Debug-Log: Login-Meldungen enthalten jetzt die verwendete ChurchTools-URL (api/login-Endpunkt).

## 0.3.32

### Added
- Karussell-Varianten (`carousel_variant`): „cards“ (N Karten pro Ansicht), „full“ (1 große Slide), „peek“ (nächste Karte blinzelt herein), „minimal“ (kompakte Text-Slides ohne Bild)
- Editor: Varianten-Auswahl + „Slides pro Ansicht“ ins Karussell-Panel verschoben (bei full/minimal ausgeblendet)

## 0.3.31

### Added
- Einstellung „Daten & Deinstallation“ (Einstellungen → Allgemein): Checkbox „Bei der Plugin-Deinstallation alle Daten löschen“ (Standard: an)
  - An: volles Cleanup (Tabellen, Optionen, Transients, Cron, Log, Medien)
  - Aus: nur Cron-Hook, Transients und Log-Datei werden entfernt; Tabellen/Optionen/Medien bleiben erhalten

## 0.3.30

### Added
- `uninstall.php` implementiert: entfernt beim Löschen Tabellen (okct_*), Optionen, Transients, Cron-Hook, Debug-Log und plugin-importierte Medien

### Changed
- Code-Cleanup: ungenutzte `EventsRepository::total_count()` entfernt; Countdown-Timer-Markup in allen 6 Varianten über `countdown_timer_html()` zentralisiert
- Doku konsolidiert: README.md, readme.txt, Migrations-View und Shortcode-Referenz auf den Ist-Stand gebracht (5 Shortcodes / 6 Blöcke, Countdown-Varianten, cts_countdown/cts_carousel als portiert markiert)

## 0.3.29

### Added
- Countdown: drei neue Varianten (jetzt 6 insgesamt):
  - `ring` - zentrierte Kreise mit Akzent-Ring (klassischer Countdown-Look)
  - `split` - Bild links, Timer + Infos rechts (mit Akzent-Datumspanel ohne Bild)
  - `banner` - schmale Leiste mit Datums-Chip, Titel + kompaktem Timer
- `countdown_timer_html()`-Helper für das Timer-Markup
- Editor: Banner blendet Bild/Dienste-Toggles aus

## 0.3.28

### Changed
- Kalender-Template-Bilder neutralisiert: „Copyright 2026 FEG Aschaffenburg" und „AI GENERIERT" aus allen 6 SVGs entfernt
- Template-Notice jetzt „Oikode CT Suite - frei verwendbar"
- Layout der SVGs nach Entfernen der Unterzeilen feinjustiert

## 0.3.27

### Changed
- Countdown-Hero komplett neu gestaltet (helles Design):
  - Dunkles Vollbild-Overlay entfernt
  - Timer links als helle Glas-Kärtchen (weiß, Blur, Akzent-Linie oben, dunkle Ziffern)
  - Titel/Zeit/Ort in hellem Glas-Panel rechts
  - Ohne Terminbild: sanfter Akzent-Verlauf als Hintergrund
  - Card/Minimal: dezente graue Timer-Boxen mit Akzent-Kante

## 0.3.26

### Fixed
- ok-ctsuite-countdown.js war nie registriert (Edit damals fehlgeschlagen) –
  die Dependency des Extra-Editor-Skripts hing ins Leere; jetzt registriert
- Countdown-Timer-Skript lädt jetzt auch im Editor-Iframe (Timer tickt in der Vorschau)
- Karussell-Block: Bilder jetzt standardmäßig an (show_image-Default true,
  wie im Raster) – vorher zeigten neue Karussell-Blöcke nur Datumsplatzhalter

## 0.3.25

### Added
- Inserter-Vorschau (example) für alle 6 Blöcke – WordPress zeigt jetzt beim Hovern im Block-Inserter eine gerenderte Vorschau statt „Keine Vorschau verfügbar“

### Changed
- Karussell komplett neu gebaut im Stil klassischer Slider-Plugins:
  - Slides sind jetzt Bild-Karten (wie Raster: Bild, Datums-Badge, Titel, Meta)
  - Mehrere Karten pro Ansicht (einstellbar über „Slides pro Ansicht“ 1–4, responsive 3/2/1)
  - Seitenweises Blättern mit Pfeilen, Punkte = Seiten, Loop, Tastatur, Autoplay
  - Karussell-JS neu: per-view-Berechnung, ResizeObserver, aria-Rollen
- Liste-Block: „Darstellung: Liste|Karussell“-Umschalter entfernt (dafür ist der eigene Karussell-Block da); Karussell-Stil steuert jetzt grid_style

## 0.3.24

### Changed
- Karussell-CSS komplett überarbeitet – klassisches Slider-Layout
  - Slides jetzt 85% (Mobile) / 70% (Desktop) Breite – Teaser des nächsten Slides sichtbar
  - Event-Items im Karussell-Modus als Karten mit gleicher Höhe
  - Pfeile vergrößert (44px), stärkerer Schatten, Hover-Effekte
  - Dots vergrößert (12px), aktiver Dot skaliert (1.2x)
  - Karussell-CSS in separates File ausgelagert (ok-ctsuite-carousel.css)
  - Karussell-CSS wird im Editor-IFrame via enqueue_block_assets geladen

## 0.3.23

### Fixed
- Countdown/Carousel/Event-Blöcke: PHP-Registrierung jetzt mit title/icon
  (ChurchTools: Countdown → Icon „clock", ChurchTools: Karussell → Icon „slides",
  ChurchTools: Termin → Icon „calendar-alt")

## 0.3.22

### Fixed
- Countdown-Block: Icon vereinfacht (WordPress-Standard „clock" statt fehlerhaftem SVG)

## 0.3.21

### Added
- Eigener Block „ChurchTools: Karussell" (`oikode-ct-suite/carousel`) – `layout="carousel"` aus der Liste ausgegliedert; identischer Render-Pfad, eigenes Icon, scroll-basiertes JS
- Eigener Block „ChurchTools: Countdown" (`oikode-ct-suite/countdown`) – einzelner Termin mit Countdown-Timer (Tage/Std/Min/Sek), Varianten Hero/Card/Minimal, JS-Timer mit `data-target` und MutationObserver
- Shortcode `okcts_countdown` (verwendet dieselbe Fetch-Logik wie `okcts_event`)

## 0.3.20

### Added
- `layout="carousel"` für `[okcts_events]`: Karussell-Variante mit Pfeilen, Punkten und optionalem Autoplay (`carousel_autoplay` in Sekunden); auch im Block „ChurchTools: Liste“ unter „Darstellung“ wählbar
- Shortcode-Presets: speicherbare Attribut-Kombinationen (`Presets`, Option `ok_ctsuite_presets`), Verwaltung unter Einstellungen → Allgemein → Shortcode-Presets, Anwendung im Block-Editor
- Sync-Verlauf im Admin (Daten → Synchronisation): Zeitpunkt, Auslöser (manuell/Cron), Status und Details, capped auf 50 Einträge
- CT-Client: HTTP-429/Retry-After-Handling mit einmaligem Backoff-Replay; Sync-Lock (`okcts_sync_lock`) verhindert parallele/überlappende Syncs
- Telemetry: Opt-out-Konstante `OKCTS_NO_PING`

## 0.3.19

### Fixed
- Ping-URL auf `https://oikode.de/api/ct-suite/ping.php` korrigiert (Endpoint ist auf dem statischen oikode.de als PHP-Datei deployed)

## 0.3.18

### Added
- `Telemetry`: anonyme Installations-Info (Site-URL, WP-/PHP-/Plugin-Version, Locale, Multisite) wird bei Aktivierung und bei Versions-Updates non-blocking an `oikode.de/api/ct-suite/ping` gesendet; lokal in Option `okcts_install_info`, sichtbar unter *Debug & Logs → Installations-Info*
- `server/ct-suite-ping.php`: Empfangs-Endpunkt für oikode.de (JSON-Store `ping-data/installs.json`, Dedup pro Site, optionaler Token-Schutz)

## 0.3.17

### Removed
- `okcts_countdown` + `okcts_carousel` Shortcodes und die Blöcke „ChurchTools: Countdown" / „ChurchTools: Karussell" entfernt (funktionierten nicht zuverlässig) – inklusive `ok-ctsuite-countdown.js`, `ok-ctsuite-carousel.js` und zugehörigem CSS
- `ok-ctsuite-extra-blocks.js` registriert jetzt nur noch den Termin-Block

## 0.3.16

### Changed
- Neues gemeinsames Editor-Modul `ok-ctsuite-block-ui.js` (Tabs, Segment-Controls, Kalender-/Tag-Filter, Farbümodus-Panels) – ~1.100 Zeilen duplizierter Inspector-Code aus den 4 Block-Skripten entfernt
- `class-okctsuite-shortcodes.php`: gemeinsamer Tag-Filter-Helper; `events()`/`calendar()`/`rest_calendar_month()` nutzen die vereinheitlichte Fetch-Pipeline
- Tote Dateien entfernt (`public/`-Stub, Migrator-Stub, `integrations/`), ungenutzte `ImageHelper`-Methoden gelöscht, Autoloader-Scan bereinigt
- README.md auf 6 Shortcodes/Blöcke aktualisiert

## 0.3.15

### Changed
- Detail-Blöcke (Termin, Countdown, Karussell): Sidebar-Struktur an den Liste-Block angeglichen (Tabs „Einstellungen/Design", Segment-Controls, PanelBody-Akkordeons, Multi-Checkboxen für Kalender/Tags)

### Fixed
- Countdown-Timer und Karussell in der Editor-Vorschau: Frontend-Skripte werden jetzt auch als `enqueue_block_assets`-Dependencies geladen; Carousel per MutationObserver initialisiert

## 0.3.14

### Fixed
- Weiß-auf-Weiß-Darstellung bei hellen Kalenderfarben: neue CSS-Variablen `--okcts-on-accent`/`--okcts-date-fg` (Kontrasttext via `is_light_hex()`), Hero-Overlay verdunkelt
- `ImageHelper::get_image_url()` normalisiert das URL-Schema (http→https), damit Bilder auf HTTPS-Seiten laden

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
