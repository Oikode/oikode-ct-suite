<?php
/**
 * Activator: legt die Plugin-Tabellen an (dbDelta).
 *
 * Tabellen:
 *   {$wpdb->prefix}okct_calendars – ChurchTools-Kalender + Auswahl-Flag
 *   {$wpdb->prefix}okct_events    – Termine/Appointments (Composite-Key:
 *                                   appointment_id + start_datetime)
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

defined( 'ABSPATH' ) || exit;

final class Activator {

	public const DB_VERSION = '1.7.0';

	public static function activate(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$calendars_table = $wpdb->prefix . 'okct_calendars';
		$events_table    = $wpdb->prefix . 'okct_events';
		$locations_table = $wpdb->prefix . 'okct_locations';

		dbDelta( "CREATE TABLE {$locations_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL DEFAULT '',
			aliases longtext DEFAULT NULL,
			parent_id bigint(20) unsigned DEFAULT NULL,
			ct_resource_id varchar(64) DEFAULT NULL,
			street varchar(255) DEFAULT NULL,
			zip varchar(32) DEFAULT NULL,
			city varchar(255) DEFAULT NULL,
			country varchar(255) DEFAULT NULL,
			latitude decimal(10,7) DEFAULT NULL,
			longitude decimal(10,7) DEFAULT NULL,
			is_manual tinyint(1) NOT NULL DEFAULT 0,
			geocoded_at datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY ct_resource_id (ct_resource_id),
			KEY parent_id (parent_id),
			KEY name (name)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$calendars_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			calendar_id varchar(64) NOT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			name_translated varchar(255) DEFAULT NULL,
			color varchar(32) DEFAULT NULL,
			is_selected tinyint(1) NOT NULL DEFAULT 0,
			is_public tinyint(1) NOT NULL DEFAULT 0,
			calendar_image_id bigint(20) unsigned DEFAULT NULL,
			sort_order int(11) DEFAULT NULL,
			raw_payload longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY calendar_id (calendar_id),
			KEY is_selected (is_selected)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$events_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) DEFAULT NULL,
			calendar_id varchar(64) NOT NULL DEFAULT '',
			appointment_id varchar(64) NOT NULL DEFAULT '',
			title varchar(255) NOT NULL DEFAULT '',
			event_description longtext DEFAULT NULL,
			appointment_description longtext DEFAULT NULL,
			start_datetime datetime DEFAULT NULL,
			end_datetime datetime DEFAULT NULL,
			is_all_day tinyint(1) NOT NULL DEFAULT 0,
			location_name varchar(255) DEFAULT NULL,
			location_id bigint(20) unsigned DEFAULT NULL,
			address_name varchar(255) DEFAULT NULL,
			address_street varchar(255) DEFAULT NULL,
			address_zip varchar(32) DEFAULT NULL,
			address_city varchar(255) DEFAULT NULL,
			address_latitude decimal(10,7) DEFAULT NULL,
			address_longitude decimal(10,7) DEFAULT NULL,
			tags longtext DEFAULT NULL,
			image_attachment_id bigint(20) unsigned DEFAULT NULL,
			image_url varchar(500) DEFAULT NULL,
			status varchar(32) NOT NULL DEFAULT 'active',
			last_modified varchar(64) DEFAULT NULL,
			appointment_modified varchar(64) DEFAULT NULL,
			raw_payload longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY appointment_start (appointment_id, start_datetime),
			KEY calendar_id (calendar_id),
			KEY start_datetime (start_datetime),
			KEY event_id (event_id),
			KEY location_id (location_id)
		) {$charset};" );

		$service_groups_table = $wpdb->prefix . 'okct_service_groups';
		$services_table       = $wpdb->prefix . 'okct_services';
		$event_services_table = $wpdb->prefix . 'okct_event_services';

		dbDelta( "CREATE TABLE {$service_groups_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			service_group_id varchar(100) NOT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			is_selected tinyint(1) NOT NULL DEFAULT 0,
			view_all tinyint(1) NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			raw_payload longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY service_group_id (service_group_id),
			KEY is_selected (is_selected)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$services_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			service_id varchar(100) NOT NULL,
			service_group_id varchar(100) DEFAULT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			name_translated varchar(255) DEFAULT NULL,
			is_selected tinyint(1) NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			raw_payload longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY service_id (service_id),
			KEY service_group_id (service_group_id),
			KEY is_selected (is_selected)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$event_services_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			service_id varchar(100) DEFAULT NULL,
			service_name varchar(255) DEFAULT NULL,
			person_name varchar(255) DEFAULT NULL,
			person_id bigint(20) unsigned DEFAULT NULL,
			person_image_id bigint(20) unsigned DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY event_id (event_id),
			KEY service_name (service_name)
		) {$charset};" );

		$agendas_table = $wpdb->prefix . 'okct_agendas';
		$items_table   = $wpdb->prefix . 'okct_agenda_items';
		$songs_table   = $wpdb->prefix . 'okct_songs';

		// Agenden (Gottesdienst-Abläufe). Sichtbarkeit public: keine
		// Personendaten – responsible/serviceGroupNotes werden bewusst
		// nicht synchronisiert (Sichtbarkeitskonzept, KONZEPT §2a).
		dbDelta( "CREATE TABLE {$agendas_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			agenda_id bigint(20) unsigned NOT NULL,
			ct_event_id bigint(20) unsigned DEFAULT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			is_final tinyint(1) NOT NULL DEFAULT 0,
			is_locked tinyint(1) NOT NULL DEFAULT 0,
			total_items int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY agenda_id (agenda_id),
			KEY ct_event_id (ct_event_id)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$items_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			agenda_id bigint(20) unsigned NOT NULL,
			item_id bigint(20) unsigned NOT NULL,
			position int(11) NOT NULL DEFAULT 0,
			type varchar(20) NOT NULL DEFAULT 'text',
			title varchar(500) NOT NULL DEFAULT '',
			note text DEFAULT NULL,
			duration int(11) NOT NULL DEFAULT 0,
			start_datetime datetime DEFAULT NULL,
			is_before_event tinyint(1) NOT NULL DEFAULT 0,
			song_id bigint(20) unsigned DEFAULT NULL,
			song_title varchar(500) DEFAULT NULL,
			arrangement_id bigint(20) unsigned DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY agenda_item (agenda_id, item_id),
			KEY agenda_id (agenda_id),
			KEY song_id (song_id)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$songs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			song_id bigint(20) unsigned NOT NULL,
			title varchar(500) NOT NULL DEFAULT '',
			author varchar(500) DEFAULT NULL,
			copyright varchar(500) DEFAULT NULL,
			ccli varchar(64) DEFAULT NULL,
			category varchar(255) DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY song_id (song_id)
		) {$charset};" );

		// Gruppen (KONZEPT §2a, Modul groups). Sichtbarkeit: nur öffentliche
		// Stammdaten (Name, Beschreibung, Treffzeit, Bild) – keine Mitglieder.
		// is_selected steuert wie bei Kalendern, was auf die Website darf.
		$groups_table = $wpdb->prefix . 'okct_groups';
		dbDelta( "CREATE TABLE {$groups_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			group_id bigint(20) unsigned NOT NULL,
			guid varchar(64) NOT NULL DEFAULT '',
			name varchar(255) NOT NULL DEFAULT '',
			note text DEFAULT NULL,
			group_type_id int(11) DEFAULT NULL,
			group_status_id int(11) DEFAULT NULL,
			group_category_id int(11) DEFAULT NULL,
			target_group_id int(11) DEFAULT NULL,
			campus_id int(11) DEFAULT NULL,
			meeting_time varchar(64) DEFAULT NULL,
			weekday varchar(32) DEFAULT NULL,
			age_group_ids varchar(128) DEFAULT NULL,
			max_members int(11) DEFAULT NULL,
			image_url varchar(500) DEFAULT NULL,
			homepage_url varchar(500) DEFAULT NULL,
			is_hidden tinyint(1) NOT NULL DEFAULT 0,
			is_public tinyint(1) NOT NULL DEFAULT 0,
			is_open_for_members tinyint(1) NOT NULL DEFAULT 0,
			sign_up_headline varchar(255) DEFAULT NULL,
			color varchar(32) DEFAULT NULL,
			is_selected tinyint(1) NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			raw_payload mediumtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY group_id (group_id),
			KEY is_selected (is_selected)
		) {$charset};" );

		// CT-Beiträge → WP-Mapping (KONZEPT §2a, Modul posts). Die Inhalte
		// selbst leben als WP-Posts (CPT ct_beitrag/post/page – einstellbar);
		// diese Tabelle hält nur die Sync-Zuordnung: guid → wp_post_id,
		// Änderungs-Hash gegen Rewrite-Rauschen, Ablaufdatum für Rückzug.
		$ctposts_table = $wpdb->prefix . 'okct_ctposts';
		dbDelta( "CREATE TABLE {$ctposts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_guid varchar(64) NOT NULL,
			ct_post_id bigint(20) unsigned NOT NULL,
			ct_group_id bigint(20) unsigned NOT NULL,
			wp_post_id bigint(20) unsigned DEFAULT NULL,
			content_hash varchar(32) NOT NULL DEFAULT '',
			published_date datetime DEFAULT NULL,
			expiration_date datetime DEFAULT NULL,
			synced_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY post_guid (post_guid),
			KEY wp_post_id (wp_post_id),
			KEY ct_group_id (ct_group_id)
		) {$charset};" );

		// Leiter/Kontaktpersonen der Gruppen (KONZEPT §2a, v0.9.0). Bewusst
		// nur Personen mit Leiter-Rolle (type=leader/isLeader), keine
		// einfachen Mitglieder. Sync nur bei groups_persons_enabled und nur
		// für zur Website-Anzeige ausgewählte Gruppen (Datenminimierung).
		$gp_table = $wpdb->prefix . 'okct_group_persons';
		dbDelta( "CREATE TABLE {$gp_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			group_id bigint(20) unsigned NOT NULL,
			person_id bigint(20) unsigned NOT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			role_name varchar(128) NOT NULL DEFAULT '',
			image_url varchar(500) DEFAULT NULL,
			attachment_id bigint(20) unsigned DEFAULT NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY group_person (group_id, person_id),
			KEY group_id (group_id)
		) {$charset};" );

		update_option( 'okctsuite_db_version', self::DB_VERSION );

		// Rewrite-Rules müssen nach CPT-Registrierung (init) geflusht werden –
		// Flag setzen, der Loader erledigt es auf init:20. Sonst 404 auf
		// /aktuelles/ und den Beitrags-Permalinks.
		update_option( 'okcts_flush_needed', 1, false );
	}

	/**
	 * DB-Upgrade-Pfad für bestehende Installationen: dbDelta läuft
	 * sonst nur bei Aktivierung – neue Tabellen/Spalten würden bei
	 * Plugin-Updates fehlen. Vergleicht die gespeicherte DB-Version
	 * und legt fehlende Strukturen nach (dbDelta ist idempotent).
	 */
	public static function maybe_upgrade(): void {
		if ( version_compare( (string) get_option( 'okctsuite_db_version', '0' ), self::DB_VERSION, '<' ) ) {
			self::activate();
		}
	}
}
