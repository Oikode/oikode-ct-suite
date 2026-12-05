# Oikode ChurchTools Integration Suite

Suite zur Anbindung an ChurchTools APIs – Kalender, Termine, Dienste und mehr.

## Features

- **Synchronisation:** Kalender, Termine, Details, Ort, Tags und Dienste werden importiert – manuell oder nach Zeitplan
- **Sechs Ansichten:** Terminliste, Karten-Raster, Kalender (Monat/Woche/Tag), Einzeltermin, Countdown und Karussell
- **Shortcode oder Block:** Sechs Shortcodes und sechs passende Gutenberg-Blöcke mit Live-Vorschau im Editor
- **Info pro Termin:** Direkt, Info-Icon, Tooltip oder Klick-Modal – eine Info-Art pro Termin, in allen Ansichten wählbar
- **Kalenderfarben & Design:** Farben aus ChurchTools übernehmen, Theme nutzen oder eigene Farben, Radius und Abstand festlegen
- **Filter & Archive:** Nach Kalender und Tags filtern, kommende oder vergangene Termine zeigen
- **Sicherheit & Tempo:** Lokale Datenhaltung, Prepared Statements und Nonce-Prüfung für schnelle, kontrollierte Ausgaben

## Installation

1. Plugin in `wp-content/plugins/oikode-ct-suite` kopieren
2. Im WordPress-Admin aktivieren
3. ChurchTools API-Zugangsdaten in den Einstellungen hinterlegen
4. Erste Synchronisation starten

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
[okcts_countdown id="0" style="hero"]   <!-- Live-Timer zum nächsten Termin -->
```

### Karussell
```
[okcts_carousel limit="6" slides="3" autoplay="1" autoplay_delay="5000"]
```

## Gutenberg-Blöcke

- **ChurchTools: Liste** – Terminliste
- **ChurchTools: Raster** – Karten-Grid
- **ChurchTools: Kalender** – Monat/Woche/Tag
- **ChurchTools: Termin** – Einzeltermin (Karte/Geteilt/Minimal)
- **ChurchTools: Countdown** – Live-Countdown (Hero/Karte/Minimal)
- **ChurchTools: Karussell** – Slider (Modern/Kompakt/Minimal)

## Dokumentation

- [Überblick](https://oikode.test/churchtoolsintegration/)
- [Demo](https://oikode.test/churchtoolsintegration/demo/)
- [Ansichts-Dokumentation](https://oikode.test/churchtoolsintegration/liste-modern/)

## Requirements

- WordPress 6.4+
- PHP 8.1+
- ChurchTools API-Zugang

## License

GPL v3 or later

## Author

Kai Naumann / Oikode
