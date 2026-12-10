<?php
/**
 * Migrator: churchtools-suite → oikode-ct-suite (KONZEPT §6).
 *
 * Erkennt das Alt-Plugin, scannt Inhalte nach cts_*-/churchtools_events-
 * Shortcodes, schreibt sie mit Attribut-Mapping nach okcts_* um
 * (Dry-Run-Report + bestätigte Ausführung) und übernimmt relevante
 * Einstellungen. Termine/Kalender/Dienste werden NICHT migriert –
 * sie werden frisch aus ChurchTools synchronisiert (CT ist die Quelle).
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Migration;

use Oikode\CtSuite\Api\Connection;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	public const REPORT_OPTION = 'okcts_migration_report';
	public const BACKUP_META   = '_okcts_mig_original_content';
	public const DONE_META     = '_okcts_migrated_from_cts';

	private const LEGACY_SHORTCODES = [
		'cts_list', 'cts_grid', 'cts_calendar', 'cts_countdown',
		'cts_carousel', 'cts_event', 'churchtools_events',
	];

	/* ---------------------------------------------------------------
	 * Erkennung
	 * ------------------------------------------------------------- */

	/**
	 * Alt-Plugin erkannt (Optionen vorhanden oder Plugin aktiv/installiert).
	 */
	public static function legacy_detected(): bool {
		return self::legacy_plugin_present() || '' !== (string) get_option( 'churchtools_suite_ct_url', '' )
			|| false !== get_option( 'churchtools_suite_db_version', false );
	}

	/**
	 * Alt-Plugin-Datei liegt im Plugins-Verzeichnis (egal ob aktiv).
	 */
	public static function legacy_plugin_present(): bool {
		foreach ( (array) glob( WP_PLUGIN_DIR . '/churchtools-suite*/churchtools-suite.php' ) as $f ) {
			return true;
		}
		return false;
	}

	/**
	 * Alt-Plugin ist gerade aktiv.
	 */
	public static function legacy_plugin_active(): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( [ 'churchtools-suite/churchtools-suite.php', 'churchtools-suite-dev/churchtools-suite.php' ] as $p ) {
			if ( is_plugin_active( $p ) ) {
				return true;
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------
	 * Scan / Dry-Run
	 * ------------------------------------------------------------- */

	/**
	 * Findet Beiträge mit Alt-Shortcodes und liefert den Dry-Run-Report.
	 *
	 * @return array{posts: array<int,array>, totals: array}
	 */
	public static function scan(): array {
		global $wpdb;

		$likes = [];
		foreach ( self::LEGACY_SHORTCODES as $sc ) {
			$likes[] = '%' . $wpdb->esc_like( '[' . $sc ) . '%';
		}
		$where = implode( ' OR ', array_map(
			fn( $l ) => "post_content LIKE '{$l}'",
			$likes
		) );

		$rows = $wpdb->get_results(
			"SELECT ID, post_title, post_type, post_status, post_content
			 FROM {$wpdb->posts}
			 WHERE post_status IN ('publish','draft','future','private')
			   AND ( {$where} )
			 ORDER BY post_type, post_title"
		);

		$posts  = [];
		$totals = [ 'posts' => 0, 'shortcodes' => 0, 'rewritable' => 0, 'warnings' => 0 ];
		foreach ( (array) $rows as $row ) {
			$found = self::find_shortcodes( (string) $row->post_content );
			if ( ! $found ) {
				continue;
			}
			$items = [];
			foreach ( $found as $f ) {
				[ $new_name, $new_atts, $warnings ] = self::map_shortcode( $f['name'], $f['atts'] );
				$items[] = [
					'raw'      => $f['raw'],
					'name'     => $f['name'],
					'new'      => self::render_shortcode( $new_name, $new_atts ),
					'warnings' => $warnings,
				];
				$totals['shortcodes']++;
				if ( $new_name ) {
					$totals['rewritable']++;
				}
				$totals['warnings'] += count( $warnings );
			}
			$posts[] = [
				'id'     => (int) $row->ID,
				'title'  => $row->post_title ?: '(ohne Titel)',
				'type'   => $row->post_type,
				'status' => $row->post_status,
				'done'   => '' !== (string) get_post_meta( $row->ID, self::DONE_META, true ),
				'items'  => $items,
			];
		}
		$totals['posts'] = count( $posts );

		return [ 'posts' => $posts, 'totals' => $totals ];
	}

	/**
	 * Extrahiert alle Alt-Shortcode-Vorkommen aus einem Content.
	 *
	 * @return array<int, array{raw:string, name:string, atts:array}>
	 */
	private static function find_shortcodes( string $content ): array {
		$names = implode( '|', self::LEGACY_SHORTCODES );
		if ( ! preg_match_all( '/\[\s*(' . $names . ')([\s\/][^\]]*|[^\]]*)\]/', $content, $m, PREG_SET_ORDER ) ) {
			return [];
		}
		$out = [];
		foreach ( $m as $match ) {
			$atts = shortcode_parse_atts( trim( (string) $match[2] ) );
			$out[] = [
				'raw'  => $match[0],
				'name' => strtolower( $match[1] ),
				'atts' => is_array( $atts ) ? $atts : [],
			];
		}
		return $out;
	}

	/* ---------------------------------------------------------------
	 * Mapping
	 * ------------------------------------------------------------- */

	/**
	 * Mappt einen Alt-Shortcode (Name + Attribute) auf den neuen.
	 *
	 * @return array{0:string, 1:array, 2:array} [neuer Name, neue Attribute, Warnungen]
	 */
	public static function map_shortcode( string $name, array $atts ): array {
		$warnings = [];
		$view     = isset( $atts['view'] ) ? strtolower( (string) $atts['view'] ) : '';

		// 1) Ziel-Shortcode bestimmen.
		switch ( $name ) {
			case 'cts_list':
				$target = 'okcts_events';
				break;
			case 'cts_grid':
				$target = 'okcts_grid';
				break;
			case 'cts_calendar':
				$target = 'okcts_calendar';
				break;
			case 'cts_countdown':
				$target = 'okcts_countdown';
				break;
			case 'cts_carousel':
				$target = 'okcts_events';
				$atts['layout'] = 'carousel';
				break;
			case 'cts_event':
				$target = 'okcts_event';
				break;
			case 'churchtools_events':
			default:
				// Generischer Shortcode: Routing über view-Präfix wie im Alt-Plugin.
				if ( 0 === strpos( $view, 'grid-' ) ) {
					$target = 'okcts_grid';
				} elseif ( 0 === strpos( $view, 'calendar-' ) ) {
					$target = 'okcts_calendar';
				} else {
					$target = 'okcts_events';
				}
				break;
		}

		// 2) Alt-view auf neuen Stil abbilden.
		$new = [];
		if ( 'okcts_events' === $target ) {
			$new['style'] = 'modern';
			if ( in_array( $view, [ 'list-simple', 'simple' ], true ) ) {
				$new['style'] = 'compact';
			} elseif ( in_array( $view, [ 'list-minimal', 'minimal' ], true ) ) {
				$new['style'] = 'minimal';
			} elseif ( 'list-table' === $view ) {
				$warnings[] = 'view="list-table" hat kein Tabellen-Pendant – auf style="modern" gemappt';
			}
			if ( 'list-classic-with-images' === $view ) {
				$new['show_image'] = '1';
			}
		} elseif ( 'okcts_grid' === $target ) {
			$new['grid_style'] = 'grid-simple' === $view ? 'compact' : 'modern';
		} elseif ( 'okcts_calendar' === $target ) {
			$new['view'] = 'month';
			if ( false !== strpos( $view, 'week' ) ) {
				$new['view'] = 'week';
			} elseif ( false !== strpos( $view, 'day' ) || false !== strpos( $view, 'tag' ) ) {
				$new['view'] = 'day';
			}
		}

		// 3) Attribute 1:1 bzw. umbenannt übernehmen.
		$skip = [ 'view' ]; // wurde für Routing/Stil verbraucht
		foreach ( $atts as $k => $v ) {
			$k = strtolower( (string) $k );
			if ( in_array( $k, $skip, true ) ) {
				continue;
			}
			switch ( $k ) {
				// unverändert
				case 'id': case 'limit': case 'columns': case 'calendar': case 'calendars':
				case 'tags': case 'show_location': case 'show_services': case 'show_time':
				case 'show_image': case 'class': case 'layout':
					$key = 'calendars' === $k ? 'calendar' : $k;
					$new[ $key ] = $v;
					break;
				case 'show_calendar_name':
					$new['show_calendar'] = $v;
					break;
				case 'show_month_separator':
					$new['month_separator'] = $v;
					break;
				case 'show_event_description':
				case 'show_appointment_description':
					$new['show_info'] = $v;
					break;
				case 'show_past_events':
					if ( self::truthy( $v ) ) {
						$new['archive'] = '1';
					}
					break;
				case 'enable_modal':
					if ( ! self::truthy( $v ) ) {
						$new['event_info'] = 'none';
					}
					break;
				case 'event_action':
					$new['event_info'] = 'modal' === $v ? 'click' : 'direct';
					break;
				case 'style_mode':
					$new['color_mode'] = $v;
					break;
				case 'custom_primary_color':
					$new['color_primary'] = $v;
					break;
				case 'custom_text_color':
					$new['color_text'] = $v;
					break;
				case 'custom_bg_color':
					$new['color_bg'] = $v;
					break;
				case 'date_from': case 'date_to': case 'from': case 'to':
					$warnings[] = "Attribut '$k' entfällt – neues Plugin nutzt archive + date_mode";
					break;
				case 'show_tags':
					$warnings[] = "Attribut 'show_tags' entfällt (kein Pendant)";
					break;
				default:
					$warnings[] = "Attribut '$k' ohne Entsprechung – wurde verworfen";
					break;
			}
		}

		return [ $target, $new, $warnings ];
	}

	private static function truthy( $v ): bool {
		return in_array( strtolower( (string) $v ), [ '1', 'true', 'yes', 'on' ], true );
	}

	private static function render_shortcode( string $name, array $atts ): string {
		$out = '[' . $name;
		foreach ( $atts as $k => $v ) {
			$out .= ' ' . $k . '="' . str_replace( '"', '&quot;', (string) $v ) . '"';
		}
		return $out . ']';
	}

	/* ---------------------------------------------------------------
	 * Inhalte umschreiben
	 * ------------------------------------------------------------- */

	/**
	 * Schreibt Alt-Shortcodes in den gewählten Beiträgen um.
	 * Original-Content wird vorab in post-meta gesichert.
	 *
	 * @return array{updated:int, skipped:int, replacements:int}
	 */
	public static function apply_content( array $post_ids ): array {
		$stats = [ 'updated' => 0, 'skipped' => 0, 'replacements' => 0 ];

		foreach ( $post_ids as $pid ) {
			$pid     = (int) $pid;
			$post    = get_post( $pid );
			if ( ! $post ) {
				$stats['skipped']++;
				continue;
			}
			$content = (string) $post->post_content;
			$found   = self::find_shortcodes( $content );
			if ( ! $found ) {
				$stats['skipped']++;
				continue;
			}

			$new_content = $content;
			foreach ( $found as $f ) {
				[ $new_name, $new_atts ] = self::map_shortcode( $f['name'], $f['atts'] );
				$replacement  = self::render_shortcode( $new_name, $new_atts );
				$new_content  = str_replace( $f['raw'], $replacement, $new_content );
				$stats['replacements']++;
			}

			if ( $new_content !== $content ) {
				// Original sichern (einmalig – nicht überschreiben).
				if ( '' === (string) get_post_meta( $pid, self::BACKUP_META, true ) ) {
					update_post_meta( $pid, self::BACKUP_META, $content );
				}
				wp_update_post( [
					'ID'           => $pid,
					'post_content' => $new_content,
				] );
				update_post_meta( $pid, self::DONE_META, current_time( 'mysql' ) );
				$stats['updated']++;
			}
		}

		return $stats;
	}

	/**
	 * Stellt einen migrierten Beitrag aus dem Backup wieder her.
	 */
	public static function revert_post( int $pid ): bool {
		$orig = (string) get_post_meta( $pid, self::BACKUP_META, true );
		if ( '' === $orig ) {
			return false;
		}
		wp_update_post( [ 'ID' => $pid, 'post_content' => $orig ] );
		delete_post_meta( $pid, self::BACKUP_META );
		delete_post_meta( $pid, self::DONE_META );
		return true;
	}

	/* ---------------------------------------------------------------
	 * Einstellungen
	 * ------------------------------------------------------------- */

	/**
	 * Liest relevante Alt-Optionen und bildet sie auf neue Settings ab.
	 *
	 * @return array<string, array{label:string, value:mixed, display:string, secret:bool, found:bool}>
	 */
	public static function read_settings(): array {
		$map = [];

		$add = function ( string $old_key, string $new_key, string $label, bool $secret = false ) use ( &$map ): void {
			$raw   = get_option( $old_key, '' );
			$found = '' !== $raw && false !== $raw;
			$value = $found ? $raw : '';
			if ( $found && $secret ) {
				$value = self::decrypt_legacy( (string) $value );
			}
			$map[ $new_key ] = [
				'label'   => $label,
				'value'   => $value,
				'display' => $secret
					? ( '' !== (string) $value ? '•••••• (lesbar)' : '(nicht entschlüsselbar – manuell eintragen)' )
					: (string) $value,
				'secret'  => $secret,
				'found'   => $found && ( ! $secret || '' !== (string) $value ),
				'source'  => $old_key,
			];
		};

		$add( 'churchtools_suite_ct_url',         'ct_url',         'ChurchTools-URL' );
		$add( 'churchtools_suite_ct_auth_method', 'ct_auth_method', 'Auth-Methode' );
		$add( 'churchtools_suite_ct_username',    'ct_username',    'Benutzername' );
		$add( 'churchtools_suite_ct_password',    'ct_password',    'Passwort', true );
		$add( 'churchtools_suite_ct_token',       'ct_token',       'API-Token', true );
		$add( 'churchtools_suite_sync_days_future', 'sync_days_future', 'Sync: Tage in Zukunft' );
		$add( 'churchtools_suite_sync_days_past',   'sync_days_past',   'Sync: Tage zurück' );
		$add( 'churchtools_suite_deep_debug',       'debug_logging',    'Deep-Debug-Logging' );

		// Auto-Sync → cron_enabled / cron_interval (Alt-Intervalle auf neue mappen).
		$auto   = get_option( 'churchtools_suite_auto_sync_enabled', '' );
		$intv   = (string) get_option( 'churchtools_suite_auto_sync_interval', '' );
		$intmap = [ 'hourly' => 'okcts_30min', 'twicedaily' => 'okcts_30min', 'daily' => 'daily',
			'okcts_15min' => 'okcts_15min', 'okcts_30min' => 'okcts_30min', '15min' => 'okcts_15min', '30min' => 'okcts_30min' ];
		$map['cron_enabled'] = [
			'label'   => 'Auto-Sync (Cron) aktiviert',
			'value'   => self::truthy( $auto ) ? 1 : 0,
			'display' => self::truthy( $auto ) ? 'ja' : 'nein',
			'secret'  => false,
			'found'   => '' !== $auto,
			'source'  => 'churchtools_suite_auto_sync_enabled',
		];
		$map['cron_interval'] = [
			'label'   => 'Cron-Intervall',
			'value'   => $intmap[ $intv ] ?? 'okcts_30min',
			'display' => $intmap[ $intv ] ?? 'okcts_30min',
			'secret'  => false,
			'found'   => '' !== $intv,
			'source'  => 'churchtools_suite_auto_sync_interval',
		];

		return $map;
	}

	/**
	 * Übernimmt ausgewählte Settings in die neue Option.
	 * Secrets werden via Connection::update() automatisch okenc-verschlüsselt.
	 *
	 * @return string[] angewendete Keys
	 */
	public static function apply_settings( array $keys ): array {
		$all    = self::read_settings();
		$patch  = [];
		$applied = [];
		foreach ( $keys as $k ) {
			if ( ! isset( $all[ $k ] ) || ! $all[ $k ]['found'] ) {
				continue;
			}
			$patch[ $k ] = $all[ $k ]['value'];
			$applied[]   = $k;
		}
		if ( $patch ) {
			Connection::instance()->update( $patch );
		}
		return $applied;
	}

	/* ---------------------------------------------------------------
	 * Auswahl-Übernahme (Kalender/Dienste/Dienstgruppen)
	 * ------------------------------------------------------------- */

	public const SELECTION_OPTION = 'okcts_migration_selection';

	/**
	 * Liest die konfigurierte Auswahl aus den Alt-Tabellen (cts_*).
	 * Das ist Konfiguration, keine Termindaten – §6-konform übernehmbar.
	 *
	 * @return array{found:bool, counts:array, map:array}
	 */
	public static function read_selection(): array {
		global $wpdb;
		$map    = [ 'calendars' => [], 'services' => [], 'service_groups' => [] ];
		$counts = [ 'calendars' => 0, 'services' => 0, 'service_groups' => 0 ];

		$tables = [
			'calendars'      => [ $wpdb->prefix . 'cts_calendars', 'calendar_id', [ 'is_selected', 'is_public', 'name_translated', 'sort_order', 'calendar_image_id' ] ],
			'services'       => [ $wpdb->prefix . 'cts_services', 'service_id', [ 'is_selected', 'name_translated', 'sort_order' ] ],
			'service_groups' => [ $wpdb->prefix . 'cts_service_groups', 'service_group_id', [ 'is_selected', 'view_all', 'sort_order' ] ],
		];
		foreach ( $tables as $key => [ $table, $idcol, $cols ] ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				continue;
			}
			$rows = $wpdb->get_results( "SELECT {$idcol} AS sid, " . implode( ',', $cols ) . " FROM {$table}", ARRAY_A );
			foreach ( (array) $rows as $r ) {
				$sid = (string) $r['sid'];
				unset( $r['sid'] );
				$map[ $key ][ $sid ] = $r;
				if ( ! empty( $r['is_selected'] ) ) {
					$counts[ $key ]++;
				}
			}
		}
		return [ 'found' => (bool) array_filter( $map ), 'counts' => $counts, 'map' => $map ];
	}

	/**
	 * Speichert die Alt-Auswahl für die Übernahme (pending oder sofort).
	 */
	public static function stage_selection(): array {
		$sel = self::read_selection();
		if ( ! $sel['found'] ) {
			return [ 'staged' => 0, 'applied_now' => 0 ];
		}
		update_option( self::SELECTION_OPTION, $sel['map'], false );
		$applied = self::flush_selection();
		return [ 'staged' => array_sum( $sel['counts'] ), 'applied_now' => array_sum( $applied ) ];
	}

	public static function selection_pending(): bool {
		$m = get_option( self::SELECTION_OPTION, [] );
		return is_array( $m ) && ( ! empty( $m['calendars'] ) || ! empty( $m['services'] ) || ! empty( $m['service_groups'] ) );
	}

	/**
	 * Überträgt die gestagte Auswahl in die neuen okct_*-Tabellen, sobald
	 * diese (nach dem ersten Sync) Zeilen enthalten. Idempotent, pro
	 * Eintrag einmalig.
	 *
	 * @return array{calendars:int, services:int, service_groups:int}
	 */
	public static function flush_selection(): array {
		global $wpdb;
		$applied = [ 'calendars' => 0, 'services' => 0, 'service_groups' => 0 ];
		$map = get_option( self::SELECTION_OPTION, [] );
		if ( ! is_array( $map ) || ! $map ) {
			return $applied;
		}

		$targets = [
			'calendars'      => [ $wpdb->prefix . 'okct_calendars', 'calendar_id', [ 'is_selected', 'is_public', 'name_translated', 'sort_order', 'calendar_image_id' ] ],
			'services'       => [ $wpdb->prefix . 'okct_services', 'service_id', [ 'is_selected', 'name_translated', 'sort_order' ] ],
			'service_groups' => [ $wpdb->prefix . 'okct_service_groups', 'service_group_id', [ 'is_selected', 'view_all', 'sort_order' ] ],
		];
		foreach ( $targets as $key => [ $table, $idcol, $cols ] ) {
			if ( empty( $map[ $key ] ) ) {
				continue;
			}
			foreach ( (array) $map[ $key ] as $sid => $row ) {
				$sets = [];
				$vals = [];
				foreach ( $cols as $c ) {
					if ( ! array_key_exists( $c, (array) $row ) ) {
						continue;
					}
					if ( is_null( $row[ $c ] ) ) {
						$sets[] = "$c = NULL";
					} else {
						$sets[] = "$c = %s";
						$vals[] = (string) $row[ $c ];
					}
				}
				if ( ! $sets ) {
					continue;
				}
				$vals[] = (string) $sid;
				$n = $wpdb->query( $wpdb->prepare(
					"UPDATE {$table} SET " . implode( ', ', $sets ) . " WHERE {$idcol} = %s",
					...$vals
				) );
				if ( $n ) {
					$applied[ $key ]++;
					unset( $map[ $key ][ $sid ] );
				}
			}
		}
		if ( empty( $map['calendars'] ) && empty( $map['services'] ) && empty( $map['service_groups'] ) ) {
			delete_option( self::SELECTION_OPTION );
		} else {
			update_option( self::SELECTION_OPTION, $map, false );
		}
		return $applied;
	}

	/**
	 * Entschlüsselt einen Alt-Secret-Wert (ctsenc:v1: – gleiches Verfahren
	 * wie SecretStorage, gleiches Key-Material → auf derselben Site lesbar).
	 */
	public static function decrypt_legacy( string $stored ): string {
		$stored = trim( $stored );
		if ( '' === $stored ) {
			return '';
		}
		$prefix = 'ctsenc:v1:';
		if ( 0 !== strpos( $stored, $prefix ) ) {
			return $stored; // Klartext-Bestandswert
		}
		$payload = substr( $stored, strlen( $prefix ) );
		$bin     = base64_decode( $payload, true );
		if ( false === $bin || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$iv_len = openssl_cipher_iv_length( 'aes-256-cbc' );
		if ( ! is_int( $iv_len ) || strlen( $bin ) <= $iv_len ) {
			return '';
		}
		$iv        = substr( $bin, 0, $iv_len );
		$encrypted = substr( $bin, $iv_len );
		$key       = hash( 'sha256', AUTH_KEY . '|' . SECURE_AUTH_KEY . '|' . NONCE_SALT . '|' . wp_salt( 'auth' ), true );
		$plain     = openssl_decrypt( $encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return is_string( $plain ) ? $plain : '';
	}

	/* ---------------------------------------------------------------
	 * Report
	 * ------------------------------------------------------------- */

	public static function save_report( string $text ): void {
		update_option( self::REPORT_OPTION, [
			'time' => current_time( 'mysql' ),
			'text' => $text,
		], false );
	}

	public static function get_report(): array {
		$r = get_option( self::REPORT_OPTION, [] );
		return is_array( $r ) ? $r : [];
	}
}
