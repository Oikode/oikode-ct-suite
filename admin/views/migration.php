<?php
/**
 * View: Migration – Unterschiede zum Alt-Plugin (churchtools-suite).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;

defined( 'ABSPATH' ) || exit;
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Migration von churchtools-suite', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Unterschiede zwischen dem alten und neuen Plugin und Anleitung zum Umstieg.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-migration-layout">
	<aside class="ok-migration-nav">
		<h3><?php esc_html_e( 'Bereiche', 'oikode-ct-suite' ); ?></h3>
		<nav>
			<a href="#overview" class="ok-migration-link ok-migration-link-active"><?php esc_html_e( 'Übersicht', 'oikode-ct-suite' ); ?></a>
			<a href="#shortcodes" class="ok-migration-link"><?php esc_html_e( 'Shortcodes', 'oikode-ct-suite' ); ?></a>
			<a href="#features" class="ok-migration-link"><?php esc_html_e( 'Neue Features', 'oikode-ct-suite' ); ?></a>
			<a href="#attributes" class="ok-migration-link"><?php esc_html_e( 'Attribut-Mapping', 'oikode-ct-suite' ); ?></a>
			<a href="#steps" class="ok-migration-link"><?php esc_html_e( 'Migrationsschritte', 'oikode-ct-suite' ); ?></a>
		</nav>
	</aside>

	<main class="ok-migration-content">
		<section id="overview" class="ok-migration-section">
			<h3><?php esc_html_e( 'Übersicht', 'oikode-ct-suite' ); ?></h3>
			<p>
				<?php esc_html_e( 'Das neue Plugin oikode-ct-suite ersetzt churchtools-suite vollständig. Es behält die Kernfunktionalität (Synchronisation von Kalendern und Terminen), vereinfacht aber die Struktur und integriert sich besser in Gutenberg.', 'oikode-ct-suite' ); ?>
			</p>
			<div class="ok-migration-cards">
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'Alt-Plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '7 Shortcodes (cts_list, cts_grid, cts_calendar, cts_countdown, cts_carousel, cts_event, churchtools_events)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '5+ Listen-Views pro Shortcode', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Reine Shortcode-Nutzung', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Viel Konfiguration pro View', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
				<div class="ok-migration-card">
					<h4><?php esc_html_e( 'Neues Plugin', 'oikode-ct-suite' ); ?></h4>
					<ul>
						<li><?php esc_html_e( '5 Shortcodes: okcts_events (Liste), okcts_grid (Raster), okcts_calendar (Monat/Woche/Tag), okcts_event (Einzeltermin), okcts_countdown', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '3 Stile (modern, compact, minimal)', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( '6 Gutenberg-Blöcke: ChurchTools: Liste, Raster, Kalender, Termin, Karussell, Countdown', 'oikode-ct-suite' ); ?></li>
						<li><?php esc_html_e( 'Design-Tab (Farben, Custom-CSS)', 'oikode-ct-suite' ); ?></li>
					</ul>
				</div>
			</div>
		</section>

		<section id="shortcodes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Shortcode-Mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alt-Plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Neues Plugin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Status', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>cts_list</code></td>
						<td><code>[okcts_events layout="list"]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_grid</code></td>
						<td><code>[okcts_grid]</code> <small>(Alt: <code>okcts_events layout="grid"</code>)</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (3 Grid-Stile, 1–4 Spalten)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_calendar</code></td>
						<td><code>[okcts_calendar]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Monat/Woche/Tag, AJAX-Nav, Modal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_countdown</code></td>
						<td><code>[okcts_countdown]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (6 Varianten: hero/card/ring/split/banner/minimal)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_carousel</code></td>
						<td><code>[okcts_events layout="carousel"]</code> <small>(Block „ChurchTools: Karussell")</small></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Karten-Slider, 1–4 Slides pro Ansicht)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>cts_event</code></td>
						<td><code>[okcts_event]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Portiert (Karte/Zeile, id oder automatisch)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>churchtools_events</code></td>
						<td><code>[okcts_events]</code></td>
						<td class="ok-status-success"><?php esc_html_e( 'Alias', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
			<p style="margin-top:12px;">
				<?php esc_html_e( '5 Shortcodes: okcts_events (Liste), okcts_grid (Raster), okcts_calendar (Monat/Woche/Tag), okcts_event (Einzeltermin), okcts_countdown. Dazu 6 Gutenberg-Blöcke in der Kategorie „Oikode ChurchTools": ChurchTools: Liste, Raster, Kalender, Termin, Karussell, Countdown – alle mit Live-Vorschau und Design-Tab.', 'oikode-ct-suite' ); ?>
			</p>
		</section>

		<section id="features" class="ok-migration-section">
			<h3><?php esc_html_e( 'Neue Features', 'oikode-ct-suite' ); ?></h3>
			<div class="ok-migration-grid">
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Gutenberg-Blöcke', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Drei Blöcke mit ChurchTools-Namen: „Termine" (Liste), „Raster" (Grid), „Kalender" – visuelle Konfiguration, keine Shortcode-Parameter nötig.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Design-Tab', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Kalenderfarben, Theme-Farben oder eigene Farben per Picker. Custom-CSS pro Block.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Event-Info-Modi', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'event_info steuert die Info-Anzeige pro Termin: direct (inline), icon (ℹ öffnet Modal), tooltip, click (Modal) oder none – für Liste, Grid und Kalender.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Grid-Layout', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Raster mit Karten (Bild oben, Datum-Badge) – responsiv 1–4 Spalten, 3 Stile (modern/compact/minimal).', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Kalender (Monat/Woche/Tag)', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Eigenständiger Shortcode/Block okcts_calendar: drei umschaltbare Ansichten, AJAX-Navigation ohne Reload, eigene Farben.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Archiv-Modus', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Verbrauchte Termine anzeigen (archive="1") – ideal für Rückblick-Seiten.', 'oikode-ct-suite' ); ?></p>
				</div>
				<div class="ok-migration-item">
					<h4><?php esc_html_e( 'Tag-Filter', 'oikode-ct-suite' ); ?></h4>
					<p><?php esc_html_e( 'Termine nach Tags filtern (tags="Jugend,Gebet"). ODER-Logik.', 'oikode-ct-suite' ); ?></p>
				</div>
			</div>
		</section>

		<section id="attributes" class="ok-migration-section">
			<h3><?php esc_html_e( 'Attribut-Mapping', 'oikode-ct-suite' ); ?></h3>
			<table class="ok-migration-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alt-Attribut', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Neues Attribut', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Hinweis', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>view="modern"</code></td>
						<td><code>style="modern"</code></td>
						<td><?php esc_html_e( 'Umbenannt, Werte: modern, compact, minimal', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>view="grid"</code></td>
						<td><code>okcts_grid</code></td>
						<td><?php esc_html_e( 'Grid ist eigener Shortcode/Block; grid_style="modern|compact|minimal", columns 1–4', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>columns</code></td>
						<td><code>columns</code></td>
						<td><?php esc_html_e( 'Beibehalten (1–4)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>grid view-Varianten</code></td>
						<td><code>grid_style="modern|compact|minimal"</code></td>
						<td><?php esc_html_e( 'Grid hat eigene Stile, getrennt vom Listen-Stil', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>date_from</code> / <code>date_to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Vereinfacht: Archiv-Modus + „ab heute 0:00"', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_event_description</code></td>
						<td><code>show_info</code></td>
						<td><?php esc_html_e( 'Vereinfacht (keine Trennung Event/Termin)', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>style_mode="theme"</code></td>
						<td><code>color_mode="theme"</code></td>
						<td><?php esc_html_e( 'color_mode: calendar | theme | custom', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>custom_primary_color</code> etc.</td>
						<td><code>color_primary</code> etc.</td>
						<td><?php esc_html_e( 'Design-Tab im Block, Custom-CSS pro Block', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>from</code> / <code>to</code></td>
						<td><code>archive</code> + <code>date_mode</code></td>
						<td><?php esc_html_e( 'Vereinfacht: Archiv-Modus + "ab heute 0:00"', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>show_past_events</code></td>
						<td><code>archive="1"</code></td>
						<td><?php esc_html_e( 'Archiv-Modus', 'oikode-ct-suite' ); ?></td>
					</tr>
					<tr>
						<td><code>event_action="modal"</code></td>
						<td><code>event_info="click"</code></td>
						<td><?php esc_html_e( 'Vereinheitlicht: direct | icon | tooltip | click | none (gilt für Liste, Grid und Kalender)', 'oikode-ct-suite' ); ?></td>
					</tr>
				</tbody>
			</table>
		</section>

		<section id="steps" class="ok-migration-section">
			<h3><?php esc_html_e( 'Migrationsschritte', 'oikode-ct-suite' ); ?></h3>
			<ol class="ok-migration-steps">
				<li>
					<strong><?php esc_html_e( 'Backup erstellen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Datenbank und Files sichern vor dem Umstieg.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Alt-Plugin deaktivieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In Plugins → churchtools-suite deaktivieren.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Neues Plugin installieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'oikode-ct-suite hochladen und aktivieren.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Verbindung konfigurieren', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Integration Suite → Einstellungen → ChurchTools-Verbindung (Tenant, API-Token).', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Synchronisation durchführen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Kalender & Termine → Sync manuell auslösen.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Shortcodes anpassen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'In Seiten/Posts: cts_list → okcts_events, cts_grid → okcts_grid, cts_calendar → okcts_calendar (bzw. die gleichnamigen Blöcke „ChurchTools: Liste/Raster/Kalender").', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Design anpassen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Im Block-Editor: Design-Tab nutzen (Farbmodus, Farben, Radius, Gap, Custom-CSS) – bei allen sechs Blöcken.', 'oikode-ct-suite' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Testen', 'oikode-ct-suite' ); ?></strong>
					<p><?php esc_html_e( 'Frontend prüfen – Termine, Kalenderfarben, Modal.', 'oikode-ct-suite' ); ?></p>
				</li>
			</ol>
		</section>
	</main>
</div>

<style>
.ok-migration-layout {
	display: grid;
	grid-template-columns: 220px 1fr;
	gap: 24px;
	margin-top: 20px;
}
.ok-migration-nav {
	position: sticky;
	top: 32px;
	height: fit-content;
}
.ok-migration-nav h3 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 12px;
	color: #1e293b;
}
.ok-migration-nav nav {
	display: flex;
	flex-direction: column;
	gap: 4px;
}
.ok-migration-link {
	display: block;
	padding: 8px 12px;
	font-size: 13px;
	color: #64748b;
	text-decoration: none;
	border-radius: 6px;
	transition: background 0.15s ease, color 0.15s ease;
}
.ok-migration-link:hover {
	background: #f1f5f9;
	color: #334155;
}
.ok-migration-link-active {
	background: #e0f2fe;
	color: #0284c7;
	font-weight: 500;
}
.ok-migration-content {
	max-width: 900px;
}
.ok-migration-section {
	margin-bottom: 32px;
	scroll-margin-top: 60px;
}
.ok-migration-section h3 {
	font-size: 18px;
	font-weight: 600;
	margin-bottom: 12px;
	color: #1e293b;
}
.ok-migration-section p {
	font-size: 14px;
	line-height: 1.6;
	color: #475569;
	margin-bottom: 12px;
}
.ok-migration-cards {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 16px;
	margin-top: 16px;
}
.ok-migration-card {
	padding: 16px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
}
.ok-migration-card h4 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 8px;
	color: #334155;
}
.ok-migration-card ul {
	margin: 0;
	padding-left: 20px;
	font-size: 13px;
	color: #64748b;
}
.ok-migration-card li {
	margin-bottom: 4px;
}
.ok-migration-table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 12px;
	font-size: 13px;
}
.ok-migration-table th,
.ok-migration-table td {
	padding: 10px 12px;
	text-align: left;
	border-bottom: 1px solid #e2e8f0;
}
.ok-migration-table th {
	font-weight: 600;
	color: #334155;
	background: #f8fafc;
}
.ok-migration-table code {
	font-family: monospace;
	font-size: 12px;
	background: #f1f5f9;
	padding: 2px 6px;
	border-radius: 4px;
	color: #0f172a;
}
.ok-status-success { color: #16a34a; font-weight: 500; }
.ok-status-warning { color: #ca8a04; font-weight: 500; }
.ok-status-inactive { color: #64748b; }
.ok-migration-grid {
	display: grid;
	grid-template-columns: repeat(2, 1fr);
	gap: 16px;
	margin-top: 16px;
}
.ok-migration-item {
	padding: 16px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
}
.ok-migration-item h4 {
	font-size: 14px;
	font-weight: 600;
	margin-bottom: 6px;
	color: #334155;
}
.ok-migration-item p {
	font-size: 13px;
	color: #64748b;
	margin: 0;
}
.ok-migration-steps {
	padding-left: 0;
	list-style: none;
	counter-reset: step;
}
.ok-migration-steps li {
	counter-increment: step;
	position: relative;
	padding-left: 40px;
	margin-bottom: 16px;
}
.ok-migration-steps li::before {
	content: counter(step);
	position: absolute;
	left: 0;
	top: 0;
	width: 28px;
	height: 28px;
	display: flex;
	align-items: center;
	justify-content: center;
	background: #0284c7;
	color: #fff;
	border-radius: 50%;
	font-size: 13px;
	font-weight: 600;
}
.ok-migration-steps strong {
	display: block;
	font-size: 14px;
	color: #1e293b;
	margin-bottom: 4px;
}
.ok-migration-steps p {
	font-size: 13px;
	color: #64748b;
	margin: 0;
}
@media (max-width: 1024px) {
	.ok-migration-layout {
		grid-template-columns: 1fr;
	}
	.ok-migration-nav {
		position: static;
		margin-bottom: 20px;
	}
	.ok-migration-nav nav {
		flex-direction: row;
		flex-wrap: wrap;
	}
	.ok-migration-cards,
	.ok-migration-grid {
		grid-template-columns: 1fr;
	}
}
</style>
