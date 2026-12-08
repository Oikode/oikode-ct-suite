# Oikode ChurchTools Integration Suite

Suite zur Anbindung an ChurchTools – drei Module, jeweils mit eigenem Admin-Bereich:
**Kalender & Termine**, **Gruppen** (Verzeichnis + Leiter) und **Beiträge** (CT-Posts → WP-Inhalte).

## Module

### Kalender & Termine

- **Synchronisation:** Kalender, Termine, Details, Ort, Tags, Dienste+Personen und Event-Agenda (Programmpunkte mit Zeiten, Notizen, Songs) – manuell oder per WP-Cron
- **Sechs Ansichten:** Terminliste, Karten-Raster, Kalender (Monat/Woche/Tag), Einzeltermin, Karussell und Countdown
- **Agenda-Ausgabe:** Programmablauf inkl. Songs (Titel, Autor, Copyright, CCLI) und Eintrags-Dauer – per Schalter steuerbar
- **Info pro Termin:** Direkt, Info-Icon, Tooltip oder Klick-Modal; Quelle wählbar: Termin-Beschreibung, Event-Beschreibung oder beides (`info_source`)
- **Kalenderfarben & Design:** Farben aus ChurchTools übernehmen, Theme nutzen oder eigene Farben, Radius und Abstand festlegen
- **Filter & Archive:** Nach Kalender und Tags filtern, kommende oder vergangene Termine zeigen

### Gruppen

- **Verzeichnis:** Gruppen aus ChurchTools (Name, Beschreibung, Treffzeit, Zielgruppe, Bild) – Admin wählt per Checkbox, was auf die Website darf
- **Leiter/Kontaktpersonen:** optionaler Sync – **nur Leiter-Rollen** (type=leader/isLeader), nur ausgewählter Gruppen, Fotos lokal; beim Deaktivieren werden alle Personendaten gelöscht
- **Ausgabe:** Raster oder Liste, Leiter optional mit `show_leaders`

### Beiträge

- **CT-Posts → WP:** Beiträge ausgewählter Gruppen werden als native WordPress-Beiträge importiert – als eigenes CPT `ct_beitrag` (Archiv `/aktuelles/`), `post` oder `page`
- **Blöcke statt Brei:** Plaintext → `core/paragraph`, alle Bilder lokal in voller Auflösung – ein Bild = `core/image`, mehrere = `core/gallery` mit Bildunterschriften; erstes Bild zusätzlich als Beitragsbild
- **Redaktioneller Workflow:** nur veröffentlichte, nicht gesperrte Beiträge; `expirationDate` zieht zurück (Draft), in CT gelöschte Beiträge → Papierkorb
- **Kein Autor:** der CT-Actor wird aus Datenschutzgründen nicht übernommen
- **Idempotent:** Hash-Abgleich – unveränderte Beiträge werden nicht angefasst

## Admin-Bereiche

```
Integration Suite
├── Kalender & Termine   Synchronisation, Kalenderauswahl, Daten
├── Gruppen              Konfiguration (Sync an/aus, Leiter an/aus, Auswahl) + Liste
├── Beiträge             Konfiguration (Sync, Zieltyp, Quell-Gruppen) + importierte Beiträge
└── CT-Beiträge          WP-Beitragsliste des CPT (nur bei aktivem Beiträge-Sync)
```

Beim Deaktivieren eines Moduls fragt die Suite, ob importierte Daten gelöscht oder behalten werden sollen.

## Shortcodes

### Terminliste
```
[okcts_events style="modern" limit="5" show_location="1" show_time="1"]
```

### Raster
```
[okcts_grid grid_style="modern" columns="3" limit="6"]
```

### Kalender
```
[okcts_calendar view="month" show_location="1" show_time="1"]
```

### Einzeltermin
```
[okcts_event id="0" style="card"]   <!-- id=0: erster Treffer der Filter -->
```

### Countdown
```
[okcts_countdown id="0" style="hero"]   <!-- hero | card | ring | split | banner | minimal -->
```

### Agenda
```
[okcts_agenda show_songs="1" show_song_details="1" show_duration="1"]
<!-- weitere: show_times, show_note, show_headers, types, only, exclude, calendar, event -->
```

### Gruppen
```
[okcts_groups layout="grid" columns="3" show_image="1" show_meeting="1" show_leaders="1"]
<!-- weitere: layout="list", ids="501,502", note_chars, show_note -->
```

## Gutenberg-Blöcke

- **ChurchTools: Liste** – Terminliste
- **ChurchTools: Raster** – Karten-Grid
- **ChurchTools: Kalender** – Monat/Woche/Tag
- **ChurchTools: Termin** – Einzeltermin (Karte/Geteilt/Minimal)
- **ChurchTools: Karussell** – Karten-Slider mit Pfeilen, Punkten und optionalem Autoplay
- **ChurchTools: Countdown** – Countdown-Timer für einen Termin (sechs Varianten)
- **ChurchTools: Agenda** – Programmablauf mit Songs und Zeiten
- **ChurchTools: Gruppen** – Gruppenverzeichnis mit optionaler Leitung

## Installation

1. Plugin in `wp-content/plugins/oikode-ct-suite` kopieren
2. Im WordPress-Admin aktivieren
3. ChurchTools API-Zugangsdaten in den Einstellungen hinterlegen
4. Module aktivieren und erste Synchronisation starten

## Sicherheit & Datenschutz

- Lokale Datenhaltung, Prepared Statements, Nonce-Prüfung
- API-Token AES-256-verschlüsselt in der Datenbank (WP-Salts als Schlüsselmaterial)
- Bilder werden lokal importiert (volle Auflösung via Glide-Parameter), kein Hotlinking zu ChurchTools
- Personen werden nur synchronisiert, wo es das Konzept vorsieht (Leiter-Rollen, Autoren gar nicht)

## Requirements

- WordPress 6.4+
- PHP 8.1+
- ChurchTools API-Zugang

## License

GPL v3 or later

## Author

Kai Naumann / Oikode
