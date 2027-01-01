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
	public const RAN_OPTION    = 'okcts_migration_ran';
	public const BACKUP_META   = '_okcts_mig_original_content';
	public const DONE_META     = '_okcts_migrated_from_cts';
	public const EL_BACKUP_META = '_okcts_mig_original_elementor_data';

	private const LEGACY_SHORTCODES = [
		'cts_list', 'cts_grid', 'cts_calendar', 'cts_countdown',
		'cts_carousel', 'cts_event', 'churchtools_events',
	];

	/** Gutenberg-Block der Alt-Suite (dynamisch, self-closing im Content). */
	private const LEGACY_BLOCK = 'churchtools-suite/events';

	/** viewType der Alt-Blocks → neuer Blockname (oikode-ct-suite/*). */
	private const BLOCK_TARGETS = [
		'list'      => 'oikode-ct-suite/events',
		'grid'      => 'oikode-ct-suite/grid',
		'calendar'  => 'oikode-ct-suite/calendar',
		'countdown' => 'oikode-ct-suite/countdown',
		'carousel'  => 'oikode-ct-suite/carousel',
	];

	private const EL_LEGACY_WIDGET = 'churchtools_suite_events';
	private const EL_NEW_WIDGET    = 'okcts_events';
	private const EL_DATA_META     = '_elementor_data';

	/** Metas, die nicht zum Alt-Content gehören bzw. separat behandelt werden. */
	private const META_SKIP = [
		'_elementor_data', '_okcts_mig_original_content', '_okcts_mig_original_elementor_data',
		'_okcts_migrated_from_cts', '_edit_lock', '_edit_last', '_encloseme', '_pingme',
		'_wp_old_slug', '_thumbnail_id', '_elementor_css', '_elementor_page_settings',
		'_elementor_edit_mode', '_elementor_template_type', '_elementor_version',
		'_wp_page_template', '_elementor_controls_usage', '_oembed',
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
		foreach ( self::legacy_plugins() as $p ) {
			if ( $p['active'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Alle installierten Alt-Plugins (churchtools-suite* incl. Addons wie
	 * churchtools-suite-elementor) mit Aktiv-Status – für den Deaktivier-Schritt.
	 *
	 * @return array<int,array{file:string,name:string,active:bool}>
	 */
	public static function legacy_plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$out = [];
		foreach ( (array) get_plugins() as $file => $data ) {
			if ( 0 === strpos( (string) $file, 'churchtools-suite' ) ) {
				$out[] = [
					'file'   => (string) $file,
					'name'   => (string) ( $data['Name'] ?? $file ),
					'active' => is_plugin_active( $file ),
				];
			}
		}
		return $out;
	}

	/**
	 * Deaktiviert gewählte Alt-Plugins (nur churchtools-suite*-Basenames,
	 * Hooks laufen normal mit). Löscht nichts.
	 *
	 * @return int Anzahl tatsächlich deaktivierter Plugins.
	 */
	public static function deactivate_legacy( array $files ): int {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$n = 0;
		foreach ( $files as $f ) {
			$f = (string) $f;
			if ( 0 === strpos( $f, 'churchtools-suite' ) && is_plugin_active( $f ) ) {
				deactivate_plugins( $f );
				if ( ! is_plugin_active( $f ) ) {
					$n++;
				}
			}
		}
		return $n;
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
		$likes[] = '%' . $wpdb->esc_like( 'wp:' . self::LEGACY_BLOCK ) . '%';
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
		$totals = [
			'posts' => 0, 'shortcodes' => 0, 'rewritable' => 0, 'warnings' => 0,
			'elementor_widgets' => 0, 'content_items' => 0, 'elementor_items' => 0,
		];

		$add_item = function ( int $pid, string $title, string $type, string $status, array $item ) use ( &$posts, &$totals ): void {
			if ( ! isset( $posts[ $pid ] ) ) {
				$posts[ $pid ] = [
					'id'     => $pid,
					'title'  => $title ?: '(ohne Titel)',
					'type'   => $type,
					'status' => $status,
					'done'   => '' !== (string) get_post_meta( $pid, self::DONE_META, true ),
					'items'  => [],
				];
			}
			$posts[ $pid ]['items'][] = $item;
			$totals['shortcodes']++;
			$totals['rewritable']++;
			$totals['warnings'] += count( $item['warnings'] );
			$totals[ 'elementor' === ( $item['src'] ?? 'content' ) ? 'elementor_items' : 'content_items' ]++;
		};

		foreach ( (array) $rows as $row ) {
			$found = self::find_shortcodes( (string) $row->post_content );
			foreach ( $found as $f ) {
				[ $new_name, $new_atts, $warnings ] = self::map_shortcode( $f['name'], $f['atts'] );
				if ( ! $new_name ) {
					$totals['shortcodes']++;
					$totals['warnings'] += count( $warnings ) + 1;
					continue;
				}
				$add_item( (int) $row->ID, (string) $row->post_title, (string) $row->post_type, (string) $row->post_status, [
					'raw'      => $f['raw'],
					'name'     => $f['name'],
					'src'      => 'content',
					'new'      => self::render_shortcode( $new_name, $new_atts ),
					'warnings' => $warnings,
				] );
			}
			foreach ( self::find_blocks( (string) $row->post_content ) as $b ) {
				[ $new_block, $new_attrs, $warnings ] = self::map_block( $b['attrs'] );
				$add_item( (int) $row->ID, (string) $row->post_title, (string) $row->post_type, (string) $row->post_status, [
					'raw'      => $b['raw'],
					'name'     => self::LEGACY_BLOCK,
					'src'      => 'content',
					'kind'     => 'block',
					'new'      => self::render_block( $new_block, $new_attrs ),
					'warnings' => $warnings,
				] );
			}
		}

		// Elementor-Seiten: Widgets + Shortcodes in Widget-Settings (_elementor_data).
		foreach ( self::scan_elementor() as $pid => $el ) {
			foreach ( $el['items'] as $item ) {
				$add_item( $pid, $el['title'], $el['type'], $el['status'], $item );
				if ( 'elementor-widget' === $item['kind'] ) {
					$totals['elementor_widgets']++;
				}
			}
		}

		// Builder-Reste in beliebigen Post-Meta-Feldern (nicht _elementor_data).
		foreach ( self::scan_meta() as $pid => $m ) {
			foreach ( $m['items'] as $item ) {
				$add_item( $pid, $m['title'], $m['type'], $m['status'], $item );
			}
		}
		$totals['posts'] = count( $posts );

		// Bereits migrierte Beiträge ohne Rest-Treffer: trotzdem listen,
		// damit „Zurücksetzen" erreichbar bleibt (kein totals-Impact).
		$done_ids = $wpdb->get_col(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '" . self::DONE_META . "'"
		);
		foreach ( (array) $done_ids as $pid ) {
			$pid = (int) $pid;
			$p   = get_post( $pid );
			if ( ! $p || isset( $posts[ $pid ] ) ) {
				continue;
			}
			$posts[ $pid ] = [
				'id'     => $pid,
				'title'  => $p->post_title ?: '(ohne Titel)',
				'type'   => $p->post_type,
				'status' => $p->post_status,
				'done'   => true,
				'items'  => [],
			];
			$mk = fn( string $src ): array => [
				'raw'      => '(bereits migriert – kein Alt-Rest gefunden)',
				'name'     => '',
				'src'      => $src,
				'kind'     => 'done',
				'new'      => '—',
				'warnings' => [],
			];
			$has_c  = '' !== (string) get_post_meta( $pid, self::BACKUP_META, true );
			$has_el = '' !== (string) get_post_meta( $pid, self::EL_BACKUP_META, true );
			if ( $has_c ) {
				$posts[ $pid ]['items'][] = $mk( 'content' );
			}
			if ( $has_el ) {
				$posts[ $pid ]['items'][] = $mk( 'elementor' );
			}
			if ( ! $has_c && ! $has_el ) {
				$posts[ $pid ]['items'][] = $mk( 'content' );
			}
		}

		return [ 'posts' => array_values( $posts ), 'totals' => $totals ];
	}

	/**
	 * Scannt _elementor_data nach dem Alt-Widget und Alt-Shortcodes in
	 * Widget-Settings (Shortcode-/Text-/HTML-Widget u. a.).
	 *
	 * @return array<int, array{title:string,type:string,status:string,items:array}>
	 */
	private static function scan_elementor(): array {
		global $wpdb;

		$likes = [ '%' . $wpdb->esc_like( self::EL_LEGACY_WIDGET ) . '%' ];
		foreach ( self::LEGACY_SHORTCODES as $sc ) {
			$likes[] = '%' . $wpdb->esc_like( '[' . $sc ) . '%';
		}
		$where = implode( ' OR ', array_map( fn( $l ) => "pm.meta_value LIKE '{$l}'", $likes ) );

		$rows = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_type, p.post_status, pm.meta_value
			 FROM {$wpdb->postmeta} pm
			 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = '" . self::EL_DATA_META . "'
			   AND p.post_status IN ('publish','draft','future','private')
			   AND ( {$where} )"
		);

		$out = [];
		foreach ( (array) $rows as $row ) {
			$data  = json_decode( (string) $row->meta_value, true );
			$items = [];
			if ( is_array( $data ) ) {
				self::walk_elementor( $data, $items );
			}
			if ( $items ) {
				$out[ (int) $row->ID ] = [
					'title'  => (string) $row->post_title,
					'type'   => (string) $row->post_type,
					'status' => (string) $row->post_status,
					'items'  => $items,
				];
			}
		}
		return $out;
	}

	/**
	 * Scannt beliebige Post-Meta-Werte nach Alt-Shortcodes / Alt-Widget-Resten
	 * (abgesehen von _elementor_data, das strukturell behandelt wird).
	 * Fängt Page-Builder/Theme-Felder ab, die nicht in post_content liegen.
	 */
	private static function scan_meta(): array {
		global $wpdb;

		$likes = [ '%' . $wpdb->esc_like( self::EL_LEGACY_WIDGET ) . '%' ];
		foreach ( self::LEGACY_SHORTCODES as $sc ) {
			$likes[] = '%' . $wpdb->esc_like( '[' . $sc ) . '%';
		}
		$where = implode( ' OR ', array_map( fn( $l ) => "pm.meta_value LIKE '{$l}'", $likes ) );
		$skip  = implode( "','", array_map( 'esc_sql', self::META_SKIP ) );

		$rows = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_type, p.post_status, pm.meta_key, pm.meta_value
			 FROM {$wpdb->postmeta} pm
			 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key NOT IN ('{$skip}')
			   AND pm.meta_key NOT LIKE '\_okcts\_%'
			   AND p.post_status IN ('publish','draft','future','private')
			   AND ( {$where} )
			 ORDER BY p.ID"
		);

		$out = [];
		foreach ( (array) $rows as $row ) {
			$val   = (string) $row->meta_value;
			$items = [];
			foreach ( self::find_shortcodes( $val ) as $f ) {
				[ $name, $atts, $warnings ] = self::map_shortcode( $f['name'], $f['atts'] );
				if ( ! $name ) {
					continue;
				}
				if ( is_serialized( $val ) ) {
					$warnings[] = 'Meta-Wert ist serialisiert – wird nicht automatisch umgeschrieben';
				}
				$items[] = [
					'raw'      => $f['raw'] . ' (meta: ' . $row->meta_key . ')',
					'name'     => $f['name'],
					'src'      => 'elementor',
					'kind'     => 'meta',
					'meta_key' => (string) $row->meta_key,
					'new'      => self::render_shortcode( $name, $atts ),
					'warnings' => $warnings,
				];
			}
			// Alt-Widget-Reste ohne Shortcode (z. B. andere Builder-Strukturen).
			if ( ! $items && str_contains( $val, self::EL_LEGACY_WIDGET ) ) {
				$items[] = [
					'raw'      => 'Alt-Widget-Daten (meta: ' . $row->meta_key . ')',
					'name'     => self::EL_LEGACY_WIDGET,
					'src'      => 'elementor',
					'kind'     => 'meta',
					'meta_key' => (string) $row->meta_key,
					'new'      => '(manuell prüfen – unbekanntes Builder-Format)',
					'warnings' => [ 'Widget-Referenz gefunden, Format unbekannt – nicht automatisch umschreibbar' ],
				];
			}
			if ( $items ) {
				$pid = (int) $row->ID;
				if ( ! isset( $out[ $pid ] ) ) {
					$out[ $pid ] = [
						'title'  => (string) $row->post_title,
						'type'   => (string) $row->post_type,
						'status' => (string) $row->post_status,
						'items'  => [],
					];
				}
				foreach ( $items as $it ) {
					$out[ $pid ]['items'][] = $it;
				}
			}
		}
		return $out;
	}

	/**
	 * Ersetzt Alt-Shortcodes in beliebigen Post-Meta-Werten.
	 * Serialisierte Metas werden übersprungen (Längenänderung würde
	 * die Serialisierung zerstören).
	 *
	 * @return int Anzahl der Ersetzungen.
	 */
	private static function apply_meta( int $pid ): int {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d", $pid
		) );

		$n = 0;
		foreach ( (array) $rows as $row ) {
			$key = (string) $row->meta_key;
			$val = (string) $row->meta_value;
			if ( in_array( $key, self::META_SKIP, true ) || str_starts_with( $key, '_okcts_' ) || is_serialized( $val ) || '' === $val ) {
				continue;
			}
			$found = self::find_shortcodes( $val );
			if ( ! $found ) {
				continue;
			}
			$new = $val;
			foreach ( $found as $f ) {
				[ $name, $atts ] = self::map_shortcode( $f['name'], $f['atts'] );
				if ( ! $name ) {
					continue;
				}
				$new = str_replace( $f['raw'], self::render_shortcode( $name, $atts ), $new );
				$n++;
			}
			if ( $new !== $val ) {
				update_post_meta( $pid, $key, wp_slash( $new ) );
			}
		}
		return $n;
	}

	/**
	 * Rekursiv über Elementor-Elemente: sammelt Treffer als Report-Items.
	 */
	private static function walk_elementor( array &$elements, array &$items, bool $write = false ): void {
		foreach ( $elements as &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$is_widget   = 'widget' === ( $el['elType'] ?? '' );
			$is_legacy   = $is_widget && self::EL_LEGACY_WIDGET === ( $el['widgetType'] ?? '' );

			if ( $is_legacy ) {
				$s = is_array( $el['settings'] ?? null ) ? $el['settings'] : [];
				[ $name, $atts, $warnings ] = self::map_elementor_widget( $s );
				$new = self::render_shortcode( $name, $atts );
				if ( self::new_widget_available() ) {
					// oikode-ct-elementor aktiv -> echtes Legacy-Compat-Widget.
					[ $wsettings, $wwarn ] = self::map_elementor_settings( $s );
					$warnings = array_merge( $warnings, $wwarn );
					if ( $write ) {
						$el = [
							'id'         => $el['id'] ?? '',
							'elType'     => 'widget',
							'widgetType' => self::EL_NEW_WIDGET,
							'settings'   => $wsettings,
							'elements'   => [],
						];
					}
					$items[] = [
						'raw'      => 'Elementor-Widget: ' . self::EL_LEGACY_WIDGET . ' (view=' . ( $s['view_type'] ?? '?' ) . ')',
						'name'     => self::EL_LEGACY_WIDGET,
						'src'      => 'elementor',
						'kind'     => 'elementor-widget',
						'new'      => 'Elementor-Widget: ' . self::EL_NEW_WIDGET,
						'warnings' => $warnings,
					];
				} else {
					if ( $write ) {
						// Ohne Addon -> Core-Shortcode-Widget (rendert eigenständig).
						$el = [
							'id'         => $el['id'] ?? '',
							'elType'     => 'widget',
							'widgetType' => 'shortcode',
							'settings'   => [ 'shortcode' => $new ],
							'elements'   => [],
						];
					}
					$items[] = [
						'raw'      => 'Elementor-Widget: ' . self::EL_LEGACY_WIDGET . ' (view=' . ( $s['view_type'] ?? '?' ) . ')',
						'name'     => self::EL_LEGACY_WIDGET,
						'src'      => 'elementor',
						'kind'     => 'elementor-widget',
						'new'      => 'Shortcode-Widget: ' . $new,
						'warnings' => $warnings,
					];
				}
			} elseif ( $is_widget && is_array( $el['settings'] ?? null ) ) {
				self::walk_settings( $el['settings'], $items, $write, (string) ( $el['widgetType'] ?? '?' ) );
			}

			if ( is_array( $el['elements'] ?? null ) ) {
				self::walk_elementor( $el['elements'], $items, $write );
			}
		}
		unset( $el );
	}

	/**
	 * Findet/ersetzt Alt-Shortcodes in String-Settings eines Widgets.
	 */
	private static function walk_settings( array &$settings, array &$items, bool $write, string $wt ): void {
		foreach ( $settings as $k => &$v ) {
			if ( is_array( $v ) ) {
				self::walk_settings( $v, $items, $write, $wt );
			} elseif ( is_string( $v ) && str_contains( $v, '[' ) ) {
				foreach ( self::find_shortcodes( $v ) as $f ) {
					[ $name, $atts, $warnings ] = self::map_shortcode( $f['name'], $f['atts'] );
					if ( ! $name ) {
						continue;
					}
					$new = self::render_shortcode( $name, $atts );
					if ( $write ) {
						$v = str_replace( $f['raw'], $new, $v );
					}
					$items[] = [
						'raw'      => $f['raw'] . ' (Elementor ' . $wt . ':' . $k . ')',
						'name'     => $f['name'],
						'src'      => 'elementor',
						'kind'     => 'elementor',
						'new'      => $new,
						'warnings' => $warnings,
					];
				}
			}
		}
		unset( $v );
	}

	/**
	 * Mappt die Settings des Alt-Elementor-Widgets auf okcts_*-Attribute.
	 * Nutzt denselben Regelsatz wie die Shortcode-Migration.
	 *
	 * @return array{0:string, 1:array, 2:array}
	 */
	/**
	 * Ist das neue oikode-ct-elementor-Addon aktiv (Legacy-Widget registrierbar)?
	 */
	private static function new_widget_available(): bool {
		return class_exists( '\\Oikode\\CtElementor\\Widgets\\LegacyEventsWidget' );
	}

	/**
	 * Mappt Alt-Widget-Settings (churchtools_suite_events) auf die
	 * Setting-Keys des neuen okcts_events-Legacy-Widgets.
	 *
	 * @return array{0:array, 1:array} [Settings, Warnungen]
	 */
	private static function map_elementor_settings( array $s ): array {
		$warnings = [];
		$n        = [];
		$n['view_type'] = in_array( (string) ( $s['view_type'] ?? '' ), [ 'list', 'grid', 'calendar', 'event', 'carousel', 'countdown' ], true )
			? (string) $s['view_type'] : 'list';

		// Ansichts-Templates
		$list_map = [
			'modern' => 'modern', 'minimal' => 'minimal',
			'simple' => 'compact', 'classic' => 'compact', 'classic-with-images' => 'modern',
		];
		if ( '' !== (string) ( $s['view_list'] ?? '' ) ) {
			$n['style'] = $list_map[ (string) $s['view_list'] ] ?? 'modern';
		}
		if ( '' !== (string) ( $s['view_grid'] ?? '' ) ) {
			$n['grid_style'] = 'simple' === $s['view_grid'] ? 'compact' : 'modern';
		}
		// Alt kannte nur Monats-Varianten → immer 'month'.
		$n['cal_view'] = 'month';
		if ( '' !== (string) ( $s['view_carousel'] ?? '' ) ) {
			$n['carousel_variant'] = 'carousel-einzel-event' === $s['view_carousel'] ? 'full' : 'cards';
		}
		// countdown-klassisch → card.
		$n['cd_style'] = 'card';

		if ( '' !== (string) ( $s['event_id'] ?? '' ) ) {
			$n['event_id'] = (string) $s['event_id'];
		}
		if ( '' !== (string) ( $s['limit'] ?? '' ) ) {
			$n['limit'] = (int) $s['limit'];
		}
		$cols = '' !== (string) ( $s['slides_per_view'] ?? '' ) ? $s['slides_per_view'] : ( $s['columns'] ?? '' );
		if ( '' !== (string) $cols ) {
			$n['columns'] = (string) $cols;
		}
		if ( self::truthy( $s['autoplay'] ?? '' ) ) {
			$delay = (int) ( $s['autoplay_delay'] ?? 0 );
			$n['carousel_autoplay'] = $delay > 0 ? max( 1, (int) round( $delay / 1000 ) ) : 5;
		}
		// SELECT2-Arrays 1:1 (neues Widget nutzt ebenfalls Multiple-Select2).
		if ( is_array( $s['calendars'] ?? null ) && $s['calendars'] ) {
			$n['calendar'] = $s['calendars'];
		}
		if ( is_array( $s['tags'] ?? null ) && $s['tags'] ) {
			$n['tags'] = $s['tags'];
		}
		if ( self::truthy( $s['show_past_events'] ?? '' ) ) {
			$n['archive'] = '1';
		}
		if ( isset( $s['event_action'] ) ) {
			$n['event_info'] = 'modal' === $s['event_action'] ? 'click'
				: ( 'none' === $s['event_action'] ? 'none' : 'direct' );
			if ( 'page' === $s['event_action'] ) {
				$warnings[] = 'event_action "page" ohne Pendant → event_info=direct';
			}
		}
		// Switcher: 'yes'/'' → '1'/''.
		foreach ( [
			'show_location'        => 'show_location',
			'show_time'            => 'show_time',
			'show_calendar_name'   => 'show_calendar',
			'show_services'        => 'show_services',
			'show_images'          => 'show_image',
			'show_month_separator' => 'month_separator',
			'show_tags'            => 'show_tags',
		] as $old => $new ) {
			if ( isset( $s[ $old ] ) ) {
				$n[ $new ] = self::truthy( $s[ $old ] ) ? '1' : '';
			}
		}
		foreach ( [ 'show_event_description', 'show_appointment_description' ] as $d ) {
			if ( isset( $s[ $d ] ) ) {
				$n['show_info'] = self::truthy( $s[ $d ] ) ? '1' : '';
			}
		}
		// Design
		if ( '' !== (string) ( $s['style_mode'] ?? '' ) ) {
			$n['color_mode'] = (string) $s['style_mode'];
		}
		foreach ( [
			'custom_primary_color'    => 'color_primary',
			'custom_text_color'       => 'color_text',
			'custom_background_color' => 'color_bg',
		] as $old => $new ) {
			if ( '' !== (string) ( $s[ $old ] ?? '' ) ) {
				$n[ $new ] = (string) $s[ $old ];
			}
		}
		if ( '' !== (string) ( $s['custom_border_radius'] ?? '' ) ) {
			$n['radius'] = (int) $s['custom_border_radius'];
		}
		if ( '' !== (string) ( $s['custom_css'] ?? '' ) ) {
			$warnings[] = 'custom_css nicht übertragbar';
		}

		return [ $n, $warnings ];
	}

	public static function map_elementor_widget( array $s ): array {
		$warnings = [];
		$view     = (string) ( $s['view_type'] ?? 'list' );

		$atts = [];
		switch ( $view ) {
			case 'grid':
				$name          = 'churchtools_events';
				$atts['view']  = 'grid-' . ( $s['view_grid'] ?? 'modern' );
				break;
			case 'calendar':
				$name          = 'churchtools_events';
				$atts['view']  = 'calendar-' . ( $s['view_calendar'] ?? 'month' );
				break;
			case 'carousel':
				$name = 'cts_carousel';
				break;
			case 'countdown':
				$name = 'cts_countdown';
				break;
			case 'list':
			default:
				$name         = 'churchtools_events';
				$atts['view'] = 'list-' . ( $s['view_list'] ?? 'modern' );
				break;
		}

		// Select2-Arrays -> kommagetrennt.
		if ( is_array( $s['calendars'] ?? null ) && $s['calendars'] ) {
			$atts['calendars'] = implode( ',', array_map( 'strval', $s['calendars'] ) );
		}
		if ( is_array( $s['tags'] ?? null ) && $s['tags'] ) {
			$atts['tags'] = implode( ',', array_map( 'strval', $s['tags'] ) );
		}
		foreach ( [ 'limit' => 'limit', 'columns' => 'columns', 'event_id' => 'id',
			'event_action' => 'event_action', 'show_past_events' => 'show_past_events' ] as $sk => $ak ) {
			if ( isset( $s[ $sk ] ) && '' !== $s[ $sk ] ) {
				$atts[ $ak ] = $s[ $sk ];
			}
		}
		if ( isset( $s['slides_per_view'] ) && '' !== (string) $s['slides_per_view'] ) {
			$atts['columns'] = $s['slides_per_view'];
		}
		if ( isset( $s['autoplay'] ) && self::truthy( $s['autoplay'] ) ) {
			$atts['carousel_autoplay'] = (string) ( $s['autoplay_speed'] ?? '5' );
		}
		// Switcher (Elementor 'yes'): show_-Flags 1:1 durchreichen.
		foreach ( $s as $k => $v ) {
			if ( 0 === strpos( (string) $k, 'show_' ) && ! isset( $atts[ $k ] ) ) {
				$atts[ $k ] = self::truthy( $v ) ? '1' : '0';
			}
		}

		[ $target, $new_atts, $w ] = self::map_shortcode( $name, $atts );
		return [ $target, $new_atts, array_merge( $warnings, $w ) ];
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

	/**
	 * Findet alle Alt-Gutenberg-Block-Kommentare in einem Content
	 * (self-closing <!-- wp:x {…} /--> und umschließende Variante).
	 *
	 * @return array<int, array{raw:string, attrs:array}>
	 */
	private static function find_blocks( string $content ): array {
		$name = preg_quote( self::LEGACY_BLOCK, '/' );
		if ( ! preg_match_all(
			'/<!--\s*wp:' . $name . '(\s+(\{.*?\}))?\s*\/-->|<!--\s*wp:' . $name . '(\s+(\{.*?\}))?\s*-->.*?<!--\s*\/wp:' . $name . '\s*-->/s',
			$content, $m, PREG_SET_ORDER
		) ) {
			return [];
		}
		$out = [];
		foreach ( $m as $match ) {
			$json  = ( $match[2] ?? '' ) ?: ( $match[4] ?? '' );
			$attrs = '' !== $json ? json_decode( $json, true ) : [];
			$out[] = [
				'raw'   => $match[0],
				'attrs' => is_array( $attrs ) ? $attrs : [],
			];
		}
		return $out;
	}

	/**
	 * Mappt die Attribute des Alt-Blocks (viewType + camelCase/snake_case)
	 * auf den passenden neuen Block (oikode-ct-suite/*) mit getypten Werten.
	 *
	 * @return array{0:string, 1:array, 2:array} [Block-Name, Attribute, Warnungen]
	 */
	public static function map_block( array $old ): array {
		$warnings  = [];
		$view_type = strtolower( (string) ( $old['viewType'] ?? 'list' ) );
		$target    = self::BLOCK_TARGETS[ $view_type ] ?? self::BLOCK_TARGETS['list'];
		$view      = strtolower( (string) ( $old['view'] ?? '' ) );

		$new = [];

		// view → Ziel-Stil je Blocktyp.
		switch ( $target ) {
			case 'oikode-ct-suite/events':
				$style_map = [
					'list-einfach' => 'compact', 'list-klassisch' => 'modern',
					'list-klassisch-mit-bildern' => 'modern', 'list-minimal' => 'minimal',
					'list-modern' => 'modern', 'simple' => 'compact', 'classic' => 'modern',
					'minimal' => 'minimal', 'modern' => 'modern', 'compact' => 'compact',
				];
				$new['style'] = $style_map[ $view ] ?? 'modern';
				if ( 'list-klassisch-mit-bildern' === $view || 'list-modern' === $view ) {
					$new['show_image'] = true;
				}
				break;
			case 'oikode-ct-suite/grid':
				$grid_map = [
					'grid-klassisch' => 'modern', 'grid-einfach' => 'compact',
					'grid-minimal' => 'minimal', 'grid-modern' => 'modern',
					'classic' => 'modern', 'simple' => 'compact', 'minimal' => 'minimal',
					'modern' => 'modern', 'compact' => 'compact',
				];
				$new['grid_style'] = $grid_map[ $view ] ?? 'modern';
				break;
			case 'oikode-ct-suite/calendar':
				$new['view'] = 'month';
				if ( str_contains( $view, 'week' ) ) {
					$new['view'] = 'week';
				} elseif ( str_contains( $view, 'day' ) || str_contains( $view, 'tag' ) ) {
					$new['view'] = 'day';
				}
				break;
			case 'oikode-ct-suite/countdown':
				$cd_map = [
					'countdown-klassisch' => 'split', 'classic' => 'split',
					'hero' => 'hero', 'card' => 'card', 'ring' => 'ring',
					'split' => 'split', 'banner' => 'banner', 'minimal' => 'minimal',
				];
				$new['style'] = $cd_map[ $view ] ?? 'split';
				break;
			case 'oikode-ct-suite/carousel':
				$car_map = [
					'carousel-klassisch' => 'cards', 'carousel-einzel-event' => 'full',
					'cards' => 'cards', 'full' => 'full', 'peek' => 'peek', 'minimal' => 'minimal',
				];
				$new['carousel_variant'] = $car_map[ $view ] ?? 'cards';
				break;
		}

		$bool = fn( $k ) => array_key_exists( $k, $old ) ? self::truthy( $old[ $k ] ) : null;
		$set  = function ( string $to, $v ) use ( &$new ): void {
			if ( null !== $v && '' !== $v ) {
				$new[ $to ] = $v;
			}
		};

		foreach ( $old as $k => $v ) {
			switch ( $k ) {
				case 'viewType': case 'view':
					break; // Routing verbraucht
				// direkt übernommen
				case 'limit': case 'columns':
					$set( $k, (int) $v );
					break;
				case 'calendars':
					$set( 'calendar', is_array( $v ) ? implode( ',', array_map( 'strval', $v ) ) : (string) $v );
					break;
				case 'calendar': case 'tags': case 'custom_css':
					$set( $k, (string) $v );
					break;
				case 'event_id':
					$set( 'id', (int) $v );
					break;
				// bool 1:1
				case 'show_location': case 'show_time': case 'show_services':
				case 'use_calendar_colors':
					$set( $k, $bool( $k ) );
					break;
				// bool umbenannt
				case 'show_images':
					$set( 'show_image', $bool( $k ) );
					break;
				case 'show_calendar_name':
					$set( 'show_calendar', $bool( $k ) );
					break;
				case 'show_month_separator':
					$set( 'month_separator', $bool( $k ) );
					break;
				case 'show_event_description': case 'show_appointment_description':
					$set( 'show_info', $bool( $k ) );
					break;
				case 'show_past_events':
					if ( $bool( $k ) ) {
						$new['archive'] = true;
					}
					break;
				case 'event_action':
					$new['event_info'] = 'modal' === $v ? 'click' : 'direct';
					break;
				// Design
				case 'style_mode':
					$new['color_mode'] = in_array( $v, [ 'calendar', 'theme', 'custom' ], true ) ? $v : 'theme';
					break;
				case 'custom_primary_color':
					$set( 'color_primary', (string) $v );
					break;
				case 'custom_text_color':
					$set( 'color_text', (string) $v );
					break;
				case 'custom_background_color': case 'custom_bg_color':
					$set( 'color_bg', (string) $v );
					break;
				case 'custom_border_radius':
					$set( 'radius', (int) $v );
					break;
				case 'custom_spacing':
					$set( 'gap', (int) $v );
					break;
				case 'className':
					$set( 'class', (string) $v );
					break;
				case 'anchor':
					$set( 'anchor', (string) $v );
					break;
				// Karussell
				case 'slides_per_view':
					$set( 'columns', (int) $v );
					break;
				case 'autoplay_delay':
					break; // zusammen mit autoplay verarbeitet
				case 'autoplay':
					if ( self::truthy( $v ) ) {
						$delay = (int) ( $old['autoplay_delay'] ?? 0 );
						$new['carousel_autoplay'] = $delay > 0 ? max( 1, (int) round( $delay / 1000 ) ) : 5;
					} else {
						$new['carousel_autoplay'] = 0;
					}
					break;
				case 'show_tags':
					$set( 'show_tags', $bool( $k ) );
					break;
				// Ohne Pendant → Warnung
				case 'show_filter': case 'image_fit':
				case 'custom_font_size': case 'custom_padding':
				case 'hero_title_font_size': case 'hero_layout_preset':
				case 'hero_mobile_optimize': case 'loop':
					$warnings[] = "Attribut '$k' entfällt (kein Pendant)";
					break;
				default:
					$warnings[] = "Attribut '$k' ohne Entsprechung – wurde verworfen";
					break;
			}
		}

		return [ $target, $new, $warnings ];
	}

	/**
	 * Serialisiert einen neuen Block als Gutenberg-Kommentar.
	 */
	private static function render_block( string $name, array $attrs ): string {
		$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';
		return '<!-- wp:' . $name . $json . ' /-->';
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
				// Karussell ist ein Layout des Events-Shortcodes (eigener Block, kein Shortcode).
				$target         = 'okcts_events';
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
				} elseif ( 0 === strpos( $view, 'carousel' ) ) {
					$target         = 'okcts_events';
					$atts['layout'] = 'carousel';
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
				case 'carousel_variant':
					$key = 'calendars' === $k ? 'calendar' : $k;
					$new[ $key ] = $v;
					break;
				case 'carousel_autoplay':
					// Sekunden-Intervall; boolsche Alt-Werte → 5s.
					$new['carousel_autoplay'] = is_numeric( $v )
						? (string) (int) $v
						: ( self::truthy( $v ) ? '5' : '0' );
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
				case 'date_from': case 'from':
					$new['date_from'] = self::iso_date( $v );
					break;
				case 'date_to': case 'to':
					$new['date_to'] = self::iso_date( $v );
					break;
				case 'show_tags':
					$new['show_tags'] = self::truthy( $v ) ? '1' : '0';
					break;
				default:
					$warnings[] = "Attribut '$k' ohne Entsprechung – wurde verworfen";
					break;
			}
		}

		return [ $target, $new, $warnings ];
	}

	/** Datums-String auf Y-m-d normalisieren (leer/ungültig → ''). */
	private static function iso_date( $v ): string {
		$t = strtotime( trim( (string) $v ) );
		return $t ? gmdate( 'Y-m-d', $t ) : '';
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
	 * @param array $post_ids Ausgewählte Beitrags-IDs.
	 * @param array $scopes   Bereiche: 'content' (post_content), 'elementor' (_elementor_data).
	 * @return array{updated:int, skipped:int, replacements:int}
	 */
	public static function apply_content( array $post_ids, array $scopes = [ 'content', 'elementor' ] ): array {
		$stats = [ 'updated' => 0, 'skipped' => 0, 'replacements' => 0 ];

		foreach ( $post_ids as $pid ) {
			$pid     = (int) $pid;
			$post    = get_post( $pid );
			if ( ! $post ) {
				$stats['skipped']++;
				continue;
			}
			$changed = false;

			$content = (string) $post->post_content;
			$found   = in_array( 'content', $scopes, true ) ? self::find_shortcodes( $content ) : [];
			$blocks  = in_array( 'content', $scopes, true ) ? self::find_blocks( $content ) : [];
			if ( $found || $blocks ) {
				$new_content = $content;
				foreach ( $found as $f ) {
					[ $new_name, $new_atts ] = self::map_shortcode( $f['name'], $f['atts'] );
					$replacement  = self::render_shortcode( $new_name, $new_atts );
					$new_content  = str_replace( $f['raw'], $replacement, $new_content );
					$stats['replacements']++;
				}
				foreach ( $blocks as $b ) {
					[ $new_block, $new_attrs ] = self::map_block( $b['attrs'] );
					$new_content  = str_replace( $b['raw'], self::render_block( $new_block, $new_attrs ), $new_content );
					$stats['replacements']++;
				}
				if ( $new_content !== $content ) {
					if ( '' === (string) get_post_meta( $pid, self::BACKUP_META, true ) ) {
						update_post_meta( $pid, self::BACKUP_META, wp_slash( $content ) );
					}
					wp_update_post( [
						'ID'           => $pid,
						'post_content' => $new_content,
					] );
					$changed = true;
				}
			}

			// Builder-Daten: _elementor_data + beliebige Post-Meta-Felder.
			$el_changed = in_array( 'elementor', $scopes, true )
				? self::apply_elementor( $pid ) + self::apply_meta( $pid )
				: 0;
			if ( $el_changed ) {
				$stats['replacements'] += $el_changed;
				$changed = true;
			}

			if ( $changed ) {
				$stats['updated']++;
			} else {
				$stats['skipped']++;
			}

			// „Fertig" erst, wenn der Post komplett frei von Alt-Resten ist –
			// sonst bleibt die Checkbox in der anderen Scope-Tabelle an.
			if ( self::post_has_legacy( $pid ) ) {
				delete_post_meta( $pid, self::DONE_META );
			} else {
				update_post_meta( $pid, self::DONE_META, current_time( 'mysql' ) );
			}
		}

		return $stats;
	}

	/**
	 * Hat ein Beitrag noch Alt-Reste (Shortcodes, Block, Elementor-Daten,
	 * andere Metas)? Steuert das „fertig migriert"-Flag.
	 */
	private static function post_has_legacy( int $pid ): bool {
		global $wpdb;

		$post = get_post( $pid );
		if ( ! $post ) {
			return false;
		}
		$content = (string) $post->post_content;
		if ( self::find_shortcodes( $content ) || self::find_blocks( $content ) ) {
			return true;
		}
		$data = json_decode( (string) get_post_meta( $pid, self::EL_DATA_META, true ), true );
		if ( is_array( $data ) ) {
			$items = [];
			self::walk_elementor( $data, $items );
			if ( $items ) {
				return true;
			}
		}
		$likes = [ '%' . $wpdb->esc_like( self::EL_LEGACY_WIDGET ) . '%' ];
		foreach ( self::LEGACY_SHORTCODES as $sc ) {
			$likes[] = '%' . $wpdb->esc_like( '[' . $sc ) . '%';
		}
		$where = implode( ' OR ', array_map( fn( $l ) => "meta_value LIKE '{$l}'", $likes ) );
		$skip  = implode( "','", array_map( 'esc_sql', self::META_SKIP ) );

		return null !== $wpdb->get_var( $wpdb->prepare(
			"SELECT meta_id FROM {$wpdb->postmeta}
			 WHERE post_id = %d
			   AND meta_key NOT IN ('{$skip}')
			   AND meta_key NOT LIKE '\\_okcts\\_%'
			   AND ( {$where} )
			 LIMIT 1",
			$pid
		) );
	}

	/**
	 * Schreibt _elementor_data eines Beitrags um (inkl. Backup).
	 *
	 * @return int Anzahl der Ersetzungen.
	 */
	private static function apply_elementor( int $pid ): int {
		$raw  = (string) get_post_meta( $pid, self::EL_DATA_META, true );
		$data = json_decode( $raw, true );
		if ( '' === $raw || ! is_array( $data ) ) {
			return 0;
		}

		$items = [];
		self::walk_elementor( $data, $items, true );
		if ( ! $items ) {
			return 0;
		}

		if ( '' === (string) get_post_meta( $pid, self::EL_BACKUP_META, true ) ) {
			update_post_meta( $pid, self::EL_BACKUP_META, wp_slash( $raw ) );
		}
		update_post_meta( $pid, self::EL_DATA_META, wp_slash( wp_json_encode( $data ) ) );

		return count( $items );
	}

	/**
	 * Stellt einen migrierten Beitrag aus dem Backup wieder her
	 * (post_content UND _elementor_data).
	 */
	public static function revert_post( int $pid ): bool {
		$done = false;

		$orig = (string) get_post_meta( $pid, self::BACKUP_META, true );
		if ( '' !== $orig ) {
			wp_update_post( [ 'ID' => $pid, 'post_content' => $orig ] );
			delete_post_meta( $pid, self::BACKUP_META );
			$done = true;
		}

		$el_orig = (string) get_post_meta( $pid, self::EL_BACKUP_META, true );
		if ( '' !== $el_orig ) {
			update_post_meta( $pid, self::EL_DATA_META, wp_slash( $el_orig ) );
			delete_post_meta( $pid, self::EL_BACKUP_META );
			$done = true;
		}

		if ( $done ) {
			delete_post_meta( $pid, self::DONE_META );
		}
		return $done;
	}

	/* ---------------------------------------------------------------
	 * Posts Sync (churchtools-suite-posts-sync → Beiträge-Modul)
	 * ------------------------------------------------------------- */

	/** Alt-Posts-Sync-Meta: guid ist der Anker der Zuordnung. */
	private const PS_GUID_META = '_cts_ct_post_guid';

	/**
	 * Findet WP-Beiträge, die vom alten posts-sync-Addon angelegt wurden
	 * (_cts_ct_post_guid). Für jeden wird eine okct_ctposts-Zeile gebraucht,
	 * damit das neue Beiträge-Modul ihn erkennt statt Duplikate zu bauen.
	 *
	 * @return array<int,array{id:int,title:string,type:string,status:string,guid:string,group:int,done:bool}>
	 */
	public static function scan_postsync(): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT p.ID, p.post_title, p.post_type, p.post_status, pm.meta_value AS guid
			 FROM {$wpdb->postmeta} pm
			 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = %s AND pm.meta_value != ''
			   AND p.post_status NOT IN ('trash','auto-draft')
			 ORDER BY p.post_type, p.post_title",
			self::PS_GUID_META
		) );

		$out = [];
		foreach ( (array) $rows as $r ) {
			$pid  = (int) $r->ID;
			$guid = (string) $r->guid;
			$out[ $pid ] = [
				'id'     => $pid,
				'title'  => (string) $r->post_title ?: '(ohne Titel)',
				'type'   => (string) $r->post_type,
				'status' => (string) $r->post_status,
				'guid'   => $guid,
				'group'  => (int) get_post_meta( $pid, '_cts_ct_group_id', true ),
				'done'   => '' !== (string) get_post_meta( $pid, '_okcts_post_guid', true ),
			];
		}
		return array_values( $out );
	}

	/**
	 * Übernimmt die posts-sync-Zuordnung: okct_ctposts-Zeile +
	 * _okcts_post_guid-Meta je Beitrag. Alt-Meta bleibt unangetastet.
	 * content_hash wird leer gelassen → der erste Sync schreibt den
	 * Beitrag einmalig im neuen Format neu (Absicht).
	 *
	 * @return array{migrated:int, skipped:int}
	 */
	public static function apply_postsync( array $post_ids = [] ): array {
		global $wpdb;
		$table  = $wpdb->prefix . 'okct_ctposts';
		$stats  = [ 'migrated' => 0, 'skipped' => 0 ];
		$posts  = self::scan_postsync();
		$wanted = $post_ids ? array_map( 'intval', $post_ids ) : null;

		foreach ( $posts as $p ) {
			if ( null !== $wanted && ! in_array( $p['id'], $wanted, true ) ) {
				continue;
			}
			if ( $p['done'] ) {
				$stats['skipped']++;
				continue;
			}
			$row = [
				'post_guid'   => $p['guid'],
				'ct_post_id'  => (int) get_post_meta( $p['id'], '_cts_ct_post_id', true ),
				'ct_group_id' => $p['group'],
				'wp_post_id'  => $p['id'],
				'content_hash' => '',
				'synced_at'   => current_time( 'mysql' ),
			];
			foreach ( [ '_cts_ct_published_date' => 'published_date', '_cts_ct_publication_date' => 'published_date', '_cts_ct_expiration_date' => 'expiration_date' ] as $meta_key => $col ) {
				$val = (string) get_post_meta( $p['id'], $meta_key, true );
				if ( '' !== $val && ! isset( $row[ $col ] ) ) {
					$row[ $col ] = $val;
				}
			}
			$wpdb->replace( $table, $row );
			update_post_meta( $p['id'], '_okcts_post_guid', $p['guid'] );

			// CPT-Beiträge bekommen die CT-Gruppen-Taxonomie wie beim Sync.
			if ( \Oikode\CtSuite\Sync\PostSync::CPT === $p['type'] && $p['group'] ) {
				$term = term_exists( 'ct-group-' . $p['group'], \Oikode\CtSuite\Sync\PostSync::TAX );
				if ( ! $term ) {
					$term = wp_insert_term( 'Gruppe ' . $p['group'], \Oikode\CtSuite\Sync\PostSync::TAX, [ 'slug' => 'ct-group-' . $p['group'] ] );
				}
				if ( ! is_wp_error( $term ) ) {
					wp_set_object_terms( $p['id'], [ (int) $term['term_id'] ], \Oikode\CtSuite\Sync\PostSync::TAX );
				}
			}
			$stats['migrated']++;
		}
		return $stats;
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
		$all     = self::read_settings();
		$current = Connection::instance()->settings();
		$patch   = [];
		$applied = [];
		foreach ( $keys as $k ) {
			if ( ! isset( $all[ $k ] ) || ! $all[ $k ]['found'] ) {
				continue;
			}
			// Overwrite-Schutz: Bereits konfigurierte Werte (v. a. Zugangsdaten)
			// niemals mit Alt-Werten überschreiben — sonst kann ein erneuter
			// Assistenten-Durchlauf eine funktionierende Verbindung zerstören.
			// „Konfiguriert" heißt: nicht leer und nicht nur der Auslieferungs-Default.
			$existing = $current[ $k ] ?? null;
			$default  = Connection::defaults()[ $k ] ?? null;
			if ( null !== $existing && '' !== $existing && [] !== $existing && false !== $existing && $existing !== $default ) {
				continue;
			}
			// Sonderfall Anmeldemethode: sobald irgendwelche Zugangsdaten
			// hinterlegt sind, ist die Methode bewusst gewählt — nie anfassen.
			if ( 'ct_auth_method' === $k && ( '' !== (string) ( $current['ct_token'] ?? '' ) || '' !== (string) ( $current['ct_password'] ?? '' ) || '' !== (string) ( $current['ct_username'] ?? '' ) ) ) {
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
	 *
	 * @param string[] $parts Teilbereiche: 'calendars', 'services'
	 *                       ('services' umfasst services + service_groups).
	 *                       Leer = alles.
	 */
	public static function stage_selection( array $parts = [] ): array {
		$sel = self::read_selection();
		if ( ! $sel['found'] ) {
			return [ 'staged' => 0, 'applied_now' => 0 ];
		}
		$keys = [ 'calendars' => [ 'calendars' ], 'services' => [ 'services', 'service_groups' ] ];
		$want = [];
		foreach ( $parts ?: array_keys( $keys ) as $p ) {
			foreach ( $keys[ $p ] ?? [] as $k ) {
				$want[] = $k;
			}
		}
		$staged = get_option( self::SELECTION_OPTION, [] );
		$staged = is_array( $staged ) ? $staged : [];
		$n      = 0;
		foreach ( $want as $k ) {
			if ( ! empty( $sel['map'][ $k ] ) ) {
				$staged[ $k ] = $sel['map'][ $k ];
				$n           += (int) $sel['counts'][ $k ];
			}
		}
		update_option( self::SELECTION_OPTION, $staged, false );
		$applied = self::flush_selection();
		return [ 'staged' => $n, 'applied_now' => array_sum( $applied ) ];
	}

	/**
	 * @param string $part '' = irgendein Bereich, 'calendars'|'services' gezielt.
	 */
	public static function selection_pending( string $part = '' ): bool {
		$m = get_option( self::SELECTION_OPTION, [] );
		if ( ! is_array( $m ) ) {
			return false;
		}
		switch ( $part ) {
			case 'calendars':
				return ! empty( $m['calendars'] );
			case 'services':
				return ! empty( $m['services'] ) || ! empty( $m['service_groups'] );
			default:
				return ! empty( $m['calendars'] ) || ! empty( $m['services'] ) || ! empty( $m['service_groups'] );
		}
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

	/**
	 * Merken, dass ein Bereich des Assistenten ausgeführt wurde
	 * ('settings', 'sel_cal', 'sel_svc', 'content', 'elementor',
	 * 'postsync', 'plugins', 'general') – mit Zeitstempel der letzten Ausführung.
	 */
	public static function mark_ran( string $area = 'general' ): void {
		$ran          = self::ran_map();
		$ran[ $area ] = current_time( 'mysql' );
		update_option( self::RAN_OPTION, $ran, false );
	}

	/** Bereich → Zeitstempel der letzten Ausführung. */
	public static function ran_map(): array {
		$ran = get_option( self::RAN_OPTION, [] );
		if ( is_array( $ran ) ) {
			return $ran;
		}
		return $ran ? [ 'general' => (string) $ran ] : [];
	}

	/**
	 * Wurde der Assistent schon einmal ausgeführt? Erkennung breit:
	 * Flag, Report, migrierte Beiträge oder eine übernommene Auswahl –
	 * deckt auch Läufe ab, die vor RAN_OPTION lagen.
	 */
	public static function ran_once(): bool {
		if ( get_option( self::RAN_OPTION ) || [] !== self::get_report() ) {
			return true;
		}
		if ( get_option( self::SELECTION_OPTION, [] ) ) {
			return true;
		}
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 1",
				self::DONE_META
			)
		);
	}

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
